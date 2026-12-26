<?php

/**
 * RicShaclConformanceTest - RiC-O output is validated, not just labelled.
 *
 *  - Freshly generated RiC-O (JSON-LD and Turtle record export, agent JSON-LD)
 *    for a fixture record + agent + creation relation + extents MUST conform
 *    to the strict conformance shapes (tools/ric_conformance_shapes.ttl).
 *  - A negative control (rico:hasExtent as a literal) MUST NOT conform, so
 *    the gate is shown to bite.
 *  - Entity addresses come from the one setting, config('ric.base_uri'):
 *    APP_URL + /ric when RIC_BASE_URI is unset, RIC_BASE_URI when set, and
 *    the default address resolves on the install itself.
 *
 * The SHACL checks need pyshacl + rdflib. When the configured Python
 * (RIC_SHACL_PYTHON, default python3) cannot import them the SHACL tests are
 * SKIPPED with a message; when it can, non-conformance FAILS. CI installs
 * pyshacl, so CI always runs them.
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

use AhgCore\Constants\TermId;
use AhgRic\Services\RicSerializationService;
use AhgRic\Services\ShaclValidationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RicShaclConformanceTest extends TestCase
{
    use DatabaseTransactions;

    private const RICO = 'https://www.ica.org/standards/RiC/ontology#';

    // ---- entity addresses (one setting) ---------------------------------

    public function test_base_uri_defaults_to_app_url_and_honours_ric_base_uri(): void
    {
        $saved = $this->envSnapshot(['RIC_BASE_URI', 'APP_URL']);
        try {
            $this->setEnv('APP_URL', 'https://archive.example.org/');
            $this->setEnv('RIC_BASE_URI', null);
            $this->assertSame('https://archive.example.org/ric', $this->freshRicConfig()['base_uri']);

            $this->setEnv('RIC_BASE_URI', 'https://ric.example.net/ric');
            $this->assertSame('https://ric.example.net/ric', $this->freshRicConfig()['base_uri']);
        } finally {
            foreach ($saved as $k => $v) {
                $this->setEnv($k, $v);
            }
        }

        // There is only one setting: the package config carries no base URI.
        $this->assertNull(config('ahg-ric.base_uri'));
    }

    public function test_minted_ids_use_the_configured_base_and_the_default_resolves_here(): void
    {
        [$ioId, $slug] = $this->makeRecord();

        // Unset RIC_BASE_URI -> APP_URL + /ric, and the id dereferences on this install.
        $default = rtrim((string) config('app.url'), '/').'/ric';
        config(['ric.base_uri' => $default]);
        $doc = (new RicSerializationService())->serializeRecord($ioId);
        $this->assertSame($default.'/informationobject/'.$slug, $doc['@id']);

        $path = (string) parse_url($doc['@id'], PHP_URL_PATH);
        $this->get($path, ['Accept' => 'application/ld+json'])
            ->assertStatus(303)
            ->assertRedirect('/api/ric/v1/records/'.$slug);

        // Set -> that value is used verbatim.
        config(['ric.base_uri' => 'https://ric.example.net/ric']);
        $doc = (new RicSerializationService())->serializeRecord($ioId);
        $this->assertStringStartsWith('https://ric.example.net/ric/informationobject/', $doc['@id']);
    }

    public function test_a_records_creator_link_matches_the_agents_own_address(): void
    {
        [$ioId] = $this->makeRecord('1 box', 'ID-1');
        [$actorId] = $this->makeAgent();
        $this->linkCreator($ioId, $actorId);

        $record = (new RicSerializationService())->serializeRecord($ioId);
        $agent = (new RicSerializationService())->serializeAgent($actorId);
        $creators = $record['rico:hasCreator'] ?? $record['rico:hasOrHadCreator'] ?? [];
        $creators = isset($creators['@id']) ? [$creators] : $creators;
        $this->assertContains($agent['@id'], array_column($creators, '@id'));
    }

    /** OpenRiC 0.63.0 / RiC-O 1.1 forms, checked without the external validator. */
    public function test_agents_repositories_and_files_use_the_current_forms(): void
    {
        $service = new RicSerializationService();
        app()->setLocale('af'); // the class must not depend on the translated type name

        foreach ([131 => 'CorporateBody', 132 => 'Person', 133 => 'Family'] as $typeId => $class) {
            [$ioId, $slug] = $this->makeRecord();
            [$actorId] = $this->makeAgent();
            DB::table('actor')->where('id', $actorId)->update(['entity_type_id' => $typeId]);
            $this->linkCreator($ioId, $actorId);

            $this->assertSame(self::RICO.$class, $service->serializeRecord($ioId)['rico:hasCreator'][0]['@type']);
            $this->assertSame('rico:'.$class, $service->serializeAgent($actorId)['@type']);
        }

        DB::table('actor_i18n')->where('id', $actorId)->update(['mandates' => 'Act 43 of 1996', 'places' => 'Pretoria']);
        $agent = $service->serializeAgent($actorId);
        $this->assertArrayNotHasKey('rico:hasMandate', $agent);
        $this->assertSame('Act 43 of 1996', $agent['rico:authorizedBy'][0]['rico:generalDescription']);
        $this->assertSame('Pretoria', $agent['rico:isAssociatedWithPlace'][0]['rico:name']);

        DB::table('repository')->insert(['id' => $actorId, 'source_culture' => 'en']);
        DB::table('repository_i18n')->insert(['id' => $actorId, 'culture' => 'en', 'access_conditions' => 'By appointment']);
        $repo = $service->serializeRepository($actorId);
        $this->assertArrayNotHasKey('rico:conditionsOfAccess', $repo);
        $this->assertSame('rico:Rule', $repo['rico:isOrWasRegulatedBy'][0]['@type']);
        $this->assertSame('By appointment', $repo['rico:isOrWasRegulatedBy'][0]['rico:generalDescription']);

        $doId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $doId, 'object_id' => $ioId, 'name' => 'scan.png', 'path' => '/', 'mime_type' => 'image/png']);
        $file = $service->serializeRecord($ioId)['rico:hasOrHadInstantiation'][0];
        $this->assertSame('scan.png', $file['rico:title']);
        $this->assertSame('image/png', $file['openricx:hasMimeType']);

        foreach (['ttl', 'rdf'] as $format) {
            $body = $this->get('/api/ric/v1/records/'.$slug.'/export?format='.$format)->assertOk()->getContent();
            $this->assertStringContainsString('https://openric.org/ns/ext/v1#', $body, $format.' declares the prefix');
        }
        $ttl = $this->get('/api/ric/v1/records/'.$slug.'/export?format=ttl')->getContent();
        $this->assertStringContainsString('openricx:hasMimeType "image/png"', $ttl);
    }

    // ---- SHACL conformance of freshly generated output ------------------

    public function test_generated_record_agent_and_relation_conform_to_the_shapes(): void
    {
        $shacl = $this->validatorOrSkip();

        [$ioId, $slug] = $this->makeRecord('12 boxes; 1.5 linear metres', '2025');
        [$actorId, $actorSlug] = $this->makeAgent();
        $this->linkCreator($ioId, $actorId);
        $this->makeManualInstantiation($ioId);

        // JSON-LD record export, exactly as served.
        $res = $this->get('/api/ric/v1/records/'.$slug.'/export?format=jsonld');
        $res->assertOk();
        $graph = json_decode($res->getContent(), true);
        $this->assertIsArray($graph);
        $root = $graph['@graph'][0] ?? [];

        // Not vacuous: the output really has the extent node and the relation.
        $this->assertSame(self::RICO.'Extent', $root['rico:hasExtent']['@type'] ?? null);
        $this->assertSame('12 boxes; 1.5 linear metres', $root['rico:hasExtent']['rico:textualValue'] ?? null);
        $this->assertNotEmpty($root['rico:hasCreator'] ?? $root['rico:hasOrHadCreator'] ?? null,
            'The fixture creation event should serialize as a creator relation.');

        $this->assertConforms($shacl, $graph, 'record export (JSON-LD)');

        // Turtle record export, exactly as served.
        $ttl = $this->get('/api/ric/v1/records/'.$slug.'/export?format=ttl');
        $ttl->assertOk();
        $this->assertStringContainsString('rico:Extent', $ttl->getContent(), 'Turtle must carry the Extent node.');
        $this->assertStringContainsString('"2025"', $ttl->getContent(), 'A numeric-looking identifier stays a string.');
        $this->assertConformsFile($shacl, $ttl->getContent(), 'ttl', 'record export (Turtle)');

        // Agent JSON-LD.
        $agent = (new RicSerializationService())->serializeAgent($actorId);
        $this->assertArrayNotHasKey('error', $agent);
        $this->assertConforms($shacl, $agent, 'agent '.$actorSlug.' (JSON-LD)');

        // The validate-on-export hook now reports real conformance.
        $hook = $this->get('/api/ric/v1/records/'.$slug.'/export?format=jsonld&validate=1');
        $this->assertSame('true', $hook->headers->get('X-SHACL-Validated'));
        $this->assertSame('true', $hook->headers->get('X-SHACL-Conformant'));
    }

    /**
     * heratio#1846 + #1848: a record carrying its accession (with a donor)
     * and an agent carrying a linked mandate still conform.
     */
    public function test_record_with_accession_and_agent_with_mandate_conform(): void
    {
        $shacl = $this->validatorOrSkip();

        [$ioId, $slug] = $this->makeRecord('3 boxes', 'QA-1846');
        [$actorId, $actorSlug] = $this->makeAgent();

        $obj = fn (string $c) => (int) \Illuminate\Support\Facades\DB::table('object')->insertGetId(['class_name' => $c, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        $acc = $obj('QubitAccession');
        \Illuminate\Support\Facades\DB::table('accession')->insert(['id' => $acc, 'identifier' => 'QA-ACC-1846', 'date' => '2026-02-02', 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
        \Illuminate\Support\Facades\DB::table('slug')->insert(['object_id' => $acc, 'slug' => 'qa-shacl-acc-'.$acc]);
        foreach ([[$ioId, $acc, \AhgCore\Constants\TermId::RELATION_ACCESSION], [$acc, $actorId, \AhgCore\Constants\TermId::RELATION_DONOR]] as [$s, $o, $t]) {
            \Illuminate\Support\Facades\DB::table('relation')->insert(['id' => $obj('QubitRelation'), 'subject_id' => $s, 'object_id' => $o, 'type_id' => $t, 'source_culture' => 'en']);
        }

        $record = (new RicSerializationService())->serializeRecord($ioId);
        $this->assertSame('QA-ACC-1846', $record['rico:isOrWasAffectedBy'][0]['rico:identifier'] ?? null);
        $this->assertConforms($shacl, $record, 'record with accession (JSON-LD)');

        $mandates = new \AhgRic\Services\MandateService('en');
        $rule = $mandates->createMandate(['title' => 'QA Archives Act', 'type_id' => 'law', 'citation' => 'Act 1 of 2001']);
        $mandates->link($rule, 'actor', $actorId, ['start_date' => '2001-06-01']);

        $agent = (new RicSerializationService())->serializeAgent($actorId);
        $linked = collect($agent['rico:authorizedBy'] ?? [])->firstWhere('rico:identifier', 'Act 1 of 2001');
        $this->assertNotNull($linked, 'the linked mandate is in the agent export');
        $this->assertConforms($shacl, $agent, 'agent '.$actorSlug.' with mandate (JSON-LD)');

        $ruleDoc = (new RicSerializationService())->serializeRule($rule);
        $this->assertContains('rico:Mandate', (array) $ruleDoc['@type']);
        $this->assertStringEndsWith('/actor/'.$actorSlug, $ruleDoc['rico:authorizes'][0]['@id']);
    }

    /** heratio#1845: a record filed under a class whose function has a retention rule conforms, and so does the function. */
    public function test_record_under_a_function_and_the_function_conform(): void
    {
        $shacl = $this->validatorOrSkip();
        $db = fn (string $t) => \Illuminate\Support\Facades\DB::table($t);

        [$ioId] = $this->makeRecord('1 file', 'QA-1845');
        $fid = (new \AhgFunctionManage\Services\FunctionService('en'))->create(['authorized_form_of_name' => 'QA SHACL function 1845']);
        $rs = (int) $db('rm_retention_schedule')->insertGetId(['schedule_ref' => 'QA-RS-SH', 'title' => 'QA schedule', 'disposal_authority_number' => 'DA SH', 'status' => 'active', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $dc = (int) $db('rm_disposal_class')->insertGetId(['retention_schedule_id' => $rs, 'class_ref' => 'QA-DC', 'title' => 'QA class', 'retention_period_years' => 5, 'disposal_action' => 'destroy', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $node = (int) $db('rm_fileplan_node')->insertGetId(['node_type' => 'series', 'code' => 'QA.SH', 'title' => 'QA SHACL class', 'function_object_id' => $fid, 'disposal_class_id' => $dc, 'status' => 'active', 'lft' => 0, 'rgt' => 0, 'depth' => 0, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        (new \AhgRecordsManage\Services\FilePlanService())->assignRecord($ioId, $node, 1);

        $svc = new RicSerializationService();
        $record = $svc->serializeRecord($ioId);
        $this->assertArrayHasKey('rico:resultsOrResultedFrom', $record);
        $this->assertConforms($shacl, $record, 'record under a function (JSON-LD)');
        $this->assertConforms($shacl, $svc->serializeFunction($fid), 'function with file plan and retention (JSON-LD)');
    }

    /** heratio#1847: a place with dated names, a dated parent and an authority link conforms. */
    public function test_place_with_name_history_conforms(): void
    {
        $shacl = $this->validatorOrSkip();
        $terms = new \AhgTermTaxonomy\Services\TermService();
        $places = new \AhgTermTaxonomy\Services\PlaceService('en');
        $id = (int) \Illuminate\Support\Facades\DB::table('slug')->where('slug', $terms->create(['taxonomy_id' => 42, 'name' => 'QA SHACL Town'], 'en'))->value('object_id');
        $parent = (int) \Illuminate\Support\Facades\DB::table('slug')->where('slug', $terms->create(['taxonomy_id' => 42, 'name' => 'QA SHACL District'], 'en'))->value('object_id');
        $places->addName($id, ['name' => 'QA SHACL Old Town', 'name_type' => 'former', 'language' => 'en', 'start_date' => '1800-01-01', 'end_date' => '1900-01-01']);
        $places->addParent($id, $parent, ['start_date' => '1850-01-01']);
        $places->acceptMatch($id, ['source' => 'geonames', 'external_uri' => 'https://www.geonames.org/1', 'latitude' => 1.5, 'longitude' => 2.5], null);

        $doc = (new RicSerializationService())->serializePlace((int) $places->ricPlace($id)->id);
        $this->assertCount(2, $doc['rico:hasOrHadPlaceName']);
        $this->assertConforms($shacl, $doc, 'place with name history (JSON-LD)');
    }

    public function test_literal_extent_is_rejected(): void
    {
        $shacl = $this->validatorOrSkip();

        $bad = [
            '@context' => ['rico' => self::RICO],
            '@id' => 'https://example.org/ric/informationobject/bad',
            '@type' => self::RICO.'Record',
            'rico:title' => 'Bad extent',
            'rico:hasExtent' => '3 boxes',
        ];
        $r = $shacl->validateDocument($bad);
        $this->assertTrue($r['ran'] ?? false, 'validator did not run: '.($r['reason'] ?? ''));
        $this->assertFalse($r['valid'] ?? true, 'A literal rico:hasExtent must NOT conform.');
    }

    // ---- helpers ---------------------------------------------------------

    private function validatorOrSkip(): ShaclValidationService
    {
        $shacl = app(ShaclValidationService::class);
        if (! $shacl->validatorAvailable()) {
            $this->markTestSkipped('pyshacl/rdflib not importable by the configured Python. '
                .'Install with "pip install pyshacl rdflib" or point RIC_SHACL_PYTHON at a Python that has them. '
                .'CI installs them, so this test runs there.');
        }

        return $shacl;
    }

    private function assertConforms(ShaclValidationService $shacl, array $doc, string $what): void
    {
        $r = $shacl->validateDocument($doc);
        $this->assertTrue($r['ran'] ?? false, "{$what}: validator did not run: ".($r['reason'] ?? ''));
        $this->assertTrue($r['valid'] ?? false, "{$what} does not conform:\n".($r['raw_output'] ?? ''));
    }

    private function assertConformsFile(ShaclValidationService $shacl, string $body, string $ext, string $what): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ric_conf_').'.'.$ext;
        file_put_contents($file, $body);
        try {
            $r = $shacl->validateFile($file);
        } finally {
            @unlink($file);
        }
        $this->assertTrue($r['ran'] ?? false, "{$what}: validator did not run: ".($r['reason'] ?? ''));
        $this->assertTrue($r['valid'] ?? false, "{$what} does not conform:\n".($r['raw_output'] ?? '')."\n---\n".$body);
    }

    /** @return array{0:int,1:string} */
    private function makeRecord(?string $extent = null, ?string $identifier = null): array
    {
        $id = (int) DB::table('object')->insertGetId([
            'class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('information_object')->insert([
            'id' => $id, 'identifier' => $identifier ?? 'CONF-'.$id, 'source_culture' => 'en',
        ]);
        DB::table('information_object_i18n')->insert([
            'id' => $id, 'culture' => 'en', 'title' => 'Conformance Record '.$id,
            'scope_and_content' => 'Fixture for the RiC-O SHACL conformance test.',
            'extent_and_medium' => $extent,
        ]);
        $slug = 'ric-conf-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        \AhgCore\Support\StatusRow::set($id, 158, 160); // published, so the guest API serves it

        return [$id, $slug];
    }

    /** @return array{0:int,1:string} */
    private function makeAgent(): array
    {
        $id = (int) DB::table('object')->insertGetId([
            'class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert([
            'id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Conformance Agent '.$id,
        ]);
        $slug = 'ric-conf-agent-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function linkCreator(int $ioId, int $actorId): void
    {
        $eid = (int) DB::table('object')->insertGetId([
            'class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('event')->insert([
            'id' => $eid, 'type_id' => TermId::EVENT_TYPE_CREATION,
            'object_id' => $ioId, 'actor_id' => $actorId, 'source_culture' => 'en',
        ]);
    }

    private function makeManualInstantiation(int $ioId): void
    {
        if (! Schema::hasTable('ric_instantiation') || ! Schema::hasColumn('ric_instantiation', 'source')) {
            return;
        }
        $id = (int) DB::table('object')->insertGetId([
            'class_name' => 'RicInstantiation', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ric_instantiation')->insert([
            'id' => $id, 'record_id' => $ioId, 'carrier_type' => 'Paper',
            'extent_value' => 3, 'extent_unit' => 'boxes', 'source_culture' => 'en', 'source' => 'manual',
        ]);
    }

    /** Re-evaluate config/ric.php against the current environment. */
    private function freshRicConfig(): array
    {
        return require config_path('ric.php');
    }

    private function envSnapshot(array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $v = getenv($k);
            $out[$k] = $v === false ? ($_ENV[$k] ?? $_SERVER[$k] ?? null) : $v;
        }

        return $out;
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
