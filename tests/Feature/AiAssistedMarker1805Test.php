<?php

/**
 * heratio#1805: a catalogue field whose current value came from an accepted AI
 * suggestion is marked on the record page and in EAD exports.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgProvenanceAi\Services\AiAssistedFieldService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiAssistedMarker1805Test extends TestCase
{
    use DatabaseTransactions;

    private const SUGGESTED = 'Minutes of the board meeting held in March 1952, recording the decision to buy the farm Leeuwkop and the names of the five trustees who signed.';

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ahg_description_suggestion')) {
            $this->markTestSkipped('ahg_description_suggestion not installed in this database.');
        }
        Http::fake();
        foreach (['ai_assisted_marker_enabled', 'ai_assisted_similarity_threshold', 'ai_assisted_label', 'ai_assisted_edited_label'] as $k) {
            DB::table('ahg_settings')->where('setting_key', $k)->delete();
        }
        AhgSettingsService::clearCache();
        AiAssistedFieldService::flush();
    }

    protected function tearDown(): void
    {
        Http::assertNothingSent();
        AhgSettingsService::clearCache();
        AiAssistedFieldService::flush();
        parent::tearDown();
    }

    private function record(string $scope): array
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en', 'identifier' => 'AIA-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Board minutes 1952', 'scope_and_content' => $scope]);
        $slug = 'ai-assisted-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return [$id, $slug];
    }

    private function accepted(int $id, string $status = 'approved'): void
    {
        DB::table('ahg_description_suggestion')->insert([
            'object_id' => $id, 'suggested_text' => self::SUGGESTED, 'status' => $status, 'model_used' => 'test-model-7b',
            'reviewed_at' => '2026-12-20 10:00:00', 'source_data' => json_encode(['kind' => 'field', 'field' => 'scope_and_content', 'culture' => 'en']),
            'created_at' => now(),
        ]);
    }

    private function staff(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'aia-'.$id, 'email' => uniqid('aia-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    public function test_unchanged_accepted_text_is_marked_ai_assisted_on_the_public_page(): void
    {
        [$id, $slug] = $this->record(self::SUGGESTED);
        $this->accepted($id);

        $m = AiAssistedFieldService::marker($id, 'scope_and_content', self::SUGGESTED);
        $this->assertSame('exact', $m['state']);
        $this->assertSame('2026-12-20', $m['accepted_at']);
        $this->assertStringContainsString('test-model-7b', $m['detail']);

        $html = $this->get('/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('data-ai-assisted="exact"', $html);
        $this->assertStringContainsString('AI-assisted', $html);
        $this->assertStringContainsString('accepted unchanged by a person on 2026-12-20', $html, 'screen-reader text carries the detail');
    }

    public function test_a_light_edit_is_marked_edited_and_a_rewrite_clears_the_marker(): void
    {
        $edited = str_replace('five trustees', 'six trustees', self::SUGGESTED);
        [$id, $slug] = $this->record($edited);
        $this->accepted($id, 'edited');

        $m = AiAssistedFieldService::marker($id, 'scope_and_content', $edited);
        $this->assertSame('edited', $m['state']);
        $this->assertSame('AI-assisted, edited by a person', $m['label']);
        $this->assertStringContainsString('data-ai-assisted="edited"', $this->get('/'.$slug)->assertOk()->getContent());

        $rewrite = 'A person rewrote this field completely: correspondence about water rights on the farm, 1951 to 1953.';
        DB::table('information_object_i18n')->where('id', $id)->update(['scope_and_content' => $rewrite]);
        AiAssistedFieldService::flush();
        $this->assertNull(AiAssistedFieldService::marker($id, 'scope_and_content', $rewrite));
        $this->assertStringNotContainsString('data-ai-assisted', $this->get('/'.$slug)->assertOk()->getContent());

        // Markup and whitespace differences are not edits.
        $this->assertSame('exact', AiAssistedFieldService::marker($id, 'scope_and_content', '<p>'.strtoupper(self::SUGGESTED).'</p>')['state']);
    }

    public function test_the_threshold_and_wording_come_from_settings(): void
    {
        [$id] = $this->record(self::SUGGESTED);
        $this->accepted($id);
        $light = str_replace('five trustees', 'six trustees', self::SUGGESTED);

        AhgSettingsService::set('ai_assisted_similarity_threshold', '0.99', 'ai_governance');
        AhgSettingsService::set('ai_assisted_label_af', 'KI-ondersteun', 'ai_governance');
        $this->assertNull(AiAssistedFieldService::marker($id, 'scope_and_content', $light), 'below a 0.99 threshold');

        app()->setLocale('af');
        $this->assertSame('KI-ondersteun', AiAssistedFieldService::marker($id, 'scope_and_content', self::SUGGESTED)['label']);
        app()->setLocale('en');
        $this->assertSame('AI-assisted', AiAssistedFieldService::marker($id, 'scope_and_content', self::SUGGESTED)['label']);
    }

    public function test_switching_the_public_marker_off_hides_it_from_visitors_but_not_staff(): void
    {
        [$id, $slug] = $this->record(self::SUGGESTED);
        $this->accepted($id);
        AhgSettingsService::set('ai_assisted_marker_enabled', '0', 'ai_governance');

        $this->assertStringNotContainsString('data-ai-assisted', $this->get('/'.$slug)->assertOk()->getContent());

        $html = $this->actingAs($this->staff())->get('/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('data-ai-assisted="exact"', $html);
    }

    public function test_older_ai_suggestion_queue_is_counted_too(): void
    {
        [$id] = $this->record(self::SUGGESTED);
        DB::table('ahg_ai_suggestion')->insert([
            'object_id' => $id, 'field_name' => 'scope_and_content', 'suggested_value' => self::SUGGESTED, 'status' => 'approved',
            'model' => 'summariser-x', 'reviewed_at' => '2026-12-01 09:00:00', 'created_at' => now(),
        ]);
        DB::table('ahg_ai_suggestion')->insert([
            'object_id' => $id, 'field_name' => 'scope_and_content', 'suggested_value' => 'Rejected text', 'status' => 'rejected', 'created_at' => now(),
        ]);

        $m = AiAssistedFieldService::marker($id, 'scope_and_content', self::SUGGESTED);
        $this->assertSame('exact', $m['state']);
        $this->assertSame('summariser-x', $m['model']);
        $this->assertNull(AiAssistedFieldService::marker($id, 'scope_and_content', 'Rejected text'), 'rejected suggestions do not count');
    }

    public function test_ead_exports_carry_an_ai_assisted_processing_note(): void
    {
        [$id] = $this->record(self::SUGGESTED);
        $this->accepted($id);

        $ead3 = app(\AhgMetadataExport\Services\Exporters\Ead3Serializer::class)->serializeRecord($id, 'en', false);
        $this->assertStringContainsString('<processinfo localtype="ai-assisted">', $ead3);
        $this->assertStringContainsString('Scope and content: AI-assisted.', $ead3);

        $ead2002 = app(\AhgMetadataExport\Services\Exporters\Ead2002Serializer::class)->serializeRecord($id, 'en', false);
        $this->assertStringContainsString('<processinfo><head>AI-assisted fields</head>', $ead2002);

        $ead4 = app(\AhgMetadataExport\Services\Exporters\Ead4Serializer::class)->serializeRecord($id, 'en', false);
        $this->assertMatchesRegularExpression('/<processinfo localtype="ai-assisted">\s*<head>AI-assisted fields<\/head>/', $ead4);

        // Nothing marked, no note.
        [$plain] = $this->record('A description nobody asked a model about.');
        $this->assertStringNotContainsString('ai-assisted', app(\AhgMetadataExport\Services\Exporters\Ead3Serializer::class)->serializeRecord($plain, 'en', false));
    }

    public function test_marker_settings_are_saved_by_administrators_only(): void
    {
        $this->post(route('admin.governance.ai-assisted-marker'), ['threshold' => '0.9'])->assertRedirect();
        $this->assertNull(DB::table('ahg_settings')->where('setting_key', 'ai_assisted_similarity_threshold')->value('setting_value'));

        $admin = $this->staff();
        $this->actingAs($admin)->get(route('admin.governance.index'))->assertOk()->assertSee('AI-assisted marker on record pages');
        $this->actingAs($admin)->post(route('admin.governance.ai-assisted-marker'), ['enabled' => '0', 'threshold' => '0.9', 'locale' => 'af', 'label' => 'KI-ondersteun'])
            ->assertRedirect(route('admin.governance.index'));
        AhgSettingsService::clearCache();
        $this->assertFalse(AiAssistedFieldService::publicEnabled());
        $this->assertSame('0.9', AhgSettingsService::get('ai_assisted_similarity_threshold'));
        $this->assertSame('KI-ondersteun', AhgSettingsService::get('ai_assisted_label_af'));

        $this->actingAs($admin)->post(route('admin.governance.ai-assisted-marker'), ['threshold' => '1.5'])->assertSessionHasErrors('threshold');
        $this->actingAs($admin)->post(route('admin.governance.ai-assisted-marker'), ['threshold' => '0.8', 'locale' => '../x'])->assertSessionHasErrors('locale');
    }
}
