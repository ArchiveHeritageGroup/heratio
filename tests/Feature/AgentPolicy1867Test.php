<?php

/**
 * AgentPolicy1867Test - heratio#1867: each site publishes its policy for AI
 * agents at /llms.txt and /agent-policy.json, worded by the administrator
 * (Admin > Settings > Agent policy), with interfaces and request limits read
 * from the site's own routes.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgApi\Services\AgentPolicyService;
use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AgentPolicy1867Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (AgentPolicyService::DEFAULTS as $key => [$type, $value, $description]) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key],
                ['setting_value' => $value, 'setting_type' => $type, 'setting_group' => 'agent_policy', 'description' => $description]);
        }
        AhgSettingsService::clearCache();
    }

    private function set(string $key, string $value): void
    {
        DB::table('ahg_settings')->where('setting_key', $key)->update(['setting_value' => $value]);
        AhgSettingsService::clearCache();
    }

    public function test_llms_txt_carries_the_rules_interfaces_limits_and_enquiry_route(): void
    {
        $res = $this->get('/llms.txt');

        $res->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $res->headers->get('Content-Type'));
        $body = $res->getContent();
        $this->assertStringContainsString('## Rules', $body);
        $this->assertStringContainsString('Never invent reference codes', $body);
        $this->assertStringContainsString('A description is not the record itself', $body);
        $this->assertStringContainsString(url('/api/ric/v1'), $body);
        $this->assertStringContainsString('not accepted unless a person has read and checked them', $body);
        $this->assertStringContainsString('Legitimate requests:', $body);
    }

    public function test_the_stated_limit_is_the_throttle_on_the_route_itself(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())->first(fn ($r) => $r->uri() === 'api/ric/v1/agents');
        $this->assertNotNull($route);
        $throttle = collect($route->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'throttle:'));
        [$max, $minutes] = array_map('intval', explode(',', substr($throttle, 9)));

        $limits = collect($this->getJson('/agent-policy.json')->assertOk()->json('limits'))->keyBy('scope');

        $this->assertSame(intdiv($max, $minutes), $limits['RiC API']['requests_per_minute']);
        $this->assertStringContainsString('RiC API: '.intdiv($max, $minutes).' requests per minute', $this->get('/llms.txt')->getContent());
    }

    public function test_json_is_the_same_policy_structured(): void
    {
        $json = $this->getJson('/agent-policy.json')->assertOk()->json();

        foreach (['site', 'rules', 'interfaces', 'limits', 'enquiries'] as $k) {
            $this->assertArrayHasKey($k, $json);
        }
        $this->assertCount(3, $json['rules']);
        $this->assertFalse($json['enquiries']['machine_enquiries_accepted']);
        $this->assertContains('RiC API', array_column($json['interfaces'], 'name'));
    }

    public function test_the_administrators_wording_is_what_is_published(): void
    {
        $this->set('agent_policy_about', 'The zz1867 municipal archive.');
        $this->set('agent_policy_rules', "Cite the page URL.\nzz1867 rule two.");
        $this->set('agent_policy_machine_enquiries', '1');
        $this->set('agent_policy_contact', 'reference@example.test');

        $body = $this->get('/llms.txt')->getContent();

        $this->assertStringContainsString('> The zz1867 municipal archive.', $body);
        $this->assertStringContainsString('- zz1867 rule two.', $body);
        $this->assertStringNotContainsString('Never invent reference codes', $body);
        $this->assertStringContainsString('Enquiries written or sent by AI agents are accepted.', $body);
        $this->assertStringContainsString('Legitimate requests: reference@example.test', $body);
        $this->assertTrue($this->getJson('/agent-policy.json')->json('enquiries.machine_enquiries_accepted'));
    }

    public function test_switched_off_both_paths_answer_404(): void
    {
        $this->set('agent_policy_enabled', '0');

        $this->get('/llms.txt')->assertNotFound();
        $this->get('/agent-policy.json')->assertNotFound();
    }

    public function test_the_settings_page_offers_the_wording_as_text_areas_and_saves_it(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'zz1867-'.$id, 'email' => uniqid('zz1867-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $admin = User::findOrFail($id);

        $page = $this->actingAs($admin)->get('/admin/settings/ahg/agent_policy');
        $page->assertOk();
        $this->assertMatchesRegularExpression('/<textarea[^>]*name="settings\[agent_policy_rules\]"/', $page->getContent());

        $settings = DB::table('ahg_settings')->where('setting_group', 'agent_policy')->pluck('setting_value', 'setting_key')->all();
        $settings['agent_policy_about'] = 'zz1867 saved through the form';
        $this->actingAs($admin)->post('/admin/settings/ahg/agent_policy', ['settings' => $settings])->assertRedirect();
        AhgSettingsService::clearCache();

        $this->assertStringContainsString('zz1867 saved through the form', $this->get('/llms.txt')->getContent());
    }
}
