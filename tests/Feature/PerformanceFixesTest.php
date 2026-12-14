<?php

/**
 * PerformanceFixesTest - audit performance and error-handling fixes:
 * GLAM browse runs a fixed number of queries per page whatever its size and
 * does not write on GET; the admin menu counts come from one cached service;
 * a failed descendant delete rolls the whole delete back.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        \AhgCore\Services\AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** A published top-level record with a master, a thumbnail and a reference image, plus one child. */
    private function record(string $title, bool $withConfig = true): int
    {
        $id = $this->objectRow('QubitInformationObject');
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 3, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'pft-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);
        if ($withConfig) {
            DB::table('display_object_config')->insert(['object_id' => $id, 'object_type' => 'archive']);
        }

        $child = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $child, 'parent_id' => $id, 'lft' => $lft + 1, 'rgt' => $lft + 2, 'source_culture' => 'en']);

        $master = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $master, 'object_id' => $id, 'usage_id' => 140, 'name' => 'm.tif', 'path' => '/x/', 'mime_type' => 'image/tiff']);
        foreach ([142 => 't.jpg', 141 => 'r.jpg'] as $usage => $name) {
            DB::table('digital_object')->insert(['id' => $this->objectRow('QubitDigitalObject'), 'parent_id' => $master, 'usage_id' => $usage, 'name' => $name, 'path' => '/x/'.$id.'/', 'mime_type' => 'image/jpeg']);
        }

        return $id;
    }

    private function browseQueryCount(string $term, int $limit): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = $this->get('/glam/browse?topLevel=1&type=all&sort=identifier&limit='.$limit.'&query='.$term)->assertOk()->getContent();
        $log = DB::getQueryLog();
        DB::disableQueryLog();

        return [count($log), $html, $log];
    }

    public function test_glam_browse_query_count_does_not_grow_with_the_page_size(): void
    {
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'ahg_display_count_cache_ttl'], ['setting_value' => '0']);
        \AhgCore\Services\AhgSettingsService::clearCache();
        $term = 'zzpft'.substr(uniqid(), -6);
        $ids = [];
        for ($i = 0; $i < 25; $i++) {
            $ids[] = $this->record("P {$term} {$i}");
        }

        $this->browseQueryCount($term, 25); // warm the per-request caches
        [$small] = $this->browseQueryCount($term, 10);
        [$large, $largeHtml] = $this->browseQueryCount($term, 25);

        $this->assertStringContainsString('/x/'.$ids[0].'/t.jpg', $largeHtml, 'the thumbnail still resolves');
        $this->assertSame($small, $large, "GLAM browse ran {$small} queries for 10 rows and {$large} for 25");
    }

    public function test_glam_browse_does_not_store_a_detected_display_type(): void
    {
        $term = 'zzpfu'.substr(uniqid(), -6);
        $id = $this->record("U {$term}", false);

        $this->get('/glam/browse?topLevel=1&type=all&query='.$term)->assertOk();

        $this->assertFalse(DB::table('display_object_config')->where('object_id', $id)->exists(), 'a GET wrote display_object_config');
    }

    private function admin(): \AhgCore\Models\User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'pft-'.$id, 'email' => uniqid('pft-', true).'@example.test', 'password_hash' => \Illuminate\Support\Facades\Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        \Illuminate\Support\Facades\Cache::forget("acl_groups_{$id}");
        \AhgCore\Services\AclService::forgetUser();

        return \AhgCore\Models\User::findOrFail($id);
    }

    public function test_header_counts_are_read_once_and_not_from_blade_when_cached(): void
    {
        $this->actingAs($this->admin());
        $this->get('/glam/browse')->assertOk(); // warms the 60 s cache

        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = $this->get('/glam/browse')->assertOk()->getContent();
        $sql = implode("\n", 
            // The page's own list of saved searches names the researcher; it is not a header count.
            array_filter(array_column(DB::getQueryLog(), 'query'), fn ($q) => ! str_contains($q, 'research_saved_search')));
        DB::disableQueryLog();

        $this->assertStringContainsString('ahg-admin-menu', $html, 'the admin menu rendered');
        foreach (['research_researcher', 'research_booking', 'researcher_submission', 'ahg_duplicate_detection', 'ahg_doi_queue',
            'ahg_translation_draft', 'security_access_request', '`access_request`', '`job`', 'ahg_error_log', 'spectrum_workflow_state'] as $table) {
            $this->assertStringNotContainsString($table, $sql, "{$table} was queried with the counts cached");
        }
        foreach (['ahg-admin-menu', 'user-menu', 'admin-notifications'] as $view) {
            $file = base_path('packages/ahg-theme-b5/resources/views/partials/'.($view === 'admin-notifications' ? '' : 'menus/').$view.'.blade.php');
            $this->assertDoesNotMatchRegularExpression('/DB::|Schema::/', (string) file_get_contents($file), "{$view} queries the database");
        }
    }

    public function test_a_failed_descendant_delete_rolls_the_whole_delete_back(): void
    {
        $id = $this->record('Delete rollback '.uniqid());
        // Fail the digital object delete inside the transaction (the old catch swallowed this and deleted the rest).
        DB::listen(function ($q) {
            if (str_starts_with($q->sql, 'delete from `digital_object`')) {
                throw new \RuntimeException('forced digital_object failure');
            }
        });

        try {
            \AhgInformationObjectManage\Services\InformationObjectService::delete($id);
            $this->fail('the delete did not report the failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('forced digital_object failure', $e->getMessage());
        }

        $this->assertTrue(DB::table('information_object')->where('id', $id)->exists(), 'the record was deleted despite the failure');
        $this->assertTrue(DB::table('status')->where('object_id', $id)->exists(), 'the status rows were not rolled back');
    }

    public function test_physical_storage_and_rights_read_in_bulk_match_the_old_per_row_lookups(): void
    {
        $io = $this->record('Storage '.uniqid());
        $culture = 'en';
        $pos = [];
        for ($i = 0; $i < 3; $i++) {
            $po = $this->objectRow('QubitPhysicalObject');
            DB::table('physical_object')->insert(['id' => $po, 'source_culture' => 'en']);
            DB::table('physical_object_i18n')->insert(['id' => $po, 'culture' => 'en', 'name' => "Box {$i}", 'location' => "Shelf {$i}"]);
            DB::table('slug')->insert(['object_id' => $po, 'slug' => 'pft-po-'.$po]);
            $rel = $this->objectRow('QubitRelation');
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $po, 'object_id' => $io, 'type_id' => 161, 'source_culture' => 'en']);
            $pos[] = $po;
        }

        $rows = \AhgCore\Services\RecordPageDataService::physicalStorage($io, $culture);
        $this->assertCount(3, $rows);
        foreach ($rows as $po) {
            $this->assertSame(DB::table('slug')->where('object_id', $po->id)->value('slug'), $po->po_slug);
            $this->assertSame($po->type_id ? DB::table('term_i18n')->where('id', $po->type_id)->where('culture', $culture)->value('name') : null, $po->po_type_name);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        \AhgCore\Services\RecordPageDataService::physicalStorage($io, $culture);
        \AhgCore\Services\RecordPageDataService::premisRights($io, $culture);
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(6, $n, 'storage + rights should not query per row');
    }
}
