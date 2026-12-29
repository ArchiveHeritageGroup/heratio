<?php

/**
 * SamlSettings - reads and saves the SAML 2.0 single sign-on settings
 * (/admin/settings/saml, heratio#1474 item 3 / heratio#1531).
 *
 * Kept in one culture ('en'), which App\Auth\Saml\SamlProvider reads. Nothing
 * here is secret: the provider certificate is public, and Heratio signs no
 * requests.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Services;

class SamlSettings
{
    private const CULTURE = 'en';

    private const NAMES = ['samlEnabled', 'samlIdpEntityId', 'samlIdpSsoUrl', 'samlIdpCert', 'samlEmailAttribute', 'samlButtonLabel'];

    public function __construct(private SettingsService $service)
    {
    }

    /** @param array<string, mixed> $input the posted settings[...] fields */
    public function save(array $input, bool $enabled): void
    {
        foreach (self::NAMES as $name) {
            $value = $name === 'samlEnabled' ? ($enabled ? '1' : '0') : trim((string) ($input[$name] ?? ''));
            if ($name === 'samlIdpCert') {
                $value = self::certBody($value);
            }
            $this->service->saveSetting($name, null, $value, self::CULTURE);
        }
    }

    /** The values for the form. */
    public function forForm(): array
    {
        $settings = [];
        foreach (self::NAMES as $name) {
            $settings[$name] = $this->service->getSetting($name, null, self::CULTURE) ?? '';
        }

        return $settings;
    }

    /** True when the text is an X.509 certificate (PEM, with or without its BEGIN/END lines). */
    public static function isCertificate(string $text): bool
    {
        $body = self::certBody($text);

        return $body !== '' && @openssl_x509_read("-----BEGIN CERTIFICATE-----\n".chunk_split($body, 64, "\n")."-----END CERTIFICATE-----\n") !== false;
    }

    /** The base64 body of a certificate, without its BEGIN/END lines or white space. */
    private static function certBody(string $text): string
    {
        return preg_replace('/-----(BEGIN|END) CERTIFICATE-----|\s+/', '', $text) ?? '';
    }
}
