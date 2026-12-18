<?php

/**
 * The GIS endpoints return JSON spatial search results across every place
 * Heratio keeps coordinates. They used to be placeholder pages.
 */

namespace AhgGis\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpatialSearchTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();
        $now = now();

        // An archival description with a geolocation near Harare.
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'Harare survey maps GT']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'gis-test-'.$io]);
        DB::table('ahg_io_geolocation')->insert(['information_object_id' => $io, 'latitude' => -17.8292, 'longitude' => 31.0522]);

        // An archaeological site about 290 km south of Harare, with no linked description.
        DB::table('nmmz_archaeological_site')->insert(['site_number' => 'SITE-GT-0001', 'name' => 'Great Enclosure GT', 'gps_latitude' => -20.2674, 'gps_longitude' => 30.9338, 'site_type' => 'settlement', 'created_by' => 1, 'created_at' => $now, 'updated_at' => $now]);

        // A repository contact far away, in Cape Town.
        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('actor')->insert(['id' => $actor, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $actor, 'culture' => 'en', 'authorized_form_of_name' => 'Cape Archive GT']);
        DB::table('contact_information')->insert(['actor_id' => $actor, 'latitude' => -33.9249, 'longitude' => 18.4241, 'source_culture' => 'en', 'created_at' => $now, 'updated_at' => $now]);
    }

    public function test_bounding_box_finds_places_from_every_source_inside_it(): void
    {
        $json = $this->getJson(route('ahggis.bbox', ['lat_min' => -21, 'lat_max' => -17, 'lng_min' => 30, 'lng_max' => 32]))->assertOk()->json();
        $titles = array_column($json['results'], 'title');
        $this->assertContains('Harare survey maps GT', $titles);
        $this->assertContains('Great Enclosure GT', $titles);
        $this->assertNotContains('Cape Archive GT', $titles);
        $this->assertSame($json['count'], count($json['results']));

        // North to south.
        $this->assertSame('Harare survey maps GT', $json['results'][0]['title']);

        $only = $this->getJson(route('ahggis.bbox', ['lat_min' => -21, 'lat_max' => -17, 'lng_min' => 30, 'lng_max' => 32, 'sources' => 'nmmz']))->json('results');
        $this->assertSame(['nmmz'], array_values(array_unique(array_column($only, 'source'))));

        $this->getJson(route('ahggis.bbox'))->assertStatus(400)->assertJson(['error' => 'lat_min and lat_max are required']);
    }

    public function test_radius_returns_nearest_first_with_distance(): void
    {
        $json = $this->getJson(route('ahggis.radius', ['lat' => -17.83, 'lng' => 31.05, 'radius' => 400]))->assertOk()->json();
        $titles = array_column($json['results'], 'title');
        $this->assertContains('Great Enclosure GT', $titles);
        $this->assertNotContains('Cape Archive GT', $titles);
        $this->assertSame('Harare survey maps GT', $json['results'][0]['title']);
        $this->assertLessThan(1, $json['results'][0]['distance_km']);

        $near = $this->getJson(route('ahggis.radius', ['lat' => -17.83, 'lng' => 31.05, 'radius' => 50]))->json('results');
        $this->assertNotContains('Great Enclosure GT', array_column($near, 'title'));

        $this->getJson(route('ahggis.radius', ['lat' => -17.83, 'lng' => 31.05, 'radius' => 0]))->assertStatus(400);
        $this->getJson(route('ahggis.radius'))->assertStatus(400);
    }

    public function test_geojson_is_a_feature_collection(): void
    {
        $response = $this->get(route('ahggis.geojson'))->assertOk();
        $this->assertStringContainsString('application/geo+json', $response->headers->get('Content-Type'));
        $json = $response->json();
        $this->assertSame('FeatureCollection', $json['type']);
        $harare = collect($json['features'])->firstWhere('properties.title', 'Harare survey maps GT');
        $this->assertNotNull($harare);
        $this->assertSame([31.0522, -17.8292], $harare['geometry']['coordinates']);
        $this->assertSame('record', $harare['properties']['source']);
        $this->assertStringStartsWith('gis-test-', $harare['properties']['slug']);
    }

    public function test_guests_cannot_query(): void
    {
        auth()->logout();
        $this->get(route('ahggis.geojson'))->assertRedirect();
    }
}
