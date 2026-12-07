<?php

/**
 * ArtworkRequestPlacementTest - artwork placement requests: who may read a
 * request, how a placement starts and ends (by hand or through its loan), the
 * clash check against finished loans, and starting a request from a work.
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

class ArtworkRequestPlacementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        AclService::forgetUser();
    }

    private function user(bool $admin = false): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'arp-'.$id, 'email' => uniqid('arp-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $admin ? 100 : 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u): self
    {
        AclService::forgetUser();

        return $this->actingAs($u)->withoutMiddleware([VerifyCsrfToken::class]);
    }

    private function work(string $title = 'Placement test work'): int
    {
        $lft = random_int(940000000, 949000000) * 2;
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "ARP-$io", 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => "$title $io"]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => "arp-rec-$io"]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $io, 'type_id' => 158, 'status_id' => 160]);

        return $io;
    }

    /** A submitted request by $requester for $io, in the past so it is overdue. */
    private function request(User $requester, int $io, string $from = '2026-01-05', string $to = '2026-02-05'): int
    {
        return Requests::create([
            'requester_user_id' => $requester->id,
            'requester_name' => $requester->username,
            'requester_email' => 'requester-secret@example.test',
            'department' => 'Law Faculty',
            'purpose' => 'office',
            'requested_from' => $from,
            'requested_to' => $to,
            'placement_building' => 'Building G1',
            'placement_room' => '201',
            'placement_occupant' => 'Prof Occupant',
        ], [$io], true);
    }

    /** Approved and handed to a loan; returns [requestId, loanId]. */
    private function approvedWithLoan(User $requester, User $admin, int $io): array
    {
        $rid = $this->request($requester, $io);
        $aro = DB::table('artwork_request_object')->where('request_id', $rid)->value('id');
        Requests::decide($rid, [$aro => 'approved'], 'ok', $admin->id);
        $loanId = Requests::createLoan($rid, $admin->id);
        $this->assertNotNull($loanId);

        return [$rid, $loanId];
    }

    private function placementIds(): array
    {
        return array_map(fn ($p) => (int) $p->id, Requests::placements());
    }

    private function overdueRequestIds(): array
    {
        return array_map(fn ($r) => (int) $r->id, Requests::overdueNeedingReminder(7));
    }

    // ---------------------------------------------------------------- 1. access

    public function test_unrelated_signed_in_user_cannot_open_a_request(): void
    {
        $requester = $this->user();
        $other = $this->user();
        $rid = $this->request($requester, $this->work());

        $res = $this->as($other)->get(route('artwork-request.view', ['id' => $rid]));
        $res->assertNotFound();
        $this->assertStringNotContainsString('requester-secret@example.test', $res->getContent());
    }

    public function test_requester_can_open_own_request(): void
    {
        $requester = $this->user();
        $rid = $this->request($requester, $this->work());

        $this->as($requester)->get(route('artwork-request.view', ['id' => $rid]))
            ->assertOk()->assertSee('requester-secret@example.test');
    }

    public function test_administrator_can_open_a_request(): void
    {
        $rid = $this->request($this->user(), $this->work());

        $this->as($this->user(true))->get(route('artwork-request.view', ['id' => $rid]))->assertOk();
    }

    public function test_active_approver_can_open_a_request(): void
    {
        $approver = $this->user();
        DB::table('artwork_request_approver')->insert(['user_id' => $approver->id, 'department' => null, 'active' => 1, 'email_notifications' => 0]);
        $rid = $this->request($this->user(), $this->work());

        $this->as($approver)->get(route('artwork-request.view', ['id' => $rid]))->assertOk();
    }

    public function test_availability_does_not_name_other_requesters_to_plain_users(): void
    {
        $io = $this->work();
        $this->request($this->user(), $io, '2027-05-01', '2027-05-31');

        $json = $this->as($this->user())->getJson(route('artwork-request.availability', ['object_id' => $io, 'from' => '2027-05-10', 'to' => '2027-05-12']))
            ->assertOk()->json();
        $this->assertFalse($json['free']);
        $this->assertStringNotContainsString('arp-', json_encode($json));
    }

    // -------------------------------------------------- 2. placement ends

    public function test_issue_and_return_end_the_placement(): void
    {
        $admin = $this->user(true);
        $io = $this->work();
        [$rid] = $this->approvedWithLoan($this->user(), $admin, $io);
        $aro = (int) DB::table('artwork_request_object')->where('request_id', $rid)->value('id');

        $this->as($admin)->post(route('artwork-request.issue', ['id' => $rid]), ['works' => [$aro]])->assertRedirect();
        $row = DB::table('artwork_request_object')->find($aro);
        $this->assertSame('issued', $row->status);
        $this->assertNotNull($row->issued_at);
        $this->assertContains($aro, $this->placementIds());
        $this->assertContains($rid, $this->overdueRequestIds());

        $this->as($admin)->post(route('artwork-request.return', ['id' => $rid]), ['works' => [$aro]])->assertRedirect();
        $row = DB::table('artwork_request_object')->find($aro);
        $this->assertSame('returned', $row->status);
        $this->assertNotNull($row->returned_at);
        $this->assertSame('returned', DB::table('artwork_request')->where('id', $rid)->value('status'));
        $this->assertNotContains($aro, $this->placementIds(), 'a returned work must leave /placements');
        $this->assertNotContains($rid, $this->overdueRequestIds(), 'a returned work must stop getting reminders');
        $this->assertSame([], Requests::findConflicts($io, '2026-01-10', '2026-01-20'), 'a returned work must be free again');

        $this->as($admin)->get(route('artwork-request.placements'))->assertOk()->assertDontSee("Placement test work $io");
    }

    public function test_plain_user_cannot_issue_or_return(): void
    {
        [$rid] = $this->approvedWithLoan($this->user(), $this->user(true), $this->work());

        $this->as($this->user())->post(route('artwork-request.return', ['id' => $rid]))->assertForbidden();
        $this->assertSame(0, DB::table('artwork_request_object')->where('request_id', $rid)->where('status', 'returned')->count());
    }

    public function test_returning_the_linked_loan_ends_the_placement(): void
    {
        $admin = $this->user(true);
        $io = $this->work();
        [$rid, $loanId] = $this->approvedWithLoan($this->user(), $admin, $io);
        $aro = (int) DB::table('artwork_request_object')->where('request_id', $rid)->value('id');
        $this->assertContains($aro, $this->placementIds());

        // Returned and closed on the loan record, outside this package.
        DB::table('ahg_loan')->where('id', $loanId)->update(['status' => 'closed', 'return_date' => '2026-02-03']);

        $this->assertNotContains($aro, $this->placementIds());
        $this->assertNotContains($rid, $this->overdueRequestIds());
        $this->assertSame([], Requests::findConflicts($io, '2026-01-10', '2026-01-20'));
        $row = DB::table('artwork_request_object')->find($aro);
        $this->assertSame('returned', $row->status);
        $this->assertSame('2026-02-03', substr((string) $row->returned_at, 0, 10));
    }

    // -------------------------------------------------------- 3. clash check

    public function test_closed_and_rejected_loans_do_not_clash_but_live_ones_do(): void
    {
        $io = $this->work();

        foreach (['closed', 'rejected', 'returned', 'cancelled', 'on_loan'] as $status) {
            $lid = DB::table('ahg_loan')->insertGetId([
                'loan_number' => 'ARP-'.$status.'-'.uniqid(), 'loan_type' => 'out', 'sector' => 'gallery',
                'partner_institution' => 'Partner '.$status, 'status' => $status,
                'start_date' => '2027-03-01', 'end_date' => '2027-04-30', 'created_at' => now(),
            ]);
            DB::table('ahg_loan_object')->insert(['loan_id' => $lid, 'information_object_id' => $io, 'status' => 'approved']);
        }

        $clashes = Requests::findConflicts($io, '2027-03-10', '2027-03-20');
        $this->assertCount(1, $clashes);
        $this->assertSame('On loan to Partner on_loan', $clashes[0]['detail']);
    }

    public function test_withdrawn_exhibition_object_no_longer_clashes(): void
    {
        $io = $this->work();
        $eid = (int) DB::table('exhibition')->insertGetId(['title' => 'ARP clash show '.uniqid(), 'opening_date' => '2027-07-01', 'closing_date' => '2027-08-31']);
        $eoId = (int) DB::table('exhibition_object')->insertGetId(['exhibition_id' => $eid, 'information_object_id' => $io]);

        $this->assertCount(1, Requests::findConflicts($io, '2027-07-10', '2027-07-20'), 'a current exhibition object clashes');

        DB::table('exhibition_object')->where('id', $eoId)->update(['withdrawn_at' => now()]);
        $this->assertSame([], Requests::findConflicts($io, '2027-07-10', '2027-07-20'));
    }

    // ------------------------------------------- clash notes name nobody

    public function test_requester_sees_clash_note_without_other_requesters_name(): void
    {
        $io = $this->work();
        $first = $this->user();
        $this->request($first, $io, '2027-09-01', '2027-09-30');
        $second = $this->user();
        $rid = $this->request($second, $io, '2027-09-10', '2027-09-20');
        $firstNumber = DB::table('artwork_request')->where('requester_user_id', $first->id)->value('request_number');

        // Stored in full, for reviewers.
        $this->assertStringContainsString($first->username, (string) DB::table('artwork_request_object')->where('request_id', $rid)->value('conflict_note'));

        $this->as($second)->get(route('artwork-request.view', ['id' => $rid]))->assertOk()
            ->assertSee(Requests::REQUEST_CLASH_SAFE)
            ->assertDontSee($first->username)
            ->assertDontSee($firstNumber);
    }

    public function test_reviewer_sees_clash_note_in_full(): void
    {
        $io = $this->work();
        $first = $this->user();
        $this->request($first, $io, '2027-10-01', '2027-10-30');
        $rid = $this->request($this->user(), $io, '2027-10-10', '2027-10-20');

        $this->as($this->user(true))->get(route('artwork-request.view', ['id' => $rid]))->assertOk()
            ->assertSee('Requested by '.$first->username);
    }

    public function test_old_stored_notes_are_shown_safely(): void
    {
        $this->assertSame(
            Requests::REQUEST_CLASH_SAFE.'; On loan to Partner X',
            Requests::conflictNoteFor('Requested by jdoe (approved); Requested by asmith (submitted); On loan to Partner X', false)
        );
        $this->assertSame('Requested by jdoe (approved)', Requests::conflictNoteFor('Requested by jdoe (approved)', true));
    }

    public function test_request_created_loan_has_a_valid_loan_purpose(): void
    {
        $sql = file_get_contents(base_path('packages/ahg-loan/database/seed_dropdowns.sql'));
        foreach (array_merge(array_keys(Requests::PURPOSE_FALLBACK), ['office']) as $code) {
            $this->assertMatchesRegularExpression("/\\('loan_purpose',[^)]*'".preg_quote($code, '/')."'/", $sql, "loan_purpose seed lacks $code");
            $this->assertTrue(
                $code === 'other' || array_key_exists($code, Requests::LOAN_PURPOSES),
                "migration does not add $code to loan_purpose"
            );
        }
    }

    // --------------------------------------------- 4. start from an artwork

    public function test_new_request_form_preselects_the_work_from_object_id(): void
    {
        $io = $this->work('Preselected artwork');

        $this->as($this->user())->get(route('artwork-request.new', ['object_id' => $io]))
            ->assertOk()
            ->assertSee("Preselected artwork $io")
            ->assertSee('name="object_ids[]" value="'.$io.'"', false);
    }

    public function test_work_search_finds_by_title_and_identifier(): void
    {
        $io = $this->work('Searchable lithograph');
        $u = $this->user();

        $this->as($u)->getJson(route('artwork-request.works', ['q' => 'Searchable lithograph']))
            ->assertOk()->assertJsonFragment(['id' => $io]);
        $this->as($u)->getJson(route('artwork-request.works', ['q' => "ARP-$io"]))
            ->assertOk()->assertJsonFragment(['id' => $io, 'identifier' => "ARP-$io"]);
    }

    public function test_purpose_list_comes_from_the_dropdown_manager(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'artwork_request_purpose')->delete();
        DB::table('ahg_dropdown')->insert([
            'taxonomy' => 'artwork_request_purpose', 'taxonomy_label' => 'Artwork request purpose',
            'code' => 'reception', 'label' => 'Reception area', 'sort_order' => 1, 'is_active' => 1,
        ]);

        $this->as($this->user())->get(route('artwork-request.new'))
            ->assertOk()->assertSee('<option value="reception"', false)->assertSee('Reception area');
    }

    public function test_purpose_fallback_keeps_the_stored_codes(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'artwork_request_purpose')->delete();

        $this->assertSame(['office', 'boardroom', 'shared workspace', 'event', 'other'], array_keys(Requests::purposeOptions()));
    }
}
