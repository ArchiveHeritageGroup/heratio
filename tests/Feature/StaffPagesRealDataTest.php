<?php

/**
 * StaffPagesRealDataTest - staff pages that crashed or were always empty show
 * what is in the database: workflow (my work, team work, timeline, publish
 * simulation and its rules), audit (security access, user activity, compare),
 * statistics, the contact and MARC pages; Duplicate writes only on POST; the
 * one-time code screens never claim a code was sent when it was not.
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
use AhgStatistics\Services\StatisticsService;
use AhgWorkflow\Services\WorkflowService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffPagesRealDataTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        $this->admin = $this->user(100);
    }

    private function user(?int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'spr-'.$id, 'email' => uniqid('spr-', true).'@example.test', 'password_hash' => 'x', 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function web(?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin);
    }

    /** @return array{0:int,1:string,2:string} id, slug, title */
    private function record(array $i18n = []): array
    {
        $title = 'QA staff pages '.uniqid();
        $this->web()->post('/informationobject/store', ['title' => $title] + $i18n)->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(1, $id);

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $title];
    }

    /** @return array{0:int,1:int} workflow id, step id */
    private function workflow(): array
    {
        $w = (int) DB::table('ahg_workflow')->insertGetId(['name' => 'QA workflow', 'created_by' => $this->admin->id]);
        $s = (int) DB::table('ahg_workflow_step')->insertGetId(['workflow_id' => $w, 'name' => 'QA step', 'step_order' => 1]);

        return [$w, $s];
    }

    private function task(int $objectId, int $userId, array $extra = []): int
    {
        [$w, $s] = $this->workflow();

        return (int) DB::table('ahg_workflow_task')->insertGetId($extra + ['workflow_id' => $w, 'workflow_step_id' => $s, 'object_id' => $objectId,
            'object_type' => 'information_object', 'status' => 'claimed', 'priority' => 'high', 'submitted_by' => $this->admin->id, 'assigned_to' => $userId]);
    }

    // ------------------------------------------------------------ workflow

    public function test_my_work_lists_my_open_tasks_and_the_filters_narrow_them(): void
    {
        [$id, , $title] = $this->record();
        $mine = $this->task($id, $this->admin->id);
        $done = $this->task($id, $this->admin->id, ['status' => 'approved']);
        $other = $this->task($id, $this->user(100)->id);

        $html = $this->web()->get('/workflow/my-work')->assertOk()->assertSee($title)->getContent();
        $this->assertStringContainsString(route('workflow.task', $mine).'"', $html);
        $this->assertStringNotContainsString(route('workflow.task', $done).'"', $html);
        $this->assertStringNotContainsString(route('workflow.task', $other).'"', $html);
        $this->web()->get('/workflow/my-work?priority=high')->assertSee($title);
        $this->web()->get('/workflow/my-work?priority=low')->assertDontSee($title);
        $this->web()->get('/workflow/my-work?status=pending')->assertDontSee($title);
    }

    public function test_team_work_shows_the_members_of_the_chosen_group_only(): void
    {
        [$id, , $title] = $this->record();
        $editor = $this->user(101);
        $task = $this->task($id, $editor->id, ['due_date' => now()->subDays(2)->toDateString()]);

        $this->web()->get('/workflow/team-work?group_id=101')->assertOk()->assertSee($title)->assertSee($editor->username)
            ->assertSee(route('workflow.task', $task));
        $this->web()->get('/workflow/team-work?group_id=102')->assertOk()->assertDontSee($title);
        $row = app(WorkflowService::class)->getTeamSummary([$editor->id])->first();
        $this->assertSame([1, 0, 1], [(int) $row->open_tasks, (int) $row->completed, (int) $row->overdue]);
    }

    public function test_timeline_shows_filters_and_exports_the_history(): void
    {
        [$id, , $title] = $this->record();
        [$w, $s] = $this->workflow();
        DB::table('ahg_workflow_history')->insert(['workflow_id' => $w, 'workflow_step_id' => $s, 'object_id' => $id, 'object_type' => 'information_object',
            'action' => 'approved', 'from_status' => 'claimed', 'to_status' => 'approved', 'performed_by' => $this->admin->id, 'performed_at' => '2026-03-05 10:00:00', 'comment' => '=QA comment']);

        $this->web()->get("/workflow/timeline/{$id}")->assertOk()->assertSee($title)->assertSee('=QA comment')->assertSee('QA workflow')->assertSee($this->admin->username);
        $this->web()->get("/workflow/timeline/{$id}?date_from=2026-03-06")->assertOk()->assertDontSee('=QA comment');
        $csv = $this->web()->get("/workflow/timeline/{$id}?format=csv")->assertOk()->streamedContent();
        $this->assertStringContainsString("'=QA comment", $csv);
        $this->web()->get("/workflow/timeline/{$id}?format=json")->assertOk()->assertJsonPath('events.0.to_status', 'approved');
        $this->web()->get('/workflow/timeline/99999999')->assertNotFound();
    }

    public function test_the_shipped_publishing_rules_are_really_checked(): void
    {
        DB::table('ahg_publish_gate_rule')->delete();
        foreach ([['Title', 'field_required', 'title', 'blocker'], ['Scope', 'field_not_empty', 'scope_and_content', 'warning'], ['Image', 'has_digital_object', null, 'warning'],
            ['Rights', 'has_rights', null, 'warning'], ['Access', 'has_access_condition', null, 'blocker'], ['Security', 'security_cleared', null, 'blocker'],
            ['Mystery', 'no_such_type', null, 'blocker']] as $i => [$name, $type, $field, $severity]) {
            DB::table('ahg_publish_gate_rule')->insert(['name' => $name, 'rule_type' => $type, 'field_name' => $field, 'severity' => $severity,
                'entity_type' => 'information_object', 'error_message' => $name.' missing', 'is_active' => 1, 'sort_order' => $i]);
        }
        $status = fn (int $id) => collect(app(WorkflowService::class)->evaluateGates($id, false)['results'])->pluck('status', 'rule_name')->all();

        [$bare] = $this->record(['scope_and_content' => '<p> </p>']);
        $this->assertSame(['Title' => 'pass', 'Scope' => 'warning', 'Image' => 'warning', 'Rights' => 'warning', 'Access' => 'fail', 'Security' => 'pass', 'Mystery' => 'fail'], $status($bare));

        [$full] = $this->record(['scope_and_content' => 'Letters.', 'access_conditions' => 'Open.']);
        $do = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $do, 'object_id' => $full, 'name' => 'qa.jpg', 'path' => '/uploads/']);
        $level = (int) DB::table('security_classification')->where('level', '>', 0)->value('id');
        DB::table('object_security_classification')->insert(['object_id' => $full, 'classification_id' => $level, 'active' => 1, 'classified_by' => $this->admin->id]);
        $got = $status($full);
        $this->assertSame(['pass', 'pass', 'pass', 'fail'], [$got['Scope'], $got['Image'], $got['Access'], $got['Security']]);

        // The simulation shows it and stores nothing; the readiness page stores.
        $this->web()->get("/workflow/publish-simulate/{$bare}")->assertOk()->assertSee('Access missing')->assertSee('Not Ready');
        $this->assertSame(0, DB::table('ahg_publish_gate_result')->where('object_id', $bare)->count());
        $this->web()->get("/workflow/publish-readiness/{$bare}")->assertOk()->assertSee('Access missing');
        $this->assertSame(7, DB::table('ahg_publish_gate_result')->where('object_id', $bare)->count());
    }

    public function test_the_rule_form_opens_and_keeps_the_type_of_a_shipped_rule(): void
    {
        $this->web()->get('/workflow/admin/gates/edit')->assertOk();
        $id = (int) DB::table('ahg_publish_gate_rule')->insertGetId(['name' => 'QA rule', 'rule_type' => 'has_rights', 'entity_type' => 'information_object', 'severity' => 'warning', 'error_message' => 'x', 'is_active' => 1]);
        $html = $this->web()->get("/workflow/admin/gates/edit/{$id}")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="has_rights"\s+selected/', $html);
        $this->assertStringNotContainsString('value="digital_object_required"', $html);
    }

    // ------------------------------------------------------------ audit

    public function test_security_access_page_lists_decisions_and_user_activity_lists_events(): void
    {
        [$id, , $title] = $this->record();
        $asker = $this->user(102);
        $level = (int) DB::table('security_classification')->where('level', '>', 0)->value('id');
        $request = (int) DB::table('security_access_request')->insertGetId(['user_id' => $asker->id, 'object_id' => $id, 'classification_id' => $level,
            'request_type' => 'view', 'justification' => 'QA reason', 'status' => 'pending']);

        $this->web()->get('/admin/audit/security-access')->assertOk()->assertDontSee($asker->username);
        $this->web()->post("/admin/security-clearance/access-requests/{$request}/approve", ['notes' => 'QA ok'])->assertRedirect();
        $this->assertSame('approved', DB::table('security_access_request')->where('id', $request)->value('status'));
        $this->assertSame(1, DB::table('security_access_log')->where('request_id', $request)->where('access_granted', 1)->count());
        $this->web()->get('/admin/audit/security-access')->assertOk()->assertSee($asker->username);

        // A reviewer cannot decide on their own request, and is told so.
        $own = (int) DB::table('security_access_request')->insertGetId(['user_id' => $this->admin->id, 'object_id' => $id, 'classification_id' => $level,
            'request_type' => 'view', 'justification' => 'QA own', 'status' => 'pending']);
        $this->web()->post("/admin/security-clearance/access-requests/{$own}/approve")->assertRedirect()->assertSessionHas('error');
        $this->assertSame('pending', DB::table('security_access_request')->where('id', $own)->value('status'));

        $this->web()->get('/admin/audit/user-activity')->assertOk()->assertSee($this->admin->username);
    }

    public function test_compare_reads_the_values_an_edit_really_stores(): void
    {
        $id = (int) DB::table('ahg_audit_log')->insertGetId(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'username' => 'qa', 'action' => 'update', 'entity_type' => 'information_object',
            'entity_id' => 1, 'status' => 'success', 'created_at' => now()->addMinute(), 'metadata' => json_encode(['details' => ['before' => ['title' => 'QA old'], 'after' => ['title' => 'QA new']]])]);
        $this->web()->get('/admin/audit?filter_action=update')->assertOk()->assertSee('data-compare-url="'.route('audit.compare', $id).'"', false);
        $json = $this->web()->get("/admin/audit/compare/{$id}")->assertOk()->json();
        $this->assertSame(['{"title":"QA old"}', '{"title":"QA new"}'], [$json['old_values'], $json['new_values']]);
    }

    // ------------------------------------------------------------ statistics

    public function test_statistics_pages_and_exports_carry_the_recorded_events(): void
    {
        [$id, , $title] = $this->record();
        foreach ([['view', 'a', 0], ['view', 'a', 0], ['view', 'b', 0], ['view', 'c', 1], ['download', 'a', 0]] as [$type, $hash, $bot]) {
            DB::table('ahg_usage_event')->insert(['event_type' => $type, 'object_id' => $id, 'ip_address' => '192.0.2.1', 'ip_hash' => $hash,
                'country_code' => 'ZZ', 'country_name' => 'QA Land', 'is_bot' => $bot, 'created_at' => '2001-02-03 04:05:06']);
        }
        $range = 'start=2001-02-01&end=2001-02-28';

        $this->web()->get("/statistics/dashboard?{$range}")->assertOk()->assertSee(mb_substr($title, 0, 40))->assertSee('QA Land');
        foreach (['views', 'downloads', 'top-items', 'geographic'] as $page) {
            $this->web()->get("/statistics/{$page}?{$range}")->assertOk();
        }
        $this->web()->get("/statistics/item?object_id={$id}&{$range}")->assertOk()->assertSee('QA Land');
        $svc = new StatisticsService;
        $stats = $svc->getDashboardStats('2001-02-01', '2001-02-28');
        $this->assertSame([3, 1, 2, 1], [$stats['total_views'], $stats['total_downloads'], $stats['unique_visitors'], $stats['countries']]);
        $item = $svc->getItemStats($id, '2001-02-01', '2001-02-28');
        $this->assertSame([3, 2, 1], [$item['total_views'], $item['unique_views'], $item['total_downloads']]);

        $csv = fn (string $q) => $this->web()->get("/statistics/export?{$q}&{$range}")->assertOk()->getContent();
        $this->assertStringContainsString("2001-02-03,3,2", $csv('type=views'));
        $this->assertStringContainsString("2001-02,3,2", $csv('type=views&group=month'));
        $this->assertStringContainsString("2001-02-03,1,1", $csv('type=downloads'));
        $this->assertStringContainsString('"'.$title.'"', $csv('type=top_items&event=download'));
        $this->assertStringContainsString('ZZ,"QA Land",4,2', $csv('type=geographic'));
    }

    // ------------------------------------------------------------ pages that crashed

    public function test_the_contact_and_marc_pages_open(): void
    {
        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $actor, 'source_culture' => 'en', 'parent_id' => 3]);
        DB::table('actor_i18n')->insert(['id' => $actor, 'culture' => 'en', 'authorized_form_of_name' => 'QA Contact Person']);
        DB::table('slug')->insert(['object_id' => $actor, 'slug' => 'qa-contact-'.$actor]);
        $this->web()->get("/actor/authority/contact/{$actor}")->assertOk()->assertSee('QA Contact Person');

        [$id] = $this->record();
        $item = (int) DB::table('library_item')->insertGetId(['information_object_id' => $id]);
        $this->web()->get("/library-manage/marc/{$item}/edit")->assertOk();
        $this->assertSame(['leader' => '', 'control' => [], 'data' => []], (new \AhgLibrary\Services\MarcEditService)->parseMarcxml(''));
        $this->web()->get('/library-manage/marc/99999999/edit')->assertNotFound();
    }

    // ------------------------------------------------------------ duplicate

    public function test_duplicate_copies_once_on_post_and_never_on_get(): void
    {
        [$id, $slug, $title] = $this->record(['scope_and_content' => 'QA scope text']);
        $count = fn () => DB::table('information_object_i18n')->where('title', $title.' (copy)')->count();

        $this->web()->get("/informationobject/add?parent_id={$id}&copy_from={$id}")->assertOk();
        $this->assertSame(0, $count());
        $this->web()->get('/'.$slug)->assertOk()->assertSee(route('informationobject.duplicate', $slug));

        $this->web()->post("/informationobject/{$slug}/duplicate")->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, $count());
        $copy = DB::table('information_object_i18n')->where('title', $title.' (copy)')->first();
        $this->assertSame('QA scope text', $copy->scope_and_content);
        $this->assertSame(159, (int) DB::table('status')->where('object_id', $copy->id)->where('type_id', 158)->value('status_id'), 'the copy is a draft');
        $this->web()->get('/'.DB::table('slug')->where('object_id', $copy->id)->value('slug'))->assertOk()->assertSee('QA scope text');

        // Without the create right nothing is copied.
        $this->web($this->user(null))->post("/informationobject/{$slug}/duplicate")->assertForbidden();
        $this->assertSame(1, $count());
        $this->web()->post('/informationobject/no-such-record-qa/duplicate')->assertNotFound();
    }

    // ------------------------------------------------------------ one-time codes

    public function test_sms_enrolment_is_refused_without_a_gateway_and_removal_clears_every_factor(): void
    {
        DB::table('ahg_settings')->where('setting_key', 'sms_http_endpoint')->delete();
        $this->web()->get('/security/2fa/otp/add')->assertOk()->assertSee('gateway');
        $this->web()->post('/security/2fa/otp/enrol', ['factor_type' => 'sms', 'destination' => '+10000000000', 'label' => 'QA'])
            ->assertRedirect()->assertSessionHasErrors('factor_type');
        $this->assertSame(0, DB::table('ahg_otp_factor')->where('user_id', $this->admin->id)->count());

        $target = $this->user(101);
        DB::table('ahg_otp_factor')->insert(['user_id' => $target->id, 'factor_type' => 'email', 'destination' => 'qa@example.test', 'verified_at' => now(), 'created_at' => now()]);
        $this->web()->post("/admin/security-clearance/remove-2fa/{$target->id}")->assertRedirect();
        $this->assertSame(0, DB::table('ahg_otp_factor')->where('user_id', $target->id)->count());
    }
}
