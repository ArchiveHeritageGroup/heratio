<?php

/**
 * OaiPmhProviderTest - the OAI-PMH 2.0 data provider at /oai, verb by verb:
 * GetRecord in every advertised format, ListIdentifiers and ListRecords with
 * resumption tokens followed to the end, from/until at seconds granularity,
 * ListSets, the protocol error codes, deleted records as Identify advertises
 * them, and that drafts and restricted records never reach a harvester.
 * Dublin Core responses are validated against the published OAI-PMH 2.0 and
 * oai_dc schemas (offline copies in tests/fixtures/oai-pmh).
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
use Tests\TestCase;

class OaiPmhProviderTest extends TestCase
{
    use DatabaseTransactions;

    private const OAI = 'http://www.openarchives.org/OAI/2.0/';

    /**
     * The repository identifier must be a domain name (oai-identifier schema).
     * Without the setting the provider falls back to the request host, which
     * on this LAN box is an IP address and fails the schema - so set it.
     */
    private const REPO = 'heratio.example.org';

    protected function setUp(): void
    {
        parent::setUp();
        $this->oaiSetting('oai_repository_identifier', self::REPO);
    }

    private int $nextLft = 900000;

    /**
     * A record under $parentId with its own closure rows, so set scoping and
     * the setSpec lookup see it the way they see a real description.
     */
    private function record(string $title, bool $published = true, int $parentId = 1, ?string $updatedAt = null): int
    {
        $at = $updatedAt ?? '2026-06-15 12:00:00';
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $at, 'updated_at' => $at]);
        $lft = $this->nextLft;
        $this->nextLft += 2;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parentId, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en', 'identifier' => 'OAI-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => 'Scope of '.$title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'oai-test-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => $at, 'updated_at' => $at]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        DB::table('information_object_closure')->insert(['ancestor' => $id, 'descendant' => $id, 'depth' => 0]);
        foreach (DB::table('information_object_closure')->where('descendant', $parentId)->get() as $up) {
            DB::table('information_object_closure')->insertOrIgnore(['ancestor' => $up->ancestor, 'descendant' => $id, 'depth' => $up->depth + 1]);
        }

        return $id;
    }

    private function oaiId(int $ioId): string
    {
        return 'oai:'.self::REPO.':'.DB::table('information_object')->where('id', $ioId)->value('oai_local_identifier');
    }

    private function oai(array $params): \DOMXPath
    {
        $body = $this->get('/oai?'.http_build_query($params))->assertOk()->getContent();
        $doc = new \DOMDocument;
        $this->assertTrue($doc->loadXML($body), 'response is well-formed XML');
        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('o', self::OAI);
        $xp->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');
        $xp->registerNamespace('oai_dc', 'http://www.openarchives.org/OAI/2.0/oai_dc/');

        return $xp;
    }

    private function errorCode(array $params): ?string
    {
        $err = $this->oai($params)->query('/o:OAI-PMH/o:error');

        return $err->length ? $err->item(0)->getAttribute('code') : null;
    }

    private function assertSchemaValid(\DOMXPath $xp): void
    {
        libxml_use_internal_errors(true);
        libxml_clear_errors();
        $ok = $xp->document->schemaValidate(base_path('tests/fixtures/oai-pmh/responses.xsd'));
        $errors = array_map(fn ($e) => trim($e->message).' (line '.$e->line.')', libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors(false);
        $this->assertTrue($ok, "OAI-PMH response fails the 2.0 schema:\n".implode("\n", $errors));
    }

    /** @return string[] every identifier across all pages, following resumption tokens */
    private function harvest(string $verb, array $params, int &$pages = 0): array
    {
        $ids = [];
        $pages = 0;
        $query = ['verb' => $verb] + $params;
        while (true) {
            $xp = $this->oai($query);
            $this->assertSame(0, $xp->query('/o:OAI-PMH/o:error')->length, 'no error on page '.($pages + 1));
            $pages++;
            foreach ($xp->query('//o:header/o:identifier') as $n) {
                $ids[] = $n->textContent;
            }
            $tok = $xp->query('//o:resumptionToken');
            $token = $tok->length ? trim($tok->item(0)->textContent) : '';
            if ($token === '') {
                if ($pages > 1) {
                    $this->assertSame(1, $tok->length, 'the last page of an incomplete list carries an empty resumptionToken');
                }
                break;
            }
            $this->assertLessThan(50, $pages, 'resumption tokens terminate');
            $query = ['verb' => $verb, 'resumptionToken' => $token];
        }

        return $ids;
    }

    private function oaiSetting(string $name, string $value): void
    {
        $id = DB::table('setting')->where('scope', 'oai')->where('name', $name)->value('id');
        if (! $id) {
            $id = DB::table('object')->insertGetId(['class_name' => 'QubitSetting', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('setting')->insert(['id' => $id, 'name' => $name, 'scope' => 'oai', 'source_culture' => 'en']);
        }
        DB::table('setting_i18n')->updateOrInsert(['id' => $id, 'culture' => 'en'], ['value' => $value]);
    }

    private function setPageSize(int $size): void
    {
        $this->oaiSetting('resumption_token_limit', (string) $size);
    }

    public function test_repository_identifier_comes_from_config_not_the_request_host(): void
    {
        $this->oaiSetting('oai_repository_identifier', '');
        // With no env override the default is the APP_URL host.
        if (! env('OAI_REPOSITORY_IDENTIFIER')) {
            $this->assertSame(parse_url((string) config('app.url'), PHP_URL_HOST), config('oai.repository_identifier'));
        }
        config(['oai.repository_identifier' => 'config.example.org']);
        $this->record('OAI Stable Id');

        foreach (['harvester-a.test', '10.9.8.7'] as $host) {
            $body = $this->get('http://'.$host.'/oai?verb=Identify')->assertOk()->getContent();
            $doc = new \DOMDocument;
            $this->assertTrue($doc->loadXML($body));
            $xp = new \DOMXPath($doc);
            $xp->registerNamespace('i', 'http://www.openarchives.org/OAI/2.0/oai-identifier');
            $this->assertSame('config.example.org', $xp->evaluate('string(//i:repositoryIdentifier)'), "Host {$host}");

            $body = $this->get('http://'.$host.'/oai?'.http_build_query(['verb' => 'ListIdentifiers', 'metadataPrefix' => 'oai_dc']))->assertOk()->getContent();
            $this->assertStringContainsString('oai:config.example.org:', $body, "Host {$host}");
            $this->assertStringNotContainsString('oai:'.$host.':', $body);
        }
    }

    public function test_identify_is_schema_valid_and_advertises_deleted_records_and_seconds(): void
    {
        $xp = $this->oai(['verb' => 'Identify']);
        $this->assertSchemaValid($xp);
        $this->assertSame('YYYY-MM-DDThh:mm:ssZ', $xp->evaluate('string(//o:granularity)'));
        $this->assertSame('transient', $xp->evaluate('string(//o:deletedRecord)'));
        $this->assertSame('2.0', $xp->evaluate('string(//o:protocolVersion)'));
    }

    public function test_get_record_in_every_advertised_format(): void
    {
        $fonds = $this->record('Harvest Fonds');
        $item = $this->record('Harvest Item', true, $fonds);

        $formats = [];
        foreach ($this->oai(['verb' => 'ListMetadataFormats'])->query('//o:metadataPrefix') as $n) {
            $formats[] = $n->textContent;
        }
        foreach (['oai_dc', 'oai_ead', 'oai_ead3', 'mods', 'marcxml'] as $required) {
            $this->assertContains($required, $formats);
        }
        $ricPresent = class_exists(\AhgRic\Services\RicSerializationService::class);
        $this->assertSame($ricPresent, in_array('rico', $formats, true), 'rico is advertised exactly when the RiC engine is present');

        $roots = [
            'oai_dc' => ['http://www.openarchives.org/OAI/2.0/oai_dc/', 'dc'],
            'oai_ead' => ['urn:isbn:1-931666-22-9', 'ead'],
            'oai_ead3' => ['http://ead3.archivists.org/schema/', 'ead'],
            'mods' => ['http://www.loc.gov/mods/v3', 'mods'],
            'marcxml' => ['http://www.loc.gov/MARC21/slim', 'record'],
        ];
        if ($ricPresent) {
            $roots['rico'] = ['http://www.w3.org/1999/02/22-rdf-syntax-ns#', 'RDF'];
        }

        foreach ($roots as $prefix => [$ns, $local]) {
            $xp = $this->oai(['verb' => 'GetRecord', 'identifier' => $this->oaiId($item), 'metadataPrefix' => $prefix]);
            $this->assertSame(0, $xp->query('//o:error')->length, $prefix.' answers without an error');
            $this->assertSame($this->oaiId($item), $xp->evaluate('string(//o:header/o:identifier)'), $prefix);
            $this->assertSame($this->oaiId($fonds), $xp->evaluate('string(//o:header/o:setSpec)'), $prefix.' header names the top-level collection as its set');
            $meta = $xp->query('//o:metadata/*');
            $this->assertSame(1, $meta->length, $prefix.' metadata holds exactly one root element');
            $this->assertSame($ns, $meta->item(0)->namespaceURI, $prefix.' root namespace');
            $this->assertSame($local, $meta->item(0)->localName, $prefix.' root element');
            $this->assertStringContainsString('Harvest Item', $meta->item(0)->textContent, $prefix.' carries the title');
        }

        $dc = $this->oai(['verb' => 'GetRecord', 'identifier' => $this->oaiId($item), 'metadataPrefix' => 'oai_dc']);
        $this->assertSchemaValid($dc);
        $this->assertSame('Harvest Item', $dc->evaluate('string(//oai_dc:dc/dc:title)'));
    }

    public function test_rico_is_refused_when_not_advertised(): void
    {
        if (class_exists(\AhgRic\Services\RicSerializationService::class)) {
            // The engine is installed here: rico is served (checked above), so the
            // refusal path is exercised with a prefix nobody advertises.
            $prefix = 'rico_not_a_format';
        } else {
            $prefix = 'rico';
        }
        $item = $this->record('Format Probe');
        $this->assertSame('cannotDisseminateFormat', $this->errorCode(['verb' => 'GetRecord', 'identifier' => $this->oaiId($item), 'metadataPrefix' => $prefix]));
    }

    public function test_list_identifiers_and_records_follow_resumption_tokens_to_the_end(): void
    {
        $this->setPageSize(2);
        $fonds = $this->record('Paged Fonds');
        $expected = [$this->oaiId($fonds)];
        for ($i = 1; $i <= 6; $i++) {
            $expected[] = $this->oaiId($this->record('Paged Item '.$i, true, $fonds));
        }

        $pages = 0;
        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc'], $pages);
        $this->assertSame($expected, $ids, 'every published record once, in order, across pages');
        $this->assertSame(4, $pages, '7 records at 2 per page');

        $ids = $this->harvest('ListRecords', ['metadataPrefix' => 'oai_dc'], $pages);
        $this->assertSame($expected, $ids);

        // A middle page of ListRecords is itself schema-valid.
        $first = $this->oai(['verb' => 'ListRecords', 'metadataPrefix' => 'oai_dc']);
        $this->assertSchemaValid($first);
        $this->assertSame(2, $first->query('//o:record')->length);
    }

    public function test_bad_resumption_tokens_and_extra_arguments_are_refused(): void
    {
        $this->assertSame('badResumptionToken', $this->errorCode(['verb' => 'ListIdentifiers', 'resumptionToken' => 'not*a*token']));
        $this->assertSame('badResumptionToken', $this->errorCode(['verb' => 'ListRecords', 'resumptionToken' => base64_encode('plain text')]));
        $this->assertSame('badResumptionToken', $this->errorCode(['verb' => 'ListSets', 'resumptionToken' => '%%%']));

        // resumptionToken is exclusive: anything else beside verb is badArgument.
        $token = base64_encode(json_encode(['phase' => 'live', 'cursor' => 0, 'metadataPrefix' => 'oai_dc']));
        $this->assertSame('badArgument', $this->errorCode(['verb' => 'ListIdentifiers', 'resumptionToken' => $token, 'metadataPrefix' => 'oai_dc']));
    }

    public function test_from_and_until_filter_at_seconds_granularity(): void
    {
        $fonds = $this->record('Dated Fonds', true, 1, '2026-01-01 00:00:00');
        $early = $this->record('Early', true, $fonds, '2026-03-10 08:15:29');
        $exact = $this->record('Exact', true, $fonds, '2026-03-10 08:15:30');
        $late = $this->record('Late', true, $fonds, '2026-03-10 08:15:31');

        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc', 'from' => '2026-03-10T08:15:30Z']);
        $this->assertSame([$this->oaiId($exact), $this->oaiId($late)], $ids, 'from is inclusive to the second');

        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc', 'until' => '2026-03-10T08:15:30Z']);
        $this->assertSame([$this->oaiId($fonds), $this->oaiId($early), $this->oaiId($exact)], $ids, 'until is inclusive to the second');

        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc', 'from' => '2026-03-10T08:15:30Z', 'until' => '2026-03-10T08:15:30Z']);
        $this->assertSame([$this->oaiId($exact)], $ids);

        // Day granularity: until=YYYY-MM-DD covers the whole of that day.
        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc', 'from' => '2026-03-10', 'until' => '2026-03-10']);
        $this->assertSame([$this->oaiId($early), $this->oaiId($exact), $this->oaiId($late)], $ids);

        $this->assertSame('noRecordsMatch', $this->errorCode(['verb' => 'ListIdentifiers', 'metadataPrefix' => 'oai_dc', 'from' => '2026-03-10T08:15:32Z']));

        foreach (['2026-13-01', '2026-03-10T25:00:00Z', '2026-03-10T08:15:30', '10/03/2026', '2026-03-10T08:15Z', 'yesterday'] as $bad) {
            $this->assertSame('badArgument', $this->errorCode(['verb' => 'ListIdentifiers', 'metadataPrefix' => 'oai_dc', 'from' => $bad]), 'from='.$bad);
        }
        $this->assertSame('badArgument', $this->errorCode(['verb' => 'ListRecords', 'metadataPrefix' => 'oai_dc', 'from' => '2026-03-10', 'until' => '2026-03-11T00:00:00Z']), 'from and until must share a granularity');
    }

    public function test_list_sets_and_set_scoped_harvest(): void
    {
        $a = $this->record('Set Alpha');
        $b = $this->record('Set Beta');
        $this->record('Set Draft', false);
        $a1 = $this->record('Alpha child', true, $a);
        $b1 = $this->record('Beta child', true, $b);

        $xp = $this->oai(['verb' => 'ListSets']);
        $this->assertSchemaValid($xp);
        $names = [];
        foreach ($xp->query('//o:set') as $s) {
            $names[$xp->evaluate('string(o:setSpec)', $s)] = $xp->evaluate('string(o:setName)', $s);
        }
        $this->assertSame(['Set Alpha', 'Set Beta'], array_values($names), 'published top-level collections only');
        $this->assertArrayHasKey($this->oaiId($a), $names);

        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc', 'set' => $this->oaiId($a)]);
        $this->assertSame([$this->oaiId($a), $this->oaiId($a1)], $ids);
        $this->assertNotContains($this->oaiId($b1), $ids);

        // A set that does not exist matches nothing, rather than the whole corpus.
        $this->assertSame('noRecordsMatch', $this->errorCode(['verb' => 'ListIdentifiers', 'metadataPrefix' => 'oai_dc', 'set' => 'oai:'.self::REPO.':999999999']));
        $this->assertSame('noRecordsMatch', $this->errorCode(['verb' => 'ListRecords', 'metadataPrefix' => 'oai_dc', 'set' => 'no-such-set']));
    }

    public function test_error_codes(): void
    {
        $item = $this->record('Error Probe');

        $this->assertSame('badVerb', $this->errorCode([]));
        $this->assertSame('badVerb', $this->errorCode(['verb' => 'ListEverything']));
        $this->assertSame('badArgument', $this->errorCode(['verb' => 'GetRecord', 'identifier' => $this->oaiId($item)]));
        $this->assertSame('badArgument', $this->errorCode(['verb' => 'Identify', 'extra' => '1']));
        $this->assertSame('idDoesNotExist', $this->errorCode(['verb' => 'GetRecord', 'identifier' => 'oai:'.self::REPO.':999999999', 'metadataPrefix' => 'oai_dc']));
        $this->assertSame('idDoesNotExist', $this->errorCode(['verb' => 'GetRecord', 'identifier' => 'not-an-oai-id', 'metadataPrefix' => 'oai_dc']));
        $this->assertSame('idDoesNotExist', $this->errorCode(['verb' => 'ListMetadataFormats', 'identifier' => 'oai:'.self::REPO.':999999999']));
        $this->assertSame('cannotDisseminateFormat', $this->errorCode(['verb' => 'GetRecord', 'identifier' => $this->oaiId($item), 'metadataPrefix' => 'pdf']));
        $this->assertSame('cannotDisseminateFormat', $this->errorCode(['verb' => 'ListRecords', 'metadataPrefix' => 'pdf']));

        // Error responses are schema-valid too: after badVerb/badArgument the
        // request element carries no attributes (OAI-PMH 2.0 section 3.6).
        foreach ([['verb' => 'ListEverything', 'junk' => 'x'], ['verb' => 'Identify', 'extra' => '1'], ['verb' => 'GetRecord', 'identifier' => 'oai:'.self::REPO.':999999999', 'metadataPrefix' => 'oai_dc']] as $params) {
            $xp = $this->oai($params);
            $this->assertSchemaValid($xp);
            if (in_array($xp->evaluate('string(//o:error/@code)'), ['badVerb', 'badArgument'], true)) {
                $this->assertSame(0, $xp->query('//o:request/@*')->length);
            }
        }
    }

    public function test_drafts_and_restricted_records_never_appear(): void
    {
        $fonds = $this->record('Visible Fonds');
        $draft = $this->record('Draft Item', false, $fonds);
        $restricted = $this->record('Prohibited Item', true, $fonds);
        $visible = $this->record('Visible Item', true, $fonds);
        $draftFonds = $this->record('Draft Fonds', false);
        DB::table('research_rights_policy')->insert([
            'target_type' => 'archival_description', 'target_id' => $restricted,
            'policy_type' => 'prohibition', 'action_type' => 'use',
        ]);

        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc']);
        $this->assertSame([$this->oaiId($fonds), $this->oaiId($visible)], $ids);

        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc')->getContent();
        $this->assertStringNotContainsString('Draft Item', $body);
        $this->assertStringNotContainsString('Prohibited Item', $body);

        foreach ([$draft, $restricted] as $hidden) {
            foreach (['oai_dc', 'oai_ead', 'mods'] as $prefix) {
                $this->assertSame('idDoesNotExist', $this->errorCode(['verb' => 'GetRecord', 'identifier' => $this->oaiId($hidden), 'metadataPrefix' => $prefix]));
            }
            $this->assertSame('idDoesNotExist', $this->errorCode(['verb' => 'ListMetadataFormats', 'identifier' => $this->oaiId($hidden)]), 'format list does not confirm a hidden record exists');
        }

        $sets = $this->get('/oai?verb=ListSets')->getContent();
        $this->assertStringNotContainsString('Draft Fonds', $sets);
        $this->assertStringNotContainsString($this->oaiId($draftFonds).'<', $sets);
    }

    public function test_deleted_records_are_served_as_tombstones(): void
    {
        $fonds = $this->record('Living Fonds', true, 1, '2026-05-01 10:00:00');
        DB::table('oai_deleted_record')->insert(['oai_local_identifier' => 987654321, 'deleted_at' => '2026-05-02 09:30:00', 'reason' => 'test']);
        $gone = 'oai:'.self::REPO.':987654321';

        $xp = $this->oai(['verb' => 'GetRecord', 'identifier' => $gone, 'metadataPrefix' => 'oai_dc']);
        $this->assertSchemaValid($xp);
        $this->assertSame('deleted', $xp->evaluate('string(//o:header/@status)'));
        $this->assertSame('2026-05-02T09:30:00Z', $xp->evaluate('string(//o:header/o:datestamp)'));
        $this->assertSame(0, $xp->query('//o:metadata')->length, 'a deleted record has no metadata');

        // A full harvest walks the live records, then the tombstones.
        $ids = $this->harvest('ListIdentifiers', ['metadataPrefix' => 'oai_dc']);
        $this->assertSame([$this->oaiId($fonds), $gone], $ids);

        // Date filtering applies to the deletion datestamp too.
        $ids = $this->harvest('ListRecords', ['metadataPrefix' => 'oai_dc', 'from' => '2026-05-02T00:00:00Z']);
        $this->assertSame([$gone], $ids);
        $this->assertSame('noRecordsMatch', $this->errorCode(['verb' => 'ListIdentifiers', 'metadataPrefix' => 'oai_dc', 'from' => '2026-05-03T00:00:00Z']));
    }
}
