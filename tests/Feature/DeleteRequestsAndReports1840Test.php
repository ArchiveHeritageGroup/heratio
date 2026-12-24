<?php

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
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * heratio#1840: staff can delete artwork requests and condition reports from
 * their pages; requesters can withdraw their own request before a decision;
 * a request that became a loan, or has works still out, is refused.
 */
class DeleteRequestsAndReports1840Test extends TestCase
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
        DB::table('user')->insert(['id' => $id, 'username' => 'd1840-'.$id, 'email' => uniqid('d1840-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $admin ? 100 : 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u): self
    {
        AclService::forgetUser();

        return $this->actingAs($u)->withoutMiddleware([VerifyCsrfToken::class]);
    }

    private function work(): int
    {
        $lft = random_int(950000000, 959000000) * 2;
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "D1840-$io", 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => "Delete test work $io"]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => "d1840-rec-$io"]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $io, 'type_id' => 158, 'status_id' => 160]);

        return $io;
    }

    private function request(User $requester, int $io): int
    {
        return Requests::create([
            'requester_user_id' => $requester->id, 'requester_name' => $requester->username,
            'requester_email' => 'r@example.test', 'department' => 'Law Faculty', 'purpose' => 'office',
            'requested_from' => '2026-01-05', 'requested_to' => '2026-02-05', 'placement_building' => 'G1',
        ], [$io], true);
    }

    private function exists(int $rid): bool
    {
        return DB::table('artwork_request')->where('id', $rid)->exists();
    }

    public function test_an_administrator_deletes_a_request_with_its_works_and_log_and_it_is_audited(): void
    {
        $rid = $this->request($this->user(), $this->work());
        $admin = $this->user(true);

        $this->as($admin)->get(route('artwork-request.view', $rid))->assertOk()->assertSee(route('artwork-request.destroy', $rid), false);
        $this->as($admin)->post(route('artwork-request.destroy', $rid))->assertRedirect(route('artwork-request.index'));

        $this->assertFalse($this->exists($rid));
        $this->assertSame(0, DB::table('artwork_request_object')->where('request_id', $rid)->count());
        $this->assertSame(0, DB::table('artwork_request_log')->where('request_id', $rid)->count());
        if (Schema::hasTable('ahg_audit_log')) {
            $this->assertTrue(DB::table('ahg_audit_log')->where('entity_type', 'artwork_request')->where('entity_id', $rid)->where('action', 'delete')->exists());
        }
    }

    public function test_a_requester_withdraws_their_own_pending_request_but_not_a_decided_one(): void
    {
        $me = $this->user();
        $pending = $this->request($me, $this->work());
        $this->as($me)->post(route('artwork-request.destroy', $pending))->assertRedirect(route('artwork-request.index'));
        $this->assertFalse($this->exists($pending));

        $decided = $this->request($me, $this->work());
        DB::table('artwork_request')->where('id', $decided)->update(['status' => 'approved']);
        $this->as($me)->get(route('artwork-request.view', $decided))->assertOk()->assertDontSee(route('artwork-request.destroy', $decided), false);
        $this->as($me)->post(route('artwork-request.destroy', $decided))->assertRedirect(route('artwork-request.view', $decided));
        $this->assertTrue($this->exists($decided));
    }

    public function test_someone_else_gets_404_and_a_request_with_a_loan_or_works_out_is_kept(): void
    {
        $rid = $this->request($this->user(), $this->work());
        $this->as($this->user())->post(route('artwork-request.destroy', $rid))->assertNotFound();
        $this->assertTrue($this->exists($rid));

        $admin = $this->user(true);
        DB::table('artwork_request_object')->where('request_id', $rid)->update(['issued_at' => now(), 'returned_at' => null]);
        $this->as($admin)->post(route('artwork-request.destroy', $rid))->assertRedirect(route('artwork-request.view', $rid))->assertSessionHas('error');
        $this->assertTrue($this->exists($rid));

        DB::table('artwork_request_object')->where('request_id', $rid)->update(['returned_at' => now()]);
        DB::table('artwork_request')->where('id', $rid)->update(['loan_id' => 999999999]);
        $this->as($admin)->post(route('artwork-request.destroy', $rid))->assertSessionHas('error');
        $this->assertTrue($this->exists($rid));
    }

    private function report(int $io): int
    {
        $id = (int) DB::table('condition_report')->insertGetId([
            'information_object_id' => $io, 'assessment_date' => '2026-12-01', 'overall_rating' => 'good',
            'summary' => 'Delete test report', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('condition_damage')->insert(['condition_report_id' => $id, 'damage_type' => 'tear', 'created_at' => now()]);

        return $id;
    }

    public function test_an_administrator_deletes_a_condition_report_with_its_damages(): void
    {
        $io = $this->work();
        $id = $this->report($io);
        $admin = $this->user(true);

        $this->as($admin)->get(route('io.condition.show', $id))->assertOk()->assertSee(route('io.condition.destroy', $id), false);
        $this->as($admin)->post(route('io.condition.destroy', $id))->assertRedirect(route('io.condition', "d1840-rec-$io"));

        $this->assertFalse(DB::table('condition_report')->where('id', $id)->exists());
        $this->assertSame(0, DB::table('condition_damage')->where('condition_report_id', $id)->count());
    }

    public function test_a_reader_cannot_delete_a_condition_report(): void
    {
        $id = $this->report($this->work());

        $this->as($this->user())->get(route('io.condition.show', $id))->assertDontSee(route('io.condition.destroy', $id), false);
        $this->as($this->user())->post(route('io.condition.destroy', $id))->assertForbidden();
        $this->assertTrue(DB::table('condition_report')->where('id', $id)->exists());
    }
}
