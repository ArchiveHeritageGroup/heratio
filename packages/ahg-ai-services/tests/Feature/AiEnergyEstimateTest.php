<?php

/**
 * AiEnergyEstimateTest - the estimated energy per AI call on the AI cost
 * dashboard and the AI usage report (heratio#1804, AI4LAM principle 9).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace Tests\Feature;

use AhgAiServices\Services\CostService;
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiEnergyEstimateTest extends TestCase
{
    use DatabaseTransactions;

    private const TENANT = 987654;

    private function cost(): CostService
    {
        return app(CostService::class);
    }

    private function setWatts(?string $value): void
    {
        DB::table('ahg_settings')->where('setting_key', CostService::ENERGY_WATTS_KEY)->delete();
        if ($value !== null) {
            DB::table('ahg_settings')->insert([
                'setting_key' => CostService::ENERGY_WATTS_KEY, 'setting_value' => $value, 'setting_group' => 'ai_services',
            ]);
        }
    }

    private function logCall(string $service, string $model, ?int $ms): void
    {
        DB::table('ahg_ai_call_cost')->insert([
            'tenant_id' => self::TENANT, 'service' => $service, 'model_id' => $model,
            'tokens_in' => 10, 'tokens_out' => 5, 'cost_usd' => 0.001, 'duration_ms' => $ms,
            'request_id' => null, 'called_at' => now(),
        ]);
    }

    private function makeAdmin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'energy-admin-'.$id, 'email' => uniqid('energy-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_energy_is_time_times_watts(): void
    {
        // One hour at 350 W is 350 Wh; 36 seconds at 100 W is 1 Wh.
        $this->assertSame(350.0, CostService::energyWh(3_600_000, 350.0));
        $this->assertSame(1.0, CostService::energyWh(36_000, 100.0));
        $this->assertSame(0.0, CostService::energyWh(-5, 350.0));
    }

    public function test_the_watts_figure_falls_back_to_the_default_when_unset_or_invalid(): void
    {
        $this->setWatts(null);
        $this->assertSame(CostService::DEFAULT_ENERGY_WATTS, $this->cost()->energyWatts());
        $this->setWatts('abc');
        $this->assertSame(CostService::DEFAULT_ENERGY_WATTS, $this->cost()->energyWatts());
        $this->setWatts('0');
        $this->assertSame(CostService::DEFAULT_ENERGY_WATTS, $this->cost()->energyWatts());
        $this->setWatts('220');
        $this->assertSame(220.0, $this->cost()->energyWatts());
    }

    public function test_totals_and_by_model_carry_the_estimate(): void
    {
        $this->setWatts('100');
        $this->logCall('llm', 'zz-energy-model-a', 36_000);   // 1 Wh
        $this->logCall('llm', 'zz-energy-model-a', 72_000);   // 2 Wh
        $this->logCall('ner', 'zz-energy-model-b', 18_000);   // 0.5 Wh
        $this->logCall('ner', 'zz-energy-model-b', null);     // untimed: counts as a call, adds no energy

        $all = $this->cost()->totals(self::TENANT);
        $this->assertSame(4, $all['calls']);
        $this->assertSame(3, $all['timed_calls']);
        $this->assertSame(3.5, $all['energy_wh']);
        $this->assertSame(3.0, $this->cost()->totals(self::TENANT, 'llm')['energy_wh']);

        $rows = collect($this->cost()->byModel(self::TENANT))->keyBy('model_id');
        $this->assertSame(3.0, $rows['zz-energy-model-a']['energy_wh']);
        $this->assertSame(2, $rows['zz-energy-model-b']['calls']);
        $this->assertSame(0.5, $rows['zz-energy-model-b']['energy_wh']);
    }

    public function test_an_administrator_sets_the_figure_and_the_dashboard_shows_the_estimate(): void
    {
        $this->setWatts(null);
        $this->logCall('llm', 'zz-energy-model-a', 36_000);
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), ['watts' => 0])
            ->assertSessionHasErrors('watts');
        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), ['watts' => 250])
            ->assertRedirect(route('admin.ai-services.cost'));
        $this->assertSame(250.0, $this->cost()->energyWatts());

        $this->actingAs($admin)->get(route('admin.ai-services.cost', ['tenant_id' => self::TENANT]))
            ->assertOk()
            ->assertSee('Energy (estimate)')
            ->assertSee('zz-energy-model-a')
            ->assertSee('It is not measured.');
    }

    public function test_the_ai_usage_report_shows_the_estimate_when_calls_are_logged(): void
    {
        if (! \Illuminate\Support\Facades\Route::has('reports.ai-usage')) {
            $this->markTestSkipped('AI usage report route not registered');
        }
        $this->setWatts('100');
        $this->logCall('llm', 'zz-energy-model-a', 36_000);
        DB::table('ahg_ai_inference')->insert([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'service_name' => 'LLM', 'model_name' => 'zz-energy-model-a',
            'input_hash' => str_repeat('a', 64), 'output_hash' => str_repeat('b', 64),
            'target_entity_type' => 'information_object', 'target_entity_id' => 1, 'target_field' => 'title',
            'created_at' => now(),
        ]);

        $this->actingAs($this->makeAdmin())->get(route('reports.ai-usage'))
            ->assertOk()
            ->assertSee('Estimated energy')
            ->assertSee('not a measurement');
    }
}
