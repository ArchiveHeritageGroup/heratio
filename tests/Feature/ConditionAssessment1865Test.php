<?php

/**
 * Heratio - AI condition assessment through the AI gateway (heratio#1865).
 *
 * The gateway is faked: these tests check what is sent, where it is sent,
 * and what is stored, never a real model.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\ConditionAssessmentService;
use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\AiOptOutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConditionAssessment1865Test extends TestCase
{
    use DatabaseTransactions;

    private const GATEWAY = 'https://gateway.example.test/ai/v1';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ahg_ai_condition_assessment')) {
            $this->markTestSkipped('AI condition tables not installed in this database.');
        }
        config(['heratio.ai_gateway_url' => self::GATEWAY]);
        $this->setting('ai_condition_service_url', '');
        $this->setting('ai_condition_api_key', 'condition-test-key');
        $this->setting('ai_condition_min_confidence', '0.5');
        $this->setting('ai_condition_model', 'vision-test');
        $this->admin = $this->user();
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        AiOptOutService::flush();
        parent::tearDown();
    }

    public function test_an_upload_is_assessed_through_the_gateway_and_stored_pending(): void
    {
        $io = $this->record('Painted chest');
        $this->fakeGateway([
            ['type' => 'crack', 'severity' => 'moderate', 'confidence' => 0.9, 'location' => 'lid', 'description' => 'hairline crack'],
            ['type' => 'stain', 'severity' => 'minor', 'confidence' => 0.3, 'location' => 'side', 'description' => 'faint mark'], // below 0.5: dropped
            ['type' => 'gremlins', 'severity' => 'severe', 'confidence' => 0.99], // not a damage_type code: dropped
        ], 'Keep out of direct light.');

        $res = $this->actingAs($this->admin)->postJson(route('admin.ai.condition.api.submit'), [
            'information_object_id' => $io,
            'image_file' => UploadedFile::fake()->image('chest.jpg', 40, 30),
        ])->assertOk()->assertJson(['success' => true, 'condition_grade' => 'good', 'overall_score' => 85]);

        $a = DB::table('ahg_ai_condition_assessment')->where('id', $res->json('assessment_id'))->first();
        $this->assertSame('pending', $a->review_status);
        $this->assertSame(0, (int) $a->is_confirmed);
        $this->assertSame('vision-test', $a->model_version);
        $this->assertSame(1, (int) $a->damage_count);
        $this->assertSame('Keep out of direct light.', $a->recommendations);
        $this->assertFileExists($a->image_path);
        $d = DB::table('ahg_ai_condition_damage')->where('assessment_id', $a->id)->get();
        $this->assertCount(1, $d);
        $this->assertSame(['crack', 'moderate', 'lid: hairline crack'], [$d[0]->damage_type, $d[0]->severity, $d[0]->description]);

        Http::assertSent(function (HttpRequest $r) {
            return $r->url() === self::GATEWAY.'/ollama/api/chat'
                && $r->hasHeader('Authorization', 'Bearer condition-test-key')
                && $r['model'] === 'vision-test'
                && count($r['messages'][0]['images']) === 1
                && str_contains($r['messages'][0]['content'], 'crack');
        });
        @unlink($a->image_path);
    }

    public function test_an_address_off_the_gateway_is_refused_and_nothing_is_sent(): void
    {
        $this->setting('ai_condition_service_url', 'http://192.168.0.76:11434/api/chat');
        Http::fake();
        $io = $this->record('Node attempt');

        $this->actingAs($this->admin)->postJson(route('admin.ai.condition.api.submit'), [
            'information_object_id' => $io,
            'image_file' => UploadedFile::fake()->image('x.jpg', 20, 20),
        ])->assertOk()->assertJson(['success' => false]);

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('ahg_ai_condition_assessment')->where('information_object_id', $io)->count());
        $this->assertSame(ConditionAssessmentService::class, get_class(app(ConditionAssessmentService::class)));
        $this->assertSame(\AhgAiServices\Commands\AiConditionScanCommand::DISABLED, Artisan::call('ahg:ai-condition-scan'));
    }

    public function test_a_reply_that_is_not_json_stores_nothing(): void
    {
        $io = $this->record('Garbled');
        Http::fake(['*' => Http::response(['message' => ['content' => 'I think it looks fine!']])]);

        $this->actingAs($this->admin)->postJson(route('admin.ai.condition.api.submit'), [
            'information_object_id' => $io,
            'image_file' => UploadedFile::fake()->image('x.jpg', 20, 20),
        ])->assertOk()->assertJson(['success' => false]);

        $this->assertSame(0, DB::table('ahg_ai_condition_assessment')->where('information_object_id', $io)->count());
    }

    public function test_the_scan_assesses_unassessed_images_and_skips_opted_out_records(): void
    {
        $root = sys_get_temp_dir().'/cai1865-'.getmypid();
        @mkdir($root.'/uploads/r/t', 0777, true);
        config(['heratio.storage_path' => $root, 'heratio.uploads_path' => $root]);
        $keep = $this->record('Scanned bowl');
        $skip = $this->record('Opted-out bowl');
        $doKeep = $this->image($keep, $root, 'bowl.jpg');
        $this->image($skip, $root, 'bowl2.jpg');
        AiOptOutService::save($skip, true, 'Community request', null);
        $this->fakeGateway([['type' => 'chip', 'severity' => 'severe', 'confidence' => 0.8]], '');

        Artisan::call('ahg:ai-condition-scan', ['--limit' => 1000]);

        $mine = DB::table('ahg_ai_condition_assessment')->whereIn('information_object_id', [$keep, $skip])->get();
        $this->assertCount(1, $mine);
        $this->assertSame([$keep, $doKeep, 'bulk', 'pending', 'fair'], [(int) $mine[0]->information_object_id, (int) $mine[0]->digital_object_id, $mine[0]->source, $mine[0]->review_status, $mine[0]->condition_grade]); // one severe damage: 70, fair

        // A second run does not assess the same image again.
        Artisan::call('ahg:ai-condition-scan', ['--limit' => 1000]);
        $this->assertSame(1, DB::table('ahg_ai_condition_assessment')->where('information_object_id', $keep)->count());
        exec('rm -rf '.escapeshellarg($root));
    }

    public function test_the_changed_pages_open_for_an_administrator(): void
    {
        $this->actingAs($this->admin)->get(route('admin.ai.condition.assess'))->assertOk()->assertSee('confValue">50%', false);
        $this->actingAs($this->admin)->get(route('admin.ai.condition.bulk'))->assertOk()->assertSee('ahg:ai-condition-scan');
        $this->actingAs($this->admin)->get(route('settings.ai-condition'))->assertOk()->assertSee('name="ai_condition_model"', false);
    }

    public function test_score_and_grade(): void
    {
        $this->assertSame(100.0, ConditionAssessmentService::score([]));
        $this->assertSame('excellent', ConditionAssessmentService::grade(100.0));
        $this->assertSame('fair', ConditionAssessmentService::grade(ConditionAssessmentService::score([['severity' => 'severe'], ['severity' => 'minor']])));
        $this->assertSame(0.0, ConditionAssessmentService::score(array_fill(0, 5, ['severity' => 'severe'])));
        $this->assertSame('critical', ConditionAssessmentService::grade(0.0));
    }

    private function fakeGateway(array $damages, string $recommendations): void
    {
        Http::fake(['*' => Http::response(['message' => ['content' => json_encode(['damages' => $damages, 'recommendations' => $recommendations])]])]);
    }

    private function setting(string $key, string $value): void
    {
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value, 'setting_group' => 'ai_condition']);
        AhgSettingsService::clearCache();
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'cai65-'.$id, 'email' => uniqid('cai65-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(string $title): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'CAI-'.$id, 'source_culture' => 'en', 'lft' => 7000000 + $id * 2, 'rgt' => 7000001 + $id * 2]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'cai65-'.$id]);

        return $id;
    }

    private function image(int $io, string $root, string $name): int
    {
        $img = imagecreatetruecolor(30, 20);
        imagejpeg($img, $root.'/uploads/r/t/'.$name);
        $id = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $id, 'object_id' => $io, 'name' => $name, 'path' => '/uploads/r/t/', 'mime_type' => 'image/jpeg']);

        return $id;
    }
}
