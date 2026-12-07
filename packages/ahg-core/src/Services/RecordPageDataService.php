<?php

/**
 * RecordPageDataService - Service for Heratio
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

namespace AhgCore\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blocks shared by the archival description and library record pages, read in
 * a fixed number of queries. The pages used to run these from Blade with a
 * lookup per rights statement, granted right and physical object.
 */
class RecordPageDataService
{
    /**
     * PREMIS rights statements on a record (relation type 168) with their basis,
     * copyright status, rights holder and granted rights resolved - names in the
     * page culture only, exactly as the per-row lookups were.
     */
    public static function premisRights(int $objectId, string $culture): Collection
    {
        $rights = DB::table('rights')
            ->join('relation', function ($j) use ($objectId) {
                $j->on('rights.id', '=', 'relation.subject_id')
                    ->where('relation.object_id', '=', $objectId)
                    ->where('relation.type_id', '=', 168);
            })
            ->leftJoin('rights_i18n', function ($j) use ($culture) {
                $j->on('rights.id', '=', 'rights_i18n.id')->where('rights_i18n.culture', '=', $culture);
            })
            ->select('rights.*', 'rights_i18n.rights_note', 'rights_i18n.copyright_note',
                'rights_i18n.license_terms', 'rights_i18n.license_note',
                'rights_i18n.statute_note', 'rights_i18n.identifier_type',
                'rights_i18n.identifier_value')
            ->get();
        if ($rights->isEmpty()) {
            return $rights;
        }

        $granted = DB::table('granted_right')->whereIn('rights_id', $rights->pluck('id')->all())->orderBy('id')->get()->groupBy('rights_id');

        $termIds = $rights->pluck('basis_id')->merge($rights->pluck('copyright_status_id'))
            ->merge($granted->flatten(1)->pluck('act_id'))->filter()->unique()->values()->all();
        $terms = $termIds
            ? DB::table('term_i18n')->whereIn('id', $termIds)->where('culture', $culture)->pluck('name', 'id')
            : collect();
        $holderIds = $rights->pluck('rights_holder_id')->filter()->unique()->values()->all();
        $holders = $holderIds
            ? DB::table('actor_i18n')->whereIn('id', $holderIds)->where('culture', $culture)->pluck('authorized_form_of_name', 'id')
            : collect();

        return $rights->map(function ($r) use ($granted, $terms, $holders) {
            $r->basis_name = $r->basis_id ? ($terms[$r->basis_id] ?? null) : null;
            $r->copyright_status_name = $r->copyright_status_id ? ($terms[$r->copyright_status_id] ?? null) : null;
            $r->rights_holder_name = $r->rights_holder_id ? ($holders[$r->rights_holder_id] ?? null) : null;
            $r->granted = ($granted[$r->id] ?? collect())->values()->map(function ($gr) use ($terms) {
                $gr->act_name = $gr->act_id ? ($terms[$gr->act_id] ?? null) : null;
                $gr->restriction_label = match ((int) ($gr->restriction ?? -1)) { 0 => 'Allow', 1 => 'Disallow', 2 => 'Conditional', default => '' };

                return $gr;
            });

            return $r;
        });
    }

    /**
     * Physical storage linked to a record (relation type 161) with each
     * container's slug, type name (page culture) and extended location row
     * (as an array, empty when none) attached as po_slug / po_type_name / po_ext.
     */
    public static function physicalStorage(int $objectId, string $culture): Collection
    {
        $rows = DB::table('relation')
            ->where('relation.object_id', $objectId)
            ->where('relation.type_id', 161)
            ->join('physical_object', 'relation.subject_id', '=', 'physical_object.id')
            ->leftJoin('physical_object_i18n', function ($join) use ($culture) {
                $join->on('physical_object.id', '=', 'physical_object_i18n.id')
                    ->where('physical_object_i18n.culture', '=', $culture);
            })
            ->select('physical_object.*', 'physical_object_i18n.name as po_name', 'physical_object_i18n.location as po_location')
            ->get();
        if ($rows->isEmpty()) {
            return $rows;
        }

        $ids = $rows->pluck('id')->unique()->values()->all();
        $slugs = DB::table('slug')->whereIn('object_id', $ids)->orderBy('id')->get(['object_id', 'slug'])
            ->unique('object_id')->pluck('slug', 'object_id');
        $typeIds = $rows->pluck('type_id')->filter()->unique()->values()->all();
        $types = $typeIds
            ? DB::table('term_i18n')->whereIn('id', $typeIds)->where('culture', $culture)->pluck('name', 'id')
            : collect();
        $ext = Schema::hasTable('physical_object_extended')
            ? DB::table('physical_object_extended')->whereIn('physical_object_id', $ids)->orderBy('id')->get()
                ->unique('physical_object_id')->keyBy('physical_object_id')
            : collect();

        return $rows->map(function ($po) use ($slugs, $types, $ext) {
            $po->po_slug = $slugs[$po->id] ?? null;
            $po->po_type_name = ($po->type_id ?? null) ? ($types[$po->type_id] ?? null) : null;
            $po->po_ext = isset($ext[$po->id]) ? (array) $ext[$po->id] : [];

            return $po;
        });
    }

    /**
     * The embargo in force today for a record, or null. Same rule as the
     * archival record page (EmbargoScope::current): a lifted, expired or
     * out-of-date embargo is not shown as active.
     */
    public static function currentEmbargo(int $objectId): ?object
    {
        if (! Schema::hasTable('embargo')) {
            return null;
        }

        return \AhgCore\Support\EmbargoScope::current(DB::table('embargo')->where('object_id', $objectId))
            ->orderByDesc('created_at')
            ->first();
    }
}
