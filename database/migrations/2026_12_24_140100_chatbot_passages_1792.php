<?php

/**
 * heratio#1792 - cited answers from passages, not whole records.
 *
 * ahg_chatbot_passage  one row per passage of a record's file text (OCR,
 *                      transcripts, reviewed transcripts, extracted text), with
 *                      the record, the file and the page it came from. The row
 *                      id is the Qdrant point id in the passage collection.
 *
 * The knobs live in ahg_settings (group ai_chatbot), never hardcoded.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_chatbot_passage')) {
            Schema::create('ahg_chatbot_passage', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('object_id');             // information_object id
                $t->unsignedInteger('digital_object_id')->nullable();
                $t->unsignedInteger('page_number')->nullable(); // null = no pages (audio/video transcript)
                $t->unsignedInteger('passage_no')->default(1);  // order within the page
                $t->string('source', 40);                      // ocr | transcript | reviewed_transcript | extracted_text
                $t->mediumText('text');
                $t->dateTime('embedded_at')->nullable();       // null = not yet in Qdrant
                $t->dateTime('created_at')->nullable();
                $t->index('object_id');
                $t->index('digital_object_id');
            });
        }

        if (Schema::hasTable('ahg_settings')) {
            $rows = [
                ['chatbot_passages_enabled', '1', 'boolean', 'Answer collection questions from passages of OCR and transcript text, citing record and page (heratio#1792). 0 = record-level answers only.'],
                ['chatbot_passage_count', '8', 'integer', 'How many passages are given to the model per question.'],
                ['chatbot_passage_words', '300', 'integer', 'Passage length in words when text is split.'],
                ['chatbot_passage_overlap', '50', 'integer', 'Words repeated between neighbouring passages, so a sentence is not lost at a cut.'],
                ['chatbot_passage_collection', 'heratio_passages', 'string', 'Qdrant collection that holds the passage vectors.'],
            ];
            foreach ($rows as [$key, $value, $type, $description]) {
                DB::table('ahg_settings')->insertOrIgnore([
                    'setting_key' => $key, 'setting_value' => $value, 'setting_type' => $type,
                    'setting_group' => 'ai_chatbot', 'description' => $description,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_chatbot_passage');
        if (Schema::hasTable('ahg_settings')) {
            DB::table('ahg_settings')->whereIn('setting_key', [
                'chatbot_passages_enabled', 'chatbot_passage_count', 'chatbot_passage_words',
                'chatbot_passage_overlap', 'chatbot_passage_collection',
            ])->delete();
        }
    }
};
