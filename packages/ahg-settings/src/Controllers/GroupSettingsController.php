<?php

/**
 * GroupSettingsController - per-module settings pages (collections procedures, photos, media, metadata, ingest, integrity, IIIF, security, library, multi-tenant, portable export, compliance, data protection, ICIP, accession, levels, numbering, DAM tools, page elements, dropdowns, preservation, authority)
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

use AhgSettings\Services\ReplicationTargetService;
use AhgSettings\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * per-module settings pages (collections procedures, photos, media, metadata, ingest, integrity, IIIF, security, library, multi-tenant, portable export, compliance, data protection, ICIP, accession, levels, numbering, DAM tools, page elements, dropdowns, preservation, authority)
 *
 * Split out of SettingsController (shared code in SettingsControllerBase).
 */
class GroupSettingsController extends SettingsControllerBase
{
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

        $priorityOptions = \AhgCore\Support\DropdownOptions::resolve('accession_priority', [
            'low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent',
        ]);

        return view('ahg-settings::accession-settings', compact('menu', 'settings', 'priorityOptions'));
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

    // ─── Preservation ──────────────────────────────────────────────────
    public function preservation(Request $request)
    {
        $service = app(ReplicationTargetService::class);
        if ($request->isMethod('post')) {
            return $this->savePreservationTarget($request, $service);
        }

        $menu = $this->buildMenu('preservation');
        $targets = $service->all();
        $types = $service->types();
        $logs = DB::table('preservation_replication_log');
        $stats = [
            'total_targets' => $targets->count(),
            'active_targets' => $targets->where('is_active', 1)->count(),
            'successful_syncs' => (clone $logs)->where('status', 'completed')->count(),
            'failed_syncs' => (clone $logs)->where('status', 'failed')->count(),
        ];

        return view('ahg-settings::preservation', compact('menu', 'targets', 'types', 'stats'));
    }

    private function savePreservationTarget(Request $request, ReplicationTargetService $service)
    {
        $action = $request->validate(['action_type' => 'required|in:add_target,update_target,toggle_target,delete_target'])['action_type'];
        $id = null;
        if ($action !== 'add_target') {
            $id = (int) $request->validate(['target_id' => 'required|integer|exists:preservation_replication_target,id'])['target_id'];
        }

        if ($action === 'toggle_target') {
            $service->toggle($id);
            $message = __('Replication target updated.');
        } elseif ($action === 'delete_target') {
            $service->delete($id);
            $message = __('Replication target deleted.');
        } else {
            $service->save($id, $request->validate($service->rules($id)));
            $message = __('Replication target saved.');
        }

        return redirect()->route('settings.preservation')->with('success', $message);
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
    public function damTools()
    {
        $menu = $this->buildMenu('dam-tools');

        return view('ahg-settings::dam-tools', compact('menu'));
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
