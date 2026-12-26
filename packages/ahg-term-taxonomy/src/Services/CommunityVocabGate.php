<?php

/**
 * heratio#1854 - who may see a community term, label or note that carries an
 * ICIP condition.
 *
 * A condition restricts while its access condition is one of
 * TermProtocolService::RESTRICTED and today falls inside its dates (a seasonal
 * condition lifts by itself when its window closes). A restricted item is
 * shown to administrators and editors, to members and the custodian of the
 * scheme it belongs to, and to stewards of the ICIP community the condition
 * names. Everyone else, including every anonymous visitor, does not see it.
 *
 * Unlike a term_protocol row, a condition here hides only the term, label or
 * note; the records indexed with the term stay visible.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTermTaxonomy\Services;

use AhgCore\Models\AclGroup;
use AhgCore\Services\AclService;
use AhgCore\Services\TermProtocolService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CommunityVocabGate
{
    public static function installed(): bool
    {
        try {
            return Schema::hasTable('ahg_vocab_condition');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function isStaff(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }
        $groups = AclService::getUserGroups($userId);

        return in_array(AclGroup::ADMINISTRATOR_ID, $groups) || in_array(AclGroup::EDITOR_ID, $groups);
    }

    /** Active restricting conditions, as a query. */
    public static function active(): \Illuminate\Database\Query\Builder
    {
        $today = now()->toDateString();

        return DB::table('ahg_vocab_condition as vc')
            ->whereIn('vc.access_condition', TermProtocolService::RESTRICTED)
            ->where(fn ($q) => $q->whereNull('vc.start_date')->orWhere('vc.start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('vc.end_date')->orWhere('vc.end_date', '>=', $today));
    }

    /** Taxonomy ids of the schemes the user belongs to (member, custodian). */
    public static function memberTaxonomies(?int $userId): array
    {
        if (! $userId || ! Schema::hasTable('ahg_vocab_scheme')) {
            return [];
        }

        return DB::table('ahg_vocab_scheme as s')
            ->leftJoin('ahg_vocab_member as m', fn ($j) => $j->on('m.scheme_id', '=', 's.id')->where('m.user_id', $userId))
            ->where(fn ($q) => $q->where('s.custodian_user_id', $userId)->orWhereNotNull('m.id'))
            ->pluck('s.taxonomy_id')->map(fn ($v) => (int) $v)->all();
    }

    /** ICIP communities the user stewards. */
    public static function stewardedCommunities(?int $userId): array
    {
        if (! $userId || ! Schema::hasTable('icip_community_steward')) {
            return [];
        }

        return DB::table('icip_community_steward')->where('user_id', $userId)->pluck('community_id')->map(fn ($v) => (int) $v)->all();
    }

    /** The term a target belongs to: the term itself, or the label's / note's term. */
    private static function termOf(string $type, int $id): ?int
    {
        return match ($type) {
            'term' => $id,
            'label' => ($t = DB::table('ahg_vocab_label')->where('id', $id)->value('term_id')) ? (int) $t : null,
            'note' => ($t = DB::table('ahg_vocab_note')->where('id', $id)->value('term_id')) ? (int) $t : null,
            default => null,
        };
    }

    /** May this user see this term, label or note? */
    public static function allows(string $type, int $id, ?int $userId = null): bool
    {
        if (! self::installed()) {
            return true;
        }
        $conditions = self::active()->where('vc.target_type', $type)->where('vc.target_id', $id)->get(['vc.icip_community_id']);
        if ($conditions->isEmpty() || self::isStaff($userId)) {
            return true;
        }
        $termId = self::termOf($type, $id);
        $taxonomyId = $termId ? (int) DB::table('term')->where('id', $termId)->value('taxonomy_id') : 0;
        if ($taxonomyId && in_array($taxonomyId, self::memberTaxonomies($userId), true)) {
            return true;
        }
        $stewarded = self::stewardedCommunities($userId);
        foreach ($conditions as $c) {
            if (! $c->icip_community_id || ! in_array((int) $c->icip_community_id, $stewarded, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Hide terms this user may not see from a query. $idColumn is the outer
     * query's term id column. No-op for staff, or when nothing restricts.
     */
    public static function scopeTerms($query, string $idColumn, ?int $userId = null): mixed
    {
        if (! self::installed() || self::isStaff($userId) || ! self::active()->where('vc.target_type', 'term')->exists()) {
            return $query;
        }
        $taxonomies = self::memberTaxonomies($userId);
        $stewarded = self::stewardedCommunities($userId);
        $query->whereNotExists(function ($sub) use ($idColumn, $taxonomies, $stewarded) {
            $today = now()->toDateString();
            $sub->select(DB::raw(1))->from('ahg_vocab_condition as vcx')
                ->join('term as vct', 'vct.id', '=', 'vcx.target_id')
                ->where('vcx.target_type', 'term')
                ->whereColumn('vcx.target_id', $idColumn)
                ->whereIn('vcx.access_condition', TermProtocolService::RESTRICTED)
                ->where(fn ($q) => $q->whereNull('vcx.start_date')->orWhere('vcx.start_date', '<=', $today))
                ->where(fn ($q) => $q->whereNull('vcx.end_date')->orWhere('vcx.end_date', '>=', $today))
                ->when($taxonomies, fn ($q) => $q->whereNotIn('vct.taxonomy_id', $taxonomies))
                ->when($stewarded, fn ($q) => $q->where(fn ($w) => $w->whereNull('vcx.icip_community_id')->orWhereNotIn('vcx.icip_community_id', $stewarded)));
        });

        return $query;
    }

    /**
     * Keep only the rows of $rows (labels or notes, each with id and term_id)
     * that this user may see, the term's own condition included.
     */
    public static function filter(string $type, iterable $rows, ?int $userId = null): array
    {
        // ponytail: one check per row once anything restricts; fine for
        // community schemes of a few thousand labels. Upgrade path: load the
        // active conditions for all ids in one query.
        if (! self::installed() || self::isStaff($userId) || ! self::active()->exists()) {
            return is_array($rows) ? $rows : collect($rows)->all();
        }
        $out = [];
        foreach ($rows as $r) {
            if (self::allows($type, (int) $r->id, $userId) && self::allows('term', (int) $r->term_id, $userId)) {
                $out[] = $r;
            }
        }

        return $out;
    }
}
