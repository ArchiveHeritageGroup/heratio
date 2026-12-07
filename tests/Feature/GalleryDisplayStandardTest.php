<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Display standard on the gallery add/edit form.
 *
 * The form listed taxonomy 53 (material types: text, cartographic, ...) with
 * nothing preselected, so a new artwork opened on "cartographic"; the form
 * posts "displayStandard" while the service read display_standard_id, so the
 * choice was never saved and every update blanked it. It now lists the
 * description standards (taxonomy 70), opens on Gallery, and saves the choice.
 */
class GalleryDisplayStandardTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gds-'.$id, 'email' => uniqid('gds-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function standardId(string $code): int
    {
        $id = (int) DB::table('term')->where('taxonomy_id', 70)->where('code', $code)->value('id');
        if (! $id) {
            $this->markTestSkipped("display standard '{$code}' not seeded");
        }

        return $id;
    }

    private function storedStandard(string $title): ?int
    {
        $id = DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertNotNull($id, 'gallery object was not created');

        return DB::table('information_object')->where('id', $id)->value('display_standard_id');
    }

    public function test_add_page_preselects_the_gallery_standard(): void
    {
        $gallery = $this->standardId('gallery');

        $html = $this->actingAs($this->admin())->get('/gallery/add')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$gallery.'"\s+selected/', $html);
        $this->assertStringNotContainsString('>cartographic<', $html);
    }

    public function test_store_saves_the_chosen_standard_and_defaults_to_gallery(): void
    {
        $isad = $this->standardId('isad');
        $gallery = $this->standardId('gallery');
        $admin = $this->admin();

        $chosen = 'GDS chosen '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', ['title' => $chosen, 'displayStandard' => $isad])
            ->assertRedirect();
        $this->assertSame($isad, (int) $this->storedStandard($chosen));

        $defaulted = 'GDS default '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', ['title' => $defaulted])
            ->assertRedirect();
        $this->assertSame($gallery, (int) $this->storedStandard($defaulted));
    }

    public function test_update_saves_the_chosen_standard(): void
    {
        $isad = $this->standardId('isad');
        $gallery = $this->standardId('gallery');
        $admin = $this->admin();

        $title = 'GDS update '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', ['title' => $title, 'displayStandard' => $gallery])
            ->assertRedirect();
        $id = DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/gallery/'.$slug, ['title' => $title, 'displayStandard' => $isad])
            ->assertRedirect();

        $this->assertSame($isad, (int) DB::table('information_object')->where('id', $id)->value('display_standard_id'));
    }

    public function test_update_without_a_standard_keeps_the_stored_one(): void
    {
        $isad = $this->standardId('isad');
        $admin = $this->admin();

        $title = 'GDS keep '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', ['title' => $title, 'displayStandard' => $isad])
            ->assertRedirect();
        $id = DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/gallery/'.$slug, ['title' => $title])
            ->assertRedirect();

        $this->assertSame($isad, (int) DB::table('information_object')->where('id', $id)->value('display_standard_id'));
    }
}
