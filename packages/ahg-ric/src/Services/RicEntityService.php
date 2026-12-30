<?php

/**
 * RicEntityService - CRUD for RiC-native entities
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgRic\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use AhgCore\Support\I18nFallback;

class RicEntityService
{
    protected string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    // ── #77 phase 2: Fuseki sync hooks ─────────────────────────────────
    //
    // Every create/update/delete on a ric_* entity dispatches through
    // FusekiSyncService, which gates the actual write on:
    //   fuseki_sync_enabled    (master)
    //   fuseki_sync_on_save    (creates + updates)
    //   fuseki_sync_on_delete  (deletes)
    //   fuseki_cascade_delete  (also drops dependent relation graphs)
    //
    // The setting reads happen inside the service so a sync that's gated
    // off pays only the cost of one DB lookup. Hooks are after-commit
    // (called outside the DB::transaction block) so a Fuseki failure
    // can't roll back the relational write.

    private const GRAPH_PREFIX = 'urn:ahg:ric:';

    private function graphUri(string $entityType, int $id): string
    {
        return self::GRAPH_PREFIX . $entityType . ':' . $id;
    }

    private function entityUri(string $entityType, int $id): string
    {
        // Same scheme as graph URI - one entity per graph keeps deletes
        // surgical (DROP GRAPH removes everything we wrote for the entity).
        return self::GRAPH_PREFIX . $entityType . ':' . $id;
    }

    private function ricoTypeFor(string $entityType): string
    {
        return match ($entityType) {
            'place'         => 'rico:Place',
            'rule'          => 'rico:Rule',
            'activity'      => 'rico:Activity',
            'instantiation' => 'rico:Instantiation',
            'relation'      => 'rico:Relation',
            default         => 'rico:Thing',
        };
    }

    /**
     * Resolve the relation graph URIs for an entity that's about to be
     * deleted, so cascadeDelete can drop them along with the entity's
     * own graph. Walks the relation table for any relation where this
     * entity is subject or object.
     */
    private function relatedGraphsForEntity(int $entityId): array
    {
        $relationIds = DB::table('relation')
            ->where(function ($q) use ($entityId) {
                $q->where('subject_id', $entityId)->orWhere('object_id', $entityId);
            })
            ->pluck('id')
            ->all();
        return array_map(fn ($id) => $this->graphUri('relation', (int) $id), $relationIds);
    }

    private function dispatchSave(string $entityType, int $id, ?string $label, ?string $identifier = null): void
    {
        $sync = app(FusekiSyncService::class);
        $graph = $this->graphUri($entityType, $id);
        $entityUri = $this->entityUri($entityType, $id);
        $type = $this->ricoTypeFor($entityType);

        // #77 phase 3: prefer full RIC-O serialization (RicSerializationService
        // -> JSON-LD -> turtle) over the buildEntityTurtle stub. The stub
        // remains as the fallback when:
        //   - the entity type has no serialize* method (e.g. `relation`
        //     which is a graph edge, not a dedicated RIC-O class)
        //   - the serializer returns an error
        //   - the conversion produces an empty body (sanity check)
        // This preserves the v1.53.6 behaviour for relation edges while
        // upgrading the four primary entity types to full property +
        // relation expansion.
        $sync->dispatchSyncOnSave($graph, function () use ($entityType, $id, $sync, $type, $entityUri, $label, $identifier) {
            $serializer = app(RicSerializationService::class);
            $jsonLd = match ($entityType) {
                'place'         => $serializer->serializePlace($id),
                'rule'          => $serializer->serializeRule($id),
                'activity'      => $serializer->serializeActivity($id),
                'instantiation' => $serializer->serializeInstantiation($id),
                default         => null,
            };
            if (is_array($jsonLd) && !isset($jsonLd['error'])) {
                // Force the @id to our urn:ahg:ric:* scheme so the graph URI
                // and the subject URI match up - RicSerializationService
                // builds @id from baseUri+/place/{id} which differs from our
                // graph naming convention.
                $jsonLd['@id'] = $entityUri;
                $turtle = RicSerializationService::toTurtle($jsonLd);
                if (trim($turtle) !== '') {
                    return $turtle;
                }
            }
            // Fallback: stub turtle from FusekiSyncService.
            return $sync->buildEntityTurtle($type, $entityUri, $label, $identifier);
        });
    }

    private function dispatchDelete(string $entityType, int $id, array $relatedGraphs = []): void
    {
        $sync = app(FusekiSyncService::class);
        $graph = $this->graphUri($entityType, $id);
        $sync->dispatchSyncOnDelete($graph, $relatedGraphs);
    }

    // ================================================================
    // PLACE
    // ================================================================

    public function createPlace(array $data): int
    {
        $id = DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('RicPlace');
            $this->insertSlug($id, $data['name'] ?? 'untitled-place');

            DB::table('ric_place')->insert([
                'id' => $id,
                'type_id' => $data['type_id'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'authority_uri' => $data['authority_uri'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'term_id' => $data['term_id'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('ric_place_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'name' => $data['name'] ?? null,
                'description' => $data['description'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            return $id;
        });

        $this->dispatchSave('place', $id, $data['name'] ?? null, $data['authority_uri'] ?? null);
        return $id;
    }

    public function updatePlace(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('ric_place', $id, $data, [
                'type_id', 'latitude', 'longitude', 'authority_uri', 'parent_id', 'term_id',
            ]);

            $this->upsertI18n('ric_place_i18n', $id, $data, [
                'name', 'description', 'address',
            ]);

            $this->touchObject($id);
        });

        $this->dispatchSave('place', $id, $data['name'] ?? null, $data['authority_uri'] ?? null);
    }

    public function deletePlace(int $id): void
    {
        // #77: collect related-relation graphs BEFORE the relational delete
        // since relation rows that reference this place are gone afterwards.
        $related = $this->relatedGraphsForEntity($id);

        DB::transaction(function () use ($id) {
            DB::table('ric_place_i18n')->where('id', $id)->delete();
            DB::table('ric_place')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });

        $this->dispatchDelete('place', $id, $related);
    }

    public function getPlaceById(int $id): ?object
    {
        return DB::table('ric_place')
            ->join('object', 'ric_place.id', '=', 'object.id')
            ->join('slug', 'ric_place.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n', 'ric_place.id', $this->culture))
            ->where('ric_place.id', $id)
            ->select([
                'ric_place.*',
                I18nFallback::col('ric_place_i18n', 'name', 'name'), I18nFallback::col('ric_place_i18n', 'description', 'description'), I18nFallback::col('ric_place_i18n', 'address', 'address'),
                'object.created_at', 'object.updated_at',
                'slug.slug',
            ])
            ->first();
    }

    public function getPlaceBySlug(string $slug): ?object
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        return $id ? $this->getPlaceById($id) : null;
    }

    public function browsePlaces(array $params = []): object
    {
        return $this->browseEntities('ric_place', 'ric_place_i18n', 'name', 'RicPlace', $params);
    }

    /**
     * Flat list of every place as {id, name} for use in parent-picker dropdowns.
     * Pass $excludeId to hide a specific place (e.g. the one being edited, to
     * prevent self-loop in hierarchy).
     */
    public function listPlacesForPicker(?int $excludeId = null): array
    {
        $query = DB::table('ric_place as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $this->culture))
            ->select('p.id', I18nFallback::col('i18n', 'name', 'name'))
            ->orderBy(I18nFallback::col('i18n', 'name'));
        if ($excludeId !== null) {
            $query->where('p.id', '!=', $excludeId);
        }
        return $query->get()->all();
    }

    // ================================================================
    // RULE
    // ================================================================

    public function createRule(array $data): int
    {
        $id = DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('RicRule');
            $this->insertSlug($id, $data['title'] ?? 'untitled-rule');

            DB::table('ric_rule')->insert([
                'id' => $id,
                'type_id' => $data['type_id'] ?? null,
                'jurisdiction' => $data['jurisdiction'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'authority_uri' => $data['authority_uri'] ?? null,
                'citation' => $data['citation'] ?? null,
                'text_url' => $data['text_url'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('ric_rule_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'legislation' => $data['legislation'] ?? null,
                'sources' => $data['sources'] ?? null,
            ]);

            return $id;
        });

        $this->dispatchSave('rule', $id, $data['title'] ?? null, $data['authority_uri'] ?? null);
        return $id;
    }

    public function updateRule(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('ric_rule', $id, $data, [
                'type_id', 'jurisdiction', 'start_date', 'end_date', 'authority_uri', 'citation', 'text_url', // citation + text_url: heratio#1848
            ]);

            $this->upsertI18n('ric_rule_i18n', $id, $data, [
                'title', 'description', 'legislation', 'sources',
            ]);

            $this->touchObject($id);
        });

        $this->dispatchSave('rule', $id, $data['title'] ?? null, $data['authority_uri'] ?? null);
    }

    public function deleteRule(int $id): void
    {
        $related = $this->relatedGraphsForEntity($id);

        DB::transaction(function () use ($id) {
            DB::table('ric_rule_i18n')->where('id', $id)->delete();
            DB::table('ric_rule')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });

        $this->dispatchDelete('rule', $id, $related);
    }

    public function getRuleById(int $id): ?object
    {
        return DB::table('ric_rule')
            ->join('object', 'ric_rule.id', '=', 'object.id')
            ->join('slug', 'ric_rule.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n', 'ric_rule.id', $this->culture))
            ->where('ric_rule.id', $id)
            ->select([
                'ric_rule.*',
                I18nFallback::col('ric_rule_i18n', 'title', 'title'), I18nFallback::col('ric_rule_i18n', 'description', 'description'),
                I18nFallback::col('ric_rule_i18n', 'legislation', 'legislation'), I18nFallback::col('ric_rule_i18n', 'sources', 'sources'),
                'object.created_at', 'object.updated_at',
                'slug.slug',
            ])
            ->first();
    }

    public function getRuleBySlug(string $slug): ?object
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        return $id ? $this->getRuleById($id) : null;
    }

    public function browseRules(array $params = []): object
    {
        return $this->browseEntities('ric_rule', 'ric_rule_i18n', 'title', 'RicRule', $params);
    }

    // ================================================================
    // ACTIVITY
    // ================================================================

    public function createActivity(array $data): int
    {
        $id = DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('RicActivity');
            $this->insertSlug($id, $data['name'] ?? 'untitled-activity');

            DB::table('ric_activity')->insert([
                'id' => $id,
                'type_id' => $data['type_id'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'place_id' => $data['place_id'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('ric_activity_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'name' => $data['name'] ?? null,
                'description' => $data['description'] ?? null,
                'date_display' => $data['date_display'] ?? null,
            ]);

            return $id;
        });

        $this->dispatchSave('activity', $id, $data['name'] ?? null);
        return $id;
    }

    public function updateActivity(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('ric_activity', $id, $data, [
                'type_id', 'start_date', 'end_date', 'place_id',
            ]);

            $this->upsertI18n('ric_activity_i18n', $id, $data, [
                'name', 'description', 'date_display',
            ]);

            $this->touchObject($id);
        });

        $this->dispatchSave('activity', $id, $data['name'] ?? null);
    }

    public function deleteActivity(int $id): void
    {
        $related = $this->relatedGraphsForEntity($id);

        DB::transaction(function () use ($id) {
            DB::table('ric_activity_i18n')->where('id', $id)->delete();
            DB::table('ric_activity')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });

        $this->dispatchDelete('activity', $id, $related);
    }

    public function getActivityById(int $id): ?object
    {
        return DB::table('ric_activity')
            ->join('object', 'ric_activity.id', '=', 'object.id')
            ->join('slug', 'ric_activity.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n', 'ric_activity.id', $this->culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n', 'ric_activity.place_id', $this->culture))
            ->where('ric_activity.id', $id)
            ->select([
                'ric_activity.*',
                I18nFallback::col('ric_activity_i18n', 'name', 'name'), I18nFallback::col('ric_activity_i18n', 'description', 'description'), I18nFallback::col('ric_activity_i18n', 'date_display', 'date_display'),
                I18nFallback::col('ric_place_i18n', 'name', 'place_name'),
                'object.created_at', 'object.updated_at',
                'slug.slug',
            ])
            ->first();
    }

    public function getActivityBySlug(string $slug): ?object
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        return $id ? $this->getActivityById($id) : null;
    }

    public function browseActivities(array $params = []): object
    {
        return $this->browseEntities('ric_activity', 'ric_activity_i18n', 'name', 'RicActivity', $params);
    }

    // ================================================================
    // INSTANTIATION
    // ================================================================

    public function createInstantiation(array $data): int
    {
        $id = DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('RicInstantiation');
            $this->insertSlug($id, $data['title'] ?? 'untitled-instantiation');

            DB::table('ric_instantiation')->insert([
                'id' => $id,
                'record_id' => $data['record_id'] ?? null,
                'carrier_type' => $data['carrier_type'] ?? null,
                'mime_type' => $data['mime_type'] ?? null,
                'extent_value' => $data['extent_value'] ?? null,
                'extent_unit' => $data['extent_unit'] ?? null,
                'digital_object_id' => $data['digital_object_id'] ?? null,
                'source' => $data['source'] ?? 'auto',
                'source_culture' => $this->culture,
            ]);

            DB::table('ric_instantiation_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'technical_characteristics' => $data['technical_characteristics'] ?? null,
                'production_technical_characteristics' => $data['production_technical_characteristics'] ?? null,
            ]);

            return $id;
        });

        $this->dispatchSave('instantiation', $id, $data['title'] ?? null);
        return $id;
    }

    public function updateInstantiation(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('ric_instantiation', $id, $data, [
                'record_id', 'carrier_type', 'mime_type', 'extent_value', 'extent_unit', 'digital_object_id',
            ]);

            $this->upsertI18n('ric_instantiation_i18n', $id, $data, [
                'title', 'description', 'technical_characteristics', 'production_technical_characteristics',
            ]);

            $this->touchObject($id);
        });

        $this->dispatchSave('instantiation', $id, $data['title'] ?? null);
    }

    public function deleteInstantiation(int $id): void
    {
        $related = $this->relatedGraphsForEntity($id);

        DB::transaction(function () use ($id) {
            DB::table('ric_instantiation_i18n')->where('id', $id)->delete();
            DB::table('ric_instantiation')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });

        $this->dispatchDelete('instantiation', $id, $related);
    }

    public function getInstantiationById(int $id): ?object
    {
        return DB::table('ric_instantiation')
            ->join('object', 'ric_instantiation.id', '=', 'object.id')
            ->join('slug', 'ric_instantiation.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n', 'ric_instantiation.id', $this->culture))
            ->where('ric_instantiation.id', $id)
            ->select([
                'ric_instantiation.*',
                I18nFallback::col('ric_instantiation_i18n', 'title', 'title'), I18nFallback::col('ric_instantiation_i18n', 'description', 'description'),
                I18nFallback::col('ric_instantiation_i18n', 'technical_characteristics', 'technical_characteristics'),
                I18nFallback::col('ric_instantiation_i18n', 'production_technical_characteristics', 'production_technical_characteristics'),
                'object.created_at', 'object.updated_at',
                'slug.slug',
            ])
            ->first();
    }

    public function getInstantiationBySlug(string $slug): ?object
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        return $id ? $this->getInstantiationById($id) : null;
    }

    public function browseInstantiations(array $params = []): object
    {
        return $this->browseEntities('ric_instantiation', 'ric_instantiation_i18n', 'title', 'RicInstantiation', $params);
    }

    // ================================================================
    // RELATIONS
    // ================================================================

    /**
     * Create a RiC-native relation between two entities.
     */
    public function createRelation(int $subjectId, int $objectId, string $relTypeCode, array $data = []): int
    {
        $id = DB::transaction(function () use ($subjectId, $objectId, $relTypeCode, $data) {
            // Look up the relation type metadata from ahg_dropdown
            $relType = DB::table('ahg_dropdown')
                ->where('taxonomy', 'ric_relation_type')
                ->where('code', $relTypeCode)
                ->where('is_active', 1)
                ->first();

            $metadata = $relType && $relType->metadata ? json_decode($relType->metadata, true) : [];

            // Create object row for the relation
            $id = $this->insertObjectRecord('QubitRelation');

            // Create relation row (type_id = NULL for RiC-native)
            DB::table('relation')->insert([
                'id' => $id,
                'subject_id' => $subjectId,
                'object_id' => $objectId,
                'type_id' => null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'source_culture' => $this->culture,
            ]);

            // Create RiC relation metadata
            DB::table('ric_relation_meta')->insert([
                'relation_id' => $id,
                'rico_predicate' => $metadata['predicate'] ?? 'rico:isRelatedTo',
                'inverse_predicate' => $metadata['inverse'] ?? 'rico:isRelatedTo',
                'domain_class' => $metadata['domain'] ?? null,
                'range_class' => $metadata['range'] ?? null,
                'dropdown_code' => $relTypeCode,
                'certainty' => $data['certainty'] ?? null,
                'evidence' => $data['evidence'] ?? null,
            ]);

            // If symmetric, create inverse relation
            if (!empty($metadata['symmetric'])) {
                $invId = $this->insertObjectRecord('QubitRelation');

                DB::table('relation')->insert([
                    'id' => $invId,
                    'subject_id' => $objectId,
                    'object_id' => $subjectId,
                    'type_id' => null,
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                    'source_culture' => $this->culture,
                ]);

                DB::table('ric_relation_meta')->insert([
                    'relation_id' => $invId,
                    'rico_predicate' => $metadata['inverse'] ?? $metadata['predicate'] ?? 'rico:isRelatedTo',
                    'inverse_predicate' => $metadata['predicate'] ?? 'rico:isRelatedTo',
                    'domain_class' => $metadata['range'] ?? null,
                    'range_class' => $metadata['domain'] ?? null,
                    'dropdown_code' => $relTypeCode,
                    'certainty' => $data['certainty'] ?? null,
                    'evidence' => $data['evidence'] ?? null,
                ]);
            }

            return $id;
        });

        $this->dispatchSave('relation', $id, $relTypeCode);
        return $id;
    }

    /**
     * Delete a RiC relation.
     */
    public function deleteRelation(int $relationId): void
    {
        DB::transaction(function () use ($relationId) {
            DB::table('ric_relation_meta')->where('relation_id', $relationId)->delete();
            DB::table('relation')->where('id', $relationId)->delete();
            DB::table('object')->where('id', $relationId)->delete();
        });

        // Relations are leaves in the graph - no further cascade.
        $this->dispatchDelete('relation', $relationId);
    }

    /**
     * Update an existing RiC relation. Supports editing the relation-type
     * (which updates both the ric_relation_meta predicate + dropdown_code),
     * date range, certainty, and evidence.
     */
    public function updateRelation(int $relationId, array $data): void
    {
        DB::transaction(function () use ($relationId, $data) {
            // Relation row - subject/object stay fixed; only dates are mutable here.
            $relationFields = array_intersect_key(
                ['start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null],
                array_flip(['start_date', 'end_date'])
            );
            if ($relationFields) {
                DB::table('relation')->where('id', $relationId)->update($relationFields);
            }

            // Meta row - certainty + evidence always, plus predicate if relation_type changed.
            $metaFields = [
                'certainty' => $data['certainty'] ?? null,
                'evidence' => $data['evidence'] ?? null,
            ];
            if (!empty($data['relation_type'])) {
                $relType = DB::table('ahg_dropdown')
                    ->where('taxonomy', 'ric_relation_type')
                    ->where('code', $data['relation_type'])
                    ->where('is_active', 1)
                    ->first();
                if ($relType) {
                    $metadata = $relType->metadata ? json_decode($relType->metadata, true) : [];
                    $metaFields['dropdown_code'] = $data['relation_type'];
                    $metaFields['rico_predicate'] = $metadata['predicate'] ?? 'rico:isRelatedTo';
                    $metaFields['inverse_predicate'] = $metadata['inverse'] ?? $metaFields['rico_predicate'];
                    $metaFields['domain_class'] = $metadata['domain'] ?? null;
                    $metaFields['range_class'] = $metadata['range'] ?? null;
                }
            }
            DB::table('ric_relation_meta')->where('relation_id', $relationId)->update($metaFields);

            $this->touchObject($relationId);
        });

        $this->dispatchSave('relation', $relationId, $data['relation_type'] ?? null);
    }

    /**
     * Get all RiC relations for an entity (both as subject and object).
     */
    public function getRelationsForEntity(int $entityId): Collection
    {
        $outgoing = DB::table('relation')
            ->leftJoin('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'relation.type_id', $this->culture))
            ->where('relation.subject_id', $entityId)
            ->select([
                'relation.id',
                'relation.subject_id',
                'relation.object_id as target_id',
                'relation.type_id',
                'relation.start_date',
                'relation.end_date',
                DB::raw("'outgoing' as direction"),
                'ric_relation_meta.rico_predicate',
                'ric_relation_meta.dropdown_code',
                'ric_relation_meta.certainty',
                I18nFallback::col('term_i18n', 'name', 'legacy_type_name'),
            ])
            ->get();

        $incoming = DB::table('relation')
            ->leftJoin('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'relation.type_id', $this->culture))
            ->where('relation.object_id', $entityId)
            ->select([
                'relation.id',
                'relation.object_id as subject_id',
                'relation.subject_id as target_id',
                'relation.type_id',
                'relation.start_date',
                'relation.end_date',
                DB::raw("'incoming' as direction"),
                'ric_relation_meta.inverse_predicate as rico_predicate',
                'ric_relation_meta.dropdown_code',
                'ric_relation_meta.certainty',
                I18nFallback::col('term_i18n', 'name', 'legacy_type_name'),
            ])
            ->get();

        // Resolve target entity names
        $relations = $outgoing->merge($incoming);
        foreach ($relations as $rel) {
            $rel->target_name = $this->resolveEntityName($rel->target_id);
            $rel->target_type = $this->resolveEntityType($rel->target_id);
            $rel->relation_label = $this->resolveRelationLabel($rel);
        }

        return $relations;
    }

    /**
     * Get all RiC entities linked to a specific record (for the record-level panel).
     */
    public function getEntitiesForRecord(int $recordId): array
    {
        // Get all entity IDs linked to this record via relations (as subject or object)
        $relatedIds = DB::table('relation')
            ->where('relation.subject_id', $recordId)
            ->orWhere('relation.object_id', $recordId)
            ->get()
            ->map(function ($r) use ($recordId) {
                return $r->subject_id == $recordId ? $r->object_id : $r->subject_id;
            })
            ->unique()
            ->values()
            ->toArray();

        // Activities linked via relation
        $activities = collect();
        if (!empty($relatedIds)) {
            $activities = DB::table('ric_activity')
                ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n', 'ric_activity.id', $this->culture))
                ->leftJoin('slug', 'ric_activity.id', '=', 'slug.object_id')
                ->whereIn('ric_activity.id', $relatedIds)
                ->select([
                    'ric_activity.id', 'ric_activity.type_id', 'ric_activity.start_date', 'ric_activity.end_date',
                    I18nFallback::col('ric_activity_i18n', 'name', 'name'), I18nFallback::col('ric_activity_i18n', 'description', 'description'), I18nFallback::col('ric_activity_i18n', 'date_display', 'date_display'),
                    'slug.slug',
                ])
                ->get();
            ActivityPerformers::describe($activities, $recordId, $this->culture);
        }

        // Instantiations: linked via record_id OR via relation
        $instantiations = DB::table('ric_instantiation')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n', 'ric_instantiation.id', $this->culture))
            ->leftJoin('slug', 'ric_instantiation.id', '=', 'slug.object_id')
            ->where(function ($q) use ($recordId, $relatedIds) {
                $q->where('ric_instantiation.record_id', $recordId);
                if (!empty($relatedIds)) {
                    $q->orWhereIn('ric_instantiation.id', $relatedIds);
                }
            })
            ->select([
                'ric_instantiation.id', 'ric_instantiation.carrier_type', 'ric_instantiation.mime_type',
                'ric_instantiation.extent_value', 'ric_instantiation.extent_unit',
                I18nFallback::col('ric_instantiation_i18n', 'title', 'title'), I18nFallback::col('ric_instantiation_i18n', 'description', 'description'),
                'slug.slug',
            ])
            ->distinct()
            ->get();

        // Places linked via relation
        $places = collect();
        if (!empty($relatedIds)) {
            $places = DB::table('ric_place')
                ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n', 'ric_place.id', $this->culture))
                ->leftJoin('slug', 'ric_place.id', '=', 'slug.object_id')
                ->whereIn('ric_place.id', $relatedIds)
                ->select([
                    'ric_place.id', 'ric_place.type_id', 'ric_place.latitude', 'ric_place.longitude',
                    I18nFallback::col('ric_place_i18n', 'name', 'name'), I18nFallback::col('ric_place_i18n', 'description', 'description'),
                    'slug.slug',
                ])
                ->get();
        }

        // Rules linked via relation
        $rules = collect();
        if (!empty($relatedIds)) {
            $rules = DB::table('ric_rule')
                ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n', 'ric_rule.id', $this->culture))
                ->leftJoin('slug', 'ric_rule.id', '=', 'slug.object_id')
                ->whereIn('ric_rule.id', $relatedIds)
                ->select([
                    'ric_rule.id', 'ric_rule.type_id', 'ric_rule.jurisdiction',
                    I18nFallback::col('ric_rule_i18n', 'title', 'title'), I18nFallback::col('ric_rule_i18n', 'description', 'description'),
                    'slug.slug',
                ])
                ->get();
        }

        return [
            'activities' => $activities,
            'instantiations' => $instantiations,
            'places' => $places,
            'rules' => $rules,
        ];
    }

    // ================================================================
    // HIERARCHY (isPartOf / hasPart)
    // ================================================================

    /**
     * Hierarchical relation codes (child→parent direction).
     */
    private const HIERARCHY_CODES = ['has_part', 'includes', 'is_child_of', 'is_superior_of'];

    /**
     * Get hierarchy info for an entity: parent, children, siblings.
     */
    public function getHierarchy(int $entityId): array
    {
        // Parent = where this entity is the object (target) of has_part/includes,
        //          OR where this entity is the subject of is_child_of
        $parent = null;
        $children = collect();

        // Find "parent has_part/includes this" relations (this entity is object)
        $parentRel = DB::table('relation')
            ->join('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
            ->where('relation.object_id', $entityId)
            ->whereIn('ric_relation_meta.dropdown_code', ['has_part', 'includes', 'is_superior_of'])
            ->select('relation.subject_id')
            ->first();

        if (!$parentRel) {
            // Also check "this is_child_of parent" (this entity is subject)
            $parentRel = DB::table('relation')
                ->join('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
                ->where('relation.subject_id', $entityId)
                ->where('ric_relation_meta.dropdown_code', 'is_child_of')
                ->select('relation.object_id as subject_id')
                ->first();
        }

        if ($parentRel) {
            $parentId = $parentRel->subject_id;
            $parent = (object) [
                'id' => $parentId,
                'name' => $this->resolveEntityName($parentId),
                'type' => $this->resolveEntityType($parentId),
                'slug' => DB::table('slug')->where('object_id', $parentId)->value('slug'),
            ];
        }

        // Children = where this entity is the subject of has_part/includes,
        //            OR where this entity is the object of is_child_of
        $childIds = DB::table('relation')
            ->join('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
            ->where('relation.subject_id', $entityId)
            ->whereIn('ric_relation_meta.dropdown_code', ['has_part', 'includes', 'is_superior_of'])
            ->pluck('relation.object_id')
            ->merge(
                DB::table('relation')
                    ->join('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
                    ->where('relation.object_id', $entityId)
                    ->where('ric_relation_meta.dropdown_code', 'is_child_of')
                    ->pluck('relation.subject_id')
            )
            ->unique();

        foreach ($childIds as $childId) {
            $children->push((object) [
                'id' => $childId,
                'name' => $this->resolveEntityName($childId),
                'type' => $this->resolveEntityType($childId),
                'slug' => DB::table('slug')->where('object_id', $childId)->value('slug'),
            ]);
        }

        // Siblings = other children of the same parent
        $siblings = collect();
        if ($parent) {
            $siblingIds = DB::table('relation')
                ->join('ric_relation_meta', 'relation.id', '=', 'ric_relation_meta.relation_id')
                ->where('relation.subject_id', $parent->id)
                ->whereIn('ric_relation_meta.dropdown_code', ['has_part', 'includes', 'is_superior_of'])
                ->where('relation.object_id', '!=', $entityId)
                ->pluck('relation.object_id');

            foreach ($siblingIds as $sibId) {
                $siblings->push((object) [
                    'id' => $sibId,
                    'name' => $this->resolveEntityName($sibId),
                    'type' => $this->resolveEntityType($sibId),
                    'slug' => DB::table('slug')->where('object_id', $sibId)->value('slug'),
                ]);
            }
        }

        return [
            'parent' => $parent,
            'children' => $children,
            'siblings' => $siblings,
        ];
    }

    // ================================================================
    // AUTOCOMPLETE (search across all entity types)
    // ================================================================

    public function autocompleteEntities(string $query, ?string $typeFilter = null, int $limit = 20): Collection
    {
        $results = collect();
        $q = '%' . $query . '%';

        $types = $typeFilter ? explode(',', $typeFilter) : ['place', 'rule', 'activity', 'instantiation', 'actor', 'io', 'repository', 'digital_object'];

        if (in_array('place', $types)) {
            $results = $results->merge(
                DB::table('ric_place')
                    ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n', 'ric_place.id', $this->culture, required: true))
                    ->where(I18nFallback::col('ric_place_i18n', 'name'), 'like', $q)
                    ->select(['ric_place.id', I18nFallback::col('ric_place_i18n', 'name', 'label'), DB::raw("'Place' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('rule', $types)) {
            $results = $results->merge(
                DB::table('ric_rule')
                    ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n', 'ric_rule.id', $this->culture, required: true))
                    ->where(I18nFallback::col('ric_rule_i18n', 'title'), 'like', $q)
                    ->select(['ric_rule.id', I18nFallback::col('ric_rule_i18n', 'title', 'label'), DB::raw("'Rule' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('activity', $types)) {
            $results = $results->merge(
                DB::table('ric_activity')
                    ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n', 'ric_activity.id', $this->culture, required: true))
                    ->where(I18nFallback::col('ric_activity_i18n', 'name'), 'like', $q)
                    ->select(['ric_activity.id', I18nFallback::col('ric_activity_i18n', 'name', 'label'), DB::raw("'Activity' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('instantiation', $types)) {
            $results = $results->merge(
                DB::table('ric_instantiation')
                    ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n', 'ric_instantiation.id', $this->culture, required: true))
                    ->where(I18nFallback::col('ric_instantiation_i18n', 'title'), 'like', $q)
                    ->select(['ric_instantiation.id', I18nFallback::col('ric_instantiation_i18n', 'title', 'label'), DB::raw("'Instantiation' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('actor', $types)) {
            $actorQuery = DB::table('actor')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
                ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), 'like', $q);
            // Guests must not see draft / embargoed authority records.
            \AhgCore\Services\AclService::addActorVisibilityCriteria($actorQuery, 'actor.id');
            $results = $results->merge(
                $actorQuery
                    ->select(['actor.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'label'), DB::raw("'Agent' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('io', $types)) {
            $ioQuery = DB::table('information_object')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $this->culture))
                ->where(I18nFallback::col('information_object_i18n', 'title'), 'like', $q)
                ->where('information_object.id', '!=', 1); // skip root
            // Guests must not see draft (unpublished) descriptions.
            \AhgCore\Services\AclService::addFilterDraftsCriteria($ioQuery, 'information_object.id');
            // Nor, for anyone who is not staff, records the shared gate withholds.
            if (! \AhgRic\Support\RicDisclosure::seesAll()) {
                $gate = app(\AhgCore\Services\DisclosureGate::class);
                $gate->wherePublished($ioQuery, 'information_object');
                $gate->excludeRestricted($ioQuery, 'information_object.id');
            }
            $results = $results->merge(
                $ioQuery
                    ->select(['information_object.id', I18nFallback::col('information_object_i18n', 'title', 'label'), DB::raw("'Record' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        if (in_array('digital_object', $types)) {
            $results = $results->merge(
                DB::table('digital_object')
                    ->where('digital_object.name', 'like', $q)
                    ->whereNull('digital_object.parent_id') // master file, not derivatives
                    // File names of records the visitor may not see stay hidden too.
                    ->when(! \AhgRic\Support\RicDisclosure::seesAll(), function ($dq) {
                        $gate = app(\AhgCore\Services\DisclosureGate::class);
                        $dq->join('information_object as dio', 'dio.id', '=', 'digital_object.object_id');
                        $gate->wherePublished($dq, 'dio');
                        $gate->excludeRestricted($dq, 'dio.id');
                    })
                    ->select(['digital_object.id', 'digital_object.name as label', DB::raw("'DigitalObject' as type")])
                    ->limit($limit)
                    ->get()
            );
        }

        return $results->take($limit);
    }

    // ================================================================
    // DROPDOWN HELPERS
    // ================================================================

    /**
     * Get dropdown choices for a given taxonomy.
     */
    public function getDropdownChoices(string $taxonomy): Collection
    {
        return DB::table('ahg_dropdown')
            ->where('taxonomy', $taxonomy)
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->select(['code', 'label', 'color', 'icon', 'is_default', 'metadata'])
            ->get();
    }

    /**
     * Get relation types, optionally filtered by domain/range.
     */
    public function getRelationTypes(?string $domain = null, ?string $range = null): Collection
    {
        $query = DB::table('ahg_dropdown')
            ->where('taxonomy', 'ric_relation_type')
            ->where('is_active', 1)
            ->orderBy('sort_order');

        $types = $query->get();

        if ($domain || $range) {
            $types = $types->filter(function ($type) use ($domain, $range) {
                $meta = json_decode($type->metadata ?? '{}', true);
                $domainMatch = !$domain || ($meta['domain'] ?? '*') === '*' || ($meta['domain'] ?? '') === $domain;
                $rangeMatch = !$range || ($meta['range'] ?? '*') === '*' || ($meta['range'] ?? '') === $range;
                return $domainMatch && $rangeMatch;
            });
        }

        return $types->values();
    }

    // ================================================================
    // AGENT (actor) - rico:Agent / rico:Person / rico:CorporateBody / rico:Family
    // ================================================================

    /**
     * Create an Agent. Expected $data keys:
     *   name (required)            → actor_i18n.authorized_form_of_name
     *   entity_type_id (optional)  → actor.entity_type_id (term id - Person/CB/Family)
     *   description_identifier     → actor.description_identifier
     *   source_standard            → actor.source_standard (default: "ISAAR-CPF")
     *   corporate_body_identifiers
     *   parent_id                  → actor.parent_id (for hierarchy)
     *   dates_of_existence, history, places, legal_status, functions,
     *   mandates, general_context, sources, revision_history   → actor_i18n.*
     */
    public function createAgent(array $data): int
    {
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Agent requires a "name" field.');
        }
        return DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('QubitActor');
            $this->insertSlug($id, $data['name']);

            DB::table('actor')->insert([
                'id' => $id,
                'entity_type_id' => $data['entity_type_id'] ?? null,
                'description_status_id' => $data['description_status_id'] ?? null,
                'description_detail_id' => $data['description_detail_id'] ?? null,
                'description_identifier' => $data['description_identifier'] ?? null,
                'source_standard' => $data['source_standard'] ?? 'ISAAR-CPF',
                'corporate_body_identifiers' => $data['corporate_body_identifiers'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('actor_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'authorized_form_of_name' => $data['name'],
                'dates_of_existence' => $data['dates_of_existence'] ?? null,
                'history' => $data['history'] ?? null,
                'places' => $data['places'] ?? null,
                'legal_status' => $data['legal_status'] ?? null,
                'functions' => $data['functions'] ?? null,
                'mandates' => $data['mandates'] ?? null,
                'internal_structures' => $data['internal_structures'] ?? null,
                'general_context' => $data['general_context'] ?? null,
                'institution_responsible_identifier' => $data['institution_responsible_identifier'] ?? null,
                'rules' => $data['rules'] ?? null,
                'sources' => $data['sources'] ?? null,
                'revision_history' => $data['revision_history'] ?? null,
            ]);

            return $id;
        });
    }

    public function updateAgent(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('actor', $id, $data, [
                'entity_type_id', 'description_status_id', 'description_detail_id',
                'description_identifier', 'source_standard', 'corporate_body_identifiers',
                'parent_id',
            ]);

            // i18n - remap "name" → authorized_form_of_name for caller convenience
            $i18nData = $data;
            if (isset($data['name']) && !isset($data['authorized_form_of_name'])) {
                $i18nData['authorized_form_of_name'] = $data['name'];
            }
            $this->upsertI18n('actor_i18n', $id, $i18nData, [
                'authorized_form_of_name', 'dates_of_existence', 'history', 'places',
                'legal_status', 'functions', 'mandates', 'internal_structures',
                'general_context', 'institution_responsible_identifier', 'rules',
                'sources', 'revision_history',
            ]);

            $this->touchObject($id);
        });
    }

    public function deleteAgent(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('actor_i18n')->where('id', $id)->delete();
            DB::table('actor')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            // Incoming relations referencing this agent - let the caller clean up
            // or cascade via FK. The object row is the canonical "gone" marker.
            DB::table('object')->where('id', $id)->delete();
        });
    }

    // ================================================================
    // RECORD (information_object) - rico:Record / rico:RecordSet
    // ================================================================

    /**
     * Create an information_object (archival description). Expected $data:
     *   title (required)           → information_object_i18n.title
     *   identifier                 → information_object.identifier
     *   level_of_description_id    → information_object.level_of_description_id (term id)
     *   repository_id              → information_object.repository_id
     *   parent_id                  → information_object.parent_id (hierarchy)
     *   description_status_id, description_detail_id, source_standard (default "ISAD(G)")
     *   scope_and_content, extent_and_medium, archival_history, acquisition,
     *   arrangement, access_conditions, physical_characteristics, etc.
     *                              → information_object_i18n.*
     *
     * MPTT note: lft/rgt are set to (max+1, max+2) as a safe append. A proper
     * nested-set insert requires shifting the subtree; call `php artisan
     * ahg:rebuild-nested-set` (or AtoM's equivalent) after bulk imports.
     */
    public function createRecord(array $data): int
    {
        if (empty($data['title'])) {
            throw new \InvalidArgumentException('Record requires a "title" field.');
        }
        return DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('QubitInformationObject');
            $this->insertSlug($id, $data['title']);

            // Nested-set: naive append. Safe because lft/rgt are scoped within
            // the whole tree; collision risk is zero for new leaves.
            $maxRgt = (int) (DB::table('information_object')->max('rgt') ?? 0);

            // Sector identifier auto-generation (#89). RiC Record creates
            // bypass InformationObjectService::create, so the IO wire-up
            // doesn't fire here. Honour the same auto-id contract:
            // operator-supplied wins; ::next('record') tries sector-specific
            // (won't exist for 'record'), falls through to the global mask.
            $resolvedIdentifier = $data['identifier'] ?? null;
            if (empty($resolvedIdentifier)) {
                $generated = \AhgCore\Services\SectorIdentifierService::next('record');
                if ($generated !== null) $resolvedIdentifier = $generated;
            }

            DB::table('information_object')->insert([
                'id' => $id,
                'identifier' => $resolvedIdentifier,
                'level_of_description_id' => $data['level_of_description_id'] ?? null,
                'collection_type_id' => $data['collection_type_id'] ?? null,
                'repository_id' => $data['repository_id'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'description_status_id' => $data['description_status_id'] ?? null,
                'description_detail_id' => $data['description_detail_id'] ?? null,
                'description_identifier' => $data['description_identifier'] ?? null,
                'source_standard' => $data['source_standard'] ?? 'ISAD(G)',
                'display_standard_id' => $data['display_standard_id'] ?? null,
                'lft' => $maxRgt + 1,
                'rgt' => $maxRgt + 2,
                'source_culture' => $this->culture,
            ]);

            // #1461/#1462 - publication status + closure node. Without these a
            // RiC record is invisible to guests, matched by no
            // publication-status filter, and skipped by descendant walks.
            \AhgCore\Services\RecordCreationService::finalizeInformationObject(
                (int) $id,
                isset($data['parent_id']) ? (int) $data['parent_id'] : null,
                isset($data['publication_status_id']) ? (int) $data['publication_status_id'] : null
            );

            DB::table('information_object_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'title' => $data['title'],
                'alternate_title' => $data['alternate_title'] ?? null,
                'edition' => $data['edition'] ?? null,
                'extent_and_medium' => $data['extent_and_medium'] ?? null,
                'archival_history' => $data['archival_history'] ?? null,
                'acquisition' => $data['acquisition'] ?? null,
                'scope_and_content' => $data['scope_and_content'] ?? null,
                'appraisal' => $data['appraisal'] ?? null,
                'accruals' => $data['accruals'] ?? null,
                'arrangement' => $data['arrangement'] ?? null,
                'access_conditions' => $data['access_conditions'] ?? null,
                'reproduction_conditions' => $data['reproduction_conditions'] ?? null,
                'physical_characteristics' => $data['physical_characteristics'] ?? null,
                'finding_aids' => $data['finding_aids'] ?? null,
                'location_of_originals' => $data['location_of_originals'] ?? null,
                'location_of_copies' => $data['location_of_copies'] ?? null,
                'related_units_of_description' => $data['related_units_of_description'] ?? null,
                'institution_responsible_identifier' => $data['institution_responsible_identifier'] ?? null,
                'rules' => $data['rules'] ?? null,
                'sources' => $data['sources'] ?? null,
                'revision_history' => $data['revision_history'] ?? null,
            ]);

            return $id;
        });
    }

    public function updateRecord(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('information_object', $id, $data, [
                'identifier', 'level_of_description_id', 'collection_type_id',
                'repository_id', 'parent_id', 'description_status_id',
                'description_detail_id', 'description_identifier', 'source_standard',
                'display_standard_id',
            ]);

            $this->upsertI18n('information_object_i18n', $id, $data, [
                'title', 'alternate_title', 'edition', 'extent_and_medium',
                'archival_history', 'acquisition', 'scope_and_content', 'appraisal',
                'accruals', 'arrangement', 'access_conditions', 'reproduction_conditions',
                'physical_characteristics', 'finding_aids', 'location_of_originals',
                'location_of_copies', 'related_units_of_description',
                'institution_responsible_identifier', 'rules', 'sources', 'revision_history',
            ]);

            $this->touchObject($id);
        });
    }

    public function deleteRecord(int $id): void
    {
        DB::transaction(function () use ($id) {
            // Prevent orphaning descendants - refuse if this node has children.
            $hasChildren = DB::table('information_object')->where('parent_id', $id)->exists();
            if ($hasChildren) {
                throw new \RuntimeException("Cannot delete record {$id}: it has descendants. Delete or re-parent them first.");
            }
            DB::table('information_object_i18n')->where('id', $id)->delete();
            DB::table('information_object')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });
    }

    // ================================================================
    // REPOSITORY (ISDIAH) - rico:CorporateBody with repository extension
    // ================================================================

    /**
     * Create a Repository. Shape mirrors Agent (Repository extends Actor in
     * the class hierarchy) plus the repository-specific ISDIAH fields.
     * Required: name.
     */
    public function createRepository(array $data): int
    {
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Repository requires a "name" field.');
        }
        return DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('QubitRepository');
            $this->insertSlug($id, $data['name']);

            // Parent actor row (repository extends actor).
            DB::table('actor')->insert([
                'id' => $id,
                'entity_type_id' => $data['entity_type_id'] ?? null,
                'description_status_id' => $data['description_status_id'] ?? null,
                'description_detail_id' => $data['description_detail_id'] ?? null,
                'description_identifier' => $data['description_identifier'] ?? null,
                'source_standard' => $data['source_standard'] ?? 'ISDIAH',
                'corporate_body_identifiers' => $data['corporate_body_identifiers'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('actor_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'authorized_form_of_name' => $data['name'],
                'dates_of_existence' => $data['dates_of_existence'] ?? null,
                'history' => $data['history'] ?? null,
                'places' => $data['places'] ?? null,
                'legal_status' => $data['legal_status'] ?? null,
                'functions' => $data['functions'] ?? null,
                'mandates' => $data['mandates'] ?? null,
                'general_context' => $data['general_context'] ?? null,
                'institution_responsible_identifier' => $data['institution_responsible_identifier'] ?? null,
                'sources' => $data['sources'] ?? null,
            ]);

            DB::table('repository')->insert([
                'id' => $id,
                'identifier' => $data['identifier'] ?? null,
                'desc_status_id' => $data['desc_status_id'] ?? null,
                'desc_detail_id' => $data['desc_detail_id'] ?? null,
                'desc_identifier' => $data['desc_identifier'] ?? null,
                'upload_limit' => $data['upload_limit'] ?? null,
                'source_culture' => $this->culture,
            ]);

            DB::table('repository_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'geocultural_context' => $data['geocultural_context'] ?? null,
                'collecting_policies' => $data['collecting_policies'] ?? null,
                'buildings' => $data['buildings'] ?? null,
                'holdings' => $data['holdings'] ?? null,
                'finding_aids' => $data['finding_aids'] ?? null,
                'opening_times' => $data['opening_times'] ?? null,
                'access_conditions' => $data['access_conditions'] ?? null,
                'disabled_access' => $data['disabled_access'] ?? null,
                'research_services' => $data['research_services'] ?? null,
                'reproduction_services' => $data['reproduction_services'] ?? null,
                'public_facilities' => $data['public_facilities'] ?? null,
                'desc_institution_identifier' => $data['desc_institution_identifier'] ?? null,
                'desc_rules' => $data['desc_rules'] ?? null,
                'desc_sources' => $data['desc_sources'] ?? null,
                'desc_revision_history' => $data['desc_revision_history'] ?? null,
            ]);

            return $id;
        });
    }

    public function updateRepository(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            // Actor layer
            $this->updateEntityFields('actor', $id, $data, [
                'entity_type_id', 'description_status_id', 'description_detail_id',
                'description_identifier', 'source_standard', 'corporate_body_identifiers', 'parent_id',
            ]);
            $i18nData = $data;
            if (isset($data['name']) && !isset($data['authorized_form_of_name'])) {
                $i18nData['authorized_form_of_name'] = $data['name'];
            }
            $this->upsertI18n('actor_i18n', $id, $i18nData, [
                'authorized_form_of_name', 'dates_of_existence', 'history', 'places',
                'legal_status', 'functions', 'mandates', 'general_context',
                'institution_responsible_identifier', 'sources',
            ]);

            // Repository layer
            $this->updateEntityFields('repository', $id, $data, [
                'identifier', 'desc_status_id', 'desc_detail_id', 'desc_identifier', 'upload_limit',
            ]);
            $this->upsertI18n('repository_i18n', $id, $data, [
                'geocultural_context', 'collecting_policies', 'buildings', 'holdings',
                'finding_aids', 'opening_times', 'access_conditions', 'disabled_access',
                'research_services', 'reproduction_services', 'public_facilities',
                'desc_institution_identifier', 'desc_rules', 'desc_sources', 'desc_revision_history',
            ]);

            $this->touchObject($id);
        });
    }

    public function deleteRepository(int $id): void
    {
        DB::transaction(function () use ($id) {
            // Guard: can't delete a repository that owns information_objects.
            $hasRecords = DB::table('information_object')->where('repository_id', $id)->exists();
            if ($hasRecords) {
                throw new \RuntimeException("Cannot delete repository {$id}: it still owns information objects. Re-assign them first.");
            }
            DB::table('repository_i18n')->where('id', $id)->delete();
            DB::table('repository')->where('id', $id)->delete();
            DB::table('actor_i18n')->where('id', $id)->delete();
            DB::table('actor')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });
    }

    // ================================================================
    // FUNCTION (ISDF) - openricx:Function
    // ================================================================

    public function createFunction(array $data): int
    {
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Function requires a "name" field.');
        }
        return DB::transaction(function () use ($data) {
            $id = $this->insertObjectRecord('QubitFunction');
            $this->insertSlug($id, $data['name']);

            DB::table('function_object')->insert([
                'id' => $id,
                'type_id' => $data['type_id'] ?? null,
                'description_status_id' => $data['description_status_id'] ?? null,
                'description_detail_id' => $data['description_detail_id'] ?? null,
                'description_identifier' => $data['description_identifier'] ?? null,
                'source_standard' => $data['source_standard'] ?? 'ISDF',
                'source_culture' => $this->culture,
            ]);

            DB::table('function_object_i18n')->insert([
                'id' => $id,
                'culture' => $this->culture,
                'authorized_form_of_name' => $data['name'],
                'classification' => $data['classification'] ?? null,
                'dates' => $data['dates'] ?? null,
                'description' => $data['description'] ?? null,
                'history' => $data['history'] ?? null,
                'legislation' => $data['legislation'] ?? null,
                'institution_identifier' => $data['institution_identifier'] ?? null,
                'sources' => $data['sources'] ?? null,
                'rules' => $data['rules'] ?? null,
                'revision_history' => $data['revision_history'] ?? null,
            ]);

            return $id;
        });
    }

    public function updateFunction(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $this->updateEntityFields('function_object', $id, $data, [
                'type_id', 'description_status_id', 'description_detail_id',
                'description_identifier', 'source_standard',
            ]);

            $i18nData = $data;
            if (isset($data['name']) && !isset($data['authorized_form_of_name'])) {
                $i18nData['authorized_form_of_name'] = $data['name'];
            }
            $this->upsertI18n('function_object_i18n', $id, $i18nData, [
                'authorized_form_of_name', 'classification', 'dates', 'description',
                'history', 'legislation', 'institution_identifier', 'sources',
                'rules', 'revision_history',
            ]);

            $this->touchObject($id);
        });
    }

    public function deleteFunction(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('function_object_i18n')->where('id', $id)->delete();
            DB::table('function_object')->where('id', $id)->delete();
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });
    }

    // ================================================================
    // SHARED PRIVATE METHODS
    // ================================================================

    protected function insertObjectRecord(string $className): int
    {
        return DB::table('object')->insertGetId([
            'class_name' => $className,
            'created_at' => now(),
            'updated_at' => now(),
            'serial_number' => 0,
        ]);
    }

    protected function insertSlug(int $id, string $name): void
    {
        // slug.slug is VARCHAR(255): keep room for a "-N" suffix. A long name
        // (noisy place terms on a migrated catalogue, 30 December 2026) made the
        // insert fail and stopped the whole migration.
        $baseSlug = rtrim(substr(Str::slug($name), 0, 240), '-') ?: 'untitled';
        $slug = $baseSlug;
        $counter = 1;
        while (DB::table('slug')->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        DB::table('slug')->insert([
            'object_id' => $id,
            'slug' => $slug,
        ]);
    }

    protected function updateEntityFields(string $table, int $id, array $data, array $fields): void
    {
        $update = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (!empty($update)) {
            DB::table($table)->where('id', $id)->update($update);
        }
    }

    protected function upsertI18n(string $table, int $id, array $data, array $fields): void
    {
        $i18nData = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $i18nData[$field] = $data[$field];
            }
        }
        if (empty($i18nData)) {
            return;
        }

        $exists = DB::table($table)
            ->where('id', $id)
            ->where('culture', $this->culture)
            ->exists();

        if ($exists) {
            DB::table($table)->where('id', $id)->where('culture', $this->culture)->update($i18nData);
        } else {
            DB::table($table)->insert(array_merge(['id' => $id, 'culture' => $this->culture], $i18nData));
        }
    }

    protected function touchObject(int $id): void
    {
        DB::table('object')->where('id', $id)->update([
            'updated_at' => now(),
            'serial_number' => DB::raw('serial_number + 1'),
        ]);
    }

    protected function browseEntities(string $table, string $i18nTable, string $nameColumn, string $className, array $params): object
    {
        $page = (int) ($params['page'] ?? 1);
        $perPage = (int) ($params['per_page'] ?? 30);
        // Whitelist the sort column + direction (both come from the browse*
        // request). The column is interpolated into orderBy() below, so an
        // unknown value would throw and 500 the browse page; coerce to the
        // name column (routed to the i18n table) or the entity id, and coerce
        // the direction to asc|desc, with safe defaults.
        $rawSort = $params['sort'] ?? $nameColumn;
        $sort = in_array($rawSort, [$nameColumn, 'id'], true) ? $rawSort : $nameColumn;
        $direction = strtolower((string) ($params['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $search = $params['search'] ?? null;

        $query = DB::table($table)
            ->join('object', "$table.id", '=', 'object.id')
            ->join('slug', "$table.id", '=', 'slug.object_id')
            ->leftJoin($i18nTable, function ($j) use ($table, $i18nTable) {
                $j->on("$table.id", '=', "$i18nTable.id")
                    ->where("$i18nTable.culture", '=', $this->culture);
            })
            ->where('object.class_name', $className);

        if ($search) {
            $query->where("$i18nTable.$nameColumn", 'like', "%{$search}%");
        }

        $total = $query->count();

        $items = $query
            ->orderBy($sort === $nameColumn ? "$i18nTable.$nameColumn" : "$table.$sort", $direction)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->select([
                "$table.*",
                "$i18nTable.$nameColumn",
                'object.created_at', 'object.updated_at',
                'slug.slug',
            ])
            ->get();

        return (object) [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    public function resolveEntityName(int $id): string
    {
        $className = DB::table('object')->where('id', $id)->value('class_name');

        // Check based on class_name for efficiency
        switch ($className) {
            case 'RicPlace':
                $row = DB::table('ric_place_i18n')->where('id', $id)->where('culture', $this->culture)->first();
                if ($row && $row->name) return $row->name;
                if ($row && $row->description) return \Illuminate\Support\Str::limit($row->description, 60);
                return 'Place #' . $id;

            case 'RicRule':
                $row = DB::table('ric_rule_i18n')->where('id', $id)->where('culture', $this->culture)->first();
                if ($row && $row->title) return $row->title;
                if ($row && $row->description) return \Illuminate\Support\Str::limit($row->description, 60);
                $type = DB::table('ric_rule')->where('id', $id)->value('type_id');
                return ($type ? ucfirst($type) : 'Rule') . ' #' . $id;

            case 'RicActivity':
                $row = DB::table('ric_activity_i18n')->where('id', $id)->where('culture', $this->culture)->first();
                if ($row && $row->name) return $row->name;
                if ($row && $row->date_display) {
                    $type = DB::table('ric_activity')->where('id', $id)->value('type_id');
                    return ucfirst($type ?? 'Activity') . ' (' . $row->date_display . ')';
                }
                if ($row && $row->description) return \Illuminate\Support\Str::limit($row->description, 60);
                $type = DB::table('ric_activity')->where('id', $id)->value('type_id');
                return ucfirst($type ?? 'Activity') . ' #' . $id;

            case 'RicInstantiation':
                $row = DB::table('ric_instantiation_i18n')->where('id', $id)->where('culture', $this->culture)->first();
                if ($row && $row->title) return $row->title;
                $mime = DB::table('ric_instantiation')->where('id', $id)->value('mime_type');
                if ($mime) return 'Instantiation (' . $mime . ')';
                return 'Instantiation #' . $id;

            case 'QubitInformationObject':
                $name = DB::table('information_object_i18n')->where('id', $id)->where('culture', $this->culture)->value('title');
                if ($name) return $name;
                return 'Record #' . $id;

            case 'QubitActor':
                $name = DB::table('actor_i18n')->where('id', $id)->where('culture', $this->culture)->value('authorized_form_of_name');
                if ($name) return $name;
                return 'Agent #' . $id;

            case 'QubitRepository':
                $name = DB::table('actor_i18n')->where('id', $id)->where('culture', $this->culture)->value('authorized_form_of_name');
                if ($name) return $name;
                return 'Repository #' . $id;

            case 'QubitTerm':
                $name = DB::table('term_i18n')->where('id', $id)->where('culture', $this->culture)->value('name');
                if ($name) return $name;
                return 'Term #' . $id;

            case 'QubitFunctionObject':
                $name = DB::table('function_object_i18n')->where('id', $id)->where('culture', $this->culture)->value('authorized_form_of_name');
                if ($name) return $name;
                return 'Function #' . $id;

            default:
                // Try all i18n tables as fallback
                $name = DB::table('information_object_i18n')->where('id', $id)->where('culture', $this->culture)->value('title');
                if ($name) return $name;
                $name = DB::table('actor_i18n')->where('id', $id)->where('culture', $this->culture)->value('authorized_form_of_name');
                if ($name) return $name;
                $name = DB::table('term_i18n')->where('id', $id)->where('culture', $this->culture)->value('name');
                if ($name) return $name;
                return ($className ?? 'Entity') . ' #' . $id;
        }
    }

    protected function resolveEntityType(int $id): string
    {
        $className = DB::table('object')->where('id', $id)->value('class_name');

        return match ($className) {
            'RicPlace' => 'Place',
            'RicRule' => 'Rule',
            'RicActivity' => 'Activity',
            'RicInstantiation' => 'Instantiation',
            'QubitActor' => 'Agent',
            'QubitInformationObject' => 'Record',
            'QubitRepository' => 'Repository',
            'QubitFunctionObject' => 'Function',
            'QubitTerm' => 'Term',
            default => $className ?? 'Unknown',
        };
    }

    protected function resolveRelationLabel(object $rel): string
    {
        if ($rel->dropdown_code) {
            $label = DB::table('ahg_dropdown')
                ->where('taxonomy', 'ric_relation_type')
                ->where('code', $rel->dropdown_code)
                ->value('label');
            if ($label) return $label;
        }

        if ($rel->rico_predicate) {
            return str_replace('rico:', '', $rel->rico_predicate);
        }

        if ($rel->legacy_type_name) {
            return $rel->legacy_type_name;
        }

        return 'Related';
    }
}
