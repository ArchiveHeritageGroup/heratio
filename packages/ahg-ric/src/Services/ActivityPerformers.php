<?php

/**
 * ActivityPerformers - tells the activities linked to a record apart.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use AhgCore\Support\I18nFallback;
use AhgRic\Support\RicDisclosure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ActivityPerformers
{
    /**
     * Add who carried out each activity (performed_by, the names this viewer
     * may see) and how it is linked to the record (rico_predicate).
     */
    public static function describe(Collection $activities, int $recordId, string $culture): void
    {
        $ids = $activities->pluck('id')->all();
        $performers = DB::table('relation as r')
            ->join('ric_relation_meta as rm', 'rm.relation_id', '=', 'r.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'r.object_id', $culture, required: true))
            ->whereIn('r.subject_id', $ids)
            ->where('rm.rico_predicate', 'rico:isOrWasPerformedBy')
            ->orderBy('r.id')
            ->get(['r.subject_id', 'r.object_id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name')]);
        $hidden = RicDisclosure::hidden($performers->pluck('object_id')->all());
        $performers = $performers->reject(fn ($p) => isset($hidden[(int) $p->object_id]) || ! $p->name)->groupBy('subject_id');

        $links = DB::table('relation as r')
            ->join('ric_relation_meta as rm', 'rm.relation_id', '=', 'r.id')
            ->where(fn ($q) => $q->where('r.object_id', $recordId)->whereIn('r.subject_id', $ids))
            ->orWhere(fn ($q) => $q->where('r.subject_id', $recordId)->whereIn('r.object_id', $ids))
            ->get(['r.subject_id', 'r.object_id', 'rm.rico_predicate'])
            ->keyBy(fn ($r) => (int) $r->subject_id === $recordId ? $r->object_id : $r->subject_id);

        foreach ($activities as $activity) {
            $activity->performed_by = $performers->get($activity->id, collect())->pluck('name')->unique()->implode(', ') ?: null;
            $activity->rico_predicate = $links->get($activity->id)?->rico_predicate;
        }
    }

    /**
     * When an activity took place, short enough for a graph label: the date
     * as typed, else the years of its start and end dates ("1960-1980").
     */
    public static function when(object $activity): ?string
    {
        if (! empty($activity->date_display)) {
            return $activity->date_display;
        }
        $years = array_unique(array_filter([
            substr((string) ($activity->start_date ?? ''), 0, 4),
            substr((string) ($activity->end_date ?? ''), 0, 4),
        ]));

        return $years ? implode('-', $years) : null;
    }

    /**
     * The records an activity resulted in, as JSON-LD stubs (OpenRiC
     * provenance events 6.2 and 6.3). Stored either way round; what this
     * viewer may not see is left out.
     */
    public static function results(int $activityId, string $baseUri): array
    {
        $ids = DB::table('relation as r')
            ->join('ric_relation_meta as rm', 'rm.relation_id', '=', 'r.id')
            ->where(fn ($q) => $q->where('r.subject_id', $activityId)->where('rm.rico_predicate', 'rico:resultsOrResultedIn'))
            ->orWhere(fn ($q) => $q->where('r.object_id', $activityId)->where('rm.rico_predicate', 'rico:resultsOrResultedFrom'))
            ->get(['r.subject_id', 'r.object_id'])
            ->map(fn ($r) => (int) $r->subject_id === $activityId ? (int) $r->object_id : (int) $r->subject_id)
            ->unique()->all();
        $hidden = RicDisclosure::hidden($ids);
        $ids = array_values(array_filter($ids, fn ($id) => ! isset($hidden[$id])));

        return $ids ? DB::table('information_object as io')
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('io.id', $ids)
            ->orderBy('io.id')
            ->get(['io.id', 'io.lft', 'io.rgt', 'slug.slug'])
            ->map(fn ($io) => [
                '@id' => $baseUri.'/informationobject/'.($io->slug ?: $io->id),
                '@type' => ((int) $io->rgt - (int) $io->lft) > 1 ? 'rico:RecordSet' : 'rico:Record',
            ])->all() : [];
    }

    /** The agents who carried out an activity, as JSON-LD stubs typed by RiC agent class. */
    public static function performers(int $activityId, string $baseUri): array
    {
        $agents = DB::table('relation as r')
            ->join('ric_relation_meta as rm', 'rm.relation_id', '=', 'r.id')
            ->join('actor as a', 'a.id', '=', 'r.object_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'a.id')
            ->where('r.subject_id', $activityId)
            ->where('rm.rico_predicate', 'rico:isOrWasPerformedBy')
            ->orderBy('r.id')
            ->get(['a.id', 'a.entity_type_id', 'slug.slug']);
        $hidden = RicDisclosure::hidden($agents->pluck('id')->all());

        return $agents->reject(fn ($a) => isset($hidden[(int) $a->id]))
            ->map(fn ($a) => [
                '@id' => $baseUri.'/actor/'.($a->slug ?: $a->id),
                '@type' => 'rico:'.(RicSerializationService::ACTOR_TYPE_TO_RIC[(int) $a->entity_type_id] ?? 'Agent'),
            ])
            ->unique('@id')->values()->all();
    }
}
