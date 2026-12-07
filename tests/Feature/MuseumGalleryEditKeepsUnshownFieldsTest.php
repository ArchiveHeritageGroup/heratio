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
 * A web edit of a museum object or artwork writes only what the form posted.
 *
 * MuseumService::update and GalleryService::update built every column as
 * `$data[column] ?? null`, so each save from the edit form wrote null over
 * every museum_metadata, information_object and i18n column the form does not
 * show: values from a CSV import, the API or another editor were wiped on the
 * next web save. A shown field the user empties is still cleared.
 */
class MuseumGalleryEditKeepsUnshownFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'keep-'.$id, 'email' => uniqid('keep-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** Create through the web form, then add values only an import would set. */
    private function seedRecord(User $admin, string $sector, string $title): array
    {
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post("/{$sector}/store", ['title' => $title, 'work_type' => 'painting', 'style' => 'Impressionist'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id);

        // Columns neither edit form shows, as a CSV import would fill them.
        DB::table('museum_metadata')->where('object_id', $id)->update([
            'provenance' => 'Bought from the artist, 1952',
            'ownership_history' => 'Private collection, Durban',
            'dynasty' => 'n/a',
            'measurements' => '50 x 60 cm (sight)',
        ]);
        DB::table('information_object_i18n')->where('id', $id)->update(['archival_history' => 'Imported history']);
        DB::table('information_object')->where('id', $id)->update(['description_identifier' => 'IMPORT-7']);

        return [$id, DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    private function assertUnshownKept(int $id): void
    {
        $mm = DB::table('museum_metadata')->where('object_id', $id)->first();
        $this->assertSame('Bought from the artist, 1952', $mm->provenance);
        $this->assertSame('Private collection, Durban', $mm->ownership_history);
        $this->assertSame('n/a', $mm->dynasty);
        $this->assertSame('50 x 60 cm (sight)', $mm->measurements);
        $this->assertSame('Imported history', DB::table('information_object_i18n')->where('id', $id)->value('archival_history'));
        $this->assertSame('IMPORT-7', DB::table('information_object')->where('id', $id)->value('description_identifier'));
    }

    public function test_museum_edit_keeps_unshown_columns_and_clears_an_emptied_field(): void
    {
        $admin = $this->admin();
        $title = 'KEEP museum '.uniqid();
        [$id, $slug] = $this->seedRecord($admin, 'museum', $title);

        // The form posts its shown fields; the user emptied Style.
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, ['title' => $title, 'work_type' => 'oil painting', 'style' => '', 'period' => 'Modern'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $mm = DB::table('museum_metadata')->where('object_id', $id)->first();
        $this->assertNull($mm->style, 'an emptied shown field is cleared');
        $this->assertSame('oil painting', $mm->work_type);
        $this->assertSame('Modern', $mm->period);
        $this->assertUnshownKept($id);
    }

    public function test_gallery_edit_keeps_unshown_columns_and_clears_an_emptied_field(): void
    {
        $admin = $this->admin();
        $title = 'KEEP gallery '.uniqid();
        [$id, $slug] = $this->seedRecord($admin, 'gallery', $title);

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/gallery/'.$slug, ['title' => $title, 'work_type' => 'oil painting', 'style' => '', 'support' => 'canvas'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $mm = DB::table('museum_metadata')->where('object_id', $id)->first();
        $this->assertNull($mm->style, 'an emptied shown field is cleared');
        $this->assertSame('oil painting', $mm->work_type);
        // Support now reaches its column instead of being dropped.
        $this->assertSame('canvas', $mm->physical_appearance);
        $this->assertUnshownKept($id);
    }
}
