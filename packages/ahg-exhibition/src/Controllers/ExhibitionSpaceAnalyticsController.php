<?php

/**
 * ExhibitionSpaceAnalyticsController - exhibition space analytics and environment sensors: analytics, forecast, sensor readings, sensor ingest, sensor token and simulated readings
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use Illuminate\Http\Request;

/**
 * exhibition space analytics and environment sensors: analytics, forecast, sensor readings, sensor ingest, sensor token and simulated readings
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpaceAnalyticsController extends ExhibitionSpaceControllerBase
{
    /** Analytics dashboard (heratio#1148): historical reading trends per room. */
    public function analytics(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $days = (int) $request->query('days', 7);

        return view('ahg-exhibition::exhibition-space.analytics', [
            'space' => $space,
            'days' => $days,
            'data' => $this->service->buildingAnalytics($space, $days),
            'visitors' => $this->service->visitorAnalytics($space, $days),   // #1173
            'heatmap' => $this->service->visitorHeatmap($space, $days),      // #1187
            'sensor' => auth()->check()                                       // #1188 (token only for logged-in staff)
                ? ['token' => $this->service->getOrCreateSensorToken((int) $space->id), 'alerts' => $this->service->recentAlerts($space)]
                : null,
        ]);
    }

    /** Conservation forecast page (heratio#1147): projected light dose, risk, visitors. */
    public function forecast(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.forecast', [
            'space' => $space,
            'rooms' => $this->service->buildingForecast($space),
            'timeline' => $this->service->conservationTimeline($space),   // #1189 time-scrubber
        ]);
    }

    /**
     * Live data link (heratio#1146): ingest sensor/occupancy readings for a space.
     * Accepts a single {metric,value,recorded_at?} or {readings:[...]} batch.
     */
    public function recordReadingsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $batch = $request->input('readings');
        if (! is_array($batch)) {
            $batch = [['metric' => $request->input('metric'), 'value' => $request->input('value'), 'recorded_at' => $request->input('recorded_at')]];
        }
        $n = 0;
        foreach ($batch as $r) {
            if (! isset($r['metric']) || ! isset($r['value']) || ! is_numeric($r['value'])) {
                continue;
            }
            $this->service->recordReading((int) $space->id, (string) $r['metric'], (float) $r['value'], $r['recorded_at'] ?? null);
            $n++;
        }

        return response()->json(['ok' => true, 'recorded' => $n, 'live' => $this->service->liveState($space)]);
    }

    /**
     * heratio#1188 - public sensor/gateway ingest, authenticated by a per-space token
     * (header X-Sensor-Token or body "token"). No session/CSRF, so real IoT devices can POST.
     */
    public function sensorIngestAjax(Request $request)
    {
        $token = (string) ($request->header('X-Sensor-Token') ?: $request->input('token', ''));
        $batch = $request->input('readings');
        if (! is_array($batch)) {
            $batch = [['metric' => $request->input('metric'), 'value' => $request->input('value'), 'recorded_at' => $request->input('recorded_at')]];
        }
        $result = $this->service->ingestSensor($token, $batch);
        if ($result === null) {
            return response()->json(['ok' => false, 'error' => 'Invalid sensor token.'], 401);
        }

        return response()->json(['ok' => true] + $result);
    }

    /** heratio#1188 - rotate a space's sensor token (admin). */
    public function regenerateSensorTokenAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }

        return response()->json(['ok' => true, 'token' => $this->service->regenerateSensorToken((int) $space->id)]);
    }

    /** Seed demo readings across the building so the live overlay is visible. */
    public function simulateReadingsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $n = $this->service->simulateReadings($space);

        return response()->json(['ok' => true, 'recorded' => $n]);
    }
}
