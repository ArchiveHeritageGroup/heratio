<?php

namespace AhgResearch\Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The project collaborators page removes a collaborator through the project
 * page action. Its remove form used to send DELETE to a GET/POST route (405).
 */
class ProjectCollaboratorRemoveTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['research_researcher', 'research_project', 'research_project_collaborator'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("$t not present");
            }
        }
        AclService::forgetUser();
    }

    /** @return array{0: User, 1: int} */
    private function researcher(): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'pcr-'.$id, 'email' => uniqid('pcr-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        Cache::forget("acl_groups_{$id}");
        $rid = (int) DB::table('research_researcher')->insertGetId(['user_id' => $id, 'first_name' => 'Pat', 'last_name' => 'Zq'.$id, 'email' => 'pcr-'.$id.'@example.test', 'status' => 'approved']);

        return [User::findOrFail($id), $rid];
    }

    public function test_owner_removes_a_collaborator_from_the_collaborators_page(): void
    {
        [$owner, $ownerRid] = $this->researcher();
        [$member, $memberRid] = $this->researcher();
        $pid = (int) DB::table('research_project')->insertGetId(['owner_id' => $ownerRid, 'title' => 'Collaborator project ZQ', 'created_at' => now()]);
        DB::table('research_project_collaborator')->insert([
            ['project_id' => $pid, 'researcher_id' => $ownerRid, 'role' => 'owner', 'status' => 'accepted'],
            ['project_id' => $pid, 'researcher_id' => $memberRid, 'role' => 'contributor', 'status' => 'accepted'],
        ]);

        $this->actingAs($owner)->get(route('research.viewProject', $pid))->assertOk()
            ->assertSee(route('research.projectCollaborators', $pid), false);

        $page = $this->actingAs($owner)->get(route('research.projectCollaborators', $pid))->assertOk();
        $page->assertSee('action="'.route('research.viewProject', $pid).'"', false)
            ->assertSee('name="collaborator_researcher_id" value="'.$memberRid.'"', false)
            ->assertDontSee('name="collaborator_researcher_id" value="'.$ownerRid.'"', false)
            ->assertDontSee('name="_method" value="DELETE"', false);

        // A collaborator sees no remove button and cannot remove anyone.
        $this->actingAs($member)->get(route('research.projectCollaborators', $pid))->assertOk()
            ->assertDontSee('name="collaborator_researcher_id"', false);
        $this->actingAs($member)->post(route('research.viewProject', $pid), ['form_action' => 'remove_collaborator', 'collaborator_researcher_id' => $memberRid]);
        $this->assertTrue(DB::table('research_project_collaborator')->where('project_id', $pid)->where('researcher_id', $memberRid)->exists());

        $this->actingAs($owner)->post(route('research.viewProject', $pid), ['form_action' => 'remove_collaborator', 'collaborator_researcher_id' => $memberRid])
            ->assertRedirect(route('research.viewProject', $pid));
        $this->assertFalse(DB::table('research_project_collaborator')->where('project_id', $pid)->where('researcher_id', $memberRid)->exists());
        $this->assertTrue(DB::table('research_project_collaborator')->where('project_id', $pid)->where('researcher_id', $ownerRid)->exists());
    }

    private function record(string $title, bool $published): int
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => $title]);
        DB::table('status')->insert([
            'id' => DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]),
            'object_id' => $io, 'type_id' => 158, 'status_id' => $published ? 160 : 159,
        ]);

        return $io;
    }

    public function test_researcher_opens_annotation_studio_only_for_records_they_may_see(): void
    {
        [$user] = $this->researcher();
        $public = $this->record('Studio public ZQ', true);
        $draft = $this->record('Studio draft ZQ', false);

        $this->actingAs($user)->get(route('research.annotation-studio', $public))->assertOk()->assertSee('Studio public ZQ');
        $this->actingAs($user)->get(route('research.annotation-studio', $draft))->assertNotFound()->assertDontSee('Studio draft ZQ');

        // The sibling research tools on the record page answer the same way.
        foreach (['research.source-assessment'] as $route) {
            $this->actingAs($user)->get(route($route, $public))->assertOk();
            $this->actingAs($user)->get(route($route, $draft))->assertNotFound();
        }
    }
}
