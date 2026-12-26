<?php

/**
 * DecisionReportService - reports over captured decisions (heratio#1851).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use Illuminate\Support\Facades\DB;

/**
 * Decisions by outcome class over time, failure rates, requests not decided
 * within the period allowed, and decisions with no human step. Everything can
 * be limited to one system and a date range (on the decision date, or the
 * received date for undecided requests).
 */
class DecisionReportService
{
    public function __construct(private OutcomeClasses $classes)
    {
    }

    public function filterRules(): array
    {
        return [
            'system_id' => ['nullable', 'integer', 'exists:decision_system,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'outcome' => ['nullable', 'string', 'max:50'],
            'subject_ref' => ['nullable', 'string', 'max:191'],
        ];
    }

    /** @return array<string,array<string,int>> month (Y-m) => outcome class => count */
    public function byOutcomeOverTime(array $f): array
    {
        $rows = $this->decisions($f)
            ->selectRaw("DATE_FORMAT(d.decided_at, '%Y-%m') AS month, d.outcome_class, COUNT(*) AS n")
            ->groupBy('month', 'd.outcome_class')->orderBy('month')->get();
        $out = [];
        foreach ($rows as $r) {
            $out[$r->month][$r->outcome_class] = (int) $r->n;
        }

        return $out;
    }

    /** @return array<string,array{total:int,failures:int,rate:float}> month => failure rate */
    public function failureRates(array $f): array
    {
        $failure = $this->classes->codesOfKind('failure') ?: ['-'];
        $rows = $this->decisions($f)
            ->selectRaw("DATE_FORMAT(d.decided_at, '%Y-%m') AS month, COUNT(*) AS total, SUM(CASE WHEN d.outcome_class IN ("
                .implode(',', array_fill(0, count($failure), '?')).') THEN 1 ELSE 0 END) AS failures', $failure)
            ->groupBy('month')->orderBy('month')->get();
        $out = [];
        foreach ($rows as $r) {
            $out[$r->month] = ['total' => (int) $r->total, 'failures' => (int) $r->failures,
                'rate' => $r->total ? round(100 * $r->failures / $r->total, 1) : 0.0];
        }

        return $out;
    }

    /** @return list<object> requests with no decision whose period allowed has ended */
    public function overdue(array $f, int $limit = 200): array
    {
        return DB::table('decision_request as r')
            ->join('decision_system as s', 's.id', '=', 'r.system_id')
            ->leftJoin('decision_record as d', 'd.request_id', '=', 'r.id')
            ->whereNull('d.id')->where('r.due_at', '<', now('UTC')->format('Y-m-d H:i:s'))
            ->when($f['system_id'] ?? null, fn ($q, $v) => $q->where('r.system_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('r.received_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('r.received_at', '<=', $v.' 23:59:59'))
            ->orderBy('r.due_at')->limit($limit)
            ->get(['r.id', 'r.request_ref', 'r.subject_ref', 'r.received_at', 'r.due_at', 's.name as system_name'])->all();
    }

    /** @return list<object> decisions with no human step */
    public function withoutHumanStep(array $f, int $limit = 200): array
    {
        return $this->decisions($f)->where('d.human_involved', 0)
            ->orderByDesc('d.decided_at')->limit($limit)
            ->get(['d.id', 'd.request_id', 'r.request_ref', 'd.outcome_class', 'd.decided_at', 's.name as system_name'])->all();
    }

    /** Headline counts for the dashboard. */
    public function totals(array $f): array
    {
        $byKind = ['merits' => 0, 'failure' => 0, 'no_decision' => 0];
        foreach ($this->decisions($f)->selectRaw('d.outcome_class, COUNT(*) AS n')->groupBy('d.outcome_class')->get() as $r) {
            $kind = $this->classes->kind($r->outcome_class) ?? 'merits';
            $byKind[$kind] += (int) $r->n;
        }

        return [
            'requests' => DB::table('decision_request')->when($f['system_id'] ?? null, fn ($q, $v) => $q->where('system_id', $v))->count(),
            'decisions' => array_sum($byKind),
            'by_kind' => $byKind,
            'no_human' => $this->decisions($f)->where('d.human_involved', 0)->count(),
            'overdue' => count($this->overdue($f, 100000)),
        ];
    }

    /** Recent requests for the browse list, with their decision if any. */
    public function requests(array $f, int $perPage = 50)
    {
        return DB::table('decision_request as r')
            ->join('decision_system as s', 's.id', '=', 'r.system_id')
            ->leftJoin('decision_record as d', 'd.request_id', '=', 'r.id')
            ->when($f['system_id'] ?? null, fn ($q, $v) => $q->where('r.system_id', $v))
            ->when($f['outcome'] ?? null, fn ($q, $v) => $q->where('d.outcome_class', $v))
            ->when($f['subject_ref'] ?? null, fn ($q, $v) => $q->where('r.subject_ref', $v))
            ->orderByDesc('r.received_at')
            ->select(['r.id', 'r.request_ref', 'r.subject_ref', 'r.received_at', 'r.due_at', 's.name as system_name',
                'd.outcome_class', 'd.decided_at', 'd.human_involved', 'd.disposed_at'])
            ->paginate($perPage)->withQueryString();
    }

    private function decisions(array $f)
    {
        return DB::table('decision_record as d')
            ->join('decision_request as r', 'r.id', '=', 'd.request_id')
            ->join('decision_system as s', 's.id', '=', 'd.system_id')
            ->when($f['system_id'] ?? null, fn ($q, $v) => $q->where('d.system_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('d.decided_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('d.decided_at', '<=', $v.' 23:59:59'));
    }
}
