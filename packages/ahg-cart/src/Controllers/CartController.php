<?php

/**
 * CartController - Controller for Heratio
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

namespace AhgCart\Controllers;

use AhgCart\Services\CartService;
use AhgCart\Services\EcommerceService;
use AhgCore\Services\AclService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    private CartService $cartService;

    private EcommerceService $ecommerceService;

    public function __construct(CartService $cartService, EcommerceService $ecommerceService)
    {
        $this->cartService = $cartService;
        $this->ecommerceService = $ecommerceService;
    }

    public function browse(Request $request)
    {
        $userId = Auth::id();
        $sessionId = $request->session()->getId();

        // Merge guest cart on login (the session id changes at sign-in, so
        // checkout keeps the guest one - heratio#1768).
        if ($userId) {
            $this->cartService->mergeGuestCart((string) $request->session()->pull('cart_guest_session', $sessionId), $userId);
        }

        $items = $this->cartService->getCart($userId, $userId ? null : $sessionId);
        $isEcommerce = $this->ecommerceService->isEcommerceEnabled();
        $productTypes = $isEcommerce ? $this->ecommerceService->getProductTypes() : collect();
        $pricing = $isEcommerce ? $this->ecommerceService->getProductPricing() : collect();

        // Marketplace cart (separate kind) - listings the user wants to buy
        $marketplaceCart = $this->cartService->getMarketplaceCart($userId, $userId ? null : $sessionId);

        return view('ahg-cart::browse', compact('items', 'isEcommerce', 'productTypes', 'pricing', 'marketplaceCart'));
    }

    /**
     * POST /cart/listing/add/{listingId} - add a marketplace listing to the cart.
     */
    public function addListing(Request $request, int $listingId)
    {
        $userId = Auth::id();
        if (! $userId) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => false, 'reason' => 'unauthenticated'], 401);
            }

            return redirect()->route('login');
        }

        $added = $this->cartService->addListingToCart($userId, null, $listingId);
        $count = $this->cartService->getCartCount($userId, null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'added' => $added,
                'already' => ! $added,
                'cart_count' => $count,
                'message' => $added ? __('Listing added to your cart.') : 'Already in your cart (or no longer active).',
            ]);
        }

        if ($added) {
            return redirect()->route('cart.browse')->with('success', __('Listing added to your cart.'));
        }

        return redirect()->route('cart.browse')->with('info', __('That listing is already in your cart (or no longer active.'));
    }

    /**
     * POST /cart/marketplace/checkout - combined PayFast checkout for every
     * marketplace listing currently in the cart.
     *
     * Strategy: create one marketplace_transaction per cart item in
     * pending_payment state, all sharing a generated cart_group_id and a
     * common transaction_number prefix. Redirect the buyer to PayFast with
     * the parent group id as m_payment_id and the combined total. The ITN
     * handler matches payments back via cart_group_id.
     */
    public function marketplaceCheckout(Request $request)
    {
        $userId = Auth::id();
        if (! $userId) {
            return redirect()->route('login');
        }

        $cart = $this->cartService->getMarketplaceCart($userId, null);
        if ($cart['items']->isEmpty()) {
            return redirect()->route('cart.browse')->with('error', __('Your marketplace cart is empty.'));
        }

        $payments = app(\AhgMarketplace\Services\MarketplacePaymentService::class);
        $marketplace = app(\AhgMarketplace\Services\MarketplaceService::class);

        $groupId = $this->generateCartGroupId();
        $createdTxnIds = [];
        $listingsCovered = [];

        foreach ($cart['items'] as $i => $item) {
            // Skip self-buy
            $listing = $marketplace->getListingById((int) $item->listing_id);
            if (! $listing) {
                continue;
            }
            $sellerForBuyer = $marketplace->getSellerByUserId($userId);
            if ($sellerForBuyer && (int) $sellerForBuyer->id === (int) $listing->seller_id) {
                continue;
            }

            $result = $marketplace->createTransaction([
                'source' => 'fixed_price',
                'listing_id' => (int) $item->listing_id,
                'buyer_id' => $userId,
            ]);
            if (empty($result['success'])) {
                continue;
            }
            $txnId = (int) ($result['transaction_id'] ?? ($result['transaction']->id ?? 0));
            if (! $txnId) {
                continue;
            }

            DB::table('marketplace_transaction')
                ->where('id', $txnId)
                ->update(['cart_group_id' => $groupId, 'updated_at' => now()]);

            $createdTxnIds[] = $txnId;
            $listingsCovered[] = (int) $item->listing_id;
        }

        if (empty($createdTxnIds)) {
            return redirect()->route('cart.browse')->with('error', __('No payable items in your cart.'));
        }

        $grandTotal = (float) DB::table('marketplace_transaction')
            ->where('cart_group_id', $groupId)
            ->sum('grand_total');

        // Build a synthetic "transaction" object for PayFast - group id as
        // identifier, summed grand_total. Reuse the first listing's title for
        // a friendly item_name.
        $firstListing = $marketplace->getListingById($listingsCovered[0]);
        $syntheticTxn = (object) [
            'id' => 0,
            'transaction_number' => $groupId,
            'grand_total' => number_format($grandTotal, 2, '.', ''),
            'currency' => $cart['currency'],
        ];
        $itemTitle = count($createdTxnIds) === 1
            ? ($firstListing->title ?? 'Marketplace purchase')
            : 'Marketplace cart ('.count($createdTxnIds).' items)';
        $syntheticListing = (object) [
            'title' => $itemTitle,
            'description' => 'Combined PayFast checkout for '.count($createdTxnIds).' marketplace listing(s).',
        ];

        $userRow = DB::table('users')->where('id', $userId)->first(['name', 'email']);
        $name = $userRow->name ?? 'Buyer';
        $email = $userRow->email ?? 'buyer@example.com';

        try {
            $url = $payments->buildProcessUrl($syntheticTxn, $syntheticListing, $name, $email);
        } catch (\Throwable $e) {
            return redirect()->route('cart.browse')->with('error', __('Payment gateway is not configured: :message', ['message' => $e->getMessage()]));
        }

        return redirect()->away($url);
    }

    /**
     * Demo-mode cart checkout - used when e-commerce is disabled. Creates
     * marketplace_transaction rows with payment_gateway=demo + status=paid,
     * marks the cart items as completed (so they don't reappear in the cart),
     * but leaves the underlying marketplace_listing rows on 'active' so
     * the same demo can be repeated.
     */
    public function marketplaceDemoCheckout(Request $request)
    {
        $userId = Auth::id();
        if (! $userId) {
            return redirect()->route('login');
        }

        $ecommerce = app(\AhgCart\Services\EcommerceService::class);
        if ($ecommerce->isEcommerceEnabled()) {
            session()->flash('error', __('E-commerce is enabled - use the real PayFast checkout.'));

            return redirect()->route('cart.browse');
        }

        $cart = $this->cartService->getMarketplaceCart($userId, null);
        if ($cart['items']->isEmpty()) {
            return redirect()->route('cart.browse')->with('error', __('Your marketplace cart is empty.'));
        }

        $marketplace = app(\AhgMarketplace\Services\MarketplaceService::class);
        $createdTxns = [];

        foreach ($cart['items'] as $item) {
            $listing = $marketplace->getListingById((int) $item->listing_id);
            if (! $listing) {
                continue;
            }
            $sellerForBuyer = $marketplace->getSellerByUserId($userId);
            if ($sellerForBuyer && (int) $sellerForBuyer->id === (int) $listing->seller_id) {
                continue; // skip self-buy
            }

            $result = $marketplace->createTransaction([
                'source' => 'fixed_price',
                'listing_id' => (int) $item->listing_id,
                'buyer_id' => $userId,
            ]);
            if (empty($result['success'])) {
                continue;
            }
            $txnId = (int) ($result['transaction_id'] ?? ($result['transaction']->id ?? 0));
            if (! $txnId) {
                continue;
            }

            // Mark the demo transaction as paid without flipping the listing
            // to 'sold' (so the demo data stays available for repeated demos).
            DB::table('marketplace_transaction')
                ->where('id', $txnId)
                ->update([
                    'payment_status' => 'paid',
                    'payment_gateway' => 'demo',
                    'payment_transaction_id' => 'TXN-DEMO-'.random_int(10000, 99999),
                    'gateway_response' => json_encode(['demo' => true, 'note' => 'simulated payment - e-commerce disabled']),
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);
            $createdTxns[] = $txnId;

            // If the listing was on a reservation hold, release it back to
            // 'active' (so it stays buyable for the next demo run) and mark
            // any matching reservation row as converted.
            DB::table('marketplace_listing')
                ->where('id', $item->listing_id)
                ->where('status', 'reserved')
                ->update([
                    'status' => 'active',
                    'reserved_by_user_id' => null,
                    'reserved_until' => null,
                    'updated_at' => now(),
                ]);
            DB::table('marketplace_reservation')
                ->where('listing_id', $item->listing_id)
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->update(['status' => 'converted', 'updated_at' => now()]);
        }

        // Clear the cart rows
        DB::table('cart')
            ->where('user_id', $userId)
            ->where('kind', 'marketplace')
            ->whereNull('completed_at')
            ->update(['completed_at' => now()]);

        $count = count($createdTxns);
        $total = (float) DB::table('marketplace_transaction')->whereIn('id', $createdTxns)->sum('grand_total');

        session()->flash('notice', sprintf(
            'Demo sale completed - %d listing%s simulated for %s %s. Listings remain available for further demos.',
            $count,
            $count === 1 ? '' : 's',
            $cart['currency'],
            number_format($total, 2)
        ));

        return redirect()->route('cart.browse');
    }

    private function generateCartGroupId(): string
    {
        $date = date('Ymd');
        $last = DB::table('marketplace_transaction')
            ->where('cart_group_id', 'LIKE', 'CART-'.$date.'-%')
            ->orderByDesc('id')
            ->first();
        $seq = 1;
        if ($last && ! empty($last->cart_group_id)) {
            $parts = explode('-', $last->cart_group_id);
            $seq = (int) end($parts) + 1;
        }

        return sprintf('CART-%s-%04d', $date, $seq);
    }

    public function add(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        // Resolve object from slug
        $slugRow = DB::table('slug')->where('slug', $slug)->first();
        if (! $slugRow) {
            return redirect()->back()->with('error', __('Item not found.'));
        }

        $title = DB::table('information_object_i18n')
            ->where('id', $slugRow->object_id)
            ->where('culture', $culture)
            ->value('title') ?? $slug;

        $userId = Auth::id();
        $sessionId = $request->session()->getId();

        $added = $this->cartService->addToCart($userId, $userId ? null : $sessionId, $slugRow->object_id, $title, $slug);

        if ($added) {
            return redirect()->back()->with('success', __('Item added to cart.'));
        }

        return redirect()->back()->with('info', __('Item is already in your cart.'));
    }

    public function remove(Request $request, int $id)
    {
        $this->cartService->removeItem($id, Auth::id(), session()->getId());

        return redirect()->route('cart.browse')->with('success', __('Item removed from cart.'));
    }

    /**
     * POST /cart/listing/remove/{listingId} - remove a marketplace listing
     * from the cart by listing_id. AJAX-friendly counterpart of `remove(id)`.
     */
    public function removeListing(Request $request, int $listingId)
    {
        $userId = Auth::id();
        if (! $userId) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => false, 'reason' => 'unauthenticated'], 401);
            }

            return redirect()->route('login');
        }

        $removed = $this->cartService->removeListingFromCart($userId, $listingId);
        $count = $this->cartService->getCartCount($userId, null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'removed' => $removed,
                'cart_count' => $count,
            ]);
        }

        return redirect()->route('cart.browse')->with('success', __('Listing removed from cart.'));
    }

    public function clear(Request $request)
    {
        $this->cartService->clearAll(Auth::id(), $request->session()->getId());

        return redirect()->route('cart.browse')->with('success', __('Cart cleared.'));
    }

    public function checkout(Request $request)
    {
        $userId = Auth::id();
        $sessionId = $request->session()->getId();
        if ($userId) {
            $this->cartService->mergeGuestCart((string) $request->session()->pull('cart_guest_session', $sessionId), $userId);
        }
        $items = $this->cartService->getCart($userId, $userId ? null : $sessionId);

        if ($items->isEmpty()) {
            return redirect()->route('cart.browse')->with('error', __('Your cart is empty.'));
        }

        $isEcommerce = $this->ecommerceService->isEcommerceEnabled();

        if ($request->isMethod('post')) {
            // heratio#1769: the user's type must allow reproduction requests.
            if (! \AhgCore\Services\UserType::allows($userId, 'can_request_reproductions')) {
                return redirect()->route('cart.browse')->with('error', __('Your user type does not allow reproduction requests. Please contact us.'));
            }
            if ($isEcommerce) {
                return $this->processEcommerceCheckout($request, $items);
            }

            return $this->processStandardCheckout($request, $items);
        }

        $totals = $isEcommerce ? $this->ecommerceService->calculateCartTotals($items) : null;

        return view('ahg-cart::checkout', compact('items', 'isEcommerce', 'totals') + [
            'plannedUseOptions' => \AhgCore\Support\DropdownOptions::resolve('cart_planned_use', []),
        ]);
    }

    private function processStandardCheckout(Request $request, $items): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'rtp_name' => 'required|string|max:50',
            'rtp_surname' => 'required|string|max:50',
            'rtp_email' => 'required|email|max:50',
            'rtp_phone' => 'nullable|string|max:50',
            'rtp_institution' => 'nullable|string|max:200',
            'rtp_planned_use' => 'nullable|string|max:100',
            'rtp_motivation' => 'nullable|string|max:5000',
            'rtp_need_image_by' => 'nullable|date',
        ]);

        // heratio#1768: one request for the whole basket, owned by a signed-in
        // user so it can be tracked, quoted and released to them.
        if (! Auth::check()) {
            $request->session()->put('cart_guest_session', $request->session()->getId());
            $request->session()->flashInput($request->except('_token'));

            return redirect()->guest(route('login'))->with('info', __('Sign in to send your request. Your basket is kept.'));
        }

        $requestId = $this->ecommerceService->createRequestFromCart((int) Auth::id(), $request->only([
            'rtp_name', 'rtp_surname', 'rtp_email', 'rtp_phone',
            'rtp_institution', 'rtp_planned_use', 'rtp_motivation', 'rtp_need_image_by',
        ]), $items);

        return redirect()->route('accessRequest.view', $requestId)
            ->with('success', __('Your request for :count records has been submitted.', ['count' => $items->count()]));
    }

    /**
     * heratio#1774: the requester accepts a quotation; an order is raised for
     * it and they go on to pay. Release follows the verified payment.
     */
    public function acceptQuote(int $id)
    {
        $svc = app(\AhgAccessRequest\Services\AccessRequestService::class);
        $req = $svc->getRequest($id);
        abort_unless($req && (int) $req->user_id === (int) Auth::id(), 404);
        if ($req->status !== 'quoted' || (float) $req->quote_amount <= 0) {
            return redirect()->route('accessRequest.view', $id)->with('error', __('This request has no quotation waiting.'));
        }
        if (! \AhgCore\Services\UserType::allows((int) Auth::id(), 'can_request_reproductions')) {
            return redirect()->route('accessRequest.view', $id)->with('error', __('Your user type does not allow reproduction requests. Please contact us.'));
        }
        $orderId = $this->ecommerceService->createOrderForQuote($req, $svc->getScopes($id));
        if ((int) $req->order_id !== $orderId) {
            $svc->linkOrder($id, $orderId, (int) Auth::id());
        }

        return redirect()->route('cart.order-confirmation', $orderId);
    }

    private function processEcommerceCheckout(Request $request, $items): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
        ]);

        $totals = $this->ecommerceService->calculateCartTotals($items);

        $orderId = $this->ecommerceService->createOrderFromCart([
            'user_id' => Auth::id(),
            'session_id' => $request->session()->getId(),
            'subtotal' => $totals['subtotal'],
            'vat_amount' => $totals['vat_amount'],
            'total' => $totals['total'],
            'currency' => $totals['currency'],
            'customer_name' => $request->input('customer_name'),
            'customer_email' => $request->input('customer_email'),
            'customer_phone' => $request->input('customer_phone', ''),
            'billing_address' => $request->input('billing_address', ''),
            'notes' => $request->input('notes', ''),
        ], $totals['items']);

        // heratio#1770: nothing to pay (the user's type has free access) -
        // the order is settled at once and the records released.
        if ((float) $totals['total'] <= 0 && Auth::check()) {
            DB::table('ahg_order')->where('id', $orderId)->update(['status' => 'paid', 'paid_at' => now(), 'payment_reference' => 'free', 'updated_at' => now()]);
            \AhgCore\Services\ReleaseLinkService::issueForOrder($orderId);

            return redirect()->route('cart.order-confirmation', $orderId)->with('success', __('No charge for your user type. Your files are ready.'));
        }

        return redirect()->route('cart.order-confirmation', $orderId)->with('success', __('Order placed successfully.'));
    }

    /** heratio#1770: subscription tiers a signed-in user can take out. */
    public function subscriptions()
    {
        $tiers = \Illuminate\Support\Facades\Schema::hasTable('ahg_subscription_tier')
            ? DB::table('ahg_subscription_tier as t')->join('research_researcher_type as rt', 'rt.id', '=', 't.researcher_type_id')
                ->where('t.is_active', 1)->orderBy('t.sort_order')->orderBy('t.price')
                ->get(['t.*', 'rt.name as type_name', 'rt.discount_percent', 'rt.free_access', 'rt.can_remote_access'])
            : collect();
        $mine = Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('ahg_user_subscription')
            ? DB::table('ahg_user_subscription as s')->join('ahg_subscription_tier as t', 't.id', '=', 's.tier_id')
                ->where('s.user_id', Auth::id())->orderByDesc('s.id')->get(['s.*', 't.name as tier_name'])
            : collect();
        $type = \AhgCore\Services\UserType::forUser(Auth::id());
        $currency = $this->ecommerceService->getSettings()->currency ?? 'ZAR';

        return view('ahg-cart::subscriptions', compact('tiers', 'mine', 'type', 'currency'));
    }

    /** Take out a tier: a free tier starts at once; a paid one raises an order to pay. */
    public function subscribe(int $tierId)
    {
        $tier = DB::table('ahg_subscription_tier')->where('id', $tierId)->where('is_active', 1)->first();
        abort_unless($tier, 404);
        $userId = (int) Auth::id();
        $subId = DB::table('ahg_user_subscription')->insertGetId([
            'user_id' => $userId, 'tier_id' => $tier->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ((float) $tier->price <= 0) {
            $this->ecommerceService->activateSubscription($subId);

            return redirect()->route('cart.subscriptions')->with('success', __('Subscription started.'));
        }
        $orderId = $this->ecommerceService->createOrderForSubscription($subId);

        return redirect()->route('cart.order-confirmation', $orderId);
    }

    public function orders()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $orders = $this->ecommerceService->getUserOrders(Auth::id());

        return view('ahg-cart::orders', compact('orders'));
    }

    public function orderConfirmation(int $id)
    {
        $order = $this->ecommerceService->getOrder($id);
        if (! $order) {
            abort(404);
        }
        // Ownership gate (#1359): order-confirmation carries customer PII
        // (name / email / billing). Only the order's owner - matched by user_id
        // for an authenticated buyer, or session_id for guest checkout - or an
        // admin may view it. Previously this was public, an IDOR over order ids.
        if (! $this->canViewOrder($order)) {
            abort(403);
        }
        $items = $this->ecommerceService->getOrderItems($id);

        return view('ahg-cart::order-confirmation', compact('order', 'items'));
    }

    /** True if the current request may view this order (owner or admin). */
    private function canViewOrder(object $order): bool
    {
        if (Auth::check()) {
            $uid = (int) Auth::id();

            return (int) ($order->user_id ?? 0) === $uid || AclService::canAdmin($uid);
        }

        // Guest checkout: the order must belong to the caller's own session.
        return ! empty($order->session_id) && $order->session_id === session()->getId();
    }

    public function thankYou()
    {
        return view('ahg-cart::thank-you');
    }

    // Admin routes
    public function adminOrders(Request $request)
    {
        $page = max(1, (int) $request->get('page', 1));
        $status = $request->get('status');
        $data = $this->ecommerceService->getAllOrders($page, 20, $status);
        $stats = $this->ecommerceService->getOrderStats();

        return view('ahg-cart::admin.orders', array_merge($data, ['stats' => $stats, 'filterStatus' => $status]));
    }

    public function adminSettings(Request $request)
    {
        if ($request->isMethod('post')) {
            $actionType = $request->input('action_type', 'save_settings');

            if ($actionType === 'save_pricing') {
                $this->savePricing($request);

                return redirect()->route('cart.admin.settings', ['tab' => 'pricing'])->with('success', __('Product pricing updated.'));
            }

            // heratio#1770: subscription tiers.
            if ($actionType === 'save_tier') {
                $data = $request->validate([
                    'tier_id' => 'nullable|integer',
                    'tier_name' => 'required|string|max:150',
                    'tier_description' => 'nullable|string|max:2000',
                    'tier_type_id' => 'required|integer|exists:research_researcher_type,id',
                    'tier_price' => 'required|numeric|min:0|max:9999999',
                    'tier_months' => 'required|integer|min:1|max:120',
                    'tier_sort' => 'nullable|integer',
                ]);
                $row = [
                    'name' => $data['tier_name'], 'description' => $data['tier_description'] ?? null,
                    'researcher_type_id' => (int) $data['tier_type_id'], 'price' => round((float) $data['tier_price'], 2),
                    'period_months' => (int) $data['tier_months'], 'sort_order' => (int) ($data['tier_sort'] ?? 100),
                    'is_active' => $request->boolean('tier_active') ? 1 : 0, 'updated_at' => now(),
                ];
                empty($data['tier_id'])
                    ? DB::table('ahg_subscription_tier')->insert($row + ['created_at' => now()])
                    : DB::table('ahg_subscription_tier')->where('id', (int) $data['tier_id'])->update($row);

                return redirect()->route('cart.admin.settings', ['tab' => 'tiers'])->with('success', __('Subscription tier saved.'));
            }

            // save_settings (General + Payment tabs)
            $settings = $this->ecommerceService->getSettings();
            if ($settings) {
                DB::table('ahg_ecommerce_settings')
                    ->where('id', $settings->id)
                    ->update([
                        'is_enabled' => $request->boolean('is_enabled') ? 1 : 0,
                        'currency' => $request->input('currency', 'ZAR'),
                        'vat_rate' => $request->input('vat_rate', 15.00),
                        'vat_number' => $request->input('vat_number', ''),
                        'admin_notification_email' => $request->input('admin_notification_email', ''),
                        'terms_conditions' => $request->input('terms_conditions', ''),
                        'payfast_merchant_id' => $request->input('payfast_merchant_id', ''),
                        'payfast_merchant_key' => $request->filled('payfast_merchant_key') ? $request->input('payfast_merchant_key') : $settings->payfast_merchant_key,
                        'payfast_passphrase' => $request->filled('payfast_passphrase') ? $request->input('payfast_passphrase') : $settings->payfast_passphrase,
                        'payfast_sandbox' => $request->boolean('payfast_sandbox') ? 1 : 0,
                        'updated_at' => now(),
                    ]);
            }

            return redirect()->route('cart.admin.settings')->with('success', __('E-commerce settings saved.'));
        }

        $settings = $this->ecommerceService->getSettings();
        $productTypes = $this->ecommerceService->getProductTypes(false);
        $pricing = $this->ecommerceService->getProductPricing(null, false);
        $activeTab = $request->get('tab', 'general');
        $hasTiers = \Illuminate\Support\Facades\Schema::hasTable('ahg_subscription_tier');
        $tiers = $hasTiers ? DB::table('ahg_subscription_tier as t')->leftJoin('research_researcher_type as rt', 'rt.id', '=', 't.researcher_type_id')
            ->orderBy('t.sort_order')->get(['t.*', 'rt.name as type_name',
                DB::raw("(select count(*) from ahg_user_subscription s where s.tier_id = t.id and s.status = 'active' and s.ends_at > now()) as active_count")]) : collect();
        $userTypes = $hasTiers ? DB::table('research_researcher_type')->where('is_active', 1)->orderBy('sort_order')->get() : collect();

        return view('ahg-cart::admin.settings', compact('settings', 'productTypes', 'pricing', 'activeTab', 'hasTiers', 'tiers', 'userTypes'));
    }

    private function savePricing(Request $request): void
    {
        $prices = $request->input('price', []);
        $active = $request->input('price_active', []);
        $productTypes = $this->ecommerceService->getProductTypes(false);

        foreach ($prices as $typeId => $price) {
            $pt = $productTypes->firstWhere('id', $typeId);
            $this->ecommerceService->savePricing([
                'product_type_id' => $typeId,
                'name' => $pt->name ?? 'Product '.$typeId,
                'price' => floatval($price),
                'is_active' => isset($active[$typeId]) ? 1 : 0,
            ]);
        }
    }

    /**
     * heratio#1774: pay an order. Sends the buyer to PayFast with this order's
     * number and total; the ITN (paymentNotify) marks it paid and releases.
     */
    public function payment(int $id)
    {
        $order = $this->ecommerceService->getOrder($id);
        abort_unless($order && Auth::check() && (int) $order->user_id === (int) Auth::id(), 404);
        if ($order->status !== 'pending' || (float) $order->total <= 0) {
            return redirect()->route('cart.order-confirmation', $id);
        }

        $settings = $this->ecommerceService->getSettings();
        if (empty($settings->payfast_merchant_id) || empty($settings->payfast_merchant_key)) {
            return redirect()->route('cart.order-confirmation', $id)->with('error', __('Online payment is not set up yet. Please contact us to pay.'));
        }
        $payments = app(\AhgMarketplace\Services\MarketplacePaymentService::class);
        $name = preg_split('/\s+/', trim((string) $order->customer_name), 2) ?: [];
        $fields = array_filter([
            'merchant_id' => (string) $settings->payfast_merchant_id,
            'merchant_key' => (string) $settings->payfast_merchant_key,
            'return_url' => route('cart.order-confirmation', $id),
            'cancel_url' => route('cart.order-confirmation', $id),
            'notify_url' => route('cart.paymentNotify'),
            'name_first' => mb_substr($name[0] ?? '', 0, 100),
            'name_last' => mb_substr($name[1] ?? '', 0, 100),
            'email_address' => (string) $order->customer_email,
            'm_payment_id' => (string) $order->id,
            'amount' => number_format((float) $order->total, 2, '.', ''),
            'item_name' => mb_substr(__('Order :number', ['number' => $order->order_number]), 0, 100),
        ], fn ($v) => $v !== '' && $v !== null);
        $fields['signature'] = $payments->signFields($fields, (string) ($settings->payfast_passphrase ?? ''));

        return redirect()->away($payments->getProcessHost().'/eng/process?'.http_build_query($fields));
    }

    /**
     * heratio#1775: a release download link. The token names one user and one
     * record's original; the signed-in user must be that user (or staff).
     */
    public function download(string $token)
    {
        $link = \AhgCore\Services\ReleaseLinkService::find($token);
        if (! $link) {
            abort(404, __('This download link has expired or is not valid.'));
        }
        if (! auth()->check()) {
            return redirect()->guest(route('login'));
        }
        $user = auth()->user();
        $staff = \AhgCore\Services\AclService::isAdministrator($user) || \AhgCore\Services\AclService::isEditor($user);
        if ((int) $link->user_id !== (int) $user->id && ! $staff) {
            abort(403, __('This download link was issued to another user.'));
        }

        $master = DB::table('digital_object')->where('id', $link->digital_object_id)->first();
        $path = $master ? \AhgCore\Services\DigitalObjectService::resolveDiskPath($master) : null;
        if (! $path || ! is_file($path)) {
            abort(404, __('File not found.'));
        }

        \AhgCore\Services\ReleaseLinkService::recordDownload($link);
        \AhgCore\Services\DeliveryLog::download((int) $link->information_object_id, (int) $master->id, ['via' => 'release link', 'release_id' => (int) $link->id]);

        return response()->download($path, basename((string) $master->name), [
            'Content-Type' => $master->mime_type ?: 'application/octet-stream',
        ]);
    }

    /**
     * Payment gateway notification (ITN / webhook).
     */
    public function paymentNotify(Request $request)
    {
        $data = $request->all();
        $settings = $this->ecommerceService->getSettings();
        $sandbox = (bool) ($settings->payfast_sandbox ?? 1);

        // SECURITY: a PayFast ITN must be fully verified before it is trusted -
        // otherwise anyone can POST payment_status=COMPLETE to mark any order
        // paid. The bare md5 signature alone is forgeable when no passphrase is
        // configured (the default), so we run the full four-check verification
        // used by the marketplace (MarketplacePaymentService::verifyItn):
        //   1. md5 signature (param string + passphrase)
        //   2. source IP in PayFast's published allow-list (skipped in sandbox)
        //   3. the server-to-server /eng/query/validate postback returns VALID
        //   4. amount_gross matches the stored order total
        // plus a merchant_id equality guard and a refusal to settle live orders
        // when no passphrase is set. Reusing the marketplace service keeps the
        // validate URL and IP list identical across both PayFast integrations.
        $payments = app(\AhgMarketplace\Services\MarketplacePaymentService::class);

        // Load the referenced order up-front so the ITN amount can be checked
        // against the actual order total (mirrors verifyItn's amount check).
        $order = ! empty($data['m_payment_id'])
            ? DB::table('ahg_order')->where('id', $data['m_payment_id'])->first()
            : null;

        $reason = null;
        if (! $sandbox && empty($settings->payfast_passphrase)) {
            // Live e-commerce must have a passphrase configured; without one the
            // signature is attacker-computable. Refuse to settle until it is set.
            $reason = 'no_passphrase';
        } elseif (! $order) {
            $reason = 'unknown_order';
        } else {
            // verifyItn compares $transaction->grand_total to amount_gross; the
            // cart order stores its payable total in the `total` column.
            $syntheticTxn = (object) ['grand_total' => $order->total];
            $verified = $payments->verifyItn($data, (string) $request->ip(), $syntheticTxn)
                && (empty($settings->payfast_merchant_id)
                    || (string) ($data['merchant_id'] ?? '') === (string) $settings->payfast_merchant_id);
            if (! $verified) {
                $reason = 'verification_failed';
            }
        }
        $valid = $reason === null;

        // Always record the raw notification (flagged if it failed verification).
        DB::table('ahg_payment_notifications')->insert([
            'gateway' => 'payfast',
            'payload' => json_encode($data),
            'status' => $valid ? ($data['payment_status'] ?? 'unknown') : ('invalid_'.$reason),
            'order_id' => $data['m_payment_id'] ?? null,
            'created_at' => now(),
        ]);

        // Only a fully verified COMPLETE notification updates the order.
        if ($valid && ($data['payment_status'] ?? '') === 'COMPLETE') {
            DB::table('ahg_order')
                ->where('id', $data['m_payment_id'])
                ->update([
                    'status' => 'paid',
                    'payment_reference' => $data['pf_payment_id'] ?? null,
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);
            // heratio#1774: an order that pays a quotation releases that access
            // request (its links show on the request); heratio#1775: any other
            // paid order releases the ordered records' originals.
            $released = app(\AhgAccessRequest\Services\AccessRequestService::class)->recordPayment((int) $data['m_payment_id']);
            // heratio#1770: an order that pays a subscription starts it.
            if (! $released && ! empty($order->subscription_id)) {
                $this->ecommerceService->activateSubscription((int) $order->subscription_id);
                $released = true;
            }
            if (! $released) {
                \AhgCore\Services\ReleaseLinkService::issueForOrder((int) $data['m_payment_id']);
            }
        }

        // PayFast expects a 200 acknowledgement regardless; do not leak validity.
        return response('OK', 200);
    }
}
