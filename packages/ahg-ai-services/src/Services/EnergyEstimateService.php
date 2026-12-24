<?php

/**
 * EnergyEstimateService - estimated energy of AI calls (heratio#1804,
 * AI4LAM principle 9).
 *
 * An ESTIMATE, never a measurement: watts x time. The time is the GPU time
 * the gateway reported for the call when it did (ahg_ai_call_cost.gpu_ms),
 * otherwise the logged duration of the call, which includes queueing and
 * network time and so overstates GPU time. Every figure says which basis it
 * used.
 *
 * The watts figure is set by an operator: per model (ahg_ai_energy_watts),
 * falling back to a site-wide figure (ahg_settings.ai_energy_watts). With
 * neither, a model's calls are "not estimated" - no assumed number is used.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiServices\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class EnergyEstimateService
{
    public const WATTS_TABLE = 'ahg_ai_energy_watts';

    public const MAX_WATTS = 5000.0;

    /** Watt-hours for a time at a power draw: ms / 3,600,000 x W. */
    public static function wh(int $ms, float $watts): float
    {
        return round(max(0, $ms) / 3_600_000 * max(0.0, $watts), 4);
    }

    /** The site-wide watts figure, or null when no operator has set one. */
    public function defaultWatts(): ?float
    {
        try {
            $v = DB::table('ahg_settings')->where('setting_key', CostService::ENERGY_WATTS_KEY)->value('setting_value');
        } catch (Throwable) {
            return null;
        }

        return is_numeric($v) && (float) $v > 0 && (float) $v <= self::MAX_WATTS ? (float) $v : null;
    }

    /** @return array<string,float> model id => watts, for models with their own figure */
    public function modelWatts(): array
    {
        try {
            if (! Schema::hasTable(self::WATTS_TABLE)) {
                return [];
            }

            return DB::table(self::WATTS_TABLE)->where('watts', '>', 0)->pluck('watts', 'model_id')
                ->map(fn ($w) => (float) $w)->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** The figure used for a model: its own, else the site-wide one, else null. */
    public function wattsFor(string $modelId, ?array $modelWatts = null, ?float $default = null): ?float
    {
        $modelWatts ??= $this->modelWatts();

        return $modelWatts[$modelId] ?? $default ?? $this->defaultWatts();
    }

    /**
     * Estimate over a window, optionally for one tenant and one service.
     *
     * total_wh is null when no call in the window could be estimated.
     *
     * @return array{total_wh:?float,calls:int,estimated_calls:int,not_estimated_calls:int,gpu_basis_calls:int,duration_basis_calls:int,by_service:array<string,array{wh:?float,calls:int}>,by_model:list<array<string,mixed>>}
     */
    public function estimate(?int $tenantId = null, ?string $since = null, ?string $service = null): array
    {
        $out = ['total_wh' => null, 'calls' => 0, 'estimated_calls' => 0, 'not_estimated_calls' => 0,
            'gpu_basis_calls' => 0, 'duration_basis_calls' => 0, 'by_service' => [], 'by_model' => []];
        $rows = $this->groups($tenantId, $since, $service);
        if ($rows === []) {
            return $out;
        }
        $modelWatts = $this->modelWatts();
        $default = $this->defaultWatts();
        $models = [];
        foreach ($rows as $r) {
            $watts = $modelWatts[$r->model_id] ?? $default;
            $wh = $watts !== null && (int) $r->timed > 0 ? self::wh((int) $r->ms, $watts) : null;
            $out['calls'] += (int) $r->calls;
            if ($wh === null) {
                $out['not_estimated_calls'] += (int) $r->calls;
            } else {
                $out['estimated_calls'] += (int) $r->timed;
                $out['not_estimated_calls'] += (int) $r->calls - (int) $r->timed;
                $out['gpu_basis_calls'] += (int) $r->gpu_calls;
                $out['duration_basis_calls'] += (int) $r->timed - (int) $r->gpu_calls;
                $out['total_wh'] = ($out['total_wh'] ?? 0.0) + $wh;
            }
            $s = &$out['by_service'][$r->service];
            $s ??= ['wh' => null, 'calls' => 0];
            $s['calls'] += (int) $r->calls;
            if ($wh !== null) {
                $s['wh'] = ($s['wh'] ?? 0.0) + $wh;
            }
            unset($s);
            $m = &$models[$r->model_id];
            $m ??= ['model_id' => (string) $r->model_id, 'calls' => 0, 'duration_ms' => 0, 'gpu_ms' => 0,
                'gpu_calls' => 0, 'total_usd' => 0.0, 'watts' => $watts, 'energy_wh' => null];
            $m['calls'] += (int) $r->calls;
            $m['duration_ms'] += (int) $r->duration_ms;
            $m['gpu_ms'] += (int) $r->gpu_ms;
            $m['gpu_calls'] += (int) $r->gpu_calls;
            $m['total_usd'] += (float) $r->total_usd;
            if ($wh !== null) {
                $m['energy_wh'] = ($m['energy_wh'] ?? 0.0) + $wh;
            }
            unset($m);
        }
        uasort($out['by_service'], fn ($a, $b) => ($b['wh'] ?? -1) <=> ($a['wh'] ?? -1));
        $out['by_model'] = array_values($models);
        usort($out['by_model'], fn ($a, $b) => [$b['energy_wh'] ?? -1, $b['duration_ms']] <=> [$a['energy_wh'] ?? -1, $a['duration_ms']]);

        return $out;
    }

    /** One row per service and model with the sums the estimate needs. */
    private function groups(?int $tenantId, ?string $since, ?string $service): array
    {
        try {
            if (! Schema::hasTable('ahg_ai_call_cost')) {
                return [];
            }
            $gpu = Schema::hasColumn('ahg_ai_call_cost', 'gpu_ms');
            $time = $gpu ? 'COALESCE(gpu_ms, duration_ms)' : 'duration_ms';

            return DB::table('ahg_ai_call_cost')
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->when($since !== null, fn ($q) => $q->where('called_at', '>=', $since))
                ->when($service !== null, fn ($q) => $q->where('service', $service))
                ->selectRaw("service, model_id, COUNT(*) AS calls, COUNT($time) AS timed,
                    COALESCE(SUM($time),0) AS ms, COALESCE(SUM(duration_ms),0) AS duration_ms, "
                    .($gpu ? 'COUNT(gpu_ms) AS gpu_calls, COALESCE(SUM(gpu_ms),0) AS gpu_ms' : '0 AS gpu_calls, 0 AS gpu_ms')
                    .', COALESCE(SUM(cost_usd),0) AS total_usd')
                ->groupBy('service', 'model_id')
                ->get()->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Save the site-wide figure and the per-model figures. Empty or 0 clears.
     *
     * @param  array<int,array{model:string,watts:mixed}>  $models
     */
    public function save(?float $default, array $models, ?int $userId): void
    {
        DB::table('ahg_settings')->updateOrInsert(
            ['setting_key' => CostService::ENERGY_WATTS_KEY],
            [
                'setting_value' => $default !== null && $default > 0 ? (string) $default : '',
                'setting_type' => 'float',
                'setting_group' => 'ai_services',
                'description' => 'Site-wide watts figure for the AI energy estimate (heratio#1804); empty = not estimated unless a model has its own figure',
                'updated_by' => $userId,
                'updated_at' => now(),
            ],
        );
        if (! Schema::hasTable(self::WATTS_TABLE)) {
            return;
        }
        foreach ($models as $m) {
            $w = is_numeric($m['watts'] ?? null) ? (float) $m['watts'] : 0.0;
            if ($w <= 0) {
                DB::table(self::WATTS_TABLE)->where('model_id', $m['model'])->delete();

                continue;
            }
            DB::table(self::WATTS_TABLE)->updateOrInsert(['model_id' => $m['model']], ['watts' => $w, 'updated_by' => $userId, 'updated_at' => now()]);
        }
    }
}
