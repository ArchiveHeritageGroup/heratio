<?php

/**
 * heratio#1475 item 7 - the separate IPSAS asset register is retired in
 * favour of heritage_asset (Dr Johan Pieterse, 29 December 2026). Empty
 * register: every IPSAS screen goes to its heritage accounting counterpart.
 * A site holding IPSAS rows keeps its screens, with a notice.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgIpsas\Middleware\RetiredIpsasRegister;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IpsasRegisterRetired1475Test extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ipsas_heritage_asset') || ! Route::has('ipsas.index')) {
            $this->markTestSkipped('IPSAS package not installed.');
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ipsas-'.$id, 'email' => 'ipsas-'.$id.'@example.test', 'salt' => 's', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert([['user_id' => $id, 'group_id' => 99], ['user_id' => $id, 'group_id' => 100]]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    public function test_an_empty_register_sends_every_screen_to_heritage_accounting(): void
    {
        DB::table('ipsas_heritage_asset')->delete();
        $this->actingAs($this->admin);

        foreach (RetiredIpsasRegister::MOVED_TO as $ipsas => $heritage) {
            $this->assertTrue(Route::has($heritage), "{$heritage} exists");
            $url = str_contains($ipsas, 'asset.view') || str_contains($ipsas, 'asset.edit') ? route($ipsas, 1) : route($ipsas);
            $this->get($url)->assertRedirect(route($heritage));
        }
        $this->post(route('ipsas.config'))->assertRedirect(route('heritage.accounting.settings'));
    }

    public function test_a_site_holding_ipsas_assets_keeps_its_screens_with_a_notice(): void
    {
        DB::table('ipsas_heritage_asset')->insert(['asset_number' => 'IPSAS-T-1', 'title' => 'Held asset', 'status' => 'active', 'created_by' => $this->admin->id, 'created_at' => now()]);

        $this->actingAs($this->admin)->get(route('ipsas.index'))->assertOk()->assertSee('The separate IPSAS asset register is retired');
    }
}
