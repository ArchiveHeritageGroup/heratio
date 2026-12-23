<?php

namespace Tests\Feature;

use AhgSpectrum\Commands\SpectrumSeedWorkflowConfigs;
use AhgStorageManage\Services\StorageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1824 to #1827: the records behind emergency planning, loss and
 * damage, documentation planning and collections review. Each test submits
 * the form the procedure page really renders and reads back what was stored.
 */
class CollectionsProcedureRecordsTest extends TestCase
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
        [$this->object, $this->slug] = $this->record('QA vase', 'QA-V1');
        foreach (['emergency_planning', 'loss_damage', 'documentation_planning', 'collections_review', 'deaccession'] as $type) {
            DB::table('spectrum_workflow_config')->updateOrInsert(['procedure_type' => $type], [
                'name' => $type, 'config_json' => json_encode(SpectrumSeedWorkflowConfigs::getAllConfigs()[$type]['config']), 'is_active' => 1,
            ]);
        }
    }

    /** @return array{0: int, 1: string} */
    private function record(string $title, string $identifier, int $parent = 1, int $lft = 0, int $rgt = 0): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent, 'lft' => $lft, 'rgt' => $rgt, 'identifier' => $identifier, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-rec-'.$id]);

        return [$id, 'qa-rec-'.$id];
    }

    private function box(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitPhysicalObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('physical_object')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('physical_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name, 'location' => 'Basement']);

        return $id;
    }

    private function page(string $type, ?string $slug = null): string
    {
        return $this->get(route('ahgspectrum.workflow', ['slug' => $slug ?? $this->slug, 'procedure_type' => $type]))->assertOk()->getContent();
    }

    /** The rendered form whose action ends with $path, optionally only after $from in the page. */
    private function form(string $type, string $path, ?string $from = null, ?string $slug = null): array
    {
        $html = $this->page($type, $slug);
        if ($from !== null) {
            $html = substr($html, strpos($html, $from));
        }

        return $this->formFromHtml($html, '/procedure/'.($slug ?? $this->slug).'/'.$path, 'QA', true);
    }

    private function state(string $type, int $object): ?string
    {
        return DB::table('spectrum_workflow_state')->where('record_id', $object)->where('procedure_type', $type)->value('current_state');
    }

    // ---------- heratio#1824 ------------------------------------------

    public function test_salvage_priorities_are_set_changed_and_the_printable_list_sorts_by_location_and_priority(): void
    {
        [$storeA, $storeB] = [$this->box('Store A'), $this->box('Store B')];
        [$bowl] = $this->record('QA bowl', 'QA-B1');
        [$cup] = $this->record('QA cup', 'QA-C1');
        [$plate, $plateSlug] = $this->record('QA plate', 'QA-P1');
        StorageService::linkRecordToBox($this->object, $storeB);
        StorageService::linkRecordToBox($bowl, $storeB);
        StorageService::linkRecordToBox($cup, $storeA);
        StorageService::linkRecordToBox($plate, $storeA);

        // The vase gets the third priority itself; its store B gets the first.
        $f = $this->form('emergency_planning', 'salvage');
        $this->post($f['action'], array_merge($f['fields'], ['priority' => '3', 'handling_note' => 'Two people', 'containers' => [$storeB => ['priority' => '1', 'handling_note' => '']], 'complete_steps' => '1']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('3', DB::table('spectrum_salvage_priority')->where('object_id', $this->object)->value('priority'));
        $this->assertSame('1', DB::table('spectrum_salvage_priority')->where('container_id', $storeB)->value('priority'));
        $this->assertSame('create_emergency_plan_and_salvage_priorities', $this->state('emergency_planning', $this->object));

        // Store A: the plate second, the cup changed from first to last.
        $this->post(route('ahgspectrum.action.salvage', $plateSlug), ['priority' => '2'])->assertSessionHasNoErrors();
        $this->post(route('ahgspectrum.action.salvage', 'qa-rec-'.$cup), ['priority' => '1'])->assertSessionHasNoErrors();
        $this->post(route('ahgspectrum.action.salvage', 'qa-rec-'.$cup), ['priority' => '4'])->assertSessionHasNoErrors();
        $this->assertSame('4', DB::table('spectrum_salvage_priority')->where('object_id', $cup)->value('priority'), 'a priority can be changed');

        $html = $this->get(route('ahgspectrum.salvage-list'))->assertOk()->getContent();
        // Store B first (its most urgent object is first priority), then store A; inside each by priority.
        $order = array_map(fn ($id) => strpos($html, $id), ['Store B', 'QA-B1', 'QA-V1', 'Store A', 'QA-P1', 'QA-C1']);
        $this->assertNotContains(false, $order, 'every location and object is on the list');
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order, 'locations by urgency, objects by priority within them');
        $this->assertStringContainsString('Two people', $html);

        // Clearing a priority takes it off.
        $this->post(route('ahgspectrum.action.salvage', $plateSlug), ['priority' => ''])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('QA-P1', $this->get(route('ahgspectrum.salvage-list'))->getContent());
    }

    public function test_the_emergency_plan_and_contacts_are_saved_and_printed(): void
    {
        $f = $this->form('emergency_planning', 'emergency-plan');
        $this->post($f['action'], array_merge($f['fields'], ['plan_title' => 'QA disaster plan', 'plan_url' => 'https://example.org/plan.pdf', 'next_review_date' => '2027-06-30']))->assertSessionHasNoErrors();
        $f = $this->form('emergency_planning', 'emergency-contact');
        $this->post($f['action'], array_merge($f['fields'], ['name' => 'QA Salvage Lead', 'role' => 'Salvage team lead', 'phone' => '+1 555 0100', 'email' => 'lead@example.org']))->assertSessionHasNoErrors();

        $this->assertSame('https://example.org/plan.pdf', DB::table('spectrum_emergency_plan')->value('plan_url'));
        $this->get(route('ahgspectrum.salvage-list'))->assertSee('QA disaster plan')->assertSee('QA Salvage Lead')->assertSee('+1 555 0100');

        $contact = (int) DB::table('spectrum_emergency_contact')->where('name', 'QA Salvage Lead')->value('id');
        $this->post(route('ahgspectrum.action.emergency-contact.remove', [$this->slug, $contact]))->assertRedirect();
        $this->assertSame(0, DB::table('spectrum_emergency_contact')->where('id', $contact)->count());

        $this->post(route('ahgspectrum.action.emergency-plan', $this->slug), ['plan_url' => 'not a link'])->assertSessionHasErrors('plan_url');
    }

    // ---------- heratio#1825 ------------------------------------------

    public function test_a_damage_report_and_a_theft_report_are_recorded_linked_to_insurance_and_closed(): void
    {
        [$other, $otherSlug] = $this->record('QA lid', 'QA-L1');
        $check = (int) DB::table('spectrum_condition_check')->insertGetId(['object_id' => $this->object, 'check_date' => '2026-12-20 10:00:00', 'checked_by' => 'QA', 'condition_check_reference' => 'CC-QA-1', 'overall_condition' => 'poor']);
        $cover = \AhgSpectrum\Services\SpectrumInsuranceService::recordPolicy($this->object, ['policy_number' => 'QA-POL-9', 'insurer' => 'QA Insurer', 'start_date' => '2026-01-01', 'end_date' => '2027-12-31', 'currency' => 'ZAR'], (int) auth()->id());

        // Damage: kept with its condition check, the lid affected too, claimed on the policy.
        $f = $this->form('loss_damage', 'loss-damage');
        $this->assertArrayHasKey('insurance_cover_id', $f['fields']);
        $this->post($f['action'], array_merge($f['fields'], [
            'incident_kind' => 'damage', 'discovered_date' => '2026-12-21', 'reported_by' => 'QA Guard', 'description' => 'Knocked off its plinth',
            'other_objects' => 'QA-L1', 'condition_check_id' => (string) $check, 'insurance_cover_id' => (string) $cover, 'insurance_claim_reference' => 'CLM-1', 'status' => 'open', 'complete_steps' => '1',
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $r = DB::table('spectrum_loss_damage')->where('object_id', $this->object)->sole();
        $this->assertSame(['damage', $check, $cover, 'CLM-1', 'open'], [$r->incident_kind, (int) $r->condition_check_id, (int) $r->insurance_cover_id, $r->insurance_claim_reference, $r->status]);
        $this->assertSame([$other], DB::table('spectrum_loss_damage_object')->where('report_id', $r->id)->pluck('object_id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame('record_damage_loss_details', $this->state('loss_damage', $this->object));
        $this->get(route('ahgspectrum.workflow', ['slug' => $otherSlug, 'procedure_type' => 'loss_damage']))->assertSee($r->report_reference)->assertSee('Opened on another object');

        // Closing needs an outcome and a date.
        $f = $this->form('loss_damage', 'loss-damage/'.$r->id, 'id="report-'.$r->id.'"');
        $this->assertSame('QA-L1', $f['fields']['other_objects'], 'the edit form keeps the other objects');
        $this->post($f['action'], array_merge($f['fields'], ['status' => 'closed']))->assertSessionHasErrors(['outcome', 'closed_date']);
        $this->post($f['action'], array_merge($f['fields'], ['status' => 'closed', 'outcome' => 'Repaired; claim paid', 'closed_date' => '2026-12-22']))->assertSessionHasNoErrors();
        $this->assertSame(['closed', 'Repaired; claim paid'], [DB::table('spectrum_loss_damage')->where('id', $r->id)->value('status'), DB::table('spectrum_loss_damage')->where('id', $r->id)->value('outcome')]);

        // Theft, with a police reference.
        $this->post(route('ahgspectrum.action.loss-damage', $this->slug), ['incident_kind' => 'theft', 'discovered_date' => '2026-12-22', 'reported_by' => 'QA', 'description' => 'Missing from case 4', 'police_reference' => 'CAS 12/2026', 'status' => 'open'])->assertSessionHasNoErrors();
        $this->assertSame('CAS 12/2026', DB::table('spectrum_loss_damage')->where('incident_kind', 'theft')->where('object_id', $this->object)->value('police_reference'));

        $history = view('ahg-exhibition::partials._object-history', ['objectId' => $other])->render();
        $this->assertStringContainsString($r->report_reference, $history, 'the report shows on every object it affects');

        $this->post(route('ahgspectrum.action.loss-damage', $this->slug), ['incident_kind' => 'loss', 'discovered_date' => '2026-12-22', 'reported_by' => 'QA', 'description' => 'X', 'other_objects' => 'NO-SUCH-ID', 'status' => 'open'])
            ->assertSessionHasErrors('other_objects');
    }

    // ---------- heratio#1826 ------------------------------------------

    public function test_backlog_items_are_added_assigned_and_closed_with_progress_per_collection(): void
    {
        [$fonds, $fondsSlug] = $this->record('QA textile collection', 'QA-F1', 1, 900000001, 900000004);
        [$series, $seriesSlug] = $this->record('QA costume series', 'QA-S1', $fonds, 900000002, 900000003);

        $f = $this->form('documentation_planning', 'backlog', null, $fondsSlug);
        $this->post($f['action'], array_merge($f['fields'], ['title' => 'Photograph the textile store', 'gap_type' => 'no_images', 'items_total' => '200', 'items_done' => '50', 'target_date' => '2027-03-31', 'assigned_to' => (string) auth()->id(), 'status' => 'in_progress', 'complete_steps' => '1']))
            ->assertSessionHasNoErrors();
        $this->post(route('ahgspectrum.action.backlog', $seriesSlug), ['title' => 'Catalogue the costumes', 'items_total' => '100', 'items_done' => '0', 'status' => 'open'])->assertSessionHasNoErrors();

        $item = DB::table('spectrum_documentation_backlog')->where('object_id', $fonds)->sole();
        $this->assertSame(['Photograph the textile store', (int) auth()->id(), 'in_progress'], [$item->title, (int) $item->assigned_to, $item->status]);
        $this->assertSame('allocate_resources_and_timescales', $this->state('documentation_planning', $fonds));

        // The collection counts its own item and the series' item: 50 of 300.
        $this->assertStringContainsString('50 of 300 items documented', $this->page('documentation_planning', $fondsSlug));

        $f = $this->form('documentation_planning', 'backlog/'.$item->id, 'id="backlog-'.$item->id.'"', $fondsSlug);
        $this->assertSame('Photograph the textile store', $f['fields']['title']);
        $this->post($f['action'], array_merge($f['fields'], ['items_done' => '200', 'status' => 'done']))->assertSessionHasNoErrors();
        $closed = DB::table('spectrum_documentation_backlog')->where('id', $item->id)->first();
        $this->assertSame('done', $closed->status);
        $this->assertNotNull($closed->closed_at);

        $page = $this->page('documentation_planning', $fondsSlug);
        $this->assertStringContainsString('1 of 2 backlog items done', $page);
        $this->assertStringContainsString('200 of 300 items documented', $page);
        $this->get(route('ahgspectrum.documentation-backlog'))->assertOk()->assertSee('QA textile collection')->assertSee('QA costume series')->assertSee('100%');
    }

    // ---------- heratio#1827 ------------------------------------------

    public function test_a_review_scores_a_set_of_objects_shows_on_each_and_starts_a_deaccession(): void
    {
        [$a, $aSlug] = $this->record('QA chair', 'QA-CH1');
        [$b] = $this->record('QA stool', 'QA-ST1');

        $f = $this->form('collections_review', 'review');
        $this->post($f['action'], array_merge($f['fields'], ['title' => 'QA furniture review', 'criteria' => 'Relevance and condition', 'reviewer' => 'QA Curator', 'review_date' => '2026-12-23', 'objects' => "QA-CH1\nQA-ST1", 'include_this' => '1', 'complete_steps' => '1']))
            ->assertSessionHasNoErrors();
        $review = DB::table('spectrum_collection_review')->where('object_id', $this->object)->sole();
        $items = DB::table('spectrum_collection_review_item')->where('review_id', $review->id)->pluck('id', 'object_id');
        $this->assertEqualsCanonicalizing([$this->object, $a, $b], $items->keys()->map(fn ($v) => (int) $v)->all());

        $f = $this->form('collections_review', 'review/'.$review->id, 'id="review-'.$review->id.'"');
        $this->post($f['action'], array_merge($f['fields'], ['items' => [
            $items[$this->object] => ['score' => '5', 'recommended_action' => 'retain', 'note' => ''],
            $items[$a] => ['score' => '1', 'recommended_action' => 'deaccession', 'note' => 'Woodworm, duplicate'],
            $items[$b] => ['score' => '3', 'recommended_action' => 'transfer', 'note' => ''],
        ], 'complete_steps' => '1']))->assertSessionHasNoErrors();
        $this->assertSame('identify_actions_or_recommendations', $this->state('collections_review', $this->object));
        $chair = DB::table('spectrum_collection_review_item')->where('id', $items[$a])->first();
        $this->assertSame([1, 'deaccession', 'Woodworm, duplicate'], [(int) $chair->score, $chair->recommended_action, $chair->note]);

        // The outcome shows on each object.
        $this->assertStringContainsString('score 1 of 5', view('ahg-exhibition::partials._object-history', ['objectId' => $a])->render());
        $this->assertStringContainsString('Transfer', view('ahg-exhibition::partials._object-history', ['objectId' => $b])->render());
        $this->get(route('ahgspectrum.workflow', ['slug' => $aSlug, 'procedure_type' => 'collections_review']))->assertSee($review->review_reference)->assertSee('score 1 of 5');

        // Only the chair offers a deaccession; starting it moves the chair's deaccession workflow on.
        $this->post(route('ahgspectrum.action.review.deaccession', [$this->slug, $review->id, $items[$b]]))->assertSessionHas('error');
        $this->post(route('ahgspectrum.action.review.deaccession', [$this->slug, $review->id, $items[$a]]))
            ->assertRedirect(route('ahgspectrum.workflow', ['slug' => $aSlug, 'procedure_type' => 'deaccession']).'#procedure-action');
        $this->assertSame('identify_object_for_review', $this->state('deaccession', $a));
        $this->assertNotNull(DB::table('spectrum_collection_review_item')->where('id', $items[$a])->value('deaccession_started_at'));
        $this->assertStringContainsString('Deaccession started', $this->page('collections_review'));
    }
}
