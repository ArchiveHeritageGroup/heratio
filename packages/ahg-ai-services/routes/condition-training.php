<?php

use AhgAiServices\Controllers\ConditionTrainingController;
use Illuminate\Support\Facades\Route;

/*
| AI condition model training - consent records and dataset packages.
| Admin only. There is deliberately no "start training" route: the AI gateway
| has no condition-model training endpoint (see ConditionTrainingService).
*/
Route::middleware(['auth', 'admin'])->prefix('admin/ai/condition')->group(function () {
    Route::get('/api/training/status', [ConditionTrainingController::class, 'status'])->name('admin.ai.condition.api.training.status');
    Route::get('/api/training/datasets', [ConditionTrainingController::class, 'datasets'])->name('admin.ai.condition.api.training.datasets');
    Route::post('/api/training/datasets', [ConditionTrainingController::class, 'buildDataset'])->name('admin.ai.condition.api.training.datasets.build');
    Route::get('/api/training/datasets/{id}/download', [ConditionTrainingController::class, 'downloadDataset'])->name('admin.ai.condition.api.training.datasets.download')->whereNumber('id');

    Route::post('/client/upload-consent', [ConditionTrainingController::class, 'uploadConsent'])->name('settings.ai-condition.client.upload-consent');
    Route::post('/client/approve-training', [ConditionTrainingController::class, 'approveTraining'])->name('settings.ai-condition.client.approve-training');
    Route::post('/client/push-training', [ConditionTrainingController::class, 'pushTraining'])->name('settings.ai-condition.client.push-training');
    Route::get('/client/consent/{id}/document', [ConditionTrainingController::class, 'consentDocument'])->name('settings.ai-condition.client.consent-document')->whereNumber('id');
});
