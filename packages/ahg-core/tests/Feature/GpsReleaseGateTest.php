<?php

/**
 * GpsReleaseGateTest - Heratio
 *
 * Coordinates leave the archive only after a person cleared them.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

declare(strict_types=1);

namespace Tests\Feature;

use AhgCore\Support\GpsReleaseGate;
use AhgOcfl\Metadata\DbEmbeddedMetadataPiiGate;
use AhgPrivacy\Services\PiiScanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GpsReleaseGateTest extends TestCase
{
    use DatabaseTransactions;

    private const DO = 987650001;

    private const IO = 987650000;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0'); // fixtures only, rolled back
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function finding(string $status, string $field = 'gps_latitude', int $do = self::DO): void
    {
        DB::table('ahg_pii_finding_embedded')->insert(['digital_object_id' => $do, 'pii_type' => 'gps_coordinate',
            'source_table' => 'digital_object_metadata', 'source_field' => $field, 'source_value' => '-25.7',
            'resolution_status' => $status, 'scanned_at' => now()]);
    }

    public function test_only_a_fully_cleared_location_is_released(): void
    {
        $this->assertFalse(GpsReleaseGate::released([]), 'no file');
        $this->assertFalse(GpsReleaseGate::released(self::DO), 'not reviewed');

        foreach (['pending', 'escalated', 'redacted', 'something-new'] as $status) {
            DB::table('ahg_pii_finding_embedded')->where('digital_object_id', self::DO)->delete();
            $this->finding($status);
            $this->assertFalse(GpsReleaseGate::released(self::DO), $status);
        }

        DB::table('ahg_pii_finding_embedded')->where('digital_object_id', self::DO)->delete();
        $this->finding('cleared');
        $this->assertTrue(GpsReleaseGate::released(self::DO));
        $this->assertFalse(GpsReleaseGate::released([self::DO, self::DO + 1]), 'the second file is unreviewed');

        $this->finding('pending', 'gps_longitude');
        $this->assertFalse(GpsReleaseGate::released(self::DO), 'half cleared');
    }

    public function test_strip_removes_locations_at_any_depth_and_keeps_the_rest(): void
    {
        $this->assertSame(
            ['Make' => 'Nikon', 'exif' => ['ISO' => 100]],
            GpsReleaseGate::strip(['Make' => 'Nikon', 'GPSPosition' => 'x', 'exif' => ['exif:GPSLatitude' => 1, 'ISO' => 100], 'gps' => ['latitude' => 1]])
        );
    }

    public function test_the_preservation_package_carries_only_a_cleared_location(): void
    {
        $gate = new DbEmbeddedMetadataPiiGate;
        $urn = 'urn:heratio:io:'.self::IO;
        $block = ['exif' => ['Make' => 'Nikon', 'GPSLatitude' => '-25.7']];
        $without = ['exif' => ['Make' => 'Nikon']];

        $this->assertSame($without, $gate->redact('not-resolvable', $block));
        $this->assertSame($without, $gate->redact($urn, $block), 'no files');

        DB::table('digital_object')->insert(['id' => self::DO, 'object_id' => self::IO, 'name' => 'a.jpg', 'path' => '/x/']);
        $this->assertSame($without, $gate->redact($urn, $block), 'not reviewed');

        $this->finding('cleared');
        $this->assertSame($block, $gate->redact($urn, $block));
    }

    public function test_a_changed_location_needs_a_new_review(): void
    {
        $this->finding('cleared');
        $scan = fn (string $value) => (new PiiScanService('gdpr'))->persistEmbeddedFindings(self::DO, [[
            'value' => $value, 'pii_type' => 'gps_coordinate', 'confidence' => 0.95,
            'source_table' => 'digital_object_metadata', 'source_column' => 'gps_latitude']]);

        $scan('-25.70000000');
        $this->assertTrue(GpsReleaseGate::released(self::DO), 'same location, clearance stands');
        $scan('-33.9');
        $this->assertFalse(GpsReleaseGate::released(self::DO));
    }
}
