<?php

/**
 * heratio#1832 - multi-language NER groundwork.
 *
 * - The language each NER run assumed, and how (ahg_ner_extraction, ahg_ai_inference).
 * - A language on gazetteer entries (NULL = every language).
 * - ahg_ner_evaluation: measured quality per language from ahg:ner-evaluate.
 * - Dropdown taxonomy ner_language_source.
 * - A handful of place names in isiZulu, Sesotho and Afrikaans forms. The real
 *   lists need a reader of each language; these are only names whose local
 *   form is well established.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEED = [
        // label, language, definition
        ['eThekwini', 'zu', 'isiZulu name for Durban and its metropolitan area.'],
        ['eGoli', 'zu', 'isiZulu name for Johannesburg.'],
        ['iNingizimu Afrika', 'zu', 'isiZulu name for South Africa.'],
        ['Afrika Borwa', 'st', 'Sesotho name for South Africa.'],
        ['Kaapstad', 'af', 'Afrikaans name for Cape Town.'],
        ['Suid-Afrika', 'af', 'Afrikaans name for South Africa.'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('ahg_ner_extraction') && ! Schema::hasColumn('ahg_ner_extraction', 'language')) {
            Schema::table('ahg_ner_extraction', function (Blueprint $t) {
                $t->string('language', 12)->nullable();
                $t->string('language_source', 20)->nullable();
                $t->decimal('language_confidence', 5, 4)->nullable();
                $t->string('language_original', 12)->nullable();
                $t->unsignedInteger('language_corrected_by')->nullable();
                $t->dateTime('language_corrected_at')->nullable();
            });
        }
        if (Schema::hasTable('ahg_ai_inference') && ! Schema::hasColumn('ahg_ai_inference', 'language')) {
            Schema::table('ahg_ai_inference', function (Blueprint $t) {
                $t->string('language', 12)->nullable();
                $t->string('language_source', 20)->nullable();
                $t->decimal('language_confidence', 5, 4)->nullable();
            });
        }
        if (Schema::hasTable('ahg_ner_custom_entity') && ! Schema::hasColumn('ahg_ner_custom_entity', 'language')) {
            Schema::table('ahg_ner_custom_entity', function (Blueprint $t) {
                $t->string('language', 12)->nullable()->index();
            });
        }
        if (! Schema::hasTable('ahg_ner_evaluation')) {
            Schema::create('ahg_ner_evaluation', function (Blueprint $t) {
                $t->increments('id');
                $t->string('language', 12)->index();
                $t->string('model_name', 100);
                $t->string('model_version', 50)->nullable();
                $t->string('file_name', 255);
                $t->char('file_sha256', 64);
                $t->unsignedInteger('sample_size');
                $t->unsignedInteger('gold_entities');
                $t->decimal('micro_precision', 6, 4)->nullable();
                $t->decimal('micro_recall', 6, 4)->nullable();
                $t->decimal('micro_f1', 6, 4)->nullable();
                $t->json('per_type');
                $t->unsignedInteger('run_by')->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $i = 10;
            foreach ([
                'given' => ['Given by the caller', '#0d6efd', 'hand-point-right'],
                'digital_object' => ['Digital object language', '#0dcaf0', 'file'],
                'record' => ['Record language of material', '#20c997', 'book'],
                'detected' => ['Detected from the text', '#ffc107', 'search'],
                'unknown' => ['Could not tell', '#6c757d', 'question'],
                'corrected' => ['Corrected by a reviewer', '#198754', 'user-check'],
            ] as $code => [$label, $color, $icon]) {
                $rows[] = ['taxonomy' => 'ner_language_source', 'taxonomy_label' => 'NER Language Source', 'taxonomy_section' => 'ai',
                    'code' => $code, 'label' => $label, 'color' => $color, 'icon' => $icon, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }

        if (Schema::hasTable('ahg_ner_custom_entity')) {
            foreach (self::SEED as [$label, $lang, $definition]) {
                if (! DB::table('ahg_ner_custom_entity')->where('label', $label)->where('language', $lang)->exists()) {
                    DB::table('ahg_ner_custom_entity')->insert([
                        'entity_type' => 'place', 'label' => $label, 'language' => $lang, 'definition' => $definition,
                        'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_ner_evaluation');
        if (Schema::hasTable('ahg_ner_custom_entity') && Schema::hasColumn('ahg_ner_custom_entity', 'language')) {
            foreach (self::SEED as [$label, $lang]) {
                DB::table('ahg_ner_custom_entity')->where('label', $label)->where('language', $lang)->delete();
            }
            Schema::table('ahg_ner_custom_entity', fn (Blueprint $t) => $t->dropColumn('language'));
        }
        foreach (['ahg_ai_inference' => ['language', 'language_source', 'language_confidence'],
            'ahg_ner_extraction' => ['language', 'language_source', 'language_confidence', 'language_original', 'language_corrected_by', 'language_corrected_at']] as $table => $cols) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'language')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($cols));
            }
        }
        DB::table('ahg_dropdown')->where('taxonomy', 'ner_language_source')->delete();
    }
};
