<?php

/**
 * SettingsControllerBase - shared state and helpers for the SettingsController split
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

use AhgSettings\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\Controller;

/**
 * Shared base for the controllers split out of SettingsController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class SettingsControllerBase extends Controller
{
    protected SettingsService $service;

    protected array $scopeLabels = [
        '_global' => 'Global settings',
        'default_template' => 'Default templates',
        'ui_label' => 'User interface labels',
        'element_visibility' => 'Visible elements',
        'i18n_languages' => 'Languages',
        'oai' => 'OAI repository',
        'access_statement' => 'Access statement',
        // 'federation' removed - controlled by ahgFederationPlugin enable/disable in Plugin Management
    ];

    protected array $scopeIcons = [
        '_global' => 'fa-cogs',
        'default_template' => 'fa-file-alt',
        'ui_label' => 'fa-tags',
        'element_visibility' => 'fa-eye',
        'i18n_languages' => 'fa-language',
        'oai' => 'fa-cloud',
        'access_statement' => 'fa-lock',
    ];

    protected array $scopeDescriptions = [
        '_global' => 'Site title, base URL, search, identifiers, digital object derivatives, and other global options.',
        'default_template' => 'Default display templates for information objects, actors, and repositories.',
        'ui_label' => 'Customize labels used throughout the user interface.',
        'element_visibility' => 'Control which descriptive-standard fields are shown or hidden in ISAD, RAD, MODS, etc.',
        'i18n_languages' => 'Enabled languages for internationalization.',
        'oai' => 'OAI-PMH repository settings for metadata harvesting.',
        'access_statement' => 'Access statement configuration.',
    ];

    protected array $menuNodes = [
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
        ['action' => 'oidc', 'label' => 'Single sign-on (OIDC)', 'icon' => 'fa-building'],
        ['action' => 'saml', 'label' => 'Single sign-on (SAML)', 'icon' => 'fa-university'],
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

    protected function buildMenu(string $active): array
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

    // ─── Auto-generated dedicated settings methods ─────────────────

    protected function buildGroupSettings(Request $request, string $group, string $viewName, string $title, array $checkboxKeys = []): mixed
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
}
