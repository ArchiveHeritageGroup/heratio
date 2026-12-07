<?php

/**
 * ReportExporter - CSV, Excel and PDF downloads of report rows.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgReports\Services;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * $headings is key => label (or key => ['label' => ..]); each row is key =>
 * value in the same keys, so a value can only ever sit under its own
 * heading. Rows may be a generator: CSV streams them, so an export of the
 * whole catalogue never holds it in memory.
 */
class ReportExporter
{
    /** ponytail: dompdf lays out the whole table in memory; past this a PDF is unusable anyway. CSV and Excel carry every row. */
    public const PDF_ROW_LIMIT = 2000;

    public function download(string $format, string $title, array $headings, iterable $rows, ?int $total = null): StreamedResponse|\Illuminate\Http\Response
    {
        $base = Str::slug($title) ?: 'report';
        $base .= '-'.now()->format('Y-m-d');

        return match ($format) {
            'xlsx' => $this->xlsx($title, $headings, $rows, $base.'.xlsx'),
            'pdf' => $this->pdf($title, $headings, $rows, $base.'.pdf', $total),
            default => $this->csv($headings, $rows, $base.'.csv'),
        };
    }

    public function csv(array $headings, iterable $rows, string $filename): StreamedResponse
    {
        $labels = $this->labels($headings);
        $keys = array_keys($labels);

        return response()->streamDownload(function () use ($labels, $keys, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens accents correctly
            fputcsv($out, array_values($labels));
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($k) => self::csvSafe($row[$k] ?? null), $keys));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(string $title, array $headings, iterable $rows, string $filename): StreamedResponse
    {
        $labels = $this->labels($headings);
        $keys = array_keys($labels);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $title) ?: 'Report', 0, 31));
        $book->getProperties()->setTitle($title)->setCreator((string) config('app.name', 'Heratio'));

        foreach (array_values($labels) as $i => $label) {
            $sheet->setCellValueExplicit([$i + 1, 1], $label, DataType::TYPE_STRING);
        }
        $last = Coordinate::stringFromColumnIndex(max(1, count($keys)));
        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '10373E']],
        ]);
        $sheet->freezePane('A2');

        $r = 2;
        foreach ($rows as $row) {
            foreach ($keys as $i => $k) {
                $v = $row[$k] ?? null;
                if ($v === null) {
                    continue;
                }
                // Explicit types: numbers stay numbers, text is never read as a formula.
                is_int($v) || is_float($v)
                    ? $sheet->setCellValueExplicit([$i + 1, $r], $v, DataType::TYPE_NUMERIC)
                    : $sheet->setCellValueExplicit([$i + 1, $r], (string) $v, DataType::TYPE_STRING);
            }
            $r++;
        }
        foreach ($keys as $i => $k) {
            $sheet->getColumnDimensionByColumn($i + 1)->setAutoSize(true);
            if ($r > 2 && is_array($headings[$k]) && ($headings[$k]['type'] ?? null) === 'money') {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->getStyle("{$col}2:{$col}".($r - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            }
        }
        if ($r > 2) {
            $sheet->setAutoFilter("A1:{$last}".($r - 1));
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(string $title, array $headings, iterable $rows, string $filename, ?int $total = null): \Illuminate\Http\Response
    {
        $labels = $this->labels($headings);
        $list = [];
        foreach ($rows as $row) {
            if (count($list) >= self::PDF_ROW_LIMIT) {
                break;
            }
            $list[] = $row;
        }
        $total ??= count($list);

        $html = view('ahg-reports::report-builder.pdf', [
            'title' => $title,
            'labels' => $labels,
            'types' => array_map(fn ($h) => is_array($h) ? ($h['type'] ?? 'text') : 'text', $headings),
            'rows' => $list,
            'total' => $total,
            'truncated' => $total > count($list),
        ])->render();

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', count($labels) > 5 ? 'landscape' : 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** A leading = + - @ would run as a formula when the CSV is opened in a spreadsheet. */
    public static function csvSafe($v)
    {
        if (is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) {
            return "'".$v;
        }

        return $v;
    }

    private function labels(array $headings): array
    {
        return array_map(fn ($h) => is_array($h) ? (string) $h['label'] : (string) $h, $headings);
    }
}
