<?php

/*
| Reparative description review (heratio#1862).
| Review, scans, notes and reports: staff who may edit records (acl:update).
| Guideline packs, import and export, settings: administrators.
*/

use AhgReparative\Controllers\ContentNoteController as Notes;
use AhgReparative\Controllers\PackController as Packs;
use AhgReparative\Controllers\ReportController as Reports;
use AhgReparative\Controllers\ReviewController as Review;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'acl:update'])->prefix('admin/reparative')->name('reparative.')->group(function () {
    Route::get('/', [Review::class, 'index'])->name('index');
    Route::post('/scan', [Review::class, 'scan'])->name('scan');
    Route::get('/queue', [Review::class, 'queue'])->name('queue');
    Route::get('/matches/{match}', [Review::class, 'show'])->name('match')->whereNumber('match');
    Route::post('/matches/{match}/decide', [Review::class, 'decide'])->name('decide')->whereNumber('match');
    Route::post('/matches/{match}/suggest', [Review::class, 'suggest'])->name('suggest')->whereNumber('match');
    Route::get('/history/{type}/{entity}', [Review::class, 'history'])->name('history')->whereNumber('entity');

    Route::get('/notes', [Notes::class, 'index'])->name('notes');
    Route::post('/notes', [Notes::class, 'store'])->name('notes.store');
    Route::put('/notes/{note}', [Notes::class, 'update'])->name('notes.update')->whereNumber('note');
    Route::delete('/notes/{note}', [Notes::class, 'destroy'])->name('notes.destroy')->whereNumber('note');

    Route::get('/reports', [Reports::class, 'index'])->name('reports');
    Route::get('/reports/audit.csv', [Reports::class, 'auditCsv'])->name('reports.audit');
    Route::get('/export/{type}/{entity}/{format}', [Reports::class, 'export'])->name('export')->whereNumber('entity');
});

Route::middleware(['web', 'admin'])->prefix('admin/reparative')->name('reparative.')->group(function () {
    Route::get('/packs', [Packs::class, 'index'])->name('packs');
    Route::get('/packs/create', [Packs::class, 'create'])->name('packs.create');
    Route::post('/packs', [Packs::class, 'store'])->name('packs.store');
    Route::get('/packs/import', [Packs::class, 'importForm'])->name('packs.import');
    Route::post('/packs/import', [Packs::class, 'import'])->name('packs.import.store');
    Route::post('/packs/sync', [Packs::class, 'sync'])->name('packs.sync');
    Route::get('/packs/{pack}', [Packs::class, 'show'])->name('packs.show')->whereNumber('pack');
    Route::get('/packs/{pack}/edit', [Packs::class, 'edit'])->name('packs.edit')->whereNumber('pack');
    Route::put('/packs/{pack}', [Packs::class, 'update'])->name('packs.update')->whereNumber('pack');
    Route::get('/packs/{pack}/export/{format}', [Packs::class, 'export'])->name('packs.export')->whereNumber('pack');
    Route::post('/packs/{pack}/rules', [Packs::class, 'storeRule'])->name('rules.store')->whereNumber('pack');
    Route::get('/packs/{pack}/rules/{rule}/edit', [Packs::class, 'editRule'])->name('rules.edit')->whereNumber(['pack', 'rule']);
    Route::put('/packs/{pack}/rules/{rule}', [Packs::class, 'updateRule'])->name('rules.update')->whereNumber(['pack', 'rule']);
    Route::delete('/packs/{pack}/rules/{rule}', [Packs::class, 'destroyRule'])->name('rules.destroy')->whereNumber(['pack', 'rule']);
    Route::get('/settings', [Packs::class, 'settings'])->name('settings');
    Route::put('/settings', [Packs::class, 'saveSettings'])->name('settings.update');
});
