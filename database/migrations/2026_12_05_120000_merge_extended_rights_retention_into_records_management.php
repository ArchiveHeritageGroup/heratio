<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * One retention and disposal system: records management (rm_* tables).
 *
 * The extended-rights package kept its own retention model on three tables:
 * retention_schedule, retention_assignment and disposal_action. This migration
 * copies their rows into the records-management model and the extended-rights
 * services now read and write rm_* only.
 *
 *   retention_schedule   -> rm_retention_schedule (one per row) + rm_disposal_class (one per row)
 *   retention_assignment -> rm_record_disposal_class
 *   disposal_action      -> rm_disposal_action
 *
 * Fields with no records-management home get a nullable column (see addColumns()).
 * Every copied row is recorded in rm_legacy_link, so a rerun copies nothing twice.
 * The old tables and rows are never changed or removed: they are RETIRED, kept
 * only as the source of this copy and for reference.
 *
 * Also repoints the seeded records-management compliance report templates from
 * the old tables to rm_*, but only where the seeded query text is unchanged.
 */
return new class extends Migration
{
    /** Legacy trigger_event -> rm_class_retention_trigger code. */
    public const TRIGGER_MAP = [
        'creation_date' => 'creation_date',
        'file_closure' => 'closure_date',
        'fiscal_year_end' => 'fiscal_year_end',
        'contract_end' => 'contract_end',
        'employment_end' => 'employment_end',
    ];

    /** Legacy schedule disposal_action -> rm_class_disposal_action code. */
    public const CLASS_ACTION_MAP = [
        'destroy' => 'destroy',
        'transfer_narssa' => 'transfer_archives',
        'transfer_other' => 'transfer_external',
        'review' => 'review',
        'permanent' => 'retain',
    ];

    /** Legacy disposal_action.action_type -> rm_disposal_action_type code. */
    public const ACTION_TYPE_MAP = [
        'destroy' => 'destroy',
        'transfer_narssa' => 'transfer_archives',
        'transfer_other' => 'transfer_external',
        'review' => 'review',
        'permanent' => 'retain_permanent',
        'defer' => 'review',
    ];

    public function up(): void
    {
        $this->addColumns();
        $this->seedDropdowns();
        $this->copy();
        $this->repointReportTemplates();
    }

    public function down(): void
    {
        // Additive only: the copied rows are live records-management data now.
    }

    /** DDL. Each step checks first, so a rerun runs no DDL at all. */
    public function addColumns(): void
    {
        if (! Schema::hasTable('rm_legacy_link')) {
            Schema::create('rm_legacy_link', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->string('legacy_table', 64);
                $t->unsignedBigInteger('legacy_id');
                $t->string('rm_table', 64);
                $t->unsignedBigInteger('rm_id')->nullable()->comment('NULL when the row was skipped; note says why');
                $t->string('note', 255)->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['legacy_table', 'legacy_id', 'rm_table'], 'uk_legacy_link');
                $t->index(['rm_table', 'rm_id'], 'idx_legacy_link_rm');
            });
        }

        $add = [
            'rm_disposal_class' => [
                'active_period_years' => fn (Blueprint $t) => $t->integer('active_period_years')->nullable()->comment('Years active; retention_period_years is active + dormant'),
                'dormant_period_years' => fn (Blueprint $t) => $t->integer('dormant_period_years')->nullable()->comment('Years held after the active period'),
                'requires_legal_signoff' => fn (Blueprint $t) => $t->boolean('requires_legal_signoff')->nullable()->comment('Sign-off flag carried from the extended-rights schedule'),
                'requires_executive_signoff' => fn (Blueprint $t) => $t->boolean('requires_executive_signoff')->nullable()->comment('Sign-off flag carried from the extended-rights schedule'),
            ],
            'rm_record_disposal_class' => [
                'notes' => fn (Blueprint $t) => $t->text('notes')->nullable(),
            ],
            'rm_disposal_action' => [
                'rejected_by' => fn (Blueprint $t) => $t->integer('rejected_by')->nullable(),
                'rejected_at' => fn (Blueprint $t) => $t->dateTime('rejected_at')->nullable(),
                'transfer_manifest_path' => fn (Blueprint $t) => $t->string('transfer_manifest_path', 500)->nullable()->comment('Transfer package built for this action'),
            ],
        ];
        foreach ($add as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($cols as $col => $def) {
                if (! Schema::hasColumn($table, $col)) {
                    Schema::table($table, fn (Blueprint $t) => $def($t));
                }
            }
        }
    }

    /** Codes the copy produces that the Dropdown Manager does not list yet. */
    public function seedDropdowns(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $rows = [
            ['rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'fiscal_year_end', 'End of fiscal year', 60],
            ['rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'contract_end', 'Contract end date', 70],
            ['rm_class_retention_trigger', 'Disposal class retention trigger', 'records_management', 'employment_end', 'End of employment', 80],
            ['rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'transfer_archives', 'Transfer to archives', 60],
            ['rm_class_disposal_action', 'Disposal class disposal action', 'records_management', 'transfer_external', 'Transfer to external custodian', 70],
            ['rm_schedule_status', 'Retention Schedule Status', 'records', 'active', 'Active', 25],
            ['rm_disposal_status', 'Disposal Status', 'records', 'cleared', 'Legally cleared', 35],
        ];
        $now = now();
        foreach ($rows as [$tax, $taxLabel, $section, $code, $label, $order]) {
            DB::table('ahg_dropdown')->insertOrIgnore([
                'taxonomy' => $tax, 'taxonomy_label' => $taxLabel, 'taxonomy_section' => $section,
                'code' => $code, 'label' => $label, 'sort_order' => $order, 'is_default' => 0, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /** Copy every not-yet-copied legacy row. Safe to call again. */
    public function copy(): void
    {
        if (! Schema::hasTable('rm_legacy_link')) {
            return;
        }
        $this->copySchedules();
        $this->copyAssignments();
        $this->copyDisposalActions();
    }

    private function copySchedules(): void
    {
        if (! Schema::hasTable('retention_schedule') || ! Schema::hasTable('rm_retention_schedule') || ! Schema::hasTable('rm_disposal_class')) {
            return;
        }
        DB::transaction(function () {
            foreach (DB::table('retention_schedule')->orderBy('id')->get() as $s) {
                if ($this->linked('retention_schedule', $s->id, 'rm_disposal_class') !== false) {
                    continue;
                }
                $ref = (string) $s->code;
                if (DB::table('rm_retention_schedule')->where('schedule_ref', $ref)->exists()) {
                    $ref = mb_substr($ref, 0, 90).'-ER'.$s->id;
                }
                $active = (int) $s->active_period_years;
                $dormant = (int) $s->dormant_period_years;

                $scheduleId = (int) DB::table('rm_retention_schedule')->insertGetId([
                    'schedule_ref' => $ref,
                    'title' => $s->title,
                    'description' => $s->description,
                    'authority' => $s->legal_basis,
                    'status' => $s->is_active ? 'active' : 'withdrawn',
                    'version' => 1,
                    'created_by' => 0,
                    'created_at' => $s->created_at,
                    'updated_at' => $s->updated_at,
                ]);
                $classId = (int) DB::table('rm_disposal_class')->insertGetId([
                    'retention_schedule_id' => $scheduleId,
                    'class_ref' => $s->code,
                    'title' => $s->title,
                    'description' => $s->description,
                    'retention_period_years' => $active + $dormant,
                    'active_period_years' => $active,
                    'dormant_period_years' => $dormant,
                    'retention_trigger' => self::TRIGGER_MAP[$s->trigger_event] ?? 'event_date',
                    'disposal_action' => self::CLASS_ACTION_MAP[$s->disposal_action] ?? 'review',
                    'disposal_confirmation_required' => 1,
                    'review_required' => $s->disposal_action === 'review' ? 1 : 0,
                    'citation' => $s->legal_basis,
                    'requires_legal_signoff' => (int) $s->requires_legal_signoff,
                    'requires_executive_signoff' => (int) $s->requires_executive_signoff,
                    'is_active' => (int) $s->is_active,
                    'created_by' => 0,
                    'created_at' => $s->created_at,
                    'updated_at' => $s->updated_at,
                ]);
                $note = isset(self::TRIGGER_MAP[$s->trigger_event]) && isset(self::CLASS_ACTION_MAP[$s->disposal_action])
                    ? null : "unknown code kept as: trigger={$s->trigger_event}, action={$s->disposal_action}";
                $this->link('retention_schedule', $s->id, 'rm_retention_schedule', $scheduleId, $ref !== $s->code ? "schedule_ref {$ref}: code already in use" : $note);
                $this->link('retention_schedule', $s->id, 'rm_disposal_class', $classId, $note);
            }
        });
    }

    private function copyAssignments(): void
    {
        if (! Schema::hasTable('retention_assignment') || ! Schema::hasTable('rm_record_disposal_class')) {
            return;
        }
        DB::transaction(function () {
            foreach (DB::table('retention_assignment')->orderBy('id')->get() as $a) {
                if ($this->linked('retention_assignment', $a->id, 'rm_record_disposal_class') !== false) {
                    continue;
                }
                $classId = $this->linked('retention_schedule', $a->retention_schedule_id, 'rm_disposal_class');
                if (! $classId) {
                    $this->link('retention_assignment', $a->id, 'rm_record_disposal_class', null, "skipped: schedule {$a->retention_schedule_id} not copied");

                    continue;
                }
                // Records management keeps one class per record; never overwrite one set there.
                $existing = DB::table('rm_record_disposal_class')->where('information_object_id', $a->information_object_id)->value('id');
                if ($existing) {
                    $this->link('retention_assignment', $a->id, 'rm_record_disposal_class', null, "skipped: record already has records-management class row {$existing}");

                    continue;
                }
                $id = (int) DB::table('rm_record_disposal_class')->insertGetId([
                    'information_object_id' => $a->information_object_id,
                    'disposal_class_id' => $classId,
                    'assigned_by' => (int) ($a->assigned_by ?? 0),
                    'assigned_at' => $a->updated_at,
                    'retention_start_date' => $a->trigger_event_date,
                    'calculated_disposal_date' => $a->calculated_disposal_due,
                    'notes' => $a->notes,
                    'created_at' => $a->created_at,
                ]);
                $this->link('retention_assignment', $a->id, 'rm_record_disposal_class', $id);
            }
        });
    }

    private function copyDisposalActions(): void
    {
        if (! Schema::hasTable('disposal_action') || ! Schema::hasTable('rm_disposal_action')) {
            return;
        }
        DB::transaction(function () {
            foreach (DB::table('disposal_action')->orderBy('id')->get() as $d) {
                if ($this->linked('disposal_action', $d->id, 'rm_disposal_action') !== false) {
                    continue;
                }
                $classId = null;
                if ($d->retention_assignment_id) {
                    $scheduleId = DB::table('retention_assignment')->where('id', $d->retention_assignment_id)->value('retention_schedule_id');
                    $classId = $scheduleId ? ($this->linked('retention_schedule', $scheduleId, 'rm_disposal_class') ?: null) : null;
                }
                $legal = $d->legal_signed_at !== null;
                $status = match ($d->status) {
                    'proposed' => 'pending',
                    'officer_signed', 'legal_signed' => 'recommended',
                    'executive_signed', 'approved' => $legal ? 'cleared' : 'approved',
                    'executed' => 'executed',
                    'rejected' => 'rejected',
                    'deferred' => 'cancelled',
                    default => 'pending',
                };
                $notes = [];
                if (! isset(self::ACTION_TYPE_MAP[$d->action_type]) || $d->action_type === 'defer') {
                    $notes[] = "Legacy action type: {$d->action_type}";
                }
                if ($d->status === 'executive_signed' && ! $legal) {
                    $notes[] = 'Executive signed before the legal sign-off; legal clearance still needed.';
                }
                if ($d->rejection_reason !== null && $d->rejection_reason !== '') {
                    $notes[] = ($d->status === 'deferred' ? 'Deferred: ' : 'Rejected: ').$d->rejection_reason;
                }
                $id = (int) DB::table('rm_disposal_action')->insertGetId([
                    'information_object_id' => $d->information_object_id,
                    'disposal_class_id' => $classId,
                    'action_type' => self::ACTION_TYPE_MAP[$d->action_type] ?? 'review',
                    'status' => $status,
                    'reason' => $d->notes,
                    'initiated_by' => (int) ($d->proposed_by ?? 0),
                    'initiated_at' => $d->proposed_at ?? $d->created_at,
                    'recommended_by' => $d->officer_signed_by,
                    'recommended_at' => $d->officer_signed_at,
                    'legal_cleared' => $legal ? 1 : 0,
                    'legal_cleared_by' => $d->legal_signed_by,
                    'legal_cleared_at' => $d->legal_signed_at,
                    'approved_by' => $d->executive_signed_by,
                    'approved_at' => $d->executive_signed_at,
                    'executed_by' => $d->executed_by,
                    'executed_at' => $d->executed_at,
                    'rejected_by' => $d->rejected_by,
                    'rejected_at' => $d->rejected_at,
                    'transfer_destination' => $d->transfer_destination,
                    'transfer_manifest_path' => $d->transfer_manifest_path,
                    'notes' => $notes ? implode("\n", $notes) : null,
                    'created_at' => $d->created_at,
                    'updated_at' => $d->updated_at,
                ]);
                $this->link('disposal_action', $d->id, 'rm_disposal_action', $id);
            }
        });
    }

    /** Repoint the seeded report queries, only where the seeded text is untouched. */
    public function repointReportTemplates(): void
    {
        if (! Schema::hasTable('report_template')) {
            return;
        }
        $swap = $this->reportSwaps();
        foreach (DB::table('report_template')->where('category', 'records_management_compliance')->get(['id', 'structure']) as $tpl) {
            $data = json_decode((string) $tpl->structure, true);
            if (! is_array($data) || empty($data['sections'])) {
                continue;
            }
            $changed = false;
            array_walk_recursive($data, function (&$v, $k) use ($swap, &$changed) {
                if (! is_string($v)) {
                    return;
                }
                if (isset($swap[$v])) {
                    $v = $swap[$v];
                    $changed = true;
                } elseif ($k === 'dataSource' && $v === 'disposal_action') {
                    $v = 'rm_disposal_action';
                    $changed = true;
                }
            });
            if ($changed) {
                DB::table('report_template')->where('id', $tpl->id)->update(['structure' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    /** Seeded query text (old => new). The seed file ships the new text too. */
    public function reportSwaps(): array
    {
        $due ='COALESCE(rdc.override_disposal_date, rdc.calculated_disposal_date)';
        $from = 'FROM rm_record_disposal_class rdc JOIN rm_disposal_class dc ON rdc.disposal_class_id = dc.id JOIN rm_retention_schedule rs ON dc.retention_schedule_id = rs.id';
        $kept = "dc.disposal_action NOT IN ('retain', 'retain_permanent', 'permanent')";
        // Old and new text as stored in the JSON column (quotes inside strings are plain ').
        return [
            "SELECT ra.information_object_id, rs.code AS schedule, rs.title, ra.trigger_event_date, ra.calculated_disposal_due, DATEDIFF(ra.calculated_disposal_due, CURDATE()) AS days_to_disposal, rs.disposal_action FROM retention_assignment ra JOIN retention_schedule rs ON ra.retention_schedule_id = rs.id ORDER BY ra.calculated_disposal_due LIMIT 100"
                => "SELECT rdc.information_object_id, rs.schedule_ref AS schedule, dc.title, rdc.retention_start_date AS trigger_event_date, {$due} AS calculated_disposal_due, DATEDIFF({$due}, CURDATE()) AS days_to_disposal, dc.disposal_action {$from} ORDER BY calculated_disposal_due LIMIT 100",
            "SELECT ra.information_object_id, rs.code AS schedule, rs.disposal_action, ra.calculated_disposal_due, DATEDIFF(ra.calculated_disposal_due, CURDATE()) AS days_to_disposal FROM retention_assignment ra JOIN retention_schedule rs ON ra.retention_schedule_id = rs.id WHERE ra.calculated_disposal_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND rs.disposal_action != 'permanent' ORDER BY ra.calculated_disposal_due LIMIT 50"
                => "SELECT rdc.information_object_id, rs.schedule_ref AS schedule, dc.disposal_action, {$due} AS calculated_disposal_due, DATEDIFF({$due}, CURDATE()) AS days_to_disposal {$from} WHERE {$due} BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND {$kept} ORDER BY calculated_disposal_due LIMIT 50",
            "SELECT da.id, da.information_object_id, da.proposed_at, da.executive_signed_at, da.transfer_destination FROM disposal_action da WHERE da.action_type = 'transfer_narssa' AND da.status = 'approved' AND da.transfer_manifest_path IS NULL ORDER BY da.proposed_at LIMIT 50"
                => "SELECT da.id, da.information_object_id, da.initiated_at AS proposed_at, da.approved_at AS executive_signed_at, da.transfer_destination FROM rm_disposal_action da WHERE da.action_type = 'transfer_archives' AND da.status = 'cleared' AND da.transfer_manifest_path IS NULL ORDER BY da.initiated_at LIMIT 50",
            "SELECT entity_id AS disposal_id, action, user_id, created_at, JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.action_type')) AS action_type FROM ahg_audit_log WHERE entity_type = 'disposal_action' ORDER BY created_at DESC LIMIT 100"
                => "SELECT entity_id AS disposal_id, action, user_id, created_at, JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.action_type')) AS action_type FROM ahg_audit_log WHERE entity_type IN ('disposal_action', 'rm_disposal_action') ORDER BY created_at DESC LIMIT 100",
            'sql:SELECT COUNT(*) FROM retention_assignment'
                => 'sql:SELECT COUNT(*) FROM rm_record_disposal_class',
            "sql:SELECT COUNT(*) FROM retention_assignment ra JOIN retention_schedule rs ON ra.retention_schedule_id = rs.id WHERE ra.calculated_disposal_due <= DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND rs.disposal_action != 'permanent'"
                => "sql:SELECT COUNT(*) {$from} WHERE {$due} <= DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND {$kept}",
            "sql:SELECT COUNT(*) FROM disposal_action WHERE status NOT IN ('executed', 'rejected', 'deferred')"
                => "sql:SELECT COUNT(*) FROM rm_disposal_action WHERE status IN ('pending', 'recommended', 'approved', 'cleared')",
        ];
    }

    /** rm id (int), null when recorded as skipped, false when not linked yet. */
    private function linked(string $legacyTable, $legacyId, string $rmTable): int|null|false
    {
        $row = DB::table('rm_legacy_link')->where('legacy_table', $legacyTable)->where('legacy_id', $legacyId)->where('rm_table', $rmTable)->first(['rm_id']);

        return $row ? ($row->rm_id === null ? null : (int) $row->rm_id) : false;
    }

    private function link(string $legacyTable, $legacyId, string $rmTable, ?int $rmId, ?string $note = null): void
    {
        DB::table('rm_legacy_link')->insert([
            'legacy_table' => $legacyTable, 'legacy_id' => $legacyId, 'rm_table' => $rmTable,
            'rm_id' => $rmId, 'note' => $note !== null ? mb_substr($note, 0, 255) : null, 'created_at' => now(),
        ]);
    }
};
