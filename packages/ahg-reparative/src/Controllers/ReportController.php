<?php

/**
 * heratio#1862 - reparative review reports and the linked-data exports of a
 * record's revisions and notes.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Controllers;

use AhgCore\Support\DropdownOptions;
use AhgReparative\Services\FieldCatalogue;
use AhgReparative\Services\LinkedDataExporter;
use AhgReparative\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(Request $request)
    {
        $range = $this->range($request);

        return view('reparative::reports', $this->reports->byCategoryAndSeverity() + [
            'progress' => $this->reports->progressByCollection(),
            'outcomes' => $this->reports->decisionsByOutcome(),
            'outcomeLabels' => DropdownOptions::resolve('reparative_decision_outcome', []),
            'audit' => $this->reports->audit($range['from'] ?? null, $range['to'] ?? null),
            'range' => $range,
        ]);
    }

    public function auditCsv(Request $request)
    {
        $range = $this->range($request);

        return response($this->reports->auditCsv($range['from'] ?? null, $range['to'] ?? null), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reparative-description-decisions.csv"',
        ]);
    }

    public function export(string $type, int $entity, string $format, LinkedDataExporter $exporter)
    {
        abort_unless(isset(FieldCatalogue::TYPES[$type]) && in_array($format, ['ric', 'linked-art'], true), 404);
        $doc = $format === 'ric' ? $exporter->ric($type, $entity, true) : $exporter->linkedArt($type, $entity, true);

        return response()->json($doc, 200, ['Content-Type' => 'application/ld+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    private function range(Request $request): array
    {
        return $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
    }
}
