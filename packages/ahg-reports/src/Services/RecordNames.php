<?php

/**
 * RecordNames - name, identifier and address of records of any type, by id.
 *
 * The reports over mixed record types (Recent updates, the audit reports)
 * only have an object id per row. This looks the rest up, one query per
 * record type for a whole page of rows.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgReports\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

class RecordNames
{
    /** table => [i18n table, name column, identifier column, address prefix] */
    private const TYPES = [
        'information_object' => ['information_object_i18n', 'title', 'identifier', '/'],
        'repository' => ['actor_i18n', 'authorized_form_of_name', 'identifier', '/repository/'],
        'donor' => ['actor_i18n', 'authorized_form_of_name', null, '/donor/'],
        'user' => [null, 'username', null, '/user/'],
        'actor' => ['actor_i18n', 'authorized_form_of_name', 'description_identifier', '/actor/'],
        'accession' => ['accession_i18n', 'title', 'identifier', '/accession/'],
        'physical_object' => ['physical_object_i18n', 'name', null, '/physicalobject/'],
        'term' => ['term_i18n', 'name', null, '/term/'],
    ];

    /**
     * @param  iterable<int|string|null>  $ids
     * @return array<int, object{name: ?string, identifier: ?string, url: ?string}>
     */
    public static function for(iterable $ids, ?string $culture = null): array
    {
        $left = collect($ids)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $out = [];
        // Repositories, donors and users are also rows of actor, so they go first.
        foreach (self::TYPES as $table => [$i18n, $name, $identifier, $prefix]) {
            if ($left === []) {
                break;
            }
            $rows = DB::table($table)->whereIn("{$table}.id", $left)
                ->leftJoin('slug', 'slug.object_id', '=', "{$table}.id")
                // A leftover actor row of another type has no authority page to link to.
                ->when($table === 'actor', fn ($q) => $q->join('object', fn ($j) => $j->on('object.id', '=', 'actor.id')->where('object.class_name', 'QubitActor')))
                ->when($i18n, fn ($q) => I18nFallback::join($q, $i18n, "{$table}.id", $culture ?? app()->getLocale()))
                ->get(["{$table}.id", 'slug.slug',
                    $i18n ? I18nFallback::col($i18n, $name, 'name') : "{$table}.{$name} as name",
                    $identifier ? "{$table}.{$identifier} as identifier" : DB::raw('NULL as identifier')]);
            foreach ($rows as $r) {
                $out[(int) $r->id] = (object) ['name' => $r->name, 'identifier' => $r->identifier, 'url' => $r->slug ? url($prefix.$r->slug) : null];
            }
            $left = array_values(array_diff($left, array_keys($out)));
        }

        return $out;
    }
}
