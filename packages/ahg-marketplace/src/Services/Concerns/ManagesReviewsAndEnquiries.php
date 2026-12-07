<?php

/**
 * ManagesReviewsAndEnquiries - marketplace reviews, ratings and enquiries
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
 * marketplace reviews, ratings and enquiries
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesReviewsAndEnquiries
{
    // =========================================================================
    //  REVIEWS
    // =========================================================================

    /**
     * Get reviews for a seller.
     */
    public function getReviews(int $sellerId, int $limit = 20, int $offset = 0): array
    {
        $query = DB::table($this->reviewTable)
            ->where('reviewed_seller_id', $sellerId)
            ->where('review_type', 'buyer_to_seller')
            ->where('is_visible', 1);

        $total = $query->count();
        $items = $query->orderBy('created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Submit a review for a completed transaction.
     */
    public function submitReview(int $transactionId, int $userId, array $data): array
    {
        $txn = DB::table($this->transactionTable)->where('id', $transactionId)->first();
        if (!$txn) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        if ($txn->status !== 'completed') {
            return ['success' => false, 'error' => 'Transaction must be completed before leaving a review'];
        }

        // Check if already reviewed
        $hasReviewed = DB::table($this->reviewTable)
            ->where('transaction_id', $transactionId)
            ->where('reviewer_id', $userId)
            ->exists();

        if ($hasReviewed) {
            return ['success' => false, 'error' => 'You have already reviewed this transaction'];
        }

        $rating = (int) ($data['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'error' => 'Rating must be between 1 and 5'];
        }

        $type = $data['review_type'] ?? 'buyer_to_seller';
        $reviewedSellerId = ($type === 'buyer_to_seller') ? $txn->seller_id : null;

        $id = DB::table($this->reviewTable)->insertGetId([
            'transaction_id'     => $transactionId,
            'reviewer_id'        => $userId,
            'reviewed_seller_id' => $reviewedSellerId,
            'review_type'        => $type,
            'rating'             => $rating,
            'title'              => $data['title'] ?? '',
            'comment'            => $data['comment'] ?? null,
            'is_visible'         => 1,
            'flagged'            => 0,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // Recalculate seller average rating
        if ($reviewedSellerId) {
            $this->recalculateSellerRating($reviewedSellerId);
        }

        return ['success' => true, 'id' => $id];
    }

    /**
     * Get average rating for a seller.
     */
    public function getAverageRating(int $sellerId): array
    {
        $reviews = DB::table($this->reviewTable)
            ->where('reviewed_seller_id', $sellerId)
            ->where('is_visible', 1)
            ->where('review_type', 'buyer_to_seller');

        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = (clone $reviews)->where('rating', $i)->count();
        }

        return [
            'average'      => round((clone $reviews)->avg('rating') ?? 0, 2),
            'count'        => (clone $reviews)->count(),
            'distribution' => $distribution,
        ];
    }

    /**
     * Flag a review for moderation.
     */
    public function flagReview(int $reviewId, string $reason): array
    {
        $review = DB::table($this->reviewTable)->where('id', $reviewId)->first();
        if (!$review) {
            return ['success' => false, 'error' => 'Review not found'];
        }

        DB::table($this->reviewTable)->where('id', $reviewId)->update([
            'flagged'     => 1,
            'flag_reason' => $reason,
            'flagged_at'  => now(),
            'updated_at'  => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Moderate a review (set visibility).
     */
    public function moderateReview(int $reviewId, bool $visible): array
    {
        $review = DB::table($this->reviewTable)->where('id', $reviewId)->first();
        if (!$review) {
            return ['success' => false, 'error' => 'Review not found'];
        }

        DB::table($this->reviewTable)->where('id', $reviewId)->update([
            'is_visible'   => $visible ? 1 : 0,
            'flagged'      => 0,
            'moderated_at' => now(),
            'updated_at'   => now(),
        ]);

        // Recalculate seller rating after moderation
        if ($review->reviewed_seller_id) {
            $this->recalculateSellerRating($review->reviewed_seller_id);
        }

        return ['success' => true];
    }

    // =========================================================================
    //  ENQUIRIES
    // =========================================================================

    /**
     * Submit an enquiry on a listing.
     */
    public function submitEnquiry(int $listingId, int $userId, array $data): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        $id = DB::table($this->enquiryTable)->insertGetId([
            'listing_id'  => $listingId,
            'user_id'     => $userId,
            'name'        => $data['name'] ?? null,
            'email'       => $data['email'] ?? null,
            'phone'       => $data['phone'] ?? null,
            'subject'     => $data['subject'] ?? null,
            'message'     => $data['message'] ?? '',
            'status'      => 'new',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Increment enquiry count on listing
        DB::table($this->listingTable)->where('id', $listingId)->update([
            'enquiry_count' => ($listing->enquiry_count ?? 0) + 1,
            'updated_at'    => now(),
        ]);

        return ['success' => true, 'id' => $id];
    }

    /**
     * Get enquiries with optional filters.
     */
    public function getEnquiries(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->enquiryTable . ' as e')
            ->leftJoin($this->listingTable . ' as l', 'e.listing_id', '=', 'l.id')
            ->select('e.*', 'l.title as listing_title', 'l.slug as listing_slug');

        if (!empty($filters['status'])) {
            $query->where('e.status', $filters['status']);
        }
        if (!empty($filters['listing_id'])) {
            $query->where('e.listing_id', $filters['listing_id']);
        }

        $total = $query->count();
        $items = $query->orderBy('e.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get enquiries for listings belonging to a seller.
     */
    public function getSellerEnquiries(int $sellerId, ?string $status = null, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->enquiryTable . ' as e')
            ->join($this->listingTable . ' as l', 'e.listing_id', '=', 'l.id')
            ->select('e.*', 'l.title as listing_title', 'l.slug as listing_slug')
            ->where('l.seller_id', $sellerId);

        if ($status) {
            $query->where('e.status', $status);
        }

        $total = $query->count();
        $items = $query->orderBy('e.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get a single enquiry.
     */
    public function getEnquiry(int $id): ?object
    {
        return DB::table($this->enquiryTable)->where('id', $id)->first();
    }

    /**
     * Update enquiry status/response.
     */
    public function updateEnquiry(int $id, array $data): array
    {
        $enquiry = DB::table($this->enquiryTable)->where('id', $id)->first();
        if (!$enquiry) {
            return ['success' => false, 'error' => 'Enquiry not found'];
        }

        $data['updated_at'] = now();
        DB::table($this->enquiryTable)->where('id', $id)->update($data);

        return ['success' => true];
    }

    /**
     * Recalculate and update a seller's average rating from visible reviews.
     */
    private function recalculateSellerRating(int $sellerId): void
    {
        $stats = DB::table($this->reviewTable)
            ->where('reviewed_seller_id', $sellerId)
            ->where('is_visible', 1)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as cnt')
            ->first();

        if ($stats) {
            DB::table($this->sellerTable)->where('id', $sellerId)->update([
                'average_rating' => round($stats->avg_rating ?? 0, 2),
                'rating_count'   => $stats->cnt ?? 0,
                'updated_at'     => now(),
            ]);
        }
    }

    public function getSellerReviews(int $sellerId, int $limit = 20, int $offset = 0): array
    {
        // Matches PSIS ReviewRepository::getSellerReviews - filters to buyer_to_seller only.
        $query = DB::table($this->reviewTable)
            ->where('reviewed_seller_id', $sellerId)
            ->where('review_type', 'buyer_to_seller')
            ->where('is_visible', 1);
        $total = (clone $query)->count();
        $items = $query->orderByDesc('created_at')
            ->offset($offset)
            ->limit($limit)
            ->get();
        return ['items' => $items, 'total' => (int) $total];
    }

    public function getRatingStats(int $sellerId): array
    {
        // Matches PSIS ReviewRepository::getSellerRatingStats - filters to buyer_to_seller only.
        $base = DB::table($this->reviewTable)
            ->where('reviewed_seller_id', $sellerId)
            ->where('is_visible', 1)
            ->where('review_type', 'buyer_to_seller');

        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = (int) (clone $base)->where('rating', $i)->count();
        }

        return [
            'average' => (float) ((clone $base)->avg('rating') ?? 0),
            'count' => (int) (clone $base)->count(),
            'distribution' => $distribution,
        ];
    }

    public function createEnquiry(array $data): int
    {
        $row = [
            'listing_id' => $data['listing_id'] ?? 0,
            'user_id' => $data['user_id'] ?? null,
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'] ?? '',
            'status' => 'new',
            'created_at' => now(),
        ];
        return (int) DB::table($this->enquiryTable)->insertGetId($row);
    }

    public function replyToEnquiry(int $enquiryId, string $reply): array
    {
        $enquiry = DB::table($this->enquiryTable)->where('id', $enquiryId)->first();
        if (!$enquiry) {
            return ['success' => false, 'error' => 'Enquiry not found'];
        }
        DB::table($this->enquiryTable)
            ->where('id', $enquiryId)
            ->update([
                'reply' => $reply,
                'replied_by' => Auth::id(),
                'replied_at' => now(),
                'status' => 'replied',
            ]);
        return ['success' => true, 'enquiry_id' => $enquiryId];
    }

    public function createReview(int $transactionId, int $reviewerId, int $rating, ?string $title, ?string $comment = null, string $reviewType = 'buyer_to_seller'): array
    {
        $txn = DB::table($this->transactionTable)->where('id', $transactionId)->first();
        if (!$txn) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }
        if (($txn->status ?? '') !== 'completed') {
            return ['success' => false, 'error' => 'Transaction must be completed before leaving a review'];
        }
        if ($this->hasReviewed($transactionId, $reviewerId)) {
            return ['success' => false, 'error' => 'You have already reviewed this transaction'];
        }
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'error' => 'Rating must be between 1 and 5'];
        }

        $reviewedSellerId = $reviewType === 'buyer_to_seller' ? (int) $txn->seller_id : null;

        $id = DB::table($this->reviewTable)->insertGetId([
            'transaction_id' => $transactionId,
            'reviewer_id' => $reviewerId,
            'reviewed_seller_id' => $reviewedSellerId,
            'review_type' => $reviewType,
            'rating' => $rating,
            'title' => $title,
            'comment' => $comment,
            'is_visible' => 1,
            'flagged' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($reviewedSellerId) {
            $this->recalculateSellerRating($reviewedSellerId);
        }
        return ['success' => true, 'id' => (int) $id];
    }

    public function hasReviewed(int $transactionId, int $reviewerId): bool
    {
        return DB::table($this->reviewTable)
            ->where('transaction_id', $transactionId)
            ->where('reviewer_id', $reviewerId)
            ->exists();
    }

    public function getReviewedMap($transactions, int $reviewerId): array
    {
        $ids = [];
        foreach ($transactions as $t) {
            if (!empty($t->id)) $ids[] = (int) $t->id;
        }
        if (empty($ids)) return [];
        $rows = DB::table($this->reviewTable)
            ->whereIn('transaction_id', $ids)
            ->where('reviewer_id', $reviewerId)
            ->pluck('transaction_id');
        $map = [];
        foreach ($rows as $txnId) $map[(int) $txnId] = true;
        return $map;
    }
}
