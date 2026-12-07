<?php

/**
 * NerController - NER entity extraction, review and linking (entities, actors, places, subjects).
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
use Illuminate\Support\Str;

/**
 * NER entity extraction, review and linking (entities, actors, places, subjects).
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class NerController extends AiControllerBase
{
    /* ================================================================== */
    /*  NER Entity Management (ported from AtoM ahgAIPlugin)              */
    /* ================================================================== */

    private const CORPORATE_BODY_ID      = 131;
    private const PERSON_ID              = 132;
    private const NAME_ACCESS_POINT_ID   = 161;
    private const TAXONOMY_PLACE_ID      = 42;
    private const TAXONOMY_SUBJECT_ID    = 35;

    /**
     * POST: Extract named entities (AJAX/JSON).
     */
    public function extractEntities(Request $request)
    {
        $request->validate([
            'text'      => 'required|string|min:10',
            'object_id' => 'nullable|integer',
        ]);

        $text     = $request->input('text');
        $objectId = $request->input('object_id');
        if ($objectId && ($fenced = $this->aiFence((int) $objectId))) {
            return $fenced;
        }

        $startTime = microtime(true);
        // Issue #61 Phase 2a: route through extractAndRecord when we have a
        // target IO so the inference is logged with full provenance. Without
        // an objectId the call is ad-hoc (e.g. preview) and stays on the
        // primitive path.
        if ($objectId) {
            $entities = $this->nerService->extractAndRecord($text, (int) $objectId, auth()->id());
        } else {
            $entities = $this->nerService->extract($text);
        }
        $elapsed   = round((microtime(true) - $startTime) * 1000);

        $entityCount = count($entities['persons'])
            + count($entities['organizations'])
            + count($entities['places'])
            + count($entities['dates']);

        // If an object ID is given, store entities for review.
        // Forwarding $text gives authority-resolution context derivation full match rate
        // (vs falling back to IO i18n concat).
        $stored = 0;
        if ($objectId) {
            $stored = $this->nerService->createAccessPoints($objectId, $entities, $text);
        }

        return response()->json([
            'success'            => true,
            'entities'           => $entities,
            'entity_count'       => $entityCount,
            'stored_count'       => $stored,
            'processing_time_ms' => $elapsed,
        ]);
    }

    /**
     * GET /admin/ai/ner/extract/{id}
     * Run NER extraction on an information object.
     */
    public function nerExtract(int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $culture = app()->getLocale();
        $object  = $this->getInformationObject($id, $culture);

        if (!$object) {
            return response()->json(['success' => false, 'error' => 'Object not found']);
        }

        $text    = $this->getObjectText($object);
        $pdfPath = $this->getDigitalObjectPath($id, 'pdf');

        $apiUrl = $this->getAiApiUrl();
        if ($apiUrl === '') {
            return $this->aiNotConfigured();
        }
        $apiKey = $this->getAiApiKey();

        $result = null;
        // entities_v2 offsets are only valid against the exact text they were
        // computed from. The PDF+metadata merge below combines two separate
        // offset spaces (PDF body vs metadata), so we cannot pass entities_v2
        // for that case - $sourceText would not match. Only the text-only
        // branch yields entities_v2 whose offsets line up with $sourceText.
        $detailedEntities = [];

        if ($pdfPath && file_exists($pdfPath)) {
            $result = $this->callNerApi($apiUrl, $apiKey, null, $pdfPath);
            // Merge metadata entities if text also available
            if ($result && ($result['success'] ?? false) && !empty($text)) {
                $metaResult = $this->callNerApi($apiUrl, $apiKey, $text);
                if ($metaResult && ($metaResult['success'] ?? false)) {
                    foreach ($metaResult['entities'] as $type => $values) {
                        if (!isset($result['entities'][$type])) {
                            $result['entities'][$type] = [];
                        }
                        $result['entities'][$type] = array_values(array_unique(
                            array_merge($result['entities'][$type], $values)
                        ));
                    }
                    $result['entity_count'] = array_sum(array_map('count', $result['entities']));
                }
            }
        } else {
            if (empty(trim($text))) {
                return response()->json(['success' => false, 'error' => 'No text content found']);
            }
            $result = $this->callNerApi($apiUrl, $apiKey, $text);
            // Text-only: entities_v2 offsets match $text exactly.
            $detailedEntities = $this->extractDetailedEntities($result);
        }

        if (!$result || !($result['success'] ?? false)) {
            return response()->json($result ?: ['success' => false, 'error' => 'NER extraction failed']);
        }

        $this->saveExtraction($id, $result['entities'], $text ?? null, $detailedEntities);

        return response()->json([
            'success'            => true,
            'entities'           => $result['entities'],
            'entity_count'       => $result['entity_count'] ?? 0,
            'processing_time_ms' => $result['processing_time_ms'] ?? 0,
            'source'             => $pdfPath ? 'pdf+metadata' : 'metadata',
        ]);
    }

    /**
     * GET /admin/ai/ner/entities/{id}
     * Get pending NER entities for an information object.
     */
    public function nerGetEntities(int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $entities = DB::table('ahg_ner_entity')
            ->where('object_id', $id)
            ->where('status', 'pending')
            ->orderBy('entity_type')
            // #1501: likely-wrong first - lowest score, unscored before that.
            ->orderByRaw('COALESCE(confidence, evidence_score) ASC')
            ->orderBy('entity_value')
            ->get();

        $grouped = [];
        foreach ($entities as $entity) {
            $type = $entity->entity_type;
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }

            if ($type === 'PERSON' || $type === 'ORG') {
                $matches = $this->findMatchingActors($entity->entity_value);
            } elseif ($type === 'GPE') {
                $matches = $this->findMatchingPlaces($entity->entity_value);
            } else {
                $matches = ['exact' => [], 'partial' => []];
            }

            $grouped[$type][] = [
                'id'              => $entity->id,
                'value'           => $entity->entity_value,
                'status'          => $entity->status,
                // #1501: the extractor's own score, and the separately labelled evidence score.
                'confidence'      => $entity->confidence !== null ? (float) $entity->confidence : null,
                'evidence_score'  => isset($entity->evidence_score) ? (float) $entity->evidence_score : null,
                'evidence_method' => $entity->evidence_method ?? null,
                'evidence_reasons' => $entity->evidence_reasons ?? null,
                'exact_matches'   => $matches['exact'],
                'partial_matches' => $matches['partial'],
            ];
        }

        return response()->json(['success' => true, 'entities' => $grouped]);
    }

    /**
     * POST /admin/ai/ner/entity/update
     * Update a single NER entity decision.
     */
    public function nerUpdateEntity(Request $request)
    {
        $entityId = $request->input('entity_id');
        $action   = $request->input('decision');
        $targetId = $request->input('target_id');
        $userId   = auth()->id();

        $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();
        if (!$entity) {
            return response()->json(['success' => false, 'error' => 'Entity not found']);
        }

        $update = [
            'status'      => $action === 'link' ? 'linked' : $action,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ];
        if ($targetId) {
            $update['linked_actor_id'] = $targetId;
        }

        // Audit H-15: the review decision, any link it makes and its signed
        // audit row commit together.
        DB::transaction(function () use ($entityId, $update, $action, $targetId, $entity) {
            DB::table('ahg_ner_entity')->where('id', $entityId)->update($update);

            if ($action === 'link' && $targetId) {
                if (in_array($entity->entity_type, ['PERSON', 'ORG'])) {
                    $this->linkActorToObject($entity->object_id, $targetId);
                } elseif ($entity->entity_type === 'GPE') {
                    $this->linkPlaceToObject($entity->object_id, $targetId);
                } elseif ($entity->entity_type === 'DATE') {
                    $this->linkSubjectToObject($entity->object_id, $targetId);
                }
            }

            $this->auditNerDecision((string) $action, false, $entity);
        });

        return response()->json(['success' => true]);
    }

    /**
     * POST /admin/ai/ner/create/actor
     */
    public function nerCreateActor(Request $request)
    {
        $entityId   = $request->input('entity_id');
        $entityType = $request->input('entity_type', 'PERSON');
        $culture    = app()->getLocale();

        $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();
        if (!$entity) {
            return response()->json(['success' => false, 'error' => 'Entity not found']);
        }

        // Check existing
        $existing = DB::table('actor_i18n')
            ->where('authorized_form_of_name', $entity->entity_value)
            ->first();

        if ($existing) {
            $this->linkActorToObject($entity->object_id, $existing->id);
            DB::table('ahg_ner_entity')->where('id', $entityId)->update([
                'status'          => 'linked',
                'linked_actor_id' => $existing->id,
                'reviewed_at'     => now(),
            ]);
            return response()->json(['success' => true, 'action' => 'linked_existing', 'id' => $existing->id]);
        }

        $entityTypeId = ($entityType === 'ORG') ? self::CORPORATE_BODY_ID : self::PERSON_ID;

        $actorId = DB::table('object')->insertGetId([
            'class_name' => 'QubitActor',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('actor')->insert([
            'id'             => $actorId,
            'entity_type_id' => $entityTypeId,
            'source_culture' => $culture,
        ]);

        DB::table('actor_i18n')->insert([
            'id'                       => $actorId,
            'culture'                  => $culture,
            'authorized_form_of_name'  => $entity->entity_value,
        ]);

        DB::table('slug')->insert([
            'object_id' => $actorId,
            'slug'      => $this->generateUniqueSlug($entity->entity_value),
        ]);

        $this->linkActorToObject($entity->object_id, $actorId);

        DB::table('ahg_ner_entity')->where('id', $entityId)->update([
            'status'          => 'linked',
            'linked_actor_id' => $actorId,
            'reviewed_at'     => now(),
        ]);

        return response()->json(['success' => true, 'action' => 'created', 'id' => $actorId]);
    }

    /**
     * POST /admin/ai/ner/create/place
     */
    public function nerCreatePlace(Request $request)
    {
        $entityId = $request->input('entity_id');
        $culture  = app()->getLocale();

        $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();
        if (!$entity) {
            return response()->json(['success' => false, 'error' => 'Entity not found']);
        }

        $existing = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', self::TAXONOMY_PLACE_ID)
            ->where('term_i18n.name', $entity->entity_value)
            ->first();

        if ($existing) {
            $this->linkPlaceToObject($entity->object_id, $existing->id);
            DB::table('ahg_ner_entity')->where('id', $entityId)->update([
                'status'          => 'linked',
                'linked_actor_id' => $existing->id,
                'reviewed_at'     => now(),
            ]);
            return response()->json(['success' => true, 'action' => 'linked_existing', 'id' => $existing->id]);
        }

        $termId = DB::table('object')->insertGetId([
            'class_name' => 'QubitTerm',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('term')->insert([
            'id'             => $termId,
            'taxonomy_id'    => self::TAXONOMY_PLACE_ID,
            'source_culture' => $culture,
        ]);

        DB::table('term_i18n')->insert([
            'id'      => $termId,
            'culture' => $culture,
            'name'    => $entity->entity_value,
        ]);

        DB::table('slug')->insert([
            'object_id' => $termId,
            'slug'      => $this->generateUniqueSlug($entity->entity_value),
        ]);

        $this->linkPlaceToObject($entity->object_id, $termId);

        DB::table('ahg_ner_entity')->where('id', $entityId)->update([
            'status'          => 'linked',
            'linked_actor_id' => $termId,
            'reviewed_at'     => now(),
        ]);

        return response()->json(['success' => true, 'action' => 'created', 'id' => $termId]);
    }

    /**
     * POST /admin/ai/ner/create/subject
     */
    public function nerCreateSubject(Request $request)
    {
        $entityId = $request->input('entity_id');
        $culture  = app()->getLocale();

        $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();
        if (!$entity) {
            return response()->json(['success' => false, 'error' => 'Entity not found']);
        }

        $existing = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', self::TAXONOMY_SUBJECT_ID)
            ->where('term_i18n.name', $entity->entity_value)
            ->first();

        if ($existing) {
            $this->linkSubjectToObject($entity->object_id, $existing->id);
            DB::table('ahg_ner_entity')->where('id', $entityId)->update([
                'status'          => 'linked',
                'linked_actor_id' => $existing->id,
                'reviewed_at'     => now(),
            ]);
            return response()->json(['success' => true, 'action' => 'linked_existing', 'id' => $existing->id]);
        }

        $termId = DB::table('object')->insertGetId([
            'class_name' => 'QubitTerm',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('term')->insert([
            'id'             => $termId,
            'taxonomy_id'    => self::TAXONOMY_SUBJECT_ID,
            'source_culture' => $culture,
        ]);

        DB::table('term_i18n')->insert([
            'id'      => $termId,
            'culture' => $culture,
            'name'    => $entity->entity_value,
        ]);

        DB::table('slug')->insert([
            'object_id' => $termId,
            'slug'      => $this->generateUniqueSlug($entity->entity_value),
        ]);

        $this->linkSubjectToObject($entity->object_id, $termId);

        DB::table('ahg_ner_entity')->where('id', $entityId)->update([
            'status'          => 'linked',
            'linked_actor_id' => $termId,
            'reviewed_at'     => now(),
        ]);

        return response()->json(['success' => true, 'action' => 'created', 'id' => $termId]);
    }

    /**
     * GET /admin/ai/ner/health
     */
    public function nerHealth()
    {
        $apiUrl = $this->getAiApiUrl();
        if ($apiUrl === '') {
            return $this->aiNotConfigured();
        }
        $apiKey = $this->getAiApiKey();

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)
                ->withHeaders(['X-API-Key' => $apiKey])
                ->get($apiUrl . '/ai/v1/health');

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * POST /admin/ai/ner/bulk-save
     */
    public function nerBulkSave(Request $request)
    {
        $data = $request->json()->all();
        if (!isset($data['decisions'])) {
            $data = ['decisions' => $request->input('decisions', [])];
        }
        if (is_string($data['decisions'])) {
            $data['decisions'] = json_decode($data['decisions'], true) ?: [];
        }

        $culture = app()->getLocale();
        $userId  = auth()->id();
        $results = ['success' => 0, 'failed' => 0, 'errors' => []];

        foreach ($data['decisions'] as $decision) {
            try {
                // Audit H-15: each decision commits with its signed audit row, or not at all.
                DB::transaction(function () use ($decision, $culture, &$results) {
                    $entityId = $decision['entity_id'];
                    $action   = $decision['action'];

                    $entity = DB::table('ahg_ner_entity')->where('id', $entityId)->first();
                    if (!$entity) {
                        $results['failed']++;
                        $results['errors'][] = "Entity {$entityId} not found";
                        return;
                    }

                    // Apply edits if any
                    $hasValueEdit = isset($decision['edited_value']) && !empty($decision['edited_value']) && $decision['edited_value'] !== $entity->entity_value;
                    $hasTypeEdit  = isset($decision['edited_type']) && !empty($decision['edited_type']) && $decision['edited_type'] !== $entity->entity_type;

                    $updateData = [];
                    if ($hasValueEdit) {
                        $updateData['original_value'] = $entity->entity_value;
                        $updateData['entity_value']   = $decision['edited_value'];
                        $entity->entity_value = $decision['edited_value'];
                    }
                    if ($hasTypeEdit) {
                        $updateData['original_type'] = $entity->entity_type;
                        $updateData['entity_type']   = $decision['edited_type'];
                        $entity->entity_type = $decision['edited_type'];
                    }
                    if ($hasValueEdit && $hasTypeEdit) {
                        $updateData['correction_type'] = 'both';
                    } elseif ($hasValueEdit) {
                        $updateData['correction_type'] = 'value_edit';
                    } elseif ($hasTypeEdit) {
                        $updateData['correction_type'] = 'type_change';
                    }

                    if (!empty($updateData)) {
                        DB::table('ahg_ner_entity')->where('id', $entityId)->update($updateData);
                    }

                    if ($action === 'create') {
                        $createType = $decision['create_type'] ?? 'create_subject';
                        $this->processNerCreate($entity, $createType, $culture);
                    } elseif ($action === 'create_date') {
                        $this->processDateCreate($entity);
                    } elseif ($action === 'link') {
                        $this->processNerLink($entity, $decision['target_id']);
                    } elseif (in_array($action, ['reject', 'approved'])) {
                        DB::table('ahg_ner_entity')->where('id', $entityId)->update([
                            'status'          => $action,
                            'correction_type' => $action === 'reject' ? 'rejected' : 'approved',
                            'reviewed_at'     => now(),
                        ]);
                    }

                    $this->auditNerDecision((string) $action, $hasValueEdit || $hasTypeEdit, $entity);

                    $results['success']++;
                });
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = $e->getMessage();
            }
        }

        return response()->json(['success' => true, 'results' => $results]);
    }

    /**
     * Signed audit row for an NER review decision (audit H-15): reject is
     * ai_reject, an accepted entity whose value or type the reviewer changed
     * is ai_override, any other acceptance (approve, link, create) is ai_approve.
     */
    private function auditNerDecision(string $action, bool $edited, object $entity): void
    {
        $name = in_array($action, ['reject', 'rejected'], true) ? 'ai_reject' : ($edited ? 'ai_override' : 'ai_approve');
        app(\AhgAuditTrail\Services\AuditLogger::class)->logAction($name, 'ahg_ner_entity', (int) $entity->id, [
            'decision' => $action,
            'information_object_id' => (int) ($entity->object_id ?? 0),
            'entity_type' => $entity->entity_type ?? null,
        ]);
    }

    /**
     * GET /admin/ai/ner/pdf-overlay/{id}
     * PDF overlay viewer for NER entity highlights.
     */
    public function nerPdfOverlay(int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $culture = app()->getLocale();
        $object  = $this->getInformationObject($id, $culture);
        if (!$object) {
            abort(404, 'Object not found');
        }

        $digitalObject = DB::table('digital_object')
            ->where('object_id', $id)
            ->whereNull('parent_id')
            ->orderByDesc('id')
            ->first();

        $docInfo = null;
        if ($digitalObject) {
            $mimeType = $digitalObject->mime_type ?? '';
            $isPdf    = str_contains($mimeType, 'pdf');
            $webPath  = rtrim($digitalObject->path ?? '', '/') . '/' . ($digitalObject->name ?? '');
            $absolutePath = config('heratio.uploads_path') . '/' . ltrim($webPath, '/');

            $pageCount = 1;
            if ($isPdf && file_exists($absolutePath)) {
                $output = [];
                exec("pdfinfo " . escapeshellarg($absolutePath) . " 2>/dev/null | grep Pages", $output);
                if (!empty($output[0])) {
                    $pageCount = (int) preg_replace('/[^0-9]/', '', $output[0]);
                }
            }

            $docInfo = [
                'is_pdf'     => $isPdf,
                'mime_type'  => $mimeType,
                'url'        => $webPath,
                'page_count' => $pageCount,
                'filename'   => $digitalObject->name ?? '',
            ];
        }

        $entityCounts = DB::table('ahg_ner_entity')
            ->where('object_id', $id)
            ->whereIn('status', ['approved', 'linked'])
            ->select('entity_type', DB::raw('COUNT(*) as count'))
            ->groupBy('entity_type')
            ->pluck('count', 'entity_type')
            ->toArray();

        return view('ahg-ai-services::ner-pdf-overlay', [
            'object'        => $object,
            'objectId'      => $id,
            'docInfo'       => $docInfo,
            'entityCounts'  => $entityCounts,
            'totalEntities' => array_sum($entityCounts),
        ]);
    }

    /**
     * GET /admin/ai/ner/approved-entities/{id}
     * Get approved/linked NER entities for an object (JSON).
     */
    public function nerGetApprovedEntities(int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $culture = app()->getLocale();

        $entities = DB::table('ahg_ner_entity')
            ->where('object_id', $id)
            ->whereIn('status', ['approved', 'linked'])
            ->select('id', 'entity_type', 'entity_value', 'confidence', 'status', 'linked_actor_id')
            ->orderBy('entity_type')
            ->orderBy('entity_value')
            ->get();

        $typeConfig = [
            'PERSON'      => ['color' => 'rgba(78, 121, 167, 0.35)', 'border' => '#4e79a7', 'label' => 'Person'],
            'PER'         => ['color' => 'rgba(78, 121, 167, 0.35)', 'border' => '#4e79a7', 'label' => 'Person'],
            'ORG'         => ['color' => 'rgba(89, 161, 79, 0.35)', 'border' => '#59a14f', 'label' => 'Organisation'],
            'GPE'         => ['color' => 'rgba(225, 87, 89, 0.35)', 'border' => '#e15759', 'label' => 'Place'],
            'LOC'         => ['color' => 'rgba(225, 87, 89, 0.35)', 'border' => '#e15759', 'label' => 'Location'],
            'DATE'        => ['color' => 'rgba(176, 122, 161, 0.35)', 'border' => '#b07aa1', 'label' => 'Date'],
            'TIME'        => ['color' => 'rgba(176, 122, 161, 0.35)', 'border' => '#b07aa1', 'label' => 'Time'],
            'EVENT'       => ['color' => 'rgba(118, 183, 178, 0.35)', 'border' => '#76b7b2', 'label' => 'Event'],
            'WORK_OF_ART' => ['color' => 'rgba(255, 157, 167, 0.35)', 'border' => '#ff9da7', 'label' => 'Work'],
        ];

        $grouped = [];
        foreach ($entities as $entity) {
            $type = $entity->entity_type;
            if (!isset($grouped[$type])) {
                $config = $typeConfig[$type] ?? ['color' => 'rgba(186, 186, 186, 0.35)', 'border' => '#bababa', 'label' => \AhgAiServices\Support\EntityTypeLabels::label($type)];
                $grouped[$type] = [
                    'type'        => $type,
                    'label'       => $config['label'],
                    'color'       => $config['color'],
                    'borderColor' => $config['border'],
                    'entities'    => [],
                ];
            }

            $linkedName = null;
            if ($entity->linked_actor_id) {
                $linkedName = $this->getLinkedEntityName($entity->linked_actor_id, $type, $culture);
            }

            $grouped[$type]['entities'][] = [
                'id'            => $entity->id,
                'value'         => $entity->entity_value,
                'confidence'    => (float) $entity->confidence,
                'status'        => $entity->status,
                'linkedActorId' => $entity->linked_actor_id,
                'linkedName'    => $linkedName,
            ];
        }

        return response()->json([
            'success'      => true,
            'object_id'    => $id,
            'entity_count' => count($entities),
            'entity_types' => array_values($grouped),
        ]);
    }

    private function findMatchingActors(string $entityValue): array
    {
        $exact = DB::table('actor_i18n')
            ->join('actor', 'actor.id', '=', 'actor_i18n.id')
            ->where('actor_i18n.authorized_form_of_name', $entityValue)
            ->select('actor.id', 'actor_i18n.authorized_form_of_name as name')
            ->get()->toArray();

        $partial = DB::table('actor_i18n')
            ->join('actor', 'actor.id', '=', 'actor_i18n.id')
            ->where('actor_i18n.authorized_form_of_name', 'LIKE', '%' . $entityValue . '%')
            ->whereNotIn('actor.id', array_column($exact, 'id'))
            ->select('actor.id', 'actor_i18n.authorized_form_of_name as name')
            ->limit(5)->get()->toArray();

        return ['exact' => $exact, 'partial' => $partial];
    }

    private function findMatchingPlaces(string $entityValue): array
    {
        $exact = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', self::TAXONOMY_PLACE_ID)
            ->where('term_i18n.name', $entityValue)
            ->select('term.id', 'term_i18n.name')
            ->get()->toArray();

        $partial = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', self::TAXONOMY_PLACE_ID)
            ->where('term_i18n.name', 'LIKE', '%' . $entityValue . '%')
            ->whereNotIn('term.id', array_column($exact, 'id'))
            ->select('term.id', 'term_i18n.name')
            ->limit(5)->get()->toArray();

        return ['exact' => $exact, 'partial' => $partial];
    }

    private function linkActorToObject(int $objectId, int $actorId): void
    {
        $culture = app()->getLocale();

        $exists = DB::table('relation')
            ->where('subject_id', $objectId)
            ->where('object_id', $actorId)
            ->where('type_id', self::NAME_ACCESS_POINT_ID)
            ->exists();

        if (!$exists) {
            $nextId = DB::table('object')->insertGetId([
                'class_name' => 'QubitRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('relation')->insert([
                'source_culture' => $culture,
                'id'             => $nextId,
                'subject_id'     => $objectId,
                'object_id'      => $actorId,
                'type_id'        => self::NAME_ACCESS_POINT_ID,
            ]);
        }
    }

    private function linkPlaceToObject(int $objectId, int $termId): void
    {
        $exists = DB::table('object_term_relation')
            ->where('object_id', $objectId)
            ->where('term_id', $termId)
            ->exists();

        if (!$exists) {
            $nextId = DB::table('object')->insertGetId([
                'class_name' => 'QubitObjectTermRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('object_term_relation')->insert([
                'id'        => $nextId,
                'object_id' => $objectId,
                'term_id'   => $termId,
            ]);
        }
    }

    private function linkSubjectToObject(int $objectId, int $termId): void
    {
        $this->linkPlaceToObject($objectId, $termId);
    }

    private function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        if (empty($slug)) {
            $slug = 'untitled';
        }

        $baseSlug = $slug;
        $counter  = 1;
        while (DB::table('slug')->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function getLinkedEntityName(int $linkedId, string $entityType, string $culture): ?string
    {
        if (in_array($entityType, ['PERSON', 'PER', 'ORG'])) {
            $name = DB::table('actor_i18n')
                ->where('id', $linkedId)
                ->where('culture', $culture)
                ->value('authorized_form_of_name');
            if ($name) {
                return $name;
            }
        }

        return DB::table('term_i18n')
            ->where('id', $linkedId)
            ->where('culture', $culture)
            ->value('name');
    }

    private function processNerCreate(object $entity, string $createType, string $culture): void
    {
        $type = str_replace('create_', '', $createType);

        if ($type === 'actor') {
            $existing = DB::table('actor_i18n')
                ->where('authorized_form_of_name', $entity->entity_value)
                ->first();

            if ($existing) {
                $this->linkActorToObject($entity->object_id, $existing->id);
                $actorId = $existing->id;
            } else {
                $entityTypeId = ($entity->entity_type === 'ORG') ? self::CORPORATE_BODY_ID : self::PERSON_ID;

                $actorId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitActor',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('actor')->insert([
                    'id' => $actorId, 'entity_type_id' => $entityTypeId, 'source_culture' => $culture,
                ]);
                DB::table('actor_i18n')->insert([
                    'id' => $actorId, 'culture' => $culture, 'authorized_form_of_name' => $entity->entity_value,
                ]);
                DB::table('slug')->insert([
                    'object_id' => $actorId, 'slug' => $this->generateUniqueSlug($entity->entity_value),
                ]);
                $this->linkActorToObject($entity->object_id, $actorId);
            }
            DB::table('ahg_ner_entity')->where('id', $entity->id)->update([
                'status' => 'linked', 'linked_actor_id' => $actorId, 'reviewed_at' => now(),
            ]);

        } elseif ($type === 'place') {
            $existing = DB::table('term')
                ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                ->where('term.taxonomy_id', self::TAXONOMY_PLACE_ID)
                ->where('term_i18n.name', $entity->entity_value)
                ->first();

            if ($existing) {
                $this->linkPlaceToObject($entity->object_id, $existing->id);
                $termId = $existing->id;
            } else {
                $termId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('term')->insert([
                    'id' => $termId, 'taxonomy_id' => self::TAXONOMY_PLACE_ID, 'source_culture' => $culture,
                ]);
                DB::table('term_i18n')->insert([
                    'id' => $termId, 'culture' => $culture, 'name' => $entity->entity_value,
                ]);
                DB::table('slug')->insert([
                    'object_id' => $termId, 'slug' => $this->generateUniqueSlug($entity->entity_value),
                ]);
                $this->linkPlaceToObject($entity->object_id, $termId);
            }
            DB::table('ahg_ner_entity')->where('id', $entity->id)->update([
                'status' => 'linked', 'linked_actor_id' => $termId, 'reviewed_at' => now(),
            ]);

        } elseif ($type === 'subject') {
            $existing = DB::table('term')
                ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                ->where('term.taxonomy_id', self::TAXONOMY_SUBJECT_ID)
                ->where('term_i18n.name', $entity->entity_value)
                ->first();

            if ($existing) {
                $this->linkSubjectToObject($entity->object_id, $existing->id);
                $termId = $existing->id;
            } else {
                $termId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('term')->insert([
                    'id' => $termId, 'taxonomy_id' => self::TAXONOMY_SUBJECT_ID, 'source_culture' => $culture,
                ]);
                DB::table('term_i18n')->insert([
                    'id' => $termId, 'culture' => $culture, 'name' => $entity->entity_value,
                ]);
                DB::table('slug')->insert([
                    'object_id' => $termId, 'slug' => $this->generateUniqueSlug($entity->entity_value),
                ]);
                $this->linkSubjectToObject($entity->object_id, $termId);
            }
            DB::table('ahg_ner_entity')->where('id', $entity->id)->update([
                'status' => 'linked', 'linked_actor_id' => $termId, 'reviewed_at' => now(),
            ]);

        } elseif ($type === 'date') {
            $this->processDateCreate($entity);
        }
    }

    private function processNerLink(object $entity, int $targetId): void
    {
        if (in_array($entity->entity_type, ['PERSON', 'ORG'])) {
            $this->linkActorToObject($entity->object_id, $targetId);
        } elseif ($entity->entity_type === 'GPE') {
            $this->linkPlaceToObject($entity->object_id, $targetId);
        } else {
            $this->linkSubjectToObject($entity->object_id, $targetId);
        }

        DB::table('ahg_ner_entity')->where('id', $entity->id)->update([
            'status' => 'linked', 'linked_actor_id' => $targetId, 'reviewed_at' => now(),
        ]);
    }

    private function processDateCreate(object $entity): void
    {
        $culture = app()->getLocale();
        $parsed  = $this->parseDateString($entity->entity_value);

        if ($parsed) {
            $exists = DB::table('event')
                ->where('object_id', $entity->object_id)
                ->where('type_id', 111)
                ->where('start_date', $parsed['start'])
                ->exists();

            if (!$exists) {
                $nextId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('event')->insert([
                    'id' => $nextId, 'object_id' => $entity->object_id,
                    'type_id' => 111, 'start_date' => $parsed['start'],
                    'end_date' => $parsed['end'], 'source_culture' => $culture,
                ]);
                DB::table('event_i18n')->insert([
                    'id' => $nextId, 'culture' => $culture, 'date' => $entity->entity_value,
                ]);

                DB::table('ahg_ner_entity')->where('id', $entity->id)->update([
                    'status' => 'linked', 'linked_actor_id' => $nextId, 'reviewed_at' => now(),
                ]);
            }
        }
    }

    private function parseDateString(string $dateString): ?array
    {
        $dateString = trim($dateString);
        $months = [
            'january' => '01', 'february' => '02', 'march' => '03', 'april' => '04',
            'may' => '05', 'june' => '06', 'july' => '07', 'august' => '08',
            'september' => '09', 'october' => '10', 'november' => '11', 'december' => '12',
        ];

        if (preg_match('/^(\d{1,2})\s+(\w+)\s+(\d{4})$/i', $dateString, $m)) {
            $day   = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = $months[strtolower($m[2])] ?? null;
            if ($month) {
                $date = "{$m[3]}-{$month}-{$day}";
                return ['start' => $date, 'end' => $date];
            }
        }
        if (preg_match('/^(\w+)\s+(\d{4})$/i', $dateString, $m)) {
            $month = $months[strtolower($m[1])] ?? null;
            if ($month) {
                $start   = "{$m[2]}-{$month}-01";
                $lastDay = date('t', strtotime($start));
                return ['start' => $start, 'end' => "{$m[2]}-{$month}-{$lastDay}"];
            }
        }
        if (preg_match('/^(\d{4})$/', $dateString, $m)) {
            return ['start' => "{$m[1]}-01-01", 'end' => "{$m[1]}-12-31"];
        }
        if (preg_match('/^(\d{4})-(\d{4})$/', $dateString, $m)) {
            return ['start' => "{$m[1]}-01-01", 'end' => "{$m[2]}-12-31"];
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateString)) {
            return ['start' => $dateString, 'end' => $dateString];
        }

        return null;
    }
}
