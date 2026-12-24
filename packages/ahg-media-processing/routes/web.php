<?php

use AhgMediaProcessing\Controllers\MediaProcessingController;
use Illuminate\Support\Facades\Route;

Route::middleware('admin')->group(function () {
    Route::get('/admin/media-processing', [MediaProcessingController::class, 'index'])
        ->name('media-processing.index');

    Route::post('/admin/media-processing/{id}/regenerate', [MediaProcessingController::class, 'regenerate'])
        ->name('media-processing.regenerate')
        ->where('id', '[0-9]+');

    Route::post('/admin/media-processing/batch', [MediaProcessingController::class, 'batchRegenerate'])
        ->name('media-processing.batch-regenerate');

    Route::match(['get', 'post'], '/admin/media-processing/watermark', [MediaProcessingController::class, 'watermarkSettings'])
        ->name('media-processing.watermark-settings');
});

// heratio#1834: copies of a master file issued for release (redacted, watermarked).
Route::middleware(['auth', 'acl:update'])->group(function () {
    Route::post('/digitalobject/{id}/copies/redacted', [\AhgMediaProcessing\Controllers\DocumentCopyController::class, 'issueRedacted'])
        ->name('io.digitalobject.copies.redacted')->whereNumber('id');
    Route::post('/digitalobject/{id}/copies/watermarked', [\AhgMediaProcessing\Controllers\DocumentCopyController::class, 'issueWatermarked'])
        ->name('io.digitalobject.copies.watermarked')->whereNumber('id');
    Route::get('/digitalobject/{id}/copies/{copy}/download', [\AhgMediaProcessing\Controllers\DocumentCopyController::class, 'download'])
        ->name('io.digitalobject.copies.download')->whereNumber('id')->whereNumber('copy');
});

// heratio#1834: the document view of a master file.
Route::middleware('auth')->group(function () {
    $ctl = \AhgMediaProcessing\Controllers\DocumentController::class;
    Route::get('/digitalobject/{id}/document', [$ctl, 'show'])->name('media.document')->whereNumber('id')->middleware('acl:read');
    Route::post('/digitalobject/{id}/document/restore', [$ctl, 'restore'])->name('media.document.restore')->whereNumber('id')->middleware(['acl:update', 'record.unlocked:object']);
    Route::post('/digitalobject/{id}/document/break-lock', [$ctl, 'breakLock'])->name('media.document.break-lock')->whereNumber('id')->middleware('admin');
    Route::post('/digitalobject/{id}/document/state', [$ctl, 'state'])->name('media.document.state')->whereNumber('id')->middleware('acl:update');
    Route::post('/digitalobject/{id}/document/regenerate', [$ctl, 'regenerate'])->name('media.document.regenerate')->whereNumber('id')->middleware('acl:update');
});
