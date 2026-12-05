<?php

/**
 * MarketplaceCheckoutController - buying and payment: buy, checkout, PayFast notify / return / cancel and listing reservations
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

use AhgMarketplace\Services\MarketplacePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * buying and payment: buy, checkout, PayFast notify / return / cancel and listing reservations
 *
 * Split out of MarketplaceController (shared code in MarketplaceControllerBase).
 */
class MarketplaceCheckoutController extends MarketplaceControllerBase
{
    // ─────────────────────────────────────────────────────────────────
    //  Phase X.3 - POST handlers cloned from PSIS marketplace actions
    // ─────────────────────────────────────────────────────────────────

    /**
     * Cloned from PSIS marketplaceBuyAction::execute.
     * Initiates purchase for a fixed-price or auction buy-now listing.
     */
    public function buy(Request $request)
    {
        $userId = $this->requireAuth($request);
        $slug = (string) $request->input('slug', '');
        if ($slug === '') {
            return redirect()->route('ahgmarketplace.browse');
        }

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }
        if (($listing->status ?? '') !== 'active') {
            session()->flash('error', __('This listing is no longer available.'));
            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }
        if (($listing->listing_type ?? '') === 'offer_only') {
            session()->flash('error', __('This listing only accepts offers.'));
            return redirect()->route('ahgmarketplace.offer-form', ['slug' => $slug]);
        }

        if (($listing->listing_type ?? '') === 'auction') {
            $auction = $this->service->getAuctionForListing((int) $listing->id);
            if (!$auction || empty($auction->buy_now_price)) {
                session()->flash('error', __('Buy Now is not available for this auction.'));
                return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
            }
            $buyResult = $this->service->buyNow((int) $auction->id, $userId);
            if (empty($buyResult['success'])) {
                session()->flash('error', $buyResult['error'] ?? 'Unable to complete Buy Now.');
                return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
            }
            $result = $this->service->createTransaction([
                'source'     => 'auction',
                'auction_id' => (int) $auction->id,
                'buyer_id'   => $userId,
            ]);
        } else {
            $result = $this->service->createTransaction([
                'source'     => 'fixed_price',
                'listing_id' => (int) $listing->id,
                'buyer_id'   => $userId,
            ]);
        }

        if (empty($result['success'])) {
            session()->flash('error', $result['error'] ?? 'Unable to complete purchase.');
            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        $txnNumber = $result['transaction']->transaction_number
            ?? ($result['transaction_id'] ?? '');
        session()->flash('notice', __('Purchase initiated. Transaction #:number created.', ['number' => $txnNumber]));
        return redirect()->route('ahgmarketplace.my-purchases');
    }

    // =========================================================================
    //  PAYMENT (PayFast) - buy-now, auction-win, ITN, return URLs
    // =========================================================================

    /**
     * Buy-now flow. Creates a transaction in pending_payment state, then
     * redirects the buyer to PayFast's process URL.
     */
    public function checkoutBuy(Request $request, int $listingId)
    {
        $userId = $this->requireAuth($request);

        // Operator-controllable gateway list. Default ['payfast'] covers the
        // current (single) supported gateway. When an operator adds Stripe /
        // PayPal etc. and toggles them in supported_payment_gateways, this
        // gate stops a removed gateway from accepting checkouts immediately
        // without needing a redeploy.
        $requestedGateway = (string) $request->input('gateway', 'payfast');
        $supported = $this->service->getSetting('supported_payment_gateways', '["payfast"]');
        if (is_string($supported)) {
            $decoded = json_decode($supported, true);
            $supported = is_array($decoded) ? $decoded : ['payfast'];
        }
        if (!in_array($requestedGateway, $supported, true)) {
            session()->flash('error', sprintf(
                'Payment gateway "%s" is not enabled. Allowed: %s.',
                $requestedGateway,
                implode(', ', $supported),
            ));
            return redirect()->route('ahgmarketplace.listing');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }
        if (!in_array($listing->status, ['active', 'published'], true)) {
            session()->flash('error', __('This listing is no longer available.'));
            return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug]);
        }
        if ($listing->listing_type === 'offer_only') {
            session()->flash('error', __('This listing only accepts offers.'));
            return redirect()->route('ahgmarketplace.offer-form', ['slug' => $listing->slug]);
        }
        if ($listing->seller_id && (int) $listing->seller_id === $this->getSellerIdForUser($userId)) {
            session()->flash('error', __('You cannot buy your own listing.'));
            return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug]);
        }

        $result = $this->service->createTransaction([
            'source'     => 'fixed_price',
            'listing_id' => (int) $listing->id,
            'buyer_id'   => $userId,
        ]);

        if (empty($result['success'])) {
            session()->flash('error', $result['error'] ?? 'Unable to start checkout.');
            return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug]);
        }

        return $this->redirectToPayFast($result, $listing, $userId);
    }

    /**
     * Auction-win flow. The auction's winner_id pays for the lot they won.
     */
    public function checkoutWin(Request $request, int $auctionId)
    {
        $userId = $this->requireAuth($request);

        $auction = DB::table('marketplace_auction')->where('id', $auctionId)->first();
        if (!$auction) {
            abort(404);
        }
        if ((int) ($auction->winner_id ?? 0) !== (int) $userId) {
            session()->flash('error', __('Only the auction winner can pay for this lot.'));
            return redirect()->route('ahgmarketplace.my-bids');
        }

        $listing = $this->service->getListingById((int) $auction->listing_id);
        if (!$listing) {
            abort(404);
        }

        // Idempotent: reuse an existing pending transaction if one was already created
        $existing = DB::table('marketplace_transaction')
            ->where('auction_id', $auctionId)
            ->where('buyer_id', $userId)
            ->whereIn('payment_status', ['pending', 'pending_payment'])
            ->first();

        if ($existing) {
            return $this->redirectToPayFast(
                ['transaction_id' => $existing->id, 'transaction' => $existing],
                $listing,
                $userId
            );
        }

        $result = $this->service->createTransaction([
            'source'     => 'auction',
            'auction_id' => $auctionId,
            'buyer_id'   => $userId,
        ]);

        if (empty($result['success'])) {
            session()->flash('error', $result['error'] ?? 'Unable to start checkout.');
            return redirect()->route('ahgmarketplace.my-bids');
        }

        return $this->redirectToPayFast($result, $listing, $userId);
    }

    /**
     * PayFast ITN webhook (server-to-server). No CSRF, no auth - verified
     * via PayFast's signature + source-IP + server-to-server validate.
     */
    public function payfastNotify(Request $request, MarketplacePaymentService $payments)
    {
        $payload = $request->all();
        $sourceIp = $request->ip();
        $mPaymentId = (string) ($payload['m_payment_id'] ?? '');
        $isCart = str_starts_with($mPaymentId, 'CART-');

        // Always log raw payloads for audit
        DB::table('ahg_payment_notifications')->insert([
            'gateway'    => 'payfast-marketplace',
            'payload'    => json_encode($payload),
            'status'     => $payload['payment_status'] ?? 'unknown',
            'order_id'   => $mPaymentId,
            'created_at' => now(),
        ]);

        if ($isCart) {
            return $this->handleCartItn($payload, $sourceIp, $mPaymentId, $payments);
        }

        $txn = $mPaymentId ? $this->service->getTransactionByNumber($mPaymentId) : null;
        if (!$txn) {
            Log::warning('[PayFast ITN] unknown transaction', ['txn_number' => $mPaymentId]);
            return response('OK', 200);
        }

        if (!$payments->verifyItn($payload, $sourceIp, $txn)) {
            Log::warning('[PayFast ITN] verification failed', ['txn' => $mPaymentId, 'ip' => $sourceIp]);
            return response('OK', 200);
        }

        $status = strtoupper((string) ($payload['payment_status'] ?? ''));
        if ($status === 'COMPLETE') {
            $this->service->markTransactionPaid(
                (int) $txn->id,
                'payfast',
                (string) ($payload['pf_payment_id'] ?? ''),
                $payload
            );

            // #84 featured-listing purchase flow: when source=feature_purchase,
            // apply is_featured=1 + featured_until=+30d to the listing.
            // markTransactionPaid above only flips the transaction's
            // payment_status; this side-effect is what the seller actually
            // paid for. Re-read the txn after markTransactionPaid since
            // applyFeatureFromTransaction reads the row.
            if (($txn->source ?? '') === \AhgMarketplace\Services\MarketplaceService::TXN_SOURCE_FEATURE) {
                $this->service->applyFeatureFromTransaction((int) $txn->id);
            }
        } elseif (in_array($status, ['FAILED', 'CANCELLED'], true)) {
            DB::table('marketplace_transaction')->where('id', $txn->id)->update([
                'payment_status' => 'failed',
                'gateway_response' => json_encode($payload),
                'updated_at' => now(),
            ]);
        }

        return response('OK', 200);
    }

    /**
     * ITN for a cart-mode payment (m_payment_id = CART-YYYYMMDD-NNNN).
     * Verifies the signature/IP/server-validate against the SUM of grand_totals
     * for transactions sharing the cart_group_id, then marks all of them paid
     * (or failed) and clears the cart rows.
     */
    private function handleCartItn(array $payload, string $sourceIp, string $cartGroupId, MarketplacePaymentService $payments): \Illuminate\Http\Response
    {
        $txns = DB::table('marketplace_transaction')->where('cart_group_id', $cartGroupId)->get();
        if ($txns->isEmpty()) {
            Log::warning('[PayFast ITN cart] unknown cart_group_id', ['group' => $cartGroupId]);
            return response('OK', 200);
        }

        $grandTotal = (float) $txns->sum('grand_total');
        $synthetic = (object) ['grand_total' => $grandTotal];
        if (!$payments->verifyItn($payload, $sourceIp, $synthetic)) {
            Log::warning('[PayFast ITN cart] verification failed', ['group' => $cartGroupId, 'ip' => $sourceIp]);
            return response('OK', 200);
        }

        $status = strtoupper((string) ($payload['payment_status'] ?? ''));
        if ($status === 'COMPLETE') {
            $buyerId = (int) ($txns->first()->buyer_id ?? 0);
            foreach ($txns as $t) {
                $this->service->markTransactionPaid(
                    (int) $t->id,
                    'payfast',
                    (string) ($payload['pf_payment_id'] ?? ''),
                    $payload
                );
            }
            // Clear the cart rows for these listings now that they're paid.
            $listingIds = $txns->pluck('listing_id')->filter()->all();
            if (!empty($listingIds) && $buyerId) {
                DB::table('cart')
                    ->where('user_id', $buyerId)
                    ->where('kind', 'marketplace')
                    ->whereIn('listing_id', $listingIds)
                    ->update(['completed_at' => now()]);
            }
        } elseif (in_array($status, ['FAILED', 'CANCELLED'], true)) {
            DB::table('marketplace_transaction')
                ->where('cart_group_id', $cartGroupId)
                ->update([
                    'payment_status' => 'failed',
                    'gateway_response' => json_encode($payload),
                    'updated_at' => now(),
                ]);
        }

        return response('OK', 200);
    }

    /** Buyer is bounced back to this URL after a successful payment. */
    public function paymentReturn(Request $request)
    {
        $key = (string) $request->input('txn');
        return view('marketplace::payment-return', $this->resolveReturnContext($key, false));
    }

    /** Buyer cancelled at PayFast - return to listing with a retry option. */
    public function paymentCancel(Request $request)
    {
        $key = (string) $request->input('txn');
        $ctx = $this->resolveReturnContext($key, true);

        // Mark pending transactions as cancelled
        if (str_starts_with($key, 'CART-')) {
            DB::table('marketplace_transaction')
                ->where('cart_group_id', $key)
                ->whereIn('payment_status', ['pending', 'pending_payment'])
                ->update(['payment_status' => 'cancelled', 'updated_at' => now()]);
        } elseif (!empty($ctx['transaction']) && in_array($ctx['transaction']->payment_status, ['pending', 'pending_payment'], true)) {
            DB::table('marketplace_transaction')->where('id', $ctx['transaction']->id)->update([
                'payment_status' => 'cancelled',
                'updated_at' => now(),
            ]);
        }
        return view('marketplace::payment-return', $ctx);
    }

    /**
     * Resolve $request['txn'] to a view context for both single and cart payments.
     */
    private function resolveReturnContext(string $key, bool $cancelled): array
    {
        if (str_starts_with($key, 'CART-')) {
            $txns = DB::table('marketplace_transaction')->where('cart_group_id', $key)->get();
            $grandTotal = (float) $txns->sum('grand_total');
            $allPaid = $txns->isNotEmpty() && $txns->every(fn ($t) => $t->payment_status === 'paid');
            $synthetic = (object) [
                'transaction_number' => $key,
                'grand_total'        => $grandTotal,
                'currency'           => $txns->first()->currency ?? 'ZAR',
                'payment_status'     => $allPaid ? 'paid' : ($cancelled ? 'cancelled' : 'pending'),
            ];
            return [
                'transaction' => $synthetic,
                'success'     => $allPaid && !$cancelled,
                'cancelled'   => $cancelled,
                'cartCount'   => $txns->count(),
            ];
        }

        $txn = $this->service->getTransactionByNumber($key);
        return [
            'transaction' => $txn,
            'success'     => $txn && $txn->payment_status === 'paid' && !$cancelled,
            'cancelled'   => $cancelled,
            'cartCount'   => 0,
        ];
    }

    /**
     * Redirect helper used by both buy-now and auction-win flows.
     */
    private function redirectToPayFast(array $result, object $listing, int $userId): \Illuminate\Http\RedirectResponse
    {
        $payments = app(MarketplacePaymentService::class);
        $txn = $result['transaction'] ?? $this->service->getTransaction((int) $result['transaction_id']);
        if (!$txn) {
            session()->flash('error', __('Transaction not found after creation.'));
            return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug]);
        }

        $userRow = DB::table('users')->where('id', $userId)->first(['name', 'email']);
        $name = $userRow->name ?? 'Buyer';
        $email = $userRow->email ?? 'buyer@example.com';

        try {
            $url = $payments->buildProcessUrl($txn, $listing, $name, $email);
        } catch (\Throwable $e) {
            Log::error('[PayFast] buildProcessUrl failed', ['err' => $e->getMessage()]);
            session()->flash('error', __('Payment gateway is not configured: :message', ['message' => $e->getMessage()]));
            return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug]);
        }

        return redirect()->away($url);
    }

    private function getSellerIdForUser(int $userId): int
    {
        $seller = $this->service->getSellerByUserId($userId);
        return $seller ? (int) $seller->id : 0;
    }

    // =========================================================================
    //  RESERVATIONS - 12-hour holds, max 2 per user per 24h
    // =========================================================================

    public function reserveListing(Request $request, int $listingId)
    {
        $userId = $this->requireAuth($request);

        $result = $this->service->reserveListing($listingId, $userId);

        if (!empty($result['success'])) {
            $expiresAt = $result['expires_at'] instanceof \DateTimeInterface
                ? \Carbon\Carbon::instance($result['expires_at'])
                : \Carbon\Carbon::parse((string) $result['expires_at']);
            session()->flash('notice', sprintf(
                'Reserved for 12 hours. Hold expires at %s - Buy Now to complete the purchase.',
                $expiresAt->format('Y-m-d H:i')
            ));
        } else {
            session()->flash('error', $result['error'] ?? 'Could not reserve this listing.');
        }

        $listing = $this->service->getListingById($listingId);
        return redirect()->route('ahgmarketplace.listing', ['slug' => $listing->slug ?? '']);
    }

    public function cancelReservation(Request $request, int $reservationId)
    {
        $userId = $this->requireAuth($request);
        $ok = $this->service->cancelReservation($reservationId, $userId);
        session()->flash($ok ? 'notice' : 'error', $ok ? 'Reservation cancelled.' : 'Could not cancel that reservation.');
        return redirect()->back();
    }
}
