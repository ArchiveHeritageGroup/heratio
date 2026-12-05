<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI condition model training - consent records and dataset packages.
 *
 * ahg_ai_condition_training_consent: who agreed (name, role), when, and to
 * what scope, for an API client whose assessments may become training data.
 * A row counts only once staff approve it and until it is revoked; nothing is
 * deleted, so the history of who agreed to what stays on record.
 *
 * ahg_ai_condition_training_dataset: a ZIP package of confirmed, eligible
 * assessments (annotations, plus images where the consent scope allows),
 * kept in private storage for download. ConAss photos are never included.
 *
 * Also seeds the two Dropdown Manager vocabularies these screens read:
 * ai_training_consent_scope and user_registration_status.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_ai_condition_training_consent')) {
            Schema::create('ahg_ai_condition_training_consent', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('client_id')->index();
                $t->string('scope', 50);
                $t->string('agreed_by_name', 255);
                $t->string('agreed_by_role', 255)->nullable();
                $t->date('agreed_at');
                $t->string('document_path', 1024)->nullable();
                $t->string('document_name', 255)->nullable();
                $t->text('notes')->nullable();
                $t->integer('recorded_by')->nullable();
                $t->integer('approved_by')->nullable();
                $t->dateTime('approved_at')->nullable();
                $t->integer('revoked_by')->nullable();
                $t->dateTime('revoked_at')->nullable();
                $t->string('revoke_reason', 1000)->nullable();
                $t->dateTime('created_at')->nullable();
                $t->dateTime('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('ahg_ai_condition_training_dataset')) {
            Schema::create('ahg_ai_condition_training_dataset', function (Blueprint $t) {
                $t->increments('id');
                $t->string('name', 255);
                $t->unsignedInteger('client_id')->nullable()->index();
                $t->string('file_path', 1024)->nullable();
                $t->char('sha256', 64)->nullable();
                $t->unsignedBigInteger('file_size')->nullable();
                $t->unsignedInteger('assessment_count')->default(0);
                $t->unsignedInteger('image_count')->default(0);
                $t->unsignedInteger('annotation_count')->default(0);
                $t->json('excluded')->nullable();
                $t->integer('created_by')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [
                ['ai_training_consent_scope', 'AI training consent scope', 'ai', 'images_and_annotations', 'Images and damage annotations', 10, 1],
                ['ai_training_consent_scope', 'AI training consent scope', 'ai', 'annotations_only', 'Damage annotations only (no images)', 20, 0],
                ['user_registration_status', 'Self-registration status', 'user', 'pending', 'Pending', 10, 1],
                ['user_registration_status', 'Self-registration status', 'user', 'approved', 'Approved', 20, 0],
                ['user_registration_status', 'Self-registration status', 'user', 'rejected', 'Rejected', 30, 0],
            ];
            foreach ($rows as [$taxonomy, $label, $section, $code, $codeLabel, $sort, $default]) {
                $exists = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists();
                if (! $exists) {
                    DB::table('ahg_dropdown')->insert([
                        'taxonomy' => $taxonomy, 'taxonomy_label' => $label, 'taxonomy_section' => $section,
                        'code' => $code, 'label' => $codeLabel, 'sort_order' => $sort, 'is_default' => $default,
                        'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_ai_condition_training_dataset');
        Schema::dropIfExists('ahg_ai_condition_training_consent');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', ['ai_training_consent_scope', 'user_registration_status'])->delete();
        }
    }
};
