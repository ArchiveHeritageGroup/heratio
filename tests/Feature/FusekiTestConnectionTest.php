<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Test Connection on /admin/ahgSettings/fuseki (the button used to be drawn disabled with nothing behind it). */
class FusekiTestConnectionTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'fz-'.$id, 'email' => uniqid('fz-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function testConnection(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin())->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/admin/ahgSettings/fuseki/test', ['fuseki_endpoint' => 'http://fuseki.test:3030/ric', 'fuseki_username' => 'admin', 'fuseki_password' => 'pw']);
    }

    public function test_a_good_login_and_dataset_connect(): void
    {
        Http::fake(['fuseki.test:3030/$/datasets' => Http::response(['datasets' => [['ds.name' => '/ric']]], 200)]);
        $this->testConnection()->assertOk()->assertJson(['ok' => true]);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Basic '.base64_encode('admin:pw')));
    }

    public function test_a_wrong_password_is_reported_without_echoing_it(): void
    {
        Http::fake(['fuseki.test:3030/*' => Http::response('', 401)]);
        $res = $this->testConnection()->assertOk()->assertJson(['ok' => false]);
        $this->assertStringContainsString('refused', $res->json('message'));
        $this->assertStringNotContainsString('pw', $res->json('message'));
    }

    public function test_a_missing_dataset_is_reported(): void
    {
        Http::fake(['fuseki.test:3030/$/datasets' => Http::response(['datasets' => [['ds.name' => '/other']]], 200)]);
        $this->testConnection()->assertOk()->assertJson(['ok' => false]);
    }
}
