<?php

use AhgCondition\Controllers\ConditionSyncApiController as Sync;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Condition sync API (ConAss to Heratio, version 1)
|--------------------------------------------------------------------------
| Server to server only: a key with the condition-sync scope, which only an
| administrator or editor can issue. No session, so no browser can use it.
| Files (photos, reports) are multipart; PHP does not read multipart bodies
| on PUT, so those two also accept POST (or POST with _method=PUT).
| Throttled apart from the public API.
*/
Route::prefix('api/v2/condition-sync')
    ->middleware(['api.cors', 'api.auth:condition-sync', 'throttle:600,1', 'api.log'])
    ->group(function () {
        Route::put('templates/{code}', [Sync::class, 'putTemplate']);
        Route::get('templates/{code}', [Sync::class, 'getTemplate']);
        Route::put('profiles/{externalId}', [Sync::class, 'putProfile']);
        Route::put('profiles/{externalId}/surveys/{surveyExternalId}', [Sync::class, 'putSurvey']);
        Route::match(['put', 'post'], 'profiles/{externalId}/reports/{reportExternalId}', [Sync::class, 'putReport']);
        Route::put('assessments/{externalId}', [Sync::class, 'putAssessment']);
        Route::match(['put', 'post'], 'assessments/{externalId}/photos/{photoExternalId}', [Sync::class, 'putPhoto']);
        Route::get('status', [Sync::class, 'status']);
    });
