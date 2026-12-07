<?php

/**
 * RicOaiRepositoryIdentifierTest - the OpenRiC OAI-PMH endpoint
 * (/api/ric/v1/oai) takes its repository identifier from the same rule as
 * the main /oai provider: the oai_repository_identifier setting, then
 * config('oai.repository_identifier') (OAI_REPOSITORY_IDENTIFIER, else the
 * APP_URL host). It used to use the request Host header, so the same record
 * got a different identifier for each name or address a harvester used.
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

class RicOaiRepositoryIdentifierTest extends TestCase
{
    use DatabaseTransactions;

    private function oaiSetting(string $name, string $value): void
    {
        $id = DB::table('setting')->where('scope', 'oai')->where('name', $name)->value('id');
        if (! $id) {
            $id = DB::table('object')->insertGetId(['class_name' => 'QubitSetting', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('setting')->insert(['id' => $id, 'name' => $name, 'scope' => 'oai', 'source_culture' => 'en']);
        }
        DB::table('setting_i18n')->updateOrInsert(['id' => $id, 'culture' => 'en'], ['value' => $value]);
    }

    private function xpath(string $url): \DOMXPath
    {
        $body = $this->get($url)->assertOk()->getContent();
        $doc = new \DOMDocument;
        $this->assertTrue($doc->loadXML($body), 'response is well-formed XML');
        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('o', 'http://www.openarchives.org/OAI/2.0/');
        $xp->registerNamespace('i', 'http://www.openarchives.org/OAI/2.0/oai-identifier');

        return $xp;
    }

    public function test_identifier_comes_from_config_not_the_request_host(): void
    {
        $this->oaiSetting('oai_repository_identifier', '');
        config(['oai.repository_identifier' => 'config.example.org']);

        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 990001, 'rgt' => 990002, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'RiC OAI stable id']);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        foreach (['harvester-a.test', '10.9.8.7'] as $host) {
            $xp = $this->xpath('http://'.$host.'/api/ric/v1/oai?verb=Identify');
            $this->assertSame('config.example.org', $xp->evaluate('string(//i:repositoryIdentifier)'), "Host {$host}");
            $this->assertSame('oai:config.example.org:1', $xp->evaluate('string(//i:sampleIdentifier)'), "Host {$host}");

            $xp = $this->xpath('http://'.$host.'/api/ric/v1/oai?'.http_build_query(['verb' => 'GetRecord', 'metadataPrefix' => 'oai_dc', 'identifier' => 'oai:whatever:'.$id]));
            $this->assertSame('oai:config.example.org:'.$id, $xp->evaluate('string(//o:header/o:identifier)'), "Host {$host}");
        }
    }

    public function test_the_setting_wins_over_config(): void
    {
        $this->oaiSetting('oai_repository_identifier', 'setting.example.org');
        config(['oai.repository_identifier' => 'config.example.org']);

        $xp = $this->xpath('http://harvester-a.test/api/ric/v1/oai?verb=Identify');
        $this->assertSame('setting.example.org', $xp->evaluate('string(//i:repositoryIdentifier)'));
    }
}
