<?php

/**
 * GisController - Controller for Heratio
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

namespace AhgGis\Controllers;

use AhgGis\Services\SpatialSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * JSON spatial search over every place Heratio keeps coordinates.
 *
 *   GET /admin/gis/bbox?lat_min=&lat_max=&lng_min=&lng_max=&sources=&limit=
 *   GET /admin/gis/radius?lat=&lng=&radius=&sources=&limit=
 *   GET /admin/gis/geojson?sources=&limit=
 *
 * sources is a comma-separated list of contact, record, research, nmmz and
 * iptc; left out, every installed source is searched.
 */
class GisController extends Controller
{
    public function __construct(private SpatialSearchService $spatial) {}

    public function bbox(Request $request): JsonResponse
    {
        $latMin = (float) $request->query('lat_min');
        $latMax = (float) $request->query('lat_max');
        $lngMin = (float) $request->query('lng_min');
        $lngMax = (float) $request->query('lng_max');

        if ($latMin == 0 && $latMax == 0) {
            return response()->json(['error' => 'lat_min and lat_max are required'], 400);
        }

        $results = $this->spatial->boundingBox($latMin, $latMax, $lngMin, $lngMax, $this->sources($request), $this->limit($request, 200, 1000));

        return response()->json([
            'count' => count($results),
            'bbox' => ['lat_min' => $latMin, 'lat_max' => $latMax, 'lng_min' => $lngMin, 'lng_max' => $lngMax],
            'results' => $results,
        ]);
    }

    public function radius(Request $request): JsonResponse
    {
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');
        $radius = (float) $request->query('radius', 50);

        if ($lat == 0 && $lng == 0) {
            return response()->json(['error' => 'lat and lng are required'], 400);
        }
        if ($radius <= 0 || $radius > 20000) {
            return response()->json(['error' => 'radius must be between 0 and 20000 km'], 400);
        }

        $results = $this->spatial->radius($lat, $lng, $radius, $this->sources($request), $this->limit($request, 200, 1000));

        return response()->json([
            'count' => count($results),
            'centre' => ['lat' => $lat, 'lng' => $lng],
            'radius_km' => $radius,
            'results' => $results,
        ]);
    }

    public function geojson(Request $request): JsonResponse
    {
        return response()->json(
            $this->spatial->toGeoJSON($this->sources($request), $this->limit($request, 1000, 5000)),
            200,
            ['Content-Type' => 'application/geo+json'],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );
    }

    private function sources(Request $request): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $request->query('sources', '')))));
    }

    private function limit(Request $request, int $default, int $max): int
    {
        return max(1, min((int) $request->query('limit', $default), $max));
    }
}
