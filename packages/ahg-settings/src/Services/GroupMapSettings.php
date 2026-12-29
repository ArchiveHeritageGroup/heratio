<?php

/**
 * GroupMapSettings - the group mapping block shared by the LDAP, OpenID
 * Connect and SAML settings pages (heratio#1531). Three settings per
 * provider, in one culture ('en'), read by App\Auth\GroupMapper:
 * {provider}GroupMapEnabled, {provider}GroupAttribute, {provider}GroupMap.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Services;

use App\Auth\GroupMapper;

class GroupMapSettings
{
    private const CULTURE = 'en';

    public function __construct(private SettingsService $service, private string $provider)
    {
    }

    /** Validation rules for the block, to merge into the page's own rules. */
    public function rules(): array
    {
        $p = $this->provider;

        return [
            "settings.{$p}GroupAttribute" => 'nullable|string|max:255',
            "settings.{$p}GroupMap" => ['nullable', 'string', 'max:20000', function ($attribute, $value, $fail) {
                foreach (GroupMapper::parse((string) $value)['errors'] as $error) {
                    $fail($error);
                }
            }],
        ];
    }

    /** @param array<string, mixed> $input the posted settings[...] fields */
    public function save(array $input): void
    {
        $p = $this->provider;
        $this->service->saveSetting("{$p}GroupMapEnabled", null, ($input["{$p}GroupMapEnabled"] ?? '0') === '1' ? '1' : '0', self::CULTURE);
        $this->service->saveSetting("{$p}GroupAttribute", null, trim((string) ($input["{$p}GroupAttribute"] ?? '')), self::CULTURE);
        $this->service->saveSetting("{$p}GroupMap", null, trim((string) ($input["{$p}GroupMap"] ?? '')), self::CULTURE);
    }

    /** The values for the shared form block. */
    public function forForm(): array
    {
        $p = $this->provider;
        $get = fn ($name) => (string) ($this->service->getSetting($name, null, self::CULTURE) ?? '');

        return [
            'provider' => $p,
            'enabled' => $get("{$p}GroupMapEnabled") === '1',
            'attribute' => $get("{$p}GroupAttribute"),
            'defaultAttribute' => GroupMapper::DEFAULT_ATTRIBUTE[$p] ?? '',
            'map' => $get("{$p}GroupMap"),
        ];
    }
}
