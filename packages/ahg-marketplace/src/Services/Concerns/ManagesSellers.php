<?php

/**
 * ManagesSellers - marketplace sellers: browse, look up, register, profile, verification, suspension, listings, statistics, avatar and banner, follows, artists, broker pricing and the admin seller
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
use Illuminate\Support\Facades\Schema;

/**
 * marketplace sellers: browse, look up, register, profile, verification, suspension, listings, statistics, avatar and banner, follows, artists, broker pricing and the admin seller
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesSellers
{
    // =========================================================================
    //  SELLERS
    // =========================================================================

    /**
     * Browse sellers with filters and pagination.
     */
    public function getSellers(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $query = DB::table($this->sellerTable)->where('is_active', 1);

        if (!empty($filters['seller_type'])) {
            $query->where('seller_type', $filters['seller_type']);
        }
        if (!empty($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }
        if (!empty($filters['sector'])) {
            $sectorVals = is_array($filters['sector']) ? $filters['sector'] : [$filters['sector']];
            $query->where(function ($q) use ($sectorVals) {
                foreach ($sectorVals as $s) {
                    $q->orWhereRaw("JSON_CONTAINS(sectors, ?)", ['"' . $s . '"']);
                }
            });
        }
        if (!empty($filters['country'])) {
            $query->where('country', $filters['country']);
        }
        if (!empty($filters['is_featured'])) {
            $query->where('is_featured', 1);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('display_name', 'LIKE', '%' . $filters['search'] . '%')
                  ->orWhere('bio', 'LIKE', '%' . $filters['search'] . '%');
            });
        }

        $total = $query->count();
        $items = $query->orderBy('is_featured', 'DESC')
                       ->orderBy('total_sales', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get a seller by ID.
     */
    public function getSeller(int $id): ?object
    {
        return DB::table($this->sellerTable)->where('id', $id)->first();
    }

    /**
     * Get a seller by slug.
     */
    public function getSellerBySlug(string $slug): ?object
    {
        return DB::table($this->sellerTable)->where('slug', $slug)->first();
    }

    /**
     * Get a seller profile by user ID (created_by).
     */
    public function getSellerByUserId(int $userId): ?object
    {
        return DB::table($this->sellerTable)
            ->where('created_by', $userId)
            ->where('is_active', 1)
            ->first();
    }

    /**
     * Get a seller by linked actor ID.
     */
    public function getSellerByActorId(int $actorId): ?object
    {
        return DB::table($this->sellerTable)
            ->where('actor_id', $actorId)
            ->where('is_active', 1)
            ->first();
    }

    /**
     * Register a new seller.
     */
    public function registerSeller(int $userId, array $data): array
    {
        $registrationOpen = $this->getSetting('seller_registration_open', true);
        if (!$registrationOpen) {
            return ['success' => false, 'error' => 'Seller registration is currently closed'];
        }

        $existing = $this->getSellerByUserId($userId);
        if ($existing) {
            return ['success' => false, 'error' => 'You already have a seller profile', 'seller' => $existing];
        }

        $slug = $this->generateSlug($data['display_name'], $this->sellerTable);
        $defaultCommission = (float) $this->getSetting('default_commission_rate', 10);

        $id = DB::table($this->sellerTable)->insertGetId([
            'seller_type'              => $data['seller_type'] ?? 'artist',
            'actor_id'                 => $data['actor_id'] ?? null,
            'gallery_artist_id'        => $data['gallery_artist_id'] ?? null,
            'repository_id'            => $data['repository_id'] ?? null,
            'heritage_contributor_id'  => $data['heritage_contributor_id'] ?? null,
            'display_name'             => $data['display_name'],
            'slug'                     => $slug,
            'bio'                      => $data['bio'] ?? null,
            'country'                  => $data['country'] ?? null,
            'city'                     => $data['city'] ?? null,
            'website'                  => $data['website'] ?? null,
            'instagram'                => $data['instagram'] ?? null,
            'email'                    => $data['email'] ?? null,
            'phone'                    => $data['phone'] ?? null,
            'commission_rate'          => $defaultCommission,
            'payout_method'            => $data['payout_method'] ?? 'bank_transfer',
            'payout_details'           => isset($data['payout_details']) ? json_encode($data['payout_details']) : null,
            'payout_currency'          => $data['payout_currency'] ?? 'ZAR',
            'sectors'                  => isset($data['sectors']) ? json_encode($data['sectors']) : null,
            'verification_status'      => 'unverified',
            'trust_level'              => 'new',
            'is_active'                => 1,
            'terms_accepted_at'        => now(),
            'created_by'               => $userId,
            'created_at'               => now(),
            'updated_at'               => now(),
        ]);

        return ['success' => true, 'id' => $id, 'slug' => $slug];
    }

    /**
     * Update a seller profile (only allowed fields).
     */
    public function updateSellerProfile(int $id, array $data): array
    {
        $seller = DB::table($this->sellerTable)->where('id', $id)->first();
        if (!$seller) {
            return ['success' => false, 'error' => 'Seller not found'];
        }

        $updateData = [];
        $allowedFields = [
            'display_name', 'bio', 'country', 'city', 'website', 'instagram',
            'email', 'phone', 'payout_method', 'payout_currency', 'avatar_path',
            'banner_path', 'seller_type',
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (isset($data['payout_details'])) {
            $updateData['payout_details'] = json_encode($data['payout_details']);
        }
        if (isset($data['sectors'])) {
            $updateData['sectors'] = json_encode($data['sectors']);
        }

        if (isset($data['display_name']) && $data['display_name'] !== $seller->display_name) {
            $updateData['slug'] = $this->generateSlug($data['display_name'], $this->sellerTable);
        }

        $updateData['updated_at'] = now();
        DB::table($this->sellerTable)->where('id', $id)->update($updateData);

        return ['success' => true];
    }

    /**
     * Mark a seller as verified.
     */
    public function verifySeller(int $id): array
    {
        DB::table($this->sellerTable)->where('id', $id)->update([
            'verification_status' => 'verified',
            'trust_level'         => 'active',
            'updated_at'          => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Suspend a seller.
     */
    public function suspendSeller(int $id): array
    {
        DB::table($this->sellerTable)->where('id', $id)->update([
            'verification_status' => 'suspended',
            'is_active'           => 0,
            'updated_at'          => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Get all listings for a specific seller.
     */
    public function getSellerListings(int $sellerId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->listingTable)->where('seller_id', $sellerId);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $total = $query->count();
        $items = $query->orderBy('created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get seller dashboard statistics.
     */
    public function getSellerStats(int $sellerId): array
    {
        $listings = $this->getSellerListings($sellerId);
        $revenue  = $this->getRevenueStats($sellerId);

        $pendingPayout = $this->getSellerPendingPayoutAmount($sellerId);
        $followers     = DB::table($this->followTable)->where('seller_id', $sellerId)->count();

        $activeListings = 0;
        $draftListings  = 0;
        foreach ($listings['items'] as $l) {
            if ($l->status === 'active') {
                $activeListings++;
            }
            if ($l->status === 'draft') {
                $draftListings++;
            }
        }

        return [
            'total_listings'  => $listings['total'],
            'active_listings' => $activeListings,
            'draft_listings'  => $draftListings,
            'total_sales'     => $revenue['total_sales'],
            'total_revenue'   => $revenue['total_seller_amount'],
            'pending_payout'  => $pendingPayout,
            'followers'       => $followers,
        ];
    }

    // =========================================================================
    //  FOLLOWS
    // =========================================================================

    /**
     * Follow a seller.
     */
    public function followSeller(int $userId, int $sellerId): array
    {
        $exists = DB::table($this->followTable)
            ->where('user_id', $userId)
            ->where('seller_id', $sellerId)
            ->exists();

        if ($exists) {
            return ['success' => false, 'error' => 'Already following this seller'];
        }

        DB::table($this->followTable)->insert([
            'user_id'    => $userId,
            'seller_id'  => $sellerId,
            'created_at' => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Unfollow a seller.
     */
    public function unfollowSeller(int $userId, int $sellerId): array
    {
        $deleted = DB::table($this->followTable)
            ->where('user_id', $userId)
            ->where('seller_id', $sellerId)
            ->delete() > 0;

        if (!$deleted) {
            return ['success' => false, 'error' => 'Not following this seller'];
        }

        return ['success' => true];
    }

    /**
     * Toggle follow/unfollow for a seller.
     */
    public function toggleFollow(int $userId, int $sellerId): array
    {
        $exists = $this->isFollowing($userId, $sellerId);

        if ($exists) {
            $this->unfollowSeller($userId, $sellerId);
            return ['success' => true, 'following' => false];
        }

        $this->followSeller($userId, $sellerId);
        return ['success' => true, 'following' => true];
    }

    /**
     * Get all sellers a user is following.
     */
    public function getFollowing(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->followTable . ' as f')
            ->join($this->sellerTable . ' as s', 'f.seller_id', '=', 's.id')
            ->select('s.*', 'f.created_at as followed_at')
            ->where('f.user_id', $userId)
            ->where('s.is_active', 1);

        $total = $query->count();
        $items = $query->orderBy('f.created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Check if a user follows a specific seller.
     */
    public function isFollowing(int $userId, int $sellerId): bool
    {
        return DB::table($this->followTable)
            ->where('user_id', $userId)
            ->where('seller_id', $sellerId)
            ->exists();
    }

    /**
     * Get follower count for a seller.
     */
    public function getFollowerCount(int $sellerId): int
    {
        return DB::table($this->followTable)->where('seller_id', $sellerId)->count();
    }

    // =========================================================================
    //  SELLER HELPERS (Phase X.1.4)
    // =========================================================================

    public function getSellerById(int $id): ?object
    {
        // follower_count is rendered on the seller verification screen and was
        // never computed, so every seller showed 0 followers (#1478).
        $query = DB::table($this->sellerTable)->where($this->sellerTable . '.id', $id);

        if (Schema::hasTable($this->followTable)) {
            $query->select($this->sellerTable . '.*')->selectSub(
                DB::table($this->followTable)
                    ->whereColumn($this->followTable . '.seller_id', $this->sellerTable . '.id')
                    ->selectRaw('COUNT(*)'),
                'follower_count'
            );
        }

        return $query->first();
    }

    public function getFollowedSellers(int $userId, int $limit = 50, int $offset = 0): array
    {
        // Matches PSIS SettingsRepository::getFollowedSellers - filters to active sellers only.
        $query = DB::table($this->followTable . ' as f')
            ->join($this->sellerTable . ' as s', 'f.seller_id', '=', 's.id')
            ->where('f.user_id', $userId)
            ->where('s.is_active', 1);
        $total = (clone $query)->count();
        // listing_count is rendered per seller on my-following and was never
        // computed, so every seller showed 0 listings (#1478).
        $columns = ['s.*', 'f.created_at as followed_at'];
        if (Schema::hasTable($this->listingTable)) {
            $query->selectSub(
                DB::table($this->listingTable)
                    ->whereColumn($this->listingTable . '.seller_id', 's.id')
                    ->selectRaw('COUNT(*)'),
                'listing_count'
            );
            $columns[] = 'listing_count';
        }

        $items = $query->orderByDesc('f.created_at')
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
        return ['items' => $items, 'total' => (int) $total];
    }

    public function uploadAvatar(int $sellerId, $file): ?string
    {
        return $this->uploadSellerAsset($sellerId, $file, 'avatar');
    }

    public function uploadBanner(int $sellerId, $file): ?string
    {
        return $this->uploadSellerAsset($sellerId, $file, 'banner');
    }

    protected function uploadSellerAsset(int $sellerId, $file, string $kind): ?string
    {
        if (!$file || !method_exists($file, 'isValid') || !$file->isValid()) {
            return null;
        }
        $uploadsBase = rtrim(config('heratio.uploads_path', storage_path('app/uploads')), '/');
        $destDir = $uploadsBase . '/marketplace/sellers/' . $sellerId;
        if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            return null;
        }
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = $kind . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $file->move($destDir, $filename);
        $relPath = '/uploads/r/marketplace/sellers/' . $sellerId . '/' . $filename;
        DB::table($this->sellerTable)
            ->where('id', $sellerId)
            ->update([$kind . '_path' => $relPath, 'updated_at' => now()]);
        return $relPath;
    }

    // =========================================================================
    //  BROKER / ARTIST MANAGEMENT - sellers acting on behalf of artists
    // =========================================================================

    /**
     * Returns the list of artists managed by a seller.
     */
    public function getArtistsForSeller(int $sellerId, bool $activeOnly = false): \Illuminate\Support\Collection
    {
        $q = DB::table('marketplace_artist')->where('seller_id', $sellerId);
        if ($activeOnly) {
            $q->where('status', 'active');
        }
        return $q->orderBy('display_name')->get();
    }

    public function getArtistById(int $artistId): ?object
    {
        return DB::table('marketplace_artist')->where('id', $artistId)->first();
    }

    public function createArtist(int $sellerId, array $data): array
    {
        $name = trim((string) ($data['display_name'] ?? ''));
        if ($name === '') {
            return ['success' => false, 'error' => 'Display name is required.'];
        }

        $slug = $this->generateUniqueArtistSlug($sellerId, $name);

        $row = [
            'seller_id'    => $sellerId,
            'display_name' => $name,
            'slug'         => $slug,
            'bio'          => $data['bio'] ?? null,
            'birth_year'   => $data['birth_year'] ?? null,
            'death_year'   => $data['death_year'] ?? null,
            'nationality'  => $data['nationality'] ?? null,
            'contact_email'=> $data['contact_email'] ?? null,
            'contact_phone'=> $data['contact_phone'] ?? null,
            'website'      => $data['website'] ?? null,
            'default_markup_type'  => $data['default_markup_type'] ?? 'percentage',
            'default_markup_value' => isset($data['default_markup_value']) ? (float) $data['default_markup_value'] : 30.00,
            'default_commission_split' => isset($data['default_commission_split']) ? (float) $data['default_commission_split'] : null,
            'notes'        => $data['notes'] ?? null,
            'status'       => $data['status'] ?? 'active',
            'created_at'   => now(),
            'updated_at'   => now(),
        ];
        $id = DB::table('marketplace_artist')->insertGetId($row);
        return ['success' => true, 'id' => $id, 'slug' => $slug];
    }

    public function updateArtist(int $artistId, array $data): array
    {
        $artist = $this->getArtistById($artistId);
        if (!$artist) {
            return ['success' => false, 'error' => 'Artist not found.'];
        }
        $update = array_intersect_key($data, array_flip([
            'display_name', 'bio', 'birth_year', 'death_year', 'nationality',
            'contact_email', 'contact_phone', 'website',
            'default_markup_type', 'default_markup_value', 'default_commission_split',
            'notes', 'status',
        ]));
        if (isset($update['display_name']) && trim((string) $update['display_name']) === '') {
            return ['success' => false, 'error' => 'Display name cannot be empty.'];
        }
        $update['updated_at'] = now();
        DB::table('marketplace_artist')->where('id', $artistId)->update($update);
        return ['success' => true];
    }

    public function deleteArtist(int $artistId): array
    {
        $linked = DB::table($this->listingTable)->where('artist_id', $artistId)->count();
        if ($linked > 0) {
            return ['success' => false, 'error' => "Cannot delete: $linked listing(s) are linked to this artist."];
        }
        DB::table('marketplace_artist')->where('id', $artistId)->delete();
        return ['success' => true];
    }

    private function generateUniqueArtistSlug(int $sellerId, string $name): string
    {
        $base = \Illuminate\Support\Str::slug($name) ?: 'artist';
        $slug = $base;
        $i = 1;
        while (DB::table('marketplace_artist')->where('seller_id', $sellerId)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /**
     * Compute final price from base + markup. Used by the listing-create
     * flow when a broker provides artist_base_price + markup.
     */
    public function computePriceFromMarkup(?float $basePrice, ?string $markupType, ?float $markupValue): ?float
    {
        if ($basePrice === null) {
            return null;
        }
        if (!$markupType || $markupType === 'none' || $markupValue === null) {
            return round($basePrice, 2);
        }
        return match ($markupType) {
            'percentage' => round($basePrice * (1 + $markupValue / 100), 2),
            'fixed'      => round($basePrice + $markupValue, 2),
            default      => round($basePrice, 2),
        };
    }

    /**
     * Whether a seller is broker-shaped (manages other artists). Treats
     * seller_type values: broker, gallery, dealer.
     */
    public function isBrokerSeller(?object $seller): bool
    {
        if (!$seller) {
            return false;
        }
        return in_array(strtolower((string) ($seller->seller_type ?? '')), ['broker', 'gallery', 'dealer'], true);
    }

    /**
     * Auto-provision a minimal seller profile for admin users who don't yet
     * have one, so the /dashboard page doesn't bounce them to registration.
     * Heratio-specific convenience: PSIS requires explicit seller registration.
     */
    public function autoProvisionAdminSeller(int $userId): ?object
    {
        $user = DB::table('users')->where('id', $userId)->first(['name', 'email']);
        if (!$user) {
            return null;
        }
        $displayName = (string) ($user->name ?: ('Admin #' . $userId));
        $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $displayName), '-'));
        if ($baseSlug === '') {
            $baseSlug = 'admin-' . $userId;
        }
        $slug = $baseSlug;
        $counter = 1;
        while (DB::table($this->sellerTable)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        $id = DB::table($this->sellerTable)->insertGetId([
            'seller_type'         => 'individual',
            'display_name'        => $displayName,
            'slug'                => $slug,
            'email'               => (string) ($user->email ?? ''),
            'commission_rate'     => 10.00,
            'payout_method'       => 'bank_transfer',
            'payout_currency'     => config('heratio.base_currency', 'ZAR'),
            'verification_status' => 'verified',
            'trust_level'         => 'trusted',
            'is_active'           => 1,
            'created_by'          => $userId,
            'terms_accepted_at'   => now(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
        return DB::table($this->sellerTable)->where('id', $id)->first();
    }
}
