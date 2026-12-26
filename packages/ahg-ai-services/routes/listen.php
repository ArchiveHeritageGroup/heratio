<?php

use AhgAiServices\Controllers\ListenController;
use Illuminate\Support\Facades\Route;

/*
| heratio#1853 - listen to descriptions and transcriptions.
| The record gates run in ListenService::resolveRecord; ODRL 'use' runs here,
| as on the description page. The audio route calls the AI gateway, so it is
| throttled per visitor.
*/
Route::prefix('listen/{slug}')->middleware('odrl:use')->where(['slug' => '[a-z0-9][a-z0-9-]*'])->group(function () {
    Route::get('/script', [ListenController::class, 'script'])->name('listen.script');
    Route::get('/audio', [ListenController::class, 'audio'])->name('listen.audio')->middleware('throttle:120,1');
});

Route::middleware(['auth', 'admin'])->prefix('admin/ai/listen')->group(function () {
    Route::get('/voices', [ListenController::class, 'voices'])->name('admin.ai.listen.voices');
    Route::post('/voices', [ListenController::class, 'saveVoices'])->name('admin.ai.listen.voices.save');
});
