<?php

/**
 * heratio#1833 item 3 - classifier proposals for a shared drive crawl.
 *
 * The AI gateway is faked with Http::fake: no live calls. Time is fixed inside
 * or outside the GPU window with Carbon::setTestNow.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgScan\Services\DriveClassifyService;
use AhgScan\Services\DriveCrawlService;
use AhgScan\Services\DriveIngestService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DriveClassify1833Test extends TestCase
{
    use DatabaseTransactions;

    private string $base;

    private string $root;

    private int $node;

    protected function setUp(): void
    {
        parent::setUp();
        $this->base = sys_get_temp_dir().'/drivecls1833-'.bin2hex(random_bytes(5));
        $this->root = $this->base.'/share';
        foreach (['share/Board/Minutes', 'share/Finance', 'uploads'] as $d) {
            mkdir($this->base.'/'.$d, 0775, true);
        }
        $tag = bin2hex(random_bytes(6));
        file_put_contents($this->root.'/Board/Minutes/2019-03.txt', "Minutes of the board meeting held on 3 March 2019 {$tag}");
        file_put_contents($this->root.'/Board/Minutes/2019-04.txt', "Minutes of the board meeting held on 4 April 2019 {$tag}");
        file_put_contents($this->root.'/Finance/invoice-77.txt', "Invoice 77 for cleaning services {$tag}");
        file_put_contents($this->root.'/Finance/letter.txt', "Dear supplier, thank you for your letter {$tag}");

        AhgSettingsService::set('drive_ingest_allowed_roots', $this->root, 'ingest');
        AhgSettingsService::set('drive_ingest_virus_scan', '0', 'ingest');
        AhgSettingsService::set('drive_classify_hours', '06:00-18:00', 'ingest');
        AhgSettingsService::set('drive_classify_timezone', 'Africa/Johannesburg', 'ingest');
        AhgSettingsService::set('drive_classify_max_files', '200', 'ingest');
        config(['heratio.uploads_path' => $this->base.'/uploads']);
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Africa/Johannesburg'));

        // A small file plan and one folder rule: board minutes are decided by the rule.
        DB::table('rm_classification_rule')->update(['is_active' => 0]);
        $this->node = (int) DB::table('rm_fileplan_node')->insertGetId(['code' => 'T-GOV-01', 'title' => 'Board governance', 'node_type' => 'series', 'lft' => 900001, 'rgt' => 900002, 'depth' => 0, 'created_by' => 1, 'created_at' => now()]);
        DB::table('rm_fileplan_node')->insert(['code' => 'T-FIN-02', 'title' => 'Accounts payable', 'node_type' => 'series', 'lft' => 900003, 'rgt' => 900004, 'depth' => 0, 'created_by' => 1, 'created_at' => now()]);
        DB::table('rm_classification_rule')->insert(['name' => 'Board minutes folder', 'rule_type' => 'folder_path', 'match_pattern' => '^/Board/Minutes',
            'fileplan_node_id' => $this->node, 'disposal_class_id' => null, 'priority' => 100, 'is_active' => 1, 'apply_on' => 'both', 'created_by' => 1, 'created_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        exec('rm -rf '.escapeshellarg($this->base));
        parent::tearDown();
    }

    private function crawl(): int
    {
        $id = DriveCrawlService::start($this->root, 'Classify share', null);
        DriveCrawlService::run($id);

        return $id;
    }

    /** Fake the gateway: one answer per file, keyed on a word in the path. */
    private function fakeGateway(): void
    {
        Http::fake(['*/ollama/api/generate' => function (Request $r) {
            $prompt = (string) ($r->data()['prompt'] ?? '');
            $answer = str_contains($prompt, 'invoice-77')
                ? ['record_type' => 'invoice', 'fileplan' => 'T-FIN-02', 'retention' => null, 'access' => 'draft', 'confidence' => 0.93, 'reason' => 'The name and text say invoice.']
                : ['record_type' => 'letter', 'fileplan' => 'NOT-A-CODE', 'access' => 'published', 'confidence' => 0.55, 'reason' => 'Starts with Dear supplier.'];

            return Http::response(['model' => 'qwen3:8b', 'response' => '<think>hm</think>'.json_encode($answer), 'prompt_eval_count' => 120, 'eval_count' => 30]);
        }]);
    }

    private function items(int $crawlId)
    {
        return DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->orderBy('path')->get()->keyBy('path');
    }

    private function generateCalls(): int
    {
        return count(Http::recorded(fn (Request $r) => str_contains($r->url(), '/ollama/api/generate')));
    }

    public function test_rules_decide_first_and_only_undecided_files_reach_the_gateway(): void
    {
        $this->fakeGateway();
        $id = $this->crawl();

        $counts = DriveClassifyService::run($id);

        $this->assertSame(2, $counts['rule'], 'both minutes files are decided by the folder rule');
        $this->assertSame(2, $counts['classified']);
        $this->assertSame(2, $counts['calls']);
        $this->assertSame(2, $this->generateCalls(), 'one gateway call per undecided file, none for rule hits');

        $items = $this->items($id);
        $m = $items['Board/Minutes/2019-03.txt'];
        $this->assertSame('rule', $m->classify_status);
        $this->assertSame('classifier', $m->proposal_source);
        $this->assertSame($this->node, (int) $m->proposed_fileplan_node_id);
        $this->assertSame('1.000', (string) $m->proposed_confidence);
        $this->assertStringContainsString('Board minutes folder', $m->proposal_reason);

        $inv = $items['Finance/invoice-77.txt'];
        $this->assertSame('classified', $inv->classify_status);
        $this->assertSame('invoice', $inv->proposed_record_type);
        $this->assertSame('T-FIN-02', DB::table('rm_fileplan_node')->where('id', $inv->proposed_fileplan_node_id)->value('code'));
        $this->assertSame('0.930', (string) $inv->proposed_confidence);
        $this->assertSame('draft', $inv->proposed_access);
        $this->assertSame('The name and text say invoice.', $inv->proposal_reason);

        $letter = $items['Finance/letter.txt'];
        $this->assertSame('letter', $letter->proposed_record_type);
        $this->assertNull($letter->proposed_fileplan_node_id, 'a file plan code not on the list is dropped');

        // Each call was recorded like other AI calls, so cost and energy pick it up.
        $this->assertGreaterThanOrEqual(2, DB::table('ahg_ai_call_cost')->where('service', 'llm')->where('called_at', '>=', now()->subMinute())->count());

        // The prompt carried the file's text, its path and the lists.
        $sent = Http::recorded(fn (Request $r) => str_contains((string) ($r->data()['prompt'] ?? ''), 'invoice-77'))->first()[0]->data()['prompt'];
        $this->assertStringContainsString('Invoice 77 for cleaning services', $sent);
        $this->assertStringContainsString('T-FIN-02 - Accounts payable', $sent);

        // A second run asks nothing again.
        $again = DriveClassifyService::run($id);
        $this->assertSame(0, array_sum($again));
        $this->assertSame(2, $this->generateCalls());
    }

    public function test_runs_in_batches_of_the_max_files_setting(): void
    {
        $this->fakeGateway();
        DB::table('rm_classification_rule')->update(['is_active' => 0]);
        AhgSettingsService::set('drive_classify_max_files', '3', 'ingest');
        $id = $this->crawl();

        $first = DriveClassifyService::run($id);
        $this->assertSame(3, $first['classified']);
        $this->assertSame(1, DriveClassifyService::remaining($id));
        $second = DriveClassifyService::run($id);
        $this->assertSame(1, $second['classified']);
        $this->assertSame(0, DriveClassifyService::remaining($id));
        $this->assertSame(4, $this->generateCalls());
    }

    public function test_night_window_is_refused_without_a_call(): void
    {
        $this->fakeGateway();
        $id = $this->crawl();
        Carbon::setTestNow(Carbon::parse('2026-12-24 19:30:00', 'Africa/Johannesburg'));

        try {
            DriveClassifyService::run($id);
            $this->fail('A night run must be refused.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('06:00-18:00 (Africa/Johannesburg)', $e->getMessage());
        }
        $this->assertSame(0, $this->generateCalls());

        $this->withoutMiddleware(VerifyCsrfToken::class)->actingAs($this->admin())
            ->post(route('scan.drive.classify', $id))->assertSessionHasErrors('classify');

        // The queued job does nothing at night either.
        (new \AhgScan\Jobs\DriveClassifyJob($id))->handle();
        $this->assertSame(0, $this->generateCalls());
        $this->assertSame(4, DriveClassifyService::remaining($id));
    }

    public function test_opt_out_on_the_destination_means_no_call(): void
    {
        if (! \AhgCore\Services\AiOptOutService::available()) {
            $this->markTestSkipped('AI opt-out (heratio#1803) not installed.');
        }
        $this->fakeGateway();
        DB::table('rm_classification_rule')->update(['is_active' => 0]);
        $id = $this->crawl();
        $repo = (int) DB::table('repository')->value('id');
        \AhgCore\Services\AiOptOutService::save($repo, true, 'Community material', null);
        DB::table('ahg_drive_inventory')->where('crawl_id', $id)->where('folder', 'Finance')->update(['proposed_repository_id' => $repo]);

        $counts = DriveClassifyService::run($id);

        $this->assertSame(2, $counts['skipped']);
        $this->assertSame(2, $this->generateCalls(), 'only the two Board files were asked about');
        $skipped = $this->items($id)['Finance/invoice-77.txt'];
        $this->assertSame('skipped', $skipped->classify_status);
        $this->assertNull($skipped->proposed_record_type);
        $this->assertNotSame('', (string) $skipped->proposal_reason);
    }

    public function test_bulk_accept_above_a_threshold_and_nothing_ingests_before_acceptance(): void
    {
        $this->fakeGateway();
        $id = $this->crawl();
        DriveClassifyService::run($id);

        // Proposals alone queue nothing for ingest.
        $this->assertSame(0, DriveIngestService::queue($id, null));
        $this->assertSame(0, DB::table('ahg_drive_inventory')->where('crawl_id', $id)->where('decision', 'accepted')->count());

        $admin = $this->admin();
        $this->withoutMiddleware(VerifyCsrfToken::class)->actingAs($admin)
            ->post(route('scan.drive.proposals.accept', $id), ['min' => 0.9])->assertSessionHas('notice');

        $items = $this->items($id);
        $this->assertSame('accepted', $items['Board/Minutes/2019-03.txt']->decision, 'rule hits are confidence 1');
        $this->assertSame('accepted', $items['Finance/invoice-77.txt']->decision);
        $this->assertSame('pending', $items['Finance/letter.txt']->decision, 'below the threshold stays pending');
        $log = DB::table('ahg_drive_decision')->where('crawl_id', $id)->where('scope', 'confidence')->first();
        $this->assertSame(3, (int) $log->items_affected);
        $this->assertSame((int) $admin->id, (int) $log->user_id);

        // Filter by type: only invoices.
        DB::table('ahg_drive_inventory')->where('crawl_id', $id)->update(['decision' => 'pending']);
        $this->assertSame(1, DriveClassifyService::acceptAbove($id, 0.5, 'invoice', null));

        // Validation.
        $this->withoutMiddleware(VerifyCsrfToken::class)->actingAs($admin)
            ->post(route('scan.drive.proposals.accept', $id), ['min' => 2])->assertSessionHasErrors('min');
    }

    public function test_screen_lists_proposals_with_filters_and_is_admin_only(): void
    {
        $this->fakeGateway();
        $id = $this->crawl();
        DriveClassifyService::run($id);

        $page = $this->actingAs($this->admin())->get(route('scan.drive.proposals', [$id, 'min' => 0.9]));
        $page->assertOk()->assertSee('Finance/invoice-77.txt')->assertSee('The name and text say invoice.')->assertDontSee('Finance/letter.txt');
        $this->actingAs($this->admin())->get(route('scan.drive.proposals', [$id, 'status' => 'rule']))
            ->assertOk()->assertSee('Board/Minutes/2019-04.txt')->assertDontSee('Finance/invoice-77.txt');
        $this->actingAs($this->admin())->get(route('scan.drive.show', $id))->assertOk()->assertSee(route('scan.drive.proposals', $id));

        $this->actingAs($this->staff())->get(route('scan.drive.proposals', $id))->assertForbidden();
        $this->withoutMiddleware(VerifyCsrfToken::class)->actingAs($this->staff())->post(route('scan.drive.classify', $id))->assertForbidden();
    }

    public function test_without_a_file_plan_only_type_and_access_are_asked_for(): void
    {
        $this->fakeGateway();
        $id = $this->crawl();
        DB::table('rm_classification_rule')->update(['is_active' => 0]);
        DB::table('rm_fileplan_node')->delete();

        DriveClassifyService::run($id);

        $prompt = Http::recorded()[0][0]->data()['prompt'];
        $this->assertStringNotContainsString('FILE PLAN:', $prompt);
        $this->assertStringNotContainsString('RETENTION CLASSES:', $prompt);
        $this->actingAs($this->admin())->get(route('scan.drive.proposals', $id))->assertOk()->assertSee('No file plan is set up');
    }

    private function admin(): User
    {
        return $this->user(AclGroup::ADMINISTRATOR_ID);
    }

    private function staff(): User
    {
        return $this->user(99);
    }

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dcl-'.$id, 'email' => uniqid('dcl-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }
}
