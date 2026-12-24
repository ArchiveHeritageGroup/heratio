<?php

/**
 * RicExplorerSearchService - authority records, repositories, subjects and
 * places as RiC Explorer starting points (heratio#1806).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use AhgCore\Support\I18nFallback;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgRic\Support\RicDisclosure;
use Illuminate\Support\Facades\DB;

class RicExplorerSearchService
{
    /** People, organisations, topics and places matching $q, so links between collections show where they meet. */
    public function search(string $q, string $culture): array
    {
        return array_merge($this->agents($q, $culture), $this->terms($q, $culture));
    }

    /** Authority records and repositories by name, as the viewer may see them; kind = entity type. */
    public function agents(string $q, string $culture): array
    {
        $rows = DB::table('actor')
            ->join('object', 'object.id', '=', 'actor.id')
            ->tap(fn ($x) => I18nFallback::join($x, 'actor_i18n as ai', 'actor.id', $culture))
            ->tap(fn ($x) => I18nFallback::join($x, 'term_i18n as et', 'actor.entity_type_id', $culture))
            ->whereIn('object.class_name', ['QubitActor', 'QubitRepository'])
            ->where(I18nFallback::col('ai', 'authorized_form_of_name'), 'LIKE', '%'.$q.'%')
            ->select('actor.id', 'object.class_name', I18nFallback::col('ai', 'authorized_form_of_name', 'name'), I18nFallback::col('et', 'name', 'kind'))
            ->orderByRaw('CASE WHEN COALESCE(ai.authorized_form_of_name, ai_fb.authorized_form_of_name) LIKE ? THEN 0 ELSE 1 END', [$q.'%'])
            ->limit(10)->get();
        $hidden = RicDisclosure::hidden($rows->pluck('id')->map(fn ($id) => (int) $id)->all());

        return $rows->reject(fn ($r) => isset($hidden[(int) $r->id]) || ! $r->name)->take(8)->map(fn ($r) => [
            'id' => $r->id,
            'title' => $r->name,
            'kind' => $r->class_name === 'QubitRepository' ? __('Repository') : ($r->kind ?: __('Authority record')),
        ])->values()->all();
    }

    /** Subject and place terms by name; kind = the taxonomy's own name. */
    public function terms(string $q, string $culture): array
    {
        $taxonomies = [
            InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS,
            InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS,
        ];

        return DB::table('term')
            ->tap(fn ($x) => I18nFallback::join($x, 'term_i18n as ti', 'term.id', $culture))
            ->tap(fn ($x) => I18nFallback::join($x, 'taxonomy_i18n as tx', 'term.taxonomy_id', $culture))
            ->whereIn('term.taxonomy_id', $taxonomies)
            ->where(I18nFallback::col('ti', 'name'), 'LIKE', '%'.$q.'%')
            ->select('term.id', I18nFallback::col('ti', 'name', 'name'), I18nFallback::col('tx', 'name', 'kind'))
            ->orderByRaw('CASE WHEN COALESCE(ti.name, ti_fb.name) LIKE ? THEN 0 ELSE 1 END', [$q.'%'])
            ->limit(8)->get()
            ->filter(fn ($r) => $r->name)
            ->map(fn ($r) => ['id' => $r->id, 'title' => $r->name, 'kind' => $r->kind])->values()->all();
    }
}
