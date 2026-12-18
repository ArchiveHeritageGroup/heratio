<?php

/**
 * ManagesOffers - marketplace offers: submit and create offers, seller and buyer offer lists, accept, reject, counter, withdraw, accept counter and offer expiry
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
 * marketplace offers: submit and create offers, seller and buyer offer lists, accept, reject, counter, withdraw, accept counter and offer expiry
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesOffers
{
    // =========================================================================
    //  OFFERS
    // =========================================================================

    /**
     * Submit an offer on a listing.
     */
    public function submitOffer(int $listingId, int $userId, array $data): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        if ($listing->status !== 'active') {
            return ['success' => false, 'error' => 'Listing is not available'];
        }

        if ($listing->listing_type === 'auction') {
            return ['success' => false, 'error' => 'Cannot make offer on auction listing'];
        }

        $amount = (float) ($data['amount'] ?? 0);

        // Check minimum offer
        if ($listing->minimum_offer && $amount < $listing->minimum_offer) {
            return ['success' => false, 'error' => 'Offer must be at least ' . number_format($listing->minimum_offer, 2)];
        }

        // Check for existing pending offer
        $hasPending = DB::table($this->offerTable)
            ->where('listing_id', $listingId)
            ->where('buyer_id', $userId)
            ->whereIn('status', ['pending', 'countered'])
            ->exists();

        if ($hasPending) {
            return ['success' => false, 'error' => 'You already have a pending offer on this listing'];
        }

        $expiryDays = (int) $this->getSetting('offer_expiry_days', 7);

        $id = DB::table($this->offerTable)->insertGetId([
            'listing_id'   => $listingId,
            'buyer_id'     => $userId,
            'status'       => 'pending',
            'offer_amount' => $amount,
            'currency'     => $listing->currency,
            'message'      => $data['message'] ?? null,
            'expires_at'   => now()->addDays($expiryDays),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Increment enquiry count on listing
        DB::table($this->listingTable)->where('id', $listingId)->update([
            'enquiry_count' => ($listing->enquiry_count ?? 0) + 1,
            'updated_at'    => now(),
        ]);

        return ['success' => true, 'id' => $id];
    }

    /**
     * Get all offers for a listing.
     */
    public function getOffers(int $listingId, ?string $status = null): array
    {
        $query = DB::table($this->offerTable)->where('listing_id', $listingId);
        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'DESC')->get()->all();
    }

    /**
     * Get all offers placed by a user.
     */
    public function getUserOffers(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->offerTable . ' as o')
            ->join($this->listingTable . ' as l', 'o.listing_id', '=', 'l.id')
            ->select('o.*', 'l.title', 'l.slug', 'l.featured_image_path', 'l.price as listing_price')
            ->where('o.buyer_id', $userId);

        $total = $query->count();
        $items = $query->orderBy('o.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get offers received by a seller.
     */
    public function getSellerOffers(int $sellerId, ?string $status = null, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->offerTable . ' as o')
            ->join($this->listingTable . ' as l', 'o.listing_id', '=', 'l.id')
            ->leftJoin('user as u', 'o.buyer_id', '=', 'u.id')
            ->select('o.*', 'l.title', 'l.slug', 'l.featured_image_path', 'l.price as listing_price', 'l.seller_id', 'u.username as buyer_name', 'u.email as buyer_email')
            ->where('l.seller_id', $sellerId);

        if ($status) {
            $query->where('o.status', $status);
        }

        $total = $query->count();
        $items = $query->orderBy('o.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get offer with full listing and seller details.
     */
    public function getOfferWithDetails(int $id): ?object
    {
        return DB::table($this->offerTable . ' as o')
            ->join($this->listingTable . ' as l', 'o.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select('o.*', 'l.title', 'l.slug', 'l.price as listing_price', 'l.seller_id', 's.display_name as seller_name')
            ->where('o.id', $id)
            ->first();
    }

    /**
     * Respond to an offer: accept, reject, or counter.
     */
    public function respondToOffer(int $offerId, string $status, ?array $response = null): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer) {
            return ['success' => false, 'error' => 'Offer not found'];
        }

        switch ($status) {
            case 'accepted':
                return $this->acceptOffer($offerId);

            case 'rejected':
                return $this->rejectOffer($offerId, $response['message'] ?? null);

            case 'countered':
                if (!isset($response['counter_amount'])) {
                    return ['success' => false, 'error' => 'Counter amount is required'];
                }
                return $this->counterOffer($offerId, (float) $response['counter_amount'], $response['message'] ?? null);

            default:
                return ['success' => false, 'error' => 'Invalid response status'];
        }
    }

    /**
     * Accept an offer and reserve the listing.
     */
    public function acceptOffer(int $offerId): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || !in_array($offer->status, ['pending', 'countered'])) {
            return ['success' => false, 'error' => 'Offer cannot be accepted'];
        }

        DB::table($this->offerTable)->where('id', $offerId)->update([
            'status'       => 'accepted',
            'responded_at' => now(),
            'updated_at'   => now(),
        ]);

        // Reserve the listing
        DB::table($this->listingTable)->where('id', $offer->listing_id)->update([
            'status'     => 'reserved',
            'updated_at' => now(),
        ]);

        return ['success' => true, 'offer' => $offer];
    }

    /**
     * Reject an offer.
     */
    public function rejectOffer(int $offerId, ?string $responseMessage = null): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || !in_array($offer->status, ['pending', 'countered'])) {
            return ['success' => false, 'error' => 'Offer cannot be rejected'];
        }

        DB::table($this->offerTable)->where('id', $offerId)->update([
            'status'          => 'rejected',
            'seller_response' => $responseMessage,
            'responded_at'    => now(),
            'updated_at'      => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Counter an offer with a new amount.
     */
    public function counterOffer(int $offerId, float $counterAmount, ?string $responseMessage = null): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || $offer->status !== 'pending') {
            return ['success' => false, 'error' => 'Offer cannot be countered'];
        }

        $expiryDays = (int) $this->getSetting('offer_expiry_days', 7);

        DB::table($this->offerTable)->where('id', $offerId)->update([
            'status'          => 'countered',
            'counter_amount'  => $counterAmount,
            'seller_response' => $responseMessage,
            'expires_at'      => now()->addDays($expiryDays),
            'responded_at'    => now(),
            'updated_at'      => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Withdraw an offer (buyer-initiated).
     */
    public function withdrawOffer(int $offerId, int $buyerId): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || $offer->buyer_id != $buyerId) {
            return ['success' => false, 'error' => 'Offer not found'];
        }

        if (!in_array($offer->status, ['pending', 'countered'])) {
            return ['success' => false, 'error' => 'Offer cannot be withdrawn'];
        }

        DB::table($this->offerTable)->where('id', $offerId)->update([
            'status'       => 'withdrawn',
            'responded_at' => now(),
            'updated_at'   => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Accept a counter-offer (buyer-initiated).
     */
    public function acceptCounter(int $offerId, int $buyerId): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || $offer->buyer_id != $buyerId || $offer->status !== 'countered') {
            return ['success' => false, 'error' => 'Counter-offer cannot be accepted'];
        }

        DB::table($this->offerTable)->where('id', $offerId)->update([
            'status'       => 'accepted',
            'offer_amount' => $offer->counter_amount,
            'responded_at' => now(),
            'updated_at'   => now(),
        ]);

        // Reserve the listing
        DB::table($this->listingTable)->where('id', $offer->listing_id)->update([
            'status'     => 'reserved',
            'updated_at' => now(),
        ]);

        return ['success' => true, 'price' => $offer->counter_amount];
    }

    /**
     * Process expired offers.
     */
    public function processExpiredOffers(): int
    {
        $expired = DB::table($this->offerTable)
            ->whereIn('status', ['pending', 'countered'])
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expired as $offer) {
            DB::table($this->offerTable)->where('id', $offer->id)->update([
                'status'     => 'expired',
                'updated_at' => now(),
            ]);
            $count++;
        }

        return $count;
    }

    // =========================================================================
    //  BUYER ACTIONS (Phase X.1.5)
    // =========================================================================

    public function createOffer(int $listingId, int $buyerId, float $amount, ?string $message = null): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }
        if (($listing->status ?? '') !== 'active') {
            return ['success' => false, 'error' => 'Listing is not available'];
        }
        if (($listing->listing_type ?? '') === 'auction') {
            return ['success' => false, 'error' => 'Cannot make offer on auction listing'];
        }
        if (!empty($listing->minimum_offer) && $amount < (float) $listing->minimum_offer) {
            return ['success' => false, 'error' => 'Offer must be at least ' . number_format((float) $listing->minimum_offer, 2)];
        }
        if ($this->hasPendingOffer($listingId, $buyerId)) {
            return ['success' => false, 'error' => 'You already have a pending offer on this listing'];
        }

        $expiryDays = (int) $this->getSetting('offer_expiry_days', 7);

        $id = DB::table($this->offerTable)->insertGetId([
            'listing_id' => $listingId,
            'buyer_id' => $buyerId,
            'status' => 'pending',
            'offer_amount' => $amount,
            'currency' => $listing->currency ?? config('heratio.base_currency', 'ZAR'),
            'message' => $message,
            'expires_at' => now()->addDays($expiryDays),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table($this->listingTable)
            ->where('id', $listingId)
            ->update([
                'enquiry_count' => (int) ($listing->enquiry_count ?? 0) + 1,
                'updated_at' => now(),
            ]);

        return ['success' => true, 'id' => (int) $id];
    }

    protected function hasPendingOffer(int $listingId, int $buyerId): bool
    {
        return DB::table($this->offerTable)
            ->where('listing_id', $listingId)
            ->where('buyer_id', $buyerId)
            ->whereIn('status', ['pending', 'countered'])
            ->exists();
    }

    public function acceptCounterOffer(int $offerId, int $buyerId): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || (int) $offer->buyer_id !== $buyerId || $offer->status !== 'countered') {
            return ['success' => false, 'error' => 'Counter-offer cannot be accepted'];
        }
        if (empty($offer->counter_amount)) {
            return ['success' => false, 'error' => 'No counter amount on offer'];
        }

        DB::table($this->offerTable)
            ->where('id', $offerId)
            ->update([
                'status' => 'accepted',
                'offer_amount' => $offer->counter_amount,
                'responded_at' => now(),
                'updated_at' => now(),
            ]);

        // Reserve the listing (matches PSIS OfferService::acceptCounter)
        DB::table($this->listingTable)
            ->where('id', $offer->listing_id)
            ->update(['status' => 'reserved', 'updated_at' => now()]);

        return ['success' => true, 'price' => (float) $offer->counter_amount];
    }

    public function getBuyerOffers(int $buyerId, int $limit = 20, int $offset = 0): array
    {
        $query = DB::table($this->offerTable . ' as o')
            ->leftJoin($this->listingTable . ' as l', 'o.listing_id', '=', 'l.id')
            ->where('o.buyer_id', $buyerId);
        $total = (clone $query)->count();
        $items = $query->orderByDesc('o.created_at')
            ->offset($offset)
            ->limit($limit)
            ->get(['o.*', 'l.title as listing_title', 'l.slug as listing_slug', 'l.featured_image_path as listing_image']);
        return ['items' => $items, 'total' => (int) $total];
    }

    public function getPendingOfferCount(int $sellerId): int
    {
        return (int) DB::table($this->offerTable . ' as o')
            ->join($this->listingTable . ' as l', 'o.listing_id', '=', 'l.id')
            ->where('l.seller_id', $sellerId)
            ->where('o.status', 'pending')
            ->count();
    }
}
