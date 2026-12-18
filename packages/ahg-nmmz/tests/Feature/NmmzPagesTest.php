<?php

/**
 * Heratio - NMMZ monument, antiquity and site record pages and the reports
 * page show the stored record instead of placeholder text.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio, licensed under the GNU AGPL v3 or later.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class NmmzPagesTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['nmmz_monument', 'nmmz_monument_category', 'nmmz_monument_inspection', 'nmmz_antiquity', 'nmmz_archaeological_site'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("NMMZ table {$table} is missing");
            }
        }
        $this->userId = (int) $this->signInAsAdmin()->id;
    }

    public function test_monument_page_shows_record_and_inspections(): void
    {
        $categoryId = DB::table('nmmz_monument_category')->insertGetId([
            'code' => 'TSTCAT'.random_int(100, 999), 'name' => 'Test Category Kopje', 'created_at' => now(),
        ]);
        $id = DB::table('nmmz_monument')->insertGetId([
            'monument_number' => 'MON-TEST-4411', 'category_id' => $categoryId, 'name' => 'Hilltop Enclosure Test',
            'description' => 'Dry stone walling fixture', 'historical_significance' => 'Fixture significance text',
            'province' => 'Masvingo', 'district' => 'Fixture District', 'gps_latitude' => -20.2674, 'gps_longitude' => 30.9338,
            'legal_status' => 'gazetted', 'gazette_date' => '1999-04-01', 'condition_rating' => 'good', 'status' => 'active',
            'protection_level' => 'national', 'ownership_type' => 'state', 'created_by' => $this->userId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('nmmz_monument_inspection')->insert([
            'monument_id' => $id, 'inspection_date' => '2026-03-15', 'inspector_name' => 'Inspector Fixture Moyo',
            'condition_rating' => 'fair', 'notes' => 'Wall collapse on north face', 'created_at' => now(),
        ]);

        $this->get(route('nmmz.monument.view', $id))
            ->assertOk()
            ->assertSee('MON-TEST-4411')
            ->assertSee('Hilltop Enclosure Test')
            ->assertSee('Test Category Kopje')
            ->assertSee('Fixture significance text')
            ->assertSee('Fixture District')
            ->assertSee('Gazetted')
            ->assertSee('1 April 1999')
            ->assertSee('Inspector Fixture Moyo')
            ->assertSee('Wall collapse on north face')
            ->assertSee('15 Mar 2026')
            ->assertDontSee('Content for')
            ->assertDontSee('No records found.');
    }

    public function test_antiquity_page_shows_record(): void
    {
        $id = DB::table('nmmz_antiquity')->insertGetId([
            'registration_number' => 'ANT-TEST-7720', 'name' => 'Soapstone Bird Fixture', 'object_type' => 'sculpture',
            'material' => 'Soapstone', 'description' => 'Carved bird fixture', 'dimensions' => '40 x 10 cm',
            'estimated_age_years' => 650, 'provenance' => 'Fixture provenance chain', 'find_location' => 'Fixture valley',
            'current_location' => 'Fixture store room', 'estimated_value' => 12500, 'condition_rating' => 'fair',
            'status' => 'in_collection', 'created_by' => $this->userId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('nmmz.antiquity.view', $id))
            ->assertOk()
            ->assertSee('ANT-TEST-7720')
            ->assertSee('Soapstone Bird Fixture')
            ->assertSee('Fixture provenance chain')
            ->assertSee('Fixture store room')
            ->assertSee('650')
            ->assertSee('$12,500.00')
            ->assertSee('In collection')
            ->assertSee(route('nmmz.permit.create', ['antiquity_id' => $id]), false)
            ->assertDontSee('Content for');
    }

    public function test_site_page_shows_record(): void
    {
        $id = DB::table('nmmz_archaeological_site')->insertGetId([
            'site_number' => 'SITE-TEST-3301', 'name' => 'Rock Shelter Fixture', 'site_type' => 'rock_art',
            'period' => 'Later Stone Age', 'description' => 'Painted shelter fixture', 'research_potential' => 'high',
            'province' => 'Matabeleland South', 'district' => 'Fixture Hills', 'discovery_date' => '1987-06-20',
            'discovered_by' => 'Fixture Survey Team', 'protection_status' => 'at_risk', 'created_by' => $this->userId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('nmmz.site.view', $id))
            ->assertOk()
            ->assertSee('SITE-TEST-3301')
            ->assertSee('Rock Shelter Fixture')
            ->assertSee('Rock art')
            ->assertSee('Later Stone Age')
            ->assertSee('Fixture Hills')
            ->assertSee('20 June 1987')
            ->assertSee('Fixture Survey Team')
            ->assertSee('At risk')
            ->assertDontSee('Content for');
    }

    public function test_missing_records_return_404(): void
    {
        $this->get(route('nmmz.monument.view', 999999999))->assertNotFound();
        $this->get(route('nmmz.antiquity.view', 999999999))->assertNotFound();
        $this->get(route('nmmz.site.view', 999999999))->assertNotFound();
    }

    public function test_reports_page_lists_reports_with_working_links(): void
    {
        $this->get(route('nmmz.reports'))
            ->assertOk()
            ->assertSee('National Monuments Report')
            ->assertSee('Antiquities Inventory')
            ->assertSee('Export Permits Summary')
            ->assertSee('Archaeological Sites Report')
            ->assertSee('HIA Summary Report')
            ->assertSee('Compliance Overview')
            ->assertSee(route('nmmz.monuments'), false)
            ->assertSee(route('nmmz.hia'), false)
            ->assertDontSee('Content for');
    }

    public function test_create_forms_save_a_numbered_record(): void
    {
        $year = date('Y');
        foreach ([
            ['nmmz.monument.create', 'nmmz_monument', 'monument_number', 'NM'],
            ['nmmz.antiquity.create', 'nmmz_antiquity', 'registration_number', 'ANT'],
            ['nmmz.site.create', 'nmmz_archaeological_site', 'site_number', 'SITE'],
        ] as [$route, $table, $column, $prefix]) {
            $name = 'Created via form '.$prefix;
            $this->post(route($route), ['name' => $name])->assertRedirect();
            $row = DB::table($table)->where('name', $name)->first();
            $this->assertNotNull($row, $table);
            $this->assertMatchesRegularExpression('/^'.$prefix.'-'.$year.'-\d{4}$/', $row->$column);
            $this->assertSame((int) auth()->id(), (int) $row->created_by);

            $this->post(route($route), ['name' => $name.' again'])->assertRedirect();
            $next = DB::table($table)->where('name', $name.' again')->value($column);
            $this->assertNotSame($row->$column, $next, 'numbers must not repeat');

            $this->post(route($route), ['name' => ''])->assertSessionHasErrors('name');
        }
    }
}
