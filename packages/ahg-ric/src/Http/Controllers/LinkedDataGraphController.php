<?php

/**
 * LinkedDataGraphController - RiC linked-data API graph endpoints: SPARQL, entity graph by URI and SHACL validation
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 */

namespace AhgRic\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * RiC linked-data API graph endpoints: SPARQL, entity graph by URI and SHACL validation
 *
 * Split out of LinkedDataApiController (shared code in LinkedDataApiControllerBase).
 */
class LinkedDataGraphController extends LinkedDataApiControllerBase
{
    /**
     * GET /api/ric/v1/sparql
     * Execute SPARQL query against triplestore
     */
    public function sparql(Request $request): JsonResponse
    {
        $query = $request->get('query');
        
        if (!$query) {
            return response()->json([
                'error' => 'SPARQL query required',
                'example' => 'SELECT ?s ?p ?o WHERE { ?s ?p ?o } LIMIT 10',
            ], 400);
        }
        if ($no = \AhgRic\Support\SparqlGuard::refusal((string) $query)) {
            return response()->json(['error' => $no[1]], $no[0]);
        }

        // Sanitize and execute query
        $result = $this->executeSparql($query);

        return response()->json([
            '@context' => [
                'ric' => 'https://www.ica.org/standards/RiC/ontology#',
                'results' => 'http://www.w3.org/2005/sparql-results#',
            ],
            'sparql' => $query,
            'results' => $result,
        ]);
    }

    /**
     * Execute SPARQL query
     */
    private function executeSparql(string $query): array
    {
        $endpoint = \AhgRic\Support\FusekiEndpoint::storeBase();
        $url = \AhgRic\Support\TripleStore::queryUrl($endpoint, '/sparql');
        $query = \AhgRic\Support\TripleStore::scope($query); // #1518

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'query' => $query,
                'format' => 'json',
            ]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return ['error' => 'SPARQL query failed', 'http_code' => $httpCode];
        }

        $data = json_decode($response, true);

        return [
            'bindings' => $data['results']['bindings'] ?? [],
            'head' => $data['head']['vars'] ?? [],
        ];
    }

    /**
     * GET /api/ric/v1/graph
     * Returns an OpenRiC Subgraph rooted at the given entity URI, per
     * the OpenRiC Viewing API spec §4.7. Shape matches graph-primitives.md §3:
     *   { @context, @type: "openric:Subgraph", openric:root, openric:depth,
     *     openric:nodes, openric:edges }
     */
    public function graph(Request $request): JsonResponse
    {
        $uri = $request->get('uri');
        $depth = max(1, min((int) $request->get('depth', 1), 3));

        if (!$uri) {
            return response()->json([
                'error' => 'uri parameter required',
                'example' => '/api/ric/v1/graph?uri=' . url('/informationobject/my-fonds'),
            ], 400);
        }

        // Parse URI → entity type + key. URL shape: <base>/<type>/<id-or-slug>.
        $path = rtrim((string) parse_url($uri, PHP_URL_PATH), '/');
        $parts = $path ? array_values(array_filter(explode('/', $path), 'strlen')) : [];
        if (count($parts) < 2) {
            return response()->json(['error' => 'uri must point to a single entity (shape: /<type>/<id-or-slug>)'], 400);
        }
        $lastSegment = $parts[count($parts) - 1];
        $entityType  = $parts[count($parts) - 2];

        $ricController = new \AhgRic\Controllers\RicController();
        // {base}/{type}/{id}, the same identifiers as the RiC API and resolver.
        $instanceId = '';
        $baseUri = rtrim((string) config('ric.base_uri'), '/');

        // Dispatch by entity type from the URI.
        $graph = null;
        switch ($entityType) {
            case 'informationobject':
            case 'record':
            case 'recordset':
                $recordId = ctype_digit($lastSegment)
                    ? (int) $lastSegment
                    : (int) \AhgCore\Models\Slug::idFor($lastSegment);
                if ($recordId) {
                    \AhgRic\Support\RicDisclosure::guard($recordId);
                    $graph = $ricController->buildGraphFromDatabase($recordId, $baseUri, $instanceId);
                }
                break;

            case 'actor':
            case 'person':
            case 'corporatebody':
            case 'family':
                $actorId = ctype_digit($lastSegment)
                    ? (int) $lastSegment
                    : (int) \AhgCore\Models\Slug::idFor($lastSegment);
                if ($actorId) {
                    \AhgRic\Support\RicDisclosure::guard($actorId);
                    $graph = $this->buildAgentGraph($actorId, $baseUri, $instanceId);
                }
                break;

            case 'repository':
                $repoId = ctype_digit($lastSegment)
                    ? (int) $lastSegment
                    : (int) \AhgCore\Models\Slug::idFor($lastSegment);
                if ($repoId) {
                    \AhgRic\Support\RicDisclosure::guard($repoId);
                    $graph = $this->buildRepositoryGraph($repoId, $baseUri, $instanceId);
                }
                break;

            case 'place':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildPlaceGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;

            case 'activity':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildActivityGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;

            case 'rule':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildRuleGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;

            case 'instantiation':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildInstantiationGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;

            case 'term':
            case 'thing':
            case 'concept':
            case 'subject':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildTermGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;

            case 'date':
            case 'event':
                if (ctype_digit($lastSegment)) {
                    $graph = $this->buildDateGraph((int) $lastSegment, $baseUri, $instanceId);
                }
                break;
        }

        if (!$graph || empty($graph['nodes'])) {
            return response()->json(['error' => "no entity found for uri {$uri}"], 404);
        }
        // Records the visitor may not see are dropped from every graph, with their edges.
        $graph = \AhgRic\Support\RicDisclosure::graph($graph);
        $graph = $this->canonicalise($graph, $baseUri);

        // Per graph-primitives.md §6 invariant 1: openric:root MUST appear in nodes.
        // buildGraphFromDatabase always places the root node first, so its id is
        // the authoritative root URI for the invariant check.
        $nodes = $graph['nodes'] ?? [];
        $rootUri = $nodes[0]['id'] ?? $uri;

        return response()->json([
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@type' => 'openric:Subgraph',
            'openric:root' => $rootUri,
            'openric:depth' => $depth,
            'openric:nodes' => $nodes,
            'openric:edges' => $graph['edges'] ?? [],
        ], 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * Graph Primitives 3.2 and invariant 7 (OpenRiC probe, 1 January 2027):
     * a node for a record, agent or repository carries the @id the Viewing API
     * gives that entity ({base}/informationobject/{slug}, /actor/{slug},
     * /repository/{slug}), not the builders' {base}/recordset/{id} form, and
     * every type is a prefixed RiC-O or OpenRiC class. The builders keep their
     * short forms because the admin graph views style by them.
     */
    private function canonicalise(array $graph, string $baseUri): array
    {
        $records = ['recordset', 'record', 'recordpart', 'informationobject'];
        $agents = ['person', 'corporatebody', 'family', 'actor', 'agent'];
        $parse = function (string $id) use ($baseUri): ?array {
            if (! str_starts_with($id, $baseUri . '/')) {
                return null;
            }
            $p = explode('/', substr($id, strlen($baseUri) + 1));

            return count($p) === 2 && ctype_digit($p[1]) ? [$p[0], (int) $p[1]] : null;
        };

        $ids = [];
        foreach ($graph['nodes'] ?? [] as $n) {
            if (($p = $parse((string) $n['id'])) && in_array($p[0], [...$records, ...$agents], true)) {
                $ids[] = $p[1];
            }
        }
        $slugs = $ids ? \DB::table('slug')->whereIn('object_id', $ids)->pluck('slug', 'object_id')->all() : [];
        $classes = $ids ? \DB::table('object')->whereIn('id', $ids)->pluck('class_name', 'id')->all() : [];

        $map = [];
        foreach ($graph['nodes'] ?? [] as $i => $n) {
            $old = (string) $n['id'];
            if ($p = $parse($old)) {
                [$seg, $id] = $p;
                $key = $slugs[$id] ?? $id;
                if (in_array($seg, $records, true)) {
                    $map[$old] = $baseUri . '/informationobject/' . $key;
                } elseif (in_array($seg, $agents, true)) {
                    $map[$old] = $baseUri . '/' . (($classes[$id] ?? '') === 'QubitRepository' ? 'repository' : 'actor') . '/' . $key;
                }
            }
            $type = (string) ($n['type'] ?? '');
            if ($type === 'CorporateBody' && str_starts_with($map[$old] ?? '', $baseUri . '/repository/')) {
                $n['openric:role'] = 'repository';
            }
            if (in_array($type, ['Concept', 'FindingAid'], true)) {
                $n['openric:localType'] ??= $type === 'Concept' ? 'concept' : 'finding aid';
            }
            $n['type'] = str_contains($type, ':') ? $type : match ($type) {
                'Function' => 'openricx:Function',
                'Concept', '' => 'rico:Thing',
                'FindingAid' => 'rico:Record',
                default => 'rico:' . $type,
            };
            $n['id'] = $map[$old] ?? $old;
            $graph['nodes'][$i] = $n;
        }
        foreach ($graph['edges'] ?? [] as $i => $e) {
            $graph['edges'][$i]['source'] = $map[$e['source']] ?? $e['source'];
            $graph['edges'][$i]['target'] = $map[$e['target']] ?? $e['target'];
        }

        return $graph;
    }

    /**
     * POST /api/ric/v1/validate
     * Validate RIC-O entity against SHACL shapes
     */
    public function validate(Request $request): JsonResponse
    {
        $entity = $request->input('entity');
        $type = $request->input('type', 'unknown');

        if (!$entity) {
            return response()->json(['error' => 'entity required'], 400);
        }

        $result = $this->validator->validateBeforeSave($entity, $type);

        return response()->json([
            'valid' => $result['valid'],
            'errors' => $result['errors'],
            'warnings' => $result['warnings'],
        ]);
    }

    // ========================================================================
    // Subgraph builders for non-record root URIs. Each returns a minimal
    // {nodes: [...], edges: [...]} dict; the root node is always first.
    // ========================================================================

    private function buildAgentGraph(int $actorId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $actor = \DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as i18n', 'a.id', $culture))
            ->where('a.id', $actorId)
            ->select('a.id', I18nFallback::col('i18n', 'authorized_form_of_name', 'name'))
            ->first();
        if (!$actor) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/person/' . $actorId;
        $nodes = [['id' => $rootUri, 'label' => $actor->name ?: 'Agent ' . $actorId, 'type' => 'Person']];
        $edges = [];
        $seen = [$rootUri => true];

        // Records linked via event (creator/accumulator).
        $events = \DB::table('event as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'e.object_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 'e.type_id', $culture))
            ->where('e.actor_id', $actorId)
            ->select('e.object_id', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ti', 'name', 'event_type'))
            ->limit(25)
            ->get();
        foreach ($events as $ev) {
            if (!$ev->object_id) continue;
            $recUri = $baseUri . '/recordset/' . $ev->object_id;
            if (!isset($seen[$recUri])) {
                $seen[$recUri] = true;
                $nodes[] = ['id' => $recUri, 'label' => $ev->title ?: 'Record ' . $ev->object_id, 'type' => 'RecordSet'];
            }
            $predicate = match (true) {
                str_contains(strtolower($ev->event_type ?? ''), 'creat'),
                str_contains(strtolower($ev->event_type ?? ''), 'product')
                    => 'rico:hasCreator',
                str_contains(strtolower($ev->event_type ?? ''), 'accumulat')
                    => 'rico:hasAccumulator',
                default => 'rico:isRelatedTo',
            };
            $edges[] = [
                'source' => $rootUri, 'target' => $recUri,
                'predicate' => $predicate, 'label' => $ev->event_type ?: 'related',
            ];
        }

        // Records linked via relation table (with ric_relation_meta predicates where available).
        $rels = \DB::table('relation as r')
            ->leftJoin('ric_relation_meta as rm', 'r.id', '=', 'rm.relation_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi_o', 'r.object_id', $culture))
            ->leftJoin('object as o_o', 'r.object_id', '=', 'o_o.id')
            ->where('r.subject_id', $actorId)
            ->whereIn('o_o.class_name', ['QubitInformationObject'])
            ->select('r.object_id', I18nFallback::col('ioi_o', 'title', 'title'), 'rm.rico_predicate')
            ->limit(15)
            ->get();
        foreach ($rels as $rel) {
            $recUri = $baseUri . '/recordset/' . $rel->object_id;
            if (!isset($seen[$recUri])) {
                $seen[$recUri] = true;
                $nodes[] = ['id' => $recUri, 'label' => $rel->title ?: 'Record ' . $rel->object_id, 'type' => 'RecordSet'];
            }
            $edges[] = [
                'source' => $rootUri, 'target' => $recUri,
                'predicate' => $rel->rico_predicate ?: 'rico:isRelatedTo',
                'label' => 'associated with',
            ];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    private function buildRepositoryGraph(int $repoId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $repo = \DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as i18n', 'a.id', $culture))
            ->where('a.id', $repoId)
            ->select('a.id', I18nFallback::col('i18n', 'authorized_form_of_name', 'name'))
            ->first();
        if (!$repo) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/corporatebody/' . $repoId;
        $nodes = [['id' => $rootUri, 'label' => $repo->name ?: 'Repository ' . $repoId, 'type' => 'CorporateBody']];
        $edges = [];
        $seen = [$rootUri => true];

        $holdings = \DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->where('io.repository_id', $repoId)
            ->select('io.id', I18nFallback::col('ioi', 'title', 'title'))
            ->limit(25)
            ->get();
        foreach ($holdings as $h) {
            $recUri = $baseUri . '/recordset/' . $h->id;
            if (!isset($seen[$recUri])) {
                $seen[$recUri] = true;
                $nodes[] = ['id' => $recUri, 'label' => $h->title ?: 'Record ' . $h->id, 'type' => 'RecordSet'];
            }
            $edges[] = [
                'source' => $rootUri, 'target' => $recUri,
                'predicate' => 'rico:isOrWasHolderOf', 'label' => 'has holding',
            ];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    private function buildPlaceGraph(int $placeId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $place = \DB::table('ric_place as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
            ->where('p.id', $placeId)
            ->select('p.id', 'p.parent_id', I18nFallback::col('i18n', 'name', 'name'))
            ->first();
        if (!$place) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/place/' . $placeId;
        $nodes = [['id' => $rootUri, 'label' => $place->name ?: 'Place ' . $placeId, 'type' => 'Place']];
        $edges = [];
        $seen = [$rootUri => true];

        // Parent place
        if ($place->parent_id) {
            $parent = \DB::table('ric_place as p')
                ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
                ->where('p.id', $place->parent_id)
                ->select('p.id', I18nFallback::col('i18n', 'name', 'name'))->first();
            if ($parent) {
                $parentUri = $baseUri . '/place/' . $parent->id;
                $nodes[] = ['id' => $parentUri, 'label' => $parent->name ?: 'Place ' . $parent->id, 'type' => 'Place'];
                $seen[$parentUri] = true;
                $edges[] = ['source' => $rootUri, 'target' => $parentUri, 'predicate' => 'rico:isOrWasPartOf', 'label' => 'part of'];
            }
        }

        // Child places
        $children = \DB::table('ric_place as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
            ->where('p.parent_id', $placeId)
            ->select('p.id', I18nFallback::col('i18n', 'name', 'name'))
            ->limit(15)
            ->get();
        foreach ($children as $c) {
            $cUri = $baseUri . '/place/' . $c->id;
            if (isset($seen[$cUri])) continue;
            $seen[$cUri] = true;
            $nodes[] = ['id' => $cUri, 'label' => $c->name ?: 'Place ' . $c->id, 'type' => 'Place'];
            $edges[] = ['source' => $cUri, 'target' => $rootUri, 'predicate' => 'rico:isOrWasPartOf', 'label' => 'part of'];
        }

        // Activities at this place
        $activities = \DB::table('ric_activity as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n as i18n', 'a.id', $culture))
            ->where('a.place_id', $placeId)
            ->select('a.id', 'a.type_id', I18nFallback::col('i18n', 'name', 'name'))
            ->limit(15)
            ->get();
        foreach ($activities as $a) {
            $aUri = $baseUri . '/activity/' . $a->id;
            if (isset($seen[$aUri])) continue;
            $seen[$aUri] = true;
            $nodes[] = ['id' => $aUri, 'label' => $a->name ?: ucfirst($a->type_id ?? 'Activity'), 'type' => 'Activity'];
            $edges[] = ['source' => $aUri, 'target' => $rootUri, 'predicate' => 'rico:hasOrHadLocation', 'label' => 'at'];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    private function buildActivityGraph(int $activityId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $act = \DB::table('ric_activity as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n as i18n', 'a.id', $culture))
            ->where('a.id', $activityId)
            ->select('a.id', 'a.type_id', 'a.place_id', I18nFallback::col('i18n', 'name', 'name'))->first();
        if (!$act) return ['nodes' => [], 'edges' => []];

        $shortType = match (strtolower($act->type_id ?? '')) {
            'production', 'creation', 'contribution' => 'Production',
            'accumulation', 'collection' => 'Accumulation',
            default => 'Activity',
        };
        $rootUri = $baseUri . '/activity/' . $activityId;
        $nodes = [['id' => $rootUri, 'label' => $act->name ?: ucfirst($act->type_id ?? 'Activity'), 'type' => $shortType]];
        $edges = [];
        $seen = [$rootUri => true];

        // Linked Place
        if ($act->place_id) {
            $place = \DB::table('ric_place as p')
                ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
                ->where('p.id', $act->place_id)
                ->select('p.id', I18nFallback::col('i18n', 'name', 'name'))->first();
            if ($place) {
                $pUri = $baseUri . '/place/' . $place->id;
                $nodes[] = ['id' => $pUri, 'label' => $place->name ?: 'Place ' . $place->id, 'type' => 'Place'];
                $seen[$pUri] = true;
                $edges[] = ['source' => $rootUri, 'target' => $pUri, 'predicate' => 'rico:hasOrHadLocation', 'label' => 'at'];
            }
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    private function buildRuleGraph(int $ruleId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $rule = \DB::table('ric_rule as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n as i18n', 'r.id', $culture))
            ->where('r.id', $ruleId)
            ->select('r.id', I18nFallback::col('i18n', 'title', 'title'))->first();
        if (!$rule) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/rule/' . $ruleId;
        return [
            'nodes' => [['id' => $rootUri, 'label' => $rule->title ?: 'Rule ' . $ruleId, 'type' => 'Rule']],
            'edges' => [],
        ];
    }

    private function buildInstantiationGraph(int $instId, string $baseUri, string $instanceId): array
    {
        $culture = app()->getLocale() ?: 'en';
        $inst = \DB::table('ric_instantiation as ri')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n as i18n', 'ri.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'ri.record_id', $culture))
            ->where('ri.id', $instId)
            ->select('ri.id', 'ri.record_id', 'ri.mime_type', I18nFallback::col('i18n', 'title', 'title'), I18nFallback::col('io_i18n', 'title', 'record_title'))
            ->first();
        if (!$inst) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/instantiation/' . $instId;
        $nodes = [[
            'id' => $rootUri,
            'label' => $inst->title ?: ($inst->mime_type ? 'Instantiation (' . $inst->mime_type . ')' : 'Instantiation ' . $instId),
            'type' => 'Instantiation',
        ]];
        $edges = [];
        if ($inst->record_id) {
            $recUri = $baseUri . '/recordset/' . $inst->record_id;
            $nodes[] = [
                'id' => $recUri,
                'label' => $inst->record_title ?: 'Record ' . $inst->record_id,
                'type' => 'RecordSet',
            ];
            $edges[] = [
                'source' => $recUri, 'target' => $rootUri,
                'predicate' => 'rico:hasOrHadInstantiation', 'label' => 'has instantiation',
            ];
        }
        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Build a subgraph rooted at a Term (rico:Thing / Concept / Subject).
     *
     * Returns: the term, its parent term (if any), up to 10 sibling terms,
     * and up to 20 records tagged with this term.
     */
    private function buildTermGraph(int $termId, string $baseUri, string $instanceId): array
    {
        $term = DB::table('term')
            ->leftJoin('term_i18n', function ($j) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', 'en');
            })
            ->where('term.id', $termId)
            ->select('term.id', 'term.taxonomy_id', 'term.parent_id', 'term_i18n.name')
            ->first();
        if (!$term) return ['nodes' => [], 'edges' => []];

        $rootUri = $baseUri . '/term/' . $termId;
        $nodes = [[
            'id' => $rootUri,
            'label' => $term->name ?: 'Term ' . $termId,
            'type' => 'Thing',
        ]];
        $edges = [];

        // Parent term.
        if ($term->parent_id) {
            $parent = DB::table('term')
                ->leftJoin('term_i18n', function ($j) {
                    $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', 'en');
                })
                ->where('term.id', $term->parent_id)
                ->select('term.id', 'term_i18n.name')
                ->first();
            if ($parent) {
                $parentUri = $baseUri . '/term/' . $parent->id;
                $nodes[] = [
                    'id' => $parentUri,
                    'label' => $parent->name ?: 'Term ' . $parent->id,
                    'type' => 'Thing',
                ];
                $edges[] = [
                    'source' => $rootUri, 'target' => $parentUri,
                    'predicate' => 'skos:broader', 'label' => 'broader',
                ];
            }
        }

        // Records tagged with this term (via object_term_relation).
        $records = DB::table('object_term_relation as otr')
            ->join('information_object as io', 'otr.object_id', '=', 'io.id')
            ->leftJoin('information_object_i18n as io_i18n', function ($j) {
                $j->on('io.id', '=', 'io_i18n.id')->where('io_i18n.culture', 'en');
            })
            ->where('otr.term_id', $termId)
            ->select('io.id', 'io_i18n.title')
            ->limit(20)
            ->get();

        foreach ($records as $r) {
            $recUri = $baseUri . '/recordset/' . $r->id;
            $nodes[] = [
                'id' => $recUri,
                'label' => $r->title ?: 'Record ' . $r->id,
                'type' => 'RecordSet',
            ];
            $edges[] = [
                'source' => $recUri, 'target' => $rootUri,
                'predicate' => 'rico:hasOrHadSubject', 'label' => 'has subject',
            ];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Build a subgraph for a date / event entity. Shape:
     *   date-node  ←(rico:hasBeginningDate/hasEndDate/hasDate)-  parent entity
     * where the parent is the information_object (event.object_id) or the
     * actor (event.actor_id) the date is attached to. Uses the event's
     * type term for the predicate label (Creation, Birth, Death, etc.).
     */
    private function buildDateGraph(int $eventId, string $baseUri, string $instanceId): array
    {
        $event = DB::table('event as e')
            ->leftJoin('term_i18n as ti', function ($j) {
                $j->on('e.type_id', '=', 'ti.id')->where('ti.culture', 'en');
            })
            ->where('e.id', $eventId)
            ->select('e.id', 'e.object_id', 'e.actor_id', 'e.start_date', 'e.end_date',
                    'e.type_id', 'ti.name as type_name')
            ->first();
        if (!$event) return ['nodes' => [], 'edges' => []];

        // Human label for the date node.
        $start = $event->start_date ?: '';
        $end   = $event->end_date ?: '';
        $dateLabel = trim(($start && $end && $start !== $end) ? "{$start} - {$end}" : ($start ?: $end ?: ('Date ' . $event->id)));
        $typeLabel = $event->type_name ?: 'Date';
        $fullLabel = $typeLabel . ($dateLabel ? ": {$dateLabel}" : '');

        $rootUri = $baseUri . '/date/' . $event->id;
        $nodes = [[
            'id' => $rootUri,
            'label' => $fullLabel,
            'type' => 'Date',
        ]];
        $edges = [];

        // Choose predicate based on the type name (best-effort mapping).
        $typeLc = strtolower((string) $event->type_name);
        $predicate = match (true) {
            str_contains($typeLc, 'birth')         => 'rico:hasBirthDate',
            str_contains($typeLc, 'death')         => 'rico:hasDeathDate',
            str_contains($typeLc, 'creation')      => 'rico:hasCreationDate',
            str_contains($typeLc, 'accumulation')  => 'rico:hasAccumulationDate',
            default                                => 'rico:isAssociatedWithDate',
        };
        $edgeLabel = strtolower(preg_replace('/([A-Z])/', ' $1', substr($predicate, 5)));

        // Attach the parent information_object, if any.
        if ($event->object_id) {
            $io = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i18n', function ($j) {
                    $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', 'en');
                })
                ->where('io.id', $event->object_id)
                ->select('io.id', 'i18n.title')
                ->first();
            if ($io) {
                $ioUri = $baseUri . '/recordset/' . $io->id;
                $nodes[] = [
                    'id' => $ioUri,
                    'label' => $io->title ?: 'Record ' . $io->id,
                    'type' => 'RecordSet',
                ];
                $edges[] = [
                    'source' => $ioUri, 'target' => $rootUri,
                    'predicate' => $predicate, 'label' => trim($edgeLabel),
                ];
            }
        }

        // Attach the parent actor, if any.
        if ($event->actor_id) {
            $actor = DB::table('actor as a')
                ->leftJoin('actor_i18n as ai', function ($j) {
                    $j->on('a.id', '=', 'ai.id')->where('ai.culture', 'en');
                })
                ->where('a.id', $event->actor_id)
                ->select('a.id', 'ai.authorized_form_of_name as name')
                ->first();
            if ($actor) {
                $actorUri = $baseUri . '/actor/' . $actor->id;
                $nodes[] = [
                    'id' => $actorUri,
                    'label' => $actor->name ?: 'Actor ' . $actor->id,
                    'type' => 'Agent',
                ];
                $edges[] = [
                    'source' => $actorUri, 'target' => $rootUri,
                    'predicate' => $predicate, 'label' => trim($edgeLabel),
                ];
            }
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }
}
