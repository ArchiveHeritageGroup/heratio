<?php

use AhgRic\Controllers\CrmExportController;
use AhgRic\Controllers\LensController;
use AhgRic\Controllers\RdfImportController;
use AhgRic\Controllers\RicController;
use AhgRic\Controllers\RicSyncController;
use AhgRic\Controllers\RicValidationController;
use AhgRic\Controllers\RicEntityController;
use AhgRic\Http\Controllers\RicOccupationController;
use Illuminate\Support\Facades\Route;

// Public RiC API - web middleware for session support (view-mode toggle needs session)
Route::prefix('ric-api')->middleware('web')->group(function () {
    Route::get('/data', [RicController::class, 'getData'])->name('ric.public-data');
    Route::get('/autocomplete', [RicController::class, 'autocomplete'])->name('ric.public-autocomplete');
    // Sync queue, log and store status: operator data, so administrators only.
    Route::get('/dashboard', [RicSyncController::class, 'ajaxDashboard'])->middleware('admin')->name('ric.public-dashboard');
    Route::get('/stats', [RicSyncController::class, 'ajaxStats'])->middleware('admin')->name('ric.public-stats');
    Route::post('/view-mode', [RicController::class, 'setViewMode'])->name('ric.set-view-mode');
    Route::get('/relations/types', [RicEntityController::class, 'getRelationTypes'])->name('ric.public-relation-types');
    Route::get('/relations/{id}', [RicController::class, 'getRelations'])->where('id', '[0-9]+')->name('ric.public-relations');
    Route::get('/graph-summary/{id}', [RicController::class, 'getGraphSummary'])->where('id', '[0-9]+')->name('ric.public-graph-summary');
    Route::get('/timeline/{id}', [RicController::class, 'getTimeline'])->where('id', '[0-9]+')->name('ric.public-timeline');
    Route::get('/explain/{sourceId}/{targetId}', [RicController::class, 'explainRelation'])->name('ric.public-explain');
    // heratio#1197 - unified G/L/A/M graph: everything related to an entity, grouped by collection domain
    Route::get('/connections/{id}', [RicController::class, 'connectionsData'])->where('id', '[0-9]+')->name('ric.public-connections');
});

// Public RiC viewer + read-only linked-data features. Reachable from the public
// record show page ("View in RiC Explorer" links ric.explorer, whose JS fetches
// ric.data + ric.autocomplete), so these MUST stay public - gating them would
// break the public graph viewer. Read-only; no operator/mutation surface here.
Route::middleware('web')->group(function () {
    // RIC Explorer
    Route::get('/admin/ric/explorer', [RicController::class, 'explorer'])->name('ric.explorer');
    // heratio#1197 - cross-collection connections page
    Route::get('/admin/ric/connections', [RicController::class, 'connections'])->name('ric.connections');
    Route::get('/admin/ric/autocomplete', [RicController::class, 'autocomplete'])->name('ric.autocomplete');
    Route::get('/admin/ric/data', [RicController::class, 'getData'])->name('ric.data');
    Route::get('/admin/ric/timeline-data', [RicController::class, 'getTimelineData'])->name('ric.timeline-data');

    // RIC Semantic Search
    Route::get('/admin/ric/semantic-search', [RicController::class, 'semanticSearch'])->name('ric.semantic-search');

    // RiC-O Community Features: entity validation, JSON-LD export, external authority linking (read-only).
    // Records the visitor may not see answer 404 (AhgRic\Support\RicDisclosure).
    Route::get('/admin/ric/validate/{type}/{id}', [RicValidationController::class, 'validateEntity'])
        ->where(['type' => '[a-zA-Z]+', 'id' => '[0-9]+'])
        ->name('ric.validate-entity');
    Route::get('/admin/ric/export/jsonld', [RicValidationController::class, 'exportJsonLd'])->name('ric.export-jsonld');
    // Calls out to external authority services: signed-in users only, rate limited.
    Route::get('/admin/ric/lookup-external', [RicValidationController::class, 'lookupExternal'])->name('ric.lookup-external')->middleware(['auth', 'throttle:10,1']);
});

// heratio#1798 - contextual lenses (OpenRiC CDKR). Signed-in users keep and run
// their own lenses; a run reads under the runner's rights and a kept result is
// checked again for whoever opens it. Writes go only to the lens tables.
Route::middleware(['web', 'auth'])->prefix('admin/ric/lenses')->group(function () {
    Route::get('/', [LensController::class, 'index'])->name('ric.lenses.index');
    Route::get('/create', [LensController::class, 'create'])->name('ric.lenses.create');
    Route::post('/', [LensController::class, 'store'])->middleware('acl:read')->name('ric.lenses.store');
    Route::get('/results/{uuid}', [LensController::class, 'result'])->where('uuid', '[0-9a-f-]{36}')->name('ric.lenses.result');
    Route::get('/results/{uuid}/graph', [LensController::class, 'graph'])->where('uuid', '[0-9a-f-]{36}')->name('ric.lenses.graph');
    Route::get('/{id}', [LensController::class, 'show'])->whereNumber('id')->name('ric.lenses.show');
    Route::get('/{id}/edit', [LensController::class, 'edit'])->whereNumber('id')->name('ric.lenses.edit');
    Route::get('/{id}/definition.json', [LensController::class, 'definition'])->whereNumber('id')->name('ric.lenses.definition');
    Route::post('/{id}', [LensController::class, 'update'])->whereNumber('id')->middleware('acl:read')->name('ric.lenses.update');
    Route::post('/{id}/run', [LensController::class, 'run'])->whereNumber('id')->middleware('acl:read')->name('ric.lenses.run');
});

// Operator/admin surface - dashboard, sync/queue/orphan status, config, RDF
// import, and ALL state-changing endpoints. Admin-only (RequireAdmin) closes the
// prior anonymous exposure where these sat on bare 'web' (#1352): anon could read
// the operator dashboards AND fire config/sync/cleanup/resync/delete mutations.
Route::middleware(['web', 'admin'])->group(function () {
    Route::get('/admin/ric', [RicSyncController::class, 'index'])->name('ric.index');
    Route::get('/admin/ric/sync-status', [RicSyncController::class, 'syncStatus'])->name('ric.sync-status');
    Route::get('/admin/ric/orphans', [RicSyncController::class, 'orphans'])->name('ric.orphans');
    Route::get('/admin/ric/queue', [RicSyncController::class, 'queue'])->name('ric.queue');
    Route::get('/admin/ric/logs', [RicSyncController::class, 'logs'])->name('ric.logs');
    // Whole-triplestore SHACL report, raw Turtle included: an operator tool,
    // and it cannot be filtered per record, so it is not public.
    Route::get('/admin/ric/shacl-validate', [RicValidationController::class, 'shaclValidate'])->name('ric.shacl-validate');
    Route::match(['get', 'post'], '/admin/ric/config', [RicSyncController::class, 'config'])->name('ric.config');
    Route::post('/admin/ric/create-entity', [RicValidationController::class, 'createEntity'])->middleware('acl:create')->name('ric.create-entity');

    // RDF inbound - TTL / JSON-LD / RDF-XML import (dry-run + commit)
    Route::get('/admin/ric/import',  [RdfImportController::class, 'form'])->name('ric.import');
    Route::post('/admin/ric/import', [RdfImportController::class, 'run'])->middleware('acl:create')->name('ric.import.run');

    // AJAX endpoints for dashboard
    Route::get('/admin/ric/ajax-dashboard', [RicSyncController::class, 'ajaxDashboard'])->name('ric.ajax-dashboard');
    Route::post('/admin/ric/ajax-sync', [RicSyncController::class, 'ajaxSync'])->name('ric.ajax-sync');
    Route::get('/admin/ric/ajax-sync-readiness', [RicSyncController::class, 'ajaxSyncReadiness'])->name('ric.ajax-sync-readiness');
    Route::post('/admin/ric/ajax-integrity-check', [RicSyncController::class, 'ajaxIntegrityCheck'])->name('ric.ajax-integrity');
    Route::post('/admin/ric/ajax-cleanup-orphans', [RicSyncController::class, 'ajaxCleanupOrphans'])->name('ric.ajax-cleanup');
    Route::get('/admin/ric/ajax-sync-progress', [RicSyncController::class, 'ajaxSyncProgress'])->name('ric.ajax-sync-progress');

    // AJAX endpoints: resync, queue item management, orphan updates, stats
    Route::post('/admin/ric/ajax-resync', [RicSyncController::class, 'ajaxResync'])->name('ric.ajax-resync');
    Route::post('/admin/ric/ajax-clear-queue-item', [RicSyncController::class, 'ajaxClearQueueItem'])->name('ric.ajax-clear-queue-item');
    Route::post('/admin/ric/ajax-update-orphan', [RicSyncController::class, 'ajaxUpdateOrphan'])->name('ric.ajax-update-orphan');
    Route::get('/admin/ric/ajax-stats', [RicSyncController::class, 'ajaxStats'])->name('ric.ajax-stats');

    // Legacy camelCase AJAX aliases (ahgRicExplorerPlugin compatibility)
    Route::get('/admin/ric/ajax/stats', [RicSyncController::class, 'ajaxStats'])->name('ric.ajax-stats-legacy');
    Route::get('/admin/ric/ajax/integrity-check', [RicSyncController::class, 'ajaxIntegrityCheck'])->name('ric.ajax-integrity-legacy');
    Route::post('/admin/ric/ajax/cleanup-orphans', [RicSyncController::class, 'ajaxCleanupOrphans'])->name('ric.ajax-cleanup-legacy');
    Route::post('/admin/ric/ajax/resync', [RicSyncController::class, 'ajaxResync'])->name('ric.ajax-resync-legacy');
    Route::post('/admin/ric/ajax/queue-item', [RicSyncController::class, 'ajaxClearQueueItem'])->name('ric.ajax-queue-item-legacy');
    Route::post('/admin/ric/ajax/update-orphan', [RicSyncController::class, 'ajaxUpdateOrphan'])->name('ric.ajax-update-orphan-legacy');
});

// Legacy camelCase public endpoints (ricExplorer prefix). 'web' so a signed-in
// member of staff is recognised; visitors get the same filtered data as ric.data.
Route::middleware('web')->group(function () {
    Route::get('/ricExplorer/getData', [RicController::class, 'getData'])->name('ric.getData-legacy');
    Route::get('/ricExplorer/autocomplete', [RicController::class, 'autocomplete'])->name('ric.autocomplete-legacy');
});

// Read-only SPARQL proxy → Fuseki (SELECT / ASK / CONSTRUCT / DESCRIBE only).
// Administrators and editors only (session or API key): the triple store is not
// filtered by publication, embargo, classification or ICIP, so it is not public.
Route::match(['get', 'post'], '/api/sparql', [RdfImportController::class, 'sparqlProxy'])->name('ric.sparql-proxy')
    ->middleware(['api.auth:read', 'api.staff']);

// CIDOC-CRM v7.1.3 per-record export (issue #659 Phase 1).
// Sits under /admin/* to stay outside the locked /{slug} catch-all in
// ahg-information-object-manage. Format follows Accept header (RDF/XML
// default, text/turtle on request) and accepts ?format=turtle override.
Route::middleware('web')->group(function () {
    Route::get('/admin/export/crm/id/{id}', [CrmExportController::class, 'exportById'])
        ->where('id', '[0-9]+')
        ->name('ric.crm.export-by-id');
    Route::get('/admin/export/crm/{slug}', [CrmExportController::class, 'exportBySlug'])
        ->where('slug', '[A-Za-z0-9_-]+')
        ->name('ric.crm.export');
});

// ================================================================
// RiC Entity CRUD - Record-level AJAX + Standalone browse
// ================================================================

// NOTE: The admin/ric/entity-api/* AJAX route group was removed 2026-04-18.
// All views/front-end JS now call /api/ric/v1/* directly (Phase 4.1 of the
// Heratio/RiC split). The form-based create/update/destroy routes (below)
// remain because they perform server-side redirects after submit and are
// distinct from the pure-JSON API endpoints.

// Standalone browse/show/edit pages
Route::middleware('web')->group(function () {
    Route::get('/admin/ric/entities/places', [RicEntityController::class, 'browsePlaces'])->name('ric.places.browse');
    Route::get('/admin/ric/entities/rules', [RicEntityController::class, 'browseRules'])->name('ric.rules.browse');
    Route::get('/admin/ric/entities/activities', [RicEntityController::class, 'browseActivities'])->name('ric.activities.browse');
    Route::get('/admin/ric/entities/instantiations', [RicEntityController::class, 'browseInstantiations'])->name('ric.instantiations.browse');

    // Create route must come before show route with wildcard {slug}
    Route::get('/admin/ric/entities/{type}/create', [RicEntityController::class, 'createEntityForm'])->middleware(['admin', 'acl:create'])->name('ric.entities.create');
    Route::post('/admin/ric/entities/{type}', [RicEntityController::class, 'storeEntityForm'])->middleware(['admin', 'acl:create'])->name('ric.entities.store-form'); // #1392

    // Create route above takes precedence; "create" will not match as a slug because route order wins.
    Route::get('/admin/ric/entities/{type}/{slug}', [RicEntityController::class, 'showEntity'])->name('ric.entities.show');
    Route::get('/admin/ric/entities/{type}/{slug}/edit', [RicEntityController::class, 'editEntity'])->middleware(['admin', 'acl:update'])->name('ric.entities.edit');
    Route::put('/admin/ric/entities/{type}/{slug}', [RicEntityController::class, 'updateEntityForm'])->middleware(['admin', 'acl:update'])->name('ric.entities.update-form'); // #1392
    Route::delete('/admin/ric/entities/{type}/{slug}', [RicEntityController::class, 'destroyEntityForm'])->middleware(['admin', 'acl:delete'])->name('ric.entities.destroy-form'); // #1392

    // Global relations browse (G8)
    Route::get('/admin/ric/relations', [RicEntityController::class, 'browseRelations'])->middleware('admin')->name('ric.relations.browse');

    // ============================================================
    // Occupation (rico:OccupationType) CRUD (issue #660 Phase 1) - role/profession
    // held by an actor over a time-span (ISAAR(CPF) 5.2.6).
    // ============================================================
    Route::get('/admin/ric/occupations', [RicOccupationController::class, 'index'])
        ->middleware(['auth', 'admin'])
        ->name('ric.occupations.index');
    Route::get('/admin/ric/occupations/create', [RicOccupationController::class, 'create'])
        ->middleware(['auth', 'admin'])
        ->name('ric.occupations.create');
    Route::post('/admin/ric/occupations', [RicOccupationController::class, 'store'])
        ->middleware('acl:create')
        ->name('ric.occupations.store');
    Route::get('/admin/ric/occupations/{id}/edit', [RicOccupationController::class, 'edit'])
        ->where('id', '[0-9]+')
        ->middleware(['auth', 'admin'])
        ->name('ric.occupations.edit');
    Route::put('/admin/ric/occupations/{id}', [RicOccupationController::class, 'update'])
        ->where('id', '[0-9]+')
        ->middleware('acl:update')
        ->name('ric.occupations.update');
    Route::delete('/admin/ric/occupations/{id}', [RicOccupationController::class, 'destroy'])
        ->where('id', '[0-9]+')
        ->middleware('acl:delete')
        ->name('ric.occupations.destroy');

    // Capture workflow moved to https://capture.openric.org - the neutral
    // browser-only client. Old URL preserved as a 302 for any bookmarks/links.
    Route::get('/ric-capture', function () {
        return redirect('https://capture.openric.org/', 302);
    })->name('ric.capture.studio');
});

// Linked-data IRI resolver. OpenRiC emits @id values shaped as
// https://host/{instance}/{type}/{key} (see RicController::buildRecordUri).
// Those IRIs are stable SPARQL subject identifiers but were not HTTP-routable.
// This route content-negotiates Accept and 303-redirects to either the
// JSON-LD API endpoint (machine clients) or the public slug page (browsers).
Route::get('/{instance}/{type}/{key}', function (string $instance, string $type, string $key) {
    $accept  = (string) request()->header('Accept', '');
    $wantsLd = request()->wantsJson()
        || str_contains($accept, 'ld+json')
        || str_contains($accept, 'application/json')
        || str_contains($accept, 'rdf+xml')
        || str_contains($accept, 'turtle');

    $apiMap = [
        'record' => 'records', 'recordset' => 'records', 'recordpart' => 'records', 'informationobject' => 'records',
        'agent' => 'agents', 'actor' => 'agents', 'person' => 'agents',
        'corporatebody' => 'agents', 'family' => 'agents',
        'repository' => 'repositories',
        'function' => 'functions',
        'place' => 'places',
        'activity' => 'activities',
        'rule' => 'rules',
        'instantiation' => 'instantiations',
        'term' => 'terms',
        'date' => 'dates',
        'findingaid' => 'records',
    ];
    $type = strtolower($type);
    $apiType = $apiMap[$type] ?? null;
    if (!$apiType) {
        abort(404);
    }

    // Terms and dates have no RiC API endpoint: machine clients get their graph,
    // browsers the term page or the page of the record the date belongs to.
    if ($apiType === 'terms' || $apiType === 'dates') {
        abort_unless(ctype_digit($key), 404);
        if ($wantsLd) {
            $uri = rtrim((string) config('ric.base_uri'), '/') . '/' . $type . '/' . $key;
            return redirect('/api/ric/v1/graph?uri=' . rawurlencode($uri), 303, ['Vary' => 'Accept']);
        }
        $objectId = $apiType === 'dates'
            ? \DB::table('event')->where('id', (int) $key)->value('object_id')
            : (int) $key;
        $slug = $objectId ? \DB::table('slug')->where('object_id', $objectId)->value('slug') : null;
        abort_unless($slug, 404);
        return redirect(($apiType === 'terms' ? '/term/' : '/') . $slug, 303, ['Vary' => 'Accept']);
    }

    // A finding aid opens as the record it describes.
    if ($type === 'findingaid') {
        abort_unless(ctype_digit($key), 404);
        $key = (string) (\DB::table('finding_aid')->where('id', (int) $key)->value('information_object_id') ?? abort(404));
    }

    $slugTypes = ['records', 'agents', 'repositories'];
    if (ctype_digit($key) && in_array($apiType, $slugTypes, true)) {
        $resolvedSlug = \DB::table('slug')->where('object_id', (int) $key)->value('slug');
        if ($resolvedSlug) {
            $key = $resolvedSlug;
        }
    }

    $headers = ['Vary' => 'Accept'];

    if ($wantsLd) {
        return redirect('/api/ric/v1/' . $apiType . '/' . $key, 303, $headers);
    }

    if ($apiType === 'records' || $apiType === 'agents') {
        return redirect('/' . $key, 303, $headers);
    }
    if ($apiType === 'repositories') {
        return redirect('/repository/' . $key, 303, $headers);
    }

    // The entity page is /admin/ric/entities/{plural type}/{slug} (ric.entities.show),
    // while the JSON-LD API above takes the numeric id for these types;
    // the singular type and numeric id sent here before 16 Dec 2026 404ed for everyone.
    if (ctype_digit($key)) {
        $key = \DB::table('slug')->where('object_id', (int) $key)->value('slug') ?? $key;
    }
    return redirect('/admin/ric/entities/' . $apiType . '/' . $key, 303, $headers);
})->where('instance', '(?!statistics(?![a-z0-9_-]))[a-z0-9_-]+') // /statistics/repository/{id} is the statistics page, not an IRI
  ->where('type', 'record|recordset|recordpart|informationobject|agent|actor|person|corporatebody|family|repository|function|place|activity|rule|instantiation|term|date|findingaid')
  ->where('key', '[A-Za-z0-9_-]+')
  ->name('openric.id-resolver');

// heratio#1848: mandates linked to an authority record or a function.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/{type}/{slug}/mandates', [\AhgRic\Controllers\MandateController::class, 'index'])->name('mandates.index')->where('type', 'actor|function');
    Route::post('/{type}/{slug}/mandates', [\AhgRic\Controllers\MandateController::class, 'store'])->name('mandates.store')->where('type', 'actor|function')->middleware('acl:update');
    Route::delete('/{type}/{slug}/mandates/{link}', [\AhgRic\Controllers\MandateController::class, 'destroy'])->name('mandates.destroy')->where(['type' => 'actor|function', 'link' => '[0-9]+'])->middleware('acl:update');
});
