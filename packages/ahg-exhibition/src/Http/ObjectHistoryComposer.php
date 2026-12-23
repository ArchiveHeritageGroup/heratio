<?php

/**
 * ObjectHistoryComposer - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Http;

use AhgCore\Services\MediaProtection;
use AhgExhibition\Services\ObjectHistoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Loads the data for ahg-exhibition::partials._object-history, so the record
 * pages that include it pass only the object id and run no queries in Blade.
 * Loans and valuations are staff only (the loan pages are staff only too).
 */
class ObjectHistoryComposer
{
    public function __construct(private ObjectHistoryService $history) {}

    public function compose(View $view): void
    {
        $objectId = (int) ($view->getData()['objectId'] ?? 0);
        $user = Auth::user();
        $staff = $user !== null && MediaProtection::isStaff($user);

        $view->with([
            'historyStaff' => $staff,
            'historyLoggedIn' => $user !== null,
            'historyExhibitions' => $objectId ? $this->history->exhibitionsFor($objectId, $staff) : collect(),
            'historyLoans' => $objectId && $staff ? $this->history->loansFor($objectId) : collect(),
            'historyInsurance' => $objectId && $staff ? $this->history->insuranceFor($objectId) : collect(),
            'historyInsuranceUrl' => $objectId && $staff ? $this->history->insuranceUrl($objectId) : null,
            'historyTreatments' => $objectId && $staff ? $this->history->treatmentsFor($objectId) : collect(),
            'historyConservationUrl' => $objectId && $staff ? $this->history->procedureUrl($objectId, 'conservation') : null,
            'historyCare' => $objectId && $staff ? $this->history->careRecordsFor($objectId) : ['salvage' => null, 'reports' => collect(), 'reviews' => collect()],
            'historyValuations' => $objectId && $staff
                ? $this->history->valuationsFor($objectId)
                : ['current' => null, 'history' => collect()],
        ]);
    }
}
