<?php

/**
 * PublicDisclosureTest - exhibition pages show visitors only published records,
 * staff pages need edit rights, and the upload gate serves only folders meant
 * for the public.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Support\StatusRow;
use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicDisclosureTest extends TestCase
{
    use DatabaseTransactions;

    private object $space;

    private int $draft;

    private int $open;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $svc = new ExhibitionSpaceService;
        $this->space = $svc->getById($svc->create(['name' => 'Disclosure room '.uniqid()]));
        $this->draft = $this->record(159, 'Draftsecret letter');
        $this->open = $this->record(160, 'Openpublic letter');
        foreach ([$this->draft, $this->open] as $id) {
            DB::table('ahg_exhibition_placement')->insert(['information_object_id' => $id, 'exhibition_space_id' => $this->space->id, 'size_units_used' => 0]);
        }
        DB::table('ahg_exhibition_space')->where('id', $this->space->id)->update(['guided_tour_json' => json_encode([[
            'name' => 'Tour', 'stops' => [['io_id' => $this->draft, 'narration' => 'Draftsecret words'], ['io_id' => $this->open, 'narration' => 'fine']],
        ]])]);
        $this->space = $svc->getById((int) $this->space->id);
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(int $status, string $title): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => $title.' scope']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'disc-'.$id]);
        StatusRow::set($id, 158, $status);

        return $id;
    }

    private function staff(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'disc-'.$id, 'email' => uniqid('disc-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    /** Everything the public room pages and exports are built from, as one string. */
    private function everything(): string
    {
        $s = new ExhibitionSpaceService;
        $id = (int) $this->space->id;

        return json_encode([
            $s->getPlacements($id), $s->getPlacementsForBuilder($id), $s->getWalkthroughStops($id),
            $s->getWalkthroughBuilding($this->space), $s->accessibleTour($this->space), $s->buildingTourObjects($this->space),
            $s->roomGroundingObjects($this->space), $s->getGuidedTour($this->space), $s->sceneManifest($this->space),
            $s->iiifManifest($this->space), $s->exhibitionJsonLd($this->space), $s->getCatalogueEntries($id),
            $s->recommendations($this->space, $this->open),
        ]);
    }

    public function test_a_visitor_never_meets_a_draft_record_in_a_room(): void
    {
        $seen = $this->everything();

        $this->assertStringNotContainsString('Draftsecret', $seen);
        $this->assertStringContainsString('Openpublic', $seen);
    }

    public function test_a_corridor_object_follows_the_same_rule(): void
    {
        DB::table('ahg_exhibition_placement')->where('exhibition_space_id', $this->space->id)->update(['wall_or_zone' => 'corridor']);
        $seen = json_encode((new ExhibitionSpaceService)->getBuildingCorridorObjects($this->space));

        $this->assertStringNotContainsString('Draftsecret', $seen);
        $this->assertStringContainsString('Openpublic', $seen);
    }

    public function test_staff_still_see_every_placed_record(): void
    {
        $this->actingAs($this->staff());

        $this->assertStringContainsString('Draftsecret', $this->everything());
    }

    public function test_the_public_pages_do_not_show_a_draft(): void
    {
        foreach (['', '/walkthrough', '/accessible-tour', '/catalogue', '/wayfinding', '/companion'] as $page) {
            $this->get('/exhibition-space/'.$this->space->slug.$page)->assertDontSee('Draftsecret');
        }
    }

    public function test_the_guide_does_not_talk_about_a_draft(): void
    {
        // An answer cached for staff must not reach a visitor either.
        Cache::put('exh_ai_desc_v2_'.$this->draft, 'Draftsecret summary');

        $this->get('/exhibition-space/object/'.$this->draft.'/describe')->assertOk()->assertJson(['ok' => false])->assertDontSee('Draftsecret');
        $this->get('/exhibition-space/object/'.$this->draft.'/ask?q=what')->assertOk()->assertJson(['ok' => false]);
    }

    public function test_a_failed_visit_count_does_not_stop_the_presence_call(): void
    {
        $svc = new class extends ExhibitionSpaceService
        {
            public function recordVisitBeat(object $space, string $token, ?string $device, ?int $roomId, ?int $objectId = null): void
            {
                throw new \RuntimeException('no such column');
            }
        };

        $this->assertArrayHasKey('peers', $svc->presenceBeat($this->space, ['token' => 'tok-'.uniqid(), 'session_token' => 'tok-'.uniqid()]));
    }

    private function gate(string $path)
    {
        return $this->withHeaders(['X-Original-URI' => $path, 'X-Original-Path' => $path])->get(route('io.privacy.file-check'));
    }

    public function test_working_folders_are_never_served(): void
    {
        foreach (['versions/5/v1.0-a.jpg', 'versions/5/v1_142.jpg', 'dsar-exports/d.json', 'rm/email-capture/2026/a.eml', 'research-inbox/1/a.pdf',
            '.trash/a.jpg', 'r/1/.hidden/a.jpg', 'VERSIONS/5/a.jpg', 'backups/db.sql.gz'] as $f) {
            $this->gate('/uploads/'.$f)->assertForbidden();
        }
        $this->actingAs($this->staff());
        $this->gate('/uploads/versions/5/v1.0-a.jpg')->assertForbidden();
    }

    public function test_an_unknown_folder_is_for_staff_and_public_folders_stay_open(): void
    {
        $this->gate('/uploads/unlisted/L-1/agreement.pdf')->assertForbidden();
        $this->gate('/uploads/loans/L-1/agreement.pdf')->assertForbidden();
        $this->gate('/uploads/notes.sql')->assertForbidden();
        $this->gate('/uploads/research/notes/note_1.jpg')->assertForbidden();
        foreach (['logos/logo.png', 'exhibition-walls/a.jpg', '905228/a.jpg', 'footer.png'] as $f) {
            $this->gate('/uploads/'.$f)->assertNoContent();
        }
        config(['heratio.public_upload_folders' => ['Our-Banners']]);
        $this->gate('/uploads/our-banners/a.png')->assertNoContent();

        $this->actingAs($this->staff());
        $this->gate('/uploads/unlisted/L-1/agreement.pdf')->assertNoContent();
        // Loan documents are served only by the checked loan.document route (Dec 2026).
        $this->gate('/uploads/loans/L-1/agreement.pdf')->assertForbidden();
        $this->gate('/uploads/research/notes/note_1.jpg')->assertNoContent();
        $this->gate('/uploads/research/workspace/1/a.pdf')->assertForbidden();
    }

    public function test_the_image_server_is_told_the_same(): void
    {
        $this->get('/privacy/iiif-check?identifier=uploads_SL_versions_SL_5_SL_a.jpg')->assertJson(['allowed' => false]);
    }

    /** Both shipped web server files must run uploads past the gate. */
    public function test_the_shipped_web_server_files_gate_uploads(): void
    {
        foreach (['docker/nginx.conf', 'config/nginx/heratio.conf.template', 'config/nginx/heratio-uploads-gate.conf.snippet'] as $f) {
            $conf = file_get_contents(base_path($f));
            $this->assertMatchesRegularExpression('#location \^~ /uploads/ \{.{0,400}?auth_request /_heratio_upload_gate;#s', $conf, $f);
            $this->assertStringNotContainsString('auth_request off', $conf, $f);
        }
    }

    /** The lazy walkthrough builds its first rooms before the controls exist. */
    public function test_the_first_rooms_are_built_from_the_camera(): void
    {
        $js = file_get_contents(base_path('packages/ahg-exhibition/resources/views/exhibition-space/walkthrough.blade.php'));
        $body = substr($js, strpos($js, 'function buildNearShells()'), 400);

        $this->assertStringContainsString('camera.position', $body);
        $this->assertStringNotContainsString('p = controls.object.position', $body);
    }

    private function reader(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'read-'.$id, 'email' => uniqid('read-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private const STAFF_PAGES = ['/builder', '/plan', '/analytics', '/forecast', '/openings', '/edit', '/builder/placements'];

    public function test_a_visitor_is_sent_to_sign_in_for_staff_pages(): void
    {
        foreach (self::STAFF_PAGES as $page) {
            $this->get('/exhibition-space/'.$this->space->slug.$page)->assertRedirect(route('login'));
        }
    }

    public function test_a_signed_in_reader_without_edit_rights_is_refused(): void
    {
        $this->actingAs($this->reader());
        foreach (self::STAFF_PAGES as $page) {
            $this->get('/exhibition-space/'.$this->space->slug.$page)->assertForbidden();
        }
    }

    public function test_staff_open_the_staff_pages(): void
    {
        $this->actingAs($this->staff());
        foreach (['/analytics', '/forecast', '/openings'] as $page) {
            $this->get('/exhibition-space/'.$this->space->slug.$page)->assertOk();
        }
    }

    public function test_visitors_see_no_staff_buttons(): void
    {
        $html = $this->get('/exhibition-space/'.$this->space->slug)->assertOk()->getContent();
        foreach (['/builder', '/analytics', '/forecast', '/plan"', '/edit"', '/delete'] as $link) {
            $this->assertStringNotContainsString($this->space->slug.$link, $html);
        }
        $this->assertStringContainsString($this->space->slug.'/walkthrough', $html);
    }

    public function test_only_staff_delete_a_wall_note(): void
    {
        $building = $this->space->building_id ?: $this->space->slug;
        $id = DB::table('ahg_exhibition_annotation')->insertGetId(['building_id' => $building, 'text' => 'hello', 'pos_x' => 0, 'pos_y' => 1.6, 'pos_z' => 0, 'created_at' => now()]);
        $url = '/exhibition-space/'.$this->space->slug.'/annotation/'.$id.'/delete';

        $this->post($url)->assertRedirect(route('login'));
        $this->actingAs($this->reader())->post($url)->assertForbidden();
        $this->assertTrue(DB::table('ahg_exhibition_annotation')->where('id', $id)->exists());

        $this->actingAs($this->staff())->post($url)->assertOk();
        $this->assertFalse(DB::table('ahg_exhibition_annotation')->where('id', $id)->exists());
    }

    public function test_public_ai_and_note_calls_are_rate_limited(): void
    {
        foreach (['exhibition-space.describe', 'exhibition-space.ask', 'exhibition-space.ask-room', 'exhibition-space.converse', 'exhibition-space.tts', 'exhibition-space.annotation', 'exhibition-space.sensor.ingest'] as $name) {
            $mw = implode(' ', app('router')->getRoutes()->getByName($name)->gatherMiddleware());
            $this->assertStringContainsString('throttle:', $mw, $name);
        }
    }
}
