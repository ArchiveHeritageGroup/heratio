<?php

/**
 * ArtworkRequestTickListTest - every field, button and link on the artwork
 * request screens (docs/qa/tick-lists/05-ahg-artwork-request.md).
 *
 * Fixed with it (8 Dec 2026): the review queue reported "Decision recorded"
 * for a request that does not exist, and showed the purpose code instead of
 * its Dropdown Manager label.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ArtworkRequestTickListTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function user(bool $admin = true): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-ar-'.$id, 'email' => 'qa-ar-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $admin ? 100 : 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u): self
    {
        AclService::forgetUser();

        return $this->actingAs($u)->withoutMiddleware([VerifyCsrfToken::class]);
    }

    private function work(string $title): int
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "QA-AR-$io", 'lft' => 0, 'rgt' => 0]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => "$title $io"]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => "qa-ar-rec-$io"]);

        return $io;
    }

    private function form(array $over = []): array
    {
        return $over + [
            'placement_building' => 'QA Building', 'placement_floor' => 'QA Floor 3', 'placement_room' => 'QA Room 301',
            'placement_occupant' => 'QA Occupant', 'department' => 'QA Department', 'placement_notes' => 'QA placement note',
            'requested_from' => '2027-05-01', 'requested_to' => '2027-06-30', 'purpose' => (string) array_key_first(Requests::purposeOptions()),
            'justification' => 'QA justification text',
        ];
    }

    public function test_request_form_saves_every_field_and_the_request_shows_it(): void
    {
        $me = $this->user();
        $a = $this->work('QA picked');
        $b = $this->work('QA typed');
        $html = $this->as($me)->get(route('artwork-request.new'))->assertOk()->getContent();
        foreach (Requests::purposeOptions() as $code => $label) {
            $this->assertStringContainsString('<option value="'.e($code).'"', $html);
        }
        $this->assertStringContainsString('id="workSearch"', $html);
        $this->assertStringContainsString(json_encode(route('artwork-request.works')), $html);

        // object_ids[] is what the picker adds; object_ids_manual is the typed fallback
        $res = $this->as($me)->post(route('artwork-request.new'), $this->form(['object_ids' => [$a], 'object_ids_manual' => (string) $b]));
        $req = DB::table('artwork_request')->where('requester_user_id', $me->id)->first();
        $this->assertNotNull($req);
        $res->assertRedirect(route('artwork-request.view', ['id' => $req->id]));
        foreach (['placement_building', 'placement_floor', 'placement_room', 'placement_occupant', 'department', 'placement_notes',
            'requested_from', 'requested_to', 'purpose', 'justification'] as $f) {
            $this->assertSame($this->form()[$f], (string) $req->{$f}, $f);
        }
        $this->assertSame('submitted', $req->status);
        $this->assertEqualsCanonicalizing([$a, $b], DB::table('artwork_request_object')->where('request_id', $req->id)->pluck('information_object_id')->map(fn ($v) => (int) $v)->all());

        $page = $this->as($me)->followingRedirects()->get(route('artwork-request.view', ['id' => $req->id]))->assertOk()->getContent();
        foreach (['QA Building QA Floor 3 QA Room 301', 'QA Occupant', 'QA Department', 'QA placement note', '2027-05-01 to 2027-06-30',
            Requests::purposeOptions()[$this->form()['purpose']], 'QA justification text', "QA picked $a", "QA typed $b"] as $text) {
            $this->assertStringContainsString(e($text), $page, $text);
        }
        $this->assertStringContainsString('href="'.route('artwork-request.index').'"', $page, 'My requests');
    }

    public function test_request_form_keeps_what_was_typed_on_an_error(): void
    {
        $me = $this->user();
        $html = $this->as($me)->post(route('artwork-request.new'), $this->form(['requested_to' => '']))->assertOk()->getContent();
        $this->assertStringContainsString('Choose at least one work.', $html);
        $this->assertStringContainsString('Give the dates the work is needed between.', $html);
        $this->assertStringContainsString('value="QA Building"', $html);
        $this->assertStringContainsString('QA justification text</textarea>', $html);
        $this->as($me)->post(route('artwork-request.new'), $this->form(['object_ids' => [$this->work('QA')], 'purpose' => 'not-a-purpose']))
            ->assertOk()->assertSee('Choose a purpose from the list.');
    }

    public function test_work_picker_and_availability_endpoints(): void
    {
        $me = $this->user();
        $io = $this->work('QA Pickable');
        $this->as($me)->getJson(route('artwork-request.works', ['q' => "QA Pickable $io"]))->assertOk()->assertJsonPath('0.id', $io);
        $this->as($me)->getJson(route('artwork-request.availability', ['object_id' => $io, 'from' => '2027-01-01', 'to' => '2027-01-31']))
            ->assertOk()->assertJson(['object_id' => $io, 'free' => true, 'conflicts' => []]);

        Requests::create(['requester_user_id' => $me->id, 'requester_name' => 'qa', 'requested_from' => '2027-01-10', 'requested_to' => '2027-01-20'], [$io], true);
        $j = $this->as($me)->getJson(route('artwork-request.availability', ['object_id' => $io, 'from' => '2027-01-01', 'to' => '2027-01-31']))->assertOk()->json();
        $this->assertFalse($j['free']);
        $this->assertNotEmpty($j['conflicts']);
    }

    public function test_my_requests_list_and_its_links(): void
    {
        $me = $this->user();
        $rid = Requests::create(['requester_user_id' => $me->id, 'requester_name' => 'qa', 'requested_from' => '2027-02-01', 'requested_to' => '2027-02-28',
            'placement_building' => 'QA Block'], [$this->work('QA mine')], true);
        $html = $this->as($me)->get(route('artwork-request.index'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('artwork-request.view', ['id' => $rid]).'"', $html);
        $this->assertStringContainsString('QA Block', $html);
        foreach (['artwork-request.new', 'artwork-request.review', 'artwork-request.placements'] as $r) {
            $this->assertStringContainsString('href="'.route($r).'"', $html, $r);
            $this->as($me)->get(route($r))->assertOk();
        }
        $this->as($me)->get(route('artwork-request.view', ['id' => $rid]))->assertOk()->assertSee(DB::table('artwork_request')->where('id', $rid)->value('request_number'));
    }

    public function test_review_records_each_decision_notes_and_channel(): void
    {
        $admin = $this->user();
        $requester = $this->user(false);
        $a = $this->work('QA approve');
        $d = $this->work('QA decline');
        $rid = Requests::create(['requester_user_id' => $requester->id, 'requester_name' => 'qa', 'requested_from' => '2027-03-01', 'requested_to' => '2027-03-31',
            'purpose' => (string) array_key_first(Requests::purposeOptions())], [$a, $d], true);
        $rows = DB::table('artwork_request_object')->where('request_id', $rid)->pluck('id', 'information_object_id');

        $html = $this->as($admin)->get(route('artwork-request.review'))->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="request_id" value="'.$rid.'">', $html);
        $this->assertStringContainsString('name="decision['.$rows[$a].']"', $html);
        $this->assertStringContainsString('<option value="offline">', $html);
        $this->assertStringContainsString('href="'.route('artwork-request.placements').'"', $html, 'Out on campus');
        $this->assertStringContainsString('href="'.route('artwork-request.view', ['id' => $rid]).'"', $html);
        $this->assertStringContainsString(e(Requests::purposeOptions()[array_key_first(Requests::purposeOptions())]), $html, 'purpose label, not code');

        $this->as($admin)->followingRedirects()->post(route('artwork-request.review'), [
            'request_id' => $rid, 'decision' => [$rows[$a] => 'approved', $rows[$d] => 'declined'],
            'review_notes' => 'QA reviewer note', 'decision_channel' => 'offline',
        ])->assertOk()->assertSee('Decision recorded');
        $req = DB::table('artwork_request')->where('id', $rid)->first();
        $this->assertSame(['approved', 'QA reviewer note', 'offline'], [$req->status, $req->review_notes, $req->decision_channel]);
        $this->assertSame('approved', DB::table('artwork_request_object')->where('id', $rows[$a])->value('status'));
        $this->assertSame('declined', DB::table('artwork_request_object')->where('id', $rows[$d])->value('status'));
        $this->as($admin)->get(route('artwork-request.view', ['id' => $rid]))->assertOk()->assertSee('QA reviewer note')->assertSee('decided offline');

        // an unknown request is not reported as decided
        $this->as($admin)->post(route('artwork-request.review'), ['request_id' => 999999999, 'decision' => []])->assertSessionHas('error');
    }

    public function test_create_loan_issue_and_return_from_the_request_and_placements(): void
    {
        $admin = $this->user();
        $io = $this->work('QA placed');
        $rid = Requests::create(['requester_user_id' => $admin->id, 'requester_name' => 'qa', 'department' => 'QA Dept', 'requested_from' => '2026-01-01', 'requested_to' => '2026-02-01'], [$io], true);
        $row = (int) DB::table('artwork_request_object')->where('request_id', $rid)->value('id');
        Requests::decide($rid, [$row => 'approved'], null, $admin->id);

        $view = $this->as($admin)->get(route('artwork-request.view', ['id' => $rid]))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('artwork-request.create-loan', ['id' => $rid]).'"', $view);
        $this->assertStringContainsString('<input type="hidden" name="works[]" value="'.$row.'">', $view);

        $this->as($admin)->followingRedirects()->post(route('artwork-request.create-loan', ['id' => $rid]))->assertOk()->assertSee('Loan record created');
        $loanId = (int) DB::table('artwork_request')->where('id', $rid)->value('loan_id');
        $this->assertTrue(DB::table('ahg_loan')->where('id', $loanId)->exists());
        $this->as($admin)->get(route('artwork-request.view', ['id' => $rid]))->assertSee(url('/loan/'.$loanId));

        // placements: All / Overdue only, row link, hand over, return
        $pl = $this->as($admin)->get(route('artwork-request.placements'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('artwork-request.view', ['id' => $rid]).'"', $pl);
        $this->assertStringContainsString('href="'.e(route('artwork-request.placements', ['overdue' => 1])).'"', $pl);
        $this->assertStringContainsString("QA placed $io", $this->as($admin)->get(route('artwork-request.placements', ['overdue' => 1]))->getContent(), 'overdue (due 2026-02-01)');

        $this->from(route('artwork-request.placements'))->as($admin)->post(route('artwork-request.issue', ['id' => $rid]), ['works' => [$row]])
            ->assertRedirect(route('artwork-request.placements'))->assertSessionHas('success');
        $this->assertSame('issued', DB::table('artwork_request_object')->where('id', $row)->value('status'));
        $this->assertNotNull(DB::table('artwork_request_object')->where('id', $row)->value('issued_at'));

        $this->from(route('artwork-request.view', ['id' => $rid]))->as($admin)->post(route('artwork-request.return', ['id' => $rid]), ['works' => [$row]])
            ->assertRedirect(route('artwork-request.view', ['id' => $rid]))->assertSessionHas('success');
        $this->assertNotNull(DB::table('artwork_request_object')->where('id', $row)->value('returned_at'));
        $this->assertStringNotContainsString("QA placed $io", $this->as($admin)->get(route('artwork-request.placements'))->getContent());
    }

    public function test_approvers_add_and_manage(): void
    {
        $admin = $this->user();
        $target = $this->user(false);
        $html = $this->as($admin)->get(route('artwork-request.approvers'))->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="form_action" value="add">', $html);
        $this->assertStringContainsString('<datalist id="userList">', $html);

        $this->as($admin)->followingRedirects()->post(route('artwork-request.approvers'), [
            'form_action' => 'add', 'user_ref' => $target->username, 'department' => 'QA Approver Dept', 'email_notifications' => '1',
        ])->assertOk()->assertSee('Approver added.')->assertSee($target->username)->assertSee('QA Approver Dept');
        $ap = DB::table('artwork_request_approver')->where('user_id', $target->id)->first();
        $this->assertSame(['QA Approver Dept', 1, 1], [$ap->department, (int) $ap->email_notifications, (int) $ap->active]);

        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'notifications', 'approver_id' => $ap->id, 'on' => 0])->assertSessionHas('success');
        $this->assertSame(0, (int) DB::table('artwork_request_approver')->where('id', $ap->id)->value('email_notifications'));
        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'deactivate', 'approver_id' => $ap->id]);
        $this->assertSame(0, (int) DB::table('artwork_request_approver')->where('id', $ap->id)->value('active'));
        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'activate', 'approver_id' => $ap->id]);
        $this->assertSame(1, (int) DB::table('artwork_request_approver')->where('id', $ap->id)->value('active'));
        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'remove', 'approver_id' => $ap->id]);
        $this->assertFalse(DB::table('artwork_request_approver')->where('id', $ap->id)->exists());

        // unticked email box saves off; an unknown user is refused
        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'add', 'user_ref' => $target->email]);
        $this->assertSame(0, (int) DB::table('artwork_request_approver')->where('user_id', $target->id)->value('email_notifications'));
        $this->as($admin)->post(route('artwork-request.approvers'), ['form_action' => 'add', 'user_ref' => 'no-such-user-qa'])->assertOk()->assertSee('No user matches');
        $this->as($target)->get(route('artwork-request.approvers'))->assertForbidden();
    }
}
