<?php

namespace Tests\Feature;

use AhgCore\Services\AclService;
use AhgTransfer\Support\TransferAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/** heratio#1855: administrators set up transferring bodies, destinations and records officers on a screen. */
class TransferSetup1855Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function plainUser(): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        $name = 'qa-officer-'.$id;
        DB::table('user')->insert(['id' => $id, 'username' => $name, 'email' => $name.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);

        return [$id, $name];
    }

    public function test_bodies_destinations_and_officers_are_set_up_on_screen(): void
    {
        $this->assertNotNull(TransferAccess::officerGroupId(), 'the migration sets up the records officer group');
        $this->signInAsAdmin();
        $this->get(route('transfer.setup'))->assertOk()->assertSee('Transferring bodies');

        $this->post(route('transfer.setup.bodies.store'), ['code' => 'QA-DEPT-1855', 'name' => 'QA Department of Water', 'is_active' => 1])->assertRedirect(route('transfer.setup'));
        $body = (int) DB::table('transfer_body')->where('code', 'QA-DEPT-1855')->value('id');
        $this->post(route('transfer.setup.bodies.store'), ['code' => 'QA-DEPT-1855', 'name' => 'Duplicate'])->assertSessionHasErrors('code');

        $level = (string) DB::table('ahg_dropdown')->where('taxonomy', 'transfer_destination_level')->value('code');
        $this->post(route('transfer.setup.destinations.store'), ['code' => 'QA-ARCH-1855', 'name' => 'QA Provincial Archive', 'level' => $level, 'packager' => 'manifest', 'is_active' => 1])->assertRedirect();
        $this->assertTrue(DB::table('transfer_destination')->where('code', 'QA-ARCH-1855')->exists());
        $this->post(route('transfer.setup.destinations.store'), ['code' => 'QA-ARCH-X', 'name' => 'Bad', 'level' => $level, 'packager' => 'no-such-packager'])->assertSessionHasErrors('packager');

        [$uid, $username] = $this->plainUser();
        $this->post(route('transfer.setup.officers.add', $body), ['username' => $username])->assertRedirect();
        AclService::forgetUser();
        $this->assertTrue(TransferAccess::isOfficer($uid));
        $this->assertSame([$body], TransferAccess::bodyIds($uid));
        $this->get(route('transfer.setup'))->assertSee($username);
        $this->post(route('transfer.setup.officers.add', $body), ['username' => 'nobody-'.$uid])->assertSessionHasErrors('username');

        $this->delete(route('transfer.setup.officers.remove', [$body, $uid]))->assertRedirect();
        AclService::forgetUser();
        $this->assertFalse(TransferAccess::isOfficer($uid), 'removed from the group when an officer of no other body');
    }

    public function test_a_non_administrator_cannot_open_set_up(): void
    {
        [$uid] = $this->plainUser();
        $this->actingAs(\AhgCore\Models\User::findOrFail($uid));
        $r = $this->get(route('transfer.setup'));
        $this->assertContains($r->status(), [302, 403]);
        $this->post(route('transfer.setup.bodies.store'), ['code' => 'QA-HACK', 'name' => 'x']);
        $this->assertFalse(DB::table('transfer_body')->where('code', 'QA-HACK')->exists());
    }
}
