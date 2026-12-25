<?php

/**
 * AuditTrailController - Controller for Heratio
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

namespace AhgAuditTrail\Controllers;

use AhgAuditTrail\Services\AuditService;
use AhgCore\Services\SettingHelper;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditTrailController extends Controller
{
    /**
     * Determine which audit table is available.
     */
    private function resolveTable(): string
    {
        if (Schema::hasTable('ahg_audit_log')) {
            return 'ahg_audit_log';
        }

        return 'audit_log';
    }

    public function browse(Request $request)
    {
        $table = $this->resolveTable();
        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, (int) $request->get('limit', SettingHelper::hitsPerPage()));

        // Filter parameters (accept PSIS names first, fall back to prior Heratio names)
        $typeFilter = $request->get('entity_type', $request->get('type', ''));
        $actionFilter = $request->get('filter_action', $request->get('action', ''));
        $userFilter = $request->get('username', $request->get('user', ''));
        $fromFilter = $request->get('from_date', $request->get('from', ''));
        $toFilter = $request->get('to_date', $request->get('to', ''));

        if ($table === 'ahg_audit_log') {
            $query = DB::table('ahg_audit_log');

            // Apply filters
            if ($typeFilter) {
                $query->where('entity_type', $typeFilter);
            }
            if ($actionFilter) {
                $query->where('action', $actionFilter);
            }
            if ($userFilter) {
                $query->where(function ($q) use ($userFilter) {
                    $q->where('username', 'like', "%{$userFilter}%")
                        ->orWhere('user_email', 'like', "%{$userFilter}%");
                });
            }
            if ($fromFilter) {
                $query->where('created_at', '>=', $fromFilter.' 00:00:00');
            }
            if ($toFilter) {
                $query->where('created_at', '<=', $toFilter.' 23:59:59');
            }

            $total = $query->count();

            $entries = $query->select([
                'id',
                'uuid',
                'user_id',
                'username',
                'user_email',
                'ip_address',
                'user_agent',
                'session_id',
                'action',
                'entity_type',
                'entity_id',
                'entity_slug',
                'entity_title',
                'module',
                'action_name',
                'request_method',
                'request_uri',
                'old_values',
                'new_values',
                'changed_fields',
                'metadata',
                'security_classification',
                'status',
                'error_message',
                'created_at',
                'culture_id',
            ])
                ->orderBy('created_at', 'desc')
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get()
                ->map(fn ($item) => (array) $this->withValues($item))
                ->toArray();

            // Get distinct entity types and actions for filter dropdowns
            $entityTypes = DB::table('ahg_audit_log')
                ->select('entity_type')
                ->distinct()
                ->whereNotNull('entity_type')
                ->orderBy('entity_type')
                ->pluck('entity_type')
                ->toArray();

            $actions = DB::table('ahg_audit_log')
                ->select('action')
                ->distinct()
                ->whereNotNull('action')
                ->orderBy('action')
                ->pluck('action')
                ->toArray();
        } else {
            // Fallback: audit_log table
            $query = DB::table('audit_log');

            if ($typeFilter) {
                $query->where('table_name', $typeFilter);
            }
            if ($actionFilter) {
                $query->where('action', $actionFilter);
            }
            if ($userFilter) {
                $query->where('username', 'like', "%{$userFilter}%");
            }
            if ($fromFilter) {
                $query->where('created_at', '>=', $fromFilter.' 00:00:00');
            }
            if ($toFilter) {
                $query->where('created_at', '<=', $toFilter.' 23:59:59');
            }

            $total = $query->count();

            $entries = $query->select([
                'id',
                'table_name',
                'record_id',
                'action',
                'field_name',
                'old_value',
                'new_value',
                'old_record',
                'new_record',
                'user_id',
                'username',
                'ip_address',
                'user_agent',
                'module',
                'action_description',
                'created_at',
            ])
                ->orderBy('created_at', 'desc')
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get()
                ->map(fn ($item) => (array) $item)
                ->toArray();

            $entityTypes = DB::table('audit_log')
                ->select('table_name as entity_type')
                ->distinct()
                ->whereNotNull('table_name')
                ->orderBy('table_name')
                ->pluck('entity_type')
                ->toArray();

            $actions = DB::table('audit_log')
                ->select('action')
                ->distinct()
                ->whereNotNull('action')
                ->orderBy('action')
                ->pluck('action')
                ->toArray();
        }

        $totalPages = $limit > 0 ? (int) max(1, (int) ceil($total / $limit)) : 1;

        // Distinct usernames for sidebar dropdown
        $usernames = DB::table($table === 'ahg_audit_log' ? 'ahg_audit_log' : 'audit_log')
            ->select('username')
            ->distinct()
            ->whereNotNull('username')
            ->where('username', '<>', '')
            ->orderBy('username')
            ->pluck('username')
            ->toArray();

        // Build value => label maps for the PSIS-style sidebar dropdowns
        $actionTypes = [];
        foreach ($actions as $a) {
            $actionTypes[$a] = ucfirst($a);
        }
        $entityTypeMap = [];
        foreach ($entityTypes as $et) {
            $entityTypeMap[$et] = $et;
        }

        // Decorate entries with label fields used by the PSIS template
        foreach ($entries as &$row) {
            $row['action_label'] = ucfirst($row['action'] ?? '');
            $row['entity_type_label'] = $row['entity_type'] ?? ($row['table_name'] ?? '');
        }
        unset($row);

        // PSIS-shaped pager
        $from = $total === 0 ? 0 : (($page - 1) * $limit) + 1;
        $to = min($total, $page * $limit);
        $pager = [
            'data' => $entries,
            'total' => $total,
            'from' => $from,
            'to' => $to,
            'current_page' => $page,
            'last_page' => $totalPages,
        ];

        // PSIS-shaped current filters
        $currentFilters = [
            'action' => $actionFilter,
            'entity_type' => $typeFilter,
            'username' => $userFilter,
            'from_date' => $fromFilter,
            'to_date' => $toFilter,
        ];

        return view('ahg-audit-trail::browse', [
            // PSIS-compatible
            'pager' => $pager,
            'actionTypes' => $actionTypes,
            'entityTypes' => $entityTypeMap,
            'usernames' => $usernames,
            'currentFilters' => $currentFilters,
            // Legacy (kept for any callers still using them)
            'entries' => $entries,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => $totalPages,
            'table' => $table,
            'actions' => $actions,
            'filters' => [
                'type' => $typeFilter,
                'action' => $actionFilter,
                'user' => $userFilter,
                'from' => $fromFilter,
                'to' => $toFilter,
            ],
        ]);
    }

    public function show(int $id)
    {
        $table = $this->resolveTable();

        if ($table === 'ahg_audit_log') {
            $entry = DB::table('ahg_audit_log')
                ->where('id', $id)
                ->select([
                    'id',
                    'uuid',
                    'user_id',
                    'username',
                    'user_email',
                    'ip_address',
                    'user_agent',
                    'session_id',
                    'action',
                    'entity_type',
                    'entity_id',
                    'entity_slug',
                    'entity_title',
                    'module',
                    'action_name',
                    'request_method',
                    'request_uri',
                    'old_values',
                    'new_values',
                    'changed_fields',
                    'metadata',
                    'security_classification',
                    'status',
                    'error_message',
                    'created_at',
                    'culture_id',
                ])
                ->first();
        } else {
            $entry = DB::table('audit_log')
                ->where('id', $id)
                ->select([
                    'id',
                    'table_name',
                    'record_id',
                    'action',
                    'field_name',
                    'old_value',
                    'new_value',
                    'old_record',
                    'new_record',
                    'user_id',
                    'username',
                    'ip_address',
                    'user_agent',
                    'module',
                    'action_description',
                    'created_at',
                ])
                ->first();
        }

        if (! $entry) {
            abort(404);
        }

        return view('ahg-audit-trail::show', [
            'entry' => $this->withValues($entry),
            'table' => $table,
        ]);
    }

    /**
     * Statistics dashboard for audit trail.
     */
    public function statistics(Request $request)
    {
        $table = $this->resolveTable();
        $days = (int) $request->get('days', 30);
        if (! in_array($days, [7, 30, 90])) {
            $days = 30;
        }
        $fromDate = Carbon::now()->subDays($days)->startOfDay();

        $baseQuery = DB::table($table)->where('created_at', '>=', $fromDate);

        // Total actions
        $totalActions = (clone $baseQuery)->count();

        // Counts by action type
        $createdCount = (clone $baseQuery)->where('action', 'create')->count();
        $updatedCount = (clone $baseQuery)->where('action', 'update')->count();
        $deletedCount = (clone $baseQuery)->where('action', 'delete')->count();

        // Most active users
        $usernameCol = Schema::hasColumn($table, 'username') ? 'username' : 'username';
        $hasUserId = Schema::hasColumn($table, 'user_id');
        $selectCols = $hasUserId
            ? [$usernameCol, 'user_id', DB::raw('COUNT(*) as action_count')]
            : [$usernameCol, DB::raw('COUNT(*) as action_count')];
        $groupCols = $hasUserId ? [$usernameCol, 'user_id'] : [$usernameCol];
        $mostActiveUsers = (clone $baseQuery)
            ->select($selectCols)
            ->whereNotNull($usernameCol)
            ->groupBy($groupCols)
            ->orderByDesc('action_count')
            ->limit(10)
            ->get();

        // Recent failed actions
        $failedQuery = DB::table($table)->where('created_at', '>=', $fromDate);
        if (Schema::hasColumn($table, 'status')) {
            $failedQuery->where(function ($q) {
                $q->where('status', 'error')
                    ->orWhere('action', 'failed');
            });
        } else {
            $failedQuery->where('action', 'failed');
        }
        $recentFailed = $failedQuery
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('ahg-audit-trail::statistics', [
            'days' => $days,
            'totalActions' => $totalActions,
            'createdCount' => $createdCount,
            'updatedCount' => $updatedCount,
            'deletedCount' => $deletedCount,
            'mostActiveUsers' => $mostActiveUsers,
            'recentFailed' => $recentFailed,
            'table' => $table,
        ]);
    }

    /**
     * Audit trail settings (read/save from ahg_settings).
     */
    public function settings(Request $request)
    {
        $settingKeys = [
            'audit_enabled',
            'audit_views',
            'audit_searches',
            'audit_downloads',
            'audit_api_requests',
            'audit_authentication',
            'audit_sensitive_access',
            'audit_mask_sensitive',
            'audit_ip_anonymize',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingKeys as $key) {
                $value = $request->has("settings.{$key}") ? '1' : '0';

                $exists = DB::table('ahg_settings')
                    ->where('setting_key', $key)
                    ->where('setting_group', 'audit')
                    ->exists();

                if ($exists) {
                    DB::table('ahg_settings')
                        ->where('setting_key', $key)
                        ->where('setting_group', 'audit')
                        ->update([
                            'setting_value' => $value,
                            'updated_by' => Auth::id(),
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('ahg_settings')->insert([
                        'setting_key' => $key,
                        'setting_value' => $value,
                        'setting_type' => 'boolean',
                        'setting_group' => 'audit',
                        'description' => str_replace('_', ' ', ucfirst($key)),
                        'is_sensitive' => 0,
                        'updated_by' => Auth::id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return redirect()->route('audit.settings')->with('success', __('Audit settings saved.'));
        }

        // GET: load current settings
        $rows = DB::table('ahg_settings')
            ->where('setting_group', 'audit')
            ->whereIn('setting_key', $settingKeys)
            ->pluck('setting_value', 'setting_key');

        // Masking and IP anonymising are on until someone switches them off
        // (#1844), so an unsaved setting must show as ticked - otherwise the
        // first Save would quietly turn both off.
        $defaultOn = ['audit_mask_sensitive', 'audit_ip_anonymize'];
        $settings = [];
        foreach ($settingKeys as $key) {
            $settings[$key] = $rows[$key] ?? (in_array($key, $defaultOn, true) ? '1' : '0');
        }

        return view('ahg-audit-trail::settings', [
            'settings' => $settings,
        ]);
    }

    /** Sign-ins, sign-outs and failed attempts. */
    public function authentication(Request $request)
    {
        $rows = $this->filteredRows($request)
            ->whereIn('action', ['login', 'login_failed', 'failed_login', 'locked', 'logout'])
            ->paginate(50)->withQueryString();

        return view('ahg-audit-trail::authentication', ['rows' => $rows]);
    }

    /** Audit rows, newest first, with the filters of the _filter partial (username, from_date, to_date). */
    private function filteredRows(Request $request): \Illuminate\Database\Query\Builder
    {
        $request->validate(['username' => 'nullable|string|max:255', 'from_date' => 'nullable|date', 'to_date' => 'nullable|date']);

        return $this->applyFilters($request, DB::table($this->resolveTable()), 'username', 'created_at')
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    private function applyFilters(Request $request, \Illuminate\Database\Query\Builder $query, string $user, string $date): \Illuminate\Database\Query\Builder
    {
        return $query
            ->when($request->input('username'), fn ($q, $v) => $q->where($user, 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->when($request->input('from_date'), fn ($q, $v) => $q->where($date, '>=', Carbon::parse($v)->startOfDay()))
            ->when($request->input('to_date'), fn ($q, $v) => $q->where($date, '<=', Carbon::parse($v)->endOfDay()));
    }

    /**
     * Export audit trail as CSV or JSON stream download.
     * Mirrors PSIS ahgAuditTrailPlugin::executeExport + exportSuccess template.
     *
     * Accepted parameters:
     *   format      - 'csv' (default) or 'json'
     *   from_date   - ISO date filter (created_at >=)
     *   to_date     - ISO date filter (created_at <=)
     *   filter_action / action - action name filter
     *   entity_type - entity type filter
     */
    public function export(Request $request)
    {
        $table = $this->resolveTable();

        $format = strtolower((string) $request->get('format', 'csv'));
        if (! in_array($format, ['csv', 'json'], true)) {
            $format = 'csv';
        }

        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');
        $actionFilter = $request->get('filter_action', $request->get('action'));
        $entityType = $request->get('entity_type');

        $query = DB::table($table)->orderByDesc('created_at');

        if ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }
        if ($actionFilter) {
            $query->where('action', $actionFilter);
        }
        if ($entityType) {
            if ($table === 'ahg_audit_log') {
                $query->where('entity_type', $entityType);
            } else {
                $query->where('table_name', $entityType);
            }
        }

        // PSIS export caps at 10,000 rows per getFiltered() call.
        $logs = $query->limit(10000)->get();

        $filename = 'audit_log_export_'.date('Y-m-d_His');

        if ($format === 'json') {
            $payload = $logs->map(fn ($row) => (array) $row)->toArray();
            $body = json_encode($payload, JSON_PRETTY_PRINT);

            return response($body, 200, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => "attachment; filename=\"{$filename}.json\"",
            ]);
        }

        // CSV stream - columns match PSIS exportSuccess.php header row.
        $columns = [
            'id', 'uuid', 'created_at', 'user_id', 'username', 'ip_address',
            'action', 'entity_type', 'entity_id', 'entity_slug', 'entity_title', 'status',
        ];

        $csv = implode(',', $columns)."\n";
        foreach ($logs as $log) {
            $log = (array) $log;
            // Map legacy audit_log column names onto PSIS schema.
            if ($table !== 'ahg_audit_log') {
                $log['uuid'] = $log['uuid'] ?? '';
                $log['entity_type'] = $log['table_name'] ?? '';
                $log['entity_id'] = $log['record_id'] ?? '';
                $log['entity_slug'] = $log['entity_slug'] ?? '';
                $log['entity_title'] = $log['entity_title'] ?? '';
                $log['status'] = $log['status'] ?? '';
            }

            $row = [
                (string) ($log['id'] ?? ''),
                '"'.($log['uuid'] ?? '').'"',
                '"'.($log['created_at'] ?? '').'"',
                (string) ($log['user_id'] ?? ''),
                '"'.addslashes((string) ($log['username'] ?? '')).'"',
                '"'.($log['ip_address'] ?? '').'"',
                '"'.($log['action'] ?? '').'"',
                '"'.($log['entity_type'] ?? '').'"',
                (string) ($log['entity_id'] ?? ''),
                '"'.addslashes((string) ($log['entity_slug'] ?? '')).'"',
                '"'.addslashes((string) ($log['entity_title'] ?? '')).'"',
                '"'.($log['status'] ?? '').'"',
            ];
            $csv .= implode(',', $row)."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ]);
    }

    /**
     * Who was given or refused access, and who opened classified records.
     */
    public function securityAccess(Request $request)
    {
        $request->validate(['username' => 'nullable|string|max:255', 'from_date' => 'nullable|date', 'to_date' => 'nullable|date']);
        $titles = fn ($q, string $col) => $q
            ->leftJoin('information_object_i18n as ioi', fn ($j) => $j->on('ioi.id', '=', $col)->where('ioi.culture', app()->getLocale()))
            ->leftJoin('slug', 'slug.object_id', '=', $col);

        $decisions = $accesses = collect();

        if (Schema::hasTable('security_access_request')) {
            $query = DB::table('security_access_request as r')
                ->leftJoin('user as u', 'u.id', '=', 'r.user_id')
                ->leftJoin('user as rv', 'rv.id', '=', 'r.reviewed_by')
                ->leftJoin('security_classification as c', 'c.id', '=', 'r.classification_id')
                ->whereNotNull('r.reviewed_at')
                ->select('r.id', 'r.request_type', 'r.status', 'r.review_notes', 'r.reviewed_at', 'u.username',
                    'rv.username as reviewer', 'c.name as classification', 'ioi.title', 'slug.slug');
            $decisions = $this->applyFilters($request, $titles($query, 'r.object_id'), 'u.username', 'r.reviewed_at')
                ->orderByDesc('r.reviewed_at')->paginate(50, ['*'], 'decisions')->withQueryString();
        }

        if (Schema::hasTable('security_audit_log') && Schema::hasTable('object_security_classification')) {
            $query = DB::table('security_audit_log as l')
                ->join('object_security_classification as oc', fn ($j) => $j->on('oc.object_id', '=', 'l.object_id')->where('oc.active', 1))
                ->join('security_classification as c', 'c.id', '=', 'oc.classification_id')
                ->select('l.id', 'l.action', 'l.user_name as username', 'l.ip_address', 'l.created_at',
                    'c.name as classification', 'ioi.title', 'slug.slug');
            $accesses = $this->applyFilters($request, $titles($query, 'l.object_id'), 'l.user_name', 'l.created_at')
                ->orderByDesc('l.created_at')->orderByDesc('l.id')->paginate(50, ['*'], 'accesses')->withQueryString();
        }

        return view('ahg-audit-trail::security-access', compact('decisions', 'accesses'));
    }

    public function userActivity(Request $request)
    {
        return view('ahg-audit-trail::user-activity', [
            'rows' => $this->filteredRows($request)->paginate(50)->withQueryString(),
        ]);
    }

    /**
     * The before and after values of one entry, as JSON for the compare dialog.
     */
    /**
     * Edits carry their before and after values in the entry's details
     * (AuditLog::captureEdit), not in the two value columns: fill those from
     * there, so the list, the entry page and Compare all show them.
     */
    private function withValues(object $entry): object
    {
        $details = json_decode((string) ($entry->metadata ?? ''), true)['details'] ?? null;
        foreach (['old_values' => 'before', 'new_values' => 'after'] as $column => $key) {
            if (property_exists($entry, $column) && empty($entry->$column) && ! empty($details[$key])) {
                $entry->$column = json_encode($details[$key], JSON_UNESCAPED_UNICODE);
            }
        }

        return $entry;
    }

    public function compareData(int $id)
    {
        $entry = DB::table($this->resolveTable())->where('id', $id)->first();
        if (! $entry) {
            abort(404);
        }
        $entry = $this->withValues($entry);

        return response()->json([
            'id' => $entry->id,
            'title' => $entry->entity_title ?? trim(($entry->entity_type ?? $entry->table_name ?? '').' #'.($entry->entity_id ?? $entry->record_id ?? '')),
            'username' => $entry->username,
            'created_at' => $entry->created_at,
            'old_values' => $entry->old_values ?? $entry->old_record ?? $entry->old_value ?? null,
            'new_values' => $entry->new_values ?? $entry->new_record ?? $entry->new_value ?? null,
        ]);
    }

    /**
     * User activity filtered by user ID (legacy URL).
     */
    public function userActivityById(Request $request, int $userId)
    {
        return view('ahg-audit-trail::user-activity', [
            'rows' => $this->filteredRows($request)->where('user_id', $userId)->paginate(50)->withQueryString(),
            'username' => DB::table('user')->where('id', $userId)->value('username') ?? "User #{$userId}",
        ]);
    }

    /**
     * Entity history filtered by type + ID (legacy URL).
     */
    public function entityHistoryByType(Request $request, string $entityType, int $entityId)
    {
        [$type, $id] = $this->resolveTable() === 'ahg_audit_log' ? ['entity_type', 'entity_id'] : ['table_name', 'record_id'];
        $types = $entityType === 'information_object' ? AuditService::DESCRIPTION_TYPES : [$entityType];
        $rows = $this->filteredRows($request)->whereIn($type, $types)->where($id, $entityId)->paginate(50)->withQueryString();
        $title = $entityType === 'information_object'
            ? DB::table('information_object_i18n')->where('id', $entityId)->whereNotNull('title')->orderByRaw('culture = ? desc', [app()->getLocale()])->value('title')
            : null;

        return view('ahg-audit-trail::entity-history', ['rows' => $rows, 'subject' => ($title ?? $entityType).' (ID: '.$entityId.')']);
    }

    /**
     * Run the audit:prune artisan command on demand. Surfaced as a button on
     * /admin/ahgSettings/compliance so admins can trigger a one-shot prune
     * without waiting for the daily schedule. Honours the same retention
     * setting and the 0/empty-disables-pruning rule.
     */
    public function pruneNow(Request $request)
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('audit:prune');
            $output = trim(\Illuminate\Support\Facades\Artisan::output());
            $rows = (int) (DB::table('ahg_settings')->where('setting_key', 'audit_last_pruned_rows')->value('setting_value') ?: 0);
            $when = (string) DB::table('ahg_settings')->where('setting_key', 'audit_last_pruned_at')->value('setting_value');

            return redirect()->route('settings.ahg.compliance')
                ->with('success', "Audit prune complete: {$rows} row(s) removed (last run {$when}).");
        } catch (\Throwable $e) {
            return redirect()->route('settings.ahg.compliance')
                ->with('error', 'Audit prune failed: '.$e->getMessage());
        }
    }
}
