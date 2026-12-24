<?php

/**
 * ExhibitionSpacePlacementController - exhibition space object placement and furniture: place, move, remove and adjust placements (size, tilt, spotlight, display case, floor, lay flat, view, z-order), wall placements, layout and furniture assets
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use Illuminate\Http\Request;

/**
 * exhibition space object placement and furniture: place, move, remove and adjust placements (size, tilt, spotlight, display case, floor, lay flat, view, z-order), wall placements, layout and furniture assets
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpacePlacementController extends ExhibitionSpaceControllerBase
{
    public function placePlacement(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate([
            'information_object_id' => 'required|integer|min:1',
            'size_units_used' => 'nullable|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
        ]);
        try {
            $this->service->placePlacement([
                'id' => $request->input('placement_id'),
                'exhibition_space_id' => (int) $space->id,
                'information_object_id' => (int) $request->input('information_object_id'),
                'size_units_used' => (float) $request->input('size_units_used', 0),
                'starts_at' => $request->input('starts_at'),
                'ends_at' => $request->input('ends_at'),
                'exhibition_id' => $request->input('exhibition_id'),
                'notes' => $request->input('notes'),
            ]);

            return redirect()->route('exhibition-space.show', ['slug' => $slug])
                ->with('success', __('Placement saved.'));
        } catch (\Throwable $e) {
            return redirect()->route('exhibition-space.show', ['slug' => $slug])
                ->with('error', $e->getMessage());
        }
    }

    public function removePlacement(int $placementId)
    {
        $row = \Illuminate\Support\Facades\DB::table('ahg_exhibition_placement')->where('id', $placementId)->first();
        if (! $row) {
            abort(404);
        }
        $space = $this->service->getById((int) $row->exhibition_space_id);
        $this->service->removePlacement($placementId);
        $slug = $space ? $space->slug : '';

        return redirect()->route('exhibition-space.show', ['slug' => $slug])
            ->with('success', __('Placement removed.'));
    }

    /** AJAX: current placements for the space (used to rebuild the wall view). */
    public function placementsJson(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }

        return response()->json(['ok' => true, 'placements' => $this->service->getPlacementsForBuilder((int) $space->id)]);
    }

    /** AJAX: create a placement hung on a wall at along-wall u + height v (wall view). */
    public function placeWallAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'information_object_id' => 'required|integer|min:1',
            'wall' => 'required|string|max:40',
            'u' => 'required|numeric', 'v' => 'required|numeric',
        ]);
        try {
            $p = $this->service->placeOnWall((int) $space->id, (int) $data['information_object_id'], $data['wall'], (float) $data['u'], (float) $data['v']);

            return response()->json(['ok' => true, 'placement' => $p]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** AJAX: update an object's wall position (u along, v height) in wall view. */
    public function updateWallPosAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'u' => 'required|numeric', 'v' => 'required|numeric',
        ]);
        $ok = $this->service->updateWallPos((int) $space->id, (int) $data['placement_id'], (float) $data['u'], (float) $data['v']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: persist canvas positions for the whole layout. */
    public function saveLayout(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'positions' => 'required|array',
            'positions.*.id' => 'required|integer|min:1',
            'positions.*.pos_x' => 'nullable|numeric',
            'positions.*.pos_y' => 'nullable|numeric',
            'positions.*.rotation_deg' => 'nullable|numeric',
            'positions.*.scale' => 'nullable|numeric',
            'positions.*.z_order' => 'nullable|integer',
        ]);
        $saved = $this->service->saveLayout((int) $space->id, $data['positions']);

        return response()->json(['ok' => true, 'saved' => $saved]);
    }

    /** AJAX: create a placement dropped onto the canvas; returns its builder row. */
    public function placeAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'information_object_id' => 'required|integer|min:1',
            'pos_x' => 'required|numeric',
            'pos_y' => 'required|numeric',
            'size_units_used' => 'nullable|numeric|min:0',
        ]);
        try {
            $placement = $this->service->createPlacementAt(
                (int) $space->id,
                (int) $data['information_object_id'],
                (float) $data['pos_x'],
                (float) $data['pos_y'],
                (float) ($data['size_units_used'] ?? 0)
            );

            return response()->json(['ok' => true, 'placement' => $placement]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** AJAX: remove a placement from the builder. */
    public function removeAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $placementId = (int) $request->input('placement_id');
        $row = \Illuminate\Support\Facades\DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $space->id)->first();
        if (! $row) {
            return response()->json(['ok' => false, 'error' => 'Placement not found.'], 404);
        }
        $this->service->removePlacement($placementId);

        return response()->json(['ok' => true]);
    }

    /** AJAX: update a placement's capacity size from the builder size editor. */
    public function updateSizeAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'size_units_used' => 'required|numeric|min:0',
        ]);
        $ok = $this->service->updatePlacementSize((int) $space->id, (int) $data['placement_id'], (float) $data['size_units_used']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: per-object 3D orientation (tilt) from the builder. Null = auto. */
    public function updateTiltAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false, 'error' => 'Space not found.'], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'tilt_x' => 'nullable|numeric',
            'tilt_z' => 'nullable|numeric',
        ]);
        $tx = isset($data['tilt_x']) && $data['tilt_x'] !== null ? (float) $data['tilt_x'] : null;
        $tz = isset($data['tilt_z']) && $data['tilt_z'] !== null ? (float) $data['tilt_z'] : null;
        $ok = $this->service->updatePlacementTilt((int) $space->id, (int) $data['placement_id'], $tx, $tz);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: toggle a per-object spotlight (#1174). */
    public function updateSpotlightAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'mode' => 'nullable|integer|min:0|max:2',
            'on' => 'nullable|boolean',
        ]);
        // mode: 0 off, 1 on-approach, 2 always-on. Fall back to the legacy boolean `on` (true => 1).
        $mode = array_key_exists('mode', $data) && $data['mode'] !== null
            ? (int) $data['mode']
            : (! empty($data['on']) ? 1 : 0);
        $ok = $this->service->updatePlacementSpotlight((int) $space->id, (int) $data['placement_id'], $mode);

        return response()->json(['ok' => $ok, 'mode' => $mode]);
    }

    /** AJAX: toggle showing this item inside a glass display case. */
    public function updateDisplayCaseAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'on' => 'required|boolean']);
        $ok = $this->service->updatePlacementDisplayCase((int) $space->id, (int) $data['placement_id'], (bool) $data['on']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: toggle standing a 3D model directly on the floor (no pedestal). */
    public function updateOnFloorAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'on' => 'required|boolean']);
        $ok = $this->service->updatePlacementOnFloor((int) $space->id, (int) $data['placement_id'], (bool) $data['on']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX (#1793): stand an item on the furniture under it instead of on a pedestal. */
    public function updateOnSurfaceAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'on' => 'required|boolean']);
        $ok = $this->service->updatePlacementOnSurface((int) $space->id, (int) $data['placement_id'], (bool) $data['on']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX (#1793): the item sits in a case at surface_y metres; null takes it out. */
    public function updateSurfaceYAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'surface_y' => 'nullable|numeric|min:0|max:3']);
        $ok = $this->service->updatePlacementSurfaceY((int) $space->id, (int) $data['placement_id'], isset($data['surface_y']) ? (float) $data['surface_y'] : null);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX (#1793): put an item on top of another item (base_id), or take it off (null). */
    public function updateStackAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'base_id' => 'nullable|integer|min:1']);
        $ok = $this->service->updatePlacementBase((int) $space->id, (int) $data['placement_id'], isset($data['base_id']) ? (int) $data['base_id'] : null);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: lay a picture flat (in its case, on a table, or on the floor). */
    public function updateLayFlatAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'on' => 'required|boolean']);
        $ok = $this->service->updatePlacementLayFlat((int) $space->id, (int) $data['placement_id'], (bool) $data['on']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: set/clear the curator viewing spot for a placement (room-local fraction; null clears). */
    public function updatePlacementViewAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'placement_id' => 'required|integer|min:1',
            'view_x' => 'nullable|numeric',
            'view_y' => 'nullable|numeric',
        ]);
        $vx = array_key_exists('view_x', $data) && $data['view_x'] !== null ? (float) $data['view_x'] : null;
        $vy = array_key_exists('view_y', $data) && $data['view_y'] !== null ? (float) $data['view_y'] : null;
        $ok = $this->service->updatePlacementView((int) $space->id, (int) $data['placement_id'], $vx, $vy);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: bring-to-front / send-to-back (z-order). */
    public function updateZOrderAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['placement_id' => 'required|integer|min:1', 'z' => 'required|integer']);
        $ok = $this->service->updatePlacementZOrder((int) $space->id, (int) $data['placement_id'], (int) $data['z']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: add a furniture/fitting item to this room at floor-fraction (fx,fy). */
    public function furnitureAddAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['kind' => 'nullable|string|max:32', 'fx' => 'nullable|numeric', 'fy' => 'nullable|numeric', 'asset_id' => 'nullable|integer|min:1']);
        if (! empty($data['asset_id'])) {
            $asset = $this->service->getFurnitureAsset((int) $data['asset_id']);
            if (! $asset) {
                return response()->json(['ok' => false, 'error' => 'asset not found'], 404);
            }
            $row = $this->service->addFurniture((int) $space->id, 'asset', (float) ($data['fx'] ?? 0.5), (float) ($data['fy'] ?? 0.5), $asset->file_path, $asset->ext);
            $row['label'] = $asset->label;
        } else {
            $row = $this->service->addFurniture((int) $space->id, (string) ($data['kind'] ?? 'pedestal'), (float) ($data['fx'] ?? 0.5), (float) ($data['fy'] ?? 0.5));
        }

        return response()->json(['ok' => true, 'item' => $row]);
    }

    /** Upload a custom furniture asset (3D model or image) into the reusable library. */
    public function uploadFurnitureAsset(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        // Validate by EXTENSION, not MIME: binary 3D formats (glb/gltf/obj/stl/ply) have no reliable
        // MIME type, so a mimes: rule silently rejects them - only images would pass.
        $request->validate([
            'asset' => 'required|file|extensions:glb,gltf,obj,stl,ply,jpeg,jpg,png,webp|max:51200',
            'label' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);
        $file = $request->file('asset');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'glb');
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $kind = in_array($ext, ['jpg', 'png', 'webp'], true) ? 'image' : 'model';
        $dir = rtrim((string) config('heratio.uploads_path'), '/').'/exhibition-furniture';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $base = \Illuminate\Support\Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'furniture';
        $filename = $base.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $path = '/uploads/exhibition-furniture/'.$filename;
        $label = $request->input('label') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $asset = $this->service->addFurnitureAsset((string) $label, $path, $ext, $kind, $request->input('description'));

        return response()->json(['ok' => true, 'asset' => $asset]);
    }

    /** Remove a furniture asset from the library (placed copies keep their denormalised path). */
    public function deleteFurnitureAssetAjax(Request $request, string $slug)
    {
        if (! $this->service->getBySlug($slug)) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['id' => 'required|integer|min:1']);

        return response()->json(['ok' => $this->service->deleteFurnitureAsset((int) $data['id'])]);
    }

    /** AJAX: move/rotate/scale a furniture item. */
    public function furnitureMoveAjax(Request $request, string $slug)
    {
        if (! $this->service->getBySlug($slug)) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['id' => 'required|integer|min:1', 'fx' => 'required|numeric', 'fy' => 'required|numeric', 'rot' => 'nullable|numeric', 'scale' => 'nullable|numeric', 'segments' => 'nullable|integer|min:2|max:20']);
        $ok = $this->service->moveFurniture((int) $data['id'], (float) $data['fx'], (float) $data['fy'], isset($data['rot']) ? (float) $data['rot'] : null, isset($data['scale']) ? (float) $data['scale'] : null, isset($data['segments']) ? (int) $data['segments'] : null);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: save explicit pole offsets for a rope railing. */
    public function furniturePolesAjax(Request $request, string $slug)
    {
        if (! $this->service->getBySlug($slug)) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate([
            'id' => 'required|integer|min:1',
            'poles' => 'present|array',
            'poles.*.x' => 'required|numeric',
            'poles.*.z' => 'required|numeric',
        ]);
        $ok = $this->service->saveFurniturePoles((int) $data['id'], $data['poles']);

        return response()->json(['ok' => $ok]);
    }

    /** AJAX: remove a furniture item. */
    public function furnitureRemoveAjax(Request $request, string $slug)
    {
        if (! $this->service->getBySlug($slug)) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['id' => 'required|integer|min:1']);
        $ok = $this->service->removeFurniture((int) $data['id']);

        return response()->json(['ok' => $ok]);
    }
}
