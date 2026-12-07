<?php

/**
 * TermControllerBase - shared state and helpers for the TermController split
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

namespace AhgTermTaxonomy\Controllers;

use AhgTermTaxonomy\Services\CrossMatchService;
use AhgTermTaxonomy\Services\TermService;
use App\Http\Controllers\Controller;

/**
 * Shared base for the controllers split out of TermController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class TermControllerBase extends Controller
{
    /**
     * Maximum sibling / child rows hydrated for the term-show sidebar tree.
     * The tree is a navigation aid, not a listing - the List tab paginates the
     * full set - so this is a hard cap, matching what the view already drew.
     */
    public const TREE_MAX = 50;

    /**
     * Above this many siblings, skip the sibling query altogether.
     *
     * Ordering siblings alphabetically means MySQL must sort the whole group to
     * return the first 50 - on a 558,715-wide parent that is ~4s, and the 50
     * names it yields are an arbitrary slice of half a million, which is noise
     * rather than navigation. Past this width the view shows the total and
     * points at the List tab instead. (ORDER BY term.id would run in 2ms but
     * gives a meaningless ordering, so the answer is to not draw it at all.)
     */
    public const TREE_WIDE = 1000;

    /**
     * Above this many terms in a taxonomy, skip the prev/next navigation.
     *
     * Any ORDER BY term_i18n.name is a filesort and cannot be indexed away:
     * `name` is varchar(1024) but idx_term_i18n_culture_name_id stores only a
     * 191-char prefix (sub_part=191), and MySQL will not use a prefix index to
     * satisfy an ORDER BY. Confirmed empirically - FORCE INDEX and
     * STRAIGHT_JOIN both leave it at ~3.5s on taxonomy 35 (362,095 terms), and
     * even the bare term_i18n LIMIT 1 with no joins costs 1.5s. Widening the
     * index is not an option: it is a base AtoM table, and utf8mb4 caps an
     * index key at 3072 bytes / 768 chars anyway, short of the column's 1024.
     *
     * So the fix is to not issue the query. Prev/next is a nicety, and its
     * meaning is thin in an alphabetical list of a third of a million terms.
     */
    public const NAV_MAX = 20000;

    /** Largest vocabulary the SKOS export builds in a browser request. */
    public static int $skosMax = 20000;

    protected TermService $termService;

    protected CrossMatchService $crossMatchService;

    public function __construct(TermService $termService, CrossMatchService $crossMatchService)
    {
        $this->termService = $termService;
        $this->crossMatchService = $crossMatchService;
    }
}
