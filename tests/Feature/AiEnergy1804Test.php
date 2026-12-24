<?php

/**
 * heratio#1804 (Heratio 2.0) - energy estimate per AI call: GPU time from the
 * gateway when reported, call duration otherwise; per-model watts figures;
 * no assumed number when none is set.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\CostService;
use AhgAiServices\Services\EnergyEstimateService;
use AhgAiServices\Support\GatewayUsage;
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiEnergy1804Test extends TestCase
{
    use DatabaseTransactions;

    private const TENANT = 918045;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasColumn('ahg_ai_call_cost', 'gpu_ms') || ! Schema::hasTable(EnergyEstimateService::WATTS_TABLE)) {
            $this->markTestSkipped('heratio#1804 migration not run in this database.');
        }
        DB::table('ahg_settings')->where('setting_key', CostService::ENERGY_WATTS_KEY)->delete();
        DB::table(EnergyEstimateService::WATTS_TABLE)->delete();
        GatewayUsage::take();
    }

    private function energy(): EnergyEstimateService
    {
        return app(EnergyEstimateService::class);
    }

    private function logCall(string $service, string $model, ?int $ms, ?int $gpuMs = null): void
    {
        DB::table('ahg_ai_call_cost')->insert([
            'tenant_id' => self::TENANT, 'service' => $service, 'model_id' => $model, 'tokens_in' => 1, 'tokens_out' => 1,
            'cost_usd' => 0.01, 'duration_ms' => $ms, 'gpu_ms' => $gpuMs, 'called_at' => now(),
        ]);
    }

    private function admin(int $group = 100): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'energy1804-'.$id, 'email' => uniqid('e1804-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_gpu_time_is_used_when_known_and_call_duration_otherwise(): void
    {
        DB::table(EnergyEstimateService::WATTS_TABLE)->insert(['model_id' => 'zz-1804-a', 'watts' => 360]);
        $this->logCall('llm', 'zz-1804-a', 60_000, 10_000);  // GPU basis: 10 s x 360 W = 1 Wh
        $this->logCall('llm', 'zz-1804-a', 20_000);          // duration basis: 20 s x 360 W = 2 Wh

        $e = $this->energy()->estimate(self::TENANT);
        $this->assertSame(3.0, $e['total_wh']);
        $this->assertSame(2, $e['estimated_calls']);
        $this->assertSame(1, $e['gpu_basis_calls']);
        $this->assertSame(1, $e['duration_basis_calls']);
        $this->assertSame(0, $e['not_estimated_calls']);
        $this->assertSame(360.0, $e['by_model'][0]['watts']);
        $this->assertSame(10_000, $e['by_model'][0]['gpu_ms']);
        // kWh = W x ms / 3,600,000,000
        $this->assertEqualsWithDelta(0.003, $e['total_wh'] / 1000, 1e-9);
    }

    public function test_calls_are_not_estimated_without_a_watts_figure(): void
    {
        $this->logCall('ner', 'zz-1804-b', 30_000);
        $e = $this->energy()->estimate(self::TENANT);
        $this->assertNull($e['total_wh']);
        $this->assertSame(1, $e['not_estimated_calls']);
        $this->assertNull($e['by_model'][0]['energy_wh']);
        $this->assertNull($e['by_service']['ner']['wh']);
        $this->assertNull(app(CostService::class)->totals(self::TENANT)['energy_wh']);

        // A site-wide figure covers models without their own; a model's own figure wins.
        DB::table('ahg_settings')->insert(['setting_key' => CostService::ENERGY_WATTS_KEY, 'setting_value' => '100', 'setting_group' => 'ai_services']);
        DB::table(EnergyEstimateService::WATTS_TABLE)->insert(['model_id' => 'zz-1804-c', 'watts' => 200]);
        $this->logCall('ner', 'zz-1804-c', 36_000);
        $by = collect($this->energy()->estimate(self::TENANT)['by_model'])->keyBy('model_id');
        $this->assertSame(round(30_000 / 3_600_000 * 100, 4), $by['zz-1804-b']['energy_wh']);
        $this->assertSame(2.0, $by['zz-1804-c']['energy_wh']);
    }

    public function test_gpu_node_and_time_are_stored_from_gateway_headers(): void
    {
        config(['heratio.ai_gateway_url' => 'https://gateway.example.test/ai/v1']);
        Http::fake([
            'gateway.example.test/ai/v1/plain' => Http::response(['ok' => true], 200),
            'gateway.example.test/*' => Http::response(['ok' => true], 200, [GatewayUsage::NODE_HEADER => 'node-76', GatewayUsage::MS_HEADER => '1234']),
            'other.example.test/*' => Http::response(['ok' => true], 200, [GatewayUsage::NODE_HEADER => 'spoofed', GatewayUsage::MS_HEADER => '9']),
        ]);

        Http::post('https://gateway.example.test/ai/v1/ner', ['text' => 'x']);
        app(CostService::class)->record('ner', 'zz-1804-gw', ['duration_ms' => 2000, 'tenant_id' => self::TENANT]);
        $row = DB::table('ahg_ai_call_cost')->where('model_id', 'zz-1804-gw')->first();
        $this->assertSame('node-76', $row->gpu_node);
        $this->assertSame(1234, (int) $row->gpu_ms);

        // Values are used once; another host's headers are ignored.
        Http::post('https://other.example.test/x');
        app(CostService::class)->record('ner', 'zz-1804-gw2', ['duration_ms' => 2000, 'tenant_id' => self::TENANT]);
        $row2 = DB::table('ahg_ai_call_cost')->where('model_id', 'zz-1804-gw2')->first();
        $this->assertNull($row2->gpu_node);
        $this->assertNull($row2->gpu_ms);

        // A gateway answer without the headers clears earlier values.
        Http::post('https://gateway.example.test/ai/v1/ner');
        Http::post('https://gateway.example.test/ai/v1/plain');
        $this->assertSame(['gpu_node' => null, 'gpu_ms' => null], GatewayUsage::take());
    }

    public function test_dashboard_and_report_show_totals_and_the_basis(): void
    {
        DB::table(EnergyEstimateService::WATTS_TABLE)->insert(['model_id' => 'zz-1804-a', 'watts' => 360]);
        $this->logCall('llm', 'zz-1804-a', 60_000, 10_000);
        $this->logCall('llm', 'zz-1804-a', 20_000);
        $this->logCall('ner', 'zz-1804-none', 5_000);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.ai-services.cost', ['tenant_id' => self::TENANT]))
            ->assertOk()
            ->assertSee('0.003 kWh')
            ->assertSee('Not estimated')
            ->assertSee('1 of 2 estimated calls in this window used the call duration', false)
            ->assertSee('zz-1804-none');

        if (\Illuminate\Support\Facades\Route::has('reports.ai-usage')) {
            $this->actingAs($admin)->get(route('reports.ai-usage'))
                ->assertOk()
                ->assertSee('Estimated energy')
                ->assertSee('overstates GPU time');
        }
    }

    public function test_only_administrators_set_the_figures_and_values_are_validated(): void
    {
        $this->post(route('admin.ai-services.cost.energy'), ['watts' => 100])->assertRedirect();
        $this->assertNull(app(CostService::class)->energyWatts());

        // The admin screens admit administrators and editors (AclService::canAdmin); others are refused.
        $contributor = $this->admin(102);
        $this->actingAs($contributor)->post(route('admin.ai-services.cost.energy'), ['watts' => 100])->assertForbidden();
        $this->assertNull(app(CostService::class)->energyWatts());

        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), ['watts' => 6000])->assertSessionHasErrors('watts');
        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), ['models' => [['model' => str_repeat('m', 129), 'watts' => 10]]])
            ->assertSessionHasErrors('models.0.model');
        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), [
            'watts' => 150,
            'models' => [['model' => 'zz-1804-a', 'watts' => 300], ['model' => 'zz-1804-b', 'watts' => '']],
        ])->assertRedirect(route('admin.ai-services.cost'));
        $this->assertSame(150.0, app(CostService::class)->energyWatts());
        $this->assertSame(['zz-1804-a' => 300.0], $this->energy()->modelWatts());

        // Empty clears both.
        $this->actingAs($admin)->post(route('admin.ai-services.cost.energy'), ['watts' => '', 'models' => [['model' => 'zz-1804-a', 'watts' => '0']]]);
        $this->assertNull(app(CostService::class)->energyWatts());
        $this->assertSame([], $this->energy()->modelWatts());
    }
}
