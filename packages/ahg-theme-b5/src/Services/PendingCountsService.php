<?php

/**
 * PendingCountsService - Service for Heratio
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

namespace AhgThemeB5\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The badge counts and notification bars in the header (admin menu, user menu,
 * admin notification bars). They were about fifteen COUNT queries run from
 * Blade on every page; now they are read once per request and cached for a
 * minute: the admin figures once for all administrators (per host, since the
 * error-log count is per host), the assigned-task count per user.
 */
class PendingCountsService
{
    public const TTL = 60;

    /** @var array<string, array> per-request memo */
    private array $memo = [];

    /**
     * @return array{
     *   researchers:int, bookings:int, submissions:int, duplicates:int, doi:int, drafts:int,
     *   securityAccess:int, accessRequests:int, errorJobs:int, unreadErrors:int, latestError:?string,
     *   seesErrorBanner:bool, spectrumTasks:int, tables:array<string,bool>
     * }
     */
    public function forUser($user, bool $isAdmin): array
    {
        $userId = (int) ($user->id ?? 0);
        $key = $userId.':'.($isAdmin ? 1 : 0);
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }

        $out = self::empty();
        if ($userId) {
            $out['spectrumTasks'] = (int) Cache::remember('ahg:pending:tasks:'.$userId, self::TTL, fn () => self::safe(
                fn () => \AhgSpectrum\Services\SpectrumNotificationService::getActiveTaskCount($userId)
            ));
        }
        if ($userId && $isAdmin) {
            $host = (string) request()->getHost();
            $out = array_merge($out, Cache::remember('ahg:pending:admin:'.$host, self::TTL, fn () => self::adminCounts($host)));

            // error_banner_users (comma-separated email addresses) limits the
            // error bar to those logins; empty = every administrator.
            $bannerFor = array_filter(array_map(fn ($e) => strtolower(trim($e)),
                explode(',', (string) AhgSettingsService::get('error_banner_users', ''))));
            $out['seesErrorBanner'] = ! $bannerFor || in_array(strtolower((string) ($user->email ?? '')), $bannerFor, true);
        }

        return $this->memo[$key] = $out;
    }

    public static function empty(): array
    {
        return [
            'researchers' => 0, 'bookings' => 0, 'submissions' => 0, 'duplicates' => 0, 'doi' => 0, 'drafts' => 0,
            'securityAccess' => 0, 'accessRequests' => 0, 'errorJobs' => 0, 'unreadErrors' => 0, 'latestError' => null,
            'seesErrorBanner' => false, 'spectrumTasks' => 0,
            'tables' => [
                'ahg_strongroom' => false, 'ahg_storage_location' => false, 'ahg_exhibition_space' => false,
                'ahg_workflow' => false, 'ahg_spectrum_object_compliance' => false,
            ],
        ];
    }

    private static function adminCounts(string $host): array
    {
        $count = fn (string $table, callable $where) => self::safe(
            fn () => Schema::hasTable($table) ? $where(DB::table($table))->count() : 0
        );
        $pending = fn ($q) => $q->where('status', 'pending');

        $out = [
            'researchers' => $count('research_researcher', $pending),
            'bookings' => $count('research_booking', $pending),
            'submissions' => $count('researcher_submission', fn ($q) => $q->whereIn('status', ['submitted', 'under_review'])),
            'duplicates' => $count('ahg_duplicate_detection', $pending),
            'doi' => $count('ahg_doi_queue', $pending),
            'drafts' => $count('ahg_translation_draft', fn ($q) => $q->where('status', 'draft')),
            'securityAccess' => $count('security_access_request', $pending),
            'accessRequests' => $count('access_request', $pending),
            'errorJobs' => $count('job', fn ($q) => $q->where('status_id', 167)),
            'unreadErrors' => 0,
            'latestError' => null,
            'tables' => [],
        ];

        // Unread error log entries for this host only (Heratio's own errors).
        $errors = fn () => DB::table('ahg_error_log')->where('is_read', 0)->where('url', 'LIKE', '%'.$host.'%')
            ->where(\AhgSettings\Controllers\SystemSettingsController::notInfo(...)); // info notes are not errors
        $out['unreadErrors'] = self::safe(fn () => $errors()->count());
        if ($out['unreadErrors'] > 0) {
            try {
                $out['latestError'] = (string) ($errors()->orderByDesc('created_at')->value('message') ?? '');
            } catch (\Throwable $e) {
                $out['latestError'] = null;
            }
        }

        foreach (array_keys(self::empty()['tables']) as $table) {
            try {
                $out['tables'][$table] = Schema::hasTable($table);
            } catch (\Throwable $e) {
                $out['tables'][$table] = false;
            }
        }

        return $out;
    }

    /** A badge count that fails (table missing, column renamed) shows as no badge, as before. */
    private static function safe(callable $fn): int
    {
        try {
            return (int) $fn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
