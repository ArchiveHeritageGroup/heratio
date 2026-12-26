<?php

/**
 * heratio#1855 - transfer offer and selection, web routes.
 *
 * Every path has at least two segments, so the /{slug} catch-all never sees it.
 * Archive and department users share the routes; TransferController checks
 * who may act on each offer (AhgTransfer\Support\TransferAccess).
 */

use AhgTransfer\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('transfer/offers')->name('transfer.')->group(function () {
    Route::get('/', [TransferController::class, 'index'])->name('index');
    Route::get('/add', [TransferController::class, 'create'])->name('create');
    Route::post('/add', [TransferController::class, 'store'])->name('store');
    Route::get('/report', [TransferController::class, 'report'])->name('report');
    Route::get('/{id}', [TransferController::class, 'show'])->name('show')->where('id', '[0-9]+');
    Route::get('/{id}/decision.json', [TransferController::class, 'decisionFile'])->name('decision-file')->where('id', '[0-9]+');
    Route::post('/{id}/lines/{line}/decide', [TransferController::class, 'decideLine'])->name('decide-line')->where(['id' => '[0-9]+', 'line' => '[0-9]+']);
    Route::post('/{id}/lines/{line}/answer', [TransferController::class, 'answer'])->name('answer')->where(['id' => '[0-9]+', 'line' => '[0-9]+']);
    Route::post('/{id}/send-decision', [TransferController::class, 'sendDecision'])->name('send-decision')->where('id', '[0-9]+');
    Route::post('/{id}/package', [TransferController::class, 'package'])->name('package')->where('id', '[0-9]+');
    Route::post('/{id}/transmit', [TransferController::class, 'transmit'])->name('transmit')->where('id', '[0-9]+');
    Route::post('/{id}/receive', [TransferController::class, 'receive'])->name('receive')->where('id', '[0-9]+');
    Route::post('/{id}/issues/{issue}/resolve', [TransferController::class, 'resolveIssue'])->name('resolve-issue')->where(['id' => '[0-9]+', 'issue' => '[0-9]+']);
    Route::post('/{id}/close-receipt', [TransferController::class, 'closeReceipt'])->name('close-receipt')->where('id', '[0-9]+');
    Route::post('/{id}/ingest', [TransferController::class, 'ingest'])->name('ingest')->where('id', '[0-9]+');
});

// heratio#1855: set-up of bodies, destinations and records officers (administrators only).
Route::middleware(['auth', 'admin'])->prefix('transfer/setup')->name('transfer.setup')->group(function () {
    Route::get('/', [\AhgTransfer\Controllers\TransferSetupController::class, 'index']);
    Route::post('/bodies', [\AhgTransfer\Controllers\TransferSetupController::class, 'saveBody'])->name('.bodies.store');
    Route::post('/destinations', [\AhgTransfer\Controllers\TransferSetupController::class, 'saveDestination'])->name('.destinations.store');
    Route::post('/bodies/{body}/officers', [\AhgTransfer\Controllers\TransferSetupController::class, 'addOfficer'])->name('.officers.add')->whereNumber('body');
    Route::delete('/bodies/{body}/officers/{user}', [\AhgTransfer\Controllers\TransferSetupController::class, 'removeOfficer'])->name('.officers.remove')->whereNumber(['body', 'user']);
});
