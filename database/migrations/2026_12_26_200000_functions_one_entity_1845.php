<?php

/**
 * heratio#1845 - functions as one entity: file plan class, ISDF function and
 * RiC Activity type.
 *
 * rm_record_fileplan_node   says which file plan class a record sits under
 *                           (until now it was only guessed from a shared
 *                           disposal class or the record identifier). Filled
 *                           from the classification log for records already
 *                           classified by a rule.
 * rm_function_mapping_log   the mapping step: each file plan class linked to
 *                           an existing function, or a function made from it,
 *                           with who did it and when. Nothing is deleted.
 *
 * The function itself is function_object, linked from rm_fileplan_node by
 * function_object_id (which existed but was never read).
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
        if (! Schema::hasTable('rm_record_fileplan_node')) {
            Schema::create('rm_record_fileplan_node', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('information_object_id')->unique();
                $t->unsignedBigInteger('fileplan_node_id')->index();
                $t->string('source', 20)->default('manual');
                $t->unsignedInteger('assigned_by')->nullable();
                $t->dateTime('assigned_at')->nullable();
            });

            if (Schema::hasTable('rm_classification_log')) {
                // The latest rule classification per record.
                $latest = DB::table('rm_classification_log')
                    ->whereNotNull('fileplan_node_id')
                    ->groupBy('information_object_id')
                    ->selectRaw('information_object_id, MAX(id) as id');
                $rows = DB::table('rm_classification_log as l')
                    ->joinSub($latest, 'x', 'x.id', '=', 'l.id')
                    ->get(['l.information_object_id', 'l.fileplan_node_id']);
                foreach ($rows as $r) {
                    DB::table('rm_record_fileplan_node')->insertOrIgnore([
                        'information_object_id' => $r->information_object_id, 'fileplan_node_id' => $r->fileplan_node_id,
                        'source' => 'rule', 'assigned_at' => now(),
                    ]);
                }
            }
        }

        if (! Schema::hasTable('rm_function_mapping_log')) {
            Schema::create('rm_function_mapping_log', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedBigInteger('fileplan_node_id')->index();
                $t->integer('function_object_id')->nullable();
                $t->integer('previous_function_object_id')->nullable();
                $t->string('action', 20);
                $t->unsignedInteger('user_id')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rm_function_mapping_log');
        Schema::dropIfExists('rm_record_fileplan_node');
    }
};
