<?php

/**
 * DriveIngestController - shared drive crawl, report, review and ingest (heratio#1833).
 *
 * Administrators only (route group). Automated classification is not part
 * of this screen yet; the review sets destinations by hand or by rule.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgScan\Jobs\DriveCrawlJob;
use AhgScan\Jobs\DriveIngestJob;
use AhgScan\Services\DriveCrawlService;
use AhgScan\Services\DriveIngestService;
use AhgScan\Services\DriveReportService;
use AhgScan\Services\DriveReviewService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DriveIngestController extends Controller
{
    public function index()
    {
        return view('ahg-scan::admin.drive.index', [
            'crawls' => DB::table('ahg_drive_crawl')->orderByDesc('id')->limit(100)->get(),
            'rootsSetting' => (string) AhgSettingsService::get('drive_ingest_allowed_roots', ''),
            'roots' => DriveCrawlService::allowedRoots(),
            'oldYears' => DriveReportService::oldYears(),
            'virusScan' => AhgSettingsService::getBool('drive_ingest_virus_scan', true),
            'statusLabels' => AhgSettingsService::getDropdownChoices('drive_crawl_status', false),
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'allowed_roots' => 'nullable|string|max:4000',
            'old_years' => 'required|integer|min:1|max:100',
            'virus_scan' => 'nullable|boolean',
        ]);
        $lines = array_filter(array_map('trim', preg_split('/\R/', (string) ($data['allowed_roots'] ?? ''))));
        foreach ($lines as $line) {
            if (! str_starts_with($line, '/') || ! is_dir($line)) {
                return back()->withInput()->withErrors(['allowed_roots' => __('Not an existing absolute folder: :p', ['p' => $line])]);
            }
        }
        AhgSettingsService::set('drive_ingest_allowed_roots', implode("\n", $lines), 'ingest');
        AhgSettingsService::set('drive_ingest_old_years', (string) $data['old_years'], 'ingest');
        AhgSettingsService::set('drive_ingest_virus_scan', $request->boolean('virus_scan') ? '1' : '0', 'ingest');

        return back()->with('notice', __('Shared drive settings saved.'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['path' => 'required|string|max:1024', 'name' => 'nullable|string|max:255']);
        try {
            $id = DriveCrawlService::start($data['path'], $data['name'] ?? null, (int) Auth::id());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['path' => $e->getMessage()]);
        }
        DriveCrawlJob::dispatch($id);

        return redirect()->route('scan.drive.show', $id)->with('notice', __('Crawl started. Nothing is ingested until files are reviewed and accepted.'));
    }

    public function show(int $id)
    {
        return view('ahg-scan::admin.drive.show', ['crawl' => $this->crawl($id), 'report' => DriveReportService::summary($id),
            'remaining' => DriveIngestService::remaining($id),
            'labels' => ['crawl' => AhgSettingsService::getDropdownChoices('drive_crawl_status', false),
                'decision' => AhgSettingsService::getDropdownChoices('drive_item_decision', false),
                'status' => AhgSettingsService::getDropdownChoices('drive_item_status', false)]]);
    }

    public function resume(int $id)
    {
        $this->crawl($id);
        DriveCrawlJob::dispatch($id);

        return back()->with('notice', __('Crawl resumed; files already in the inventory are skipped.'));
    }

    public function pii(int $id)
    {
        $this->crawl($id);
        $n = DriveReportService::scanPii($id);

        return back()->with('notice', $n ? trans_choice(':count file scanned for personal information.|:count files scanned for personal information.', $n)
            : __('No text or PDF files left to scan.'));
    }

    public function csv(int $id)
    {
        $crawl = $this->crawl($id);

        return response()->streamDownload(function () use ($id) {
            DriveReportService::csv($id, fopen('php://output', 'w'));
        }, 'drive-inventory-'.$crawl->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function review(int $id)
    {
        return view('ahg-scan::admin.drive.review', [
            'crawl' => $this->crawl($id),
            'folders' => DriveReviewService::folders($id),
            'log' => DriveReviewService::log($id),
            'decisions' => AhgSettingsService::getDropdownChoices('drive_item_decision', false),
            'sectors' => AhgSettingsService::getDropdownChoices('sector', false),
            'access' => AhgSettingsService::getDropdownChoices('drive_item_access', false),
            'levels' => DB::table('term as t')->join('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 't.id')->where('ti.culture', 'en'))
                ->where('t.taxonomy_id', 34)->orderBy('ti.name')->pluck('ti.name', 't.id'),
            'repositories' => DB::table('repository as r')->join('actor_i18n as ai', fn ($j) => $j->on('ai.id', '=', 'r.id')->where('ai.culture', 'en'))
                ->orderBy('ai.authorized_form_of_name')->pluck('ai.authorized_form_of_name', 'r.id'),
        ]);
    }

    public function decide(Request $request, int $id)
    {
        $this->crawl($id);
        $data = $request->validate([
            'scope' => ['required', Rule::in(DriveReviewService::SCOPES)],
            'scope_value' => ['nullable', 'string', 'max:1024', Rule::requiredIf(in_array($request->input('scope'), ['prefix', 'extension', 'older_than'], true))],
            'decision' => ['nullable', Rule::in(array_keys(AhgSettingsService::getDropdownChoices('drive_item_decision', false)))],
            'parent_slug' => 'nullable|string|max:255',
            'repository_id' => 'nullable|integer|exists:repository,id',
            'sector' => ['nullable', Rule::in(array_keys(AhgSettingsService::getDropdownChoices('sector', false)))],
            'level_id' => ['nullable', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', 34)],
            'access' => ['nullable', Rule::in(array_keys(AhgSettingsService::getDropdownChoices('drive_item_access', false)))],
            'reason' => 'nullable|string|max:255',
        ]);
        if ($data['scope'] === 'older_than' && ! ctype_digit((string) $data['scope_value'])) {
            return back()->withInput()->withErrors(['scope_value' => __('Give the number of years.')]);
        }
        $changes = array_filter([
            'proposed_repository_id' => $data['repository_id'] ?? null, 'proposed_sector' => $data['sector'] ?? null,
            'proposed_level_id' => $data['level_id'] ?? null, 'proposed_access' => $data['access'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        if (! empty($data['parent_slug'])) {
            $parent = DB::table('slug as s')->join('information_object as io', 'io.id', '=', 's.object_id')->where('s.slug', $data['parent_slug'])->value('io.id');
            if (! $parent) {
                return back()->withInput()->withErrors(['parent_slug' => __('No record has that slug.')]);
            }
            $changes['proposed_parent_id'] = (int) $parent;
        }
        if (empty($data['decision']) && ! $changes) {
            return back()->withInput()->withErrors(['decision' => __('Choose a decision or set at least one destination field.')]);
        }
        $n = DriveReviewService::apply($id, $data['scope'], $data['scope_value'] ?? null, $data['decision'] ?? null, $changes, (int) Auth::id(), $data['reason'] ?? null);

        return back()->with('notice', trans_choice(':count file updated.|:count files updated.', $n));
    }

    public function ingest(int $id)
    {
        $this->crawl($id);
        try {
            $n = DriveIngestService::queue($id, (int) Auth::id());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['ingest' => $e->getMessage()]);
        }
        if ($n > 0 || DriveIngestService::remaining($id) > 0) {
            DriveIngestJob::dispatch($id);
        }

        return redirect()->route('scan.drive.show', $id)->with('notice', trans_choice(':count file queued for ingest.|:count files queued for ingest.', $n));
    }

    public function progress(int $id)
    {
        $crawl = $this->crawl($id);
        $counts = DB::table('ahg_drive_inventory')->where('crawl_id', $id)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return response()->json(['crawl_status' => $crawl->status, 'files_seen' => (int) $crawl->files_seen, 'statuses' => $counts]);
    }

    private function crawl(int $id): object
    {
        return DB::table('ahg_drive_crawl')->where('id', $id)->first() ?? abort(404);
    }
}
