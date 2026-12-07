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
 * Display standard on the museum add/edit form.
 *
 * The form listed taxonomy 53 (material types: text, cartographic, ...) with
 * nothing preselected, so a new object opened on "cartographic", and the
 * chosen value was never written. It now lists the description standards
 * (taxonomy 70), opens on Museum (CCO), and saves the choice.
 */
class MuseumDisplayStandardTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'mds-'.$id, 'email' => uniqid('mds-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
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
        $this->assertNotNull($id, 'museum object was not created');

        return DB::table('information_object')->where('id', $id)->value('display_standard_id');
    }

    public function test_add_page_preselects_the_museum_standard(): void
    {
        $museum = $this->standardId('museum');

        $html = $this->actingAs($this->admin())->get('/museum/add')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$museum.'"\s+selected/', $html);
        $this->assertStringNotContainsString('>cartographic<', $html);
    }

    public function test_store_saves_the_chosen_standard_and_defaults_to_museum(): void
    {
        $isad = $this->standardId('isad');
        $museum = $this->standardId('museum');
        $admin = $this->admin();

        $chosen = 'MDS chosen '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', ['title' => $chosen, 'displayStandard' => $isad])
            ->assertRedirect();
        $this->assertSame($isad, (int) $this->storedStandard($chosen));

        $defaulted = 'MDS default '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', ['title' => $defaulted])
            ->assertRedirect();
        $this->assertSame($museum, (int) $this->storedStandard($defaulted));
    }

    public function test_update_saves_the_chosen_standard(): void
    {
        $isad = $this->standardId('isad');
        $museum = $this->standardId('museum');
        $admin = $this->admin();

        $title = 'MDS update '.uniqid();
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', ['title' => $title, 'displayStandard' => $museum])
            ->assertRedirect();
        $id = DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, ['title' => $title, 'displayStandard' => $isad])
            ->assertRedirect();

        $this->assertSame($isad, (int) DB::table('information_object')->where('id', $id)->value('display_standard_id'));
    }
}
