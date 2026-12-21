<?php

/**
 * TenantBranding - Service for Heratio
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

namespace AhgMultiTenant\Services;

use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\ColourContrast;
use Illuminate\Support\Facades\DB;

/**
 * A tenant's own logo and colours, kept under "branding" in ahg_tenant.settings
 * (every install has that column; ahg_tenant_branding has no value columns on
 * standard installs). Colours and an image address only: custom HTML or CSS
 * would let one tenant's settings run content in every visitor's browser.
 */
class TenantBranding
{
    /** field => theme variables it sets */
    public const COLOURS = [
        'primary_color' => ['--ahg-primary', '--ahg-card-header-bg', '--ahg-footer-bg', '--ahg-list-active-bg'],
        'secondary_color' => ['--ahg-secondary'],
        'header_bg_color' => ['--ahg-header-bg'],
        'header_text_color' => ['--ahg-header-text'],
        'link_color' => ['--ahg-link-color'],
        'button_color' => ['--ahg-btn-bg'],
    ];

    /** Text variable => the field whose colour lies behind it. */
    private const TEXT_ON = [
        '--ahg-card-header-text' => 'primary_color',
        '--ahg-footer-text' => 'primary_color',
        '--ahg-btn-text' => 'button_color',
        '--ahg-header-text' => 'header_bg_color',
    ];

    public function __construct(private TenantContext $context) {}

    public static function rules(): array
    {
        return array_fill_keys(array_keys(self::COLOURS), ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/D'])
            // https, or a file on this site; never javascript:, data: or //host.
            + ['logo_url' => ['nullable', 'string', 'max:500', 'regex:~^(https://[^\s"\'<>]+|/(?!/)[^\s"\'<>\\\\]*)$~iD']];
    }

    /** Anything that does not pass the rules is dropped, so an odd stored value never reaches the page. */
    public static function clean(array $values): array
    {
        $values = array_filter(array_intersect_key($values, self::rules()), fn ($v) => is_string($v) && $v !== '');

        return array_filter($values, fn ($v, $k) => ! validator([$k => $v], [$k => self::rules()[$k]])->fails(), ARRAY_FILTER_USE_BOTH);
    }

    public function get(int $tenantId): array
    {
        return self::clean($this->settings($tenantId)['branding'] ?? []);
    }

    public function save(int $tenantId, array $values): void
    {
        DB::transaction(function () use ($tenantId, $values) {
            $settings = $this->settings($tenantId, true);
            $settings['branding'] = self::clean($values);
            DB::table('ahg_tenant')->where('id', $tenantId)->update(['settings' => json_encode($settings), 'updated_at' => now()]);
        });
        $this->context->forget();
    }

    /** The branding to show on this request: none unless tenancy and per-tenant branding are both on. */
    public function active(): array
    {
        foreach (['tenant_enabled' => 'false', 'tenant_allow_branding' => 'true'] as $key => $default) {
            if (! filter_var(AhgSettingsService::get($key, $default), FILTER_VALIDATE_BOOLEAN)) {
                return [];
            }
        }

        return self::clean($this->context->current()?->settings['branding'] ?? []);
    }

    /** Theme variables as CSS, with text kept readable on the chosen colours. */
    public static function css(array $branding): string
    {
        // The theme draws the top bar as a gradient of the main and second colours,
        // which hides a header colour and can lose the text at one end. A tenant
        // that sets any of the three gets one plain colour instead.
        $plainHeader = isset($branding['header_bg_color']) || isset($branding['primary_color']) || isset($branding['secondary_color']);
        if (isset($branding['primary_color'])) {
            $branding += ['header_bg_color' => $branding['primary_color']];
        }

        $vars = [];
        foreach (self::TEXT_ON as $var => $field) {
            if (isset($branding[$field])) {
                $wanted = $var === '--ahg-header-text' ? ($branding['header_text_color'] ?? '#ffffff') : '#ffffff';
                $vars[$var] = self::readable($wanted, $branding[$field]);
            }
        }
        foreach (self::COLOURS as $field => $names) {
            foreach (isset($branding[$field]) ? $names : [] as $name) {
                $vars[$name] ??= $branding[$field];
            }
        }
        // These always meet white (links on white; white text on the gradient buttons and
        // the active list item), so the colour itself is shaded where it is too pale.
        foreach (['--ahg-link-color', '--ahg-list-active-bg', '--ahg-primary', '--ahg-secondary'] as $name) {
            if (isset($vars[$name])) {
                $vars[$name] = ColourContrast::ensure($vars[$name], '#ffffff');
            }
        }

        if (! $vars) {
            return '';
        }

        return ':root{'.implode('', array_map(fn ($k, $v) => $k.':'.$v.';', array_keys($vars), $vars)).'}'
            .($plainHeader ? '#top-bar.navbar{background:var(--ahg-header-bg) !important;color:var(--ahg-header-text) !important;}' : '');
    }

    /** The wanted text colour, or black or white where that would be hard to read on $background. */
    private static function readable(string $text, string $background): string
    {
        if (ColourContrast::ratio($text, $background) >= ColourContrast::AA) {
            return $text;
        }

        return ColourContrast::ratio('#ffffff', $background) >= ColourContrast::AA ? '#ffffff' : '#000000';
    }

    private function settings(int $tenantId, bool $lock = false): array
    {
        $json = DB::table('ahg_tenant')->where('id', $tenantId)->when($lock, fn ($q) => $q->lockForUpdate())->value('settings');

        return (array) json_decode((string) $json, true);
    }
}
