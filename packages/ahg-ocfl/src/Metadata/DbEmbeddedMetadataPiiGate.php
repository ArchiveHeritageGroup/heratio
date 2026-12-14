<?php

/**
 * DbEmbeddedMetadataPiiGate - default PII gate over `ahg_pii_finding_embedded`.
 *
 * Strips GPS-shaped fields unless every master file of the record has had its
 * location reviewed and cleared (AhgCore\Support\GpsReleaseGate). An OCFL
 * inventory cannot be changed later, so anything unreviewed, unresolved or
 * failing stays out; once cleared, the next OCFL version carries it again.
 *
 * GPS-shaped keys (case-insensitive prefix match): `GPS*`, `gps*`,
 * `Geolocation*`, `Location*`. The conservative bias is intentional - a
 * false-positive redaction is harmless to fixity (it just omits a field);
 * a false-negative would inscribe PII into an immutable inventory.
 *
 * @copyright  Johan Pieterse / Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
 */

namespace AhgOcfl\Metadata;

use AhgCore\Support\GpsReleaseGate;
use Illuminate\Support\Facades\DB;

final class DbEmbeddedMetadataPiiGate implements EmbeddedMetadataPiiGate
{
    /**
     * Field-name prefixes considered GPS-shaped. Matched
     * case-insensitively against the EXIF block keys.
     */
    private const GPS_PREFIXES = ['gps', 'geolocation', 'location'];

    public function redact(string $ocflObjectId, array $block): ?array
    {
        return $this->released($ocflObjectId) ? $block : self::stripGpsFromBlock($block);
    }

    private function released(string $ocflObjectId): bool
    {
        try {
            $ioId = $this->resolveIoId($ocflObjectId);

            return $ioId !== null && GpsReleaseGate::released(
                DB::table('digital_object')->where('object_id', $ioId)->whereNull('parent_id')->pluck('id')->all()
            );
        } catch (\Throwable) {
            // The OCFL write goes on, without the location.
            return false;
        }
    }

    /**
     * Remove GPS-shaped keys from the EXIF sub-block. Pure function -
     * exposed as static so tests can exercise the redaction without
     * touching the database.
     *
     * @param array<string,mixed> $block
     * @return array<string,mixed>|null
     */
    public static function stripGpsFromBlock(array $block): ?array
    {
        if (isset($block['exif']) && is_array($block['exif'])) {
            $exif = $block['exif'];
            foreach (array_keys($exif) as $k) {
                $lc = strtolower((string) $k);
                foreach (self::GPS_PREFIXES as $prefix) {
                    if (str_starts_with($lc, $prefix)) {
                        unset($exif[$k]);
                        break;
                    }
                }
            }
            if ($exif === []) {
                unset($block['exif']);
            } else {
                $block['exif'] = $exif;
            }
        }

        // XMP carries GPS too (exif:GPSLatitude ...): the flat block, and the
        // JSON-LD block at any depth (heratio#1557).
        if (isset($block['xmp']) && is_array($block['xmp'])) {
            foreach (array_keys($block['xmp']) as $k) {
                $local = ($p = strrpos((string) $k, ':')) !== false ? substr((string) $k, $p + 1) : (string) $k;
                if (stripos($local, 'gps') === 0) {
                    unset($block['xmp'][$k]);
                }
            }
            if ($block['xmp'] === []) {
                unset($block['xmp']);
            }
        }
        if (isset($block['xmp_jsonld'])) {
            $block['xmp_jsonld'] = \AhgMetadataExtraction\Xmp\XmpJsonLd::stripGps($block['xmp_jsonld']);
            if ($block['xmp_jsonld'] === null) {
                unset($block['xmp_jsonld']);
            }
        }

        // If we redacted every sub-block the caller will drop the
        // extension; signal by returning null.
        $hasAny = isset($block['exif']) || isset($block['iptc']) || isset($block['xmp']) || isset($block['xmp_jsonld']);
        return $hasAny ? $block : null;
    }

    /**
     * Reverse the `urn:heratio:io:{id}` form via the upsert map or by
     * parsing the URN. Same fallback chain as DbEmbeddedMetadataSource.
     */
    private function resolveIoId(string $ocflObjectId): ?int
    {
        try {
            $row = DB::table('ahg_ocfl_object_map')
                ->where('ocfl_object_id', $ocflObjectId)
                ->first();
            if ($row && isset($row->information_object_id)) {
                return (int) $row->information_object_id;
            }
        } catch (\Throwable) {
            // Map absent - fall through to URN parse.
        }
        if (preg_match('/^urn:heratio:io:(\d+)$/i', $ocflObjectId, $m)) {
            return (int) $m[1];
        }
        return null;
    }
}
