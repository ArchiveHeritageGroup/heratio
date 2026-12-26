<?php

/**
 * heratio#1855 - manifest and decision exchange over the API (/api/v2/transfer/*).
 * Key + scope auth as for every Heratio API route; the controller also checks
 * that the caller may act for the transferring body.
 */

use AhgTransfer\Controllers\TransferApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v2/transfer')->middleware(['api.cors', 'api.ratelimit', 'api.log'])->group(function () {
    Route::post('offers', [TransferApiController::class, 'submit'])->middleware('api.auth:write');
    Route::get('offers', [TransferApiController::class, 'index'])->middleware('api.auth:read');
    Route::get('offers/{reference}', [TransferApiController::class, 'decision'])->middleware('api.auth:read')->where('reference', '[A-Za-z0-9_-]+');
    Route::post('offers/{reference}/lines/{lineNo}/answer', [TransferApiController::class, 'answer'])->middleware('api.auth:write')->where(['reference' => '[A-Za-z0-9_-]+', 'lineNo' => '[0-9]+']);
});
