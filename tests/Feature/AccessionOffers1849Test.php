<?php

namespace Tests\Feature;

use AhgAccessionManage\Services\OfferService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1849: offers are records before any accession; declining without
 * a reason is refused; an accepted offer becomes a linked accession; the
 * report and search find declined offers; RiC carries the appraisal.
 */
class AccessionOffers1849Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function donor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDonor', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('donor')->insert(['id' => $id]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-offer-donor-'.$id]);

        return $id;
    }

    public function test_declining_without_a_reason_is_refused_and_with_one_is_kept(): void
    {
        $user = $this->signInAsAdmin();
        $donor = $this->donor('QA Offerer 1849');
        $this->post(route('accession.offers.store'), ['kind' => 'offer', 'donor_id' => $donor, 'description' => 'QA 1849 box of club minutes', 'extent' => '1 box', 'date_offered' => '2026-05-04'])
            ->assertRedirect();
        $offer = DB::table('accession_offer')->where('description', 'QA 1849 box of club minutes')->first();
        $this->assertNull($offer->outcome);
        $this->assertStringStartsWith('OFF-', $offer->reference);

        $this->post(route('accession.offers.decide', $offer->id), ['outcome' => 'declined'])->assertSessionHasErrors('reason');
        $this->assertNull(DB::table('accession_offer')->where('id', $offer->id)->value('outcome'));

        // Its own disposal class: a fresh install has none.
        $schedule = (int) DB::table('rm_retention_schedule')->insertGetId(['schedule_ref' => 'QA-RS-1849', 'title' => 'QA schedule', 'status' => 'active', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $class = (int) DB::table('rm_disposal_class')->insertGetId(['retention_schedule_id' => $schedule, 'class_ref' => 'QA-DC-1849', 'title' => 'QA declined offers', 'retention_period_years' => 2, 'disposal_action' => 'destroy', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->post(route('accession.offers.decide', $offer->id), [
            'outcome' => 'declined', 'reason' => 'out_of_scope', 'reason_note' => 'Sports clubs are outside our policy.',
            'decided_by' => $user->id, 'disposal_class_id' => $class,
            'criteria' => [['criterion_name' => 'Evidential value', 'score' => 2, 'weight' => 1]],
        ])->assertRedirect(route('accession.offers.show', $offer->id));

        $row = DB::table('accession_offer')->find($offer->id);
        $this->assertSame('declined', $row->outcome);
        $this->assertSame((int) $user->id, (int) $row->decided_by);
        $this->assertNotNull($row->disposal_due, 'the decision record follows the disposal class');
        $this->assertSame(2, json_decode($row->criteria, true)[0]['score']);
        $this->assertNull($row->accession_id);

        $this->get(route('accession.offers.index', ['donor' => 'QA Offerer', 'from' => '2026-05-01', 'to' => '2026-05-31']))
            ->assertOk()->assertSee($row->reference);
        $this->get(route('accession.offers.index', ['donor' => 'QA Offerer', 'from' => '2026-06-01']))
            ->assertOk()->assertDontSee($row->reference);
        $this->get(route('accession.offers.show', $offer->id))->assertOk()->assertSee('Sports clubs are outside our policy.');

        $report = collect((new OfferService('en'))->report('2026-05-01', '2026-05-31'));
        $this->assertSame(1, (int) $report->first(fn ($r) => $r->outcome === 'declined' && $r->reason === 'out_of_scope')?->total);
        $this->get(route('accession.offers.report', ['from' => '2026-05-01', 'to' => '2026-05-31']))->assertOk()->assertSee('Outside the collecting policy');

        $ric = $this->get(route('accession.offers.ric', $offer->id))->assertOk()->json();
        $this->assertSame('https://www.ica.org/standards/RiC/ontology#Activity', $ric['@type']);
        $this->assertSame('Declined', $ric['openricx:outcome']);
        $this->assertSame('QA Offerer 1849', $ric['rico:hasOrHadParticipant']['rico:name']);
    }

    public function test_an_accepted_offer_becomes_a_linked_accession(): void
    {
        $this->signInAsAdmin();
        $donor = $this->donor('QA Giver 1849');
        $this->post(route('accession.offers.store'), ['kind' => 'offer', 'donor_id' => $donor, 'description' => 'QA 1849 family letters', 'outcome' => 'accepted'])
            ->assertRedirect();
        $offer = DB::table('accession_offer')->where('description', 'QA 1849 family letters')->first();
        $this->assertSame('accepted', $offer->outcome);
        $this->assertNotNull($offer->accession_id);
        $this->assertTrue(DB::table('relation')->where('subject_id', $offer->accession_id)->where('object_id', $donor)->exists(), 'donor carried to the accession');

        $slug = DB::table('slug')->where('object_id', $offer->accession_id)->value('slug');
        $this->get(route('accession.show', $slug))->assertOk()->assertSee($offer->reference);
    }

    public function test_material_appraised_out_of_an_accession_needs_a_reason(): void
    {
        $this->signInAsAdmin();
        $acc = (new \AhgAccessionManage\Services\AccessionService('en'))->create(['identifier' => 'QA-1849-ACC', 'title' => 'QA 1849 accession']);
        $this->post(route('accession.offers.store'), ['kind' => 'appraisal_out', 'accession_id' => $acc, 'description' => 'QA 1849 duplicate copies', 'outcome' => 'declined'])
            ->assertSessionHasErrors('reason');
        $this->assertFalse(DB::table('accession_offer')->where('description', 'QA 1849 duplicate copies')->exists(), 'nothing is saved when the reason is missing');

        $this->post(route('accession.offers.store'), ['kind' => 'appraisal_out', 'accession_id' => $acc, 'description' => 'QA 1849 duplicate copies', 'outcome' => 'declined', 'reason' => 'duplicate'])
            ->assertRedirect();
        $row = DB::table('accession_offer')->where('description', 'QA 1849 duplicate copies')->first();
        $this->assertSame('appraisal_out', $row->kind);
        $this->assertSame($acc, (int) $row->accession_id);
        $this->assertStringStartsWith('APO-', $row->reference);
    }
}
