<?php

/**
 * heratio#1857 - depth pop-out for photographs.
 *
 * ahg_depth_map   one depth map per master image: where it came from (the AI
 *                 gateway or a staff upload), the model, version and licence
 *                 that made it, the inference receipt, the file (a derivative
 *                 next to the image's reference copy and thumbnail) and the
 *                 archivist's review (pending, accepted or switched off).
 *
 * Statuses, sources and review states come from the Dropdown Manager
 * (depth_map_status, depth_map_source, depth_review_status). Columns are
 * VARCHAR, never ENUM; indexed VARCHARs stay at or under 191 characters. The
 * feature and its AI generation are off by default (ahg_settings, group
 * "depth"). Idempotent: safe to run twice.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMIES = [
        'depth_map_status' => ['Depth Map Status', [
            'queued' => ['Queued', '#6c757d'],
            'processing' => ['Processing', '#0d6efd'],
            'ready' => ['Ready', '#198754'],
            'failed' => ['Failed', '#dc3545'],
            'skipped' => ['Skipped', '#adb5bd'],
        ]],
        'depth_map_source' => ['Depth Map Source', [
            'gateway' => ['AI gateway', '#6f42c1'],
            'manual' => ['Uploaded by staff', '#10373E'],
        ]],
        'depth_review_status' => ['Depth Effect Review', [
            'pending' => ['Waiting for review', '#ffc107'],
            'accepted' => ['Accepted - shown', '#198754'],
            'disabled' => ['Switched off', '#dc3545'],
        ]],
    ];

    private const SETTINGS = [
        'depth_enabled' => ['0', 'boolean', 'Show the Depth view on record pages for images with an accepted depth map (heratio#1857). Off by default.'],
        'depth_ai_enabled' => ['0', 'boolean', 'Make depth maps through the AHG AI gateway (06:00-18:00 SAST only). Off by default; staff can still upload depth maps by hand.'],
        'depth_gateway_path' => ['/ai/v1/vision/depth', 'string', 'Path of the depth-estimation route on the AI gateway host.'],
        'depth_model' => ['depth-anything-v2-small', 'string', 'Depth model asked for. Its licence must allow commercial use.'],
        'depth_allowed_licences' => ['apache-2.0,mit,bsd-2-clause,bsd-3-clause', 'string', 'Licences (SPDX ids, comma separated) a depth model may carry. A map from a model under any other licence is refused.'],
        'depth_require_review' => ['1', 'boolean', 'A depth map made by AI is shown only after an archivist accepts it.'],
        'depth_text_threshold' => ['200', 'integer', 'Images whose recognised text is longer than this many characters count as text-heavy and are excluded.'],
        'depth_exclude_terms' => ['Document,Text,Textual record,Map,Cartographic material,Manuscript,Letter,Newspaper,Book,Page,Architectural drawing,Plan', 'string', 'Level of description or genre names that exclude a record by default (comma separated).'],
        'depth_strength' => ['40', 'integer', 'How far the picture moves in the Depth view, 5 to 100.'],
        'depth_batch_limit' => ['200', 'integer', 'Most depth maps made in one scheduled run.'],
        'depth_max_upload_kb' => ['10240', 'integer', 'Largest depth map file staff may upload, in kilobytes.'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_depth_map')) {
            Schema::create('ahg_depth_map', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('digital_object_id')->unique();
                $t->unsignedInteger('object_id')->index();
                $t->string('status', 30)->default('queued')->index();
                $t->string('source', 30)->nullable();
                $t->string('review_status', 30)->default('pending')->index();
                $t->boolean('include_override')->default(false);
                $t->string('rel_path', 1024)->nullable();
                $t->unsignedInteger('width')->nullable();
                $t->unsignedInteger('height')->nullable();
                $t->unsignedBigInteger('byte_size')->nullable();
                $t->string('checksum', 64)->nullable();
                $t->string('model', 191)->nullable();
                $t->string('model_version', 100)->nullable();
                $t->string('model_licence', 100)->nullable();
                $t->unsignedBigInteger('receipt_seq')->nullable();
                $t->string('output_hash', 64)->nullable();
                $t->string('batch_ref', 64)->nullable()->index();
                $t->string('error', 1000)->nullable();
                $t->unsignedInteger('attempts')->default(0);
                $t->unsignedInteger('requested_by')->nullable();
                $t->unsignedInteger('reviewed_by')->nullable();
                $t->dateTime('reviewed_at')->nullable();
                $t->dateTime('generated_at')->nullable();
                $t->timestamps();
            });
        }
        $this->seedDropdowns();
        $this->seedSettings();
    }

    private function seedDropdowns(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as $taxonomy => [$taxonomyLabel, $values]) {
            $order = 10;
            foreach ($values as $code => [$label, $colour]) {
                if (! DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists()) {
                    DB::table('ahg_dropdown')->insertOrIgnore([
                        'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'media',
                        'code' => $code, 'label' => $label, 'color' => $colour, 'sort_order' => $order,
                        'is_active' => 1, 'created_at' => now(),
                    ]);
                }
                $order += 10;
            }
        }
    }

    private function seedSettings(): void
    {
        if (! Schema::hasTable('ahg_settings')) {
            return;
        }
        foreach (self::SETTINGS as $key => [$value, $type, $description]) {
            if (! DB::table('ahg_settings')->where('setting_key', $key)->exists()) {
                DB::table('ahg_settings')->insertOrIgnore([
                    'setting_key' => $key, 'setting_value' => $value, 'setting_type' => $type,
                    'setting_group' => 'depth', 'description' => $description, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_depth_map');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', array_keys(self::TAXONOMIES))->delete();
        }
        if (Schema::hasTable('ahg_settings')) {
            DB::table('ahg_settings')->whereIn('setting_key', array_keys(self::SETTINGS))->delete();
        }
    }
};
