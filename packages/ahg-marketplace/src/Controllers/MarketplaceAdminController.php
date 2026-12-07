<?php

/**
 * MarketplaceAdminController - marketplace administration: listings review, categories, currencies, sellers, transactions, payouts, reports, reviews and settings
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
 * marketplace administration: listings review, categories, currencies, sellers, transactions, payouts, reports, reviews and settings
 *
 * Split out of MarketplaceController (shared code in MarketplaceControllerBase).
 */
class MarketplaceAdminController extends MarketplaceControllerBase
{
    private function requireAdmin(): void
    {
        if (!Auth::check()) {
            abort(redirect(route('login')));
        }
        if (!Auth::user()->is_admin) {
            session()->flash('error', __('Admin access required.'));
            abort(redirect(route('ahgmarketplace.browse')));
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    //  ADMIN METHODS
    // ═══════════════════════════════════════════════════════════════════

    public function adminDashboard(Request $request)
    {
        $this->requireAdmin();

        $stats = $this->service->getAdminDashboardStats();
        $recentTransactions = $this->service->getAdminRecentTransactions(5);
        $monthlyRevenue = $this->service->getMonthlyRevenue(null, 12);

        return view('marketplace::admin-dashboard', compact(
            'stats',
            'recentTransactions',
            'monthlyRevenue',
        ));
    }

    public function adminListings(Request $request)
    {
        $this->requireAdmin();

        $filters = [
            'status' => $request->input('status', ''),
            'sector' => $request->input('sector', ''),
            'search' => $request->input('search', ''),
            'include_all_statuses' => true,
        ];

        $page = max(1, (int) $request->input('page', 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $result = $this->service->adminBrowseListings($filters, $limit, $offset);

        return view('marketplace::admin-listings', [
            'listings' => $result['items'],
            'total' => $result['total'],
            'filters' => $filters,
            'page' => $page,
        ]);
    }

    public function adminListingReview(Request $request)
    {
        $this->requireAdmin();

        $listingId = (int) $request->input('id');
        if (!$listingId) {
            return redirect()->route('ahgmarketplace.admin-listings');
        }

        $listing = $this->service->getListingById($listingId);
        if (!$listing) {
            abort(404);
        }

        $seller = $this->service->getSellerById($listing->seller_id);
        $images = $this->service->getListingImages($listingId);

        return view('marketplace::admin-listing-review', compact('listing', 'seller', 'images'));
    }

    public function adminListingReviewPost(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'id'          => 'required|integer|min:1',
            'form_action' => 'required|string|in:approve,reject,suspend',
        ]);

        $listingId = (int) $request->input('id');
        $formAction = $request->input('form_action');

        if ($formAction === 'approve') {
            $result = $this->service->approveListing($listingId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Listing approved and now active.' : $result['error']
            );
        } elseif ($formAction === 'reject') {
            $result = $this->service->rejectListing($listingId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Listing rejected and returned to draft.' : $result['error']
            );
        } elseif ($formAction === 'suspend') {
            $this->service->updateListingStatus($listingId, 'suspended');
            session()->flash('notice', __('Listing suspended.'));
        }

        return redirect()->route('ahgmarketplace.admin-listings');
    }

    public function adminCategories(Request $request)
    {
        $this->requireAdmin();

        $categories = $this->service->getCategories(null, false);
        $sectors = ['gallery', 'museum', 'archive', 'library', 'dam'];

        return view('marketplace::admin-categories', compact('categories', 'sectors'));
    }

    public function adminCategoriesPost(Request $request)
    {
        $this->requireAdmin();

        $formAction = $request->input('form_action');

        if ($formAction === 'create') {
            $request->validate([
                'name' => 'required|string|max:255',
                'sector' => 'required|string|in:gallery,museum,archive,library,dam',
            ]);

            $this->service->createCategory([
                'name' => trim($request->input('name')),
                'slug' => strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $request->input('name')), '-')),
                'sector' => trim($request->input('sector')),
                'description' => trim($request->input('description', '')),
                'sort_order' => (int) $request->input('sort_order', 0),
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            session()->flash('notice', __('Category created.'));
        } elseif ($formAction === 'update') {
            $catId = (int) $request->input('category_id');
            if ($catId) {
                $name = trim($request->input('name', ''));
                $updateData = [
                    'name' => $name,
                    'sector' => trim($request->input('sector', '')),
                    'description' => trim($request->input('description', '')),
                    'sort_order' => (int) $request->input('sort_order', 0),
                    'is_active' => $request->input('is_active', 0) ? 1 : 0,
                    'updated_at' => now(),
                ];
                if (!empty($name)) {
                    $updateData['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
                }
                $this->service->updateCategory($catId, $updateData);
                session()->flash('notice', __('Category updated.'));
            }
        } elseif ($formAction === 'delete') {
            $catId = (int) $request->input('category_id');
            if ($catId) {
                $this->service->deleteCategory($catId);
                session()->flash('notice', __('Category deleted.'));
            }
        }

        return redirect()->route('ahgmarketplace.admin-categories');
    }

    public function adminCurrencies(Request $request)
    {
        $this->requireAdmin();

        $currencies = $this->service->getCurrencies(false);

        return view('marketplace::admin-currencies', compact('currencies'));
    }

    public function adminCurrenciesPost(Request $request)
    {
        $this->requireAdmin();

        $formAction = $request->input('form_action');

        if ($formAction === 'update') {
            $code = trim($request->input('code', ''));
            $exchangeRate = (float) $request->input('exchange_rate_to_zar', 1);

            if (!empty($code) && $exchangeRate > 0) {
                $this->service->updateCurrency($code, ['exchange_rate_to_zar' => $exchangeRate]);
                session()->flash('notice', __('Exchange rate updated for :code.', ['code' => $code]));
            } else {
                session()->flash('error', __('Invalid currency code or exchange rate.'));
            }
        } elseif ($formAction === 'add') {
            $request->validate([
                'code' => 'required|string|max:10',
                'name' => 'required|string|max:100',
            ]);

            $code = strtoupper(trim($request->input('code')));
            $existing = $this->service->getCurrency($code);

            if ($existing) {
                session()->flash('error', __('Currency :code already exists.', ['code' => $code]));
            } else {
                $this->service->addCurrency([
                    'code' => $code,
                    'name' => trim($request->input('name')),
                    'symbol' => trim($request->input('symbol', '')),
                    'exchange_rate_to_zar' => (float) $request->input('exchange_rate_to_zar', 1),
                    'sort_order' => (int) $request->input('sort_order', 100),
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                session()->flash('notice', __('Currency :code added.', ['code' => $code]));
            }
        } elseif ($formAction === 'toggle') {
            $code = trim($request->input('code', ''));
            if (!empty($code)) {
                $currency = $this->service->getCurrency($code);
                if ($currency) {
                    $newStatus = $currency->is_active ? 0 : 1;
                    $this->service->updateCurrency($code, ['is_active' => $newStatus]);
                    $statusLabel = $newStatus ? __('activated') : __('deactivated');
                    session()->flash('notice', __('Currency :code :status.', ['code' => $code, 'status' => $statusLabel]));
                }
            }
        }

        return redirect()->route('ahgmarketplace.admin-currencies');
    }

    public function adminSellers(Request $request)
    {
        $this->requireAdmin();

        $filters = [
            'verification_status' => $request->input('verification_status', ''),
            'search' => $request->input('search', ''),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $result = $this->service->adminBrowseSellers($filters, $limit, $offset);

        return view('marketplace::admin-sellers', [
            'sellers' => $result['items'],
            'total' => $result['total'],
            'filters' => $filters,
            'page' => $page,
        ]);
    }

    public function adminSellerVerify(Request $request)
    {
        $this->requireAdmin();

        $sellerId = (int) $request->input('id');
        if (!$sellerId) {
            return redirect()->route('ahgmarketplace.admin-sellers');
        }

        $seller = $this->service->getSellerById($sellerId);
        if (!$seller) {
            abort(404);
        }

        return view('marketplace::admin-seller-verify', compact('seller'));
    }

    public function adminSellerVerifyPost(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'id'          => 'required|integer|min:1',
            'form_action' => 'required|string|in:verify,suspend',
        ]);

        $sellerId = (int) $request->input('id');
        $formAction = $request->input('form_action');

        if ($formAction === 'verify') {
            $result = $this->service->verifySeller($sellerId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Seller verified successfully.' : 'Failed to verify seller.'
            );
        } elseif ($formAction === 'suspend') {
            $result = $this->service->suspendSeller($sellerId);
            session()->flash(
                $result['success'] ? 'notice' : 'error',
                $result['success'] ? 'Seller suspended.' : 'Failed to suspend seller.'
            );
        }

        return redirect()->route('ahgmarketplace.admin-sellers');
    }

    public function adminTransactions(Request $request)
    {
        $this->requireAdmin();

        $filters = [
            'status' => $request->input('status', ''),
            'payment_status' => $request->input('payment_status', ''),
            'search' => $request->input('search', ''),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $result = $this->service->adminBrowseTransactions($filters, $limit, $offset);

        return view('marketplace::admin-transactions', [
            'transactions' => $result['items'],
            'total' => $result['total'],
            'filters' => $filters,
            'page' => $page,
        ]);
    }

    public function adminPayouts(Request $request)
    {
        $this->requireAdmin();

        $statusFilter = $request->input('status', '');
        $page = max(1, (int) $request->input('page', 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $filters = [];
        if (!empty($statusFilter)) {
            $filters['status'] = $statusFilter;
        }

        $result = $this->service->adminBrowsePayouts($filters, $limit, $offset);

        return view('marketplace::admin-payouts', [
            'payouts' => $result['items'],
            'total' => $result['total'],
            'statusFilter' => $statusFilter,
            'page' => $page,
        ]);
    }

    public function adminPayoutsBatchPost(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'payout_ids'   => 'required|array|min:1',
            'payout_ids.*' => 'integer|min:1',
        ]);

        $selectedIds = $request->input('payout_ids', []);
        $ids = array_filter(array_map('intval', $selectedIds), fn ($id) => $id > 0);
        if (empty($ids)) {
            session()->flash('error', __('No valid payouts selected.'));

            return redirect()->route('ahgmarketplace.admin-payouts');
        }

        $adminUserId = (int) Auth::id();
        $result = $this->service->batchProcessPayouts($ids, $adminUserId);

        $message = sprintf(
            'Batch processing complete: %d processed, %d skipped.',
            $result['processed'],
            $result['skipped']
        );

        if (!empty($result['errors'])) {
            $errorMessages = [];
            foreach ($result['errors'] as $err) {
                $errorMessages[] = 'Payout #' . $err['payout_id'] . ': ' . $err['error'];
            }
            $message .= ' Errors: ' . implode('; ', $errorMessages);
        }

        session()->flash($result['processed'] > 0 ? 'notice' : 'error', $message);

        return redirect()->route('ahgmarketplace.admin-payouts');
    }

    /**
     * Admin batch payouts via CSV upload (issue #736).
     *
     * Two-phase flow:
     *   - Phase 1 (no `commit=1`): parse the uploaded CSV, return a preview of
     *     resolvable rows + validation errors. Nothing is written.
     *   - Phase 2 (`commit=1`): apply batchProcessPayouts() against the resolved
     *     payout IDs. The admin must re-upload (or re-submit the IDs they got
     *     back from phase 1) so the commit is explicit.
     *
     * CSV format (header row required):
     *   payout_id,reference,notes
     *
     * The reference and notes columns are optional - if present they overwrite
     * the payout row before processing (lets finance set bank-trace refs in bulk).
     */
    public function adminPayoutsBatchCsv(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'csv'    => 'required_without:payout_ids|file|mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel|max:2048',
            'commit' => 'nullable|in:0,1,true,false',
            'payout_ids'   => 'nullable|array',
            'payout_ids.*' => 'integer|min:1',
        ]);

        $commit = filter_var($request->input('commit', '0'), FILTER_VALIDATE_BOOLEAN);

        // Branch A: caller already has resolved IDs from a prior preview - go straight to commit.
        if ($request->hasAny(['payout_ids']) && $commit) {
            $ids = array_filter(array_map('intval', (array) $request->input('payout_ids', [])), fn ($i) => $i > 0);
            if (empty($ids)) {
                session()->flash('error', __('No valid payout IDs in payload.'));

                return redirect()->route('ahgmarketplace.admin-payouts');
            }

            $result = $this->service->batchProcessPayouts($ids, (int) Auth::id());
            session()->flash(
                $result['processed'] > 0 ? 'notice' : 'error',
                sprintf('CSV batch commit: %d processed, %d skipped.', $result['processed'], $result['skipped'])
            );

            return redirect()->route('ahgmarketplace.admin-payouts');
        }

        // Branch B: CSV upload.
        $file = $request->file('csv');
        if (!$file) {
            session()->flash('error', __('CSV file is required.'));

            return redirect()->route('ahgmarketplace.admin-payouts');
        }

        $parsed = $this->parsePayoutsCsv($file->getRealPath());
        if (!empty($parsed['errors']) && empty($parsed['rows'])) {
            session()->flash('error', __('CSV could not be parsed: :errors', ['errors' => implode('; ', $parsed['errors'])]));

            return redirect()->route('ahgmarketplace.admin-payouts');
        }

        // Phase 1 - preview only.
        if (!$commit) {
            $previewIds = array_map(fn ($r) => (int) $r['payout_id'], $parsed['rows']);

            return view('marketplace::admin-payouts', [
                'payouts'       => $this->service->adminBrowsePayouts([], 30, 0)['items'] ?? collect(),
                'total'         => 0,
                'statusFilter'  => '',
                'page'          => 1,
                'csvPreview'    => [
                    'rows'   => $parsed['rows'],
                    'ids'    => $previewIds,
                    'errors' => $parsed['errors'],
                    'count'  => count($parsed['rows']),
                ],
            ]);
        }

        // Phase 2 - commit. Apply optional per-row overrides first.
        $ids = [];
        foreach ($parsed['rows'] as $row) {
            $id = (int) $row['payout_id'];
            if ($id <= 0) {
                continue;
            }
            $updates = [];
            if (array_key_exists('reference', $row) && $row['reference'] !== '') {
                $updates['reference'] = $row['reference'];
            }
            if (array_key_exists('notes', $row) && $row['notes'] !== '') {
                $updates['notes'] = $row['notes'];
            }
            if (!empty($updates)) {
                DB::table('marketplace_payout')->where('id', $id)->update($updates);
            }
            $ids[] = $id;
        }

        if (empty($ids)) {
            session()->flash('error', __('No payable rows in the CSV.'));

            return redirect()->route('ahgmarketplace.admin-payouts');
        }

        $result = $this->service->batchProcessPayouts($ids, (int) Auth::id());

        $message = sprintf(
            'CSV batch commit: %d processed, %d skipped (of %d submitted).',
            $result['processed'],
            $result['skipped'],
            count($ids)
        );
        if (!empty($result['errors'])) {
            $errs = array_map(fn ($e) => 'Payout #' . $e['payout_id'] . ': ' . $e['error'], $result['errors']);
            $message .= ' Errors: ' . implode('; ', $errs);
        }

        session()->flash($result['processed'] > 0 ? 'notice' : 'error', $message);

        return redirect()->route('ahgmarketplace.admin-payouts');
    }

    /**
     * Parse a payouts CSV file. Header row is required and must contain at least
     * a "payout_id" column. Optional columns: "reference", "notes".
     *
     * Returns ['rows' => [...], 'errors' => [...]].
     */
    private function parsePayoutsCsv(string $path): array
    {
        $rows = [];
        $errors = [];

        $fp = @fopen($path, 'r');
        if (!$fp) {
            return ['rows' => [], 'errors' => ['Could not open uploaded CSV.']];
        }

        // Strip UTF-8 BOM on first read.
        $bom = fread($fp, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fp);
        }

        $header = fgetcsv($fp);
        if (!$header) {
            fclose($fp);

            return ['rows' => [], 'errors' => ['CSV is empty.']];
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $idIdx = array_search('payout_id', $header, true);
        if ($idIdx === false) {
            fclose($fp);

            return ['rows' => [], 'errors' => ['CSV must include a "payout_id" header column.']];
        }
        $refIdx   = array_search('reference', $header, true);
        $notesIdx = array_search('notes',     $header, true);

        $line = 1;
        while (($cells = fgetcsv($fp)) !== false) {
            $line++;
            if (count($cells) === 1 && trim((string) $cells[0]) === '') {
                continue; // blank line
            }
            $id = (int) trim((string) ($cells[$idIdx] ?? ''));
            if ($id <= 0) {
                $errors[] = "Line {$line}: invalid payout_id";
                continue;
            }
            $exists = DB::table('marketplace_payout')->where('id', $id)->exists();
            if (!$exists) {
                $errors[] = "Line {$line}: payout #{$id} not found";
                continue;
            }
            $row = ['payout_id' => $id];
            if ($refIdx !== false && isset($cells[$refIdx])) {
                $row['reference'] = trim((string) $cells[$refIdx]);
            }
            if ($notesIdx !== false && isset($cells[$notesIdx])) {
                $row['notes'] = trim((string) $cells[$notesIdx]);
            }
            $rows[] = $row;
        }
        fclose($fp);

        return ['rows' => $rows, 'errors' => $errors];
    }

    public function adminReports(Request $request)
    {
        $this->requireAdmin();

        $revenueStats = $this->service->getRevenueStats();
        $monthlyRevenue = $this->service->getMonthlyRevenue(null, 12);
        $topSellers = $this->service->getTopSellersByRevenue(10);
        $topItems = $this->service->getTopItemsBySales(10);

        return view('marketplace::admin-reports', compact(
            'revenueStats',
            'monthlyRevenue',
            'topSellers',
            'topItems',
        ));
    }

    public function adminReviews(Request $request)
    {
        $this->requireAdmin();

        $filters = [
            'flagged' => $request->input('flagged', ''),
            'is_visible' => $request->input('is_visible', ''),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $repoFilters = [];
        if (!empty($filters['flagged'])) {
            $repoFilters['flagged'] = 1;
        }
        if ($filters['is_visible'] !== '') {
            $repoFilters['is_visible'] = (int) $filters['is_visible'];
        }

        $result = $this->service->adminBrowseReviews($repoFilters, $limit, $offset);

        return view('marketplace::admin-reviews', [
            'reviews' => $result['items'],
            'total' => $result['total'],
            'filters' => $filters,
            'page' => $page,
        ]);
    }

    public function adminReviewsPost(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'form_action' => 'required|string|in:moderate',
            'review_id'   => 'required|integer|min:1',
            'is_visible'  => 'nullable|boolean',
        ]);

        $formAction = $request->input('form_action');

        if ($formAction === 'moderate') {
            $reviewId = (int) $request->input('review_id');
            $visible = (bool) $request->input('is_visible', 0);

            if ($reviewId) {
                $result = $this->service->moderateReview($reviewId, $visible);
                session()->flash(
                    $result['success'] ? 'notice' : 'error',
                    $result['success'] ? 'Review moderated successfully.' : $result['error']
                );
            }
        }

        return redirect()->route('ahgmarketplace.admin-reviews');
    }

    public function adminSettings(Request $request)
    {
        $this->requireAdmin();

        $settings = $this->service->getAllSettings();

        return view('marketplace::admin-settings', compact('settings'));
    }

    public function adminSettingsPost(Request $request)
    {
        $this->requireAdmin();

        // No validate() call: the input keys are dynamic (`setting_<key>`) and
        // types depend on each row's `setting_type`. Coercion happens inside
        // the loop below. Admin-gated + CSRF-protected at the middleware layer.
        $settings = $this->service->getAllSettings();

        foreach ($settings as $setting) {
            $key = $setting->setting_key;
            $newValue = $request->input('setting_' . $key);

            if ($newValue !== null) {
                if ($setting->setting_type === 'boolean') {
                    $this->service->setSetting($key, (bool) $newValue, 'boolean', $setting->setting_group);
                } else {
                    $this->service->setSetting($key, $newValue, $setting->setting_type, $setting->setting_group);
                }
            } elseif ($setting->setting_type === 'boolean') {
                $this->service->setSetting($key, false, 'boolean', $setting->setting_group);
            }
        }
        // The whole-marketplace switch (MenuTreeReader::marketplaceEnabled) lives in ahg_settings,
        // where the record-page card has always read it.
        \AhgCore\Services\AhgSettingsService::set('marketplace_enabled', $request->has('marketplace_enabled') ? '1' : '0', 'marketplace');

        session()->flash('notice', __('Settings updated.'));

        return redirect()->route('ahgmarketplace.admin-settings');
    }
}
