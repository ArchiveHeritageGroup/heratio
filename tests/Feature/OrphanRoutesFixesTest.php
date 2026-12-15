<?php

/**
 * OrphanRoutesFixesTest - pages that the v1.172.30 orphaned-routes audit made
 * reachable must also work when used:
 *  - integrity schedule edit saved to a column that does not exist;
 *  - integrity run detail asked integrity_dead_letter for a run_id it lacks;
 *  - the custom fields CSV import had no form and no skipped count;
 *  - an interlibrary loan request read user->patron_id (no such column), so
 *    every request was refused.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

class OrphanRoutesFixesTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private function admin(): \AhgCore\Models\User
    {
        return \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);
    }

    public function test_integrity_schedule_edit_saves_name_and_enabled(): void
    {
        if (! Schema::hasTable('integrity_schedule')) {
            $this->markTestSkipped('integrity package not installed');
        }
        $id = DB::table('integrity_schedule')->insertGetId(['name' => 'zz schedule', 'is_enabled' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin())->get(route('integrity.schedules'))
            ->assertOk()->assertSee(route('integrity.schedules.edit', $id), false);

        $this->actingAs($this->admin())->put(route('integrity.schedules.update', $id), ['name' => 'zz renamed', 'cron_expression' => '0 2 * * *'])
            ->assertRedirect(route('integrity.schedules'));

        $row = DB::table('integrity_schedule')->find($id);
        $this->assertSame('zz renamed', $row->name);
        $this->assertSame('0 2 * * *', $row->cron_expression);
        $this->assertSame(0, (int) $row->is_enabled, 'unticked "active" disables the schedule');
    }

    public function test_integrity_run_detail_lists_the_runs_failed_checks(): void
    {
        if (! Schema::hasTable('integrity_run') || ! Schema::hasTable('integrity_ledger')) {
            $this->markTestSkipped('integrity package not installed');
        }
        $run = DB::table('integrity_run')->insertGetId(['status' => 'completed', 'algorithm' => 'sha256', 'started_at' => now(), 'created_at' => now()]);
        $base = ['run_id' => $run, 'algorithm' => 'sha256', 'verified_at' => now()];
        DB::table('integrity_ledger')->insert($base + ['digital_object_id' => 777001, 'outcome' => 'mismatch', 'error_detail' => 'zz checksum differs']);
        DB::table('integrity_ledger')->insert($base + ['digital_object_id' => 777002, 'outcome' => 'pass']);

        $this->actingAs($this->admin())->get(route('integrity.runs'))
            ->assertOk()->assertSee(route('integrity.run-detail', $run), false);

        $this->actingAs($this->admin())->get(route('integrity.run-detail', $run))
            ->assertOk()->assertSee('zz checksum differs')->assertSee('777001')->assertDontSee('777002');
    }

    public function test_custom_fields_csv_import_from_the_list_page(): void
    {
        $this->actingAs($this->admin())->get(route('customFields.index'))
            ->assertOk()->assertSee(route('customFields.import'), false);

        $csv = "field_label,field_type,entity_type\nzz Imported field,text,informationobject\nzz Bad field,nosuchtype,informationobject\n";
        $file = UploadedFile::fake()->createWithContent('fields.csv', $csv);

        $this->actingAs($this->admin())->post(route('customFields.import'), ['file' => $file])
            ->assertRedirect(route('customFields.index'))
            ->assertSessionHas('notice', fn ($m) => str_contains($m, '1 custom field(s) imported, 1 skipped'));

        $this->assertTrue(DB::table('custom_field_definition')->where('field_label', 'zz Imported field')->exists());
    }

    public function test_interlibrary_loan_request_finds_the_patron_by_email(): void
    {
        if (! Schema::hasTable('library_patron')) {
            $this->markTestSkipped('library package not installed');
        }
        $admin = $this->admin();
        DB::table('library_patron')->insert(['card_number' => 'ZZ-ILL-'.uniqid(), 'first_name' => 'Zz', 'last_name' => 'Patron',
            'email' => $admin->email, 'membership_start' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin)->post(route('library.opac-ill-store'), ['title' => 'zz Interlibrary title'])
            ->assertRedirect(route('library.opac-account'))
            ->assertSessionHas('ill_success');
    }
}
