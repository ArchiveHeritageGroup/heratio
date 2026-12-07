<?php

use AhgHeritageManage\Controllers\HeritageController;
use AhgHeritageManage\Controllers\HeritageApiController;
use AhgHeritageManage\Controllers\HeritageContributionController;
use AhgHeritageManage\Controllers\HeritageDashboardController;
use AhgHeritageManage\Controllers\HeritageAccountingController;
use AhgHeritageManage\Controllers\GrapComplianceController;
use AhgHeritageManage\Controllers\HeritageAdminController;
use AhgHeritageManage\Controllers\HeritageReportController;
use AhgHeritageManage\Controllers\OciMovementController;
use AhgHeritageManage\Controllers\ValuerController;
use Illuminate\Support\Facades\Route;

// Public heritage landing page
Route::get('/heritage', [HeritageController::class, 'landing'])->name('heritage.landing');
Route::get('/heritage/index', [HeritageController::class, 'landing'])->name('heritage.index');

// Heritage sub-pages (match AtoM URL structure)
Route::get('/heritage/search', [HeritageController::class, 'search'])->name('heritage.search');
Route::get('/heritage/timeline', [HeritageController::class, 'timeline'])->name('heritage.timeline');
Route::get('/heritage/timeline/{period_id}', [HeritageController::class, 'timelinePeriod'])->name('heritage.timeline-period');
Route::get('/heritage/creators', [HeritageController::class, 'creators'])->name('heritage.creators');
Route::get('/heritage/creators/autocomplete', [HeritageController::class, 'creatorsAutocomplete'])->name('heritage.creators-autocomplete');
Route::get('/heritage/explore', [HeritageController::class, 'explore'])->name('heritage.explore');
Route::get('/heritage/explore/{category}', [HeritageController::class, 'exploreCategory'])->name('heritage.explore-category');
Route::get('/heritage/graph', [HeritageController::class, 'graph'])->name('heritage.graph');
Route::get('/heritage/graph/data', [HeritageController::class, 'graphData'])->name('heritage.graph-data');
Route::get('/heritage/trending', [HeritageController::class, 'trending'])->name('heritage.trending');
Route::get('/heritage/login', [HeritageController::class, 'login'])->name('heritage.login');
Route::get('/heritage/collections', [HeritageController::class, 'collections'])->name('heritage.collections');
Route::get('/heritage/collection/{id}', [HeritageController::class, 'collectionDetail'])->name('heritage.collection-detail');
Route::get('/heritage/entity/{type}/{value}', [HeritageController::class, 'entityByTypeValue'])->name('heritage.entity-by-type-value')->where('value', '.*');
Route::get('/heritage/entity/{id}', [HeritageController::class, 'entity'])->name('heritage.entity');
Route::get('/heritage/error', [HeritageController::class, 'landingError'])->name('heritage.landing-error');
Route::get('/heritage/search-error', [HeritageController::class, 'searchError'])->name('heritage.search-error');

// Public API endpoints (JSON)
Route::get('/heritage/api/landing', [HeritageApiController::class, 'apiLanding'])->name('heritage.api.landing');
Route::get('/heritage/api/discover', [HeritageApiController::class, 'apiDiscover'])->name('heritage.api.discover');
Route::get('/heritage/api/autocomplete', [HeritageApiController::class, 'apiAutocomplete'])->name('heritage.api.autocomplete');
Route::post('/heritage/api/click', [HeritageApiController::class, 'apiClick'])->name('heritage.api.click');
Route::post('/heritage/api/dwell', [HeritageApiController::class, 'apiDwell'])->name('heritage.api.dwell');
Route::get('/heritage/api/hero-slides', [HeritageApiController::class, 'apiHeroSlides'])->name('heritage.api.hero-slides');
Route::get('/heritage/api/featured-collections', [HeritageApiController::class, 'apiFeaturedCollections'])->name('heritage.api.featured-collections');
Route::get('/heritage/api/explore-categories', [HeritageApiController::class, 'apiExploreCategories'])->name('heritage.api.explore-categories');
Route::get('/heritage/api/explore/{category}/items', [HeritageApiController::class, 'apiExploreCategoryItems'])->name('heritage.api.explore-category-items');
Route::get('/heritage/api/timeline-periods', [HeritageApiController::class, 'apiTimelinePeriods'])->name('heritage.api.timeline-periods');
Route::get('/heritage/api/timeline/{period_id}/items', [HeritageApiController::class, 'apiTimelinePeriodItems'])->name('heritage.api.timeline-period-items');
Route::get('/heritage/api/suggest-tags', [HeritageApiController::class, 'apiSuggestTags'])->name('heritage.api.suggest-tags');
Route::get('/heritage/api/entity/{type}/{value}', [HeritageApiController::class, 'apiEntity'])->name('heritage.api.entity')->where(['type' => '[A-Za-z_]+', 'value' => '.*']); // a numeric first segment is {id}/related below
Route::get('/heritage/api/entity/{id}/related', [HeritageApiController::class, 'apiEntityRelated'])->name('heritage.api.entity-related');
Route::get('/heritage/api/entity/search', [HeritageApiController::class, 'apiEntitySearch'])->name('heritage.api.entity-search');
Route::get('/heritage/api/graph/stats', [HeritageApiController::class, 'apiGraphStats'])->name('heritage.api.graph-stats');

// Access request (public GET, auth POST)
Route::match(['get', 'post'], '/heritage/access/request/{slug}', [HeritageContributionController::class, 'requestAccessBySlug'])->name('heritage.access-request'); // ACL must be checked in controller (Route::match)

// Contributor routes (auth required)
Route::middleware('auth')->group(function () {
    Route::match(['get', 'post'], '/heritage/contribute/{slug}', [HeritageContributionController::class, 'contributeToItem'])->name('heritage.contribute-to-item'); // ACL must be checked in controller (Route::match)
    Route::get('/heritage/contribute', [HeritageContributionController::class, 'contribute'])->name('heritage.contribute');
    Route::get('/heritage/my/contributions', [HeritageContributionController::class, 'myContributions'])->name('heritage.my-contributions');
    Route::get('/heritage/my/access-requests', [HeritageContributionController::class, 'myAccessRequests'])->name('heritage.my-access-requests');
    Route::get('/heritage/request-access/{id?}', [HeritageContributionController::class, 'requestAccess'])->name('heritage.request-access');
    Route::get('/heritage/contributor/profile', [HeritageContributionController::class, 'contributorProfile'])->name('heritage.contributor-profile');
    Route::get('/heritage/contributor/{id}', [HeritageContributionController::class, 'contributorProfileById'])->where('id', '[0-9]+')->name('heritage.contributor-profile-by-id');

    // API endpoints requiring auth
    Route::post('/heritage/api/contribution/submit', [HeritageApiController::class, 'apiSubmitContribution'])->name('heritage.api.contribution-submit')->middleware('acl:create');
    Route::get('/heritage/api/contribution/{id}', [HeritageApiController::class, 'apiContributionStatus'])->name('heritage.api.contribution-status');
    Route::get('/heritage/api/analytics', [HeritageApiController::class, 'apiAnalytics'])->name('heritage.api.analytics');
});

// Contributor auth (public)
Route::match(['get', 'post'], '/heritage/register', [HeritageContributionController::class, 'contributorRegister'])->name('heritage.contributor-register')->middleware('throttle:login'); // ACL must be checked in controller (Route::match)
Route::get('/heritage/logout', [HeritageContributionController::class, 'contributorLogout'])->name('heritage.contributor-logout');
Route::get('/heritage/verify/{token}', [HeritageContributionController::class, 'contributorVerifyToken'])->name('heritage.contributor-verify-token');
Route::get('/heritage/contributor/login', [HeritageContributionController::class, 'contributorLogin'])->name('heritage.contributor-login');
Route::get('/heritage/contributor/verify', [HeritageContributionController::class, 'contributorVerify'])->name('heritage.contributor-verify');

// Admin heritage routes
Route::middleware('admin')->group(function () {
    Route::get('/heritage/admin', [HeritageDashboardController::class, 'adminDashboard'])->name('heritage.admin');
    Route::get('/heritage/analytics', [HeritageDashboardController::class, 'analyticsDashboard'])->name('heritage.analytics');
    Route::get('/heritage/custodian', [HeritageDashboardController::class, 'custodianDashboard'])->name('heritage.custodian');

    // Admin sub-pages
    Route::get('/heritage/admin/access-requests', [HeritageDashboardController::class, 'adminAccessRequests'])->name('heritage.admin-access-requests');
    // Theme/branding is owned solely by Settings → Themes (`settings.themes`).
    // This page duplicated those controls, wrote to a table nothing reads, and
    // POSTed to a GET-only route (405 on save). Kept as a redirect so existing
    // bookmarks land on the canonical page.
    Route::get('/heritage/admin/branding', fn () => redirect()->route('settings.themes'))->name('heritage.admin-branding');
    Route::match(['get', 'post'], '/heritage/admin/config', [HeritageDashboardController::class, 'adminConfig'])->name('heritage.admin-config');
    Route::get('/heritage/admin/embargoes', [HeritageDashboardController::class, 'adminEmbargoes'])->name('heritage.admin-embargoes');
    Route::get('/heritage/admin/featured-collections', [HeritageDashboardController::class, 'adminFeaturedCollections'])->name('heritage.admin-featured-collections');
    Route::get('/heritage/admin/features', [HeritageDashboardController::class, 'adminFeatures'])->name('heritage.admin-features');
    Route::get('/heritage/admin/hero-slides', [HeritageDashboardController::class, 'adminHeroSlides'])->name('heritage.admin-hero-slides');
    Route::get('/heritage/admin/popia', [HeritageDashboardController::class, 'adminPopia'])->name('heritage.admin-popia');
    Route::get('/heritage/admin/users', [HeritageDashboardController::class, 'adminUsers'])->name('heritage.admin-users');

    // Analytics sub-pages
    Route::get('/heritage/analytics/alerts', [HeritageDashboardController::class, 'analyticsAlerts'])->name('heritage.analytics-alerts');
    Route::get('/heritage/analytics/content', [HeritageDashboardController::class, 'analyticsContent'])->name('heritage.analytics-content');
    Route::get('/heritage/analytics/search', [HeritageDashboardController::class, 'analyticsSearch'])->name('heritage.analytics-search');

    // Custodian sub-pages
    Route::get('/heritage/custodian/batch', [HeritageDashboardController::class, 'custodianBatch'])->name('heritage.custodian-batch');
    Route::get('/heritage/custodian/history', [HeritageDashboardController::class, 'custodianHistory'])->name('heritage.custodian-history');
    Route::get('/heritage/custodian/item/{id}', [HeritageDashboardController::class, 'custodianItem'])->name('heritage.custodian-item');
    Route::get('/heritage/custodian/{slug}', [HeritageDashboardController::class, 'custodianItemBySlug'])->name('heritage.custodian-item-slug')->where('slug', '[a-z0-9\-]+');

    // Review & leaderboard
    Route::get('/heritage/review', [HeritageContributionController::class, 'reviewQueue'])->name('heritage.review');
    Route::get('/heritage/review-queue', [HeritageContributionController::class, 'reviewQueue'])->name('heritage.review-queue');
    Route::get('/heritage/review/{id}', [HeritageContributionController::class, 'reviewContribution'])->name('heritage.review-contribution');
    Route::get('/heritage/leaderboard', [HeritageController::class, 'leaderboard'])->name('heritage.leaderboard');

    // Heritage Accounting
    Route::prefix('heritage/accounting')->group(function () {
        Route::get('/', [HeritageAccountingController::class, 'dashboard'])->name('heritage.accounting.dashboard');
        Route::get('/browse', [HeritageAccountingController::class, 'browse'])->name('heritage.accounting.browse');
        Route::get('/add', [HeritageAccountingController::class, 'add'])->name('heritage.accounting.add');
        Route::post('/store', [HeritageAccountingController::class, 'store'])->name('heritage.accounting.store')->middleware('acl:create');
        // Specific routes must be declared BEFORE /{id} catch-all.
        Route::get('/by-object/{id}', [HeritageAccountingController::class, 'viewByObject'])->name('heritage.accounting.view-by-object');
        Route::get('/add-valuation/{id?}', [HeritageAccountingController::class, 'addValuation'])->name('heritage.accounting.add-valuation');
        Route::post('/{id}/valuation', [HeritageAccountingController::class, 'storeValuation'])->where('id', '[0-9]+')->name('heritage.accounting.store-valuation')->middleware('acl:update');
        Route::get('/add-impairment/{id?}', [HeritageAccountingController::class, 'addImpairment'])->name('heritage.accounting.add-impairment');
        Route::post('/{id}/impairment', [HeritageAccountingController::class, 'storeImpairment'])->where('id', '[0-9]+')->name('heritage.accounting.store-impairment')->middleware('acl:update');
        Route::get('/add-journal/{id?}', [HeritageAccountingController::class, 'addJournal'])->name('heritage.accounting.add-journal');
        Route::post('/{id}/journal', [HeritageAccountingController::class, 'storeJournal'])->where('id', '[0-9]+')->name('heritage.accounting.store-journal')->middleware('acl:update');
        Route::get('/add-movement/{id?}', [HeritageAccountingController::class, 'addMovement'])->name('heritage.accounting.add-movement');
        Route::post('/{id}/movement', [HeritageAccountingController::class, 'storeMovement'])->where('id', '[0-9]+')->name('heritage.accounting.store-movement')->middleware('acl:update');
        Route::get('/settings', [HeritageAccountingController::class, 'settings'])->name('heritage.accounting.settings');
        Route::post('/settings', [HeritageAccountingController::class, 'saveSettings'])->name('heritage.accounting.settings.save')->middleware('acl:update');
        Route::post('/{id}/status', [HeritageAccountingController::class, 'updateStatus'])->where('id', '[0-9]+')->name('heritage.accounting.update-status')->middleware('acl:update');
        Route::get('/{id}/edit', [HeritageAccountingController::class, 'edit'])->where('id', '[0-9]+')->name('heritage.accounting.edit');
        Route::put('/{id}', [HeritageAccountingController::class, 'update'])->where('id', '[0-9]+')->name('heritage.accounting.update')->middleware('acl:update');
        Route::get('/{id}', [HeritageAccountingController::class, 'view'])->where('id', '[0-9]+')->name('heritage.accounting.view');
    });

    // GRAP Compliance
    Route::prefix('heritage/grap')->group(function () {
        Route::get('/', [GrapComplianceController::class, 'dashboard'])->name('heritage.grap.dashboard');
        Route::get('/batch-check', [GrapComplianceController::class, 'batchCheck'])->name('heritage.grap.batch-check');
        Route::get('/check/{id?}', [GrapComplianceController::class, 'check'])->name('heritage.grap.check');
        Route::get('/national-treasury-report', [GrapComplianceController::class, 'nationalTreasuryReport'])->name('heritage.grap.national-treasury-report');
    });

    // Dashboard URL alias under /grap/* (matches reports dashboard link)
    Route::prefix('grap')->group(function () {
        Route::get('/national-treasury-report', [GrapComplianceController::class, 'nationalTreasuryReport'])->name('grap.national-treasury-report');
    });

    // Heritage Admin (accounting standards, rules, regions)
    Route::prefix('heritage/hadmin')->group(function () {
        Route::get('/', [HeritageAdminController::class, 'index'])->name('heritage.hadmin.index');
        Route::get('/regions', [HeritageAdminController::class, 'regions'])->name('heritage.hadmin.regions');
        Route::get('/region/{region}', [HeritageAdminController::class, 'regionInfo'])->where('region', '[a-z0-9_]+')->name('heritage.hadmin.region-info');
        Route::post('/region/{region}/install', [HeritageAdminController::class, 'regionInstall'])->where('region', '[a-z0-9_]+')->name('heritage.hadmin.region-install')->middleware('acl:create');
        Route::post('/region/{region}/uninstall', [HeritageAdminController::class, 'regionUninstall'])->where('region', '[a-z0-9_]+')->name('heritage.hadmin.region-uninstall')->middleware('acl:delete');
        Route::post('/region/{region}/activate', [HeritageAdminController::class, 'regionSetActive'])->where('region', '[a-z0-9_]+')->name('heritage.hadmin.region-activate')->middleware('acl:update');
        Route::get('/rules', [HeritageAdminController::class, 'ruleList'])->name('heritage.hadmin.rule-list');
        Route::get('/rule/add', [HeritageAdminController::class, 'ruleAdd'])->name('heritage.hadmin.rule-add');
        Route::post('/rule/add', [HeritageAdminController::class, 'ruleStore'])->name('heritage.hadmin.rule-store')->middleware('acl:create');
        Route::get('/rule/{id}/edit', [HeritageAdminController::class, 'ruleEdit'])->where('id', '[0-9]+')->name('heritage.hadmin.rule-edit');
        Route::put('/rule/{id}', [HeritageAdminController::class, 'ruleUpdate'])->where('id', '[0-9]+')->name('heritage.hadmin.rule-update')->middleware('acl:update');
        Route::post('/rule/{id}/toggle', [HeritageAdminController::class, 'ruleToggle'])->where('id', '[0-9]+')->name('heritage.hadmin.rule-toggle')->middleware('acl:update');
        Route::delete('/rule/{id}', [HeritageAdminController::class, 'ruleDelete'])->where('id', '[0-9]+')->name('heritage.hadmin.rule-delete')->middleware('acl:delete');
        Route::get('/standards', [HeritageAdminController::class, 'standardList'])->name('heritage.hadmin.standard-list');
        Route::get('/standard/add', [HeritageAdminController::class, 'standardAdd'])->name('heritage.hadmin.standard-add');
        Route::post('/standard/add', [HeritageAdminController::class, 'standardStore'])->name('heritage.hadmin.standard-store')->middleware('acl:create');
        Route::get('/standard/{id}/edit', [HeritageAdminController::class, 'standardEdit'])->where('id', '[0-9]+')->name('heritage.hadmin.standard-edit');
        Route::put('/standard/{id}', [HeritageAdminController::class, 'standardUpdate'])->where('id', '[0-9]+')->name('heritage.hadmin.standard-update')->middleware('acl:update');
        Route::post('/standard/{id}/toggle', [HeritageAdminController::class, 'standardToggle'])->where('id', '[0-9]+')->name('heritage.hadmin.standard-toggle')->middleware('acl:update');
        Route::delete('/standard/{id}', [HeritageAdminController::class, 'standardDelete'])->where('id', '[0-9]+')->name('heritage.hadmin.standard-delete')->middleware('acl:delete');
    });

    // Valuer Registry (#668 Phase 2)
    Route::prefix('admin/heritage/valuers')->group(function () {
        Route::get('/', [ValuerController::class, 'index'])->name('heritage.valuer.index');
        Route::get('/create', [ValuerController::class, 'create'])->name('heritage.valuer.create');
        Route::post('/', [ValuerController::class, 'store'])->name('heritage.valuer.store')->middleware('acl:create');
        Route::get('/{id}/edit', [ValuerController::class, 'edit'])->where('id', '[0-9]+')->name('heritage.valuer.edit');
        Route::put('/{id}', [ValuerController::class, 'update'])->where('id', '[0-9]+')->name('heritage.valuer.update')->middleware('acl:update');
        Route::delete('/{id}', [ValuerController::class, 'destroy'])->where('id', '[0-9]+')->name('heritage.valuer.destroy')->middleware('acl:delete');
    });

    // OCI / Revaluation Reserve ledger (#668 Phase 2)
    Route::prefix('admin/heritage/oci')->group(function () {
        Route::get('/', [OciMovementController::class, 'index'])->name('heritage.oci.index');
        Route::get('/create', [OciMovementController::class, 'create'])->name('heritage.oci.create');
        Route::post('/', [OciMovementController::class, 'store'])->name('heritage.oci.store')->middleware('acl:create');
    });

    // Heritage Reports
    Route::prefix('heritage/reports')->group(function () {
        Route::get('/', [HeritageReportController::class, 'index'])->name('heritage.hreport.index');
        Route::get('/asset-register', [HeritageReportController::class, 'assetRegister'])->name('heritage.hreport.asset-register');
        Route::get('/movement', [HeritageReportController::class, 'movement'])->name('heritage.hreport.movement');
        Route::get('/valuation', [HeritageReportController::class, 'valuation'])->name('heritage.hreport.valuation');
    });
});
