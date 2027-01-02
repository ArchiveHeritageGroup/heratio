<?php

/**
 * Heratio - plural choice that suits two-form translations.
 *
 * Laravel applies each language's own plural rules to trans_choice strings.
 * Almost every translation Heratio ships is written as "singular|plural", so
 * in a language with more than two forms the rule picks an index the string
 * does not have, and the choice falls back to the singular: Arabic showed
 * "1 سجلات" and "2 سجل", Polish, Russian, Romanian and others gave the
 * singular for 5 or 21 (OpenRiC report, 2 January 2027). Languages Laravel
 * has no rule for (Setswana, isiXhosa and others) and one-form languages gave
 * the singular for every count even when the translation has two forms. A
 * two-form string in a language without exactly two forms is now read the
 * English way: one is singular, anything else plural. Strings with explicit
 * {n} or [a,b] ranges that match, and two-form languages, behave as before. Regional and @variant locales
 * (ca@valencia, de_AT) take their language's rule instead of the singular.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace App\Support;

use Illuminate\Translation\MessageSelector;

class PluralSelector extends MessageSelector
{
    /** @var array<string,int> */
    private static array $forms = [];

    public function choose($line, $number, $locale)
    {
        $locale = $this->language((string) $locale);
        // Explicit {n} and [a,b] ranges are still matched first by the parent.
        $twoForm = substr_count($line, '|') === 1 && $this->forms($locale) !== 2;

        return parent::choose($line, $number, $twoForm ? 'en' : $locale);
    }

    private function language(string $locale): string
    {
        return $locale === 'pt_BR' ? $locale : (string) preg_replace('/[_@-].*$/', '', $locale);
    }

    private function forms(string $locale): int
    {
        return self::$forms[$locale] ??= 1 + max(array_map(
            fn ($n) => $this->getPluralIndex($locale, $n), [0, 1, 2, 3, 5, 11, 12, 21, 22, 25, 100, 101, 102, 111]
        ));
    }
}
