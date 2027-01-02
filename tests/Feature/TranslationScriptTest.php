<?php

/**
 * Heratio - no interface translation carries letters from a foreign script.
 *
 * The machine translation sometimes slipped into Chinese, Arabic or Cyrillic
 * partway through a string (OpenRiC report, 2 January 2027: "الإشراف وال出处",
 * "필터清除", Cyrillic inside Bosnian words, Arabic inside Hebrew). The fill
 * command now refuses such output, and this keeps the shipped files clean.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Commands\TranslationLlmFillCommand as Fill;
use Tests\TestCase;

class TranslationScriptTest extends TestCase
{
    public function test_no_language_file_has_letters_from_a_foreign_script(): void
    {
        $found = [];
        foreach (glob(base_path('lang/*.json')) as $f) {
            $loc = basename($f, '.json');
            if (in_array($loc, ['en', '_meta', 'ja', 'zh'], true)) {
                continue;
            }
            foreach (json_decode(file_get_contents($f), true) ?: [] as $k => $v) {
                if (is_string($v) && ($bad = Fill::foreignLetters((string) $k, $v, $loc)) !== '') {
                    $found[] = "$loc: \"$k\" has $bad";
                }
            }
        }
        $this->assertSame([], array_slice($found, 0, 20), count($found) . ' strings with foreign letters');
    }

    public function test_the_fill_command_refuses_mixed_script_output(): void
    {
        $this->assertSame('出处', Fill::foreignLetters('Custody and provenance', 'الإشراف وال出处', 'ar'));
        $this->assertSame('', Fill::foreignLetters('Custody and provenance', 'الحيازة والمنشأ', 'ar'));
        $this->assertNotSame('', Fill::foreignLetters('priority', 'pri优оритет', 'bs'));
        $this->assertSame('', Fill::foreignLetters('Reports', '보고(報告)', 'ko'), 'hanja in brackets may stay');
        $this->assertNotSame('', Fill::foreignLetters('Clear filter', '필터清除', 'ko'));
        $this->assertSame('', Fill::foreignLetters('Save', 'Sačuvaj', 'bs'));

        $fill = new Fill();
        $this->assertFalse($fill->acceptable('Custody and provenance', 'الإشراف وال出处', 'ar'));
        $this->assertTrue($fill->acceptable('Custody and provenance', 'الحيازة والمنشأ', 'ar'));
    }
}
