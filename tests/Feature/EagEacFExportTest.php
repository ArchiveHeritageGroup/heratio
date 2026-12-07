<?php

/**
 * EagEacFExportTest - the ISDIAH repository serializer (EagSerializer) and
 * the ISDF function serializer (EacFSerializer) turn a fixture record into
 * well-formed XML in their declared namespace, with the ISDIAH / ISDF fields
 * in the elements they map to, and markup in the data escaped.
 *
 * Neither serializer is reachable from a route or command today (the admin
 * export page lists "eag" and "eac-f", but its form posts to a GET-only
 * route and no controller or command calls either class), so these tests
 * exercise the classes directly. No EAG or EAC-F schema ships with Heratio
 * and both namespaces are drafts, so there is no schema validation here.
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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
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
}
