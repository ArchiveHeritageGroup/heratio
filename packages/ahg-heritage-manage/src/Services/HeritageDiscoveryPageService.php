<?php

/**
 * HeritageDiscoveryPageService - data for the public discovery pages: featured
 * collections, explore categories and knowledge-graph entity pages.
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

namespace AhgHeritageManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/** Ported from the PSIS DiscoveryService and KnowledgeGraphService. */
class HeritageDiscoveryPageService
{
    /** Term taxonomies an explore category can name in source_reference. */
    private const TAXONOMIES = ['subject' => 35, 'contentType' => 78, 'place' => 42];

    /** Where a featured collection's card goes: the collection itself (PSIS has no detail page). */
    public function collectionUrl(string $type, int $sourceId): string
    {
        return $type === 'iiif'
            ? route('iiif-collection.view', $sourceId)
            : route('glam.browse', ['ancestor' => $sourceId, 'topLevel' => 0]);
    }

    /** Featured collection id -> its target URL, or null when missing or disabled. */
    public function featuredTarget(int $id): ?string
    {
        $fc = DB::table('heritage_featured_collection')->where('id', $id)->where('is_enabled', 1)->first();

        return $fc ? $this->collectionUrl((string) $fc->source_type, (int) $fc->source_id) : null;
    }

    /** Cards for /heritage/collections from the curated list. */
    public function collectionCards(array $curated): array
    {
        return array_map(fn (array $c) => [
            'title' => $c['name'],
            'subtitle' => null,
            'description' => $c['description'] ? strip_tags((string) $c['description']) : null,
            'curator_note' => null,
            'cover_image' => $c['thumbnail'] ?: null,
            'background_color' => null,
            'is_featured' => false,
            'item_count' => (int) $c['item_count'],
            'image_count' => 0,
            'link_type' => 'collection',
            'link_reference' => $this->collectionUrl($c['type'], (int) $c['id']),
        ], $curated);
    }

    public function categories(): array
    {
        return DB::table('heritage_explore_category')->where('is_enabled', 1)->orderBy('display_order')->get()
            ->map(fn ($c) => (array) $c)->all();
    }

    public function category(string $code): ?array
    {
        $c = DB::table('heritage_explore_category')->where('code', $code)->where('is_enabled', 1)->first();

        return $c ? (array) $c : null;
    }

    /** Items (name + record count) for a category, a page at a time. */
    public function categoryItems(array $cat, int $page, int $limit = 24): array
    {
        $ref = (string) ($cat['source_reference'] ?? '');
        $q = match (true) {
            ($cat['source_type'] ?? '') === 'authority' && $ref === 'actor' => $this->actorItems(),
            isset(self::TAXONOMIES[$ref]) => $this->termItems(self::TAXONOMIES[$ref]),
            default => null,
        };
        if (! $q) {
            return ['items' => [], 'total' => 0];
        }
        $total = DB::query()->fromSub($q, 'sub')->count();
        $items = $q->orderByDesc('item_count')->orderBy('name')->forPage($page, $limit)->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'count' => (int) $r->item_count])->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * The heritage portal is public: published records only, and none under an
     * embargo, cultural or security restriction.
     */
    public static function publicRecords($q, string $idColumn)
    {
        $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('status')->whereColumn('status.object_id', $idColumn)
            ->where('status.type_id', 158)->where('status.status_id', 160));

        return app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, $idColumn);
    }

    private function termItems(int $taxonomyId)
    {
        return DB::table('term as t')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', app()->getLocale()))
            ->join('object_term_relation as otr', 'otr.term_id', '=', 't.id')
            ->where('t.taxonomy_id', $taxonomyId)
            ->tap(fn ($q) => self::publicRecords($q, 'otr.object_id'))
            ->groupBy('t.id')
            ->select('t.id', DB::raw('MAX('.I18nFallback::sql('ti', 'name').') as name'),
                DB::raw('COUNT(DISTINCT otr.object_id) as item_count'));
    }

    /**
     * Creators of public records. Authority records only: donors, users and
     * repositories are actors too, and their names are not for visitors.
     */
    public function actorItems()
    {
        return DB::table('actor as a')
            ->join('object as ob', fn ($j) => $j->on('ob.id', '=', 'a.id')->where('ob.class_name', 'QubitActor'))
            ->join('slug as s', 's.object_id', '=', 'a.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', app()->getLocale()))
            ->join('event as e', 'e.actor_id', '=', 'a.id')
            ->whereNotIn('a.id', [3, 4])
            ->whereRaw("COALESCE(".I18nFallback::sql('ai', 'authorized_form_of_name').", '') <> ''")
            ->tap(fn ($q) => \AhgCore\Services\AclService::addActorVisibilityCriteria($q, 'a.id'))
            ->tap(fn ($q) => self::publicRecords($q, 'e.object_id'))
            ->groupBy('a.id')
            ->select('a.id', DB::raw('MAX(s.slug) as slug'), DB::raw('MAX('.I18nFallback::sql('ai', 'authorized_form_of_name').') as name'),
                DB::raw('COUNT(DISTINCT e.object_id) as item_count'));
    }

    /** How much a visitor can open: records, digital objects, creators. */
    public function publicCounts(): array
    {
        return [
            'total_items' => DB::table('information_object as io')->where('io.id', '!=', 1)->tap(fn ($q) => self::publicRecords($q, 'io.id'))->count(),
            'total_digital_objects' => DB::table('digital_object as d')->where('d.usage_id', 140)->tap(fn ($q) => self::publicRecords($q, 'd.object_id'))->count(),
            'total_creators' => DB::query()->fromSub($this->actorItems()->tap(fn ($q) => self::publicRecords($q, 'a.id')), 'c')->count(),
        ];
    }

    /** Entities mentioned in at least one public record. */
    public static function nodes()
    {
        return DB::table('heritage_entity_graph_node as n')
            ->whereExists(fn ($s) => self::publicRecords(
                $s->select(DB::raw(1))->from('heritage_entity_graph_object as go')->whereColumn('go.node_id', 'n.id'), 'go.object_id'));
    }

    /** Entities seen with this one, strongest first. */
    public static function related(int $id, int $limit = 20)
    {
        return self::nodes()
            ->join('heritage_entity_graph_edge as e', fn ($j) => $j->whereRaw(
                '(e.source_node_id = ? AND e.target_node_id = n.id) OR (e.target_node_id = ? AND e.source_node_id = n.id)', [$id, $id]))
            ->orderByDesc('e.weight')->orderByDesc('e.co_occurrence_count')->limit($limit);
    }

    public function nodeById(int $id): ?object
    {
        return self::nodes()->where('n.id', $id)->select('n.*')->first();
    }

    public function nodeByTypeValue(string $type, string $value): ?object
    {
        return self::nodes()->select('n.*')->where('entity_type', $type)
            ->where(fn ($w) => $w->where('canonical_value', $value)->orWhere('normalized_value', mb_strtolower($value)))->first();
    }

    /** Records that mention the entity and the entities seen with it. */
    public function entityPage(object $node): array
    {
        $culture = app()->getLocale();
        $objects = DB::table('heritage_entity_graph_object as m')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'm.object_id', $culture))
            ->join('slug as s', 's.object_id', '=', 'm.object_id')
            ->where('m.node_id', $node->id)
            ->tap(fn ($q) => self::publicRecords($q, 'm.object_id'))
            ->select('m.object_id', I18nFallback::col('ioi', 'title', 'title'), 's.slug', 'm.mention_count', 'm.confidence')
            ->orderByDesc('m.confidence')->limit(20)->get()->all();

        $related = self::related((int) $node->id)
            ->get(['n.entity_type', 'n.canonical_value', 'n.display_label', 'e.co_occurrence_count'])
            ->map(fn ($r) => ['entity_type' => $r->entity_type, 'value' => $r->canonical_value,
                'label' => $r->display_label ?: $r->canonical_value, 'co_occurrences' => (int) $r->co_occurrence_count])->all();

        return ['entityData' => $node, 'objects' => $objects, 'relatedEntities' => $related];
    }
}
