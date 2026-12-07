<?php

/**
 * PremisExportTest - the two PREMIS 3.0 outputs (the staff download at
 * /admin/metadata-export/premis and the preservation module's
 * PremisXmlSerializer behind `php artisan premis:export`) are well-formed,
 * carry a file object with fixity taken from the digital object, and pass
 * the official Library of Congress PREMIS 3.0 schema (premis-v3-0.xsd,
 * vendored under ahg-preservation/resources/schemas/upstream so validation
 * runs offline).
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

use AhgPreservation\Services\PremisXmlSerializer;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PremisExportTest extends TestCase
{
    use DatabaseTransactions;

    private const NS = 'http://www.loc.gov/premis/v3';

    private const XSD = __DIR__.'/../../packages/ahg-preservation/resources/schemas/upstream/premis-v3-0.xsd';

    private const SHA = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

    private int $io;

    private int $do;

    protected function setUp(): void
    {
        parent::setUp();
        $this->io = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $this->io, 'identifier' => 'PREMIS-1', 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'PREMIS fixture']);
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => 'premis-test-'.$this->io]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $this->io, 'type_id' => 158, 'status_id' => 160]);

        $this->do = DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert([
            'id' => $this->do, 'object_id' => $this->io, 'usage_id' => 140, 'mime_type' => 'image/tiff',
            'name' => 'scan-0001.tif', 'path' => '/uploads/r/premis/', 'byte_size' => 4096,
            'checksum' => self::SHA, 'checksum_type' => 'sha256',
        ]);
        DB::table('preservation_event')->insert([
            'digital_object_id' => $this->do, 'event_type' => 'fixity check', 'event_datetime' => '2026-01-02 03:04:05',
            'event_outcome' => 'success', 'linking_agent_type' => 'software', 'linking_agent_value' => 'Heratio fixity',
            'created_at' => now(),
        ]);
    }

    private function load(string $xml): \DOMXPath
    {
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'PREMIS output is well-formed XML');
        libxml_use_internal_errors(true);
        $valid = $dom->schemaValidate(self::XSD);
        $errors = array_map(fn ($e) => 'line '.$e->line.': '.trim($e->message), libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors(false);
        $this->assertTrue($valid, "PREMIS schema errors:\n".implode("\n", $errors));
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('p', self::NS);
        $xp->registerNamespace('xsi', 'http://www.w3.org/2001/XMLSchema-instance');

        return $xp;
    }

    private function assertFileObjectWithFixity(\DOMXPath $xp): void
    {
        $this->assertSame('3.0', $xp->evaluate('string(/p:premis/@version)'));
        $file = '/p:premis/p:object[@xsi:type="premis:file"][p:objectIdentifier/p:objectIdentifierValue="'.$this->do.'"]';
        $this->assertSame(1.0, $xp->evaluate('count('.$file.')'), 'one file object for the digital object');
        $this->assertSame(self::SHA, $xp->evaluate('string('.$file.'/p:objectCharacteristics/p:fixity/p:messageDigest)'));
        $this->assertSame('SHA-256', strtoupper($xp->evaluate('string('.$file.'/p:objectCharacteristics/p:fixity/p:messageDigestAlgorithm)')));
        $this->assertSame('4096', $xp->evaluate('string('.$file.'/p:objectCharacteristics/p:size)'));
        $this->assertSame('scan-0001.tif', $xp->evaluate('string('.$file.'/p:originalName)'));
        $this->assertGreaterThan(0, $xp->evaluate('count(/p:premis/p:event)'), 'the fixity event is exported');
    }

    public function test_the_staff_premis_download_has_a_file_object_with_fixity(): void
    {
        $user = app(UserService::class)->create(['username' => 'premis'.bin2hex(random_bytes(4)), 'email' => 'premis'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'PREMIS test user', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($user));

        $response = $this->get('/admin/metadata-export/premis?io='.$this->io);
        $response->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $this->assertFileObjectWithFixity($this->load($response->getContent()));
    }

    public function test_the_premis_download_needs_a_staff_login(): void
    {
        $this->get('/admin/metadata-export/premis?io='.$this->io)->assertRedirect();
    }

    public function test_the_preservation_serializer_has_a_file_object_with_fixity_and_validates(): void
    {
        $serializer = app(PremisXmlSerializer::class);
        $xml = $serializer->serialize($this->io);
        $this->assertSame([], $serializer->validate($xml));
        $xp = $this->load($xml);
        $this->assertFileObjectWithFixity($xp);
        $this->assertSame(1.0, $xp->evaluate('count(/p:premis/p:object[@xsi:type="premis:intellectualEntity"])'));
        $this->assertSame('PREMIS fixture', $xp->evaluate('string(/p:premis/p:object[@xsi:type="premis:intellectualEntity"]/p:significantProperties[p:significantPropertiesType="title"]/p:significantPropertiesValue)'));
    }

    public function test_validation_uses_the_official_loc_schema(): void
    {
        $xsd = file_get_contents(self::XSD);
        $this->assertStringContainsString('targetNamespace="http://www.loc.gov/premis/v3"', $xsd);
        $this->assertStringContainsString('name="significantPropertiesType"', $xsd, 'the full LoC schema, not a stand-in');
        // An empty significantProperties is invalid PREMIS 3 and must be reported.
        $bad = '<premis:premis xmlns:premis="'.self::NS.'" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" version="3.0">'
            .'<premis:object xsi:type="premis:intellectualEntity"><premis:objectIdentifier><premis:objectIdentifierType>t</premis:objectIdentifierType>'
            .'<premis:objectIdentifierValue>1</premis:objectIdentifierValue></premis:objectIdentifier><premis:significantProperties/></premis:object></premis:premis>';
        $this->assertNotSame([], app(PremisXmlSerializer::class)->validate($bad));
    }
}
