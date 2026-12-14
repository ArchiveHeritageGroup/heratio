<?php

/**
 * GalleryController - Controller for Heratio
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



namespace AhgGallery\Controllers;

use AhgCore\Support\CcoFields;
use AhgCore\Services\CcoTemplateService;
use AhgCore\Constants\TermId;
use AhgCore\Pagination\SimplePager;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\SettingHelper;
use AhgGallery\Services\GalleryItemLocation;
use AhgGallery\Services\GalleryService;
use AhgGallery\Services\GalleryStatsService;
use AhgGallery\Services\GalleryValuationService;
use AhgGallery\Services\GalleryVenueService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

class GalleryController extends Controller
{
    protected GalleryService $service;

    public function __construct(GalleryService $service)
    {
        $this->service = $service;
    }

    /**
     * Browse gallery artworks.
     */
    public function browse(Request $request)
    {
        $culture = app()->getLocale();

        $params = [
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'subquery' => $request->get('subquery', ''),
        ];

        $repositoryId = $request->get('repository');
        if ($repositoryId) {
            $params['filters']['repository_id'] = $repositoryId;
        }

        $result = $this->service->browse($params, $culture);

        $pager = new SimplePager($result);

        // Get list of repositories for filter dropdown
        $repositories = DB::table('repository')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
            ->orderBy(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
            ->get();

        return view('ahg-gallery::gallery.browse', [
            'pager' => $pager,
            'repositoryNames' => $result['repositoryNames'] ?? [],
            'repositories' => $repositories,
            'selectedRepository' => $repositoryId,
            'sortOptions' => [
                'alphabetic' => 'Title',
                'lastUpdated' => 'Date modified',
                'identifier' => 'Identifier',
                'artist' => 'Artist',
            ],
        ]);
    }

    /**
     * Show a single gallery artwork.
     */
    public function show(string $slug)
    {
        $culture = app()->getLocale();

        $artwork = $this->service->getBySlug($slug, $culture);

        if (!$artwork) {
            abort(404);
        }

        // Draft records must never leak to anonymous visitors (guests see
        // published only; the ACL 'read' gate is a no-op for anonymous).
        if (\Illuminate\Support\Facades\Auth::guest()
            && ! app(\AhgCore\Services\MultilingualRecordService::class)->isPublished((int) $artwork->id)) {
            abort(404);
        }

        // #1464: community-protocol gate. A record carrying a restricting
        // TK/BC label was already withheld from browse, exports and OAI but
        // still served on its direct URL. 404 like the draft gate above -
        // a restricted record is not confirmed to exist. Staff bypass is
        // handled inside allowsRecord().
        // #1731: ICIP cultural-access gate, shared with the archival show page.
        if (class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            app(\AhgIcip\Services\IcipAccessService::class)->enforce((int) $artwork->id);
        }
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $artwork->id)) {
            abort(404);
        }

        // Repository
        $repository = null;
        if ($artwork->repository_id) {
            $repository = DB::table('repository')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
                ->join('slug', 'repository.id', '=', 'slug.object_id')
                ->where('repository.id', $artwork->repository_id)
                ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), 'slug.slug')
                ->first();
        }

        // Digital objects
        $digitalObjects = DigitalObjectService::getForObject($artwork->id);

        // Events (dates)
        $events = DB::table('event')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
            ->where('event.object_id', $artwork->id)
            ->select(
                'event.id',
                'event.type_id',
                'event.actor_id',
                'event.start_date',
                'event.end_date',
                I18nFallback::col('event_i18n', 'date', 'date_display'),
                I18nFallback::col('event_i18n', 'name', 'event_name')
            )
            ->get();

        // Creators (creation events)
        $creators = DB::table('event')
            ->join('actor', 'event.actor_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $culture, required: true))
            ->join('slug', 'event.actor_id', '=', 'slug.object_id')
            ->where('event.object_id', $artwork->id)
            ->where('event.type_id', TermId::EVENT_TYPE_CREATION)
            ->whereNotNull('event.actor_id')
            ->select(
                'event.actor_id as id',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                I18nFallback::col('actor_i18n', 'history', 'history'),
                'slug.slug'
            )
            ->distinct()
            ->get();

        // Notes
        $notes = DB::table('note')
            ->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $culture, required: true))
            ->where('note.object_id', $artwork->id)
            ->select('note.id', 'note.type_id', I18nFallback::col('note_i18n', 'content', 'content'))
            ->get();

        $noteTypeIds = $notes->pluck('type_id')->filter()->unique()->values()->toArray();
        $noteTypeNames = [];
        if (!empty($noteTypeIds)) {
            $noteTypeNames = DB::table('term_i18n')
                ->whereIn('id', $noteTypeIds)
                ->where('culture', $culture)
                ->pluck('name', 'id')
                ->toArray();
        }

        // Subject access points (taxonomy_id = 35)
        $subjects = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $artwork->id)
            ->where('term.taxonomy_id', 35)
            ->select(I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Place access points (taxonomy_id = 42)
        $places = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $artwork->id)
            ->where('term.taxonomy_id', 42)
            ->select(I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Genre access points (taxonomy_id = 78)
        $genres = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $artwork->id)
            ->where('term.taxonomy_id', 78)
            ->select(I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Publication status
        $publicationStatus = null;
        $publicationStatusId = null;
        $statusRow = DB::table('status')
            ->where('object_id', $artwork->id)
            ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)
            ->first();
        if ($statusRow && $statusRow->status_id) {
            $publicationStatusId = (int) $statusRow->status_id;
            $publicationStatus = DB::table('term_i18n')
                ->where('id', $statusRow->status_id)
                ->where('culture', $culture)
                ->value('name');
        }

        // Physical storage
        // AtoM: subject=physical_object, object=artwork(IO), type=RELATION_HAS_PHYSICAL_OBJECT.
        $physicalObjects = DB::table('relation')
            ->join('physical_object', 'relation.subject_id', '=', 'physical_object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', $culture, required: true))
            ->where('relation.object_id', $artwork->id)
            ->where('relation.type_id', TermId::RELATION_HAS_PHYSICAL_OBJECT)
            ->select('physical_object.id', I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('physical_object_i18n', 'location', 'location'), 'physical_object.type_id')
            ->get();

        // Level name
        $levelName = null;
        if ($artwork->level_of_description_id) {
            $levelName = DB::table('term_i18n')
                ->where('id', $artwork->level_of_description_id)
                ->where('culture', $culture)
                ->value('name');
        }

        // Parent breadcrumbs
        $breadcrumbs = [];
        $parentId = $artwork->parent_id;
        while ($parentId && $parentId != 1) {
            $parent = DB::table('information_object')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
                ->join('slug', 'information_object.id', '=', 'slug.object_id')
                ->where('information_object.id', $parentId)
                ->select('information_object.id', 'information_object.parent_id', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
                ->first();
            if (!$parent) {
                break;
            }
            array_unshift($breadcrumbs, $parent);
            $parentId = $parent->parent_id;
        }

        // Related gallery artist record (by the artist named on the artwork)
        $galleryArtist = null;
        if ($artistName = ($artwork->creator_display ?? null) ?: $artwork->creator_identity) {
            $galleryArtist = DB::table('gallery_artist')
                ->where('display_name', $artistName)
                ->first();
        }

        // Marketplace listing linked to this artwork (if any)
        $marketplaceListing = null;
        if (class_exists(\AhgMarketplace\Services\MarketplaceService::class)) {
            $marketplaceListing = app(\AhgMarketplace\Services\MarketplaceService::class)
                ->getListingByInformationObjectId((int) $artwork->id);
        }

        // Child image carousel (imageflow) - thumbnails from the WHOLE descendant
        // subtree via the closure, so a gallery collection shows a carousel of its
        // child artworks. Empty (hidden) for a single leaf artwork. Matches the
        // archival + DAM + museum show fix.
        // #1493: honour the 'Digital object carousel' switch on Admin -> Settings ->
        // Default page elements. It has always been written by that form and read by
        // nothing, so unticking it did nothing at all. Gated here rather than in the
        // view so a disabled carousel also skips the queries that build it.
        $carouselOn = \AhgCore\Support\DisplayToggles::carousel();

        $childThumbnails = collect();
        $carouselIds = [];
        if (class_exists(\AhgCore\Services\HierarchyQueryService::class)) {
            $carouselIds = app(\AhgCore\Services\HierarchyQueryService::class)
                ->descendantIds('information_object', (int) $artwork->id, false);
        }
        if (count($carouselIds) > 20000) {
            $carouselIds = array_slice($carouselIds, 0, 20000);
        }
        if (!empty($carouselIds)) {
            $childThumbnails = ! $carouselOn ? collect() : DB::table('digital_object')
                ->join('slug', 'digital_object.object_id', '=', 'slug.object_id')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'digital_object.object_id', $culture))
                ->whereIn('digital_object.object_id', $carouselIds)
                ->where('digital_object.usage_id', 142)
                ->select(
                    'digital_object.id', 'digital_object.object_id', 'digital_object.name',
                    'digital_object.path', 'digital_object.mime_type', 'digital_object.byte_size',
                    'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')
                )
                // Book order (the record tree), not database id: a page moved first shows first.
                ->orderBy(\Illuminate\Support\Facades\DB::table('information_object')->select('lft')->whereColumn('information_object.id', 'digital_object.object_id'))
                ->orderBy('digital_object.object_id')
                ->limit(10)
                ->get();
        }
        $childThumbnailTotal = !empty($carouselIds) ? DB::table('digital_object')
            ->whereIn('digital_object.object_id', $carouselIds)
            ->where('digital_object.usage_id', 142)
            ->count() : 0;

        \AhgCore\Services\DeliveryLog::view((int) $artwork->id); // heratio#1739/#1772: counted where delivered
        CcoTemplateService::decorateForShow($artwork); // title type label, creator authority
        return view('ahg-gallery::gallery.show', [
            'provenanceEntries' => \AhgCore\Support\ProvenanceChain::for((int) $artwork->id),
            'artwork' => $artwork,
            'childThumbnails' => $childThumbnails,
            'childThumbnailTotal' => $childThumbnailTotal,
            'levelName' => $levelName,
            'repository' => $repository,
            'digitalObjects' => $digitalObjects,
            'events' => $events,
            'creators' => $creators,
            'notes' => $notes,
            'noteTypeNames' => $noteTypeNames,
            'subjects' => $subjects,
            'places' => $places,
            'genres' => $genres,
            'publicationStatus' => $publicationStatus,
            'publicationStatusId' => $publicationStatusId,
            'physicalObjects' => $physicalObjects,
            'breadcrumbs' => $breadcrumbs,
            'galleryArtist' => $galleryArtist,
            'marketplaceListing' => $marketplaceListing,
            'itemLocation' => auth()->check() ? app(GalleryItemLocation::class)->load((int) $artwork->id, $culture) : [],
            'itemLocationLabels' => auth()->check() ? ($this->service->getFormChoices($culture)['dropdowns'] ?? []) : [],
        ]);
    }

    /**
     * Show create form for a gallery artwork.
     */
    public function create(Request $request)
    {
        $culture = app()->getLocale();
        $choices = $this->service->getFormChoices($culture);
        $editExtras = $this->service->getEditExtras(null, $culture);

        return view('ahg-gallery::gallery.edit', array_merge([
            'artwork' => null,
            'isNew' => true,
        ], $choices, $editExtras, CcoTemplateService::viewData(null, 'gallery', $request->query('template'))));
    }

    /**
     * Store a new gallery artwork.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:65535',
            'work_type' => 'nullable|string|max:255',
            'classification' => 'nullable|string|max:255',
            'identifier' => 'nullable|string|max:255',
            'creator_identity' => 'nullable|string|max:1024',
            'creator_role' => 'nullable|string|max:255',
            'creation_date_display' => 'nullable|string|max:255',
            'creation_date_earliest' => 'nullable|string|max:255',
            'creation_date_latest' => 'nullable|string|max:255',
            'creation_place' => 'nullable|string|max:1024',
            'style' => 'nullable|string|max:255',
            'period' => 'nullable|string|max:255',
            'movement' => 'nullable|string|max:255',
            'school' => 'nullable|string|max:255',
            'measurements' => 'nullable|string|max:1024',
            'dimensions' => 'nullable|string|max:1024',
            'materials' => 'nullable|string|max:1024',
            'techniques' => 'nullable|string|max:1024',
            'scope_and_content' => 'nullable|string|max:65535',
            'inscription' => 'nullable|string|max:65535',
            'mark_description' => 'nullable|string|max:65535',
            'condition_term' => 'nullable|string|max:255',
            'condition_description' => 'nullable|string|max:65535',
            'provenance' => 'nullable|string|max:65535',
            'current_location' => 'nullable|string|max:1024',
            'rights_type' => 'nullable|string|max:255',
            'rights_holder' => 'nullable|string|max:1024',
            'cataloger_name' => 'nullable|string|max:255',
            'cataloging_date' => 'nullable|string|max:255',
            'repository_id' => 'nullable|integer',
            'template' => 'nullable|string|max:64',
            'parent' => 'nullable|string|max:255',
            'creator' => 'nullable|integer|exists:actor,id',
        ] + CcoFields::rules() + GalleryItemLocation::rules());

        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, \AhgCustomFields\Services\CustomFieldService::GALLERY);
        if ($refused = CcoTemplateService::refuse($request, 'gallery', true)) {
            return $refused;
        }

        $data = CcoTemplateService::mapFormInput($request->all());
        // "Add new" on a record sends that record's slug: the new artwork goes under it.
        if ($request->filled('parent')) {
            $data['parent_id'] = (int) DB::table('slug')->join('information_object as io', 'io.id', '=', 'slug.object_id')
                ->where('slug.slug', (string) $request->input('parent'))->value('io.id');
        }
        $slug = $this->service->create($data, app()->getLocale());
        CcoTemplateService::remember($slug, $request);
        \AhgCustomFields\Services\CustomFieldService::saveForSlug($slug, $request, \AhgCustomFields\Services\CustomFieldService::GALLERY);
        app(GalleryItemLocation::class)->saveFromRequest((int) DB::table('slug')->where('slug', $slug)->value('object_id'), $request);

        return redirect()
            ->route('gallery.show', $slug)
            ->with('success', __('Gallery artwork created successfully.'));
    }

    /**
     * Show edit form for a gallery artwork.
     */
    public function edit(string $slug)
    {
        $culture = app()->getLocale();

        $artwork = $this->service->getBySlug($slug, $culture);

        if (!$artwork) {
            abort(404);
        }

        $choices = $this->service->getFormChoices($culture);
        $editExtras = $this->service->getEditExtras($artwork->id ?? null, $culture);
        // Saved columns back under the form's CCO names (object_number, ...).
        CcoTemplateService::fillFormFields($artwork);

        return view('ahg-gallery::gallery.edit', array_merge([
            'artwork' => $artwork,
            'isNew' => false,
        ], $choices, $editExtras, CcoTemplateService::viewData($artwork, 'gallery')));
    }

    /**
     * Update a gallery artwork.
     */
    public function update(Request $request, string $slug)
    {
        $request->validate([
            'title' => 'required|string|max:65535',
            'work_type' => 'nullable|string|max:255',
            'classification' => 'nullable|string|max:255',
            'identifier' => 'nullable|string|max:255',
            'creator_identity' => 'nullable|string|max:1024',
            'creator_role' => 'nullable|string|max:255',
            'creation_date_display' => 'nullable|string|max:255',
            'creation_date_earliest' => 'nullable|string|max:255',
            'creation_date_latest' => 'nullable|string|max:255',
            'creation_place' => 'nullable|string|max:1024',
            'style' => 'nullable|string|max:255',
            'period' => 'nullable|string|max:255',
            'movement' => 'nullable|string|max:255',
            'school' => 'nullable|string|max:255',
            'measurements' => 'nullable|string|max:1024',
            'dimensions' => 'nullable|string|max:1024',
            'materials' => 'nullable|string|max:1024',
            'techniques' => 'nullable|string|max:1024',
            'scope_and_content' => 'nullable|string|max:65535',
            'inscription' => 'nullable|string|max:65535',
            'mark_description' => 'nullable|string|max:65535',
            'condition_term' => 'nullable|string|max:255',
            'condition_description' => 'nullable|string|max:65535',
            'provenance' => 'nullable|string|max:65535',
            'current_location' => 'nullable|string|max:1024',
            'rights_type' => 'nullable|string|max:255',
            'rights_holder' => 'nullable|string|max:1024',
            'cataloger_name' => 'nullable|string|max:255',
            'cataloging_date' => 'nullable|string|max:255',
            'repository_id' => 'nullable|integer',
            'template' => 'nullable|string|max:64',
            'creator' => 'nullable|integer|exists:actor,id',
        ] + CcoFields::rules() + GalleryItemLocation::rules());

        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, \AhgCustomFields\Services\CustomFieldService::GALLERY);
        if ($refused = CcoTemplateService::refuse($request, 'gallery', false)) {
            return $refused;
        }

        $this->service->update($slug, CcoTemplateService::mapFormInput($request->all()), app()->getLocale());
        CcoTemplateService::remember($slug, $request);
        \AhgCustomFields\Services\CustomFieldService::saveForSlug($slug, $request, \AhgCustomFields\Services\CustomFieldService::GALLERY);
        app(GalleryItemLocation::class)->saveFromRequest((int) DB::table('slug')->where('slug', $slug)->value('object_id'), $request);

        return redirect()
            ->route('gallery.show', $slug)
            ->with('success', __('Gallery artwork updated successfully.'));
    }

    /**
     * Delete a gallery artwork.
     */
    public function destroy(string $slug)
    {
        $this->service->delete($slug);

        return redirect()
            ->route('gallery.browse')
            ->with('success', __('Gallery artwork deleted successfully.'));
    }

    /**
     * Browse gallery artists.
     */
    public function artists(Request $request)
    {
        $params = [
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'subquery' => $request->get('subquery', ''),
        ];

        // Profiles plus the creators of gallery artworks (the creator is the artist).
        $result = app(\AhgGallery\Services\GalleryArtistIndex::class)->list($params, app()->getLocale());

        $pager = new SimplePager($result);

        return view('ahg-gallery::gallery.artists', [
            'pager' => $pager,
            'sortOptions' => [
                'alphabetic' => 'Name',
                'lastUpdated' => 'Date modified',
                'nationality' => 'Nationality',
            ],
        ]);
    }

    /**
     * Show a single gallery artist.
     */
    public function showArtist(int $id)
    {
        $artist = $this->service->getArtist($id);

        if (!$artist) {
            abort(404);
        }

        return view('ahg-gallery::gallery.artist-show', [
            'artist' => $artist,
        ]);
    }

    /**
     * Show create form for a gallery artist.
     */
    public function createArtist()
    {
        $culture = app()->getLocale();
        $choices = $this->service->getFormChoices($culture);

        return view('ahg-gallery::gallery.artist-create', [
            'artistTypes' => $choices['artistTypes'],
        ]);
    }

    /** Gallery dashboard. */
    public function dashboard(GalleryStatsService $stats)
    {
        return view('ahg-gallery::gallery.dashboard', $stats->dashboard(app()->getLocale(), \AhgCore\Services\MediaProtection::isStaff()));
    }

    /** Gallery index page. */
    public function galleryIndex() { return view('ahg-gallery::gallery.index'); }

    /*
     * Gallery loans are kept in the main loan module (ahg_loan, sector
     * "gallery"), which has incoming and outgoing loans, objects, documents
     * and returns. The old gallery-only loan form wrote columns gallery_loan
     * does not have and failed on every save; these addresses now lead to the
     * loan module, filtered to the gallery.
     */
    public function loans(Request $request)
    {
        return redirect()->route('loan.index', ['sector' => 'gallery'] + array_filter($request->only(['type', 'status', 'search', 'overdue'])));
    }

    public function showLoan(int $id)
    {
        return redirect()->route('loan.show', $id);
    }

    public function createLoan(Request $request)
    {
        $type = ['incoming' => 'in', 'outgoing' => 'out', 'in' => 'in', 'out' => 'out'][(string) $request->input('type')] ?? null;

        return redirect()->route('loan.create', array_filter(['sector' => 'gallery', 'type' => $type, 'object_id' => $request->integer('object_id') ?: null]));
    }

    /** Valuations list, optionally for one artwork (?object_id=). */
    public function valuations(Request $request, GalleryValuationService $valuations)
    {
        $objectId = $request->integer('object_id') ?: null;
        $culture = app()->getLocale();

        return view('ahg-gallery::gallery.valuations', [
            'valuations' => $valuations->list($objectId, null, $culture),
            'artwork' => $objectId ? $valuations->artwork($objectId, $culture) : null,
            'typeLabels' => \AhgCore\Support\DropdownOptions::resolve('gallery_valuation_type', []),
        ]);
    }

    public function showValuation(int $id, GalleryValuationService $valuations)
    {
        $rows = $valuations->list(null, $id, app()->getLocale());
        if ($rows === []) {
            abort(404);
        }

        return view('ahg-gallery::gallery.valuations', [
            'valuations' => $rows,
            'artwork' => null,
            'typeLabels' => \AhgCore\Support\DropdownOptions::resolve('gallery_valuation_type', []),
        ]);
    }

    public function createValuation(Request $request, GalleryValuationService $valuations)
    {
        $objectId = (int) $request->old('object_id', $request->integer('object_id'));

        return $this->valuationForm($valuations, null, $objectId ?: null);
    }

    public function editValuation(int $id, GalleryValuationService $valuations)
    {
        $valuation = $valuations->find($id);
        if (! $valuation) {
            abort(404);
        }

        return $this->valuationForm($valuations, $valuation, (int) request()->old('object_id', $valuation->object_id));
    }

    private function valuationForm(GalleryValuationService $valuations, ?object $valuation, ?int $objectId)
    {
        return view('ahg-gallery::gallery.create-valuation', [
            'valuation' => $valuation,
            'artwork' => $objectId ? $valuations->artwork($objectId, app()->getLocale()) : null,
            'typeOptions' => \AhgCore\Support\DropdownOptions::resolve('gallery_valuation_type', []),
            'currencyOptions' => \AhgCore\Support\DropdownOptions::resolve('gallery_valuation_currency', []),
        ]);
    }

    public function storeValuation(Request $request, GalleryValuationService $valuations)
    {
        $data = $this->validateValuation($request, $valuations);
        $valuations->save($data, $request->boolean('is_current'), null, auth()->id());

        return redirect()->route('gallery.valuations', ['object_id' => $data['object_id']])->with('success', __('Valuation saved.'));
    }

    public function updateValuation(Request $request, int $id, GalleryValuationService $valuations)
    {
        if (! $valuations->find($id)) {
            abort(404);
        }
        $data = $this->validateValuation($request, $valuations);
        $valuations->save($data, $request->boolean('is_current'), $id, auth()->id());

        return redirect()->route('gallery.valuations', ['object_id' => $data['object_id']])->with('success', __('Valuation updated.'));
    }

    public function destroyValuation(int $id, GalleryValuationService $valuations)
    {
        $objectId = $valuations->delete($id);
        if ($objectId === null) {
            abort(404);
        }

        return redirect()->route('gallery.valuations', ['object_id' => $objectId])->with('success', __('Valuation deleted.'));
    }

    /** JSON for the artwork picker on the valuation form. */
    public function searchValuationArtworks(Request $request, GalleryValuationService $valuations)
    {
        $q = trim((string) $request->input('q', ''));

        return response()->json(['results' => mb_strlen($q) < 2 ? [] : $valuations->searchArtworks($q, app()->getLocale())]);
    }

    private function validateValuation(Request $request, GalleryValuationService $valuations): array
    {
        $types = \AhgCore\Support\DropdownOptions::codes('gallery_valuation_type', []);
        $currencies = \AhgCore\Support\DropdownOptions::codes('gallery_valuation_currency', []);
        $data = $request->validate([
            'object_id' => 'required|integer',
            'valuation_type' => ['required', 'string', 'max:72', ...($types ? [\Illuminate\Validation\Rule::in($types)] : [])],
            'value_amount' => 'required|numeric|min:0|max:999999999999.99',
            'currency' => ['required', 'string', 'size:3', ...($currencies ? [\Illuminate\Validation\Rule::in($currencies)] : [])],
            'valuation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:valuation_date',
            'appraiser_name' => 'nullable|string|max:255',
            'appraiser_organization' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:65000',
        ], [
            'object_id.required' => __('Choose the artwork this valuation is for.'),
        ]);
        if (! $valuations->artwork((int) $data['object_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['object_id' => __('Choose a gallery artwork from the list.')]);
        }

        return $data;
    }

    /** Venues list. */
    public function venues()
    {
        $venues = Schema::hasTable('gallery_venue') ? DB::table('gallery_venue')->orderBy('name')->get() : collect();

        return view('ahg-gallery::gallery.venues', ['venues' => $venues] + $this->venueOptions());
    }

    public function showVenue(int $id)
    {
        $venue = DB::table('gallery_venue')->where('id', $id)->first();
        if (!$venue) abort(404);

        return view('ahg-gallery::gallery.view-venue', ['venue' => $venue] + $this->venueOptions());
    }

    public function createVenue() { return view('ahg-gallery::gallery.create-venue', $this->venueOptions()); }

    private function venueOptions(): array
    {
        return [
            'venueTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('gallery_venue_type', []),
            'securityLevelOptions' => \AhgCore\Support\DropdownOptions::resolve('gallery_venue_security_level', []),
        ];
    }

    public function storeVenue(Request $request, GalleryVenueService $venues)
    {
        $types = \AhgCore\Support\DropdownOptions::codes('gallery_venue_type', []);
        $levels = \AhgCore\Support\DropdownOptions::codes('gallery_venue_security_level', []);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'venue_type' => ['nullable', 'string', 'max:50', ...($types ? [\Illuminate\Validation\Rule::in($types)] : [])],
            'description' => 'nullable|string|max:65000',
            'address' => 'nullable|string|max:65000',
            'total_area_sqm' => 'nullable|numeric|min:0|max:99999999.99',
            'max_capacity' => 'nullable|integer|min:0',
            'climate_controlled' => 'nullable|boolean',
            'security_level' => ['nullable', 'string', 'max:50', ...($levels ? [\Illuminate\Validation\Rule::in($levels)] : [])],
            'contact_name' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);
        $data['climate_controlled'] = $request->boolean('climate_controlled');
        $data['is_active'] = $request->boolean('is_active');
        $id = $venues->create($data);

        return redirect()->route('gallery.venues.show', $id)->with('success', __('Venue created.'));
    }

    /** Facility Report. */
    public function facilityReport(int $id)
    {
        $report = Schema::hasTable('gallery_facility_report') ? DB::table('gallery_facility_report')->where('id', $id)->first() : null;
        if (!$report) abort(404);
        return view('ahg-gallery::gallery.facility-report', compact('report'));
    }

    /** Gallery Reports */
    public function reportsIndex(GalleryStatsService $stats)
    {
        return view('ahg-gallery::galleryReports.index', ['stats' => $stats->reports(\AhgCore\Services\MediaProtection::isStaff())]);
    }

    public function reportsExhibitions(Request $request, GalleryStatsService $stats)
    {
        $status = (string) $request->input('status', '');

        return view('ahg-gallery::galleryReports.exhibitions', [
            'items' => $stats->exhibitions($status !== '' ? $status : null),
            'statusOptions' => \AhgCore\Support\DropdownOptions::resolve('exhibition_status', []),
        ]);
    }

    public function reportsFacilityReports() { $items = Schema::hasTable('gallery_facility_report') ? DB::table('gallery_facility_report')->orderBy('created_at', 'desc')->get() : collect(); return view('ahg-gallery::galleryReports.facility-reports', compact('items')); }

    public function reportsLoans(GalleryStatsService $stats)
    {
        return view('ahg-gallery::galleryReports.loans', ['items' => $stats->loans()]);
    }

    public function reportsSpaces()
    {
        // The venue name and height columns were never read (venue always "-", height from columns that do not exist).
        $items = Schema::hasTable('gallery_space') ? DB::table('gallery_space as s')
            ->leftJoin('gallery_venue as v', 'v.id', '=', 's.venue_id')
            ->orderBy('s.name')->select('s.*', 'v.name as venue_name')->get() : collect();

        return view('ahg-gallery::galleryReports.spaces', compact('items'));
    }

    public function reportsValuations(GalleryValuationService $valuations, GalleryStatsService $stats)
    {
        $items = array_values(array_filter($valuations->list(null, null, app()->getLocale()), fn ($v) => $v->artwork_slug !== null));

        return view('ahg-gallery::galleryReports.valuations', [
            'items' => $items,
            'summary' => $stats->valuationSummary(),
            'typeLabels' => \AhgCore\Support\DropdownOptions::resolve('gallery_valuation_type', []),
        ]);
    }

    /**
     * Store a new gallery artist.
     */
    public function storeArtist(Request $request)
    {
        $this->validateArtist($request);

        $id = $this->service->createArtist($request->all());

        return redirect()
            ->route('gallery.artists.show', $id)
            ->with('success', __('Gallery artist created successfully.'));
    }

    public function editArtist(int $id)
    {
        $artist = DB::table('gallery_artist')->where('id', $id)->first();
        abort_if(! $artist, 404);

        return view('ahg-gallery::gallery.artist-create', [
            'artist' => $artist,
            'artistTypes' => $this->service->getFormChoices(app()->getLocale())['artistTypes'],
        ]);
    }

    public function updateArtist(Request $request, int $id)
    {
        $artist = DB::table('gallery_artist')->where('id', $id)->first();
        abort_if(! $artist, 404);
        $this->validateArtist($request, $artist);
        $this->service->updateArtist($id, $request->all());

        return redirect()->route('gallery.artists.show', $id)->with('success', __('Gallery artist saved.'));
    }

    /** A stored artist type that has since left the Dropdown Manager list stays valid for its own record. */
    private function validateArtist(Request $request, ?object $artist = null): void
    {
        $request->validate([
            'display_name' => 'required|string|max:255',
            'sort_name' => 'nullable|string|max:255',
            'actor_id' => 'nullable|integer|exists:actor,id',
            // The columns are dates: free text such as "ca. 1900" failed with a database error.
            'birth_date' => 'nullable|date_format:Y-m-d',
            'birth_place' => 'nullable|string|max:255',
            'death_date' => 'nullable|date_format:Y-m-d|after_or_equal:birth_date',
            'death_place' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:100',
            'artist_type' => ['nullable', 'string', 'max:48', ...(($types = \AhgCore\Support\DropdownOptions::codes('artist_type', [])) ? [\Illuminate\Validation\Rule::in(array_merge($types, array_filter([$artist->artist_type ?? null])))] : [])],
            'medium_specialty' => 'nullable|string|max:1024',
            'movement_style' => 'nullable|string|max:1024',
            'active_period' => 'nullable|string|max:100',
            'represented' => 'nullable|boolean',
            'biography' => 'nullable|string|max:65535',
            'artist_statement' => 'nullable|string|max:65535',
            'cv' => 'nullable|string|max:65535',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'website' => 'nullable|string|max:255',
            'studio_address' => 'nullable|string|max:1024',
            'instagram' => 'nullable|string|max:100',
            'twitter' => 'nullable|string|max:100',
            'facebook' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:65535',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
