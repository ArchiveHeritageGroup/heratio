<?php

/**
 * CrossSiteWritesTest - the routes that skip the CSRF token refuse writes
 * another website sent, and still accept the site's own pages and scripts.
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

use App\Models\User;
use Tests\TestCase;

class CrossSiteWritesTest extends TestCase
{
    private const EXEMPT_WRITES = [
        ['POST', '/api/annotations'],
        ['PUT', '/api/annotations/00000000-0000-0000-0000-000000000000'],
        ['DELETE', '/api/annotations/00000000-0000-0000-0000-000000000000'],
        ['POST', '/informationobject/some-record/upload'],
        ['POST', '/informationobject/some-record/multiFileUpload/store'],
        ['POST', '/informationobject/some-record/findingaid/upload'],
        ['POST', '/publish-request'],
    ];

    public function test_writes_from_another_site_are_refused(): void
    {
        // A forged write rides on the victim's session, so sign in.
        $victim = new User;
        $victim->id = 424299;
        $this->actingAs($victim);

        foreach (self::EXEMPT_WRITES as [$method, $uri]) {
            foreach ([
                ['HTTP_ORIGIN' => 'https://evil.example'],
                ['HTTP_SEC_FETCH_SITE' => 'cross-site'],
                ['HTTP_ORIGIN' => 'null'],
            ] as $headers) {
                $this->call($method, $uri, [], [], [], $headers + ['HTTP_ACCEPT' => 'application/json'])
                    ->assertStatus(403)
                    ->assertJson(['message' => 'Cross-site request refused.']);
            }
        }
    }

    public function test_the_sites_own_pages_and_non_browser_clients_pass_the_check(): void
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
        foreach (self::EXEMPT_WRITES as [$method, $uri]) {
            foreach ([
                ['HTTP_ORIGIN' => 'http://'.$host, 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
                [],
            ] as $headers) {
                $status = $this->call($method, 'http://'.$host.$uri, [], [], [], $headers + ['HTTP_ACCEPT' => 'application/json'])->getStatusCode();
                // Whatever the route itself answers (sign-in, validation, not
                // found), it is not this check's refusal.
                $this->assertNotSame(403, $status, "$method $uri was refused as cross-site");
            }
        }
    }
}
