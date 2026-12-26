<?php

/*
|--------------------------------------------------------------------------
| Decision records capture API (heratio#1851)
|--------------------------------------------------------------------------
| Server to server: a key with the decision-capture scope, which only an
| administrator or editor can issue (keys are capped at their creator's
| scopes, re-read on every request). One
| request (intake) or one decision per call; each is chained and signed on
| receipt and the signed receipt is returned.
*/

use AhgDecisionRecords\Controllers\CaptureApiController as Capture;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v2/decision-records')
    ->middleware(['api.cors', 'api.auth:decision-capture', 'throttle:1200,1', 'api.log'])
    ->group(function () {
        Route::post('requests', [Capture::class, 'intake'])->name('api.decision-records.intake');
        Route::post('decisions', [Capture::class, 'decision'])->name('api.decision-records.decision');
        Route::get('requests/{system}/{ref}', [Capture::class, 'show'])->name('api.decision-records.show')
            ->where('ref', '.+');
    });
