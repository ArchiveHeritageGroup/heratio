<?php

/**
 * JobController - Controller for Heratio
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

namespace AhgJobsManage\Controllers;

use AhgCore\Pagination\SimplePager;
use AhgCore\Services\QueueMonitorService;
use AhgCore\Services\SettingHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use AhgCore\Support\I18nFallback;

class JobController extends Controller
{
    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $page = max(1, (int) $request->get('page', 1));
        $limit = max(1, (int) $request->get('limit', SettingHelper::hitsPerPage()));
        $status = $request->get('status', '');
        $sort = $request->get('sort', 'date');

        // Job stats
        $totalCount = DB::table('job')->count();
        $completedCount = DB::table('job')->where('status_id', 184)->count();
        $errorCount = DB::table('job')->where('status_id', 185)->count();
        $runningCount = DB::table('job')
            ->whereNull('completed_at')
            ->whereNotIn('status_id', [184, 185])
            ->count();

        // Build query
        $query = DB::table('job')
            ->join('object', 'job.id', '=', 'object.id')
            ->leftJoin('user', 'job.user_id', '=', 'user.id')
            ->leftJoin('actor_i18n', function ($join) use ($culture) {
                $join->on('user.id', '=', 'actor_i18n.id')
                    ->where('actor_i18n.culture', '=', $culture);
            })
            ->leftJoin('term_i18n as status_term', function ($join) use ($culture) {
                $join->on('job.status_id', '=', 'status_term.id')
                    ->where('status_term.culture', '=', $culture);
            })
            ->leftJoin('slug as job_slug', 'job.object_id', '=', 'job_slug.object_id');

        // Apply status filter
        if ($status === 'completed') {
            $query->where('job.status_id', 184);
        } elseif ($status === 'error') {
            $query->where('job.status_id', 185);
        } elseif ($status === 'running') {
            $query->whereNull('job.completed_at')
                ->whereNotIn('job.status_id', [184, 185]);
        }

        // Count for pagination
        $total = $query->count();

        // Select and sort
        $query->select([
            'job.id',
            'job.name',
            'job.status_id',
            'job.object_id',
            'job.completed_at',
            'job.download_path',
            'object.created_at',
            'actor_i18n.authorized_form_of_name as user_name',
            'user.username',
            'status_term.name as status_name',
            'job_slug.slug as object_slug',
        ]);

        if ($sort === 'name') {
            $query->orderBy('job.name', 'asc');
        } else {
            $query->orderBy('object.created_at', 'desc');
        }

        $jobs = $query
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get()
            ->map(function ($job) {
                return (array) $job;
            })
            ->toArray();

        $pager = new SimplePager([
            'hits' => $jobs,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);

        return view('ahg-jobs-manage::browse', [
            'pager' => $pager,
            'stats' => [
                'total' => $totalCount,
                'completed' => $completedCount,
                'error' => $errorCount,
                'running' => $runningCount,
            ],
            'currentStatus' => $status,
            'sortOptions' => [
                'date' => 'Date',
                'name' => 'Name',
            ],
        ]);
    }

    public function show(int $id)
    {
        $culture = app()->getLocale();

        $job = DB::table('job')
            ->join('object', 'job.id', '=', 'object.id')
            ->leftJoin('user', 'job.user_id', '=', 'user.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'user.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as status_term', 'job.status_id', $culture))
            ->where('job.id', $id)
            ->select([
                'job.id',
                'job.name',
                'job.status_id',
                'job.completed_at',
                'job.download_path',
                'job.output',
                'job.object_id',
                'object.created_at',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'user_name'),
                'user.username',
                I18nFallback::col('status_term', 'name', 'status_name'),
            ])
            ->first();

        if (! $job) {
            abort(404);
        }

        return view('ahg-jobs-manage::show', [
            'job' => $job,
        ]);
    }

    public function destroy(int $id)
    {
        $job = DB::table('job')->where('id', $id)->first();

        if (! $job || ! in_array($job->status_id, [184, 185])) {
            return redirect()->route('job.browse')->with('error', __('Only completed or failed jobs can be deleted.'));
        }

        DB::table('job')->where('id', $id)->delete();
        DB::table('object')->where('id', $id)->delete();

        return redirect()->route('job.browse')->with('success', __('Job deleted successfully.'));
    }

    public function clearInactive()
    {
        $ids = DB::table('job')
            ->whereIn('status_id', [184, 185])
            ->pluck('id')
            ->toArray();

        if (count($ids) > 0) {
            DB::table('job')->whereIn('id', $ids)->delete();
            DB::table('object')->whereIn('id', $ids)->delete();
        }

        $count = count($ids);

        return redirect()->route('job.browse')->with('success', "{$count} inactive job(s) cleared.");
    }

    public function exportCsv(): StreamedResponse
    {
        $culture = app()->getLocale();

        $jobs = DB::table('job')
            ->join('object', 'job.id', '=', 'object.id')
            ->leftJoin('user', 'job.user_id', '=', 'user.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'user.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as status_term', 'job.status_id', $culture))
            ->select([
                'job.name',
                I18nFallback::col('status_term', 'name', 'status_name'),
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'user_name'),
                'user.username',
                'object.created_at',
                'job.completed_at',
            ])
            ->orderBy('object.created_at', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="jobs-export.csv"',
        ];

        return new StreamedResponse(function () use ($jobs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Status', 'User', 'Created', 'Completed']);

            foreach ($jobs as $job) {
                fputcsv($handle, [
                    $job->name,
                    $job->status_name ?? '',
                    $job->user_name ?: $job->username ?: '',
                    $job->created_at ?? '',
                    $job->completed_at ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function queueDetail(int $id)
    {
        $record = DB::table('job')->where('id', $id)->first();

        return view('ahg-jobs-manage::queue-detail', ['record' => $record ?? (object) []]);
    }

    /** Queue browse (heratio#1813): waiting, running and failed queue jobs. */
    public function queueBrowse()
    {
        return view('ahg-jobs-manage::queue-browse', [
            'counts' => QueueMonitorService::counts(),
            'waiting' => QueueMonitorService::waiting(),
            'failed' => QueueMonitorService::failed(),
        ]);
    }

    /** Puts a failed queue job back on its queue. */
    public function queueRetry(string $uuid)
    {
        $ok = QueueMonitorService::retry($uuid);
        if ($ok) {
            \AhgCore\Support\AuditLog::captureMutation(0, 'failed_jobs', 'retry', ['data' => ['uuid' => $uuid]]);
        }

        return back()->with($ok ? 'notice' : 'error', $ok ? __('The job is back on its queue.') : __('That failed job no longer exists.'));
    }

    /** Removes a failed queue job without running it. */
    public function queueForget(string $uuid)
    {
        $ok = QueueMonitorService::forget($uuid);
        if ($ok) {
            \AhgCore\Support\AuditLog::captureMutation(0, 'failed_jobs', 'delete', ['data' => ['uuid' => $uuid]]);
        }

        return back()->with($ok ? 'notice' : 'error', $ok ? __('Failed job removed.') : __('That failed job no longer exists.'));
    }

    /** Queue batches (heratio#1812): job batches with their progress. */
    public function queueBatches()
    {
        return view('ahg-jobs-manage::queue-batches', ['batches' => QueueMonitorService::batches()]);
    }

    /**
     * Jobs report (heratio#1814): totals, completed and failed counts and the
     * average run time from the job table, overall and per job name.
     */
    public function report(Request $request)
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        $base = fn () => DB::table('job')->join('object', 'job.id', '=', 'object.id')
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('object.created_at', '>=', $d.' 00:00:00'))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('object.created_at', '<=', $d.' 23:59:59'));
        $cols = 'COUNT(*) total,
            SUM(job.status_id = 184) completed,
            SUM(job.status_id = 185) failed,
            SUM(job.completed_at IS NULL AND COALESCE(job.status_id, 0) NOT IN (184, 185)) running,
            AVG(CASE WHEN job.status_id = 184 AND job.completed_at >= object.created_at THEN TIMESTAMPDIFF(SECOND, object.created_at, job.completed_at) END) avg_seconds,
            MAX(CASE WHEN job.status_id = 184 AND job.completed_at >= object.created_at THEN TIMESTAMPDIFF(SECOND, object.created_at, job.completed_at) END) max_seconds';

        return view('ahg-jobs-manage::report', [
            'totals' => $base()->selectRaw($cols)->first(),
            'byName' => $base()->selectRaw('job.name, '.$cols)->groupBy('job.name')->orderByDesc('total')->get(),
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
        ]);
    }
}
