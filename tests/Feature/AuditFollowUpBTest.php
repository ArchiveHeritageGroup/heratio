<?php

/**
 * AuditFollowUpBTest - audit follow-up, batch B.
 *
 *  - Embargo: the library page, the shared record sidebar and the archival
 *    record page use one rule (EmbargoScope via RecordPageDataService), so an
 *    expired embargo still flagged is_active=1 is no longer shown as active.
 *  - favorites / cart: user_id and archival_description_id are INT; the
 *    migration refuses to convert a table holding non-numeric values.
 *  - PageIndex RiC-O base URI comes from config (HERATIO_RICO_BASE_URL),
 *    empty = off.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Services\RecordPageDataService;
use AhgDiscovery\Services\PageIndexService;
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditFollowUpBTest extends TestCase
{
    use DatabaseTransactions;

    private function io(): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Embargo test '.$id]);
        $slug = 'audit-b-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function embargo(int $io, array $row): void
    {
        DB::table('embargo')->insert($row + [
            'object_id' => $io, 'embargo_type' => 'full', 'is_active' => 1, 'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(), 'created_at' => now(),
        ]);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'audit-b-'.$id, 'email' => uniqid('audit-b-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_expired_embargo_is_not_active_and_a_current_one_is(): void
    {
        if (! Schema::hasTable('embargo') || ! Schema::hasColumn('embargo', 'is_active')) {
            $this->markTestSkipped('embargo table not installed.');
        }
        [$expired, $expiredSlug] = $this->io();
        $this->embargo($expired, ['end_date' => now()->subDay()->toDateString()]); // still is_active=1
        [$current, $currentSlug] = $this->io();
        $this->embargo($current, ['end_date' => now()->addMonth()->toDateString()]);

        $this->assertNull(RecordPageDataService::currentEmbargo($expired));
        $this->assertNotNull(RecordPageDataService::currentEmbargo($current));

        $this->actingAs($this->admin());

        // Library page (staff view shows the Rights card).
        // Match the badge and the rights-block heading, not the label lists
        // the translation panel prints on every page.
        $badge = '<i class="fas fa-ban me-1"></i>Under embargo';
        $heading = '<strong>Under Embargo</strong>';
        $this->get('/library/'.$expiredSlug)->assertOk()->assertDontSee($badge, false)->assertDontSee($heading, false);
        $this->get('/library/'.$currentSlug)->assertOk()->assertSee($badge, false)->assertSee($heading, false);

        // Shared record sidebar (gallery, DAM, museum, archival right blocks).
        $render = fn (int $id, string $slug) => view('ahg-core::partials._record-sidebar-extras', [
            'objectId' => $id, 'slug' => $slug, 'title' => 't', 'hideProvenance' => true, 'hideNer' => true,
        ])->render();
        $this->assertStringContainsString('Add embargo', $render($expired, $expiredSlug));
        $this->assertStringContainsString('Edit embargo', $render($current, $currentSlug));
    }

    public function test_favorites_and_cart_ids_are_integers(): void
    {
        foreach (['favorites', 'cart'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (['user_id', 'archival_description_id'] as $col) {
                $type = DB::table('information_schema.COLUMNS')
                    ->where('TABLE_SCHEMA', DB::getDatabaseName())->where('TABLE_NAME', $table)->where('COLUMN_NAME', $col)
                    ->value('DATA_TYPE');
                $this->assertSame('int', strtolower((string) $type), "{$table}.{$col} is INT");
            }
            $idx = collect(DB::select("SHOW INDEX FROM `{$table}`"))->pluck('Key_name')->unique()->all();
            $this->assertContains($table === 'cart' ? 'idx_cart_user_record' : 'idx_favorites_user_record', $idx);
        }
    }

    public function test_rico_base_url_comes_from_config_and_empty_is_off(): void
    {
        $svc = app(PageIndexService::class);
        $ref = new \ReflectionClass($svc);
        $fuseki = $ref->getProperty('fusekiEndpoint');
        $fuseki->setAccessible(true);
        $fuseki->setValue($svc, ''); // no network: the query answers empty
        $call = fn () => (function (int $id) { return $this->extractRicoContent($id); })->call($svc, 5);

        config(['heratio.rico_base_url' => '']);
        $off = $call();
        $this->assertFalse($off['success']);
        $this->assertStringContainsString('HERATIO_RICO_BASE_URL', $off['error']);

        config(['heratio.rico_base_url' => 'https://example.org/ric']);
        $on = $call();
        $this->assertStringContainsString('https://example.org/ric/informationobject/5', $on['error']);
        $this->assertStringNotContainsString('archives.theahg.co.za', $on['error']);
    }
}
