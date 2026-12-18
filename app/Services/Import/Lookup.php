<?php

/**
 * Lookup - name-to-id lookups the import screens share (heratio#1807):
 * terms by name in a taxonomy (new ones go into the term tree), event types,
 * repositories and authority records by authorized name.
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

namespace App\Services\Import;

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;

class Lookup
{
    public const TAXONOMY_EVENT_TYPE = 40;

    /** A term of the taxonomy by name (any case; the culture first, then English). */
    public static function term(string $name, int $taxonomyId, string $culture): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        $id = DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')
            ->where('term.taxonomy_id', $taxonomyId)->whereIn('term_i18n.culture', array_unique([$culture, 'en']))
            ->whereRaw('LOWER(term_i18n.name) = ?', [mb_strtolower($name)])
            ->orderByRaw('term_i18n.culture = ? DESC', [$culture])->value('term.id');

        return $id ? (int) $id : null;
    }

    /** As term(), creating the term in the taxonomy's tree when there is none. */
    public static function findOrCreateTerm(string $name, int $taxonomyId, string $culture): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        if ($id = self::term($name, $taxonomyId, $culture)) {
            return $id;
        }
        $slug = app(\AhgTermTaxonomy\Services\TermService::class)->create(['taxonomy_id' => $taxonomyId, 'name' => $name], $culture);

        return (int) DB::table('slug')->where('slug', $slug)->value('object_id');
    }

    /** An event type by name; an unknown one is added, as the source system does. */
    public static function eventType(string $name, string $culture): int
    {
        return self::findOrCreateTerm($name, self::TAXONOMY_EVENT_TYPE, $culture) ?? TermId::EVENT_TYPE_CREATION;
    }

    /** An authority record (any kind) by authorized name. */
    public static function actor(string $name, string $culture, ?string $class = null): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        $q = DB::table('actor_i18n')->join('object', 'object.id', '=', 'actor_i18n.id')
            ->whereIn('actor_i18n.culture', array_unique([$culture, 'en']))->where('actor_i18n.authorized_form_of_name', $name);
        $class ? $q->where('object.class_name', $class) : $q->whereIn('object.class_name', ['QubitActor', 'QubitDonor', 'QubitRepository', 'QubitRightsHolder']);
        $id = $q->orderBy('actor_i18n.id')->value('actor_i18n.id');

        return $id ? (int) $id : null;
    }

    /** A repository by name, created when there is none. */
    public static function repository(string $name, string $culture): ?int
    {
        return self::actor($name, $culture, 'QubitRepository')
            ?? (new \AhgRepositoryManage\Services\RepositoryService($culture))->create(['authorized_form_of_name' => trim($name)]);
    }

    /** An authority record by name, created (as a plain authority record) when there is none. */
    public static function findOrCreateActor(string $name, string $culture): ?int
    {
        return self::actor($name, $culture)
            ?? (trim($name) === '' ? null : (new \AhgActorManage\Services\ActorService($culture))->create(['authorized_form_of_name' => trim($name)]));
    }
}
