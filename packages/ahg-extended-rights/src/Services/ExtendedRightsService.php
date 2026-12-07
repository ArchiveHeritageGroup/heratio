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
            ->leftJoin('rights_statement_i18n as rsi', function ($join) {
                $join->on('rs.id', '=', 'rsi.rights_statement_id')
                    ->where('rsi.culture', '=', $this->culture);
            })
            ->leftJoin('rights_cc_license as cc', 'r.cc_license_id', '=', 'cc.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'rights_cc_license_i18n as cci', 'cc.id', $this->culture))
            ->where('r.object_id', $objectId)
            ->select([
                'r.*',
                I18nFallback::col('ri', 'rights_note', 'rights_note'),
                I18nFallback::col('ri', 'restriction_note', 'restriction_note'),
                'rs.code as rights_statement_code',
                'rs.uri as rights_statement_uri',
                'rsi.name as rights_statement_name',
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
     * Save (create or update) a rights record
     */
    public function saveRightsRecord(array $data): int
    {
        $id = $data['id'] ?? null;

        $recordData = [
            'object_id' => $data['object_id'],
            'basis' => $data['basis'] ?? 'copyright',
            'rights_statement_id' => $data['rights_statement_id'] ?? null,
            'cc_license_id' => $data['cc_license_id'] ?? null,
            'copyright_status' => $data['copyright_status'] ?? null,
            'copyright_holder' => $data['copyright_holder'] ?? null,
            'copyright_jurisdiction' => $data['copyright_jurisdiction'] ?? null,
            'copyright_determination_date' => $data['copyright_status_date'] ?? null,
            'copyright_note' => $data['copyright_note'] ?? null,
            'copyright_expiry_date' => $data['copyright_expiry_date'] ?? null,
            'license_type' => $data['license_type'] ?? null,
            'license_identifier' => $data['license_identifier'] ?? null,
            'license_terms' => $data['license_terms'] ?? null,
            'license_url' => $data['license_url'] ?? null,
            'license_note' => $data['license_note'] ?? null,
            'statute_jurisdiction' => $data['statute_jurisdiction'] ?? null,
            'statute_citation' => $data['statute_citation'] ?? null,
            'statute_determination_date' => $data['statute_determination_date'] ?? null,
            'statute_note' => $data['statute_note'] ?? null,
            'donor_name' => $data['donor_name'] ?? null,
            'policy_identifier' => $data['policy_identifier'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'end_date_open' => $data['end_date_open'] ?? 0,
            'rights_holder_name' => $data['rights_holder_name'] ?? null,
        ];

        $isCreate = !$id;
        $beforeSnapshot = !$isCreate ? (array) (DB::table('rights_record')->where('id', $id)->first() ?? []) : [];
        if ($id) {
            $recordData['updated_at'] = now();
            DB::table('rights_record')->where('id', $id)->update($recordData);
        } else {
            $recordData['created_by'] = $data['created_by'] ?? auth()->id();
            $recordData['created_at'] = now();
            $id = DB::table('rights_record')->insertGetId($recordData);
        }

        // Update i18n
        DB::table('rights_record_i18n')->updateOrInsert(
            ['id' => $id, 'culture' => $this->culture],
            [
                'rights_note' => $data['rights_note'] ?? null,
                'restriction_note' => $data['restriction_note'] ?? null,
            ]
        );

        // Handle granted rights
        if (isset($data['granted_rights'])) {
            // Remove existing grants
            DB::table('rights_grant')->where('rights_record_id', $id)->delete();

            foreach ($data['granted_rights'] as $grant) {
                if (!empty($grant['act'])) {
                    $this->createGrant($id, $grant);
                }
            }
        }

        $afterSnapshot = (array) (DB::table('rights_record')->where('id', $id)->first() ?? []);
        unset($afterSnapshot['id'], $afterSnapshot['created_at'], $afterSnapshot['updated_at'], $afterSnapshot['created_by']);
        unset($beforeSnapshot['id'], $beforeSnapshot['created_at'], $beforeSnapshot['updated_at'], $beforeSnapshot['created_by']);
        if ($isCreate) {
            \AhgCore\Support\AuditLog::captureCreate((int) $id, 'rights_record', $afterSnapshot);
        } else {
            \AhgCore\Support\AuditLog::captureEdit((int) $id, 'rights_record', $beforeSnapshot, $afterSnapshot);
        }

        return $id;
    }

    /**
     * Delete rights record
     */
    public function deleteRightsRecord(int $id): bool
    {
        $snapshot = (array) (DB::table('rights_record')->where('id', $id)->first() ?? []);
        unset($snapshot['id'], $snapshot['created_at'], $snapshot['updated_at'], $snapshot['created_by']);
        \AhgCore\Support\AuditLog::captureDelete($id, 'rights_record', $snapshot);

        DB::table('rights_grant')->where('rights_record_id', $id)->delete();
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

    public function getEmbargo(int $objectId): ?object
    {
        if (!Schema::hasTable('embargo')) {
            return null;
        }

        return DB::table('embargo as e')
            ->where('e.object_id', $objectId)
            ->where('e.status', 'active')
            ->select(['e.*', 'e.reason as reason_note', 'e.notes as internal_note'])
            ->first();
    }

    public function getActiveEmbargoes(?string $status = 'active'): Collection
    {
        if (!Schema::hasTable('embargo')) {
            return collect();
        }

        $query = DB::table('embargo as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->select([
                'e.*',
                'e.reason as reason_note',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ]);

        // 'active' means in force today, by the shared rule (heratio#1588).
        if ($status === 'active') {
            \AhgCore\Support\EmbargoScope::current($query, 'e');
        } elseif ($status !== 'all') {
            $query->where('e.status', $status);
        }

        return $query->orderBy('e.end_date')->limit(100)->get();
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
            ->get();
    }

    public function getEmbargoesForReview(): Collection
    {
        if (!Schema::hasTable('embargo')) {
            return collect();
        }

        return DB::table('embargo as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->where('e.status', 'active')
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
            ->select(['e.*', 'e.reason as reason_note', 'e.notes as internal_note'])
            ->first();
    }

    public function getEmbargoLog(int $embargoId): Collection
    {
        if (!Schema::hasTable('rights_embargo_log')) {
            return collect();
        }

        return DB::table('rights_embargo_log')
            ->where('embargo_id', $embargoId)
            ->orderBy('performed_at', 'desc')
            ->get();
    }

    public function createEmbargo(array $data): int
    {
        $id = DB::table('embargo')->insertGetId([
            'object_id' => $data['object_id'],
            'embargo_type' => $data['embargo_type'] ?? 'full',
            'reason' => $data['reason'],
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'end_date' => $data['end_date'] ?? null,
            'auto_release' => $data['auto_release'] ?? 1,
            'review_date' => $data['review_date'] ?? null,
            'review_interval_months' => $data['review_interval_months'] ?? 12,
            'notify_days_before' => $data['notify_days_before'] ?? 30,
            'notify_emails' => json_encode(array_filter(
                array_map('trim', explode(',', $data['notify_emails'] ?? ''))
            )),
            'status' => 'active',
            'is_active' => 1,
            // #1464: embargo carries these directly; rights_embargo_i18n has no
            // counterpart and is no longer written.
            'reason' => $data['reason_note'] ?? null,
            'notes' => $data['internal_note'] ?? null,
            'created_by' => $data['created_by'] ?? auth()->id(),
            'created_at' => now(),
        ]);

        $this->logEmbargoAction($id, 'created', null, 'active');

        return $id;
    }

    public function updateEmbargo(int $id, array $data): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (!$embargo) {
            return false;
        }

        DB::table('embargo')->where('id', $id)->update([
            'embargo_type' => $data['embargo_type'],
            'reason' => $data['reason'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'auto_release' => $data['auto_release'] ?? 0,
            'review_date' => $data['review_date'] ?? null,
            'review_interval_months' => $data['review_interval_months'] ?? 12,
            'notify_days_before' => $data['notify_days_before'] ?? 30,
            'notify_emails' => json_encode(array_filter(
                array_map('trim', explode(',', $data['notify_emails'] ?? ''))
            )),
            'reason' => $data['reason_note'] ?? null,
            'notes' => $data['internal_note'] ?? null,
            'updated_at' => now(),
        ]);

        $this->logEmbargoAction($id, 'updated', $embargo->status, $embargo->status);

        return true;
    }

    public function liftEmbargo(int $id, ?string $reason = null, ?int $userId = null): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (!$embargo) {
            return false;
        }

        DB::table('embargo')->where('id', $id)->update([
            'status' => 'lifted',
            'is_active' => 0,
            'lifted_at' => now(),
            'lifted_by' => $userId ?? auth()->id(),
            'lift_reason' => $reason,
            'updated_at' => now(),
        ]);

        $this->logEmbargoAction($id, 'lifted', $embargo->status, 'lifted', null, null, $reason, $userId);

        return true;
    }

    public function extendEmbargo(int $id, string $newEndDate, ?string $reason = null, ?int $userId = null): bool
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        if (!$embargo) {
            return false;
        }

        $oldEndDate = $embargo->end_date;

        DB::table('embargo')->where('id', $id)->update([
            'end_date' => $newEndDate,
            'status' => 'active',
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
            ->where('status', 'active')
            ->where('auto_release', 1)
            ->whereNotNull('end_date')
            ->where('end_date', '<', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($expired as $embargo) {
            DB::table('embargo')->where('id', $embargo->id)->update([
                'status' => 'expired',
                'updated_at' => now(),
            ]);
            $this->logEmbargoAction($embargo->id, 'auto_released', 'active', 'expired');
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

    public function getOrphanWorks(?string $status = 'all'): Collection
    {
        if (!Schema::hasTable('rights_orphan_work')) {
            return collect();
        }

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
            ]);

        if ($status !== 'all') {
            $query->where('o.status', $status);
        }

        return $query->orderBy('o.created_at', 'desc')->limit(100)->get();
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
            'search_jurisdiction' => $data['search_jurisdiction'] ?? 'ZA',
            'intended_use' => $data['intended_use'] ?? null,
            'proposed_fee' => $data['proposed_fee'] ?? null,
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
            'search_jurisdiction' => $data['search_jurisdiction'] ?? 'ZA',
            'intended_use' => $data['intended_use'] ?? null,
            'proposed_fee' => $data['proposed_fee'] ?? null,
            'updated_at' => now(),
        ]);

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
        return DB::table('rights_orphan_work')->where('id', $id)->update([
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

    /** Recent assignments across all objects, for the admin listing. */
    public function getTkLabelAssignments(): Collection
    {
        if (! Schema::hasTable('icip_tk_label') || ! Schema::hasTable('icip_tk_label_type')) {
            return collect();
        }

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
            ->limit(100)
            ->get();
    }

    /**
     * Assign a label to an object.
     *
     * $labelId is a LEGACY rights_tk_label id (what the admin pickers still
     * offer). The two vocabularies' id spaces overlap, so it is translated by
     * code rather than trusted as an ICIP id - see IcipLabelAssignmentService.
     * The free-text community fields the old table carried are folded into
     * `notes`, which is icip_tk_label's equivalent.
     */
    public function assignTkLabel(int $objectId, int $labelId, array $data = []): int
    {
        $attached = \AhgCore\Services\IcipLabelAssignmentService::applyLegacyIds($objectId, [$labelId]);

        $note = implode(' - ', array_filter([
            $data['community_name'] ?? null,
            $data['community_contact'] ?? null,
            $data['custom_text'] ?? $data['provenance_statement'] ?? null,
            $data['cultural_note'] ?? null,
        ]));

        if ($attached && $note !== '') {
            $typeId = DB::table('rights_tk_label')->where('id', $labelId)->value('code');
            $typeId = $typeId
                ? DB::table('icip_tk_label_type')->where('code', strtolower(str_replace('-', '_', $typeId)))->value('id')
                : null;
            if ($typeId) {
                DB::table('icip_tk_label')
                    ->where('information_object_id', $objectId)
                    ->where('label_type_id', $typeId)
                    ->update(['notes' => $note, 'updated_at' => now()]);
            }
        }

        return $attached;
    }

    /** Remove a label from an object. $labelId is a legacy rights_tk_label id. */
    public function removeTkLabel(int $objectId, int $labelId): bool
    {
        $code = DB::table('rights_tk_label')->where('id', $labelId)->value('code');
        $typeId = $code
            ? DB::table('icip_tk_label_type')->where('code', strtolower(str_replace('-', '_', $code)))->value('id')
            : $labelId;

        return DB::table('icip_tk_label')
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
            ->leftJoin('rights_statement_i18n as rsi', function ($join) {
                $join->on('rs.id', '=', 'rsi.rights_statement_id')
                    ->where('rsi.culture', '=', $this->culture);
            })
            ->where('rs.is_active', 1)
            ->select(['rs.*', 'rsi.name', 'rsi.definition', 'rsi.scope_note'])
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

    public function getFormOptions(): array
    {
        return [
            'basis_options' => [
                'copyright' => 'Copyright',
                'license' => 'License',
                'statute' => 'Statute',
                'donor' => 'Donor',
                'policy' => 'Policy',
                'other' => 'Other',
            ],
            'copyright_status_options' => [
                'copyrighted' => 'Copyrighted',
                'public_domain' => 'Public Domain',
                'unknown' => 'Unknown',
            ],
            'act_options' => [
                'render' => 'Render',
                'disseminate' => 'Disseminate',
                'replicate' => 'Replicate',
                'migrate' => 'Migrate',
                'modify' => 'Modify',
                'delete' => 'Delete',
                'print' => 'Print',
                'use' => 'Use',
            ],
            'restriction_options' => [
                'allow' => 'Allow',
                'disallow' => 'Disallow',
                'conditional' => 'Conditional',
            ],
            'embargo_type_options' => [
                'full' => 'Full',
                'metadata_only' => 'Metadata Only',
                'digital_only' => 'Digital Only',
                'partial' => 'Partial',
            ],
            'embargo_reason_options' => [
                'privacy' => 'Privacy',
                'legal' => 'Legal Requirement',
                'donor' => 'Donor Agreement',
                'cultural' => 'Cultural Sensitivity',
                'commercial' => 'Commercial Interest',
                'security' => 'Security',
                'other' => 'Other',
            ],
            'work_type_options' => [
                'literary' => 'Literary Work',
                'artistic' => 'Artistic Work',
                'musical' => 'Musical Work',
                'dramatic' => 'Dramatic Work',
                'audiovisual' => 'Audiovisual Work',
                'photographic' => 'Photographic Work',
                'sound_recording' => 'Sound Recording',
                'other' => 'Other',
            ],
            'search_source_options' => [
                'copyright_registry' => 'Copyright Registry',
                'author_society' => 'Author/Artist Society',
                'publisher_records' => 'Publisher Records',
                'library_catalog' => 'Library Catalog',
                'internet_search' => 'Internet Search',
                'newspaper_archive' => 'Newspaper Archive',
                'other' => 'Other',
            ],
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
            'total_rights_records' => Schema::hasTable('rights_record')
                ? DB::table('rights_record')->count() : 0,
            'by_basis' => [],
            'active_embargoes' => 0,
            'expiring_soon' => 0,
            'orphan_works_in_progress' => 0,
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
            $stats['active_embargoes'] = DB::table('embargo')
                ->where('status', 'active')->count();
            $stats['expiring_soon'] = DB::table('embargo')
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereRaw('end_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)')
                ->where('end_date', '>=', now()->toDateString())
                ->count();
        }

        if (Schema::hasTable('rights_orphan_work')) {
            $stats['orphan_works_in_progress'] = DB::table('rights_orphan_work')
                ->where('status', 'in_progress')->count();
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
                return $this->getStatistics();
        }
    }

    public function exportReportCsv(string $type, $data): void
    {
        $filename = "rights_{$type}_" . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $output = fopen('php://output', 'w');

        switch ($type) {
            case 'embargoes':
                fputcsv($output, ['Object', 'Type', 'Reason', 'Start Date', 'End Date', 'Status']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row->object_title ?? $row->object_id,
                        $row->embargo_type,
                        $row->reason,
                        $row->start_date,
                        $row->end_date,
                        $row->status,
                    ]);
                }
                break;

            case 'tk_labels':
                fputcsv($output, ['Object', 'Label Code', 'Label Name', 'Community', 'Verified']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row->object_title ?? $row->object_id,
                        $row->code,
                        $row->label_name,
                        $row->community_name ?? '',
                        ($row->verified ?? 0) ? 'Yes' : 'No',
                    ]);
                }
                break;

            case 'orphan_works':
                fputcsv($output, ['Object', 'Work Type', 'Status', 'Started', 'Completed', 'Jurisdiction']);
                foreach ($data as $row) {
                    fputcsv($output, [
                        $row->object_title ?? $row->object_id,
                        $row->work_type,
                        $row->status,
                        $row->search_started_date ?? '',
                        $row->search_completed_date ?? '',
                        $row->search_jurisdiction ?? '',
                    ]);
                }
                break;
        }

        fclose($output);
        exit;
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
                ->leftJoin('rights_statement_i18n as rs_i18n', function ($j) {
                    $j->on('rs.id', '=', 'rs_i18n.rights_statement_id')
                        ->where('rs_i18n.culture', '=', $this->culture);
                })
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
                    'rs_i18n.name as rights_statement_name',
                    'rs_i18n.definition as rights_statement_definition',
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

            return DB::table('icip_tk_label as il')
                ->join('icip_tk_label_type as tkl', 'il.label_type_id', '=', 'tkl.id')
                ->where('il.information_object_id', $objectId)
                ->select(['tkl.*'])
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Snapshot for the security_audit_log before/after diff.
     */
    private function rightSnapshot(int $rightsId): array
    {
        $row = DB::table('rights_record')->where('id', $rightsId)->first();
        if (!$row) return [];
        $arr = (array) $row;
        unset($arr['id'], $arr['created_at'], $arr['updated_at'], $arr['created_by'], $arr['updated_by']);
        $i18n = (array) (DB::table('rights_record_i18n')
            ->where('id', $rightsId)
            ->where('culture', $this->culture)
            ->select('rights_note', 'restriction_note')
            ->first() ?? []);
        return array_merge($arr, $i18n);
    }

    /**
     * Create an extended right for an object: rights_record, its i18n row and
     * the icip_tk_label assignments (#1464).
     */
    public function saveExtendedRight(int $objectId, array $data, ?int $userId = null): int
    {
        $now = date('Y-m-d H:i:s');

        // #1464: writes go to rights_record, the authoritative store.
        if (!empty($data['is_primary'])) {
            DB::table('rights_record')
                ->where('object_id', $objectId)
                ->where('is_primary', 1)
                ->update(['is_primary' => 0, 'updated_at' => $now]);
        }

        $id = DB::table('rights_record')->insertGetId([
            'object_id'           => $objectId,
            // A CC licence is a licence grant; anything else defaults to
            // copyright, matching the backfill and saveRightsRecord().
            'basis'               => !empty($data['creative_commons_license_id']) ? 'license' : 'copyright',
            'rights_statement_id' => $data['rights_statement_id'] ?? null,
            'cc_license_id'       => $data['creative_commons_license_id'] ?? null,
            'start_date'          => $data['rights_date'] ?? null,
            'end_date'            => $data['expiry_date'] ?? null,
            'copyright_holder'    => $data['rights_holder'] ?? null,
            'rights_holder_uri'   => $data['rights_holder_uri'] ?? null,
            'copyright_note'      => $data['copyright_notice'] ?? null,
            'is_primary'          => $data['is_primary'] ?? 1,
            'created_by'          => $userId,
            'updated_by'          => $userId,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        DB::table('rights_record_i18n')->insert([
            'id'               => $id,
            'culture'          => $this->culture,
            'rights_note'      => $data['rights_note'] ?? null,
            'restriction_note' => $data['usage_conditions'] ?? null,
        ]);

        // TK/BC labels go to icip_tk_label, which is what TermProtocolService
        // enforces against - recording them anywhere else has no effect.
        \AhgCore\Services\IcipLabelAssignmentService::applyLegacyIds($objectId, $data['tk_label_ids'] ?? []);

        \AhgCore\Support\AuditLog::captureCreate($id, 'rights_record', $this->rightSnapshot($id));
        return $id;
    }

    /**
     * Update an existing extended right.
     */
    public function updateExtendedRight(int $rightsId, array $data, ?int $userId = null): void
    {
        $before = $this->rightSnapshot($rightsId);
        $now = date('Y-m-d H:i:s');

        $record = [
            'basis'               => !empty($data['creative_commons_license_id']) ? 'license' : 'copyright',
            'rights_statement_id' => $data['rights_statement_id'] ?? null,
            'cc_license_id'       => $data['creative_commons_license_id'] ?? null,
            'start_date'          => $data['rights_date'] ?? null,
            'end_date'            => $data['expiry_date'] ?? null,
            'copyright_holder'    => $data['rights_holder'] ?? null,
            'rights_holder_uri'   => $data['rights_holder_uri'] ?? null,
            'copyright_note'      => $data['copyright_notice'] ?? null,
            'is_primary'          => $data['is_primary'] ?? 1,
            'updated_by'          => $userId,
            'updated_at'          => $now,
        ];

        DB::table('rights_record')->where('id', $rightsId)->update($record);

        DB::table('rights_record_i18n')->updateOrInsert(
            ['id' => $rightsId, 'culture' => $this->culture],
            [
                'rights_note'      => $data['rights_note'] ?? null,
                'restriction_note' => $data['usage_conditions'] ?? null,
            ]
        );

        // Replace TK labels on the object (icip_tk_label is what the protocol
        // layer enforces against).
        $objectId = (int) DB::table('rights_record')->where('id', $rightsId)->value('object_id');
        if ($objectId) {
            DB::table('icip_tk_label')->where('information_object_id', $objectId)->delete();
            \AhgCore\Services\IcipLabelAssignmentService::applyLegacyIds($objectId, $data['tk_label_ids'] ?? []);
        }

        \AhgCore\Support\AuditLog::captureEdit($rightsId, 'rights_record', $before, $this->rightSnapshot($rightsId));
    }

    /**
     * Delete an extended right and its i18n + TK label rows.
     */
    public function deleteExtendedRight(int $rightsId): void
    {
        \AhgCore\Support\AuditLog::captureDelete($rightsId, 'rights_record', $this->rightSnapshot($rightsId));

        // TK/BC labels are deliberately NOT deleted here. In the ICIP model they
        // are attached to the OBJECT, not to a rights record, and they carry a
        // community's own assertion of authority. Deleting a rights record must
        // not strip that - especially as an object can hold more than one
        // record, so the labels may not even relate to the one being removed.
        DB::table('rights_record_i18n')->where('id', $rightsId)->delete();
        DB::table('rights_record')->where('id', $rightsId)->delete();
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

        return DB::table('term_i18n')
            ->where('id', $termId)
            ->where('culture', $culture)
            ->value('name');
    }

    /**
     * Resolve rights holder name from actor_i18n.
     */
    protected function getRightsHolderName(int $actorId): ?string
    {
        return DB::table('actor_i18n')
            ->where('id', $actorId)
            ->where('culture', $this->culture)
            ->value('authorized_form_of_name');
    }
}
