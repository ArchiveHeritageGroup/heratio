<?php

/**
 * heratio#1853 - listen to descriptions and transcriptions.
 *
 * ahg_tts_voice  one row per language (culture code, e.g. "tn", "zu", "af")
 *                naming the AI gateway voice that reads text in that
 *                language. A language with no active row has no voice: the
 *                player says so instead of reading the text in the wrong
 *                voice. Administrators keep the rows at /admin/ai/listen/voices.
 *
 * Idempotent: safe to run again.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_tts_voice')) {
            return;
        }
        Schema::create('ahg_tts_voice', function (Blueprint $t) {
            $t->increments('id');
            $t->string('culture', 16)->unique();
            $t->string('voice', 191);
            $t->string('note', 255)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_tts_voice');
    }
};
