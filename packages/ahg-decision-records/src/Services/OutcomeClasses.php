<?php

/**
 * OutcomeClasses - the outcome classes a decision may carry (heratio#1851).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use Illuminate\Support\Facades\DB;

/**
 * Read from the Dropdown Manager (taxonomy decision_outcome_class). Each class
 * has a kind in its metadata: merits (decided on the merits), failure (the
 * system failed and fell back to a default) or no_decision (never decided).
 * The kind is what lets a refusal on the merits be told apart from a failure
 * that came out as "declined".
 */
class OutcomeClasses
{
    public const TAXONOMY = 'decision_outcome_class';

    public const KINDS = ['merits', 'failure', 'no_decision'];

    /** @var array<string,array{label:string,kind:string,color:?string}>|null */
    private ?array $cache = null;

    /** @return array<string,array{label:string,kind:string,color:?string}> active classes by code */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $this->cache = [];
        $rows = DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->where('is_active', 1)
            ->orderBy('sort_order')->get(['code', 'label', 'color', 'metadata']);
        foreach ($rows as $r) {
            $meta = json_decode((string) $r->metadata, true) ?: [];
            $kind = in_array($meta['kind'] ?? null, self::KINDS, true) ? $meta['kind'] : 'merits';
            $this->cache[$r->code] = ['label' => $r->label, 'kind' => $kind, 'color' => $r->color];
        }

        return $this->cache;
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_keys($this->all());
    }

    public function label(?string $code): string
    {
        return $this->all()[$code]['label'] ?? (string) $code;
    }

    public function kind(?string $code): ?string
    {
        return $this->all()[$code]['kind'] ?? null;
    }

    /** @return list<string> codes of one kind */
    public function codesOfKind(string $kind): array
    {
        return array_keys(array_filter($this->all(), fn ($c) => $c['kind'] === $kind));
    }
}
