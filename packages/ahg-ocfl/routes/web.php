<?php

/**
 * ahg-ocfl web routes - Import OCFL screen (heratio#1789).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use AhgOcfl\Controllers\OcflImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'acl:import'])->prefix('ingest/ocfl')->group(function () {
    Route::get('/', [OcflImportController::class, 'index'])->name('ingest.ocfl');
    Route::post('/import', [OcflImportController::class, 'import'])->name('ingest.ocfl.import');
});
