<?php

/**
 * Exhibition tick list (docs/qa/tick-lists/04-ahg-exhibition.md): the
 * exhibition add/edit/record/delete screens, venues, object placement
 * details, dashboard statistics, the space and opening option lists and the
 * opening join, proved field by field on heratio_test.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgExhibition\Services\ExhibitionEventService;
use AhgExhibition\Services\ExhibitionService;
use AhgExhibition\Services\ExhibitionSpaceService;
use AhgExhibition\Services\ExhibitionVocabulary;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExhibitionCrudTickTest extends TestCase
{
    use DatabaseTransactions;

    /** Every field of the add/edit form with a value of its kind. */
    private const FULL = [
        'title' => 'QA Tick Show', 'subtitle' => 'QA subtitle', 'exhibition_type' => 'permanent',
        'project_code' => 'QA-77', 'theme' => 'QA theme', 'description' => 'QA description text',
        'opening_date' => '2027-02-01', 'closing_date' => '2027-05-31',
        'venue_name' => 'QA Venue Hall', 'curator_name' => 'QA Curator', 'designer_name' => 'QA Designer',
        'organized_by' => 'QA Organiser', 'status' => 'planning', 'budget_amount' => '12500.50',
        'budget_currency' => 'USD', 'expected_visitors' => '4200', 'admission_fee' => '35.00',
        'is_free_admission' => '1', 'notes' => 'QA internal note',
        'planning_start_date' => '2026-09-01', 'preparation_start_date' => '2026-11-01',
        'installation_start_date' => '2027-01-10', 'actual_closing_date' => '2027-06-02',
        'actual_cost' => '11800.25', 'actual_visitors' => '3900', 'total_insurance_value' => '2500000.00',
        'insurance_provider' => 'QA Insurers', 'insurance_policy_number' => 'POL-QA-1', 'sponsored_by' => 'QA Sponsor Trust',
    ];

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'exq-'.$id, 'email' => uniqid('exq-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u)
    {
        return $this->actingAs($u)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function ensureCurrency(string $code): void
    {
        DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => 'research_currency', 'taxonomy_label' => 'Currency', 'code' => $code, 'label' => $code, 'sort_order' => 1, 'is_active' => 1]);
    }

    private function create(User $admin, array $over = []): int
    {
        $this->ensureCurrency('USD');
        $this->ensureCurrency('ZAR');
        $data = $over + self::FULL;
        $this->as($admin)->post('/exhibition/add', $data)->assertRedirect()->assertSessionHasNoErrors();

        return (int) DB::table('exhibition')->where('title', $data['title'])->orderByDesc('id')->value('id');
    }

    private function informationObject(string $title): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);

        return $id;
    }

    public function test_add_saves_every_field_and_the_record_page_shows_it(): void
    {
        $admin = $this->admin();
        $id = $this->create($admin);
        $row = DB::table('exhibition')->find($id);
        foreach (self::FULL as $field => $value) {
            $this->assertEquals($value, $row->{$field}, "$field not saved on create");
        }
        $this->assertSame('USD', $row->admission_currency);

        $page = $this->actingAs($admin)->get('/exhibition/'.$id)->assertOk();
        foreach (['QA Tick Show', 'QA subtitle', 'Permanent Exhibition', 'QA-77', 'QA theme', 'QA description text',
            '2027-02-01', '2027-05-31', 'QA Venue Hall', 'QA Curator', 'QA Designer', 'QA Organiser',
            '12,500.50', 'Free', '4,200', 'QA internal note', '2026-09-01', '2026-11-01', '2027-01-10', '2027-06-02',
            '11,800.25', '3,900', '2,500,000.00', 'QA Insurers', 'POL-QA-1', 'QA Sponsor Trust'] as $text) {
            $page->assertSee($text, false);
        }
        $page->assertSee('Planning');
    }

    public function test_add_form_offers_dropdown_values_and_cancel_returns(): void
    {
        $admin = $this->admin();
        $page = $this->actingAs($admin)->get('/exhibition/add')->assertOk();
        $svc = new ExhibitionService('en');
        foreach (array_keys($svc->getTypes()) as $code) {
            $page->assertSee('value="'.$code.'"', false);
        }
        foreach (array_keys($svc->getStatuses()) as $code) {
            $page->assertSee('value="'.$code.'"', false);
        }
        foreach (array_keys($svc->getCurrencies()) as $code) {
            $page->assertSee('value="'.$code.'"', false);
        }
        $page->assertSee('name="venue_id"', false)->assertSee(route('exhibition.venues'), false)
            ->assertSee('href="'.route('exhibition.index').'"', false);
        $before = DB::table('exhibition')->count();
        $this->as($admin)->post('/exhibition/add', ['title' => 'x', 'status' => 'not-a-status'])->assertSessionHasErrors('status');
        $this->assertSame($before, DB::table('exhibition')->count());
    }

    public function test_edit_reloads_saves_changes_keeps_untouched_fields_and_clears(): void
    {
        $admin = $this->admin();
        $id = $this->create($admin, ['title' => 'QA Edit Show']);

        $form = $this->actingAs($admin)->get('/exhibition/'.$id.'/edit')->assertOk();
        foreach (['QA Edit Show', 'QA subtitle', 'QA-77', 'QA theme', 'QA description text', '2027-02-01', 'QA Venue Hall',
            'QA Curator', 'QA Designer', 'QA Organiser', '12500.50', '4200', '35.00', 'QA internal note', '2026-09-01',
            '11800.25', '3900', '2500000.00', 'QA Insurers', 'POL-QA-1', 'QA Sponsor Trust'] as $value) {
            $form->assertSee($value, false);
        }
        $form->assertSee('value="permanent" selected', false)->assertSee('value="planning" selected', false)
            ->assertSee('value="USD" selected', false)->assertSee('id="ex-free" name="is_free_admission" class="form-check-input" value="1" checked', false);

        // U: change every field.
        $changed = ['title' => 'QA Edit Show 2', 'subtitle' => 'Sub 2', 'exhibition_type' => 'temporary', 'project_code' => 'QA-78',
            'theme' => 'Theme 2', 'description' => 'Desc 2', 'opening_date' => '2027-03-01', 'closing_date' => '2027-07-01',
            'venue_name' => 'Hall 2', 'curator_name' => 'Cur 2', 'designer_name' => 'Des 2', 'organized_by' => 'Org 2',
            'status' => 'preparation', 'budget_amount' => '99.00', 'budget_currency' => 'ZAR', 'expected_visitors' => '10',
            'admission_fee' => '5.00', 'notes' => 'Note 2', 'planning_start_date' => '2026-08-01', 'preparation_start_date' => '2026-10-01',
            'installation_start_date' => '2027-02-15', 'actual_closing_date' => '2027-07-03', 'actual_cost' => '98.00',
            'actual_visitors' => '9', 'total_insurance_value' => '1000.00', 'insurance_provider' => 'Ins 2',
            'insurance_policy_number' => 'POL-2', 'sponsored_by' => 'Sponsor 2'];
        $this->as($admin)->post('/exhibition/'.$id.'/edit', $changed)->assertRedirect('/exhibition/'.$id)->assertSessionHasNoErrors();
        $row = DB::table('exhibition')->find($id);
        foreach ($changed as $field => $value) {
            $this->assertEquals($value, $row->{$field}, "$field not updated");
        }
        $this->assertSame(0, (int) $row->is_free_admission, 'unticking Free Admission must save off');

        // U2: a post with only the title keeps every other column.
        $this->as($admin)->post('/exhibition/'.$id.'/edit', ['title' => 'QA Edit Show 3'])->assertRedirect();
        $row2 = DB::table('exhibition')->find($id);
        foreach (array_diff_key($changed, ['title' => 1]) as $field => $value) {
            $this->assertEquals($value, $row2->{$field}, "$field lost when another field was edited");
        }

        // D: clearing saves empty.
        $cleared = array_fill_keys(['subtitle', 'project_code', 'theme', 'description', 'opening_date', 'closing_date', 'venue_name',
            'curator_name', 'designer_name', 'organized_by', 'budget_amount', 'expected_visitors', 'admission_fee', 'notes',
            'planning_start_date', 'preparation_start_date', 'installation_start_date', 'actual_closing_date', 'actual_cost',
            'actual_visitors', 'total_insurance_value', 'insurance_provider', 'insurance_policy_number', 'sponsored_by'], '');
        $this->as($admin)->post('/exhibition/'.$id.'/edit', ['title' => 'QA Edit Show 3'] + $cleared)->assertRedirect()->assertSessionHasNoErrors();
        $row3 = DB::table('exhibition')->find($id);
        foreach (array_keys($cleared) as $field) {
            $this->assertNull($row3->{$field}, "$field not cleared");
        }
        $this->actingAs($admin)->get('/exhibition/'.$id)->assertOk()->assertDontSee('Note 2')->assertDontSee('Sponsor 2');
    }

    public function test_delete_button_route_removes_the_exhibition_and_its_rows_but_keeps_loans(): void
    {
        $admin = $this->admin();
        $id = $this->create($admin, ['title' => 'QA Delete Show']);
        $this->actingAs($admin)->get('/exhibition/'.$id)->assertSee(route('exhibition.destroy', ['id' => $id]), false)->assertSee('Delete exhibition');
        $io = $this->informationObject('QA delete object');
        (new ExhibitionService('en'))->addObject($id, $io, []);
        DB::table('exhibition_section')->insert(['exhibition_id' => $id, 'title' => 'QA sec', 'created_at' => now(), 'updated_at' => now()]);
        $loan = (int) DB::table('ahg_loan')->insertGetId(['loan_number' => 'QA-L-'.uniqid(), 'loan_type' => 'in', 'partner_institution' => 'QA Lender', 'title' => 'QA loan', 'exhibition_id' => $id, 'created_at' => now(), 'updated_at' => now()]);

        $this->as($admin)->post('/exhibition/'.$id.'/delete')->assertRedirect(route('exhibition.index'));
        $this->assertNull(DB::table('exhibition')->find($id));
        $this->assertSame(0, DB::table('exhibition_object')->where('exhibition_id', $id)->count());
        $this->assertSame(0, DB::table('exhibition_section')->where('exhibition_id', $id)->count());
        $this->assertNotNull(DB::table('ahg_loan')->find($loan), 'a loan must never be deleted with the exhibition');
        $this->assertNull(DB::table('ahg_loan')->where('id', $loan)->value('exhibition_id'));
        $this->as($admin)->post('/exhibition/'.$id.'/delete')->assertNotFound();
    }

    public function test_venues_screen_adds_and_edits_and_the_exhibition_picker_offers_them(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/exhibition/venues')->assertOk()->assertSee('Add venue');
        $fields = ['name' => 'QA Venue One', 'code' => 'QV1', 'address_line1' => '1 QA Road', 'address_line2' => 'Wing B', 'city' => 'QA City',
            'province_state' => 'QA Province', 'postal_code' => '0001', 'country' => 'QA Land', 'contact_name' => 'QA Contact',
            'contact_email' => 'venue@example.test', 'contact_phone' => '+27 11 555 0100', 'website' => 'https://example.test', 'notes' => 'QA venue note', 'is_active' => '1'];
        $this->as($admin)->post('/exhibition/venues', $fields)->assertRedirect(route('exhibition.venues'))->assertSessionHasNoErrors();
        $venue = DB::table('exhibition_venue')->where('name', 'QA Venue One')->first();
        foreach ($fields as $f => $v) {
            $this->assertEquals($v, $venue->{$f}, "venue $f");
        }
        $this->actingAs($admin)->get('/exhibition/venues?edit='.$venue->id)->assertOk()->assertSee('value="QA City"', false)->assertSee('Save venue');

        // Picker: offered on add, saved, shown on the record.
        $this->actingAs($admin)->get('/exhibition/add')->assertSee('<option value="'.$venue->id.'" >QA Venue One</option>', false);
        $exId = $this->create($admin, ['title' => 'QA Venue Show', 'venue_id' => (string) $venue->id, 'venue_name' => '']);
        $this->assertSame((int) $venue->id, (int) DB::table('exhibition')->where('id', $exId)->value('venue_id'));
        $this->actingAs($admin)->get('/exhibition/'.$exId)->assertSee('exhibition-venue-record', false)->assertSee('QA Venue One');

        // Edit: change, untick active (not offered on add, still selected on this exhibition), clear.
        $this->as($admin)->post('/exhibition/venues/'.$venue->id, ['name' => 'QA Venue Renamed', 'city' => ''])->assertRedirect();
        $v2 = DB::table('exhibition_venue')->find($venue->id);
        $this->assertSame('QA Venue Renamed', $v2->name);
        $this->assertNull($v2->city);
        $this->assertSame(0, (int) $v2->is_active);
        $this->assertSame('QV1', $v2->code, 'a field not posted keeps its value');
        $this->actingAs($admin)->get('/exhibition/add')->assertDontSee('QA Venue Renamed');
        $this->actingAs($admin)->get('/exhibition/'.$exId.'/edit')->assertSee('<option value="'.$venue->id.'" selected', false);
        $this->as($admin)->post('/exhibition/'.$exId.'/edit', ['title' => 'QA Venue Show', 'venue_id' => ''])->assertRedirect();
        $this->assertNull(DB::table('exhibition')->where('id', $exId)->value('venue_id'));
    }

    public function test_dashboard_counts_statuses_in_dropdown_order_without_codes_outside_it(): void
    {
        $admin = $this->admin();
        $stats = (new ExhibitionService('en'))->getStatistics();
        $this->assertArrayNotHasKey('completed', $stats, 'there is no "completed" exhibition status in the Dropdown Manager');
        $this->assertArrayNotHasKey('planning', $stats);
        $known = array_keys((new ExhibitionService('en'))->getStatuses());
        $order = array_values(array_intersect($known, array_keys($stats['by_status'])));
        $this->assertSame($order, array_values(array_intersect(array_keys($stats['by_status']), $known)), 'by_status must follow the dropdown order');
        $this->assertSame(DB::table('exhibition')->whereNotNull('status')->count(), array_sum($stats['by_status']));
        $this->actingAs($admin)->get('/exhibition')->assertOk()->assertSee('Exhibition Dashboard')->assertSee(route('exhibition.venues'), false);
        $this->actingAs($admin)->get('/exhibition/dashboard')->assertOk()->assertSee('Exhibition Dashboard');
        $this->actingAs($admin)->get('/museum/exhibitions')->assertOk()->assertSee('Exhibition Dashboard');
    }

    public function test_object_placement_details_save_show_reload_keep_and_clear(): void
    {
        $admin = $this->admin();
        $id = $this->create($admin, ['title' => 'QA Object Show']);
        $io = $this->informationObject('QA placed object');
        $placement = (new ExhibitionService('en'))->addObject($id, $io, []);
        $report = (int) DB::table('condition_report')->insertGetId(['information_object_id' => $io, 'assessment_date' => '2026-12-01', 'overall_rating' => 'good', 'context' => 'exhibition', 'created_at' => now(), 'updated_at' => now()]);
        $otherIo = $this->informationObject('QA other object');
        $foreignReport = (int) DB::table('condition_report')->insertGetId(['information_object_id' => $otherIo, 'assessment_date' => '2026-12-02', 'created_at' => now(), 'updated_at' => now()]);
        $loan = (int) DB::table('ahg_loan')->insertGetId(['loan_number' => 'QA-LO-'.uniqid(), 'loan_type' => 'in', 'partner_institution' => 'QA Lender', 'title' => 'QA object loan', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ahg_loan_object')->insert(['loan_id' => $loan, 'information_object_id' => $io, 'created_at' => now(), 'updated_at' => now()]);

        $page = $this->actingAs($admin)->get('/exhibition/'.$id.'/objects')->assertOk();
        $page->assertSee('name="label_text"', false)->assertSee('name="loan_id"', false)->assertSee('name="pre_installation_condition_report_id"', false)
            ->assertSee('&quot;'.$report.'&quot;', false)->assertSee('QA object loan');

        $details = ['label_text' => 'QA label', 'label_credits' => 'QA credit', 'mount_required' => '1', 'mount_description' => 'QA cradle',
            'max_lux_level' => '50', 'climate_controlled' => '1', 'pre_installation_condition_report_id' => (string) $report,
            'post_exhibition_condition_report_id' => (string) $report, 'loan_id' => (string) $loan];
        $url = '/exhibition/'.$id.'/objects/'.$placement;
        $this->as($admin)->post($url, $details)->assertRedirect()->assertSessionHasNoErrors();
        $row = DB::table('exhibition_object')->find($placement);
        foreach ($details as $f => $v) {
            $this->assertEquals($v, $row->{$f}, "$f not saved");
        }
        $this->actingAs($admin)->get('/exhibition/'.$id.'/objects')->assertSee('Label: QA label')->assertSee('Mount: QA cradle')
            ->assertSee('Max 50 lux')->assertSee('Climate controlled')->assertSee('Loan: ')->assertSee('data-label-text="QA label"', false)
            ->assertSee('data-pre-report="'.$report.'"', false)->assertSee('data-loan="'.$loan.'"', false);

        // U2: a status-only post keeps every detail.
        $this->as($admin)->post($url, ['status' => 'confirmed'])->assertRedirect();
        $kept = DB::table('exhibition_object')->find($placement);
        foreach ($details as $f => $v) {
            $this->assertEquals($v, $kept->{$f}, "$f lost on a status change");
        }
        // A report of another object, or a loan that does not exist, is refused.
        $this->as($admin)->post($url, ['pre_installation_condition_report_id' => (string) $foreignReport])->assertSessionHasErrors('pre_installation_condition_report_id');
        $this->as($admin)->post($url, ['loan_id' => '999999999'])->assertSessionHasErrors('loan_id');
        // D: clearing and unticking.
        $this->as($admin)->post($url, ['label_text' => '', 'label_credits' => '', 'mount_required' => '0', 'mount_description' => '', 'max_lux_level' => '',
            'climate_controlled' => '0', 'pre_installation_condition_report_id' => '', 'post_exhibition_condition_report_id' => '', 'loan_id' => ''])->assertRedirect();
        $clear = DB::table('exhibition_object')->find($placement);
        foreach (['label_text', 'label_credits', 'mount_description', 'max_lux_level', 'pre_installation_condition_report_id', 'post_exhibition_condition_report_id', 'loan_id'] as $f) {
            $this->assertNull($clear->{$f}, "$f not cleared");
        }
        $this->assertSame(0, (int) $clear->mount_required);
        $this->assertSame(0, (int) $clear->climate_controlled);
    }

    public function test_section_buttons_filter_the_objects_table(): void
    {
        $admin = $this->admin();
        $id = $this->create($admin, ['title' => 'QA Section Show']);
        $svc = new ExhibitionService('en');
        $s1 = (int) DB::table('exhibition_section')->insertGetId(['exhibition_id' => $id, 'title' => 'QA Room A', 'created_at' => now(), 'updated_at' => now()]);
        $s2 = (int) DB::table('exhibition_section')->insertGetId(['exhibition_id' => $id, 'title' => 'QA Room B', 'created_at' => now(), 'updated_at' => now()]);
        $svc->addObject($id, $this->informationObject('QA object in A'), ['section_id' => $s1]);
        $svc->addObject($id, $this->informationObject('QA object in B'), ['section_id' => $s2]);

        $all = $this->actingAs($admin)->get('/exhibition/'.$id.'/objects')->assertOk();
        $all->assertSee('QA object in A')->assertSee('QA object in B')
            ->assertSee('href="'.route('exhibition.objects', ['id' => $id, 'section' => $s1]).'"', false);
        $this->actingAs($admin)->get('/exhibition/'.$id.'/objects?section='.$s1)->assertOk()
            ->assertSee('QA object in A')->assertDontSee('QA object in B');
        $this->actingAs($admin)->get('/exhibition/'.$id.'/events?filter=upcoming')->assertOk()
            ->assertSee('href="'.route('exhibition.events', ['id' => $id, 'filter' => 'past']).'"', false);
    }

    public function test_space_types_units_and_opening_statuses_come_from_the_dropdown_manager(): void
    {
        $admin = $this->admin();
        $this->assertNotEmpty(ExhibitionVocabulary::spaceTypes());
        $this->assertTrue(DB::table('ahg_dropdown')->where('taxonomy', ExhibitionVocabulary::SPACE_TYPE)->exists(), 'seeded on first use');
        DB::table('ahg_dropdown')->insertOrIgnore([
            ['taxonomy' => ExhibitionVocabulary::SPACE_TYPE, 'taxonomy_label' => 'x', 'code' => 'qa_atrium', 'label' => 'QA Atrium', 'sort_order' => 99, 'is_active' => 1],
            ['taxonomy' => ExhibitionVocabulary::CAPACITY_UNIT, 'taxonomy_label' => 'x', 'code' => 'qa_easels', 'label' => 'QA Easels', 'sort_order' => 99, 'is_active' => 1],
        ]);
        ExhibitionVocabulary::capacityUnits();
        DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => ExhibitionVocabulary::CAPACITY_UNIT, 'taxonomy_label' => 'x', 'code' => 'qa_easels', 'label' => 'QA Easels', 'sort_order' => 99, 'is_active' => 1]);
        $this->actingAs($admin)->get('/exhibition-space/add')->assertOk()->assertSee('QA Atrium')->assertSee('QA Easels');
        $spaceId = (new ExhibitionSpaceService)->create(['name' => 'QA Vocab Space', 'space_type' => 'qa_atrium', 'capacity_unit' => 'qa_easels']);
        $space = DB::table('ahg_exhibition_space')->find($spaceId);
        $this->assertSame('qa_atrium', $space->space_type, 'a type added in the Dropdown Manager is accepted');
        $this->assertSame('qa_easels', $space->capacity_unit);

        ExhibitionVocabulary::openingStatuses();
        DB::table('ahg_dropdown')->where('taxonomy', ExhibitionVocabulary::OPENING_STATUS)->where('code', 'live')->update(['label' => 'QA On air']);
        DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => ExhibitionVocabulary::OPENING_STATUS, 'taxonomy_label' => 'x', 'code' => 'qa_bogus', 'label' => 'QA Bogus', 'sort_order' => 99, 'is_active' => 1]);
        $statuses = ExhibitionVocabulary::openingStatuses();
        $this->assertSame('QA On air', $statuses['live']);
        $this->assertArrayNotHasKey('qa_bogus', $statuses, 'only codes the opening workflow knows');
        $this->assertSame(array_keys(ExhibitionEventService::STATUSES), array_keys(array_intersect_key(ExhibitionEventService::STATUSES, $statuses)));
    }

    public function test_opening_join_is_a_post_and_the_old_get_link_only_reopens_the_page(): void
    {
        $spaceId = (new ExhibitionSpaceService)->create(['name' => 'QA Join Space']);
        $events = new ExhibitionEventService;
        $eventId = $events->schedule($spaceId, ['title' => 'QA live opening', 'starts_at' => now()->addMinutes(5)->format('Y-m-d H:i:s'), 'duration_minutes' => 60]);
        $event = $events->getById($eventId);
        $rsvp = $events->rsvp($event, ['name' => 'QA Guest', 'email' => 'guest@example.test', 'party_size' => 1]);

        // GET no longer pins the attendee (it did before: a GET that changed state).
        $this->get('/exhibition-space/opening/'.$event->public_token.'/join?t='.$rsvp->ticket_code)
            ->assertRedirect(route('exhibition-space.opening-public', ['token' => $event->public_token]))
            ->assertSessionMissing('exhibition_event_attendee');
        $page = $this->withSession(['ticket' => $rsvp->ticket_code])->get('/exhibition-space/opening/'.$event->public_token)->assertOk();
        $page->assertSee('id="opJoinForm"', false)->assertSee('name="t" value="'.$rsvp->ticket_code.'"', false);

        $this->withoutMiddleware(VerifyCsrfToken::class)->post('/exhibition-space/opening/'.$event->public_token.'/join', ['t' => $rsvp->ticket_code])
            ->assertRedirect()->assertSessionHas('exhibition_event_attendee.ticket_code', $rsvp->ticket_code);
        $this->withoutMiddleware(VerifyCsrfToken::class)->post('/exhibition-space/opening/'.$event->public_token.'/join', ['t' => 'wrong'])
            ->assertRedirect(route('exhibition-space.opening-public', ['token' => $event->public_token]))->assertSessionHas('error');
    }
}
