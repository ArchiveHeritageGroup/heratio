<?php

/**
 * AccessionController - Controller for Heratio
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

namespace AhgAccessionManage\Controllers;

use AhgAccessionManage\Services\AccessionBrowseService;
use AhgAccessionManage\Services\AccessionIntakeService;
use AhgAccessionManage\Services\AccessionRelatedDataService;
use AhgAccessionManage\Services\AccessionService;
use AhgAccessionManage\Services\CaaisProfileService;
use AhgCore\Pagination\SimplePager;
use AhgCore\Services\SettingHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use AhgCore\Support\I18nFallback;

class AccessionController extends Controller
{
    protected AccessionService $service;

    protected CaaisProfileService $caais;

    protected AccessionRelatedDataService $related;

    protected AccessionIntakeService $intake;

    public function __construct()
    {
        $this->service = new AccessionService(app()->getLocale());
        $this->caais = new CaaisProfileService(app()->getLocale());
        $this->related = new AccessionRelatedDataService(app()->getLocale());
        $this->intake = new AccessionIntakeService(app()->getLocale());
    }

    public function intakeQueue(Request $request)
    {
        $culture = app()->getLocale();

        $rows = DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', $culture))
            ->join('object', 'accession.id', '=', 'object.id')
            ->leftJoin('slug', function ($j) {
                $j->on('accession.id', '=', 'slug.object_id');
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as status_term', 'accession.processing_status_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as priority_term', 'accession.processing_priority_id', $culture))
            // Completed accessions have left the queue; one without a status has not.
            ->where(fn ($w) => $w->whereNull('accession.processing_status_id')
                ->orWhereNotIn('accession.processing_status_id', fn ($q) => $q->select('term.id')->from('term')
                    ->join('term_i18n', 'term_i18n.id', '=', 'term.id')
                    ->where('term.taxonomy_id', 65)->where('term_i18n.culture', 'en')->where('term_i18n.name', 'Complete')))
            ->select([
                'accession.id',
                'accession.identifier',
                I18nFallback::col('accession_i18n', 'title', 'title'),
                'accession.date',
                I18nFallback::col('status_term', 'name', 'status_name'),
                I18nFallback::col('priority_term', 'name', 'priority_name'),
                'slug.slug',
                'object.created_at',
                'object.updated_at',
            ])
            ->orderBy('accession.date', 'desc')
            ->paginate($request->get('limit', 25));

        return view('ahg-accession-manage::intake-queue', [
            'rows' => $rows,
        ]);
    }

    public function dashboard(Request $request)
    {
        $culture = app()->getLocale();

        $total = DB::table('accession')->count();

        $byStatus = DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'accession.processing_status_id', $culture))
            ->select(DB::raw('COALESCE(COALESCE(term_i18n.name, term_i18n_fb.name), "Unassigned") as status_name'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('status_name')
            ->orderByDesc('cnt')
            ->get();

        $byPriority = DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'accession.processing_priority_id', $culture))
            ->select(DB::raw('COALESCE(COALESCE(term_i18n.name, term_i18n_fb.name), "Unassigned") as priority_name'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('priority_name')
            ->orderByDesc('cnt')
            ->get();

        $recentCount = DB::table('accession')
            ->join('object', 'accession.id', '=', 'object.id')
            ->where('object.created_at', '>=', now()->subDays(30))
            ->count();

        return view('ahg-accession-manage::dashboard', [
            'total' => $total,
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'recentCount' => $recentCount,
        ]);
    }

    public function valuationReport(Request $request)
    {
        $culture = app()->getLocale();

        $rows = DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', $culture))
            ->join('object', 'accession.id', '=', 'object.id')
            ->leftJoin('slug', function ($j) {
                $j->on('accession.id', '=', 'slug.object_id');
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as type_term', 'accession.acquisition_type_id', $culture))
            ->select([
                'accession.id',
                'accession.identifier',
                I18nFallback::col('accession_i18n', 'title', 'title'),
                'accession.date',
                I18nFallback::col('accession_i18n', 'received_extent_units', 'received_extent_units'),
                I18nFallback::col('accession_i18n', 'appraisal', 'appraisal'),
                I18nFallback::col('type_term', 'name', 'acquisition_type'),
                'slug.slug',
            ])
            ->orderBy('accession.identifier')
            ->paginate($request->get('limit', 25));

        return view('ahg-accession-manage::valuation-report', [
            'rows' => $rows,
        ]);
    }

    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $browseService = new AccessionBrowseService($culture);

        $result = $browseService->browse([
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'lastUpdated'),
            'sortDir' => $request->get('sortDir', ''),
            'subquery' => $request->get('subquery', ''),
        ]);

        $pager = new SimplePager($result);
        $termNames = $browseService->resolveTermNames($result['hits'] ?? []);

        return view('ahg-accession-manage::browse', [
            'pager' => $pager,
            'termNames' => $termNames,
            'sortOptions' => [
                'alphabetic' => 'Title',
                'identifier' => 'Accession number',
                'date' => 'Acquisition date',
                'lastUpdated' => 'Date modified',
            ],
        ]);
    }

    public function exportCsv()
    {
        $culture = app()->getLocale();

        $rows = DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', $culture))
            ->join('object', 'accession.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as status_term', 'accession.processing_status_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as priority_term', 'accession.processing_priority_id', $culture))
            ->select([
                'accession.identifier',
                I18nFallback::col('accession_i18n', 'title', 'title'),
                'accession.date',
                I18nFallback::col('status_term', 'name', 'status'),
                I18nFallback::col('priority_term', 'name', 'priority'),
                'object.created_at',
                'object.updated_at',
            ])
            ->orderBy('accession.identifier')
            ->get();

        return new StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Identifier', 'Title', 'Accession Date', 'Status', 'Priority', 'Created', 'Updated']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->identifier,
                    $row->title,
                    $row->date,
                    $row->status ?? '',
                    $row->priority ?? '',
                    $row->created_at,
                    $row->updated_at,
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="accessions-'.date('Ymd').'.csv"',
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        // Resolve term names for type/priority/status IDs
        $termIds = array_filter([
            $accession->acquisition_type_id,
            $accession->processing_priority_id,
            $accession->processing_status_id,
            $accession->resource_type_id,
        ]);
        $termNames = $this->service->getTermNames($termIds);

        // Get donors (plural) via relation table with contacts
        $donors = $this->service->getDonors($accession->id);
        foreach ($donors as $donorItem) {
            $donorItem->contacts = $this->service->getDonorContacts($donorItem->id);
        }
        $donor = $donors->first();

        // Get deaccessions
        $deaccessions = $this->service->getDeaccessions($accession->id);
        // Add slugs to deaccessions
        foreach ($deaccessions as $d) {
            $d->slug = $this->service->getSlug($d->id) ?? $d->id;
        }

        // Resolve deaccession scope term names
        $scopeIds = $deaccessions->pluck('scope_id')->filter()->unique()->values()->toArray();
        $scopeNames = $this->service->getTermNames($scopeIds);

        // Get accruals and accrual-to
        $accruals = $this->service->getAccruals($accession->id);
        $accrualTo = $this->service->getAccrualTo($accession->id);

        // Get creators, dates, events
        $creators = $this->service->getCreators($accession->id);
        $dates = $this->service->getDates($accession->id);
        $accessionEvents = $this->service->getAccessionEvents($accession->id);

        // Get alternative identifiers
        $alternativeIdentifiers = $this->service->getAlternativeIdentifiers($accession->id);

        // Get linked information objects
        $informationObjects = $this->service->getInformationObjects($accession->id);

        // Get rights records
        $rights = $this->service->getRights($accession->id);

        // Get physical objects for context menu
        $physicalObjects = $this->service->getPhysicalObjects($accession->id);

        // Source language name
        $sourceLangName = null;
        if ($accession->source_culture ?? null) {
            $langNames = ['en' => 'English', 'fr' => 'French', 'es' => 'Spanish', 'pt' => 'Portuguese', 'de' => 'German', 'nl' => 'Dutch', 'it' => 'Italian', 'af' => 'Afrikaans', 'zu' => 'Zulu', 'xh' => 'Xhosa', 'st' => 'Southern Sotho', 'tn' => 'Tswana', 'ar' => 'Arabic', 'ja' => 'Japanese', 'zh' => 'Chinese'];
            $sourceLangName = $langNames[$accession->source_culture] ?? $accession->source_culture;
        }

        // Surface the accession_require_donor_agreement and
        // accession_require_appraisal settings as a "Finalisation
        // requirements" panel - list of human-readable strings naming
        // each criterion still missing. Empty array = all gates passed.
        $finalisationBlockers = $this->service->finalisationBlockers($accession->id);

        // Workflow row from accession_v2 - used to render the current
        // status badge + decide whether to show the Finalise button.
        $workflow = DB::table('accession_v2')
            ->where('accession_id', $accession->id)
            ->first();

        // CAAIS profile (heratio#1514): repository link always, the rest only
        // when the profile is switched on.
        $caais = $this->caais->get($accession->id);
        $caaisEnabled = $this->caais->enabled();
        $caaisMissing = $caaisEnabled
            ? $this->caais->missingMandatory($accession, $caais, $donors->count() ?: (trim((string) $accession->source_of_acquisition) === '' ? 0 : 1), $dates->count())
            : [];

        return view('ahg-accession-manage::show', [
            'accession' => $accession,
            'offers' => \Illuminate\Support\Facades\Schema::hasTable('accession_offer') ? (new \AhgAccessionManage\Services\OfferService(app()->getLocale()))->forAccession((int) $accession->id) : [],
            'termNames' => $termNames,
            'donor' => $donor,
            'donors' => $donors,
            'deaccessions' => $deaccessions,
            'scopeNames' => $scopeNames,
            'accruals' => $accruals,
            'accrualTo' => $accrualTo,
            'creators' => $creators,
            'dates' => $dates,
            'accessionEvents' => $accessionEvents,
            'alternativeIdentifiers' => $alternativeIdentifiers,
            'informationObjects' => $informationObjects,
            'rights' => $rights,
            'physicalObjects' => $physicalObjects,
            'sourceLangName' => $sourceLangName,
            'finalisationBlockers' => $finalisationBlockers,
            'workflow' => $workflow,
            'caais' => $caais,
            'caaisEnabled' => $caaisEnabled,
            'caaisMissing' => $caaisMissing,
            'caaisService' => $this->caais,
        ]);
    }

    /**
     * Finalise an accession - moves accession_v2.status to 'accepted' and
     * stamps accepted_at. Refuses the transition when any finalisationBlockers
     * (driven by the accession_require_donor_agreement + accession_require_appraisal
     * settings) are unmet, or when the accession is already accepted/rejected.
     * The UI button on the show page POSTs here.
     */
    public function finalise(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $blockers = $this->service->finalisationBlockers($accession->id);
        if (! empty($blockers)) {
            return redirect()
                ->route('accession.show', $slug)
                ->with('error', __('Cannot finalise: :blockers', ['blockers' => implode('; ', $blockers)]));
        }

        $current = DB::table('accession_v2')
            ->where('accession_id', $accession->id)
            ->value('status');
        if ($current === 'accepted') {
            return redirect()
                ->route('accession.show', $slug)
                ->with('info', __('This accession is already finalised.'));
        }
        if ($current === 'rejected') {
            return redirect()
                ->route('accession.show', $slug)
                ->with('error', __('A rejected accession cannot be finalised - clear the rejection first.'));
        }

        $this->service->upsertWorkflow($accession->id, [
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        return redirect()
            ->route('accession.show', $slug)
            ->with('success', __('Accession finalised.'));
    }

    /**
     * Materialise a new InformationObject from this accession. Copies
     * basic metadata across (title + identifier + scope_and_content),
     * links the new IO to the accession via the relation table
     * (RELATION_ACCESSION = 167), and - when the
     * accession_rights_inheritance_enabled setting is on -
     * propagates the accession's PREMIS rights down via
     * inheritRightsToIo(). This is the caller the rights-inheritance
     * helper was waiting for; with this route in place all seven
     * accession settings are now enforcing.
     */
    public function createInformationObject(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $newIoId = \AhgInformationObjectManage\Services\InformationObjectService::create([
            'title' => $accession->title ?? $accession->identifier,
            'identifier' => $accession->identifier,
            'scope_and_content' => $accession->scope_and_content ?? null,
        ]);

        // Link the new IO to the accession (relation: subject=IO, object=accession).
        // The relation table re-uses the object table's id (Qubit class-table
        // inheritance) - pre-create a QubitRelation object row and use its id.
        $relationId = DB::table('object')->insertGetId([
            'class_name' => 'QubitRelation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('relation')->insert([
            'id' => $relationId,
            'subject_id' => $newIoId,
            'object_id' => $accession->id,
            'type_id' => \AhgCore\Constants\TermId::RELATION_ACCESSION,
            'source_culture' => app()->getLocale(),
        ]);

        // Honour accession_rights_inheritance_enabled - inheritRightsToIo
        // is a no-op when the setting is off.
        $rightsApplied = $this->service->inheritRightsToIo($accession->id, $newIoId);

        $newSlug = DB::table('slug')->where('object_id', $newIoId)->value('slug');
        $msg = 'Archival description created from accession.';
        if ($rightsApplied > 0) {
            $msg .= " Inherited {$rightsApplied} rights record(s) from this accession.";
        }

        // heratio#1846: offer the accession's custodial history and source as
        // the description's 3.2.3 and 3.2.4; nothing is written until confirmed.
        if ((new \AhgAccessionManage\Services\ProvenanceProposalService(app()->getLocale()))->sync($newIoId) > 0) {
            return redirect()
                ->route('provenance-proposals.index', $newSlug)
                ->with('success', $msg.' '.__('Review the provenance proposed from the accession.'));
        }

        return redirect()
            ->route('informationobject.edit', $newSlug)
            ->with('success', $msg);
    }

    public function create()
    {
        $formChoices = $this->service->getFormChoices();

        // Settings-driven defaults. Passing them as scalars (rather than
        // wrapping them in a stub \$accession) keeps the form's
        // \$accession-truthy branches (Edit vs Add new title, route name)
        // unchanged for new-accession context.
        return view('ahg-accession-manage::edit', [
            'accession' => null,
            'formChoices' => $formChoices,
            'defaultIdentifier' => $this->service->nextAccessionNumber(),
            'defaultPriorityTermId' => $this->intake->defaultTermId('default_priority_id', 64) ?? $this->service->defaultPriorityTermId(),
            'defaultStatusTermId' => $this->intake->defaultTermId('default_status_id', 65),
            'accrualOf' => $this->service->getBySlug((string) request('accession', '')),
        ] + $this->related->formData(null) + $this->caaisFormData(null));
    }

    public function edit(string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        // All linked donors (+ decrypted primary contact) for the multi-donor
        // "Related donors" table. Each becomes a pre-populated row + hidden
        // donors[] block the modal can edit.
        $dsvc = new \AhgDonorManage\Services\DonorService(app()->getLocale());
        $donorRows = [];
        foreach ($this->service->getDonors($accession->id) as $d) {
            $c = $dsvc->getContacts((int) $d->id)->first();
            $donorRows[] = [
                'id' => (int) $d->id,
                'slug' => $d->slug,
                'name' => $d->name,
                'contact_person' => $c->contact_person ?? '',
                'telephone' => $c->telephone ?? '',
                'fax' => $c->fax ?? '',
                'email' => $c->email ?? '',
                'url' => $c->website ?? '',
                'street_address' => $c->street_address ?? '',
                'region' => $c->region ?? '',
                'country' => $c->country_code ?? '',
                'postal_code' => $c->postal_code ?? '',
                'city' => $c->city ?? '',
                'latitude' => $c->latitude ?? '',
                'longitude' => $c->longitude ?? '',
                'contact_type' => $c->contact_type ?? '',
                'note' => $c->note ?? '',
            ];
        }

        $formChoices = $this->service->getFormChoices();

        return view('ahg-accession-manage::edit', [
            'accession' => $accession,
            'accessionEvents' => $this->service->getAccessionEvents($accession->id),
            'donorRows' => $donorRows,
            'formChoices' => $formChoices,
            'defaultIdentifier' => null,
            'defaultPriorityTermId' => null,
        ] + $this->related->formData($accession->id) + $this->caaisFormData($accession->id, $donorRows));
    }

    public function store(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string|max:255|unique:accession,identifier',
            'title' => 'nullable|string|max:1024',
            'date' => 'nullable|date',
            'acquisition_type_id' => 'nullable|integer|exists:term,id',
            'processing_priority_id' => 'nullable|integer|exists:term,id',
            'processing_status_id' => 'nullable|integer|exists:term,id',
            'resource_type_id' => 'nullable|integer|exists:term,id',
            'scope_and_content' => 'nullable|string',
            'archival_history' => 'nullable|string',
            'source_of_acquisition' => 'nullable|string',
            'location_information' => 'nullable|string',
            'received_extent_units' => 'nullable|string',
            'physical_characteristics' => 'nullable|string',
            'appraisal' => 'nullable|string',
            'processing_notes' => 'nullable|string',
        ] + $this->caais->rules() + $this->eventRules() + $this->related->rules());

        $data = $request->only([
            'identifier', 'title', 'date',
            'acquisition_type_id', 'processing_priority_id',
            'processing_status_id', 'resource_type_id',
            'scope_and_content', 'archival_history', 'source_of_acquisition',
            'location_information', 'received_extent_units', 'physical_characteristics',
            'appraisal', 'processing_notes',
        ]);
        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, 'accession'); // heratio#1548

        $id = $this->service->create($data);
        \AhgCustomFields\Services\CustomFieldService::saveFromRequest((int) $id, $request, 'accession'); // heratio#1548
        $slug = $this->service->getSlug($id);
        $this->service->saveAccessionEvents($id, (array) $request->input('events', []));
        $this->related->saveFromRequest($id, $request);
        $this->related->linkAccrual($id, (string) $request->input('accession', ''));

        $this->caais->save($id, (array) $request->input('caais', []));
        $this->caais->recordRevision($id, 'created');

        // Link/create the related donor(s) from the "Related donor" modal so
        // donors entered on the create form persist with the new accession.
        $this->syncAccessionDonor($request, $id);

        // Auto-Assign to Archivist setting: if enabled, stamp the workflow
        // row's assigned_to with the creating user. Honoured here rather
        // than inside service->create() so the create() path stays
        // re-usable from contexts (CSV import, API) that may want to
        // bypass the per-user setting.
        if ($this->service->autoAssignEnabled() && auth()->id()) {
            $this->service->upsertWorkflow($id, [
                'assigned_to' => auth()->id(),
                'status' => 'draft',
                'priority' => 'normal',
            ]);
        }

        return redirect()
            ->route('accession.show', $slug)
            ->with('success', __('Accession record created successfully.'));
    }

    /**
     * Validation for the Event(s) table (heratio#1520). The type must be an
     * accession event type (taxonomy 83); a row without type and date is
     * skipped on save, as in AtoM, so both are optional here.
     */
    private function eventRules(): array
    {
        return [
            'events' => 'nullable|array',
            'events.*.id' => 'nullable|integer',
            'events.*.eventType' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('term', 'id')->where('taxonomy_id', 83)],
            'events.*.date' => 'nullable|date',
            'events.*.agent' => 'nullable|string|max:255',
            'events.*.note' => 'nullable|string|max:65535',
        ];
    }

    public function update(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $request->validate([
            'identifier' => 'required|string|max:255|unique:accession,identifier,'.$accession->id,
            'title' => 'nullable|string|max:1024',
            'date' => 'nullable|date',
            'acquisition_type_id' => 'nullable|integer|exists:term,id',
            'processing_priority_id' => 'nullable|integer|exists:term,id',
            'processing_status_id' => 'nullable|integer|exists:term,id',
            'resource_type_id' => 'nullable|integer|exists:term,id',
            'scope_and_content' => 'nullable|string',
            'archival_history' => 'nullable|string',
            'source_of_acquisition' => 'nullable|string',
            'location_information' => 'nullable|string',
            'received_extent_units' => 'nullable|string',
            'physical_characteristics' => 'nullable|string',
            'appraisal' => 'nullable|string',
            'processing_notes' => 'nullable|string',
        ] + $this->caais->rules() + $this->eventRules() + $this->related->rules());

        $data = $request->only([
            'identifier', 'title', 'date',
            'acquisition_type_id', 'processing_priority_id',
            'processing_status_id', 'resource_type_id',
            'scope_and_content', 'archival_history', 'source_of_acquisition',
            'location_information', 'received_extent_units', 'physical_characteristics',
            'appraisal', 'processing_notes',
        ]);
        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, 'accession'); // heratio#1548

        $this->service->update($accession->id, $data);
        \AhgCustomFields\Services\CustomFieldService::saveFromRequest((int) $accession->id, $request, 'accession'); // heratio#1548
        $this->service->saveAccessionEvents($accession->id, (array) $request->input('events', []));
        $this->related->saveFromRequest($accession->id, $request);

        $this->caais->save($accession->id, (array) $request->input('caais', []));
        $this->caais->recordRevision($accession->id, 'revised');

        // Persist the "Related donor" modal: link an existing donor, create a
        // new one from the typed name + contact, or refresh the contact/name of
        // the donor already linked. An empty selection unlinks any prior donor.
        $this->syncAccessionDonor($request, $accession->id);

        return redirect()
            ->route('accession.show', $slug)
            ->with('success', __('Accession record updated successfully.'));
    }

    /**
     * Resolve the donor selection carried by the accession edit form into a
     * list of existing donor ids. Accepts a numeric donor_id (preferred,
     * written by the modal autocomplete) or a donor_slug (the autocomplete
     * anchor href value). Supports the multi-donor shape donor_ids[] too.
     * Returns [] when nothing is selected (which unlinks all donors).
     *
     * @return int[]
     */
    private function resolveSelectedDonorIds(Request $request): array
    {
        $ids = [];

        foreach ((array) $request->input('donor_ids', []) as $v) {
            if (is_numeric($v) && (int) $v > 0) {
                $ids[] = (int) $v;
            }
        }

        $single = $request->input('donor_id');
        if (is_numeric($single) && (int) $single > 0) {
            $ids[] = (int) $single;
        }

        // Fall back to resolving a slug when no numeric id was supplied.
        if (empty($ids)) {
            $slug = trim((string) $request->input('donor_slug', ''));
            if ($slug !== '') {
                $slug = ltrim($slug, '/');
                $donor = (new \AhgDonorManage\Services\DonorService(app()->getLocale()))->getBySlug($slug);
                if ($donor) {
                    $ids[] = (int) $donor->id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Create a brand-new donor from the "Related donor" modal fields when the
     * user typed a name that does not resolve to an existing donor (no
     * donor_id / donor_slug). The modal lives inside the accession <form>, so
     * its donor_* inputs arrive on the accession save. Returns the new donor
     * id, or null when there is no name to create from. Contact details are
     * optional - saveContacts() skips an all-empty contact row.
     */
    /**
     * Map one donor entry (an element of the donors[] array, or the legacy
     * single donor_* fields) to the contact_information shape DonorService
     * expects.
     *
     * @param  array<string, mixed>  $e
     * @return array<string, mixed>
     */
    private function donorContactFromEntry(array $e): array
    {
        return [
            'primary_contact' => 1,
            'contact_person'  => $e['contact_person'] ?? null,
            'telephone'       => $e['telephone'] ?? null,
            'fax'             => $e['fax'] ?? null,
            'email'           => $e['email'] ?? null,
            'website'         => $e['url'] ?? ($e['website'] ?? null),
            'street_address'  => $e['street_address'] ?? null,
            'region'          => $e['region'] ?? null,
            'country_code'    => $e['country'] ?? ($e['country_code'] ?? null),
            'postal_code'     => $e['postal_code'] ?? null,
            'city'            => $e['city'] ?? null,
            'latitude'        => $e['latitude'] ?? null,
            'longitude'       => $e['longitude'] ?? null,
            'contact_type'    => $e['contact_type'] ?? null,
            'note'            => $e['note'] ?? null,
        ];
    }

    /**
     * Resolve one donor entry to a donor id: link an existing donor (by id or
     * slug) and refresh its name + primary contact when it is already linked
     * to this accession, or create a brand-new donor from a typed name.
     * Returns null when the entry carries neither an existing reference nor a
     * name.
     *
     * @param  array<string, mixed>  $e
     * @param  int[]  $currentlyLinked  donor ids already linked to this accession
     */
    private function resolveDonorEntry(array $e, array $currentlyLinked): ?int
    {
        $svc = new \AhgDonorManage\Services\DonorService(app()->getLocale());

        $id = (isset($e['id']) && is_numeric($e['id']) && (int) $e['id'] > 0) ? (int) $e['id'] : null;
        if (! $id && ! empty($e['slug'])) {
            $donor = $svc->getBySlug(ltrim((string) $e['slug'], '/'));
            $id = $donor ? (int) $donor->id : null;
        }

        if ($id) {
            // Only refresh the name/contact of a donor ALREADY linked to this
            // accession (its details were shown in the modal). A freshly-picked
            // existing donor is just linked, never overwritten.
            if (in_array($id, $currentlyLinked, true)) {
                $data = [];
                $name = trim((string) ($e['name'] ?? ''));
                if ($name !== '') {
                    $data['authorized_form_of_name'] = $name;
                }
                $contact = $this->donorContactFromEntry($e);
                $existingContactId = DB::table('contact_information')
                    ->where('actor_id', $id)
                    ->orderByDesc('primary_contact')->orderBy('id')
                    ->value('id');
                if ($existingContactId) {
                    $contact['id'] = (int) $existingContactId;
                    // Every contact field cleared: DonorService skips an empty
                    // contact, so remove it instead of keeping the old values.
                    $contact['delete'] = array_filter($contact, fn ($v, $k) => $k !== 'primary_contact' && $k !== 'id' && trim((string) $v) !== '', ARRAY_FILTER_USE_BOTH) === [];
                }
                $data['contacts'] = [$contact];
                $svc->update($id, $data);
            }

            return $id;
        }

        $name = trim((string) ($e['name'] ?? ''));
        if ($name === '') {
            return null;
        }

        return $svc->create([
            'authorized_form_of_name' => $name,
            'contacts' => [$this->donorContactFromEntry($e)],
        ]);
    }

    /**
     * Full donor handling for the accession create/save. Processes the
     * donors[] array (multiple related donors): creates new ones, links
     * existing ones, and refreshes the contact of those already linked. Falls
     * back to the legacy single donor_* fields when no donors[] array is
     * posted. An empty result unlinks every donor via syncDonors().
     */
    private function syncAccessionDonor(Request $request, int $accessionId): void
    {
        // A save that carries nothing about donors leaves them as they are.
        if (! $request->hasAny(['donors', 'donors_present', 'donor_id', 'donor_slug', 'donor_name'])) {
            return;
        }
        $entries = $request->input('donors');
        $entries = is_array($entries) ? array_values($entries) : [];

        // Back-compat: the single-donor modal posts donor_* fields flat.
        // The form's own rows (donors_present) are the whole truth: the dialog's
        // left-over fields must not bring back a donor whose row was deleted.
        if (empty($entries) && ! $request->boolean('donors_present')
            && ($request->filled('donor_name') || $request->filled('donor_id') || $request->filled('donor_slug'))) {
            $entries = [[
                'id'             => $request->input('donor_id'),
                'slug'           => $request->input('donor_slug'),
                'name'           => $request->input('donor_name'),
                'contact_person' => $request->input('donor_contact_person'),
                'telephone'      => $request->input('donor_telephone'),
                'fax'            => $request->input('donor_fax'),
                'email'          => $request->input('donor_email'),
                'url'            => $request->input('donor_url'),
                'street_address' => $request->input('donor_street_address'),
                'region'         => $request->input('donor_region'),
                'country'        => $request->input('donor_country'),
                'postal_code'    => $request->input('donor_postal_code'),
                'city'           => $request->input('donor_city'),
                'latitude'       => $request->input('donor_latitude'),
                'longitude'      => $request->input('donor_longitude'),
                'contact_type'   => $request->input('donor_contact_type'),
                'note'           => $request->input('donor_note'),
            ]];
        }

        $currentlyLinked = $this->service->getDonors($accessionId)
            ->pluck('id')->map(fn ($x) => (int) $x)->all();

        $ids = [];
        foreach ($entries as $e) {
            $donorId = $this->resolveDonorEntry((array) $e, $currentlyLinked);
            if ($donorId) {
                $ids[] = $donorId;
            }
        }

        $this->service->syncDonors($accessionId, array_values(array_unique($ids)));
    }

    /**
     * #1267: link an existing donor to this accession (AJAX add-existing
     * action from the "Related donor" modal). Accepts donor_id or donor_slug.
     */
    public function linkDonor(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $ids = $this->resolveSelectedDonorIds($request);
        if (empty($ids)) {
            return $this->donorActionResponse($request, $slug, false, 'No existing donor selected.');
        }

        $created = false;
        foreach ($ids as $donorId) {
            $created = $this->service->linkDonor($accession->id, $donorId) || $created;
        }

        return $this->donorActionResponse($request, $slug, true,
            $created ? 'Donor linked to accession.' : 'Donor already linked to this accession.');
    }

    /**
     * #1267: unlink a donor from this accession (modal delete-row action).
     */
    public function unlinkDonor(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $ids = $this->resolveSelectedDonorIds($request);
        $removed = 0;
        foreach ($ids as $donorId) {
            $removed += $this->service->unlinkDonor($accession->id, $donorId);
        }

        return $this->donorActionResponse($request, $slug, true,
            $removed > 0 ? 'Donor unlinked from accession.' : 'No matching donor link to remove.');
    }

    private function donorActionResponse(Request $request, string $slug, bool $ok, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => $ok, 'message' => $message]);
        }

        return redirect()
            ->route('accession.show', $slug)
            ->with($ok ? 'success' : 'error', $message);
    }

    /**
     * #1267: JSON donor typeahead for the accession edit form's TomSelect.
     * Returns [{id, name, slug}, ...] using DonorService::search().
     */
    public function donorSearch(Request $request)
    {
        $query = (string) $request->input('query', $request->input('q', ''));
        $limit = (int) $request->input('limit', 15);
        $donors = (new \AhgDonorManage\Services\DonorService(app()->getLocale()))->search($query, $limit > 0 ? $limit : 15);

        $out = array_map(function ($d) {
            return [
                'id' => $d['id'],
                'name' => $d['label'],
                'slug' => $d['slug'],
            ];
        }, $donors);

        return response()->json($out);
    }

    /**
     * #1267: resolve an existing donor by slug to {id, name, slug}. Powers
     * the related-donor row template's edit action so the modal can pre-fill
     * the hidden donor_id when editing an already-linked donor.
     */
    public function relatedDonor(string $slug)
    {
        $donor = (new \AhgDonorManage\Services\DonorService(app()->getLocale()))->getBySlug($slug);
        if (! $donor) {
            abort(404);
        }

        return response()->json([
            'id' => (int) $donor->id,
            'name' => $donor->authorized_form_of_name ?? '',
            'slug' => $donor->slug ?? $slug,
        ]);
    }

    public function confirmDelete(string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $deaccessions = $this->service->getDeaccessions($accession->id);
        foreach ($deaccessions as $d) {
            $d->slug = $this->service->getSlug($d->id) ?? $d->id;
        }
        $accruals = $this->service->getAccruals($accession->id);

        return view('ahg-accession-manage::delete', [
            'accession' => $accession,
            'deaccessions' => $deaccessions,
            'accruals' => $accruals,
        ]);
    }

    public function destroy(Request $request, string $slug)
    {
        $accession = $this->service->getBySlug($slug);
        if (! $accession) {
            abort(404);
        }

        $this->service->delete($accession->id);

        return redirect()
            ->route('accession.browse')
            ->with('success', __('Accession record deleted successfully.'));
    }

    // ── Appraisal & Valuation ──────────────────────────────────────

    private function panelOr404(int $id): object
    {
        return $this->fetchAccessionForPanel($id) ?? abort(404);
    }

    public function appraisal(int $id)
    {
        return view('ahg-accession-manage::appraisal', [
            'accession' => $this->panelOr404($id),
            'currentAppraisal' => $this->intake->currentAppraisal($id),
            'appraisalTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('accession_appraisal_type', []),
            'significanceOptions' => \AhgCore\Support\DropdownOptions::resolve('accession_significance', []),
            'recommendationOptions' => \AhgCore\Support\DropdownOptions::resolve('accession_appraisal_recommendation', []),
        ]);
    }

    public function appraisalStore(Request $request, int $id)
    {
        $this->panelOr404($id);
        $data = $request->validate([
            'appraisal_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\AhgCore\Support\DropdownOptions::resolve('accession_appraisal_type', [])))],
            'significance' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\AhgCore\Support\DropdownOptions::resolve('accession_significance', [])))],
            'recommendation' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\AhgCore\Support\DropdownOptions::resolve('accession_appraisal_recommendation', [])))],
            'notes' => 'nullable|string|max:65535',
        ]);
        $this->intake->saveAppraisal($id, $data + ['appraisal_type' => null, 'significance' => null, 'recommendation' => null, 'notes' => null], auth()->id());

        return redirect()->route('accession.appraisal', $id)->with('success', __('Appraisal saved.'));
    }

    public function appraisalTemplates()
    {
        return view('ahg-accession-manage::appraisal-templates', ['templates' => $this->intake->appraisalTemplates()]);
    }

    public function valuation(int $id)
    {
        $valuations = $this->intake->valuations($id);

        return view('ahg-accession-manage::valuation', [
            'accession' => $this->panelOr404($id),
            'currentValuation' => $valuations->first(),
            'valuations' => $valuations,
        ]);
    }

    // ── Containers & Rights ────────────────────────────────────────

    public function containers(Request $request, int $id)
    {
        $barcode = trim((string) $request->query('barcode', ''));

        return view('ahg-accession-manage::containers', [
            'accession' => $this->panelOr404($id),
            'barcode' => $barcode,
            'containers' => $this->intake->containers($id)->when($barcode !== '', fn ($c) => $c->where('barcode', $barcode)->values()),
        ]);
    }

    public function rights(int $id)
    {
        return view('ahg-accession-manage::rights', [
            'accession' => $this->panelOr404($id),
            'rights' => DB::table('accession_rights')->where('accession_id', $id)->orderByDesc('id')->get(),
            'bases' => \AhgCore\Support\DropdownOptions::resolve('accession_rights_basis', self::RIGHTS_BASES),
            'restrictions' => \AhgCore\Support\DropdownOptions::resolve('accession_rights_restriction', self::RIGHTS_RESTRICTIONS),
        ]);
    }

    /** Fallbacks only: the values come from the Dropdown Manager (accession_rights_basis). */
    public const RIGHTS_BASES = ['copyright' => 'Copyright', 'licence' => 'Licence', 'statute' => 'Statute', 'policy' => 'Policy', 'donor' => 'Donor', 'other' => 'Other'];

    /** Fallbacks only: the values come from the Dropdown Manager (accession_rights_restriction). */
    public const RIGHTS_RESTRICTIONS = ['open' => 'Open', 'conditional' => 'Conditional', 'restricted' => 'Restricted', 'closed' => 'Closed'];

    /**
     * Persist a rights record against the accession. inherit_to_children
     * feeds accession_rights_inheritance_enabled, which createInformationObject() honours.
     */
    public function rightsStore(Request $request, int $id)
    {
        $this->panelOr404($id);
        $data = $request->validate([
            'rights_basis' => ['required', 'string', \Illuminate\Validation\Rule::in(\AhgCore\Support\DropdownOptions::codes('accession_rights_basis', array_keys(self::RIGHTS_BASES)))],
            'restriction_type' => ['required', 'string', \Illuminate\Validation\Rule::in(\AhgCore\Support\DropdownOptions::codes('accession_rights_restriction', array_keys(self::RIGHTS_RESTRICTIONS)))],
            'rights_holder' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'inherit_to_children' => 'nullable|boolean',
        ]);

        DB::table('accession_rights')->insert([
            'accession_id' => $id,
            'rights_basis' => $data['rights_basis'],
            'restriction_type' => $data['restriction_type'],
            'rights_holder' => $data['rights_holder'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'conditions' => $data['conditions'] ?? null,
            'notes' => $data['notes'] ?? null,
            'inherit_to_children' => $request->boolean('inherit_to_children') ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('accession.rights', $id)->with('success', __('Rights record added.'));
    }

    public function rightsDestroy(int $id, int $rightId)
    {
        if (Schema::hasTable('accession_rights')) {
            DB::table('accession_rights')->where('id', $rightId)->where('accession_id', $id)->delete();
        }

        return redirect()->route('accession.rights', $id)->with('success', __('Rights record removed.'));
    }

    /** Deaccession capture form for an accession. */
    public function deaccessionCreate(int $id)
    {
        $accession = $this->fetchAccessionForPanel($id);
        if (! $accession) {
            abort(404);
        }

        $culture = app()->getLocale();
        $scopes = Schema::hasTable('term')
            ? DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->where('term.taxonomy_id', self::TAXONOMY_DEACCESSION_SCOPE)
                ->orderBy(I18nFallback::col('term_i18n', 'name'))
                ->pluck(I18nFallback::col('term_i18n', 'name', 'name'), 'term.id')
            : collect();

        $deaccessions = $this->service->getDeaccessions($id);

        return view('ahg-accession-manage::deaccession-add', compact('accession', 'scopes', 'deaccessions'));
    }

    /**
     * Create a deaccession.
     *
     * `deaccession` is a CTI table sharing its primary key with `object`
     * (class_name QubitDeaccession), so the object row comes first - the id is
     * not auto-generated on the deaccession table itself.
     */
    public function deaccessionStore(Request $request, int $id)
    {
        if (! Schema::hasTable('deaccession')) {
            return back()->with('error', __('Deaccessions are not installed.'))->withInput();
        }
        if (! DB::table('accession')->where('id', $id)->exists()) {
            abort(404);
        }

        $data = $request->validate([
            'identifier' => 'nullable|string|max:255',
            'date' => 'nullable|date',
            'scope_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('term', 'id')->where('taxonomy_id', self::TAXONOMY_DEACCESSION_SCOPE)],
            'description' => 'nullable|string',
            'extent' => 'nullable|string',
            'reason' => 'nullable|string',
        ]);

        $culture = app()->getLocale();

        $newId = DB::transaction(function () use ($data, $id, $culture) {
            $objectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitDeaccession',
                'created_at' => now(),
                'updated_at' => now(),
                'serial_number' => 0,
            ]);

            DB::table('deaccession')->insert([
                'id' => $objectId,
                'accession_id' => $id,
                'identifier' => $data['identifier'] ?? null,
                'date' => $data['date'] ?? null,
                'scope_id' => $data['scope_id'] ?? null,
                'source_culture' => $culture,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('deaccession_i18n')->insert([
                'id' => $objectId,
                'culture' => $culture,
                'description' => $data['description'] ?? null,
                'extent' => $data['extent'] ?? null,
                'reason' => $data['reason'] ?? null,
            ]);

            return $objectId;
        });

        \AhgCore\Support\AuditLog::captureCreate((int) $newId, 'deaccession', [
            'accession_id' => $id,
            'identifier' => $data['identifier'] ?? null,
            'date' => $data['date'] ?? null,
        ]);

        return redirect()->route('accession.show', $this->slugFor($id))
            ->with('success', __('Deaccession recorded.'));
    }

    /**
     * AtoM-legacy `/right/add?slug=` -> the accession's rights page.
     *
     * Kept only so old bookmarks and saved links redirect instead of 404ing;
     * nothing in the UI points here any more.
     */
    public function legacyRightAdd(Request $request)
    {
        $id = $this->accessionIdFromSlug((string) $request->query('slug', ''));

        return $id
            ? redirect()->route('accession.rights', $id, 301)
            : redirect()->route('accession.browse')
                ->with('info', __('That rights link is out of date. Open the accession and use Rights.'));
    }

    /** AtoM-legacy `/deaccession/add?accession=` -> the deaccession form. */
    public function legacyDeaccessionAdd(Request $request)
    {
        $id = (int) $request->query('accession', 0);
        if ($id && DB::table('accession')->where('id', $id)->exists()) {
            return redirect()->route('accession.deaccession-create', $id, 301);
        }

        return redirect()->route('accession.browse')
            ->with('info', __('That deaccession link is out of date. Open the accession and use Deaccession.'));
    }

    /**
     * View data for the CAAIS part of the accession form. $donorRows lets the
     * 2.1.6 confidentiality picker list the sources already linked.
     */
    private function caaisFormData(?int $accessionId, array $donorRows = []): array
    {
        return [
            'caais' => $accessionId ? $this->caais->get($accessionId) : $this->caais->get(0),
            'caaisEnabled' => $this->caais->enabled(),
            'caaisInstalled' => $this->caais->installed(),
            'caaisChoices' => $this->caais->installed() ? $this->caais->choices() : [],
            'caaisRepositories' => $this->caais->installed() ? $this->caais->repositoryOptions() : [],
            'caaisSources' => array_map(fn ($d) => ['id' => $d['id'], 'name' => $d['name']], $donorRows),
        ];
    }

    /**
     * CAAIS 1.0 export of one accession as JSON (heratio#1514). ?external=1
     * withholds sources that carry a 2.1.6 confidentiality instruction.
     */
    public function caaisExport(Request $request, int $id)
    {
        $record = $this->caais->exportRecord($id, $this->service, $request->boolean('external'));
        if ($record === null) {
            abort(404);
        }
        $name = 'caais-'.preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) ($this->service->getById($id)->identifier ?? $id)).'.json';

        return response()->json($this->caais->envelope([$record]), 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * CAAIS 1.0 export of every accession, streamed so a large register does
     * not have to fit in memory.
     */
    public function caaisExportAll(Request $request)
    {
        $external = $request->boolean('external');
        $envelope = $this->caais->envelope([]);
        unset($envelope['records']);

        return new StreamedResponse(function () use ($external, $envelope) {
            $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
            echo substr(json_encode($envelope, $flags), 0, -1).',"records":[';
            $first = true;
            DB::table('accession')->orderBy('id')->select('id')->chunk(200, function ($rows) use (&$first, $external, $flags) {
                foreach ($rows as $row) {
                    $record = $this->caais->exportRecord((int) $row->id, $this->service, $external);
                    if ($record === null) {
                        continue;
                    }
                    echo ($first ? '' : ',').json_encode($record, $flags);
                    $first = false;
                }
            });
            echo ']}';
        }, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="caais-accessions-'.date('Y-m-d').'.json"',
        ]);
    }

    /** Resolve an accession slug to its id, or null. */
    private function accessionIdFromSlug(string $slug): ?int
    {
        if ($slug === '') {
            return null;
        }
        $id = DB::table('slug')
            ->join('accession', 'accession.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->value('accession.id');

        return $id ? (int) $id : null;
    }

    /** Deaccession scope vocabulary (Whole / Part). */
    private const TAXONOMY_DEACCESSION_SCOPE = 66;

    /** Shared accession lookup for the side-panel pages. */
    private function fetchAccessionForPanel(int $id): ?object
    {
        return DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', app()->getLocale()))
            ->leftJoin('slug', 'accession.id', '=', 'slug.object_id')
            ->where('accession.id', $id)
            ->select('accession.*', I18nFallback::col('accession_i18n', 'title', 'title'), 'slug.slug')
            ->first();
    }

    private function slugFor(int $id): string
    {
        return (string) DB::table('slug')->where('object_id', $id)->value('slug');
    }

    // ── Intake Workflow ────────────────────────────────────────────

    public function attachments(int $id)
    {
        return view('ahg-accession-manage::attachments', [
            'accession' => $this->panelOr404($id),
            'attachments' => $this->intake->attachments($id),
            'categoryOptions' => \AhgCore\Support\DropdownOptions::resolve('accession_attachment_category', []),
        ]);
    }

    public function attachmentsStore(Request $request, int $id)
    {
        $this->panelOr404($id);
        $data = $request->validate([
            'file' => 'required|file|max:51200|mimes:pdf,jpg,jpeg,png,gif,tif,tiff,webp,doc,docx,odt,xls,xlsx,ods,csv,txt,rtf,eml,msg',
            'category' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\AhgCore\Support\DropdownOptions::resolve('accession_attachment_category', ['general' => 'General'])))],
            'description' => 'nullable|string|max:1000',
        ]);
        $this->intake->storeAttachment($id, $request->file('file'), $data['category'] ?? null, $data['description'] ?? null, auth()->id());

        return redirect()->route('accession.attachments', $id)->with('success', __('Attachment uploaded.'));
    }

    public function attachmentDownload(int $id, int $attachmentId)
    {
        $file = $this->intake->attachmentPath($id, $attachmentId) ?? abort(404);

        return response()->download($file['path'], $file['name'], ['Content-Type' => $file['mime']]);
    }

    public function checklist(int $id)
    {
        return view('ahg-accession-manage::checklist', [
            'accession' => $this->panelOr404($id),
            'checklistItems' => $this->intake->checklist($id),
        ]);
    }

    public function checklistStore(Request $request, int $id)
    {
        $this->panelOr404($id);
        $request->validate(['items' => 'nullable|array', 'items.*' => ['string', 'regex:/^t?\d+$/']]);
        $this->intake->saveChecklist($id, (array) $request->input('items', []), auth()->id());

        return redirect()->route('accession.checklist', $id)->with('success', __('Checklist saved.'));
    }

    public function intakeConfig()
    {
        $choices = $this->service->getFormChoices();

        return view('ahg-accession-manage::intake-config', [
            'config' => (object) ['default_status_id' => $this->intake->config('default_status_id'), 'default_priority_id' => $this->intake->config('default_priority_id')],
            'statuses' => $choices['processingStatuses'],
            'priorities' => $choices['processingPriorities'],
        ]);
    }

    public function intakeConfigStore(Request $request)
    {
        $data = $request->validate([
            'default_status_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('term', 'id')->where('taxonomy_id', 65)],
            'default_priority_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('term', 'id')->where('taxonomy_id', 64)],
        ]);
        $this->intake->setConfig('default_status_id', isset($data['default_status_id']) ? (string) $data['default_status_id'] : null);
        $this->intake->setConfig('default_priority_id', isset($data['default_priority_id']) ? (string) $data['default_priority_id'] : null);

        return redirect()->route('accession.intake-config')->with('success', __('Configuration saved.'));
    }

    public function numbering()
    {
        return view('ahg-accession-manage::numbering', [
            'mask' => $this->intake->numberingMask(),
            'nextNumber' => $this->service->nextAccessionNumber(),
        ]);
    }

    public function numberingStore(Request $request)
    {
        $data = $request->validate(['mask' => ['required', 'string', 'max:255', 'regex:/\{#+\}/']]);
        $this->intake->saveNumberingMask($data['mask'], auth()->id());

        return redirect()->route('accession.numbering')->with('success', __('Numbering scheme saved.'));
    }

    public function queue(Request $request)
    {
        return view('ahg-accession-manage::queue', ['rows' => $this->intake->queueRows()]);
    }

    public function queueDetail(int $id)
    {
        $accession = $this->panelOr404($id);
        $names = $this->service->getTermNames(array_filter([$accession->processing_status_id, $accession->processing_priority_id]));
        $accession->status_name = $names[$accession->processing_status_id] ?? null;
        $accession->priority_name = $names[$accession->processing_priority_id] ?? null;

        return view('ahg-accession-manage::queue-detail', compact('accession'));
    }

    public function timeline(int $id)
    {
        return view('ahg-accession-manage::timeline', [
            'accession' => $this->panelOr404($id),
            'events' => $this->intake->timeline($id),
        ]);
    }
}
