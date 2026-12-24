<?php

/**
 * ProposalController - Heratio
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

namespace AhgApi\Controllers\V2;

use AhgCore\Services\AclService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Proposals for archivists to review (heratio#1559, #1565), the same contract
 * as PSIS ahgAPIPlugin so the AHG Archives MCP serves both. Nothing on a
 * record changes here: proposals wait in the review queues until a person
 * approves them.
 *
 *   POST /api/v2/descriptions/{slug}/proposals
 *     entities  [{type: PERSON|ORG|GPE|DATE, value, confidence?, evidence?, sources?[],
 *                 authority?: {dates_of_existence, history, places},
 *                 actor_id? | term_id?, link_reason?}]
 *       -> AI > NER review and the Authority Resolution queue, evidence beside them.
 *     fields     [{field, text, culture?, evidence?, sources?[]}] - a culture other than
 *                the record's is a translation; transcripts [{text, digital_object_id?,
 *                evidence?}] - the text of a file -> AI > Suggest review.
 *     relationships [{subject_name, subject_actor_id?, relation, object_name, object_actor_id?,
 *                date?, start_date?, end_date?, evidence?, sources?[]}] -> AI > Relationship review.
 *
 *   GET /api/v2/proposals?mine=1|0&status=&count=&start=
 *     The caller's proposals (mine=0: everyone's, administrators and editors
 *     only) and what became of them, newest first.
 */
class ProposalController extends BaseApiController
{
    private const TYPES = ['PERSON', 'ORG', 'GPE', 'DATE'];
    private const MAX = 50;
    private const PLACES_TAXONOMY_ID = 42;
    private const AUTHORITY_FIELDS = ['dates_of_existence' => 255, 'history' => 8000, 'places' => 1000];
    private const LIST_MAX = 200;
    private const RELATION_TYPE_TAXONOMY_ID = 55;
    private const RELATION_TYPE_ROOT_ID = 110;
    private const MAX_RELATIONSHIPS = 20;
    private const MAX_CONDITIONS = 5;
    private const MAX_DAMAGES = 30;
    /** information_object_i18n fields a proposal may target. */
    private const FIELDS = ['title', 'scope_and_content', 'archival_history', 'extent_and_medium', 'arrangement', 'access_conditions', 'reproduction_conditions'];

    /**
     * POST /api/v2/descriptions/{slug}/proposals
     */
    public function store(string $slug, Request $request): JsonResponse
    {
        $objectId = (int) \AhgCore\Models\Slug::idFor($slug);
        if (! $objectId || ! DB::table('information_object')->where('id', $objectId)->exists()) {
            return $this->error('Not Found', 'Description not found', 404);
        }
        $user = $this->apiUser($request);
        if (! $user || ! AclService::check((object) ['id' => $objectId], 'update', $user)) {
            return $this->error('Forbidden', 'Not authorised to edit this description', 403);
        }
        // heratio#1803: machine proposals (the AHG Archives MCP) are refused for a
        // record whose AI processing is switched off.
        if (\AhgCore\Services\AiOptOutService::isExcluded($objectId)) {
            return $this->error('Forbidden', \AhgCore\Services\AiOptOutService::message($objectId), 403);
        }

        $entities = is_array($request->input('entities')) ? $request->input('entities') : [];
        $fields = is_array($request->input('fields')) ? $request->input('fields') : [];
        $transcripts = is_array($request->input('transcripts')) ? $request->input('transcripts') : [];
        $relationships = is_array($request->input('relationships')) ? $request->input('relationships') : [];
        $conditions = is_array($request->input('conditions')) ? $request->input('conditions') : [];
        if (! $entities && ! $fields && ! $transcripts && ! $relationships && ! $conditions) {
            return $this->error('Bad Request', 'entities (a list of {type, value}), fields (a list of {field, text}), transcripts, relationships or conditions is required', 400);
        }
        [$condRows, $condError] = $this->cleanConditions($objectId, $conditions);
        if ($condError) {
            return $this->error($condError[0], $condError[1], $condError[0] === 'Not Implemented' ? 501 : 400);
        }
        if (count($relationships) > self::MAX_RELATIONSHIPS) {
            return $this->error('Bad Request', 'At most '.self::MAX_RELATIONSHIPS.' relationships per request', 400);
        }
        $relRows = [];
        foreach (array_values($relationships) as $i => $r) {
            $r = is_array($r) ? $r : [];
            $row = ['type_id' => self::relationType($r['relation'] ?? '')];
            if (! $row['type_id']) {
                return $this->error('Bad Request', "Relationship {$i}: relation must be an actor relation type such as \"is the spouse of\" or \"is the child of\" (see /api/v2/taxonomies/".self::RELATION_TYPE_TAXONOMY_ID.'/terms)', 400);
            }
            foreach (['subject', 'object'] as $side) {
                $name = trim(preg_replace('/\s+/u', ' ', (string) ($r[$side.'_name'] ?? '')));
                $actorId = (int) ($r[$side.'_actor_id'] ?? 0);
                if ($actorId && ! self::actorOk($actorId)) {
                    return $this->error('Bad Request', "Relationship {$i}: {$side}_actor_id is not an authority record", 400);
                }
                if ($name === '' && $actorId) {
                    $name = (string) DB::table('actor_i18n')->where('id', $actorId)->orderByRaw("culture = 'en' DESC")->value('authorized_form_of_name');
                }
                if ($name === '' || mb_strlen($name) > 500) {
                    return $this->error('Bad Request', "Relationship {$i}: {$side}_name (1-500 characters) or {$side}_actor_id is required", 400);
                }
                $row[$side.'_name'] = $name;
                $row[$side.'_actor_id'] = $actorId ?: null;
            }
            $row += [
                'date_text' => mb_substr(trim((string) ($r['date'] ?? '')), 0, 255) ?: null,
                'start_date' => self::isoDate($r['start_date'] ?? ''), 'end_date' => self::isoDate($r['end_date'] ?? ''),
                'evidence' => mb_substr(trim((string) ($r['evidence'] ?? '')), 0, 4000) ?: null,
                'sources' => ($src = self::sources($r['sources'] ?? [])) ? json_encode($src) : null,
            ];
            $relRows[] = $row;
        }
        if ($relRows && ! Schema::hasTable('ahg_relationship_proposal')) {
            return $this->error('Not Implemented', 'Relationship proposals need the ahg_relationship_proposal table (AI services install.sql)', 501);
        }
        if (count($fields) > 10) {
            return $this->error('Bad Request', 'At most 10 field proposals per request', 400);
        }
        $fieldRows = [];
        foreach (array_values($fields) as $i => $f) {
            $f = is_array($f) ? $f : [];
            $field = (string) ($f['field'] ?? '');
            $text = trim((string) ($f['text'] ?? ''));
            if (! in_array($field, self::FIELDS, true) || $text === '' || mb_strlen($text) > ($field === 'title' ? 1024 : 20000)) {
                return $this->error('Bad Request', "Field {$i}: field must be one of ".implode(', ', self::FIELDS).', text 1-20000 characters (title 1-1024)', 400);
            }
            // A culture other than the record's makes it a translation into that language.
            $culture = trim((string) ($f['culture'] ?? ''));
            if ($culture !== '' && ! preg_match('/^[a-z]{2,3}(_[A-Za-z]{2,4})?$/', $culture)) {
                return $this->error('Bad Request', "Field {$i}: culture must be a language code such as en, af or nl", 400);
            }
            $fieldRows[] = ['field' => $field, 'text' => $text, 'culture' => $culture ?: null,
                'evidence' => mb_substr(trim((string) ($f['evidence'] ?? '')), 0, 4000), 'sources' => self::sources($f['sources'] ?? [])];
        }
        if (count($transcripts) > 5) {
            return $this->error('Bad Request', 'At most 5 transcripts per request', 400);
        }
        foreach (array_values($transcripts) as $i => $t) {
            $t = is_array($t) ? $t : [];
            $text = trim((string) ($t['text'] ?? ''));
            // ahg_description_suggestion.suggested_text is a TEXT column (64 KB).
            if ($text === '' || strlen($text) > 65000) {
                return $this->error('Bad Request', "Transcript {$i}: text is required, at most 65,000 bytes; propose a long document page by page", 400);
            }
            $doId = DB::table('digital_object')->where('object_id', $objectId)->whereNull('parent_id')
                ->when(! empty($t['digital_object_id']), fn ($q) => $q->where('id', (int) $t['digital_object_id']))
                ->orderBy('id')->value('id');
            if (! $doId) {
                return $this->error('Bad Request', "Transcript {$i}: ".(empty($t['digital_object_id']) ? 'this record has no file to transcribe' : 'digital_object_id is not a file of this record'), 400);
            }
            $fieldRows[] = ['field' => 'transcript', 'text' => $text, 'culture' => null, 'digital_object_id' => (int) $doId,
                'evidence' => mb_substr(trim((string) ($t['evidence'] ?? '')), 0, 4000), 'sources' => self::sources($t['sources'] ?? [])];
        }
        if ((($entities || $fieldRows || $relRows) && ! Schema::hasTable('ahg_ner_entity')) || ($fieldRows && ! Schema::hasTable('ahg_description_suggestion'))) {
            return $this->error('Not Implemented', 'Proposals need the AI services package, whose review screens they go to', 501);
        }
        if (count($entities) > self::MAX) {
            return $this->error('Bad Request', 'At most '.self::MAX.' entities per request', 400);
        }

        $clean = [];
        foreach (array_values($entities) as $i => $e) {
            $e = is_array($e) ? $e : [];
            $type = strtoupper(trim((string) ($e['type'] ?? '')));
            $value = trim(preg_replace('/\s+/u', ' ', (string) ($e['value'] ?? '')));
            if (! in_array($type, self::TYPES, true) || $value === '' || mb_strlen($value) > 500) {
                return $this->error('Bad Request', "Entity {$i}: type must be one of ".implode(', ', self::TYPES).', value 1-500 characters', 400);
            }
            $authority = [];
            if (in_array($type, ['PERSON', 'ORG'], true) && is_array($e['authority'] ?? null)) {
                foreach (self::AUTHORITY_FIELDS as $k => $max) {
                    $v = trim((string) ($e['authority'][$k] ?? ''));
                    if ($v !== '') {
                        $authority[$k] = mb_substr($v, 0, $max);
                    }
                }
            }
            // A proposed link to an existing record, checked here so a wrong id
            // fails the request instead of reaching the reviewer.
            $linkId = (int) ($type === 'GPE' ? ($e['term_id'] ?? 0) : ($e['actor_id'] ?? 0));
            if ($linkId > 0) {
                if ($type === 'DATE') {
                    return $this->error('Bad Request', "Entity {$i}: a date cannot link to an authority record", 400);
                }
                $ok = $type === 'GPE'
                    ? DB::table('term')->where('id', $linkId)->where('taxonomy_id', self::PLACES_TAXONOMY_ID)->exists()
                    : self::actorOk($linkId);
                if (! $ok) {
                    return $this->error('Bad Request', "Entity {$i}: ".($type === 'GPE' ? 'term_id is not a place' : 'actor_id is not an authority record'), 400);
                }
                $authority['link'] = ['kind' => $type === 'GPE' ? 'term' : 'actor', 'id' => $linkId,
                    'reason' => mb_substr(trim((string) ($e['link_reason'] ?? '')), 0, 1000)];
            }
            $clean[$type."\0".mb_strtolower($value)] = [
                'type' => $type, 'value' => $value,
                'confidence' => isset($e['confidence']) ? max(0.0, min(1.0, (float) $e['confidence'])) : null,
                'evidence' => mb_substr(trim((string) ($e['evidence'] ?? '')), 0, 4000),
                'sources' => self::sources($e['sources'] ?? []),
                'authority' => $authority,
            ];
        }

        // Skip what this record already has waiting for review or linked.
        $existing = DB::table('ahg_ner_entity')->where('object_id', $objectId)
            ->whereIn('status', ['pending', 'linked', 'approved'])
            ->get(['entity_type', 'entity_value'])
            ->mapWithKeys(fn ($r) => [strtoupper($r->entity_type)."\0".mb_strtolower(trim($r->entity_value)) => true])->all();
        $new = array_diff_key($clean, $existing);

        $userId = (int) $user->id;
        $label = preg_replace('/[^a-z0-9_-]/i', '', (string) $request->input('source', 'api')) ?: 'api';
        $now = now();
        $queued = [];
        $newIds = [];
        if ($new) {
            DB::transaction(function () use ($new, $objectId, $userId, $label, $now, &$queued, &$newIds) {
                $extractionId = DB::table('ahg_ner_extraction')->insertGetId([
                    'object_id' => $objectId,
                    // Who proposed it, for the audit and GET /proposals: "glam-mcp:u900148".
                    'backend_used' => mb_substr($label.':u'.$userId, 0, 50),
                    'status' => 'completed',
                    'entity_count' => count($new),
                    'extracted_at' => $now,
                ]);
                foreach ($new as $e) {
                    $id = DB::table('ahg_ner_entity')->insertGetId([
                        'extraction_id' => $extractionId, 'object_id' => $objectId,
                        'entity_type' => $e['type'], 'entity_value' => $e['value'],
                        'confidence' => $e['confidence'] ?? null, 'status' => 'pending', 'created_at' => $now,
                    ]);
                    if ($e['evidence'] !== '' || $e['sources'] || $e['authority']) {
                        DB::table('ahg_ner_entity_evidence')->insert([
                            'entity_id' => $id, 'evidence' => $e['evidence'] ?: null,
                            'sources' => $e['sources'] ? json_encode($e['sources']) : null,
                            'authority' => $e['authority'] ? json_encode($e['authority'], JSON_UNESCAPED_UNICODE) : null,
                            'created_by' => $userId, 'created_at' => $now,
                        ]);
                    }
                    $newIds[$id] = $e['authority']['link'] ?? null;
                    $queued[] = ['type' => $e['type'], 'value' => $e['value']]
                        + (isset($e['authority']['link']) ? ['linked_to' => $e['authority']['link']['kind'].':'.$e['authority']['link']['id']] : []);
                }
            });
        }

        $promoted = $newIds ? $this->promote($objectId, $newIds) : 0;
        [$fieldsQueued, $fieldsSkipped] = $fieldRows ? $this->queueFields($objectId, $fieldRows, $userId, $label) : [[], 0];
        [$relQueued, $relSkipped] = $relRows ? $this->queueRelationships($objectId, $relRows, $userId, $label) : [[], 0];
        [$condQueued, $condSkipped] = $condRows ? $this->queueConditions($objectId, $condRows, $userId) : [[], 0];

        return $this->success([
            'slug' => $slug,
            'queued' => $queued,
            'skipped_existing' => count($clean) - count($new),
            'promoted_for_resolution' => $promoted,
            'fields_queued' => $fieldsQueued,
            'fields_skipped_existing' => $fieldsSkipped,
            'relationships' => $relQueued,
            'relationships_skipped_existing' => $relSkipped,
            'relationship_review_url' => url('/ai/relationship/review'),
            'conditions' => $condQueued,
            'conditions_skipped_existing' => $condSkipped,
            'condition_review_url' => url('/admin/ai/condition/browse?status=pending'),
            'review_url' => url('/ai/ner/review'),
            'description_review_url' => url('/ai/suggest/review'),
        ], ($queued || $fieldsQueued || array_filter(array_column($relQueued, 'queued')) || $condQueued) ? 201 : 200);
    }

    /**
     * Condition flags (#1558 flag_condition): what an agent saw on the record's
     * file, for a conservator to confirm or dismiss. Values come from the
     * Dropdown Manager (condition_grade, damage_type, damage_severity) and the
     * condition vocabulary (location_zone), so nothing new is invented here.
     *
     * @return array{0: list<array<string, mixed>>, 1: ?array{0: string, 1: string}}
     */
    protected function cleanConditions(int $objectId, array $conditions): array
    {
        if (! $conditions) {
            return [[], null];
        }
        if (! Schema::hasTable('ahg_ai_condition_assessment') || ! Schema::hasColumn('ahg_ai_condition_assessment', 'review_status')) {
            return [[], ['Not Implemented', 'Condition flags need the condition package and its review_status column (php artisan migrate)']];
        }
        if (count($conditions) > self::MAX_CONDITIONS) {
            return [[], ['Bad Request', 'At most '.self::MAX_CONDITIONS.' condition flags per request']];
        }
        $codes = fn (string $group) => DB::table('ahg_dropdown')->where('taxonomy', $group)->where('is_active', 1)->pluck('code')->all();
        $grades = $codes('condition_grade');
        $types = $codes('damage_type');
        $severities = $codes('damage_severity');
        $zones = Schema::hasTable('condition_vocabulary')
            ? DB::table('condition_vocabulary')->where('vocabulary_type', 'location_zone')->pluck('code')->all() : [];

        $rows = [];
        foreach (array_values($conditions) as $i => $c) {
            $c = is_array($c) ? $c : [];
            $note = trim((string) ($c['note'] ?? ''));
            if ($note === '' || mb_strlen($note) > 4000) {
                return [[], ['Bad Request', "Condition {$i}: note (1-4000 characters) is required: say what you saw and where"]];
            }
            $grade = strtolower(trim((string) ($c['grade'] ?? '')));
            if ($grade !== '' && ! in_array($grade, $grades, true)) {
                return [[], ['Bad Request', "Condition {$i}: grade must be one of ".implode(', ', $grades)]];
            }
            $damages = is_array($c['damages'] ?? null) ? array_values($c['damages']) : [];
            if (count($damages) > self::MAX_DAMAGES) {
                return [[], ['Bad Request', "Condition {$i}: at most ".self::MAX_DAMAGES.' damages']];
            }
            $cleanDamages = [];
            foreach ($damages as $j => $d) {
                $d = is_array($d) ? $d : [];
                $type = strtolower(trim((string) ($d['type'] ?? '')));
                $severity = strtolower(trim((string) ($d['severity'] ?? '')));
                $zone = strtolower(trim((string) ($d['location'] ?? '')));
                if (! in_array($type, $types, true)) {
                    return [[], ['Bad Request', "Condition {$i}, damage {$j}: type must be one of ".implode(', ', $types)]];
                }
                if ($severity !== '' && ! in_array($severity, $severities, true)) {
                    return [[], ['Bad Request', "Condition {$i}, damage {$j}: severity must be one of ".implode(', ', $severities)]];
                }
                // ponytail: with no location_zone vocabulary installed, a short free-text location is kept as given.
                if ($zone !== '' && (($zones && ! in_array($zone, $zones, true)) || mb_strlen($zone) > 50)) {
                    return [[], ['Bad Request', "Condition {$i}, damage {$j}: location must be one of ".implode(', ', $zones)]];
                }
                $cleanDamages[] = ['damage_type' => $type, 'severity' => $severity ?: null, 'location_zone' => $zone ?: null,
                    'confidence' => isset($d['confidence']) ? max(0.0, min(1.0, (float) $d['confidence'])) : 1.0,
                    'description' => mb_substr(trim((string) ($d['description'] ?? '')), 0, 2000) ?: null];
            }
            if ($grade === '' && ! $cleanDamages) {
                return [[], ['Bad Request', "Condition {$i}: give a grade, damages, or both"]];
            }
            $doId = null;
            if (! empty($c['digital_object_id'])) {
                $doId = DB::table('digital_object')->where('object_id', $objectId)->where('id', (int) $c['digital_object_id'])->value('id');
                if (! $doId) {
                    return [[], ['Bad Request', "Condition {$i}: digital_object_id is not a file of this record"]];
                }
            }
            $sources = self::sources($c['sources'] ?? []);
            $evidence = mb_substr(trim((string) ($c['evidence'] ?? '')), 0, 4000);
            $rows[] = ['grade' => $grade ?: null, 'damages' => $cleanDamages, 'digital_object_id' => $doId ? (int) $doId : null,
                'model' => mb_substr(trim((string) ($c['model'] ?? '')), 0, 50) ?: null,
                'note' => $note."\n".($evidence !== '' ? "\nEvidence: ".$evidence : '').($sources ? "\nSources: ".implode(', ', array_map(fn ($s) => is_array($s) ? ($s['url'] ?? json_encode($s)) : (string) $s, $sources)) : '')];
        }

        return [$rows, null];
    }

    /**
     * Each flag becomes an unconfirmed AI condition assessment (source api),
     * reviewed under AI > Condition. The same note already pending for the
     * record is skipped.
     */
    protected function queueConditions(int $objectId, array $rows, int $userId): array
    {
        $queued = [];
        $skipped = 0;
        foreach ($rows as $row) {
            $note = rtrim($row['note']);
            $dup = DB::table('ahg_ai_condition_assessment')->where('information_object_id', $objectId)
                ->where('source', 'api')->where('review_status', 'pending')->where('recommendations', $note)->exists();
            if ($dup) {
                $skipped++;

                continue;
            }
            $id = DB::transaction(function () use ($row, $note, $objectId, $userId) {
                $id = DB::table('ahg_ai_condition_assessment')->insertGetId([
                    'information_object_id' => $objectId, 'digital_object_id' => $row['digital_object_id'],
                    'condition_grade' => $row['grade'], 'damage_count' => count($row['damages']),
                    'recommendations' => $note, 'model_version' => $row['model'],
                    'source' => 'api', 'is_confirmed' => 0, 'review_status' => 'pending',
                    'created_by' => $userId ?: null, 'created_at' => now(),
                ]);
                foreach ($row['damages'] as $d) {
                    DB::table('ahg_ai_condition_damage')->insert($d + ['assessment_id' => $id, 'created_at' => now()]);
                }

                return $id;
            });
            $queued[] = ['id' => (int) $id, 'grade' => $row['grade'], 'damages' => count($row['damages'])];
        }

        return [$queued, $skipped];
    }

    /**
     * Relationships go to AI > Relationship review. A side without an authority
     * record must be a person or organisation proposed for this record (now or
     * earlier): the archivist links that name first, then approves.
     */
    protected function queueRelationships(int $objectId, array $rows, int $userId, string $label): array
    {
        $queued = [];
        $skipped = 0;
        foreach ($rows as $row) {
            foreach (['subject', 'object'] as $side) {
                $row[$side.'_entity_id'] = $row[$side.'_actor_id'] ? null : DB::table('ahg_ner_entity')
                    ->where('object_id', $objectId)->whereIn('entity_type', ['PERSON', 'ORG'])->where('status', '!=', 'rejected')
                    ->whereRaw('LOWER(entity_value) = ?', [mb_strtolower($row[$side.'_name'])])->orderByDesc('id')->value('id');
                if (! $row[$side.'_actor_id'] && ! $row[$side.'_entity_id']) {
                    $queued[] = ['subject' => $row['subject_name'], 'object' => $row['object_name'], 'queued' => false,
                        'error' => "\"{$row[$side.'_name']}\" is neither an authority record ({$side}_actor_id) nor a person or organisation proposed for this record: propose it as an entity too"];

                    continue 2;
                }
            }
            $dup = DB::table('ahg_relationship_proposal')->where('object_id', $objectId)->where('status', '!=', 'rejected')
                ->where('type_id', $row['type_id'])->whereRaw('LOWER(subject_name) = ?', [mb_strtolower($row['subject_name'])])
                ->whereRaw('LOWER(object_name) = ?', [mb_strtolower($row['object_name'])])->exists();
            if ($dup) {
                $skipped++;

                continue;
            }
            DB::table('ahg_relationship_proposal')->insert($row + [
                'object_id' => $objectId, 'status' => 'pending', 'proposed_via' => $label,
                'created_by' => $userId ?: null, 'created_at' => now(),
            ]);
            $queued[] = ['subject' => $row['subject_name'], 'object' => $row['object_name'], 'queued' => true];
        }

        return [$queued, $skipped];
    }

    /**
     * Field texts, translations and transcripts go to AI > Suggest review.
     * source_data says what approval writes: the field in the culture its
     * current text was read in, the field in another language, or the file's
     * transcript. The same text already pending for the record is skipped.
     */
    protected function queueFields(int $objectId, array $rows, int $userId, string $label): array
    {
        $queued = [];
        $skipped = 0;
        $culture = $this->culture;
        $current = (array) (DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $culture)->first(self::FIELDS) ?? []);
        foreach ($rows as $f) {
            if (DB::table('ahg_description_suggestion')->where('object_id', $objectId)->where('status', 'pending')
                ->where('suggested_text', $f['text'])->exists()) {
                $skipped++;

                continue;
            }
            if ($f['field'] === 'transcript') {
                $existing = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
                    ->where('p.object_id', $f['digital_object_id'])->where('p.name', 'transcript')->value('pi.value');
                // The page image for the reviewer: the reference copy, else the master if it is an image.
                $img = DB::table('digital_object')->where('parent_id', $f['digital_object_id'])->where('usage_id', \AhgCore\Constants\TermId::DO_USAGE_REFERENCE)->first(['path', 'name'])
                    ?: DB::table('digital_object')->where('id', $f['digital_object_id'])->where('mime_type', 'like', 'image/%')->first(['path', 'name']);
                $meta = ['kind' => 'transcript', 'digital_object_id' => $f['digital_object_id'],
                    'image' => $img ? rtrim($img->path, '/').'/'.$img->name : null];
            } elseif ($f['culture'] && $f['culture'] !== $culture) {
                $existing = DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $f['culture'])->value($f['field']);
                $meta = ['kind' => 'translation', 'field' => $f['field'], 'culture' => $f['culture']];
            } else {
                $existing = $current[$f['field']] ?? null;
                $meta = ['kind' => 'field', 'field' => $f['field'], 'culture' => $culture];
            }
            DB::table('ahg_description_suggestion')->insert([
                'object_id' => $objectId,
                'suggested_text' => $f['text'],
                'existing_text' => $existing === null ? null : mb_strcut((string) $existing, 0, 65000),
                'source_data' => json_encode($meta + ['evidence' => $f['evidence'], 'sources' => $f['sources'], 'proposed_via' => $label], JSON_UNESCAPED_UNICODE),
                'status' => 'pending',
                'model_used' => mb_substr($label, 0, 100),
                'created_by' => $userId ?: null,
                'created_at' => now(),
            ]);
            $queued[] = ['field' => $f['field']] + ($meta['kind'] === 'translation' ? ['culture' => $f['culture']] : []);
        }

        return [$queued, $skipped];
    }

    /**
     * Names and places go on to the Authority Resolution queue, as the NER
     * pipeline does, with candidates from the local records at once; a proposed
     * link is put first and marked as proposed. Dates stay in the NER dialog.
     */
    protected function promote(int $objectId, array $newIds): int
    {
        if (! class_exists(\AhgAuthorityResolution\Services\PromoteToMentionService::class) || ! Schema::hasTable('ahg_mention')) {
            return 0;
        }
        try {
            $promoted = app(\AhgAuthorityResolution\Services\PromoteToMentionService::class)->promoteAllForObject($objectId);
        } catch (\Throwable $e) {
            Log::warning('apiv2 proposals: promotion for object '.$objectId.' failed: '.$e->getMessage());

            return 0;
        }
        $generator = app(\AhgAuthorityResolution\Services\CandidateGeneratorService::class);
        foreach (DB::table('ahg_mention')->whereIn('ner_entity_id', array_keys($newIds))->get(['id', 'ner_entity_id']) as $m) {
            try {
                $generator->generate((int) $m->id);
                if ($link = $newIds[$m->ner_entity_id]) {
                    $this->markProposedCandidate((int) $m->id, $link);
                }
            } catch (\Throwable $e) {
                Log::warning('apiv2 proposals: candidates for mention '.$m->id.' failed: '.$e->getMessage());
            }
        }

        return $promoted;
    }

    /** The proposed record as the top candidate, flagged for the reviewer. */
    protected function markProposedCandidate(int $mentionId, array $link): void
    {
        $evidence = json_encode(['proposed' => true, 'reason' => $link['reason']], JSON_UNESCAPED_UNICODE);
        $top = (float) DB::table('ahg_mention_candidate')->where('mention_id', $mentionId)->max('composite_score');
        $row = DB::table('ahg_mention_candidate')->where('mention_id', $mentionId)->where('candidate_authority_id', $link['id'])->first();
        if ($row) {
            DB::table('ahg_mention_candidate')->where('id', $row->id)->update([
                'evidence_data' => $evidence, 'composite_score' => max(1.0, $top),
            ]);

            return;
        }
        $name = $link['kind'] === 'term'
            ? DB::table('term_i18n')->where('id', $link['id'])->orderByRaw("culture = 'en' DESC")->value('name')
            : DB::table('actor_i18n')->where('id', $link['id'])->orderByRaw("culture = 'en' DESC")->value('authorized_form_of_name');
        DB::table('ahg_mention_candidate')->insert([
            'mention_id' => $mentionId, 'rank_position' => 0,
            'candidate_source' => $link['kind'] === 'term' ? 'mysql_term' : 'mysql_actor',
            'candidate_authority_id' => $link['id'], 'candidate_display_name' => (string) $name,
            'name_similarity_score' => 0, 'evidence_signals' => null, 'evidence_data' => $evidence,
            'composite_score' => max(1.0, $top), 'computed_at' => now(),
        ]);
    }

    /**
     * GET /api/v2/proposals?mine=1|0&status=&count=&start=
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $this->apiUserId($request);
        $mine = (string) $request->get('mine', '1') !== '0';
        if (! $mine && ! $this->isStaff($request)) {
            return $this->error('Forbidden', "Only administrators and editors may list everyone's proposals", 403);
        }
        $status = strtolower(trim((string) $request->get('status', '')));
        // Own parameter names, as PSIS: limit/skip mean list paging elsewhere.
        $count = max(1, min((int) $request->get('count', 50), self::LIST_MAX));
        $start = max(0, (int) $request->get('start', 0));

        $items = [];
        if (Schema::hasTable('ahg_ner_entity')) {
            $hasMention = Schema::hasTable('ahg_mention');
            $q = DB::table('ahg_ner_entity as n')
                ->join('ahg_ner_extraction as x', 'x.id', '=', 'n.extraction_id')
                ->where('x.backend_used', 'like', $mine ? '%:u'.$userId : '%:u%');
            if ($hasMention) {
                $q->leftJoin('ahg_mention as m', 'm.ner_entity_id', '=', 'n.id');
            }
            // ponytail: the newest 1,000 are read and filtered here; page in SQL
            // if anyone proposes more than that.
            $rows = $q->orderByDesc('n.id')->limit(self::LIST_MAX * 5)->get(array_merge(
                ['n.id', 'n.object_id', 'n.entity_type', 'n.entity_value', 'n.status', 'n.linked_actor_id',
                    'n.reviewed_by', 'n.reviewed_at', 'n.created_at', 'x.backend_used'],
                $hasMention ? ['m.state as mention_state'] : []
            ));
            foreach ($rows as $e) {
                // The resolution queue's outcome is the more precise one once a person acted on it.
                $state = ($e->mention_state ?? null) && $e->mention_state !== 'pending' ? $e->mention_state : $e->status;
                $items[] = [
                    'kind' => 'entity', 'id' => (int) $e->id, 'object_id' => (int) $e->object_id,
                    'type' => $e->entity_type, 'value' => $e->entity_value, 'status' => (string) $state,
                    'linked_authority_id' => $e->linked_actor_id ? (int) $e->linked_actor_id : null,
                    'proposed_by' => (int) substr((string) strrchr((string) $e->backend_used, 'u'), 1) ?: null,
                    'reviewed_by' => $e->reviewed_by, 'reviewed_at' => $e->reviewed_at, 'proposed_at' => (string) $e->created_at,
                ];
            }
        }

        if (Schema::hasTable('ahg_description_suggestion')) {
            $q = DB::table('ahg_description_suggestion')->whereNotNull(DB::raw("JSON_EXTRACT(source_data, '$.proposed_via')"));
            if ($mine) {
                $q->where('created_by', $userId);
            }
            foreach ($q->orderByDesc('id')->limit(self::LIST_MAX * 5)
                ->get(['id', 'object_id', 'source_data', 'suggested_text', 'status', 'reviewed_by', 'reviewed_at', 'review_notes', 'created_by', 'created_at']) as $f) {
                $meta = json_decode((string) $f->source_data, true) ?: [];
                $items[] = [
                    'kind' => 'field', 'id' => (int) $f->id, 'object_id' => (int) $f->object_id,
                    'field' => ($meta['kind'] ?? '') === 'transcript' ? 'transcript' : ($meta['field'] ?? null),
                    'culture' => ($meta['kind'] ?? '') === 'translation' ? ($meta['culture'] ?? null) : null,
                    'value' => mb_substr((string) $f->suggested_text, 0, 300), 'status' => (string) $f->status,
                    'review_notes' => $f->review_notes,
                    'proposed_by' => $f->created_by ? (int) $f->created_by : null,
                    'reviewed_by' => $f->reviewed_by, 'reviewed_at' => $f->reviewed_at, 'proposed_at' => (string) $f->created_at,
                ];
            }
        }

        if (Schema::hasTable('ahg_relationship_proposal')) {
            $q = DB::table('ahg_relationship_proposal as r')->leftJoin('term_i18n as ti', function ($j) {
                $j->on('ti.id', '=', 'r.type_id')->where('ti.culture', $this->culture);
            });
            if ($mine) {
                $q->where('r.created_by', $userId);
            }
            foreach ($q->orderByDesc('r.id')->limit(self::LIST_MAX * 5)->get(['r.id', 'r.object_id', 'r.subject_name', 'ti.name as relation',
                'r.object_name', 'r.date_text', 'r.status', 'r.review_notes', 'r.created_by', 'r.reviewed_by', 'r.reviewed_at', 'r.created_at']) as $r) {
                $items[] = [
                    'kind' => 'relationship', 'id' => (int) $r->id, 'object_id' => (int) $r->object_id,
                    'value' => trim($r->subject_name.' '.$r->relation.' '.$r->object_name.($r->date_text ? ' ('.$r->date_text.')' : '')),
                    'status' => (string) $r->status, 'review_notes' => $r->review_notes,
                    'proposed_by' => $r->created_by ? (int) $r->created_by : null,
                    'reviewed_by' => $r->reviewed_by, 'reviewed_at' => $r->reviewed_at, 'proposed_at' => (string) $r->created_at,
                ];
            }
        }

        // Condition flags (#1558): unconfirmed AI condition assessments sent through this API.
        if (Schema::hasTable('ahg_ai_condition_assessment') && Schema::hasColumn('ahg_ai_condition_assessment', 'review_status')) {
            $q = DB::table('ahg_ai_condition_assessment')->where('source', 'api');
            if ($mine) {
                $q->where('created_by', $userId);
            }
            foreach ($q->orderByDesc('id')->limit(self::LIST_MAX * 5)->get(['id', 'information_object_id', 'condition_grade', 'damage_count',
                'recommendations', 'review_status', 'created_by', 'confirmed_by', 'confirmed_at', 'created_at']) as $c) {
                $items[] = [
                    'kind' => 'condition', 'id' => (int) $c->id, 'object_id' => (int) $c->information_object_id,
                    'value' => trim(($c->condition_grade ? 'grade '.$c->condition_grade.'; ' : '').(int) $c->damage_count.' damage(s): '
                        .mb_substr((string) $c->recommendations, 0, 240)),
                    'status' => (string) $c->review_status, 'review_notes' => null,
                    'proposed_by' => $c->created_by ? (int) $c->created_by : null,
                    'reviewed_by' => $c->review_status !== 'pending' ? $c->confirmed_by : null,
                    'reviewed_at' => $c->review_status !== 'pending' ? $c->confirmed_at : null, 'proposed_at' => (string) $c->created_at,
                ];
            }
        }

        if ($status !== '') {
            $items = array_values(array_filter($items, fn ($i) => $i['status'] === $status));
        }
        usort($items, fn ($a, $b) => strcmp($b['proposed_at'], $a['proposed_at']));
        $total = count($items);
        $items = array_slice($items, $start, $count);

        // Record slug and title, and user names, for this page only.
        $objectIds = array_values(array_unique(array_column($items, 'object_id')));
        $slugs = $objectIds ? DB::table('slug')->whereIn('object_id', $objectIds)->pluck('slug', 'object_id')->all() : [];
        $titles = $objectIds ? DB::table('information_object_i18n')->whereIn('id', $objectIds)->where('culture', $this->culture)->pluck('title', 'id')->all() : [];
        $userIds = array_values(array_filter(array_unique(array_merge(array_column($items, 'reviewed_by'), array_column($items, 'proposed_by')))));
        $names = $userIds ? DB::table('user')->whereIn('id', $userIds)->pluck('username', 'id')->all() : [];
        foreach ($items as &$i) {
            $i['slug'] = $slugs[$i['object_id']] ?? null;
            $i['title'] = $titles[$i['object_id']] ?? null;
            $i['proposed_by'] = $i['proposed_by'] ? ($names[$i['proposed_by']] ?? null) : null;
            $i['reviewed_by'] = $i['reviewed_by'] ? ($names[$i['reviewed_by']] ?? null) : null;
            unset($i['object_id']);
        }
        unset($i);

        return $this->success(['total' => $total, 'count' => $count, 'start' => $start, 'results' => $items]);
    }

    /** A specific actor relation type ("is the spouse of"), by id or name; the four categories are refused. */
    private static function relationType($relation): ?int
    {
        $q = DB::table('term as t')->where('t.taxonomy_id', self::RELATION_TYPE_TAXONOMY_ID)
            ->where('t.parent_id', '!=', self::RELATION_TYPE_ROOT_ID);
        if (is_int($relation) || ctype_digit((string) $relation)) {
            return $q->where('t.id', (int) $relation)->value('t.id');
        }

        return $q->join('term_i18n as ti', 'ti.id', '=', 't.id')
            ->whereRaw('LOWER(ti.name) = ?', [mb_strtolower(trim((string) $relation))])->value('t.id');
    }

    private static function isoDate($v): ?string
    {
        $v = trim((string) $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)) ? $v : null;
    }

    /** At most ten http(s) URLs of up to 500 characters. */
    private static function sources($list): array
    {
        $out = [];
        foreach (array_slice(is_array($list) ? $list : [], 0, 10) as $u) {
            $u = trim((string) $u);
            if (mb_strlen($u) <= 500 && preg_match('#^https?://#i', $u)) {
                $out[] = $u;
            }
        }

        return $out;
    }

    /** A person, organisation or family record that a visitor may see. */
    private static function actorOk(int $id): bool
    {
        return $id > 1
            && DB::table('actor')->where('id', $id)->whereNotNull('entity_type_id')->exists()
            && AclService::isActorVisible($id);
    }
}
