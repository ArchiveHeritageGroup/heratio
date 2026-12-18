<?php

/**
 * The privacy admin pages that used to be empty placeholders now show what
 * is recorded: consent list, jurisdictions (list, by region, detail),
 * notifications (with mark-read), and the compliance report. The old index
 * opens the dashboard, the redaction-editor link opens the record's editor,
 * and the PII review links each finding to its record by title.
 */

namespace AhgPrivacy\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PrivacyAdminPagesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('privacy_jurisdiction') || ! Schema::hasTable('privacy_notification')) {
            $this->markTestSkipped('Privacy tables not installed');
        }
        $this->signInAsAdmin();
    }

    private function jurisdiction(): int
    {
        $now = now();

        return DB::table('privacy_jurisdiction')->insertGetId([
            'code' => 'zz_test', 'name' => 'ZZ Test Act', 'full_name' => 'Zedland Data Protection Act 2026',
            'country' => 'Zedland', 'region' => 'Oceania', 'regulator' => 'Zedland Information Office',
            'regulator_url' => 'https://example.test/zio', 'dsar_days' => 21, 'breach_hours' => 48,
            'icon' => 'un', 'is_active' => 1, 'sort_order' => 999, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function test_jurisdiction_pages_list_and_detail_a_jurisdiction(): void
    {
        $id = $this->jurisdiction();
        DB::table('privacy_lawful_basis')->insert(['jurisdiction_code' => 'zz_test', 'code' => 'zz_consent', 'name' => 'Zedland consent basis', 'legal_reference' => 's 9(1)', 'requires_consent' => 1, 'requires_lia' => 0, 'is_active' => 1, 'sort_order' => 1]);
        DB::table('privacy_compliance_rule')->insert(['jurisdiction_code' => 'zz_test', 'category' => 'dsar', 'code' => 'ZZ-R1', 'name' => 'Answer within 21 days', 'check_type' => 'required', 'severity' => 'error', 'is_active' => 1, 'sort_order' => 1]);

        $this->get(route('ahgprivacy.jurisdiction-list'))->assertOk()->assertSee('ZZ Test Act')->assertSee('21 days', false)
            ->assertSee(route('ahgprivacy.jurisdiction-edit', ['id' => $id]), false)->assertDontSee('No records found');
        $this->get(route('ahgprivacy.jurisdictions'))->assertOk()->assertSee('Oceania')->assertSee('Zedland Data Protection Act 2026')
            ->assertSee(route('ahgprivacy.jurisdiction-info', ['code' => 'zz_test']), false);
        $this->get(route('ahgprivacy.jurisdiction-info', ['code' => 'zz_test']))->assertOk()
            ->assertSee('Zedland Information Office')->assertSee('Zedland consent basis')->assertSee('Answer within 21 days')->assertSee('48');
        $this->get(route('ahgprivacy.jurisdiction-info', ['code' => 'no_such_code']))->assertNotFound();
    }

    public function test_consent_list_shows_recorded_consents(): void
    {
        $now = now();
        $id = DB::table('privacy_consent_record')->insertGetId(['data_subject_id' => 'DS-4411', 'subject_name' => 'Lindiwe Khumalo', 'purpose' => 'Newsletter', 'consent_given' => 1, 'consent_date' => '2026-12-01', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgprivacy.consent-list'))->assertOk()->assertSee('Lindiwe Khumalo')->assertSee('DS-4411')->assertSee('Newsletter')
            ->assertSee(route('ahgprivacy.consent-view', ['id' => $id]), false)->assertDontSee('No consent records found');
    }

    public function test_notifications_list_and_mark_read(): void
    {
        $me = (int) auth()->id();
        $now = now();
        $a = DB::table('privacy_notification')->insertGetId(['user_id' => $me, 'entity_type' => 'ropa', 'entity_id' => 1, 'notification_type' => 'submitted', 'subject' => 'ROPA Submitted for Review: Payroll', 'link' => 'https://elsewhere.example/admin/privacy/ropa-view?id=1', 'is_read' => 0, 'created_at' => $now]);
        DB::table('privacy_notification')->insert(['user_id' => $me, 'entity_type' => 'ropa', 'entity_id' => 2, 'notification_type' => 'approved', 'subject' => 'ROPA Approved: Visitors', 'is_read' => 0, 'created_at' => $now]);
        DB::table('privacy_notification')->insert(['user_id' => $me + 100000, 'entity_type' => 'ropa', 'entity_id' => 3, 'notification_type' => 'approved', 'subject' => 'Someone else\'s notice', 'is_read' => 0, 'created_at' => $now]);

        $this->get(route('ahgprivacy.notifications'))->assertOk()->assertSee('ROPA Submitted for Review: Payroll')->assertSee('ROPA Approved: Visitors')->assertDontSee('Someone else');

        // An absolute link is followed on this site only.
        $this->post(route('ahgprivacy.notification-read', ['id' => $a]))->assertRedirect('/admin/privacy/ropa-view?id=1');
        $this->assertSame(1, (int) DB::table('privacy_notification')->where('id', $a)->value('is_read'));

        $this->post(route('ahgprivacy.notifications-read-all'))->assertRedirect(route('ahgprivacy.notifications'));
        $this->assertSame(0, DB::table('privacy_notification')->where('user_id', $me)->where('is_read', 0)->count());
        $this->get(route('ahgprivacy.notifications'))->assertSee('No unread notifications');
    }

    public function test_report_counts_requests_and_breaches(): void
    {
        $before = DB::table('privacy_dsar')->count();
        $now = now();
        DB::table('privacy_dsar')->insert(['reference_number' => 'DSAR-T-1', 'jurisdiction' => 'zz_test', 'request_type' => 'erasure', 'requestor_name' => 'A. Person', 'received_date' => '2026-12-01', 'due_date' => '2026-12-31', 'status' => 'received', 'created_at' => $now, 'updated_at' => $now]);

        $this->get(route('ahgprivacy.report'))->assertOk()->assertSee('Privacy Compliance Reports')->assertSee('erasure')->assertSee('ZZ_TEST')
            ->assertSee(number_format($before + 1));
    }

    public function test_old_index_and_redaction_link_open_working_pages(): void
    {
        $this->get(route('ahgprivacy.index'))->assertRedirect(route('ahgprivacy.dashboard'));

        $slug = DB::table('slug')->whereIn('object_id', DB::table('information_object')->select('id'))->first();
        if ($slug) {
            $this->get(route('ahgprivacy.visual-redaction-editor', ['id' => $slug->object_id]))
                ->assertRedirect(route('io.privacy.redaction', ['slug' => $slug->slug]));

            if (Schema::hasTable('ahg_ner_entity')) {
                DB::table('ahg_ner_entity')->insert(['object_id' => $slug->object_id, 'entity_type' => 'PERSON', 'entity_value' => 'Zz Reviewtest', 'status' => 'pending', 'created_at' => now()]);
                $this->get(route('ahgprivacy.pii-review'))->assertOk()->assertSee('Zz Reviewtest')
                    ->assertSee('href="'.url('/'.$slug->slug).'"', false)->assertDontSee('/index.php/');
            }
        }
        $this->get(route('ahgprivacy.visual-redaction-editor', ['id' => 0]))->assertRedirect(route('ahgprivacy.pii-review'));
    }

    public function test_draft_dpia_edit_page_has_a_submit_for_review_button_that_moves_it(): void
    {
        if (! Schema::hasTable('ahg_dpia')) {
            $this->markTestSkipped('DPIA table not installed');
        }
        $id = DB::table('ahg_dpia')->insertGetId(['name' => 'Zz visitor CCTV DPIA', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);

        $this->get(route('ahgprivacy.dpia.edit', ['id' => $id]))->assertOk()
            ->assertSee(route('ahgprivacy.dpia.review', ['id' => $id]), false)->assertSee('Submit for review');

        $this->post(route('ahgprivacy.dpia.review', ['id' => $id]))
            ->assertRedirect(route('ahgprivacy.dpia.edit', ['id' => $id, 'step' => 4]));
        $this->assertSame('review', DB::table('ahg_dpia')->where('id', $id)->value('status'));

        $this->get(route('ahgprivacy.dpia.edit', ['id' => $id]))->assertOk()
            ->assertDontSee(route('ahgprivacy.dpia.review', ['id' => $id]), false);
    }
}
