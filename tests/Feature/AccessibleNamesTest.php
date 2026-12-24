<?php

/**
 * heratio#1788: controls that axe found without a name keep one, and link
 * badges are left out of the theme link colour.
 */

namespace Tests\Feature;

use Tests\TestCase;

class AccessibleNamesTest extends TestCase
{
    public function test_help_search_buttons_have_a_name(): void
    {
        $html = $this->get('/help')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="btn atom-btn-white" aria-label="Search"'));
    }

    public function test_library_catalogue_sort_list_has_a_name(): void
    {
        $this->get('/opac')->assertOk()->assertSee('<select name="sort" aria-label="Sort by"', false);
    }

    public function test_register_progress_bar_has_a_name(): void
    {
        // Self-registration is off by default; turn it on for this request only.
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            \AhgCore\Services\AhgSettingsService::set('registration_enabled', 'true', 'security');
            $this->get('/user/register')->assertOk()->assertSee('role="progressbar" aria-label="Password strength:"', false);
        } finally {
            \Illuminate\Support\Facades\DB::rollBack();
            \AhgCore\Services\AhgSettingsService::clearCache();
        }
    }

    public function test_media_player_controls_have_names(): void
    {
        $src = file_get_contents(base_path('packages/ahg-theme-b5/resources/views/components/media-player.blade.php'));
        $this->assertStringContainsString('-speed" aria-label=', $src);
        $this->assertStringContainsString('-vol" aria-label=', $src);
    }

    public function test_the_statement_makes_no_screen_reader_test_claim(): void
    {
        $this->get('/accessibility-statement')->assertOk()->assertSee('Testing with a screen reader by a person');
        $this->assertStringNotContainsString('tested with NVDA', file_get_contents(base_path('docs/Heratio_Accessibility_Statement.md')));
    }

    public function test_link_badges_keep_their_text_colour(): void
    {
        $css = file_get_contents(public_path('vendor/ahg-theme-b5/css/custom.css'));
        $this->assertStringContainsString('a.badge.bg-primary', $css);
    }

    public function test_there_is_one_statement_page(): void
    {
        $this->get('/pages/accessibility')->assertRedirect('/accessibility-statement');
    }

    public function test_a_wcag_footer_badge_reads_as_a_target(): void
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            \AhgCore\Services\AhgSettingsService::set('ahg_footer_standards', 'ISAD(G), WCAG 2.1 AA', 'theme');
            $html = $this->get('/accessibility-statement')->assertOk()->getContent();
            $this->assertStringContainsString('WCAG 2.1 AA target</a>', $html);
            $this->assertStringContainsString('>ISAD(G)</span>', $html);
        } finally {
            \Illuminate\Support\Facades\DB::rollBack();
            \AhgCore\Services\AhgSettingsService::clearCache();
        }
    }

    public function test_the_expander_leaves_lists_whole(): void
    {
        // The record page access point lists were cut mid-item by "read more".
        $this->assertStringContainsString("not(':has(ul, ol, table)')", file_get_contents(public_path('vendor/ahg-theme-b5/js/base.js')));
        $this->assertStringContainsString('<script defer src="{{ asset(\'vendor/ahg-theme-b5/js/base.js\')', file_get_contents(base_path('packages/ahg-theme-b5/resources/views/layouts/master.blade.php')));
    }
}
