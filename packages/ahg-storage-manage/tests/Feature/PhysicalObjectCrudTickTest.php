<?php

/**
 * Physical storage (container) screens, one control at a time: the QA tick list
 * docs/qa/tick-lists/07-ahg-storage-manage.md, screens S1 to S8.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgStorageManage\Services\StorageLocationService;
use AhgStorageManage\Services\StorageMovementService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhysicalObjectCrudTickTest extends TestCase
{
    use DatabaseTransactions;

    /** Every field of the add/edit form with a value to save. */
    private const TEXT = [
        'location' => 'QA legacy shelf note',
        'building' => 'QA Building', 'floor' => 'QA Floor 2', 'room' => 'QA Room 7',
        'aisle' => 'QA Aisle C', 'bay' => 'QA Bay 4', 'rack' => 'QA Rack 9', 'shelf' => 'QA Shelf 3',
        'position' => 'QA Pos 12', 'barcode' => 'QA-BC-0001', 'reference_code' => 'QA-REF-77',
        'access_restrictions' => 'QA staff only', 'notes' => 'QA box notes',
    ];

    private const NUMBERS = [
        'width' => '31.50', 'height' => '24.25', 'depth' => '10.75',
        'total_capacity' => '40', 'used_capacity' => '12',
        'total_linear_metres' => '8.50', 'used_linear_metres' => '2.25',
        'temperature_min' => '16.00', 'temperature_max' => '20.00',
        'humidity_min' => '40.00', 'humidity_max' => '55.00',
    ];

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'potick-'.$id, 'email' => uniqid('potick-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u)
    {
        return $this->actingAs($u)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function typeId(int $nth = 0): int
    {
        return (int) DB::table('term')->where('taxonomy_id', 48)->orderBy('id')->skip($nth)->value('id');
    }

    private function code(string $taxonomy, int $nth = 0): string
    {
        return (string) DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)
            ->orderBy('sort_order')->skip($nth)->value('code');
    }

    private function full(string $name): array
    {
        return ['name' => $name, 'type_id' => $this->typeId(),
            'capacity_unit' => $this->code('storage_capacity_unit'),
            'status' => $this->code('storage_status', 2),
            'security_level' => $this->code('storage_security_level', 1),
            'climate_controlled' => '1',
        ] + self::TEXT + self::NUMBERS;
    }

    private function create(User $u, array $data): array
    {
        $this->as($u)->post('/physicalobject/add', $data)->assertRedirect()->assertSessionHas('success');
        $id = (int) DB::table('physical_object_i18n')->where('name', $data['name'])->value('id');
        $this->assertGreaterThan(0, $id, 'box not created');

        return [$id, DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    private function stored(int $id): array
    {
        $ext = (array) DB::table('physical_object_extended')->where('physical_object_id', $id)->first();
        $i18n = DB::table('physical_object_i18n')->where('id', $id)->first();

        return $ext + ['name' => $i18n->name, 'location' => $i18n->location,
            'type_id' => DB::table('physical_object')->where('id', $id)->value('type_id')];
    }

    /** The edit form as a browser would post it back: every stored value. */
    private function formFrom(int $id): array
    {
        $s = $this->stored($id);
        $out = [];
        foreach (array_keys($this->full('x')) as $f) {
            $out[$f] = $s[$f] === null ? '' : (string) $s[$f];
        }
        if (empty($s['climate_controlled'])) {
            $out['climate_controlled'] = '0';
        }

        return $out;
    }

    private function record(string $title): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'oai_local_identifier' => $id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = 'qa-po-record-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    public function test_create_saves_every_field_and_the_record_page_shows_them(): void
    {
        $u = $this->admin();
        $data = $this->full('QA tick box create');
        [$id, $slug] = $this->create($u, $data);

        $s = $this->stored($id);
        foreach (self::TEXT as $f => $v) {
            $this->assertSame($v, $s[$f], "C $f");
        }
        foreach (self::NUMBERS as $f => $v) {
            $this->assertEquals((float) $v, (float) $s[$f], "C $f");
        }
        $this->assertSame($data['type_id'], (int) $s['type_id']);
        foreach (['capacity_unit', 'status', 'security_level'] as $f) {
            $this->assertSame($data[$f], $s[$f], "C $f");
        }
        $this->assertSame(1, (int) $s['climate_controlled']);

        $page = $this->as($u)->get("/physicalobject/{$slug}")->assertOk();
        $page->assertSee('QA tick box create');
        foreach (self::TEXT as $f => $v) {
            $page->assertSee($v, false);
        }
        $page->assertSee('31.50 cm')->assertSee('24.25 cm')->assertSee('10.75 cm')
            ->assertSee('16.00°C - 20.00°C', false)->assertSee('40.00% - 55.00%', false)
            ->assertSee('8.50')->assertSee('2.25')->assertSee('Climate Controlled');
        $termName = DB::table('term_i18n')->where('id', $data['type_id'])->where('culture', 'en')->value('name');
        $page->assertSee($termName);
        foreach (['capacity_unit' => 'storage_capacity_unit', 'status' => 'storage_status', 'security_level' => 'storage_security_level'] as $f => $tax) {
            $page->assertSee(DB::table('ahg_dropdown')->where('taxonomy', $tax)->where('code', $data[$f])->value('label'));
        }
    }

    /** Fails on the old page: it printed the stored codes and hid the card for these fields. */
    public function test_record_page_shows_dropdown_labels_and_the_climate_card_for_any_climate_field(): void
    {
        $u = $this->admin();
        [, $slug] = $this->create($u, ['name' => 'QA tick box labels', 'status' => 'maintenance', 'humidity_max' => '61', 'access_restrictions' => 'QA keyholders']);
        $this->as($u)->get("/physicalobject/{$slug}")->assertOk()
            ->assertSee('Under Maintenance')
            ->assertSee('Environmental &amp; Security', false)
            ->assertSee('61.00%')
            ->assertSee('QA keyholders');

        [, $slug2] = $this->create($u, ['name' => 'QA tick box temp max', 'temperature_max' => '19']);
        $this->as($u)->get("/physicalobject/{$slug2}")->assertOk()->assertSee('?°C - 19.00°C', false);
    }

    public function test_edit_form_reloads_every_value_and_a_changed_value_saves(): void
    {
        $u = $this->admin();
        $data = $this->full('QA tick box edit');
        [$id, $slug] = $this->create($u, $data);

        $form = $this->as($u)->get("/physicalobject/{$slug}/edit")->assertOk();
        foreach (self::TEXT + self::NUMBERS as $f => $v) {
            $form->assertSee($v, false);
        }
        $form->assertSee('value="'.$data['type_id'].'" selected', false)
            ->assertSee('value="'.$data['status'].'" selected', false)
            ->assertSee('value="'.$data['security_level'].'" selected', false)
            ->assertSee('value="'.$data['capacity_unit'].'" selected', false)
            ->assertSee('href="'.url("/physicalobject/{$slug}").'"', false)->assertSee('href="'.url('/physicalobject/browse').'"', false)
            ->assertSee('action="'.url("/physicalobject/{$slug}/edit").'"', false);

        $changed = ['name' => 'QA tick box edited', 'type_id' => $this->typeId(1),
            'capacity_unit' => $this->code('storage_capacity_unit', 1), 'status' => $this->code('storage_status', 0),
            'security_level' => $this->code('storage_security_level', 2)];
        foreach (self::TEXT as $f => $v) {
            $changed[$f] = $v.' v2';
        }
        foreach (self::NUMBERS as $f => $v) {
            $changed[$f] = (string) ((float) $v + 1);
        }
        $this->as($u)->post("/physicalobject/{$slug}/edit", $changed + ['climate_controlled' => '1'])->assertRedirect("/physicalobject/{$slug}")->assertSessionHas('success');
        $s = $this->stored($id);
        foreach ($changed as $f => $v) {
            is_numeric($v) && $f !== 'type_id' ? $this->assertEquals((float) $v, (float) $s[$f], "U $f") : $this->assertEquals($v, $s[$f], "U $f");
        }
    }

    public function test_editing_one_field_keeps_every_other_field(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, $this->full('QA tick box keep'));
        $before = $this->stored($id);

        $form = $this->formFrom($id);
        $form['notes'] = 'QA only the notes changed';
        $this->as($u)->post("/physicalobject/{$slug}/edit", $form)->assertRedirect();

        $after = $this->stored($id);
        foreach (array_keys($this->full('x')) as $f) {
            if ($f !== 'notes') {
                $this->assertEquals($before[$f], $after[$f], "U2 $f");
            }
        }
        $this->assertSame('QA only the notes changed', $after['notes']);
    }

    public function test_clearing_every_field_saves_it_empty_and_unticking_climate_saves_off(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, $this->full('QA tick box clear'));

        $blank = ['name' => 'QA tick box clear', 'type_id' => '', 'capacity_unit' => '', 'status' => '', 'security_level' => '', 'climate_controlled' => '0']
            + array_fill_keys(array_keys(self::TEXT + self::NUMBERS), '');
        $this->as($u)->post("/physicalobject/{$slug}/edit", $blank)->assertRedirect()->assertSessionHasNoErrors();

        $s = $this->stored($id);
        foreach (array_keys(self::TEXT + self::NUMBERS) as $f) {
            $this->assertEmpty($s[$f], "D $f");
        }
        foreach (['type_id', 'capacity_unit', 'status', 'security_level'] as $f) {
            $this->assertEmpty($s[$f], "D $f");
        }
        $this->assertSame(0, (int) $s['climate_controlled']);
        $this->as($u)->get("/physicalobject/{$slug}/edit")->assertOk()->assertDontSee('QA-BC-0001')->assertDontSee('QA box notes');

        // By design (heratio#1545): clearing Building to Shelf leaves the box at
        // its place in the location tree, which the form then shows again;
        // taking a box out of storage is a move (S8, Remove from storage).
        $this->assertNotNull((new StorageMovementService)->currentLocationOf($id));
        $this->as($u)->get("/physicalobject/{$slug}/edit")->assertSee('QA Building');
    }

    /** Fails on the old code: a 500 from the unsigned available_capacity column. */
    public function test_used_capacity_above_total_is_refused_with_a_message(): void
    {
        $u = $this->admin();
        $this->as($u)->from('/physicalobject/add')->post('/physicalobject/add', ['name' => 'QA tick box over', 'total_capacity' => '5', 'used_capacity' => '9'])
            ->assertRedirect('/physicalobject/add')->assertSessionHasErrors('used_capacity');
        $this->assertFalse(DB::table('physical_object_i18n')->where('name', 'QA tick box over')->exists());
    }

    public function test_selects_take_their_options_from_the_right_source(): void
    {
        $u = $this->admin();
        $form = $this->as($u)->get('/physicalobject/add')->assertOk();
        foreach (DB::table('term_i18n')->join('term', 'term.id', '=', 'term_i18n.id')->where('term.taxonomy_id', 48)->where('culture', 'en')->pluck('term_i18n.name') as $n) {
            $form->assertSee(e($n), false);
        }
        foreach (['storage_capacity_unit', 'storage_status', 'storage_security_level'] as $tax) {
            foreach (DB::table('ahg_dropdown')->where('taxonomy', $tax)->where('is_active', 1)->pluck('label') as $label) {
                $form->assertSee($label);
            }
        }
        $form->assertSee('href="'.url('/physicalobject/browse').'"', false)->assertSee('action="'.url('/physicalobject/add').'"', false);
    }

    public function test_cancel_on_create_saves_nothing_and_name_is_required(): void
    {
        $u = $this->admin();
        $this->as($u)->get('/physicalobject/browse')->assertOk();
        $this->as($u)->from('/physicalobject/add')->post('/physicalobject/add', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_browse_search_sort_export_and_links(): void
    {
        $u = $this->admin();
        [, $a] = $this->create($u, ['name' => 'QA tick browse Alpha', 'location' => 'QA loc A']);
        [, $b] = $this->create($u, ['name' => 'QA tick browse Zulu', 'location' => 'QA loc Z']);

        $page = $this->as($u)->get('/physicalobject/browse?subquery=QA+tick+browse')->assertOk()
            ->assertSee('QA tick browse Alpha')->assertSee('QA tick browse Zulu')
            ->assertSee(url('/physicalobject/'.$a), false);
        $page->assertSee(url('/physicalobject/add'), false)->assertSee(url('/physicalobject/holdingsReportExport'), false)
            ->assertSee(url('/storagelocation/browse'), false);

        $this->as($u)->get('/physicalobject/browse?subquery=Zulu')->assertOk()->assertDontSee('QA tick browse Alpha')->assertSee('QA tick browse Zulu');
        $all = $this->as($u)->get('/physicalobject/browse?subquery=')->assertOk();
        $this->assertStringContainsString('sort=', $all->getContent());

        $this->as($u)->get('/physicalobject/browse?subquery=QA+tick+browse')->assertOk()->assertSee('sort=alphabetic&amp;sortDir=desc', false)->assertSee('sort=location&amp;sortDir=asc', false);
        // Rendered twice in one process (the global helper function crashed here),
        // and the name column flips back to ascending from descending.
        $desc = $this->as($u)->get('/physicalobject/browse?subquery=QA+tick+browse&sort=alphabetic&sortDir=desc')->assertOk()->assertSee('sort=alphabetic&amp;sortDir=asc', false)->getContent();
        $this->assertLessThan(strpos($desc, 'QA tick browse Alpha'), strpos($desc, 'QA tick browse Zulu'));
        $this->as($u)->get('/physicalobject/browse?subquery=QA+tick+browse&sort=location&sortDir=asc')->assertOk();

        $csv = $this->as($u)->get('/physicalobject/holdingsReportExport')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("Name,Type,Location\n", $csv);
        $this->assertStringContainsString('"QA tick browse Alpha",,"QA loc A"', $csv);

        $this->as($u)->get('/storagelocation/browse')->assertOk();
        $this->as($u)->get('/physicalobject/'.$b)->assertOk()->assertSee('QA tick browse Zulu');
    }

    public function test_record_page_buttons_and_box_list(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, ['name' => 'QA tick box page']);
        [$ioId, $ioSlug] = $this->record('QA tick linked description');
        \AhgStorageManage\Services\StorageService::linkRecordToBox($ioId, $id);

        $page = $this->as($u)->get("/physicalobject/{$slug}")->assertOk()->assertSee('QA tick linked description');
        foreach (["/physicalobject/box-list?slug={$slug}", "/physicalobject/{$slug}/edit", "/physicalobject/{$slug}/move",
            "/physicalobject/{$slug}/delete", '/admin/storage/scan', '/physicalobject/browse', '/'.$ioSlug] as $href) {
            $page->assertSee(e(url($href)), false);
        }
        $page->assertSee('ids%5B0%5D='.$id, false);

        $this->as($u)->get("/physicalobject/box-list?slug={$slug}")->assertOk()->assertSee('QA tick linked description')
            ->assertSee(url('/physicalobject/'.$slug), false);
        $this->as($u)->get('/physicalobject/box-list')->assertOk()->assertSee(url('/physicalobject/browse'), false);
        $this->as($u)->get("/physicalobject/{$slug}/move")->assertOk();
        $this->as($u)->get('/admin/storage/scan')->assertOk();
        $this->as($u)->get('/admin/storage/containers/labels?ids%5B0%5D='.$id)->assertOk()->assertSee('QA tick box page');
        $this->as($u)->get('/physicalobject/box-list?object_id='.$ioId)->assertRedirect("/physicalobject/link-to/{$ioSlug}");
    }

    public function test_ric_view_switch_posts_store_the_view_mode(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, ['name' => 'QA tick ric switch']);
        $this->as($u)->get("/physicalobject/{$slug}")->assertOk()->assertSee('name="entity_type" value="storage"', false);
        $this->as($u)->from("/physicalobject/{$slug}")->post('/ric-api/view-mode', ['mode' => 'ric', 'entity_type' => 'storage', 'object_id' => $id])->assertRedirect("/physicalobject/{$slug}");
        $this->assertSame('ric', \AhgRic\Services\RicViewModeService::mode('storage', $id));
        $this->as($u)->get("/physicalobject/{$slug}")->assertOk();
        $this->as($u)->from("/physicalobject/{$slug}")->post('/ric-api/view-mode', ['mode' => 'heratio', 'entity_type' => 'storage', 'object_id' => $id])->assertRedirect();
        $this->assertSame('heratio', \AhgRic\Services\RicViewModeService::mode('storage', $id));
    }

    public function test_delete_confirm_and_delete_remove_the_box_and_its_links(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, $this->full('QA tick box delete'));
        [$ioId, $ioSlug] = $this->record('QA tick delete linked');
        \AhgStorageManage\Services\StorageService::linkRecordToBox($ioId, $id);

        $this->as($u)->get("/physicalobject/{$slug}/delete")->assertOk()
            ->assertSee('QA tick delete linked')->assertSee(url("/physicalobject/{$slug}"), false)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->as($u)->delete("/physicalobject/{$slug}/delete")->assertRedirect('/physicalobject/browse')->assertSessionHas('success');
        $this->assertFalse(DB::table('physical_object')->where('id', $id)->exists());
        $this->assertFalse(DB::table('physical_object_extended')->where('physical_object_id', $id)->exists());
        $this->assertFalse(DB::table('relation')->where('subject_id', $id)->exists());
        $this->as($u)->get("/physicalobject/{$slug}")->assertNotFound();
        $this->assertTrue(DB::table('information_object')->where('id', $ioId)->exists());
    }

    public function test_link_to_create_new_link_existing_and_unlink(): void
    {
        $u = $this->admin();
        [$ioId, $ioSlug] = $this->record('QA tick link target');
        $page = $this->as($u)->get("/physicalobject/link-to/{$ioSlug}")->assertOk()
            ->assertSee('value="link_existing"', false)->assertSee('value="create_new"', false)
            ->assertSee('data-bs-target="#linkExisting"', false)->assertSee('data-bs-target="#createNew"', false)
            ->assertSee('href="/'.$ioSlug.'"', false);
        foreach (['storage_capacity_unit', 'storage_security_level'] as $tax) {
            foreach (DB::table('ahg_dropdown')->where('taxonomy', $tax)->where('is_active', 1)->pluck('label') as $label) {
                $page->assertSee($label);
            }
        }

        $new = ['action' => 'create_new', 'name' => 'QA tick linked new box', 'type_id' => $this->typeId(), 'barcode' => 'QA-LNK-1',
            'building' => 'QA LB', 'floor' => 'QA LF', 'room' => 'QA LR', 'aisle' => 'QA LA', 'bay' => 'QA LBay', 'rack' => 'QA LRack',
            'shelf' => 'QA LS', 'position' => 'QA LP', 'location' => 'QA link location', 'security_level' => $this->code('storage_security_level'),
            'total_capacity' => '15', 'capacity_unit' => $this->code('storage_capacity_unit'), 'climate_controlled' => '1'];
        $this->as($u)->post("/physicalobject/link-to/{$ioSlug}", $new)->assertRedirect("/physicalobject/link-to/{$ioSlug}")->assertSessionHas('success');
        $boxId = (int) DB::table('physical_object_i18n')->where('name', 'QA tick linked new box')->value('id');
        $this->assertGreaterThan(0, $boxId);
        $s = $this->stored($boxId);
        foreach (['barcode', 'building', 'floor', 'room', 'aisle', 'bay', 'rack', 'shelf', 'position', 'location', 'security_level', 'capacity_unit'] as $f) {
            $this->assertSame($new[$f], $s[$f], "create_new $f");
        }
        $this->assertSame(15, (int) $s['total_capacity']);
        $this->assertSame(1, (int) $s['climate_controlled']);
        $this->assertSame($new['type_id'], (int) $s['type_id']);
        $boxSlug = DB::table('slug')->where('object_id', $boxId)->value('slug');
        $this->as($u)->get("/physicalobject/link-to/{$ioSlug}")->assertOk()->assertSee('QA tick linked new box')
            ->assertSee(url("/physicalobject/{$boxSlug}"), false)->assertSee(url("/physicalobject/{$boxSlug}/edit"), false);

        // Blank name is refused (it used to make an empty slug).
        $this->as($u)->post("/physicalobject/link-to/{$ioSlug}", ['action' => 'create_new', 'name' => ''])->assertSessionHasErrors('name');

        // Link an existing box, found through the autocomplete the page uses.
        [$otherId] = $this->create($u, ['name' => 'QA tick existing box']);
        $this->as($u)->getJson('/physicalobject/autocomplete?query=QA+tick+existing')->assertOk()->assertJsonFragment(['id' => $otherId, 'name' => 'QA tick existing box']);
        $this->as($u)->post("/physicalobject/link-to/{$ioSlug}", ['action' => 'link_existing', 'physical_object_id' => ''])->assertSessionHasErrors('physical_object_id');
        $this->as($u)->post("/physicalobject/link-to/{$ioSlug}", ['action' => 'link_existing', 'physical_object_id' => $otherId])->assertSessionHas('success');
        $this->as($u)->post("/physicalobject/link-to/{$ioSlug}", ['action' => 'link_existing', 'physical_object_id' => $otherId]);
        $rels = \AhgStorageManage\Services\StorageService::whereRecord(DB::table('relation'), $ioId)->pluck('id');
        $this->assertCount(2, $rels, 'duplicate link was not ignored');

        $relId = (int) \AhgStorageManage\Services\StorageService::whereBox(\AhgStorageManage\Services\StorageService::whereRecord(DB::table('relation'), $ioId), $otherId)->value('id');
        $this->as($u)->get("/physicalobject/link-to/{$ioSlug}")->assertSee(url("/physicalobject/unlink/{$relId}"), false);
        $this->as($u)->post("/physicalobject/unlink/{$relId}")->assertRedirect("/physicalobject/link-to/{$ioSlug}")->assertSessionHas('success');
        $this->assertFalse(DB::table('relation')->where('id', $relId)->exists());
        $this->assertTrue(DB::table('physical_object')->where('id', $otherId)->exists());
    }

    public function test_move_records_a_move_and_remove_from_storage(): void
    {
        $u = $this->admin();
        [$id, $slug] = $this->create($u, ['name' => 'QA tick box move']);
        $loc = new StorageLocationService;
        $a = $loc->create(['name' => 'QA tick move room A', 'location_type' => 'room']);
        $b = $loc->create(['name' => 'QA tick move room B', 'location_type' => 'room']);
        (new StorageMovementService)->moveObject($id, $a);
        $aSlug = $loc->getById($a)->slug;

        $this->as($u)->get("/physicalobject/{$slug}/move")->assertOk()
            ->assertSee('QA tick move room B')->assertSee(url("/storagelocation/{$aSlug}"), false)
            ->assertSee(url("/physicalobject/{$slug}"), false);

        $this->as($u)->from("/physicalobject/{$slug}/move")->post("/physicalobject/{$slug}/move", ['to_location_id' => ''])->assertSessionHasErrors('to_location_id');
        $this->as($u)->post("/physicalobject/{$slug}/move", ['to_location_id' => $b, 'note' => 'QA moved for the tick list'])
            ->assertRedirect("/physicalobject/{$slug}")->assertSessionHas('success');
        $this->assertSame($b, (new StorageMovementService)->currentLocationOf($id));
        $this->assertTrue(DB::table('ahg_storage_movement')->where('subject_id', $id)->where('note', 'QA moved for the tick list')->exists());
        $bSlug = $loc->getById($b)->slug;
        $this->as($u)->get("/physicalobject/{$slug}")->assertSee('QA tick move room B')->assertSee(url("/storagelocation/{$bSlug}"), false);
        $this->as($u)->get('/physicalobject/browse?subquery=QA+tick+box+move')->assertOk()->assertSee(url("/storagelocation/{$bSlug}"), false);
        $this->as($u)->get("/storagelocation/{$bSlug}")->assertOk();

        $this->as($u)->post("/physicalobject/{$slug}/move", ['remove_from_storage' => '1', 'note' => 'QA out'])->assertRedirect();
        $this->assertNull((new StorageMovementService)->currentLocationOf($id));
    }
}
