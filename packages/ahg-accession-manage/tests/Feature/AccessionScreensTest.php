<?php

/**
 * Heratio - The smaller accession screens: intake settings, numbering,
 * appraisal, attachments, checklist, containers, rights, deaccession, queue,
 * timeline, finalise, delete and the browse page. Each test posts what the
 * form posts, then reads the screen again.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio, licensed under the GNU AGPL v3 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Support\DropdownOptions;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccessionScreensTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        $this->tmp = sys_get_temp_dir().'/acc-'.uniqid();
        mkdir($this->tmp, 0777, true);
        config(['heratio.storage_path' => $this->tmp]);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'acs-'.$id, 'email' => uniqid('acs-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        parent::tearDown();
    }

    private function term(int $taxonomy, string $name): int
    {
        return (int) DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')->where('culture', 'en')
            ->where('taxonomy_id', $taxonomy)->where('name', $name)->value('term.id');
    }

    /** An accession made through the form: [id, slug, identifier]. */
    private function accession(array $extra = []): array
    {
        $identifier = 'QA-ACC-'.Str::random(8);
        $this->send('post', route('accession.store'), $extra + ['identifier' => $identifier, 'title' => "QA O'Brien papers", 'date' => '2026-03-04',
            'processing_status_id' => $this->term(65, 'Incomplete'), 'processing_priority_id' => $this->term(64, 'High')]);
        $id = (int) DB::table('accession')->where('identifier', $identifier)->value('id');

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $identifier];
    }

    private function send(string $method, string $url, array $data = [])
    {
        return $this->actingAs($this->admin)->{$method}($url, $data)->assertRedirect()->assertSessionHasNoErrors();
    }

    private function page(string $url): string
    {
        $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();
        $this->assertStringNotContainsString('&amp;#039;', $html, $url.' escapes text once');

        return $html;
    }

    private function selected(string $html, string $name): ?string
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $o = (new \DOMXPath($dom))->query('//select[@name="'.$name.'"]/option[@selected]')->item(0);

        return $o?->getAttribute('value');
    }

    public function test_record_page_and_dashboard_link_the_intake_screens(): void
    {
        [$id, $slug] = $this->accession();
        $show = $this->page(route('accession.show', $slug));
        foreach (['checklist', 'appraisal', 'valuation', 'attachments', 'timeline'] as $screen) {
            $this->assertStringContainsString('href="'.route('accession.'.$screen, $id).'"', $show, $screen.' is linked from the record');
        }
        $dashboard = $this->page(route('accession.dashboard'));
        foreach (['appraisal-templates', 'intake-config', 'numbering'] as $screen) {
            $this->assertStringContainsString('href="'.route('accession.'.$screen).'"', $dashboard, $screen.' is linked from the dashboard');
            $this->page(route('accession.'.$screen));
        }
    }

    public function test_intake_configuration_saves_shows_prefills_and_clears(): void
    {
        [$status, $priority] = [$this->term(65, 'In-Progress'), $this->term(64, 'Low')];
        $this->send('post', route('accession.intake-config-store'), ['default_status_id' => $status, 'default_priority_id' => $priority]);
        $html = $this->page(route('accession.intake-config'));
        $this->assertSame([(string) $status, (string) $priority], [$this->selected($html, 'default_status_id'), $this->selected($html, 'default_priority_id')]);
        $add = $this->page(route('accession.create'));
        $this->assertSame([(string) $status, (string) $priority], [$this->selected($add, 'processing_status_id'), $this->selected($add, 'processing_priority_id')], 'the add form starts with the defaults');
        $this->send('post', route('accession.intake-config-store'), ['default_status_id' => '', 'default_priority_id' => '']);
        $this->assertNull($this->selected($this->page(route('accession.intake-config')), 'default_status_id') ?: null);
        $this->actingAs($this->admin)->post(route('accession.intake-config-store'), ['default_status_id' => $priority])->assertSessionHasErrors('default_status_id');
    }

    public function test_numbering_mask_saves_and_drives_the_next_number(): void
    {
        $this->send('post', route('accession.numbering-store'), ['mask' => 'QA/{YYYY}/{###}']);
        $html = $this->page(route('accession.numbering'));
        $this->assertStringContainsString('value="QA/{YYYY}/{###}"', $html);
        $this->assertMatchesRegularExpression('#id="next-number">QA/'.date('Y').'/\d{3}<#', $html);
        $this->actingAs($this->admin)->post(route('accession.numbering-store'), ['mask' => 'no number'])->assertSessionHasErrors('mask');
    }

    public function test_appraisal_saves_every_field_and_shows_it(): void
    {
        [$id] = $this->accession();
        $this->send('post', route('accession.appraisal-store', $id), ['appraisal_type' => 'historical', 'significance' => 'exceptional', 'recommendation' => 'partial', 'notes' => "QA appraiser's note"]);
        $html = $this->page(route('accession.appraisal', $id));
        $this->assertSame(['historical', 'exceptional', 'partial'], array_map(fn ($n) => $this->selected($html, $n), ['appraisal_type', 'significance', 'recommendation']));
        $this->assertStringContainsString(e("QA appraiser's note"), $html);
        $this->actingAs($this->admin)->post(route('accession.appraisal-store', $id), ['appraisal_type' => 'made-up'])->assertSessionHasErrors('appraisal_type');
    }

    public function test_attachment_uploads_shows_downloads_and_refuses_unsafe_files(): void
    {
        [$id] = $this->accession();
        file_put_contents($this->tmp.'/deed.txt', str_repeat('QA deed ', 400));
        $this->send('post', route('accession.attachments-store', $id), ['file' => new UploadedFile($this->tmp.'/deed.txt', 'deed.txt', 'text/plain', null, true), 'category' => 'deed_of_gift', 'description' => "QA donor's deed"]);
        $row = DB::table('accession_attachment')->where('accession_id', $id)->first();
        $this->assertSame(3200, (int) $row->file_size);
        $html = $this->page(route('accession.attachments', $id));
        foreach (['deed.txt', e("QA donor's deed"), e(DropdownOptions::resolve('accession_attachment_category', [])['deed_of_gift'])] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->actingAs($this->admin)->get(route('accession.attachments-download', [$id, $row->id]))->assertOk()->assertDownload('deed.txt');
        [$other] = $this->accession();
        $this->actingAs($this->admin)->get(route('accession.attachments-download', [$other, $row->id]))->assertNotFound();
        file_put_contents($this->tmp.'/x.php', '<?php echo 1;');
        $this->actingAs($this->admin)->post(route('accession.attachments-store', $id), ['file' => new UploadedFile($this->tmp.'/x.php', 'x.php', 'text/plain', null, true)])->assertSessionHasErrors('file');
    }

    public function test_checklist_ticks_save_reload_and_clear(): void
    {
        DB::table('accession_intake_template')->delete();
        DB::table('accession_intake_template')->insert(['name' => 'QA', 'is_default' => 1, 'items' => json_encode([['label' => "QA donor's form"], ['label' => 'QA boxes counted']])]);
        [$id] = $this->accession();
        $url = route('accession.checklist', $id);
        $this->assertStringContainsString('value="t1"', $this->page($url));
        $this->send('post', route('accession.checklist-store', $id), ['items' => ['t1']]);
        $rows = DB::table('accession_intake_checklist')->where('accession_id', $id)->orderBy('id')->get();
        $this->assertSame([0, 1], $rows->pluck('is_completed')->map('intval')->all());
        $this->assertMatchesRegularExpression('/value="'.$rows[1]->id.'"\s+checked/', $this->page($url));
        $this->send('post', route('accession.checklist-store', $id));
        $this->assertDoesNotMatchRegularExpression('/name="items\[\]"[^>]*checked/', $this->page($url));
    }

    public function test_containers_list_and_barcode_lookup(): void
    {
        [$id] = $this->accession();
        foreach (['QA box A' => 'QA111', 'QA box B' => 'QA222'] as $label => $code) {
            DB::table('accession_container')->insert(['accession_id' => $id, 'label' => $label, 'barcode' => $code]);
        }
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'accession_allow_container_barcodes'], ['setting_value' => '1', 'setting_group' => 'accession']);
        $all = $this->page(route('accession.containers', $id));
        $this->assertStringContainsString('QA box A', $all);
        $one = $this->page(route('accession.containers', $id).'?barcode=QA222');
        $this->assertStringContainsString('QA box B', $one);
        $this->assertStringNotContainsString('QA box A', $one);
        $this->assertStringContainsString('value="QA222"', $one);
    }

    public function test_rights_save_show_and_remove(): void
    {
        [$id] = $this->accession();
        $this->send('post', route('accession.rights-store', $id), ['rights_basis' => 'donor', 'restriction_type' => 'restricted', 'rights_holder' => "QA O'Brien",
            'start_date' => '2026-01-01', 'end_date' => '2030-01-01', 'conditions' => 'QA conditions', 'notes' => 'QA notes', 'inherit_to_children' => '1']);
        $html = $this->page(route('accession.rights', $id));
        foreach ([e("QA O'Brien"), '2026-01-01', '2030-01-01', 'QA conditions', 'QA notes', 'fa-check text-success'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->actingAs($this->admin)->post(route('accession.rights-store', $id), ['rights_basis' => 'donor', 'restriction_type' => 'restricted', 'start_date' => '2030-01-01', 'end_date' => '2026-01-01'])->assertSessionHasErrors('end_date');
        $this->send('delete', route('accession.rights-destroy', [$id, DB::table('accession_rights')->where('accession_id', $id)->value('id')]));
        $this->assertStringNotContainsString('QA conditions', $this->page(route('accession.rights', $id)));
    }

    public function test_deaccession_saves_every_field_and_the_record_shows_it(): void
    {
        [$id, $slug] = $this->accession();
        $scope = (int) DB::table('term')->where('taxonomy_id', 66)->orderBy('id')->value('id');
        $this->send('post', route('accession.deaccession-store', $id), ['identifier' => 'QA-DE-1', 'date' => '2026-05-06', 'scope_id' => $scope, 'reason' => "QA owner's claim", 'extent' => 'QA one box', 'description' => 'QA returned']);
        $form = $this->page(route('accession.deaccession-create', $id));
        $record = $this->page(route('accession.show', $slug));
        foreach (['QA-DE-1', '2026-05-06', e("QA owner's claim"), 'QA one box', 'QA returned'] as $text) {
            $this->assertStringContainsString($text, $form);
            $this->assertStringContainsString($text, $record);
        }
        $this->actingAs($this->admin)->post(route('accession.deaccession-store', $id), ['scope_id' => 999999999])->assertSessionHasErrors('scope_id');
    }

    public function test_queues_list_open_accessions_and_their_detail_links_work(): void
    {
        [$id, $slug, $open] = $this->accession();
        [$none, , $noStatus] = $this->accession();
        DB::table('accession')->where('id', $none)->update(['processing_status_id' => null]);
        [, , $done] = $this->accession(['processing_status_id' => $this->term(65, 'Complete')]);
        $html = $this->page(route('accession.intake-queue'));
        $this->assertStringContainsString($open, $html);
        $this->assertStringContainsString($noStatus, $html, 'an accession without a status still needs intake');
        $this->assertStringNotContainsString($done, $html, 'a completed accession has left the queue');
        $this->assertStringContainsString(route('accession.queue-detail', $id), $this->page(route('accession.queue')));
        $detail = $this->page(route('accession.queue-detail', $id));
        $this->assertStringContainsString('Incomplete', $detail);
        foreach (['checklist', 'attachments', 'timeline'] as $p) {
            $this->assertStringContainsString(route('accession.'.$p, $id), $detail);
            $this->page(route('accession.'.$p, $id));
        }
        $this->assertStringContainsString(route('accession.show', $slug), $detail);
        foreach (['dashboard', 'valuation-report', 'appraisal-templates'] as $p) {
            $this->page(route('accession.'.$p));
        }
    }

    public function test_timeline_and_valuation_show_stored_rows(): void
    {
        [$id] = $this->accession();
        $this->send('post', route('accession.appraisal-store', $id), ['appraisal_type' => 'archival']);
        $this->assertStringContainsString('Appraised', $this->page(route('accession.timeline', $id)));
        DB::table('accession_valuation_history')->insert(['accession_id' => $id, 'valuation_type' => 'initial', 'monetary_value' => 1234.5, 'currency' => 'ZAR', 'valuation_date' => '2026-04-01', 'valuer' => "QA O'Valuer"]);
        $html = $this->page(route('accession.valuation', $id));
        $this->assertStringContainsString('1,234.50', $html);
        $this->assertStringContainsString(e("QA O'Valuer"), $html);
    }

    public function test_delete_removes_the_accession_and_everything_recorded_on_it(): void
    {
        [$id, $slug] = $this->accession();
        file_put_contents($this->tmp.'/a.txt', 'QA');
        $this->send('post', route('accession.attachments-store', $id), ['file' => new UploadedFile($this->tmp.'/a.txt', 'a.txt', 'text/plain', null, true)]);
        $this->send('post', route('accession.rights-store', $id), ['rights_basis' => 'donor', 'restriction_type' => 'restricted']);
        $this->send('post', route('accession.deaccession-store', $id), ['reason' => 'QA']);
        $de = (int) DB::table('deaccession')->where('accession_id', $id)->value('id');
        $this->assertStringContainsString(route('accession.show', $slug), $this->page(route('accession.confirmDelete', $slug)), 'Cancel goes back');
        $this->send('delete', route('accession.destroy', $slug));
        foreach (['accession_attachment', 'accession_rights', 'accession_timeline'] as $t) {
            $this->assertFalse(DB::table($t)->where('accession_id', $id)->exists(), $t);
        }
        $this->assertFalse(DB::table('object')->whereIn('id', [$id, $de])->exists());
        $this->assertDirectoryDoesNotExist($this->tmp.'/accession-attachments/'.$id);
        $this->actingAs($this->admin)->get(route('accession.show', $slug))->assertNotFound();
    }

    public function test_browse_search_sorts_row_links_and_csv(): void
    {
        $key = 'QAZ'.Str::random(6);
        [, $s1, $i1] = $this->accession(['title' => $key.' alpha', 'date' => '2026-02-02']);
        [, , $i2] = $this->accession(['title' => $key.' beta', 'date' => '2026-01-01']);
        $see = fn (array $q) => $this->page(route('accession.browse').'?'.http_build_query($q));
        $this->assertStringNotContainsString($i2, $see(['subquery' => $key.' alpha']));
        $before = fn (string $h, string $a, string $b) => $this->assertLessThan(strpos($h, $b), strpos($h, $a));
        $before($see(['subquery' => $key, 'sort' => 'alphabetic']), $i1, $i2);
        $before($see(['subquery' => $key, 'sort' => 'alphabetic', 'sortDir' => 'desc']), $i2, $i1);
        $before($see(['subquery' => $key, 'sort' => 'date', 'sortDir' => 'asc']), $i2, $i1);
        $ids = [$i1, $i2];
        sort($ids, SORT_FLAG_CASE | SORT_STRING);
        $before($see(['subquery' => $key, 'sort' => 'identifier', 'sortDir' => 'asc']), ...$ids);
        $this->assertStringContainsString(route('accession.show', $s1), $see(['subquery' => $key]));
        $csv = $this->actingAs($this->admin)->get(route('accession.export-csv'))->assertOk()->streamedContent();
        $this->assertStringContainsString($i1.',"'.$key.' alpha",2026-02-02,Incomplete,High', $csv);
    }

    public function test_finalise_and_create_description(): void
    {
        [$id, $slug, $identifier] = $this->accession();
        $this->actingAs($this->admin)->post(route('accession.finalise', $slug))->assertRedirect();
        $blocked = session('error');
        $this->assertTrue($blocked !== null || DB::table('accession_v2')->where('accession_id', $id)->value('status') === 'accepted', 'finalises, or says what is missing');
        $this->send('post', route('accession.create-io', $slug));
        $io = (int) DB::table('relation')->where('object_id', $id)->where('type_id', \AhgCore\Constants\TermId::RELATION_ACCESSION)->value('subject_id');
        $this->assertSame($identifier, DB::table('information_object')->where('id', $io)->value('identifier'));
    }
}
