<?php
/**
 * Heratio - provable archive routes (heratio#1850).
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

use AhgAiCompliance\Controllers\EvidenceController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    // Public: what is recorded, what is not, and how to verify it.
    Route::get('/evidence/about', [EvidenceController::class, 'about'])->name('ai-evidence.about');
    // Public: the stand-alone verifier page, served as-is (it runs offline too).
    Route::get('/evidence/verifier', [EvidenceController::class, 'verifier'])->name('ai-evidence.verifier');
    // Staff, or visitors when the institution allows it (checked in the controller).
    Route::get('/evidence/record/{slug}/bundle', [EvidenceController::class, 'recordBundle'])
        ->where('slug', '[A-Za-z0-9_\-]+')->middleware('throttle:30,1')->name('ai-evidence.bundle');
    Route::get('/evidence/bundle', [EvidenceController::class, 'selectionBundle'])->middleware(['auth', 'throttle:30,1'])->name('ai-evidence.selection');
});

Route::middleware(['web', 'auth', 'admin'])->prefix('admin/ai-compliance')->group(function () {
    Route::get('/evidence', [EvidenceController::class, 'settings'])->name('ai-evidence.settings');
    Route::post('/evidence', [EvidenceController::class, 'saveSettings'])->name('ai-evidence.settings.save');
});
