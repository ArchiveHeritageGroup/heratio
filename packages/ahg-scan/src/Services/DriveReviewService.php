<?php

/**
 * DriveReviewService - bulk decisions on a shared drive crawl (heratio#1833).
 *
 * A person accepts, rejects or sets the destination of files by folder or by
 * rule (path prefix, extension, older than N years, everything). The
 * proposed_* columns are the seam for automated classification: a person or
 * rule fills them now (proposal_source person/rule); a classifier will later
 * write the same columns with proposal_source 'classifier' and a reason.
 * Every decision is written to ahg_drive_decision (who, what, how many).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use Illuminate\Support\Facades\DB;

class DriveReviewService
{
    public const SCOPES = ['folder', 'prefix', 'extension', 'older_than', 'all'];

    /** Fields a decision may set, besides the decision itself. */
    public const FIELDS = ['proposed_parent_id', 'proposed_repository_id', 'proposed_sector', 'proposed_level_id', 'proposed_access'];

    /**
     * Apply one decision. $decision is a drive_item_decision code or null to
     * leave the decision as it is and only set destination fields.
     * Files already ingested are never changed.
     */
    public static function apply(int $crawlId, string $scope, ?string $value, ?string $decision, array $changes, ?int $userId, ?string $reason = null): int
    {
        if (! in_array($scope, self::SCOPES, true)) {
            throw new \InvalidArgumentException('Unknown scope.');
        }
        $changes = array_intersect_key($changes, array_flip(self::FIELDS));
        $q = self::scoped(DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->where('status', '!=', 'ingested'), $scope, (string) $value);
        $update = $changes + [
            'proposal_source' => in_array($scope, ['folder', 'all'], true) ? 'person' : 'rule',
            'proposal_reason' => $reason !== null && $reason !== '' ? mb_substr($reason, 0, 255) : self::describe($scope, (string) $value),
            'decided_by' => $userId,
            'decided_at' => now(),
        ];
        if ($decision !== null) {
            $update['decision'] = $decision;
            if ($decision !== 'accepted') { // a rejected file leaves the ingest queue
                $q->clone()->where('status', 'queued')->update(['status' => 'inventoried']);
            }
        }

        return DB::transaction(function () use ($q, $update, $crawlId, $scope, $value, $decision, $changes, $userId) {
            $n = $q->update($update);
            DB::table('ahg_drive_decision')->insert([
                'crawl_id' => $crawlId, 'scope' => $scope, 'scope_value' => $value !== null ? mb_substr($value, 0, 1024) : null,
                'decision' => $decision ?? 'unchanged', 'changes' => $changes ? json_encode($changes) : null,
                'items_affected' => $n, 'user_id' => $userId, 'created_at' => now(),
            ]);

            return $n;
        });
    }

    public static function scoped($q, string $scope, string $value)
    {
        $value = trim($value, " \t/");
        $like = fn (string $s) => addcslashes($s, '\\%_');

        return match ($scope) {
            'folder' => $q->where(fn ($w) => $w->where('folder', $value)->orWhere('folder', 'like', $like($value).'/%')),
            'prefix' => $q->where('path', 'like', $like($value).'%'),
            'extension' => $q->where('extension', strtolower(ltrim($value, '.'))),
            'older_than' => $q->where('mtime', '<', now()->subYears(max(1, (int) $value))->format('Y-m-d H:i:s')),
            default => $q,
        };
    }

    private static function describe(string $scope, string $value): string
    {
        return match ($scope) {
            'folder' => __('Folder :v', ['v' => $value === '' ? '/' : $value]),
            'prefix' => __('Path starts with :v', ['v' => $value]),
            'extension' => __('Extension :v', ['v' => $value]),
            'older_than' => __('Older than :v years', ['v' => $value]),
            default => __('All files'),
        };
    }

    /** Folders with counts per decision, for the review screen. */
    public static function folders(int $crawlId, int $limit = 200)
    {
        return DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)
            ->selectRaw("folder, COUNT(*) AS files, SUM(decision='accepted') AS accepted, SUM(decision='rejected') AS rejected, SUM(status='ingested') AS ingested, MAX(proposed_parent_id) AS parent_id")
            ->groupBy('folder')->orderBy('folder')->limit($limit)->get();
    }

    public static function log(int $crawlId, int $limit = 50)
    {
        return DB::table('ahg_drive_decision as d')->leftJoin('user as u', 'u.id', '=', 'd.user_id')
            ->where('d.crawl_id', $crawlId)->orderByDesc('d.id')->limit($limit)
            ->get(['d.*', 'u.username']);
    }
}
