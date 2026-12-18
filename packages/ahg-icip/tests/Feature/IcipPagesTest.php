<?php

/**
 * The ICIP community, consent, consultation, record and report pages show
 * the records they are given. They used to be placeholders ("Content for ..."
 * or an empty table), although their handlers already loaded the data.
 */

namespace AhgIcip\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IcipPagesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $io;

    private string $slug;

    private int $community;

    private int $consent;

    private int $consultation;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('icip_consent') || ! Schema::hasTable('icip_consultation')) {
            $this->markTestSkipped('ICIP tables not installed');
        }
        $this->signInAsAdmin();

        $now = now();
        $this->io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $this->io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'ICIP-T-77', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Ceremonial song recordings']);
        $this->slug = 'icip-test-'.$this->io;
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => $this->slug]);

        $this->community = DB::table('icip_community')->insertGetId(['name' => 'Yarran River People', 'language_group' => 'Yarran', 'state_territory' => 'NSW', 'contact_name' => 'Aunty May', 'contact_email' => 'may@example.test', 'notes' => 'Prefers meetings on country', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->consent = DB::table('icip_consent')->insertGetId(['information_object_id' => $this->io, 'community_id' => $this->community, 'consent_status' => 'pending_consultation', 'consent_scope' => json_encode(['preservation_only']), 'consent_date' => '2026-11-01', 'consent_expiry_date' => now()->addDays(20)->toDateString(), 'consent_granted_by' => 'Elders council', 'conditions' => 'No public streaming', 'created_at' => $now, 'updated_at' => $now]);
        $this->consultation = DB::table('icip_consultation')->insertGetId(['information_object_id' => $this->io, 'community_id' => $this->community, 'consultation_type' => 'initial_contact', 'consultation_date' => '2026-11-20', 'consultation_method' => 'in_person', 'location' => 'Community hall', 'summary' => 'Discussed access to the song recordings', 'outcomes' => 'Agreed to restrict to family', 'community_representatives' => 'Aunty May', 'status' => 'follow_up_required', 'follow_up_date' => '2026-12-01', 'created_at' => $now, 'updated_at' => $now]);
    }

    public function test_community_consent_and_consultation_pages_show_their_record(): void
    {
        $this->get(route('ahgicip.community-view', ['id' => $this->community]))->assertOk()
            ->assertSee('Yarran River People')->assertSee('Aunty May')->assertSee('Prefers meetings on country')
            ->assertSee('Ceremonial song recordings')->assertSee('Discussed access to the song')
            ->assertSee(route('ahgicip.report-community', ['id' => $this->community]), false)->assertDontSee('Content for');

        $this->get(route('ahgicip.consent-view', ['id' => $this->consent]))->assertOk()
            ->assertSee('Pending Consultation')->assertSee('Elders council')->assertSee('No public streaming')
            ->assertSee(route('ahgicip.object-icip', ['slug' => $this->slug]), false)->assertDontSee('Content for');

        $this->get(route('ahgicip.consultation-view', ['id' => $this->consultation]))->assertOk()
            ->assertSee('Yarran River People')->assertSee('Community hall')->assertSee('Agreed to restrict to family')
            ->assertSee('Overdue')->assertDontSee('Content for');
    }

    public function test_record_pages_show_icip_overview_and_consultations(): void
    {
        $this->get(route('ahgicip.object-icip', ['slug' => $this->slug]))->assertOk()
            ->assertSee('Ceremonial song recordings')->assertSee('Pending Consultation')->assertSee('Yarran River People')
            ->assertSee(route('ahgicip.object-consultations', ['slug' => $this->slug]), false)->assertDontSee('Content for');

        $this->get(route('ahgicip.object-consultations', ['slug' => $this->slug]))->assertOk()
            ->assertSee('Discussed access to the song recordings')->assertSee('Agreed to restrict to family')
            ->assertSee(route('ahgicip.consultation-view', ['id' => $this->consultation]), false)->assertDontSee('Content for');
    }

    public function test_reports_list_the_records(): void
    {
        $this->get(route('ahgicip.reports'))->assertOk()->assertSee('Consent Status Distribution')->assertSee('Yarran River People')
            ->assertSee(route('ahgicip.report-community', ['id' => $this->community]), false);
        $this->get(route('ahgicip.report-pending'))->assertOk()->assertSee('Ceremonial song recordings')->assertSee('ICIP-T-77');
        $this->get(route('ahgicip.report-expiry', ['days' => 30]))->assertOk()->assertSee('Ceremonial song recordings')->assertSee('20 days');
        $this->get(route('ahgicip.report-expiry', ['days' => 10]))->assertOk()->assertDontSee('Ceremonial song recordings');
        $this->get(route('ahgicip.report-community', ['id' => $this->community]))->assertOk()
            ->assertSee('Consultation History')->assertSee('Ceremonial song recordings')->assertSee('In Person');
    }

    public function test_ocap_dashboard_community_delete_and_possession_are_reachable(): void
    {
        $this->get(route('ahgicip.dashboard'))->assertOk()->assertSee(route('ahgicip.ocap'), false);
        $this->get(route('ahgicip.ocap'))->assertOk();

        $loose = DB::table('icip_community')->insertGetId(['name' => 'Unlinked Test Clan', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->get(route('ahgicip.community-view', ['id' => $loose]))->assertOk()
            ->assertSee('action="'.route('ahgicip.community-delete').'"', false);
        $this->post(route('ahgicip.community-delete'), ['id' => $loose])->assertRedirect(route('ahgicip.communities'));
        $this->assertFalse(DB::table('icip_community')->where('id', $loose)->exists());

        if (! Schema::hasTable('icip_config') || ! Schema::hasColumn('icip_object_summary', 'possession_assertion')) {
            return;
        }
        DB::table('icip_config')->updateOrInsert(['config_key' => 'ocap_enabled'], ['config_value' => '1']);
        $this->get(route('ahgicip.object-icip', ['slug' => $this->slug]))->assertOk()
            ->assertSee('action="'.route('ahgicip.ocap-set-possession').'"', false);
        $this->post(route('ahgicip.ocap-set-possession'), ['information_object_id' => $this->io, 'possession' => 'community'])->assertRedirect();
        $this->assertSame('community', DB::table('icip_object_summary')->where('information_object_id', $this->io)->value('possession_assertion'));
        $this->get(route('ahgicip.ocap'))->assertOk()->assertSee('OCAP');
    }
}
