<?php

/**
 * LDAP sign-in (heratio#1474 item 3, heratio#1531), decided by Dr Johan
 * Pieterse on 29 December 2026:
 *
 * - the directory proves the password; the person must already have an
 *   active Heratio account with the same email address (no account is
 *   created here);
 * - local Heratio passwords keep working, so the local administrator can
 *   always sign in when the directory is down.
 *
 * Two ways to find the person's entry, as directories differ:
 * - direct bind: "<bind attribute>=<username>,<base DN>" (OpenLDAP style);
 * - search then bind: bind as a service account, find the entry whose bind
 *   attribute equals the username under the base DN, then bind as that entry
 *   (Active Directory, userPrincipalName or sAMAccountName).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace App\Auth\Ldap;

use AhgCore\Models\User;
use App\Auth\GroupMapper;
use AhgSettings\Services\SettingsService;
use Illuminate\Support\Facades\Log;

class LdapAuthenticator
{
    public function __construct(private LdapClient $client, private SettingsService $settings, private GroupMapper $groups) {}

    public function enabled(): bool
    {
        return $this->setting('ldapEnabled') === '1' && $this->setting('ldapHost') !== '' && $this->setting('ldapBaseDn') !== '';
    }

    /** The Heratio user the directory vouches for, or null. Never throws. */
    public function attempt(string $username, string $password): ?User
    {
        $username = trim($username);
        // An empty password is an anonymous bind, which many directories accept.
        if (! $this->enabled() || $username === '' || $password === '') {
            return null;
        }
        try {
            return $this->run($username, $password);
        } catch (\Throwable $e) {
            Log::warning('[ldap] sign-in failed: '.$e->getMessage());

            return null;
        } finally {
            $this->client->close();
        }
    }

    private function run(string $username, string $password): ?User
    {
        $port = (int) ($this->setting('ldapPort') ?: 389);
        $encryption = in_array($this->setting('ldapEncryption'), ['starttls', 'ldaps', 'none'], true) ? $this->setting('ldapEncryption') : 'starttls';
        if (! $this->client->connect($this->setting('ldapHost'), $port, $encryption)) {
            Log::warning('[ldap] could not connect to the directory');

            return null;
        }
        $base = $this->setting('ldapBaseDn');
        $attr = $this->setting('ldapBindAttribute') ?: 'uid';
        $mailAttr = strtolower($this->setting('ldapEmailAttribute') ?: 'mail');
        $serviceDn = $this->setting('ldapServiceBindDn');

        if ($serviceDn !== '') {
            if (! $this->client->bind($serviceDn, $this->setting('ldapServiceBindPassword'))) {
                Log::warning('[ldap] the service account could not bind');

                return null;
            }
            $found = $this->client->search($base, '('.$attr.'='.ldap_escape($username, '', LDAP_ESCAPE_FILTER).')', ['dn', $mailAttr]);
            if (count($found) !== 1) {
                return null; // none, or ambiguous
            }
            $dn = (string) $found[0]['dn'];
        } else {
            $dn = $attr.'='.ldap_escape($username, '', LDAP_ESCAPE_DN).','.$base;
        }

        if (! $this->client->bind($dn, $password)) {
            return null;
        }
        $groupAttr = strtolower($this->groups->attribute('ldap'));
        $entry = $this->client->read($dn, array_values(array_filter([$mailAttr, $groupAttr])));
        $email = trim((string) ($entry[$mailAttr][0] ?? ''));
        if ($email === '') {
            Log::info('[ldap] directory entry has no '.$mailAttr.' value, so it cannot be matched to an account');

            return null;
        }

        // Existing, active accounts only (decision of 29 December 2026).
        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->where('active', 1)->first();
        if ($user && $groupAttr !== '') {
            $this->groups->apply('ldap', $user, (array) ($entry[$groupAttr] ?? []));
        }

        return $user;
    }

    private function setting(string $name): string
    {
        return trim((string) ($this->settings->getSetting($name, null, 'en') ?? ''));
    }
}
