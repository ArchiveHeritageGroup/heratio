<?php

/**
 * ManagesAuctions - marketplace auctions and bids: active and ending-soon auctions, create, bid (with proxy bids), buy now, end, status, bid history and the auction lifecycle job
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
 * marketplace auctions and bids: active and ending-soon auctions, create, bid (with proxy bids), buy now, end, status, bid history and the auction lifecycle job
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesAuctions
{
    // =========================================================================
    //  AUCTIONS
    // =========================================================================

    /**
     * Get active auctions with listing details.
     */
    public function getActiveAuctions(array $filters = [], int $limit = 24, int $offset = 0): array
    {
        $now = now();

        $query = DB::table($this->auctionTable . ' as a')
            ->join($this->listingTable . ' as l', 'a.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select(
                'a.*',
                'l.title', 'l.slug', 'l.featured_image_path', 'l.sector', 'l.artist_name',
                's.display_name as seller_name', 's.slug as seller_slug'
            )
            ->where('a.status', 'active')
            ->where('l.status', 'active')
            ->where('a.end_time', '>', $now);

        $total = $query->count();
        $items = $query->orderBy('a.end_time', 'ASC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get auction details for a listing.
     */
    public function getAuction(int $listingId): ?object
    {
        return DB::table($this->auctionTable)->where('listing_id', $listingId)->first();
    }

    /**
     * Get auction by its own ID.
     */
    public function getAuctionById(int $id): ?object
    {
        return DB::table($this->auctionTable)->where('id', $id)->first();
    }

    /**
     * Create an auction for a listing.
     */
    public function createAuction(int $listingId, array $data): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing || $listing->listing_type !== 'auction') {
            return ['success' => false, 'error' => 'Listing is not an auction type'];
        }

        $existing = DB::table($this->auctionTable)->where('listing_id', $listingId)->first();
        if ($existing) {
            return ['success' => false, 'error' => 'Auction already exists for this listing'];
        }

        $id = DB::table($this->auctionTable)->insertGetId([
            'listing_id'           => $listingId,
            'auction_type'         => $data['auction_type'] ?? 'english',
            'status'               => 'upcoming',
            'starting_bid'         => $data['starting_bid'] ?? $listing->starting_bid ?? 1.00,
            'reserve_price'        => $data['reserve_price'] ?? $listing->reserve_price ?? null,
            'bid_increment'        => $data['bid_increment'] ?? 1.00,
            'buy_now_price'        => $data['buy_now_price'] ?? $listing->buy_now_price ?? null,
            'start_time'           => $data['start_time'],
            'end_time'             => $data['end_time'],
            'auto_extend_minutes'  => (int) $this->getSetting('auction_auto_extend_minutes', 5),
            'max_extensions'       => (int) $this->getSetting('auction_max_extensions', 10),
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return ['success' => true, 'id' => $id];
    }

    /**
     * Place a bid on an auction.
     */
    public function placeBid(int $auctionId, int $userId, float $amount, ?float $maxBid = null): array
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction) {
            return ['success' => false, 'error' => 'Auction not found'];
        }

        if ($auction->status !== 'active') {
            return ['success' => false, 'error' => 'Auction is not active'];
        }

        if (now()->gt($auction->end_time)) {
            return ['success' => false, 'error' => 'Auction has ended'];
        }

        // Minimum bid check
        $minBid = $auction->current_bid
            ? $auction->current_bid + $auction->bid_increment
            : $auction->starting_bid;

        if ($amount < $minBid) {
            return ['success' => false, 'error' => 'Minimum bid is ' . number_format($minBid, 2)];
        }

        // Seller cannot bid on own item
        $listing = DB::table($this->listingTable)->where('id', $auction->listing_id)->first();
        if ($listing) {
            $seller = DB::table($this->sellerTable)->where('id', $listing->seller_id)->first();
            if ($seller && $seller->created_by == $userId) {
                return ['success' => false, 'error' => 'You cannot bid on your own listing'];
            }
        }

        // Clear previous winning flags
        DB::table($this->bidTable)->where('auction_id', $auctionId)->update(['is_winning' => 0]);

        // Place the bid
        $bidId = DB::table($this->bidTable)->insertGetId([
            'auction_id'  => $auctionId,
            'user_id'     => $userId,
            'bid_amount'  => $amount,
            'max_bid'     => $maxBid,
            'is_auto_bid' => false,
            'is_winning'  => true,
            'ip_address'  => request()->ip(),
            'user_agent'  => substr(request()->userAgent() ?? '', 0, 255),
            'created_at'  => now(),
        ]);

        // Update auction current state
        DB::table($this->auctionTable)->where('id', $auctionId)->update([
            'current_bid'       => $amount,
            'current_bidder_id' => $userId,
            'bid_count'         => $auction->bid_count + 1,
            'updated_at'        => now(),
        ]);

        // Anti-sniping: extend if bid placed in last N minutes
        $endTime      = strtotime($auction->end_time);
        $timeLeft     = $endTime - time();
        $extendSeconds = $auction->auto_extend_minutes * 60;

        if ($timeLeft < $extendSeconds && $auction->extension_count < $auction->max_extensions) {
            $newEndTime = date('Y-m-d H:i:s', time() + $extendSeconds);
            DB::table($this->auctionTable)->where('id', $auctionId)->update([
                'end_time'        => $newEndTime,
                'extension_count' => $auction->extension_count + 1,
                'updated_at'      => now(),
            ]);
        }

        // Process proxy (auto) bids from other users
        $this->processProxyBids($auctionId, $userId, $amount);

        return ['success' => true, 'bid_id' => $bidId];
    }

    /**
     * Buy Now for an auction listing.
     */
    public function buyNow(int $auctionId, int $userId): array
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction || $auction->status !== 'active') {
            return ['success' => false, 'error' => 'Auction is not active'];
        }

        if (!$auction->buy_now_price) {
            return ['success' => false, 'error' => 'Buy Now is not available for this auction'];
        }

        DB::table($this->auctionTable)->where('id', $auctionId)->update([
            'status'      => 'ended',
            'winner_id'   => $userId,
            'winning_bid' => $auction->buy_now_price,
            'updated_at'  => now(),
        ]);

        return ['success' => true, 'price' => $auction->buy_now_price];
    }

    /**
     * End an auction, determining winner based on reserve price.
     */
    public function endAuction(int $auctionId): array
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction) {
            return ['success' => false, 'error' => 'Auction not found'];
        }

        $highestBid = $this->getHighestBid($auctionId);

        $updateData = ['status' => 'ended', 'updated_at' => now()];

        if ($highestBid) {
            $reserveMet = !$auction->reserve_price || $highestBid->bid_amount >= $auction->reserve_price;

            if ($reserveMet) {
                $updateData['winner_id']   = $highestBid->user_id;
                $updateData['winning_bid'] = $highestBid->bid_amount;
            }
        }

        DB::table($this->auctionTable)->where('id', $auctionId)->update($updateData);

        return [
            'success'     => true,
            'has_winner'  => isset($updateData['winner_id']),
            'winner_id'   => $updateData['winner_id'] ?? null,
            'winning_bid' => $updateData['winning_bid'] ?? null,
        ];
    }

    /**
     * Get real-time auction status info.
     */
    public function getAuctionStatus(int $auctionId): ?array
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction) {
            return null;
        }

        return [
            'id'             => $auction->id,
            'status'         => $auction->status,
            'current_bid'    => $auction->current_bid,
            'bid_count'      => $auction->bid_count,
            'end_time'       => $auction->end_time,
            'reserve_met'    => $auction->reserve_price ? ($auction->current_bid >= $auction->reserve_price) : true,
            'buy_now_price'  => $auction->buy_now_price,
            'time_remaining' => max(0, strtotime($auction->end_time) - time()),
        ];
    }

    /**
     * Get bid history for an auction.
     */
    public function getBids(int $auctionId, int $limit = 50): array
    {
        return DB::table($this->bidTable)
            ->where('auction_id', $auctionId)
            ->orderBy('bid_amount', 'DESC')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * Get the highest bid for an auction.
     */
    public function getHighestBid(int $auctionId): ?object
    {
        return DB::table($this->bidTable)
            ->where('auction_id', $auctionId)
            ->orderBy('bid_amount', 'DESC')
            ->first();
    }

    /**
     * Get all bids placed by a user across all auctions.
     */
    public function getUserBids(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->bidTable . ' as b')
            ->join($this->auctionTable . ' as a', 'b.auction_id', '=', 'a.id')
            ->join($this->listingTable . ' as l', 'a.listing_id', '=', 'l.id')
            ->select('b.*', 'a.status as auction_status', 'a.end_time', 'a.current_bid', 'l.title', 'l.slug', 'l.featured_image_path')
            ->where('b.user_id', $userId);

        $total = $query->count();
        $items = $query->orderBy('b.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get auctions ending soon (within N minutes).
     */
    public function getAuctionsEndingSoon(int $minutes = 60, int $limit = 10): array
    {
        $now    = now();
        $cutoff = now()->addMinutes($minutes);

        return DB::table($this->auctionTable . ' as a')
            ->join($this->listingTable . ' as l', 'a.listing_id', '=', 'l.id')
            ->select('a.*', 'l.title', 'l.slug', 'l.featured_image_path')
            ->where('a.status', 'active')
            ->where('a.end_time', '>', $now)
            ->where('a.end_time', '<=', $cutoff)
            ->orderBy('a.end_time', 'ASC')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * Process auction lifecycle: start upcoming auctions, end expired ones.
     */
    public function processAuctionLifecycle(): array
    {
        $started = 0;
        $ended   = 0;
        $now     = now();

        // Start upcoming auctions whose start_time has passed
        $toStart = DB::table($this->auctionTable)
            ->where('status', 'upcoming')
            ->where('start_time', '<=', $now)
            ->get();

        foreach ($toStart as $auction) {
            DB::table($this->auctionTable)->where('id', $auction->id)->update(['status' => 'active', 'updated_at' => $now]);
            DB::table($this->listingTable)->where('id', $auction->listing_id)->update(['status' => 'active', 'updated_at' => $now]);
            $started++;
        }

        // End auctions whose end_time has passed
        $toEnd = DB::table($this->auctionTable)
            ->where('status', 'active')
            ->where('end_time', '<=', $now)
            ->get();

        foreach ($toEnd as $auction) {
            $this->endAuction($auction->id);
            $ended++;
        }

        return ['started' => $started, 'ended' => $ended];
    }

    /**
     * Process proxy (auto) bids from other users after a new bid.
     */
    private function processProxyBids(int $auctionId, int $excludeUserId, float $currentBid): void
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction) {
            return;
        }

        $proxyBids = DB::table($this->bidTable)
            ->where('auction_id', $auctionId)
            ->whereNotNull('max_bid')
            ->where('max_bid', '>', DB::raw('bid_amount'))
            ->orderBy('max_bid', 'DESC')
            ->get()
            ->all();

        foreach ($proxyBids as $proxy) {
            if ($proxy->user_id == $excludeUserId) {
                continue;
            }

            $autoBidAmount = $currentBid + $auction->bid_increment;
            if ($autoBidAmount <= $proxy->max_bid) {
                DB::table($this->bidTable)->where('auction_id', $auctionId)->update(['is_winning' => 0]);

                DB::table($this->bidTable)->insertGetId([
                    'auction_id'  => $auctionId,
                    'user_id'     => $proxy->user_id,
                    'bid_amount'  => $autoBidAmount,
                    'max_bid'     => $proxy->max_bid,
                    'is_auto_bid' => true,
                    'is_winning'  => true,
                    'created_at'  => now(),
                ]);

                DB::table($this->auctionTable)->where('id', $auctionId)->update([
                    'current_bid'       => $autoBidAmount,
                    'current_bidder_id' => $proxy->user_id,
                    'bid_count'         => $auction->bid_count + 1,
                    'updated_at'        => now(),
                ]);

                break; // Only one auto-bid per round
            }
        }
    }

    /**
     * Get the auction row tied to a listing (1:1). Returns null if the listing
     * is not an auction type or has no auction row yet.
     */
    public function getAuctionForListing(int $listingId): ?object
    {
        return DB::table($this->auctionTable)->where('listing_id', $listingId)->first();
    }

    /**
     * Same as getAuctionForListing() but takes a slug. Used by the public
     * listing detail page which has the slug in the URL.
     */
    public function getAuctionForListingBySlug(string $slug): ?object
    {
        $listing = DB::table($this->listingTable)->where('slug', $slug)->first(['id']);
        if (!$listing) {
            return null;
        }
        return $this->getAuctionForListing((int) $listing->id);
    }

    /**
     * Recent bid history for an auction, newest first. Joins to user for
     * display name. Anonymised bidder labels are generated in the view layer
     * (Bidder #abc123) so we just pass user_id through.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getBidHistory(int $auctionId, int $limit = 50): \Illuminate\Support\Collection
    {
        // Matches PSIS AuctionRepository::getBids - highest bid first, default limit 50.
        return DB::table($this->bidTable)
            ->where('auction_id', $auctionId)
            ->orderByDesc('bid_amount')
            ->limit($limit)
            ->get();
    }
}
