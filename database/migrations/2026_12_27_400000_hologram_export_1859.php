<?php

/**
 * heratio#1859 - hologram export of 3D models.
 *
 * object_3d_hologram_export  one requested export of a 3D model: Pepper's ghost
 *                            video, four-sided pyramid video, LED fan video or
 *                            light-field quilt image. Holds the options, the
 *                            status of the queued render, the output file
 *                            (under Heratio's own storage path) and the credit
 *                            line it carries.
 *
 * Export types, statuses, lighting presets, resolutions and quilt presets come
 * from the Dropdown Manager (quilt and resolution parameters live in the
 * dropdown metadata, so an institution can add its own display). Columns are
 * VARCHAR, never ENUM; indexed VARCHARs stay at or under 191 characters. The
 * size and time limits are ahg_settings rows. Idempotent: safe to run twice.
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
        'hologram_export_type' => ['Hologram Export Type', [
            'peppers_ghost' => ["Pepper's ghost video (single view, 16:9)", ['kind' => 'video']],
            'pyramid' => ['Four-sided pyramid video (four views)', ['kind' => 'video']],
            'led_fan' => ['LED fan video (square)', ['kind' => 'video']],
            'quilt_image' => ['Light-field quilt image', ['kind' => 'image']],
        ]],
        'hologram_export_status' => ['Hologram Export Status', [
            'queued' => ['Queued', []],
            'rendering' => ['Rendering', []],
            'done' => ['Ready', []],
            'failed' => ['Failed', []],
        ]],
        'hologram_lighting' => ['Hologram Lighting Preset', [
            'studio' => ['Studio (key, fill and rim light)', []],
            'soft' => ['Soft (even, low contrast)', []],
            'dramatic' => ['Dramatic (strong rim light)', []],
        ]],
        'hologram_resolution' => ['Hologram Video Resolution', [
            '512' => ['512 x 512 (fan) or 910 x 512', ['size' => 512]],
            '720' => ['720 x 720 (fan) or 1280 x 720', ['size' => 720]],
            '1024' => ['1024 x 1024 (fan) or 1820 x 1024', ['size' => 1024]],
            '1080' => ['1080 x 1080 (fan) or 1920 x 1080', ['size' => 1080]],
        ]],
        // Quilt layouts. Check the quilt settings your display's maker publishes
        // and add a row here (Dropdown Manager) for any display not listed.
        'hologram_quilt_preset' => ['Light-field Quilt Preset', [
            'portrait' => ['Portrait display, 8 x 6 views, 3360 x 3360', ['cols' => 8, 'rows' => 6, 'width' => 3360, 'height' => 3360, 'aspect' => 0.75, 'view_cone' => 40]],
            'portrait_preview' => ['Portrait display, 8 x 6 views, 1680 x 1680 (quick preview)', ['cols' => 8, 'rows' => 6, 'width' => 1680, 'height' => 1680, 'aspect' => 0.75, 'view_cone' => 40]],
            'landscape_16' => ['16-inch landscape display, 7 x 7 views, 4096 x 4096', ['cols' => 7, 'rows' => 7, 'width' => 4096, 'height' => 4096, 'aspect' => 1.7778, 'view_cone' => 40]],
        ]],
    ];

    private const SETTINGS = [
        'hologram_export_enabled' => ['1', 'boolean', 'Offer hologram exports (Pepper\'s ghost, pyramid, LED fan, light-field quilt) on records with a 3D model.'],
        'hologram_max_resolution' => ['1080', 'integer', 'Largest hologram video height in pixels. Renders run on the CPU; larger sizes take much longer.'],
        'hologram_max_duration' => ['60', 'integer', 'Longest hologram video in seconds.'],
        'hologram_max_seconds_per_turn' => ['20', 'integer', 'Slowest turntable speed: most seconds for one full turn of the model (this sets how many frames are rendered).'],
        'hologram_render_samples' => ['24', 'integer', 'Render samples per pixel for hologram exports (CPU). Lower is faster and noisier.'],
        'hologram_render_threads' => ['4', 'integer', 'CPU threads one hologram render may use.'],
        'hologram_max_active_per_user' => ['2', 'integer', 'How many hologram exports one user may have queued or rendering at once.'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('object_3d_hologram_export')) {
            Schema::create('object_3d_hologram_export', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('model_id')->index();
                $t->unsignedInteger('object_id')->index();
                $t->unsignedInteger('user_id')->nullable()->index();
                $t->string('export_type', 50)->index()->comment('dropdown hologram_export_type');
                $t->string('status', 30)->default('queued')->index()->comment('dropdown hologram_export_status');
                $t->text('options_json')->nullable();
                $t->string('output_path', 500)->nullable();
                $t->string('mime_type', 100)->nullable();
                $t->unsignedBigInteger('output_size')->nullable();
                $t->text('properties_json')->nullable()->comment('file facts from ffprobe; not checked on display hardware');
                $t->string('credit_line', 500)->nullable();
                $t->text('error_message')->nullable();
                $t->dateTime('started_at')->nullable();
                $t->dateTime('finished_at')->nullable();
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
            foreach ($values as $code => [$label, $meta]) {
                if (! DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', (string) $code)->exists()) {
                    DB::table('ahg_dropdown')->insertOrIgnore([
                        'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'digital_media',
                        'code' => (string) $code, 'label' => $label, 'sort_order' => $order,
                        'is_default' => $order === 10 ? 1 : 0, 'is_active' => 1,
                        'metadata' => $meta ? json_encode($meta) : null, 'created_at' => now(),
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
                    'setting_group' => 'hologram', 'description' => $description, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('object_3d_hologram_export');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', array_keys(self::TAXONOMIES))->delete();
        }
        if (Schema::hasTable('ahg_settings')) {
            DB::table('ahg_settings')->whereIn('setting_key', array_keys(self::SETTINGS))->delete();
        }
    }
};
