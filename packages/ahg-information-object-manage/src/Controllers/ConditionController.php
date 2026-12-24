<?php

/**
 * ConditionController - Controller for Heratio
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
use AhgCondition\Services\ConditionReportService;
use AhgCondition\Services\ConditionService;

/**
 * Migrated from /usr/share/nginx/archive/atom-ahg-plugins/ahgConditionPlugin/
 */
class ConditionController extends Controller
{
    private ConditionReportService $service;

    public function __construct(ConditionReportService $service)
    {
        $this->service = $service;
    }

    /**
     * List condition reports + latest report + SPECTRUM checks for an IO.
     */
    public function index(string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }
        ConditionService::authorise((int) $io->id);

        $reports  = $this->service->getReportsForObject($io->id);
        $latest   = $this->service->getLatestReport($io->id);
        $spectrum = $this->service->getSpectrumChecks($io->id);

        // Merge condition_report + spectrum into a unified "checks" collection
        // so the existing view (which iterates $checks) keeps working.
        $checks = collect();

        foreach ($reports as $report) {
            $checks->push((object) [
                'id'               => $report->id,
                'check_date'       => $report->assessment_date,
                'condition_rating' => $report->overall_rating,
                'check_type'       => $report->context,
                'assessor'         => $this->resolveAssessor($report->assessor_user_id),
                'notes'            => $report->summary,
                'source'           => 'condition_report',
            ]);
        }

        // ConAss assessments (condition sync) are for administrators and editors only.
        $seesConass = \AhgCondition\Services\ConditionService::seesConass();
        $spectrum = collect($spectrum)->filter(fn ($sc) => ($sc->material_type ?? null) !== 'conass' || $seesConass)->values();

        foreach ($spectrum as $sc) {
            $checks->push((object) [
                'id'               => $sc->id,
                'check_date'       => $sc->check_date,
                'condition_rating' => $sc->overall_condition ?? $sc->condition_rating ?? null,
                'check_type'       => $sc->check_reason ?? 'spectrum',
                'assessor'         => $sc->checked_by,
                'notes'            => $sc->condition_note ?? $sc->condition_notes ?? null,
                'source'           => ($sc->material_type ?? null) === 'conass' ? 'conass' : 'spectrum',
            ]);
        }

        // Sort combined by date descending
        $checks = $checks->sortByDesc('check_date')->values();

        return view('ahg-io-manage::condition.index', [
            'io'       => $io,
            'checks'   => $checks,
            'latest'   => $latest,
            'service'  => $this->service,
            'can'      => \AhgCondition\Controllers\ConditionController::can((int) $io->id),
            'spectrum' => $spectrum,
        ]);
    }

    /**
     * Show the create-report form with dropdown options.
     */
    public function create(string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        ConditionService::authorise((int) $io->id, 'create');

        return view('ahg-io-manage::condition.create', [
            'io'              => $io,
            'ratingOptions'   => $this->service->getRatingOptions(),
            'contextOptions'  => $this->service->getContextOptions(),
            'priorityOptions' => $this->service->getPriorityOptions(),
            'damageTypes'     => $this->service->getDamageTypeOptions(),
            'severityOptions' => $this->service->getSeverityOptions(),
        ]);
    }

    /**
     * Validate and store a new condition report.
     */
    public function store(Request $request, string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        ConditionService::authorise((int) $io->id, 'create');

        // Codes from the lists the form offers (ratings and damage types from
        // the Dropdown Manager), so a report stores the same codes as the rest
        // of the system.
        $validated = $request->validate([
            'assessment_date'     => 'required|date',
            'overall_rating'      => ['required', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($this->service->getRatingOptions())))],
            'context'             => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($this->service->getContextOptions())))],
            'summary'             => 'nullable|string',
            'recommendations'     => 'nullable|string',
            'priority'            => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($this->service->getPriorityOptions())))],
            'next_check_date'     => 'nullable|date',
            'environmental_notes' => 'nullable|string',
            'handling_notes'      => 'nullable|string',
            'display_notes'       => 'nullable|string',
            'storage_notes'       => 'nullable|string',
            'damage_type'         => 'nullable|array',
            'damage_type.*'       => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($this->service->getDamageTypeOptions())))],
            'damage_location.*'   => 'nullable|string|max:100',
            'damage_description.*' => 'nullable|string|max:2000',
            'damage_severity.*'   => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys($this->service->getSeverityOptions())))],
        ]);
        unset($validated['damage_type'], $validated['damage_severity'], $validated['damage_location'], $validated['damage_description']);

        $validated['information_object_id'] = $io->id;
        $validated['assessor_user_id'] = auth()->id();

        DB::transaction(function () use ($request, $validated) {
            $reportId = $this->service->createReport($validated);
            foreach ((array) $request->input('damage_type', []) as $i => $type) {
                if (empty($type)) {
                    continue;
                }
                $this->service->addDamage($reportId, [
                    'damage_type' => $type,
                    'location'    => $request->input('damage_location.' . $i),
                    'severity'    => $request->input('damage_severity.' . $i),
                    'description' => $request->input('damage_description.' . $i),
                ]);
            }
        });

        return redirect()
            ->route('io.condition', $slug)
            ->with('success', __('Condition report created successfully.'));
    }

    /**
     * Show a single condition report with its damages.
     */
    public function show(int $id)
    {
        $report = $this->service->getReport($id);
        if (!$report) {
            abort(404);
        }

        ConditionService::authorise((int) $report->information_object_id);

        // Resolve the IO for breadcrumb
        $io = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('i18n.id', '=', 'io.id')
                  ->where('i18n.culture', app()->getLocale());
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) {
                $j->on('i18n_fb.id', '=', 'io.id')
                  ->where('i18n_fb.culture', (string) config('app.fallback_locale', 'en'));
            })
            ->join('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $report->information_object_id)
            ->select('io.id', DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'), 's.slug')
            ->first();

        // #1452/#1453 - photos now live in the unified spectrum_condition_photo
        // store, linked by (source_type='report', source_id). photo_type is
        // aliased to image_type so the view renders unchanged.
        $photos = DB::table('spectrum_condition_photo')
            ->where('source_type', 'report')
            ->where('source_id', $id)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->select('*', DB::raw('photo_type as image_type'))
            ->get()
            ->each(fn ($p) => $p->file_path = ConditionService::photoUrl($p));

        // Get damages
        $damages = $this->service->getDamages($id);

        return view('ahg-io-manage::condition.show', [
            'io'         => $io,
            'report'     => $report,
            'photos'     => $photos,
            'damages'    => $damages,
            'labels'     => $this->labels(),
            'can'        => $can = \AhgCondition\Controllers\ConditionController::can($io ? (int) $io->id : 0),
            'uploadUrl'  => $can['create'] ? route('io.condition.photo.upload', $id) : null,
        ]);
    }

    /**
     * Display labels for the shared report/check view: rating and damage type
     * from the Dropdown Manager (stored older codes stay readable), photo types
     * from condition_photo_type.
     */
    private function labels(): array
    {
        return [
            'service'    => $this->service,
            'photoTypes' => (new \AhgCondition\Services\ConditionService())->getPhotoTypes(),
        ];
    }

    /**
     * Show a spectrum condition check with its photos (matching AtoM's /condition/check/{id}/photos).
     */
    public function spectrumShow(int $id)
    {
        $check = DB::table('spectrum_condition_check')->where('id', $id)->first();
        // ConAss checks (condition sync) are for administrators and editors only.
        if (!$check || (($check->material_type ?? null) === 'conass' && !\AhgCondition\Services\ConditionService::seesConass())) {
            abort(404);
        }
        ConditionService::authorise((int) $check->object_id);

        $io = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('i18n.id', '=', 'io.id')->where('i18n.culture', app()->getLocale());
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) {
                $j->on('i18n_fb.id', '=', 'io.id')->where('i18n_fb.culture', (string) config('app.fallback_locale', 'en'));
            })
            ->join('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $check->object_id)
            ->select('io.id', DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'), 's.slug')
            ->first();

        $photos = DB::table('spectrum_condition_photo')
            ->where('condition_check_id', $id)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        // Map to a report-like object for the shared view
        $report = (object) [
            'id' => $check->id,
            'information_object_id' => $check->object_id,
            'assessment_date' => $check->check_date,
            'overall_rating' => $check->overall_condition ?? $check->condition_rating ?? 'pending',
            'context' => $check->check_reason ?? 'spectrum',
            'assessor_user_id' => null,
            'summary' => $check->condition_note ?? $check->condition_notes ?? null,
            'recommendations' => $check->recommended_treatment ?? $check->recommendations ?? null,
            'priority' => $check->treatment_priority ?? null,
            'next_check_date' => $check->next_check_date ?? null,
            'environmental_notes' => $check->environment_recommendation ?? null,
            'handling_notes' => $check->handling_recommendation ?? null,
            'display_notes' => $check->display_recommendation ?? null,
            'storage_notes' => $check->storage_recommendation ?? null,
            'source' => 'spectrum',
        ];

        // Map spectrum photos to condition_image format
        $mappedPhotos = $photos->map(function ($p) {
            return (object) [
                'id' => $p->id,
                'condition_report_id' => $p->condition_check_id,
                // An address to show, never a server path (ConAss photos stream from the private store).
                'file_path' => \AhgCondition\Services\ConditionService::photoUrl($p),
                'caption' => $p->caption ?? $p->original_filename ?? null,
                'image_type' => $p->photo_type ?? 'detail',
                'annotations' => $p->annotations ?? null,
                'created_at' => $p->created_at,
            ];
        });

        $damages = collect();

        // Photos for a check are filed against the check, never a report
        // (the two tables number their rows separately). ConAss checks get
        // their photos from the condition sync, so no upload there.
        $isConass = ($check->material_type ?? null) === 'conass';

        return view('ahg-io-manage::condition.show', [
            'io' => $io,
            'report' => $report,
            'photos' => $mappedPhotos,
            'damages' => $damages,
            'labels' => $this->labels(),
            'can' => $can = \AhgCondition\Controllers\ConditionController::can($io ? (int) $io->id : 0, $isConass),
            'uploadUrl' => $can['create'] ? route('io.condition.check.photo.upload', $id) : null,
        ]);
    }

    /**
     * Upload a photo to a condition check (spectrum_condition_check), from the
     * check page. Uses the condition module's photo store and processing
     * (thumbnails, size, type checks), and files the photo against the check.
     */
    public function uploadCheckPhoto(Request $request, int $id)
    {
        $check = DB::table('spectrum_condition_check')->where('id', $id)->first();
        if (!$check || (($check->material_type ?? null) === 'conass' && !\AhgCondition\Services\ConditionService::seesConass())) {
            abort(404);
        }
        ConditionService::authorise((int) $check->object_id);
        if (($check->material_type ?? null) === 'conass') {
            return redirect()->route('io.condition.spectrum.show', $id)
                ->with('error', __('This check came from ConAss. Its photos are added in ConAss and synced.'));
        }
        abort_unless(\AhgCore\Services\AclService::hasPermission(auth()->id(), 'create', (int) $check->object_id), 403);

        $request->validate($this->photoRules());

        $file = $request->file('photo');
        $photoId = (new \AhgCondition\Services\ConditionService())->uploadPhoto(
            $id,
            ['name' => $file->getClientOriginalName(), 'tmp_name' => $file->getPathname(), 'size' => $file->getSize()],
            (string) $request->input('image_type', 'detail'),
            (string) $request->input('caption', ''),
            (int) auth()->id()
        );

        if (!$photoId) {
            return redirect()->route('io.condition.spectrum.show', $id)
                ->with('error', __('The photo could not be saved. Check that it is an image and that the repository has space.'));
        }

        return redirect()->route('io.condition.spectrum.show', $id)->with('success', __('Photo uploaded.'));
    }

    private function photoRules(): array
    {
        return [
            'photo' => 'required|image|max:10240',
            'image_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_map('strval', array_keys((new ConditionService())->getPhotoTypes())))],
            'caption' => 'nullable|string|max:500',
        ];
    }

    /**
     * Upload a photo to a condition report.
     */
    public function uploadPhoto(Request $request, int $id)
    {
        $report = $this->service->getReport($id);
        if (!$report) {
            abort(404);
        }

        ConditionService::authorise((int) $report->information_object_id, 'create');
        $request->validate($this->photoRules());

        $file = $request->file('photo');
        $photoId = (new ConditionService())->uploadReportPhoto(
            $id,
            ['name' => $file->getClientOriginalName(), 'tmp_name' => $file->getPathname(), 'size' => $file->getSize()],
            (string) ($request->input('image_type') ?: 'detail'),
            (string) $request->input('caption', ''),
            (int) auth()->id()
        );
        if (!$photoId) {
            return redirect()->route('io.condition.show', $id)
                ->with('error', __('The photo could not be saved. Check that it is an image and that the repository has space.'));
        }

        return redirect()->route('io.condition.show', $id)->with('success', __('Photo uploaded.'));
    }

    /**
     * Delete a condition photo.
     */
    /**
     * Delete a condition report with its damages and photos (heratio#1840):
     * needs delete permission on the record. Loans keep their own reports.
     */
    public function destroy(int $id)
    {
        $report = $this->service->getReport($id);
        if (! $report) {
            abort(404);
        }
        $objectId = (int) $report->information_object_id;
        ConditionService::authorise($objectId, 'delete');
        $this->service->deleteReport($id, (int) auth()->id());
        $slug = DB::table('slug')->where('object_id', $objectId)->value('slug');

        return ($slug ? redirect()->route('io.condition', $slug) : redirect('/'))
            ->with('success', __('Condition report deleted.'));
    }

    public function deletePhoto(int $id)
    {
        $service = new ConditionService();
        $photo = $service->getPhoto($id);
        if (!$photo) {
            abort(404);
        }
        ConditionService::authorise(ConditionService::recordOfPhoto($photo), 'delete');
        if ($photo->source_type === 'conass') {
            return redirect()->back()->with('error', __('This photo came from ConAss and is kept by the condition sync.'));
        }
        $service->deletePhoto($id, (int) auth()->id());

        return redirect()->back()->with('success', __('Photo deleted.'));
    }

    /**
     * Get or save annotations for a condition photo (JSON API).
     */
    public function annotation(Request $request, int $id)
    {
        // All condition photos (report and check) live in
        // spectrum_condition_photo since #1452/#1453; the old condition_image
        // rows were copied there. Looking in condition_image first handed a
        // leftover row with the same number the annotations of another photo.
        $photo = DB::table('spectrum_condition_photo')->where('id', $id)->first();

        if (!$photo || (($photo->source_type ?? null) === 'conass' && !\AhgCondition\Services\ConditionService::seesConass())) {
            return response()->json(['success' => false, 'error' => 'Photo not found'], 404);
        }

        ConditionService::authorise(ConditionService::recordOfPhoto($photo), $request->isMethod('post') ? 'update' : 'read');

        if ($request->isMethod('post')) {
            if (($photo->source_type ?? null) === 'conass') {
                return response()->json(['success' => false, 'error' => 'This photo came from ConAss. Its marks are changed in ConAss and synced.'], 409);
            }
            $request->validate(['annotations' => 'present|array|max:500']);
            (new ConditionService())->saveAnnotations($id, $request->input('annotations', []), (int) auth()->id());
            return response()->json(['success' => true]);
        }

        return response()->json([
            'success' => true,
            'annotations' => $photo->annotations ? json_decode($photo->annotations, true) : [],
        ]);
    }

    /**
     * AI Condition Assessment - POST JSON endpoint.
     * Calls the AI condition service on server 78.
     */
    public function aiAssess(Request $request)
    {
        $photoId = (int) $request->input('photo_id');
        $photo = $photoId ? (new ConditionService())->getPhoto($photoId) : null;
        if (!$photo) {
            return response()->json(['success' => false, 'error' => __('Photo not found.')], 404);
        }
        // The report goes to the record the photo belongs to, never one named in the request.
        $objectId = ConditionService::recordOfPhoto($photo);
        ConditionService::authorise($objectId, 'create');
        abort_unless($objectId && DB::table('information_object')->where('id', $objectId)->exists(), 404);

        $fullPath = ConditionService::photoFile($photo);
        if (!$fullPath) {
            return response()->json(['success' => false, 'error' => __('The photo file is missing.')]);
        }

        // Issue #99: route through VoiceLLMService so the operator's
        // /admin/ahgSettings/voice_ai choices actually take effect - provider
        // (local/cloud/hybrid), timeout, daily cloud limit, and audit toggle.
        // The previous inline curl block honoured voice_local_llm_url +
        // voice_local_llm_model only; the other 4 keys were ignored.
        try {
            $materialType = $request->input('material_type', 'unknown');
            $materialHint = $materialType !== 'unknown' ? "The object is made of {$materialType}. " : '';

            $prompt = "You are a professional conservator assessing the physical condition of a cultural heritage object from a photograph. {$materialHint}Analyze this image and provide a structured condition assessment.\n\nRespond in EXACTLY this format (one item per line):\n\nRATING: [one of: excellent, good, fair, poor, critical]\nSEVERITY: [one of: minor, moderate, severe, critical]\nDAMAGE: [comma-separated list from: tear, stain, foxing, fading, water_damage, mold, pest_damage, abrasion, brittleness, loss, crack, corrosion, discolouration, deformation, dust, none]\nDESCRIPTION: [2-3 sentences describing the visible condition]\nRECOMMENDATIONS: [1-2 sentences on conservation treatment needed]\n\nBe specific about what you observe. If the object appears in good condition with no visible damage, say so. Do not invent damage that is not visible.";

            $imageBase64 = base64_encode(file_get_contents($fullPath));
            $mimeType = function_exists('mime_content_type') ? (mime_content_type($fullPath) ?: 'image/jpeg') : 'image/jpeg';

            $llmResult = (new \AhgCore\Services\VoiceLLMService())->chat($prompt, $imageBase64, [
                'temperature' => 0,
                'media_type'  => $mimeType,
                'max_tokens'  => 1024,
            ]);

            if (!$llmResult['ok']) {
                \Illuminate\Support\Facades\Log::warning('condition photo scan failed', ['photo' => $photoId, 'provider' => $llmResult['provider'] ?? null, 'error' => $llmResult['error'] ?? null]);

                return response()->json(['success' => false, 'error' => __('The AI service did not answer. Try again later.')]);
            }

            $rawText = (string) $llmResult['text'];

            // Parse line-based response (matching AtoM ConditionAIService::parseResponse)
            $validRatings = ['excellent', 'good', 'fair', 'poor', 'critical'];
            $validSeverities = ['minor', 'moderate', 'severe', 'critical'];
            $validDamageTypes = ['tear','stain','foxing','fading','water_damage','mold','pest_damage','abrasion','brittleness','loss','crack','corrosion','discolouration','deformation','dust'];
            $damageSynonyms = [
                'water'=>'water_damage','moisture'=>'water_damage','wet'=>'water_damage',
                'mould'=>'mold','fungus'=>'mold','fungal'=>'mold',
                'insect'=>'pest_damage','pest'=>'pest_damage','bug'=>'pest_damage',
                'fade'=>'fading','faded'=>'fading',
                'torn'=>'tear','rip'=>'tear','split'=>'tear',
                'rust'=>'corrosion','oxidation'=>'corrosion','tarnish'=>'corrosion',
                'brittle'=>'brittleness','fragile'=>'brittleness',
                'missing'=>'loss','lacuna'=>'loss',
                'warp'=>'deformation','warped'=>'deformation','buckle'=>'deformation',
                'discolor'=>'discolouration','yellowing'=>'discolouration',
                'dirty'=>'dust','grime'=>'dust','soiled'=>'dust',
            ];

            $result = [
                'success' => true,
                'overall_rating' => 'fair',
                'severity' => 'moderate',
                'damage_types' => [],
                'description' => '',
                'recommendations' => '',
            ];

            foreach (explode("\n", $rawText) as $line) {
                $line = trim($line);
                if (preg_match('/^RATING:\s*(.+)/i', $line, $m)) {
                    $r = strtolower(trim($m[1]));
                    if (in_array($r, $validRatings)) $result['overall_rating'] = $r;
                } elseif (preg_match('/^SEVERITY:\s*(.+)/i', $line, $m)) {
                    $s = strtolower(trim($m[1]));
                    if (in_array($s, $validSeverities)) $result['severity'] = $s;
                } elseif (preg_match('/^DAMAGE:\s*(.+)/i', $line, $m)) {
                    $damages = array_map('trim', explode(',', strtolower($m[1])));
                    foreach ($damages as $d) {
                        $d = str_replace(' ', '_', $d);
                        if ($d === 'none') continue;
                        $matched = in_array($d, $validDamageTypes) ? $d : ($damageSynonyms[$d] ?? null);
                        if ($matched) {
                            $result['damage_types'][] = [
                                'type' => $matched,
                                'severity' => $result['severity'],
                            ];
                        }
                    }
                } elseif (preg_match('/^DESCRIPTION:\s*(.+)/i', $line, $m)) {
                    $result['description'] = trim($m[1]);
                } elseif (preg_match('/^RECOMMENDATIONS?:\s*(.+)/i', $line, $m)) {
                    $result['recommendations'] = trim($m[1]);
                }
            }

            if (empty($result['description'])) {
                $result['description'] = $rawText;
            }

            $reportId = DB::transaction(function () use ($result, $objectId) {
                $id = $this->service->createReport([
                    'information_object_id' => $objectId,
                    'assessor_user_id' => auth()->id(),
                    'assessment_date' => now()->toDateString(),
                    'context' => 'ai_assessment',
                    'overall_rating' => $result['overall_rating'],
                    'summary' => $result['description'],
                    'recommendations' => $result['recommendations'],
                    'priority' => match ($result['severity']) {
                        'minor' => 'low', 'severe' => 'high', 'critical' => 'urgent', default => 'normal',
                    },
                ]);
                foreach ($result['damage_types'] as $dmg) {
                    $this->service->addDamage($id, [
                        'damage_type' => $dmg['type'],
                        'severity' => $dmg['severity'],
                        'treatment_required' => $result['severity'] !== 'minor' ? 1 : 0,
                    ]);
                }

                return $id;
            });

            $result['report_id'] = $reportId;

            return response()->json($result);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['success' => false, 'error' => __('The scan could not be completed.')]);
        }
    }

    /**
     * Resolve assessor user ID to a display name.
     */
    private function resolveAssessor(?int $userId): string
    {
        if (!$userId) {
            return '-';
        }

        $user = DB::table('user')
            ->where('id', $userId)
            ->select('username')
            ->first();

        return $user->username ?? '-';
    }

    /**
     * Look up an information object by slug.
     */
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
                DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'),
                's.slug'
            )
            ->first();
    }
}
