<?php

/**
 * Heratio - RiC identifier resolver (openric.id-resolver).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicIdResolverTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * A RiC entity identifier opened in a browser lands on its page: the plural
     * type and the slug, as ric.entities.show expects. Before 16 Dec 2026 it
     * went to the singular type and numeric id, which 404ed for everyone.
     */
    public function test_an_entity_identifier_opens_its_page_and_its_json_ld(): void
    {
        $place = DB::table('object')->insertGetId(['class_name' => 'RicPlace', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ric_place')->insert(['id' => $place, 'source_culture' => 'en']);
        $slug = 'ric-place-resolver-test-'.$place;
        DB::table('slug')->insert(['object_id' => $place, 'slug' => $slug]);

        $this->get("/ric/place/{$place}")
            ->assertStatus(303)
            ->assertRedirect('/admin/ric/entities/places/'.$slug);

        $this->get("/ric/place/{$place}", ['Accept' => 'application/ld+json'])
            ->assertStatus(303)
            ->assertRedirect("/api/ric/v1/places/{$place}");
    }
}
