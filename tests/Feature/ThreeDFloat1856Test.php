<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsThreeDFixtures;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1856 - floating presentation, scroll-in, and View in your room on
 * desktop by QR code. Browser behaviour (the bob, the shadow, IntersectionObserver)
 * is checked here through the markup, settings and assets the browser receives.
 */
class ThreeDFloat1856Test extends TestCase
{
    use BuildsThreeDFixtures;
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function floatSettings(array $override = []): array
    {
        return $override + [
            'group' => 'float', 'presentation_default_mode' => 'float', 'float_height_px' => 30, 'float_period_s' => 5,
            'float_rotation_dps' => 15, 'float_shadow' => 1, 'float_shadow_strength' => 0.4,
            'scroll_behaviour' => 'rise_forward', 'scroll_start_scale' => 0.5, 'ar_qr_enabled' => 1,
        ];
    }

    public function test_float_settings_are_validated_and_stored(): void
    {
        $this->signInAsAdmin();
        $this->get(route('admin.3d-models.settings'))->assertOk()
            ->assertSee('Floating and scroll-in')->assertSee('id="float_height_px"', false)->assertSee('for="float_height_px"', false);

        $this->post(route('admin.3d-models.presentation-settings'), $this->floatSettings(['float_height_px' => 999]))
            ->assertSessionHasErrors('float_height_px');
        $this->post(route('admin.3d-models.presentation-settings'), $this->floatSettings(['scroll_behaviour' => 'cartwheel']))
            ->assertSessionHasErrors('scroll_behaviour');
        $this->post(route('admin.3d-models.presentation-settings'), $this->floatSettings(['group' => 'nonsense']))
            ->assertSessionHasErrors('group');

        $this->post(route('admin.3d-models.presentation-settings'), $this->floatSettings(['float_shadow' => 0]))->assertRedirect();
        $stored = DB::table('viewer_3d_settings')->pluck('setting_value', 'setting_key');
        $this->assertSame('30', $stored['float_height_px']);
        $this->assertSame('rise_forward', $stored['scroll_behaviour']);
        $this->assertSame('0', $stored['float_shadow'], 'an unticked checkbox is saved as off');
        $this->assertSame('float', $stored['presentation_default_mode']);
    }

    public function test_a_non_administrator_cannot_change_settings(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'plain-'.$id, 'email' => 'plain'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        $this->actingAs(\AhgCore\Models\User::findOrFail($id));
        $this->post(route('admin.3d-models.presentation-settings'), $this->floatSettings(['float_height_px' => 77]));
        $this->assertNotSame('77', DB::table('viewer_3d_settings')->where('setting_key', 'float_height_px')->value('setting_value'));
    }

    public function test_each_model_can_choose_its_own_presentation(): void
    {
        $this->signInAsAdmin();
        $io = $this->threeDRecord('Float pick');
        $model = $this->threeDModel($io);
        $this->get(route('admin.3d-models.edit', $model))->assertOk()->assertSee('id="presentation_mode"', false)->assertSee('Scroll-in');

        $this->post(route('admin.3d-models.edit', $model), ['presentation_mode' => 'teleport'])->assertSessionHasErrors('presentation_mode');
        $this->post(route('admin.3d-models.edit', $model), ['presentation_mode' => 'scroll_in', 'title' => 'x', 'rotation_speed' => 1])->assertRedirect();
        $this->assertSame('scroll_in', DB::table('object_3d_model')->where('id', $model)->value('presentation_mode'));

        $this->post(route('admin.3d-models.edit', $model), ['presentation_mode' => '', 'title' => 'x', 'rotation_speed' => 1])->assertRedirect();
        $this->assertNull(DB::table('object_3d_model')->where('id', $model)->value('presentation_mode'), 'empty means the site default');
    }

    public function test_record_page_carries_the_float_presentation_and_desktop_qr(): void
    {
        $this->threeDSetting('float_height_px', '28');
        $this->threeDSetting('ar_qr_enabled', '1');
        $io = $this->threeDRecord('Floating vase');
        $do = $this->threeDFile($io, 'vase.glb');
        $this->threeDModel($io, ['presentation_mode' => 'float']);

        $html = $this->get('/three-d-'.$io)->assertOk()->getContent();
        $this->assertStringContainsString('data-ahg-3d-presentation', $html);
        $this->assertStringContainsString('data-mode="float"', $html);
        $this->assertStringContainsString('&quot;height&quot;:28', $html, 'float height comes from settings');
        $this->assertStringContainsString('data-ahg-3d-pause', $html, 'a pause button for the motion');
        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString('data-ahg-3d-qr', $html);
        $this->assertStringContainsString('<dialog class="ahg-3d-qr-dialog"', $html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html, 'the QR code is rendered locally');
        $this->assertStringContainsString(route('ahg.3d.ar', $do), $html);
        $this->assertStringContainsString('heratio-3d-presentation.js', $html);
        $this->assertSame(1, substr_count($html, 'data-ahg-3d-presentation '), 'rendered once per page');
    }

    public function test_qr_is_left_out_when_switched_off_or_ar_is_off(): void
    {
        $io = $this->threeDRecord('No QR');
        $this->threeDFile($io, 'piece.glb');
        $this->threeDModel($io, ['ar_enabled' => 0]);
        $this->assertStringNotContainsString('data-ahg-3d-qr', $this->get('/three-d-'.$io)->getContent());

        $this->threeDSetting('ar_qr_enabled', '0');
        $io2 = $this->threeDRecord('No QR either');
        $this->threeDFile($io2, 'piece.glb');
        $this->threeDModel($io2);
        $this->assertStringNotContainsString('data-ahg-3d-qr', $this->get('/three-d-'.$io2)->getContent());
    }

    public function test_the_phone_page_opens_straight_into_ar(): void
    {
        $io = $this->threeDRecord('Room piece');
        $do = $this->threeDFile($io, 'room.glb');
        $this->threeDModel($io);
        $this->get(route('ahg.3d.ar', $do))->assertOk()
            ->assertSee('<model-viewer id="ar-model"', false)
            ->assertSee(' ar ar-modes="webxr scene-viewer"', false)
            ->assertSee('activateAR()', false)
            ->assertSee('Open in your room');

        $draft = $this->threeDRecord('Draft room piece', false);
        $this->get(route('ahg.3d.ar', $this->threeDFile($draft, 'd.glb')))->assertNotFound();

        $noAr = $this->threeDRecord('No AR piece');
        $noArDo = $this->threeDFile($noAr, 'n.glb');
        $this->threeDModel($noAr, ['ar_enabled' => 0]);
        $this->get(route('ahg.3d.ar', $noArDo))->assertNotFound();
    }

    public function test_embed_supports_the_same_modes(): void
    {
        $io = $this->threeDRecord('Embedded piece');
        $do = $this->threeDFile($io, 'embed.glb');
        $this->threeDModel($io, ['presentation_mode' => 'float']);

        $this->get(route('ahg.3d.embed', $do))->assertOk()
            ->assertSee('id="embed-stage"', false)->assertSee('data-stage="embed-stage"', false)
            ->assertSee('&quot;mode&quot;:&quot;float&quot;', false)
            ->assertSee('/uploads/r/'.$io.'/embed.glb', false);
        $this->get(route('ahg.3d.embed', $do).'?mode=scroll_in')->assertOk()->assertSee('&quot;mode&quot;:&quot;scroll_in&quot;', false);
        $this->get(route('ahg.3d.embed', $do).'?mode=standard')->assertOk()->assertDontSee('data-ahg-3d-presentation', false);
        $this->get(route('ahg.3d.embed', $do).'?mode=wobble')->assertRedirect();

        $draft = $this->threeDRecord('Draft embed', false);
        $this->get(route('ahg.3d.embed', $this->threeDFile($draft, 'x.glb')))->assertNotFound();
    }

    public function test_reduced_motion_stops_the_float_and_scroll_in(): void
    {
        $css = file_get_contents(public_path('vendor/ahg-3d-model/css/heratio-3d-presentation.css'));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{[^}]*animation: none !important/s', $css);
        $this->assertStringContainsString('.ahg-3d-scroll-in > model-viewer { transform: none !important', $css);
        $js = file_get_contents(public_path('vendor/ahg-3d-model/js/heratio-3d-presentation.js'));
        $this->assertStringContainsString("matchMedia('(prefers-reduced-motion: reduce)')", $js);
        $this->assertStringContainsString('setTurning(mv, cfg, !reducedMotion())', $js, 'no auto-rotate with reduced motion');
        $this->assertStringContainsString('canActivateAR', $js, 'the QR button only shows where the device cannot do AR itself');
    }
}
