<?php

/**
 * Heratio - "No AI processing" gaps closed for Heratio 2.0 (heratio#1803).
 *
 * The flag itself, its inheritance and the first entry points are covered by
 * packages/ahg-core/tests/Feature/AiOptOutTest.php (v1.173.0). These tests
 * cover what was added: which flag governs and where it was set, the audit,
 * the record and repository page panel, and the entry points that were not
 * guarded. Every model call is faked; nothing reaches the gateway.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AiOptOutService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiOptOut1803Test extends TestCase
{
    use \Tests\Concerns\MintsApiAdmin;
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable(AiOptOutService::TABLE)) {
            $this->markTestSkipped('ahg_ai_optout not migrated in this database.');
        }
        AiOptOutService::flush();
        Http::fake(); // any model call that slips through is recorded, never sent
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->admin = User::findOrFail($this->mintApiAdmin()->id);
    }

    protected function tearDown(): void
    {
        AiOptOutService::flush();
        parent::tearDown();
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function repository(string $name): int
    {
        $id = $this->obj('QubitRepository');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('repository')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ai1803-repo-'.$id]);

        return $id;
    }

    /** A record (title, slug); with $parent it nests inside it. Returns [id, lft]. */
    private function record(string $title, ?array $parent = null, ?int $repositoryId = null): array
    {
        $id = $this->obj('QubitInformationObject');
        if ($parent) {
            [$pid, $plft] = $parent;
            $lft = $plft + 1 + (int) DB::table('information_object')->where('parent_id', $pid)->count() * 2;
            DB::table('information_object')->insert(['id' => $id, 'parent_id' => $pid, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en', 'repository_id' => $repositoryId]);
        } else {
            $lft = (int) DB::table('information_object')->max('rgt') + 100;
            DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 50, 'source_culture' => 'en', 'repository_id' => $repositoryId]);
        }
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => 'Letters from the mission station, 1902.']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ai1803-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return [$id, $lft];
    }

    public function test_the_nearest_flag_governs_and_the_message_says_where_it_was_set(): void
    {
        $repo = $this->repository('Mission Archive');
        $fonds = $this->record('Mission papers', null, $repo);
        $series = $this->record('Correspondence', $fonds, $repo);
        [$item] = $this->record('Letter 12', $series, $repo);

        AiOptOutService::save($repo, true, 'Depositor agreement', null);
        $this->assertStringContainsString('repository "Mission Archive"', AiOptOutService::message($item));
        $this->assertStringContainsString('Depositor agreement', AiOptOutService::message($item));

        AiOptOutService::save($fonds[0], true, 'Community request', null);
        $this->assertStringContainsString('collection "Mission papers"', AiOptOutService::message($item));
        $this->assertStringContainsString('Community request', AiOptOutService::message($item));

        AiOptOutService::save($item, true, null, null);
        $this->assertStringContainsString('Set on this record.', AiOptOutService::message($item));
        $this->assertSame((int) $item, (int) AiOptOutService::governing($item)->object_id);
    }

    public function test_setting_and_clearing_a_flag_is_audited(): void
    {
        [$io] = $this->record('Audit case');
        $this->actingAs($this->admin);
        AiOptOutService::save($io, true, 'Community request', (int) $this->admin->id);
        AiOptOutService::save($io, false, null, (int) $this->admin->id);

        $actions = DB::table('security_audit_log')->where('object_id', $io)->orderBy('id')->pluck('action')->all();
        $this->assertSame(['ai_optout_set', 'ai_optout_cleared'], array_values(array_intersect($actions, ['ai_optout_set', 'ai_optout_cleared'])));
        $set = DB::table('security_audit_log')->where('object_id', $io)->where('action', 'ai_optout_set')->value('details');
        $this->assertStringContainsString('Community request', (string) $set);
    }

    public function test_staff_see_and_set_the_flag_on_the_record_page_and_visitors_see_nothing(): void
    {
        [$io] = $this->record('Panel case');
        $slug = 'ai1803-'.$io;

        $this->actingAs($this->admin)->get('/'.$slug)->assertOk()->assertSee('AI processing: allowed')->assertSee('Switch off AI processing');

        $this->actingAs($this->admin)->from('/'.$slug)
            ->post(route('ai-optout.store'), ['target' => (string) $io, 'reason' => 'Elders asked', 'return' => 'back'])
            ->assertRedirect('/'.$slug);
        AiOptOutService::flush();
        $this->assertTrue(AiOptOutService::isExcluded($io));
        $this->actingAs($this->admin)->get('/'.$slug)->assertOk()
            ->assertSee('No AI processing')->assertSee('Set on this record.')->assertSee('Elders asked')->assertSee('Allow AI processing again');

        $this->app['auth']->forgetGuards();
        auth()->logout();
        $this->get('/'.$slug)->assertDontSee('No AI processing')->assertDontSee('Switch off AI processing');

        $this->actingAs($this->admin)->from('/'.$slug)->post(route('ai-optout.destroy', $io), ['return' => 'back'])->assertRedirect('/'.$slug);
        AiOptOutService::flush();
        $this->assertFalse(AiOptOutService::isExcluded($io));
    }

    public function test_the_repository_page_shows_the_panel_to_staff(): void
    {
        $repo = $this->repository('Panel Repository');
        AiOptOutService::save($repo, true, null, null);
        $this->actingAs($this->admin)->get('/repository/ai1803-repo-'.$repo)->assertOk()
            ->assertSee('No AI processing')->assertSee('Allow AI processing again');
    }

    public function test_ner_on_a_named_record_is_refused_through_the_shared_fence(): void
    {
        [$io] = $this->record('NER case');
        AiOptOutService::save($io, true, 'Community request', null);
        $this->actingAs($this->admin)->postJson(route('admin.ai.entities'), ['text' => 'Letters from the mission station, 1902.', 'object_id' => $io])
            ->assertStatus(403)->assertJson(['fence' => 'ai_optout'])->assertJsonFragment(['error' => AiOptOutService::message($io)]);
        Http::assertNothingSent();
    }

    public function test_a_condition_scan_is_refused(): void
    {
        [$io] = $this->record('Condition case');
        AiOptOutService::save($io, true, null, null);
        $this->actingAs($this->admin)->postJson(route('admin.ai.condition.api.submit'), [
            'information_object_id' => $io,
            'image_file' => UploadedFile::fake()->image('crack.jpg', 20, 20),
        ])->assertStatus(403)->assertJson(['fence' => 'ai_optout']);
        Http::assertNothingSent();
    }

    public function test_explaining_a_suggested_connection_is_refused_when_either_record_is_flagged(): void
    {
        [$a] = $this->record('Connection A');
        [$b] = $this->record('Connection B');
        AiOptOutService::save($b, true, null, null);
        $this->actingAs($this->admin)->postJson(route('admin.ai.connections.explain'), ['object_id_1' => $a, 'object_id_2' => $b])
            ->assertStatus(403)->assertJson(['fence' => 'ai_optout']);
        Http::assertNothingSent();
    }

    public function test_machine_translation_from_the_record_panel_is_refused(): void
    {
        [$io] = $this->record('Translation case');
        AiOptOutService::save($io, true, null, null);
        $this->actingAs($this->admin)->postJson(route('ahgtranslation.store', 'ai1803-'.$io), ['field' => 'title', 'source' => 'en', 'target' => 'af'])
            ->assertStatus(403)->assertJson(['fence' => 'ai_optout']);
        Http::assertNothingSent();
    }

    public function test_mcp_proposals_are_refused(): void
    {
        [$io] = $this->record('Proposal case');
        AiOptOutService::save($io, true, 'Community request', null);
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue((int) $this->admin->id, 'ai1803', ['read', 'write'])['api_key'];
        $res = $this->withHeaders(['X-API-Key' => $key])->postJson('/api/v2/descriptions/ai1803-'.$io.'/proposals', [
            'entities' => [['type' => 'PERSON', 'value' => 'John Dube']], 'source' => 'glam-mcp',
        ]);
        $res->assertStatus(403);
        $this->assertStringContainsString('Community request', $res->getContent());
        $this->assertSame(0, DB::table('ahg_ner_entity')->where('object_id', $io)->count());
    }

    public function test_ocr_and_ner_services_refuse_a_named_flagged_record(): void
    {
        [$io] = $this->record('Service case');
        $do = $this->obj('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $do, 'object_id' => $io, 'usage_id' => 140, 'name' => 'page.png', 'path' => '/uploads/r/x/', 'mime_type' => 'image/png', 'byte_size' => 1]);
        AiOptOutService::save($io, true, null, null);

        $img = tempnam(sys_get_temp_dir(), 'ai1803').'.png';
        file_put_contents($img, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        try {
            $r = app(\AhgAiServices\Services\OcrService::class)->ocrImage($img, ['io_id' => $io]);
            $this->assertFalse($r['success']);
            $this->assertStringStartsWith('ai_optout:', (string) $r['error']);
            $r = app(\AhgAiServices\Services\OcrService::class)->ocrImage($img, ['digital_object_id' => $do]);
            $this->assertStringStartsWith('ai_optout:', (string) $r['error']);
        } finally {
            @unlink($img);
        }

        $ner = app(\AhgAiServices\Services\NerService::class)->extract('John Dube wrote from Ohlange in 1902.', $do);
        $this->assertSame(['persons' => [], 'organizations' => [], 'places' => [], 'dates' => []], $ner);
        Http::assertNothingSent();
    }

    public function test_the_ai_page_index_refuses_a_flagged_record(): void
    {
        [$io] = $this->record('Page index case');
        AiOptOutService::save($io, true, null, null);
        $this->actingAs($this->admin)->postJson(route('ahgdiscovery.build.store'), ['object_id' => $io, 'object_type' => 'ead'])
            ->assertStatus(403)->assertJson(['fence' => 'ai_optout']);
        $this->assertSame(0, DB::table('ahg_pageindex_tree')->where('object_id', $io)->count());
        Http::assertNothingSent();
    }

    public function test_an_ai_batch_skips_a_flagged_record_with_the_reason_and_finishes(): void
    {
        [$flagged] = $this->record('Batch flagged');
        [$other] = $this->record('Batch other');
        AiOptOutService::save($flagged, true, 'Community request', null);
        $batch = (int) DB::table('ahg_ai_batch')->insertGetId(['name' => 'ai1803', 'task_types' => json_encode(['summarize']), 'status' => 'running', 'total_items' => 2, 'max_concurrent' => 5, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([$flagged, $other] as $i => $id) {
            DB::table('ahg_ai_job')->insert(['batch_id' => $batch, 'object_id' => $id, 'task_type' => 'summarize', 'status' => 'pending', 'priority' => $i, 'created_at' => now(), 'updated_at' => now()]);
        }

        $res = $this->actingAs($this->admin)->postJson(route('admin.ai.batch.process', $batch))->assertOk();
        $this->assertSame(1, $res->json('skipped_no_ai'));
        $job = DB::table('ahg_ai_job')->where('batch_id', $batch)->where('object_id', $flagged)->first();
        $this->assertSame('skipped', $job->status);
        $this->assertStringContainsString('Community request', (string) $job->error_message);
        $this->assertNotSame('skipped', DB::table('ahg_ai_job')->where('batch_id', $batch)->where('object_id', $other)->value('status'));
        $this->assertSame('completed', DB::table('ahg_ai_batch')->where('id', $batch)->value('status'));
    }
}
