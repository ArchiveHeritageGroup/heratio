<?php

/**
 * Heratio - the RiC identifiers this site publishes open through its resolver.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgRic\Controllers\RicController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicIdentifierShapeTest extends TestCase
{
    use DatabaseTransactions;

    private function uriFor(string $type, int $id): string
    {
        $c = new RicController();
        $base = new \ReflectionMethod($c, 'ricUriBase');
        $build = new \ReflectionMethod($c, 'buildRecordUri');
        [$baseUri, $instance] = $base->invoke($c);

        return $build->invoke($c, $type, $id, $baseUri, $instance);
    }

    /**
     * The graph identifiers are {RIC_BASE_URI}/{type}/{id}. Until 16 Dec 2026
     * they came from ahg_settings rows holding another product's host and
     * instance name (https://archives.theahg.co.za/ric/atom-psis/...), which
     * no resolver answered.
     */
    public function test_graph_identifiers_use_the_site_base_and_no_instance_segment(): void
    {
        config(['ric.base_uri' => 'https://ric.example.test/ric/']);
        foreach (['ric_base_uri' => 'https://archives.example.test/ric', 'ric_instance_id' => 'atom-psis'] as $k => $v) {
            DB::table('ahg_settings')->updateOrInsert(
                ['setting_key' => $k, 'setting_group' => 'fuseki'],
                ['setting_value' => $v, 'is_locked' => 0]
            );
        }

        $this->assertSame('https://ric.example.test/ric/recordset/42', $this->uriFor('recordset', 42));
        $this->assertSame('https://ric.example.test/ric/term/7', $this->uriFor('term', 7));
    }

    /** A term identifier opens the term page, and its graph for linked-data clients. */
    public function test_a_term_identifier_opens_its_page_and_its_graph(): void
    {
        config(['ric.base_uri' => 'https://ric.example.test/ric']);
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => 35, 'source_culture' => 'en']);
        $slug = 'ric-term-resolver-test-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        $path = parse_url($this->uriFor('term', $id), PHP_URL_PATH);
        $this->assertSame("/ric/term/{$id}", $path);

        $this->get($path)->assertStatus(303)->assertRedirect('/term/'.$slug);
        $this->get($path, ['Accept' => 'application/ld+json'])
            ->assertStatus(303)
            ->assertRedirect('/api/ric/v1/graph?uri='.rawurlencode("https://ric.example.test/ric/term/{$id}"));
    }

    private function record(): array
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $slug = 'ric-resolver-record-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    /** A date identifier opens the record the date belongs to, and its graph for linked-data clients. */
    public function test_a_date_identifier_opens_its_record_and_its_graph(): void
    {
        config(['ric.base_uri' => 'https://ric.example.test/ric']);
        [$recordId, $slug] = $this->record();
        $eventId = DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('event')->insert(['id' => $eventId, 'object_id' => $recordId, 'type_id' => 111, 'source_culture' => 'en']);

        $this->get("/ric/date/{$eventId}")->assertStatus(303)->assertRedirect('/'.$slug);
        $this->get("/ric/date/{$eventId}", ['Accept' => 'application/ld+json'])
            ->assertStatus(303)
            ->assertRedirect('/api/ric/v1/graph?uri='.rawurlencode("https://ric.example.test/ric/date/{$eventId}"));
    }

    /** A finding aid identifier opens the record it describes. */
    public function test_a_finding_aid_identifier_opens_the_record_it_describes(): void
    {
        [$recordId, $slug] = $this->record();
        $faId = DB::table('finding_aid')->insertGetId(['information_object_id' => $recordId, 'name' => 'Test finding aid', 'created_at' => now(), 'updated_at' => now()]);

        $this->get("/ric/findingaid/{$faId}")->assertStatus(303)->assertRedirect('/'.$slug);
        $this->get("/ric/findingaid/{$faId}", ['Accept' => 'application/ld+json'])
            ->assertStatus(303)->assertRedirect('/api/ric/v1/records/'.$slug);
        $this->get('/ric/findingaid/999999999')->assertNotFound();
    }

    /**
     * The triple-store lookup falls back to the identifier the sync mints
     * ({RIC_BASE_URI}/{type}/{id}); until 17 Dec 2026 it built
     * .../atom-psis/entity/{id}, which the sync never wrote.
     */
    public function test_the_triple_store_lookup_uses_the_identifier_the_sync_mints(): void
    {
        config(['ric.base_uri' => 'https://ric.example.test/ric']);
        [$recordId] = $this->record();
        DB::table('information_object')->insert(['id' => $recordId, 'source_culture' => 'en']);
        $actorId = DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $actorId, 'source_culture' => 'en']);

        $svc = app(\AhgRic\Services\RelationshipService::class);
        $resolve = new \ReflectionMethod($svc, 'resolveEntityUri');
        $this->assertSame("https://ric.example.test/ric/record/{$recordId}", $resolve->invoke($svc, $recordId));
        $this->assertSame("https://ric.example.test/ric/person/{$actorId}", $resolve->invoke($svc, $actorId));
        $this->assertNull($resolve->invoke($svc, 999999999));
    }
}
