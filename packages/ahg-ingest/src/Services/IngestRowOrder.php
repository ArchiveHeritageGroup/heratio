<?php

/**
 * IngestRowOrder - rows of a file with legacyId / parentId, parents first.
 *
 * A child can only be placed under a record that exists, so parents are
 * created before their children whatever the order in the file. What no order
 * can fix (a row that is its own parent, or a chain that loops) is reported by
 * problems() at the Validate step.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IngestRowOrder
{
    /** The same rows; a row follows its parent, the file order is kept otherwise. */
    public static function parentsFirst(Collection $rows): Collection
    {
        $byLegacy = self::byLegacy($rows);
        $out = [];
        foreach ($rows as $row) {
            $chain = [];
            for ($r = $row; $r && ! isset($out[$r->id]) && ! isset($chain[$r->id]); $r = $byLegacy[(string) $r->parent_id_ref] ?? null) {
                $chain[$r->id] = $r;
            }
            foreach (array_reverse($chain, true) as $id => $r) {
                $out[$id] = $r;
            }
        }

        return collect(array_values($out));
    }

    /** @return array<int, string> row number => what is wrong with its parent */
    public static function problems(int $sessionId): array
    {
        $rows = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)
            ->orderBy('row_number')->get(['id', 'row_number', 'legacy_id', 'parent_id_ref']);
        $byLegacy = self::byLegacy($rows);
        $problems = [];
        foreach ($rows as $row) {
            $seen = [];
            for ($r = $byLegacy[(string) $row->parent_id_ref] ?? null; $r && ! isset($seen[$r->id]); $r = $byLegacy[(string) $r->parent_id_ref] ?? null) {
                if ($r->id === $row->id) {
                    $problems[(int) $row->row_number] = __('The parents of this row lead back to the row itself (parent ID :id).', ['id' => $row->parent_id_ref]);
                    break;
                }
                $seen[$r->id] = true;
            }
        }

        return $problems;
    }

    private static function byLegacy(Collection $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if ((string) $row->legacy_id !== '') {
                $out[(string) $row->legacy_id] ??= $row;
            }
        }

        return $out;
    }
}
