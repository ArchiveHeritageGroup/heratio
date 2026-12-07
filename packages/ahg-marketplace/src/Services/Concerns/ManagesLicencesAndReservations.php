<?php

/**
 * ManagesLicencesAndReservations - marketplace licence agreements and listing reservations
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

namespace AhgMarketplace\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * marketplace licence agreements and listing reservations
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesLicencesAndReservations
{
    public function getLicenceTypes(): array
    {
        return self::LICENCE_TYPES;
    }

    /**
     * Create a marketplace_licence_agreement from a paid licence-type listing.
     * Idempotent - if an agreement already exists for this (listing, buyer,
     * transaction), returns the existing id.
     */
    public function createLicenceAgreementForTransaction(int $transactionId): ?int
    {
        $txn = DB::table($this->transactionTable)->where('id', $transactionId)->first();
        if (!$txn) {
            return null;
        }
        $listing = DB::table($this->listingTable)->where('id', $txn->listing_id)->first();
        if (!$listing || $listing->listing_type !== 'licence') {
            return null;
        }

        $existing = DB::table('marketplace_licence_agreement')
            ->where('listing_id', $txn->listing_id)
            ->where('buyer_id', $txn->buyer_id)
            ->where('transaction_id', $transactionId)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $now = now();
        $duration = $listing->licence_template_duration_days ? (int) $listing->licence_template_duration_days : null;
        $validUntil = $duration ? $now->copy()->addDays($duration) : null;

        $id = DB::table('marketplace_licence_agreement')->insertGetId([
            'agreement_number'      => $this->generateAgreementNumber(),
            'listing_id'            => $txn->listing_id,
            'buyer_id'              => $txn->buyer_id,
            'seller_id'             => $txn->seller_id,
            'transaction_id'        => $transactionId,
            'licence_type'          => $listing->licence_template_type ?: 'standard',
            'duration_days'         => $duration,
            'valid_from'            => $now,
            'valid_until'           => $validUntil,
            'scope'                 => $listing->licence_template_scope,
            'territory'             => $listing->licence_template_territory ?: 'Worldwide',
            'exclusivity'           => $listing->licence_template_exclusivity ?: 'non-exclusive',
            'attribution_required'  => (int) ($listing->licence_template_attribution_required ?? 1),
            'modifications_allowed' => (int) ($listing->licence_template_modifications_allowed ?? 0),
            'sublicensing_allowed'  => (int) ($listing->licence_template_sublicensing_allowed ?? 0),
            'max_copies'            => $listing->licence_template_max_copies,
            'status'                => 'active',
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        return (int) $id;
    }

    public function getLicencesForBuyer(int $buyerId): \Illuminate\Support\Collection
    {
        return DB::table('marketplace_licence_agreement as a')
            ->leftJoin($this->listingTable . ' as l', 'l.id', '=', 'a.listing_id')
            ->leftJoin($this->sellerTable . ' as s', 's.id', '=', 'a.seller_id')
            ->where('a.buyer_id', $buyerId)
            ->orderByDesc('a.id')
            ->select(
                'a.*',
                'l.title as listing_title', 'l.slug as listing_slug', 'l.featured_image_path',
                's.display_name as seller_name', 's.slug as seller_slug'
            )
            ->get();
    }

    public function expireOldLicences(): int
    {
        return DB::table('marketplace_licence_agreement')
            ->where('status', 'active')
            ->whereNotNull('valid_until')
            ->where('valid_until', '<', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    private function generateAgreementNumber(): string
    {
        $date = date('Ymd');
        $last = DB::table('marketplace_licence_agreement')
            ->where('agreement_number', 'LIKE', 'AGR-' . $date . '-%')
            ->orderByDesc('id')->first();
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->agreement_number);
            $seq = (int) end($parts) + 1;
        }
        return sprintf('AGR-%s-%04d', $date, $seq);
    }

    /**
     * Reserve a listing for a user for 12 hours.
     *
     * Returns ['success' => bool, 'error' => ?string, 'reservation_id' => ?int,
     *          'expires_at' => ?Carbon].
     */
    public function reserveListing(int $listingId, int $userId): array
    {
        // Lazy-expire any past-due reservations before validating
        $this->expireOldReservations();

        $listing = DB::table('marketplace_listing')->where('id', $listingId)->first();
        if (!$listing) {
            return ['success' => false, 'error' => 'Listing not found.'];
        }

        // Block self-reserve
        $sellerForUser = $this->getSellerByUserId($userId);
        if ($sellerForUser && (int) $sellerForUser->id === (int) $listing->seller_id) {
            return ['success' => false, 'error' => 'You cannot reserve your own listing.'];
        }

        if ($listing->status === 'reserved' && (int) $listing->reserved_by_user_id === $userId) {
            return [
                'success' => true,
                'reservation_id' => DB::table('marketplace_reservation')
                    ->where('listing_id', $listingId)
                    ->where('user_id', $userId)
                    ->where('status', 'active')
                    ->value('id'),
                'expires_at' => $listing->reserved_until,
                'note' => 'You already have this listing reserved.',
            ];
        }

        if ($listing->status !== 'active') {
            return ['success' => false, 'error' => 'This listing is not currently available to reserve.'];
        }

        // Per-user 24h limit (counts active + recently-converted reservations)
        $sinceCutoff = now()->subHours(self::RESERVATION_USER_LIMIT_HOURS);
        $recentCount = DB::table('marketplace_reservation')
            ->where('user_id', $userId)
            ->where('started_at', '>=', $sinceCutoff)
            ->whereIn('status', ['active', 'converted'])
            ->count();

        if ($recentCount >= self::RESERVATION_USER_LIMIT) {
            return [
                'success' => false,
                'error' => sprintf(
                    'You\'ve reached the limit of %d reservations in %d hours. Try again later.',
                    self::RESERVATION_USER_LIMIT,
                    self::RESERVATION_USER_LIMIT_HOURS
                ),
            ];
        }

        $now = now();
        $expiresAt = $now->copy()->addHours(self::RESERVATION_DURATION_HOURS);

        $reservationId = DB::transaction(function () use ($listingId, $userId, $now, $expiresAt) {
            $rid = DB::table('marketplace_reservation')->insertGetId([
                'listing_id' => $listingId,
                'user_id'    => $userId,
                'started_at' => $now,
                'expires_at' => $expiresAt,
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('marketplace_listing')->where('id', $listingId)->update([
                'status'              => 'reserved',
                'reserved_by_user_id' => $userId,
                'reserved_until'      => $expiresAt,
                'updated_at'          => $now,
            ]);
            return $rid;
        });

        // Fire-and-forget notification (best effort - failure doesn't affect reservation)
        try {
            app(\AhgMarketplace\Services\ReservationNotifier::class)->notifyOnReserve($reservationId);
        } catch (\Throwable $e) {
            \Log::warning('[reserveListing] notifyOnReserve failed', ['err' => $e->getMessage()]);
        }

        return [
            'success'        => true,
            'reservation_id' => $reservationId,
            'expires_at'     => $expiresAt,
        ];
    }

    /**
     * Release any reservations whose expires_at has passed. Returns rows expired.
     * Idempotent - safe to call on every read.
     */
    public function expireOldReservations(): int
    {
        $now = now();

        $expired = DB::table('marketplace_reservation')
            ->where('status', 'active')
            ->where('expires_at', '<', $now)
            ->get(['id', 'listing_id']);

        if ($expired->isEmpty()) {
            return 0;
        }

        DB::table('marketplace_reservation')
            ->whereIn('id', $expired->pluck('id'))
            ->update(['status' => 'expired', 'updated_at' => $now]);

        // Return listings to active state (only if still flagged reserved with this user/timestamp)
        DB::table('marketplace_listing')
            ->whereIn('id', $expired->pluck('listing_id'))
            ->where('status', 'reserved')
            ->update([
                'status'              => 'active',
                'reserved_by_user_id' => null,
                'reserved_until'      => null,
                'updated_at'          => $now,
            ]);

        return $expired->count();
    }

    /**
     * Active reservation row for a listing (or null). Auto-expires first.
     */
    public function getActiveReservationForListing(int $listingId): ?object
    {
        $this->expireOldReservations();
        return DB::table('marketplace_reservation')
            ->where('listing_id', $listingId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * How many active+converted reservations the user has started in the last N hours.
     */
    public function countActiveReservationsForUser(int $userId, int $hours = self::RESERVATION_USER_LIMIT_HOURS): int
    {
        return DB::table('marketplace_reservation')
            ->where('user_id', $userId)
            ->where('started_at', '>=', now()->subHours($hours))
            ->whereIn('status', ['active', 'converted'])
            ->count();
    }

    /**
     * Manually release a user's own reservation.
     */
    public function cancelReservation(int $reservationId, int $userId): bool
    {
        $row = DB::table('marketplace_reservation')->where('id', $reservationId)->first();
        if (!$row || (int) $row->user_id !== $userId || $row->status !== 'active') {
            return false;
        }
        $now = now();
        DB::table('marketplace_reservation')->where('id', $reservationId)->update([
            'status' => 'cancelled', 'updated_at' => $now,
        ]);
        DB::table('marketplace_listing')->where('id', $row->listing_id)->update([
            'status'              => 'active',
            'reserved_by_user_id' => null,
            'reserved_until'      => null,
            'updated_at'          => $now,
        ]);
        return true;
    }
}
