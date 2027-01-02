<?php

/**
 * Heratio - trans_choice with two-form translations in languages whose plural
 * rules have more or fewer forms (App\Support\PluralSelector).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use App\Support\PluralSelector;
use Tests\TestCase;

class PluralChoiceTest extends TestCase
{
    public function test_two_form_strings_read_one_as_singular_in_every_language(): void
    {
        $s = new PluralSelector();
        $line = ':count one|:count many';
        foreach (['ar', 'pl', 'ru', 'ro', 'uk', 'cy', 'tn', 'xh', 'ko', 'zh', 'ca@valencia', 'de_AT', 'fr', 'en'] as $loc) {
            $this->assertSame(':count one', $s->choose($line, 1, $loc), "$loc n=1");
            foreach ([2, 5, 21, 100] as $n) {
                $this->assertSame(':count many', $s->choose($line, $n, $loc), "$loc n=$n");
            }
        }
    }

    public function test_explicit_ranges_and_two_form_language_rules_still_apply(): void
    {
        $s = new PluralSelector();
        $this->assertSame('none', $s->choose('{0} none|[1,*] some', 0, 'ar'));
        $this->assertSame('one', $s->choose('{1} one|[2,*] more', 1, 'ar'));
        // Macedonian's own rule: 21 takes the singular form.
        $this->assertSame('a', $s->choose('a|b', 21, 'mk'));
        // French counts 0 as singular.
        $this->assertSame('a', $s->choose('a|b', 0, 'fr'));
        // A string with all six Arabic forms keeps Arabic's rule.
        $this->assertSame('few', $s->choose('zero|one|two|few|many|other', 5, 'ar'));
    }

    public function test_the_arabic_translation_of_record_counts_is_no_longer_reversed(): void
    {
        app()->setLocale('ar');
        try {
            $this->assertSame('1 سجل', trans_choice(':count record|:count records', 1));
            $this->assertSame('2 سجلات', trans_choice(':count record|:count records', 2));
        } finally {
            app()->setLocale('en');
        }
    }
}
