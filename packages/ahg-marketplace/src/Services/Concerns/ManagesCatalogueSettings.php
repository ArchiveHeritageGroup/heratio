<?php

/**
 * ManagesCatalogueSettings - marketplace categories, currencies and exchange rates, price formatting and settings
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

namespace AhgMarketplace\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * marketplace categories, currencies and exchange rates, price formatting and settings
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesCatalogueSettings
{
    /**
     * Get all active categories (optionally by sector).
     */
    /**
     * @param string|array|null $sector single sector slug, an array of slugs, or null for all.
     */
    public function getCategories($sector = null, bool $activeOnly = true): array
    {
        $query = DB::table($this->categoryTable);
        if (is_array($sector) && !empty($sector)) {
            $query->whereIn('sector', $sector);
        } elseif (is_string($sector) && $sector !== '') {
            $query->where('sector', $sector);
        }
        if ($activeOnly) {
            $query->where('is_active', 1);
        }

        return $query->orderBy('sector')->orderBy('sort_order')->get()->all();
    }

    /**
     * Get a category by ID.
     */
    public function getCategoryById(int $id): ?object
    {
        return DB::table($this->categoryTable)->where('id', $id)->first();
    }

    /**
     * Get a category by sector + slug.
     */
    public function getCategoryBySlug(string $sector, string $slug): ?object
    {
        return DB::table($this->categoryTable)
            ->where('sector', $sector)
            ->where('slug', $slug)
            ->first();
    }

    // ---- Category CRUD (Phase X.1.6 - matches PSIS SettingsRepository) ----

    public function createCategory(array $data): int
    {
        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }
        if (!isset($data['sort_order'])) {
            $data['sort_order'] = 0;
        }
        if (!isset($data['created_at'])) {
            $data['created_at'] = now();
        }
        return (int) DB::table($this->categoryTable)->insertGetId($data);
    }

    public function updateCategory(int $id, array $data): bool
    {
        $data['updated_at'] = now();
        return DB::table($this->categoryTable)->where('id', $id)->update($data) >= 0;
    }

    public function deleteCategory(int $id): bool
    {
        return DB::table($this->categoryTable)->where('id', $id)->delete() > 0;
    }

    // ---- Currency CRUD (Phase X.1.6 - matches PSIS SettingsRepository) ----

    public function addCurrency(array $data): int
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }
        if (!isset($data['created_at'])) {
            $data['created_at'] = now();
        }
        return (int) DB::table($this->currencyTable)->insertGetId($data);
    }

    public function updateCurrency(string $code, array $data): bool
    {
        $data['updated_at'] = now();
        return DB::table($this->currencyTable)
            ->where('code', strtoupper($code))
            ->update($data) >= 0;
    }

    /**
     * Get all active currencies.
     */
    public function getCurrencies(bool $activeOnly = true): array
    {
        $query = DB::table($this->currencyTable);
        if ($activeOnly) {
            $query->where('is_active', 1);
        }

        return $query->orderBy('sort_order')->get()->all();
    }

    /**
     * Get a single currency by code.
     */
    public function getCurrency(string $code): ?object
    {
        return DB::table($this->currencyTable)->where('code', strtoupper($code))->first();
    }

    /**
     * Get the default currency code.
     */
    public function getDefaultCurrency(): string
    {
        return $this->getSetting('default_currency', 'ZAR');
    }

    /**
     * Convert between currencies (via ZAR as base).
     */
    public function convertCurrency(float $amount, string $from, string $to): array
    {
        $from = strtoupper($from);
        $to   = strtoupper($to);

        if ($from === $to) {
            return [
                'success'          => true,
                'original_amount'  => $amount,
                'converted_amount' => $amount,
                'from'             => $from,
                'to'               => $to,
                'rate'             => 1.0,
            ];
        }

        // Convert source to ZAR
        $zarAmount = $amount;
        if ($from !== 'ZAR') {
            $fromCurrency = $this->getCurrency($from);
            if ($fromCurrency && $fromCurrency->exchange_rate_to_zar > 0) {
                $zarAmount = $amount / $fromCurrency->exchange_rate_to_zar;
            }
        }

        // Convert ZAR to target
        $convertedAmount = $zarAmount;
        if ($to !== 'ZAR') {
            $toCurrency = $this->getCurrency($to);
            if ($toCurrency && $toCurrency->exchange_rate_to_zar > 0) {
                $convertedAmount = $zarAmount * $toCurrency->exchange_rate_to_zar;
            }
        }

        $rate = $amount > 0 ? round($convertedAmount / $amount, 6) : 0;

        return [
            'success'          => true,
            'original_amount'  => $amount,
            'converted_amount' => round($convertedAmount, 2),
            'from'             => $from,
            'to'               => $to,
            'rate'             => $rate,
        ];
    }

    /**
     * Format a price with the correct currency symbol.
     */
    public function formatPrice(float $amount, string $currencyCode): string
    {
        $currency = $this->getCurrency($currencyCode);

        if (!$currency) {
            return strtoupper($currencyCode) . ' ' . number_format($amount, 2);
        }

        $symbol   = $currency->symbol ?? strtoupper($currencyCode);
        $decimals = (int) ($currency->decimal_places ?? 2);
        $formatted = number_format($amount, $decimals, '.', ',');

        $symbolPosition = $currency->symbol_position ?? 'before';

        if ($symbolPosition === 'after') {
            return $formatted . ' ' . $symbol;
        }

        return $symbol . $formatted;
    }

    /**
     * Update an exchange rate for a currency.
     */
    public function updateExchangeRate(string $code, float $rate): array
    {
        $code = strtoupper($code);
        $currency = $this->getCurrency($code);

        if (!$currency) {
            return ['success' => false, 'error' => 'Currency not found: ' . $code];
        }

        if ($rate <= 0) {
            return ['success' => false, 'error' => 'Exchange rate must be greater than zero'];
        }

        DB::table($this->currencyTable)->where('code', $code)->update([
            'exchange_rate_to_zar' => $rate,
            'updated_at'           => now(),
        ]);

        return ['success' => true, 'code' => $code, 'rate' => $rate];
    }

    /**
     * Get all settings (optionally by group).
     */
    public function getSettings(?string $group = null): array
    {
        $query = DB::table($this->settingsTable);
        if ($group) {
            $query->where('setting_group', $group);
        }

        return $query->orderBy('setting_key')->get()->all();
    }

    /**
     * Update or create a setting.
     */
    // ---- Settings aliases matching PSIS names (Phase X.1.6) ----

    public function getAllSettings(?string $group = null): array
    {
        return $this->getSettings($group);
    }

    public function setSetting(string $key, $value, string $type = 'text', string $group = 'general', ?string $description = null): void
    {
        $this->updateSetting($key, $value, $type, $group, $description);
    }

    public function updateSetting(string $name, $value, string $type = 'text', string $group = 'general', ?string $description = null): array
    {
        if (is_array($value)) {
            $value = json_encode($value);
            $type  = 'json';
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
            $type  = 'boolean';
        }

        $exists = DB::table($this->settingsTable)->where('setting_key', $name)->exists();

        if ($exists) {
            DB::table($this->settingsTable)->where('setting_key', $name)->update([
                'setting_value' => (string) $value,
                'setting_type'  => $type,
                'updated_at'    => now(),
            ]);
        } else {
            DB::table($this->settingsTable)->insert([
                'setting_key'   => $name,
                'setting_value' => (string) $value,
                'setting_type'  => $type,
                'setting_group' => $group,
                'description'   => $description,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        return ['success' => true];
    }

    // =========================================================================
    //  SETTINGS HELPER
    // =========================================================================

    /**
     * Get a marketplace setting value with typed casting.
     */
    public function getSetting(string $key, $default = null)
    {
        $row = DB::table($this->settingsTable)->where('setting_key', $key)->first();

        if (!$row) {
            return $default;
        }

        return match ($row->setting_type) {
            'boolean' => (bool) $row->setting_value,
            'number'  => is_numeric($row->setting_value) ? (float) $row->setting_value : $default,
            'json'    => json_decode($row->setting_value, true) ?? $default,
            default   => $row->setting_value,
        };
    }
}
