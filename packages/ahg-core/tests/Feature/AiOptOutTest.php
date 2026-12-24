<?php

/**
 * Heratio - "No AI processing" on a record or repository (heratio#1803).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Services\AiOptOutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiOptOutTest extends TestCase
{
    use \Tests\Concerns\MintsApiAdmin;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable(AiOptOutService::TABLE)) {
            (require base_path('database/migrations/2026_12_17_090000_create_ahg_ai_optout_table.php'))->up();
        }
        AiOptOutService::flush();
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** A record with a slug; $parent nests it inside another (lft/rgt within the parent's range). */
    private function record(?array $parent = null, ?int $repositoryId = null): array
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
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ai-optout-test-'.$id]);

        return [$id, $lft];
    }

    public function test_a_flag_covers_the_record_everything_below_it_and_its_files_but_not_its_neighbours(): void
    {
        $fonds = $this->record();
        $child = $this->record($fonds);
        $other = $this->record();
        $do = $this->obj('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $do, 'object_id' => $child[0], 'usage_id' => 140, 'name' => 'x.jpg', 'path' => '/uploads/t/']);

        AiOptOutService::save($fonds[0], true, 'Community request', null);

        $this->assertTrue(AiOptOutService::isExcluded($fonds[0]));
        $this->assertTrue(AiOptOutService::isExcluded($child[0]));
        $this->assertTrue(AiOptOutService::isExcluded($do));
        $this->assertFalse(AiOptOutService::isExcluded($other[0]));
        $this->assertStringContainsString('Community request', AiOptOutService::message($child[0]));

        AiOptOutService::save($fonds[0], false, null, null);
        $this->assertFalse(AiOptOutService::isExcluded($child[0]));
    }

    public function test_a_repository_flag_covers_every_record_it_holds(): void
    {
        $repo = $this->obj('QubitRepository');
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        $fonds = $this->record(null, $repo);
        $child = $this->record($fonds);

        AiOptOutService::save($repo, true, null, null);

        $this->assertTrue(AiOptOutService::isExcluded($child[0]));
    }

    public function test_the_per_record_ai_tools_refuse_a_flagged_record(): void
    {
        $admin = \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);
        [$io] = $this->record();
        AiOptOutService::save($io, true, null, null);

        $this->actingAs($admin)->getJson(route('admin.ai.summarize.object', $io))
            ->assertStatus(403)->assertJson(['fence' => 'ai_optout']);
        $this->actingAs($admin)->post(route('admin.ai.document-fields.extract', 'ai-optout-test-'.$io))
            ->assertRedirect()->assertSessionHas('error', AiOptOutService::message($io));
    }

    public function test_queued_ai_work_on_a_flagged_record_is_dropped(): void
    {
        [$io] = $this->record();
        [$open] = $this->record();
        AiOptOutService::save($io, true, null, null);

        $job = fn (int $id) => new SyncJob($this->app, json_encode([
            'displayName' => \AhgAiServices\Jobs\IngestAiStepJob::class,
            'data' => ['command' => serialize(new \AhgAiServices\Jobs\IngestAiStepJob('summarize', $id))],
        ]), 'sync', 'default');

        $flagged = $job($io);
        event(new JobProcessing('sync', $flagged));
        $this->assertTrue($flagged->isDeleted());

        $allowed = $job($open);
        event(new JobProcessing('sync', $allowed));
        $this->assertFalse($allowed->isDeleted());
    }

    public function test_an_ai_command_for_a_flagged_record_refuses(): void
    {
        [$io] = $this->record();
        AiOptOutService::save($io, true, null, null);

        // The artisan binary routes command events this way; Artisan::call alone does not.
        $this->app[\Illuminate\Contracts\Console\Kernel::class]->rerouteSymfonyCommandEvents();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(AiOptOutService::MESSAGE);
        Artisan::call('ahg:ai-summarize', ['--object' => $io, '--dry-run' => true]);
    }

    public function test_a_flagged_record_is_not_machine_translated(): void
    {
        [$io] = $this->record();
        AiOptOutService::save($io, true, null, null);
        // Staff may translate unpublished records; the flag still stops it.
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id));

        $out = app(\AhgCore\Services\MultilingualRecordService::class)->translate($io, 'fr');

        $this->assertSame([], $out['fields']);
        $this->assertSame(AiOptOutService::MESSAGE, $out['notice']);
    }

    public function test_staff_add_and_remove_a_flag_on_the_list_page(): void
    {
        $admin = \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);
        [$io] = $this->record();

        $this->actingAs($admin)->post(route('ai-optout.store'), ['target' => 'ai-optout-test-'.$io, 'reason' => 'Depositor agreement'])
            ->assertRedirect(route('ai-optout.index'));
        $this->assertTrue(AiOptOutService::isExcluded($io));
        $this->actingAs($admin)->get(route('ai-optout.index'))->assertOk()->assertSee('Depositor agreement');

        $this->actingAs($admin)->post(route('ai-optout.destroy', $io))->assertRedirect(route('ai-optout.index'));
        AiOptOutService::flush();
        $this->assertFalse(AiOptOutService::isExcluded($io));

        $this->actingAs($admin)->post(route('ai-optout.store'), ['target' => 'no-such-record-xyz'])
            ->assertSessionHasErrors('target');
    }

    public function test_a_bulk_ai_run_skips_a_flagged_record_and_keeps_the_rest(): void
    {
        $repo = $this->obj('QubitRepository');
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        [$flagged] = $this->record(null, $repo);
        [$open] = $this->record(null, $repo);
        AiOptOutService::save($flagged, true, null, null);

        Artisan::call('ahg:ai-suggest-description', ['--repository' => $repo, '--dry-run' => true, '--limit' => 0]);
        $out = Artisan::output();

        $this->assertStringContainsString("object {$open}:", $out);
        $this->assertStringNotContainsString("object {$flagged}:", $out);
    }

    public function test_a_record_without_tree_positions_is_checked_without_error(): void
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en']);
        AiOptOutService::save($id, true, null, null);

        $this->assertTrue(AiOptOutService::isExcluded($id));
    }

    public function test_the_ai_usage_report_counts_flagged_records_and_repositories(): void
    {
        if (! \Illuminate\Support\Facades\Route::has('reports.ai-usage')) {
            $this->markTestSkipped('AI usage report route not registered');
        }
        DB::table(AiOptOutService::TABLE)->delete();
        $repo = $this->obj('QubitRepository');
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        [$a] = $this->record();
        [$b] = $this->record();
        foreach ([$repo, $a, $b] as $id) {
            AiOptOutService::save($id, true, null, null);
        }
        $admin = \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);

        $this->actingAs($admin)->get(route('reports.ai-usage'))->assertOk()
            ->assertSee('Kept out of AI processing')
            ->assertSeeInOrder(['2', 'records or collections flagged', '1', 'repositories flagged'], false);
        $this->actingAs($admin)->get('/')->assertOk()->assertSee(route('ai-optout.index'), false);
    }
}
