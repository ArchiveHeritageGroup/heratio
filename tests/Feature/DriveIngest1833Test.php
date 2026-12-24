<?php

/**
 * heratio#1833 - shared drive crawl, report, review and ingest.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgScan\Services\DriveCrawlService;
use AhgScan\Services\DriveIngestService;
use AhgScan\Services\DriveReportService;
use AhgScan\Services\DriveReviewService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriveIngest1833Test extends TestCase
{
    use DatabaseTransactions;

    private string $base;

    private string $root;

    private string $outside;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->base = sys_get_temp_dir().'/drive1833-'.bin2hex(random_bytes(5));
        $this->root = $this->base.'/share';
        $this->outside = $this->base.'/outside';
        $this->tag = bin2hex(random_bytes(6)); // keeps checksums unique to this run
        foreach (['share/Finance/2019', 'share/HR', 'outside/secret', 'uploads'] as $d) {
            mkdir($this->base.'/'.$d, 0775, true);
        }
        $this->write('Finance/2019/budget.txt', 'budget '.$this->tag);
        $this->write('Finance/2019/budget-copy.txt', 'budget '.$this->tag); // duplicate content
        $this->write('Finance/notes.csv', "a,b\n1,2 ".$this->tag);
        $this->write('HR/contacts.txt', 'Call jane.doe@example.com '.$this->tag);
        $this->write('HR/empty.txt', '');
        file_put_contents($this->outside.'/secret/passwords.txt', 'never read');
        symlink($this->outside.'/secret/passwords.txt', $this->root.'/HR/link-to-secret.txt');
        symlink($this->outside.'/secret', $this->root.'/linked-folder');
        touch($this->root.'/Finance/2019/budget.txt', strtotime('2010-03-01 10:00:00'));

        AhgSettingsService::set('drive_ingest_allowed_roots', $this->root, 'ingest');
        AhgSettingsService::set('drive_ingest_virus_scan', '0', 'ingest');
        config(['heratio.uploads_path' => $this->base.'/uploads']);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->base));
        parent::tearDown();
    }

    private function write(string $rel, string $content): void
    {
        file_put_contents($this->root.'/'.$rel, $content);
    }

    private function crawl(): int
    {
        $id = DriveCrawlService::start($this->root, 'Test share', null);
        DriveCrawlService::run($id);

        return $id;
    }

    private function items(int $crawlId)
    {
        return DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->orderBy('path')->get()->keyBy('path');
    }

    private function user(bool $admin): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'drv-'.$id, 'email' => uniqid('drv-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $admin ? AclGroup::ADMINISTRATOR_ID : 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_crawl_inventories_files_skips_links_and_resumes(): void
    {
        $id = $this->crawl();
        $items = $this->items($id);

        $this->assertSame(['Finance/2019/budget-copy.txt', 'Finance/2019/budget.txt', 'Finance/notes.csv', 'HR/contacts.txt', 'HR/empty.txt'], $items->keys()->all());
        $crawl = DB::table('ahg_drive_crawl')->find($id);
        $this->assertSame('complete', $crawl->status);
        $this->assertSame(5, (int) $crawl->files_seen);
        $this->assertSame(2, (int) $crawl->links_skipped, 'the file link and the folder link are both skipped');
        $this->assertSame(0, DB::table('ahg_drive_inventory')->where('crawl_id', $id)->where('path', 'like', '%secret%')->count());
        $b = $items['Finance/2019/budget.txt'];
        $this->assertSame('Finance/2019', $b->folder);
        $this->assertSame('Finance', $b->top_folder);
        $this->assertSame('txt', $b->extension);
        $this->assertSame(hash('sha256', 'budget '.$this->tag), $b->sha256);
        $this->assertSame('2010-03-01 10:00:00', $b->mtime);
        $this->assertSame('text/plain', $b->mime);
        $this->assertSame('pending', $b->decision);

        // Resume: a new file is added, nothing is inventoried twice.
        $this->write('HR/new.txt', 'new '.$this->tag);
        DriveCrawlService::run($id);
        $this->assertSame(6, DB::table('ahg_drive_inventory')->where('crawl_id', $id)->count());
        $this->assertSame(6, (int) DB::table('ahg_drive_crawl')->find($id)->files_seen);
    }

    public function test_roots_outside_the_allow_list_are_refused(): void
    {
        $this->expectExceptionMessageMatches('/not under an allowed root/');
        DriveCrawlService::start($this->outside, null, null);
    }

    public function test_a_path_climbing_out_of_an_allowed_root_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DriveCrawlService::assertAllowed($this->root.'/../outside');
    }

    public function test_command_refuses_a_root_outside_the_allow_list(): void
    {
        $this->artisan('ahg:drive-crawl', ['path' => $this->outside])->assertFailed();
        $this->artisan('ahg:drive-crawl', ['path' => $this->root, '--name' => 'Cmd'])->assertSuccessful();
        $this->assertSame(5, (int) DB::table('ahg_drive_crawl')->where('name', 'Cmd')->value('files_seen'));
    }

    public function test_report_counts_duplicates_empty_old_files_and_personal_information(): void
    {
        $id = $this->crawl();
        $r = DriveReportService::summary($id);

        $this->assertSame(5, (int) $r['totals']->files);
        $this->assertSame(1, (int) $r['duplicates']->sets);
        $this->assertSame(1, (int) $r['duplicates']->extra_files);
        $this->assertSame(['Finance/2019/budget-copy.txt', 'Finance/2019/budget.txt'], $r['duplicate_sets'][0]->paths);
        $this->assertSame(1, $r['empty']);
        $this->assertSame(1, $r['old'], 'the 2010 file is older than 7 years');

        $this->assertSame(4, DriveReportService::scanPii($id), 'four non-empty text files');
        $this->assertGreaterThan(0, (int) $this->items($id)['HR/contacts.txt']->pii_hits);
        $this->assertSame(0, (int) $this->items($id)['Finance/notes.csv']->pii_hits);
        $this->assertSame(0, DriveReportService::scanPii($id), 'already scanned files are not scanned again');

        $out = fopen('php://memory', 'w+');
        DriveReportService::csv($id, $out);
        rewind($out);
        $csv = stream_get_contents($out);
        $this->assertStringStartsWith('path,size,mtime', $csv);
        $this->assertStringContainsString('HR/contacts.txt', $csv);
    }

    public function test_bulk_review_by_folder_and_rule_is_recorded(): void
    {
        $id = $this->crawl();
        $n = DriveReviewService::apply($id, 'extension', '.csv', 'rejected', [], 7, null);
        $this->assertSame(1, $n);
        $n = DriveReviewService::apply($id, 'folder', 'Finance', 'accepted', ['proposed_parent_id' => 1, 'proposed_access' => 'draft'], 7, 'Finance records');
        $this->assertSame(3, $n, 'folder includes its sub-folders');
        DriveReviewService::apply($id, 'older_than', '7', 'rejected', [], 7, null);

        $items = $this->items($id);
        $this->assertSame('accepted', $items['Finance/notes.csv']->decision, 'the later folder decision overrode the extension rule');
        // budget.txt (2010) was then rejected by the age rule.
        $this->assertSame('rejected', $items['Finance/2019/budget.txt']->decision);
        $this->assertSame('rule', $items['Finance/2019/budget.txt']->proposal_source);
        $this->assertSame('accepted', $items['Finance/2019/budget-copy.txt']->decision);
        $this->assertSame('person', $items['Finance/2019/budget-copy.txt']->proposal_source);
        $this->assertSame('Finance records', $items['Finance/2019/budget-copy.txt']->proposal_reason);
        $this->assertSame(1, (int) $items['Finance/2019/budget-copy.txt']->proposed_parent_id);
        $this->assertSame('pending', $items['HR/contacts.txt']->decision);
        $log = DB::table('ahg_drive_decision')->where('crawl_id', $id)->orderBy('id')->get();
        $this->assertSame(['extension', 'folder', 'older_than'], $log->pluck('scope')->all());
        $this->assertSame([1, 3, 1], $log->pluck('items_affected')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(7, (int) $log[1]->user_id);
    }

    public function test_ingest_keeps_original_path_and_dates_skips_duplicates_and_does_not_repeat(): void
    {
        $id = $this->crawl();
        $this->assertSame(0, DriveIngestService::queue($id, null), 'nothing accepted yet');
        DriveReviewService::apply($id, 'folder', 'Finance/2019', 'accepted', [], null);
        try {
            DriveIngestService::queue($id, null);
            $this->fail('accepted files without a destination must not be queued');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('no destination', $e->getMessage());
        }
        DriveReviewService::apply($id, 'folder', 'Finance/2019', null, ['proposed_parent_id' => 1], null);
        $this->assertSame(2, DriveIngestService::queue($id, null));
        $counts = DriveIngestService::batch($id, 50);
        $this->assertSame(['ingested' => 1, 'duplicate' => 1, 'failed' => 0], $counts);

        $items = $this->items($id);
        $ingested = $items->firstWhere('status', 'ingested');
        $this->assertNotNull($ingested->io_id);
        $this->assertTrue(is_file($this->root.'/'.$ingested->path), 'the share file is copied, never moved');
        $this->assertSame(hash('sha256', 'budget '.$this->tag), DB::table('digital_object')->where('id', $ingested->do_id)->value('checksum'));
        $prop = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $ingested->io_id)->where('p.name', DriveIngestService::PROPERTY)->value('pi.value');
        $prov = json_decode((string) $prop, true);
        $this->assertSame($ingested->path, $prov['path']);
        $this->assertSame($ingested->mtime, $prov['modified']);
        $this->assertSame($this->root, $prov['root']);
        $event = DB::table('preservation_event')->where('information_object_id', $ingested->io_id)->where('event_type', 'ingestion')->first();
        $this->assertNotNull($event);
        $this->assertSame($ingested->path, json_decode($event->event_outcome_detail, true)['path']);
        $this->assertSame('duplicate', $items->firstWhere('status', 'duplicate')->status);

        // Run again: nothing new is queued or ingested.
        $ios = DB::table('information_object')->count();
        $this->assertSame(0, DriveIngestService::queue($id, null));
        $this->assertSame(['ingested' => 0, 'duplicate' => 0, 'failed' => 0], DriveIngestService::batch($id, 50));
        $this->assertSame($ios, DB::table('information_object')->count());
    }

    public function test_a_file_changed_after_the_crawl_is_not_ingested(): void
    {
        $id = $this->crawl();
        DriveReviewService::apply($id, 'prefix', 'HR/contacts', 'accepted', ['proposed_parent_id' => 1], null);
        DriveIngestService::queue($id, null);
        $this->write('HR/contacts.txt', 'changed '.$this->tag);
        $this->assertSame(['ingested' => 0, 'duplicate' => 0, 'failed' => 1], DriveIngestService::batch($id, 10));
        $this->assertStringContainsString('changed after the crawl', (string) $this->items($id)['HR/contacts.txt']->ingest_error);
    }

    public function test_screens_are_for_administrators_only(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->actingAs($this->user(false));
        $this->get('/admin/scan/drive')->assertStatus(403);
        $this->post('/admin/scan/drive', ['path' => $this->root])->assertStatus(403);
        $this->assertSame(0, DB::table('ahg_drive_crawl')->where('root_path', $this->root)->count());

        $this->actingAs($this->user(true));
        $this->get('/admin/scan/drive')->assertOk()->assertSee(__('Start crawl'));
        $this->post('/admin/scan/drive', ['path' => $this->outside])->assertSessionHasErrors('path');
        $this->post('/admin/scan/drive', ['path' => $this->root, 'name' => 'Screen'])->assertRedirect();
        $id = (int) DB::table('ahg_drive_crawl')->where('name', 'Screen')->value('id');
        $this->assertSame(5, (int) DB::table('ahg_drive_crawl')->find($id)->files_seen, 'the queued crawl ran (sync queue in tests)');
        $this->get("/admin/scan/drive/{$id}")->assertOk()->assertSee(__('Largest duplicate sets'));
        $this->get("/admin/scan/drive/{$id}/review")->assertOk()->assertSee('Finance/2019');
        $this->post("/admin/scan/drive/{$id}/review", ['scope' => 'prefix', 'decision' => 'accepted'])->assertSessionHasErrors('scope_value');
        $this->post("/admin/scan/drive/{$id}/review", ['scope' => 'folder', 'scope_value' => 'HR', 'parent_slug' => 'no-such-slug-'.$this->tag])->assertSessionHasErrors('parent_slug');
        $this->post("/admin/scan/drive/{$id}/review", ['scope' => 'extension', 'scope_value' => 'csv', 'decision' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $this->items($id)['Finance/notes.csv']->decision);
        $this->get("/admin/scan/drive/{$id}/csv")->assertOk();
        $this->getJson("/admin/scan/drive/{$id}/progress")->assertOk()->assertJsonPath('crawl_status', 'complete');
    }
}
