<?php

/*
| Decision records admin (heratio#1851): reports, review bundles, systems,
| legal holds, disposal and handover. Administrators only, like records
| management.
*/

use AhgDecisionRecords\Controllers\DecisionAdminController as Admin;
use AhgDecisionRecords\Controllers\DecisionRecordsController as Records;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'admin'])->prefix('admin/decision-records')->name('decision-records.')->group(function () {
    Route::get('/', [Records::class, 'index'])->name('index');
    Route::get('/requests/{id}', [Records::class, 'show'])->name('show')->whereNumber('id');
    Route::get('/requests/{id}/bundle', [Records::class, 'bundle'])->name('bundle')->whereNumber('id');
    Route::get('/bundle/subject', [Records::class, 'subjectBundle'])->name('bundle.subject');
    Route::get('/records/{recordId}/linked-data', [Records::class, 'linkedData'])->name('linked-data')->whereNumber('recordId');

    Route::get('/systems', [Admin::class, 'systems'])->name('systems');
    Route::get('/systems/create', [Admin::class, 'createSystem'])->name('systems.create');
    Route::post('/systems', [Admin::class, 'storeSystem'])->name('systems.store');
    Route::get('/systems/{id}/edit', [Admin::class, 'editSystem'])->name('systems.edit')->whereNumber('id');
    Route::put('/systems/{id}', [Admin::class, 'updateSystem'])->name('systems.update')->whereNumber('id');

    Route::get('/holds', [Admin::class, 'holds'])->name('holds');
    Route::post('/holds', [Admin::class, 'placeHold'])->name('holds.place');
    Route::post('/holds/{id}/release', [Admin::class, 'releaseHold'])->name('holds.release')->whereNumber('id');
    Route::post('/records/{recordId}/dispose', [Admin::class, 'dispose'])->name('dispose')->whereNumber('recordId');

    Route::get('/handover', [Admin::class, 'handoverForm'])->name('handover');
    Route::post('/handover', [Admin::class, 'handover'])->name('handover.store');
});
