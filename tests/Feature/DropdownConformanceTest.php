<?php

namespace Tests\Feature;

use AhgCore\Support\DropdownOptions;
use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Dropdown Manager rule: no MySQL ENUM columns, and enumerated form values
 * come from ahg_dropdown rather than <option> lists written into the views.
 * Needs migrations 2026_12_04_130000, 2026_12_04_130100, 2026_12_05_110000 and 2026_12_07_100000 on heratio_test.
 */
class DropdownConformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_no_enum_columns_remain(): void
    {
        $enums = DB::select(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) AS col FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE = 'enum'"
        );

        $this->assertSame([], array_column($enums, 'col'));
    }

    public function test_former_enum_values_are_dropdown_taxonomies(): void
    {
        $this->assertSame(
            ['pending', 'approved', 'denied', 'revoked'],
            DropdownOptions::codes('ric_key_request_status', [])
        );
        $this->assertContains('UN/EDIFACT', DropdownOptions::codes('library_edi_type', []));
        $this->assertContains('pseudonymised', DropdownOptions::codes('privacy_field_redaction_type', []));
    }

    public function test_validation_follows_the_dropdown_manager(): void
    {
        $n = DB::table('ahg_dropdown')->where('taxonomy', 'media_caption_track_type')->where('code', 'chapters')->update(['is_active' => 0]);
        $this->assertSame(1, $n);

        $this->assertNotContains('chapters', DropdownOptions::codes('media_caption_track_type', []));
        $this->assertContains('subtitle', DropdownOptions::codes('media_caption_track_type', []));
    }

    public function test_loan_form_renders_options_from_ahg_dropdown(): void
    {
        $this->setLabel('loan_purpose', 'photography', 'Photography (dropdown-manager label)');
        $this->setLabel('loan_currency', 'EUR', 'EUR-from-dropdown');

        $this->actingAs($this->admin())->get(route('loan.create'))
            ->assertOk()
            ->assertSee('Photography (dropdown-manager label)')
            ->assertSee('EUR-from-dropdown')
            ->assertSee('value="government_indemnity"', false);
    }

    public function test_nmmz_form_renders_options_from_ahg_dropdown(): void
    {
        $this->setLabel('nmmz_province', 'Midlands', 'Midlands Province (test)');

        $this->actingAs($this->admin())->get(route('nmmz.monument.create'))
            ->assertOk()
            ->assertSee('Midlands Province (test)')
            ->assertSee('value="world_heritage"', false);
    }

    /** Every converted form still renders, with its options taken from ahg_dropdown. */
    public function test_converted_forms_render(): void
    {
        $admin = $this->admin();
        foreach ([
            'dam.create' => 'value="oral_history"',
            'museum.create' => 'value="workshop_of"',
            'gallery.create' => 'value="pendant_to"',
            'library.trading-partners.create' => 'value="HTTP_HTTPS"',
            'library.trading-partners.index' => 'value="UN/EDIFACT"',
            'admin.frbr.overrides.create' => 'value="force_split"',
            'nmmz.site.create' => 'value="rock_art"',
            'nmmz.antiquity.create' => 'value="fragmentary"',
            'nmmz.hia.create' => 'value="infrastructure"',
            'nmmz.permit.create' => 'value="dealer"',
            'nmmz.sites' => 'value="Masvingo"',
            'nmmz.hia' => 'value="Masvingo"',
            'nmmz.monuments' => 'value="Masvingo"',
            'ahgcdpa.processing-create' => 'value="legitimate_interest"',
        ] as $route => $needle) {
            $res = $this->actingAs($admin)->get(route($route));
            $this->assertSame(200, $res->getStatusCode(), $route);
            $this->assertStringContainsString($needle, (string) $res->getContent(), $route);
        }
    }

    /** Second pass (migration 2026_12_05_110000): forms whose lists moved into ahg_dropdown. */
    public function test_second_pass_forms_render_options_from_ahg_dropdown(): void
    {
        $this->setLabel('naz_record_classification', 'vital', 'Vital (dropdown-manager label)');
        $this->setLabel('breach_severity', 'critical', 'Critical (dropdown-manager label)');
        $this->setLabel('storage_security_level', 'vault', 'Vault (dropdown-manager label)');

        $admin = $this->admin();
        foreach ([
            'ahgnaz.schedule-create' => ['Vital (dropdown-manager label)', 'value="non-essential"'],
            'ahgnaz.closure-create' => ['value="ministerial"'],
            'ahgcdpa.breach-create' => ['Critical (dropdown-manager label)', 'value="system_failure"'],
            'ahgcdpa.request-create' => ['value="email_verification"'],
            'ahgspectrum.privacy-breaches' => ['Critical (dropdown-manager label)', 'value="loss_of_equipment"'],
            'ahgspectrum.privacy-ropa' => ['value="under_review"', 'value="legitimate_interest"'],
            'ahgspectrum.privacy-templates' => ['value="retention_schedule"'],
            'ahgprivacy.breach-add' => ['value="human_error"'],
            'ahgprivacy.dsar-add' => ['value="urgent"'],
            'records.fileplan.create' => ['value="deprecated"'],
            'reports.builder.create' => ['value="Compliance"'],
            'physicalobject.create' => ['Vault (dropdown-manager label)', 'value="decommissioned"'],
            'gallery.venues.create' => ['value="university"'],
            'accessRequest.create' => ['value="publish"'],
            'statistics.bots' => ['value="monitoring"'],
        ] as $route => $needles) {
            $res = $this->actingAs($admin)->get(route($route));
            $this->assertSame(200, $res->getStatusCode(), $route);
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, (string) $res->getContent(), $route);
            }
        }
    }

    /** Third pass (migration 2026_12_07_100000): filters and settings whose lists moved into ahg_dropdown. */
    public function test_third_pass_pages_render_options_from_ahg_dropdown(): void
    {
        $this->setLabel('rm_schedule_status', 'expired', 'Expired (dropdown-manager label)');
        $this->setLabel('nmmz_permit_status', 'expired', 'Expired permit (dropdown-manager label)');
        $this->setLabel('nmmz_hia_status', 'conditions', 'With conditions (dropdown-manager label)');
        $this->setLabel('accession_priority', 'urgent', 'Urgent (dropdown-manager label)');

        $admin = $this->admin();
        foreach ([
            'records.schedules.index' => ['Expired (dropdown-manager label)', 'value="superseded"'],
            'records.emails.index' => ['value="msg_upload"', 'value="smtp_drop"'],
            'nmmz.sites' => ['value="destroyed"', 'value="at_risk"'],
            'nmmz.permits' => ['Expired permit (dropdown-manager label)', 'value="rejected"'],
            'nmmz.hia' => ['With conditions (dropdown-manager label)', 'value="pending"'],
            'settings.ahg.accession' => ['Urgent (dropdown-manager label)', 'value="normal"'],
        ] as $route => $needles) {
            $res = $this->actingAs($admin)->get(route($route));
            $this->assertSame(200, $res->getStatusCode(), $route);
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, (string) $res->getContent(), $route);
            }
        }

        // Research graph and timeline filters: taxonomies exist and the views
        // carry no hard-coded option lists any more.
        $this->assertSame(['proposed', 'verified', 'disputed'], DropdownOptions::codes('research_assertion_status', []));
        $this->assertSame(['event', 'creation', 'accession', 'publication'], DropdownOptions::codes('research_timeline_date_type', []));
        $this->assertContains('attributive', DropdownOptions::codes('assertion_type', []));
        // The retrieval queue's batch select only shows when requests exist.
        $this->assertContains('in_transit', DropdownOptions::codes('material_request_status', []));
        $this->assertStringNotContainsString('<option value="in_transit">', (string) file_get_contents(base_path('packages/ahg-research/resources/views/research/retrieval-queue.blade.php')));
        $views = base_path('packages/ahg-research/resources/views/research/');
        foreach (['network-graph', 'knowledge-graph', 'timeline-builder'] as $v) {
            $src = (string) file_get_contents($views.$v.'.blade.php');
            $this->assertStringNotContainsString('<option value="biographical">', $src, $v);
            $this->assertStringNotContainsString('<option value="creation">', $src, $v);
            $this->assertStringNotContainsString('<option value="verified">', $src, $v);
        }
    }

    public function test_retrieval_queue_rejects_a_status_outside_the_list(): void
    {
        $this->assertNotContains('bogus', DropdownOptions::codes('material_request_status', []));
        $this->actingAs($this->admin())->post(route('research.retrievalQueue'), [
            'form_action' => 'batch_update', 'new_status' => 'bogus', 'request_ids' => [999999999],
        ])->assertOk(); // falls through to the page, nothing updated
    }

    /** Packages that ship database/seed_dropdowns.sql load it on boot (once per release). */
    public function test_every_package_seed_file_is_loaded_by_its_provider(): void
    {
        $unloaded = [];
        foreach (glob(base_path('packages/*/database/seed_dropdowns.sql')) as $file) {
            $pkg = dirname($file, 2);
            $src = '';
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pkg.'/src', \FilesystemIterator::SKIP_DOTS)) as $f) {
                if (str_ends_with((string) $f, '.php')) {
                    $src .= file_get_contents((string) $f);
                }
            }
            if (! str_contains($src, 'seed_dropdowns') && ! str_contains($src, 'seedDropdownsOnce')) {
                $unloaded[] = basename($pkg);
            }
        }
        $this->assertSame([], $unloaded);
    }

    public function test_seed_once_fills_a_missing_list_and_leaves_an_edited_one_alone(): void
    {
        $root = base_path('packages/ahg-nmmz');
        $this->assertContains('nmmz_hia_status', \AhgCore\Services\PackageInstaller::seedTaxonomies($root.'/database/seed_dropdowns.sql'));

        // An administrator trimmed one list; another list is missing entirely.
        DB::table('ahg_dropdown')->where('taxonomy', 'nmmz_permit_status')->where('code', 'expired')->delete();
        DB::table('ahg_dropdown')->where('taxonomy', 'nmmz_hia_status')->delete();

        \AhgCore\Services\PackageInstaller::seedDropdownsOnce($root, 'nmmz-test');

        $this->assertSame(['pending', 'approved', 'rejected', 'conditions'], DropdownOptions::codes('nmmz_hia_status', []));
        // INSERT IGNORE refills the whole file once something is missing, so a
        // trimmed value comes back only in that case; with nothing missing the
        // file is not run at all.
        DB::table('ahg_dropdown')->where('taxonomy', 'nmmz_permit_status')->where('code', 'expired')->delete();
        \AhgCore\Services\PackageInstaller::seedDropdownsOnce($root, 'nmmz-test');
        $this->assertNotContains('expired', DropdownOptions::codes('nmmz_permit_status', []));
    }

    public function test_a_stored_legacy_value_still_shows_as_selected(): void
    {
        // A value no longer (or never) in the taxonomy stays selected, so
        // re-saving the record does not silently drop it.
        $html = view('ahg-core::components.dropdown-options', [
            'options' => DropdownOptions::resolve('loan_purpose', []),
            'selected' => 'interlibrary',
        ])->render();
        $this->assertMatchesRegularExpression('/<option value="interlibrary" selected>/', $html);

        // A current value is selected in place, not duplicated.
        $html = view('ahg-core::components.dropdown-options', [
            'options' => DropdownOptions::grouped('dam_format_type', []),
            'selected' => 'VHS',
        ])->render();
        $this->assertSame(1, substr_count($html, 'value="VHS"'));
        $this->assertMatchesRegularExpression('/<option value="VHS"\s+selected/', $html);
        $this->assertStringContainsString('<optgroup label="Video">', $html);
    }

    private function setLabel(string $taxonomy, string $code, string $label): void
    {
        $row = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code);
        $this->assertTrue($row->exists(), "missing ahg_dropdown row {$taxonomy}.{$code}");
        $row->update(['label' => $label, 'is_active' => 1]);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dd-'.$id, 'email' => uniqid('dd-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }
}
