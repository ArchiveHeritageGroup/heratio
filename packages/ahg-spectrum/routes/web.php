<?php

use Illuminate\Support\Facades\Route;
use AhgSpectrum\Middleware\EnsureSpectrumEnabled;

Route::prefix('admin/spectrum')->middleware(['web', 'auth', EnsureSpectrumEnabled::class])->group(function () {
    Route::get('/condition-admin', [\AhgSpectrum\Controllers\SpectrumController::class, 'conditionAdmin'])->name('ahgspectrum.condition-admin');
    Route::get('/condition-photos', [\AhgSpectrum\Controllers\SpectrumController::class, 'conditionPhotos'])->name('ahgspectrum.condition-photos');
    Route::get('/condition-risk', [\AhgSpectrum\Controllers\SpectrumController::class, 'conditionRisk'])->name('ahgspectrum.condition-risk');
    Route::get('/dashboard', [\AhgSpectrum\Controllers\SpectrumController::class, 'dashboard'])->name('ahgspectrum.dashboard');
    Route::get('/data-quality', [\AhgSpectrum\Controllers\SpectrumController::class, 'dataQuality'])->name('ahgspectrum.data-quality');
    Route::get('/export', [\AhgSpectrum\Controllers\SpectrumController::class, 'export'])->name('ahgspectrum.export');
    Route::get('/general', [\AhgSpectrum\Controllers\SpectrumController::class, 'general'])->name('ahgspectrum.general');
    Route::match(['get', 'post'], '/general-workflow', [\AhgSpectrum\Controllers\SpectrumController::class, 'generalWorkflow'])->name('ahgspectrum.general-workflow');
    Route::get('/grap-dashboard', [\AhgSpectrum\Controllers\SpectrumController::class, 'grapDashboard'])->name('ahgspectrum.grap-dashboard');
    Route::get('/index', [\AhgSpectrum\Controllers\SpectrumController::class, 'index'])->name('ahgspectrum.index');
    Route::get('/label', [\AhgSpectrum\Controllers\SpectrumController::class, 'label'])->name('ahgspectrum.label');
    Route::get('/my-tasks', [\AhgSpectrum\Controllers\SpectrumController::class, 'myTasks'])->name('ahgspectrum.my-tasks');
    Route::get('/privacy-admin', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyAdmin'])->name('ahgspectrum.privacy-admin');
    Route::match(['get', 'post'], '/privacy-breaches', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyBreaches'])->name('ahgspectrum.privacy-breaches')->middleware('admin'); // match(get,post) gated wholesale: POPIA-sensitive write (admin)
    Route::get('/privacy-compliance', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyCompliance'])->name('ahgspectrum.privacy-compliance');
    Route::match(['get', 'post'], '/privacy-dsar', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyDsar'])->name('ahgspectrum.privacy-dsar')->middleware('admin'); // match(get,post) gated wholesale: POPIA-sensitive write (admin)
    Route::match(['get', 'post'], '/privacy-ropa', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyRopa'])->name('ahgspectrum.privacy-ropa')->middleware('admin'); // match(get,post) gated wholesale: POPIA-sensitive write (admin)
    Route::match(['get', 'post'], '/privacy-templates', [\AhgSpectrum\Controllers\SpectrumController::class, 'privacyTemplates'])->name('ahgspectrum.privacy-templates')->middleware('admin'); // match(get,post) gated wholesale: POPIA-sensitive write (admin)
    Route::get('/spectrum-export', [\AhgSpectrum\Controllers\SpectrumController::class, 'spectrumExport'])->name('ahgspectrum.spectrum-export');
    Route::get('/workflow', [\AhgSpectrum\Controllers\SpectrumController::class, 'workflow'])->name('ahgspectrum.workflow');
    Route::post('/workflow-transition', [\AhgSpectrum\Controllers\SpectrumController::class, 'workflowTransition'])->name('ahgspectrum.workflow-transition')->middleware('acl:update');
    Route::post('/workflow-sop', [\AhgSpectrum\Controllers\SpectrumController::class, 'workflowSop'])->name('ahgspectrum.workflow-sop')->middleware('acl:update');

    // heratio#1817: carry the procedure out from its workflow page. The slug is
    // in the address so repository-scoped accounts are checked against the record.
    Route::controller(\AhgSpectrum\Controllers\ProcedureActionController::class)->prefix('procedure/{slug}')->middleware('acl:update')->group(function () {
        Route::post('/move', 'move')->name('ahgspectrum.action.move');
        Route::post('/entry', 'entry')->name('ahgspectrum.action.entry');
        Route::get('/entry/{entry}/receipt', 'receipt')->whereNumber('entry')->name('ahgspectrum.action.receipt');
        Route::post('/exit', 'exit')->name('ahgspectrum.action.exit');
        Route::post('/dispatch', 'dispatchExit')->name('ahgspectrum.action.dispatch');
        Route::post('/inventory-check', 'check')->name('ahgspectrum.action.check');
        // heratio#1822: insurance policies and indemnities for the object.
        Route::post('/insurance', 'insurance')->name('ahgspectrum.action.insurance');
        Route::post('/insurance/{cover}', 'insuranceUpdate')->whereNumber('cover')->name('ahgspectrum.action.insurance.update');
        Route::post('/insurance/{cover}/expire', 'insuranceExpire')->whereNumber('cover')->name('ahgspectrum.action.insurance.expire');
        // heratio#1823: conservation treatments, proposed, carried out and completed.
        Route::post('/treatment', 'treatment')->name('ahgspectrum.action.treatment');
        Route::post('/treatment/{treatment}', 'treatmentUpdate')->whereNumber('treatment')->name('ahgspectrum.action.treatment.update');
    });
    // heratio#1824 to #1827: emergency planning, loss and damage, documentation planning, collections review.
    Route::controller(\AhgSpectrum\Controllers\ProcedureRecordController::class)->prefix('procedure/{slug}')->middleware('acl:update')->group(function () {
        Route::post('/salvage', 'salvage')->name('ahgspectrum.action.salvage');
        Route::post('/emergency-plan', 'plan')->name('ahgspectrum.action.emergency-plan');
        Route::post('/emergency-contact', 'contact')->name('ahgspectrum.action.emergency-contact');
        Route::post('/emergency-contact/{contact}/remove', 'contactRemove')->whereNumber('contact')->name('ahgspectrum.action.emergency-contact.remove');
        Route::post('/loss-damage', 'lossDamage')->name('ahgspectrum.action.loss-damage');
        Route::post('/loss-damage/{report}', 'lossDamageUpdate')->whereNumber('report')->name('ahgspectrum.action.loss-damage.update');
        Route::post('/backlog', 'backlog')->name('ahgspectrum.action.backlog');
        Route::post('/backlog/{item}', 'backlogUpdate')->whereNumber('item')->name('ahgspectrum.action.backlog.update');
        Route::post('/review', 'review')->name('ahgspectrum.action.review');
        Route::post('/review/{review}', 'reviewFindings')->whereNumber('review')->name('ahgspectrum.action.review.findings');
        Route::post('/review/{review}/item/{item}/deaccession', 'reviewDeaccession')->whereNumber('review')->whereNumber('item')->name('ahgspectrum.action.review.deaccession');
    });
    Route::get('/salvage-list', [\AhgSpectrum\Controllers\ProcedureRecordController::class, 'salvageList'])->name('ahgspectrum.salvage-list')->middleware('staff');
    Route::get('/documentation-backlog', [\AhgSpectrum\Controllers\ProcedureRecordController::class, 'backlogOverview'])->name('ahgspectrum.documentation-backlog')->middleware('staff');

    // #1460: generic per-procedure documented evidence (upload / link / download / delete).
    Route::post('/evidence/upload', [\AhgSpectrum\Controllers\ProcedureEvidenceController::class, 'upload'])->name('ahgspectrum.evidence.upload')->middleware('acl:update');
    Route::post('/evidence/link', [\AhgSpectrum\Controllers\ProcedureEvidenceController::class, 'link'])->name('ahgspectrum.evidence.link')->middleware('acl:update');
    Route::get('/evidence/{id}/download', [\AhgSpectrum\Controllers\ProcedureEvidenceController::class, 'download'])->whereNumber('id')->name('ahgspectrum.evidence.download');
    Route::post('/evidence/{id}/delete', [\AhgSpectrum\Controllers\ProcedureEvidenceController::class, 'destroy'])->whereNumber('id')->name('ahgspectrum.evidence.delete')->middleware('acl:delete');

    // #1460 Phase 2: explicit "Sync valuation to Heritage Assets" (gated; no-op if ahg-heritage-manage absent).
    Route::post('/valuation/sync-heritage', [\AhgSpectrum\Controllers\ValuationBridgeController::class, 'sync'])->name('ahgspectrum.valuation.sync-heritage')->middleware('acl:update');
    // #1460 Phase 2: explicit "Create/sync loan record" for loan_in/loan_out (gated; no-op if ahg-loan absent).
    Route::post('/loan/sync', [\AhgSpectrum\Controllers\LoanBridgeController::class, 'sync'])->name('ahgspectrum.loan.sync')->middleware('acl:update');
    // #1460 Phase 2: disposal -> GRAP derecognition, insurance -> heritage insurance (gated; no-op if ahg-heritage-manage absent).
    Route::post('/disposal/sync-heritage', [\AhgSpectrum\Controllers\HeritageBridgeController::class, 'disposal'])->name('ahgspectrum.disposal.sync-heritage')->middleware('acl:update');
    Route::post('/insurance/sync-heritage', [\AhgSpectrum\Controllers\HeritageBridgeController::class, 'insurance'])->name('ahgspectrum.insurance.sync-heritage')->middleware('acl:update');

    // #123 barcodes: the scan address forwards to /admin/storage/scan; the
    // assign form and endpoint need update permission and nothing else (the old
    // spectrum_enable_barcodes gate had no switch in the settings page, so once
    // a settings save wrote "false" nobody could turn it on).
    Route::match(['get', 'post'], '/barcode/scan', [\AhgSpectrum\Controllers\SpectrumController::class, 'barcodeScan'])->name('ahgspectrum.barcode-scan');
    Route::get('/barcode/assign', [\AhgSpectrum\Controllers\BarcodeAssignController::class, 'form'])->name('ahgspectrum.barcode-assign.form')->middleware('acl:update');
    Route::post('/barcode/assign', [\AhgSpectrum\Controllers\BarcodeAssignController::class, 'store'])->name('ahgspectrum.barcode-assign')->middleware('acl:update');

    // Notifications
    Route::get('/notifications', [\AhgSpectrum\Controllers\SpectrumController::class, 'notifications'])->name('ahgspectrum.notifications');
    Route::post('/notification/mark-read', [\AhgSpectrum\Controllers\SpectrumController::class, 'notificationMarkRead'])->name('ahgspectrum.notification.mark-read')->middleware('acl:update');
    Route::post('/notification/mark-all-read', [\AhgSpectrum\Controllers\SpectrumController::class, 'notificationMarkAllRead'])->name('ahgspectrum.notification.mark-all-read')->middleware('acl:update');
    Route::get('/conservation', [\AhgSpectrum\Controllers\SpectrumController::class, 'conservation'])->name('ahgspectrum.conservation');
    Route::get('/loans', [\AhgSpectrum\Controllers\SpectrumController::class, 'loans'])->name('ahgspectrum.loans');
    Route::get('/valuations', [\AhgSpectrum\Controllers\SpectrumController::class, 'valuations'])->name('ahgspectrum.valuations');

    // Spectrum Reports (cloned from AtoM spectrumReports module)
    Route::get('/reports', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportIndex'])->name('ahgspectrum.reports');
    Route::get('/reports/object-entry', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportObjectEntry'])->name('ahgspectrum.report-object-entry')->middleware('staff'); // depositors, storage locations
    Route::get('/reports/acquisitions', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportAcquisitions'])->name('ahgspectrum.report-acquisitions');
    Route::get('/reports/loans', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportLoans'])->name('ahgspectrum.report-loans');
    Route::get('/reports/movements', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportMovements'])->name('ahgspectrum.report-movements')->middleware('staff'); // depositors, storage locations
    Route::get('/reports/inventory', [\AhgSpectrum\Controllers\ProcedureActionController::class, 'inventoryReport'])->name('ahgspectrum.report-inventory')->middleware('staff');
    Route::get('/reports/conditions', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportConditions'])->name('ahgspectrum.report-conditions');
    Route::get('/reports/conservation', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportConservation'])->name('ahgspectrum.report-conservation');
    Route::get('/reports/valuations', [\AhgSpectrum\Controllers\SpectrumController::class, 'reportValuations'])->name('ahgspectrum.report-valuations');

    // Condition photo annotations
    Route::post('/save-annotations', [\AhgSpectrum\Controllers\SpectrumController::class, 'saveAnnotations'])->name('spectrum.saveAnnotations')->middleware('acl:update');
    Route::get('/get-annotations', [\AhgSpectrum\Controllers\SpectrumController::class, 'getAnnotations'])->name('spectrum.getAnnotations');
    Route::get('/export-annotated-photo', [\AhgSpectrum\Controllers\SpectrumController::class, 'exportAnnotatedPhoto'])->name('spectrum.exportAnnotatedPhoto');
});

// #739 - single-field PATCH for spectrum procedure rows. Routed
// outside the /admin/spectrum prefix so the URL matches the brief
// (`PATCH /spectrum/procedure/{id}`) while still requiring auth +
// the spectrum-enabled middleware.
Route::middleware(['web', 'auth', EnsureSpectrumEnabled::class])
    ->patch('/spectrum/procedure/{id}', [\AhgSpectrum\Controllers\ProcedureUpdateController::class, 'patch'])
    ->where('id', '[0-9]+')
    ->middleware('acl:update')
    ->name('ahgspectrum.procedure.patch');
