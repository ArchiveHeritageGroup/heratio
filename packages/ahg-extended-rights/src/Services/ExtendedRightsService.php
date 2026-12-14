<?php

/**
 * ExtendedRightsService - Service for Heratio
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

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * ExtendedRightsService
 *
 * Comprehensive rights management service handling:
 * - Rights Records (PREMIS)
 * - Rights Statements (rightsstatements.org)
 * - Creative Commons licenses
 * - Traditional Knowledge Labels
 * - Orphan works due diligence
 * - Embargo management
 * - Territory restrictions
 * - PREMIS rights grants
 * - Reporting and CSV export
 *
 * Migrated from AtoM ahgRightsPlugin RightsService.
 */
class ExtendedRightsService
{
    protected string $culture;

    // PREMIS acts
    public const ACT_RENDER = 'render';
    public const ACT_DISSEMINATE = 'disseminate';
    public const ACT_REPLICATE = 'replicate';
    public const ACT_MIGRATE = 'migrate';
    public const ACT_MODIFY = 'modify';
    public const ACT_DELETE = 'delete';
    public const ACT_PRINT = 'print';
    public const ACT_USE = 'use';

    // Embargo types
    public const EMBARGO_FULL = 'full';
    public const EMBARGO_METADATA = 'metadata_only';
    public const EMBARGO_DIGITAL = 'digital_only';
    public const EMBARGO_PARTIAL = 'partial';

    public function __construct()
    {
        $this->culture = app()->getLocale() ?: 'en';
    }

    /**
     * Rights statement names in the current culture with the source culture as
     * fallback, under $alias and {$alias}_fb (I18nFallback joins on `id`; this
     * table is keyed by rights_statement_id).
     */
    private function joinStatementNames($query, string $alias): void
    {
        foreach ([$alias => $this->culture, $alias.'_fb' => I18nFallback::fallback()] as $as => $culture) {
            $query->leftJoin("rights_statement_i18n as {$as}", fn ($j) => $j->on("{$as}.rights_statement_id", '=', 'rs.id')->where("{$as}.culture", '=', $culture));
        }
    }

    // =========================================================================
    // RIGHTS RECORDS
    // =========================================================================

    /**
     * Get all rights records for an object
     */
    public function getRightsForObject(int $objectId): Collection
    {
        if (!Schema::hasTable('rights_record')) {
            return collect();
        }

        return DB::table('rights_record as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_record_i18n as ri', 'r.id', $this->culture))
            ->leftJoin('rights_statement as rs', 'r.rights_statement_id', '=', 'rs.id')
            ->tap(fn ($q) => $this->joinStatementNames($q, 'rsi'))
            ->leftJoin('rights_cc_license as cc', 'r.cc_license_id', '=', 'cc.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_cc_license_i18n as cci', 'cc.id', $this->culture))
            ->where('r.object_id', $objectId)
            ->select([
                'r.*',
                I18nFallback::col('ri', 'rights_note', 'rights_note'),
                I18nFallback::col('ri', 'restriction_note', 'restriction_note'),
                'rs.code as rights_statement_code',
                'rs.uri as rights_statement_uri',
                I18nFallback::col('rsi', 'name', 'rights_statement_name'),
                'cc.code as cc_license_code',
                'cc.uri as cc_license_uri',
                'cc.badge_url as cc_badge_url',
                I18nFallback::col('cci', 'name', 'cc_license_name'),
            ])
            ->orderBy('r.created_at', 'desc')
            ->get();
    }

    /**
     * Get single rights record
     */
    public function getRightsRecord(int $id): ?object
    {
        if (!Schema::hasTable('rights_record')) {
            return null;
        }

        $record = DB::table('rights_record as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_record_i18n as ri', 'r.id', $this->culture))
            ->where('r.id', $id)
            ->select(['r.*', I18nFallback::col('ri', 'rights_note', 'rights_note'), I18nFallback::col('ri', 'restriction_note', 'restriction_note')])
            ->first();

        if ($record) {
            $record->grants = $this->getGrantsForRecord($id);
            $record->territories = $this->getTerritoriesForRecord($id);
        }

        return $record;
    }

    /**
     * Save (create or update) a rights record. On an update only the fields
     * sent are written (see RightsFormMapper). Returns 0 for an unknown id.
     */
    public function saveRightsRecord(array $data): int
    {
        return app(RightsRecordWriter::class)->save($data);
    }

    /**
     * Delete rights record
     */
    public function deleteRightsRecord(int $id): bool
    {
        $snapshot = (array) (DB::table('rights_record')->where('id', $id)->first() ?? []);
        unset($snapshot['id'], $snapshot['created_at'], $snapshot['updated_at'], $snapshot['created_by']);
        \AhgCore\Support\AuditLog::captureDelete($id, 'rights_record', $snapshot);

        DB::table('rights_grant_i18n')->whereIn('id', DB::table('rights_grant')->where('rights_record_id', $id)->pluck('id'))->delete();
        DB::table('rights_grant')->where('rights_record_id', $id)->delete();
        if (Schema::hasTable('rights_territory')) {
            DB::table('rights_territory')->where('rights_record_id', $id)->delete();
        }
        DB::table('rights_record_i18n')->where('id', $id)->delete();

        return DB::table('rights_record')->where('id', $id)->delete() > 0;
    }

    // =========================================================================
    // RIGHTS GRANTS (PREMIS Acts)
    // =========================================================================

    public function getGrantsForRecord(int $recordId): Collection
    {
        if (!Schema::hasTable('rights_grant')) {
            return collect();
        }

        return DB::table('rights_grant as g')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_grant_i18n as gi', 'g.id', $this->culture))
            ->where('g.rights_record_id', $recordId)
            ->select(['g.*', I18nFallback::col('gi', 'restriction_note', 'restriction_note')])
            ->get();
    }

    public function createGrant(int $recordId, array $data): int
    {
        $id = DB::table('rights_grant')->insertGetId([
            'rights_record_id' => $recordId,
            'act' => $data['act'],
            'restriction' => $data['restriction'] ?? 'allow',
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'condition_type' => $data['condition_type'] ?? null,
            'condition_value' => $data['condition_value'] ?? null,
            'created_at' => now(),
        ]);

        // The rights form posts the reason as restriction_reason; both names are accepted
        // so the reason a person types is kept (it is the note the API publishes with the grant).
        $note = $data['restriction_note'] ?? $data['restriction_reason'] ?? null;
        if (!empty($note)) {
            DB::table('rights_grant_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'restriction_note' => $note,
            ]);
        }

        return $id;
    }

    // =========================================================================
    // EMBARGO MANAGEMENT
    // =========================================================================

    /** The embargo in force on a record today (EmbargoScope), or null. */
    public function getEmbargo(int $objectId): ?object
    {
        return $this->withNoteNames(app(EmbargoService::class)->getActiveEmbargo($objectId));
    }

    /** The embargo a form edits: in force, or waiting for its start date. */
    public function getOpenEmbargo(int $objectId): ?object
    {
        return Schema::hasTable('embargo') ? $this->withNoteNames(app(EmbargoService::class)->getOpenEmbargo($objectId)) : null;
    }

    /** The forms call public_message "reason_note" and notes "internal_note". */
    private function withNoteNames(?object $embargo): ?object
    {
        if ($embargo) {
            $embargo->reason_note = $embargo->public_message;
            $embargo->internal_note = $embargo->notes;
        }

        return $embargo;
    }

    /**
     * Embargoes for the admin list: active (in force today, by the shared rule
     * of heratio#1588), pending (start date still to come), lifted, expired or all.
     */
    public function embargoQuery(?string $status = 'active'): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('embargo as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->select([
                'e.*',
                'e.public_message as reason_note',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ]);

        if ($status === 'active') {
            \AhgCore\Support\EmbargoScope::current($query, 'e');
        } elseif ($status === 'pending') {
            $query->whereIn('e.status', ['active', 'pending'])->where(fn ($w) => $w->where('e.is_active', 1)->orWhereNull('e.is_active'))
                ->whereDate('e.start_date', '>', now()->toDateString());
        } elseif ($status !== 'all') {
            $query->where('e.status', $status);
        }

        return $query->orderByRaw('e.end_date is null')->orderBy('e.end_date')->orderBy('e.id');
    }

    public function getActiveEmbargoes(?string $status = 'active'): Collection
    {
        return Schema::hasTable('embargo') ? $this->embargoQuery($status)->get() : collect();
    }

    public function getExpiringEmbargoes(int $days = 30): Collection
    {
        if (!Schema::hasTable('embargo')) {
            return collect();
        }

        return DB::table('embargo as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->where(fn ($q) => \AhgCore\Support\EmbargoScope::current($q, 'e'))
            ->whereNotNull('e.end_date')
            ->whereRaw('e.end_date <= DATE_ADD(NOW(), INTERVAL ? DAY)', [$days])
            ->where('e.end_date', '>=', now()->toDateString())
            ->select(['e.*', I18nFallback::col('ioi', 'title', 'object_title'), 's.slug'])
            ->orderBy('e.end_date')
            ->get()
            ->each(fn ($e) => $e->days_remaining = (int) now()->startOfDay()->diffInDays($e->end_date, false));
    }

    public function getEmbargoesForReview(): Collection
    {
        if (!Schema::hasTable('embargo')) {
            return collect();
        }

        return DB::table('embargo as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->where(fn ($q) => \AhgCore\Support\EmbargoScope::current($q, 'e'))
            ->whereNotNull('e.review_date')
            ->where('e.review_date', '<=', now()->toDateString())
            ->select(['e.*', I18nFallback::col('ioi', 'title', 'object_title'), 's.slug'])
            ->orderBy('e.review_date')
            ->get();
    }

    public function getEmbargoById(int $id): ?object
    {
        if (!Schema::hasTable('embargo')) {
            return null;
        }

        return DB::table('embargo as e')
            ->where('e.id', $id)
            ->select(['e.*', 'e.public_message as reason_note', 'e.notes as internal_note'])
            ->first();
    }

    public function getEmbargoLog(int $embargoId): Collection
    {
        return app(EmbargoService::class)->history($embargoId);
    }

    public function createEmbargo(array $data): int
    {
        $id = app(RightsRecordWriter::class)->createEmbargo($data);
        $this->logEmbargoAction($id, 'created', null, (string) DB::table('embargo')->where('id', $id)->value('status'));

        return $id;
    }

    /** Update only the embargo fields sent; the reason code and the notes stay apart. */
    public function updateEmbargo(int $id, array $data): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (!$embargo) {
            return false;
        }
        app(RightsRecordWriter::class)->updateEmbargo($id, $data);
        $this->logEmbargoAction($id, 'updated', $embargo->status, $embargo->status);

        return true;
    }

    public function liftEmbargo(int $id, ?string $reason = null, ?int $userId = null): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (! $embargo || $embargo->status === 'lifted') {
            return false;   // the first lift's date and reason stay
        }

        DB::table('embargo')->where('id', $id)->update([
            'status' => 'lifted',
            'is_active' => 0,
            'lifted_at' => now(),
            'lifted_by' => $userId ?? auth()->id(),
            'lift_reason' => $reason ?: null,
            'updated_at' => now(),
        ]);

        $this->logEmbargoAction($id, 'lifted', $embargo->status, 'lifted', null, null, $reason, $userId);

        return true;
    }

    public function extendEmbargo(int $id, string $newEndDate, ?string $reason = null, ?int $userId = null): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (! $embargo || $embargo->status === 'lifted') {
            return false;   // a lifted embargo is not brought back by extending it
        }

        $oldEndDate = $embargo->end_date;

        DB::table('embargo')->where('id', $id)->update([
            'end_date' => $newEndDate,
            'status' => 'active',
            'is_active' => 1,
            'is_perpetual' => 0,
            'notification_sent' => 0,
            'updated_at' => now(),
        ]);

        $this->logEmbargoAction($id, 'extended', $embargo->status, 'active', $oldEndDate, $newEndDate, $reason, $userId);

        return true;
    }

    public function processExpiredEmbargoes(): int
    {
        if (!Schema::hasTable('embargo')) {
            return 0;
        }

        $expired = DB::table('embargo')
            ->whereIn('status', ['active', 'pending'])
            ->where('auto_release', 1)
            ->whereNotNull('end_date')
            ->where('end_date', '<', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($expired as $embargo) {
            DB::table('embargo')->where('id', $embargo->id)->update([
                'status' => 'expired',
                'is_active' => 0,
                'updated_at' => now(),
            ]);
            $this->logEmbargoAction($embargo->id, 'auto_released', $embargo->status, 'expired');
            ++$count;
        }

        return $count;
    }

    protected function logEmbargoAction(
        int $embargoId,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $oldEndDate = null,
        ?string $newEndDate = null,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        if (!Schema::hasTable('rights_embargo_log')) {
            return;
        }

        DB::table('rights_embargo_log')->insert([
            'embargo_id' => $embargoId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'old_end_date' => $oldEndDate,
            'new_end_date' => $newEndDate,
            'notes' => $notes,
            'performed_by' => $userId ?? auth()->id(),
            'performed_at' => now(),
        ]);
    }

    // =========================================================================
    // ORPHAN WORKS
    // =========================================================================

    public function orphanWorkQuery(?string $status = 'all'): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('rights_orphan_work as o')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_orphan_work_i18n as oi', 'o.id', $this->culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'o.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'o.object_id')
            ->select([
                'o.*',
                I18nFallback::col('oi', 'notes', 'notes'),
                I18nFallback::col('oi', 'search_summary', 'search_summary'),
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ])
            ->selectSub(DB::table('rights_orphan_search_step')->selectRaw('count(*)')->whereColumn('orphan_work_id', 'o.id'), 'step_count');

        if ($status !== 'all') {
            $query->where('o.status', $status);
        }

        return $query->orderByDesc('o.created_at')->orderByDesc('o.id');
    }

    public function getOrphanWorks(?string $status = 'all'): Collection
    {
        return Schema::hasTable('rights_orphan_work') ? $this->orphanWorkQuery($status)->get() : collect();
    }

    public function getOrphanWork(int $objectId): ?object
    {
        if (!Schema::hasTable('rights_orphan_work')) {
            return null;
        }

        return DB::table('rights_orphan_work as o')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_orphan_work_i18n as oi', 'o.id', $this->culture))
            ->where('o.object_id', $objectId)
            ->select(['o.*', I18nFallback::col('oi', 'notes', 'notes'), I18nFallback::col('oi', 'search_summary', 'search_summary')])
            ->orderByDesc('o.id')
            ->first();
    }

    public function getOrphanWorkById(int $id): ?object
    {
        if (!Schema::hasTable('rights_orphan_work')) {
            return null;
        }

        return DB::table('rights_orphan_work as o')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_orphan_work_i18n as oi', 'o.id', $this->culture))
            ->where('o.id', $id)
            ->select(['o.*', I18nFallback::col('oi', 'notes', 'notes'), I18nFallback::col('oi', 'search_summary', 'search_summary')])
            ->first();
    }

    public function getOrphanWorkSearchSteps(int $orphanWorkId): Collection
    {
        if (!Schema::hasTable('rights_orphan_search_step')) {
            return collect();
        }

        return DB::table('rights_orphan_search_step')
            ->where('orphan_work_id', $orphanWorkId)
            ->orderBy('search_date')
            ->get();
    }

    public function createOrphanWork(array $data): int
    {
        $id = DB::table('rights_orphan_work')->insertGetId([
            'object_id' => $data['object_id'],
            'status' => 'in_progress',
            'work_type' => $data['work_type'],
            'search_started_date' => $data['search_started_date'] ?? now()->toDateString(),
            'search_jurisdiction' => ($data['search_jurisdiction'] ?? null) ?: null,
            'intended_use' => $data['intended_use'] ?? null,
            'proposed_fee' => $data['proposed_fee'] ?? null,
            'contact_response' => $data['contact_response'] ?? null,
            'created_by' => $data['created_by'] ?? auth()->id(),
            'created_at' => now(),
        ]);

        DB::table('rights_orphan_work_i18n')->insert([
            'id' => $id,
            'culture' => $this->culture,
            'notes' => $data['notes'] ?? null,
        ]);

        return $id;
    }

    public function updateOrphanWork(int $id, array $data): bool
    {
        DB::table('rights_orphan_work')->where('id', $id)->update([
            'work_type' => $data['work_type'],
            'search_jurisdiction' => ($data['search_jurisdiction'] ?? null) ?: null,
            'intended_use' => $data['intended_use'] ?? null,
            'proposed_fee' => $data['proposed_fee'] ?? null,
            'updated_at' => now(),
        ] + array_intersect_key($data, ['search_started_date' => 1, 'contact_response' => 1]));

        DB::table('rights_orphan_work_i18n')->updateOrInsert(
            ['id' => $id, 'culture' => $this->culture],
            ['notes' => $data['notes'] ?? null]
        );

        return true;
    }

    public function addOrphanWorkSearchStep(int $orphanWorkId, array $data): int
    {
        return DB::table('rights_orphan_search_step')->insertGetId([
            'orphan_work_id' => $orphanWorkId,
            'source_type' => $data['source_type'],
            'source_name' => $data['source_name'],
            'source_url' => $data['source_url'] ?? null,
            'search_date' => $data['search_date'] ?? now()->toDateString(),
            'search_terms' => $data['search_terms'] ?? null,
            'results_found' => $data['results_found'] ?? 0,
            'results_description' => $data['results_description'] ?? null,
            'performed_by' => $data['performed_by'] ?? auth()->id(),
            'created_at' => now(),
        ]);
    }

    public function completeOrphanWorkSearch(int $id, bool $rightsHolderFound = false): bool
    {
        // Only a search in progress is completed, so its first completion date stays.
        return DB::table('rights_orphan_work')->where('id', $id)->where('status', 'in_progress')->update([
            'status' => $rightsHolderFound ? 'rights_holder_found' : 'completed',
            'search_completed_date' => now()->toDateString(),
            'rights_holder_found' => $rightsHolderFound ? 1 : 0,
            'updated_at' => now(),
        ]) > 0;
    }

    // =========================================================================
    // TK LABELS
    // =========================================================================

    public function getTkLabels(): Collection
    {
        if (!Schema::hasTable('rights_tk_label')) {
            return collect();
        }

        return DB::table('rights_tk_label as tl')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_tk_label_i18n as tli', 'tl.id', $this->culture))
            ->where('tl.is_active', 1)
            ->select(['tl.*', I18nFallback::col('tli', 'name', 'name'), I18nFallback::col('tli', 'description', 'description'), I18nFallback::col('tli', 'usage_protocol', 'usage_protocol')])
            ->orderBy('tl.category')
            ->orderBy('tl.sort_order')
            ->get();
    }





    // =========================================================================
    // TK / BC LABELS  (#1464: icip_tk_label - the table the protocol gate reads)
    // =========================================================================

    /**
     * Labels attached to an object.
     *
     * Repointed from rights_object_tk_label, which TermProtocolService does not
     * read - assignments made there governed nothing. Column names the admin
     * views already use are preserved by aliasing.
     */
    public function getTkLabelsForObject(int $objectId): Collection
    {
        if (! Schema::hasTable('icip_tk_label') || ! Schema::hasTable('icip_tk_label_type')) {
            return collect();
        }

        return DB::table('icip_tk_label as otl')
            ->join('icip_tk_label_type as tl', 'otl.label_type_id', '=', 'tl.id')
            ->where('otl.information_object_id', $objectId)
            ->select([
                'otl.*',
                'otl.information_object_id as object_id',
                'otl.label_type_id as tk_label_id',
                'otl.notes as community_name',
                'tl.code',
                'tl.category',
                'tl.local_contexts_url as uri',
                'tl.name',
                'tl.description',
                'tl.default_access_condition as usage_protocol',
            ])
            ->orderBy('tl.display_order')
            ->get();
    }

    /** Label assignments across all objects, newest first. */
    public function getTkLabelAssignments(): Collection
    {
        if (! Schema::hasTable('icip_tk_label') || ! Schema::hasTable('icip_tk_label_type')) {
            return collect();
        }

        return $this->tkAssignmentQuery()->get();
    }

    public function tkAssignmentQuery(): \Illuminate\Database\Query\Builder
    {
        $culture = $this->culture;

        return DB::table('icip_tk_label as otl')
            ->join('icip_tk_label_type as tl', 'otl.label_type_id', '=', 'tl.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'otl.information_object_id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'otl.information_object_id')
            ->select([
                'otl.*',
                'otl.information_object_id as object_id',
                'otl.label_type_id as tk_label_id',
                'otl.notes as community_name',
                'tl.code',
                'tl.name',
                'tl.category',
                I18nFallback::col('ioi', 'title', 'object_title'),
                'slug.slug as object_slug',
            ])
            ->orderByDesc('otl.created_at')
            ->orderByDesc('otl.id');
    }

    /**
     * Assign a label to an object.
     *
     * $labelId is a LEGACY rights_tk_label id (what the admin pickers still
     * offer). The two vocabularies' id spaces overlap and some codes mean
     * different labels, so it is translated by name - see TkLabelResolver.
     * The free-text community fields the old table carried are folded into
     * `notes`, which is icip_tk_label's equivalent.
     */
    public function assignTkLabel(int $objectId, int $labelId, array $data = []): int
    {
        $typeId = TkLabelResolver::typeIds([$labelId], true)[$labelId] ?? null;
        $attached = $typeId ? TkLabelResolver::add($objectId, [$labelId]) : 0;

        $note = implode(' - ', array_filter([
            $data['community_name'] ?? null,
            $data['community_contact'] ?? null,
            $data['custom_text'] ?? $data['provenance_statement'] ?? null,
            $data['cultural_note'] ?? null,
        ]));
        if ($attached && $note !== '') {
            DB::table('icip_tk_label')->where('information_object_id', $objectId)->where('label_type_id', $typeId)
                ->update(['notes' => $note, 'updated_at' => now()]);
        }

        return $attached;
    }

    /** Remove a label from an object. $labelId is a legacy rights_tk_label id. */
    public function removeTkLabel(int $objectId, int $labelId): bool
    {
        $typeId = TkLabelResolver::typeIds([$labelId])[$labelId] ?? null;

        return $typeId && DB::table('icip_tk_label')
            ->where('information_object_id', $objectId)
            ->where('label_type_id', $typeId)
            ->delete() > 0;
    }

    // =========================================================================
    // TERRITORY RESTRICTIONS
    // =========================================================================

    public function getTerritoriesForRecord(int $recordId): Collection
    {
        if (!Schema::hasTable('rights_territory')) {
            return collect();
        }

        return DB::table('rights_territory')
            ->where('rights_record_id', $recordId)
            ->get();
    }

    // =========================================================================
    // REFERENCE DATA
    // =========================================================================

    public function getRightsStatements(): Collection
    {
        if (!Schema::hasTable('rights_statement')) {
            return collect();
        }

        return DB::table('rights_statement as rs')
            ->tap(fn ($q) => $this->joinStatementNames($q, 'rsi'))
            ->where('rs.is_active', 1)
            ->select(['rs.*', I18nFallback::col('rsi', 'name', 'name'), I18nFallback::col('rsi', 'definition', 'definition'), I18nFallback::col('rsi', 'scope_note', 'scope_note')])
            ->orderBy('rs.sort_order')
            ->get();
    }

    public function getCcLicenses(): Collection
    {
        if (!Schema::hasTable('rights_cc_license')) {
            return collect();
        }

        return DB::table('rights_cc_license as cc')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_cc_license_i18n as cci', 'cc.id', $this->culture))
            ->where('cc.is_active', 1)
            ->select(['cc.*', I18nFallback::col('cci', 'name', 'name'), I18nFallback::col('cci', 'description', 'description'), I18nFallback::col('cci', 'human_readable', 'human_readable')])
            ->orderBy('cc.sort_order')
            ->get();
    }

    /** Rights holder authority records (and donors) for the holder picker. */
    public function getRightsHolderOptions(): Collection
    {
        return DB::table('actor as a')
            ->join('object as o', 'o.id', '=', 'a.id')
            ->whereIn('o.class_name', ['QubitRightsHolder', 'QubitDonor'])
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', $this->culture))
            ->whereNotNull(I18nFallback::col('ai', 'authorized_form_of_name'))
            ->select(['a.id', I18nFallback::col('ai', 'authorized_form_of_name', 'name')])
            ->orderBy(I18nFallback::col('ai', 'authorized_form_of_name'))
            ->limit(1000)
            ->get();
    }

    /** Top-level records for the object pickers. */
    public function topLevelRecords(int $limit = 1000): Collection
    {
        return DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->where('io.parent_id', 1)
            ->select('io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'))
            ->orderBy(I18nFallback::col('ioi', 'title'))
            ->limit($limit)->get();
    }

    /** What both batch screens offer. */
    public function batchFormData(): array
    {
        return [
            'topLevelRecords' => $this->topLevelRecords(),
            'rightsStatements' => $this->getRightsStatements(),
            'ccLicenses' => $this->getCcLicenses(),
            'tkLabels' => $this->getTkLabels(),
            'donors' => $this->getRightsHolderOptions(),
            'formOptions' => $this->getFormOptions(),
        ];
    }

    /**
     * Form options. Every enumerated list comes from the Dropdown Manager
     * (ahg_dropdown).
     */
    public function getFormOptions(): array
    {
        $dd = fn (string $taxonomy, array $fallback = []) => \AhgCore\Support\DropdownOptions::resolve($taxonomy, $fallback);

        return [
            'basis_options' => $dd('rights_basis'),
            'copyright_status_options' => $dd('copyright_status'),
            'act_options' => $dd('act_type'),
            'restriction_options' => $dd('restriction_type'),
            'embargo_type_options' => $dd('embargo_type'),
            'embargo_reason_options' => $dd('embargo_reason'),
            'work_type_options' => $dd('work_type'),
            'search_source_options' => $dd('orphan_search_source', ['other' => 'Other']),
            'embargo_status_options' => \AhgCore\Support\DropdownOptions::known('embargo_status', [
                'active' => 'Active', 'pending' => 'Pending', 'lifted' => 'Lifted', 'expired' => 'Expired',
            ]),
            'orphan_work_status_options' => \AhgCore\Support\DropdownOptions::known('orphan_work_status', [
                'in_progress' => 'In progress', 'completed' => 'Completed', 'rights_holder_found' => 'Rights holder found', 'abandoned' => 'Abandoned',
            ]),
            'rights_holders' => $this->getRightsHolderOptions(),
            'rights_statements' => $this->getRightsStatements(),
            'cc_licenses' => $this->getCcLicenses(),
            'tk_labels' => $this->getTkLabels(),
        ];
    }

    // =========================================================================
    // ACCESS CHECKS
    // =========================================================================

    public function checkAccess(int $objectId, ?int $userId = null): array
    {
        $result = [
            'accessible' => true,
            'restrictions' => [],
            'embargo' => null,
            'rights_statement' => null,
            'cc_license' => null,
            'tk_labels' => [],
        ];

        // Check embargo
        $embargo = $this->getEmbargo($objectId);
        if ($embargo) {
            $result['accessible'] = false;
            $result['embargo'] = $embargo;
            $result['restrictions'][] = [
                'type' => 'embargo',
                'reason' => $embargo->reason ?? null,
                'until' => $embargo->end_date ?? null,
            ];
        }

        // Check rights records
        $rights = $this->getRightsForObject($objectId);
        foreach ($rights as $right) {
            if ($right->rights_statement_code ?? null) {
                $result['rights_statement'] = [
                    'code' => $right->rights_statement_code,
                    'name' => $right->rights_statement_name,
                    'uri' => $right->rights_statement_uri,
                ];
            }
            if ($right->cc_license_code ?? null) {
                $result['cc_license'] = [
                    'code' => $right->cc_license_code,
                    'name' => $right->cc_license_name,
                    'uri' => $right->cc_license_uri,
                    'badge_url' => $right->cc_badge_url,
                ];
            }
        }

        $result['tk_labels'] = $this->getTkLabelsForObject($objectId)->toArray();

        return $result;
    }

    // =========================================================================
    // STATISTICS
    // =========================================================================

    public function getStatistics(): array
    {
        $stats = [
            'objects_with_rights' => 0,
            'total_rights_records' => Schema::hasTable('rights_record')
                ? DB::table('rights_record')->count() : 0,
            'by_basis' => [],
            'active_embargoes' => 0,
            'expiring_soon' => 0,
            'orphan_works_in_progress' => 0,
            'orphan_works' => 0,
            'tk_label_assignments' => 0,
            'by_rights_statement' => [],
            'by_cc_license' => [],
        ];

        if (Schema::hasTable('rights_record')) {
            $stats['by_basis'] = DB::table('rights_record')
                ->selectRaw('basis, COUNT(*) as count')
                ->groupBy('basis')
                ->pluck('count', 'basis')
                ->toArray();

            $stats['by_rights_statement'] = DB::table('rights_record as r')
                ->join('rights_statement as rs', 'r.rights_statement_id', '=', 'rs.id')
                ->selectRaw('rs.code, COUNT(*) as count')
                ->groupBy('rs.code')
                ->pluck('count', 'code')
                ->toArray();

            $stats['by_cc_license'] = DB::table('rights_record as r')
                ->join('rights_cc_license as cc', 'r.cc_license_id', '=', 'cc.id')
                ->selectRaw('cc.code, COUNT(*) as count')
                ->groupBy('cc.code')
                ->pluck('count', 'code')
                ->toArray();
        }

        if (Schema::hasTable('embargo')) {
            $stats['active_embargoes'] = $this->embargoQuery('active')->count();
            $stats['expiring_soon'] = $this->getExpiringEmbargoes(30)->count();
        }

        if (Schema::hasTable('icip_tk_label')) {
            $stats['tk_label_assignments'] = DB::table('icip_tk_label')->count();
        }

        // Coverage: records with a rights record here or a PREMIS right
        // (relation type 168, written in either direction by older screens).
        $with = Schema::hasTable('rights_record') ? DB::table('rights_record')->distinct()->pluck('object_id')->all() : [];
        $stats['objects_with_rights'] = count($with);
        $premis = DB::table('relation')->join('rights', fn ($j) => $j->on('rights.id', '=', 'relation.subject_id')->orOn('rights.id', '=', 'relation.object_id'))
            ->where('relation.type_id', 168)->distinct()
            ->selectRaw('case when rights.id = relation.subject_id then relation.object_id else relation.subject_id end as io')->pluck('io')->all();
        $stats['total_objects'] = DB::table('information_object')->where('id', '!=', 1)->count();
        $stats['objects_with_any_rights'] = DB::table('information_object')->whereIn('id', array_unique(array_merge($with, $premis)))->count();
        $stats['objects_without_rights'] = $stats['total_objects'] - $stats['objects_with_any_rights'];

        if (Schema::hasTable('rights_orphan_work')) {
            $stats['orphan_works_in_progress'] = DB::table('rights_orphan_work')
                ->where('status', 'in_progress')->count();
            $stats['orphan_works'] = DB::table('rights_orphan_work')->count();
        }

        return $stats;
    }

    // =========================================================================
    // REPORT DATA
    // =========================================================================

    public function getReportData(string $type): mixed
    {
        switch ($type) {
            case 'embargoes':
                return $this->getActiveEmbargoes('all');

            case 'orphan_works':
                return $this->getOrphanWorks('all');

            case 'tk_labels':
                return $this->getTkLabelAssignments();

            default:
                return $this->getStatistics() + ['by_rights_holder' => $this->recordsByHolder()];
        }
    }

    /** Rights records per holder: the linked person or the typed name. */
    private function recordsByHolder(): array
    {
        return DB::table('rights_record as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'r.copyright_holder_actor_id', $this->culture))
            ->select(DB::raw('COALESCE('.I18nFallback::sql('ai', 'authorized_form_of_name').", NULLIF(r.copyright_holder, '')) as holder"), DB::raw('count(*) as n'))
            ->groupBy('holder')->havingNotNull('holder')->orderByDesc('n')->limit(50)->pluck('n', 'holder')->all();
    }

    /**
     * The report as headings and rows, the same on screen and in the CSV.
     * Each row carries the record's slug beside its cells.
     *
     * @return array{headings: array<int,string>, rows: array<int, array{slug:?string, cells:array<int,string>}>}
     */
    public function reportTable(string $type, Collection $data): array
    {
        $opts = $this->getFormOptions();
        $label = fn (string $list, $code) => (string) ($opts[$list][$code] ?? ucfirst(str_replace('_', ' ', (string) $code)));
        $title = fn ($r) => (string) ($r->object_title ?: 'ID: '.$r->object_id);

        [$headings, $cells] = match ($type) {
            'embargoes' => [
                [__('Object'), __('Type'), __('Reason'), __('Start Date'), __('End Date'), __('Status')],
                fn ($r) => [$title($r), $label('embargo_type_options', $r->embargo_type), $label('embargo_reason_options', $r->reason),
                    $r->start_date, $r->end_date ?: __('Indefinite'), $label('embargo_status_options', $r->status)],
            ],
            'orphan_works' => [
                [__('Object'), __('Work Type'), __('Status'), __('Started'), __('Completed'), __('Jurisdiction'), __('Search Steps')],
                fn ($r) => [$title($r), $label('work_type_options', $r->work_type), $label('orphan_work_status_options', $r->status),
                    $r->search_started_date, $r->search_completed_date, $r->search_jurisdiction, (string) $r->step_count],
            ],
            default => [
                [__('Object'), __('Label Code'), __('Label Name'), __('Community and notes'), __('Applied by'), __('Assigned')],
                fn ($r) => [$title($r), $r->code, $r->name, $r->community_name, ucfirst((string) $r->applied_by), substr((string) $r->created_at, 0, 10)],
            ],
        };

        return ['headings' => $headings, 'rows' => $data->map(fn ($r) => [
            'slug' => $r->slug ?? $r->object_slug ?? null,
            'cells' => array_map('strval', $cells($r)),
        ])->all()];
    }

    // =========================================================================
    // RECORD RIGHTS PAGES (/rights/extended, /rights/manage, /rights/export)
    // Moved from ahg-information-object-manage, which kept its own copy of this
    // service. Shapes are the ones those pages and the record page read.
    // =========================================================================

    /**
     * PREMIS rights for a record via the relation table (type_id=168):
     * subject_id = information_object.id, object_id = rights.id.
     */
    public function getPremisRightsForObject(int $objectId, ?string $culture = null): Collection
    {
        $culture = $culture ?? $this->culture;

        try {
            return DB::table('relation as r')
                ->join('rights', 'rights.id', '=', 'r.object_id')
                ->tap(fn ($q) => I18nFallback::join($q, 'rights_i18n as ri', 'rights.id', $culture))
                ->where('r.subject_id', $objectId)
                ->where('r.type_id', 168)
                ->select([
                    'rights.id',
                    'rights.start_date',
                    'rights.end_date',
                    'rights.basis_id',
                    'rights.rights_holder_id',
                    'rights.copyright_status_id',
                    'rights.copyright_status_date',
                    'rights.copyright_jurisdiction',
                    'rights.statute_determination_date',
                    'rights.statute_citation_id',
                    'rights.source_culture',
                    I18nFallback::col('ri', 'rights_note', 'rights_note'),
                    I18nFallback::col('ri', 'copyright_note', 'copyright_note'),
                    I18nFallback::col('ri', 'identifier_value', 'identifier_value'),
                    I18nFallback::col('ri', 'identifier_type', 'identifier_type'),
                    I18nFallback::col('ri', 'identifier_role', 'identifier_role'),
                    I18nFallback::col('ri', 'license_terms', 'license_terms'),
                    I18nFallback::col('ri', 'license_note', 'license_note'),
                    I18nFallback::col('ri', 'statute_jurisdiction', 'statute_jurisdiction'),
                    I18nFallback::col('ri', 'statute_note', 'statute_note'),
                ])
                ->get()
                ->map(function ($right) {
                    // Resolve term names for basis and copyright status
                    if ($right->basis_id) {
                        $right->basis_name = $this->getTermName($right->basis_id, $this->culture);
                    }
                    if ($right->copyright_status_id) {
                        $right->copyright_status_name = $this->getTermName($right->copyright_status_id, $this->culture);
                    }
                    if ($right->rights_holder_id) {
                        $right->rights_holder_name = $this->getRightsHolderName($right->rights_holder_id);
                    }
                    return $right;
                });
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Get extended rights for an object.
     * Reads rights_record (#1464), joining rights_record_i18n and aliasing
     * columns back to the extended_rights names callers still use.
     */
    public function getExtendedRights(int $objectId): Collection
    {
        try {
            // #1464: rights_record is the authoritative store. Columns are
            // aliased back to the extended_rights names so the ~160 downstream
            // references in blades, forms and controllers keep working.
            return DB::table('rights_record as er')
                ->tap(fn ($q) => I18nFallback::join($q, 'rights_record_i18n as eri', 'er.id', $this->culture))
                ->leftJoin('rights_statement as rs', 'er.rights_statement_id', '=', 'rs.id')
                ->tap(fn ($q) => $this->joinStatementNames($q, 'rs_i18n'))
                ->leftJoin('rights_cc_license as cc', 'er.cc_license_id', '=', 'cc.id')
                ->where('er.object_id', $objectId)
                ->select([
                    'er.*',
                    'er.cc_license_id as creative_commons_license_id',
                    'er.copyright_holder as rights_holder',
                    'er.start_date as rights_date',
                    'er.end_date as expiry_date',
                    'er.copyright_note as copyright_notice',
                    I18nFallback::col('eri', 'rights_note', 'rights_note'),
                    I18nFallback::col('eri', 'restriction_note', 'usage_conditions'),
                    'rs.code as rights_statement_code',
                    'rs.uri as rights_statement_uri',
                    DB::raw("COALESCE(rs.icon_filename, '') as rights_statement_icon"),
                    I18nFallback::col('rs_i18n', 'name', 'rights_statement_name'),
                    I18nFallback::col('rs_i18n', 'definition', 'rights_statement_definition'),
                    'cc.code as cc_license_code',
                    'cc.uri as cc_license_uri',
                ])
                ->orderByDesc('er.is_primary')
                ->orderByDesc('er.created_at')
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Get TK labels assigned to an extended rights record.
     */
    public function getTkLabelsForRights(int $extendedRightsId): Collection
    {
        try {
            // #1464: TK/BC assignments live in icip_tk_label keyed by OBJECT,
            // which is what TermProtocolService enforces against. The argument
            // is now a rights_record id, so resolve its object first.
            $objectId = DB::table('rights_record')->where('id', $extendedRightsId)->value('object_id');
            if (! $objectId) {
                return collect();
            }

            // `id` is the rights_tk_label id the rights forms tick (the ICIP
            // type id is `type_id`); the short form on the record page reopens
            // its checkboxes from it.
            $legacy = array_flip(TkLabelResolver::typeIds(DB::table('rights_tk_label')->pluck('id')->all()));

            return DB::table('icip_tk_label as il')
                ->join('icip_tk_label_type as tkl', 'il.label_type_id', '=', 'tkl.id')
                ->where('il.information_object_id', $objectId)
                ->select(['tkl.*'])
                ->get()
                ->each(function ($r) use ($legacy) {
                    $r->type_id = $r->id;
                    $r->id = $legacy[$r->id] ?? null;
                });
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Create an extended right for an object (the record page's short form and
     * the manage form). Same write path as the full editor.
     */
    public function saveExtendedRight(int $objectId, array $data, ?int $userId = null): int
    {
        return app(RightsRecordWriter::class)->save(['object_id' => $objectId, 'is_primary' => 1] + $data, $userId);
    }

    /**
     * Update an existing extended right. Only the fields in $data are written;
     * the basis changes only when a basis is sent.
     */
    public function updateExtendedRight(int $rightsId, array $data, ?int $userId = null): void
    {
        app(RightsRecordWriter::class)->save(['id' => $rightsId] + $data, $userId);
    }

    /**
     * Delete an extended right with its notes and grants.
     */
    public function deleteExtendedRight(int $rightsId): void
    {
        // TK/BC labels are deliberately NOT deleted here. In the ICIP model they
        // are attached to the OBJECT, not to a rights record, and they carry a
        // community's own assertion of authority. Deleting a rights record must
        // not strip that - especially as an object can hold more than one
        // record, so the labels may not even relate to the one being removed.
        $this->deleteRightsRecord($rightsId);
    }

    /**
     * Get all active Creative Commons licenses.
     */
    public function getCreativeCommonsLicenses(): Collection
    {
        try {
            return DB::table('rights_cc_license')
                ->where('is_active', 1)
                ->select('id', 'code', 'uri')
                ->orderBy('sort_order')
                ->get()
                ->map(function ($item) {
                    $item->name = 'CC ' . strtoupper($item->code);
                    return $item;
                });
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Get donors/actors for rights holder selection.
     */
    public function getDonors(int $limit = 200): Collection
    {
        try {
            return DB::table('actor as a')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', $this->culture))
                ->select(['a.id', I18nFallback::col('ai', 'authorized_form_of_name', 'name')])
                ->whereNotNull(I18nFallback::col('ai', 'authorized_form_of_name'))
                ->orderBy(I18nFallback::col('ai', 'authorized_form_of_name'))
                ->limit($limit)
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Get taxonomy terms by taxonomy_id for form dropdowns.
     */
    public function getTermsByTaxonomy(int $taxonomyId): Collection
    {
        return DB::table('term as t')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $this->culture, required: true))
            ->where('t.taxonomy_id', $taxonomyId)
            ->select('t.id', I18nFallback::col('ti', 'name', 'name'))
            ->orderBy(I18nFallback::col('ti', 'name'))
            ->get();
    }

    /**
     * Get granted rights for a given rights record.
     */
    public function getGrantedRights(int $rightsId): Collection
    {
        return DB::table('granted_right')
            ->where('rights_id', $rightsId)
            ->orderBy('serial_number')
            ->get()
            ->map(function ($gr) {
                if ($gr->act_id) {
                    $gr->act_name = $this->getTermName($gr->act_id, $this->culture);
                }
                return $gr;
            });
    }

    /**
     * Create a PREMIS rights record with relation to an IO.
     * Inserts: object (QubitRights) -> rights -> rights_i18n -> object (QubitRelation) -> relation
     */
    public function createPremisRight(int $ioId, array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $culture = $this->culture;

        // Create object row for rights
        $rightsObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitRights',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        // Insert rights record
        DB::table('rights')->insert([
            'id'                        => $rightsObjectId,
            'start_date'                => $data['start_date'] ?? null,
            'end_date'                  => $data['end_date'] ?? null,
            'basis_id'                  => $data['basis_id'] ?? null,
            'rights_holder_id'          => $data['rights_holder_id'] ?? null,
            'copyright_status_id'       => $data['copyright_status_id'] ?? null,
            'copyright_status_date'     => $data['copyright_status_date'] ?? null,
            'copyright_jurisdiction'    => $data['copyright_jurisdiction'] ?? null,
            'statute_determination_date'=> $data['statute_determination_date'] ?? null,
            'statute_citation_id'       => $data['statute_citation_id'] ?? null,
            'source_culture'            => $culture,
        ]);

        // Insert rights_i18n
        DB::table('rights_i18n')->insert([
            'id'                 => $rightsObjectId,
            'culture'            => $culture,
            'rights_note'        => $data['rights_note'] ?? null,
            'copyright_note'     => $data['copyright_note'] ?? null,
            'identifier_value'   => $data['identifier_value'] ?? null,
            'identifier_type'    => $data['identifier_type'] ?? null,
            'identifier_role'    => $data['identifier_role'] ?? null,
            'license_terms'      => $data['license_terms'] ?? null,
            'license_note'       => $data['license_note'] ?? null,
            'statute_jurisdiction'=> $data['statute_jurisdiction'] ?? null,
            'statute_note'       => $data['statute_note'] ?? null,
        ]);

        // Create object row for relation
        $relationObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitRelation',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        // Create relation linking IO (subject) -> rights (object), type_id=168
        DB::table('relation')->insert([
            'id'             => $relationObjectId,
            'subject_id'     => $ioId,
            'object_id'      => $rightsObjectId,
            'type_id'        => 168,
            'source_culture' => $culture,
        ]);

        return $rightsObjectId;
    }

    /**
     * Update an existing PREMIS rights record.
     */
    public function updatePremisRight(int $rightsId, array $data): void
    {
        $now = date('Y-m-d H:i:s');
        $culture = $this->culture;

        DB::table('rights')->where('id', $rightsId)->update([
            'start_date'                => $data['start_date'] ?? null,
            'end_date'                  => $data['end_date'] ?? null,
            'basis_id'                  => $data['basis_id'] ?? null,
            'rights_holder_id'          => $data['rights_holder_id'] ?? null,
            'copyright_status_id'       => $data['copyright_status_id'] ?? null,
            'copyright_status_date'     => $data['copyright_status_date'] ?? null,
            'copyright_jurisdiction'    => $data['copyright_jurisdiction'] ?? null,
            'statute_determination_date'=> $data['statute_determination_date'] ?? null,
            'statute_citation_id'       => $data['statute_citation_id'] ?? null,
        ]);

        // Upsert rights_i18n
        $i18nExists = DB::table('rights_i18n')
            ->where('id', $rightsId)
            ->where('culture', $culture)
            ->exists();

        $i18nData = [
            'rights_note'        => $data['rights_note'] ?? null,
            'copyright_note'     => $data['copyright_note'] ?? null,
            'identifier_value'   => $data['identifier_value'] ?? null,
            'identifier_type'    => $data['identifier_type'] ?? null,
            'identifier_role'    => $data['identifier_role'] ?? null,
            'license_terms'      => $data['license_terms'] ?? null,
            'license_note'       => $data['license_note'] ?? null,
            'statute_jurisdiction'=> $data['statute_jurisdiction'] ?? null,
            'statute_note'       => $data['statute_note'] ?? null,
        ];

        if ($i18nExists) {
            DB::table('rights_i18n')
                ->where('id', $rightsId)
                ->where('culture', $culture)
                ->update($i18nData);
        } else {
            DB::table('rights_i18n')->insert(array_merge([
                'id'      => $rightsId,
                'culture' => $culture,
            ], $i18nData));
        }

        DB::table('object')->where('id', $rightsId)->update(['updated_at' => $now]);
    }

    /**
     * Save granted rights for a PREMIS rights record (replace all).
     */
    public function saveGrantedRights(int $rightsId, array $grantedRows): void
    {
        // Delete existing granted rights
        DB::table('granted_right')->where('rights_id', $rightsId)->delete();

        foreach ($grantedRows as $index => $row) {
            if (empty($row['act_id'])) {
                continue;
            }
            DB::table('granted_right')->insert([
                'rights_id'     => $rightsId,
                'act_id'        => (int) $row['act_id'],
                'restriction'   => (int) ($row['restriction'] ?? 1),
                'start_date'    => $row['start_date'] ?? null,
                'end_date'      => $row['end_date'] ?? null,
                'notes'         => $row['notes'] ?? null,
                'serial_number' => $index,
            ]);
        }
    }

    /**
     * Build a JSON-LD rights object for an IO.
     */
    public function exportJsonLd(int $objectId, ?string $culture = null): array
    {
        $culture = $culture ?? $this->culture;

        // Get standard rights via relation
        $standardRights = $this->getPremisRightsForObject($objectId, $culture);

        // Get extended rights
        $extendedRights = $this->getExtendedRights($objectId);

        // Get active embargo
        $embargo = app(EmbargoService::class)->getActiveEmbargo($objectId);

        $fallback = (string) config('app.fallback_locale', 'en');

        // Get IO metadata
        $io = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('i18n.id', '=', 'io.id')->where('i18n.culture', $culture);
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) use ($fallback) {
                $j->on('i18n_fb.id', '=', 'io.id')->where('i18n_fb.culture', $fallback);
            })
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $objectId)
            ->select(
                'io.id',
                'io.identifier',
                DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'),
                's.slug'
            )
            ->first();

        $siteUrl = rtrim(config('app.url', ''), '/');

        $jsonLd = [
            '@context' => [
                '@vocab'  => 'http://schema.org/',
                'dcterms' => 'http://purl.org/dc/terms/',
                'edm'     => 'http://www.europeana.eu/schemas/edm/',
                'cc'      => 'http://creativecommons.org/ns#',
                'rs'      => 'http://rightsstatements.org/vocab/',
            ],
            '@type'      => 'ArchiveComponent',
            '@id'        => $siteUrl . '/' . ($io->slug ?? ''),
            'identifier' => $io->identifier ?? null,
            'name'       => $io->title ?? null,
        ];

        // Standard rights
        if ($standardRights->isNotEmpty()) {
            $jsonLd['rights'] = $standardRights->map(function ($r) {
                return [
                    '@type'       => 'PropertyValue',
                    'propertyID'  => 'rights',
                    'value'       => $r->rights_note ?? '',
                    'description' => $r->copyright_note ?? '',
                    'startDate'   => $r->start_date,
                    'endDate'     => $r->end_date,
                ];
            })->values()->toArray();
        }

        // Extended rights - rights statement
        $primary = $extendedRights->firstWhere('is_primary', 1);
        if ($primary && !empty($primary->rights_statement_uri)) {
            $jsonLd['dcterms:rights'] = [
                '@id'   => $primary->rights_statement_uri,
                '@type' => 'dcterms:RightsStatement',
                'name'  => $primary->rights_statement_name ?? $primary->rights_statement_code ?? null,
            ];
        }

        // Extended rights - CC license
        if ($primary && !empty($primary->cc_license_uri)) {
            $jsonLd['cc:license'] = [
                '@id'   => $primary->cc_license_uri,
                '@type' => 'cc:License',
                'name'  => $primary->cc_license_code ?? null,
            ];
        }

        // Embargo info
        if ($embargo) {
            $jsonLd['accessRestriction'] = [
                '@type'     => 'PropertyValue',
                'propertyID'=> 'embargo',
                'value'     => $embargo->embargo_type,
                'startDate' => $embargo->start_date,
                'endDate'   => $embargo->end_date,
                'status'    => $embargo->status,
            ];
        }

        return $jsonLd;
    }

    /**
     * Resolve a single term name by ID.
     */
    protected function getTermName(int $termId, ?string $culture = null): ?string
    {
        $culture = $culture ?? $this->culture;

        return I18nFallback::value('term_i18n', $termId, 'name', $culture);
    }

    /**
     * Resolve rights holder name from actor_i18n.
     */
    protected function getRightsHolderName(int $actorId): ?string
    {
        return I18nFallback::value('actor_i18n', $actorId, 'authorized_form_of_name', $this->culture);
    }
}
