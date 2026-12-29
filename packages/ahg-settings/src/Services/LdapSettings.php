<?php

/**
 * LdapSettings - reads and saves the LDAP sign-in settings
 * (/admin/settings/ldap, heratio#1474 / #1531).
 *
 * The settings are not translatable text, so they are kept in one culture
 * ('en'), which the sign-in (App\Auth\Ldap\LdapAuthenticator) reads. The
 * service account password is write-only: a blank value keeps the stored
 * one, and it is never sent back to the form.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Services;

use AhgCore\Support\DropdownOptions;

class LdapSettings
{
    private const CULTURE = 'en';

    private const NAMES = ['ldapEnabled', 'ldapHost', 'ldapPort', 'ldapEncryption', 'ldapBaseDn', 'ldapBindAttribute',
        'ldapEmailAttribute', 'ldapServiceBindDn', 'ldapServiceBindPassword'];

    private const DEFAULTS = ['ldapPort' => '389', 'ldapBindAttribute' => 'uid', 'ldapEncryption' => 'starttls', 'ldapEmailAttribute' => 'mail'];

    public function __construct(private SettingsService $service)
    {
    }

    /** @param array<string, mixed> $input the posted settings[...] fields */
    public function save(array $input, bool $enabled): void
    {
        $encryptions = DropdownOptions::codes('ldap_encryption', ['starttls', 'ldaps', 'none']);
        foreach (self::NAMES as $name) {
            $value = (string) ($input[$name] ?? '');
            if ($name === 'ldapEnabled') {
                $value = $enabled ? '1' : '0';
            } elseif ($name === 'ldapEncryption' && ! in_array($value, $encryptions, true)) {
                $value = 'starttls';
            } elseif ($name === 'ldapServiceBindPassword' && trim($value) === '') {
                continue; // write-only: blank keeps the stored password
            }
            $this->service->saveSetting($name, null, $value, self::CULTURE);
        }
    }

    /** The values for the form, with defaults, and without the stored password. */
    public function forForm(): array
    {
        $settings = [];
        foreach (self::NAMES as $name) {
            $settings[$name] = $this->service->getSetting($name, null, self::CULTURE) ?? '';
        }
        foreach (self::DEFAULTS as $name => $default) {
            $settings[$name] = $settings[$name] ?: $default;
        }
        $settings['ldapServiceBindPasswordSet'] = $settings['ldapServiceBindPassword'] !== '';
        unset($settings['ldapServiceBindPassword']);

        return $settings;
    }
}
