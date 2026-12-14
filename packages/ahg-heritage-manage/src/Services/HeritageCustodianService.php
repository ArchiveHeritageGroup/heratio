<?php

/**
 * HeritageCustodianService - the custodian screens: background jobs, the audit
 * trail, one record's summary and history, and analytics alerts.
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

namespace AhgHeritageManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * PSIS kept its own heritage_batch_job and heritage_audit_log tables. Nothing
 * in Heratio writes either: background work is recorded in `job` and every
 * change in ahg_audit_log, so the custodian screens read those. Editing a
 * record happens on its own edit page, which goes through the shared record
 * service; the custodian item page links there instead of keeping a second
 * edit form that bypassed it.
 */
class HeritageCustodianService
{
    /** job.status_id term ids (AtoM job status taxonomy). */
    public const JOB_STATUS = ['processing' => 183, 'completed' => 184, 'failed' => 185];

    public function jobs(?string $status, int $page = 1): array
    {
        $q = DB::table('job as j')->leftJoin('object as o', 'o.id', '=', 'j.id')->leftJoin('user as u', 'u.id', '=', 'j.user_id');
        if (isset(self::JOB_STATUS[$status])) {
            $q->where('j.status_id', self::JOB_STATUS[$status]);
        }
        $total = (clone $q)->count();
        $names = array_flip(self::JOB_STATUS);
        $jobs = $q->select('j.id', 'j.name', 'j.status_id', 'j.completed_at', 'o.created_at', 'u.username')
            ->orderByDesc('j.id')->forPage($page, 50)->get()
            ->map(function ($j) use ($names) {
                $j->job_name = class_basename(str_replace('\\\\', '\\', (string) $j->name)) ?: __('Job #:id', ['id' => $j->id]);
                $j->job_type = (string) $j->name;
                $j->status = $names[$j->status_id] ?? 'pending';
                $done = $j->status === 'processing' ? 0 : 1;
                $j->total_items = 1;
                $j->processed_items = $done;
                $j->failed_items = $j->status === 'failed' ? 1 : 0;

                return $j;
            })->all();

        return ['jobs' => $jobs, 'total' => $total];
    }

    /** Audit trail from ahg_audit_log, filtered. */
    public function history(array $f, ?int $entityId = null, int $limit = 100): array
    {
        $q = DB::table('ahg_audit_log');
        if ($entityId) {
            $q->where('entity_id', $entityId);
        }
        $map = ['create' => ['create', 'add', 'insert'], 'update' => ['update', 'edit', 'version_created'], 'delete' => ['delete', 'destroy']];
        if (isset($map[$f['action_type'] ?? ''])) {
            $q->whereIn('action', $map[$f['action_type']]);
        }
        if (! empty($f['search'])) {
            $s = '%'.$f['search'].'%';
            $q->where(fn ($w) => $w->where('username', 'like', $s)->orWhere('entity_title', 'like', $s)->orWhere('action', 'like', $s));
        }
        if (! empty($f['date_from'])) {
            $q->where('created_at', '>=', $f['date_from'].' 00:00:00');
        }
        if (! empty($f['date_to'])) {
            $q->where('created_at', '<=', $f['date_to'].' 23:59:59');
        }
        $total = (clone $q)->count();
        $logs = $q->orderByDesc('id')->limit($limit)->get()->map(function ($l) {
            $fields = json_decode((string) $l->changed_fields, true);
            $l->object_id = $l->entity_id;
            $l->object_title = $l->entity_title;
            $l->field_name = is_array($fields) && $fields ? implode(', ', array_slice($fields, 0, 3)) : null;
            $l->old_value = null;
            $l->new_value = null;

            return $l;
        })->all();

        return ['logs' => $logs, 'total' => $total];
    }

    /** One description's summary for the custodian item page. */
    public function item(int $id): ?object
    {
        $culture = app()->getLocale();

        return DB::table('information_object as io')
            ->join('object as o', 'o.id', '=', 'io.id')
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as lvl', 'io.level_of_description_id', $culture))
            ->where('io.id', $id)->where('io.id', '>', 1)
            ->select('io.id', 'io.identifier', 'o.created_at', 'o.updated_at', 's.slug', I18nFallback::col('ioi', 'title', 'title'),
                I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'), I18nFallback::col('lvl', 'name', 'level_of_description'))
            ->first();
    }

    public function idForSlug(string $slug): int
    {
        return (int) DB::table('slug')->where('slug', $slug)->value('object_id');
    }

    /** Analytics alerts that are not dismissed, filtered by severity or category. */
    public function alerts(array $f): array
    {
        $q = DB::table('heritage_analytics_alert')->where('is_dismissed', 0)
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        $stats = (clone $q)->groupBy('severity')->pluck(DB::raw('COUNT(*)'), 'severity')->all();
        if (! empty($f['severity'])) {
            $q->where('severity', $f['severity']);
        }
        if (! empty($f['type'])) {
            $q->where(fn ($w) => $w->where('category', $f['type'])->orWhere('alert_type', $f['type']));
        }

        return ['alerts' => $q->orderByDesc('created_at')->limit(100)->get()->all(), 'stats' => $stats];
    }

    /** Dismiss one alert, or every info alert when $id is null. Returns rows changed. */
    public function dismissAlerts(?int $id, ?int $userId): int
    {
        $q = DB::table('heritage_analytics_alert')->where('is_dismissed', 0);
        $id ? $q->where('id', $id) : $q->where('severity', 'info');

        return $q->update(['is_dismissed' => 1, 'dismissed_by' => $userId, 'dismissed_at' => now()]);
    }
}
