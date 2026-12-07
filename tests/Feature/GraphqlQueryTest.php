<?php

/**
 * GraphqlQueryTest - the GraphQL-style query box at /admin/graphql/execute:
 * every supported query name answers with its documented shape, an anonymous
 * caller is refused, drafts and culturally restricted records are left out
 * for callers who are not administrators, and an unknown query is an error.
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

use AhgCore\Services\AclService;
use AhgCore\Services\TermProtocolGate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

class GraphqlQueryTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private const URL = '/admin/graphql/execute';

    protected function setUp(): void
    {
        parent::setUp();
        TermProtocolGate::forgetMemo();
        AclService::forgetUser();
    }

    protected function tearDown(): void
    {
        TermProtocolGate::forgetMemo();
        parent::tearDown();
    }

    private function record(string $title, bool $published): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'GQL-'.$id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => 'Scope of '.$title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'gql-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    private function actor(string $name, string $class = 'QubitActor'): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name, 'history' => 'History of '.$name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'gql-actor-'.$id]);

        return $id;
    }

    /** A signed-in user who is not an administrator or editor. */
    private function plainUser(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'gql-'.$id, 'email' => uniqid('gql-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        Cache::forget("acl_groups_{$id}");

        $user = new User();
        $user->id = $id;
        $user->exists = true;

        return $user;
    }

    private function ask(string $query, array $variables = []): array
    {
        AclService::forgetUser();
        $response = $this->postJson(self::URL, ['query' => $query, 'variables' => $variables]);
        $response->assertOk();

        return $response->json();
    }

    public function test_anonymous_caller_is_refused(): void
    {
        $this->record('GQL anonymous probe', true);

        $response = $this->post(self::URL, ['query' => '{ informationObjects { id title } }']);

        $this->assertContains($response->getStatusCode(), [302, 401, 403]);
        $this->assertStringNotContainsString('GQL anonymous probe', (string) $response->getContent());
    }

    public function test_unknown_query_returns_an_error_and_no_data(): void
    {
        $this->actingAs($this->mintApiAdmin());

        $json = $this->ask('{ noSuchThing { id } }');

        $this->assertArrayNotHasKey('data', $json);
        $this->assertStringContainsString('Unsupported query', $json['errors'][0]['message']);
    }

    public function test_schema_lists_every_query_name(): void
    {
        $this->actingAs($this->mintApiAdmin());

        $schema = $this->ask('{ __schema { types { name } } }')['data']['__schema'];

        foreach (['informationObject(id: Int!)', 'informationObjects(limit: Int, offset: Int)', 'actor(id: Int!)',
            'actors(limit: Int)', 'repositories', 'researchProject(id: Int!)', 'researchProjects(limit: Int)',
            'researchAnnotations(targetIri: String!)', 'researchCollections(projectId: Int!)',
            'researcherView(researcherId: Int!)', 'ricO(id: Int!)'] as $name) {
            $this->assertArrayHasKey($name, $schema['queries']);
        }
        $this->assertContains('InformationObject', array_column($schema['types'], 'name'));
    }

    public function test_information_object_queries_return_the_documented_fields(): void
    {
        $this->actingAs($this->mintApiAdmin());
        $id = $this->record('GQL shape record', true);

        $one = $this->ask("{ informationObject(id: {$id}) { id title } }")['data']['informationObject'];
        foreach (['id', 'identifier', 'parent_id', 'repository_id', 'level_of_description_id', 'title', 'scope_and_content', 'slug'] as $key) {
            $this->assertArrayHasKey($key, $one);
        }
        $this->assertSame('GQL shape record', $one['title']);
        $this->assertSame('gql-'.$id, $one['slug']);

        $many = $this->ask('{ informationObjects { id title } }', ['limit' => 100])['data']['informationObjects'];
        $this->assertIsArray($many);
        $this->assertLessThanOrEqual(100, count($many));
        foreach ($many as $row) {
            $this->assertSame(['id', 'identifier', 'title', 'slug'], array_keys($row));
        }

        $missing = $this->ask('{ informationObject(id: 999999999) { id } }');
        $this->assertSame('Information object 999999999 not found', $missing['errors'][0]['message']);
    }

    public function test_limit_is_capped_at_one_hundred(): void
    {
        $this->actingAs($this->mintApiAdmin());
        for ($i = 0; $i < 3; $i++) {
            $this->record('GQL cap '.$i, true);
        }

        $rows = $this->ask('{ informationObjects { id } }', ['limit' => 100000])['data']['informationObjects'];
        $this->assertLessThanOrEqual(100, count($rows));

        $one = $this->ask('{ informationObjects { id } }', ['limit' => 1])['data']['informationObjects'];
        $this->assertCount(1, $one);
    }

    public function test_actor_and_repository_queries_return_the_documented_fields(): void
    {
        $this->actingAs($this->mintApiAdmin());
        $actorId = $this->actor('GQL Actor Person');
        $repoId = $this->actor('GQL Repository Place', 'QubitRepository');
        DB::table('repository')->insert(['id' => $repoId, 'source_culture' => 'en']);

        $actor = $this->ask("{ actor(id: {$actorId}) { id } }")['data']['actor'];
        $this->assertSame(['id', 'entity_type_id', 'authorized_form_of_name', 'history', 'slug'], array_keys($actor));
        $this->assertSame('GQL Actor Person', $actor['authorized_form_of_name']);

        $actors = $this->ask('{ actors { id } }', ['limit' => 5])['data']['actors'];
        $this->assertLessThanOrEqual(5, count($actors));
        $this->assertNotEmpty($actors);
        $this->assertSame(['id', 'authorized_form_of_name', 'slug'], array_keys($actors[0]));

        $repos = $this->ask('{ repositories { id } }')['data']['repositories'];
        $this->assertContains('GQL Repository Place', array_column($repos, 'authorized_form_of_name'));
        $this->assertSame(['id', 'authorized_form_of_name', 'slug'], array_keys($repos[0]));

        $missing = $this->ask('{ actor(id: 999999999) { id } }');
        $this->assertSame('Actor 999999999 not found', $missing['errors'][0]['message']);
    }

    public function test_research_queries_return_the_documented_shapes(): void
    {
        $this->actingAs($this->mintApiAdmin());
        $ioId = $this->record('GQL collected record', true);
        $researcherId = DB::table('research_researcher')->insertGetId([
            'user_id' => 0, 'first_name' => 'Gql', 'last_name' => 'Researcher', 'email' => 'gql-researcher@example.test',
        ]);
        $projectId = DB::table('research_project')->insertGetId([
            'owner_id' => $researcherId, 'title' => 'GQL Project', 'visibility' => 'public', 'created_at' => now(),
        ]);
        $collectionId = DB::table('research_collection')->insertGetId([
            'researcher_id' => $researcherId, 'project_id' => $projectId, 'name' => 'GQL Collection', 'is_public' => 1,
        ]);
        DB::table('research_collection_item')->insert(['collection_id' => $collectionId, 'object_id' => $ioId]);
        $iri = 'https://example.test/iiif/gql-'.Str::random(8);
        DB::table('ahg_iiif_annotation')->insert([
            'uuid' => (string) Str::uuid(), 'target_iri' => $iri, 'body_json' => json_encode(['value' => 'note']),
            'visibility' => 'public', 'created_by' => $researcherId, 'project_id' => $projectId, 'created_at' => now(),
        ]);

        $project = $this->ask("{ researchProject(id: {$projectId}) { id } }")['data']['researchProject'];
        $this->assertSame('GQL Project', $project['title']);
        $this->assertSame('GQL Collection', $project['collections'][0]['name']);
        $this->assertArrayHasKey('studio_artefacts', $project);
        $this->assertSame($researcherId, $project['owner_id']);

        $projects = $this->ask('{ researchProjects { id } }', ['limit' => 100])['data']['researchProjects'];
        $this->assertIsArray($projects);
        $this->assertSame(['id', 'title', 'project_type', 'status', 'owner_id', 'owner_first_name', 'owner_last_name'], array_keys($projects[0]));

        $annotations = $this->ask("{ researchAnnotations(targetIri: \"{$iri}\") { uuid } }")['data']['researchAnnotations'];
        $this->assertCount(1, $annotations);
        $this->assertSame(['value' => 'note'], $annotations[0]['body']);
        $this->assertSame(['uuid', 'project_id', 'visibility', 'created_by', 'created_at', 'body'], array_keys($annotations[0]));

        $collections = $this->ask("{ researchCollections(projectId: {$projectId}) { id } }")['data']['researchCollections'];
        $this->assertSame('GQL Collection', $collections[0]['name']);
        $this->assertSame($ioId, $collections[0]['items'][0]['object_id']);
        $this->assertSame('GQL collected record', $collections[0]['items'][0]['title']);

        $view = $this->ask("{ researcherView(researcherId: {$researcherId}) { researcher } }")['data']['researcherView'];
        $this->assertSame(['researcher', 'projects', 'annotations', 'orcid'], array_keys($view));
        $this->assertSame('gql-researcher@example.test', $view['researcher']['email']);
        $this->assertSame([$projectId], array_column($view['projects'], 'id'));
    }

    public function test_ric_o_returns_json_ld_for_a_published_record(): void
    {
        if (! class_exists(\AhgRic\Services\RicSerializationService::class)) {
            $this->actingAs($this->mintApiAdmin());
            $json = $this->ask('{ ricO(id: 2) }');
            $this->assertSame('RiC-O serialisation requires the ahg/ric engine.', $json['errors'][0]['message']);

            return;
        }

        $this->actingAs($this->plainUser());
        $published = $this->record('GQL RiC published', true);
        $draft = $this->record('GQL RiC draft', false);

        $ric = $this->ask("{ ricO(id: {$published}) }")['data']['ricO'];
        $this->assertNotEmpty($ric['@id']);

        $hidden = $this->ask("{ ricO(id: {$draft}) }");
        $this->assertArrayNotHasKey('data', $hidden);
        $this->assertSame("Information object {$draft} not found", $hidden['errors'][0]['message']);
    }

    public function test_drafts_are_hidden_from_a_non_admin_but_shown_to_an_admin(): void
    {
        $published = $this->record('GQL visible published', true);
        $draft = $this->record('GQL hidden draft', false);

        $this->actingAs($this->plainUser());
        $this->assertSame('GQL visible published', $this->ask("{ informationObject(id: {$published}) { id } }")['data']['informationObject']['title']);
        $this->assertSame("Information object {$draft} not found", $this->ask("{ informationObject(id: {$draft}) { id } }")['errors'][0]['message']);
        $this->assertNotContains($draft, $this->allListedIds());

        $this->actingAs($this->mintApiAdmin());
        $this->assertSame('GQL hidden draft', $this->ask("{ informationObject(id: {$draft}) { id } }")['data']['informationObject']['title']);
    }

    public function test_culturally_restricted_records_are_hidden_from_a_non_admin(): void
    {
        $restricted = $this->record('GQL restricted published', true);
        DB::table('object_protocol')->insert([
            'target_type' => 'information_object', 'target_id' => $restricted,
            'access_condition' => 'restricted', 'created_at' => now(),
        ]);
        TermProtocolGate::forgetMemo();

        $this->actingAs($this->plainUser());
        $this->assertSame("Information object {$restricted} not found", $this->ask("{ informationObject(id: {$restricted}) { id } }")['errors'][0]['message']);
        $this->assertNotContains($restricted, $this->allListedIds());

        $this->actingAs($this->mintApiAdmin());
        $this->assertSame('GQL restricted published', $this->ask("{ informationObject(id: {$restricted}) { id } }")['data']['informationObject']['title']);
    }

    public function test_private_research_rows_are_hidden_from_a_non_admin(): void
    {
        $researcherId = DB::table('research_researcher')->insertGetId([
            'user_id' => 0, 'first_name' => 'Private', 'last_name' => 'Owner', 'email' => 'gql-private@example.test',
        ]);
        $private = DB::table('research_project')->insertGetId([
            'owner_id' => $researcherId, 'title' => 'GQL Private Project', 'visibility' => 'private', 'created_at' => now(),
        ]);

        $this->actingAs($this->plainUser());
        $this->assertSame("Research project {$private} not found", $this->ask("{ researchProject(id: {$private}) { id } }")['errors'][0]['message']);
        $view = $this->ask("{ researcherView(researcherId: {$researcherId}) { researcher } }")['data']['researcherView'];
        $this->assertSame([], $view['projects']);
        $this->assertNull($view['researcher']['email']);
    }

    /** Every id the informationObjects list hands this caller, page by page. */
    private function allListedIds(): array
    {
        $ids = [];
        for ($offset = 0; ; $offset += 100) {
            $page = $this->ask('{ informationObjects { id } }', ['limit' => 100, 'offset' => $offset])['data']['informationObjects'];
            $ids = array_merge($ids, array_column($page, 'id'));
            if (count($page) < 100) {
                return $ids;
            }
        }
    }
}
