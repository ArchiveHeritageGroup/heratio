<?php

use Illuminate\Support\Facades\Route;

// =====================================================================
// Primary routes (admin/icip prefix, query-parameter style)
// heratio#1776: staff only (administrators and editors). These pages show
// communities, consent and consultation records; signing in alone used to be enough.
// =====================================================================
Route::prefix('admin/icip')->middleware(['web', 'auth', 'admin', 'audit.icip'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [\AhgIcip\Controllers\IcipController::class, 'dashboard'])->name('ahgicip.dashboard');

    // Communities
    Route::get('/communities', [\AhgIcip\Controllers\IcipCommunityController::class, 'communities'])->name('ahgicip.communities');
    Route::match(['get', 'post'], '/community-edit', [\AhgIcip\Controllers\IcipCommunityController::class, 'communityEdit'])->name('ahgicip.community-edit'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::get('/community-view', [\AhgIcip\Controllers\IcipCommunityController::class, 'communityView'])->name('ahgicip.community-view');
    Route::post('/community-delete', [\AhgIcip\Controllers\IcipCommunityController::class, 'communityDelete'])->name('ahgicip.community-delete')->middleware('acl:delete');
    Route::post('/community-steward-add', [\AhgIcip\Controllers\IcipCommunityController::class, 'stewardAdd'])->name('ahgicip.community-steward-add')->middleware('acl:update');
    Route::post('/community-steward-remove', [\AhgIcip\Controllers\IcipCommunityController::class, 'stewardRemove'])->name('ahgicip.community-steward-remove')->middleware('acl:update');

    // Consent
    Route::get('/consent-list', [\AhgIcip\Controllers\IcipConsentController::class, 'consentList'])->name('ahgicip.consent-list');
    Route::match(['get', 'post'], '/consent-edit', [\AhgIcip\Controllers\IcipConsentController::class, 'consentEdit'])->name('ahgicip.consent-edit'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::get('/consent-view', [\AhgIcip\Controllers\IcipConsentController::class, 'consentView'])->name('ahgicip.consent-view');

    // Consultations
    Route::get('/consultations', [\AhgIcip\Controllers\IcipConsentController::class, 'consultations'])->name('ahgicip.consultations');
    Route::match(['get', 'post'], '/consultation-edit', [\AhgIcip\Controllers\IcipConsentController::class, 'consultationEdit'])->name('ahgicip.consultation-edit'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::get('/consultation-view', [\AhgIcip\Controllers\IcipConsentController::class, 'consultationView'])->name('ahgicip.consultation-view');

    // TK Labels
    Route::get('/tk-labels', [\AhgIcip\Controllers\IcipController::class, 'tkLabels'])->name('ahgicip.tk-labels');

    // Cultural Notices
    Route::get('/notices', [\AhgIcip\Controllers\IcipController::class, 'notices'])->name('ahgicip.notices');
    Route::match(['get', 'post'], '/notice-types', [\AhgIcip\Controllers\IcipController::class, 'noticeTypes'])->name('ahgicip.notice-types'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)

    // Access Restrictions
    Route::get('/restrictions', [\AhgIcip\Controllers\IcipController::class, 'restrictions'])->name('ahgicip.restrictions');

    // Reports
    Route::get('/reports', [\AhgIcip\Controllers\IcipController::class, 'reports'])->name('ahgicip.reports');
    Route::get('/report-pending', [\AhgIcip\Controllers\IcipController::class, 'reportPending'])->name('ahgicip.report-pending');
    Route::get('/report-expiry', [\AhgIcip\Controllers\IcipController::class, 'reportExpiry'])->name('ahgicip.report-expiry');
    Route::get('/report-community', [\AhgIcip\Controllers\IcipController::class, 'reportCommunity'])->name('ahgicip.report-community');

    // Object-specific ICIP
    Route::get('/object-icip', [\AhgIcip\Controllers\IcipObjectController::class, 'objectIcip'])->name('ahgicip.object-icip');
    Route::match(['get', 'post'], '/object-consent', [\AhgIcip\Controllers\IcipObjectController::class, 'objectConsent'])->name('ahgicip.object-consent'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::match(['get', 'post'], '/object-notices', [\AhgIcip\Controllers\IcipObjectController::class, 'objectNotices'])->name('ahgicip.object-notices'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::match(['get', 'post'], '/object-labels', [\AhgIcip\Controllers\IcipObjectController::class, 'objectLabels'])->name('ahgicip.object-labels'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::match(['get', 'post'], '/object-restrictions', [\AhgIcip\Controllers\IcipObjectController::class, 'objectRestrictions'])->name('ahgicip.object-restrictions'); // POST mutation ACL-gated in controller via requireIcipWrite() (Route::match)
    Route::get('/object-consultations', [\AhgIcip\Controllers\IcipObjectController::class, 'objectConsultations'])->name('ahgicip.object-consultations');

    // Acknowledgement
    Route::post('/acknowledge', [\AhgIcip\Controllers\IcipObjectController::class, 'acknowledge'])->name('ahgicip.acknowledge')->middleware('acl:create');

    // OCAP overlay (pluggable per-market - Ownership, Control, Access, Possession)
    Route::get('/ocap', [\AhgIcip\Controllers\IcipController::class, 'ocapDashboard'])->name('ahgicip.ocap');
    Route::match(['get', 'post'], '/ocap/settings', [\AhgIcip\Controllers\IcipController::class, 'ocapSettings'])->name('ahgicip.ocap-settings');
    Route::post('/ocap/io-possession', [\AhgIcip\Controllers\IcipController::class, 'ocapSetPossession'])->name('ahgicip.ocap-set-possession')->middleware('acl:update');

    // API endpoints
    Route::get('/api/summary', [\AhgIcip\Controllers\IcipController::class, 'apiSummary'])->name('ahgicip.api.summary');
    Route::get('/api/check-access', [\AhgIcip\Controllers\IcipController::class, 'apiCheckAccess'])->name('ahgicip.api.check-access');
});

// =====================================================================
// AtoM-compatible alias routes (icip/ prefix, path-parameter style)
// These map AtoM-style URLs to the existing controller methods by
// merging path parameters into the request as query parameters.
// =====================================================================
Route::prefix('icip')->middleware(['web', 'auth', 'admin', 'audit.icip'])->group(function () {

    // 1. icip → dashboard
    Route::get('/', fn () => redirect()->route('ahgicip.dashboard'));

    // 2. icip/communities → communities browse
    Route::get('/communities', fn () => redirect()->route('ahgicip.communities', request()->query()));

    // 3-4. icip/community/add → communityEdit (add)
    Route::match(['get', 'post'], '/community/add', [\AhgIcip\Controllers\IcipCommunityController::class, 'communityEdit']);

    // 5-6. icip/community/{id}/edit → communityEdit (edit)
    Route::match(['get', 'post'], '/community/{id}/edit', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipCommunityController::class)->communityEdit(request());
    });

    // 7. icip/community/{id} → communityView
    Route::get('/community/{id}', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipCommunityController::class)->communityView(request());
    });

    // 8. icip/community/{id}/delete → communityDelete
    Route::post('/community/{id}/delete', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipCommunityController::class)->communityDelete(request());
    })->middleware('acl:delete');

    // 9. icip/consent → consentList
    Route::get('/consent', fn () => redirect()->route('ahgicip.consent-list', request()->query()));

    // 10-11. icip/consent/add → consentEdit (add)
    Route::match(['get', 'post'], '/consent/add', [\AhgIcip\Controllers\IcipConsentController::class, 'consentEdit']);

    // 12-13. icip/consent/{id}/edit → consentEdit (edit)
    Route::match(['get', 'post'], '/consent/{id}/edit', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipConsentController::class)->consentEdit(request());
    });

    // 14. icip/consent/{id} → consentView
    Route::get('/consent/{id}', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipConsentController::class)->consentView(request());
    });

    // 15. icip/consultations → consultations browse
    Route::get('/consultations', fn () => redirect()->route('ahgicip.consultations', request()->query()));

    // 16-17. icip/consultation/add → consultationEdit (add)
    Route::match(['get', 'post'], '/consultation/add', [\AhgIcip\Controllers\IcipConsentController::class, 'consultationEdit']);

    // 18-19. icip/consultation/{id}/edit → consultationEdit (edit)
    Route::match(['get', 'post'], '/consultation/{id}/edit', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipConsentController::class)->consultationEdit(request());
    });

    // 20. icip/consultation/{id} → consultationView
    Route::get('/consultation/{id}', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipConsentController::class)->consultationView(request());
    });

    // 21. icip/tk-labels → tkLabels
    Route::get('/tk-labels', fn () => redirect()->route('ahgicip.tk-labels', request()->query()));

    // 22. icip/notices → notices
    Route::get('/notices', fn () => redirect()->route('ahgicip.notices', request()->query()));

    // 23. icip/notice-types → noticeTypes (GET + POST)
    Route::match(['get', 'post'], '/notice-types', [\AhgIcip\Controllers\IcipController::class, 'noticeTypes']);

    // 24. icip/restrictions → restrictions
    Route::get('/restrictions', fn () => redirect()->route('ahgicip.restrictions', request()->query()));

    // 25. icip/reports → reports
    Route::get('/reports', fn () => redirect()->route('ahgicip.reports'));

    // 26. icip/reports/pending-consultation → reportPending
    Route::get('/reports/pending-consultation', fn () => redirect()->route('ahgicip.report-pending', request()->query()));

    // 27. icip/reports/consent-expiry → reportExpiry
    Route::get('/reports/consent-expiry', fn () => redirect()->route('ahgicip.report-expiry', request()->query()));

    // 28. icip/reports/community/{id} → reportCommunity
    Route::get('/reports/community/{id}', function ($id) {
        request()->merge(['id' => $id]);

        return app(\AhgIcip\Controllers\IcipController::class)->reportCommunity(request());
    });

    // 29. icip/acknowledge/{notice_id} → acknowledge
    Route::post('/acknowledge/{notice_id}', function ($noticeId) {
        request()->merge(['notice_id' => $noticeId]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->acknowledge(request());
    })->middleware('acl:create');

    // 30. icip/api/summary/{object_id} → apiSummary (JSON)
    Route::get('/api/summary/{object_id}', function ($objectId) {
        request()->merge(['object_id' => $objectId]);

        return app(\AhgIcip\Controllers\IcipController::class)->apiSummary(request());
    });

    // 31. icip/api/check-access/{object_id} → apiCheckAccess (JSON)
    Route::get('/api/check-access/{object_id}', function ($objectId) {
        request()->merge(['object_id' => $objectId]);

        return app(\AhgIcip\Controllers\IcipController::class)->apiCheckAccess(request());
    });
});

// =====================================================================
// Object-specific ICIP routes (AtoM-compatible: object/{slug}/icip/*)
// These use the slug as a path parameter instead of a query parameter.
// =====================================================================
Route::prefix('object/{slug}/icip')->middleware(['web', 'auth', 'audit.icip'])->group(function () {

    // object/{slug}/icip → objectIcip
    Route::get('/', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectIcip(request());
    });

    // object/{slug}/icip/consent → objectConsent (GET + POST)
    Route::match(['get', 'post'], '/consent', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectConsent(request());
    });

    // object/{slug}/icip/notices → objectNotices (GET + POST)
    Route::match(['get', 'post'], '/notices', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectNotices(request());
    });

    // object/{slug}/icip/labels → objectLabels (GET + POST)
    Route::match(['get', 'post'], '/labels', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectLabels(request());
    });

    // object/{slug}/icip/restrictions → objectRestrictions (GET + POST)
    Route::match(['get', 'post'], '/restrictions', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectRestrictions(request());
    });

    // object/{slug}/icip/consultations → objectConsultations
    Route::get('/consultations', function ($slug) {
        request()->merge(['slug' => $slug]);

        return app(\AhgIcip\Controllers\IcipObjectController::class)->objectConsultations(request());
    });
});
