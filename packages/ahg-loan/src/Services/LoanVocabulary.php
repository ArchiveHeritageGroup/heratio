<?php

/**
 * LoanVocabulary - the loan values the code acts on, with labels, order and
 * on/off from the Dropdown Manager.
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

namespace AhgLoan\Services;

use AhgCore\Support\DropdownOptions;

/**
 * Loan type, loan status and tour commitment drive behaviour (loan numbers,
 * the status workflow, clash rules), so the codes are fixed here; the
 * Dropdown Manager (loan_type, loan_status, loan_tour_status) names and
 * orders them. Codes in those taxonomies that the code does not know are
 * left out of the forms and filters, because no loan can ever hold them.
 */
class LoanVocabulary
{
    public const TYPES = [
        'out' => 'Outgoing (lending)',
        'in' => 'Incoming (borrowing)',
    ];

    public const TOUR_STATUSES = [
        'committed' => 'Committed (firm)',
        'tentative' => 'Tentative (pencilled in)',
    ];

    /** @return array<string,string> */
    public static function types(): array
    {
        return DropdownOptions::known('loan_type', self::TYPES);
    }

    /** Every status in the workflow (LoanService::STATUS_TRANSITIONS). */
    public static function statuses(): array
    {
        $known = [];
        foreach (array_keys(LoanService::STATUS_TRANSITIONS) as $code) {
            $known[$code] = ucwords(str_replace('_', ' ', $code));
        }

        return DropdownOptions::known('loan_status', $known);
    }

    /** @return array<string,string> */
    public static function tourStatuses(): array
    {
        return DropdownOptions::known('loan_tour_status', self::TOUR_STATUSES);
    }

    /** Display label for a stored code; a code the lists do not hold is shown readably. */
    public static function label(array $options, ?string $code): string
    {
        return $options[(string) $code] ?? ucwords(str_replace('_', ' ', (string) $code));
    }
}
