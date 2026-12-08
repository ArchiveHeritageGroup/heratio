<?php

/**
 * RicControllerBase - shared state and helpers for the RicController split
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

use AhgRic\Support\TripleStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller;

/**
 * Shared base for the controllers split out of RicController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class RicControllerBase extends Controller
{
    // =========================================================================
    // RiC Explorer
    // =========================================================================

    /**
     * Load Fuseki config from ahg_settings table.
     */
    protected function getFusekiConfig(): array
    {
        try {
            return DB::table('ahg_settings')
                ->where('setting_group', 'fuseki')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Execute a SPARQL query against Fuseki.
     */
    protected function executeSparql(string $query, string $endpoint, string $username, string $password): ?array
    {
        $ch = curl_init();
        $opts = [
            CURLOPT_URL            => $endpoint,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => TripleStore::scope($query), // #1518
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/sparql-query',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 3,
        ];
        if ($password) {
            $opts[CURLOPT_USERPWD] = "{$username}:{$password}";
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return null;
        }

        return json_decode($response, true);
    }

    /**
     * Build a URI for a RiC record.
     */
    protected function buildRecordUri(string $type, $id, string $baseUri, string $instanceId): string
    {
        return $baseUri . '/' . $instanceId . '/' . $type . '/' . $id;
    }

    /**
     * Database graph builder. RicController holds the implementation (and
     * overrides this); sibling controllers such as RicValidationController
     * (JSON-LD export) delegate to it - calling it on them was a 500.
     */
    public function buildGraphFromDatabase($recordId, string $baseUri, string $instanceId): array
    {
        return app(RicController::class)->buildGraphFromDatabase($recordId, $baseUri, $instanceId);
    }

    /**
     * Build graph data for a specific record - tries SPARQL first, falls back to DB.
     */
    protected function buildGraphData($recordId, string $endpoint, string $username, string $password, string $baseUri, string $instanceId): array
    {
        $nodes = [];
        $edges = [];

        $recordUris = [
            $this->buildRecordUri('recordset', $recordId, $baseUri, $instanceId),
            $this->buildRecordUri('record', $recordId, $baseUri, $instanceId),
        ];
        $uriFilter = '<' . implode('>, <', $recordUris) . '>';

        $query = <<<SPARQL
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT ?subject ?predicate ?object WHERE {
  {
    { ?subject ?predicate ?object . FILTER(?subject IN ({$uriFilter})) FILTER(isURI(?object)) }
    UNION
    { ?subject ?predicate ?object . FILTER(?object IN ({$uriFilter})) FILTER(isURI(?subject)) }
  }
  FILTER(?predicate != <http://www.w3.org/1999/02/22-rdf-syntax-ns#type>)
} LIMIT 150
SPARQL;

        // Always use DB fallback first (fast + reliable), then try SPARQL enrichment
        $dbGraph = $this->buildGraphFromDatabase($recordId, $baseUri, $instanceId);
        if (!empty($dbGraph['nodes'])) {
            return $dbGraph;
        }

        // DB returned nothing - try SPARQL
        $result = $this->executeSparql($query, $endpoint, $username, $password);

        if ($result && isset($result['results']['bindings']) && count($result['results']['bindings']) > 0) {
            $nodeIndex = [];
            $allUris = [];

            foreach ($result['results']['bindings'] as $row) {
                $subjectUri = $row['subject']['value'];
                $objectUri  = $row['object']['value'];
                $predLabel  = $this->extractLabel($row['predicate']['value']);

                if (!isset($nodeIndex[$subjectUri])) {
                    $nodeIndex[$subjectUri] = true;
                    $allUris[] = $subjectUri;
                }
                if (!isset($nodeIndex[$objectUri])) {
                    $nodeIndex[$objectUri] = true;
                    $allUris[] = $objectUri;
                }
                $edges[] = ['source' => $subjectUri, 'target' => $objectUri, 'label' => $predLabel];
            }

            // Batch-fetch labels and types
            $uriLabels = $this->fetchUriMetadata($allUris, $endpoint, $username, $password);

            foreach ($allUris as $uri) {
                $meta = $uriLabels[$uri] ?? [];
                $nodes[] = [
                    'id'    => $uri,
                    'label' => $meta['label'] ?? $this->extractLabel($uri),
                    'type'  => $meta['type'] ?? $this->extractTypeFromUri($uri),
                ];
            }
        } else {
            // Fallback to database
            return $this->buildGraphFromDatabase($recordId, $baseUri, $instanceId);
        }

        $nodes = $this->enrichNodesWithSlugs($nodes);

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * Batch-fetch labels and types for URIs from SPARQL.
     */
    protected function fetchUriMetadata(array $uris, string $endpoint, string $username, string $password): array
    {
        if (empty($uris)) {
            return [];
        }

        $uriList = '<' . implode('>, <', $uris) . '>';
        $query = <<<SPARQL
PREFIX rico: <https://www.ica.org/standards/RiC/ontology#>
SELECT ?uri ?label ?type WHERE {
  VALUES ?uri { {$uriList} }
  OPTIONAL { ?uri rico:title ?label }
  OPTIONAL { ?uri a ?type . FILTER(STRSTARTS(STR(?type), "https://www.ica.org/standards/RiC/ontology#")) }
}
SPARQL;

        $result = $this->executeSparql($query, $endpoint, $username, $password);
        $metadata = [];

        if ($result && isset($result['results']['bindings'])) {
            foreach ($result['results']['bindings'] as $row) {
                $uri = $row['uri']['value'];
                if (!isset($metadata[$uri])) {
                    $metadata[$uri] = [];
                }
                if (isset($row['label'])) {
                    $metadata[$uri]['label'] = $row['label']['value'];
                }
                if (isset($row['type'])) {
                    $metadata[$uri]['type'] = $this->extractType($row['type']['value']);
                }
            }
        }

        return $metadata;
    }

    /**
     * Extract a human-readable label from a URI.
     */
    protected function extractLabel(string $uri): string
    {
        $cultures = $this->getLabelCultures();

        // Ontology predicate URIs (e.g., https://...#hasOrHadSubject)
        if (preg_match('/#(\w+)$/', $uri, $m)) {
            return $this->camelToReadable($m[1]);
        }
        // Term-based URIs
        if (preg_match('/\/(place|term|concept|documentaryformtype|carriertype|contenttype|recordstate|language)\/(\d+)$/', $uri, $m)) {
            foreach ($cultures as $c) {
                $term = DB::table('term_i18n')->where('id', $m[2])->where('culture', $c)->value('name');
                if ($term) return $term;
            }
        }
        // Actor URIs
        if (preg_match('/\/(person|actor|corporatebody|family)\/(\d+)$/', $uri, $m)) {
            foreach ($cultures as $c) {
                $name = DB::table('actor_i18n')->where('id', $m[2])->where('culture', $c)->value('authorized_form_of_name');
                if ($name) return $name;
            }
        }
        // Record URIs
        if (preg_match('/\/(record|recordset)\/(\d+)$/', $uri, $m)) {
            foreach ($cultures as $c) {
                $title = DB::table('information_object_i18n')->where('id', $m[2])->where('culture', $c)->value('title');
                if ($title) return $title;
            }
        }
        // Event URIs
        if (preg_match('/\/(production|accumulation|activity|event)\/(\d+)$/', $uri, $m)) {
            // The event row itself is not culture-dependent; only its labels
            // are. Resolving them with the same $cultures walk the branches
            // above use is both correct and one less join - the culture-joined
            // form closed over $culture, which nothing in this method has ever
            // assigned.
            $event = DB::table('event')->where('id', $m[2])->select('id', 'type_id')->first();
            if ($event) {
                $typeName = null;
                $dateText = null;
                foreach ($cultures as $c) {
                    $typeName = $typeName ?: DB::table('term_i18n')
                        ->where('id', $event->type_id)->where('culture', $c)->value('name');
                    $dateText = $dateText ?: DB::table('event_i18n')
                        ->where('id', $event->id)->where('culture', $c)->value('date');
                    if ($typeName && $dateText) {
                        break;
                    }
                }
                $label = $typeName ?: ucfirst($m[1]);
                if ($dateText) {
                    $label .= ': ' . $dateText;
                }
                return $label;
            }
        }
        // Instantiation URIs (digital objects)
        if (preg_match('/\/instantiation\/(\d+)$/', $uri, $m)) {
            $do = DB::table('digital_object')
                ->where('id', $m[1])
                ->select('name', 'mime_type', 'object_id')
                ->first();
            if ($do) {
                $title = null;
                foreach ($cultures as $c) {
                    $title = DB::table('information_object_i18n')
                        ->where('id', $do->object_id)->where('culture', $c)->value('title');
                    if ($title) {
                        break;
                    }
                }
                $label = $do->name ?: ($title ? $title . ' (file)' : null);
                if ($label) {
                    $ext  = pathinfo($label, PATHINFO_EXTENSION);
                    $base = pathinfo($label, PATHINFO_FILENAME);
                    if (mb_strlen($base) > 40) {
                        $base = mb_substr($base, 0, 37) . '...';
                    }
                    return $ext ? $base . '.' . $ext : $base;
                }
            }
        }
        // Generic numeric URI
        if (preg_match('/\/(\w+)\/(\d+)$/', $uri, $m)) {
            return ucfirst($m[1]) . ' ' . $m[2];
        }

        // URN-style identifiers (urn:ahg:ric:rule:912155). Every pattern above
        // expects slash separators, so colon-delimited URNs used to fall all
        // the way through to "Unknown" (#1418). Falling back to type + local id
        // at least tells the operator which entity they are looking at.
        if (preg_match('/:(\w+):([\w.-]+)$/', $uri, $m)) {
            return $this->camelToReadable(ucfirst($m[1])) . ' ' . $m[2];
        }

        // Slash-separated URI with a non-numeric local id, e.g.
        // .../rule/text_900328. The generic rule above only accepts digits.
        if (preg_match('#/(\w+)/([\w.-]+)$#', $uri, $m)) {
            return $this->camelToReadable(ucfirst($m[1])) . ' ' . $m[2];
        }

        return 'Unknown';
    }

    /**
     * Extract RiC type from an ontology URI.
     */
    protected function extractType(string $uri): string
    {
        if (preg_match('/#(\w+)$/', $uri, $m)) {
            return $m[1];
        }
        return 'Unknown';
    }

    /**
     * Infer RiC type from a resource URI path segment.
     */
    protected function extractTypeFromUri(string $uri): string
    {
        if (preg_match('/\/(\w+)\/\d+$/', $uri, $m)) {
            $map = [
                'recordset'          => 'RecordSet',
                'record'             => 'Record',
                'recordpart'         => 'RecordPart',
                'recordresource'     => 'RecordResource',
                'person'             => 'Person',
                'family'             => 'Family',
                'corporatebody'      => 'CorporateBody',
                'place'              => 'Place',
                'instantiation'      => 'Instantiation',
                'production'         => 'Production',
                'accumulation'       => 'Accumulation',
                'activity'           => 'Activity',
                'function'           => 'Function',
                'concept'            => 'Concept',
                'term'               => 'Concept',
                'documentaryformtype'=> 'DocumentaryFormType',
                'carriertype'        => 'CarrierType',
                'contenttype'        => 'ContentType',
                'recordstate'        => 'RecordState',
                'language'           => 'Language',
                'mandate'            => 'Mandate',
                'rule'               => 'Rule',
                'mechanism'          => 'Mechanism',
                'date'               => 'Date',
                'authorityrecord'    => 'AuthorityRecord',
                'findingaid'         => 'FindingAid',
            ];
            return $map[strtolower($m[1])] ?? ucfirst($m[1]);
        }
        return 'Unknown';
    }

    /**
     * Enrich graph nodes with AtoM slugs for clickable URLs.
     */
    protected function enrichNodesWithSlugs(array $nodes): array
    {
        $idMap = [];
        foreach ($nodes as $idx => $node) {
            if (preg_match('/\/(\d+)$/', $node['id'], $m)) {
                $id = (int) $m[1];
                $idMap[$id][] = $idx;
            }
        }

        if (empty($idMap)) {
            return $nodes;
        }

        try {
            $slugs = DB::table('slug')
                ->whereIn('object_id', array_keys($idMap))
                ->pluck('slug', 'object_id')
                ->toArray();
        } catch (\Exception $e) {
            return $nodes;
        }

        foreach ($idMap as $id => $indices) {
            $slug = $slugs[$id] ?? null;
            foreach ($indices as $idx) {
                $nodes[$idx]['atomId'] = $id;
                if ($slug) {
                    $nodes[$idx]['atomUrl'] = '/' . $slug;
                }
            }
        }

        return $nodes;
    }

    /**
     * Convert camelCase to readable text.
     */
    protected function camelToReadable(string $str): string
    {
        $result = preg_replace('/([a-z])([A-Z])/', '$1 $2', $str);
        return ucfirst($result);
    }

    // =========================================================================
    // RiC-O Community Features: SHACL, JSON-LD, External Linking, Multilingual
    // =========================================================================

    /**
     * Get ordered list of cultures for multilingual label resolution.
     * Tries the current locale first, then English, then other available cultures.
     */
    protected function getLabelCultures(): array
    {
        $primary = app()->getLocale() ?: 'en';
        $cultures = [$primary];
        if ($primary !== 'en') {
            $cultures[] = 'en';
        }
        // Additional cultures commonly used in archives
        foreach (['af', 'fr', 'de', 'nl', 'pt', 'es', 'it'] as $c) {
            if (!in_array($c, $cultures)) {
                $cultures[] = $c;
            }
        }
        return $cultures;
    }
}
