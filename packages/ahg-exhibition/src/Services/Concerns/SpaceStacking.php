<?php

/**
 * SpaceStacking - exhibition items that stand on other things (heratio#1793): On top
 * (on the furniture under the item) and Add on top of (on another placed item).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services\Concerns;

use Illuminate\Support\Facades\DB;

trait SpaceStacking
{
    /** #1793 Toggle whether an item stands on the furniture under it (no pedestal). */
    /** Display case / floor / stacking fields of a placement row, as the builder and walkthrough payloads carry them. */
    protected function stackingFlags(object $r): array
    {
        return [
            'display_case' => (int) ($r->display_case ?? 0),
            'on_floor' => (int) ($r->on_floor ?? 0),
            'on_surface' => (int) ($r->on_surface ?? 0),
            'on_placement_id' => ! empty($r->on_placement_id) ? (int) $r->on_placement_id : null,
            'lay_flat' => (int) ($r->lay_flat ?? 0),
            'surface_y' => isset($r->surface_y) ? (float) $r->surface_y : null,
        ];
    }

    public function updatePlacementOnSurface(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['on_surface' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    /**
     * #1793 Sits in a case: the item stands at this height in metres (the floor of a
     * library display case, its tray or plinth) with no table or pedestal of its own.
     * Null takes it out again. Refused outside 0 to 3 m.
     */
    public function updatePlacementSurfaceY(int $exhibitionSpaceId, int $placementId, ?float $surfaceY): bool
    {
        if ($surfaceY !== null && ($surfaceY < 0 || $surfaceY > 3)) {
            return false;
        }

        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['surface_y' => $surfaceY === null ? null : round($surfaceY, 3), 'updated_at' => now()]) > 0;
    }

    /**
     * #1793 Put a placement on top of another placement in the same space, or take it off
     * (null). Refused when the base is not in the space, is the item itself, or already
     * stands (directly or further down) on the item, which would make a loop.
     */
    public function updatePlacementBase(int $exhibitionSpaceId, int $placementId, ?int $baseId): bool
    {
        $inSpace = fn (int $id) => DB::table('ahg_exhibition_placement')->where('id', $id)->where('exhibition_space_id', $exhibitionSpaceId)->exists();
        if (! $inSpace($placementId)) {
            return false;
        }
        if ($baseId !== null) {
            if ($baseId === $placementId || ! $inSpace($baseId)) {
                return false;
            }
            for ($id = $baseId, $hops = 0; $id && $hops < 50; $hops++) {
                $id = (int) DB::table('ahg_exhibition_placement')->where('id', $id)->value('on_placement_id');
                if ($id === $placementId) {
                    return false;
                }
            }
        }

        return DB::table('ahg_exhibition_placement')->where('id', $placementId)
            ->update(['on_placement_id' => $baseId, 'updated_at' => now()]) > 0;
    }
}
