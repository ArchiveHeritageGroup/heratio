<?php

/**
 * UndeclareRecordTest - audit H-05: undeclaring a record is an administrator
 * action with a reason, refused under legal hold, kept as history, and
 * backed by a signed 'record_undeclare' audit row that fails closed.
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
use AhgCore\Http\Middleware\DeclaredRecordLock;
use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgRecordsManage\Services\RecordDeclarationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UndeclareRecordTest extends TestCase
{
    use DatabaseTransactions;

    private const NO_KEY = '/nonexistent/undeclare/inference-signing.sk';

    private const REASON = 'Declared against the wrong file in error.';

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('record_declaration') || ! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('declaration or audit tables not installed');
        }
    }

    private function user(array $groups): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'undecl-'.$id, 'email' => uniqid('undecl-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    /** A declared record; returns [ioId, declarationId]. */
    private function declared(): array
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        $decl = (int) DB::table('record_declaration')->insertGetId([
            'information_object_id' => $io, 'status' => 'declared', 'declared_by' => 1, 'declared_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$io, $decl];
    }

    private function svc(): RecordDeclarationService
    {
        return app(RecordDeclarationService::class);
    }

    public function test_admin_with_reason_undeclares_and_record_becomes_editable(): void
    {
        if (! is_readable(storage_path('keys/inference-signing.sk'))) {
            $this->markTestSkipped('no readable audit signing key in this environment');
        }
        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        [$io, $decl] = $this->declared();
        $this->assertTrue(DeclaredRecordLock::isDeclared($io));
        $this->actingAs($admin)->get(route('integrity.declarations'))->assertOk()->assertSee(route('integrity.declarations.undeclare', $io));

        $this->actingAs($admin)
            ->post(route('integrity.declarations.undeclare', $io), ['reason' => self::REASON])
            ->assertRedirect(route('integrity.declarations'))
            ->assertSessionHas('success');

        $this->assertFalse(DeclaredRecordLock::isDeclared($io));
        $row = DB::table('record_declaration')->where('id', $decl)->first();
        $this->assertSame('undeclared', $row->status);
        $this->assertSame(1, (int) $row->declared_by, 'declaration history is kept');
        $this->assertStringContainsString(self::REASON, (string) $row->notes);

        $audit = DB::table('ahg_audit_log')->where('entity_type', 'record_declaration')->where('entity_id', $decl)->where('action', 'record_undeclare')->first();
        $this->assertNotNull($audit);
        $this->assertNotNull($audit->signature);
        $this->assertSame(self::REASON, json_decode($audit->metadata, true)['reason']);

        // Already undeclared: nothing more to do.
        $this->assertFalse($this->svc()->undeclareRecord($io, $admin->id, self::REASON));
    }

    public function test_non_admin_is_refused(): void
    {
        $editor = $this->user([AclGroup::EDITOR_ID]);
        [$io, $decl] = $this->declared();

        $this->actingAs($editor)->post(route('integrity.declarations.undeclare', $io), ['reason' => self::REASON]);
        $this->assertTrue(DeclaredRecordLock::isDeclared($io));

        $this->expectException(AuthorizationException::class);
        $this->svc()->undeclareRecord($io, $editor->id, self::REASON);
    }

    public function test_short_reason_is_refused(): void
    {
        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        [$io] = $this->declared();

        $this->actingAs($admin)
            ->post(route('integrity.declarations.undeclare', $io), ['reason' => 'too short'])
            ->assertSessionHasErrors('reason');
        $this->assertTrue(DeclaredRecordLock::isDeclared($io));

        $this->expectException(\InvalidArgumentException::class);
        $this->svc()->undeclareRecord($io, $admin->id, '   short   ');
    }

    public function test_legal_hold_refuses(): void
    {
        if (! Schema::hasTable('integrity_legal_hold')) {
            $this->markTestSkipped('legal hold table not installed');
        }
        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        [$io] = $this->declared();
        DB::table('integrity_legal_hold')->insert(['information_object_id' => $io, 'reason' => 'litigation', 'placed_by' => 'test', 'status' => 'active']);

        $this->actingAs($admin)
            ->post(route('integrity.declarations.undeclare', $io), ['reason' => self::REASON])
            ->assertSessionHas('error');
        $this->assertTrue(DeclaredRecordLock::isDeclared($io));

        $this->expectException(\DomainException::class);
        $this->svc()->undeclareRecord($io, $admin->id, self::REASON);
    }

    public function test_signing_failure_rolls_back(): void
    {
        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        [$io, $decl] = $this->declared();
        $this->app->instance(ChainedAuditWriter::class, new ChainedAuditWriter(self::NO_KEY));

        try {
            $this->svc()->undeclareRecord($io, $admin->id, self::REASON);
            $this->fail('The record was undeclared without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }
        $row = DB::table('record_declaration')->where('id', $decl)->first();
        $this->assertSame('declared', $row->status);
        $this->assertNull($row->notes);
        $this->assertTrue(DeclaredRecordLock::isDeclared($io));
        $this->assertFalse(DB::table('ahg_audit_log')->where('entity_type', 'record_declaration')->where('entity_id', $decl)->where('action', 'record_undeclare')->exists());
    }
}
