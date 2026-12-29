<?php

/**
 * The directory calls LdapAuthenticator needs (heratio#1474, heratio#1531).
 * NativeLdapClient wraps the PHP ldap extension; tests bind a fake.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace App\Auth\Ldap;

interface LdapClient
{
    /** Open a connection; $encryption is starttls, ldaps or none. */
    public function connect(string $host, int $port, string $encryption): bool;

    /** Bind as $dn with $password. Never called with an empty password. */
    public function bind(string $dn, string $password): bool;

    /**
     * Entries under $baseDn matching $filter, each as attribute => list of values
     * (attribute names lower case), plus 'dn'.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $baseDn, string $filter, array $attributes): array;

    /** The entry at $dn, in the same shape as search(), or null. */
    public function read(string $dn, array $attributes): ?array;

    public function close(): void;
}
