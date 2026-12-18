<?php

/**
 * MarketplaceSellerController - seller area: registration, profile, artists, listings, images, collections, offers, transactions, enquiries, analytics, payouts and reviews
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
 * seller area: registration, profile, artists, listings, images, collections, offers, transactions, enquiries, analytics, payouts and reviews
 *
 * Split out of MarketplaceController (shared code in MarketplaceControllerBase).
 */
class MarketplaceSellerController extends MarketplaceControllerBase
{
    private function requireSeller(int $userId): object
    {
        $seller = $this->service->getSellerByUserId($userId);

        if (!$seller) {
            abort(redirect(route('ahgmarketplace.seller-register')));
        }

        return $seller;
    }

    /**
     * Cloned from PSIS marketplaceSellerListingPublishAction::execute.
     */
    public function sellerListingPublish(Request $request)
    {
        $userId = $this->requireAuth($request);

        $request->validate([
            'id' => 'required|integer|min:1',
        ]);

        $seller = $this->service->getSellerByUserId($userId);
        if (!$seller) {
            return redirect()->route('ahgmarketplace.seller-register');
        }

        $listingId = (int) $request->input('id');
        if ($listingId <= 0) {
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }
        if ((int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to publish this listing.'));
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $result = $this->service->publishListing($listingId);
        if (!empty($result['success'])) {
            $msg = (($result['status'] ?? '') === 'pending_review')
                ? 'Listing submitted for review. It will be active once approved.'
                : 'Listing is now active.';
            session()->flash('notice', $msg);
        } else {
            session()->flash('error', $result['error'] ?? 'Unable to publish listing.');
        }
        return redirect()->route('ahgmarketplace.seller-listings');
    }

    /**
     * Cloned from PSIS marketplaceSellerListingWithdrawAction::execute.
     */
    public function sellerListingWithdraw(Request $request)
    {
        $userId = $this->requireAuth($request);

        $request->validate([
            'id' => 'required|integer|min:1',
        ]);

        $seller = $this->service->getSellerByUserId($userId);
        if (!$seller) {
            return redirect()->route('ahgmarketplace.seller-register');
        }

        $listingId = (int) $request->input('id');
        if ($listingId <= 0) {
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }
        if ((int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to withdraw this listing.'));
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $result = $this->service->withdrawListing($listingId);
        if (!empty($result['success'])) {
            session()->flash('notice', __('Listing has been withdrawn.'));
        } else {
            session()->flash('error', $result['error'] ?? 'Unable to withdraw listing.');
        }
        return redirect()->route('ahgmarketplace.seller-listings');
    }

    // ═══════════════════════════════════════════════════════════════════
    //  SELLER METHODS
    // ═══════════════════════════════════════════════════════════════════

    public function sellerRegister(Request $request)
    {
        $userId = $this->requireAuth($request);

        $existing = $this->service->getSellerByUserId($userId);
        if ($existing) {
            return redirect()->route('ahgmarketplace.dashboard');
        }

        $sectors = ['gallery', 'museum', 'archive', 'library', 'dam'];
        // Operator-configured seller terms page; there is no built-in /marketplace/terms page.
        $termsUrl = (string) $this->service->getSetting('terms_url', '');
        if ($termsUrl === '/marketplace/terms') {
            $termsUrl = '';
        }

        return view('marketplace::seller-register', compact('sectors', 'termsUrl'));
    }

    // =========================================================================
    //  BROKER - manage artists the seller represents
    // =========================================================================

    public function sellerArtists(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $artists = $this->service->getArtistsForSeller((int) $seller->id);
        $isBroker = $this->service->isBrokerSeller($seller);

        return view('marketplace::seller-artists', compact('seller', 'artists', 'isBroker'));
    }

    public function sellerArtistCreate(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);
        $artist = null;
        return view('marketplace::seller-artist-edit', compact('seller', 'artist'));
    }

    public function sellerArtistCreatePost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'display_name'         => 'required|string|max:255',
            'bio'                  => 'nullable|string|max:5000',
            'birth_year'           => 'nullable|integer|min:1000|max:2200',
            'death_year'           => 'nullable|integer|min:1000|max:2200',
            'nationality'          => 'nullable|string|max:100',
            'contact_email'        => 'nullable|email|max:255',
            'contact_phone'        => 'nullable|string|max:50',
            'website'              => 'nullable|url|max:255',
            'default_markup_type'  => 'nullable|string|in:percentage,fixed,none',
            'default_markup_value' => 'nullable|numeric|min:0',
            'default_commission_split' => 'nullable|numeric|min:0|max:100',
            'notes'                => 'nullable|string|max:2000',
        ]);

        $result = $this->service->createArtist((int) $seller->id, $request->only([
            'display_name', 'bio', 'birth_year', 'death_year', 'nationality',
            'contact_email', 'contact_phone', 'website',
            'default_markup_type', 'default_markup_value', 'default_commission_split',
            'notes',
        ]));

        if (!empty($result['success'])) {
            session()->flash('notice', __('Artist “:name” added.', ['name' => $request->input('display_name')]));
            return redirect()->route('ahgmarketplace.seller-artists');
        }
        session()->flash('error', $result['error'] ?? 'Failed to add artist.');
        return redirect()->route('ahgmarketplace.seller-artist-create');
    }

    public function sellerArtistEdit(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $artistId = (int) $request->input('id');
        $artist = $this->service->getArtistById($artistId);
        if (!$artist || (int) $artist->seller_id !== (int) $seller->id) {
            abort(404);
        }
        return view('marketplace::seller-artist-edit', compact('seller', 'artist'));
    }

    public function sellerArtistEditPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'id'                   => 'required|integer|min:1',
            'display_name'         => 'required|string|max:255',
            'bio'                  => 'nullable|string|max:5000',
            'birth_year'           => 'nullable|integer|min:1000|max:2200',
            'death_year'           => 'nullable|integer|min:1000|max:2200',
            'nationality'          => 'nullable|string|max:100',
            'contact_email'        => 'nullable|email|max:255',
            'contact_phone'        => 'nullable|string|max:50',
            'website'              => 'nullable|url|max:255',
            'default_markup_type'  => 'nullable|string|in:percentage,fixed,none',
            'default_markup_value' => 'nullable|numeric|min:0',
            'default_commission_split' => 'nullable|numeric|min:0|max:100',
            'notes'                => 'nullable|string|max:2000',
            'status'               => 'nullable|string|in:active,inactive',
        ]);

        $artistId = (int) $request->input('id');
        $artist = $this->service->getArtistById($artistId);
        if (!$artist || (int) $artist->seller_id !== (int) $seller->id) {
            abort(404);
        }

        $result = $this->service->updateArtist($artistId, $request->only([
            'display_name', 'bio', 'birth_year', 'death_year', 'nationality',
            'contact_email', 'contact_phone', 'website',
            'default_markup_type', 'default_markup_value', 'default_commission_split',
            'notes', 'status',
        ]));

        session()->flash($result['success'] ? 'notice' : 'error', $result['success'] ? 'Artist updated.' : ($result['error'] ?? 'Failed to update artist.'));
        return redirect()->route('ahgmarketplace.seller-artists');
    }

    public function sellerArtistDelete(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $artistId = (int) $request->input('id');
        $artist = $this->service->getArtistById($artistId);
        if (!$artist || (int) $artist->seller_id !== (int) $seller->id) {
            abort(404);
        }

        $result = $this->service->deleteArtist($artistId);
        session()->flash($result['success'] ? 'notice' : 'error', $result['success'] ? 'Artist removed.' : ($result['error'] ?? 'Failed.'));
        return redirect()->route('ahgmarketplace.seller-artists');
    }

    public function sellerRegisterPost(Request $request)
    {
        $userId = $this->requireAuth($request);

        $existing = $this->service->getSellerByUserId($userId);
        if ($existing) {
            return redirect()->route('ahgmarketplace.dashboard');
        }

        $request->validate([
            'display_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'accept_terms' => 'required|accepted',
        ]);

        $data = [
            'display_name' => trim($request->input('display_name')),
            'seller_type' => $request->input('seller_type', 'artist'),
            'email' => trim($request->input('email')),
            'bio' => trim($request->input('bio', '')),
            'country' => trim($request->input('country', '')),
            'city' => trim($request->input('city', '')),
            'website' => trim($request->input('website', '')),
            'instagram' => trim($request->input('instagram', '')),
            'phone' => trim($request->input('phone', '')),
        ];

        $selectedSectors = $request->input('sectors');
        if (is_array($selectedSectors) && !empty($selectedSectors)) {
            $data['sectors'] = $selectedSectors;
        }

        $result = $this->service->registerSeller($userId, $data);

        if ($result['success']) {
            session()->flash('notice', __('Welcome! Your seller profile has been created.'));

            return redirect()->route('ahgmarketplace.dashboard');
        }

        session()->flash('error', $result['error']);

        return redirect()->route('ahgmarketplace.seller-register');
    }

    public function sellerProfile(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $currencies = $this->service->getCurrencies();

        return view('marketplace::seller-profile', compact('seller', 'currencies'));
    }

    public function sellerProfilePost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'display_name'    => 'required|string|max:255',
            'seller_type'     => 'nullable|string|max:53',
            'bio'             => 'nullable|string|max:5000',
            'country'         => 'nullable|string|max:100',
            'city'            => 'nullable|string|max:100',
            'website'         => 'nullable|url|max:255',
            'instagram'       => 'nullable|string|max:255',
            'email'           => 'nullable|email|max:255',
            'phone'           => 'nullable|string|max:50',
            'payout_method'   => 'nullable|string|max:45',
            'payout_currency' => 'nullable|string|size:3',
            'sectors'         => 'nullable|array',
            'sectors.*'       => 'string|max:50',
            'avatar'          => 'nullable|image|max:5120',
            'banner'          => 'nullable|image|max:10240',
        ]);

        $data = [
            'display_name' => trim($request->input('display_name', '')),
            'seller_type' => $request->input('seller_type', $seller->seller_type),
            'bio' => trim($request->input('bio', '')),
            'country' => trim($request->input('country', '')),
            'city' => trim($request->input('city', '')),
            'website' => trim($request->input('website', '')),
            'instagram' => trim($request->input('instagram', '')),
            'email' => trim($request->input('email', '')),
            'phone' => trim($request->input('phone', '')),
            'payout_method' => $request->input('payout_method', 'bank_transfer'),
            'payout_currency' => $request->input('payout_currency', 'ZAR'),
            'notify_on_reservation'        => $request->boolean('notify_on_reservation') ? 1 : 0,
            'notify_reservation_reminders' => $request->boolean('notify_reservation_reminders') ? 1 : 0,
            'notify_on_reservation_expiry' => $request->boolean('notify_on_reservation_expiry') ? 1 : 0,
        ];

        $selectedSectors = $request->input('sectors');
        if (is_array($selectedSectors)) {
            $data['sectors'] = $selectedSectors;
        }

        // Handle avatar upload
        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $data['avatar_path'] = $this->service->uploadAvatar($seller->id, $request->file('avatar'));
        }

        // Handle banner upload
        if ($request->hasFile('banner') && $request->file('banner')->isValid()) {
            $data['banner_path'] = $this->service->uploadBanner($seller->id, $request->file('banner'));
        }

        $result = $this->service->updateSellerProfile($seller->id, $data);

        if ($result['success']) {
            session()->flash('notice', __('Profile updated successfully.'));
        } else {
            session()->flash('error', $result['error']);
        }

        return redirect()->route('ahgmarketplace.seller-profile');
    }

    public function sellerListings(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $statusFilter = $request->input('status', '');
        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $filters = [];
        if (!empty($statusFilter)) {
            $filters['status'] = $statusFilter;
        }

        $result = $this->service->getSellerListings($seller->id, $filters, $limit, $offset);

        // #84 featured-listing fee + currency for the per-row Feature button.
        // When fee=0 the blade hides the button entirely so no half-built UX
        // surface is shown to operators who haven't configured the price.
        $featureFee = (float) $this->service->getSetting('featured_listing_fee', 0);
        $featureCurrency = (string) $this->service->getSetting('default_currency', 'ZAR');

        return view('marketplace::seller-listings', [
            'seller' => $seller,
            'listings' => $result['items'],
            'total' => $result['total'],
            'statusFilter' => $statusFilter,
            'page' => $page,
            'featureFee' => $featureFee,
            'featureCurrency' => $featureCurrency,
        ]);
    }

    public function sellerListingCreate(Request $request)
    {
        $userId = $this->requireAuth($request);

        $seller = $this->service->getSellerByUserId($userId);
        if (!$seller && Auth::user()->is_admin) {
            return redirect()->route('ahgmarketplace.dashboard');
        }
        if (!$seller) {
            return redirect()->route('ahgmarketplace.seller-register');
        }

        $sectors = ['gallery', 'museum', 'archive', 'library', 'dam'];
        $categories = $this->service->getCategories();
        $currencies = $this->service->getCurrencies();

        // Pre-fill from information object if ?io= parameter provided
        $prefill = null;
        $ioId = (int) $request->input('io', 0);
        if ($ioId > 0) {
            $prefill = $this->service->getIOPrefillData($ioId);
        }

        $brokerArtists = $this->service->isBrokerSeller($seller)
            ? $this->service->getArtistsForSeller((int) $seller->id, true)
            : collect();
        $licenceTypes = $this->service->getLicenceTypes();

        // Settings the listing-create form needs to surface to sellers:
        // min price floor, featured-listing fee, and the operator-configurable
        // terms URL. Each is a one-time read; defaults mirror the install seed.
        $minListingPrice = (float) $this->service->getSetting('min_listing_price', 1.00);
        $featuredListingFee = (float) $this->service->getSetting('featured_listing_fee', 0);
        $termsUrl = (string) $this->service->getSetting('terms_url', '/marketplace/terms');
        $maxListingImages = (int) $this->service->getSetting('max_listing_images', 10);

        return view('marketplace::seller-listing-create', compact(
            'seller',
            'sectors',
            'categories',
            'currencies',
            'prefill',
            'brokerArtists',
            'licenceTypes',
            'minListingPrice',
            'featuredListingFee',
            'termsUrl',
            'maxListingImages',
        ));
    }

    public function sellerListingCreatePost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'title' => 'required|string|max:255',
            'sector' => 'required|string|in:gallery,museum,archive,library,dam',
            'listing_type' => 'required|string|in:fixed_price,auction,offer_only,licence,3d_model',
        ]);

        // Anti-scam floor: settings.min_listing_price gates whatever fixed-price
        // / buy-now / reserve value the seller submitted. Listings of type
        // offer_only or licence skip the floor since they don't carry a base
        // price upfront.
        $minPrice = (float) $this->service->getSetting('min_listing_price', 1.00);
        if ($minPrice > 0
            && in_array($request->input('listing_type'), ['fixed_price', 'auction', '3d_model'], true)
        ) {
            $submittedPrice = (float) $request->input('price', 0);
            if ($submittedPrice > 0 && $submittedPrice < $minPrice) {
                $currency = (string) $this->service->getSetting('default_currency', 'ZAR');
                return back()
                    ->withInput()
                    ->withErrors(['price' => sprintf(
                        'Listing price must be at least %s %.2f',
                        $currency,
                        $minPrice,
                    )]);
            }
        }

        // Broker mode - when an artist is selected, compute price from base + markup
        $artistId = (int) $request->input('artist_id', 0) ?: null;
        $artistBasePrice = $request->filled('artist_base_price') ? (float) $request->input('artist_base_price') : null;
        $markupType = $request->input('markup_type') ?: null;
        $markupValue = $request->filled('markup_value') ? (float) $request->input('markup_value') : null;

        $artistNameFromBroker = null;
        if ($artistId) {
            $artist = $this->service->getArtistById($artistId);
            if (!$artist || (int) $artist->seller_id !== (int) $seller->id) {
                session()->flash('error', __('Selected artist is not in your roster.'));
                return redirect()->route('ahgmarketplace.seller-listing-create');
            }
            $artistNameFromBroker = $artist->display_name;
            // Apply artist defaults if the seller didn't override
            if (!$markupType) { $markupType = $artist->default_markup_type; }
            if ($markupValue === null) { $markupValue = (float) $artist->default_markup_value; }
        }

        $rawPrice = $request->filled('price') ? (float) $request->input('price') : null;
        $finalPrice = $artistBasePrice !== null
            ? $this->service->computePriceFromMarkup($artistBasePrice, $markupType, $markupValue)
            : $rawPrice;

        $data = [
            'title' => trim($request->input('title')),
            'sector' => $request->input('sector'),
            'listing_type' => $request->input('listing_type'),
            'information_object_id' => $request->input('information_object_id') ?: null,
            'category_id' => $request->input('category_id') ?: null,
            'description' => trim($request->input('description', '')),
            'price' => $finalPrice,
            'currency' => $request->input('currency', 'ZAR'),
            'minimum_offer' => $request->input('minimum_offer') ? (float) $request->input('minimum_offer') : null,
            'artist_id' => $artistId,
            'artist_name' => $artistNameFromBroker ?: trim($request->input('artist_name', '')),
            'artist_base_price' => $artistBasePrice,
            'markup_type' => $artistBasePrice !== null ? $markupType : null,
            'markup_value' => $artistBasePrice !== null ? $markupValue : null,
            'medium' => trim($request->input('medium', '')),
            'dimensions' => trim($request->input('dimensions', '')),
            'year_created' => trim($request->input('year_created', '')),
            'provenance' => trim($request->input('provenance', '')),
            'condition_rating' => $request->input('condition_rating') ?: null,
            'condition_description' => trim($request->input('condition_description', '')),
            'is_digital' => $request->input('is_digital') ? 1 : 0,
            'requires_shipping' => $request->input('requires_shipping') ? 1 : 0,
            'shipping_from_country' => trim($request->input('shipping_from_country', '')),
            'shipping_domestic_price' => $request->input('shipping_domestic_price') ? (float) $request->input('shipping_domestic_price') : null,
            'shipping_international_price' => $request->input('shipping_international_price') ? (float) $request->input('shipping_international_price') : null,
        ];

        // Licence template fields - only when listing_type=licence
        if ($request->input('listing_type') === 'licence') {
            $data['requires_shipping'] = 0;
            $data['is_physical'] = 0;
            $data['is_digital'] = 1;
            $data['licence_template_type'] = $request->input('licence_template_type', 'standard');
            $data['licence_template_duration_days'] = $request->filled('licence_template_duration_days')
                ? (int) $request->input('licence_template_duration_days') : null;
            $data['licence_template_scope'] = trim($request->input('licence_template_scope', '')) ?: null;
            $data['licence_template_territory'] = trim($request->input('licence_template_territory', 'Worldwide'));
            $data['licence_template_exclusivity'] = $request->input('licence_template_exclusivity', 'non-exclusive');
            $data['licence_template_attribution_required'] = $request->boolean('licence_template_attribution_required') ? 1 : 0;
            $data['licence_template_modifications_allowed'] = $request->boolean('licence_template_modifications_allowed') ? 1 : 0;
            $data['licence_template_sublicensing_allowed'] = $request->boolean('licence_template_sublicensing_allowed') ? 1 : 0;
            $data['licence_template_max_copies'] = $request->filled('licence_template_max_copies')
                ? (int) $request->input('licence_template_max_copies') : null;
        }

        $data['seller_id'] = $seller->id;
        $result = $this->service->createListing($data);

        if (!empty($result['success']) && $artistId) {
            DB::table('marketplace_artist')->where('id', $artistId)->increment('total_listings');
        }

        if ($result['success']) {
            // If the listing is linked to a GLAM record, default its primary
            // image to the linked record's reference/master image. The user can
            // override on the listing-images page.
            $this->service->defaultListingImageFromIo((int) $result['id']);

            session()->flash('notice', __('Listing created. Add images to complete your listing.'));

            return redirect()->route('ahgmarketplace.seller-listing-images', ['id' => $result['id']]);
        }

        session()->flash('error', $result['error'] ?? 'Failed to create listing.');

        return redirect()->route('ahgmarketplace.seller-listing-create');
    }

    /**
     * #84 featured-listing purchase flow: initiate PayFast checkout for the
     * featured_listing_fee. The seller is BOTH the seller and buyer of this
     * transaction (self-purchase to promote their own listing). On payment
     * COMPLETE the ITN handler flips is_featured=1 + sets featured_until
     * to now+30 days. When the operator hasn't set a fee (=0) the route
     * returns a flash and bounces back without creating a transaction.
     */
    public function sellerListingFeature(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);
        $listingId = (int) $request->input('id');
        if (!$listingId) return redirect()->route('ahgmarketplace.seller-listings');

        $listing = $this->service->getListingById($listingId);
        if (!$listing) abort(404);
        if ((int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to feature this listing.'));
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $fee = (float) $this->service->getSetting('featured_listing_fee', 0);
        if ($fee <= 0) {
            session()->flash('error', __('Featured-listing fee is not configured. Contact the marketplace operator.'));
            return redirect()->route('ahgmarketplace.seller-listing-edit', ['id' => $listingId]);
        }

        $txn = $this->service->createFeaturePurchaseTransaction($listingId, $userId);
        if (!$txn) {
            session()->flash('error', __('Could not create feature-purchase transaction.'));
            return redirect()->route('ahgmarketplace.seller-listing-edit', ['id' => $listingId]);
        }

        try {
            $payments = app(\AhgMarketplace\Services\MarketplacePaymentService::class);
            $buyerName = trim(($seller->display_name ?? '') ?: 'Seller');
            $buyerEmail = (string) (DB::table('user')->where('id', $userId)->value('email') ?? '');
            $url = $payments->buildProcessUrl($txn, $listing, $buyerName, $buyerEmail);
            return redirect()->away($url);
        } catch (\Throwable $e) {
            session()->flash('error', __('Could not initiate payment: :message', ['message' => $e->getMessage()]));
            return redirect()->route('ahgmarketplace.seller-listing-edit', ['id' => $listingId]);
        }
    }

    public function sellerListingEdit(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $listingId = (int) $request->input('id');
        if (!$listingId) {
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }

        if ((int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to edit this listing.'));

            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $sectors = ['gallery', 'museum', 'archive', 'library', 'dam'];
        $categories = $this->service->getCategories();
        $currencies = $this->service->getCurrencies();
        $licenceTypes = $this->service->getLicenceTypes();
        $brokerArtists = $this->service->isBrokerSeller($seller)
            ? $this->service->getArtistsForSeller((int) $seller->id, true)
            : collect();

        return view('marketplace::seller-listing-edit', compact(
            'seller',
            'listing',
            'sectors',
            'categories',
            'currencies',
            'licenceTypes',
            'brokerArtists',
        ));
    }

    public function sellerListingEditPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $listingId = (int) $request->input('id');
        if (!$listingId) {
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing || (int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to edit this listing.'));

            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'listing_type' => 'nullable|string|in:fixed_price,auction,offer_only,licence,3d_model',
        ]);

        $newType = $request->input('listing_type', $listing->listing_type);

        // Broker mode - recompute price from base + markup if seller passes them
        $artistId = (int) $request->input('artist_id', 0) ?: null;
        $artistBasePrice = $request->filled('artist_base_price') ? (float) $request->input('artist_base_price') : null;
        $markupType = $request->input('markup_type') ?: null;
        $markupValue = $request->filled('markup_value') ? (float) $request->input('markup_value') : null;
        $artistName = trim($request->input('artist_name', ''));
        if ($artistId) {
            $artist = $this->service->getArtistById($artistId);
            if ($artist && (int) $artist->seller_id === (int) $seller->id) {
                $artistName = $artist->display_name;
                if (!$markupType) { $markupType = $artist->default_markup_type; }
                if ($markupValue === null) { $markupValue = (float) $artist->default_markup_value; }
            }
        }
        $rawPrice = $request->filled('price') ? (float) $request->input('price') : null;
        $finalPrice = $artistBasePrice !== null
            ? $this->service->computePriceFromMarkup($artistBasePrice, $markupType, $markupValue)
            : $rawPrice;

        $data = [
            'title' => trim($request->input('title')),
            'sector' => $request->input('sector', $listing->sector),
            'listing_type' => $newType,
            'category_id' => $request->input('category_id') ?: null,
            'description' => trim($request->input('description', '')),
            'price' => $finalPrice,
            'currency' => $request->input('currency', 'ZAR'),
            'minimum_offer' => $request->input('minimum_offer') ? (float) $request->input('minimum_offer') : null,
            'artist_id' => $artistId,
            'artist_name' => $artistName,
            'artist_base_price' => $artistBasePrice,
            'markup_type' => $artistBasePrice !== null ? $markupType : null,
            'markup_value' => $artistBasePrice !== null ? $markupValue : null,
            'medium' => trim($request->input('medium', '')),
            'dimensions' => trim($request->input('dimensions', '')),
            'year_created' => trim($request->input('year_created', '')),
            'provenance' => trim($request->input('provenance', '')),
            'condition_rating' => $request->input('condition_rating') ?: null,
            'condition_description' => trim($request->input('condition_description', '')),
            'is_digital' => $request->input('is_digital') ? 1 : 0,
            'requires_shipping' => $request->input('requires_shipping') ? 1 : 0,
            'shipping_from_country' => trim($request->input('shipping_from_country', '')),
            'shipping_domestic_price' => $request->input('shipping_domestic_price') ? (float) $request->input('shipping_domestic_price') : null,
            'shipping_international_price' => $request->input('shipping_international_price') ? (float) $request->input('shipping_international_price') : null,
        ];

        // Licence template fields - write when listing is a licence; clear when changing away
        if ($newType === 'licence') {
            $data['requires_shipping'] = 0;
            $data['is_physical'] = 0;
            $data['is_digital'] = 1;
            $data['licence_template_type'] = $request->input('licence_template_type', 'standard');
            $data['licence_template_duration_days'] = $request->filled('licence_template_duration_days')
                ? (int) $request->input('licence_template_duration_days') : null;
            $data['licence_template_scope'] = trim($request->input('licence_template_scope', '')) ?: null;
            $data['licence_template_territory'] = trim($request->input('licence_template_territory', 'Worldwide'));
            $data['licence_template_exclusivity'] = $request->input('licence_template_exclusivity', 'non-exclusive');
            $data['licence_template_attribution_required'] = $request->boolean('licence_template_attribution_required') ? 1 : 0;
            $data['licence_template_modifications_allowed'] = $request->boolean('licence_template_modifications_allowed') ? 1 : 0;
            $data['licence_template_sublicensing_allowed'] = $request->boolean('licence_template_sublicensing_allowed') ? 1 : 0;
            $data['licence_template_max_copies'] = $request->filled('licence_template_max_copies')
                ? (int) $request->input('licence_template_max_copies') : null;
        } elseif ($listing->listing_type === 'licence' && $newType !== 'licence') {
            // Switching away from licence - wipe template (existing agreements are unaffected)
            $data['licence_template_type'] = null;
            $data['licence_template_duration_days'] = null;
            $data['licence_template_scope'] = null;
            $data['licence_template_territory'] = null;
            $data['licence_template_exclusivity'] = null;
            $data['licence_template_attribution_required'] = 0;
            $data['licence_template_modifications_allowed'] = 0;
            $data['licence_template_sublicensing_allowed'] = 0;
            $data['licence_template_max_copies'] = null;
        }

        $result = $this->service->updateListing($listingId, $data);

        if ($result['success']) {
            session()->flash('notice', __('Listing updated successfully.'));
        } else {
            session()->flash('error', $result['error']);
        }

        return redirect()->route('ahgmarketplace.seller-listing-edit', ['id' => $listingId]);
    }

    public function sellerListingImages(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $listingId = (int) $request->input('id');
        if (!$listingId) {
            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }

        if ((int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to manage this listing.'));

            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $maxImages = (int) $this->service->getSetting('max_listing_images', 10);

        // If the listing has no images yet but is linked to a GLAM record with
        // digital objects, auto-attach the linked record's reference/master image
        // as the primary image so the listing isn't blank on the public site.
        if ($this->service->defaultListingImageFromIo($listingId)) {
            session()->flash('notice', __('Used the linked GLAM record’s image as the default. Upload your own to replace it.'));
        }

        $images = $this->service->getListingImages($listingId);

        return view('marketplace::seller-listing-images', compact(
            'listing',
            'images',
            'maxImages',
        ));
    }

    public function sellerListingImagesPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'id'            => 'required|integer|min:1',
            'form_action'   => 'required|string|in:upload,set_primary,delete',
            'image_id'      => 'nullable|integer|min:1',
            'caption'       => 'nullable|string|max:500',
            'image_file'    => 'nullable|image|mimes:jpeg,png,gif,webp|max:10240',
        ]);

        $listingId = (int) $request->input('id');
        $listing = $this->service->getListingById($listingId);
        if (!$listing || (int) $listing->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to manage this listing.'));

            return redirect()->route('ahgmarketplace.seller-listings');
        }

        $formAction = $request->input('form_action', '');

        if ($formAction === 'upload') {
            $maxImages = (int) $this->service->getSetting('max_listing_images', 10);
            $currentImages = $this->service->getListingImages($listingId);

            if (count($currentImages) >= $maxImages) {
                session()->flash('error', __('Maximum image limit reached (:count).', ['count' => $maxImages]));
            } elseif (!$request->hasFile('image_file') || !$request->file('image_file')->isValid()) {
                session()->flash('error', __('Please select an image to upload.'));
            } else {
                $file = $request->file('image_file');

                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($file->getMimeType(), $allowedTypes)) {
                    session()->flash('error', __('Invalid file type. Allowed: JPEG, PNG, GIF, WebP.'));
                } elseif ($file->getSize() > 10 * 1024 * 1024) {
                    session()->flash('error', __('File size exceeds the 10 MB limit.'));
                } else {
                    $caption = trim($request->input('caption', ''));
                    $result = $this->service->uploadListingImage($listingId, $file, $caption, count($currentImages));

                    if ($result) {
                        session()->flash('notice', __('Image uploaded successfully.'));
                    } else {
                        session()->flash('error', __('Failed to upload image. Please try again.'));
                    }
                }
            }
        } elseif ($formAction === 'set_primary') {
            $imageId = (int) $request->input('image_id');
            if ($imageId) {
                $this->service->setPrimaryImage($listingId, $imageId);
                session()->flash('notice', __('Primary image updated.'));
            }
        } elseif ($formAction === 'delete') {
            $imageId = (int) $request->input('image_id');
            if ($imageId) {
                $this->service->deleteListingImage($imageId);
                session()->flash('notice', __('Image removed.'));
            }
        }

        return redirect()->route('ahgmarketplace.seller-listing-images', ['id' => $listingId]);
    }

    public function sellerCollections(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $collections = $this->service->getSellerCollections($seller->id);

        return view('marketplace::seller-collections', compact('seller', 'collections'));
    }

    public function sellerCollectionsPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'form_action'   => 'required|string|in:delete',
            'collection_id' => 'required|integer|min:1',
        ]);

        $formAction = $request->input('form_action', '');

        if ($formAction === 'delete') {
            $collectionId = (int) $request->input('collection_id');
            if ($collectionId) {
                $result = $this->service->deleteCollection($collectionId);
                session()->flash(
                    $result['success'] ? 'notice' : 'error',
                    $result['success'] ? 'Collection deleted.' : $result['error']
                );
            }
        }

        return redirect()->route('ahgmarketplace.seller-collections');
    }

    public function sellerCollectionCreate(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        return view('marketplace::seller-collection-create', compact('seller'));
    }

    public function sellerCollectionCreatePost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $data = [
            'title' => trim($request->input('title')),
            'description' => trim($request->input('description', '')) ?: null,
            'is_public' => $request->input('is_public', 1) ? 1 : 0,
        ];

        // Handle cover image upload
        if ($request->hasFile('cover_image') && $request->file('cover_image')->isValid()) {
            $data['cover_image_path'] = $this->service->uploadCollectionCover($seller->id, $request->file('cover_image'));
        }

        $result = $this->service->createCollection($seller->id, $data);

        if ($result['success']) {
            session()->flash('notice', __('Collection created successfully.'));

            return redirect()->route('ahgmarketplace.seller-collections');
        }

        session()->flash('error', $result['error']);

        return redirect()->route('ahgmarketplace.seller-collection-create');
    }

    public function sellerOffers(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $statusFilter = $request->input('status', '');
        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $statusParam = !empty($statusFilter) ? $statusFilter : null;
        $result = $this->service->getSellerOffers($seller->id, $statusParam, $limit, $offset);

        return view('marketplace::seller-offers', [
            'seller' => $seller,
            'offers' => $result['items'],
            'total' => $result['total'],
            'statusFilter' => $statusFilter,
            'page' => $page,
        ]);
    }

    public function sellerOfferRespond(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $offerId = (int) $request->input('id');
        if (!$offerId) {
            return redirect()->route('ahgmarketplace.seller-offers');
        }

        $offer = $this->service->getOfferWithDetails($offerId);
        if (!$offer) {
            abort(404);
        }

        if ((int) $offer->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to respond to this offer.'));

            return redirect()->route('ahgmarketplace.seller-offers');
        }

        return view('marketplace::seller-offer-respond', compact('offer'));
    }

    public function sellerOfferRespondPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'id'              => 'required|integer|min:1',
            'form_action'     => 'required|string|in:accept,reject,counter',
            'seller_response' => 'nullable|string|max:2000',
            'counter_amount'  => 'nullable|numeric|min:0.01|max:99999999.99',
        ]);

        $offerId = (int) $request->input('id');
        if (!$offerId) {
            return redirect()->route('ahgmarketplace.seller-offers');
        }

        $offer = $this->service->getOfferWithDetails($offerId);
        if (!$offer || (int) $offer->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to respond to this offer.'));

            return redirect()->route('ahgmarketplace.seller-offers');
        }

        $formAction = $request->input('form_action', '');
        $response = trim($request->input('seller_response', ''));

        if ($formAction === 'accept') {
            $result = $this->service->acceptOffer($offerId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Offer accepted. A transaction will be created for the buyer.' : $result['error']
            );
        } elseif ($formAction === 'reject') {
            $result = $this->service->rejectOffer($offerId, $response ?: null);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Offer rejected.' : $result['error']
            );
        } elseif ($formAction === 'counter') {
            $counterAmount = (float) $request->input('counter_amount');
            if ($counterAmount <= 0) {
                session()->flash('error', __('Counter amount must be greater than zero.'));

                return redirect()->route('ahgmarketplace.seller-offer-respond', ['id' => $offerId]);
            }

            $result = $this->service->counterOffer($offerId, $counterAmount, $response ?: null);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Counter-offer sent.' : $result['error']
            );
        }

        return redirect()->route('ahgmarketplace.seller-offers');
    }

    public function sellerTransactions(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $result = $this->service->getSellerTransactions($seller->id, $limit, $offset);

        return view('marketplace::seller-transactions', [
            'seller' => $seller,
            'transactions' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
        ]);
    }

    public function sellerTransactionDetail(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $txnId = (int) $request->input('id');
        if (!$txnId) {
            return redirect()->route('ahgmarketplace.seller-transactions');
        }

        $transaction = $this->service->getTransaction($txnId);
        if (!$transaction) {
            abort(404);
        }

        if ((int) $transaction->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to view this transaction.'));

            return redirect()->route('ahgmarketplace.seller-transactions');
        }

        return view('marketplace::seller-transaction-detail', compact('transaction'));
    }

    public function sellerTransactionDetailPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'id'              => 'required|integer|min:1',
            'tracking_number' => 'nullable|string|max:255',
            'courier'         => 'nullable|string|max:255',
            'shipping_status' => 'nullable|string|in:pending,preparing,shipped,in_transit,delivered,returned',
        ]);

        $txnId = (int) $request->input('id');
        if (!$txnId) {
            return redirect()->route('ahgmarketplace.seller-transactions');
        }

        $transaction = $this->service->getTransaction($txnId);
        if (!$transaction || (int) $transaction->seller_id !== (int) $seller->id) {
            session()->flash('error', __('You do not have permission to update this transaction.'));

            return redirect()->route('ahgmarketplace.seller-transactions');
        }

        $shippingData = array_filter([
            'tracking_number' => trim($request->input('tracking_number', '')),
            'courier' => trim($request->input('courier', '')),
            'shipping_status' => $request->input('shipping_status', ''),
        ], fn ($v) => $v !== '');

        if (!empty($shippingData)) {
            $result = $this->service->updateShipping($txnId, $shippingData);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Shipping information updated.' : $result['error']
            );
        }

        return redirect()->route('ahgmarketplace.seller-transaction-detail', ['id' => $txnId]);
    }

    public function sellerEnquiries(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $statusFilter = $request->input('status', '');
        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $statusParam = !empty($statusFilter) ? $statusFilter : null;
        $result = $this->service->getSellerEnquiries($seller->id, $statusParam, $limit, $offset);

        return view('marketplace::seller-enquiries', [
            'seller' => $seller,
            'enquiries' => $result['items'],
            'total' => $result['total'],
            'statusFilter' => $statusFilter,
            'page' => $page,
        ]);
    }

    public function sellerEnquiriesPost(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $request->validate([
            'form_action'   => 'required|string|in:reply',
            'enquiry_id'    => 'required|integer|min:1',
            'reply_message' => 'required|string|min:1|max:5000',
        ]);

        $formAction = $request->input('form_action', '');

        if ($formAction === 'reply') {
            $enquiryId = (int) $request->input('enquiry_id');
            $reply = trim($request->input('reply_message', ''));

            if (!$enquiryId || empty($reply)) {
                session()->flash('error', __('Reply message is required.'));
            } else {
                $result = $this->service->replyToEnquiry($enquiryId, $reply);
                session()->flash(
                    $result['success'] ? 'notice' : 'error',
                    $result['success'] ? 'Reply sent successfully.' : ($result['error'] ?? 'Enquiry not found.')
                );
            }
        }

        return redirect()->route('ahgmarketplace.seller-enquiries');
    }

    public function sellerAnalytics(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $monthlyRevenue = $this->service->getMonthlyRevenue($seller->id, 12);
        $revenueStats = $this->service->getRevenueStats($seller->id);
        $topListings = $this->service->getTopListingsByViews($seller->id, 10);
        $topSelling = $this->service->getTopSellingListings($seller->id, 10);
        $sectorBreakdown = $this->service->getSectorBreakdown($seller->id);

        return view('marketplace::seller-analytics', [
            'seller' => $seller,
            'listingTotals' => $this->service->getSellerListingTotals($seller->id),
            'monthlyRevenue' => $monthlyRevenue,
            'revenueStats' => $revenueStats,
            'topListings' => $topListings,
            'topSelling' => $topSelling,
            'sectorBreakdown' => $sectorBreakdown,
        ]);
    }

    public function sellerPayouts(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $page = max(1, (int) $request->input('page', 1));
        $payoutsResult = $this->service->getSellerPayouts($seller->id, 20, ($page - 1) * 20);
        $pendingAmount = $this->service->getSellerPendingPayoutAmount($seller->id);

        return view('marketplace::seller-payouts', [
            'seller' => $seller,
            'payouts' => $payoutsResult['items'],
            'total' => $payoutsResult['total'],
            'page' => $page,
            'pendingAmount' => $pendingAmount,
        ]);
    }

    public function sellerReviews(Request $request)
    {
        $userId = $this->requireAuth($request);
        $seller = $this->requireSeller($userId);

        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $reviewsResult = $this->service->getSellerReviews($seller->id, $limit, $offset);
        $ratingStats = $this->service->getRatingStats($seller->id);

        return view('marketplace::seller-reviews', [
            'seller' => $seller,
            'reviews' => $reviewsResult['items'],
            'reviewTotal' => $reviewsResult['total'],
            'page' => $page,
            'ratingStats' => $ratingStats,
        ]);
    }
}
