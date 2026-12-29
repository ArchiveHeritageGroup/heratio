<?php

/**
 * RiC conformance defects the OpenRiC probe found on heratio.org after
 * v1.182.36 (OpenRiC handover 2026-11-26, section 3h, 29 December 2026):
 *
 * - list items carried url('/informationobject/<slug>') identifiers, pages
 *   that do not exist; they now carry the entity's own RiC identifier, the
 *   one its document and the graph use;
 * - the record graph gave internal records (feedback, publication requests,
 *   rights) a node typed with their class name;
 * - the RDF/XML export dropped nested nodes and literal datatypes, so it held
 *   fewer triples than the JSON-LD and Turtle exports.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use AhgRic\Support\JsonLdConverter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicConformanceDefects20261229Test extends TestCase
{
    use DatabaseTransactions;

    private function object(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $slug): int
    {
        $id = $this->object('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => 910000001, 'rgt' => 910000002]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Conformance '.$slug]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        StatusRow::set($id, 158, 160);

        return $id;
    }

    public function test_listed_record_ids_are_the_records_own_ric_identifier(): void
    {
        \AhgCore\Services\AclService::forgetUser();
        $slug = 'ric-conf-'.uniqid();
        $this->record($slug);
        $expected = rtrim((string) config('ric.base_uri'), '/').'/informationobject/'.$slug;

        $ids = collect($this->getJson('/api/ric/v1/records?limit=200&page=1')->json('ric:items'))->pluck('@id');
        $pages = (int) ceil($this->getJson('/api/ric/v1/records?limit=200')->json('ric:total') / 200);
        for ($p = 2; $p <= $pages && ! $ids->contains($expected); $p++) {
            $ids = $ids->merge(collect($this->getJson("/api/ric/v1/records?limit=200&page={$p}")->json('ric:items'))->pluck('@id'));
        }

        $this->assertTrue($ids->contains($expected), 'the list names the record by its RiC identifier');
        $this->assertFalse($ids->contains(url('/informationobject/'.$slug)), 'not by a page that does not exist');
        $this->assertSame($expected, $this->getJson('/api/ric/v1/records/'.$slug)->json('@id'), 'the same identifier as the record document');
    }

    public function test_record_graph_leaves_out_internal_records(): void
    {
        \AhgCore\Services\AclService::forgetUser();
        $slug = 'ric-conf-graph-'.uniqid();
        $rec = $this->record($slug);
        foreach (['QubitFeedback', 'QubitRequestToPublish', 'QubitRights'] as $class) {
            $other = $this->object($class);
            $rel = $this->object('QubitRelation');
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $other, 'object_id' => $rec, 'type_id' => null, 'source_culture' => 'en']);
            DB::table('ric_relation_meta')->insert(['relation_id' => $rel, 'rico_predicate' => 'rico:isRelatedTo']);
        }
        $uri = rtrim((string) config('ric.base_uri'), '/').'/informationobject/'.$slug;

        $res = $this->getJson('/api/ric/v1/graph?uri='.urlencode($uri))->assertOk();

        $types = collect($res->json('openric:nodes'))->pluck('type')->all();
        $this->assertNotEmpty($types);
        foreach ($types as $t) {
            $this->assertStringStartsNotWith('Qubit', (string) $t);
        }
        foreach ($res->json('openric:edges') as $e) {
            $this->assertStringNotContainsString('/qubit', strtolower($e['source'].' '.$e['target']), 'no edge to a left-out node');
        }
    }

    public function test_rdfxml_turtle_and_jsonld_hold_the_same_triples(): void
    {
        $doc = [
            '@context' => ['rico' => 'https://www.ica.org/standards/RiC/ontology#', 'openricx' => 'https://openric.org/ns/ext/v1#'],
            '@id' => 'https://example.test/ric/informationobject/r1',
            '@type' => 'rico:Record',
            'rico:title' => 'Title of object',
            'rico:identifier' => '2025-11-24/146',
            'rico:hasExtent' => ['@type' => 'rico:Extent', 'rico:textualValue' => '1x2x3'],
            'rico:hasOrHadInstantiation' => [['@type' => 'rico:Instantiation', 'rico:title' => 'statue.tiff', 'openricx:size' => 75504986, 'openricx:ratio' => 1.5, 'openricx:public' => true]],
            'rico:hasOrHadHolder' => ['@id' => 'https://example.test/ric/repository/the-archive', '@type' => 'rico:CorporateBody', 'rico:name' => 'The Archive'],
            'rico:scopeAndContent' => ['@value' => 'Beskrywing', '@language' => 'af'],
        ];

        // The probe found JSON-LD and Turtle agreeing and RDF/XML short, so
        // Turtle is the reference here (ml/json-ld is not installed everywhere).
        $ttl = $this->triples(JsonLdConverter::toTurtle($doc), 'turtle');
        $xml = $this->triples(JsonLdConverter::toRdfXml($doc), 'rdfxml');

        $this->assertCount(16, $ttl, 'every value in the document is a triple');
        $this->assertSame($ttl, $xml, 'RDF/XML holds the same triples, datatypes and language tags');
    }

    /** Triples parsed by EasyRdf, blank nodes written as _, sorted. */
    private function triples(string $data, string $format): array
    {
        $g = new \EasyRdf\Graph;
        $g->parse($data, $format, 'https://example.test/');
        $out = [];
        foreach ($g->toRdfPhp() as $s => $props) {
            foreach ($props as $p => $objs) {
                foreach ($objs as $o) {
                    $out[] = $this->line($s, $p, $o['type'] === 'literal' ? ['literal', $o['value'], $o['lang'] ?? null, $o['datatype'] ?? null] : ['iri', $o['value']]);
                }
            }
        }
        sort($out);

        return $out;
    }

    private function line(string $s, string $p, array $o): string
    {
        $blank = fn ($v) => str_starts_with((string) $v, '_:') ? '_' : $v;
        if ($o[0] === 'literal' && in_array($o[3], ['http://www.w3.org/1999/02/22-rdf-syntax-ns#langString', 'http://www.w3.org/2001/XMLSchema#string'], true)) {
            $o[3] = null;
        }

        return json_encode([$blank($s), $p, $o[0] === 'iri' ? ['iri', $blank($o[1])] : $o]);
    }
}
