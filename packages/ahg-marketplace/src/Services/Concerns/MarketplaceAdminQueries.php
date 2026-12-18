<?php

/**
 * MarketplaceAdminQueries - marketplace administration queries: dashboard statistics, pending listings and verifications, admin browse lists, sector breakdown and top-item reports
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
use Illuminate\Support\Facades\Schema;

/**
 * marketplace administration queries: dashboard statistics, pending listings and verifications, admin browse lists, sector breakdown and top-item reports
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait MarketplaceAdminQueries
{
    // =========================================================================
    //  ADMIN
    // =========================================================================

    /**
     * Get admin dashboard statistics.
     */
    public function getDashboardStats(?int $sellerId = null): array
    {
        // Site-wide stats (admin dashboard)
        if ($sellerId === null) {
            $now = now();
            return [
                'total_listings'         => DB::table($this->listingTable)->count(),
                'active_listings'        => DB::table($this->listingTable)->where('status', 'active')->count(),
                'pending_listings'       => DB::table($this->listingTable)->where('status', 'pending_review')->count(),
                'total_sellers'          => DB::table($this->sellerTable)->count(),
                'active_sellers'         => DB::table($this->sellerTable)->where('is_active', 1)->count(),
                'unverified_sellers'     => DB::table($this->sellerTable)->where('verification_status', 'unverified')->count(),
                'total_transactions'     => DB::table($this->transactionTable)->count(),
                'pending_transactions'   => DB::table($this->transactionTable)->where('status', 'pending_payment')->count(),
                'total_revenue'          => DB::table($this->transactionTable)->where('payment_status', 'paid')->sum('sale_price') ?? 0,
                'total_commission'       => DB::table($this->transactionTable)->where('payment_status', 'paid')->sum('platform_commission_amount') ?? 0,
                'pending_payouts'        => DB::table($this->payoutTable)->where('status', 'pending')->count(),
                'pending_payout_amount'  => DB::table($this->payoutTable)->where('status', 'pending')->sum('amount') ?? 0,
                'active_auctions'        => DB::table($this->auctionTable)->where('status', 'active')->where('end_time', '>', $now)->count(),
                'flagged_reviews'        => DB::table($this->reviewTable)->where('flagged', 1)->count(),
                'pending_enquiries'      => Schema::hasTable($this->enquiryTable) ? DB::table($this->enquiryTable)->where('status', 'new')->count() : 0,
            ];
        }

        // Seller-scoped stats (seller dashboard).
        // 'sold' is counted from paid transactions (incl. demo gateway) so the
        // dashboard reflects every successful sale even when demo runs leave
        // listings on 'active' for repeat demos.
        $listingCounts = DB::table($this->listingTable)
            ->where('seller_id', $sellerId)
            ->selectRaw('COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as drafts,
                SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as withdrawn', ['draft', 'active', 'published', 'withdrawn'])
            ->first();

        $soldCount = (int) DB::table($this->transactionTable)
            ->where('seller_id', $sellerId)
            ->where('payment_status', 'paid')
            ->distinct()
            ->count('listing_id');

        $demoSoldCount = (int) DB::table($this->transactionTable)
            ->where('seller_id', $sellerId)
            ->where('payment_status', 'paid')
            ->where('payment_gateway', 'demo')
            ->distinct()
            ->count('listing_id');

        $totalRevenue = DB::table($this->transactionTable)
            ->where('seller_id', $sellerId)
            ->where('payment_status', 'paid')
            ->where(function ($q) {
                // Real revenue only - exclude demo-mode transactions
                $q->whereNull('payment_gateway')->orWhere('payment_gateway', '!=', 'demo');
            })
            ->sum('sale_price') ?? 0;

        $pendingOffers = $this->getPendingOfferCount($sellerId);

        $activeAuctions = DB::table($this->auctionTable . ' as a')
            ->join($this->listingTable . ' as l', 'l.id', '=', 'a.listing_id')
            ->where('l.seller_id', $sellerId)
            ->where('a.status', 'active')
            ->where('a.end_time', '>', now())
            ->count();

        $totalEnquiries = Schema::hasTable($this->enquiryTable)
            ? DB::table($this->enquiryTable)
                ->join($this->listingTable . ' as l', 'l.id', '=', $this->enquiryTable . '.listing_id')
                ->where('l.seller_id', $sellerId)
                ->count()
            : 0;

        $totalViews = (int) DB::table($this->listingTable)
            ->where('seller_id', $sellerId)
            ->sum('view_count');

        $totalFavourites = (int) DB::table($this->listingTable)
            ->where('seller_id', $sellerId)
            ->sum('favourite_count');

        return [
            'total_listings'     => (int) ($listingCounts->total ?? 0),
            'draft_listings'     => (int) ($listingCounts->drafts ?? 0),
            'published_listings' => (int) ($listingCounts->published ?? 0),
            'withdrawn_listings' => (int) ($listingCounts->withdrawn ?? 0),
            'sold_listings'      => $soldCount,
            'demo_sold_listings' => $demoSoldCount,
            'total_revenue'      => (float) $totalRevenue,
            'pending_offers'     => $pendingOffers,
            'active_auctions'    => (int) $activeAuctions,
            'total_enquiries'    => (int) $totalEnquiries,
            'total_views'        => $totalViews,
            'total_favourites'   => $totalFavourites,
        ];
    }

    /**
     * Get listings pending admin review.
     */
    public function getPendingListings(int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->listingTable . ' as l')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select('l.*', 's.display_name as seller_name')
            ->where('l.status', 'pending_review');

        $total = $query->count();
        $items = $query->orderBy('l.created_at', 'ASC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get sellers pending verification.
     */
    public function getPendingSellerVerifications(int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->sellerTable)
            ->where('verification_status', 'unverified')
            ->where('is_active', 1);

        $total = $query->count();
        $items = $query->orderBy('created_at', 'ASC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get all transactions for admin view with filters.
     */
    public function getAdminTransactions(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->select('t.*', 'l.title', 's.display_name as seller_name');

        if (!empty($filters['status'])) {
            $query->where('t.status', $filters['status']);
        }
        if (!empty($filters['payment_status'])) {
            $query->where('t.payment_status', $filters['payment_status']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('t.transaction_number', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('l.title', 'LIKE', '%' . $filters['search'] . '%');
            });
        }

        $total = $query->count();
        $items = $query->orderBy('t.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get all payouts for admin view with filters.
     */
    public function getAdminPayouts(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->payoutTable . ' as p')
            ->join($this->sellerTable . ' as s', 'p.seller_id', '=', 's.id')
            ->select('p.*', 's.display_name as seller_name');

        if (!empty($filters['status'])) {
            $query->where('p.status', $filters['status']);
        }

        $total = $query->count();
        $items = $query->orderBy('p.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get all reviews for admin moderation with filters.
     */
    public function getAdminReviews(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->reviewTable . ' as r')
            ->leftJoin($this->sellerTable . ' as s', 'r.reviewed_seller_id', '=', 's.id')
            ->select('r.*', 's.display_name as seller_name');

        if (!empty($filters['flagged'])) {
            $query->where('r.flagged', 1);
        }
        if (isset($filters['is_visible'])) {
            $query->where('r.is_visible', $filters['is_visible']);
        }

        $total = $query->count();
        $items = $query->orderBy('r.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get all sellers for admin view with filters.
     */
    public function getAdminSellers(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->sellerTable);

        if (!empty($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }
        if (!empty($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('display_name', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'LIKE', '%' . $filters['search'] . '%');
            });
        }

        $total = $query->count();
        $items = $query->orderBy('created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    // =========================================================================
    //  ADMIN BROWSE HELPERS (Phase X.1.1)
    //
    //  These methods back the marketplace admin list pages. Each returns an array
    //  with shape `['items' => Collection, 'total' => int]`. They honour the same
    //  filter conventions as `getListings()` but expose draft/suspended/all statuses
    //  since admins need to see every row regardless of lifecycle.
    // =========================================================================

    /**
     * Admin listings list - shows all statuses including drafts/suspended/withdrawn.
     *
     * @param array{status?:string, sector?:string, search?:string} $filters
     * @return array{items: \Illuminate\Support\Collection, total: int}
     */
    public function adminBrowseListings(array $filters = [], int $limit = 30, int $offset = 0): array
    {
        $q = DB::table($this->listingTable . ' as l')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select(
                'l.*',
                's.display_name as seller_name',
                's.slug as seller_slug'
            );

        if (!empty($filters['status'])) {
            $q->where('l.status', $filters['status']);
        }
        if (!empty($filters['sector'])) {
            $q->where('l.sector', $filters['sector']);
        }
        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $q->where(function ($w) use ($term) {
                $w->where('l.title', 'like', $term)
                  ->orWhere('l.listing_number', 'like', $term)
                  ->orWhere('s.display_name', 'like', $term);
            });
        }

        $total = (clone $q)->count();
        $items = $q->orderByDesc('l.created_at')->limit($limit)->offset($offset)->get();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Admin sellers list.
     *
     * @param array{verification_status?:string, search?:string} $filters
     * @return array{items: \Illuminate\Support\Collection, total: int}
     */
    public function adminBrowseSellers(array $filters = [], int $limit = 30, int $offset = 0): array
    {
        $q = DB::table($this->sellerTable . ' as s')
            ->select(
                's.*',
                DB::raw('(SELECT COUNT(*) FROM ' . $this->transactionTable . ' t WHERE t.seller_id = s.id AND t.status = "completed") as total_sales'),
                DB::raw('(SELECT COALESCE(SUM(seller_amount), 0) FROM ' . $this->transactionTable . ' t WHERE t.seller_id = s.id AND t.status = "completed") as total_revenue')
            );

        if (!empty($filters['verification_status'])) {
            $q->where('s.verification_status', $filters['verification_status']);
        }
        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $q->where(function ($w) use ($term) {
                $w->where('s.display_name', 'like', $term)
                  ->orWhere('s.email', 'like', $term)
                  ->orWhere('s.slug', 'like', $term);
            });
        }

        $total = (clone $q)->count();
        $items = $q->orderByDesc('s.created_at')->limit($limit)->offset($offset)->get();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Admin transactions list.
     *
     * @param array{status?:string, payment_status?:string, search?:string} $filters
     * @return array{items: \Illuminate\Support\Collection, total: int}
     */
    public function adminBrowseTransactions(array $filters = [], int $limit = 30, int $offset = 0): array
    {
        $q = DB::table($this->transactionTable . ' as t')
            ->leftJoin($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->leftJoin('user as b', 't.buyer_id', '=', 'b.id')
            ->select(
                't.*',
                'l.title',
                'l.slug as listing_slug',
                's.display_name as seller_name',
                DB::raw('COALESCE(b.username, CONCAT("Buyer #", t.buyer_id)) as buyer_name')
            );

        if (!empty($filters['status'])) {
            $q->where('t.status', $filters['status']);
        }
        if (!empty($filters['payment_status'])) {
            $q->where('t.payment_status', $filters['payment_status']);
        }
        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $q->where(function ($w) use ($term) {
                $w->where('t.transaction_number', 'like', $term)
                  ->orWhere('s.display_name', 'like', $term)
                  ->orWhere('l.title', 'like', $term);
            });
        }

        $total = (clone $q)->count();
        $items = $q->orderByDesc('t.created_at')->limit($limit)->offset($offset)->get();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Admin payouts list.
     *
     * @param array{status?:string} $filters
     * @return array{items: \Illuminate\Support\Collection, total: int}
     */
    public function adminBrowsePayouts(array $filters = [], int $limit = 30, int $offset = 0): array
    {
        $q = DB::table($this->payoutTable . ' as p')
            ->leftJoin($this->sellerTable . ' as s', 'p.seller_id', '=', 's.id')
            ->select(
                'p.*',
                's.display_name as seller_name',
                's.slug as seller_slug'
            );

        if (!empty($filters['status'])) {
            $q->where('p.status', $filters['status']);
        }

        $total = (clone $q)->count();
        $items = $q->orderByDesc('p.created_at')->limit($limit)->offset($offset)->get();

        return ['items' => $items, 'total' => $total];
    }

    // =========================================================================
    //  ADMIN DASHBOARD AGGREGATORS (Phase X.1.2)
    // =========================================================================

    /**
     * Top-level counts + alert badges for the marketplace admin dashboard.
     *
     * @return array<string,int|float>
     */
    public function getAdminDashboardStats(): array
    {
        return [
            'totalSellers'        => (int) DB::table($this->sellerTable)->count(),
            'totalListings'       => (int) DB::table($this->listingTable)->count(),
            'totalTransactions'   => (int) DB::table($this->transactionTable)->count(),
            'totalRevenue'        => (float) DB::table($this->transactionTable)
                                        ->where('status', 'completed')
                                        ->sum('grand_total'),
            'pendingListings'     => (int) DB::table($this->listingTable)
                                        ->where('status', 'pending_review')->count(),
            'unverifiedSellers'   => (int) DB::table($this->sellerTable)
                                        ->where('verification_status', 'unverified')->count(),
            'pendingPayoutsCount' => (int) DB::table($this->payoutTable)
                                        ->where('status', 'pending')->count(),
            'totalCommission'     => (float) DB::table($this->transactionTable)
                                        ->where('status', 'completed')
                                        ->sum('platform_commission_amount'),
        ];
    }

    /**
     * Most recent N completed-or-pending transactions with listing + seller joined.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAdminRecentTransactions(int $limit = 5): \Illuminate\Support\Collection
    {
        return DB::table($this->transactionTable . ' as t')
            ->leftJoin($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->leftJoin('user as b', 't.buyer_id', '=', 'b.id')
            ->select(
                't.*',
                'l.title',
                'l.slug as listing_slug',
                's.display_name as seller_name',
                DB::raw('COALESCE(b.username, CONCAT("Buyer #", t.buyer_id)) as buyer_name')
            )
            ->orderByDesc('t.created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Count of sold listings grouped by sector - for the seller dashboard's sector pie.
     *
     * @return \Illuminate\Support\Collection each row has: sector, total
     */
    public function getSectorBreakdown(?int $sellerId = null): \Illuminate\Support\Collection
    {
        $q = DB::table($this->listingTable . ' as l')
            ->join($this->transactionTable . ' as t', 't.listing_id', '=', 'l.id')
            ->where('t.status', 'completed')
            ->select('l.sector', DB::raw('COUNT(*) as total'))
            ->groupBy('l.sector')
            ->orderByDesc('total');

        if ($sellerId !== null) {
            $q->where('l.seller_id', $sellerId);
        }

        return $q->get();
    }

    /**
     * Top items by completed-sale count (global or scoped to a seller).
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTopItemsBySales(int $limit = 10): \Illuminate\Support\Collection
    {
        return DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->where('t.status', 'completed')
            ->select(
                'l.id',
                'l.title',
                'l.slug',
                'l.featured_image_path',
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('SUM(t.grand_total) as total_revenue'),
                't.currency'
            )
            ->groupBy('l.id', 'l.title', 'l.slug', 'l.featured_image_path', 't.currency')
            ->orderByDesc('sales_count')
            ->limit($limit)
            ->get();
    }

    /**
     * Total listing views and favourites across one seller's listings.
     *
     * @return object with total_views, total_favourites
     */
    public function getSellerListingTotals(int $sellerId): object
    {
        return DB::table($this->listingTable)
            ->where('seller_id', $sellerId)
            ->selectRaw('COALESCE(SUM(view_count), 0) as total_views, COALESCE(SUM(favourite_count), 0) as total_favourites')
            ->first();
    }

    /**
     * Top listings by view_count for a specific seller.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTopListingsByViews(int $sellerId, int $limit = 10): \Illuminate\Support\Collection
    {
        return DB::table($this->listingTable)
            ->where('seller_id', $sellerId)
            ->orderByDesc('view_count')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'view_count', 'featured_image_path']);
    }

    /**
     * Top sellers by completed-sale revenue.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTopSellersByRevenue(int $limit = 10): \Illuminate\Support\Collection
    {
        return DB::table($this->transactionTable . ' as t')
            ->join($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->where('t.status', 'completed')
            ->select(
                's.id',
                's.display_name',
                's.slug',
                's.avatar_path',
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('SUM(t.grand_total) as total_revenue'),
                't.currency'
            )
            ->groupBy('s.id', 's.display_name', 's.slug', 's.avatar_path', 't.currency')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get();
    }

    /**
     * Top listings by completed-sale count for a specific seller.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTopSellingListings(int $sellerId, int $limit = 10): \Illuminate\Support\Collection
    {
        return DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->where('l.seller_id', $sellerId)
            ->where('t.status', 'completed')
            ->select(
                'l.id',
                'l.title',
                'l.slug',
                'l.featured_image_path',
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('SUM(t.seller_amount) as total_earned'),
                't.currency'
            )
            ->groupBy('l.id', 'l.title', 'l.slug', 'l.featured_image_path', 't.currency')
            ->orderByDesc('sales_count')
            ->limit($limit)
            ->get();
    }

    /**
     * Admin reviews moderation list.
     *
     * @param array{flagged?:int, is_visible?:int} $filters
     * @return array{items: \Illuminate\Support\Collection, total: int}
     */
    public function adminBrowseReviews(array $filters = [], int $limit = 30, int $offset = 0): array
    {
        $q = DB::table($this->reviewTable . ' as r')
            ->leftJoin($this->sellerTable . ' as s', 'r.reviewed_seller_id', '=', 's.id')
            ->leftJoin('user as u', 'r.reviewer_id', '=', 'u.id')
            ->select(
                'r.*',
                's.display_name as seller_name',
                DB::raw('COALESCE(u.username, CONCAT("Reviewer #", r.reviewer_id)) as reviewer_name'),
                'r.flagged as is_flagged'
            );

        if (!empty($filters['flagged'])) {
            $q->where('r.flagged', 1);
        }
        if (isset($filters['is_visible']) && $filters['is_visible'] !== '') {
            $q->where('r.is_visible', (int) $filters['is_visible']);
        }

        $total = (clone $q)->count();
        $items = $q->orderByDesc('r.created_at')->limit($limit)->offset($offset)->get();

        return ['items' => $items, 'total' => $total];
    }
}
