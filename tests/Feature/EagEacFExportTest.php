<?php

/**
 * EagEacFExportTest - the ISDIAH repository serializer (EagSerializer) and
 * the ISDF function serializer (EacFSerializer) turn a fixture record into
 * well-formed XML in their declared namespace, with the ISDIAH / ISDF fields
 * in the elements they map to, and markup in the data escaped.
 *
 * The bulk export page posts (with CSRF) to POST /admin/metadata-export/bulk,
 * which returns a ZIP of EAG or EAC-F files; the last tests drive that route
 * as an administrator and check the form and route agree on the method.
 * No EAG or EAC-F schema ships with Heratio and both namespaces are drafts,
 * so there is no schema validation here.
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

use AhgMetadataExport\Services\Exporters\EacFSerializer;
use AhgMetadataExport\Services\Exporters\EagSerializer;
use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EagEacFExportTest extends TestCase
{
    use DatabaseTransactions;

    private function object(string $class): int
    {
        return DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function xpath(string $xml, string $ns): \DOMXPath
    {
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'output is well-formed XML');
        $this->assertSame($ns, $dom->documentElement->namespaceURI);
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('x', $ns);

        return $xp;
    }

    public function test_a_repository_exports_as_eag_with_its_isdiah_fields(): void
    {
        $id = $this->object('QubitRepository');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Test Records Office & Annex',
            'history' => 'Founded in 1910 <by statute>.', 'mandates' => 'Archives Act']);
        DB::table('repository')->insert(['id' => $id, 'identifier' => 'ZA-TRO', 'source_culture' => 'en']);
        DB::table('repository_i18n')->insert(['id' => $id, 'culture' => 'en', 'holdings' => 'Survey maps',
            'opening_times' => 'Mon-Fri 08:00-16:00', 'access_conditions' => 'Open to the public']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'eag-test-'.$id]);
        $cid = DB::table('contact_information')->insertGetId(['actor_id' => $id, 'primary_contact' => 1, 'email' => 'reading@test.invalid',
            'street_address' => '1 Archive Street', 'country_code' => 'ZA', 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('contact_information_i18n')->insert(['id' => $cid, 'culture' => 'en', 'city' => 'Pretoria']);

        $xp = $this->xpath(app(EagSerializer::class)->serializeRepository($id), EagSerializer::NS_EAG);

        $this->assertSame('ZA-TRO', $xp->evaluate('string(//x:control/x:otherRecordId)'));
        $this->assertSame('Test Records Office & Annex', $xp->evaluate('string(//x:archguide/x:identity/x:nameEntry/x:part)'));
        $this->assertSame('ZA-TRO', $xp->evaluate('string(//x:identity/x:repositoryId)'));
        $this->assertSame('Founded in 1910 <by statute>.', $xp->evaluate('string(//x:desc/x:repositoryHistory/x:p)'));
        $this->assertSame('Survey maps', $xp->evaluate('string(//x:desc/x:holdingsDescription/x:p)'));
        $this->assertSame('Mon-Fri 08:00-16:00', $xp->evaluate('string(//x:desc/x:openingTimes/x:p)'));
        $this->assertSame('Open to the public', $xp->evaluate('string(//x:desc/x:accessConditions/x:p)'));
        $this->assertSame('reading@test.invalid', $xp->evaluate('string(//x:email)'));
        $this->assertSame(0.0, $xp->evaluate('count(//*[namespace-uri() != "'.EagSerializer::NS_EAG.'"])'), 'every element is in the EAG namespace');
    }

    public function test_a_missing_repository_gives_an_empty_well_formed_eag_document(): void
    {
        $xp = $this->xpath(app(EagSerializer::class)->serializeRepository(PHP_INT_MAX >> 33), EagSerializer::NS_EAG);
        $this->assertSame(0.0, $xp->evaluate('count(/x:eag/*)'));
    }

    public function test_a_function_exports_as_eac_f_with_its_isdf_fields(): void
    {
        $id = $this->object('QubitFunctionObject');
        DB::table('function_object')->insert(['id' => $id, 'description_identifier' => 'F-001', 'source_culture' => 'en']);
        DB::table('function_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Land surveying & mapping',
            'classification' => '3.1', 'dates' => '1910-1994', 'history' => 'Created under the <Survey> Act.', 'sources' => 'Annual reports']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'eacf-test-'.$id]);

        $xp = $this->xpath(app(EacFSerializer::class)->serializeFunction($id), EacFSerializer::NS_EACF);

        $this->assertSame('eac-f', $xp->evaluate('local-name(/*)'));
        $this->assertNotSame('', $xp->evaluate('string(//x:control/x:recordId)'));
        $this->assertSame('Annual reports', $xp->evaluate('string(//x:control/x:sources/x:source/x:sourceEntry)'));
        $this->assertSame('Land surveying & mapping', $xp->evaluate('string(//x:identity/x:nameEntry/x:part)'));
        $this->assertSame('3.1', $xp->evaluate('string(//x:identity/x:classification)'));
        $this->assertSame('1910-1994', $xp->evaluate('string(//x:description/x:existDates/x:dateRange/x:fromDate)'));
        $this->assertStringContainsString('Created under the <Survey> Act.', $xp->evaluate('string(//x:description)'));
    }

    public function test_a_missing_function_gives_an_empty_well_formed_eac_f_document(): void
    {
        $xp = $this->xpath(app(EacFSerializer::class)->serializeFunction(PHP_INT_MAX >> 33), EacFSerializer::NS_EACF);
        $this->assertSame(0.0, $xp->evaluate('count(/*/*)'));
    }
    private function admin(): User
    {
        $id = $this->object('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'bulk-'.$id, 'email' => uniqid('bulk-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    /** @return array<string, string> file name => contents */
    private function unzip(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'bulk-test-');
        file_put_contents($path, $bytes);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'response is a ZIP');
        $out = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $out[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();
        unlink($path);

        return $out;
    }

    public function test_the_bulk_form_posts_to_a_route_that_accepts_post(): void
    {
        $this->actingAs($this->admin());
        $html = $this->get('/admin/metadata-export/bulk?format=eag')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<form action="([^"]+)" method="post">#', $html);
        preg_match('#<form action="([^"]+)" method="post">#', $html, $m);
        $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create(html_entity_decode($m[1]), 'POST'));
        $this->assertSame('ahgmetadataexport.bulk.export', $route->getName());
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('admin', $route->gatherMiddleware());
        $this->assertStringContainsString('name="_token"', $html, 'the form carries a CSRF token');
    }

    public function test_bulk_eag_export_returns_a_zip_with_the_repository(): void
    {
        $id = $this->object('QubitRepository');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Bulk Records Office']);
        DB::table('repository')->insert(['id' => $id, 'identifier' => 'ZA-BRO', 'source_culture' => 'en']);

        $this->actingAs($this->admin());
        $res = $this->post('/admin/metadata-export/bulk', ['format' => 'eag', 'repository_id' => $id]);
        $res->assertOk();
        $files = $this->unzip(file_get_contents($res->baseResponse->getFile()->getPathname()));

        $this->assertSame(["eag-{$id}.xml"], array_keys($files));
        $xp = $this->xpath($files["eag-{$id}.xml"], EagSerializer::NS_EAG);
        $this->assertSame('Bulk Records Office', $xp->evaluate('string(//x:archguide/x:identity/x:nameEntry/x:part)'));
    }

    public function test_bulk_eac_f_export_returns_one_file_per_function(): void
    {
        $id = $this->object('QubitFunctionObject');
        DB::table('function_object')->insert(['id' => $id, 'description_identifier' => 'F-BULK', 'source_culture' => 'en']);
        DB::table('function_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Bulk function']);

        $this->actingAs($this->admin());
        $res = $this->post('/admin/metadata-export/bulk', ['format' => 'eac-f']);
        $res->assertOk();
        $files = $this->unzip(file_get_contents($res->baseResponse->getFile()->getPathname()));

        $this->assertArrayHasKey("eac-f-{$id}.xml", $files);
        $xp = $this->xpath($files["eac-f-{$id}.xml"], EacFSerializer::NS_EACF);
        $this->assertSame('Bulk function', $xp->evaluate('string(//x:identity/x:nameEntry/x:part)'));
    }

    public function test_bulk_export_is_refused_to_visitors(): void
    {
        $this->post('/admin/metadata-export/bulk', ['format' => 'eag'])->assertRedirect();
    }
}
