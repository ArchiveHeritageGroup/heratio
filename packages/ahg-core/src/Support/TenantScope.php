<?php

/**
 * TenantScope - apply the active tenant's repository filter to a query.
 *
 * The tenant is app('tenant.current') when ResolveTenantMiddleware
 * (ahg-multi-tenant) bound one for a web request; otherwise (the API, which
 * does not run the web middleware) it is resolved here from the request host,
 * then the caller's own tenant assignment, then the default tenant. The
 * caller is the signed-in user or the owner of the API key. Reading the
 * tables directly keeps ahg-core a leaf package.
 *
 * A record belongs to the repository of its nearest ancestor-or-self that has
 * one, as in AtoM: most descendants carry no repository_id of their own.
 *
 * No-op when:
 *   - multi-tenancy or ahg_settings.tenant_enforce_filter is off;
 *   - there is no request (artisan, queue workers);
 *   - the caller is a Heratio administrator (cross-tenant support visibility);
 *   - (no longer: a tenant with no repository_id binding now fails closed,
 *     audit H-08).
 *
 * GHSA-fqxh-fv8c-mq23: the admin check read a user.is_admin column that does
 * not exist, so every signed-in user was unscoped; children were matched on
 * their own (empty) repository_id; the API never resolved a tenant at all.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Support;

use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantScope
{
    /** @var array<int, array<int, array{int,int}>> lft ranges per repository, for this request. */
    private static array $ranges = [];

    /** @var array<int, int[]> Out-of-tenant record ids per repository, for this request. */
    private static array $outside = [];

    /**
     * Limit a query to the active tenant's records. `$repoIdColumn` is
     * "<alias>.repository_id" on an information_object alias, matched through
     * the record's inherited repository; a bare column is compared as is.
     */
    public static function apply($query, string $repoIdColumn = 'repository_id'): void
    {
        $repoId = self::getActiveRepoId();
        if ($repoId === null) {
            return;
        }
        if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\.repository_id$/', $repoIdColumn, $m)) {
            self::whereInTenant($query, $m[1].'.lft', $repoId);

            return;
        }
        $query->where($repoIdColumn, $repoId);
    }

    /**
     * Audit H-27: drop another tenant's records from a query by an indexed SQL
     * predicate instead of whereNotIn(outsideIds()). `$idColumn` holds an
     * information_object id (any alias, or a foreign key such as
     * "do.object_id"). The rule is exactly the old list's: a row goes when
     * its record exists, is not the root (id 1) and lies outside the tenant's
     * lft ranges; a NULL id goes too (NULL NOT IN (...) was never true).
     * The subquery is a primary-key lookup with a handful of range bindings,
     * however large the catalogue.
     */
    public static function excludeOutside($query, string $idColumn): void
    {
        $repoId = self::getActiveRepoId();
        if ($repoId === null) {
            return;
        }
        $query->whereNotNull($idColumn)->whereNotExists(function ($s) use ($idColumn, $repoId) {
            $s->select(DB::raw(1))->from('information_object as ts_out')
                ->whereColumn('ts_out.id', $idColumn)
                ->where('ts_out.id', '<>', 1)
                ->whereNot(fn ($w) => self::whereInTenant($w, 'ts_out.lft', $repoId));
        });
    }

    /**
     * Audit H-27: which of `$ids` lie outside the active tenant (same rule as
     * outsideIds(), but bounded by the ids asked about). Empty when unscoped.
     *
     * @param  array<int|string>  $ids
     * @return int[]
     */
    public static function outsideAmong(array $ids): array
    {
        $repoId = self::getActiveRepoId();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if ($repoId === null || $ids === []) {
            return [];
        }
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $q = DB::table('information_object')->whereIn('id', $chunk)->where('id', '<>', 1);
            $q->whereNot(fn ($w) => self::whereInTenant($w, 'lft', $repoId));
            array_push($out, ...$q->pluck('id')->map('intval')->all());
        }

        return $out;
    }

    /** Is record $id outside the active tenant? False when unscoped. */
    public static function isOutside(int $id): bool
    {
        return self::outsideAmong([$id]) !== [];
    }

    /**
     * A short tag for cache keys whose content depends on the tenant scope:
     * "-" when unscoped, else the repository and a hash of its live ranges.
     */
    public static function cacheTag(): string
    {
        $repoId = self::getActiveRepoId();
        if ($repoId === null) {
            return '-';
        }

        return $repoId.':'.($repoId > 0 ? md5(json_encode(self::ranges($repoId))) : 'none');
    }

    /**
     * Audit H-27: the active tenant as a handful of subtree roots, for the
     * Elasticsearch filter (AhgSearch\Services\TenantQueryBuilder), which
     * matches them against each document's own id and its indexed
     * `ancestors`. Null when unscoped.
     *
     * A record belongs to the repository of its nearest ancestor-or-self
     * that has one, so the tenant is: inside a `roots` subtree and not inside
     * one of that root's `holes` (another repository's record nested in it).
     * A record of this tenant nested inside a hole is a root of its own, so
     * the rule is exact at any nesting depth. `orphans` are other
     * repositories' anchors with no nested-set bounds: their place cannot be
     * read from lft, so they are excluded everywhere (fail closed).
     *
     * Read live from the anchors (records that carry a repository_id; usually
     * only top-level descriptions), so a fonds given to another repository
     * moves its whole subtree at once without a reindex.
     *
     * @return array{roots: int[], holes: array<int, int[]>, orphans: int[]}|null
     */
    public static function searchAnchors(): ?array
    {
        $repoId = self::getActiveRepoId();
        if ($repoId === null) {
            return null;
        }
        $out = ['roots' => [], 'holes' => [], 'orphans' => []];
        if ($repoId <= 0) {
            return $out; // fail closed: no roots, nothing matches
        }
        $anchors = DB::table('information_object')
            ->whereNotNull('repository_id')->where('id', '<>', 1)
            ->orderBy('lft')->get(['id', 'lft', 'rgt', 'repository_id']);

        $stack = []; // [rgt, repository_id, group root id]
        foreach ($anchors as $a) {
            $id = (int) $a->id;
            $mine = (int) $a->repository_id === $repoId;
            if ($a->lft === null || $a->rgt === null) {
                if ($mine) {
                    $out['roots'][] = $id;
                } else {
                    $out['orphans'][] = $id;
                }

                continue;
            }
            while ($stack && end($stack)[0] < (int) $a->lft) {
                array_pop($stack);
            }
            $parent = $stack ? end($stack) : null;
            $parentMine = $parent !== null && $parent[1] === $repoId;
            $group = null;
            if ($mine && ! $parentMine) {
                $out['roots'][] = $group = $id;
            } elseif ($mine) {
                $group = $parent[2]; // redundant: already inside one of ours
            } elseif ($parentMine) {
                $out['holes'][$parent[2]][] = $id;
            }
            $stack[] = [(int) $a->rgt, (int) $a->repository_id, $group];
        }

        return $out;
    }

    /**
     * Record ids outside the active tenant (empty when no scoping applies).
     *
     * Audit H-27: a full id list, so only for the Elasticsearch fallback on
     * an index built before `ancestors` was indexed (see searchAnchors() for
     * the normal path). SQL queries use excludeOutside(), single ids
     * isOutside()/outsideAmong().
     *
     * @return int[]
     */
    public static function outsideIds(): array
    {
        $repoId = self::getActiveRepoId();
        if ($repoId === null) {
            return [];
        }
        if (! isset(self::$outside[$repoId])) {
            // ponytail: a full id list, cached a minute; fine to a few hundred
            // thousand records. Past that, gate callers should take the lft
            // range condition (apply) instead of whereNotIn on this list.
            // Audit H-08: the key carries the tenant's live lft ranges and the
            // newest record id, so a new record, a move between repositories
            // (anchor bounds shift) or a tenant re-bound to another repository
            // takes a fresh list at once instead of a stale one for a minute.
            $fingerprint = md5(json_encode(self::ranges($repoId)).'|'.(int) DB::table('information_object')->max('id'));
            self::$outside[$repoId] = Cache::remember('tenant_scope_outside_'.$repoId.'_'.$fingerprint, 60, function () use ($repoId) {
                $q = DB::table('information_object')->where('id', '<>', 1);
                $q->whereNot(fn ($w) => self::whereInTenant($w, 'lft', $repoId));

                return $q->pluck('id')->map('intval')->all();
            });
        }

        return self::$outside[$repoId];
    }

    /**
     * The active tenant's repository_id, or null when scoping should NOT be
     * applied (see the class comment for when).
     */
    public static function getActiveRepoId(): ?int
    {
        try {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return null;
            }
            if (! self::setting('tenant_enabled') || ! self::setting('tenant_enforce_filter')) {
                return null;
            }

            $userId = self::callerId();
            if ($userId > 0 && AclService::isAdministrator((object) ['id' => $userId])) {
                return null;
            }

            $tenant = self::resolveTenant($userId);
            if (! $tenant) {
                return -1; // fail closed: enforcement on, no tenant - no records
            }
            $repoId = (int) ($tenant->repository_id ?? 0);

            // Audit H-08: a tenant bound to no repository is a configuration
            // fault, not an open scope - fail closed while enforcement is on.
            return $repoId > 0 ? $repoId : -1;
        } catch (\Throwable $e) {
            report($e);

            return -1; // fail closed
        }
    }

    /** Restrict `$lftColumn` to the lft ranges whose inherited repository is `$repoId`. */
    private static function whereInTenant($query, string $lftColumn, int $repoId): void
    {
        $ranges = self::ranges($repoId);
        if (empty($ranges)) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where(function ($w) use ($ranges, $lftColumn) {
            foreach ($ranges as [$from, $to]) {
                $w->orWhereBetween($lftColumn, [$from, $to]);
            }
        });
    }

    /**
     * The lft ranges where the nearest ancestor-or-self with a repository is
     * `$repoId`, merged. Built from the records that carry a repository_id
     * (usually only top-level descriptions), so there are few ranges.
     *
     * @return array<int, array{int,int}>
     */
    private static function ranges(int $repoId): array
    {
        if (isset(self::$ranges[$repoId])) {
            return self::$ranges[$repoId];
        }
        $anchors = DB::table('information_object')
            ->whereNotNull('repository_id')->where('id', '<>', 1)
            ->orderBy('lft')->get(['lft', 'rgt', 'repository_id']);

        $out = [];
        $emit = function (int $from, int $to, ?int $repo) use (&$out, $repoId) {
            if ($repo !== $repoId || $to < $from) {
                return;
            }
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last][1] + 1 >= $from) {
                $out[$last][1] = max($out[$last][1], $to);
            } else {
                $out[] = [$from, $to];
            }
        };
        $stack = [];
        $pos = 0;
        foreach ($anchors as $a) {
            while ($stack && end($stack)->rgt < $a->lft) {
                $top = array_pop($stack);
                $emit($pos, (int) $top->rgt, (int) $top->repository_id);
                $pos = (int) $top->rgt + 1;
            }
            $emit($pos, (int) $a->lft - 1, $stack ? (int) end($stack)->repository_id : null);
            $pos = (int) $a->lft;
            $stack[] = $a;
        }
        while ($stack) {
            $top = array_pop($stack);
            $emit($pos, (int) $top->rgt, (int) $top->repository_id);
            $pos = (int) $top->rgt + 1;
        }

        return self::$ranges[$repoId] = $out;
    }

    /** The signed-in user, or the owner of the API key on this request. */
    private static function callerId(): int
    {
        $id = (int) (auth()->id() ?? 0);
        if ($id === 0 && app()->bound('request')) {
            $id = (int) (request()->attributes->get('api_user_id') ?? 0);
        }

        return $id;
    }

    /**
     * The tenant to scope to. A signed-in caller or key owner who is not a
     * member of the host's (or session's) tenant gets their own tenant instead,
     * so another tenant's address does not open its records to them.
     */
    private static function resolveTenant(int $userId): ?object
    {
        $tenant = app()->bound('tenant.current') ? app('tenant.current') : null;
        if (! $tenant && app()->bound('request')) {
            $host = strtolower(request()->getHost());
            $tenant = DB::table('ahg_tenant')->where('is_active', 1)
                ->where(fn ($q) => $q->where('domain', $host)->orWhere('subdomain', explode('.', $host)[0]))
                ->first();
        }
        if ($userId === 0) {
            return $tenant ?: self::defaultTenant();
        }

        return self::tenantForUser($userId, $tenant);
    }

    /**
     * Audit H-08: the tenant a signed-in user may be placed in when $candidate
     * (the host's or the session's) is offered: $candidate when they are a
     * member (or an administrator), else their own primary tenant, else the
     * default tenant - which is for reading only (callerMayAct() refuses staff
     * actions to a user with no membership). ResolveTenantMiddleware binds this
     * result, so no consumer of 'tenant.current' trusts a bare host match.
     */
    public static function tenantForUser(int $userId, ?object $candidate): ?object
    {
        if ($candidate && AclService::isAdministrator((object) ['id' => $userId])) {
            return $candidate;
        }
        $mine = self::memberships($userId);
        if ($candidate && $mine->contains('id', $candidate->id)) {
            return $candidate;
        }

        return $mine->first() ?: self::defaultTenant();
    }

    /** The active tenants this user belongs to, primary first. */
    private static function memberships(int $userId)
    {
        return DB::table('ahg_tenant_user as tu')
            ->join('ahg_tenant as t', 't.id', '=', 'tu.tenant_id')
            ->where('tu.user_id', $userId)->where('t.is_active', 1)
            ->when(Schema::hasColumn('ahg_tenant_user', 'is_primary'), fn ($q) => $q->orderByDesc('tu.is_primary'))
            ->orderBy('t.id')
            ->select('t.*')->get();
    }

    /**
     * Audit H-08: may the caller (signed-in user or key owner) change records
     * at all? While tenancy is enforced only an administrator or a member of
     * an active tenant may; the default-tenant fallback never grants staff
     * actions. Always true when enforcement is off.
     */
    public static function callerMayAct(): bool
    {
        try {
            if ((app()->runningInConsole() && ! app()->runningUnitTests())
                || ! self::setting('tenant_enabled') || ! self::setting('tenant_enforce_filter')) {
                return true;
            }
            $userId = self::callerId();
            if ($userId <= 0) {
                return false;
            }

            return AclService::isAdministrator((object) ['id' => $userId]) || self::memberships($userId)->isNotEmpty();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Audit H-09: the repository a given user is scoped to, independent of any
     * request host (webhook delivery runs on the queue). Null = not scoped
     * (enforcement off, or an administrator); -1 = no reachable records.
     */
    public static function repoIdForUser(int $userId): ?int
    {
        try {
            if (! self::setting('tenant_enabled') || ! self::setting('tenant_enforce_filter')) {
                return null;
            }
            if ($userId > 0 && AclService::isAdministrator((object) ['id' => $userId])) {
                return null;
            }
            $tenant = $userId > 0 ? self::memberships($userId)->first() : null;
            $repoId = (int) ($tenant->repository_id ?? 0);

            return $repoId > 0 ? $repoId : -1;
        } catch (\Throwable $e) {
            report($e);

            return -1;
        }
    }

    /** Is record $ioId inside repository $repoId's tenant (null = unscoped)? Read live. */
    public static function inRepo(int $ioId, ?int $repoId): bool
    {
        if ($repoId === null) {
            return true;
        }
        if ($repoId <= 0) {
            return false;
        }
        $lft = DB::table('information_object')->where('id', $ioId)->value('lft');
        if ($lft === null) {
            return false;
        }
        unset(self::$ranges[$repoId]);
        foreach (self::ranges($repoId) as [$from, $to]) {
            if ($lft >= $from && $lft <= $to) {
                return true;
            }
        }

        return false;
    }

    private static function defaultTenant(): ?object
    {
        return DB::table('ahg_tenant')->where('is_active', 1)
            ->orderByDesc('is_default')->orderBy('id')->first();
    }

    private static function setting(string $key): bool
    {
        $v = AhgSettingsService::get($key, 'false');

        return $v === 'true' || $v === '1' || $v === 1 || $v === true;
    }

    /** Forget the per-request caches (tests, long-running workers). */
    public static function flush(): void
    {
        self::$ranges = [];
        self::$outside = [];
    }
}
