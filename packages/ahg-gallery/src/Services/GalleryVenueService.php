<?php

/**
 * GalleryVenueService - gallery venues.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgGallery\Services;

use AhgCore\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GalleryVenueService
{
    /** gallery_venue columns the venue form writes. */
    public const VENUE_FIELDS = ['name', 'venue_type', 'description', 'address', 'total_area_sqm', 'max_capacity',
        'climate_controlled', 'security_level', 'contact_name', 'contact_email', 'contact_phone', 'is_active'];

    /**
     * Create a gallery venue. venue_type is only written where the column
     * exists (migration 2026_12_07_220000 adds it).
     */
    public function create(array $data): int
    {
        $row = array_intersect_key($data, array_flip(self::VENUE_FIELDS));
        if (! Schema::hasColumn('gallery_venue', 'venue_type')) {
            unset($row['venue_type']);
        }
        $row['climate_controlled'] = ! empty($data['climate_controlled']) ? 1 : 0;
        $row['is_active'] = ! empty($data['is_active']) ? 1 : 0;
        $id = (int) DB::table('gallery_venue')->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
        AuditLog::captureCreate($id, 'gallery_venue', $row);

        return $id;
    }
}
