<?php

/**
 * PerPageSettings1584Test - the per-page classification settings on the AI
 * configuration page (heratio#1584): an administrator sees the three current
 * values and their defaults, a valid save round-trips through ahg_settings and
 * is read back by PageClassifier itself, bad values are refused and leave the
 * stored values alone, and a non-administrator cannot see or save the section.
 * No AI call is made.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\PageClassifier;
use AhgCore\Services\AhgSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerPageSettings1584Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('ahg_settings')) {
            $this->markTestSkipped('ahg_settings missing.');
        }
        // Settings are cached in a static, outside the test transaction.
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function makeUser(?int $group): \AhgCore\Models\User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'pps-'.$id, 'email' => uniqid('pps-', true).'@example.test',
            'password_hash' => \Illuminate\Support\Facades\Hash::make('secret'), 'active' => 1]);
        if ($group !== null) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }
        \Illuminate\Support\Facades\Cache::forget("acl_groups_{$id}");

        return \AhgCore\Models\User::findOrFail($id);
    }

    private function collection(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);

        return $id;
    }

    private function save(\AhgCore\Models\User $user, array $pages): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->post(route('admin.ai.config'), ['_action' => 'save_settings', 'pages' => $pages]);
    }

    private function stored(string $key): ?string
    {
        return DB::table('ahg_settings')->where('setting_key', $key)->value('setting_value');
    }

    public function test_admin_sees_the_section_with_current_values_and_defaults(): void
    {
        AhgSettingsService::set('ai_page_window_words', '750', 'ai');
        $this->actingAs($this->makeUser(100))->get(route('admin.ai.config'))->assertOk()
            ->assertSee('Per-page classification')
            ->assertSee('name="pages[window_words]"', false)
            ->assertSee('value="750"', false)
            ->assertSee('Current: 750 - default: 0')
            ->assertSee('name="pages[on_ingest]"', false)
            ->assertSee('name="pages[collections]"', false);
    }

    public function test_a_valid_save_round_trips_through_the_page_classifier(): void
    {
        $a = $this->collection();
        $b = $this->collection();
        $this->save($this->makeUser(100), ['window_words' => '3000', 'on_ingest' => '1', 'collections' => " {$a} , {$b} "])
            ->assertRedirect(route('admin.ai.config'))->assertSessionHas('success');

        $this->assertSame('3000', $this->stored('ai_page_window_words'));
        $this->assertSame('1', $this->stored('ai_page_classify_on_ingest'));
        $this->assertSame("{$a},{$b}", $this->stored('ai_page_classify_collections'));

        AhgSettingsService::clearCache();
        $this->assertSame(3000, PageClassifier::windowWords());
        $this->assertSame([$a, $b], PageClassifier::collectionIds());
        $this->assertTrue(PageClassifier::wantsOnIngest($a), 'a listed collection is read on ingest');

        // Switching ingest off (the unchecked switch posts 0) and clearing the list.
        $this->save($this->makeUser(100), ['window_words' => '0', 'on_ingest' => '0', 'collections' => ''])->assertSessionHas('success');
        AhgSettingsService::clearCache();
        $this->assertSame(0, PageClassifier::windowWords());
        $this->assertSame([], PageClassifier::collectionIds());
        $this->assertFalse(PageClassifier::wantsOnIngest($a));
    }

    public function test_invalid_values_are_refused_and_nothing_changes(): void
    {
        $admin = $this->makeUser(100);
        $a = $this->collection();
        $this->save($admin, ['window_words' => '500', 'on_ingest' => '0', 'collections' => (string) $a])->assertSessionHas('success');

        $missing = (int) DB::table('object')->max('id') + 1000;
        $bad = [
            ['pages.window_words', ['window_words' => '-1', 'on_ingest' => '1', 'collections' => '']],
            ['pages.window_words', ['window_words' => '20001', 'on_ingest' => '1', 'collections' => '']],
            ['pages.window_words', ['window_words' => 'many', 'on_ingest' => '1', 'collections' => '']],
            ['pages.on_ingest', ['window_words' => '100', 'on_ingest' => 'yes', 'collections' => '']],
            ['pages.collections', ['window_words' => '100', 'on_ingest' => '1', 'collections' => 'Dakawa']],
            ['pages.collections', ['window_words' => '100', 'on_ingest' => '1', 'collections' => "{$a}, {$missing}"]],
        ];
        foreach ($bad as [$field, $pages]) {
            $this->save($admin, $pages)->assertSessionHasErrors($field);
        }

        $this->assertSame('500', $this->stored('ai_page_window_words'));
        $this->assertSame('0', $this->stored('ai_page_classify_on_ingest'));
        $this->assertSame((string) $a, $this->stored('ai_page_classify_collections'));
    }

    public function test_a_non_admin_is_refused(): void
    {
        AhgSettingsService::set('ai_page_window_words', '400', 'ai');
        $user = $this->makeUser(null);

        $view = $this->actingAs($user)->get(route('admin.ai.config'));
        $this->assertContains($view->getStatusCode(), [302, 403]);
        $this->assertStringNotContainsString('pages[window_words]', (string) $view->getContent());

        $post = $this->save($user, ['window_words' => '9000', 'on_ingest' => '1', 'collections' => '']);
        $this->assertContains($post->getStatusCode(), [302, 403]);
        $this->assertSame('400', $this->stored('ai_page_window_words'));
    }
}
