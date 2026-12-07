<?php

/**
 * RicSyncController - RiC sync administration: dashboard, sync status, orphans, queue, logs, configuration, sync readiness, sync and resync actions, integrity check, orphan clean-up and stats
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

namespace AhgRic\Controllers;

use AhgCore\Services\SecretCrypto;
use AhgRic\Support\FusekiEndpoint;
use AhgRic\Support\TripleStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RiC sync administration: dashboard, sync status, orphans, queue, logs, configuration, sync readiness, sync and resync actions, integrity check, orphan clean-up and stats
 *
 * Split out of RicController (shared code in RicControllerBase).
 */
class RicSyncController extends RicControllerBase
{
    /**
     * Check whether all required RiC tables exist.
     */
    private function tablesExist(): bool
    {
        return Schema::hasTable('ric_sync_status')
            && Schema::hasTable('ric_sync_queue')
            && Schema::hasTable('ric_orphan_tracking')
            && Schema::hasTable('ric_sync_log');
    }

    /**
     * RiC Dashboard - index page.
     */
    public function index()
    {
        if (! $this->tablesExist()) {
            return view('ahg-ric::not-configured');
        }

        // Fuseki live status check
        $fusekiStatus = $this->checkFusekiStatusQuick();

        // Config settings (sync_enabled etc.)
        $configSettings = [];
        if (Schema::hasTable('ahg_settings')) {
            $configSettings = DB::table('ahg_settings')
                ->where('setting_group', 'fuseki')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        }

        // Sync summary: counts by sync_status
        $syncSummary = DB::table('ric_sync_status')
            ->selectRaw("sync_status, COUNT(*) as cnt")
            ->groupBy('sync_status')
            ->pluck('cnt', 'sync_status')
            ->toArray();

        // Queue status: counts by status
        $queueStatus = DB::table('ric_sync_queue')
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        // Orphan count (detected only)
        $orphanCount = DB::table('ric_orphan_tracking')
            ->where('status', 'detected')
            ->count();

        // Recent 10 operations
        $recentOps = DB::table('ric_sync_log')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // 7-day sync trend
        $sevenDaysAgo = Carbon::now()->subDays(7)->startOfDay();
        $syncTrend = DB::table('ric_sync_log')
            ->selectRaw("DATE(created_at) as log_date, COUNT(*) as cnt")
            ->where('created_at', '>=', $sevenDaysAgo)
            ->groupByRaw("DATE(created_at)")
            ->orderBy('log_date')
            ->get();

        // Entity sync breakdown
        $entitySync = DB::table('ric_sync_status')
            ->selectRaw("entity_type,
                SUM(CASE WHEN sync_status = 'synced' THEN 1 ELSE 0 END) as synced,
                SUM(CASE WHEN sync_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN sync_status IN ('failed','error') THEN 1 ELSE 0 END) as failed")
            ->groupBy('entity_type')
            ->orderBy('entity_type')
            ->get();

        return view('ahg-ric::index', compact(
            'fusekiStatus',
            'configSettings',
            'syncSummary',
            'queueStatus',
            'orphanCount',
            'recentOps',
            'syncTrend',
            'entitySync'
        ));
    }

    /**
     * Sync Status - paginated list with filters.
     */
    public function syncStatus(Request $request)
    {
        if (! $this->tablesExist()) {
            return view('ahg-ric::not-configured');
        }

        // (string) for the same reason as logs(): an empty submitted filter arrives
        // as null, and where('entity_type', null) becomes WHERE entity_type IS NULL,
        // so the page silently returns nothing instead of everything.
        $entityType = (string) $request->input('entity_type', '');
        $status = (string) $request->input('status', '');

        $query = DB::table('ric_sync_status')->orderByDesc('updated_at');

        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }
        if ($status !== '') {
            $query->where('sync_status', $status);
        }

        $items = $query->paginate(25)->withQueryString();

        // Get distinct entity types for filter dropdown
        $entityTypes = DB::table('ric_sync_status')
            ->distinct()
            ->pluck('entity_type')
            ->sort()
            ->values();

        $statuses = ['synced', 'pending', 'failed', 'error'];

        return view('ahg-ric::sync-status', compact('items', 'entityTypes', 'statuses', 'entityType', 'status'));
    }

    /**
     * Orphans - list with status tabs.
     */
    public function orphans(Request $request)
    {
        if (! $this->tablesExist()) {
            return view('ahg-ric::not-configured');
        }

        $tab = $request->input('status', 'all');

        $query = DB::table('ric_orphan_tracking')->orderByDesc('detected_at');

        if ($tab !== 'all') {
            $query->where('status', $tab);
        }

        $items = $query->paginate(25)->withQueryString();

        // Badge counts per status
        $counts = DB::table('ric_orphan_tracking')
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();
        $counts['all'] = array_sum($counts);

        return view('ahg-ric::orphans', compact('items', 'counts', 'tab'));
    }

    /**
     * Queue - list with status tabs.
     */
    public function queue(Request $request)
    {
        if (! $this->tablesExist()) {
            return view('ahg-ric::not-configured');
        }

        $tab = $request->input('status', 'all');

        $query = DB::table('ric_sync_queue')->orderByDesc('created_at');

        if ($tab !== 'all') {
            $query->where('status', $tab);
        }

        $items = $query->paginate(25)->withQueryString();

        // Badge counts per status
        $counts = DB::table('ric_sync_queue')
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();
        $counts['all'] = array_sum($counts);

        return view('ahg-ric::queue', compact('items', 'counts', 'tab'));
    }

    /**
     * Logs - list with filters.
     */
    public function logs(Request $request)
    {
        if (! $this->tablesExist()) {
            return view('ahg-ric::not-configured');
        }

        // Cast to string at the point of read. ConvertEmptyStringsToNull rewrites
        // an empty query parameter (`?date_from=`) to NULL, and input()'s default
        // only applies when the key is ABSENT - so a present-but-empty filter
        // arrived as null, sailed through the `!== ''` guard below, and reached
        // whereDate('created_at', '>=', null), which throws "Illegal operator and
        // value combination". The submitted filter form sends every field, empty
        // or not, so this fired on an ordinary unfiltered search.
        $operation = (string) $request->input('operation', '');
        $status = (string) $request->input('status', '');
        $entityType = (string) $request->input('entity_type', '');
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');

        $query = DB::table('ric_sync_log')->orderByDesc('created_at');

        if ($operation !== '') {
            $query->where('operation', $operation);
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }
        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $items = $query->paginate(25)->withQueryString();

        // Distinct values for filter dropdowns
        $operations = DB::table('ric_sync_log')->distinct()->pluck('operation')->sort()->values();
        $statuses = DB::table('ric_sync_log')->distinct()->pluck('status')->sort()->values();
        $entityTypes = DB::table('ric_sync_log')->distinct()->pluck('entity_type')->sort()->values();

        return view('ahg-ric::logs', compact(
            'items', 'operations', 'statuses', 'entityTypes',
            'operation', 'status', 'entityType', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * Config - show/save Fuseki settings.
     */
    public function config(Request $request)
    {
        // Load current config from ahg_settings (setting_group = 'fuseki')
        $config = [];
        if (Schema::hasTable('ahg_settings')) {
            $config = DB::table('ahg_settings')
                ->where('setting_group', 'fuseki')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        }

        // Handle POST - save settings
        if ($request->isMethod('post')) {
            $incoming = $request->input('config', []);

            // Checkboxes: if not present in POST, they are unchecked => '0'
            $allKeys = ['fuseki_endpoint', 'fuseki_username', 'fuseki_password', 'sync_enabled', 'queue_enabled', 'cascade_delete', 'batch_size'];
            $checkboxKeys = ['sync_enabled', 'queue_enabled', 'cascade_delete'];

            foreach ($allKeys as $key) {
                $value = $incoming[$key] ?? (in_array($key, $checkboxKeys) ? '0' : null);
                if ($value === null) {
                    continue;
                }

                // #1395(D) - fuseki_password is a write-only field: a blank
                // submission means "keep current", and the stored value is
                // encrypted at rest (matched by SecretCrypto::reveal() at every
                // fuseki consumer).
                if ($key === 'fuseki_password') {
                    if (trim((string) $value) === '') {
                        continue;
                    }
                    $value = SecretCrypto::conceal($value);
                }

                $exists = DB::table('ahg_settings')
                    ->where('setting_group', 'fuseki')
                    ->where('setting_key', $key)
                    ->exists();

                if ($exists) {
                    DB::table('ahg_settings')
                        ->where('setting_group', 'fuseki')
                        ->where('setting_key', $key)
                        ->update(['setting_value' => $value, 'updated_at' => now()]);
                } else {
                    DB::table('ahg_settings')->insert([
                        'setting_group' => 'fuseki',
                        'setting_key'   => $key,
                        'setting_value' => $value,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }
            }

            return redirect()->route('ric.config')->with('notice', __('Configuration saved successfully.'));
        }

        return view('ahg-ric::config', compact('config'));
    }

    /**
     * AJAX: dashboard data (queue, orphans, entity status, recent ops, charts).
     */
    public function ajaxDashboard()
    {
        if (! $this->tablesExist()) {
            return response()->json(['error' => 'RIC tables not configured'], 500);
        }

        $queueStatus = DB::table('ric_sync_queue')
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $orphanCount = DB::table('ric_orphan_tracking')
            ->where('status', 'detected')
            ->count();

        $entitySync = DB::table('ric_sync_status')
            ->selectRaw("entity_type,
                SUM(CASE WHEN sync_status = 'synced' THEN 1 ELSE 0 END) as synced,
                SUM(CASE WHEN sync_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN sync_status IN ('failed','error') THEN 1 ELSE 0 END) as failed")
            ->groupBy('entity_type')
            ->orderBy('entity_type')
            ->get();

        $syncSummary = [];
        foreach ($entitySync as $row) {
            $syncSummary[$row->entity_type] = [
                ['sync_status' => 'synced', 'count' => (int)$row->synced],
                ['sync_status' => 'pending', 'count' => (int)$row->pending],
                ['sync_status' => 'failed', 'count' => (int)$row->failed],
            ];
        }

        $recentOps = DB::table('ric_sync_log')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $sevenDaysAgo = Carbon::now()->subDays(7)->startOfDay();
        $syncTrend = DB::table('ric_sync_log')
            ->selectRaw("DATE(created_at) as date, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as success, SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) as failure")
            ->where('created_at', '>=', $sevenDaysAgo)
            ->groupByRaw("DATE(created_at)")
            ->orderBy('date')
            ->get();

        $opsByType = DB::table('ric_sync_log')
            ->where('created_at', '>=', $sevenDaysAgo)
            ->selectRaw("operation, COUNT(*) as cnt")
            ->groupBy('operation')
            ->pluck('cnt', 'operation')
            ->toArray();

        return response()->json([
            'queue_status' => $queueStatus,
            'orphan_count' => $orphanCount,
            'sync_summary' => $syncSummary,
            'recent_operations' => $recentOps,
            'sync_trend' => $syncTrend,
            'operations_by_type' => $opsByType,
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Compute RiC sync readiness: tables, script, config keys, Fuseki ping.
     * Returns [$ok, $reasons[], $resolved[]] where $resolved holds the
     * concrete values that will be passed through to the shell runner.
     */
    private function ricSyncReadiness(): array
    {
        $reasons = [];

        if (! $this->tablesExist()) {
            $reasons[] = 'RiC tables not installed (run install.sql).';
        }

        $script = config('ahg-ric.sync_script') ?: base_path('packages/ahg-ric/bin/ric_sync.sh');
        if (!is_file($script) || !is_executable($script)) {
            $reasons[] = "Sync script missing or not executable: {$script}";
        }

        // Endpoint resolution (.env first, RiC settings as fallback, #1421)
        // lives in FusekiEndpoint so the install-time default command uses
        // exactly the same rules.
        $endpoint      = app(FusekiEndpoint::class);
        $fuseki        = $endpoint->resolve();
        $fusekiUrl     = $fuseki['url'];
        $fusekiDataset = $fuseki['dataset'];
        $fusekiUser    = $fuseki['user'];
        $fusekiPass    = $fuseki['pass'];

        if (empty($fusekiUrl)) {
            $reasons[] = 'Fuseki URL is not set (RIC_FUSEKI_URL in .env, or fuseki_endpoint in RiC settings).';
        }
        if (empty($fusekiDataset)) {
            $reasons[] = 'Fuseki dataset is not set (RIC_FUSEKI_DATASET in .env, or the dataset path in fuseki_endpoint).';
        }

        if (empty($reasons) && !empty($fusekiUrl)) {
            if (! $endpoint->reachable($fusekiUrl)) {
                $reasons[] = "Fuseki not reachable at {$fusekiUrl}.";
            }
        }

        return [
            empty($reasons),
            $reasons,
            [
                'script'         => $script,
                'fuseki_url'     => $fusekiUrl,
                'fuseki_dataset' => $fusekiDataset,
                'fuseki_user'    => $fusekiUser,
                'fuseki_pass'    => $fusekiPass,
                'source_db_host' => config('ahg-ric.source_db.host') ?: config('database.connections.mysql.host'),
                'source_db_user' => config('ahg-ric.source_db.user') ?: config('database.connections.mysql.username'),
                'source_db_pass' => config('ahg-ric.source_db.password') ?: config('database.connections.mysql.password'),
                'source_db_name' => config('ahg-ric.source_db.name') ?: config('database.connections.mysql.database'),
                'base_uri'       => config('ric.base_uri', 'https://ric.theahg.co.za/ric'),
                'instance_id'    => config('ahg-ric.instance_id', 'heratio'),
            ],
        ];
    }

    /**
     * AJAX: report whether the Sync button should be active.
     */
    public function ajaxSyncReadiness()
    {
        [$ok, $reasons] = $this->ricSyncReadiness();
        return response()->json(['ready' => $ok, 'reasons' => $reasons]);
    }

    /**
     * AJAX: trigger manual sync.
     */
    public function ajaxSync()
    {
        [$ok, $reasons, $resolved] = $this->ricSyncReadiness();
        if (!$ok) {
            return response()->json([
                'success' => false,
                'error'   => 'RiC sync is not configured: ' . implode(' ', $reasons),
            ], 503);
        }

        $logFile = storage_path('logs/ric_sync_' . date('Ymd_His') . '.log');

        $envPairs = [
            'RIC_FUSEKI_URL'          => $resolved['fuseki_url'],
            'RIC_FUSEKI_DATASET'      => $resolved['fuseki_dataset'],
            'RIC_FUSEKI_USER'         => $resolved['fuseki_user'] ?? '',
            'RIC_FUSEKI_PASS'         => $resolved['fuseki_pass'] ?? '',
            'RIC_SOURCE_DB_HOST'      => $resolved['source_db_host'],
            'RIC_SOURCE_DB_USER'      => $resolved['source_db_user'],
            'RIC_SOURCE_DB_PASSWORD'  => $resolved['source_db_pass'] ?? '',
            'RIC_SOURCE_DB_NAME'      => $resolved['source_db_name'],
            'RIC_BASE_URI'            => $resolved['base_uri'],
            'RIC_INSTANCE_ID'         => $resolved['instance_id'],
        ];

        $envPrefix = '';
        foreach ($envPairs as $k => $v) {
            $envPrefix .= $k . '=' . escapeshellarg((string) $v) . ' ';
        }

        $cmd = $envPrefix . escapeshellcmd($resolved['script']) . ' --cron > ' . escapeshellarg($logFile) . ' 2>&1 & echo $!';
        $pid = trim((string) shell_exec($cmd));

        if (!$pid || !is_numeric($pid)) {
            return response()->json(['success' => false, 'error' => 'Failed to start sync process']);
        }

        return response()->json([
            'success' => true,
            'pid' => (int)$pid,
            'log_file' => $logFile,
            'message' => "Sync started (PID: {$pid})",
        ]);
    }

    /**
     * AJAX: check sync progress.
     */
    public function ajaxSyncProgress(Request $request)
    {
        $logFile = $request->input('log_file', '');
        if (!$logFile || !file_exists($logFile)) {
            return response()->json(['running' => false, 'output' => 'Log file not found']);
        }

        $output = file_get_contents($logFile);
        $running = false;

        // Check if the process is still running
        $pids = shell_exec("pgrep -f 'ric_sync.sh' 2>/dev/null");
        if (trim($pids)) {
            $running = true;
        }

        return response()->json([
            'running' => $running,
            'output' => $output,
        ]);
    }

    /**
     * AJAX: integrity check.
     */
    public function ajaxIntegrityCheck()
    {
        if (! $this->tablesExist()) {
            return response()->json(['success' => false, 'error' => 'Tables not configured']);
        }

        $orphanedCount = DB::table('ric_orphan_tracking')->where('status', 'detected')->count();
        $missingCount = DB::table('ric_sync_status')->where('sync_status', 'failed')->count();
        $inconsistencyCount = DB::table('ric_sync_status')->where('sync_status', 'error')->count();

        return response()->json([
            'success' => true,
            'report' => [
                'summary' => [
                    'orphaned_count' => $orphanedCount,
                    'missing_count' => $missingCount,
                    'inconsistency_count' => $inconsistencyCount,
                ],
                'checked_at' => now()->toDateTimeString(),
            ],
        ]);
    }

    /**
     * AJAX: cleanup orphans.
     */
    public function ajaxCleanupOrphans(Request $request)
    {
        if (! $this->tablesExist()) {
            return response()->json(['success' => false, 'error' => 'Tables not configured']);
        }

        $dryRun = $request->input('dry_run', false);
        $orphans = DB::table('ric_orphan_tracking')->where('status', 'detected')->get();

        if ($dryRun) {
            return response()->json([
                'success' => true,
                'stats' => ['orphans_found' => $orphans->count()],
            ]);
        }

        $removed = DB::table('ric_orphan_tracking')
            ->where('status', 'detected')
            ->update(['status' => 'cleaned', 'cleaned_at' => now()]);

        return response()->json([
            'success' => true,
            'stats' => ['triples_removed' => $removed],
        ]);
    }

    /**
     * AJAX: re-sync a specific entity (re-queue for sync).
     */
    public function ajaxResync(Request $request)
    {
        if (! $this->tablesExist()) {
            return response()->json(['success' => false, 'error' => 'Tables not configured']);
        }

        $entityType = $request->input('entity_type');
        $entityId = (int) $request->input('entity_id');

        if (!$entityType || !$entityId) {
            return response()->json(['success' => false, 'error' => 'entity_type and entity_id are required']);
        }

        // Update sync status to pending
        DB::table('ric_sync_status')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->update(['sync_status' => 'pending', 'updated_at' => now()]);

        // Queue for re-sync
        DB::table('ric_sync_queue')->insert([
            'entity_type'  => $entityType,
            'entity_id'    => $entityId,
            'operation'    => 'resync',
            'status'       => 'queued',
            'priority'     => 1,
            'attempts'     => 0,
            'scheduled_at' => now(),
            'created_at'   => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: clear/retry/cancel a queue item.
     */
    public function ajaxClearQueueItem(Request $request)
    {
        if (! $this->tablesExist()) {
            return response()->json(['success' => false, 'error' => 'Tables not configured']);
        }

        $id = (int) $request->input('id');
        $action = $request->input('queue_action', 'cancel');

        if (!$id) {
            return response()->json(['success' => false, 'error' => 'Queue item id is required']);
        }

        if ($action === 'retry') {
            DB::table('ric_sync_queue')
                ->where('id', $id)
                ->update(['status' => 'queued', 'attempts' => 0]);
        } elseif ($action === 'cancel') {
            DB::table('ric_sync_queue')
                ->where('id', $id)
                ->update(['status' => 'cancelled']);
        } elseif ($action === 'delete') {
            DB::table('ric_sync_queue')->where('id', $id)->delete();
        }

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: update orphan status (reviewed, retained, cleaned).
     */
    public function ajaxUpdateOrphan(Request $request)
    {
        if (! $this->tablesExist()) {
            return response()->json(['success' => false, 'error' => 'Tables not configured']);
        }

        $id = (int) $request->input('id');
        $status = $request->input('orphan_status');
        $validStatuses = ['reviewed', 'retained', 'cleaned'];

        if (!$id) {
            return response()->json(['success' => false, 'error' => 'Orphan id is required']);
        }

        if (!in_array($status, $validStatuses)) {
            return response()->json(['success' => false, 'error' => 'Invalid status. Valid: ' . implode(', ', $validStatuses)]);
        }

        DB::table('ric_orphan_tracking')
            ->where('id', $id)
            ->update([
                'status'      => $status,
                'resolved_at' => $status === 'cleaned' ? now() : null,
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: stats summary (sync, queue, orphans, fuseki status).
     */
    public function ajaxStats()
    {
        if (! $this->tablesExist()) {
            return response()->json(['error' => 'RIC tables not configured'], 500);
        }

        $syncSummary = DB::table('ric_sync_status')
            ->selectRaw("entity_type, sync_status, COUNT(*) as `count`")
            ->groupBy('entity_type', 'sync_status')
            ->get()
            ->groupBy('entity_type')
            ->toArray();

        $queueStatus = DB::table('ric_sync_queue')
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $orphanCount = DB::table('ric_orphan_tracking')
            ->where('status', 'detected')
            ->count();

        $recentOps = DB::table('ric_sync_log')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Fuseki status check
        $fusekiStatus = $this->checkFusekiStatusQuick();

        return response()->json([
            'sync_summary'      => $syncSummary,
            'queue_status'      => $queueStatus,
            'orphan_count'      => $orphanCount,
            'fuseki_status'     => $fusekiStatus,
            'recent_operations' => $recentOps,
            'timestamp'         => now()->toDateTimeString(),
        ]);
    }

    /**
     * Quick Fuseki connectivity check via ASK query.
     */
    protected function checkFusekiStatusQuick(): array
    {
        $config = $this->getFusekiConfig();
        $endpoint = TripleStore::queryUrl($config['fuseki_endpoint'] ?? config('services.ric.fuseki_endpoint', 'http://localhost:3030/ric'));
        $username = $config['fuseki_username'] ?? config('services.ric.fuseki_username', 'admin');
        $password = SecretCrypto::reveal($config['fuseki_password'] ?? config('services.ric.fuseki_password', '')); // #1395(D) decrypt-at-rest

        try {
            $ch = curl_init($endpoint);
            $curlOpts = [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => 'ASK { ?s ?p ?o }',
                CURLOPT_HTTPHEADER     => ['Content-Type: application/sparql-query', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
            ];
            if (!empty($password)) {
                $curlOpts[CURLOPT_USERPWD] = "{$username}:{$password}";
            }
            curl_setopt_array($ch, $curlOpts);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                return ['online' => true, 'has_data' => $data['boolean'] ?? false];
            }
            return ['online' => false, 'error' => 'HTTP ' . $httpCode];
        } catch (\Exception $e) {
            return ['online' => false, 'error' => $e->getMessage()];
        }
    }
}
