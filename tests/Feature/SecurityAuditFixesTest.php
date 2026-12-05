<?php

/**
 * SecurityAuditFixesTest - the December 2026 audit fixes: self-registration off
 * by default and pending approval, staff-only working pages, language views and
 * listings that no longer open drafts to any signed-in account, the SFTP file
 * name check, provenance document downloads, return-to targets, the v1 upload
 * extension block, throttles, the 3D models API, the Docker PHP rule and the
 * committed test credentials.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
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

use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\LocalRedirect;
use App\Http\Controllers\Auth\LoginController;
use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        AhgSettingsService::clearCache();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'audit-'.$id, 'email' => uniqid('audit-', true).'@example.test', 'active' => 1]
            + LoginController::hashPassword('secret-pass-1'));
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(string $title, bool $published): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'audit-fix-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    // 1. Self-registration -------------------------------------------------

    public function test_self_registration_is_off_by_default(): void
    {
        DB::table('ahg_settings')->where('setting_key', 'registration_enabled')->delete();
        AhgSettingsService::clearCache();

        $this->get('/user/register')->assertNotFound();
        $this->post('/user/register', ['username' => 'x'.uniqid(), 'email' => uniqid().'@example.test', 'password' => 'longpassword1', 'password_confirmation' => 'longpassword1'])
            ->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('/user/register', false);
    }

    public function test_when_on_a_new_account_waits_for_staff_approval(): void
    {
        AhgSettingsService::set('registration_enabled', 'true', 'security');
        $name = 'selfreg'.substr(md5(uniqid()), 0, 8);

        $this->get('/user/register')->assertOk();
        $this->post('/user/register', ['username' => $name, 'email' => $name.'@example.test', 'password' => 'longpassword1', 'password_confirmation' => 'longpassword1'])
            ->assertRedirect(route('login'));

        $this->assertSame(0, (int) DB::table('user')->where('username', $name)->value('active'));
    }

    // 2, 3, 6. Staff-only pages ---------------------------------------------

    public function test_staff_pages_refuse_a_plain_signed_in_account(): void
    {
        $plain = $this->user(99);
        $paths = ['/audit', '/accession/browse', '/donor/browse', '/loan', '/embargo', '/privacy/dashboard', '/physicalobject/browse'];
        foreach ($paths as $path) {
            $this->actingAs($plain)->get($path)->assertForbidden();
        }
    }

    public function test_accession_and_donor_pages_still_open_for_a_contributor(): void
    {
        $contributor = $this->user(102);
        foreach (['/accession/browse', '/donor/browse'] as $path) {
            $status = $this->actingAs($contributor)->get($path)->status();
            $this->assertNotContains($status, [302, 403], $path.' answered '.$status);
        }
    }

    // 4. Language views -----------------------------------------------------

    public function test_language_views_of_a_draft_are_closed_to_a_plain_signed_in_account(): void
    {
        $draft = $this->record('Audit draft '.uniqid(), false);
        $plain = $this->user(99);

        $this->actingAs($plain)->get('/record/'.$draft.'/translate')->assertNotFound();
        $this->actingAs($plain)->get('/read/'.$draft)->assertNotFound();
        $this->actingAs($plain)->postJson('/record/translate', ['object_id' => $draft, 'lang' => 'fr'])->assertNotFound();
    }

    // 5. Listings: signed in is not staff -----------------------------------

    public function test_discovery_suggestions_hide_drafts_from_a_plain_signed_in_account(): void
    {
        $tag = 'Qzv'.substr(md5(uniqid()), 0, 8);
        $this->record($tag.' draft', false);
        $plain = $this->user(99);

        $labels = array_column((array) $this->actingAs($plain)->getJson('/discovery/suggest?q='.$tag)->json('suggestions'), 'label');
        $this->assertNotContains($tag.' draft', $labels);
    }

    // 7. SFTP file names ----------------------------------------------------

    public function test_sftp_file_names_refuse_shell_and_batch_characters(): void
    {
        $svc = (new \ReflectionClass(\AhgFtpUpload\Services\FtpService::class))->newInstanceWithoutConstructor();
        $m = new \ReflectionMethod($svc, 'sanitizeFilename');
        $m->setAccessible(true);

        foreach (['a$(id).tif', 'a`id`.tif', "a\nrm x.tif", "a\r.tif", 'a".tif'] as $bad) {
            $this->assertSame('', $m->invoke($svc, $bad), json_encode($bad));
        }
        $this->assertSame('scan 001.tif', $m->invoke($svc, 'scan 001.tif'));
    }

    // 8. Provenance documents -----------------------------------------------

    public function test_a_public_provenance_document_of_a_draft_is_not_served(): void
    {
        if (! Schema::hasTable('provenance_document') || ! Schema::hasColumn('provenance_document', 'information_object_id')) {
            $this->markTestSkipped('provenance_document not present.');
        }
        Storage::fake('local');
        Storage::disk('local')->put('provenance/audit.pdf', 'pdf');
        $draft = $this->record('Draft with deed '.uniqid(), false);
        $docId = DB::table('provenance_document')->insertGetId([
            'information_object_id' => $draft, 'document_type' => 'other', 'filename' => 'audit.pdf',
            'original_filename' => 'audit.pdf', 'file_path' => 'provenance/audit.pdf', 'is_public' => 1,
        ]);

        $this->actingAs($this->user(99))->get('/provenance/document/'.$docId.'/download')->assertNotFound();
        $this->actingAs($this->user(100))->get('/provenance/document/'.$docId.'/download')->assertOk();
    }

    // 9. Return-to targets --------------------------------------------------

    public function test_return_targets_stay_on_this_site(): void
    {
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', 'javascript:alert(1)', "/a\r\nLocation: x", ''] as $bad) {
            $this->assertSame('/', LocalRedirect::path($bad), json_encode($bad));
        }
        $this->assertSame('/user/profile?x=1', LocalRedirect::path('/user/profile?x=1'));
        $this->assertSame('/fallback', LocalRedirect::path('https://evil.example', '/fallback'));
    }

    // 10. API v1 upload -----------------------------------------------------

    public function test_api_v1_upload_refuses_a_script(): void
    {
        $io = $this->record('Upload target '.uniqid(), true);
        $slug = (string) DB::table('slug')->where('object_id', $io)->value('slug');
        Storage::fake('public');

        $this->actingAs($this->user(100))
            ->post('/api/v1/digitalobjects', ['object_slug' => $slug, 'file' => UploadedFile::fake()->create('shell.php', 1, 'text/plain')], ['Accept' => 'application/json'])
            ->assertStatus(422);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // 11. Throttles ---------------------------------------------------------

    public function test_public_ai_and_registration_routes_are_throttled(): void
    {
        foreach (['record.translate.ajax', 'read-in-language.translate', 'language-coverage.translate', 'voice.stt.transcribe',
            'research.publicRegister.store', 'heritage.contributor-register', 'ric.lookup-external'] as $name) {
            $mw = Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [];
            $this->assertNotEmpty(array_filter($mw, fn ($m) => is_string($m) && str_starts_with($m, 'throttle')), $name);
        }
        $this->assertContains('auth', Route::getRoutes()->getByName('ric.lookup-external')->gatherMiddleware());
    }

    // 12. 3D models API -----------------------------------------------------

    public function test_3d_models_api_hides_drafts_and_file_paths(): void
    {
        if (! Schema::hasTable('object_3d_model')) {
            $this->markTestSkipped('object_3d_model not present.');
        }
        $draft = $this->record('Draft model '.uniqid(), false);
        $pub = $this->record('Public model '.uniqid(), true);
        foreach ([$draft, $pub] as $io) {
            DB::table('object_3d_model')->insert(['object_id' => $io, 'filename' => 'm.glb', 'file_path' => '/secret/path/m.glb', 'format' => 'glb', 'is_public' => 1]);
        }

        $this->getJson('/api/3d/models/'.$draft)->assertOk()->assertJsonCount(0, 'models');
        $models = $this->getJson('/api/3d/models/'.$pub)->assertOk()->assertJsonCount(1, 'models')->json('models');
        $this->assertArrayNotHasKey('file_path', $models[0]);
        $this->assertArrayNotHasKey('filename', $models[0]);
    }

    // 13, 14. Config files --------------------------------------------------

    public function test_docker_nginx_runs_only_the_front_controller(): void
    {
        $conf = file_get_contents(base_path('docker/nginx.conf'));
        $this->assertStringContainsString('location = /index.php {', $conf);
        $this->assertMatchesRegularExpression('/location ~ \\\\\.php\$ \{ return 404; \}/', $conf);
    }

    public function test_no_passwords_or_app_key_are_committed_for_tests(): void
    {
        $roles = json_decode(file_get_contents(base_path('tests/e2e/fixtures/role-credentials.json')), true)['roles'];
        foreach ($roles as $role => $cfg) {
            $this->assertMatchesRegularExpression('/^(|\$\{E2E_[A-Z_]+\})$/', (string) $cfg['password'], $role);
        }
        $this->assertMatchesRegularExpression('/^APP_KEY=$/m', file_get_contents(base_path('.env.testing.example')));
    }
}
