<?php

namespace Tests\Feature;

use AhgCore\Services\DisclosureGate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The synthetic root description (id 1) was listed by /api/ric/v1/records while
 * /api/ric/v1/records/{slug} answered 404 for it (OpenRiC conformance check,
 * 28 Dec 2026). The shared published filter now excludes it, as allows() does.
 */
class RicRecordListRootTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_root_description_is_never_published_even_with_a_published_status(): void
    {
        if (! DB::table('information_object')->where('id', 1)->exists()) {
            $this->markTestSkipped('No root description in this database.');
        }
        // status.id is itself an object row (class table inheritance).
        $statusId = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $statusId, 'object_id' => 1, 'type_id' => DisclosureGate::STATUS_TYPE_PUBLICATION, 'status_id' => DisclosureGate::STATUS_PUBLISHED]);

        $gate = app(DisclosureGate::class);
        $listed = $gate->wherePublished(DB::table('information_object as io')->where('io.id', 1), 'io')->exists();

        $this->assertFalse($listed, 'The root description must not be listed.');
        $this->assertFalse($gate->allows(1), 'The root description must not be shown.');
    }

    public function test_the_ric_record_list_does_not_offer_the_root(): void
    {
        $ids = collect($this->getJson('/api/ric/v1/records?limit=200')->assertOk()->json('ric:items'))
            ->pluck('@id')->all();
        $rootSlug = DB::table('slug')->where('object_id', 1)->value('slug');

        if ($rootSlug !== null) {
            $this->assertNotContains(url('/informationobject/'.$rootSlug), $ids);
        }
        $this->assertTrue(true);
    }
}
