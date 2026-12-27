<?php

/**
 * heratio#1862 - reparative review reports: matches by category and severity,
 * progress by collection, decisions by outcome, and the decision audit for a
 * collections committee (also as CSV).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** @return array{rows:\Illuminate\Support\Collection,categories:array,severities:array} */
    public function byCategoryAndSeverity(): array
    {
        $rows = DB::table('reparative_match')->select('category', 'severity', 'status', DB::raw('COUNT(*) AS n'))
            ->groupBy('category', 'severity', 'status')->get();

        return [
            'rows' => $rows,
            'categories' => DropdownOptions::resolve(PackService::CATEGORY_TAXONOMY, []),
            'severities' => DropdownOptions::resolve(PackService::SEVERITY_TAXONOMY, ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low']),
        ];
    }

    public function progressByCollection()
    {
        return DB::table('reparative_match as m')
            ->select('m.collection_id', DB::raw('(SELECT title FROM information_object_i18n t WHERE t.id = m.collection_id AND t.title IS NOT NULL LIMIT 1) AS title'),
                DB::raw('COUNT(*) AS total'), DB::raw("SUM(m.status = 'open') AS open_count"), DB::raw("SUM(m.status = 'deferred') AS deferred_count"),
                DB::raw("SUM(m.status IN ('accepted','edited','kept')) AS decided_count"))
            ->groupBy('m.collection_id')->orderByDesc('total')->get();
    }

    public function decisionsByOutcome()
    {
        return DB::table('reparative_decision')->select('outcome', DB::raw('COUNT(*) AS n'))->groupBy('outcome')->get();
    }

    /** Decisions for the audit report, newest first, optionally in a date range. */
    public function audit(?string $from = null, ?string $to = null)
    {
        return DB::table('reparative_decision as d')->leftJoin('user as u', 'u.id', '=', 'd.reviewer_id')
            ->when($from, fn ($q) => $q->where('d.decided_at', '>=', $from.' 00:00:00'))
            ->when($to, fn ($q) => $q->where('d.decided_at', '<=', $to.' 23:59:59'))
            ->select('d.*', 'u.username as reviewer')->orderByDesc('d.decided_at')->orderByDesc('d.id')->get();
    }

    public function auditCsv(?string $from = null, ?string $to = null): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['Decided', 'Record type', 'Record', 'Title', 'Field', 'Language', 'Outcome', 'Reason', 'Words', 'Guideline pack', 'Pack version', 'Rule', 'Reviewer', 'Version', 'AI assisted'], ',', '"', '');
        $outcomes = DropdownOptions::resolve('reparative_decision_outcome', []);
        foreach ($this->audit($from, $to) as $d) {
            $row = [$d->decided_at, FieldCatalogue::label($d->entity_type), $d->entity_id, FieldCatalogue::describe($d->entity_type, (int) $d->entity_id)['title'],
                FieldCatalogue::fieldLabel($d->entity_type, $d->field_name), $d->culture, $outcomes[$d->outcome] ?? $d->outcome, (string) $d->reason,
                (string) $d->matched_text, (string) $d->pack_code, (string) $d->pack_version, (string) $d->rule_key, (string) $d->reviewer,
                (string) $d->version_number, $d->ai_assisted ? 'yes' : 'no'];
            fputcsv($fh, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v, $row), ',', '"', '');
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
