<?php

/**
 * BarcodeLabelScanTest - labels carry server-drawn barcodes that the Scan page
 * reads back; a scan confirms a location or moves an artwork or box.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgLabel\Services\BarcodeService;
use AhgStorageManage\Services\StorageLocationService;
use AhgStorageManage\Services\StorageMovementService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarcodeLabelScanTest extends TestCase
{
    use DatabaseTransactions;

    private StorageMovementService $movements;

    private StorageLocationService $locations;

    private string $u;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('ahg_storage_movement') || ! Schema::hasTable('label_template')) {
            $this->markTestSkipped('storage or label tables not installed.');
        }

        $this->movements = new StorageMovementService;
        $this->locations = new StorageLocationService;
        $this->u = strtoupper(substr(md5(uniqid('', true)), 0, 8));
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'scan-admin-'.$id, 'email' => uniqid('scan-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** An artwork record: object, information_object, title, slug, museum metadata. */
    private function artwork(string $title, ?string $identifier): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => $identifier, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = 'zz-art-'.strtolower($this->u).'-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        DB::table('museum_metadata')->insert(['object_id' => $id, 'current_location' => 'Somewhere old']);

        return [$id, $slug];
    }

    private function box(string $name, ?int $recordId = null, array $extended = []): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitPhysicalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('physical_object')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('physical_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-box-'.strtolower($this->u).'-'.$id]);
        if ($extended !== []) {
            DB::table('physical_object_extended')->insert(['physical_object_id' => $id] + $extended);
        }
        if ($recordId !== null) {
            $rel = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $id, 'object_id' => $recordId, 'type_id' => TermId::RELATION_HAS_PHYSICAL_OBJECT, 'source_culture' => 'en']);
        }

        return $id;
    }

    private function location(string $name, string $type = 'shelf', ?int $parent = null): int
    {
        return $this->locations->create(['name' => $name.' '.$this->u, 'location_type' => $type, 'parent_id' => $parent]);
    }

    private function assertNoExternalImages(string $html): void
    {
        $this->assertStringNotContainsString('barcodeapi.org', $html);
        // Images on the page may come from this site (theme assets), never elsewhere.
        preg_match_all('#<img[^>]+src="(https?://[^"/]+)#i', $html, $m);
        $own = rtrim(url('/'), '/');
        foreach ($m[1] as $origin) {
            $this->assertSame($own, $origin, 'a label image is fetched from another site');
        }
    }

    // ---------- Drawing ----------------------------------------------------

    public function test_code128_is_drawn_locally_and_refuses_what_it_cannot_encode(): void
    {
        $svg = BarcodeService::code128Svg('GAL-2026-001');
        $this->assertStringStartsWith('<svg', $svg);
        // start + 12 data + check + stop symbols: 3 bars each, 4 for the stop.
        $this->assertSame(14 * 3 + 4, substr_count($svg, '<rect'));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', BarcodeService::code128DataUri('LOC-7'));
        $this->assertNull(BarcodeService::code128Svg("caf\u{e9}"));
    }

    // ---------- Labels -----------------------------------------------------

    public function test_artwork_label_has_a_server_drawn_barcode_and_no_external_url(): void
    {
        [$id, $slug] = $this->artwork('Label Artwork', 'GAL-'.$this->u);

        $html = $this->actingAs($this->admin())->get('/label/'.$slug)->assertOk()->getContent();

        $this->assertNoExternalImages($html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('GAL-'.$this->u, $html);
    }

    public function test_an_assigned_barcode_is_the_one_printed(): void
    {
        [$id, $slug] = $this->artwork('Assigned Artwork', 'GAL-'.$this->u);
        \AhgSpectrum\Services\SpectrumBarcodeService::assign($id, 'ASG-'.$this->u);
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get('/label/'.$slug)->assertOk();
        $page->assertSee('<option value="assigned" data-value="ASG-'.$this->u.'"', false);
        $this->assertMatchesRegularExpression('#<option value="assigned"[^>]*selected#', $page->getContent(), 'the assigned barcode is the default');
        $page->assertSee('<div class="small mt-1" id="barcodeText">ASG-'.$this->u.'</div>', false);

        $batch = $this->actingAs($admin)->post('/label/batch-print', ['slugs' => [$slug]])->assertOk();
        $this->assertNoExternalImages($batch->getContent());
        $batch->assertSee('ASG-'.$this->u)->assertSee('class="barcode-img" src="data:image/svg+xml;base64,', false);
    }

    public function test_template_settings_are_applied(): void
    {
        [$id, $slug] = $this->artwork('Template Artwork', 'GAL-'.$this->u);
        DB::table('label_template')->update(['is_default' => 0]);
        DB::table('label_template')->insert([
            'name' => 'ZZ scan template', 'is_default' => 1, 'show_title' => 0, 'show_identifier' => 1,
            'show_barcode' => 0, 'show_qr' => 1, 'qr_target' => 'identifier', 'barcode_source' => 'identifier',
        ]);
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get('/label/'.$slug)->assertOk();
        $html = $page->getContent();
        $this->assertMatchesRegularExpression('#id="showBarcode"\s+onchange#', $html, 'show_barcode=0 leaves the box unticked');
        $this->assertMatchesRegularExpression('#id="showIdentifier" checked#', $html);
        $this->assertMatchesRegularExpression('#id="barcodeSection" class="mb-2"\s+hidden#', $html);
        $qr = \AhgCore\Services\QrCodeService::dataUri('GAL-'.$this->u, 120);
        $this->assertStringContainsString($qr, $html, 'qr_target=identifier puts the code in the QR');

        $batch = $this->actingAs($admin)->post('/label/batch-print', ['slugs' => [$slug]])->assertOk();
        $html = $batch->getContent();
        $this->assertStringContainsString('GAL-'.$this->u, $html, 'show_identifier prints the identifier');
        $this->assertStringNotContainsString('Template Artwork</div>', $html, 'show_title=0 leaves the title off');
        $this->assertStringNotContainsString('class="barcode-img"', $html, 'show_barcode=0 leaves the barcode off');
    }

    public function test_box_and_location_labels_carry_their_codes(): void
    {
        $shelf = $this->location('ZZ Label Shelf');
        $plain = $this->box('ZZ Plain Box');
        $coded = $this->box('ZZ Coded Box', null, ['barcode' => 'BX'.$this->u]);
        $admin = $this->admin();

        $html = $this->actingAs($admin)->get('/admin/storage/containers/labels?ids[]='.$plain.'&ids[]='.$coded)->assertOk()->getContent();
        $this->assertNoExternalImages($html);
        $this->assertStringContainsString('BOX-'.$plain, $html);
        $this->assertStringContainsString('BX'.$this->u, $html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);

        $html = $this->actingAs($admin)->get('/admin/storage/location-labels?ids[]='.$shelf)->assertOk()->getContent();
        $this->assertNoExternalImages($html);
        $this->assertStringContainsString('LOC-'.$shelf, $html);

        // /label/{slug} for a box goes to the box label sheet rather than 404.
        $boxSlug = DB::table('slug')->where('object_id', $plain)->value('slug');
        $this->actingAs($admin)->get('/label/'.$boxSlug)->assertRedirect();
    }

    // ---------- Scanning ---------------------------------------------------

    public function test_scan_finds_by_assigned_barcode_and_by_identifier_and_shows_the_location(): void
    {
        [$id] = $this->artwork('Scan Lookup Artwork', 'GAL-'.$this->u);
        \AhgSpectrum\Services\SpectrumBarcodeService::assign($id, 'ASG-'.$this->u);
        $shelf = $this->location('ZZ Lookup Shelf');
        $this->movements->moveObject($this->box('ZZ Lookup Box', $id), $shelf);
        $admin = $this->admin();

        foreach (['ASG-'.$this->u, 'GAL-'.$this->u] as $code) {
            $res = $this->actingAs($admin)->post('/admin/storage/scan', ['code' => $code])->assertOk();
            $res->assertSee('name="subject" value="record:'.$id.'"', false)
                ->assertSee('Scan Lookup Artwork')->assertSee('ZZ Lookup Shelf '.$this->u);
        }

        $this->assertSame(['type' => 'location', 'id' => $shelf], BarcodeService::resolve('LOC-'.$shelf));
        $this->actingAs($admin)->post('/admin/storage/scan', ['code' => 'NOPE-'.$this->u])->assertOk()->assertSee('No artwork, object, box or location has the code');

        // The old address forwards to the scan page with the code.
        $this->actingAs($admin)->get('/admin/spectrum/barcode/scan?barcode=GAL-'.$this->u)
            ->assertRedirect(route('ahglabel.scan', ['code' => 'GAL-'.$this->u]));
    }

    public function test_scanning_the_location_it_is_at_records_a_location_confirmed_check(): void
    {
        [$id] = $this->artwork('Confirm Artwork', 'GAL-'.$this->u);
        $shelf = $this->location('ZZ Confirm Shelf');
        $box = $this->box('ZZ Confirm Box', $id);
        $this->movements->moveObject($box, $shelf);
        $before = DB::table('ahg_storage_movement')->where('subject_id', $box)->count();

        $res = $this->actingAs($this->admin())->post('/admin/storage/scan', [
            'code' => 'LOC-'.$shelf, 'subject' => 'record:'.$id, 'mode' => 'move',
        ])->assertOk();

        $res->assertSee('<strong>Location confirmed</strong>', false);
        $row = DB::table('ahg_storage_movement')->where('subject_type', 'physical_object')->where('subject_id', $box)->orderByDesc('id')->first();
        $this->assertSame($before + 1, DB::table('ahg_storage_movement')->where('subject_id', $box)->count());
        $this->assertSame($shelf, (int) $row->from_location_id);
        $this->assertSame($shelf, (int) $row->to_location_id);
        $this->assertStringContainsString('confirmed', strtolower((string) $row->note));
        $this->assertSame($shelf, $this->movements->currentLocationOf($box));
    }

    public function test_scanning_an_artwork_then_another_location_moves_it(): void
    {
        [$id] = $this->artwork('Move Artwork', 'GAL-'.$this->u);
        $from = $this->location('ZZ From Shelf');
        $to = $this->location('ZZ To Shelf');
        $box = $this->box('ZZ Move Box', $id);
        $this->movements->moveObject($box, $from);
        $admin = $this->admin();

        // Check-only mode reports the mismatch and changes nothing.
        $check = $this->actingAs($admin)->post('/admin/storage/scan', ['code' => 'LOC-'.$to, 'subject' => 'record:'.$id, 'mode' => 'check']);
        $check->assertSee('<strong>Not recorded here</strong>', false);
        $this->assertSame($from, $this->movements->currentLocationOf($box));

        // Scan the artwork, then the new shelf.
        $first = $this->actingAs($admin)->post('/admin/storage/scan', ['code' => 'GAL-'.$this->u]);
        $first->assertSee('name="subject" value="record:'.$id.'"', false);
        $res = $this->actingAs($admin)->post('/admin/storage/scan', ['code' => 'LOC-'.$to, 'subject' => 'record:'.$id, 'mode' => 'move']);

        $res->assertSee('<strong>Moved</strong>', false);
        $this->assertSame($to, $this->movements->currentLocationOf($box));
        $row = DB::table('ahg_storage_movement')->where('subject_type', 'physical_object')->where('subject_id', $box)->orderByDesc('id')->first();
        $this->assertSame($from, (int) $row->from_location_id);
        $this->assertSame($to, (int) $row->to_location_id);
        $this->assertSame('ZZ To Shelf '.$this->u, DB::table('museum_metadata')->where('object_id', $id)->value('current_location'));
    }

    public function test_a_location_scanned_first_checks_each_item_after_it_and_places_an_unboxed_artwork(): void
    {
        [$id] = $this->artwork('Unboxed Artwork', 'GAL-'.$this->u);
        $room = $this->location('ZZ Gallery Room', 'room');
        $admin = $this->admin();

        $res = $this->actingAs($admin)->post('/admin/storage/scan', ['code' => 'GAL-'.$this->u, 'subject' => 'location:'.$room, 'mode' => 'move']);

        $res->assertSee('<strong>Moved</strong>', false);
        $res->assertSee('name="subject" value="location:'.$room.'"', false);
        $boxes = BarcodeService::boxesFor($id);
        $this->assertCount(1, $boxes, 'an artwork with no box gets one of its own');
        $this->assertSame($room, $this->movements->currentLocationOf($boxes[0]));
    }

    // ---------- Storage form fixes (S1, S3) ---------------------------------

    public function test_climate_controlled_can_be_switched_off(): void
    {
        $box = $this->box('ZZ Climate Box', null, ['climate_controlled' => 1]);
        $slug = DB::table('slug')->where('object_id', $box)->value('slug');

        $this->actingAs($this->admin())->get('/physicalobject/'.$slug.'/edit')->assertOk()
            ->assertSee('<input type="hidden" name="climate_controlled" value="0">', false);
        $this->actingAs($this->admin())->post('/physicalobject/'.$slug.'/edit', ['name' => 'ZZ Climate Box', 'climate_controlled' => '0'])
            ->assertRedirect();

        $this->assertSame(0, (int) DB::table('physical_object_extended')->where('physical_object_id', $box)->value('climate_controlled'));
    }

    public function test_storage_location_capacity_units_come_from_the_seeded_list(): void
    {
        $units = $this->locations->options(StorageLocationService::UNIT_TAXONOMY);
        $this->assertNotEmpty($units, 'the capacity unit list must not be empty');
        $this->assertArrayHasKey('boxes', $units);

        $this->actingAs($this->admin())->get('/storagelocation/add')->assertOk()->assertSee('value="boxes"', false);
    }

    // ---------- Assigning a barcode from the label page -------------------

    public function test_a_barcode_can_be_assigned_from_a_form_reached_from_the_label_page(): void
    {
        [$id, $slug] = $this->artwork('Assign Form Artwork', 'GAL-'.$this->u);
        $admin = $this->admin();
        $form = route('ahgspectrum.barcode-assign.form', ['slug' => $slug]);

        $this->actingAs($admin)->get('/label/'.$slug)->assertOk()->assertSee('href="'.$form.'"', false);
        $this->actingAs($admin)->get($form)->assertOk()->assertSee('Assign Form Artwork')->assertSee('name="object_id" value="'.$id.'"', false);

        $this->actingAs($admin)->post('/admin/spectrum/barcode/assign', ['object_id' => $id, 'barcode' => ' STK-'.$this->u.' '])
            ->assertRedirect($form);
        $this->assertSame($id, (int) DB::table('spectrum_object_barcode')->where('barcode', 'STK-'.$this->u)->value('object_id'));

        // The label now prints it, and a scan finds the record by it.
        $this->actingAs($admin)->get('/label/'.$slug)->assertSee('id="barcodeText">STK-'.$this->u.'</div>', false);
        $this->assertSame(['type' => 'record', 'id' => $id], BarcodeService::resolve('STK-'.$this->u));

        // The same code on a second record is refused with a message, not a 500.
        [$other] = $this->artwork('Assign Form Other', 'GAL2-'.$this->u);
        $this->actingAs($admin)->from($form)->post('/admin/spectrum/barcode/assign', ['object_id' => $other, 'barcode' => 'STK-'.$this->u])
            ->assertRedirect($form)->assertSessionHasErrors('barcode');
        // A record that does not exist is a validation error, not a foreign-key 500.
        $this->actingAs($admin)->post('/admin/spectrum/barcode/assign', ['object_id' => 999999999, 'barcode' => 'X-'.$this->u])
            ->assertSessionHasErrors('object_id');
    }

    public function test_assigning_needs_update_permission(): void
    {
        [$id, $slug] = $this->artwork('Assign Denied Artwork', 'GAL-'.$this->u);
        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'reader-'.$uid, 'email' => uniqid('reader-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        $reader = User::findOrFail($uid);

        $this->get(route('ahgspectrum.barcode-assign.form', ['slug' => $slug]))->assertRedirect();
        $this->actingAs($reader)->get(route('ahgspectrum.barcode-assign.form', ['slug' => $slug]))->assertForbidden();
        $this->actingAs($reader)->post('/admin/spectrum/barcode/assign', ['object_id' => $id, 'barcode' => 'NO-'.$this->u])->assertForbidden();
        $this->assertFalse(DB::table('spectrum_object_barcode')->where('barcode', 'NO-'.$this->u)->exists());
    }
}
