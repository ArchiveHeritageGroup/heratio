<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\AiOptOutService;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Support\StatusRow;
use AhgDepth\Services\DepthMapService;
use AhgDepth\Services\DepthSettings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1857 depth pop-out for photographs. Every fixture (records, images
 * on disk, users, settings) is made inside the test's transaction and a
 * temporary uploads folder; the AI gateway is faked.
 */
class DepthPopOut1857Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/ahg-depth-'.uniqid();
        mkdir($this->root, 0777, true);
        config(['heratio.uploads_path' => $this->root, 'heratio.ai_gateway_url' => 'https://gateway.test/ai/v1']);
        DB::table('ahg_ner_settings')->updateOrInsert(['setting_key' => 'api_key'], ['setting_value' => 'test-gateway-key']);
        DB::table('ahg_ner_settings')->where('setting_key', 'ai_services_api_url')->delete();
        DB::table('ahg_settings')->whereIn('setting_key', ['depth_gateway_path', 'depth_model', 'depth_allowed_licences', 'depth_exclude_terms', 'depth_max_upload_kb'])->delete();
        $this->settings(['depth_enabled' => '1', 'depth_ai_enabled' => '1', 'depth_require_review' => '1', 'depth_text_threshold' => '200']);
        Cache::forget('depth_gateway_404_logged');
        AiOptOutService::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Africa/Johannesburg'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        shell_exec('rm -rf '.escapeshellarg($this->root));
        AhgSettingsService::clearCache();
        AiOptOutService::flush();
        parent::tearDown();
    }

    // ---- fixtures -----------------------------------------------------------

    private function settings(array $values): void
    {
        foreach ($values as $k => $v) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => $v, 'setting_group' => 'depth']);
        }
        AhgSettingsService::clearCache();
    }

    private function record(string $title, bool $published = true, int $parent = 1, ?int $lft = null): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent, 'lft' => $lft, 'rgt' => $lft === null ? null : $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'depth-test-'.$id]);
        StatusRow::set($id, 158, $published ? 160 : 159);

        return $id;
    }

    /** A record with a real PNG master on disk; returns [digital object id, record id]. */
    private function photo(string $title = 'Harbour photograph', bool $published = true, int $parent = 1, ?int $lft = null): array
    {
        $io = $this->record($title, $published, $parent, $lft);
        @mkdir($this->root.'/r/'.$io, 0777, true);
        $im = imagecreatetruecolor(40, 30);
        imagepng($im, $this->root.'/r/'.$io.'/photo.png');
        imagedestroy($im);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $id, 'object_id' => $io, 'usage_id' => DigitalObjectService::USAGE_MASTER,
            'name' => 'photo.png', 'path' => '/uploads/r/'.$io.'/', 'mime_type' => 'image/png']);

        return [$id, $io];
    }

    private function depthPng(): string
    {
        $im = imagecreatetruecolor(40, 30);
        imagefilledrectangle($im, 10, 5, 30, 25, imagecolorallocate($im, 255, 255, 255));
        ob_start();
        imagepng($im);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    private function fakeGateway(string $licence = 'apache-2.0'): void
    {
        Http::fake(['*' => Http::response([
            'depth_png' => base64_encode($this->depthPng()), 'width' => 40, 'height' => 30,
            'model' => 'depth-anything-v2-small', 'model_version' => '2.0.1', 'licence' => $licence,
        ])]);
    }

    private function staff(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'depth-'.$id, 'email' => uniqid('depth-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 101]);
        \AhgCore\Services\AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function svc(): DepthMapService
    {
        return app(DepthMapService::class);
    }

    private function panelHtml(int $ioId): string
    {
        return view('ahg-depth::_record-panel', ['ioId' => $ioId])->render();
    }

    // ---- off by default, opt-out, night, restrictions -----------------------

    public function test_nothing_is_sent_when_the_feature_is_off(): void
    {
        Http::fake();
        $this->settings(['depth_ai_enabled' => '0']);
        [$do, $io] = $this->photo();

        $r = $this->svc()->queueRecords([$io], null);
        $c = $this->svc()->processQueue(10);
        $this->artisan('ahg:depth-generate', ['--records' => (string) $io])->assertSuccessful();

        $this->assertSame(0, $r['queued']);
        $this->assertSame(1, $r['skipped']);
        $this->assertSame(0, $c['ready']);
        $this->assertSame('skipped', DB::table('ahg_depth_map')->where('digital_object_id', $do)->value('status'));
        Http::assertNothingSent();

        $this->settings(['depth_ai_enabled' => '1', 'depth_enabled' => '0']);
        $this->assertFalse(DepthSettings::aiEnabled(), 'AI generation needs the feature itself on');
        $this->assertSame(0, $this->svc()->queueRecords([$io], null)['queued']);
        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_for_a_record_that_opted_out_of_ai(): void
    {
        Http::fake();
        [$do, $io] = $this->photo();
        DB::table('ahg_ai_optout')->insert(['object_id' => $io, 'reason' => 'Community request', 'updated_at' => now()]);
        AiOptOutService::flush();

        $r = $this->svc()->queueRecords([$io], null);
        $this->svc()->processQueue(10);

        $this->assertSame(1, $r['skipped']);
        $row = DB::table('ahg_depth_map')->where('digital_object_id', $do)->first();
        $this->assertSame('skipped', $row->status);
        $this->assertStringContainsString('AI processing is switched off', (string) $row->error);
        Http::assertNothingSent();
    }

    public function test_an_opt_out_set_after_queueing_still_stops_the_call(): void
    {
        Http::fake();
        [$do, $io] = $this->photo();
        $this->assertSame(1, $this->svc()->queueRecords([$io], null)['queued']);
        DB::table('ahg_ai_optout')->insert(['object_id' => $io, 'reason' => null, 'updated_at' => now()]);
        AiOptOutService::flush();

        $this->assertSame(1, $this->svc()->processQueue(10)['skipped']);
        Http::assertNothingSent();
    }

    public function test_no_gpu_work_at_night(): void
    {
        Http::fake();
        [$do, $io] = $this->photo();
        $this->svc()->queueRecords([$io], null);
        Carbon::setTestNow(Carbon::parse('2026-12-28 20:00:00', 'Africa/Johannesburg'));

        $c = $this->svc()->processQueue(10);

        $this->assertTrue($c['night']);
        $this->assertSame('queued', DB::table('ahg_depth_map')->where('digital_object_id', $do)->value('status'));
        Http::assertNothingSent();
    }

    public function test_a_redacted_image_is_never_sent(): void
    {
        Http::fake();
        [$do, $io] = $this->photo();
        $gate = \Mockery::mock(\AhgCore\Services\DisclosureGate::class)->makePartial();
        $gate->shouldReceive('hasRedactions')->andReturnUsing(fn ($id) => (int) $id === $io);
        $this->app->instance(\AhgCore\Services\DisclosureGate::class, $gate);

        $this->assertSame(1, $this->svc()->queueRecords([$io], null)['skipped']);
        $this->assertStringContainsString('redactions', (string) DB::table('ahg_depth_map')->where('digital_object_id', $do)->value('error'));
        Http::assertNothingSent();
    }

    public function test_documents_and_text_heavy_images_are_excluded_until_included(): void
    {
        Http::fake();
        [$do, $io] = $this->photo('Letter page');
        DB::table('iiif_ocr_text')->insert(['digital_object_id' => $do, 'object_id' => $io, 'full_text' => str_repeat('Dear Sir, ', 40), 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(1, $this->svc()->queueRecords([$io], null)['skipped']);
        $this->assertStringContainsString('Text-heavy', (string) DB::table('ahg_depth_map')->where('digital_object_id', $do)->value('error'));

        $row = $this->svc()->row($do);
        $this->svc()->review($row, 'include', null);
        $this->assertSame(1, $this->svc()->queueRecords([$io], null)['queued']);
    }

    // ---- acceptance 1: a batch over 100 photographs -------------------------

    public function test_a_batch_of_100_photographs_makes_depth_maps_through_the_gateway_with_model_and_version(): void
    {
        $this->fakeGateway();
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        $top = $this->record('Harbour collection', true, 1, $lft);
        DB::table('information_object')->where('id', $top)->update(['rgt' => $lft + 1000]);
        $ids = [];
        for ($i = 0; $i < 100; $i++) {
            $ids[] = $this->photo('Harbour photograph '.$i, true, $top, $lft + 1 + $i * 2)[0];
        }

        $q = $this->svc()->queueCollection($top, null);
        $this->assertSame(100, $q['queued']);
        $c = $this->svc()->processQueue(500, $q['batch']);

        $this->assertSame(100, $c['ready']);
        $rows = DB::table('ahg_depth_map')->whereIn('digital_object_id', $ids)->get();
        $this->assertCount(100, $rows);
        foreach ($rows as $row) {
            $this->assertSame('ready', $row->status);
            $this->assertSame('gateway', $row->source);
            $this->assertSame('pending', $row->review_status, 'AI maps wait for an archivist');
            $this->assertSame('depth-anything-v2-small', $row->model);
            $this->assertSame('2.0.1', $row->model_version);
            $this->assertSame('apache-2.0', $row->model_licence);
            $this->assertSame($q['batch'], $row->batch_ref);
            $this->assertFileExists($this->root.'/'.$row->rel_path);
            $this->assertStringStartsWith('r/'.$row->object_id.'/depth_', $row->rel_path);
        }
        Http::assertSentCount(100);
        Http::assertSent(fn ($r) => $r->url() === 'https://gateway.test/ai/v1/vision/depth'
            && $r->hasHeader('Authorization', 'Bearer test-gateway-key')
            && $r['model'] === 'depth-anything-v2-small' && base64_decode($r['image']) !== '');
        if (\Illuminate\Support\Facades\Schema::hasTable('ahg_ai_inference')) {
            $this->assertSame(100, DB::table('ahg_ai_inference')->where('service_name', 'DEPTH')->whereIn('target_entity_id', $rows->pluck('object_id'))->count());
        }
    }

    public function test_a_model_whose_licence_forbids_commercial_use_is_refused(): void
    {
        $this->fakeGateway('cc-by-nc-4.0');
        [$do, $io] = $this->photo();
        $this->svc()->queueRecords([$io], null);

        $this->assertSame(1, $this->svc()->processQueue(10)['failed']);
        $row = $this->svc()->row($do);
        $this->assertSame('failed', $row->status);
        $this->assertNull($row->rel_path);
        $this->assertStringContainsString('cc-by-nc-4.0', (string) $row->error);
    }

    public function test_a_missing_gateway_route_keeps_the_image_queued(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'Not Found'], 404)]);
        [$do, $io] = $this->photo();
        $this->svc()->queueRecords([$io], null);

        $c = $this->svc()->processQueue(10);

        $this->assertTrue($c['unavailable']);
        $this->assertSame('queued', $this->svc()->row($do)->status);
        $this->assertTrue(Cache::has('depth_gateway_404_logged'));
    }

    // ---- manual upload ------------------------------------------------------

    public function test_manual_depth_upload_is_validated(): void
    {
        $this->signInAsAdmin();
        [$do] = $this->photo();
        $url = route('depth.admin.upload', ['id' => $do]);
        $this->settings(['depth_max_upload_kb' => '100']);

        $this->from('/x')->post($url, ['depth_file' => UploadedFile::fake()->create('depth.pdf', 10, 'application/pdf')])->assertSessionHasErrors('depth_file');
        $this->from('/x')->post($url, ['depth_file' => UploadedFile::fake()->create('depth.png', 10, 'text/plain')])->assertSessionHasErrors('depth_file');
        $this->from('/x')->post($url, ['depth_file' => UploadedFile::fake()->image('depth.png', 40, 30)->size(500)])->assertSessionHasErrors('depth_file');
        $this->from('/x')->post($url, ['depth_file' => UploadedFile::fake()->image('depth.png', 8, 8)])->assertSessionHasErrors('depth_file');
        $this->from('/x')->post($url, [])->assertSessionHasErrors('depth_file');
        $this->assertNull($this->svc()->row($do));

        $this->from('/x')->post($url, ['depth_file' => UploadedFile::fake()->image('depth.jpg', 40, 30)])->assertSessionHasNoErrors()->assertRedirect('/x');
        $row = $this->svc()->row($do);
        $this->assertSame('ready', $row->status);
        $this->assertSame('manual', $row->source);
        $this->assertSame('accepted', $row->review_status);
        $this->assertSame("\x89PNG", substr((string) file_get_contents($this->root.'/'.$row->rel_path), 0, 4), 're-encoded as PNG');
    }

    public function test_staff_without_edit_rights_cannot_use_the_admin_pages(): void
    {
        [$do] = $this->photo();
        $this->get(route('depth.admin.index'))->assertRedirect();
        $this->post(route('depth.admin.upload', ['id' => $do]))->assertRedirect();
        $this->assertNull($this->svc()->row($do));
    }

    // ---- acceptance 3 and access rules --------------------------------------

    private function acceptedManualMap(int $do): object
    {
        $file = UploadedFile::fake()->image('d.png', 40, 30);
        $this->svc()->uploadManual(app(\AhgDepth\Services\DepthEligibility::class)->master($do), $file, null);

        return $this->svc()->row($do);
    }

    public function test_an_image_with_the_effect_switched_off_shows_no_depth_mode(): void
    {
        [$do, $io] = $this->photo();
        $row = $this->acceptedManualMap($do);

        $this->assertStringContainsString('data-depth-mode="depth"', $this->panelHtml($io));
        $this->assertStringContainsString('not part of the original', $this->panelHtml($io));
        $this->get(route('depth.map', ['id' => $do]))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->svc()->review($row, 'disable', null);

        $this->assertStringNotContainsString('data-depth-mode', $this->panelHtml($io));
        $this->get(route('depth.map', ['id' => $do]))->assertNotFound();
    }

    public function test_a_map_waiting_for_review_is_not_shown_to_visitors_but_staff_can_preview(): void
    {
        $this->fakeGateway();
        [$do, $io] = $this->photo();
        $this->svc()->queueRecords([$io], null);
        $this->svc()->processQueue(10);

        $this->assertStringNotContainsString('data-depth-mode', $this->panelHtml($io));
        $this->get(route('depth.map', ['id' => $do, 'preview' => 1]))->assertNotFound();

        $this->actingAs($this->staff());
        $this->get(route('depth.map', ['id' => $do, 'preview' => 1]))->assertOk();
    }

    public function test_the_depth_map_follows_the_image_access_rules(): void
    {
        [$do, $io] = $this->photo('Draft photograph', false);
        $this->acceptedManualMap($do);

        $this->assertStringNotContainsString('data-depth-mode', $this->panelHtml($io));
        $this->get(route('depth.map', ['id' => $do]))->assertNotFound();

        $this->settings(['depth_enabled' => '0']);
        StatusRow::set($io, 158, 160);
        $this->get(route('depth.map', ['id' => $do]))->assertNotFound();
        $this->assertSame('', trim($this->panelHtml($io)), 'feature off: nothing on the record page');
    }
}
