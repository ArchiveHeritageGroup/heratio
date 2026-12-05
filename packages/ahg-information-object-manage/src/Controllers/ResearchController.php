<?php

/**
 * ResearchController - Controller for Heratio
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



namespace AhgInformationObjectManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * Migrated from /usr/share/nginx/archive/atom-ahg-plugins/ahgResearchPlugin/
 */
class ResearchController extends Controller
{
    /**
     * Source assessment for an IO.
     */
    public function sourceAssessment(Request $request, string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) abort(404);

        $researcher = auth()->check()
            ? DB::table('research_researcher')->where('user_id', auth()->id())->first()
            : null;

        if ($request->isMethod('post')) {
            $action = $request->input('form_action');

            if ($action === 'add_metric') {
                DB::table('research_quality_metric')->insert([
                    'object_id' => $io->id,
                    'metric_type' => $request->input('metric_type'),
                    'metric_value' => (float) $request->input('metric_value'),
                    'source_service' => $request->input('source_service') ?: null,
                    'created_at' => now(),
                ]);
                return redirect()->route('io.research.assessment', $slug)->with('success', __('Metric added.'));
            }

            if ($action === 'delete_metric') {
                DB::table('research_quality_metric')->where('id', (int) $request->input('metric_id'))->where('object_id', $io->id)->delete();
                return redirect()->route('io.research.assessment', $slug)->with('success', __('Metric deleted.'));
            }

            if ($researcher) {
                DB::table('research_source_assessment')->updateOrInsert(
                    ['object_id' => $io->id, 'researcher_id' => $researcher->id],
                    [
                        'source_type' => $request->input('source_type', 'primary'),
                        'source_form' => $request->input('source_form', 'original'),
                        'completeness' => $request->input('completeness', 'complete'),
                        'rationale' => $request->input('rationale') ?: null,
                        'bias_context' => $request->input('bias_context') ?: null,
                        'assessed_at' => now(),
                    ]
                );
                return redirect()->route('io.research.assessment', $slug)->with('success', __('Assessment saved.'));
            }
        }

        $assessment = $researcher
            ? DB::table('research_source_assessment')->where('object_id', $io->id)->where('researcher_id', $researcher->id)->first()
            : DB::table('research_source_assessment')->where('object_id', $io->id)->orderByDesc('assessed_at')->first();

        $metrics = DB::table('research_quality_metric')->where('object_id', $io->id)->orderByDesc('created_at')->get()->toArray();

        return view('ahg-io-manage::research.assessment', compact('io', 'assessment', 'metrics') + [
            'metricTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('quality_metric_type', []),
        ]);
    }

    /**
     * Annotation studio for an IO.
     * Migrated from ahgResearchPlugin annotationStudio action - uses research_annotation_v2 + research_annotation_target (W3C Web Annotation model).
     */
    public function annotations(Request $request, string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) abort(404);

        // Load V2 annotations for this object (via target table)
        $annotationIds = DB::table('research_annotation_target')
            ->where('source_type', 'information_object')
            ->where('source_id', $io->id)
            ->pluck('annotation_id')
            ->unique();

        $annotations = [];
        if ($annotationIds->isNotEmpty()) {
            $annotations = DB::table('research_annotation_v2 as a')
                ->leftJoin('research_researcher as r', 'a.researcher_id', '=', 'r.id')
                ->whereIn('a.id', $annotationIds)
                ->select('a.*', DB::raw("CONCAT(r.first_name, ' ', r.last_name) as researcher_name"))
                ->orderByDesc('a.created_at')
                ->get()
                ->map(function ($ann) {
                    $ann->targets = DB::table('research_annotation_target')
                        ->where('annotation_id', $ann->id)
                        ->orderBy('id')
                        ->get()
                        ->toArray();
                    return $ann;
                })
                ->toArray();
        }

        // Get digital object for image display
        $digitalObject = DB::table('digital_object')->where('object_id', $io->id)->orderBy('usage_id')->first();
        $imageUrl = null;
        if ($digitalObject) {
            if (str_starts_with($digitalObject->path ?? '', 'http')) {
                $imageUrl = $digitalObject->path;
            } else {
                $ref = DB::table('digital_object')->where('parent_id', $digitalObject->id)->where('usage_id', 141)->first();
                if ($ref) {
                    $imageUrl = rtrim($ref->path, '/') . '/' . $ref->name;
                } elseif (str_starts_with($digitalObject->mime_type ?? '', 'image/')) {
                    $imageUrl = rtrim($digitalObject->path, '/') . '/' . $digitalObject->name;
                }
            }
        }

        // Detect 3D model
        $has3DModel = false;
        $model3D = null;
        try {
            $model3d = DB::table('object_3d_model')
                ->where('object_id', $io->id)
                ->where('is_public', 1)
                ->orderByDesc('is_primary')
                ->orderBy('display_order')
                ->first();
            if ($model3d) {
                $has3DModel = true;
                $model3D = $model3d;
            }
        } catch (\Exception $e) {}

        // Fallback: detect 3D digital objects
        if (!$has3DModel && $digitalObject) {
            $threeDExts = ['glb', 'gltf', 'obj', 'stl', 'usdz', 'ply'];
            $doExt = strtolower(pathinfo($digitalObject->name ?? '', PATHINFO_EXTENSION));
            if (in_array($doExt, $threeDExts)) {
                $has3DModel = true;
                $model3D = (object) [
                    'id' => $digitalObject->id,
                    'object_id' => $io->id,
                    'filename' => $digitalObject->name,
                    'original_filename' => $digitalObject->name,
                    'file_path' => $digitalObject->path,
                    'format' => $doExt ?: 'glb',
                    'auto_rotate' => 1,
                    'shadow_intensity' => '1.00',
                    'background_color' => '#1a1a2e',
                ];
            }
        }

        return view('ahg-io-manage::research.annotations', compact('io', 'annotations', 'imageUrl', 'digitalObject', 'has3DModel', 'model3D'));
    }

    /**
     * Trust score for an IO.
     * Migrated from ahgResearchPlugin trustScore action + TrustScoringService.
     */
    public function trustScore(string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        // Get latest assessment
        $assessment = DB::table('research_source_assessment as sa')
            ->leftJoin('research_researcher as r', 'sa.researcher_id', '=', 'r.id')
            ->where('sa.object_id', $io->id)
            ->select('sa.*', 'r.first_name as assessor_first_name', 'r.last_name as assessor_last_name')
            ->orderByDesc('sa.assessed_at')
            ->first();

        // Get assessment history
        $assessmentHistory = DB::table('research_source_assessment as sa')
            ->leftJoin('research_researcher as r', 'sa.researcher_id', '=', 'r.id')
            ->where('sa.object_id', $io->id)
            ->select('sa.*', 'r.first_name as assessor_first_name', 'r.last_name as assessor_last_name')
            ->orderByDesc('sa.assessed_at')
            ->get()
            ->toArray();

        // Get quality metrics
        $qualityMetrics = DB::table('research_quality_metric')
            ->where('object_id', $io->id)
            ->orderByDesc('created_at')
            ->get()
            ->toArray();

        // Compute trust score (same algorithm as TrustScoringService)
        $sourceWeights = ['primary' => 40, 'secondary' => 25, 'tertiary' => 10];
        $completenessWeights = ['complete' => 30, 'partial' => 20, 'fragment' => 10, 'missing_pages' => 15, 'redacted' => 15];

        $sourceWeight = $sourceWeights[$assessment->source_type ?? ''] ?? 0;
        $completenessWeight = $completenessWeights[$assessment->completeness ?? ''] ?? 0;

        $qualityScore = 0;
        $qualityCount = count($qualityMetrics);
        if ($qualityCount > 0) {
            $sum = 0;
            foreach ($qualityMetrics as $m) {
                $sum += (float) $m->metric_value;
            }
            $avg = $sum / $qualityCount;
            $qualityScore = (int) round(max(0, min(1, $avg)) * 30);
        }

        $score = $assessment ? max(0, min(100, $sourceWeight + $completenessWeight + $qualityScore)) : 0;

        return view('ahg-io-manage::research.trust', compact(
            'io', 'score', 'assessment', 'assessmentHistory', 'qualityMetrics',
            'sourceWeight', 'completenessWeight', 'qualityScore', 'qualityCount'
        ));
    }

    /**
     * Research dashboard - redirect to main research dashboard.
     */
    public function dashboard()
    {
        return redirect()->route('research.dashboard');
    }

    /**
     * Generate citation for an IO.
     * Migrated from ahgResearchPlugin citation action + ahgDoiPlugin.
     */
    public function citation(string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        $culture = app()->getLocale();
        $fallback = (string) config('app.fallback_locale', 'en');

        // Get creators
        $creators = DB::table('event')
            ->leftJoin('actor_i18n', function ($j) use ($culture) {
                $j->on('actor_i18n.id', '=', 'event.actor_id')->where('actor_i18n.culture', $culture);
            })
            ->leftJoin('actor_i18n as actor_i18n_fb', function ($j) use ($fallback) {
                $j->on('actor_i18n_fb.id', '=', 'event.actor_id')->where('actor_i18n_fb.culture', $fallback);
            })
            ->where('event.object_id', $io->id)
            ->where('event.type_id', 111)
            ->select(DB::raw('COALESCE(actor_i18n.authorized_form_of_name, actor_i18n_fb.authorized_form_of_name) as name'))
            ->get();

        // Get repository
        $repository = DB::table('information_object as io2')
            ->leftJoin('actor_i18n as repo_ai', function ($j) use ($culture) {
                $j->on('repo_ai.id', '=', 'io2.repository_id')->where('repo_ai.culture', $culture);
            })
            ->leftJoin('actor_i18n as repo_ai_fb', function ($j) use ($fallback) {
                $j->on('repo_ai_fb.id', '=', 'io2.repository_id')->where('repo_ai_fb.culture', $fallback);
            })
            ->where('io2.id', $io->id)
            ->select(DB::raw('COALESCE(repo_ai.authorized_form_of_name, repo_ai_fb.authorized_form_of_name) as name'))
            ->first();

        // Get dates (date_display is in event_i18n.date, not event table)
        $dates = DB::table('event')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
            ->where('event.object_id', $io->id)
            ->whereNotNull(I18nFallback::col('event_i18n', 'date'))
            ->select(I18nFallback::col('event_i18n', 'date', 'date_display'))
            ->first();

        return view('ahg-io-manage::research.citation', [
            'io' => $io,
            'creators' => $creators,
            'repository' => $repository,
            'dates' => $dates,
        ]);
    }

    private function getIO(string $slug): ?object
    {
        $culture = app()->getLocale();
        $fallback = (string) config('app.fallback_locale', 'en');

        return DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('i18n.id', '=', 'io.id')->where('i18n.culture', $culture);
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) use ($fallback) {
                $j->on('i18n_fb.id', '=', 'io.id')->where('i18n_fb.culture', $fallback);
            })
            ->join('slug as s', 's.object_id', '=', 'io.id')
            ->where('s.slug', $slug)
            ->select(
                'io.id',
                'io.identifier',
                DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'),
                DB::raw('COALESCE(i18n.scope_and_content, i18n_fb.scope_and_content) as scope_and_content'),
                's.slug'
            )
            ->first();
    }
}
