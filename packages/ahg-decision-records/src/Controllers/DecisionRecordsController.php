<?php

/**
 * DecisionRecordsController - browse, reports, review bundles, linked data.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Controllers;

use AhgDecisionRecords\Services\DecisionIntegrityService;
use AhgDecisionRecords\Services\DecisionLinkedDataService;
use AhgDecisionRecords\Services\DecisionReportService;
use AhgDecisionRecords\Services\DecisionRetentionService;
use AhgDecisionRecords\Services\DecisionSystemService;
use AhgDecisionRecords\Services\OutcomeClasses;
use AhgDecisionRecords\Services\ReviewBundleService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DecisionRecordsController extends Controller
{
    public function __construct(
        private DecisionReportService $reports,
        private OutcomeClasses $classes,
        private DecisionSystemService $systems,
    ) {
    }

    public function index(Request $request)
    {
        $f = $request->validate($this->reports->filterRules());

        return view('decision-records::index', [
            'filters' => $f,
            'totals' => $this->reports->totals($f),
            'overTime' => $this->reports->byOutcomeOverTime($f),
            'failureRates' => $this->reports->failureRates($f),
            'overdue' => $this->reports->overdue($f, 50),
            'noHuman' => $this->reports->withoutHumanStep($f, 50),
            'requests' => $this->reports->requests($f),
            'classes' => $this->classes->all(),
            'systems' => $this->systems->all(),
        ]);
    }

    public function show(int $id, DecisionIntegrityService $integrity, DecisionRetentionService $retention)
    {
        $req = DB::table('decision_request')->where('id', $id)->first();
        abort_unless($req, 404);
        $record = DB::table('decision_record')->where('request_id', $id)->first();
        $receipts = $integrity->receiptsForRequest($id);

        return view('decision-records::show', [
            'req' => $req,
            'system' => $this->systems->find((int) $req->system_id),
            'record' => $record,
            'content' => $record && $record->content ? json_decode((string) $record->content, true) : null,
            'receipts' => array_map(fn ($r) => ['row' => $r, 'ok' => $integrity->verifyReceipt($r)], $receipts),
            'hold' => $retention->blockingHold($id),
            'classes' => $this->classes,
        ]);
    }

    public function bundle(int $id, ReviewBundleService $bundles)
    {
        $req = DB::table('decision_request')->where('id', $id)->first();
        abort_unless($req, 404);

        return response()->download($bundles->forRequest($id), 'review-bundle-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $req->request_ref).'.zip')
            ->deleteFileAfterSend();
    }

    public function subjectBundle(Request $request, ReviewBundleService $bundles)
    {
        $data = $request->validate([
            'subject_ref' => ['required', 'string', 'max:191'],
            'system_id' => ['nullable', 'integer', 'exists:decision_system,id'],
        ]);
        try {
            $path = $bundles->forSubject($data['subject_ref'], isset($data['system_id']) ? (int) $data['system_id'] : null);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['subject_ref' => $e->getMessage()]);
        }

        return response()->download($path, 'review-bundle-subject.zip')->deleteFileAfterSend();
    }

    public function linkedData(int $recordId, DecisionLinkedDataService $ld)
    {
        $doc = $ld->forRecord($recordId);
        abort_unless($doc, 404);

        return response()->json($doc, 200, ['Content-Type' => 'application/ld+json'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
