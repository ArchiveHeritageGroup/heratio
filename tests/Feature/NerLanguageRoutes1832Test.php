<?php

/**
 * heratio#1832 - NER route per language group: the NER model or the general
 * AI model, chosen per group in AI Services settings; Nguni person prefixes
 * taken off; evaluations name the route that answered; the settings form
 * saves only ner_route dropdown codes.
 *
 * No real AI call is made: the gateway is faked and the general AI model is
 * mocked.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\LlmService;
use AhgAiServices\Services\NerEvaluationService;
use AhgAiServices\Services\NerLanguageService;
use AhgAiServices\Services\NerService;
use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NerLanguageRoutes1832Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ahg_ner_evaluation') || ! DB::table('ahg_dropdown')->where('taxonomy', 'ner_route')->exists()) {
            $this->markTestSkipped('heratio#1832 route migration not run in this database.');
        }
        Http::preventStrayRequests();
        Http::fake([
            '*/ner/extract' => Http::response(['success' => true, 'model' => 'ahg-ner-v1', 'model_version' => '0.0.0',
                'entities' => ['PERSON' => ['UNelson Mandela'], 'GPE' => ['eMvezo'], 'ORG' => [], 'DATE' => []]]),
            '*/health' => Http::response(['models' => ['ner' => 'ahg-ner-v1'], 'version' => '2.1.0', 'status' => 'ok']),
            '*' => Http::response(['detail' => 'not faked'], 404),
        ]);
        DB::table('ahg_ner_settings')->updateOrInsert(['setting_key' => 'ner_enabled'], ['setting_value' => '1']);
        foreach (['nguni', 'sotho_tswana', 'other'] as $g) {
            DB::table('ahg_ner_settings')->updateOrInsert(['setting_key' => 'ner_route_'.$g], ['setting_value' => 'model']);
        }
    }

    private function route(string $group, string $route): void
    {
        DB::table('ahg_ner_settings')->updateOrInsert(['setting_key' => 'ner_route_'.$group], ['setting_value' => $route]);
    }

    public function test_languages_fall_into_their_groups(): void
    {
        foreach (['zu' => 'nguni', 'xh' => 'nguni', 'zu_ZA' => 'nguni', 'st' => 'sotho_tswana', 'nso' => 'sotho_tswana',
            'af' => 'other', 'en' => 'other', null => 'other'] as $code => $group) {
            $this->assertSame($group, NerLanguageService::group($code === '' ? null : (string) $code), (string) $code);
        }
    }

    public function test_nguni_prefix_comes_off_person_names_only_before_a_capital(): void
    {
        $this->assertSame('Nelson Mandela', NerLanguageService::stripNguniPrefix('UNelson Mandela'));
        $this->assertSame('Mandela', NerLanguageService::stripNguniPrefix('uMandela'));
        $this->assertSame('Mandela', NerLanguageService::stripNguniPrefix('kuMandela'));
        foreach (['Usha Naidoo', 'Kumalo', 'Ukhozi', 'U Thant', 'eThekwini'] as $kept) {
            $this->assertSame($kept, NerLanguageService::stripNguniPrefix($kept));
        }
    }

    public function test_model_route_sends_to_the_ner_model_and_strips_nguni_persons(): void
    {
        $this->mock(LlmService::class)->shouldNotReceive('extractEntities');
        $ner = app(NerService::class);

        $zu = $ner->extract('UNelson Mandela wazalelwa eMvezo.', null, 'zu');
        $this->assertSame(['Nelson Mandela'], $zu['persons']);
        $this->assertContains('eMvezo', $zu['places'], 'place names keep their prefix');
        $this->assertSame(NerService::ROUTE_MODEL, $ner->lastRoute());

        $af = $ner->extract('UNelson Mandela is in Mvezo gebore.', null, 'af');
        $this->assertSame(['UNelson Mandela'], $af['persons'], 'no prefix rule outside Nguni languages');
    }

    public function test_llm_route_skips_the_ner_model_and_names_the_language(): void
    {
        $this->route('nguni', 'llm');
        $this->mock(LlmService::class)->shouldReceive('extractEntities')
            ->once()->with('UNelson Mandela wazalelwa eMvezo.', 'isiZulu')
            ->andReturn(['persons' => ['UNelson Mandela'], 'organizations' => [], 'places' => ['eMvezo'], 'dates' => []]);
        $ner = app(NerService::class);

        $out = $ner->extract('UNelson Mandela wazalelwa eMvezo.', null, 'zu');

        $this->assertSame(['Nelson Mandela'], $out['persons']);
        $this->assertSame(NerService::ROUTE_LLM, $ner->lastRoute());
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/ner/extract'));
    }

    public function test_route_is_per_group_and_unknown_values_mean_the_ner_model(): void
    {
        $this->route('nguni', 'llm');
        $ner = app(NerService::class);
        $this->assertSame(NerService::ROUTE_LLM, $ner->routeFor('xh'));
        $this->assertSame(NerService::ROUTE_MODEL, $ner->routeFor('st'));
        $this->assertSame(NerService::ROUTE_MODEL, $ner->routeFor('af'));
        $this->route('sotho_tswana', 'something-else');
        $this->assertSame(NerService::ROUTE_MODEL, $ner->routeFor('st'));
    }

    public function test_evaluation_names_the_general_ai_model_when_it_answered(): void
    {
        $this->route('nguni', 'llm');
        $this->mock(LlmService::class, function ($m) {
            $m->shouldReceive('extractEntities')->andReturn(['persons' => ['Nelson Mandela'], 'organizations' => [], 'places' => [], 'dates' => []]);
            $m->shouldReceive('getDefaultConfig')->andReturn((object) ['model' => 'test-llm']);
        });
        $file = tempnam(sys_get_temp_dir(), 'ner').'.jsonl';
        file_put_contents($file, json_encode(['text' => 'UNelson Mandela wazalelwa eMvezo.',
            'entities' => [['type' => 'person', 'text' => 'Nelson Mandela']]])."\n");

        $r = app(NerEvaluationService::class)->evaluate($file, 'zu');
        @unlink($file);

        $this->assertSame('llm:test-llm', $r['model']);
        $row = DB::table('ahg_ner_evaluation')->where('id', $r['id'])->first();
        $this->assertSame('llm:test-llm', $row->model_name);
        $this->assertNull($row->model_version);
    }

    public function test_settings_page_offers_the_route_per_group_and_saves_only_known_codes(): void
    {
        \AhgCore\Services\AclService::forgetUser();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'nerroute-'.$id, 'email' => uniqid('nerroute-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $admin = User::findOrFail($id);

        $this->actingAs($admin)->get(route('settings.ai-services'))->assertOk()
            ->assertSee('name="ner_route_nguni"', false)
            ->assertSee('name="ner_route_sotho_tswana"', false)
            ->assertSee('name="ner_route_other"', false)
            ->assertSee('General AI model');

        $this->actingAs($admin)->post(route('settings.ai-services'), [
            'ner_route_nguni' => 'llm', 'ner_route_sotho_tswana' => 'not-a-route', 'ner_route_other' => 'model',
        ]);

        $saved = DB::table('ahg_ner_settings')->where('setting_key', 'like', 'ner_route_%')->pluck('setting_value', 'setting_key')->all();
        $this->assertSame('llm', $saved['ner_route_nguni']);
        $this->assertSame('model', $saved['ner_route_sotho_tswana'], 'an unknown value is saved as the NER model');
        $this->assertSame('model', $saved['ner_route_other']);
    }
}
