<?php

/**
 * The information-object search under admin/api-plugin is open to any
 * signed-in user, so it applies the PSIS /api/search/io visibility rule:
 * drafts only for staff, restricted records only for administrators.
 */

namespace AhgApiPlugin\Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiPluginSearchVisibilityTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private function record(string $title, bool $published): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'APS-'.$id, 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    public function test_drafts_are_hidden_from_non_staff_and_shown_to_admins(): void
    {
        $this->record('Quokkaville published register', true);
        $this->record('Quokkaville draft register', false);

        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'reader-'.$id, 'email' => 'reader-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($id));

        $this->get(route('ahgapiplugin.search-information-objects', ['q' => 'Quokkaville']))->assertOk()
            ->assertSee('Quokkaville published register')->assertDontSee('Quokkaville draft register');

        $this->signInAsAdmin();
        $this->get(route('ahgapiplugin.search-information-objects', ['q' => 'Quokkaville']))->assertOk()
            ->assertSee('Quokkaville published register')->assertSee('Quokkaville draft register');
    }
}
