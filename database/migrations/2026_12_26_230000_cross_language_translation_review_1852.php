<?php

/**
 * heratio#1852 - cross-language search and reviewed translations.
 *
 * ahg_translation_review  one row per field of a machine translation of a
 *                         description that waits for (or has had) a person's
 *                         review: the source text, the machine draft, the
 *                         text the reviewer approved, who reviewed it and when.
 *
 * An approved translation is written to information_object_i18n for the
 * target culture, so it is the record's own translation; this table keeps
 * the audit of how it got there. Review states come from the Dropdown
 * Manager (translation_review_status); the column is VARCHAR, never ENUM.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMY = 'translation_review_status';

    public function up(): void
    {
        if (! Schema::hasTable('ahg_translation_review')) {
            // Same collation as information_object_i18n, which it is joined to on
            // culture (installs differ: utf8mb4_unicode_ci or utf8mb4_0900_ai_ci).
            $collation = DB::selectOne("SELECT TABLE_COLLATION AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'information_object_i18n'")->c ?? null;
            Schema::create('ahg_translation_review', function (Blueprint $t) use ($collation) {
                if ($collation) {
                    $t->charset = 'utf8mb4';
                    $t->collation = $collation;
                }
                $t->increments('id');
                $t->integer('object_id');
                $t->string('field_name', 64);
                $t->string('source_culture', 16);
                $t->string('target_culture', 16);
                $t->longText('source_text');
                $t->longText('machine_text')->nullable();
                $t->longText('reviewed_text')->nullable();
                $t->string('status', 20)->default('pending');
                $t->unsignedInteger('names_protected')->default(0);
                $t->unsignedInteger('names_lost')->default(0);
                $t->unsignedInteger('requested_by')->nullable();
                $t->unsignedInteger('reviewer_id')->nullable();
                $t->dateTime('reviewed_at')->nullable();
                $t->text('review_note')->nullable();
                $t->timestamps();
                $t->index(['object_id', 'target_culture', 'status'], 'ahg_tr_review_obj_target');
                $t->index('status', 'ahg_tr_review_status');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $i = 10;
            foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $code => $label) {
                $rows[] = ['taxonomy' => self::TAXONOMY, 'taxonomy_label' => 'Translation Review Status', 'taxonomy_section' => 'content',
                    'code' => $code, 'label' => $label, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_translation_review');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->delete();
        }
    }
};
