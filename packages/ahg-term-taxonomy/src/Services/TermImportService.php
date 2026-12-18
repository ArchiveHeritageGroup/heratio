<?php

/**
 * TermImportService - bulk-loads terms into a taxonomy from a SKOS RDF/XML
 * file or from CSV rows (taxonomy, name, parent, code, scopeNote). Both the
 * Term pages (/term/import/skos) and the background import job (/import/skos,
 * /import/csv with type Terms) call this, so the two routes behave the same
 * (heratio#1807).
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

namespace AhgTermTaxonomy\Services;

use Illuminate\Support\Facades\DB;

class TermImportService
{
    private const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

    private const SKOS = 'http://www.w3.org/2004/02/skos/core#';

    public function __construct(private TermService $terms) {}

    /**
     * Import every skos:Concept in an RDF/XML document. Returns the number of
     * terms created, or null when the document is not XML.
     */
    public function importSkos(string $xmlContent, int $taxonomyId, string $culture): ?int
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        // === false, not !$xml: a document whose children are all namespaced
        // (rdf:RDF > skos:Concept) casts to false.
        if ($xml === false) {
            return null;
        }
        $xml->registerXPathNamespace('skos', self::SKOS);

        $concepts = [];
        foreach ($xml->xpath('//skos:Concept') ?: [] as $c) {
            $skos = $c->children(self::SKOS);
            $label = $this->pick($skos->prefLabel, $culture);
            if ($label === '') {
                continue;
            }
            $uri = (string) ($c->attributes(self::RDF)['about'] ?? '');
            $concepts[$uri !== '' ? $uri : '_:'.count($concepts)] = [
                'label' => $label,
                'alt' => array_values(array_filter(array_map(fn ($a) => trim((string) $a), iterator_to_array($skos->altLabel, false)))),
                'broader' => array_map(fn ($b) => (string) $b->attributes(self::RDF)['resource'], iterator_to_array($skos->broader, false)),
                'code' => trim((string) $skos->notation),
                'scope' => $this->pick($skos->scopeNote, $culture),
            ];
        }
        // skos:narrower on the parent is the other way of stating the same link.
        foreach ($xml->xpath('//skos:Concept') ?: [] as $c) {
            $uri = (string) ($c->attributes(self::RDF)['about'] ?? '');
            foreach ($c->children(self::SKOS)->narrower as $n) {
                $child = (string) $n->attributes(self::RDF)['resource'];
                if ($uri !== '' && isset($concepts[$child]) && ! in_array($uri, $concepts[$child]['broader'], true)) {
                    $concepts[$child]['broader'][] = $uri;
                }
            }
        }

        return $this->createAll($concepts, $taxonomyId, $culture);
    }

    /**
     * Import CSV rows keyed by lower-case header. Columns: name (required),
     * parent (a name in this file or already in the taxonomy), code,
     * scopeNote, and taxonomy (id or name; used when no taxonomy is given).
     * Returns [created, errors].
     */
    public function importCsvRows(iterable $rows, ?int $taxonomyId, string $culture): array
    {
        $byTaxonomy = [];
        $errors = [];
        foreach ($rows as $line => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = "Row {$line}: no name.";

                continue;
            }
            $tax = $taxonomyId ?? $this->taxonomyId((string) ($row['taxonomy'] ?? ''), $culture);
            if (! $tax) {
                $errors[] = "Row {$line}: unknown taxonomy '".($row['taxonomy'] ?? '')."'.";

                continue;
            }
            $parent = trim((string) ($row['parent'] ?? ''));
            $byTaxonomy[$tax][$name] = [
                'label' => $name,
                'alt' => [],
                'broader' => $parent !== '' ? [$parent] : [],
                'code' => trim((string) ($row['code'] ?? '')),
                'scope' => trim((string) ($row['scopenote'] ?? '')),
            ];
        }

        $created = 0;
        foreach ($byTaxonomy as $tax => $concepts) {
            $created += $this->createAll($concepts, $tax, $culture);
        }

        return [$created, $errors];
    }

    /**
     * Create concepts parents-first: each pass creates those whose broader is
     * absent from the set or already created. A cycle stops the loop and its
     * members are placed at the top level. A label already in the taxonomy is
     * reused, not duplicated; a broader key not in the set is tried as an
     * existing term name.
     */
    private function createAll(array $pending, int $taxonomyId, string $culture): int
    {
        $termIds = [];
        $created = 0;
        while ($pending) {
            $ready = array_filter($pending, fn ($p) => ! array_filter($p['broader'], fn ($b) => isset($pending[$b])));
            if (! $ready) {
                $ready = array_map(fn ($p) => ['broader' => []] + $p, $pending);
            }
            foreach ($ready as $key => $p) {
                unset($pending[$key]);
                $existing = DB::table('term')
                    ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                    ->where('term.taxonomy_id', $taxonomyId)
                    ->where('term_i18n.culture', $culture)
                    ->where('term_i18n.name', $p['label'])
                    ->value('term.id');
                if ($existing) {
                    $termIds[$key] = (int) $existing;

                    continue;
                }
                $parent = null;
                foreach ($p['broader'] as $b) {
                    $parent ??= $termIds[$b] ?? (str_contains($b, '://') ? null : $b);
                }
                $slug = $this->terms->create(['taxonomy_id' => $taxonomyId, 'name' => $p['label'], 'parent_id' => $parent, 'code' => $p['code'] !== '' ? $p['code'] : null], $culture);
                $termId = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
                $termIds[$key] = $termId;
                foreach ($p['alt'] as $alt) {
                    $otherNameId = DB::table('other_name')->insertGetId(['object_id' => $termId, 'type_id' => null, 'source_culture' => $culture]);
                    DB::table('other_name_i18n')->insert(['id' => $otherNameId, 'culture' => $culture, 'name' => $alt]);
                }
                if ($p['scope'] !== '') {
                    $noteId = DB::table('object')->insertGetId(['class_name' => 'QubitNote', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
                    DB::table('note')->insert(['id' => $noteId, 'object_id' => $termId, 'type_id' => TermService::SCOPE_NOTE_TYPE_ID, 'source_culture' => $culture]);
                    DB::table('note_i18n')->insert(['id' => $noteId, 'culture' => $culture, 'content' => $p['scope']]);
                }
                $created++;
            }
        }

        return $created;
    }

    /** The label in the given language, else one with no language, else the first. */
    private function pick(\SimpleXMLElement $labels, string $culture): string
    {
        $first = $plain = null;
        foreach ($labels as $l) {
            $lang = (string) $l->attributes('xml', true)['lang'];
            $text = trim((string) $l);
            if ($text === '') {
                continue;
            }
            if (strtolower(strtok($lang, '-_') ?: '') === strtolower(strtok($culture, '-_') ?: '')) {
                return $text;
            }
            $first ??= $text;
            if ($lang === '') {
                $plain ??= $text;
            }
        }

        return $plain ?? $first ?? '';
    }

    private function taxonomyId(string $value, string $culture): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $id = ctype_digit($value)
            ? DB::table('taxonomy')->where('id', (int) $value)->value('id')
            : DB::table('taxonomy_i18n')->whereIn('culture', [$culture, 'en'])->where('name', $value)->value('id');

        return $id ? (int) $id : null;
    }
}
