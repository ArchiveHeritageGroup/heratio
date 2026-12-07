<?php

use Illuminate\Support\Facades\Route;

// #1281: configurable label/barcode sheet templates (admin designer).
// Registered under /admin/... so it can't be swallowed by /label/{slug} below.
Route::middleware(['web', 'auth', 'admin'])->prefix('admin/label/templates')->name('ahglabel.templates.')->group(function () {
    Route::get('/', [\AhgLabel\Controllers\LabelTemplateController::class, 'index'])->name('index');
    Route::get('/new', [\AhgLabel\Controllers\LabelTemplateController::class, 'create'])->name('create');
    Route::post('/', [\AhgLabel\Controllers\LabelTemplateController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [\AhgLabel\Controllers\LabelTemplateController::class, 'edit'])->where('id', '[0-9]+')->name('edit');
    Route::put('/{id}', [\AhgLabel\Controllers\LabelTemplateController::class, 'update'])->where('id', '[0-9]+')->name('update');
    Route::delete('/{id}', [\AhgLabel\Controllers\LabelTemplateController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/label/{slug}', [\AhgLabel\Controllers\LabelController::class, 'index'])->name('ahglabel.index');
    Route::post('/label/generate', [\AhgLabel\Controllers\LabelController::class, 'generate'])->name('ahglabel.generate');
    Route::post('/label/batch-print', [\AhgLabel\Controllers\LabelController::class, 'batchPrint'])->name('ahglabel.batch');
});

// Storage containers. Staff-facing: a QR on a box is scanned in a store room by
// someone who works there, and the holdings list must not become a way for an
// anonymous visitor to enumerate what is in the building.
//
// Under /admin/storage/ rather than /storage/ for two reasons that both bite
// silently. nginx denies ^/storage/ on every instance because that is Laravel's
// own storage directory, so a /storage route 403s before it ever reaches PHP.
// And a single-segment /containers would be swallowed by the /{slug} record
// catch-all, whose exclusion list lives in a locked path.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/storage/containers', [\AhgLabel\Controllers\ContainerController::class, 'index'])->name('ahglabel.containers');
    Route::get('/admin/storage/container/{id}', [\AhgLabel\Controllers\ContainerController::class, 'show'])->where('id', '[0-9]+')->name('ahglabel.container');
    Route::match(['get', 'post'], '/admin/storage/containers/labels', [\AhgLabel\Controllers\ContainerController::class, 'print'])->name('ahglabel.container.labels');
});

// Barcode scanning: look up what a label points at, confirm a location, or
// move an artwork or box by scanning it and then a location label. Staff only,
// like the rest of the storage surface. On by default: printing labels that
// nothing can read back would be the broken half of a loop.
Route::middleware(['web', 'auth', 'staff'])->group(function () {
    Route::get('/admin/storage/scan', [\AhgLabel\Controllers\ScanController::class, 'index'])->name('ahglabel.scan');
    Route::post('/admin/storage/scan', [\AhgLabel\Controllers\ScanController::class, 'scan'])->name('ahglabel.scan.post');
    Route::get('/admin/storage/location-labels', [\AhgLabel\Controllers\ContainerController::class, 'locationLabels'])->name('ahglabel.location.labels');
});
