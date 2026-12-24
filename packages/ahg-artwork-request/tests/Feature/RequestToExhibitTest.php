<?php

/**
 * heratio#1800 - Request to Exhibit (public form, review queue, receipt,
 * placement or loan) and the handover document (filled in, signed out and
 * back, gate on handing over).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgLoan\Services\HandoverService;
use AhgLoan\Services\LoanService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RequestToExhibitTest extends TestCase
{
    use DatabaseTransactions;

    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        AhgSettingsService::set('artwork_exhibit_enabled', '1', 'artwork_request');
        AhgSettingsService::set('artwork_exhibit_required_conditions', 'security,insurance', 'artwork_request');
        AhgSettingsService::set('artwork_handover_required_internal', '0', 'artwork_request');
        AhgSettingsService::set('artwork_exhibit_require_loan_agreement', '0', 'artwork_request');
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanup as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        parent::tearDown();
    }

    private function user(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-rte-'.$id, 'email' => 'qa-rte-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function staff(User $u): self
    {
        AclService::forgetUser();

        return $this->actingAs($u)->withoutMiddleware([VerifyCsrfToken::class]);
    }

    /** A museum item, published unless told otherwise, with a condition report. */
    private function item(bool $published = true, string $sector = 'museum'): array
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "QA-RTE-$io", 'lft' => 0, 'rgt' => 0]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => "QA exhibit item $io"]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => "qa-rte-$io"]);
        DB::table('display_object_config')->insert(['object_id' => $io, 'object_type' => $sector, 'created_at' => now()]);
        if ($published) {
            DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $io, 'type_id' => 158, 'status_id' => 160]);
        }
        DB::table('condition_report')->insert(['information_object_id' => $io, 'assessment_date' => '2026-11-01', 'overall_rating' => 'good', 'summary' => "QA small scratch $io", 'created_at' => now()]);

        return ['id' => $io, 'slug' => "qa-rte-$io"];
    }

    private function form(array $over = []): array
    {
        return $over + [
            'requester_name' => 'QA Visitor', 'organisation' => 'QA Town Library', 'requester_email' => 'qa-visitor@example.test',
            'requester_phone' => '+00 000 0000', 'placement_address' => '1 QA Street', 'placement_building' => 'QA Hall',
            'placement_floor' => 'Ground', 'placement_room' => 'Foyer', 'placement_responsible' => 'QA Keeper',
            'requested_from' => now()->addDays(30)->toDateString(), 'requested_to' => now()->addDays(60)->toDateString(),
            'purpose' => 'exhibition', 'reason' => 'QA community exhibition',
            'conditions' => ['security' => 'QA guard on duty', 'insurance' => 'QA nail-to-nail cover', 'light_climate' => 'QA 50 lux'],
            'consent' => '1',
        ];
    }

    private function submitAsGuest(array $item, array $over = [])
    {
        return $this->withoutMiddleware([VerifyCsrfToken::class])->post(route('artwork-exhibit.submit', $item['slug']), $this->form($over));
    }

    public function test_guest_sees_the_form_with_the_item_filled_in_and_nothing_private(): void
    {
        $item = $this->item();
        DB::table('artwork_request')->insert(['request_number' => 'AR-QA-OTHER', 'requester_name' => 'QA Other Requester', 'status' => 'submitted', 'created_at' => now()]);
        $html = $this->get(route('artwork-exhibit.form', $item['slug']))->assertOk()->getContent();
        $this->assertStringContainsString('QA exhibit item '.$item['id'], $html);
        $this->assertStringContainsString('QA-RTE-'.$item['id'], $html);
        $this->assertStringContainsString('name="website"', $html, 'honeypot');
        $this->assertStringContainsString('name="consent"', $html);
        $this->assertStringNotContainsString('QA Other Requester', $html);
        $this->assertStringNotContainsString('QA small scratch', $html, 'no condition detail on the public form');
        foreach (['location', 'insurance_value', 'valuation'] as $private) {
            $this->assertStringNotContainsString('name="'.$private.'"', $html);
        }
    }

    public function test_form_is_closed_when_switched_off_unpublished_or_not_museum_or_gallery(): void
    {
        $this->get(route('artwork-exhibit.form', $this->item(false)['slug']))->assertNotFound();
        $this->get(route('artwork-exhibit.form', $this->item(true, 'archive')['slug']))->assertNotFound();
        $this->get(route('artwork-exhibit.form', $this->item(true, 'gallery')['slug']))->assertOk();
        AhgSettingsService::set('artwork_exhibit_enabled', '0', 'artwork_request');
        $this->get(route('artwork-exhibit.form', $this->item()['slug']))->assertNotFound();
    }

    public function test_guest_submission_validates_consent_and_compulsory_conditions(): void
    {
        $item = $this->item();
        $this->submitAsGuest($item, ['consent' => null, 'conditions' => ['security' => '', 'insurance' => '']])
            ->assertSessionHasErrors(['consent', 'conditions.security', 'conditions.insurance']);
        $this->submitAsGuest($item, ['requester_email' => 'not-an-email', 'purpose' => 'not-a-purpose'])
            ->assertSessionHasErrors(['requester_email', 'purpose']);
        $this->assertSame(0, DB::table('artwork_request_object')->where('information_object_id', $item['id'])->count());
    }

    public function test_honeypot_stores_nothing_and_the_form_is_rate_limited(): void
    {
        $item = $this->item();
        $this->submitAsGuest($item, ['website' => 'http://spam.example'])->assertRedirect(route('artwork-exhibit.form', $item['slug']));
        $this->assertSame(0, DB::table('artwork_request_object')->where('information_object_id', $item['id'])->count());

        for ($i = 0; $i < 4; $i++) {
            $this->submitAsGuest($item, ['consent' => null]);
        }
        $this->submitAsGuest($item)->assertStatus(429);
    }

    public function test_submission_lands_in_the_review_queue_as_external_and_staff_are_emailed(): void
    {
        $item = $this->item();
        $approver = $this->user();
        DB::table('artwork_request_approver')->insert(['user_id' => $approver->id, 'department' => null, 'email_notifications' => 1, 'active' => 1, 'created_at' => now()]);

        $subjects = [];
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, function ($e) use (&$subjects) {
            $subjects[] = $e->message->getSubject();

            return false; // never actually send from a test
        });

        $res = $this->submitAsGuest($item);
        $req = DB::table('artwork_request')->where('requester_email', 'qa-visitor@example.test')->orderByDesc('id')->first();
        $this->assertNotNull($req);
        $res->assertRedirect(route('artwork-exhibit.receipt', $req->receipt_token));
        $this->assertSame('external', $req->origin);
        $this->assertSame('submitted', $req->status);
        $this->assertNull($req->requester_user_id);
        $this->assertSame('QA Town Library', $req->organisation);
        $this->assertSame('QA Keeper', $req->placement_responsible);
        $this->assertNotNull($req->consent_at);
        $this->assertSame('QA guard on duty', json_decode($req->conditions_json, true)['security']);

        $this->assertContains('External Request to Exhibit '.$req->request_number, $subjects);

        $queue = $this->staff($approver)->get(route('artwork-request.review'))->assertOk()->getContent();
        $this->assertStringContainsString($req->request_number, $queue);
        $this->assertStringContainsString('External', $queue);
        $this->assertStringContainsString('QA Town Library', $queue);
    }

    public function test_receipt_shows_status_only(): void
    {
        $item = $this->item();
        $this->submitAsGuest($item);
        $req = DB::table('artwork_request')->where('requester_email', 'qa-visitor@example.test')->orderByDesc('id')->first();
        $html = $this->get(route('artwork-exhibit.receipt', $req->receipt_token))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->getContent();
        $this->assertStringContainsString($req->request_number, $html);
        $this->assertStringContainsString('Submitted', $html);
        foreach (['qa-visitor@example.test', '1 QA Street', 'QA guard on duty', 'QA Keeper', 'QA small scratch'] as $private) {
            $this->assertStringNotContainsString($private, $html, $private);
        }
        $this->get('/request-to-exhibit/receipt/'.str_repeat('a', 40))->assertNotFound();
    }

    private function approvedExternal(): object
    {
        $item = $this->item();
        $this->submitAsGuest($item);
        $req = DB::table('artwork_request')->where('requester_email', 'qa-visitor@example.test')->orderByDesc('id')->first();
        $rowId = (int) DB::table('artwork_request_object')->where('request_id', $req->id)->value('id');
        $staff = $this->user();
        $this->staff($staff)->post(route('artwork-request.review'), ['request_id' => $req->id, 'decision' => [$rowId => 'approved'], 'review_notes' => 'QA ok'])
            ->assertRedirect(route('artwork-request.review'));
        $req = DB::table('artwork_request')->where('id', $req->id)->first();
        $req->staff = $staff;
        $req->item = $item;
        $req->row_id = $rowId;

        return $req;
    }

    public function test_approval_leads_to_a_formal_loan_or_an_internal_placement(): void
    {
        $a = $this->approvedExternal();
        $this->assertSame('approved', $a->status);
        $this->staff($a->staff)->post(route('artwork-request.route', ['id' => $a->id]), ['route' => 'loan'])
            ->assertRedirect(route('artwork-request.view', ['id' => $a->id]));
        $a2 = DB::table('artwork_request')->where('id', $a->id)->first();
        $this->assertNotNull($a2->loan_id);
        $this->assertSame('loan', $a2->approval_route);
        $loan = DB::table('ahg_loan')->where('id', $a2->loan_id)->first();
        $this->assertSame('QA Town Library', $loan->partner_institution);
        $this->assertSame('1 QA Street', $loan->partner_address);

        $b = $this->approvedExternal();
        $this->staff($b->staff)->post(route('artwork-request.route', ['id' => $b->id]), ['route' => 'placement']);
        $b2 = DB::table('artwork_request')->where('id', $b->id)->first();
        $this->assertSame('placement', $b2->approval_route);
        $this->assertNull($b2->loan_id);
        $page = $this->staff($b->staff)->get(route('artwork-request.view', ['id' => $b->id]))->assertOk()->getContent();
        $this->assertStringContainsString(route('loan.handover', ['placement', $b->id, 'out']), $page);
    }

    public function test_handover_document_renders_filled_in(): void
    {
        $a = $this->approvedExternal();
        $html = $this->staff($a->staff)->get(route('loan.handover', ['placement', $a->id, 'out']))->assertOk()->getContent();
        foreach (['QA exhibit item '.$a->item['id'], 'QA-RTE-'.$a->item['id'], '1 QA Street', 'QA Hall', 'QA Keeper',
            'QA guard on duty', 'QA nail-to-nail cover', 'QA small scratch '.$a->item['id'], 'good', $a->requested_from] as $text) {
            $this->assertStringContainsString(e($text), $html, $text);
        }
        $this->assertStringContainsString('name="signed_copy"', $html);
        $this->assertStringContainsString('name="handed_by_name"', $html);
        $this->assertStringContainsString('name="received_by_name"', $html);
        $this->assertStringContainsString('name="remarks['.$a->item['id'].']"', $html);
    }

    public function test_item_cannot_be_handed_over_unsigned_without_a_reason(): void
    {
        $a = $this->approvedExternal();
        $this->staff($a->staff)->post(route('artwork-request.issue', ['id' => $a->id]), ['works' => [$a->row_id]])->assertSessionHas('error');
        $this->assertSame('approved', DB::table('artwork_request_object')->where('id', $a->row_id)->value('status'));

        $this->staff($a->staff)->post(route('artwork-request.issue', ['id' => $a->id]), ['works' => [$a->row_id], 'handover_waiver' => 'QA courier collected before signing']);
        $this->assertSame('issued', DB::table('artwork_request_object')->where('id', $a->row_id)->value('status'));
        $this->assertSame('QA courier collected before signing', DB::table('ahg_loan_handover')->where('subject_type', 'placement')->where('subject_id', $a->id)->value('waiver_reason'));

        // The same gate on a formal loan: dispatch needs the signed document or a reason.
        $b = $this->approvedExternal();
        $this->staff($b->staff)->post(route('artwork-request.route', ['id' => $b->id]), ['route' => 'loan']);
        $loanId = (int) DB::table('artwork_request')->where('id', $b->id)->value('loan_id');
        DB::table('ahg_loan')->where('id', $loanId)->update(['status' => 'preparing']);
        $this->staff($b->staff)->post(route('loan.transition', $loanId), ['new_status' => 'dispatched'])->assertSessionHas('error');
        $this->assertSame('preparing', DB::table('ahg_loan')->where('id', $loanId)->value('status'));
        $this->staff($b->staff)->post(route('loan.transition', $loanId), ['new_status' => 'dispatched', 'handover_waiver' => 'QA reason']);
        $this->assertSame('dispatched', DB::table('ahg_loan')->where('id', $loanId)->value('status'));
    }

    public function test_internal_placement_needs_no_handover_unless_the_site_says_so(): void
    {
        $staff = $this->user();
        $item = $this->item();
        $rid = Requests::create(['requester_user_id' => $staff->id, 'requester_name' => 'qa', 'requested_from' => '2027-03-01', 'requested_to' => '2027-03-31'], [$item['id']]);
        $row = (int) DB::table('artwork_request_object')->where('request_id', $rid)->value('id');
        Requests::decide($rid, [$row => 'approved'], null, $staff->id);
        $this->assertFalse(HandoverService::required(HandoverService::subject('placement', $rid)));
        AhgSettingsService::set('artwork_handover_required_internal', '1', 'artwork_request');
        $this->assertTrue(HandoverService::required(HandoverService::subject('placement', $rid)));
    }

    public function test_signing_out_and_back_with_condition(): void
    {
        $a = $this->approvedExternal();
        $this->cleanup[] = LoanService::documentsRoot().'/handover/placement-'.$a->id;
        $itemId = $a->item['id'];

        // Return cannot be signed before the handover out.
        $this->staff($a->staff)->post(route('loan.handover.sign', ['placement', $a->id, 'return']), [
            'handed_by_name' => 'QA Keeper', 'handed_by_date' => '2027-02-01', 'received_by_name' => 'QA Registrar', 'received_by_date' => '2027-02-01',
            'signed_copy' => UploadedFile::fake()->create('return.pdf', 5, 'application/pdf'),
        ])->assertSessionHasErrors('signed_copy');

        $this->staff($a->staff)->post(route('loan.handover.sign', ['placement', $a->id, 'out']), [
            'handed_by_name' => 'QA Registrar', 'handed_by_date' => '2027-01-01', 'received_by_name' => 'QA Keeper', 'received_by_date' => '2027-01-01',
            'remarks' => [$itemId => 'QA frame corner chipped'], 'signed_copy' => UploadedFile::fake()->create('signed.pdf', 5, 'application/pdf'),
        ])->assertRedirect(route('loan.handover', ['placement', $a->id, 'out']));
        $out = DB::table('ahg_loan_handover')->where('subject_type', 'placement')->where('subject_id', $a->id)->where('direction', 'out')->first();
        $this->assertSame('signed', $out->status);
        $this->assertSame('QA Registrar', $out->handed_by_name);
        $this->assertSame('QA Keeper', $out->received_by_name);
        $items = json_decode($out->items_json, true);
        $this->assertSame('QA frame corner chipped', $items[0]['remarks']);
        $this->assertSame('good', $items[0]['condition']['rating']);
        $this->staff($a->staff)->get(route('loan.handover.file', $out->id))->assertOk();

        // Signed: handing over needs no reason now.
        $this->staff($a->staff)->post(route('artwork-request.issue', ['id' => $a->id]), ['works' => [$a->row_id]]);
        $this->assertSame('issued', DB::table('artwork_request_object')->where('id', $a->row_id)->value('status'));

        $this->staff($a->staff)->post(route('loan.handover.sign', ['placement', $a->id, 'return']), [
            'handed_by_name' => 'QA Keeper', 'handed_by_date' => '2027-02-01', 'received_by_name' => 'QA Registrar', 'received_by_date' => '2027-02-01',
            'remarks' => [$itemId => 'QA returned as handed over'], 'signed_copy' => UploadedFile::fake()->create('return.pdf', 5, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $back = DB::table('ahg_loan_handover')->where('subject_type', 'placement')->where('subject_id', $a->id)->where('direction', 'return')->first();
        $this->assertSame('QA returned as handed over', json_decode($back->items_json, true)[0]['remarks']);

        $page = $this->staff($a->staff)->get(route('loan.handover', ['placement', $a->id, 'return']))->assertOk()->getContent();
        $this->assertStringContainsString('signed by QA Registrar and QA Keeper', $page);
        $this->assertStringContainsString('signed by QA Keeper and QA Registrar', $page);
    }
}
