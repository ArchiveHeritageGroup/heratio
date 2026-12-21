<?php

/**
 * ExtendedRightsTickTest - QA tick list 10 (extended rights): each form saves,
 * shows, changes, keeps and clears every field it offers; the lists filter;
 * the exports match the screens; and rights follow their record: who may not
 * read or change the record may not read or change its rights.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

class ExtendedRightsTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->admin = $this->user(100);
    }

    private function user(?int $group): User
    {
        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'ert-'.$uid, 'email' => 'ert-'.$uid.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => $group]);
        }
        Cache::forget("acl_groups_{$uid}");

        return User::findOrFail($uid);
    }

    /** @return array{0:int,1:string} */
    private function record(string $title = 'ERT record', bool $published = true, int $parent = 1): array
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => $parent, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => $title.' '.$io]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'ert-'.$io]);
        DB::table('status')->insert(['id' => DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]), 'object_id' => $io, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return [$io, 'ert-'.$io];
    }

    private function embargo(int $io, array $over = []): int
    {
        return (int) DB::table('embargo')->insertGetId($over + [
            'object_id' => $io, 'embargo_type' => 'full', 'reason' => 'donor_restriction', 'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(), 'status' => 'active', 'is_active' => 1, 'is_perpetual' => 0, 'auto_release' => 1,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function cols(string $table, int $id, array $cols): array
    {
        return array_map('strval', (array) DB::table($table)->where('id', $id)->first($cols));
    }

    // ---- embargoes (ext-rights-admin) ------------------------------------

    public function test_admin_embargo_form_saves_keeps_changes_and_clears_every_field(): void
    {
        [$io] = $this->record();
        $this->actingAs($this->admin);
        $form = $this->formFromHtml($this->get('/ext-rights-admin/embargoes/new')->assertOk()->getContent(), 'embargoes/new');
        $post = ['object_id' => $io, 'start_date' => '2025-01-02', 'end_date' => '2099-01-02', 'review_date' => '2098-01-02',
            'review_interval_months' => 6, 'notify_before_days' => 14, 'notify_emails' => 'a@example.test, b@example.test'] + $form['fields'];
        $this->post('/ext-rights-admin/embargoes/new', $post)->assertSessionHasNoErrors()->assertRedirect();
        $id = (int) DB::table('embargo')->where('object_id', $io)->value('id');

        $cols = ['embargo_type', 'reason', 'start_date', 'end_date', 'auto_release', 'review_date', 'review_interval_months', 'notify_days_before', 'public_message', 'notes', 'status'];
        $saved = $this->cols('embargo', $id, $cols);
        $this->assertSame([$post['embargo_type'], $post['reason'], '2025-01-02', '2099-01-02', '1', '2098-01-02', '6', '14', 'QA reason_note', 'QA internal_note', 'active'], array_values($saved));
        $this->assertSame(['a@example.test', 'b@example.test'], json_decode(DB::table('embargo')->where('id', $id)->value('notify_emails'), true));

        // U2: saving the form as it stands changes nothing.
        $url = "/ext-rights-admin/embargoes/{$id}/edit";
        $asIs = $this->formFromHtml($this->get($url)->assertOk()->getContent(), "embargoes/{$id}/edit", asRendered: true)['fields'];
        $this->post($url, array_filter($asIs, fn ($v) => $v !== null))->assertSessionHasNoErrors();
        $this->assertSame($saved, $this->cols('embargo', $id, $cols));

        // D: cleared fields are stored empty, the unticked box off.
        $this->post($url, ['object_id' => $io, 'embargo_type' => 'metadata_only', 'reason' => 'legal', 'start_date' => '2025-02-02',
            'end_date' => '', 'review_date' => '', 'notify_emails' => '', 'reason_note' => '', 'internal_note' => ''])->assertSessionHasNoErrors();
        $row = DB::table('embargo')->where('id', $id)->first();
        $this->assertSame(['metadata_only', 'legal', '2025-02-02', null, 0, null, null, 1], [$row->embargo_type, $row->reason, $row->start_date, $row->end_date, (int) $row->auto_release, $row->review_date, $row->public_message ?: null, (int) $row->is_perpetual]);
        $this->get($url)->assertSee('History')->assertSee('Created');
    }

    public function test_admin_embargo_form_refuses_bad_input(): void
    {
        [$io] = $this->record();
        $ok = ['object_id' => $io, 'embargo_type' => 'full', 'reason' => 'legal', 'start_date' => '2025-01-02'];
        $this->actingAs($this->admin);
        foreach ([['object_id' => 999999999], ['object_id' => 1], ['embargo_type' => 'nope'], ['reason' => 'nope'], ['end_date' => '2024-01-01'], ['notify_emails' => 'not-an-email']] as $bad) {
            $this->post('/ext-rights-admin/embargoes/new', $bad + $ok)->assertSessionHasErrors(array_key_first($bad));
        }
        $this->assertSame(0, DB::table('embargo')->where('object_id', $io)->count());
        $this->post('/ext-rights-admin/embargoes/new', $ok)->assertSessionHasNoErrors();
        $this->post('/ext-rights-admin/embargoes/new', $ok)->assertSessionHasErrors('object_id'); // no second one beside it
    }

    public function test_embargo_lists_filter_and_lift_and_extend_work(): void
    {
        $ids = [];
        foreach (['active' => [], 'pending' => ['status' => 'pending', 'start_date' => now()->addDays(3)->toDateString()],
            'lifted' => ['status' => 'lifted', 'is_active' => 0], 'expired' => ['status' => 'expired', 'is_active' => 0]] as $status => $over) {
            [$io] = $this->record("ERT {$status}");
            $ids[$status] = [$io, $this->embargo($io, $over)];
        }
        $this->actingAs($this->admin);
        foreach ($ids as $status => [$io]) {
            $seen = app(\AhgExtendedRights\Services\ExtendedRightsService::class)->getActiveEmbargoes($status)->pluck('object_id')->all();
            $this->assertContains($io, $seen, $status);
            foreach ($ids as $other => [$otherIo]) {
                if ($other !== $status) {
                    $this->assertNotContains($otherIo, $seen, "{$other} listed as {$status}");
                }
            }
            $this->get('/ext-rights-admin/embargoes?status='.$status)->assertOk();
        }

        $id = $ids['active'][1];
        $new = now()->addDays(40)->toDateString();
        $this->post("/ext-rights-admin/embargoes/{$id}/extend", ['new_end_date' => $new, 'extend_reason' => 'QA more time'])->assertSessionHas('success');
        $this->assertSame($new, DB::table('embargo')->where('id', $id)->value('end_date'));
        $this->post("/ext-rights-admin/embargoes/{$id}/lift", ['lift_reason' => 'QA lifted'])->assertSessionHas('success');
        $this->assertSame(['lifted', 'QA lifted', '0'], array_values($this->cols('embargo', $id, ['status', 'lift_reason', 'is_active'])));
        $this->post("/ext-rights-admin/embargoes/{$id}/lift", ['lift_reason' => 'again'])->assertSessionHas('error');
        $this->post("/ext-rights-admin/embargoes/{$id}/extend", ['new_end_date' => $new])->assertSessionHas('error');
        $this->assertSame(['lifted', 'QA lifted'], array_values($this->cols('embargo', $id, ['status', 'lift_reason'])));
        $this->get("/embargo/{$id}")->assertOk()->assertSee('QA lifted')->assertSee('QA more time');
    }

    public function test_process_expired_runs_on_a_button_only(): void
    {
        [$io] = $this->record();
        $id = $this->embargo($io, ['end_date' => now()->subDays(2)->toDateString(), 'start_date' => now()->subDays(9)->toDateString()]);
        $this->actingAs($this->admin);
        $this->get('/ext-rights-admin/embargoes/process-expired');
        $this->assertSame('active', DB::table('embargo')->where('id', $id)->value('status'));
        $this->get('/ext-rights-admin')->assertOk()->assertSee('process-expired');
        $this->post('/ext-rights-admin/embargoes/process-expired')->assertSessionHas('success');
        $this->assertSame(['expired', '0'], array_values($this->cols('embargo', $id, ['status', 'is_active'])));
    }

    public function test_expiring_page_lists_lifts_and_extends(): void
    {
        [$io] = $this->record('ERT expiring');
        $id = $this->embargo($io);
        $this->actingAs($this->admin);
        $html = $this->get('/ext-rights-admin/expiring?days=30')->assertOk()->assertSee('ERT expiring '.$io)->getContent();
        $this->get('/ext-rights-admin/expiring?days=7')->assertOk()->assertDontSee('ERT expiring '.$io);
        $extend = $this->formFromHtml($html, "embargoes/{$id}/extend", asRendered: true);
        $this->post($extend['action'], $extend['fields'])->assertSessionHas('success');
        $this->assertSame(now()->addDays(40)->toDateString(), DB::table('embargo')->where('id', $id)->value('end_date'));
    }

    public function test_scheduled_run_reminds_staff_once_and_never_the_donor(): void
    {
        Mail::fake();
        config(['mail.default' => 'array']);
        $sent = [];
        $this->instance(\AhgExtendedRights\Services\EmbargoNotificationService::class, new class($sent) extends \AhgExtendedRights\Services\EmbargoNotificationService
        {
            public function __construct(public array &$sent)
            {
                parent::__construct();
            }

            public function sendEmail(array $recipients, string $subject, string $body): bool
            {
                $this->sent[] = $recipients;

                return true;
            }
        });
        [$io] = $this->record();
        $id = $this->embargo($io, ['notify_on_expiry' => 1, 'notify_days_before' => 30, 'notify_emails' => json_encode(['ert-desk@example.test'])]);
        [$quiet] = $this->record();
        $off = $this->embargo($quiet, ['notify_on_expiry' => 0, 'notify_days_before' => 30, 'notify_emails' => json_encode(['ert-off@example.test'])]);

        $this->artisan('ahg:embargo-process', ['--notify-only' => true])->assertSuccessful();
        $this->artisan('ahg:embargo-process', ['--notify-only' => true])->assertSuccessful();
        $mine = array_values(array_filter($sent, fn ($r) => in_array('ert-desk@example.test', $r, true)));
        $this->assertCount(1, $mine);
        $this->assertEqualsCanonicalizing(['ert-desk@example.test', $this->admin->email], $mine[0]);
        $this->assertEmpty(array_filter($sent, fn ($r) => in_array('ert-off@example.test', $r, true)));
        $this->assertSame(1, DB::table('embargo_notification_log')->where('embargo_id', $id)->count());
        $this->assertSame(0, DB::table('embargo_notification_log')->where('embargo_id', $off)->count());
    }

    // ---- orphan works ----------------------------------------------------

    public function test_orphan_work_form_steps_and_completion(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->admin);
        $form = $this->formFromHtml($html = $this->get('/ext-rights-admin/orphan-works/new')->assertOk()->getContent(), 'orphan-works/new');
        $this->assertStringNotContainsString('"ZA"', $html);
        $this->post('/ext-rights-admin/orphan-works/new', ['object_id' => $io, 'search_jurisdiction' => 'NL', 'search_started_date' => '2025-03-04'] + $form['fields'])->assertSessionHasNoErrors();
        $id = (int) DB::table('rights_orphan_work')->where('object_id', $io)->value('id');
        $cols = ['work_type', 'search_jurisdiction', 'search_started_date', 'proposed_fee', 'intended_use', 'contact_response', 'status'];
        $saved = $this->cols('rights_orphan_work', $id, $cols);
        $this->assertSame([$form['fields']['work_type'], 'NL', '2025-03-04', '123.45', 'QA intended_use', 'QA contact_response', 'in_progress'], array_values($saved));
        $this->assertSame('QA notes', DB::table('rights_orphan_work_i18n')->where('id', $id)->value('notes'));

        $url = "/ext-rights-admin/orphan-works/{$id}/edit";
        $page = $this->get($url)->assertOk()->assertSee('addStepModal')->getContent();
        $this->post($url, $this->formFromHtml($page, "orphan-works/{$id}/edit", asRendered: true)['fields'])->assertSessionHasNoErrors();
        $this->assertSame($saved, $this->cols('rights_orphan_work', $id, $cols));

        // A search step, from the pop-up form on the page.
        $step = $this->formFromHtml($page, "orphan-works/{$id}/search-step");
        $this->post($step['action'], $step['fields'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $row = DB::table('rights_orphan_search_step')->where('orphan_work_id', $id)->first();
        $this->assertSame(['QA source_name', 'https://example.test/source_url', '2025-03-15', 'QA search_terms', 1, 'QA results_description'],
            [$row->source_name, $row->source_url, $row->search_date, $row->search_terms, (int) $row->results_found, $row->results_description]);
        $this->assertSame($step['fields']['source_type'], $row->source_type);
        $this->get($url)->assertSee('QA source_name')->assertSee('QA search_terms')->assertSee('QA results_description');
        $this->post($step['action'], ['source_type' => 'nope'] + $step['fields'])->assertSessionHasErrors('source_type');
        $this->post($step['action'], ['source_url' => 'javascript:alert(1)'] + $step['fields'])->assertSessionHasErrors('source_url');

        // Cleared fields are stored empty.
        $this->post($url, ['object_id' => $io, 'work_type' => $saved['work_type'], 'search_jurisdiction' => '', 'proposed_fee' => '', 'intended_use' => '', 'contact_response' => '', 'notes' => ''])->assertSessionHasNoErrors();
        $this->assertSame([null, null, null, null], array_values((array) DB::table('rights_orphan_work')->where('id', $id)->first(['search_jurisdiction', 'proposed_fee', 'intended_use', 'contact_response'])));

        // Completion is a button, not a link, and happens once.
        $this->get("/ext-rights-admin/orphan-works/{$id}/complete");
        $this->assertSame('in_progress', DB::table('rights_orphan_work')->where('id', $id)->value('status'));
        $this->get('/ext-rights-admin/orphan-works?status=in_progress')->assertOk()->assertSee($slug);
        $this->post("/ext-rights-admin/orphan-works/{$id}/complete", ['rights_holder_found' => 1])->assertSessionHas('success');
        $this->assertSame('rights_holder_found', DB::table('rights_orphan_work')->where('id', $id)->value('status'));
        $this->post("/ext-rights-admin/orphan-works/{$id}/complete")->assertSessionHas('error');
        $this->get('/ext-rights-admin/orphan-works?status=rights_holder_found')->assertSee($slug);
        $this->get('/ext-rights-admin/orphan-works?status=in_progress')->assertDontSee($slug);
        $this->get("/{$slug}/ext-rights/orphan-work")->assertOk()->assertDontSee('>rights_holder_found<', false);

        foreach ([['object_id' => 999999999], ['work_type' => 'nope'], ['proposed_fee' => '-1']] as $bad) {
            $this->post('/ext-rights-admin/orphan-works/new', $bad + ['object_id' => $io, 'work_type' => $saved['work_type']])->assertSessionHasErrors(array_key_first($bad));
        }
    }

    // ---- TK labels -------------------------------------------------------

    public function test_tk_label_assign_and_remove_from_both_screens(): void
    {
        [$io, $slug] = $this->record('ERT label');
        $this->actingAs($this->admin);
        $form = $this->formFromHtml($this->get('/ext-rights-admin/tk-labels')->assertOk()->getContent(), 'tk-labels/assign');
        $this->post($form['action'], ['object_id' => $io] + $form['fields'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $row = DB::table('icip_tk_label')->where('information_object_id', $io)->first();
        $this->assertSame('QA community_name - QA community_contact - QA custom_text', $row->notes);
        $html = $this->get('/ext-rights-admin/tk-labels')->assertSee('ERT label '.$io)->assertSee('QA community_name')->assertDontSee('<th>Verified</th>', false)->getContent();
        $this->assertStringContainsString('name="label_id" value="'.$row->label_type_id.'"', $html);
        $this->post('/ext-rights-admin/tk-labels/remove', ['object_id' => $io, 'label_id' => $row->label_type_id])->assertSessionHas('success');
        $this->assertSame(0, DB::table('icip_tk_label')->where('information_object_id', $io)->count());

        $form = $this->formFromHtml($this->get("/{$slug}/ext-rights/tk-labels")->assertOk()->getContent(), 'tk-labels/assign');
        $this->post($form['action'], $form['fields'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('QA community_name - QA community_contact - QA provenance_statement - QA cultural_note', DB::table('icip_tk_label')->where('information_object_id', $io)->value('notes'));
        $this->post($form['action'], ['tk_label_id' => 999999])->assertSessionHasErrors('tk_label_id');
        $this->post('/ext-rights-admin/tk-labels/assign', ['object_id' => 999999999, 'tk_label_id' => $form['fields']['tk_label_id']])->assertSessionHasErrors('object_id');
    }

    // ---- reports, browse, exports ----------------------------------------

    /** @return array<int, array<int,string>> */
    private function csv(string $url): array
    {
        $body = $this->get($url)->assertOk()->streamedContent();

        return array_map(fn ($l) => str_getcsv($l), array_filter(explode("\n", trim(substr($body, 3)))));
    }

    public function test_reports_show_the_same_columns_as_their_csv(): void
    {
        [$io] = $this->record('=ERT report');
        $this->embargo($io);
        DB::table('rights_orphan_work')->insert(['object_id' => $io, 'work_type' => 'photograph', 'status' => 'in_progress', 'search_started_date' => '2025-01-01']);
        DB::table('icip_tk_label')->insert(['information_object_id' => $io, 'label_type_id' => DB::table('icip_tk_label_type')->value('id'), 'created_at' => now()]);
        $this->actingAs($this->admin);
        foreach (['embargoes', 'orphan_works', 'tk_labels'] as $type) {
            $html = $this->get('/ext-rights-admin/report?type='.$type)->assertOk()->assertSee('ERT report '.$io)->getContent();
            $rows = $this->csv('/ext-rights-admin/report?type='.$type.'&export=csv');
            preg_match_all('/<th>([^<]*)<\/th>/', $html, $m);
            $this->assertSame($rows[0], array_map('html_entity_decode', $m[1]), $type);
            $this->assertNotEmpty($line = array_values(array_filter($rows, fn ($r) => $r[0] === "'=ERT report {$io}")), $type);
            $this->assertCount(count($rows[0]), $line[0]);
        }
        $this->get('/ext-rights-admin/report')->assertOk()->assertSee('Records without rights');
    }

    public function test_browse_filters_and_exports_carry_every_kind(): void
    {
        [$io, $slug] = $this->record('ERT export');
        $st = DB::table('rights_statement')->first();
        $cc = DB::table('rights_cc_license')->first();
        DB::table('rights_record')->insert([
            ['object_id' => $io, 'basis' => 'copyright', 'rights_statement_id' => $st->id, 'cc_license_id' => null, 'start_date' => '2020-01-01'],
            ['object_id' => $io, 'basis' => 'license', 'rights_statement_id' => null, 'cc_license_id' => $cc->id, 'start_date' => null],
        ]);
        $this->embargo($io);
        $type = DB::table('icip_tk_label_type')->first();
        DB::table('icip_tk_label')->insert(['information_object_id' => $io, 'label_type_id' => $type->id, 'created_at' => now()]);
        $this->actingAs($this->admin);

        $want = ['rights_statement' => $st->code, 'cc_license' => $cc->code, 'tk_label' => $type->name, 'embargo' => 'Embargo'];
        foreach ($want as $kind => $text) {
            $this->get('/ext-rights-admin/browse?type='.$kind.'&q='.$io)->assertOk()->assertSee('ERT export '.$io)->assertSee($text);
            $mine = array_values(array_filter($this->csv('/ext-rights-admin/export/csv?format=csv&type='.$kind), fn ($r) => $r[0] === (string) $io));
            $this->assertCount(1, $mine, $kind);
            $this->assertStringContainsString($text, implode(' ', $mine[0]), $kind);
        }
        $all = $this->csv('/ext-rights-admin/export/csv?format=csv&type=all');
        $this->assertCount(4, array_filter($all, fn ($r) => $r[0] === (string) $io));
        $this->get('/ext-rights-admin/browse?q=zzz-nothing-zzz')->assertOk()->assertSee('No rights records found');

        foreach (['/ext-rights-admin/export/csv?format=json-ld&object_id='.$io, '/extended-rights/export?format=json-ld&id='.$io] as $url) {
            $this->assertStringContainsString($slug, $this->get($url)->assertOk()->assertHeader('content-disposition')->getContent());
        }
        $ld = $this->get('/ext-rights-admin/export/jsonld')->assertOk()->json();
        $this->assertCount(4, collect($ld['hasPart'])->firstWhere('identifier', (string) $io)['usageInfo']);
        $picked = $this->csv('/extended-rights/export?format=csv&ids[]='.$io);
        $this->assertCount(5, $picked);
        $this->get('/extended-rights/export')->assertOk()->assertSee('Export as CSV');
    }

    public function test_second_set_of_admin_screens_redirects_to_the_first(): void
    {
        $this->actingAs($this->admin);
        foreach (['', '/embargoes', '/orphan-works', '/report', '/statements', '/tk-labels', '/embargoes/5/edit', '/orphan-works/5/edit'] as $path) {
            $this->get('/rights-admin'.$path)->assertRedirect('/ext-rights-admin'.$path);
        }
    }

    public function test_admin_pages_open(): void
    {
        $this->actingAs($this->admin);
        foreach (['/ext-rights-admin', '/ext-rights-admin/statements', '/ext-rights-admin/batch', '/ext-rights-admin/export', '/admin/rights/export',
            '/extended-rights', '/extended-rights/dashboard', '/extended-rights/batch', '/extended-rights/embargoes', '/extended-rights/expiring-embargoes', '/embargo'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---- /embargo --------------------------------------------------------

    public function test_embargo_form_stores_every_field_and_reaches_the_children(): void
    {
        [$io] = $this->record('ERT parent');
        $children = [$this->record('ERT child', true, $io)[0], $this->record('ERT child', true, $io)[0]];
        foreach ($children as $c) {
            DB::table('information_object_closure')->insertOrIgnore([['ancestor' => $io, 'descendant' => $c, 'depth' => 1], ['ancestor' => $c, 'descendant' => $c, 'depth' => 0]]);
        }
        $own = $this->embargo($children[1], ['reason' => 'legal']);
        $this->actingAs($this->admin);
        // The add screen was removed (orphaned routes audit); post to the store route directly.
        $type = (string) array_key_first(app(\AhgExtendedRights\Services\ExtendedRightsService::class)->getFormOptions()['embargo_type_options']);
        $form = ['action' => route('embargo.store', ['objectId' => $io]), 'fields' => ['embargo_type' => $type, 'reason' => 'QA reason', 'public_message' => 'QA public_message',
            'notes' => 'QA notes', 'notify_on_expiry' => '1', 'apply_to_children' => '1']];
        $this->withoutExceptionHandling([\Illuminate\Validation\ValidationException::class]);
        $this->post($form['action'], ['start_date' => '2025-01-01', 'end_date' => '2099-01-01', 'notify_days_before' => 45] + $form['fields'])->assertSessionHasNoErrors()->assertRedirect(route('embargo.index'));

        foreach ([$io, $children[0]] as $obj) {
            $e = DB::table('embargo')->where('object_id', $obj)->first();
            $this->assertSame([$form['fields']['embargo_type'], '2025-01-01', '2099-01-01', 'QA reason', 'QA public_message', 'QA notes', 1, 45, 0, 'active'],
                [$e->embargo_type, $e->start_date, $e->end_date, $e->reason, $e->public_message, $e->notes, (int) $e->notify_on_expiry, (int) $e->notify_days_before, (int) $e->is_perpetual, $e->status]);
        }
        $this->assertSame([$own], DB::table('embargo')->where('object_id', $children[1])->pluck('id')->all());

        $id = (int) DB::table('embargo')->where('object_id', $io)->value('id');
        $this->get('/embargo')->assertOk()->assertSee('ERT parent '.$io);
        $this->get("/embargo/{$id}")->assertOk()->assertSee('ERT parent '.$io)->assertSee('QA public_message')->assertSee('QA notes')->assertSee($this->admin->username);
        $this->get("/embargo/{$id}/lift")->assertOk();
        $this->post("/embargo/{$id}/lift", ['lift_reason' => 'QA done'])->assertSessionHas('success');
        $this->post("/embargo/{$id}/lift", ['lift_reason' => 'twice'])->assertSessionHas('error');
        $this->assertSame('QA done', DB::table('embargo')->where('id', $id)->value('lift_reason'));
        $this->post($form['action'], ['embargo_type' => 'nope', 'start_date' => '2025-01-01'])->assertSessionHasErrors('embargo_type');
    }

    public function test_the_record_page_embargo_form_reaches_the_children(): void
    {
        [$io, $slug] = $this->record('ERT parent');
        $child = $this->record('ERT child', true, $io)[0];
        DB::table('information_object_closure')->insertOrIgnore([['ancestor' => $io, 'descendant' => $child, 'depth' => 1], ['ancestor' => $child, 'descendant' => $child, 'depth' => 0]]);
        $url = route('io.rights.embargo', $slug);
        $this->actingAs($this->user(99))->get($url)->assertForbidden();

        $this->actingAs($this->admin);
        $form = $this->formFromHtml($this->get($url)->assertOk()->assertSee('Apply to all descendants')->getContent(), "embargo/{$slug}/store", asRendered: true);
        $post = ['reason' => 'QA record form', 'start_date' => '2025-01-01', 'end_date' => '2099-01-01'] + $form['fields'];
        // Unticked, as the form opens: only the record itself.
        $this->post($form['action'], ['apply_to_children' => ''] + $post)->assertSessionHasNoErrors();
        $this->assertSame([$io], DB::table('embargo')->whereIn('object_id', [$io, $child])->pluck('object_id')->all());

        $this->post($form['action'], ['apply_to_children' => '1'] + $post)->assertSessionHasNoErrors();
        $rows = DB::table('embargo')->whereIn('object_id', [$io, $child])->orderBy('object_id')->get();
        $this->assertSame([$io, $child], $rows->pluck('object_id')->all());
        $this->assertSame(['QA record form', '2099-01-01', 'active'], [$rows[1]->reason, $rows[1]->end_date, $rows[1]->status]);
    }

    public function test_object_embargo_form_round_trip_and_release(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->admin);
        $url = "/{$slug}/ext-rights/embargo";
        $form = $this->formFromHtml($this->get($url)->assertOk()->getContent(), 'ext-rights/embargo');
        // Starts in the future: waits as pending, and the form still finds it.
        $start = now()->addDays(5)->toDateString();
        $this->post($url, ['start_date' => $start, 'end_date' => now()->addYear()->toDateString()] + $form['fields'])->assertSessionHasNoErrors();
        $e = DB::table('embargo')->where('object_id', $io)->first();
        $this->assertSame(['pending', $start, 1, 'QA reason_note', 'QA internal_note'], [$e->status, $e->start_date, (int) $e->auto_release, $e->public_message, $e->notes]);
        $asIs = $this->formFromHtml($this->get($url)->getContent(), 'ext-rights/embargo', asRendered: true)['fields'];
        $this->assertSame($start, $asIs['start_date']);
        $this->post($url, array_merge($asIs, ['reason_note' => '']))->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('embargo')->where('object_id', $io)->count());
        $after = DB::table('embargo')->where('object_id', $io)->first();
        $this->assertSame(['', 'QA internal_note', $e->reason], [(string) $after->public_message, $after->notes, $after->reason]);
        $this->get("/{$slug}/ext-rights")->assertOk()->assertSee('Pending');
        $this->post("/{$slug}/ext-rights/embargo/{$e->id}/release")->assertSessionHas('success');
        $this->assertSame('lifted', DB::table('embargo')->where('id', $e->id)->value('status'));
    }

    // ---- batch -----------------------------------------------------------

    public function test_both_batch_screens_assign_embargo_and_clear(): void
    {
        $this->actingAs($this->admin);
        foreach (['/ext-rights-admin/batch', '/extended-rights/batch'] as $url) {
            [$io] = $this->record();
            $form = $this->formFromHtml($this->get($url)->assertOk()->getContent(), $url);
            $tk = (int) DB::table('rights_tk_label')->where('code', 'BC-P')->value('id');
            $base = ['object_ids' => str_contains($url, 'admin') ? (string) $io : [$io], 'embargo_end_date' => ''];
            $this->post($url, $base + ['batch_action' => 'assign', 'tk_label_ids' => [$tk]] + $form['fields'])->assertSessionHasNoErrors()->assertSessionHas('success');
            $r = DB::table('rights_record')->where('object_id', $io)->first();
            $this->assertSame([(int) $form['fields']['rights_statement_id'], (int) $form['fields']['creative_commons_id'], 'QA copyright_notice'], [(int) $r->rights_statement_id, (int) $r->cc_license_id, $r->copyright_note], $url);
            $this->assertSame(1, DB::table('icip_tk_label')->where('information_object_id', $io)->count(), $url);

            $end = now()->addYear()->toDateString();
            $this->post($url, ['object_ids' => $base['object_ids'], 'batch_action' => 'embargo', 'embargo_end_date' => $end] + $form['fields'])->assertSessionHasNoErrors();
            $e = DB::table('embargo')->where('object_id', $io)->first();
            $this->assertSame([$form['fields']['embargo_type'], $form['fields']['embargo_reason'], $end], [$e->embargo_type, $e->reason, $e->end_date], $url);

            $this->post($url, ['object_ids' => $base['object_ids'], 'batch_action' => 'clear'])->assertSessionHas('success');
            $this->assertSame(0, DB::table('rights_record')->where('object_id', $io)->count(), $url);
            $this->post($url, ['object_ids' => $base['object_ids'], 'batch_action' => 'embargo', 'embargo_type' => 'nope'])->assertSessionHasErrors('embargo_type');
        }
    }

    public function test_rights_form_resaves_unchanged_and_clears_every_field(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->admin);
        $form = $this->formFromHtml($this->get("/{$slug}/ext-rights/add")->assertOk()->getContent(), 'ext-rights/add');
        unset($form['fields']['end_date_open']);
        $form['fields'] = ['copyright_jurisdiction' => 'GB', 'statute_jurisdiction' => 'NL', 'start_date' => '2020-01-01', 'end_date' => '2090-01-01'] + $form['fields'];
        $tk = DB::table('rights_tk_label')->whereIn('code', ['TK-A', 'BC-P'])->pluck('id')->all();
        $grants = ['acts' => ['render', 'replicate'], 'restrictions' => ['allow', 'disallow'], 'restriction_reasons' => ['', 'QA reason']];
        $this->post("/{$slug}/ext-rights/add", $grants + ['tk_label_ids' => $tk] + $form['fields'])->assertSessionHasNoErrors()->assertRedirect();
        $id = (int) DB::table('rights_record')->where('object_id', $io)->value('id');
        $state = fn () => [
            array_diff_key((array) DB::table('rights_record')->where('id', $id)->first(), ['updated_at' => 1, 'updated_by' => 1]),
            DB::table('rights_record_i18n')->where('id', $id)->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('rights_grant as g')->leftJoin('rights_grant_i18n as i', 'i.id', '=', 'g.id')->where('rights_record_id', $id)->orderBy('g.id')->get(['act', 'restriction', 'restriction_note'])->map(fn ($r) => (array) $r)->all(),
            DB::table('icip_tk_label')->where('information_object_id', $io)->orderBy('label_type_id')->pluck('label_type_id')->all(),
        ];
        $before = $state();
        foreach ($form['fields'] as $name => $value) {
            if (! in_array($name, ['tk_labels_present'], true)) {
                $col = ['copyright_status_date' => 'copyright_determination_date'][$name] ?? $name;
                $this->assertEquals($value, $before[0][$col] ?? $before[1][0][$col] ?? null, $name);
            }
        }

        // U2: the form as it opens, sent back, changes nothing.
        $url = "/{$slug}/ext-rights/{$id}/edit";
        $asIs = $this->formFromHtml($this->get($url)->assertOk()->getContent(), "ext-rights/{$id}/edit", asRendered: true)['fields'];
        $this->post($url, $grants + ['tk_label_ids' => $tk] + array_filter($asIs, fn ($v) => $v !== null))->assertSessionHasNoErrors();
        $this->assertEquals($before, $state());

        // D: emptied fields, rows and labels are gone; "Open" takes the end date away.
        $empty = array_fill_keys(array_keys($form['fields']), '');
        $this->post($url, ['basis' => 'other', 'start_date' => '2020-01-01', 'end_date' => '2090-01-01', 'end_date_open' => '1', 'tk_labels_present' => '1', 'acts' => [''], 'restrictions' => ['allow'], 'restriction_reasons' => ['']] + $empty)->assertSessionHasNoErrors();
        $after = $state();
        foreach (array_keys($form['fields']) as $name) {
            if (in_array($name, ['basis', 'start_date', 'tk_labels_present'], true)) {
                continue;
            }
            $col = ['copyright_status_date' => 'copyright_determination_date'][$name] ?? $name;
            // The status column has no empty state: it goes back to "unknown".
            $this->assertEquals($name === 'copyright_status' ? 'unknown' : '', (string) ($after[0][$col] ?? $after[1][0][$col] ?? ''), $name.' cleared');
        }
        $this->assertSame([[], []], [$after[2], $after[3]]);
        $this->assertStringContainsString('checked', preg_replace('/.*(<input[^>]*name="end_date_open"[^>]*>).*/s', '$1', $this->get($url)->getContent()));
    }

    public function test_browse_filters_by_repository_and_staff_lists_filter_and_lift(): void
    {
        $repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'af']);
        DB::table('actor_i18n')->insert(['id' => $repo, 'culture' => 'en', 'authorized_form_of_name' => 'ERT Argief']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'af']);
        [$in] = $this->record('ERT inside');
        [$out] = $this->record('ERT outside');
        DB::table('information_object')->where('id', $in)->update(['repository_id' => $repo]);
        $eid = $this->embargo($in);
        $far = $this->embargo($out, ['end_date' => now()->addDays(60)->toDateString()]);
        $this->actingAs($this->admin);

        // Seen in Afrikaans, with an English name only: named, no blank choice.
        $html = $this->withSession(['locale' => 'af'])->get('/ext-rights-admin/browse?type=embargo&repository='.$repo)->assertOk()
            ->assertSee('ERT Argief')->assertSee('ERT inside '.$in)->assertDontSee('ERT outside '.$out)->getContent();
        $this->assertDoesNotMatchRegularExpression('/<option value="\d+"[^>]*>\s*<\/option>/', $html);
        $this->withSession(['locale' => 'en']);

        $this->get('/extended-rights/expiring-embargoes?days=7')->assertOk()->assertDontSee('ERT inside '.$in);
        $this->get('/extended-rights/expiring-embargoes?days=30')->assertSee('ERT inside '.$in)->assertDontSee('ERT outside '.$out);
        $this->get('/extended-rights/expiring-embargoes?days=90')->assertSee('ERT inside '.$in)->assertSee('ERT outside '.$out);
        $this->get('/extended-rights/embargoes')->assertSee('ERT inside '.$in);
        $this->post("/extended-rights/lift-embargo/{$eid}")->assertSessionHas('success');
        $this->assertSame('lifted', DB::table('embargo')->where('id', $eid)->value('status'));
        $this->get('/extended-rights/embargoes')->assertDontSee('ERT inside '.$in);
    }

    public function test_batch_overwrite_decides_between_adding_and_replacing(): void
    {
        $this->actingAs($this->admin);
        [$one, $two] = DB::table('rights_statement')->limit(2)->pluck('id')->all();
        foreach (['/ext-rights-admin/batch', '/extended-rights/batch'] as $url) {
            foreach ([false, true] as $overwrite) {
                [$io] = $this->record();
                DB::table('rights_record')->insert(['object_id' => $io, 'basis' => 'copyright', 'rights_statement_id' => $one]);
                $this->post($url, ['batch_action' => 'assign', 'object_ids' => str_contains($url, 'admin') ? (string) $io : [$io], 'rights_statement_id' => $two] + ($overwrite ? ['overwrite' => 1] : []))->assertSessionHasNoErrors();
                $now = DB::table('rights_record')->where('object_id', $io)->pluck('rights_statement_id')->all();
                $this->assertSame($overwrite ? [$two] : [$one], $now, $url.($overwrite ? ' overwrite' : ' keep'));
            }
        }
    }

    public function test_clear_screen_removes_the_records_rights(): void
    {
        [$io, $slug] = $this->record();
        DB::table('rights_record')->insert(['object_id' => $io, 'basis' => 'copyright']);
        $this->actingAs($this->admin);
        $form = $this->formFromHtml($this->get("/extended-rights/{$slug}/clear")->assertOk()->getContent(), "{$slug}/clear");
        $this->post($form['action'], $form['fields'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, DB::table('rights_record')->where('object_id', $io)->count());
    }

    // ---- access follows the record ---------------------------------------

    public function test_rights_follow_their_record(): void
    {
        [$draft, $draftSlug] = $this->record('ERT draft', false);
        [$open, $openSlug] = $this->record('ERT open');
        [$held, $heldSlug] = $this->record('ERT held');
        $secret = $this->embargo($held, ['embargo_type' => 'digital_object', 'notes' => 'ERT-SECRET', 'notify_emails' => '["hidden@example.test"]']);
        $this->embargo($draft);
        $reader = $this->user(99);
        DB::table('acl_permission')->insert(['user_id' => $reader->id, 'action' => 'read', 'grant_deny' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($reader);

        foreach (["/{$draftSlug}/ext-rights", "/{$draftSlug}/ext-rights/orphan-work", "/{$draftSlug}/ext-rights/add", "/{$draftSlug}/ext-rights/embargo", "/{$draftSlug}/ext-rights/tk-labels",
            "/extended-rights/{$draftSlug}/view", "/extended-rights/{$draftSlug}/edit", "/extended-rights/{$draftSlug}/clear",
            "/api/ext-rights/{$draft}/check", "/api/ext-rights/{$draft}/embargo", "/{$draftSlug}/rights", route('io.rights.export', $draftSlug, false), route('io.rights.manage', $draftSlug, false)] as $url) {
            $this->assertContains($this->get($url)->status(), [403, 404], $url);
        }
        foreach (["/{$openSlug}/ext-rights/add", "/{$openSlug}/ext-rights/embargo", "/{$openSlug}/ext-rights/tk-labels", "/extended-rights/{$openSlug}/edit", "/extended-rights/{$openSlug}/clear",
            route('io.rights.manage', $openSlug, false), '/extended-rights', '/extended-rights/dashboard', '/extended-rights/batch', '/extended-rights/embargoes', '/extended-rights/export', '/extended-rights/export?format=csv', '/embargo'] as $url) {
            $r = $this->get($url);
            $this->assertTrue(in_array($r->status(), [302, 403], true) && ! str_contains((string) $r->headers->get('Location'), '/ext-rights/'), $url.' gave '.$r->status());
        }
        $this->get("/{$openSlug}/ext-rights")->assertOk()->assertDontSee('ext-rights/add');
        // Any embargo hides the record from visitors, so also its rights.
        $this->get("/{$heldSlug}/ext-rights")->assertNotFound();
        $this->get("/api/ext-rights/{$held}/embargo")->assertNotFound();
        foreach (["/{$heldSlug}/ext-rights/embargo/{$secret}/release", "/extended-rights/lift-embargo/{$secret}", "/embargo/{$secret}/lift", "/extended-rights/{$heldSlug}/clear"] as $url) {
            $this->post($url);
        }
        $this->assertSame('active', DB::table('embargo')->where('id', $secret)->value('status'));

        // A batch leaves alone what the user may not change.
        $run = app(\AhgExtendedRights\Services\RightsBatchService::class)->run('clear', [$open], [], true, $reader->id);
        $this->assertSame(['processed' => 0, 'skipped' => 1], $run);

        // The record page offers the edit links only to people who may use them.
        $this->get("/{$openSlug}")->assertOk()->assertDontSee(route('io.rights.manage', $openSlug), false)->assertDontSee(route('io.rights.embargo', $openSlug), false);

        $this->actingAs($this->admin);
        $this->get("/api/ext-rights/{$held}/embargo")->assertOk()->assertSee('ERT-SECRET');
        $this->get("/{$draftSlug}/ext-rights")->assertOk();
        $this->get("/{$openSlug}")->assertOk()->assertSee(route('io.rights.manage', $openSlug), false)->assertSee(route('io.rights.embargo', $openSlug), false);
    }

    public function test_a_full_embargo_closes_the_record_page_to_visitors(): void
    {
        [$full, $fullSlug] = $this->record('ERT FULLTITLE');
        $this->embargo($full, ['public_message' => 'ERT ask the archivist', 'notes' => 'ERT-INTERNAL', 'end_date' => '2099-01-31']);
        [$meta, $metaSlug] = $this->record('ERT META');
        $this->embargo($meta, ['embargo_type' => 'metadata_only']);
        [$over, $overSlug] = $this->record('ERT OVER');
        $this->embargo($over, ['end_date' => now()->subDay()->toDateString()]);
        [$later, $laterSlug] = $this->record('ERT LATER');
        $this->embargo($later, ['status' => 'pending', 'start_date' => now()->addDay()->toDateString()]);

        foreach ([null, $this->user(99)] as $visitor) {
            $visitor ? $this->actingAs($visitor) : auth()->logout();
            $this->get("/{$fullSlug}")->assertStatus(403)->assertDontSee('ERT FULLTITLE')->assertDontSee('ERT-INTERNAL')
                ->assertSee('ERT ask the archivist')->assertSee('1 February 2099');
            foreach (['ERT META' => $metaSlug, 'ERT OVER' => $overSlug, 'ERT LATER' => $laterSlug] as $title => $slug) {
                $this->get("/{$slug}")->assertOk()->assertSee($title);
            }
        }
        foreach (['library', 'gallery', 'museum', 'dam'] as $sector) {
            $this->assertNotSame(200, $this->get("/{$sector}/{$fullSlug}")->status(), $sector);
        }
        $this->actingAs($this->admin)->get("/{$fullSlug}")->assertOk()->assertSee('ERT FULLTITLE');
    }

    /** Every public address built from a record's slug or number keeps a fully embargoed record's title back. */
    public function test_no_public_address_shows_a_fully_embargoed_title(): void
    {
        [$full, $slug] = $this->record('ERTHIDDENTITLE');
        $this->embargo($full);
        $this->sweepPublicAddresses($full, $slug, true);
    }

    public function test_no_public_address_shows_a_draft_title(): void
    {
        [$draft, $slug] = $this->record('ERTHIDDENTITLE', false);
        $this->sweepPublicAddresses($draft, $slug);
    }

    public function test_no_public_address_shows_a_protocol_restricted_title(): void
    {
        [$io, $slug] = $this->record('ERTHIDDENTITLE');
        DB::table('object_protocol')->insert(['target_type' => 'information_object', 'target_id' => $io, 'label_family' => 'tk', 'label_code' => 'tk_secret', 'access_condition' => 'sacred_secret', 'created_at' => now(), 'updated_at' => now()]);
        \AhgCore\Services\TermProtocolGate::forgetMemo();
        $this->sweepPublicAddresses($io, $slug);
    }

    public function test_no_public_address_shows_an_icip_restricted_title(): void
    {
        [$io, $slug] = $this->record('ERTHIDDENTITLE');
        DB::table('icip_access_restriction')->insert(['information_object_id' => $io, 'restriction_type' => 'community_permission_required', 'applies_to_descendants' => 1]);
        $this->sweepPublicAddresses($io, $slug);
    }

    private function sweepPublicAddresses(int $full, string $slug, bool $embargoed = false): void
    {
        config(['app.debug' => false]);
        auth()->logout();
        $leaks = [];
        $seen = 0;
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! preg_match_all('/\{(\w+)\??\}/', $route->uri(), $m) || count($m[1]) !== 1) {
                continue;
            }
            foreach ([$slug, (string) $full] as $value) {
                $uri = '/'.preg_replace('/\{\w+\??\}/', $value, $route->uri());
                try {
                    $r = $this->get($uri);
                    $seen++;
                    $body = $r->baseResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse ? $r->streamedContent() : (string) $r->getContent();
                } catch (\Throwable $e) {
                    continue;
                }
                // The form to ask for access names the record, except under a full embargo.
                if (str_contains($body, 'ERTHIDDENTITLE') && ($embargoed || $route->getName() !== 'heritage.access-request')) {
                    $leaks[] = $r->baseResponse->getStatusCode().' '.$route->uri().' ['.$route->getActionName().']';
                }
            }
        }
        $this->assertGreaterThan(200, $seen);
        $this->assertSame([], array_values(array_unique($leaks)));
    }
}
