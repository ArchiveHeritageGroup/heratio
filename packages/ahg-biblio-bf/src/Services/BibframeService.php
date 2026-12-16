<?php

/**
 * BibframeService - BIBFRAME 2.0 conversion service for Heratio
 *
 * Converts bibliographic catalogue records to/from BIBFRAME 2.0 RDF via
 * the OpenRiC RiC-O service layer. Supports BIBFRAME XML/RDF import, export
 * in multiple RDF serialisations, and basic structural validation.
 *
 * BIBFRAME 2.0 model (Library of Congress):
 *   Work - a distinct intellectual or artistic creation
 *   Instance - a specific realisation of a Work (edition, format)
 *   Item - a concrete copy of an Instance
 *   Agent - a person or corporate body associated with a Work
 *
 * Conversion path (see BiblioWorkRepository for the projection):
 *   Heratio library_item work_key cluster → BIBFRAME Work
 *   Heratio library_item                  → BIBFRAME Instance
 *   Heratio library_copy                  → BIBFRAME Item
 *   Heratio library_item_creator          → BIBFRAME Agent
 *
 * All round-tripping goes through OpenRiC for canonical RiC-O handling.
 *
 * Copyright (C) 2026 Johan Pieterse
 * The Archive Heritage Group (Pty) Ltd
 * Email: johan@theahg.co.za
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

namespace AhgBiblioBf\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BibframeService
{
    protected string $openricUrl;

    protected BiblioWorkRepository $works;

    public function __construct(?BiblioWorkRepository $works = null)
    {
        // OpenRiC is the authoritative RiC-O service; BF conversion is a passthrough.
        // Gracefully degrade if OpenRiC is not configured.
        $this->openricUrl = rtrim((string) config('services.openric.url'), '/');
        $this->works = $works ?? new BiblioWorkRepository();
    }

    /**
     * Convert a Heratio bibliographic work to BIBFRAME 2.0 RDF/XML.
     *
     * @param int    $workId  library_item.id of the work's representative item
     * @param string $format  Output serialization: xml | rdfxml | turtle | ntriples | json-ld
     * @return string RDF serialisation
     */
    public function catalogToRdf(int $workId, string $format = 'xml'): string
    {
        return $this->serialise($this->rdfHeader() . $this->workBlocks($workId) . "</rdf:RDF>\n", $format);
    }

    /**
     * Several works as ONE graph document in the requested format: one
     * RDF/XML root, one Turtle prefix block, one JSON-LD array. The old batch
     * concatenated a full document per work, which no parser accepts.
     *
     * @param int[] $workIds
     */
    public function catalogToRdfBatch(array $workIds, string $format = 'xml'): string
    {
        $body = '';
        foreach ($workIds as $id) {
            $body .= $this->workBlocks((int) $id);
        }

        return $this->serialise($this->rdfHeader() . $body . "</rdf:RDF>\n", $format);
    }

    /** Media type and file extension for an export format. */
    public static function formatMeta(string $format): array
    {
        return match ($format) {
            'turtle' => ['text/turtle', 'ttl'],
            'ntriples' => ['application/n-triples', 'nt'],
            'json-ld' => ['application/ld+json', 'jsonld'],
            default => ['application/rdf+xml', 'rdf'],
        };
    }

    /** The rdf:Description blocks for one work, its instances, items and agents. */
    protected function workBlocks(int $workId): string
    {
        ['work' => $work, 'instances' => $instances, 'agents' => $agents] = $this->works->find($workId);

        if (! $work) {
            throw new \InvalidArgumentException("Bibliographic work {$workId} not found.");
        }

        $workUri = "urn:uuid:{$work->id}-work";
        $rdf = '';

        // BIBFRAME Work
        $rdf .= $this->bfWorkBlock($work, $workUri, $agents, $instances);

        // BIBFRAME Instances
        foreach ($instances as $instance) {
            $instanceUri = "urn:uuid:{$instance->id}-instance";
            $items = $this->works->itemsForInstance((int) $instance->id);

            $rdf .= $this->bfInstanceBlock($instance, $instanceUri, $workUri, $items);
        }

        // BIBFRAME Agents
        foreach ($agents as $agent) {
            $agentUri = "urn:uuid:{$agent->id}-agent";
            $rdf .= $this->bfAgentBlock($agent, $agentUri);
        }

        return $rdf;
    }

    /**
     * Import a BIBFRAME RDF document into the Heratio catalogue.
     *
     * Works and Instances both land in library_item (a Work that carries no
     * separate Instance is catalogued on its own); Items become library_copy
     * rows. Nothing is written to a library_biblio_* store - it never existed.
     *
     * @param string $rdfContent Raw RDF/XML
     * @return array{works:int, instances:int, items:int, warnings:int, errors:int}
     */
    public function importRdf(string $rdfContent): array
    {
        $stats = ['works' => 0, 'instances' => 0, 'items' => 0, 'warnings' => 0, 'errors' => 0];

        $xml = @simplexml_load_string($rdfContent);

        if ($xml === false) {
            Log::warning('[Bibframe] Import failed: invalid XML');
            return array_merge($stats, ['errors' => 1]);
        }

        if (! $this->works->canWrite()) {
            Log::error('[Bibframe] Import unavailable: ahg-library is not installed on this instance.');
            return array_merge($stats, ['errors' => 1]);
        }

        $xml->registerXPathNamespace('bf', 'http://id.loc.gov/ontologies/bibframe/');
        $xml->registerXPathNamespace('rdfs', 'http://www.w3.org/2000/01/rdf-schema#');
        $xml->registerXPathNamespace('rdf', 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');

        // Work URI => library_item.id, so an Instance can be attached to the
        // Work it declares with bf:instanceOf rather than guessing by title.
        $workIds = [];

        foreach ($xml->xpath('//bf:Work') ?: [] as $workNode) {
            try {
                $id = $this->importWorkNode($workNode);
                if ($id === null) {
                    $stats['warnings']++;
                    continue;
                }

                $uri = $this->nodeAbout($workNode);
                if ($uri !== '') {
                    $workIds[$uri] = $id;
                }
                $stats['works']++;
            } catch (\Throwable $e) {
                $stats['errors']++;
                Log::warning("[Bibframe] Work import error: {$e->getMessage()}");
            }
        }

        // Instance URI => library_item.id, for bf:itemOf on Items.
        $instanceIds = [];

        foreach ($xml->xpath('//bf:Instance') ?: [] as $instanceNode) {
            try {
                $id = $this->importInstanceNode($instanceNode, $workIds);
                if ($id === null) {
                    $stats['warnings']++;
                    continue;
                }

                $uri = $this->nodeAbout($instanceNode);
                if ($uri !== '') {
                    $instanceIds[$uri] = $id;
                }
                $stats['instances']++;
            } catch (\Throwable $e) {
                $stats['errors']++;
                $stats['warnings']++;
                Log::warning("[Bibframe] Instance import error: {$e->getMessage()}");
            }
        }

        foreach ($xml->xpath('//bf:Item') ?: [] as $itemNode) {
            try {
                if ($this->importItemNode($itemNode, $instanceIds) === null) {
                    $stats['warnings']++;
                    continue;
                }
                $stats['items']++;
            } catch (\Throwable $e) {
                $stats['errors']++;
                $stats['warnings']++;
                Log::warning("[Bibframe] Item import error: {$e->getMessage()}");
            }
        }

        // OpenRiC keeps the canonical RiC-O copy; its response does not replace
        // the import counts the caller reports.
        $this->proxyToOpenric($rdfContent, 'import');

        return $stats;
    }

    /**
     * Validate BIBFRAME RDF for structural correctness.
     *
     * @param string $rdfContent Raw RDF/XML
     * @return array{errors:string[], warnings:string[], fatal:string[]}
     */
    public function validateRdf(string $rdfContent): array
    {
        $issues = ['errors' => [], 'warnings' => [], 'fatal' => []];

        if (empty(trim($rdfContent))) {
            $issues['fatal'][] = 'Empty document.';
            return $issues;
        }

        // Basic XML well-formedness check
        libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($rdfContent);

        if ($xml === false) {
            $libxmlErrors = libxml_get_errors();
            libxml_clear_errors();
            foreach ($libxmlErrors as $error) {
                $issues['errors'][] = trim($error->message);
            }
            if (empty($issues['errors'])) {
                $issues['fatal'][] = 'Document is not well-formed XML.';
            }
            return $issues;
        }

        $xml->registerXPathNamespace('bf', 'http://id.loc.gov/ontologies/bibframe/');
        $xml->registerXPathNamespace('rdfs', 'http://www.w3.org/2000/01/rdf-schema#');
        $xml->registerXPathNamespace('rdf', 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');

        // Check for root RDF element
        if (! $xml->xpath('//rdf:RDF')) {
            $issues['warnings'][] = 'No rdf:RDF root element found.';
        }

        // Check for at least one Work or Instance
        $works = $xml->xpath('//bf:Work') ?: [];
        $instances = $xml->xpath('//bf:Instance') ?: [];

        if (empty($works) && empty($instances)) {
            $issues['warnings'][] = 'No bf:Work or bf:Instance elements found.';
        }

        // Check for required bf:mainTitle on Works
        foreach ($works as $work) {
            $titles = $work->xpath('bf:mainTitle') ?: [];
            if (empty($titles)) {
                $issues['warnings'][] = 'bf:Work missing bf:mainTitle.';
            }
        }

        return $issues;
    }

    /**
     * Extract work data from the DB as a plain array (used by the controller).
     *
     * @param int $workId
     * @return array|null
     */
    public function workToArray(int $workId): ?array
    {
        $data = $this->works->find($workId);

        return $data['work'] ? $data : null;
    }

    // ─── Private helpers ───────────────────────────────────────────────────────

    protected function rdfHeader(): string
    {
        $ns = [
            'xmlns:bf'   => 'http://id.loc.gov/ontologies/bibframe/',
            'xmlns:rdf'  => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
            'xmlns:rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'xmlns:owl'  => 'http://www.w3.org/2002/07/owl#',
        ];

        $attrs = '';
        foreach ($ns as $prefix => $uri) {
            $attrs .= $prefix . '="' . $uri . '"' . "\n         ";
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rdf:RDF
     {$attrs}
     xml:base="https://heratio.theahg.co.za/bibframe/">

XML;
    }

    protected function bfWorkBlock(object $work, string $workUri, object $agents, object $instances): string
    {
        $title = $this->xmlEscape($work->title ?? 'Unknown Title');
        $author = $this->xmlEscape($work->author ?? '');
        $lang = $work->language ?? 'en';

        $agentBlocks = '';
        foreach ($agents as $agent) {
            $agentUri = "urn:uuid:{$agent->id}-agent";
            $role = $this->xmlEscape($agent->type ?? 'aut');
            $name = $this->xmlEscape($agent->name ?? 'Unknown Agent');
            $agentBlocks .= <<<XML
    <bf:contributor>
      <bf:Contribution>
        <bf:agent rdf:resource="{$agentUri}"/>
        <bf:role rdf:resource="http://id.loc.gov/vocabulary/relRoles/{$role}"/>
      </bf:Contribution>
    </bf:contributor>
XML;
        }

        $instanceRefs = '';
        foreach ($instances as $instance) {
            $instanceUri = "urn:uuid:{$instance->id}-instance";
            $instanceRefs .= <<<XML
    <bf:hasInstance rdf:resource="{$instanceUri}"/>
XML;
        }

        return <<<XML
  <bf:Work rdf:about="{$workUri}">
    <bf:adminMetadata>
      <bf:AdminMetadata>
        <bf:status rdf:resource="http://id.loc.gov/vocabulary/recordStatus/catbot"/>
        <bf:creationDate rdf:datatype="http://www.w3.org/2001/XMLSchema#date">{$work->created_at}</bf:creationDate>
      </bf:AdminMetadata>
    </bf:adminMetadata>
    <bf:mainTitle xml:lang="{$lang}">{$title}</bf:mainTitle>
    <bf:creator>
      <bf:Contribution>
        <bf:agent>
          <bf:Unconstrained>
            <rdfs:label>{$author}</rdfs:label>
          </bf:Unconstrained>
        </bf:agent>
      </bf:Contribution>
    </bf:creator>
{$agentBlocks}
{$instanceRefs}
  </bf:Work>

XML;
    }

    protected function bfInstanceBlock(object $instance, string $instanceUri, string $workUri, object $items): string
    {
        $title = $this->xmlEscape($instance->title ?? '');
        $pubPlace = $this->xmlEscape($instance->pub_place ?? '');
        $publisher = $this->xmlEscape($instance->publisher ?? '');
        $pubDate = $this->xmlEscape($instance->pub_date ?? '');
        $isbn = $this->xmlEscape($instance->isbn ?? '');
        $format = $this->xmlEscape($instance->carrier ?? '');

        // An ISBN is a bf:Isbn (it was written as bf:LCCN); empty values are
        // left out rather than emitted as blank identifiers or carrier URIs.
        $identifiers = $isbn === '' ? '' : "    <bf:identifiedBy>\n      <bf:Isbn>\n        <rdf:value>{$isbn}</rdf:value>\n      </bf:Isbn>\n    </bf:identifiedBy>\n";
        $carrier = $format === '' ? '' : "    <bf:carrier rdf:resource=\"http://id.loc.gov/vocabulary/carriers/{$format}\"/>\n";

        // Each copy is described as a bf:Item (bf:itemOf plus its barcode),
        // not only referenced, so the item URIs resolve inside the document
        // and the importer can attach the copies again.
        $itemRefs = '';
        $itemBlocks = '';
        foreach ($items as $item) {
            $itemUri = "urn:uuid:{$item->id}-item";
            $itemRefs .= "    <bf:hasItem rdf:resource=\"{$itemUri}\"/>\n";
            $barcode = $this->xmlEscape((string) ($item->barcode ?? ''));
            $itemBlocks .= "  <bf:Item rdf:about=\"{$itemUri}\">\n    <bf:itemOf rdf:resource=\"{$instanceUri}\"/>\n"
                .($barcode === '' ? '' : "    <bf:identifiedBy>\n      <bf:Barcode>\n        <rdf:value>{$barcode}</rdf:value>\n      </bf:Barcode>\n    </bf:identifiedBy>\n")
                ."  </bf:Item>\n";
        }

        return <<<XML
  <bf:Instance rdf:about="{$instanceUri}">
    <bf:instanceOf rdf:resource="{$workUri}"/>
    <bf:title>
      <bf:Title>
        <bf:mainTitle>{$title}</bf:mainTitle>
      </bf:Title>
    </bf:title>
    <bf:provisionActivity>
      <bf:ProvisionActivity>
        <bf:type rdf:resource="http://id.loc.gov/vocabulary/relIssuance/monographic"/>
        <bf:place>
          <bf:Place>
            <rdfs:label>{$pubPlace}</rdfs:label>
          </bf:Place>
        </bf:place>
        <bf:agent>
          <bf:Unconstrained>
            <rdfs:label>{$publisher}</rdfs:label>
          </bf:Unconstrained>
        </bf:agent>
        <bf:date>{$pubDate}</bf:date>
      </bf:ProvisionActivity>
    </bf:provisionActivity>
{$identifiers}{$carrier}{$itemRefs}
  </bf:Instance>

XML . $itemBlocks;
    }

    protected function bfAgentBlock(object $agent, string $agentUri): string
    {
        $name = $this->xmlEscape($agent->name ?? 'Unknown');
        $type = $this->xmlEscape(match ($agent->type ?? 'per') {
            'aut' => 'http://id.loc.gov/vocabulary/relators/aut',
            'ctb' => 'http://id.loc.gov/vocabulary/relators/ctb',
            'edt' => 'http://id.loc.gov/vocabulary/relators/edt',
            'ill' => 'http://id.loc.gov/vocabulary/relators/ill',
            default => 'http://id.loc.gov/vocabulary/relators/aut',
        });

        return <<<XML
  <bf:Agent rdf:about="{$agentUri}">
    <rdfs:label>{$name}</rdfs:label>
    <bf:identifiedBy>
      <bf:Local>
        <bf:source>
          <bf:Source>
            <rdfs:label>Heratio</rdfs:label>
          </bf:Source>
        </bf:source>
      </bf:Local>
    </bf:identifiedBy>
  </bf:Agent>

XML;
    }

    /**
     * The rdf:about URI of a node, used to resolve bf:instanceOf / bf:itemOf.
     */
    protected function nodeAbout(\SimpleXMLElement $node): string
    {
        $attrs = $node->attributes('rdf', true);

        return trim((string) ($attrs['about'] ?? ''));
    }

    /**
     * The rdf:resource URI referenced by a child element (e.g. bf:instanceOf).
     */
    protected function referencedUri(\SimpleXMLElement $node, string $childPath): string
    {
        $child = $node->xpath($childPath)[0] ?? null;
        if (! $child) {
            return '';
        }

        $attrs = $child->attributes('rdf', true);

        return trim((string) ($attrs['resource'] ?? ''));
    }

    /**
     * Create a catalogue record from a BIBFRAME Work node.
     *
     * Matching an existing record by title keeps a re-import from duplicating
     * the catalogue.
     *
     * @return int|null library_item.id, or null when the node carries no title
     */
    protected function importWorkNode(\SimpleXMLElement $workNode): ?int
    {
        $title = trim((string) ($workNode->xpath('bf:mainTitle')[0] ?? ''));
        if ($title === '') {
            Log::warning('[Bibframe] Skipped a bf:Work with no bf:mainTitle.');
            return null;
        }

        $creator = trim((string) ($workNode->xpath('bf:creator/bf:Contribution/bf:agent//rdfs:label')[0] ?? ''));
        $lang    = trim((string) ($workNode->xpath('bf:mainTitle/@xml:lang')[0] ?? ''));

        $existing = $this->works->findIdByTitle($title);
        if ($existing !== null) {
            return $existing;
        }

        return $this->works->createFromBibframe([
            'title'    => $title,
            'creator'  => $creator,
            'language' => $lang ?: null,
        ]);
    }

    /**
     * Apply a BIBFRAME Instance node to the catalogue.
     *
     * Attaches to the Work named by bf:instanceOf when that Work was part of
     * the same document; otherwise matches on title, and failing that creates
     * a record so a standalone Instance still imports.
     *
     * @param  array<string, int> $workIds Work rdf:about => library_item.id
     * @return int|null                    library_item.id
     */
    protected function importInstanceNode(\SimpleXMLElement $instanceNode, array $workIds): ?int
    {
        $title     = trim((string) ($instanceNode->xpath('bf:title/bf:Title/bf:mainTitle')[0] ?? ''));
        $pubPlace  = trim((string) ($instanceNode->xpath('bf:provisionActivity//bf:Place/rdfs:label')[0] ?? ''));
        $publisher = trim((string) ($instanceNode->xpath('bf:provisionActivity//bf:agent//rdfs:label')[0] ?? ''));
        $pubDate   = trim((string) ($instanceNode->xpath('bf:provisionActivity/bf:ProvisionActivity/bf:date')[0] ?? ''));

        // Accept either an ISBN or the LCCN slot the exporter writes into.
        $isbn = trim((string) ($instanceNode->xpath('bf:identifiedBy/bf:Isbn/rdf:value')[0] ?? ''));
        if ($isbn === '') {
            $isbn = trim((string) ($instanceNode->xpath('bf:identifiedBy/bf:LCCN/rdf:value')[0] ?? ''));
        }

        $fields = [
            'publisher' => $publisher,
            'pub_place' => $pubPlace,
            'pub_date'  => $pubDate,
            'isbn'      => $isbn,
        ];

        $workUri = $this->referencedUri($instanceNode, 'bf:instanceOf');
        if ($workUri !== '' && isset($workIds[$workUri])) {
            $this->works->applyInstanceFields($workIds[$workUri], $fields);
            return $workIds[$workUri];
        }

        if ($title !== '') {
            $existing = $this->works->findIdByTitle($title);
            if ($existing !== null) {
                $this->works->applyInstanceFields($existing, $fields);
                return $existing;
            }

            return $this->works->createFromBibframe($fields + ['title' => $title]);
        }

        Log::warning('[Bibframe] Skipped a bf:Instance with no title and no resolvable bf:instanceOf.');

        return null;
    }

    /**
     * Attach a BIBFRAME Item node to its Instance as a physical copy.
     *
     * @param  array<string, int> $instanceIds Instance rdf:about => library_item.id
     * @return int|null                        library_copy.id
     */
    protected function importItemNode(\SimpleXMLElement $itemNode, array $instanceIds): ?int
    {
        $instanceUri = $this->referencedUri($itemNode, 'bf:itemOf');
        $libraryItemId = $instanceIds[$instanceUri] ?? null;

        // A single-Instance document can attach unambiguously without bf:itemOf.
        if ($libraryItemId === null && count($instanceIds) === 1) {
            $libraryItemId = reset($instanceIds);
        }

        if ($libraryItemId === null) {
            Log::warning('[Bibframe] Skipped a bf:Item that names no bf:itemOf Instance.');
            return null;
        }

        $barcode = trim((string) ($itemNode->xpath('bf:identifiedBy/bf:Barcode/rdf:value')[0] ?? ''));

        return $this->works->addCopy((int) $libraryItemId, $barcode ?: null);
    }

    /**
     * Serialise BF RDF into the requested format.
     * Currently returns XML as-is; other serialisations are stubs for future.
     *
     * @param string $rdf   BIBFRAME RDF/XML
     * @param string $format xml | rdfxml | turtle | ntriples | json-ld
     * @return string
     */
    protected function serialise(string $rdf, string $format): string
    {
        if (! in_array($format, ['turtle', 'ntriples', 'json-ld'], true)) {
            return $rdf;
        }
        // These used to return the RDF/XML with a "#" comment line on top,
        // which is neither valid XML nor Turtle, N-Triples or JSON-LD.
        if (! class_exists(\EasyRdf\Graph::class)) {
            throw new \RuntimeException('BIBFRAME ' . $format . ' export needs easyrdf/easyrdf.');
        }
        \EasyRdf\RdfNamespace::set('bf', 'http://id.loc.gov/ontologies/bibframe/');
        $graph = new \EasyRdf\Graph();
        $graph->parse($rdf, 'rdfxml');

        return $format === 'json-ld' ? $this->toExpandedJsonLd($graph) : $graph->serialise($format);
    }

    /**
     * Expanded JSON-LD (a single top-level array of node objects) built from
     * the graph. EasyRdf hands JSON-LD to ml/json-ld, which is not installed;
     * expanded form needs no @context, so it is written directly.
     * ponytail: no compaction or @context; add ml/json-ld if compact output is wanted.
     */
    protected function toExpandedJsonLd(\EasyRdf\Graph $graph): string
    {
        $nodes = [];
        foreach ($graph->toRdfPhp() as $subject => $props) {
            $node = ['@id' => $subject];
            foreach ($props as $predicate => $values) {
                foreach ($values as $v) {
                    if ($predicate === 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' && $v['type'] !== 'literal') {
                        $node['@type'][] = $v['value'];
                        continue;
                    }
                    if ($v['type'] === 'literal') {
                        $o = ['@value' => $v['value']];
                        if (! empty($v['lang'])) {
                            $o['@language'] = $v['lang'];
                        } elseif (! empty($v['datatype'])) {
                            $o['@type'] = $v['datatype'];
                        }
                    } else {
                        $o = ['@id' => $v['value']];
                    }
                    $node[$predicate][] = $o;
                }
            }
            $nodes[] = $node;
        }

        return json_encode($nodes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }

    /**
     * Proxy content to OpenRiC for authoritative RiC-O handling.
     * OpenRiC is the round-trippable RiC-O surface; BIBFRAME here is a reader.
     *
     * @param string $rdfContent
     * @param string $action   import | export | validate
     * @return array
     */
    protected function proxyToOpenric(string $rdfContent, string $action): array
    {
        // No OpenRiC service address set: nothing is sent anywhere.
        if ($this->openricUrl === '') {
            return ['proxied' => false, 'via' => 'openric', 'url' => ''];
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['Accept' => 'application/json'])
                ->post("{$this->openricUrl}/api/ric/bibframe/{$action}", [
                    'rdf' => $rdfContent,
                ]);

            if ($response->successful()) {
                Log::info("[Bibframe] OpenRiC {$action} proxy successful", $response->json());
                return $response->json();
            }

            Log::warning("[Bibframe] OpenRiC proxy failed with status {$response->status()}");
        } catch (\Throwable $e) {
            Log::warning("[Bibframe] OpenRiC not available: {$e->getMessage()}");
        }

        // Return the stats collected so far (OpenRiC is optional / future)
        return [
            'proxied' => false,
            'via'     => 'openric',
            'url'     => $this->openricUrl,
        ];
    }

    protected function xmlEscape(string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
