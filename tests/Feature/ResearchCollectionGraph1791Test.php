<?php

/**
 * Heratio - relation graph of a research collection (heratio#1791).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResearchCollectionGraph1791Test extends TestCase
{
    use DatabaseTransactions;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tag = 'G'.bin2hex(random_bytes(3));
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $title, bool $published = true, int $parent = InformationObjectService::ROOT_ID): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "{$title} {$this->tag}"]);
        \AhgCore\Services\RecordCreationService::ensurePublicationStatus($id, $published ? 160 : 159);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => strtolower("g-{$title}-{$this->tag}")]);

        return $id;
    }

    private function actor(string $name): int
    {
        $id = $this->obj('QubitActor');
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'entity_type_id' => TermId::ACTOR_ENTITY_PERSON, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => "{$name} {$this->tag}"]);

        return $id;
    }

    private function creator(int $record, int $actor): void
    {
        $id = $this->obj('QubitEvent');
        DB::table('event')->insert(['id' => $id, 'object_id' => $record, 'actor_id' => $actor, 'type_id' => TermId::EVENT_TYPE_CREATION, 'source_culture' => 'en']);
    }

    private function user(): array
    {
        $id = app(UserService::class)->create(['username' => 'rg'.bin2hex(random_bytes(4)), 'email' => 'rg'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Graph researcher', 'active' => 1, 'groups' => []]);
        Cache::forget("acl_groups_{$id}");
        $researcher = (int) DB::table('research_researcher')->insertGetId(['user_id' => $id, 'first_name' => 'Graph', 'last_name' => 'Researcher',
            'email' => "graph{$id}@example.test", 'created_at' => now(), 'updated_at' => now()]);

        return [User::findOrFail($id), $researcher];
    }

    private function nodeIds(array $graph): array
    {
        return array_column($graph['nodes'], 'id');
    }

    private function edge(array $graph, string $from, string $to): ?array
    {
        foreach ($graph['edges'] as $e) {
            if ($e['source'] === $from && $e['target'] === $to) {
                return $e;
            }
        }

        return null;
    }

    public function test_the_graph_shows_catalogue_relations_and_hides_what_the_researcher_may_not_see(): void
    {
        [$user, $researcher] = $this->user();
        $parent = $this->record('Parent');
        $a = $this->record('Letter');
        $b = $this->record('Diary', true, $parent);
        $draftInSet = $this->record('Unpublished', false);
        $related = $this->record('Reply');
        $draftRelated = $this->record('Secret', false);
        $elsewhere = $this->record('Elsewhere');
        $draftElsewhere = $this->record('Hidden elsewhere', false);
        $writer = $this->actor('Writer');
        $this->creator($a, $writer);
        $this->creator($b, $writer);
        $this->creator($elsewhere, $writer);
        $this->creator($draftElsewhere, $writer);

        $type = (int) DB::table('term')->where('taxonomy_id', '!=', 0)->value('id');
        foreach ([$related, $draftRelated] as $other) {
            $rel = $this->obj('QubitRelation');
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $a, 'object_id' => $other, 'type_id' => $type, 'source_culture' => 'en']);
            DB::table('ric_relation_meta')->insert(['relation_id' => $rel, 'rico_predicate' => 'rico:isAssociatedWith']);
        }
        $subject = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $subject, 'taxonomy_id' => InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $subject, 'culture' => 'en', 'name' => "Correspondence {$this->tag}"]);
        DB::table('object_term_relation')->insert(['id' => $this->obj('QubitObjectTermRelation'), 'object_id' => $a, 'term_id' => $subject]);

        $collection = (int) DB::table('research_collection')->insertGetId(['researcher_id' => $researcher, 'name' => "Set {$this->tag}", 'created_at' => now()]);
        foreach ([$a, $b, $draftInSet] as $id) {
            DB::table('research_collection_item')->insert(['collection_id' => $collection, 'object_id' => $id, 'created_at' => now()]);
        }
        DB::table('research_assertion')->insert(['researcher_id' => $researcher, 'project_id' => 0, 'subject_type' => 'information_object', 'subject_id' => $a,
            'subject_label' => 'Letter', 'predicate' => 'answers', 'object_label' => "A claim {$this->tag}", 'assertion_type' => 'relational', 'status' => 'proposed', 'created_at' => now()]);

        $this->actingAs($user);
        $graph = $this->getJson(route('research.collections.graph', $collection).'?format=json')->assertOk()->json();
        $ids = $this->nodeIds($graph);
        foreach (["io:{$a}", "io:{$b}", "io:{$related}", "io:{$parent}", "actor:{$writer}", "term:{$subject}"] as $want) {
            $this->assertContains($want, $ids, $want);
        }
        foreach (["io:{$draftInSet}", "io:{$draftRelated}"] as $hidden) {
            $this->assertNotContains($hidden, $ids, 'a record the researcher may not see is left out');
        }
        $this->assertSame(1, $graph['hidden_records']);
        $this->assertTrue(collect($graph['nodes'])->firstWhere('id', "io:{$a}")['in_set']);
        $this->assertFalse(collect($graph['nodes'])->firstWhere('id', "io:{$related}")['in_set']);
        $this->assertSame('isAssociatedWith', $this->edge($graph, "io:{$a}", "io:{$related}")['label'], 'the RiC predicate labels the relation');
        $this->assertSame("event:".TermId::EVENT_TYPE_CREATION, $this->edge($graph, "actor:{$writer}", "io:{$a}")['type']);
        $this->assertNotNull($this->edge($graph, "io:{$b}", "io:{$parent}"));
        $this->assertNotNull($this->edge($graph, "io:{$a}", "term:{$subject}"));
        $this->assertArrayHasKey('parent', $graph['edge_types']);
        $this->assertArrayHasKey('term:'.InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS, $graph['edge_types']);
        $this->assertStringNotContainsString("claim:", implode(" ", $ids), 'assertions are off unless asked for');

        // Filter by edge type.
        $parents = $this->getJson(route('research.collections.graph', $collection).'?format=json&types[]=parent')->json();
        $this->assertSame(['parent'], array_values(array_unique(array_column($parents['edges'], 'type'))));

        // Expand the writer: the published record elsewhere joins, the draft does not.
        $more = $this->getJson(route('research.collections.graph', $collection)."?format=json&expand=actor:{$writer}")->assertOk()->json();
        $this->assertContains("io:{$elsewhere}", $this->nodeIds($more));
        $this->assertNotContains("io:{$draftElsewhere}", $this->nodeIds($more));

        // The researcher's own assertions as a separate layer.
        $withClaims = $this->getJson(route('research.collections.graph', $collection).'?format=json&assertions=1')->json();
        $claim = collect($withClaims['nodes'])->firstWhere('type', 'claim');
        $this->assertSame("A claim {$this->tag}", $claim['label']);
        $this->assertSame('assertion', $this->edge($withClaims, "io:{$a}", $claim['id'])['layer']);

        // GraphML carries the same graph.
        $xml = $this->get(route('research.collections.graph.graphml', $collection))->assertOk()->getContent();
        $this->assertStringContainsString('<node id="io:'.$a.'">', $xml);
        $this->assertStringNotContainsString('io:'.$draftInSet.'"', $xml);
        $this->assertStringContainsString('isAssociatedWith', $xml);

        // Page and button.
        $this->get(route('research.collections.graph', $collection))->assertOk()->assertSee(__('Relation graph'));
        $this->get(url('/research/viewCollection?id='.$collection))->assertOk()->assertSee(route('research.collections.graph', $collection), false);

        // Bad input is refused.
        $this->getJson(route('research.collections.graph', $collection).'?format=json&expand=../etc')->assertStatus(422);
    }

    public function test_another_researchers_collection_is_refused(): void
    {
        [$owner, $ownerResearcher] = $this->user();
        [$other] = $this->user();
        $collection = (int) DB::table('research_collection')->insertGetId(['researcher_id' => $ownerResearcher, 'name' => 'Private set', 'created_at' => now()]);

        $this->actingAs($other)->get(route('research.collections.graph', $collection))->assertRedirect(route('research.collections'));
        $this->actingAs($other)->get(route('research.collections.graph.graphml', $collection))->assertRedirect(route('research.collections'));
        auth()->logout();
        $this->get(route('research.collections.graph', $collection))->assertRedirect();
    }
}
