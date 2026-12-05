<?php

use AhgDonorManage\Controllers\DonorController;
use Illuminate\Support\Facades\Route;

// Donor records carry contact PII (address/email/phone) - staff-only read surface;
// gate browse + show under auth so anon can't harvest donor contacts (#1370),
// and to staff (administrator, editor, contributor) so a researcher cannot either.
Route::get('/donor/browse', [DonorController::class, 'browse'])->name('donor.browse')->middleware(['auth', 'staff']);

Route::middleware(['auth', 'staff'])->group(function () {
    Route::get('/donor/add', [DonorController::class, 'create'])->name('donor.create');
    Route::post('/donor/add', [DonorController::class, 'store'])->name('donor.store')->middleware('acl:create');
    Route::get('/donor/{slug}/edit', [DonorController::class, 'edit'])->name('donor.edit');
    Route::post('/donor/{slug}/edit', [DonorController::class, 'update'])->name('donor.update')->middleware('acl:update');
});

Route::middleware('admin')->group(function () {
    Route::get('/donor/{slug}/delete', [DonorController::class, 'confirmDelete'])->name('donor.confirmDelete');
    Route::delete('/donor/{slug}/delete', [DonorController::class, 'destroy'])->name('donor.destroy')->middleware('acl:delete');
});

Route::get('/donor/{slug}', [DonorController::class, 'show'])->name('donor.show')->middleware(['auth', 'staff'])
    ->where('slug', '(?!browse|add|agreements|agreement|index|view|dashboard)[a-z0-9\-]+');

Route::middleware(['auth', 'staff'])->group(function () {
    Route::get('/donor/agreements', [DonorController::class, 'agreementDashboard'])->name('donor.agreements');
    Route::match(['get', 'post'], '/donor/agreement/add', [DonorController::class, 'agreementAdd'])->name('donor.agreement.add')->middleware('acl:create'); // #1370: route-gate; the in-controller ACL comment was not enforced
    Route::match(['get', 'post'], '/donor/agreement/{id}/edit', [DonorController::class, 'agreementEdit'])->name('donor.agreement.edit')->whereNumber('id')->middleware('acl:update'); // #1370
    Route::match(['get', 'post', 'delete'], '/donor/agreement/{id}/delete', [DonorController::class, 'agreementDelete'])->name('donor.agreement.delete')->whereNumber('id')->middleware('acl:delete'); // #1370
    Route::get('/donor/agreement/reminders', [DonorController::class, 'agreementReminders'])->name('donor.agreement.reminders');
    Route::get('/donor/agreement/{id}', [DonorController::class, 'agreementView'])->name('donor.agreement.view')->whereNumber('id');
    Route::get('/donor/agreement/autocomplete-accessions', [DonorController::class, 'agreementAutocompleteAccessions'])->name('donor.agreement.autocomplete-accessions');
    Route::get('/donor/agreement/autocomplete-records', [DonorController::class, 'agreementAutocompleteRecords'])->name('donor.agreement.autocomplete-records');
    Route::get('/donor/index', [DonorController::class, 'donorIndex'])->name('donor.index');
    Route::get('/donor/view/{slug}', [DonorController::class, 'donorView'])->name('donor.view');
});
