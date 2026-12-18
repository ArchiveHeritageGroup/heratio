<?php

/**
 * Heratio - NAZ create and settings forms, end to end: each test reads the
 * form from the rendered page, posts exactly what it offers, reads the row
 * back, and checks that bad input comes back as validation errors.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio, licensed under the GNU AGPL v3 or later.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class NazFormsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['naz_config', 'naz_closure_period', 'naz_records_schedule', 'naz_research_permit', 'naz_researcher', 'naz_transfer', 'naz_audit_log'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("Table {$t} is missing.");
            }
        }
        $this->userId = (int) $this->signInAsAdmin()->id;
    }

    /** Read the form posting to $route from the page, check its CSRF field, and fill it. */
    private function form(string $page, string $route, array $over = []): array
    {
        $html = $this->get(route($page))->assertOk()->getContent();
        $this->assertStringContainsString('name="_token"', $html, "{$page} form has no CSRF field");
        $form = $this->formFromHtml($html, route($route), 'NZF');
        $this->assertSame('POST', $form['method']);

        return $over + $form['fields'];
    }

    private function informationObject(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);

        return $id;
    }

    public function test_closure_form_saves_and_rejects_bad_input(): void
    {
        $io = $this->informationObject();
        $fields = $this->form('ahgnaz.closure-create', 'ahgnaz.closure-store', ['information_object_id' => (string) $io]);

        $this->post(route('ahgnaz.closure-store'), $fields)->assertSessionHasNoErrors()->assertRedirect(route('ahgnaz.closures'));
        $row = DB::table('naz_closure_period')->where('information_object_id', $io)->first();
        $this->assertNotNull($row);
        $this->assertSame('NZF closure_reason', $row->closure_reason);
        $this->assertSame('NZF authority_reference', $row->authority_reference);
        $this->assertSame('2025-03-15', $row->start_date);
        $this->assertSame($this->userId, (int) $row->created_by);
        $this->assertTrue(DB::table('naz_audit_log')->where(['entity_type' => 'closure_period', 'entity_id' => $row->id])->exists());

        $this->from(route('ahgnaz.closure-create'))->post(route('ahgnaz.closure-store'), ['information_object_id' => 999999999, 'start_date' => 'not-a-date'])
            ->assertSessionHasErrors(['information_object_id', 'closure_type', 'start_date'])->assertRedirect(route('ahgnaz.closure-create'));
        $this->followRedirects($this->from(route('ahgnaz.closure-create'))->post(route('ahgnaz.closure-store'), ['closure_reason' => 'Kept on error']))
            ->assertSee('alert-danger', false)->assertSee('Kept on error');
    }

    public function test_config_form_saves_each_setting_and_shows_it(): void
    {
        $fields = $this->form('ahgnaz.config', 'ahgnaz.config.store', ['permit_validity_months' => '18', 'director_name' => 'Fixture Director']);
        foreach (['closure_period_years', 'foreign_permit_fee_usd', 'permit_validity_months', 'director_name', 'naz_email', 'naz_phone'] as $key) {
            $this->assertArrayHasKey($key, $fields, "config form lacks {$key}");
        }

        $this->post(route('ahgnaz.config.store'), $fields)->assertSessionHasNoErrors()->assertRedirect(route('ahgnaz.config'));
        $saved = DB::table('naz_config')->pluck('config_value', 'config_key');
        $this->assertSame('18', $saved['permit_validity_months']);
        $this->assertSame('Fixture Director', $saved['director_name']);
        $this->assertSame($fields['naz_email'], $saved['naz_email']);
        $this->assertTrue(DB::table('naz_audit_log')->where('entity_type', 'config')->where('notes', 'Config key: director_name')->exists());

        $this->get(route('ahgnaz.config'))->assertOk()->assertSee('value="Fixture Director"', false)->assertSee('value="18"', false);

        $this->from(route('ahgnaz.config'))->post(route('ahgnaz.config.store'), ['naz_email' => 'not-an-email', 'closure_period_years' => 'abc'])
            ->assertSessionHasErrors(['naz_email', 'closure_period_years']);
        $this->assertSame('Fixture Director', DB::table('naz_config')->where('config_key', 'director_name')->value('config_value'));
    }

    public function test_schedule_form_saves_with_a_number_and_rejects_bad_input(): void
    {
        $fields = $this->form('ahgnaz.schedule-create', 'ahgnaz.schedule-store', ['retention_period_active' => '10']);
        $this->assertArrayNotHasKey('schedule_number', $fields);

        $res = $this->post(route('ahgnaz.schedule-store'), $fields)->assertSessionHasNoErrors();
        $row = DB::table('naz_records_schedule')->where('agency_name', 'NZF agency_name')->first();
        $this->assertNotNull($row);
        $res->assertRedirect(route('ahgnaz.schedule-view', $row->id));
        $this->assertMatchesRegularExpression('/^RS-'.date('Y').'-\d{4}$/', $row->schedule_number);
        $this->assertSame('NZF record_series', $row->record_series);
        $this->assertSame(10, (int) $row->retention_period_active);
        $this->assertSame($fields['disposal_action'], $row->disposal_action);
        $this->assertSame($this->userId, (int) $row->created_by);

        $this->post(route('ahgnaz.schedule-store'), $fields)->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('naz_records_schedule')->where('agency_name', 'NZF agency_name')->distinct()->count('schedule_number'));

        $this->from(route('ahgnaz.schedule-create'))->post(route('ahgnaz.schedule-store'), ['retention_period_active' => -1])
            ->assertSessionHasErrors(['agency_name', 'record_series', 'retention_period_active', 'disposal_action']);
    }

    public function test_permit_form_saves_with_a_number_and_rejects_bad_input(): void
    {
        $researcher = (int) DB::table('naz_researcher')->insertGetId([
            'researcher_type' => 'foreign', 'first_name' => 'Fixture', 'last_name' => 'Researcher',
            'email' => 'nzf-researcher@example.test', 'status' => 'active', 'registration_date' => '2026-01-10', 'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $fields = $this->form('ahgnaz.permit-create', 'ahgnaz.permit-store', ['researcher_id' => (string) $researcher, 'fee_amount' => '200']);
        $this->assertSame('1', $fields['fee_paid']);
        $this->get(route('ahgnaz.permit-create'))->assertSee('Fixture Researcher (Foreign)');

        $this->post(route('ahgnaz.permit-store'), $fields)->assertSessionHasNoErrors();
        $row = DB::table('naz_research_permit')->where('researcher_id', $researcher)->first();
        $this->assertNotNull($row);
        $this->assertMatchesRegularExpression('/^NAZ-RP-'.date('Y').'-\d{4}$/', $row->permit_number);
        $this->assertSame('NZF research_topic', $row->research_topic);
        $this->assertSame(1, (int) $row->fee_paid);
        $this->assertSame('200.00', (string) $row->fee_amount);
        $this->assertSame($this->userId, (int) $row->created_by);

        $this->from(route('ahgnaz.permit-create'))->post(route('ahgnaz.permit-store'), ['researcher_id' => 999999999, 'start_date' => '2026-05-01', 'end_date' => '2026-01-01'])
            ->assertSessionHasErrors(['researcher_id', 'permit_type', 'research_topic', 'end_date']);
    }

    public function test_transfer_form_saves_with_a_number_and_rejects_bad_input(): void
    {
        $schedule = (int) DB::table('naz_records_schedule')->insertGetId([
            'schedule_number' => 'NZF-SCH-'.uniqid(), 'agency_name' => 'Fixture Agency', 'record_series' => 'Fixture Series',
            'retention_period_active' => 5, 'disposal_action' => 'transfer', 'status' => 'approved',
            'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $fields = $this->form('ahgnaz.transfer-create', 'ahgnaz.transfer-store', ['schedule_id' => (string) $schedule, 'quantity_boxes' => '4', 'quantity_items' => '40']);
        $this->assertSame('1', $fields['contains_restricted']);

        $this->post(route('ahgnaz.transfer-store'), $fields)->assertSessionHasNoErrors();
        $row = DB::table('naz_transfer')->where('transferring_agency', 'NZF transferring_agency')->first();
        $this->assertNotNull($row);
        $this->assertMatchesRegularExpression('/^TR-'.date('Y').'-\d{4}$/', $row->transfer_number);
        $this->assertSame($schedule, (int) $row->schedule_id);
        $this->assertSame($fields['agency_email'], $row->agency_email);
        $this->assertSame('NZF description', $row->description);
        $this->assertSame(1, (int) $row->contains_restricted);
        $this->assertSame(4, (int) $row->quantity_boxes);
        $this->assertSame($fields['transfer_type'], $row->transfer_type);
        $this->assertSame($this->userId, (int) $row->created_by);

        $this->from(route('ahgnaz.transfer-create'))->post(route('ahgnaz.transfer-store'), ['agency_email' => 'nope', 'date_range_start' => '2026-05-01', 'date_range_end' => '2026-01-01'])
            ->assertSessionHasErrors(['transferring_agency', 'agency_email', 'date_range_end']);
    }

    public function test_draft_schedule_is_approved_from_its_page(): void
    {
        $id = (int) DB::table('naz_records_schedule')->insertGetId([
            'schedule_number' => 'NZF-APR-'.uniqid(), 'agency_name' => 'Approval Agency', 'record_series' => 'Approval Series',
            'retention_period_active' => 7, 'disposal_action' => 'destroy', 'status' => 'draft',
            'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('ahgnaz.schedule-view', $id))->assertOk()
            ->assertSee('action="'.route('ahgnaz.schedule-approve', $id).'"', false);

        $this->post(route('ahgnaz.schedule-approve', $id), ['approved_by' => ''])->assertSessionHasErrors('approved_by');
        $this->assertSame('draft', DB::table('naz_records_schedule')->where('id', $id)->value('status'));

        $this->post(route('ahgnaz.schedule-approve', $id), ['approved_by' => 'Director, NAZ', 'effective_date' => '2027-01-01'])
            ->assertRedirect(route('ahgnaz.schedule-view', $id));
        $row = DB::table('naz_records_schedule')->where('id', $id)->first();
        $this->assertSame('approved', $row->status);
        $this->assertSame('Director, NAZ', $row->approved_by);
        $this->assertSame(now()->toDateString(), substr((string) $row->approval_date, 0, 10));
        $this->assertSame('2027-01-01', substr((string) $row->effective_date, 0, 10));
        $this->assertTrue(DB::table('naz_audit_log')->where('action_type', 'approve')->where('entity_id', $id)->exists());

        // Approved: no button, and a second approval is refused.
        $this->get(route('ahgnaz.schedule-view', $id))->assertOk()
            ->assertDontSee('action="'.route('ahgnaz.schedule-approve', $id).'"', false);
        $this->post(route('ahgnaz.schedule-approve', $id), ['approved_by' => 'Someone else'])->assertSessionHas('error');
        $this->assertSame('Director, NAZ', DB::table('naz_records_schedule')->where('id', $id)->value('approved_by'));
    }

    public function test_transfer_status_is_changed_from_its_page(): void
    {
        $id = (int) DB::table('naz_transfer')->insertGetId([
            'transfer_number' => 'NZF-TRS-'.uniqid(), 'transferring_agency' => 'Status Agency', 'status' => 'proposed',
            'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('ahgnaz.transfer-view', $id))->assertOk()
            ->assertSee('action="'.route('ahgnaz.transfer-status', $id).'"', false)
            ->assertSee('<option value="accessioned"', false);

        // Accessioning needs an accession number; unknown statuses are refused.
        $this->post(route('ahgnaz.transfer-status', $id), ['status' => 'accessioned'])->assertSessionHasErrors('accession_number');
        $this->post(route('ahgnaz.transfer-status', $id), ['status' => 'vanished'])->assertSessionHasErrors('status');
        $this->assertSame('proposed', DB::table('naz_transfer')->where('id', $id)->value('status'));

        $this->post(route('ahgnaz.transfer-status', $id), ['status' => 'accessioned', 'accession_number' => 'ACC-2026-77', 'location_assigned' => 'Strongroom 3'])
            ->assertRedirect(route('ahgnaz.transfer-view', $id));
        $row = DB::table('naz_transfer')->where('id', $id)->first();
        $this->assertSame('accessioned', $row->status);
        $this->assertSame('ACC-2026-77', $row->accession_number);
        $this->assertSame('Strongroom 3', $row->location_assigned);
        $this->assertSame(now()->toDateString(), substr((string) $row->actual_date, 0, 10));
        $this->assertSame($this->userId, (int) $row->received_by);
        $this->assertTrue(DB::table('naz_audit_log')->where('action_type', 'transfer_accessioned')->where('entity_id', $id)->exists());

        $this->post(route('ahgnaz.transfer-status', $id), ['status' => 'rejected', 'rejection_reason' => 'Wrong agency'])->assertRedirect();
        $row = DB::table('naz_transfer')->where('id', $id)->first();
        $this->assertSame('rejected', $row->status);
        $this->assertSame('Wrong agency', $row->rejection_reason);
        $this->get(route('ahgnaz.transfer-view', $id))->assertSee('Wrong agency');
    }
}
