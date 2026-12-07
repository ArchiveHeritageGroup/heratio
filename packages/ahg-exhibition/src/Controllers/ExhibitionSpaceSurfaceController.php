<?php

/**
 * ExhibitionSpaceSurfaceController - exhibition space surfaces: floor plan, ceiling, wall and floor images, floor grout, scan shell and its metadata, wall colours
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use Illuminate\Http\Request;

/**
 * exhibition space surfaces: floor plan, ceiling, wall and floor images, floor grout, scan shell and its metadata, wall colours
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpaceSurfaceController extends ExhibitionSpaceControllerBase
{
    /** Upload a floorplan background image for the builder canvas. */
    public function uploadFloorplan(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate([
            'floorplan' => 'required|image|mimes:jpeg,jpg,png,webp,svg|max:51200',
            'floorplan_width_m' => 'nullable|numeric|min:0',
            'floorplan_height_m' => 'nullable|numeric|min:0',
        ]);

        $file = $request->file('floorplan');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $dir = config('heratio.storage_path').'/uploads/exhibition-floorplans';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = $space->slug.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $publicPath = '/uploads/exhibition-floorplans/'.$filename;

        $this->service->setFloorplan(
            (int) $space->id,
            $publicPath,
            $request->input('floorplan_width_m') !== null ? (float) $request->input('floorplan_width_m') : null,
            $request->input('floorplan_height_m') !== null ? (float) $request->input('floorplan_height_m') : null
        );

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])
            ->with('success', __('Floorplan uploaded.'));
    }

    /** Upload a ceiling image (painted ceiling) for the 3D room. */
    public function uploadCeiling(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate(['ceiling' => 'required|image|mimes:jpeg,jpg,png,webp|max:51200']);

        $file = $request->file('ceiling');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $dir = config('heratio.storage_path').'/uploads/exhibition-ceilings';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = $space->slug.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $this->service->setCeiling((int) $space->id, '/uploads/exhibition-ceilings/'.$filename);

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])
            ->with('success', __('Ceiling image uploaded.'));
    }

    /** Clear the room ceiling image. */
    public function clearCeiling(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $this->service->setCeiling((int) $space->id, null);

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])
            ->with('success', __('Ceiling image cleared.'));
    }

    /** Upload a decorated/painted wall image (applied to the room's walls). */
    public function uploadWallImage(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate([
            'wall_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:51200',
            'edge' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_|-]+$/'],   // target wall: edge index, or an interior divider id with optional |b back face (#1469). Charset only - the
            // service validates a divider key against the space's ACTUAL dividers, since saveWalls() stores whatever
            // id the client sent (the proof room uses `wall-proof-1`, the builder generates `wall-<timestamp>`).
            // Absent, or all=1, means all walls.
            'all' => 'nullable|boolean',
        ]);
        $file = $request->file('wall_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $dir = config('heratio.storage_path').'/uploads/exhibition-walls';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = $space->slug.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $path = '/uploads/exhibition-walls/'.$filename;
        $allWalls = $request->boolean('all') || $request->input('edge', null) === null;
        if ($allWalls) {
            $this->service->setWallImage((int) $space->id, $path);
        } else {
            $this->service->setWallImageForEdge((int) $space->id, (string) $request->input('edge'), $path);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'path' => $path, 'filename' => $filename, 'all' => $allWalls, 'edge' => $allWalls ? null : (string) $request->input('edge')]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Wall image uploaded.'));
    }

    /** Clear the decorated wall image - the all-walls default, or one wall (edge). */
    public function clearWallImage(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $allWalls = $request->boolean('all') || $request->input('edge', null) === null;
        if ($allWalls) {
            $this->service->setWallImage((int) $space->id, null);
        } else {
            $this->service->setWallImageForEdge((int) $space->id, (string) $request->input('edge'), null);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'all' => $allWalls, 'edge' => $allWalls ? null : (string) $request->input('edge')]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Wall image cleared.'));
    }

    /** Upload a decorative floor picture (stretched over the whole room floor). Mirrors uploadWallImage. */
    public function uploadFloorImage(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate([
            'floor_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:51200',
        ]);
        $file = $request->file('floor_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $dir = config('heratio.storage_path').'/uploads/exhibition-floors';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = $space->slug.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $path = '/uploads/exhibition-floors/'.$filename;
        $this->service->setFloorImage((int) $space->id, $path);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'path' => $path, 'filename' => $filename]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Floor image uploaded.'));
    }

    /** Set this room's floor tiling: grout grid on/off + tile size (m). */
    public function setFloorGroutAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            return response()->json(['ok' => false], 404);
        }
        $data = $request->validate(['on' => 'required|boolean', 'tile_m' => 'nullable|numeric|min:0.25|max:10', 'grout_mm' => 'nullable|numeric|min:0.5|max:100']);
        $this->service->setFloorTiling((int) $space->id, (bool) $data['on'], isset($data['tile_m']) ? (float) $data['tile_m'] : null, isset($data['grout_mm']) ? (float) $data['grout_mm'] : null);

        return response()->json(['ok' => true, 'on' => (bool) $data['on'], 'tile_m' => isset($data['tile_m']) ? (float) $data['tile_m'] : null, 'grout_mm' => isset($data['grout_mm']) ? (float) $data['grout_mm'] : null]);
    }

    /** Clear the decorative floor picture (reverts to floorplan/marble). */
    public function clearFloorImage(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $this->service->setFloorImage((int) $space->id, null);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Floor image cleared.'));
    }

    /**
     * heratio#1156: upload a photoreal capture shell (photogrammetry / glTF / OBJ /
     * scan export) to back the room in the 3D walkthrough. Mirrors uploadFloorImage:
     * stored under /uploads/exhibition-scans, rendered into the room group additively
     * so object placements and the live overlay still sit on top.
     */
    public function uploadScanShell(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        // Mesh shells (GLTFLoader / OBJ / STL / mesh-PLY, #1156) + point clouds (#1183:
        // .pcd via PCDLoader, point-cloud .ply via PLYLoader). Validate by extension - .pcd
        // has no registered MIME type, so the `mimes:` rule can't be used here.
        $request->validate(['scan_shell' => 'required|file|max:204800']);
        $file = $request->file('scan_shell');
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $allowed = ['glb', 'gltf', 'obj', 'stl', 'ply', 'pcd'];
        if (! in_array($ext, $allowed, true)) {
            $msg = 'Unsupported file type. Use glTF/GLB, OBJ, STL, PLY (mesh or point cloud), or PCD. For .las/.e57, export to PLY or PCD first.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $msg], 422);
            }

            return redirect()->route('exhibition-space.builder', ['slug' => $slug])->withErrors(['scan_shell' => $msg]);
        }
        $dir = config('heratio.storage_path').'/uploads/exhibition-scans';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = $space->slug.'-'.substr(md5((string) microtime(true)), 0, 8).'.'.$ext;
        $file->move($dir, $filename);
        $path = '/uploads/exhibition-scans/'.$filename;
        $this->service->setScanShell((int) $space->id, $path);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'path' => $path, 'filename' => $filename, 'ext' => $ext]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Scan shell uploaded.'));
    }

    /** heratio#1156: remove the room's photoreal capture shell. */
    public function clearScanShell(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $this->service->setScanShell((int) $space->id, null);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Scan shell cleared.'));
    }

    /** heratio#1156: persist the scan fit-scale + 360/Matterport embed URL. */
    public function setScanMetaAjax(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $data = $request->validate([
            'scale' => 'nullable|numeric|min:0.001|max:1000',
            'embed_url' => 'nullable|string|max:500|url',
        ]);
        $this->service->setScanMeta(
            (int) $space->id,
            isset($data['scale']) ? (float) $data['scale'] : null,
            $data['embed_url'] ?? ''
        );
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Scan settings saved.'));
    }

    /** Save a wall paint colour - the all-walls default, or one wall (edge). Used when no wall image is set. */
    public function saveWallColor(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $data = $request->validate([
            'color' => 'required|string|regex:/^#?[0-9a-fA-F]{6}$/',
            'edge' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_|-]+$/'],   // edge index or interior divider id; validated against real dividers in the service (#1469)
            'all' => 'nullable|boolean',
        ]);
        $hex = '#'.ltrim($data['color'], '#');
        $allWalls = $request->boolean('all') || $request->input('edge', null) === null;
        if ($allWalls) {
            $this->service->setWallColor((int) $space->id, $hex);
        } else {
            $this->service->setWallColorForEdge((int) $space->id, (string) $request->input('edge'), $hex);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'color' => $hex, 'all' => $allWalls, 'edge' => $allWalls ? null : (string) $request->input('edge')]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Wall colour saved.'));
    }

    /** Clear a wall paint colour - the all-walls default, or one wall (edge). */
    public function clearWallColor(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $allWalls = $request->boolean('all') || $request->input('edge', null) === null;
        if ($allWalls) {
            $this->service->setWallColor((int) $space->id, null);
        } else {
            $this->service->setWallColorForEdge((int) $space->id, (string) $request->input('edge'), null);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'all' => $allWalls, 'edge' => $allWalls ? null : (string) $request->input('edge')]);
        }

        return redirect()->route('exhibition-space.builder', ['slug' => $slug])->with('success', __('Wall colour cleared.'));
    }
}
