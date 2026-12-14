<?php

/**
 * IngestParentResolver - where a committed row goes in the hierarchy, from
 * the session's Hierarchy Placement choice (PSIS IngestCommitService::
 * resolveParentId).
 *
 * Before (QA, 8 Dec 2026) the commit used the session's parent_id for every
 * row whatever was chosen: "Create a new parent record" imported everything
 * at the top level and created no parent, and "Use hierarchy from CSV"
 * ignored the rows' parentId.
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

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

class IngestParentResolver
{
    /**
     * The parent id for $row (null = top level). For 'new' the parent is
     * created on the first row and kept on the session, so every row of the
     * batch lands under the same one.
     */
    public function resolve(object $row, object $session, callable $resolveLevel): ?int
    {
        switch ($session->parent_placement ?? null) {
            case 'new':
                if (empty($session->parent_id)) {
                    $session->parent_id = $this->createParent($session, $resolveLevel);
                }

                return (int) $session->parent_id;

            case 'csv_hierarchy':
                $ref = trim((string) ($row->parent_id_ref ?? ''));
                if ($ref !== '') {
                    $inBatch = DB::table('ingest_row')->where('session_id', $session->id)->where('legacy_id', $ref)->first();
                    if ($inBatch) {
                        if (! $inBatch->created_atom_id) {
                            throw new \RuntimeException("Row {$row->row_number}: parent {$ref} was not imported, so this row was skipped");
                        }

                        return (int) $inBatch->created_atom_id;
                    }
                    $bySlug = DB::table('slug')->where('slug', $ref)->value('object_id');
                    if ($bySlug && DB::table('information_object')->where('id', $bySlug)->exists()) {
                        return (int) $bySlug;
                    }
                }

                return $session->parent_id ? (int) $session->parent_id : null;

            default:
                return $session->parent_id ? (int) $session->parent_id : null;
        }
    }

    private function createParent(object $session, callable $resolveLevel): int
    {
        $level = (string) ($session->new_parent_level ?: 'Fonds');
        $id = (int) \AhgInformationObjectManage\Services\InformationObjectService::create(array_filter([
            'title' => (string) ($session->new_parent_title ?: $session->title ?: __('Imported records')),
            'repository_id' => $session->repository_id ?? null,
            'level_of_description_id' => $resolveLevel($level),
            'source_standard' => $session->standard ?? null,
        ], fn ($v) => $v !== null && $v !== ''), 'en');
        DB::table('ingest_session')->where('id', $session->id)->update(['parent_id' => $id, 'updated_at' => now()]);

        return $id;
    }
}
