<?php

namespace Tests\Feature;

use AhgSpectrum\Commands\SpectrumSeedWorkflowConfigs;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1823: a conservation treatment is proposed from a condition check's
 * recommendation, carried out and completed from the procedure page, and
 * shown on the object. Each test submits the form the page really renders and
 * reads back what was stored.
 */
class ConservationTreatmentTest extends TestCase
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
        $this->object = $this->newObject('qa-treat-');
        $this->slug = (string) DB::table('slug')->where('object_id', $this->object)->value('slug');
        DB::table('spectrum_workflow_config')->updateOrInsert(['procedure_type' => 'conservation'], [
            'name' => 'conservation', 'config_json' => json_encode(SpectrumSeedWorkflowConfigs::getAllConfigs()['conservation']['config']), 'is_active' => 1,
        ]);
    }

    private function newObject(string $prefix): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA flaking panel']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $prefix.$id]);

        return $id;
    }

    private function check(int $objectId, string $recommendation): int
    {
        return (int) DB::table('spectrum_condition_check')->insertGetId([
            'object_id' => $objectId, 'check_date' => '2026-12-01 10:00:00', 'checked_by' => 'QA checker', 'condition_check_reference' => 'CC-QA-'.$objectId,
            'overall_condition' => 'poor', 'condition_note' => 'Paint lifting along the lower edge', 'recommended_treatment' => $recommendation, 'treatment_priority' => 'high',
        ]);
    }

    private function url(array $extra = []): string
    {
        return route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'conservation'] + $extra);
    }

    private function treatments()
    {
        return DB::table('spectrum_conservation')->where('object_id', $this->object)->orderBy('id')->get();
    }

    private function state(): ?string
    {
        return DB::table('spectrum_workflow_state')->where('record_id', $this->object)->where('procedure_type', 'conservation')->value('current_state');
    }

    public function test_a_treatment_is_proposed_from_a_condition_check_recommendation(): void
    {
        $check = $this->check($this->object, 'Consolidate the flaking paint with a sturgeon glue');

        $page = $this->get($this->url())->assertOk()->getContent();
        $this->assertStringContainsString('Start a treatment from this check', $page, 'the waiting recommendation is offered');

        $html = $this->get($this->url(['from_check' => $check]))->assertOk()->getContent();
        $form = $this->formFromHtml($html, '/procedure/'.$this->slug.'/treatment', 'QA', true);
        $this->assertSame((string) $check, $form['fields']['condition_check_id'], 'the form starts linked to the check');
        $this->assertSame('Consolidate the flaking paint with a sturgeon glue', $form['fields']['treatment_proposal']);
        $this->assertStringContainsString('Paint lifting along the lower edge', $form['fields']['condition_before']);

        $this->post($form['action'], array_merge($form['fields'], ['workflow_state' => 'proposed', 'treatment_type' => 'consolidation', 'conservator_name' => 'QA Conservator', 'complete_steps' => '1']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $t = $this->treatments()->sole();
        $this->assertSame(['proposed', 'consolidation', $check, 'QA Conservator'], [$t->workflow_state, $t->treatment_type, (int) $t->condition_check_id, $t->conservator_name]);
        $this->assertMatchesRegularExpression('/^CT-\d{4}-\d{4}$/', $t->conservation_reference);
        $this->assertSame('assess_treatment_options', $this->state(), 'proposing completes the two steps before approval');
        $this->assertSame(1, DB::table('spectrum_procedure_history')->where('object_id', $this->object)->where('procedure_type', 'conservation')->count());

        $this->get($this->url())->assertSee($t->conservation_reference)->assertSee('CC-QA-'.$this->object)->assertDontSee('Start a treatment from this check');
    }

    public function test_a_proposal_is_carried_out_and_completed_and_shows_on_the_object(): void
    {
        $this->post(route('ahgspectrum.action.treatment', $this->slug), [
            'workflow_state' => 'proposed', 'treatment_date' => '2027-01-10', 'conservator_name' => 'QA Conservator', 'treatment_proposal' => 'Surface clean and consolidate', 'cost_currency' => 'ZAR',
        ])->assertSessionHasNoErrors();
        $id = (int) $this->treatments()->sole()->id;
        // Someone approves the treatment on the workflow page.
        DB::table('spectrum_workflow_state')->insert(['procedure_type' => 'conservation', 'record_id' => $this->object, 'current_state' => 'approve_treatment', 'assigned_to' => (int) auth()->id(), 'created_at' => now(), 'updated_at' => now()]);

        $html = $this->get($this->url())->getContent();
        $form = $this->formFromHtml(substr($html, strpos($html, 'id="treatment-'.$id.'"')), '/procedure/'.$this->slug.'/treatment/'.$id, 'QA', true);
        $this->assertSame('Surface clean and consolidate', $form['fields']['treatment_proposal'], 'the edit form starts from the stored treatment');

        // Completing without saying what was done is refused.
        $this->post($form['action'], array_merge($form['fields'], ['workflow_state' => 'completed']))
            ->assertSessionHasErrors(['treatment_performed', 'treatment_end_date', 'condition_after']);

        $this->post($form['action'], array_merge($form['fields'], [
            'workflow_state' => 'completed', 'treatment_end_date' => '2027-01-20', 'treatment_performed' => 'Cleaned with deionised water; consolidated with 3% gelatine',
            'materials_used' => 'Gelatine, cotton swabs', 'condition_after' => 'Stable, no further lifting', 'recommendations' => 'Keep below 55% RH', 'complete_steps' => '1',
        ]))->assertSessionHasNoErrors();

        $t = $this->treatments()->sole();
        $this->assertSame(['completed', '2027-01-20', 'Stable, no further lifting', 'Gelatine, cotton swabs'], [$t->workflow_state, $t->treatment_end_date, $t->condition_after, $t->materials_used]);
        $this->assertSame('record_methods_and_materials_used', $this->state(), 'completing carries out and records the treatment, and leaves the review to a person');

        $history = view('ahg-exhibition::partials._object-history', ['objectId' => $this->object])->render();
        $this->assertStringContainsString('Conservation treatments', $history);
        $this->assertStringContainsString($t->conservation_reference, $history);
        $this->assertStringContainsString('Stable, no further lifting', $history);

        $this->get(route('ahgspectrum.conservation'))->assertOk()->assertSee('QA Conservator')->assertSee('Completed');
    }

    public function test_a_condition_check_of_another_object_cannot_be_linked_and_treatments_stay_with_their_object(): void
    {
        $other = $this->newObject('qa-treat-other-');
        $foreignCheck = $this->check($other, 'Not ours');

        $this->post(route('ahgspectrum.action.treatment', $this->slug), [
            'workflow_state' => 'proposed', 'treatment_date' => '2027-01-10', 'conservator_name' => 'QA', 'treatment_proposal' => 'X', 'condition_check_id' => (string) $foreignCheck,
        ])->assertSessionHasErrors('condition_check_id');
        $this->assertCount(0, $this->treatments());

        $this->post(route('ahgspectrum.action.treatment', $this->slug), ['workflow_state' => 'proposed', 'treatment_date' => '2027-01-10', 'conservator_name' => 'QA', 'treatment_proposal' => 'X'])->assertSessionHasNoErrors();
        $id = (int) $this->treatments()->sole()->id;
        $this->post(route('ahgspectrum.action.treatment.update', ['qa-treat-other-'.$other, $id]), ['workflow_state' => 'completed', 'treatment_date' => '2027-01-10', 'conservator_name' => 'Z', 'treatment_proposal' => 'Z'])->assertNotFound();
        $this->assertSame('QA', $this->treatments()->sole()->conservator_name);
    }
}
