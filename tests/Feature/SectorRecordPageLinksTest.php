<?php

/**
 * Broken links and missing features on the gallery, museum, library and DAM
 * record pages, found by a crawler that opened every link on them:
 *  - "Edit rights" went to /{slug}/right/edit (404)
 *  - RiC "JSON-LD Export" was a 500 (missing method on the validation controller)
 *  - /spectrum/dashboard and /spectrum/chain were swallowed by /spectrum/{slug} (404)
 *  - museum "Move" went to /{slug}/default/move (404)
 *  - "Link physical storage" 404'd when the UI language had no title row
 *  - DAM "Link physical storage" went to the edit form; a website typed without
 *    https:// became a relative link
 *  - the finding aid sidebar never offered Download/Delete after generating
 *  - no inline QR card like the archival description page
 *  - gallery "Generate identifier" button had no script
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Support\FindingAidStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SectorRecordPageLinksTest extends TestCase
{
    use DatabaseTransactions;

    private function record(?string $type): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'SRL-'.$id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'ZZ links '.($type ?? 'library')]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-srl-'.$id]);
        if ($type) {
            DB::table('display_object_config')->insert(['object_id' => $id, 'object_type' => $type]);
        }
        if (in_array($type, ['gallery', 'museum'], true)) {
            DB::table('museum_metadata')->insert(['object_id' => $id]);
        }
        \AhgCore\Support\StatusRow::put($id, 158, 160);

        return [$id, 'zz-srl-'.$id];
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'srl-'.$id, 'email' => uniqid('srl-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_gallery_and_museum_rights_and_move_links_go_to_real_screens(): void
    {
        $this->actingAs($this->admin());
        [, $g] = $this->record('gallery');
        $this->get('/gallery/'.$g)->assertOk()
            ->assertDontSee('/right/edit', false)
            ->assertSee(route('io.rights.manage', $g), false);

        [, $m] = $this->record('museum');
        $this->get('/museum/'.$m)->assertOk()
            ->assertDontSee('/right/edit', false)
            ->assertDontSee('/default/move', false)
            ->assertSee(route('io.rights.manage', $m), false)
            ->assertSee(route('informationobject.move', $m), false);
    }

    public function test_ric_jsonld_export_does_not_fail(): void
    {
        $this->actingAs($this->admin());
        [$id] = $this->record('gallery');
        $this->get('/admin/ric/export/jsonld?id='.$id)->assertOk();
    }

    public function test_spectrum_workflow_pages_are_not_swallowed_by_the_record_route(): void
    {
        $routes = app('router')->getRoutes();
        $this->assertSame('workflow.spectrum.dashboard', $routes->match(Request::create('/spectrum/dashboard'))->getName());
        $this->assertSame('workflow.spectrum.chain', $routes->match(Request::create('/spectrum/chain'))->getName());
        $this->assertSame('io.spectrum', $routes->match(Request::create('/spectrum/some-record'))->getName());
    }

    public function test_link_to_storage_works_when_the_ui_language_has_no_title(): void
    {
        $this->actingAs($this->admin());
        [, $slug] = $this->record(null);
        $this->withSession(['locale' => 'fr'])->get('/physicalobject/link-to/'.$slug.'?sf_culture=fr')
            ->assertOk()->assertSee('ZZ links library');
    }

    public function test_dam_storage_link_and_website_without_scheme(): void
    {
        if (! Schema::hasTable('dam_iptc_metadata')) {
            $this->markTestSkipped('dam_iptc_metadata not installed.');
        }
        $this->actingAs($this->admin());
        [$id, $slug] = $this->record('dam');
        DB::table('dam_iptc_metadata')->insert(['object_id' => $id, 'creator_website' => 'example.org']);
        $this->get('/dam/'.$slug)->assertOk()
            ->assertDontSee('href="example.org"', false)
            ->assertSee('href="https://example.org"', false)
            ->assertDontSee('storage=1', false)
            ->assertSee(route('physicalobject.link-to', $slug), false);
    }

    public function test_finding_aid_sidebar_offers_download_once_generated(): void
    {
        $this->actingAs($this->admin());
        [$id, $slug] = $this->record('gallery');
        $download = route('informationobject.findingaid.download', $slug);
        $this->get('/gallery/'.$slug)->assertOk()->assertDontSee($download, false);

        $file = FindingAidStore::dir().'/finding-aid-'.$id.'.pdf';
        file_put_contents($file, '%PDF-1.4 test');
        try {
            $this->get('/gallery/'.$slug)->assertOk()
                ->assertSee($download, false)
                ->assertSee(route('informationobject.findingaid.delete', $slug), false);
        } finally {
            @unlink($file);
        }
    }

    public function test_sector_pages_show_the_inline_qr_card(): void
    {
        $this->actingAs($this->admin());
        foreach (['gallery' => 'gallery', 'museum' => 'museum', 'dam' => 'dam', 'library' => null] as $path => $type) {
            [, $slug] = $this->record($type);
            $this->get('/'.$path.'/'.$slug)->assertOk()->assertSee(__('Scan this record'));
        }
    }

    public function test_library_remove_from_favorites_is_a_post_form(): void
    {
        $user = $this->admin();
        $this->actingAs($user);
        [$id, $slug] = $this->record(null);
        $fav = (int) DB::table('favorites')->insertGetId(['user_id' => $user->id, 'archival_description_id' => $id, 'slug' => $slug, 'created_at' => now()]);
        $this->get('/library/'.$slug)->assertOk()
            ->assertDontSee('href="'.route('favorites.remove', $fav).'"', false)
            ->assertSee('action="'.route('favorites.remove', $fav).'"', false);
    }

    public function test_record_with_only_a_dam_level_is_not_sent_to_the_dam_viewer(): void
    {
        $this->actingAs($this->admin());
        [$id, $slug] = $this->record(null);
        $term = (int) DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('term')->insert(['id' => $term, 'taxonomy_id' => 34, 'source_culture' => 'en']);
        DB::table('level_of_description_sector')->insert(['term_id' => $term, 'sector' => 'dam', 'display_order' => 0]);
        DB::table('information_object')->where('id', $id)->update(['level_of_description_id' => $term]);
        $this->get('/'.$slug)->assertOk();
    }

    public function test_artist_page_lists_works_the_authority_record_created(): void
    {
        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $actor, 'source_culture' => 'en']);
        $artistId = (int) DB::table('gallery_artist')->insertGetId(['actor_id' => $actor, 'display_name' => 'ZZ Artist '.$actor, 'represented' => 1]);
        [$pub] = $this->record('gallery');
        DB::table('information_object_i18n')->where('id', $pub)->update(['title' => 'ZZ published work']);
        [$draft] = $this->record('gallery');
        DB::table('information_object_i18n')->where('id', $draft)->update(['title' => 'ZZ draft work']);
        \AhgCore\Support\StatusRow::put($draft, 158, 159);
        foreach ([$pub, $draft] as $io) {
            $ev = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('event')->insert(['id' => $ev, 'type_id' => 111, 'object_id' => $io, 'actor_id' => $actor, 'source_culture' => 'en']);
        }

        // Visitors: the published work only. The flag shows as Yes, not "1".
        $this->get('/gallery/artists/'.$artistId)->assertOk()
            ->assertSee('ZZ published work')->assertDontSee('ZZ draft work')
            ->assertSee(__('Represented by the gallery'));

        $this->actingAs($this->admin());
        $this->get('/gallery/artists/'.$artistId)->assertOk()->assertSee('ZZ published work')->assertSee('ZZ draft work');
    }

    public function test_artist_without_authority_record_still_matches_by_name(): void
    {
        $artistId = (int) DB::table('gallery_artist')->insertGetId(['display_name' => 'ZZ Name Only Artist']);
        [$io] = $this->record('gallery');
        DB::table('information_object_i18n')->where('id', $io)->update(['title' => 'ZZ name matched work']);
        DB::table('museum_metadata')->where('object_id', $io)->update(['creator_identity' => 'ZZ Name Only Artist']);
        $this->get('/gallery/artists/'.$artistId)->assertOk()->assertSee('ZZ name matched work');
    }

    public function test_gallery_generate_identifier_button_is_bound(): void
    {
        $this->actingAs($this->admin());
        $this->get('/gallery/add')->assertOk()
            ->assertSee('btn-generate-identifier', false)
            ->assertSee("getElementById('btn-generate-identifier')", false);
    }
}
