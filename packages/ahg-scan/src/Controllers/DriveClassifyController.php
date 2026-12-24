<?php

/**
 * DriveClassifyController - start the classifier on a shared drive crawl,
 * review its proposals and accept them in bulk (heratio#1833, item 3).
 * Admin only, like the rest of the shared drive screens.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgScan\Jobs\DriveClassifyJob;
use AhgScan\Services\DriveClassifyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DriveClassifyController extends Controller
{
    public function start(int $id)
    {
        $this->crawl($id);
        if (! DriveClassifyService::inWindow()) {
            return back()->withErrors(['classify' => DriveClassifyService::nightMessage()]);
        }
        if (DriveClassifyService::remaining($id) === 0) {
            return back()->with('notice', __('Every open file already has a proposal.'));
        }
        DriveClassifyJob::dispatch($id);

        return back()->with('notice', __('Classifier started for up to :n files. Proposals appear on the review screen; nothing is ingested until a person accepts them.', ['n' => DriveClassifyService::maxFiles()]));
    }

    public function proposals(Request $request, int $id)
    {
        $data = $request->validate([
            'min' => 'nullable|numeric|min:0|max:1',
            'status' => ['nullable', Rule::in(array_keys(AhgSettingsService::getDropdownChoices('drive_classify_status', false)))],
        ]);
        $min = (float) ($data['min'] ?? 0);

        return view('ahg-scan::admin.drive.proposals', [
            'crawl' => $this->crawl($id),
            'proposals' => DriveClassifyService::proposals($id, $min, $data['status'] ?? null),
            'min' => $min,
            'status' => $data['status'] ?? null,
            'remaining' => DriveClassifyService::remaining($id),
            'hasFileplan' => DriveClassifyService::hasFileplan(),
            'inWindow' => DriveClassifyService::inWindow(),
            'window' => DriveClassifyService::windowLabel(),
            'maxFiles' => DriveClassifyService::maxFiles(),
            'types' => \AhgAiServices\Services\PageClassifier::types(),
            'statuses' => AhgSettingsService::getDropdownChoices('drive_classify_status', false),
            'decisions' => AhgSettingsService::getDropdownChoices('drive_item_decision', false),
            'access' => AhgSettingsService::getDropdownChoices('drive_item_access', false),
        ]);
    }

    public function accept(Request $request, int $id)
    {
        $this->crawl($id);
        $data = $request->validate([
            'min' => 'required|numeric|min:0|max:1',
            'record_type' => ['nullable', Rule::in(array_keys(\AhgAiServices\Services\PageClassifier::types()))],
        ]);
        $n = DriveClassifyService::acceptAbove($id, (float) $data['min'], $data['record_type'] ?? null, (int) Auth::id());

        return back()->with('notice', trans_choice(':count proposal accepted.|:count proposals accepted.', $n));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'max_files' => 'required|integer|min:1|max:5000',
            'hours' => ['required', 'string', 'max:20', 'regex:/^\d{1,2}(:\d{2})?\s*-\s*\d{1,2}(:\d{2})?$/'],
            'timezone' => ['required', 'string', Rule::in(timezone_identifiers_list())],
        ]);
        AhgSettingsService::set('drive_classify_max_files', (string) $data['max_files'], 'ingest');
        AhgSettingsService::set('drive_classify_hours', trim($data['hours']), 'ingest');
        AhgSettingsService::set('drive_classify_timezone', $data['timezone'], 'ingest');

        return back()->with('notice', __('Classifier settings saved.'));
    }

    private function crawl(int $id): object
    {
        return DB::table('ahg_drive_crawl')->where('id', $id)->first() ?? abort(404);
    }
}
