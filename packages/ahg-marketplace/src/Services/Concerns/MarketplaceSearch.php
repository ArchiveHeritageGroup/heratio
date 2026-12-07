<?php

/**
 * MarketplaceSearch - marketplace search: listing search, autocomplete, popular searches, search filters and facet counts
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

namespace AhgMarketplace\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * marketplace search: listing search, autocomplete, popular searches, search filters and facet counts
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait MarketplaceSearch
{
    /**
     * Get facet counts for active listings (sectors, types, conditions).
     */
    public function getFacetCounts(array $filters = []): array
    {
        $query = DB::table($this->listingTable)->where('status', 'active');

        if (!empty($filters['sector'])) {
            if (is_array($filters['sector'])) {
                $query->whereIn('sector', $filters['sector']);
            } else {
                $query->where('sector', $filters['sector']);
            }
        }

        $sectors    = (clone $query)->selectRaw("sector, COUNT(*) as cnt")->groupBy('sector')->pluck('cnt', 'sector')->all();
        $types      = (clone $query)->selectRaw("listing_type, COUNT(*) as cnt")->groupBy('listing_type')->pluck('cnt', 'listing_type')->all();
        $conditions = (clone $query)->whereNotNull('condition_rating')->selectRaw("condition_rating, COUNT(*) as cnt")->groupBy('condition_rating')->pluck('cnt', 'condition_rating')->all();

        return [
            'sectors'       => $sectors,
            'listing_types' => $types,
            'conditions'    => $conditions,
        ];
    }

    // =========================================================================
    //  SEARCH
    // =========================================================================

    /**
     * Full-text search for listings with filters.
     */
    public function searchListings(string $query, array $filters = [], int $limit = 24, int $offset = 0): array
    {
        $query = trim($query);
        if (empty($query)) {
            return ['items' => [], 'total' => 0, 'query' => '', 'facets' => []];
        }

        $filters['search'] = $query;

        $dbQuery = DB::table($this->listingTable . ' as l')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select('l.*', 's.display_name as seller_name', 's.slug as seller_slug', 's.average_rating as seller_rating', 's.verification_status as seller_verified')
            ->where('l.status', 'active');

        $this->applyListingFilters($dbQuery, $filters);

        $total = $dbQuery->count();

        $sort = $filters['sort'] ?? 'newest';
        switch ($sort) {
            case 'price_asc':
                $dbQuery->orderBy('l.price', 'ASC');
                break;
            case 'price_desc':
                $dbQuery->orderBy('l.price', 'DESC');
                break;
            case 'popular':
                $dbQuery->orderBy('l.view_count', 'DESC');
                break;
            case 'newest':
            default:
                $dbQuery->orderBy('l.listed_at', 'DESC');
                break;
        }

        $items = $dbQuery->limit($limit)->offset($offset)->get()->all();

        // Get facets scoped to the search
        $facets = $this->getFacetCounts(['search' => $query]);

        return [
            'items'  => $items,
            'total'  => $total,
            'query'  => $query,
            'facets' => $facets,
        ];
    }

    /**
     * Autocomplete suggestions for search.
     */
    public function getAutocompleteSuggestions(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if (strlen($query) < 2) {
            return [];
        }

        // Search listings
        $listings = DB::table($this->listingTable)
            ->where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', '%' . $query . '%')
                  ->orWhere('artist_name', 'LIKE', '%' . $query . '%');
            })
            ->select('id', 'title', 'slug', 'artist_name', 'featured_image_path', 'price', 'currency', 'listing_type')
            ->orderByRaw("CASE WHEN title LIKE ? THEN 0 ELSE 1 END", [$query . '%'])
            ->limit($limit)
            ->get()
            ->all();

        $suggestions = [];
        foreach ($listings as $listing) {
            $suggestions[] = [
                'id'       => $listing->id,
                'title'    => $listing->title,
                'slug'     => $listing->slug,
                'artist'   => $listing->artist_name,
                'image'    => $listing->featured_image_path,
                'price'    => $listing->price,
                'currency' => $listing->currency,
                'type'     => $listing->listing_type,
            ];
        }

        // Also search sellers
        $sellers = DB::table($this->sellerTable)
            ->where('is_active', 1)
            ->where('display_name', 'LIKE', '%' . $query . '%')
            ->select('id', 'display_name', 'slug', 'avatar_path', 'seller_type')
            ->limit(3)
            ->get()
            ->all();

        foreach ($sellers as $seller) {
            $suggestions[] = [
                'id'          => $seller->id,
                'title'       => $seller->display_name,
                'slug'        => $seller->slug,
                'artist'      => null,
                'image'       => $seller->avatar_path,
                'price'       => null,
                'currency'    => null,
                'type'        => 'seller',
                'seller_type' => $seller->seller_type,
            ];
        }

        return $suggestions;
    }

    /**
     * Get popular search terms (sectors and artists).
     */
    public function getPopularSearches(int $limit = 10): array
    {
        $sectors = DB::table($this->listingTable)
            ->where('status', 'active')
            ->selectRaw("sector, COUNT(*) as cnt")
            ->groupBy('sector')
            ->orderBy('cnt', 'DESC')
            ->limit($limit)
            ->get()
            ->all();

        $popular = [];
        foreach ($sectors as $sector) {
            $popular[] = [
                'term'  => ucfirst($sector->sector),
                'count' => $sector->cnt,
                'type'  => 'sector',
            ];
        }

        $artists = DB::table($this->listingTable)
            ->where('status', 'active')
            ->whereNotNull('artist_name')
            ->where('artist_name', '!=', '')
            ->selectRaw("artist_name, COUNT(*) as cnt")
            ->groupBy('artist_name')
            ->orderBy('cnt', 'DESC')
            ->limit(5)
            ->get()
            ->all();

        foreach ($artists as $artist) {
            $popular[] = [
                'term'  => $artist->artist_name,
                'count' => $artist->cnt,
                'type'  => 'artist',
            ];
        }

        usort($popular, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        return array_slice($popular, 0, $limit);
    }

    /**
     * Build search filters from request parameters.
     */
    public function buildSearchFilters(array $params): array
    {
        $filters = [];

        if (!empty($params['sector'])) {
            $filters['sector'] = $params['sector'];
        }
        if (!empty($params['category_id'])) {
            $filters['category_id'] = (int) $params['category_id'];
        }
        if (!empty($params['listing_type'])) {
            $filters['listing_type'] = $params['listing_type'];
        }
        if (!empty($params['seller_id'])) {
            $filters['seller_id'] = (int) $params['seller_id'];
        }
        if (isset($params['price_min']) && is_numeric($params['price_min'])) {
            $filters['price_min'] = (float) $params['price_min'];
        }
        if (isset($params['price_max']) && is_numeric($params['price_max'])) {
            $filters['price_max'] = (float) $params['price_max'];
        }
        if (!empty($params['condition_rating'])) {
            $filters['condition_rating'] = $params['condition_rating'];
        }
        if (!empty($params['medium'])) {
            $filters['medium'] = $params['medium'];
        }
        if (!empty($params['country'])) {
            $filters['country'] = $params['country'];
        }
        if (isset($params['is_digital'])) {
            $filters['is_digital'] = (int) $params['is_digital'];
        }
        if (!empty($params['sort'])) {
            $filters['sort'] = $params['sort'];
        }
        // favourites_only=1 + the user_id come from the controller; the service
        // only acts on it when both are present, so anonymous browse stays safe.
        if (!empty($params['favourites_only_user_id'])) {
            $filters['favourites_only_user_id'] = (int) $params['favourites_only_user_id'];
        }

        return $filters;
    }
}
