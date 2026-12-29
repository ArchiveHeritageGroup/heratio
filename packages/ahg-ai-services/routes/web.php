<?php

use Illuminate\Support\Facades\DB;

use AhgAiServices\Controllers\AiAdminController;
use AhgAiServices\Controllers\AiBatchController;
use AhgAiServices\Controllers\ConditionAiController;
use AhgAiServices\Controllers\DonutController;
use AhgAiServices\Controllers\HtrController;
use AhgAiServices\Controllers\NerController;
use AhgAiServices\Controllers\SuggestController;
use AhgAiServices\Controllers\FsIndexerController;
use AhgAiServices\Controllers\PhaseOneController;
use AhgAiServices\Controllers\SuggestedConnectionsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI Services Routes
|--------------------------------------------------------------------------
| All routes require authentication via 'auth' middleware.
| Admin routes are under /admin/ai prefix.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin/ai')->group(function () {
    // Invoice / purchase-order fields from a record's PDF, grounded in the
    // document, with the PO match (DocumentFieldExtractor).
    Route::get('/document-fields/{slug}', function (string $slug) {
        $io = DB::table('slug')->join('information_object_i18n as i', 'i.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->first(['slug.object_id as id', 'slug.slug', 'i.title']);
        abort_if(! $io, 404);
        $x = app(\AhgAiServices\Services\DocumentFieldExtractor::class);
        $fields = $x->fieldsOf((int) $io->id);
        $match = isset($fields['po_number']) ? $x->match((int) $io->id) : null;
        $poSlug = isset($match['po_io']) ? DB::table('slug')->where('object_id', $match['po_io'])->value('slug') : null;

        return view('ahg-ai-services::document-fields', compact('io', 'fields', 'match', 'poSlug'));
    })->name('admin.ai.document-fields');
    Route::post('/document-fields/{slug}', function (string $slug) {
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        abort_if($id <= 0, 404);
        $x = app(\AhgAiServices\Services\DocumentFieldExtractor::class);
        $r = $x->extract($id, auth()->id());
        $msg = $r['error'] ?? __(':n field(s) read from the document and kept; :d not found in its text and dropped.', ['n' => $r['saved'], 'd' => count($r['dropped'])]);

        // A document captured from SharePoint gets its fields back in the library's columns.
        $sp = null;
        if (! isset($r['error']) && class_exists(\AhgSharePoint\Services\SharePointWriteBackService::class)) {
            try {
                $wb = app(\AhgSharePoint\Services\SharePointWriteBackService::class);
                if ($wb->locate($id)) {
                    $m = $x->match($id);
                    $matchText = match ($m['status']) {
                        'matched' => 'Matches '.$m['po_number'].' ('.$m['invoice_total'].')',
                        'totals_differ' => 'Differs from '.$m['po_number'].': invoice '.$m['invoice_total'].', order '.$m['po_total'],
                        'po_not_found' => $m['po_number'].' not found',
                        'delivered' => 'Delivered against '.$m['po_number'],
                        'delivered_po_not_found' => 'Delivered against '.$m['po_number'].' (order not found)',
                        default => null,
                    };
                    $written = $wb->writeFields($id, $r['fields'], $matchText);
                    $sp = $written ? __('Written back to SharePoint: :cols.', ['cols' => implode(', ', array_keys($written))]) : null;
                }
            } catch (\Throwable $e) {
                $sp = __('SharePoint write-back failed: :e', ['e' => substr($e->getMessage(), 0, 200)]);
            }
        }

        return redirect()->route('admin.ai.document-fields', $slug)->with(isset($r['error']) ? 'error' : 'success', $msg.($sp ? ' '.$sp : ''))
            ->with('dropped', $r['dropped'] ?? []);
    })->name('admin.ai.document-fields.extract');

    // Per-page document type and privacy screening, rolled up to the record
    // (heratio#1584).
    Route::get('/pages/{slug}', function (string $slug) {
        $io = DB::table('slug')->join('information_object_i18n as i', 'i.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->first(['slug.object_id as id', 'slug.slug', 'i.title']);
        abort_if(! $io, 404);
        $pc = app(\AhgAiServices\Services\PageClassifier::class);
        $segments = $pc->segments((int) $io->id);
        $rollup = \AhgAiServices\Services\PageClassifier::rollup($segments);
        $types = \AhgAiServices\Services\PageClassifier::types();
        $master = class_exists(\AhgInformationObjectManage\Services\RedactionRenderService::class)
            ? app(\AhgInformationObjectManage\Services\RedactionRenderService::class)->defaultMaster((int) $io->id) : null;
        $pdfUrl = $master ? url(rtrim((string) $master->path, '/').'/'.$master->name) : null;

        return view('ahg-ai-services::pages', compact('io', 'segments', 'rollup', 'types', 'pdfUrl'));
    })->name('admin.ai.pages');
    Route::post('/pages/{slug}', function (string $slug) {
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        abort_if($id <= 0, 404);
        \AhgAiServices\Jobs\ClassifyPagesJob::dispatch($id, auth()->id());
        $msg = \AhgAiServices\Services\PageClassifier::gpuHours()
            ? __('Queued: every page is screened and classified. Refresh this page in a minute or two.')
            : __('Queued: every page is screened for personal information now; document types wait for a daytime run (the GPUs are off 18:00-06:00).');

        return redirect()->route('admin.ai.pages', $slug)->with('success', $msg);
    })->name('admin.ai.pages.run');
    Route::post('/pages/{slug}/review/{inference}', function (\Illuminate\Http\Request $request, string $slug, int $inference) {
        $data = $request->validate(['value' => 'required|string|max:64', 'reason' => 'nullable|string|max:500']);
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        $owner = (int) DB::table('ahg_ai_inference')->where('id', $inference)->value('target_entity_id');
        abort_if($id <= 0 || $owner !== $id, 404);
        try {
            app(\AhgAiServices\Services\PageClassifier::class)->review($inference, $data['value'], (int) auth()->id(), $data['reason'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai.pages', $slug)->with('success', __('Review saved.'));
    })->whereNumber('inference')->name('admin.ai.pages.review');


    // Dashboard
    Route::get('/', [AiAdminController::class, 'index'])->name('admin.ai.index');

    // Configuration (GET = form, POST = save)
    Route::match(['get', 'post'], '/config', [AiAdminController::class, 'config'])->name('admin.ai.config');

    // Test connection (AJAX)
    Route::post('/test-connection', [AiAdminController::class, 'testConnection'])->name('admin.ai.test-connection');

    // AJAX API endpoints (JSON)
    Route::post('/summarize', [AiAdminController::class, 'summarize'])->name('admin.ai.summarize');
    Route::post('/translate', [AiAdminController::class, 'translate'])->name('admin.ai.translate');
    Route::post('/entities', [NerController::class, 'extractEntities'])->name('admin.ai.entities');
    Route::post('/suggest', [SuggestController::class, 'suggestDescription'])->name('admin.ai.suggest');
    Route::post('/spellcheck', [AiAdminController::class, 'spellcheck'])->name('admin.ai.spellcheck');

    // Batch & review
    Route::get('/batch', [AiBatchController::class, 'batch'])->name('admin.ai.batch');
    Route::get('/batch/{id}', [AiBatchController::class, 'batchView'])->name('admin.ai.batch.view')->whereNumber('id');
    Route::get('/suggest-review', [SuggestController::class, 'suggestReview'])->name('admin.ai.suggest-review');
    Route::post('/suggest-review/{id}', [SuggestController::class, 'suggestReviewDecision'])->name('admin.ai.suggest-review.decision')->whereNumber('id');
    Route::get('/relationship-review', [SuggestController::class, 'relationshipReview'])->name('admin.ai.relationship-review');
    Route::post('/relationship-review/{id}', [SuggestController::class, 'relationshipReviewDecision'])->name('admin.ai.relationship-review.decision')->whereNumber('id');

    // Condition assessment (the bare path goes to the review list, heratio#1590)
    Route::get('/condition', fn () => redirect()->route('admin.ai.condition.browse'));
    Route::get('/condition/assess', [ConditionAiController::class, 'conditionAssess'])->name('admin.ai.condition.assess');
    Route::get('/condition/browse', [ConditionAiController::class, 'conditionBrowse'])->name('admin.ai.condition.browse');
    Route::match(['get','post'], '/condition/bulk', [ConditionAiController::class, 'conditionBulk'])->name('admin.ai.condition.bulk');
    Route::get('/condition/dashboard', [ConditionAiController::class, 'conditionDashboard'])->name('admin.ai.condition.dashboard');
    Route::match(['get','post'], '/condition/manual', [ConditionAiController::class, 'conditionManualAssess'])->name('admin.ai.condition.manual');
    Route::match(['get','post'], '/condition/training', [ConditionAiController::class, 'conditionTraining'])->name('admin.ai.condition.training');
    // Condition assess AJAX API (consumed by condition-assess.blade.php)
    Route::get('/condition/api/object-search', [ConditionAiController::class, 'conditionApiObjectSearch'])->name('admin.ai.condition.api.object-search');
    Route::post('/condition/api/submit', [ConditionAiController::class, 'conditionApiSubmit'])->name('admin.ai.condition.api.submit');
    Route::post('/condition/api/confirm', [ConditionAiController::class, 'conditionApiConfirm'])->name('admin.ai.condition.api.confirm');
    // heratio#1808, heratio#1809: rebuilt on real data (retired empty screens in v1.172.30).
    Route::get('/condition/history', [\AhgAiServices\Controllers\ConditionAiReportController::class, 'history'])->name('admin.ai.condition.history');
    Route::get('/condition/clients', [\AhgAiServices\Controllers\ConditionAiReportController::class, 'clients'])->name('admin.ai.condition.clients');
    Route::get('/condition/{id}', [ConditionAiController::class, 'conditionView'])->name('admin.ai.condition.view')->whereNumber('id');
    Route::get('/condition/{id}/overlay', [ConditionAiController::class, 'conditionOverlay'])->name('admin.ai.condition.overlay')->whereNumber('id');
    Route::post('/condition/{id}/decision', [ConditionAiController::class, 'conditionDecision'])->name('admin.ai.condition.decision')->whereNumber('id');

    // ─── NER Entity Management ─────────────────────────────────────
    Route::match(['get', 'post'], '/ner/extract/{id}', [NerController::class, 'nerExtract'])->name('admin.ai.ner.extract')->whereNumber('id');
    Route::get('/ner/entities/{id}', [NerController::class, 'nerGetEntities'])->name('admin.ai.ner.entities')->whereNumber('id');
    Route::post('/ner/entity/update', [NerController::class, 'nerUpdateEntity'])->name('admin.ai.ner.entity.update');
    Route::post('/ner/create/actor', [NerController::class, 'nerCreateActor'])->name('admin.ai.ner.create.actor');
    Route::post('/ner/create/place', [NerController::class, 'nerCreatePlace'])->name('admin.ai.ner.create.place');
    Route::post('/ner/create/subject', [NerController::class, 'nerCreateSubject'])->name('admin.ai.ner.create.subject');
    Route::get('/ner/health', [NerController::class, 'nerHealth'])->name('admin.ai.ner.health');
    Route::post('/ner/bulk-save', [NerController::class, 'nerBulkSave'])->name('admin.ai.ner.bulk-save');
    Route::get('/ner/pdf-overlay/{id}', [NerController::class, 'nerPdfOverlay'])->name('admin.ai.ner.pdf-overlay')->whereNumber('id');
    Route::get('/ner/approved-entities/{id}', [NerController::class, 'nerGetApprovedEntities'])->name('admin.ai.ner.approved-entities')->whereNumber('id');

    // ─── HTR (single object) ───────────────────────────────────────
    Route::get('/htr/{id}', [HtrController::class, 'htrForObject'])->name('admin.ai.htr.object')->whereNumber('id');

    // ─── Summarize (single object) ─────────────────────────────────
    Route::get('/summarize/{id}', [AiAdminController::class, 'summarizeObject'])->name('admin.ai.summarize.object')->whereNumber('id');

    // ─── Translate (single object) ─────────────────────────────────
    Route::get('/translate/{id}', [AiAdminController::class, 'translateObject'])->name('admin.ai.translate.object')->whereNumber('id');

    // ─── LLM Description Suggestion ────────────────────────────────
    Route::get('/suggest/{id}', [SuggestController::class, 'suggest'])->name('admin.ai.suggest.object-form')->whereNumber('id');
    Route::get('/suggest/{id}/preview', [SuggestController::class, 'suggestPreview'])->name('admin.ai.suggest.preview')->whereNumber('id');
    Route::get('/suggest/{id}/view', [SuggestController::class, 'suggestView'])->name('admin.ai.suggest.view')->whereNumber('id');
    Route::post('/suggest/{id}/decision', [SuggestController::class, 'suggestDecision'])->name('admin.ai.suggest.decision')->whereNumber('id');
    Route::get('/suggest/object/{id}', [SuggestController::class, 'suggestObject'])->name('admin.ai.suggest.object')->whereNumber('id');

    // ─── LLM Configurations & Health ───────────────────────────────
    Route::get('/llm/configs', [AiAdminController::class, 'llmConfigs'])->name('admin.ai.llm.configs');
    Route::get('/llm/health', [AiAdminController::class, 'llmHealth'])->name('admin.ai.llm.health');

    // ─── Prompt Templates ──────────────────────────────────────────
    Route::get('/templates', [AiAdminController::class, 'templates'])->name('admin.ai.templates');

    // ─── Batch Queue Management ────────────────────────────────────
    Route::match(['get', 'post'], '/batch/create', [AiBatchController::class, 'batchCreate'])->name('admin.ai.batch.create');
    Route::get('/batch/{id}/progress', [AiBatchController::class, 'batchProgress'])->name('admin.ai.batch.progress')->whereNumber('id');
    Route::post('/batch/{id}/action', [AiBatchController::class, 'batchAction'])->name('admin.ai.batch.action')->whereNumber('id');
    Route::post('/batch/{id}/process', [AiBatchController::class, 'batchProcess'])->name('admin.ai.batch.process')->whereNumber('id');

    // ─── Individual Job View ───────────────────────────────────────
    Route::get('/job/{id}', [AiBatchController::class, 'jobView'])->name('admin.ai.job.view')->whereNumber('id');

    // HTR routes
    Route::get('/htr', [HtrController::class, 'htrDashboard'])->name('admin.ai.htr.dashboard');
    Route::get('/htr/extract', [HtrController::class, 'htrExtract'])->name('admin.ai.htr.extract');
    Route::post('/htr/extract', [HtrController::class, 'htrDoExtract'])->name('admin.ai.htr.doExtract');
    Route::get('/htr/results/{jobId}', [HtrController::class, 'htrResults'])->name('admin.ai.htr.results');
    Route::get('/htr/extract-image/{jobId}', [HtrController::class, 'htrExtractImage'])->name('admin.ai.htr.extractImage');
    Route::get('/htr/download/{jobId}/{fmt}', [HtrController::class, 'htrDownload'])->name('admin.ai.htr.download');
    Route::get('/htr/batch', [HtrController::class, 'htrBatch'])->name('admin.ai.htr.batch');
    Route::post('/htr/batch', [HtrController::class, 'htrDoBatch'])->name('admin.ai.htr.doBatch');
    Route::get('/htr/sources', [HtrController::class, 'htrSources'])->name('admin.ai.htr.sources');
    Route::post('/htr/save-fs-config', [HtrController::class, 'htrSaveFsConfig'])->name('admin.ai.htr.saveFsConfig');
    Route::get('/htr/annotate', [HtrController::class, 'htrAnnotate'])->name('admin.ai.htr.annotate');
    Route::post('/htr/annotate', [HtrController::class, 'htrSaveAnnotation'])->name('admin.ai.htr.saveAnnotation');
    Route::get('/htr/folder-list', [HtrController::class, 'htrFolderList'])->name('admin.ai.htr.folderList');
    Route::get('/htr/serve-image', [HtrController::class, 'htrServeImage'])->name('admin.ai.htr.serveImage');
    Route::post('/htr/skip-image', [HtrController::class, 'htrSkipImage'])->name('admin.ai.htr.skipImage');
    Route::post('/htr/split-rows', [HtrController::class, 'htrSplitRows'])->name('admin.ai.htr.splitRows');
    Route::post('/htr/crop-ocr', [HtrController::class, 'htrCropOcr'])->name('admin.ai.htr.cropOcr');
    Route::get('/htr/bulk-annotate', [HtrController::class, 'htrBulkAnnotate'])->name('admin.ai.htr.bulkAnnotate');
    Route::post('/htr/bulk-annotate/load', [HtrController::class, 'htrBulkAnnotateLoad'])->name('admin.ai.htr.bulkAnnotateLoad');
    Route::post('/htr/bulk-annotate/save', [HtrController::class, 'htrBulkAnnotateSave'])->name('admin.ai.htr.bulkAnnotateSave');

    // FS-Scotland indexer - run trained-HTR extraction over a DGS folder + Data Safe CSV
    Route::get('/htr/fs-index', [FsIndexerController::class, 'page'])->name('admin.ai.htr.fsIndex');
    Route::post('/htr/fs-index/run', [FsIndexerController::class, 'run'])->name('admin.ai.htr.fsIndexRun');
    Route::post('/htr/fs-index/csv', [FsIndexerController::class, 'csv'])->name('admin.ai.htr.fsIndexCsv');
    Route::get('/htr/fs-index/image', [FsIndexerController::class, 'image'])->name('admin.ai.htr.fsIndexImage');
    Route::post('/htr/fs-index/fields', [FsIndexerController::class, 'imageFields'])->name('admin.ai.htr.fsIndexFields');
    Route::post('/htr/fs-index/csv-rows', [FsIndexerController::class, 'csvFromRows'])->name('admin.ai.htr.fsIndexCsvRows');
    Route::post('/htr/fs-index/save', [FsIndexerController::class, 'saveCorrections'])->name('admin.ai.htr.fsIndexSave');

    // FS Overlay Annotate - cloned from bulk-annotate for overlay positioning tests
    Route::get('/htr/fs-overlay', [HtrController::class, 'htrFsOverlay'])->name('admin.ai.htr.fsOverlay');
    Route::post('/htr/fs-overlay/load', [HtrController::class, 'htrBulkAnnotateLoad'])->name('admin.ai.htr.fsOverlayLoad');
    Route::post('/htr/fs-overlay/save', [HtrController::class, 'htrBulkAnnotateSave'])->name('admin.ai.htr.fsOverlaySave');
    Route::post('/htr/fs-overlay/ocr-labels', [HtrController::class, 'htrFsOverlayOcr'])->name('admin.ai.htr.fsOverlayOcr');
    Route::get('/htr/fs-overlay/serve-cropped', [HtrController::class, 'htrServeCroppedImage'])->name('admin.ai.htr.serveCroppedImage');
    Route::post('/htr/fs-overlay/recognise', [HtrController::class, 'htrFsOverlayRecognise'])->name('admin.ai.htr.fsOverlayRecognise');
    Route::post('/htr/fs-overlay/manual-crop', [HtrController::class, 'htrFsOverlayManualCrop'])->name('admin.ai.htr.fsOverlayManualCrop');
    Route::post('/htr/fs-overlay/save-positions', [HtrController::class, 'htrFsOverlaySavePositions'])->name('admin.ai.htr.fsOverlaySavePositions');
    Route::get('/htr/fs-overlay/load-positions', [HtrController::class, 'htrFsOverlayLoadPositions'])->name('admin.ai.htr.fsOverlayLoadPositions');
    Route::post('/htr/spellcheck', [HtrController::class, 'htrSpellcheck'])->name('admin.ai.htr.spellcheck');
    Route::post('/htr/add-word', [HtrController::class, 'htrAddWord'])->name('admin.ai.htr.addWord');
    Route::post('/htr/add-town', [HtrController::class, 'htrAddTown'])->name('admin.ai.htr.addTown');
    Route::get('/htr/training', [HtrController::class, 'htrTraining'])->name('admin.ai.htr.training');
    Route::post('/htr/training/start', [HtrController::class, 'htrStartTraining'])->name('admin.ai.htr.startTraining');
    Route::get('/htr/training/status', [HtrController::class, 'htrTrainingStatus'])->name('admin.ai.htr.trainingStatus');

    // --- Issue #667 Phase 1: Quotas / Cost / TM / Custom NER (admin/ai-services/*) ---
    Route::get('/services/quotas',                  [PhaseOneController::class, 'quotas'])->name('admin.ai-services.quotas');
    Route::post('/services/quotas/save',            [PhaseOneController::class, 'quotasSave'])->name('admin.ai-services.quotas.save');
    Route::get('/services/cost',                    [PhaseOneController::class, 'costs'])->name('admin.ai-services.cost');
    Route::post('/services/cost/energy',            [PhaseOneController::class, 'energySave'])->name('admin.ai-services.cost.energy');
    Route::get('/services/translation-memory',      [PhaseOneController::class, 'translationMemory'])->name('admin.ai-services.tm');
    Route::post('/services/translation-memory/delete', [PhaseOneController::class, 'translationMemoryDelete'])->name('admin.ai-services.tm.delete');
    Route::get('/services/ner-entities',            [PhaseOneController::class, 'nerCustom'])->name('admin.ai-services.ner-entities');
    Route::post('/services/ner-entities/save',      [PhaseOneController::class, 'nerCustomSave'])->name('admin.ai-services.ner-entities.save');
    Route::post('/services/ner-entities/delete',    [PhaseOneController::class, 'nerCustomDelete'])->name('admin.ai-services.ner-entities.delete');
    Route::get('/services/face-detect',             [PhaseOneController::class, 'faceDetect'])->name('admin.ai-services.face-detect');

    // --- Suggested Connections (North Star generative scholarship #1210) ---
    Route::get('/connections',          [SuggestedConnectionsController::class, 'index'])->name('admin.ai.connections');
    Route::post('/connections/explain', [SuggestedConnectionsController::class, 'explain'])->name('admin.ai.connections.explain');

    // --- Donut (Document Understanding) ---
    Route::post('/donut/prefill', [DonutController::class, 'donutPrefill'])->name('admin.ai.donut.prefill');
    Route::post('/donut/finalize', [DonutController::class, 'donutFinalize'])->name('admin.ai.donut.finalize'); // #63 form-save provenance link
    Route::get('/donut/positions', [DonutController::class, 'donutPositions'])->name('admin.ai.donut.positions');
    Route::get('/donut', [DonutController::class, 'donutDashboard'])->name('admin.ai.donut.dashboard');
    Route::get('/donut/extract', [DonutController::class, 'donutExtract'])->name('admin.ai.donut.extract');
    Route::post('/donut/extract', [DonutController::class, 'donutDoExtract'])->name('admin.ai.donut.doExtract');
    Route::get('/donut/batch', [DonutController::class, 'donutBatch'])->name('admin.ai.donut.batch');
    Route::post('/donut/batch', [DonutController::class, 'donutDoBatch'])->name('admin.ai.donut.doBatch');
    Route::get('/donut/download/{jobId}', [DonutController::class, 'donutDownload'])->name('admin.ai.donut.download');
    Route::get('/donut/training/status', [DonutController::class, 'donutTrainingStatus'])->name('admin.ai.donut.trainingStatus');
    Route::post('/donut/training/start', [DonutController::class, 'donutStartTraining'])->name('admin.ai.donut.startTraining');

    // Local-LLM QLoRA fine-tune (gateway-fronted; non-destructive adapter)
    Route::get('/llm-finetune/status', [AiAdminController::class, 'llmFinetuneStatus'])->name('admin.ai.llmFinetune.status');
    Route::post('/llm-finetune/start', [AiAdminController::class, 'llmStartTraining'])->name('admin.ai.llmFinetune.startTraining');
});

/*
|--------------------------------------------------------------------------
| Legacy NER routes (backward compatibility with AtoM URLs)
|--------------------------------------------------------------------------
| These redirect /ai/... and /ner/... paths to the admin/ai/... equivalents.
*/
Route::middleware(['auth'])->group(function () {
    // /ai/ner/* → /admin/ai/ner/*
    Route::get('/ai/ner/extract/{id}', fn ($id) => redirect()->route('admin.ai.ner.extract', $id))->whereNumber('id');
    Route::get('/ai/ner/entities/{id}', fn ($id) => redirect()->route('admin.ai.ner.entities', $id))->whereNumber('id');
    Route::get('/ai/ner/health', fn () => redirect()->route('admin.ai.ner.health'));
    Route::get('/ai/ner/pdf-overlay/{id}', fn ($id) => redirect()->route('admin.ai.ner.pdf-overlay', $id))->whereNumber('id');
    Route::get('/ai/ner/approved-entities/{id}', fn ($id) => redirect()->route('admin.ai.ner.approved-entities', $id))->whereNumber('id');

    // /ai/htr/:id → /admin/ai/htr/:id
    Route::get('/ai/htr/{id}', fn ($id) => redirect()->route('admin.ai.htr.object', $id))->whereNumber('id');

    // /ai/summarize/:id → /admin/ai/summarize/:id
    Route::get('/ai/summarize/{id}', fn ($id) => redirect()->route('admin.ai.summarize.object', $id))->whereNumber('id');

    // /ai/suggest/* → /admin/ai/suggest/*
    Route::get('/ai/suggest/{id}', fn ($id) => redirect()->route('admin.ai.suggest', $id))->whereNumber('id');
    Route::get('/ai/suggest/{id}/preview', fn ($id) => redirect()->route('admin.ai.suggest.preview', $id))->whereNumber('id');
    Route::get('/ai/suggest/{id}/view', fn ($id) => redirect()->route('admin.ai.suggest.view', $id))->whereNumber('id');
    Route::get('/ai/suggest/object/{id}', fn ($id) => redirect()->route('admin.ai.suggest.object', $id))->whereNumber('id');
    Route::get('/ai/suggest/review', fn () => redirect()->route('admin.ai.suggest-review'));
    Route::get('/ai/relationship/review', fn () => redirect()->route('admin.ai.relationship-review'));

    // /ai/llm/* → /admin/ai/llm/*
    Route::get('/ai/llm/configs', fn () => redirect()->route('admin.ai.llm.configs'));
    Route::get('/ai/llm/health', fn () => redirect()->route('admin.ai.llm.health'));

    // /ai/templates → /admin/ai/templates
    Route::get('/ai/templates', fn () => redirect()->route('admin.ai.templates'));

    // /ai/batch/* → /admin/ai/batch/*
    Route::get('/ai/batch', fn () => redirect()->route('admin.ai.batch'));
    Route::get('/ai/batch/{id}', fn ($id) => redirect()->route('admin.ai.batch.view', $id))->whereNumber('id');
    Route::get('/ai/job/{id}', fn ($id) => redirect()->route('admin.ai.job.view', $id))->whereNumber('id');

    // /ner/* legacy aliases → /admin/ai/ner/*
    Route::get('/ner/extract/{id}', fn ($id) => redirect()->route('admin.ai.ner.extract', $id))->whereNumber('id');
    Route::get('/ner/review', fn () => redirect()->route('io.ai.review'));
    Route::get('/ner/entities/{id}', fn ($id) => redirect()->route('admin.ai.ner.entities', $id))->whereNumber('id');
    Route::get('/ner/summarize/{id}', fn ($id) => redirect()->route('admin.ai.summarize.object', $id))->whereNumber('id');
    Route::get('/ner/htr/{id}', fn ($id) => redirect()->route('admin.ai.htr.object', $id))->whereNumber('id');

    // POST aliases for AtoM-compatible URLs
    Route::post('/ai/ner/entity/update', [NerController::class, 'nerUpdateEntity'])->middleware('admin');
    Route::post('/ai/ner/create/actor', [NerController::class, 'nerCreateActor'])->middleware('admin');
    Route::post('/ai/ner/create/place', [NerController::class, 'nerCreatePlace'])->middleware('admin');
    Route::post('/ai/ner/create/subject', [NerController::class, 'nerCreateSubject'])->middleware('admin');
    Route::post('/ai/ner/bulk-save', [NerController::class, 'nerBulkSave'])->middleware('admin');
    Route::post('/ner/bulk-save', [NerController::class, 'nerBulkSave'])->middleware('admin');
    Route::post('/ai/suggest/{id}/decision', [SuggestController::class, 'suggestDecision'])->whereNumber('id')->middleware('admin');
    Route::match(['get', 'post'], '/ai/batch/create', [AiBatchController::class, 'batchCreate'])->middleware('admin');
    Route::get('/ai/batch/{id}/progress', [AiBatchController::class, 'batchProgress'])->whereNumber('id');
    Route::post('/ai/batch/{id}/action', [AiBatchController::class, 'batchAction'])->whereNumber('id')->middleware('admin');
    Route::post('/ai/batch/{id}/process', [AiBatchController::class, 'batchProcess'])->whereNumber('id')->middleware('admin');
});

// heratio#1832: NER language per run (correction) and measured quality per language.
Route::middleware(['auth', 'admin'])->prefix('admin/ai')->group(function () {
    Route::get('/ner/evaluations', [\AhgAiServices\Controllers\NerLanguageController::class, 'evaluations'])->name('admin.ai.ner.evaluations');
});
Route::middleware(['auth'])->group(function () {
    Route::post('/admin/ai/ner/run/{extraction}/language', [\AhgAiServices\Controllers\NerLanguageController::class, 'correct'])
        ->middleware('acl:update')->name('admin.ai.ner.language.correct')->whereNumber('extraction');
});
