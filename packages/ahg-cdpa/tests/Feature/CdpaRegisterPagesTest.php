<?php

/**
 * The CDPA processing, DPIA, consent, DPO and reports pages show what is
 * recorded, and the breach, DPIA and request record pages show the record and
 * save their update forms. They used to be placeholders ("No records found."
 * whatever the register held, or "Content for Dpo.").
 */

namespace AhgCdpa\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CdpaRegisterPagesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('cdpa_dpo')) {
            $this->markTestSkipped('CDPA tables not installed');
        }
        $this->signInAsAdmin();
    }

    public function test_each_register_page_lists_its_records(): void
    {
        $now = now();
        $activity = DB::table('cdpa_processing_activity')->insertGetId(['name' => 'Reading room registrations', 'category' => 'research', 'data_types' => 'Names, ID numbers', 'purpose' => 'Access control', 'legal_basis' => 'consent', 'cross_border' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('cdpa_dpia')->insert(['name' => 'Biometric gate DPIA', 'processing_activity_id' => $activity, 'risk_level' => 'high', 'status' => 'draft', 'assessment_date' => '2026-12-01', 'assessor_name' => 'T. Moyo', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('cdpa_consent')->insert(['data_subject_name' => 'Rudo Chikwanha', 'purpose' => 'Photograph use', 'processing_activity_id' => $activity, 'consent_date' => '2026-11-02', 'consent_method' => 'written', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('cdpa_consent')->insert(['data_subject_name' => 'Tendai Ncube', 'purpose' => 'Oral history', 'consent_date' => '2026-10-02', 'withdrawal_date' => '2026-12-01', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $dpo = DB::table('cdpa_dpo')->insertGetId(['name' => 'Farai Dube', 'email' => 'dpo@example.test', 'hit_cert_number' => 'HIT-2026-77', 'appointment_date' => '2026-01-15', 'form_dp2_submitted' => 1, 'form_dp2_ref' => 'DP2-0042', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgcdpa.processing'))->assertOk()->assertSee('Reading room registrations')->assertSee(route('ahgcdpa.processing-edit', ['id' => $activity]), false)->assertDontSee('No processing activities registered.');
        $this->get(route('ahgcdpa.dpia'))->assertOk()->assertSee('Biometric gate DPIA')->assertSee('Reading room registrations')->assertSee('T. Moyo');
        $this->get(route('ahgcdpa.consent'))->assertOk()->assertSee('Rudo Chikwanha')->assertSee('Tendai Ncube')->assertSee('Withdrawn');
        $this->get(route('ahgcdpa.dpo'))->assertOk()->assertSee('Farai Dube')->assertSee('HIT-2026-77')->assertSee('DP2-0042')->assertSee(route('ahgcdpa.dpo-edit', ['id' => $dpo]), false)->assertDontSee('Content for Dpo');
        $this->get(route('ahgcdpa.reports'))->assertOk()->assertSee('Processing activities by category')->assertSee('Research')->assertDontSee('Content for Reports');
    }

    public function test_breach_page_shows_the_breach_and_saves_its_update(): void
    {
        $now = now();
        $id = DB::table('cdpa_breach')->insertGetId(['reference_number' => 'BRE-T-901', 'incident_date' => $now->copy()->subDays(5), 'discovery_date' => $now->copy()->subDays(4), 'description' => 'Laptop left on a train', 'breach_type' => 'loss', 'severity' => 'high', 'records_affected' => 1200, 'status' => 'investigating', 'potraz_notified' => 0, 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgcdpa.breach-view', ['id' => $id]))->assertOk()
            ->assertSee('BRE-T-901')->assertSee('Laptop left on a train')->assertSee('1,200')
            ->assertSee('POTRAZ Notification Overdue!')->assertDontSee('Content for');

        $this->post(route('ahgcdpa.breach-view', ['id' => $id]), ['status' => 'contained', 'potraz_notified' => 1, 'potraz_notified_date' => '2026-12-10', 'potraz_reference' => 'PZ-77', 'remediation' => 'Remote wipe'])
            ->assertRedirect(route('ahgcdpa.breach-view', ['id' => $id]));
        $row = DB::table('cdpa_breach')->where('id', $id)->first();
        $this->assertSame(['contained', 1, 'PZ-77', 'Remote wipe'], [$row->status, (int) $row->potraz_notified, $row->potraz_reference, $row->remediation]);

        $this->get(route('ahgcdpa.breach-view', ['id' => $id]))->assertSee('PZ-77')->assertDontSee('POTRAZ Notification Overdue!')->assertSee('Breach updated');
    }

    public function test_dpia_page_shows_the_assessment_and_saves_its_update(): void
    {
        $now = now();
        $id = DB::table('cdpa_dpia')->insertGetId(['name' => 'CCTV in reading room', 'description' => 'Cameras over the tables', 'risk_level' => 'medium', 'status' => 'draft', 'assessment_date' => '2026-12-02', 'assessor_name' => 'K. Banda', 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgcdpa.dpia-view', ['id' => $id]))->assertOk()->assertSee('CCTV in reading room')->assertSee('Cameras over the tables')->assertSee('K. Banda')->assertDontSee('Content for');

        $this->post(route('ahgcdpa.dpia-view', ['id' => $id]), ['status' => 'approved', 'risk_level' => 'high', 'residual_risk_level' => 'low', 'mitigation_measures' => 'Signage and 30-day retention', 'dpo_approval' => 1, 'dpo_approval_date' => '2026-12-11'])
            ->assertRedirect(route('ahgcdpa.dpia-view', ['id' => $id]));
        $row = DB::table('cdpa_dpia')->where('id', $id)->first();
        $this->assertSame(['approved', 'high', 'low', 1], [$row->status, $row->risk_level, $row->residual_risk_level, (int) $row->dpo_approval]);

        $this->get(route('ahgcdpa.dpia-view', ['id' => $id]))->assertSee('Signage and 30-day retention');
    }

    public function test_request_page_shows_the_request_and_saves_its_update(): void
    {
        $now = now();
        $id = DB::table('cdpa_data_subject_request')->insertGetId(['request_type' => 'access', 'reference_number' => 'DSR-T-55', 'data_subject_name' => 'Nyasha Moyo', 'data_subject_email' => 'nyasha@example.test', 'request_date' => '2026-11-01', 'due_date' => '2026-11-30', 'description' => 'Copy of my reader file', 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgcdpa.request-view', ['id' => $id]))->assertOk()->assertSee('DSR-T-55')->assertSee('Nyasha Moyo')->assertSee('Copy of my reader file')->assertSee('OVERDUE')->assertDontSee('Content for');

        $this->post(route('ahgcdpa.request-view', ['id' => $id]), ['status' => 'completed', 'response_notes' => 'File sent by post'])
            ->assertRedirect(route('ahgcdpa.request-view', ['id' => $id]));
        $row = DB::table('cdpa_data_subject_request')->where('id', $id)->first();
        $this->assertSame('completed', $row->status);
        $this->assertNotNull($row->completed_date);

        $this->get(route('ahgcdpa.request-view', ['id' => $id]))->assertSee('File sent by post')->assertDontSee('(OVERDUE)');
    }
}
