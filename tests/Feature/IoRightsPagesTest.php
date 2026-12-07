<?php

/**
 * IoRightsPagesTest - pins what the record rights pages do (/rights/extended,
 * /rights/manage, /rights/embargo, /rights/export) while their service moves
 * from ahg-information-object-manage into ahg-extended-rights.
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
use AhgCore\Services\ClosureMaintenanceService;
use AhgCore\Support\EmbargoScope;
use AhgInformationObjectManage\Services\InformationObjectService as Io;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IoRightsPagesTest extends TestCase
{
    use DatabaseTransactions;

    private int $io;

    private string $slug;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->io = Io::create(['title' => 'ZZ Rights pages record'], 'en');
        $this->slug = (string) DB::table('slug')->where('object_id', $this->io)->value('slug');
        $this->assertNotSame('', $this->slug, 'the record has a slug');

        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'iorp-'.$id, 'email' => uniqid('iorp-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        AclService::forgetUser();
        $this->admin = User::findOrFail($id);
        $this->actingAs($this->admin);
    }

    private function child(): int
    {
        $child = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $child, 'parent_id' => $this->io, 'lft' => null, 'rgt' => null, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $child, 'culture' => 'en', 'title' => 'ZZ Rights child']);
        app(ClosureMaintenanceService::class)->addNode('information_object', $child, $this->io);

        return $child;
    }

    private function embargoes(int $objectId)
    {
        return DB::table('embargo')->where('object_id', $objectId)->orderBy('id')->get();
    }

    public function test_the_rights_pages_render(): void
    {
        foreach (['/rights/extended/', '/rights/manage/', '/rights/embargo/'] as $path) {
            $this->get($path.$this->slug)->assertOk();
        }
    }

    public function test_an_embargo_keeps_the_typed_reason_and_is_in_force(): void
    {
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'full',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'reason' => 'Donor asked for closure until probate',
            'notify_on_expiry' => 1,
            'notify_days_before' => 14,
        ])->assertRedirect();

        $rows = $this->embargoes($this->io);
        $this->assertCount(1, $rows);
        $e = $rows->first();
        $this->assertSame('full', $e->embargo_type);
        $this->assertSame('Donor asked for closure until probate', $e->reason);
        $this->assertSame('active', $e->status);
        $this->assertSame(1, (int) $e->is_active);
        $this->assertSame(1, (int) $e->notify_on_expiry);
        $this->assertSame(14, (int) $e->notify_days_before);
        $this->assertSame($this->admin->id, (int) $e->created_by);
        $this->assertSame(1, EmbargoScope::current(DB::table('embargo'))->where('object_id', $this->io)->count());

        // The better behaviour kept from the shared service: an audit trail.
        $this->assertTrue(DB::table('embargo_audit')->where('embargo_id', $e->id)->where('action', 'create')->exists());

        // Pages that read the embargo still render, and the export carries it.
        $this->get('/rights/embargo/'.$this->slug)->assertOk()->assertSee('Donor asked for closure until probate');
        $json = json_decode($this->get('/rights/export/'.$this->slug)->assertOk()->getContent(), true);
        $this->assertSame('ArchiveComponent', $json['@type']);
        $this->assertSame('full', $json['accessRestriction']['value']);
    }

    public function test_a_future_embargo_is_pending_but_enforced_once_it_starts(): void
    {
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'full',
            'start_date' => now()->addWeek()->toDateString(),
        ])->assertRedirect();

        $e = $this->embargoes($this->io)->first();
        $this->assertSame('pending', $e->status);
        // is_active stays 1 so EmbargoScope enforces it from its start date (heratio#1588).
        $this->assertSame(1, (int) $e->is_active);
    }

    public function test_editing_an_embargo_changes_it_in_place_and_can_make_it_perpetual(): void
    {
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'full',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'reason' => 'First wording',
        ])->assertRedirect();
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'metadata_only',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'reason' => 'Second wording about privacy of a living person',
            'is_perpetual' => 1,
        ])->assertRedirect();

        $rows = $this->embargoes($this->io);
        $this->assertCount(1, $rows, 'edited, not added beside');
        $e = $rows->first();
        $this->assertSame('metadata_only', $e->embargo_type);
        $this->assertSame('Second wording about privacy of a living person', $e->reason, 'the typed reason is kept, not reduced to a category');
        $this->assertNull($e->end_date, 'a perpetual embargo has no end date');
        $this->assertSame(1, (int) $e->is_perpetual);
    }

    public function test_an_embargo_can_be_applied_to_the_children(): void
    {
        $child = $this->child();
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'full',
            'start_date' => now()->subDay()->toDateString(),
            'reason' => 'Whole series closed',
            'apply_to_children' => 1,
        ])->assertRedirect()->assertSessionHas('notice', 'Embargo created for 2 record(s).');

        $this->assertCount(1, $this->embargoes($this->io));
        $this->assertSame('Whole series closed', $this->embargoes($child)->first()->reason);
        $this->get('/rights/embargo/'.$this->slug)->assertOk();
    }

    public function test_lifting_an_embargo_ends_it(): void
    {
        $this->post('/rights/embargo/'.$this->slug.'/store', [
            'embargo_type' => 'full',
            'start_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();
        $id = (int) $this->embargoes($this->io)->first()->id;

        $this->post('/rights/embargo/'.$id.'/lift', ['lift_reason' => 'Donor consented'])->assertRedirect();

        $e = DB::table('embargo')->where('id', $id)->first();
        $this->assertSame('lifted', $e->status);
        $this->assertSame(0, (int) $e->is_active);
        $this->assertSame($this->admin->id, (int) $e->lifted_by);
        $this->assertSame('Donor consented', $e->lift_reason);
        $this->assertSame(0, EmbargoScope::current(DB::table('embargo'))->where('object_id', $this->io)->count());
        $this->assertTrue(DB::table('embargo_audit')->where('embargo_id', $id)->where('action', 'lift')->exists());
    }

    public function test_extended_rights_save_update_and_clear(): void
    {
        $this->post('/rights/extended/'.$this->slug.'/store', [
            'rights_holder' => 'Estate of A. Writer',
            'rights_note' => 'First note',
            'usage_conditions' => 'Cite the estate',
            'copyright_notice' => '(c) Estate',
        ])->assertRedirect();

        $rows = DB::table('rights_record')->where('object_id', $this->io)->get();
        $this->assertCount(1, $rows);
        $this->assertSame('Estate of A. Writer', $rows[0]->copyright_holder);
        $this->assertSame('copyright', $rows[0]->basis);
        $this->assertSame('First note', DB::table('rights_record_i18n')->where('id', $rows[0]->id)->value('rights_note'));

        $this->post('/rights/extended/'.$this->slug.'/store', [
            'rights_holder' => 'Estate of A. Writer',
            'rights_note' => 'Second note',
        ])->assertRedirect();
        $this->assertSame(1, DB::table('rights_record')->where('object_id', $this->io)->count(), 'the primary record is updated');
        $this->assertSame('Second note', DB::table('rights_record_i18n')->where('id', $rows[0]->id)->value('rights_note'));

        $this->get('/rights/extended/'.$this->slug)->assertOk();
        $this->get('/rights/manage/'.$this->slug)->assertOk();
        $this->get('/'.$this->slug)->assertOk();

        $this->post('/rights/extended/'.$this->slug.'/clear')->assertRedirect()->assertSessionHas('notice', 'Extended rights cleared (1 removed).');
        $this->assertSame(0, DB::table('rights_record')->where('object_id', $this->io)->count());
    }

    public function test_the_unified_form_saves_premis_rights_grants_and_an_embargo_and_edits_them(): void
    {
        $act = (int) DB::table('term')->where('taxonomy_id', 67)->value('id');
        $this->assertGreaterThan(0, $act, 'a PREMIS act term exists');
        $form = [
            'ext_rights_holder' => 'Holder',
            'premis_rights_note' => 'PREMIS note',
            'premis_start_date' => '2001-02-03',
            'premis_copyright_jurisdiction' => 'ZA',
            'granted' => [['act_id' => $act, 'restriction' => 1, 'notes' => 'Grant note']],
            'embargo_type' => 'full',
            'embargo_start_date' => now()->subDay()->toDateString(),
            'embargo_reason' => 'Unified form reason',
        ];
        $this->post('/rights/manage/'.$this->slug, $form)->assertRedirect();

        $rightsId = (int) DB::table('relation')->where('subject_id', $this->io)->where('type_id', 168)->value('object_id');
        $this->assertGreaterThan(0, $rightsId);
        $this->assertSame('ZA', DB::table('rights')->where('id', $rightsId)->value('copyright_jurisdiction'));
        $this->assertSame('PREMIS note', DB::table('rights_i18n')->where('id', $rightsId)->value('rights_note'));
        $this->assertSame('Grant note', DB::table('granted_right')->where('rights_id', $rightsId)->value('notes'));
        $this->assertSame('Unified form reason', $this->embargoes($this->io)->first()->reason);

        // Second save edits the same PREMIS right and the same embargo.
        $form['premis_rights_note'] = 'PREMIS note 2';
        $form['embargo_reason'] = 'Unified form reason 2';
        $this->post('/rights/manage/'.$this->slug, $form)->assertRedirect();
        $this->assertSame(1, DB::table('relation')->where('subject_id', $this->io)->where('type_id', 168)->count());
        $this->assertSame('PREMIS note 2', DB::table('rights_i18n')->where('id', $rightsId)->value('rights_note'));
        $this->assertCount(1, $this->embargoes($this->io));
        $this->assertSame('Unified form reason 2', $this->embargoes($this->io)->first()->reason);

        $this->get('/rights/manage/'.$this->slug)->assertOk()->assertSee('PREMIS note 2');
        $json = json_decode($this->get('/rights/export/'.$this->slug)->getContent(), true);
        $this->assertSame('PREMIS note 2', $json['rights'][0]['value']);
    }
}
