<?php

/**
 * AiControllerBase - shared constructor and helpers for the AI Services controllers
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

use AhgAiServices\Services\DonutService;
use AhgAiServices\Services\LlmFinetuneService;
use AhgAiServices\Services\HtrService;
use AhgAiServices\Services\LlmService;
use AhgAiServices\Services\NerService;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;
use Illuminate\Routing\Controller;

/**
 * Shared base for the AI Services controllers (split out of the former
 * AiController). Holds the injected services and the helpers used by more
 * than one controller.
 */
abstract class AiControllerBase extends Controller
{
    protected LlmService $llmService;
    protected NerService $nerService;
    protected HtrService $htrService;
    protected DonutService $donutService;
    protected LlmFinetuneService $llmFinetuneService;

    public function __construct(LlmService $llmService, NerService $nerService, HtrService $htrService, DonutService $donutService, LlmFinetuneService $llmFinetuneService)
    {
        $this->llmService = $llmService;
        $this->nerService = $nerService;
        $this->htrService = $htrService;
        $this->donutService = $donutService;
        $this->llmFinetuneService = $llmFinetuneService;
        // HTR routes take file and folder paths from the browser: confine them.
        // Registered for every AI controller (as before the split); the guard
        // only acts on paths containing /htr/.
        $this->middleware(\AhgAiServices\Http\Middleware\HtrPathGuard::class);
    }

    /**
     * #1406 P3 - the AI fence (#1388 Principle 5). Restricted community material
     * must never be handed to an AI model - it would leave the sovereignty
     * boundary (bytes to the gateway, embeddings stored, entities extracted).
     * Data-centric: no staff/admin bypass. Returns a 403 refusal response when
     * the record is ineligible, or null to proceed.
     */
    protected function aiFence(int $id)
    {
        // SECURITY: the AI tools read the record's text and files, so they
        // follow the record page's read rule. Editors pass /admin/ai, but
        // repository or record read rules can still fence them off a record.
        if (! \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'read', $id)) {
            return response()->json(['success' => false, 'error' => 'Object not found'], 404);
        }
        if (! \AhgCore\Services\TermProtocolGate::isModelEligible($id)) {
            return response()->json([
                'success' => false,
                'error'   => 'This record carries a community access protocol that restricts automated (AI) processing. A community steward or administrator must review it before AI tools can run on it.',
                'fence'   => 'community_protocol',
            ], 403);
        }
        // heratio#1803: "No AI processing" on the record, a collection above it or its repository.
        if (\AhgCore\Services\AiOptOutService::isExcluded($id)) {
            return response()->json(['success' => false, 'error' => \AhgCore\Services\AiOptOutService::message($id), 'fence' => 'ai_optout'], 403);
        }

        return null;
    }

    /* ================================================================== */
    /*  Private helper methods for NER/Suggest/Batch                       */
    /* ================================================================== */

    /**
     * Resolve api_url / api_key against the same precedence the rest of the
     * codebase uses: ahg_ner_settings (the AI Services settings page is the
     * canonical writer) → ahg_ai_settings.general (legacy AtoM-era store,
     * kept for back-compat) → hardcoded default. Mirrors the lookup in
     * NerService::loadSetting and LlmService::getSetting so the two tables
     * can't drift behind AiController's back. See the Test Connection /
     * Show API Key fix on /admin/ahgSettings/aiServices for context.
     */
    protected function getAiApiUrl(): string
    {
        return $this->loadGeneralAiSetting('api_url', (string) config('heratio.ai_gateway_url', ''));
    }

    protected function aiNotConfigured(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => false,
            'error'   => 'The AI service is not configured. Set the API URL in AI Services settings or HERATIO_AI_GATEWAY_URL.',
        ], 503);
    }

    protected function getAiApiKey(): string
    {
        return $this->loadGeneralAiSetting('api_key', '');
    }

    protected function loadGeneralAiSetting(string $key, string $default): string
    {
        try {
            $v = DB::table('ahg_ner_settings')
                ->where('setting_key', $key)
                ->value('setting_value');
            if ($v !== null && $v !== '') {
                return (string) $v;
            }

            $v = DB::table('ahg_ai_settings')
                ->where('feature', 'general')
                ->where('setting_key', $key)
                ->value('setting_value');
            if ($v !== null && $v !== '') {
                return (string) $v;
            }
        } catch (\Throwable $e) {
            // table missing during boot - fall through to default
        }

        return $default;
    }

    protected function getInformationObject(int $id, string $culture = 'en'): ?object
    {
        return DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->where('information_object.id', $id)
            ->select(
                'information_object.id',
                'information_object.parent_id',
                'information_object.repository_id',
                'information_object.level_of_description_id',
                I18nFallback::col('information_object_i18n', 'title', 'title'),
                I18nFallback::col('information_object_i18n', 'scope_and_content', 'scopeAndContent'),
                I18nFallback::col('information_object_i18n', 'archival_history', 'archivalHistory'),
                I18nFallback::col('information_object_i18n', 'extent_and_medium', 'extentAndMedium'),
                I18nFallback::col('information_object_i18n', 'arrangement', 'arrangement'),
                I18nFallback::col('information_object_i18n', 'physical_characteristics', 'physicalCharacteristics'),
                I18nFallback::col('information_object_i18n', 'acquisition', 'acquisition')
            )
            ->first();
    }

    protected function getObjectText(object $object): string
    {
        $parts = [];
        if (!empty($object->title))             $parts[] = $object->title;
        if (!empty($object->scopeAndContent))    $parts[] = $object->scopeAndContent;
        if (!empty($object->archivalHistory))    $parts[] = $object->archivalHistory;
        if (!empty($object->extentAndMedium))    $parts[] = $object->extentAndMedium;
        if (!empty($object->arrangement))        $parts[] = $object->arrangement;
        return implode("\n\n", $parts);
    }

    protected function getObjectTextForSummary(object $object): string
    {
        $parts = [];
        if (!empty($object->title))                $parts[] = $object->title;
        if (!empty($object->archivalHistory))       $parts[] = $object->archivalHistory;
        if (!empty($object->extentAndMedium))       $parts[] = $object->extentAndMedium;
        if (!empty($object->arrangement))           $parts[] = $object->arrangement;
        if (!empty($object->physicalCharacteristics)) $parts[] = $object->physicalCharacteristics;
        if (!empty($object->acquisition))           $parts[] = $object->acquisition;
        return implode("\n\n", $parts);
    }

    protected function getDigitalObjectPath(int $objectId, string $type = 'any'): ?string
    {
        $digitalObjects = DB::table('digital_object')
            ->where('object_id', $objectId)
            ->whereNull('parent_id')
            ->orderByDesc('id')
            ->get();

        if ($digitalObjects->isEmpty()) {
            return null;
        }

        $pdfExts   = ['pdf'];
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'tif', 'tiff', 'bmp', 'webp'];

        $allowedExts = match ($type) {
            'pdf'   => $pdfExts,
            'image' => $imageExts,
            default => array_merge($pdfExts, $imageExts),
        };

        // An object can carry several digital objects (e.g. a master PDF plus
        // a JPEG thumbnail). Walk every candidate and return the first whose
        // extension matches the requested $type - never give up after one row.
        foreach ($digitalObjects as $digitalObject) {
            $path = $digitalObject->path ?? null;
            $name = $digitalObject->name ?? null;
            if (!$path || !$name) {
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) {
                continue;
            }

            // The stored path already begins with "/uploads/", so the NAS
            // storage root (heratio.storage_path) is the correct base on this
            // install; uploads_path is the fallback.
            $rel = ltrim($path, '/') . $name;
            $candidates = [
                rtrim((string) config('heratio.storage_path'), '/') . '/' . $rel,
                rtrim((string) config('heratio.uploads_path'), '/') . '/' . $rel,
            ];

            foreach ($candidates as $fullPath) {
                if (is_file($fullPath)) {
                    return $fullPath;
                }
            }
        }

        return null;
    }

    protected function callNerApi(string $apiUrl, string $apiKey, ?string $text = null, ?string $pdfPath = null): ?array
    {
        try {
            $base = rtrim($apiUrl, '/');
            if ($pdfPath) {
                // PDF: multipart upload to /ner/extract-pdf - the API host
                // can't see our local filesystem, so we send the file bytes.
                $response = \Illuminate\Support\Facades\Http::timeout(120)
                    ->withHeaders(['X-API-Key' => $apiKey])
                    ->attach('file', file_get_contents($pdfPath), basename($pdfPath))
                    ->post($base . '/ner/extract-pdf');
            } else {
                $response = \Illuminate\Support\Facades\Http::timeout(120)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-API-Key'    => $apiKey,
                    ])
                    ->post($base . '/ner/extract', ['text' => $text]);
            }

            $body = $response->json();
            if (!is_array($body)) return ['success' => false, 'error' => 'non-JSON response'];

            // The upstream API returns {success, entities:{PERSON,ORG,GPE,DATE}}
            // but the UI expects entity_count too - compute it here so we
            // don't show "0 entities found" when the API found some.
            if (!isset($body['entity_count']) && !empty($body['entities']) && is_array($body['entities'])) {
                $body['entity_count'] = array_sum(array_map(
                    fn ($v) => is_array($v) ? count($v) : 0,
                    $body['entities']
                ));
            }
            return $body;
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Second NER write path (the callNerApi() flow, distinct from
     * NerService::createAccessPoints()).
     *
     * heratio#132: when the upstream API returns entities_v2 (a flat list of
     * {value, type, offset_start, offset_end, score}), iterate that instead of
     * the legacy entities dict so real character offsets + per-entity score
     * reach the authority-resolution promoter. Pre-deploy (no entities_v2) the
     * legacy dict iteration is kept, writing a null confidence (honest: no
     * per-entity score) and promoting with a null offset (lossy).
     *
     * @param array                                  $entities         legacy {PERSON:[...],ORG:[...],...}
     * @param list<array{value:string,type:string,offset_start:int,offset_end:int,score:float|null}>|null $detailedEntities
     *        the parsed entities_v2 list, or null/empty when the API did not return it.
     */
    protected function saveExtraction(int $objectId, array $entities, ?string $sourceText = null, ?array $detailedEntities = null): void
    {
        try {
            // A re-run replaces the pipeline's own pending entities, never ones a
            // person proposed through the API (heratio#1559): those extractions
            // are labelled "<source>:u<user id>".
            DB::table('ahg_ner_entity')
                ->where('object_id', $objectId)
                ->where('status', 'pending')
                ->whereNotIn('extraction_id', DB::table('ahg_ner_extraction')
                    ->where('object_id', $objectId)->where('backend_used', 'like', '%:u%')->select('id'))
                ->delete();

            // #1472: open a ledger row and CLOSE it below. This used to insert
            // status='pending' and never come back, so the table recorded that a
            // scan had started and never what became of it - 192 rows stuck
            // 'pending' with entity_count 0 while their entities sat in
            // ahg_ner_entity, and the POPIA stats that read these two columns
            // under-reporting by half.
            $extractionId = \AhgAiServices\Support\NerExtractionLedger::open($objectId, 'local');
            $savedEntities = 0;

            if (!empty($detailedEntities)) {
                // entities_v2 path: real offsets + real (or null) score.
                $seen = [];
                foreach ($detailedEntities as $rec) {
                    $value = trim((string) ($rec['value'] ?? ''));
                    $type  = (string) ($rec['type'] ?? '');
                    if ($value === '' || $type === '') {
                        continue;
                    }
                    // De-dup on type+value, same intent as the legacy branch.
                    $key = $type . '|' . strtolower($value);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    // score is a real float OR null. Never a fabricated constant.
                    $score = $rec['score'] ?? null;
                    $score = ($score === null) ? null : (float) $score;

                    $nerEntityId = (int) DB::table('ahg_ner_entity')->insertGetId([
                        'extraction_id' => $extractionId,
                        'object_id'     => $objectId,
                        'entity_type'   => $type,
                        'entity_value'  => $value,
                        'confidence'    => $score,
                        'status'        => 'pending',
                        'created_at'    => now(),
                    ]);
                    if ($score === null) {
                        app(\AhgAiServices\Services\NerEvidenceScorer::class)->scoreIds([$nerEntityId]); // #1501
                    }

                    $this->promoteMention(
                        $nerEntityId,
                        $sourceText,
                        ['start' => (int) ($rec['offset_start'] ?? 0), 'end' => (int) ($rec['offset_end'] ?? 0)],
                        $score
                    );
                    $savedEntities++;
                }

                // A count of 0 here is a real result - scanned, found nothing -
                // and is now distinguishable from a scan that never finished.
                \AhgAiServices\Support\NerExtractionLedger::complete($extractionId, $savedEntities);

                return;
            }

            // Legacy path: no entities_v2 (pre-deploy). value + type only,
            // no offsets, no score - write a null confidence (honest) and
            // promote with a null offset (lossy stripos derivation).
            $uniqueEntities = [];
            foreach ($entities as $type => $values) {
                $seen = [];
                foreach ($values as $value) {
                    $key = strtolower(trim($value));
                    if (!isset($seen[$key])) {
                        $seen[$key] = $value;
                    }
                }
                $uniqueEntities[$type] = array_values($seen);
            }

            foreach ($uniqueEntities as $type => $values) {
                foreach ($values as $value) {
                    $nerEntityId = (int) DB::table('ahg_ner_entity')->insertGetId([
                        'extraction_id' => $extractionId,
                        'object_id'     => $objectId,
                        'entity_type'   => $type,
                        'entity_value'  => $value,
                        'confidence'    => null,
                        'status'        => 'pending',
                        'created_at'    => now(),
                    ]);
                    app(\AhgAiServices\Services\NerEvidenceScorer::class)->scoreIds([$nerEntityId]); // #1501

                    $this->promoteMention($nerEntityId, $sourceText);
                    $savedEntities++;
                }
            }

            \AhgAiServices\Support\NerExtractionLedger::complete($extractionId, $savedEntities);
        } catch (\Exception $e) {
            // A failed scan is not a clean scan. Record it as failed so the two
            // stay apart, which is the ambiguity that hid this for seven months.
            \AhgAiServices\Support\NerExtractionLedger::fail($extractionId ?? null, $e->getMessage());
            \Log::error("NER save error: " . $e->getMessage());
        }
    }

    /**
     * Hook a newly-inserted ahg_ner_entity row into the authority-resolution
     * mention workflow. Safe no-op when the ahg-authority-resolution package
     * is not installed.
     *
     * @param array{start:int,end:int}|null $knownOffset  exact offsets from entities_v2
     * @param float|null                    $realConfidence  per-entity score from entities_v2
     */
    protected function promoteMention(
        int $nerEntityId,
        ?string $sourceText = null,
        ?array $knownOffset = null,
        ?float $realConfidence = null
    ): void {
        if ($nerEntityId <= 0
            || !class_exists(\AhgAuthorityResolution\Services\PromoteToMentionService::class)
        ) {
            return;
        }
        try {
            app(\AhgAuthorityResolution\Services\PromoteToMentionService::class)
                ->promote($nerEntityId, $sourceText, $knownOffset, $realConfidence);
        } catch (\Throwable $e) {
            \Log::warning('AiController::saveExtraction mention promotion failed (id=' . $nerEntityId . '): ' . $e->getMessage());
        }
    }

    /**
     * Pull the entities_v2 list out of a raw callNerApi() response.
     * Defensive: returns an empty array when the key is absent (pre-deploy)
     * or malformed, so callers fall back to the legacy entities dict.
     *
     * @return list<array{value:string,type:string,offset_start:int,offset_end:int,score:float|null}>
     */
    protected function extractDetailedEntities(?array $result): array
    {
        $v2 = $result['entities_v2'] ?? null;
        if (!is_array($v2)) {
            return [];
        }
        $out = [];
        foreach ($v2 as $rec) {
            if (!is_array($rec)) {
                continue;
            }
            $value = trim((string) ($rec['value'] ?? ''));
            $type  = (string) ($rec['type'] ?? '');
            if ($value === '' || $type === '') {
                continue;
            }
            $score = $rec['score'] ?? null;
            $score = ($score === null) ? null : (float) $score;
            $out[] = [
                'value'        => $value,
                'type'         => $type,
                'offset_start' => (int) ($rec['offset_start'] ?? 0),
                'offset_end'   => (int) ($rec['offset_end'] ?? 0),
                'score'        => $score,
            ];
        }
        return $out;
    }

    /**
     * A generated summary goes to AI > Suggest review as a proposed scope and
     * content, never straight onto the record: an archivist approves, edits
     * or rejects it, as with every other AI text. Returns true when queued.
     */
    protected function saveScopeAndContent(int $objectId, string $summary, string $culture): bool
    {
        try {
            $pending = DB::table('ahg_description_suggestion')->where('object_id', $objectId)->where('status', 'pending')
                ->where('suggested_text', $summary)->exists();
            if ($pending) {
                return true;
            }
            $existing = DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $culture)->value('scope_and_content');
            DB::table('ahg_description_suggestion')->insert([
                'object_id' => $objectId,
                'suggested_text' => $summary,
                'existing_text' => $existing === null ? null : mb_strcut((string) $existing, 0, 65000),
                'source_data' => json_encode(['kind' => 'field', 'field' => 'scope_and_content', 'culture' => $culture,
                    'evidence' => 'Generated summary of the record', 'sources' => [], 'proposed_via' => 'Generate summary'], JSON_UNESCAPED_UNICODE),
                'status' => 'pending',
                'model_used' => 'summarizer',
                'created_by' => auth()->id() ?: null,
                'created_at' => now(),
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('Error queuing summary suggestion: '.$e->getMessage());

            return false;
        }
    }
}
