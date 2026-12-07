<?php

namespace AhgCore\Support;

use Illuminate\Support\Facades\DB;

/**
 * Audit H-12: one lock order for every writer that shifts lft/rgt.
 *
 * Every nested-set shift rewrites the root row's rgt, so two writers that
 * both lock the root first are serialised; the anchor row (the parent for an
 * insert, the node itself for a move or delete) is then locked and re-read,
 * so the shift is computed from values no other writer can change before
 * commit. Call it inside DB::transaction(), before reading any lft/rgt the
 * shift depends on; outside a transaction the locks would be released at
 * once, so it refuses to run.
 */
final class NestedSetLock
{
    /** Root row of each nested-set tree (AtoM ids). */
    private const ROOTS = [
        'information_object' => 1,
        'term' => 110,
        'actor' => 3,
    ];

    /**
     * Lock the tree's root row, then the anchor row, FOR UPDATE.
     *
     * @return object|null The anchor's fresh id/lft/rgt/parent_id, or null
     *                     when $parentId is null or the row does not exist.
     */
    public static function forParent(string $table, ?int $parentId): ?object
    {
        if (! isset(self::ROOTS[$table])) {
            throw new \InvalidArgumentException("NestedSetLock: no nested-set root known for table {$table}");
        }
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('NestedSetLock::forParent must be called inside DB::transaction()');
        }

        DB::table($table)->where('id', self::ROOTS[$table])->lockForUpdate()->value('id');

        if ($parentId === null) {
            return null;
        }

        return DB::table($table)
            ->where('id', $parentId)
            ->lockForUpdate()
            ->select('id', 'lft', 'rgt', 'parent_id')
            ->first();
    }
}
