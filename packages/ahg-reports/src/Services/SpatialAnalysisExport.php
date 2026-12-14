<?php

/**
 * SpatialAnalysisExport - records with coordinates, for GIS work.
 *
 * Port of the PSIS SpatialAnalysisExport (ahgReportsPlugin). Before (QA,
 * 8 Dec 2026) the form sent top_level_only, require_coordinates, places[],
 * level_of_description, subject_filter_terms, coordinate_source, the
 * latitude/longitude property names and the tradition term lists, while the
 * controller read topLevelOnly, requireCoordinates, place, level and
 * subjects: no filter had any effect, the coordinate source was ignored and
 * is_painted / is_engraved were always FALSE.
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

use AhgCore\Services\DisclosureGate;
use AhgCore\Support\I18nFallback;
use AhgCore\Support\TenantScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SpatialAnalysisExport
{
    private const ROOT_ID = 1;

    private const TAXONOMY_SUBJECT = 35;

    private const TAXONOMY_PLACE = 42;

    /** Subjects and genre both carry technique terms (PSIS). */
    private const ACCESS_POINT_TAXONOMIES = [35, 78];

    /** Full term names, matched whole (PSIS: substrings classified "Paintshop Shelter" as painted). */
    public const PAINTED_TERMS = ['Rock painting', 'Painting', 'Paintings', 'Brush painted', 'Finger painted', 'Painted engraving'];

    public const ENGRAVED_TERMS = ['Rock engraving', 'Engraving', 'Engravings', 'Pecking', 'Pecked', 'Incision', 'Incising', 'Painted engraving'];

    /** source => [label, table it needs, latitude column, longitude column]. */
    private const SOURCES = [
        'property' => ['Property table (custom fields)', 'property_i18n', 'COALESCE(prop_lat_i18n.value, prop_lat_i18n_fb.value)', 'COALESCE(prop_lng_i18n.value, prop_lng_i18n_fb.value)'],
        'nmmz_site' => ['Archaeological site records', 'nmmz_archaeological_site', 'nmmz.gps_latitude', 'nmmz.gps_longitude'],
        'dam_metadata' => ['Image metadata (IPTC / EXIF GPS)', 'dam_iptc_metadata', 'dim.gps_latitude', 'dim.gps_longitude'],
        'contact_info' => ['Repository contact information', 'contact_information', 'ci.latitude', 'ci.longitude'],
    ];

    public function __construct(private DisclosureGate $gate)
    {
    }

    /** Coordinate sources this installation has the tables for: code => label. */
    public function sources(): array
    {
        $out = [];
        foreach (self::SOURCES as $code => [$label, $table]) {
            if (Schema::hasTable($table)) {
                $out[$code] = __($label);
            }
        }

        return $out;
    }

    /** The form's options from a request. A missing checkbox is off: the form always sends the ticked ones. */
    public function optionsFrom(Request $request): array
    {
        $lines = fn (string $key) => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input($key, '')))));
        $source = (string) $request->input('coordinate_source', 'property');

        return [
            'source' => isset(self::SOURCES[$source]) ? $source : 'property',
            'latitude_property' => trim((string) $request->input('latitude_property', 'latitude')) ?: 'latitude',
            'longitude_property' => trim((string) $request->input('longitude_property', 'longitude')) ?: 'longitude',
            'places' => array_values(array_filter(array_map('intval', (array) $request->input('places', [])))),
            'level' => (int) $request->input('level_of_description') ?: null,
            'subjects' => $lines('subject_filter_terms'),
            'top_level_only' => $request->boolean('top_level_only'),
            'require_coordinates' => $request->boolean('require_coordinates'),
            'painted' => $request->has('painted_terms') ? $lines('painted_terms') : self::PAINTED_TERMS,
            'engraved' => $request->has('engraved_terms') ? $lines('engraved_terms') : self::ENGRAVED_TERMS,
        ];
    }

    /** @return array{headers: array<string,string>, rows: array<int,array>, count: int, total: int} */
    public function export(array $o, int $limit = 0): array
    {
        $culture = app()->getLocale();
        $query = $this->query($o, $culture);
        $total = (clone $query)->count();
        if ($limit > 0) {
            $query->limit($limit);
        }
        $results = $query->get();
        $ids = $results->pluck('id')->map(fn ($v) => (int) $v)->all();
        $terms = $this->termsOf($ids, $culture);
        $painted = $this->resolveTermIds($o['painted'], $culture);
        $engraved = $this->resolveTermIds($o['engraved'], $culture);
        $placeNames = $o['places'] ? I18nFallback::pluck('term_i18n', $o['places'], 'name', $culture) : [];

        $rows = [];
        foreach ($results as $r) {
            $t = $terms[(int) $r->id] ?? ['subjects' => [], 'ids' => [], 'places' => []];
            $rows[] = [
                'reference_code' => $r->reference_code,
                'site_name' => $r->site_name,
                'latitude' => $r->latitude,
                'longitude' => $r->longitude,
                'place_country' => $this->country($t['places'], array_values($placeNames)),
                'is_painted' => array_intersect($t['ids'], $painted) ? 'TRUE' : 'FALSE',
                'is_engraved' => array_intersect($t['ids'], $engraved) ? 'TRUE' : 'FALSE',
                'subjects_concatenated' => implode('; ', $t['subjects']),
            ];
        }

        return ['headers' => self::headers(), 'rows' => $rows, 'count' => count($rows), 'total' => $total];
    }

    public static function headers(): array
    {
        return [
            'reference_code' => __('Reference code'), 'site_name' => __('Site name'), 'latitude' => __('Latitude'),
            'longitude' => __('Longitude'), 'place_country' => __('Country'), 'is_painted' => __('Is painted'),
            'is_engraved' => __('Is engraved'), 'subjects_concatenated' => __('Subject access points'),
        ];
    }

    /** Which filters were on, in words, for the "nothing matched" message. */
    public function activeFilters(array $o): array
    {
        return array_keys(array_filter([
            __('places') => (bool) $o['places'], __('subject access points') => (bool) $o['subjects'],
            __('level of description') => (bool) $o['level'], __('top-level records only') => $o['top_level_only'],
            __('require coordinates') => $o['require_coordinates'],
        ]));
    }

    private function query(array $o, string $culture): Builder
    {
        [, , $lat, $lng] = self::SOURCES[$o['source']];
        $q = DB::table('information_object as io')
            ->where('io.id', '!=', self::ROOT_ID)
            ->tap(fn ($q) => TenantScope::apply($q, 'io.repository_id'))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->tap(fn ($q) => $this->gate->excludeRestricted($q, 'io.id'))
            ->select('io.id', 'io.identifier as reference_code', I18nFallback::col('ioi', 'title', 'site_name'))
            ->orderBy('io.identifier')->orderBy('io.id');
        $this->joinCoordinates($q, $o, $culture);
        $q->addSelect(DB::raw($lat.' as latitude'), DB::raw($lng.' as longitude'));

        if ($o['top_level_only']) {
            $q->where('io.parent_id', self::ROOT_ID);
        }
        if ($o['level']) {
            $q->where('io.level_of_description_id', $o['level']);
        }
        if ($o['require_coordinates']) {
            $q->whereNotNull(DB::raw($lat))->where(DB::raw($lat), '!=', '')->where(DB::raw($lat), '!=', '0')->whereNotNull(DB::raw($lng));
        }
        if ($o['places']) {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('object_term_relation as otr')
                ->whereColumn('otr.object_id', 'io.id')->whereIn('otr.term_id', $o['places']));
        }
        if ($o['subjects']) {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('object_term_relation as otr')
                ->join('term as t', 't.id', '=', 'otr.term_id')->join('term_i18n as ti', 'ti.id', '=', 't.id')
                ->whereColumn('otr.object_id', 'io.id')->where('t.taxonomy_id', self::TAXONOMY_SUBJECT)
                ->where(function ($w) use ($o) {
                    foreach ($o['subjects'] as $term) {
                        $w->orWhere('ti.name', 'like', '%'.addcslashes($term, '%_\\').'%');
                    }
                }));
        }

        return $q;
    }

    private function joinCoordinates(Builder $q, array $o, string $culture): void
    {
        switch ($o['source']) {
            case 'nmmz_site':
                $q->leftJoin('nmmz_archaeological_site as nmmz', 'nmmz.information_object_id', '=', 'io.id');
                break;
            case 'dam_metadata':
                $q->leftJoin('dam_iptc_metadata as dim', 'dim.object_id', '=', 'io.id');
                break;
            case 'contact_info':
                $q->leftJoin('contact_information as ci', 'ci.actor_id', '=', 'io.repository_id');
                break;
            default:
                foreach (['lat' => $o['latitude_property'], 'lng' => $o['longitude_property']] as $k => $name) {
                    $q->leftJoin("property as prop_{$k}", fn ($j) => $j->on("prop_{$k}.object_id", '=', 'io.id')->where("prop_{$k}.name", '=', $name));
                    I18nFallback::join($q, "property_i18n as prop_{$k}_i18n", "prop_{$k}.id", $culture);
                }
        }
    }

    /** Access-point names and ids, and place names, per record, in one query. */
    private function termsOf(array $ids, string $culture): array
    {
        if (! $ids) {
            return [];
        }
        $rows = DB::table('object_term_relation as otr')->join('term as t', 't.id', '=', 'otr.term_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $culture))
            ->whereIn('otr.object_id', $ids)
            ->whereIn('t.taxonomy_id', array_merge(self::ACCESS_POINT_TAXONOMIES, [self::TAXONOMY_PLACE]))
            ->select('otr.object_id', 't.id', 't.taxonomy_id', I18nFallback::col('ti', 'name', 'name'))
            ->orderBy('otr.id')->get();
        $out = [];
        foreach ($rows as $r) {
            $slot = &$out[(int) $r->object_id];
            $slot ??= ['subjects' => [], 'ids' => [], 'places' => []];
            if ((int) $r->taxonomy_id === self::TAXONOMY_PLACE) {
                $slot['places'][] = (string) $r->name;
            } elseif ((string) $r->name !== '' && ! in_array((int) $r->id, $slot['ids'], true)) {
                $slot['ids'][] = (int) $r->id;
                $slot['subjects'][] = (string) $r->name;
            }
            unset($slot);
        }

        return $out;
    }

    /** Term names to ids, matched whole and case-insensitively, with narrower terms included. */
    private function resolveTermIds(array $names, string $culture): array
    {
        $lower = array_values(array_filter(array_map(fn ($n) => mb_strtolower(trim($n)), $names)));
        if (! $lower) {
            return [];
        }
        $ids = [];
        $terms = DB::table('term as t')->join('term_i18n as ti', 'ti.id', '=', 't.id')
            ->whereIn('t.taxonomy_id', self::ACCESS_POINT_TAXONOMIES)
            ->whereIn(DB::raw('LOWER(ti.name)'), $lower)->select('t.id', 't.lft', 't.rgt', 't.taxonomy_id')->distinct()->get();
        foreach ($terms as $t) {
            $ids[] = (int) $t->id;
            if ($t->lft !== null && $t->rgt !== null && $t->rgt > $t->lft + 1) {
                array_push($ids, ...DB::table('term')->where('taxonomy_id', $t->taxonomy_id)
                    ->where('lft', '>', $t->lft)->where('rgt', '<', $t->rgt)->pluck('id')->map(fn ($v) => (int) $v)->all());
            }
        }

        return array_values(array_unique($ids));
    }

    /** The first chosen place the record carries; empty when none matches (never a site name). */
    private function country(array $places, array $chosen): string
    {
        foreach ($places as $place) {
            foreach ($chosen as $country) {
                if ($country !== '' && stripos($place, $country) !== false) {
                    return $country;
                }
            }
        }

        return '';
    }
}
