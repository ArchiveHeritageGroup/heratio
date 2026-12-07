<?php

/**
 * GenreService - the read-only data layer behind the public "Browse by genre /
 * form" discovery surface (the genre/form slice; sibling of the "Explore by
 * theme" subject slice in ThemeService and the "Browse by place" geography slice
 * in PlaceService).
 *
 * A genre/form is a genre or document-form access point in the catalogue: the
 * genre terms (taxonomy 78) that the most PUBLISHED records carry are the
 * collection's busiest genres/forms. This service surfaces them as "ways into the
 * collection by genre/form":
 *
 *   - topGenres()        - the busiest genre terms by published-record count
 *                          (one cheap bounded GROUP BY aggregate over
 *                          object_term_relation -> term, gated to published
 *                          records, root excluded), each with its count.
 *   - genreList()        - the same compact list for the machine-readable .json
 *                          twin (id, label, count only).
 *   - genre()            - one genre: its label + scope note + a paginated,
 *                          bounded list of the published records of that
 *                          genre/form.
 *
 * It is STRICTLY read-only. It never writes, never ALTERs, never calls AI, and
 * adds no table - it is a cheap aggregate VIEW over the existing taxonomy
 * (term / term_i18n / object_term_relation) and the publication-status table.
 * Every path is Schema::hasTable-guarded and wrapped so a missing table degrades
 * to an empty result rather than a 500. International, jurisdiction-neutral: the
 * genre names come entirely from the data; no vocabulary is hardcoded and there
 * is no country default.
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

class GenreService extends PublishedTermService
{
    /** Genre / form taxonomy id - the genre/form access points of the collection. */
    public const GENRE_TAXONOMY_ID = 78;

    /** Hard ceiling on how many genres the landing aggregate ever returns. */
    public const MAX_GENRES = 120;

    /** Default genres shown on the landing cloud. */
    public const DEFAULT_GENRES = 80;

    /**
     * The busiest genre terms by PUBLISHED-record count - the collection's
     * genre/form "ways in", capped at MAX_GENRES. Read-only; never throws -
     * degrades to [].
     *
     * @param  int  $limit  how many genres to return (clamped 1..MAX_GENRES)
     * @return array<int,array{term_id:int,label:string,record_count:int,url:string,browse_url:string}>
     */
    public function topGenres(int $limit = self::DEFAULT_GENRES): array
    {
        return array_map(fn ($g) => $g + [
            'url' => $this->genreUrl($g['term_id']),
            'browse_url' => $this->browseUrl($g['term_id']),
        ], $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_GENRES, 'aggregate')));
    }

    /**
     * A compact genre list for the machine-readable .json twin: id, label and
     * published-record count only. Read-only; never throws - degrades to [].
     *
     * @return array<int,array{term_id:int,label:string,record_count:int}>
     */
    public function genreList(int $limit = self::MAX_GENRES): array
    {
        return $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_GENRES, 'aggregate'));
    }

    /**
     * One genre in full: label + scope note, total published-record count and a
     * bounded page of its published records. Null when the term is missing, is
     * not a genre term, or has no published records. Read-only; never throws.
     *
     * @return array<string,mixed>|null
     */
    public function genre(int $termId, int $page = 1, int $perPage = self::PER_PAGE): ?array
    {
        return $this->termDetail($termId, $page, $perPage, 'genre');
    }

    /**
     * The public per-genre detail URL for one genre term. url()-relative, never a
     * hardcoded host.
     */
    public function genreUrl(int $termId): string
    {
        return url('/genres/'.$termId);
    }

    protected function taxonomyId(): int
    {
        return self::GENRE_TAXONOMY_ID;
    }

    protected function logTag(): string
    {
        return 'genres';
    }

    protected function termNoun(): string
    {
        return __('Genre');
    }

    protected function browseParam(): string
    {
        return 'genre';
    }
}
