<?php

/**
 * ManagesCollections - marketplace curated collections: list, look up, create, update, delete, items, public and featured collections, covers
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
 * marketplace curated collections: list, look up, create, update, delete, items, public and featured collections, covers
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesCollections
{
    // =========================================================================
    //  COLLECTIONS
    // =========================================================================

    /**
     * Get collections for a seller.
     */
    public function getCollections(int $sellerId): array
    {
        return DB::table($this->collectionTable)
            ->where('seller_id', $sellerId)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->all();
    }

    /**
     * Get a collection by ID with its items.
     */
    public function getCollection(int $id): ?array
    {
        $collection = DB::table($this->collectionTable)->where('id', $id)->first();
        if (!$collection) {
            return null;
        }

        $items = DB::table($this->collectionItemTable . ' as ci')
            ->join($this->listingTable . ' as l', 'ci.listing_id', '=', 'l.id')
            ->leftJoin($this->sellerTable . ' as s', 'l.seller_id', '=', 's.id')
            ->select(
                'ci.*',
                'l.title', 'l.slug', 'l.price', 'l.currency', 'l.featured_image_path',
                'l.status', 'l.listing_type', 'l.artist_name',
                's.display_name as seller_name', 's.slug as seller_slug'
            )
            ->where('ci.collection_id', $id)
            ->where('l.status', 'active')
            ->orderBy('ci.sort_order', 'ASC')
            ->get()
            ->all();

        return [
            'collection' => $collection,
            'items'      => $items,
        ];
    }

    /**
     * Get a collection by slug.
     */
    public function getCollectionBySlug(string $slug): ?array
    {
        $collection = DB::table($this->collectionTable)->where('slug', $slug)->first();
        if (!$collection) {
            return null;
        }

        return $this->getCollection($collection->id);
    }

    /**
     * Create a new collection.
     */
    public function createCollection(int $sellerId, array $data): array
    {
        if (empty($data['title'])) {
            return ['success' => false, 'error' => 'Collection title is required'];
        }

        $slug = $this->generateCollectionSlug($data['title']);

        $id = DB::table($this->collectionTable)->insertGetId([
            'seller_id'        => $sellerId,
            'title'            => $data['title'],
            'slug'             => $slug,
            'description'      => $data['description'] ?? null,
            'cover_image_path' => $data['cover_image_path'] ?? null,
            'is_public'        => $data['is_public'] ?? 1,
            'is_featured'      => 0,
            'sort_order'       => $data['sort_order'] ?? 0,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return ['success' => true, 'id' => $id, 'slug' => $slug];
    }

    /**
     * Update a collection.
     */
    public function updateCollection(int $id, array $data): array
    {
        $collection = DB::table($this->collectionTable)->where('id', $id)->first();
        if (!$collection) {
            return ['success' => false, 'error' => 'Collection not found'];
        }

        $updateData  = ['updated_at' => now()];
        $allowedFields = ['title', 'description', 'cover_image_path', 'is_public', 'sort_order'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (isset($data['title']) && $data['title'] !== $collection->title) {
            $updateData['slug'] = $this->generateCollectionSlug($data['title']);
        }

        DB::table($this->collectionTable)->where('id', $id)->update($updateData);

        return ['success' => true];
    }

    /**
     * Delete a collection and its items.
     */
    public function deleteCollection(int $id): array
    {
        $collection = DB::table($this->collectionTable)->where('id', $id)->first();
        if (!$collection) {
            return ['success' => false, 'error' => 'Collection not found'];
        }

        DB::table($this->collectionItemTable)->where('collection_id', $id)->delete();
        DB::table($this->collectionTable)->where('id', $id)->delete();

        return ['success' => true];
    }

    /**
     * Add a listing to a collection.
     */
    public function addToCollection(int $collectionId, int $listingId, int $sortOrder = 0, ?string $note = null): array
    {
        $collection = DB::table($this->collectionTable)->where('id', $collectionId)->first();
        if (!$collection) {
            return ['success' => false, 'error' => 'Collection not found'];
        }

        $itemId = DB::table($this->collectionItemTable)->insertGetId([
            'collection_id' => $collectionId,
            'listing_id'    => $listingId,
            'sort_order'    => $sortOrder,
            'curator_note'  => $note,
            'created_at'    => now(),
        ]);

        // Update item count
        $count = DB::table($this->collectionItemTable)->where('collection_id', $collectionId)->count();
        DB::table($this->collectionTable)->where('id', $collectionId)->update([
            'item_count'  => $count,
            'updated_at'  => now(),
        ]);

        return ['success' => true, 'id' => $itemId];
    }

    /**
     * Remove a listing from a collection.
     */
    public function removeFromCollection(int $collectionId, int $listingId): array
    {
        $removed = DB::table($this->collectionItemTable)
            ->where('collection_id', $collectionId)
            ->where('listing_id', $listingId)
            ->delete() > 0;

        if (!$removed) {
            return ['success' => false, 'error' => 'Item not found in collection'];
        }

        // Update item count
        $count = DB::table($this->collectionItemTable)->where('collection_id', $collectionId)->count();
        DB::table($this->collectionTable)->where('id', $collectionId)->update([
            'item_count'  => $count,
            'updated_at'  => now(),
        ]);

        return ['success' => true];
    }

    /**
     * Get public collections with pagination.
     */
    public function getPublicCollections(int $limit = 20, int $offset = 0): array
    {
        $query = DB::table($this->collectionTable)->where('is_public', 1);

        $total = $query->count();
        $items = $query->orderBy('is_featured', 'DESC')
                       ->orderBy('sort_order', 'ASC')
                       ->orderBy('created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Get featured collections.
     */
    public function getFeaturedCollections(int $limit = 6): array
    {
        return DB::table($this->collectionTable)
            ->where('is_public', 1)
            ->where('is_featured', 1)
            ->orderBy('sort_order', 'ASC')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * Generate a unique slug for collections.
     */
    private function generateCollectionSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $slug = preg_replace('/-+/', '-', $slug);

        $baseSlug = $slug;
        $counter  = 1;
        while (DB::table($this->collectionTable)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function getSellerCollections(int $sellerId): \Illuminate\Support\Collection
    {
        // Matches PSIS CollectionRepository::getSellerCollections - sort_order ASC only.
        return DB::table($this->collectionTable)
            ->where('seller_id', $sellerId)
            ->orderBy('sort_order', 'ASC')
            ->get();
    }

    public function getSellerPublicCollections(int $sellerId): \Illuminate\Support\Collection
    {
        return DB::table($this->collectionTable)
            ->where('seller_id', $sellerId)
            ->where('is_public', 1)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();
    }

    // =========================================================================
    //  HERATIO-SPECIFIC HELPERS (Phase X.1.8)
    //
    //  These methods have NO PSIS equivalent. They exist only in Heratio
    //  because Heratio integrates with the GLAM information_object model
    //  (not present in PSIS's AtoM-plugin flavour) and uses Laravel's users
    //  table rather than AtoM's user table.
    // =========================================================================

    /**
     * Upload a cover image for a marketplace collection. Heratio-specific:
     * PSIS inlines cover uploads in the collection controller action instead
     * of delegating to a service helper.
     */
    public function uploadCollectionCover(int $sellerId, $file): ?string
    {
        if (!$file || !method_exists($file, 'isValid') || !$file->isValid()) {
            return null;
        }
        $uploadsBase = rtrim(config('heratio.uploads_path', storage_path('app/uploads')), '/');
        $destDir = $uploadsBase . '/marketplace/collections/' . $sellerId;
        if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            return null;
        }
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'cover_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $file->move($destDir, $filename);
        return '/uploads/r/marketplace/collections/' . $sellerId . '/' . $filename;
    }
}
