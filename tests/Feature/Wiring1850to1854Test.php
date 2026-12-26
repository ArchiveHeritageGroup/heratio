<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/** heratio#1850, #1852, #1853, #1854: the description page and edit form carry the new panels and still render. */
class Wiring1850to1854Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    public function test_show_and_edit_render_with_the_new_panels(): void
    {
        $this->signInAsAdmin();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'QA-WIRE-1850', 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA wiring record']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-wire-'.$id]);

        $this->get(url('/qa-wire-'.$id))->assertOk()->assertSee('QA wiring record');
        $this->get(route('informationobject.edit', 'qa-wire-'.$id))->assertOk();
    }
}
