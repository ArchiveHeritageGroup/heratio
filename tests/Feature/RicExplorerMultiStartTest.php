<?php

/**
 * Heratio - RiC Explorer: people, organisations, subjects and places as starting
 * points, added to the graph on screen (heratio#1806).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicExplorerMultiStartTest extends TestCase
{
    use DatabaseTransactions;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->tag = 'Rms'.bin2hex(random_bytes(3));
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(int $status, string $title): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'identifier' => 'rms-'.$id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        StatusRow::set($id, 158, $status);

        return $id;
    }

    private function actor(string $name, int $status = 160): int
    {
        $id = $this->objectRow('QubitActor');
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'entity_type_id' => 131, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        StatusRow::set($id, 158, $status);

        return $id;
    }

    private function term(int $taxonomy, string $name): int
    {
        $id = $this->objectRow('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'parent_id' => 110, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

        return $id;
    }

    public function test_search_offers_people_subjects_and_places_and_their_graphs_load(): void
    {
        $t = $this->tag;
        $record = $this->record(160, "Letters {$t}");
        $draft = $this->record(159, "Draft letters {$t}");
        $person = $this->actor("Writer {$t}");
        $this->actor("Unpublished writer {$t}", 159);
        $subject = $this->term(InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS, "Shipping {$t}");
        $place = $this->term(InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS, "Harbour town {$t}");
        foreach ([$subject, $place] as $termId) {
            DB::table('object_term_relation')->insert(['id' => $this->objectRow('QubitObjectTermRelation'), 'object_id' => $record, 'term_id' => $termId]);
        }
        $event = $this->objectRow('QubitEvent');
        DB::table('event')->insert(['id' => $event, 'object_id' => $record, 'actor_id' => $person, 'type_id' => 111, 'source_culture' => 'en']);

        $items = collect($this->getJson('/admin/ric/autocomplete?q='.$t)->assertOk()->json());
        $byTitle = $items->keyBy('title');
        $this->assertTrue($byTitle->has("Letters {$t}"));
        $this->assertFalse($byTitle->has("Draft letters {$t}"), 'a visitor is not offered a draft record');
        $this->assertSame($person, (int) $byTitle["Writer {$t}"]['id']);
        $this->assertNotEmpty($byTitle["Writer {$t}"]['kind'], 'the entity type is shown');
        $this->assertFalse($byTitle->has("Unpublished writer {$t}"), 'a visitor is not offered an unpublished authority record');
        $this->assertSame($subject, (int) $byTitle["Shipping {$t}"]['id']);
        $this->assertSame($place, (int) $byTitle["Harbour town {$t}"]['id']);
        $this->assertNotSame($byTitle["Shipping {$t}"]['kind'], $byTitle["Harbour town {$t}"]['kind'], 'subjects and places are told apart');

        // Each starting point has its own graph, which reaches the record.
        foreach ([$person, $subject, $place] as $start) {
            $graph = $this->getJson("/admin/ric/data?id={$start}")->assertOk()->json('graphData');
            $this->assertNotEmpty($graph['nodes'], "graph for {$start}");
            $ids = array_map(fn ($n) => \AhgRic\Support\RicDisclosure::uriId($n['id']), $graph['nodes']);
            $this->assertContains($record, $ids, "the record is reached from {$start}");
            $this->assertNotContains($draft, $ids);
        }
        $this->get("/admin/ric/data?id={$draft}")->assertNotFound();
    }

    public function test_the_explorer_page_has_the_add_switch_clear_button_and_records_list(): void
    {
        $html = $this->get('/admin/ric/explorer')->assertOk()->getContent();
        foreach (['id="ric-add-mode"', 'id="ric-clear-graph-btn"', 'id="ric-zoom-in"', 'id="ric-zoom-fit"', 'id="ric-node-menu-expand"', 'id="ric-context-list"', 'Records in this graph'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }
}
