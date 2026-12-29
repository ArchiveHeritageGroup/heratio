<?php

/**
 * OidcSettings - reads and saves the single sign-on settings
 * (/admin/settings/oidc, heratio#1474 item 3 / heratio#1531).
 *
 * Kept in one culture ('en'), which App\Auth\Oidc\OidcProvider reads. The
 * client secret is write-only: a blank value keeps the stored one, and it is
 * never sent back to the form.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Services;

class OidcSettings
{
    private const CULTURE = 'en';

    private const NAMES = ['oidcEnabled', 'oidcIssuer', 'oidcClientId', 'oidcClientSecret', 'oidcScopes', 'oidcEmailClaim', 'oidcButtonLabel'];

    private const DEFAULTS = ['oidcScopes' => 'openid email profile', 'oidcEmailClaim' => 'email'];

    public function __construct(private SettingsService $service)
    {
    }

    /** @param array<string, mixed> $input the posted settings[...] fields */
    public function save(array $input, bool $enabled): void
    {
        foreach (self::NAMES as $name) {
            $value = trim((string) ($input[$name] ?? ''));
            if ($name === 'oidcEnabled') {
                $value = $enabled ? '1' : '0';
            } elseif ($name === 'oidcClientSecret' && $value === '') {
                continue; // write-only: blank keeps the stored secret
            } elseif ($name === 'oidcIssuer') {
                $value = rtrim($value, '/');
            }
            $this->service->saveSetting($name, null, $value, self::CULTURE);
        }
    }

    /** The values for the form, with defaults, and without the stored secret. */
    public function forForm(): array
    {
        $settings = [];
        foreach (self::NAMES as $name) {
            $settings[$name] = $this->service->getSetting($name, null, self::CULTURE) ?? '';
        }
        foreach (self::DEFAULTS as $name => $default) {
            $settings[$name] = $settings[$name] ?: $default;
        }
        $settings['oidcClientSecretSet'] = $settings['oidcClientSecret'] !== '';
        unset($settings['oidcClientSecret']);

        return $settings;
    }
}
