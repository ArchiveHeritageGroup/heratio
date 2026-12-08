<?php

/**
 * SettingsController - settings dashboard, theme configuration and theme CSS, core site settings (global, site information, identifiers, email, tree view, digital objects, labels, visible elements, languages, OAI) and the AHG settings sections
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

namespace AhgSettings\Controllers;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * settings dashboard, theme configuration and theme CSS, core site settings (global, site information, identifiers, email, tree view, digital objects, labels, visible elements, languages, OAI) and the AHG settings sections
 *
 * Split out of SettingsController (shared code in SettingsControllerBase).
 */
class SettingsController extends SettingsControllerBase
{
    /** Background variable => the text variable drawn on it (heratio#1532). */
    private const CONTRAST_PAIRS = [
        '--ahg-header-bg' => '--ahg-header-text',
        '--ahg-descbar-bg' => '--ahg-descbar-text',
        '--ahg-footer-bg' => '--ahg-footer-text',
        '--ahg-card-header-bg' => '--ahg-card-header-text',
        '--ahg-btn-bg' => '--ahg-btn-text',
        '--ahg-sidebar-bg' => '--ahg-sidebar-text',
    ];

    public function index()
    {
        $scopes = DB::table('setting')
            ->where('editable', 1)
            ->select('scope')
            ->distinct()
            ->pluck('scope')
            ->map(fn ($s) => $s ?? '_global')
            ->unique()
            ->sort()
            ->values();

        $scopeCards = $scopes->map(function ($scope) {
            return (object) [
                'key' => $scope,
                'label' => $this->scopeLabels[$scope] ?? ucfirst(str_replace('_', ' ', $scope)),
                'icon' => $this->scopeIcons[$scope] ?? 'fa-sliders-h',
                'description' => $this->scopeDescriptions[$scope] ?? 'Manage '.strtolower($this->scopeLabels[$scope] ?? str_replace('_', ' ', $scope)).'.',
                'count' => DB::table('setting')
                    ->where('editable', 1)
                    ->when($scope === '_global', fn ($q) => $q->whereNull('scope'), fn ($q) => $q->where('scope', $scope))
                    ->count(),
            ];
        });

        $ahgGroups = collect();
        if (Schema::hasTable('ahg_settings')) {
            $ahgGroups = DB::table('ahg_settings')
                ->select('setting_group', DB::raw('COUNT(*) as cnt'))
                ->groupBy('setting_group')
                ->orderBy('setting_group')
                ->get()
                ->map(fn ($row) => (object) ['key' => $row->setting_group, 'label' => ucfirst(str_replace('_', ' ', $row->setting_group)), 'count' => $row->cnt]);
        }

        $ahgIcons = [
            'accession' => 'fa-archive', 'ai_condition' => 'fa-robot', 'compliance' => 'fa-clipboard-check',
            'data_protection' => 'fa-shield-alt', 'email' => 'fa-envelope', 'encryption' => 'fa-key',
            'faces' => 'fa-user-circle', 'features' => 'fa-star', 'fuseki' => 'fa-project-diagram',
            'general' => 'fa-cogs', 'iiif' => 'fa-images', 'ingest' => 'fa-upload',
            'integrity' => 'fa-check-double', 'jobs' => 'fa-tasks', 'media' => 'fa-photo-video',
            'metadata' => 'fa-database', 'multi_tenant' => 'fa-building', 'photos' => 'fa-camera',
            'portable_export' => 'fa-file-export', 'security' => 'fa-lock',
            'spectrum' => 'fa-clipboard-list', 'voice_ai' => 'fa-microphone',
        ];

        return view('ahg-settings::index', compact('scopeCards', 'ahgGroups', 'ahgIcons'));
    }

    public function section(Request $request, string $section)
    {
        // Redirect scopes that have dedicated pages
        $redirectMap = [
            '_global' => 'settings.global',
            'default_template' => 'settings.default-template',
            'element_visibility' => 'settings.visible-elements',
            'i18n_languages' => 'settings.languages',
            'ui_label' => 'settings.interface-labels',
            'oai' => 'settings.oai',
            'federation' => 'settings.plugins', // federation is plugin-gated - manage via Plugin Management
        ];
        if (isset($redirectMap[$section])) {
            return redirect()->route($redirectMap[$section]);
        }

        $culture = app()->getLocale();
        $isGlobal = ($section === '_global');

        $query = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.editable', 1);

        if ($isGlobal) {
            $query->whereNull('setting.scope');
        } else {
            $query->where('setting.scope', $section);
        }

        $settings = $query->select('setting.id', 'setting.name', 'setting.scope', 'setting_i18n.value')
            ->orderBy('setting.name')
            ->get();

        $sectionLabel = $this->scopeLabels[$section] ?? ucfirst(str_replace('_', ' ', $section));

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $id => $value) {
                DB::table('setting_i18n')->updateOrInsert(
                    ['id' => $id, 'culture' => $culture],
                    ['value' => $value]
                );
            }

            return redirect()->route('settings.section', $section)->with('success', __(':section settings saved.', ['section' => $sectionLabel]));
        }

        return view('ahg-settings::section', compact('settings', 'section', 'sectionLabel'));
    }

    public function defaultTemplate(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('default-template');

        // Load current template settings
        $templateSettings = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.scope', 'default_template')
            ->where('setting.editable', 1)
            ->select('setting.id', 'setting.name', 'setting_i18n.value')
            ->orderBy('setting.name')
            ->get()
            ->keyBy('name');

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $id => $value) {
                DB::table('setting_i18n')->updateOrInsert(
                    ['id' => $id, 'culture' => $culture],
                    ['value' => $value]
                );
            }

            return redirect()->route('settings.default-template')->with('success', __('Default templates saved.'));
        }

        // Template choices matching AtoM exactly
        $ioChoices = [
            'isad' => 'ISAD(G), 2nd ed. International Council on Archives',
            'dc' => 'Dublin Core, Version 1.1. Dublin Core Metadata Initiative',
            'mods' => 'MODS, Version 3.3. U.S. Library of Congress',
            'rad' => 'RAD, July 2008 version. Canadian Council of Archives',
            'dacs' => 'DACS, 2nd ed. Society of American Archivists',
        ];
        $actorChoices = [
            'isaar' => 'ISAAR(CPF), 2nd ed. International Council on Archives',
        ];
        $repoChoices = [
            'isdiah' => 'ISDIAH, 1st ed. International Council on Archives',
        ];

        return view('ahg-settings::default-template', compact('templateSettings', 'ioChoices', 'actorChoices', 'repoChoices', 'menu'));
    }

    public function global(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('global');

        if ($request->isMethod('post')) {
            $this->service->saveGlobalSettings($request->input('settings', []), $culture);

            return redirect()->route('settings.global')->with('success', __('Global settings saved.'));
        }

        $settings = $this->service->getGlobalSettings($culture);

        return view('ahg-settings::global', compact('settings', 'menu'));
    }

    public function siteInformation(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('site-information');

        if ($request->isMethod('post')) {
            foreach (['siteTitle', 'siteDescription', 'siteBaseUrl'] as $name) {
                $this->service->saveSetting($name, null, $request->input($name, ''), $culture);
            }

            return redirect()->route('settings.site-information')->with('success', __('Site information saved.'));
        }

        $settings = $this->service->getSiteInformation($culture);

        return view('ahg-settings::site-information', compact('settings', 'menu'));
    }

    public function security(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('security');

        if ($request->isMethod('post')) {
            foreach (['limit_admin_ip', 'require_ssl_admin', 'require_strong_passwords'] as $name) {
                $this->service->saveSetting($name, null, $request->input($name, ''), $culture);
            }

            return redirect()->route('settings.security')->with('success', __('Security settings saved.'));
        }

        $settings = $this->service->getSecuritySettings($culture);

        return view('ahg-settings::security', compact('settings', 'menu'));
    }

    public function identifier(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('identifier');

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $name => $value) {
                $this->service->saveSetting($name, null, $value ?? '', $culture);
            }

            return redirect()->route('settings.identifier')->with('success', __('Identifier settings saved.'));
        }

        $settings = $this->service->getIdentifierSettings($culture);

        return view('ahg-settings::identifier', compact('settings', 'menu'));
    }

    public function email(Request $request)
    {
        $menu = $this->buildMenu('email');
        $emailData = $this->service->getEmailSettings();

        if ($request->isMethod('post')) {
            $request->validate([
                'error_alert.error_alert_throttle_ttl' => 'nullable|integer|min:30|max:86400',
                'error_alert.error_alert_daily_cap' => 'nullable|integer|min:0|max:1000',
                'error_alert.error_banner_users' => ['nullable', 'string', 'max:2000', function ($attr, $value, $fail) {
                    foreach (array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $value) ?: [])) as $e) {
                        if (! filter_var($e, FILTER_VALIDATE_EMAIL)) {
                            $fail(__('":value" is not a valid email address.', ['value' => $e]));
                        }
                    }
                }],
            ]);
            $this->service->saveEmailSettings(
                $request->input('settings', []),
                $request->input('notif_toggles', [])
            );
            $this->service->saveErrorAlertSettings((array) $request->input('error_alert', []));

            return redirect()->route('settings.email')->with('success', __('Email settings saved.'));
        }

        return view('ahg-settings::email', [
            'menu' => $menu,
            'smtpSettings' => $emailData['smtp'],
            'notificationSettings' => $emailData['notification'],
            'templateSettings' => $emailData['template'],
            'notifToggles' => $emailData['toggles'],
            'errorAlertSettings' => $this->service->getErrorAlertSettings(),
        ]);
    }

    public function treeview(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('treeview');

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $name => $value) {
                $this->service->saveSetting($name, null, $value ?? '', $culture);
            }

            return redirect()->route('settings.treeview')->with('success', __('Treeview settings saved.'));
        }

        $settings = $this->service->getTreeviewSettings($culture);

        return view('ahg-settings::treeview', compact('settings', 'menu'));
    }

    public function digitalObjects(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('digital-objects');

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $name => $value) {
                $this->service->saveSetting($name, null, $value ?? '', $culture);
            }

            return redirect()->route('settings.digital-objects')->with('success', __('Digital object settings saved.'));
        }

        $settings = $this->service->getDigitalObjectSettings($culture);

        return view('ahg-settings::digital-objects', compact('settings', 'menu'));
    }

    public function interfaceLabels(Request $request)
    {
        $menu = $this->buildMenu('interface-labels');

        // Per-culture editor: ?culture=af edits af labels regardless of which
        // locale the admin's own UI is set to. Default = current request locale.
        $culture = (string) $request->input('culture', app()->getLocale());

        // Enabled UI cultures (so the dropdown stays consistent with what the
        // public switcher exposes). Fallback to ['en'] if the table is missing.
        try {
            $cultures = DB::table('setting')
                ->where('scope', 'i18n_languages')
                ->where('editable', 1)
                ->orderBy('name')
                ->pluck('name')
                ->toArray();
        } catch (\Throwable $e) {
            $cultures = ['en'];
        }
        if (empty($cultures)) {
            $cultures = ['en'];
        }
        if (! in_array($culture, $cultures, true)) {
            $culture = 'en';
        }

        if ($request->isMethod('post')) {
            // Look up the en value for each setting so we can mirror writes
            // to lang/{culture}.json - keeps /admin/translation/strings in sync
            // with /admin/settings/interface-labels (issue #57 part A).
            $ids = array_keys($request->input('settings', []));
            $enValues = empty($ids) ? collect() : DB::table('setting as s')
                ->leftJoin('setting_i18n as si_en', function ($j) {
                    $j->on('s.id', '=', 'si_en.id')->where('si_en.culture', '=', 'en');
                })
                ->whereIn('s.id', array_map('intval', $ids))
                ->pluck('si_en.value', 's.id');
            $uiSvc = app(\AhgTranslation\Services\UiStringService::class);
            foreach ($request->input('settings', []) as $id => $value) {
                DB::table('setting_i18n')->updateOrInsert(
                    ['id' => (int) $id, 'culture' => $culture],
                    ['value' => (string) $value]
                );
                // Mirror into lang/{culture}.json. Skip if no en source value
                // (no key to use) or if culture is en (lang/en.json is the
                // canonical key store, not the value store).
                $enKey = $enValues[$id] ?? null;
                if ($enKey !== null && $enKey !== '' && $culture !== 'en') {
                    try {
                        $uiSvc->setKey($culture, (string) strtr($enKey, ['&nbsp;' => ' ']), (string) $value);
                    } catch (\Throwable $e) {
                        // best-effort mirror - never block the primary save
                    }
                }
            }
            // Bust SettingHelper's static cache + the booted-config snapshot
            // so the new label is visible on the next request.
            \AhgCore\Services\SettingHelper::flush();

            return redirect()->route('settings.interface-labels', ['culture' => $culture])
                ->with('success', __('Interface labels saved for :culture.', ['culture' => $culture]));
        }

        // For each ui_label setting row, return:
        //   - source value (the en row, always - so editor sees the canonical)
        //   - target value (the row for the selected culture, or NULL if not yet translated)
        $settings = DB::table('setting as s')
            ->leftJoin('setting_i18n as si_en', function ($j) {
                $j->on('s.id', '=', 'si_en.id')->where('si_en.culture', '=', 'en');
            })
            ->leftJoin('setting_i18n as si_cur', function ($j) use ($culture) {
                $j->on('s.id', '=', 'si_cur.id')->where('si_cur.culture', '=', $culture);
            })
            ->where('s.scope', 'ui_label')
            ->where('s.editable', 1)
            ->select('s.id', 's.name', 'si_en.value as source_value', 'si_cur.value as value')
            ->orderBy('s.name')
            ->get();

        return view('ahg-settings::interface-labels', compact('settings', 'menu', 'culture', 'cultures'));
    }

    public function visibleElements(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('visible-elements');

        // AtoM uses QubitSetting::getByScope('element_visibility') with no editable filter.
        $settings = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.scope', 'element_visibility')
            ->select('setting.id', 'setting.name', 'setting_i18n.value')
            ->orderBy('setting.name')
            ->get()
            ->keyBy('name');

        if ($request->isMethod('post')) {
            foreach ($settings as $name => $setting) {
                $value = $request->has("settings.{$setting->id}") ? '1' : '0';
                DB::table('setting_i18n')->updateOrInsert(
                    ['id' => $setting->id, 'culture' => $culture],
                    ['value' => $value]
                );
            }

            return redirect()->route('settings.visible-elements')->with('success', __('Visible elements saved.'));
        }

        // Group settings by prefix for accordion sections
        $groups = [];
        foreach ($settings as $name => $setting) {
            $parts = explode('_', $name, 2);
            $prefix = $parts[0] ?? 'other';
            $groups[$prefix][] = $setting;
        }

        return view('ahg-settings::visible-elements', compact('settings', 'groups', 'menu'));
    }

    public function languages(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('languages');

        $languages = DB::table('setting')
            ->leftJoin('setting_i18n', function ($join) use ($culture) {
                $join->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.scope', 'i18n_languages')
            ->where('setting.editable', 1)
            ->select('setting.id', 'setting.name', 'setting_i18n.value')
            ->orderBy('setting.name')
            ->get();

        if ($request->isMethod('post') && $request->input('action') === 'add') {
            // A language code, optionally with a region and/or variant, matching
            // the lang/*.json locale names: fr, pt_BR, de_CH, ca@valencia.
            // Case and separator are normalised, so pt-br is stored as pt_BR.
            $code = '';
            if (preg_match('/^([a-z]{2,3})(?:[_-]([a-z]{2}))?(?:@([a-z]{4,8}))?$/i', trim((string) $request->input('languageCode', '')), $m)) {
                $code = strtolower($m[1])
                    .(! empty($m[2]) ? '_'.strtoupper($m[2]) : '')
                    .(! empty($m[3]) ? '@'.strtolower($m[3]) : '');
            }
            if ($code !== '') {
                $exists = DB::table('setting')
                    ->where('scope', 'i18n_languages')
                    ->where('name', $code)
                    ->exists();
                if (! $exists) {
                    $id = DB::table('setting')->insertGetId([
                        'name' => $code,
                        'scope' => 'i18n_languages',
                        'editable' => 1,
                        'deleteable' => 1,
                        'source_culture' => $culture,
                        'serial_number' => 0,
                    ]);
                    DB::table('setting_i18n')->insert([
                        'id' => $id,
                        'culture' => $culture,
                        'value' => $code,
                    ]);

                    return redirect()->route('settings.languages')->with('success', __('Language ":code" added.', ['code' => $code]));
                }

                return redirect()->route('settings.languages')->with('error', __('Language ":code" already exists.', ['code' => $code]));
            }

            return redirect()->route('settings.languages')->with('error', __('Invalid language code. Use a 2-3 letter language code, optionally with a region or variant (e.g. fr, pt_BR, ca@valencia).'));
        }

        if ($request->isMethod('post') && $request->input('action') === 'delete') {
            $deleteId = (int) $request->input('delete_id');
            $setting = DB::table('setting')->where('id', $deleteId)->where('scope', 'i18n_languages')->first();
            if ($setting && $setting->deleteable) {
                DB::table('setting_i18n')->where('id', $deleteId)->delete();
                DB::table('setting')->where('id', $deleteId)->delete();

                return redirect()->route('settings.languages')->with('success', __('Language removed.'));
            }

            return redirect()->route('settings.languages')->with('error', __('This language cannot be deleted.'));
        }

        return view('ahg-settings::languages', compact('languages', 'menu'));
    }

    public function oai(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('oai');

        if ($request->isMethod('post')) {
            foreach ($request->input('settings', []) as $name => $value) {
                $setting = DB::table('setting')->where('name', $name)->where('scope', 'oai')->first();
                if ($setting) {
                    DB::table('setting_i18n')->updateOrInsert(
                        ['id' => $setting->id, 'culture' => $culture],
                        ['value' => $value ?? '']
                    );
                }
            }

            return redirect()->route('settings.oai')->with('success', __('OAI repository settings saved.'));
        }

        $settings = $this->service->getOaiSettings($culture);

        return view('ahg-settings::oai', compact('settings', 'menu'));
    }

    public function themes(Request $request)
    {
        $themeKeys = [
            'ahg_theme_enabled', 'ahg_primary_color', 'ahg_secondary_color',
            'ahg_body_bg', 'ahg_body_text',
            'ahg_footer_bg', 'ahg_footer_text_color', 'ahg_footer_copyright',
            'ahg_footer_disclaimer', 'ahg_footer_system_name',
            'ahg_footer_org_name', 'ahg_footer_org_url',
            'ahg_footer_standards', 'ahg_footer_links', 'ahg_footer_utility_links',
            'ahg_header_bg', 'ahg_header_text',
            'ahg_descbar_bg', 'ahg_descbar_text', 'ahg_descbar_align',
            'ahg_card_header_bg', 'ahg_card_header_text',
            'ahg_button_bg', 'ahg_button_text',
            'ahg_link_color', 'ahg_sidebar_bg', 'ahg_sidebar_text',
            'ahg_logo_path', 'ahg_footer_text', 'ahg_show_branding',
            'ahg_custom_css',
            'ahg_font_size_body', 'ahg_font_size_sidebar', 'ahg_font_size_sidebar_header',
            'ahg_success_color', 'ahg_danger_color', 'ahg_warning_color',
            'ahg_info_color', 'ahg_light_color', 'ahg_dark_color',
            'ahg_muted_color', 'ahg_border_color',
        ];

        // User-facing footer text is kept per language: an admin working in a
        // non-English UI reads and saves "<key>_<locale>", which the footer picks
        // up through AhgSettingsService::getLocalized(). English stays the base key.
        $localizedKeys = ['ahg_footer_disclaimer', 'ahg_footer_system_name', 'ahg_footer_links', 'ahg_footer_utility_links', 'ahg_footer_text'];
        $locale = app()->getLocale();
        $suffix = $locale && $locale !== 'en' ? '_'.$locale : '';

        if ($request->isMethod('post')) {
            foreach ($themeKeys as $key) {
                $value = $request->input($key, '');
                if ($suffix && in_array($key, $localizedKeys, true)) {
                    $key .= $suffix;
                }
                // updateOrInsert, not update: a fresh install has no ahg_settings
                // theme rows at all, so a plain UPDATE matched nothing and every
                // theme save silently no-op'd (regenerateThemeCss then re-emitted
                // the built-in defaults). setting_group must be 'general' - that
                // is the group regenerateThemeCss() reads.
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key],
                    ['setting_value' => $value, 'setting_group' => 'general']
                );
            }
            $cssFailures = $this->regenerateThemeCss();
            if (! empty($cssFailures)) {
                return redirect()->route('settings.themes')->with('warning', __('Theme settings were saved, but the generated CSS file(s) could not be written (:files). Generated colours (e.g. the footer) will NOT update until the web server can write to public/css and public/vendor/ahg-theme-b5/css. On hardened php-fpm (ProtectSystem=full), grant those paths via a systemd drop-in, then restart php-fpm.', ['files' => implode(', ', array_map('basename', $cssFailures))]));
            }

            return redirect()->route('settings.themes')->with('success', __('Theme settings saved.'));
        }

        $settings = DB::table('ahg_settings')
            ->whereIn('setting_key', $themeKeys)
            ->pluck('setting_value', 'setting_key');
        if ($suffix) {
            // Show this language's text where it exists, otherwise the English
            // source to translate from.
            foreach ($localizedKeys as $key) {
                $settings[$key] = AhgSettingsService::getLocalized($key, $settings[$key] ?? '');
            }
        }

        return view('ahg-settings::themes', ['settings' => $settings, 'settingsLocale' => $suffix ? $locale : null]);
    }

    /**
     * Regenerate the static theme CSS files from the saved settings.
     *
     * @return array<int,string> Absolute paths that could NOT be written. A
     * hardened php-fpm (ProtectSystem=full) makes public/ read-only, so these
     * writes silently fail and the generated colours (footer, etc.) never update
     * - callers surface a warning instead of a false "saved" so the operator
     * isn't left wondering why the footer stayed the old colour.
     */
    private function regenerateThemeCss(): array
    {
        $rows = DB::table('ahg_settings')
            ->where('setting_group', 'general')
            ->pluck('setting_value', 'setting_key');

        $css = "/* AHG Theme - Generated CSS */\n/* Do not edit - regenerated when settings saved */\n";
        $css .= ":root {\n";
        foreach ($this->themeValues($rows) as $var => $value) {
            $css .= "    {$var}: {$value};\n";
        }
        $css .= "}\n";
        $css .= $this->getThemeRules();

        $failures = [];
        foreach ([
            public_path('vendor/ahg-theme-b5/css/ahg-generated.css'),
            public_path('css/ahg-theme-dynamic.css'), // path served by nginx
        ] as $path) {
            $dir = dirname($path);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (@file_put_contents($path, $css) === false) {
                $failures[] = $path;
            }
        }

        return $failures;
    }

    public function dynamicCss()
    {
        $rows = DB::table('ahg_settings')
            ->where('setting_group', 'general')
            ->pluck('setting_value', 'setting_key');

        $css = "/* AHG Theme - Dynamic CSS */\n:root {\n";
        foreach ($this->themeValues($rows) as $var => $value) {
            $css .= "    {$var}: {$value};\n";
        }
        $css .= "}\n";
        $css .= $this->getThemeRules();

        $customCss = $rows['ahg_custom_css'] ?? '';
        if (! empty(trim($customCss))) {
            $css .= "\n/* Custom CSS */\n".$customCss."\n";
        }

        return response($css, 200)->header('Content-Type', 'text/css');
    }

    /**
     * The theme's CSS variables from the saved settings, shared by the
     * generated file and the dynamic route. Each configurable background is
     * shaded just enough that its text reaches WCAG 2.2 AA contrast (4.5:1),
     * keeping the chosen text colour and hue (heratio#1532).
     *
     * @return array<string,string> CSS variable => value
     */
    private function themeValues($rows): array
    {
        $values = [];
        foreach ($this->getThemeVars() as $key => [$var, $default]) {
            $value = (string) ($rows[$key] ?? $default);
            if (str_contains($var, '--ahg-font') && is_numeric($value)) {
                $value .= 'rem';
            }
            $values[$var] = $value;
        }
        foreach (self::CONTRAST_PAIRS as $bg => $text) {
            if (isset($values[$bg], $values[$text])) {
                $values[$bg] = \AhgCore\Support\ColourContrast::ensure($values[$bg], $values[$text]);
            }
        }
        // The active row of a list (a chosen browse facet) is the primary colour
        // under white text.
        $values['--ahg-list-active-bg'] = \AhgCore\Support\ColourContrast::ensure($values['--ahg-primary'] ?? '#005837', '#ffffff');

        return $values;
    }

    private function getThemeVars(): array
    {
        return [
            'ahg_primary_color' => ['--ahg-primary', '#005837'],
            'ahg_secondary_color' => ['--ahg-secondary', '#37A07F'],
            'ahg_body_bg' => ['--ahg-background-light', '#ffffff'],
            'ahg_body_text' => ['--ahg-body-text', '#212529'],
            'ahg_footer_bg' => ['--ahg-footer-bg', '#005837'],
            'ahg_footer_text_color' => ['--ahg-footer-text', '#ffffff'],
            'ahg_header_bg' => ['--ahg-header-bg', '#212529'],
            'ahg_header_text' => ['--ahg-header-text', '#ffffff'],
            'ahg_descbar_bg' => ['--ahg-descbar-bg', '#005837'],
            'ahg_descbar_text' => ['--ahg-descbar-text', '#ffffff'],
            'ahg_descbar_align' => ['--ahg-descbar-align', 'left'],
            'ahg_card_header_bg' => ['--ahg-card-header-bg', '#005837'],
            'ahg_card_header_text' => ['--ahg-card-header-text', '#ffffff'],
            'ahg_button_bg' => ['--ahg-btn-bg', '#005837'],
            'ahg_button_text' => ['--ahg-btn-text', '#ffffff'],
            'ahg_link_color' => ['--ahg-link-color', '#005837'],
            'ahg_sidebar_bg' => ['--ahg-sidebar-bg', '#f8f9fa'],
            'ahg_sidebar_text' => ['--ahg-sidebar-text', '#333333'],
            // Status colours default to the configured primary so a non-green theme cascades
            // through alerts, badges and `bg-success-subtle` automatically. The themes admin
            // page still lets the operator override each one with an explicit hex.
            'ahg_success_color' => ['--ahg-success', 'var(--ahg-primary)'],
            'ahg_danger_color' => ['--ahg-danger',  '#dc3545'],
            'ahg_warning_color' => ['--ahg-warning', '#ffc107'],
            'ahg_info_color' => ['--ahg-info',    'var(--ahg-secondary)'],
            'ahg_light_color' => ['--ahg-light', '#f8f9fa'],
            'ahg_dark_color' => ['--ahg-dark', '#343a40'],
            'ahg_muted_color' => ['--ahg-muted', '#6c757d'],
            'ahg_border_color' => ['--ahg-border', '#dee2e6'],
            'ahg_font_size_body' => ['--ahg-font-body', '0.95rem'],
            'ahg_font_size_sidebar' => ['--ahg-font-sidebar', '0.85rem'],
            'ahg_font_size_sidebar_header' => ['--ahg-font-sidebar-header', '0.82rem'],
        ];
    }

    private function getThemeRules(): string
    {
        // heratio#1532: Bootstrap redefines the list-group active variables on
        // .list-group itself, so the :root values below never reached a list and
        // an active facet showed white text on light grey (1.3:1).
        return ".list-group { --bs-list-group-active-bg: var(--ahg-list-active-bg); --bs-list-group-active-color: #fff; --bs-list-group-active-border-color: var(--ahg-list-active-bg); }\n"
            .".card-header { background-color: var(--ahg-card-header-bg) !important; color: var(--ahg-card-header-text) !important; }\n"
            .".card-header * { color: var(--ahg-card-header-text) !important; }\n"
            .".btn-primary { background-color: var(--ahg-btn-bg) !important; border-color: var(--ahg-btn-bg) !important; color: var(--ahg-btn-text) !important; }\n"
            // The base rule above pins background-color with !important, so Bootstrap's
            // --bs-btn-hover-bg can never fire on .btn-primary and the button looked dead
            // on hover. Darken the background explicitly (transition: all .3s ease from the
            // bundle animates it). Selector list matches the bundle's own, which is more
            // specific than a bare .btn-primary:hover and would otherwise win.
            .'.btn-primary:hover, .btn-primary:focus, .btn.btn-primary:hover, .btn.btn-primary:focus, '
            .'button.btn-primary:hover, button.btn-primary:focus, a.btn-primary:hover, input.btn-primary:hover '
            .'{ background-color: color-mix(in srgb, var(--ahg-btn-bg) 85%, #000) !important; '
            .'border-color: color-mix(in srgb, var(--ahg-btn-bg) 85%, #000) !important; '
            ."color: var(--ahg-btn-text) !important; filter: none; }\n"
            ."a:not(.btn):not(.nav-link):not(.dropdown-item):not(.badge):not(.list-group-item.active) { color: var(--ahg-link-color); }\n" // active list items keep their white text (heratio#1616)
            .".sidebar, #sidebar-content { background-color: var(--ahg-sidebar-bg) !important; color: var(--ahg-sidebar-text) !important; }\n"
            .':root { --ahg-background-white: var(--ahg-background-light); --bs-body-bg: var(--ahg-background-light); '
              // Legacy bundled-CSS aliases - the AtoM-era theme bundle ships with hardcoded
              // green defaults on a parallel set of variable names (`--ahg-primary-color`,
              // `--ahg-accent-color`, etc.). Aliasing them onto the live theme palette neutralises
              // every rule that reads them - dropdown-hovers, action bars, toolbars and so on.
              .'--ahg-primary-color: var(--ahg-primary); --ahg-primary-dark: var(--ahg-secondary);'
              .'--ahg-accent-color: var(--ahg-primary); --ahg-accent-dark: var(--ahg-secondary);'
              // The bundle paints `.btn-primary` from `--ahg-button-bg` (its own hardcoded
              // #005837), while this sheet defines `--ahg-btn-bg`. Same colour, different
              // name - so every primary button stayed green whatever the operator picked.
              .'--ahg-button-bg: var(--ahg-btn-bg); --ahg-button-text: var(--ahg-btn-text);'
              .'--ahg-border-color: #dee2e6;'
              // Bootstrap list-group active state: bundle defaults are #dee2e6 light-grey bg
              // with dark text, but blades add `text-white` (looks unreadable). Override so
              // the .list-group-item.active state matches the configured palette.
              .'--bs-list-group-active-bg: var(--ahg-list-active-bg);'
              .'--bs-list-group-active-color: #fff;'
              .'--bs-list-group-active-border-color: var(--ahg-list-active-bg);'
              // Bootstrap 5 "success" subtle tints - re-derive from the configured success
              // colour (defaults to --ahg-primary). Themes admin's "Success color" field still
              // wins when the operator sets it explicitly.
              .'--bs-success-bg-subtle: color-mix(in srgb, var(--ahg-success) 12%, #fff);'
              .'--bs-success-border-subtle: color-mix(in srgb, var(--ahg-success) 35%, #fff);'
              .'--bs-success-text-emphasis: color-mix(in srgb, var(--ahg-success) 60%, #000);'
              .'--bs-success: var(--ahg-success);'
              ."}\n"
            // Direct .alert-success fallback for browsers that skip color-mix(); also kicks
            // in when a downstream stylesheet overrides --bs-success-bg-subtle.
            .'.alert-success { background-color: color-mix(in srgb, var(--ahg-success) 12%, #fff) !important; '
              .'border-color: color-mix(in srgb, var(--ahg-success) 35%, #fff) !important; '
              ."color: color-mix(in srgb, var(--ahg-success) 60%, #000) !important; }\n"
            // Defuse the bundle's aggressive `div[class*=action]` rule - that selector matches
            // way too broadly (e.g. .actions-row, .row-actions, .action-icons) and was painting
            // every action-related container green. Reset to transparent and let the .actions
            // bar's own grey background remain.
            ."div[class*=\"action\"] { background-color: transparent !important; }\n"
            .".actions { background-color: var(--ahg-card-header-bg, #495057) !important; }\n"
            .".action-bar, .button-bar, .toolbar, .record-actions, .item-actions, .btn-toolbar, .action-buttons { background: transparent !important; }\n"
            ."#wrapper { background: var(--ahg-background-light) !important; color: var(--ahg-body-text); }\n"
            ."body { background-color: var(--ahg-background-light) !important; color: var(--ahg-body-text) !important; }\n"
            ."#top-bar { background-color: var(--ahg-header-bg) !important; color: var(--ahg-header-text) !important; }\n"
            ."#top-bar, #top-bar .navbar-brand, #top-bar .nav-link, #top-bar .nav-link i { color: var(--ahg-header-text) !important; }\n"
            // Site description bar - entirely driven by themes settings (no inline-style fallback in master.blade)
            .".ahg-description-bar { background-color: var(--ahg-descbar-bg) !important; color: var(--ahg-descbar-text) !important; text-align: var(--ahg-descbar-align, left); }\n"
            .".ahg-description-bar a { color: var(--ahg-descbar-text) !important; text-decoration: underline; }\n"

            // ── Theme-wide overrides: re-tint Bootstrap "success/green" classes to the
            // configured primary so legacy blades that hardcode btn-success / bg-success
            // stop rendering green when the operator picks a non-green palette.
            //
            // Bootstrap 5.3 buttons read their styling from per-class CSS custom properties
            // (`--bs-btn-bg`, `--bs-btn-color`, `--bs-btn-hover-bg`, etc.). Overriding only
            // `background-color` leaves the hover/active states green; we therefore set the
            // entire variable family on each success-style selector.
            .'.btn-success, .btn.btn-success {'
              .'--bs-btn-color: #fff; --bs-btn-bg: var(--ahg-success); --bs-btn-border-color: var(--ahg-success);'
              .'--bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--ahg-success); --bs-btn-hover-border-color: var(--ahg-success);'
              .'--bs-btn-active-color: #fff; --bs-btn-active-bg: var(--ahg-success); --bs-btn-active-border-color: var(--ahg-success);'
              .'filter: none;'
            ."}\n"
            // Anything that is text on, or in, the success colour uses
            // --ahg-success-strong (60% toward black, as .alert-success text does),
            // so it stays readable whatever colour an admin picks: Bootstrap's
            // #28a745 is only 3.1:1 against white, WCAG AA needs 4.5:1
            // (heratio#1532 a11y baseline). Borders keep the chosen colour.
            .":root { --ahg-success-strong: color-mix(in srgb, var(--ahg-success) 60%, #000); }\n"
            .'.btn-outline-success, .atom-btn-outline-success {'
              .'--bs-btn-color: var(--ahg-success-strong); --bs-btn-border-color: var(--ahg-success);'
              .'--bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--ahg-success-strong); --bs-btn-hover-border-color: var(--ahg-success-strong);'
              .'--bs-btn-active-color: #fff; --bs-btn-active-bg: var(--ahg-success-strong); --bs-btn-active-border-color: var(--ahg-success-strong);'
              .'color: var(--ahg-success-strong) !important; border-color: var(--ahg-success) !important;'
              // An outline button is an outline: the theme's .btn gradient left
              // green text on dark green (heratio#1589).
              .'background: transparent !important;'
            ."}\n"
            .'.btn-outline-success:hover, .btn-outline-success:focus, .atom-btn-outline-success:hover, .atom-btn-outline-success:focus {'
              .'background-color: var(--ahg-success-strong) !important; color: #fff !important; border-color: var(--ahg-success) !important;'
            ."}\n"
            .'.atom-btn-success, .btn.atom-btn-success {'
              .'--bs-btn-color: #fff; --bs-btn-bg: var(--ahg-success-strong); --bs-btn-border-color: var(--ahg-success);'
              .'--bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--ahg-success-strong); --bs-btn-hover-border-color: var(--ahg-success-strong);'
              .'--bs-btn-active-color: #fff; --bs-btn-active-bg: var(--ahg-success-strong); --bs-btn-active-border-color: var(--ahg-success-strong);'
              .'background-color: var(--ahg-success-strong) !important; color: #fff !important; border-color: var(--ahg-success) !important;'
            ."}\n"
            .".bg-success { background-color: var(--ahg-success-strong) !important; color: #fff !important; }\n"
            .".text-success { color: var(--ahg-success-strong) !important; }\n"
            .".border-success { border-color: var(--ahg-success) !important; }\n"
            .".badge.bg-success { background-color: var(--ahg-success-strong) !important; color: #fff !important; }\n"

            // Dropdown headers inherit the primary tint
            .".dropdown-header { color: var(--ahg-primary) !important; font-weight: 600; }\n";
    }

    public function ahgSection(Request $request, string $group)
    {
        $checkboxFields = [
            // general
            'ahg_theme_enabled', 'ahg_show_branding', 'enable_glam_browse',
            // spectrum
            'spectrum_enabled', 'spectrum_auto_create_movement', 'spectrum_require_photos',
            'spectrum_email_notifications', 'spectrum_enable_barcodes', 'spectrum_auto_numbering',
            'spectrum_require_insurance', 'spectrum_require_valuation',
            // media
            'media_autoplay', 'media_show_controls', 'media_loop', 'media_show_waveform',
            'media_transcription_enabled', 'media_show_download',
            // photos
            'photo_create_thumbnails', 'photo_extract_exif', 'photo_auto_rotate',
            'photo_auto_orient', 'photo_exif_strip', 'photo_watermark_enabled',
            // data_protection
            'dp_enabled', 'dp_notify_overdue', 'dp_anonymize_on_delete', 'dp_audit_logging',
            'dp_consent_required', 'dp_auto_deadline', 'dp_require_dpo_approval',
            // iiif
            'iiif_enabled', 'iiif_show_navigator', 'iiif_show_rotation', 'iiif_show_fullscreen',
            'iiif_enable_annotations',
            // jobs
            'jobs_enabled', 'jobs_notify_failure', 'jobs_notify_on_failure',
            // faces
            'face_detect_enabled', 'face_auto_match', 'face_auto_link', 'face_blur_unmatched',
            'face_store_embeddings', 'face_save_crops',
            // fuseki
            'fuseki_sync_enabled', 'fuseki_queue_enabled', 'fuseki_sync_on_save',
            'fuseki_sync_on_delete', 'fuseki_cascade_delete',
            // ingest
            'ingest_ner', 'ingest_ocr', 'ingest_virus_scan', 'ingest_summarize',
            'ingest_spellcheck', 'ingest_translate', 'ingest_format_id', 'ingest_face_detect',
            'ingest_create_records', 'ingest_generate_sip', 'ingest_generate_aip', 'ingest_generate_dip',
            'ingest_thumbnails', 'ingest_reference',
            // encryption
            'encryption_enabled', 'encryption_encrypt_derivatives',
            'encryption_field_contact_details', 'encryption_field_financial_data',
            'encryption_field_donor_information', 'encryption_field_personal_notes',
            'encryption_field_access_restrictions',
            // voice_ai
            'voice_enabled', 'voice_continuous_listening', 'voice_show_floating_btn',
            'voice_hover_read_enabled', 'voice_audit_ai_calls',
            // integrity
            'integrity_enabled', 'integrity_auto_baseline', 'integrity_notify_on_failure',
            'integrity_notify_on_mismatch',
            // multi_tenant
            'tenant_enabled', 'tenant_enforce_filter', 'tenant_show_switcher', 'tenant_allow_branding',
            // metadata
            'meta_extract_on_upload', 'meta_auto_populate', 'meta_images', 'meta_pdf', 'meta_office',
            'meta_video', 'meta_audio', 'meta_extract_gps', 'meta_extract_technical',
            'meta_extract_xmp', 'meta_extract_iptc', 'meta_overwrite_existing',
            'meta_create_access_points', 'meta_field_mappings',
            'meta_dam_batch_mode', 'meta_dam_preserve_filename', 'meta_dam_extract_color',
            'meta_dam_extract_faces', 'meta_dam_auto_tag', 'meta_dam_generate_thumbnail',
            'meta_dam_thumb_small', 'meta_dam_thumb_medium', 'meta_dam_thumb_large', 'meta_dam_thumb_preview',
            'map_title_dam', 'map_creator_dam', 'map_keywords_dam', 'map_description_dam',
            'map_date_dam', 'map_copyright_dam', 'map_technical_dam', 'map_gps_dam',
            'meta_replace_placeholders', 'meta_extract_images', 'meta_extract_pdf',
            'meta_extract_office', 'meta_extract_video', 'meta_extract_audio',
            // accession
            'accession_auto_assign_enabled', 'accession_allow_container_barcodes',
            'accession_require_appraisal', 'accession_require_donor_agreement',
            'accession_rights_inheritance_enabled',
            // portable_export
            'portable_export_enabled', 'portable_export_include_objects',
            'portable_export_include_thumbnails', 'portable_export_include_references',
            'portable_export_include_masters', 'portable_export_description_button',
            'portable_export_clipboard_button',
            // security
            'security_lockout_enabled', 'security_force_password_change',
            'security_password_expiry_notify',
            // ai_condition
            'ai_condition_auto_scan', 'ai_condition_overlay_enabled',
            // features
            'enable_3d_viewer', 'enable_iiif', 'research_booking_enabled',
            // email
            'access_request_email_notifications', 'research_email_notifications',
            'workflow_email_notifications',
            // ftp
            'ftp_passive_mode',
        ];

        $selectFields = [
            'spectrum_default_currency' => ['ZAR' => 'ZAR', 'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP'],
            // #106: 5-tier player dispatch (heratio default; legacy
            // 'basic' / 'enhanced' values still accepted by App\Support\
            // MediaSettings::playerType() and remapped to 'heratio').
            'media_player_type' => [
                'heratio' => 'Heratio (Recommended)',
                'heratio-minimal' => 'Heratio-minimal',
                'plyr' => 'Plyr',
                'videojs' => 'Video.js',
                'native' => 'Native HTML5',
            ],
            'photo_max_upload_size' => ['5242880' => '5 MB', '10485760' => '10 MB', '20971520' => '20 MB', '52428800' => '50 MB'],
            'dp_default_regulation' => ['popia' => 'POPIA (South Africa)', 'gdpr' => 'GDPR (EU)', 'paia' => 'PAIA (South Africa)', 'ccpa' => 'CCPA (California)'],
            'iiif_viewer' => ['openseadragon' => 'OpenSeadragon', 'mirador' => 'Mirador', 'leaflet' => 'Leaflet-IIIF'],
            'face_detect_backend' => ['local' => 'Local (Python)', 'aws' => 'AWS Rekognition', 'azure' => 'Azure Face API'],
            'ftp_protocol' => ['sftp' => 'SFTP', 'ftp' => 'FTP', 'ftps' => 'FTPS'],
            'voice_llm_provider' => ['local' => 'Local (Ollama)', 'cloud' => 'Cloud (Anthropic)', 'hybrid' => 'Hybrid'],
            'voice_cloud_model' => ['claude-sonnet-4-20250514' => 'Claude Sonnet 4', 'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5'],
            'ingest_default_sector' => ['archive' => 'Archive', 'museum' => 'Museum', 'library' => 'Library', 'gallery' => 'Gallery', 'dam' => 'DAM'],
            'ingest_default_standard' => ['isadg' => 'ISAD(G)', 'dacs' => 'DACS', 'rad' => 'RAD', 'dc' => 'Dublin Core'],
            'accession_default_priority' => ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'],
            'ai_condition_notify_grade' => ['poor' => 'Poor', 'fair' => 'Fair', 'good' => 'Good'],
            'default_sector' => ['archive' => 'Archive', 'museum' => 'Museum', 'library' => 'Library', 'gallery' => 'Gallery', 'dam' => 'DAM'],
            'integrity_default_algorithm' => ['sha256' => 'SHA-256', 'sha512' => 'SHA-512', 'md5' => 'MD5'],
            'portable_export_default_mode' => ['read_only' => 'Read Only', 'editable' => 'Editable'],
            'portable_export_default_culture' => ['en' => 'English', 'af' => 'Afrikaans', 'zu' => 'Zulu'],
            'voice_language' => ['en-US' => 'English (US)', 'en-GB' => 'English (UK)', 'de-DE' => 'German', 'af-ZA' => 'Afrikaans'],
            'ingest_spellcheck_lang' => ['en_ZA' => 'English (ZA)', 'en_US' => 'English (US)', 'af' => 'Afrikaans'],
        ];

        $colorFields = [
            'ahg_primary_color', 'ahg_secondary_color', 'ahg_card_header_bg', 'ahg_card_header_text',
            'ahg_button_bg', 'ahg_button_text', 'ahg_link_color', 'ahg_sidebar_bg', 'ahg_sidebar_text',
            'ahg_success_color', 'ahg_danger_color', 'ahg_warning_color', 'ahg_info_color',
            'ahg_light_color', 'ahg_dark_color', 'ahg_muted_color', 'ahg_border_color',
            'ahg_body_bg', 'ahg_body_text',
        ];

        $passwordFields = ['ftp_password', 'voice_anthropic_api_key', 'ai_condition_api_key',
            'fuseki_password', 'azure_face_key'];

        $textareaFields = ['ahg_custom_css'];

        if ($request->isMethod('post')) {
            $postedSettings = $request->input('settings', []);
            // For checkboxes: unchecked checkboxes are not submitted, so set them to '0'
            $allKeys = DB::table('ahg_settings')
                ->where('setting_group', $group)
                ->pluck('setting_key')
                ->toArray();
            foreach ($allKeys as $key) {
                if (in_array($key, $checkboxFields)) {
                    // The view posts a hidden "0" before every switch, so the key
                    // is ALWAYS present - isset() saved '1' for an unticked switch,
                    // and no toggle on these pages could be turned off (since v0.18.4).
                    $value = in_array($postedSettings[$key] ?? '0', ['1', 'true', 'on', 'yes'], true) ? '1' : '0';
                } else {
                    $value = $postedSettings[$key] ?? '';
                }
                // #1395(D) - a blank write-only secret field means "keep current"; don't wipe it.
                if ($this->service->isBlankSecret($key, $value)) {
                    continue;
                }
                // #1395(D) - encrypt secrets at rest before persisting.
                $value = $this->service->concealSecret($key, $value);
                DB::table('ahg_settings')
                    ->where('setting_key', $key)
                    ->update(['setting_value' => $value]);
            }
            if ($group === 'general') {
                $cssFailures = $this->regenerateThemeCss();
                if (! empty($cssFailures)) {
                    return redirect()->route('settings.ahg', $group)->with('warning', __(':group settings were saved, but the theme CSS file(s) could not be written (:files) - generated colours (e.g. the footer) will not update until public/css and public/vendor/ahg-theme-b5/css are writable by the web server.', ['group' => ucfirst(str_replace('_', ' ', $group)), 'files' => implode(', ', array_map('basename', $cssFailures))]));
                }
            }

            return redirect()->route('settings.ahg', $group)->with('success', __(':group settings saved.', ['group' => ucfirst(str_replace('_', ' ', $group))]));
        }

        $settings = DB::table('ahg_settings')
            ->where('setting_group', $group)
            ->orderBy('setting_key')
            ->select('id', 'setting_key', 'setting_value', 'setting_group', 'description', 'setting_type')
            ->get();

        $groupLabel = ucfirst(str_replace('_', ' ', $group));

        $ahgGroupIcons = [
            'accession' => 'fa-inbox', 'ai_condition' => 'fa-robot', 'compliance' => 'fa-clipboard-check',
            'data_protection' => 'fa-user-shield', 'email' => 'fa-envelope', 'encryption' => 'fa-lock',
            'faces' => 'fa-user-circle', 'features' => 'fa-star', 'fuseki' => 'fa-project-diagram',
            'general' => 'fa-palette', 'iiif' => 'fa-images', 'ingest' => 'fa-file-import',
            'integrity' => 'fa-check-double', 'jobs' => 'fa-tasks', 'media' => 'fa-play-circle',
            'metadata' => 'fa-tags', 'multi_tenant' => 'fa-building', 'photos' => 'fa-camera',
            'portable_export' => 'fa-compact-disc', 'security' => 'fa-shield-alt',
            'spectrum' => 'fa-archive', 'voice_ai' => 'fa-microphone', 'ftp' => 'fa-server',
            'sharepoint' => 'fa-cloud',
        ];
        $groupIcon = $ahgGroupIcons[$group] ?? 'fa-puzzle-piece';

        $ahgGroupLabels = [
            'general' => 'Theme Configuration',
            'email' => 'Email',
            'metadata' => 'Metadata Extraction',
            'media' => 'Media Player',
            'jobs' => 'Background Jobs',
            'spectrum' => 'Museum / Collections',
            'photos' => 'Condition Photos',
            'data_protection' => 'Data Protection',
            'iiif' => 'IIIF Viewer',
            'faces' => 'Face Detection',
            'fuseki' => 'Fuseki / RIC',
            'ingest' => 'Data Ingest',
            'accession' => 'Accession Management',
            'encryption' => 'Encryption',
            'voice_ai' => 'Voice & AI',
            'integrity' => 'Integrity',
            'multi_tenant' => 'Multi-Tenancy',
            'portable_export' => 'Portable Export',
            'security' => 'Security',
            'features' => 'Features',
            'compliance' => 'Compliance',
            'ftp' => 'FTP / SFTP',
            'ai_condition' => 'AI Condition Assessment',
            'sharepoint' => 'SharePoint Integration',
        ];
        $groupLabel = $ahgGroupLabels[$group] ?? ucfirst(str_replace('_', ' ', $group));

        return view('ahg-settings::ahg-section', compact(
            'settings', 'group', 'groupLabel', 'groupIcon',
            'checkboxFields', 'selectFields', 'colorFields', 'passwordFields', 'textareaFields'
        ));
    }

    // ─── 1. Clipboard ──────────────────────────────────────────────────
    public function clipboard(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('clipboard');

        $settingNames = [
            'clipboard_save_max_age',
            'clipboard_send_enabled',
            'clipboard_send_url',
            'clipboard_send_button_text',
            'clipboard_send_message_html',
            'clipboard_send_http_method',
            'clipboard_export_digitalobjects_enabled',
        ];
        $defaults = [
            'clipboard_save_max_age' => '0',
            'clipboard_send_enabled' => '0',
            'clipboard_send_button_text' => 'Send',
            'clipboard_send_message_html' => 'Sending...',
            'clipboard_send_http_method' => 'POST',
            'clipboard_export_digitalobjects_enabled' => '0',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.clipboard')->with('success', __('Clipboard settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? ($defaults[$name] ?? '');
        }

        return view('ahg-settings::clipboard', compact('settings', 'menu'));
    }

    // ─── 2. CSV Validator ────────────────────────────────────────────────
    public function csvValidator(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('csv-validator');

        if ($request->isMethod('post')) {
            $value = $request->input('settings.csv_validator_default_import_behaviour', '0');
            $this->service->saveSetting('csv_validator_default_import_behaviour', null, $value, $culture);

            return redirect()->route('settings.csv-validator')->with('success', __('CSV Validator settings saved.'));
        }

        $settings = [
            'csv_validator_default_import_behaviour' => $this->service->getSetting('csv_validator_default_import_behaviour', null, $culture) ?? '0',
        ];

        return view('ahg-settings::csv-validator', compact('settings', 'menu'));
    }

    // ─── 3. Diacritics ──────────────────────────────────────────────────
    public function diacritics(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('diacritics');

        if ($request->isMethod('post')) {
            $diacriticsVal = $request->input('settings.diacritics', '0');
            $this->service->saveSetting('diacritics', null, $diacriticsVal, $culture);

            // Handle YAML file upload
            if ($request->hasFile('mappings') && $request->file('mappings')->isValid()) {
                $file = $request->file('mappings');
                $destPath = storage_path('app/diacritics_mapping.yml');
                try {
                    $file->move(dirname($destPath), basename($destPath));
                } catch (\Exception $e) {
                    return redirect()->route('settings.diacritics')->with('error', __('Unable to upload diacritics mapping yaml file.'));
                }
            }

            return redirect()->route('settings.diacritics')->with('success', __('Diacritics settings saved.'));
        }

        $settings = [
            'diacritics' => $this->service->getSetting('diacritics', null, $culture) ?? '0',
        ];

        return view('ahg-settings::diacritics', compact('settings', 'menu'));
    }

    // ─── 4. DIP Upload ──────────────────────────────────────────────────
    public function dipUpload(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('dip-upload');

        if ($request->isMethod('post')) {
            $value = $request->input('settings.stripExtensions', '0');
            $this->service->saveSetting('stripExtensions', null, $value, $culture);

            return redirect()->route('settings.dip-upload')->with('success', __('DIP upload settings saved.'));
        }

        $settings = [
            'stripExtensions' => $this->service->getSetting('stripExtensions', null, $culture) ?? '0',
        ];

        return view('ahg-settings::dip-upload', compact('settings', 'menu'));
    }

    // ─── 5. Finding Aid ─────────────────────────────────────────────────
    public function findingAid(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('finding-aid');

        $settingMap = [
            'finding_aids_enabled' => 'findingAidsEnabled',
            'finding_aid_format' => 'findingAidFormat',
            'finding_aid_model' => 'findingAidModel',
            'public_finding_aid' => 'publicFindingAid',
        ];
        $defaults = [
            'finding_aids_enabled' => '1',
            'finding_aid_format' => 'pdf',
            'finding_aid_model' => 'inventory-summary',
            'public_finding_aid' => '1',
        ];

        if ($request->isMethod('post')) {
            // AtoM SettingsFindingAidForm uses setNameFormat('finding_aid[%s]')
            foreach ($settingMap as $formKey => $dbName) {
                $value = $request->input("finding_aid.{$formKey}", $request->input("settings.{$formKey}", ''));
                $this->service->saveSetting($dbName, null, $value, $culture);
            }

            return redirect()->route('settings.finding-aid')->with('success', __('Finding aid settings saved.'));
        }

        $settings = [];
        foreach ($settingMap as $formKey => $dbName) {
            $settings[$formKey] = $this->service->getSetting($dbName, null, $culture) ?? ($defaults[$formKey] ?? '');
        }

        return view('ahg-settings::finding-aid', compact('settings', 'menu'));
    }

    // ─── 6. Inventory ───────────────────────────────────────────────────
    public function inventory(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('inventory');

        // Get levels of description from taxonomy
        $levels = DB::table('term')
            ->join('term_i18n', function ($j) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', '=', 'en');
            })
            ->where('term.taxonomy_id', 34)
            ->orderBy('term_i18n.name')
            ->select('term.id', 'term_i18n.name')
            ->get();

        // Get currently selected levels
        $currentValue = $this->service->getSetting('inventory_levels', null, $culture) ?? '';
        $selectedLevels = [];
        if (! empty($currentValue)) {
            $unserialized = @unserialize($currentValue, ['allowed_classes' => false]);
            if (is_array($unserialized)) {
                $selectedLevels = $unserialized;
            }
        }

        if ($request->isMethod('post')) {
            $selected = $request->input('settings.levels', []);
            $serialized = serialize($selected);
            $this->service->saveSetting('inventory_levels', null, $serialized, $culture);

            return redirect()->route('settings.inventory')->with('success', __('Inventory settings saved.'));
        }

        return view('ahg-settings::inventory', compact('menu', 'levels', 'selectedLevels'));
    }

    // ─── 7. Markdown ────────────────────────────────────────────────────
    public function markdown(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('markdown');

        if ($request->isMethod('post')) {
            $value = $request->input('settings.enabled', '1');
            $this->service->saveSetting('markdown_enabled', null, $value, $culture);

            return redirect()->route('settings.markdown')->with('success', __('Markdown settings saved.'));
        }

        $settings = [
            'enabled' => $this->service->getSetting('markdown_enabled', null, $culture) ?? '1',
        ];

        return view('ahg-settings::markdown', compact('settings', 'menu'));
    }

    // ─── 8. Permissions ─────────────────────────────────────────────────
    public function permissions(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('permissions');

        // Get right basis terms from taxonomy 68
        $basis = DB::table('term')
            ->join('term_i18n', function ($j) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', '=', 'en');
            })
            ->where('term.taxonomy_id', 68)
            ->orderBy('term_i18n.name')
            ->select('term.id', 'term_i18n.name')
            ->get()
            ->mapWithKeys(fn ($t) => [strtolower(str_replace(' ', '-', $t->name)) => $t->name])
            ->toArray();

        // Get right act terms from taxonomy 67
        $acts = DB::table('term')
            ->join('term_i18n', function ($j) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', '=', 'en');
            })
            ->where('term.taxonomy_id', 67)
            ->orderBy('term_i18n.name')
            ->select('term.id', 'term_i18n.name')
            ->get();

        // Get PREMIS access statements from setting table (scope = 'access_statement')
        $accessStatements = [];
        $stmtRows = DB::table('setting')
            ->leftJoin('setting_i18n', function ($j) use ($culture) {
                $j->on('setting.id', '=', 'setting_i18n.id')->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.scope', 'access_statement')
            ->select('setting.id', 'setting.name', 'setting_i18n.value')
            ->get();
        foreach ($stmtRows as $row) {
            $accessStatements[$row->name] = $row->value ?? '';
        }

        // Get PREMIS permissions from granted_right table
        $grantedRights = [];
        if (Schema::hasTable('granted_right')) {
            $grantedRights = DB::table('granted_right')->get()->toArray();
        }

        // Copyright statement settings
        $copyrightStatementEnabled = $this->service->getSetting('digitalobject_copyright_statement_enabled', null, $culture) ?? '0';
        $copyrightStatement = $this->service->getSetting('digitalobject_copyright_statement', null, $culture) ?? '';
        $copyrightStatementApplyGlobally = $this->service->getSetting('digitalobject_copyright_statement_apply_globally', null, $culture) ?? '0';

        // Preservation system access statement
        $preservationEnabled = $this->service->getSetting('digitalobject_preservation_system_access_statement_enabled', null, $culture) ?? '0';
        $preservationStatement = $this->service->getSetting('digitalobject_preservation_system_access_statement', null, $culture) ?? '';

        if ($request->isMethod('post')) {
            // Save PREMIS access statements
            foreach ($request->input('access_statements', []) as $name => $value) {
                $existing = DB::table('setting')->where('name', $name)->where('scope', 'access_statement')->first();
                if ($existing) {
                    DB::table('setting_i18n')->updateOrInsert(
                        ['id' => $existing->id, 'culture' => $culture],
                        ['value' => $value]
                    );
                }
            }

            // Save copyright statement settings
            $this->service->saveSetting('digitalobject_copyright_statement_enabled', null, $request->input('copyrightStatementEnabled', '0'), $culture);
            $this->service->saveSetting('digitalobject_copyright_statement', null, $request->input('copyrightStatement', ''), $culture);
            $this->service->saveSetting('digitalobject_copyright_statement_apply_globally', null, $request->input('copyrightStatementApplyGlobally', '0'), $culture);

            // Save preservation statement settings
            $this->service->saveSetting('digitalobject_preservation_system_access_statement_enabled', null, $request->input('preservationStatementEnabled', '0'), $culture);
            $this->service->saveSetting('digitalobject_preservation_system_access_statement', null, $request->input('preservationStatement', ''), $culture);

            return redirect()->route('settings.permissions')->with('success', __('Permissions saved.'));
        }

        return view('ahg-settings::permissions', compact(
            'menu', 'basis', 'acts', 'accessStatements',
            'grantedRights', 'copyrightStatementEnabled', 'copyrightStatement',
            'copyrightStatementApplyGlobally', 'preservationEnabled', 'preservationStatement'
        ));
    }

    // ─── 9. Privacy Notification ────────────────────────────────────────
    public function privacyNotification(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('privacy-notification');

        if ($request->isMethod('post')) {
            $this->service->saveSetting('privacy_notification_enabled', null, $request->input('settings.privacy_notification_enabled', '0'), $culture);
            $this->service->saveSetting('privacy_notification', null, $request->input('settings.privacy_notification', ''), $culture);

            return redirect()->route('settings.privacy-notification')->with('success', __('Privacy notification settings saved.'));
        }

        $settings = [
            'privacy_notification_enabled' => $this->service->getSetting('privacy_notification_enabled', null, $culture) ?? '0',
            'privacy_notification' => $this->service->getSetting('privacy_notification', null, $culture) ?? '',
        ];

        return view('ahg-settings::privacy-notification', compact('settings', 'menu'));
    }

    // ─── 10. Uploads ────────────────────────────────────────────────────
    public function uploads(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('uploads');

        $settingNames = [
            'upload_quota',
            'enable_repository_quotas',
            'repository_quota',
            'explode_multipage_files',
        ];
        $defaults = [
            'upload_quota' => '-1',
            'enable_repository_quotas' => '1',
            'repository_quota' => '0',
            'explode_multipage_files' => '0',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.uploads')->with('success', __('Uploads settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? ($defaults[$name] ?? '');
        }

        return view('ahg-settings::uploads', compact('settings', 'menu'));
    }

    // ─── 11. Header Customizations ──────────────────────────────────────
    public function headerCustomizations(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('header-customizations');

        $staticDir = public_path('uploads');

        $settingNames = [
            'header_background_colour',
        ];

        if ($request->isMethod('post')) {
            // Save header background colour
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            // Ensure uploads directory exists
            if (! is_dir($staticDir)) {
                mkdir($staticDir, 0755, true);
            }

            // Handle logo upload
            if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
                $logoFile = $request->file('logo');
                if ($logoFile->getMimeType() === 'image/png') {
                    $logoFile->move($staticDir, 'logo.png');
                }
            }

            // Handle favicon upload
            if ($request->hasFile('favicon') && $request->file('favicon')->isValid()) {
                $faviconFile = $request->file('favicon');
                $mime = $faviconFile->getMimeType();
                if (in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico', 'image/icon'])) {
                    $faviconFile->move($staticDir, 'favicon.ico');
                    // Also copy to public root for direct access
                    copy($staticDir.DIRECTORY_SEPARATOR.'favicon.ico', public_path('favicon.ico'));
                }
            }

            // Handle restore default logo
            if ($request->input('restore_logo')) {
                $defaultLogoPath = public_path('vendor/ahg-theme-b5/images/logo.png');
                $logoImgPath = $staticDir.DIRECTORY_SEPARATOR.'logo.png';
                if (file_exists($defaultLogoPath)) {
                    copy($defaultLogoPath, $logoImgPath);
                } else {
                    return redirect()->route('settings.header-customizations')->with('error', __('Default logo not found.'));
                }
            }

            // Handle restore default favicon
            if ($request->input('restore_favicon')) {
                $defaultFaviconPath = resource_path('defaults/favicon.ico');
                $faviconImgPath = $staticDir.DIRECTORY_SEPARATOR.'favicon.ico';
                // Try multiple fallback locations for the default favicon
                $fallbackPaths = [
                    $defaultFaviconPath,
                    public_path('favicon.ico'),
                ];
                $restored = false;
                foreach ($fallbackPaths as $path) {
                    if (file_exists($path) && $path !== $faviconImgPath) {
                        copy($path, $faviconImgPath);
                        copy($faviconImgPath, public_path('favicon.ico'));
                        $restored = true;
                        break;
                    }
                }
                if (! $restored) {
                    // Remove custom favicon to fall back to default
                    if (file_exists($faviconImgPath)) {
                        unlink($faviconImgPath);
                    }
                }
            }

            return redirect()->route('settings.header-customizations')->with('success', __('Header customizations settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::header-customizations', compact('settings', 'menu'));
    }

    // ─── 12. Web Analytics ──────────────────────────────────────────────
    public function webAnalytics(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('web-analytics');

        $settingNames = [
            'google_analytics_api_key',
            'google_tag_manager_id',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.web-analytics')->with('success', __('Web analytics settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::web-analytics', compact('settings', 'menu'));
    }
}
