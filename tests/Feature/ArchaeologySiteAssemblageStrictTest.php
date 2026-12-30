<?php

/**
 * ArchaeologySiteAssemblageStrictTest - the site assemblage summary must run
 * under MySQL strict mode (only_full_group_by), which config/database.php
 * turns on. It grouped by one expression and selected another, so every
 * archaeology site page returned a 500.
 *
 * The archaeology tables come from a migration, not database/core/*.sql, so
 * this skips where they are absent (CI) and runs on dev and next.
 */

namespace Tests\Feature;

use AhgArchaeology\Services\ArchaeologyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArchaeologySiteAssemblageStrictTest extends TestCase
{
    use DatabaseTransactions;

    public function test_assemblage_groups_by_material_under_strict_mode(): void
    {
        if (! class_exists(ArchaeologyService::class) || ! Schema::hasTable('archaeology_object') || ! Schema::hasTable('archaeology_site')) {
            $this->markTestSkipped('archaeology tables not installed here');
        }

        $mode = (string) DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', $mode, 'the test needs strict grouping to mean anything');

        $tag = 'asm-' . bin2hex(random_bytes(4));
        $siteId = DB::table('archaeology_site')->insertGetId(['site_number' => $tag]);
        foreach ([3, 2, 5] as $i => $count) {
            DB::table('archaeology_object')->insert([
                'accession_number' => "{$tag}-{$i}",
                'site_id' => $siteId,
                'item_count' => $count,
                'status' => 'active',
            ]);
        }

        $rows = app(ArchaeologyService::class)->siteAssemblage($siteId);

        $this->assertCount(1, $rows);
        $this->assertSame('Undetermined', $rows[0]->material);
        $this->assertSame(3, (int) $rows[0]->records);
        $this->assertSame(10, (int) $rows[0]->items);
    }
}
