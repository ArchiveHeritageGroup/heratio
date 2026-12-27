<?php

/**
 * DepthSettings - the depth pop-out settings in ahg_settings, group "depth"
 * (heratio#1857). Everything is off by default.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Services;

use AhgCore\Services\AhgSettingsService;

final class DepthSettings
{
    public const GROUP = 'depth';

    public const DEFAULT_PATH = '/ai/v1/vision/depth';

    public const DEFAULT_MODEL = 'depth-anything-v2-small';

    public const DEFAULT_LICENCES = 'apache-2.0,mit,bsd-2-clause,bsd-3-clause';

    public const DEFAULT_EXCLUDE_TERMS = 'Document,Text,Textual record,Map,Cartographic material,Manuscript,Letter,Newspaper,Book,Page,Architectural drawing,Plan';

    /** The Depth view is offered on record pages. */
    public static function enabled(): bool
    {
        return AhgSettingsService::getBool('depth_enabled', false);
    }

    /** Depth maps may be made through the AI gateway. */
    public static function aiEnabled(): bool
    {
        return self::enabled() && AhgSettingsService::getBool('depth_ai_enabled', false);
    }

    public static function gatewayPath(): string
    {
        return trim((string) AhgSettingsService::get('depth_gateway_path', self::DEFAULT_PATH)) ?: self::DEFAULT_PATH;
    }

    public static function model(): string
    {
        return trim((string) AhgSettingsService::get('depth_model', self::DEFAULT_MODEL)) ?: self::DEFAULT_MODEL;
    }

    /** @return list<string> lower-case SPDX ids */
    public static function allowedLicences(): array
    {
        return self::csv((string) AhgSettingsService::get('depth_allowed_licences', self::DEFAULT_LICENCES), true);
    }

    public static function licenceAllowed(?string $licence): bool
    {
        $l = strtolower(trim((string) $licence));

        return $l !== '' && in_array($l, self::allowedLicences(), true);
    }

    public static function requireReview(): bool
    {
        return AhgSettingsService::getBool('depth_require_review', true);
    }

    public static function textThreshold(): int
    {
        return max(0, AhgSettingsService::getInt('depth_text_threshold', 200));
    }

    /** @return list<string> lower-case names */
    public static function excludeTerms(): array
    {
        return self::csv((string) AhgSettingsService::get('depth_exclude_terms', self::DEFAULT_EXCLUDE_TERMS), true);
    }

    public static function strength(): int
    {
        return min(100, max(5, AhgSettingsService::getInt('depth_strength', 40)));
    }

    public static function batchLimit(): int
    {
        return min(5000, max(1, AhgSettingsService::getInt('depth_batch_limit', 200)));
    }

    public static function maxUploadKb(): int
    {
        return min(51200, max(64, AhgSettingsService::getInt('depth_max_upload_kb', 10240)));
    }

    /** May GPU-backed work run now? 06:00-18:00 SAST only (GPUs are off at night). */
    public static function gpuHours(?\DateTimeInterface $at = null): bool
    {
        $h = (int) \Carbon\Carbon::instance($at ?? now())->setTimezone('Africa/Johannesburg')->format('G');

        return $h >= 6 && $h < 18;
    }

    /** @return list<string> */
    private static function csv(string $raw, bool $lower): array
    {
        $out = [];
        foreach (explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $out[] = $lower ? mb_strtolower($part) : $part;
            }
        }

        return array_values(array_unique($out));
    }
}
