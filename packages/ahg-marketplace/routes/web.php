<?php

use Illuminate\Support\Facades\Route;

$controller = \AhgMarketplace\Controllers\MarketplaceController::class;

// ─── Public routes (no auth required) ─────────────────────────────
Route::prefix('marketplace')->middleware(['web'])->group(function () use ($controller) {
    Route::get('/browse', [$controller, 'browse'])->name('ahgmarketplace.browse');
    Route::get('/search', [$controller, 'search'])->name('ahgmarketplace.search');
    Route::get('/listing', [$controller, 'listing'])->name('ahgmarketplace.listing');
    Route::get('/category', [$controller, 'category'])->name('ahgmarketplace.category');
    Route::get('/sector', [$controller, 'sector'])->name('ahgmarketplace.sector');
    Route::get('/featured', [$controller, 'featured'])->name('ahgmarketplace.featured');
    Route::get('/auction-browse', [$controller, 'auctionBrowse'])->name('ahgmarketplace.auction-browse');
    Route::get('/collection', [$controller, 'collection'])->name('ahgmarketplace.collection');
    Route::get('/seller', [$controller, 'seller'])->name('ahgmarketplace.seller');

    // Enquiry form (may allow guest)
    Route::get('/enquiry-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'enquiryForm'])->name('ahgmarketplace.enquiry-form');
    Route::post('/enquiry-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'enquiryFormPost'])->name('ahgmarketplace.enquiry-form.post')->middleware('acl:create');

    // Unified registration chooser (buyer or seller)
    Route::get('/register', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'register'])->name('ahgmarketplace.register');
});

// Buyer "start" entry - auth-only convenience route.
Route::prefix('marketplace')->middleware(['web', 'auth'])->group(function () use ($controller) {
    Route::get('/buyer/start', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'buyerStart'])->name('ahgmarketplace.buyer-start');

    // Checkout - buy-now (fixed-price) and auction-win flows
    Route::post('/checkout/buy/{listingId}', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'checkoutBuy'])
        ->where('listingId', '[0-9]+')
        ->name('ahgmarketplace.checkout-buy');
    Route::post('/checkout/win/{auctionId}', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'checkoutWin'])
        ->where('auctionId', '[0-9]+')
        ->name('ahgmarketplace.checkout-win');

    // Buyer return URLs from PayFast
    Route::get('/payment/return', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'paymentReturn'])->name('ahgmarketplace.payment-return');
    Route::get('/payment/cancel', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'paymentCancel'])->name('ahgmarketplace.payment-cancel');
});

// PayFast ITN webhook - public, no CSRF (excepted in bootstrap/app.php),
// verified by signature + IP + server-to-server validate
Route::post('/marketplace/payfast/notify', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'payfastNotify'])
    ->middleware('web')
    ->name('ahgmarketplace.payfast-notify');

// ─── Authenticated user routes (buyer) ────────────────────────────
Route::prefix('marketplace')->middleware(['web', 'auth'])->group(function () use ($controller) {
    // Dashboard
    Route::get('/dashboard', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'dashboard'])->name('ahgmarketplace.dashboard');

    // Bid form
    Route::get('/bid-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'bidForm'])->name('ahgmarketplace.bid-form');
    Route::post('/bid-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'bidFormPost'])->name('ahgmarketplace.bid-form.post')->middleware('acl:create');

    // Offer form
    Route::get('/offer-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'offerForm'])->name('ahgmarketplace.offer-form');
    Route::post('/offer-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'offerFormPost'])->name('ahgmarketplace.offer-form.post')->middleware('acl:create');

    // Review form
    Route::get('/review-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'reviewForm'])->name('ahgmarketplace.review-form');
    Route::post('/review-form', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'reviewFormPost'])->name('ahgmarketplace.review-form.post')->middleware('acl:create');

    // My pages
    Route::get('/my-bids', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myBids'])->name('ahgmarketplace.my-bids');
    Route::get('/my-following', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myFollowing'])->name('ahgmarketplace.my-following');
    Route::get('/my-favourites', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myFavourites'])->name('ahgmarketplace.my-favourites');

    Route::get('/my-offers', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myOffers'])->name('ahgmarketplace.my-offers');
    Route::post('/my-offers', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myOffersPost'])->name('ahgmarketplace.my-offers.post')->middleware('acl:update');

    Route::get('/my-purchases', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myPurchases'])->name('ahgmarketplace.my-purchases');
    Route::post('/my-purchases', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myPurchasesPost'])->name('ahgmarketplace.my-purchases.post')->middleware('acl:update');
    Route::get('/my-licences', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'myLicences'])->name('ahgmarketplace.my-licences');
    Route::post('/api/{listingId}/favourite', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'toggleFavouriteApi'])
        ->where('listingId', '[0-9]+')
        ->name('ahgmarketplace.favourite-toggle');

    // Phase X.3 - cloned from PSIS marketplace actions
    Route::match(['get', 'post'], '/buy', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'buy'])->name('ahgmarketplace.buy')->middleware('acl:create');
    Route::post('/follow', [\AhgMarketplace\Controllers\MarketplaceBuyerController::class, 'follow'])->name('ahgmarketplace.follow')->middleware('acl:update');

    // Reservations - 12-hour holds, max 2 per user per 24h
    Route::post('/listing/reserve/{listingId}', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'reserveListing'])
        ->where('listingId', '[0-9]+')
        ->name('ahgmarketplace.reserve');
    Route::post('/reservation/cancel/{reservationId}', [\AhgMarketplace\Controllers\MarketplaceCheckoutController::class, 'cancelReservation'])
        ->where('reservationId', '[0-9]+')
        ->name('ahgmarketplace.reservation-cancel');
});

// Broker artist management - for sellers acting on behalf of multiple artists
Route::prefix('marketplace/seller')->middleware(['web', 'auth'])->group(function () use ($controller) {
    Route::get('/artists', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtists'])->name('ahgmarketplace.seller-artists');
    Route::get('/artist/create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtistCreate'])->name('ahgmarketplace.seller-artist-create');
    Route::post('/artist/create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtistCreatePost'])->name('ahgmarketplace.seller-artist-create.post')->middleware('acl:create');
    Route::get('/artist/edit', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtistEdit'])->name('ahgmarketplace.seller-artist-edit');
    Route::post('/artist/edit', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtistEditPost'])->name('ahgmarketplace.seller-artist-edit.post')->middleware('acl:update');
    Route::post('/artist/delete', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerArtistDelete'])->name('ahgmarketplace.seller-artist-delete')->middleware('acl:delete');
});

// ─── Seller routes (authenticated) ───────────────────────────────
Route::prefix('marketplace/seller')->middleware(['web', 'auth'])->group(function () use ($controller) {
    // Registration
    Route::get('/register', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerRegister'])->name('ahgmarketplace.seller-register');
    Route::post('/register', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerRegisterPost'])->name('ahgmarketplace.seller-register.post')->middleware('acl:create');

    // Profile
    Route::get('/profile', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerProfile'])->name('ahgmarketplace.seller-profile');
    Route::post('/profile', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerProfilePost'])->name('ahgmarketplace.seller-profile.post')->middleware('acl:update');

    // Listings
    Route::get('/listings', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListings'])->name('ahgmarketplace.seller-listings');

    Route::get('/listing-create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingCreate'])->name('ahgmarketplace.seller-listing-create');
    Route::post('/listing-create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingCreatePost'])->name('ahgmarketplace.seller-listing-create.post')->middleware('acl:create');

    Route::get('/listing-edit', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingEdit'])->name('ahgmarketplace.seller-listing-edit');
    Route::post('/listing-edit', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingEditPost'])->name('ahgmarketplace.seller-listing-edit.post')->middleware('acl:update');

    // #84 featured-listing purchase: POST initiates PayFast checkout for the
    // seller-pays-to-promote-own-listing flow. ITN COMPLETE -> sets
    // is_featured=1 + featured_until=now+30d.
    Route::post('/listing-feature', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingFeature'])
        ->name('ahgmarketplace.seller-listing-feature')
        ->middleware('acl:update');

    Route::get('/listing-images', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingImages'])->name('ahgmarketplace.seller-listing-images');
    Route::post('/listing-images', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingImagesPost'])->name('ahgmarketplace.seller-listing-images.post')->middleware('acl:update');

    // Collections
    Route::get('/collections', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerCollections'])->name('ahgmarketplace.seller-collections');
    Route::post('/collections', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerCollectionsPost'])->name('ahgmarketplace.seller-collections.post')->middleware('acl:update');

    Route::get('/collection-create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerCollectionCreate'])->name('ahgmarketplace.seller-collection-create');
    Route::post('/collection-create', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerCollectionCreatePost'])->name('ahgmarketplace.seller-collection-create.post')->middleware('acl:create');

    // Offers
    Route::get('/offers', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerOffers'])->name('ahgmarketplace.seller-offers');

    Route::get('/offer-respond', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerOfferRespond'])->name('ahgmarketplace.seller-offer-respond');
    Route::post('/offer-respond', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerOfferRespondPost'])->name('ahgmarketplace.seller-offer-respond.post')->middleware('acl:update');

    // Transactions
    Route::get('/transactions', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerTransactions'])->name('ahgmarketplace.seller-transactions');

    Route::get('/transaction-detail', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerTransactionDetail'])->name('ahgmarketplace.seller-transaction-detail');
    Route::post('/transaction-detail', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerTransactionDetailPost'])->name('ahgmarketplace.seller-transaction-detail.post')->middleware('acl:update');

    // Enquiries
    Route::get('/enquiries', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerEnquiries'])->name('ahgmarketplace.seller-enquiries');
    Route::post('/enquiries', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerEnquiriesPost'])->name('ahgmarketplace.seller-enquiries.post')->middleware('acl:update');

    // Analytics, Payouts, Reviews (read-only)
    Route::get('/analytics', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerAnalytics'])->name('ahgmarketplace.seller-analytics');
    Route::get('/payouts', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerPayouts'])->name('ahgmarketplace.seller-payouts');
    Route::get('/reviews', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerReviews'])->name('ahgmarketplace.seller-reviews');

    // Phase X.3 - cloned from PSIS seller-listing-publish/withdraw actions
    Route::post('/listing-publish', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingPublish'])->name('ahgmarketplace.seller-listing-publish')->middleware('acl:update');
    Route::post('/listing-withdraw', [\AhgMarketplace\Controllers\MarketplaceSellerController::class, 'sellerListingWithdraw'])->name('ahgmarketplace.seller-listing-withdraw')->middleware('acl:update');
});

// ─── Admin routes ─────────────────────────────────────────────────
Route::prefix('admin/marketplace')->middleware(['web', 'auth'])->group(function () use ($controller) {
    Route::get('/dashboard', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminDashboard'])->name('ahgmarketplace.admin-dashboard');

    Route::get('/listings', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminListings'])->name('ahgmarketplace.admin-listings');

    Route::get('/listing-review', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminListingReview'])->name('ahgmarketplace.admin-listing-review');
    Route::post('/listing-review', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminListingReviewPost'])->name('ahgmarketplace.admin-listing-review.post')->middleware('acl:update');

    Route::get('/categories', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminCategories'])->name('ahgmarketplace.admin-categories');
    Route::post('/categories', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminCategoriesPost'])->name('ahgmarketplace.admin-categories.post')->middleware('acl:update');

    Route::get('/currencies', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminCurrencies'])->name('ahgmarketplace.admin-currencies');
    Route::post('/currencies', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminCurrenciesPost'])->name('ahgmarketplace.admin-currencies.post')->middleware('acl:update');

    Route::get('/sellers', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminSellers'])->name('ahgmarketplace.admin-sellers');

    Route::get('/seller-verify', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminSellerVerify'])->name('ahgmarketplace.admin-seller-verify');
    Route::post('/seller-verify', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminSellerVerifyPost'])->name('ahgmarketplace.admin-seller-verify.post')->middleware('acl:update');

    Route::get('/transactions', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminTransactions'])->name('ahgmarketplace.admin-transactions');

    Route::get('/payouts', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminPayouts'])->name('ahgmarketplace.admin-payouts');
    Route::post('/payouts-batch', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminPayoutsBatchPost'])->name('ahgmarketplace.admin-payouts-batch')->middleware('acl:update');

    // Issue #736 - CSV upload + commit (two-phase). Path matches brief:
    // POST /admin/marketplace/payouts/batch
    Route::post('/payouts/batch', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminPayoutsBatchCsv'])
        ->name('ahgmarketplace.admin-payouts-batch-csv')
        ->middleware('acl:update');

    Route::get('/reports', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminReports'])->name('ahgmarketplace.admin-reports');

    Route::get('/reviews', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminReviews'])->name('ahgmarketplace.admin-reviews');
    Route::post('/reviews', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminReviewsPost'])->name('ahgmarketplace.admin-reviews.post')->middleware('acl:update');

    Route::get('/settings', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminSettings'])->name('ahgmarketplace.admin-settings');
    Route::post('/settings', [\AhgMarketplace\Controllers\MarketplaceAdminController::class, 'adminSettingsPost'])->name('ahgmarketplace.admin-settings.post')->middleware('acl:update');
});
