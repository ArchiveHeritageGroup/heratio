<?php

/**
 * The tenant users page lists a tenant's users and adds and removes them.
 */

namespace AhgMultiTenant\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class TenantUsersPageTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private function tenant(): int
    {
        return (int) DB::table('ahg_tenant')->insertGetId(['code' => 'tu'.random_int(1000, 999999), 'name' => 'Users Test Archive', 'is_default' => 0, 'status' => 'active', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(int $active = 1): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'tenant-user-'.$id, 'email' => 'tu'.$id.'@example.test', 'password_hash' => 'x', 'active' => $active]);

        return $id;
    }

    public function test_users_are_listed_added_and_removed(): void
    {
        $this->signInAsAdmin();
        $tenant = $this->tenant();
        $other = $this->tenant();
        [$plain, $super, $inactive] = [$this->user(), $this->user(), $this->user(0)];
        $url = route('tenant.users', $tenant);

        $page = $this->get($url)->assertOk()->assertSee('tenant-user-'.$plain)->assertDontSee('tenant-user-'.$inactive);
        $form = $this->formFromHtml($page->getContent(), 'users/assign', asRendered: true);
        $this->assertArrayHasKey('user_id', $form['fields']);

        $this->post($form['action'], ['user_id' => $plain])->assertSessionHasNoErrors()->assertRedirect($url);
        $this->post($form['action'], ['user_id' => $super, 'is_super_user' => '1'])->assertSessionHasNoErrors()->assertRedirect($url);
        $rows = DB::table('ahg_tenant_user')->where('tenant_id', $tenant)->pluck('is_super_user', 'user_id');
        $this->assertEquals([$plain => 0, $super => 1], $rows->all());

        // Already assigned, inactive and unknown users are refused.
        foreach ([$plain, $inactive, 999999999] as $bad) {
            $this->post($form['action'], ['user_id' => $bad])->assertSessionHasErrors('user_id');
        }

        DB::table('ahg_tenant_user')->insert(['tenant_id' => $other, 'user_id' => $plain]);
        $this->get(route('tenant.edit', $tenant))->assertOk()->assertSee('tenant-user-'.$plain);
        $remove = $this->formFromHtml($this->get($url)->assertOk()->getContent(), 'users/remove', asRendered: true);
        $this->post($remove['action'], $remove['fields'])->assertRedirect($url);
        $this->post($remove['action'], ['user_id' => $plain]);
        $this->assertFalse(DB::table('ahg_tenant_user')->where('tenant_id', $tenant)->where('user_id', $remove['fields']['user_id'])->exists());
        $this->assertSame(1, DB::table('ahg_tenant_user')->where('tenant_id', $other)->count(), 'the other tenant keeps its user');
    }

    public function test_only_an_administrator_may_use_it(): void
    {
        $tenant = $this->tenant();
        $id = $this->user();
        $this->actingAs(\AhgCore\Models\User::findOrFail($id));

        $this->assertContains($this->get(route('tenant.users', $tenant))->getStatusCode(), [302, 403]);
        $this->assertContains($this->post(route('tenant.users.assign', $tenant), ['user_id' => $id, 'is_super_user' => 1])->getStatusCode(), [302, 403]);
        $this->assertFalse(DB::table('ahg_tenant_user')->where('tenant_id', $tenant)->exists());
    }
}
