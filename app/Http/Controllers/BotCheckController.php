<?php

/**
 * BotCheckController - the server half of the edge bot check for expensive public pages
 * (faceted browse, print, CSV export).
 *
 * nginx serves the challenge page itself (deploy/nginx/heratio-bot-check/). The browser finds
 * a nonce so that sha256("hb|<its IP>|<hour>|<nonce>") starts with N zero bits, then calls
 * /_hb/verify. When the work checks out, this sets two cookies that nginx verifies on every
 * guarded request with secure_link, without asking PHP again:
 *   hb_exp = expiry (unix time)
 *   hb_sig = base64url(md5("<hb_exp><client IP> <secret>")), unpadded
 * A crawler that rotates IP addresses has to do the work again for each address.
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

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BotCheckController extends Controller
{
    public function verify(Request $request): Response
    {
        $cfg = config('heratio.bot_check');
        $secret = (string) ($cfg['secret'] ?? '');
        abort_if($secret === '', 404);

        $ip = self::clientIp($request, (string) ($cfg['ip_header'] ?? ''));
        $nonce = (string) $request->query('n', '');
        $hour = (string) $request->query('t', '');
        $now = time();
        // The hour the page started in: this one, or the one before for a solve that spans the hour.
        $hours = [gmdate('YmdH', $now), gmdate('YmdH', $now - 3600)];

        if ($nonce === '' || strlen($nonce) > 32 || ! in_array($hour, $hours, true)
            || ! self::enoughZeroBits(hash('sha256', "hb|{$ip}|{$hour}|{$nonce}", true), (int) ($cfg['bits'] ?? 16))) {
            return response('', 403)->header('Cache-Control', 'no-store');
        }

        $exp = $now + max(300, (int) ($cfg['ttl'] ?? 86400));
        $sig = rtrim(strtr(base64_encode(md5("{$exp}{$ip} {$secret}", true)), '+/', '-_'), '=');
        $attrs = '; Path=/; Max-Age='.($exp - $now).'; HttpOnly; SameSite=Lax'.($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https' ? '; Secure' : '');

        return response('', 204)
            ->header('Cache-Control', 'no-store')
            ->header('Set-Cookie', "hb_exp={$exp}{$attrs}", false)
            ->header('Set-Cookie', "hb_sig={$sig}{$attrs}", false);
    }

    /** The client address nginx sees: from the configured header (set by the front proxy), else the socket. */
    public static function clientIp(Request $request, string $header): string
    {
        $v = $header !== '' ? trim((string) $request->header($header)) : '';

        return filter_var($v, FILTER_VALIDATE_IP) ? $v : (string) $request->server('REMOTE_ADDR');
    }

    public static function enoughZeroBits(string $digest, int $bits): bool
    {
        $bits = max(1, min(32, $bits));
        $full = intdiv($bits, 8);
        for ($i = 0; $i < $full; $i++) {
            if ($digest[$i] !== "\0") {
                return false;
            }
        }
        $rest = $bits % 8;

        return $rest === 0 || (ord($digest[$full]) >> (8 - $rest)) === 0;
    }
}
