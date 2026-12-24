<?php

use AhgInformationObjectManage\Controllers\InformationObjectController;
use AhgInformationObjectManage\Controllers\BulkEditController;
use AhgInformationObjectManage\Controllers\ExportController;
use AhgInformationObjectManage\Controllers\ImportController;
use AhgInformationObjectManage\Controllers\FindingAidController;
use AhgInformationObjectManage\Controllers\ProvenanceController;
use AhgInformationObjectManage\Controllers\ConditionController;
use AhgInformationObjectManage\Controllers\SpectrumController;
use AhgInformationObjectManage\Controllers\PreservationController;
use AhgInformationObjectManage\Controllers\AiController;
use AhgInformationObjectManage\Controllers\PrivacyController;
use AhgInformationObjectManage\Controllers\ExtendedRightsController;
use AhgInformationObjectManage\Controllers\DigitalObjectController;
use AhgInformationObjectManage\Controllers\ResearchController;
use AhgInformationObjectManage\Controllers\TreeviewController;
use AhgInformationObjectManage\Controllers\MediaController;
use AhgInformationObjectManage\Controllers\ModificationsController;
use AhgInformationObjectManage\Controllers\TreeViewPageController;
use AhgInformationObjectManage\Controllers\HierarchyDataController;
use AhgInformationObjectManage\Controllers\SlugController;
use AhgInformationObjectManage\Controllers\FindingAidActionsController;
use Illuminate\Support\Facades\Route;

// Media routes - read-only transcription/snippet views; each answers only a viewer who may open the file (DigitalObjectAccess)
Route::get('/media/transcription/{id}/vtt', [MediaController::class, 'transcriptionVtt'])->name('media.transcription.vtt')->where('id', '[0-9]+');
Route::get('/media/transcription/{id}/srt', [MediaController::class, 'transcriptionSrt'])->name('media.transcription.srt')->where('id', '[0-9]+');
Route::get('/media/transcription/{id}', [MediaController::class, 'transcriptionJson'])->name('media.transcription.json')->where('id', '[0-9]+');
Route::get('/media/snippets/{id}', [MediaController::class, 'snippetsList'])->name('media.snippets.list')->where('id', '[0-9]+');
// GET /media/snippets - list snippets by digital_object_id query param (legacy AtoM URL)
Route::get('/media/snippets', [MediaController::class, 'snippetsListByQuery'])->name('media.snippets.listByQuery');
Route::get('/media/export-snippet', [MediaController::class, 'exportSnippet'])->name('media.export-snippet');

// Media routes - mutating actions require auth + ACL
Route::middleware('auth')->group(function () {
    Route::delete('/media/transcription/{id}', [MediaController::class, 'transcriptionDelete'])->name('media.transcription.delete')->middleware('acl:delete')->where('id', '[0-9]+');
    Route::post('/media/extract/{id}', [MediaController::class, 'extract'])->name('media.extract')->middleware('acl:update')->where('id', '[0-9]+');
    Route::post('/media/transcribe/{id}', [MediaController::class, 'transcribe'])->name('media.transcribe')->middleware('acl:update')->where('id', '[0-9]+');
    Route::post('/media/snippets', [MediaController::class, 'snippetStore'])->name('media.snippets.store')->middleware('acl:create');
    Route::delete('/media/snippets/{id}', [MediaController::class, 'snippetDelete'])->name('media.snippets.delete')->middleware('acl:delete')->where('id', '[0-9]+');
});

Route::get('/informationobject/browse', [InformationObjectController::class, 'browse'])->name('informationobject.browse');
Route::get('/informationobject/autocomplete', [InformationObjectController::class, 'autocomplete'])->name('informationobject.autocomplete');
// #1425 dynamic-standard form: field accordion for a chosen standard (AJAX swap).
Route::get('/informationobject/standard-fields', [InformationObjectController::class, 'standardFields'])->name('informationobject.standard-fields');
Route::get('/informationobject/{slug}/print', [InformationObjectController::class, 'print'])->name('informationobject.print')->middleware('odrl:reproduce');

// #742 sitemap / hierarchy + slug helpers + audit-trail drill-down.
//
// These endpoints are PSIS-parity surface that previously had no Heratio
// equivalent. All are sibling controllers - none touch the locked
// show.blade.php render path. See controller class docblocks for the
// per-controller lock notes.

// 1. Filtered audit log for one IO (Bootstrap 5 + bi-* icons). Public read.
// Auth-only: the modifications page lists per-record edit history including
// editor username/email from ahg_audit_log - staff-facing, never anonymous.
Route::get('/informationobject/{slug}/modifications', [ModificationsController::class, 'index'])
    ->name('informationobject.modifications')
    ->middleware('auth');

// 2. Full-width jstree page. Public read (auth gates the move-by-drag JS).
Route::get('/informationobject/{slug}/tree-view', [TreeViewPageController::class, 'show'])
    ->name('informationobject.tree-view');

// 3 + 4. Tree-sync (re-fetch subtree) + tree-move (drag move). Auth-only.
Route::middleware('auth')->group(function () {
    Route::post('/informationobject/tree-sync/{id}', [TreeViewPageController::class, 'sync'])
        ->name('informationobject.tree-sync')
        ->where('id', '[0-9]+');
    // heratio#1582: one move for drag-and-drop and the keyboard "Move..." picker.
    Route::post('/informationobject/tree-move', [\AhgInformationObjectManage\Controllers\TreeMoveController::class, 'move'])
        ->middleware('acl:update')
        ->name('informationobject.tree-move');
    Route::get('/informationobject/tree-move/targets', [\AhgInformationObjectManage\Controllers\TreeMoveController::class, 'targets'])
        ->middleware('acl:update')
        ->name('informationobject.tree-move.targets');
    Route::get('/informationobject/tree-move/children/{id}', [\AhgInformationObjectManage\Controllers\TreeMoveController::class, 'children'])
        ->middleware('acl:update')
        ->name('informationobject.tree-move.children')
        ->where('id', '[0-9]+');

    // heratio#1581: grid editing of descriptions, one row saved at a time.
    Route::get('/informationobject/grid', [\AhgInformationObjectManage\Controllers\DescriptionGridController::class, 'index'])
        ->middleware('acl:update')
        ->name('informationobject.grid');
    Route::post('/informationobject/grid/save', [\AhgInformationObjectManage\Controllers\DescriptionGridController::class, 'save'])
        ->middleware('acl:update')
        ->name('informationobject.grid.save');
});

// 5. AJAX live slug preview. No auth - same as the existing identifier
//    generator endpoint pattern.
Route::get('/informationobject/slug-preview', [SlugController::class, 'preview'])
    ->name('informationobject.slug-preview');

// 6 + 7. Per-IO finding-aid upload/delete (id-keyed REST twin of the
//    existing slug-keyed form flow in FindingAidController). Auth + ACL.
Route::middleware('auth')->group(function () {
    Route::post('/informationobject/{id}/finding-aid', [FindingAidActionsController::class, 'upload'])
        ->middleware('acl:create')
        ->name('informationobject.finding-aid.upload')
        ->where('id', '[0-9]+');
    Route::delete('/informationobject/{id}/finding-aid', [FindingAidActionsController::class, 'destroy'])
        ->middleware('acl:delete')
        ->name('informationobject.finding-aid.destroy')
        ->where('id', '[0-9]+');
});

// 8. jstree feed for the full-width tree page (and any future jstree
//    consumer). Public read.
Route::get('/informationobject/browse/hierarchyData', [HierarchyDataController::class, 'data'])
    ->name('informationobject.browse.hierarchyData');

// Redacted asset - public on purpose (non-admin viewers must reach this).
// The controller does its own admin/non-admin gating: admins are served
// the original, non-admins get the cached/rendered redacted file.
// Cantaloupe's delegate asks this before serving an image, so a redacted
// file is never tiled to the public (GHSA-wpfv-ccw6-g9jg). Public on purpose:
// the caller is the image server, not a signed-in user.
Route::get('/privacy/iiif-check', [PrivacyController::class, 'iiifCheck'])->name('io.privacy.iiif-check');
// nginx auth_request gate for /uploads/: the static original of a redacted
// file is refused to anyone who cannot bypass redaction. See fileCheck().
Route::get('/privacy/file-check', [PrivacyController::class, 'fileCheck'])->name('io.privacy.file-check');
Route::get('/privacy/redacted-asset/{slug}/{do?}', [PrivacyController::class, 'redactedAsset'])->whereNumber('do')->name('io.privacy.redacted-asset');

// IO CRUD routes require auth + ACL
Route::middleware('auth')->group(function () {
    Route::post('/admin/fix-missing-slug', [InformationObjectController::class, 'fixMissingSlug'])->name('admin.fix-missing-slug')->middleware('admin');
    Route::get('/informationobject/add', [InformationObjectController::class, 'create'])->name('informationobject.create');
    Route::post('/informationobject/{slug}/duplicate', [InformationObjectController::class, 'duplicate'])->name('informationobject.duplicate')->middleware('acl:create');
    Route::post('/informationobject/store', [InformationObjectController::class, 'store'])->name('informationobject.store')->middleware('acl:create');
    Route::match(['get', 'post'], '/informationobject/{slug}/reports', [InformationObjectController::class, 'reports'])->name('informationobject.reports');
    Route::get('/informationobject/{slug}/reports/{type}', [InformationObjectController::class, 'generateReport'])->name('informationobject.generateReport');
    Route::get('/informationobject/{slug}/rename', [InformationObjectController::class, 'rename'])->name('informationobject.rename');
    Route::put('/informationobject/{slug}/rename', [InformationObjectController::class, 'renameUpdate'])->name('informationobject.renameUpdate')->middleware('acl:update');
    Route::get('/informationobject/{slug}/move', [InformationObjectController::class, 'move'])->name('informationobject.move');
    Route::post('/informationobject/{slug}/move', [InformationObjectController::class, 'moveStore'])->name('informationobject.move.store')->middleware('acl:update');
    Route::get('/informationobject/{slug}/inventory', [InformationObjectController::class, 'inventory'])->name('informationobject.inventory');
    // heratio#1776: the form shows the record in full, drafts included, so it
    // needs the same right as saving it.
    Route::get('/informationobject/{slug}/edit', [InformationObjectController::class, 'edit'])->name('informationobject.edit')->middleware('acl:update')->middleware('record.unlocked');
    Route::put('/informationobject/{slug}', [InformationObjectController::class, 'update'])->name('informationobject.update')->middleware('acl:update')->middleware('record.unlocked');
});

// heratio#1776: the delete permission decides, not membership of the admin
// area, so a repository-scoped account can delete inside its own repository.
// Editors and administrators hold delete globally; contributors still do not.
Route::middleware(['auth', 'acl:delete'])->group(function () {
    Route::get('/informationobject/{slug}/delete', [InformationObjectController::class, 'confirmDelete'])->name('informationobject.confirmDelete')->middleware('record.unlocked');
    Route::delete('/informationobject/{slug}', [InformationObjectController::class, 'destroy'])->name('informationobject.destroy')->middleware('acl:delete')->middleware('record.unlocked');
});

// Treeview API (public for viewing)
Route::get('/informationobject/treeview', [TreeviewController::class, 'treeview'])->name('io.treeview');
Route::get('/informationobject/treeview-data', [TreeviewController::class, 'treeviewData'])->name('io.treeviewData');
// Hierarchy hover card: a short preview of one record (public: disclosable records only).
Route::get('/informationobject/treeview-preview/{id}', [TreeviewController::class, 'preview'])->name('io.treeviewPreview')->where('id', '[0-9]+')->middleware('throttle:120,1');
Route::post('/informationobject/treeview-sort', [TreeviewController::class, 'treeviewSort'])->middleware(['auth', 'acl:update'])->name('io.treeviewSort');

// Export
Route::get('/informationobject/{slug}/export/dc', [ExportController::class, 'dc'])->name('informationobject.export.dc');
Route::get('/informationobject/{slug}/export/ead', [ExportController::class, 'ead'])->name('informationobject.export.ead');
Route::get('/informationobject/{slug}/export/ead3', [ExportController::class, 'ead3'])->name('informationobject.export.ead3');
Route::get('/informationobject/{slug}/export/mods', [ExportController::class, 'mods'])->name('informationobject.export.mods');
Route::get('/informationobject/{slug}/export/marcxml', [ExportController::class, 'marcxml'])->name('informationobject.export.marcxml');
Route::get('/informationobject/{slug}/export/marc', [ExportController::class, 'marc'])->name('informationobject.export.marc');
Route::get('/informationobject/{slug}/export/mets', [ExportController::class, 'mets'])->name('informationobject.export.mets');
Route::get('/informationobject/{slug}/export/provo', [ExportController::class, 'provo'])->name('informationobject.export.provo');
Route::get('/informationobject/{slug}/export/csv', [ExportController::class, 'csv'])->name('informationobject.export.csv');
Route::get('/informationobject/{slug}/export/rico', [ExportController::class, 'ricJsonLd'])->name('informationobject.export.rico');

// OCR text export (#665 Phase 3) - 4 formats per IO. Each route 404s when
// the IO has no rows in iiif_ocr_text.
Route::get('/informationobject/{slug}/export/ocr/txt', [ExportController::class, 'ocrTxt'])->name('informationobject.export.ocr.txt');
Route::get('/informationobject/{slug}/export/ocr/alto', [ExportController::class, 'ocrAlto'])->name('informationobject.export.ocr.alto');
Route::get('/informationobject/{slug}/export/ocr/hocr', [ExportController::class, 'ocrHocr'])->name('informationobject.export.ocr.hocr');
Route::get('/informationobject/{slug}/export/ocr/page', [ExportController::class, 'ocrPageXml'])->name('informationobject.export.ocr.page');

// Auth-required features
Route::middleware('auth')->group(function () {
    // Publication status update (GET = show form, POST = process)
    Route::get('/informationobject/{slug}/update-status', [InformationObjectController::class, 'showUpdateStatus'])->name('io.showUpdateStatus');
    Route::post('/informationobject/{slug}/update-status', [InformationObjectController::class, 'updateStatus'])->name('io.updateStatus')->middleware('acl:publish');

    // Calculate dates
    Route::post('/informationobject/{slug}/calculate-dates', [InformationObjectController::class, 'calculateDates'])->name('informationobject.calculateDates')->middleware('acl:update');

    // Display standard update (Administration area form)
    Route::post('/informationobject/{slug}/display-standard', [InformationObjectController::class, 'updateDisplayStandard'])->name('io.updateDisplayStandard')->middleware('acl:update');

    // Import
    Route::get('/informationobject/import/xml/{slug?}', [ImportController::class, 'xml'])->name('informationobject.import.xml');
    Route::get('/informationobject/import/csv/{slug?}', [ImportController::class, 'csv'])->name('informationobject.import.csv');

    // AtoM menu path alias: object/importSelect?type=xml|csv
    Route::get('/object/importSelect', function (\Illuminate\Http\Request $request) {
        $type = $request->get('type', 'xml');
        return redirect($type === 'csv'
            ? route('informationobject.import.csv')
            : route('informationobject.import.xml'));
    });
    Route::post('/informationobject/import/process', [ImportController::class, 'process'])->name('informationobject.import.process')->middleware('acl:create');

    // Validate CSV (menu path: object/validateCsv)
    Route::get('/object/validateCsv', [ImportController::class, 'validateCsv'])->name('object.validateCsv');
    Route::post('/object/validateCsv', [ImportController::class, 'validateCsvProcess'])->name('object.validateCsv.process')->middleware('acl:create');

    // SKOS Import (menu path: sfSkosPlugin/import)
    Route::get('/sfSkosPlugin/import', [ImportController::class, 'skosImport'])->name('sfSkosPlugin.import');
    Route::post('/sfSkosPlugin/import', [ImportController::class, 'skosImportProcess'])->name('sfSkosPlugin.import.process')->middleware('acl:create');

    // Finding aid
    Route::post('/informationobject/{slug}/findingaid/generate', [FindingAidController::class, 'generate'])->name('informationobject.findingaid.generate')->middleware('acl:update'); // POST: it removes the existing file
    Route::get('/informationobject/{slug}/findingaid/upload', [FindingAidController::class, 'uploadForm'])->name('informationobject.findingaid.upload.form');
    Route::post('/informationobject/{slug}/findingaid/upload', [FindingAidController::class, 'upload'])->name('informationobject.findingaid.upload')->middleware('acl:create');
    Route::get('/informationobject/{slug}/findingaid/download', [FindingAidController::class, 'download'])->name('informationobject.findingaid.download');
    Route::post('/informationobject/{slug}/findingaid/delete', [FindingAidController::class, 'delete'])->name('informationobject.findingaid.delete')->middleware('acl:delete');

    // Collections Management - Provenance (write operations require auth)
    Route::post('/provenance/{slug}/overview', [ProvenanceController::class, 'updateOverview'])->name('io.provenance.overview')->middleware('acl:update');
    Route::post('/provenance/{slug}/store', [ProvenanceController::class, 'store'])->name('io.provenance.store')->middleware('acl:create');
    Route::put('/provenance/{id}/update', [ProvenanceController::class, 'update'])->name('io.provenance.update')->middleware('acl:update')->where('id', '[0-9]+');
    Route::delete('/provenance/{id}/delete', [ProvenanceController::class, 'destroy'])->name('io.provenance.delete')->middleware('acl:delete')->where('id', '[0-9]+');

    // Provenance supporting documents (deeds, bills of sale, catalogues, …)
    Route::post('/provenance/{slug}/document', [ProvenanceController::class, 'storeDocument'])->name('io.provenance.document.store')->middleware('acl:create');
    Route::post('/provenance/{slug}/supplied-prov', [ProvenanceController::class, 'storeSuppliedProvenance'])->name('io.provenance.supplied.store')->middleware('acl:create');
    Route::delete('/provenance/document/{id}', [ProvenanceController::class, 'destroyDocument'])->name('io.provenance.document.delete')->middleware('acl:delete')->where('id', '[0-9]+');

    // Collections Management - Condition
    Route::get('/condition/{slug}', [ConditionController::class, 'index'])->name('io.condition');
    Route::get('/condition/{slug}/create', [ConditionController::class, 'create'])->name('io.condition.create');
    Route::post('/condition/{slug}/store', [ConditionController::class, 'store'])->name('io.condition.store')->middleware('acl:create');
    Route::get('/condition/report/{id}', [ConditionController::class, 'show'])->name('io.condition.show')->where('id', '[0-9]+');
    Route::get('/condition/report/{id}/photo', fn (int $id) => redirect()->route('io.condition.show', $id))->where('id', '[0-9]+');
    Route::post('/condition/report/{id}/photo', [ConditionController::class, 'uploadPhoto'])->name('io.condition.photo.upload')->middleware('acl:create')->where('id', '[0-9]+');
    Route::post('/condition/report/{id}/delete', [ConditionController::class, 'destroy'])->name('io.condition.destroy')->middleware('acl:delete')->where('id', '[0-9]+'); // heratio#1840
    Route::delete('/condition/photo/{id}', [ConditionController::class, 'deletePhoto'])->name('io.condition.photo.delete')->middleware('acl:delete')->where('id', '[0-9]+');
    Route::match(['get', 'post'], '/condition/api/annotation/{id}', [ConditionController::class, 'annotation'])->name('io.condition.annotation')->middleware('acl:update')->where('id', '[0-9]+'); // match(get,post) gated wholesale
    Route::get('/condition/check/{id}/photos', [ConditionController::class, 'spectrumShow'])->name('io.condition.spectrum.show')->where('id', '[0-9]+');
    Route::post('/condition/check/{id}/photos', [ConditionController::class, 'uploadCheckPhoto'])->name('io.condition.check.photo.upload')->middleware('acl:create')->where('id', '[0-9]+');
    Route::post('/condition/ai-assess', [ConditionController::class, 'aiAssess'])->name('io.condition.ai-assess')->middleware('acl:update');
    Route::post('/ai/describe/{id}', [InformationObjectController::class, 'aiDescribe'])->name('io.ai.describe')->middleware('acl:update')->where('id', '[0-9]+');
    // The workflow package's /spectrum/dashboard, /spectrum/chain and /spectrum/export.csv
    // were swallowed here (record "dashboard" not found -> 404); keep them out of the slug.
    Route::get('/spectrum/{slug}', [SpectrumController::class, 'index'])->name('io.spectrum')
        ->where('slug', '(?!(?:dashboard|chain|export\\.csv)$)[^/]+');
    Route::get('/heritage/{slug}', [SpectrumController::class, 'heritage'])->name('io.heritage');

    // Digital Preservation (OAIS)
    // Parent-package autocomplete (distinct path so it never matches /preservation/{slug}).
    Route::get('/preservation-package-search', [PreservationController::class, 'searchPackages'])->name('io.preservation.package-search');
    Route::get('/preservation/{slug}', [PreservationController::class, 'index'])->name('io.preservation');
    Route::post('/preservation/{slug}', [PreservationController::class, 'createPackage'])->name('io.preservation.create')->middleware('acl:create');
    Route::post('/preservation/{slug}/{id}/update', [PreservationController::class, 'updatePackage'])->name('io.preservation.update')->middleware('acl:update')->where('id', '[0-9]+');
    Route::post('/preservation/{slug}/{id}/export', [PreservationController::class, 'exportPackage'])->name('io.preservation.export')->middleware('acl:update')->where('id', '[0-9]+');

    // AI Tools
    Route::get('/ai/ner/extract/{id}', [AiController::class, 'extract'])->name('io.ai.extract')->where('id', '[0-9]+');
    Route::get('/ai/ner/review', [AiController::class, 'review'])->name('io.ai.review');
    Route::get('/ai/summarize/{id}', [AiController::class, 'summarize'])->name('io.ai.summarize')->where('id', '[0-9]+');
    Route::get('/ai/translate/{id}', [AiController::class, 'translate'])->name('io.ai.translate')->where('id', '[0-9]+');

    // Privacy & PII
    Route::get('/privacy/scan/{id}', [PrivacyController::class, 'scan'])->name('io.privacy.scan')->middleware('acl:update')->where('id', '[0-9]+'); // shows personal data found: same right as saving it
    Route::post('/privacy/scan/{id}', [PrivacyController::class, 'saveScan'])->name('io.privacy.scan.save')->middleware('acl:update')->where('id', '[0-9]+');
    Route::get('/privacy/redaction/{slug}', [PrivacyController::class, 'redaction'])->name('io.privacy.redaction');
    Route::post('/privacy/redaction/{slug}/save', [PrivacyController::class, 'saveRedactions'])->name('io.privacy.redaction.save')->middleware('acl:update');
    Route::get('/privacy/dashboard', [PrivacyController::class, 'dashboard'])->name('io.privacy.dashboard')->middleware('staff');
    Route::get('/privacy/dsar-request', fn () => redirect('/admin/privacy/dsar-request'));
    Route::get('/privacy/dsar-status', fn () => redirect('/admin/privacy/dsar-status'));
    Route::get('/privacy/complaint', fn () => redirect('/admin/privacy/dsar-add'));

    // Unified Rights Management (combined PREMIS + Extended + Embargo)
    Route::get('/rights/manage/{slug}', [ExtendedRightsController::class, 'manage'])->name('io.rights.manage');
    Route::post('/rights/manage/{slug}', [ExtendedRightsController::class, 'manageStore'])->name('io.rights.manage.store')->middleware('acl:create');

    // Extended Rights (legacy routes kept for backwards compatibility)
    Route::get('/rights/extended/{slug}', [ExtendedRightsController::class, 'add'])->name('io.rights.extended');
    Route::post('/rights/extended/{slug}/store', [ExtendedRightsController::class, 'store'])->name('io.rights.extended.store')->middleware('acl:create');
    Route::post('/rights/extended/{slug}/clear', [ExtendedRightsController::class, 'clearExtended'])->name('io.rights.clear')->middleware('acl:delete');
    Route::get('/rights/embargo/{slug}', [ExtendedRightsController::class, 'embargo'])->name('io.rights.embargo');
    Route::post('/rights/embargo/{slug}/store', [ExtendedRightsController::class, 'storeEmbargo'])->name('io.rights.embargo.store')->middleware('acl:create');
    Route::post('/rights/embargo/{id}/lift', [ExtendedRightsController::class, 'liftEmbargo'])->name('io.rights.embargo.lift')->middleware('acl:update')->where('id', '[0-9]+');
    Route::get('/rights/export/{slug}', [ExtendedRightsController::class, 'exportJsonLd'])->name('io.rights.export');

    // Dedicated "Add / Link digital object" page (clone of AtoM object/addDigitalObject)
    Route::get('/{slug}/object/addDigitalObject', [DigitalObjectController::class, 'addDigitalObject'])
        ->name('io.digitalobject.add')
        ->middleware('acl:create')
        ->where('slug', '[a-z0-9][a-z0-9-]*');

    // Digital Object upload/delete
    Route::post('/informationobject/{slug}/upload', [DigitalObjectController::class, 'upload'])->name('io.digitalobject.upload')->middleware('acl:create')->middleware('record.unlocked');
    // #1447 - attach N additional digital objects to one description (no child records).
    Route::post('/informationobject/{slug}/attachments', [DigitalObjectController::class, 'attachStore'])->name('io.attachments.store')->middleware('acl:create')->middleware('record.unlocked');
    Route::delete('/informationobject/attachment/{id}', [DigitalObjectController::class, 'attachDelete'])->name('io.attachments.delete')->middleware('acl:delete')->where('id', '[0-9]+')->middleware('record.unlocked:attachment');
    Route::post('/informationobject/attachment/{id}/primary', [DigitalObjectController::class, 'attachSetPrimary'])->name('io.attachments.primary')->middleware('acl:update')->where('id', '[0-9]+')->middleware('record.unlocked:attachment');
    Route::post('/informationobject/{slug}/attachments/reorder', [DigitalObjectController::class, 'attachReorder'])->name('io.attachments.reorder')->middleware('acl:update');
    Route::get('/informationobject/{slug}/multiFileUpload', [DigitalObjectController::class, 'multiFileUpload'])->name('io.multiFileUpload');
    // The POST creates child descriptions and digital objects (heratio#1777).
    Route::post('/informationobject/{slug}/multiFileUpload', [DigitalObjectController::class, 'multiFileUpload'])->name('io.multiFileUpload.post')->middleware('acl:create');
    // Per-file AJAX stage for the multiFileUpload widget (returns blueimp JSON with tmpName).
    Route::post('/informationobject/{slug}/multiFileUpload/store', [DigitalObjectController::class, 'multiFileUploadStore'])->name('io.multiFileUpload.store')->middleware('acl:create')->middleware('record.unlocked');
    // Batch title-review step shown after a multiFileUpload import (GET form + POST save).
    Route::match(['get', 'post'], '/informationobject/{slug}/multiFileUpdate', [DigitalObjectController::class, 'multiFileUpdate'])->name('informationobject.multiFileUpdate')->middleware('acl:create');
    // Bulk folder upload - accepts digital_objects[] + relative_paths[] and
    // mirrors the folder structure as child IOs each with their own master DO.
    Route::post('/{slug}/object/addDigitalObject/bulk', [DigitalObjectController::class, 'bulkUpload'])
        ->name('io.digitalobject.bulk-upload')
        ->middleware('acl:create')
        ->where('slug', '[a-z0-9][a-z0-9-]*')->middleware('record.unlocked');
    Route::delete('/digitalobject/{id}', [DigitalObjectController::class, 'delete'])->name('io.digitalobject.delete')->middleware('acl:delete')->where('id', '[0-9]+')->middleware('record.unlocked:object');
    // Per-representation delete - removes only the chosen reference/thumbnail
    // row without cascading to the master (matches PSIS's behaviour).
    Route::delete('/digitalobject/representation/{id}', [DigitalObjectController::class, 'representationDelete'])->name('io.digitalobject.representation.delete')->middleware('acl:delete')->where('id', '[0-9]+')->middleware('record.unlocked:object');
    Route::put('/digitalobject/{id}', [DigitalObjectController::class, 'update'])->name('io.digitalobject.update')->middleware('acl:update')->where('id', '[0-9]+')->middleware('record.unlocked:object');
    // heratio#1759: kept versions of a replaced master.
    Route::get('/digitalobject/{id}/version/{versionId}', [DigitalObjectController::class, 'versionDownload'])->name('io.digitalobject.version.download')->middleware('acl:update')->whereNumber('id')->whereNumber('versionId');
    Route::post('/digitalobject/{id}/version/{versionId}/restore', [DigitalObjectController::class, 'versionRestore'])->name('io.digitalobject.version.restore')->middleware('acl:update')->whereNumber('id')->whereNumber('versionId')->middleware('record.unlocked:object');
    Route::get('/digitalobject/{id}', [DigitalObjectController::class, 'show'])->name('io.digitalobject.show')->where('id', '[0-9]+');

    // #125 derivative encryption: decrypt-on-stream endpoint. Blade
    // templates and external integrators that need to honour the
    // encryption_encrypt_derivatives gate should link here instead of
    // the raw /uploads/ URL. ?download=1 sets Content-Disposition:
    // attachment for "save file" UX.
    Route::get('/digitalobject/{id}/stream', [DigitalObjectController::class, 'stream'])
        ->name('io.digitalobject.stream')
        ->where('id', '[0-9]+');

    // Research Tools
    Route::get('/research/citation/{slug}', [ResearchController::class, 'citation'])->name('io.research.citation');
    Route::match(['get', 'post'], '/research/assessment/{slug}', [ResearchController::class, 'sourceAssessment'])->name('io.research.assessment')->middleware('acl:update'); // match(get,post) gated wholesale
    Route::match(['get', 'post'], '/research/annotations/{slug}', [ResearchController::class, 'annotations'])->name('io.research.annotations')->middleware('acl:update'); // match(get,post) gated wholesale
    Route::get('/research/trust/{slug}', [ResearchController::class, 'trustScore'])->name('io.research.trust');
    Route::get('/research/tools', [ResearchController::class, 'dashboard'])->name('io.research.dashboard');

    // Legacy AtoM autocomplete/identifier aliases
    Route::get('/informationobject/actorAutocomplete', [InformationObjectController::class, 'autocomplete'])->name('io.actorAutocomplete');
    Route::get('/informationobject/repositoryAutocomplete', [InformationObjectController::class, 'autocomplete'])->name('io.repositoryAutocomplete');
    Route::get('/informationobject/termAutocomplete', [InformationObjectController::class, 'autocomplete'])->name('io.termAutocomplete');
    Route::get('/informationobject/generateIdentifierJson', [InformationObjectController::class, 'generateIdentifier'])->name('io.generateIdentifierJson');
    // Alias used by the create/edit form's Generate button (data-url="/informationobject/generateIdentifier").
    Route::get('/informationobject/generateIdentifier', [InformationObjectController::class, 'generateIdentifier'])->name('io.generateIdentifier');

    // Legacy digital object URL aliases
    Route::post('/digitalobject/upload', [DigitalObjectController::class, 'upload'])->middleware('acl:create')->middleware('record.unlocked');
    Route::get('/digitalobject/{id}/edit', [DigitalObjectController::class, 'show'])->whereNumber('id');
    Route::delete('/digitalobject/{id}/delete', [DigitalObjectController::class, 'delete'])->whereNumber('id')->middleware('acl:delete')->middleware('record.unlocked:object');
});

// Provenance read routes - sector-neutral: provenance is keyed by
// information_object_id, so it works for EVERY sector's record (archival
// description, accession, museum, gallery, library, heritage, …), not just
// cultural objects. `io.provenance` now resolves to /{slug}/provenance, so all
// existing route('io.provenance', …) callers are de-CCO'd at once.
Route::get('/{slug}/provenance', [ProvenanceController::class, 'index'])->name('io.provenance');
// Legacy CCO-pattern alias (old museum/AtoM bookmarks keep working).
Route::get('/{slug}/cco/provenance', [ProvenanceController::class, 'index'])->name('io.provenance.cco');
Route::get('/provenance/{slug}/timeline', [ProvenanceController::class, 'timeline'])->name('io.provenance.timeline');
Route::get('/provenance/{slug}/export-csv', [ProvenanceController::class, 'exportCsv'])->name('io.provenance.exportCsv');
// Supporting-document download - public docs are anonymous, the rest need auth
// (gate enforced in the controller).
Route::get('/provenance/document/{id}/download', [ProvenanceController::class, 'downloadDocument'])->name('io.provenance.document.download')->where('id', '[0-9]+');

Route::get('/{slug}', [InformationObjectController::class, 'show'])->name('informationobject.show')->middleware('odrl:use')->where('slug', '^(?!search$|login$|logout$|register$|admin$|api$|storage$|up$|about$|privacy$|terms$|pages$|contact$|provenance$|condition$|spectrum$|heritage$|preservation$|ai$|rights$|research$|researcher$|oai$|accession$|aclGroup$|actor$|ahgSettings$|cart$|clipboard$|css$|digitalobject$|display$|donor$|favorites$|feedback$|ftpUpload$|function$|glam$|help$|informationobject$|ingest$|integrity$|jobs$|loan$|media$|object$|physicalobject$|portableExport$|portable-export$|reports$|repository$|registry$|requesttopublish$|rightsholder$|settings$|sfPluginAdminPlugin$|sfSkosPlugin$|staticpage$|taxonomy$|term$|user$|workflow$|security$|manifest-collections$|manifest-collection$|iiif-manifest$|dam$|museum$|gallery$|library$|ric$|vendor$|ipsas$|nmmz$|naz$|cdpa$|icip$|tenant$|forms$|exhibition$|statistics$|metadata-export$|semantic-search$|data-migration$|dacs-manage$|dc-manage$|mods-manage$|rad-manage$|ric-manage$|ric-capture$|scan$|version$|health$|solutions$|opac$|audit$|api-upload$|api-delete-file$|api-autocomplete$|embargo$|extended-rights$|rights-admin$|sharepoint$|home$|homepage$|portable-release$)[a-z0-9][a-z0-9-]*$');

// heratio#1542: bulk edit of archival descriptions (Editors and Administrators).
Route::middleware(['auth', 'admin'])->prefix('admin/bulk-edit')->group(function () {
    Route::match(['get', 'post'], '/', [BulkEditController::class, 'index'])->name('bulk-edit.index');
    Route::post('/run', [BulkEditController::class, 'run'])->name('bulk-edit.run');
    Route::get('/{id}', [BulkEditController::class, 'show'])->name('bulk-edit.show')->whereNumber('id');
    Route::get('/{id}/status', [BulkEditController::class, 'status'])->name('bulk-edit.status')->whereNumber('id');
    Route::post('/{id}/undo', [BulkEditController::class, 'undo'])->name('bulk-edit.undo')->whereNumber('id');
});
