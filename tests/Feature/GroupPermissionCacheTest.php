<?php

/**
 * GroupPermissionCacheTest - audit H-06: a change to a group's permissions
 * clears the cached ACL rules of every member at once, instead of letting
 * them run on the old rules for up to five minutes.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAcl\Controllers\TermPermissionController;
use AhgAcl\Services\AclService;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupPermissionCacheTest extends TestCase
{
    use DatabaseTransactions;

    private int $groupId;

    /** @var int[] */
    private array $members = [];

    private int $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->groupId = app(AclService::class)->createGroup(['name' => 'H-06 group '.bin2hex(random_bytes(3))]);
        foreach ([1, 2] as $n) {
            $this->members[] = $id = $this->user("m{$n}");
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $this->groupId]);
        }
        $this->outsider = $this->user('out');
    }

    private function user(string $tag): int
    {
        $u = 'h06'.$tag.bin2hex(random_bytes(3));

        return app(UserService::class)->create(['username' => $u, 'email' => $u.'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'H-06 '.$tag, 'active' => 1, 'groups' => []]);
    }

    private function warm(): void
    {
        foreach ([...$this->members, $this->outsider] as $id) {
            Cache::put("acl_groups_{$id}", ['stale'], 300);
            Cache::put("acl_repo_rules_{$id}", ['stale'], 300);
        }
    }

    private function assertMembersCleared(string $what): void
    {
        foreach ($this->members as $id) {
            $this->assertFalse(Cache::has("acl_groups_{$id}"), "{$what}: acl_groups_{$id} still cached");
            $this->assertFalse(Cache::has("acl_repo_rules_{$id}"), "{$what}: acl_repo_rules_{$id} still cached");
        }
        $this->assertTrue(Cache::has("acl_groups_{$this->outsider}"), "{$what}: a non-member's cache was cleared");
    }

    public function test_saving_a_group_permission_clears_member_caches(): void
    {
        $this->warm();
        $permId = app(AclService::class)->savePermission(['group_id' => $this->groupId, 'action' => 'read', 'grant_deny' => 1]);
        $this->assertMembersCleared('insert');

        $this->warm();
        app(AclService::class)->savePermission(['group_id' => $this->groupId, 'action' => 'read', 'grant_deny' => 0]);
        $this->assertMembersCleared('update');

        $this->warm();
        app(AclService::class)->deletePermission($permId);
        $this->assertMembersCleared('delete');
    }

    public function test_the_group_acl_editor_clears_member_caches(): void
    {
        $repoSlug = DB::table('repository')->join('slug', 'slug.object_id', '=', 'repository.id')->value('slug.slug');
        if (! $repoSlug) {
            $this->markTestSkipped('no repository in this database');
        }
        $this->warm();
        // A repository-scope rule, as the editor posts it.
        app(AclService::class)->applyAclForm($this->groupId, ["read_repo:{$repoSlug}" => AclService::GRANT], ['read'], 'QubitInformationObject');
        $this->assertMembersCleared('applyAclForm');
    }

    public function test_the_group_profile_and_term_matrix_clear_member_caches(): void
    {
        $this->warm();
        app(AclService::class)->saveGroupProfile($this->groupId, ['name' => 'H-06 renamed', 'translate' => 1]);
        $this->assertMembersCleared('saveGroupProfile');

        $taxonomyId = (int) DB::table('taxonomy')->value('id');
        $this->warm();
        app(TermPermissionController::class)->update(Request::create('/admin/term-permissions', 'POST', [
            'group_id' => $this->groupId, 'taxonomy_id' => $taxonomyId, 'action' => 'update', 'grant' => true,
        ]));
        $this->assertMembersCleared('term matrix');
    }
}
