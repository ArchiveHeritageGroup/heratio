<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsThreeDFixtures;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1858 - 3D kiosk window mode: set-up page, kiosk player, single-object
 * window view, and the privacy guarantees that can be checked without a camera.
 * The head tracking itself (webcam + on-device face detection) needs a real
 * browser and camera and is not exercised here.
 */
class ThreeDKiosk1858Test extends TestCase
{
    use BuildsThreeDFixtures;
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function kioskForm(array $override = []): array
    {
        return $override + [
            'name' => 'Main hall screen '.uniqid(), 'screen_width_cm' => 120, 'screen_height_cm' => 68,
            'viewing_distance_cm' => 90, 'camera_fov_deg' => 70, 'attract_mode' => 'cycle',
            'item_seconds' => 15, 'presence_timeout_s' => 8, 'is_active' => 1,
        ];
    }

    public function test_kiosks_are_set_up_with_validated_calibration_and_a_playlist(): void
    {
        $this->signInAsAdmin();
        $this->get(route('admin.3d-models.kiosks'))->assertOk()->assertSee('New kiosk')->assertSee('for="k-w"', false);

        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['screen_width_cm' => 2]))->assertSessionHasErrors('screen_width_cm');
        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['attract_mode' => 'disco']))->assertSessionHasErrors('attract_mode');
        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['slug' => 'Bad Slug!']))->assertSessionHasErrors('slug');

        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['name' => 'Gallery One Kiosk']))->assertRedirect();
        $kiosk = DB::table('object_3d_kiosk')->where('name', 'Gallery One Kiosk')->first();
        $this->assertSame('gallery-one-kiosk', $kiosk->slug, 'the address name is made from the name');
        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['slug' => 'gallery-one-kiosk']))->assertSessionHasErrors('slug');

        $io = $this->threeDRecord('Kiosk vase');
        $glb = $this->threeDFile($io, 'vase.glb');
        $splat = $this->threeDFile($io, 'scan.splat', 'application/octet-stream');
        $jpg = $this->threeDFile($io, 'photo.jpg', 'image/jpeg');

        $this->post(route('admin.3d-models.kiosks.items.add', $kiosk->id), ['digital_object_id' => $glb])->assertRedirect();
        $this->post(route('admin.3d-models.kiosks.items.add', $kiosk->id), ['digital_object_id' => $splat])->assertRedirect();
        $this->post(route('admin.3d-models.kiosks.items.add', $kiosk->id), ['digital_object_id' => $jpg])->assertSessionHasErrors('digital_object_id');
        $this->post(route('admin.3d-models.kiosks.items.add', $kiosk->id), ['digital_object_id' => $glb])->assertSessionHasErrors('digital_object_id');
        $this->assertSame([$glb, $splat], DB::table('object_3d_kiosk_item')->where('kiosk_id', $kiosk->id)->orderBy('sort_order')->pluck('digital_object_id')->map(fn ($v) => (int) $v)->all());

        $splatItem = (int) DB::table('object_3d_kiosk_item')->where('kiosk_id', $kiosk->id)->where('digital_object_id', $splat)->value('id');
        $this->post(route('admin.3d-models.kiosks.items.move', [$kiosk->id, $splatItem]), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
        $this->post(route('admin.3d-models.kiosks.items.move', [$kiosk->id, $splatItem]), ['direction' => 'up'])->assertRedirect();
        $this->assertSame([$splat, $glb], DB::table('object_3d_kiosk_item')->where('kiosk_id', $kiosk->id)->orderBy('sort_order')->pluck('digital_object_id')->map(fn ($v) => (int) $v)->all());

        $this->get(route('admin.3d-models.kiosks.edit', $kiosk->id))->assertOk()->assertSee('Kiosk vase')->assertSee(route('ahg.3d.kiosk.show', 'gallery-one-kiosk'));

        $this->post(route('admin.3d-models.kiosks.update', $kiosk->id), $this->kioskForm(['name' => 'Renamed', 'slug' => 'gallery-one-kiosk', 'is_active' => 0]))->assertRedirect();
        $this->assertSame(0, (int) DB::table('object_3d_kiosk')->where('id', $kiosk->id)->value('is_active'));

        $this->post(route('admin.3d-models.kiosks.items.delete', [$kiosk->id, $splatItem]))->assertRedirect();
        $this->assertSame(1, DB::table('object_3d_kiosk_item')->where('kiosk_id', $kiosk->id)->count());
        $this->post(route('admin.3d-models.kiosks.delete', $kiosk->id))->assertRedirect(route('admin.3d-models.kiosks'));
        $this->assertFalse(DB::table('object_3d_kiosk')->where('id', $kiosk->id)->exists());
        $this->assertSame(0, DB::table('object_3d_kiosk_item')->where('kiosk_id', $kiosk->id)->count());
    }

    public function test_a_non_administrator_cannot_set_up_kiosks(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'kiosk-'.$id, 'email' => 'kiosk'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        $this->actingAs(\AhgCore\Models\User::findOrFail($id));
        $this->assertContains($this->get(route('admin.3d-models.kiosks'))->status(), [302, 403]);
        $this->post(route('admin.3d-models.kiosks.store'), $this->kioskForm(['name' => 'Sneaky kiosk']));
        $this->assertFalse(DB::table('object_3d_kiosk')->where('name', 'Sneaky kiosk')->exists());
    }

    public function test_the_kiosk_player_plays_public_items_with_calibration_and_privacy_notice(): void
    {
        $pub = $this->threeDRecord('Public bowl');
        $glb = $this->threeDFile($pub, 'bowl.glb');
        $draft = $this->threeDRecord('Draft bowl', false);
        $hidden = $this->threeDFile($draft, 'secret.glb');
        $kid = (int) DB::table('object_3d_kiosk')->insertGetId(['name' => 'Foyer', 'slug' => 'foyer-'.$pub, 'screen_width_cm' => 120,
            'screen_height_cm' => 68, 'viewing_distance_cm' => 90, 'camera_fov_deg' => 70, 'attract_mode' => 'cycle',
            'item_seconds' => 15, 'presence_timeout_s' => 8, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('object_3d_kiosk_item')->insert([['kiosk_id' => $kid, 'digital_object_id' => $glb, 'sort_order' => 10], ['kiosk_id' => $kid, 'digital_object_id' => $hidden, 'sort_order' => 20]]);

        $html = $this->get(route('ahg.3d.kiosk.show', 'foyer-'.$pub))->assertOk()->getContent();
        $this->assertStringContainsString('&quot;screenW&quot;:1.2', $html, 'calibration in metres');
        $this->assertStringContainsString('&quot;presenceTimeout&quot;:8', $html);
        $this->assertStringContainsString('bowl.glb', $html);
        $this->assertStringNotContainsString('secret.glb', $html, 'a draft record is never on a public kiosk');
        $this->assertStringContainsString('id="k-start"', $html, 'tracking waits for the visitor to turn it on');
        $this->assertStringContainsString('Use touch or mouse instead', $html);
        $this->assertStringContainsString('nothing is recorded, stored or sent', $html);
        $this->assertStringContainsString('<meta http-equiv="Content-Security-Policy" content="connect-src \'self\' blob: data:">', $html);
        $this->assertStringContainsString('vendor/mediapipe-tasks-vision/0.10.21/wasm/vision_wasm_internal.wasm', $html, 'face detection is served from this site');
        $this->assertMatchesRegularExpression('/<video id="k-video"[^>]*hidden/', $html, 'the camera picture is never shown');

        DB::table('object_3d_kiosk')->where('id', $kid)->update(['is_active' => 0]);
        $this->get(route('ahg.3d.kiosk.show', 'foyer-'.$pub))->assertNotFound();
    }

    public function test_window_mode_for_one_record_and_the_off_switch(): void
    {
        $io = $this->threeDRecord('Window jug');
        $do = $this->threeDFile($io, 'jug.glb');
        $this->threeDSetting('kiosk_window_enabled', '1');
        $this->threeDSetting('kiosk_screen_width_cm', '50');
        $draft = $this->threeDRecord('Draft jug', false);
        $this->get(route('ahg.3d.window', $this->threeDFile($draft, 'd.glb')))->assertNotFound();

        $this->get(route('ahg.3d.window', $do))->assertOk()->assertSee('&quot;screenW&quot;:0.5', false)
            ->assertSee('Back to the record')->assertSee('jug.glb', false);
        $this->assertStringContainsString(route('ahg.3d.window', $do), $this->get('/three-d-'.$io)->getContent(), 'the record page offers Window mode');

        $this->threeDSetting('kiosk_window_enabled', '0');
        $this->get(route('ahg.3d.window', $do))->assertNotFound();
        $this->assertStringNotContainsString(route('ahg.3d.window', $do), $this->get('/three-d-'.$io)->getContent());
    }

    public function test_no_camera_frame_can_leave_the_device(): void
    {
        $kiosk = file_get_contents(public_path('vendor/ahg-3d-model/js/heratio-3d-kiosk.js'));
        $scene = file_get_contents(public_path('vendor/ahg-3d-model/js/heratio-3d-scene.js'));
        foreach (['fetch(', 'XMLHttpRequest', 'sendBeacon', 'WebSocket', 'toDataURL', 'toBlob', 'getImageData', 'localStorage', 'indexedDB'] as $send) {
            $this->assertStringNotContainsString($send, $kiosk, "kiosk script must not use {$send}");
            $this->assertStringNotContainsString($send, $scene, "scene loader must not use {$send}");
        }
        $this->assertStringContainsString("addEventListener('click', () => tracker.start())", $kiosk, 'the camera starts only on the visitor\'s click');
        $this->assertStringContainsString('getTracks().forEach((t) => t.stop())', $kiosk, 'the camera is switched off when the visitor leaves');
        $this->assertStringContainsString('delegate: \'CPU\'', $kiosk);

        $bundle = file_get_contents(public_path('vendor/mediapipe-tasks-vision/0.10.21/vision_bundle.js'));
        $this->assertStringNotContainsString('odml.pa.googleapis', $bundle, 'the pinned MediaPipe build has no usage logger');
        $this->assertFileExists(public_path('vendor/mediapipe-tasks-vision/0.10.21/LICENSE'));
        $this->assertFileExists(public_path('vendor/mediapipe-tasks-vision/0.10.21/models/blaze_face_short_range.tflite.bin'));
    }

    public function test_off_axis_projection_and_fallback_are_wired(): void
    {
        $kiosk = file_get_contents(public_path('vendor/ahg-3d-model/js/heratio-3d-kiosk.js'));
        $this->assertStringContainsString('camera.projectionMatrix.makePerspective(l, r, t, b, n, f)', $kiosk);
        $this->assertStringContainsString("e.name === 'NotAllowedError'", $kiosk, 'refused permission falls back to mouse or touch');
        $this->assertStringContainsString("e.pointerType === 'mouse'", $kiosk);
        $this->assertStringContainsString("'ArrowLeft'", $kiosk, 'keyboard operable');
    }
}
