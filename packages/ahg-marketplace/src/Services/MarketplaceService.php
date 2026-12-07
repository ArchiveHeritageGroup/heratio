<?php

/**
 * MarketplaceService - Service for Heratio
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



namespace AhgMarketplace\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgMarketplace\Services\Concerns\ManagesListingImages;
use AhgMarketplace\Services\Concerns\ManagesAuctions;
use AhgMarketplace\Services\Concerns\ManagesOffers;
use AhgMarketplace\Services\Concerns\ManagesTransactions;
use AhgMarketplace\Services\Concerns\ManagesPayouts;
use AhgMarketplace\Services\Concerns\ManagesLicencesAndReservations;
use AhgMarketplace\Services\Concerns\ManagesSellers;
use AhgMarketplace\Services\Concerns\ManagesReviewsAndEnquiries;
use AhgMarketplace\Services\Concerns\ManagesCollections;
use AhgMarketplace\Services\Concerns\ManagesCatalogueSettings;
use AhgMarketplace\Services\Concerns\MarketplaceSearch;
use AhgMarketplace\Services\Concerns\MarketplaceAdminQueries;

class MarketplaceService
{
    use MarketplaceAdminQueries;
    use MarketplaceSearch;
    use ManagesCatalogueSettings;
    use ManagesCollections;
    use ManagesReviewsAndEnquiries;
    use ManagesSellers;
    use ManagesLicencesAndReservations;
    use ManagesPayouts;
    use ManagesTransactions;
    use ManagesOffers;
    use ManagesAuctions;
    use ManagesListingImages;

    // =========================================================================
    // Table Names
    // =========================================================================

    protected string $listingTable       = 'marketplace_listing';
    protected string $imageTable         = 'marketplace_listing_image';
    protected string $sellerTable        = 'marketplace_seller';
    protected string $auctionTable       = 'marketplace_auction';
    protected string $bidTable           = 'marketplace_bid';
    protected string $offerTable         = 'marketplace_offer';
    protected string $transactionTable   = 'marketplace_transaction';
    protected string $payoutTable        = 'marketplace_payout';
    protected string $reviewTable        = 'marketplace_review';
    protected string $collectionTable    = 'marketplace_collection';
    protected string $collectionItemTable = 'marketplace_collection_item';
    protected string $enquiryTable       = 'marketplace_enquiry';
    protected string $followTable        = 'marketplace_follow';
    protected string $settingsTable      = 'marketplace_settings';
    protected string $currencyTable      = 'marketplace_currency';
    protected string $categoryTable      = 'marketplace_category';
    protected string $favouriteTable     = 'marketplace_favourite';

    // =========================================================================
    // Table Availability Check
    // =========================================================================

    /**
     * Verify that all required marketplace tables exist.
     */
    public function tablesExist(): bool
    {
        return Schema::hasTable($this->listingTable)
            && Schema::hasTable($this->sellerTable)
            && Schema::hasTable($this->settingsTable);
    }

    // =========================================================================
    //  LISTINGS
    // =========================================================================

    /**
     * Browse listings with filters, pagination, and sorting.
     */
    public function getListings(array $filters = [], int $page = 1, int $limit = 24): array
    {
        $offset = ($page - 1) * $limit;
        $sort = $filters['sort'] ?? 'newest';

        $query = DB::table($this->listingTable . ' as l')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select(
                'l.*',
                's.display_name as seller_name',
                's.slug as seller_slug',
                's.average_rating as seller_rating',
                's.verification_status as seller_verified',
                DB::raw('EXISTS(SELECT 1 FROM object_3d_model m WHERE m.object_id = l.information_object_id) AS has_3d')
            );

        // Only active listings for public browse unless overridden
        if (!isset($filters['include_all_statuses'])) {
            $query->where('l.status', 'active');
        }

        $this->applyListingFilters($query, $filters);

        $total = $query->count();

        switch ($sort) {
            case 'price_asc':
                $query->orderBy('l.price', 'ASC');
                break;
            case 'price_desc':
                $query->orderBy('l.price', 'DESC');
                break;
            case 'popular':
                $query->orderBy('l.view_count', 'DESC');
                break;
            case 'ending_soon':
                $query->orderBy('l.expires_at', 'ASC');
                break;
            case 'oldest':
                $query->orderBy('l.listed_at', 'ASC');
                break;
            case 'newest':
            default:
                $query->orderBy('l.listed_at', 'DESC');
                break;
        }

        $items = $query->limit($limit)->offset($offset)->get()->all();

        return [
            'items' => $items,
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'pages' => $total > 0 ? (int) ceil($total / $limit) : 1,
        ];
    }

    /**
     * Get a single listing by ID, incrementing view count.
     */
    public function getListing(int $id): ?object
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if ($listing) {
            DB::table($this->listingTable)->where('id', $id)->increment('view_count');
        }

        return $listing;
    }

    /**
     * Get a single listing by slug, incrementing view count.
     */
    public function getListingBySlug(string $slug): ?object
    {
        $listing = DB::table($this->listingTable)->where('slug', $slug)->first();
        if (! $listing) {
            return null;
        }

        // The public detail page must not expose non-active listings (draft /
        // pending_review / withdrawn / rejected) - consistent with the storefront
        // grids, which only show status='active'. Only the owning seller may view
        // their own non-active listing; admins moderate via the admin screens (#1360).
        if ($listing->status !== 'active') {
            $sellerId = auth()->check() ? optional($this->getSellerByUserId((int) auth()->id()))->id : null;
            if ($sellerId === null || (int) $sellerId !== (int) $listing->seller_id) {
                return null;
            }
        }

        DB::table($this->listingTable)->where('id', $listing->id)->increment('view_count');

        return $listing;
    }

    /**
     * Create a new listing.
     */
    public function createListing(array $data): array
    {
        $data['listing_number'] = $this->generateListingNumber();
        $data['slug']           = $this->generateSlug($data['title'] ?? 'listing', $this->listingTable);
        $data['status']         = 'draft';
        $data['created_at']     = now();
        $data['updated_at']     = now();

        $id = DB::table($this->listingTable)->insertGetId($data);

        return ['success' => true, 'id' => $id, 'listing_number' => $data['listing_number']];
    }

    /**
     * Update an existing listing.
     */
    public function updateListing(int $id, array $data): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        if (isset($data['title']) && $data['title'] !== $listing->title) {
            $data['slug'] = $this->generateSlug($data['title'], $this->listingTable);
        }

        $data['updated_at'] = now();
        DB::table($this->listingTable)->where('id', $id)->update($data);

        return ['success' => true];
    }

    /**
     * Delete a listing and its images.
     */
    public function deleteListing(int $id): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        DB::table($this->imageTable)->where('listing_id', $id)->delete();
        DB::table($this->listingTable)->where('id', $id)->delete();

        return ['success' => true];
    }

    /**
     * Publish a listing (moves to pending_review or active depending on moderation setting).
     */
    public function publishListing(int $id): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        if (!in_array($listing->status, ['draft', 'expired'])) {
            return ['success' => false, 'error' => 'Listing cannot be published from status: ' . $listing->status];
        }

        $moderationEnabled = $this->getSetting('listing_moderation_enabled', true);
        $durationDays = (int) $this->getSetting('listing_duration_days', 90);
        $now = now();

        $updateData = [
            'status'     => $moderationEnabled ? 'pending_review' : 'active',
            'listed_at'  => $moderationEnabled ? null : $now,
            'expires_at' => $moderationEnabled ? null : $now->copy()->addDays($durationDays),
            'updated_at' => $now,
        ];

        DB::table($this->listingTable)->where('id', $id)->update($updateData);

        return ['success' => true, 'status' => $updateData['status']];
    }

    /**
     * Approve a pending listing.
     */
    public function approveListing(int $id): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing || $listing->status !== 'pending_review') {
            return ['success' => false, 'error' => 'Listing is not pending review'];
        }

        $durationDays = (int) $this->getSetting('listing_duration_days', 90);
        $now = now();

        DB::table($this->listingTable)->where('id', $id)->update([
            'status'     => 'active',
            'listed_at'  => $now,
            'expires_at' => $now->copy()->addDays($durationDays),
            'updated_at' => $now,
        ]);

        return ['success' => true];
    }

    /**
     * Reject a pending listing (back to draft).
     */
    public function rejectListing(int $id): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing || $listing->status !== 'pending_review') {
            return ['success' => false, 'error' => 'Listing is not pending review'];
        }

        DB::table($this->listingTable)->where('id', $id)->update([
            'status'     => 'draft',
            'updated_at' => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Withdraw an active or pending listing.
     */
    public function withdrawListing(int $id): array
    {
        $listing = DB::table($this->listingTable)->where('id', $id)->first();
        if (!$listing || !in_array($listing->status, ['active', 'pending_review'])) {
            return ['success' => false, 'error' => 'Listing cannot be withdrawn'];
        }

        DB::table($this->listingTable)->where('id', $id)->update([
            'status'     => 'withdrawn',
            'updated_at' => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Mark a listing as sold.
     */
    public function markListingSold(int $id): void
    {
        DB::table($this->listingTable)->where('id', $id)->update([
            'status'     => 'sold',
            'sold_at'    => now(),
            'updated_at' => now(),
        ]);
    }

    // =========================================================================
    //  #84 featured-listing purchase flow
    // =========================================================================
    //
    // Sellers pay featured_listing_fee to promote a listing for 30 days.
    // Flow: featureCheckout -> create marketplace_transaction with
    // source='feature_purchase' -> redirect to PayFast -> ITN COMPLETE ->
    // applyFeatureFromTransaction -> is_featured=1 + featured_until=+30d.
    // Daily ahg:marketplace-feature-expire flips is_featured back when the
    // window closes.

    public const FEATURE_DURATION_DAYS = 30;
    public const TXN_SOURCE_FEATURE = 'feature_purchase';

    /**
     * Lazy-create the is_featured + featured_until columns. install.sql
     * declares is_featured but operators on installs predating that line
     * have a marketplace_listing without it; the rest of the codebase
     * already queries the column so this method also fixes those latent
     * bugs (idempotent, no-op when columns already exist).
     */
    public function ensureFeaturedColumns(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable($this->listingTable)) {
            return;
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn($this->listingTable, 'is_featured')) {
            \Illuminate\Support\Facades\Schema::table($this->listingTable, function ($t) {
                $t->boolean('is_featured')->default(false)->after('status');
            });
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn($this->listingTable, 'featured_until')) {
            \Illuminate\Support\Facades\Schema::table($this->listingTable, function ($t) {
                $t->dateTime('featured_until')->nullable()->after('is_featured');
            });
        }
    }

    /**
     * Create a marketplace_transaction row for a feature-listing purchase.
     * source='feature_purchase' lets the ITN handler distinguish it from
     * normal buy-now / auction-win transactions. seller_id + buyer_id are
     * the same person (the seller is buying promotion for their own
     * listing); platform_commission is 0 since the entire fee accrues to
     * the platform. Returns the transaction object for use by
     * MarketplacePaymentService::buildProcessUrl.
     */
    public function createFeaturePurchaseTransaction(int $listingId, int $sellerUserId): ?object
    {
        $listing = $this->getListingById($listingId);
        if (!$listing) return null;

        $fee = (float) $this->getSetting('featured_listing_fee', 0);
        if ($fee <= 0) {
            return null; // Operator hasn't set a fee - feature flow is disabled.
        }

        $currency = (string) $this->getSetting('default_currency', 'ZAR');
        $vatRate = (float) $this->getSetting('vat_rate', 0);
        $vatAmount = round($fee * $vatRate / 100, 2);

        $txnNumber = $this->generateTransactionNumber();
        $txnId = DB::table($this->transactionTable)->insertGetId([
            'transaction_number'         => $txnNumber,
            'listing_id'                 => $listingId,
            'seller_id'                  => $listing->seller_id,
            'buyer_id'                   => $sellerUserId, // Self-purchase
            'source'                     => self::TXN_SOURCE_FEATURE,
            'sale_price'                 => $fee,
            'currency'                   => $currency,
            'platform_commission_rate'   => 0,
            'platform_commission_amount' => 0,
            'seller_amount'              => 0,
            'vat_amount'                 => $vatAmount,
            'total_with_vat'             => $fee + $vatAmount,
            'shipping_cost'              => 0,
            'insurance_cost'             => 0,
            'grand_total'                => $fee + $vatAmount,
            'payment_status'             => 'pending',
            'created_at'                 => now(),
            'updated_at'                 => now(),
        ]);

        return DB::table($this->transactionTable)->where('id', $txnId)->first();
    }

    /**
     * Apply the feature flag + window to the listing referenced by a paid
     * feature-purchase transaction. Called from the PayFast ITN handler
     * when payment_status=COMPLETE and txn->source=feature_purchase.
     * Idempotent: re-applying extends the featured_until by another full
     * window from now (so paying twice gives 60 days, not just resets).
     */
    public function applyFeatureFromTransaction(int $txnId): bool
    {
        $txn = DB::table($this->transactionTable)->where('id', $txnId)->first();
        if (!$txn || $txn->source !== self::TXN_SOURCE_FEATURE || empty($txn->listing_id)) {
            return false;
        }
        $this->ensureFeaturedColumns();

        $listing = DB::table($this->listingTable)->where('id', $txn->listing_id)->first();
        if (!$listing) return false;

        $now = now();
        $existingUntil = !empty($listing->featured_until) ? \Carbon\Carbon::parse($listing->featured_until) : $now;
        $base = $existingUntil->isFuture() ? $existingUntil : $now;
        $newUntil = $base->copy()->addDays(self::FEATURE_DURATION_DAYS);

        DB::table($this->listingTable)->where('id', $txn->listing_id)->update([
            'is_featured'    => 1,
            'featured_until' => $newUntil,
            'updated_at'     => now(),
        ]);

        \AhgCore\Support\AuditLog::captureMutation((int) $txn->listing_id, $this->listingTable, 'feature_apply', [
            'data' => [
                'transaction_id' => $txnId,
                'transaction_number' => $txn->transaction_number,
                'fee' => (float) $txn->grand_total,
                'featured_until' => $newUntil->toIso8601String(),
            ],
        ]);

        return true;
    }

    /**
     * Reset is_featured=0 for every listing whose featured_until window
     * has closed. Called daily by ahg:marketplace-feature-expire.
     * Returns the number of listings demoted.
     */
    public function expireFeaturedListings(): int
    {
        $this->ensureFeaturedColumns();
        $now = now();
        $count = DB::table($this->listingTable)
            ->where('is_featured', 1)
            ->whereNotNull('featured_until')
            ->where('featured_until', '<', $now)
            ->update([
                'is_featured' => 0,
                'updated_at'  => $now,
            ]);
        return (int) $count;
    }

    /**
     * Get featured listings (from featured sellers or high view count).
     */
    public function getFeaturedListings(int $limit = 12): array
    {
        return DB::table($this->listingTable . ' as l')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select('l.*', 's.display_name as seller_name', 's.slug as seller_slug')
            ->where('l.status', 'active')
            ->where(function ($q) {
                $q->where('s.is_featured', 1)
                  ->orWhere('l.view_count', '>', 50);
            })
            ->orderByRaw('RAND()')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * Process expired listings (active past expires_at).
     */
    public function processExpiredListings(): int
    {
        $expired = DB::table($this->listingTable)
            ->where('status', 'active')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expired as $listing) {
            DB::table($this->listingTable)->where('id', $listing->id)->update([
                'status'     => 'expired',
                'updated_at' => now(),
            ]);
            $count++;
        }

        return $count;
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    /**
     * Apply listing filter conditions to a query builder.
     */
    private function applyListingFilters($query, array $filters): void
    {
        if (!empty($filters['sector'])) {
            if (is_array($filters['sector'])) {
                $query->whereIn('l.sector', $filters['sector']);
            } else {
                $query->where('l.sector', $filters['sector']);
            }
        }
        if (!empty($filters['category_id'])) {
            $query->where('l.category_id', $filters['category_id']);
        }
        if (!empty($filters['listing_type'])) {
            $query->where('l.listing_type', $filters['listing_type']);
        }
        if (!empty($filters['seller_id'])) {
            $query->where('l.seller_id', $filters['seller_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('l.status', $filters['status']);
        }
        if (isset($filters['price_min'])) {
            $query->where('l.price', '>=', $filters['price_min']);
        }
        if (isset($filters['price_max'])) {
            $query->where('l.price', '<=', $filters['price_max']);
        }
        if (!empty($filters['condition_rating'])) {
            $query->where('l.condition_rating', $filters['condition_rating']);
        }
        if (!empty($filters['medium'])) {
            $query->where('l.medium', 'LIKE', '%' . $filters['medium'] . '%');
        }
        if (!empty($filters['country'])) {
            $query->where('l.shipping_from_country', $filters['country']);
        }
        if (isset($filters['is_digital'])) {
            $query->where('l.is_digital', $filters['is_digital']);
        }
        if (!empty($filters['search'])) {
            $query->whereRaw("MATCH(l.title, l.description, l.artist_name, l.medium) AGAINST(? IN BOOLEAN MODE)", [$filters['search']]);
        }
        // Favourites-only filter - restrict to listings the given user_id has
        // hearted. Joining keeps the existing l.* projection intact.
        if (!empty($filters['favourites_only_user_id'])) {
            $query->join(
                $this->favouriteTable . ' as fav',
                function ($j) use ($filters) {
                    $j->on('fav.listing_id', '=', 'l.id')
                      ->where('fav.user_id', '=', (int) $filters['favourites_only_user_id']);
                }
            );
        }
    }

    /**
     * Generate a unique slug for a given table.
     */
    private function generateSlug(string $title, string $table): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $slug = preg_replace('/-+/', '-', $slug);

        $baseSlug = $slug;
        $counter  = 1;
        while (DB::table($table)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Generate a unique listing number (MKT-YYYYMMDD-NNNN).
     */
    private function generateListingNumber(): string
    {
        $date = date('Ymd');
        $last = DB::table($this->listingTable)
            ->where('listing_number', 'LIKE', 'MKT-' . $date . '-%')
            ->orderBy('id', 'DESC')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->listing_number);
            $seq   = (int) end($parts) + 1;
        }

        return sprintf('MKT-%s-%04d', $date, $seq);
    }

    // =========================================================================
    //  LISTING + AUCTION HELPERS (Phase X.1.3)
    //
    //  Alias and support methods the controllers call. `getListingById()` is
    //  a non-view-incrementing counterpart to `getListing()` for admin flows
    //  where we don't want the view count to tick up.
    // =========================================================================

    /**
     * Fetch a listing by ID without incrementing the view count.
     * Used from admin review pages and seller edit flows where a "view"
     * would be misleading.
     */
    public function getListingById(int $id): ?object
    {
        // The admin review screen shows Starting Bid and Reserve Price from
        // auction_start_price / auction_reserve_price, which this query never
        // produced - so both rendered as 0 and '-' on every auction listing
        // (#1478). The values live on marketplace_auction; aliased here rather
        // than renamed in the views, because the "auction_" prefixed names are
        // what the listing screens read while starting_bid / reserve_price are
        // the auction table's own column names.
        $query = DB::table($this->listingTable)->where($this->listingTable . '.id', $id);

        // #1478: the listing page builds its breadcrumb from category_slug, and
        // marketplace_listing stores only category_id - so the category link
        // pointed nowhere on every listing.
        if (Schema::hasTable('marketplace_category')) {
            $query->leftJoin('marketplace_category as mc', 'mc.id', '=', $this->listingTable . '.category_id')
                ->select($this->listingTable . '.*', 'mc.slug as category_slug', 'mc.name as category_name');
        }

        if (Schema::hasTable('marketplace_auction')) {
            $query->leftJoin('marketplace_auction as ma', 'ma.listing_id', '=', $this->listingTable . '.id')
                ->addSelect(
                    'ma.starting_bid as auction_start_price',
                    'ma.reserve_price as auction_reserve_price',
                    'ma.buy_now_price as auction_buy_now_price',
                    'ma.current_bid',
                    'ma.bid_count',
                    'ma.end_time as auction_end_time'
                );
        }

        return $query->first();
    }

    /**
     * Change a listing's status. Returns true if a row was updated.
     * Accepted values: draft, pending_review, active, reserved, sold, expired,
     * withdrawn, suspended. The caller is responsible for state-machine validity
     * (e.g. don't move a `completed` back to `draft`).
     */
    public function updateListingStatus(int $listingId, string $status): bool
    {
        return DB::table($this->listingTable)
            ->where('id', $listingId)
            ->update([
                'status' => $status,
                'updated_at' => now(),
            ]) > 0;
    }

    /**
     * Related listings - same category or sector, excluding the current listing,
     * limited to active status, ordered by recency. Accepts a listing object or
     * a listing id.
     *
     * @param  object|int $listingOrId
     * @return \Illuminate\Support\Collection
     */
    public function getRelatedListings($listingOrId, int $limit = 4): \Illuminate\Support\Collection
    {
        if (is_int($listingOrId)) {
            $listing = $this->getListingById($listingOrId);
        } else {
            $listing = $listingOrId;
        }
        if (!$listing) {
            return collect();
        }

        // Matches PSIS marketplaceListingAction - applies sector AND category_id
        // simultaneously, fetches slightly more than needed, excludes current
        // listing, slices to $limit. PSIS fetches 6 and slices to 4.
        $query = DB::table($this->listingTable)
            ->where('status', 'active')
            ->where('id', '!=', $listing->id);

        if (!empty($listing->sector)) {
            $query->where('sector', $listing->sector);
        }
        if (!empty($listing->category_id)) {
            $query->where('category_id', $listing->category_id);
        }

        return $query->orderByDesc('listed_at')
            ->limit($limit + 2)
            ->get()
            ->take($limit)
            ->values();
    }

    public function isFavourited(int $userId, int $listingId): bool
    {
        return DB::table($this->favouriteTable)
            ->where('user_id', $userId)
            ->where('listing_id', $listingId)
            ->exists();
    }

    /**
     * Listing IDs the user has favourited from a candidate set.
     * Returns a flat array, suitable for `in_array()` checks in views.
     * (Note: toggleFavourite is defined further down in this file with the
     *  PSIS-style array return shape - do not duplicate it here.)
     */
    public function getFavouritedListingIds(int $userId, array $listingIds = []): array
    {
        $q = DB::table($this->favouriteTable)->where('user_id', $userId);
        if (!empty($listingIds)) {
            $q->whereIn('listing_id', $listingIds);
        }
        return $q->pluck('listing_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Pre-fill listing creation form from an archival information object.
     * Heratio-specific: PSIS does not integrate marketplace listings with
     * the GLAM information_object model - Heratio does.
     *
     * Returns an object with: information_object_id, title, description, slug.
     */
    public function getIOPrefillData(int $ioId): ?object
    {
        $row = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('i18n.id', '=', 'io.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $ioId)
            ->select([
                'io.id as information_object_id',
                'i18n.title',
                'i18n.scope_and_content as description',
                's.slug',
            ])
            ->first();
        return $row ?: null;
    }

    // =========================================================================
    //  LICENCE AGREEMENTS - listing_type='licence' purchases mint an agreement
    // =========================================================================

    private const LICENCE_TYPES = [
        'standard'   => 'Standard',
        'commercial' => 'Commercial use',
        'editorial'  => 'Editorial use',
        'personal'   => 'Personal / non-commercial',
        'academic'   => 'Academic / research',
        'broadcast'  => 'Broadcast',
        'print_run'  => 'Print run',
    ];

    // =========================================================================
    //  RESERVATIONS - 12-hour holds, max 2 per user per 24 hours
    // =========================================================================

    private const RESERVATION_DURATION_HOURS = 12;
    private const RESERVATION_USER_LIMIT = 2;
    private const RESERVATION_USER_LIMIT_HOURS = 24;

    /**
     * Find the marketplace listing linked to a given information object, if any.
     * Returns the most-recently-updated listing (a single IO could in theory be
     * relisted after withdrawal). Heratio-specific: PSIS has no GLAM linkage.
     */
    public function getListingByInformationObjectId(int $ioId): ?object
    {
        return DB::table('marketplace_listing')
            ->where('information_object_id', $ioId)
            ->orderByDesc('updated_at')
            ->first();
    }

    /**
     * Pre-fill enquiry/offer forms from the authenticated user's profile.
     * Heratio-specific: PSIS uses AtoM's `user` table which has a different
     * shape (authorized_form_of_name + email across joined tables).
     *
     * @return array{name: string, email: string}
     */
    public function getUserPrefillData(int $userId): array
    {
        $user = DB::table('users')->where('id', $userId)->first(['name', 'email']);
        return [
            'name'  => (string) ($user->name ?? ''),
            'email' => (string) ($user->email ?? ''),
        ];
    }

    public function toggleFavourite(int $userId, int $listingId): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }
        $exists = DB::table($this->favouriteTable)
            ->where('user_id', $userId)
            ->where('listing_id', $listingId)
            ->exists();
        if ($exists) {
            DB::table($this->favouriteTable)
                ->where('user_id', $userId)
                ->where('listing_id', $listingId)
                ->delete();
            DB::table($this->listingTable)
                ->where('id', $listingId)
                ->where('favourite_count', '>', 0)
                ->decrement('favourite_count');
            $favourited = false;
        } else {
            DB::table($this->favouriteTable)->insert([
                'user_id' => $userId,
                'listing_id' => $listingId,
                'created_at' => now(),
            ]);
            DB::table($this->listingTable)
                ->where('id', $listingId)
                ->increment('favourite_count');
            $favourited = true;
        }
        $count = (int) (DB::table($this->listingTable)->where('id', $listingId)->value('favourite_count') ?? 0);
        return ['success' => true, 'favourited' => $favourited, 'count' => $count];
    }
}
