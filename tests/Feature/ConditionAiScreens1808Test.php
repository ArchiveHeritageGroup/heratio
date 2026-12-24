<?php

/**
 * Heratio - AI condition assessment history and clients screens
 * (heratio#1808, heratio#1809).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\ConditionAiHistoryService;
use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConditionAiScreens1808Test extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $editor;

    private int $open;

    private int $hidden;

    private int $client;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ahg_ai_condition_assessment') || ! Schema::hasTable('ahg_ai_condition_client')) {
            $this->markTestSkipped('AI condition tables not installed in this database.');
        }
        DB::table('ahg_ai_condition_assessment')->delete(); // rolled back after the test
        $this->admin = $this->user(AclGroup::ADMINISTRATOR_ID);
        $this->editor = $this->user(AclGroup::EDITOR_ID);
        $this->open = $this->record('Painted chest', 'cai-chest');
        $this->hidden = $this->record('Restricted letter', 'cai-letter');
        // The editor may not read the letter (a record rule beats the group's grant).
        DB::table('acl_permission')->insert(['user_id' => $this->editor->id, 'object_id' => $this->hidden, 'action' => 'read', 'grant_deny' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->client = (int) DB::table('ahg_ai_condition_client')->insertGetId(['name' => 'Partner Museum', 'organization' => 'Partner Trust', 'api_key' => uniqid('k', true), 'is_active' => 1]);

        $this->assessment($this->open, 'critical', 'confirmed', 'api', $this->client, $this->admin, '2026-03-01 10:00:00');
        $this->assessment($this->open, 'good', 'pending', 'manual', null, $this->editor, '2026-04-15 10:00:00');
        $this->assessment($this->hidden, 'poor', 'dismissed', 'api', $this->client, $this->admin, '2026-05-20 10:00:00');
        $this->assessment(null, 'excellent', 'pending', 'manual', null, $this->admin, '2026-06-01 10:00:00');
    }

    protected function tearDown(): void
    {
        AclService::forgetUser();
        parent::tearDown();
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(int $group): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'cai-'.$id, 'email' => uniqid('cai-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(string $title, string $slug): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'identifier' => strtoupper($slug), 'source_culture' => 'en', 'lft' => 6000000 + $id * 2, 'rgt' => 6000001 + $id * 2]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug.'-'.$id]);

        return $id;
    }

    private function assessment(?int $io, string $grade, string $status, string $source, ?int $client, User $by, string $at): int
    {
        return (int) DB::table('ahg_ai_condition_assessment')->insertGetId([
            'information_object_id' => $io, 'overall_score' => $grade === 'critical' ? 4 : 80, 'condition_grade' => $grade,
            'damage_count' => $grade === 'critical' ? 3 : 0, 'model_version' => 'cond-v2', 'source' => $source,
            'is_confirmed' => $status === 'confirmed' ? 1 : 0, 'review_status' => $status,
            'confirmed_by' => $status === 'confirmed' ? $by->id : null, 'confirmed_at' => $status === 'confirmed' ? $at : null,
            'api_client_id' => $client, 'created_by' => $by->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    private function as(User $u): static
    {
        AclService::forgetUser();

        return $this->actingAs($u);
    }

    public function test_history_lists_real_rows_with_their_details(): void
    {
        $this->as($this->admin)->get(route('admin.ai.condition.history'))->assertOk()
            ->assertSee('Painted chest')->assertSee('Restricted letter')->assertSee('Standalone')
            ->assertSee('cond-v2')->assertSee('Partner Museum')->assertSee($this->admin->username)
            ->assertSee('4 assessments')
            ->assertSee('href="'.route('admin.ai.condition.clients').'"', false);
    }

    public function test_each_filter_narrows_the_list(): void
    {
        $count = function (array $q): int {
            $html = $this->as($this->admin)->get(route('admin.ai.condition.history', $q))->assertOk()->getContent();

            return preg_match('/(\d+) assessments?</', $html, $m) ? (int) $m[1] : -1;
        };

        $this->assertSame(1, $count(['grade' => 'critical']));
        $this->assertSame(2, $count(['status' => 'pending']));
        $this->assertSame(2, $count(['source' => 'api']));
        $this->assertSame(2, $count(['client' => $this->client]));
        $this->assertSame(2, $count(['client' => 'none']));
        $this->assertSame(1, $count(['user' => $this->editor->id]));
        $this->assertSame(2, $count(['from' => '2026-04-01', 'to' => '2026-05-31']));
        $this->as($this->admin)->get(route('admin.ai.condition.history', ['from' => 'yesterday']))->assertSessionHasErrors('from');
        $this->as($this->admin)->get(route('admin.ai.condition.history', ['client' => 'x; drop']))->assertSessionHasErrors('client');
    }

    public function test_csv_export_has_the_filtered_rows_and_no_formulas(): void
    {
        DB::table('information_object_i18n')->where('id', $this->open)->update(['title' => '=HYPERLINK("x")']);
        $res = $this->as($this->admin)->get(route('admin.ai.condition.history', ['format' => 'csv', 'source' => 'api']));
        $res->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $lines = array_values(array_filter(explode("\n", $res->getContent())));
        $this->assertCount(3, $lines); // header + 2 api rows
        $this->assertStringContainsString("'=HYPERLINK", $res->getContent());
        $this->assertStringContainsString('Partner Museum', $res->getContent());
    }

    public function test_clients_screen_counts_calls_per_client(): void
    {
        $this->as($this->admin)->get(route('admin.ai.condition.clients'))->assertOk()
            ->assertSee('Partner Museum')->assertSee('Partner Trust')->assertSee('In the app (no client)')
            ->assertSee('href="'.route('admin.ai.condition.history', ['client' => $this->client]).'"', false);
        $clients = ConditionAiHistoryService::clients((int) $this->admin->id);
        $partner = $clients->firstWhere('client_id', $this->client);
        $this->assertSame(2, $partner->calls);
        $this->assertSame(1, $partner->confirmed);
        $this->assertSame(50.0, $partner->confirmed_share);
        $this->assertSame('2026-03-01 10:00:00', (string) $partner->first_call);
        $this->assertSame('2026-05-20 10:00:00', (string) $partner->last_call);
        $this->assertSame(2, $clients->firstWhere('client_id', null)->calls);
    }

    public function test_a_record_the_viewer_cannot_read_is_left_out(): void
    {
        $this->as($this->editor)->get(route('admin.ai.condition.history'))->assertOk()
            ->assertSee('Painted chest')->assertDontSee('Restricted letter')->assertSee('3 assessments');
        $csv = $this->as($this->editor)->get(route('admin.ai.condition.history', ['format' => 'csv']))->getContent();
        $this->assertStringNotContainsString('Restricted letter', $csv);
        $this->as($this->editor)->get(route('admin.ai.condition.clients'))->assertOk();
        $partner = ConditionAiHistoryService::clients((int) $this->editor->id)->firstWhere('client_id', $this->client);
        $this->assertSame(1, $partner->calls);
    }

    public function test_non_staff_are_refused(): void
    {
        $this->get(route('admin.ai.condition.history'))->assertRedirect();
        $this->get(route('admin.ai.condition.clients'))->assertRedirect();
        $plain = $this->user(99);
        $this->as($plain)->get(route('admin.ai.condition.history'))->assertForbidden();
        $this->as($plain)->get(route('admin.ai.condition.clients'))->assertForbidden();
    }
}
