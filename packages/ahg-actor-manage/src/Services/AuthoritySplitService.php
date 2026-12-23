<?php

/**
 * AuthoritySplitService - splits one authority record into two
 * (heratio#1816). A new authority record is made and the chosen other
 * names, relations to other authority records, and links to descriptions
 * (events and relations such as name access points) are moved to it. The
 * split is recorded in ahg_actor_merge (merge_type 'split') and the audit
 * log.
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

namespace AhgActorManage\Services;

use AhgCore\Support\AuditLog;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthoritySplitService
{
    /**
     * What can be moved from an authority record, grouped.
     *
     * @return array{names: array, relations: array, links: array}
     */
    public function parts(int $actorId): array
    {
        $culture = app()->getLocale();
        $names = DB::table('other_name')->where('other_name.object_id', $actorId)
            ->tap(fn ($q) => I18nFallback::join($q, 'other_name_i18n', 'other_name.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'other_name.type_id', $culture))
            ->orderBy('other_name.id')
            ->get(['other_name.id', I18nFallback::col('other_name_i18n', 'name', 'name'), I18nFallback::col('term_i18n', 'name', 'type')])->all();

        $rel = fn ($side, $other) => DB::table('relation as r')
            ->where("r.$side", $actorId)
            ->leftJoin('actor as oa', 'oa.id', '=', "r.$other")
            ->leftJoin('object as oo', 'oo.id', '=', "r.$other")
            ->leftJoin('slug as s', 's.object_id', '=', "r.$other")
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', "r.$other", $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', "r.$other", $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'r.type_id', $culture))
            ->get(['r.id', "r.$other as other_id", 'oa.id as other_actor', 'oo.class_name', 's.slug',
                DB::raw('COALESCE('.I18nFallback::sql('actor_i18n', 'authorized_form_of_name').', '.I18nFallback::sql('information_object_i18n', 'title').') AS label'),
                I18nFallback::col('term_i18n', 'name', 'type')]);
        $all = $rel('subject_id', 'object_id')->concat($rel('object_id', 'subject_id'))->sortBy('id');
        $relations = $all->filter(fn ($r) => $r->other_actor !== null)->values()->all();
        $relationLinks = $all->filter(fn ($r) => $r->other_actor === null)->map(fn ($r) => (object) [
            'key' => 'relation:'.$r->id, 'label' => $r->label, 'slug' => $r->slug, 'type' => $r->type, 'kind' => $r->class_name,
        ]);

        $events = DB::table('event as e')->where('e.actor_id', $actorId)
            ->leftJoin('object as oo', 'oo.id', '=', 'e.object_id')
            ->leftJoin('slug as s', 's.object_id', '=', 'e.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'e.object_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'e.type_id', $culture))
            ->orderBy('e.id')
            ->get(['e.id', 's.slug', 'oo.class_name', I18nFallback::col('information_object_i18n', 'title', 'label'), I18nFallback::col('term_i18n', 'name', 'type')])
            ->map(fn ($e) => (object) ['key' => 'event:'.$e->id, 'label' => $e->label, 'slug' => $e->slug, 'type' => $e->type, 'kind' => $e->class_name]);

        return ['names' => $names, 'relations' => $relations, 'links' => $events->concat($relationLinks)->values()->all()];
    }

    /**
     * Makes the new authority record and moves the chosen parts to it.
     *
     * @param  array{authorized_form_of_name: string, entity_type_id?: ?int, dates_of_existence?: ?string, notes?: ?string, names?: int[], relations?: int[], links?: string[]}  $data
     * @return int the new actor id
     */
    public function split(int $actorId, array $data, int $userId): int
    {
        $parts = $this->parts($actorId);
        $names = array_map('intval', $data['names'] ?? []);
        $relations = array_map('intval', $data['relations'] ?? []);
        $links = array_values(array_map('strval', $data['links'] ?? []));
        $ownNames = array_map(fn ($n) => (int) $n->id, $parts['names']);
        $ownRelations = array_map(fn ($r) => (int) $r->id, $parts['relations']);
        $ownLinks = array_map(fn ($l) => $l->key, $parts['links']);
        foreach (['names' => array_diff($names, $ownNames), 'relations' => array_diff($relations, $ownRelations), 'links' => array_diff($links, $ownLinks)] as $field => $stray) {
            if ($stray !== []) {
                throw ValidationException::withMessages([$field => __('Some chosen items do not belong to this authority record.')]);
            }
        }
        if ($names === [] && $relations === [] && $links === []) {
            throw ValidationException::withMessages(['names' => __('Choose at least one name, relation or link to move to the new record.')]);
        }

        return DB::transaction(function () use ($actorId, $data, $userId, $names, $relations, $links) {
            $source = DB::table('actor')->where('id', $actorId)->first();
            $newId = (new ActorService)->create([
                'authorized_form_of_name' => $data['authorized_form_of_name'],
                'entity_type_id' => $data['entity_type_id'] ?? $source->entity_type_id,
                'dates_of_existence' => $data['dates_of_existence'] ?? null,
                'description_status_id' => $source->description_status_id,
                'description_detail_id' => $source->description_detail_id,
                'source_standard' => $source->source_standard,
            ]);

            $movedNames = $names ? DB::table('other_name')->whereIn('id', $names)->where('object_id', $actorId)->update(['object_id' => $newId]) : 0;
            $movedRelations = 0;
            foreach (DB::table('relation')->whereIn('id', $relations)->get() as $r) {
                $side = (int) $r->subject_id === $actorId ? 'subject_id' : 'object_id';
                $movedRelations += DB::table('relation')->where('id', $r->id)->update([$side => $newId]);
            }
            $movedLinks = 0;
            foreach ($links as $key) {
                [$kind, $id] = explode(':', $key, 2);
                if ($kind === 'event') {
                    $movedLinks += DB::table('event')->where('id', (int) $id)->where('actor_id', $actorId)->update(['actor_id' => $newId]);
                } else {
                    $r = DB::table('relation')->where('id', (int) $id)->first();
                    $side = (int) $r->subject_id === $actorId ? 'subject_id' : 'object_id';
                    $movedLinks += DB::table('relation')->where('id', $r->id)->update([$side => $newId]);
                }
            }
            $now = now();
            DB::table('object')->whereIn('id', [$actorId, $newId])->update(['updated_at' => $now]);

            DB::table('ahg_actor_merge')->insert([
                'merge_type' => 'split',
                'primary_actor_id' => $actorId,
                'secondary_actor_ids' => json_encode([$newId]),
                'field_choices' => json_encode(['names' => $names, 'relations' => $relations, 'links' => $links]),
                'relations_transferred' => $movedRelations + $movedLinks,
                'resources_transferred' => $movedLinks,
                'contacts_transferred' => 0,
                'identifiers_transferred' => 0,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'performed_by' => $userId,
                'performed_at' => $now,
                'created_at' => $now,
            ]);
            $summary = ['split_from' => $actorId, 'split_to' => $newId, 'names' => $movedNames, 'relations' => $movedRelations, 'links' => $movedLinks];
            AuditLog::captureMutation($actorId, 'actor', 'split', ['data' => $summary]);
            AuditLog::captureMutation($newId, 'actor', 'create', ['data' => $summary]);

            return $newId;
        });
    }
}
