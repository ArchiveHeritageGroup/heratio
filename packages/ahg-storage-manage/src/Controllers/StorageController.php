<?php

/**
 * StorageController - Controller for Heratio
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

namespace AhgStorageManage\Controllers;

use AhgCore\Pagination\SimplePager;
use AhgCore\Services\SettingHelper;
use AhgStorageManage\Services\StorageBrowseService;
use AhgStorageManage\Services\StorageLocationService;
use AhgStorageManage\Services\StorageMovementService;
use AhgStorageManage\Services\StoragePlacementService;
use AhgStorageManage\Services\StorageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class StorageController extends Controller
{
    /** How many moves the box page shows; the rest are in the movement log (heratio#1545). */
    public const LATEST_MOVES = 5;

    protected StorageService $service;

    public function __construct()
    {
        $this->service = new StorageService(app()->getLocale());
    }

    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $browseService = new StorageBrowseService($culture);

        $result = $browseService->browse([
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'sortDir' => $request->get('sortDir', ''),
            'subquery' => $request->get('subquery', ''),
        ]);

        $pager = new SimplePager($result);

        // Batch resolve type_id to term names
        $typeIds = collect($pager->getResults())
            ->pluck('type_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $typeNames = [];
        if ($typeIds) {
            $typeNames = DB::table('term_i18n')
                ->whereIn('id', $typeIds)
                ->where('culture', $culture)
                ->pluck('name', 'id')
                ->all();
        }

        return view('ahg-storage-manage::browse', [
            'pager' => $pager,
            'typeNames' => $typeNames,
            'sortOptions' => [
                'alphabetic' => 'Name',
                'lastUpdated' => 'Date modified',
            ],
        ]);
    }

    public function show(string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $typeName = $this->service->getTermName($storage->type_id);
        $descriptions = $this->service->getLinkedDescriptions($storage->id);
        $accessions = $this->service->getLinkedAccessions($storage->id);

        // heratio#1545 - the box's place as a linked path, and its latest moves.
        // The full record is on each location's page and in the movement log.
        $placement = (new StoragePlacementService(app()->getLocale()))->placementView((int) $storage->id, self::LATEST_MOVES)
            ?? ['location' => null, 'path' => [], 'moves' => []];

        return view('ahg-storage-manage::show', [
            'storage' => $storage,
            'typeName' => $typeName,
            'descriptions' => $descriptions,
            'accessions' => $accessions,
            'extendedData' => $this->service->getExtendedData($storage->id),
            'currentLocation' => $placement['location'],
            'locationPath' => $placement['path'],
            'movements' => $placement['moves'],
        ] + $this->vocabularyOptions());
    }

    /** heratio#1514 - the move form for one object. */
    public function move(string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $movements = new StorageMovementService;
        $locations = new StorageLocationService;

        return view('ahg-storage-manage::move', [
            'storage' => $storage,
            'locations' => $locations->getLocations(),
            'currentLocationId' => $movements->currentLocationOf((int) $storage->id),
        ]);
    }

    /**
     * Record the move. An empty destination is "out of storage", which is a
     * deliberate choice in the form rather than a missing field, so it is a
     * separate checkbox and not just a blank select.
     */
    public function moveStore(Request $request, string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $data = $request->validate([
            'to_location_id' => ['nullable', 'integer', 'exists:ahg_storage_location,id'],
            'remove_from_storage' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $to = $request->boolean('remove_from_storage') ? null : ($data['to_location_id'] ?? null);

        if ($to === null && ! $request->boolean('remove_from_storage')) {
            return back()->withInput()->withErrors(['to_location_id' => __('Choose a destination, or tick "remove from storage".')]);
        }

        try {
            (new StorageMovementService)->moveObject((int) $storage->id, $to, ['note' => $data['note'] ?? null]);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['to_location_id' => $e->getMessage()]);
        }

        return redirect()->route('physicalobject.show', $slug)->with('success', __('Move recorded.'));
    }

    public function create()
    {
        return view('ahg-storage-manage::edit', [
            'storage' => null,
            'typeChoices' => $this->service->getFormChoices(),
            'extendedData' => [],
            'storageLevels' => null,
            'placementAvailable' => StoragePlacementService::available(),
        ] + $this->vocabularyOptions());
    }

    public function edit(string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        return view('ahg-storage-manage::edit', [
            'storage' => $storage,
            'typeChoices' => $this->service->getFormChoices(),
            'extendedData' => $this->service->getExtendedData($storage->id),
            // heratio#1545 - Building ... Shelf come from the storage location
            // tree when the box is placed there, else from the flat fields.
            'storageLevels' => $this->storageLevels((int) $storage->id),
            'placementAvailable' => StoragePlacementService::available(),
        ] + $this->vocabularyOptions());
    }

    public function store(Request $request)
    {
        $request->validate($this->rules($request));
        $id = $this->service->create($request->only($this->baseFields()));
        $this->service->saveExtendedData($id, $request->only($this->extendedFields()));
        $warning = $this->placeFromForm($request, $id);

        return redirect()
            ->route('physicalobject.show', $this->service->getSlug($id))
            ->with('success', __('Physical storage created successfully.'))
            ->with('warning', $warning);
    }

    public function update(Request $request, string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $request->validate($this->rules($request));
        $this->service->update($storage->id, $request->only($this->baseFields()));
        $this->service->saveExtendedData($storage->id, $request->only($this->extendedFields()));
        $warning = $this->placeFromForm($request, (int) $storage->id);

        return redirect()
            ->route('physicalobject.show', $slug)
            ->with('success', __('Physical storage updated successfully.'))
            ->with('warning', $warning);
    }

    /**
     * heratio#1545 - place the box in the storage location tree from the form's
     * Building ... Shelf fields, through the movement log. Editors and
     * administrators may add places that do not exist yet; for anybody else an
     * unknown name leaves the box where it was. Returns what to tell the user,
     * or null. Never throws: the box itself is already saved, and a placement
     * failure must not lose that.
     */
    private function placeFromForm(Request $request, int $objectId): ?string
    {
        if (! StoragePlacementService::available()) {
            return null;
        }

        try {
            $result = (new StoragePlacementService(app()->getLocale()))->saveFromForm(
                $objectId,
                $request->only(StoragePlacementService::LEVELS),
                StoragePlacementService::mayCreate()
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('storage.placement_failed: object '.$objectId.': '.$e->getMessage());

            return __('Saved, but the box could not be placed in the storage location tree: :message', ['message' => $e->getMessage()]);
        }

        return $result === StoragePlacementService::NOT_ALLOWED
            ? __('Saved, but the location was not changed: only editors and administrators can add new places. Choose existing places from the suggestions.')
            : null;
    }

    /** The form's prefill from the tree, or null to use the flat fields. */
    private function storageLevels(int $objectId): ?array
    {
        if (! StoragePlacementService::available()) {
            return null;
        }

        try {
            return (new StoragePlacementService(app()->getLocale()))->levelsFor($objectId);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('storage.placement_prefill_failed: '.$e->getMessage());

            return null;
        }
    }

    public function confirmDelete(string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $culture = app()->getLocale();
        $informationObjects = DB::table('relation')
            ->join('information_object', 'information_object.id', '=', DB::raw(StorageService::RECORD_END))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->tap(fn ($q) => StorageService::whereBox($q, (int) $storage->id))
            ->select(I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
            ->get();

        return view('ahg-storage-manage::delete', [
            'storage' => $storage,
            'informationObjects' => $informationObjects,
        ]);
    }

    public function destroy(string $slug)
    {
        $storage = $this->service->getBySlug($slug);
        if (! $storage) {
            abort(404);
        }

        $this->service->deleteExtendedData($storage->id);
        $this->service->delete($storage->id);

        return redirect()
            ->route('physicalobject.browse')
            ->with('success', __('Physical storage deleted successfully.'));
    }

    public function holdingsReportExport()
    {
        $culture = app()->getLocale();
        $rows = DB::table('physical_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', $culture, required: true))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'physical_object.type_id', $culture))
            ->select(I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('term_i18n', 'name', 'type'), I18nFallback::col('physical_object_i18n', 'location', 'location'))
            ->orderBy(I18nFallback::col('physical_object_i18n', 'name'))
            ->get();

        return new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Type', 'Location']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->name, $r->type ?? '', $r->location ?? '']);
            }
            fclose($out);
        }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="storage-report-'.date('Ymd').'.csv"']);
    }

    /**
     * Form rules. The numbers were not checked, so used capacity above the
     * total failed in the database (available_capacity is an unsigned
     * total - used column) with a server error instead of a message.
     */
    private function rules(Request $request): array
    {
        $decimal = 'nullable|numeric|min:0|max:99999999';
        $climate = 'nullable|numeric|min:-999|max:999';

        return [
            'name' => 'required|string|max:1024',
            'width' => $decimal, 'height' => $decimal, 'depth' => $decimal,
            'total_capacity' => 'nullable|integer|min:0',
            'used_capacity' => 'nullable|integer|min:0'.($request->filled('total_capacity') ? '|lte:total_capacity' : ''),
            'total_linear_metres' => $decimal,
            'used_linear_metres' => $decimal,
            'temperature_min' => $climate, 'temperature_max' => $climate,
            'humidity_min' => 'nullable|numeric|min:0|max:100', 'humidity_max' => 'nullable|numeric|min:0|max:100',
        ];
    }

    private function baseFields(): array
    {
        return ['name', 'type_id', 'location', 'description'];
    }

    private function extendedFields(): array
    {
        return [
            'building', 'floor', 'room', 'aisle', 'bay', 'rack', 'shelf', 'position',
            'barcode', 'reference_code',
            'width', 'height', 'depth',
            'total_capacity', 'used_capacity', 'capacity_unit',
            'total_linear_metres', 'used_linear_metres',
            'climate_controlled', 'temperature_min', 'temperature_max',
            'humidity_min', 'humidity_max',
            'security_level', 'access_restrictions', 'status', 'notes',
        ];
    }

    public function autocomplete(Request $request)
    {
        $q = (string) $request->input('query', '');
        $name = I18nFallback::sql('physical_object_i18n', 'name');
        // Any interface language: the name falls back to the source culture
        // (was culture 'en' only, so the picker found nothing in other languages).
        $results = DB::table('physical_object')
            ->tap(fn ($b) => I18nFallback::join($b, 'physical_object_i18n', 'physical_object.id', app()->getLocale(), required: true))
            ->whereRaw($name.' LIKE ?', ['%'.addcslashes($q, '%_\\').'%'])
            ->orderByRaw($name)
            ->limit(10)
            ->select('physical_object.id', I18nFallback::col('physical_object_i18n', 'name', 'name'))
            ->get();

        return response()->json($results);
    }

    public function boxList(Request $request)
    {
        // Redirect to link-to page if object_id is provided
        $objectId = $request->get('object_id');
        if ($objectId) {
            $ioSlug = DB::table('slug')->where('object_id', $objectId)->value('slug');
            if ($ioSlug) {
                return redirect()->route('physicalobject.link-to', $ioSlug);
            }
        }

        $slug = $request->get('slug');
        $storage = null;
        $rows = collect();

        if ($slug) {
            $storage = $this->service->getBySlug($slug);
            if ($storage) {
                $culture = app()->getLocale();

                // Get linked information objects with AtoM box-list columns
                $items = DB::table('relation')
                    ->join('information_object', 'information_object.id', '=', DB::raw(StorageService::RECORD_END))
                    ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
                    ->join('slug', 'information_object.id', '=', 'slug.object_id')
                    ->tap(fn ($q) => StorageService::whereBox($q, (int) $storage->id))
                    ->select([
                        'information_object.id',
                        'information_object.identifier',
                        'information_object.parent_id',
                        I18nFallback::col('information_object_i18n', 'title', 'title'),
                        I18nFallback::col('information_object_i18n', 'access_conditions', 'access_conditions'),
                        'slug.slug',
                    ])
                    ->get();

                // Build reference codes and fetch dates/parent titles
                foreach ($items as $item) {
                    // Build reference code (repository identifier + IO identifiers up the hierarchy)
                    $item->reference_code = $this->buildReferenceCode($item->id, $culture);

                    // Get dates
                    $item->dates = DB::table('event')
                        ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
                        ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'event.type_id', $culture))
                        ->where('event.object_id', $item->id)
                        ->select([
                            I18nFallback::col('event_i18n', 'date', 'date_display'),
                            'event.start_date',
                            'event.end_date',
                            I18nFallback::col('term_i18n', 'name', 'type_name'),
                        ])
                        ->get();

                    // Get collection root (part of)
                    $item->part_of = $this->getCollectionRootTitle($item->id, $culture);
                }

                $rows = $items;
            }
        }

        return view('ahg-storage-manage::box-list', [
            'storage' => $storage,
            'rows' => $rows,
        ]);
    }

    private function buildReferenceCode(int $ioId, string $culture): string
    {
        $parts = [];
        $currentId = $ioId;
        $rootId = DB::table('information_object')->whereNull('parent_id')->value('id')
            ?? DB::table('information_object')->where('parent_id', 0)->value('id');

        while ($currentId && $currentId != $rootId) {
            $row = DB::table('information_object')
                ->where('id', $currentId)
                ->select('identifier', 'parent_id', 'repository_id')
                ->first();

            if (! $row) {
                break;
            }

            if ($row->identifier) {
                array_unshift($parts, $row->identifier);
            }

            // If this is the top-level IO with a repository, prepend repository identifier
            if ($row->repository_id) {
                $repoIdentifier = DB::table('repository')
                    ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
                    ->where('repository.id', $row->repository_id)
                    ->value(I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'));
                if ($repoIdentifier) {
                    $repoId = DB::table('repository')->where('id', $row->repository_id)->value('identifier');
                    if ($repoId) {
                        array_unshift($parts, $repoId);
                    }
                }
            }

            $currentId = $row->parent_id;
        }

        return implode(' - ', $parts);
    }

    private function getCollectionRootTitle(int $ioId, string $culture): string
    {
        $currentId = $ioId;
        $rootId = DB::table('information_object')->whereNull('parent_id')->value('id')
            ?? DB::table('information_object')->where('parent_id', 0)->value('id');
        $lastValidId = $ioId;

        while ($currentId && $currentId != $rootId) {
            $lastValidId = $currentId;
            $parentId = DB::table('information_object')->where('id', $currentId)->value('parent_id');
            if (! $parentId || $parentId == $rootId) {
                break;
            }
            $currentId = $parentId;
        }

        // If the collection root is the same as the item, return empty
        if ($lastValidId == $ioId) {
            return '';
        }

        return DB::table('information_object_i18n')
            ->where('id', $lastValidId)
            ->where('culture', $culture)
            ->value('title') ?? '';
    }

    /**
     * Link Physical Storage - single page to manage container links for an IO.
     */
    public function linkTo(Request $request, string $slug)
    {
        $culture = app()->getLocale();
        $io = DB::table('information_object')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            // Left joins with a source-culture fallback: an inner join on the UI
            // culture 404'd every record not translated into it (e.g. after a
            // language switch).
            ->leftJoin('information_object_i18n', function ($j) use ($culture) {
                $j->on('information_object.id', '=', 'information_object_i18n.id')
                    ->where('information_object_i18n.culture', $culture);
            })
            ->leftJoin('information_object_i18n as io_src', function ($j) {
                $j->on('information_object.id', '=', 'io_src.id')
                    ->whereColumn('io_src.culture', 'information_object.source_culture');
            })
            ->where('slug.slug', $slug)
            ->select('information_object.id', DB::raw('COALESCE(information_object_i18n.title, io_src.title) as title'), 'slug.slug')
            ->first();

        // The record may be an ACCESSION rather than an information object - the
        // accession show page links here too. Accessions use the same relation
        // (either link shape, see StorageService::RECORD_END), so
        // resolve the slug against the accession table when it is not an IO.
        if (! $io) {
            $io = DB::table('accession')
                ->join('slug', 'accession.id', '=', 'slug.object_id')
                ->leftJoin('accession_i18n', function ($j) use ($culture) {
                    $j->on('accession.id', '=', 'accession_i18n.id')
                        ->where('accession_i18n.culture', $culture);
                })
                ->where('slug.slug', $slug)
                ->select('accession.id', DB::raw('COALESCE(accession_i18n.title, accession.identifier) as title'), 'slug.slug')
                ->first();
        }

        if (! $io) {
            abort(404);
        }

        // Current linked containers, in either link shape (StorageService::RECORD_END).
        $linked = DB::table('relation')
            ->join('physical_object', 'physical_object.id', '=', DB::raw(StorageService::BOX_END))
            ->leftJoin('physical_object_i18n', function ($j) use ($culture) {
                $j->on('physical_object.id', '=', 'physical_object_i18n.id')
                    ->where('physical_object_i18n.culture', $culture);
            })
            ->leftJoin('physical_object_extended as poe', 'physical_object.id', '=', 'poe.physical_object_id')
            ->leftJoin('slug as po_slug', 'physical_object.id', '=', 'po_slug.object_id')
            ->tap(fn ($q) => StorageService::whereRecord($q, (int) $io->id))
            ->select(
                'relation.id as relation_id',
                'physical_object.id as po_id',
                'physical_object_i18n.name as po_name',
                'physical_object_i18n.location as po_location',
                'po_slug.slug as po_slug',
                'poe.barcode', 'poe.building', 'poe.floor', 'poe.room',
                'poe.aisle', 'poe.bay', 'poe.rack', 'poe.shelf', 'poe.position',
                'poe.total_capacity', 'poe.used_capacity', 'poe.capacity_unit',
                'poe.status as po_status', 'poe.climate_controlled', 'poe.security_level'
            )
            ->get();

        // Container types for the create form. Taxonomy 48 = "Physical object
        // types" (AtoM PHYSICAL_OBJECT_TYPE_ID: Box, Folder, Shelf, ...). Was
        // wrongly pointed at taxonomy 56 ("Relation Note Types": description,
        // date display), which filled the Type dropdown with note types.
        $containerTypes = DB::table('term')
            ->join('term_i18n', function ($j) use ($culture) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', $culture);
            })
            ->where('term.taxonomy_id', 48)
            ->select('term.id', 'term_i18n.name')
            ->orderBy('term_i18n.name')
            ->get();

        return view('ahg-storage-manage::link-to', compact('io', 'linked', 'containerTypes') + $this->vocabularyOptions());
    }

    /**
     * Store container link - link existing or create new.
     */
    public function linkToStore(Request $request, string $slug)
    {
        $culture = app()->getLocale();
        $ioId = \AhgCore\Models\Slug::idFor($slug);
        if (! $ioId) {
            abort(404);
        }

        $action = $request->input('action');

        if ($action === 'link_existing') {
            $request->validate(
                ['physical_object_id' => 'required|integer|exists:physical_object,id'],
                ['physical_object_id.required' => __('Choose a container from the suggestions.')]
            );
            $poId = $request->input('physical_object_id');
            if ($poId) {
                // 147, box -> record (StorageService::linkRecordToBox); an
                // existing link in either shape is left as it is.
                StorageService::linkRecordToBox((int) $ioId, (int) $poId, $culture);
            }
        } elseif ($action === 'create_new') {
            // A blank name made an empty slug, which no page can open.
            $request->validate(['name' => 'required|string|max:1024']);
            // Create physical_object + i18n + extended + relation
            $objectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitPhysicalObject',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('physical_object')->insert([
                'id' => $objectId,
                'type_id' => $request->input('type_id') ?: null,
                'source_culture' => $culture,
            ]);

            DB::table('physical_object_i18n')->insert([
                'id' => $objectId,
                'culture' => $culture,
                'name' => $request->input('name', ''),
                'location' => $request->input('location', ''),
            ]);

            // Generate slug
            $nameSlug = \Illuminate\Support\Str::slug($request->input('name', 'container-'.$objectId));
            $slugExists = DB::table('slug')->where('slug', $nameSlug)->exists();
            if ($slugExists) {
                $nameSlug .= '-'.$objectId;
            }
            DB::table('slug')->insert(['object_id' => $objectId, 'slug' => $nameSlug]);

            // Extended data
            DB::table('physical_object_extended')->insert(array_filter([
                'physical_object_id' => $objectId,
                'building' => $request->input('building') ?: null,
                'floor' => $request->input('floor') ?: null,
                'room' => $request->input('room') ?: null,
                'aisle' => $request->input('aisle') ?: null,
                'bay' => $request->input('bay') ?: null,
                'rack' => $request->input('rack') ?: null,
                'shelf' => $request->input('shelf') ?: null,
                'position' => $request->input('position') ?: null,
                'barcode' => $request->input('barcode') ?: null,
                'total_capacity' => $request->input('total_capacity') ?: null,
                'capacity_unit' => $request->input('capacity_unit') ?: null,
                'climate_controlled' => $request->has('climate_controlled') ? 1 : 0,
                'security_level' => $request->input('security_level') ?: null,
                'status' => 'active',
            ], fn ($v) => $v !== null));

            // Link to the record: 147, box -> record (StorageService::linkRecordToBox).
            StorageService::linkRecordToBox((int) $ioId, (int) $objectId, $culture);
        }

        return redirect()->route('physicalobject.link-to', $slug)->with('success', __('Physical storage updated.'));
    }

    /**
     * Unlink a container from an IO.
     */
    public function unlink(Request $request, int $relationId)
    {
        // #1395(A) - the `relation` table is generic (creator links, access
        // points, ...); scope this delete to record-box links (147, or the legacy
        // 151 shape) whose box end really is a physical object, so an operator
        // cannot delete arbitrary relation rows by iterating relationId.
        $relation = DB::table('relation')
            ->join('physical_object', 'physical_object.id', '=', DB::raw(StorageService::BOX_END))
            ->where('relation.id', $relationId)
            ->whereIn('relation.type_id', [\AhgCore\Constants\TermId::RELATION_HAS_PHYSICAL_OBJECT, StorageService::LEGACY_LINK_TYPE])
            ->select('relation.id', DB::raw(StorageService::RECORD_END.' as record_id'))
            ->first();
        if (! $relation) {
            abort(404);
        }

        $slug = DB::table('slug')->where('object_id', $relation->record_id)->value('slug');

        DB::table('relation')->where('id', $relation->id)->delete();
        DB::table('object')->where('id', $relation->id)->where('class_name', 'QubitRelation')->delete();

        return redirect()->route('physicalobject.link-to', $slug ?? '')->with('success', __('Container unlinked.'));
    }

    /** Dropdown Manager vocabularies for the storage forms. */
    private function vocabularyOptions(): array
    {
        return [
            'capacityUnitOptions' => \AhgCore\Support\DropdownOptions::resolve('storage_capacity_unit', []),
            'storageStatusOptions' => \AhgCore\Support\DropdownOptions::resolve('storage_status', []),
            'securityLevelOptions' => \AhgCore\Support\DropdownOptions::resolve('storage_security_level', []),
        ];
    }
}
