<?php

namespace Tests\Concerns;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Signs in as a new administrator made inside the test's transaction. The CI
 * database has no users, so a test must not look for an existing one.
 */
trait SignsInAsAdmin
{
    protected function signInAsAdmin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'admin-'.$id, 'email' => uniqid('admin-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        AclService::forgetUser();
        $user = User::findOrFail($id);
        $this->actingAs($user);

        return $user;
    }
}
