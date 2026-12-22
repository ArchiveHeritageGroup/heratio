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
    public function updatePlacementOnSurface(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['on_surface' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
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
