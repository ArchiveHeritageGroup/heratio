<?php

/**
 * AiSettingsController - AI services, AI condition, faces, text-to-speech and voice AI settings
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

namespace AhgSettings\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI services, AI condition, faces, text-to-speech and voice AI settings
 *
 * Split out of SettingsController (shared code in SettingsControllerBase).
 */
class AiSettingsController extends SettingsControllerBase
{
    // ─── 13. AI Condition Assessment ──────────────────────────────────
    public function aiCondition(Request $request)
    {
        $menu = $this->buildMenu('ai-condition');

        // ── Load settings from ahg_settings (ai_condition group) ──
        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'ai_condition')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        // ── Statistics from ahg_ai_condition_assessment ──
        $stats = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'avg_score' => '--'];
        if (Schema::hasTable('ahg_ai_condition_assessment')) {
            try {
                $stats['total'] = DB::table('ahg_ai_condition_assessment')->count();
                // Real columns: is_confirmed / review_status and overall_score.
                $stats['confirmed'] = DB::table('ahg_ai_condition_assessment')
                    ->where('is_confirmed', 1)->count();
                $stats['pending'] = DB::table('ahg_ai_condition_assessment')
                    ->where('is_confirmed', 0)->where(fn ($q) => $q->whereNull('review_status')->orWhere('review_status', 'pending'))->count();
                $avg = DB::table('ahg_ai_condition_assessment')->avg('overall_score');
                $stats['avg_score'] = $avg !== null ? number_format($avg, 1) : '--';
            } catch (\Throwable $e) {
                // Table may exist but columns differ - keep defaults
            }
        }

        // ── API Clients ──
        $clients = collect();
        if (Schema::hasTable('ahg_ai_condition_client')) {
            try {
                $clients = DB::table('ahg_ai_condition_client')->get();
            } catch (\Throwable $e) {
                // graceful fallback
            }
        }

        // ── Training contributions per client ──
        // Confirmed assessments, how many pass the training-eligibility rules
        // (ConditionTrainingService: consent, ConAss, restricted records) and
        // the dataset packages built for the client.
        $trainingContributions = $this->trainingContributions();

        // ── Handle settings POST ──
        if ($request->isMethod('post') && $request->input('form_action') === 'save_settings') {
            $request->validate([
                'ai_condition_service_url' => 'nullable|url:https,http|max:500',
                'ai_condition_model' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:\/-]+$/'],
                'ai_condition_min_confidence' => 'nullable|numeric|min:0|max:1',
                'ai_condition_notify_grade' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\AhgCore\Support\DropdownOptions::codes('condition_grade', []))],
            ]);
            $keys = [
                'ai_condition_service_url', 'ai_condition_api_key', 'ai_condition_model',
                'ai_condition_min_confidence', 'ai_condition_overlay_enabled',
                'ai_condition_auto_scan', 'ai_condition_notify_grade',
            ];
            $checkboxes = ['ai_condition_overlay_enabled', 'ai_condition_auto_scan'];

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - a blank write-only secret field means "keep current"; don't wipe it.
                if ($this->service->isBlankSecret($key, $value)) {
                    continue;
                }

                // #1395(D) - encrypt secrets at rest (ai_condition_api_key) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'ai_condition'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ai-condition')
                ->with('notice', __('AI Condition settings saved.'));
        }

        $grades = DB::table('ahg_dropdown')->where('taxonomy', 'condition_grade')->where('is_active', 1)->orderBy('sort_order')->pluck('label', 'code')->all();

        return view('ahg-settings::ai-condition', compact(
            'menu', 'settings', 'stats', 'clients', 'trainingContributions', 'grades'
        ));
    }

    /**
     * Per-client training contribution counts, keyed by client id:
     * confirmed, eligible, datasets, last_dataset_at.
     */
    protected function trainingContributions(): array
    {
        $out = [];
        $row = fn () => (object) ['confirmed' => 0, 'eligible' => 0, 'datasets' => 0, 'last_dataset_at' => null];

        try {
            if (Schema::hasTable('ahg_ai_condition_assessment')) {
                $confirmed = DB::table('ahg_ai_condition_assessment')
                    ->where('is_confirmed', 1)->whereNotNull('api_client_id')
                    ->groupBy('api_client_id')
                    ->select('api_client_id', DB::raw('COUNT(*) as n'))
                    ->get();
                foreach ($confirmed as $c) {
                    $out[(int) $c->api_client_id] ??= $row();
                    $out[(int) $c->api_client_id]->confirmed = (int) $c->n;
                }

                if (class_exists(\AhgAiServices\Services\ConditionTrainingService::class)) {
                    $items = app(\AhgAiServices\Services\ConditionTrainingService::class)->eligibility()['items'];
                    foreach ($items as $a) {
                        if ($a->api_client_id) {
                            $out[(int) $a->api_client_id] ??= $row();
                            $out[(int) $a->api_client_id]->eligible++;
                        }
                    }
                }
            }

            if (Schema::hasTable('ahg_ai_condition_training_dataset')) {
                $sets = DB::table('ahg_ai_condition_training_dataset')
                    ->whereNotNull('client_id')
                    ->groupBy('client_id')
                    ->select('client_id', DB::raw('COUNT(*) as n'), DB::raw('MAX(created_at) as last_at'))
                    ->get();
                foreach ($sets as $d) {
                    $out[(int) $d->client_id] ??= $row();
                    $out[(int) $d->client_id]->datasets = (int) $d->n;
                    $out[(int) $d->client_id]->last_dataset_at = $d->last_at;
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('AI condition training contributions: ' . $e->getMessage());
        }

        return $out;
    }

    /**
     * POST /admin/ai/condition/client/save
     * Creates a new ahg_ai_condition_client row. Returns JSON for AJAX callers,
     * or redirects back to the settings page for normal form posts.
     */
    public function aiConditionClientSave(Request $request)
    {
        $wantsJson = $request->expectsJson() || $request->ajax();

        if (! Schema::hasTable('ahg_ai_condition_client')) {
            return $wantsJson
                ? response()->json(['success' => false, 'error' => 'Client table not provisioned.'], 500)
                : back()->with('error', __('AI condition client table not provisioned.'));
        }

        $name = trim((string) $request->input('name'));
        $email = trim((string) $request->input('email'));
        if ($name === '' || $email === '') {
            return $wantsJson
                ? response()->json(['success' => false, 'error' => 'Name and email are required.'], 422)
                : back()->with('error', __('Name and email are required.'));
        }

        try {
            $apiKey = 'ahgaic_'.bin2hex(random_bytes(24));
            $id = DB::table('ahg_ai_condition_client')->insertGetId([
                'name' => $name,
                'organization' => $request->input('organization') ?: null,
                'email' => $email,
                'tier' => $request->input('tier', 'free'),
                'api_key' => $apiKey,
                'monthly_limit' => (int) $request->input('monthly_limit', 50),
                'scans_used' => 0,
                'is_active' => 1,
                'can_contribute_training' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($wantsJson) {
                return response()->json(['success' => true, 'id' => $id, 'api_key' => $apiKey]);
            }

            return redirect()->route('settings.ai-condition')
                ->with('notice', __('API client created. Key: :key', ['key' => $apiKey]));
        } catch (\Throwable $e) {
            \Log::error('aiConditionClientSave failed: '.$e->getMessage());

            return $wantsJson
                ? response()->json(['success' => false, 'error' => $e->getMessage()], 500)
                : back()->with('error', __('Failed to create client: :message', ['message' => $e->getMessage()]));
        }
    }

    /**
     * POST /admin/ai/condition/client/revoke
     */
    public function aiConditionClientRevoke(Request $request)
    {
        $id = (int) $request->input('id');
        if (! $id || ! Schema::hasTable('ahg_ai_condition_client')) {
            return response()->json(['success' => false, 'error' => 'Invalid request.'], 422);
        }
        DB::table('ahg_ai_condition_client')->where('id', $id)->update(['is_active' => 0, 'updated_at' => now()]);

        return response()->json(['success' => true]);
    }

    /**
     * POST /admin/ai/condition/client/training-toggle
     */
    public function aiConditionClientTrainingToggle(Request $request)
    {
        $id = (int) $request->input('id');
        $enabled = (int) $request->input('enabled') ? 1 : 0;
        if (! $id || ! Schema::hasTable('ahg_ai_condition_client')) {
            return response()->json(['success' => false, 'error' => 'Invalid request.'], 422);
        }
        DB::table('ahg_ai_condition_client')->where('id', $id)->update([
            'can_contribute_training' => $enabled,
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * GET /admin/ai/condition/api-test
     * Pings the configured AI condition service URL and returns its JSON response.
     */
    /** heratio#1865: is the gateway reachable with this key, and does it offer the condition model? */
    public function aiConditionApiTest()
    {
        $svc = app(\AhgAiServices\Services\ConditionAssessmentService::class);
        if ($reason = $svc->unavailableReason()) {
            return response()->json(['success' => false, 'error' => $reason]);
        }
        try {
            $tags = preg_replace('#/api/chat$#', '/api/tags', $svc->url());
            $response = \Illuminate\Support\Facades\Http::withToken($svc->key())->timeout(10)->get($tags);
            if (! $response->successful()) {
                return response()->json(['success' => false, 'error' => __('The AI gateway answered HTTP :status.', ['status' => $response->status()])]);
            }
            $models = collect($response->json('models', []))->pluck('name')->all();
            $model = $svc->model();

            return in_array($model, $models, true)
                ? response()->json(['success' => true, 'message' => __('Connected to the AI gateway; model :model is available.', ['model' => $model])])
                : response()->json(['success' => false, 'error' => __('Connected to the AI gateway, but it does not offer model :model.', ['model' => $model])]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => __('The AI gateway could not be reached.')]);
        }
    }

    // ─── TTS (Text-to-Speech) ──────────────────────────────────────────
    public function tts(Request $request)
    {
        $menu = $this->buildMenu('tts');

        $settings = ['all' => ['enabled' => '1', 'default_rate' => '1.0', 'read_labels' => '1', 'default_voice' => '', 'default_pitch' => '1.0']];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')->where('setting_group', 'tts')->pluck('setting_value', 'setting_key');
            foreach ($rows as $key => $val) {
                $settings['all'][$key] = $val;
            }
        }

        if ($request->isMethod('post')) {
            foreach ($request->input('tts.all', []) as $key => $value) {
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'tts'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.tts')->with('success', __('Text-to-Speech settings saved.'));
        }

        return view('ahg-settings::tts', compact('menu', 'settings'));
    }

    // ─── AI Services ───────────────────────────────────────────────────
    public function aiServices(Request $request)
    {
        $menu = $this->buildMenu('ai-services');

        // Read from ahg_ner_settings (matches AtoM)
        $settings = [];
        if (Schema::hasTable('ahg_ner_settings')) {
            $settings = DB::table('ahg_ner_settings')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        }

        // Defaults (matching AtoM aiServicesAction)
        $defaults = [
            'ner_enabled' => '1',
            'summarizer_enabled' => '1',
            'spellcheck_enabled' => '0',
            'translation_enabled' => '1',
            'processing_mode' => 'job',
            'summary_field' => 'scopeAndContent',
            'api_url' => (string) config('heratio.ai_gateway_url', ''),
            'api_key' => '<set in ahg_settings>',
            'api_timeout' => '60',
            'auto_extract_on_upload' => '0',
            'ner_entity_types' => '["PERSON","ORG","GPE","DATE"]',
            'summarizer_max_length' => '500',
            'summarizer_min_length' => '100',
            'spellcheck_language' => 'en_ZA',
            'spellcheck_fields' => '["title","scopeAndContent"]',
            'mt_endpoint' => config('heratio.ai_gateway_url') ? rtrim((string) config('heratio.ai_gateway_url'), '/').'/translate' : '',
            'mt_timeout' => '30',
            'translation_source_lang' => 'en',
            'translation_target_lang' => 'af',
            'translation_fields' => '["title","scope_and_content"]',
            'translation_mode' => 'review',
            'translation_overwrite' => '0',
            'translation_sector' => 'archives',
            'translation_save_culture' => '1',
            'translation_field_mappings' => '{}',
            'qdrant_enabled' => '1',
            'qdrant_url' => 'http://localhost:6333',
            'qdrant_collection' => '',
            'qdrant_model' => 'all-MiniLM-L6-v2',
            'qdrant_min_score' => '0.25',
        ];
        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k])) {
                $settings[$k] = $v;
            }
        }

        // Summary target fields
        $summaryFields = [
            'scopeAndContent' => 'Scope and Content',
            'abstract' => 'Abstract',
            'archivalHistory' => 'Archival History',
            'acquisition' => 'Immediate Source of Acquisition',
            'appraisal' => 'Appraisal, Destruction and Scheduling',
            'arrangement' => 'System of Arrangement',
            'physicalCharacteristics' => 'Physical Characteristics',
            'relatedUnitsOfDescription' => 'Related Units of Description',
            'locationOfOriginals' => 'Location of Originals',
            'locationOfCopies' => 'Location of Copies',
            'findingAids' => 'Finding Aids',
            'generalNote' => 'General Note',
        ];

        // Spellcheck languages
        $spellcheckLanguages = [
            'en_US' => 'English (US)',
            'en_GB' => 'English (UK)',
            'en_ZA' => 'English (South Africa)',
            'af_ZA' => 'Afrikaans',
            'zu_ZA' => 'Zulu',
            'xh_ZA' => 'Xhosa',
            'de_DE' => 'German',
            'fr_FR' => 'French',
            'es_ES' => 'Spanish',
            'pt_PT' => 'Portuguese',
            'nl_NL' => 'Dutch',
        ];

        // Spellcheck fields
        $spellcheckFields = [
            'title' => 'Title',
            'scopeAndContent' => 'Scope and Content',
            'abstract' => 'Abstract',
            'archivalHistory' => 'Archival History',
            'acquisition' => 'Immediate Source of Acquisition',
        ];

        // Translation languages (OPUS-MT supported) with culture codes
        $translationLanguages = [
            'en' => ['name' => 'English', 'culture' => app()->getLocale()],
            'af' => ['name' => 'Afrikaans', 'culture' => 'af'],
            'zu' => ['name' => 'Zulu', 'culture' => 'zu'],
            'xh' => ['name' => 'Xhosa', 'culture' => 'xh'],
            'st' => ['name' => 'Sotho', 'culture' => 'st'],
            'tn' => ['name' => 'Tswana', 'culture' => 'tn'],
            'nso' => ['name' => 'Northern Sotho (Sepedi)', 'culture' => 'nso'],
            'ss' => ['name' => 'Swati', 'culture' => 'ss'],
            've' => ['name' => 'Venda', 'culture' => 've'],
            'ts' => ['name' => 'Tsonga', 'culture' => 'ts'],
            'nr' => ['name' => 'Ndebele', 'culture' => 'nr'],
            'sw' => ['name' => 'Swahili', 'culture' => 'sw'],
            'yo' => ['name' => 'Yoruba', 'culture' => 'yo'],
            'ig' => ['name' => 'Igbo', 'culture' => 'ig'],
            'ha' => ['name' => 'Hausa', 'culture' => 'ha'],
            'am' => ['name' => 'Amharic', 'culture' => 'am'],
            'nl' => ['name' => 'Dutch', 'culture' => 'nl'],
            'fr' => ['name' => 'French', 'culture' => 'fr'],
            'de' => ['name' => 'German', 'culture' => 'de'],
            'es' => ['name' => 'Spanish', 'culture' => 'es'],
            'pt' => ['name' => 'Portuguese', 'culture' => 'pt'],
            'it' => ['name' => 'Italian', 'culture' => 'it'],
            'ar' => ['name' => 'Arabic', 'culture' => 'ar'],
            'ru' => ['name' => 'Russian', 'culture' => 'ru'],
            'zh' => ['name' => 'Chinese', 'culture' => 'zh'],
        ];

        // Translatable fields by sector
        $translationFieldsBySector = [
            'archives' => [
                'title' => 'Title', 'scope_and_content' => 'Scope and Content',
                'archival_history' => 'Archival History', 'acquisition' => 'Source of Acquisition',
                'arrangement' => 'Arrangement', 'access_conditions' => 'Access Conditions',
                'reproduction_conditions' => 'Reproduction Conditions', 'finding_aids' => 'Finding Aids',
                'related_units_of_description' => 'Related Units', 'appraisal' => 'Appraisal',
                'accruals' => 'Accruals', 'physical_characteristics' => 'Physical Characteristics',
                'location_of_originals' => 'Location of Originals', 'location_of_copies' => 'Location of Copies',
            ],
            'library' => [
                'title' => 'Title', 'alternate_title' => 'Alternate Title', 'edition' => 'Edition',
                'extent_and_medium' => 'Extent and Medium', 'scope_and_content' => 'Abstract/Summary',
                'access_conditions' => 'Access Conditions', 'reproduction_conditions' => 'Reproduction Conditions',
                'physical_characteristics' => 'Physical Description', 'sources' => 'Sources',
            ],
            'museum' => [
                'title' => 'Object Name/Title', 'alternate_title' => 'Other Names',
                'scope_and_content' => 'Description', 'archival_history' => 'Provenance',
                'acquisition' => 'Acquisition Method', 'physical_characteristics' => 'Physical Description',
                'access_conditions' => 'Display Conditions', 'location_of_originals' => 'Current Location',
                'related_units_of_description' => 'Related Objects',
            ],
            'gallery' => [
                'title' => 'Artwork Title', 'alternate_title' => 'Alternative Titles',
                'scope_and_content' => 'Description/Statement', 'archival_history' => 'Provenance',
                'acquisition' => 'Acquisition', 'physical_characteristics' => 'Medium and Dimensions',
                'access_conditions' => 'Exhibition Conditions', 'reproduction_conditions' => 'Copyright/Reproduction',
                'location_of_originals' => 'Current Location',
            ],
            'dam' => [
                'title' => 'Asset Title', 'alternate_title' => 'Alt Text',
                'scope_and_content' => 'Description', 'access_conditions' => 'Usage Rights',
                'reproduction_conditions' => 'License Terms', 'sources' => 'Source/Credits',
                'finding_aids' => 'Keywords/Tags',
            ],
        ];

        // All target fields for i18n mapping
        $targetFields = [
            'title' => 'Title', 'alternate_title' => 'Alternate Title', 'edition' => 'Edition',
            'extent_and_medium' => 'Extent and Medium', 'archival_history' => 'Archival History',
            'acquisition' => 'Acquisition', 'scope_and_content' => 'Scope and Content',
            'appraisal' => 'Appraisal', 'accruals' => 'Accruals', 'arrangement' => 'Arrangement',
            'access_conditions' => 'Access Conditions', 'reproduction_conditions' => 'Reproduction Conditions',
            'physical_characteristics' => 'Physical Characteristics', 'finding_aids' => 'Finding Aids',
            'location_of_originals' => 'Location of Originals', 'location_of_copies' => 'Location of Copies',
            'related_units_of_description' => 'Related Units of Description', 'rules' => 'Rules',
            'sources' => 'Sources', 'revision_history' => 'Revision History',
        ];

        // Qdrant status check
        $qdrantStatus = $this->checkQdrantStatus(
            $settings['qdrant_url'] ?? 'http://localhost:6333',
            $settings['qdrant_collection'] ?? ''
        );

        if ($request->isMethod('post')) {
            $fieldsToSave = [
                'ner_enabled', 'summarizer_enabled', 'spellcheck_enabled', 'translation_enabled',
                'processing_mode', 'summary_field', 'api_url', 'api_key', 'api_timeout',
                'auto_extract_on_upload', 'summarizer_max_length', 'summarizer_min_length',
                'spellcheck_language', 'mt_endpoint', 'mt_timeout',
                'translation_source_lang', 'translation_target_lang', 'translation_mode',
                'translation_overwrite', 'translation_sector', 'translation_save_culture',
                'qdrant_url', 'qdrant_collection', 'qdrant_model', 'qdrant_min_score',
                'ner_route_nguni', 'ner_route_sotho_tswana', 'ner_route_other', // heratio#1832
            ];

            $checkboxFields = [
                'ner_enabled', 'summarizer_enabled', 'spellcheck_enabled', 'translation_enabled',
                'auto_extract_on_upload', 'translation_overwrite', 'translation_save_culture',
            ];

            foreach ($fieldsToSave as $field) {
                $value = $request->input($field, '');
                // The key is never sent back to the form; blank means keep it.
                if ($field === 'api_key' && trim((string) $value) === '') {
                    continue;
                }
                if (in_array($field, $checkboxFields)) {
                    $value = $request->has($field) && $request->input($field) ? '1' : '0';
                }
                // heratio#1832: a route must be a ner_route dropdown code.
                if (str_starts_with($field, 'ner_route_')
                    && ! in_array($value, \AhgCore\Support\DropdownOptions::codes('ner_route', ['model', 'llm']), true)) {
                    $value = 'model';
                }
                DB::table('ahg_ner_settings')->updateOrInsert(
                    ['setting_key' => $field],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
            }

            // Entity types (checkboxes to JSON)
            $entityTypes = [];
            foreach (['PERSON', 'ORG', 'GPE', 'DATE'] as $type) {
                if ($request->input('entity_'.$type)) {
                    $entityTypes[] = $type;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'ner_entity_types'],
                ['setting_value' => json_encode($entityTypes), 'updated_at' => now()]
            );

            // Spellcheck fields (checkboxes to JSON)
            $spellFields = [];
            foreach (['title', 'scopeAndContent', 'abstract', 'archivalHistory', 'acquisition'] as $f) {
                if ($request->input('spellcheck_field_'.$f)) {
                    $spellFields[] = $f;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'spellcheck_fields'],
                ['setting_value' => json_encode($spellFields), 'updated_at' => now()]
            );

            // Translation fields (checkboxes to JSON)
            $allTranslateFields = [
                'title', 'alternate_title', 'edition', 'extent_and_medium',
                'archival_history', 'acquisition', 'scope_and_content',
                'appraisal', 'accruals', 'arrangement', 'access_conditions',
                'reproduction_conditions', 'physical_characteristics', 'finding_aids',
                'location_of_originals', 'location_of_copies', 'related_units_of_description',
                'rules', 'sources', 'revision_history',
            ];
            $translateFields = [];
            $fieldMappings = [];
            foreach ($allTranslateFields as $f) {
                if ($request->input('translate_field_'.$f)) {
                    $translateFields[] = $f;
                }
                $target = $request->input('translate_target_'.$f, $f);
                if ($target !== $f) {
                    $fieldMappings[$f] = $target;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'translation_fields'],
                ['setting_value' => json_encode($translateFields), 'updated_at' => now()]
            );
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'translation_field_mappings'],
                ['setting_value' => json_encode($fieldMappings), 'updated_at' => now()]
            );

            // Sync to ahg_translation_settings if table exists
            if (Schema::hasTable('ahg_translation_settings')) {
                try {
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.endpoint'],
                        ['setting_value' => (string) $request->input('mt_endpoint', '')]
                    );
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.timeout_seconds'],
                        ['setting_value' => $request->input('mt_timeout', '30')]
                    );
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.target_culture'],
                        ['setting_value' => $request->input('translation_target_lang', 'af')]
                    );
                } catch (\Throwable $e) {
                    // The table exists (checked above), so a failure here is a real
                    // lost write: log it and tell the operator instead of "saved".
                    \Illuminate\Support\Facades\Log::error('[ahg-settings] translation settings save failed: '.$e->getMessage());

                    return redirect()->route('settings.ai-services')
                        ->with('error', __('AI Services settings saved, but the machine translation settings could not be saved. See the error log.'));
                }
            }

            return redirect()->route('settings.ai-services')->with('success', __('AI Services settings saved.'));
        }

        return view('ahg-settings::ai-services', compact(
            'menu', 'settings', 'summaryFields', 'spellcheckLanguages', 'spellcheckFields',
            'translationLanguages', 'translationFieldsBySector', 'targetFields', 'qdrantStatus'
        ));
    }

    /**
     * Same-origin proxy for the "Test Connection" button on the aiServices page.
     * The browser can't hit cross-origin AI hosts directly (CORS + mixed content);
     * doing the test from PHP also matches what the live NER / summarisation
     * services see when they call out.
     */
    public function aiServicesTest(Request $request)
    {
        $url = trim((string) $request->input('url', ''));
        // The form no longer holds the saved key; fall back to it when blank.
        $apiKey = trim((string) $request->input('api_key', ''))
            ?: (string) DB::table('ahg_ner_settings')->where('setting_key', 'api_key')->value('setting_value');

        if ($url === '') {
            return response()->json(['success' => false, 'error' => 'URL is empty'], 422);
        }

        $health = rtrim($url, '/').'/health';

        // #1395(C) - SSRF guard on the request-controlled URL; a blocked/internal
        // host surfaces as a failed test (not a 500).
        // The AI gateway an administrator already saved is trusted even when it
        // resolves to an internal address (on the AHG host ai.theahg.co.za is
        // 127.0.0.1, so every test of the real gateway was refused). Any other
        // host still goes through the guard.
        $savedUrls = [
            (string) DB::table('ahg_ner_settings')->where('setting_key', 'api_url')->value('setting_value'),
            class_exists(\AhgAiServices\Support\AiServicesSettings::class) ? (string) \AhgAiServices\Support\AiServicesSettings::apiUrl() : '',
        ];
        $savedHosts = array_filter(array_map(fn ($u) => strtolower((string) parse_url($u, PHP_URL_HOST)), $savedUrls));
        $testHost = strtolower((string) parse_url($health, PHP_URL_HOST));
        $trusted = $testHost !== '' && in_array($testHost, $savedHosts, true) && in_array(strtolower((string) parse_url($health, PHP_URL_SCHEME)), ['http', 'https'], true);
        $pinned = []; // H-16: the guarded host is pinned to the IPs it was checked on
        if (! $trusted) {
            try {
                $pinned = app(\AhgCore\Services\SsrfGuard::class)->curlOptions($health);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => __('This address is on an internal network. Save it as the AI gateway address first, then test it.')], 200);
            }
        }

        $ch = curl_init($health);
        curl_setopt_array($ch, $pinned + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array_filter([
                'Accept: application/json',
                $apiKey !== '' ? 'X-API-Key: '.$apiKey : null,
            ]),
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return response()->json(['success' => false, 'error' => $err ?: 'no response'], 200);
        }
        if ($code >= 400) {
            return response()->json(['success' => false, 'error' => 'HTTP '.$code], 200);
        }

        $data = json_decode((string) $body, true) ?: [];

        return response()->json([
            'success' => true,
            'data' => [
                'ner_model' => $data['ner_model'] ?? ($data['models']['ner'] ?? null),
                'summarizer_model' => $data['summarizer_model'] ?? ($data['models']['summarizer'] ?? null),
            ],
        ]);
    }

    /**
     * Same-origin proxy for the OPUS-MT "Test" button. Hits /health on the MT
     * adapter, then issues a tiny en→af translate to confirm the model loads.
     */
    public function aiServicesTestMt(Request $request)
    {
        $endpoint = trim((string) $request->input('endpoint', ''));
        $apiKey = trim((string) $request->input('api_key', ''));

        if ($endpoint === '') {
            return response()->json(['success' => false, 'error' => 'Endpoint is empty'], 422);
        }

        $base = preg_replace('#/translate/?$#', '', $endpoint);
        $headers = array_filter([
            'Content-Type: application/json',
            'Accept: application/json',
            $apiKey !== '' ? 'X-API-Key: '.$apiKey : null,
        ]);

        $healthUrl = rtrim($base, '/').'/health';

        // #1395(C) - SSRF guard both request-controlled targets (/health probe and
        // the translate endpoint); a blocked/internal host is a failed test, not a 500.
        try {
            // H-16: validate both and pin each connection to the checked IPs.
            $pinHealth = app(\AhgCore\Services\SsrfGuard::class)->curlOptions($healthUrl);
            $pinEndpoint = app(\AhgCore\Services\SsrfGuard::class)->curlOptions($endpoint);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'Endpoint not allowed'], 200);
        }

        $ch = curl_init($healthUrl);
        curl_setopt_array($ch, $pinHealth + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return response()->json(['success' => false, 'error' => $err ?: 'no response'], 200);
        }
        if ($code >= 400) {
            return response()->json(['success' => false, 'error' => 'HTTP '.$code.' on /health'], 200);
        }

        $health = json_decode((string) $body, true) ?: [];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, $pinEndpoint + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode([
                'source' => 'en', 'target' => 'af', 'text' => 'Hello, how are you?',
            ]),
        ]);
        $tBody = curl_exec($ch);
        $tCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tErr = curl_error($ch);
        curl_close($ch);

        if ($tBody === false || $tCode >= 400) {
            return response()->json([
                'success' => false,
                'error' => $tErr ?: ('translate returned HTTP '.$tCode),
            ], 200);
        }

        $t = json_decode((string) $tBody, true) ?: [];

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $health['status'] ?? 'ok',
                'translator' => $health['models']['translator'] ?? ($health['model'] ?? null),
                'translated' => $t['translated'] ?? $t['translatedText'] ?? null,
            ],
        ]);
    }

    /**
     * Check Qdrant service and collection health.
     */
    protected function checkQdrantStatus(string $url, string $collection): array
    {
        $status = ['service' => false, 'version' => '', 'collections' => [], 'collection_status' => ''];

        try {
            $ch = curl_init(rtrim($url, '/').'/healthz');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $status['service'] = ($code === 200);

            if (! $status['service']) {
                return $status;
            }

            // Get version
            $ch = curl_init(rtrim($url, '/').'/');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
            $resp = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($resp, true);
            $status['version'] = $data['version'] ?? '';

            // List collections
            $ch = curl_init(rtrim($url, '/').'/collections');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
            $resp = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($resp, true);
            if (isset($data['result']['collections'])) {
                foreach ($data['result']['collections'] as $col) {
                    $colName = $col['name'];
                    $ch2 = curl_init(rtrim($url, '/').'/collections/'.$colName);
                    curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
                    $resp2 = curl_exec($ch2);
                    curl_close($ch2);
                    $colData = json_decode($resp2, true);
                    $status['collections'][] = [
                        'name' => $colName,
                        'points' => $colData['result']['points_count'] ?? 0,
                        'status' => $colData['result']['status'] ?? 'unknown',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Qdrant not available
        }

        return $status;
    }

    /**
     * Faces Settings - face detection and recognition.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('faces').
     */
    public function facesSettings(Request $request)
    {
        $menu = $this->buildMenu('faces');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'faces')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            // heratio#1764: gateway route, video sampling, match threshold, public search.
            $request->validate([
                'face_backend' => 'nullable|in:gateway,azure,noop',
                'face_gateway_path' => ['nullable', 'string', 'max:255', 'regex:#^/[A-Za-z0-9/_.-]*$#'],
                'face_video_interval' => 'nullable|numeric|min:1|max:3600',
                'face_match_threshold' => 'nullable|numeric|min:0.1|max:1',
            ]);
            $keys = ['face_enabled', 'face_backend', 'face_gateway_path', 'face_video_interval', 'face_match_threshold', 'face_search_public'];
            $checkboxes = ['face_enabled', 'face_search_public'];

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'faces'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.faces')
                ->with('notice', __('Face detection settings saved.'));
        }

        return view('ahg-settings::faces-settings', compact('menu', 'settings'));
    }

    public function voiceAiSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'voice_ai', 'voice-ai-settings', 'Voice & AI', [
            'voice_enabled', 'voice_continuous_listening', 'voice_show_floating_btn',
            'voice_hover_read_enabled', 'voice_audit_ai_calls',
        ]);
    }
}
