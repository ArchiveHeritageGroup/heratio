<?php

/**
 * ExhibitionController - Controller for Heratio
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

namespace AhgExhibition\Controllers;

use AhgExhibition\Services\ExhibitionMediaService;
use AhgExhibition\Services\ExhibitionObjectDetailsService;
use AhgExhibition\Services\ExhibitionService;
use AhgExhibition\Services\ExhibitionVenueService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExhibitionController extends Controller
{
    protected ExhibitionService $service;

    public function __construct()
    {
        $this->service = new ExhibitionService(app()->getLocale());
    }

    public function index(Request $request)
    {
        $filters = array_filter([
            'status' => $request->get('status'),
            'exhibition_type' => $request->get('type'),
            'year' => $request->get('year'),
            'search' => $request->get('search'),
        ]);

        $page = max(1, (int) $request->get('page', 1));
        $limit = 20;
        $result = $this->service->search($filters, $limit, ($page - 1) * $limit);

        $types = $this->service->getTypes();
        $statuses = $this->service->getStatuses();
        $stats = $this->service->getStatistics();

        // Dashboard widgets (PSIS parity: exhibition/dashboard)
        $currentExhibitions = $this->service->getCurrentExhibitions(5);
        $upcomingExhibitions = $this->service->getUpcomingExhibitions(5);
        $pendingChecklists = $this->service->getPendingChecklists(10);
        $recentActivity = $this->service->getRecentActivity(10);
        $calendarEvents = $this->service->getCalendarEvents(30, 10);

        return view('ahg-exhibition::index', [
            'exhibitions' => $result['results'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => ceil($result['total'] / $limit),
            'filters' => $filters,
            'types' => $types,
            'statuses' => $statuses,
            'stats' => $stats,
            'currentExhibitions' => $currentExhibitions,
            'upcomingExhibitions' => $upcomingExhibitions,
            'pendingChecklists' => $pendingChecklists,
            'recentActivity' => $recentActivity,
            'calendarEvents' => $calendarEvents,
        ]);
    }

    public function show(Request $request, $id)
    {
        if (is_numeric($id)) {
            $exhibition = $this->service->get((int) $id, true);
        } else {
            $ex = $this->service->getBySlug($id);
            $exhibition = $ex ? $this->service->get($ex->id, true) : null;
        }

        abort_unless($exhibition, 404, 'Exhibition not found');

        $validTransitions = $this->service->getValidTransitions($exhibition->status);
        $statuses = $this->service->getStatusesWithColors();
        $mediaUsages = $this->media()->getMediaUsages();
        $exhibition->media = $this->media()->getMedia((int) $exhibition->id);
        $venue = (new ExhibitionVenueService)->find((int) ($exhibition->venue_id ?? 0));

        return view('ahg-exhibition::show', compact('exhibition', 'validTransitions', 'statuses', 'mediaUsages', 'venue'));
    }

    /**
     * Move the exhibition to its next workflow status (AJAX from the
     * "Change Status" menu on the exhibition page).
     */
    public function transition(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|string|max:50',
            'reason' => 'nullable|string|max:65535',
        ]);

        try {
            $this->service->transitionStatus($id, $data['status'], auth()->id(), $data['reason'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Planning, results, insurance and sponsor columns (the "More details"
     * part of the form). They existed in the table with no screen.
     */
    private const DETAIL_RULES = [
        'planning_start_date' => 'nullable|date',
        'preparation_start_date' => 'nullable|date',
        'installation_start_date' => 'nullable|date',
        'actual_closing_date' => 'nullable|date',
        'actual_cost' => 'nullable|numeric|min:0|max:9999999999',
        'actual_visitors' => 'nullable|integer|min:0',
        'total_insurance_value' => 'nullable|numeric|min:0|max:9999999999999',
        'insurance_provider' => 'nullable|string|max:255',
        'insurance_policy_number' => 'nullable|string|max:100',
        'sponsored_by' => 'nullable|string|max:65535',
    ];

    /**
     * Form fields shared by add and edit, validated against the real
     * exhibition columns. The old forms posted start_date, end_date, venue,
     * curator, designer, budget and target_audience - none of which exist -
     * so every save failed with an SQL error.
     */
    private function formData(Request $request): array
    {
        $types = array_keys($this->service->getTypes());
        $statuses = array_keys($this->service->getStatuses());
        $currencies = array_keys($this->service->getCurrencies());

        $data = $request->validate([
            'title' => 'required|string|max:500',
            'subtitle' => 'nullable|string|max:500',
            'exhibition_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in($types)],
            'status' => ['nullable', 'string', \Illuminate\Validation\Rule::in($statuses)],
            'project_code' => 'nullable|string|max:50',
            'theme' => 'nullable|string|max:65535',
            'description' => 'nullable|string|max:65535',
            'opening_date' => 'nullable|date',
            'closing_date' => 'nullable|date|after_or_equal:opening_date',
            'venue_id' => 'nullable|integer|exists:exhibition_venue,id',
            'venue_name' => 'nullable|string|max:255',
            'curator_name' => 'nullable|string|max:255',
            'designer_name' => 'nullable|string|max:255',
            'organized_by' => 'nullable|string|max:255',
            'budget_amount' => 'nullable|numeric|min:0',
            'budget_currency' => ['nullable', 'string', 'size:3', \Illuminate\Validation\Rule::in($currencies)],
            'expected_visitors' => 'nullable|integer|min:0',
            'admission_fee' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:65535',
        ] + self::DETAIL_RULES);
        $data['is_free_admission'] = $request->boolean('is_free_admission') ? 1 : 0;
        // The form has one currency; admission is charged in it too (the column
        // otherwise keeps its install default whatever the budget currency is).
        if (! empty($data['budget_currency'])) {
            $data['admission_currency'] = $data['budget_currency'];
        }

        // Leave the column defaults (temporary / concept) in place when unset.
        foreach (['exhibition_type', 'status', 'budget_currency'] as $k) {
            if (empty($data[$k])) {
                unset($data[$k]);
            }
        }

        return $data;
    }

    public function add(Request $request)
    {
        $types = $this->service->getTypes();
        $statuses = $this->service->getStatuses();

        $currencies = $this->service->getCurrencies();
        $venues = (new ExhibitionVenueService)->forPicker();

        if ($request->isMethod('post')) {
            $id =$this->service->create($this->formData($request) + ['created_by' => auth()->id()]);

            return redirect()->route('exhibition.show', $id)->with('notice', __('Exhibition created'));
        }

        return view('ahg-exhibition::add', compact('types', 'statuses', 'currencies', 'venues'));
    }

    public function edit(Request $request, int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404, 'Exhibition not found');

        $types = $this->service->getTypes();
        $statuses = $this->service->getStatuses();

        $currencies = $this->service->getCurrencies();
        $venues = (new ExhibitionVenueService)->forPicker((int) ($exhibition->venue_id ?? 0));

        if ($request->isMethod('post')) {
            $this->service->update($id, $this->formData($request) + ['updated_by' => auth()->id()]);

            return redirect()->route('exhibition.show', $id)->with('notice', __('Exhibition updated'));
        }

        return view('ahg-exhibition::edit', compact('exhibition', 'types', 'statuses', 'currencies', 'venues'));
    }

    /**
     * The exhibition index already is the dashboard (stat cards, currently
     * open, upcoming, workflow, pending checklist items, activity, calendar),
     * so /exhibition/dashboard renders that page rather than a second copy.
     */
    public function dashboard(Request $request)
    {
        return $this->index($request);
    }

    public function objects(Request $request, int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404);

        $objectStatuses = $this->service->getObjectStatuses();
        $details = new ExhibitionObjectDetailsService;
        $detailChoices = $details->choices($exhibition->objects);
        $loanLabels = $details->loanLabels($exhibition->objects->pluck('loan_id')->all());
        // The section buttons filter the table (they only changed the button colour before).
        $currentSection = (string) $request->query('section', '');
        $allObjectCount = $exhibition->objects->count();
        if ($currentSection !== '') {
            $exhibition->objects = $exhibition->objects->where('section_id', (int) $currentSection)->values();
        }

        return view('ahg-exhibition::objects', compact('exhibition', 'objectStatuses', 'detailChoices', 'loanLabels', 'currentSection', 'allObjectCount'));
    }

    public function objectList(int $id)
    {
        $exhibition = $this->service->get($id);
        abort_unless($exhibition, 404);

        $objects = $this->service->generateObjectList($id);
        $sections = $this->service->getSections($id);

        return view('ahg-exhibition::object-list', compact('exhibition', 'objects', 'sections'));
    }

    public function objectListCsv(int $id)
    {
        $exhibition = $this->service->get($id);
        abort_unless($exhibition, 404);

        $csv = $this->service->exportObjectListCsv($id);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="exhibition_objects_'.$id.'.csv"',
        ]);
    }

    public function storylines(int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404);

        $narrativeTypes = $this->service->getNarrativeTypes();
        $audiences = $this->service->getTargetAudiences();

        return view('ahg-exhibition::storylines', compact('exhibition', 'narrativeTypes', 'audiences'));
    }

    public function storyline(int $exhibitionId, int $storylineId)
    {
        $exhibition = $this->service->get($exhibitionId);
        abort_unless($exhibition, 404);

        $storyline = $this->service->getStoryline($storylineId);
        abort_unless($storyline, 404);

        // #1481: the view reads $storyline->stops and nothing populated it, so
        // the stop list rendered empty on every storyline.
        $storyline->stops = $this->service->getStorylineStops($storylineId);

        // A stop must name an exhibition object (NOT NULL + FK), so the form
        // needs something to choose from.
        $objects = $this->service->get($exhibitionId, true)->objects ?? collect();

        return view('ahg-exhibition::storyline', compact('exhibition', 'storyline', 'objects'));
    }

    /**
     * Add a stop to a storyline - #1481.
     *
     * The form has existed since the view was written and posted to the GET
     * route above, so pressing "Add Stop" raised a 405 and nothing ever wrote
     * exhibition_storyline_stop.
     */
    public function storeStorylineStop(Request $request, int $exhibitionId, int $storylineId)
    {
        // The storyline must be this exhibition's, and the object one placed in it
        // (any exhibition's object was accepted before, as the edit form already refused).
        $this->requireStoryline($exhibitionId, $storylineId);

        $data = $request->validate([
            'exhibition_object_id'   => ['required', 'integer', Rule::exists('exhibition_object', 'id')->where('exhibition_id', $exhibitionId)
                ->where(fn ($q) => \AhgExhibition\Services\ExhibitionPlacements::onlyCurrent($q))],
            'title'                  => 'required|string|max:255',
            'narrative_text'         => 'nullable|string|max:65535',
            'audio_duration_seconds' => 'nullable|integer|min:0',
            'sequence_order'         => 'nullable|integer|min:1',
        ]);

        $this->service->createStorylineStop($storylineId, $data);

        return redirect()
            ->route('exhibition.storyline', ['exhibitionId' => $exhibitionId, 'storylineId' => $storylineId])
            ->with('success', __('Stop added.'));
    }

    public function sections(int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404);

        $sectionTypes = $this->service->getSectionTypes();

        return view('ahg-exhibition::sections', compact('exhibition', 'sectionTypes'));
    }

    public function events(int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404);

        $eventTypes = $this->service->getEventTypes();

        return view('ahg-exhibition::events', compact('exhibition', 'eventTypes'));
    }

    public function checklists(int $id)
    {
        $exhibition = $this->service->get($id, true);
        abort_unless($exhibition, 404);

        $templates = $this->service->getChecklistTemplates();

        return view('ahg-exhibition::checklists', compact('exhibition', 'templates'));
    }

    // Sub-page writes. The forms on the objects, sections, storylines, events
    // and checklists pages posted to their GET-only routes and raised a 405.

    private function backTo(string $route, int $id, string $message)
    {
        return redirect()->route($route, ['id' => $id])->with('notice', $message);
    }

    /** Ensure the exhibition exists; 404 otherwise. */
    private function requireExhibition(int $id): void
    {
        abort_unless($this->service->get($id), 404, __('Exhibition not found'));
    }

    /** Validation rule: a section id that belongs to this exhibition. */
    private function sectionRule(int $id): array
    {
        return ['nullable', 'integer', Rule::exists('exhibition_section', 'id')->where('exhibition_id', $id)];
    }

    // Objects

    /** JSON object picker for the Add Object dialog. */
    public function searchObjects(Request $request, int $id)
    {
        $this->requireExhibition($id);
        $q = trim((string) ($request->validate(['q' => 'nullable|string|max:255'])['q'] ?? ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['objects' => []]);
        }

        return response()->json(['objects' => $this->service->searchObjects($id, $q)]);
    }

    private function objectPlacementRules(int $id): array
    {
        return [
            'section_id' => $this->sectionRule($id),
            'display_position' => 'nullable|string|max:100',
            'installation_notes' => 'nullable|string|max:65535',
            'insurance_value' => 'nullable|numeric|min:0|max:9999999999999',
            'lender_institution' => 'nullable|string|max:255',
        ];
    }

    public function storeObject(Request $request, int $id)
    {
        $this->requireExhibition($id);

        $data = $request->validate([
            'information_object_id' => [
                'required', 'integer', 'not_in:1',
                Rule::exists('information_object', 'id'),
                // Objects removed earlier stay as history rows and may be added again.
                Rule::unique('exhibition_object', 'information_object_id')->where('exhibition_id', $id)
                    ->where(fn ($q) => \AhgExhibition\Services\ExhibitionPlacements::onlyCurrent($q)),
            ],
        ] + $this->objectPlacementRules($id), [
            'information_object_id.required' => __('Choose an object from the search results.'),
            'information_object_id.unique' => __('That object is already in this exhibition.'),
        ]);
        $data['requires_loan'] = $request->boolean('requires_loan');

        $this->service->addObject($id, (int) $data['information_object_id'], $data);

        return $this->backTo('exhibition.objects', $id, __('Object added to exhibition'));
    }

    public function updateObject(Request $request, int $id, int $objectId)
    {
        $this->requireExhibition($id);

        $data = $request->validate($this->objectPlacementRules($id) + [
            'sequence_order' => 'nullable|integer|min:0',
            'status' => ['nullable', 'string', Rule::in(array_keys($this->service->getObjectStatuses()))],
            'status_notes' => 'nullable|string|max:65535',
        ]);
        // Only the fields that were posted are written, so a caller that sends
        // just a status (or one field) does not blank the rest of the placement.
        $update = [];
        foreach (['section_id', 'display_position', 'installation_notes', 'insurance_value', 'lender_institution'] as $field) {
            if ($request->exists($field)) {
                $update[$field] = $data[$field] ?? null;
            }
        }
        if ($request->exists('sequence_order')) {
            $update['sequence_order'] = (int) ($data['sequence_order'] ?? 0);
        }
        if ($request->exists('requires_loan')) {
            $update['requires_loan'] = $request->boolean('requires_loan') ? 1 : 0;
            if (! $update['requires_loan']) {
                $update['lender_institution'] = null;
            }
        }
        $ioId = (int) \Illuminate\Support\Facades\DB::table('exhibition_object')->where('id', $objectId)->where('exhibition_id', $id)->value('information_object_id');
        abort_unless($ioId > 0, 404);
        $update += (new ExhibitionObjectDetailsService)->fromRequest($request, $ioId);
        if ($update !== []) {
            $this->service->updateObject($id, $objectId, $update);
        }

        if (! empty($data['status'])) {
            $this->service->updateObjectStatus($id, $objectId, $data['status'], auth()->id(), $data['status_notes'] ?? null);
        }

        return $this->backTo('exhibition.objects', $id, __('Object updated'));
    }

    public function removeObject(int $id, int $objectId)
    {
        $this->requireExhibition($id);
        $this->service->removeObject($id, $objectId, auth()->id());

        return $this->backTo('exhibition.objects', $id, __('Object removed from exhibition'));
    }

    // Installation images

    private function media(): ExhibitionMediaService
    {
        return app(ExhibitionMediaService::class);
    }

    public function storeMedia(Request $request, int $id)
    {
        $this->requireExhibition($id);

        $data = $request->validate([
            'image' => 'required|file|image|mimes:'.implode(',', ExhibitionMediaService::MEDIA_EXTS).'|max:25600',
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:65535',
            'credits' => 'nullable|string|max:500',
            'usage_type' => ['required', 'string', Rule::in(array_keys($this->media()->getMediaUsages()))],
            'section_id' => $this->sectionRule($id),
            'is_primary' => 'nullable|boolean',
        ], [
            'image.required' => __('Choose an image to upload.'),
        ]);

        $this->media()->addMedia($id, $request->file('image'), $data);

        return redirect()->route('exhibition.show', ['id' => $id])->withFragment('installation-images')
            ->with('notice', __('Image added'));
    }

    public function deleteMedia(int $id, int $mediaId)
    {
        $this->requireExhibition($id);
        $this->media()->deleteMedia($id, $mediaId);

        return redirect()->route('exhibition.show', ['id' => $id])->withFragment('installation-images')
            ->with('notice', __('Image deleted'));
    }

    /** Stream one installation image (signed-in users only, like the exhibition pages). */
    public function mediaFile(int $id, int $mediaId)
    {
        $row = $this->media()->getMediaItem($id, $mediaId);
        $path = $row ? $this->media()->mediaAbsolutePath($row) : null;
        abort_if($path === null, 404);

        $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($path);
        $response->headers->set('Content-Type', $row->mime_type ?: 'image/jpeg');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, max-age=3600');

        return $response;
    }

    /** Drag-and-drop order from the objects table (JSON). */
    public function reorderObjects(Request $request, int $id)
    {
        $this->requireExhibition($id);

        $data = $request->validate([
            'order' => 'required|array|max:5000',
            'order.*.id' => 'required|integer',
            'order.*.sequence_order' => 'required|integer|min:0',
        ]);
        $this->service->reorderObjects($id, $data['order']);

        return response()->json(['success' => true]);
    }

    // Sections

    private function sectionRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:65535',
            'narrative' => 'nullable|string|max:65535',
            'section_type' => ['nullable', 'string', Rule::in(array_keys($this->service->getSectionTypes()))],
            'gallery_name' => 'nullable|string|max:100',
            'floor_level' => 'nullable|string|max:20',
            'square_meters' => 'nullable|numeric|min:0|max:999999.99',
            'theme' => 'nullable|string|max:255',
            'color_scheme' => 'nullable|string|max:100',
            'sequence_order' => 'nullable|integer|min:0',
        ];
    }

    public function storeSection(Request $request, int $id)
    {
        $this->requireExhibition($id);
        $this->service->addSection($id, $request->validate($this->sectionRules()));

        return $this->backTo('exhibition.sections', $id, __('Section added'));
    }

    public function updateSection(Request $request, int $id, int $sectionId)
    {
        $this->requireExhibition($id);
        $data = $request->validate($this->sectionRules());
        $data['section_type'] = ($data['section_type'] ?? null) ?: 'gallery';
        $data['sequence_order'] = (int) ($data['sequence_order'] ?? 0);
        $this->service->updateSection($id, $sectionId, $data);

        return $this->backTo('exhibition.sections', $id, __('Section updated'));
    }

    public function deleteSection(int $id, int $sectionId)
    {
        $this->requireExhibition($id);
        $this->service->deleteSection($id, $sectionId);

        return $this->backTo('exhibition.sections', $id, __('Section deleted'));
    }

    /** Drag-and-drop order from the section cards (JSON). */
    public function reorderSections(Request $request, int $id)
    {
        $this->requireExhibition($id);
        $data = $request->validate(['order' => 'required|array|max:1000', 'order.*' => 'required|integer']);
        $this->service->reorderSections($id, $data['order']);

        return response()->json(['success' => true]);
    }

    // Storylines

    private function storylineRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'narrative_type' => ['nullable', 'string', Rule::in(array_keys($this->service->getNarrativeTypes()))],
            'introduction' => 'nullable|string|max:65535',
            'target_audience' => ['nullable', 'string', Rule::in(array_keys($this->service->getTargetAudiences()))],
            'estimated_duration_minutes' => 'nullable|integer|min:0|max:100000',
        ];
    }

    public function storeStoryline(Request $request, int $id)
    {
        $this->requireExhibition($id);
        $data = $request->validate($this->storylineRules());
        $data['is_primary'] = $request->boolean('is_primary');
        $this->service->createStoryline($id, $data, auth()->id());

        return $this->backTo('exhibition.storylines', $id, __('Storyline created'));
    }

    public function updateStoryline(Request $request, int $id, int $storylineId)
    {
        $this->requireExhibition($id);
        $data = $request->validate($this->storylineRules());
        $data['is_primary'] = $request->boolean('is_primary');
        $this->service->updateStoryline($id, $storylineId, $data);

        return $this->backTo('exhibition.storylines', $id, __('Storyline updated'));
    }

    public function deleteStoryline(int $id, int $storylineId)
    {
        $this->requireExhibition($id);
        $this->service->deleteStoryline($id, $storylineId);

        return $this->backTo('exhibition.storylines', $id, __('Storyline deleted'));
    }

    /** A storyline of this exhibition, or 404. */
    private function requireStoryline(int $exhibitionId, int $storylineId): void
    {
        $storyline = $this->service->getStoryline($storylineId);
        abort_unless($storyline && (int) $storyline->exhibition_id === $exhibitionId, 404);
    }

    public function updateStorylineStop(Request $request, int $exhibitionId, int $storylineId, int $stopId)
    {
        $this->requireStoryline($exhibitionId, $storylineId);

        $data = $request->validate([
            'exhibition_object_id' => ['required', 'integer', Rule::exists('exhibition_object', 'id')->where('exhibition_id', $exhibitionId)
                ->where(fn ($q) => \AhgExhibition\Services\ExhibitionPlacements::onlyCurrent($q))],
            'title' => 'required|string|max:255',
            'narrative_text' => 'nullable|string|max:65535',
            'audio_duration_seconds' => 'nullable|integer|min:0',
            'sequence_order' => 'nullable|integer|min:1',
        ]);
        $this->service->updateStorylineStop($storylineId, $stopId, $data);

        return redirect()
            ->route('exhibition.storyline', ['exhibitionId' => $exhibitionId, 'storylineId' => $storylineId])
            ->with('success', __('Stop updated.'));
    }

    public function deleteStorylineStop(int $exhibitionId, int $storylineId, int $stopId)
    {
        $this->requireStoryline($exhibitionId, $storylineId);
        $this->service->deleteStorylineStop($storylineId, $stopId);

        return redirect()
            ->route('exhibition.storyline', ['exhibitionId' => $exhibitionId, 'storylineId' => $storylineId])
            ->with('success', __('Stop deleted.'));
    }

    // Events

    private function eventData(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'event_type' => ['required', 'string', Rule::in(array_keys($this->service->getEventTypes()))],
            'description' => 'nullable|string|max:65535',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'location_notes' => 'nullable|string|max:255',
            'max_attendees' => 'nullable|integer|min:1',
            'ticket_price' => 'nullable|numeric|min:0|max:99999999.99',
            'presenter_name' => 'nullable|string|max:255',
        ]);
        $data['requires_registration'] = $request->boolean('requires_registration');
        $data['is_free'] = $request->boolean('is_free');

        return $data;
    }

    public function storeEvent(Request $request, int $id)
    {
        $this->requireExhibition($id);
        $this->service->createEvent($id, $this->eventData($request), auth()->id());

        return $this->backTo('exhibition.events', $id, __('Event created'));
    }

    public function updateEvent(Request $request, int $id, int $eventId)
    {
        $this->requireExhibition($id);
        $this->service->updateEvent($id, $eventId, $this->eventData($request));

        return $this->backTo('exhibition.events', $id, __('Event updated'));
    }

    public function deleteEvent(int $id, int $eventId)
    {
        $this->requireExhibition($id);
        $this->service->deleteEvent($id, $eventId);

        return $this->backTo('exhibition.events', $id, __('Event deleted'));
    }

    // Checklists

    public function storeChecklist(Request $request, int $id)
    {
        $this->requireExhibition($id);

        $data = $request->validate([
            'template_id' => 'required|integer|exists:exhibition_checklist_template,id',
            'assigned_to' => 'nullable|integer|exists:user,id',
        ]);
        $this->service->createChecklistFromTemplate($id, (int) $data['template_id'], $data['assigned_to'] ?? null);

        return $this->backTo('exhibition.checklists', $id, __('Checklist created'));
    }

    public function storeChecklistItem(Request $request, int $id, int $checklistId)
    {
        $this->requireExhibition($id);
        abort_unless($this->service->checklistBelongsTo($id, $checklistId), 404);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'category' => 'nullable|string|max:100',
        ]);
        $data['is_required'] = $request->boolean('is_required');
        $this->service->addChecklistItem($checklistId, $data);

        return $this->backTo('exhibition.checklists', $id, __('Item added to checklist'));
    }

    public function completeChecklistItem(Request $request, int $id, int $itemId)
    {
        $this->requireExhibition($id);
        $data = $request->validate(['notes' => 'nullable|string|max:65535']);
        $this->service->completeChecklistItem($id, $itemId, auth()->id(), $data['notes'] ?? null);

        return $this->backTo('exhibition.checklists', $id, __('Item completed'));
    }

    /**
     * Delete the exhibition (Delete button on its page). Its objects, sections,
     * storylines, events, checklists and images go with it; loans and 3D space
     * placements that pointed at it are kept and unlinked.
     */
    public function destroy(int $id)
    {
        abort_unless((new \AhgExhibition\Services\ExhibitionDeletionService)->delete($id), 404, __('Exhibition not found'));

        return redirect()->route('exhibition.index')->with('notice', __('Exhibition deleted.'));
    }
}
