<?php

/**
 * EadSchemaValidationTest - the EAD 2002 and EAD3 that Heratio emits (record
 * page export, OAI-PMH serializers) validates against the published schemas.
 *
 * Two schema sets live in resources/schemas: the permissive stand-ins the
 * importer reads (ead2002.xsd, ead3.xsd - root element and namespace only),
 * and the full upstream schemas in resources/schemas/upstream (EAD 2002 XSD
 * 2021 revision and EAD3 1.1.1 from the Library of Congress, with the EAD 2002
 * xlink import rewritten to the local xlink.xsd). Output must pass both. All
 * schema loading is local: the libxml entity loader refuses anything that is
 * not a file under resources/schemas, so nothing is fetched from the web.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgMetadataExport\Tests;

use AhgCore\Support\StatusRow;
use AhgInformationObjectManage\Services\InformationObjectService as Io;
use AhgMetadataExport\Services\Exporters\Ead2002Serializer;
use AhgMetadataExport\Services\Exporters\Ead3Serializer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EadSchemaValidationTest extends TestCase
{
    use DatabaseTransactions;

    private const SCHEMAS = __DIR__.'/../resources/schemas';

    private int $fonds;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->fonds = self::buildFixture();
    }

    /** A fonds with a series and an item, dates, extent, creator, access points and notes. */
    public static function buildFixture(): int
    {
        $obj = fn (string $class) => (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
        $level = fn (string $name) => (int) DB::table('term_i18n')->join('term', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', 34)->where('term_i18n.culture', 'en')->where('term_i18n.name', $name)->value('term.id');

        $repo = $obj('QubitRepository');
        DB::table('actor')->insert(['id' => $repo, 'entity_type_id' => 131, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $repo, 'culture' => 'en', 'authorized_form_of_name' => 'ZZ Schema Repository']);

        $fonds = Io::create([
            'title' => 'ZZ Schema fonds & papers', 'identifier' => 'ZZ-SCH-1', 'level_of_description_id' => $level('Fonds'),
            'repository_id' => $repo, 'extent_and_medium' => '3 boxes', 'scope_and_content' => 'Letters & diaries.',
            'arrangement' => 'Two series.', 'archival_history' => 'Kept by the family.', 'acquisition' => 'Donated 1990.',
            'appraisal' => 'None destroyed.', 'accruals' => 'None expected.', 'access_conditions' => 'Open.',
            'reproduction_conditions' => 'Copies on request.', 'physical_characteristics' => 'Some foxing.',
            'finding_aids' => 'Box list.', 'location_of_originals' => 'Here.', 'location_of_copies' => 'Microfilm.',
            'related_units_of_description' => 'See ZZ-SCH-2.', 'revision_history' => '2026-12-07',
        ], 'en');
        StatusRow::set($fonds, 158, 160);
        $series = Io::create(['title' => 'ZZ Schema series', 'identifier' => 'ZZ-SCH-1/1', 'parent_id' => $fonds,
            'level_of_description_id' => $level('Series'), 'extent_and_medium' => '2 boxes', 'scope_and_content' => 'Letters.'], 'en');
        StatusRow::set($series, 158, 160);
        $item = Io::create(['title' => 'ZZ Schema item', 'identifier' => 'ZZ-SCH-1/1/1', 'parent_id' => $series,
            'level_of_description_id' => $level('Item'), 'arrangement' => 'Single letter.'], 'en');
        StatusRow::set($item, 158, 160);

        $creator = $obj('QubitActor');
        DB::table('actor')->insert(['id' => $creator, 'entity_type_id' => 132, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $creator, 'culture' => 'en', 'authorized_form_of_name' => 'ZZ Schema Person',
            'history' => 'Surveyor, 1880-1960.']);
        $event = $obj('QubitEvent');
        DB::table('event')->insert(['id' => $event, 'type_id' => 111, 'object_id' => $fonds, 'actor_id' => $creator,
            'start_date' => '1900-01-01', 'end_date' => '1950-12-31', 'source_culture' => 'en']);
        DB::table('event_i18n')->insert(['id' => $event, 'culture' => 'en', 'date' => '1900-1950']);

        foreach ([35 => 'ZZ Schema subject', 42 => 'ZZ Schema place', 78 => 'ZZ Schema genre'] as $taxonomy => $name) {
            $term = $obj('QubitTerm');
            DB::table('term')->insert(['id' => $term, 'taxonomy_id' => $taxonomy, 'parent_id' => 110, 'source_culture' => 'en']);
            DB::table('term_i18n')->insert(['id' => $term, 'culture' => 'en', 'name' => $name]);
            DB::table('object_term_relation')->insert(['id' => $obj('QubitObjectTermRelation'), 'object_id' => $fonds, 'term_id' => $term]);
        }
        // A record-to-record relation (EAD3 <relations>), typed with a term.
        DB::table('relation')->insert(['id' => $obj('QubitRelation'), 'subject_id' => $fonds, 'object_id' => $item,
            'type_id' => 111, 'source_culture' => 'en']);
        foreach ([120 => 'Published in ZZ Journal.', 124 => 'Described by ZZ archivist.'] as $type => $content) {
            $note = (int) DB::table('note')->insertGetId(['object_id' => $fonds, 'type_id' => $type, 'source_culture' => 'en']);
            DB::table('note_i18n')->insert(['id' => $note, 'culture' => 'en', 'content' => $content]);
        }

        return $fonds;
    }

    /** Validate against a local schema with the web shut out; returns the libxml errors. */
    public static function schemaErrors(string $xml, string $xsd): array
    {
        $root = realpath(self::SCHEMAS);
        libxml_set_external_entity_loader(function ($public, $system) use ($root) {
            $path = $system !== null && ! preg_match('~^[a-z]+://~i', $system) ? realpath($system) : false;

            return $path !== false && str_starts_with($path, $root.DIRECTORY_SEPARATOR) ? $path : null;
        });
        $prev = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $dom = new \DOMDocument();
            if (! $dom->loadXML($xml, LIBXML_NONET)) {
                $ok = false;
            } else {
                $ok = $dom->schemaValidate(self::SCHEMAS.'/'.$xsd);
            }
            $errors = array_map(fn ($e) => 'line '.$e->line.': '.trim($e->message), libxml_get_errors());

            return $ok ? [] : ($errors ?: ['validation failed']);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            libxml_set_external_entity_loader(null);
        }
    }

    private function assertValid(string $xml, string $xsd): void
    {
        $errors = self::schemaErrors($xml, $xsd);
        $this->assertSame([], $errors, "$xsd errors:\n".implode("\n", $errors)."\n\n".$xml);
    }

    private function slug(int $id): string
    {
        return (string) DB::table('slug')->where('object_id', $id)->value('slug');
    }

    public function test_ead2002_from_the_serializer_and_the_record_page_is_one_and_validates(): void
    {
        $oai = (new Ead2002Serializer)->serializeRecord($this->fonds, 'en', true);
        $page = $this->get('/informationobject/'.$this->slug($this->fonds).'/export/ead')->assertOk()->getContent();

        // One path: the record page is the serializer's output with an XML declaration.
        $this->assertSame('<?xml version="1.0" encoding="UTF-8"?>'."\n".$oai."\n", $page);

        foreach (['ead2002.xsd', 'upstream/ead2002.xsd'] as $xsd) {
            $this->assertValid($page, $xsd);
        }
        // Every field the record page emitted before the merge is still there.
        foreach (['<unitid encodinganalog="3.1.1">ZZ-SCH-1</unitid>', 'ZZ Schema fonds &amp; papers', 'normal="1900-01-01/1950-12-31"',
            '<persname>ZZ Schema Person</persname>', '<extent>3 boxes</extent>', '<corpname>ZZ Schema Repository</corpname>',
            '<bioghist encodinganalog="3.2.2"><p>Surveyor, 1880-1960.</p></bioghist>', '<scopecontent encodinganalog="3.3.1">',
            '<arrangement', '<appraisal', '<acqinfo', '<accruals', '<custodhist', '<phystech', '<originalsloc', '<altformavail',
            '<relatedmaterial', '<accessrestrict', '<userestrict', '<otherfindaid',
            '<p>Published in ZZ Journal.</p></bibliography>', '<p><date>2026-12-07</date></p>', '<p>Described by ZZ archivist.</p>',
            '<subject>ZZ Schema subject</subject>', '<geogname>ZZ Schema place</geogname>', '<genreform>ZZ Schema genre</genreform>',
            '<c level="series">', '<c level="item">', 'ZZ Schema item</unittitle>'] as $needle) {
            $this->assertStringContainsString($needle, $page);
        }
    }

    public function test_ead3_from_the_serializer_and_the_record_page_validates(): void
    {
        $oai = (new Ead3Serializer)->serializeRecord($this->fonds, 'en', true);
        $page = $this->get('/informationobject/'.$this->slug($this->fonds).'/export/ead3')->assertOk()->getContent();

        foreach (['ead3.xsd', 'upstream/ead3.xsd'] as $xsd) {
            $this->assertValid($oai, $xsd);
            $this->assertValid($page, $xsd);
        }
        $this->assertStringContainsString('ZZ Schema item', $oai);
        $this->assertStringContainsString('ZZ Schema item', $page);
    }

    public function test_the_schemas_resolve_without_the_network(): void
    {
        // A document the upstream schema rejects proves the schema loaded
        // (an unloadable schema fails differently, with no element errors).
        $errors = self::schemaErrors('<ead xmlns="urn:isbn:1-931666-22-9"><bogus/></ead>', 'upstream/ead2002.xsd');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('bogus', implode("\n", $errors));
    }
}
