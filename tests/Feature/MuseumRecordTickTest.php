<?php

namespace Tests\Feature;

use AhgCore\Services\GettyLookup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** The same record-page tools on a museum object, plus what only museum has. */
class MuseumRecordTickTest extends GalleryRecordTickTest
{
    protected string $sector = 'museum';

    protected function artwork(\AhgCore\Models\User $u, array $extra = []): array
    {
        return parent::artwork($u, $extra + ['template' => 'generic', 'work_type' => 'GRT object', 'object_number' => 'GRT-'.uniqid(), 'materials' => 'Oil on canvas']);
    }

    /** Covered for museum by MuseumFormFieldsCrudTest; here: "Add new" from a record. */
    public function test_form_fields_creator_parent_and_standard_for_children(): void
    {
        $admin = $this->user(100);
        [$parent, $slug] = $this->artwork($admin);
        $this->as($admin)->get('/museum/'.$slug)->assertSee(route('museum.create', ['parent_id' => $parent]), false);
        $f = $this->formFromHtml($this->as($admin)->get('/museum/add?parent_id='.$parent)->getContent(), '/museum/store', 'GRT', true)['fields'];
        $this->assertSame('generic', $f['template']);
        [$child] = $this->artwork($admin, ['parent_id' => $f['parent_id'] ?? null]);
        $this->assertSame($parent, (int) DB::table('information_object')->where('id', $child)->value('parent_id'));
    }

    public function test_venue_boxes_left_unticked_are_saved_as_no(): void
    {
        $this->assertTrue(true); // gallery only
    }

    public function test_new_watermark_on_create_and_regenerate_drops_the_old_preview(): void
    {
        $dir = sys_get_temp_dir().'/mrt-'.uniqid();
        mkdir($dir, 0777, true);
        config(['heratio.uploads_path' => $dir, 'heratio.storage_path' => $dir]);
        $admin = $this->user(100);
        $mark = fn () => UploadedFile::fake()->image('mark.png', 10, 10);
        [$id, $slug] = $this->artwork($admin, ['watermark_enabled' => '1', 'new_watermark_name' => 'GRT mark', 'new_watermark_file' => $mark(),
            'new_watermark_global' => '1', 'regenerate_watermark' => '1']);
        $row = fn () => DB::table('object_watermark_setting')->where('object_id', $id)->first();
        $custom = DB::table('custom_watermark')->where('id', $row()->custom_watermark_id)->first();
        $this->assertSame(['GRT mark', null], [$custom->name, $custom->object_id], 'saved on create, for all records');

        \AhgCore\Services\DigitalObjectService::upload($id, UploadedFile::fake()->image('scan.jpg', 900, 900));
        $ref = DB::table('digital_object')->whereIn('parent_id', DB::table('digital_object')->where('object_id', $id)->pluck('id'))->where('usage_id', 141)->first();
        $this->assertNotNull($ref);
        $copy = dirname(\AhgCore\Services\DigitalObjectService::resolveDiskPath($ref)).'/'.preg_replace('/(\.[^.]+)$/', '.wm$1', $ref->name);
        $service = app(\AhgMediaProcessing\Services\WatermarkService::class);
        $this->assertNotNull($service->previewCopyUrl($ref, $id));
        $this->assertFileExists($copy);

        $f = $this->formFromHtml($this->as($admin)->get('/museum/'.$slug.'/edit')->getContent(), '/museum/'.$slug, 'GRT', true)['fields'];
        unset($f['regenerate_watermark'], $f['new_watermark_global']);
        $put = fn (array $d) => $this->as($admin)->put('/museum/'.$slug, $d + ['saveAnyway' => '1'] + $f)->assertRedirect()->assertSessionHasNoErrors();
        $put([]);
        $this->assertFileExists($copy, 'not ticked: the stored preview stays');
        $this->assertSame($custom->id, $row()->custom_watermark_id, 'another save keeps the watermark');
        $put(['regenerate_watermark' => '1']);
        $this->assertFileDoesNotExist($copy, 'ticked: made again at the next view');
        $this->assertFileExists(\AhgCore\Services\DigitalObjectService::resolveDiskPath($ref));
        $this->assertNotNull($service->previewCopyUrl($ref, $id));
        $this->assertFileExists($copy);
        File::deleteDirectory($dir);
    }

    public function test_getty_lookups_use_the_address_that_answers(): void
    {
        Http::fake([GettyLookup::ENDPOINT.'*' => Http::response(['q0' => ['result' => [['id' => 'aat/300015050', 'name' => 'oil paint (paint)', 'score' => 33.4]]]])]);
        $this->as($this->user(100))->getJson('/api/museum/getty-aat?q=oil+paint+'.uniqid())->assertOk()
            ->assertJsonPath('results.0.label', 'oil paint (paint)')->assertJsonPath('results.0.uri', 'http://vocab.getty.edu/aat/300015050');
        Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), '"type":"\/aat"') || str_contains(urldecode($r->url()), '"type":"/aat"'));
    }

    public function test_read_aloud_script_is_on_the_page(): void
    {
        $admin = $this->user(100);
        [, $slug] = $this->artwork($admin);
        $this->as($admin)->get('/museum/'.$slug)->assertSee('data-tts-action="toggle"', false)->assertSee('/vendor/ahg-core/js/tts.js', false);
    }

    public function test_favorites_and_cart_links_add_the_record(): void
    {
        $admin = $this->user(100);
        [$id, $slug] = $this->artwork($admin);
        foreach (['favorites.add' => 'favorites.browse', 'cart.add' => 'cart.browse'] as $add => $list) {
            $this->as($admin)->get(route($add, $slug))->assertRedirect();
            $this->as($admin)->get(route($list))->assertOk()->assertSee((string) DB::table('information_object_i18n')->where('id', $id)->value('title'));
        }
    }
}
