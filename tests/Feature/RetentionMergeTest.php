<?php

/**
 * RetentionMergeTest - one retention and disposal system. The extended-rights
 * retention tables are copied into records management by the merge migration,
 * a rerun copies nothing new, the merged data shows on the pages, and the
 * extended-rights services now write only the rm_* tables.
 *
 * Needs the merge migration applied first (it adds columns, which cannot run
 * inside the test transaction); the test calls its copy step directly.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgExtendedRights\Services\DisposalWorkflowService as ErDisposal;
use AhgExtendedRights\Services\RetentionScheduleService as ErRetention;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RetentionMergeTest extends TestCase
{
    use DatabaseTransactions;

    private const MIGRATION = 'database/migrations/2026_12_05_120000_merge_extended_rights_retention_into_records_management.php';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['retention_schedule', 'retention_assignment', 'disposal_action', 'rm_legacy_link'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("$t not present: run the merge migration first.");
            }
        }
        if (! Schema::hasColumn('rm_disposal_action', 'transfer_manifest_path')) {
            $this->markTestSkipped('Merge migration not applied.');
        }
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([], 200)]);
    }

    private function migration(): object
    {
        return require base_path(self::MIGRATION);
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function io(): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => null, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Merge record '.$id]);

        return $id;
    }

    private function admin(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'rmm-'.$id, 'email' => uniqid('rmm-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    /** One legacy schedule + assignment + disposal action with every field set. */
    private function legacyRows(int $io, int $officer, int $legal, int $exec): array
    {
        $code = 'ZZ-MERGE-'.uniqid();
        $s = (int) DB::table('retention_schedule')->insertGetId([
            'code' => $code, 'title' => 'ZZ Merge schedule', 'description' => 'Merge description',
            'active_period_years' => 4, 'dormant_period_years' => 6, 'trigger_event' => 'file_closure',
            'disposal_action' => 'transfer_narssa', 'legal_basis' => 'Act 43 of 1996 s13',
            'requires_legal_signoff' => 1, 'requires_executive_signoff' => 1, 'is_active' => 0,
            'created_at' => '2026-01-02 03:04:05', 'updated_at' => '2026-02-03 04:05:06',
        ]);
        $a = (int) DB::table('retention_assignment')->insertGetId([
            'information_object_id' => $io, 'retention_schedule_id' => $s, 'trigger_event_date' => '2020-01-31',
            'calculated_disposal_due' => '2030-01-31', 'assigned_by' => $officer, 'notes' => 'Assignment note',
            'created_at' => '2026-01-05 00:00:00', 'updated_at' => '2026-01-06 00:00:00',
        ]);
        $d = (int) DB::table('disposal_action')->insertGetId([
            'information_object_id' => $io, 'retention_assignment_id' => $a, 'action_type' => 'transfer_narssa',
            'status' => 'approved', 'proposed_by' => $officer, 'proposed_at' => '2026-03-01 08:00:00',
            'officer_signed_by' => $officer, 'officer_signed_at' => '2026-03-02 08:00:00',
            'legal_signed_by' => $legal, 'legal_signed_at' => '2026-03-03 08:00:00',
            'executive_signed_by' => $exec, 'executive_signed_at' => '2026-03-04 08:00:00',
            'executed_by' => null, 'executed_at' => null, 'rejected_by' => $legal, 'rejected_at' => '2026-03-05 08:00:00',
            'rejection_reason' => 'Earlier rejection', 'transfer_destination' => 'National Archives',
            'transfer_manifest_path' => '/tmp/pkg.tar.gz', 'notes' => 'Proposal note',
            'created_at' => '2026-03-01 08:00:00', 'updated_at' => '2026-03-06 08:00:00',
        ]);

        return [$code, $s, $a, $d];
    }

    private function rmId(string $legacy, int $id, string $rm): ?int
    {
        $v = DB::table('rm_legacy_link')->where('legacy_table', $legacy)->where('legacy_id', $id)->where('rm_table', $rm)->value('rm_id');

        return $v === null ? null : (int) $v;
    }

    public function test_migration_copies_every_field_and_rerun_copies_nothing(): void
    {
        $io = $this->io();
        [$code, $s, $a, $d] = $this->legacyRows($io, 11, 12, 13);
        $legacyBefore = [DB::table('retention_schedule')->count(), DB::table('retention_assignment')->count(), DB::table('disposal_action')->count()];

        $this->migration()->copy();

        $schedule = DB::table('rm_retention_schedule')->where('id', $this->rmId('retention_schedule', $s, 'rm_retention_schedule'))->first();
        $this->assertSame($code, $schedule->schedule_ref);
        $this->assertSame('ZZ Merge schedule', $schedule->title);
        $this->assertSame('Merge description', $schedule->description);
        $this->assertSame('Act 43 of 1996 s13', $schedule->authority);
        $this->assertSame('withdrawn', $schedule->status);
        $this->assertSame('2026-01-02 03:04:05', (string) $schedule->created_at);

        $class = DB::table('rm_disposal_class')->where('id', $this->rmId('retention_schedule', $s, 'rm_disposal_class'))->first();
        $this->assertSame((int) $schedule->id, (int) $class->retention_schedule_id);
        $this->assertSame($code, $class->class_ref);
        $this->assertSame(10, (int) $class->retention_period_years);
        $this->assertSame(4, (int) $class->active_period_years);
        $this->assertSame(6, (int) $class->dormant_period_years);
        $this->assertSame('closure_date', $class->retention_trigger);
        $this->assertSame('transfer_archives', $class->disposal_action);
        $this->assertSame('Act 43 of 1996 s13', $class->citation);
        $this->assertSame(1, (int) $class->requires_legal_signoff);
        $this->assertSame(1, (int) $class->requires_executive_signoff);
        $this->assertSame(0, (int) $class->is_active);

        $rdc = DB::table('rm_record_disposal_class')->where('id', $this->rmId('retention_assignment', $a, 'rm_record_disposal_class'))->first();
        $this->assertSame($io, (int) $rdc->information_object_id);
        $this->assertSame((int) $class->id, (int) $rdc->disposal_class_id);
        $this->assertSame('2020-01-31', (string) $rdc->retention_start_date);
        $this->assertSame('2030-01-31', (string) $rdc->calculated_disposal_date);
        $this->assertSame(11, (int) $rdc->assigned_by);
        $this->assertSame('Assignment note', $rdc->notes);

        $da = DB::table('rm_disposal_action')->where('id', $this->rmId('disposal_action', $d, 'rm_disposal_action'))->first();
        $this->assertSame($io, (int) $da->information_object_id);
        $this->assertSame((int) $class->id, (int) $da->disposal_class_id);
        $this->assertSame('transfer_archives', $da->action_type);
        $this->assertSame('cleared', $da->status, 'approved + legal signed = legally cleared');
        $this->assertSame('Proposal note', $da->reason);
        $this->assertSame(11, (int) $da->initiated_by);
        $this->assertSame('2026-03-01 08:00:00', (string) $da->initiated_at);
        $this->assertSame([11, '2026-03-02 08:00:00'], [(int) $da->recommended_by, (string) $da->recommended_at]);
        $this->assertSame([1, 12, '2026-03-03 08:00:00'], [(int) $da->legal_cleared, (int) $da->legal_cleared_by, (string) $da->legal_cleared_at]);
        $this->assertSame([13, '2026-03-04 08:00:00'], [(int) $da->approved_by, (string) $da->approved_at]);
        $this->assertSame([12, '2026-03-05 08:00:00'], [(int) $da->rejected_by, (string) $da->rejected_at]);
        $this->assertSame('National Archives', $da->transfer_destination);
        $this->assertSame('/tmp/pkg.tar.gz', $da->transfer_manifest_path);
        $this->assertStringContainsString('Earlier rejection', (string) $da->notes);

        // Old rows untouched.
        $this->assertSame($legacyBefore, [DB::table('retention_schedule')->count(), DB::table('retention_assignment')->count(), DB::table('disposal_action')->count()]);
        $this->assertSame('transfer_narssa', DB::table('disposal_action')->where('id', $d)->value('action_type'));

        // Rerun copies nothing new.
        $counts = fn () => array_map(fn ($t) => DB::table($t)->count(), ['rm_retention_schedule', 'rm_disposal_class', 'rm_record_disposal_class', 'rm_disposal_action', 'rm_legacy_link']);
        $before = $counts();
        $this->migration()->copy();
        $this->assertSame($before, $counts());
    }

    public function test_assignment_is_skipped_when_records_management_already_has_one(): void
    {
        $io = $this->io();
        [, $s, $a] = $this->legacyRows($io, 1, 2, 3);
        $m = $this->migration();
        // Give the record a records-management class first, from another legacy schedule copy.
        $m->copy();
        $io2 = $this->io();
        [, , $a2] = $this->legacyRows($io2, 1, 2, 3);
        $existing = (int) DB::table('rm_record_disposal_class')->insertGetId(['information_object_id' => $io2, 'disposal_class_id' => $this->rmId('retention_schedule', $s, 'rm_disposal_class'), 'assigned_by' => 1]);
        $m->copy();
        $link = DB::table('rm_legacy_link')->where('legacy_table', 'retention_assignment')->where('legacy_id', $a2)->first();
        $this->assertNull($link->rm_id);
        $this->assertStringContainsString((string) $existing, (string) $link->note);
        $this->assertSame(1, DB::table('rm_record_disposal_class')->where('information_object_id', $io2)->count());
    }

    public function test_merged_data_shows_on_the_records_management_and_extended_rights_pages(): void
    {
        $admin = $this->admin();
        $io = $this->io();
        [$code, $s, , $d] = $this->legacyRows($io, (int) $admin->id, 2, 3);
        $this->migration()->copy();
        $scheduleId = $this->rmId('retention_schedule', $s, 'rm_retention_schedule');
        $actionId = $this->rmId('disposal_action', $d, 'rm_disposal_action');

        $this->actingAs($admin)->get(route('records.schedules.index', ['search' => $code]))->assertOk()->assertSee($code);
        $this->actingAs($admin)->get(route('records.schedules.show', $scheduleId))->assertOk()->assertSee($code)->assertSee('ZZ Merge schedule');
        $this->actingAs($admin)->get(route('records.record-class', $io))->assertOk()->assertSee($code);
        $this->actingAs($admin)->get(route('records.disposal.show', $actionId))->assertOk()->assertSee('Merge record '.$io);
        $this->actingAs($admin)->get(route('ext-rights-admin.index'))->assertOk()
            ->assertSee(route('records.schedules.index'), false);

        // The extended-rights services read the merged rows.
        $er = app(ErRetention::class);
        $classId = $this->rmId('retention_schedule', $s, 'rm_disposal_class');
        $row = $er->get($classId);
        $this->assertSame($code, $row->code);
        $this->assertSame(4, (int) $row->active_period_years);
        $this->assertSame(1, (int) $row->requires_legal_signoff);
        $this->assertSame($code, $er->getAssignment($io)->schedule_code);
    }

    public function test_extended_rights_services_write_only_records_management_tables(): void
    {
        $officer = $this->admin();
        $exec = $this->admin();
        $legal = $this->admin();
        $io = $this->io();
        $legacy = fn () => [DB::table('retention_schedule')->count(), DB::table('retention_assignment')->count(), DB::table('disposal_action')->count()];
        $before = $legacy();

        $er = app(ErRetention::class);
        $code = 'ZZ-ER-'.uniqid();
        $classId = $er->create([
            'code' => $code, 'title' => 'ZZ via extended rights', 'active_period_years' => 1, 'dormant_period_years' => 0,
            'trigger_event' => 'fiscal_year_end', 'disposal_action' => 'transfer_other', 'legal_basis' => 'Policy 7',
            'requires_legal_signoff' => 1, 'created_by' => $officer->id,
        ]);
        $class = DB::table('rm_disposal_class')->where('id', $classId)->first();
        $this->assertSame([$code, 'fiscal_year_end', 'transfer_external', 1, 1], [$class->class_ref, $class->retention_trigger, $class->disposal_action, (int) $class->retention_period_years, (int) $class->requires_legal_signoff]);
        $this->assertSame('active', DB::table('rm_retention_schedule')->where('id', $class->retention_schedule_id)->value('status'));
        $this->assertSame($code, $er->getByCode($code)->code);

        $er->assign($io, $classId, '2020-06-30', $officer->id, 'Assigned via extended rights');
        $rdc = DB::table('rm_record_disposal_class')->where('information_object_id', $io)->first();
        $this->assertSame('2021-06-30', (string) $rdc->calculated_disposal_date);
        $this->assertSame('Assigned via extended rights', $rdc->notes);
        $this->assertContains($io, array_column($er->dueRecords(30, 5000), 'information_object_id'));

        $wf = app(ErDisposal::class);
        $id = $wf->propose($io, $officer->id, 'Retention expired');
        $this->assertSame($id, $wf->propose($io, $officer->id), 'an open proposal is reused');
        $wf->officerSign($id, $officer->id);
        $wf->executiveSign($id, $exec->id);
        $wf->legalSign($id, $legal->id);
        $da = DB::table('rm_disposal_action')->where('id', $id)->first();
        $this->assertSame(['transfer_external', 'cleared', (int) $classId], [$da->action_type, $da->status, (int) $da->disposal_class_id]);
        $this->assertNotContains($io, array_column($er->dueRecords(30, 5000), 'information_object_id'), 'an open disposal leaves the due list');

        $this->assertSame($before, $legacy(), 'nothing is written to the retired tables');
    }

    public function test_report_templates_are_repointed_only_where_unchanged(): void
    {
        if (! Schema::hasTable('report_template')) {
            $this->markTestSkipped('report_template not present.');
        }
        $m = $this->migration();
        $old = array_key_first($m->reportSwaps());
        $id = (int) DB::table('report_template')->insertGetId([
            'name' => 'ZZ merge template '.uniqid(), 'category' => 'records_management_compliance', 'scope' => 'system', 'is_active' => 0,
            'structure' => json_encode(['sections' => [
                ['config' => ['query' => $old]],
                ['config' => ['query' => 'SELECT 1 FROM retention_assignment /* edited by an operator */']],
                ['config' => ['dataSource' => 'disposal_action']],
            ]]),
        ]);
        $m->repointReportTemplates();
        $s = json_decode((string) DB::table('report_template')->where('id', $id)->value('structure'), true)['sections'];
        $this->assertStringContainsString('rm_record_disposal_class', $s[0]['config']['query']);
        $this->assertStringContainsString('edited by an operator', $s[1]['config']['query']);
        $this->assertSame('rm_disposal_action', $s[2]['config']['dataSource']);
        foreach ($m->reportSwaps() as $new) {
            DB::select(preg_replace('/^sql:/', '', $new));
        }
    }
}
