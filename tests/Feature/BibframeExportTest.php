<?php

/**
 * BibframeExportTest - BIBFRAME 2.0 output for a library item: /bibframe/{id}
 * returns well-formed RDF/XML that parses as RDF and describes a bf:Work, a
 * bf:Instance tied to it with bf:instanceOf, its contributor Agent, its ISBN
 * and the physical copy as a bf:Item; the output passes the package's own
 * validator and imports back; a draft record is not served to the public.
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

namespace Tests\Feature;

use AhgBiblioBf\Services\BibframeSerialisationService;
use AhgBiblioBf\Services\BibframeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

class BibframeExportTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private const BF = 'http://id.loc.gov/ontologies/bibframe/';

    private const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

    protected function setUp(): void
    {
        parent::setUp();
        // OpenRiC is an optional mirror; never reach the network from a test.
        Http::fake(['*' => Http::response(['proxied' => true], 200)]);
    }

    private function record(string $title, bool $published): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en', 'source_standard' => 'library']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'bf-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    /** A catalogued library item with one author and one physical copy. */
    private function libraryItem(string $title, bool $published = true): array
    {
        $ioId = $this->record($title, $published);
        $itemId = (int) DB::table('library_item')->insertGetId([
            'information_object_id' => $ioId,
            'isbn' => '9780000000002',
            'publisher' => 'Fixture Press',
            'publication_place' => 'Pretoria',
            'publication_date' => '1999',
            'language' => 'en',
            'material_type' => 'monograph',
            'created_at' => now(),
        ]);
        DB::table('library_item_creator')->insert([
            'library_item_id' => $itemId, 'name' => 'Fixture, Author', 'role' => 'author', 'sort_order' => 0, 'created_at' => now(),
        ]);
        $barcode = 'BF-'.Str::upper(Str::random(10));
        $copyId = (int) DB::table('library_copy')->insertGetId([
            'library_item_id' => $itemId, 'copy_number' => 1, 'barcode' => $barcode, 'status' => 'available', 'created_at' => now(),
        ]);

        return ['item' => $itemId, 'copy' => $copyId, 'barcode' => $barcode];
    }

    private function graph(string $rdfXml): \EasyRdf\Graph
    {
        $graph = new \EasyRdf\Graph();
        $graph->parse($rdfXml, 'rdfxml', 'https://example.test/bibframe/');

        return $graph;
    }

    public function test_work_is_served_as_well_formed_bibframe_rdf(): void
    {
        $fx = $this->libraryItem('BIBFRAME Fixture Work');

        $response = $this->get('/bibframe/'.$fx['item']);
        $response->assertOk();
        $this->assertStringStartsWith('application/rdf+xml', $response->headers->get('Content-Type'));
        $body = (string) $response->getContent();

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($body), 'BIBFRAME output is not well-formed XML');
        $this->assertSame('RDF', $dom->documentElement->localName);
        $this->assertSame(self::RDF, $dom->documentElement->namespaceURI);

        $graph = $this->graph($body);
        $workUri = 'urn:uuid:'.$fx['item'].'-work';
        $instanceUri = 'urn:uuid:'.$fx['item'].'-instance';
        $itemUri = 'urn:uuid:'.$fx['copy'].'-item';

        $this->assertTrue($graph->resource($workUri)->isA(self::BF.'Work'));
        $this->assertSame('BIBFRAME Fixture Work', (string) $graph->get($workUri, '<'.self::BF.'mainTitle>'));

        $instance = $graph->resource($instanceUri);
        $this->assertTrue($instance->isA(self::BF.'Instance'));
        $this->assertSame($workUri, $instance->getResource('<'.self::BF.'instanceOf>')->getUri());
        $this->assertSame($instanceUri, $graph->resource($workUri)->getResource('<'.self::BF.'hasInstance>')->getUri());

        $isbns = $graph->allOfType(self::BF.'Isbn');
        $this->assertCount(1, $isbns, 'ISBN must be typed bf:Isbn');
        $this->assertSame('9780000000002', (string) $isbns[0]->get('<'.self::RDF.'value>'));

        $agents = $graph->allOfType(self::BF.'Agent');
        $this->assertCount(1, $agents);
        $this->assertSame('Fixture, Author', (string) $agents[0]->get('rdfs:label'));

        $item = $graph->resource($itemUri);
        $this->assertTrue($item->isA(self::BF.'Item'), 'the physical copy must be described, not only referenced');
        $this->assertSame($instanceUri, $item->getResource('<'.self::BF.'itemOf>')->getUri());
        $this->assertStringContainsString($fx['barcode'], $body);
    }

    public function test_exported_rdf_passes_validation_and_imports_back(): void
    {
        $fx = $this->libraryItem('BIBFRAME Round Trip Work');
        $service = app(BibframeService::class);
        $rdf = $service->catalogToRdf($fx['item']);

        $issues = $service->validateRdf($rdf);
        $this->assertSame([], $issues['fatal']);
        $this->assertSame([], $issues['errors']);
        $this->assertSame([], $issues['warnings']);

        $copiesBefore = DB::table('library_copy')->where('library_item_id', $fx['item'])->count();
        $stats = $service->importRdf($rdf);

        $this->assertSame(1, $stats['works']);
        $this->assertSame(1, $stats['instances']);
        $this->assertSame(1, $stats['items']);
        $this->assertSame(0, $stats['errors']);
        // The work matched the existing record by title and the copy by its
        // barcode, so importing our own export creates no duplicates.
        $this->assertSame($copiesBefore, DB::table('library_copy')->where('library_item_id', $fx['item'])->count());
        $this->assertSame(1, DB::table('library_copy')->where('barcode', $fx['barcode'])->count());
    }

    public function test_turtle_serialisation_parses_when_available(): void
    {
        $fx = $this->libraryItem('BIBFRAME Turtle Work');
        $service = app(BibframeSerialisationService::class);

        $response = $this->get('/lodsparql/bibframe/'.$fx['item'].'.ttl');

        if (! $service->supports('turtle')) {
            $response->assertStatus(501);

            return;
        }
        $response->assertOk();
        $graph = new \EasyRdf\Graph();
        $graph->parse((string) $response->getContent(), 'turtle');
        $this->assertNotEmpty($graph->allOfType(self::BF.'Work'));
        $this->assertNotEmpty($graph->allOfType(self::BF.'Instance'));
    }

    public function test_unknown_work_is_not_found(): void
    {
        $this->get('/bibframe/999999999')->assertNotFound();
    }

    public function test_draft_record_is_not_served_to_the_public(): void
    {
        $fx = $this->libraryItem('BIBFRAME Draft Secret Title', false);

        $response = $this->get('/bibframe/'.$fx['item']);
        $response->assertNotFound();
        $this->assertStringNotContainsString('Draft Secret Title', (string) $response->getContent());

        $ttl = $this->get('/lodsparql/bibframe/'.$fx['item'].'.ttl');
        $this->assertContains($ttl->getStatusCode(), [404, 501]);
        $this->assertStringNotContainsString('Draft Secret Title', (string) $ttl->getContent());

        // Staff still reach their own drafts.
        $this->actingAs($this->mintApiAdmin());
        \AhgCore\Services\AclService::forgetUser();
        $this->get('/bibframe/'.$fx['item'])->assertOk()->assertSee('Draft Secret Title', false);
    }
    public function test_batch_export_is_one_valid_document_in_each_rdf_format(): void
    {
        $a = $this->libraryItem('BIBFRAME Batch One');
        $b = $this->libraryItem('BIBFRAME Batch Two');
        $service = app(BibframeService::class);
        $works = ['urn:uuid:'.$a['item'].'-work', 'urn:uuid:'.$b['item'].'-work'];

        foreach (['turtle' => 'turtle', 'ntriples' => 'ntriples'] as $format => $parser) {
            $out = $service->catalogToRdfBatch([$a['item'], $b['item']], $format);
            $this->assertStringNotContainsString('<?xml', $out, $format.' must not carry RDF/XML');
            $graph = new \EasyRdf\Graph();
            $graph->parse($out, $parser);
            foreach ($works as $w) {
                $this->assertTrue($graph->resource($w)->isA(self::BF.'Work'), "{$format}: {$w}");
            }
        }
        $this->assertSame(1, substr_count($service->catalogToRdfBatch([$a['item'], $b['item']], 'turtle'), '@prefix bf:'), 'one prefix block');
        $this->assertSame(1, substr_count($service->catalogToRdfBatch([$a['item'], $b['item']], 'xml'), '<rdf:RDF'), 'one RDF/XML root');

        // JSON-LD: one top-level array of expanded node objects.
        $doc = json_decode($service->catalogToRdfBatch([$a['item'], $b['item']], 'json-ld'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($doc);
        $this->assertTrue(array_is_list($doc));
        $byId = [];
        foreach ($doc as $node) {
            $this->assertIsString($node['@id']);
            foreach ($node as $key => $values) {
                if ($key === '@id') {
                    continue;
                }
                $this->assertTrue($key === '@type' || filter_var($key, FILTER_VALIDATE_URL) !== false, "absolute IRI key {$key}");
                foreach ($values as $v) {
                    $this->assertTrue($key === '@type' ? is_string($v) : (isset($v['@id']) xor isset($v['@value'])), "valid value under {$key}");
                }
            }
            $byId[$node['@id']] = $node;
        }
        foreach ($works as $w) {
            $this->assertContains(self::BF.'Work', $byId[$w]['@type']);
        }
        $this->assertSame('BIBFRAME Batch One', $byId[$works[0]][self::BF.'mainTitle'][0]['@value']);
    }

    public function test_batch_export_route_downloads_one_turtle_file(): void
    {
        $a = $this->libraryItem('BIBFRAME Route Batch');
        $this->actingAs($this->mintApiAdmin());

        $res = $this->post('/bibframe/export', ['batch' => 1, 'format' => 'turtle']);
        $res->assertOk();
        $this->assertStringStartsWith('text/turtle', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('.ttl', $res->headers->get('Content-Disposition'));
        $graph = new \EasyRdf\Graph();
        $graph->parse((string) $res->getContent(), 'turtle');
        $this->assertTrue($graph->resource('urn:uuid:'.$a['item'].'-work')->isA(self::BF.'Work'));
    }
}
