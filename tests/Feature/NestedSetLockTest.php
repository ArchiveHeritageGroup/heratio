<?php

/**
 * NestedSetLockTest - audit H-12: every writer that shifts lft/rgt takes the
 * same lock (root row, then the anchor row) through NestedSetLock, so two
 * create paths under one parent keep the nested set and the closure tree in
 * step.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\NestedSetLock;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NestedSetLockTest extends TestCase
{
    use DatabaseTransactions;

    public function test_two_create_paths_under_one_parent_keep_the_tree_contiguous(): void
    {
        Queue::fake();
        Http::fake();

        $parentId = InformationObjectService::create(['title' => 'H-12 parent '.bin2hex(random_bytes(3))]);
        $parentSlug = DB::table('slug')->where('object_id', $parentId)->value('slug');

        // Path 1: the web service.
        $children = [InformationObjectService::create(['title' => 'H-12 web child', 'parent_id' => $parentId])];

        // Path 2: the V2 API.
        $user = app(UserService::class)->create(['username' => 'h12'.bin2hex(random_bytes(4)), 'email' => 'h12'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'H-12 test', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue($user, 'h12 test', ['read', 'write'])['api_key'];
        $resp = $this->withHeaders(['X-API-Key' => $key])
            ->postJson('/api/v2/descriptions', ['title' => 'H-12 api child', 'parent_slug' => $parentSlug]);
        $resp->assertSuccessful();
        $children[] = (int) DB::table('slug')->where('slug', $resp->json('data.slug') ?? $resp->json('slug'))->value('object_id');

        // Path 1 again, after the API shifted the tree.
        $children[] = InformationObjectService::create(['title' => 'H-12 web child 2', 'parent_id' => $parentId]);

        $parent = DB::table('information_object')->where('id', $parentId)->first(['lft', 'rgt']);
        $rows = DB::table('information_object')->where('parent_id', $parentId)->orderBy('lft')->get(['id', 'lft', 'rgt']);
        $this->assertSame($children, $rows->pluck('id')->map('intval')->all(), 'children in creation order');

        $next = (int) $parent->lft + 1;
        foreach ($rows as $row) {
            $this->assertSame($next, (int) $row->lft, "child {$row->id} starts where its sibling ended");
            $this->assertSame((int) $row->lft + 1, (int) $row->rgt, "child {$row->id} is a leaf");
            $next = (int) $row->rgt + 1;
        }
        $this->assertSame($next, (int) $parent->rgt, 'parent closes right after its last child');

        if (Schema::hasTable('information_object_closure')) {
            foreach ($children as $child) {
                $this->assertSame(1, (int) DB::table('information_object_closure')
                    ->where('ancestor', $parentId)->where('descendant', $child)->value('depth'), "closure row for {$child}");
            }
        }
    }

    public function test_it_locks_the_root_row(): void
    {
        $fresh = NestedSetLock::forParent('information_object', 1);
        $this->assertNotNull($fresh);
        $this->assertSame(1, (int) $fresh->id);

        // A second connection cannot take the root row while we hold it.
        config(['database.connections.h12_probe' => config('database.connections.'.config('database.default'))]);
        try {
            DB::connection('h12_probe')->select('SELECT id FROM information_object WHERE id = 1 FOR UPDATE NOWAIT');
            $this->fail('root row was not locked');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('3572', $e->getMessage());
        } finally {
            DB::purge('h12_probe');
        }
    }

    public function test_it_refuses_to_run_outside_a_transaction(): void
    {
        $conn = DB::connection();
        $level = $conn->transactionLevel();
        // Leave the test's own transaction for the check, then restore it.
        $conn->rollBack(0);
        try {
            $this->expectException(\LogicException::class);
            NestedSetLock::forParent('information_object', 1);
        } finally {
            for ($i = 0; $i < $level; $i++) {
                $conn->beginTransaction();
            }
        }
    }

    public function test_it_refuses_an_unknown_tree(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        NestedSetLock::forParent('repository', 1);
    }
}
