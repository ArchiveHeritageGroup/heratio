<?php

/**
 * Every language Heratio ships can be switched on from the Translation
 * screens, and doing so reaches the language menu (heratio#1799).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Support\InterfaceLanguages;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InterfaceLanguagesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'langs-'.$id, 'email' => uniqid('langs-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    private function only(string ...$codes): void
    {
        $ids = DB::table('setting')->where('scope', 'i18n_languages')->pluck('id');
        DB::table('setting_i18n')->whereIn('id', $ids)->delete();
        DB::table('setting')->whereIn('id', $ids)->delete();
        foreach ($codes as $code) {
            InterfaceLanguages::enable($code);
        }
    }

    public function test_every_shipped_language_is_offered(): void
    {
        $this->only('en', 'fr');
        $html = $this->actingAs($this->admin)->get(route('ahgtranslation.languages'))->assertOk()->getContent();
        foreach (glob(base_path('lang/*.json')) as $file) {
            $code = basename($file, '.json');
            if ($code[0] === '_') {
                $this->assertStringNotContainsString('<option value="'.$code.'"', $html);
            } elseif (! in_array($code, ['en', 'fr'], true)) {
                $this->assertStringContainsString('<option value="'.$code.'"', $html);
            }
        }
        $this->assertStringContainsString('Indonesian (id)', $html);
        $this->assertStringNotContainsString('<option value="fr"', $html);
    }

    public function test_a_language_added_there_reaches_the_language_menu(): void
    {
        $this->only('en', 'fr');
        $this->actingAs($this->admin)->post(route('ahgtranslation.addLanguage'), ['code' => 'id'])
            ->assertRedirect(route('ahgtranslation.languages'))->assertSessionHas('notice', 'Language "id" added.');
        $this->assertSame(['en', 'fr', 'id'], InterfaceLanguages::enabled());

        $page = $this->actingAs($this->admin)->get(route('ahgtranslation.languages'))->assertOk()->getContent();
        $this->assertStringContainsString('sf_culture=id"', $page);
        $this->assertStringContainsString('Bahasa Indonesia', $page);
        $this->assertStringNotContainsString('<option value="id"', $page);

        $this->post(route('ahgtranslation.addLanguage'), ['code' => 'id'])->assertSessionHas('notice', 'Language "id" already exists.');
        $this->assertSame(1, DB::table('setting')->where('scope', 'i18n_languages')->where('name', 'id')->count());

        // Choosing it turns the interface Indonesian.
        $this->get(route('ahgtranslation.languages').'?sf_culture=id')->assertSee('<html lang="id"', false);
    }

    public function test_a_code_without_a_translation_is_refused(): void
    {
        $this->only('en');
        foreach (['xx', '_meta', '', '../id'] as $code) {
            $this->actingAs($this->admin)->post(route('ahgtranslation.addLanguage'), ['code' => $code])->assertSessionHasErrors('code');
        }
        $this->assertSame(['en'], InterfaceLanguages::enabled());
    }

    public function test_a_language_that_was_switched_off_can_be_switched_on_again(): void
    {
        $this->only('en', 'id');
        DB::table('setting')->where('scope', 'i18n_languages')->where('name', 'id')->update(['editable' => 0]);
        $this->assertSame(['en'], InterfaceLanguages::enabled());
        $this->assertTrue(InterfaceLanguages::enable('id'));
        $this->assertFalse(InterfaceLanguages::enable('id'));
        $this->assertSame(['en', 'id'], InterfaceLanguages::enabled());
    }

    public function test_translate_permissions_follow_the_languages_that_are_on(): void
    {
        $this->only('en', 'id', 'ca@valencia');
        $this->actingAs($this->admin)->get('/admin/translate-permissions')->assertOk()
            ->assertSee('data-locale="id"', false)->assertSee('data-locale="ca@valencia"', false)->assertDontSee('data-locale="it"', false);
    }
}
