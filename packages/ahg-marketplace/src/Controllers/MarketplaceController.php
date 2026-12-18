<?php

/**
 * MarketplaceController - public marketplace pages: browse, search, listing, category, sector, featured, auctions, collections and seller profiles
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

namespace AhgMarketplace\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * public marketplace pages: browse, search, listing, category, sector, featured, auctions, collections and seller profiles
 *
 * Split out of MarketplaceController (shared code in MarketplaceControllerBase).
 */
class MarketplaceController extends MarketplaceControllerBase
{
    // ═══════════════════════════════════════════════════════════════════
    //  PUBLIC BROWSE METHODS
    // ═══════════════════════════════════════════════════════════════════

    public function browse(Request $request)
    {
        // ?favourites=1 restricts the grid to listings the current user has hearted.
        // Anonymous + flag absent both fall through to a normal browse.
        $favouritesOnly = $request->boolean('favourites') && Auth::check();
        $filters = $this->service->buildSearchFilters([
            'sector' => $request->input('sector'),
            'category_id' => $request->input('category_id'),
            'listing_type' => $request->input('listing_type'),
            'price_min' => $request->input('price_min'),
            'price_max' => $request->input('price_max'),
            'condition_rating' => $request->input('condition_rating'),
            'medium' => $request->input('medium'),
            'country' => $request->input('country'),
            'is_digital' => $request->input('is_digital'),
            'sort' => $request->input('sort'),
            'favourites_only_user_id' => $favouritesOnly ? (int) Auth::id() : null,
        ]);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;

        $results = $this->service->getListings($filters, $page, $limit);
        $facets = $this->service->getFacetCounts($filters);

        $listingIdsOnPage = array_map(fn($l) => (int) $l->id, $results['items']);
        $favouritedIds = Auth::id()
            ? $this->service->getFavouritedListingIds((int) Auth::id(), $listingIdsOnPage)
            : [];
        $cartListingIds = Auth::id()
            ? app(\AhgCart\Services\CartService::class)->getCartListingIds((int) Auth::id(), $listingIdsOnPage)
            : [];

        $sectorFilter = !empty($filters['sector']) ? $filters['sector'] : null;
        $categories = method_exists($this->service, 'getCategories')
            ? $this->service->getCategories($sectorFilter)
            : collect();
        $sectors = ['gallery', 'museum', 'archive', 'library', 'dam'];

        return view('marketplace::browse', [
            'listings' => $results['items'],
            'total' => $results['total'],
            'filters' => $filters,
            'facets' => $facets,
            'page' => $page,
            'limit' => $limit,
            'sectors' => $sectors,
            'categories' => $categories,
            'favouritedIds' => $favouritedIds,
            'cartListingIds' => $cartListingIds,
            'favouritesOnly' => $favouritesOnly,
        ]);
    }

    public function search(Request $request)
    {
        $query = trim($request->input('query', ''));

        $filters = $this->service->buildSearchFilters([
            'sector' => $request->input('sector'),
            'category_id' => $request->input('category_id'),
            'listing_type' => $request->input('listing_type'),
            'price_min' => $request->input('price_min'),
            'price_max' => $request->input('price_max'),
            'condition_rating' => $request->input('condition_rating'),
            'medium' => $request->input('medium'),
            'country' => $request->input('country'),
            'is_digital' => $request->input('is_digital'),
            'sort' => $request->input('sort'),
        ]);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;

        // Use getListings() with the query folded into filters; the service does not expose a
        // dedicated full-text search method yet, so free-text matching is done via the `q` filter
        // inside buildSearchFilters() / applyListingFilters().
        if (!empty($query)) {
            $filters['q'] = $query;
        }

        $results = $this->service->getListings($filters, $page, $limit);
        $facets = $this->service->getFacetCounts($filters);

        return view('marketplace::search', [
            'results' => $results['items'],
            'total' => $results['total'],
            'query' => $query,
            'filters' => $filters,
            'facets' => $facets,
            'page' => $page,
        ]);
    }

    public function listing(Request $request)
    {
        $slug = $request->input('slug');
        if (empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        $seller = $this->service->getSellerById($listing->seller_id);
        $images = $this->service->getListingImages($listing->id);

        // Auction details
        $auction = null;
        if ($listing->listing_type === 'auction') {
            $auction = $this->service->getAuctionForListing($listing->id);
        }

        $currencies = $this->service->getCurrencies();

        // User-specific checks
        $isFollowing = false;
        $isFavourited = false;
        if (Auth::check()) {
            $userId = (int) Auth::id();
            $isFollowing = $this->service->isFollowing($userId, $listing->seller_id);
            $isFavourited = $this->service->isFavourited($userId, $listing->id);
        }

        // Related listings
        $relatedListings = $this->service->getRelatedListings($listing, 4);

        return view('marketplace::listing', compact(
            'listing',
            'seller',
            'images',
            'auction',
            'currencies',
            'isFollowing',
            'isFavourited',
            'relatedListings',
        ));
    }

    public function category(Request $request)
    {
        $sector = $request->input('sector');
        $slug = $request->input('slug');

        if (empty($sector) || empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $validSectors = ['gallery', 'museum', 'archive', 'library', 'dam'];
        if (!in_array($sector, $validSectors, true)) {
            abort(404);
        }

        $category = $this->service->getCategoryBySlug($sector, $slug);
        if (!$category) {
            abort(404);
        }

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $sort = $request->input('sort', 'newest');

        $results = $this->service->getListings(
            ['sector' => $sector, 'category_id' => $category->id, 'sort' => $sort],
            $page,
            $limit
        );

        return view('marketplace::category', [
            'category' => $category,
            'sector' => $sector,
            'listings' => $results['items'],
            'total' => $results['total'],
            'page' => $page,
        ]);
    }

    public function sector(Request $request)
    {
        $sector = $request->input('sector');
        $validSectors = ['gallery', 'museum', 'archive', 'library', 'dam'];

        // No sector selected → redirect to the browse page which has sector filters.
        if (empty($sector)) {
            return redirect()->route('ahgmarketplace.browse');
        }
        if (!in_array($sector, $validSectors, true)) {
            abort(404);
        }

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $sort = $request->input('sort', 'newest');

        $results = $this->service->getListings(['sector' => $sector, 'sort' => $sort], $page, $limit);
        $categories = $this->service->getCategories($sector);

        $favouritedIds = Auth::id()
            ? $this->service->getFavouritedListingIds((int) Auth::id(), array_map(fn($l) => (int) $l->id, $results['items']))
            : [];

        return view('marketplace::sector', [
            'sector' => $sector,
            'listings' => $results['items'],
            'total' => $results['total'],
            'categories' => $categories,
            'page' => $page,
            'favouritedIds' => $favouritedIds,
        ]);
    }

    public function featured(Request $request)
    {
        $featuredListings = $this->service->getFeaturedListings(12);
        $featuredCollections = $this->service->getFeaturedCollections(6);

        return view('marketplace::featured', compact('featuredListings', 'featuredCollections'));
    }

    public function auctionBrowse(Request $request)
    {
        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $offset = ($page - 1) * $limit;

        $results = $this->service->getActiveAuctions([], $limit, $offset);
        $endingSoon = $this->service->getAuctionsEndingSoon(60);

        return view('marketplace::auction-browse', [
            'auctions' => $results['items'],
            'total' => $results['total'],
            'endingSoon' => $endingSoon,
            'page' => $page,
        ]);
    }

    public function collection(Request $request)
    {
        // Seller pages link by slug, the featured page by id.
        $slug = (string) $request->input('slug', '');
        $id = (int) $request->input('id', 0);
        if ($slug === '' && $id < 1) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $data = $slug !== '' ? $this->service->getCollectionBySlug($slug) : $this->service->getCollection($id);
        if (!$data) {
            abort(404);
        }

        // Only show public collections to visitors unless owner. Collections made
        // from the seller area carry no created_by, so the owning seller counts too.
        if (!$data['collection']->is_public) {
            $allowed = false;
            if (Auth::check()) {
                $createdBy = $data['collection']->created_by ?? null;
                $ownSeller = $this->service->getSellerByUserId((int) Auth::id());
                $allowed = ($createdBy && $createdBy == Auth::id())
                    || ($ownSeller && (int) $ownSeller->id === (int) ($data['collection']->seller_id ?? 0));
            }
            if (!$allowed) {
                abort(404);
            }
        }

        return view('marketplace::collection', [
            'collection' => $data['collection'],
            'items' => $data['items'],
        ]);
    }

    public function seller(Request $request)
    {
        $slug = $request->input('slug');
        if (empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $seller = $this->service->getSellerBySlug($slug);
        if (!$seller) {
            abort(404);
        }

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;

        $listingsResult = $this->service->getListings(['seller_id' => $seller->id, 'sort' => 'newest'], $page, $limit);
        $reviewsResult = $this->service->getSellerReviews($seller->id, 10, 0);
        $ratingStats = $this->service->getRatingStats($seller->id);
        $collections = $this->service->getSellerPublicCollections($seller->id);
        $followerCount = $this->service->getFollowerCount($seller->id);

        $isFollowing = false;
        if (Auth::check()) {
            $isFollowing = $this->service->isFollowing((int) Auth::id(), $seller->id);
        }

        return view('marketplace::seller', [
            'seller' => $seller,
            'listings' => $listingsResult['items'],
            'total' => $listingsResult['total'],
            'page' => $page,
            'reviews' => $reviewsResult['items'],
            'reviewCount' => $reviewsResult['total'],
            'ratingStats' => $ratingStats,
            'collections' => $collections,
            'followerCount' => $followerCount,
            'isFollowing' => $isFollowing,
        ]);
    }
}
