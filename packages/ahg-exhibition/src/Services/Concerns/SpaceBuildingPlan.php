<?php

/**
 * SpaceBuildingPlan - exhibition building plans: walkthrough building, corridor objects, plan, stairs, plan image, rooms (add, group, delete, lock, floor, save), walkthrough path and stops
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
 * exhibition building plans: walkthrough building, corridor objects, plan, stairs, plan image, rooms (add, group, delete, lock, floor, save), walkthrough path and stops
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceBuildingPlan
{
    /**
     * Assemble the building for the walkthrough: all rooms sharing this space's
     * building_id (or just this space when ungrouped), laid out in a row along X
     * with each room sized by its own room_w/room_d/room_h. Each room carries its
     * own stops + interior walls + floorplan + x-offset (world units).
     *
     * @return array{rooms:array<int,array<string,mixed>>,total_w:float,max_d:float,max_h:float}
     */
    public function getWalkthroughBuilding(object $space): array
    {
        $rooms = (! empty($space->building_id))
            ? DB::table('ahg_exhibition_space')->where('building_id', $space->building_id)
                ->orderBy('building_seq')->orderBy('id')->get()->all()
            : [$space];

        // Plan mode = at least one room has explicit plan coordinates.
        $planMode = false;
        foreach ($rooms as $r) {
            if ($r->bld_x !== null && $r->bld_y !== null) {
                $planMode = true;
                break;
            }
        }

        $out = [];
        $xCursor = 0.0;
        $maxH = 0.0;
        $minX = null;
        $maxX = null;
        $minZ = null;
        $maxZ = null;
        foreach ($rooms as $r) {
            $dim = $this->roomDims($r);
            if ($planMode && $r->bld_x !== null && $r->bld_y !== null) {
                $x = (float) $r->bld_x;
                $z = (float) $r->bld_y;          // top-left origin on the plan
            } else {
                $x = $xCursor;
                $z = -$dim['d'] / 2;             // auto-row, centred in z
                $xCursor += $dim['w'];
            }
            $out[] = [
                'id' => (int) $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'w' => $dim['w'], 'd' => $dim['d'], 'h' => $dim['h'],
                'x_offset' => $x, 'z_offset' => $z,
                'rot' => ($planMode && $r->bld_rot !== null) ? (float) $r->bld_rot : 0.0,
                'is_current' => (int) $r->id === (int) $space->id,
                'floorplan' => $r->floorplan_image_path ?? null,
                'ceiling' => $r->ceiling_image_path ?? null,
                'wall_image' => $r->wall_image_path ?? null,
                'floor_image' => $r->floor_image_path ?? null,   // decorative floor picture (stretched)
                'floor_grout' => (int) ($r->floor_grout ?? 0),   // overlay a grout grid on the floor image
                'floor_tile_m' => (float) ($r->floor_tile_m ?? 2),   // floor tile size in metres (marble + floor-image grout)
                'floor_grout_mm' => (float) ($r->floor_grout_mm ?? 8),   // grout-line width (mm)

                'wall_color' => $r->wall_color ?? null,          // all-walls paint colour (#hex), used when no image
                'wall_colors' => (! empty($r->wall_colors_json) && is_array($wc = json_decode((string) $r->wall_colors_json, true))) ? $wc : new \stdClass,   // per-edge paint colours
                'wall_images' => (! empty($r->wall_images_json) && is_array($wi = json_decode((string) $r->wall_images_json, true))) ? $wi : new \stdClass,   // #wall-pictures per-edge overrides
                'furniture' => $this->getFurniture((int) $r->id),   // placeable furniture & fittings

                'stops' => $this->getWalkthroughStops((int) $r->id),
                'walls' => $this->getWalls((int) $r->id),
                'doors' => $this->getDoors((int) $r->id),
                'windows' => $this->getWindows((int) $r->id),   // #1172
                'shape' => $this->getShape((int) $r->id),
                'live' => $this->liveState($r),
                'floor' => (int) ($r->floor_level ?? 0),           // heratio#1169 building level (numeric; from floor_level)
                'is_outdoor' => (int) ($r->is_outdoor ?? 0) === 1, // heratio#1170 open-air space
                'scan_shell' => $r->scan_shell_path ?? null,       // heratio#1156 photoreal capture shell (glTF/OBJ/etc.) rendered as the room backdrop
                'scan_shell_scale' => (float) ($r->scan_shell_scale ?? 1),   // uniform fit-scale for the shell
                'scan_embed' => $r->scan_embed_url ?? null,        // 360/Matterport embed URL (overlay)
            ];
            $minX = $minX === null ? $x : min($minX, $x);
            $maxX = $maxX === null ? $x + $dim['w'] : max($maxX, $x + $dim['w']);
            $minZ = $minZ === null ? $z : min($minZ, $z);
            $maxZ = $maxZ === null ? $z + $dim['d'] : max($maxZ, $z + $dim['d']);
            $maxH = max($maxH, $dim['h']);
        }

        $hasOutdoor = false;
        foreach ($out as $rm) {
            if (!empty($rm['is_outdoor'])) { $hasOutdoor = true; break; }
        }
        $stairs = $space->stairs_json ?? null;
        if (is_string($stairs)) { $stairs = json_decode($stairs, true); }

        // heratio#1217: building-scale hints. A big building streams its rooms in the
        // walkthrough (build-on-approach + dispose-on-leave) so it stays performant;
        // small buildings keep the instant build-everything-up-front behaviour unchanged.
        $roomCount = count($out);
        $objectCount = 0;
        foreach ($out as $rm) {
            $objectCount += is_array($rm['stops'] ?? null) ? count($rm['stops']) : 0;
        }
        $lazy = $roomCount > (int) config('heratio.exhibition_lazy_room_threshold', 12)
            || $objectCount > (int) config('heratio.exhibition_lazy_object_threshold', 120);

        return [
            'rooms' => $out, 'plan_mode' => $planMode,
            'corridor' => $this->getBuildingCorridorObjects($space),
            'min_x' => $minX ?? 0, 'max_x' => $maxX ?? 0, 'min_z' => $minZ ?? 0, 'max_z' => $maxZ ?? 0,
            'total_w' => ($maxX ?? 0) - ($minX ?? 0), 'max_d' => ($maxZ ?? 0) - ($minZ ?? 0), 'max_h' => $maxH,
            'floor_height' => max(4.5, $maxH + 0.5),           // heratio#1169 metres between floors (clears the tallest walls so floors stack)
            'has_outdoor' => $hasOutdoor,                       // heratio#1170 sky + sun when true
            'stairs' => is_array($stairs) ? $stairs : [],       // heratio#1169 [{x,z,from_floor,to_floor}]
            'room_count' => $roomCount,                         // heratio#1217 building-scale hint
            'object_count' => $objectCount,                     // heratio#1217 building-scale hint
            'lazy' => $lazy,                                    // heratio#1217 stream rooms when true (big building)
        ];
    }

    /** Space ids belonging to a space's building (or just the space when ungrouped). */
    private function buildingSpaceIds(object $space): array
    {
        if (! empty($space->building_id)) {
            return DB::table('ahg_exhibition_space')->where('building_id', $space->building_id)->pluck('id')->map(fn ($v) => (int) $v)->all();
        }

        return [(int) $space->id];
    }

    /**
     * Corridor objects for a building: placements flagged wall_or_zone='corridor'
     * whose pos_x/pos_y are fractions (0-1) of the building bounding box. Returns
     * walkthrough-ready stops (title, description, media, record link).
     *
     * @return array<int,array<string,mixed>>
     */
    public function getBuildingCorridorObjects(object $space): array
    {
        $ids = $this->buildingSpaceIds($space);
        if (empty($ids)) {
            return [];
        }
        $rows = DB::table('ahg_exhibition_placement as ep')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->leftJoin('slug as sl', 'sl.object_id', '=', 'ep.information_object_id')
            ->whereIn('ep.exhibition_space_id', $ids)
            ->where('ep.wall_or_zone', 'corridor')
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->select('ep.id', 'ep.information_object_id', 'ep.pos_x', 'ep.pos_y', 'ep.rotation_deg', 'ep.scale',
                'ep.model_tilt_x', 'ep.model_tilt_z', 'ioi.title as title', 'ioi.scope_and_content as description', 'sl.slug as slug')
            ->get();

        return $rows->map(function ($r) {
            $desc = trim(strip_tags((string) ($r->description ?? '')));
            $media = $this->getObjectMedia((int) $r->information_object_id);

            return [
                'id' => (int) $r->id,
                'information_object_id' => (int) $r->information_object_id,
                'title' => $r->title ?: ('#'.$r->information_object_id),
                'description' => mb_strlen($desc) > 400 ? mb_substr($desc, 0, 400).'...' : $desc,
                'pos_x' => $r->pos_x !== null ? (float) $r->pos_x : 0.5,
                'pos_y' => $r->pos_y !== null ? (float) $r->pos_y : 0.5,
                'rotation_deg' => (float) ($r->rotation_deg ?? 0),
                'scale' => (float) ($r->scale ?? 1),
                'kind' => $media['kind'],
                'model_url' => $media['model_url'],
                'model_oversize' => ! empty($media['model_oversize']),   // too big to load in the browser -> placeholder
                'model_format' => $media['format'],
                'splat_url' => $media['splat_url'] ?? null,   // #1193 Gaussian splat (in-room DropInViewer)
                'splat_center' => $media['splat_center'] ?? null,
                'splat_radius' => $media['splat_radius'] ?? null,
                'splat_view_url' => $media['splat_view_url'] ?? null,
                'tilt_x' => $r->model_tilt_x !== null ? (float) $r->model_tilt_x : null,
                'tilt_z' => $r->model_tilt_z !== null ? (float) $r->model_tilt_z : null,
                'image_url' => $media['image_url'],
                'doc_url' => $media['doc_url'] ?? null,
                'record_url' => $r->slug ? '/'.$r->slug : null,
            ];
        })->all();
    }

    // -------- Building plan editor (#1143: floor-plan layout) --------

    /** Rooms of a building for the plan editor + the plan image (from any room that has one). */
    public function getBuildingPlan(object $space): array
    {
        $rooms = (! empty($space->building_id))
            ? DB::table('ahg_exhibition_space')->where('building_id', $space->building_id)->orderBy('building_seq')->orderBy('id')->get()->all()
            : [$space];
        $plan = null;
        $planRect = null;
        $list = [];
        $minX = $maxX = $minZ = $maxZ = null;
        foreach ($rooms as $r) {
            if (! $plan && ! empty($r->building_plan_image)) {
                $plan = $r->building_plan_image;
                if ($r->building_plan_w !== null) {
                    $planRect = ['x' => (float) $r->building_plan_x, 'y' => (float) $r->building_plan_y, 'w' => (float) $r->building_plan_w, 'h' => (float) $r->building_plan_h];
                }
            }
            $dim = $this->roomDims($r);
            $list[] = [
                'id' => (int) $r->id, 'name' => $r->name, 'slug' => $r->slug,
                'w' => $dim['w'], 'd' => $dim['d'],
                'bld_x' => $r->bld_x !== null ? (float) $r->bld_x : null,
                'bld_y' => $r->bld_y !== null ? (float) $r->bld_y : null,
                'rot' => $r->bld_rot !== null ? (float) $r->bld_rot : 0.0,
                'doors' => $this->getDoors((int) $r->id),
                'windows' => $this->getWindows((int) $r->id),   // #1172 authoring
                'shape' => $this->getShape((int) $r->id),
                'group' => $r->bld_group ?? null,   // #1143: move-as-one-unit group key
                'locked' => (int) ($r->bld_locked ?? 0) === 1,   // #1143: room "done" lock
                'floor' => (int) ($r->floor_level ?? 0),   // #1169: for name-based stair linking
                'is_current' => (int) $r->id === (int) $space->id,
            ];
            if ($r->bld_x !== null && $r->bld_y !== null) {
                $x = (float) $r->bld_x;
                $z = (float) $r->bld_y;
                $minX = $minX === null ? $x : min($minX, $x);
                $maxX = $maxX === null ? $x + $dim['w'] : max($maxX, $x + $dim['w']);
                $minZ = $minZ === null ? $z : min($minZ, $z);
                $maxZ = $maxZ === null ? $z + $dim['d'] : max($maxZ, $z + $dim['d']);
            }
        }

        // World-anchor the blueprint: if an image exists but has no rect yet,
        // default it to the building extent so it lines up with the rooms.
        if ($plan && ! $planRect) {
            $planRect = $this->defaultPlanRect($space);
        }

        return [
            'rooms' => $list, 'plan_image' => $plan, 'plan_rect' => $planRect,
            'corridor' => $this->getBuildingCorridorObjects($space),
            'stairs' => $this->getStairs($space),   // #1169 plan-editor stairs authoring
            'bbox' => ['min_x' => $minX ?? 0, 'max_x' => $maxX ?? 0, 'min_z' => $minZ ?? 0, 'max_z' => $maxZ ?? 0],
        ];
    }

    /** Stairs (#1169) decoded from the space's stairs_json. */
    public function getStairs(object $space): array
    {
        $s = $space->stairs_json ?? null;
        if (is_string($s)) {
            $s = json_decode($s, true);
        }

        return is_array($s) ? array_values($s) : [];
    }

    /**
     * Persist building stairs on EVERY room of the building (so any room's
     * walkthrough sees them - getWalkthroughBuilding reads the viewed space's
     * stairs_json). Each stair: {x, z, from_floor, to_floor, width} in metres.
     *
     * @param  array<int,array<string,mixed>>  $stairs
     */
    public function saveBuildingStairs(object $space, array $stairs): void
    {
        $clean = [];
        foreach ($stairs as $st) {
            if ((int) ($st['from_floor'] ?? 0) === (int) ($st['to_floor'] ?? 1)) {
                continue;   // a staircase must link two different floors
            }
            $clean[] = [
                'x' => round((float) ($st['x'] ?? 0), 2),
                'z' => round((float) ($st['z'] ?? 0), 2),
                'from_floor' => (int) ($st['from_floor'] ?? 0),
                'to_floor' => (int) ($st['to_floor'] ?? 1),
                'from_room' => isset($st['from_room']) ? (int) $st['from_room'] : null,   // #1169 name-based linking
                'to_room' => isset($st['to_room']) ? (int) $st['to_room'] : null,
                'width' => max(0.6, min(8, (float) ($st['width'] ?? 1.6))),
                'length' => max(1.5, min(30, (float) ($st['length'] ?? 3))),    // run of the first flight (metres)
                'length2' => max(1.5, min(30, (float) ($st['length2'] ?? ($st['length'] ?? 3)))),   // second flight (elbow)
                'rot' => ((int) round((float) ($st['rot'] ?? 0)) % 360 + 360) % 360,   // overall orientation (degrees)
                'hand' => in_array(($st['hand'] ?? 'right'), ['left', 'right'], true) ? $st['hand'] : 'right',   // elbow turn direction
                'kind' => in_array(($st['kind'] ?? 'straight'), ['straight', 'elbow'], true) ? $st['kind'] : 'straight',
            ];
        }
        $json = $clean ? json_encode($clean) : null;
        $q = DB::table('ahg_exhibition_space');
        if (! empty($space->building_id)) {
            $q->where('building_id', $space->building_id);
        } else {
            $q->where('id', $space->id);
        }
        $q->update(['stairs_json' => $json, 'updated_at' => now()]);
    }

    /** Default world rect for a blueprint image = the building's extent (metres). */
    private function defaultPlanRect(object $space): array
    {
        $rooms = (! empty($space->building_id))
            ? DB::table('ahg_exhibition_space')->where('building_id', $space->building_id)->get()->all()
            : [$space];
        $maxR = 0.0;
        $maxB = 0.0;
        foreach ($rooms as $r) {
            $dim = $this->roomDims($r);
            $x = $r->bld_x !== null ? (float) $r->bld_x : 0.0;
            $y = $r->bld_y !== null ? (float) $r->bld_y : 0.0;
            $maxR = max($maxR, $x + $dim['w']);
            $maxB = max($maxB, $y + $dim['d']);
        }

        return ['x' => 0.0, 'y' => 0.0, 'w' => max(30.0, $maxR + 2), 'h' => max(22.0, $maxB + 2)];
    }

    /** Persist an adjusted blueprint world rect (applied to all building rooms). */
    public function savePlanImageRect(object $space, float $x, float $y, float $w, float $h): void
    {
        $q = DB::table('ahg_exhibition_space');
        if (! empty($space->building_id)) {
            $q->where('building_id', $space->building_id);
        } else {
            $q->where('id', $space->id);
        }
        $q->update(['building_plan_x' => $x, 'building_plan_y' => $y, 'building_plan_w' => max(1, $w), 'building_plan_h' => max(1, $h), 'updated_at' => now()]);
    }

    /**
     * Create a new room in this space's building (creating a building from the
     * space if it has none) and place it to the right of the existing rooms.
     * Returns the plan-editor row for the new room.
     *
     * @return array<string,mixed>
     */
    public function addBuildingRoom(object $space, ?string $name = null): array
    {
        $bid = $space->building_id;
        if (empty($bid)) {
            $bid = $space->slug;
            DB::table('ahg_exhibition_space')->where('id', $space->id)->update(['building_id' => $bid, 'building_seq' => 0, 'updated_at' => now()]);
        }
        $rooms = DB::table('ahg_exhibition_space')->where('building_id', $bid)->get();
        $maxSeq = 0;
        $maxRight = 0.0;
        $topY = null;
        foreach ($rooms as $r) {
            $maxSeq = max($maxSeq, (int) ($r->building_seq ?? 0));
            $dim = $this->roomDims($r);
            if ($r->bld_x !== null && $r->bld_y !== null) {
                $maxRight = max($maxRight, (float) $r->bld_x + $dim['w']);
                $topY = $topY === null ? (float) $r->bld_y : min($topY, (float) $r->bld_y);
            }
        }
        $x = $maxRight > 0 ? $maxRight + 1 : 1.0;
        $y = $topY ?? 1.0;
        $nm = ($name !== null && trim($name) !== '') ? trim($name) : 'New Room';
        $id = (int) DB::table('ahg_exhibition_space')->insertGetId([
            'slug' => $this->generateUniqueSlug($nm),
            'name' => $nm,
            'space_type' => 'gallery',
            'capacity_unit' => 'linear_wall_meters',
            'building_id' => $bid,
            'building_seq' => $maxSeq + 1,
            'room_w' => 10, 'room_d' => 8, 'room_h' => 4,
            'bld_x' => $x, 'bld_y' => $y,
            // #1176: every room is a numbered-edge polygon. A new room starts as a unit rectangle
            // (4 walls = edge 0..3) so the whole stack (plan/builder/walkthrough) treats it the same.
            'shape_json' => json_encode([['x' => 0, 'z' => 0], ['x' => 1, 'z' => 0], ['x' => 1, 'z' => 1], ['x' => 0, 'z' => 1]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [
            'id' => $id, 'name' => $nm, 'slug' => $this->getById($id)->slug,
            'w' => 10.0, 'd' => 8.0, 'bld_x' => (float) $x, 'bld_y' => (float) $y, 'rot' => 0.0,
            'doors' => [], 'shape' => [['x' => 0, 'z' => 0], ['x' => 1, 'z' => 0], ['x' => 1, 'z' => 1], ['x' => 0, 'z' => 1]], 'group' => null, 'is_current' => false,
        ];
    }

    /**
     * Set the plan group key on rooms (#1143). Rooms sharing a key move as one
     * unit in the editor and 3D walkthrough. A null key ungroups. Only rooms in
     * this space's building are touched.
     *
     * @param  array<int,array{room_id:int,group:?string}>  $groups
     */
    public function setRoomGroups(object $space, array $groups): int
    {
        $ids = $this->buildingSpaceIds($space);
        $n = 0;
        foreach ($groups as $g) {
            $rid = (int) ($g['room_id'] ?? 0);
            if ($rid <= 0 || ! in_array($rid, $ids, true)) {
                continue;
            }
            $key = (isset($g['group']) && $g['group'] !== '' && $g['group'] !== null) ? substr((string) $g['group'], 0, 40) : null;
            $n += DB::table('ahg_exhibition_space')->where('id', $rid)->update(['bld_group' => $key, 'updated_at' => now()]);
        }

        return $n;
    }

    /** Delete a room from the building (and its placements). Won't delete the room you're editing from. */
    public function deleteBuildingRoom(object $space, int $roomId): bool
    {
        $ids = $this->buildingSpaceIds($space);
        if (! in_array($roomId, $ids, true) || $roomId === (int) $space->id) {
            return false;
        }
        DB::table('ahg_exhibition_placement')->where('exhibition_space_id', $roomId)->delete();
        DB::table('ahg_exhibition_furniture')->where('exhibition_space_id', $roomId)->delete();

        return DB::table('ahg_exhibition_space')->where('id', $roomId)->delete() > 0;
    }

    /** Set which floor a room sits on (#1169 multi-floor). 0 = ground. */
    public function setRoomLocked(object $space, int $roomId, bool $locked): bool
    {
        $ids = $this->buildingSpaceIds($space);
        if (! in_array($roomId, $ids, true)) {
            return false;
        }

        return DB::table('ahg_exhibition_space')->where('id', $roomId)
            ->update(['bld_locked' => $locked ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    public function setRoomFloor(object $space, int $roomId, int $floor): bool
    {
        $ids = $this->buildingSpaceIds($space);
        if (! in_array($roomId, $ids, true)) {
            return false;
        }

        return DB::table('ahg_exhibition_space')->where('id', $roomId)
            ->update(['floor_level' => max(-5, min(20, $floor)), 'updated_at' => now()]) > 0;   // negative = basement
    }

    /** Save a room's plan position + size (metres) + rotation (degrees). */
    public function savePlanRoom(int $buildingMemberId, int $roomId, float $x, float $y, ?float $w, ?float $d, ?float $rot = null): bool
    {
        $member = $this->getById($buildingMemberId);
        $room = $this->getById($roomId);
        if (! $member || ! $room) {
            return false;
        }
        // Only allow editing rooms in the same building (or the room itself).
        if (($member->building_id ?? null) !== ($room->building_id ?? null) && $roomId !== $buildingMemberId) {
            return false;
        }
        $p = ['bld_x' => $x, 'bld_y' => $y, 'updated_at' => now()];
        if ($w !== null) {
            $p['room_w'] = max(1, min(200, $w));
        }
        if ($d !== null) {
            $p['room_d'] = max(1, min(200, $d));
        }
        if ($rot !== null) {
            $p['bld_rot'] = fmod($rot, 360);
        }

        return DB::table('ahg_exhibition_space')->where('id', $roomId)->update($p) > 0;
    }

    /** Set/clear the building plan (blueprint) image, stored on every room of the building. */
    public function setBuildingPlanImage(object $space, ?string $publicPath): void
    {
        $q = DB::table('ahg_exhibition_space');
        if (! empty($space->building_id)) {
            $q->where('building_id', $space->building_id);
        } else {
            $q->where('id', $space->id);
        }
        $payload = ['building_plan_image' => $publicPath, 'updated_at' => now()];
        if ($publicPath === null) {   // clearing: drop the world rect too
            $payload['building_plan_x'] = null;
            $payload['building_plan_y'] = null;
            $payload['building_plan_w'] = null;
            $payload['building_plan_h'] = null;
        } else {                       // new image: seed a default world rect = building extent
            $rect = $this->defaultPlanRect($space);
            $payload['building_plan_x'] = $rect['x'];
            $payload['building_plan_y'] = $rect['y'];
            $payload['building_plan_w'] = $rect['w'];
            $payload['building_plan_h'] = $rect['h'];
        }
        $q->update($payload);
    }

    /**
     * Persist the ordered guided-route of placement ids for the walkthrough.
     *
     * @param  array<int,int>  $placementIds
     */
    public function saveWalkthroughPath(int $exhibitionSpaceId, array $placementIds): void
    {
        $valid = DB::table('ahg_exhibition_placement')
            ->where('exhibition_space_id', $exhibitionSpaceId)
            ->pluck('id')->map(fn ($v) => (int) $v)->all();
        $valid = array_flip($valid);
        $ordered = array_values(array_filter(array_map('intval', $placementIds), fn ($id) => isset($valid[$id])));

        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)->update([
            'walkthrough_path_json' => json_encode($ordered),
            'updated_at' => now(),
        ]);
    }

    /**
     * Authored audio guided tour for the exhibition: an ordered list of objects with a
     * narration script + dwell time each. Stored as guided_tour_json on the space.
     * Returns [{io_id, title, narration, dwell}] enriched with the object title.
     */
    /**
     * Rooms in $space's building, ordered by floor then Room order (building_seq).
     * Ungrouped spaces return just themselves. The FIRST entry is the main room
     * (shared-tour host + walkthrough spawn).
     */
    public function buildingRoomsOrdered(object $space): array
    {
        if (empty($space->building_id)) {
            return [$space];
        }

        return DB::table('ahg_exhibition_space')
            ->where('building_id', $space->building_id)
            ->orderBy('floor_level')->orderBy('building_seq')->orderBy('id')
            ->get()->all();
    }

    public function getWalkthroughStops(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);

        $rows = DB::table('ahg_exhibition_placement as ep')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->leftJoin('slug as sl', 'sl.object_id', '=', 'ep.information_object_id')
            ->where('ep.exhibition_space_id', $exhibitionSpaceId)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->where(function ($q) {   // corridor objects render at building level, not in this room
                $q->whereNull('ep.wall_or_zone')->orWhere('ep.wall_or_zone', '!=', 'corridor');
            })
            ->select(
                'ep.id', 'ep.information_object_id', 'ep.pos_x', 'ep.pos_y',
                'ep.rotation_deg', 'ep.scale', 'ep.size_units_used', 'ep.wall_or_zone',
                'ep.model_tilt_x', 'ep.model_tilt_z', 'ep.wall_u', 'ep.wall_v', 'ep.spotlight', 'ep.display_case', 'ep.on_floor', 'ep.on_surface', 'ep.on_placement_id', 'ep.lay_flat', 'ep.surface_y',
                // #1139: the column has existed since #1138 and the Builder has always
                // written it, but the walkthrough never selected it, so the flag governed
                // nothing. Needed for the on-wall label cards.
                'ep.label_visible',
                'ep.view_x', 'ep.view_y', 'ep.notes', 'ep.remote_peer_id', 'ep.remote_ref', 'ep.remote_payload',
                'ioi.title as title', 'ioi.scope_and_content as description', 'sl.slug as slug'
            )
            ->get();

        $byId = [];
        $stops = [];
        foreach ($rows as $r) {
            $desc = trim(strip_tags((string) ($r->description ?? '')));
            $media = $this->getObjectMedia((int) $r->information_object_id);
            $stop = [
                'id' => (int) $r->id,
                'information_object_id' => (int) $r->information_object_id,
                'title' => $r->title ?: ('#'.$r->information_object_id),
                'description' => mb_strlen($desc) > 400 ? mb_substr($desc, 0, 400).'...' : $desc,
                'caption' => trim((string) ($r->notes ?? '')),   // #1186 per-object AI wall label (placement note); blank when not generative
                'pos_x' => $r->pos_x !== null ? (float) $r->pos_x : 0.5,
                'pos_y' => $r->pos_y !== null ? (float) $r->pos_y : 0.5,
                'rotation_deg' => (float) ($r->rotation_deg ?? 0),
                'scale' => (float) ($r->scale ?? 1),
                'size_units_used' => (float) ($r->size_units_used ?? 0),   // Builder "Size (units)" = metres (longest side); drives 3D model scale
                'view_x' => $r->view_x !== null ? (float) $r->view_x : null,   // curator viewing spot (room-local fraction)
                'view_y' => $r->view_y !== null ? (float) $r->view_y : null,
                'wall_or_zone' => $r->wall_or_zone,
                'kind' => $media['kind'],
                'model_url' => $media['model_url'],
                'model_oversize' => ! empty($media['model_oversize']),   // too big to load in the browser -> placeholder
                'model_format' => $media['format'],
                'splat_url' => $media['splat_url'] ?? null,   // #1193 Gaussian splat (in-room DropInViewer)
                'splat_center' => $media['splat_center'] ?? null,
                'splat_radius' => $media['splat_radius'] ?? null,
                'splat_view_url' => $media['splat_view_url'] ?? null,
                'tilt_x' => $r->model_tilt_x !== null ? (float) $r->model_tilt_x : null,
                'tilt_z' => $r->model_tilt_z !== null ? (float) $r->model_tilt_z : null,
                'wall_u' => $r->wall_u !== null ? (float) $r->wall_u : null,
                'wall_v' => $r->wall_v !== null ? (float) $r->wall_v : null,
                'label_visible' => (int) ($r->label_visible ?? 1),   // #1139 on-wall label card
                'spotlight' => (int) ($r->spotlight ?? 0),
                'display_case' => (int) ($r->display_case ?? 0), 'on_floor' => (int) ($r->on_floor ?? 0), 'on_surface' => (int) ($r->on_surface ?? 0), 'on_placement_id' => ! empty($r->on_placement_id) ? (int) $r->on_placement_id : null, 'lay_flat' => (int) ($r->lay_flat ?? 0), 'surface_y' => isset($r->surface_y) ? (float) $r->surface_y : null,   // #1174 proximity spotlight
                'image_url' => $media['image_url'],
                'doc_url' => $media['doc_url'] ?? null,
                'thumb_url' => $media['image_url'] ?? $this->thumbnailUrl((int) $r->information_object_id),
                'record_url' => $r->slug ? '/'.$r->slug : null,
                'book' => $this->bookRecordId((int) $r->information_object_id) !== null,   // book reader: has pages to turn
            ];
            // #1155 federated twin: a placement with no local IO but a remote_payload is a
            // borrowed peer object - render it read-only from the payload (peer media URLs,
            // "Courtesy of <institution>" caption, link-back to the owner). No local lookup.
            if (empty($r->information_object_id) && ! empty($r->remote_payload)) {
                $rp = json_decode((string) $r->remote_payload, true);
                if (is_array($rp)) {
                    $stop['information_object_id'] = 0;
                    $stop['title'] = trim((string) ($rp['title'] ?? '')) ?: 'Untitled';
                    $rdesc = trim(strip_tags((string) ($rp['description'] ?? '')));
                    $stop['description'] = mb_strlen($rdesc) > 400 ? mb_substr($rdesc, 0, 400).'...' : $rdesc;
                    $stop['kind'] = (string) ($rp['kind'] ?? 'image');
                    $stop['model_url'] = $rp['model_url'] ?? null;
                    $stop['model_oversize'] = false;
                    $stop['model_format'] = (string) ($rp['model_format'] ?? '');
                    $stop['image_url'] = $rp['image_url'] ?? null;
                    $stop['thumb_url'] = $rp['image_url'] ?? null;
                    $stop['record_url'] = $rp['record_url'] ?? null;   // links back to the owning institution's record
                    $stop['splat_url'] = null;
                    $stop['doc_url'] = null;
                    $stop['book'] = false;
                    $stop['remote'] = true;                            // read-only marker for the viewer (no download / reproduce)
                    $stop['remote_peer'] = trim((string) ($rp['peer_name'] ?? ''));
                    if ($stop['remote_peer'] !== '') {
                        $stop['caption'] = 'Courtesy of '.$stop['remote_peer'];
                    }
                }
            }
            $byId[$stop['id']] = $stop;
            $stops[] = $stop;
        }

        // Apply saved guided route if present.
        $path = [];
        if ($space && ! empty($space->walkthrough_path_json)) {
            $decoded = json_decode((string) $space->walkthrough_path_json, true);
            if (is_array($decoded)) {
                $path = $decoded;
            }
        }
        if (! empty($path)) {
            $ordered = [];
            foreach ($path as $pid) {
                if (isset($byId[(int) $pid])) {
                    $ordered[] = $byId[(int) $pid];
                    unset($byId[(int) $pid]);
                }
            }
            foreach ($byId as $remaining) {
                $ordered[] = $remaining;
            }

            return $ordered;
        }

        // Default: reading order (top-to-bottom, then left-to-right).
        usort($stops, function ($a, $b) {
            if (abs($a['pos_y'] - $b['pos_y']) > 0.08) {
                return $a['pos_y'] <=> $b['pos_y'];
            }

            return $a['pos_x'] <=> $b['pos_x'];
        });

        return $stops;
    }
}
