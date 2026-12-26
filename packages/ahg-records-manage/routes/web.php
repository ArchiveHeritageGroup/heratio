<?php

use AhgRecordsManage\Controllers\ClassificationController;
use AhgRecordsManage\Controllers\ComplianceController;
use AhgRecordsManage\Controllers\DisposalController;
use AhgRecordsManage\Controllers\DisposalManifestController;
use AhgRecordsManage\Controllers\EmailCaptureController;
use AhgRecordsManage\Controllers\FilePlanController;
use AhgRecordsManage\Controllers\RetentionController;
use AhgRecordsManage\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('admin')->group(function () {
    // Dashboard / landing page (single entry point)
    Route::get('/admin/records', [RetentionController::class, 'index'])->name('records.index');

    // Retention Schedules
    Route::get('/admin/records/schedules', [RetentionController::class, 'schedules'])->name('records.schedules.index');
    Route::get('/admin/records/schedules/create', [RetentionController::class, 'scheduleCreate'])->name('records.schedules.create');
    Route::post('/admin/records/schedules', [RetentionController::class, 'scheduleStore'])->name('records.schedules.store');
    Route::get('/admin/records/schedules/{id}', [RetentionController::class, 'scheduleShow'])->name('records.schedules.show')->where('id', '[0-9]+');
    Route::get('/admin/records/schedules/{id}/edit', [RetentionController::class, 'scheduleEdit'])->name('records.schedules.edit')->where('id', '[0-9]+');
    Route::put('/admin/records/schedules/{id}', [RetentionController::class, 'scheduleUpdate'])->name('records.schedules.update')->where('id', '[0-9]+');
    Route::post('/admin/records/schedules/{id}/approve', [RetentionController::class, 'scheduleApprove'])->name('records.schedules.approve')->where('id', '[0-9]+');

    // Disposal Classes
    Route::get('/admin/records/schedules/{id}/classes/create', [RetentionController::class, 'classCreate'])->name('records.classes.create')->where('id', '[0-9]+');
    Route::post('/admin/records/schedules/{id}/classes', [RetentionController::class, 'classStore'])->name('records.classes.store')->where('id', '[0-9]+');
    Route::get('/admin/records/schedules/{id}/classes/{classId}/edit', [RetentionController::class, 'classEdit'])->name('records.classes.edit')->where(['id' => '[0-9]+', 'classId' => '[0-9]+']);
    Route::put('/admin/records/schedules/{id}/classes/{classId}', [RetentionController::class, 'classUpdate'])->name('records.classes.update')->where(['id' => '[0-9]+', 'classId' => '[0-9]+']);
    Route::delete('/admin/records/schedules/{id}/classes/{classId}', [RetentionController::class, 'classDelete'])->name('records.classes.delete')->where(['id' => '[0-9]+', 'classId' => '[0-9]+']);

    // Record Assignment
    Route::post('/admin/records/assign-class', [RetentionController::class, 'assignClass'])->name('records.assign-class');
    Route::get('/admin/records/record-class/{ioId}', [RetentionController::class, 'recordClass'])->name('records.record-class')->where('ioId', '[0-9]+');
    Route::get('/admin/records/export/{ioId}', [RetentionController::class, 'exportRecord'])->name('records.export')->where('ioId', '[0-9]+');

    // Disposal Workflow (P2.2-P2.3)
    // Disposal manifests (the list an outside authority must approve)
    Route::get('/admin/records/manifests', [DisposalManifestController::class, 'index'])->name('records.manifests.index');
    Route::get('/admin/records/manifests/due', [DisposalManifestController::class, 'due'])->name('records.manifests.due');
    Route::post('/admin/records/manifests', [DisposalManifestController::class, 'store'])->name('records.manifests.store');
    Route::prefix('/admin/records/manifests/{id}')->where(['id' => '[0-9]+', 'n' => '[0-9]+'])->group(function () {
        Route::get('/', [DisposalManifestController::class, 'show'])->name('records.manifests.show');
        Route::get('/csv', [DisposalManifestController::class, 'csv'])->name('records.manifests.csv');
        Route::get('/pdf', [DisposalManifestController::class, 'pdf'])->name('records.manifests.pdf');
        Route::get('/letter/{n}', [DisposalManifestController::class, 'letter'])->name('records.manifests.letter');
        Route::post('/remove/{n}', [DisposalManifestController::class, 'removeItem'])->name('records.manifests.remove');
        Route::post('/submit', [DisposalManifestController::class, 'submit'])->name('records.manifests.submit');
        Route::post('/cancel', [DisposalManifestController::class, 'cancel'])->name('records.manifests.cancel');
        Route::post('/decide', [DisposalManifestController::class, 'decide'])->name('records.manifests.decide');
        Route::post('/clear', [DisposalManifestController::class, 'clear'])->name('records.manifests.clear');
        Route::post('/execute', [DisposalManifestController::class, 'execute'])->name('records.manifests.execute');
    });

    Route::get('/admin/records/disposal/queue', [DisposalController::class, 'queue'])->name('records.disposal.queue');
    Route::get('/admin/records/disposal/history', [DisposalController::class, 'history'])->name('records.disposal.history');
    Route::get('/admin/records/disposal/initiate/{ioId}', [DisposalController::class, 'initiate'])->name('records.disposal.initiate')->where('ioId', '[0-9]+');
    Route::post('/admin/records/disposal/initiate', [DisposalController::class, 'initiateStore'])->name('records.disposal.initiate.store');
    Route::get('/admin/records/disposal/{id}', [DisposalController::class, 'show'])->name('records.disposal.show')->where('id', '[0-9]+');
    Route::post('/admin/records/disposal/{id}/recommend', [DisposalController::class, 'recommend'])->name('records.disposal.recommend')->where('id', '[0-9]+');
    Route::post('/admin/records/disposal/{id}/approve', [DisposalController::class, 'approve'])->name('records.disposal.approve')->where('id', '[0-9]+');
    Route::post('/admin/records/disposal/{id}/clear-legal', [DisposalController::class, 'clearLegal'])->name('records.disposal.clearLegal')->where('id', '[0-9]+');
    Route::post('/admin/records/disposal/{id}/reject', [DisposalController::class, 'reject'])->name('records.disposal.reject')->where('id', '[0-9]+');
    Route::post('/admin/records/disposal/{id}/execute', [DisposalController::class, 'execute'])->name('records.disposal.execute')->where('id', '[0-9]+');
    Route::get('/admin/records/disposal/{id}/verify', [DisposalController::class, 'verify'])->name('records.disposal.verify')->where('id', '[0-9]+');

    // File Plan (P2.5)
    Route::get('/admin/records/fileplan', [FilePlanController::class, 'index'])->name('records.fileplan.index');
    Route::get('/admin/records/fileplan/tree', [FilePlanController::class, 'treeJson'])->name('records.fileplan.tree');
    Route::get('/admin/records/fileplan/create', [FilePlanController::class, 'create'])->name('records.fileplan.create');
    Route::post('/admin/records/fileplan', [FilePlanController::class, 'store'])->name('records.fileplan.store');
    // heratio#1740: file plan and retention schedule export (CSV / JSON)
    Route::get('/admin/records/fileplan/export.{format}', [FilePlanController::class, 'export'])->name('records.fileplan.export')->where('format', 'csv|json');
    Route::get('/admin/records/schedules/export.{format}', [FilePlanController::class, 'exportSchedules'])->name('records.schedules.export')->where('format', 'csv|json');
    Route::get('/admin/records/fileplan/import', [FilePlanController::class, 'importForm'])->name('records.fileplan.import');
    Route::post('/admin/records/fileplan/import/upload', [FilePlanController::class, 'importUpload'])->name('records.fileplan.import.upload');
    Route::post('/admin/records/fileplan/import/map', [FilePlanController::class, 'importMap'])->name('records.fileplan.import.map');
    Route::post('/admin/records/fileplan/import/preview', [FilePlanController::class, 'importPreview'])->name('records.fileplan.import.preview');
    Route::post('/admin/records/fileplan/import/commit', [FilePlanController::class, 'importCommit'])->name('records.fileplan.import.commit');
    Route::get('/admin/records/fileplan/import/{sessionId}', [FilePlanController::class, 'importStatus'])->name('records.fileplan.import.status')->where('sessionId', '[0-9]+');
    Route::post('/admin/records/fileplan/import/{sessionId}/link', [FilePlanController::class, 'linkRecords'])->name('records.fileplan.import.link')->where('sessionId', '[0-9]+');
    Route::get('/admin/records/fileplan/{id}', [FilePlanController::class, 'show'])->name('records.fileplan.show')->where('id', '[0-9]+');
    Route::get('/admin/records/fileplan/{id}/edit', [FilePlanController::class, 'edit'])->name('records.fileplan.edit')->where('id', '[0-9]+');
    Route::put('/admin/records/fileplan/{id}', [FilePlanController::class, 'update'])->name('records.fileplan.update')->where('id', '[0-9]+');
    Route::delete('/admin/records/fileplan/{id}', [FilePlanController::class, 'destroy'])->name('records.fileplan.destroy')->where('id', '[0-9]+');
    Route::post('/admin/records/fileplan/{id}/move', [FilePlanController::class, 'move'])->name('records.fileplan.move')->where('id', '[0-9]+');
    // heratio#1845: records filed under a class; the class-to-function mapping step.
    Route::post('/admin/records/fileplan/{id}/records', [FilePlanController::class, 'assignRecord'])->name('records.fileplan.records.assign')->where('id', '[0-9]+');
    Route::delete('/admin/records/fileplan/{id}/records/{ioId}', [FilePlanController::class, 'unassignRecord'])->name('records.fileplan.records.unassign')->where(['id' => '[0-9]+', 'ioId' => '[0-9]+']);
    Route::get('/admin/records/fileplan/functions', [\AhgRecordsManage\Controllers\FunctionMappingController::class, 'index'])->name('records.fileplan.functions');
    Route::post('/admin/records/fileplan/functions', [\AhgRecordsManage\Controllers\FunctionMappingController::class, 'apply'])->name('records.fileplan.functions.apply');

    // Review queue (P2.4)
    Route::get('/admin/records/reviews', [ReviewController::class, 'index'])->name('records.reviews.index');
    Route::post('/admin/records/reviews', [ReviewController::class, 'store'])->name('records.reviews.store');
    Route::get('/admin/records/reviews/{id}', [ReviewController::class, 'show'])->name('records.reviews.show')->where('id', '[0-9]+');
    Route::post('/admin/records/reviews/{id}/complete', [ReviewController::class, 'complete'])->name('records.reviews.complete')->where('id', '[0-9]+');
    Route::post('/admin/records/reviews/{id}/assign', [ReviewController::class, 'assign'])->name('records.reviews.assign')->where('id', '[0-9]+');

    // Email capture (P2.6)
    Route::get('/admin/records/emails', [EmailCaptureController::class, 'index'])->name('records.emails.index');
    Route::get('/admin/records/emails/upload', [EmailCaptureController::class, 'uploadForm'])->name('records.emails.upload-form');
    Route::post('/admin/records/emails/upload', [EmailCaptureController::class, 'upload'])->name('records.emails.upload');
    Route::get('/admin/records/emails/{id}', [EmailCaptureController::class, 'show'])->name('records.emails.show')->where('id', '[0-9]+');
    Route::post('/admin/records/emails/{id}/classify', [EmailCaptureController::class, 'classify'])->name('records.emails.classify')->where('id', '[0-9]+');
    Route::post('/admin/records/emails/{id}/declare', [EmailCaptureController::class, 'declareRecord'])->name('records.emails.declare')->where('id', '[0-9]+');

    // Compliance reporting (P2.8)
    Route::get('/admin/records/compliance', [ComplianceController::class, 'index'])->name('records.compliance.index');
    Route::get('/admin/records/compliance/create', [ComplianceController::class, 'create'])->name('records.compliance.create');
    Route::post('/admin/records/compliance', [ComplianceController::class, 'store'])->name('records.compliance.store');
    Route::get('/admin/records/compliance/{id}', [ComplianceController::class, 'show'])->name('records.compliance.show')->where('id', '[0-9]+');
    Route::post('/admin/records/compliance/{id}/run-checks', [ComplianceController::class, 'runChecks'])->name('records.compliance.run-checks')->where('id', '[0-9]+');
    Route::post('/admin/records/compliance/{id}/finalize', [ComplianceController::class, 'finalize'])->name('records.compliance.finalize')->where('id', '[0-9]+');

    // Classification rules engine (P4.2)
    Route::get('/admin/records/classification', [ClassificationController::class, 'index'])->name('records.classification.index');
    Route::get('/admin/records/classification/create', [ClassificationController::class, 'create'])->name('records.classification.create');
    Route::post('/admin/records/classification', [ClassificationController::class, 'store'])->name('records.classification.store');
    Route::post('/admin/records/classification/run-batch', [ClassificationController::class, 'runBatch'])->name('records.classification.run-batch');
    Route::post('/admin/records/classification/classify-io/{ioId}', [ClassificationController::class, 'classifyIO'])->name('records.classification.classify-io')->where('ioId', '[0-9]+');
    Route::get('/admin/records/classification/{id}', [ClassificationController::class, 'show'])->name('records.classification.show')->where('id', '[0-9]+');
    Route::get('/admin/records/classification/{id}/edit', [ClassificationController::class, 'edit'])->name('records.classification.edit')->where('id', '[0-9]+');
    Route::put('/admin/records/classification/{id}', [ClassificationController::class, 'update'])->name('records.classification.update')->where('id', '[0-9]+');
    Route::delete('/admin/records/classification/{id}', [ClassificationController::class, 'destroy'])->name('records.classification.destroy')->where('id', '[0-9]+');
    Route::post('/admin/records/classification/{id}/test', [ClassificationController::class, 'testRule'])->name('records.classification.test')->where('id', '[0-9]+');
});
