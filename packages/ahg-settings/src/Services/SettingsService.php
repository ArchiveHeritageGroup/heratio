<?php

/**
 * SettingsService - Service for Heratio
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

namespace AhgSettings\Services;

use AhgCore\Services\SecretCrypto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    public function getSetting(string $name, ?string $scope = null, string $culture = 'en'): ?string
    {
        $query = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.name', $name);

        if ($scope === null) {
            $query->whereNull('setting.scope');
        } else {
            $query->where('setting.scope', $scope);
        }

        $value = $query->value('setting_i18n.value');

        // #1395(D) - transparently decrypt secrets stored at rest. Passthrough
        // for legacy plaintext / not-yet-backfilled rows (SecretCrypto::reveal).
        if ($value !== null && in_array($name, self::SECRET_KEYS, true)) {
            return SecretCrypto::reveal($value);
        }

        return $value;
    }

    /**
     * #1395(D) - secret settings are rendered as write-only fields (blank value)
     * so they aren't echoed into the admin form / DOM / browser cache. A blank
     * submission therefore means "keep the current value"; never overwrite a
     * stored secret with an empty string.
     */
    private const SECRET_KEYS = [
        'fuseki_password', 'ftp_password', 'storage_service_api_key',
        'google_maps_api_key', 'ahg_central_api_key',
        'voice_anthropic_api_key', 'ai_condition_api_key', 'local_contexts_api_key',
        'ldapServiceBindPassword', 'oidcClientSecret', // heratio#1474 / #1531
    ];

    /** #1395(D) - canonical secret-key list (for the encrypt-at-rest backfill command). */
    public static function secretKeys(): array
    {
        return self::SECRET_KEYS;
    }

    /**
     * #1395(D) - true when $name is a write-only secret field and the submitted
     * value is blank, i.e. "keep the current stored secret" (don't overwrite).
     * Custom save loops that write directly to their own tables (bypassing
     * saveSetting) MUST consult this before persisting, or a blank write-only
     * field would wipe a live secret.
     */
    public function isBlankSecret(string $name, ?string $value): bool
    {
        return in_array($name, self::SECRET_KEYS, true) && trim((string) $value) === '';
    }

    /**
     * #1395(D) - encryption-at-rest. Returns the value to actually persist for
     * $name: a secret key's plaintext is encrypted (idempotently) so a DB dump
     * of the settings tables never exposes it; non-secret values pass through.
     * Save paths that write a secret directly to their own table (bypassing
     * saveSetting) MUST route the value through this first. The matching read is
     * SecretCrypto::reveal() at each consumer.
     */
    public function concealSecret(string $name, ?string $value): string
    {
        if (! in_array($name, self::SECRET_KEYS, true)) {
            return (string) $value;
        }

        return SecretCrypto::conceal($value);
    }

    public function saveSetting(string $name, ?string $scope, ?string $value, string $culture = 'en'): void
    {
        // A blank form field reaches here as null (ConvertEmptyStringsToNull), even when
        // the caller passed '' as the input() default; store it as an empty string.
        $value = (string) $value;

        // #1395(D) - don't wipe a stored secret when its write-only field is blank.
        if ($this->isBlankSecret($name, $value)) {
            return;
        }

        // #1395(D) - encrypt secrets at rest before persisting.
        $value = $this->concealSecret($name, $value);

        $query = DB::table('setting')->where('name', $name);
        if ($scope === null) {
            $query->whereNull('scope');
        } else {
            $query->where('scope', $scope);
        }

        $setting = $query->first();

        if (!$setting) {
            // No parent row yet (e.g. a settings key added after the AtoM base
            // `setting` rows were seeded). Create it so the value below can be
            // persisted - without this the save is a silent no-op and the
            // reader falls back to the default forever.
            $id = DB::table('setting')->insertGetId([
                'name'           => $name,
                'scope'          => $scope,
                'editable'       => 1,
                'deleteable'     => 0,
                'source_culture' => $culture,
                'serial_number'  => 0,
            ]);
            $setting = (object) ['id' => $id];
        }

        DB::table('setting_i18n')->updateOrInsert(
            ['id' => $setting->id, 'culture' => $culture],
            ['value' => $value]
        );
    }

    public function getSettingsByScope(?string $scope, string $culture = 'en'): array
    {
        $query = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            });

        if ($scope === null) {
            $query->whereNull('setting.scope');
        } else {
            $query->where('setting.scope', $scope);
        }

        return $query
            ->select('setting.id', 'setting.name', 'setting.scope', 'setting_i18n.value')
            ->orderBy('setting.name')
            ->get()
            ->keyBy('name')
            ->toArray();
    }

    public function getAhgSetting(string $key): ?string
    {
        return DB::table('ahg_settings')
            ->where('setting_key', $key)
            ->value('setting_value');
    }

    public function saveAhgSetting(string $key, ?string $value): void
    {
        DB::table('ahg_settings')
            ->where('setting_key', $key)
            ->update(['setting_value' => $value]);
    }

    public function getAhgSettingsByGroup(string $group): \Illuminate\Support\Collection
    {
        return DB::table('ahg_settings')
            ->where('setting_group', $group)
            ->orderBy('setting_key')
            ->get();
    }

    public function saveAhgSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            DB::table('ahg_settings')
                ->where('setting_key', $key)
                ->update(['setting_value' => $value]);
        }
    }

    /** Error alert keys on the Email settings page (ahg_settings, group notifications). */
    public const ERROR_ALERT_KEYS = ['error_alert_enabled', 'error_alert_throttle_ttl', 'error_alert_daily_cap', 'error_alert_env_gate', 'error_banner_users'];

    /** @return array<string,string|null> */
    public function getErrorAlertSettings(): array
    {
        return DB::table('ahg_settings')->whereIn('setting_key', self::ERROR_ALERT_KEYS)->pluck('setting_value', 'setting_key')->all();
    }

    /** Saves the error alert card; insert-or-update so a missing key is created, not silently skipped. */
    public function saveErrorAlertSettings(array $input): void
    {
        foreach (self::ERROR_ALERT_KEYS as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $value = trim((string) $input[$key]);
            if ($key === 'error_banner_users') {
                $value = implode(',', array_values(array_unique(array_filter(array_map(
                    fn ($e) => strtolower(trim($e)), preg_split('/[,;\s]+/', $value) ?: []
                )))));
            }
            DB::table('ahg_settings')->updateOrInsert(
                ['setting_key' => $key],
                ['setting_value' => $value, 'setting_group' => 'notifications', 'updated_at' => now()]
            );
        }
        \AhgCore\Services\AhgSettingsService::clearCache();
    }

    public function getEmailSettings(): array
    {
        if (! Schema::hasTable('email_setting')) {
            return ['smtp' => collect(), 'notification' => collect(), 'template' => collect(), 'toggles' => []];
        }

        $all = DB::table('email_setting')->orderBy('setting_key')->get();

        $smtp = $all->filter(fn ($s) => str_starts_with($s->setting_key, 'smtp_'));
        $notification = $all->filter(fn ($s) => str_starts_with($s->setting_key, 'notify_'));
        $template = $all->filter(fn ($s) => str_starts_with($s->setting_key, 'email_'));

        $toggles = [];
        foreach (['research_email_notifications', 'access_request_email_notifications', 'workflow_email_notifications'] as $key) {
            $toggles[$key] = $this->getAhgSetting($key) ?? '1';
        }

        return compact('smtp', 'notification', 'template', 'toggles');
    }

    public function saveEmailSettings(array $settings, array $toggles = []): void
    {
        foreach ($settings as $key => $value) {
            DB::table('email_setting')
                ->where('setting_key', $key)
                ->update(['setting_value' => $value]);
        }

        foreach ($toggles as $key => $value) {
            $this->saveAhgSetting($key, $value);
        }
    }

    public function getGlobalSettings(string $culture = 'en'): array
    {
        $names = [
            'hits_per_page', 'sort_browser_user', 'sort_browser_anonymous',
            'sort_browser_direction_user', 'sort_browser_direction_anonymous',
            'default_archival_description_browse_view', 'default_repository_browse_view',
            'default_digital_object_browse_view',
            'escape_queries', 'show_tooltips', 'draft_notification_enabled',
            'multi_repository', 'enable_institutional_scoping',
            'slug_basis_informationobject', 'permissive_slug_creation',
            'audit_log_enabled', 'generate_reports_as_pub_user',
            'cache_xml_on_save', 'defaultPubStatus',
            'google_maps_api_key', 'sword_deposit_dir',
            'version', 'check_for_updates',
        ];

        $settings = [];
        foreach ($names as $name) {
            $settings[$name] = $this->getSetting($name, null, $culture);
        }

        return $settings;
    }

    public function saveGlobalSettings(array $data, string $culture = 'en'): void
    {
        foreach ($data as $name => $value) {
            $this->saveSetting($name, null, $value ?? '', $culture);
        }
    }

    public function getSiteInformation(string $culture = 'en'): array
    {
        return [
            'siteTitle' => $this->getSetting('siteTitle', null, $culture) ?? '',
            'siteDescription' => $this->getSetting('siteDescription', null, $culture) ?? '',
            'siteBaseUrl' => $this->getSetting('siteBaseUrl', null, $culture) ?? '',
        ];
    }

    public function getSecuritySettings(string $culture = 'en'): array
    {
        return [
            'limit_admin_ip' => $this->getSetting('limit_admin_ip', null, $culture) ?? '',
            'require_ssl_admin' => $this->getSetting('require_ssl_admin', null, $culture) ?? '0',
            'require_strong_passwords' => $this->getSetting('require_strong_passwords', null, $culture) ?? '0',
        ];
    }

    public function getIdentifierSettings(string $culture = 'en'): array
    {
        $names = [
            'accession_mask_enabled', 'accession_mask', 'accession_counter',
            'identifier_mask_enabled', 'identifier_mask', 'identifier_counter',
            'separator_character', 'inherit_code_informationobject',
            'inherit_code_dc_xml', 'prevent_duplicate_actor_identifiers',
        ];
        $settings = [];
        foreach ($names as $name) {
            $settings[$name] = $this->getSetting($name, null, $culture) ?? '';
        }

        return $settings;
    }

    public function getTreeviewSettings(string $culture = 'en'): array
    {
        $names = [
            'treeview_type', 'show_browse_hierarchy_page', 'allow_full_width_treeview_collapse',
            'sort', 'treeview_show_identifier', 'treeview_show_level_of_description',
            'treeview_show_dates', 'treeview_items_per_page',
        ];
        $settings = [];
        foreach ($names as $name) {
            $settings[$name] = $this->getSetting($name, null, $culture) ?? '';
        }

        return $settings;
    }

    public function getOaiSettings(string $culture = 'en'): array
    {
        $settings = $this->getSettingsByScope('oai', $culture);
        $names = [
            'oai_authentication_enabled', 'oai_repository_code', 'oai_admin_emails',
            'oai_repository_identifier', 'sample_oai_identifier',
            'resumption_token_limit', 'oai_additional_sets_enabled',
        ];
        $result = [];
        foreach ($names as $name) {
            $result[$name] = isset($settings[$name]) ? ($settings[$name]->value ?? '') : '';
        }

        return $result;
    }

    public function getSystemInfo(): array
    {
        $info = [];
        $info['php_version'] = PHP_VERSION;
        $info['laravel_version'] = app()->version();
        $info['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'CLI';
        $info['os'] = php_uname();
        $info['memory_limit'] = ini_get('memory_limit');
        $info['max_execution_time'] = ini_get('max_execution_time');
        $info['upload_max_filesize'] = ini_get('upload_max_filesize');
        $info['post_max_size'] = ini_get('post_max_size');

        $extensions = get_loaded_extensions();
        sort($extensions);
        $info['extensions'] = $extensions;

        $dbSize = DB::select('SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = DATABASE()');
        $info['database_size_mb'] = $dbSize[0]->size_mb ?? 'N/A';
        $info['table_count'] = DB::select('SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = DATABASE()')[0]->cnt ?? 0;

        return $info;
    }

    public function getDigitalObjectSettings(string $culture = 'en'): array
    {
        $names = [
            'digital_object_derivatives_pdf_page_number',
            'reference_image_maxwidth',
        ];
        $settings = [];
        foreach ($names as $name) {
            $settings[$name] = $this->getSetting($name, null, $culture) ?? '';
        }

        return $settings;
    }

    public function getInterfaceLabelSettings(string $culture = 'en'): array
    {
        return $this->getSettingsByScope('ui_label', $culture);
    }

    public function getLanguageSettings(string $culture = 'en'): array
    {
        return $this->getSettingsByScope('i18n_languages', $culture);
    }
}
