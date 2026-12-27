<?php

/**
 * heratio#1858 - 3D kiosk window mode (head-tracked view).
 *
 *   object_3d_kiosk        one kiosk screen: calibration (screen size, viewing
 *                          distance, camera field of view), idle attract loop
 *                          and presence time-out
 *   object_3d_kiosk_item   its playlist: 3D models and Gaussian splats, by
 *                          digital object, in order
 *   model_3d_kiosk_attract dropdown: what the idle attract loop does
 *   viewer_3d_settings     defaults for the single-object window view
 *
 * No face data is ever stored: there is deliberately no table for it.
 * VARCHAR, never ENUM; indexed strings max 191. Idempotent.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Support\SeedsPresentation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('object_3d_kiosk')) {
            Schema::create('object_3d_kiosk', function (Blueprint $t) {
                $t->increments('id');
                $t->string('name', 191);
                $t->string('slug', 191)->unique();
                $t->decimal('screen_width_cm', 7, 1)->default(60);
                $t->decimal('screen_height_cm', 7, 1)->default(34);
                $t->decimal('viewing_distance_cm', 7, 1)->default(70);
                $t->decimal('camera_fov_deg', 5, 1)->default(60);
                $t->string('attract_mode', 32)->default('cycle');
                $t->unsignedInteger('item_seconds')->default(20);
                $t->unsignedInteger('presence_timeout_s')->default(10);
                $t->boolean('is_active')->default(true)->index();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('object_3d_kiosk_item')) {
            Schema::create('object_3d_kiosk_item', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('kiosk_id')->index();
                $t->unsignedInteger('digital_object_id')->index();
                $t->unsignedInteger('sort_order')->default(0);
                $t->unique(['kiosk_id', 'digital_object_id']);
            });
        }
        SeedsPresentation::dropdown('model_3d_kiosk_attract', '3D Kiosk Attract Loop', [
            'cycle' => 'Turn each object, then move to the next',
            'turntable' => 'Keep turning the current object',
        ]);
        SeedsPresentation::settings(PresentationSettings::seedsFor('kiosk'));
    }

    public function down(): void
    {
        Schema::dropIfExists('object_3d_kiosk_item');
        Schema::dropIfExists('object_3d_kiosk');
        SeedsPresentation::forgetDropdowns(['model_3d_kiosk_attract']);
        SeedsPresentation::forgetSettings(array_keys(PresentationSettings::seedsFor('kiosk')));
    }
};
