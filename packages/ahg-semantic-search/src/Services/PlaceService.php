<?php

/**
 * PlaceService - the read-only data layer behind the public "Browse by place"
 * discovery surface (the geography slice; sibling of the "Explore by theme"
 * subject slice in ThemeService).
 *
 * A place is a geographic access point in the catalogue: the place terms
 * (taxonomy 42) that the most PUBLISHED records are ABOUT are the collection's
 * busiest places. This service surfaces them as "ways into the collection by
 * geography":
 *
 *   - topPlaces()        - the busiest place terms by published-record count
 *                          (one cheap bounded GROUP BY aggregate over
 *                          object_term_relation -> term, gated to published
 *                          records, root excluded), each with its count.
 *   - placeList()        - the same compact list for the machine-readable .json
 *                          twin (id, label, count only).
 *   - place()            - one place: its label + scope note + a paginated,
 *                          bounded list of the published records about it.
 *
 * It is STRICTLY read-only. It never writes, never ALTERs, never calls AI, and
 * adds no table - it is a cheap aggregate VIEW over the existing taxonomy
 * (term / term_i18n / object_term_relation) and the publication-status table.
 * Every path is Schema::hasTable-guarded and wrapped so a missing table degrades
 * to an empty result rather than a 500. International, jurisdiction-neutral: the
 * place names come entirely from the data; no geography is hardcoded and there is
 * no country default.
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

class PlaceService extends PublishedTermService
{
    /** Place taxonomy id - the geographic access points of the collection. */
    public const PLACE_TAXONOMY_ID = 42;

    /** Hard ceiling on how many places the landing aggregate ever returns. */
    public const MAX_PLACES = 120;

    /** Default places shown on the landing cloud. */
    public const DEFAULT_PLACES = 80;

    /**
     * The busiest place terms by PUBLISHED-record count - the collection's
     * geographic "ways in", capped at MAX_PLACES. Read-only; never throws -
     * degrades to [].
     *
     * @param  int  $limit  how many places to return (clamped 1..MAX_PLACES)
     * @return array<int,array{term_id:int,label:string,record_count:int,url:string,browse_url:string}>
     */
    public function topPlaces(int $limit = self::DEFAULT_PLACES): array
    {
        return array_map(fn ($g) => $g + [
            'url' => $this->placeUrl($g['term_id']),
            'browse_url' => $this->browseUrl($g['term_id']),
        ], $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_PLACES, 'aggregate')));
    }

    /**
     * A compact place list for the machine-readable .json twin: id, label and
     * published-record count only. Read-only; never throws - degrades to [].
     *
     * @return array<int,array{term_id:int,label:string,record_count:int}>
     */
    public function placeList(int $limit = self::MAX_PLACES): array
    {
        return $this->labelledCounts($this->publishedTermCounts($limit, self::MAX_PLACES, 'aggregate'));
    }

    /**
     * One place in full: label + scope note, total published-record count and a
     * bounded page of its published records. Null when the term is missing, is
     * not a place term, or has no published records. Read-only; never throws.
     *
     * @return array<string,mixed>|null
     */
    public function place(int $termId, int $page = 1, int $perPage = self::PER_PAGE): ?array
    {
        return $this->termDetail($termId, $page, $perPage, 'place');
    }

    /**
     * The public per-place detail URL for one place term. url()-relative, never a
     * hardcoded host.
     */
    public function placeUrl(int $termId): string
    {
        return url('/places/'.$termId);
    }

    protected function taxonomyId(): int
    {
        return self::PLACE_TAXONOMY_ID;
    }

    protected function logTag(): string
    {
        return 'places';
    }

    protected function termNoun(): string
    {
        return __('Place');
    }

    protected function browseParam(): string
    {
        return 'place';
    }
}
