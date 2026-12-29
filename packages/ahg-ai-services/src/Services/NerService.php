<?php

/**
 * NerService - Service for Heratio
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



namespace AhgAiServices\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use AhgCore\Support\I18nFallback;

/**
 * NER (Named Entity Recognition) Service
 *
 * Extracts named entities from text using either the AHG AI API
 * or the LLM service as fallback. Creates access points (term
 * entries in object_term_relation) for extracted entities.
 *
 * Ported from ahgAIPlugin ahgNerService.php
 */
class NerService
{
    // AtoM taxonomy/term type IDs (from class table inheritance)
    private const CORPORATE_BODY_ID       = 131;
    private const PERSON_ID               = 132;
    private const NAME_ACCESS_POINT_ID    = 161;
    private const TAXONOMY_PLACE_ID       = 42;
    private const TAXONOMY_SUBJECT_ID     = 35;
    private const TAXONOMY_NAME_ID        = 3;

    private LlmService $llmService;
    private string $apiUrl;
    private string $apiKey;
    private int $timeout;

    /**
     * Cached AI API health response (model name + version) so we can stamp every
     * recorded inference without hitting /health on every call. Refreshed
     * lazily by resolveModelIdentity().
     *
     * @var array{model:string,version:string}|null
     */
    private ?array $modelIdentity = null;

    /** [model, version|null] reported by the last successful API extraction. */
    private ?array $lastApiModel = null;

    /**
     * Raw entities_v2 list from the most recent extract() / extractViaApi() /
     * extractFromPdf() call. Each record is
     * {value, type, offset_start, offset_end, score}. Empty array when the
     * upstream API did not return the entities_v2 key (pre-deploy) or when
     * extraction fell back to the LLM path.
     *
     * heratio#132: this is how the API's per-entity offsets + scores reach
     * createAccessPoints() without changing the extract() return shape.
     * Read it via lastDetailedEntities().
     *
     * @var list<array{value:string,type:string,offset_start:int,offset_end:int,score:float|null}>
     */
    private array $lastDetailedEntities = [];

    public function __construct(LlmService $llmService)
    {
        $this->llmService = $llmService;
        $this->apiUrl     = $this->loadSetting('api_url', \AhgCore\Support\AiGateway::base());
        $this->apiKey     = $this->loadSetting('api_key', '');
        $this->timeout    = (int) $this->loadSetting('api_timeout', '60');
    }

    /**
     * Extract named entities from text.
     *
     * Uses the AHG AI API if available, falls back to LLM-based extraction.
     *
     * Issue #750: when $digitalObjectId is supplied, embedded EXIF / IPTC /
     * XMP hints (date, place, creator, subjects) are fetched via
     * EmbeddedMetadataContextService and prepended to the source text as a
     * disambiguation prefix that the upstream NER API + LLM fallback both
     * see. Empty or absent hints are a silent no-op.
     *
     * @return array ['persons' => [], 'organizations' => [], 'places' => [], 'dates' => []]
     */
    public function extract(string $text, ?int $digitalObjectId = null, ?string $language = null, ?int $objectId = null): array
    {
        $default = ['persons' => [], 'organizations' => [], 'places' => [], 'dates' => []];

        // #750 - resolve and inject embedded-metadata hints before any dispatch.
        $contextHints = $this->resolveContextHints($digitalObjectId);
        $text         = $this->prependContextHints($text, $contextHints);

        // Reset the per-call detailed-entity buffer up front so a caller that
        // reads lastDetailedEntities() after a gated/empty/LLM-fallback call
        // never sees stale entities_v2 data from a previous extraction.
        $this->lastDetailedEntities = [];

        // Gate: check if NER is enabled in AI Services settings
        if ($this->loadSetting('ner_enabled', '1') !== '1') {
            return $default;
        }
        // heratio#1803: no NER on a record whose AI processing is switched off.
        if ($digitalObjectId && \AhgCore\Services\AiOptOutService::isExcluded($digitalObjectId)) {
            return $default;
        }

        if (empty(trim($text))) {
            return $default;
        }

        // #667 Phase 1 - per-tenant quota gate. The gate runs BEFORE both
        // dispatch paths (API + LLM fallback) so an over-budget tenant
        // cannot side-step it by toggling settings.
        try {
            app(\AhgAiServices\Services\QuotaService::class)->consume('ner');
        } catch (\AhgAiServices\Exceptions\QuotaExceededException $e) {
            Log::info('[ahg-ai] NER blocked by quota', $e->toArray());
            throw $e;
        } catch (\Throwable) {
            // soft-fail
        }
        $t0 = microtime(true);

        // #667 Phase 1 - gazetteer pre-pass. Custom entities the operator
        // has curated are tagged BEFORE the ML model runs so high-value
        // local labels (project codes, micro-places, etc.) are never
        // missed by the ML pipeline.
        $gazetteer = [
            'buckets' => ['persons' => [], 'organizations' => [], 'places' => [], 'dates' => [], 'customs' => []],
            'detailed' => [],
        ];
        try {
            $gazetteer = app(\AhgAiServices\Services\NerGazetteerService::class)->scan($text, NerLanguageService::resolve($text, $language, $digitalObjectId, $objectId)['code']); // #1832
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] NER gazetteer pre-pass failed: ' . $e->getMessage());
        }

        // heratio#1832: each language group takes the route staff chose for it
        // (ner_route_<group>): the NER model or the general AI model, both
        // through the gateway. Persons in Nguni text lose the noun-class prefix.
        $lang = NerLanguageService::lastCode();
        $this->lastRoute = $this->routeFor($lang);
        $nguni = NerLanguageService::group($lang) === 'nguni';

        if ($this->lastRoute === self::ROUTE_LLM) {
            $llm = $this->llmService->extractEntities($text, NerLanguageService::languageName($lang));
            $this->logContextEventIfAny('ner', $digitalObjectId, $contextHints);

            return $this->stripPrefixes($this->mergeGazetteer($llm, $gazetteer['buckets']), $nguni);
        }

        // Try the dedicated AI API first
        $apiResult = $this->extractViaApi($text, $lang);

        if ($apiResult !== null) {
            $this->captureDetailedEntities($apiResult);
            // Splice gazetteer hits into the detailed list so downstream
            // overlays render them with the same shape as ML hits.
            foreach ($gazetteer['detailed'] as $rec) {
                $this->lastDetailedEntities[] = [
                    'value'        => $rec['value'],
                    'type'         => $rec['type'],
                    'offset_start' => $rec['offset_start'],
                    'offset_end'   => $rec['offset_end'],
                    'score'        => null,
                ];
            }
            $normalised = $this->normalizeApiResult($apiResult);
            $merged = $this->mergeGazetteer($normalised, $gazetteer['buckets']);
            $modelId = (string) ($apiResult['model'] ?? 'ner-gateway');
            // The model that actually answered, for extractAndRecord(): /health
            // reports only a version, which recorded every run as model "unknown".
            if (! empty($apiResult['model'])) {
                $this->lastApiModel = [(string) $apiResult['model'], isset($apiResult['model_version']) ? (string) $apiResult['model_version'] : null];
            }
            $this->logInferenceReceipt(
                'ner',
                $modelId,
                $apiResult['model_version'] ?? null,
                $text,
                (string) json_encode($merged, JSON_UNESCAPED_UNICODE),
                NerLanguageService::receiptExtra(),
            );
            try {
                app(\AhgAiServices\Services\CostService::class)->record('ner', $modelId, [
                    'duration_ms' => (int) round((microtime(true) - $t0) * 1000),
                ]);
            } catch (\Throwable) {
                // never block inference
            }
            $this->logContextEventIfAny('ner', $digitalObjectId, $contextHints);
            return $this->stripPrefixes($merged, $nguni);
        }

        // Fall back to LLM-based extraction (no per-entity offsets/scores).
        // The LlmService::complete path already emits its own receipt, so we
        // don't double-log here. Tell the downstream LLM gate to skip
        // re-debiting the bucket - we've already debited 'ner' above.
        $this->lastRoute = self::ROUTE_LLM; // the NER model did not answer
        $llm = $this->llmService->extractEntities($text, NerLanguageService::languageName($lang));
        $this->logContextEventIfAny('ner', $digitalObjectId, $contextHints);
        return $this->stripPrefixes($this->mergeGazetteer($llm, $gazetteer['buckets']), $nguni);
    }

    public const ROUTE_MODEL = 'model';

    public const ROUTE_LLM = 'llm';

    /** The route the last extract() took, for the evaluation record. */
    private string $lastRoute = self::ROUTE_MODEL;

    public function lastRoute(): string
    {
        return $this->lastRoute;
    }

    /** ner_route_<group> for the language's group; the NER model when unset or unknown. */
    public function routeFor(?string $language): string
    {
        $route = $this->loadSetting('ner_route_' . NerLanguageService::group($language), self::ROUTE_MODEL);

        return $route === self::ROUTE_LLM ? self::ROUTE_LLM : self::ROUTE_MODEL;
    }

    /** heratio#1832: persons in Nguni text without the noun-class prefix ("UNelson Mandela"). */
    private function stripPrefixes(array $buckets, bool $nguni): array
    {
        if (! $nguni) {
            return $buckets;
        }
        $buckets['persons'] = array_values(array_unique(array_map(
            fn ($n) => is_string($n) ? NerLanguageService::stripNguniPrefix($n) : $n,
            $buckets['persons'] ?? []
        ), SORT_REGULAR));
        foreach ($this->lastDetailedEntities as &$e) {
            if (($e['type'] ?? '') === 'PERSON' && is_string($e['value'] ?? null)) {
                $e['value'] = NerLanguageService::stripNguniPrefix($e['value']);
            }
        }
        unset($e);

        return $buckets;
    }

    /**
     * #750 - resolve embedded-metadata hints for the given digital_object.
     * Falls back to the empty DTO on any failure so inference never breaks.
     */
    private function resolveContextHints(?int $digitalObjectId): \AhgAiServices\DTO\AiContextHints
    {
        if ($digitalObjectId === null || $digitalObjectId <= 0) {
            return \AhgAiServices\DTO\AiContextHints::empty();
        }
        try {
            return app(\AhgAiServices\Services\EmbeddedMetadataContextService::class)
                ->forDigitalObject($digitalObjectId);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] NerService resolveContextHints failed: ' . $e->getMessage());
            return \AhgAiServices\DTO\AiContextHints::empty();
        }
    }

    /**
     * #750 - prepend the hint prefix to the prompt input. Idempotent: an
     * empty hint set returns the text untouched.
     */
    private function prependContextHints(string $text, \AhgAiServices\DTO\AiContextHints $hints): string
    {
        if ($hints->isEmpty()) {
            return $text;
        }
        return $hints->toPromptPrefix() . "\n\n" . $text;
    }

    /**
     * #750 - audit hook. Logs "the AI saw these hints" to the inference
     * receipt chain so operators can audit per-call context.
     */
    private function logContextEventIfAny(string $service, ?int $digitalObjectId, \AhgAiServices\DTO\AiContextHints $hints): void
    {
        if ($digitalObjectId === null || $digitalObjectId <= 0 || $hints->isEmpty()) {
            return;
        }
        try {
            app(\AhgAiServices\Services\EmbeddedMetadataContextService::class)
                ->logContextEvent($service, $digitalObjectId, $hints);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] NerService logContextEventIfAny failed: ' . $e->getMessage());
        }
    }

    /**
     * #667 Phase 1 - merge gazetteer hits into ML buckets. Gazetteer wins
     * on dedup (case-insensitive). Returns the canonical NER bucket shape.
     *
     * @param array<string,list<string>> $ml
     * @param array<string,list<string>> $gaz
     * @return array<string,list<string>>
     */
    private function mergeGazetteer(array $ml, array $gaz): array
    {
        try {
            return app(\AhgAiServices\Services\NerGazetteerService::class)->merge($ml, $gaz);
        } catch (\Throwable) {
            return $ml;
        }
    }

    private function logInferenceReceipt(
        string $service,
        string $modelId,
        ?string $modelVersion,
        string $input,
        string $output,
        array $extra = [],
    ): void {
        if (!class_exists(\AhgAiCompliance\Services\InferenceLogger::class)) {
            return;
        }
        try {
            app(\AhgAiCompliance\Services\InferenceLogger::class)
                ->log($service, $modelId, $modelVersion, $input, $output, $extra);
        } catch (\Throwable) {
            // chain failure must not abort inference
        }
    }

    /**
     * Per-entity detailed records (value/type/offsets/score) from the most
     * recent extract()/extractFromPdf() call.
     *
     * heratio#132: when the upstream API returns the entities_v2 key, this is
     * non-empty and carries real character offsets + per-entity score (which
     * may itself be null - spaCy emits no confidence). Empty array means the
     * API did not return entities_v2 (pre-deploy) or extraction fell back to
     * the LLM path; callers must then use the legacy lossy path.
     *
     * @return list<array{value:string,type:string,offset_start:int,offset_end:int,score:float|null}>
     */
    public function lastDetailedEntities(): array
    {
        return $this->lastDetailedEntities;
    }

    /**
     * Parse the entities_v2 list out of a raw API response and stash it in
     * $lastDetailedEntities. Defensive: a missing/malformed entities_v2 key
     * leaves the buffer empty so callers fall back to the legacy path.
     */
    private function captureDetailedEntities(array $apiResult): void
    {
        $this->lastDetailedEntities = [];

        $v2 = $apiResult['entities_v2'] ?? null;
        if (!is_array($v2)) {
            return;
        }

        foreach ($v2 as $rec) {
            if (!is_array($rec)) {
                continue;
            }
            $value = trim((string) ($rec['value'] ?? ''));
            $type  = (string) ($rec['type'] ?? '');
            if ($value === '' || $type === '') {
                continue;
            }
            // score is a float OR null - spaCy's standard NER emits no
            // per-entity confidence today. Never fabricate one.
            $score = $rec['score'] ?? null;
            $score = ($score === null) ? null : (float) $score;

            $this->lastDetailedEntities[] = [
                'value'        => $value,
                'type'         => $type,
                'offset_start' => (int) ($rec['offset_start'] ?? 0),
                'offset_end'   => (int) ($rec['offset_end'] ?? 0),
                'score'        => $score,
            ];
        }
    }

    /**
     * Extract entities from a PDF file via the AI API.
     */
    public function extractFromPdf(string $filePath): array
    {
        $default = ['persons' => [], 'organizations' => [], 'places' => [], 'dates' => []];

        // Reset the detailed-entity buffer for this call (same contract as
        // extract()): a failed/empty PDF extraction must not expose stale data.
        $this->lastDetailedEntities = [];

        if (!file_exists($filePath)) {
            return $default;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['X-API-Key' => $this->apiKey])
                ->attach('file', file_get_contents($filePath), basename($filePath))
                ->post($this->apiUrl . '/ner/extract-pdf');

            if ($response->successful()) {
                $body = $response->json();
                if (!empty($body['success'])) {
                    $this->captureDetailedEntities($body);
                    return $this->normalizeApiResult($body);
                }
            }
        } catch (\Exception $e) {
            Log::warning('NerService::extractFromPdf failed: ' . $e->getMessage());
        }

        return $default;
    }

    /**
     * Extract named entities AND record the inference.
     *
     * Issue #61 / ADR-0002: this is the canonical entry point for any caller
     * that has a target information_object id. Logs one inference per call
     * (input = text, output = entities json) tagged with model + version
     * via getApiHealth(), confidence = NULL (the current API does not expose
     * per-entity scores; once the upstream API returns scores, we will
     * record per-entity instead).
     *
     * Returns the same shape as extract() so callers swap one for the other.
     */
    public function extractAndRecord(string $text, int $informationObjectId, ?int $userId = null, ?int $digitalObjectId = null): array
    {
        $t0 = microtime(true);
        $this->lastApiModel = null;
        $entities = $this->extract($text, $digitalObjectId, null, $informationObjectId);
        $elapsedMs = (int) round((microtime(true) - $t0) * 1000);

        try {
            $svc = app(\AhgProvenanceAi\Services\InferenceService::class);
            [$inHash, $inExc]   = \AhgProvenanceAi\DTO\InferenceRecord::hashAndExcerpt($text);
            $outputJson         = json_encode($entities, JSON_UNESCAPED_UNICODE);
            [$outHash, $outExc] = \AhgProvenanceAi\DTO\InferenceRecord::hashAndExcerpt((string) $outputJson);
            [$model, $version]  = $this->resolveModelIdentity();
            if ($this->lastApiModel !== null) {
                $model   = $this->lastApiModel[0];
                $version = $this->lastApiModel[1] ?? $version;
            }

            NerLanguageService::stampInference($svc->record(new \AhgProvenanceAi\DTO\InferenceRecord(
                serviceName:      'NER',
                modelName:        $model,
                modelVersion:     $version,
                inputHash:        $inHash,
                outputHash:       $outHash,
                targetEntityType: 'information_object',
                targetEntityId:   $informationObjectId,
                targetField:      'access_points',
                confidence:       null,
                standard:         'ICIP-name-access-points',
                endpoint:         $this->apiUrl . '/ner/extract',
                inputExcerpt:     $inExc,
                outputExcerpt:    $outExc,
                elapsedMs:        $elapsedMs,
                userId:           $userId,
            )));
        } catch (\Throwable $e) {
            // Defence in depth: provenance failure must never break the
            // user-visible NER flow. Log + continue with the entities.
            Log::warning('NerService::extractAndRecord provenance write failed: ' . $e->getMessage());
        }

        return $entities;
    }

    /**
     * Resolve the upstream model name + version, cached for the life of this
     * service instance. Falls back to ('unknown', 'unknown') if /health does
     * not respond or the response shape is unexpected.
     *
     * @return array{0:string,1:string} [model, version]
     */
    protected function resolveModelIdentity(): array
    {
        if ($this->modelIdentity !== null) {
            return [$this->modelIdentity['model'], $this->modelIdentity['version']];
        }

        $model   = 'unknown';
        $version = 'unknown';
        try {
            $health = $this->getApiHealth();
            // The local NER adapter exposes {"model":"qwen3:8b", "model_loaded":true, ...}
            // Future spaCy-based deployments may expose {"model":"en_core_web_sm","version":"3.8.0",...}
            if (is_array($health)) {
                if (!empty($health['model'])) {
                    $model = (string) $health['model'];
                }
                if (!empty($health['version'])) {
                    $version = (string) $health['version'];
                } elseif (!empty($health['model_version'])) {
                    $version = (string) $health['model_version'];
                }
            }
        } catch (\Throwable $e) {
            // Health probe must never break the inference path.
        }

        $this->modelIdentity = ['model' => $model, 'version' => $version];
        return [$model, $version];
    }

    /**
     * Create access points (term/actor relations) for extracted entities on an information object.
     *
     * @param int         $informationObjectId The target information object
     * @param array       $entities            ['persons' => [], 'organizations' => [], 'places' => [], 'dates' => []]
     * @param string|null $sourceText          Exact text NER ran against; forwarded to the
     *                                         authority-resolution mention promoter so context
     *                                         derivation uses the right text (full match rate).
     *                                         Null falls back to IO i18n fetch (lossy).
     * @return int  Count of created access points
     */
    /**
     * Record a NER run in `ahg_ner_extraction`, then do the work (#1472).
     *
     * This path - the one `ahg:ai-ner` and `ahg:ai-process-pending` use - wrote
     * entities to `ahg_ner_entity` and never touched the extraction ledger at
     * all, so scheduled NER was invisible in it. Combined with the controller
     * path opening rows it never closed, the table showed nothing completed
     * since 25 January while 2,108 entities sat in storage.
     *
     * The ledger is best-effort: a failure to record must never lose entities
     * that were successfully extracted, so open() returns null rather than
     * throwing and the work proceeds regardless.
     */
    public function createAccessPoints(int $informationObjectId, array $entities, ?string $sourceText = null): int
    {
        $ledgerId = \AhgAiServices\Support\NerExtractionLedger::open($informationObjectId, 'local');

        try {
            $count = $this->createAccessPointsInner($informationObjectId, $entities, $sourceText, $ledgerId);
        } catch (\Throwable $e) {
            // A scan that threw is NOT a scan that found nothing.
            \AhgAiServices\Support\NerExtractionLedger::fail($ledgerId, $e->getMessage());

            throw $e;
        }

        \AhgAiServices\Support\NerExtractionLedger::complete($ledgerId, $count);

        return $count;
    }

    /**
     * The single writer for ahg_ner_entity - #1479.
     *
     * Both extraction paths used to insert here directly, and NEITHER set
     * extraction_id. The ledger therefore recorded that a run produced N
     * entities while none of those entities could be attributed back to the
     * run that produced them: #1472 wrote a backfill to adopt the orphans, but
     * the writer kept making new ones. Two hand-maintained copies of one insert
     * is how that happens, so there is now one.
     *
     * $confidence is deliberately nullable and is NEVER defaulted to a number.
     * The legacy path has no per-entity score and spaCy emits none today;
     * writing 1.0 to fill the column would assert a certainty nothing measured.
     */
    private function insertNerEntity(
        int $informationObjectId,
        string $entityType,
        string $value,
        ?float $confidence,
        ?int $ledgerId
    ): int {
        $row = [
            'object_id'    => $informationObjectId,
            'entity_type'  => $entityType,
            'entity_value' => $value,
            'confidence'   => $confidence,
            'status'       => 'pending',
            'created_at'   => now(),
        ];

        // Guarded so an instance whose #1472 migration has not run still writes
        // entities rather than erroring on an absent column.
        if ($ledgerId !== null && Schema::hasColumn('ahg_ner_entity', 'extraction_id')) {
            $row['extraction_id'] = $ledgerId;
        }

        $id = (int) DB::table('ahg_ner_entity')->insertGetId($row);

        // #1501: no extractor score - record the catalogue evidence instead, in
        // its own column. CPU only; never throws.
        if ($confidence === null) {
            app(NerEvidenceScorer::class)->scoreIds([$id]);
        }

        return $id;
    }

    private function createAccessPointsInner(int $informationObjectId, array $entities, ?string $sourceText = null, ?int $ledgerId = null): int
    {
        // heratio#132: prefer the detailed entities_v2 records from the most
        // recent extract() call. They carry real character offsets + a real
        // (or null) per-entity score, which feeds the authority-resolution
        // engine far more accurately than the legacy stripos re-derivation.
        $detailed = $this->lastDetailedEntities();
        if (!empty($detailed)) {
            return $this->createAccessPointsFromDetailed($informationObjectId, $detailed, $sourceText, $ledgerId);
        }

        // Legacy path: the API did not return entities_v2 (pre-deploy) or
        // extraction fell back to the LLM. We only have value + type - no
        // offsets, no score. Promote with a null offset (lossy) and write a
        // null confidence (honest: we have no per-entity score).
        $count = 0;

        foreach ($entities as $type => $values) {
            $entityType = $this->mapEntityType($type);

            foreach ($values as $value) {
                $value = trim($value);
                if (empty($value)) {
                    continue;
                }

                // Check for duplicate
                $exists = DB::table('ahg_ner_entity')
                    ->where('object_id', $informationObjectId)
                    ->where('entity_type', $entityType)
                    ->where('entity_value', $value)
                    ->exists();

                if ($exists) {
                    continue;
                }

                // Null confidence is honest here: this path has value + type
                // only, with no per-entity score to record.
                $nerEntityId = $this->insertNerEntity(
                    $informationObjectId, $entityType, $value, null, $ledgerId
                );

                $this->maybePromoteToMention($nerEntityId, $sourceText);

                $count++;
            }
        }

        return $count;
    }

    /**
     * heratio#132: write access points from the API's entities_v2 list.
     *
     * Each record carries the exact character offsets the API found the
     * mention at, plus a per-entity score (a real float OR null - spaCy emits
     * no confidence today, and we never fabricate one). The offsets are
     * forwarded to the authority-resolution promoter so context derivation
     * uses the exact span instead of a lossy stripos scan.
     *
     * @param list<array{value:string,type:string,offset_start:int,offset_end:int,score:float|null}> $detailed
     */
    private function createAccessPointsFromDetailed(int $informationObjectId, array $detailed, ?string $sourceText, ?int $ledgerId = null): int
    {
        $count = 0;

        foreach ($detailed as $rec) {
            $value = trim((string) ($rec['value'] ?? ''));
            if ($value === '') {
                continue;
            }
            // entities_v2 type is already a spaCy label (PERSON/ORG/GPE/DATE);
            // run it through mapEntityType() anyway so the entity_type
            // vocabulary stays identical to the legacy path.
            $entityType = $this->mapEntityType((string) ($rec['type'] ?? ''));

            // score is a real float OR null. Never the hardcoded 1.0.
            $score = $rec['score'] ?? null;
            $score = ($score === null) ? null : (float) $score;

            // Check for duplicate
            $exists = DB::table('ahg_ner_entity')
                ->where('object_id', $informationObjectId)
                ->where('entity_type', $entityType)
                ->where('entity_value', $value)
                ->exists();

            if ($exists) {
                continue;
            }

            $nerEntityId = $this->insertNerEntity(
                $informationObjectId, $entityType, $value, $score, $ledgerId
            );

            $this->maybePromoteToMention(
                $nerEntityId,
                $sourceText,
                ['start' => (int) ($rec['offset_start'] ?? 0), 'end' => (int) ($rec['offset_end'] ?? 0)],
                $score
            );

            $count++;
        }

        return $count;
    }

    /**
     * Hook: forward newly-inserted ner_entity rows to the authority-resolution
     * engine for promotion to a workflow mention with neighbourhood context.
     * Safe no-op when ahg-authority-resolution package is not installed.
     *
     * @param array{start:int,end:int}|null $knownOffset  Exact character offsets
     *        from entities_v2; forwarded so context derivation skips the lossy
     *        stripos scan. Null on the legacy path.
     * @param float|null $realConfidence  Per-entity score from entities_v2;
     *        written to ahg_mention_context.real_confidence. Null when the API
     *        exposes no per-entity score (spaCy default) or on the legacy path.
     */
    private function maybePromoteToMention(
        int $nerEntityId,
        ?string $sourceText,
        ?array $knownOffset = null,
        ?float $realConfidence = null
    ): void {
        if ($nerEntityId <= 0) {
            return;
        }
        if (!class_exists(\AhgAuthorityResolution\Services\PromoteToMentionService::class)) {
            return;
        }
        try {
            app(\AhgAuthorityResolution\Services\PromoteToMentionService::class)
                ->promote($nerEntityId, $sourceText, $knownOffset, $realConfidence);
        } catch (\Throwable $e) {
            Log::warning('NerService::maybePromoteToMention failed (ner_entity_id=' . $nerEntityId . '): ' . $e->getMessage());
        }
    }

    /**
     * Get pending NER entities for an information object.
     */
    public function getPendingEntities(int $objectId): array
    {
        return DB::table('ahg_ner_entity')
            ->where('object_id', $objectId)
            ->where('status', 'pending')
            ->orderBy('entity_type')
            ->orderBy('entity_value')
            ->get()
            ->toArray();
    }

    /**
     * Get all pending entities grouped by object.
     */
    public function getPendingObjects(int $limit = 50, string $culture = 'en'): array
    {
        return DB::table('ahg_ner_entity')
            ->join('information_object', 'ahg_ner_entity.object_id', '=', 'information_object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->where('ahg_ner_entity.status', 'pending')
            ->select(
                'information_object.id',
                'slug.slug',
                I18nFallback::col('information_object_i18n', 'title', 'title'),
                DB::raw('COUNT(*) as pending_count')
            )
            ->groupBy('information_object.id', 'slug.slug', I18nFallback::col('information_object_i18n', 'title'))
            ->orderBy('pending_count', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Update an entity status (link, approve, reject, dismiss).
     */
    public function updateEntityStatus(int $entityId, string $action, ?int $targetId = null, ?int $userId = null): bool
    {
        $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();

        if (!$entity) {
            return false;
        }

        $update = [
            'status'      => $action === 'link' ? 'linked' : $action,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ];

        if ($targetId) {
            $update['linked_actor_id'] = $targetId;
        }

        DB::table('ahg_ner_entity')
            ->where('id', $entityId)
            ->update($update);

        // If linking, create the appropriate access point relation
        if ($action === 'link' && $targetId) {
            $this->createRelation($entity, $targetId);
        }

        return true;
    }

    /**
     * Get NER statistics.
     */
    public function getStats(): array
    {
        return (array) DB::table('ahg_ner_entity')
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'linked' THEN 1 ELSE 0 END) as linked,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                COUNT(DISTINCT object_id) as objects_count
            ")
            ->first();
    }

    /**
     * Check if the AI API is available.
     */
    public function isApiAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get($this->apiUrl . '/health');

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get API health details.
     */
    public function getApiHealth(): array
    {
        try {
            $response = Http::timeout(5)->get($this->apiUrl . '/health');

            if ($response->successful()) {
                return $response->json() ?? ['status' => 'ok'];
            }

            return ['status' => 'error', 'error' => 'HTTP ' . $response->status()];
        } catch (\Exception $e) {
            return ['status' => 'error', 'error' => $e->getMessage()];
        }
    }

    // ─── Private helpers ────────────────────────────────────────────

    /**
     * Extract entities via the dedicated AI API.
     */
    private function extractViaApi(string $text, ?string $language = null): ?array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-API-Key'    => $this->apiKey,
                ])
                ->post($this->apiUrl . '/ner/extract', [
                    'text'  => $text,
                    'clean' => true, 'language' => $language, // #1832: the gateway may ignore it today
                ]);

            if ($response->successful()) {
                $body = $response->json();
                if (!empty($body['success'])) {
                    return $body;
                }
            }
        } catch (\Exception $e) {
            Log::info('NerService::extractViaApi not available, falling back to LLM: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Normalize API result to standard format.
     */
    private function normalizeApiResult(array $apiResult): array
    {
        $entities = $apiResult['entities'] ?? [];

        return [
            'persons'       => $entities['PERSON'] ?? $entities['persons'] ?? [],
            'organizations' => $entities['ORG'] ?? $entities['organizations'] ?? [],
            'places'        => $entities['GPE'] ?? $entities['places'] ?? [],
            'dates'         => $entities['DATE'] ?? $entities['dates'] ?? [],
        ];
    }

    /**
     * Map friendly entity type names to NER entity type codes.
     */
    private function mapEntityType(string $type): string
    {
        $map = [
            'persons'       => 'PERSON',
            'organizations' => 'ORG',
            'places'        => 'GPE',
            'dates'         => 'DATE',
            'PERSON'        => 'PERSON',
            'ORG'           => 'ORG',
            'GPE'           => 'GPE',
            'DATE'          => 'DATE',
        ];

        return $map[$type] ?? strtoupper($type);
    }

    /**
     * Create an access point relation between an entity and an information object.
     */
    private function createRelation(object $entity, int $targetId): void
    {
        $objectId = $entity->object_id;

        if ($entity->entity_type === 'PERSON' || $entity->entity_type === 'ORG') {
            // Link actor to object via event (name access point)
            $this->linkActorToObject($objectId, $targetId);
        } elseif ($entity->entity_type === 'GPE') {
            // Link place term to object
            $this->linkPlaceToObject($objectId, $targetId);
        }
    }

    /**
     * Link an actor as a name access point to an information object.
     */
    private function linkActorToObject(int $objectId, int $actorId): void
    {
        // Check if relation already exists
        $exists = DB::table('relation')
            ->where('subject_id', $objectId)
            ->where('object_id', $actorId)
            ->where('type_id', self::NAME_ACCESS_POINT_ID)
            ->exists();

        if ($exists) {
            return;
        }

        // Object row first (class table inheritance), in one transaction so a
        // failed relation insert leaves no orphan object row behind.
        DB::transaction(function () use ($objectId, $actorId) {
            $id = DB::table('object')->insertGetId([
                'class_name' => 'QubitRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('relation')->insert([
                'id'             => $id,
                'subject_id'     => $objectId,
                'object_id'      => $actorId,
                'type_id'        => self::NAME_ACCESS_POINT_ID,
                'source_culture' => app()->getLocale() ?: 'en',
            ]);
        });
    }

    /**
     * Link a place term to an information object via object_term_relation.
     */
    private function linkPlaceToObject(int $objectId, int $termId): void
    {
        $exists = DB::table('object_term_relation')
            ->where('object_id', $objectId)
            ->where('term_id', $termId)
            ->exists();

        if ($exists) {
            return;
        }

        // Insert into object table first
        $id = DB::table('object')->insertGetId([
            'class_name' => 'QubitObjectTermRelation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('object_term_relation')->insert([
            'id'        => $id,
            'object_id' => $objectId,
            'term_id'   => $termId,
        ]);
    }

    /**
     * Load a setting from ahg_ai_settings (general feature).
     */
    private function loadSetting(string $key, string $default): string
    {
        try {
            // Primary: ahg_ner_settings (user-facing AI Services settings page)
            $value = DB::table('ahg_ner_settings')
                ->where('setting_key', $key)
                ->value('setting_value');
            if ($value !== null && $value !== '') {
                return $value;
            }

            // Fallback: ahg_ai_settings (legacy AtoM migration)
            $value = DB::table('ahg_ai_settings')
                ->where('feature', 'general')
                ->where('setting_key', $key)
                ->value('setting_value');
            if ($value !== null && $value !== '') {
                return $value;
            }
        } catch (\Exception $e) {
            // DB not available during boot
        }

        return $default;
    }
}
