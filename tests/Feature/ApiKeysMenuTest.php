<?php

/**
 * ApiKeysMenuTest - the API keys page is reachable from the user menu for
 * everyone who may hold keys, not for repository-scoped accounts, and
 * administrators get the user list (where they manage others' keys) under
 * Security.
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

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiKeysMenuTest extends TestCase
{
    use DatabaseTransactions;

    private function user(array $groups, ?string $grantRepoSlug = null): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'akm-'.$id, 'email' => uniqid('akm-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        if ($grantRepoSlug) {
            DB::table('acl_permission')->insert([
                'user_id' => $id, 'action' => 'read', 'grant_deny' => 1,
                'constants' => json_encode(['repository' => $grantRepoSlug]),
                'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0,
            ]);
        }
        Cache::forget("acl_groups_{$id}");
        Cache::forget("acl_repo_rules_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    public function test_the_user_menu_links_to_api_keys(): void
    {
        $this->actingAs($this->user([]));
        $this->get('/user/profile')->assertSee(route('api.keys'), false);

        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        $this->actingAs($admin);
        $this->get('/user/profile')->assertSee(route('api.keys'), false)->assertSee('Users and API keys');
    }

    public function test_a_repository_scoped_account_gets_no_api_keys_entry(): void
    {
        $repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $repo, 'slug' => 'akm-repo-'.$repo]);
        $scoped = $this->user([], 'akm-repo-'.$repo);
        $this->assertTrue(AclService::isRepositoryScoped($scoped->id), 'fixture: a repository-scoped account');

        $this->actingAs($scoped);
        $this->get('/')->assertDontSee(route('api.keys'), false);
    }

    public function test_condition_sync_is_in_the_menus_for_administrators_and_editors(): void
    {
        $this->actingAs($this->user([AclGroup::ADMINISTRATOR_ID]));
        $this->get('/user/profile')->assertSee(route('condition.sync.index'), false);
        $this->get('/admin/condition')->assertOk()->assertSee(route('condition.sync.index'), false);
        $this->get('/reports')->assertOk()->assertSee(route('condition.sync.index'), false);

        $this->actingAs($this->user([AclGroup::EDITOR_ID]));
        $this->get('/user/profile')->assertSee(route('condition.sync.index'), false);

        $this->actingAs($this->user([]));
        $this->get('/user/profile')->assertDontSee(route('condition.sync.index'), false);
    }

    public function test_the_condition_assessment_link_counts_what_the_viewer_may_see(): void
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'source_culture' => 'en', 'lft' => 970000001, 'rgt' => 970000002, 'parent_id' => 1]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'akm-io-'.$io]);
        $render = fn () => view('ahg-condition::partials._condition-link', ['slug' => 'akm-io-'.$io, 'objectId' => $io])->render();

        $this->actingAs($this->user([]));
        $this->assertStringNotContainsString('badge', $render(), 'no assessments, no counter');

        DB::table('condition_report')->insert(['information_object_id' => $io, 'assessment_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('spectrum_condition_check')->insert(['object_id' => $io, 'check_date' => now(), 'checked_by' => 'x', 'created_at' => now()]);
        DB::table('spectrum_condition_check')->insert(['object_id' => $io, 'check_date' => now(), 'checked_by' => 'x', 'material_type' => 'conass', 'created_at' => now()]);

        $this->assertMatchesRegularExpression('/badge[^>]*>2</', $render(), 'a plain user does not count the ConAss check');
        $this->actingAs($this->user([AclGroup::EDITOR_ID]));
        $this->assertMatchesRegularExpression('/badge[^>]*>3</', $render());
    }
}
