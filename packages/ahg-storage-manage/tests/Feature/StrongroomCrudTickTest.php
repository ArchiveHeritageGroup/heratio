<?php

/**
 * Strongroom screens, one control at a time: the QA tick list
 * docs/qa/tick-lists/07-ahg-storage-manage.md, screens S14 to S18, and the
 * capacity units moved from a class constant to the Dropdown Manager.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgStorageManage\Services\StorageService;
use AhgStorageManage\Services\StrongroomService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StrongroomCrudTickTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'srtick-'.$id, 'email' => uniqid('srtick-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(User $u)
    {
        return $this->actingAs($u)->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function room(string $name): object
    {
        return DB::table('ahg_strongroom')->where('name', $name)->first();
    }

    /** Fails on the old code: units came from StrongroomService::CAPACITY_UNITS only. */
    public function test_capacity_units_come_from_the_dropdown_manager(): void
    {
        $u = $this->admin();
        $this->assertTrue(DB::table('ahg_dropdown')->where('taxonomy', 'strongroom_capacity_unit')->where('code', 'linear_meters')->exists(), 'taxonomy not seeded');
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'strongroom_capacity_unit', 'taxonomy_label' => 'Strongroom capacity unit',
            'taxonomy_section' => 'storage', 'code' => 'qa_pallets', 'label' => 'QA pallets', 'sort_order' => 99, 'is_default' => 0,
            'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->as($u)->get('/strongroom/add')->assertOk()->assertSee('value="qa_pallets"', false)->assertSee('QA pallets');
        $this->as($u)->post('/strongroom/add', ['name' => 'QA tick pallet room', 'capacity_value' => '30', 'capacity_unit' => 'qa_pallets'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('qa_pallets', $this->room('QA tick pallet room')->capacity_unit);
        $this->as($u)->get('/strongroom/'.$this->room('QA tick pallet room')->slug)->assertOk()->assertSee('30 QA pallets');

        // Retire it: the room keeps the unit, it stays selected, and a save keeps it.
        DB::table('ahg_dropdown')->where('taxonomy', 'strongroom_capacity_unit')->where('code', 'qa_pallets')->update(['is_active' => 0]);
        $slug = $this->room('QA tick pallet room')->slug;
        $this->as($u)->get("/strongroom/{$slug}/edit")->assertOk()->assertSee('value="qa_pallets" selected', false);
        $this->as($u)->post("/strongroom/{$slug}/edit", ['name' => 'QA tick pallet room', 'capacity_value' => '30', 'capacity_unit' => 'qa_pallets', 'notes' => 'QA kept'])
            ->assertSessionHasNoErrors();
        $this->assertSame('qa_pallets', $this->room('QA tick pallet room')->capacity_unit);
        $this->as($u)->get('/strongroom/add')->assertOk()->assertDontSee('value="qa_pallets"', false);
        $this->as($u)->post('/strongroom/add', ['name' => 'QA tick retired unit', 'capacity_unit' => 'qa_pallets'])->assertSessionHasErrors('capacity_unit');
    }

    public function test_create_saves_every_field_and_the_page_shows_them(): void
    {
        $u = $this->admin();
        $form = $this->as($u)->get('/strongroom/add')->assertOk()->assertSee(url('/strongroom/browse'), false);
        foreach (StrongroomService::capacityUnits() as $label) {
            $form->assertSee($label);
        }
        $this->as($u)->post('/strongroom/add', ['name' => 'QA tick strongroom', 'location_description' => 'QA basement north',
            'capacity_value' => '120.5', 'capacity_unit' => 'shelves', 'notes' => 'QA vault notes'])->assertRedirect()->assertSessionHas('success');
        $r = $this->room('QA tick strongroom');
        $this->assertSame(['QA basement north', 120.5, 'shelves', 'QA vault notes'], [$r->location_description, (float) $r->capacity_value, $r->capacity_unit, $r->notes]);
        $this->as($u)->get('/strongroom/'.$r->slug)->assertOk()->assertSee('QA tick strongroom')->assertSee('QA basement north')
            ->assertSee('120.5 Shelves')->assertSee('QA vault notes')
            ->assertSee(url('/strongroom/browse'), false)->assertSee(url("/strongroom/{$r->slug}/edit"), false)->assertSee(url("/strongroom/{$r->slug}/delete"), false);
        $this->as($u)->post('/strongroom/add', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_edit_reloads_changes_keeps_and_clears(): void
    {
        $u = $this->admin();
        $svc = new StrongroomService;
        $id = $svc->create(['name' => 'QA tick edit vault', 'location_description' => 'QA loc one', 'capacity_value' => 10, 'capacity_unit' => 'boxes', 'notes' => 'QA n one']);
        $slug = $svc->getById($id)->slug;

        $this->as($u)->get("/strongroom/{$slug}/edit")->assertOk()->assertSee('value="QA tick edit vault"', false)
            ->assertSee('QA loc one')->assertSee('value="10.00"', false)->assertSee('value="boxes" selected', false)->assertSee('QA n one')
            ->assertSee(url("/strongroom/{$slug}"), false);

        $this->as($u)->post("/strongroom/{$slug}/edit", ['name' => 'QA tick edit vault 2', 'location_description' => 'QA loc two',
            'capacity_value' => '11', 'capacity_unit' => 'cubic_meters', 'notes' => 'QA n two'])->assertRedirect("/strongroom/{$slug}")->assertSessionHas('success');
        $r = $svc->getById($id);
        $this->assertSame(['QA tick edit vault 2', 'QA loc two', 11.0, 'cubic_meters', 'QA n two'], [$r->name, $r->location_description, (float) $r->capacity_value, $r->capacity_unit, $r->notes]);

        $this->as($u)->post("/strongroom/{$slug}/edit", ['name' => 'QA tick edit vault 2', 'location_description' => 'QA loc two',
            'capacity_value' => '11', 'capacity_unit' => 'cubic_meters', 'notes' => 'QA n three'])->assertRedirect();
        $r = $svc->getById($id);
        $this->assertSame(['QA tick edit vault 2', 'QA loc two', 11.0, 'cubic_meters', 'QA n three'], [$r->name, $r->location_description, (float) $r->capacity_value, $r->capacity_unit, $r->notes]);

        $this->as($u)->post("/strongroom/{$slug}/edit", ['name' => 'QA tick edit vault 2', 'location_description' => '',
            'capacity_value' => '', 'capacity_unit' => 'shelves', 'notes' => ''])->assertRedirect()->assertSessionHasNoErrors();
        $r = $svc->getById($id);
        $this->assertEmpty($r->location_description);
        $this->assertNull($r->capacity_value);
        $this->assertEmpty($r->notes);
        $this->assertSame('shelves', $r->capacity_unit);
    }

    public function test_browse_search_and_row_links(): void
    {
        $u = $this->admin();
        $svc = new StrongroomService;
        $svc->create(['name' => 'QA tick alpha vault', 'location_description' => 'QA east wing']);
        $svc->create(['name' => 'QA tick beta vault', 'location_description' => 'QA west wing']);
        $a = $this->room('QA tick alpha vault')->slug;

        $this->as($u)->get('/strongroom/browse')->assertOk()->assertSee(url('/strongroom/add'), false)->assertSee(url("/strongroom/{$a}"), false);
        $this->as($u)->get('/strongroom/browse?q=alpha')->assertOk()->assertSee('QA tick alpha vault')->assertDontSee('QA tick beta vault');
        $this->as($u)->get('/strongroom/browse?q=west+wing')->assertOk()->assertSee('QA tick beta vault')->assertDontSee('QA tick alpha vault');
        $this->as($u)->get('/strongroom/browse?q=QA+tick')->assertOk()->assertSee('QA tick beta vault')->assertSee('QA tick alpha vault');
    }

    public function test_occupant_links_and_delete_blocked_then_allowed(): void
    {
        $u = $this->admin();
        $svc = new StrongroomService;
        $id = $svc->create(['name' => 'QA tick delete vault', 'capacity_value' => 5]);
        $slug = $svc->getById($id)->slug;
        $box = (new StorageService('en'))->create(['name' => 'QA tick vault box']);
        $boxSlug = DB::table('slug')->where('object_id', $box)->value('slug');
        $svc->assign($box, $id, 2);

        $this->as($u)->get("/strongroom/{$slug}")->assertOk()->assertSee(url("/physicalobject/{$boxSlug}"), false)->assertSee('QA tick vault box');
        $this->as($u)->get("/strongroom/{$slug}/delete")->assertOk()->assertSee('Blocked:')->assertSee(url("/strongroom/{$slug}"), false)->assertDontSee('name="_method"', false);
        $this->as($u)->delete("/strongroom/{$slug}/delete")->assertRedirect("/strongroom/{$slug}")->assertSessionHas('error');

        $svc->unassign($box);
        $this->as($u)->get("/strongroom/{$slug}/delete")->assertOk()->assertSee('name="_method" value="DELETE"', false);
        $this->as($u)->delete("/strongroom/{$slug}/delete")->assertRedirect('/strongroom/browse')->assertSessionHas('success');
        $this->assertNull($svc->getById($id));
    }
}
