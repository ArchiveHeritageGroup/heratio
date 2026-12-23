<?php

/**
 * ProcedureActionService - Service for Heratio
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
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgSpectrum\Services;

use AhgCore\Support\DropdownOptions;
use AhgCore\Support\I18nFallback;
use AhgStorageManage\Services\StorageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Carries out a collections procedure from its workflow page (heratio#1817):
 * location and movement, object entry, object exit and inventory control.
 * The steps used to open the record edit form, which changed nothing about
 * the object's location or its entry, exit and inventory records.
 *
 * Where an object is kept is the record-to-container link that the storage
 * screens use (StorageService). spectrum_location keeps a named snapshot of
 * each place, so the history still reads after a container is renamed or
 * deleted, and spectrum_movement joins two snapshots.
 */
class ProcedureActionService
{
    /**
     * Workflow states each action carries out, for the shipped step lists and
     * the older ones. Approvals, condition checks and the last step are never
     * listed: a person has to do those.
     */
    private const COVERS = [
        'location_movement' => ['move' => ['record_current_location', 'record_move_details_and_responsible_person', 'update_destination_location', 'keep_movement_history', 'in_transit', 'arrived']],
        'object_entry' => ['entry' => ['receive_object', 'capture_depositor_source_details', 'record_reason_for_entry', 'assign_temporary_entry_number', 'issue_receipt_and_terms', 'received', 'documented']],
        'object_exit' => [
            'exit' => ['record_reason_and_destination'],
            'dispatch' => ['document_dispatch_transfer', 'update_location_status', 'dispatched'],
        ],
        'inventory_control' => ['check' => ['identify_location_or_collection_to_inventory', 'check_objects_physically_present', 'in_progress', 'counted']],
        'insurance' => ['insurance' => ['gather_valuation_and_object_details', 'arrange_cover', 'record_cover_terms_and_evidence']],
        'conservation' => [
            'propose' => ['identify_conservation_need', 'assess_treatment_options'],
            'treat' => ['carry_out_care_conservation_action', 'record_methods_and_materials_used'],
        ],
        'emergency_planning' => [
            'salvage' => ['identify_risks', 'assess_impact_and_priorities', 'create_emergency_plan_and_salvage_priorities'],
            'contacts' => ['assign_roles_and_contacts'],
        ],
        'loss_damage' => [
            'report' => ['detect_incident', 'secure_area_object', 'record_damage_loss_details'],
            'close' => ['investigate_and_notify_relevant_parties', 'recover_stabilise_or_conserve', 'update_records_claims_and_follow_up_actions'],
        ],
        'documentation_planning' => ['backlog' => ['assess_documentation_strengths_and_gaps', 'set_priorities', 'define_projects_actions', 'allocate_resources_and_timescales']],
        'collections_review' => ['review' => ['define_review_scope_and_methodology', 'assess_collection_group', 'record_findings', 'identify_actions_or_recommendations']],
    ];

    /** Two saves taking the next number can deadlock; the loser simply runs again. */
    private const ATTEMPTS = 3;

    public const FOUND = 'found';

    public const FOUND_ELSEWHERE = 'found_elsewhere';

    public const NOT_FOUND = 'not_found';

    /** Has this procedure an action of its own on the workflow page? */
    public static function handles(string $procedureType): bool
    {
        return isset(self::COVERS[$procedureType]);
    }

    /** Is this step carried out by one of the page's own forms? */
    public static function coversStep(string $procedureType, string $state): bool
    {
        return in_array($state, array_merge(...array_values(self::COVERS[$procedureType] ?? [[]])), true);
    }

    // ---------- Vocabularies (Dropdown Manager) -----------------------

    public static function movementReasons(): array
    {
        return DropdownOptions::resolve('movement_type', ['storage_change' => 'Storage Change', 'exhibition' => 'Exhibition', 'conservation' => 'Conservation', 'other' => 'Other']);
    }

    public static function entryMethods(): array
    {
        return DropdownOptions::resolve('object_entry_method', ['in_person' => 'Brought in person', 'courier' => 'Courier or post', 'collected' => 'Collected by staff', 'found_in_collection' => 'Found in the collection', 'other' => 'Other']);
    }

    public static function exitReasons(): array
    {
        return DropdownOptions::resolve('object_exit_reason', ['loan' => 'Loan', 'return_to_owner' => 'Return to owner', 'conservation' => 'Conservation', 'transfer' => 'Transfer', 'disposal' => 'Disposal', 'other' => 'Other']);
    }

    /** The three results drive what the page does next, so only their labels are editable. */
    public static function inventoryResults(): array
    {
        return DropdownOptions::known('inventory_check_result', [self::FOUND => 'Found where expected', self::FOUND_ELSEWHERE => 'Found somewhere else', self::NOT_FOUND => 'Not found']);
    }

    // ---------- Read --------------------------------------------------

    /** Containers the object is linked to now: id, name, location, slug. */
    public function containers(int $objectId): array
    {
        return DB::table('relation')
            ->join('physical_object', 'physical_object.id', '=', DB::raw(StorageService::BOX_END))
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', app()->getLocale()))
            ->leftJoin('slug', 'slug.object_id', '=', 'physical_object.id')
            ->tap(fn ($q) => StorageService::whereRecord($q, $objectId))
            ->select('physical_object.id', 'slug.slug', I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('physical_object_i18n', 'location', 'location'))
            ->orderBy('physical_object.id')
            ->get()->unique('id')->values()->all();
    }

    /** id => "Name (location)" for the destination list. ponytail: every container, as the museum edit form does; use physicalobject.autocomplete if a site has thousands. */
    public function containerChoices(): array
    {
        return DB::table('physical_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', app()->getLocale()))
            ->select('physical_object.id', I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('physical_object_i18n', 'location', 'location'))
            ->orderBy('name')->get()
            ->mapWithKeys(fn ($p) => [(int) $p->id => self::label($p)])->all();
    }

    /** Where the object is now, in words; null when nothing is recorded. */
    public function whereabouts(int $objectId): ?string
    {
        $names = array_map(fn ($c) => self::label($c), $this->containers($objectId));
        $place = DB::table('information_object_physical_location')->where('information_object_id', $objectId)->first();
        if ($names) {
            $inside = $place ? array_filter([$place->shelf, $place->row, $place->position], fn ($v) => (string) $v !== '') : [];

            return implode('; ', $names).($inside ? ' - '.implode(', ', $inside) : '');
        }

        return DB::table('spectrum_location')->where('object_id', $objectId)->where('is_current', 1)->orderByDesc('id')->value('location_name');
    }

    public function movements(int $objectId, int $limit = 10): array
    {
        return DB::table('spectrum_movement as m')
            ->leftJoin('spectrum_location as f', 'f.id', '=', 'm.location_from')
            ->leftJoin('spectrum_location as t', 't.id', '=', 'm.location_to')
            ->where('m.object_id', $objectId)
            ->orderByDesc('m.movement_date')->orderByDesc('m.id')->limit($limit)
            ->get(['m.*', 'f.location_name as from_name', 't.location_name as to_name'])->all();
    }

    public function entries(int $objectId): array
    {
        return DB::table('spectrum_object_entry')->where('object_id', $objectId)->orderByDesc('id')->get()->all();
    }

    public function exits(int $objectId): array
    {
        return DB::table('spectrum_object_exit')->where('object_id', $objectId)->orderByDesc('id')->get()->all();
    }

    /** The exit that is recorded but has not left the building yet. */
    public function openExit(int $objectId): ?object
    {
        return DB::table('spectrum_object_exit')->where('object_id', $objectId)->where('workflow_state', 'recorded')->orderByDesc('id')->first();
    }

    /** Inventory checks, newest first: status_to is the result, metadata the expected place. */
    public function inventoryChecks(int $objectId, int $limit = 10): array
    {
        return self::decode(DB::table('spectrum_event as e')->leftJoin('user as u', 'u.id', '=', 'e.user_id')
            ->where('e.object_id', $objectId)->where('e.procedure_id', 'inventory_control')->where('e.event_type', 'inventory_check')
            ->orderByDesc('e.completed_date')->orderByDesc('e.id')->limit($limit)->get(['e.*', 'u.username']));
    }

    /** The latest check of every object, for the inventory report; objects not found come first. */
    public function latestChecks(int $limit = 500): array
    {
        $rank = DB::table('spectrum_event')->where('procedure_id', 'inventory_control')->where('event_type', 'inventory_check')
            ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY object_id ORDER BY completed_date DESC, id DESC) AS rn');

        return self::decode(DB::table('spectrum_event as e')->joinSub($rank, 'r', fn ($j) => $j->on('r.id', '=', 'e.id')->where('r.rn', 1))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'e.object_id', app()->getLocale()))
            ->leftJoin('slug', 'slug.object_id', '=', 'e.object_id')
            ->leftJoin('user as u', 'u.id', '=', 'e.user_id')
            ->orderByRaw('FIELD(e.status_to, ?, ?) DESC', [self::FOUND_ELSEWHERE, self::NOT_FOUND])
            ->orderByDesc('e.completed_date')->limit($limit)
            ->get(['e.*', 'u.username', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'object_title')]));
    }

    // ---------- Write -------------------------------------------------

    /**
     * Move the object from one container to another: the storage link, the
     * place inside the container and the movement history change together.
     */
    public function move(int $objectId, array $in, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $in, $userId) {
            $this->lock($objectId);
            $held = collect($this->containers($objectId))->keyBy('id');
            $to = (int) $in['to_container_id'];
            // With one container there is no question which one it leaves.
            $from = $held->count() === 1 ? (int) $held->keys()->first() : (int) ($in['from_container_id'] ?? 0);
            if ($held->count() > 1 && ! $held->has($from)) {
                throw ValidationException::withMessages(['from_container_id' => __('This object is linked to more than one container. Choose the one it is leaving.')]);
            }

            $place = array_map(fn ($k) => trim((string) ($in[$k] ?? '')) ?: null, ['shelf' => 'shelf', 'row' => 'row', 'position' => 'position']);
            // One stored place per object: with several containers it belongs to one
            // of them, and moving another must not overwrite it.
            $placedIn = (int) DB::table('information_object_physical_location')->where('information_object_id', $objectId)->value('physical_object_id');
            $ownsPlace = $held->count() < 2 || $placedIn === 0 || $placedIn === $from;
            $old = $ownsPlace ? $this->place($objectId) : ['shelf' => null, 'row' => null, 'position' => null];
            if ($from === $to && $place === $old) {
                throw ValidationException::withMessages(['to_container_id' => __('The object is already in that location.')]);
            }

            $fromLocation = $this->leave($objectId, $from ? $held[$from] : null, $old);
            $target = DB::table('physical_object')
                ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', app()->getLocale()))
                ->where('physical_object.id', $to)
                ->select('physical_object.id', I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('physical_object_i18n', 'location', 'location'))->first();
            $toLocation = $this->snapshot($objectId, $target, $place, true, $userId);

            if ($from !== $to) {
                if ($from) {
                    $this->unlink($objectId, $from);
                }
                StorageService::linkRecordToBox($objectId, $to, app()->getLocale());
            }
            if ($ownsPlace) {
                $this->savePlace($objectId, $to, $place);
            }

            return $this->recordMovement($objectId, $fromLocation, $toLocation, $in, $userId);
        }, self::ATTEMPTS);
    }

    /** @return int the entry record's id */
    public function recordEntry(int $objectId, array $in, int $userId): int
    {
        return DB::transaction(function () use ($objectId, $in, $userId) {
            $number = $this->nextNumber('spectrum_object_entry', 'entry_number', 'OE');
            $id = (int) DB::table('spectrum_object_entry')->insertGetId($in + [
                'object_id' => $objectId, 'entry_number' => $number, 'workflow_state' => 'recorded',
                'created_by' => $userId, 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->history($objectId, 'object_entry', $id, 'entry_recorded', $number, $userId);

            return $id;
        }, self::ATTEMPTS);
    }

    public function recordExit(int $objectId, array $in, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $in, $userId) {
            $this->lock($objectId);
            if ($open = $this->openExit($objectId)) {
                throw ValidationException::withMessages(['exit_reason' => __('Exit :number is recorded and not dispatched yet.', ['number' => $open->exit_number])]);
            }
            $number = $this->nextNumber('spectrum_object_exit', 'exit_number', 'OX');
            $id = (int) DB::table('spectrum_object_exit')->insertGetId($in + [
                'object_id' => $objectId, 'exit_number' => $number, 'workflow_state' => 'recorded',
                'created_by' => $userId, 'created_at' => now(),
            ]);
            $this->history($objectId, 'object_exit', $id, 'exit_recorded', $number, $userId);

            return $number;
        }, self::ATTEMPTS);
    }

    /** The object leaves: its storage links end and its location becomes the destination. */
    public function dispatchExit(int $objectId, array $in, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $in, $userId) {
            $this->lock($objectId);
            $exit = $this->openExit($objectId);
            if (! $exit) {
                throw ValidationException::withMessages(['exit_date' => __('Record the exit first.')]);
            }
            DB::table('spectrum_object_exit')->where('id', $exit->id)->update($in + ['workflow_state' => 'dispatched']);

            $old = $this->place($objectId);
            $held = $this->containers($objectId);
            $froms = array_map(fn ($c) => $this->leave($objectId, $c, $old), $held) ?: [$this->leave($objectId, null, $old)];
            $out = (int) DB::table('spectrum_location')->insertGetId([
                'object_id' => $objectId, 'location_type' => 'external', 'is_current' => 1,
                'location_name' => mb_substr(__('Out: :destination', ['destination' => $exit->exit_destination]), 0, 255),
                'location_note' => $exit->exit_number, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($held as $c) {
                $this->unlink($objectId, (int) $c->id);
            }
            $this->savePlace($objectId, null, ['shelf' => null, 'row' => null, 'position' => null]);
            foreach ($froms as $from) {
                $this->recordMovement($objectId, $from, $out, [
                    'movement_date' => $in['exit_date'], 'movement_reason' => $exit->exit_reason, 'handler_name' => $in['courier_name'] ?? null,
                    'removal_authorization' => $exit->authorization_name, 'planned_return_date' => $exit->expected_return_date,
                    'movement_note' => __('Object exit :number', ['number' => $exit->exit_number]),
                ], $userId);
            }
            $this->history($objectId, 'object_exit', (int) $exit->id, 'exit_dispatched', $exit->exit_number, $userId);

            return $exit->exit_number;
        }, self::ATTEMPTS);
    }

    public function recordInventoryCheck(int $objectId, array $in, int $userId): void
    {
        $expected = $this->whereabouts($objectId);
        $id = (int) DB::table('spectrum_event')->insertGetId([
            'object_id' => $objectId, 'procedure_id' => 'inventory_control', 'event_type' => 'inventory_check',
            'status_to' => $in['result'], 'user_id' => $userId, 'completed_date' => $in['check_date'],
            'location' => $in['result'] === self::FOUND ? ($expected === null ? null : mb_substr($expected, 0, 255)) : ($in['found_location'] ?? null),
            'notes' => $in['note'] ?? null, 'metadata' => json_encode(['expected_location' => $expected]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->history($objectId, 'inventory_control', $id, 'inventory_check', $in['result'], $userId);
    }

    /**
     * Move the workflow on through the steps this action has just carried out.
     * It stops at the first step it does not cover, and before the steps the
     * originator signs off. The task stays with whoever it is assigned to.
     *
     * @return int steps completed
     */
    public function completeSteps(int $objectId, string $procedureType, string $action, int $userId): int
    {
        return $this->completeTheseSteps($objectId, $procedureType, self::COVERS[$procedureType][$action] ?? [], 'procedure_action:'.$action, $userId);
    }

    /**
     * Complete the listed steps in order from where the procedure stands, as
     * far as they reach. Used by the forms above and by hand-overs from one
     * procedure to another (a collections review starting a deaccession).
     */
    public function completeTheseSteps(int $objectId, string $procedureType, array $covered, string $triggeredBy, int $userId): int
    {
        $config = json_decode((string) DB::table('spectrum_workflow_config')->where('procedure_type', $procedureType)->where('is_active', 1)->value('config_json'), true) ?: [];
        $row = DB::table('spectrum_workflow_state')->where('record_id', $objectId)->where('procedure_type', $procedureType)->first();
        $state = $row->current_state ?? $config['initial_state'] ?? 'pending';
        $assignee = $row->assigned_to ?? $userId;
        $done = 0;

        // Bounded by the number of transitions: a looping config cannot spin.
        foreach ($config['transitions'] ?? [] as $ignored) {
            $key = null;
            foreach ($config['transitions'] as $k => $t) {
                if (! in_array($k, ['reject', 'restart', 'close'], true) && in_array($state, $t['from'] ?? [], true) && in_array($t['to'] ?? '', $covered, true)) {
                    $key = $k;
                    break;
                }
            }
            if ($key === null) {
                break;
            }
            $to = $config['transitions'][$key]['to'];
            DB::table('spectrum_workflow_history')->insert([
                'procedure_type' => $procedureType, 'record_id' => $objectId, 'from_state' => $state, 'to_state' => $to, 'transition_key' => $key,
                'user_id' => $userId, 'assigned_to' => $assignee, 'triggered_by' => $triggeredBy, 'created_at' => now(),
            ]);
            $state = $to;
            $done++;
        }

        if ($done && $row) {
            DB::table('spectrum_workflow_state')->where('id', $row->id)->update(['current_state' => $state, 'updated_at' => now()]);
        } elseif ($done) {
            DB::table('spectrum_workflow_state')->insert([
                'procedure_type' => $procedureType, 'record_id' => $objectId, 'current_state' => $state,
                'assigned_to' => $assignee, 'assigned_at' => now(), 'assigned_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $done;
    }

    // ---------- Internals ---------------------------------------------

    private static function label(object $container): string
    {
        return ($container->name ?: '#'.$container->id).($container->location ? ' ('.$container->location.')' : '');
    }

    private static function decode(iterable $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $r->expected_location = json_decode((string) $r->metadata, true)['expected_location'] ?? null;
            $out[] = $r;
        }

        return $out;
    }

    /** One change at a time per object, so two moves cannot both leave the same container. */
    private function lock(int $objectId): void
    {
        DB::table('information_object')->where('id', $objectId)->lockForUpdate()->value('id');
    }

    /** @return array{shelf: ?string, row: ?string, position: ?string} */
    private function place(int $objectId): array
    {
        $p = DB::table('information_object_physical_location')->where('information_object_id', $objectId)->first();

        return ['shelf' => ($p->shelf ?? null) ?: null, 'row' => ($p->row ?? null) ?: null, 'position' => ($p->position ?? null) ?: null];
    }

    private function savePlace(int $objectId, ?int $containerId, array $place): void
    {
        $row = ['physical_object_id' => $containerId, 'updated_at' => now()] + $place;
        // Barcode, condition and notes describe the object and stay; a missing row is only worth making to hold a place.
        if (! DB::table('information_object_physical_location')->where('information_object_id', $objectId)->update($row) && array_filter($place)) {
            DB::table('information_object_physical_location')->insert($row + ['information_object_id' => $objectId, 'created_at' => now()]);
        }
    }

    /** The place being left, as a snapshot id; it stops being current. */
    private function leave(int $objectId, ?object $container, array $place): ?int
    {
        $current = DB::table('spectrum_location')->where('object_id', $objectId)->where('is_current', 1)
            ->when($container, fn ($q) => $q->where('location_name', self::containerName($container)))
            ->orderByDesc('id')->value('id');
        // First time this place is seen here: write the snapshot the movement points back to.
        $id = $current ?? ($container ? $this->snapshot($objectId, $container, $place, false, null) : null);
        if ($current) {
            DB::table('spectrum_location')->where('object_id', $objectId)->where('is_current', 1)
                ->when($container, fn ($q) => $q->where('location_name', self::containerName($container)))
                ->update(['is_current' => 0, 'updated_at' => now()]);
        }

        return $id === null ? null : (int) $id;
    }

    private static function containerName(object $container): string
    {
        return mb_substr($container->name ?: '#'.$container->id, 0, 255);
    }

    private function snapshot(int $objectId, object $container, array $place, bool $current, ?int $userId): int
    {
        return (int) DB::table('spectrum_location')->insertGetId([
            'object_id' => $objectId, 'location_type' => 'storage', 'location_name' => self::containerName($container),
            'location_building' => $container->location ? mb_substr($container->location, 0, 255) : null,
            'location_shelf' => $place['shelf'],
            'location_unit' => implode(', ', array_filter([$place['row'], $place['position']])) ?: null,
            'is_current' => $current ? 1 : 0, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** End one record-to-container link, in either stored shape. */
    private function unlink(int $objectId, int $containerId): void
    {
        $ids = StorageService::whereBox(StorageService::whereRecord(DB::table('relation'), $objectId), $containerId)->pluck('id');
        DB::table('relation')->whereIn('id', $ids)->delete();
        DB::table('object')->whereIn('id', $ids)->where('class_name', 'QubitRelation')->delete();
    }

    private function recordMovement(int $objectId, ?int $from, int $to, array $in, int $userId): string
    {
        $number = $this->nextNumber('spectrum_movement', 'movement_reference', 'MV');
        $id = (int) DB::table('spectrum_movement')->insertGetId([
            'object_id' => $objectId, 'movement_reference' => $number, 'movement_date' => $in['movement_date'],
            'movement_reason' => $in['movement_reason'] ?? null, 'location_from' => $from, 'location_to' => $to,
            'handler_name' => $in['handler_name'] ?? null, 'removal_authorization' => $in['removal_authorization'] ?? null,
            'planned_return_date' => $in['planned_return_date'] ?? null, 'movement_note' => $in['movement_note'] ?? null,
            'workflow_state' => 'completed', 'created_by' => $userId, 'created_at' => now(),
        ]);
        $this->history($objectId, 'location_movement', $id, 'moved', $number, $userId);

        return $number;
    }

    /** PREFIX-YYYY-NNNN, one series a year; the lock keeps two saves from taking one number. */
    private function nextNumber(string $table, string $column, string $prefix): string
    {
        $stem = $prefix.'-'.now()->format('Y').'-';
        $last = DB::table($table)->where($column, 'like', $stem.'%')->lockForUpdate()
            ->selectRaw('MAX(CAST(SUBSTRING('.$column.', ?) AS UNSIGNED)) AS n', [strlen($stem) + 1])->value('n');

        return $stem.str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
    }

    private function history(int $objectId, string $type, int $id, string $action, string $description, int $userId): void
    {
        DB::table('spectrum_procedure_history')->insert([
            'object_id' => $objectId, 'procedure_type' => $type, 'procedure_id' => $id, 'action' => $action,
            'description' => $description, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
