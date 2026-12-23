<?php

namespace Tests\Feature;

use AhgSpectrum\Commands\SpectrumSeedWorkflowConfigs;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1822: insurance policies and indemnities are recorded, edited and
 * ended from the insurance procedure page, and shown on the object. Each test
 * submits the form the page really renders and reads back what was stored.
 */
class InsuranceCoverTest extends TestCase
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
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA insured vase']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-insure-'.$id]);
        $this->object = $id;
        $this->slug = 'qa-insure-'.$id;
        DB::table('spectrum_workflow_config')->updateOrInsert(['procedure_type' => 'insurance'], [
            'name' => 'insurance', 'config_json' => json_encode(SpectrumSeedWorkflowConfigs::getAllConfigs()['insurance']['config']), 'is_active' => 1,
        ]);
    }

    private function page(): string
    {
        return $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'insurance']))->assertOk()->getContent();
    }

    private function submit(string $path, array $with)
    {
        $form = $this->formFromHtml($this->page(), '/procedure/'.$this->slug.'/'.$path);

        return $this->post($form['action'], array_merge($form['fields'], $with));
    }

    private function covers()
    {
        return DB::table('spectrum_object_insurance')->where('object_id', $this->object)->orderBy('id')->get();
    }

    private function loanOut(string $number): int
    {
        $loan = (int) DB::table('ahg_loan')->insertGetId(['loan_number' => $number, 'loan_type' => 'out', 'sector' => 'museum', 'partner_institution' => 'QA Museum', 'title' => 'QA touring show', 'start_date' => '2027-02-01', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ahg_loan_object')->insert(['loan_id' => $loan, 'information_object_id' => $this->object, 'created_at' => now(), 'updated_at' => now()]);

        return $loan;
    }

    private function cover(array $with): array
    {
        return array_merge(['start_date' => now()->subMonth()->toDateString(), 'end_date' => now()->addYear()->toDateString(), 'renewal_date' => now()->addMonths(11)->toDateString(), 'currency' => 'ZAR', 'policy_type' => 'all_risk', 'loan_id' => ''], $with);
    }

    public function test_a_policy_is_recorded_from_the_page_starting_from_the_current_valuation(): void
    {
        DB::table('gallery_valuation')->insert(['object_id' => $this->object, 'value_amount' => 250000, 'currency' => 'ZAR', 'valuation_date' => '2026-11-01', 'is_current' => 1]);

        $html = $this->page();
        $this->assertStringContainsString('ZAR 250,000.00', $html, 'the page shows the current valuation');
        $this->assertMatchesRegularExpression('/name="coverage_amount"[^>]*value="250000(\.00)?"/', $html, 'the insured value starts from it');

        $this->submit('insurance', $this->cover(['cover_kind' => 'policy', 'policy_number' => 'QA-POL-1', 'insurer' => 'QA Fine Art Insurers', 'coverage_amount' => '250000']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $c = $this->covers()->sole();
        $this->assertSame(['policy', 'QA-POL-1', 'QA Fine Art Insurers', 'all_risk', '250000.00', 'ZAR', null, 1], [$c->cover_kind, $c->policy_number, $c->insurer, $c->policy_type, $c->coverage_amount, $c->currency, $c->loan_id, (int) $c->is_active]);
        $this->assertNotNull($c->renewal_date);
        $this->assertSame((int) auth()->id(), (int) $c->created_by);

        $this->page();
        $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'insurance']))
            ->assertSee('QA-POL-1')->assertSee('QA Fine Art Insurers')->assertSee('In force')
            ->assertDontSee('No cover in force reaches the current valuation');

        $history = view('ahg-exhibition::partials._object-history', ['objectId' => $this->object])->render();
        $this->assertStringContainsString('Insurance and indemnity', $history, 'the object page shows the cover');
        $this->assertStringContainsString('QA-POL-1', $history);
        $this->assertStringContainsString('ZAR 250,000.00', $history);
    }

    public function test_an_indemnity_for_a_loan_out_is_recorded_with_its_loan(): void
    {
        $loan = $this->loanOut('QA-LN-77');

        $this->submit('insurance', $this->cover(['cover_kind' => 'indemnity', 'policy_number' => 'QA-IND-9', 'insurer' => 'QA Government Indemnity Scheme', 'coverage_amount' => '1000000', 'loan_id' => (string) $loan]))
            ->assertSessionHasNoErrors();

        $c = $this->covers()->sole();
        $this->assertSame(['indemnity', $loan], [$c->cover_kind, (int) $c->loan_id]);
        $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'insurance']))->assertSee('QA-LN-77')->assertSee('Indemnity');
        $this->assertStringContainsString('Loan QA-LN-77', view('ahg-exhibition::partials._object-history', ['objectId' => $this->object])->render());
    }

    public function test_a_cover_is_edited_and_ended_and_stays_listed(): void
    {
        $this->submit('insurance', $this->cover(['cover_kind' => 'policy', 'policy_number' => 'QA-POL-2', 'insurer' => 'QA First Insurer', 'coverage_amount' => '5000']))->assertSessionHasNoErrors();
        $id = (int) $this->covers()->sole()->id;

        // The edit form sits in the cover's own row, after its "End cover" button.
        $html = $this->page();
        $form = $this->formFromHtml(substr($html, strpos($html, 'id="cover-'.$id.'"')), '/procedure/'.$this->slug.'/insurance/'.$id, 'QA', true);
        $this->assertStringEndsWith('/insurance/'.$id, $form['action']);
        $this->assertSame('QA First Insurer', $form['fields']['insurer'] ?? null, 'the edit form starts from the stored cover');
        $this->post($form['action'], array_merge($form['fields'], ['insurer' => 'QA Second Insurer', 'coverage_amount' => '7500']))
            ->assertSessionHasNoErrors();
        $c = $this->covers()->sole();
        $this->assertSame(['QA Second Insurer', '7500.00'], [$c->insurer, $c->coverage_amount]);
        $this->assertSame((int) auth()->id(), (int) $c->updated_by);

        $this->post(route('ahgspectrum.action.insurance.expire', [$this->slug, $id]))->assertRedirect();
        $this->assertSame(0, (int) $this->covers()->sole()->is_active);
        $this->get(route('ahgspectrum.workflow', ['slug' => $this->slug, 'procedure_type' => 'insurance']))->assertSee('QA-POL-2')->assertSee('No longer in force');
    }

    public function test_bad_dates_and_a_loan_the_object_is_not_in_are_refused(): void
    {
        $this->submit('insurance', $this->cover(['cover_kind' => 'policy', 'policy_number' => 'QA-BAD', 'insurer' => 'QA', 'start_date' => '2027-05-01', 'end_date' => '2027-01-01']))
            ->assertSessionHasErrors('end_date');

        $other = (int) DB::table('ahg_loan')->insertGetId(['loan_number' => 'QA-OTHER', 'loan_type' => 'out', 'sector' => 'museum', 'partner_institution' => 'QA', 'created_at' => now(), 'updated_at' => now()]);
        $this->submit('insurance', $this->cover(['cover_kind' => 'indemnity', 'policy_number' => 'QA-BAD2', 'insurer' => 'QA', 'loan_id' => (string) $other]))
            ->assertSessionHasErrors('loan_id');

        $this->assertCount(0, $this->covers());
    }

    public function test_a_cover_of_another_object_cannot_be_edited_from_this_one(): void
    {
        $this->submit('insurance', $this->cover(['cover_kind' => 'policy', 'policy_number' => 'QA-POL-3', 'insurer' => 'QA', 'coverage_amount' => '1']))->assertSessionHasNoErrors();
        $id = (int) $this->covers()->sole()->id;
        $other = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $other, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $other, 'slug' => 'qa-insure-other-'.$other]);

        $this->post(route('ahgspectrum.action.insurance.update', ['qa-insure-other-'.$other, $id]), $this->cover(['cover_kind' => 'policy', 'policy_number' => 'X', 'insurer' => 'X']))->assertNotFound();
        $this->post(route('ahgspectrum.action.insurance.expire', ['qa-insure-other-'.$other, $id]))->assertNotFound();
        $this->assertSame([1, 'QA'], [(int) $this->covers()->sole()->is_active, $this->covers()->sole()->insurer]);
    }
}
