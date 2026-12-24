<?php

/**
 * heratio#1789 - import external OCFL 1.1 objects (for example from FileSquid).
 *
 * ahg_ocfl_import       one imported OCFL object: its id, head, digest algorithm,
 *                       every version's created/message/user, the record it
 *                       became and the Dublin Core sidecar (mapped and unmapped terms)
 * ahg_ocfl_import_file  one row per file in every version (logical path, digest,
 *                       content path), so the version history survives the import
 *
 * File roles come from the Dropdown Manager (ocfl_import_file_role); the column
 * is VARCHAR, never ENUM.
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
        if (! Schema::hasTable('ahg_ocfl_import')) {
            Schema::create('ahg_ocfl_import', function (Blueprint $t) {
                $t->increments('id');
                $t->string('ocfl_object_id', 512);
                $t->char('ocfl_object_hash', 64)->unique();   // sha256 of the object id: one import per object
                $t->string('source_path', 2048);
                $t->string('digest_algorithm', 16);
                $t->string('head_version', 16);
                $t->unsignedInteger('version_count');
                $t->string('inventory_digest', 128);
                $t->json('versions');                         // vN => created, message, user
                $t->json('metadata')->nullable();             // sidecar path => mapped, unmapped, body
                $t->unsignedInteger('information_object_id');
                $t->unsignedInteger('accession_id')->nullable();
                $t->unsignedInteger('provenance_documents')->default(0);
                $t->unsignedInteger('imported_by')->nullable();
                $t->timestamps();
                $t->index('information_object_id');
            });
        }

        if (! Schema::hasTable('ahg_ocfl_import_file')) {
            Schema::create('ahg_ocfl_import_file', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('import_id');
                $t->string('version', 16);
                $t->string('logical_path', 2048);
                $t->string('content_path', 2048)->nullable();
                $t->string('digest', 128);
                $t->string('role', 30);
                $t->boolean('is_head')->default(false);
                $t->unsignedInteger('information_object_id')->nullable();
                $t->unsignedInteger('digital_object_id')->nullable();
                $t->index('import_id');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $i = 10;
            foreach ([
                'content' => ['Content file', '#0d6efd', 'file'],
                'metadata' => ['Metadata sidecar', '#6f42c1', 'tags'],
                'provenance' => ['Provenance history', '#20c997', 'history'],
                'other' => ['Other file', '#6c757d', 'file-alt'],
            ] as $code => [$label, $color, $icon]) {
                $rows[] = ['taxonomy' => 'ocfl_import_file_role', 'taxonomy_label' => 'OCFL Import File Role', 'taxonomy_section' => 'ingest',
                    'code' => $code, 'label' => $label, 'color' => $color, 'icon' => $icon, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
            foreach ($rows as $row) {
                if (! DB::table('ahg_dropdown')->where('taxonomy', $row['taxonomy'])->where('code', $row['code'])->exists()) {
                    DB::table('ahg_dropdown')->insert($row);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_ocfl_import_file');
        Schema::dropIfExists('ahg_ocfl_import');
        DB::table('ahg_dropdown')->where('taxonomy', 'ocfl_import_file_role')->delete();
    }
};
