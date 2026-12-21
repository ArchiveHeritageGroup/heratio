<?php

/**
 * LinkedDataApiController - RiC linked-data API reads: list and show agents, records, functions, repositories, places, rules, activities and instantiations, record-set export, vocabularies, relations, hierarchy, autocomplete, entity info and revisions, thumbnails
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
use AhgCore\Models\Repository;
use AhgCore\Support\I18nFallback;

/**
 * RiC linked-data API reads: list and show agents, records, functions, repositories, places, rules, activities and instantiations, record-set export, vocabularies, relations, hierarchy, autocomplete, entity info and revisions, thumbnails
 *
 * Split out of LinkedDataApiController (shared code in LinkedDataApiControllerBase).
 */
class LinkedDataApiController extends LinkedDataApiControllerBase
{
    /** What the API calls an agent: accounts, donors and rights holders are actors too, but not agents. */
    private const AGENT_CLASSES = ['QubitActor', 'QubitRepository'];

    /** The unnamed root actor and root repository every install has. */
    private const ROOT_AGENTS = [3, Repository::ROOT_ID];

    private static function pluralEntityType(string $singular): string
    {
        static $plural = null;
        $plural ??= array_flip(self::SINGULAR);
        return $plural[$singular] ?? "{$singular}s";
    }

    /**
     * GET /api/ric/v1/agents
     * List all agents (persons, corporate bodies, families)
     */
    public function listAgents(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $limit = min($request->get('limit', 50), 200);
        $type = $request->get('type'); // person, corporate body, family

        // Culture filter - accept ?culture=fr|nl|de|etc.; fall back to app locale.
        $culture = $this->resolveCulture($request);
        $query = \DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as i18n', 'a.id', $culture))
            ->leftJoin('term as at', 'a.entity_type_id', '=', 'at.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as at_i18n', 'at.id', $culture))
            ->leftJoin('slug', 'a.id', '=', 'slug.object_id')
            ->join('object as ao', 'ao.id', '=', 'a.id')
            ->whereIn('ao.class_name', self::AGENT_CLASSES)
            ->whereNotIn('a.id', self::ROOT_AGENTS)
            ->select([
                'a.id',
                'slug.slug',
                'a.entity_type_id',
                I18nFallback::col('i18n', 'authorized_form_of_name', 'name'),
                I18nFallback::col('at_i18n', 'name', 'type'),
            ]);

        // Guests must not see draft / embargoed authority records.
        \AhgCore\Services\AclService::addActorVisibilityCriteria($query, 'a.id');

        if ($type) {
            $query->where('at_i18n.name', $type);
        }

        $total = $query->count();
        $agents = $query
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = array_map(fn($a) => [
            '@id' => url('/actor/' . $a->slug),
            '@type' => 'rico:' . ($a->type ?? 'Agent'),
            'rico:name' => $a->name,
        ], $agents->toArray());

        return response()->json([
            '@context' => 'https://www.ica.org/standards/RiC/ontology',
            '@type' => 'rico:AgentList',
            'ric:total' => $total,
            'ric:page' => $page,
            'ric:limit' => $limit,
            'ric:items' => $items,
        ]);
    }

    /**
     * GET /api/ric/v1/agents/{slug}
     * Get single agent as RIC-O JSON-LD
     */
    public function showAgent(string $slug): JsonResponse
    {
        $actor = \DB::table('actor')
            ->join('slug', 'actor.id', '=', 'slug.object_id')
            ->join('object', 'object.id', '=', 'actor.id')
            ->whereIn('object.class_name', self::AGENT_CLASSES)
            ->whereNotIn('actor.id', self::ROOT_AGENTS)
            ->where('slug.slug', $slug)
            ->select('actor.*')
            ->first();

        if (!$actor || \AhgRic\Support\RicDisclosure::hidden([(int) $actor->id])) {
            return response()->json(['error' => 'Agent not found'], 404);
        }

        $ric = $this->serializer->serializeAgent($actor->id);
        $ric = $this->serializer->addIscapCompliance($ric, $actor->id, 'actor');

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
            'Vary' => 'Accept',
        ]);
    }

    /**
     * GET /api/ric/v1/records
     * List all records (information objects)
     */
    public function listRecords(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $limit = min($request->get('limit', 50), 200);
        $level = $request->get('level'); // fonds, series, file, item
        $culture = $this->resolveCulture($request);

        // Filter every _i18n join by culture - without this, one IO row with
        // three translations appears three times (a regression seen in v0.2.x).
        $query = \DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->leftJoin('term as level', 'io.level_of_description_id', '=', 'level.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as level_i18n', 'level.id', $culture))
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->select([
                'io.id',
                'slug.slug',
                'io.identifier',
                I18nFallback::col('i18n', 'title', 'title'),
                I18nFallback::col('level_i18n', 'name', 'level'),
            ]);

        // Guests must not see draft (unpublished) descriptions.
        \AhgCore\Services\AclService::addFilterDraftsCriteria($query, 'io.id');
        // Nor anything else the shared gate withholds from non-staff: embargo, security
        // classification, ICIP restriction, ODRL 'use' prohibition, another tenant's records.
        // Applied before the count, so ric:total matches what the list returns.
        if (! \AhgRic\Support\RicDisclosure::seesAll()) {
            $gate = app(\AhgCore\Services\DisclosureGate::class);
            $gate->wherePublished($query, 'io');
            $gate->excludeRestricted($query, 'io.id');
        }
        // #1388 - nor records tagged with a restricted community-protocol term.
        \AhgCore\Services\TermProtocolGate::excludeRestrictedRecords($query, 'io.id');

        if ($level) {
            $query->where('level_i18n.name', $level);
        }

        // Count distinct information_object ids (not the joined-row count).
        $total = (clone $query)->distinct()->count('io.id');
        $records = $query
            ->orderBy('io.id')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = array_map(fn($r) => [
            '@id' => url('/informationobject/' . $r->slug),
            '@type' => 'rico:' . ($r->level === 'item' ? 'Record' : 'RecordSet'),
            'rico:identifier' => $r->identifier,
            'rico:title' => $r->title,
        ], $records->toArray());

        return response()->json([
            '@context' => 'https://www.ica.org/standards/RiC/ontology',
            '@type' => 'rico:RecordList',
            'ric:total' => $total,
            'ric:page' => $page,
            'ric:items' => $items,
        ]);
    }

    /**
     * GET /api/ric/v1/records/{slug}
     * Get single record as RIC-O JSON-LD
     */
    public function showRecord(string $slug): JsonResponse
    {
        $io = \DB::table('information_object')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->select('information_object.*')
            ->first();

        if (!$io) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Non-staff get 404 for anything the shared gate withholds: drafts, embargo,
        // security classification, ICIP restriction, ODRL 'use' prohibition, another
        // tenant's records (AhgRic\Support\RicDisclosure, as on the RiC explorer routes).
        if (isset(\AhgRic\Support\RicDisclosure::hidden([(int) $io->id])[(int) $io->id])) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // #1388 - nor a record tagged with a restricted community-protocol term.
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $io->id)) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        $ric = $this->serializer->serializeRecord($io->id);
        $ric = $this->serializer->addIscapCompliance($ric, $io->id, 'information_object');

        // #1406 P4 - embed the Local Contexts community-protocol block (TK/BC
        // labels, self-identified community, no_equivalent) into the RiC JSON-LD.
        // Guests were already 404'd on restricted records above; staff who can see
        // a restricted record get its protocol metadata here.
        $lc = \AhgCore\Services\CommunityProtocolSerializer::toJsonLd((int) $io->id);
        if ($lc !== null) {
            $ric['lc:communityProtocols'] = $lc;
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/records/{slug}/export
     * Export entire record set as JSON-LD graph
     */
    public function exportRecordSet(string $slug, Request $request = null): \Symfony\Component\HttpFoundation\Response
    {
        $request = $request ?: request();
        $io = \DB::table('information_object')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->select('information_object.*')
            ->first();

        if (!$io) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // Non-staff get 404 for anything the shared gate withholds: drafts, embargo,
        // security classification, ICIP restriction, ODRL 'use' prohibition, another
        // tenant's records (AhgRic\Support\RicDisclosure, as on the RiC explorer routes).
        if (isset(\AhgRic\Support\RicDisclosure::hidden([(int) $io->id])[(int) $io->id])) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // #1388 - nor a record tagged with a restricted community-protocol term.
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $io->id)) {
            return response()->json(['error' => 'Record not found'], 404);
        }

        // pretty=true returns a JSON string; we need the array so Turtle + RDF/XML
        // converters (and default JSON-LD response) can all consume the same shape.
        $graph = $this->serializer->exportRecordSet($io->id);

        // #1321 validate-on-export hook: ?validate=1 runs the published output
        // (this exact JSON-LD graph, nested nodes included) through the STRICT
        // RiC-O conformance shapes and reports conformance via headers.
        // Fails open (degrades to "unknown") when pyshacl is unavailable.
        $vHeaders = [];
        if ($request->boolean('validate')) {
            try {
                $report = app(\AhgRic\Services\ShaclValidationService::class)
                    ->validateDocument($graph);
                $vHeaders['X-SHACL-Validated'] = ($report['ran'] ?? false) ? 'true' : 'false';
                $vHeaders['X-SHACL-Conformant'] = ($report['ran'] ?? false)
                    ? (($report['valid'] ?? false) ? 'true' : 'false')
                    : 'unknown';
                if (($report['ran'] ?? false) && ! ($report['valid'] ?? false)) {
                    $vHeaders['X-SHACL-Violations'] = (string) count($report['violations'] ?? []);
                }
            } catch (\Throwable $e) {
                $vHeaders = ['X-SHACL-Validated' => 'false', 'X-SHACL-Conformant' => 'unknown'];
            }
        }

        // Content negotiation - ?format= takes precedence over Accept.
        $format = strtolower((string) $request->query('format', ''));
        if (!$format) {
            $accept = strtolower((string) $request->header('Accept', ''));
            if (str_contains($accept, 'text/turtle'))       $format = 'ttl';
            elseif (str_contains($accept, 'application/rdf+xml')) $format = 'rdf';
            else                                            $format = 'jsonld';
        }

        switch ($format) {
            case 'ttl':
            case 'turtle':
                $body = \AhgRic\Support\JsonLdConverter::toTurtle($graph);
                return response($body, 200, array_merge([
                    'Content-Type' => 'text/turtle; charset=utf-8',
                    'Content-Disposition' => 'attachment; filename="' . $slug . '-ric.ttl"',
                ], $vHeaders));
            case 'rdf':
            case 'rdfxml':
            case 'rdf+xml':
                $body = \AhgRic\Support\JsonLdConverter::toRdfXml($graph);
                return response($body, 200, array_merge([
                    'Content-Type' => 'application/rdf+xml; charset=utf-8',
                    'Content-Disposition' => 'attachment; filename="' . $slug . '-ric.rdf"',
                ], $vHeaders));
            default:
                return response()->json($graph, 200, array_merge([
                    'Content-Type' => 'application/ld+json',
                    'Content-Disposition' => 'attachment; filename="' . $slug . '-ric.jsonld"',
                ], $vHeaders));
        }
    }

    /**
     * GET /api/ric/v1/functions
     * List all functions
     */
    public function listFunctions(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $limit = min($request->get('limit', 50), 200);

        $functions = \DB::table('function_object as f')
            ->leftJoin('function_object_i18n as fi', 'f.id', '=', 'fi.id')
            ->select(['f.id', 'fi.authorized_form_of_name as name', 'fi.description'])
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = array_map(fn($f) => [
            '@id' => url('/function/' . $f->id),
            '@type' => 'rico:Function',
            'rico:name' => $f->name,
        ], $functions->toArray());

        return response()->json([
            '@context' => 'https://www.ica.org/standards/RiC/ontology',
            '@type' => 'rico:FunctionList',
            'ric:items' => $items,
        ]);
    }

    /**
     * GET /api/ric/v1/functions/{id}
     * Get single function as RIC-O JSON-LD
     */
    public function showFunction(int $id): JsonResponse
    {
        $ric = $this->serializer->serializeFunction($id);

        if (isset($ric['error'])) {
            return response()->json($ric, 404);
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/repositories
     * List all repositories
     */
    public function listRepositories(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $limit = min($request->get('limit', 50), 200);

        $repos = \DB::table('repository as r')
            ->leftJoin('actor_i18n as i18n', 'r.id', '=', 'i18n.id')
            ->leftJoin('slug', 'r.id', '=', 'slug.object_id')
            ->where('r.id', '!=', Repository::ROOT_ID)
            ->select(['r.id', 'slug.slug', 'i18n.authorized_form_of_name as name'])
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = array_map(fn($r) => [
            '@id' => url('/repository/' . $r->slug),
            '@type' => 'rico:CorporateBody',
            'rico:name' => $r->name,
        ], $repos->toArray());

        return response()->json([
            '@context' => 'https://www.ica.org/standards/RiC/ontology',
            '@type' => 'rico:RepositoryList',
            'ric:items' => $items,
        ]);
    }

    /**
     * GET /api/ric/v1/repositories/{slug}
     * Get single repository as RIC-O JSON-LD
     */
    public function showRepository(string $slug): JsonResponse
    {
        $repo = \DB::table('repository')
            ->join('slug', 'repository.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->where('repository.id', '!=', Repository::ROOT_ID)
            ->select('repository.*')
            ->first();

        if (!$repo) {
            return response()->json(['error' => 'Repository not found'], 404);
        }

        $ric = $this->serializer->serializeRepository($repo->id);

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/places
     * List RiC-native Places (paginated).
     */
    public function listPlaces(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $limit = min((int) $request->get('limit', 50), 200);
        $type = $request->get('type');
        $culture = app()->getLocale() ?: 'en';

        $query = \DB::table('ric_place as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
            ->select(['p.id', 'p.type_id', 'p.latitude', 'p.longitude', I18nFallback::col('i18n', 'name', 'name')]);

        if ($type) {
            $query->where('p.type_id', $type);
        }

        $total = $query->count();
        $places = $query
            ->orderBy('i18n.name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = array_map(fn($p) => [
            '@id' => url('/place/' . $p->id),
            '@type' => 'rico:Place',
            'rico:name' => $p->name,
            'openric:localType' => $p->type_id,
        ], $places->toArray());

        return response()->json([
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@type' => 'rico:PlaceList',
            'openric:total' => $total,
            'openric:page' => $page,
            'openric:limit' => $limit,
            'openric:items' => $items,
        ]);
    }

    /**
     * GET /api/ric/v1/places/{id}
     * Get single RiC-native Place as RIC-O JSON-LD.
     */
    public function showPlace(int $id): JsonResponse
    {
        $ric = $this->serializer->serializePlace($id);

        if (isset($ric['error'])) {
            return response()->json($ric, 404);
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/rules
     * List RiC-native Rules (mandates, laws, policies) - paginated.
     */
    public function listRules(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $limit = min((int) $request->get('limit', 50), 200);
        $type = $request->get('type');
        $culture = app()->getLocale() ?: 'en';

        $query = \DB::table('ric_rule as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n as i18n', 'r.id', $culture))
            ->select([
                'r.id', 'r.type_id', 'r.jurisdiction',
                'r.start_date', 'r.end_date', I18nFallback::col('i18n', 'title', 'title'),
            ]);

        if ($type) {
            $query->where('r.type_id', $type);
        }

        $total = $query->count();
        $items = $query
            ->orderBy('r.id')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $rows = array_map(fn($r) => [
            '@id' => url('/rule/' . $r->id),
            '@type' => 'rico:Rule',
            'rico:title' => $r->title,
            'rico:ruleType' => $r->type_id,
            'openric:jurisdiction' => $r->jurisdiction,
        ], $items->toArray());

        return response()->json([
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@type' => 'rico:RuleList',
            'openric:total' => $total,
            'openric:page' => $page,
            'openric:limit' => $limit,
            'openric:items' => $rows,
        ]);
    }

    /**
     * GET /api/ric/v1/rules/{id}
     * Get single RiC-native Rule as RIC-O JSON-LD.
     */
    public function showRule(int $id): JsonResponse
    {
        $ric = $this->serializer->serializeRule($id);

        if (isset($ric['error'])) {
            return response()->json($ric, 404);
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/activities
     * List RiC-native Activities (paginated). Emitted class is selected
     * per mapping spec §6.5 based on type_id.
     */
    public function listActivities(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $limit = min((int) $request->get('limit', 50), 200);
        $type = $request->get('type');
        $culture = app()->getLocale() ?: 'en';

        $eventTypeToRic = [
            'creation' => 'Production', 'production' => 'Production',
            'contribution' => 'Production', 'accumulation' => 'Accumulation',
            'collection' => 'Accumulation',
        ];

        $query = \DB::table('ric_activity as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n as i18n', 'a.id', $culture))
            ->select(['a.id', 'a.type_id', 'a.start_date', 'a.end_date', I18nFallback::col('i18n', 'name', 'name')]);

        if ($type) {
            $query->where('a.type_id', $type);
        }

        $total = $query->count();
        $items = $query
            ->orderBy('a.id')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $rows = array_map(fn($a) => [
            '@id' => url('/activity/' . $a->id),
            '@type' => 'rico:' . ($eventTypeToRic[strtolower($a->type_id ?? '')] ?? 'Activity'),
            'rico:name' => $a->name,
            'openric:localType' => $a->type_id,
        ], $items->toArray());

        return response()->json([
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@type' => 'rico:ActivityList',
            'openric:total' => $total,
            'openric:page' => $page,
            'openric:limit' => $limit,
            'openric:items' => $rows,
        ]);
    }

    /**
     * GET /api/ric/v1/activities/{id}
     * Get single RiC-native Activity as RIC-O JSON-LD.
     */
    public function showActivity(int $id): JsonResponse
    {
        $ric = $this->serializer->serializeActivity($id);

        if (isset($ric['error'])) {
            return response()->json($ric, 404);
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/instantiations
     * List RiC-native Instantiations (paginated).
     */
    public function listInstantiations(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $limit = min((int) $request->get('limit', 50), 200);
        $carrier = $request->get('carrier');
        $mime = $request->get('mime');
        $culture = app()->getLocale() ?: 'en';

        $query = \DB::table('ric_instantiation as ri')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n as i18n', 'ri.id', $culture))
            ->select([
                'ri.id', 'ri.record_id', 'ri.carrier_type', 'ri.mime_type',
                'ri.extent_value', 'ri.extent_unit', I18nFallback::col('i18n', 'title', 'title'),
            ]);

        if ($carrier) {
            $query->where('ri.carrier_type', $carrier);
        }
        if ($mime) {
            $query->where('ri.mime_type', $mime);
        }

        $total = $query->count();
        $items = $query
            ->orderBy('ri.id')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $rows = array_map(fn($i) => [
            '@id' => url('/instantiation/' . $i->id),
            '@type' => 'rico:Instantiation',
            'rico:identifier' => $i->title,
            'rico:hasMimeType' => $i->mime_type,
            'rico:hasCarrierType' => $i->carrier_type,
        ], $items->toArray());

        return response()->json([
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@type' => 'rico:InstantiationList',
            'openric:total' => $total,
            'openric:page' => $page,
            'openric:limit' => $limit,
            'openric:items' => $rows,
        ]);
    }

    /**
     * GET /api/ric/v1/instantiations/{id}
     * Get single RiC-native Instantiation as RIC-O JSON-LD.
     */
    public function showInstantiation(int $id): JsonResponse
    {
        $ric = $this->serializer->serializeInstantiation($id);

        if (isset($ric['error'])) {
            return response()->json($ric, 404);
        }

        return response()->json($ric, 200, [
            'Content-Type' => 'application/ld+json',
        ]);
    }

    /**
     * GET /api/ric/v1/vocabulary
     * Get RIC-O vocabulary terms
     */
    public function vocabulary(): JsonResponse
    {
        $vocab = [
            '@context' => [
                'rico' => 'https://www.ica.org/standards/RiC/ontology#',
                'rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
                'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            ],
            '@type' => 'ric:Vocabulary',
            'classes' => [
                ['@id' => 'rico:Agent', 'rdfs:label' => 'Agent'],
                ['@id' => 'rico:Person', 'rdfs:label' => 'Person'],
                ['@id' => 'rico:CorporateBody', 'rdfs:label' => 'Corporate Body'],
                ['@id' => 'rico:Family', 'rdfs:label' => 'Family'],
                ['@id' => 'rico:Function', 'rdfs:label' => 'Function'],
                ['@id' => 'rico:Record', 'rdfs:label' => 'Record'],
                ['@id' => 'rico:RecordSet', 'rdfs:label' => 'Record Set'],
                ['@id' => 'rico:RecordPart', 'rdfs:label' => 'Record Part'],
                ['@id' => 'rico:Instantiation', 'rdfs:label' => 'Instantiation'],
                ['@id' => 'rico:Place', 'rdfs:label' => 'Place'],
                ['@id' => 'rico:Activity', 'rdfs:label' => 'Activity'],
            ],
            'properties' => [
                ['@id' => 'rico:name', 'rdfs:label' => 'Name'],
                ['@id' => 'rico:identifier', 'rdfs:label' => 'Identifier'],
                ['@id' => 'rico:hasDateRangeSet', 'rdfs:label' => 'Has Date Range Set'],
                ['@id' => 'rico:hasCreator', 'rdfs:label' => 'Has Creator'],
                ['@id' => 'rico:heldBy', 'rdfs:label' => 'Held By'],
                ['@id' => 'rico:hasInstantiation', 'rdfs:label' => 'Has Instantiation'],
                ['@id' => 'rico:hasSubject', 'rdfs:label' => 'Has Subject'],
            ],
        ];

        return response()->json($vocab);
    }

    // ================================================================
    // API-1 READ GAPS - endpoints added per docs/ric-api-read-gaps.md
    // ================================================================

    /**
     * GET /api/ric/v1/relations?q=&page=&per_page=
     * API-R-1: paginated list of every relation with optional search.
     */
    public function listRelations(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(200, max(1, (int) $request->get('per_page', 50)));

        $query = DB::table('relation as r')
            ->join('ric_relation_meta as m', 'r.id', '=', 'm.relation_id')
            ->leftJoin('object as subj_o', 'r.subject_id', '=', 'subj_o.id')
            ->leftJoin('object as obj_o', 'r.object_id', '=', 'obj_o.id')
            ->select([
                'r.id', 'r.subject_id', 'r.object_id', 'r.start_date', 'r.end_date',
                'm.rico_predicate', 'm.inverse_predicate', 'm.dropdown_code',
                'm.certainty', 'm.evidence', 'm.domain_class', 'm.range_class',
                'subj_o.class_name as subject_class', 'obj_o.class_name as object_class',
            ])
            ->orderBy('r.id', 'desc');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('m.rico_predicate', 'like', "%{$q}%")
                    ->orWhere('m.evidence', 'like', "%{$q}%")
                    ->orWhere('m.dropdown_code', 'like', "%{$q}%");
            });
        }

        if (! \AhgRic\Support\RicDisclosure::seesAll()) {
            $gate = app(\AhgCore\Services\DisclosureGate::class);
            foreach (['subj_o', 'obj_o'] as $end) {
                $query->where(fn ($w) => $w->whereNull("$end.class_name")->orWhereNotIn("$end.class_name", \AhgCore\Support\PrivateAgents::CLASSES));
            }
            foreach (['r.subject_id', 'r.object_id'] as $col) {
                $gate->excludeRestricted($query, $col);
                // ... and drafts: a related information object must be published.
                $query->where(fn ($w) => $w->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('information_object as hio')->whereColumn('hio.id', $col))
                    ->orWhereExists(fn ($e) => $e->select(DB::raw(1))->from('status as hst')->whereColumn('hst.object_id', $col)
                        ->where('hst.type_id', 158)->where('hst.status_id', 160)));
            }
        }

        $total = (clone $query)->count();
        $items = $query->forPage($page, $perPage)->get();

        return response()->json([
            'data' => $items,
            'pagination' => [
                'page' => $page, 'per_page' => $perPage, 'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * GET /api/ric/v1/relations-for/{id}
     * API-R-2: incoming + outgoing relations for one entity, grouped.
     */
    public function relationsFor(int $id): JsonResponse
    {
        \AhgRic\Support\RicDisclosure::guard($id);
        $relations = $this->entities->getRelationsForEntity($id);
        $hidden = \AhgRic\Support\RicDisclosure::hidden($relations->pluck('target_id')->all());
        $relations = $relations->reject(fn ($r) => isset($hidden[(int) $r->target_id]))->values();
        $grouped = $relations->groupBy('direction');
        return response()->json([
            'entity_id' => $id,
            'outgoing' => $grouped->get('outgoing', collect())->values(),
            'incoming' => $grouped->get('incoming', collect())->values(),
            'total' => $relations->count(),
        ]);
    }

    /**
     * GET /api/ric/v1/hierarchy/{id}?include=parent,children,siblings
     * API-R-3: hierarchical walk. Currently supports ric_place parent/children/siblings.
     */
    public function hierarchy(int $id, Request $request): JsonResponse
    {
        \AhgRic\Support\RicDisclosure::guard($id);
        $include = array_filter(explode(',', $request->get('include', 'parent,children,siblings')));

        // Find entity class_name to route the query.
        $className = DB::table('object')->where('id', $id)->value('class_name');

        $result = ['entity_id' => $id, 'class' => $className];

        if ($className === 'RicPlace') {
            $place = DB::table('ric_place')->where('id', $id)->first();
            if (!$place) return response()->json(['error' => 'Not found'], 404);

            if (in_array('parent', $include) && $place->parent_id) {
                $result['parent'] = $this->flatPlace($place->parent_id);
            }
            if (in_array('children', $include)) {
                $result['children'] = DB::table('ric_place as p')
                    ->leftJoin('ric_place_i18n as i18n', function ($j) {
                        $j->on('p.id', '=', 'i18n.id')->where('i18n.culture', 'en');
                    })
                    ->leftJoin('slug as s', 'p.id', '=', 's.object_id')
                    ->where('p.parent_id', $id)
                    ->select('p.id', 'i18n.name', 's.slug', 'p.type_id')
                    ->orderBy('i18n.name')
                    ->get();
            }
            if (in_array('siblings', $include) && $place->parent_id) {
                $result['siblings'] = DB::table('ric_place as p')
                    ->leftJoin('ric_place_i18n as i18n', function ($j) {
                        $j->on('p.id', '=', 'i18n.id')->where('i18n.culture', 'en');
                    })
                    ->leftJoin('slug as s', 'p.id', '=', 's.object_id')
                    ->where('p.parent_id', $place->parent_id)
                    ->where('p.id', '!=', $id)
                    ->select('p.id', 'i18n.name', 's.slug', 'p.type_id')
                    ->orderBy('i18n.name')
                    ->get();
            }
            return response()->json($result);
        }

        // For non-RicPlace entities, fall back to relation-based hierarchy using
        // ric_relation_meta dropdown_code IN (has_part, includes, is_superior_of).
        $hierPredicates = ['has_part', 'includes', 'is_superior_of', 'is_part_of', 'is_included_in'];
        if (in_array('children', $include)) {
            $result['children'] = DB::table('relation as r')
                ->join('ric_relation_meta as m', 'r.id', '=', 'm.relation_id')
                ->leftJoin('object as o', 'r.object_id', '=', 'o.id')
                ->where('r.subject_id', $id)
                ->whereIn('m.dropdown_code', ['has_part', 'includes', 'is_superior_of'])
                ->select('r.object_id as id', 'o.class_name as class', 'm.dropdown_code')
                ->get();
            $hidden = \AhgRic\Support\RicDisclosure::hidden($result['children']->pluck('id')->all());
            $result['children'] = $result['children']->reject(fn ($c) => isset($hidden[(int) $c->id]))->values();
        }
        if (in_array('parent', $include)) {
            $result['parent'] = DB::table('relation as r')
                ->join('ric_relation_meta as m', 'r.id', '=', 'm.relation_id')
                ->leftJoin('object as o', 'r.object_id', '=', 'o.id')
                ->where('r.subject_id', $id)
                ->whereIn('m.dropdown_code', ['is_part_of', 'is_included_in'])
                ->select('r.object_id as id', 'o.class_name as class', 'm.dropdown_code')
                ->first();
            if ($result['parent'] && isset(\AhgRic\Support\RicDisclosure::hidden([(int) $result['parent']->id])[(int) $result['parent']->id])) {
                $result['parent'] = null;
            }
        }
        return response()->json($result);
    }

    private function flatPlace(int $id): ?array
    {
        $p = DB::table('ric_place as p')
            ->leftJoin('ric_place_i18n as i18n', function ($j) {
                $j->on('p.id', '=', 'i18n.id')->where('i18n.culture', 'en');
            })
            ->leftJoin('slug as s', 'p.id', '=', 's.object_id')
            ->where('p.id', $id)
            ->select('p.id', 'i18n.name', 's.slug', 'p.type_id')
            ->first();
        return $p ? (array) $p : null;
    }

    /**
     * GET /api/ric/v1/autocomplete?q=&types=&limit=
     * API-R-4: cross-entity autocomplete, public equivalent of admin search.
     */
    public function autocomplete(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        $types = $request->get('types');
        $limit = min(200, max(1, (int) $request->get('limit', 20)));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = $this->entities->autocompleteEntities($q, $types, $limit);
        return response()->json($results);
    }

    /**
     * GET /api/ric/v1/vocabulary/{taxonomy}
     * API-R-5: dropdown taxonomy by name.
     */
    public function vocabularyByTaxonomy(string $taxonomy): JsonResponse
    {
        $choices = $this->entities->getDropdownChoices($taxonomy);
        if ($choices->isEmpty()) {
            $exists = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->exists();
            if (!$exists) {
                return response()->json(['error' => 'Taxonomy not found', 'taxonomy' => $taxonomy], 404);
            }
        }
        return response()->json([
            'taxonomy' => $taxonomy,
            'items' => $choices,
            'count' => $choices->count(),
        ]);
    }

    /**
     * GET /api/ric/v1/records/{id}/entities
     * API-R-6: aggregated linked-RiC data for a record.
     */
    public function entitiesForRecord(int $id, Request $request): JsonResponse
    {
        \AhgRic\Support\RicDisclosure::guard($id);
        $types = array_filter(explode(',', $request->get('types', 'place,rule,activity,instantiation')));

        // Find outgoing relations whose object is one of the requested types.
        $result = [];
        if (in_array('place', $types)) {
            $result['places'] = DB::table('relation as r')
                ->join('object as o', 'r.object_id', '=', 'o.id')
                ->where('r.subject_id', $id)
                ->where('o.class_name', 'RicPlace')
                ->leftJoin('ric_place_i18n as i18n', function ($j) {
                    $j->on('r.object_id', '=', 'i18n.id')->where('i18n.culture', 'en');
                })
                ->leftJoin('slug as s', 'r.object_id', '=', 's.object_id')
                ->select('r.object_id as id', 'i18n.name', 's.slug')
                ->distinct()
                ->get();
        }
        foreach (['rule' => 'RicRule', 'activity' => 'RicActivity', 'instantiation' => 'RicInstantiation'] as $type => $class) {
            if (!in_array($type, $types)) continue;
            $i18nTable = "ric_{$type}_i18n";
            $labelCol = $type === 'rule' ? 'title' : ($type === 'instantiation' ? 'title' : 'name');
            // Use the canonical plural ('activities', not 'activitys') so the
            // JS in _ric-entities-panel.blade.php - which reads data.activities
            // - actually finds the array. The blind {$type}s pluralization
            // here used to silently produce data.activitys, leaving the count
            // stuck at 0 even when activities were saved + linked correctly.
            $result[self::pluralEntityType($type)] = DB::table('relation as r')
                ->join('object as o', 'r.object_id', '=', 'o.id')
                ->where('r.subject_id', $id)
                ->where('o.class_name', $class)
                ->leftJoin("{$i18nTable} as i18n", function ($j) {
                    $j->on('r.object_id', '=', 'i18n.id')->where('i18n.culture', 'en');
                })
                ->leftJoin('slug as s', 'r.object_id', '=', 's.object_id')
                ->select('r.object_id as id', "i18n.{$labelCol} as name", 's.slug')
                ->distinct()
                ->get();
        }
        return response()->json($result);
    }

    /**
     * GET /api/ric/v1/entities/{id}/info
     * API-R-7: minimal info card for any entity, for popovers and autocomplete details.
     */
    public function entityInfo(int $id): JsonResponse
    {
        \AhgRic\Support\RicDisclosure::guard($id);
        $className = DB::table('object')->where('id', $id)->value('class_name');
        if (!$className) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $info = ['id' => $id, 'class' => $className];
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        if ($slug) $info['slug'] = $slug;

        match ($className) {
            'RicPlace' => $this->enrichPlaceInfo($info, $id),
            'RicRule' => $this->enrichRuleInfo($info, $id),
            'RicActivity' => $this->enrichActivityInfo($info, $id),
            'RicInstantiation' => $this->enrichInstantiationInfo($info, $id),
            default => $this->enrichGenericInfo($info, $id, $className),
        };

        return response()->json($info);
    }

    private function enrichPlaceInfo(array &$info, int $id): void
    {
        $row = DB::table('ric_place')->join('ric_place_i18n', function ($j) {
            $j->on('ric_place.id', '=', 'ric_place_i18n.id')->where('ric_place_i18n.culture', 'en');
        })->where('ric_place.id', $id)->select('ric_place.type_id', 'ric_place_i18n.name', 'ric_place_i18n.description')->first();
        if ($row) { $info['name'] = $row->name; $info['type'] = $row->type_id; $info['description'] = $row->description; }
    }

    private function enrichRuleInfo(array &$info, int $id): void
    {
        $row = DB::table('ric_rule')->join('ric_rule_i18n', function ($j) {
            $j->on('ric_rule.id', '=', 'ric_rule_i18n.id')->where('ric_rule_i18n.culture', 'en');
        })->where('ric_rule.id', $id)->select('ric_rule.type_id', 'ric_rule_i18n.title', 'ric_rule_i18n.description')->first();
        if ($row) { $info['name'] = $row->title; $info['type'] = $row->type_id; $info['description'] = $row->description; }
    }

    private function enrichActivityInfo(array &$info, int $id): void
    {
        $row = DB::table('ric_activity')->join('ric_activity_i18n', function ($j) {
            $j->on('ric_activity.id', '=', 'ric_activity_i18n.id')->where('ric_activity_i18n.culture', 'en');
        })->where('ric_activity.id', $id)->select('ric_activity.type_id', 'ric_activity_i18n.name', 'ric_activity_i18n.description')->first();
        if ($row) { $info['name'] = $row->name; $info['type'] = $row->type_id; $info['description'] = $row->description; }
    }

    private function enrichInstantiationInfo(array &$info, int $id): void
    {
        $row = DB::table('ric_instantiation')->join('ric_instantiation_i18n', function ($j) {
            $j->on('ric_instantiation.id', '=', 'ric_instantiation_i18n.id')->where('ric_instantiation_i18n.culture', 'en');
        })->where('ric_instantiation.id', $id)->select('ric_instantiation.carrier_type', 'ric_instantiation_i18n.title', 'ric_instantiation_i18n.description')->first();
        if ($row) { $info['name'] = $row->title; $info['type'] = $row->carrier_type; $info['description'] = $row->description; }
    }

    private function enrichGenericInfo(array &$info, int $id, string $className): void
    {
        // Best-effort for actor / information_object etc.
        if ($className === 'QubitActor') {
            // Guests must not see draft / embargoed authority-record names.
            if (! \AhgCore\Services\AclService::isActorVisible($id)) {
                return;
            }
            $row = DB::table('actor_i18n')->where('id', $id)->where('culture', 'en')->value('authorized_form_of_name');
            if ($row) $info['name'] = $row;
        } elseif ($className === 'QubitInformationObject') {
            // Guests must not see draft (unpublished) description titles.
            if (\Illuminate\Support\Facades\Auth::guest()
                && ! app(\AhgCore\Services\MultilingualRecordService::class)->isPublished($id)) {
                return;
            }
            $row = DB::table('information_object_i18n')->where('id', $id)->where('culture', 'en')->value('title');
            if ($row) $info['name'] = $row;
        }
    }

    /**
     * GET /api/ric/v1/relation-types?domain=&range=
     * API-R-8: filtered relation-type catalog.
     */
    public function relationTypes(Request $request): JsonResponse
    {
        $types = $this->entities->getRelationTypes($request->get('domain'), $request->get('range'));
        return response()->json([
            'items' => $types->values(),
            'count' => $types->count(),
        ]);
    }

    /**
     * GET /api/ric/v1/places/flat?exclude_id=
     * API-R-9: flat name+id list for parent-picker dropdowns.
     */
    public function placesFlat(Request $request): JsonResponse
    {
        $excludeId = $request->get('exclude_id') !== null ? (int) $request->get('exclude_id') : null;
        $items = $this->entities->listPlacesForPicker($excludeId);
        return response()->json(['items' => $items, 'count' => count($items)]);
    }

    /**
     * GET /api/ric/v1/{type}/{id}/revisions
     * Return the audit-log entries for one entity. Public (reads are public);
     * sensitive keys are already redacted at write time.
     */
    public function entityRevisions(string $type, int $id, Request $request): JsonResponse
    {
        \AhgRic\Support\RicDisclosure::guard($id);
        $limit = min((int) $request->query('limit', 50), 200);
        // Audit rows store the singular form (place, record, …); accept the
        // plural URL segment (places, records, …) and normalise here.
        $entityType = self::singularEntityType($type);
        $rows = DB::table('openric_audit_log')
            ->where('entity_type', $entityType)
            ->where('entity_id', $id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get([
                'id', 'action', 'entity_type', 'entity_id',
                'api_key_id', 'requester_ip', 'payload_json', 'created_at',
            ]);

        $items = $rows->map(fn($r) => [
            'id'         => (int) $r->id,
            'action'     => $r->action,
            'entity'     => ['type' => $r->entity_type, 'id' => (int) $r->entity_id],
            'actor'      => $r->api_key_id ? "api_key:{$r->api_key_id}" : 'session',
            'ip'         => $r->requester_ip,
            'payload'    => $r->payload_json ? json_decode($r->payload_json, true) : null,
            'created_at' => $r->created_at,
        ]);

        return response()->json([
            '@type' => 'openric:RevisionList',
            'entity' => ['type' => $type, 'id' => $id],
            'total' => $rows->count(),
            'items' => $items,
        ]);
    }

    // ================================================================
    // API-2 WRITE SURFACE - gated by api.auth:write middleware on the route.
    // ================================================================

    /**
     * Resolve the culture for a list query. Accepts ?culture=xx where xx is
     * a 2-5 char locale (en, fr, nl, de-DE, …). Falls back to the app's
     * default locale. Prevents injection via a strict regex.
     */
    private function resolveCulture(Request $request): string
    {
        $raw = (string) $request->get('culture', '');
        if ($raw && preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z]{2,4})?$/', $raw)) {
            return strtolower($raw);
        }
        return app()->getLocale() ?: 'en';
    }

    /**
     * GET /api/ric/v1/thumbnail/{id}?w=300&h=300
     * Returns (or generates-then-returns) a thumbnail for a digital_object
     * row. Redirects to the cached file URL on success so nginx serves the
     * subsequent bytes directly.
     */
    public function thumbnail(Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        $row = DB::table('digital_object')->where('id', $id)->first(['path', 'mime_type', 'object_id']);
        if (!$row) return response()->json(['error' => 'not_found'], 404);
        // A file of a record the visitor may not see is refused like the record.
        if ($row->object_id && isset(\AhgRic\Support\RicDisclosure::hidden([(int) $row->object_id])[(int) $row->object_id])) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $sourceAbs = storage_path('app/uploads/' . $row->path);
        if (!file_exists($sourceAbs)) return response()->json(['error' => 'source_missing'], 404);
        if (!str_starts_with((string) $row->mime_type, 'image/')) {
            return response()->json(['error' => 'not_an_image', 'mime' => $row->mime_type], 415);
        }

        $w = (int) $request->query('w', \AhgRic\Support\Thumbnailer::DEFAULT_WIDTH);
        $h = (int) $request->query('h', $w);  // default to square

        $thumbPath = \AhgRic\Support\Thumbnailer::ensure($sourceAbs, $w, $h);
        if (!$thumbPath) {
            return response()->json(['error' => 'thumbnail_failed'], 500);
        }

        return redirect(\AhgRic\Support\Thumbnailer::publicUrlFor($sourceAbs, $w, $h), 302);
    }
}
