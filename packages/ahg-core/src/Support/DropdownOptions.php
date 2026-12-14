<?php

/**
 * DropdownOptions - shared ahg_dropdown / research_dmp option loaders.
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

namespace AhgCore\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared, table-backed option loaders. The body of `resolve()` was
 * copy-pasted verbatim into seven ahg-research services' private
 * dropdownOptions() method; `forProjectDmp()` into three of them as
 * dmpOptions(). They now delegate here (signatures unchanged, so call
 * sites are untouched). Deliberately NOT cached - two of the callers
 * (DmpService, ResearchOutputService) are container singletons, and a
 * per-instance cache on a singleton could serve stale vocabulary inside
 * a long-running queue worker.
 */
class DropdownOptions
{
    /**
     * ahg_dropdown rows for a taxonomy as code => label, in sort order.
     * Returns $fallback if the table is absent, the taxonomy is empty,
     * or anything throws.
     *
     * @param  array<string,string>  $fallback
     * @return array<string,string>
     */
    public static function resolve(string $taxonomy, array $fallback): array
    {
        try {
            if (! Schema::hasTable('ahg_dropdown')) {
                return $fallback;
            }
            $rows = DB::table('ahg_dropdown')
                ->where('taxonomy', $taxonomy)
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->get(['code', 'label']);

            if ($rows->isEmpty()) {
                return $fallback;
            }

            $out = [];
            foreach ($rows as $r) {
                $out[(string) $r->code] = (string) $r->label;
            }

            return $out;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * The allowed codes of a taxonomy, for Rule::in() validation. Falls back
     * to $fallback (the codes the column has always held) when the taxonomy
     * is missing, so validation never accepts everything by accident.
     *
     * @param  array<int,string>  $fallback
     * @return array<int,string>
     */
    public static function codes(string $taxonomy, array $fallback): array
    {
        return array_map('strval', array_keys(self::resolve($taxonomy, array_fill_keys($fallback, ''))));
    }

    /**
     * Options for a value the code acts on (a workflow status, a page size):
     * the Dropdown Manager supplies the labels, the order and which codes are
     * switched on, but only codes in $known are offered, since the code has
     * no behaviour for any other. A known code the taxonomy does not hold at
     * all is still offered with its $known label; one switched off there is
     * not.
     *
     * @param  array<string,string>  $known  code => fallback label
     * @return array<string,string>
     */
    public static function known(string $taxonomy, array $known): array
    {
        $active = array_intersect_key(self::resolve($taxonomy, []), $known);
        try {
            $held = Schema::hasTable('ahg_dropdown')
                ? DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->pluck('code')->map(fn ($c) => (string) $c)->all()
                : [];
        } catch (\Throwable $e) {
            $held = [];
        }

        return $active + array_diff_key($known, array_flip($held));
    }

    /**
     * ahg_dropdown rows grouped by metadata.group (for <optgroup>), as
     * group => [code => label]; rows without a group go under ''. Returns
     * $fallback (same shape) when the taxonomy is missing or empty.
     *
     * @param  array<string,array<string,string>>  $fallback
     * @return array<string,array<string,string>>
     */
    public static function grouped(string $taxonomy, array $fallback): array
    {
        try {
            if (! Schema::hasTable('ahg_dropdown')) {
                return $fallback;
            }
            $rows = DB::table('ahg_dropdown')
                ->where('taxonomy', $taxonomy)
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->get(['code', 'label', 'metadata']);
            if ($rows->isEmpty()) {
                return $fallback;
            }
            $out = [];
            foreach ($rows as $r) {
                $meta = json_decode((string) $r->metadata, true);
                $group = is_array($meta) ? (string) ($meta['group'] ?? '') : '';
                $out[$group][(string) $r->code] = (string) $r->label;
            }

            return $out;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * research_dmp rows for a project as id => title, newest first.
     * Returns [] if the table is absent or anything throws.
     *
     * @return array<int,string>
     */
    public static function forProjectDmp(int $projectId): array
    {
        try {
            if (! Schema::hasTable('research_dmp')) {
                return [];
            }
            $rows = DB::table('research_dmp')
                ->where('project_id', $projectId)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get(['id', 'title']);

            $out = [];
            foreach ($rows as $r) {
                $out[(int) $r->id] = (string) $r->title;
            }

            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
