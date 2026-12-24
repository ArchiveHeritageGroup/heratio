<?php

/**
 * NerLanguageDetector - a light, local guess at the language of a passage
 * (heratio#1832). No model, no network: function words and a few spelling
 * features that tell English, Afrikaans, isiZulu, isiXhosa, Sesotho and
 * Setswana apart well enough to route NER and to record what was assumed.
 *
 * ponytail: word lists, not a trained profile. Close pairs (isiZulu and
 * isiXhosa, Sesotho and Setswana) are told apart only by the few words that
 * differ, so a short passage may come back unknown or as its neighbour. That
 * is why the result carries a confidence and a reviewer can correct it on the
 * NER review screen. Upgrade path: a trigram profile built from the
 * evaluation sentences once they exist.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Support;

final class NerLanguageDetector
{
    /** Distinctive words per language, with a weight; shared words weigh less. */
    private const WORDS = [
        'en' => ['the' => 1, 'and' => 1, 'of' => 1, 'to' => .6, 'was' => .8, 'were' => 1, 'is' => .4, 'are' => 1, 'for' => .8,
            'with' => 1, 'by' => .5, 'on' => .6, 'at' => .6, 'that' => 1, 'this' => 1, 'from' => 1, 'which' => 1, 'his' => 1,
            'her' => .8, 'their' => 1, 'a' => .4, 'an' => .6, 'in' => .3, 'opened' => .5, 'new' => .5, 'met' => .3],
        'af' => ['die' => 1, 'en' => .6, 'van' => .8, 'het' => 1, 'is' => .4, 'nie' => 1, "'n" => 1, 'wat' => 1, 'vir' => 1,
            'met' => .4, 'word' => .8, 'ons' => 1, 'hulle' => 1, 'aan' => .8, 'te' => .5, 'sy' => .8, 'hy' => 1, 'ook' => 1,
            'deur' => 1, 'na' => .3, 'uit' => .8, 'kan' => .6, 'sal' => 1, 'naby' => 1, 'gelee' => 1, 'in' => .3, 'op' => .6],
        'zu' => ['ukuthi' => 1.5, 'futhi' => 1.5, 'kodwa' => .7, 'ngoba' => 1.5, 'kanye' => 1, 'uma' => 1, 'lapho' => 1.2,
            'manje' => 1.5, 'kakhulu' => .6, 'kahle' => 1, 'yini' => 1, 'ngiyabonga' => 1.5, 'sawubona' => 1.5, 'abaningi' => 1.5,
            'umuntu' => 1, 'wazalwa' => 1.5, 'wazalelwa' => 1.5, 'wasungula' => 1, 'iphephandaba' => 1],
        'xh' => ['kwaye' => 1.5, 'ukuba' => 1.2, 'ngoko' => 1.2, 'apho' => 1.2, 'ngoku' => 1.5, 'enkosi' => 1.5, 'molo' => 1.5,
            'kuba' => .8, 'nje' => .8, 'abaninzi' => 1.5, 'ukuze' => 1, 'kakhulu' => .6, 'kodwa' => .7, 'ndiyabulela' => 1.5],
        'st' => ['ho' => 1.2, 'hore' => 1.5, 'empa' => 1.2, 'hape' => 1.2, 'kapa' => 1, 'jwalo' => 1.5, 'jwale' => 1.5,
            'hona' => 1.2, 'hobane' => 1.5, 'bangata' => 1.2, 'kaofela' => 1.5, 'lumela' => 1.5, 'leboha' => 1.5, 'haholo' => 1.5,
            'naha' => 1, 'ya' => .5, 'le' => .4, 'ba' => .3, 'ka' => .3, 'thehile' => 1, 'ile' => .5],
        'tn' => ['go' => 1.2, 'gore' => 1.5, 'mme' => 1.2, 'gape' => 1.2, 'jaaka' => 1.5, 'jaanong' => 1.5, 'gonne' => 1.5,
            'bantsi' => 1.5, 'botlhe' => 1.5, 'dumela' => 1.5, 'leboga' => 1.5, 'thata' => 1, 'kwa' => .6, 'mo' => .6, 'fa' => .6,
            'le' => .4, 'ba' => .3, 'simolola' => 1, 'simolole' => 1],
    ];

    private const NGUNI = ['zu', 'xh'];

    /** Under this many words a guess is not worth recording. */
    private const MIN_WORDS = 3;

    /**
     * @return array{code: ?string, confidence: float}
     *               code null means "could not tell"
     */
    public static function detect(string $text): array
    {
        // The NER prompt may start with an English hint line from image
        // metadata (heratio#750); it says nothing about the passage itself.
        $text = (string) preg_replace('/^Hints from image metadata:[^\n]*\n\n/u', '', $text);
        $raw = preg_split('/[^\p{L}\']+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($raw) < self::MIN_WORDS) {
            return ['code' => null, 'confidence' => 0.0];
        }

        $scores = array_fill_keys(array_keys(self::WORDS), 0.0);
        foreach ($raw as $word) {
            $w = mb_strtolower($word);
            foreach (self::WORDS as $lang => $list) {
                $scores[$lang] += $list[$w] ?? 0;
            }
            // Nguni noun-class and personal prefixes: UNelson, ukuthi, abantu, ngo-1918.
            if (preg_match('/^u\p{Lu}/u', $word) || preg_match('/^(uku|aba|ama|isi|izi|ubu|imi|ngi|ngu|nge|ngo)\p{Ll}{2,}/u', $w)) {
                foreach (self::NGUNI as $lang) {
                    $scores[$lang] += .5;
                }
            }
            // Afrikaans past participles and compounds: onderteken, gesluit, vredesverdrag.
            if (preg_match('/^(ge|onder|ver)\p{Ll}{3,}/u', $w)) {
                $scores['af'] += .4;
            }
        }
        if (preg_match('/\bngo-\d/u', $text)) {
            foreach (self::NGUNI as $lang) {
                $scores[$lang] += 1;
            }
        }

        arsort($scores);
        $langs = array_keys($scores);
        [$top, $second] = [$scores[$langs[0]], $scores[$langs[1]]];
        $total = array_sum($scores);
        if ($top < 1.5 || $top < 1.25 * $second) {
            return ['code' => null, 'confidence' => $total > 0 ? round($top / $total, 4) : 0.0];
        }

        return ['code' => $langs[0], 'confidence' => round($top / $total, 4)];
    }
}
