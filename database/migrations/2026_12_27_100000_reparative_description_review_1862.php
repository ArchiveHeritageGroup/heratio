<?php

/**
 * heratio#1862 - reparative description review.
 *
 * reparative_pack            a guideline set (rule pack): name, version, market,
 *                            language, authorship, licence and source. The core
 *                            ships one neutral starter pack; market and language
 *                            packs are installed beside it.
 * reparative_rule            one term in a pack: pattern, category, severity,
 *                            explanation, alternatives, citation, exemptions.
 * reparative_scan            one scan run (all, collection, record or changed).
 * reparative_match           one hit per record, field and position.
 * reparative_decision        a reviewer's decision on a match: outcome, reason,
 *                            original and revised text, the rule used (pack,
 *                            version, rule) and the version it created.
 * reparative_content_note    a historical-context or content note on a record.
 *
 * Categories, severities, decision outcomes and note types come from the
 * Dropdown Manager. Columns are VARCHAR, never ENUM; indexed VARCHARs stay at or
 * under 191 characters. The settings that switch the AI suggestion on (off by
 * default) and blur severe terms are seeded in ahg_settings. Idempotent: safe to
 * run twice. The neutral starter pack is installed by the package provider on
 * first boot (or `php artisan ahg:reparative-packs --sync`).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMIES = [
        'reparative_category' => ['Reparative Description Category', [
            'colonial-framing' => ['Colonial framing', '#8b4513', []],
            'outdated-ethnonym' => ['Outdated ethnonym', '#6f42c1', []],
            'ableist-language' => ['Ableist language', '#0d6efd', []],
            'missing-agency' => ['Missing agency', '#20c997', []],
            'harmful-stereotype' => ['Harmful stereotype', '#dc3545', []],
            'gendered-language' => ['Gendered language', '#fd7e14', []],
            'custom' => ['Institutional guideline', '#6c757d', []],
        ]],
        'reparative_severity' => ['Reparative Description Severity', [
            'high' => ['High', '#dc3545', ['rank' => 3, 'blur' => true]],
            'medium' => ['Medium', '#fd7e14', ['rank' => 2, 'blur' => false]],
            'low' => ['Low', '#6c757d', ['rank' => 1, 'blur' => false]],
        ]],
        'reparative_decision_outcome' => ['Reparative Description Decision', [
            'accept' => ['Revision accepted', '#198754', []],
            'edit' => ['Revision edited and accepted', '#20c997', []],
            'keep' => ['Kept as is', '#0d6efd', []],
            'defer' => ['Deferred', '#adb5bd', []],
        ]],
        'reparative_note_type' => ['Reparative Content Note Type', [
            'historical_context' => ['Historical context note', '#0d6efd', []],
            'content_note' => ['Content note', '#fd7e14', []],
        ]],
    ];

    private const SETTINGS = [
        'reparative_ai_enabled' => ['0', 'boolean', 'Let a language model, through the AHG AI gateway, suggest a revision or note during reparative description review. Off by default; a person reviews every suggestion.'],
        'reparative_blur_severe' => ['1', 'boolean', 'Blur high-severity terms in the reparative review queue until the reviewer clicks them.'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('reparative_pack')) {
            Schema::create('reparative_pack', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 100);
                $t->string('name', 255);
                $t->string('version', 50)->default('1.0.0');
                $t->text('description')->nullable();
                $t->string('market', 50)->nullable()->index();
                $t->string('language', 20)->nullable();
                $t->text('authors')->nullable();
                $t->string('license', 100)->nullable();
                $t->string('source_url', 500)->nullable();
                $t->text('attribution')->nullable();
                $t->text('categories')->nullable();
                $t->boolean('is_core')->default(false);
                $t->boolean('is_active')->default(true)->index();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->unique(['code', 'version']);
            });
        }

        if (! Schema::hasTable('reparative_rule')) {
            Schema::create('reparative_rule', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('pack_id')->index();
                $t->string('rule_key', 150);
                $t->string('term', 255);
                $t->text('pattern');
                $t->boolean('is_regex')->default(false);
                $t->boolean('case_sensitive')->default(false);
                $t->string('category', 100)->index();
                $t->string('severity', 20)->index();
                $t->text('explanation')->nullable();
                $t->text('alternatives')->nullable();
                $t->text('citation')->nullable();
                $t->boolean('exempt_in_quotes')->default(true);
                $t->text('exempt_contexts')->nullable();
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
                $t->unique(['pack_id', 'rule_key']);
            });
        }

        if (! Schema::hasTable('reparative_scan')) {
            Schema::create('reparative_scan', function (Blueprint $t) {
                $t->increments('id');
                $t->string('scope', 20);
                $t->integer('scope_object_id')->nullable()->index();
                $t->string('triggered_by', 20)->default('user');
                $t->unsignedInteger('user_id')->nullable();
                $t->string('status', 20)->default('running')->index();
                $t->unsignedInteger('records_scanned')->default(0);
                $t->unsignedInteger('fields_scanned')->default(0);
                $t->unsignedInteger('matches_found')->default(0);
                $t->dateTime('started_at')->nullable();
                $t->dateTime('finished_at')->nullable()->index();
                $t->text('error')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('reparative_match')) {
            Schema::create('reparative_match', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('scan_id')->nullable()->index();
                $t->string('entity_type', 40);
                $t->integer('entity_id');
                $t->string('culture', 16)->default('');
                $t->string('field_name', 64);
                $t->integer('collection_id')->nullable()->index();
                $t->unsignedInteger('pack_id')->index();
                $t->string('pack_version', 50);
                $t->unsignedInteger('rule_id')->index();
                $t->string('rule_key', 150);
                $t->string('category', 100)->index();
                $t->string('severity', 20)->index();
                $t->string('matched_text', 255);
                $t->unsignedInteger('start_offset');
                $t->unsignedInteger('end_offset');
                $t->char('text_hash', 64);
                $t->string('status', 20)->default('open')->index();
                $t->unsignedBigInteger('decision_id')->nullable();
                $t->longText('ai_suggestion')->nullable();
                $t->string('ai_model', 191)->nullable();
                $t->dateTime('ai_suggested_at')->nullable();
                $t->timestamps();
                $t->index(['entity_type', 'entity_id']);
            });
        }

        if (! Schema::hasTable('reparative_decision')) {
            Schema::create('reparative_decision', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedBigInteger('match_id')->nullable()->index();
                $t->string('entity_type', 40);
                $t->integer('entity_id');
                $t->string('culture', 16)->default('');
                $t->string('field_name', 64);
                $t->integer('collection_id')->nullable()->index();
                $t->string('outcome', 30)->index();
                $t->text('reason')->nullable();
                $t->longText('original_text')->nullable();
                $t->longText('revised_text')->nullable();
                $t->unsignedInteger('pack_id')->nullable();
                $t->string('pack_code', 100)->nullable();
                $t->string('pack_version', 50)->nullable();
                $t->unsignedInteger('rule_id')->nullable();
                $t->string('rule_key', 150)->nullable();
                $t->string('matched_text', 255)->nullable();
                $t->unsignedInteger('reviewer_id')->nullable()->index();
                $t->unsignedInteger('version_number')->nullable();
                $t->unsignedInteger('previous_version_number')->nullable();
                $t->boolean('ai_assisted')->default(false);
                $t->unsignedBigInteger('ai_review_decision_id')->nullable();
                $t->dateTime('decided_at')->index();
                $t->timestamps();
                $t->index(['entity_type', 'entity_id']);
            });
        }

        if (! Schema::hasTable('reparative_content_note')) {
            Schema::create('reparative_content_note', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->string('entity_type', 40);
                $t->integer('entity_id');
                $t->string('culture', 16)->default('en');
                $t->string('note_type', 50)->default('historical_context');
                $t->text('note');
                $t->boolean('is_public')->default(true);
                $t->boolean('ai_assisted')->default(false);
                $t->unsignedBigInteger('decision_id')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamps();
                $t->index(['entity_type', 'entity_id']);
            });
        }

        $this->seedDropdowns();
        $this->seedSettings();
    }

    private function seedDropdowns(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as $taxonomy => [$taxonomyLabel, $values]) {
            $order = 10;
            foreach ($values as $code => [$label, $colour, $meta]) {
                $exists = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists();
                if (! $exists) {
                    DB::table('ahg_dropdown')->insertOrIgnore([
                        'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'reparative',
                        'code' => $code, 'label' => $label, 'color' => $colour, 'sort_order' => $order,
                        'is_active' => 1, 'metadata' => $meta ? json_encode($meta) : null, 'created_at' => now(),
                    ]);
                }
                $order += 10;
            }
        }
    }

    private function seedSettings(): void
    {
        if (! Schema::hasTable('ahg_settings')) {
            return;
        }
        foreach (self::SETTINGS as $key => [$value, $type, $description]) {
            if (! DB::table('ahg_settings')->where('setting_key', $key)->exists()) {
                DB::table('ahg_settings')->insertOrIgnore([
                    'setting_key' => $key, 'setting_value' => $value, 'setting_type' => $type,
                    'setting_group' => 'reparative', 'description' => $description, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['reparative_content_note', 'reparative_decision', 'reparative_match', 'reparative_scan', 'reparative_rule', 'reparative_pack'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', array_keys(self::TAXONOMIES))->delete();
        }
        if (Schema::hasTable('ahg_settings')) {
            DB::table('ahg_settings')->whereIn('setting_key', array_keys(self::SETTINGS))->delete();
        }
    }
};
