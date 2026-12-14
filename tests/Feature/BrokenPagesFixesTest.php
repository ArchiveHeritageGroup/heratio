<?php

/**
 * BrokenPagesFixesTest - checks for the December 2026 broken-pages audit:
 * wrong column and route names, duplicate routes, dead links, unloaded
 * migrations, unguarded SSO routes and an unguarded admin page.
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

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BrokenPagesFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
    }

    private function user(bool $admin): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'bpf-'.$id, 'email' => uniqid('bpf-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($admin) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        }
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    // 1. Heritage graph uses relationship_type and never shows the raw error.

    public function test_heritage_graph_data_returns_links(): void
    {
        $node = fn (string $v) => (int) DB::table('heritage_entity_graph_node')->insertGetId([
            'entity_type' => 'person', 'canonical_value' => $v, 'normalized_value' => strtolower($v), 'occurrence_count' => 999999,
        ]);
        $a = $node('BPF Alpha '.uniqid());
        $b = $node('BPF Beta '.uniqid());
        // The graph shows entities named in a public record.
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('status')->insert(['id' => DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]), 'object_id' => $io, 'type_id' => 158, 'status_id' => 160]);
        foreach ([$a, $b] as $n) {
            DB::table('heritage_entity_graph_object')->insert(['object_id' => $io, 'node_id' => $n]);
        }
        DB::table('heritage_entity_graph_edge')->insert(['source_node_id' => $a, 'target_node_id' => $b, 'relationship_type' => 'co_occurrence', 'weight' => 1]);

        $json = $this->getJson('/heritage/graph/data?limit=10&min_occurrences=999999')->assertOk()->json();
        $this->assertTrue($json['success'], json_encode($json));
        $link = collect($json['links'])->first(fn ($l) => (int) $l['source'] === $a && (int) $l['target'] === $b);
        $this->assertNotNull($link);
        $this->assertSame('co_occurrence', $link['relation_type']);

        $rel = $this->getJson("/heritage/api/entity/{$a}/related")->assertOk()->json();
        $this->assertTrue($rel['success'], json_encode($rel));
        $this->assertSame('co_occurrence', $rel['related_entities'][0]['relation_type']);
    }

    public function test_heritage_graph_controller_never_echoes_exception_text_in_graph_endpoints(): void
    {
        $src = file_get_contents(base_path('packages/ahg-heritage-manage/src/Controllers/HeritageController.php'));
        $this->assertStringNotContainsString("'relation_type'", str_replace("as relation_type'", '', $src));
        $start = strpos($src, 'public function graphData');
        $graph = substr($src, $start, strpos($src, 'public function', $start + 10) - $start);
        $this->assertStringNotContainsString("return response()->json(['success' => false, 'error' => \$e->getMessage()", $graph);
        $this->assertStringNotContainsString("                'error' => \$e->getMessage(),", $graph);
    }

    // 2. Offline circulation script and worker reach Laravel, not the static regex.

    public function test_nginx_configs_route_offline_desk_assets_to_laravel(): void
    {
        foreach (['deploy/nginx/heratio-dev.conf', 'deploy/nginx/heratio.org.conf'] as $f) {
            $conf = file_get_contents(base_path($f));
            foreach (['app.js', 'sw.js'] as $asset) {
                $block = "location = /library-manage/circulation/offline/{$asset}";
                $pos = strpos($conf, $block);
                $this->assertNotFalse($pos, "{$f} lacks {$block}");
                $this->assertStringContainsString('try_files $uri /index.php?$query_string;', substr($conf, $pos, 140));
            }
        }
        $this->assertTrue(Route::has('library.circulation.offline.script'));
        $this->assertTrue(Route::has('library.circulation.offline.worker'));
    }

    // 3. Condition photos: one route per URI, and the "new check" flow works.

    public function test_condition_photo_routes_no_longer_collide(): void
    {
        $this->assertSame(url('/condition/check/5/manage-photos'), route('condition.photos', 5));
        $this->assertSame('io.condition.spectrum.show', app('router')->getRoutes()->match(request()->create('/condition/check/5/photos'))->getName());
        $this->assertSame('condition.photos.new', app('router')->getRoutes()->match(request()->create('/condition/check/new/photos'))->getName());
    }

    public function test_new_condition_check_redirects_to_its_photo_page(): void
    {
        $objectId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $objectId, 'source_culture' => 'en', 'lft' => 940000001, 'rgt' => 940000002, 'parent_id' => 1]);
        $res = $this->actingAs($this->user(true))->get('/condition/check/new/photos?object_id='.$objectId);
        $newId = (int) DB::table('spectrum_condition_check')->where('object_id', $objectId)->value('id');
        $this->assertGreaterThan(0, $newId);
        $res->assertRedirect(route('condition.photos', $newId));
    }

    // 4 + 6. Every route() name in the fixed views exists; dead URLs are gone.

    public function test_fixed_views_only_name_registered_routes(): void
    {
        $files = [
            'packages/ahg-privacy/resources/views/complaint-view.blade.php',
            'packages/ahg-library/resources/views/patron/view.blade.php',
            'packages/ahg-donor-manage/resources/views/agreement-dashboard.blade.php',
            'packages/ahg-library/resources/views/acquisition/batch-capture.blade.php',
            'packages/ahg-rights-holder-manage/resources/views/_right.blade.php',
            'packages/ahg-heritage-manage/resources/views/request-access.blade.php',
            'packages/ahg-user-manage/resources/views/login-success-mod-standard.blade.php',
            'packages/ahg-reports/resources/views/checksums-integrity.blade.php',
            'packages/ahg-information-object-manage/resources/views/_merge-option.blade.php',
            'packages/ahg-library/resources/views/library/rename.blade.php',
            'packages/ahg-integrity/resources/views/index.blade.php',
            'packages/ahg-search/resources/views/analytics.blade.php',
            'packages/ahg-condition/resources/views/admin.blade.php',
            'packages/ahg-condition/resources/views/annotate.blade.php',
        ];
        foreach ($files as $f) {
            preg_match_all("/route\\(\\s*['\"]([A-Za-z0-9_.\\-]+)['\"]/", file_get_contents(base_path($f)), $m);
            foreach ($m[1] as $name) {
                $this->assertTrue(Route::has($name), "{$f} names missing route {$name}");
            }
        }

        $controllers = [
            'packages/ahg-library/src/Controllers/LibraryController.php',
            'packages/ahg-marketplace/src/Controllers/MarketplaceController.php',
            'packages/ahg-marketplace/src/Controllers/MarketplaceAdminController.php',
            'packages/ahg-marketplace/src/Controllers/MarketplaceBuyerController.php',
            'packages/ahg-marketplace/src/Controllers/MarketplaceCheckoutController.php',
            'packages/ahg-marketplace/src/Controllers/MarketplaceSellerController.php',
            'packages/ahg-media-processing/src/Controllers/MediaProcessingController.php',
        ];
        foreach ($controllers as $f) {
            preg_match_all("/->route\\(\\s*'([A-Za-z0-9_.\\-]+)'/", file_get_contents(base_path($f)), $m);
            foreach (array_unique($m[1]) as $name) {
                $this->assertTrue(Route::has($name), "{$f} redirects to missing route {$name}");
            }
        }

        $dead = [
            'packages/ahg-research/resources/views/research/share-project.blade.php' => '/research/shared/',
            'packages/ahg-research/resources/views/research/journal.blade.php' => '/research/export-journal',
            'packages/ahg-reports/resources/views/checksums-integrity.blade.php' => "url('/tiff-pdf-merge",
            'packages/ahg-information-object-manage/resources/views/_merge-option.blade.php' => '/tiffpdfmerge/index/',
            'packages/ahg-library/resources/views/library/rename.blade.php' => '/library-manage/slug-preview',
            'packages/ahg-integrity/resources/views/index.blade.php' => '/integrity/dead-letters',
            'packages/ahg-marketplace/resources/views/seller-register.blade.php' => '/marketplace/terms',
            'packages/ahg-search/resources/views/analytics.blade.php' => 'href="/help/search-analytics"',
        ];
        foreach ($dead as $f => $needle) {
            $this->assertStringNotContainsString($needle, file_get_contents(base_path($f)), "{$f} still links {$needle}");
        }
    }

    public function test_complaint_status_update_saves(): void
    {
        if (! Schema::hasTable('privacy_complaint')) {
            $this->markTestSkipped('privacy not installed');
        }
        $id = (int) DB::table('privacy_complaint')->insertGetId([
            'reference_number' => 'BPF-'.uniqid(), 'complainant_name' => 'Test Person', 'complaint_type' => 'other', 'status' => 'received',
        ]);
        $admin = $this->user(true);

        $html = view('privacy::complaint-view', ['complaint' => DB::table('privacy_complaint')->find($id), 'statusClasses' => []])->render();
        $this->assertStringContainsString(route('ahgprivacy.complaint-update'), $html);

        $this->actingAs($admin)->withoutMiddleware([VerifyCsrfToken::class, \AhgPrivacy\Middleware\EnsureDataProtectionEnabled::class])
            ->post(route('ahgprivacy.complaint-update'), ['id' => $id, 'status' => 'resolved', 'resolution' => 'Done'])
            ->assertRedirect(route('ahgprivacy.complaint-view', ['id' => $id]));
        $row = DB::table('privacy_complaint')->find($id);
        $this->assertSame('resolved', $row->status);
        $this->assertSame('Done', $row->resolution);
        $this->assertNotNull($row->resolved_date);
    }

    // 5. Training controls without endpoints are hidden. Since the training
    //    datasets and consent routes exist (AuditFeaturesTest), only Start
    //    Training stays hidden: the gateway has no condition training endpoint.

    public function test_condition_training_page_hides_controls_without_endpoints(): void
    {
        $html = view('ahg-ai-services::condition-training')->render();
        $this->assertStringNotContainsString('/api/training/start', $html);
        $this->assertStringNotContainsString('/api/training/model-info', $html);
        $this->assertStringContainsString('trainerNote', $html);
        $this->assertFalse(Route::has('admin.ai.condition.api.training.start'));
    }

    // 7. Missing tables and the 3D admin check.

    public function test_core_migrations_are_loaded_and_tenant_override_migration_exists(): void
    {
        $paths = array_map('realpath', app('migrator')->paths());
        $this->assertContains(realpath(base_path('packages/ahg-core/database/migrations')), $paths);
        $this->assertFileExists(base_path('database/migrations/2026_12_04_160000_create_ahg_tenant_settings_override_table.php'));
        $this->assertTrue(Schema::hasTable('ui_string_review'));
        $this->assertTrue(Schema::hasTable('ahg_tenant_settings_override'));
    }

    public function test_3d_bookmark_admin_check_reads_acl_user_group(): void
    {
        $user = $this->user(true);
        Auth::login($user);
        $c = app(\Ahg3dModel\Controllers\CameraBookmarkController::class);
        $m = new \ReflectionMethod($c, 'isAdmin');
        $this->assertTrue($m->invoke($c));
        Auth::login($this->user(false));
        $this->assertFalse($m->invoke($c));
    }

    // 8. CAS / OIDC modes without their routes fall back to normal login/logout.

    public function test_user_menu_survives_sso_modes_without_routes(): void
    {
        foreach (['cas', 'oidc'] as $mode) {
            config(['auth.external_mode' => $mode]);
            $this->assertFalse(Route::has($mode.'.login'));
            $html = view('theme::partials.menus.user-menu')->render();
            $this->assertStringContainsString(route('login'), $html);

            $u = $this->user(false);
            $this->actingAs($u);
            $html = view('theme::partials.menus.user-menu', ['themeData' => ['user' => $u, 'isAuthenticated' => true]])->render();
            $this->assertStringContainsString(route('logout'), $html);
            Auth::logout();
            AclService::forgetUser();
        }
        foreach (['ahg-user-manage::login-success-mod-cas', 'ahg-user-manage::login-success-mod-ext-auth'] as $v) {
            $this->assertStringContainsString(route('login'), view($v, ['errors' => new \Illuminate\Support\ViewErrorBag()])->render());
        }
    }

    // 9. DOI report and the two commands.

    public function test_doi_report_loads(): void
    {
        $this->actingAs($this->user(true))->get('/admin/doi/report')->assertOk();
    }

    public function test_fixity_and_llm_fill_commands_load(): void
    {
        $all = \Illuminate\Support\Facades\Artisan::all();
        $this->assertArrayHasKey('ahg:preservation-fixity', $all);
        $this->assertArrayHasKey('ahg:translation-llm-fill', $all);
    }

    // 10. RiC occupations are admin only.

    public function test_ric_occupation_pages_need_an_admin(): void
    {
        foreach (['/admin/ric/occupations', '/admin/ric/occupations/create', '/admin/ric/occupations/1/edit'] as $url) {
            $this->get($url)->assertRedirect();
            $status = $this->actingAs($this->user(false))->get($url)->status();
            $this->assertContains($status, [302, 403], "{$url} gave {$status} to a non-admin");
            Auth::logout();
            AclService::forgetUser();
        }
        $this->actingAs($this->user(true))->get('/admin/ric/occupations')->assertOk();
    }
}
