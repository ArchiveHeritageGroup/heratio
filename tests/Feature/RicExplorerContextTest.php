<?php

/**
 * RicExplorerContextTest - the RiC Explorer adds records that share the
 * record's place, drawn as dashed context links, leaves drafts out for
 * visitors, and keeps them out of the RiC JSON-LD export (heratio#1806).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicExplorerContextTest extends TestCase
{
    use DatabaseTransactions;

    private int $centre;

    private int $sharing;

    private int $draft;

    private int $place;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->place = $this->objectRow('QubitTerm');
        DB::table('term')->insert(['id' => $this->place, 'taxonomy_id' => 42, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $this->place, 'culture' => 'en', 'name' => 'Ctx place '.$this->place]);

        $this->centre = $this->record(160, 'Ctx centre');
        $this->sharing = $this->record(160, 'Ctx sharing neighbour');
        $this->draft = $this->record(159, 'Ctx draft neighbour');
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(int $status, string $title): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'identifier' => 'ctx-'.$id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title.' '.$id]);
        StatusRow::set($id, 158, $status);
        $rel = $this->objectRow('QubitObjectTermRelation');
        DB::table('object_term_relation')->insert(['id' => $rel, 'object_id' => $id, 'term_id' => $this->place]);

        return $id;
    }

    public function test_the_explorer_adds_a_record_sharing_the_place_as_a_dashed_context_link(): void
    {
        $graph = $this->get("/admin/ric/data?id={$this->centre}")->assertOk()->json('graphData');

        $byLabel = [];
        foreach ($graph['nodes'] as $n) {
            $byLabel[$n['label']] = $n;
        }
        $this->assertTrue($byLabel["Ctx centre {$this->centre}"]['central'] ?? false, 'the record is marked as the centre');
        $neighbour = $byLabel["Ctx sharing neighbour {$this->sharing}"] ?? null;
        $this->assertNotNull($neighbour, 'a record with the same place is added');
        $this->assertTrue($neighbour['context']);

        $ctxEdges = array_values(array_filter($graph['edges'], fn ($e) => ($e['source'] ?? '') === $neighbour['id']));
        $this->assertCount(1, $ctxEdges);
        $this->assertTrue($ctxEdges[0]['context']);
        $this->assertStringEndsWith('/term/'.$this->place, $ctxEdges[0]['target']);
    }

    public function test_the_moving_graph_can_be_paused_and_starts_still_for_reduced_motion(): void
    {
        $html = $this->get(route('ric.explorer'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'btn btn-light ric-motion-btn'), 'Pause on the page and in full screen');
        $this->assertStringContainsString('ric-graph-alive.js?v=', $html);
        $this->assertStringContainsString('var motionPaused = window.RicGraphAlive.calm();', $html);

        $js = file_get_contents(public_path('vendor/ahg-ric/js/ric-graph-alive.js'));
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $js);
    }

    public function test_the_record_panel_draws_with_the_same_code_as_the_explorer(): void
    {
        $html = view('ahg-ric::_ric-panel', ['resourceId' => $this->centre, 'alwaysShow' => true])->render();

        foreach (['ric-icons.js', 'ric-explorer.js', 'ric-graph-alive.js'] as $file) {
            $this->assertStringContainsString($file.'?v=', $html);
        }
        $this->assertStringContainsString('id="ric-panel-legend"', $html);
        $this->assertSame(2, substr_count($html, 'ric-motion-btn"><i'), 'Pause on the panel and in full screen');
        $this->assertStringNotContainsString('cytoscape({', $html, 'no drawing code of its own');
    }

    public function test_a_draft_sharing_the_place_is_left_out_for_visitors(): void
    {
        $body = $this->get("/admin/ric/data?id={$this->centre}")->assertOk()->getContent();

        $this->assertStringContainsString("Ctx sharing neighbour {$this->sharing}", $body);
        $this->assertStringNotContainsString("Ctx draft neighbour {$this->draft}", $body);
    }

    public function test_the_jsonld_export_does_not_carry_context_records(): void
    {
        $body = $this->get("/admin/ric/export/jsonld?id={$this->centre}")->getContent();

        $this->assertStringNotContainsString('Ctx sharing neighbour', $body);
    }
}
