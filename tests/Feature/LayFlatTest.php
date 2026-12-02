<?php

/**
 * LayFlatTest - a picture in a room can lie flat.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Support\StatusRow;
use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LayFlatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_choice_is_saved_for_this_room_only_and_reaches_builder_and_walkthrough(): void
    {
        $svc = new ExhibitionSpaceService;
        $room = $svc->create(['name' => 'Flat room '.uniqid()]);
        $other = $svc->create(['name' => 'Other room '.uniqid()]);
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'source_culture' => 'en']);
        StatusRow::set($io, 158, 160);
        $id = (int) DB::table('ahg_exhibition_placement')->insertGetId(['information_object_id' => $io, 'exhibition_space_id' => $room, 'size_units_used' => 0]);

        $this->assertSame(0, $svc->getWalkthroughStops($room)[0]['lay_flat']);
        $this->assertFalse($svc->updatePlacementLayFlat($other, $id, true));
        $this->assertTrue($svc->updatePlacementLayFlat($room, $id, true));
        $this->assertSame(1, $svc->getWalkthroughStops($room)[0]['lay_flat']);
        $this->assertSame(1, $svc->getPlacementsForBuilder($room)[0]['lay_flat']);
        $this->assertTrue($svc->updatePlacementLayFlat($room, $id, false));
        $this->assertSame(0, $svc->getWalkthroughStops($room)[0]['lay_flat']);
    }

    public function test_a_visitor_cannot_change_it(): void
    {
        $svc = new ExhibitionSpaceService;
        $slug = $svc->getById($svc->create(['name' => 'Flat room '.uniqid()]))->slug;

        $response = $this->postJson('/exhibition-space/'.$slug.'/builder/lay-flat', ['placement_id' => 1, 'on' => true]);

        $this->assertContains($response->status(), [401, 403, 419]);
    }
}
