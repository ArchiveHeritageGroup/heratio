<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\CcoTemplateService as T;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Artwork Templates on the gallery add/edit form: the same fourteen CCO
 * templates as the museum form (plus exhibition history), applied the same way.
 */
class GalleryObjectTemplateTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'got-'.$id, 'email' => uniqid('got-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** An authority record to pick as the creator. */
    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'actor-'.$id]);

        return $id;
    }

    public function test_add_page_lists_the_fourteen_templates(): void
    {
        $html = $this->actingAs($this->admin())->get('/gallery/add')->assertOk()->getContent();

        foreach (array_keys(T::templates('gallery')) as $id) {
            $this->assertStringContainsString('data-template="'.$id.'"', $html);
        }
        $this->assertSame(14, substr_count($html, 'class="template-option'));
        $this->assertStringNotContainsString('data-template="mixed_media"', $html);
    }

    public function test_store_refuses_a_print_without_edition_details_and_saves_the_template(): void
    {
        $repo = (int) DB::table('repository')->value('id');
        if (! $repo) {
            $this->markTestSkipped('no repository in the test database');
        }
        $admin = $this->admin();
        $title = 'GOT print '.uniqid();
        $data = [
            'template' => 'print', 'title' => $title, 'work_type' => 'etching',
            'object_number' => 'GOT-'.uniqid(), 'title_type' => 'repository', 'creator' => $this->actor('Printmaker, A.'),
            'creator_display' => 'A. Printmaker', 'creator_role' => 'printmaker',
            'creation_date_display' => '1960', 'dimensions_display' => '20 x 30 cm',
            'materials_display' => 'etching on paper', 'support' => 'paper', 'repository' => $repo,
        ];

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->from('/gallery/add')
            ->post('/gallery/store', $data)
            ->assertRedirect('/gallery/add')
            ->assertSessionHasErrorsIn('template', ['edition_number', 'edition_size']);
        $this->assertNull(DB::table('information_object_i18n')->where('title', $title)->value('id'));

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', $data + ['edition_number' => '12/50', 'edition_size' => '50'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id);
        $this->assertSame('print', T::storedTemplate($id));

        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        $html = $this->actingAs($admin)->get('/gallery/'.$slug.'/edit')->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="template" value="print">', $html);
        $this->assertStringContainsString('value="'.$data['object_number'].'"', $html);
    }
}
