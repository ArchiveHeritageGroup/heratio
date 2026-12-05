<?php

/**
 * MarketplaceBuyerController - buyer area: dashboard, bids, enquiries, offers, reviews, favourites, following, purchases, licences and buyer registration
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
use Illuminate\Support\Facades\DB;

/**
 * buyer area: dashboard, bids, enquiries, offers, reviews, favourites, following, purchases, licences and buyer registration
 *
 * Split out of MarketplaceController (shared code in MarketplaceControllerBase).
 */
class MarketplaceBuyerController extends MarketplaceControllerBase
{
    /**
     * GET /marketplace/my-favourites - dedicated page for the user's hearted
     * listings. Equivalent to /marketplace/browse?favourites=1 but with its
     * own breadcrumb / title / empty-state, mirroring my-bids / my-following.
     */
    public function myFavourites(Request $request)
    {
        $userId = (int) Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        $page  = max(1, (int) $request->input('page', 1));
        $limit = 24;

        $filters = $this->service->buildSearchFilters([
            'sort' => $request->input('sort'),
            'favourites_only_user_id' => $userId,
        ]);

        $results       = $this->service->getListings($filters, $page, $limit);
        $favouritedIds = $this->service->getFavouritedListingIds($userId, array_map(fn($l) => (int) $l->id, $results['items']));

        return view('marketplace::my-favourites', [
            'listings'      => $results['items'],
            'total'         => $results['total'],
            'page'          => $page,
            'limit'         => $limit,
            'favouritedIds' => $favouritedIds,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════════
    //  BUYER / USER METHODS
    // ═══════════════════════════════════════════════════════════════════

    public function dashboard(Request $request)
    {
        $userId = $this->requireAuth($request);

        $seller = $this->service->getSellerByUserId($userId);

        // Auto-provision seller profile for admins
        if (!$seller && Auth::user()->is_admin) {
            $seller = $this->service->autoProvisionAdminSeller($userId);
        }

        if (!$seller) {
            return redirect()->route('ahgmarketplace.seller-register');
        }

        $stats = $this->service->getDashboardStats($seller->id);
        $recentTransactions = $this->service->getSellerRecentTransactions($seller->id, 5);
        $pendingOfferCount = $this->service->getPendingOfferCount($seller->id);

        $recentListings = $this->service->getSellerListings($seller->id, [], 10, 0);
        $recentOffers = DB::table('marketplace_offer as o')
            ->join('marketplace_listing as l', 'l.id', '=', 'o.listing_id')
            ->where('l.seller_id', $seller->id)
            ->orderByDesc('o.created_at')
            ->limit(5)
            ->select('o.id', 'o.offer_amount', 'o.currency', 'o.status as offer_status', 'o.created_at', 'l.title as listing_title', 'l.slug as listing_slug')
            ->get();

        return view('marketplace::dashboard', [
            'seller' => $seller,
            'stats' => $stats,
            'recentTransactions' => $recentTransactions,
            'pendingOfferCount' => $pendingOfferCount,
            'recentListings' => $recentListings['items'],
            'recentListingsTotal' => $recentListings['total'],
            'recentOffers' => $recentOffers,
        ]);
    }

    public function bidForm(Request $request)
    {
        $userId = $this->requireAuth($request);

        $slug = $request->input('slug');
        if (empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        if ($listing->listing_type !== 'auction') {
            session()->flash('error', __('This listing is not an auction.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        $auction = $this->service->getAuctionForListing($listing->id);
        if (!$auction) {
            session()->flash('error', __('Auction not found for this listing.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        if ($auction->status !== 'active') {
            session()->flash('error', __('This auction is not currently active.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        if (strtotime($auction->end_time) <= time()) {
            session()->flash('error', __('This auction has ended.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        $images = $this->service->getListingImages($listing->id);
        $primaryImage = $this->service->getPrimaryImage($images);

        $currentBid = $auction->current_bid ?? $auction->starting_bid;
        $minBid = (float) $currentBid + (float) ($auction->bid_increment ?? 1);

        $bidHistory = $this->service->getBidHistory($auction->id, 5);

        return view('marketplace::bid-form', compact(
            'listing',
            'auction',
            'primaryImage',
            'currentBid',
            'minBid',
            'bidHistory',
        ));
    }

    public function bidFormPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $slug = $request->input('slug');
        $request->validate([
            'bid_amount' => 'required|numeric|min:0.01',
        ]);

        $bidAmount = (float) $request->input('bid_amount');
        $maxBid = $request->input('max_bid') ? (float) $request->input('max_bid') : null;

        $auction = $this->service->getAuctionForListingBySlug($slug);
        if (!$auction) {
            session()->flash('error', __('Auction not found.'));

            return redirect()->route('ahgmarketplace.browse');
        }

        $result = $this->service->placeBid($auction->id, $userId, $bidAmount, $maxBid);

        if ($result['success']) {
            session()->flash('notice', __('Your bid has been placed successfully.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        session()->flash('error', $result['error']);

        return redirect()->route('ahgmarketplace.bid-form', ['slug' => $slug]);
    }

    public function enquiryForm(Request $request)
    {
        $guestEnquiriesEnabled = (bool) $this->service->getSetting('guest_enquiries_enabled', true);

        if (!$guestEnquiriesEnabled && !Auth::check()) {
            session()->flash('error', __('Please log in to send an enquiry.'));

            return redirect()->route('login');
        }

        $slug = $request->input('slug');
        if (empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        $images = $this->service->getListingImages($listing->id);
        $primaryImage = $this->service->getPrimaryImage($images);

        // Pre-fill if authenticated
        $prefillName = '';
        $prefillEmail = '';
        if (Auth::check()) {
            $prefillData = $this->service->getUserPrefillData((int) Auth::id());
            $prefillName = $prefillData['name'];
            $prefillEmail = $prefillData['email'];
        }

        return view('marketplace::enquiry-form', compact(
            'listing',
            'primaryImage',
            'prefillName',
            'prefillEmail',
            'guestEnquiriesEnabled',
        ));
    }

    public function enquiryFormPost(Request $request)
    {
        $guestEnquiriesEnabled = (bool) $this->service->getSetting('guest_enquiries_enabled', true);

        if (!$guestEnquiriesEnabled && !Auth::check()) {
            session()->flash('error', __('Please log in to send an enquiry.'));

            return redirect()->route('login');
        }

        $slug = $request->input('slug');

        $request->validate([
            'enquiry_name' => 'required|string|max:255',
            'enquiry_email' => 'required|email|max:255',
            'enquiry_subject' => 'required|string|max:255',
            'enquiry_message' => 'required|string',
        ]);

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        $this->service->createEnquiry([
            'listing_id' => $listing->id,
            'user_id' => Auth::check() ? (int) Auth::id() : null,
            'name' => trim($request->input('enquiry_name')),
            'email' => trim($request->input('enquiry_email')),
            'phone' => trim($request->input('enquiry_phone', '')) ?: null,
            'subject' => trim($request->input('enquiry_subject')),
            'message' => trim($request->input('enquiry_message')),
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session()->flash('notice', __('Your enquiry has been sent successfully. The seller will respond to you by email.'));

        return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
    }

    public function offerForm(Request $request)
    {
        $userId = $this->requireAuth($request);

        $slug = $request->input('slug');
        if (empty($slug)) {
            return redirect()->route('ahgmarketplace.browse');
        }

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        if ($listing->status !== 'active') {
            session()->flash('error', __('This listing is no longer available.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        if ($listing->listing_type === 'auction') {
            session()->flash('error', __('Cannot make offers on auction listings. Please place a bid instead.'));

            return redirect()->route('ahgmarketplace.listing', ['slug' => $slug]);
        }

        $images = $this->service->getListingImages($listing->id);
        $primaryImage = $this->service->getPrimaryImage($images);
        $currencies = $this->service->getCurrencies();

        return view('marketplace::offer-form', compact('listing', 'primaryImage', 'currencies'));
    }

    public function offerFormPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $slug = $request->input('slug');

        $request->validate([
            'offer_amount' => 'required|numeric|min:0.01',
        ]);

        $listing = $this->service->getListingBySlug($slug);
        if (!$listing) {
            abort(404);
        }

        $amount = (float) $request->input('offer_amount');
        $message = trim($request->input('message', ''));

        $result = $this->service->createOffer($listing->id, $userId, $amount, $message ?: null);

        if ($result['success']) {
            session()->flash('notice', __('Your offer has been submitted successfully.'));

            return redirect()->route('ahgmarketplace.my-offers');
        }

        session()->flash('error', $result['error']);

        return redirect()->route('ahgmarketplace.offer-form', ['slug' => $slug]);
    }

    public function reviewForm(Request $request)
    {
        $userId = $this->requireAuth($request);

        $txnId = (int) $request->input('id');
        if (!$txnId) {
            return redirect()->route('ahgmarketplace.my-purchases');
        }

        $transaction = $this->service->getTransaction($txnId);
        if (!$transaction) {
            session()->flash('error', __('Transaction not found.'));

            return redirect()->route('ahgmarketplace.my-purchases');
        }

        if ((int) $transaction->buyer_id !== $userId) {
            session()->flash('error', __('You do not have permission to review this transaction.'));

            return redirect()->route('ahgmarketplace.my-purchases');
        }

        if ($transaction->status !== 'completed') {
            session()->flash('error', __('Transaction must be completed before leaving a review.'));

            return redirect()->route('ahgmarketplace.my-purchases');
        }

        if ($this->service->hasReviewed($txnId, $userId)) {
            session()->flash('error', __('You have already reviewed this transaction.'));

            return redirect()->route('ahgmarketplace.my-purchases');
        }

        return view('marketplace::review-form', compact('transaction'));
    }

    public function reviewFormPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $txnId = (int) $request->input('id');

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review_title' => 'required|string|max:255',
        ]);

        $rating = (int) $request->input('rating');
        $title = trim($request->input('review_title'));
        $comment = trim($request->input('review_comment', ''));

        $result = $this->service->createReview(
            $txnId,
            $userId,
            $rating,
            $title,
            $comment ?: null,
            'buyer_to_seller'
        );

        if ($result['success']) {
            session()->flash('notice', __('Thank you for your review!'));

            return redirect()->route('ahgmarketplace.my-purchases');
        }

        session()->flash('error', $result['error']);

        return redirect()->route('ahgmarketplace.review-form', ['id' => $txnId]);
    }

    public function myBids(Request $request)
    {
        $userId = $this->requireAuth($request);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $result = $this->service->getUserBids($userId, $limit, $offset);

        // Auctions the user has won - surfaced separately so they can pay
        $wonAuctions = DB::table('marketplace_auction as a')
            ->join('marketplace_listing as l', 'l.id', '=', 'a.listing_id')
            ->leftJoin('marketplace_transaction as t', function ($j) use ($userId) {
                $j->on('t.auction_id', '=', 'a.id')->where('t.buyer_id', '=', $userId);
            })
            ->where('a.winner_id', $userId)
            ->select(
                'a.id as auction_id', 'a.winning_bid', 'a.end_time', 'a.status',
                'l.id as listing_id', 'l.title', 'l.slug', 'l.currency', 'l.featured_image_path',
                't.id as transaction_id', 't.transaction_number', 't.payment_status'
            )
            ->orderByDesc('a.end_time')
            ->get();

        return view('marketplace::my-bids', [
            'bids' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
            'wonAuctions' => $wonAuctions,
        ]);
    }

    public function myFollowing(Request $request)
    {
        $userId = $this->requireAuth($request);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $offset = ($page - 1) * $limit;

        $result = $this->service->getFollowedSellers($userId, $limit, $offset);

        return view('marketplace::my-following', [
            'sellers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    /**
     * Cloned from PSIS marketplaceFollowAction::execute.
     * Toggles the authenticated user's follow state for a seller.
     * Returns JSON for XHR, redirects otherwise.
     */
    public function follow(Request $request)
    {
        $userId = $this->requireAuth($request);

        $request->validate([
            'seller' => 'required|string|max:255',
        ]);

        $sellerSlug = (string) $request->input('seller', '');
        $seller = $sellerSlug !== '' ? $this->service->getSellerBySlug($sellerSlug) : null;

        if (!$seller) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Seller not found'], 404);
            }
            session()->flash('error', __('Seller not found.'));
            return redirect()->route('ahgmarketplace.browse');
        }

        $followed = $this->service->toggleFollow($userId, (int) $seller->id);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'followed' => $followed,
            ]);
        }

        session()->flash(
            'notice',
            $followed ? 'You are now following this seller.' : 'You have unfollowed this seller.'
        );
        return redirect()->route('ahgmarketplace.seller', ['slug' => $sellerSlug]);
    }

    public function myOffers(Request $request)
    {
        $userId = $this->requireAuth($request);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $result = $this->service->getBuyerOffers($userId, $limit, $offset);

        return view('marketplace::my-offers', [
            'offers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    public function myOffersPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $request->validate([
            'form_action' => 'required|string|in:accept_counter,withdraw',
            'offer_id'    => 'required|integer|min:1',
        ]);

        $formAction = $request->input('form_action');
        $offerId = (int) $request->input('offer_id');

        if ($formAction === 'accept_counter') {
            $result = $this->service->acceptCounterOffer($offerId, $userId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Counter-offer accepted. A transaction has been created.' : $result['error']
            );
        } elseif ($formAction === 'withdraw') {
            $result = $this->service->withdrawOffer($offerId, $userId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Offer withdrawn successfully.' : $result['error']
            );
        }

        return redirect()->route('ahgmarketplace.my-offers');
    }

    public function myPurchases(Request $request)
    {
        $userId = $this->requireAuth($request);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $result = $this->service->getBuyerTransactions($userId, $limit, $offset);
        $reviewedMap = $this->service->getReviewedMap($result['items'], $userId);

        return view('marketplace::my-purchases', [
            'transactions' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
            'reviewedMap' => $reviewedMap,
        ]);
    }

    public function myPurchasesPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $request->validate([
            'form_action'    => 'required|string|in:confirm_receipt',
            'transaction_id' => 'required|integer|min:1',
        ]);

        if ($request->input('form_action') === 'confirm_receipt') {
            $txnId = (int) $request->input('transaction_id');
            $result = $this->service->confirmReceipt($txnId, $userId);

            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Receipt confirmed. Thank you!' : $result['error']
            );
        }

        return redirect()->route('ahgmarketplace.my-purchases');
    }

    /**
     * Unified marketplace registration landing - lets a user pick whether they
     * want to register as a buyer (no extra signup beyond their Heratio
     * account) or as a seller (full seller profile).
     */
    public function register(Request $request)
    {
        $userId = Auth::id();
        $existingSeller = $userId ? $this->service->getSellerByUserId($userId) : null;

        return view('marketplace::register', [
            'isAuthenticated' => (bool) $userId,
            'existingSeller'  => $existingSeller,
        ]);
    }

    /**
     * Buyer-side "register" entry: there's no separate buyer table - any
     * authenticated user can buy, place offers, and bid. This route ensures
     * the user is signed in (auth middleware), flashes a confirmation, and
     * sends them to the marketplace browse page.
     */
    public function buyerStart(Request $request)
    {
        $this->requireAuth($request);
        session()->flash('notice', __('You’re all set. Browse the marketplace below; your Heratio account is your buyer account.'));
        return redirect()->route('ahgmarketplace.browse');
    }

    /**
     * POST /marketplace/api/{listingId}/favourite - toggle the user's
     * favourite for a listing. Returns JSON {favourited: bool}.
     */
    public function toggleFavouriteApi(Request $request, int $listingId)
    {
        $userId = $this->requireAuth($request);
        $result = $this->service->toggleFavourite($userId, $listingId);
        return response()->json([
            'success'    => (bool) ($result['success'] ?? true),
            'favourited' => (bool) ($result['favourited'] ?? false),
        ]);
    }

    /**
     * /marketplace/my-licences - buyer's licence agreements (active + expired).
     */
    public function myLicences(Request $request)
    {
        $userId = $this->requireAuth($request);
        $this->service->expireOldLicences();
        $licences = $this->service->getLicencesForBuyer($userId);
        return view('marketplace::my-licences', compact('licences'));
    }
}
