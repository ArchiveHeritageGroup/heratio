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
 * Needs migrations 2026_12_04_130000, 2026_12_04_130100 and 2026_12_05_110000 on heratio_test.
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
