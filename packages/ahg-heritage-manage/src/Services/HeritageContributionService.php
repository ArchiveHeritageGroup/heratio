<?php

/**
 * HeritageContributionService - community contributions: the contributor
 * record of a signed-in user, submitting, the review queue, reviewing,
 * contributor profiles and the leaderboard.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgHeritageManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * Ported from the PSIS ContributionService / ContributorService. In Heratio a
 * contributor signs in with the ordinary user account; the heritage_contributor
 * row that holds points, trust level and badges is found (or made) by that
 * user's e-mail address. The old code wrote the user id into contributor_id,
 * which is a foreign key to heritage_contributor, and left out the record and
 * type columns, so no contribution could ever be saved.
 */
class HeritageContributionService
{
    /** The heritage_contributor row for a user, created on first use. */
    public function contributorForUser(int $userId): ?object
    {
        $user = DB::table('user')->where('id', $userId)->first(['id', 'email', 'username']);
        if (! $user || ! $user->email) {
            return null;
        }
        $row = DB::table('heritage_contributor')->where('email', $user->email)->first();
        if ($row) {
            return $row;
        }
        $id = DB::table('heritage_contributor')->insertGetId([
            'email' => $user->email,
            'display_name' => $user->username ?: __('Contributor'),
            'password_hash' => '',
            'trust_level' => 'new',
            'is_active' => 1,
            'is_verified' => 1,
            'email_verified' => 1,
            'points' => 0,
            'created_at' => now(),
        ]);

        return DB::table('heritage_contributor')->find($id);
    }

    /** Active contribution types as arrays for the views. */
    public function types(): array
    {
        return DB::table('heritage_contribution_type')->where('is_active', 1)->orderBy('display_order')->orderBy('id')
            ->get()->map(fn ($t) => $this->typeArray($t))->all();
    }

    private function typeArray(?object $t): array
    {
        $icon = (string) ($t->icon ?? '');

        return [
            'id' => (int) ($t->id ?? 0),
            'code' => (string) ($t->code ?? ''),
            'name' => e((string) ($t->name ?? __('Contribution'))),
            'description' => (string) ($t->description ?? ''),
            'icon' => str_starts_with($icon, 'fa-') ? $icon : 'fa-hands-helping',
            'color' => (string) ($t->color ?? 'primary'),
            'points_value' => (int) ($t->points_value ?? 0),
        ];
    }

    /** The tabs on the contribute page for one record. */
    public function opportunities(int $objectId): array
    {
        $counts = DB::table('heritage_contribution')->where('information_object_id', $objectId)
            ->groupBy('contribution_type_id')->pluck(DB::raw('COUNT(*)'), 'contribution_type_id')->all();

        return array_map(fn ($t) => $t + [
            'available' => true,
            'reason' => '',
            'existing_count' => (int) ($counts[$t['id']] ?? 0),
        ], $this->types());
    }

    /** Save a contribution from the contribute form. Returns the new id. */
    public function submit(int $userId, int $objectId, string $typeCode, array $content): int
    {
        $contributor = $this->contributorForUser($userId);
        $type = DB::table('heritage_contribution_type')->where('code', $typeCode)->where('is_active', 1)->first();
        if (! $contributor || ! $type) {
            throw new \InvalidArgumentException(__('Unknown contribution type.'));
        }
        $content = array_filter($content, fn ($v) => $v !== null && $v !== '' && $v !== []);
        if ($content === []) {
            throw new \InvalidArgumentException(__('The contribution is empty.'));
        }

        $id = DB::table('heritage_contribution')->insertGetId([
            'contributor_id' => $contributor->id,
            'information_object_id' => $objectId,
            'object_id' => $objectId,
            'contribution_type_id' => $type->id,
            'type_code' => $type->code,
            'content' => json_encode($content, JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('heritage_contributor')->where('id', $contributor->id)->update([
            'total_contributions' => DB::raw('COALESCE(total_contributions,0) + 1'),
            'last_contribution_at' => now(),
        ]);

        return (int) $id;
    }

    /** Base query: contribution + type + record title + contributor. */
    private function baseQuery()
    {
        return DB::table('heritage_contribution as c')
            ->leftJoin('heritage_contribution_type as t', 't.id', '=', 'c.contribution_type_id')
            ->leftJoin('heritage_contributor as hc', 'hc.id', '=', 'c.contributor_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', app()->getLocale()))
            ->leftJoin('slug as s', 's.object_id', '=', 'c.information_object_id')
            ->select('c.*', 't.code as t_code', 't.name as t_name', 't.icon as t_icon', 't.color as t_color',
                't.points_value as t_points', 't.description as t_description', 's.slug as item_slug',
                I18nFallback::col('ioi', 'title', 'item_title'), I18nFallback::col('ioi', 'scope_and_content', 'item_description'),
                'hc.display_name', 'hc.trust_level', 'hc.approved_contributions', 'hc.total_contributions', 'hc.rejected_contributions');
    }

    /** One row as the array the views read. */
    public function present(object $c): array
    {
        $total = (int) ($c->total_contributions ?? 0);
        $approved = (int) ($c->approved_contributions ?? 0);

        return [
            'id' => (int) $c->id,
            'status' => (string) $c->status,
            'created_at' => $c->created_at,
            'version_number' => (int) ($c->version_number ?? 1),
            'points_awarded' => (int) ($c->points_awarded ?? 0),
            'review_notes' => $c->review_notes,
            'content' => (array) (json_decode((string) $c->content, true) ?: []),
            'type' => $this->typeArray((object) ['id' => $c->contribution_type_id, 'code' => $c->t_code, 'name' => $c->t_name,
                'icon' => $c->t_icon, 'color' => $c->t_color, 'points_value' => $c->t_points, 'description' => $c->t_description]),
            'item' => ['id' => (int) $c->information_object_id, 'title' => $c->item_title ?: __('Untitled'),
                'slug' => $c->item_slug, 'description' => $c->item_description],
            'contributor' => ['id' => (int) $c->contributor_id, 'display_name' => $c->display_name ?: __('Unknown'),
                'trust_level' => $c->trust_level ?: 'new', 'approved_count' => $approved, 'total_count' => $total,
                'approval_rate' => $total > 0 ? (int) round($approved / $total * 100) : 0],
        ];
    }

    /** Pending contributions, optionally of one type, with counts per type. */
    public function reviewQueue(?string $typeCode): array
    {
        $q = $this->baseQuery()->where('c.status', 'pending');
        if ($typeCode) {
            $q->where('t.code', $typeCode);
        }
        $rows = $q->orderBy('c.created_at')->limit(100)->get();
        $counts = DB::table('heritage_contribution as c')->join('heritage_contribution_type as t', 't.id', '=', 'c.contribution_type_id')
            ->where('c.status', 'pending')->groupBy('t.id', 't.code', 't.name', 't.icon')
            ->select('t.code', 't.name', 't.icon', DB::raw('COUNT(*) as count'))->get()
            ->map(fn ($r) => ['code' => $r->code, 'name' => $r->name, 'icon' => $this->typeArray($r)['icon'], 'count' => (int) $r->count])->all();

        return [
            'contributions' => $rows->map(fn ($r) => $this->present($r))->all(),
            'counts_by_type' => $counts,
            'total' => DB::table('heritage_contribution')->where('status', 'pending')->count(),
        ];
    }

    public function find(int $id): ?array
    {
        $row = $this->baseQuery()->where('c.id', $id)->first();

        return $row ? $this->present($row) : null;
    }

    /** Approve or reject; approval awards the type's points to the contributor. */
    public function decide(int $id, string $decision, ?string $notes, ?int $reviewerId): bool
    {
        $c = DB::table('heritage_contribution')->where('id', $id)->where('status', 'pending')->first();
        if (! $c || ! in_array($decision, ['approve', 'reject'], true)) {
            return false;
        }
        $approve = $decision === 'approve';
        $points = $approve ? (int) DB::table('heritage_contribution_type')->where('id', $c->contribution_type_id)->value('points_value') : 0;

        DB::transaction(function () use ($c, $approve, $points, $notes, $reviewerId) {
            DB::table('heritage_contribution')->where('id', $c->id)->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'points_awarded' => $points,
            ]);
            DB::table('heritage_contributor')->where('id', $c->contributor_id)->update($approve
                ? ['approved_contributions' => DB::raw('COALESCE(approved_contributions,0) + 1'), 'points' => DB::raw('COALESCE(points,0) + '.$points)]
                : ['rejected_contributions' => DB::raw('COALESCE(rejected_contributions,0) + 1')]);
        });

        return true;
    }

    /** The signed-in user's own contributions and totals. */
    public function mine(int $userId, ?string $status): array
    {
        $contributor = $this->contributorForUser($userId);
        if (! $contributor) {
            return [['contributions' => [], 'stats' => []], ['contributor' => [], 'badges' => []]];
        }
        $q = $this->baseQuery()->where('c.contributor_id', $contributor->id);
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $q->where('c.status', $status);
        }
        $all = DB::table('heritage_contribution')->where('contributor_id', $contributor->id);
        $stats = [
            'total' => (clone $all)->count(),
            'approved' => (clone $all)->where('status', 'approved')->count(),
            'pending' => (clone $all)->where('status', 'pending')->count(),
            'total_points' => (int) $contributor->points,
        ];

        return [
            ['contributions' => $q->orderByDesc('c.created_at')->limit(100)->get()->map(fn ($r) => $this->present($r))->all(), 'stats' => $stats],
            $this->profile((int) $contributor->id, false) ?? ['contributor' => (array) $contributor, 'badges' => []],
        ];
    }

    /** A contributor's public profile. $activeOnly hides inactive accounts. */
    public function profile(int $contributorId, bool $activeOnly = true): ?array
    {
        $q = DB::table('heritage_contributor')->where('id', $contributorId);
        if ($activeOnly) {
            $q->where('is_active', 1);
        }
        $contributor = $q->first();
        if (! $contributor) {
            return null;
        }
        unset($contributor->password_hash, $contributor->verify_token, $contributor->email_verify_token, $contributor->password_reset_token);

        $recent = $this->baseQuery()->where('c.contributor_id', $contributorId)->where('c.status', 'approved')
            ->orderByDesc('c.created_at')->limit(10)->get()
            ->map(fn ($r) => ['item_slug' => $r->item_slug, 'item_title' => $r->item_title, 'type_icon' => $this->typeArray((object) ['icon' => $r->t_icon])['icon'],
                'type_name' => e((string) $r->t_name), 'created_at' => $r->created_at])->all();
        $byType = DB::table('heritage_contribution as c')->join('heritage_contribution_type as t', 't.id', '=', 'c.contribution_type_id')
            ->where('c.contributor_id', $contributorId)->where('c.status', 'approved')->groupBy('t.id', 't.name', 't.icon')
            ->select('t.name', 't.icon', DB::raw('COUNT(*) as count'))->get()
            ->map(fn ($r) => ['name' => $r->name, 'icon' => $this->typeArray($r)['icon'], 'count' => (int) $r->count])->all();
        $badges = DB::table('heritage_contributor_badge_award as a')->join('heritage_contributor_badge as b', 'b.id', '=', 'a.badge_id')
            ->where('a.contributor_id', $contributorId)->select('b.name', 'b.description', 'b.icon', 'b.color')->get()
            ->map(fn ($b) => (array) $b)->all();

        return ['contributor' => (array) $contributor, 'badges' => $badges, 'recent_contributions' => $recent, 'stats_by_type' => $byType];
    }

    /** Ranked contributors by points; $period limits to approvals in the last week or month. */
    public function leaderboard(?string $period): array
    {
        $since = match ($period) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            default => null,
        };
        $q = DB::table('heritage_contributor as hc')->where('hc.is_active', 1)
            ->leftJoin('heritage_contribution as c', function ($j) use ($since) {
                $j->on('c.contributor_id', '=', 'hc.id')->where('c.status', '=', 'approved');
                if ($since) {
                    $j->where('c.reviewed_at', '>=', $since);
                }
            })
            ->groupBy('hc.id', 'hc.display_name', 'hc.avatar_url', 'hc.trust_level', 'hc.points')
            ->select('hc.id', 'hc.display_name', 'hc.avatar_url', 'hc.trust_level',
                DB::raw($since ? 'COALESCE(SUM(c.points_awarded),0) as points' : 'hc.points as points'),
                DB::raw('COUNT(c.id) as approved_contributions'),
                DB::raw('(SELECT COUNT(*) FROM heritage_contributor_badge_award a WHERE a.contributor_id = hc.id) as badge_count'));
        if ($since) {
            $q->havingRaw('COUNT(c.id) > 0');
        }
        $rank = 0;

        return $q->orderByDesc('points')->orderBy('hc.id')->limit(50)->get()
            ->map(function ($r) use (&$rank) {
                $rank++;

                return (array) $r + ['rank' => $rank];
            })->all();
    }

    /** Totals for the leaderboard side panel. */
    public function stats(): array
    {
        $t = DB::table('heritage_contribution');

        return [
            'total' => (clone $t)->count(),
            'approved' => (clone $t)->where('status', 'approved')->count(),
            'pending' => (clone $t)->where('status', 'pending')->count(),
            'contributors' => DB::table('heritage_contributor')->where('is_active', 1)->count(),
            'this_week' => (clone $t)->where('created_at', '>=', now()->subWeek())->count(),
            'this_month' => (clone $t)->where('created_at', '>=', now()->subMonth())->count(),
            'by_type' => DB::table('heritage_contribution as c')->join('heritage_contribution_type as tt', 'tt.id', '=', 'c.contribution_type_id')
                ->groupBy('tt.id', 'tt.name', 'tt.icon')->select('tt.name', 'tt.icon', DB::raw('COUNT(*) as total'))->get()
                ->map(fn ($r) => ['name' => $r->name, 'icon' => $this->typeArray($r)['icon'], 'total' => (int) $r->total])->all(),
        ];
    }
}
