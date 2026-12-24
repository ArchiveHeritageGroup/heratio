<?php

/**
 * heratio#1834: copies of a master file issued for release - redacted or
 * watermarked - each recording the version of the master it was made from.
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
        if (! Schema::hasTable('ahg_document_copy')) {
            Schema::create('ahg_document_copy', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('master_do_id')->index();
                $t->string('source_version', 20);
                $t->string('kind', 30); // ahg_dropdown taxonomy document_copy_kind
                $t->string('path', 1024);
                $t->string('checksum', 64);
                $t->unsignedBigInteger('byte_size')->default(0);
                $t->string('recipient', 255)->nullable();
                $t->text('purpose')->nullable();
                $t->string('watermark_text', 255)->nullable();
                $t->text('reason')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }
        if (Schema::hasTable('ahg_dropdown')) {
            $sort = 10;
            foreach (['redacted' => 'Redacted copy', 'watermarked' => 'Watermarked copy'] as $code => $label) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => 'document_copy_kind',
                    'taxonomy_label' => 'Document copy kind',
                    'code' => $code,
                    'label' => $label,
                    'sort_order' => $sort,
                    'is_active' => 1,
                    'created_at' => now(),
                ]);
                $sort += 10;
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_document_copy');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', 'document_copy_kind')->delete();
        }
    }
};
