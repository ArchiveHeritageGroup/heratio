<?php

/**
 * BrowseFacets - GLAM browse facets: denormalised and cached facets and live, time-capped facet counts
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

namespace AhgDisplay\Controllers\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use AhgCore\Services\SettingHelper;
use AhgCore\Support\I18nFallback;

/**
 * GLAM browse facets: denormalised and cached facets and live, time-capped facet counts
 *
 * Split out of DisplayController with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait BrowseFacets
{
    /**
     * Pattern C - read facet term relations from ahg_io_facet_denorm sidecar
     * instead of joining object_term_relation → term, when the flag is on.
     * See docs/adr/0001-atom-base-schema-readonly-sidecar-pattern.md.
     */
    protected function useDenormFacets(): bool
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        // The flag is seeded into ahg_settings (AhgDisplayServiceProvider); SettingHelper
        // reads the base `setting` table, where it never exists, so it was always off.
        return $cached = \AhgCore\Services\AhgSettingsService::getBool('ahg_display_use_facet_denorm', false);
    }

    /**
     * Get cached facet data from display_facet_cache table.
     *
     * @param string $facetType The facet type, e.g. 'subject', 'subject_all', 'glam_type', 'glam_type_all'
     * @param string|null $nameField Override for the name field in returned objects (default: 'name')
     * @return array Array of facet objects with id, name, and count
     */
    protected function getCachedFacet(string $facetType, ?string $nameField = null): array
    {
        $results = DB::table('display_facet_cache')
            ->where('facet_type', $facetType)
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        if ($results->isEmpty()) {
            return [];
        }

        // Strip _all suffix to determine base type for field mapping
        $baseType = str_replace('_all', '', $facetType);
        $nameField = $nameField ?? 'name';

        return $results->map(function ($row) use ($nameField, $baseType) {
            $obj = new \stdClass();
            // For glam_type and media_type, use term_name as the primary field (no id)
            if (in_array($baseType, ['glam_type', 'media_type'])) {
                $obj->$nameField = $row->term_name;
            } else {
                $obj->id = $row->term_id;
                $obj->$nameField = $row->term_name;
            }
            $obj->count = $row->count;
            return $obj;
        })->toArray();
    }

    /**
     * Live facet counts, cached like the result count and capped in time: a
     * search page runs eight of these over the whole catalogue, and on a large
     * one (ANC, 5 Nov 2026) they took 4-5 s each and held every PHP worker.
     */
    protected function getLiveFacet(string $dimension): array
    {
        // A crawler gets no sidebar counts. It follows every filter combination
        // once, so nothing it caused to be counted or saved was ever used again:
        // at ANC (30 Nov 2026) it left 2.9 million cache files a day.
        if (! $this->isAuthenticated && \AhgCore\Services\DeliveryLog::isCrawler()) {
            return [];
        }
        $ttl = \AhgCore\Services\AhgSettingsService::getInt('ahg_display_count_cache_ttl', 300);
        $key = 'ahg_display:facet:'.md5(serialize([$dimension, app()->getLocale(), $this->viewerIsStaff(), $this->typeFilter,
            \Illuminate\Support\Arr::except(request()->query(), ['page', 'sort', 'sortDir', 'dir', 'view', 'limit'])]));
        $mysql = DB::connection()->getDriverName() === 'mysql';
        $compute = function () use ($dimension, $mysql) {
            $mysql && DB::statement('SET SESSION max_execution_time = '.max(0, self::$liveFacetMaxMs));
            try {
                return $this->computeLiveFacet($dimension);
            } finally {
                $mysql && DB::statement('SET SESSION max_execution_time = DEFAULT');
            }
        };
        // A count over the cap comes back empty and is cached empty too, so a
        // slow facet is not retried by every visitor.
        try {
            return $ttl > 0 ? Cache::remember($key, $ttl, $compute) : $compute();
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function computeLiveFacet(string $dimension): array
    {
        // #errorlog - a facet is a sidebar convenience; a DB hiccup (transient
        // 're-prepare' / table-cache eviction during nightly maintenance) must
        // drop just this facet, never 500 the whole browse page.
        try {
        $culture = app()->getLocale();

        // The type facet must always expose every sibling bucket so the user
        // can pivot between sectors. If we let applyFilters() pin the query
        // to the currently-selected type (eg. default_sector='archive'), the
        // GROUP BY collapses to a single row and the sidebar reads as a
        // single locked option. Drop the type filter for this dimension only.
        //
        // Library-only dimensions (material_type / condition_grade /
        // acquisition_method / circulation_status) need the same treatment:
        // when default_sector='archive', honoring the type filter excludes
        // every library_item from the count and the facet vanishes, even
        // though the user *would* want to pivot to library by clicking it.
        $libraryDimensions = ['material_type', 'condition_grade', 'acquisition_method', 'circulation_status'];
        $excludeTypeFilter = $dimension === 'type' || in_array($dimension, $libraryDimensions, true);
        $savedTypeFilter = $this->typeFilter;
        if ($excludeTypeFilter) {
            $this->typeFilter = null;
        }

        $query = DB::table('information_object as io')
            ->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id')
            ->where('io.id', '>', 1);

        $this->applyFilters($query);

        if ($excludeTypeFilter) {
            $this->typeFilter = $savedTypeFilter;
        }

        switch ($dimension) {
            case 'type':
                $query->select('doc.object_type as facet_id', DB::raw('doc.object_type as facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->whereNotNull('doc.object_type')
                    ->groupBy('doc.object_type');
                return $query->orderByDesc('cnt')->limit(10)->get()->map(function ($r) {
                    $obj = new \stdClass();
                    $obj->object_type = $r->facet_name;
                    $obj->count = $r->cnt;
                    return $obj;
                })->toArray();

            case 'creator':
                $query->join('event as ef', 'ef.object_id', '=', 'io.id')
                    ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'ef.actor_id', $culture, required: true))
                    ->select('ef.actor_id as facet_id', I18nFallback::col('ai', 'authorized_form_of_name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->groupBy('ef.actor_id', I18nFallback::col('ai', 'authorized_form_of_name'));
                break;

            case 'subject':
                if ($this->useDenormFacets()) {
                    $query->join('ahg_io_facet_denorm as fd_s', function ($j) {
                            $j->on('fd_s.io_id', '=', 'io.id')->where('fd_s.taxonomy_id', '=', 35);
                        })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tis', 'fd_s.term_id', $culture, required: true))
                        ->select('fd_s.term_id as facet_id', I18nFallback::col('tis', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('fd_s.term_id', I18nFallback::col('tis', 'name'));
                } else {
                    $query->join('object_term_relation as otr_s', 'otr_s.object_id', '=', 'io.id')
                        ->join('term as ts', function ($j) { $j->on('otr_s.term_id', '=', 'ts.id')->where('ts.taxonomy_id', '=', 35); })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tis', 'ts.id', $culture, required: true))
                        ->select('ts.id as facet_id', I18nFallback::col('tis', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('ts.id', I18nFallback::col('tis', 'name'));
                }
                break;

            case 'place':
                if ($this->useDenormFacets()) {
                    $query->join('ahg_io_facet_denorm as fd_p', function ($j) {
                            $j->on('fd_p.io_id', '=', 'io.id')->where('fd_p.taxonomy_id', '=', 42);
                        })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tip', 'fd_p.term_id', $culture, required: true))
                        ->select('fd_p.term_id as facet_id', I18nFallback::col('tip', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('fd_p.term_id', I18nFallback::col('tip', 'name'));
                } else {
                    $query->join('object_term_relation as otr_p', 'otr_p.object_id', '=', 'io.id')
                        ->join('term as tp', function ($j) { $j->on('otr_p.term_id', '=', 'tp.id')->where('tp.taxonomy_id', '=', 42); })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tip', 'tp.id', $culture, required: true))
                        ->select('tp.id as facet_id', I18nFallback::col('tip', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('tp.id', I18nFallback::col('tip', 'name'));
                }
                break;

            case 'genre':
                if ($this->useDenormFacets()) {
                    $query->join('ahg_io_facet_denorm as fd_g', function ($j) {
                            $j->on('fd_g.io_id', '=', 'io.id')->where('fd_g.taxonomy_id', '=', 78);
                        })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tig', 'fd_g.term_id', $culture, required: true))
                        ->select('fd_g.term_id as facet_id', I18nFallback::col('tig', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('fd_g.term_id', I18nFallback::col('tig', 'name'));
                } else {
                    $query->join('object_term_relation as otr_g', 'otr_g.object_id', '=', 'io.id')
                        ->join('term as tg', function ($j) { $j->on('otr_g.term_id', '=', 'tg.id')->where('tg.taxonomy_id', '=', 78); })
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as tig', 'tg.id', $culture, required: true))
                        ->select('tg.id as facet_id', I18nFallback::col('tig', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                        ->groupBy('tg.id', I18nFallback::col('tig', 'name'));
                }
                break;

            case 'level':
                $query->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as til', 'io.level_of_description_id', $culture, required: true))
                    ->whereNotNull('io.level_of_description_id')
                    ->select('io.level_of_description_id as facet_id', I18nFallback::col('til', 'name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->groupBy('io.level_of_description_id', I18nFallback::col('til', 'name'));
                break;

            case 'repository':
                $query->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as rai', 'io.repository_id', $culture, required: true))
                    ->whereNotNull('io.repository_id')
                    ->select('io.repository_id as facet_id', I18nFallback::col('rai', 'authorized_form_of_name', 'facet_name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->groupBy('io.repository_id', I18nFallback::col('rai', 'authorized_form_of_name'));
                break;

            case 'material_type':
            case 'condition_grade':
            case 'acquisition_method':
            case 'circulation_status':
                $libCol = $dimension;
                $query->join('library_item as li_f', 'li_f.information_object_id', '=', 'io.id')
                    ->whereNotNull("li_f.{$libCol}")
                    ->where("li_f.{$libCol}", '!=', '')
                    ->select("li_f.{$libCol} as facet_id", DB::raw("li_f.{$libCol} as facet_name"), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->groupBy("li_f.{$libCol}");
                return $query->orderByDesc('cnt')->limit(30)->get()->map(function ($r) use ($libCol) {
                    $obj = new \stdClass();
                    $obj->id = $r->facet_id;
                    $obj->name = $r->facet_name;
                    $obj->count = $r->cnt;
                    return $obj;
                })->toArray();

            case 'media_type':
                $query->join('digital_object as dof', function ($j) {
                        $j->on('dof.object_id', '=', 'io.id')->whereNull('dof.parent_id');
                    })
                    ->select(DB::raw("SUBSTRING_INDEX(dof.mime_type, '/', 1) as facet_id"), DB::raw("SUBSTRING_INDEX(dof.mime_type, '/', 1) as facet_name"), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                    ->groupBy(DB::raw("SUBSTRING_INDEX(dof.mime_type, '/', 1)"));
                return $query->orderByDesc('cnt')->limit(10)->get()->map(function ($r) {
                    $obj = new \stdClass();
                    $obj->media_type = $r->facet_name;
                    $obj->count = $r->cnt;
                    return $obj;
                })->toArray();

            default:
                return [];
        }

        return $query->orderByDesc('cnt')->limit(10)->get()->map(function ($r) {
            $obj = new \stdClass();
            $obj->id = $r->facet_id;
            $obj->name = $r->facet_name;
            $obj->count = $r->cnt;
            return $obj;
        })->toArray();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[browse] facet "'.$dimension.'" dropped: '.$e->getMessage());
            return [];
        }
    }
}
