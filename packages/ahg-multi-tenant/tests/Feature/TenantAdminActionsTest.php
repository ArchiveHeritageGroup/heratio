<?php

/**
 * Tenant administration offers Super Users and Delete, as PSIS does: a
 * Super Users button on the list and a confirmed Delete on each row and on
 * the edit page.
 */

namespace AhgMultiTenant\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantAdminActionsTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_super_users_and_delete_are_reachable_and_delete_works(): void
    {
        $this->signInAsAdmin();
        $id = (int) DB::table('ahg_tenant')->insertGetId(['code' => 'tt'.random_int(1000, 9999), 'name' => 'Test Tenant Archive', 'is_default' => 0, 'status' => 'active', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $delete = route('tenant.delete', ['id' => $id]);

        $this->get(route('tenant.index'))->assertOk()
            ->assertSee(route('tenant.superUsers'), false)
            ->assertSee($delete, false);
        $this->get(route('tenant.edit', ['id' => $id]))->assertOk()->assertSee($delete, false);
        $this->get(route('tenant.superUsers'))->assertOk();

        $this->post($delete)->assertRedirect(route('tenant.index'));
        $this->assertFalse(DB::table('ahg_tenant')->where('id', $id)->exists());
    }
}
