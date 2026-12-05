<?php

/**
 * RetentionScheduleService - Service for Heratio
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

namespace AhgExtendedRights\Services;

use AhgRecordsManage\Services\DisposalClassService;
use AhgRecordsManage\Services\RetentionScheduleService as RmScheduleService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Thin adapter onto records management. Retention lives in one place: the
 * rm_* tables run by ahg-records-manage. An extended-rights "schedule" is a
 * records-management disposal class (period, trigger, action, sign-off flags)
 * inside a retention schedule of the same code, so the ids this class takes
 * and returns are rm_disposal_class ids.
 *
 * The old retention_schedule and retention_assignment tables are RETIRED: no
 * code reads or writes them. Their rows were copied by the migration
 * 2026_12_05_120000_merge_extended_rights_retention_into_records_management
 * (see rm_legacy_link) and are kept unchanged for reference.
 */
class RetentionScheduleService
{
    public const TRIGGER_EVENTS = [
        'creation_date'   => 'Record creation date',
        'file_closure'    => 'File closure date',
        'fiscal_year_end' => 'End of fiscal year',
        'contract_end'    => 'Contract end date',
        'employment_end'  => 'Employment end date',
    ];

    public const DISPOSAL_ACTIONS = [
        'destroy'         => 'Destroy (controlled disposal)',
        'transfer_narssa' => 'Transfer to national archive',
        'transfer_other'  => 'Transfer to other archive',
        'review'          => 'Manual review (re-appraise)',
        'permanent'       => 'Permanent retention (never dispose)',
    ];

    /** Extended-rights code -> records-management class code (same map as the merge migration). */
    public const TRIGGER_MAP = [
        'creation_date' => 'creation_date', 'file_closure' => 'closure_date', 'fiscal_year_end' => 'fiscal_year_end',
        'contract_end' => 'contract_end', 'employment_end' => 'employment_end',
    ];

    public const ACTION_MAP = [
        'destroy' => 'destroy', 'transfer_narssa' => 'transfer_archives', 'transfer_other' => 'transfer_external',
        'review' => 'review', 'permanent' => 'retain',
    ];

    /** Class actions that never lead to disposal. */
    public const KEEP_ACTIONS = ['retain', 'retain_permanent', 'permanent'];

    public function __construct(private RmScheduleService $schedules, private DisposalClassService $classes) {}

    public function listSchedules(bool $activeOnly = true): array
    {
        $q = $this->classQuery()->orderBy('dc.class_ref');
        if ($activeOnly) {
            $q->where('dc.is_active', 1)->where('rs.status', 'active');
        }

        return $q->get()->map(fn ($r) => (array) $r)->all();
    }

    public function getByCode(string $code): ?object
    {
        return $this->classQuery()->where('dc.class_ref', $code)->orderBy('dc.id')->first();
    }

    public function get(int $id): ?object
    {
        return $this->classQuery()->where('dc.id', $id)->first();
    }

    /** Creates a records-management schedule (active) holding one disposal class; returns the class id. */
    public function create(array $data): int
    {
        $trigger = $this->trigger($data['trigger_event'] ?? 'creation_date');
        $action = $this->action($data['disposal_action'] ?? 'review');
        $active = (int) ($data['active_period_years'] ?? 5);
        $dormant = (int) ($data['dormant_period_years'] ?? 0);
        $isActive = isset($data['is_active']) ? (int) $data['is_active'] : 1;
        $userId = (int) ($data['created_by'] ?? auth()->id() ?? 0);

        return DB::transaction(function () use ($data, $trigger, $action, $active, $dormant, $isActive, $userId) {
            $scheduleId = $this->schedules->create([
                'schedule_ref' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'authority' => $data['legal_basis'] ?? null,
                'created_by' => $userId,
            ]);
            if ($isActive) {
                $this->schedules->approve($scheduleId, (string) $userId);
            }

            return $this->classes->create($scheduleId, [
                'class_ref' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'retention_period_years' => $active + $dormant,
                'active_period_years' => $active,
                'dormant_period_years' => $dormant,
                'retention_trigger' => $trigger,
                'disposal_action' => $action,
                'review_required' => $action === 'review' ? 1 : 0,
                'citation' => $data['legal_basis'] ?? null,
                'requires_legal_signoff' => ! empty($data['requires_legal_signoff']) ? 1 : 0,
                'requires_executive_signoff' => ! empty($data['requires_executive_signoff']) ? 1 : 0,
                'is_active' => $isActive,
                'created_by' => $userId,
            ]);
        });
    }

    public function update(int $id, array $data): bool
    {
        $class = $this->classes->getById($id);
        if (! $class) {
            return false;
        }
        $upd = array_intersect_key($data, array_flip(['title', 'description', 'active_period_years', 'dormant_period_years',
            'requires_legal_signoff', 'requires_executive_signoff', 'is_active']));
        if (isset($data['trigger_event'])) {
            $upd['retention_trigger'] = $this->trigger($data['trigger_event']);
        }
        if (isset($data['disposal_action'])) {
            $upd['disposal_action'] = $this->action($data['disposal_action']);
        }
        if (array_key_exists('legal_basis', $data)) {
            $upd['citation'] = $data['legal_basis'];
        }
        if (empty($upd)) {
            return false;
        }
        if (isset($upd['active_period_years']) || isset($upd['dormant_period_years'])) {
            $upd['retention_period_years'] = (int) ($upd['active_period_years'] ?? $class->active_period_years ?? $class->retention_period_years)
                + (int) ($upd['dormant_period_years'] ?? $class->dormant_period_years ?? 0);
        }
        $sched = array_intersect_key($data, array_flip(['title', 'description']));
        if (array_key_exists('legal_basis', $data)) {
            $sched['authority'] = $data['legal_basis'];
        }
        if ($sched) {
            $this->schedules->update((int) $class->retention_schedule_id, $sched);
        }

        return $this->classes->update($id, $upd);
    }

    public function delete(int $id): bool
    {
        if (! $this->classes->delete($id)) {
            throw new RuntimeException('Cannot delete a schedule that is assigned to records');
        }

        return true;
    }

    /** Assigns the class to a record; returns the rm_record_disposal_class id. */
    public function assign(int $informationObjectId, int $scheduleId, string $triggerEventDate, ?int $userId = null, ?string $notes = null): int
    {
        if (! $this->classes->getById($scheduleId)) {
            throw new InvalidArgumentException("Schedule {$scheduleId} not found");
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $triggerEventDate)) {
            throw new InvalidArgumentException('trigger_event_date must be YYYY-MM-DD');
        }
        $id = $this->classes->assignToRecord($informationObjectId, $scheduleId, (int) ($userId ?? 0), $triggerEventDate);
        if ($notes !== null) {
            DB::table('rm_record_disposal_class')->where('id', $id)->update(['notes' => $notes]);
        }

        return $id;
    }

    public function getAssignment(int $informationObjectId): ?object
    {
        $a = $this->classes->getAssignmentForRecord($informationObjectId);
        if (! $a) {
            return null;
        }
        $class = $this->get((int) $a->disposal_class_id);
        $a->retention_schedule_id = (int) $a->disposal_class_id;
        $a->trigger_event_date = $a->retention_start_date;
        $a->calculated_disposal_due = $a->override_disposal_date ?? $a->calculated_disposal_date;
        $a->schedule_code = $class->code ?? $a->class_ref;
        $a->schedule_title = $class->title ?? $a->class_title;
        $a->requires_legal_signoff = $class->requires_legal_signoff ?? 0;
        $a->requires_executive_signoff = $class->requires_executive_signoff ?? 0;
        $a->legal_basis = $class->legal_basis ?? null;

        return $a;
    }

    public function dueRecords(int $lookAheadDays = 30, int $limit = 200): array
    {
        $cutoff = (new DateTimeImmutable('+'.$lookAheadDays.' days'))->format('Y-m-d');
        $due = DB::raw('COALESCE(rdc.override_disposal_date, rdc.calculated_disposal_date)');

        return DB::table('rm_record_disposal_class as rdc')
            ->join('rm_disposal_class as dc', 'rdc.disposal_class_id', '=', 'dc.id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('rm_disposal_action as da')
                ->whereColumn('da.information_object_id', 'rdc.information_object_id')
                ->whereIn('da.status', ['pending', 'recommended', 'approved', 'cleared']))
            ->whereNotIn('dc.disposal_action', self::KEEP_ACTIONS)
            ->where($due, '<=', $cutoff)
            ->orderBy($due)
            ->limit($limit)
            ->select(
                'rdc.information_object_id',
                DB::raw('COALESCE(rdc.override_disposal_date, rdc.calculated_disposal_date) as calculated_disposal_due'),
                'rdc.retention_start_date as trigger_event_date',
                'dc.class_ref as schedule_code',
                'dc.title as schedule_title',
                'dc.disposal_action',
                'dc.requires_legal_signoff',
                'dc.requires_executive_signoff'
            )
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    /** Disposal classes shaped like the old schedule rows (codes are records-management codes). */
    private function classQuery()
    {
        return DB::table('rm_disposal_class as dc')
            ->join('rm_retention_schedule as rs', 'dc.retention_schedule_id', '=', 'rs.id')
            ->select(
                'dc.id',
                'dc.class_ref as code',
                'dc.title',
                'dc.description',
                DB::raw('COALESCE(dc.active_period_years, dc.retention_period_years) as active_period_years'),
                DB::raw('COALESCE(dc.dormant_period_years, 0) as dormant_period_years'),
                'dc.retention_period_years',
                'dc.retention_trigger as trigger_event',
                'dc.disposal_action',
                DB::raw('COALESCE(dc.citation, rs.authority) as legal_basis'),
                DB::raw('COALESCE(dc.requires_legal_signoff, 0) as requires_legal_signoff'),
                DB::raw('COALESCE(dc.requires_executive_signoff, 0) as requires_executive_signoff'),
                'dc.is_active',
                'dc.retention_schedule_id',
                'rs.schedule_ref',
                'rs.status as schedule_status',
                'dc.created_at',
                'dc.updated_at'
            );
    }

    /** Accepts an extended-rights code or a records-management class code. */
    private function trigger(string $code): string
    {
        if (isset(self::TRIGGER_MAP[$code])) {
            return self::TRIGGER_MAP[$code];
        }
        if (in_array($code, self::TRIGGER_MAP, true)) {
            return $code;
        }
        throw new InvalidArgumentException("Unknown trigger_event: {$code}");
    }

    private function action(string $code): string
    {
        if (isset(self::ACTION_MAP[$code])) {
            return self::ACTION_MAP[$code];
        }
        if (in_array($code, self::ACTION_MAP, true)) {
            return $code;
        }
        throw new InvalidArgumentException("Unknown disposal_action: {$code}");
    }
}
