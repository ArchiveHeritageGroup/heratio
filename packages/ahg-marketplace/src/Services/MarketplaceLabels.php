<?php

/**
 * MarketplaceLabels - Dropdown Manager labels for the marketplace pages that
 * show statuses, methods and collection types, handed to the views by a view
 * composer so the Blade templates never query the database themselves.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgMarketplace\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\View\View;

class MarketplaceLabels
{
    /** View name => taxonomies its template labels. */
    public const VIEWS = [
        'marketplace::collection' => ['collection_type'],
        'marketplace::seller-offers' => ['offer_status'],
        'marketplace::seller-transactions' => ['payment_status', 'shipping_status'],
        'marketplace::seller-payouts' => ['payout_method', 'payout_status'],
    ];

    public function compose(View $view): void
    {
        $labels = [];
        foreach (self::VIEWS[$view->name()] ?? [] as $taxonomy) {
            $labels[$taxonomy] = self::resolve($taxonomy);
        }
        $view->with('labels', $labels);
    }

    /**
     * code => label. Offer and payout statuses drive code paths, so only the
     * codes the marketplace acts on are offered (DropdownOptions::known); the
     * rest are display-only labels for whatever the taxonomy holds.
     *
     * @return array<string,string>
     */
    public static function resolve(string $taxonomy): array
    {
        return match ($taxonomy) {
            'offer_status' => DropdownOptions::known('offer_status', [
                'pending' => __('Pending'), 'accepted' => __('Accepted'), 'rejected' => __('Rejected'),
                'countered' => __('Countered'), 'withdrawn' => __('Withdrawn'), 'expired' => __('Expired'),
            ]),
            'payout_status' => DropdownOptions::known('payout_status', [
                'pending' => __('Pending'), 'processing' => __('Processing'), 'completed' => __('Completed'),
                'failed' => __('Failed'), 'cancelled' => __('Cancelled'),
            ]),
            default => DropdownOptions::resolve($taxonomy, []),
        };
    }

    /** Label for a code, falling back to the code made readable. */
    public static function label(array $labels, ?string $code): string
    {
        $code = (string) $code;

        return $labels[$code] ?? ucfirst(str_replace('_', ' ', $code));
    }
}
