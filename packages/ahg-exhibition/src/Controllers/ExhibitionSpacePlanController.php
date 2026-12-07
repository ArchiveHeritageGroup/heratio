<?php

/**
 * ExhibitionSpacePlanController - exhibition space floor plan editing: plan saves (groups, stairs, room floors, room locks), rooms, shapes, corridors, doors, windows, walls, building plan image and room dimensions
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use Illuminate\Http\Request;

/**
 * exhibition space floor plan editing: plan saves (groups, stairs, room floors, room locks), rooms, shapes, corridors, doors, windows, walls, building plan image and room dimensions
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpacePlanController extends ExhibitionSpaceControllerBase
{
    /** AJAX: save a room's plan position (+ optional size). */
    public function savePlanAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'room_id' => 'required|integer|min:1',
            'x' => 'required|numeric', 'y' => 'required|numeric',
            'w' => 'nullable|numeric', 'd' => 'nullable|numeric', 'rot' => 'nullable|numeric',
        ]);
        $ok = $this->service->savePlanRoom((int) $space->id, (int) $data['room_id'], (float) $data['x'], (float) $data['y'],
            isset($data['w']) ? (float) $data['w'] : null, isset($data['d']) ? (float) $data['d'] : null,
            isset($data['rot']) ? (float) $data['rot'] : null);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: set plan group keys on rooms (#1143 move-as-one-unit). */
    public function savePlanGroupAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'groups' => 'required|array',
            'groups.*.room_id' => 'required|integer|min:1',
            'groups.*.group' => 'nullable|string|max:40',
        ]);
        $n = $this->service->setRoomGroups($space, $data['groups']);

        return response()->json(['ok' => true, 'updated' => $n]);
    }

    /** AJAX: save building stairs (#1169 plan-editor authoring). */
    public function savePlanStairsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'stairs' => 'present|array',
            'stairs.*.x' => 'required|numeric',
            'stairs.*.z' => 'required|numeric',
            'stairs.*.from_floor' => 'nullable|integer',
            'stairs.*.to_floor' => 'nullable|integer',
            'stairs.*.from_room' => 'nullable|integer',
            'stairs.*.to_room' => 'nullable|integer',
            'stairs.*.width' => 'nullable|numeric',
            'stairs.*.length' => 'nullable|numeric',
            'stairs.*.length2' => 'nullable|numeric',
            'stairs.*.rot' => 'nullable|numeric',
            'stairs.*.hand' => 'nullable|string|in:left,right',
            'stairs.*.kind' => 'nullable|string|in:straight,elbow',
        ]);
        $this->service->saveBuildingStairs($space, $data['stairs']);

        return response()->json(['ok' => true]);
    }

    /** AJAX: set a room's floor level (#1169 multi-floor). */
    public function savePlanRoomFloorAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['room_id' => 'required|integer|min:1', 'floor' => 'required|integer|min:-5|max:20']);
        $ok = $this->service->setRoomFloor($space, (int) $data['room_id'], (int) $data['floor']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: lock/unlock a room (#1143). */
    public function savePlanRoomLockAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['room_id' => 'required|integer|min:1', 'locked' => 'required|boolean']);
        $ok = $this->service->setRoomLocked($space, (int) $data['room_id'], (bool) $data['locked']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: delete a room from the building. */
    public function deleteRoomAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['room_id' => 'required|integer|min:1']);
        $ok = $this->service->deleteBuildingRoom($space, (int) $data['room_id']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: save the blueprint's world rectangle (metres) after move/resize. */
    public function planImageRectAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'x' => 'required|numeric', 'y' => 'required|numeric',
            'w' => 'required|numeric|min:0.5', 'h' => 'required|numeric|min:0.5',
        ]);
        $this->service->savePlanImageRect($space, (float) $data['x'], (float) $data['y'], (float) $data['w'], (float) $data['h']);

        return response()->json(['ok' => true]);
    }

    /** AJAX: add a new room to this space's building (from the plan editor). */
    public function addRoomAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $room = $this->service->addBuildingRoom($space, $request->input('name'));

        return response()->json(['ok' => true, 'room' => $room]);
    }

    /** AJAX: save a room's footprint polygon (normalized points), or clear it. */
    public function saveShapeAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'room_id' => 'required|integer|min:1',
            'points' => 'nullable|array',
        ]);
        $room = $this->service->getById((int) $data['room_id']);
        if (! $room || (($room->building_id ?? null) !== ($space->building_id ?? null) && (int) $room->id !== (int) $space->id)) {
            return response()->json(['ok' => false], 403);
        }
        $this->service->saveShape((int) $room->id, $data['points'] ?? null);

        return response()->json(['ok' => true, 'shape' => $this->service->getShape((int) $room->id)]);
    }

    /** AJAX: add a corridor object (building-space) at building-fraction (x,y). */
    public function corridorAddAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'information_object_id' => 'required|integer|min:1',
            'x' => 'required|numeric', 'y' => 'required|numeric',
        ]);
        $placement = $this->service->createCorridorPlacement($space, (int) $data['information_object_id'], (float) $data['x'], (float) $data['y']);

        return response()->json(['ok' => true, 'placement' => $placement]);
    }

    /** AJAX: move a corridor object to building-fraction (x,y). */
    public function corridorMoveAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'x' => 'required|numeric', 'y' => 'required|numeric',
        ]);
        $ok = $this->service->moveCorridorPlacement($space, (int) $data['placement_id'], (float) $data['x'], (float) $data['y']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: remove a corridor object. */
    public function corridorRemoveAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1']);
        // Scope: only remove a corridor placement that belongs to this building.
        $corridor = collect($this->service->getBuildingCorridorObjects($space))->firstWhere('id', (int) $data['placement_id']);
        if (! $corridor) {
            return response()->json(['ok' => false], 403);
        }
        $ok = $this->service->removePlacement((int) $data['placement_id']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: save the doors for one room of this building. */
    public function saveDoorsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'room_id' => 'required|integer|min:1',
            'doors' => 'present|array',
        ]);
        // Only allow editing rooms in the same building (or the space itself).
        $room = $this->service->getById((int) $data['room_id']);
        if (! $room || (($room->building_id ?? null) !== ($space->building_id ?? null) && (int) $room->id !== (int) $space->id)) {
            return response()->json(['ok' => false], 403);
        }
        $this->service->saveDoors((int) $room->id, $data['doors']);

        return response()->json(['ok' => true, 'doors' => $this->service->getDoors((int) $room->id)]);
    }

    /** heratio#1172 - save a room's windows from the plan editor. */
    public function saveWindowsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'room_id' => 'required|integer|min:1',
            'windows' => 'present|array',
        ]);
        $room = $this->service->getById((int) $data['room_id']);
        if (! $room || (($room->building_id ?? null) !== ($space->building_id ?? null) && (int) $room->id !== (int) $space->id)) {
            return response()->json(['ok' => false], 403);
        }
        $this->service->saveWindows((int) $room->id, $data['windows']);

        return response()->json(['ok' => true, 'windows' => $this->service->getWindows((int) $room->id)]);
    }

    /** Upload a building plan / blueprint image (background for the plan editor). */
    public function uploadBuildingPlan(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate(['plan_image' => 'required|image|mimes:jpeg,png,webp,svg|max:8192']);
        $file = $request->file('plan_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $dir = config('heratio.storage_path').'/uploads/exhibition-plans';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = ($space->building_id ?: $space->slug).'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $this->service->setBuildingPlanImage($space, '/uploads/exhibition-plans/'.$filename);

        return redirect()->route('exhibition-space.plan', ['slug' => $slug])->with('success', __('Building plan uploaded.'));
    }

    /** Clear the building plan image. */
    public function clearBuildingPlan(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $this->service->setBuildingPlanImage($space, null);

        return redirect()->route('exhibition-space.plan', ['slug' => $slug])->with('success', __('Building plan cleared.'));
    }

    /** AJAX: persist interior wall segments for a space. */
    public function saveWallsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'walls' => 'present|array',
            'walls.*.x1' => 'required|numeric',
            'walls.*.z1' => 'required|numeric',
            'walls.*.x2' => 'required|numeric',
            'walls.*.z2' => 'required|numeric',
            'walls.*.id' => 'nullable|string|max:40',
        ]);
        $this->service->saveWalls((int) $space->id, $data['walls']);

        return response()->json(['ok' => true, 'walls' => $this->service->getWalls((int) $space->id)]);
    }

    /** AJAX: assign a placement to a specific wall (empty = auto nearest). */
    public function updateWallAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'wall' => 'nullable|string|max:40',
        ]);
        $ok = $this->service->updatePlacementWall((int) $space->id, (int) $data['placement_id'], $data['wall'] ?? null);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: set room dimensions (width/depth/wall height) from the Builder. */
    public function roomDimsAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'room_w' => 'nullable|numeric', 'room_d' => 'nullable|numeric', 'room_h' => 'nullable|numeric',
        ]);
        $this->service->updateRoomDims(
            (int) $space->id,
            isset($data['room_w']) ? (float) $data['room_w'] : null,
            isset($data['room_d']) ? (float) $data['room_d'] : null,
            isset($data['room_h']) ? (float) $data['room_h'] : null
        );

        return response()->json(['ok' => true]);
    }
}
