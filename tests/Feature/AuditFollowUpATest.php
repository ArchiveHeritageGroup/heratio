<?php

/**
 * AuditFollowUpATest - audit follow-up, batch A.
 *
 *  - Records management disposal classes: the create and edit forms show and
 *    save the active / dormant periods and the legal / executive sign-off
 *    flags carried over from the extended-rights schedules
 *    (migration 2026_12_05_120000).
 *  - AI condition settings: the per-client contribution counts come from the
 *    confirmed assessments, the training-eligibility rules
 *    (ConditionTrainingService) and the dataset packages, not the old stub
 *    table ahg_ai_condition_training.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditFollowUpATest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'audit-a-'.$id, 'email' => uniqid('audit-a-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function schedule(int $userId): int
    {
        return (int) DB::table('rm_retention_schedule')->insertGetId([
            'schedule_ref' => 'AUD-A-'.uniqid(), 'title' => 'Audit A schedule', 'status' => 'draft',
            'version' => 1, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_disposal_class_forms_show_and_save_the_carried_columns(): void
    {
        $admin = $this->admin();
        $sid = $this->schedule($admin->id);

        $this->actingAs($admin)->get(route('records.classes.create', $sid))
            ->assertOk()
            ->assertSee('name="active_period_years"', false)
            ->assertSee('name="dormant_period_years"', false)
            ->assertSee('name="requires_legal_signoff"', false)
            ->assertSee('name="requires_executive_signoff"', false);

        $this->actingAs($admin)->post(route('records.classes.store', $sid), [
            'class_ref' => 'AUD-A-1', 'title' => 'Personnel files', 'retention_trigger' => 'creation_date',
            'disposal_action' => 'destroy', 'retention_period_years' => 7,
            'active_period_years' => 2, 'dormant_period_years' => 5,
            'requires_legal_signoff' => '1',
        ])->assertRedirect(route('records.schedules.show', $sid));

        $class = DB::table('rm_disposal_class')->where('retention_schedule_id', $sid)->where('class_ref', 'AUD-A-1')->first();
        $this->assertNotNull($class);
        $this->assertSame(2, (int) $class->active_period_years);
        $this->assertSame(5, (int) $class->dormant_period_years);
        $this->assertSame(1, (int) $class->requires_legal_signoff);
        $this->assertSame(0, (int) $class->requires_executive_signoff);

        $this->actingAs($admin)->get(route('records.classes.edit', [$sid, $class->id]))
            ->assertOk()
            ->assertSee('id="active_period_years" class="form-control" min="0" max="999" value="2"', false)
            ->assertSee('id="dormant_period_years" class="form-control" min="0" max="999" value="5"', false);

        // Blank period boxes clear the value; ticks flip.
        $this->actingAs($admin)->put(route('records.classes.update', [$sid, $class->id]), [
            'class_ref' => 'AUD-A-1', 'title' => 'Personnel files', 'retention_trigger' => 'creation_date',
            'disposal_action' => 'destroy', 'active_period_years' => '', 'dormant_period_years' => 9,
            'requires_executive_signoff' => '1',
        ])->assertRedirect(route('records.schedules.show', $sid));

        $class = DB::table('rm_disposal_class')->where('id', $class->id)->first();
        $this->assertNull($class->active_period_years);
        $this->assertSame(9, (int) $class->dormant_period_years);
        $this->assertSame(0, (int) $class->requires_legal_signoff);
        $this->assertSame(1, (int) $class->requires_executive_signoff);
    }

    public function test_disposal_class_rejects_negative_periods(): void
    {
        $admin = $this->admin();
        $sid = $this->schedule($admin->id);

        $this->actingAs($admin)->post(route('records.classes.store', $sid), [
            'class_ref' => 'AUD-A-2', 'title' => 'Bad', 'retention_trigger' => 'creation_date',
            'disposal_action' => 'destroy', 'active_period_years' => -1,
        ])->assertSessionHasErrors('active_period_years');
    }

    public function test_ai_condition_contributions_count_confirmed_eligible_and_datasets(): void
    {
        $admin = $this->admin();
        $client = (int) DB::table('ahg_ai_condition_client')->insertGetId([
            'name' => 'Audit A client', 'api_key' => 'ahgaic_test_'.uniqid(), 'is_active' => 1,
            'can_contribute_training' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ahg_ai_condition_training_consent')->insert([
            'client_id' => $client, 'scope' => 'annotations_only', 'agreed_by_name' => 'Jane Curator',
            'agreed_at' => now()->toDateString(), 'approved_at' => now(), 'approved_by' => $admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $assess = fn (array $row) => (int) DB::table('ahg_ai_condition_assessment')->insertGetId($row + [
            'api_client_id' => $client, 'source' => 'api', 'review_status' => 'confirmed', 'created_at' => now(),
        ]);
        // Confirmed, has damage data: eligible.
        $a1 = $assess(['is_confirmed' => 1, 'condition_grade' => 'fair']);
        DB::table('ahg_ai_condition_damage')->insert(['assessment_id' => $a1, 'damage_type' => 'tear', 'severity' => 'minor', 'confidence' => 0.9]);
        // Confirmed but no damage data and no grade: counted, not eligible.
        $assess(['is_confirmed' => 1]);
        // Not confirmed: not counted.
        $assess(['is_confirmed' => 0, 'review_status' => 'pending', 'condition_grade' => 'good']);

        DB::table('ahg_ai_condition_training_dataset')->insert([
            'name' => 'Audit A set', 'client_id' => $client, 'assessment_count' => 1, 'created_by' => $admin->id, 'created_at' => now(),
        ]);

        $html = (string) $this->actingAs($admin)->get(route('settings.ai-condition'))->assertOk()->getContent();

        $this->assertStringContainsString('2 confirmed', $html);
        $this->assertStringContainsString('1 eligible', $html);
        $this->assertStringContainsString('1 datasets', $html);
    }
}
