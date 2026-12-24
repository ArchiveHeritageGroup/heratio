<?php

use AhgExhibition\Controllers\ExhibitionController;
use AhgExhibition\Controllers\ExhibitionEventController;
use AhgExhibition\Controllers\ExhibitionSpaceController;
use AhgExhibition\Controllers\ExhibitionSpaceAnalyticsController;
use AhgExhibition\Controllers\ExhibitionSpacePlacementController;
use AhgExhibition\Controllers\ExhibitionSpacePlanController;
use AhgExhibition\Controllers\ExhibitionSpaceSurfaceController;
use AhgExhibition\Controllers\ExhibitionSpaceVisitorController;
use AhgExhibition\Controllers\GenerativeController;
use AhgExhibition\Controllers\ReconstructionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('exhibition')->group(function () {
    Route::get('/', [ExhibitionController::class, 'index'])->name('exhibition.index');
    Route::get('/dashboard', [ExhibitionController::class, 'dashboard'])->name('exhibition.dashboard');
});

// Dashboard URL alias under /museum/exhibitions (matches reports dashboard link)
Route::middleware('auth')->group(function () {
    Route::get('/museum/exhibitions', [ExhibitionController::class, 'index'])->name('museum.exhibitions');
});

Route::middleware('auth')->prefix('exhibition')->group(function () {
    Route::match(['get', 'post'], '/add', [ExhibitionController::class, 'add'])->name('exhibition.add')->middleware('acl:create'); // whole match route gated (GET form + POST mutation share the route)
    Route::match(['get', 'post'], '/{id}/edit', [ExhibitionController::class, 'edit'])->name('exhibition.edit')->middleware('acl:update'); // whole match route gated (GET form + POST mutation share the route)
    Route::get('/{id}/objects', [ExhibitionController::class, 'objects'])->name('exhibition.objects');
    Route::get('/{id}/object-list', [ExhibitionController::class, 'objectList'])->name('exhibition.objectList');
    Route::get('/{id}/object-list/csv', [ExhibitionController::class, 'objectListCsv'])->name('exhibition.objectListCsv');
    Route::get('/{id}/storylines', [ExhibitionController::class, 'storylines'])->name('exhibition.storylines');
    Route::get('/{exhibitionId}/storyline/{storylineId}', [ExhibitionController::class, 'storyline'])->name('exhibition.storyline');
    // #1481: the Add Stop form posted to the GET route above and raised a 405.
    Route::post('/{exhibitionId}/storyline/{storylineId}/stops', [ExhibitionController::class, 'storeStorylineStop'])
        ->name('exhibition.storyline.stops.store')->middleware('acl:create')->whereNumber(['exhibitionId', 'storylineId']);
    Route::get('/{id}/sections', [ExhibitionController::class, 'sections'])->name('exhibition.sections');
    Route::get('/{id}/events', [ExhibitionController::class, 'events'])->name('exhibition.events');
    Route::get('/{id}/checklists', [ExhibitionController::class, 'checklists'])->name('exhibition.checklists');

    // Sub-page writes: the add forms on these pages posted to the GET routes
    // above and raised a 405; edit, remove, reorder and complete had no route.
    Route::get('/{id}/objects/search', [ExhibitionController::class, 'searchObjects'])->name('exhibition.objects.search')->whereNumber('id');
    Route::post('/{id}/objects', [ExhibitionController::class, 'storeObject'])->name('exhibition.objects.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/objects/reorder', [ExhibitionController::class, 'reorderObjects'])->name('exhibition.objects.reorder')->middleware('acl:update')->whereNumber('id');
    Route::post('/{id}/objects/{objectId}', [ExhibitionController::class, 'updateObject'])->name('exhibition.objects.update')->middleware('acl:update')->whereNumber(['id', 'objectId']);
    Route::post('/{id}/objects/{objectId}/remove', [ExhibitionController::class, 'removeObject'])->name('exhibition.objects.remove')->middleware('acl:delete')->whereNumber(['id', 'objectId']);

    Route::post('/{id}/sections', [ExhibitionController::class, 'storeSection'])->name('exhibition.sections.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/sections/reorder', [ExhibitionController::class, 'reorderSections'])->name('exhibition.sections.reorder')->middleware('acl:update')->whereNumber('id');
    Route::post('/{id}/sections/{sectionId}', [ExhibitionController::class, 'updateSection'])->name('exhibition.sections.update')->middleware('acl:update')->whereNumber(['id', 'sectionId']);
    Route::post('/{id}/sections/{sectionId}/delete', [ExhibitionController::class, 'deleteSection'])->name('exhibition.sections.delete')->middleware('acl:delete')->whereNumber(['id', 'sectionId']);

    Route::post('/{id}/storylines', [ExhibitionController::class, 'storeStoryline'])->name('exhibition.storylines.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/storylines/{storylineId}', [ExhibitionController::class, 'updateStoryline'])->name('exhibition.storylines.update')->middleware('acl:update')->whereNumber(['id', 'storylineId']);
    Route::post('/{id}/storylines/{storylineId}/delete', [ExhibitionController::class, 'deleteStoryline'])->name('exhibition.storylines.delete')->middleware('acl:delete')->whereNumber(['id', 'storylineId']);
    Route::post('/{exhibitionId}/storyline/{storylineId}/stops/{stopId}', [ExhibitionController::class, 'updateStorylineStop'])
        ->name('exhibition.storyline.stops.update')->middleware('acl:update')->whereNumber(['exhibitionId', 'storylineId', 'stopId']);
    Route::post('/{exhibitionId}/storyline/{storylineId}/stops/{stopId}/delete', [ExhibitionController::class, 'deleteStorylineStop'])
        ->name('exhibition.storyline.stops.delete')->middleware('acl:delete')->whereNumber(['exhibitionId', 'storylineId', 'stopId']);

    Route::post('/{id}/events', [ExhibitionController::class, 'storeEvent'])->name('exhibition.events.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/events/{eventId}', [ExhibitionController::class, 'updateEvent'])->name('exhibition.events.update')->middleware('acl:update')->whereNumber(['id', 'eventId']);
    Route::post('/{id}/events/{eventId}/delete', [ExhibitionController::class, 'deleteEvent'])->name('exhibition.events.delete')->middleware('acl:delete')->whereNumber(['id', 'eventId']);

    Route::post('/{id}/checklists', [ExhibitionController::class, 'storeChecklist'])->name('exhibition.checklists.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/checklists/{checklistId}/items', [ExhibitionController::class, 'storeChecklistItem'])->name('exhibition.checklists.items.store')->middleware('acl:create')->whereNumber(['id', 'checklistId']);
    Route::post('/{id}/checklists/items/{itemId}/complete', [ExhibitionController::class, 'completeChecklistItem'])->name('exhibition.checklists.items.complete')->middleware('acl:update')->whereNumber(['id', 'itemId']);
    Route::post('/{id}/transition', [ExhibitionController::class, 'transition'])->name('exhibition.transition')->middleware('acl:update')->whereNumber('id');
    Route::post('/{id}/media', [ExhibitionController::class, 'storeMedia'])->name('exhibition.media.store')->middleware('acl:create')->whereNumber('id');
    Route::post('/{id}/media/{mediaId}/delete', [ExhibitionController::class, 'deleteMedia'])->name('exhibition.media.delete')->middleware('acl:delete')->whereNumber(['id', 'mediaId']);
    Route::get('/{id}/media/{mediaId}/file', [ExhibitionController::class, 'mediaFile'])->name('exhibition.media.file')->whereNumber(['id', 'mediaId']);
    Route::get('/venues', [\AhgExhibition\Controllers\ExhibitionVenueController::class, 'index'])->name('exhibition.venues');
    Route::post('/venues', [\AhgExhibition\Controllers\ExhibitionVenueController::class, 'store'])->name('exhibition.venues.store')->middleware('acl:create');
    Route::post('/venues/{venueId}', [\AhgExhibition\Controllers\ExhibitionVenueController::class, 'update'])->name('exhibition.venues.update')->middleware('acl:update')->whereNumber('venueId');
    Route::post('/{id}/delete', [ExhibitionController::class, 'destroy'])->name('exhibition.destroy')->middleware('acl:delete')->whereNumber('id');
    Route::get('/{id}', [ExhibitionController::class, 'show'])->name('exhibition.show');
});

// heratio#146 - exhibition space (front-of-house space allocation, sibling of strongroom)
Route::get('/exhibition-space/browse', [ExhibitionSpaceController::class, 'browse'])->name('exhibition-space.browse');

// heratio#1217 - building-scale twin, first slice: read-only 2D top-down wayfinding
// floor plan + "take me to X" object directory (deep-links into the walkthrough).
// Public, multi-segment so it stays clear of the single-segment /{slug} catch-all.
Route::get('/exhibition-space/{slug}/wayfinding', [ExhibitionSpaceController::class, 'wayfinding'])->name('exhibition-space.wayfinding');
// Printable / PDF-ready exhibition catalogue (the classic museum deliverable).
// Public, read-only, multi-segment so it stays clear of the single-segment /{slug} catch-all.
Route::get('/exhibition-space/{slug}/catalogue', [ExhibitionSpaceController::class, 'catalogue'])->name('exhibition-space.catalogue');

Route::middleware('auth')->group(function () {
    // Staff pages: the builder, building plan, analytics and forecast show unpublished
    // layout, visitor figures and conservation data, so they need edit rights.
    Route::get('/exhibition-space/{slug}/builder', [ExhibitionSpaceController::class, 'builder'])->name('exhibition-space.builder')->middleware('acl:update');
    Route::get('/exhibition-space/{slug}/plan', [ExhibitionSpaceController::class, 'plan'])->name('exhibition-space.plan')->middleware('acl:update');
    Route::get('/exhibition-space/{slug}/forecast', [ExhibitionSpaceAnalyticsController::class, 'forecast'])->name('exhibition-space.forecast')->middleware('acl:update');
    Route::get('/exhibition-space/{slug}/analytics', [ExhibitionSpaceAnalyticsController::class, 'analytics'])->name('exhibition-space.analytics')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/annotation/{id}/delete', [ExhibitionSpaceVisitorController::class, 'annotationDeleteAjax'])->name('exhibition-space.annotation.delete')->middleware('acl:update')->whereNumber('id');
    // heratio#1186 - generative exhibitions: theme -> AI-curated draft (rooms + objects + labels)
    Route::get('/exhibition-space/generate', [GenerativeController::class, 'index'])->name('exhibition-space.generate');
    Route::post('/exhibition-space/generate/suggest', [GenerativeController::class, 'suggestAjax'])->name('exhibition-space.generate.suggest')->middleware('acl:create');
    Route::post('/exhibition-space/generate/build', [GenerativeController::class, 'buildAjax'])->name('exhibition-space.generate.build')->middleware('acl:create');
    // heratio#1186 - the one-shot theme curator has been RETIRED in favour of the canonical
    // two-step flow (GenerativeController + GenerativeExhibitionService: draft -> review -> build,
    // multi-room, era-aware). The two legacy URIs are kept (same name/URI/verb/middleware) but
    // REPOINTED to the canonical designer so any existing UI link (e.g. the orphaned
    // theme-exhibition.blade.php form) keeps resolving and now lands on the better flow.
    Route::get('/exhibition-space/generate/theme', [GenerativeController::class, 'index'])->name('exhibition-space.generate.theme');

    Route::get('/exhibition-space/add', [ExhibitionSpaceController::class, 'create'])->name('exhibition-space.create');
    Route::post('/exhibition-space/add', [ExhibitionSpaceController::class, 'store'])->name('exhibition-space.store')->middleware('acl:create');
    Route::get('/exhibition-space/{slug}/edit', [ExhibitionSpaceController::class, 'edit'])->name('exhibition-space.edit')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/edit', [ExhibitionSpaceController::class, 'update'])->name('exhibition-space.update')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/place', [ExhibitionSpacePlacementController::class, 'placePlacement'])->name('exhibition-space.place')->middleware('acl:update');
    // heratio#1277 federated twin: borrow a peer institution's object into this space (read-only)
    Route::post('/exhibition-space/{slug}/peer-scene', [ExhibitionSpaceController::class, 'peerScene'])->name('exhibition-space.peer-scene')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/place-remote', [ExhibitionSpaceController::class, 'placeRemote'])->name('exhibition-space.place-remote')->middleware('acl:update');
    // heratio#1195 - publish this space into the RiC graph as a rico:Activity
    Route::post('/exhibition-space/{slug}/sync-ric', [ExhibitionSpaceController::class, 'syncRic'])->name('exhibition-space.sync-ric')->middleware('acl:update');
    Route::post('/exhibition-space/placement/{placementId}/remove', [ExhibitionSpacePlacementController::class, 'removePlacement'])->name('exhibition-space.placement.remove')->middleware('acl:update')->whereNumber('placementId');

    // heratio#1138 - digital twin builder + #1143 plan editor: GET views are public (see above);
    // all save/edit/delete actions below stay auth+acl gated.
    Route::post('/exhibition-space/{slug}/plan/save', [ExhibitionSpacePlanController::class, 'savePlanAjax'])->name('exhibition-space.plan.save')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/doors', [ExhibitionSpacePlanController::class, 'saveDoorsAjax'])->name('exhibition-space.plan.doors')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/shape', [ExhibitionSpacePlanController::class, 'saveShapeAjax'])->name('exhibition-space.plan.shape')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/windows', [ExhibitionSpacePlanController::class, 'saveWindowsAjax'])->name('exhibition-space.plan.windows')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/add-room', [ExhibitionSpacePlanController::class, 'addRoomAjax'])->name('exhibition-space.plan.add-room')->middleware('acl:create');
    Route::post('/exhibition-space/{slug}/plan/group', [ExhibitionSpacePlanController::class, 'savePlanGroupAjax'])->name('exhibition-space.plan.group')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/stairs', [ExhibitionSpacePlanController::class, 'savePlanStairsAjax'])->name('exhibition-space.plan.stairs')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/room-floor', [ExhibitionSpacePlanController::class, 'savePlanRoomFloorAjax'])->name('exhibition-space.plan.room-floor')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/room-lock', [ExhibitionSpacePlanController::class, 'savePlanRoomLockAjax'])->name('exhibition-space.plan.room-lock')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/delete-room', [ExhibitionSpacePlanController::class, 'deleteRoomAjax'])->name('exhibition-space.plan.delete-room')->middleware('acl:update');
    // authored audio guided tour (curator saves route + narration)
    Route::post('/exhibition-space/{slug}/guided-tour', [ExhibitionSpaceVisitorController::class, 'saveGuidedTourAjax'])->name('exhibition-space.guided-tour')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/tour-audio', [ExhibitionSpaceVisitorController::class, 'uploadTourAudio'])->name('exhibition-space.tour-audio')->middleware('acl:update');
    // heratio#1146 - live data link
    Route::post('/exhibition-space/{slug}/readings', [ExhibitionSpaceAnalyticsController::class, 'recordReadingsAjax'])->name('exhibition-space.readings')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/readings/simulate', [ExhibitionSpaceAnalyticsController::class, 'simulateReadingsAjax'])->name('exhibition-space.readings.simulate')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/sensor/regenerate', [ExhibitionSpaceAnalyticsController::class, 'regenerateSensorTokenAjax'])->name('exhibition-space.sensor.regenerate')->middleware('acl:update');   // #1188
    // heratio#1149 - precompute AI recommendations (admin)
    Route::post('/exhibition-space/{slug}/recommend/generate', [ExhibitionSpaceVisitorController::class, 'generateRecommendationsAjax'])->name('exhibition-space.recommend.generate')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/image-rect', [ExhibitionSpacePlanController::class, 'planImageRectAjax'])->name('exhibition-space.plan.image-rect')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/corridor-add', [ExhibitionSpacePlanController::class, 'corridorAddAjax'])->name('exhibition-space.plan.corridor-add')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/corridor-move', [ExhibitionSpacePlanController::class, 'corridorMoveAjax'])->name('exhibition-space.plan.corridor-move')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/corridor-remove', [ExhibitionSpacePlanController::class, 'corridorRemoveAjax'])->name('exhibition-space.plan.corridor-remove')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/image', [ExhibitionSpacePlanController::class, 'uploadBuildingPlan'])->name('exhibition-space.plan.image')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/plan/image-clear', [ExhibitionSpacePlanController::class, 'clearBuildingPlan'])->name('exhibition-space.plan.image-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/layout', [ExhibitionSpacePlacementController::class, 'saveLayout'])->name('exhibition-space.builder.layout')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/place', [ExhibitionSpacePlacementController::class, 'placeAjax'])->name('exhibition-space.builder.place')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/remove', [ExhibitionSpacePlacementController::class, 'removeAjax'])->name('exhibition-space.builder.remove')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/size', [ExhibitionSpacePlacementController::class, 'updateSizeAjax'])->name('exhibition-space.builder.size')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/tilt', [ExhibitionSpacePlacementController::class, 'updateTiltAjax'])->name('exhibition-space.builder.tilt')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/spotlight', [ExhibitionSpacePlacementController::class, 'updateSpotlightAjax'])->name('exhibition-space.builder.spotlight')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/display-case', [ExhibitionSpacePlacementController::class, 'updateDisplayCaseAjax'])->name('exhibition-space.builder.display-case')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/on-floor', [ExhibitionSpacePlacementController::class, 'updateOnFloorAjax'])->name('exhibition-space.builder.on-floor')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/on-surface', [ExhibitionSpacePlacementController::class, 'updateOnSurfaceAjax'])->name('exhibition-space.builder.on-surface')->middleware('acl:update');   // #1793
    Route::post('/exhibition-space/{slug}/builder/surface-y', [ExhibitionSpacePlacementController::class, 'updateSurfaceYAjax'])->name('exhibition-space.builder.surface-y')->middleware('acl:update');   // #1793 sits in a case
    Route::post('/exhibition-space/{slug}/builder/stack', [ExhibitionSpacePlacementController::class, 'updateStackAjax'])->name('exhibition-space.builder.stack')->middleware('acl:update');   // #1793
    Route::post('/exhibition-space/{slug}/builder/lay-flat', [ExhibitionSpacePlacementController::class, 'updateLayFlatAjax'])->name('exhibition-space.builder.lay-flat')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/view-spot', [ExhibitionSpacePlacementController::class, 'updatePlacementViewAjax'])->name('exhibition-space.builder.view-spot')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/zorder', [ExhibitionSpacePlacementController::class, 'updateZOrderAjax'])->name('exhibition-space.builder.zorder')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-add', [ExhibitionSpacePlacementController::class, 'furnitureAddAjax'])->name('exhibition-space.builder.furniture-add')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-move', [ExhibitionSpacePlacementController::class, 'furnitureMoveAjax'])->name('exhibition-space.builder.furniture-move')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-remove', [ExhibitionSpacePlacementController::class, 'furnitureRemoveAjax'])->name('exhibition-space.builder.furniture-remove')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-poles', [ExhibitionSpacePlacementController::class, 'furniturePolesAjax'])->name('exhibition-space.builder.furniture-poles')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-asset-upload', [ExhibitionSpacePlacementController::class, 'uploadFurnitureAsset'])->name('exhibition-space.builder.furniture-asset-upload')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/furniture-asset-delete', [ExhibitionSpacePlacementController::class, 'deleteFurnitureAssetAjax'])->name('exhibition-space.builder.furniture-asset-delete')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/walls', [ExhibitionSpacePlanController::class, 'saveWallsAjax'])->name('exhibition-space.builder.walls')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall', [ExhibitionSpacePlanController::class, 'updateWallAjax'])->name('exhibition-space.builder.wall')->middleware('acl:update');
    Route::get('/exhibition-space/{slug}/builder/placements', [ExhibitionSpacePlacementController::class, 'placementsJson'])->name('exhibition-space.builder.placements')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-place', [ExhibitionSpacePlacementController::class, 'placeWallAjax'])->name('exhibition-space.builder.wall-place')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-pos', [ExhibitionSpacePlacementController::class, 'updateWallPosAjax'])->name('exhibition-space.builder.wall-pos')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/floorplan', [ExhibitionSpaceSurfaceController::class, 'uploadFloorplan'])->name('exhibition-space.builder.floorplan')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/ceiling', [ExhibitionSpaceSurfaceController::class, 'uploadCeiling'])->name('exhibition-space.builder.ceiling')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/ceiling-clear', [ExhibitionSpaceSurfaceController::class, 'clearCeiling'])->name('exhibition-space.builder.ceiling-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-image', [ExhibitionSpaceSurfaceController::class, 'uploadWallImage'])->name('exhibition-space.builder.wall-image')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-image-clear', [ExhibitionSpaceSurfaceController::class, 'clearWallImage'])->name('exhibition-space.builder.wall-image-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/floor-image', [ExhibitionSpaceSurfaceController::class, 'uploadFloorImage'])->name('exhibition-space.builder.floor-image')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/floor-image-clear', [ExhibitionSpaceSurfaceController::class, 'clearFloorImage'])->name('exhibition-space.builder.floor-image-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/floor-grout', [ExhibitionSpaceSurfaceController::class, 'setFloorGroutAjax'])->name('exhibition-space.builder.floor-grout')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/scan-shell', [ExhibitionSpaceSurfaceController::class, 'uploadScanShell'])->name('exhibition-space.builder.scan-shell')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/scan-shell-clear', [ExhibitionSpaceSurfaceController::class, 'clearScanShell'])->name('exhibition-space.builder.scan-shell-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/scan-meta', [ExhibitionSpaceSurfaceController::class, 'setScanMetaAjax'])->name('exhibition-space.builder.scan-meta')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-color', [ExhibitionSpaceSurfaceController::class, 'saveWallColor'])->name('exhibition-space.builder.wall-color')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/wall-color-clear', [ExhibitionSpaceSurfaceController::class, 'clearWallColor'])->name('exhibition-space.builder.wall-color-clear')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/room-dims', [ExhibitionSpacePlanController::class, 'roomDimsAjax'])->name('exhibition-space.builder.room-dims')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/builder/walkthrough-path', [ExhibitionSpaceVisitorController::class, 'saveWalkthroughPath'])->name('exhibition-space.builder.walkthrough-path')->middleware('acl:update');

    // heratio#1192 - live virtual openings: admin schedule + manage (multi-segment URLs
    // so they never collide with the single-segment /exhibition-space/{slug} catch-all).
    Route::get('/exhibition-space/{slug}/openings', [ExhibitionEventController::class, 'index'])->name('exhibition-space.openings')->middleware('acl:update');
    Route::post('/exhibition-space/{slug}/openings', [ExhibitionEventController::class, 'store'])->name('exhibition-space.openings.store')->middleware('acl:create');
    Route::post('/exhibition-space/{slug}/openings/{eventId}/status', [ExhibitionEventController::class, 'updateStatus'])->name('exhibition-space.openings.status')->middleware('acl:update')->whereNumber('eventId');
    Route::post('/exhibition-space/{slug}/openings/{eventId}/delete', [ExhibitionEventController::class, 'destroy'])->name('exhibition-space.openings.delete')->middleware('acl:delete')->whereNumber('eventId');
    // heratio#1192 slice 2b - settle a pending paid ticket (admin "mark as paid")
    Route::post('/exhibition-space/{slug}/openings/{eventId}/rsvp/{rsvpId}/mark-paid', [ExhibitionEventController::class, 'markPaid'])->name('exhibition-space.openings.mark-paid')->middleware('acl:update')->whereNumber('eventId')->whereNumber('rsvpId');

    // heratio#1206 - "walk through what no longer exists": curator links a catalogue
    // record (a lost / destroyed place) to a walkable reconstruction space. Multi-segment
    // URLs so they stay clear of the single-segment /exhibition-space/{slug} catch-all.
    Route::get('/exhibition-space/reconstructions/manage', [ReconstructionController::class, 'manage'])->name('exhibition-space.reconstructions.manage');
    Route::post('/exhibition-space/reconstructions/manage', [ReconstructionController::class, 'store'])->name('exhibition-space.reconstructions.store')->middleware('acl:create');
    Route::post('/exhibition-space/reconstructions/{id}/delete', [ReconstructionController::class, 'destroy'])->name('exhibition-space.reconstructions.delete')->middleware('acl:delete')->whereNumber('id');

    // heratio#1219 - rebuild-stage CRUD + montage style for a reconstruction.
    // Multi-segment, ACL-gated like the manage actions above. Numeric ids only.
    Route::post('/admin/reconstructions/{id}/stages', [ReconstructionController::class, 'addStage'])->name('exhibition-space.reconstructions.stages.add')->middleware('acl:create')->whereNumber('id');
    Route::match(['put', 'patch'], '/admin/reconstructions/{id}/stages/{stageId}', [ReconstructionController::class, 'updateStage'])->name('exhibition-space.reconstructions.stages.update')->middleware('acl:update')->whereNumber('id')->whereNumber('stageId');
    Route::delete('/admin/reconstructions/{id}/stages/{stageId}', [ReconstructionController::class, 'deleteStage'])->name('exhibition-space.reconstructions.stages.delete')->middleware('acl:delete')->whereNumber('id')->whereNumber('stageId');
    Route::post('/admin/reconstructions/{id}/stages/reorder', [ReconstructionController::class, 'reorderStages'])->name('exhibition-space.reconstructions.stages.reorder')->middleware('acl:update')->whereNumber('id');
    Route::post('/admin/reconstructions/{id}/style', [ReconstructionController::class, 'setStyle'])->name('exhibition-space.reconstructions.style')->middleware('acl:update')->whereNumber('id');

    // heratio#1206 - optional AI "evidence layer" annotator. annotate = AI suggestion
    // (AJAX, read-only, acl:read); metadata = persist the curator-confirmed JSON.
    Route::post('/admin/reconstructions/{id}/stages/{stageId}/annotate', [ReconstructionController::class, 'annotateStage'])->name('exhibition-space.reconstructions.stages.annotate')->middleware('acl:read')->whereNumber('id')->whereNumber('stageId');
    Route::post('/admin/reconstructions/{id}/stages/{stageId}/metadata', [ReconstructionController::class, 'saveStageMetadata'])->name('exhibition-space.reconstructions.stages.metadata')->middleware('acl:update')->whereNumber('id')->whereNumber('stageId');
});

// heratio#1192 - live virtual openings: PUBLIC tokenised event page + RSVP (no login;
// the walkthrough it links into is itself public). Multi-segment, so clear of the slug catch-all.
Route::get('/exhibition-space/opening/{token}', [ExhibitionEventController::class, 'publicShow'])->name('exhibition-space.opening-public')->where('token', '[a-z0-9]+');
Route::post('/exhibition-space/opening/{token}/rsvp', [ExhibitionEventController::class, 'rsvp'])->name('exhibition-space.opening-rsvp')->where('token', '[a-z0-9]+');
// heratio#1192 slice 2a - ticket-gated join: validates the ticket + join window, pins the
// attendee in session, redirects into the walkthrough as a live co-present visitor.
// The join itself is a POST (it pins the attendee in the session); the old GET
// link only reopens the opening page with the ticket.
Route::get('/exhibition-space/opening/{token}/join', [ExhibitionEventController::class, 'joinLink'])->name('exhibition-space.opening-join')->where('token', '[a-z0-9]+');
Route::post('/exhibition-space/opening/{token}/join', [ExhibitionEventController::class, 'join'])->name('exhibition-space.opening-join.post')->where('token', '[a-z0-9]+');

// heratio#1138 - digital twin: 2.5D pannable walkthrough (Phase 2, visitor-facing/public)
Route::get('/exhibition-space/{slug}/walkthrough', [ExhibitionSpaceVisitorController::class, 'walkthrough'])->name('exhibition-space.walkthrough');
// Book reader: page images of a placed scrapbook or album, for turning its pages in the walkthrough
Route::get('/exhibition-space/{slug}/book/{placement}', [ExhibitionSpaceVisitorController::class, 'bookPages'])->name('exhibition-space.book')->where('placement', '[0-9]+');
// heratio#1191 - on-site AR companion (first slice): mobile-first phone page opened in the
// gallery via QR; twin-sourced object cards + room AI docent. Geo/marker AR anchoring is a later slice.
Route::get('/exhibition-space/{slug}/companion', [ExhibitionSpaceVisitorController::class, 'companion'])->name('exhibition-space.companion');
// heratio#1194 - accessible text + narration tour (keyboard / screen-reader alternative)
Route::get('/exhibition-space/{slug}/accessible-tour', [ExhibitionSpaceVisitorController::class, 'accessibleTour'])->name('exhibition-space.accessible-tour');
// heratio#1153 - WebGPU renderer spike (proof page; live walkthrough untouched)
Route::get('/exhibition-space/{slug}/walkthrough-webgpu', [ExhibitionSpaceVisitorController::class, 'walkthroughWebgpu'])->name('exhibition-space.walkthrough-webgpu');
// heratio#1153/#1193 - BETA ESM/r169 walkthrough with in-room Gaussian splats (live one untouched)
Route::get('/exhibition-space/{slug}/walkthrough-next', [ExhibitionSpaceVisitorController::class, 'walkthroughNext'])->name('exhibition-space.walkthrough-next');
// heratio#1149 - in-twin recommendations (public, read-only) for the walkthrough
Route::get('/exhibition-space/{slug}/recommend', [ExhibitionSpaceVisitorController::class, 'recommendAjax'])->name('exhibition-space.recommend');
// AI-describe an object with no metadata (walkthrough T=talk docent, public)
Route::get('/exhibition-space/object/{ioId}/describe', [ExhibitionSpaceVisitorController::class, 'describeObjectAjax'])->name('exhibition-space.describe')->whereNumber('ioId')->middleware('throttle:60,1');
// heratio#1185 - AI docent: grounded Q&A about an object (public, read-only)
Route::get('/exhibition-space/object/{ioId}/ask', [ExhibitionSpaceVisitorController::class, 'askObjectAjax'])->name('exhibition-space.ask')->whereNumber('ioId')->middleware('throttle:60,1');
// heratio#1185 - AI docent: grounded Q&A about the whole ROOM / exhibition + suggested questions (public, read-only)
Route::get('/exhibition-space/{slug}/ask-room', [ExhibitionSpaceVisitorController::class, 'askRoomAjax'])->name('exhibition-space.ask-room')->middleware('throttle:60,1');
Route::get('/exhibition-space/{slug}/room-questions', [ExhibitionSpaceVisitorController::class, 'roomQuestionsAjax'])->name('exhibition-space.room-questions');
// heratio#1185 - conversational (multi-turn) room docent; POST so the transcript fits the body
Route::post('/exhibition-space/{slug}/converse', [ExhibitionSpaceVisitorController::class, 'converseRoomAjax'])->name('exhibition-space.converse')->middleware('throttle:60,1');
Route::post('/exhibition-space/tts', [ExhibitionSpaceVisitorController::class, 'ttsAjax'])->name('exhibition-space.tts')->middleware('throttle:120,1');   // #1168 neural TTS via the gateway (public; walkthrough narration)
// heratio#1188 - IoT sensor/gateway ingest, authenticated by a per-space token (no session/CSRF)
Route::post('/exhibition-space/sensor/ingest', [ExhibitionSpaceAnalyticsController::class, 'sensorIngestAjax'])->name('exhibition-space.sensor.ingest')->middleware('throttle:120,1');
// heratio#1150 - multi-user presence (public; docent role gated server-side on auth)
Route::post('/exhibition-space/{slug}/presence/beat', [ExhibitionSpaceVisitorController::class, 'presenceBeatAjax'])->name('exhibition-space.presence.beat');
Route::post('/exhibition-space/{slug}/presence/leave', [ExhibitionSpaceVisitorController::class, 'presenceLeaveAjax'])->name('exhibition-space.presence.leave');
// heratio#1165 - wall graffiti / annotations (public, walkthrough)
Route::post('/exhibition-space/{slug}/annotation', [ExhibitionSpaceVisitorController::class, 'annotationAddAjax'])->name('exhibition-space.annotation')->middleware('throttle:20,1');
// heratio#1173 - visitor analytics event (public, walkthrough)
Route::post('/exhibition-space/{slug}/visit-event', [ExhibitionSpaceVisitorController::class, 'visitEventAjax'])->name('exhibition-space.visit-event');
// heratio#1151 - open-standard interoperability exports (public, read-only, CORS *)
Route::get('/exhibition-space/{slug}/manifest.json', [ExhibitionSpaceController::class, 'iiifManifest'])->name('exhibition-space.iiif');
Route::get('/exhibition-space/{slug}/scene.json', [ExhibitionSpaceController::class, 'sceneExport'])->name('exhibition-space.scene');
Route::get('/exhibition-space/{slug}/exhibition.jsonld', [ExhibitionSpaceController::class, 'exhibitionJsonLd'])->name('exhibition-space.jsonld');

// heratio#exhibitions-index - PUBLIC "Explore our exhibitions" landing: one page
// that lists every public exhibition space so a visitor can find them all (until
// now each space was only reachable by its own URL). A fixed literal single-segment
// path, registered ahead of the /{slug} IO catch-all below (same precedence trick
// as /reconstructions and /verify), so it binds before the catch-all ever sees it.
Route::get('/exhibitions', [ExhibitionSpaceController::class, 'index'])->name('exhibition-space.index');

// heratio#1192 deepened - PUBLIC "What's on": upcoming + live openings across every
// exhibition space, in start-time order, each linking to its existing tokenised
// opening page for details + RSVP. A fixed literal single-segment path, registered
// ahead of the /{slug} IO catch-all below (same precedence trick as /exhibitions
// and /reconstructions), so it binds before the catch-all ever sees it.
Route::get('/whats-on', [ExhibitionEventController::class, 'whatsOn'])->name('exhibition.whats-on');

// heratio#1206 - "walk through what no longer exists": PUBLIC gallery of every
// catalogue record (a lost / destroyed place) linked to a walkable reconstruction
// twin. A fixed literal path, registered ahead of the /{slug} catch-all below.
Route::get('/reconstructions', [ReconstructionController::class, 'gallery'])->name('exhibition-space.reconstructions');

// heratio#1219 - "reconstruction assembly montage": a lost structure rebuilding
// itself on screen before the visitor walks into its 3D twin. All public, all
// two-segment so the single-segment /{slug} IO catch-all never sees them.
// Precedence matters: the LITERAL /reconstructions/demo MUST be registered before
// the numeric /reconstructions/{id} player, and {id} is constrained to digits so a
// stray slug falls through to the catch-all rather than hitting the player.
Route::get('/reconstructions/demo', [ReconstructionController::class, 'demo'])->name('reconstruction.demo');
Route::get('/reconstructions/demo-asset/{file}', [ReconstructionController::class, 'demoAsset'])->name('reconstruction.demo.asset')->where('file', '[a-z0-9-]+');
Route::get('/reconstructions/stage/{id}/image', [ReconstructionController::class, 'stageImage'])->name('reconstruction.stage.image')->whereNumber('id');
Route::get('/reconstructions/{id}', [ReconstructionController::class, 'show'])->name('reconstruction.show')->whereNumber('id');

Route::middleware('admin')->group(function () {
    Route::get('/exhibition-space/{slug}/delete', [ExhibitionSpaceController::class, 'confirmDelete'])->name('exhibition-space.confirmDelete');
    Route::delete('/exhibition-space/{slug}/delete', [ExhibitionSpaceController::class, 'destroy'])->name('exhibition-space.destroy')->middleware('acl:delete');
});

Route::get('/exhibition-space/{slug}', [ExhibitionSpaceController::class, 'show'])
    ->name('exhibition-space.show')
    ->where('slug', '(?!browse|add|placement)[a-z0-9][a-z0-9-]*');
