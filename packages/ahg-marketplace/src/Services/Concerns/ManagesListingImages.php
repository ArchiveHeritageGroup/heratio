<?php

/**
 * ManagesListingImages - marketplace listing images: list, add, upload, primary image, delete, default image from an archival record and the derivative and PDF thumbnail helpers behind it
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
 * marketplace listing images: list, add, upload, primary image, delete, default image from an archival record and the derivative and PDF thumbnail helpers behind it
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesListingImages
{
    /**
     * Get images for a listing.
     */
    public function getListingImages(int $listingId): array
    {
        return DB::table($this->imageTable)
            ->where('listing_id', $listingId)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    /**
     * Add an image to a listing. First image automatically becomes primary.
     */
    public function addListingImage(int $listingId, array $data): int
    {
        $data['listing_id'] = $listingId;
        $data['created_at'] = now();

        $imageCount = DB::table($this->imageTable)->where('listing_id', $listingId)->count();
        if ($imageCount === 0) {
            $data['is_primary'] = 1;
        }

        return DB::table($this->imageTable)->insertGetId($data);
    }

    /**
     * Set a specific image as the primary image for a listing.
     */
    public function setPrimaryImage(int $listingId, int $imageId): void
    {
        DB::table($this->imageTable)->where('listing_id', $listingId)->update(['is_primary' => 0]);
        DB::table($this->imageTable)->where('id', $imageId)->update(['is_primary' => 1]);

        $image = DB::table($this->imageTable)->where('id', $imageId)->first();
        if ($image) {
            DB::table($this->listingTable)->where('id', $listingId)->update([
                'featured_image_path' => $image->file_path,
                'updated_at'         => now(),
            ]);
        }
    }

    /**
     * Delete a listing image.
     */
    public function deleteListingImage(int $imageId): bool
    {
        return DB::table($this->imageTable)->where('id', $imageId)->delete() > 0;
    }

    /**
     * Return the primary image for a listing.
     *
     * Accepts either an array/Collection of already-fetched images (in which case
     * we scan for `is_primary = 1` without another query) or an int listing_id
     * (in which case we query directly). The controller uses the array form for
     * the listing detail page where images were fetched separately.
     *
     * @param  array|\Illuminate\Support\Collection|int $imagesOrListingId
     * @return object|null
     */
    public function getPrimaryImage($imagesOrListingId): ?object
    {
        if (is_int($imagesOrListingId)) {
            return DB::table($this->imageTable)
                ->where('listing_id', $imagesOrListingId)
                ->orderByDesc('is_primary')
                ->orderBy('sort_order')
                ->first();
        }

        // Array / Collection path
        $first = null;
        foreach ($imagesOrListingId as $img) {
            if (!empty($img->is_primary)) {
                return $img;
            }
            if ($first === null) {
                $first = $img;
            }
        }
        return $first;
    }

    /**
     * Upload and register a listing image. Stores the file under
     * `{heratio.uploads_path}/marketplace/{listing_id}/` and inserts a row into
     * `marketplace_listing_image`. First image uploaded auto-becomes primary.
     *
     * @param  int $listingId
     * @param  \Illuminate\Http\UploadedFile $file
     * @param  string|null $caption
     * @param  int $sortOrder
     * @return array{success:bool, image_id?:int, error?:string}
     */
    public function uploadListingImage(int $listingId, $file, ?string $caption = null, int $sortOrder = 0): array
    {
        if (!$file || !method_exists($file, 'isValid') || !$file->isValid()) {
            return ['success' => false, 'error' => 'Invalid file upload'];
        }

        $uploadsBase = rtrim(config('heratio.uploads_path', storage_path('app/uploads')), '/');
        $destDir = $uploadsBase . '/marketplace/' . $listingId;
        if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            return ['success' => false, 'error' => 'Could not create upload directory'];
        }

        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'listing_' . $listingId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($destDir, $filename);

        // Is this the first image? If so, mark primary.
        $existingCount = DB::table($this->imageTable)->where('listing_id', $listingId)->count();
        $isPrimary = $existingCount === 0 ? 1 : 0;

        $id = $this->addListingImage($listingId, [
            'file_path'   => '/uploads/r/marketplace/' . $listingId . '/' . $filename,
            'file_name'   => $filename,
            'mime_type'   => $file->getClientMimeType(),
            'caption'     => $caption,
            'is_primary'  => $isPrimary,
            'sort_order'  => $sortOrder,
            'created_at'  => now(),
        ]);

        // Cache first primary image path on the listing for faster card rendering.
        if ($isPrimary) {
            DB::table($this->listingTable)
                ->where('id', $listingId)
                ->update(['featured_image_path' => '/uploads/r/marketplace/' . $listingId . '/' . $filename]);
        }

        return ['success' => true, 'image_id' => $id];
    }

    /**
     * If a listing is linked to an IO and has no marketplace_listing_image rows,
     * create a primary image pointing at the IO's reference/master digital object.
     * Also populates featured_image_path on the listing. Idempotent - does nothing
     * if the listing already has at least one image, or no linked IO with a DO.
     *
     * Returns true if a default image was inserted, false otherwise.
     */
    public function defaultListingImageFromIo(int $listingId): bool
    {
        $listing = DB::table($this->listingTable)->where('id', $listingId)->first();
        if (!$listing || empty($listing->information_object_id)) {
            return false;
        }
        $hasImage = DB::table($this->imageTable)->where('listing_id', $listingId)->exists();
        if ($hasImage) {
            return false;
        }

        // Only auto-default with image-mime digital objects. PDFs / audio /
        // video master files would render as broken images on the marketplace.
        $imageOnly = function ($q) {
            $q->where('mime_type', 'like', 'image/%');
        };

        $cardDo = DB::table('digital_object')
            ->where('object_id', $listing->information_object_id)
            ->whereIn('usage_id', [141, 142, 140]) // reference > thumbnail > master
            ->where($imageOnly)
            ->orderByRaw("FIELD(usage_id, 141, 142, 140)")
            ->first(['id', 'name', 'mime_type', 'path']);

        $masterDo = DB::table('digital_object')
            ->where('object_id', $listing->information_object_id)
            ->where('usage_id', 140)
            ->where($imageOnly)
            ->first(['id', 'name', 'mime_type', 'path']);

        // Fallback 1: legacy AtoM derivatives may exist on disk without
        // matching digital_object rows (typical for migrated PDFs whose _141
        // and _142 jpgs were generated outside Heratio). Scan the IO's
        // storage dir, register any image we find as a thumbnail DO.
        if (!$cardDo) {
            $cardDo = $this->registerOrphanImageDerivative((int) $listing->information_object_id);
        }

        // Fallback 2: render PDF page 1 as a fresh JPG.
        if (!$cardDo) {
            $pdfMaster = DB::table('digital_object')
                ->where('object_id', $listing->information_object_id)
                ->where('usage_id', 140)
                ->where('mime_type', 'application/pdf')
                ->first(['id', 'name', 'path']);

            if ($pdfMaster) {
                $cardDo = $this->generatePdfPageOneThumbnail((int) $listing->information_object_id, $pdfMaster);
            }
        }

        if (!$cardDo) {
            return false; // no image, no PDF, nothing to default to - let the seller upload manually
        }

        $primaryDo = $masterDo ?: $cardDo;
        $webBase = $this->doWebBase($cardDo, (int) $listing->information_object_id);
        $primaryWebBase = $this->doWebBase($primaryDo, (int) $listing->information_object_id);

        DB::table($this->imageTable)->insert([
            'listing_id' => $listingId,
            'file_path'  => $primaryWebBase . $primaryDo->name,
            'file_name'  => $primaryDo->name,
            'mime_type'  => $primaryDo->mime_type ?? 'image/jpeg',
            'caption'    => 'Default image (from linked GLAM record)',
            'is_primary' => 1,
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        DB::table($this->listingTable)->where('id', $listingId)->update([
            'featured_image_path' => $webBase . $cardDo->name,
            'updated_at'          => now(),
        ]);

        return true;
    }

    /**
     * Resolve a digital_object's web base URL. Honours the legacy AtoM hashed
     * `path` when set; otherwise falls back to the new gallery convention
     * /uploads/r/<io_id>/.
     */
    private function doWebBase(object $do, int $ioId): string
    {
        if (!empty($do->path)) {
            return rtrim((string) $do->path, '/') . '/';
        }
        return '/uploads/r/' . $ioId . '/';
    }

    /**
     * Resolve the on-disk directory for an IO, honouring both path conventions.
     * Returns null if nothing on disk matches.
     */
    private function ioDiskDir(int $ioId, ?object $referenceDo = null): ?string
    {
        $base = rtrim((string) config('heratio.uploads_path', ''), '/');
        if ($base === '') {
            return null;
        }

        // Legacy AtoM convention: digital_object.path holds /uploads/r/null/HASH/
        if ($referenceDo && !empty($referenceDo->path)) {
            $rel = ltrim((string) $referenceDo->path, '/');
            $rel = preg_replace('#^uploads/r/#', '', $rel);
            $candidate = $base . '/' . rtrim($rel, '/');
            if (is_dir($candidate)) {
                return $candidate;
            }
        }

        // New gallery convention: <uploads_path>/<io_id>/
        $candidate = $base . '/' . $ioId;
        return is_dir($candidate) ? $candidate : null;
    }

    /**
     * If image derivatives exist on disk for an IO but aren't registered as
     * digital_object rows (typical for AtoM-migrated PDFs whose _141/_142 jpgs
     * were generated outside Heratio), register the smallest one as a thumbnail
     * DO and return it.
     */
    private function registerOrphanImageDerivative(int $ioId): ?object
    {
        $sampleDo = DB::table('digital_object')
            ->where('object_id', $ioId)
            ->orderBy('usage_id')
            ->first(['path']);
        $dir = $this->ioDiskDir($ioId, $sampleDo);
        if (!$dir) {
            return null;
        }

        $candidates = [];
        foreach (glob($dir . '/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE) ?: [] as $file) {
            $candidates[] = $file;
        }
        if (empty($candidates)) {
            return null;
        }

        // Prefer files containing _142 (thumbnail), then _141 (reference), then any.
        usort($candidates, function ($a, $b) {
            $rank = function ($n) {
                if (str_contains($n, '_142')) return 0;
                if (str_contains($n, '_141')) return 1;
                return 2;
            };
            return $rank($a) <=> $rank($b);
        });
        $pick = $candidates[0];
        $name = basename($pick);
        $webPath = $sampleDo && !empty($sampleDo->path)
            ? rtrim((string) $sampleDo->path, '/') . '/'
            : ('/uploads/r/' . $ioId . '/');

        $now = now();
        $doObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);
        DB::table('digital_object')->insert([
            'id' => $doObjectId,
            'object_id' => $ioId,
            'usage_id' => 142,
            'mime_type' => 'image/jpeg',
            'name' => $name,
            'path' => $webPath,
            'byte_size' => @filesize($pick) ?: null,
            'checksum' => @md5_file($pick) ?: null,
            'checksum_type' => 'md5',
            'parent_id' => null,
        ]);

        return (object) [
            'id'        => $doObjectId,
            'name'      => $name,
            'mime_type' => 'image/jpeg',
            'path'      => $webPath,
        ];
    }

    /**
     * Render page 1 of a PDF master into a JPG, persist it as a new image
     * digital_object (usage_id=142, thumbnail), and return a row matching the
     * shape used by defaultListingImageFromIo (id, name, mime_type).
     *
     * Requires `pdftoppm` (poppler-utils) on the host. Returns null on failure.
     */
    private function generatePdfPageOneThumbnail(int $ioId, object $pdfMaster): ?object
    {
        if (!is_executable('/usr/bin/pdftoppm')) {
            return null;
        }

        $sourceDir = $this->ioDiskDir($ioId, $pdfMaster);
        if (!$sourceDir) {
            return null;
        }
        $sourcePath = $sourceDir . '/' . $pdfMaster->name;
        if (!is_file($sourcePath)) {
            return null;
        }

        $stem = 'derived_pdfpage1_' . time();
        $outBase = $sourceDir . '/' . $stem;
        $outFile = $outBase . '.jpg';

        // pdftoppm -jpeg -f 1 -l 1 -r 150 INPUT OUTPUT_BASE  (writes OUTPUT_BASE-1.jpg or OUTPUT_BASE.jpg depending on version)
        $cmd = sprintf(
            '/usr/bin/pdftoppm -jpeg -f 1 -l 1 -singlefile -r 150 %s %s 2>&1',
            escapeshellarg($sourcePath),
            escapeshellarg($outBase)
        );
        @exec($cmd, $output, $rc);
        if ($rc !== 0 || !is_file($outFile)) {
            return null;
        }

        // Insert a new digital_object row so the linkage survives future calls.
        // Use the same web path convention as the master (legacy hashed or new).
        $webPath = !empty($pdfMaster->path)
            ? rtrim((string) $pdfMaster->path, '/') . '/'
            : ('/uploads/r/' . $ioId . '/');

        $now = now();
        $doObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);
        $name = basename($outFile);
        DB::table('digital_object')->insert([
            'id' => $doObjectId,
            'object_id' => $ioId,
            'usage_id' => 142, // thumbnail
            'mime_type' => 'image/jpeg',
            'name' => $name,
            'path' => $webPath,
            'byte_size' => @filesize($outFile) ?: null,
            'checksum' => @md5_file($outFile) ?: null,
            'checksum_type' => 'md5',
            'parent_id' => $pdfMaster->id,
        ]);

        return (object) [
            'id'        => $doObjectId,
            'name'      => $name,
            'mime_type' => 'image/jpeg',
            'path'      => $webPath,
        ];
    }
}
