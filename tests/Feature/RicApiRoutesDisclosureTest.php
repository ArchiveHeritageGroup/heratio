<?php

/**
 * RicApiRoutesDisclosureTest - the rest of the public RiC API applies the shared disclosure
 * rule (AhgRic\Support\RicDisclosure / DisclosureGate), not only the record, list and export
 * routes: graph, relations, relations-for, hierarchy, record entities, entity info, revisions,
 * thumbnail, autocomplete (records and file names) and the RiC OAI-PMH ListSets.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicApiRoutesDisclosureTest extends TestCase
{
    use DatabaseTransactions;

    private int $secret;

    private int $open;

    private string $secretTitle;

    private string $fileName;

    private int $file;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->secretTitle = 'RicApi embargoed '.uniqid();
        $this->secret = $this->record($this->secretTitle, null);
        $this->open = $this->record('RicApi open '.uniqid(), null);
        DB::table('embargo')->insert(['object_id' => $this->secret, 'embargo_type' => 'full', 'start_date' => now()->subDay()->toDateString(), 'end_date' => now()->addYear()->toDateString(), 'status' => 'active', 'is_active' => 1]);

        // open --has_part--> secret, and secret --is_part_of--> open
        foreach ([[$this->open, $this->secret, 'has_part'], [$this->secret, $this->open, 'is_part_of']] as [$s, $o, $code]) {
            $rel = $this->object('QubitRelation');
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $s, 'object_id' => $o, 'source_culture' => 'en']);
            DB::table('ric_relation_meta')->insert(['relation_id' => $rel, 'rico_predicate' => 'rico:'.$code, 'dropdown_code' => $code, 'evidence' => 'RicApi evidence '.$this->secretTitle]);
        }

        $this->fileName = 'ricapi-'.uniqid().'.jpg';
        $this->file = $this->object('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $this->file, 'object_id' => $this->secret, 'name' => $this->fileName, 'path' => '/uploads/r/'.$this->secret.'/', 'mime_type' => 'image/jpeg']);
        $this->app->forgetInstance(\AhgCore\Services\DisclosureGate::class);
    }

    private function object(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $title, ?int $parent): int
    {
        $id = $this->object('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent ?? 1, 'identifier' => 'ricapi-'.$id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ricapi-'.$id.'-'.uniqid()]);
        StatusRow::set($id, 158, 160);

        return $id;
    }

    public function test_a_restricted_record_is_refused_on_every_per_entity_route(): void
    {
        $s = $this->secret;
        foreach (["/api/ric/v1/entities/$s/info", "/api/ric/v1/records/$s/entities", "/api/ric/v1/hierarchy/$s",
            "/api/ric/v1/relations-for/$s", "/api/ric/v1/records/$s/revisions", "/api/ric/v1/thumbnail/{$this->file}",
            '/api/ric/v1/graph?uri='.urlencode(url("/recordset/$s"))] as $url) {
            $this->assertSame(404, $this->getJson($url)->status(), $url);
        }
    }

    public function test_an_open_records_relations_and_hierarchy_leave_the_restricted_one_out(): void
    {
        $this->assertNotContains($this->secret, array_column(array_merge(
            $this->getJson("/api/ric/v1/relations-for/{$this->open}")->assertOk()->json('outgoing'),
            $this->getJson("/api/ric/v1/relations-for/{$this->open}")->json('incoming')), 'target_id'));
        $this->assertNotContains($this->secret, array_column($this->getJson("/api/ric/v1/hierarchy/{$this->open}")->assertOk()->json('children') ?? [], 'id'));
    }

    public function test_lists_and_search_leave_the_restricted_record_out(): void
    {
        $this->getJson('/api/ric/v1/relations?per_page=200&q='.urlencode($this->secretTitle))->assertOk()->assertJsonPath('pagination.total', 0);
        $this->getJson('/api/ric/v1/autocomplete?types=io&q='.urlencode($this->secretTitle))->assertOk()->assertDontSee($this->secretTitle);
        $this->getJson('/api/ric/v1/autocomplete?types=digital_object&q='.urlencode($this->fileName))->assertOk()->assertDontSee($this->fileName);
        $this->get('/api/ric/v1/oai?verb=ListSets')->assertDontSee($this->secretTitle);
    }

    public function test_the_open_record_is_still_served(): void
    {
        $this->getJson("/api/ric/v1/entities/{$this->open}/info")->assertOk();
        $this->getJson("/api/ric/v1/relations-for/{$this->open}")->assertOk();
    }
}
