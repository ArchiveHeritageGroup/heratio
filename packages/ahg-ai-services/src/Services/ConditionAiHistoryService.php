<?php

/**
 * ConditionAiHistoryService - history of AI condition assessments and the API
 * clients that asked for them (heratio#1808, heratio#1809).
 *
 * Reads Heratio's own ahg_ai_condition_assessment table; no gateway log and no
 * AI calls. Every row tied to a record follows that record: the viewer must be
 * able to read it (ACL, including repository rules) and it must lie inside the
 * active tenant. ConAss assessments stay with the people who see ConAss data.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAiServices\Services;

use AhgCore\Services\AclService;
use AhgCore\Support\I18nFallback;
use AhgCore\Support\TenantScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConditionAiHistoryService
{
    public const TABLE = 'ahg_ai_condition_assessment';

    /** Filter keys read from the request. */
    public const FILTERS = ['from', 'to', 'grade', 'status', 'source', 'client', 'user'];

    // ponytail: rows are filtered for permission in PHP after the SQL filters,
    // capped here. Fine for thousands of assessments; past that, push the
    // tenant range into SQL and page before the per-record ACL check.
    private const MAX_ROWS = 20000;

    public static function available(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    /**
     * Assessments the viewer may see, newest first, after the filters.
     *
     * @param  array<string, string>  $filters
     */
    public static function rows(array $filters, int $userId): Collection
    {
        if (! self::available()) {
            return collect();
        }
        $q = DB::table(self::TABLE.' as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io', 'a.information_object_id', app()->getLocale()))
            ->leftJoin('slug as s', 's.object_id', '=', 'a.information_object_id')
            ->leftJoin('user as u', 'u.id', '=', 'a.created_by')
            ->leftJoin('user as r', 'r.id', '=', 'a.confirmed_by')
            ->select('a.*', I18nFallback::col('io', 'title', 'object_title'), 's.slug as object_slug', 'u.username as run_by', 'r.username as confirmed_by_name');
        if (Schema::hasTable('ahg_ai_condition_client')) {
            $q->leftJoin('ahg_ai_condition_client as c', 'c.id', '=', 'a.api_client_id')->addSelect('c.name as client_name');
        }
        self::applyFilters($q, $filters);

        return self::visible($q->orderByDesc('a.created_at')->orderByDesc('a.id')->limit(self::MAX_ROWS)->get(), $userId);
    }

    /**
     * Per API client: calls, first and last call, and the share confirmed.
     * Calls made in the app (no client) are one row with client_id null.
     * Counts only assessments the viewer may see.
     */
    public static function clients(int $userId): Collection
    {
        $rows = self::rows([], $userId);
        $names = Schema::hasTable('ahg_ai_condition_client')
            ? DB::table('ahg_ai_condition_client')->get(['id', 'name', 'organization', 'is_active'])->keyBy('id')
            : collect();

        return $rows->groupBy(fn ($r) => (string) ($r->api_client_id ?? ''))->map(function (Collection $g, string $key) use ($names) {
            $client = $key === '' ? null : $names->get((int) $key);
            $confirmed = $g->filter(fn ($r) => self::status($r) === 'confirmed')->count();

            return (object) [
                'client_id' => $key === '' ? null : (int) $key,
                'name' => $client->name ?? null,
                'organization' => $client->organization ?? null,
                'is_active' => $client ? (bool) $client->is_active : null,
                'known' => $key === '' || $client !== null,
                'calls' => $g->count(),
                'confirmed' => $confirmed,
                'confirmed_share' => $g->count() ? round(100 * $confirmed / $g->count(), 1) : 0.0,
                'first_call' => $g->min('created_at'),
                'last_call' => $g->max('created_at'),
            ];
        })->sortByDesc('calls')->values();
    }

    /** The review status of a row; older rows only had is_confirmed. */
    public static function status(object $row): string
    {
        return (string) ($row->review_status ?? (! empty($row->is_confirmed) ? 'confirmed' : 'pending'));
    }

    /** Choices for the filters, from the data and the Dropdown Manager (no fixed lists). */
    public static function choices(): array
    {
        if (! self::available()) {
            return ['grades' => [], 'statuses' => [], 'sources' => [], 'clients' => [], 'users' => []];
        }
        $distinct = fn (string $col) => DB::table(self::TABLE)->whereNotNull($col)->where($col, '<>', '')->distinct()->orderBy($col)->pluck($col)->all();
        $statuses = Schema::hasColumn(self::TABLE, 'review_status') ? $distinct('review_status') : [];

        return [
            'grades' => DB::table('ahg_dropdown')->where('taxonomy', 'condition_grade')->where('is_active', 1)->orderBy('sort_order')->pluck('label', 'code')->all(),
            'statuses' => $statuses,
            'sources' => $distinct('source'),
            'clients' => Schema::hasTable('ahg_ai_condition_client') ? DB::table('ahg_ai_condition_client')->orderBy('name')->pluck('name', 'id')->all() : [],
            'users' => DB::table(self::TABLE.' as a')->join('user as u', 'u.id', '=', 'a.created_by')->distinct()->orderBy('u.username')->pluck('u.username', 'u.id')->all(),
        ];
    }

    /** @param  array<string, string>  $f */
    private static function applyFilters($q, array $f): void
    {
        if (($f['from'] ?? '') !== '') {
            $q->where('a.created_at', '>=', $f['from'].' 00:00:00');
        }
        if (($f['to'] ?? '') !== '') {
            $q->where('a.created_at', '<=', $f['to'].' 23:59:59');
        }
        if (($f['grade'] ?? '') !== '') {
            $q->where('a.condition_grade', $f['grade']);
        }
        if (($f['status'] ?? '') !== '') {
            Schema::hasColumn(self::TABLE, 'review_status')
                ? $q->where('a.review_status', $f['status'])
                : $q->where('a.is_confirmed', $f['status'] === 'confirmed' ? 1 : 0);
        }
        if (($f['source'] ?? '') !== '') {
            $q->where('a.source', $f['source']);
        }
        if (($f['client'] ?? '') === 'none') {
            $q->whereNull('a.api_client_id');
        } elseif (($f['client'] ?? '') !== '') {
            $q->where('a.api_client_id', (int) $f['client']);
        }
        if (($f['user'] ?? '') !== '') {
            $q->where('a.created_by', (int) $f['user']);
        }
    }

    /** Drop rows the viewer may not see: record ACL, tenant and ConAss. */
    private static function visible(Collection $rows, int $userId): Collection
    {
        $outside = array_flip(TenantScope::outsideAmong($rows->pluck('information_object_id')->filter()->all()));
        $seesConass = AclService::canAdmin($userId); // the rule ConditionService::seesConass() applies
        $allowed = [];

        return $rows->filter(function ($r) use ($outside, $seesConass, $userId, &$allowed) {
            if (strtolower((string) $r->source) === 'conass' && ! $seesConass) {
                return false;
            }
            $io = (int) $r->information_object_id;
            if ($io === 0) {
                return true; // a standalone assessment names no record
            }
            if (isset($outside[$io])) {
                return false;
            }

            return $allowed[$io] ??= AclService::hasPermission($userId, 'read', $io);
        })->values();
    }
}
