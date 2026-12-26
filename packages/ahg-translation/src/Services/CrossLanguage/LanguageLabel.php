<?php

/**
 * heratio#1852 - a readable name for a language code (zu -> Zulu, or the
 * name in the reader's own language where the platform knows it).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

final class LanguageLabel
{
    public static function of(string $code): string
    {
        $code = strtolower(trim($code));
        if ($code === '') {
            return '';
        }
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayLanguage($code, app()->getLocale());
            if ($name !== '' && strtolower($name) !== $code) {
                return $name;
            }
        }

        return strtoupper($code);
    }

    /** Lower-cased base subtag: zu_ZA / zu-ZA -> zu. */
    public static function base(string $code): string
    {
        $code = strtolower(trim($code));

        return preg_split('/[-_]/', $code)[0] ?? $code;
    }
}
