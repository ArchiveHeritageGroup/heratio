<?php

/**
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 *
 * Shelf scan (heratio#1783): catalogue a bookcase from shelf photos.
 *   - library_shelf_scan_job: one bookcase, its photos and run counts.
 *   - library_shelf_scan_spine: one shelf position. The "read_" columns hold
 *     what is printed on the spine; the "id_" columns hold the identification
 *     of the work. They are kept apart because a spine describes the work, not
 *     the copy in hand.
 *   - A run matches records already in the catalogue (by identifier or by
 *     shelf and position within the job's collection) before it drafts.
 *   - Seeds the legibility, review status and job status taxonomies in
 *     ahg_dropdown (VARCHAR codes, never ENUM).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('library_shelf_scan_job')) {
            Schema::create('library_shelf_scan_job', function (Blueprint $t) {
                $t->id();
                $t->string('name', 255);
                // Existing records are matched within this collection, and new
                // drafts are made its children, numbered <prefix>-S<shelf>-<pos>.
                $t->unsignedBigInteger('collection_id')->nullable();
                $t->string('identifier_prefix', 100)->nullable();
                $t->string('status', 30)->default('queued');
                $t->json('photos')->nullable();
                $t->string('message', 500)->nullable();
                $t->unsignedInteger('progress_done')->default(0);
                $t->unsignedInteger('progress_total')->default(0);
                $t->unsignedInteger('positions_count')->default(0);
                $t->unsignedInteger('identified_count')->default(0);
                $t->unsignedInteger('matched_count')->default(0);
                $t->unsignedInteger('draft_count')->default(0);
                $t->unsignedBigInteger('created_by')->nullable();
                $t->dateTime('started_at')->nullable();
                $t->dateTime('finished_at')->nullable();
                $t->timestamps();
                $t->index('name');
            });
        }

        if (! Schema::hasTable('library_shelf_scan_spine')) {
            Schema::create('library_shelf_scan_spine', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('job_id');
                $t->string('photo', 255)->nullable();
                $t->unsignedSmallInteger('shelf');
                $t->unsignedSmallInteger('position');
                $t->json('bbox')->nullable();
                $t->string('crop_path', 500)->nullable();
                // As read from the spine.
                $t->string('read_title', 500)->nullable();
                $t->string('read_author', 255)->nullable();
                $t->string('read_imprint', 255)->nullable();
                $t->string('read_other', 500)->nullable();
                $t->string('legibility', 30)->nullable();
                // Identification of the work.
                $t->string('id_title', 1000)->nullable();
                $t->string('id_author', 255)->nullable();
                $t->string('id_author_dates', 50)->nullable();
                $t->string('id_first_year', 10)->nullable();
                $t->string('id_publisher', 255)->nullable();
                $t->string('id_language', 50)->nullable();
                $t->text('id_notes')->nullable();
                // Outside catalogue match.
                $t->string('ol_key', 100)->nullable();
                $t->string('ol_first_year', 10)->nullable();
                $t->decimal('match_score', 4, 3)->nullable();
                // Review.
                $t->boolean('to_check')->default(true);
                $t->string('to_check_reason', 255)->nullable();
                $t->unsignedBigInteger('library_item_id')->nullable();
                // The item was already in the catalogue (matched, not made by
                // the scan): only its empty fields are filled, and fields that
                // differ are listed here for review.
                $t->boolean('existing_match')->default(false);
                $t->json('differences')->nullable();
                $t->unsignedBigInteger('evidence_link_id')->nullable();
                $t->string('status', 30)->default('pending');
                $t->unsignedBigInteger('reviewed_by')->nullable();
                $t->dateTime('reviewed_at')->nullable();
                $t->timestamps();
                $t->unique(['job_id', 'shelf', 'position'], 'lss_job_shelf_pos');
                $t->index(['job_id', 'status']);
            });
        }

        $this->seedDropdowns();
    }

    public function down(): void
    {
        Schema::dropIfExists('library_shelf_scan_spine');
        Schema::dropIfExists('library_shelf_scan_job');
        // Dropdown rows are left in place on rollback (shared reference data).
    }

    private function seedDropdowns(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }

        $taxonomies = [
            'library_spine_legibility' => ['Spine Legibility', [
                ['clear', 'Clear', true], ['probable', 'Probable', false],
                ['partial', 'Partial', false], ['illegible', 'Illegible', false],
            ]],
            'library_shelf_scan_review' => ['Shelf Scan Review Status', [
                ['pending', 'Pending', true], ['confirmed', 'Confirmed', false], ['rejected', 'Rejected', false],
            ]],
            'library_shelf_scan_status' => ['Shelf Scan Job Status', [
                ['queued', 'Queued', true], ['running', 'Running', false],
                ['done', 'Done', false], ['failed', 'Failed', false],
            ]],
        ];

        $now = now();
        foreach ($taxonomies as $taxonomy => [$label, $options]) {
            foreach ($options as $i => [$code, $optLabel, $default]) {
                if (DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('ahg_dropdown')->insert([
                    'taxonomy' => $taxonomy,
                    'taxonomy_label' => $label,
                    'taxonomy_section' => 'library',
                    'code' => $code,
                    'label' => $optLabel,
                    'sort_order' => ($i + 1) * 10,
                    'is_default' => $default ? 1 : 0,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
