<?php

/**
 * Heratio - NAZ register and view pages: protected records, records
 * schedules, schedule view, transfer view and reports. Each test inserts its
 * own rows (the CI database is empty) and reads the page back.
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
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class NazPagesTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['naz_protected_record', 'naz_records_schedule', 'naz_transfer', 'naz_transfer_item'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("Table {$t} is missing.");
            }
        }
        $this->userId = (int) $this->signInAsAdmin()->id;
    }

    private function schedule(array $over = []): int
    {
        return (int) DB::table('naz_records_schedule')->insertGetId($over + [
            'schedule_number' => 'NZT-SCH-'.uniqid(),
            'agency_name' => 'Ministry of Fixture Affairs',
            'agency_code' => 'MFA-77',
            'record_series' => 'Fixture correspondence series',
            'description' => 'Schedule description text',
            'retention_period_active' => 7,
            'retention_period_semi' => 5,
            'disposal_action' => 'transfer',
            'legal_authority' => 'Fixture Act s.4',
            'classification' => 'restricted',
            'approved_by' => 'Fixture Approver',
            'approval_date' => '2026-01-15',
            'status' => 'approved',
            'notes' => 'Schedule note text',
            'created_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function transfer(int $scheduleId): int
    {
        $id = (int) DB::table('naz_transfer')->insertGetId([
            'transfer_number' => 'NZT-TR-'.uniqid(),
            'transferring_agency' => 'Fixture Records Office',
            'agency_contact' => 'Fixture Contact Person',
            'agency_email' => 'fixture@example.test',
            'schedule_id' => $scheduleId,
            'transfer_type' => 'voluntary',
            'description' => 'Transfer description text',
            'quantity_linear_metres' => 12.5,
            'quantity_boxes' => 31,
            'quantity_items' => 412,
            'contains_restricted' => 1,
            'restriction_details' => 'Restricted fixture detail',
            'accession_number' => 'ACC-FIX-9',
            'location_assigned' => 'Strongroom Fixture B',
            'proposed_date' => '2026-03-01',
            'status' => 'in_transit',
            'created_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('naz_transfer_item')->insert([
            'transfer_id' => $id,
            'series_title' => 'Fixture item series title',
            'date_range' => '1960-1970',
            'quantity' => 3,
            'format' => 'Paper files',
            'created_at' => now(),
        ]);

        return $id;
    }

    private function protectedRecord(string $type, string $reason): void
    {
        DB::table('naz_protected_record')->insert([
            'information_object_id' => 987654321,
            'protection_type' => $type,
            'protection_reason' => $reason,
            'authority_reference' => 'AUTH-'.$type,
            'protection_start' => '2026-02-01',
            'status' => 'active',
            'created_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_protected_records_lists_and_filters_by_type(): void
    {
        $this->protectedRecord('cabinet', 'Cabinet fixture reason');
        $this->protectedRecord('legal', 'Legal fixture reason');

        $this->get(route('ahgnaz.protected-records'))->assertOk()
            ->assertSee('Cabinet fixture reason')->assertSee('Legal fixture reason')
            ->assertSee('AUTH-cabinet')->assertSee('Record #987654321')
            ->assertDontSee('Content for');

        $this->get(route('ahgnaz.protected-records', ['protection_type' => 'legal']))->assertOk()
            ->assertSee('Legal fixture reason')->assertDontSee('Cabinet fixture reason');
    }

    public function test_schedules_list_shows_rows_and_links_to_view(): void
    {
        $id = $this->schedule(['schedule_number' => 'NZT-LIST-1']);

        $this->get(route('ahgnaz.schedules'))->assertOk()
            ->assertSee('NZT-LIST-1')->assertSee('Ministry of Fixture Affairs')
            ->assertSee('7+5')->assertSee(route('ahgnaz.schedule-view', $id))
            ->assertDontSee('Content for');
    }

    public function test_schedule_view_shows_fields_and_transfers(): void
    {
        $id = $this->schedule(['schedule_number' => 'NZT-VIEW-1']);
        $transferId = $this->transfer($id);
        $number = DB::table('naz_transfer')->where('id', $transferId)->value('transfer_number');

        $this->get(route('ahgnaz.schedule-view', $id))->assertOk()
            ->assertSee('NZT-VIEW-1')->assertSee('MFA-77')->assertSee('Fixture correspondence series')
            ->assertSee('Schedule description text')->assertSee('Fixture Act s.4')
            ->assertSee('12 years')->assertSee('Fixture Approver')->assertSee('Schedule note text')
            ->assertSee($number)->assertSee(route('ahgnaz.transfer-view', $transferId))
            ->assertDontSee('Content for');
    }

    public function test_transfer_view_shows_details_items_and_schedule(): void
    {
        $scheduleId = $this->schedule(['schedule_number' => 'NZT-TV-1']);
        $id = $this->transfer($scheduleId);
        $number = DB::table('naz_transfer')->where('id', $id)->value('transfer_number');

        $this->get(route('ahgnaz.transfer-view', $id))->assertOk()
            ->assertSee($number)->assertSee('Fixture Records Office')->assertSee('Fixture Contact Person')
            ->assertSee('fixture@example.test')->assertSee('Transfer description text')
            ->assertSee('12.50')->assertSee('412')->assertSee('Fixture item series title')
            ->assertSee('Paper files')->assertSee('Restricted fixture detail')
            ->assertSee('ACC-FIX-9')->assertSee('Strongroom Fixture B')
            ->assertSee('NZT-TV-1')->assertSee(route('ahgnaz.schedule-view', $scheduleId))
            ->assertDontSee('Content for');
    }

    public function test_reports_summary_and_each_report_type(): void
    {
        $scheduleId = $this->schedule(['schedule_number' => 'NZT-REP-1', 'status' => 'active', 'review_date' => now()->addMonth()->toDateString()]);
        $this->transfer($scheduleId);

        $this->get(route('ahgnaz.reports'))->assertOk()
            ->assertSee('Closure Period Report')->assertSee(route('ahgnaz.reports', ['type' => 'schedules']), false)
            ->assertDontSee('Content for');

        $this->get(route('ahgnaz.reports', ['type' => 'schedules']))->assertOk()
            ->assertSee('Schedules by disposal action')->assertSee('NZT-REP-1');

        $this->get(route('ahgnaz.reports', ['type' => 'transfers']))->assertOk()
            ->assertSee('Transfers by type')->assertSee('Voluntary')->assertSee('In transit');

        foreach (['closures', 'protected', 'permits', 'audit'] as $type) {
            $this->get(route('ahgnaz.reports', ['type' => $type, 'date_from' => '2026-01-01', 'date_to' => '2026-12-31']))
                ->assertOk()->assertDontSee('Content for');
        }
    }
}
