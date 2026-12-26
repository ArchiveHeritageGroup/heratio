<?php

/**
 * heratio#1852 - names are not translated.
 *
 * Before text goes to the machine translator, personal names, place names and
 * quoted titles are swapped for numbered placeholders ([[1]], [[2]], ...); after
 * translation the placeholders are put back with the original words. A
 * placeholder the translator dropped is counted, so the reviewer is told.
 *
 * Names come from the record itself (its creators and name access points, its
 * place access points with every dated name a place has had, heratio#1847) or,
 * for a search query, from an exact lookup of the query's words against the
 * actor, place and place-name tables.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NameShield
{
    private const PLACE_TAXONOMY = 42;

    private const NAME_ACCESS_POINT = 161;

    /** Quoted titles: straight double quotes, curly double and single quotes, guillemets. */
    private const QUOTED = '/"[^"\n]{2,200}"|\x{201C}[^\x{201D}\n]{2,200}\x{201D}|\x{2018}[^\x{2019}\n]{2,200}\x{2019}|\x{00AB}[^\x{00BB}\n]{2,200}\x{00BB}/u';

    /**
     * @param  list<string>  $names  words never to translate
     * @return array{0:string,1:array<string,string>} masked text and placeholder => original
     */
    public function shield(string $text, array $names = []): array
    {
        $map = [];
        $n = 0;
        $put = function (string $original) use (&$map, &$n): string {
            $key = '[['.(++$n).']]';
            $map[$key] = $original;

            return $key;
        };

        $text = (string) preg_replace_callback(self::QUOTED, fn ($m) => $put($m[0]), $text);

        $names = array_values(array_unique(array_filter(array_map('trim', $names), fn ($s) => mb_strlen($s) >= 3)));
        usort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a)); // longest first: "Port Elizabeth" before "Port"
        foreach ($names as $name) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/u';
            $text = (string) preg_replace_callback($pattern, fn ($m) => $put($m[0]), $text);
        }

        return [$text, $map];
    }

    /**
     * Put the original words back.
     *
     * @param  array<string,string>  $map
     * @return array{0:string,1:int} restored text and how many placeholders were lost
     */
    public function restore(string $text, array $map): array
    {
        $seen = [];
        $text = (string) preg_replace_callback('/\[\[\s*(\d+)\s*\]\]/', function ($m) use ($map, &$seen) {
            $key = '[['.$m[1].']]';
            $seen[$key] = true;

            return $map[$key] ?? $m[0];
        }, $text);

        return [$text, count(array_diff_key($map, $seen))];
    }

    /**
     * Names linked to a description: creators, name access points, places
     * (with their dated names), in every language the catalogue holds.
     *
     * @return list<string>
     */
    public function namesForRecord(int $objectId): array
    {
        $names = [];
        try {
            $actorIds = DB::table('event')->where('object_id', $objectId)->whereNotNull('actor_id')->pluck('actor_id')
                ->merge(DB::table('relation')->where('subject_id', $objectId)->where('type_id', self::NAME_ACCESS_POINT)->pluck('object_id'))
                ->unique()->all();
            if ($actorIds) {
                $names = DB::table('actor_i18n')->whereIn('id', $actorIds)->whereNotNull('authorized_form_of_name')->pluck('authorized_form_of_name')->all();
            }
            $placeIds = DB::table('object_term_relation as otr')->join('term', 'term.id', '=', 'otr.term_id')
                ->where('otr.object_id', $objectId)->where('term.taxonomy_id', self::PLACE_TAXONOMY)->pluck('term.id')->all();
            if ($placeIds) {
                $names = array_merge($names, DB::table('term_i18n')->whereIn('id', $placeIds)->whereNotNull('name')->pluck('name')->all());
                if (Schema::hasTable('ahg_place_name')) {
                    $names = array_merge($names, DB::table('ahg_place_name')->whereIn('term_id', $placeIds)->pluck('name')->all());
                }
            }
        } catch (\Throwable) {
            // A missing table on a slim install protects fewer names, never breaks translation.
        }

        return array_values(array_unique(array_map('strval', $names)));
    }

    /**
     * Known names that a search query contains as whole words: actor names,
     * place terms and place names, matched exactly on runs of up to four words.
     *
     * @return list<string>
     */
    public function namesInQuery(string $query): array
    {
        $words = preg_split('/\s+/u', trim((string) preg_replace(self::QUOTED, ' ', $query))) ?: [];
        $grams = [];
        for ($len = 1; $len <= 4; $len++) {
            for ($i = 0; $i + $len <= count($words); $i++) {
                $gram = trim(implode(' ', array_slice($words, $i, $len)), " \t,.;:!?()");
                if (mb_strlen($gram) >= ($len === 1 ? 4 : 3)) {
                    $grams[] = $gram;
                }
            }
        }
        $grams = array_slice(array_values(array_unique($grams)), 0, 40);
        if (! $grams) {
            return [];
        }

        $found = [];
        try {
            $found = DB::table('actor_i18n')->whereIn('authorized_form_of_name', $grams)->pluck('authorized_form_of_name')->all();
            $found = array_merge($found, DB::table('term_i18n')->join('term', 'term.id', '=', 'term_i18n.id')
                ->where('term.taxonomy_id', self::PLACE_TAXONOMY)->whereIn('term_i18n.name', $grams)->pluck('term_i18n.name')->all());
            if (Schema::hasTable('ahg_place_name')) {
                $found = array_merge($found, DB::table('ahg_place_name')->whereIn('name', $grams)->pluck('name')->all());
            }
        } catch (\Throwable) {
            return [];
        }

        // Keep the query's own spelling (the lookup is case-insensitive).
        $out = [];
        foreach ($grams as $gram) {
            foreach ($found as $name) {
                if (mb_strtolower($gram) === mb_strtolower((string) $name)) {
                    $out[] = $gram;
                }
            }
        }

        return array_values(array_unique($out));
    }
}
