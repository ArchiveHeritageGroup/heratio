<?php

/**
 * Exhibition tick list (docs/qa/tick-lists/04-ahg-exhibition.md), part two: the
 * exhibition space screens, live openings, reconstructions, digital twin builder
 * and building plan. Every save is read back the way the screen reads it.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExhibitionSpacesTickTest extends TestCase
{
    use DatabaseTransactions;

    private const FULL = [
        'name' => 'QA Tick Hall', 'space_type' => 'hall', 'building' => 'QA Main Building', 'floor' => 'QA Level 2',
        'capacity_value' => '120.50', 'capacity_unit' => 'square_meters', 'lighting_lux_target' => '55.00',
        'room_w' => '21.50', 'room_d' => '12.25', 'room_h' => '5.75', 'building_id' => 'qa-tick-bld', 'building_seq' => '7',
        'notes' => 'QA space note',
    ];

    private string $dir;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/exh-tick-'.uniqid();
        File::makeDirectory($this->dir.'/uploads', 0775, true);
        config(['heratio.storage_path' => $this->dir, 'heratio.uploads_path' => $this->dir.'/uploads']);
        Mail::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'exs-'.$id, 'email' => uniqid('exs-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->admin = User::findOrFail($id);
    }

    private function as()
    {
        return $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function space(array $over = []): object
    {
        $this->as()->post('/exhibition-space/add', $over + self::FULL)->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('ahg_exhibition_space')->orderByDesc('id')->first();
    }

    private function row(object $space): ?object
    {
        return DB::table('ahg_exhibition_space')->find($space->id);
    }

    private function io(string $title): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-tick-'.$id]);
        DB::table('status')->insert(['id' => DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return $id;
    }

    private function png(string $name = 'pic.png'): UploadedFile
    {
        // A real upload: its type is read from the content, not from the name.
        $path = $this->dir.'/up-'.uniqid();
        $im = imagecreatetruecolor(40, 30);
        imagepng($im, $path);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    /** The placement as the builder reads it back. */
    private function placed(string $slug, int $id): ?array
    {
        $rows = $this->as()->getJson("/exhibition-space/$slug/builder/placements")->assertOk()->json('placements');

        return collect($rows)->firstWhere('id', $id);
    }

    // ---- Space form, record, browse, delete ----

    public function test_space_add_saves_every_field_and_the_record_shows_it(): void
    {
        $space = $this->space();
        foreach (self::FULL as $f => $v) {
            $this->assertEquals($v, $space->{$f}, "$f not saved");
        }
        $page = $this->as()->get('/exhibition-space/'.$space->slug)->assertOk();
        foreach (['QA Tick Hall', 'Hall', 'QA Main Building', 'QA Level 2', '120.5', 'Square metres', '55', '21.5 x 12.25 x 5.75', 'qa-tick-bld', 'QA space note'] as $t) {
            $page->assertSee($t);
        }
        $this->assertMatchesRegularExpression('~Room order</small><br>7~', $page->getContent());
    }

    public function test_space_edit_reloads_keeps_changes_and_clears(): void
    {
        $space = $this->space();
        $form = $this->as()->get("/exhibition-space/{$space->slug}/edit")->assertOk();
        foreach (['QA Tick Hall', 'QA Main Building', 'QA Level 2', '120.50', '55.00', '21.50', '12.25', '5.75', 'qa-tick-bld'] as $v) {
            $form->assertSee('value="'.$v.'"', false);
        }
        $form->assertSee('>QA space note</textarea>', false)->assertSee('value="7"', false);
        $this->assertMatchesRegularExpression('~value="hall"\s+selected~', $form->getContent());
        $this->assertMatchesRegularExpression('~value="square_meters"\s+selected~', $form->getContent());

        // Changing one field keeps every other one.
        $this->as()->post("/exhibition-space/{$space->slug}/edit", ['name' => 'QA Renamed Hall'] + self::FULL)->assertSessionHasNoErrors();
        $row = $this->row($space);
        $this->assertSame('QA Renamed Hall', $row->name);
        foreach (array_diff_key(self::FULL, ['name' => 1]) as $f => $v) {
            $this->assertEquals($v, $row->{$f}, "$f lost on edit");
        }
        $new = ['space_type' => 'plinth', 'building' => 'B2', 'floor' => 'F2', 'capacity_value' => 3, 'capacity_unit' => 'plinths', 'lighting_lux_target' => 200,
            'room_w' => 8, 'room_d' => 9, 'room_h' => 3, 'building_id' => 'qa-two', 'building_seq' => '2', 'notes' => 'N2'];
        $this->as()->post("/exhibition-space/{$space->slug}/edit", $new + self::FULL)->assertSessionHasNoErrors();
        foreach ($new as $f => $v) {
            $this->assertEquals($v, $this->row($space)->{$f}, "$f not changed");
        }
        $empty = ['building', 'floor', 'capacity_value', 'lighting_lux_target', 'room_w', 'room_d', 'room_h', 'building_id', 'notes'];
        $this->as()->post("/exhibition-space/{$space->slug}/edit", array_fill_keys($empty, '') + ['building_seq' => ''] + self::FULL)->assertSessionHasNoErrors();
        foreach ($empty as $f) {
            $this->assertNull($this->row($space)->{$f}, "$f not cleared");
        }
        $this->assertSame(0, (int) $this->row($space)->building_seq);
        $this->as()->post("/exhibition-space/{$space->slug}/edit", ['lighting_lux_target' => 'bright'] + self::FULL)->assertSessionHasErrors('lighting_lux_target');
        $this->as()->post("/exhibition-space/{$space->slug}/edit", ['name' => ''] + self::FULL)->assertSessionHasErrors('name');
    }

    public function test_browse_search_applies_and_clears(): void
    {
        $this->space(['name' => 'QA Zebra Room', 'building' => 'QA Stripes']);
        $this->space(['name' => 'QA Lion Room', 'building' => 'QA Mane']);
        $this->as()->get('/exhibition-space/browse?subquery=Zebra')->assertOk()->assertSee('QA Zebra Room')->assertDontSee('QA Lion Room')->assertSee('value="Zebra"', false);
        $this->as()->get('/exhibition-space/browse?subquery=QA+Mane')->assertSee('QA Lion Room')->assertDontSee('QA Zebra Room');
        $this->as()->get('/exhibition-space/browse?subquery=QA')->assertSee('QA Lion Room')->assertSee('QA Zebra Room');
    }

    public function test_placement_form_saves_shows_and_removes_and_delete_is_blocked_until_then(): void
    {
        $space = $this->space();
        $io = $this->io('QA Placed Object');
        $this->as()->post("/exhibition-space/{$space->slug}/place", ['information_object_id' => $io, 'size_units_used' => '4.5', 'starts_at' => '2027-01-02', 'ends_at' => '2027-03-04', 'notes' => 'QA placement note'])->assertSessionHas('success');
        $p = DB::table('ahg_exhibition_placement')->where('exhibition_space_id', $space->id)->first();
        $this->assertEquals([$io, 4.5, '2027-01-02', '2027-03-04', 'QA placement note'], [$p->information_object_id, $p->size_units_used, $p->starts_at, $p->ends_at, $p->notes]);
        $this->as()->get('/exhibition-space/'.$space->slug)->assertSee('QA Placed Object')->assertSee('4.5')->assertSee('2027-01-02')->assertSee('2027-03-04')->assertSee('QA placement note');

        $this->as()->delete("/exhibition-space/{$space->slug}/delete")->assertSessionHas('error');
        $this->assertNotNull($this->row($space));
        $this->as()->post("/exhibition-space/placement/{$p->id}/remove")->assertSessionHas('success');
        $this->assertSame(0, DB::table('ahg_exhibition_placement')->where('id', $p->id)->count());

        $svc = app(ExhibitionSpaceService::class);
        $svc->addFurniture((int) $space->id, 'bench', 0.5, 0.5);
        $this->opening($space);
        $this->as()->get("/exhibition-space/{$space->slug}/delete")->assertOk()->assertSee('Its live openings (1)');
        $this->as()->delete("/exhibition-space/{$space->slug}/delete")->assertRedirect(route('exhibition-space.browse'));
        $this->assertNull($this->row($space));
        $this->assertSame(0, DB::table('ahg_exhibition_event')->where('exhibition_space_id', $space->id)->count());
        $this->assertSame(0, DB::table('ahg_exhibition_furniture')->where('exhibition_space_id', $space->id)->count());
    }

    // ---- Openings ----

    private function opening(object $space, array $over = []): object
    {
        $this->as()->post("/exhibition-space/{$space->slug}/openings", $over + ['title' => 'QA Opening Night', 'host_name' => 'QA Host', 'description' => 'QA opening text',
            'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'duration_minutes' => '75', 'capacity' => '12', 'price' => '', 'currency' => ''])->assertSessionHasNoErrors();

        return DB::table('ahg_exhibition_event')->orderByDesc('id')->first();
    }

    public function test_openings_schedule_status_tickets_and_delete(): void
    {
        $space = $this->space();
        $ev = $this->opening($space, ['price' => '25.50', 'currency' => 'usd']);
        $this->assertEquals(['QA Opening Night', 'QA Host', 'QA opening text', 75, 12, 25.5, 'USD', 'scheduled'], [$ev->title, $ev->host_name, $ev->description, $ev->duration_minutes, $ev->capacity, $ev->price, $ev->currency, $ev->status]);
        $list = fn () => $this->as()->get("/exhibition-space/{$space->slug}/openings")->assertOk();
        $list()->assertSee('QA Opening Night')->assertSee('QA Host')->assertSee('75 min')->assertSee('0 / 12')->assertSee('25.50')->assertSee('USD')->assertDontSee('heratio#');
        $this->get('/whats-on')->assertOk()->assertSee('QA Opening Night');

        $public = '/exhibition-space/opening/'.$ev->public_token;
        $this->get($public)->assertOk()->assertSee('QA opening text')->assertSee('QA Host');
        $this->as()->post($public.'/rsvp', ['name' => 'QA Guest', 'email' => 'qa-guest@example.test', 'party_size' => '3'])->assertSessionHasNoErrors()->assertSessionHas('ticket_pending', true);
        $r = DB::table('ahg_exhibition_event_rsvp')->where('event_id', $ev->id)->first();
        $this->assertEquals(['QA Guest', 'qa-guest@example.test', 3, 'pending'], [$r->name, $r->email, $r->party_size, $r->status]);
        $list()->assertSee('QA Guest')->assertSee('qa-guest@example.test')->assertSee('3 / 12')->assertSee('Payment pending');
        $this->as()->post("/exhibition-space/{$space->slug}/openings/{$ev->id}/rsvp/{$r->id}/mark-paid")->assertSessionHas('success');
        $this->assertSame('confirmed', DB::table('ahg_exhibition_event_rsvp')->where('id', $r->id)->value('status'));
        $list()->assertSee('Paid');
        $this->as()->post($public.'/rsvp', ['name' => 'Big', 'email' => 'big@example.test', 'party_size' => '10'])->assertSessionHasErrors('email');

        foreach (['live', 'ended', 'cancelled', 'scheduled'] as $s) {
            $this->as()->post("/exhibition-space/{$space->slug}/openings/{$ev->id}/status", ['status' => $s])->assertSessionHas('success');
            $this->assertSame($s, DB::table('ahg_exhibition_event')->where('id', $ev->id)->value('status'));
        }
        $this->as()->post("/exhibition-space/{$space->slug}/openings/{$ev->id}/delete")->assertSessionHas('success');
        $this->assertSame(0, DB::table('ahg_exhibition_event_rsvp')->where('event_id', $ev->id)->count() + DB::table('ahg_exhibition_event')->where('id', $ev->id)->count());

        $free = $this->opening($space, ['title' => 'QA Free Night']);
        $this->assertNull($free->price);
        $this->as()->post('/exhibition-space/opening/'.$free->public_token.'/rsvp', ['name' => 'F', 'email' => 'f@example.test', 'party_size' => '1'])->assertSessionHas('ticket');
        $this->assertSame('confirmed', DB::table('ahg_exhibition_event_rsvp')->where('event_id', $free->id)->value('status'));
    }

    // ---- Reconstructions ----

    public function test_reconstruction_link_stages_order_evidence_and_removal(): void
    {
        $space = $this->space();
        $io = $this->io('QA Lost Building');
        $m = '/exhibition-space/reconstructions/manage';
        $this->as()->post($m, ['information_object_id' => $io, 'exhibition_space_id' => $space->id, 'note' => 'QA recon note'])->assertSessionHas('success');
        $id = (int) DB::table('ahg_lost_place_reconstruction')->where('information_object_id', $io)->value('id');
        $this->as()->get($m)->assertOk()->assertSee('QA Lost Building')->assertSee('QA recon note');
        $this->as()->post($m, ['information_object_id' => 99999999, 'exhibition_space_id' => $space->id])->assertSessionHasErrors();
        $this->as()->post("/admin/reconstructions/$id/style", ['montage_style' => 'timelapse'])->assertSessionHas('success');
        $this->assertSame('timelapse', DB::table('ahg_lost_place_reconstruction')->where('id', $id)->value('montage_style'));

        $add = "/admin/reconstructions/$id/stages";
        $this->as()->post($add, ['caption' => 'QA first', 'body' => 'QA body one', 'date_display' => '1901', 'opacity' => '0.4', 'sort_order' => '5', 'image' => $this->png('evil.html')])->assertSessionHasNoErrors();
        $a = DB::table('ahg_reconstruction_stage')->where('reconstruction_id', $id)->first();
        $this->assertEquals(['QA first', 'QA body one', '1901', 0.4, 5], [$a->caption, $a->body, $a->date_display, $a->opacity, $a->sort_order]);
        $this->assertStringEndsWith('.png', $a->image_path);
        $this->assertFileExists($a->image_path);
        $this->get("/reconstructions/stage/{$a->id}/image")->assertOk();
        $this->as()->post($add, ['caption' => 'QA second', 'image_url' => '/uploads/qa/second.jpg'])->assertSessionHasNoErrors();
        $b = DB::table('ahg_reconstruction_stage')->where('reconstruction_id', $id)->where('caption', 'QA second')->first();
        $this->assertSame('/uploads/qa/second.jpg', $b->image_url);
        $this->as()->post($add, ['caption' => 'bad', 'image_url' => 'javascript:alert(1)'])->assertSessionHasErrors('image_url');
        $this->as()->post($add, ['caption' => 'bad', 'image_url' => '//other.example/x.jpg'])->assertSessionHasErrors('image_url');

        // The row editor posts every field of the row, with the stored image address.
        $this->as()->put("$add/{$b->id}", ['caption' => 'QA second edited', 'body' => 'QA body two', 'date_display' => '1931', 'opacity' => '0.75', 'sort_order' => '9', 'image_url' => $b->image_url])->assertSessionHasNoErrors();
        $b2 = DB::table('ahg_reconstruction_stage')->find($b->id);
        $this->assertEquals(['QA second edited', 'QA body two', '1931', 0.75, 9, '/uploads/qa/second.jpg'], [$b2->caption, $b2->body, $b2->date_display, $b2->opacity, $b2->sort_order, $b2->image_url]);
        $this->as()->put("$add/{$a->id}", ['caption' => '', 'body' => '', 'date_display' => '', 'opacity' => '1', 'sort_order' => '5']);
        $a2 = DB::table('ahg_reconstruction_stage')->find($a->id);
        $this->assertNull($a2->caption);
        $this->assertNull($a2->body);
        $this->assertNull($a2->date_display);
        $this->assertSame($a->image_path, $a2->image_path);
        $this->as()->get($m)->assertSee('value="QA second edited"', false)->assertSee('value="QA body two"', false)->assertSee('value="1931"', false)->assertSee('value="0.75"', false);

        $this->as()->post("$add/reorder", ['order' => [$b->id, $a->id]])->assertSessionHas('success');
        $this->assertSame([$b->id, $a->id], DB::table('ahg_reconstruction_stage')->where('reconstruction_id', $id)->orderBy('sort_order')->pluck('id')->all());

        $meta = ['date_estimate' => 'c. 1905', 'evidence_type' => 'survey_plan', 'confidence' => 'medium', 'source_credibility' => 'secondary', 'rationale' => 'QA why'];
        $this->as()->post("$add/{$a->id}/metadata", $meta)->assertSessionHas('success');
        $this->assertEquals($meta, array_intersect_key(json_decode(DB::table('ahg_reconstruction_stage')->where('id', $a->id)->value('metadata'), true), $meta));
        $page = $this->as()->get($m)->assertSee('value="c. 1905"', false)->assertSee('value="QA why"', false)->getContent();
        foreach (['survey_plan', 'medium', 'secondary'] as $v) {
            $this->assertMatchesRegularExpression('~value="'.$v.'"\s+selected~', $page);
        }
        $this->as()->post("$add/{$a->id}/metadata", array_fill_keys(array_keys($meta), ''));
        $this->assertNull(DB::table('ahg_reconstruction_stage')->where('id', $a->id)->value('metadata'));

        $this->get('/reconstructions')->assertOk()->assertSee('QA Lost Building');
        $this->get("/reconstructions/$id")->assertOk()->assertSee('QA second edited');
        $this->as()->delete("$add/{$b->id}")->assertSessionHas('success');
        $this->assertNull(DB::table('ahg_reconstruction_stage')->find($b->id));
        $this->as()->post("/exhibition-space/reconstructions/$id/delete")->assertSessionHas('success');
        $this->assertSame(0, DB::table('ahg_lost_place_reconstruction')->where('id', $id)->count() + DB::table('ahg_reconstruction_stage')->where('reconstruction_id', $id)->count());
        $this->assertFileDoesNotExist($a->image_path);
        $this->get('/reconstructions/demo-asset/01-ruin')->assertOk();
    }

    // ---- Builder ----

    public function test_builder_object_settings_save_and_reload(): void
    {
        $space = $this->space();
        $s = $space->slug;
        $u = "/exhibition-space/$s/builder";
        $id = (int) $this->as()->postJson("$u/place", ['information_object_id' => $this->io('QA Built Object'), 'pos_x' => 0.25, 'pos_y' => 0.5, 'size_units_used' => 1.5])->assertOk()->json('placement.id');
        $this->assertEquals([0.25, 0.5, 1.5, 'QA Built Object'], array_values(array_intersect_key(array_merge(['pos_x' => 0, 'pos_y' => 0, 'size_units_used' => 0, 'title' => 0], $this->placed($s, $id)), ['pos_x' => 1, 'pos_y' => 1, 'size_units_used' => 1, 'title' => 1])));
        $calls = [
            ['size', ['size_units_used' => 2.25], ['size_units_used' => 2.25]],
            ['tilt', ['tilt_x' => 90, 'tilt_z' => -15], ['tilt_x' => 90.0, 'tilt_z' => -15.0]],
            ['tilt', ['tilt_x' => null, 'tilt_z' => null], ['tilt_x' => null, 'tilt_z' => null]],
            ['spotlight', ['mode' => 2], ['spotlight' => 2]], ['spotlight', ['mode' => 0], ['spotlight' => 0]],
            ['display-case', ['on' => true], ['display_case' => 1]], ['display-case', ['on' => false], ['display_case' => 0]],
            ['on-floor', ['on' => true], ['on_floor' => 1]], ['on-floor', ['on' => false], ['on_floor' => 0]],
            ['on-surface', ['on' => true], ['on_surface' => 1]], ['on-surface', ['on' => false], ['on_surface' => 0]],   // #1793
            ['lay-flat', ['on' => true], ['lay_flat' => 1]], ['lay-flat', ['on' => false], ['lay_flat' => 0]],
            ['view-spot', ['view_x' => 0.3, 'view_y' => 0.8], ['view_x' => 0.3, 'view_y' => 0.8]],
            ['view-spot', ['view_x' => null, 'view_y' => null], ['view_x' => null, 'view_y' => null]],
            ['zorder', ['z' => 9], ['z_order' => 9]], ['wall', ['wall' => 'edge:2'], ['wall_or_zone' => 'edge:2']],
            ['wall-pos', ['u' => 0.4, 'v' => 0.6], ['wall_u' => 0.4, 'wall_v' => 0.6]],
        ];
        foreach ($calls as [$path, $body, $want]) {
            $this->as()->postJson("$u/$path", ['placement_id' => $id] + $body)->assertOk()->assertJson(['ok' => true]);
            $got = $this->placed($s, $id);
            foreach ($want as $k => $v) {
                $this->assertEquals($v, $got[$k], "$path: $k");
            }
        }
        $this->as()->postJson("$u/layout", ['positions' => [['id' => $id, 'pos_x' => 0.1, 'pos_y' => 0.9, 'rotation_deg' => 45, 'scale' => 1.5, 'z_order' => 3]]])->assertJson(['saved' => 1]);
        $got = $this->placed($s, $id);
        $this->assertEquals([0.1, 0.9, 45.0, 1.5, 3], [$got['pos_x'], $got['pos_y'], $got['rotation_deg'], $got['scale'], $got['z_order']]);
        $wall = (int) $this->as()->postJson("$u/wall-place", ['information_object_id' => $this->io('QA Hung Object'), 'wall' => 'north', 'u' => 0.5, 'v' => 0.5])->assertOk()->json('placement.id');
        $this->assertSame('north', $this->placed($s, $wall)['wall_or_zone']);

        // Another space cannot change this placement.
        $other = $this->space(['name' => 'QA Other', 'building_id' => 'qa-other']);
        $this->as()->postJson("/exhibition-space/{$other->slug}/builder/size", ['placement_id' => $id, 'size_units_used' => 99])->assertJson(['ok' => false]);
        $this->as()->postJson("/exhibition-space/{$other->slug}/builder/remove", ['placement_id' => $id])->assertNotFound();
        $this->as()->postJson("$u/walkthrough-path", ['order' => [$wall, $id]])->assertOk();
        $this->assertSame([$wall, $id], json_decode($this->row($space)->walkthrough_path_json, true));
        $this->as()->postJson("$u/remove", ['placement_id' => $id])->assertOk();
        $this->assertNull($this->placed($s, $id));
    }

    public function test_builder_items_stack_on_other_items(): void   // #1793
    {
        $space = $this->space();
        $s = $space->slug;
        $u = "/exhibition-space/$s/builder";
        $place = fn (string $t) => (int) $this->as()->postJson("$u/place", ['information_object_id' => $this->io($t), 'pos_x' => 0.5, 'pos_y' => 0.5])->assertOk()->json('placement.id');
        $table = $place('QA Table');
        $bowl = $place('QA Bowl');

        $this->as()->postJson("$u/stack", ['placement_id' => $bowl, 'base_id' => $table])->assertJson(['ok' => true]);
        $this->assertSame($table, $this->placed($s, $bowl)['on_placement_id']);
        $this->as()->postJson("$u/stack", ['placement_id' => $table, 'base_id' => $bowl])->assertJson(['ok' => false]);   // a loop
        $this->as()->postJson("$u/stack", ['placement_id' => $bowl, 'base_id' => $bowl])->assertJson(['ok' => false]);    // itself
        $other = $this->space(['name' => 'QA Other', 'building_id' => 'qa-other']);
        $this->as()->postJson("/exhibition-space/{$other->slug}/builder/stack", ['placement_id' => $bowl, 'base_id' => null])->assertJson(['ok' => false]);
        $this->assertSame($table, $this->placed($s, $bowl)['on_placement_id']);

        $this->as()->postJson("$u/stack", ['placement_id' => $bowl, 'base_id' => null])->assertJson(['ok' => true]);
        $this->assertNull($this->placed($s, $bowl)['on_placement_id']);

        $this->as()->postJson("$u/stack", ['placement_id' => $bowl, 'base_id' => $table])->assertJson(['ok' => true]);
        $this->as()->postJson("$u/remove", ['placement_id' => $table])->assertOk();
        $this->assertNull($this->placed($s, $bowl)['on_placement_id'], 'removing the table puts the bowl back on its own');
    }

    public function test_builder_item_sits_in_a_case_at_a_set_height(): void   // #1793
    {
        $space = $this->space();
        $s = $space->slug;
        $u = "/exhibition-space/$s/builder";
        $id = (int) $this->as()->postJson("$u/place", ['information_object_id' => $this->io('QA Book in case'), 'pos_x' => 0.5, 'pos_y' => 0.5])->assertOk()->json('placement.id');
        $walk = fn () => collect(app(ExhibitionSpaceService::class)->getWalkthroughStops((int) $space->id))->firstWhere('id', $id);

        // Untouched: NULL keeps the old behaviour (own pedestal or table).
        $this->assertNull($this->placed($s, $id)['surface_y']);
        $this->assertNull($walk()['surface_y']);

        $this->as()->postJson("$u/surface-y", ['placement_id' => $id, 'surface_y' => 0.925])->assertJson(['ok' => true]);
        $this->assertSame(0.925, $this->placed($s, $id)['surface_y']);
        $this->assertSame(0.925, $walk()['surface_y'], 'the walkthrough gets the height');
        $this->as()->get($u)->assertOk()->assertSee('id="surfaceY"', false);

        $this->as()->postJson("$u/surface-y", ['placement_id' => $id, 'surface_y' => 7])->assertStatus(422);
        $this->as()->postJson("$u/surface-y", ['placement_id' => $id, 'surface_y' => -1])->assertStatus(422);
        $other = $this->space(['name' => 'QA Other', 'building_id' => 'qa-other']);
        $this->as()->postJson("/exhibition-space/{$other->slug}/builder/surface-y", ['placement_id' => $id, 'surface_y' => 1])->assertJson(['ok' => false]);
        $this->assertSame(0.925, $this->placed($s, $id)['surface_y']);

        $this->as()->postJson("$u/surface-y", ['placement_id' => $id, 'surface_y' => null])->assertJson(['ok' => true]);
        $this->assertNull($walk()['surface_y'], 'cleared: back to the old behaviour');
    }

    public function test_builder_room_surfaces_save_and_clear(): void
    {
        $space = $this->space();
        $u = "/exhibition-space/{$space->slug}/builder";
        $stored = function (string $col) use ($space): string {
            $p = (string) $this->row($space)->{$col};
            $this->assertStringEndsWith('.png', $p, "$col keeps the type of the picture itself");
            $this->assertFileExists($this->dir.$p);

            return $p;
        };
        // The file name says html; the picture is a png and is stored as one.
        $this->as()->post("$u/floorplan", ['floorplan' => $this->png('plan.html'), 'floorplan_width_m' => '20', 'floorplan_height_m' => '10'])->assertSessionHasNoErrors();
        $stored('floorplan_image_path');
        $this->assertEquals([20, 10], [$this->row($space)->floorplan_width_m, $this->row($space)->floorplan_height_m]);
        $this->as()->post("$u/ceiling", ['ceiling' => $this->png('c.html')])->assertSessionHasNoErrors();
        $path = $stored('ceiling_image_path');
        $this->as()->get($u)->assertOk()->assertSee(basename($path));
        $this->as()->post("$u/ceiling-clear");
        $this->assertNull($this->row($space)->ceiling_image_path);
        $this->as()->post("$u/ceiling", ['ceiling' => UploadedFile::fake()->create('x.png', 5, 'text/plain')])->assertSessionHasErrors('ceiling');

        $this->as()->postJson("$u/walls", ['walls' => [['id' => 'wall-qa', 'x1' => 0.2, 'z1' => 0.2, 'x2' => 0.8, 'z2' => 0.2]]])->assertJson(['ok' => true, 'walls' => [['id' => 'wall-qa']]]);
        $post = fn (string $p, array $d) => $this->as()->post("$u/$p", $d, ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true]);
        $post('wall-image', ['wall_image' => $this->png('w.html'), 'all' => 1]);
        $stored('wall_image_path');
        $post('wall-image', ['wall_image' => $this->png(), 'edge' => '1']);
        $post('wall-image', ['wall_image' => $this->png(), 'edge' => 'wall-qa|b']);
        $this->assertSame(['1', 'wall-qa|b'], array_map('strval', array_keys(json_decode($this->row($space)->wall_images_json, true))));
        $post('wall-image-clear', ['edge' => '1']);
        $post('wall-image-clear', ['edge' => 'wall-qa|b']);
        $post('wall-image-clear', ['all' => 1]);
        $this->assertNull($this->row($space)->wall_images_json);
        $this->assertNull($this->row($space)->wall_image_path);
        $post('wall-color', ['color' => '#a1b2c3', 'all' => 1]);
        $post('wall-color', ['color' => '112233', 'edge' => '2']);
        $this->assertSame(['#a1b2c3', ['2' => '#112233']], [$this->row($space)->wall_color, json_decode($this->row($space)->wall_colors_json, true)]);
        $post('wall-color-clear', ['edge' => '2']);
        $post('wall-color-clear', ['all' => 1]);
        $this->assertNull($this->row($space)->wall_color);
        $this->assertNull($this->row($space)->wall_colors_json);
        $post('floor-image', ['floor_image' => $this->png('f.html')]);
        $stored('floor_image_path');
        $post('floor-image-clear', []);
        $this->assertNull($this->row($space)->floor_image_path);
        $post('floor-grout', ['on' => 1, 'tile_m' => '1.5', 'grout_mm' => '8']);
        $this->assertEquals([1, 1.5, 8], [$this->row($space)->floor_grout, $this->row($space)->floor_tile_m, $this->row($space)->floor_grout_mm]);
        $post('floor-grout', ['on' => 0]);
        $this->assertEquals(0, $this->row($space)->floor_grout);
        $post('scan-shell', ['scan_shell' => UploadedFile::fake()->create('room.glb', 10)]);
        $this->assertFileExists($this->dir.$this->row($space)->scan_shell_path);
        $this->as()->post("$u/scan-shell", ['scan_shell' => UploadedFile::fake()->create('room.exe', 10)], ['Accept' => 'application/json'])->assertStatus(422);
        $post('scan-meta', ['scale' => '2.5', 'embed_url' => 'https://example.test/tour']);
        $this->assertEquals([2.5, 'https://example.test/tour'], [$this->row($space)->scan_shell_scale, $this->row($space)->scan_embed_url]);
        $this->as()->get($u)->assertSee('https://example.test/tour');
        $post('scan-meta', ['scale' => '2.5', 'embed_url' => '']);
        $this->assertNull($this->row($space)->scan_embed_url);
        $post('scan-shell-clear', []);
        $this->assertNull($this->row($space)->scan_shell_path);
        $post('room-dims', ['room_w' => '30', 'room_d' => '22', 'room_h' => '6']);
        $this->assertEquals([30, 22, 6], [$this->row($space)->room_w, $this->row($space)->room_d, $this->row($space)->room_h]);
    }

    public function test_uploads_land_where_the_uploads_url_is_served(): void   // #1793 bug: storage_path/uploads doubled "uploads"
    {
        // A default install has storage_path == uploads_path, so the old storage_path."/uploads"
        // wrote to uploads/uploads/... while /uploads/ is served from uploads_path.
        config(['heratio.storage_path' => $this->dir.'/uploads', 'heratio.uploads_path' => $this->dir.'/uploads']);
        $space = $this->space();
        $u = "/exhibition-space/{$space->slug}/builder";
        $this->as()->post("$u/ceiling", ['ceiling' => $this->png()])->assertSessionHasNoErrors();
        $p = (string) $this->row($space)->ceiling_image_path;
        $this->assertStringStartsWith('/uploads/exhibition-ceilings/', $p);
        $this->assertFileExists($this->dir.$p, 'the file is where the /uploads/ URL points');
        $this->assertDirectoryDoesNotExist($this->dir.'/uploads/uploads');
        $asset = $this->as()->post("$u/furniture-asset-upload", ['asset' => UploadedFile::fake()->create('case.glb', 5), 'label' => 'QA Case'], ['Accept' => 'application/json'])->assertOk()->json('asset');
        $this->assertFileExists($this->dir.$asset['file_path']);
        $this->assertDirectoryDoesNotExist($this->dir.'/uploads/uploads');
    }

    public function test_builder_furniture_and_library(): void
    {
        $space = $this->space();
        $u = "/exhibition-space/{$space->slug}/builder";
        $svc = app(ExhibitionSpaceService::class);
        foreach (['bench', 'pedestal', 'case', 'table', 'chair', 'planter', 'pillar-round', 'railing'] as $kind) {
            $id = (int) $this->as()->postJson("$u/furniture-add", ['kind' => $kind, 'fx' => 0.5, 'fy' => 0.5])->assertJson(['ok' => true, 'item' => ['kind' => $kind]])->json('item.id');
        }
        $this->as()->postJson("$u/furniture-move", ['id' => $id, 'fx' => 0.2, 'fy' => 0.7, 'rot' => 30, 'scale' => 1.4, 'segments' => 4])->assertJson(['ok' => true]);
        $this->as()->postJson("$u/furniture-poles", ['id' => $id, 'poles' => [['x' => 0, 'z' => 0], ['x' => 1, 'z' => 0], ['x' => 1, 'z' => 1]]])->assertJson(['ok' => true]);
        $f = collect($svc->getFurniture((int) $space->id))->firstWhere('id', $id);
        $this->assertEquals([0.2, 0.7, 30.0, 1.4, 3], [$f['pos_x'], $f['pos_y'], $f['rotation_deg'], $f['scale'], count($f['poles'])]);
        $asset = $this->as()->post("$u/furniture-asset-upload", ['asset' => UploadedFile::fake()->create('Royal Chair.glb', 5), 'label' => 'QA Chair', 'description' => 'QA chair text'], ['Accept' => 'application/json'])->assertOk()->json('asset');
        $this->assertFileExists($this->dir.$asset['file_path']);
        $this->as()->get($u)->assertOk()->assertSee('QA Chair');
        $this->as()->postJson("$u/furniture-add", ['asset_id' => $asset['id']])->assertJson(['item' => ['kind' => 'asset', 'label' => 'QA Chair']]);
        $this->as()->postJson("$u/furniture-asset-delete", ['id' => $asset['id']])->assertJson(['ok' => true]);
        $this->assertNull($svc->getFurnitureAsset((int) $asset['id']));
        $this->as()->postJson("$u/furniture-remove", ['id' => $id])->assertJson(['ok' => true]);
        $this->assertNull(collect($svc->getFurniture((int) $space->id))->firstWhere('id', $id));
    }

    public function test_guided_tours_save_reload_and_audio(): void
    {
        $space = $this->space();
        $io = $this->io('QA Tour Object');
        $u = '/exhibition-space/'.$space->slug;
        $audio = $this->as()->post("$u/tour-audio", ['audio' => UploadedFile::fake()->create('voice.mp3', 5)], ['Accept' => 'application/json'])->assertOk()->json('path');
        $this->assertFileExists($this->dir.$audio);
        $this->as()->postJson("$u/guided-tour", ['tours' => [['name' => 'QA Tour', 'stops' => [['io_id' => $io, 'narration' => 'QA narration', 'dwell' => 12, 'audio' => $audio]]]]])->assertOk();
        $t = app(ExhibitionSpaceService::class)->getGuidedTour($this->row($space));
        $this->assertEquals(['QA Tour', $io, 'QA narration', 12, $audio], [$t[0]['name'], $t[0]['stops'][0]['io_id'], $t[0]['stops'][0]['narration'], $t[0]['stops'][0]['dwell'], $t[0]['stops'][0]['audio']]);
        $this->as()->get("$u/builder")->assertSee('QA narration');
        $this->as()->postJson("$u/guided-tour", ['tours' => []])->assertOk();
        $this->assertSame([], app(ExhibitionSpaceService::class)->getGuidedTour($this->row($space)));
    }

    // ---- Building plan ----

    public function test_building_plan_saves_every_control(): void
    {
        $space = $this->space();
        $u = "/exhibition-space/{$space->slug}/plan";
        $ok = fn (string $p, array $d) => $this->as()->postJson("$u/$p", $d)->assertOk()->assertJson(['ok' => true]);
        $room = (int) $ok('add-room', ['name' => 'QA Annex'])->json('room.id');
        $plan = fn (int $id) => collect(app(ExhibitionSpaceService::class)->getBuildingPlan($this->row($space))['rooms'])->firstWhere('id', $id);
        $this->assertSame('QA Annex', $plan($room)['name']);
        $ok('save', ['room_id' => $room, 'x' => 3, 'y' => 4, 'w' => 11, 'd' => 9, 'rot' => 90]);
        $ok('doors', ['room_id' => $room, 'doors' => [['wall' => 'north', 'pos' => 0.3, 'width' => 2, 'type' => 'glass'], ['edge' => 2, 'pos' => 0.5, 'width' => 1.5, 'type' => 'double']]]);
        $ok('windows', ['room_id' => $room, 'windows' => [['edge' => 1, 'pos' => 0.4, 'width' => 2, 'sill' => 1, 'height' => 1.5]]]);
        $ok('room-floor', ['room_id' => $room, 'floor' => 1]);
        $ok('room-lock', ['room_id' => $room, 'locked' => true]);
        $ok('group', ['groups' => [['room_id' => $room, 'group' => 'qa-suite'], ['room_id' => $space->id, 'group' => 'qa-suite']]]);
        $r = $plan($room);
        $this->assertEquals([3, 4, 11, 9, 90, 1, true, 'qa-suite'], [$r['bld_x'], $r['bld_y'], $r['w'], $r['d'], $r['rot'], $r['floor'], $r['locked'], $r['group']]);
        $this->assertSame(['glass', 'double'], array_column($r['doors'], 'type'));
        $this->assertEquals(['edge' => 1, 'pos' => 0.4, 'width' => 2.0, 'sill' => 1.0, 'height' => 1.5], $r['windows'][0]);
        $ok('shape', ['room_id' => $room, 'points' => [['x' => 0, 'z' => 0], ['x' => 1, 'z' => 0], ['x' => 0.5, 'z' => 1]]]);
        $this->assertCount(3, $plan($room)['shape']);
        $ok('shape', ['room_id' => $room, 'points' => null]);
        $this->assertNull($plan($room)['shape']);
        $ok('room-lock', ['room_id' => $room, 'locked' => false]);
        $ok('group', ['groups' => [['room_id' => $room, 'group' => null]]]);
        $this->assertFalse($plan($room)['locked']);
        $this->assertNull($plan($room)['group']);

        $ok('stairs', ['stairs' => [['x' => 1, 'z' => 2, 'from_floor' => 0, 'to_floor' => 1, 'from_room' => $space->id, 'to_room' => $room, 'width' => 2, 'length' => 4, 'length2' => 5, 'rot' => 90, 'hand' => 'left', 'kind' => 'elbow']]]);
        $st = app(ExhibitionSpaceService::class)->getStairs($this->row($space))[0];
        $this->assertEquals([1, 2, $room, 2, 4, 5, 90, 'left', 'elbow'], [$st['x'], $st['z'], $st['to_room'], $st['width'], $st['length'], $st['length2'], $st['rot'], $st['hand'], $st['kind']]);
        $ok('stairs', ['stairs' => []]);
        $this->assertSame([], app(ExhibitionSpaceService::class)->getStairs($this->row($space)));

        $corr = (int) $ok('corridor-add', ['information_object_id' => $this->io('QA Corridor Object'), 'x' => 0.2, 'y' => 0.3])->json('placement.id');
        $ok('corridor-move', ['placement_id' => $corr, 'x' => 0.6, 'y' => 0.7]);
        $c = collect(app(ExhibitionSpaceService::class)->getBuildingCorridorObjects($this->row($space)))->firstWhere('id', $corr);
        $this->assertNotNull($c);
        $this->assertEquals([0.6, 0.7], array_map("floatval", array_values((array) DB::table("ahg_exhibition_placement")->where("id", $corr)->first(["pos_x", "pos_y"]))));
        $ok('corridor-remove', ['placement_id' => $corr]);

        $this->as()->post("$u/image", ['plan_image' => $this->png('blueprint.html')])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.png', $this->row($space)->building_plan_image);
        $this->assertFileExists($this->dir.$this->row($space)->building_plan_image);
        $ok('image-rect', ['x' => 1, 'y' => 2, 'w' => 33, 'h' => 44]);
        $this->assertEquals([1, 2, 33, 44], [$this->row($space)->building_plan_x, $this->row($space)->building_plan_y, $this->row($space)->building_plan_w, $this->row($space)->building_plan_h]);
        $this->as()->get($u)->assertOk()->assertSee(basename($this->row($space)->building_plan_image));
        $this->as()->post("$u/image-clear");
        $this->assertNull($this->row($space)->building_plan_image);

        $this->as()->postJson("$u/delete-room", ['room_id' => $space->id])->assertJson(['ok' => false]);
        app(ExhibitionSpaceService::class)->addFurniture($room, 'bench', 0.5, 0.5);
        $ok('delete-room', ['room_id' => $room]);
        $this->assertNull($plan($room));
        $this->assertSame(0, DB::table('ahg_exhibition_furniture')->where('exhibition_space_id', $room)->count());
        // A room of another building is refused.
        $other = $this->space(['name' => 'QA Far', 'building_id' => 'qa-far']);
        $this->as()->postJson("$u/doors", ['room_id' => $other->id, 'doors' => []])->assertForbidden();
    }

    // ---- Visitor pages, exports, readings ----

    public function test_exports_lookups_and_visitor_pages_return_the_placed_objects(): void
    {
        $space = $this->space();
        $u = '/exhibition-space/'.$space->slug;
        $io = $this->io('QA Shown Object');
        $this->as()->postJson("$u/builder/place", ['information_object_id' => $io, 'pos_x' => 0.5, 'pos_y' => 0.5])->assertOk();
        foreach (['accessible-tour', 'catalogue', 'companion', 'wayfinding'] as $p) {
            $this->as()->get("$u/$p")->assertOk()->assertSee('QA Shown Object')->assertSee('qa-tick-'.$io);
        }
        foreach (['manifest.json', 'scene.json', 'exhibition.jsonld'] as $p) {
            $json = $this->as()->get("$u/$p")->assertOk()->getContent();
            $this->assertNotNull(json_decode($json), $p);
            // The IIIF manifest lists only objects that have a picture; this one has none.
            $this->assertStringContainsString($p === 'manifest.json' ? 'QA Tick Hall' : 'QA Shown Object', $json, $p);
        }
        $this->as()->getJson("$u/room-questions")->assertOk();
        $this->as()->getJson("$u/recommend?io=$io")->assertOk();
        $this->as()->postJson("$u/readings", ['readings' => [['metric' => 'lux', 'value' => 88]]])->assertJson(['ok' => true, 'recorded' => 1]);
        $this->assertGreaterThan(0, $this->as()->postJson("$u/readings/simulate")->assertOk()->json('recorded'));
        $this->as()->get("$u/analytics")->assertOk();
        $this->as()->get("$u/forecast")->assertOk()->assertSee('QA Tick Hall');
        $old = $this->row($space)->sensor_token;
        $new = $this->as()->postJson("$u/sensor/regenerate")->assertOk()->json('token');
        $this->assertNotSame($old, $new);
        $this->assertSame($new, $this->row($space)->sensor_token);
    }

    public function test_wall_codes_are_shown_as_names(): void
    {
        $service = app(\AhgExhibition\Services\ExhibitionSpaceService::class);
        $this->assertSame('Wall 1', $service->zoneLabel('edge:0'));
        $this->assertSame('Wall 4', $service->zoneLabel('edge:3'));
        $this->assertSame('Interior wall', $service->zoneLabel('wall-1797231336889|b'));
        $this->assertSame('North wall', $service->zoneLabel('north'));
        $this->assertSame('Floor', $service->zoneLabel(null));
        $this->assertSame('Plinth A', $service->zoneLabel('plinth-a'));
    }

    public function test_publish_to_ric_links_each_object_once(): void
    {
        $space = $this->space();
        $io = $this->io('QA RiC Object');
        $this->as()->post('/exhibition-space/'.$space->slug.'/place', ['information_object_id' => $io, 'size_units_used' => 1])->assertRedirect();
        $this->as()->post('/exhibition-space/'.$space->slug.'/sync-ric')->assertRedirect()->assertSessionMissing('error')->assertSessionHas('success');
        $activity = (int) $this->row($space)->ric_activity_id;
        $this->assertGreaterThan(0, $activity);
        $links = fn () => DB::table('relation')->where('subject_id', $activity)->where('object_id', $io)->count();
        $this->assertSame(1, $links());
        $this->as()->post('/exhibition-space/'.$space->slug.'/sync-ric')->assertRedirect()->assertSessionHas('success');
        $this->assertSame($activity, (int) $this->row($space)->ric_activity_id, 'publishing again reuses the activity');
        $this->assertSame(1, $links(), 'publishing again does not link twice');
    }

    public function test_exhibition_objects_page_prints_a_qr_label_per_object(): void
    {
        $io = $this->io('QA Label Object');
        $this->as()->post('/exhibition/add', ['title' => 'QA Label Show', 'exhibition_type' => 'temporary', 'status' => 'concept'])->assertRedirect();
        $ex = (int) DB::table('exhibition')->max('id');
        $this->as()->post("/exhibition/$ex/objects", ['information_object_id' => $io])->assertRedirect();
        $this->as()->get("/exhibition/$ex/objects")->assertOk()->assertSee('name="slugs[]" value="qa-tick-'.$io.'"', false)->assertSee('name="show_qr" value="1"', false);
        $plain = $this->as()->post('/label/batch-print', ['slugs' => ['qa-tick-'.$io], 'show_qr' => 0])->assertOk()->getContent();
        $qr = $this->as()->post('/label/batch-print', ['slugs' => ['qa-tick-'.$io], 'show_qr' => 1])->assertOk()->assertSee('QA Label Object')->getContent();
        $this->assertGreaterThan(substr_count($plain, '<svg') + substr_count($plain, 'data:image'), substr_count($qr, '<svg') + substr_count($qr, 'data:image'), 'the QR code is on the label');
    }
}
