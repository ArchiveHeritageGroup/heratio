<?php

/**
 * ExhibitionPlacements - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Current versus withdrawn exhibition placements (exhibition_object rows).
 * A removed object keeps its row, stamped withdrawn_at, as the object's
 * exhibition history; exhibition pages show only current rows.
 */
class ExhibitionPlacements
{
    /**
     * True once exhibition_object has withdrawn_at (migration
     * 2026_12_07_210000). Removing an object then keeps its row as history
     * instead of deleting it; before the migration removal still deletes.
     */
    public static function tracksWithdrawn(): bool
    {
        static $has = null;

        return $has ??= Schema::hasColumn('exhibition_object', 'withdrawn_at');
    }

    /** Join condition for exhibition_object as $alias on $exhibitionColumn, current rows only. */
    public static function joinCurrent(string $alias, string $exhibitionColumn): \Closure
    {
        return fn ($j) => self::onlyCurrent($j->on($alias.'.exhibition_id', '=', $exhibitionColumn), $alias);
    }

    /** Limit an exhibition_object query to objects still in the exhibition. */
    public static function onlyCurrent($query, string $alias = 'exhibition_object')
    {
        return self::tracksWithdrawn() ? $query->whereNull($alias.'.withdrawn_at') : $query;
    }

    /**
     * Take an object out of the exhibition. The placement row is kept, stamped
     * withdrawn_at/by, so the object's record page still shows that it was in
     * this exhibition; the exhibition's own lists show current objects only.
     * Storyline stops at the object are deleted, as the old hard delete did
     * through the foreign key. Before the withdrawn_at migration has run the
     * row is still deleted.
     */
    public static function withdraw(int $exhibitionId, int $exhibitionObjectId, ?int $userId = null): bool
    {
        if (! self::tracksWithdrawn()) {
            return DB::table('exhibition_object')
                ->where('id', $exhibitionObjectId)
                ->where('exhibition_id', $exhibitionId)
                ->delete() > 0;
        }

        return DB::transaction(function () use ($exhibitionId, $exhibitionObjectId, $userId) {
            $done = DB::table('exhibition_object')
                ->where('id', $exhibitionObjectId)
                ->where('exhibition_id', $exhibitionId)
                ->whereNull('withdrawn_at')
                ->update(['withdrawn_at' => now(), 'withdrawn_by' => $userId, 'updated_at' => now()]) > 0;
            if ($done) {
                DB::table('exhibition_storyline_stop')->where('exhibition_object_id', $exhibitionObjectId)->delete();
            }

            return $done;
        });
    }

    /**
     * A record was deleted: take it out of every exhibition it is still in.
     * Rows are kept, stamped withdrawn, as exhibition history (deleted before
     * the withdrawn_at migration, as removal then did). Call inside the
     * delete's transaction. Returns the number of placements touched.
     */
    public static function withdrawRecords(array $objectIds, ?int $userId = null): int
    {
        if ($objectIds === [] || ! Schema::hasTable('exhibition_object')) {
            return 0;
        }
        $rows = self::onlyCurrent(DB::table('exhibition_object'))->whereIn('information_object_id', $objectIds);
        $ids = (clone $rows)->pluck('id')->all();
        if ($ids === []) {
            return 0;
        }
        DB::table('exhibition_storyline_stop')->whereIn('exhibition_object_id', $ids)->delete();

        return self::tracksWithdrawn()
            ? DB::table('exhibition_object')->whereIn('id', $ids)->update(['withdrawn_at' => now(), 'withdrawn_by' => $userId, 'updated_at' => now()])
            : DB::table('exhibition_object')->whereIn('id', $ids)->delete();
    }
}
