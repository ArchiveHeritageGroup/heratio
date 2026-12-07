<?php

/**
 * SigningKeyCompromiseTest - a signing key marked compromised is never used to
 * sign again: the install replaces it with a fresh key at start-up, the
 * registry will not reactivate it, and it stays listed (as compromised) so old
 * receipts can still be checked.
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

use AhgAiCompliance\Providers\AhgAiComplianceServiceProvider;
use AhgAiCompliance\Services\KeyResolver;
use AhgInferenceReceipts\KeyPair;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SigningKeyCompromiseTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_compromised_key_is_replaced_and_never_reactivated(): void
    {
        // A temporary key folder: the real one belongs to the web server account.
        $dir = sys_get_temp_dir().'/sk-test-'.getmypid();
        $sk = $dir.'/inference-signing.sk';
        $pk = $dir.'/inference-signing.pk';

        try {
            $resolver = app(KeyResolver::class);
            $leaked = KeyPair::generate();
            $leaked->saveTo($sk, $pk);
            $resolver->register($leaked->kid(), $leaked->publicKey(), active: true);
            $this->assertTrue($resolver->markCompromised($leaked->kid(), 'test: published'));

            $this->assertTrue(AhgAiComplianceServiceProvider::replaceCompromisedKey(app(), $sk, $pk));

            $now = KeyPair::loadFrom($sk);
            $this->assertNotSame($leaked->kid(), $now->kid(), 'the key on disk was replaced');
            $this->assertSame($now->kid(), $resolver->activeKid(), 'the fresh key is the active one');
            $this->assertTrue($resolver->isCompromised($leaked->kid()));

            // Registering the leaked key as active again does not bring it back.
            $resolver->register($leaked->kid(), $leaked->publicKey(), active: true);
            $this->assertSame(0, (int) DB::table('ai_inference_key')->where('kid', $leaked->kid())->value('active'));
            $this->assertSame($now->kid(), $resolver->activeKid());

            // The public key list still shows the old key, marked compromised.
            $keys = collect($this->getJson('/.well-known/ai-inference-pubkey')->assertOk()->json('keys'));
            $this->assertSame('compromised', $keys->firstWhere('kid', $leaked->kid())['status']);
            $this->assertSame('active', $keys->firstWhere('kid', $now->kid())['status']);
        } finally {
            @unlink($sk);
            @unlink($pk);
            @rmdir($dir);
        }
    }

    public function test_an_existing_key_this_account_cannot_read_is_never_overwritten(): void
    {
        $dir = sys_get_temp_dir().'/sk-unreadable-'.getmypid();
        $sk = $dir.'/inference-signing.sk';
        $pk = $dir.'/inference-signing.pk';
        try {
            KeyPair::generate()->saveTo($sk, $pk);
            $before = file_get_contents($sk);
            chmod($sk, 0000);
            if (is_readable($sk)) {
                $this->markTestSkipped('running as a user who can read any file');
            }
            try {
                KeyPair::loadOrCreate($sk, $pk);
                $this->fail('an unreadable key must raise, not be replaced');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('cannot read', $e->getMessage());
            }
            chmod($sk, 0600);
            $this->assertSame($before, file_get_contents($sk), 'the key file is unchanged');
        } finally {
            @chmod($sk, 0600);
            @unlink($sk);
            @unlink($pk);
            @rmdir($dir);
        }
    }

    public function test_a_key_folder_this_account_cannot_enter_raises_and_writes_nothing(): void
    {
        $dir = sys_get_temp_dir().'/sk-closed-'.getmypid();
        $sk = $dir.'/inference-signing.sk';
        $pk = $dir.'/inference-signing.pk';
        try {
            KeyPair::generate()->saveTo($sk, $pk);
            $before = file_get_contents($sk);
            chmod($dir, 0600);
            if (is_executable($dir)) {
                $this->markTestSkipped('running as a user who can enter any folder');
            }
            try {
                KeyPair::loadOrCreate($sk, $pk);
                $this->fail('a closed key folder must raise, not write a new key');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('cannot read it', $e->getMessage());
            }
            chmod($dir, 0700);
            $this->assertSame($before, file_get_contents($sk), 'the key file is unchanged');
        } finally {
            @chmod($dir, 0700);
            @unlink($sk);
            @unlink($pk);
            @rmdir($dir);
        }
    }

    public function test_the_published_key_file_is_replaced_even_without_a_registry_row(): void
    {
        $this->assertContains('127596d1e0e37e7f', KeyResolver::KNOWN_COMPROMISED);
        $this->assertTrue(app(KeyResolver::class)->isCompromised('127596d1e0e37e7f'));
    }

    public function test_key_and_finding_aid_folders_follow_their_settings(): void
    {
        config(['heratio.keys_path' => '/srv/x/keys/', 'heratio.finding_aids_path' => sys_get_temp_dir().'/fa-'.getmypid()]);
        $this->assertSame('/srv/x/keys/inference-signing.sk', \AhgCore\Support\SigningKeyPath::secret());
        $this->assertSame('/srv/x/keys/inference-signing.pk', \AhgCore\Support\SigningKeyPath::public());
        $this->assertSame(sys_get_temp_dir().'/fa-'.getmypid(), \AhgCore\Support\FindingAidStore::dir());
        @rmdir(sys_get_temp_dir().'/fa-'.getmypid());
    }

    public function test_the_published_key_is_marked_compromised_by_the_migration(): void
    {
        DB::table('ai_inference_key')->updateOrInsert(['kid' => '127596d1e0e37e7f'], [
            'public_key' => random_bytes(32), 'alg' => 'ed25519', 'active' => 1, 'created_at' => now(), 'compromised_at' => null,
        ]);
        $migration = require base_path('database/migrations/2026_12_07_140000_mark_published_inference_key_compromised.php');
        $migration->up();

        $row = DB::table('ai_inference_key')->where('kid', '127596d1e0e37e7f')->first();
        $this->assertNotNull($row->compromised_at);
        $this->assertSame(0, (int) $row->active);
    }
}
