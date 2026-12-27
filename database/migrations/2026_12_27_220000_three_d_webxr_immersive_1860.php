<?php

/**
 * heratio#1860 - immersive headset mode (WebXR) for 3D models and Gaussian splats.
 *
 *   viewer_3d_settings   on/off, enlarge factor, and when a lighter level-of-
 *                        detail copy is used in the headset (vertex threshold,
 *                        simplification ratio for ahg:3d-xr-lod)
 *
 * True scale reads the dimensions already recorded on object_3d_model
 * (real_width / real_height / real_depth, heratio#1178) or the object's
 * measurements, so no new columns are needed. Level-of-detail copies are
 * files, not rows. Idempotent; never overwrites a changed value.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Support\SeedsPresentation;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SeedsPresentation::settings(PresentationSettings::seedsFor('xr'));
    }

    public function down(): void
    {
        SeedsPresentation::forgetSettings(array_keys(PresentationSettings::seedsFor('xr')));
    }
};
