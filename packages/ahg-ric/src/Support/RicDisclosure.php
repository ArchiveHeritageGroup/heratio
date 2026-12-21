<?php

/**
 * RicDisclosure - what the public RiC explorer surfaces may show.
 *
 * The explorer, its graph/timeline/relations JSON, the JSON-LD and CIDOC-CRM
 * exports and the entity validator are public, but read straight from the
 * database and the triplestore. Nothing checked publication or restrictions,
 * so an anonymous GET /admin/ric/timeline-data?id=<draft> returned the
 * draft's title, identifier and events. For anyone who is not staff, a
 * record DisclosureGate refuses now answers 404 when asked for directly and
 * is dropped wherever it would appear beside another entity. Information
 * objects (and digital objects, through their record) are judged, and so are
 * agents: drafts, login accounts, donors and rights holders are refused.
 * Repositories, places and other entities pass. An id that is not an object in this
 * install's database is refused for everyone, staff included.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Support;

use AhgCore\Services\AclService;
use AhgCore\Services\DisclosureGate;
use Illuminate\Support\Facades\DB;

final class RicDisclosure
{
    /** Staff (administrator, editor, contributor) see everything, as on the record pages. */
    public static function seesAll(): bool
    {
        $u = auth()->user();

        return $u !== null && (AclService::isAdministrator($u) || AclService::isEditor($u) || AclService::isContributor($u));
    }

    /**
     * The ids among $ids this viewer may not see: ids that are not objects in
     * this install's own database, for everyone, and for anyone who is not
     * staff, information objects DisclosureGate refuses, digital objects
     * whose record it refuses, and agents AclService does not show them.
     *
     * @param  int[]  $ids
     * @return array<int,true>
     */
    public static function hidden(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if (! $ids) {
            return [];
        }
        $known = DB::table('object')->whereIn('id', $ids)->pluck('id')->map('intval')->all();
        $hidden = array_fill_keys(array_diff($ids, $known), true);
        if (! $known || self::seesAll()) {
            return $hidden;
        }
        // A digital object is judged by the record it belongs to.
        $owner = DB::table('information_object')->whereIn('id', $known)->pluck('id', 'id')->all()
            + DB::table('digital_object')->whereIn('id', $known)->whereNotNull('object_id')->pluck('object_id', 'id')->all();
        $allowed = array_flip(app(DisclosureGate::class)->filterIds(array_values($owner)));
        foreach ($owner as $id => $io) {
            if (! isset($allowed[(int) $io])) {
                $hidden[(int) $id] = true;
            }
        }
        $agents = DB::table('actor')->join('object', 'object.id', '=', 'actor.id')->whereIn('actor.id', $known)
            ->where('object.class_name', '!=', 'QubitRepository')->pluck('actor.id')->all();
        if ($agents) {
            $visible = AclService::addActorVisibilityCriteria(DB::table('actor')->whereIn('actor.id', $agents), 'actor.id')->pluck('actor.id')->all();
            $hidden += array_fill_keys(array_map('intval', array_diff($agents, $visible)), true);
        }

        return $hidden;
    }

    /** 404 unless $id is an object here that this viewer may see. */
    public static function guard(int $id): void
    {
        abort_if(isset(self::hidden([$id])[$id]), 404);
    }

    /** The object id at the end of a RiC URI (.../recordset/631), or null. */
    public static function uriId(?string $uri): ?int
    {
        return $uri !== null && preg_match('~/(\d+)$~', $uri, $m) ? (int) $m[1] : null;
    }

    /**
     * A {nodes, edges} graph without the nodes for hidden or unknown objects,
     * without nodes that do not end in an object id (they can only come from
     * the triplestore), and without any edge that touched one.
     */
    public static function graph(array $graph): array
    {
        $nodes = $graph['nodes'] ?? [];
        $hidden = self::hidden(array_filter(array_map(fn ($n) => self::uriId($n['id'] ?? null), $nodes)));
        $drop = [];
        foreach ($nodes as $n) {
            $id = self::uriId($n['id'] ?? null);
            if ($id === null || isset($hidden[$id])) {
                $drop[$n['id'] ?? ''] = true;
            }
        }
        $graph['nodes'] = array_values(array_filter($nodes, fn ($n) => ! isset($drop[$n['id'] ?? ''])));
        $graph['edges'] = array_values(array_filter($graph['edges'] ?? [],
            fn ($e) => ! isset($drop[$e['source'] ?? '']) && ! isset($drop[$e['target'] ?? ''])));
        foreach (['total_nodes' => 'nodes', 'total_edges' => 'edges'] as $count => $key) {
            if (isset($graph[$count])) {
                $graph[$count] = count($graph[$key]);
            }
        }

        return $graph;
    }
}
