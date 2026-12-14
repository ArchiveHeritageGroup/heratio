<?php

/**
 * StorageBrowseReport - the Browse Reports page (/admin/reports/browse) and
 * its Publish page.
 *
 * Before (QA, 8 Dec 2026): Search and Strongrooms Export reloaded the same
 * page (the controller read neither ?action=search nor ?export=strongrooms;
 * the two selects only set cookies nothing read), and the Publish page was
 * a placeholder whose list was always empty.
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

namespace AhgReports\Services;

use AhgCore\Constants\TermId;
use AhgCore\Support\I18nFallback;
use AhgCore\Support\TenantScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StorageBrowseReport
{
    /** Distinct strong room names and locations of the physical storage records, for the two selects. */
    public function choices(): array
    {
        $distinct = fn (string $col) => DB::table('physical_object_i18n')->whereNotNull($col)->where($col, '!=', '')
            ->distinct()->orderBy($col)->pluck($col)->all();

        return ['strongrooms' => $distinct('name'), 'locations' => $distinct('location')];
    }

    /** Physical storage records in the chosen strong room and location ('' or 'All' = any). */
    public function query(?string $strongroom, ?string $location): Builder
    {
        $culture = app()->getLocale();
        $q = DB::table('physical_object as po')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as poi', 'po.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as type_term', 'po.type_id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'po.id')
            ->select('po.id', 'slug.slug', I18nFallback::col('poi', 'name', 'name'), I18nFallback::col('poi', 'location', 'location'),
                I18nFallback::col('type_term', 'name', 'type'))
            ->orderBy(I18nFallback::col('poi', 'name'))->orderBy('po.id');
        if ($this->chosen($strongroom)) {
            $q->where(I18nFallback::col('poi', 'name'), $strongroom);
        }
        if ($this->chosen($location)) {
            $q->where(I18nFallback::col('poi', 'location'), $location);
        }

        return $q;
    }

    public static function exportHeadings(): array
    {
        return ['name' => __('Strong room / container'), 'location' => __('Location'), 'type' => __('Type')];
    }

    /** Descriptions still in draft, newest first, each linking to its record (where it is published). */
    public function drafts(int $perPage = 25)
    {
        $culture = app()->getLocale();

        return DB::table('information_object as io')
            ->join('status as st', fn ($j) => $j->on('st.object_id', '=', 'io.id')->where('st.type_id', TermId::STATUS_TYPE_PUBLICATION))
            ->join('object as o', 'o.id', '=', 'io.id')
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->where('io.id', '!=', 1)
            ->where('st.status_id', TermId::PUBLICATION_STATUS_DRAFT)
            ->tap(fn ($q) => TenantScope::apply($q, 'io.repository_id'))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as lod', 'io.level_of_description_id', $culture))
            ->select('io.id', 'io.identifier', 'slug.slug', I18nFallback::col('i18n', 'title', 'title'),
                I18nFallback::col('lod', 'name', 'level'), 'o.updated_at')
            ->orderByDesc('o.updated_at')->orderByDesc('io.id')
            ->paginate($perPage)->withQueryString();
    }

    private function chosen(?string $value): bool
    {
        return $value !== null && $value !== '' && ! in_array($value, ['All', 'Select'], true);
    }
}
