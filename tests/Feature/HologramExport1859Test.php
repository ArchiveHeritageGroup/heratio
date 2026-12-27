<?php

namespace Tests\Feature;

use Ahg3dModel\Jobs\HologramRenderJob;
use Ahg3dModel\Services\Hologram\HologramLayout;
use Ahg3dModel\Services\Hologram\HologramRenderer;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1859: hologram export of 3D models. Layout maths (turntable loop,
 * pyramid placement and turn, quilt grid and cameras) is checked as numbers;
 * the request, queue, rights and download flow runs against a fake renderer,
 * so no Blender or ffmpeg is needed. Every fixture is made here.
 */
class HologramExport1859Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/holo1859-'.uniqid();
        File::ensureDirectoryExists($this->tmp.'/uploads/r/holo');
        File::ensureDirectoryExists($this->tmp.'/store');
        copy(base_path('packages/ahg-3d-model/resources/sample-cube.glb'), $this->tmp.'/uploads/r/holo/cube.glb');
        config(['heratio.uploads_path' => $this->tmp.'/uploads', 'heratio.storage_path' => $this->tmp.'/store']);
        // The migration seeds these; make sure they exist on any database.
        (require base_path('database/migrations/2026_12_27_400000_hologram_export_1859.php'))->up();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    // ---------------------------------------------------------------- maths

    public function test_turntable_frames_make_a_seamless_loop(): void
    {
        $this->assertSame(240, HologramLayout::framesPerTurn(10, 24));
        $this->assertSame(0, HologramLayout::framesPerTurn(5.1, 24) % 4, 'always a multiple of 4');
        $this->assertSame(8, HologramLayout::framesPerTurn(0.1, 24), 'never fewer than 8');

        $angles = HologramLayout::turntableAngles(8);
        $this->assertSame([0.0, 45.0, 90.0, 135.0, 180.0, 225.0, 270.0, 315.0], $angles);
        $this->assertNotContains(360.0, $angles, 'the last frame is not a repeat of the first');

        $this->assertSame(2, HologramLayout::loopCount(20, 10));
        $this->assertSame(1, HologramLayout::loopCount(3, 10));
        $this->assertSame(6, HologramLayout::loopCount(60, 10));
    }

    public function test_pyramid_places_four_views_on_the_sides_with_the_tip_black(): void
    {
        $t = HologramLayout::pyramidTiles(1080, 240);
        $this->assertSame(['x' => 360, 'y' => 720, 'size' => 360], array_intersect_key($t['south'], ['x' => 1, 'y' => 1, 'size' => 1]));
        $this->assertSame(['x' => 720, 'y' => 360], array_intersect_key($t['east'], ['x' => 1, 'y' => 1]));
        $this->assertSame(['x' => 360, 'y' => 0], array_intersect_key($t['north'], ['x' => 1, 'y' => 1]));
        $this->assertSame(['x' => 0, 'y' => 360], array_intersect_key($t['west'], ['x' => 1, 'y' => 1]));

        // No two tiles overlap, and the middle (under the tip) stays empty.
        $boxes = array_values($t);
        for ($i = 0; $i < 4; $i++) {
            for ($j = $i + 1; $j < 4; $j++) {
                $a = $boxes[$i];
                $b = $boxes[$j];
                $overlap = $a['x'] < $b['x'] + $b['size'] && $b['x'] < $a['x'] + $a['size'] && $a['y'] < $b['y'] + $b['size'] && $b['y'] < $a['y'] + $a['size'];
                $this->assertFalse($overlap, "tiles $i and $j overlap");
            }
            $c = 540;
            $this->assertFalse($boxes[$i]['x'] <= $c && $c < $boxes[$i]['x'] + 360 && $boxes[$i]['y'] <= $c && $c < $boxes[$i]['y'] + 360);
        }

        // Each side shows its own side of the model: a quarter turn apart.
        $this->assertSame([0, 180, 120, 60], array_column(array_values($t), 'frame_offset'));
        $this->assertSame(180, HologramLayout::phaseFrame(0, 180, 240));
        $this->assertSame(10, HologramLayout::phaseFrame(70, 180, 240), 'wraps round the turn');

        // Reflection-correct tiles are mirrored, plain ones only turned.
        $this->assertSame(['vflip', 'transpose=3', 'hflip', 'transpose=0'], array_column(array_values($t), 'transform'));
        $plain = HologramLayout::pyramidTiles(1080, 240, false);
        $this->assertSame(['hflip,vflip', 'transpose=1', 'null', 'transpose=2'], array_column(array_values($plain), 'transform'));

        $graph = HologramLayout::pyramidFilter(1080, 24, $t);
        $this->assertStringContainsString('color=c=black:s=1080x1080:r=24[bg]', $graph);
        $this->assertStringContainsString('overlay=360:720', $graph);
        $this->assertStringContainsString('overlay=720:360', $graph);
        $this->assertStringEndsWith('[out]', $graph);
    }

    public function test_single_view_is_centred_on_black(): void
    {
        $this->assertSame('scale=720:720,pad=1280:720:(ow-iw)/2:(oh-ih)/2:color=black', HologramLayout::singleViewFilter(1280, 720));
        $this->assertSame('scale=1080:1080,pad=1080:1080:(ow-iw)/2:(oh-ih)/2:color=black', HologramLayout::singleViewFilter(1080, 1080));
        $this->assertSame('', HologramLayout::captionFilter('/no/such/file.txt', HologramRenderer::FONT));
    }

    public function test_quilt_grid_and_cameras_follow_the_documented_layout(): void
    {
        $q = HologramLayout::quilt(8, 6, 3360, 3360, 0.75, 40);
        $this->assertSame([48, 420, 560, 3360, 3360], [$q['views'], $q['tile_w'], $q['tile_h'], $q['width'], $q['height']]);
        $this->assertSame('_qs8x6a0.75', $q['suffix']);

        $odd = HologramLayout::quilt(7, 7, 4096, 4096, 1.7778, 40);
        $this->assertEqualsWithDelta(1.7778, $odd['tile_w'] / $odd['tile_h'], 0.01, 'tiles keep the display aspect');
        $this->assertLessThanOrEqual(4096, $odd['width']);

        $cams = HologramLayout::quiltCameras(48, 8, 40, 30);
        $this->assertCount(48, $cams);
        $this->assertEqualsWithDelta(-20.0, $cams[0]['angle'], 1e-6, 'view 0 is the leftmost camera');
        $this->assertEqualsWithDelta(20.0, $cams[47]['angle'], 1e-6);
        $this->assertEqualsWithDelta(-$cams[0]['tan_offset'], $cams[47]['tan_offset'], 1e-9, 'symmetric about the centre');
        $this->assertSame([0, 0], [$cams[0]['col'], $cams[0]['row']], 'view 0 sits bottom-left');
        $this->assertSame([1, 1], [$cams[9]['col'], $cams[9]['row']]);
        foreach ($cams as $c) {
            // Lens shift cancels the sideways move at the focal plane.
            $this->assertEqualsWithDelta(-$c['tan_offset'] / (2 * tan(deg2rad(15))), $c['shift_x'], 1e-6);
        }

        // ffmpeg tile fills top row first: feed the top row of views first.
        $this->assertSame([3, 4, 5, 0, 1, 2], HologramLayout::quiltFeedOrder(3, 2));
    }

    // ---------------------------------------------------------------- flow

    public function test_an_export_is_queued_never_rendered_in_the_request(): void
    {
        Queue::fake();
        config(['queue.default' => 'sync']);
        [$model] = $this->fixture(['attribution' => 'Photo: QA Museum 1859']);
        $this->signInAsAdmin();

        $this->get(route('ahg.3d.hologram.index', $model))->assertOk()->assertSee('Hologram export')->assertSee('QA Museum 1859');

        $this->post(route('ahg.3d.hologram.store', $model), $this->validInput(['export_type' => 'pyramid', 'add_credit' => '1']))
            ->assertRedirect(route('ahg.3d.hologram.index', $model));

        $row = DB::table('object_3d_hologram_export')->where('model_id', $model)->first();
        $this->assertSame('queued', $row->status);
        $this->assertSame('Photo: QA Museum 1859', $row->credit_line, 'the export carries the credit line');
        $opts = json_decode($row->options_json, true);
        $this->assertSame(720, $opts['resolution']);
        $this->assertTrue($opts['reflect']);
        $this->assertStringContainsString('QA Museum 1859', $opts['caption']);

        Queue::assertPushed(HologramRenderJob::class, fn ($job) => $job->exportId === (int) $row->id && $job->connection === 'database');
    }

    public function test_options_are_validated(): void
    {
        Queue::fake();
        [$model] = $this->fixture();
        $this->signInAsAdmin();
        $url = route('ahg.3d.hologram.store', $model);

        $this->post($url, $this->validInput(['export_type' => 'hologram_tv']))->assertSessionHasErrors('export_type');
        $this->post($url, $this->validInput(['duration' => 9999]))->assertSessionHasErrors('duration');
        $this->post($url, $this->validInput(['seconds_per_turn' => 1]))->assertSessionHasErrors('seconds_per_turn');
        $this->post($url, $this->validInput(['resolution' => '4096']))->assertSessionHasErrors('resolution');
        $this->post($url, $this->validInput(['lighting' => 'disco']))->assertSessionHasErrors('lighting');
        $this->post($url, $this->validInput(['caption' => str_repeat('x', 121)]))->assertSessionHasErrors('caption');
        $this->post($url, ['export_type' => 'quilt_image', 'lighting' => 'studio'])->assertSessionHasErrors('quilt_preset');
        $this->post($url, ['export_type' => 'quilt_image', 'lighting' => 'studio', 'quilt_preset' => 'portrait'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('object_3d_hologram_export')->where('model_id', $model)->count());
        Queue::assertPushed(HologramRenderJob::class, 1);
    }

    public function test_restricted_reproduction_rights_block_the_export(): void
    {
        Queue::fake();
        [$model, $io] = $this->fixture();
        DB::table('research_rights_policy')->insert([
            'target_type' => 'archival_description', 'target_id' => $io, 'policy_type' => 'prohibition',
            'action_type' => 'reproduce', 'created_at' => now(),
        ]);

        $this->signIn();
        $this->get(route('ahg.3d.hologram.index', $model))->assertForbidden();
        $this->post(route('ahg.3d.hologram.store', $model), $this->validInput())->assertForbidden();
        $this->assertSame(0, DB::table('object_3d_hologram_export')->where('model_id', $model)->count());
        $card = view('ahg-3d-model::hologram._export-card', ['objectId' => $io])->render();
        $this->assertStringContainsString('do not allow reproduction', $card);

        // An editor is held to the rights too; an administrator is not.
        $this->signIn(101);
        $this->get(route('ahg.3d.hologram.index', $model))->assertForbidden();
        $this->signInAsAdmin();
        $this->get(route('ahg.3d.hologram.index', $model))->assertOk();
        Queue::assertNothingPushed();
    }

    public function test_access_follows_the_record(): void
    {
        [$model] = $this->fixture();
        $this->get(route('ahg.3d.hologram.index', $model))->assertRedirect(route('login'));

        // A signed-in user may export a published, public model with no policy.
        $this->signIn();
        $this->get(route('ahg.3d.hologram.index', $model))->assertOk();

        [$draft] = $this->fixture([], false);
        $this->get(route('ahg.3d.hologram.index', $draft))->assertForbidden();
        [$hidden] = $this->fixture(['is_public' => 0]);
        $this->get(route('ahg.3d.hologram.index', $hidden))->assertForbidden();
        $this->get(route('ahg.3d.hologram.index', 99999999))->assertNotFound();
    }

    public function test_the_job_renders_into_heratio_storage_and_only_the_owner_downloads(): void
    {
        Queue::fake();
        $this->fakeRenderer();
        [$model] = $this->fixture();
        $owner = $this->signIn();
        $this->post(route('ahg.3d.hologram.store', $model), $this->validInput(['export_type' => 'led_fan']))->assertRedirect();
        $id = (int) DB::table('object_3d_hologram_export')->where('model_id', $model)->value('id');

        app()->call([new HologramRenderJob($id), 'handle']);
        $row = DB::table('object_3d_hologram_export')->find($id);
        $this->assertSame('done', $row->status, (string) $row->error_message);
        $this->assertStringStartsWith($this->tmp.'/store/hologram-exports/'.$model.'/'.$id.'/', $row->output_path);
        $this->assertStringNotContainsString('/mnt/nas/heratio/archive', $row->output_path);
        $this->assertFileExists($row->output_path);
        $this->assertDirectoryDoesNotExist(dirname($row->output_path).'/work', 'scratch frames are removed');
        $this->assertSame('led_fan', $this->renderer()->jobs[0]['type']);
        $this->assertSame($this->tmp.'/uploads/r/holo/cube.glb', $this->renderer()->jobs[0]['model_path']);

        $this->getJson(route('ahg.3d.hologram.status', $id))->assertOk()->assertJson(['status' => 'done', 'ready' => true]);
        $dl = $this->get(route('ahg.3d.hologram.download', $id))->assertOk();
        $this->assertSame('video/mp4', $dl->headers->get('Content-Type'));

        $this->signIn();
        $this->get(route('ahg.3d.hologram.download', $id))->assertNotFound();
        $this->post(route('ahg.3d.hologram.destroy', $id))->assertNotFound();

        $this->actingAs($owner);
        AclService::forgetUser();
        $this->post(route('ahg.3d.hologram.destroy', $id))->assertRedirect();
        $this->assertNull(DB::table('object_3d_hologram_export')->find($id));
        $this->assertFileDoesNotExist($row->output_path);
    }

    public function test_failures_are_recorded_and_unknown_displays_say_not_supported(): void
    {
        Queue::fake();
        $fake = $this->fakeRenderer(true);
        [$model] = $this->fixture();
        $this->signInAsAdmin();
        $this->post(route('ahg.3d.hologram.store', $model), $this->validInput())->assertRedirect();
        $id = (int) DB::table('object_3d_hologram_export')->where('model_id', $model)->value('id');
        app()->call([new HologramRenderJob($id), 'handle']);
        $row = DB::table('object_3d_hologram_export')->find($id);
        $this->assertSame('failed', $row->status);
        $this->assertStringContainsString('blender failed', $row->error_message);

        // A quilt preset removed from the Dropdown Manager: a clear note, no file.
        $this->post(route('ahg.3d.hologram.store', $model), ['export_type' => 'quilt_image', 'lighting' => 'studio', 'quilt_preset' => 'portrait'])->assertRedirect();
        $qid = (int) DB::table('object_3d_hologram_export')->where('model_id', $model)->max('id');
        DB::table('ahg_dropdown')->where('taxonomy', 'hologram_quilt_preset')->where('code', 'portrait')->update(['is_active' => 0]);
        $fake->fail = false;
        app()->call([new HologramRenderJob($qid), 'handle']);
        $q = DB::table('object_3d_hologram_export')->find($qid);
        $this->assertSame('failed', $q->status);
        $this->assertStringContainsString('not supported', $q->error_message);
        $this->assertNull($q->output_path);
    }

    public function test_one_user_cannot_flood_the_render_queue(): void
    {
        Queue::fake();
        [$model] = $this->fixture();
        $this->signIn();
        $url = route('ahg.3d.hologram.store', $model);
        $this->post($url, $this->validInput())->assertSessionHasNoErrors();
        $this->post($url, $this->validInput())->assertSessionHasNoErrors();
        $this->post($url, $this->validInput())->assertSessionHasErrors('export_type');
        Queue::assertPushed(HologramRenderJob::class, 2);
    }

    // ------------------------------------------------------------- helpers

    private function validInput(array $over = []): array
    {
        return array_merge([
            'export_type' => 'peppers_ghost', 'resolution' => '720', 'duration' => 20, 'seconds_per_turn' => 10,
            'lighting' => 'studio', 'elevation' => 10, 'caption' => '', 'reflect' => '1',
        ], $over);
    }

    /** @return array{0:int, 1:int} [model id, record id] */
    private function fixture(array $model = [], bool $published = true): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA hologram cube 1859']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-hologram-1859-'.$id]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);
        $mid = (int) DB::table('object_3d_model')->insertGetId(array_merge([
            'object_id' => $id, 'filename' => 'cube.glb', 'original_filename' => 'cube.glb',
            'file_path' => 'r/holo/cube.glb', 'format' => 'glb', 'is_public' => 1, 'created_at' => now(), 'updated_at' => now(),
        ], $model));

        return [$mid, $id];
    }

    private function signIn(?int $group = null): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'holo-'.$id, 'email' => uniqid('holo-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }
        AclService::forgetUser();
        $user = User::findOrFail($id);
        $this->actingAs($user);

        return $user;
    }

    private function fakeRenderer(bool $fail = false): HologramRenderer
    {
        $fake = new class extends HologramRenderer
        {
            public array $jobs = [];

            public bool $fail = false;

            public function render(array $job): array
            {
                $this->jobs[] = $job;
                if ($this->fail) {
                    throw new \RuntimeException('blender failed: test');
                }
                File::ensureDirectoryExists($job['work_dir']);
                $path = $job['output_base'].'.mp4';
                file_put_contents($path, str_repeat('0', 2048));

                return ['path' => $path, 'mime' => 'video/mp4', 'size' => 2048, 'properties' => ['fake' => true]];
            }
        };
        $fake->fail = $fail;
        $this->app->instance(HologramRenderer::class, $fake);

        return $fake;
    }

    private function renderer(): HologramRenderer
    {
        return $this->app->make(HologramRenderer::class);
    }
}
