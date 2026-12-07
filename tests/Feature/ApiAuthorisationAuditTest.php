<?php

/**
 * ApiAuthorisationAuditTest - API write paths authorise every operation:
 * batch and nested operations need their own scope and tenant, publication
 * needs publish:write, declared records are read-only, keys follow their
 * owner's current rights, the sync feed and webhooks disclose only what the
 * recipient may read, and tenant scoping fails closed.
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

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\AclGroup;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\TenantScope;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiAuthorisationAuditTest extends TestCase
{
    use DatabaseTransactions;

    private int $lft = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lft = (int) DB::table('information_object')->max('rgt') + 1000;
        Bus::fake();
        AhgSettingsService::clearCache();
        TenantScope::flush();
    }

    protected function tearDown(): void
    {
        // Settings and tenant memos are static: do not leak enforcement into the next test.
        AhgSettingsService::clearCache();
        TenantScope::flush();
        parent::tearDown();
    }

    // -- fixtures -----------------------------------------------------------

    private function user(array $groups): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'audit-'.$id, 'email' => uniqid('audit-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");

        return $id;
    }

    private function key(int $userId, array $scopes): string
    {
        $raw = 'audit-key-'.$userId.'-'.bin2hex(random_bytes(6));
        DB::table('ahg_api_key')->insert(['user_id' => $userId, 'name' => 't', 'api_key' => hash('sha256', $raw), 'api_key_prefix' => substr($raw, 0, 8), 'scopes' => json_encode($scopes), 'is_active' => 1]);

        return $raw;
    }

    /** A top-level description (or a child of $parent) with its own lft/rgt slot. */
    private function record(string $title, bool $published = false, ?int $repoId = null, ?int $parent = null): object
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
        if ($parent) {
            $p = DB::table('information_object')->where('id', $parent)->first();
            DB::table('information_object')->where('id', $parent)->update(['rgt' => $p->rgt + 2]);
            [$l, $r] = [$p->rgt, $p->rgt + 1];
        } else {
            [$l, $r] = [$this->lft, $this->lft + 9];
            $this->lft += 20;
        }
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent ?? 1, 'repository_id' => $repoId, 'lft' => $l, 'rgt' => $r, 'level_of_description_id' => null, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = 'audit-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => TermId::STATUS_TYPE_PUBLICATION,
            'status_id' => $published ? TermId::PUBLICATION_STATUS_PUBLISHED : TermId::PUBLICATION_STATUS_DRAFT]);

        return (object) ['id' => $id, 'slug' => $slug, 'title' => $title];
    }

    private function title(int $id): ?string
    {
        return DB::table('information_object_i18n')->where('id', $id)->where('culture', 'en')->value('title');
    }

    private function published(int $id): bool
    {
        return DisclosureGate::isPublished($id);
    }

    /** Two tenants, each with a repository, a fonds and an editor (with batch). */
    private function tenants(): array
    {
        foreach (['ahg_tenant', 'ahg_tenant_user', 'repository'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("{$t} not present");
            }
        }
        $out = [];
        foreach (['a', 'b'] as $n) {
            $repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
            DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
            DB::table('slug')->insert(['object_id' => $repo, 'slug' => 'audit-repo-'.$repo]);
            $fonds = $this->record("Tenant {$n} fonds", true, $repo);
            $tenant = (int) DB::table('ahg_tenant')->insertGetId(['code' => "audit-{$n}-{$repo}", 'name' => "Audit {$n}", 'repository_id' => $repo, 'is_active' => 1, 'is_default' => 0, 'status' => 'active']);
            $user = $this->user([AclGroup::EDITOR_ID]);
            DB::table('ahg_tenant_user')->insert(['tenant_id' => $tenant, 'user_id' => $user]);
            $out[$n] = (object) ['repo' => $repo, 'fonds' => $fonds, 'tenant' => $tenant, 'user' => $user];
        }
        $this->enforceTenants();

        return $out;
    }

    private function enforceTenants(): void
    {
        foreach (['tenant_enabled', 'tenant_enforce_filter'] as $k) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => 'true']);
        }
        AhgSettingsService::clearCache();
        TenantScope::flush();
        app()->forgetInstance(DisclosureGate::class);
    }

    // -- H-02 batch ---------------------------------------------------------

    public function test_batch_needs_the_batch_scope(): void
    {
        $rec = $this->record('Batch scope');
        $key = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'delete']);

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'update', 'entity' => 'description', 'slug' => $rec->slug, 'data' => ['title' => 'Changed']],
        ]])->assertForbidden();
        $this->assertSame('Batch scope', $this->title($rec->id));
    }

    public function test_batch_delete_needs_the_delete_scope_and_writes_nothing_when_refused(): void
    {
        $keep = $this->record('Keep me');
        $edit = $this->record('Edit me');
        $key = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'batch']);

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'update', 'entity' => 'description', 'slug' => $edit->slug, 'data' => ['title' => 'Edited in batch']],
            ['operation' => 'delete', 'entity' => 'description', 'slug' => $keep->slug],
        ]])->assertForbidden();

        $this->assertTrue(DB::table('information_object')->where('id', $keep->id)->exists(), 'write scope alone must not delete');
        $this->assertSame('Edit me', $this->title($edit->id), 'a refused batch writes nothing');
    }

    public function test_batch_with_the_right_scopes_succeeds(): void
    {
        $rec = $this->record('Leaf to delete');
        $key = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'delete', 'batch']);

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'delete', 'entity' => 'description', 'slug' => $rec->slug],
        ]])->assertOk();
        $this->assertFalse(DB::table('information_object')->where('id', $rec->id)->exists());
    }

    // -- H-03 tenant on nested operations and destinations ------------------

    public function test_nested_batch_and_sync_operations_cannot_reach_another_tenant(): void
    {
        $t = $this->tenants();
        $own = $this->record('Own record', false, null, $t['b']->fonds->id);
        $other = $this->record('Other tenant record', false, null, $t['a']->fonds->id);
        $key = $this->key($t['b']->user, ['read', 'write', 'delete', 'batch']);
        TenantScope::flush();

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'update', 'entity' => 'description', 'slug' => $own->slug, 'data' => ['title' => 'Own changed']],
            ['operation' => 'update', 'entity' => 'description', 'slug' => $other->slug, 'data' => ['title' => 'Crossed']],
        ]])->assertNotFound();
        $this->assertSame('Other tenant record', $this->title($other->id));
        $this->assertSame('Own record', $this->title($own->id), 'no partial write');

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/sync/batch', ['operations' => [
            ['entity_type' => 'informationobject', 'action' => 'create', 'data' => ['title' => 'Planted', 'parent_slug' => $t['a']->fonds->slug]],
        ]])->assertNotFound();
        $this->assertFalse(DB::table('information_object')->where('parent_id', $t['a']->fonds->id)->where('id', '<>', $other->id)->exists());

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/sync/batch', ['operations' => [
            ['entity_type' => 'informationobject', 'action' => 'update', 'slug' => $other->slug, 'data' => ['title' => 'Synced across']],
        ]])->assertNotFound();
        $this->assertSame('Other tenant record', $this->title($other->id));

        // The same-tenant batch still works.
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'update', 'entity' => 'description', 'slug' => $own->slug, 'data' => ['title' => 'Own changed']],
        ]])->assertOk();
        $this->assertSame('Own changed', $this->title($own->id));
    }

    public function test_repository_id_cannot_move_a_record_into_another_tenant(): void
    {
        $t = $this->tenants();
        $own = $this->record('Movable', false, null, $t['b']->fonds->id);
        $key = $this->key($t['b']->user, ['read', 'write']);
        TenantScope::flush();

        $this->withHeader('X-API-Key', $key)->putJson('/api/v2/descriptions/'.$own->slug, ['repository_id' => $t['a']->repo])->assertStatus(422);
        $this->withHeader('X-API-Key', $key)->putJson('/api/v1/informationobjects/'.$own->slug, ['repository_id' => $t['a']->repo])->assertStatus(422);
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/descriptions', ['title' => 'Into a', 'repository_id' => $t['a']->repo])->assertStatus(422);
        $this->assertNull(DB::table('information_object')->where('id', $own->id)->value('repository_id'));
        $this->assertFalse(DB::table('information_object_i18n')->where('title', 'Into a')->exists());
    }

    // -- H-04 publication ---------------------------------------------------

    public function test_generic_create_and_update_cannot_publish_without_publish_scope(): void
    {
        $rec = $this->record('Draft stays draft');
        $key = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write']);

        $this->withHeader('X-API-Key', $key)->putJson('/api/v2/descriptions/'.$rec->slug, ['publication_status' => 'published'])
            ->assertStatus(422)->assertJsonFragment(['success' => false]);
        $this->withHeader('X-API-Key', $key)->putJson('/api/v1/informationobjects/'.$rec->slug, ['publication_status' => 'published'])->assertStatus(422);
        $this->assertFalse($this->published($rec->id));

        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/descriptions', ['title' => 'Born published', 'publication_status' => 'published'])->assertStatus(422);
        $this->assertFalse(DB::table('information_object_i18n')->where('title', 'Born published')->exists());

        // A draft create is fine, and the publish scope lets the change through.
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/descriptions', ['title' => 'Plain draft '.$rec->id])->assertCreated();
        $pub = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'publish:write']);
        $this->withHeader('X-API-Key', $pub)->putJson('/api/v2/descriptions/'.$rec->slug, ['publication_status' => 'published'])->assertOk();
        $this->assertTrue($this->published($rec->id));
    }

    public function test_publish_route_needs_publish_scope_and_force_needs_an_administrator_and_reason(): void
    {
        $rec = $this->record('Not ready');
        $writer = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write']);
        $this->withHeader('X-API-Key', $writer)->postJson('/api/v2/publish/execute/'.$rec->slug)->assertForbidden();

        $editor = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'publish:write']);
        $this->withHeader('X-API-Key', $editor)->postJson('/api/v2/publish/execute/'.$rec->slug, ['force' => true, 'reason' => 'deadline'])->assertForbidden();
        $this->assertFalse($this->published($rec->id));

        $admin = $this->key($this->user([AclGroup::ADMINISTRATOR_ID]), ['read', 'write', 'publish:write']);
        $this->withHeader('X-API-Key', $admin)->postJson('/api/v2/publish/execute/'.$rec->slug, ['force' => true])->assertStatus(422);
        $this->assertFalse($this->published($rec->id));
        $this->withHeader('X-API-Key', $admin)->postJson('/api/v2/publish/execute/'.$rec->slug, ['force' => true, 'reason' => 'Approved by the board on paper'])->assertOk();
        $this->assertTrue($this->published($rec->id));
    }

    public function test_a_workflow_error_blocks_publication(): void
    {
        if (! class_exists(\AhgWorkflow\Services\WorkflowService::class)) {
            $this->markTestSkipped('workflow package not installed');
        }
        $rec = $this->record('Workflow record');
        DB::table('information_object')->where('id', $rec->id)->update(['level_of_description_id' => DB::table('term')->value('id')]);
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'workflow_required_for_publish'], ['setting_value' => '1']);
        $this->mock(\AhgWorkflow\Services\WorkflowService::class, function ($m) {
            $m->shouldReceive('isWorkflowApprovedForPublish')->andThrow(new \RuntimeException('workflow store down'));
        });

        $key = $this->key($this->user([AclGroup::EDITOR_ID]), ['read', 'write', 'publish:write']);
        $status = $this->withHeader('X-API-Key', $key)->postJson('/api/v2/publish/execute/'.$rec->slug)->status();
        $this->assertGreaterThanOrEqual(400, $status);
        $this->assertFalse($this->published($rec->id));
    }

    // -- H-05 declared records ----------------------------------------------

    public function test_a_declared_record_is_read_only_on_every_api_write_path(): void
    {
        if (! Schema::hasTable('record_declaration')) {
            $this->markTestSkipped('record_declaration not present');
        }
        $rec = $this->record('Declared');
        DB::table('record_declaration')->insert(['information_object_id' => $rec->id, 'status' => 'declared', 'declared_at' => now()]);
        $key = $this->key($this->user([AclGroup::ADMINISTRATOR_ID]), ['read', 'write', 'delete', 'batch', 'publish:write']);

        $this->withHeader('X-API-Key', $key)->putJson('/api/v2/descriptions/'.$rec->slug, ['title' => 'x'])->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->putJson('/api/v1/informationobjects/'.$rec->slug, ['title' => 'x'])->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->deleteJson('/api/v2/descriptions/'.$rec->slug)->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->deleteJson('/api/v1/informationobjects/'.$rec->slug)->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/descriptions/'.$rec->slug.'/upload', [])->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'update', 'entity' => 'description', 'slug' => $rec->slug, 'data' => ['title' => 'x']],
        ]])->assertStatus(423);
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/sync/batch', ['operations' => [
            ['entity_type' => 'informationobject', 'action' => 'update', 'slug' => $rec->slug, 'data' => ['title' => 'x']],
        ]])->assertStatus(423);

        $this->assertSame('Declared', $this->title($rec->id));
        $this->assertTrue(DB::table('information_object')->where('id', $rec->id)->exists());
    }

    // -- H-06 key ceiling ---------------------------------------------------

    public function test_a_key_loses_powers_its_owner_no_longer_holds(): void
    {
        $owner = $this->user([AclGroup::EDITOR_ID]);
        $key = $this->key($owner, ['read', 'write', 'delete', 'batch']);
        $rec = $this->record('Downgrade target');

        // Downgraded to contributor: create and update stay, delete and batch go.
        DB::table('acl_user_group')->where('user_id', $owner)->delete();
        DB::table('acl_user_group')->insert(['user_id' => $owner, 'group_id' => AclGroup::CONTRIBUTOR_ID]);
        Cache::forget("acl_groups_{$owner}");

        $this->withHeader('X-API-Key', $key)->deleteJson('/api/v2/descriptions/'.$rec->slug)->assertForbidden();
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'delete', 'entity' => 'description', 'slug' => $rec->slug],
        ]])->assertForbidden();
        $this->assertTrue(DB::table('information_object')->where('id', $rec->id)->exists());
        $this->withHeader('X-API-Key', $key)->putJson('/api/v2/descriptions/'.$rec->slug, ['title' => 'Still editable'])->assertOk();

        // Disabled owner: the key stops working.
        DB::table('user')->where('id', $owner)->update(['active' => 0]);
        $this->withHeader('X-API-Key', $key)->getJson('/api/v2/descriptions')->assertUnauthorized();
    }

    // -- H-07 sync change feed ----------------------------------------------

    public function test_the_sync_feed_shows_non_staff_only_published_records(): void
    {
        $draft = $this->record('Feed draft');
        $pub = $this->record('Feed published', true);
        DB::table('object')->whereIn('id', [$draft->id, $pub->id])->update(['updated_at' => now()->addYears(5)]);
        $since = now()->addYears(5)->subMinute()->toDateTimeString();

        $contributor = $this->key($this->user([AclGroup::CONTRIBUTOR_ID]), ['read']);
        $ids = collect($this->withHeader('X-API-Key', $contributor)->getJson('/api/v2/sync/changes?since='.urlencode($since))->assertOk()->json('data.changes'))->pluck('id')->all();
        $this->assertContains($pub->id, $ids);
        $this->assertNotContains($draft->id, $ids, 'a draft is not in a non-staff feed');

        $editor = $this->key($this->user([AclGroup::EDITOR_ID]), ['read']);
        $ids = collect($this->withHeader('X-API-Key', $editor)->getJson('/api/v2/sync/changes?since='.urlencode($since))->json('data.changes'))->pluck('id')->all();
        $this->assertContains($draft->id, $ids, 'staff see drafts');
    }

    public function test_the_sync_feed_is_tenant_scoped(): void
    {
        $t = $this->tenants();
        DB::table('object')->whereIn('id', [$t['a']->fonds->id, $t['b']->fonds->id])->update(['updated_at' => now()->addYears(5)]);
        $since = now()->addYears(5)->subMinute()->toDateTimeString();
        $key = $this->key($t['b']->user, ['read']);
        TenantScope::flush();

        $ids = collect($this->withHeader('X-API-Key', $key)->getJson('/api/v2/sync/changes?since='.urlencode($since))->assertOk()->json('data.changes'))->pluck('id')->all();
        $this->assertContains($t['b']->fonds->id, $ids);
        $this->assertNotContains($t['a']->fonds->id, $ids);
    }

    // -- H-08 tenant scope fail-closed --------------------------------------

    public function test_a_tenant_without_a_repository_fails_closed_and_a_non_member_cannot_act(): void
    {
        $t = $this->tenants();
        DB::table('ahg_tenant')->where('id', $t['b']->tenant)->update(['repository_id' => null]);
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($t['b']->user));
        TenantScope::flush();
        $this->assertSame(-1, TenantScope::getActiveRepoId());

        // A user who belongs to no tenant is read-only through the default tenant.
        $loner = $this->user([AclGroup::EDITOR_ID]);
        $rec = $this->record('Loner target', false, null, $t['a']->fonds->id);
        DB::table('ahg_tenant')->update(['is_default' => 0]);
        DB::table('ahg_tenant')->where('id', $t['a']->tenant)->update(['is_default' => 1]);
        $key = $this->key($loner, ['read', 'write']);
        auth()->logout();
        TenantScope::flush();
        $this->withHeader('X-API-Key', $key)->putJson('/api/v2/descriptions/'.$rec->slug, ['title' => 'Default-tenant edit'])->assertForbidden();
        $this->assertSame('Loner target', $this->title($rec->id));
    }

    public function test_the_outside_list_follows_new_and_moved_records_at_once(): void
    {
        $t = $this->tenants();
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($t['b']->user));
        TenantScope::flush();
        TenantScope::outsideIds(); // warm the cache

        $new = $this->record('Created after warm-up', false, null, $t['a']->fonds->id);
        TenantScope::flush(); // next request
        $this->assertContains($new->id, TenantScope::outsideIds(), 'a new record of another tenant is outside at once');

        $mine = $this->record('Moves away', false, $t['b']->repo);
        TenantScope::flush();
        $this->assertNotContains($mine->id, TenantScope::outsideIds());
        DB::table('information_object')->where('id', $mine->id)->update(['repository_id' => $t['a']->repo]);
        TenantScope::flush();
        $this->assertContains($mine->id, TenantScope::outsideIds(), 'a record moved to another repository leaves the tenant at once');
    }

    public function test_a_host_tenant_is_not_bound_for_a_non_member(): void
    {
        $t = $this->tenants();
        $tenantA = DB::table('ahg_tenant')->where('id', $t['a']->tenant)->first();
        $this->assertSame($t['b']->tenant, (int) TenantScope::tenantForUser($t['b']->user, $tenantA)->id);
        $this->assertSame($t['a']->tenant, (int) TenantScope::tenantForUser($t['a']->user, $tenantA)->id);
    }

    // -- H-09 webhooks ------------------------------------------------------

    public function test_webhooks_reach_only_subscribers_who_may_read_the_record(): void
    {
        if (! Schema::hasTable('ahg_webhook')) {
            $this->markTestSkipped('ahg_webhook not present');
        }
        $t = $this->tenants();
        $hook = (int) DB::table('ahg_webhook')->insertGetId(['user_id' => $t['b']->user, 'name' => 'b hook', 'url' => 'https://example.test/hook', 'secret' => 's',
            'events' => json_encode(['item.created', 'item.updated']), 'entity_types' => json_encode(['informationobject']), 'is_active' => 1, 'failure_count' => 0, 'created_at' => now(), 'updated_at' => now()]);

        // Tenant a creates a draft: tenant b's subscriber hears nothing.
        $keyA = $this->key($t['a']->user, ['read', 'write']);
        TenantScope::flush();
        $this->withHeader('X-API-Key', $keyA)->postJson('/api/v2/descriptions', ['title' => 'Sensitive draft', 'parent_slug' => $t['a']->fonds->slug])->assertCreated();
        $this->assertFalse(DB::table('ahg_webhook_delivery')->where('webhook_id', $hook)->exists(), 'no delivery to another tenant');

        // A queued delivery is withheld once the subscriber may no longer read.
        $own = $this->record('B record', false, null, $t['b']->fonds->id);
        $delivery = (int) DB::table('ahg_webhook_delivery')->insertGetId(['webhook_id' => $hook, 'event_type' => 'item.updated', 'entity_type' => 'informationobject',
            'entity_id' => $own->id, 'payload' => json_encode(['data' => ['title' => 'B record']]), 'status' => 'pending', 'attempt_count' => 0, 'created_at' => now()]);
        DB::table('user')->where('id', $t['b']->user)->update(['active' => 0]);
        \Illuminate\Support\Facades\Http::fake();
        $this->assertFalse(app(\AhgApi\Services\WebhookService::class)->deliver($delivery));
        $this->assertSame('withheld', DB::table('ahg_webhook_delivery')->where('id', $delivery)->value('status'));
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_only_staff_may_create_webhooks(): void
    {
        $key = $this->key($this->user([AclGroup::CONTRIBUTOR_ID]), ['read', 'write']);
        $this->withHeader('X-API-Key', $key)->postJson('/api/v2/webhooks', ['name' => 'x', 'url' => 'https://example.test/h', 'events' => ['item.created'], 'entity_types' => ['informationobject']])
            ->assertForbidden();
    }
}
