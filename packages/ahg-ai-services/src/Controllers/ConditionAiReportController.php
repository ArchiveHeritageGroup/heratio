<?php

/**
 * ConditionAiReportController - history of AI condition assessments and the
 * API clients that asked for them (heratio#1808, heratio#1809). Kept out of
 * ConditionAiController so that file does not grow (audit H-26).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAiServices\Controllers;

use AhgAiServices\Services\ConditionAiHistoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ConditionAiReportController extends Controller
{
    private const PER_PAGE = 25;

    public function history(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'grade' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:30',
            'source' => 'nullable|string|max:50',
            'client' => ['nullable', 'regex:/^(none|[0-9]+)$/'],
            'user' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
            'format' => 'nullable|in:csv',
        ]);
        $filters = array_map(fn ($v) => (string) $v, array_intersect_key($filters, array_flip(ConditionAiHistoryService::FILTERS)));
        $rows = ConditionAiHistoryService::rows($filters, (int) Auth::id());

        if ($request->query('format') === 'csv') {
            return $this->csv($rows);
        }

        $pages = max(1, (int) ceil($rows->count() / self::PER_PAGE));
        $page = min($pages, (int) $request->query('page', 1) ?: 1);

        return view('ahg-ai-services::condition-history', [
            'rows' => $rows->forPage($page, self::PER_PAGE),
            'total' => $rows->count(),
            'page' => $page,
            'pages' => $pages,
            'filters' => $filters,
            'choices' => ConditionAiHistoryService::choices(),
        ]);
    }

    public function clients()
    {
        return view('ahg-ai-services::condition-clients', [
            'clients' => ConditionAiHistoryService::clients((int) Auth::id()),
        ]);
    }

    private function csv($rows)
    {
        $cell = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v; // no spreadsheet formulas
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['id', 'date', 'record', 'slug', 'score', 'grade', 'damage_count', 'model_version', 'source', 'review_status', 'run_by', 'confirmed_by', 'confirmed_at', 'client']);
        foreach ($rows as $r) {
            fputcsv($out, array_map($cell, [
                $r->id, $r->created_at, $r->object_title ?? '', $r->object_slug ?? '', $r->overall_score, $r->condition_grade,
                $r->damage_count, $r->model_version ?? '', $r->source ?? '', ConditionAiHistoryService::status($r),
                $r->run_by ?? '', $r->confirmed_by_name ?? '', $r->confirmed_at ?? '', $r->client_name ?? '',
            ]));
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ai-condition-history-'.date('Y-m-d').'.csv"',
        ]);
    }
}
