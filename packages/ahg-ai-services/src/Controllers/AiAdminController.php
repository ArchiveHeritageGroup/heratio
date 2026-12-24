<?php

/**
 * AiAdminController - AI Services dashboard, configuration, summarise / translate / spellcheck, LLM configs and health, templates, LLM fine-tune.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgAiServices\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * AI Services dashboard, configuration, summarise / translate / spellcheck, LLM configs and health, templates, LLM fine-tune.
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class AiAdminController extends AiControllerBase
{
    /**
     * AI Services dashboard with provider status and usage stats.
     */
    public function index()
    {
        $configs      = $this->llmService->getConfigurations();
        $defaultConfig = $this->llmService->getDefaultConfig();
        $usageStats   = $this->llmService->getUsageStats();
        $nerStats     = $this->nerService->getStats();
        $apiHealth    = $this->nerService->getApiHealth();

        // Provider health for active configs
        $providerHealth = $this->llmService->getAllHealth();

        // AI settings summary
        $generalSettings = $this->llmService->getAiSettingsByFeature('general');

        return view('ahg-ai-services::index', compact(
            'configs',
            'defaultConfig',
            'usageStats',
            'nerStats',
            'apiHealth',
            'providerHealth',
            'generalSettings'
        ));
    }

    /**
     * AI Configuration page (GET/POST).
     */
    public function config(Request $request)
    {
        if ($request->isMethod('post')) {
            return $this->saveConfig($request);
        }

        $configs       = $this->llmService->getConfigurations();
        $defaultConfig = $this->llmService->getDefaultConfig();

        // General AI settings
        $generalSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'general')
            ->get()
            ->keyBy('setting_key');

        // NER settings
        $nerSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'ner')
            ->get()
            ->keyBy('setting_key');

        // Summarize settings
        $summarizeSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'summarize')
            ->get()
            ->keyBy('setting_key');

        // Translate settings
        $translateSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'translate')
            ->get()
            ->keyBy('setting_key');

        // Spellcheck settings
        $spellcheckSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'spellcheck')
            ->get()
            ->keyBy('setting_key');

        // Suggest settings
        $suggestSettings = DB::table('ahg_ai_settings')
            ->where('feature', 'suggest')
            ->get()
            ->keyBy('setting_key');

        $pageSettings = [
            'window_words' => (string) \AhgAiServices\Services\PageClassifier::windowWords(),
            'on_ingest' => \AhgCore\Services\AhgSettingsService::getBool('ai_page_classify_on_ingest', false) ? '1' : '0',
            'collections' => implode(', ', \AhgAiServices\Services\PageClassifier::collectionIds()),
            'defaults' => \AhgAiServices\Services\PageClassifier::SETTING_DEFAULTS,
        ];

        return view('ahg-ai-services::config', compact(
            'pageSettings',
            'configs',
            'defaultConfig',
            'generalSettings',
            'nerSettings',
            'summarizeSettings',
            'translateSettings',
            'spellcheckSettings',
            'suggestSettings'
        ));
    }

    /**
     * Save AI configuration (POST handler).
     */
    private function saveConfig(Request $request): \Illuminate\Http\RedirectResponse
    {
        $action = $request->input('_action');

        // Handle LLM config CRUD
        if ($action === 'create_config') {
            $request->validate([
                'provider' => 'required|in:openai,anthropic,ollama',
                'name'     => 'required|string|max:100',
                'model'    => 'required|string|max:100',
            ]);

            $this->llmService->createConfiguration($request->only([
                'provider', 'name', 'is_active', 'is_default',
                'endpoint_url', 'api_key', 'model', 'max_tokens',
                'temperature', 'timeout_seconds',
            ]));

            return redirect()->route('admin.ai.config')
                ->with('success', __('LLM configuration created.'));
        }

        if ($action === 'update_config') {
            $request->validate([
                'config_id' => 'required|integer',
                'name'      => 'required|string|max:100',
                'model'     => 'required|string|max:100',
            ]);

            $this->llmService->updateConfiguration(
                (int) $request->input('config_id'),
                $request->only([
                    'name', 'is_active', 'is_default',
                    'endpoint_url', 'api_key', 'model', 'max_tokens',
                    'temperature', 'timeout_seconds',
                ])
            );

            return redirect()->route('admin.ai.config')
                ->with('success', __('LLM configuration updated.'));
        }

        if ($action === 'delete_config') {
            $this->llmService->deleteConfiguration((int) $request->input('config_id'));

            return redirect()->route('admin.ai.config')
                ->with('success', __('LLM configuration deleted.'));
        }

        // Handle AI settings save
        if ($action === 'save_settings') {
            // Per-page classification (heratio#1584) lives in ahg_settings.
            if ($request->has('pages')) {
                $this->savePageSettings($request);
            }

            $features = ['general', 'ner', 'summarize', 'translate', 'spellcheck', 'suggest'];

            foreach ($features as $feature) {
                $settingsKey = "settings_{$feature}";
                $featureSettings = $request->input($settingsKey, []);

                if (is_array($featureSettings)) {
                    foreach ($featureSettings as $key => $value) {
                        // Keys are never sent back to the form; blank means keep them.
                        if ($key === 'api_key' && trim((string) $value) === '') {
                            continue;
                        }
                        $this->llmService->saveAiSetting($feature, $key, $value);
                    }
                }
            }

            return redirect()->route('admin.ai.config')
                ->with('success', __('AI settings saved.'));
        }

        return redirect()->route('admin.ai.config')
            ->with('error', __('Unknown action.'));
    }

    /**
     * Per-page classification settings (heratio#1584), stored in ahg_settings.
     * Collections must name records that exist, so a typo cannot silently
     * switch classification off for every record.
     */
    private function savePageSettings(Request $request): void
    {
        $p = $request->validate([
            'pages.window_words' => 'required|integer|min:0|max:20000',
            'pages.on_ingest' => 'required|in:0,1',
            'pages.collections' => ['nullable', 'string', 'max:500', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $ids = array_unique(array_map('intval', explode(',', (string) $value)));
                    $found = DB::table('information_object')->whereIn('id', $ids)->where('id', '>', 1)->count();
                    if ($found !== count($ids)) {
                        $fail(__('Every collection id must be an existing record.'));
                    }
                },
            ],
        ], ['pages.collections.regex' => __('Collections must be record ids separated by commas.')])['pages'];
        $ids = array_unique(array_map('intval', array_filter(explode(',', (string) ($p['collections'] ?? '')), 'strlen')));
        \AhgCore\Services\AhgSettingsService::set('ai_page_window_words', (string) (int) $p['window_words'], 'ai');
        \AhgCore\Services\AhgSettingsService::set('ai_page_classify_on_ingest', $p['on_ingest'], 'ai');
        \AhgCore\Services\AhgSettingsService::set('ai_page_classify_collections', implode(',', $ids), 'ai');
    }

    /**
     * POST: Summarize text (AJAX/JSON).
     */
    public function summarize(Request $request)
    {
        $request->validate([
            'text'       => 'required|string|min:10',
            'max_length' => 'nullable|integer|min:50|max:5000',
        ]);

        $text      = $request->input('text');
        $maxLength = $request->input('max_length', 200);

        $startTime = microtime(true);
        $result    = $this->llmService->summarize($text, $maxLength);
        $elapsed   = round((microtime(true) - $startTime) * 1000);

        if ($result === null) {
            return response()->json([
                'success' => false,
                'error'   => 'Summarization failed. Check LLM configuration.',
            ], 500);
        }

        return response()->json([
            'success'            => true,
            'summary'            => $result,
            'processing_time_ms' => $elapsed,
        ]);
    }

    /**
     * POST: Translate text (AJAX/JSON).
     */
    public function translate(Request $request)
    {
        $request->validate([
            'text'        => 'required|string|min:1',
            'target_lang' => 'required|string|max:10',
        ]);

        $text       = $request->input('text');
        $langs      = \AhgAiServices\Support\TranslationLanguages::class;
        $targetLang = $langs::normalise((string) $request->input('target_lang'));

        // Try the dedicated translation API first
        $translationEndpoint = $this->llmService->getAiSetting('translate', 'mt.endpoint')
            ?? $this->llmService->getAiSetting('translate', 'mt_endpoint');

        // #1419 - an SA language the gateway cannot serve is refused cleanly:
        // no wrong-language guess from a shared model, no general-LLM fallback.
        $unsupportedSa = fn () => response()->json([
            'success'     => false,
            'unsupported' => true,
            'error'       => __('Machine translation into :lang is not available yet. Translate this field by hand.', ['lang' => \AhgCore\Support\LanguageOptions::translationTargets()[$targetLang] ?? $targetLang]),
        ], 422);
        $gatewayKey = (string) ($this->llmService->getAiSetting('translate', 'mt.api_key', '') ?: $this->llmService->getAiSetting('general', 'api_key', ''));
        if ($translationEndpoint && $langs::isSaOfficial($targetLang)
            && ! $langs::gatewaySupports($targetLang, $translationEndpoint, $gatewayKey)) {
            return $unsupportedSa();
        }

        if ($translationEndpoint) {
            try {
                $mtApiKey = $this->llmService->getAiSetting('translate', 'mt.api_key', '');
                $mtTimeout = (int) $this->llmService->getAiSetting('translate', 'mt.timeout_seconds', '60');
                $sourceLang = $this->llmService->getAiSetting('translate', 'translation_source_lang', 'en');
                // The MT adapter at 127.0.0.1:5004 routes to different model
                // backends based on the `provider` field - ollama-adapter,
                // nllb, opus-mt, etc. Pass it through so the operator's pick
                // on /admin/ahgSettings/translate is honoured. Empty string
                // means "let the adapter decide".
                $mtProvider = trim((string) $this->llmService->getAiSetting('translate', 'mt.provider', ''));

                $payload = [
                    'text'        => $text,
                    'source_lang' => $langs::normalise((string) $sourceLang),
                    'target_lang' => $targetLang,
                    // gateway /ai/v1/translate field names
                    'source'      => $langs::normalise((string) $sourceLang),
                    'target'      => $targetLang,
                ];
                if ($mtProvider !== '') {
                    $payload['provider'] = $mtProvider;
                }

                // #1250 - when $translationEndpoint is the AHG AI gateway it
                // authenticates via a Bearer key (X-API-Key alone returns 401).
                // Prefer the operator-set mt.api_key; else fall back to the
                // shared gateway key (getAiSetting('general','api_key') resolves
                // the live ahg_live_* key from ahg_ner_settings.api_key). Keep
                // X-API-Key for any legacy adapter that reads it.
                $mtHeaders = [
                    'Content-Type' => 'application/json',
                    'X-API-Key'    => $mtApiKey,
                ];
                $mtBearer = $mtApiKey !== '' ? $mtApiKey : (string) $this->llmService->getAiSetting('general', 'api_key', '');
                if ($mtBearer !== '') {
                    $mtHeaders['Authorization'] = 'Bearer ' . $mtBearer;
                }

                $response = \Illuminate\Support\Facades\Http::timeout($mtTimeout)
                    ->withHeaders($mtHeaders)
                    ->post($translationEndpoint, $payload);

                if ($langs::isSaOfficial($targetLang) && $langs::isUnsupportedResponse($response->status(), $response->json())) {
                    return $unsupportedSa();
                }
                if ($response->successful()) {
                    $body = $response->json();
                    // Accept either response shape: the local MT adapter returns
                    // `translation`; the gateway /ai/v1/translate route returns
                    // `translated` (opus-mt). Prefer whichever is present.
                    $mt = $body['translation'] ?? $body['translated'] ?? $body['translatedText'] ?? null;
                    if (!empty($body['success']) && !empty($mt)) {
                        return response()->json([
                            'success'     => true,
                            'translation' => $mt,
                            'source'      => 'api',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                // Fall through to LLM
            }
        }

        $startTime   = microtime(true);
        $translation = $this->llmService->translate($text, $targetLang);
        $elapsed     = round((microtime(true) - $startTime) * 1000);

        if ($translation === null) {
            return response()->json([
                'success' => false,
                'error'   => 'Translation failed. Check LLM configuration.',
            ], 500);
        }

        return response()->json([
            'success'            => true,
            'translation'        => $translation,
            'source'             => 'llm',
            'processing_time_ms' => $elapsed,
        ]);
    }

    /**
     * POST: Spellcheck text (AJAX/JSON).
     */
    public function spellcheck(Request $request)
    {
        $request->validate([
            'text' => 'required|string|min:5',
        ]);

        $text = $request->input('text');

        $startTime   = microtime(true);
        $corrections = $this->llmService->spellcheck($text);
        $elapsed     = round((microtime(true) - $startTime) * 1000);

        return response()->json([
            'success'            => true,
            'corrections'        => $corrections,
            'correction_count'   => count($corrections),
            'processing_time_ms' => $elapsed,
        ]);
    }

    /**
     * POST: Test LLM connection (AJAX/JSON).
     */
    public function testConnection(Request $request)
    {
        $configId = $request->input('config_id');

        $result = $this->llmService->testConnection($configId ? (int) $configId : null);

        return response()->json($result);
    }

    /**
     * GET /admin/ai/summarize/{id}
     * Summarize an information object's content.
     */
    public function summarizeObject(Request $request, int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $culture   = app()->getLocale();
        $maxLength = (int) $request->input('max_length', 1000);
        $minLength = (int) $request->input('min_length', 100);

        $object = $this->getInformationObject($id, $culture);
        if (!$object) {
            return response()->json(['success' => false, 'error' => 'Object not found']);
        }

        $apiUrl = rtrim($this->getAiApiUrl(), '/');
        if ($apiUrl === '') {
            return $this->aiNotConfigured();
        }
        $apiKey = $this->getAiApiKey();

        // Prefer the digitised document itself; fall back to catalogue metadata.
        $pdfPath = $this->getDigitalObjectPath($id, 'pdf');
        $text    = $this->getObjectTextForSummary($object);

        if ((!$pdfPath || !is_file($pdfPath)) && empty(trim($text))) {
            return response()->json(['success' => false, 'error' => 'No text content found to summarize']);
        }

        $startTime = microtime(true);

        try {
            if ($pdfPath && is_file($pdfPath)) {
                // Summarise the PDF document - the API extracts the text
                // (pdfminer + OCR fallback). The file bytes are uploaded
                // because the API host cannot see our filesystem.
                $response = \Illuminate\Support\Facades\Http::timeout(180)
                    ->withHeaders(['X-API-Key' => $apiKey])
                    ->attach('file', file_get_contents($pdfPath), basename($pdfPath))
                    ->post($apiUrl . '/summarize-pdf', [
                        'max_length' => $maxLength,
                        'min_length' => $minLength,
                    ]);
            } else {
                $response = \Illuminate\Support\Facades\Http::timeout(120)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-API-Key'    => $apiKey,
                    ])
                    ->post($apiUrl . '/summarize', [
                        'text'       => $text,
                        'max_length' => $maxLength,
                        'min_length' => $minLength,
                    ]);
            }

            $elapsed = round((microtime(true) - $startTime) * 1000);

            if (!$response->successful()) {
                return response()->json(['success' => false, 'error' => $response->json('error') ?? 'Summarization failed']);
            }

            $result  = $response->json();
            $summary = $result['summary'] ?? null;

            if (empty($summary)) {
                return response()->json(['success' => false, 'error' => 'No summary generated']);
            }

            $saved = $this->saveScopeAndContent($id, $summary, $culture);

            return response()->json([
                'success'            => true,
                'summary'            => $summary,
                'summary_length'     => strlen($summary),
                'original_length'    => $result['original_length'] ?? 0,
                'processing_time_ms' => $elapsed,
                'saved'              => $saved,
                'source'             => ($pdfPath && is_file($pdfPath)) ? 'pdf' : 'metadata',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * GET /admin/ai/translate/{id}
     * Translate an information object - preferring the digitised document
     * (PDF text layer via pdftotext) over the catalogue description.
     * Query params: target_lang (required).
     */
    public function translateObject(Request $request, int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $culture    = app()->getLocale();
        $targetLang = (string) $request->input('target_lang', 'en');

        $object = $this->getInformationObject($id, $culture);
        if (!$object) {
            return response()->json(['success' => false, 'error' => 'Object not found']);
        }

        // Prefer the digitised document; fall back to catalogue description.
        $pdfPath = $this->getDigitalObjectPath($id, 'pdf');
        $source  = 'metadata';
        $text    = '';

        if ($pdfPath && is_file($pdfPath)) {
            $text = $this->extractPdfText($pdfPath);
            if (trim($text) !== '') {
                $source = 'pdf';
            }
        }
        if (trim($text) === '') {
            $text = $this->getObjectText($object);
        }

        if (trim($text) === '') {
            return response()->json(['success' => false, 'error' => 'No text content found to translate']);
        }

        // Reuse the text-translate path (MT adapter, with LLM fallback).
        $request->merge(['text' => $text, 'target_lang' => $targetLang]);
        $response = $this->translate($request);

        $data = $response->getData(true);
        $data['document_source'] = $source;

        return response()->json($data, $response->getStatusCode());
    }

    /**
     * Extract the embedded text layer of a PDF via poppler's pdftotext.
     * Returns '' for image-only / scanned PDFs that carry no text layer -
     * the caller then falls back to catalogue metadata.
     */
    private function extractPdfText(string $pdfPath): string
    {
        try {
            $process = new \Symfony\Component\Process\Process(
                ['pdftotext', '-q', '-enc', 'UTF-8', $pdfPath, '-']
            );
            $process->setTimeout(60);
            $process->run();
            if ($process->isSuccessful()) {
                return trim($process->getOutput());
            }
        } catch (\Throwable $e) {
            // poppler missing or failed - fall through to empty string
        }
        return '';
    }

    /* ================================================================== */
    /*  LLM Configurations & Health                                        */
    /* ================================================================== */

    /**
     * GET /admin/ai/llm/configs
     */
    public function llmConfigs(Request $request)
    {
        $activeOnly = $request->input('active', '1') === '1';

        $configs = $this->llmService->getConfigurations($activeOnly);

        // Remove encrypted API keys from response
        foreach ($configs as &$config) {
            $hasKey = !empty($config->api_key_encrypted);
            unset($config->api_key_encrypted);
            $config->has_api_key = $hasKey;
        }

        return response()->json(['success' => true, 'configs' => $configs]);
    }

    /**
     * GET /admin/ai/llm/health
     */
    public function llmHealth()
    {
        $health = $this->llmService->getAllHealth();
        return response()->json(['success' => true, 'providers' => $health]);
    }

    /**
     * GET /admin/ai/templates
     * Get prompt templates.
     */
    public function templates(Request $request)
    {
        $activeOnly = $request->input('active', '1') === '1';

        $query = DB::table('ahg_ai_prompt_template');
        if ($activeOnly) {
            $query->where('is_active', 1);
        }

        $templates = $query->orderBy('name')->get();

        // Template variables
        $variables = [
            'title', 'identifier', 'scope_and_content', 'level_of_description',
            'date_range', 'repository_name', 'parent_title', 'extent_and_medium',
            'archival_history', 'arrangement', 'access_conditions', 'ocr_text',
        ];

        return response()->json([
            'success'   => true,
            'templates' => $templates,
            'variables' => $variables,
        ]);
    }

    /**
     * Local-LLM QLoRA fine-tune: dataset/run status (via the gateway).
     */
    public function llmFinetuneStatus()
    {
        $status = $this->llmFinetuneService->trainingStatus();

        return response()->json($status ?? ['error' => 'Service unavailable']);
    }

    /**
     * Local-LLM QLoRA fine-tune: kick off a (gated, non-destructive) run.
     */
    public function llmStartTraining(Request $request)
    {
        $result = $this->llmFinetuneService->triggerTraining([
            'epochs'       => $request->filled('epochs') ? (int) $request->input('epochs') : null,
            'rank'         => $request->filled('rank') ? (int) $request->input('rank') : null,
            'auto_promote' => (int) $request->boolean('auto_promote'),
        ]);

        if (!$result) {
            return back()->with('error', __('Could not start LLM fine-tune. Check service status.'));
        }

        return back()->with('success', $result['message'] ?? 'LLM fine-tune started.');
    }
}
