<?php

/**
 * ShelfScanController - library shelf scan admin pages (heratio#1783):
 * upload photos, follow a job, review the spines and export the shelf list.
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

namespace AhgLibrary\Controllers;

use AhgLibrary\Services\ShelfScanService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShelfScanController extends Controller
{
    public function __construct(private ShelfScanService $scan) {}

    /** GET /library-manage/shelf-scan - upload form and job list. */
    public function index(): View
    {
        return view('ahg-library::shelf-scan.index', [
            'jobs' => DB::table(ShelfScanService::JOB)->orderByDesc('id')->limit(100)->get(),
            'jobStatus' => ShelfScanService::labels('library_shelf_scan_status', ['queued', 'running', 'done', 'failed']),
        ]);
    }

    /** POST /library-manage/shelf-scan - store the photos and queue the job. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'photos' => ['required', 'array', 'min:1', 'max:50'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,tif,tiff,webp', 'max:40960'],
            'collection' => ['nullable', 'string', 'max:255'],
            'identifier_prefix' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);
        $collectionId = null;
        $prefix = $request->input('identifier_prefix');
        if ($ref = trim((string) $request->input('collection'))) {
            // A collection by its identifier or its slug.
            $collection = DB::table('information_object')->where('identifier', $ref)->first(['id', 'identifier'])
                ?? DB::table('information_object as io')->join('slug', 'slug.object_id', '=', 'io.id')->where('slug.slug', $ref)->first(['io.id', 'io.identifier']);
            if (! $collection) {
                return back()->withInput()->withErrors(['collection' => __('No record has the identifier or slug :ref.', ['ref' => $ref])]);
            }
            $collectionId = (int) $collection->id;
            $prefix = $prefix ?: $collection->identifier;
        }
        $id = $this->scan->createOrExtendJob((string) $request->input('name'), $request->file('photos', []), $request->user()?->id, $collectionId, $prefix);
        $this->scan->dispatch($id);

        return redirect()->route('library.shelf-scan.show', $id)->with('success', __('Photos stored. The shelf scan is queued.'));
    }

    /** GET /library-manage/shelf-scan/{id} - job progress and counts. */
    public function show(int $id): View
    {
        $job = DB::table(ShelfScanService::JOB)->where('id', $id)->first();
        abort_unless($job, 404);

        return view('ahg-library::shelf-scan.show', [
            'job' => $job,
            'photos' => json_decode((string) $job->photos, true) ?: [],
            'jobStatus' => ShelfScanService::labels('library_shelf_scan_status', ['queued', 'running', 'done', 'failed']),
            'reviewStatus' => ShelfScanService::labels('library_shelf_scan_review', ['pending', 'confirmed', 'rejected']),
            'reviewCounts' => DB::table(ShelfScanService::SPINE)->where('job_id', $id)
                ->selectRaw('status, COUNT(*) AS n, SUM(to_check) AS to_check')->groupBy('status')->get()->keyBy('status'),
        ]);
    }

    /** POST /library-manage/shelf-scan/{id}/rerun - queue the same job again. */
    public function rerun(int $id): RedirectResponse
    {
        abort_unless(DB::table(ShelfScanService::JOB)->where('id', $id)->exists(), 404);
        $this->scan->dispatch($id);

        return redirect()->route('library.shelf-scan.show', $id)->with('success', __('The shelf scan is queued again. Existing rows and drafts are updated, not duplicated.'));
    }

    /** GET /library-manage/shelf-scan/{id}/review - the review queue. */
    public function review(Request $request, int $id): View
    {
        $job = DB::table(ShelfScanService::JOB)->where('id', $id)->first();
        abort_unless($job, 404);
        $filter = (string) $request->query('filter', 'pending');
        $q = DB::table(ShelfScanService::SPINE.' as s')
            ->leftJoin('library_item as li', 'li.id', '=', 's.library_item_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'li.information_object_id')
            ->where('s.job_id', $id)
            ->select('s.*', 'slug.slug as draft_slug')
            ->orderBy('s.shelf')->orderBy('s.position');
        if (in_array($filter, ['pending', 'confirmed', 'rejected'], true)) {
            $q->where('s.status', $filter);
        } elseif ($filter === 'to_check') {
            $q->where('s.to_check', 1);
        }

        return view('ahg-library::shelf-scan.review', [
            'job' => $job,
            'spines' => $q->paginate(25)->withQueryString(),
            'filter' => $filter,
            'legibility' => ShelfScanService::legibilityCodes(),
            'reviewStatus' => ShelfScanService::labels('library_shelf_scan_review', ['pending', 'confirmed', 'rejected']),
        ]);
    }

    /** POST /library-manage/shelf-scan/spine/{id} - save, confirm or reject one spine. */
    public function updateSpine(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table(ShelfScanService::SPINE)->where('id', $id)->exists(), 404);
        $fields = $request->validate([
            'id_title' => ['nullable', 'string', 'max:1000'],
            'id_author' => ['nullable', 'string', 'max:255'],
            'id_author_dates' => ['nullable', 'string', 'max:50'],
            'id_first_year' => ['nullable', 'string', 'max:10'],
            'id_publisher' => ['nullable', 'string', 'max:255'],
            'id_language' => ['nullable', 'string', 'max:50'],
            'id_notes' => ['nullable', 'string', 'max:5000'],
            'legibility' => ['required', Rule::in(array_keys(ShelfScanService::legibilityCodes()))],
            'action' => ['required', Rule::in(['save', 'confirm', 'reject'])],
        ]);
        $action = $fields['action'];
        unset($fields['action']);
        $this->scan->review($id, $fields, $action, $request->user()?->id);

        return back()->with('success', [
            'save' => __('Identification saved.'),
            'confirm' => __('Confirmed. The draft stays unpublished.'),
            'reject' => __('Rejected.'),
        ][$action]);
    }

    /** GET /library-manage/shelf-scan/spine/{id}/crop - the spine crop image. */
    public function crop(int $id)
    {
        $path = DB::table(ShelfScanService::SPINE)->where('id', $id)->value('crop_path');
        // Only files under the shelf scan folder are served.
        $real = $path ? realpath((string) $path) : false;
        $root = realpath(ShelfScanService::storageRoot());
        abort_unless($real && $root && str_starts_with($real, $root.DIRECTORY_SEPARATOR) && is_file($real), 404);

        return response()->file($real, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** GET /library-manage/shelf-scan/{id}/export - Books, Authors and About xlsx. */
    public function export(int $id)
    {
        $job = DB::table(ShelfScanService::JOB)->where('id', $id)->first();
        abort_unless($job, 404);
        $name = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', strtolower((string) $job->name)), '-') ?: 'shelf-scan';

        return response($this->scan->exportXlsx($id), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$name.'-shelves.xlsx"',
        ]);
    }
}
