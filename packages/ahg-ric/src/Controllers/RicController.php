<?php

/**
 * RicController - RiC graph explorer: relations, graph summary, connections, timelines, explain, graph and timeline data, autocomplete, semantic search, view mode, and the database graph builder used by the linked-data API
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

namespace AhgRic\Controllers;

use AhgCore\Services\SecretCrypto;
use AhgRic\Services\RelationshipService;
use AhgRic\Support\RicDisclosure;
use AhgRic\Support\RicGraphJoin;
use AhgRic\Support\TripleStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * RiC graph explorer: relations, graph summary, connections, timelines, explain, graph and timeline data, autocomplete, semantic search, view mode, and the database graph builder used by the linked-data API
 *
 * Split out of RicController (shared code in RicControllerBase).
 */
class RicController extends RicControllerBase
{
    /**
     * Get related entities for an entity via RelationshipService.
     */
    public function getRelations(Request $request, int $id)
    {
        RicDisclosure::guard($id);
        $service = app(RelationshipService::class);
        $type = $request->input('type');

        $groups = $service->getRelatedEntities($id, $type);
        $targetId = fn ($r) => isset($r['target_id']) ? (int) $r['target_id'] : RicDisclosure::uriId($r['target_uri'] ?? null);
        $hidden = RicDisclosure::hidden(array_filter(array_map($targetId, array_merge([], ...array_values($groups)))));
        if ($hidden) {
            foreach ($groups as $key => $rels) {
                $groups[$key] = array_values(array_filter($rels, fn ($r) => ! isset($hidden[$targetId($r)])));
            }
            $groups = array_filter($groups);
        }

        return response()->json([
            'success' => true,
            'relations' => $groups,
        ]);
    }

    /**
     * Get graph summary for an entity.
     */
    public function getGraphSummary(int $id)
    {
        RicDisclosure::guard($id);
        $service = app(RelationshipService::class);

        return response()->json([
            'success' => true,
            'graph' => RicDisclosure::graph($service->getGraphSummary($id)),
        ]);
    }

    /** heratio#1197 - the cross-collection connections page (pick an entity, see everything related). */
    public function connections()
    {
        return view('ahg-ric::connections');
    }

    /** heratio#1197 - everything related to an entity, grouped by collection domain. */
    public function connectionsData(int $id)
    {
        RicDisclosure::guard($id);
        $result = app(RelationshipService::class)->crossCollectionNeighbours($id);
        $hidden = RicDisclosure::hidden(array_merge([], ...array_map(fn ($g) => array_column($g['items'], 'id'), $result['groups'])));
        if ($hidden) {
            foreach ($result['groups'] as $i => $g) {
                $g['items'] = array_values(array_filter($g['items'], fn ($it) => ! isset($hidden[$it['id']])));
                $result['groups'][$i] = ['count' => count($g['items'])] + $g;
            }
            $result['groups'] = array_values(array_filter($result['groups'], fn ($g) => $g['count'] > 0));
            $result['total'] = array_sum(array_column($result['groups'], 'count'));
        }

        return response()->json(['success' => true] + $result);
    }

    /**
     * Get timeline context for an entity.
     */
    public function getTimeline(int $id)
    {
        RicDisclosure::guard($id);
        $events = app(RelationshipService::class)->getTimelineContext($id);
        // An agent's events include those on records the viewer may not see.
        $hidden = RicDisclosure::hidden(array_column($events, 'object_id'));
        $events = array_values(array_filter($events, fn ($e) => ! isset($hidden[(int) $e['object_id']])));

        return response()->json([
            'success' => true,
            'events' => $events,
        ]);
    }

    /**
     * Explain why two entities are related.
     */
    public function explainRelation(int $sourceId, int $targetId)
    {
        RicDisclosure::guard($sourceId);
        RicDisclosure::guard($targetId);
        $service = app(RelationshipService::class);

        return response()->json([
            'success' => true,
            'explanations' => $service->explainRelationship($sourceId, $targetId),
        ]);
    }

    /**
     * Set the RiC view mode (heratio/ric).
     *
     * #1425 tail: when an object_id is supplied the choice is PERSISTED
     * per-record (RicViewModeService) so it survives the session and does not
     * bleed onto other records. Without an object_id it falls back to the old
     * session-global key so any un-migrated caller still works.
     * Handles both AJAX (JSON) and regular form POST (redirect back).
     */
    public function setViewMode(Request $request)
    {
        $mode = $request->input('mode', 'heratio');
        $entityType = (string) $request->input('entity_type', '');
        $entityId = (int) $request->input('object_id', 0);
        $perRecord = $entityType !== '' && $entityId > 0;

        if (in_array($mode, ['heratio', 'ric'], true)) {
            if ($perRecord) {
                // Only staff who may edit set a record's view for everyone. Anyone
                // else - including anonymous visitors on the public demo, who could
                // flip any record for every visitor (Oct 2026) - changes it for their
                // own session only.
                $user = auth()->user();
                if ($user && \AhgCore\Services\AclService::check(null, 'update', $user)) {
                    \AhgRic\Services\RicViewModeService::set($entityType, $entityId, $mode);
                    session()->forget(\AhgRic\Services\RicViewModeService::sessionKey($entityType, $entityId));
                } else {
                    session([\AhgRic\Services\RicViewModeService::sessionKey($entityType, $entityId) => $mode]);
                }
            } else {
                session(['ric_view_mode' => $mode]);
            }
        }

        // If it's an AJAX request, return JSON
        if ($request->wantsJson() || $request->hasHeader('X-Requested-With')) {
            $effective = $perRecord
                ? \AhgRic\Services\RicViewModeService::mode($entityType, $entityId)
                : session('ric_view_mode', 'heratio');

            return response()->json(['success' => true, 'mode' => $effective]);
        }

        // For regular form POST, redirect back to previous page
        return redirect()->back();
    }

    /**
     * RiC Explorer - full-page graph visualization.
     */
    public function explorer()
    {
        return view('ahg-ric::explorer');
    }

    /**
     * Autocomplete endpoint for information objects.
     * Returns JSON array of {id, title, lod, identifier, slug}.
     */
    public function autocomplete(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $culture = app()->getLocale() === 'en' ? 'en' : app()->getLocale();

        $query = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as lod', 'io.level_of_description_id', $culture))
            ->where('io.id', '>', 1)
            ->where(function ($query) use ($q) {
                $query->where(I18nFallback::col('ioi', 'title'), 'LIKE', '%' . $q . '%')
                      ->orWhere('io.identifier', 'LIKE', '%' . $q . '%')
                      ->orWhere('s.slug', 'LIKE', '%' . $q . '%');
            });

        // Guests must not see draft (unpublished) descriptions.
        \AhgCore\Services\AclService::addFilterDraftsCriteria($query, 'io.id');
        if (! RicDisclosure::seesAll()) {
            app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'io.id');
        }

        $results = $query
            ->select('io.id', I18nFallback::col('ioi', 'title', 'title'), 'io.identifier', I18nFallback::col('lod', 'name', 'level_of_description'), 's.slug')
            ->orderByRaw('CASE WHEN COALESCE(ioi.title, ioi_fb.title) LIKE ? THEN 0 ELSE 1 END', [$q . '%'])
            ->limit(15)
            ->get();

        $items = [];
        foreach ($results as $row) {
            $items[] = [
                'id'         => $row->id,
                'title'      => $row->title ?: 'Untitled',
                'identifier' => $row->identifier,
                'lod'        => $row->level_of_description,
                'slug'       => $row->slug,
            ];
        }

        return response()->json($items);
    }

    /**
     * Get graph data for a record (or overview).
     * Returns JSON {success, graphData: {nodes, edges}}.
     */
    public function getData(Request $request)
    {
        $recordId = $request->input('id');
        if (!$recordId) {
            return response()->json(['success' => false, 'error' => 'No ID provided']);
        }

        $config = $this->getFusekiConfig();
        $fusekiEndpoint = TripleStore::queryUrl($config['fuseki_endpoint'] ?? config('services.ric.fuseki_endpoint', 'http://localhost:3030/ric'));
        $fusekiUsername  = $config['fuseki_username'] ?? config('services.ric.fuseki_username', 'admin');
        $fusekiPassword  = SecretCrypto::reveal($config['fuseki_password'] ?? config('services.ric.fuseki_password', '')); // #1395(D) decrypt-at-rest
        $baseUri         = $config['ric_base_uri'] ?? config('ric.base_uri', 'https://ric.theahg.co.za/ric');
        $instanceId      = $config['ric_instance_id'] ?? config('services.ric.instance_id', 'atom-psis');

        if ($recordId !== 'overview') {
            RicDisclosure::guard((int) $recordId);
        }

        if ($recordId === 'overview') {
            $graphData = $this->buildOverviewGraph($fusekiEndpoint, $fusekiUsername, $fusekiPassword);

            // DB fallback when SPARQL produced nothing a user would recognise
            // as the catalogue. Testing empty($nodes) was not enough (#1418):
            // the triplestore can hold orphan Mandate/Rule/Mechanism entities
            // with no records at all, and those alone satisfied the check, so
            // the fallback never ran and the explorer rendered three unlabelled
            // Rule nodes instead of the collections. Context entities are kept
            // alongside the database graph rather than discarded.
            if (! $this->hasRecordBearingNodes($graphData)) {
                $graphData = $this->mergeGraphData(
                    $this->buildOverviewGraphFromDatabase($baseUri, $instanceId),
                    $graphData
                );
            }
        } else {
            $graphData = $this->buildGraphData(
                $recordId, $fusekiEndpoint, $fusekiUsername, $fusekiPassword, $baseUri, $instanceId
            );
        }

        return response()->json([
            'success'   => true,
            'graphData' => RicDisclosure::graph($graphData),
        ]);
    }

    /**
     * Timeline data for a record - events with dates for the explorer timeline view.
     */
    public function getTimelineData(Request $request)
    {
        $id = (int) $request->input('id');
        if (!$id) {
            return response()->json(['success' => false, 'error' => 'No ID provided']);
        }
        RicDisclosure::guard($id);

        $culture = app()->getLocale();
        // ponytail: a record not yet described in the interface language (an
        // Afrikaans screen on an English record) is read in English rather than
        // reported missing. Per-field fallback would need every join doubled.
        if ($culture !== 'en' && ! DB::table('information_object_i18n')->where('id', $id)->where('culture', $culture)->exists()) {
            $culture = 'en';
        }

        // Get the record info
        $io = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->where('io.id', $id)
            ->select('io.id', 'io.identifier', I18nFallback::col('i18n', 'title', 'title'))
            ->first();

        if (!$io) {
            return response()->json(['success' => false, 'error' => 'Record not found']);
        }

        // Get events with dates
        $events = DB::table('event')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as eti', 'event.type_id', $culture))
            ->where('event.object_id', $id)
            ->select(
                'event.id', 'event.start_date', 'event.end_date', 'event.type_id',
                I18nFallback::col('event_i18n', 'date', 'date_display'),
                I18nFallback::col('event_i18n', 'name', 'event_name'),
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'actor_name'),
                I18nFallback::col('eti', 'name', 'event_type_name')
            )
            ->orderBy('event.start_date')
            ->get();

        // Get descendants with their events for a richer timeline
        // heratio#1541: descendants through the closure tables (a lft/rgt
        // self-join missed every descendant without nested-set bounds).
        $descendants = DB::table('information_object as child')
            ->tap(fn ($q) => app(\AhgCore\Services\HierarchyQueryService::class)
                ->scopeDescendants($q, 'information_object', (int) $id, 'child.id', false))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ci', 'child.id', $culture))
            ->join('event', 'event.object_id', '=', 'child.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as eti', 'event.type_id', $culture))
            ->whereNotNull('event.start_date')
            ->select(
                'child.id as object_id', I18nFallback::col('ci', 'title', 'object_title'),
                'event.start_date', 'event.end_date',
                I18nFallback::col('event_i18n', 'date', 'date_display'),
                I18nFallback::col('eti', 'name', 'event_type_name')
            )
            ->orderBy('event.start_date')
            ->limit(200)
            ->get();
        $hidden = RicDisclosure::hidden($descendants->pluck('object_id')->all());
        $descendants = $descendants->reject(fn ($d) => isset($hidden[(int) $d->object_id]));

        $items = [];

        // Add main record events
        foreach ($events as $e) {
            if (!$e->start_date) continue;
            $items[] = [
                'id' => 'event-' . $e->id,
                'label' => $e->event_type_name ?? $e->event_name ?? 'Event',
                'detail' => $e->actor_name ? ($e->actor_name . ' - ' . ($e->date_display ?? '')) : ($e->date_display ?? ''),
                'start' => $e->start_date,
                'end' => $e->end_date,
                'group' => $io->title ?? 'Record',
                'color' => '#4ecdc4',
            ];
        }

        // Add descendant events
        foreach ($descendants as $d) {
            $items[] = [
                'id' => 'desc-' . $d->object_id . '-' . $d->start_date,
                'label' => $d->object_title ?? 'Child',
                'detail' => $d->event_type_name ?? ($d->date_display ?? ''),
                'start' => $d->start_date,
                'end' => $d->end_date,
                'group' => $d->object_title ?? 'Descendant',
                'color' => '#45b7d1',
            ];
        }

        return response()->json([
            'success' => true,
            'record' => ['id' => $io->id, 'title' => $io->title, 'identifier' => $io->identifier],
            'items' => $items,
        ]);
    }

    /**
     * Derive a human-readable edge label from a canonical rico:* predicate.
     * Example: "rico:hasOrHadSubject" → "has or had subject".
     */
    protected function humanisePredicate(string $predicate): string
    {
        $local = preg_replace('/^[a-z]+:/', '', $predicate);
        $withSpaces = preg_replace('/([a-z])([A-Z])/', '$1 $2', $local);
        return strtolower($withSpaces);
    }

    /**
     * Build overview graph from SPARQL.
     */
    protected function buildOverviewGraph(string $endpoint, string $username, string $password): array
    {
        // Main query: RecordSets and their relations including new RiC-O predicates
        $query = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT ?s ?label ?type ?related ?pred WHERE {
  {
    ?s a rico:RecordSet .
    ?s rico:title ?label .
    BIND("RecordSet" AS ?type)
  }
  OPTIONAL {
    ?s ?pred ?related .
    FILTER(isURI(?related) && ?pred != <http://www.w3.org/1999/02/22-rdf-syntax-ns#type>)
  }
} LIMIT 200
SPARQL;

        // #1518 - titles and types come from one follow-up query for these nodes.
        $result = RicGraphJoin::enrich(
            $this->executeSparql($query, $endpoint, $username, $password),
            fn (string $sparql) => $this->executeSparql($sparql, $endpoint, $username, $password),
            fn (array $row) => ['related', 'relLabel', 'relType'],
            200
        );
        $nodes = [];
        $edges = [];
        $nodeIndex = [];

        if ($result && isset($result['results']['bindings'])) {
            foreach ($result['results']['bindings'] as $row) {
                $uri = $row['s']['value'];
                if (!isset($nodeIndex[$uri])) {
                    $nodeIndex[$uri] = true;
                    $nodes[] = [
                        'id'    => $uri,
                        'label' => $row['label']['value'] ?? $this->extractLabel($uri),
                        'type'  => 'RecordSet',
                    ];
                }
                if (isset($row['related'])) {
                    $relUri = $row['related']['value'];
                    if (!isset($nodeIndex[$relUri])) {
                        $nodeIndex[$relUri] = true;
                        $relType = isset($row['relType']) ? $this->extractType($row['relType']['value']) : $this->extractTypeFromUri($relUri);
                        $nodes[] = [
                            'id'    => $relUri,
                            'label' => isset($row['relLabel']) ? $row['relLabel']['value'] : $this->extractLabel($relUri),
                            'type'  => $relType,
                        ];
                    }
                    $predLabel = isset($row['pred']) ? $this->extractLabel($row['pred']['value']) : '';
                    $edges[] = ['source' => $uri, 'target' => $relUri, 'label' => $predLabel];
                }
            }
        }

        // Also query Mandate, Rule, Mechanism entities from triplestore
        $mandateQuery = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT ?s ?label ?type WHERE {
  { ?s a rico:Mandate . BIND("Mandate" AS ?type) }
  UNION { ?s a rico:Rule . BIND("Rule" AS ?type) }
  UNION { ?s a rico:Mechanism . BIND("Mechanism" AS ?type) }
  OPTIONAL { ?s rico:title ?label }
} LIMIT 50
SPARQL;

        $mandateResult = $this->executeSparql($mandateQuery, $endpoint, $username, $password);
        if ($mandateResult && isset($mandateResult['results']['bindings'])) {
            foreach ($mandateResult['results']['bindings'] as $row) {
                $uri = $row['s']['value'];
                if (!isset($nodeIndex[$uri])) {
                    $nodeIndex[$uri] = true;
                    $nodes[] = [
                        'id'    => $uri,
                        'label' => isset($row['label']) ? $row['label']['value'] : $this->extractLabel($uri),
                        'type'  => $row['type']['value'] ?? 'Mandate',
                    ];
                }
            }
        }

        // Query FindingAid and AuthorityRecord entities
        $docTypeQuery = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT ?s ?label ?type ?described WHERE {
  { ?s a rico:FindingAid . BIND("FindingAid" AS ?type) }
  UNION { ?s a rico:AuthorityRecord . BIND("AuthorityRecord" AS ?type) }
  OPTIONAL { ?s rico:title ?label }
  OPTIONAL { ?s rico:describesOrDescribed ?described }
} LIMIT 50
SPARQL;

        $docTypeResult = $this->executeSparql($docTypeQuery, $endpoint, $username, $password);
        if ($docTypeResult && isset($docTypeResult['results']['bindings'])) {
            foreach ($docTypeResult['results']['bindings'] as $row) {
                $uri = $row['s']['value'];
                if (!isset($nodeIndex[$uri])) {
                    $nodeIndex[$uri] = true;
                    $nodes[] = [
                        'id'    => $uri,
                        'label' => isset($row['label']) ? $row['label']['value'] : $this->extractLabel($uri),
                        'type'  => $row['type']['value'] ?? 'FindingAid',
                    ];
                }
                // Link finding aids to records they describe
                if (isset($row['described'])) {
                    $descUri = $row['described']['value'];
                    if (!isset($nodeIndex[$descUri])) {
                        $nodeIndex[$descUri] = true;
                        $nodes[] = [
                            'id'    => $descUri,
                            'label' => $this->extractLabel($descUri),
                            'type'  => $this->extractTypeFromUri($descUri),
                        ];
                    }
                    $edges[] = ['source' => $uri, 'target' => $descUri, 'label' => 'describes Or Described'];
                }
            }
        }

        $nodes = $this->enrichNodesWithSlugs($nodes);

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Does this graph contain anything a user would recognise as the catalogue?
     *
     * Mandate, Rule, Mechanism, FindingAid and the like are context entities.
     * A graph made only of those describes no holdings, so it should not stop
     * the database fallback from running (#1418).
     */
    protected function hasRecordBearingNodes(array $graphData): bool
    {
        $recordTypes = [
            'RecordSet', 'Record', 'RecordPart', 'Instantiation',
            'Person', 'CorporateBody', 'Family', 'Agent', 'Group',
        ];

        foreach ($graphData['nodes'] ?? [] as $node) {
            if (in_array($node['type'] ?? '', $recordTypes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Merge two graphs, de-duplicating nodes by URI. Values from $primary win.
     */
    protected function mergeGraphData(array $primary, array $secondary): array
    {
        $nodes = $primary['nodes'] ?? [];
        $edges = $primary['edges'] ?? [];

        $seen = [];
        foreach ($nodes as $node) {
            if (isset($node['id'])) {
                $seen[$node['id']] = true;
            }
        }

        foreach ($secondary['nodes'] ?? [] as $node) {
            $id = $node['id'] ?? null;
            if ($id === null || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $nodes[] = $node;
        }

        foreach ($secondary['edges'] ?? [] as $edge) {
            $edges[] = $edge;
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Fallback: build overview graph from database (top-level fonds/collections).
     */
    protected function buildOverviewGraphFromDatabase(string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() === 'en' ? 'en' : app()->getLocale();
        $nodes = [];
        $edges = [];
        $nodeIndex = [];

        // Top-level information objects (fonds/collections - parent_id = 1 is root)
        $topLevel = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->where('io.parent_id', 1)
            ->whereNotNull(I18nFallback::col('ioi', 'title'))
            ->select('io.id', I18nFallback::col('ioi', 'title', 'title'), 'slug.slug', 'io.level_of_description_id')
            ->limit(50)
            ->get();

        foreach ($topLevel as $io) {
            $uri = $this->buildRecordUri('recordset', $io->id, $baseUri, $instanceId);
            $nodes[] = ['id' => $uri, 'label' => $io->title, 'type' => 'RecordSet', 'slug' => $io->slug];
            $nodeIndex[$uri] = true;

            // Get creators for each top-level record
            $creators = DB::table('event')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $culture, required: true))
                ->leftJoin('slug as s', 'event.actor_id', '=', 's.object_id')
                ->where('event.object_id', $io->id)
                ->whereNotNull(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
                ->select('event.actor_id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'), 's.slug')
                ->limit(5)
                ->get();

            foreach ($creators as $c) {
                $actorUri = $this->buildRecordUri('person', $c->actor_id, $baseUri, $instanceId);
                if (!isset($nodeIndex[$actorUri])) {
                    $nodeIndex[$actorUri] = true;
                    $nodes[] = ['id' => $actorUri, 'label' => $c->authorized_form_of_name, 'type' => 'Person', 'slug' => $c->slug];
                }
                $edges[] = ['source' => $actorUri, 'target' => $uri, 'label' => 'created'];
            }

            // Get repository
            $repo = DB::table('information_object as io2')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'io2.repository_id', $culture, required: true))
                ->where('io2.id', $io->id)
                ->whereNotNull('io2.repository_id')
                ->value(I18nFallback::col('ai', 'authorized_form_of_name', 'authorized_form_of_name'));

            if ($repo) {
                $repoUri = $this->buildRecordUri('corporatebody', $io->id . '-repo', $baseUri, $instanceId);
                if (!isset($nodeIndex[$repoUri])) {
                    $nodeIndex[$repoUri] = true;
                    $nodes[] = ['id' => $repoUri, 'label' => $repo, 'type' => 'CorporateBody'];
                }
                $edges[] = ['source' => $uri, 'target' => $repoUri, 'label' => 'held by'];
            }
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Fallback: build graph from AtoM database tables.
     */
    public function buildGraphFromDatabase($recordId, string $baseUri, string $instanceId): array
    {
        // SECURITY: $recordId originates from $request->input('id') and is
        // interpolated into a DB::raw() CASE expression below. Force it to an
        // integer so it can never carry SQL. Record IDs are always integers;
        // the 'overview' sentinel is branched off before this method is reached.
        $recordId = (int) $recordId;
        $culture = app()->getLocale() === 'en' ? 'en' : app()->getLocale();
        $nodes = [];
        $edges = [];
        $nodeIndex = [];

        $record = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->where('io.id', $recordId)
            ->select('io.*', I18nFallback::col('ioi', 'title', 'title'))
            ->first();

        if (!$record) {
            // Try digital_object (Instantiation)
            $digObj = DB::table('digital_object as d')
                ->leftJoin('information_object as io', 'd.object_id', '=', 'io.id')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                ->where('d.id', $recordId)
                ->select('d.*', I18nFallback::col('ioi', 'title', 'parent_title'), 'io.id as parent_id')
                ->first();

            if ($digObj) {
                // Build graph: instantiation → parent IO
                $instUri = $this->buildRecordUri('instantiation', $recordId, $baseUri, $instanceId);
                $nodes[] = ['id' => $instUri, 'label' => $digObj->name ?: 'Digital Object ' . $recordId, 'type' => 'Instantiation'];
                $nodeIndex[$instUri] = true;

                if ($digObj->parent_id) {
                    $parentUri = $this->buildRecordUri('recordset', $digObj->parent_id, $baseUri, $instanceId);
                    $nodes[] = ['id' => $parentUri, 'label' => $digObj->parent_title ?: 'Record ' . $digObj->parent_id, 'type' => 'RecordSet'];
                    $edges[] = ['source' => $parentUri, 'target' => $instUri, 'label' => 'has instantiation'];

                    // Now build the parent's full graph
                    $parentGraph = $this->buildGraphFromDatabase($digObj->parent_id, $baseUri, $instanceId);
                    foreach ($parentGraph['nodes'] as $n) {
                        if (!isset($nodeIndex[$n['id']])) { $nodes[] = $n; $nodeIndex[$n['id']] = true; }
                    }
                    $edges = array_merge($edges, $parentGraph['edges']);
                }

                $nodes = $this->enrichNodesWithSlugs($nodes);
                return ['nodes' => $nodes, 'edges' => $edges];
            }

            // Try actor
            $actor = DB::table('actor_i18n')->where('id', $recordId)->where('culture', $culture)->first();
            if ($actor) {
                $actorUri = $this->buildRecordUri('person', $recordId, $baseUri, $instanceId);
                $nodes[] = ['id' => $actorUri, 'label' => $actor->authorized_form_of_name ?: 'Actor ' . $recordId, 'type' => 'Person'];
                $nodeIndex[$actorUri] = true;

                // Find records linked to this actor via events
                $events = DB::table('event as e')
                    ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $culture))
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 'e.type_id', $culture))
                    ->where('e.actor_id', $recordId)
                    ->select('e.object_id', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ti', 'name', 'event_type'))
                    ->limit(20)
                    ->get();
                foreach ($events as $ev) {
                    $recUri = $this->buildRecordUri('recordset', $ev->object_id, $baseUri, $instanceId);
                    if (!isset($nodeIndex[$recUri])) {
                        $nodeIndex[$recUri] = true;
                        $nodes[] = ['id' => $recUri, 'label' => $ev->title ?: 'Record ' . $ev->object_id, 'type' => 'RecordSet'];
                    }
                    $edges[] = ['source' => $actorUri, 'target' => $recUri, 'label' => $ev->event_type ?: 'related'];
                }

                $nodes = $this->enrichNodesWithSlugs($nodes);
                return ['nodes' => $nodes, 'edges' => $edges];
            }

            // Try term/concept (taxonomy term)
            $term = DB::table('term_i18n')->where('id', $recordId)->where('culture', $culture)->first();
            if ($term) {
                $termUri = $this->buildRecordUri('term', $recordId, $baseUri, $instanceId);
                $nodes[] = ['id' => $termUri, 'label' => $term->name ?: 'Term ' . $recordId, 'type' => 'Concept'];
                $nodeIndex[$termUri] = true;

                // Find records linked to this term via object_term_relation
                $linked = DB::table('object_term_relation as otr')
                    ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'otr.object_id', $culture))
                    ->where('otr.term_id', $recordId)
                    ->select('otr.object_id', I18nFallback::col('ioi', 'title', 'title'))
                    ->limit(20)
                    ->get();
                foreach ($linked as $link) {
                    $recUri = $this->buildRecordUri('recordset', $link->object_id, $baseUri, $instanceId);
                    if (!isset($nodeIndex[$recUri])) {
                        $nodeIndex[$recUri] = true;
                        $nodes[] = ['id' => $recUri, 'label' => $link->title ?: 'Record ' . $link->object_id, 'type' => 'RecordSet'];
                    }
                    $edges[] = ['source' => $recUri, 'target' => $termUri, 'label' => 'about'];
                }

                $nodes = $this->enrichNodesWithSlugs($nodes);
                return ['nodes' => $nodes, 'edges' => $edges];
            }

            return ['nodes' => $nodes, 'edges' => $edges];
        }

        $recordUri = $this->buildRecordUri('recordset', $recordId, $baseUri, $instanceId);
        $nodes[] = [
            'id'    => $recordUri,
            'label' => $record->title ?: 'Record ' . $recordId,
            'type'  => 'RecordSet',
        ];
        $nodeIndex[$recordUri] = true;

        // Creators via events
        $events = DB::table('event as e')
            ->leftJoin('actor as a', 'e.actor_id', '=', 'a.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 'e.type_id', $culture))
            ->where('e.object_id', $recordId)
            ->select('a.id as actor_id', I18nFallback::col('ai', 'authorized_form_of_name', 'authorized_form_of_name'), 'e.type_id', I18nFallback::col('ti', 'name', 'event_type'))
            ->get();

        foreach ($events as $event) {
            if ($event->actor_id) {
                $actorUri = $this->buildRecordUri('person', $event->actor_id, $baseUri, $instanceId);
                if (!isset($nodeIndex[$actorUri])) {
                    $nodeIndex[$actorUri] = true;
                    $nodes[] = [
                        'id'    => $actorUri,
                        'label' => $event->authorized_form_of_name ?: 'Actor ' . $event->actor_id,
                        'type'  => 'Person',
                    ];
                }
                // Map AtoM event.type_id to canonical RiC creator predicate.
                // Creation / production / contribution → hasCreator;
                // accumulation / collection → hasAccumulator.
                $evTypeLower = strtolower($event->event_type ?: '');
                $evPredicate = match (true) {
                    str_contains($evTypeLower, 'creat'), str_contains($evTypeLower, 'product'),
                    str_contains($evTypeLower, 'contribut')
                        => 'rico:hasCreator',
                    str_contains($evTypeLower, 'accumulat'), str_contains($evTypeLower, 'collect')
                        => 'rico:hasAccumulator',
                    default => 'rico:isAssociatedWith',
                };
                $edges[] = [
                    'source' => $actorUri,
                    'target' => $recordUri,
                    'predicate' => $evPredicate,
                    'label'  => $event->event_type ?: 'related',
                ];
            }
        }

        // Subject access points
        $subjects = DB::table('object_term_relation as otr')
            ->join('term as t', 'otr.term_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $culture, required: true))
            ->join('taxonomy as tax', 't.taxonomy_id', '=', 'tax.id')
            ->where('otr.object_id', $recordId)
            ->whereIn('tax.id', [35, 42, 43]) // subjects, places, genres
            ->select('t.id as term_id', I18nFallback::col('ti', 'name', 'term_name'), 'tax.id as taxonomy_id')
            ->get();

        foreach ($subjects as $subject) {
            $termUri = $this->buildRecordUri('term', $subject->term_id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$termUri])) {
                $nodeIndex[$termUri] = true;
                $type = 'Thing';
                if ($subject->taxonomy_id == 42) {
                    $type = 'Place';
                }
                $nodes[] = [
                    'id'    => $termUri,
                    'label' => $subject->term_name ?: 'Term ' . $subject->term_id,
                    'type'  => $type,
                ];
            }
            // Subject access points - taxonomy 42 is Places, others are Subjects
            $subjPredicate = ($subject->taxonomy_id == 42)
                ? 'rico:hasOrHadLocation'
                : 'rico:hasOrHadSubject';
            $edges[] = [
                'source' => $recordUri,
                'target' => $termUri,
                'predicate' => $subjPredicate,
                'label' => 'about',
            ];
        }

        // Parent/child relations
        if (isset($record->parent_id) && $record->parent_id && $record->parent_id > 1) {
            $parent = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                ->where('io.id', $record->parent_id)
                ->select('io.id', I18nFallback::col('ioi', 'title', 'title'))
                ->first();

            if ($parent) {
                $parentUri = $this->buildRecordUri('recordset', $parent->id, $baseUri, $instanceId);
                if (!isset($nodeIndex[$parentUri])) {
                    $nodeIndex[$parentUri] = true;
                    $nodes[] = [
                        'id'    => $parentUri,
                        'label' => $parent->title ?: 'Record ' . $parent->id,
                        'type'  => 'RecordSet',
                    ];
                }
                $edges[] = [
                    'source' => $recordUri,
                    'target' => $parentUri,
                    'predicate' => 'rico:isOrWasPartOf',
                    'label' => 'part of',
                ];
            }
        }

        // RiC-O: hasCreationDate / hasAccumulationDate - temporal date modelling (rico:Date nodes)
        $dateEvents = DB::table('event as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n as ei', 'e.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 'e.type_id', $culture))
            ->where('e.object_id', $recordId)
            ->select('e.id as event_id', 'e.type_id', 'e.start_date', 'e.end_date', I18nFallback::col('ei', 'date', 'date_display'), I18nFallback::col('ti', 'name', 'event_type_name'))
            ->get();

        foreach ($dateEvents as $de) {
            $dateValue = $de->date_display ?: ($de->start_date ? substr($de->start_date, 0, 10) : null);
            if (!$dateValue) {
                continue;
            }
            $dateUri = $this->buildRecordUri('date', $de->event_id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$dateUri])) {
                $nodeIndex[$dateUri] = true;
                $nodes[] = [
                    'id'    => $dateUri,
                    'label' => $dateValue,
                    'type'  => 'Date',
                ];
            }
            // Creation events => hasCreationDate; Accumulation => hasAccumulationDate; others => hasBeginningDate.
            $datePredicate = match (true) {
                $de->type_id == 112 => 'rico:hasAccumulationDate',
                $de->type_id == 111 => 'rico:hasCreationDate',
                default             => 'rico:hasBeginningDate',
            };
            $edges[] = [
                'source' => $recordUri,
                'target' => $dateUri,
                'predicate' => $datePredicate,
                'label' => $this->humanisePredicate($datePredicate),
            ];
        }

        // RiC-O: hasOrHadHolder - map from repository_id
        if (isset($record->repository_id) && $record->repository_id) {
            $repo = DB::table('repository as r')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'r.id', $culture))
                ->where('r.id', $record->repository_id)
                ->select('r.id', I18nFallback::col('ai', 'authorized_form_of_name', 'authorized_form_of_name'))
                ->first();

            if ($repo) {
                $repoUri = $this->buildRecordUri('corporatebody', $repo->id, $baseUri, $instanceId);
                if (!isset($nodeIndex[$repoUri])) {
                    $nodeIndex[$repoUri] = true;
                    $nodes[] = [
                        'id'    => $repoUri,
                        'label' => $repo->authorized_form_of_name ?: 'Repository ' . $repo->id,
                        'type'  => 'CorporateBody',
                    ];
                }
                $edges[] = [
                    'source' => $recordUri,
                    'target' => $repoUri,
                    'predicate' => 'rico:hasOrHadHolder',
                    'label' => 'has or had holder',
                ];
            }
        }

        // RiC-O: relation-table links (only actors, IOs, repositories, terms).
        // Canonical RiC-O predicate sourced from ric_relation_meta when present;
        // falls back to a generic rico:isAssociatedWith when not.
        $relations = DB::table('relation as r')
            ->join('object as o_other', function ($j) use ($recordId) {
                $j->on(DB::raw("CASE WHEN r.subject_id = {$recordId} THEN r.object_id ELSE r.subject_id END"), '=', 'o_other.id');
            })
            ->leftJoin('ric_relation_meta as rm', 'r.id', '=', 'rm.relation_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai_s', 'r.subject_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai_o', 'r.object_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi_s', 'r.subject_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi_o', 'r.object_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti_r', 'r.type_id', $culture))
            ->where(function ($q) use ($recordId) {
                $q->where('r.subject_id', $recordId)
                  ->orWhere('r.object_id', $recordId);
            })
            ->whereIn('o_other.class_name', ['QubitActor', 'QubitInformationObject', 'QubitRepository', 'QubitTerm'])
            ->select(
                'r.id as relation_id', 'r.subject_id', 'r.object_id', 'r.type_id',
                'rm.rico_predicate', 'rm.inverse_predicate',
                'o_other.class_name as other_class',
                I18nFallback::col('ai_s', 'authorized_form_of_name', 'subject_name'),
                I18nFallback::col('ai_o', 'authorized_form_of_name', 'object_name'),
                I18nFallback::col('ioi_s', 'title', 'subject_title'),
                I18nFallback::col('ioi_o', 'title', 'object_title'),
                I18nFallback::col('ti_r', 'name', 'relation_type')
            )
            ->limit(30)
            ->get();

        foreach ($relations as $rel) {
            $isSubject = ($rel->subject_id == $recordId);
            $otherId = $isSubject ? $rel->object_id : $rel->subject_id;
            $otherName = $isSubject
                ? ($rel->object_name ?: $rel->object_title ?: null)
                : ($rel->subject_name ?: $rel->subject_title ?: null);
            if (!$otherName) continue; // Skip unresolvable entities
            $type = str_contains($rel->other_class ?? '', 'Actor') ? 'Person' : 'RecordSet';
            $otherUri = $this->buildRecordUri(strtolower($type === 'Person' ? 'person' : 'recordset'), $otherId, $baseUri, $instanceId);

            if (!isset($nodeIndex[$otherUri])) {
                $nodeIndex[$otherUri] = true;
                $nodes[] = [
                    'id'    => $otherUri,
                    'label' => $otherName,
                    'type'  => 'Person',
                ];
            }

            // Direction: from the record's perspective, if we are the subject of
            // the relation the predicate applies as-is; otherwise use the inverse.
            $predicate = $isSubject
                ? ($rel->rico_predicate ?: 'rico:isAssociatedWith')
                : ($rel->inverse_predicate ?: $rel->rico_predicate ?: 'rico:isAssociatedWith');

            $edges[] = [
                'source' => $recordUri,
                'target' => $otherUri,
                'predicate' => $predicate,
                'label'  => $rel->relation_type ?: $this->humanisePredicate($predicate),
            ];
        }

        // RiC-native entities (Activities, Places, Rules, Instantiations)
        $ricEntityService = new \AhgRic\Services\RicEntityService($culture);
        $ricEntities = $ricEntityService->getEntitiesForRecord($recordId);

        // Activities
        foreach ($ricEntities['activities'] ?? [] as $act) {
            $actUri = $this->buildRecordUri('activity', $act->id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$actUri])) {
                $nodeIndex[$actUri] = true;
                $nodes[] = [
                    'id'    => $actUri,
                    'label' => $act->name ?: ($act->date_display ? ucfirst($act->type_id ?? 'Activity') . ' (' . $act->date_display . ')' : 'Activity #' . $act->id),
                    'type'  => 'Activity',
                ];
            }
            $edges[] = [
                'source' => $actUri,
                'target' => $recordUri,
                'predicate' => 'rico:resultsOrResultedIn',
                'label' => 'results in',
            ];
        }

        // Places
        foreach ($ricEntities['places'] ?? [] as $place) {
            $placeUri = $this->buildRecordUri('place', $place->id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$placeUri])) {
                $nodeIndex[$placeUri] = true;
                $nodes[] = [
                    'id'    => $placeUri,
                    'label' => $place->name ?: 'Place #' . $place->id,
                    'type'  => 'Place',
                ];
            }
            $edges[] = [
                'source' => $recordUri,
                'target' => $placeUri,
                'predicate' => 'rico:hasOrHadLocation',
                'label' => 'has or had location',
            ];
        }

        // Rules
        foreach ($ricEntities['rules'] ?? [] as $rule) {
            $ruleUri = $this->buildRecordUri('rule', $rule->id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$ruleUri])) {
                $nodeIndex[$ruleUri] = true;
                $nodes[] = [
                    'id'    => $ruleUri,
                    'label' => $rule->title ?: 'Rule #' . $rule->id,
                    'type'  => 'Rule',
                ];
            }
            $edges[] = [
                'source' => $recordUri,
                'target' => $ruleUri,
                'predicate' => 'rico:isOrWasRegulatedBy',
                'label' => 'is or was regulated by',
            ];
        }

        // Instantiations
        foreach ($ricEntities['instantiations'] ?? [] as $inst) {
            $instUri = $this->buildRecordUri('instantiation', $inst->id, $baseUri, $instanceId);
            if (!isset($nodeIndex[$instUri])) {
                $nodeIndex[$instUri] = true;
                $nodes[] = [
                    'id'    => $instUri,
                    'label' => $inst->title ?: ($inst->mime_type ? 'Instantiation (' . $inst->mime_type . ')' : 'Instantiation #' . $inst->id),
                    'type'  => 'Instantiation',
                ];
            }
            $edges[] = [
                'source' => $recordUri,
                'target' => $instUri,
                'predicate' => 'rico:hasInstantiation',
                'label' => 'has instantiation',
            ];
        }

        // RiC-native relations (with ric_relation_meta) that link to non-RiC entities
        $ricRelations = DB::table('relation as r')
            ->join('ric_relation_meta as rm', 'r.id', '=', 'rm.relation_id')
            ->where(function ($q) use ($recordId) {
                $q->where('r.subject_id', $recordId)->orWhere('r.object_id', $recordId);
            })
            ->select('r.subject_id', 'r.object_id', 'rm.rico_predicate', 'rm.dropdown_code')
            ->limit(30)
            ->get();

        foreach ($ricRelations as $rr) {
            $otherId = ($rr->subject_id == $recordId) ? $rr->object_id : $rr->subject_id;
            $otherClassName = DB::table('object')->where('id', $otherId)->value('class_name');
            // Skip entities we already added above
            if (in_array($otherClassName, ['RicActivity', 'RicPlace', 'RicRule', 'RicInstantiation'])) continue;

            $otherName = $ricEntityService->resolveEntityName($otherId);
            $otherType = match ($otherClassName) {
                'QubitActor' => 'Person',
                'QubitInformationObject' => 'RecordSet',
                'QubitRepository' => 'CorporateBody',
                'QubitFunctionObject' => 'Function',
                default => $otherClassName ?? 'Entity',
            };
            $otherUri = $this->buildRecordUri(strtolower($otherType), $otherId, $baseUri, $instanceId);

            if (!isset($nodeIndex[$otherUri])) {
                $nodeIndex[$otherUri] = true;
                $nodes[] = ['id' => $otherUri, 'label' => $otherName, 'type' => $otherType];
            }
            $predicate = $rr->rico_predicate ?: 'rico:isAssociatedWith';
            $label = $this->humanisePredicate($predicate);
            if ($rr->subject_id == $recordId) {
                $edges[] = [
                    'source' => $recordUri,
                    'target' => $otherUri,
                    'predicate' => $predicate,
                    'label' => $label,
                ];
            } else {
                $edges[] = [
                    'source' => $otherUri,
                    'target' => $recordUri,
                    'predicate' => $predicate,
                    'label' => $label,
                ];
            }
        }

        // RiC-O: describesOrDescribed - finding aid references
        if (Schema::hasTable('finding_aid')) {
            $findingAids = DB::table('finding_aid')
                ->where('information_object_id', $recordId)
                ->select('id', 'name')
                ->limit(10)
                ->get();

            foreach ($findingAids as $fa) {
                $faUri = $this->buildRecordUri('findingaid', $fa->id, $baseUri, $instanceId);
                if (!isset($nodeIndex[$faUri])) {
                    $nodeIndex[$faUri] = true;
                    $nodes[] = [
                        'id'    => $faUri,
                        'label' => $fa->name ?: 'Finding Aid ' . $fa->id,
                        'type'  => 'FindingAid',
                    ];
                }
                $edges[] = ['source' => $faUri, 'target' => $recordUri, 'label' => 'describes Or Described'];
            }
        }

        $nodes = $this->enrichNodesWithSlugs($nodes);

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    // =========================================================================
    // RiC Semantic Search
    // =========================================================================

    /**
     * Semantic Search - full page.
     */
    public function semanticSearch()
    {
        $config = $this->getFusekiConfig();
        $searchApiUrl = $config['ric_search_api'] ?? config('services.ric.search_api', 'http://localhost:5001/api');

        return view('ahg-ric::semantic-search', compact('searchApiUrl'));
    }
}
