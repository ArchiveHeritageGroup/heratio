<?php

namespace AhgRecordsManage\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

class RecordDeclarationService
{
    /**
     * Declare an information object as a formal record.
     * Creates a pending declaration, optionally starting a workflow.
     *
     * @return int|null The declaration ID or workflow task ID
     */
    public function declareRecord(int $ioId, int $userId): ?int
    {
        if (! Schema::hasTable('record_declaration')) {
            return null;
        }

        // Check if already declared
        $existing = DB::table('record_declaration')
            ->where('information_object_id', $ioId)
            ->first();

        if ($existing && $existing->status === 'declared') {
            return (int) $existing->id;
        }

        // Audit H-15: the declaration and its signed audit row commit together;
        // if the row cannot be signed, nothing is declared.
        return DB::transaction(fn () => $this->submitDeclaration($ioId, $userId, $existing));
    }

    private function submitDeclaration(int $ioId, int $userId, ?object $existing): ?int
    {
        $now = Carbon::now();

        if ($existing) {
            // Update existing record to pending_approval
            DB::table('record_declaration')
                ->where('id', $existing->id)
                ->update([
                    'status' => 'pending_approval',
                    'updated_at' => $now,
                ]);
            $declarationId = (int) $existing->id;
        } else {
            // Insert new declaration
            $declarationId = (int) DB::table('record_declaration')->insertGetId([
                'information_object_id' => $ioId,
                'status' => 'pending_approval',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->audit('record_declare', $declarationId, $ioId, $userId, 'pending_approval', $existing->status ?? null);

        // Check if a "Record Declaration" workflow exists and start it
        if (Schema::hasTable('ahg_workflow')) {
            $workflow = DB::table('ahg_workflow')
                ->where('name', 'Record Declaration')
                ->where('is_active', 1)
                ->first();

            if ($workflow) {
                try {
                    $workflowService = app(\AhgWorkflow\Services\WorkflowService::class);
                    $taskId = $workflowService->startWorkflow(
                        $workflow->id,
                        $ioId,
                        'information_object',
                        $userId
                    );

                    if ($taskId) {
                        DB::table('record_declaration')
                            ->where('id', $declarationId)
                            ->update([
                                'workflow_task_id' => $taskId,
                                'updated_at' => Carbon::now(),
                            ]);

                        return $taskId;
                    }
                } catch (\Throwable $e) {
                    // Workflow service unavailable; continue without workflow
                }
            }
        }

        return $declarationId;
    }

    /**
     * Approve a pending declaration, marking the IO as a declared record.
     */
    public function approveDeclaration(int $ioId, int $userId): bool
    {
        if (! Schema::hasTable('record_declaration')) {
            return false;
        }

        $now = Carbon::now();

        // Audit H-15: approval and its signed audit row commit together.
        return DB::transaction(function () use ($ioId, $userId, $now) {
            $row = DB::table('record_declaration')
                ->where('information_object_id', $ioId)
                ->where('status', 'pending_approval')
                ->lockForUpdate()
                ->first(['id']);
            if (! $row) {
                return false;
            }

            DB::table('record_declaration')->where('id', $row->id)->update([
                'status' => 'declared',
                'declared_by' => $userId,
                'declared_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit('record_declare', (int) $row->id, $ioId, $userId, 'declared', 'pending_approval');

            return true;
        });
    }

    /** Minimum length of the reason an administrator must give to undeclare. */
    public const UNDECLARE_REASON_MIN = 10;

    /**
     * Audit H-05: undeclare a declared (or archived) record so it can be
     * edited again. Administrators only, with a written reason, never while a
     * legal hold applies. The declaration row is kept as history with status
     * 'undeclared' (DeclaredRecordLock treats it as not declared) and the
     * reason appended to its notes; a signed 'record_undeclare' audit row is
     * written in the same transaction, so an unsignable row undoes it.
     *
     * @return bool false when the record is not currently declared
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException not an administrator
     * @throws \InvalidArgumentException reason too short
     * @throws \DomainException a legal hold applies
     */
    public function undeclareRecord(int $recordId, int $userId, string $reason): bool
    {
        if (! \AhgCore\Services\AclService::isAdministrator((object) ['id' => $userId])) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('Only an administrator can undeclare a record.'));
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < self::UNDECLARE_REASON_MIN) {
            throw new \InvalidArgumentException(__('Give a reason of at least :min characters to undeclare a record.', ['min' => self::UNDECLARE_REASON_MIN]));
        }
        if ($hold = \AhgCore\Services\LegalHoldGate::holdOn($recordId)) {
            throw new \DomainException(__('This record is under an active legal hold (hold #:hold), so it cannot be undeclared.', ['hold' => $hold->id ?? '?']));
        }
        if (! Schema::hasTable('record_declaration')) {
            return false;
        }

        return DB::transaction(function () use ($recordId, $userId, $reason) {
            $row = DB::table('record_declaration')
                ->where('information_object_id', $recordId)
                ->whereIn('status', ['declared', 'archived'])
                ->lockForUpdate()
                ->first(['id', 'status', 'notes']);
            if (! $row) {
                return false;
            }

            $now = Carbon::now();
            $entry = 'Undeclared '.$now->toDateTimeString().' by user #'.$userId.': '.$reason;
            DB::table('record_declaration')->where('id', $row->id)->update([
                'status' => 'undeclared',
                'notes' => ltrim(($row->notes ?? '')."\n".$entry),
                'updated_at' => $now,
            ]);

            $this->audit('record_undeclare', (int) $row->id, $recordId, $userId, 'undeclared', $row->status, ['reason' => $reason]);

            return true;
        });
    }

    /**
     * Signed audit row for a declaration change. entity_type record_declaration
     * is high-stakes, so an unsignable row throws SignedAuditRequiredException
     * and the caller's transaction rolls the change back.
     */
    private function audit(string $action, int $declarationId, int $ioId, int $userId, string $newStatus, ?string $oldStatus, array $extra = []): void
    {
        app(\AhgAuditTrail\Services\AuditLogger::class)->logAction($action, 'record_declaration', $declarationId, [
            'information_object_id' => $ioId,
            'acting_user_id' => $userId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ] + $extra);
    }

    /**
     * Check if an IO is a declared record.
     */
    public function isRecord(int $ioId): bool
    {
        if (! Schema::hasTable('record_declaration')) {
            return false;
        }

        return DB::table('record_declaration')
            ->where('information_object_id', $ioId)
            ->where('status', 'declared')
            ->exists();
    }

    /**
     * Get the record declaration status for an IO.
     */
    public function getRecordStatus(int $ioId): ?string
    {
        if (! Schema::hasTable('record_declaration')) {
            return null;
        }

        $record = DB::table('record_declaration')
            ->where('information_object_id', $ioId)
            ->first();

        return $record ? $record->status : null;
    }

    /**
     * Get paginated list of declared records.
     */
    public function getDeclaredRecords(int $page = 1, int $perPage = 25): array
    {
        return $this->getDeclarationsByStatus('declared', $page, $perPage);
    }

    /**
     * Get all pending declarations.
     */
    public function getPendingDeclarations(): array
    {
        if (! Schema::hasTable('record_declaration')) {
            return [];
        }

        $culture = app()->getLocale();

        return DB::table('record_declaration as rd')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'rd.information_object_id', $culture))
            ->leftJoin('user as u', 'rd.declared_by', '=', 'u.id')
            ->where('rd.status', 'pending_approval')
            ->select([
                'rd.*',
                I18nFallback::col('io_i18n', 'title', 'io_title'),
                'u.username as declared_by_name',
            ])
            ->orderBy('rd.created_at', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get paginated declarations by status.
     */
    private function getDeclarationsByStatus(string $status, int $page = 1, int $perPage = 25): array
    {
        if (! Schema::hasTable('record_declaration')) {
            return ['data' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage];
        }

        $culture = app()->getLocale();

        $query = DB::table('record_declaration as rd')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'rd.information_object_id', $culture))
            ->leftJoin('user as u', 'rd.declared_by', '=', 'u.id')
            ->where('rd.status', $status);

        $total = $query->count();

        $data = $query->select([
            'rd.*',
            I18nFallback::col('io_i18n', 'title', 'io_title'),
            'u.username as declared_by_name',
        ])
            ->orderBy('rd.created_at', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->toArray();

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Get all declarations (any status) paginated.
     */
    public function getAllDeclarations(int $page = 1, int $perPage = 25): array
    {
        if (! Schema::hasTable('record_declaration')) {
            return ['data' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage];
        }

        $culture = app()->getLocale();

        $query = DB::table('record_declaration as rd')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'rd.information_object_id', $culture))
            ->leftJoin('user as u', 'rd.declared_by', '=', 'u.id');

        $total = $query->count();

        $data = $query->select([
            'rd.*',
            I18nFallback::col('io_i18n', 'title', 'io_title'),
            'u.username as declared_by_name',
        ])
            ->orderBy('rd.created_at', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->toArray();

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }
}
