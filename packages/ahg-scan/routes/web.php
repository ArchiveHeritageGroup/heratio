<?php

/**
 * ahg-scan routes - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

use AhgScan\Controllers\DriveIngestController;
use AhgScan\Controllers\ScanDashboardController;
use AhgScan\Controllers\ScanFolderController;
use AhgScan\Controllers\ScanInboxController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin/scan')->name('scan.')->group(function () {
    Route::get('/', [ScanDashboardController::class, 'index'])->name('dashboard');

    Route::get('/folders', [ScanFolderController::class, 'index'])->name('folders.index');
    Route::get('/folders/create', [ScanFolderController::class, 'create'])->name('folders.create');
    Route::post('/folders', [ScanFolderController::class, 'store'])->name('folders.store');
    Route::get('/folders/{id}/edit', [ScanFolderController::class, 'edit'])->name('folders.edit');
    Route::put('/folders/{id}', [ScanFolderController::class, 'update'])->name('folders.update');
    Route::delete('/folders/{id}', [ScanFolderController::class, 'destroy'])->name('folders.destroy');
    Route::post('/folders/{id}/run', [ScanFolderController::class, 'runNow'])->name('folders.run');

    Route::get('/inbox', [ScanInboxController::class, 'index'])->name('inbox.index');
    Route::get('/inbox/{id}', [ScanInboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/{id}/retry', [ScanInboxController::class, 'retry'])->name('inbox.retry');
    Route::post('/inbox/{id}/discard', [ScanInboxController::class, 'discard'])->name('inbox.discard');
    Route::post('/inbox/{id}/release-rights', [ScanInboxController::class, 'releaseRights'])->name('inbox.releaseRights');
    Route::post('/inbox/{id}/restore', [ScanInboxController::class, 'restore'])->name('inbox.restore');
    Route::post('/inbox/bulk', [ScanInboxController::class, 'bulk'])->name('inbox.bulk');

    // heratio#1833: shared drive crawl, report, review and ingest.
    Route::get('/drive', [DriveIngestController::class, 'index'])->name('drive.index');
    Route::post('/drive', [DriveIngestController::class, 'store'])->name('drive.store');
    Route::post('/drive/settings', [DriveIngestController::class, 'settings'])->name('drive.settings');
    Route::get('/drive/{id}', [DriveIngestController::class, 'show'])->name('drive.show')->whereNumber('id');
    Route::post('/drive/{id}/resume', [DriveIngestController::class, 'resume'])->name('drive.resume')->whereNumber('id');
    Route::post('/drive/{id}/pii', [DriveIngestController::class, 'pii'])->name('drive.pii')->whereNumber('id');
    Route::get('/drive/{id}/csv', [DriveIngestController::class, 'csv'])->name('drive.csv')->whereNumber('id');
    Route::get('/drive/{id}/review', [DriveIngestController::class, 'review'])->name('drive.review')->whereNumber('id');
    Route::post('/drive/{id}/review', [DriveIngestController::class, 'decide'])->name('drive.decide')->whereNumber('id');
    Route::post('/drive/{id}/ingest', [DriveIngestController::class, 'ingest'])->name('drive.ingest')->whereNumber('id');
    Route::get('/drive/{id}/progress', [DriveIngestController::class, 'progress'])->name('drive.progress')->whereNumber('id');
    // heratio#1833 item 3: classifier proposals (rules first, then the gateway), accepted by a person.
    Route::post('/drive/classify-settings', [\AhgScan\Controllers\DriveClassifyController::class, 'settings'])->name('drive.classify.settings');
    Route::post('/drive/{id}/classify', [\AhgScan\Controllers\DriveClassifyController::class, 'start'])->name('drive.classify')->whereNumber('id');
    Route::get('/drive/{id}/proposals', [\AhgScan\Controllers\DriveClassifyController::class, 'proposals'])->name('drive.proposals')->whereNumber('id');
    Route::post('/drive/{id}/proposals/accept', [\AhgScan\Controllers\DriveClassifyController::class, 'accept'])->name('drive.proposals.accept')->whereNumber('id');
});
