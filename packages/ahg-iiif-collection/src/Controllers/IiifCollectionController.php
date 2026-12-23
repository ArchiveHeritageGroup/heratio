<?php

/**
 * IiifCollectionController - Controller for Heratio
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



namespace AhgIiifCollection\Controllers;

use App\Http\Controllers\Controller;
use AhgIiifCollection\Services\IiifCollectionService;
use AhgIiifCollection\Services\IiifValidationService;
use AhgIiifCollection\Services\MediaTestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * IIIF Collection Management Controller.
 * Migrated from ahgIiifPlugin/modules/iiifCollection/actions/actions.class.php
 */
class IiifCollectionController extends Controller
{
    protected IiifCollectionService $service;

    public function __construct(IiifCollectionService $service)
    {
        $this->service = $service;
    }

    /**
     * List all collections.
     */
    public function index(Request $request)
    {
        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        // Anon sees public collections only; authenticated staff see all (#1363).
        $collections = $this->service->getAllCollections($parentId, ! auth()->check());

        $parentCollection = null;
        if ($parentId) {
            $parentCollection = $this->service->getCollection($parentId);
        }

        return view('ahg-iiif-collection::iiif-collection.index', compact(
            'collections',
            'parentId',
            'parentCollection'
        ));
    }

    /**
     * View a single collection.
     */
    public function view($id)
    {
        $collection = $this->service->getCollection($id);

        if (!$collection) {
            abort(404);
        }

        // Non-public collections are visible to staff only - mirror the
        // manifest.json gate so anon can't view a private collection's items (#1363).
        if (! $collection->is_public && ! auth()->check()) {
            abort(404);
        }

        $breadcrumbs = $this->service->getBreadcrumbs($collection);

        return view('ahg-iiif-collection::iiif-collection.view', compact(
            'collection',
            'breadcrumbs'
        ));
    }

    /**
     * Create new collection form.
     */
    public function create(Request $request)
    {
        $parentId = $request->input('parent_id');
        $allCollections = $this->service->getAllCollections();

        return view('ahg-iiif-collection::iiif-collection.create', compact(
            'parentId',
            'allCollections'
        ));
    }

    /**
     * Store new collection.
     */
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        $id = $this->service->createCollection([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'attribution' => $request->input('attribution'),
            'viewing_hint' => $request->input('viewing_hint', 'individuals'),
            'parent_id' => $request->input('parent_id') ?: null,
            'is_public' => $request->input('is_public', 1),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('iiif-collection.view', $id);
    }

    /**
     * Edit collection form.
     */
    public function edit($id)
    {
        $collection = $this->service->getCollection($id);

        if (!$collection) {
            abort(404);
        }

        $allCollections = $this->service->getAllCollections();

        return view('ahg-iiif-collection::iiif-collection.edit', compact(
            'collection',
            'allCollections'
        ));
    }

    /**
     * Update collection.
     */
    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:255']);

        $this->service->updateCollection($id, [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'attribution' => $request->input('attribution'),
            'viewing_hint' => $request->input('viewing_hint'),
            'parent_id' => $request->input('parent_id') ?: null,
            'is_public' => $request->input('is_public', 0),
        ]);

        return redirect()->route('iiif-collection.view', $id);
    }

    /**
     * Delete collection.
     */
    public function destroy($id)
    {
        $collection = $this->service->getCollection($id);
        $parentId = $collection ? $collection->parent_id : null;

        $this->service->deleteCollection($id);

        if ($parentId) {
            return redirect()->route('iiif-collection.view', $parentId);
        }

        return redirect()->route('iiif-collection.index');
    }

    /**
     * Add items form.
     */
    public function addItems(Request $request, $id)
    {
        $collection = $this->service->getCollection($id);

        if (!$collection) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            $objectIds = $request->input('object_ids', []);
            $includeChildren = $request->input('include_children', []);
            $manifestUri = $request->input('manifest_uri');

            if ($manifestUri) {
                $this->service->addItem($id, [
                    'manifest_uri' => $manifestUri,
                    'label' => $request->input('label'),
                    'item_type' => $request->input('item_type', 'manifest'),
                ]);
            }

            if (is_array($objectIds)) {
                foreach ($objectIds as $objectId) {
                    $objectId = (int) $objectId;
                    $this->service->addItem($id, ['object_id' => $objectId]);

                    if (in_array($objectId, (array) $includeChildren)) {
                        $this->service->addChildrenToCollection($id, $objectId);
                    }
                }
            }

            return redirect()->route('iiif-collection.view', $id);
        }

        $searchQuery = $request->input('q', '');
        $searchResults = [];
        if ($searchQuery) {
            $searchResults = $this->service->searchObjects($searchQuery);
        }

        return view('ahg-iiif-collection::iiif-collection.add-items', compact(
            'collection',
            'searchQuery',
            'searchResults'
        ));
    }

    /**
     * Remove item from collection.
     */
    public function removeItem(Request $request)
    {
        $itemId = (int) $request->input('item_id', 0);
        $collectionId = (int) $request->input('collection_id', 0);

        if ($itemId <= 0 || $collectionId <= 0) {
            return redirect()->route('iiif-collection.index')
                ->with('error', __('Item ID and collection ID are required.'));
        }

        $this->service->removeItem($itemId);

        return redirect()->route('iiif-collection.view', $collectionId);
    }

    /**
     * Reorder items (AJAX).
     */
    public function reorder(Request $request)
    {
        $collectionId = $request->input('collection_id');
        $itemIds = $request->input('item_ids', []);

        $this->service->reorderItems($collectionId, $itemIds);

        return response()->json(['success' => true]);
    }

    /**
     * Output IIIF Collection JSON. Pres 3 by default; ?version=2 emits
     * the legacy v2 shape for Mirador 3 / older OSD consumers.
     */
    public function manifest($slug, Request $request)
    {
        $collection = $this->service->getCollection($slug);

        if (!$collection || (!$collection->is_public && !auth()->check())) {
            return response()->json(['error' => 'Collection not found'], 404);
        }

        $version = (int) $request->query('version', 3);
        $json = $this->service->generateCollectionJson($collection->id, $version);

        return response()->json($json, 200, [
            'Content-Type' => 'application/ld+json',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Output IIIF Manifest for an individual information object.
     *
     * Default response is IIIF Presentation API 3.0 (spec-validated
     * against https://presentation-validator.iiif.io/). The legacy v2
     * shape - sequences + canvases + images - is still reachable via
     * ?version=2 for older Mirador 3 / OSD viewers that haven't
     * migrated. Issue #698.
     */
    public function objectManifest($slug, Request $request)
    {
        $version = (int) $request->query('version', 3);
        $json = $this->service->generateObjectManifest($slug, $version);

        if (!$json) {
            return response()->json(['error' => 'Object not found or has no digital objects'], 404);
        }

        return response()->json($json, 200, [
            'Content-Type' => 'application/ld+json',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * AJAX autocomplete for objects.
     */
    public function autocomplete(Request $request)
    {
        $query = $request->input('q', '');
        $results = $this->service->autocompleteObjects($query);

        return response()->json(['results' => $results]);
    }

    /** IIIF Viewer page. */
    public function viewer($slug)
    {
        $culture = app()->getLocale();
        $object = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            // Only records the viewer may read (published, not restricted; staff
            // excepted) - GHSA-pfhq-87fh-gqfp, #1363.
            ->tap(fn ($q) => \AhgIiifCollection\Support\IiifAccess::scope($q, 'information_object.id'))
            ->select('information_object.id', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
            ->first();
        if (!$object) abort(404);
        $manifestUrl = route('iiif-collection.object-manifest', $slug);
        // #1540: Mirador by default; ?viewer=uv opens the same manifest in the Universal Viewer.
        $viewer = request('viewer') === 'uv' ? 'uv' : 'mirador';
        return view('ahg-iiif-collection::iiif.viewer', ['objectTitle' => $object->title, 'objectSlug' => $slug, 'manifestUrl' => $manifestUrl, 'viewer' => $viewer]);
    }

    /** IIIF Comparison viewer. */
    public function compare(Request $request)
    {
        $manifests = $request->input('manifests', []);
        if (is_string($manifests)) $manifests = explode(',', $manifests);
        return view('ahg-iiif-collection::iiif.compare', compact('manifests'));
    }

    /** IIIF Settings page. */
    public function settings()
    {
        $settings = [];
        if (Schema::hasTable('iiif_viewer_settings')) {
            $settings = DB::table('iiif_viewer_settings')->pluck('setting_value', 'setting_key')->all();
        }
        $collections = $this->service->getAllCollections();
        return view('ahg-iiif-collection::iiif.settings', compact('settings', 'collections'));
    }

    /** Update IIIF Settings. */
    public function settingsUpdate(Request $request)
    {
        if (!Schema::hasTable('iiif_viewer_settings')) {
            return redirect()->route('iiif.settings')->with('error', __('Settings table not found.'));
        }

        // Checkboxes: unchecked won't be in POST, so explicitly set them to '0'
        $checkboxKeys = [
            'homepage_collection_enabled', 'homepage_carousel_autoplay', 'homepage_show_captions',
            'carousel_autoplay', 'carousel_show_thumbnails', 'carousel_show_controls',
            'enable_fullscreen', 'show_zoom_controls', 'show_on_view', 'show_on_browse',
        ];

        // Save all posted values
        foreach ($request->except(['_token']) as $key => $value) {
            DB::table('iiif_viewer_settings')->updateOrInsert(
                ['setting_key' => $key],
                ['setting_value' => $value ?? '', 'updated_at' => now()]
            );
        }

        // Explicitly set unchecked checkboxes to '0'
        foreach ($checkboxKeys as $key) {
            if (!$request->has($key)) {
                DB::table('iiif_viewer_settings')->updateOrInsert(
                    ['setting_key' => $key],
                    ['setting_value' => '0', 'updated_at' => now()]
                );
            }
        }

        return redirect()->route('iiif.settings')->with('success', __('Carousel settings saved.'));
    }

    /** Media processing test form. */
    /** IIIF validation dashboard (heratio#1810). */
    public function validationDashboard(IiifValidationService $validator)
    {
        return view('ahg-iiif-collection::validation', ['summary' => $validator->summary(), 'checks' => IiifValidationService::CHECKS]);
    }

    /** Validates one record, named by identifier, slug or object ID. */
    public function validationRun(Request $request, IiifValidationService $validator)
    {
        $ref = trim((string) $request->validate(['record' => 'required|string|max:255'])['record']);
        $id = (int) (DB::table('slug')->where('slug', $ref)->value('object_id')
            ?: DB::table('information_object')->where('identifier', $ref)->orderBy('id')->value('id')
            ?: (ctype_digit($ref) ? DB::table('information_object')->where('id', (int) $ref)->value('id') : 0));
        if ($id <= 1) {
            return back()->withInput()->withErrors(['record' => __('No record has that identifier, slug or ID.')]);
        }
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $id), 403);
        $result = $validator->validate($id, (int) auth()->id());

        return redirect()->route('iiif.validation')->with('validated', ['object_id' => $id, 'slug' => DB::table('slug')->where('object_id', $id)->value('slug'), 'ref' => $ref] + $result);
    }

    /** Validates up to 50 records with image files that were never checked. */
    public function validationUnchecked(IiifValidationService $validator)
    {
        $r = $validator->validateUnchecked(50, (int) auth()->id());

        return redirect()->route('iiif.validation')->with('notice', __(':checked records checked: :passed passed, :warning with warnings, :failed failed.', $r));
    }

    /** Media processing queue (heratio#1811): derivative jobs waiting, running, failed and recently finished. */
    public function mediaQueue()
    {
        $classes = \AhgCore\Services\QueueMonitorService::MEDIA_JOBS;
        $since = now()->subDays(7);

        return view('ahg-iiif-collection::media-queue', [
            'counts' => \AhgCore\Services\QueueMonitorService::counts($classes),
            'waiting' => \AhgCore\Services\QueueMonitorService::waiting($classes),
            'failed' => \AhgCore\Services\QueueMonitorService::failed($classes),
            'finished' => DB::table('digital_object as d')->join('object as o', 'o.id', '=', 'd.id')
                ->whereNotNull('d.parent_id')->where('o.created_at', '>=', $since)->count(),
        ]);
    }

    public function mediaTest() { return view('ahg-iiif-collection::mediaSettings.test'); }

    public function mediaTestRun(Request $request, MediaTestService $tester)
    {
        $objectId = (int) $request->validate(['object_id' => 'required|integer|exists:information_object,id'], [
            'object_id.exists' => __('No record has that object ID.'),
        ])['object_id'];
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $objectId), 403);

        return view('ahg-iiif-collection::mediaSettings.test', ['result' => $tester->check($objectId), 'objectId' => $objectId]);
    }

    /** 3D Reports. */
    public function threeDIndex()
    {
        // Canonical 3D model table is `object_3d_model`. Hotspots live in `object_3d_hotspot`.
        $stats = [
            'totalModels' => 0,
            'digitalObjects3D' => 0,
            'totalHotspots' => 0,
            'totalSize' => 0,
            'byFormat' => collect(),
            'withThumbnails' => 0,
            'withPosters' => 0,
            'arEnabled' => 0,
        ];
        try {
            if (\Schema::hasTable('object_3d_model')) {
                $stats['totalModels'] = \DB::table('object_3d_model')->count();
                $stats['totalSize'] = (int) \DB::table('object_3d_model')->sum('file_size');
                $stats['byFormat'] = \DB::table('object_3d_model')->select('format', \DB::raw('COUNT(*) as count'))
                    ->whereNotNull('format')->groupBy('format')->orderByDesc('count')->get();
                $stats['withThumbnails'] = \DB::table('object_3d_model')->whereNotNull('thumbnail')->where('thumbnail', '!=', '')->count();
                $stats['withPosters'] = \DB::table('object_3d_model')->whereNotNull('poster_image')->where('poster_image', '!=', '')->count();
                $stats['arEnabled'] = \DB::table('object_3d_model')->where('ar_enabled', 1)->count();
            }
            if (\Schema::hasTable('object_3d_hotspot')) {
                $stats['totalHotspots'] = \DB::table('object_3d_hotspot')->count();
            }
            if (\Schema::hasTable('digital_object')) {
                $stats['digitalObjects3D'] = \DB::table('digital_object')
                    ->whereIn('mime_type', ['model/gltf-binary', 'model/gltf+json', 'model/obj', 'model/stl'])->count();
            }
        } catch (\Throwable $e) {}
        return view('ahg-iiif-collection::threeDReports.index', compact('stats'));
    }

    public function threeDModels()
    {
        $items = collect();
        try {
            if (\Schema::hasTable('object_3d_model')) {
                $items = \DB::table('object_3d_model as m')
                    ->leftJoin('information_object_i18n as io', function ($j) { $j->on('m.object_id', '=', 'io.id')->where('io.culture', '=', 'en'); })
                    ->select('m.*', 'io.title as object_title')->orderByDesc('m.created_at')->limit(500)->get();
            }
        } catch (\Throwable $e) {}
        return view('ahg-iiif-collection::threeDReports.models', compact('items'));
    }

    public function threeDHotspots()
    {
        // `three_d_hotspot` is not part of the AtoM-derived schema; this page
        // returns an empty set until the feature is ported.
        return view('ahg-iiif-collection::threeDReports.hotspots', ['items' => collect()]);
    }

    public function threeDDigitalObjects()
    {
        $items = collect();
        try {
            if (\Schema::hasTable('digital_object')) {
                $items = \DB::table('digital_object as do')
                    ->leftJoin('information_object_i18n as io', function ($j) { $j->on('do.object_id', '=', 'io.id')->where('io.culture', '=', 'en'); })
                    ->whereIn('do.mime_type', ['model/gltf-binary', 'model/gltf+json', 'model/obj', 'model/stl'])
                    ->select('do.*', 'io.title as object_title')->orderByDesc('do.created_at')->limit(500)->get();
            }
        } catch (\Throwable $e) {}
        return view('ahg-iiif-collection::threeDReports.digital-objects', compact('items'));
    }

    public function threeDThumbnails()
    {
        $items = collect();
        try {
            if (\Schema::hasTable('object_3d_model')) {
                $items = \DB::table('object_3d_model')->whereNotNull('thumbnail')->orderByDesc('created_at')->limit(500)->get();
            }
        } catch (\Throwable $e) {}
        return view('ahg-iiif-collection::threeDReports.thumbnails', compact('items'));
    }

    public function threeDSettings() { return view('ahg-iiif-collection::threeDReports.settings', ['items' => collect()]); }
}
