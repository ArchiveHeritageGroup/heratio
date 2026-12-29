<?php

/**
 * LdapClient over the PHP ldap extension (heratio#1474, heratio#1531).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace App\Auth\Ldap;

use Illuminate\Support\Facades\Log;

class NativeLdapClient implements LdapClient
{
    /** @var \LDAP\Connection|null */
    private $conn = null;

    public function connect(string $host, int $port, string $encryption): bool
    {
        if (! function_exists('ldap_connect')) {
            Log::warning('[ldap] the PHP ldap extension is not installed');

            return false;
        }
        $scheme = $encryption === 'ldaps' ? 'ldaps' : 'ldap';
        $conn = @ldap_connect($scheme.'://'.$host.':'.$port);
        if (! $conn) {
            return false;
        }
        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 10);
        if ($encryption === 'starttls' && ! @ldap_start_tls($conn)) {
            Log::warning('[ldap] StartTLS failed: '.ldap_error($conn));
            @ldap_unbind($conn);

            return false;
        }
        $this->conn = $conn;

        return true;
    }

    public function bind(string $dn, string $password): bool
    {
        return $this->conn !== null && $password !== '' && @ldap_bind($this->conn, $dn, $password);
    }

    public function search(string $baseDn, string $filter, array $attributes): array
    {
        if ($this->conn === null) {
            return [];
        }
        $res = @ldap_search($this->conn, $baseDn, $filter, $attributes, 0, 2);

        return $res ? $this->entries($res) : [];
    }

    public function read(string $dn, array $attributes): ?array
    {
        if ($this->conn === null) {
            return null;
        }
        $res = @ldap_read($this->conn, $dn, '(objectClass=*)', $attributes);

        return $res ? ($this->entries($res)[0] ?? null) : null;
    }

    public function close(): void
    {
        if ($this->conn !== null) {
            @ldap_unbind($this->conn);
            $this->conn = null;
        }
    }

    /** @return list<array<string, mixed>> */
    private function entries($res): array
    {
        $raw = @ldap_get_entries($this->conn, $res) ?: ['count' => 0];
        $out = [];
        for ($i = 0; $i < ($raw['count'] ?? 0); $i++) {
            $e = ['dn' => $raw[$i]['dn']];
            for ($j = 0; $j < ($raw[$i]['count'] ?? 0); $j++) {
                $attr = strtolower($raw[$i][$j]);
                $vals = $raw[$i][$attr] ?? [];
                unset($vals['count']);
                $e[$attr] = array_values($vals);
            }
            $out[] = $e;
        }

        return $out;
    }
}
