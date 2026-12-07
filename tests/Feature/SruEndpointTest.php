<?php

/**
 * SruEndpointTest - the SRU 2.0 endpoint at /sru (ahg-z3950): explain and
 * searchRetrieve answer with well-formed XML in the SRU response namespace
 * and report version 2.0; a CQL query finds a fixture library record in
 * MARCXML and Dublin Core; drafts and non-library records never appear, even
 * through an OR clause; errors come back as standard numbered diagnostics.
 *
 * The ahg-z3950 package tests are excluded from phpunit.xml (#1135), so this
 * lives in tests/Feature where it runs.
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

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SruEndpointTest extends TestCase
{
    use DatabaseTransactions;

    private const SRU = 'http://docs.oasis-open.org/ns/search-ws/sruResponse';

    private const DIAG = 'http://docs.oasis-open.org/ns/search-ws/diagnostic';

    private const MARC = 'http://www.loc.gov/MARC21/slim';

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        // A word no real record carries, so counts are exact on a shared database.
        $this->token = 'sruzq'.Str::lower(Str::random(10));
    }

    private function libraryRecord(string $title, bool $published, string $standard = 'library'): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en', 'source_standard' => $standard]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'sru-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        $itemId = (int) DB::table('library_item')->insertGetId([
            'information_object_id' => $id, 'isbn' => '978'.random_int(1000000000, 9999999999),
            'publisher' => 'SRU Fixture Press', 'publication_date' => '2001', 'created_at' => now(),
        ]);
        DB::table('library_item_creator')->insert(['library_item_id' => $itemId, 'name' => 'Sru, Author', 'role' => 'author', 'sort_order' => 0, 'created_at' => now()]);

        return $itemId;
    }

    private function xpath(string $query): \DOMXPath
    {
        $response = $this->get('/sru?'.$query);
        $response->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML((string) $response->getContent()), 'SRU response is not well-formed XML');
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('sru', self::SRU);
        $xp->registerNamespace('diag', self::DIAG);
        $xp->registerNamespace('marc', self::MARC);
        $xp->registerNamespace('zr', 'http://explain.z3950.org/dtd/2.0/');
        $xp->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');

        return $xp;
    }

    public function test_explain_is_well_formed_and_reports_version_2_0(): void
    {
        foreach (['', 'operation=explain'] as $query) {
            $xp = $this->xpath($query);
            $this->assertSame(1, $xp->query('/sru:explainResponse')->length);
            $this->assertSame('2.0', $xp->evaluate('string(/sru:explainResponse/sru:version)'));
            $this->assertSame('2.0', $xp->evaluate('string(//zr:explain/zr:serverInfo/@version)'));
            $this->assertSame('SRU', $xp->evaluate('string(//zr:explain/zr:serverInfo/@protocol)'));
            $this->assertGreaterThan(0, $xp->query('//zr:indexInfo/zr:index')->length);
            $this->assertSame(1, $xp->query('//zr:schemaInfo/zr:schema[@name="marcxml"]')->length);
        }
    }

    public function test_search_retrieve_finds_a_published_library_record_in_marcxml(): void
    {
        $itemId = $this->libraryRecord('SRU Fixture '.$this->token, true);

        $xp = $this->xpath('operation=searchRetrieve&version=2.0&query='.urlencode('dc.title = "'.$this->token.'"'));

        $this->assertSame('2.0', $xp->evaluate('string(/sru:searchRetrieveResponse/sru:version)'));
        $this->assertSame('1', $xp->evaluate('string(/sru:searchRetrieveResponse/sru:numberOfRecords)'));
        $this->assertSame(1, $xp->query('//sru:record')->length);
        $this->assertSame('1', $xp->evaluate('string(//sru:record/sru:recordPosition)'));
        $this->assertSame((string) $itemId, $xp->evaluate('string(//sru:recordData/marc:record/marc:controlfield[@tag="001"])'));
        $this->assertSame('SRU Fixture '.$this->token, $xp->evaluate('string(//marc:datafield[@tag="245"]/marc:subfield[@code="a"])'));
        $this->assertSame('Sru, Author', $xp->evaluate('string(//marc:datafield[@tag="100"]/marc:subfield[@code="a"])'));
        $this->assertSame(0, $xp->query('//sru:diagnostics')->length);
    }

    public function test_search_retrieve_dublin_core_schema(): void
    {
        $this->libraryRecord('SRU DC '.$this->token, true);

        $xp = $this->xpath('operation=searchRetrieve&recordSchema=dc&query='.urlencode($this->token));

        $this->assertSame('1', $xp->evaluate('string(//sru:numberOfRecords)'));
        $this->assertSame('SRU DC '.$this->token, $xp->evaluate('string(//sru:recordData//dc:title)'));
        $this->assertSame('Sru, Author', $xp->evaluate('string(//sru:recordData//dc:creator)'));
    }

    public function test_paging_follows_start_record_and_maximum_records(): void
    {
        $ids = [];
        for ($i = 0; $i < 3; $i++) {
            $ids[] = $this->libraryRecord('SRU Page '.$i.' '.$this->token, true);
        }

        $seen = [];
        for ($start = 1; $start <= 3; $start++) {
            $xp = $this->xpath('operation=searchRetrieve&maximumRecords=1&startRecord='.$start.'&query='.urlencode('title = '.$this->token));
            $this->assertSame('3', $xp->evaluate('string(//sru:numberOfRecords)'));
            $this->assertSame(1, $xp->query('//sru:record')->length);
            $this->assertSame((string) $start, $xp->evaluate('string(//sru:recordPosition)'));
            $seen[] = (int) $xp->evaluate('string(//marc:controlfield[@tag="001"])');
        }
        sort($seen);
        $this->assertSame($ids, $seen);
    }

    public function test_drafts_and_non_library_records_never_appear(): void
    {
        $this->libraryRecord('SRU Draft '.$this->token, false);
        $this->libraryRecord('SRU Archive '.$this->token, true, 'isad');
        $this->libraryRecord('SRU Public '.$this->token, true);

        $xp = $this->xpath('operation=searchRetrieve&query='.urlencode($this->token));
        $this->assertSame('1', $xp->evaluate('string(//sru:numberOfRecords)'));
        $this->assertSame('SRU Public '.$this->token, $xp->evaluate('string(//marc:datafield[@tag="245"]/marc:subfield[@code="a"])'));

        // An OR clause must not lift the published and catalogue gates.
        $xp = $this->xpath('operation=searchRetrieve&query='.urlencode('title = "SRU Public '.$this->token.'" OR title = "SRU Draft '.$this->token.'" OR title = "SRU Archive '.$this->token.'"'));
        $this->assertSame('1', $xp->evaluate('string(//sru:numberOfRecords)'));
        $titles = [];
        foreach ($xp->query('//marc:datafield[@tag="245"]/marc:subfield[@code="a"]') as $node) {
            $titles[] = $node->textContent;
        }
        $this->assertSame(['SRU Public '.$this->token], $titles);
    }

    public function test_errors_are_numbered_sru_diagnostics(): void
    {
        $cases = [
            'operation=bogus' => 'info:srw/diagnostic/1/4',
            'operation=searchRetrieve' => 'info:srw/diagnostic/1/7',
        ];
        foreach ($cases as $query => $uri) {
            $xp = $this->xpath($query);
            $this->assertSame($uri, $xp->evaluate('string(//sru:diagnostics/diag:diagnostic/diag:uri)'), $query);
            $this->assertSame('0', $xp->evaluate('string(//sru:numberOfRecords)'));
            $this->assertSame('2.0', $xp->evaluate('string(//sru:version)'));
        }
    }

    public function test_an_unknown_record_schema_gives_diagnostic_66_not_a_default_schema(): void
    {
        $this->libraryRecord('SRU Schema '.$this->token, true);

        $xp = $this->xpath('operation=searchRetrieve&recordSchema=mods&query='.urlencode($this->token));
        $this->assertSame('info:srw/diagnostic/1/66', $xp->evaluate('string(//sru:diagnostics/diag:diagnostic/diag:uri)'));
        $this->assertSame('Unknown schema for retrieval', $xp->evaluate('string(//diag:diagnostic/diag:message)'));
        $this->assertSame('mods', $xp->evaluate('string(//diag:diagnostic/diag:details)'));
        $this->assertSame(0.0, $xp->evaluate('count(//sru:record)'), 'no records in a fall-back schema');

        // The schema URIs the endpoint does serve still work.
        $xp = $this->xpath('operation=searchRetrieve&recordSchema=info:srw/schema/1/dc-v1.1&query='.urlencode($this->token));
        $this->assertSame(0.0, $xp->evaluate('count(//diag:diagnostic)'));
        $this->assertSame(1.0, $xp->evaluate('count(//sru:record//dc:title)'));
    }

    public function test_response_reports_the_version_served(): void
    {
        $this->libraryRecord('SRU Version '.$this->token, true);

        $xp = $this->xpath('operation=searchRetrieve&version=9.9&query='.urlencode($this->token));
        $this->assertSame('2.0', $xp->evaluate('string(/sru:searchRetrieveResponse/sru:version)'));
    }
}
