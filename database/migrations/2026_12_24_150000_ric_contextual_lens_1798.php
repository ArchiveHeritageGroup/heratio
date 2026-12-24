<?php

/**
 * heratio#1798 - CDKR contextual lenses (twin of the RelaRiC lens).
 *
 * ric_lens           a lens: its title, its owner and its current revision
 * ric_lens_revision  numbered revisions; the definition (CDKR exchange form,
 *                    schemaVersion 1) is kept as JSON and never changed
 * ric_lens_run       one run of one revision under one reader's rights, and
 *                    the result it kept, under its own identifier (uuid)
 *
 * Enumerated values (direction, assertion kinds, review statuses, presets,
 * run status) come from the Dropdown Manager; the columns are VARCHAR, never
 * ENUM. Nothing here touches a description table.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMIES = ['ric_lens_direction', 'ric_lens_assertion_kind', 'ric_lens_review_status', 'ric_lens_preset', 'ric_lens_run_status'];

    public function up(): void
    {
        if (! Schema::hasTable('ric_lens')) {
            Schema::create('ric_lens', function (Blueprint $t) {
                $t->increments('id');
                $t->string('title', 500);
                $t->text('purpose')->nullable();
                $t->string('preset', 30)->nullable();
                $t->unsignedInteger('current_revision')->default(1);
                $t->unsignedInteger('created_by')->nullable()->index();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('ric_lens_revision')) {
            Schema::create('ric_lens_revision', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('lens_id');
                $t->unsignedInteger('number');
                $t->json('definition');
                $t->unsignedInteger('created_by')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['lens_id', 'number']);
            });
        }

        if (! Schema::hasTable('ric_lens_run')) {
            Schema::create('ric_lens_run', function (Blueprint $t) {
                $t->increments('id');
                $t->char('uuid', 36)->unique();
                $t->unsignedInteger('lens_id')->index();
                $t->unsignedInteger('revision_id');
                $t->unsignedInteger('revision_number');
                // Whose read rights it ran under; null for a visitor's.
                $t->unsignedInteger('user_id')->nullable()->index();
                $t->string('status', 20);
                $t->string('stopped', 20)->nullable();
                $t->json('limits');
                // Object ids and relations only; names are looked up, and checked, each time it is shown.
                $t->json('result');
                $t->char('sha256', 64);
                $t->unsignedInteger('node_count')->default(0);
                $t->unsignedInteger('edge_count')->default(0);
                $t->dateTime('started_at')->nullable();
                $t->dateTime('finished_at')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $add = function (string $tax, string $label, array $codes) use (&$rows) {
                $i = 10;
                foreach ($codes as $code => $name) {
                    $rows[] = ['taxonomy' => $tax, 'taxonomy_label' => $label, 'taxonomy_section' => 'ric', 'code' => $code,
                        'label' => $name, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                    $i += 10;
                }
            };
            $add('ric_lens_direction', 'Lens Direction', ['out' => 'As it reads', 'in' => 'The other way', 'both' => 'Either way']);
            $add('ric_lens_assertion_kind', 'Lens Assertion Kind', ['documented' => 'Documented', 'inferred' => 'Inferred', 'unknown' => 'Unknown']);
            $add('ric_lens_review_status', 'Lens Review Status', ['accepted' => 'Accepted', 'disputed' => 'Disputed', 'unreviewed' => 'Not yet reviewed', 'rejected' => 'Rejected']);
            $add('ric_lens_preset', 'Lens Preset', ['governance' => 'Institution governance', 'relations' => 'Person or family relations', 'arrangement' => 'Arrangement']);
            $add('ric_lens_run_status', 'Lens Run Status', ['complete' => 'Complete', 'partial' => 'Partial']);
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ric_lens_run');
        Schema::dropIfExists('ric_lens_revision');
        Schema::dropIfExists('ric_lens');
        DB::table('ahg_dropdown')->whereIn('taxonomy', self::TAXONOMIES)->delete();
    }
};
