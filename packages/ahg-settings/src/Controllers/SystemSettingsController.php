<?php

/**
 * SystemSettingsController - system information, services monitor, error log, plugins, cron jobs, jobs, audit, storage, LDAP, paths, webhooks and connector settings (FTP, SharePoint, Fuseki, AHG Central, import, encryption)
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

namespace AhgSettings\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * system information, services monitor, error log, plugins, cron jobs, jobs, audit, storage, LDAP, paths, webhooks and connector settings (FTP, SharePoint, Fuseki, AHG Central, import, encryption)
 *
 * Split out of SettingsController (shared code in SettingsControllerBase).
 */
class SystemSettingsController extends SettingsControllerBase
{
    public function systemInfo()
    {
        $menu = $this->buildMenu('system-info');
        $info = $this->service->getSystemInfo();

        return view('ahg-settings::system-info', compact('info', 'menu'));
    }

    public function services()
    {
        $menu = $this->buildMenu('services');
        $serviceChecks = [];

        // Check MySQL
        try {
            DB::select('SELECT 1');
            $serviceChecks['MySQL'] = ['status' => 'ok', 'message' => 'Connected'];
        } catch (\Exception $e) {
            $serviceChecks['MySQL'] = ['status' => 'error', 'message' => $e->getMessage()];
        }

        // Check the search engine (OpenSearch or Elasticsearch). Through the HTTP
        // client so a secured server gets its credentials (SearchHostAuth); the
        // host setting already carries its scheme.
        try {
            $esHost = rtrim((string) config('services.elasticsearch.host', 'http://localhost:9200'), '/');
            $info = \Illuminate\Support\Facades\Http::timeout(3)->get($esHost);
            $health = \Illuminate\Support\Facades\Http::timeout(3)->get($esHost.'/_cluster/health');
            if ($health->successful()) {
                $engine = ($info->json('version.distribution') === 'opensearch' ? 'OpenSearch' : 'Elasticsearch').' '.$info->json('version.number');
                $serviceChecks['Search engine'] = ['status' => $health->json('status') ?? 'ok', 'message' => $engine.' - cluster '.($health->json('cluster_name') ?? 'unknown').' ('.($health->json('status') ?? 'unknown').')'];
            } else {
                $serviceChecks['Search engine'] = ['status' => 'warning', 'message' => 'HTTP '.$health->status()];
            }
        } catch (\Exception $e) {
            $serviceChecks['Search engine'] = ['status' => 'error', 'message' => 'Not available'];
        }

        // Check disk space
        $free = disk_free_space('/');
        $total = disk_total_space('/');
        $usedPct = round((1 - $free / $total) * 100, 1);
        $serviceChecks['Disk space'] = [
            'status' => $usedPct > 90 ? 'error' : ($usedPct > 75 ? 'warning' : 'ok'),
            'message' => round($free / 1073741824, 1).' GB free ('.$usedPct.'% used)',
        ];

        // Check uploads directory
        $uploadsPath = config('heratio.uploads_path');
        $serviceChecks['Uploads directory'] = [
            'status' => is_writable($uploadsPath) ? 'ok' : 'error',
            'message' => is_writable($uploadsPath) ? 'Writable' : 'Not writable or missing',
        ];

        return view('ahg-settings::services', compact('serviceChecks', 'menu'));
    }

    /**
     * Audit Trail Settings - structured card view cloned from AtoM settingsSuccess.php.
     */
    public function auditSettings(Request $request)
    {
        $menu = $this->buildMenu('audit');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'audit')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $allKeys = [
                'audit_enabled', 'audit_views', 'audit_searches', 'audit_downloads',
                'audit_api_requests', 'audit_authentication', 'audit_sensitive_access',
                'audit_mask_sensitive', 'audit_ip_anonymize',
            ];
            $posted = $request->input('settings', []);
            foreach ($allKeys as $key) {
                $value = isset($posted[$key]) ? '1' : '0';
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'audit'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.ahg.audit')
                ->with('success', __('Audit Trail settings saved.'));
        }

        return view('ahg-settings::audit-settings', compact('menu', 'settings'));
    }

    /**
     * Background Jobs Settings - structured card view cloned from AtoM @case('jobs').
     */
    public function jobsSettings(Request $request)
    {
        $menu = $this->buildMenu('jobs');

        $allKeys = [
            'jobs_enabled', 'jobs_max_concurrent', 'jobs_timeout',
            'jobs_retry_attempts', 'jobs_cleanup_days',
            'jobs_notify_on_failure', 'jobs_notify_email',
        ];
        $checkboxKeys = ['jobs_enabled', 'jobs_notify_on_failure'];

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            foreach (DB::table('ahg_settings')->where('setting_group', 'jobs')->get() as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post') && Schema::hasTable('ahg_settings')) {
            $posted = $request->input('settings', []);
            foreach ($allKeys as $key) {
                $value = in_array($key, $checkboxKeys)
                    ? (isset($posted[$key]) ? 'true' : 'false')
                    : ($posted[$key] ?? '');
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'jobs'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.ahg.jobs')
                ->with('success', __('Background Jobs settings saved.'));
        }

        return view('ahg-settings::jobs-settings', compact('menu', 'settings'));
    }

    // ─── 14. Storage Service ────────────────────────────────────────────
    public function storageService(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('storage-service');

        $settingNames = [
            'storage_service_url',
            'storage_service_api_key',
            'storage_service_username',
            'storage_service_type',
            'storage_service_enabled',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.storage-service')->with('success', __('Storage service settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::storage-service', compact('settings', 'menu'));
    }

    /**
     * Error Log management page.
     */
    public function errorLog(Request $request)
    {
        // Handle POST actions
        if ($request->isMethod('post')) {
            $authUser = \Illuminate\Support\Facades\Auth::id();

            if ($request->filled('resolve_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('resolve_id'))
                    ->update(['resolved_at' => now(), 'resolved_by' => $authUser, 'is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('Error resolved.'));
            }

            if ($request->filled('reopen_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('reopen_id'))
                    ->update(['resolved_at' => null, 'resolved_by' => null]);

                return redirect()->route('settings.error-log')->with('success', __('Error reopened.'));
            }

            if ($request->has('mark_read')) {
                DB::table('ahg_error_log')
                    ->where('is_read', 0)
                    ->update(['is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('All errors marked as read.'));
            }

            if ($request->has('resolve_all')) {
                DB::table('ahg_error_log')
                    ->whereNull('resolved_at')
                    ->update(['resolved_at' => now(), 'resolved_by' => $authUser, 'is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('All open errors resolved.'));
            }

            if ($request->has('clear_old')) {
                $days = max(1, (int) $request->input('clear_days', 30));
                DB::table('ahg_error_log')
                    ->where('created_at', '<', DB::raw("DATE_SUB(NOW(), INTERVAL {$days} DAY)"))
                    ->delete();

                return redirect()->route('settings.error-log')->with('success', __('Errors older than :count days cleared.', ['count' => $days]));
            }

            if ($request->filled('delete_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('delete_id'))
                    ->delete();

                return redirect()->route('settings.error-log')->with('success', __('Error deleted.'));
            }

            return redirect()->route('settings.error-log');
        }

        // GET: Query with filters
        $statusFilter = $request->get('status', 'open');
        $levelFilter = $request->get('level', '');
        $searchFilter = $request->get('search', '');
        $page = max(1, (int) $request->get('page', 1));
        $limit = 25;

        $query = DB::table('ahg_error_log')
            ->where('url', 'LIKE', '%'.$request->getHost().'%');

        if ($statusFilter === 'open') {
            $query->whereNull('resolved_at');
        } elseif ($statusFilter === 'resolved') {
            $query->whereNotNull('resolved_at');
        }
        // 'all' shows both open and resolved - no filter needed

        if ($levelFilter) {
            $query->where('level', $levelFilter);
        }

        if ($searchFilter) {
            $query->where(function ($q) use ($searchFilter) {
                $q->where('message', 'like', "%{$searchFilter}%")
                    ->orWhere('url', 'like', "%{$searchFilter}%")
                    ->orWhere('file', 'like', "%{$searchFilter}%")
                    ->orWhere('exception_class', 'like', "%{$searchFilter}%");
            });
        }

        $total = (clone $query)->count();
        $totalPages = $limit > 0 ? (int) ceil($total / $limit) : 1;

        $entries = $query
            ->orderByDesc('created_at')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        // Stats (scoped to this instance)
        $hostFilter = fn ($q) => $q->where('url', 'LIKE', '%'.$request->getHost().'%');
        $openCount = DB::table('ahg_error_log')->where($hostFilter)->whereNull('resolved_at')->count();
        $resolvedCount = DB::table('ahg_error_log')->where($hostFilter)->whereNotNull('resolved_at')->count();
        $unreadCount = DB::table('ahg_error_log')->where($hostFilter)->where('is_read', 0)->count();
        $todayCount = DB::table('ahg_error_log')->where($hostFilter)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        return view('ahg-settings::errorLog', [
            'entries' => $entries,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => $totalPages,
            'openCount' => $openCount,
            'resolvedCount' => $resolvedCount,
            'unreadCount' => $unreadCount,
            'todayCount' => $todayCount,
            'filters' => [
                'status' => $statusFilter,
                'level' => $levelFilter,
                'search' => $searchFilter,
            ],
        ]);
    }

    /**
     * Pre-enable installation check. The GUI "enable" action only flips
     * atom_plugin.is_enabled; it does not run composer or the plugin's
     * install.sql. A plugin may define record_check_query - a SELECT probe over
     * its own tables. If that probe throws, the schema is not installed and
     * enabling the plugin would break its pages, so we block with a message.
     * Returns an error string to block the enable, or null when it is safe (or
     * cannot be determined) to enable.
     */
    private function pluginInstallationError(object $plugin): ?string
    {
        $probe = trim((string) ($plugin->record_check_query ?? ''));
        if ($probe !== '' && stripos($probe, 'select') === 0) {
            try {
                DB::select($probe);
            } catch (\Throwable $e) {
                return 'plugin schema not installed. Run the plugin installation first.';
            }
        }

        return null;
    }

    public function plugins(Request $request)
    {
        if ($request->isMethod('post')) {
            $action = $request->input('plugin_action');
            $pluginName = $request->input('plugin_name');

            if ($action && $pluginName) {
                $plugin = DB::table('atom_plugin')->where('name', $pluginName)->first();

                if ($plugin && $action === 'enable') {
                    // Enabling only flips a flag; it does NOT install code or schema.
                    // Block (with a message) if the plugin's backing schema is absent,
                    // so we never surface a plugin that would then break its pages.
                    if ($err = $this->pluginInstallationError($plugin)) {
                        return redirect()->route('settings.plugins')
                            ->with('error', __('Cannot enable ":plugin": :error', ['plugin' => $pluginName, 'error' => $err]));
                    }

                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['is_enabled' => 1, 'enabled_at' => now(), 'updated_at' => now()]);

                    return redirect()->route('settings.plugins')->with('success', __('Plugin ":plugin" enabled.', ['plugin' => $pluginName]));
                }

                if ($plugin && $action === 'disable') {
                    if ($plugin->is_core || $plugin->is_locked) {
                        return redirect()->route('settings.plugins')
                            ->with('error', __('Cannot disable ":plugin": :reason', ['plugin' => $pluginName, 'reason' => __($plugin->is_core ? 'core plugin' : 'plugin is locked')]));
                    }
                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['is_enabled' => 0, 'disabled_at' => now(), 'updated_at' => now()]);

                    return redirect()->route('settings.plugins')->with('success', __('Plugin ":plugin" disabled.', ['plugin' => $pluginName]));
                }

                // Issue #40 follow-up: admin-only toggle. When set, non-admin users
                // never see this plugin in nav (regardless of user_plugin_grant).
                if ($plugin && in_array($action, ['lock-to-admins', 'unlock-for-users'], true)) {
                    $adminOnly = $action === 'lock-to-admins' ? 1 : 0;
                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['admin_only' => $adminOnly, 'updated_at' => now()]);
                    $msg = $adminOnly ? __('now admin-only - non-admins will not see it')
                                      : __('available to non-admins (subject to per-user grants)');

                    return redirect()->route('settings.plugins')
                        ->with('success', __('Plugin ":plugin" is :message.', ['plugin' => $pluginName, 'message' => $msg]));
                }
            }

            return redirect()->route('settings.plugins');
        }

        $plugins = DB::table('atom_plugin')->orderBy('name')->get()->map(function ($p) {
            $p->category = $p->category ?? 'other';
            if (str_starts_with($p->name, 'ahg') && ! in_array($p->category, ['core', 'theme'])) {
                $p->category = 'ahg';
            }

            return $p;
        });

        $categories = [
            'core' => ['label' => 'Core Plugins', 'icon' => 'fa-cube', 'class' => 'primary'],
            'admin' => ['label' => 'Admin & Settings', 'icon' => 'fa-cogs', 'class' => 'dark'],
            'theme' => ['label' => 'Themes', 'icon' => 'fa-palette', 'class' => 'info'],
            'ahg' => ['label' => 'AHG Extensions', 'icon' => 'fa-puzzle-piece', 'class' => 'success'],
            'integration' => ['label' => 'Integrations', 'icon' => 'fa-plug', 'class' => 'warning'],
            'other' => ['label' => 'Other', 'icon' => 'fa-ellipsis-h', 'class' => 'secondary'],
        ];

        return view('ahg-settings::plugins', compact('plugins', 'categories'));
    }

    /**
     * Cron Jobs management page - interactive DB-driven scheduler.
     */
    public function cronJobs(\AhgCore\Services\CronSchedulerService $service)
    {
        $menu = $this->buildMenu('cron-jobs');
        $categories = $service->getAllGrouped();
        $stats = $service->getStats();

        return view('ahg-settings::cron-jobs', compact('categories', 'stats', 'menu'));
    }

    /**
     * Toggle a cron schedule enabled/disabled.
     */
    public function cronJobToggle(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $service->toggleEnabled($id, ! $schedule->is_enabled);
        $state = $schedule->is_enabled ? 'disabled' : 'enabled';

        return back()->with('success', __('Job ":name" :state.', ['name' => $schedule->name, 'state' => __($state)]));
    }

    /**
     * Update a cron schedule's settings.
     */
    public function cronJobUpdate(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $validated = $request->validate([
            'cron_expression' => ['required', 'string', 'max:60'],
            'timeout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'notify_on_failure' => ['nullable'],
            'notify_email' => ['nullable', 'email', 'max:200'],
        ]);

        $validated['notify_on_failure'] = $request->has('notify_on_failure');

        $service->updateSchedule($id, $validated);

        return back()->with('success', __('Job ":name" updated.', ['name' => $schedule->name]));
    }

    /**
     * Run a single cron job immediately.
     */
    public function cronJobRunNow(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $result = $service->runSingle($schedule);

        if ($result['status'] === 'success') {
            return back()->with('success', __('Job ":name" completed in :duration ms.', ['name' => $schedule->name, 'duration' => $result['duration_ms']]));
        }

        return back()->with('error', __('Job ":name" failed after :duration ms.', ['name' => $schedule->name, 'duration' => $result['duration_ms']]));
    }

    /**
     * Re-seed all default cron schedules.
     */
    public function cronJobSeed(\Illuminate\Http\Request $request, \AhgCore\Services\CronSchedulerService $service)
    {
        $reset = $request->has('reset');
        $count = $service->seedDefaults($reset);

        $msg = $reset ? __('Reset :count schedules to defaults.', ['count' => $count]) : __('Seeded :count schedule entries (new only).', ['count' => $count]);

        return back()->with('success', $msg);
    }

    // ─── LDAP ──────────────────────────────────────────────────────────
    public function ldap(Request $request)
    {
        // heratio#1474 / #1531: LDAP settings are not translatable text, so they
        // are kept in one culture ('en'), which the sign-in reads.
        $culture = 'en';
        $menu = $this->buildMenu('ldap');

        $settingNames = ['ldapEnabled', 'ldapHost', 'ldapPort', 'ldapEncryption', 'ldapBaseDn', 'ldapBindAttribute',
            'ldapEmailAttribute', 'ldapServiceBindDn', 'ldapServiceBindPassword'];

        if ($request->isMethod('post')) {
            $encryptions = \AhgCore\Support\DropdownOptions::codes('ldap_encryption', ['starttls', 'ldaps', 'none']);
            foreach ($settingNames as $name) {
                $value = (string) $request->input("settings.{$name}", '');
                if ($name === 'ldapEnabled') {
                    $value = $request->boolean('settings.ldapEnabled') ? '1' : '0';
                } elseif ($name === 'ldapEncryption' && ! in_array($value, $encryptions, true)) {
                    $value = 'starttls';
                } elseif ($name === 'ldapServiceBindPassword' && trim($value) === '') {
                    continue; // write-only: blank keeps the stored password
                }
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.ldap')->with('success', __('LDAP settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }
        $settings['ldapPort'] = $settings['ldapPort'] ?: '389';
        $settings['ldapBindAttribute'] = $settings['ldapBindAttribute'] ?: 'uid';
        $settings['ldapEncryption'] = $settings['ldapEncryption'] ?: 'starttls';
        $settings['ldapEmailAttribute'] = $settings['ldapEmailAttribute'] ?: 'mail';
        // Never send the stored service password back to the browser.
        $settings['ldapServiceBindPasswordSet'] = $settings['ldapServiceBindPassword'] !== '';
        unset($settings['ldapServiceBindPassword']);

        return view('ahg-settings::ldap', compact('settings', 'menu'));
    }

    // ─── Paths ─────────────────────────────────────────────────────────
    public function paths(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('paths');
        $settingNames = ['bulk', 'bulk_index', 'bulk_optimize_index', 'bulk_rename'];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $this->service->saveSetting($name, null, $request->input("settings.{$name}", ''), $culture);
            }

            return redirect()->route('settings.paths')->with('success', __('Paths saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::paths', compact('settings', 'menu'));
    }

    // ─── Webhooks ──────────────────────────────────────────────────────
    public function webhooks(Request $request)
    {
        $menu = $this->buildMenu('webhooks');

        $webhooks = collect();
        $service = app(\AhgApi\Services\WebhookService::class);
        $validEvents = $service->getValidEvents();
        $validEntityTypes = $service->getValidEntityTypes();
        if (Schema::hasTable('ahg_webhook')) {
            if ($request->isMethod('post')) {
                return $this->saveWebhook($request, $validEvents, $validEntityTypes);
            }
            // delivery_count is rendered on this list and was never computed,
            // so every webhook showed 0 deliveries however many it had (#1478).
            $webhookQuery = DB::table('ahg_webhook')->select('ahg_webhook.*');
            if (Schema::hasTable('ahg_webhook_delivery')) {
                $webhookQuery->selectSub(
                    DB::table('ahg_webhook_delivery')
                        ->whereColumn('ahg_webhook_delivery.webhook_id', 'ahg_webhook.id')
                        ->selectRaw('COUNT(*)'),
                    'delivery_count'
                );
            }
            $webhookQuery->leftJoin('user as owner', 'owner.id', '=', 'ahg_webhook.user_id')
                ->addSelect('owner.username as user_name', 'owner.active as owner_active');
            $webhooks = $webhookQuery->orderBy('name')->get()->map(function ($w) {
                $w->events = json_decode((string) $w->events, true) ?: [];
                $w->entity_types = json_decode((string) $w->entity_types, true) ?: [];
                // Audit H-09: delivery needs an active owner and at least one
                // entity type. Rows made before the form asked for them have
                // neither and never deliver; they are flagged, not guessed at.
                $w->no_owner = $w->user_name === null;
                $w->no_entity_types = $w->entity_types === [];

                return $w;
            });
        }

        return view('ahg-settings::webhooks', compact('menu', 'webhooks', 'validEvents', 'validEntityTypes'));
    }

    /**
     * Create, edit or delete a webhook from the admin page. Audit H-09: the
     * saving admin becomes the owner (user_id), whose access is re-checked at
     * every delivery, and entity types are required, since a subscription
     * without either never delivers.
     */
    private function saveWebhook(Request $request, array $validEvents, array $validEntityTypes)
    {
        $id = (int) $request->input('webhook_id', 0);

        if ($request->input('op') === 'delete' && $id > 0) {
            DB::table('ahg_webhook')->where('id', $id)->delete();

            return redirect()->route('settings.webhooks')->with('success', __('Webhook deleted.'));
        }

        $input = $request->validate([
            'name' => 'required|string|max:100',
            'url' => 'required|url|max:500',
            'events' => 'required|array|min:1',
            'events.*' => 'in:'.implode(',', $validEvents),
            'entity_types' => 'required|array|min:1',
            'entity_types.*' => 'in:'.implode(',', $validEntityTypes),
        ]);

        $row = [
            'user_id' => (int) auth()->id(),
            'name' => $input['name'],
            'url' => $input['url'],
            'events' => json_encode(array_values($input['events'])),
            'entity_types' => json_encode(array_values($input['entity_types'])),
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'updated_at' => now(),
        ];

        if ($id > 0) {
            abort_unless(DB::table('ahg_webhook')->where('id', $id)->exists(), 404);
            // A re-enabled webhook starts again from a clean failure count.
            DB::table('ahg_webhook')->where('id', $id)->update($row + ($row['is_active'] ? ['failure_count' => 0] : []));

            return redirect()->route('settings.webhooks')->with('success', __('Webhook saved. You are now its owner.'));
        }

        $secret = \Illuminate\Support\Str::random(64);
        DB::table('ahg_webhook')->insert($row + [
            'secret' => $secret,
            'failure_count' => 0,
            'created_at' => now(),
        ]);

        return redirect()->route('settings.webhooks')
            ->with('success', __('Webhook created.'))
            ->with('webhook_secret', $secret);
    }

    // ─── AHG Import Settings ───────────────────────────────────────────
    public function ahgImportSettings(Request $request)
    {
        $menu = $this->buildMenu('ahg-import');

        if ($request->isMethod('post') && $request->hasFile('settings_file')) {
            $file = $request->file('settings_file');
            $content = json_decode(file_get_contents($file->getRealPath()), true);
            if (is_array($content) && Schema::hasTable('ahg_settings')) {
                foreach ($content as $key => $value) {
                    DB::table('ahg_settings')->updateOrInsert(
                        ['setting_key' => $key],
                        ['setting_value' => is_array($value) ? json_encode($value) : $value]
                    );
                }

                return redirect()->route('settings.ahg-import')->with('success', __('Settings imported successfully.'));
            }

            return redirect()->route('settings.ahg-import')->with('error', __('Invalid JSON file.'));
        }

        return view('ahg-settings::ahg-import-settings', compact('menu'));
    }

    // ─── AHG Integration ───────────────────────────────────────────────
    public function ahgIntegration(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('ahg-integration');
        $testResult = null;

        $settingNames = ['ahg_central_enabled', 'ahg_central_error_sync', 'ahg_central_api_url', 'ahg_central_api_key', 'ahg_central_site_id'];

        // Per-key lock state from ahg_settings.is_locked. The AHG Central
        // feature ships its settings rows with is_locked=1 because no
        // consumer reads them yet (see GitHub issue #67). The lock keeps the
        // form visible (user can see the planned shape) but refuses writes
        // so a flag the codebase can't honour cannot be flipped on.
        $lockedKeys = \Illuminate\Support\Facades\DB::table('ahg_settings')
            ->whereIn('setting_key', $settingNames)
            ->where('is_locked', 1)
            ->pluck('setting_key')
            ->all();
        $allLocked = count($lockedKeys) === count($settingNames);

        if ($request->isMethod('post')) {
            if ($allLocked) {
                return redirect()->route('settings.ahg-integration')
                    ->with('error', __('AHG Central is under construction - settings are locked and cannot be changed.'));
            }

            foreach ($settingNames as $name) {
                if (in_array($name, $lockedKeys, true)) {
                    continue;
                }
                $this->service->saveSetting($name, null, $request->input("settings.{$name}", ''), $culture);
            }

            if ($request->input('action') === 'test') {
                $testResult = ['success' => false, 'message' => 'Connection test not yet implemented.'];
                $url = $request->input('settings.ahg_central_api_url', '');
                if (! empty($url)) {
                    try {
                        // #1395(C) - SSRF guard on the request-controlled Central URL
                        // before pinging; redirects off so a 30x cannot rebind to a
                        // private IP after the check.
                        // H-16: curlOptions() validates and pins the checked IPs.
                        $pinned = app(\AhgCore\Services\SsrfGuard::class)->curlOptions($url.'/ping');
                        $ch = curl_init($url.'/ping');
                        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false] + $pinned);
                        $resp = curl_exec($ch);
                        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        $testResult = $code === 200
                            ? ['success' => true, 'message' => 'Connected successfully.']
                            : ['success' => false, 'message' => "HTTP {$code} response."];
                    } catch (\Exception $e) {
                        $testResult = ['success' => false, 'message' => $e->getMessage()];
                    }
                }
            } else {
                return redirect()->route('settings.ahg-integration')->with('notice', __('AHG Central integration settings saved.'));
            }
        }

        // Read live values from ahg_settings (where the lock + values live)
        // rather than from the i18n-scoped setting table (which is empty for
        // these keys). Falls back to the original setting-table read for
        // anything not present in ahg_settings.
        $ahgRows = \Illuminate\Support\Facades\DB::table('ahg_settings')
            ->whereIn('setting_key', $settingNames)
            ->pluck('setting_value', 'setting_key')
            ->all();
        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $ahgRows[$name] ?? ($this->service->getSetting($name, null, $culture) ?? '');
        }
        $settings['ahg_central_api_url'] = $settings['ahg_central_api_url'] ?: 'https://central.theahg.co.za/api/v1';
        $settings['ahg_central_site_id'] = $settings['ahg_central_site_id'] ?? '';

        return view('ahg-settings::ahg-integration', compact('menu', 'settings', 'testResult', 'lockedKeys', 'allLocked'));
    }

    /**
     * Encryption Settings - XChaCha20 encryption configuration.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('encryption').
     */
    public function encryptionSettings(Request $request)
    {
        $menu = $this->buildMenu('encryption');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'encryption')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'encryption_enabled',
                'encryption_encrypt_derivatives',
                'encryption_field_contact_details',
                'encryption_field_financial_data',
                'encryption_field_donor_information',
                'encryption_field_personal_notes',
                'encryption_field_access_restrictions',
            ];
            $checkboxes = $keys; // all are checkboxes

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'encryption'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.encryption')
                ->with('notice', __('Encryption settings saved.'));
        }

        return view('ahg-settings::encryption-settings', compact('menu', 'settings'));
    }

    /**
     * FTP Settings - FTP/SFTP upload connection settings.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('ftp').
     */
    public function ftpSettings(Request $request)
    {
        $menu = $this->buildMenu('ftp');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'ftp')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'ftp_protocol',
                'ftp_host',
                'ftp_port',
                'ftp_username',
                'ftp_password',
                'ftp_remote_path',
                'ftp_disk_path',
                'ftp_passive_mode',
            ];
            $checkboxes = ['ftp_passive_mode'];

            foreach ($keys as $key) {
                // Skip blank password to keep current value
                if ($key === 'ftp_password' && $request->input($key, '') === '') {
                    continue;
                }

                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - encrypt secrets at rest (ftp_password) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'ftp'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.ftp')
                ->with('notice', __('FTP/SFTP settings saved.'));
        }

        return view('ahg-settings::ftp-settings', compact('menu', 'settings'));
    }

    /**
     * SharePoint Integration Settings - Mirror of AtoM ahgSettingsPlugin
     *
     * @case('sharepoint'). Backed by ahg/sharepoint package.
     */
    public function sharePointSettings(Request $request)
    {
        $menu = $this->buildMenu('sharepoint');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')->where('setting_group', 'sharepoint')->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $checkboxes = [
                'sharepoint_enabled',
                'sharepoint_records_handoff_enabled',
                'sharepoint_federated_search_enabled',
                'sharepoint_m365_search_enabled',
                'sharepoint_inherit_ai_defaults',
                'sharepoint_push_user_create_enabled',
            ];
            $textKeys = [
                'webhook_public_url',
                'retention_label_map',
            ];

            foreach ($checkboxes as $key) {
                $value = $request->has($key) ? 'true' : 'false';
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'sharepoint'],
                    ['setting_value' => $value, 'updated_at' => now()],
                );
                $settings[$key] = $value;
            }
            foreach ($textKeys as $key) {
                $value = (string) $request->input($key, '');
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'sharepoint'],
                    ['setting_value' => $value, 'updated_at' => now()],
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.sharepoint')
                ->with('notice', __('SharePoint settings saved.'));
        }

        return view('ahg-settings::sharepoint-settings', compact('menu', 'settings'));
    }

    /**
     * Fuseki Settings - Fuseki/RIC triplestore connection and sync.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('fuseki').
     */
    public function fusekiSettings(Request $request)
    {
        $menu = $this->buildMenu('fuseki');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'fuseki')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'fuseki_endpoint',
                'fuseki_username',
                'fuseki_password',
                'fuseki_sync_enabled',
                'fuseki_queue_enabled',
                'fuseki_sync_on_save',
                'fuseki_sync_on_delete',
                'fuseki_cascade_delete',
                'fuseki_batch_size',
                'fuseki_integrity_schedule',
                'fuseki_orphan_retention_days',
                'ric_show_in_nav',
            ];
            $checkboxes = [
                'ric_show_in_nav',
                'fuseki_sync_enabled',
                'fuseki_queue_enabled',
                'fuseki_sync_on_save',
                'fuseki_sync_on_delete',
                'fuseki_cascade_delete',
            ];

            foreach ($keys as $key) {
                // Skip blank password to keep current value
                if ($key === 'fuseki_password' && $request->input($key, '') === '') {
                    continue;
                }

                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - encrypt secrets at rest (fuseki_password) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'fuseki'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.fuseki')
                ->with('notice', __('Fuseki settings saved.'));
        }

        return view('ahg-settings::fuseki-settings', compact('menu', 'settings'));
    }

    /**
     * Test Connection on the Fuseki page (the button was drawn disabled with nothing behind it).
     * Uses what is in the form, falling back to the saved settings (FusekiEndpoint decrypts the
     * saved password), and asks Fuseki's admin API for its datasets: that answers only to a valid
     * login, so it proves the address, the login and the dataset in one call. Never echoes the password.
     */
    public function fusekiTest(Request $request): \Illuminate\Http\JsonResponse
    {
        $saved = class_exists(\AhgRic\Support\FusekiEndpoint::class)
            ? app(\AhgRic\Support\FusekiEndpoint::class)->resolve()
            : ['url' => null, 'dataset' => null, 'user' => null, 'pass' => null];
        $url = $saved['url'];
        $dataset = $saved['dataset'];
        $endpoint = trim((string) $request->input('fuseki_endpoint', ''));
        if ($endpoint !== '' && ($p = parse_url($endpoint)) && ! empty($p['host'])) {
            $url = ($p['scheme'] ?? 'http').'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
            $dataset = trim((string) ($p['path'] ?? ''), '/') ?: $dataset;
        }
        $user = trim((string) $request->input('fuseki_username', '')) ?: (string) $saved['user'];
        $pass = (string) $request->input('fuseki_password', '') ?: (string) $saved['pass'];
        if (! $url) {
            return response()->json(['ok' => false, 'message' => __('No Fuseki endpoint is set.')]);
        }
        try {
            $r = \Illuminate\Support\Facades\Http::withBasicAuth($user, $pass)->timeout(5)->acceptJson()->get(rtrim($url, '/').'/$/datasets');
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => __('Fuseki could not be reached at :url.', ['url' => $url])]);
        }
        if (in_array($r->status(), [401, 403], true)) {
            return response()->json(['ok' => false, 'message' => __('Fuseki answered, but refused the username or password.')]);
        }
        if (! $r->successful()) {
            return response()->json(['ok' => false, 'message' => __('Fuseki answered with HTTP :code.', ['code' => $r->status()])]);
        }
        $names = array_map(fn ($d) => ltrim((string) ($d['ds.name'] ?? ''), '/'), $r->json('datasets') ?? []);
        if ($dataset && ! in_array($dataset, $names, true)) {
            return response()->json(['ok' => false, 'message' => __('Login accepted, but there is no dataset named :ds.', ['ds' => $dataset])]);
        }

        return response()->json(['ok' => true, 'message' => __('Connected: login accepted and dataset :ds found.', ['ds' => $dataset ?: '-'])]);
    }
}
