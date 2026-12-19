<?php

/**
 * StatisticsController - Controller for Heratio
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

namespace AhgStatistics\Controllers;

use AhgStatistics\Services\StatisticsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use AhgCore\Support\I18nFallback;

class StatisticsController extends Controller
{
    protected StatisticsService $service;

    public function __construct()
    {
        $this->service = new StatisticsService;
    }

    public function dashboard(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $stats = $this->service->getDashboardStats($startDate, $endDate);
        $topItems = $this->service->getTopItems('view', 10, $startDate, $endDate);
        $topDownloads = $this->service->getTopItems('download', 10, $startDate, $endDate);
        $geoStats = array_slice($this->service->getGeographicStats($startDate, $endDate), 0, 10);
        $viewsData = $this->service->getViewsOverTime($startDate, $endDate);
        $repositories = $this->service->getRepositoryOptions();

        return view('ahg-statistics::dashboard', compact('stats', 'topItems', 'topDownloads', 'geoStats', 'viewsData', 'startDate', 'endDate', 'repositories'));
    }

    /** heratio#1772: requests, approvals and releases. */
    public function requests(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());
        $request->merge(['start' => $startDate, 'end' => $endDate])->validate(['start' => 'date', 'end' => 'date']);

        $data = $this->service->getRequestStats($startDate, $endDate);

        return view('ahg-statistics::requests', compact('data', 'startDate', 'endDate'));
    }

    public function views(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());
        $groupBy = $request->get('group', 'day');

        $data = $this->service->getViewsOverTime($startDate, $endDate, $groupBy);

        return view('ahg-statistics::views', compact('data', 'startDate', 'endDate', 'groupBy'));
    }

    public function downloads(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $data = $this->service->getDownloadsOverTime($startDate, $endDate);
        $topDownloads = $this->service->getTopItems('download', 50, $startDate, $endDate);

        return view('ahg-statistics::downloads', compact('data', 'topDownloads', 'startDate', 'endDate'));
    }

    public function topItems(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());
        $eventType = $request->get('type', 'view');
        $limit = max(1, min((int) $request->get('limit', 50), 500));

        $items = $this->service->getTopItems($eventType, $limit, $startDate, $endDate);

        return view('ahg-statistics::top-items', compact('items', 'startDate', 'endDate', 'eventType', 'limit'));
    }

    public function geographic(Request $request)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $data = $this->service->getGeographicStats($startDate, $endDate);

        return view('ahg-statistics::geographic', compact('data', 'startDate', 'endDate'));
    }

    public function item(Request $request)
    {
        $objectId = (int) $request->get('object_id');
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $culture = app()->getLocale();
        $object = \Illuminate\Support\Facades\DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->where('io.id', $objectId)
            ->select('io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
            ->first();

        abort_unless($object, 404, 'Object not found');

        $stats = $this->service->getItemStats($objectId, $startDate, $endDate);

        return view('ahg-statistics::item', compact('object', 'stats', 'startDate', 'endDate'));
    }

    public function repository(Request $request, int $id)
    {
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $culture = app()->getLocale();
        $repository = \Illuminate\Support\Facades\DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', $culture))
            ->where('a.id', $id)
            ->select('a.id', I18nFallback::col('ai', 'authorized_form_of_name', 'name'))
            ->first();

        abort_unless($repository, 404, 'Repository not found');

        $stats = $this->service->getRepositoryStats($id, $startDate, $endDate);

        return view('ahg-statistics::repository', compact('repository', 'stats', 'startDate', 'endDate'));
    }

    public function admin(Request $request)
    {
        if ($request->isMethod('post')) {
            $settings = [
                'retention_days', 'geoip_enabled', 'geoip_database_path',
                'bot_filtering_enabled', 'anonymize_ip', 'exclude_admin_views',
            ];

            foreach ($settings as $key) {
                $value = $request->get($key, '0');
                $this->service->setConfig($key, $value);
            }

            return redirect()->route('statistics.admin')->with('notice', __('Settings saved'));
        }

        $config = [
            'retention_days' => $this->service->getConfig('retention_days', 90),
            'geoip_enabled' => $this->service->getConfig('geoip_enabled', true),
            'geoip_database_path' => $this->service->getConfig('geoip_database_path', '/usr/share/GeoIP/GeoLite2-City.mmdb'),
            'bot_filtering_enabled' => $this->service->getConfig('bot_filtering_enabled', true),
            'anonymize_ip' => $this->service->getConfig('anonymize_ip', true),
            'exclude_admin_views' => $this->service->getConfig('exclude_admin_views', true),
        ];

        $dbStats = [
            'raw_events' => \Illuminate\Support\Facades\DB::table('ahg_usage_event')->count(),
            'daily_aggregates' => \Illuminate\Support\Facades\DB::table('ahg_statistics_daily')->count(),
            'monthly_aggregates' => \Illuminate\Support\Facades\DB::table('ahg_statistics_monthly')->count(),
            'bot_patterns' => \Illuminate\Support\Facades\DB::table('ahg_bot_list')->count(),
        ];

        return view('ahg-statistics::admin', compact('config', 'dbStats'));
    }

    public function bots(Request $request)
    {
        if ($request->isMethod('post')) {
            $action = $request->get('form_action');

            if ($action === 'add') {
                $this->service->addBot($request->only(['name', 'pattern', 'category']));
            } elseif ($action === 'delete') {
                $this->service->deleteBot((int) $request->get('id'));
            }

            return redirect()->route('statistics.bots')->with('notice', __('Bot list updated'));
        }

        $bots = $this->service->getBotList();

        return view('ahg-statistics::bots', compact('bots') + [
            'botCategoryOptions' => \AhgCore\Support\DropdownOptions::resolve('statistics_bot_category', []),
        ]);
    }

    public function export(Request $request)
    {
        $type = $request->get('type', 'views');
        $startDate = $request->get('start', now()->subDays(30)->toDateString());
        $endDate = $request->get('end', now()->toDateString());

        $request->merge(['type' => $type, 'start' => $startDate, 'end' => $endDate])
            ->validate(['type' => 'in:views,downloads,top_items,geographic', 'start' => 'date', 'end' => 'date']);

        $csv = $this->service->exportToCsv($type, $startDate, $endDate, $request->get('event') === 'download' ? 'download' : 'view',
            max(1, min((int) $request->get('limit', 500), 500)), (string) $request->get('group', 'day'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"statistics_{$type}_{$startDate}_{$endDate}.csv\"",
        ]);
    }

    /**
     * Handle POST actions for statistics.
     */
    public function post(Request $request)
    {
        $action = $request->get('action');

        if ($action === 'purge') {
            $days = (int) $request->get('days', 90);
            $cutoff = now()->subDays($days)->toDateString();

            \Illuminate\Support\Facades\DB::table('ahg_usage_event')
                ->where('created_at', '<', $cutoff)
                ->delete();

            return redirect()->route('statistics.admin')->with('notice', __('Events older than :days days purged.', ['days' => $days]));
        }

        if ($action === 'aggregate') {
            $this->service->aggregateStats();

            return redirect()->route('statistics.admin')->with('notice', __('Statistics aggregated.'));
        }

        return redirect()->back()->with('error', __('Invalid action.'));
    }
}
