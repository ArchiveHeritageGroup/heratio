<?php

/**
 * Login accounts, donors and rights holders are stored as actors with a
 * published status. No public list, page or search may name them, and the
 * unnamed root actor and root repository are not served as agents.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Support\StatusRow;
use AhgSearch\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrivateAgentsDisclosureTest extends TestCase
{
    use DatabaseTransactions;

    private string $word;

    /** @var array<string, array{0:int,1:string}> */
    private array $agents = [];

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->word = 'Privagent'.uniqid();
        foreach (['QubitActor' => 'actor', 'QubitUser' => 'user', 'QubitDonor' => 'donor', 'QubitRightsHolder' => 'rights_holder'] as $class => $table) {
            $id = (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => "$this->word $table"]);
            if ($table !== 'actor') {
                DB::table($table)->insert(['id' => $id] + ($table === 'user' ? ['username' => "u$id", 'email' => "u$id@example.test", 'active' => 1] : []));
            }
            DB::table('slug')->insert(['object_id' => $id, 'slug' => "privagent-$id"]);
            StatusRow::set($id, 158, 160);
            $this->agents[$table] = [$id, "privagent-$id"];
        }
    }

    private function private(): array
    {
        return array_diff_key($this->agents, ['actor' => 1]);
    }

    private function signIn(int $group): void
    {
        $id = $this->agents['user'][0];
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        AclService::forgetUserCaches($id);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($id));
    }

    public function test_the_agent_list_holds_agents_only(): void
    {
        $slugs = [];
        $page = 1;
        do {
            $r = $this->getJson('/api/ric/v1/agents?limit=200&page='.$page)->assertOk();
            $slugs = array_merge($slugs, array_map(fn ($i) => basename($i['@id']), $r->json('ric:items')));
        } while ($page++ * 200 < $r->json('ric:total'));

        $this->assertContains($this->agents['actor'][1], $slugs);
        foreach ($this->private() as $kind => [, $slug]) {
            $this->assertNotContains($slug, $slugs, $kind);
        }
        $roots = DB::table('slug')->whereIn('object_id', [3, 6])->pluck('slug')->all();
        $this->assertSame([], array_values(array_intersect($roots, $slugs)));
        $this->assertCount($r->json('ric:total'), $slugs);
    }

    public function test_a_private_agent_is_refused_on_every_ric_route(): void
    {
        [$id, $slug] = $this->agents['actor'];
        $this->getJson("/api/ric/v1/agents/$slug")->assertOk();
        $this->getJson('/api/ric/v1/graph?uri='.urlencode(url("/actor/$slug")))->assertOk();
        foreach ($this->private() as $kind => [$id, $slug]) {
            foreach (["/api/ric/v1/agents/$slug", "/api/ric/v1/entities/$id/info", "/api/ric/v1/relations-for/$id",
                '/api/ric/v1/graph?uri='.urlencode(url("/actor/$slug")), '/api/ric/v1/graph?uri='.urlencode(url("/repository/$id"))] as $url) {
                $this->assertSame(404, $this->getJson($url)->status(), "$kind $url");
            }
        }
    }

    public function test_a_draft_agent_is_refused_too(): void
    {
        [$id, $slug] = $this->agents['actor'];
        StatusRow::put($id, 158, 159);
        $this->getJson("/api/ric/v1/agents/$slug")->assertNotFound();
        $this->getJson('/api/ric/v1/graph?uri='.urlencode(url("/actor/$slug")))->assertNotFound();
    }

    public function test_the_root_repository_is_not_an_institution(): void
    {
        $slug = DB::table('slug')->where('object_id', 6)->value('slug');
        $this->assertNotContains($slug, array_map(fn ($i) => basename($i['@id']), $this->getJson('/api/ric/v1/repositories?limit=200')->json('ric:items')));
        $this->getJson("/api/ric/v1/repositories/$slug")->assertNotFound();
        $this->getJson("/api/ric/v1/agents/$slug")->assertNotFound();
    }

    public function test_a_relation_to_a_private_agent_is_not_listed(): void
    {
        $rel = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('relation')->insert(['id' => $rel, 'subject_id' => $this->agents['actor'][0], 'object_id' => $this->agents['donor'][0], 'source_culture' => 'en']);
        DB::table('ric_relation_meta')->insert(['relation_id' => $rel, 'rico_predicate' => 'rico:isAssociatedWith', 'dropdown_code' => 'associated_with', 'evidence' => $this->word]);
        $this->getJson('/api/ric/v1/relations?q='.$this->word)->assertOk()->assertJsonPath('pagination.total', 0);
        $this->assertSame([], $this->getJson('/api/ric/v1/relations-for/'.$this->agents['actor'][0])->assertOk()->json('outgoing'));
    }

    public function test_the_public_name_searches_find_the_agent_only(): void
    {
        foreach (['/actor/autocomplete?limit=20&query=', '/api/ric/v1/autocomplete?types=actor&q='] as $url) {
            $this->assertSame([$this->agents['actor'][0]], array_column($this->getJson($url.$this->word)->assertOk()->json(), 'id'), $url);
        }
    }

    public function test_staff_can_still_look_up_donors_and_rights_holders_but_not_accounts(): void
    {
        $this->signIn(102);
        $found = array_column($this->getJson('/actor/autocomplete?limit=20&query='.$this->word)->assertOk()->json(), 'id');
        sort($found);
        $this->assertSame([$this->agents['actor'][0], $this->agents['donor'][0], $this->agents['rights_holder'][0]], $found);
    }

    /** The 3D library writes a label as HTML, and titles are user input. */
    public function test_the_3d_graph_escapes_its_labels(): void
    {
        foreach (['public/vendor/ahg-ric/js/ric-explorer.js', 'public/ric/js/explorer.js', 'packages/ahg-ric/resources/views/_ric-panel.blade.php'] as $file) {
            $this->assertDoesNotMatchRegularExpression("/\\.(node|link)Label\\('/", file_get_contents(base_path($file)), $file);
        }
    }

    public function test_the_site_search_leaves_private_agents_out(): void
    {
        $sent = [];
        Http::fake(function ($request) use (&$sent) {
            $sent[$request->method()][] = $request->data();

            return Http::response(['hits' => ['hits' => []]]);
        });
        $es = app(ElasticsearchService::class);
        $es->autocomplete($this->word);
        $es->globalSearch($this->word);
        $queries = array_values(array_filter($sent['POST'], fn ($b) => isset($b['query']['bool']['must_not'])));
        $this->assertCount(2, $queries);
        foreach ($queries as $body) {
            $ids = collect($body['query']['bool']['must_not'])->pluck('ids.values')->filter()->first();
            $this->assertNotContains((string) $this->agents['actor'][0], $ids);
            foreach ($this->private() as [$id]) {
                $this->assertContains((string) $id, $ids);
            }
        }
        foreach ($this->private() as [$id]) {
            $this->assertFalse($es->indexActor($id)['ok']);
        }
        $this->assertArrayNotHasKey('PUT', $sent);
        $this->assertTrue($es->indexActor($this->agents['actor'][0])['ok']);
    }
}
