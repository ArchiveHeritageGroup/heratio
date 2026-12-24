<?php

/**
 * heratio#1834 Document management:
 *   ahg_derivative_lineage       which master version each derivative or issued copy came from
 *   ahg_document_state           the current workflow state of a document (one row per master)
 *   ahg_document_state_history   every state change, who, when and why
 *   ahg_dropdown document_state  draft, in review, approved, released (VARCHAR codes, never ENUM)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_derivative_lineage')) {
            Schema::create('ahg_derivative_lineage', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('derivative_do_id')->nullable();
                $t->unsignedInteger('master_do_id');
                $t->string('source_version', 20);
                $t->string('kind', 30);
                $t->dateTime('generated_at');
                $t->unsignedInteger('generated_by')->nullable();
                $t->index(['master_do_id', 'id']);
                $t->index('derivative_do_id');
            });
        }
        if (! Schema::hasTable('ahg_document_state')) {
            Schema::create('ahg_document_state', function (Blueprint $t) {
                $t->unsignedInteger('digital_object_id')->primary();
                $t->string('state', 30);
                $t->unsignedInteger('changed_by')->nullable();
                $t->dateTime('changed_at');
            });
        }
        if (! Schema::hasTable('ahg_document_state_history')) {
            Schema::create('ahg_document_state_history', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('digital_object_id');
                $t->string('from_state', 30)->nullable();
                $t->string('to_state', 30);
                $t->string('note', 1000)->nullable();
                $t->unsignedInteger('changed_by')->nullable();
                $t->dateTime('changed_at');
                $t->index(['digital_object_id', 'id']);
            });
        }
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $values = [['draft', 'Draft', true], ['in_review', 'In review', false], ['approved', 'Approved', false], ['released', 'Released', false]];
        foreach ($values as $i => [$code, $label, $default]) {
            if (DB::table('ahg_dropdown')->where('taxonomy', 'document_state')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('ahg_dropdown')->insert([
                'taxonomy' => 'document_state',
                'taxonomy_label' => 'Document State',
                'taxonomy_section' => 'media',
                'code' => $code,
                'label' => $label,
                'sort_order' => ($i + 1) * 10,
                'is_default' => $default ? 1 : 0,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_document_state_history');
        Schema::dropIfExists('ahg_document_state');
        Schema::dropIfExists('ahg_derivative_lineage');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', 'document_state')->delete();
        }
    }
};
