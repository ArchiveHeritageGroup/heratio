<?php

/**
 * Heratio - graph nodes carry the @id the RiC API gives the same entity, and
 * prefixed RiC-O or OpenRiC types (Graph Primitives 3.2 and invariant 7;
 * OpenRiC probe of heratio.org, 1 January 2027).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use AhgRic\Http\Controllers\LinkedDataGraphController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicGraphNodeIdentityTest extends TestCase
{
    use DatabaseTransactions;

    private function entity(string $class, string $slug): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return $id;
    }

    public function test_record_graph_root_is_the_records_own_api_id_and_types_are_prefixed(): void
    {
        config(['ric.base_uri' => rtrim(url('/ric'), '/')]);
        $u = uniqid();
        $id = $this->entity('QubitInformationObject', "ricnode-$u");
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => 900000101, 'rgt' => 900000102]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "RicNode $u"]);
        StatusRow::set($id, 158, 160);

        $graph = $this->getJson('/api/ric/v1/graph?uri=' . rawurlencode(url("/ric/recordset/$id")))->assertOk()->json();
        $record = $this->getJson("/api/ric/v1/records/ricnode-$u")->assertOk()->json();

        $this->assertSame($record['@id'], $graph['openric:root']);
        $this->assertSame($record['@id'], $graph['openric:nodes'][0]['id']);
        foreach ($graph['openric:nodes'] as $n) {
            $this->assertStringContainsString(':', $n['type'], "bare type {$n['type']}");
        }
    }

    public function test_agent_and_repository_nodes_and_their_edges_are_rewritten(): void
    {
        $base = 'https://ric.example.test/ric';
        $u = uniqid();
        $actor = $this->entity('QubitActor', "ricnode-actor-$u");
        $repo = $this->entity('QubitRepository', "ricnode-repo-$u");
        $graph = [
            'nodes' => [
                ['id' => "$base/person/$actor", 'label' => 'A', 'type' => 'Person'],
                ['id' => "$base/corporatebody/$repo", 'label' => 'R', 'type' => 'CorporateBody'],
                ['id' => "$base/function/5", 'label' => 'F', 'type' => 'Function'],
                ['id' => "$base/term/9", 'label' => 'T', 'type' => 'Concept'],
            ],
            'edges' => [['source' => "$base/person/$actor", 'target' => "$base/corporatebody/$repo", 'label' => 'related']],
        ];

        $m = new \ReflectionMethod(LinkedDataGraphController::class, 'canonicalise');
        $out = $m->invoke(new LinkedDataGraphController(), $graph, $base);

        $this->assertSame("$base/actor/ricnode-actor-$u", $out['nodes'][0]['id']);
        $this->assertSame('rico:Person', $out['nodes'][0]['type']);
        $this->assertSame("$base/repository/ricnode-repo-$u", $out['nodes'][1]['id']);
        $this->assertSame('repository', $out['nodes'][1]['openric:role']);
        $this->assertSame('openricx:Function', $out['nodes'][2]['type']);
        $this->assertSame('rico:Thing', $out['nodes'][3]['type']);
        $this->assertSame("$base/term/9", $out['nodes'][3]['id'], 'terms keep their stable IRI');
        $this->assertSame(["$base/actor/ricnode-actor-$u", "$base/repository/ricnode-repo-$u"],
            [$out['edges'][0]['source'], $out['edges'][0]['target']]);
    }
}
