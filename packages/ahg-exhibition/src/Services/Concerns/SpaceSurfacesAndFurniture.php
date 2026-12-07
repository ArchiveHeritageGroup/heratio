<?php

/**
 * SpaceSurfacesAndFurniture - exhibition space surfaces and furniture: floor plan, ceiling, wall and floor images, scan shell, floor tiling, wall colours, furniture and furniture assets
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
 * exhibition space surfaces and furniture: floor plan, ceiling, wall and floor images, scan shell, floor tiling, wall colours, furniture and furniture assets
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceSurfacesAndFurniture
{
    public function setFloorplan(int $exhibitionSpaceId, string $publicPath, ?float $widthM = null, ?float $heightM = null): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)->update(array_filter([
            'floorplan_image_path' => $publicPath,
            'floorplan_width_m' => $widthM,
            'floorplan_height_m' => $heightM,
            'updated_at' => now(),
        ], fn ($v) => $v !== null));
    }

    /** Set or clear the room ceiling image (pass null to clear). */
    public function setCeiling(int $exhibitionSpaceId, ?string $publicPath): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['ceiling_image_path' => $publicPath, 'updated_at' => now()]);
    }

    /** Set or clear the room wall (painted/decorated) image - the ALL-WALLS default. */
    public function setWallImage(int $exhibitionSpaceId, ?string $publicPath): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['wall_image_path' => $publicPath, 'updated_at' => now()]);
    }

    /** Set or clear the decorative floor picture (stretched over the whole room floor). */
    public function setFloorImage(int $exhibitionSpaceId, ?string $publicPath): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['floor_image_path' => $publicPath, 'updated_at' => now()]);
    }

    /** heratio#1156: set (or clear, with null) the photoreal capture shell for a room. */
    public function setScanShell(int $exhibitionSpaceId, ?string $publicPath): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['scan_shell_path' => $publicPath, 'updated_at' => now()]);
    }

    /** heratio#1156: fit-scale for the scan shell + the 360/Matterport embed URL. */
    public function setScanMeta(int $exhibitionSpaceId, ?float $scale, ?string $embedUrl): void
    {
        $patch = ['updated_at' => now()];
        if ($scale !== null) {
            $patch['scan_shell_scale'] = max(0.001, min(1000, $scale));
        }
        // embedUrl is set verbatim (empty string clears it); only http(s) URLs are honoured at render time.
        $patch['scan_embed_url'] = ($embedUrl !== null && trim($embedUrl) !== '') ? trim($embedUrl) : null;
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)->update($patch);
    }

    /** Set the floor tiling for a room: grout-grid on/off + tile size (m, 0.25-10) + grout width (mm, 0.5-100). */
    public function setFloorTiling(int $exhibitionSpaceId, bool $grout, ?float $tileM = null, ?float $groutMm = null): void
    {
        $upd = ['floor_grout' => $grout ? 1 : 0, 'updated_at' => now()];
        if ($tileM !== null) {
            $upd['floor_tile_m'] = max(0.25, min(10.0, $tileM));
        }
        if ($groutMm !== null) {
            $upd['floor_grout_mm'] = max(0.5, min(100.0, $groutMm));
        }
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)->update($upd);
    }

    /** Per-wall images: {edgeIndex|dividerId: publicPath}. Falls back to the all-walls default per wall. */
    public function getWallImages(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->wall_images_json)) {
            return [];
        }
        $m = json_decode((string) $space->wall_images_json, true);

        return is_array($m) ? $m : [];
    }

    /**
     * Normalise a wall-surfacing key, or null if it is not a wall we can surface.
     *
     * Two kinds of wall coexist and BOTH are valid keys here (#1469):
     *   - a perimeter/polygon edge, addressed by numeric index: 0, 1, 2, ...
     *   - an interior divider, addressed by its string id: `wall-1780600482102`,
     *     with an optional `|b` suffix selecting the divider's BACK face.
     *
     * Dividers were unsurfaceable not because the storage could not hold them -
     * these maps are JSON objects, whose keys are strings either way - but
     * because the setters took `int $edge` and cast it, so a divider id arrived
     * as 0 and painted edge 0 instead. No schema change was needed; only this.
     */
    public function wallKey(int $exhibitionSpaceId, int|string $wall): ?string
    {
        if (is_int($wall)) {
            return ($wall >= 0 && $wall <= 99) ? (string) $wall : null;
        }
        $w = trim($wall);
        if ($w === '') {
            return null;
        }
        if (ctype_digit($w)) {
            return ((int) $w >= 0 && (int) $w <= 99) ? $w : null;
        }

        // A divider key is validated against the dividers this space actually has,
        // NOT against a pattern. saveWalls() stores whatever id the client sends
        // (defaulting to `wall-<index>`), so ids are arbitrary strings - the proof
        // room uses `wall-proof-1` while the builder generates `wall-<timestamp>`.
        // A regex guess would have rejected the former. Checking the real list also
        // stops junk keys accumulating in the JSON for dividers that do not exist.
        $base = str_ends_with($w, '|b') ? substr($w, 0, -2) : $w;
        foreach ($this->getWalls($exhibitionSpaceId) as $divider) {
            if ((string) ($divider['id'] ?? '') === $base) {
                return $w;
            }
        }

        return null;
    }

    /** Set or clear the wall image for one edge or divider face (null path removes the override). */
    public function setWallImageForEdge(int $exhibitionSpaceId, int|string $edge, ?string $publicPath): void
    {
        $key = $this->wallKey($exhibitionSpaceId, $edge);
        if ($key === null) {
            return;
        }
        $map = $this->getWallImages($exhibitionSpaceId);
        if ($publicPath === null) {
            unset($map[$key]);
        } else {
            $map[$key] = $publicPath;
        }
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['wall_images_json' => empty($map) ? null : json_encode($map), 'updated_at' => now()]);
    }

    /** Set or clear the all-walls default paint colour (#hex, or null to revert to plaster/image). */
    public function setWallColor(int $exhibitionSpaceId, ?string $hex): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['wall_color' => $hex, 'updated_at' => now()]);
    }

    /** Per-wall paint colours: {edgeIndex|dividerId: '#hex'}. Falls back to the all-walls colour per wall. */
    public function getWallColors(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->wall_colors_json)) {
            return [];
        }
        $m = json_decode((string) $space->wall_colors_json, true);

        return is_array($m) ? $m : [];
    }

    /** Set or clear the paint colour for one edge or divider face (null removes the override). */
    public function setWallColorForEdge(int $exhibitionSpaceId, int|string $edge, ?string $hex): void
    {
        $key = $this->wallKey($exhibitionSpaceId, $edge);
        if ($key === null) {
            return;
        }
        $map = $this->getWallColors($exhibitionSpaceId);
        if ($hex === null) {
            unset($map[$key]);
        } else {
            $map[$key] = $hex;
        }
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['wall_colors_json' => empty($map) ? null : json_encode($map), 'updated_at' => now()]);
    }

    /** Furniture placed in a room: [{id,kind,pos_x,pos_y,rotation_deg,scale}] (positions are 0-1 of the room). */
    public function getFurniture(int $exhibitionSpaceId): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_furniture')) {
            return [];
        }

        return DB::table('ahg_exhibition_furniture')->where('exhibition_space_id', $exhibitionSpaceId)
            ->orderBy('id')->get()->map(function ($r) {
                $poles = (! empty($r->pole_json) && is_array($pj = json_decode((string) $r->pole_json, true))) ? $pj : null;
                // Uploaded-asset furniture shows its filename (not the generic "asset"): strip dir, the upload hash and extension.
                $label = null;
                if (! empty($r->asset_path)) {
                    $base = pathinfo((string) $r->asset_path, PATHINFO_FILENAME);
                    $base = preg_replace('/-[0-9a-f]{8}$/i', '', $base);
                    $label = ucfirst(trim(str_replace(['-', '_'], ' ', $base)));
                }

                return ['id' => (int) $r->id, 'kind' => $r->kind, 'pos_x' => (float) $r->pos_x, 'pos_y' => (float) $r->pos_y, 'rotation_deg' => (float) $r->rotation_deg, 'scale' => (float) $r->scale, 'segments' => (int) ($r->segments ?? 2), 'poles' => $poles, 'asset_path' => $r->asset_path ?? null, 'asset_ext' => $r->asset_ext ?? null, 'label' => $label];
            })->all();
    }

    public function addFurniture(int $exhibitionSpaceId, string $kind, float $fx, float $fy, ?string $assetPath = null, ?string $assetExt = null): array
    {
        // Uploaded-asset furniture uses kind='asset'; procedural pieces must be a known kind.
        if ($assetPath === null && ! in_array($kind, self::FURNITURE_KINDS, true)) {
            $kind = 'pedestal';
        }
        $fx = max(0.0, min(1.0, $fx)); $fy = max(0.0, min(1.0, $fy));
        $id = (int) DB::table('ahg_exhibition_furniture')->insertGetId([
            'exhibition_space_id' => $exhibitionSpaceId, 'kind' => $kind,
            'pos_x' => $fx, 'pos_y' => $fy, 'rotation_deg' => 0, 'scale' => 1, 'segments' => 2,
            'asset_path' => $assetPath, 'asset_ext' => $assetExt,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['id' => $id, 'kind' => $kind, 'pos_x' => $fx, 'pos_y' => $fy, 'rotation_deg' => 0.0, 'scale' => 1.0, 'segments' => 2, 'asset_path' => $assetPath, 'asset_ext' => $assetExt];
    }

    // -------- Custom furniture library (uploaded models/images, reusable across rooms) --------

    /** All uploaded furniture assets (global library). */
    public function listFurnitureAssets(): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_furniture_asset')) {
            return [];
        }

        return DB::table('ahg_exhibition_furniture_asset')->orderByDesc('id')->get()->map(function ($r) {
            return ['id' => (int) $r->id, 'label' => $r->label, 'file_path' => $r->file_path, 'ext' => $r->ext, 'asset_kind' => $r->asset_kind, 'description' => $r->description ?? null];
        })->all();
    }

    public function addFurnitureAsset(string $label, string $path, string $ext, string $kind, ?string $description = null): array
    {
        $id = (int) DB::table('ahg_exhibition_furniture_asset')->insertGetId([
            'label' => $label, 'file_path' => $path, 'ext' => $ext, 'asset_kind' => $kind, 'description' => $description,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['id' => $id, 'label' => $label, 'file_path' => $path, 'ext' => $ext, 'asset_kind' => $kind, 'description' => $description];
    }

    public function getFurnitureAsset(int $id): ?object
    {
        return DB::table('ahg_exhibition_furniture_asset')->where('id', $id)->first();
    }

    public function deleteFurnitureAsset(int $id): bool
    {
        return DB::table('ahg_exhibition_furniture_asset')->where('id', $id)->delete() > 0;
    }

    public function moveFurniture(int $id, float $fx, float $fy, ?float $rot = null, ?float $scale = null, ?int $segments = null): bool
    {
        $upd = ['pos_x' => max(0.0, min(1.0, $fx)), 'pos_y' => max(0.0, min(1.0, $fy)), 'updated_at' => now()];
        if ($rot !== null) { $upd['rotation_deg'] = $rot; }
        if ($scale !== null) { $upd['scale'] = max(0.3, min(4.0, $scale)); }
        if ($segments !== null) { $upd['segments'] = max(2, min(20, $segments)); }   // rope-railing pole count

        return DB::table('ahg_exhibition_furniture')->where('id', $id)->update($upd) > 0;
    }

    public function removeFurniture(int $id): bool
    {
        return DB::table('ahg_exhibition_furniture')->where('id', $id)->delete() > 0;
    }

    /**
     * Save explicit per-pole offsets for a rope railing (metres, relative to the railing centre).
     * Empty/short list clears it (the walkthrough then falls back to evenly-spaced `segments`).
     *
     * @param  array<int,array{x:float,z:float}>  $poles
     */
    public function saveFurniturePoles(int $id, array $poles): bool
    {
        $clean = [];
        foreach ($poles as $p) {
            if (! is_array($p) || ! isset($p['x'], $p['z'])) {
                continue;
            }
            $clean[] = ['x' => round((float) $p['x'], 3), 'z' => round((float) $p['z'], 3)];
        }
        $json = count($clean) >= 2 ? json_encode($clean) : null;

        return DB::table('ahg_exhibition_furniture')->where('id', $id)
            ->update(['pole_json' => $json, 'segments' => max(2, count($clean) ?: 2), 'updated_at' => now()]) > 0;
    }
}
