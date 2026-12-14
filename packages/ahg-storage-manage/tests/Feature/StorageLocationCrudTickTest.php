<?php

/**
 * Storage location screens, one control at a time: the QA tick list
 * docs/qa/tick-lists/07-ahg-storage-manage.md, screens S9 to S13 and the
 * storagelocation JSON endpoints.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgStorageManage\Services\StorageLocationService;
use AhgStorageManage\Services\StorageMovementService;
use AhgStorageManage\Services\StorageService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StorageLocationCrudTickTest extends TestCase
{
    use DatabaseTransactions;

    private StorageLocationService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new StorageLocationService;
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'sltick-'.$id, 'email' => uniqid('sltick-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u)
    {
        return $this->actingAs($u)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function unit(int $nth): string
    {
        return (string) array_keys($this->svc->options(StorageLocationService::UNIT_TAXONOMY))[$nth];
    }

    private function row(string $name): object
    {
        return DB::table('ahg_storage_location')->where('name', $name)->first();
    }

    private function box(string $name): int
    {
        return (new StorageService('en'))->create(['name' => $name]);
    }

    public function test_add_saves_every_field_and_the_page_shows_them(): void
    {
        $u = $this->admin();
        $parent = $this->svc->create(['name' => 'QA tick parent building', 'location_type' => 'building']);
        $form = $this->as($u)->get('/storagelocation/add')->assertOk()
            ->assertSee('QA tick parent building')->assertSee(url('/storagelocation/browse'), false);
        foreach ($this->svc->types() as $label) {
            $form->assertSee($label);
        }
        foreach ($this->svc->options(StorageLocationService::UNIT_TAXONOMY) as $label) {
            $form->assertSee($label);
        }

        $this->as($u)->post('/storagelocation/add', ['name' => 'QA tick room', 'location_type' => 'room', 'parent_id' => $parent,
            'description' => 'QA room description', 'capacity_value' => '12.5', 'capacity_unit' => $this->unit(1), 'notes' => 'QA room notes'])
            ->assertRedirect()->assertSessionHas('success');
        $r = $this->row('QA tick room');
        $this->assertSame('room', $r->location_type);
        $this->assertSame($parent, (int) $r->parent_id);
        $this->assertSame('QA room description', $r->description);
        $this->assertEquals(12.5, (float) $r->capacity_value);
        $this->assertSame($this->unit(1), $r->capacity_unit);
        $this->assertSame('QA room notes', $r->notes);

        $unitLabel = $this->svc->options(StorageLocationService::UNIT_TAXONOMY)[$this->unit(1)];
        $this->as($u)->get('/storagelocation/'.$r->slug)->assertOk()
            ->assertSee('QA tick room')->assertSee('QA tick parent building')->assertSee($this->svc->types()['room'])
            ->assertSee('QA room description')->assertSee('12.5 '.$unitLabel)->assertSee('QA room notes');

        // Add child location opens the add form with the parent preset.
        $this->as($u)->get('/storagelocation/add?parent_id='.$parent)->assertOk()->assertSee('value="'.$parent.'" selected', false);

        // Required fields and a type from outside the Dropdown Manager are refused.
        $this->as($u)->post('/storagelocation/add', ['name' => '', 'location_type' => 'nonsense'])->assertSessionHasErrors(['name', 'location_type']);
    }

    public function test_edit_reloads_changes_keeps_and_clears(): void
    {
        $u = $this->admin();
        $p1 = $this->svc->create(['name' => 'QA tick edit parent one', 'location_type' => 'building']);
        $p2 = $this->svc->create(['name' => 'QA tick edit parent two', 'location_type' => 'building']);
        $id = $this->svc->create(['name' => 'QA tick edit room', 'location_type' => 'room', 'parent_id' => $p1,
            'description' => 'QA desc one', 'capacity_value' => 4, 'capacity_unit' => $this->unit(0), 'notes' => 'QA notes one']);
        $slug = $this->svc->getById($id)->slug;

        $this->as($u)->get("/storagelocation/{$slug}/edit")->assertOk()
            ->assertSee('value="QA tick edit room"', false)->assertSee('value="room" selected', false)
            ->assertSee('value="'.$p1.'" selected', false)->assertSee('QA desc one')->assertSee('QA notes one')
            ->assertSee('value="'.$this->unit(0).'" selected', false)->assertSee(url("/storagelocation/{$slug}"), false);

        $all = ['name' => 'QA tick edit room', 'location_type' => 'room', 'parent_id' => $p1, 'description' => 'QA desc one',
            'capacity_value' => '4', 'capacity_unit' => $this->unit(0), 'notes' => 'QA notes one'];

        // U: every field changed.
        $this->as($u)->post("/storagelocation/{$slug}/edit", ['name' => 'QA tick edit room 2', 'location_type' => 'shelf', 'parent_id' => $p2,
            'description' => 'QA desc two', 'capacity_value' => '9', 'capacity_unit' => $this->unit(2), 'notes' => 'QA notes two'])
            ->assertRedirect()->assertSessionHas('success');
        $r = DB::table('ahg_storage_location')->find($id);
        $this->assertSame(['QA tick edit room 2', 'shelf', $p2, 'QA desc two', 9.0, $this->unit(2), 'QA notes two'],
            [$r->name, $r->location_type, (int) $r->parent_id, $r->description, (float) $r->capacity_value, $r->capacity_unit, $r->notes]);
        $this->assertSame('QA tick edit parent two', $this->svc->getPath($id)[0]->name);
        $slug = $this->svc->getById($id)->slug;   // a new name gives a new slug

        // U2: change notes only, the rest posted back as loaded.
        $back = ['name' => 'QA tick edit room 2', 'location_type' => 'shelf', 'parent_id' => $p2, 'description' => 'QA desc two',
            'capacity_value' => '9', 'capacity_unit' => $this->unit(2), 'notes' => 'QA notes three'];
        $this->as($u)->post("/storagelocation/{$slug}/edit", $back)->assertRedirect();
        $r = DB::table('ahg_storage_location')->find($id);
        $this->assertSame(['QA tick edit room 2', 'shelf', $p2, 'QA desc two', 9.0, $this->unit(2), 'QA notes three'],
            [$r->name, $r->location_type, (int) $r->parent_id, $r->description, (float) $r->capacity_value, $r->capacity_unit, $r->notes]);

        // D: clear every optional field.
        $this->as($u)->post("/storagelocation/{$slug}/edit", ['name' => 'QA tick edit room 2', 'location_type' => 'shelf', 'parent_id' => '',
            'description' => '', 'capacity_value' => '', 'capacity_unit' => '', 'notes' => ''])->assertRedirect()->assertSessionHasNoErrors();
        $r = DB::table('ahg_storage_location')->find($id);
        $this->assertNull($r->parent_id);
        $this->assertEmpty($r->description);
        $this->assertNull($r->capacity_value);
        $this->assertEmpty($r->capacity_unit);
        $this->assertEmpty($r->notes);
        $this->assertSame(0, (int) $r->level);
        unset($all);
    }

    public function test_edit_parent_picker_leaves_out_its_own_subtree(): void
    {
        $u = $this->admin();
        $a = $this->svc->create(['name' => 'QA tick tree A', 'location_type' => 'building']);
        $b = $this->svc->create(['name' => 'QA tick tree B child', 'location_type' => 'room', 'parent_id' => $a]);
        $this->as($u)->get('/storagelocation/'.$this->svc->getById($a)->slug.'/edit')->assertOk()->assertDontSee('value="'.$b.'"', false);
    }

    public function test_browse_search_type_filter_and_row_links(): void
    {
        $u = $this->admin();
        $bld = $this->svc->create(['name' => 'QA tick browse depot', 'location_type' => 'building']);
        $shelf = $this->svc->create(['name' => 'QA tick browse shelf', 'location_type' => 'shelf', 'parent_id' => $bld]);
        $bs = $this->svc->getById($bld)->slug;
        $ss = $this->svc->getById($shelf)->slug;

        $page = $this->as($u)->get('/storagelocation/browse')->assertOk()
            ->assertSee(url('/storagelocation/add'), false)->assertSee(url('/admin/storage/scan'), false)
            ->assertSee(url("/storagelocation/{$bs}"), false)->assertSee(url("/storagelocation/{$bs}/edit"), false)
            ->assertSee(url("/storagelocation/{$bs}/delete"), false);
        foreach ($this->svc->types() as $label) {
            $page->assertSee($label);
        }

        $this->as($u)->get('/storagelocation/browse?search=QA+tick+browse')->assertOk()->assertSee('QA tick browse depot')->assertSee('QA tick browse shelf');
        $only = $this->as($u)->get('/storagelocation/browse?search=QA+tick+browse&type=shelf')->assertOk()->getContent();
        $tableOnly = substr($only, strpos($only, '<table'));
        $this->assertStringContainsString('QA tick browse shelf', $tableOnly);
        $this->assertStringNotContainsString(url("/storagelocation/{$bs}/edit"), $tableOnly);
        $this->as($u)->get('/storagelocation/browse?type=shelf&search=QA+tick+browse+depot')->assertOk()->assertDontSee(url("/storagelocation/{$ss}/edit"), false);
        $this->as($u)->get('/storagelocation/browse?search=QA+tick+browse+depot')->assertOk()->assertSee(url("/storagelocation/{$bs}/edit"), false);

        $this->as($u)->get("/storagelocation/{$ss}")->assertOk()->assertSee('QA tick browse shelf');
        $this->as($u)->get("/storagelocation/{$ss}/edit")->assertOk();
        $this->as($u)->get("/storagelocation/{$ss}/delete")->assertOk();
    }

    public function test_show_page_buttons_and_move_selected(): void
    {
        $u = $this->admin();
        $from = $this->svc->create(['name' => 'QA tick move from', 'location_type' => 'room']);
        $child = $this->svc->create(['name' => 'QA tick move child', 'location_type' => 'shelf', 'parent_id' => $from]);
        $to = $this->svc->create(['name' => 'QA tick move to', 'location_type' => 'room']);
        $box1 = $this->box('QA tick bulk box 1');
        $box2 = $this->box('QA tick bulk box 2');
        $box3 = $this->box('QA tick bulk box 3');
        $mv = new StorageMovementService;
        $mv->moveObjects([$box1, $box2, $box3], $from);
        $slug = $this->svc->getById($from)->slug;
        $cs = $this->svc->getById($child)->slug;
        $this->box('QA tick loose box zeta');
        $this->box('QA tick loose box omega');   // unplaced objects bring up the Place objects search

        $page = $this->as($u)->get("/storagelocation/{$slug}")->assertOk()
            ->assertSee('QA tick bulk box 1')->assertSee('id="checkAll"', false)->assertSee('name="object_ids[]"', false)
            ->assertSee('QA tick move to')
            ->assertSee(url('/admin/storage/location-labels').'?ids%5B0%5D='.$from, false)
            ->assertSee('ids%5B0%5D='.$from.'&amp;children=1', false)
            ->assertSee(url('/admin/storage/scan'), false)->assertSee(url('/storagelocation/browse'), false)
            ->assertSee(url('/storagelocation/add').'?parent_id='.$from, false)
            ->assertSee(url("/storagelocation/{$slug}/edit"), false)->assertSee(url("/storagelocation/{$slug}/delete"), false)
            ->assertSee(url("/storagelocation/{$cs}"), false)->assertSee(url("/storagelocation/{$cs}/edit"), false)
            ->assertSee('name="q"', false);
        $this->as($u)->get('/admin/storage/location-labels?ids%5B0%5D='.$from)->assertOk()->assertSee('QA tick move from');
        $this->as($u)->get('/admin/storage/location-labels?ids%5B0%5D='.$from.'&children=1')->assertOk()->assertSee('QA tick move child');

        // Unplaced-object search (q) narrows the place-objects list.
        $this->as($u)->get("/storagelocation/{$slug}?q=loose+box+zeta")->assertOk()->assertSee('QA tick loose box zeta')->assertDontSee('QA tick loose box omega');

        $this->as($u)->post("/storagelocation/{$slug}/move-objects", ['object_ids' => [$box1, $box2], 'to_location_id' => '', 'note' => ''])->assertSessionHasErrors('to_location_id');
        $this->as($u)->post("/storagelocation/{$slug}/move-objects", ['object_ids' => [$box1, $box2], 'to_location_id' => $to, 'note' => 'QA bulk note'])
            ->assertRedirect("/storagelocation/{$slug}")->assertSessionHas('success');
        $this->assertSame($to, $mv->currentLocationOf($box1));
        $this->assertSame($to, $mv->currentLocationOf($box2));
        $this->assertSame($from, $mv->currentLocationOf($box3));
        $this->assertSame(2, DB::table('ahg_storage_movement')->whereIn('subject_id', [$box1, $box2])->where('note', 'QA bulk note')->count());

        $this->as($u)->post("/storagelocation/{$slug}/move-objects", ['object_ids' => [$box3], 'remove_from_storage' => '1'])->assertRedirect();
        $this->assertNull($mv->currentLocationOf($box3));
    }

    public function test_delete_is_refused_with_children_and_works_for_a_leaf(): void
    {
        $u = $this->admin();
        $p = $this->svc->create(['name' => 'QA tick delete parent', 'location_type' => 'room']);
        $c = $this->svc->create(['name' => 'QA tick delete child', 'location_type' => 'shelf', 'parent_id' => $p]);
        $ps = $this->svc->getById($p)->slug;
        $cs = $this->svc->getById($c)->slug;

        $this->as($u)->get("/storagelocation/{$ps}/delete")->assertOk()->assertSee('cannot be deleted')
            ->assertSee(url("/storagelocation/{$cs}"), false)->assertSee(url("/storagelocation/{$ps}"), false)->assertDontSee('name="_method"', false);
        $this->as($u)->delete("/storagelocation/{$ps}/delete")->assertRedirect("/storagelocation/{$ps}")->assertSessionHas('error');
        $this->assertNotNull($this->svc->getById($p));

        $this->as($u)->get("/storagelocation/{$cs}/delete")->assertOk()->assertSee('name="_method" value="DELETE"', false);
        $this->as($u)->delete("/storagelocation/{$cs}/delete")->assertRedirect('/storagelocation/browse')->assertSessionHas('success');
        $this->assertNull($this->svc->getById($c));
    }

    public function test_json_endpoints(): void
    {
        $u = $this->admin();
        $a = $this->svc->create(['name' => 'QA tick api building', 'location_type' => 'building']);
        $b = $this->svc->create(['name' => 'QA tick api room', 'location_type' => 'room', 'parent_id' => $a]);

        $this->as($u)->getJson('/storagelocation/api/locations?search=QA+tick+api')->assertOk()->assertJsonPath('success', true)->assertJsonPath('count', 2);
        $this->as($u)->getJson('/storagelocation/api/locations?search=QA+tick+api&type=room')->assertOk()->assertJsonPath('count', 1)->assertJsonPath('data.0.id', $b);
        $this->as($u)->getJson('/storagelocation/api/locations?parent_id='.$a)->assertOk()->assertJsonPath('data.0.id', $b);
        $this->as($u)->getJson('/storagelocation/api/tree?parent_id='.$a)->assertOk()->assertJsonPath('success', true)->assertJsonFragment(['name' => 'QA tick api room']);
        $this->as($u)->getJson('/storagelocation/api/search')->assertStatus(422)->assertJsonPath('message', 'Search query is required');
        $this->as($u)->getJson('/storagelocation/api/search?q=QA+tick+api+room')->assertOk()->assertJsonPath('count', 1);
    }
}
