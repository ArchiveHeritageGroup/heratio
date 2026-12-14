<?php

namespace Tests\Feature;

use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/**
 * QA tick list 15 (ahg-display): bulk set type (read parent_id while the form
 * posts collection_id, and had no types to choose), /glam/reindex (500),
 * /glam/search (always empty), and the GET routes that wrote data.
 */
class DisplayAdminFixesTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private function admin(): void
    {
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id));
    }

    public function test_bulk_set_type_types_the_collection_and_its_descendants(): void
    {
        $this->admin();
        $top = InformationObjectFactory::new()->withI18n(['title' => 'QA bulk fonds'])->create();
        $child = InformationObjectFactory::new()->withI18n(['title' => 'QA bulk child'])->create(['parent_id' => $top->id]);

        $this->get('/glam/bulkSetType')->assertOk()->assertSee('QA bulk fonds')->assertSee('value="museum"', false);
        $this->post('/glam/bulkSetType', ['collection_id' => $top->id, 'type' => 'museum'])->assertRedirect(route('glam.index'));
        $this->assertSame('museum', DB::table('display_object_config')->where('object_id', $top->id)->value('object_type'));
        $this->assertSame('museum', DB::table('display_object_config')->where('object_id', $child->id)->value('object_type'));
        $this->assertFalse(DB::table('display_object_config')->where('object_id', 0)->exists());

        $this->post('/glam/bulkSetType', ['collection_id' => $top->id, 'type' => 'bogus'])->assertSessionHasErrors('type');
        $this->post('/glam/bulkSetType', ['type' => 'museum'])->assertSessionHasErrors('collection_id');
    }

    public function test_write_actions_are_post_only(): void
    {
        $this->admin();
        $io = InformationObjectFactory::new()->withI18n(['title' => 'QA set type'])->create();
        // A GET no longer reaches the handler (method not allowed, shown as not found).
        foreach (['/glam/setType?object_id='.$io->id.'&type=gallery', '/glam/changeType?id='.$io->id.'&type=gallery', '/glam/assignProfile?object_id='.$io->id.'&profile_id=1'] as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [404, 405], $url);
        }
        $this->assertFalse(DB::table('display_object_config')->where('object_id', $io->id)->exists());

        $this->post('/glam/setType', ['object_id' => $io->id, 'type' => 'gallery'])->assertRedirect();
        $this->assertSame('gallery', DB::table('display_object_config')->where('object_id', $io->id)->value('object_type'));
        $this->post('/glam/changeType', ['id' => $io->id, 'type' => 'library'])->assertRedirect();
        $this->assertSame('library', DB::table('display_object_config')->where('object_id', $io->id)->value('object_type'));
        $this->post('/glam/changeType', ['id' => $io->id, 'type' => 'nonsense']);
        $this->assertSame('library', DB::table('display_object_config')->where('object_id', $io->id)->value('object_type'));
    }

    public function test_reindex_and_search_no_longer_dead_ends(): void
    {
        $this->admin();
        $this->get('/glam/reindex')->assertRedirect(route('glam.index'));
        $this->get('/glam/search?query=mineral&object_type=gallery')->assertRedirect(route('glam.browse', ['query' => 'mineral', 'type' => 'gallery']));
        $this->get('/glam/search')->assertRedirect(route('glam.browse'));
    }

    public function test_admin_screens_render_with_data_driven_lists(): void
    {
        $this->admin();
        foreach (['/glam', '/glam/profiles', '/glam/fields', '/glam/settings', '/glam/browse-embedded'] as $url) {
            $this->get($url)->assertOk();
        }
        // The tree page sends its old address to the top-level browse.
        $this->get('/glam/treeview')->assertRedirect(route('glam.browse', ['topLevel' => 1, 'type' => 'all']));
        $domain = DB::table('display_level')->whereNotNull('domain')->value('domain');
        $resp = $this->get('/glam/levels')->assertOk();
        if ($domain) {
            $resp->assertSee('value="'.$domain.'"', false);
            $this->get('/glam/levels?domain='.$domain)->assertOk();
        }
        DB::table('ahg_dropdown')->where('taxonomy', 'glam_sector')->where('code', 'museum')->update(['label' => 'QA Museum label']);
        $this->get('/glam/browse?showAdvanced=1')->assertOk()->assertSee('QA Museum label');
    }
}
