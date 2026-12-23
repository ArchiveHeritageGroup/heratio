<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The records behind four collections procedures that had only workflow steps:
 *   heratio#1824 emergency planning - salvage priorities, the emergency plan and its contacts
 *   heratio#1825 loss and damage    - incident reports and the objects they affect
 *   heratio#1826 documentation planning - the documentation backlog
 *   heratio#1827 collections review - reviews and the objects scored in them
 * Vocabularies are Dropdown Manager groups; insertOrIgnore on (taxonomy, code)
 * never overwrites an edit. Additive only.
 */
return new class extends Migration
{
    public const TAXONOMIES = [
        ['salvage_priority', 'Salvage priority', [['1', 'First - save first'], ['2', 'Second'], ['3', 'Third'], ['4', 'Last']]],
        ['loss_damage_kind', 'Loss or damage kind', [['damage', 'Damage'], ['loss', 'Loss'], ['theft', 'Theft']]],
        ['loss_damage_status', 'Loss or damage report status', [['open', 'Open'], ['closed', 'Closed']]],
        ['documentation_gap_type', 'Documentation gap', [['no_record', 'No catalogue record'], ['minimal_record', 'Minimal record'], ['no_images', 'No images'], ['no_location', 'No location recorded'], ['needs_research', 'Needs research'], ['other', 'Other']]],
        ['documentation_backlog_status', 'Documentation backlog status', [['open', 'Open'], ['in_progress', 'In progress'], ['done', 'Done']]],
        ['collection_review_status', 'Collections review status', [['open', 'Open'], ['closed', 'Closed']]],
        ['collection_review_action', 'Collections review action', [['retain', 'Retain'], ['transfer', 'Transfer'], ['deaccession', 'Deaccession'], ['further_research', 'Further research']]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('spectrum_salvage_priority')) {
            // One row per object or per storage container (physical_object).
            Schema::create('spectrum_salvage_priority', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('object_id')->nullable()->unique();
                $t->integer('container_id')->nullable()->unique();
                $t->string('priority', 30);
                $t->text('handling_note')->nullable();
                $t->timestamp('updated_at')->nullable();
                $t->integer('updated_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_emergency_plan')) {
            // ponytail: one plan for the institution; add repository_id when a site needs a plan per repository.
            Schema::create('spectrum_emergency_plan', function (Blueprint $t) {
                $t->increments('id');
                $t->string('plan_title', 255)->nullable();
                $t->string('plan_url', 1000)->nullable();
                $t->date('next_review_date')->nullable();
                $t->text('plan_note')->nullable();
                $t->timestamp('updated_at')->nullable();
                $t->integer('updated_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_emergency_contact')) {
            Schema::create('spectrum_emergency_contact', function (Blueprint $t) {
                $t->increments('id');
                $t->string('name', 255);
                $t->string('role', 255)->nullable();
                $t->string('phone', 100)->nullable();
                $t->string('email', 255)->nullable();
                $t->integer('sort_order')->default(0);
                $t->timestamp('created_at')->nullable();
                $t->integer('created_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_loss_damage')) {
            Schema::create('spectrum_loss_damage', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('object_id')->index();
                $t->string('report_reference', 50)->nullable()->unique();
                $t->string('incident_kind', 30);
                $t->date('incident_date')->nullable();
                $t->date('discovered_date');
                $t->string('reported_by', 255);
                $t->text('description');
                $t->integer('condition_check_id')->nullable();
                $t->string('police_reference', 100)->nullable();
                $t->integer('insurance_cover_id')->nullable();
                $t->string('insurance_claim_reference', 100)->nullable();
                $t->text('outcome')->nullable();
                $t->string('status', 30)->default('open');
                $t->date('closed_date')->nullable();
                $t->timestamps();
                $t->integer('created_by')->nullable();
                $t->integer('updated_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_loss_damage_object')) {
            // The other objects a report affects; the report's own object is spectrum_loss_damage.object_id.
            Schema::create('spectrum_loss_damage_object', function (Blueprint $t) {
                $t->integer('report_id');
                $t->integer('object_id')->index();
                $t->primary(['report_id', 'object_id']);
            });
        }
        if (! Schema::hasTable('spectrum_documentation_backlog')) {
            Schema::create('spectrum_documentation_backlog', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('object_id')->index();
                $t->string('title', 255);
                $t->string('gap_type', 50)->nullable();
                $t->string('location_note', 255)->nullable();
                $t->integer('items_total')->nullable();
                $t->integer('items_done')->default(0);
                $t->date('target_date')->nullable();
                $t->integer('assigned_to')->nullable();
                $t->string('status', 30)->default('open');
                $t->text('note')->nullable();
                $t->timestamp('closed_at')->nullable();
                $t->timestamps();
                $t->integer('created_by')->nullable();
                $t->integer('updated_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_collection_review')) {
            Schema::create('spectrum_collection_review', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('object_id')->index();
                $t->string('review_reference', 50)->nullable()->unique();
                $t->string('title', 255);
                $t->text('criteria');
                $t->string('reviewer', 255);
                $t->date('review_date');
                $t->string('status', 30)->default('open');
                $t->text('summary')->nullable();
                $t->timestamps();
                $t->integer('created_by')->nullable();
                $t->integer('updated_by')->nullable();
            });
        }
        if (! Schema::hasTable('spectrum_collection_review_item')) {
            Schema::create('spectrum_collection_review_item', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('review_id')->index();
                $t->integer('object_id')->index();
                $t->unsignedTinyInteger('score')->nullable();
                $t->string('recommended_action', 50)->nullable();
                $t->text('note')->nullable();
                $t->timestamp('deaccession_started_at')->nullable();
                $t->unique(['review_id', 'object_id']);
            });
        }

        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $values]) {
            foreach ($values as $i => [$code, $label]) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'spectrum',
                    'code' => $code, 'label' => $label, 'sort_order' => ($i + 1) * 10, 'is_default' => $i === 0 ? 1 : 0, 'is_active' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
