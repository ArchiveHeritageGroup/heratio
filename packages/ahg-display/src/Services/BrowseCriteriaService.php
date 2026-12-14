<?php

/**
 * BrowseCriteriaService - the GLAM browse advanced-search criteria rows
 * (heratio#1765), moved out of DisplayController (audit H-26) unchanged.
 *
 * so[] (and|or|not), sq[] (term) and sf[] (field, empty = any field) are
 * combined left to right: ((row1 op2 row2) op3 row3) ... A leading "not"
 * excludes. Numbered sq0/so0/sf0 parameters from older links are read too.
 * At most ten rows apply; a term is cut to 255 characters.
 *
 * A row with no field, or a field this service does not know, is an
 * any-field search; the caller supplies that, since it is the browse's own
 * text search (DisplayController::applyTextSearchFilter()).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgDisplay\Services;

use AhgCore\Support\EscapeQueriesHelper;
use Illuminate\Support\Facades\DB;

class BrowseCriteriaService
{
    /** Field name => information_object_i18n column. */
    public const I18N_FIELDS = [
        'title' => 'title', 'scopeAndContent' => 'scope_and_content', 'extentAndMedium' => 'extent_and_medium',
        'archivalHistory' => 'archival_history', 'acquisition' => 'acquisition', 'arrangement' => 'arrangement',
        'accessConditions' => 'access_conditions', 'reproductionConditions' => 'reproduction_conditions',
        'physicalCharacteristics' => 'physical_characteristics', 'findingAids' => 'finding_aids',
        'locationOfOriginals' => 'location_of_originals', 'locationOfCopies' => 'location_of_copies',
        'relatedUnits' => 'related_units_of_description', 'rules' => 'rules', 'sources' => 'sources',
    ];

    /** Field name => taxonomy id (subjects, places, genres). */
    public const TAXONOMY_FIELDS = ['subjectSearch' => 35, 'placeSearch' => 42, 'genreSearch' => 78];

    /**
     * The criteria rows in request input, in order, blanks dropped.
     *
     * @param  array<string,mixed>  $input  the request input (request()->input())
     * @return list<array{op:string, field:string, text:string}>
     */
    public function parseRows(array $input): array
    {
        $sq = (array) ($input['sq'] ?? []);
        $so = (array) ($input['so'] ?? []);
        $sf = (array) ($input['sf'] ?? []);
        for ($n = 0; $n < 20; $n++) {
            if (self::filled($input['sq'.$n] ?? null)) {
                $sq[] = $input['sq'.$n];
                $so[count($sq) - 1] = $input['so'.$n] ?? 'and';
                $sf[count($sq) - 1] = $input['sf'.$n] ?? '';
            }
        }
        $rows = [];
        foreach ($sq as $k => $text) {
            if (is_array($text)) {
                continue;
            }
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }
            $op = strtolower((string) ($so[$k] ?? 'and'));
            $rows[] = ['op' => in_array($op, ['and', 'or', 'not'], true) ? $op : 'and', 'field' => (string) ($sf[$k] ?? ''), 'text' => mb_substr($text, 0, 255)];
        }

        return $rows;
    }

    /**
     * Add the rows to $query (an information_object query aliased `io`).
     *
     * @param  list<array{op:string, field:string, text:string}>  $rows
     * @param  callable($query, string): void  $anyField  the any-field text search
     */
    public function apply($query, array $rows, callable $anyField): void
    {
        if (! $rows) {
            return;
        }

        $combined = null;
        foreach (array_slice($rows, 0, 10) as $row) {
            $one = fn ($q) => $this->applyCriterion($q, $row['field'], $row['text'], $anyField);
            if ($combined === null) {
                $combined = $row['op'] === 'not' ? fn ($q) => $q->whereNot($one) : $one;

                continue;
            }
            $prev = $combined;
            $combined = match ($row['op']) {
                'or' => fn ($q) => $q->where($prev)->orWhere($one),
                'not' => fn ($q) => $q->where($prev)->whereNot($one),
                default => fn ($q) => $q->where($prev)->where($one),
            };
        }
        $query->where($combined);
    }

    /** One criterion: $text in $field, or in any field when $field is empty or unknown. */
    public function applyCriterion($q, string $field, string $text, callable $anyField): void
    {
        $like = '%'.EscapeQueriesHelper::escapeForLike($text).'%';

        if (isset(self::I18N_FIELDS[$field])) {
            $col = self::I18N_FIELDS[$field];
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('information_object_i18n as ioi_c')
                ->whereRaw('ioi_c.id = io.id')->where('ioi_c.'.$col, 'like', $like));
        } elseif ($field === 'identifier') {
            $q->where('io.identifier', 'like', $like);
        } elseif ($field === 'referenceCode') {
            // A book's ISBN / ISSN is its reference code (the label the form shows for the library sector).
            $q->where(fn ($w) => $w->where('io.identifier', 'like', $like)
                ->orWhereExists(fn ($s) => $s->select(DB::raw(1))->from('library_item as li_c')
                    ->whereRaw('li_c.information_object_id = io.id')
                    ->where(fn ($y) => $y->where('li_c.isbn', 'like', $like)->orWhere('li_c.issn', 'like', $like))));
        } elseif (isset(self::TAXONOMY_FIELDS[$field])) {
            $tax = self::TAXONOMY_FIELDS[$field];
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('object_term_relation as otr_c')
                ->join('term as t_c', 'otr_c.term_id', '=', 't_c.id')
                ->join('term_i18n as ti_c', 't_c.id', '=', 'ti_c.id')
                ->whereRaw('otr_c.object_id = io.id')->where('t_c.taxonomy_id', $tax)->where('ti_c.name', 'like', $like));
        } elseif ($field === 'creatorSearch') {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('event as e_c')
                ->join('actor_i18n as ai_c', 'e_c.actor_id', '=', 'ai_c.id')
                ->whereRaw('e_c.object_id = io.id')->where('ai_c.authorized_form_of_name', 'like', $like));
        } elseif ($field === 'noteContent') {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('note as n_c')
                ->join('note_i18n as ni_c', 'n_c.id', '=', 'ni_c.id')
                ->whereRaw('n_c.object_id = io.id')->where('ni_c.content', 'like', $like));
        } else {
            $anyField($q, $text);
        }
    }

    /** Request::filled() for one raw input value (arrays and booleans count as filled). */
    private static function filled(mixed $value): bool
    {
        return is_bool($value) || is_array($value) || trim((string) $value) !== '';
    }
}
