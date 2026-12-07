<?php

/**
 * SpaceConservation - exhibition space conservation sensors: readings, sensor tokens and ingest, alerts and thresholds, timelines, status, live state, light budget, forecast and simulated readings
 *
 * Mirrors StrongroomService but adds date-bounded placements: capacity
 * conflicts only matter when date ranges overlap. Optional FK to a curated
 * exhibition row lets placements tie into an exhibition's lifecycle.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * exhibition space conservation sensors: readings, sensor tokens and ingest, alerts and thresholds, timelines, status, live state, light budget, forecast and simulated readings
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceConservation
{
    // -------- Live data link + conservation status (heratio#1146) --------

    /** Append a sensor/occupancy reading for a space (the digital-twin data link). */
    public function recordReading(int $spaceId, string $metric, float $value, ?string $recordedAt = null): void
    {
        DB::table('ahg_exhibition_reading')->insert([
            'exhibition_space_id' => $spaceId,
            'metric' => substr($metric, 0, 32),
            'value' => $value,
            'recorded_at' => $recordedAt ?: now(),
        ]);
    }

    /** heratio#1188 - the per-space sensor token (created on first read). */
    public function getOrCreateSensorToken(int $spaceId): string
    {
        $tok = DB::table('ahg_exhibition_space')->where('id', $spaceId)->value('sensor_token');
        if (! $tok) {
            $tok = 'sx_'.bin2hex(random_bytes(20));
            DB::table('ahg_exhibition_space')->where('id', $spaceId)->update(['sensor_token' => $tok, 'updated_at' => now()]);
        }

        return $tok;
    }

    /** heratio#1188 - rotate the token (invalidates any device still using the old one). */
    public function regenerateSensorToken(int $spaceId): string
    {
        $tok = 'sx_'.bin2hex(random_bytes(20));
        DB::table('ahg_exhibition_space')->where('id', $spaceId)->update(['sensor_token' => $tok, 'updated_at' => now()]);

        return $tok;
    }

    /**
     * heratio#1188 - ingest readings from a real sensor/gateway authenticated by token.
     * Records each reading and raises a conservation alert when one is out of range.
     * $readings: [['metric'=>'temp_c','value'=>27.4], ...]. Returns a summary or null if the
     * token is unknown.
     */
    public function ingestSensor(string $token, array $readings): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $space = DB::table('ahg_exhibition_space')->where('sensor_token', $token)->first();
        if (! $space) {
            return null;
        }

        $recorded = 0;
        $alerts = [];
        foreach ($readings as $r) {
            $metric = isset($r['metric']) ? substr((string) $r['metric'], 0, 32) : '';
            if ($metric === '' || ! isset($r['value']) || ! is_numeric($r['value'])) {
                continue;
            }
            $value = (float) $r['value'];
            $this->recordReading((int) $space->id, $metric, $value, $r['recorded_at'] ?? null);
            $recorded++;

            $breach = $this->conservationThreshold($metric, $value, $space);
            if ($breach) {
                $alertId = (int) DB::table('ahg_exhibition_alert')->insertGetId([
                    'exhibition_space_id' => (int) $space->id,
                    'metric' => $metric, 'value' => $value,
                    'threshold' => $breach['threshold'], 'severity' => $breach['severity'],
                    'message' => $breach['message'], 'created_at' => now(),
                ]);
                $this->escalateAlert($space, $metric, $breach, $alertId);
                $alerts[] = $breach['message'];
            }
        }

        return ['space' => $space->name, 'recorded' => $recorded, 'alerts' => $alerts];
    }

    /**
     * heratio#1188 - escalate a threshold breach to staff (the admin notification bell),
     * throttled per space + metric so a sensor breaching every reading doesn't spam. Default
     * window 60 min; overridable via the `conservation_alert_throttle_min` setting.
     */
    private function escalateAlert(object $space, string $metric, array $breach, int $alertId): void
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('ahg_exhibition_alert', 'notified_at')) {
                return;
            }
            $windowMin = 60;
            try {
                $cfg = (int) DB::table('ahg_settings')->where('key', 'conservation_alert_throttle_min')->value('value');
                if ($cfg > 0) { $windowMin = $cfg; }
            } catch (\Throwable $e) { /* setting optional */ }

            // Already escalated for this space+metric inside the window? -> skip (throttle).
            $recent = DB::table('ahg_exhibition_alert')
                ->where('exhibition_space_id', (int) $space->id)->where('metric', $metric)
                ->whereNotNull('notified_at')
                ->where('notified_at', '>=', now()->subMinutes($windowMin))
                ->exists();
            if ($recent) {
                return;
            }

            $link = null;
            try { $link = route('exhibition-space.analytics', ['slug' => $space->slug]); } catch (\Throwable $e) {}
            app(\AhgCore\Services\NotificationService::class)->notifyAdmins(
                'conservation',
                'Conservation alert: '.$space->name,
                $breach['message'].' ('.strtoupper((string) $breach['severity']).')',
                $link,
                'exhibition_space',
                (int) $space->id
            );
            DB::table('ahg_exhibition_alert')->where('id', $alertId)->update(['notified_at' => now()]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ahg-exhibition] conservation alert escalation failed: '.$e->getMessage());
        }
    }

    /**
     * Conservation thresholds. Sensible museum defaults (per-space lux target honoured when
     * set). Returns ['severity','threshold','message'] when breached, else null.
     */
    private function conservationThreshold(string $metric, float $value, object $space): ?array
    {
        $name = $space->name ?? ('#'.($space->id ?? '?'));
        switch ($metric) {
            case 'temp_c':
                if ($value < 16 || $value > 24) {
                    return ['severity' => $value < 10 || $value > 28 ? 'critical' : 'warning', 'threshold' => '16-24 C',
                        'message' => "Temperature {$value} C in {$name} is outside the 16-24 C range."];
                }
                break;
            case 'humidity':
                if ($value < 40 || $value > 60) {
                    return ['severity' => $value < 30 || $value > 70 ? 'critical' : 'warning', 'threshold' => '40-60% RH',
                        'message' => "Humidity {$value}% in {$name} is outside the 40-60% range."];
                }
                break;
            case 'lux':
                $cap = isset($space->lighting_lux) && $space->lighting_lux ? (float) $space->lighting_lux : 200.0;
                if ($value > $cap) {
                    return ['severity' => $value > $cap * 2 ? 'critical' : 'warning', 'threshold' => '<= '.((int) $cap).' lux',
                        'message' => "Light {$value} lux in {$name} exceeds the ".((int) $cap)." lux limit."];
                }
                break;
        }

        return null;
    }

    /** heratio#1188 - recent conservation alerts for a space. */
    public function recentAlerts(object $space, int $limit = 20): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_alert')) {
            return [];
        }

        return DB::table('ahg_exhibition_alert')->where('exhibition_space_id', $space->id)
            ->orderByDesc('id')->limit($limit)->get()
            ->map(function ($a) {
                return ['metric' => $a->metric, 'value' => (float) $a->value, 'severity' => $a->severity,
                    'threshold' => $a->threshold, 'message' => $a->message, 'at' => $a->created_at];
            })->all();
    }

    /**
     * Latest value per metric for a space: ['lux'=>['value'=>..,'at'=>..], ...].
     *
     * @return array<string,array{value:float,at:string}>
     */
    public function latestReadings(int $spaceId): array
    {
        $rows = DB::table('ahg_exhibition_reading')
            ->where('exhibition_space_id', $spaceId)
            ->whereIn('id', function ($q) use ($spaceId) {
                $q->from('ahg_exhibition_reading')->selectRaw('MAX(id)')
                    ->where('exhibition_space_id', $spaceId)->groupBy('metric');
            })->get();
        $out = [];
        foreach ($rows as $r) {
            $out[$r->metric] = ['value' => (float) $r->value, 'at' => (string) $r->recorded_at];
        }

        return $out;
    }

    /**
     * Conservation status from readings vs targets (international museum norms:
     * temp 16-24C, RH 40-60%, light vs the space's lux target). Worst metric wins.
     *
     * @return array{status:string,reasons:array<int,string>}
     */
    /**
     * heratio#1189 - conservation time-scrubber. For each building room and each daily bucket
     * (history + a flat forward projection), the conservation status (green/amber/red/none)
     * from the readings as-of that day. Drives a scrubbable plan on the forecast page.
     */
    public function conservationTimeline(object $space, int $days = 21, int $forecastDays = 10): array
    {
        $building = $this->getWalkthroughBuilding($space);
        $roomIds = array_map(fn ($r) => $r['id'], $building['rooms']);
        $byRoom = [];
        if ($roomIds && \Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_reading')) {
            $since = now()->subDays($days)->startOfDay();
            $rows = DB::table('ahg_exhibition_reading')->whereIn('exhibition_space_id', $roomIds)
                ->where('recorded_at', '>=', $since)->orderBy('recorded_at')
                ->select('exhibition_space_id', 'metric', 'value', 'recorded_at')->get();
            foreach ($rows as $r) {
                $byRoom[(int) $r->exhibition_space_id][$r->metric][] = [strtotime((string) $r->recorded_at), (float) $r->value];
            }
        }

        $buckets = [];
        for ($d = -$days; $d <= $forecastDays; $d++) {
            $t = now()->addDays($d)->endOfDay();
            $buckets[] = ['ts' => $t->timestamp, 'label' => $t->format('d M'), 'future' => $d > 0];
        }
        $nowTs = now()->timestamp;

        $status = [];
        foreach ($building['rooms'] as $rm) {
            $series = [];
            $ms = $byRoom[$rm['id']] ?? [];
            foreach ($buckets as $b) {
                // Past/now: actual readings as of the bucket. Future: project the recent trend
                // forward (#1189 forecast overlay) so the scrubber shows degradation/recovery,
                // not a flat carry of the current status.
                $readings = $b['future'] ? $this->projectReadings($ms, $b['ts']) : $this->readingsAsOf($ms, $b['ts']);
                $series[] = $readings ? $this->statusFromReadings($readings) : 'none';
            }
            $status[$rm['id']] = $series;
        }

        return [
            'rooms' => array_map(fn ($r) => ['id' => $r['id'], 'name' => $r['name'], 'x' => $r['x_offset'], 'z' => $r['z_offset'], 'w' => $r['w'], 'd' => $r['d']], $building['rooms']),
            'buckets' => $buckets, 'status' => $status,
            'min_x' => $building['min_x'] ?? 0, 'max_x' => $building['max_x'] ?? 0,
            'min_z' => $building['min_z'] ?? 0, 'max_z' => $building['max_z'] ?? 0,
        ];
    }

    /** Latest value per metric at or before $ts, from ascending [ts,value] series. */
    /**
     * heratio#1189 - forecast overlay: project each metric's recent trend to a future timestamp
     * (least-squares slope over the window), so the time-scrubber's future buckets show where
     * conditions are heading. Falls back to the last value with <2 points; clamps to plausible
     * physical bounds so a steep short-term slope can't extrapolate to absurd values.
     *
     * @param  array<string,array<int,array{0:int,1:float}>>  $metricSeries  metric => [[ts,value],...]
     * @return array<string,float>  metric => projected value
     */
    private function projectReadings(array $metricSeries, int $futureTs): array
    {
        $bounds = ['lux' => [0, 100000], 'temp_c' => [-20, 60], 'humidity' => [0, 100], 'visitors' => [0, 100000]];
        $out = [];
        foreach ($metricSeries as $metric => $pairs) {
            $n = count($pairs);
            if ($n === 0) {
                continue;
            }
            if ($n < 2) {
                $out[$metric] = (float) $pairs[0][1];

                continue;
            }
            // Least-squares value ~ a + b*x, x in days from the first point (keeps magnitudes sane).
            $t0 = $pairs[0][0];
            $sx = $sy = $sxx = $sxy = 0.0;
            foreach ($pairs as $p) {
                $x = ($p[0] - $t0) / 86400;
                $y = (float) $p[1];
                $sx += $x; $sy += $y; $sxx += $x * $x; $sxy += $x * $y;
            }
            $den = $n * $sxx - $sx * $sx;
            $last = (float) end($pairs)[1];
            if (abs($den) < 1e-9) {
                $out[$metric] = $last;

                continue;
            }
            $b = ($n * $sxy - $sx * $sy) / $den;
            $a = ($sy - $b * $sx) / $n;
            $val = $a + $b * (($futureTs - $t0) / 86400);
            if (isset($bounds[$metric])) {
                $val = max($bounds[$metric][0], min($bounds[$metric][1], $val));
            }
            $out[$metric] = $val;
        }

        return $out;
    }

    private function readingsAsOf(array $metricSeries, int $ts): array
    {
        $out = [];
        foreach ($metricSeries as $metric => $pairs) {
            $v = null;
            foreach ($pairs as $p) {
                if ($p[0] <= $ts) { $v = $p[1]; } else { break; }
            }
            if ($v !== null) { $out[$metric] = $v; }
        }

        return $out;
    }

    /** green/amber/red from metric values (museum norms; same thresholds as the live overlay). */
    private function statusFromReadings(array $r): string
    {
        $level = 0;
        if (isset($r['lux'])) { $level = max($level, $r['lux'] > 300 ? 2 : ($r['lux'] > 200 ? 1 : 0)); }
        if (isset($r['temp_c'])) { $t = $r['temp_c']; $level = max($level, ($t < 14 || $t > 26) ? 2 : (($t < 16 || $t > 24) ? 1 : 0)); }
        if (isset($r['humidity'])) { $h = $r['humidity']; $level = max($level, ($h < 35 || $h > 65) ? 2 : (($h < 40 || $h > 60) ? 1 : 0)); }

        return ['green', 'amber', 'red'][$level];
    }

    public function conservationStatus(object $space, array $readings): array
    {
        $level = 0;
        $reasons = [];
        $bump = function (int $l, string $msg) use (&$level, &$reasons) { $level = max($level, $l); $reasons[] = $msg; };
        if (isset($readings['lux'])) {
            $lux = $readings['lux']['value'];
            $target = $space->lighting_lux_target !== null ? (float) $space->lighting_lux_target : 200.0;
            if ($lux > $target * 1.5) {
                $bump(2, 'Light '.round($lux).' lux well above target '.round($target));
            } elseif ($lux > $target) {
                $bump(1, 'Light '.round($lux).' lux above target '.round($target));
            }
        }
        if (isset($readings['temp_c'])) {
            $t = $readings['temp_c']['value'];
            if ($t < 14 || $t > 26) {
                $bump(2, 'Temperature '.$t.'C out of safe range');
            } elseif ($t < 16 || $t > 24) {
                $bump(1, 'Temperature '.$t.'C outside ideal 16-24C');
            }
        }
        if (isset($readings['humidity'])) {
            $h = $readings['humidity']['value'];
            if ($h < 35 || $h > 65) {
                $bump(2, 'Humidity '.$h.'% out of safe range');
            } elseif ($h < 40 || $h > 60) {
                $bump(1, 'Humidity '.$h.'% outside ideal 40-60%');
            }
        }

        return ['status' => $level === 2 ? 'alert' : ($level === 1 ? 'warn' : 'ok'), 'reasons' => $reasons];
    }

    /** Combined live state for one room (readings + conservation status). */
    public function liveState(object $space): array
    {
        $readings = $this->latestReadings((int) $space->id);
        $cs = $this->conservationStatus($space, $readings);

        return [
            'readings' => $readings,
            'status' => empty($readings) ? 'none' : $cs['status'],
            'reasons' => $cs['reasons'],
            'lux_target' => $space->lighting_lux_target !== null ? (float) $space->lighting_lux_target : null,
        ];
    }

    // -------- Simulation & prediction (heratio#1147) --------

    /** Annual light-dose budget (lux-hours) by material sensitivity, inferred from the lux target. */
    public function lightBudget(?float $luxTarget): float
    {
        if ($luxTarget === null) {
            return 150000;
        }
        if ($luxTarget <= 50) {
            return 50000;    // very light-sensitive (textiles, works on paper, dyes)
        }
        if ($luxTarget <= 200) {
            return 150000;   // sensitive (oil/tempera, bone, ivory)
        }

        return 600000;       // durable (metal, stone, ceramic, glass)
    }

    /**
     * Conservation + occupancy forecast for one space from its readings:
     * projected annual light dose vs budget, days-to-budget, and visitor stats.
     * displayHoursPerDay defaults to 8; the open-year is ~312 days.
     *
     * @return array<string,mixed>
     */
    public function conservationForecast(object $space, float $displayHoursPerDay = 8.0): array
    {
        $displayDays = 312;
        $since = now()->subDays(30)->format('Y-m-d H:i:s');
        $lux = DB::table('ahg_exhibition_reading')->where('exhibition_space_id', $space->id)->where('metric', 'lux')->where('recorded_at', '>=', $since);
        $avgLux = $lux->avg('value');
        $avgLux = $avgLux !== null ? round((float) $avgLux, 1) : null;
        $budget = $this->lightBudget($space->lighting_lux_target !== null ? (float) $space->lighting_lux_target : null);
        $annual = $avgLux !== null ? $avgLux * $displayHoursPerDay * $displayDays : null;
        $pct = ($annual !== null && $budget > 0) ? $annual / $budget : null;
        $daysToBudget = ($avgLux !== null && $avgLux > 0) ? (int) round($budget / ($avgLux * $displayHoursPerDay)) : null;
        $risk = $pct === null ? 'none' : ($pct > 1.5 ? 'alert' : ($pct > 1.0 ? 'warn' : 'ok'));

        $vis = DB::table('ahg_exhibition_reading')->where('exhibition_space_id', $space->id)->where('metric', 'visitors')->where('recorded_at', '>=', $since);
        $avgVis = $vis->avg('value');
        $peakVis = $vis->max('value');

        return [
            'id' => (int) $space->id, 'name' => $space->name,
            'avg_lux' => $avgLux,
            'lux_target' => $space->lighting_lux_target !== null ? (float) $space->lighting_lux_target : null,
            'display_hours_per_day' => $displayHoursPerDay, 'display_days' => $displayDays,
            'budget' => $budget,
            'annual_dose' => $annual !== null ? (int) round($annual) : null,
            'pct_of_budget' => $pct !== null ? round($pct * 100, 1) : null,
            'days_to_budget' => $daysToBudget,
            'risk' => $risk,
            'avg_visitors' => $avgVis !== null ? round((float) $avgVis, 1) : null,
            'peak_visitors' => $peakVis !== null ? (float) $peakVis : null,
            'capacity' => $space->capacity_value !== null ? (float) $space->capacity_value : null,
        ];
    }

    /** Seed plausible demo readings across the building (no physical sensors yet). */
    public function simulateReadings(object $space): int
    {
        $ids = $this->buildingSpaceIds($space);
        $n = 0;
        foreach ($ids as $i => $id) {
            $sp = $this->getById($id);
            if (! $sp) {
                continue;
            }
            $target = $sp->lighting_lux_target !== null ? (float) $sp->lighting_lux_target : 200.0;
            $this->recordReading($id, 'lux', round($target * (0.6 + ($i % 3) * 0.5), 1));   // ok / warn / alert mix
            $this->recordReading($id, 'temp_c', round(19 + ($i % 4) * 2.5, 1));
            $this->recordReading($id, 'humidity', round(45 + ($i % 5) * 6, 1));
            $this->recordReading($id, 'visitors', ($i % 6) * 3);
            $n += 4;
        }

        return $n;
    }
}
