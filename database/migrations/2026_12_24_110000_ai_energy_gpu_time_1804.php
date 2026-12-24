<?php

/**
 * heratio#1804 - energy estimate per AI call.
 *
 * ahg_ai_call_cost gets the GPU node and GPU time the gateway reports for a
 * call (null while the gateway does not report them), and a small table holds
 * the watts figure an operator sets per model. With no figure for a model its
 * calls are shown as "not estimated", never with an assumed number.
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
        if (Schema::hasTable('ahg_ai_call_cost')) {
            Schema::table('ahg_ai_call_cost', function (Blueprint $t) {
                if (! Schema::hasColumn('ahg_ai_call_cost', 'gpu_node')) {
                    $t->string('gpu_node', 100)->nullable()->after('duration_ms');
                }
                if (! Schema::hasColumn('ahg_ai_call_cost', 'gpu_ms')) {
                    $t->unsignedInteger('gpu_ms')->nullable()->after('gpu_node');
                }
            });
        }
        if (! Schema::hasTable('ahg_ai_energy_watts')) {
            Schema::create('ahg_ai_energy_watts', function (Blueprint $t) {
                $t->increments('id');
                $t->string('model_id', 128)->unique();
                $t->decimal('watts', 7, 1);
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_ai_energy_watts');
        if (Schema::hasTable('ahg_ai_call_cost')) {
            Schema::table('ahg_ai_call_cost', function (Blueprint $t) {
                foreach (['gpu_ms', 'gpu_node'] as $c) {
                    if (Schema::hasColumn('ahg_ai_call_cost', $c)) {
                        $t->dropColumn($c);
                    }
                }
            });
        }
    }
};
