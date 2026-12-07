<?php

/**
 * TenantPredicateTest - audit H-27 and H-08.
 *
 * H-27: tenant scoping on queries is an indexed SQL predicate
 * (TenantScope::excludeOutside, used by DisclosureGate::excludeRestricted)
 * instead of whereNotIn over every out-of-tenant id. The predicate must keep
 * exactly the rows the old list kept, and a scoped listing must not bind a
 * parameter per out-of-tenant record.
 *
 * H-08: per-request static memos are flushed before every queued job.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\TenantScope;
use AhgUserManage\Services\UserService;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantPredicateTest extends TestCase
{
    use DatabaseTransactions;

    /** Children under tenant a's fonds: enough that the old list passes 1,000 ids. */
    private const BULK = 1200;

    /** @var array<string, object> per tenant: repo, fonds, child, user */
    private array $t = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ahg_tenant', 'ahg_tenant_user', 'repository', 'information_object'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} table not present in this install.");
            }
        }
        $now = now();
        $lft = (int) DB::table('information_object')->max('rgt') + 100;
        foreach (['a', 'b'] as $n) {
            $repo = DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
            DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);

            $kids = $n === 'a' ? self::BULK : 1;
            $fonds = $this->io($lft, $lft + 2 * $kids + 1, $repo, 1);
            $first = null;
            for ($i = 0; $i < $kids; $i++) {
                $id = $this->io($lft + 1 + 2 * $i, $lft + 2 + 2 * $i, null, $fonds);
                $first ??= $id;
            }
            $lft += 2 * $kids + 10;

            $tenant = DB::table('ahg_tenant')->insertGetId(['code' => "h27-{$n}-{$repo}", 'name' => "H27 tenant {$n}",
                'repository_id' => $repo, 'is_active' => 1, 'is_default' => 0, 'status' => 'active']);
            $user = app(UserService::class)->create(['username' => "h27{$n}{$repo}", 'email' => "h27{$n}{$repo}@test.invalid",
                'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => "H27 {$n} editor", 'active' => 1, 'groups' => []]);
            DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::EDITOR_ID]);
            DB::table('ahg_tenant_user')->insert(['tenant_id' => $tenant, 'user_id' => $user]);
            Cache::forget("acl_groups_{$user}");

            $this->t[$n] = (object) ['repo' => $repo, 'fonds' => $fonds, 'child' => $first, 'user' => $user];
        }
        // A record with no nested-set bounds: neither list nor predicate may call it outside.
        $this->t['loose'] = $this->io(null, null, null, 1);

        foreach (['tenant_enabled', 'tenant_enforce_filter'] as $key) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => 'true']);
        }
        AhgSettingsService::clearCache();
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($this->t['b']->user));
        TenantScope::flush();
        app()->forgetInstance(DisclosureGate::class);
    }

    private function io(?int $lft, ?int $rgt, ?int $repo, int $parent): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent, 'repository_id' => $repo,
            'lft' => $lft, 'rgt' => $rgt, 'source_culture' => 'en']);

        return $id;
    }

    /** @return int[] */
    private function ids($query, string $col): array
    {
        return $query->orderBy($col)->pluck($col)->map('intval')->all();
    }

    public function test_the_predicate_keeps_exactly_what_the_old_list_kept(): void
    {
        $this->assertSame($this->t['b']->repo, TenantScope::getActiveRepoId());
        $outside = TenantScope::outsideIds();
        $this->assertGreaterThan(1000, count($outside), 'the fixture is big enough to matter');

        // Every information object, by its own id.
        $old = $this->ids(DB::table('information_object as io')->whereNotIn('io.id', $outside), 'io.id');
        $new = DB::table('information_object as io');
        TenantScope::excludeOutside($new, 'io.id');
        $this->assertSame($old, $this->ids($new, 'io.id'));
        $this->assertContains($this->t['b']->child, $old);
        $this->assertContains($this->t['loose'], $old);
        $this->assertContains(1, $old, 'the root was never on the list');
        $this->assertNotContains($this->t['a']->child, $old);

        // Every object (actors and terms are not information objects: kept by both).
        $oldObj = $this->ids(DB::table('object as o')->whereNotIn('o.id', $outside), 'o.id');
        $newObj = DB::table('object as o');
        TenantScope::excludeOutside($newObj, 'o.id');
        $this->assertSame($oldObj, $this->ids($newObj, 'o.id'));

        // Single-id and bounded checks agree with the list.
        $probe = [$this->t['a']->fonds, $this->t['a']->child, $this->t['b']->fonds, $this->t['b']->child, $this->t['loose'], 1, PHP_INT_MAX >> 20];
        $this->assertEqualsCanonicalizing(array_values(array_intersect($probe, $outside)), TenantScope::outsideAmong($probe));
        $this->assertTrue(TenantScope::isOutside($this->t['a']->child));
        $this->assertFalse(TenantScope::isOutside($this->t['b']->child));

        // The gate: the same rows through excludeRestricted, restrictedIds without the tenant.
        $gate = app(DisclosureGate::class);
        $this->assertNotContains($this->t['a']->child, $gate->restrictedIds());
        $this->assertContains($this->t['a']->child, $gate->allRestrictedIds());
        $oldGate = $this->ids(DB::table('information_object as io')->whereNotIn('io.id', $gate->allRestrictedIds()), 'io.id');
        $this->assertSame($oldGate, $this->ids($gate->excludeRestricted(DB::table('information_object as io'), 'io.id'), 'io.id'));
        $this->assertFalse($gate->allows($this->t['a']->child));
        $this->assertSame([], $gate->filterIds([$this->t['a']->child]));
    }

    public function test_unscoped_callers_get_no_predicate(): void
    {
        DB::table('ahg_settings')->where('setting_key', 'tenant_enforce_filter')->update(['setting_value' => 'false']);
        AhgSettingsService::clearCache();
        TenantScope::flush();
        $q = DB::table('information_object as io');
        TenantScope::excludeOutside($q, 'io.id');
        $this->assertSame([], $q->wheres);
        $this->assertSame([], TenantScope::outsideAmong([$this->t['a']->child]));
    }

    public function test_a_scoped_listing_binds_few_parameters(): void
    {
        $gate = app(DisclosureGate::class);
        $gate->restrictedIds(); // resolve the gate's own sets before listening
        $max = 0;
        DB::listen(function ($e) use (&$max) {
            $max = max($max, count($e->bindings));
        });
        $q = DB::table('information_object as io')->where('io.id', '<>', 1);
        $gate->excludeRestricted($q, 'io.id');
        $q->orderBy('io.id')->limit(50)->pluck('io.id');
        $q->count();

        $this->assertLessThan(1000, $max, 'no parameter per out-of-tenant record');
    }

    public function test_per_request_memos_are_flushed_before_each_queued_job(): void
    {
        $gate = app(DisclosureGate::class);
        $gate->restrictedIds();
        TenantScope::outsideIds();
        TenantScope::cacheTag();
        AclService::setUser((object) ['id' => $this->t['b']->user]);
        $this->assertNotSame([], $this->staticValue(TenantScope::class, 'ranges'));
        $this->assertNotSame([], $this->staticValue(TenantScope::class, 'outside'));

        event(new JobProcessing('sync', $this->createStub(Job::class)));

        $this->assertSame([], $this->staticValue(TenantScope::class, 'ranges'));
        $this->assertSame([], $this->staticValue(TenantScope::class, 'outside'));
        $this->assertNull($this->staticValue(AclService::class, 'user'));
        $this->assertNull($this->staticValue(AhgSettingsService::class, 'cache'));
        $this->assertNotSame($gate, app(DisclosureGate::class), 'the memoising gate singleton is rebuilt');
    }

    private function staticValue(string $class, string $prop): mixed
    {
        return (new \ReflectionProperty($class, $prop))->getValue();
    }
}
