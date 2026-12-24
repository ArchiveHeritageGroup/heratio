<?php

/**
 * DriveReportService - what a shared drive crawl found (heratio#1833).
 *
 * Totals, formats, top folders, duplicates by checksum, empty files, old
 * files (setting drive_ingest_old_years, default 7) and, on demand only,
 * personal-information hits from the regex PII scanner (no model involved).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;

class DriveReportService
{
    /** Text read per file for the PII scan, and files scanned per request. */
    public const PII_BYTES = 200_000;

    public const PII_BATCH = 200;

    public static function oldYears(): int
    {
        return max(1, AhgSettingsService::getInt('drive_ingest_old_years', 7));
    }

    public static function summary(int $crawlId): array
    {
        $q = fn () => DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId);
        $cutoff = now()->subYears(self::oldYears())->format('Y-m-d H:i:s');
        $dupGroups = $q()->whereNotNull('sha256')->groupBy('sha256')->havingRaw('COUNT(*) > 1')->select('sha256', DB::raw('COUNT(*) AS n'), DB::raw('MAX(size) AS size'));

        return [
            'totals' => $q()->selectRaw('COUNT(*) AS files, COALESCE(SUM(size),0) AS bytes, MIN(mtime) AS oldest, MAX(mtime) AS newest')->first(),
            'formats' => $q()->selectRaw("COALESCE(NULLIF(mime,''), '?') AS mime, COUNT(*) AS files, COALESCE(SUM(size),0) AS bytes")
                ->groupBy('mime')->orderByDesc('files')->limit(25)->get(),
            'folders' => $q()->selectRaw('top_folder, COUNT(*) AS files, COALESCE(SUM(size),0) AS bytes')
                ->groupBy('top_folder')->orderByDesc('files')->limit(25)->get(),
            'duplicates' => DB::query()->fromSub($dupGroups, 'd')->selectRaw('COUNT(*) AS sets, COALESCE(SUM(n - 1),0) AS extra_files, COALESCE(SUM((n - 1) * size),0) AS extra_bytes')->first(),
            'duplicate_sets' => DB::query()->fromSub($dupGroups, 'd')->orderByDesc('n')->limit(20)->get()
                ->map(fn ($d) => (object) ['sha256' => $d->sha256, 'n' => (int) $d->n, 'size' => (int) $d->size,
                    'paths' => $q()->where('sha256', $d->sha256)->orderBy('path')->limit(5)->pluck('path')->all()]),
            'empty' => $q()->where('size', 0)->count(),
            'old' => $q()->where('mtime', '<', $cutoff)->count(),
            'old_years' => self::oldYears(),
            'pii' => $q()->selectRaw('SUM(pii_hits IS NOT NULL) AS scanned, SUM(pii_hits > 0) AS with_hits, COALESCE(SUM(pii_hits),0) AS hits')->first(),
            'decisions' => $q()->selectRaw('decision, status, COUNT(*) AS n')->groupBy('decision', 'status')->get(),
        ];
    }

    /** Scan the next batch of unscanned text and PDF files; returns how many were scanned. */
    public static function scanPii(int $crawlId): int
    {
        $crawl = DB::table('ahg_drive_crawl')->where('id', $crawlId)->first() ?? throw new \InvalidArgumentException('Crawl not found.');
        $root = DriveCrawlService::assertAllowed($crawl->root_path);
        $scanner = new \AhgPrivacy\Services\PiiScanService;
        $rows = DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->whereNull('pii_hits')->where('size', '>', 0)
            ->where(fn ($w) => $w->where('mime', 'like', 'text/%')->orWhere('mime', 'application/pdf'))
            ->orderBy('id')->limit(self::PII_BATCH)->get(['id', 'path', 'mime']);
        foreach ($rows as $r) {
            $text = self::text($root.'/'.$r->path, (string) $r->mime);
            $hits = $text === '' ? 0 : count($scanner->scan($text));
            DB::table('ahg_drive_inventory')->where('id', $r->id)->update(['pii_hits' => $hits]);
        }

        return $rows->count();
    }

    private static function text(string $file, string $mime): string
    {
        if (! is_file($file) || is_link($file)) {
            return '';
        }
        if ($mime === 'application/pdf') {
            $out = [];
            exec('pdftotext -l 20 -q '.escapeshellarg($file).' - 2>/dev/null', $out);

            return mb_substr(implode("\n", $out), 0, self::PII_BYTES);
        }

        return (string) @file_get_contents($file, false, null, 0, self::PII_BYTES);
    }

    /** Stream the inventory as CSV. */
    public static function csv(int $crawlId, $out): void
    {
        $cols = ['path', 'size', 'mtime', 'ctime', 'owner_name', 'sha256', 'mime', 'status', 'decision', 'proposal_source', 'pii_hits', 'io_id'];
        fputcsv($out, $cols);
        DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->orderBy('id')->select($cols)
            ->chunk(2000, function ($rows) use ($out, $cols) {
                foreach ($rows as $r) {
                    fputcsv($out, array_map(fn ($c) => self::cell($r->{$c}), $cols));
                }
            });
    }

    /** Spreadsheet formula injection guard: a leading = + - @ is made literal. */
    private static function cell($v): string
    {
        $v = (string) $v;

        return $v !== '' && str_contains('=+-@', $v[0]) && ! is_numeric($v) ? "'".$v : $v;
    }
}
