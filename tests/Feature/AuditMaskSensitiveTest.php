<?php

/**
 * AuditMaskSensitiveTest - the Mask Sensitive Data audit setting (#1844)
 * applies to the record-change writer (AuditLogger) as well as the request
 * log, at any depth, and can be switched off.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio. Licensed AGPL-3.0-or-later.
 */

namespace Tests\Feature;

use AhgAuditTrail\Services\AuditLogger;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditMaskSensitiveTest extends TestCase
{
    use DatabaseTransactions;

    private function setMasking(string $value): void
    {
        AhgSettingsService::set('audit_mask_sensitive', $value, 'audit');
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    public function test_sensitive_keys_are_masked_at_any_depth_and_usage_counts_stay(): void
    {
        $masked = AuditLogger::maskSensitive([
            'title' => 'Minutes',
            'password_confirmation' => 'p1',
            'nested' => ['client_secret' => 's1', 'deeper' => ['reset_token' => 't1', 'apiKey' => 'k1']],
            'salt' => 'x',
            'tokens_in' => 12,
            'max_tokens' => 400,
        ]);

        $this->assertSame('Minutes', $masked['title']);
        $this->assertSame('***', $masked['password_confirmation']);
        $this->assertSame('***', $masked['nested']['client_secret']);
        $this->assertSame('***', $masked['nested']['deeper']['reset_token']);
        $this->assertSame('***', $masked['nested']['deeper']['apiKey']);
        $this->assertSame('***', $masked['salt']);
        $this->assertSame(12, $masked['tokens_in']);
        $this->assertSame(400, $masked['max_tokens']);
    }

    public function test_the_record_change_writer_masks_values_when_the_setting_is_on(): void
    {
        $this->setMasking('1');
        $id = (new AuditLogger)->logUpdate('user', 1, ['password_hash' => 'old-hash', 'email' => 'a@x.test'], ['password_hash' => 'new-hash', 'email' => 'b@x.test'], ['meta' => ['api_key' => 'k']]);
        $this->assertNotNull($id);

        $row = DB::table('ahg_audit_log')->where('id', $id)->first();
        $this->assertStringNotContainsString('old-hash', $row->old_values);
        $this->assertStringNotContainsString('new-hash', $row->new_values);
        $this->assertSame('***', json_decode($row->new_values, true)['password_hash']);
        $this->assertSame('b@x.test', json_decode($row->new_values, true)['email']);
        $this->assertSame('***', json_decode($row->metadata, true)['meta']['api_key']);
        // The audit still shows that the password changed, just not to what.
        $this->assertContains('password_hash', json_decode($row->changed_fields, true));
    }

    public function test_the_record_change_writer_keeps_values_when_the_setting_is_off(): void
    {
        $this->setMasking('0');
        $id = (new AuditLogger)->logCreate('user', 1, ['password_hash' => 'kept-hash']);
        $this->assertNotNull($id);

        $row = DB::table('ahg_audit_log')->where('id', $id)->first();
        $this->assertSame('kept-hash', json_decode($row->new_values, true)['password_hash']);
    }

    public function test_both_settings_pages_show_masking_and_ip_anonymising_ticked_until_saved(): void
    {
        DB::table('ahg_settings')->where('setting_group', 'audit')
            ->whereIn('setting_key', ['audit_mask_sensitive', 'audit_ip_anonymize'])->delete();
        AhgSettingsService::clearCache();

        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'mask-'.$id, 'email' => uniqid('mask-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();
        $admin = User::findOrFail($id);

        foreach (['/admin/audit/settings', route('settings.ahg.audit')] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            foreach (['audit_mask_sensitive', 'audit_ip_anonymize'] as $key) {
                $this->assertMatchesRegularExpression('/<input[^>]*id="'.$key.'"[^>]*\\schecked/s', $html, "$key unticked on $url");
            }
        }
    }
}
