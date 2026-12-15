<?php

/**
 * A package's dropdown seed must not stop a new site from being set up:
 * composer starts the application before the database exists, and the cache
 * is a database table by default.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Services\PackageInstaller;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeedWithoutDatabaseTest extends TestCase
{
    public function test_an_unreachable_cache_does_not_stop_the_application(): void
    {
        config(['database.connections.none' => ['driver' => 'sqlite', 'database' => '/nonexistent/none.sqlite', 'prefix' => '']]);
        config(['cache.stores.none' => ['driver' => 'database', 'connection' => 'none', 'table' => 'cache']]);
        config(['cache.default' => 'none']);
        try {
            Cache::get('anything');
            $this->fail('the cache should be unreachable in this test');
        } catch (\Illuminate\Database\QueryException) {
            // as on a site that is still being installed
        }
        PackageInstaller::seedDropdownsOnce(base_path('packages/ahg-loan'), 'loan');
        $this->addToAssertionCount(1);
    }
}
