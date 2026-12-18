<?php

/**
 * SpatialSearchService - Service for Heratio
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

namespace AhgGis\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spatial search over every place Heratio keeps coordinates: repository and
 * actor contact details, record geolocations, research map points, NMMZ
 * archaeological sites and image (IPTC) metadata. Read-only.
 */
class SpatialSearchService
{
    private const EARTH_RADIUS_KM = 6371.0;

    /** Source code => table that must exist for it. */
    private const SOURCES = [
        'contact' => 'contact_information',
        'record' => 'ahg_io_geolocation',
        'research' => 'research_map_point',
        'nmmz' => 'nmmz_archaeological_site',
        'iptc' => 'dam_iptc_metadata',
    ];

    /** Sources whose table is installed. */
    public function availableSources(): array
    {
        return array_keys(array_filter(self::SOURCES, fn ($table) => Schema::hasTable($table)));
    }

    /** Places inside a latitude/longitude rectangle, north to south. */
    public function boundingBox(float $latMin, float $latMax, float $lngMin, float $lngMax, array $sources = [], int $limit = 200): array
    {
        $available = $this->availableSources();
        $sources = $sources ? array_values(array_intersect($sources, $available)) : $available;

        $results = [];
        foreach ($sources as $source) {
            [$query, $lat, $lng] = $this->query($source);
            $rows = $query->whereNotNull($lat)->whereNotNull($lng)
                ->whereBetween($lat, [$latMin, $latMax])
                ->whereBetween($lng, [$lngMin, $lngMax])
                ->limit($limit)->get();
            foreach ($rows as $r) {
                $results[] = array_filter([
                    'id' => (int) $r->id,
                    'source' => $source,
                    'object_id' => isset($r->object_id) ? (int) $r->object_id : null,
                    'actor_id' => isset($r->actor_id) ? (int) $r->actor_id : null,
                    'latitude' => (float) $r->latitude,
                    'longitude' => (float) $r->longitude,
                    'title' => (string) ($r->title ?? ''),
                    'slug' => (string) ($r->slug ?? ''),
                    'city' => $r->city ?? null,
                    'country_code' => $r->country_code ?? null,
                    'site_type' => $r->site_type ?? null,
                ], fn ($v) => $v !== null);
            }
        }

        usort($results, fn ($a, $b) => $b['latitude'] <=> $a['latitude']);

        return array_slice($results, 0, $limit);
    }

    /** Places within $radius km of a point, nearest first, with distance_km. */
    public function radius(float $lat, float $lng, float $radius, array $sources = [], int $limit = 200): array
    {
        // Pre-filter on a box, then apply the exact great-circle distance.
        $latDelta = $radius / 111.0;
        $lngDelta = $radius / max(0.0001, 111.0 * cos(deg2rad($lat)));
        $candidates = $this->boundingBox($lat - $latDelta, $lat + $latDelta, $lng - $lngDelta, $lng + $lngDelta, $sources, $limit * 3);

        $results = [];
        foreach ($candidates as $row) {
            $dist = $this->haversine($lat, $lng, $row['latitude'], $row['longitude']);
            if ($dist <= $radius) {
                $row['distance_km'] = round($dist, 2);
                $results[] = $row;
            }
        }
        usort($results, fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);

        return array_slice($results, 0, $limit);
    }

    /** Every place with coordinates as a GeoJSON FeatureCollection. */
    public function toGeoJSON(array $sources = [], int $limit = 1000): array
    {
        $features = [];
        foreach ($this->boundingBox(-90, 90, -180, 180, $sources, $limit) as $r) {
            $features[] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [$r['longitude'], $r['latitude']]],
                'properties' => array_filter([
                    'title' => $r['title'],
                    'source' => $r['source'],
                    'slug' => $r['slug'] ?: null,
                    'object_id' => $r['object_id'] ?? null,
                    'actor_id' => $r['actor_id'] ?? null,
                ], fn ($v) => $v !== null),
            ];
        }

        return ['type' => 'FeatureCollection', 'features' => $features];
    }

    /** [query, latitude column, longitude column] for one source. */
    private function query(string $source): array
    {
        return match ($source) {
            'contact' => [DB::table('contact_information as ci')
                ->leftJoin('contact_information_i18n as cii', fn ($j) => $j->on('cii.id', '=', 'ci.id')->where('cii.culture', '=', 'en'))
                ->leftJoin('actor_i18n as ai', fn ($j) => $j->on('ai.id', '=', 'ci.actor_id')->where('ai.culture', '=', 'en'))
                ->leftJoin('slug as s', 's.object_id', '=', 'ci.actor_id')
                ->select('ci.id', 'ci.actor_id', 'ci.latitude', 'ci.longitude', 'ai.authorized_form_of_name as title', 's.slug', 'cii.city', 'ci.country_code'),
                'ci.latitude', 'ci.longitude'],
            'record' => [$this->withRecord(DB::table('ahg_io_geolocation as g'), 'g.information_object_id')
                ->select('g.id', 'g.information_object_id as object_id', 'g.latitude', 'g.longitude', 'ioi.title', 's.slug'),
                'g.latitude', 'g.longitude'],
            'research' => [DB::table('research_map_point as rmp')
                ->select('rmp.id', 'rmp.latitude', 'rmp.longitude', DB::raw('COALESCE(rmp.label, rmp.place_name) as title')),
                'rmp.latitude', 'rmp.longitude'],
            'nmmz' => [$this->withRecord(DB::table('nmmz_archaeological_site as nas'), 'nas.information_object_id')
                ->select('nas.id', 'nas.information_object_id as object_id', 'nas.gps_latitude as latitude', 'nas.gps_longitude as longitude', DB::raw('COALESCE(ioi.title, nas.name) as title'), 's.slug', 'nas.site_type'),
                'nas.gps_latitude', 'nas.gps_longitude'],
            'iptc' => [$this->withRecord(DB::table('dam_iptc_metadata as dim'), 'dim.object_id')
                ->select('dim.id', 'dim.object_id', 'dim.gps_latitude as latitude', 'dim.gps_longitude as longitude', 'ioi.title', 's.slug'),
                'dim.gps_latitude', 'dim.gps_longitude'],
        };
    }

    /** Joins the English title and slug of the archival description in $column. */
    private function withRecord(Builder $query, string $column): Builder
    {
        return $query
            ->leftJoin('information_object_i18n as ioi', fn ($j) => $j->on('ioi.id', '=', $column)->where('ioi.culture', '=', 'en'))
            ->leftJoin('slug as s', 's.object_id', '=', $column);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
