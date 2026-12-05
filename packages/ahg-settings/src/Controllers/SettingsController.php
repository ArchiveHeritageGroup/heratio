<?php

/**
 * SettingsController - Controller for Heratio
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
use AhgSettings\Services\SettingsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsController extends Controller
{
    private SettingsService $service;

    private array $scopeLabels = [
        '_global' => 'Global settings',
        'default_template' => 'Default templates',
        'ui_label' => 'User interface labels',
        'element_visibility' => 'Visible elements',
        'i18n_languages' => 'Languages',
        'oai' => 'OAI repository',
        'access_statement' => 'Access statement',
        // 'federation' removed - controlled by ahgFederationPlugin enable/disable in Plugin Management
    ];

    private array $scopeIcons = [
        '_global' => 'fa-cogs',
        'default_template' => 'fa-file-alt',
        'ui_label' => 'fa-tags',
        'element_visibility' => 'fa-eye',
        'i18n_languages' => 'fa-language',
        'oai' => 'fa-cloud',
        'access_statement' => 'fa-lock',
    ];

    private array $scopeDescriptions = [
        '_global' => 'Site title, base URL, search, identifiers, digital object derivatives, and other global options.',
        'default_template' => 'Default display templates for information objects, actors, and repositories.',
        'ui_label' => 'Customize labels used throughout the user interface.',
        'element_visibility' => 'Control which descriptive-standard fields are shown or hidden in ISAD, RAD, MODS, etc.',
        'i18n_languages' => 'Enabled languages for internationalization.',
        'oai' => 'OAI-PMH repository settings for metadata harvesting.',
        'access_statement' => 'Access statement configuration.',
    ];

    private array $menuNodes = [
        // Matching AtoM sidebar alphabetically + Heratio extras
        ['action' => 'index', 'label' => 'AHG Settings', 'icon' => 'fa-home'],
        ['action' => 'clipboard', 'label' => 'Clipboard', 'icon' => 'fa-paperclip'],
        ['action' => 'csv-validator', 'label' => 'CSV Validator', 'icon' => 'fa-check-circle'],
        ['action' => 'visible-elements', 'label' => 'Visible elements', 'icon' => 'fa-eye'],
        ['action' => 'default-template', 'label' => 'Default template', 'icon' => 'fa-file-alt'],
        ['action' => 'diacritics', 'label' => 'Diacritics', 'icon' => 'fa-font'],
        ['action' => 'digital-objects', 'label' => 'Digital object derivatives', 'icon' => 'fa-photo-video'],
        ['action' => 'dip-upload', 'label' => 'DIP upload', 'icon' => 'fa-upload'],
        ['action' => 'email', 'label' => 'Email', 'icon' => 'fa-envelope'],
        ['action' => 'finding-aid', 'label' => 'Finding Aid', 'icon' => 'fa-book'],
        ['action' => 'global', 'label' => 'Global', 'icon' => 'fa-globe'],
        ['action' => 'languages', 'label' => 'I18n languages', 'icon' => 'fa-language'],
        ['action' => 'identifier', 'label' => 'Identifiers', 'icon' => 'fa-fingerprint'],
        ['action' => 'inventory', 'label' => 'Inventory', 'icon' => 'fa-clipboard-list'],
        ['action' => 'markdown', 'label' => 'Markdown', 'icon' => 'fa-pen-fancy'],
        ['action' => 'oai', 'label' => 'OAI repository', 'icon' => 'fa-cloud'],
        ['action' => 'permissions', 'label' => 'Permissions', 'icon' => 'fa-user-lock'],
        ['action' => 'privacy-notification', 'label' => 'Privacy Notification', 'icon' => 'fa-user-shield'],
        ['action' => 'security', 'label' => 'Security', 'icon' => 'fa-shield-alt'],
        ['action' => 'site-information', 'label' => 'Site information', 'icon' => 'fa-info-circle'],
        ['action' => 'treeview', 'label' => 'Treeview', 'icon' => 'fa-sitemap'],
        ['action' => 'uploads', 'label' => 'Uploads', 'icon' => 'fa-cloud-upload-alt'],
        ['action' => 'interface-labels', 'label' => 'User interface labels', 'icon' => 'fa-tags'],
        ['action' => 'ai-condition', 'label' => 'AI Condition Assessment', 'icon' => 'fa-robot'],
        ['action' => 'header-customizations', 'label' => 'Header customizations', 'icon' => 'fa-heading'],
        ['action' => 'storage-service', 'label' => 'Storage service', 'icon' => 'fa-hdd'],
        ['action' => 'web-analytics', 'label' => 'Web analytics', 'icon' => 'fa-chart-bar'],
        ['action' => 'ldap', 'label' => 'LDAP authentication', 'icon' => 'fa-network-wired'],
        ['action' => 'levels', 'label' => 'Levels of description', 'icon' => 'fa-layer-group'],
        ['action' => 'paths', 'label' => 'Paths', 'icon' => 'fa-folder-open'],
        ['action' => 'preservation', 'label' => 'Preservation', 'icon' => 'fa-cloud-upload-alt'],
        ['action' => 'archivematica', 'label' => 'Archivematica Integration', 'icon' => 'fa-archive'],
        ['action' => 'webhooks', 'label' => 'Webhooks', 'icon' => 'fa-broadcast-tower'],
        ['action' => 'tts', 'label' => 'Text-to-Speech', 'icon' => 'fa-volume-up'],
        ['action' => 'icip-settings', 'label' => 'ICIP Settings', 'icon' => 'fa-shield-alt'],
        ['action' => 'sector-numbering', 'label' => 'Sector numbering', 'icon' => 'fa-hashtag'],
        ['action' => 'numbering-schemes', 'label' => 'Numbering schemes', 'icon' => 'fa-hashtag'],
        ['action' => 'dam-tools', 'label' => 'DAM tools', 'icon' => 'fa-photo-video'],
        ['action' => 'ai-services', 'label' => 'AI services', 'icon' => 'fa-brain'],
        ['action' => 'ahg-import', 'label' => 'Import settings', 'icon' => 'fa-upload'],
        ['action' => 'ahg-integration', 'label' => 'AHG Central', 'icon' => 'fa-cloud'],
        ['action' => 'page-elements', 'label' => 'Default page elements', 'icon' => 'fa-th-large'],
        // Heratio extras
        ['action' => 'system-info', 'label' => 'System information', 'icon' => 'fa-server'],
        ['action' => 'services', 'label' => 'Services monitor', 'icon' => 'fa-heartbeat'],
        ['action' => 'themes', 'label' => 'Theme configuration', 'icon' => 'fa-palette'],
        ['action' => 'cron-jobs', 'label' => 'Cron Jobs', 'icon' => 'fa-clock'],
    ];

    public function __construct(SettingsService $service)
    {
        $this->service = $service;
    }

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
            $this->service->saveEmailSettings(
                $request->input('settings', []),
                $request->input('notif_toggles', [])
            );

            return redirect()->route('settings.email')->with('success', __('Email settings saved.'));
        }

        return view('ahg-settings::email', [
            'menu' => $menu,
            'smtpSettings' => $emailData['smtp'],
            'notificationSettings' => $emailData['notification'],
            'templateSettings' => $emailData['template'],
            'notifToggles' => $emailData['toggles'],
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

    public function systemInfo()
    {
        $menu = $this->buildMenu('system-info');
        $info = $this->service->getSystemInfo();

        return view('ahg-settings::system-info', compact('info', 'menu'));
    }

    public function services()
    {
        $menu = $this->buildMenu('services');
        $serviceChecks = [];

        // Check MySQL
        try {
            DB::select('SELECT 1');
            $serviceChecks['MySQL'] = ['status' => 'ok', 'message' => 'Connected'];
        } catch (\Exception $e) {
            $serviceChecks['MySQL'] = ['status' => 'error', 'message' => $e->getMessage()];
        }

        // Check the search engine (OpenSearch or Elasticsearch). Through the HTTP
        // client so a secured server gets its credentials (SearchHostAuth); the
        // host setting already carries its scheme.
        try {
            $esHost = rtrim((string) config('services.elasticsearch.host', 'http://localhost:9200'), '/');
            $info = \Illuminate\Support\Facades\Http::timeout(3)->get($esHost);
            $health = \Illuminate\Support\Facades\Http::timeout(3)->get($esHost.'/_cluster/health');
            if ($health->successful()) {
                $engine = ($info->json('version.distribution') === 'opensearch' ? 'OpenSearch' : 'Elasticsearch').' '.$info->json('version.number');
                $serviceChecks['Search engine'] = ['status' => $health->json('status') ?? 'ok', 'message' => $engine.' - cluster '.($health->json('cluster_name') ?? 'unknown').' ('.($health->json('status') ?? 'unknown').')'];
            } else {
                $serviceChecks['Search engine'] = ['status' => 'warning', 'message' => 'HTTP '.$health->status()];
            }
        } catch (\Exception $e) {
            $serviceChecks['Search engine'] = ['status' => 'error', 'message' => 'Not available'];
        }

        // Check disk space
        $free = disk_free_space('/');
        $total = disk_total_space('/');
        $usedPct = round((1 - $free / $total) * 100, 1);
        $serviceChecks['Disk space'] = [
            'status' => $usedPct > 90 ? 'error' : ($usedPct > 75 ? 'warning' : 'ok'),
            'message' => round($free / 1073741824, 1).' GB free ('.$usedPct.'% used)',
        ];

        // Check uploads directory
        $uploadsPath = config('heratio.uploads_path');
        $serviceChecks['Uploads directory'] = [
            'status' => is_writable($uploadsPath) ? 'ok' : 'error',
            'message' => is_writable($uploadsPath) ? 'Writable' : 'Not writable or missing',
        ];

        return view('ahg-settings::services', compact('serviceChecks', 'menu'));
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

    /** Background variable => the text variable drawn on it (heratio#1532). */
    private const CONTRAST_PAIRS = [
        '--ahg-header-bg' => '--ahg-header-text',
        '--ahg-descbar-bg' => '--ahg-descbar-text',
        '--ahg-footer-bg' => '--ahg-footer-text',
        '--ahg-card-header-bg' => '--ahg-card-header-text',
        '--ahg-btn-bg' => '--ahg-btn-text',
        '--ahg-sidebar-bg' => '--ahg-sidebar-text',
    ];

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

    // ─── 13. AI Condition Assessment ──────────────────────────────────
    public function aiCondition(Request $request)
    {
        $menu = $this->buildMenu('ai-condition');

        // ── Load settings from ahg_settings (ai_condition group) ──
        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'ai_condition')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        // ── Statistics from ahg_ai_condition_assessment ──
        $stats = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'avg_score' => '--'];
        if (Schema::hasTable('ahg_ai_condition_assessment')) {
            try {
                $stats['total'] = DB::table('ahg_ai_condition_assessment')->count();
                $stats['confirmed'] = DB::table('ahg_ai_condition_assessment')
                    ->where('status', 'confirmed')->count();
                $stats['pending'] = DB::table('ahg_ai_condition_assessment')
                    ->where('status', 'pending')->count();
                $avg = DB::table('ahg_ai_condition_assessment')->avg('score');
                $stats['avg_score'] = $avg !== null ? number_format($avg, 1) : '--';
            } catch (\Throwable $e) {
                // Table may exist but columns differ - keep defaults
            }
        }

        // ── API Clients ──
        $clients = collect();
        if (Schema::hasTable('ahg_ai_condition_client')) {
            try {
                $clients = DB::table('ahg_ai_condition_client')->get();
            } catch (\Throwable $e) {
                // graceful fallback
            }
        }

        // ── Training contributions per client ──
        $trainingContributions = [];
        if (Schema::hasTable('ahg_ai_condition_training')) {
            try {
                $contribs = DB::table('ahg_ai_condition_training')
                    ->select(
                        'client_id',
                        DB::raw('COUNT(*) as total'),
                        DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending"),
                        DB::raw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved")
                    )
                    ->groupBy('client_id')
                    ->get();
                foreach ($contribs as $row) {
                    $trainingContributions[$row->client_id] = $row;
                }
            } catch (\Throwable $e) {
                // graceful fallback
            }
        }

        // ── Handle settings POST ──
        if ($request->isMethod('post') && $request->input('form_action') === 'save_settings') {
            $keys = [
                'ai_condition_service_url', 'ai_condition_api_key',
                'ai_condition_min_confidence', 'ai_condition_overlay_enabled',
                'ai_condition_auto_scan', 'ai_condition_notify_grade',
            ];
            $checkboxes = ['ai_condition_overlay_enabled', 'ai_condition_auto_scan'];

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - a blank write-only secret field means "keep current"; don't wipe it.
                if ($this->service->isBlankSecret($key, $value)) {
                    continue;
                }

                // #1395(D) - encrypt secrets at rest (ai_condition_api_key) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'ai_condition'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ai-condition')
                ->with('notice', __('AI Condition settings saved.'));
        }

        return view('ahg-settings::ai-condition', compact(
            'menu', 'settings', 'stats', 'clients', 'trainingContributions'
        ));
    }

    /**
     * POST /admin/ai/condition/client/save
     * Creates a new ahg_ai_condition_client row. Returns JSON for AJAX callers,
     * or redirects back to the settings page for normal form posts.
     */
    public function aiConditionClientSave(Request $request)
    {
        $wantsJson = $request->expectsJson() || $request->ajax();

        if (! Schema::hasTable('ahg_ai_condition_client')) {
            return $wantsJson
                ? response()->json(['success' => false, 'error' => 'Client table not provisioned.'], 500)
                : back()->with('error', __('AI condition client table not provisioned.'));
        }

        $name = trim((string) $request->input('name'));
        $email = trim((string) $request->input('email'));
        if ($name === '' || $email === '') {
            return $wantsJson
                ? response()->json(['success' => false, 'error' => 'Name and email are required.'], 422)
                : back()->with('error', __('Name and email are required.'));
        }

        try {
            $apiKey = 'ahgaic_'.bin2hex(random_bytes(24));
            $id = DB::table('ahg_ai_condition_client')->insertGetId([
                'name' => $name,
                'organization' => $request->input('organization') ?: null,
                'email' => $email,
                'tier' => $request->input('tier', 'free'),
                'api_key' => $apiKey,
                'monthly_limit' => (int) $request->input('monthly_limit', 50),
                'scans_used' => 0,
                'is_active' => 1,
                'can_contribute_training' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($wantsJson) {
                return response()->json(['success' => true, 'id' => $id, 'api_key' => $apiKey]);
            }

            return redirect()->route('settings.ai-condition')
                ->with('notice', __('API client created. Key: :key', ['key' => $apiKey]));
        } catch (\Throwable $e) {
            \Log::error('aiConditionClientSave failed: '.$e->getMessage());

            return $wantsJson
                ? response()->json(['success' => false, 'error' => $e->getMessage()], 500)
                : back()->with('error', __('Failed to create client: :message', ['message' => $e->getMessage()]));
        }
    }

    /**
     * POST /admin/ai/condition/client/revoke
     */
    public function aiConditionClientRevoke(Request $request)
    {
        $id = (int) $request->input('id');
        if (! $id || ! Schema::hasTable('ahg_ai_condition_client')) {
            return response()->json(['success' => false, 'error' => 'Invalid request.'], 422);
        }
        DB::table('ahg_ai_condition_client')->where('id', $id)->update(['is_active' => 0, 'updated_at' => now()]);

        return response()->json(['success' => true]);
    }

    /**
     * POST /admin/ai/condition/client/training-toggle
     */
    public function aiConditionClientTrainingToggle(Request $request)
    {
        $id = (int) $request->input('id');
        $enabled = (int) $request->input('enabled') ? 1 : 0;
        if (! $id || ! Schema::hasTable('ahg_ai_condition_client')) {
            return response()->json(['success' => false, 'error' => 'Invalid request.'], 422);
        }
        DB::table('ahg_ai_condition_client')->where('id', $id)->update([
            'can_contribute_training' => $enabled,
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * GET /admin/ai/condition/api-test
     * Pings the configured AI condition service URL and returns its JSON response.
     */
    public function aiConditionApiTest()
    {
        $url = DB::table('ahg_settings')
            ->where('setting_group', 'ai_condition')
            ->where('setting_key', 'ai_condition_service_url')
            ->value('setting_value');

        if (empty($url)) {
            return response()->json(['success' => false, 'error' => 'AI condition service URL not configured.']);
        }

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(5)->get(rtrim($url, '/').'/health');
            if ($response->successful()) {
                return response()->json(['success' => true, 'data' => $response->json()]);
            }

            return response()->json(['success' => false, 'error' => 'Service returned HTTP '.$response->status()]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ─── Accession Management ──────────────────────────────────────────
    public function accessionSettings(Request $request)
    {
        $menu = $this->buildMenu('accession');

        // ── Load settings from ahg_settings (accession group) ──
        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'accession')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        // ── Handle POST ──
        if ($request->isMethod('post')) {
            $keys = [
                'accession_numbering_mask',
                'accession_default_priority',
                'accession_auto_assign_enabled',
                'accession_require_donor_agreement',
                'accession_require_appraisal',
                'accession_allow_container_barcodes',
                'accession_rights_inheritance_enabled',
                'accession_caais_enabled',
            ];
            $checkboxes = [
                'accession_auto_assign_enabled',
                'accession_require_donor_agreement',
                'accession_require_appraisal',
                'accession_allow_container_barcodes',
                'accession_rights_inheritance_enabled',
                'accession_caais_enabled',
            ];

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'accession'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.accession')
                ->with('notice', __('Accession settings saved.'));
        }

        return view('ahg-settings::accession-settings', compact('menu', 'settings'));
    }

    /**
     * Audit Trail Settings - structured card view cloned from AtoM settingsSuccess.php.
     */
    public function auditSettings(Request $request)
    {
        $menu = $this->buildMenu('audit');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'audit')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $allKeys = [
                'audit_enabled', 'audit_views', 'audit_searches', 'audit_downloads',
                'audit_api_requests', 'audit_authentication', 'audit_sensitive_access',
                'audit_mask_sensitive', 'audit_ip_anonymize',
            ];
            $posted = $request->input('settings', []);
            foreach ($allKeys as $key) {
                $value = isset($posted[$key]) ? '1' : '0';
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'audit'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.ahg.audit')
                ->with('success', __('Audit Trail settings saved.'));
        }

        return view('ahg-settings::audit-settings', compact('menu', 'settings'));
    }

    /**
     * Background Jobs Settings - structured card view cloned from AtoM @case('jobs').
     */
    public function jobsSettings(Request $request)
    {
        $menu = $this->buildMenu('jobs');

        $allKeys = [
            'jobs_enabled', 'jobs_max_concurrent', 'jobs_timeout',
            'jobs_retry_attempts', 'jobs_cleanup_days',
            'jobs_notify_on_failure', 'jobs_notify_email',
        ];
        $checkboxKeys = ['jobs_enabled', 'jobs_notify_on_failure'];

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            foreach (DB::table('ahg_settings')->where('setting_group', 'jobs')->get() as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post') && Schema::hasTable('ahg_settings')) {
            $posted = $request->input('settings', []);
            foreach ($allKeys as $key) {
                $value = in_array($key, $checkboxKeys)
                    ? (isset($posted[$key]) ? 'true' : 'false')
                    : ($posted[$key] ?? '');
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'jobs'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.ahg.jobs')
                ->with('success', __('Background Jobs settings saved.'));
        }

        return view('ahg-settings::jobs-settings', compact('menu', 'settings'));
    }

    // ─── 14. Storage Service ────────────────────────────────────────────
    public function storageService(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('storage-service');

        $settingNames = [
            'storage_service_url',
            'storage_service_api_key',
            'storage_service_username',
            'storage_service_type',
            'storage_service_enabled',
        ];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $value = $request->input("settings.{$name}", '');
                $this->service->saveSetting($name, null, $value, $culture);
            }

            return redirect()->route('settings.storage-service')->with('success', __('Storage service settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::storage-service', compact('settings', 'menu'));
    }

    /**
     * Error Log management page.
     */
    public function errorLog(Request $request)
    {
        // Handle POST actions
        if ($request->isMethod('post')) {
            $authUser = \Illuminate\Support\Facades\Auth::id();

            if ($request->filled('resolve_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('resolve_id'))
                    ->update(['resolved_at' => now(), 'resolved_by' => $authUser, 'is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('Error resolved.'));
            }

            if ($request->filled('reopen_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('reopen_id'))
                    ->update(['resolved_at' => null, 'resolved_by' => null]);

                return redirect()->route('settings.error-log')->with('success', __('Error reopened.'));
            }

            if ($request->has('mark_read')) {
                DB::table('ahg_error_log')
                    ->where('is_read', 0)
                    ->update(['is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('All errors marked as read.'));
            }

            if ($request->has('resolve_all')) {
                DB::table('ahg_error_log')
                    ->whereNull('resolved_at')
                    ->update(['resolved_at' => now(), 'resolved_by' => $authUser, 'is_read' => 1]);

                return redirect()->route('settings.error-log')->with('success', __('All open errors resolved.'));
            }

            if ($request->has('clear_old')) {
                $days = max(1, (int) $request->input('clear_days', 30));
                DB::table('ahg_error_log')
                    ->where('created_at', '<', DB::raw("DATE_SUB(NOW(), INTERVAL {$days} DAY)"))
                    ->delete();

                return redirect()->route('settings.error-log')->with('success', __('Errors older than :count days cleared.', ['count' => $days]));
            }

            if ($request->filled('delete_id')) {
                DB::table('ahg_error_log')
                    ->where('id', $request->input('delete_id'))
                    ->delete();

                return redirect()->route('settings.error-log')->with('success', __('Error deleted.'));
            }

            return redirect()->route('settings.error-log');
        }

        // GET: Query with filters
        $statusFilter = $request->get('status', 'open');
        $levelFilter = $request->get('level', '');
        $searchFilter = $request->get('search', '');
        $page = max(1, (int) $request->get('page', 1));
        $limit = 25;

        $query = DB::table('ahg_error_log')
            ->where('url', 'LIKE', '%'.$request->getHost().'%');

        if ($statusFilter === 'open') {
            $query->whereNull('resolved_at');
        } elseif ($statusFilter === 'resolved') {
            $query->whereNotNull('resolved_at');
        }
        // 'all' shows both open and resolved - no filter needed

        if ($levelFilter) {
            $query->where('level', $levelFilter);
        }

        if ($searchFilter) {
            $query->where(function ($q) use ($searchFilter) {
                $q->where('message', 'like', "%{$searchFilter}%")
                    ->orWhere('url', 'like', "%{$searchFilter}%")
                    ->orWhere('file', 'like', "%{$searchFilter}%")
                    ->orWhere('exception_class', 'like', "%{$searchFilter}%");
            });
        }

        $total = (clone $query)->count();
        $totalPages = $limit > 0 ? (int) ceil($total / $limit) : 1;

        $entries = $query
            ->orderByDesc('created_at')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        // Stats (scoped to this instance)
        $hostFilter = fn ($q) => $q->where('url', 'LIKE', '%'.$request->getHost().'%');
        $openCount = DB::table('ahg_error_log')->where($hostFilter)->whereNull('resolved_at')->count();
        $resolvedCount = DB::table('ahg_error_log')->where($hostFilter)->whereNotNull('resolved_at')->count();
        $unreadCount = DB::table('ahg_error_log')->where($hostFilter)->where('is_read', 0)->count();
        $todayCount = DB::table('ahg_error_log')->where($hostFilter)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        return view('ahg-settings::errorLog', [
            'entries' => $entries,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => $totalPages,
            'openCount' => $openCount,
            'resolvedCount' => $resolvedCount,
            'unreadCount' => $unreadCount,
            'todayCount' => $todayCount,
            'filters' => [
                'status' => $statusFilter,
                'level' => $levelFilter,
                'search' => $searchFilter,
            ],
        ]);
    }

    /**
     * Pre-enable installation check. The GUI "enable" action only flips
     * atom_plugin.is_enabled; it does not run composer or the plugin's
     * install.sql. A plugin may define record_check_query - a SELECT probe over
     * its own tables. If that probe throws, the schema is not installed and
     * enabling the plugin would break its pages, so we block with a message.
     * Returns an error string to block the enable, or null when it is safe (or
     * cannot be determined) to enable.
     */
    private function pluginInstallationError(object $plugin): ?string
    {
        $probe = trim((string) ($plugin->record_check_query ?? ''));
        if ($probe !== '' && stripos($probe, 'select') === 0) {
            try {
                DB::select($probe);
            } catch (\Throwable $e) {
                return 'plugin schema not installed. Run the plugin installation first.';
            }
        }

        return null;
    }

    public function plugins(Request $request)
    {
        if ($request->isMethod('post')) {
            $action = $request->input('plugin_action');
            $pluginName = $request->input('plugin_name');

            if ($action && $pluginName) {
                $plugin = DB::table('atom_plugin')->where('name', $pluginName)->first();

                if ($plugin && $action === 'enable') {
                    // Enabling only flips a flag; it does NOT install code or schema.
                    // Block (with a message) if the plugin's backing schema is absent,
                    // so we never surface a plugin that would then break its pages.
                    if ($err = $this->pluginInstallationError($plugin)) {
                        return redirect()->route('settings.plugins')
                            ->with('error', __('Cannot enable ":plugin": :error', ['plugin' => $pluginName, 'error' => $err]));
                    }

                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['is_enabled' => 1, 'enabled_at' => now(), 'updated_at' => now()]);

                    return redirect()->route('settings.plugins')->with('success', __('Plugin ":plugin" enabled.', ['plugin' => $pluginName]));
                }

                if ($plugin && $action === 'disable') {
                    if ($plugin->is_core || $plugin->is_locked) {
                        return redirect()->route('settings.plugins')
                            ->with('error', __('Cannot disable ":plugin": :reason', ['plugin' => $pluginName, 'reason' => __($plugin->is_core ? 'core plugin' : 'plugin is locked')]));
                    }
                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['is_enabled' => 0, 'disabled_at' => now(), 'updated_at' => now()]);

                    return redirect()->route('settings.plugins')->with('success', __('Plugin ":plugin" disabled.', ['plugin' => $pluginName]));
                }

                // Issue #40 follow-up: admin-only toggle. When set, non-admin users
                // never see this plugin in nav (regardless of user_plugin_grant).
                if ($plugin && in_array($action, ['lock-to-admins', 'unlock-for-users'], true)) {
                    $adminOnly = $action === 'lock-to-admins' ? 1 : 0;
                    DB::table('atom_plugin')->where('name', $pluginName)
                        ->update(['admin_only' => $adminOnly, 'updated_at' => now()]);
                    $msg = $adminOnly ? __('now admin-only - non-admins will not see it')
                                      : __('available to non-admins (subject to per-user grants)');

                    return redirect()->route('settings.plugins')
                        ->with('success', __('Plugin ":plugin" is :message.', ['plugin' => $pluginName, 'message' => $msg]));
                }
            }

            return redirect()->route('settings.plugins');
        }

        $plugins = DB::table('atom_plugin')->orderBy('name')->get()->map(function ($p) {
            $p->category = $p->category ?? 'other';
            if (str_starts_with($p->name, 'ahg') && ! in_array($p->category, ['core', 'theme'])) {
                $p->category = 'ahg';
            }

            return $p;
        });

        $categories = [
            'core' => ['label' => 'Core Plugins', 'icon' => 'fa-cube', 'class' => 'primary'],
            'admin' => ['label' => 'Admin & Settings', 'icon' => 'fa-cogs', 'class' => 'dark'],
            'theme' => ['label' => 'Themes', 'icon' => 'fa-palette', 'class' => 'info'],
            'ahg' => ['label' => 'AHG Extensions', 'icon' => 'fa-puzzle-piece', 'class' => 'success'],
            'integration' => ['label' => 'Integrations', 'icon' => 'fa-plug', 'class' => 'warning'],
            'other' => ['label' => 'Other', 'icon' => 'fa-ellipsis-h', 'class' => 'secondary'],
        ];

        return view('ahg-settings::plugins', compact('plugins', 'categories'));
    }

    private function buildMenu(string $active): array
    {
        // Sort alphabetically by label, but pin the index ('AHG Settings') to the top.
        $nodes = collect($this->menuNodes)->map(function ($node) use ($active) {
            $node['active'] = ($node['action'] === $active);

            return $node;
        });

        $home = $nodes->firstWhere('action', 'index');
        $rest = $nodes->reject(fn ($n) => $n['action'] === 'index')
            ->sortBy(fn ($n) => strtolower($n['label']))
            ->values();

        return $home ? array_merge([$home], $rest->all()) : $rest->all();
    }

    /**
     * Cron Jobs management page - interactive DB-driven scheduler.
     */
    public function cronJobs(\AhgCore\Services\CronSchedulerService $service)
    {
        $menu = $this->buildMenu('cron-jobs');
        $categories = $service->getAllGrouped();
        $stats = $service->getStats();

        return view('ahg-settings::cron-jobs', compact('categories', 'stats', 'menu'));
    }

    /**
     * Toggle a cron schedule enabled/disabled.
     */
    public function cronJobToggle(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $service->toggleEnabled($id, ! $schedule->is_enabled);
        $state = $schedule->is_enabled ? 'disabled' : 'enabled';

        return back()->with('success', __('Job ":name" :state.', ['name' => $schedule->name, 'state' => __($state)]));
    }

    /**
     * Update a cron schedule's settings.
     */
    public function cronJobUpdate(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $validated = $request->validate([
            'cron_expression' => ['required', 'string', 'max:60'],
            'timeout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'notify_on_failure' => ['nullable'],
            'notify_email' => ['nullable', 'email', 'max:200'],
        ]);

        $validated['notify_on_failure'] = $request->has('notify_on_failure');

        $service->updateSchedule($id, $validated);

        return back()->with('success', __('Job ":name" updated.', ['name' => $schedule->name]));
    }

    /**
     * Run a single cron job immediately.
     */
    public function cronJobRunNow(\Illuminate\Http\Request $request, int $id, \AhgCore\Services\CronSchedulerService $service)
    {
        $schedule = $service->find($id);
        if (! $schedule) {
            return back()->with('error', __('Schedule not found.'));
        }

        $result = $service->runSingle($schedule);

        if ($result['status'] === 'success') {
            return back()->with('success', __('Job ":name" completed in :duration ms.', ['name' => $schedule->name, 'duration' => $result['duration_ms']]));
        }

        return back()->with('error', __('Job ":name" failed after :duration ms.', ['name' => $schedule->name, 'duration' => $result['duration_ms']]));
    }

    /**
     * Re-seed all default cron schedules.
     */
    public function cronJobSeed(\Illuminate\Http\Request $request, \AhgCore\Services\CronSchedulerService $service)
    {
        $reset = $request->has('reset');
        $count = $service->seedDefaults($reset);

        $msg = $reset ? __('Reset :count schedules to defaults.', ['count' => $count]) : __('Seeded :count schedule entries (new only).', ['count' => $count]);

        return back()->with('success', $msg);
    }

    // ─── LDAP ──────────────────────────────────────────────────────────
    public function ldap(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('ldap');

        $settingNames = ['ldapHost', 'ldapPort', 'ldapBaseDn', 'ldapBindAttribute'];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $this->service->saveSetting($name, null, $request->input("settings.{$name}", ''), $culture);
            }

            return redirect()->route('settings.ldap')->with('success', __('LDAP settings saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }
        $settings['ldapPort'] = $settings['ldapPort'] ?: '389';
        $settings['ldapBindAttribute'] = $settings['ldapBindAttribute'] ?: 'uid';

        return view('ahg-settings::ldap', compact('settings', 'menu'));
    }

    // ─── Levels ────────────────────────────────────────────────────────
    public function levels(Request $request)
    {
        $menu = $this->buildMenu('levels');

        // Available sectors (matching AtoM: archive always present + any with data)
        $availableSectors = ['archive', 'museum', 'library', 'gallery', 'dam'];

        $currentSector = $request->input('sector', 'archive');
        if (! in_array($currentSector, $availableSectors)) {
            $currentSector = 'archive';
        }

        // Counts per sector for badges
        $sectorCounts = [];
        $countRows = DB::table('level_of_description_sector')
            ->selectRaw('sector, COUNT(*) as cnt')
            ->groupBy('sector')
            ->pluck('cnt', 'sector')
            ->toArray();
        foreach ($availableSectors as $s) {
            $sectorCounts[$s] = $countRows[$s] ?? 0;
        }

        // All levels from taxonomy 34 (for the checkbox grid)
        $sectorAvailableLevels = DB::table('term')
            ->join('term_i18n', function ($j) {
                $j->on('term.id', '=', 'term_i18n.id')->where('term_i18n.culture', '=', 'en');
            })
            ->leftJoin('slug', 'slug.object_id', '=', 'term.id')
            ->where('term.taxonomy_id', 34)
            ->orderBy('term_i18n.name')
            ->select('term.id', 'term_i18n.name', 'slug.slug')
            ->get();

        // Levels currently assigned to this sector (ordered)
        $sectorLevels = DB::table('level_of_description_sector as lds')
            ->join('term_i18n', function ($j) {
                $j->on('lds.term_id', '=', 'term_i18n.id')->where('term_i18n.culture', '=', 'en');
            })
            ->leftJoin('slug', 'slug.object_id', '=', 'lds.term_id')
            ->where('lds.sector', $currentSector)
            ->orderBy('lds.display_order')
            ->select('lds.term_id as id', 'term_i18n.name', 'slug.slug', 'lds.display_order')
            ->get();

        $sectorLevelIds = $sectorLevels->pluck('id')->toArray();

        // Handle POST
        if ($request->isMethod('post')) {
            $actionType = $request->input('action_type');

            if ($actionType === 'update_sector') {
                $levelIds = $request->input('levels', []);
                DB::table('level_of_description_sector')
                    ->where('sector', $currentSector)
                    ->delete();

                $order = 10;
                foreach ($levelIds as $levelId) {
                    DB::table('level_of_description_sector')->insert([
                        'term_id' => (int) $levelId,
                        'sector' => $currentSector,
                        'display_order' => $order,
                    ]);
                    $order += 10;
                }

                return redirect()->route('settings.levels', ['sector' => $currentSector])
                    ->with('success', __('Sector levels updated successfully.'));
            }

            if ($actionType === 'update_order') {
                $orders = $request->input('order', []);
                foreach ($orders as $levelId => $order) {
                    DB::table('level_of_description_sector')
                        ->where('term_id', (int) $levelId)
                        ->where('sector', $currentSector)
                        ->update(['display_order' => (int) $order]);
                }

                return redirect()->route('settings.levels', ['sector' => $currentSector])
                    ->with('success', __('Display order updated.'));
            }
        }

        return view('ahg-settings::levels', compact(
            'menu', 'availableSectors', 'currentSector', 'sectorCounts',
            'sectorAvailableLevels', 'sectorLevels', 'sectorLevelIds'
        ));
    }

    // ─── Paths ─────────────────────────────────────────────────────────
    public function paths(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('paths');
        $settingNames = ['bulk', 'bulk_index', 'bulk_optimize_index', 'bulk_rename'];

        if ($request->isMethod('post')) {
            foreach ($settingNames as $name) {
                $this->service->saveSetting($name, null, $request->input("settings.{$name}", ''), $culture);
            }

            return redirect()->route('settings.paths')->with('success', __('Paths saved.'));
        }

        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $this->service->getSetting($name, null, $culture) ?? '';
        }

        return view('ahg-settings::paths', compact('settings', 'menu'));
    }

    // ─── Preservation ──────────────────────────────────────────────────
    public function preservation(Request $request)
    {
        $menu = $this->buildMenu('preservation');

        $targets = collect();
        $stats = ['total_targets' => 0, 'active_targets' => 0, 'successful_syncs' => 0, 'failed_syncs' => 0];
        if (Schema::hasTable('ahg_preservation_targets')) {
            $targets = DB::table('ahg_preservation_targets')->orderBy('name')->get();
            $stats['total_targets'] = $targets->count();
            $stats['active_targets'] = $targets->where('is_active', 1)->count();
            $stats['successful_syncs'] = $targets->sum('successful_syncs');
            $stats['failed_syncs'] = $targets->sum('failed_syncs');
        }

        return view('ahg-settings::preservation', compact('menu', 'targets', 'stats'));
    }

    // ─── Webhooks ──────────────────────────────────────────────────────
    public function webhooks(Request $request)
    {
        $menu = $this->buildMenu('webhooks');

        $webhooks = collect();
        if (Schema::hasTable('ahg_webhook')) {
            if ($request->isMethod('post')) {
                DB::table('ahg_webhook')->insert([
                    'name' => $request->input('name', ''),
                    'url' => $request->input('url', ''),
                    'events' => json_encode($request->input('events', [])),
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return redirect()->route('settings.webhooks')->with('success', __('Webhook created.'));
            }
            // delivery_count is rendered on this list and was never computed,
            // so every webhook showed 0 deliveries however many it had (#1478).
            $webhookQuery = DB::table('ahg_webhook');
            if (Schema::hasTable('ahg_webhook_delivery')) {
                $webhookQuery->select('ahg_webhook.*')->selectSub(
                    DB::table('ahg_webhook_delivery')
                        ->whereColumn('ahg_webhook_delivery.webhook_id', 'ahg_webhook.id')
                        ->selectRaw('COUNT(*)'),
                    'delivery_count'
                );
            }
            $webhooks = $webhookQuery->orderBy('name')->get()->map(function ($w) {
                $w->events = json_decode($w->events, true) ?: [];

                return $w;
            });
        }

        return view('ahg-settings::webhooks', compact('menu', 'webhooks'));
    }

    // ─── TTS (Text-to-Speech) ──────────────────────────────────────────
    public function tts(Request $request)
    {
        $menu = $this->buildMenu('tts');

        $settings = ['all' => ['enabled' => '1', 'default_rate' => '1.0', 'read_labels' => '1', 'default_voice' => '', 'default_pitch' => '1.0']];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')->where('setting_group', 'tts')->pluck('setting_value', 'setting_key');
            foreach ($rows as $key => $val) {
                $settings['all'][$key] = $val;
            }
        }

        if ($request->isMethod('post')) {
            foreach ($request->input('tts.all', []) as $key => $value) {
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'tts'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.tts')->with('success', __('Text-to-Speech settings saved.'));
        }

        return view('ahg-settings::tts', compact('menu', 'settings'));
    }

    // ─── ICIP Settings ─────────────────────────────────────────────────
    /**
     * #79: storage canonicalisation. Pre-this-release, this method wrote
     * `icip_*`-prefixed keys to the legacy AtoM `setting` table, while the
     * runtime consumers (AuditIcipAccess middleware, LocalContextsHubService,
     * IcipController::getIcipConfig) all read non-prefixed keys from a
     * dedicated `icip_config` table. Form saves never reached the consumers
     * - the master gates were silently no-ops and the operator's settings
     * had no effect.
     *
     * Path 1 from #79's resolution paths (icip_config canonical) is now
     * implemented: read + write directly against icip_config so the form
     * and runtime use the same store. Legacy `setting` rows with the
     * `icip_*` prefix are not touched (they're harmless dead data; the
     * operator can leave them or delete them later).
     */
    public function icipSettings(Request $request)
    {
        $menu = $this->buildMenu('icip-settings');

        // The canonical key list - matches what the runtime consumers read
        // from icip_config + what the icip-settings.blade.php form renders.
        // Defaults mirror the form's existing fallbacks so empty rows stay
        // operator-equivalent.
        $keyDefaults = [
            'enable_public_notices' => '0',
            'enable_staff_notices' => '0',
            'require_acknowledgement_default' => '0',
            'require_community_consent' => '0',
            'consent_expiry_warning_days' => '90',
            'default_consultation_follow_up_days' => '30',
            'local_contexts_hub_enabled' => '0',
            'local_contexts_api_key' => '',
            'local_contexts_hub_url' => 'https://localcontextshub.org',
            'local_contexts_project_ids' => '',
            'audit_all_icip_access' => '0',
        ];

        if ($request->isMethod('post')) {
            // #1448 - the API key is sent to this host, so only the Hub's two published servers are accepted.
            $uuid = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';
            $request->validate([
                'settings.local_contexts_hub_url' => ['nullable', 'string', 'max:255', 'regex:#^https://(sandbox\.)?localcontextshub\.org/?$#i'],
                'settings.local_contexts_project_ids' => ['nullable', 'string', 'max:4000', 'regex:/^[\s,]*'.$uuid.'(?:[\s,]+'.$uuid.')*[\s,]*$/i'],
            ], [
                'settings.local_contexts_hub_url.regex' => __('Use https://localcontextshub.org or https://sandbox.localcontextshub.org.'),
                'settings.local_contexts_project_ids.regex' => __('Enter Hub project unique IDs (UUIDs), separated by commas or spaces.'),
            ]);

            $this->ensureIcipConfigTable();
            $posted = $request->input('settings', []);
            foreach (array_keys($keyDefaults) as $key) {
                $value = (string) ($posted[$key] ?? $keyDefaults[$key]);
                // #1395(D) - a blank write-only secret field means "keep current"; don't wipe it.
                if ($this->service->isBlankSecret($key, $value)) {
                    continue;
                }
                // #1395(D) - encrypt secrets at rest (local_contexts_api_key) before persisting.
                $value = $this->service->concealSecret($key, $value);
                DB::table('icip_config')->updateOrInsert(
                    ['config_key' => $key],
                    ['config_value' => $value, 'updated_at' => now()]
                );
            }

            return redirect()->route('settings.icip-settings')->with('success', __('ICIP settings saved.'));
        }

        // Read - if icip_config is missing on a fresh install (e.g. the
        // ahg-icip package install.sql hasn't run yet), fall back to the
        // defaults so the form still renders.
        $settings = $keyDefaults;
        if (Schema::hasTable('icip_config')) {
            $rows = DB::table('icip_config')->get();
            foreach ($rows as $row) {
                if (array_key_exists($row->config_key, $settings)) {
                    $settings[$row->config_key] = (string) ($row->config_value ?? '');
                }
            }
        }
        // Backwards-compat alias the blade falls back to.
        $settings['consultation_period_days'] = $settings['default_consultation_follow_up_days'];

        return view('ahg-settings::icip-settings', compact('settings', 'menu'));
    }

    /**
     * #79: lazy-create icip_config so the settings page works even when the
     * ahg-icip package install.sql hasn't been run yet (mirrors the lazy-
     * create patterns SpectrumInsuranceService / SpectrumBarcodeService use).
     */
    private function ensureIcipConfigTable(): void
    {
        if (Schema::hasTable('icip_config')) {
            return;
        }
        Schema::create('icip_config', function ($t) {
            $t->id();
            $t->string('config_key', 100)->unique();
            $t->text('config_value')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('updated_at')->useCurrent();
        });
    }

    // ─── Sector Numbering ──────────────────────────────────────────────
    public function sectorNumbering(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('sector-numbering');

        $globalValues = [
            'identifier_mask_enabled' => $this->service->getSetting('identifier_mask_enabled', null, $culture) ?? '0',
            'identifier_mask' => $this->service->getSetting('identifier_mask', null, $culture) ?? '',
            'identifier_counter' => $this->service->getSetting('identifier_counter', null, $culture) ?? '0',
        ];

        $sectors = ['archive' => 'Archive', 'museum' => 'Museum', 'library' => 'Library', 'gallery' => 'Gallery', 'dam' => 'DAM'];
        $sectorSettings = [];
        foreach (array_keys($sectors) as $code) {
            $sectorSettings[$code] = [
                'identifier_mask_enabled' => $this->service->getSetting("sector_{$code}_identifier_mask_enabled", null, $culture) ?? '0',
                'identifier_mask' => $this->service->getSetting("sector_{$code}_identifier_mask", null, $culture) ?? '',
                'identifier_counter' => $this->service->getSetting("sector_{$code}_identifier_counter", null, $culture) ?? '0',
            ];
        }

        if ($request->isMethod('post')) {
            foreach (array_keys($sectors) as $code) {
                foreach (['identifier_mask_enabled', 'identifier_mask', 'identifier_counter'] as $field) {
                    $val = $request->input("sector_{$code}__{$field}", '');
                    $name = "sector_{$code}_{$field}";
                    // SettingsService::saveSetting silently no-ops when no
                    // setting row exists yet (it only updates the i18n row,
                    // never creates the setting+i18n pair). Bootstrap a
                    // minimal CTI shape (object class_name='QubitSetting'
                    // -> setting -> setting_i18n) when missing so the form
                    // save actually persists. Closes #89's form-side bug:
                    // the seeds use double-underscore names but the form
                    // reads/writes single-underscore, leaving every save
                    // silently dropped on the floor.
                    DB::transaction(function () use ($name, $culture) {
                        $existing = DB::table('setting')->whereNull('scope')->where('name', $name)->first();
                        if (! $existing) {
                            $objId = DB::table('object')->insertGetId([
                                'class_name' => 'QubitSetting',
                                'created_at' => now(),
                                'updated_at' => now(),
                                'serial_number' => 0,
                            ]);
                            DB::table('setting')->insert([
                                'id' => $objId,
                                'name' => $name,
                                'scope' => null,
                                'editable' => 1,
                                'deleteable' => 1,
                                'source_culture' => $culture,
                            ]);
                        }
                    });
                    $this->service->saveSetting($name, null, (string) $val, $culture);
                }
            }

            return redirect()->route('settings.sector-numbering')->with('success', __('Sector numbering saved.'));
        }

        return view('ahg-settings::sector-numbering', compact('menu', 'globalValues', 'sectors', 'sectorSettings'));
    }

    // ─── Numbering Schemes ─────────────────────────────────────────────
    public function numberingSchemes(Request $request)
    {
        $menu = $this->buildMenu('numbering-schemes');
        $sectorFilter = $request->get('sector', '');
        $sectors = ['archive' => 'Archive', 'museum' => 'Museum', 'library' => 'Library', 'gallery' => 'Gallery', 'dam' => 'DAM'];

        $schemes = collect();
        if (Schema::hasTable('numbering_scheme')) {
            $query = DB::table('numbering_scheme')->orderBy('name');
            if ($sectorFilter) {
                $query->where('sector', $sectorFilter);
            }
            $schemes = $query->get();
        }

        return view('ahg-settings::numbering-schemes', compact('menu', 'schemes', 'sectors', 'sectorFilter'));
    }

    // ─── Numbering Scheme Edit ─────────────────────────────────────────
    public function numberingSchemeEdit(Request $request, ?int $id = null)
    {
        $menu = $this->buildMenu('numbering-scheme-edit');
        $isNew = is_null($id);
        $scheme = null;
        $previews = [];
        $schemeId = $id;

        if (! $isNew && Schema::hasTable('numbering_scheme')) {
            $scheme = DB::table('numbering_scheme')->find($id);
        }

        if ($request->isMethod('post') && Schema::hasTable('numbering_scheme')) {
            $data = [
                'name' => $request->input('name', ''),
                'sector' => $request->input('sector', 'archive'),
                'description' => $request->input('description', ''),
                'pattern' => $request->input('pattern', ''),
                'counter_start' => (int) $request->input('counter_start', 1),
                'reset_period' => $request->input('reset_period', 'never'),
                'is_default' => $request->has('is_default') ? 1 : 0,
                'is_active' => 1,
                'updated_at' => now(),
            ];
            if ($isNew) {
                $data['created_at'] = now();
                $schemeId = DB::table('numbering_scheme')->insertGetId($data);
            } else {
                DB::table('numbering_scheme')->where('id', $id)->update($data);
            }

            return redirect()->route('settings.numbering-schemes')->with('success', __('Numbering scheme saved.'));
        }

        return view('ahg-settings::numbering-scheme-edit', compact('menu', 'isNew', 'scheme', 'schemeId', 'previews'));
    }

    // ─── DAM Tools ─────────────────────────────────────────────────────
    public function damTools(Request $request)
    {
        $menu = $this->buildMenu('dam-tools');
        $mergeSettings = [];
        if (Schema::hasTable('ahg_settings')) {
            $mergeSettings = DB::table('ahg_settings')
                ->where('setting_group', 'dam_tools')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        }

        return view('ahg-settings::dam-tools', compact('menu', 'mergeSettings'));
    }

    // ─── AI Services ───────────────────────────────────────────────────
    public function aiServices(Request $request)
    {
        $menu = $this->buildMenu('ai-services');

        // Read from ahg_ner_settings (matches AtoM)
        $settings = [];
        if (Schema::hasTable('ahg_ner_settings')) {
            $settings = DB::table('ahg_ner_settings')
                ->pluck('setting_value', 'setting_key')
                ->toArray();
        }

        // Defaults (matching AtoM aiServicesAction)
        $defaults = [
            'ner_enabled' => '1',
            'summarizer_enabled' => '1',
            'spellcheck_enabled' => '0',
            'translation_enabled' => '1',
            'processing_mode' => 'job',
            'summary_field' => 'scopeAndContent',
            'api_url' => (string) config('heratio.ai_gateway_url', ''),
            'api_key' => '<set in ahg_settings>',
            'api_timeout' => '60',
            'auto_extract_on_upload' => '0',
            'ner_entity_types' => '["PERSON","ORG","GPE","DATE"]',
            'summarizer_max_length' => '500',
            'summarizer_min_length' => '100',
            'spellcheck_language' => 'en_ZA',
            'spellcheck_fields' => '["title","scopeAndContent"]',
            'mt_endpoint' => config('heratio.ai_gateway_url') ? rtrim((string) config('heratio.ai_gateway_url'), '/').'/translate' : '',
            'mt_timeout' => '30',
            'translation_source_lang' => 'en',
            'translation_target_lang' => 'af',
            'translation_fields' => '["title","scope_and_content"]',
            'translation_mode' => 'review',
            'translation_overwrite' => '0',
            'translation_sector' => 'archives',
            'translation_save_culture' => '1',
            'translation_field_mappings' => '{}',
            'qdrant_enabled' => '1',
            'qdrant_url' => 'http://localhost:6333',
            'qdrant_collection' => '',
            'qdrant_model' => 'all-MiniLM-L6-v2',
            'qdrant_min_score' => '0.25',
        ];
        foreach ($defaults as $k => $v) {
            if (! isset($settings[$k])) {
                $settings[$k] = $v;
            }
        }

        // Summary target fields
        $summaryFields = [
            'scopeAndContent' => 'Scope and Content',
            'abstract' => 'Abstract',
            'archivalHistory' => 'Archival History',
            'acquisition' => 'Immediate Source of Acquisition',
            'appraisal' => 'Appraisal, Destruction and Scheduling',
            'arrangement' => 'System of Arrangement',
            'physicalCharacteristics' => 'Physical Characteristics',
            'relatedUnitsOfDescription' => 'Related Units of Description',
            'locationOfOriginals' => 'Location of Originals',
            'locationOfCopies' => 'Location of Copies',
            'findingAids' => 'Finding Aids',
            'generalNote' => 'General Note',
        ];

        // Spellcheck languages
        $spellcheckLanguages = [
            'en_US' => 'English (US)',
            'en_GB' => 'English (UK)',
            'en_ZA' => 'English (South Africa)',
            'af_ZA' => 'Afrikaans',
            'zu_ZA' => 'Zulu',
            'xh_ZA' => 'Xhosa',
            'de_DE' => 'German',
            'fr_FR' => 'French',
            'es_ES' => 'Spanish',
            'pt_PT' => 'Portuguese',
            'nl_NL' => 'Dutch',
        ];

        // Spellcheck fields
        $spellcheckFields = [
            'title' => 'Title',
            'scopeAndContent' => 'Scope and Content',
            'abstract' => 'Abstract',
            'archivalHistory' => 'Archival History',
            'acquisition' => 'Immediate Source of Acquisition',
        ];

        // Translation languages (OPUS-MT supported) with culture codes
        $translationLanguages = [
            'en' => ['name' => 'English', 'culture' => app()->getLocale()],
            'af' => ['name' => 'Afrikaans', 'culture' => 'af'],
            'zu' => ['name' => 'Zulu', 'culture' => 'zu'],
            'xh' => ['name' => 'Xhosa', 'culture' => 'xh'],
            'st' => ['name' => 'Sotho', 'culture' => 'st'],
            'tn' => ['name' => 'Tswana', 'culture' => 'tn'],
            'nso' => ['name' => 'Northern Sotho (Sepedi)', 'culture' => 'nso'],
            'ss' => ['name' => 'Swati', 'culture' => 'ss'],
            've' => ['name' => 'Venda', 'culture' => 've'],
            'ts' => ['name' => 'Tsonga', 'culture' => 'ts'],
            'nr' => ['name' => 'Ndebele', 'culture' => 'nr'],
            'sw' => ['name' => 'Swahili', 'culture' => 'sw'],
            'yo' => ['name' => 'Yoruba', 'culture' => 'yo'],
            'ig' => ['name' => 'Igbo', 'culture' => 'ig'],
            'ha' => ['name' => 'Hausa', 'culture' => 'ha'],
            'am' => ['name' => 'Amharic', 'culture' => 'am'],
            'nl' => ['name' => 'Dutch', 'culture' => 'nl'],
            'fr' => ['name' => 'French', 'culture' => 'fr'],
            'de' => ['name' => 'German', 'culture' => 'de'],
            'es' => ['name' => 'Spanish', 'culture' => 'es'],
            'pt' => ['name' => 'Portuguese', 'culture' => 'pt'],
            'it' => ['name' => 'Italian', 'culture' => 'it'],
            'ar' => ['name' => 'Arabic', 'culture' => 'ar'],
            'ru' => ['name' => 'Russian', 'culture' => 'ru'],
            'zh' => ['name' => 'Chinese', 'culture' => 'zh'],
        ];

        // Translatable fields by sector
        $translationFieldsBySector = [
            'archives' => [
                'title' => 'Title', 'scope_and_content' => 'Scope and Content',
                'archival_history' => 'Archival History', 'acquisition' => 'Source of Acquisition',
                'arrangement' => 'Arrangement', 'access_conditions' => 'Access Conditions',
                'reproduction_conditions' => 'Reproduction Conditions', 'finding_aids' => 'Finding Aids',
                'related_units_of_description' => 'Related Units', 'appraisal' => 'Appraisal',
                'accruals' => 'Accruals', 'physical_characteristics' => 'Physical Characteristics',
                'location_of_originals' => 'Location of Originals', 'location_of_copies' => 'Location of Copies',
            ],
            'library' => [
                'title' => 'Title', 'alternate_title' => 'Alternate Title', 'edition' => 'Edition',
                'extent_and_medium' => 'Extent and Medium', 'scope_and_content' => 'Abstract/Summary',
                'access_conditions' => 'Access Conditions', 'reproduction_conditions' => 'Reproduction Conditions',
                'physical_characteristics' => 'Physical Description', 'sources' => 'Sources',
            ],
            'museum' => [
                'title' => 'Object Name/Title', 'alternate_title' => 'Other Names',
                'scope_and_content' => 'Description', 'archival_history' => 'Provenance',
                'acquisition' => 'Acquisition Method', 'physical_characteristics' => 'Physical Description',
                'access_conditions' => 'Display Conditions', 'location_of_originals' => 'Current Location',
                'related_units_of_description' => 'Related Objects',
            ],
            'gallery' => [
                'title' => 'Artwork Title', 'alternate_title' => 'Alternative Titles',
                'scope_and_content' => 'Description/Statement', 'archival_history' => 'Provenance',
                'acquisition' => 'Acquisition', 'physical_characteristics' => 'Medium and Dimensions',
                'access_conditions' => 'Exhibition Conditions', 'reproduction_conditions' => 'Copyright/Reproduction',
                'location_of_originals' => 'Current Location',
            ],
            'dam' => [
                'title' => 'Asset Title', 'alternate_title' => 'Alt Text',
                'scope_and_content' => 'Description', 'access_conditions' => 'Usage Rights',
                'reproduction_conditions' => 'License Terms', 'sources' => 'Source/Credits',
                'finding_aids' => 'Keywords/Tags',
            ],
        ];

        // All target fields for i18n mapping
        $targetFields = [
            'title' => 'Title', 'alternate_title' => 'Alternate Title', 'edition' => 'Edition',
            'extent_and_medium' => 'Extent and Medium', 'archival_history' => 'Archival History',
            'acquisition' => 'Acquisition', 'scope_and_content' => 'Scope and Content',
            'appraisal' => 'Appraisal', 'accruals' => 'Accruals', 'arrangement' => 'Arrangement',
            'access_conditions' => 'Access Conditions', 'reproduction_conditions' => 'Reproduction Conditions',
            'physical_characteristics' => 'Physical Characteristics', 'finding_aids' => 'Finding Aids',
            'location_of_originals' => 'Location of Originals', 'location_of_copies' => 'Location of Copies',
            'related_units_of_description' => 'Related Units of Description', 'rules' => 'Rules',
            'sources' => 'Sources', 'revision_history' => 'Revision History',
        ];

        // Qdrant status check
        $qdrantStatus = $this->checkQdrantStatus(
            $settings['qdrant_url'] ?? 'http://localhost:6333',
            $settings['qdrant_collection'] ?? ''
        );

        if ($request->isMethod('post')) {
            $fieldsToSave = [
                'ner_enabled', 'summarizer_enabled', 'spellcheck_enabled', 'translation_enabled',
                'processing_mode', 'summary_field', 'api_url', 'api_key', 'api_timeout',
                'auto_extract_on_upload', 'summarizer_max_length', 'summarizer_min_length',
                'spellcheck_language', 'mt_endpoint', 'mt_timeout',
                'translation_source_lang', 'translation_target_lang', 'translation_mode',
                'translation_overwrite', 'translation_sector', 'translation_save_culture',
                'qdrant_url', 'qdrant_collection', 'qdrant_model', 'qdrant_min_score',
            ];

            $checkboxFields = [
                'ner_enabled', 'summarizer_enabled', 'spellcheck_enabled', 'translation_enabled',
                'auto_extract_on_upload', 'translation_overwrite', 'translation_save_culture',
            ];

            foreach ($fieldsToSave as $field) {
                $value = $request->input($field, '');
                // The key is never sent back to the form; blank means keep it.
                if ($field === 'api_key' && trim((string) $value) === '') {
                    continue;
                }
                if (in_array($field, $checkboxFields)) {
                    $value = $request->has($field) && $request->input($field) ? '1' : '0';
                }
                DB::table('ahg_ner_settings')->updateOrInsert(
                    ['setting_key' => $field],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
            }

            // Entity types (checkboxes to JSON)
            $entityTypes = [];
            foreach (['PERSON', 'ORG', 'GPE', 'DATE'] as $type) {
                if ($request->input('entity_'.$type)) {
                    $entityTypes[] = $type;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'ner_entity_types'],
                ['setting_value' => json_encode($entityTypes), 'updated_at' => now()]
            );

            // Spellcheck fields (checkboxes to JSON)
            $spellFields = [];
            foreach (['title', 'scopeAndContent', 'abstract', 'archivalHistory', 'acquisition'] as $f) {
                if ($request->input('spellcheck_field_'.$f)) {
                    $spellFields[] = $f;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'spellcheck_fields'],
                ['setting_value' => json_encode($spellFields), 'updated_at' => now()]
            );

            // Translation fields (checkboxes to JSON)
            $allTranslateFields = [
                'title', 'alternate_title', 'edition', 'extent_and_medium',
                'archival_history', 'acquisition', 'scope_and_content',
                'appraisal', 'accruals', 'arrangement', 'access_conditions',
                'reproduction_conditions', 'physical_characteristics', 'finding_aids',
                'location_of_originals', 'location_of_copies', 'related_units_of_description',
                'rules', 'sources', 'revision_history',
            ];
            $translateFields = [];
            $fieldMappings = [];
            foreach ($allTranslateFields as $f) {
                if ($request->input('translate_field_'.$f)) {
                    $translateFields[] = $f;
                }
                $target = $request->input('translate_target_'.$f, $f);
                if ($target !== $f) {
                    $fieldMappings[$f] = $target;
                }
            }
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'translation_fields'],
                ['setting_value' => json_encode($translateFields), 'updated_at' => now()]
            );
            DB::table('ahg_ner_settings')->updateOrInsert(
                ['setting_key' => 'translation_field_mappings'],
                ['setting_value' => json_encode($fieldMappings), 'updated_at' => now()]
            );

            // Sync to ahg_translation_settings if table exists
            if (Schema::hasTable('ahg_translation_settings')) {
                try {
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.endpoint'],
                        ['setting_value' => (string) $request->input('mt_endpoint', '')]
                    );
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.timeout_seconds'],
                        ['setting_value' => $request->input('mt_timeout', '30')]
                    );
                    DB::table('ahg_translation_settings')->updateOrInsert(
                        ['setting_key' => 'mt.target_culture'],
                        ['setting_value' => $request->input('translation_target_lang', 'af')]
                    );
                } catch (\Throwable $e) {
                    // The table exists (checked above), so a failure here is a real
                    // lost write: log it and tell the operator instead of "saved".
                    \Illuminate\Support\Facades\Log::error('[ahg-settings] translation settings save failed: '.$e->getMessage());

                    return redirect()->route('settings.ai-services')
                        ->with('error', __('AI Services settings saved, but the machine translation settings could not be saved. See the error log.'));
                }
            }

            return redirect()->route('settings.ai-services')->with('success', __('AI Services settings saved.'));
        }

        return view('ahg-settings::ai-services', compact(
            'menu', 'settings', 'summaryFields', 'spellcheckLanguages', 'spellcheckFields',
            'translationLanguages', 'translationFieldsBySector', 'targetFields', 'qdrantStatus'
        ));
    }

    /**
     * Same-origin proxy for the "Test Connection" button on the aiServices page.
     * The browser can't hit cross-origin AI hosts directly (CORS + mixed content);
     * doing the test from PHP also matches what the live NER / summarisation
     * services see when they call out.
     */
    public function aiServicesTest(Request $request)
    {
        $url = trim((string) $request->input('url', ''));
        // The form no longer holds the saved key; fall back to it when blank.
        $apiKey = trim((string) $request->input('api_key', ''))
            ?: (string) DB::table('ahg_ner_settings')->where('setting_key', 'api_key')->value('setting_value');

        if ($url === '') {
            return response()->json(['success' => false, 'error' => 'URL is empty'], 422);
        }

        $health = rtrim($url, '/').'/health';

        // #1395(C) - SSRF guard on the request-controlled URL; a blocked/internal
        // host surfaces as a failed test (not a 500).
        // The AI gateway an administrator already saved is trusted even when it
        // resolves to an internal address (on the AHG host ai.theahg.co.za is
        // 127.0.0.1, so every test of the real gateway was refused). Any other
        // host still goes through the guard.
        $savedUrls = [
            (string) DB::table('ahg_ner_settings')->where('setting_key', 'api_url')->value('setting_value'),
            class_exists(\AhgAiServices\Support\AiServicesSettings::class) ? (string) \AhgAiServices\Support\AiServicesSettings::apiUrl() : '',
        ];
        $savedHosts = array_filter(array_map(fn ($u) => strtolower((string) parse_url($u, PHP_URL_HOST)), $savedUrls));
        $testHost = strtolower((string) parse_url($health, PHP_URL_HOST));
        $trusted = $testHost !== '' && in_array($testHost, $savedHosts, true) && in_array(strtolower((string) parse_url($health, PHP_URL_SCHEME)), ['http', 'https'], true);
        if (! $trusted) {
            try {
                app(\AhgCore\Services\SsrfGuard::class)->assertSafeUrl($health);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => __('This address is on an internal network. Save it as the AI gateway address first, then test it.')], 200);
            }
        }

        $ch = curl_init($health);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array_filter([
                'Accept: application/json',
                $apiKey !== '' ? 'X-API-Key: '.$apiKey : null,
            ]),
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return response()->json(['success' => false, 'error' => $err ?: 'no response'], 200);
        }
        if ($code >= 400) {
            return response()->json(['success' => false, 'error' => 'HTTP '.$code], 200);
        }

        $data = json_decode((string) $body, true) ?: [];

        return response()->json([
            'success' => true,
            'data' => [
                'ner_model' => $data['ner_model'] ?? ($data['models']['ner'] ?? null),
                'summarizer_model' => $data['summarizer_model'] ?? ($data['models']['summarizer'] ?? null),
            ],
        ]);
    }

    /**
     * Same-origin proxy for the OPUS-MT "Test" button. Hits /health on the MT
     * adapter, then issues a tiny en→af translate to confirm the model loads.
     */
    public function aiServicesTestMt(Request $request)
    {
        $endpoint = trim((string) $request->input('endpoint', ''));
        $apiKey = trim((string) $request->input('api_key', ''));

        if ($endpoint === '') {
            return response()->json(['success' => false, 'error' => 'Endpoint is empty'], 422);
        }

        $base = preg_replace('#/translate/?$#', '', $endpoint);
        $headers = array_filter([
            'Content-Type: application/json',
            'Accept: application/json',
            $apiKey !== '' ? 'X-API-Key: '.$apiKey : null,
        ]);

        $healthUrl = rtrim($base, '/').'/health';

        // #1395(C) - SSRF guard both request-controlled targets (/health probe and
        // the translate endpoint); a blocked/internal host is a failed test, not a 500.
        try {
            app(\AhgCore\Services\SsrfGuard::class)->assertSafeUrl($healthUrl);
            app(\AhgCore\Services\SsrfGuard::class)->assertSafeUrl($endpoint);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'Endpoint not allowed'], 200);
        }

        $ch = curl_init($healthUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code === 0) {
            return response()->json(['success' => false, 'error' => $err ?: 'no response'], 200);
        }
        if ($code >= 400) {
            return response()->json(['success' => false, 'error' => 'HTTP '.$code.' on /health'], 200);
        }

        $health = json_decode((string) $body, true) ?: [];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode([
                'source' => 'en', 'target' => 'af', 'text' => 'Hello, how are you?',
            ]),
        ]);
        $tBody = curl_exec($ch);
        $tCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tErr = curl_error($ch);
        curl_close($ch);

        if ($tBody === false || $tCode >= 400) {
            return response()->json([
                'success' => false,
                'error' => $tErr ?: ('translate returned HTTP '.$tCode),
            ], 200);
        }

        $t = json_decode((string) $tBody, true) ?: [];

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $health['status'] ?? 'ok',
                'translator' => $health['models']['translator'] ?? ($health['model'] ?? null),
                'translated' => $t['translated'] ?? $t['translatedText'] ?? null,
            ],
        ]);
    }

    /**
     * Check Qdrant service and collection health.
     */
    protected function checkQdrantStatus(string $url, string $collection): array
    {
        $status = ['service' => false, 'version' => '', 'collections' => [], 'collection_status' => ''];

        try {
            $ch = curl_init(rtrim($url, '/').'/healthz');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $status['service'] = ($code === 200);

            if (! $status['service']) {
                return $status;
            }

            // Get version
            $ch = curl_init(rtrim($url, '/').'/');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
            $resp = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($resp, true);
            $status['version'] = $data['version'] ?? '';

            // List collections
            $ch = curl_init(rtrim($url, '/').'/collections');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
            $resp = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($resp, true);
            if (isset($data['result']['collections'])) {
                foreach ($data['result']['collections'] as $col) {
                    $colName = $col['name'];
                    $ch2 = curl_init(rtrim($url, '/').'/collections/'.$colName);
                    curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
                    $resp2 = curl_exec($ch2);
                    curl_close($ch2);
                    $colData = json_decode($resp2, true);
                    $status['collections'][] = [
                        'name' => $colName,
                        'points' => $colData['result']['points_count'] ?? 0,
                        'status' => $colData['result']['status'] ?? 'unknown',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Qdrant not available
        }

        return $status;
    }

    // ─── AHG Import Settings ───────────────────────────────────────────
    public function ahgImportSettings(Request $request)
    {
        $menu = $this->buildMenu('ahg-import');

        if ($request->isMethod('post') && $request->hasFile('settings_file')) {
            $file = $request->file('settings_file');
            $content = json_decode(file_get_contents($file->getRealPath()), true);
            if (is_array($content) && Schema::hasTable('ahg_settings')) {
                foreach ($content as $key => $value) {
                    DB::table('ahg_settings')->updateOrInsert(
                        ['setting_key' => $key],
                        ['setting_value' => is_array($value) ? json_encode($value) : $value]
                    );
                }

                return redirect()->route('settings.ahg-import')->with('success', __('Settings imported successfully.'));
            }

            return redirect()->route('settings.ahg-import')->with('error', __('Invalid JSON file.'));
        }

        return view('ahg-settings::ahg-import-settings', compact('menu'));
    }

    // ─── AHG Integration ───────────────────────────────────────────────
    public function ahgIntegration(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('ahg-integration');
        $testResult = null;

        $settingNames = ['ahg_central_enabled', 'ahg_central_error_sync', 'ahg_central_api_url', 'ahg_central_api_key', 'ahg_central_site_id'];

        // Per-key lock state from ahg_settings.is_locked. The AHG Central
        // feature ships its settings rows with is_locked=1 because no
        // consumer reads them yet (see GitHub issue #67). The lock keeps the
        // form visible (user can see the planned shape) but refuses writes
        // so a flag the codebase can't honour cannot be flipped on.
        $lockedKeys = \Illuminate\Support\Facades\DB::table('ahg_settings')
            ->whereIn('setting_key', $settingNames)
            ->where('is_locked', 1)
            ->pluck('setting_key')
            ->all();
        $allLocked = count($lockedKeys) === count($settingNames);

        if ($request->isMethod('post')) {
            if ($allLocked) {
                return redirect()->route('settings.ahg-integration')
                    ->with('error', __('AHG Central is under construction - settings are locked and cannot be changed.'));
            }

            foreach ($settingNames as $name) {
                if (in_array($name, $lockedKeys, true)) {
                    continue;
                }
                $this->service->saveSetting($name, null, $request->input("settings.{$name}", ''), $culture);
            }

            if ($request->input('action') === 'test') {
                $testResult = ['success' => false, 'message' => 'Connection test not yet implemented.'];
                $url = $request->input('settings.ahg_central_api_url', '');
                if (! empty($url)) {
                    try {
                        // #1395(C) - SSRF guard on the request-controlled Central URL
                        // before pinging; redirects off so a 30x cannot rebind to a
                        // private IP after the check.
                        app(\AhgCore\Services\SsrfGuard::class)->assertSafeUrl($url.'/ping');
                        $ch = curl_init($url.'/ping');
                        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false]);
                        $resp = curl_exec($ch);
                        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        $testResult = $code === 200
                            ? ['success' => true, 'message' => 'Connected successfully.']
                            : ['success' => false, 'message' => "HTTP {$code} response."];
                    } catch (\Exception $e) {
                        $testResult = ['success' => false, 'message' => $e->getMessage()];
                    }
                }
            } else {
                return redirect()->route('settings.ahg-integration')->with('notice', __('AHG Central integration settings saved.'));
            }
        }

        // Read live values from ahg_settings (where the lock + values live)
        // rather than from the i18n-scoped setting table (which is empty for
        // these keys). Falls back to the original setting-table read for
        // anything not present in ahg_settings.
        $ahgRows = \Illuminate\Support\Facades\DB::table('ahg_settings')
            ->whereIn('setting_key', $settingNames)
            ->pluck('setting_value', 'setting_key')
            ->all();
        $settings = [];
        foreach ($settingNames as $name) {
            $settings[$name] = $ahgRows[$name] ?? ($this->service->getSetting($name, null, $culture) ?? '');
        }
        $settings['ahg_central_api_url'] = $settings['ahg_central_api_url'] ?: 'https://central.theahg.co.za/api/v1';
        $settings['ahg_central_site_id'] = $settings['ahg_central_site_id'] ?? '';

        return view('ahg-settings::ahg-integration', compact('menu', 'settings', 'testResult', 'lockedKeys', 'allLocked'));
    }

    // ─── Page Elements ─────────────────────────────────────────────────
    /**
     * Default page elements settings - clones AtoM SettingsPageElementsAction.
     * Toggles for logo, title, description, language menu, IO carousel,
     * digital object map, copyright/material filters. Stored in `setting`
     * table by name (no scope), not in element_visibility.
     */
    public function pageElements(Request $request)
    {
        $culture = app()->getLocale();
        $menu = $this->buildMenu('page-elements');

        $names = [
            'toggleLogo',
            'toggleTitle',
            'toggleDescription',
            'toggleLanguageMenu',
            'toggleIoSlider',
            'toggleDigitalObjectMap',
            'toggleCopyrightFilter',
            'toggleMaterialFilter',
        ];

        $labels = [
            'toggleLogo' => 'Logo',
            'toggleTitle' => 'Title',
            'toggleDescription' => 'Description',
            'toggleLanguageMenu' => 'Language menu',
            'toggleIoSlider' => 'Digital object carousel',
            'toggleDigitalObjectMap' => 'Digital object map',
            'toggleCopyrightFilter' => 'Copyright status filter',
            'toggleMaterialFilter' => 'General material designation filter',
        ];

        // Has a Google Maps API key been set? (controls digital object map enable)
        $googleMapsApiKeySet = (bool) DB::table('setting')
            ->leftJoin('setting_i18n', function ($j) use ($culture) {
                $j->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->where('setting.name', 'google_maps_api_key')
            ->value('setting_i18n.value');

        if ($request->isMethod('post')) {
            foreach ($names as $name) {
                $value = $request->has($name) ? '1' : '0';
                $existing = DB::table('setting')->where('name', $name)->first();
                if ($existing) {
                    DB::table('setting_i18n')->updateOrInsert(
                        ['id' => $existing->id, 'culture' => $culture],
                        ['value' => $value]
                    );
                } else {
                    $id = DB::table('setting')->insertGetId([
                        'name' => $name,
                        'editable' => 1,
                        'deleteable' => 0,
                        'source_culture' => $culture,
                        'serial_number' => 0,
                    ]);
                    DB::table('setting_i18n')->insert([
                        'id' => $id,
                        'culture' => $culture,
                        'value' => $value,
                    ]);
                }
            }

            return redirect()->route('settings.page-elements')
                ->with('success', __('Default page elements saved.'));
        }

        // Build settings map for the view: name => ['id', 'value', 'label']
        $rows = DB::table('setting')
            ->leftJoin('setting_i18n', function ($j) use ($culture) {
                $j->on('setting.id', '=', 'setting_i18n.id')
                    ->where('setting_i18n.culture', '=', $culture);
            })
            ->whereIn('setting.name', $names)
            ->select('setting.id', 'setting.name', 'setting_i18n.value')
            ->get()
            ->keyBy('name');

        $settings = [];
        foreach ($names as $name) {
            $row = $rows[$name] ?? null;
            $settings[$name] = (object) [
                'id' => $row->id ?? null,
                'name' => $name,
                'value' => $row->value ?? '0',
                'label' => $labels[$name],
            ];
        }

        return view('ahg-settings::page-elements', compact('settings', 'menu', 'googleMapsApiKeySet'));
    }

    // ─── Dropdown Manager ──────────────────────────────────────────────
    //
    // Canonical schema: `ahg_dropdown` is a SINGLE table (per CLAUDE.md).
    // Each row is one value belonging to a taxonomy group identified by
    // `taxonomy` (key) + `taxonomy_label` (human label). Prior code assumed
    // a two-table header/values split which doesn't exist.
    public function dropdownIndex()
    {
        $menu = $this->buildMenu('dropdown');
        $dropdowns = collect();
        if (Schema::hasTable('ahg_dropdown')) {
            $dropdowns = DB::table('ahg_dropdown')
                ->selectRaw('taxonomy as id, taxonomy as slug, MAX(taxonomy_label) as name, MAX(taxonomy_section) as description, COUNT(*) as value_count')
                ->groupBy('taxonomy')
                ->orderBy('taxonomy')
                ->get();
        }

        return view('ahg-settings::ahgDropdown.index', compact('menu', 'dropdowns'));
    }

    public function dropdownEdit(Request $request, ?string $id = null)
    {
        $menu = $this->buildMenu('dropdown');
        // `$id` here is the taxonomy key (string), not an integer row id.
        $taxonomy = $id;
        $dropdown = null;
        $values = collect();

        if ($taxonomy && Schema::hasTable('ahg_dropdown')) {
            $firstRow = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->first();
            if ($firstRow) {
                $dropdown = (object) [
                    'id' => $taxonomy,
                    'name' => $firstRow->taxonomy_label,
                    'slug' => $firstRow->taxonomy,
                    'description' => $firstRow->taxonomy_section,
                ];
                $values = DB::table('ahg_dropdown')
                    ->where('taxonomy', $taxonomy)
                    ->orderBy('sort_order')
                    ->pluck('label');
            }
        }
        if (! $dropdown) {
            $dropdown = (object) ['id' => null, 'name' => '', 'slug' => '', 'description' => ''];
        }

        if ($request->isMethod('post') && Schema::hasTable('ahg_dropdown')) {
            $newTaxonomy = $request->input('slug', '') ?: \Illuminate\Support\Str::slug((string) $request->input('name', ''));
            $label = (string) $request->input('name', '');
            $section = (string) $request->input('description', '');

            // #1474: this editor rewrites codes and drops metadata, and tenders
            // depend on both for cash reconciliation.
            if (in_array('library_payment_method', [$taxonomy, $newTaxonomy], true)) {
                return redirect()->route('dropdown.index')->with('error', __('Edit payment methods in the Dropdown Manager.'));
            }

            // Replace the full set of values for this taxonomy.
            if ($taxonomy) {
                DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->delete();
            }
            foreach ($request->input('values', []) as $i => $val) {
                $val = trim((string) $val);
                if ($val === '') {
                    continue;
                }
                DB::table('ahg_dropdown')->insert([
                    'taxonomy' => $newTaxonomy,
                    'taxonomy_label' => $label,
                    'taxonomy_section' => $section ?: null,
                    'code' => \Illuminate\Support\Str::slug($val, '_'),
                    'label' => $val,
                    'sort_order' => $i,
                    'is_active' => 1,
                    'created_at' => now(),
                ]);
            }

            return redirect()->route('settings.dropdown.index')->with('success', __('Dropdown saved.'));
        }

        return view('ahg-settings::ahgDropdown.edit', compact('menu', 'dropdown', 'values'));
    }

    /**
     * Library settings stub.
     */
    public function library(Request $request)
    {
        $menu = $this->buildMenu('library');

        return view('ahg-settings::library', compact('menu'));
    }

    /**
     * Authority Records Settings - structured card view cloned from AtoM @case('authority').
     */
    public function authority(Request $request)
    {
        $menu = $this->buildMenu('authority');

        $allKeys = [
            'authority_wikidata_enabled', 'authority_viaf_enabled', 'authority_ulan_enabled',
            'authority_lcnaf_enabled', 'authority_isni_enabled', 'authority_auto_verify_wikidata',
            'authority_completeness_auto_recalc', 'authority_hide_stubs_from_public',
            'authority_ner_auto_stub_enabled', 'authority_ner_auto_stub_threshold',
            'authority_merge_require_approval', 'authority_dedup_threshold',
            'authority_function_linking_enabled',
        ];
        $checkboxKeys = [
            'authority_wikidata_enabled', 'authority_viaf_enabled', 'authority_ulan_enabled',
            'authority_lcnaf_enabled', 'authority_isni_enabled', 'authority_auto_verify_wikidata',
            'authority_completeness_auto_recalc', 'authority_hide_stubs_from_public',
            'authority_ner_auto_stub_enabled',
            'authority_merge_require_approval',
            'authority_function_linking_enabled',
        ];

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            foreach (DB::table('ahg_settings')->where('setting_group', 'authority')->get() as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post') && Schema::hasTable('ahg_settings')) {
            $posted = $request->input('settings', []);
            foreach ($allKeys as $key) {
                $value = in_array($key, $checkboxKeys)
                    ? (isset($posted[$key]) ? 'true' : 'false')
                    : ($posted[$key] ?? '');
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'authority'],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route('settings.authority')
                ->with('success', __('Authority Records settings saved.'));
        }

        return view('ahg-settings::authority', compact('menu', 'settings'));
    }

    /**
     * Data Protection Settings - POPIA/GDPR compliance and data handling.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('data_protection').
     */
    public function dataProtectionSettings(Request $request)
    {
        $menu = $this->buildMenu('data_protection');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'data_protection')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'dp_enabled',
                'dp_default_regulation',
                'dp_notify_overdue',
                'dp_notify_email',
                'dp_popia_fee',
                'dp_popia_fee_special',
                'dp_popia_response_days',
                // Read by AhgPrivacy\Services\PiiScanService. They were only ever
                // readable, never settable from anywhere - and the scanner read
                // them from a table name that does not exist, so the jurisdiction
                // silently stayed on GDPR whatever the deployment.
                'privacy_jurisdiction',
                'privacy_custom_terms',
            ];
            $checkboxes = ['dp_enabled', 'dp_notify_overdue'];
            // Only written when the field is actually submitted. A form POST that
            // omits them - a crawler walking admin pages has done this before -
            // would otherwise blank an operator's term list without touching the
            // page it came from.
            $presenceGuarded = ['privacy_jurisdiction', 'privacy_custom_terms'];

            foreach ($keys as $key) {
                if (in_array($key, $presenceGuarded, true) && ! $request->has($key)) {
                    continue;
                }
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'data_protection'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.data_protection')
                ->with('notice', __('Data protection settings saved.'));
        }

        // Single source for the scanner's jurisdiction list: the
        // privacy_jurisdiction registry, projected by the scanner itself so the
        // label can say which codes it has patterns for.
        $jurisdictionOptions = \AhgPrivacy\Services\PiiScanService::jurisdictionOptions();

        return view('ahg-settings::data-protection-settings', compact('menu', 'settings', 'jurisdictionOptions'));
    }

    /**
     * Encryption Settings - XChaCha20 encryption configuration.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('encryption').
     */
    public function encryptionSettings(Request $request)
    {
        $menu = $this->buildMenu('encryption');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'encryption')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'encryption_enabled',
                'encryption_encrypt_derivatives',
                'encryption_field_contact_details',
                'encryption_field_financial_data',
                'encryption_field_donor_information',
                'encryption_field_personal_notes',
                'encryption_field_access_restrictions',
            ];
            $checkboxes = $keys; // all are checkboxes

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'encryption'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.encryption')
                ->with('notice', __('Encryption settings saved.'));
        }

        return view('ahg-settings::encryption-settings', compact('menu', 'settings'));
    }

    /**
     * Faces Settings - face detection and recognition.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('faces').
     */
    public function facesSettings(Request $request)
    {
        $menu = $this->buildMenu('faces');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'faces')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            // heratio#1764: gateway route, video sampling, match threshold, public search.
            $request->validate([
                'face_backend' => 'nullable|in:gateway,azure,noop',
                'face_gateway_path' => ['nullable', 'string', 'max:255', 'regex:#^/[A-Za-z0-9/_.-]*$#'],
                'face_video_interval' => 'nullable|numeric|min:1|max:3600',
                'face_match_threshold' => 'nullable|numeric|min:0.1|max:1',
            ]);
            $keys = ['face_enabled', 'face_backend', 'face_gateway_path', 'face_video_interval', 'face_match_threshold', 'face_search_public'];
            $checkboxes = ['face_enabled', 'face_search_public'];

            foreach ($keys as $key) {
                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'faces'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.faces')
                ->with('notice', __('Face detection settings saved.'));
        }

        return view('ahg-settings::faces-settings', compact('menu', 'settings'));
    }

    /**
     * FTP Settings - FTP/SFTP upload connection settings.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('ftp').
     */
    public function ftpSettings(Request $request)
    {
        $menu = $this->buildMenu('ftp');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'ftp')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'ftp_protocol',
                'ftp_host',
                'ftp_port',
                'ftp_username',
                'ftp_password',
                'ftp_remote_path',
                'ftp_disk_path',
                'ftp_passive_mode',
            ];
            $checkboxes = ['ftp_passive_mode'];

            foreach ($keys as $key) {
                // Skip blank password to keep current value
                if ($key === 'ftp_password' && $request->input($key, '') === '') {
                    continue;
                }

                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - encrypt secrets at rest (ftp_password) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'ftp'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.ftp')
                ->with('notice', __('FTP/SFTP settings saved.'));
        }

        return view('ahg-settings::ftp-settings', compact('menu', 'settings'));
    }

    /**
     * SharePoint Integration Settings - Mirror of AtoM ahgSettingsPlugin
     *
     * @case('sharepoint'). Backed by ahg/sharepoint package.
     */
    public function sharePointSettings(Request $request)
    {
        $menu = $this->buildMenu('sharepoint');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')->where('setting_group', 'sharepoint')->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $checkboxes = [
                'sharepoint_enabled',
                'sharepoint_records_handoff_enabled',
                'sharepoint_federated_search_enabled',
                'sharepoint_m365_search_enabled',
                'sharepoint_inherit_ai_defaults',
                'sharepoint_push_user_create_enabled',
            ];
            $textKeys = [
                'webhook_public_url',
                'retention_label_map',
            ];

            foreach ($checkboxes as $key) {
                $value = $request->has($key) ? 'true' : 'false';
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'sharepoint'],
                    ['setting_value' => $value, 'updated_at' => now()],
                );
                $settings[$key] = $value;
            }
            foreach ($textKeys as $key) {
                $value = (string) $request->input($key, '');
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'sharepoint'],
                    ['setting_value' => $value, 'updated_at' => now()],
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.sharepoint')
                ->with('notice', __('SharePoint settings saved.'));
        }

        return view('ahg-settings::sharepoint-settings', compact('menu', 'settings'));
    }

    /**
     * Fuseki Settings - Fuseki/RIC triplestore connection and sync.
     * Cloned from AtoM ahgSettingsPlugin section.blade.php @case('fuseki').
     */
    public function fusekiSettings(Request $request)
    {
        $menu = $this->buildMenu('fuseki');

        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            $rows = DB::table('ahg_settings')
                ->where('setting_group', 'fuseki')
                ->get();
            foreach ($rows as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }

        if ($request->isMethod('post')) {
            $keys = [
                'fuseki_endpoint',
                'fuseki_username',
                'fuseki_password',
                'fuseki_sync_enabled',
                'fuseki_queue_enabled',
                'fuseki_sync_on_save',
                'fuseki_sync_on_delete',
                'fuseki_cascade_delete',
                'fuseki_batch_size',
                'fuseki_integrity_schedule',
                'fuseki_orphan_retention_days',
                'ric_show_in_nav',
            ];
            $checkboxes = [
                'ric_show_in_nav',
                'fuseki_sync_enabled',
                'fuseki_queue_enabled',
                'fuseki_sync_on_save',
                'fuseki_sync_on_delete',
                'fuseki_cascade_delete',
            ];

            foreach ($keys as $key) {
                // Skip blank password to keep current value
                if ($key === 'fuseki_password' && $request->input($key, '') === '') {
                    continue;
                }

                $value = in_array($key, $checkboxes)
                    ? ($request->has($key) ? '1' : '0')
                    : ($request->input($key, '') ?? '');

                // #1395(D) - encrypt secrets at rest (fuseki_password) before persisting.
                $value = $this->service->concealSecret($key, $value);

                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => 'fuseki'],
                    ['setting_value' => $value, 'updated_at' => now()]
                );
                $settings[$key] = $value;
            }

            return redirect()->route('settings.ahg.fuseki')
                ->with('notice', __('Fuseki settings saved.'));
        }

        return view('ahg-settings::fuseki-settings', compact('menu', 'settings'));
    }

    /**
     * Test Connection on the Fuseki page (the button was drawn disabled with nothing behind it).
     * Uses what is in the form, falling back to the saved settings (FusekiEndpoint decrypts the
     * saved password), and asks Fuseki's admin API for its datasets: that answers only to a valid
     * login, so it proves the address, the login and the dataset in one call. Never echoes the password.
     */
    public function fusekiTest(Request $request): \Illuminate\Http\JsonResponse
    {
        $saved = class_exists(\AhgRic\Support\FusekiEndpoint::class)
            ? app(\AhgRic\Support\FusekiEndpoint::class)->resolve()
            : ['url' => null, 'dataset' => null, 'user' => null, 'pass' => null];
        $url = $saved['url'];
        $dataset = $saved['dataset'];
        $endpoint = trim((string) $request->input('fuseki_endpoint', ''));
        if ($endpoint !== '' && ($p = parse_url($endpoint)) && ! empty($p['host'])) {
            $url = ($p['scheme'] ?? 'http').'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
            $dataset = trim((string) ($p['path'] ?? ''), '/') ?: $dataset;
        }
        $user = trim((string) $request->input('fuseki_username', '')) ?: (string) $saved['user'];
        $pass = (string) $request->input('fuseki_password', '') ?: (string) $saved['pass'];
        if (! $url) {
            return response()->json(['ok' => false, 'message' => __('No Fuseki endpoint is set.')]);
        }
        try {
            $r = \Illuminate\Support\Facades\Http::withBasicAuth($user, $pass)->timeout(5)->acceptJson()->get(rtrim($url, '/').'/$/datasets');
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => __('Fuseki could not be reached at :url.', ['url' => $url])]);
        }
        if (in_array($r->status(), [401, 403], true)) {
            return response()->json(['ok' => false, 'message' => __('Fuseki answered, but refused the username or password.')]);
        }
        if (! $r->successful()) {
            return response()->json(['ok' => false, 'message' => __('Fuseki answered with HTTP :code.', ['code' => $r->status()])]);
        }
        $names = array_map(fn ($d) => ltrim((string) ($d['ds.name'] ?? ''), '/'), $r->json('datasets') ?? []);
        if ($dataset && ! in_array($dataset, $names, true)) {
            return response()->json(['ok' => false, 'message' => __('Login accepted, but there is no dataset named :ds.', ['ds' => $dataset])]);
        }

        return response()->json(['ok' => true, 'message' => __('Connected: login accepted and dataset :ds found.', ['ds' => $dataset ?: '-'])]);
    }

    // ─── Auto-generated dedicated settings methods ─────────────────

    private function buildGroupSettings(Request $request, string $group, string $viewName, string $title, array $checkboxKeys = []): mixed
    {
        $menu = $this->buildMenu($group);
        $settings = [];
        if (Schema::hasTable('ahg_settings')) {
            foreach (DB::table('ahg_settings')->where('setting_group', $group)->get() as $row) {
                $settings[$row->setting_key] = $row->setting_value;
            }
        }
        if ($request->isMethod('post') && Schema::hasTable('ahg_settings')) {
            $posted = $request->input('settings', []);
            $allKeys = array_keys($settings);
            // Include any posted keys not yet in DB
            foreach (array_keys($posted) as $pk) {
                if (! in_array($pk, $allKeys)) {
                    $allKeys[] = $pk;
                }
            }
            // #119: also include declared checkbox keys that are neither in DB
            // nor in $posted (the unchecked-on-fresh-install case). Without this
            // the foreach below skips them and the operator's "uncheck + save"
            // never persists.
            foreach ($checkboxKeys as $ck) {
                if (! in_array($ck, $allKeys, true)) {
                    $allKeys[] = $ck;
                }
            }
            // #119: a checkbox is identified either by the explicit allow-list
            // OR by an existing DB value of literal 'true'/'false'. Without
            // auto-detect an existing-row checkbox that the operator unchecks
            // would save '' (truthy-cast as false at the read site, but the
            // dynamic compliance blade re-renders that as a text input instead
            // of a checkbox on the next page load). Auto-detect keeps the field
            // type stable. Restricted to the textual booleans only - '1'/'0'
            // would collide with legitimate small-integer values like
            // library_max_renewals=0 (no-renewals-allowed) and silently turn
            // them into checkboxes.
            $boolish = ['true', 'false'];
            foreach ($allKeys as $key) {
                $isCheckbox = in_array($key, $checkboxKeys, true)
                    || (isset($settings[$key]) && in_array($settings[$key], $boolish, true));
                $value = $isCheckbox
                    ? (isset($posted[$key]) ? 'true' : 'false')
                    : ($posted[$key] ?? '');
                // #1395(D) - a blank write-only secret field means "keep current"; don't wipe it.
                if ($this->service->isBlankSecret($key, $value)) {
                    continue;
                }
                // #1395(D) - encrypt secrets at rest (e.g. voice_anthropic_api_key) before persisting.
                $value = $this->service->concealSecret($key, $value);
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => $key, 'setting_group' => $group],
                    ['setting_value' => $value]
                );
            }

            return redirect()->route("settings.ahg.{$group}")->with('success', __(':title settings saved.', ['title' => $title]));
        }

        return view("ahg-settings::{$viewName}", compact('menu', 'settings'));
    }

    public function spectrumSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'spectrum', 'spectrum-settings', 'Museum / Collections', [
            'spectrum_enabled', 'spectrum_auto_create_movement', 'spectrum_require_photos',
            'spectrum_email_notifications', 'spectrum_enable_barcodes', 'spectrum_auto_numbering',
            'spectrum_require_insurance', 'spectrum_require_valuation',
        ]);
    }

    public function photosSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'photos', 'photos-settings', 'Condition Photos', [
            'photo_create_thumbnails', 'photo_extract_exif', 'photo_auto_rotate',
            'photo_auto_orient', 'photo_exif_strip', 'photo_watermark_enabled',
        ]);
    }

    public function mediaSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'media', 'media-settings', 'Media Player', [
            'media_autoplay', 'media_show_controls', 'media_loop', 'media_show_waveform',
            'media_transcription_enabled', 'media_show_download', 'media_hls_enabled',
        ]);
    }

    public function metadataSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'metadata', 'metadata-settings', 'Metadata Extraction', [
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
        ]);
    }

    public function ingestSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'ingest', 'ingest-settings', 'Data Ingest', [
            'ingest_ner', 'ingest_ocr', 'ingest_virus_scan', 'ingest_summarize',
            'ingest_spellcheck', 'ingest_translate', 'ingest_format_id', 'ingest_face_detect',
            'ingest_create_records', 'ingest_generate_sip', 'ingest_generate_aip', 'ingest_generate_dip',
            'ingest_thumbnails', 'ingest_reference',
        ]);
    }

    public function integritySettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'integrity', 'integrity-settings', 'Integrity', [
            'integrity_enabled', 'integrity_auto_baseline', 'integrity_notify_on_failure', 'integrity_notify_on_mismatch',
        ]);
    }

    public function voiceAiSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'voice_ai', 'voice-ai-settings', 'Voice & AI', [
            'voice_enabled', 'voice_continuous_listening', 'voice_show_floating_btn',
            'voice_hover_read_enabled', 'voice_audit_ai_calls',
        ]);
    }

    public function iiifGroupSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'iiif', 'iiif-group-settings', 'IIIF Viewer', [
            'iiif_enabled', 'iiif_show_navigator', 'iiif_show_rotation', 'iiif_show_fullscreen', 'iiif_enable_annotations',
        ]);
    }

    public function securitySettings(Request $request)
    {
        // Stamp security_force_password_change_baseline whenever the operator
        // flips security_force_password_change from off to on. The login
        // gate in App\Http\Controllers\Auth\LoginController uses this
        // timestamp to decide which users are out-of-date relative to the
        // most recent admin demand. Without it, a force-change toggle would
        // either kick everyone forever (false flag never expires) or do
        // nothing (no baseline to compare against). Closes audit issue #90.
        if ($request->isMethod('post')) {
            $posted = $request->input('settings', []);
            $newFlag = isset($posted['security_force_password_change']) ? 'true' : 'false';
            $prevFlag = (string) (DB::table('ahg_settings')
                ->where('setting_group', 'security')
                ->where('setting_key', 'security_force_password_change')
                ->value('setting_value') ?? 'false');
            if ($newFlag === 'true' && $prevFlag !== 'true') {
                DB::table('ahg_settings')->updateOrInsert(
                    ['setting_key' => 'security_force_password_change_baseline', 'setting_group' => 'security'],
                    ['setting_value' => now()->format('Y-m-d H:i:s')]
                );
            }
        }

        return $this->buildGroupSettings($request, 'security', 'security-settings', 'Security', [
            'security_lockout_enabled', 'security_force_password_change', 'security_password_expiry_notify',
            'protect_masters', 'registration_enabled',
        ]);
    }

    public function librarySettings(Request $request)
    {
        // #119: explicit checkbox list so a fresh-install operator can persist
        // an unchecked default-true switch on first save (no DB row exists yet,
        // so the auto-detect fallback in buildGroupSettings can't fire).
        // #1474: default loan periods are dated too, so offline loans replay by the value then in force.
        $history = $request->isMethod('post') && class_exists(\AhgLibrary\Support\LibraryOfflineRuleHistory::class);
        if ($history) {
            \AhgLibrary\Support\LibraryOfflineRuleHistory::captureQuietly('settings_edit');
        }

        $response = $this->buildGroupSettings($request, 'library', 'library-group-settings', 'Library Settings', [
            'library_auto_fine', 'library_barcode_auto_generate',
            'library_auto_expire_holds', 'library_auto_expire_patrons',
            'library_opac_enabled', 'library_opac_show_availability',
            'library_opac_show_covers', 'library_opac_allow_holds',
        ]);

        if ($history) {
            \AhgCore\Services\AhgSettingsService::clearCache();
            \AhgLibrary\Support\LibraryOfflineRuleHistory::captureQuietly('settings_edit');
        }

        return $response;
    }

    public function multiTenantSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'multi_tenant', 'multi-tenant-settings', 'Multi-Tenancy', [
            'tenant_enabled', 'tenant_enforce_filter', 'tenant_show_switcher', 'tenant_allow_branding',
        ]);
    }

    public function portableExportSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'portable_export', 'portable-export-settings', 'Portable Export', [
            'portable_export_enabled', 'portable_export_include_objects',
            'portable_export_include_thumbnails', 'portable_export_include_references',
            'portable_export_include_masters', 'portable_export_description_button', 'portable_export_clipboard_button',
        ]);
    }

    public function complianceSettings(Request $request)
    {
        return $this->buildGroupSettings($request, 'compliance', 'compliance-settings', 'Compliance', []);
    }
}
