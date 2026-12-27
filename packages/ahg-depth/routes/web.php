<?php

/*
| Depth pop-out for photographs (heratio#1857).
| The depth map itself: public route, the image's own access rules apply in
| the controller (404 when withheld). Review, batches and uploads: staff who
| may edit records (acl:update). Settings: administrators.
*/

use AhgDepth\Controllers\DepthAdminController as Admin;
use AhgDepth\Controllers\DepthMapController as Map;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'throttle:120,1'])->group(function () {
    Route::get('/digitalobject/{id}/depth-map', [Map::class, 'map'])->name('depth.map')->whereNumber('id');
});

Route::middleware(['web', 'auth', 'acl:update'])->prefix('admin/depth')->name('depth.admin.')->group(function () {
    Route::get('/', [Admin::class, 'index'])->name('index');
    Route::post('/batch', [Admin::class, 'queueBatch'])->name('batch');
    Route::get('/image/{id}', [Admin::class, 'show'])->name('show')->whereNumber('id');
    Route::post('/image/{id}/generate', [Admin::class, 'generate'])->name('generate')->whereNumber('id');
    Route::post('/image/{id}/upload', [Admin::class, 'upload'])->name('upload')->whereNumber('id');
    Route::post('/image/{id}/review', [Admin::class, 'review'])->name('review')->whereNumber('id');
    Route::delete('/image/{id}', [Admin::class, 'destroy'])->name('destroy')->whereNumber('id');
});

Route::middleware(['web', 'admin'])->prefix('admin/depth')->name('depth.admin.')->group(function () {
    Route::get('/settings', [Admin::class, 'settings'])->name('settings');
    Route::put('/settings', [Admin::class, 'saveSettings'])->name('settings.update');
});
