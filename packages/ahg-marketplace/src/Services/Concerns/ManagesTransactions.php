<?php

/**
 * ManagesTransactions - marketplace transactions: create (fixed price, offer, auction), look up, purchases, payment, shipping and tracking, receipt confirmation and revenue figures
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
 * marketplace transactions: create (fixed price, offer, auction), look up, purchases, payment, shipping and tracking, receipt confirmation and revenue figures
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesTransactions
{
    // =========================================================================
    //  TRANSACTIONS
    // =========================================================================

    /**
     * Create a transaction from any source (fixed_price, offer, auction).
     */
    public function createTransaction(array $data): array
    {
        $source = $data['source'] ?? null;

        switch ($source) {
            case 'fixed_price':
                return $this->createTransactionFromFixedPrice($data['listing_id'], $data['buyer_id']);
            case 'offer':
                return $this->createTransactionFromOffer($data['offer_id'], $data['buyer_id']);
            case 'auction':
                return $this->createTransactionFromAuction($data['auction_id']);
            default:
                return ['success' => false, 'error' => 'Invalid transaction source'];
        }
    }

    /**
     * Get a transaction with full details.
     */
    public function getTransaction(int $id): ?object
    {
        return DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->select(
                't.*',
                'l.title', 'l.slug', 'l.featured_image_path', 'l.description',
                's.display_name as seller_name', 's.slug as seller_slug', 's.email as seller_email'
            )
            ->where('t.id', $id)
            ->first();
    }

    /**
     * Get transaction by transaction number.
     */
    public function getTransactionByNumber(string $number): ?object
    {
        return DB::table($this->transactionTable)->where('transaction_number', $number)->first();
    }

    /**
     * Get all purchases for a user (buyer).
     */
    public function getUserPurchases(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->select('t.*', 'l.title', 'l.slug', 'l.featured_image_path', 's.display_name as seller_name')
            ->where('t.buyer_id', $userId);

        $total = $query->count();
        $items = $query->orderBy('t.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get all transactions for a seller.
     */
    public function getSellerTransactions(int $sellerId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->transactionTable . ' as t')
            ->join($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin('user as u', 't.buyer_id', '=', 'u.id')
            ->select('t.*', 'l.title', 'l.slug', 'l.featured_image_path', 'u.username as buyer_name')
            ->where('t.seller_id', $sellerId);

        $total = $query->count();
        $items = $query->orderBy('t.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Mark a transaction as paid.
     */
    public function markTransactionPaid(int $txnId, string $gateway, string $gatewayTxnId, ?array $gatewayResponse = null): array
    {
        $txn = DB::table($this->transactionTable)->where('id', $txnId)->first();
        if (!$txn) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        DB::table($this->transactionTable)->where('id', $txnId)->update([
            'payment_status'         => 'paid',
            'payment_gateway'        => $gateway,
            'payment_transaction_id' => $gatewayTxnId,
            'gateway_response'       => $gatewayResponse ? json_encode($gatewayResponse) : null,
            'paid_at'                => now(),
            'status'                 => 'paid',
            'updated_at'             => now(),
        ]);

        // Mark listing as sold
        DB::table($this->listingTable)->where('id', $txn->listing_id)->update([
            'status'     => 'sold',
            'sold_at'    => now(),
            'updated_at' => now(),
        ]);

        // Update seller stats
        DB::table($this->sellerTable)->where('id', $txn->seller_id)->increment('total_sales');
        DB::table($this->sellerTable)->where('id', $txn->seller_id)->increment('total_revenue', $txn->seller_amount);

        // If the listing was reserved by the buyer, mark that reservation converted.
        DB::table('marketplace_reservation')
            ->where('listing_id', $txn->listing_id)
            ->where('user_id', $txn->buyer_id)
            ->where('status', 'active')
            ->update(['status' => 'converted', 'updated_at' => now()]);

        // If this was a licence purchase, mint the agreement.
        $listing = DB::table($this->listingTable)->where('id', $txn->listing_id)->first(['listing_type']);
        if ($listing && $listing->listing_type === 'licence') {
            $this->createLicenceAgreementForTransaction((int) $txnId);
        }

        return ['success' => true];
    }

    /**
     * Update shipping info on a transaction.
     */
    /**
     * PSIS-named alias for updateTransactionShipping (Phase X.1.7).
     * Matches PSIS TransactionService::updateShipping signature exactly.
     */
    public function updateShipping(int $txnId, array $data): array
    {
        return $this->updateTransactionShipping($txnId, $data);
    }

    public function updateTransactionShipping(int $txnId, array $data): array
    {
        $txn = DB::table($this->transactionTable)->where('id', $txnId)->first();
        if (!$txn) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        $updateData = ['updated_at' => now()];
        if (isset($data['tracking_number'])) {
            $updateData['tracking_number'] = $data['tracking_number'];
        }
        if (isset($data['courier'])) {
            $updateData['courier'] = $data['courier'];
        }
        if (isset($data['shipping_status'])) {
            $updateData['shipping_status'] = $data['shipping_status'];
            if ($data['shipping_status'] === 'shipped') {
                $updateData['shipped_at'] = now();
                $updateData['status']     = 'shipping';
            } elseif ($data['shipping_status'] === 'delivered') {
                $updateData['delivered_at'] = now();
                $updateData['status']       = 'delivered';
            }
        }

        DB::table($this->transactionTable)->where('id', $txnId)->update($updateData);

        return ['success' => true];
    }

    /**
     * Confirm receipt of item (buyer-side). Creates a pending payout.
     */
    public function confirmReceipt(int $txnId, int $buyerId): array
    {
        $txn = DB::table($this->transactionTable)->where('id', $txnId)->first();
        if (!$txn || $txn->buyer_id != $buyerId) {
            return ['success' => false, 'error' => 'Transaction not found'];
        }

        $now = now();
        DB::table($this->transactionTable)->where('id', $txnId)->update([
            'buyer_confirmed_receipt' => 1,
            'receipt_confirmed_at'    => $now,
            'status'                  => 'completed',
            'completed_at'            => $now,
            'updated_at'              => $now,
        ]);

        // Auto-create pending payout
        $coolingDays = (int) $this->getSetting('payout_cooling_period_days', 5);

        DB::table($this->payoutTable)->insertGetId([
            'seller_id'      => $txn->seller_id,
            'transaction_id' => $txnId,
            'payout_number'  => $this->generatePayoutNumber(),
            'amount'         => $txn->seller_amount,
            'currency'       => $txn->currency,
            'method'         => 'bank_transfer',
            'status'         => 'pending',
            'notes'          => "Auto-created on receipt confirmation. Release after {$coolingDays}-day cooling period.",
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return ['success' => true];
    }

    /**
     * Get revenue statistics (platform-wide or per seller).
     */
    public function getRevenueStats(?int $sellerId = null): array
    {
        $query = DB::table($this->transactionTable)->where('payment_status', 'paid');
        if ($sellerId) {
            $query->where('seller_id', $sellerId);
        }

        return [
            'total_sales'         => (clone $query)->count(),
            'total_revenue'       => (clone $query)->sum('sale_price') ?? 0,
            'total_commission'    => (clone $query)->sum('platform_commission_amount') ?? 0,
            'total_seller_amount' => (clone $query)->sum('seller_amount') ?? 0,
        ];
    }

    /**
     * Get monthly revenue breakdown.
     */
    public function getMonthlyRevenue(?int $sellerId = null, int $months = 12): array
    {
        $query = DB::table($this->transactionTable)
            ->where('payment_status', 'paid')
            ->where('paid_at', '>=', now()->subMonths($months))
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month, SUM(sale_price) as revenue, SUM(platform_commission_amount) as commission, COUNT(*) as sales")
            ->groupBy('month')
            ->orderBy('month', 'ASC');

        if ($sellerId) {
            $query->where('seller_id', $sellerId);
        }

        return $query->get()->all();
    }

    // =========================================================================
    //  SHIPPING
    // =========================================================================

    /**
     * Get a shipping estimate for a listing to a country.
     */
    public function getShippingEstimate(int $listingId, string $country): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        if ($listing->is_digital) {
            return [
                'success'     => true,
                'type'        => 'digital',
                'cost'        => 0,
                'currency'    => $listing->currency,
                'description' => 'Digital delivery - no shipping required',
            ];
        }

        if (!$listing->requires_shipping) {
            return [
                'success'     => true,
                'type'        => 'collection',
                'cost'        => 0,
                'currency'    => $listing->currency,
                'description' => 'Collection only - no shipping available',
            ];
        }

        $sellerCountry = $listing->shipping_from_country ?? $this->getSetting('default_country', 'ZA');
        $isDomestic    = strtoupper($country) === strtoupper($sellerCountry);

        if ($isDomestic) {
            $cost        = (float) ($listing->shipping_domestic_price ?? 0);
            $type        = 'domestic';
            $description = 'Domestic shipping';
        } else {
            $cost        = (float) ($listing->shipping_international_price ?? 0);
            $type        = 'international';
            $description = 'International shipping to ' . strtoupper($country);

            if ($cost <= 0) {
                return [
                    'success' => false,
                    'error'   => 'International shipping not available for this listing',
                ];
            }
        }

        return [
            'success'      => true,
            'type'         => $type,
            'cost'         => $cost,
            'currency'     => $listing->currency,
            'description'  => $description,
            'from_country' => $sellerCountry,
            'to_country'   => strtoupper($country),
        ];
    }

    /**
     * Get tracking info for a transaction.
     */
    public function getTrackingInfo(int $txnId): ?array
    {
        $txn = DB::table($this->transactionTable)->where('id', $txnId)->first();
        if (!$txn) {
            return null;
        }

        return [
            'transaction_id'          => $txn->id,
            'transaction_number'      => $txn->transaction_number,
            'tracking_number'         => $txn->tracking_number ?? null,
            'courier'                 => $txn->courier ?? null,
            'shipping_status'         => $txn->shipping_status ?? 'pending',
            'shipped_at'              => $txn->shipped_at ?? null,
            'delivered_at'            => $txn->delivered_at ?? null,
            'buyer_confirmed_receipt' => (bool) ($txn->buyer_confirmed_receipt ?? false),
            'receipt_confirmed_at'    => $txn->receipt_confirmed_at ?? null,
        ];
    }

    /**
     * Generate a unique transaction number (TXN-YYYYMMDD-NNNN).
     */
    private function generateTransactionNumber(): string
    {
        $date = date('Ymd');
        $last = DB::table($this->transactionTable)
            ->where('transaction_number', 'LIKE', 'TXN-' . $date . '-%')
            ->orderBy('id', 'DESC')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->transaction_number);
            $seq   = (int) end($parts) + 1;
        }

        return sprintf('TXN-%s-%04d', $date, $seq);
    }

    /**
     * Create a transaction from a fixed-price purchase.
     */
    private function createTransactionFromFixedPrice(int $listingId, int $buyerId): array
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing || $listing->status !== 'active') {
            return ['success' => false, 'error' => 'Listing is not available'];
        }

        return $this->buildTransaction($listing, $buyerId, 'fixed_price', $listing->price);
    }

    /**
     * Create a transaction from an accepted offer.
     */
    private function createTransactionFromOffer(int $offerId, int $buyerId): array
    {
        $offer = DB::table($this->offerTable)->where('id', $offerId)->first();
        if (!$offer || $offer->status !== 'accepted') {
            return ['success' => false, 'error' => 'Offer is not accepted'];
        }

        $listing = DB::table($this->listingTable)->where('id', $offer->listing_id)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        $price = $offer->counter_amount ?? $offer->offer_amount;

        return $this->buildTransaction($listing, $buyerId, 'offer', $price, $offerId);
    }

    /**
     * Create a transaction from an ended auction with a winner.
     */
    private function createTransactionFromAuction(int $auctionId): array
    {
        $auction = DB::table($this->auctionTable)->where('id', $auctionId)->first();
        if (!$auction || $auction->status !== 'ended' || !$auction->winner_id) {
            return ['success' => false, 'error' => 'Auction has no winner'];
        }

        $listing = DB::table($this->listingTable)->where('id', $auction->listing_id)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found'];
        }

        return $this->buildTransaction($listing, $auction->winner_id, 'auction', $auction->winning_bid, null, $auctionId);
    }

    /**
     * Build and insert a transaction record with commission, VAT, and shipping calculations.
     */
    private function buildTransaction(object $listing, int $buyerId, string $source, float $salePrice, ?int $offerId = null, ?int $auctionId = null): array
    {
        $seller = DB::table($this->sellerTable)->where('id', $listing->seller_id)->first();
        if (!$seller) {
            return ['success' => false, 'error' => 'Seller not found'];
        }

        // Commission
        $commissionRate   = $seller->commission_rate ?? (float) $this->getSetting('default_commission_rate', 10);
        $commissionAmount = round($salePrice * ($commissionRate / 100), 2);
        $sellerAmount     = round($salePrice - $commissionAmount, 2);

        // VAT (prices include VAT)
        $vatRate   = (float) $this->getSetting('vat_rate', 15);
        $vatAmount = round($salePrice - ($salePrice / (1 + ($vatRate / 100))), 2);
        $totalWithVat = $salePrice;

        // Shipping
        $shippingCost  = $listing->requires_shipping ? ($listing->shipping_domestic_price ?? 0) : 0;
        $insuranceCost = 0;
        $grandTotal    = round($totalWithVat + $shippingCost + $insuranceCost, 2);

        $now = now();
        $txnId = DB::table($this->transactionTable)->insertGetId([
            'transaction_number'         => $this->generateTransactionNumber(),
            'listing_id'                 => $listing->id,
            'seller_id'                  => $listing->seller_id,
            'buyer_id'                   => $buyerId,
            'source'                     => $source,
            'offer_id'                   => $offerId,
            'auction_id'                 => $auctionId,
            'sale_price'                 => $salePrice,
            'currency'                   => $listing->currency,
            'platform_commission_rate'   => $commissionRate,
            'platform_commission_amount' => $commissionAmount,
            'seller_amount'              => $sellerAmount,
            'vat_amount'                 => $vatAmount,
            'total_with_vat'             => $totalWithVat,
            'shipping_cost'              => $shippingCost,
            'insurance_cost'             => $insuranceCost,
            'grand_total'                => $grandTotal,
            'status'                     => 'pending_payment',
            'payment_status'             => 'pending',
            'created_at'                 => $now,
            'updated_at'                 => $now,
        ]);

        // Reserve the listing
        DB::table($this->listingTable)->where('id', $listing->id)->update([
            'status'     => 'reserved',
            'updated_at' => $now,
        ]);

        return [
            'success'        => true,
            'transaction_id' => $txnId,
            'transaction'    => DB::table($this->transactionTable)->where('id', $txnId)->first(),
        ];
    }

    public function getSellerRecentTransactions(int $sellerId, int $limit = 5): \Illuminate\Support\Collection
    {
        return DB::table($this->transactionTable . ' as t')
            ->leftJoin($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->where('t.seller_id', $sellerId)
            ->orderByDesc('t.created_at')
            ->limit($limit)
            ->get(['t.*', 'l.title as listing_title', 'l.slug as listing_slug']);
    }

    public function getBuyerTransactions(int $buyerId, int $limit = 20, int $offset = 0): array
    {
        $query = DB::table($this->transactionTable . ' as t')
            ->leftJoin($this->listingTable . ' as l', 't.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 't.seller_id', '=', 's.id')
            ->where('t.buyer_id', $buyerId);
        $total = (clone $query)->count();
        $items = $query->orderByDesc('t.created_at')
            ->offset($offset)
            ->limit($limit)
            ->get([
                't.*',
                'l.title as listing_title',
                'l.slug as listing_slug',
                'l.featured_image_path as listing_image',
                's.display_name as seller_name',
                's.slug as seller_slug',
            ]);
        return ['items' => $items, 'total' => (int) $total];
    }
}
