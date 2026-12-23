<?php

/**
 * MuseumAuthorityLinkService - links an authority record to museum objects
 * with a role (heratio#1815). A link is an ordinary event (actor, object,
 * event type), so it also shows on the authority record and in browse
 * filters; the roles are the event types in the taxonomy.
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

namespace AhgMuseum\Services;

use AhgCore\Services\AclService;
use AhgCore\Support\AuditLog;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MuseumAuthorityLinkService
{
    /** Event types taxonomy. */
    private const EVENT_TYPE_TAXONOMY = 40;

    /** @return array<int, string> event type id => name */
    public static function roles(): array
    {
        $culture = app()->getLocale();

        return DB::table('term')->where('term.taxonomy_id', self::EVENT_TYPE_TAXONOMY)
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture))
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->orderBy('name')->pluck('name', 'term.id')->map(fn ($n) => (string) $n)->all();
    }

    public static function actorBySlug(string $slug): ?object
    {
        $culture = app()->getLocale();

        return DB::table('actor')->join('slug', 'slug.object_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $culture))
            ->where('slug.slug', $slug)->where('actor.id', '>', 3)
            ->select('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), I18nFallback::col('actor_i18n', 'dates_of_existence', 'dates'))
            ->first();
    }

    /** Museum objects linked to an authority record, with the role, by identifier. */
    public static function linksForActor(int $actorId): array
    {
        $culture = app()->getLocale();

        return DB::table('event as e')
            ->join('information_object as io', 'io.id', '=', 'e.object_id')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('museum_metadata as mm')->whereColumn('mm.object_id', 'io.id'))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'e.type_id', $culture))
            ->where('e.actor_id', $actorId)
            ->orderBy('io.identifier')->orderBy('e.id')
            ->get(['e.id as event_id', 'e.type_id', 'io.id as object_id', 'io.identifier', 's.slug',
                I18nFallback::col('information_object_i18n', 'title', 'title'), I18nFallback::col('term_i18n', 'name', 'role')])
            ->all();
    }

    /** Authority records linked to one object, with the role. */
    public static function linksForObject(int $objectId): array
    {
        $culture = app()->getLocale();

        return DB::table('event as e')
            ->join('actor as a', 'a.id', '=', 'e.actor_id')
            ->leftJoin('slug as s', 's.object_id', '=', 'a.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'a.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'e.type_id', $culture))
            ->where('e.object_id', $objectId)
            ->orderBy('e.id')
            ->get(['e.id as event_id', 'a.id as actor_id', 's.slug',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), I18nFallback::col('term_i18n', 'name', 'role')])
            ->all();
    }

    /**
     * Links the actor to the museum objects named by identifier, in one role.
     * Unknown identifiers, records that are not museum objects and records
     * the user may not work on are refused on the named field. A pair that is
     * already linked in that role is skipped.
     *
     * @return int links made
     */
    public static function link(int $actorId, string $identifiers, int $roleId, int $userId): int
    {
        $refs = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $identifiers) ?: []))));
        if ($refs === []) {
            throw ValidationException::withMessages(['identifiers' => __('Enter at least one identifier.')]);
        }
        $found = DB::table('information_object as io')
            ->join('museum_metadata as mm', 'mm.object_id', '=', 'io.id')
            ->whereIn('io.identifier', $refs)
            ->pluck('io.id', 'io.identifier')->all();
        $bad = array_values(array_filter($refs, fn ($r) => ! isset($found[$r]) || ! AclService::mayWorkOn((int) $found[$r])));
        if ($bad !== []) {
            throw ValidationException::withMessages(['identifiers' => __('Not found as museum objects you may work on: :ids', ['ids' => implode(', ', $bad)])]);
        }

        return DB::transaction(function () use ($actorId, $found, $roleId, $userId) {
            $made = 0;
            foreach ($found as $objectId) {
                $exists = DB::table('event')->where(['actor_id' => $actorId, 'object_id' => $objectId, 'type_id' => $roleId])->exists();
                if ($exists) {
                    continue;
                }
                $now = now();
                $eventId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => $now, 'updated_at' => $now, 'serial_number' => 0]);
                DB::table('event')->insert(['id' => $eventId, 'type_id' => $roleId, 'object_id' => $objectId, 'actor_id' => $actorId, 'source_culture' => app()->getLocale()]);
                DB::table('object')->where('id', $objectId)->update(['updated_at' => $now]);
                AuditLog::captureMutation($objectId, 'event', 'create', ['data' => ['event_id' => $eventId, 'actor_id' => $actorId, 'type_id' => $roleId, 'by' => $userId]]);
                $made++;
            }

            return $made;
        });
    }

    /** Removes one link from this actor to a museum object. */
    public static function unlink(int $actorId, int $eventId): bool
    {
        $event = DB::table('event')->where('id', $eventId)->where('actor_id', $actorId)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('museum_metadata as mm')->whereColumn('mm.object_id', 'event.object_id'))
            ->first();
        if (! $event || ! AclService::mayWorkOn((int) $event->object_id)) {
            return false;
        }
        DB::transaction(function () use ($event) {
            // The event's own object row: deleting it cascades to event and event_i18n.
            DB::table('object')->where('id', $event->id)->delete();
            DB::table('object')->where('id', $event->object_id)->update(['updated_at' => now()]);
        });
        AuditLog::captureMutation((int) $event->object_id, 'event', 'delete', ['data' => ['event_id' => $event->id, 'actor_id' => $event->actor_id, 'type_id' => $event->type_id]]);

        return true;
    }
}
