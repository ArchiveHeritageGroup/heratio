<?php

/**
 * heratio#1856 - 3D floating presentation, scroll-in and View in your room by QR code.
 *
 *   object_3d_model.presentation_mode   per-model choice (NULL = the site default)
 *   model_3d_presentation_mode          dropdown: standard, float, scroll_in
 *   model_3d_scroll_behaviour           dropdown: how scroll-in moves the object
 *   viewer_3d_settings                  float height, speed, rotation, shadow,
 *                                       scroll behaviour, QR code on desktop
 *
 * VARCHAR, never ENUM. Idempotent: every change is guarded, and seeding never
 * overwrites a value an administrator has already changed.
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
        if (Schema::hasTable('object_3d_model') && ! Schema::hasColumn('object_3d_model', 'presentation_mode')) {
            Schema::table('object_3d_model', function (Blueprint $t) {
                $t->string('presentation_mode', 32)->nullable();
            });
        }
        SeedsPresentation::dropdown('model_3d_presentation_mode', '3D Presentation Mode', [
            'standard' => 'Standard viewer',
            'float' => 'Floating above the page',
            'scroll_in' => 'Scroll-in (comes forward as the reader scrolls)',
        ]);
        SeedsPresentation::dropdown('model_3d_scroll_behaviour', '3D Scroll-in Behaviour', [
            'scale_forward' => 'Grow and come forward',
            'rise_forward' => 'Rise from below and come forward',
        ]);
        SeedsPresentation::settings(PresentationSettings::seedsFor('float'));
    }

    public function down(): void
    {
        if (Schema::hasTable('object_3d_model') && Schema::hasColumn('object_3d_model', 'presentation_mode')) {
            Schema::table('object_3d_model', function (Blueprint $t) {
                $t->dropColumn('presentation_mode');
            });
        }
        SeedsPresentation::forgetDropdowns(['model_3d_presentation_mode', 'model_3d_scroll_behaviour']);
        SeedsPresentation::forgetSettings(array_keys(PresentationSettings::seedsFor('float')));
    }
};
