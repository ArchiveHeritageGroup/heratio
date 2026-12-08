<?php

/**
 * Provenance entered at /{slug}/provenance (provenance_entry) did not show on
 * gallery or museum record pages, only on archival descriptions.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProvenanceOnArtworkPagesTest extends TestCase
{
    use DatabaseTransactions;

    private function record(string $type): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'PRV-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'ZZ provenance '.$type]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-prv-'.$id]);
        DB::table('display_object_config')->insert(['object_id' => $id, 'object_type' => $type]);
        DB::table('museum_metadata')->insert(['object_id' => $id]);
        \AhgCore\Support\StatusRow::put($id, 158, 160);
        DB::table('provenance_entry')->insert(['information_object_id' => $id, 'sequence' => 1, 'owner_name' => 'ZZ First Owner', 'start_date' => '1950', 'end_date' => '1970', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('provenance_entry')->insert(['information_object_id' => $id, 'sequence' => 2, 'owner_name' => 'ZZ Second Owner', 'start_date' => '1970', 'created_at' => now(), 'updated_at' => now()]);

        return [$id, 'zz-prv-'.$id];
    }

    public function test_gallery_and_museum_pages_show_the_provenance_chain(): void
    {
        [, $g] = $this->record('gallery');
        $this->get('/gallery/'.$g)->assertOk()->assertSee('Provenance &amp; Chain of Custody', false)->assertSeeInOrder(['ZZ First Owner', 'ZZ Second Owner']);
        [, $m] = $this->record('museum');
        $this->get('/museum/'.$m)->assertOk()->assertSee('ZZ First Owner')->assertSee('ZZ Second Owner');
    }
}
