<?php

/**
 * SsrfGuard - Service for Heratio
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

namespace AhgCore\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * #1395(C) - one shared SSRF guard for every outbound fetch. Mirrors the
 * already-correct HarvestClient logic and closes the systemic gaps: hosts are
 * resolved (A + AAAA) and EVERY resolved IP is checked against private /
 * reserved / loopback / link-local ranges (not just IP literals), cloud-metadata
 * endpoints are blocked by name, and numeric-integer host bypasses are
 * normalised. Callers must additionally disable redirect-following (a 30x to a
 * private IP would otherwise re-open the hole) - use safeHttpOptions().
 *
 * Fail-closed: a URL that cannot be proven safe is rejected.
 */
class SsrfGuard
{
    private const BLOCKED_HOSTS = [
        '169.254.169.254', 'metadata.google.internal', 'metadata.internal', 'metadata',
    ];

    /** True if the URL is safe to fetch (no exception). */
    public function isSafeUrl(string $url): bool
    {
        try {
            $this->assertSafeUrl($url);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Throw \RuntimeException unless $url is a public http/https endpoint whose
     * every resolved IP is a public address.
     */
    public function assertSafeUrl(string $url): void
    {
        $this->validatedIps($url);
    }

    /**
     * Audit H-16: validate $url and return curl CURLOPT_RESOLVE entries
     * ("host:port:ip,...") that pin the connection to the IPs just checked,
     * so a DNS answer that changes between the check and the connect
     * (rebinding) cannot send the request to a private address. Empty for
     * an IP-literal host, which involves no DNS lookup.
     *
     * @return string[]
     */
    public function pin(string $url): array
    {
        $ips = $this->validatedIps($url);
        $parts = parse_url($url);
        $host = strtolower(trim((string) $parts['host'], '[]'));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [];
        }
        $port = (int) ($parts['port'] ?? (strtolower((string) $parts['scheme']) === 'https' ? 443 : 80));
        $addrs = array_map(fn ($ip) => str_contains($ip, ':') ? '['.$ip.']' : $ip, array_values(array_unique($ips)));

        return [$host.':'.$port.':'.implode(',', $addrs)];
    }

    /**
     * Raw curl options for a guarded fetch of $url: validated, pinned to the
     * checked IPs, redirects off. Use with curl_setopt_array().
     *
     * @return array<int,mixed>
     */
    public function curlOptions(string $url): array
    {
        return [CURLOPT_RESOLVE => $this->pin($url), CURLOPT_FOLLOWLOCATION => false];
    }

    /** @return string[] every resolved IP, all checked public */
    private function validatedIps(string $url): array
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            throw new \RuntimeException('URL has no resolvable host.');
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new \RuntimeException('Only http/https URLs are permitted.');
        }

        $host = strtolower($parts['host']);
        if (in_array($host, self::BLOCKED_HOSTS, true)) {
            throw new \RuntimeException('Blocked host: '.$host);
        }

        $ips = $this->resolveIps(trim($host, '[]'));
        foreach ($ips as $ip) {
            // An IPv4-mapped IPv6 address (::ffff:127.0.0.1) is checked as the
            // IPv4 address it carries.
            $check = preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m) ? $m[1] : $ip;
            if (filter_var($check, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \RuntimeException('URL resolves to a private/reserved IP: '.$ip);
            }
        }

        return $ips;
    }

    /**
     * Guzzle/Http options that must accompany a guarded fetch: never follow
     * redirects (a 30x could rebind to a private IP after the check). Given
     * the URL, the options also validate it and pin the connection to the
     * checked IPs (audit H-16); every caller should pass it.
     *
     * @return array<string,mixed>
     */
    public function safeHttpOptions(?string $url = null): array
    {
        $opts = ['allow_redirects' => false];
        if ($url !== null) {
            $opts['curl'] = [CURLOPT_RESOLVE => $this->pin($url)];
        }

        return $opts;
    }

    /**
     * Audit H-16: a Laravel Http request for $url - validated, pinned to the
     * checked IPs, redirects off. Throws \RuntimeException when $url is not
     * safe, before anything is sent.
     */
    public function http(string $url): PendingRequest
    {
        return Http::withOptions($this->safeHttpOptions($url));
    }

    /**
     * Audit H-16: GET $url and follow at most $maxRedirects redirects, each
     * hop validated and pinned again, so a 30x can never lead to a private
     * address. $build adds timeouts / headers to every hop's request.
     */
    public function get(string $url, array $query = [], ?\Closure $build = null, int $maxRedirects = 3): Response
    {
        for ($hop = 0; ; $hop++) {
            $req = $this->http($url);
            if ($build !== null) {
                $req = $build($req);
            }
            $resp = $req->get($url, $hop === 0 && $query !== [] ? $query : null);
            $location = trim((string) $resp->header('Location'));
            if (! $resp->redirect() || $location === '' || $hop >= $maxRedirects) {
                return $resp;
            }
            $url = $this->absoluteLocation($url, $location);
        }
    }

    /** Resolve a Location header against the URL that returned it. */
    private function absoluteLocation(string $base, string $location): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location)) {
            return $location; // absolute (any scheme: the next hop's check rejects non-http)
        }
        $p = parse_url($base);
        if (str_starts_with($location, '//')) {
            return $p['scheme'].':'.$location;
        }
        $origin = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/') ?: '/';

        return $origin.$dir.$location;
    }

    /**
     * Resolve a host to the set of IPs curl could connect to. Handles IP
     * literals, integer/decimal hosts (a documented bypass), and A + AAAA
     * records. Throws if nothing resolves (fail-closed).
     *
     * Protected so a test can substitute a resolver.
     *
     * @return string[]
     */
    protected function resolveIps(string $host): array
    {
        // Literal IP (v4 or v6)
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        // Decimal-integer host (e.g. http://2130706433/ == 127.0.0.1) - a
        // classic private-range bypass. Normalise and check the literal.
        if (ctype_digit($host)) {
            $ip = long2ip((int) $host);
            if ($ip !== false) {
                return [$ip];
            }
            throw new \RuntimeException('Unresolvable numeric host.');
        }

        $ips = @gethostbynamel($host) ?: [];
        foreach ((@dns_get_record($host, DNS_AAAA) ?: []) as $rec) {
            if (! empty($rec['ipv6'])) {
                $ips[] = $rec['ipv6'];
            }
        }

        if (empty($ips)) {
            throw new \RuntimeException('Host does not resolve: '.$host);
        }

        return $ips;
    }
}
