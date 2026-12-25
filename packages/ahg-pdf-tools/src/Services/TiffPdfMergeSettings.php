<?php

/**
 * TiffPdfMergeSettings - default settings for the TIFF/PDF merge tool,
 * stored in ahg_settings (group dam_tools) and edited on Settings > DAM tools.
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

namespace AhgPdfTools\Services;

use AhgCore\Services\AhgSettingsService;

class TiffPdfMergeSettings
{
    public const GROUP = 'dam_tools';

    /**
     * Setting key => default. The defaults are what the merge did before the
     * settings existed (200 dpi, quality 90, plain PDF, 200 MB per file).
     */
    public const DEFAULTS = [
        'tiff_pdf_standard' => 'pdf',
        'tiff_pdf_dpi' => 200,
        'tiff_pdf_quality' => 90,
        'tiff_pdf_max_files' => 100,
        'tiff_pdf_max_file_mb' => 200,
    ];

    /** Allowed PDF standards: plain PDF plus each PDF/A version the merge service supports. */
    public static function standards(): array
    {
        $list = ['pdf'];
        foreach ((new TiffPdfMergeService)->getSupportedPdfAVersions() as $v) {
            $list[] = 'pdfa-'.$v;
        }

        return $list;
    }

    public static function rules(): array
    {
        return [
            'tiff_pdf_standard' => 'required|in:'.implode(',', self::standards()),
            'tiff_pdf_dpi' => 'required|integer|min:72|max:600',
            'tiff_pdf_quality' => 'required|integer|min:10|max:100',
            'tiff_pdf_max_files' => 'required|integer|min:1|max:500',
            'tiff_pdf_max_file_mb' => 'required|integer|min:1|max:2000',
        ];
    }

    /** Current values, falling back to the defaults for anything unset or out of range. */
    public static function all(): array
    {
        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $out[$key] = AhgSettingsService::get($key, $default);
        }
        if (! in_array($out['tiff_pdf_standard'], self::standards(), true)) {
            $out['tiff_pdf_standard'] = self::DEFAULTS['tiff_pdf_standard'];
        }
        $out['tiff_pdf_dpi'] = max(72, min(600, (int) $out['tiff_pdf_dpi']));
        $out['tiff_pdf_quality'] = max(10, min(100, (int) $out['tiff_pdf_quality']));
        $out['tiff_pdf_max_files'] = max(1, min(500, (int) $out['tiff_pdf_max_files']));
        $out['tiff_pdf_max_file_mb'] = max(1, min(2000, (int) $out['tiff_pdf_max_file_mb']));

        return $out;
    }

    public static function save(array $validated): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            AhgSettingsService::set($key, (string) $validated[$key], self::GROUP);
        }
    }

    /** The PDF/A version ('1b', '2b', '3b') for a standard, or null for plain PDF. */
    public static function pdfaVersion(string $standard): ?string
    {
        return str_starts_with($standard, 'pdfa-') ? substr($standard, 5) : null;
    }
}
