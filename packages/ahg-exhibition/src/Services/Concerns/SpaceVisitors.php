<?php

/**
 * SpaceVisitors - exhibition space visitors: presence, visit beats and events, annotations and guided tours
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
 * exhibition space visitors: presence, visit beats and events, annotations and guided tours
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceVisitors
{
    /**
     * Best-effort sweep of stale presence rows.
     *
     * Deadlock and lock-wait are swallowed BY NAME - 1213 and 1205 - and
     * nothing else is. A bare catch here would hide a missing table or a
     * permissions failure behind the same silence, and this table's history is
     * already one concurrency bug found only because it threw loudly (the
     * updateOrInsert 1062 that became the upsert above).
     *
     * Losing a sweep costs nothing: the row stays invisible to visitors and the
     * next beat collects it.
     */
    private function gcStalePresence(string $building, \Illuminate\Support\Carbon $now): void
    {
        if (random_int(1, self::PRESENCE_GC_ODDS) !== 1) {
            return;
        }

        try {
            DB::table('ahg_exhibition_presence')
                ->where('building_id', $building)
                ->where('last_seen', '<', $now->copy()->subSeconds(15))
                ->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code !== 1213 && $code !== 1205) {
                throw $e;
            }
            // Lost the race to a concurrent beat. The next one collects.
        }
    }

    public function presenceBeat(object $space, array $in, bool $isDocent = false): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_presence')) {
            return ['peers' => [], 'tour' => null];
        }
        $building = $space->building_id ?: $space->slug;
        $token = substr((string) ($in['token'] ?? ''), 0, 64);
        if ($token === '') {
            return ['peers' => [], 'tour' => null];
        }
        $now = now();
        $role = ($isDocent && ($in['role'] ?? '') === 'docent') ? 'docent' : 'visitor';
        $row = [
            'display_name' => mb_substr(trim((string) ($in['name'] ?? '')), 0, 120) ?: 'Visitor',
            'role' => $role,
            'color' => substr((string) ($in['color'] ?? ''), 0, 9) ?: null,
            'room_id' => (isset($in['room_id']) && $in['room_id'] !== null && $in['room_id'] !== '') ? (int) $in['room_id'] : null,
            'pos_x' => isset($in['x']) ? (float) $in['x'] : null,
            'pos_y' => isset($in['y']) ? (float) $in['y'] : null,
            'pos_z' => isset($in['z']) ? (float) $in['z'] : null,
            'yaw' => isset($in['yaw']) ? (float) $in['yaw'] : null,
            'last_seen' => $now,
        ];
        if ($role === 'docent') {   // only a docent may drive the guided tour
            $row['tour_active'] = !empty($in['tour_active']) ? 1 : 0;
            $row['focus_object_id'] = (isset($in['focus_object_id']) && $in['focus_object_id']) ? (int) $in['focus_object_id'] : null;
            $row['docent_msg'] = mb_substr(trim((string) ($in['docent_msg'] ?? '')), 0, 280) ?: null;
        }
        // Atomic upsert (INSERT .. ON DUPLICATE KEY UPDATE) - updateOrInsert races under
        // concurrent ~2/sec beats with the same token and threw 1062 duplicate-key errors.
        DB::table('ahg_exhibition_presence')->upsert(
            [array_merge(['building_id' => $building, 'session_token' => $token], $row)],
            ['building_id', 'session_token'],
            array_keys($row)
        );
        $this->gcStalePresence($building, $now);

        $peers = DB::table('ahg_exhibition_presence')
            ->where('building_id', $building)
            ->where('session_token', '!=', $token)
            ->where('last_seen', '>=', $now->copy()->subSeconds(12))
            ->get(['session_token', 'display_name', 'role', 'color', 'room_id', 'pos_x', 'pos_y', 'pos_z', 'yaw']);

        $docent = DB::table('ahg_exhibition_presence')
            ->where('building_id', $building)->where('role', 'docent')->where('tour_active', 1)
            ->where('last_seen', '>=', $now->copy()->subSeconds(12))
            ->orderBy('last_seen', 'desc')
            ->first(['session_token', 'display_name', 'room_id', 'pos_x', 'pos_y', 'pos_z', 'yaw', 'focus_object_id', 'docent_msg']);
        $tour = $docent ? [
            'docent_token' => $docent->session_token,
            'docent_name' => $docent->display_name,
            'room_id' => $docent->room_id,
            'x' => $docent->pos_x, 'y' => $docent->pos_y, 'z' => $docent->pos_z, 'yaw' => $docent->yaw,
            'focus_object_id' => $docent->focus_object_id,
            'msg' => $docent->docent_msg,
        ] : null;

        // heratio#1173 - capture the visit + per-room dwell from the same beat.
        // heratio#1187 - also bank per-object dwell from the object the visitor currently
        // has open (cur_object), so the heatmap can shade individual objects by attention.
        $curObject = (isset($in['cur_object']) && $in['cur_object']) ? (int) $in['cur_object'] : null;
        // Visitor statistics must never stop the walkthrough itself.
        try {
            $this->recordVisitBeat($space, $token, $in['device'] ?? null, $row['room_id'], $curObject);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[exhibition] visit not recorded: '.$e->getMessage());
        }

        return [
            'peers' => $peers->map(function ($p) {
                return [
                    'token' => $p->session_token, 'name' => $p->display_name, 'role' => $p->role, 'color' => $p->color,
                    'room_id' => $p->room_id, 'x' => $p->pos_x, 'y' => $p->pos_y, 'z' => $p->pos_z, 'yaw' => $p->yaw,
                ];
            })->all(),
            'tour' => $tour,
        ];
    }

    /** heratio#1150 - remove a visitor's presence row on exit (sendBeacon). */
    public function presenceLeave(object $space, string $token): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_presence')) {
            return;
        }
        $building = $space->building_id ?: $space->slug;
        DB::table('ahg_exhibition_presence')->where('building_id', $building)
            ->where('session_token', substr($token, 0, 64))->delete();
    }

    /**
     * heratio#1173 - upsert the visit row + accumulate per-room dwell (called from the beat).
     * heratio#1187 - $objectId is the object the visitor currently has open; per-object dwell
     * is banked into object_seconds_json the same way per-room dwell is banked into room_seconds_json.
     */
    public function recordVisitBeat(object $space, string $token, ?string $device, ?int $roomId, ?int $objectId = null): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_visit')) {
            return;
        }
        $token = substr($token, 0, 64);
        if ($token === '') {
            return;
        }
        $building = $space->building_id ?: $space->slug;
        $now = now();
        $v = DB::table('ahg_exhibition_visit')->where('building_id', $building)->where('session_token', $token)->first();
        if (!$v) {
            // insertOrIgnore: concurrent first beats with the same token must not 1062 on uq_visit.
            DB::table('ahg_exhibition_visit')->insertOrIgnore([
                'building_id' => $building, 'session_token' => $token, 'device' => substr((string) $device, 0, 16) ?: null,
                'cur_room' => $roomId, 'room_entered_at' => $now, 'room_seconds_json' => json_encode([]),
                'cur_object' => $objectId, 'object_entered_at' => $objectId ? $now : null, 'object_seconds_json' => json_encode([]),
                'started_at' => $now, 'last_seen' => $now,
            ]);

            return;
        }
        $upd = ['last_seen' => $now];
        if ((int) $v->cur_room !== (int) $roomId) {   // moved rooms: bank dwell on the one we left
            $secs = $v->room_seconds_json ? json_decode($v->room_seconds_json, true) : [];
            if (!is_array($secs)) { $secs = []; }
            if ($v->cur_room && $v->room_entered_at) {
                $d = min(3600, max(0, $now->getTimestamp() - strtotime($v->room_entered_at)));
                $secs[(string) $v->cur_room] = ($secs[(string) $v->cur_room] ?? 0) + $d;
            }
            $upd['room_seconds_json'] = json_encode($secs);
            $upd['cur_room'] = $roomId;
            $upd['room_entered_at'] = $now;
        }
        // heratio#1187 - focus changed (opened a different object, or closed the popup -> null):
        // bank the dwell accumulated on the object we just left.
        $prevObject = ($v->cur_object ?? null) ? (int) $v->cur_object : null;
        if ((int) $prevObject !== (int) $objectId) {
            $osecs = ($v->object_seconds_json ?? null) ? json_decode($v->object_seconds_json, true) : [];
            if (!is_array($osecs)) { $osecs = []; }
            if ($prevObject && ($v->object_entered_at ?? null)) {
                $od = min(3600, max(0, $now->getTimestamp() - strtotime($v->object_entered_at)));
                $osecs[(string) $prevObject] = ($osecs[(string) $prevObject] ?? 0) + $od;
            }
            $upd['object_seconds_json'] = json_encode($osecs);
            $upd['cur_object'] = $objectId ?: null;
            $upd['object_entered_at'] = $objectId ? $now : null;
        }
        DB::table('ahg_exhibition_visit')->where('id', $v->id)->update($upd);
    }

    /** heratio#1173 - log a visit event (object view / tour / door). */
    public function recordVisitEvent(object $space, string $token, string $type, ?int $roomId, ?int $objectId): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_visit_event')) {
            return;
        }
        $building = $space->building_id ?: $space->slug;
        DB::table('ahg_exhibition_visit_event')->insert([
            'building_id' => $building, 'session_token' => substr($token, 0, 64),
            'type' => substr($type, 0, 16), 'room_id' => $roomId ?: null, 'object_id' => $objectId ?: null, 'created_at' => now(),
        ]);
    }

    /** heratio#1165 - wall graffiti: list all annotations for the building. */
    public function listAnnotations(object $space): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_annotation')) {
            return [];
        }
        $building = $space->building_id ?: $space->slug;

        return DB::table('ahg_exhibition_annotation')->where('building_id', $building)
            ->orderBy('id')->get()->map(function ($r) {
                return [
                    'id' => (int) $r->id, 'room_id' => $r->room_id !== null ? (int) $r->room_id : null,
                    'x' => (float) $r->pos_x, 'y' => (float) $r->pos_y, 'z' => (float) $r->pos_z,
                    'text' => $r->text, 'color' => $r->color, 'author' => $r->author,
                    'yaw' => ($r->yaw !== null ? (float) $r->yaw : null),
                ];
            })->all();
    }

    public function getGuidedTour(object $space): array
    {
        // Shared building-wide tours: gather from every room in the building
        // (main room / Room order first) so the same set appears in each room's
        // builder and in the walkthrough; de-duplicate by tour name (first wins).
        $raw = [];
        foreach ($this->buildingRoomsOrdered($space) as $rm) {
            $j = $rm->guided_tour_json ?? null;
            if (is_string($j)) {
                $j = json_decode($j, true);
            }
            if (!is_array($j) || empty($j)) {
                continue;
            }
            if (isset($j[0]['io_id'])) {   // legacy flat stop array
                $j = [['name' => 'Tour', 'stops' => $j]];
            }
            foreach ($j as $t) {
                if (is_array($t)) {
                    $raw[] = $t;
                }
            }
        }
        if (empty($raw)) {
            return [];
        }
        $seen = [];
        $deduped = [];
        foreach ($raw as $t) {
            $key = mb_strtolower(trim((string) ($t['name'] ?? 'Tour')));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $t;
        }
        $raw = $deduped;
        $ids = [];
        foreach ($raw as $t) {
            foreach (($t['stops'] ?? []) as $s) {
                if (!empty($s['io_id'])) {
                    $ids[] = (int) $s['io_id'];
                }
            }
        }
        $visible = array_flip($this->visibleIds($ids));
        $titles = $ids ? DB::table('information_object_i18n')->whereIn('id', $ids)->where('culture', 'en')
            ->pluck('title', 'id')->all() : [];
        $out = [];
        foreach ($raw as $t) {
            $stops = [];
            foreach (($t['stops'] ?? []) as $s) {
                if (empty($s['io_id']) || ! isset($visible[(int) $s['io_id']])) {
                    continue;   // not published, or restricted: the curator's script goes with it
                }
                $id = (int) $s['io_id'];
                $stops[] = ['io_id' => $id, 'title' => $titles[$id] ?? ('#'.$id), 'narration' => (string) ($s['narration'] ?? ''), 'dwell' => (int) ($s['dwell'] ?? 6), 'audio' => (string) ($s['audio'] ?? '')];
            }
            $out[] = ['name' => (string) ($t['name'] ?? 'Tour'), 'stops' => $stops];
        }

        return $out;
    }

    /** Save the authored guided tours (list of {name, stops}); validates + clamps. */
    public function saveGuidedTour(object $space, array $tours): void
    {
        $clean = [];
        foreach ($tours as $t) {
            $stops = [];
            foreach (($t['stops'] ?? []) as $s) {
                if (empty($s['io_id'])) {
                    continue;
                }
                $stops[] = ['io_id' => (int) $s['io_id'], 'narration' => mb_substr(trim((string) ($s['narration'] ?? '')), 0, 1200), 'dwell' => max(2, min(60, (int) ($s['dwell'] ?? 6))), 'audio' => mb_substr(trim((string) ($s['audio'] ?? '')), 0, 500)];
            }
            if ($stops) {
                $clean[] = ['name' => (mb_substr(trim((string) ($t['name'] ?? 'Tour')), 0, 80) ?: 'Tour'), 'stops' => $stops];
            }
        }
        // Shared building-wide: store the one authoritative set on the MAIN room
        // (first in Room order) and clear the other rooms in the building, so a
        // multi-room building has a single tour list instead of per-room copies.
        $rooms = $this->buildingRoomsOrdered($space);
        $host = $rooms[0] ?? $space;
        DB::table('ahg_exhibition_space')->where('id', $host->id)->update(['guided_tour_json' => json_encode($clean)]);
        if (!empty($space->building_id)) {
            DB::table('ahg_exhibition_space')->where('building_id', $space->building_id)
                ->where('id', '!=', $host->id)->update(['guided_tour_json' => null]);
        }
    }

    /** heratio#1165 - add a graffiti annotation; returns the saved row payload. */
    public function addAnnotation(object $space, array $in): ?array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_annotation')) {
            return null;
        }
        $text = trim((string) ($in['text'] ?? ''));
        if ($text === '') {
            return null;
        }
        $building = $space->building_id ?: $space->slug;
        $id = DB::table('ahg_exhibition_annotation')->insertGetId([
            'building_id' => $building,
            'room_id' => (isset($in['room_id']) && $in['room_id'] !== null && $in['room_id'] !== '') ? (int) $in['room_id'] : null,
            'pos_x' => (float) ($in['x'] ?? 0), 'pos_y' => (float) ($in['y'] ?? 1.6), 'pos_z' => (float) ($in['z'] ?? 0),
            'text' => mb_substr($text, 0, 160),
            'color' => substr((string) ($in['color'] ?? ''), 0, 9) ?: null,
            'author' => mb_substr(trim((string) ($in['author'] ?? '')), 0, 40) ?: null,
            'yaw' => (isset($in['yaw']) && $in['yaw'] !== '' && is_numeric($in['yaw'])) ? (float) $in['yaw'] : null,
            'created_at' => now(),
        ]);

        return [
            'id' => $id, 'room_id' => (isset($in['room_id']) && $in['room_id'] !== '') ? (int) $in['room_id'] : null,
            'x' => (float) ($in['x'] ?? 0), 'y' => (float) ($in['y'] ?? 1.6), 'z' => (float) ($in['z'] ?? 0),
            'text' => mb_substr($text, 0, 160), 'color' => substr((string) ($in['color'] ?? ''), 0, 9) ?: null,
            'author' => mb_substr(trim((string) ($in['author'] ?? '')), 0, 40) ?: null,
            'yaw' => (isset($in['yaw']) && $in['yaw'] !== '' && is_numeric($in['yaw'])) ? (float) $in['yaw'] : null,
        ];
    }

    /** heratio#1165 - delete a graffiti annotation (click-to-delete in the walkthrough). */
    public function deleteAnnotation(object $space, int $id): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_annotation')) {
            return;
        }
        $building = $space->building_id ?: $space->slug;
        DB::table('ahg_exhibition_annotation')->where('building_id', $building)->where('id', $id)->delete();
    }
}
