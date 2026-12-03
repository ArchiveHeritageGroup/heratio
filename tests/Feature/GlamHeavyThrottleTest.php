<?php

/**
 * GlamHeavyThrottleTest - the browse print view and CSV export need sign-in by default
 * (heratio.guest_exports). When guests are allowed they are rate-limited: 3 a minute per
 * visitor IP, 10 a minute for all visitors together, per page.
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

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GlamHeavyThrottleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        // The routes read heratio.guest_exports when they load, so set it before the app boots.
        $guests = $this->name() !== 'test_guests_are_sent_to_sign_in_by_default';
        putenv('HERATIO_GUEST_EXPORTS='.($guests ? 'true' : 'false'));
        $_ENV['HERATIO_GUEST_EXPORTS'] = $_SERVER['HERATIO_GUEST_EXPORTS'] = $guests ? 'true' : 'false';
        parent::setUp();
        config(['cache.default' => 'array']);
        Cache::flush();
    }

    private function fromIp(string $ip, string $route): int
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->get(route($route, ['limit' => 1]))->getStatusCode();
    }

    protected function tearDown(): void
    {
        putenv('HERATIO_GUEST_EXPORTS');
        unset($_ENV['HERATIO_GUEST_EXPORTS'], $_SERVER['HERATIO_GUEST_EXPORTS']);
        parent::tearDown();
    }

    public function test_guests_are_sent_to_sign_in_by_default(): void
    {
        foreach (['glam.export.csv', 'glam.print'] as $route) {
            $this->assertSame(302, $this->fromIp('203.0.113.7', $route));
        }
    }

    public function test_one_visitor_gets_three_exports_a_minute(): void
    {
        foreach (range(1, 3) as $i) {
            $this->assertSame(200, $this->fromIp('203.0.113.5', 'glam.export.csv'));
        }
        $this->assertSame(429, $this->fromIp('203.0.113.5', 'glam.export.csv'));
    }

    public function test_visitors_from_many_ips_share_ten_prints_a_minute(): void
    {
        foreach (range(1, 10) as $i) {
            $this->assertSame(200, $this->fromIp('198.51.100.'.$i, 'glam.print'));
        }
        $this->assertSame(429, $this->fromIp('198.51.100.99', 'glam.print'));
        // the CSV export has its own budget
        $this->assertSame(200, $this->fromIp('198.51.100.99', 'glam.export.csv'));
    }
}
