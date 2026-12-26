<?php

namespace Tests\Feature;

use AhgAuthorityResolution\Services\Lookup\Adapters\GeoNamesAdapter;
use AhgAuthorityResolution\Services\Lookup\Adapters\WikidataAdapter;
use AhgTermTaxonomy\Services\PlaceService;
use AhgTermTaxonomy\Services\TermService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1847: a place is one model (term + RiC place in step), is found by
 * any of its names, takes an authority match only when the archivist accepts
 * it, shows its name at the record's date, and exports names, dates and URI.
 */
class Places1847Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function placeTerm(string $name): array
    {
        $slug = (new TermService)->create(['taxonomy_id' => 42, 'name' => $name], 'en');

        return [(int) DB::table('slug')->where('slug', $slug)->value('object_id'), $slug];
    }

    public function test_the_term_and_its_ric_place_are_one_model(): void
    {
        [$id] = $this->placeTerm('QA Riverside 1847');
        $svc = new PlaceService('en');
        $ric = $svc->ricPlace($id);
        $this->assertNotNull($ric, 'creating a place term makes its RiC place');
        $this->assertSame('QA Riverside 1847', DB::table('ric_place_i18n')->where('id', $ric->id)->value('name'));

        (new TermService)->update($id, ['name' => 'QA Riverside Town 1847'], 'en');
        $this->assertSame('QA Riverside Town 1847', DB::table('ric_place_i18n')->where('id', $ric->id)->value('name'), 'renaming the term renames the place');

        (new TermService)->delete($id);
        $this->assertFalse(DB::table('ric_place')->where('id', $ric->id)->exists(), 'deleting the term removes the place');
    }

    public function test_a_place_is_found_by_a_former_name_and_shows_the_name_of_its_time(): void
    {
        $this->signInAsAdmin();
        [$id, $slug] = $this->placeTerm('QA Newtown 1847');
        $this->post(route('term.place.names.add', $slug), ['name' => 'QA Oldvale 1847', 'name_type' => 'former', 'language' => 'en', 'start_date' => '1850-01-01', 'end_date' => '1950-12-31'])
            ->assertRedirect(route('term.place', $slug));
        $this->post(route('term.place.names.add', $slug), ['name' => 'QA Bad', 'start_date' => '1990-01-01', 'end_date' => '1980-01-01'])
            ->assertSessionHasErrors('end_date');

        $this->get(route('term.browse', ['taxonomy' => 42, 'subquery' => 'QA Oldvale 1847']))->assertOk()->assertSee('QA Newtown 1847');
        $this->get(route('term.browse', ['taxonomy' => 42, 'subquery' => 'QA Newtown 1847']))->assertOk()->assertSee('QA Newtown 1847');

        $svc = new PlaceService('en');
        $this->assertSame('QA Oldvale 1847', $svc->nameAt($id, '1901'));
        $this->assertSame('QA Newtown 1847', $svc->nameAt($id, '2001-05-05'));

        // A record dated 1901 with this place as an access point.
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'QA 1901 letter']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'qa-place-io-'.$io]);
        $ev = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('event')->insert(['id' => $ev, 'object_id' => $io, 'type_id' => 111, 'start_date' => '1901-03-01', 'source_culture' => 'en']);
        $otr = (int) DB::table('object')->insertGetId(['class_name' => 'QubitObjectTermRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('object_term_relation')->insert(['id' => $otr, 'object_id' => $io, 'term_id' => $id]);
        $this->get(url('/qa-place-io-'.$io))->assertOk()->assertSee('QA Newtown 1847')->assertSee('then: QA Oldvale 1847');

        // Dated hierarchy.
        [$district] = $this->placeTerm('QA District 1847');
        $this->post(route('term.place.parents.add', $slug), ['parent_term_id' => $district, 'start_date' => '1900-01-01', 'end_date' => '1960-01-01'])->assertRedirect();
        $this->get(route('term.place', $slug))->assertOk()->assertSee('QA District 1847')->assertSee('1960-01-01');

        // RiC: names with dates.
        $ric = app(\AhgRic\Services\RicSerializationService::class)->serializePlace((int) $svc->ricPlace($id)->id);
        $former = collect($ric['rico:hasOrHadPlaceName'])->firstWhere('rico:textualValue', 'QA Oldvale 1847');
        $this->assertSame('former', $former['rico:type']);
        $this->assertSame('1850-01-01', $former['rico:beginningDate']['@value']);
        $this->assertSame('QA District 1847', collect($ric['rico:isOrWasPartOf'])->last()['rico:name']);
    }

    public function test_a_geonames_match_is_written_only_when_accepted(): void
    {
        $this->signInAsAdmin();
        [$id, $slug] = $this->placeTerm('QA Stellenbosch 1847');
        $this->app->instance(GeoNamesAdapter::class, new class extends GeoNamesAdapter {
            public function search(string $query, string $entityType, int $limit = 5): array
            {
                return [['source' => 'geonames', 'external_id' => '3361025', 'external_uri' => 'https://www.geonames.org/3361025',
                    'authorized_name' => 'Stellenbosch', 'fields' => ['latitude' => '-33.93462', 'longitude' => '18.86676', 'country' => 'ZA']]];
            }
        });
        $this->app->instance(WikidataAdapter::class, new class extends WikidataAdapter {
            public function search(string $query, string $entityType, int $limit = 5): array
            {
                return [];
            }
        });

        $this->get(route('term.place', [$slug, 'q' => 'Stellenbosch']))->assertOk()->assertSee('https://www.geonames.org/3361025');
        $place = (new PlaceService('en'))->ricPlace($id);
        $this->assertNull($place->authority_uri, 'searching writes nothing');

        $this->post(route('term.place.match', $slug), ['source' => 'geonames', 'external_id' => '3361025', 'external_uri' => 'https://www.geonames.org/3361025',
            'authorized_name' => 'Stellenbosch', 'latitude' => '-33.93462', 'longitude' => '18.86676'])->assertRedirect();
        $this->post(route('term.place.match', $slug), ['source' => 'x', 'external_uri' => 'https://evil.example/1'])->assertSessionHasErrors('external_uri');

        $place = (new PlaceService('en'))->ricPlace($id);
        $this->assertSame('https://www.geonames.org/3361025', $place->authority_uri);
        $this->assertEqualsWithDelta(-33.93462, (float) $place->latitude, 0.00001);
        $this->assertTrue(DB::table('ahg_place_authority')->where('term_id', $id)->whereNotNull('accepted_by')->exists());

        $ric = app(\AhgRic\Services\RicSerializationService::class)->serializePlace((int) $place->id);
        $this->assertSame('https://www.geonames.org/3361025', $ric['owl:sameAs']['@id']);
    }
}
