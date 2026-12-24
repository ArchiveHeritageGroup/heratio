<?php

/**
 * Heratio - two defects found while building Heratio 2.0 (heratio#1836, heratio#1837).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Jobs\GenerateMediaDerivativesJob;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MediaJobAndIiifCommandFixesTest extends TestCase
{
    /** heratio#1836: failed() wrote to digital_object columns that do not exist. */
    public function test_failed_media_job_does_not_write_to_digital_object(): void
    {
        $writes = [];
        // beforeExecuting sees the query even when it then fails, as the old write always did.
        DB::connection()->beforeExecuting(function (string $sql) use (&$writes) {
            if (preg_match('/^\s*update\s+`?digital_object`?/i', $sql)) {
                $writes[] = $sql;
            }
        });
        $job = (new \ReflectionClass(GenerateMediaDerivativesJob::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($job, 'masterId'))->setValue($job, 999999999);

        $job->failed(new \RuntimeException('test failure'));

        $this->assertSame([], $writes);
    }

    /** heratio#1837: iiif:change-backfill was never registered. */
    public function test_iiif_change_backfill_command_is_registered(): void
    {
        $this->assertArrayHasKey('iiif:change-backfill', Artisan::all());
    }
}
