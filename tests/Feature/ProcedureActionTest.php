<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgSpectrum\Commands\SpectrumSeedWorkflowConfigs;
use AhgSpectrum\Services\ProcedureActionService;
use AhgStorageManage\Services\StorageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1817: the workflow page carries the procedure out. Each test submits
 * the form the page really renders and reads back what was stored.
 */
class ProcedureActionTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private int $object;

    private string $slug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();
        $this->object = $this->entity('QubitInformationObject', 'information_object', ['parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en'], ['title' => 'QA bronze figure'], 'information_object_i18n');
        $this->slug = (string) DB::table('slug')->where('object_id', $this->object)->value('slug');
        // The shipped step lists, whatever this database holds.
        foreach (['location_movement', 'object_entry', 'object_exit', 'inventory_control'] as $type) {
            DB::table('spectrum_workflow_config')->updateOrInsert(['procedure_type' => $type], [
                'name' => $type, 'config_json' => json_encode(SpectrumSeedWorkflowConfigs::getAllConfigs()[$type]['config']), 'is_active' => 1,
            ]);
        }
    }

    private function entity(string $class, string $table, array $row, array $i18n, string $i18nTable): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table($table)->insert(['id' => $id] + $row);
        DB::table($i18nTable)->insert(['id' => $id, 'culture' => 'en'] + $i18n);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-proc-'.$id]);

        return $id;
    }

    private function box(string $name): int
    {
        return $this->entity('QubitPhysicalObject', 'physical_object', ['source_culture' => 'en'], ['name' => $name, 'location' => 'Store 1'], 'physical_object_i18n');
    }

    private function page(string $type): string
    {
        return $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => $type]))->assertOk()->getContent();
    }

    private function submit(string $type, string $path, array $with = [])
    {
        $form = $this->formFromHtml($this->page($type), '/procedure/'.$this->slug.'/'.$path);

        return $this->post($form['action'], array_merge($form['fields'], $with));
    }

    private function boxes(): array
    {
        return array_map(fn ($c) => (int) $c->id, app(ProcedureActionService::class)->containers($this->object));
    }

    private function setState(string $type, string $state, int $assignee): void
    {
        DB::table('spectrum_workflow_state')->insert(['procedure_type' => $type, 'record_id' => $this->object, 'current_state' => $state, 'assigned_to' => $assignee, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function state(string $type): ?object
    {
        return DB::table('spectrum_workflow_state')->where('record_id', $this->object)->where('procedure_type', $type)->first();
    }

    public function test_a_move_updates_the_storage_link_the_place_and_the_history(): void
    {
        [$a, $b] = [$this->box('Crate A'), $this->box('Crate B')];
        StorageService::linkRecordToBox($this->object, $a);
        DB::table('information_object_physical_location')->insert(['information_object_id' => $this->object, 'physical_object_id' => $a, 'shelf' => '1', 'barcode' => 'QA-1']);
        $this->setState('location_movement', 'authorise_movement', (int) auth()->id());

        $this->submit('location_movement', 'move', ['to_container_id' => $b, 'shelf' => '4', 'row' => '2', 'position' => 'left', 'movement_reason' => 'storage_change', 'planned_return_date' => ''])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([$b], $this->boxes(), 'the storage screens see the new container only');
        $place = DB::table('information_object_physical_location')->where('information_object_id', $this->object)->first();
        $this->assertSame([$b, '4', '2', 'left', 'QA-1'], [(int) $place->physical_object_id, $place->shelf, $place->row, $place->position, $place->barcode]);
        $m = app(ProcedureActionService::class)->movements($this->object)[0];
        $this->assertSame(['Crate A', 'Crate B', 'storage_change', 'QA handler_name', 'QA removal_authorization'], [$m->from_name, $m->to_name, $m->movement_reason, $m->handler_name, $m->removal_authorization]);
        $this->assertSame(1, DB::table('spectrum_location')->where('object_id', $this->object)->where('is_current', 1)->count());
        // All four steps the form covers, and not the physical check after them.
        $this->assertSame('keep_movement_history', $this->state('location_movement')->current_state);
        $this->assertSame(4, DB::table('spectrum_workflow_history')->where('record_id', $this->object)->count());

        // A second move leaves from where the first one ended.
        $this->submit('location_movement', 'move', ['to_container_id' => $a, 'planned_return_date' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Crate B', app(ProcedureActionService::class)->movements($this->object)[0]->from_name);
        $this->get(route('ahgspectrum.report-movements'))->assertOk()->assertSee('Crate B')->assertSee('Storage Change');
    }

    public function test_a_record_that_was_moved_can_still_be_deleted(): void
    {
        [$a, $b] = [$this->box('Crate A'), $this->box('Crate B')];
        StorageService::linkRecordToBox($this->object, $a);
        $this->submit('location_movement', 'move', ['to_container_id' => $b, 'planned_return_date' => ''])->assertSessionHasNoErrors();
        $this->submit('location_movement', 'move', ['to_container_id' => $a, 'planned_return_date' => ''])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('spectrum_movement')->where('object_id', $this->object)->count());

        // Used to fail with a 500: the movements pointed at location rows the delete removed.
        $this->delete(route('informationobject.destroy', $this->slug))->assertRedirect();

        $this->assertFalse(DB::table('information_object')->where('id', $this->object)->exists());
        $this->assertSame(0, DB::table('spectrum_movement')->where('object_id', $this->object)->count());
        $this->assertSame(0, DB::table('spectrum_location')->where('object_id', $this->object)->count());
    }

    public function test_a_move_never_skips_the_authorisation_step(): void
    {
        $this->submit('location_movement', 'move', ['to_container_id' => $this->box('Crate A')])->assertSessionHasNoErrors();
        $this->assertCount(1, $this->boxes());
        $this->assertNull($this->state('location_movement'), 'authorising is a separate decision');
    }

    public function test_a_move_that_changes_nothing_is_refused(): void
    {
        $a = $this->box('Crate A');
        StorageService::linkRecordToBox($this->object, $a);
        $this->submit('location_movement', 'move', ['to_container_id' => $a, 'shelf' => '', 'row' => '', 'position' => ''])->assertSessionHasErrors('to_container_id');
        $this->assertSame(0, DB::table('spectrum_movement')->where('object_id', $this->object)->count());
    }

    public function test_an_object_in_two_containers_moves_out_of_the_chosen_one_only(): void
    {
        [$a, $b, $c] = [$this->box('Crate A'), $this->box('Crate B'), $this->box('Crate C')];
        StorageService::linkRecordToBox($this->object, $a);
        StorageService::linkRecordToBox($this->object, $b);
        DB::table('information_object_physical_location')->insert(['information_object_id' => $this->object, 'physical_object_id' => $a, 'shelf' => '1']);
        $this->submit('location_movement', 'move', ['from_container_id' => '', 'to_container_id' => $c])->assertSessionHasErrors('from_container_id');
        $this->submit('location_movement', 'move', ['from_container_id' => $b, 'to_container_id' => $c])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$a, $c], $this->boxes());
        $this->assertSame('1', DB::table('information_object_physical_location')->where('information_object_id', $this->object)->value('shelf'), 'the place in crate A is untouched');
    }

    public function test_object_entry_is_stored_with_a_number_and_a_printable_receipt(): void
    {
        $this->submit('object_entry', 'entry', ['complete_steps' => '1'])->assertSessionHasNoErrors();
        $e = DB::table('spectrum_object_entry')->where('object_id', $this->object)->first();
        $this->assertMatchesRegularExpression('/^OE-\d{4}-\d{4}$/', $e->entry_number);
        $this->assertSame(['QA depositor_name', 'QA entry_reason', 'QA received_by', '2025-03-15'], [$e->depositor_name, $e->entry_reason, $e->received_by, $e->entry_date]);
        $this->get(route('ahgspectrum.action.receipt', [$this->slug, $e->id]))->assertOk()->assertSee($e->entry_number)->assertSee('QA bronze figure')->assertSee('QA depositor_address');
        $this->assertSame('issue_receipt_and_terms', $this->state('object_entry')->current_state);
        $this->get(route('ahgspectrum.report-object-entry'))->assertOk()->assertSee('QA depositor_name')->assertSee('QA entry_reason');
    }

    public function test_an_exit_is_recorded_then_dispatched_and_the_object_shows_as_out(): void
    {
        $a = $this->box('Crate A');
        StorageService::linkRecordToBox($this->object, $a);
        $this->submit('object_exit', 'exit', ['exit_reason' => 'loan'])->assertSessionHasNoErrors();
        $this->assertSame([$a], $this->boxes(), 'recording an exit does not move anything');

        $this->submit('object_exit', 'dispatch')->assertSessionHasNoErrors();
        $x = DB::table('spectrum_object_exit')->where('object_id', $this->object)->first();
        $this->assertSame(['dispatched', 'QA courier_name', 'QA exit_destination'], [$x->workflow_state, $x->courier_name, $x->exit_destination]);
        $this->assertSame([], $this->boxes());
        $this->assertSame('Out: QA exit_destination', app(ProcedureActionService::class)->whereabouts($this->object));
        $this->assertSame('Crate A', app(ProcedureActionService::class)->movements($this->object)[0]->from_name);

        // Nothing left to dispatch.
        $this->post(route('ahgspectrum.action.dispatch', $this->slug), ['exit_date' => '2025-03-15', 'courier_name' => 'x'])->assertSessionHasErrors('exit_date');
        // Coming back in ends the "out" location.
        $this->submit('location_movement', 'move', ['to_container_id' => $a])->assertSessionHasNoErrors();
        $this->assertSame('Out: QA exit_destination', app(ProcedureActionService::class)->movements($this->object)[0]->from_name);
        $this->assertStringStartsWith('Crate A', (string) app(ProcedureActionService::class)->whereabouts($this->object));
    }

    public function test_an_object_not_found_is_flagged_until_it_is_found(): void
    {
        StorageService::linkRecordToBox($this->object, $this->box('Crate A'));
        $this->submit('inventory_control', 'inventory-check', ['result' => 'not_found', 'found_location' => ''])->assertSessionHasNoErrors();
        $this->assertStringContainsString('was not found at its last inventory check', $this->page('inventory_control'));
        $this->get(route('ahgspectrum.report-inventory'))->assertOk()->assertSee('QA bronze figure')->assertSee('Crate A (Store 1)');
        $this->assertSame('check_objects_physically_present', $this->state('inventory_control')->current_state);

        $this->submit('inventory_control', 'inventory-check', ['result' => 'found_elsewhere', 'found_location' => ''])->assertSessionHasErrors('found_location');
        $this->submit('inventory_control', 'inventory-check', ['result' => 'found'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('was not found at its last inventory check', $this->page('inventory_control'));
    }

    public function test_covered_steps_open_the_form_and_the_tick_box_is_optional(): void
    {
        $this->setState('object_entry', 'pending', (int) auth()->id());
        $html = $this->page('object_entry');
        $this->assertStringContainsString('href="#procedure-action"', $html);
        $this->submit('object_entry', 'entry', ['complete_steps' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $this->state('object_entry')->current_state);
    }

    public function test_a_signed_in_reader_can_neither_see_nor_submit_the_forms(): void
    {
        $id = (int) auth()->id();
        DB::table('acl_user_group')->where('user_id', $id)->update(['group_id' => 99]);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($id));
        DB::table('spectrum_object_entry')->insert(['object_id' => $this->object, 'entry_number' => 'QA', 'entry_date' => '2025-01-01', 'depositor_name' => 'QA private person']);

        $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'object_entry']))->assertForbidden()->assertDontSee('QA private person');
        $this->assertGreaterThanOrEqual(300, $this->post(route('ahgspectrum.action.entry', $this->slug), [])->getStatusCode());
        $this->assertSame(1, DB::table('spectrum_object_entry')->where('object_id', $this->object)->count());
        foreach (['ahgspectrum.report-object-entry', 'ahgspectrum.report-movements', 'ahgspectrum.report-inventory'] as $r) {
            $this->assertNotSame(200, $this->get(route($r))->getStatusCode(), $r);
        }
    }

    public function test_the_other_procedures_link_to_the_screen_that_holds_their_record(): void
    {
        $this->assertStringContainsString(route('accession.create'), $this->page('acquisition'));
        $this->assertStringContainsString(route('io.rights.manage', $this->slug), $this->page('rights_management'));
        $this->assertStringContainsString(route('publish-request.form', $this->slug), $this->page('reproduction'));
        $this->assertStringContainsString('not linked to an accession', $this->page('deaccession'));
    }
}
