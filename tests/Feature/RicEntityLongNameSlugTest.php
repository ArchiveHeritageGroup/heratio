<?php

/**
 * A RiC entity with a name longer than the slug column still saves: the slug
 * is cut to fit (30 December 2026, a migrated catalogue's place terms stopped
 * the migration). Two such names still get different slugs.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgRic\Services\RicEntityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RicEntityLongNameSlugTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_place_with_a_very_long_name_saves_with_a_slug_that_fits(): void
    {
        if (! Schema::hasTable('ric_place')) {
            $this->markTestSkipped('RiC places not installed.');
        }
        $name = 'Long place '.bin2hex(random_bytes(4)).' '.str_repeat('word ', 120);
        $svc = new RicEntityService('en');

        $first = $svc->createPlace(['name' => $name]);
        $second = $svc->createPlace(['name' => $name]);

        $a = (string) DB::table('slug')->where('object_id', $first)->value('slug');
        $b = (string) DB::table('slug')->where('object_id', $second)->value('slug');
        $this->assertNotSame('', $a);
        $this->assertLessThanOrEqual(255, strlen($b));
        $this->assertNotSame($a, $b);
        $this->assertStringEndsNotWith('-', $a);
    }
}
