<?php

/**
 * BotCheckTest - /_hb/verify accepts only a proof of work for the caller's own IP and the
 * current hour, and sets the cookie the nginx secure_link check expects.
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

use Tests\TestCase;

class BotCheckTest extends TestCase
{
    private const IP = '198.51.100.23';

    protected function setUp(): void
    {
        parent::setUp();
        config(['heratio.bot_check' => ['secret' => 'test-secret', 'bits' => 8, 'ttl' => 3600, 'ip_header' => 'X-Real-IP']]);
    }

    private function solve(string $ip, string $hour): int
    {
        for ($n = 0; ; $n++) {
            if (hash('sha256', "hb|{$ip}|{$hour}|{$n}", true)[0] === "\0") {
                return $n;
            }
        }
    }

    private function verify(int $n, string $hour, string $ip = self::IP)
    {
        return $this->withHeaders(['X-Real-IP' => $ip])->get("/_hb/verify?n={$n}&t={$hour}");
    }

    public function test_valid_work_sets_the_cookie_nginx_checks(): void
    {
        $hour = gmdate('YmdH');
        $res = $this->verify($this->solve(self::IP, $hour), $hour);
        $res->assertStatus(204);

        $cookies = [];
        foreach ($res->headers->getCookies() as $c) {
            $cookies[$c->getName()] = $c->getValue();
        }
        $expected = rtrim(strtr(base64_encode(md5($cookies['hb_exp'].self::IP.' test-secret', true)), '+/', '-_'), '=');
        $this->assertSame($expected, $cookies['hb_sig']);
    }

    public function test_work_for_another_ip_or_an_old_hour_is_refused(): void
    {
        $hour = gmdate('YmdH');
        $this->verify($this->solve('203.0.113.9', $hour), $hour)->assertStatus(403);

        $old = gmdate('YmdH', time() - 3 * 3600);
        $this->verify($this->solve(self::IP, $old), $old)->assertStatus(403);
    }

    public function test_off_without_a_secret(): void
    {
        config(['heratio.bot_check.secret' => '']);
        $this->verify(1, gmdate('YmdH'))->assertStatus(404);
    }
}
