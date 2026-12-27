<?php

namespace Tests\Feature;

use Ahg3dModel\Services\TrueScale;
use Ahg3dModel\Services\XrLodService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsThreeDFixtures;
use Tests\TestCase;

/**
 * heratio#1860 - immersive headset mode (WebXR). The headset session itself
 * needs a WebXR device and is not exercised here; these tests check what the
 * browser is given: the button rule, true-scale dimensions, hotspot text and
 * the lighter level-of-detail copy.
 */
class WebXr1860Test extends TestCase
{
    use BuildsThreeDFixtures;
    use DatabaseTransactions;

    private ?string $tmp = null;

    protected function tearDown(): void
    {
        if ($this->tmp) {
            foreach (glob($this->tmp.'/3d-xr-lod/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($this->tmp.'/3d-xr-lod');
            @rmdir($this->tmp);
        }
        parent::tearDown();
    }

    public function test_headset_page_shows_the_model_at_its_recorded_size_with_hotspots(): void
    {
        $io = $this->threeDRecord('Life-size amphora');
        $do = $this->threeDFile($io, 'amphora.glb');
        $model = $this->threeDModel($io, ['real_width' => 30, 'real_height' => 50, 'real_depth' => 30, 'dimension_unit' => 'cm']);
        $hs = (int) DB::table('object_3d_hotspot')->insertGetId(['model_id' => $model, 'position_x' => 0.1, 'position_y' => 0.2, 'position_z' => 0, 'color' => '#ff0000', 'is_visible' => 1]);
        DB::table('object_3d_hotspot_i18n')->insert(['hotspot_id' => $hs, 'culture' => 'en', 'title' => 'Maker\'s mark', 'description' => 'Stamped before firing']);

        $html = $this->get(route('ahg.3d.xr', $do))->assertOk()->getContent();
        $this->assertStringContainsString('&quot;dimensions&quot;:{&quot;w&quot;:0.3,&quot;h&quot;:0.5,&quot;d&quot;:0.3,&quot;source&quot;:&quot;model&quot;}', $html, 'recorded size in metres');
        $this->assertStringContainsString('30 x 50 x 30 cm', $html);
        $this->assertStringContainsString('Maker&#039;s mark', $html, 'hotspot annotations go to the headset');
        $this->assertStringContainsString('Stamped before firing', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*id="xr-enter-vr"[^>]*hidden/', $html, 'enter button hidden until WebXR is confirmed');
        $this->assertMatchesRegularExpression('/<button[^>]*id="xr-enter-ar"[^>]*hidden/', $html);
        $this->assertStringContainsString('id="xr-enlarge"', $html);
        $this->assertStringContainsString('heratio-3d-xr.js', $html);
    }

    public function test_record_page_offers_the_headset_only_after_a_webxr_check(): void
    {
        $io = $this->threeDRecord('Headset bowl');
        $do = $this->threeDFile($io, 'bowl.glb');
        $this->threeDModel($io);
        $html = $this->get('/three-d-'.$io)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a[^>]*href="'.preg_quote(route('ahg.3d.xr', $do), '/').'"[^>]*data-ahg-3d-xr hidden>/', $html,
            'the link is hidden in the markup, so a browser without WebXR never shows it');
        $js = file_get_contents(public_path('vendor/ahg-3d-model/js/heratio-3d-presentation.js'));
        $this->assertStringContainsString("navigator.xr.isSessionSupported('immersive-vr')", $js);
        $this->assertStringContainsString('if (r[0] || r[1]) { link.hidden = false; }', $js);

        $this->threeDSetting('xr_enabled', '0');
        $this->assertStringNotContainsString('data-ahg-3d-xr', $this->get('/three-d-'.$io)->getContent());
        $this->get(route('ahg.3d.xr', $do))->assertNotFound();
    }

    public function test_splats_open_in_the_headset_and_drafts_do_not(): void
    {
        $io = $this->threeDRecord('Captured room');
        $do = $this->threeDFile($io, 'room.splat', 'application/octet-stream');
        $this->get(route('ahg.3d.xr', $do))->assertOk()->assertSee('&quot;kind&quot;:&quot;splat&quot;', false)
            ->assertSee('No real-world dimensions are recorded');

        $draft = $this->threeDRecord('Draft capture', false);
        $this->get(route('ahg.3d.xr', $this->threeDFile($draft, 'd.splat')))->assertNotFound();
        $this->get(route('ahg.3d.xr', $this->threeDFile($io, 'photo.jpg', 'image/jpeg')))->assertNotFound();
    }

    public function test_true_scale_reads_recorded_dimensions_and_measurements(): void
    {
        $ts = new TrueScale;
        $this->assertSame(['w' => 0.2, 'h' => 0.32, 'd' => 0.11], $ts->parse('H 32 x W 20 x D 11 cm'));
        $this->assertSame(['w' => 0.2, 'h' => 0.32, 'd' => null], $ts->parse('32 x 20 cm'));
        $this->assertSame(['w' => null, 'h' => 1.2, 'd' => null], $ts->parse('Height: 1.2 m'));
        $this->assertSame(['w' => 0.0254, 'h' => null, 'd' => null], $ts->parse('width 1 in'));
        $this->assertNull($ts->parse('32 x 20'), 'no unit, no size');
        $this->assertNull($ts->parse(''));
        $this->assertSame(['w' => 0.25, 'h' => null, 'd' => null, 'source' => 'model'],
            $ts->fromModel((object) ['real_width' => 250, 'real_height' => null, 'real_depth' => 0, 'dimension_unit' => 'mm']));
        $this->assertNull($ts->fromModel((object) ['real_width' => 2, 'dimension_unit' => 'cubits']));

        if (! Schema::hasTable('museum_metadata')) {
            $this->markTestIncomplete('museum_metadata not present; measurement fallback not checked.');
        }
        $io = $this->threeDRecord('Measured jar');
        DB::table('museum_metadata')->insert(['object_id' => $io, 'dimensions' => 'H 40 x W 25 cm']);
        $this->assertSame(['w' => 0.25, 'h' => 0.4, 'd' => null, 'source' => 'measurements'], $ts->metres(null, $io));
    }

    public function test_large_models_use_the_lighter_copy_in_the_headset(): void
    {
        $this->tmp = sys_get_temp_dir().'/xrlod-'.uniqid();
        mkdir($this->tmp.'/3d-xr-lod', 0775, true);
        config(['heratio.storage_path' => $this->tmp]);
        $this->threeDSetting('xr_lod_vertex_threshold', '100000');

        $io = $this->threeDRecord('Heavy statue');
        $do = $this->threeDFile($io, 'statue.glb');
        $model = $this->threeDModel($io, ['vertex_count' => 2000000]);

        $this->get(route('ahg.3d.xr.lod', $do))->assertNotFound();
        $this->assertStringContainsString('statue.glb', $this->get(route('ahg.3d.xr', $do))->getContent(), 'no copy yet: the original');

        file_put_contents($this->tmp.'/3d-xr-lod/'.$do.'.glb', str_repeat('g', 200));
        $html = $this->get(route('ahg.3d.xr', $do))->assertOk()->getContent();
        $this->assertStringContainsString(json_encode(route('ahg.3d.xr.lod', $do)), html_entity_decode($html));
        $this->assertStringContainsString('A lighter copy of this model is used', $html);
        $this->get(route('ahg.3d.xr.lod', $do))->assertOk()->assertHeader('Content-Type', 'model/gltf-binary');

        DB::table('object_3d_model')->where('id', $model)->update(['vertex_count' => 5000]);
        $this->assertStringNotContainsString('lod.glb', $this->get(route('ahg.3d.xr', $do))->getContent(), 'a light model keeps its original');

        $draft = $this->threeDRecord('Draft heavy', false);
        $ddo = $this->threeDFile($draft, 'h.glb');
        file_put_contents($this->tmp.'/3d-xr-lod/'.$ddo.'.glb', str_repeat('g', 200));
        $this->get(route('ahg.3d.xr.lod', $ddo))->assertNotFound();
    }

    public function test_the_lod_command_builds_a_copy_when_the_tools_are_installed(): void
    {
        $lod = app(XrLodService::class);
        if (! $lod->toolsAvailable()) {
            $this->markTestSkipped('glTF-Transform is not installed on this machine.');
        }
        $this->tmp = sys_get_temp_dir().'/xrlod-'.uniqid();
        mkdir($this->tmp, 0775, true);
        config(['heratio.storage_path' => $this->tmp]);
        $out = $lod->generate(999999001, base_path('packages/ahg-3d-model/resources/sample-cube.glb'), 0.5);
        $this->assertNotNull($out);
        $this->assertFileExists($this->tmp.'/3d-xr-lod/999999001.glb');
        $this->assertSame('glTF', substr((string) file_get_contents($out), 0, 4));
    }
}
