<?php

/**
 * ThemeService - the read-only data layer behind the public "Explore by theme"
 * discovery surface (heratio#1210, generative scholarship + discovery slice).
 *
 * A theme is simply a strong subject in the catalogue: the subject terms
 * (taxonomy 35) under which the most PUBLISHED records sit are the collection's
 * de-facto themes. This service surfaces them as "ways into the collection":
 *
 *   - topThemes()        - the strongest subject themes by published-record count
 *                          (one cheap bounded GROUP BY aggregate over
 *                          object_term_relation -> term, gated to published
 *                          records, root excluded), each with a few example
 *                          records.
 *   - theme()            - one theme: its label + scope note + a paginated,
 *                          bounded list of the published records filed under it.
 *
 * It is STRICTLY read-only. It never writes, never ALTERs, never calls AI, and
 * adds no table - it is a cheap aggregate VIEW over the existing taxonomy
 * (term / term_i18n / object_term_relation) and the publication-status table.
 * Every path is Schema::hasTable-guarded and wrapped so a missing table degrades
 * to an empty result rather than a 500. International, jurisdiction-neutral.
 *
 * Published gate (mirrors the rest of Heratio): a record is "published" when its
 * row in the status table (type_id = 158) carries status_id = 160; the catalogue
 * root (id = 1) is never surfaced.
 *
 * @author     Johan Pieterse
 * @copyright  Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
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

namespace AhgSemanticSearch\Services;

class ThemeService extends PublishedTermService
{
    /** Subject taxonomy id - the de-facto "themes" of the collection. */
    public const SUBJECT_TAXONOMY_ID = 35;

    /** Place taxonomy id - kept as a constant for callers that want geography. */
    public const PLACE_TAXONOMY_ID = 42;

    /** Hard ceiling on how many themes the landing aggregate ever returns. */
    public const MAX_THEMES = 60;

    /** Default themes on the landing page. */
    public const DEFAULT_THEMES = 24;

    /** How many example records each landing card shows. */
    public const EXAMPLES_PER_THEME = 3;

    /**
     * The strongest subject themes by PUBLISHED-record count - the collection's
     * de-facto "ways in", capped at MAX_THEMES. A second cheap pass attaches a
     * few example published records per returned theme (bounded, no per-record
     * loops over the whole collection). Read-only; never throws - degrades to [].
     *
     * @param  int  $limit  how many themes to return (clamped 1..MAX_THEMES)
     * @return array<int,array<string,mixed>>
     */
    public function topThemes(int $limit = self::DEFAULT_THEMES): array
    {
        $culture = $this->culture();

        return array_map(fn ($t) => $t + [
            'examples' => $this->exampleRecords($t['term_id'], self::EXAMPLES_PER_THEME, $culture),
            'browse_url' => $this->browseUrl($t['term_id']),
        ], $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_THEMES, 'top aggregate')));
    }

    /**
     * A compact theme list for the machine-readable .json twin: id, label and
     * published-record count only. Read-only; never throws - degrades to [].
     *
     * @return array<int,array{term_id:int,label:string,record_count:int}>
     */
    public function themeList(int $limit = self::MAX_THEMES): array
    {
        return $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_THEMES, 'list aggregate'));
    }

    /**
     * One theme in full: label + scope note, total published-record count and a
     * bounded page of the published records filed under it. Null when the term
     * is missing, is not a subject term, or has no published records.
     * Read-only; never throws.
     *
     * @return array<string,mixed>|null
     */
    public function theme(int $termId, int $page = 1, int $perPage = self::PER_PAGE): ?array
    {
        return $this->termDetail($termId, $page, $perPage, 'theme');
    }

    /**
     * A small set of example published records for a landing-card preview. Same
     * bounded query as a record page, capped tiny. Read-only; never throws.
     *
     * @return array<int,array{id:int,title:string,slug:?string}>
     */
    protected function exampleRecords(int $termId, int $count, string $culture): array
    {
        return $this->publishedRecords($termId, null, max(1, min($count, 5)), $culture, 'example records');
    }

    protected function taxonomyId(): int
    {
        return self::SUBJECT_TAXONOMY_ID;
    }

    protected function logTag(): string
    {
        return 'themes';
    }

    protected function termNoun(): string
    {
        return __('Subject');
    }

    protected function browseParam(): string
    {
        return 'subject';
    }
}
