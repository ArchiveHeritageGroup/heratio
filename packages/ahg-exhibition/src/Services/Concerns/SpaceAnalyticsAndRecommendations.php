<?php

/**
 * SpaceAnalyticsAndRecommendations - exhibition space analytics and recommendations: building analytics and forecast, room and AI recommendations, tour objects, accessible tour and visitor analytics and heatmap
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
 * exhibition space analytics and recommendations: building analytics and forecast, room and AI recommendations, tour objects, accessible tour and visitor analytics and heatmap
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceAnalyticsAndRecommendations
{
    /**
     * Historical analytics for the building (heratio#1148): readings bucketed by
     * hour (<=7 days) or day (longer), one aligned series per room per metric,
     * plus per-room/metric summaries. Shaped for charting on a category axis.
     *
     * @return array<string,mixed>
     */
    public function buildingAnalytics(object $space, int $days = 7): array
    {
        $days = max(1, min(365, $days));
        $ids = $this->buildingSpaceIds($space);
        $metrics = ['lux', 'temp_c', 'humidity', 'visitors'];
        $rooms = [];
        foreach ($ids as $id) {
            $sp = $this->getById($id);
            if ($sp) {
                $rooms[] = ['id' => (int) $id, 'name' => $sp->name];
            }
        }
        $byDay = $days > 7;
        $bucketExpr = $byDay ? "DATE_FORMAT(recorded_at,'%Y-%m-%d')" : "DATE_FORMAT(recorded_at,'%Y-%m-%d %H:00')";
        $since = now()->subDays($days)->format('Y-m-d H:i:s');
        $rows = empty($ids) ? collect() : DB::table('ahg_exhibition_reading')
            ->whereIn('exhibition_space_id', $ids)->where('recorded_at', '>=', $since)
            ->selectRaw("$bucketExpr as bucket, exhibition_space_id as sid, metric, AVG(value) as avgv, MIN(value) as minv, MAX(value) as maxv, COUNT(*) as cnt")
            ->groupBy('bucket', 'sid', 'metric')->orderBy('bucket')->get();

        $labelsSet = [];
        $map = [];        // map[metric][sid][bucket] = avg
        $agg = [];        // agg[sid][metric] = [sum,count,min,max]
        foreach ($rows as $r) {
            $labelsSet[$r->bucket] = true;
            $map[$r->metric][$r->sid][$r->bucket] = round((float) $r->avgv, 2);
            $a = $agg[$r->sid][$r->metric] ?? ['sum' => 0, 'n' => 0, 'min' => INF, 'max' => -INF];
            $a['sum'] += (float) $r->avgv * (int) $r->cnt;
            $a['n'] += (int) $r->cnt;
            $a['min'] = min($a['min'], (float) $r->minv);
            $a['max'] = max($a['max'], (float) $r->maxv);
            $agg[$r->sid][$r->metric] = $a;
        }
        $labels = array_keys($labelsSet);
        sort($labels);

        $series = [];
        foreach ($metrics as $m) {
            foreach ($rooms as $rm) {
                $sid = $rm['id'];
                $line = [];
                foreach ($labels as $b) {
                    $line[] = $map[$m][$sid][$b] ?? null;
                }
                $series[$m][$sid] = $line;
            }
        }
        $summary = [];
        foreach ($rooms as $rm) {
            $sid = $rm['id'];
            $latest = $this->latestReadings($sid);
            foreach ($metrics as $m) {
                $a = $agg[$sid][$m] ?? null;
                $summary[$sid][$m] = [
                    'avg' => $a && $a['n'] ? round($a['sum'] / $a['n'], 1) : null,
                    'min' => $a && $a['n'] ? round($a['min'], 1) : null,
                    'max' => $a && $a['n'] ? round($a['max'], 1) : null,
                    'latest' => isset($latest[$m]) ? $latest[$m]['value'] : null,
                    'count' => $a['n'] ?? 0,
                ];
            }
        }

        return ['days' => $days, 'bucket' => $byDay ? 'day' : 'hour', 'labels' => $labels, 'metrics' => $metrics, 'rooms' => $rooms, 'series' => $series, 'summary' => $summary];
    }

    /** Conservation forecast for every room in the building. @return array<int,array<string,mixed>> */
    public function buildingForecast(object $space): array
    {
        $ids = $this->buildingSpaceIds($space);
        $out = [];
        foreach ($ids as $id) {
            $sp = $this->getById($id);
            if ($sp) {
                $out[] = $this->conservationForecast($sp);
            }
        }

        return $out;
    }

    // -------- In-twin recommendations (heratio#1149) --------

    /** Meaningful lowercase tokens from a title (for content similarity). */
    private function titleTokens(string $s): array
    {
        $stop = ['the', 'and', 'for', 'with', 'from', 'a', 'an', 'of', 'in', 'on', 'to', 'no', 'by', 'at', 'is', 'as', 'or'];
        $s = strtolower(preg_replace('/[^a-z0-9 ]+/i', ' ', $s));
        $out = [];
        foreach (preg_split('/\s+/', $s) as $w) {
            if (strlen($w) >= 3 && ! in_array($w, $stop, true)) {
                $out[$w] = true;
            }
        }

        return array_keys($out);
    }

    /** Placements across the building with title + room + position (recommendation candidates). */
    private function buildingPlacementRows(object $space): array
    {
        $ids = $this->buildingSpaceIds($space);
        if (empty($ids)) {
            return [];
        }

        return DB::table('ahg_exhibition_placement as ep')
            ->join('ahg_exhibition_space as sp', 'sp.id', '=', 'ep.exhibition_space_id')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->whereIn('ep.exhibition_space_id', $ids)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->where(function ($q) { $q->whereNull('ep.wall_or_zone')->orWhere('ep.wall_or_zone', '!=', 'corridor'); })
            ->select('ep.id as placement_id', 'ep.information_object_id as io_id', 'ep.pos_x', 'ep.pos_y',
                'sp.id as room_id', 'sp.name as room_name', 'ioi.title as title')
            ->get()->map(function ($r) {
                return ['placement_id' => (int) $r->placement_id, 'io_id' => (int) $r->io_id,
                    'title' => $r->title ?: ('#'.$r->io_id), 'room_id' => (int) $r->room_id, 'room_name' => $r->room_name,
                    'pos_x' => $r->pos_x !== null ? (float) $r->pos_x : 0.5, 'pos_y' => $r->pos_y !== null ? (float) $r->pos_y : 0.5];
            })->all();
    }

    /** All AI/related suggestions stored across THIS room's placed objects (deduped). #1149 picker. */
    public function roomRecommendations(object $space, int $limit = 80): array
    {
        if (! $this->recsColumn()) {
            return [];
        }
        $byIo = [];
        foreach ($this->buildingPlacementRows($space) as $r) {
            $byIo[$r['io_id']] = $r;
        }
        $rows = DB::table('ahg_exhibition_placement as ep')
            ->leftJoin('information_object_i18n as ioi', function ($j) { $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en'); })
            ->whereIn('ep.exhibition_space_id', $this->buildingSpaceIds($space))->whereNotNull('ep.recommendations_json')
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->select('ep.information_object_id as src_io', 'ep.recommendations_json as recs', 'ioi.title as src_title')->get();
        $seen = [];
        $out = [];
        foreach ($rows as $row) {
            $recs = json_decode((string) $row->recs, true);
            if (! is_array($recs)) {
                continue;
            }
            foreach ($recs as $rec) {
                $rid = (int) ($rec['io_id'] ?? 0);
                if ($rid <= 0 || isset($seen[$rid]) || ! $this->recordVisible($rid)) {
                    continue;
                }
                $seen[$rid] = 1;
                $info = $byIo[$rid] ?? null;
                $out[] = [
                    'io_id' => $rid,
                    'title' => $info['title'] ?? ('#'.$rid),
                    'reason' => (string) ($rec['reason'] ?? ''),
                    'source' => $row->src_title ?: ('#'.$row->src_io),
                    'in_building' => $info !== null,
                    'thumb_url' => $this->thumbnailUrl($rid),
                ];
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /** Building-wide distinct objects (io_id + "title (room)") for the guided-tour picker. */
    public function buildingTourObjects(object $space): array
    {
        $seen = [];
        $out = [];
        foreach ($this->buildingPlacementRows($space) as $r) {
            if (isset($seen[$r['io_id']])) {
                continue;
            }
            $seen[$r['io_id']] = 1;
            $out[] = ['io_id' => $r['io_id'], 'title' => $r['title'].' ('.$r['room_name'].')', 'room_id' => $r['room_id'], 'room_name' => $r['room_name']];
        }

        return $out;
    }

    /**
     * heratio#1194 - ordered stops for the accessible (text + narration) tour: each placed
     * object once, in room order, with its description, a thumbnail (+ alt text) and a spoken
     * narration string. This is the screen-reader / keyboard / low-vision alternative to the
     * 3D walkthrough.
     *
     * @return array<int,array<string,mixed>>
     */
    public function accessibleTour(object $space): array
    {
        $ids = $this->buildingSpaceIds($space);
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('ahg_exhibition_placement as ep')
            ->join('ahg_exhibition_space as sp', 'sp.id', '=', 'ep.exhibition_space_id')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->leftJoin('slug as sl', 'sl.object_id', '=', 'ep.information_object_id')
            ->whereIn('ep.exhibition_space_id', $ids)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->whereNotNull('ep.information_object_id')
            ->where(function ($q) { $q->whereNull('ep.wall_or_zone')->orWhere('ep.wall_or_zone', '!=', 'corridor'); })
            ->orderBy('sp.building_seq')->orderBy('sp.id')->orderBy('ep.id')
            ->select('ep.information_object_id as io_id', 'ioi.title', 'ioi.scope_and_content', 'sp.name as room_name', 'sl.slug')
            ->get();

        $seen = [];
        $out = [];
        $n = 0;
        foreach ($rows as $r) {
            $io = (int) $r->io_id;
            if (isset($seen[$io])) {
                continue;
            }
            $seen[$io] = 1;
            $n++;
            $title = $r->title ?: ('#'.$io);
            $desc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($r->scope_and_content ?? ''))));
            $room = (string) $r->room_name;
            $narration = "Stop {$n}".($room !== '' ? ", in {$room}" : '').'. '.$title.'. '
                .($desc !== '' ? $desc : 'No description is recorded for this object.');
            $out[] = [
                'io_id' => $io, 'title' => $title, 'room' => $room, 'slug' => $r->slug,
                'description' => $desc, 'thumb_url' => $this->thumbnailUrl($io),
                'narration' => $narration,
            ];
        }

        return $out;
    }

    private function recsColumn(): bool
    {
        static $has = null;
        if ($has === null) {
            $has = \Illuminate\Support\Facades\Schema::hasColumn('ahg_exhibition_placement', 'recommendations_json');
        }

        return $has;
    }

    /**
     * Content-based related objects within the building (title-token similarity).
     * Prefers AI-precomputed recommendations when present. Always returns rows
     * (falls back to other building objects when nothing scores).
     *
     * @return array<int,array<string,mixed>>
     */
    public function recommendations(object $space, int $ioId, int $limit = 4): array
    {
        $rows = $this->buildingPlacementRows($space);
        if (empty($rows)) {
            return [];
        }
        $byIo = [];
        foreach ($rows as $r) {
            $byIo[$r['io_id']] = $r;
        }

        // 1) AI-precomputed recommendations for this object, if stored.
        if ($this->recsColumn()) {
            $src = DB::table('ahg_exhibition_placement')->whereIn('exhibition_space_id', $this->buildingSpaceIds($space))
                ->where('information_object_id', $ioId)->whereNotNull('recommendations_json')->value('recommendations_json');
            if ($src) {
                $recs = json_decode((string) $src, true);
                if (is_array($recs) && ! empty($recs)) {
                    $out = [];
                    foreach ($recs as $rec) {
                        $rid = (int) ($rec['io_id'] ?? 0);
                        if (isset($byIo[$rid]) && $rid !== $ioId) {
                            $out[] = $byIo[$rid] + ['reason' => (string) ($rec['reason'] ?? ''), 'ai' => true];
                        }
                        if (count($out) >= $limit) {
                            break;
                        }
                    }
                    if (! empty($out)) {
                        return $out;
                    }
                }
            }
        }

        // 2) Content-based: title-token Jaccard.
        $target = $byIo[$ioId] ?? null;
        if (! $target) {
            return [];
        }
        $tt = $this->titleTokens($target['title']);
        $scored = [];
        foreach ($rows as $r) {
            if ($r['io_id'] === $ioId) {
                continue;
            }
            $ct = $this->titleTokens($r['title']);
            $common = array_intersect($tt, $ct);
            $union = count(array_unique(array_merge($tt, $ct)));
            $score = $union > 0 ? count($common) / $union : 0;
            if ($score > 0) {
                $scored[] = $r + ['reason' => 'Shares: '.implode(', ', array_slice($common, 0, 4)), 'ai' => false, '_s' => $score];
            }
        }
        usort($scored, fn ($a, $b) => $b['_s'] <=> $a['_s']);
        $out = array_slice($scored, 0, $limit);
        // 3) Fallback: a couple of other objects so there is always something to discover.
        if (empty($out)) {
            foreach ($rows as $r) {
                if ($r['io_id'] !== $ioId) {
                    $out[] = $r + ['reason' => 'More in this exhibition', 'ai' => false];
                }
                if (count($out) >= 2) {
                    break;
                }
            }
        }

        return array_map(function ($r) { unset($r['_s']); return $r; }, $out);
    }

    /**
     * Precompute AI recommendations per object via the AI gateway (LlmService).
     * Best-effort: failures leave content-based recommendations in place.
     */
    public function generateAiRecommendations(object $space): array
    {
        if (! $this->recsColumn()) {
            return ['ok' => false, 'reason' => 'recommendations column missing'];
        }
        $rows = $this->buildingPlacementRows($space);
        if (count($rows) < 2) {
            return ['ok' => true, 'updated' => 0, 'total' => count($rows)];
        }
        $llm = app(\AhgAiServices\Services\LlmService::class);
        $list = implode("\n", array_map(fn ($r) => $r['io_id'].' | '.$r['title'], array_slice($rows, 0, 60)));
        // Incremental + capped per run so the request never times out on big buildings.
        $done = DB::table('ahg_exhibition_placement')->whereIn('exhibition_space_id', $this->buildingSpaceIds($space))
            ->whereNotNull('recommendations_json')->pluck('information_object_id')->map(fn ($v) => (int) $v)->all();
        $done = array_flip($done);
        $todo = array_values(array_filter($rows, fn ($r) => ! isset($done[$r['io_id']])));
        $candidates = array_slice($todo, 0, 15);
        $updated = 0;
        foreach ($candidates as $r) {
            $prompt = "You are a museum curator suggesting what a visitor should see next.\n".
                "The visitor is viewing: \"".$r['title']."\".\n".
                "From the list below (other objects in the same exhibition), choose up to 3 the visitor would most want to see next, each with a short reason.\n".
                "Return ONLY a JSON array like [{\"io_id\":123,\"reason\":\"...\"}]. Do not include the viewed object (io ".$r['io_id'].").\n\nLIST:\n".$list;
            try {
                $resp = $llm->complete($prompt, ['max_tokens' => 300, 'temperature' => 0.3]);
            } catch (\Throwable $e) {
                $resp = null;
            }
            if (! $resp) {
                continue;
            }
            if (preg_match('/\[.*\]/s', $resp, $m)) {
                $arr = json_decode($m[0], true);
                if (is_array($arr)) {
                    $clean = [];
                    foreach ($arr as $a) {
                        $iid = (int) ($a['io_id'] ?? 0);
                        if ($iid > 0 && $iid !== $r['io_id']) {
                            $clean[] = ['io_id' => $iid, 'reason' => mb_substr(trim((string) ($a['reason'] ?? '')), 0, 160)];
                        }
                    }
                    if (! empty($clean)) {
                        DB::table('ahg_exhibition_placement')->where('id', $r['placement_id'])
                            ->update(['recommendations_json' => json_encode(array_slice($clean, 0, 3)), 'updated_at' => now()]);
                        $updated++;
                    }
                }
            }
        }

        return ['ok' => true, 'updated' => $updated, 'processed' => count($candidates), 'remaining' => max(0, count($todo) - count($candidates))];
    }

    /** heratio#1173 - aggregate visitor analytics for the dashboard. */
    public function visitorAnalytics(object $space, int $days = 30): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_visit')) {
            return ['sessions' => 0, 'avg_seconds' => 0, 'devices' => [], 'dwell' => [], 'top_objects' => []];
        }
        $building = $space->building_id ?: $space->slug;
        $since = now()->subDays($days);
        $visits = DB::table('ahg_exhibition_visit')->where('building_id', $building)->where('started_at', '>=', $since)->get();
        $sessions = $visits->count();
        $durs = $visits->map(function ($v) { return max(0, strtotime($v->last_seen) - strtotime($v->started_at)); });
        $avg = $sessions ? (int) round($durs->avg()) : 0;
        $devices = $visits->groupBy(function ($v) { return $v->device ?: 'desktop'; })->map->count()->all();
        $roomSecs = [];
        $objSecs = [];   // #1187 per-object dwell, to show attention next to raw view counts
        foreach ($visits as $v) {
            $s = $v->room_seconds_json ? json_decode($v->room_seconds_json, true) : [];
            if (is_array($s)) { foreach ($s as $rid => $sec) { $roomSecs[$rid] = ($roomSecs[$rid] ?? 0) + $sec; } }
            $os = ($v->object_seconds_json ?? null) ? json_decode($v->object_seconds_json, true) : [];
            if (is_array($os)) { foreach ($os as $oid => $sec) { $objSecs[(int) $oid] = ($objSecs[(int) $oid] ?? 0) + (int) $sec; } }
        }
        $rids = array_keys($roomSecs);
        $names = $rids ? DB::table('ahg_exhibition_space')->whereIn('id', $rids)->pluck('name', 'id')->all() : [];
        $dwell = [];
        foreach ($roomSecs as $rid => $sec) { $dwell[] = ['room' => $names[$rid] ?? ('#'.$rid), 'seconds' => (int) $sec]; }
        usort($dwell, function ($a, $b) { return $b['seconds'] - $a['seconds']; });
        $top = DB::table('ahg_exhibition_visit_event')->where('building_id', $building)->where('type', 'object')
            ->where('created_at', '>=', $since)->whereNotNull('object_id')
            ->select('object_id', DB::raw('COUNT(*) as c'))->groupBy('object_id')->orderByDesc('c')->limit(10)->get();
        $oids = $this->visibleIds($top->pluck('object_id')->all());
        $titles = $oids ? DB::table('information_object_i18n')->whereIn('id', $oids)->where('culture', 'en')->pluck('title', 'id')->all() : [];
        $topObjects = $top->map(function ($r) use ($titles, $objSecs) {
            return [
                'title' => $titles[$r->object_id] ?? ('#'.$r->object_id),
                'views' => (int) $r->c,
                'seconds' => (int) ($objSecs[(int) $r->object_id] ?? 0),   // #1187 total attention dwell
            ];
        })->all();

        return ['sessions' => $sessions, 'avg_seconds' => $avg, 'devices' => $devices, 'dwell' => array_slice($dwell, 0, 10), 'top_objects' => $topObjects];
    }

    /**
     * heratio#1187 - visitor heatmap. Building room geometry + total dwell seconds per room
     * (from ahg_exhibition_visit.room_seconds_json) + per-object view counts (from
     * visit_event), so the analytics page can render a top-down dwell/attention heatmap.
     */
    public function visitorHeatmap(object $space, int $days = 30): array
    {
        $building = $this->getWalkthroughBuilding($space);
        $b = $space->building_id ?: $space->slug;
        $since = now()->subDays($days);

        // Dwell seconds per room id, plus per-object dwell seconds (#1187 attention).
        $roomSecs = [];
        $objSecs = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_visit')) {
            foreach (DB::table('ahg_exhibition_visit')->where('building_id', $b)->where('started_at', '>=', $since)->get() as $v) {
                $s = $v->room_seconds_json ? json_decode((string) $v->room_seconds_json, true) : [];
                if (is_array($s)) {
                    foreach ($s as $rid => $sec) { $roomSecs[(int) $rid] = ($roomSecs[(int) $rid] ?? 0) + (int) $sec; }
                }
                $os = ($v->object_seconds_json ?? null) ? json_decode((string) $v->object_seconds_json, true) : [];
                if (is_array($os)) {
                    foreach ($os as $oid => $sec) { $objSecs[(int) $oid] = ($objSecs[(int) $oid] ?? 0) + (int) $sec; }
                }
            }
        }

        // Object view counts (popups opened), keyed by object id - the companion signal to
        // dwell: many views + little dwell = an object that draws the eye but loses attention.
        $objViews = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_visit_event')) {
            $rows = DB::table('ahg_exhibition_visit_event')->where('building_id', $b)->where('type', 'object')
                ->where('created_at', '>=', $since)->whereNotNull('object_id')
                ->select('object_id', DB::raw('COUNT(*) as c'))->groupBy('object_id')->get();
            foreach ($rows as $r) { $objViews[(int) $r->object_id] = (int) $r->c; }
        }

        $rooms = [];
        $maxSec = 0;
        $objects = [];
        $maxViews = 0;
        $maxObjSec = 0;
        foreach ($building['rooms'] as $r) {
            $sec = (int) ($roomSecs[$r['id']] ?? 0);
            $maxSec = max($maxSec, $sec);
            $rooms[] = ['id' => $r['id'], 'name' => $r['name'], 'x' => $r['x_offset'], 'z' => $r['z_offset'], 'w' => $r['w'], 'd' => $r['d'], 'seconds' => $sec];
            foreach (($r['stops'] ?? []) as $s) {
                $oid = (int) ($s['information_object_id'] ?? 0);
                $views = $objViews[$oid] ?? 0;
                $osec = (int) ($objSecs[$oid] ?? 0);
                if ($oid && ($views > 0 || $osec > 0)) {
                    $maxViews = max($maxViews, $views);
                    $maxObjSec = max($maxObjSec, $osec);
                    $objects[] = [
                        'x' => $r['x_offset'] + (float) ($s['pos_x'] ?? 0.5) * $r['w'],
                        'z' => $r['z_offset'] + (float) ($s['pos_y'] ?? 0.5) * $r['d'],
                        'views' => $views, 'seconds' => $osec, 'title' => $s['title'] ?? ('#'.$oid),
                    ];
                }
            }
        }

        return [
            'rooms' => $rooms, 'objects' => $objects,
            'max_seconds' => $maxSec, 'max_views' => $maxViews, 'max_object_seconds' => $maxObjSec,
            'min_x' => $building['min_x'] ?? 0, 'max_x' => $building['max_x'] ?? 0,
            'min_z' => $building['min_z'] ?? 0, 'max_z' => $building['max_z'] ?? 0,
        ];
    }
}
