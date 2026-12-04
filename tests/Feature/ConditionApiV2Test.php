<?php

/**
 * ConditionApiV2Test - /api/v2/conditions works on the real condition-check
 * table (it used to read a table no install has), and ConAss checks are left
 * to the condition sync.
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

class ConditionApiV2Test extends TestCase
{
    use DatabaseTransactions;

    public function test_conditions_api_reads_and_writes_condition_checks(): void
    {
        AclService::forgetUser();
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'source_culture' => 'en', 'lft' => 960000001, 'rgt' => 960000002, 'parent_id' => 1]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'cav2-'.$io]);
        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'cav2-'.$uid, 'email' => uniqid('cav2-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$uid}");
        $this->actingAs(User::findOrFail($uid));

        $id = $this->postJson('/api/v2/conditions', ['object_id' => $io, 'condition_rating' => 'fair', 'description' => 'Spine loose'])
            ->assertCreated()->json('data.id');
        $this->getJson('/api/v2/conditions/'.$id)->assertOk()->assertJsonPath('data.overall_condition', 'fair')->assertJsonPath('data.condition_note', 'Spine loose');
        $this->putJson('/api/v2/conditions/'.$id, ['condition_rating' => 'poor'])->assertOk();
        $this->getJson('/api/v2/descriptions/cav2-'.$io.'/conditions')->assertOk()->assertJsonPath('data.conditions.0.overall_condition', 'poor');
        $this->getJson('/api/v2/conditions')->assertOk();

        DB::table('spectrum_condition_check')->where('id', $id)->update(['material_type' => 'conass']);
        $this->putJson('/api/v2/conditions/'.$id, ['condition_rating' => 'good'])->assertStatus(409);
    }
}
