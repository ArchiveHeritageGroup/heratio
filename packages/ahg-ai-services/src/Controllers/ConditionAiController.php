<?php

/**
 * ConditionAiController - AI condition assessment pages and API.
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

namespace AhgAiServices\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * AI condition assessment pages and API.
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class ConditionAiController extends AiControllerBase
{
    // Every ai_condition_* setting (address, key, model, minimum confidence,
    // overlay, alert grade) is read by ConditionAssessmentService (heratio#1865).

    public function conditionAssess(Request $request)
    {
        // heratio#1865: the assessment runs through the AHG AI gateway.
        $svc = app(\AhgAiServices\Services\ConditionAssessmentService::class);
        if ($reason = $svc->unavailableReason()) {
            session()->now('warning', $reason);
        }

        return view('ahg-ai-services::condition-assess', ['rows' => collect(), 'minConfidence' => $svc->minConfidence()]);
    }

    /**
     * Autocomplete search for archival descriptions (consumed by the
     * condition-assess page object picker). Returns {results:[{id,title}]}.
     */
    public function conditionApiObjectSearch(Request $request)
    {
        $query = trim((string) $request->get('query', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $culture = app()->getLocale();
        $results = DB::table('information_object as io')
            ->join('object as o', 'io.id', '=', 'o.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->where('o.class_name', 'QubitInformationObject')
            ->where('io.id', '!=', 1)
            ->where(I18nFallback::col('i18n', 'title'), 'like', '%' . $query . '%')
            ->orderBy(I18nFallback::col('i18n', 'title'))
            ->limit(20)
            ->select('io.id', I18nFallback::col('i18n', 'title', 'title'))
            ->get()
            ->map(function ($row) {
                return [
                    'id'    => (int) $row->id,
                    'title' => $row->title !== null && $row->title !== ''
                        ? $row->title
                        : ('Untitled #' . $row->id),
                ];
            })
            ->all();

        return response()->json(['results' => $results]);
    }

    /**
     * Assess an uploaded image of a record through the AI gateway (heratio#1865).
     * The result is stored as a pending proposal for review, never written into
     * a condition report. The image is kept with the assessment as evidence.
     */
    public function conditionApiSubmit(Request $request)
    {
        $objectId = (int) $request->get('information_object_id', 0);
        if (! $request->hasFile('image_file')) {
            return response()->json(['success' => false, 'error' => 'No image file uploaded']);
        }
        if ($objectId <= 0) {
            return response()->json(['success' => false, 'error' => 'Please select an archival description']);
        }
        // heratio#1803: no condition scan of a record whose AI processing is switched off.
        if (\AhgCore\Services\AiOptOutService::isExcluded($objectId)) {
            return response()->json(['success' => false, 'error' => \AhgCore\Services\AiOptOutService::message($objectId), 'fence' => 'ai_optout'], 403);
        }
        $request->validate([
            'image_file' => 'required|file|mimes:jpg,jpeg,png,tif,tiff,webp|max:51200',
            'confidence' => 'nullable|numeric|min:0|max:1',
        ]);
        abort_unless(DB::table('information_object')->where('id', $objectId)->exists(), 404);

        $rel = $request->file('image_file')->store('condition-ai', 'local');
        $min = $request->filled('confidence') ? (float) $request->input('confidence') : null;
        $result = app(\AhgAiServices\Services\ConditionAssessmentService::class)
            ->assess($objectId, \Illuminate\Support\Facades\Storage::disk('local')->path($rel), 'manual', null, $min);
        if (! $result['success']) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($rel);
        }

        return response()->json($result);
    }

    /**
     * Mark an existing AI condition assessment as confirmed by a reviewer.
     */
    public function conditionApiConfirm(Request $request)
    {
        $id = (int) $request->get('id', 0);
        if ($id <= 0) {
            return response()->json(['success' => false, 'error' => 'Missing assessment id']);
        }

        $exists = DB::table('ahg_ai_condition_assessment')->where('id', $id)->exists();
        if (! $exists) {
            return response()->json(['success' => false, 'error' => 'Assessment not found']);
        }

        $this->decideCondition($id, 'confirmed');

        return response()->json(['success' => true]);
    }

    /**
     * A reviewer's decision on an assessment (heratio#1558): confirm or dismiss.
     * Dismiss is for a flag the reviewer does not accept; it stays on record.
     */
    public function conditionDecision(Request $request, int $id)
    {
        $decision = (string) $request->input('decision');
        abort_unless(in_array($decision, ['confirmed', 'dismissed'], true), 422);
        abort_unless(DB::table('ahg_ai_condition_assessment')->where('id', $id)->exists(), 404);
        $this->decideCondition($id, $decision);

        return redirect()->route('admin.ai.condition.view', $id)
            ->with('success', $decision === 'confirmed' ? __('Condition assessment confirmed.') : __('Condition assessment dismissed.'));
    }

    /** One place that records a decision, so is_confirmed and review_status never disagree. */
    private function decideCondition(int $id, string $decision): void
    {
        // Audit H-15: an AI approval decision and its signed audit row commit
        // together; if the row cannot be signed the decision is not recorded.
        DB::transaction(function () use ($id, $decision) {
            DB::table('ahg_ai_condition_assessment')->where('id', $id)->update(array_merge([
                'is_confirmed' => $decision === 'confirmed' ? 1 : 0,
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
                'updated_at'   => now(),
            ], \Illuminate\Support\Facades\Schema::hasColumn('ahg_ai_condition_assessment', 'review_status') ? ['review_status' => $decision] : []));

            app(\AhgAuditTrail\Services\AuditLogger::class)->logAction(
                $decision === 'confirmed' ? 'ai_approve' : 'ai_reject',
                'ahg_ai_condition_assessment',
                $id,
                ['decision' => $decision, 'module' => 'condition-ai'],
            );
        });
    }

    public function conditionBrowse(Request $request)
    {
        // heratio#1558: review_status (pending / confirmed / dismissed); the old
        // ?confirmed=1|0 links still work.
        $hasReview = \Illuminate\Support\Facades\Schema::hasColumn('ahg_ai_condition_assessment', 'review_status');
        $legacy = ['1' => 'confirmed', '0' => 'pending'][(string) $request->get('confirmed', '')] ?? '';
        $filters = [
            'search'          => trim((string) $request->get('q', '')),
            'condition_grade' => (string) $request->get('grade', ''),
            'is_confirmed'    => $request->get('confirmed', null),
            'status'          => in_array($s = (string) $request->get('status', $legacy), ['pending', 'confirmed', 'dismissed'], true) ? $s : '',
        ];

        $page    = max(1, (int) $request->get('page', 1));
        $perPage = 25;

        $q = DB::table('ahg_ai_condition_assessment as a')
            ->leftJoin('information_object_i18n as io', function ($join) {
                $join->on('a.information_object_id', '=', 'io.id')
                     ->where('io.culture', '=', 'en');
            })
            ->select(
                'a.id', 'a.information_object_id', 'a.overall_score',
                'a.condition_grade', 'a.damage_count', 'a.source',
                'a.is_confirmed', 'a.created_at', 'io.title as object_title'
            );
        if ($hasReview) {
            $q->addSelect('a.review_status');
        }

        if ($filters['search'] !== '') {
            $q->where('io.title', 'like', '%' . $filters['search'] . '%');
        }
        if ($filters['condition_grade'] !== '') {
            $q->where('a.condition_grade', $filters['condition_grade']);
        }
        if ($hasReview && $filters['status'] !== '') {
            $q->where('a.review_status', $filters['status']);
        } elseif ($filters['is_confirmed'] === '1' || $filters['is_confirmed'] === '0') {
            $q->where('a.is_confirmed', (int) $filters['is_confirmed']);
        }

        $total       = (clone $q)->count();
        $assessments = $q->orderBy('a.created_at', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->all();

        $pages = max(1, (int) ceil($total / $perPage));

        $stats = [
            'total'     => (int) DB::table('ahg_ai_condition_assessment')->count(),
            'confirmed' => (int) DB::table('ahg_ai_condition_assessment')->where('is_confirmed', 1)->count(),
            'pending'   => (int) DB::table('ahg_ai_condition_assessment')->when($hasReview, fn ($q) => $q->where('review_status', 'pending'), fn ($q) => $q->where('is_confirmed', 0))->count(),
            'dismissed' => $hasReview ? (int) DB::table('ahg_ai_condition_assessment')->where('review_status', 'dismissed')->count() : null,
            'avg_score' => round((float) DB::table('ahg_ai_condition_assessment')->avg('overall_score'), 1),
        ];

        return view('ahg-ai-services::condition-browse', [
            'assessments' => $assessments,
            'grades'      => DB::table('ahg_dropdown')->where('taxonomy', 'condition_grade')->where('is_active', 1)->orderBy('sort_order')->pluck('label', 'code')->all(),
            'filters'     => $filters,
            'stats'       => $stats,
            'page'        => $page,
            'pages'       => $pages,
            'total'       => $total,
        ]);
    }

    public function conditionBulk(Request $request)
    {
        // heratio#1865: the scan is the ahg:ai-condition-scan command or its scheduled job.
        return view('ahg-ai-services::condition-bulk', [
            'unavailable' => app(\AhgAiServices\Services\ConditionAssessmentService::class)->unavailableReason(),
        ]);
    }

    public function conditionDashboard()
    {
        // Aggregate stats
        $total = (int) DB::table('ahg_ai_condition_assessment')->count();
        // heratio#1590: count by review_status like the Browse page, so a dismissed
        // flag stops counting as pending (it never set is_confirmed).
        $byStatus = \Illuminate\Support\Facades\Schema::hasColumn('ahg_ai_condition_assessment', 'review_status')
            ? DB::table('ahg_ai_condition_assessment')->select('review_status', DB::raw('COUNT(*) as n'))->groupBy('review_status')->pluck('n', 'review_status')->all()
            : ['confirmed' => DB::table('ahg_ai_condition_assessment')->where('is_confirmed', 1)->count()];
        $confirmed = (int) ($byStatus['confirmed'] ?? 0);
        $dismissed = (int) ($byStatus['dismissed'] ?? 0);
        $avgScore = (float) DB::table('ahg_ai_condition_assessment')->avg('overall_score');
        $byGrade = DB::table('ahg_ai_condition_assessment')
            ->select('condition_grade', DB::raw('COUNT(*) as count'))
            ->groupBy('condition_grade')
            ->pluck('count', 'condition_grade')
            ->all();

        $stats = [
            'total'     => $total,
            'confirmed' => $confirmed,
            'dismissed' => $dismissed,
            'pending'   => $total - $confirmed - $dismissed,
            'avg_score' => round($avgScore ?? 0, 1),
            'by_grade'  => $byGrade,
        ];

        // Recent assessments (last 10) with object title join
        $recentAssessments = DB::table('ahg_ai_condition_assessment as a')
            ->leftJoin('information_object_i18n as io', function ($join) {
                $join->on('a.information_object_id', '=', 'io.id')
                     ->where('io.culture', '=', 'en');
            })
            ->select(
                'a.id', 'a.information_object_id', 'a.overall_score',
                'a.condition_grade', 'a.damage_count', 'a.source',
                'a.is_confirmed', 'a.created_at', 'io.title as object_title'
            )
            ->orderBy('a.created_at', 'desc')
            ->limit(10)
            ->get()
            ->all();

        // Monthly trend (last 12 months)
        $monthlyTrend = DB::table('ahg_ai_condition_assessment')
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total'),
                DB::raw('AVG(overall_score) as avg_score')
            )
            ->where('created_at', '>=', date('Y-m-d', strtotime('-12 months')))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->all();

        // Top damage types
        $topDamages = DB::table('ahg_ai_condition_damage')
            ->select('damage_type', DB::raw('COUNT(*) as count'))
            ->groupBy('damage_type')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->all();

        // Source breakdown
        $sourceBreakdown = DB::table('ahg_ai_condition_assessment')
            ->select('source', DB::raw('COUNT(*) as count'))
            ->groupBy('source')
            ->orderByDesc('count')
            ->get()
            ->all();

        return view('ahg-ai-services::condition-dashboard', compact(
            'stats', 'recentAssessments', 'monthlyTrend', 'topDamages', 'sourceBreakdown'
        ));
    }

    public function conditionManualAssess(Request $request) { return view('ahg-ai-services::condition-manual-assess', ['record' => (object)[]]); }

    public function conditionTraining(Request $request) { return view('ahg-ai-services::condition-training'); }

    /** The assessed image with each located damage boxed, drawn on request (heratio#1865). */
    public function conditionOverlay(int $id)
    {
        $objectId = (int) DB::table('ahg_ai_condition_assessment')->where('id', $id)->value('information_object_id');
        abort_unless($objectId && \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'read', $objectId), 404);
        $jpeg = app(\AhgAiServices\Services\ConditionAssessmentService::class)->overlay($id);
        abort_if($jpeg === null, 404);

        return response($jpeg, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300']);
    }

    /** One assessment with its damages, the record it is about and who sent it, for review (heratio#1558). */
    public function conditionView(int $id)
    {
        $a = DB::table('ahg_ai_condition_assessment as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io', 'a.information_object_id', app()->getLocale()))
            ->leftJoin('slug as s', 's.object_id', '=', 'a.information_object_id')
            ->leftJoin('user as u', 'u.id', '=', 'a.created_by')
            ->leftJoin('user as r', 'r.id', '=', 'a.confirmed_by')
            ->where('a.id', $id)
            ->first(['a.*', I18nFallback::col('io', 'title', 'object_title'), 's.slug as object_slug', 'u.username as proposed_by', 'r.username as decided_by']);
        abort_unless($a, 404);
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'read', (int) $a->information_object_id), 404);
        $status = $a->review_status ?? ($a->is_confirmed ? 'confirmed' : 'pending');
        $damages = DB::table('ahg_ai_condition_damage')->where('assessment_id', $id)->orderBy('id')->get();
        $labels = fn (string $group) => DB::table('ahg_dropdown')->where('taxonomy', $group)->pluck('label', 'code')->all();

        return view('ahg-ai-services::condition-view', [
            'a' => $a, 'status' => $status, 'damages' => $damages, 'hasOverlay' => $damages->contains(fn ($d) => $d->bbox_w !== null),
            'gradeLabels' => $labels('condition_grade'), 'typeLabels' => $labels('damage_type'), 'severityLabels' => $labels('damage_severity'),
        ]);
    }
}
