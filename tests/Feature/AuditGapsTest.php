<?php

/**
 * AuditGapsTest - remaining gaps from the source-code audit: signed audit for
 * record declaration (H-15a), AI review decisions (H-15b) and DPIA sign-off
 * (H-15c); delete audit only for a delete that committed (H-11); admin-made
 * webhooks carry an owner and record types (H-09); and a group downgrade
 * reaches an API key at once (H-06).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio. Licensed AGPL-3.0-or-later.
 */

namespace Tests\Feature;

use AhgAuditTrail\Services\ChainedAuditWriter;
use AhgAuditTrail\Services\SignedAuditRequiredException;
use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditGapsTest extends TestCase
{
    use DatabaseTransactions;

    private const NO_KEY = '/nonexistent/audit-gaps/inference-signing.sk';

    private function user(array $groups): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gaps-'.$id, 'email' => uniqid('gaps-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function io(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);

        return $id;
    }

    private function withoutSigningKey(): void
    {
        $this->app->instance(ChainedAuditWriter::class, new ChainedAuditWriter(self::NO_KEY));
    }

    private function needSigningKey(): void
    {
        if (! is_readable(storage_path('keys/inference-signing.sk'))) {
            $this->markTestSkipped('no readable audit signing key in this environment');
        }
    }

    private function auditRows(string $entityType, int $entityId)
    {
        return DB::table('ahg_audit_log')->where('entity_type', $entityType)->where('entity_id', $entityId)->get();
    }

    // ---- H-15a record declaration -------------------------------------

    public function test_h15a_declare_and_approve_write_signed_audit_rows(): void
    {
        if (! Schema::hasTable('record_declaration') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('declaration or audit tables not installed');
        }
        $this->needSigningKey();
        $svc = app(\AhgRecordsManage\Services\RecordDeclarationService::class);
        $io = $this->io();

        $svc->declareRecord($io, 1);
        $this->assertTrue($svc->approveDeclaration($io, 1));

        $declId = (int) DB::table('record_declaration')->where('information_object_id', $io)->value('id');
        $rows = $this->auditRows('record_declaration', $declId);
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertSame('record_declare', $row->action);
            $this->assertNotNull($row->signature);
        }
        $this->assertSame('declared', DB::table('record_declaration')->where('id', $declId)->value('status'));
    }

    public function test_h15a_declaration_rolls_back_when_audit_cannot_be_signed(): void
    {
        if (! Schema::hasTable('record_declaration') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('declaration or audit tables not installed');
        }
        $this->withoutSigningKey();
        $io = $this->io();

        try {
            app(\AhgRecordsManage\Services\RecordDeclarationService::class)->declareRecord($io, 1);
            $this->fail('The record was declared without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $this->assertFalse(DB::table('record_declaration')->where('information_object_id', $io)->exists());

        // An approval refused the same way leaves the declaration pending.
        $declId = (int) DB::table('record_declaration')->insertGetId(['information_object_id' => $io, 'status' => 'pending_approval', 'created_at' => now(), 'updated_at' => now()]);
        try {
            app(\AhgRecordsManage\Services\RecordDeclarationService::class)->approveDeclaration($io, 1);
            $this->fail('The declaration was approved without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $this->assertSame('pending_approval', DB::table('record_declaration')->where('id', $declId)->value('status'));
    }

    // ---- H-15b AI review decisions ------------------------------------

    public function test_h15b_oversight_decision_uses_high_stakes_names_and_fails_closed(): void
    {
        if (! Schema::hasTable('ai_review_decision') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('AI compliance tables not installed');
        }
        $svc = app(\AhgAiCompliance\Services\OversightService::class);
        $before = DB::table('ai_review_decision')->count();

        $this->withoutSigningKey();
        try {
            $svc->recordDecision('ner', 'override', null, 'audit test');
            $this->fail('An AI decision was recorded without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $this->assertSame($before, DB::table('ai_review_decision')->count());

        $this->needSigningKey();
        $this->app->forgetInstance(ChainedAuditWriter::class);
        $this->app->singleton(ChainedAuditWriter::class, fn () => new ChainedAuditWriter());
        $row = $svc->recordDecision('ner', 'reject', null, 'audit test');
        $audit = $this->auditRows('ai_review_decision', (int) $row->id)->first();
        $this->assertSame('ai_reject', $audit->action);
        $this->assertNotNull($audit->signature);
    }

    public function test_h15b_description_suggestion_reject_rolls_back_without_signing(): void
    {
        if (! Schema::hasTable('ahg_description_suggestion') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('suggestion tables not installed');
        }
        $io = $this->io();
        $id = (int) DB::table('ahg_description_suggestion')->insertGetId(['object_id' => $io, 'suggested_text' => 'x', 'status' => 'pending']);
        $this->withoutSigningKey();

        try {
            app(\AhgAiServices\Services\DescriptionSuggestionService::class)->decide($id, 'reject', null, null, 1);
            $this->fail('An AI suggestion was rejected without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $this->assertSame('pending', DB::table('ahg_description_suggestion')->where('id', $id)->value('status'));
    }

    // ---- H-15c DPIA sign-off ------------------------------------------

    public function test_h15c_dpia_signoff_fails_closed(): void
    {
        if (! Schema::hasTable('ahg_dpia') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('DPIA tables not installed');
        }
        $this->assertTrue(ChainedAuditWriter::isHighStakes(['entity_type' => 'ahg_dpia', 'action' => 'dpia.signoff']));
        $id = (int) DB::table('ahg_dpia')->insertGetId(['name' => 'audit gaps DPIA', 'status' => 'in_review']);
        $this->withoutSigningKey();

        try {
            app(\AhgPrivacy\Services\DpiaService::class)->signOff(\AhgPrivacy\Models\Dpia::findOrFail($id), 1, 'test');
            $this->fail('The DPIA was signed off without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $row = DB::table('ahg_dpia')->where('id', $id)->first();
        $this->assertSame('in_review', $row->status);
        $this->assertNull($row->signed_off_at);
    }

    // ---- H-11 delete audit only after commit --------------------------

    public function test_h11_rolled_back_delete_leaves_no_delete_audit_entry(): void
    {
        if (! Schema::hasTable('security_audit_log')) {
            $this->markTestSkipped('security_audit_log not installed');
        }
        $deleted = fn (int $io) => DB::table('security_audit_log')->where('object_id', $io)->where('action', 'delete')->exists();

        $rolledBack = $this->io();
        try {
            DB::transaction(function () use ($rolledBack) {
                \AhgInformationObjectManage\Services\InformationObjectService::delete($rolledBack);
                throw new \RuntimeException('later step failed');
            });
        } catch (\RuntimeException $e) {
            // expected
        }
        $this->assertTrue(DB::table('information_object')->where('id', $rolledBack)->exists());
        $this->assertFalse($deleted($rolledBack), 'a rolled-back delete must not be audited as a delete');

        $real = $this->io();
        \AhgInformationObjectManage\Services\InformationObjectService::delete($real);
        $this->assertFalse(DB::table('information_object')->where('id', $real)->exists());
        $this->assertTrue($deleted($real), 'a committed delete is audited');
    }

    // ---- H-09 admin webhooks ------------------------------------------

    public function test_h09_admin_webhook_gets_owner_and_record_types_and_ownerless_rows_are_flagged(): void
    {
        if (! Schema::hasTable('ahg_webhook')) {
            $this->markTestSkipped('webhook tables not installed');
        }
        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        $this->actingAs($admin);

        $this->post(route('settings.webhooks'), [
            'name' => 'gaps-hook', 'url' => 'https://example.com/hook',
            'events' => ['item.created'], 'entity_types' => ['informationobject'],
        ])->assertRedirect(route('settings.webhooks'))->assertSessionHas('webhook_secret');

        $hook = DB::table('ahg_webhook')->where('name', 'gaps-hook')->first();
        $this->assertSame($admin->id, (int) $hook->user_id);
        $this->assertSame(['informationobject'], json_decode($hook->entity_types, true));
        $this->assertSame(64, strlen($hook->secret));

        // Record types are required: a subscription without them never delivers.
        $this->post(route('settings.webhooks'), ['name' => 'no-types', 'url' => 'https://example.com/x', 'events' => ['item.created']])
            ->assertSessionHasErrors('entity_types');

        // A pre-existing row with no owner is left alone and flagged.
        DB::table('ahg_webhook')->insert(['user_id' => 0, 'name' => 'gaps-orphan', 'url' => 'https://example.com/o', 'secret' => str_repeat('a', 64), 'events' => '["item.created"]', 'entity_types' => '[]', 'is_active' => 1]);
        $this->get(route('settings.webhooks'))->assertOk()->assertSee('No owner - will not deliver, edit to assign');

        // Editing it assigns the saving admin as owner.
        $orphan = (int) DB::table('ahg_webhook')->where('name', 'gaps-orphan')->value('id');
        $this->post(route('settings.webhooks'), [
            'webhook_id' => $orphan, 'name' => 'gaps-orphan', 'url' => 'https://example.com/o',
            'events' => ['item.created'], 'entity_types' => ['actor'], 'is_active' => 1,
        ])->assertRedirect(route('settings.webhooks'));
        $this->assertSame($admin->id, (int) DB::table('ahg_webhook')->where('id', $orphan)->value('user_id'));
    }

    // ---- H-06 group downgrade reaches API keys at once ----------------

    public function test_h06_downgrade_drops_the_keys_write_scope_immediately(): void
    {
        $editor = $this->user([AclGroup::EDITOR_ID]);
        $raw = 'gaps-key-'.$editor->id;
        DB::table('ahg_api_key')->insert(['user_id' => $editor->id, 'name' => 't', 'api_key' => hash('sha256', $raw), 'api_key_prefix' => substr($raw, 0, 8), 'scopes' => json_encode(['read', 'write']), 'is_active' => 1]);

        // Warm the five-minute group cache, as a live key's earlier calls would.
        $this->assertContains('write', \AhgApi\Middleware\ApiAuthenticate::sessionScopes($editor->id));
        $this->withHeader('X-API-Key', $raw)->postJson('/api/v2/keys', ['name' => 'w', 'scopes' => ['write']])->assertCreated();

        // Admin takes the editor group away (ACL group membership screen).
        app(\AhgAcl\Services\AclService::class)->removeUserFromGroup($editor->id, AclGroup::EDITOR_ID);
        AclService::forgetUser(); // next request: no per-request memo

        $this->assertFalse(Cache::has("acl_groups_{$editor->id}"));
        $this->assertNotContains('write', \AhgApi\Middleware\ApiAuthenticate::sessionScopes($editor->id));
        $this->withHeader('X-API-Key', $raw)->postJson('/api/v2/keys', ['name' => 'w2', 'scopes' => ['write']])->assertForbidden();
    }

    public function test_h06_user_edit_and_deactivate_clear_the_cache(): void
    {
        $u = $this->user([AclGroup::EDITOR_ID]);
        AclService::getUserGroupIds($u->id);
        $this->assertTrue(Cache::has("acl_groups_{$u->id}"));

        app(\AhgUserManage\Services\UserService::class)->update($u->id, ['groups' => []]);
        $this->assertFalse(Cache::has("acl_groups_{$u->id}"));
        $this->assertNotContains(AclGroup::EDITOR_ID, AclService::getUserGroupIds($u->id));

        $this->assertTrue(Cache::has("acl_groups_{$u->id}"));
        app(\AhgResearch\Services\UserProvisioner\EloquentUserProvisioner::class)->deactivateUser($u->id);
        $this->assertFalse(Cache::has("acl_groups_{$u->id}"));
    }
}
