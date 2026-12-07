<?php

/**
 * RicValidationController - RiC entity tools: create entity, SHACL validation, JSON-LD export, external authority lookup (Wikidata, VIAF) and entity validation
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
use AhgRic\Services\RicSerializationService;
use AhgRic\Services\ShaclValidationService;
use AhgRic\Support\RicDisclosure;
use AhgRic\Support\TripleStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RiC entity tools: create entity, SHACL validation, JSON-LD export, external authority lookup (Wikidata, VIAF) and entity validation
 *
 * Split out of RicController (shared code in RicControllerBase).
 */
class RicValidationController extends RicControllerBase
{
    /**
     * Create a new RiC entity directly in the Fuseki graph store.
     * Standalone - does not create in AtoM/Heratio DB. Can be synced later.
     */
    public function createEntity(Request $request)
    {
        $type = $request->input('type', 'Record');
        $name = trim($request->input('name', ''));
        $description = trim($request->input('description', ''));
        $identifier = trim($request->input('identifier', ''));
        $parentUri = trim($request->input('parent_uri', ''));

        if (!$name) {
            return response()->json(['success' => false, 'error' => 'Name is required']);
        }

        $config = $this->getFusekiConfig();
        $fusekiEndpoint = $config['fuseki_endpoint'] ?? config('services.ric.fuseki_endpoint', 'http://localhost:3030/ric');
        $fusekiUsername = $config['fuseki_username'] ?? config('services.ric.fuseki_username', 'admin');
        $fusekiPassword = SecretCrypto::reveal($config['fuseki_password'] ?? config('services.ric.fuseki_password', '')); // #1395(D) decrypt-at-rest

        // RiC-O type mapping
        $ricTypes = [
            'Record'        => 'rico:Record',
            'RecordSet'     => 'rico:RecordSet',
            'RecordPart'    => 'rico:RecordPart',
            'Person'        => 'rico:Person',
            'CorporateBody' => 'rico:CorporateBody',
            'Family'        => 'rico:Family',
            'Place'         => 'rico:Place',
            'Activity'      => 'rico:Activity',
            'Event'         => 'rico:Event',
            'Concept'       => 'rico:Concept',
        ];

        $ricType = $ricTypes[$type] ?? 'rico:Record';

        // Generate a URI for the new entity
        $slug = \Illuminate\Support\Str::slug($name);
        $uid = substr(md5($name . microtime(true)), 0, 8);
        $entityUri = rtrim(config('ric.base_uri', 'https://ric.theahg.co.za/ric'), '/') . '/' . strtolower($type) . "/{$slug}-{$uid}";

        // Build SPARQL INSERT
        $escapeName = addslashes($name);
        $sparql = "PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>\n"
            . "PREFIX rdfs: <http://www.w3.org/2000/01/rdf-schema#>\n"
            . "PREFIX dcterms: <http://purl.org/dc/terms/>\n"
            . "PREFIX xsd: <http://www.w3.org/2001/XMLSchema#>\n\n"
            . "INSERT DATA {\n"
            . "  <{$entityUri}> a {$ricType} ;\n"
            . "    rdfs:label \"{$escapeName}\" ;\n"
            . "    rico:title \"{$escapeName}\" ;\n"
            . "    dcterms:created \"" . now()->toIso8601String() . "\"^^xsd:dateTime ;\n";

        if ($identifier) {
            $sparql .= "    rico:identifier \"" . addslashes($identifier) . "\" ;\n";
        }
        if ($description) {
            $sparql .= "    rico:scopeAndContent \"" . addslashes($description) . "\" ;\n";
        }
        if ($parentUri) {
            $sparql .= "    rico:isOrWasIncludedIn <{$parentUri}> ;\n";
        }

        // Remove trailing " ;\n" and close with " .\n}"
        $sparql = rtrim($sparql, " ;\n") . " .\n}";

        // Execute SPARQL UPDATE
        $updateUrl = TripleStore::updateUrl(rtrim($fusekiEndpoint, '/'));
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $updateUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'update=' . urlencode($sparql),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        if ($fusekiUsername) {
            curl_setopt($ch, CURLOPT_USERPWD, "{$fusekiUsername}:{$fusekiPassword}");
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            \Log::info('[RiC] Entity created in graph store', ['uri' => $entityUri, 'type' => $type, 'name' => $name]);
            return response()->json([
                'success' => true,
                'uri' => $entityUri,
                'type' => $type,
                'name' => $name,
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => "Fuseki returned HTTP {$httpCode}",
            'response' => substr($response ?: '', 0, 500),
        ]);
    }

    /**
     * SHACL Validation - validates RiC data against SHACL shapes via Fuseki.
     * GET /admin/ric/shacl-validate
     */
    public function shaclValidate()
    {
        $config = $this->getFusekiConfig();
        $fusekiEndpoint = $config['fuseki_endpoint'] ?? config('services.ric.fuseki_endpoint', 'http://localhost:3030/ric');
        $fusekiUsername  = $config['fuseki_username'] ?? config('services.ric.fuseki_username', 'admin');
        $fusekiPassword  = SecretCrypto::reveal($config['fuseki_password'] ?? config('services.ric.fuseki_password', '')); // #1395(D) decrypt-at-rest

        // Read SHACL shapes file
        $shapesPath = base_path('packages/ahg-ric/tools/ric_shacl_shapes.ttl');
        if (!file_exists($shapesPath)) {
            return response()->json([
                'success' => false,
                'error'   => 'SHACL shapes file not found at ' . $shapesPath,
            ], 404);
        }

        $shapesData = file_get_contents($shapesPath);

        // First, try Fuseki's built-in SHACL validation endpoint
        $shaclEndpoint = rtrim($fusekiEndpoint, '/') . '/shacl?graph=default';

        $ch = curl_init();
        $opts = [
            CURLOPT_URL            => $shaclEndpoint,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $shapesData,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: text/turtle',
                'Accept: application/ld+json, application/json, text/turtle',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 5,
        ];
        if (!empty($fusekiPassword)) {
            $opts[CURLOPT_USERPWD] = "{$fusekiUsername}:{$fusekiPassword}";
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            // Try to parse as JSON
            $parsed = json_decode($response, true);
            if ($parsed !== null) {
                return response()->json([
                    'success' => true,
                    'method'  => 'fuseki-shacl-endpoint',
                    'results' => $parsed,
                ]);
            }

            // Return raw Turtle/text response
            return response()->json([
                'success'      => true,
                'method'       => 'fuseki-shacl-endpoint',
                'content_type' => $contentType,
                'results_raw'  => $response,
            ]);
        }

        // Fallback: use SPARQL-based lightweight validation
        $validationResults = $this->sparqlBasedValidation(TripleStore::queryUrl($fusekiEndpoint), $fusekiUsername, $fusekiPassword);

        return response()->json([
            'success' => true,
            'method'  => 'sparql-based',
            'note'    => 'Fuseki SHACL endpoint returned HTTP ' . $httpCode . ($curlError ? ' (' . $curlError . ')' : '') . '. Using SPARQL-based validation fallback.',
            'results' => $validationResults,
        ]);
    }

    /**
     * Lightweight SPARQL-based validation checking common SHACL-like constraints.
     */
    protected function sparqlBasedValidation(string $endpoint, string $username, string $password): array
    {
        $violations = [];

        // Check: RecordSets without title
        $q1 = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT (COUNT(?s) AS ?count) WHERE {
  ?s a rico:RecordSet .
  FILTER NOT EXISTS { ?s rico:title ?t }
}
SPARQL;
        $r1 = $this->executeSparql($q1, $endpoint, $username, $password);
        $count1 = (int)($r1['results']['bindings'][0]['count']['value'] ?? 0);
        if ($count1 > 0) {
            $violations[] = [
                'severity'    => 'Violation',
                'shape'       => 'RecordSetShape',
                'constraint'  => 'rico:title required',
                'count'       => $count1,
                'message'     => "{$count1} RecordSet(s) missing required rico:title",
            ];
        }

        // Check: Persons without title/name
        $q2 = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT (COUNT(?s) AS ?count) WHERE {
  ?s a rico:Person .
  FILTER NOT EXISTS { ?s rico:title ?t }
  FILTER NOT EXISTS { ?s rico:name ?n }
}
SPARQL;
        $r2 = $this->executeSparql($q2, $endpoint, $username, $password);
        $count2 = (int)($r2['results']['bindings'][0]['count']['value'] ?? 0);
        if ($count2 > 0) {
            $violations[] = [
                'severity'    => 'Warning',
                'shape'       => 'PersonShape',
                'constraint'  => 'rico:title or rico:name recommended',
                'count'       => $count2,
                'message'     => "{$count2} Person(s) missing title or name",
            ];
        }

        // Check: RecordSets without creator
        $q3 = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT (COUNT(?s) AS ?count) WHERE {
  ?s a rico:RecordSet .
  FILTER NOT EXISTS { ?s rico:hasCreator ?c }
  FILTER NOT EXISTS { ?s rico:hasOrHadHolder ?h }
}
SPARQL;
        $r3 = $this->executeSparql($q3, $endpoint, $username, $password);
        $count3 = (int)($r3['results']['bindings'][0]['count']['value'] ?? 0);
        if ($count3 > 0) {
            $violations[] = [
                'severity'    => 'Warning',
                'shape'       => 'RecordSetShape',
                'constraint'  => 'rico:hasCreator or rico:hasOrHadHolder recommended',
                'count'       => $count3,
                'message'     => "{$count3} RecordSet(s) without creator or holder",
            ];
        }

        // Check: Records without date
        $q4 = <<<'SPARQL'
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT (COUNT(?s) AS ?count) WHERE {
  ?s a rico:RecordSet .
  FILTER NOT EXISTS { ?s rico:hasCreationDate ?d }
  FILTER NOT EXISTS { ?s rico:hasAccumulationDate ?d2 }
}
SPARQL;
        $r4 = $this->executeSparql($q4, $endpoint, $username, $password);
        $count4 = (int)($r4['results']['bindings'][0]['count']['value'] ?? 0);
        if ($count4 > 0) {
            $violations[] = [
                'severity'    => 'Info',
                'shape'       => 'RecordSetShape',
                'constraint'  => 'rico:hasCreationDate or rico:hasAccumulationDate recommended',
                'count'       => $count4,
                'message'     => "{$count4} RecordSet(s) without creation or accumulation date",
            ];
        }

        $totalViolations = array_sum(array_column(
            array_filter($violations, fn($v) => $v['severity'] === 'Violation'),
            'count'
        ));
        $totalWarnings = array_sum(array_column(
            array_filter($violations, fn($v) => $v['severity'] === 'Warning'),
            'count'
        ));

        return [
            'conforms'         => $totalViolations === 0,
            'total_violations' => $totalViolations,
            'total_warnings'   => $totalWarnings,
            'details'          => $violations,
            'validated_at'     => now()->toDateTimeString(),
        ];
    }

    /**
     * JSON-LD Export for a specific record.
     * GET /admin/ric/export/jsonld?id={recordId}
     */
    public function exportJsonLd(Request $request)
    {
        $recordId = $request->input('id');
        if (!$recordId) {
            return response()->json(['error' => 'Record ID is required'], 400);
        }
        RicDisclosure::guard((int) $recordId);

        $config = $this->getFusekiConfig();
        $fusekiEndpoint = TripleStore::queryUrl($config['fuseki_endpoint'] ?? config('services.ric.fuseki_endpoint', 'http://localhost:3030/ric'));
        $fusekiUsername  = $config['fuseki_username'] ?? config('services.ric.fuseki_username', 'admin');
        $fusekiPassword  = SecretCrypto::reveal($config['fuseki_password'] ?? config('services.ric.fuseki_password', '')); // #1395(D) decrypt-at-rest
        $baseUri         = $config['ric_base_uri'] ?? config('ric.base_uri', 'https://ric.theahg.co.za/ric');
        $instanceId      = $config['ric_instance_id'] ?? config('services.ric.instance_id', 'atom-psis');

        // Build graph data
        $graphData = RicDisclosure::graph($this->buildGraphData(
            $recordId, $fusekiEndpoint, $fusekiUsername, $fusekiPassword, $baseUri, $instanceId
        ));

        // Convert graph to JSON-LD structure
        $context = [
            'rico'   => 'https://www.ica.org/standards/RiC/ontology#',
            'rdf'    => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
            'rdfs'   => 'http://www.w3.org/2000/01/rdf-schema#',
            'owl'    => 'http://www.w3.org/2002/07/owl#',
            'xsd'    => 'http://www.w3.org/2001/XMLSchema#',
            'title'  => 'rico:title',
            'hasCreator'          => ['@id' => 'rico:hasCreator', '@type' => '@id'],
            'hasOrHadHolder'      => ['@id' => 'rico:hasOrHadHolder', '@type' => '@id'],
            'hasCreationDate'     => ['@id' => 'rico:hasCreationDate', '@type' => '@id'],
            'hasAccumulationDate' => ['@id' => 'rico:hasAccumulationDate', '@type' => '@id'],
            'describesOrDescribed'=> ['@id' => 'rico:describesOrDescribed', '@type' => '@id'],
            'isAssociatedWith'    => ['@id' => 'rico:isAssociatedWith', '@type' => '@id'],
            'hasProvenanceOf'     => ['@id' => 'rico:hasProvenanceOf', '@type' => '@id'],
            'isEquivalentTo'      => ['@id' => 'rico:isEquivalentTo', '@type' => '@id'],
            'resultsOrResultedFrom' => ['@id' => 'rico:resultsOrResultedFrom', '@type' => '@id'],
            'isPartOf'            => ['@id' => 'rico:isPartOf', '@type' => '@id'],
            'hasOrHadSubject'     => ['@id' => 'rico:hasOrHadSubject', '@type' => '@id'],
        ];

        // Build @graph array from nodes and edges
        $graph = [];
        $nodeMap = [];
        foreach ($graphData['nodes'] as $node) {
            $nodeMap[$node['id']] = $node;
            $entity = [
                '@id'   => $node['id'],
                '@type' => 'rico:' . ($node['type'] ?? 'RecordResource'),
                'title' => $node['label'] ?? null,
            ];
            $graph[] = $entity;
        }

        // Merge edge data into graph entities
        foreach ($graphData['edges'] as $edge) {
            $predicate = $this->labelToPredicate($edge['label'] ?? '');
            foreach ($graph as &$entity) {
                if ($entity['@id'] === $edge['source']) {
                    if (!isset($entity[$predicate])) {
                        $entity[$predicate] = [];
                    }
                    $entity[$predicate][] = ['@id' => $edge['target']];
                    break;
                }
            }
            unset($entity);
        }

        $jsonLd = [
            '@context' => $context,
            '@graph'   => $graph,
        ];

        $json = json_encode($jsonLd, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($request->input('download')) {
            $filename = 'ric-' . $recordId . '.jsonld';
            return response($json, 200, [
                'Content-Type' => 'application/ld+json; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        return response($json, 200, [
            'Content-Type' => 'application/ld+json; charset=utf-8',
        ]);
    }

    /**
     * Convert a readable edge label back to a RiC-O predicate name.
     */
    protected function labelToPredicate(string $label): string
    {
        $map = [
            'has Creator'              => 'hasCreator',
            'has Or Had Holder'        => 'hasOrHadHolder',
            'has Creation Date'        => 'hasCreationDate',
            'has Accumulation Date'    => 'hasAccumulationDate',
            'describes Or Described'   => 'describesOrDescribed',
            'is Associated With'       => 'isAssociatedWith',
            'has Provenance Of'        => 'hasProvenanceOf',
            'is Equivalent To'         => 'isEquivalentTo',
            'results Or Resulted From' => 'resultsOrResultedFrom',
            'part of'                  => 'isPartOf',
            'about'                    => 'hasOrHadSubject',
        ];

        // Check exact match first
        if (isset($map[$label])) {
            return $map[$label];
        }
        // Check case-insensitive
        foreach ($map as $key => $value) {
            if (strcasecmp($key, $label) === 0) {
                return $value;
            }
        }
        // Convert readable label to camelCase predicate
        $words = explode(' ', $label);
        $camel = lcfirst(implode('', array_map('ucfirst', $words)));
        return $camel;
    }

    /**
     * Lookup external authority records from Wikidata and VIAF.
     * GET /admin/ric/lookup-external?name={name}&type={person|place|organization}
     */
    public function lookupExternal(Request $request)
    {
        $name = trim($request->input('name', ''));
        $type = $request->input('type', 'person');

        if (mb_strlen($name) < 2) {
            return response()->json(['error' => 'Name must be at least 2 characters'], 400);
        }

        $results = [
            'query'    => $name,
            'type'     => $type,
            'wikidata' => [],
            'viaf'     => [],
        ];

        // Wikidata search
        $wikidataResults = $this->searchWikidata($name, $type);
        $results['wikidata'] = $wikidataResults;

        // VIAF search
        $viafResults = $this->searchViaf($name, $type);
        $results['viaf'] = $viafResults;

        return response()->json($results);
    }

    /**
     * Search Wikidata API for matching entities.
     */
    protected function searchWikidata(string $name, string $type): array
    {
        $wdType = match ($type) {
            'person'       => 'Q5',            // human
            'place'        => 'Q515',          // city (broad match)
            'organization' => 'Q43229',        // organization
            default        => '',
        };

        $url = 'https://www.wikidata.org/w/api.php?' . http_build_query([
            'action'   => 'wbsearchentities',
            'search'   => $name,
            'language' => 'en',
            'limit'    => 10,
            'format'   => 'json',
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'Heratio/1.0 (https://archives.theahg.co.za; mailto:johan@theahg.co.za)',
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return [];
        }

        $data = json_decode($response, true);
        $items = [];

        foreach ($data['search'] ?? [] as $item) {
            $items[] = [
                'id'          => $item['id'] ?? '',
                'uri'         => $item['concepturi'] ?? ('https://www.wikidata.org/wiki/' . ($item['id'] ?? '')),
                'label'       => $item['label'] ?? '',
                'description' => $item['description'] ?? '',
                'source'      => 'wikidata',
            ];
        }

        return $items;
    }

    /**
     * Search VIAF API for authority records.
     */
    protected function searchViaf(string $name, string $type): array
    {
        $viafIndex = match ($type) {
            'person'       => 'local.personalNames',
            'organization' => 'local.corporateNames',
            'place'        => 'local.geographicNames',
            default        => 'local.names',
        };

        $url = 'https://www.viaf.org/viaf/AutoSuggest?' . http_build_query([
            'query' => $name,
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'Heratio/1.0 (https://archives.theahg.co.za)',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return [];
        }

        $data = json_decode($response, true);
        $items = [];

        foreach ($data['result'] ?? [] as $item) {
            $viafId = $item['viafid'] ?? '';
            $items[] = [
                'id'          => $viafId,
                'uri'         => $viafId ? 'https://viaf.org/viaf/' . $viafId : '',
                'label'       => $item['term'] ?? '',
                'description' => $item['nametype'] ?? '',
                'source'      => 'viaf',
            ];
        }

        return array_slice($items, 0, 10);
    }

    /**
     * Per-entity SHACL validation surface.
     *
     * GET /admin/ric/validate/{type}/{id}
     *
     * Serialises the Heratio entity to its RiC shape via RicSerializationService, then
     * runs ShaclValidationService::validateBeforeSave (mandatory-fields check + optional
     * pyshacl SHACL evaluation against ric_shacl_shapes.ttl). Returns a server-rendered
     * results page that the editor can act on.
     *
     * Supported types map to RicSerializationService methods:
     *   record / recordset / io   → serializeRecord
     *   agent / actor             → serializeAgent
     *   function                  → serializeFunction
     *   repository                → serializeRepository
     *   place                     → serializePlace
     *   rule                      → serializeRule
     *   activity                  → serializeActivity
     *   instantiation             → serializeInstantiation
     *
     * @see https://openric.org/spec/mapping.html for the canonical RiC shape mapping.
     */
    public function validateEntity(string $type, int $id)
    {
        RicDisclosure::guard($id);
        $serializer = app(RicSerializationService::class);
        $validator  = app(ShaclValidationService::class);

        $typeKey = strtolower($type);
        $entity  = null;
        $entityType = 'Record';
        $errorMessage = null;

        try {
            switch ($typeKey) {
                case 'record':
                case 'recordset':
                case 'io':
                case 'informationobject':
                    $entity     = $serializer->serializeRecord($id);
                    $entityType = 'RecordSet';
                    break;
                case 'agent':
                case 'actor':
                case 'person':
                case 'corporatebody':
                case 'family':
                    $entity     = $serializer->serializeAgent($id);
                    $entityType = 'Agent';
                    break;
                case 'function':
                    $entity     = $serializer->serializeFunction($id);
                    $entityType = 'Function';
                    break;
                case 'repository':
                    $entity     = $serializer->serializeRepository($id);
                    $entityType = 'Repository';
                    break;
                case 'place':
                    $entity     = $serializer->serializePlace($id);
                    $entityType = 'Place';
                    break;
                case 'rule':
                    $entity     = $serializer->serializeRule($id);
                    $entityType = 'Rule';
                    break;
                case 'activity':
                    $entity     = $serializer->serializeActivity($id);
                    $entityType = 'Activity';
                    break;
                case 'instantiation':
                    $entity     = $serializer->serializeInstantiation($id);
                    $entityType = 'Instantiation';
                    break;
                default:
                    $errorMessage = "Unknown entity type: {$type}";
            }
        } catch (\Throwable $e) {
            $errorMessage = "Could not serialise entity {$type}#{$id}: " . $e->getMessage();
        }

        $result = ['valid' => true, 'errors' => [], 'warnings' => []];
        if ($entity && ! $errorMessage) {
            $result = $validator->validateBeforeSave($entity, $entityType);
        }

        return view('ahg-ric::validate-entity', [
            'type'         => $type,
            'typeLabel'    => $entityType,
            'id'           => $id,
            'entity'       => $entity,
            'result'       => $result,
            'errorMessage' => $errorMessage,
        ]);
    }
}
