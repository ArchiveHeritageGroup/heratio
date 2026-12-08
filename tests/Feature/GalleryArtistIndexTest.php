<?php

/**
 * The gallery artists page listed only artist profiles, so it stayed empty while
 * artworks had creators. It now also lists creators linked as authority records
 * and creators named only on the artwork, with artwork counts; visitors see only
 * creators of published artworks.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GalleryArtistIndexTest extends TestCase
{
    use DatabaseTransactions;

    private function artwork(string $title, ?string $creatorName, bool $published): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'ART-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-art-'.$id]);
        DB::table('display_object_config')->insert(['object_id' => $id, 'object_type' => 'gallery']);
        DB::table('museum_metadata')->insert(['object_id' => $id, 'creator_display' => $creatorName]);
        \AhgCore\Support\StatusRow::put($id, 158, $published ? 160 : 159);

        return $id;
    }

    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-actor-'.$id]);

        return $id;
    }

    public function test_profiles_linked_creators_and_named_creators_are_listed(): void
    {
        $this->artwork('ZZ one', 'ZZ Named Painter', true);
        $b = $this->artwork('ZZ two', null, true);
        $actor = $this->actor('ZZ Linked Sculptor');
        \AhgCore\Support\EventRow::setCreator($b, $actor);
        DB::table('gallery_artist')->insert(['display_name' => 'ZZ Profile Artist', 'sort_name' => 'ZZ Profile Artist', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->artwork('ZZ draft', 'ZZ Hidden Draftsman', false);

        $guest = $this->get('/gallery/artists?subquery=ZZ')->assertOk();
        $guest->assertSee('ZZ Named Painter')->assertSee('ZZ Linked Sculptor')->assertSee('ZZ Profile Artist')
            ->assertSee('zz-actor-'.$actor, false)->assertDontSee('ZZ Hidden Draftsman');

        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'gal-'.$uid, 'email' => uniqid('g', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => 100]);
        Cache::forget("acl_groups_{$uid}");
        $this->actingAs(User::findOrFail($uid))->get('/gallery/artists?subquery=ZZ')->assertOk()->assertSee('ZZ Hidden Draftsman');
    }
}
