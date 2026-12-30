<?php

/**
 * The error log shows faults by default and hides info-level audit notes
 * (such as the IPTC fallback in exports); the level filter can show the
 * notes alone ("Info") or everything ("All levels"). 30 December 2026.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ErrorLogHidesInfoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_info_notes_are_hidden_unless_asked_for(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'errlog-'.$id, 'email' => 'errlog-'.$id.'@example.test', 'salt' => 's', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert([['user_id' => $id, 'group_id' => 99], ['user_id' => $id, 'group_id' => 100]]);
        Cache::forget("acl_groups_{$id}");

        $tag = bin2hex(random_bytes(4));
        $url = url('/errlog-'.$tag); // the page lists only this host's errors
        DB::table('ahg_error_log')->insert([
            ['level' => 'error', 'message' => "fault {$tag}", 'url' => $url, 'created_at' => now()],
            ['level' => 'info', 'message' => "audit note {$tag}", 'url' => $url, 'created_at' => now()],
        ]);
        $this->actingAs(User::findOrFail($id));
        $page = fn (string $q) => $this->get('/admin/errorLog?search='.$tag.$q)->assertOk();

        $page('')->assertSee("fault {$tag}")->assertDontSee("audit note {$tag}");
        // (the header badge names the latest unread fault on every page, so only
        // the presence of the note is checked here)
        $page('&level=info')->assertSee("audit note {$tag}");
        $page('&level=all')->assertSee("fault {$tag}")->assertSee("audit note {$tag}");
    }
}
