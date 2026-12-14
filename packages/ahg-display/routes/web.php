<?php

use AhgDisplay\Controllers\DisplayController;
use AhgDisplay\Controllers\DisplayAdminController;
use AhgDisplay\Controllers\DisplayBrowseSettingsController;
use Illuminate\Support\Facades\Route;

// Public browse routes
Route::match(['GET', 'POST'], '/glam/browse', [DisplayController::class, 'browse'])->name('glam.browse');
// The relationship explorer for one collection and everything in it (two segments,
// so the /{slug} catch-all never sees it).
Route::get('/explore/{slug}', [DisplayController::class, 'exploreCollection'])->name('explore.collection')->where('slug', '[a-z0-9][a-z0-9-]*');
Route::match(['GET', 'POST'], '/glam/browseAjax', [DisplayController::class, 'browseAjax'])->name('glam.browse.ajax');
// Rate-limited: the two most expensive public pages (limiter in AppServiceProvider), and
// sign-in only unless heratio.guest_exports allows guests.
$glamHeavy = config('heratio.guest_exports') ? ['throttle:glamHeavy'] : ['auth', 'throttle:glamHeavy'];
Route::get('/glam/print', [DisplayController::class, 'printView'])->name('glam.print')->middleware($glamHeavy);
Route::get('/glam/exportCsv', [DisplayController::class, 'exportCsv'])->name('glam.export.csv')->middleware($glamHeavy);

// informationobject/browse handled by ahg-information-object-manage package

// Admin routes (require auth)
Route::middleware('admin')->group(function () {
    Route::match(['GET', 'POST'], '/glam', [DisplayAdminController::class, 'index'])->name('glam.index');
    Route::match(['GET', 'POST'], '/glam/profiles', [DisplayAdminController::class, 'profiles'])->name('glam.profiles');
    Route::match(['GET', 'POST'], '/glam/levels', [DisplayAdminController::class, 'levels'])->name('glam.levels');
    Route::match(['GET', 'POST'], '/glam/fields', [DisplayAdminController::class, 'fields'])->name('glam.fields');
    // Writes, so POST only (a GET with parameters used to change data).
    Route::post('/glam/setType', [DisplayAdminController::class, 'setType'])->name('glam.set.type');
    Route::post('/glam/assignProfile', [DisplayAdminController::class, 'assignProfile'])->name('glam.assign.profile');
    Route::match(['GET', 'POST'], '/glam/bulkSetType', [DisplayAdminController::class, 'bulkSetType'])->name('glam.bulk.set.type');
    Route::post('/glam/changeType', [DisplayAdminController::class, 'changeType'])->name('glam.change.type');
    Route::match(['GET', 'POST'], '/glam/settings', [DisplayBrowseSettingsController::class, 'browseSettings'])->name('glam.browse.settings');
    Route::post('/glam/toggleGlamBrowse', [DisplayBrowseSettingsController::class, 'toggleGlamBrowse'])->name('glam.toggle');
    Route::post('/glam/saveBrowseSettings', [DisplayBrowseSettingsController::class, 'saveBrowseSettings'])->name('glam.save.settings');
    Route::get('/glam/getBrowseSettings', [DisplayBrowseSettingsController::class, 'getBrowseSettings'])->name('glam.get.settings');
    Route::post('/glam/resetBrowseSettings', [DisplayBrowseSettingsController::class, 'resetBrowseSettings'])->name('glam.reset.settings');
    Route::get('/glam/browse-embedded', [DisplayController::class, 'browseEmbedded'])->name('glam.browse.embedded');
    Route::get('/glam/reindex', [DisplayController::class, 'reindex'])->name('glam.reindex');
    Route::get('/glam/search', [DisplayController::class, 'glamSearch'])->name('glam.search');
    Route::get('/glam/treeview', [DisplayController::class, 'treeviewPage'])->name('glam.treeview');
});

