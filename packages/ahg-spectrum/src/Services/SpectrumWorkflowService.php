<?php

/**
 * SpectrumWorkflowService
 *
 * Core workflow logic for Spectrum 5.1 procedure linking and hand-offs.
 * Migrated from ahgSpectrumWorkflowService (ahgSpectrumPlugin).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 */

namespace AhgSpectrum\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SpectrumWorkflowService
{
    /** Names older links and evidence rows used for a procedure, and its real name. */
    public const ALIASES = [
        'location' => 'location_movement', 'inventory' => 'inventory_control', 'condition' => 'condition_checking',
        'risk' => 'risk_management', 'rights' => 'rights_management', 'loan_in' => 'loans_in', 'loan_out' => 'loans_out',
        'loss' => 'loss_damage', 'documentation' => 'documentation_planning', 'exit' => 'object_exit', 'retrospective' => 'retrospective_documentation',
    ];

    /**
     * Procedure trigger chains - which procedures are auto-started
     * when a given procedure reaches its final state.
     *
     * Source: Spectrum 5.1 procedure relationships + AtoM ahgSpectrumWorkflowService.
     */
    const TRIGGER_MAP = [
        'object_entry'       => ['acquisition', 'location_movement'],
        'acquisition'        => ['cataloguing', 'location_movement', 'valuation'],
        'location_movement'  => ['condition_checking'],
        'condition_checking' => ['conservation'],
        'conservation'       => ['condition_checking'],
        'valuation'          => ['insurance'],
        'loans_in'           => ['location_movement', 'condition_checking'],
        'loans_out'          => ['location_movement', 'condition_checking', 'insurance'],
        'loss_damage'        => ['insurance', 'conservation'],
        'deaccession'        => ['object_exit'],
        'cataloguing'        => ['rights_management'],
    ];

    /**
     * Trigger downstream procedures when a procedure reaches its final state.
     *
     * @return string[] List of procedure types that were triggered
     */
    public static function triggerDownstreamProcedures(int $recordId, string $completedProcedure, int $userId): array
    {
        $triggers = self::TRIGGER_MAP[$completedProcedure] ?? [];
        if (empty($triggers)) {
            return [];
        }

        // #124 spectrum_auto_numbering: when on AND the underlying
        // information_object has no identifier yet, backfill via the
        // sector identifier service before any downstream procedure runs.
        // Idempotent (only fires when identifier is blank), cheap when
        // the setting is off (one DB lookup short-circuit).
        self::backfillIdentifierIfNeeded($recordId);

        // #91: spectrum_auto_create_movement gates the location_movement
        // auto-trigger across every chain that fans out to it (object_entry,
        // acquisition, loans_in, loans_out, loss_damage). When off, the
        // operator must start movements manually from the workflow page;
        // when on (default) the existing behaviour is preserved.
        $autoMovement = (new SpectrumSettings())->autoCreateMovement();
        if (!$autoMovement) {
            $triggers = array_values(array_filter($triggers, fn ($t) => $t !== 'location_movement'));
            if (empty($triggers)) {
                return [];
            }
        }

        $triggered = [];
        $completedLabel = self::getProcedureLabel($completedProcedure);

        foreach ($triggers as $downstreamType) {
            if (!self::canStartProcedure($recordId, $downstreamType)) {
                continue;
            }

            // Get initial state from config
            $config = self::getActiveConfig($downstreamType);
            if (!$config) {
                continue;
            }

            $configData = json_decode($config->config_json, true);
            $initialState = $configData['initial_state'] ?? 'pending';

            // Create or reset the workflow state to initial
            $existing = DB::table('spectrum_workflow_state')
                ->where('record_id', $recordId)
                ->where('procedure_type', $downstreamType)
                ->first();

            if ($existing) {
                DB::table('spectrum_workflow_state')
                    ->where('id', $existing->id)
                    ->update([
                        'current_state' => $initialState,
                        'updated_at'    => now(),
                    ]);
            } else {
                DB::table('spectrum_workflow_state')->insert([
                    'procedure_type' => $downstreamType,
                    'record_id'      => $recordId,
                    'current_state'  => $initialState,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }

            // Log the auto-trigger in history
            DB::table('spectrum_workflow_history')->insert([
                'procedure_type' => $downstreamType,
                'record_id'      => $recordId,
                'from_state'     => 'not_started',
                'to_state'       => $initialState,
                'transition_key' => 'auto_trigger',
                'user_id'        => $userId,
                'note'           => "Automatically triggered by completion of {$completedLabel}",
                'metadata'       => json_encode(['triggered_by' => $completedProcedure]),
                'created_at'     => now(),
            ]);

            $triggered[] = $downstreamType;
        }

        return $triggered;
    }

    /**
     * #124 spectrum_auto_numbering: when on, backfill an empty identifier
     * via SectorIdentifierService at workflow time. The IO sector is
     * derived from information_object.source_standard via the existing
     * resolver. No-op when:
     *   - spectrum_auto_numbering is off
     *   - the IO already has an identifier
     *   - the sector mask isn't enabled (next() returns null)
     *   - the row doesn't exist
     */
    private static function backfillIdentifierIfNeeded(int $recordId): void
    {
        try {
            if (!(new SpectrumSettings())->autoNumbering()) {
                return;
            }
            $row = DB::table('information_object')
                ->select('id', 'identifier', 'source_standard')
                ->where('id', $recordId)
                ->first();
            if (!$row) return;
            if (!empty($row->identifier)) return;

            $sector = \AhgCore\Services\SectorIdentifierService::resolveSector($row->source_standard);
            $next = \AhgCore\Services\SectorIdentifierService::next($sector);
            if ($next === null) return;

            DB::table('information_object')
                ->where('id', $recordId)
                ->update(['identifier' => $next]);

            \AhgCore\Support\AuditLog::captureMutation((int) $recordId, 'information_object', 'auto_identifier_backfill', [
                'data' => [
                    'identifier' => $next,
                    'sector' => $sector,
                    'source' => 'spectrum_auto_numbering',
                ],
            ]);
        } catch (\Throwable $e) {
            // Non-fatal: workflow should run even if backfill fails.
            \Illuminate\Support\Facades\Log::warning('[spectrum] auto-numbering backfill failed for record ' . $recordId . ': ' . $e->getMessage());
        }
    }

    /**
     * Check whether a procedure can be started for a given record.
     *
     * Returns false if:
     *  - No active config exists for the procedure
     *  - The procedure is already in a non-initial, non-final state (prevents circular re-triggering)
     */
    public static function canStartProcedure(int $recordId, string $procedureType): bool
    {
        $config = self::getActiveConfig($procedureType);
        if (!$config) {
            return false;
        }

        $configData   = json_decode($config->config_json, true);
        $initialState = $configData['initial_state'] ?? 'pending';

        // Derive final states
        $finalStates = $configData['final_states'] ?? [];
        if (empty($finalStates)) {
            $finalStates = self::deriveFinalStates($configData);
        }

        // Check current state
        $existing = DB::table('spectrum_workflow_state')
            ->where('record_id', $recordId)
            ->where('procedure_type', $procedureType)
            ->first();

        if (!$existing) {
            return true; // Never started - can start
        }

        $currentState = $existing->current_state;

        // Can start if still in initial state or already completed (allows re-trigger after restart)
        if ($currentState === $initialState || in_array($currentState, $finalStates)) {
            return true;
        }

        // Already in progress - don't re-trigger
        return false;
    }

    /**
     * Get linked procedures (upstream and downstream) for a procedure type.
     *
     * @return array{triggers: string[], triggered_by: string[]}
     */
    public static function getLinkedProcedures(string $procedureType): array
    {
        $triggers = self::TRIGGER_MAP[$procedureType] ?? [];

        // Find which procedures trigger this one
        $triggeredBy = [];
        foreach (self::TRIGGER_MAP as $source => $targets) {
            if (in_array($procedureType, $targets)) {
                $triggeredBy[] = $source;
            }
        }

        return [
            'triggers'     => $triggers,
            'triggered_by' => $triggeredBy,
        ];
    }

    /**
     * Get the current status of downstream procedures for a specific record.
     *
     * @return array[] Each entry: {procedure_type, label, current_state, state_label}
     */
    public static function getDownstreamStatus(int $recordId, string $procedureType): array
    {
        $triggers = self::TRIGGER_MAP[$procedureType] ?? [];
        if (empty($triggers)) {
            return [];
        }

        $result = [];
        foreach ($triggers as $downstreamType) {
            $state = DB::table('spectrum_workflow_state')
                ->where('record_id', $recordId)
                ->where('procedure_type', $downstreamType)
                ->first();

            $result[] = [
                'procedure_type' => $downstreamType,
                'label'          => self::getProcedureLabel($downstreamType),
                'current_state'  => $state->current_state ?? 'not_started',
                'state_label'    => $state ? ucwords(str_replace('_', ' ', $state->current_state)) : 'Not Started',
            ];
        }

        return $result;
    }

    /**
     * Get the current status of upstream procedures for a specific record.
     */
    public static function getUpstreamStatus(int $recordId, string $procedureType): array
    {
        $linked = self::getLinkedProcedures($procedureType);
        $triggeredBy = $linked['triggered_by'];
        if (empty($triggeredBy)) {
            return [];
        }

        $result = [];
        foreach ($triggeredBy as $upstreamType) {
            $state = DB::table('spectrum_workflow_state')
                ->where('record_id', $recordId)
                ->where('procedure_type', $upstreamType)
                ->first();

            $result[] = [
                'procedure_type' => $upstreamType,
                'label'          => self::getProcedureLabel($upstreamType),
                'current_state'  => $state->current_state ?? 'not_started',
                'state_label'    => $state ? ucwords(str_replace('_', ' ', $state->current_state)) : 'Not Started',
            ];
        }

        return $result;
    }

    /**
     * Whether a procedure has no downstream triggers (terminal).
     */
    public static function isTerminalProcedure(string $procedureType): bool
    {
        return empty(self::TRIGGER_MAP[$procedureType] ?? []);
    }

    /**
     * Get a human-readable label for a procedure type.
     */
    public static function getProcedureLabel(string $procedureType): string
    {
        return SpectrumNotificationService::getProcedureLabelStatic($procedureType);
    }

    // ------------------------------------------------------------------
    // Open-task accounting
    // ------------------------------------------------------------------

    /**
     * Final states for every active procedure, keyed by procedure type.
     *
     * Each procedure ends on its OWN differently-named state (disposal ends
     * on 'documented', valuation on 'approved', loans_in on 'returned' ...),
     * so any hardcoded 'completed/resolved/closed' list mis-counts open work.
     * This is the single source of truth for "is this task still open".
     *
     * @return array<string, string[]>  procedure_type => final state names
     */
    public static function finalStatesByProcedure(): array
    {
        if (!Schema::hasTable('spectrum_workflow_config')) {
            return [];
        }

        $byProcedure = [];

        foreach (DB::table('spectrum_workflow_config')->where('is_active', 1)->get() as $config) {
            $configData = json_decode($config->config_json, true) ?: [];
            $finals = !empty($configData['final_states'])
                ? $configData['final_states']
                : self::deriveFinalStates($configData);

            if (!empty($finals)) {
                $byProcedure[$config->procedure_type] = $finals;
            }
        }

        return $byProcedure;
    }

    /**
     * Procedure types with an active workflow config.
     *
     * @return string[]
     */
    public static function activeProcedureTypes(): array
    {
        if (!Schema::hasTable('spectrum_workflow_config')) {
            return [];
        }

        return DB::table('spectrum_workflow_config')
            ->where('is_active', 1)
            ->pluck('procedure_type')
            ->all();
    }

    /**
     * Restrict a spectrum_workflow_state query to tasks that are still open.
     *
     * Excludes each row only when it sits in a final state OF ITS OWN
     * procedure. A flat whereNotIn() over the union of every procedure's
     * final states would wrongly hide live work, because the same state name
     * is final in one procedure and intermediate in another - 'documented'
     * ends disposal but is a mid-point of object_entry.
     *
     * Tasks belonging to a deactivated procedure are dropped too, so a count
     * taken with this filter matches what the My Tasks page actually lists.
     *
     * @param  \Illuminate\Database\Query\Builder $query
     * @param  string $alias  Table or alias holding procedure_type/current_state
     * @return \Illuminate\Database\Query\Builder
     */
    public static function applyOpenTaskFilter($query, string $alias = 'spectrum_workflow_state')
    {
        $activeProcedureTypes = self::activeProcedureTypes();
        if (!empty($activeProcedureTypes)) {
            $query->whereIn("{$alias}.procedure_type", $activeProcedureTypes);
        }

        $finalStatesByProcedure = self::finalStatesByProcedure();

        if (empty($finalStatesByProcedure)) {
            return $query;
        }

        return $query->where(function ($outer) use ($finalStatesByProcedure, $alias) {
            foreach ($finalStatesByProcedure as $procedure => $finals) {
                $outer->where(function ($inner) use ($procedure, $finals, $alias) {
                    $inner->where("{$alias}.procedure_type", '!=', $procedure)
                          ->orWhereNotIn("{$alias}.current_state", $finals);
                });
            }
        });
    }

    /**
     * Count the open tasks assigned to a user.
     *
     * Used by the My Tasks page, the Spectrum dashboard tile and the header
     * user-menu badge so all three report the same number.
     */
    public static function countOpenTasks(?int $userId): int
    {
        if (!$userId || !Schema::hasTable('spectrum_workflow_state')) {
            return 0;
        }

        $query = DB::table('spectrum_workflow_state')->where('assigned_to', $userId);

        return (int) self::applyOpenTaskFilter($query)->count();
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    protected static function getActiveConfig(string $procedureType): ?object
    {
        if (!Schema::hasTable('spectrum_workflow_config')) {
            return null;
        }

        return DB::table('spectrum_workflow_config')
            ->where('procedure_type', $procedureType)
            ->where('is_active', 1)
            ->first();
    }

    protected static function deriveFinalStates(array $configData): array
    {
        $states      = $configData['states'] ?? [];
        $transitions = $configData['transitions'] ?? [];
        $finalStates = [];

        foreach ($states as $state) {
            $hasOutgoing = false;
            foreach ($transitions as $tKey => $tDef) {
                if ($tKey === 'restart') {
                    continue;
                }
                if (isset($tDef['from']) && in_array($state, $tDef['from'])) {
                    $hasOutgoing = true;
                    break;
                }
            }
            if (!$hasOutgoing) {
                $finalStates[] = $state;
            }
        }

        return $finalStates;
    }
}
