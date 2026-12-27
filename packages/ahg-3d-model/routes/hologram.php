<?php

use Ahg3dModel\Controllers\HologramExportController;
use Illuminate\Support\Facades\Route;

/*
| heratio#1859 - hologram export of 3D models (Pepper's ghost, pyramid, LED fan
| videos, light-field quilt image). Signed-in users only; the controller runs
| the record-access and ODRL "reproduce" rules on every action, and only the
| owner (or staff) sees, downloads or deletes an export. Renders are queued.
*/
Route::middleware(['web', 'auth'])->prefix('3d-models')->group(function () {
    Route::get('/{modelId}/hologram', [HologramExportController::class, 'index'])
        ->whereNumber('modelId')->name('ahg.3d.hologram.index');
    Route::post('/{modelId}/hologram', [HologramExportController::class, 'store'])
        ->whereNumber('modelId')->middleware('throttle:10,1')->name('ahg.3d.hologram.store');
    Route::get('/hologram/{id}/status', [HologramExportController::class, 'status'])
        ->whereNumber('id')->name('ahg.3d.hologram.status');
    Route::get('/hologram/{id}/download', [HologramExportController::class, 'download'])
        ->whereNumber('id')->name('ahg.3d.hologram.download');
    Route::post('/hologram/{id}/delete', [HologramExportController::class, 'destroy'])
        ->whereNumber('id')->name('ahg.3d.hologram.destroy');
});
