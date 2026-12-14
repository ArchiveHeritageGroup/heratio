<?php

/**
 * GpsReleaseGate - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgCore\Support;

use Illuminate\Support\Facades\DB;

/**
 * The one rule for letting coordinates embedded in a file leave the archive
 * (public pages, the API, IIIF manifests, provenance manifests, preservation
 * packages, AI prompts).
 *
 * A location is released only when a person has reviewed it and cleared it.
 * Everything else is withheld: not scanned yet, waiting for review, escalated,
 * marked redacted, no findings table, or an error while asking. The stored
 * metadata itself is never changed here.
 *
 * ponytail: a file without coordinates has no finding, so it counts as
 * unreviewed. For a record with several files that withholds the location until
 * every file has a cleared finding; store a "no location" scan result if that
 * turns out to be too strict.
 */
final class GpsReleaseGate
{
    /**
     * May the coordinates of this file (or of ALL these files) be released?
     *
     * @param  int|array<int,int>  $digitalObjectIds
     */
    public static function released(int|array $digitalObjectIds): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $digitalObjectIds))));
        if ($ids === []) {
            return false;
        }

        try {
            $cleared = [];
            $findings = DB::table('ahg_pii_finding_embedded')
                ->whereIn('digital_object_id', $ids)
                ->where('pii_type', 'gps_coordinate')
                ->get(['digital_object_id', 'resolution_status']);
            foreach ($findings as $f) {
                if ($f->resolution_status !== 'cleared') {
                    return false;
                }
                $cleared[(int) $f->digital_object_id] = true;
            }

            return count($cleared) === count($ids);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Does this metadata key carry a location (GPSLatitude, exif:GPSPosition, gps_coordinates ...)? */
    public static function isLocationKey(string $key): bool
    {
        return preg_match('/gps|geolocation/i', $key) === 1;
    }

    /** Remove every location key from a metadata array, at any depth. */
    public static function strip(array $metadata): array
    {
        $out = [];
        foreach ($metadata as $key => $value) {
            if (is_string($key) && self::isLocationKey($key)) {
                continue;
            }
            $out[$key] = is_array($value) ? self::strip($value) : $value;
        }

        return $out;
    }
}
