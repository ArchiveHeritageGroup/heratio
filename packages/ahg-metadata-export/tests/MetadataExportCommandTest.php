<?php

/**
 * MetadataExportCommandTest - ahg:metadata-export writes what the real
 * serializers write (record page, OAI-PMH, admin export), not placeholders;
 * the withdrawn placeholder formats (LIDO, BIBFRAME) are refused with a reason;
 * drafts stay out unless --include-drafts is given.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgMetadataExport\Tests;

use AhgCore\Support\StatusRow;
use AhgInformationObjectManage\Services\InformationObjectService as Io;
use AhgMetadataExport\Services\Exporters\Ead3Serializer;
use AhgMetadataExport\Services\Exporters\PremisSerializer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

// Package tests are not autoloaded; the shared fixture and schema check live here.
require_once __DIR__.'/EadSchemaValidationTest.php';

class MetadataExportCommandTest extends TestCase
{
    use DatabaseTransactions;

    private int $fonds;

    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->fonds = EadSchemaValidationTest::buildFixture();
        $this->out = sys_get_temp_dir().'/heratio-mdexport-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->out);
        parent::tearDown();
    }

    private function slug(int $id): string
    {
        return (string) DB::table('slug')->where('object_id', $id)->value('slug');
    }

    private function export(array $options): int
    {
        return Artisan::call('ahg:metadata-export', $options + ['--output' => $this->out]);
    }

    public function test_each_format_is_the_real_serializer_output(): void
    {
        $slug = $this->slug($this->fonds);
        $this->assertSame(0, $this->export(['--format' => 'all', '--slug' => $slug]));
        $file = fn (string $f, string $ext = 'xml') => (string) file_get_contents("{$this->out}/{$this->fonds}.{$f}.{$ext}");

        // EAD3: the OAI-PMH oai_ead3 body as a document.
        $this->assertSame('<?xml version="1.0" encoding="UTF-8"?>'."\n".(new Ead3Serializer)->serializeRecord($this->fonds, 'en', false)."\n", $file('ead3'));
        // MARC21: byte for byte the record page MARCXML download.
        $this->assertSame($this->get("/informationobject/$slug/export/marcxml")->assertOk()->getContent(), $file('marc21'));
        // RiC-O: the record page JSON-LD download.
        $this->assertSame($this->get("/informationobject/$slug/export/rico")->assertOk()->getContent(), $file('rico', 'jsonld'));
        // PREMIS: the admin PREMIS serializer.
        $this->assertSame((new PremisSerializer)->serializeRecord($this->fonds, 'en', false), $file('premis'));

        // None of the old placeholders survive.
        $this->assertStringContainsString('ZZ Schema Person', $file('ead3'));
        $this->assertStringNotContainsString('urn:ric:io:', $file('rico', 'jsonld'));
        $this->assertStringNotContainsString('<leader>     ngm', $file('marc21'));
        $this->assertSame([], EadSchemaValidationTest::schemaErrors($file('ead3'), 'upstream/ead3.xsd'));
        $this->assertSame([], EadSchemaValidationTest::schemaErrors($file('marc21'), 'MARC21slim.xsd'));
    }

    public function test_withdrawn_placeholder_formats_are_refused_with_a_reason(): void
    {
        foreach (['lido', 'bibframe'] as $format) {
            $this->assertSame(1, $this->export(['--format' => $format, '--slug' => $this->slug($this->fonds)]));
            $this->assertStringContainsString("format {$format} is not available", Artisan::output());
            $this->assertFileDoesNotExist("{$this->out}/{$this->fonds}.{$format}.xml");
        }
        $this->assertSame(0, Artisan::call('ahg:metadata-export', ['--list' => true]));
        $this->assertSame(['ead3', 'marc21', 'rico', 'premis'], array_values(array_filter(array_map(
            fn ($l) => trim(ltrim(trim($l), '- ')), explode("\n", Artisan::output())))));
    }

    public function test_drafts_stay_out_unless_asked_for(): void
    {
        $draft = Io::create(['title' => 'ZZ Export command draft', 'parent_id' => $this->fonds], 'en');
        StatusRow::set($draft, 158, 159);
        $slug = $this->slug($this->fonds);

        $this->export(['--format' => 'ead3', '--slug' => $slug, '--include-children' => true]);
        $this->assertFileExists("{$this->out}/{$this->fonds}.ead3.xml");
        $this->assertFileDoesNotExist("{$this->out}/{$draft}.ead3.xml");

        $this->export(['--format' => 'ead3', '--slug' => $slug, '--include-children' => true, '--include-drafts' => true]);
        $this->assertFileExists("{$this->out}/{$draft}.ead3.xml");
    }
}
