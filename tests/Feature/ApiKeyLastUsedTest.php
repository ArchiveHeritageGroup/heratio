<?php

/**
 * The API key "last used" mark is written at most once a minute, so busy
 * callers stop writing the same row on every request (30 December 2026: one
 * such write hit a lock wait timeout and turned a read into a 500).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiKeyLastUsedTest extends TestCase
{
    use DatabaseTransactions;

    public function test_last_used_is_written_once_a_minute_at_most(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'lastused-'.$id, 'email' => 'lastused-'.$id.'@example.test', 'salt' => 's', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);
        $raw = 'lastused-'.bin2hex(random_bytes(8));
        $keyId = (int) DB::table('ahg_api_key')->insertGetId(['user_id' => $id, 'name' => 't', 'api_key' => hash('sha256', $raw), 'api_key_prefix' => substr($raw, 0, 8), 'scopes' => json_encode(['read']), 'is_active' => 1]);
        $call = fn () => $this->withHeaders(['X-API-Key' => $raw])->getJson('/api/v2/descriptions?limit=1');
        $seen = fn () => DB::table('ahg_api_key')->where('id', $keyId)->value('last_used_at');

        $call()->assertOk();
        $this->assertNotNull($seen(), 'first use is recorded');

        $recent = now()->subSeconds(10)->format('Y-m-d H:i:s');
        DB::table('ahg_api_key')->where('id', $keyId)->update(['last_used_at' => $recent]);
        $call()->assertOk();
        $this->assertSame($recent, (string) $seen(), 'not rewritten within the minute');

        $old = now()->subMinutes(5)->format('Y-m-d H:i:s');
        DB::table('ahg_api_key')->where('id', $keyId)->update(['last_used_at' => $old]);
        $call()->assertOk();
        $this->assertNotSame($old, (string) $seen(), 'rewritten after a minute');
    }
}
