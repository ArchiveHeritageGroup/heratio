<?php

/**
 * DigitalObjectService - Service for Heratio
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

namespace AhgCore\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DigitalObjectService
{
    // Usage term IDs (taxonomy 47)
    const USAGE_MASTER = 140;

    const USAGE_REFERENCE = 141;

    const USAGE_THUMBNAIL = 142;

    // Media type term IDs (taxonomy 46)
    const MEDIA_AUDIO = 135;

    const MEDIA_IMAGE = 136;

    const MEDIA_TEXT = 137;

    const MEDIA_VIDEO = 138;

    const MEDIA_OTHER = 139;

    /**
     * Security deny-list: browser-executable / server-executable extensions
     * that must never be accepted as a digital object. These are served
     * same-origin from /uploads/, so an SVG/HTML/XML carrying <script> would
     * execute stored XSS in a viewer's session, and a .php/.phar is latent
     * RCE. This is a DENY-list (not an allow-list) so legitimate archival
     * formats (pdf, tif, dng, mp4, docx, csv, zip, ...) keep flowing through
     * untouched - only the dangerous handful below are refused. Matched
     * case-insensitively against the CLIENT original extension AND the
     * mime-guessed extension at every upload entry point. Keep in sync with
     * the controller-level guards in DigitalObjectController.
     */
    const DENIED_UPLOAD_EXTENSIONS = [
        'html', 'htm', 'xhtml', 'shtml', 'xml', 'xsl', 'xslt',
        'svg', 'svgz',
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'pht',
        'js', 'mjs',
        'htaccess', 'hta', 'jar',
    ];

    /**
     * Return the offending extension if this upload's client original
     * extension OR its mime-guessed extension is on the security deny-list,
     * otherwise null. Also catches dot-files whose whole basename is the
     * token (e.g. ".htaccess", ".hta") which pathinfo would report with an
     * empty filename. Case-insensitive.
     *
     * @return string|null  the denied extension (lower-case), or null when safe
     */
    public static function deniedUploadExtension(UploadedFile $file): ?string
    {
        $candidates = [];

        // Client-supplied original extension + a pathinfo pass over the
        // original name (covers dot-files where getClientOriginalExtension
        // can come back empty).
        $original = (string) $file->getClientOriginalName();
        $candidates[] = strtolower((string) $file->getClientOriginalExtension());
        $candidates[] = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));

        // Bare dot-file basenames like ".htaccess" -> treat the basename as
        // the token so they can't slip through with an empty extension.
        $candidates[] = strtolower(ltrim(basename($original), '.'));

        // Server-guessed extension from the actual bytes/mime - blocks a
        // renamed poc.svg -> poc.txt whose sniffed type is still image/svg+xml.
        try {
            $candidates[] = strtolower((string) $file->guessExtension());
        } catch (\Throwable $__e) {
            // guessExtension can throw on an unreadable temp file; ignore.
        }

        foreach ($candidates as $ext) {
            if ($ext !== '' && in_array($ext, self::DENIED_UPLOAD_EXTENSIONS, true)) {
                return $ext;
            }
        }

        return null;
    }

    /**
     * Human-facing rejection message for a denied upload extension.
     */
    public static function deniedUploadMessage(string $ext): string
    {
        return 'File type .'.$ext.' is not permitted for security reasons.';
    }

    /**
     * Get all digital objects for an entity, organized by usage type.
     * Returns: ['master' => ..., 'reference' => ..., 'thumbnail' => ..., 'all' => Collection]
     */
    public static function getForObject(int $objectId): array
    {
        $all = DB::table('digital_object')
            ->where('object_id', $objectId)
            ->get();

        // If no direct objects, return empty
        if ($all->isEmpty()) {
            return ['master' => null, 'reference' => null, 'thumbnail' => null, 'all' => collect()];
        }

        // Find master (usage_id = 140)
        $master = $all->firstWhere('usage_id', self::USAGE_MASTER);

        // AtoM stores some uploads with usage_id=142 (thumbnail) instead of 140 (master).
        // Treat the first direct digital object as master when no usage_id=140 exists.
        if (! $master) {
            $master = $all->first();
        }

        // Find derivatives (children of master)
        $thumbnail = null;
        $reference = null;
        if ($master) {
            $derivatives = DB::table('digital_object')
                ->where('parent_id', $master->id)
                ->get();
            $thumbnail = $derivatives->firstWhere('usage_id', self::USAGE_THUMBNAIL);
            $reference = $derivatives->firstWhere('usage_id', self::USAGE_REFERENCE);
            $all = $all->merge($derivatives);
        }

        return [
            'master' => $master,
            'reference' => $reference,
            'thumbnail' => $thumbnail,
            'all' => $all,
        ];
    }

    /**
     * Build the full URL path for a digital object.
     */
    public static function getUrl($digitalObject): string
    {
        if (! $digitalObject) {
            return '';
        }

        return rtrim($digitalObject->path, '/').'/'.$digitalObject->name;
    }

    /**
     * Find a web-optimized PDF derivative for an entity, if one has been
     * generated by `ahg:optimize-pdfs`. This is a usage_id=141 (reference)
     * child whose mime_type is application/pdf - distinct from the generic
     * PNG icon that older code registered as the reference for PDFs.
     *
     * @return object|null  the digital_object row, or null when none exists
     */
    public static function getWebPdfReference(int $objectId)
    {
        if (! $objectId) {
            return null;
        }

        return DB::table('digital_object')
            ->where('object_id', $objectId)
            ->where('usage_id', self::USAGE_REFERENCE)
            ->where('mime_type', 'application/pdf')
            ->orderBy('id')
            ->first();
    }

    /**
     * Web URL of the optimized PDF derivative for an entity, or null.
     * The document viewer prefers this over the (potentially huge) master so
     * big scans load page-1-fast; the master stays available for download.
     */
    public static function getWebPdfUrl(int $objectId): ?string
    {
        $ref = self::getWebPdfReference($objectId);

        return $ref ? self::getUrl($ref) : null;
    }

    /**
     * Resolve the on-disk absolute path for a digital_object row. The web-facing
     * `path` starts with /uploads/r/ (or /uploads/) which is stripped before
     * joining with config('heratio.uploads_path'); several legacy layouts are
     * tried so this works across instances. Returns null when nothing resolves.
     */
    public static function resolveDiskPath($digitalObject): ?string
    {
        if (! $digitalObject || empty($digitalObject->name)) {
            return null;
        }
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        $storage = rtrim((string) config('heratio.storage_path', '/mnt/nas/heratio'), '/');
        $rawPath = ltrim((string) $digitalObject->path, '/');

        // Correct strip: the real on-disk layout is uploads_path/r/<id>/, so strip
        // ONLY a leading 'uploads/' and KEEP the 'r/' shard. (The previous
        // 'uploads/r/' strip dropped the shard and never resolved current uploads
        // - the root cause of #1455's orphaned files.)
        $uploadsOnly = str_starts_with($rawPath, 'uploads/')
            ? substr($rawPath, strlen('uploads/'))
            : $rawPath;

        // Legacy strip (older flat AtoM layouts with no 'r/' shard) - kept as a
        // fallback so previously-resolving callers do not regress.
        $stripped = $rawPath;
        foreach (['uploads/r/', 'uploads/'] as $prefix) {
            if (str_starts_with($stripped, $prefix)) {
                $stripped = substr($stripped, strlen($prefix));
                break;
            }
        }

        $name = (string) $digitalObject->name;
        $objId = $digitalObject->object_id ?? null;
        $candidates = array_values(array_filter([
            $uploads.'/'.$uploadsOnly.$name,                       // correct: uploads_path/r/<id>/name
            $objId ? $uploads.'/r/'.$objId.'/'.$name : null,       // object_id shard fallback
            $uploads.'/'.$stripped.$name,                          // legacy flat (no r/)
            $uploads.'/'.$rawPath.$name,
            $storage.'/'.$rawPath.$name,
            rtrim((string) $digitalObject->path, '/').'/'.$name,
            $uploads.'/'.$name,
        ]));
        foreach ($candidates as $c) {
            if ($c && @is_file($c)) {
                return $c;
            }
        }

        return null;
    }

    /**
     * Get the best display image URL (reference > master for images, thumbnail for listing).
     */
    public static function getDisplayUrl(array $objects): string
    {
        if (! empty($objects['reference'])) {
            return self::getUrl($objects['reference']);
        }
        if (! empty($objects['master'])) {
            return self::getUrl($objects['master']);
        }

        return '';
    }

    /**
     * Get thumbnail URL.
     */
    public static function getThumbnailUrl(array $objects): string
    {
        if (! empty($objects['thumbnail'])) {
            return self::getUrl($objects['thumbnail']);
        }

        return self::getDisplayUrl($objects);
    }

    /**
     * Determine media type string from media_type_id.
     * Uses constants: 135=Audio, 136=Image, 137=Text, 138=Video, 139=Other
     */
    public static function getMediaType($digitalObject): string
    {
        if (! $digitalObject) {
            return 'unknown';
        }

        // A clear audio/, image/ or video/ MIME type wins over the stored id: API v2
        // uploads stored the wrong taxonomy ids (audio as Video, video as Other) and
        // older imports stored audio as Other, which hid the player (10 Nov 2026).
        $top = explode('/', (string) ($digitalObject->mime_type ?? ''))[0];
        if (in_array($top, ['audio', 'image', 'video'], true)) {
            return $top;
        }

        if ($digitalObject->media_type_id) {
            return match ((int) $digitalObject->media_type_id) {
                self::MEDIA_AUDIO => 'audio',   // 135
                self::MEDIA_IMAGE => 'image',   // 136
                self::MEDIA_TEXT => 'text',     // 137
                self::MEDIA_VIDEO => 'video',   // 138
                self::MEDIA_OTHER => 'other',   // 139
                default => 'other',
            };
        }

        // Fallback: detect from mime_type
        $mime = $digitalObject->mime_type ?? '';
        if (str_starts_with($mime, 'audio/')) {
            return 'audio';
        }
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }
        if ($mime === 'application/pdf') {
            return 'text';
        }

        // Fallback: detect from file extension
        $ext = strtolower(pathinfo($digitalObject->name ?? '', PATHINFO_EXTENSION));
        $extMap = [
            'mp3' => 'audio', 'm4a' => 'audio', 'wav' => 'audio', 'ogg' => 'audio', 'flac' => 'audio', 'aac' => 'audio',
            'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image', 'gif' => 'image', 'tif' => 'image', 'tiff' => 'image', 'webp' => 'image',
            'mp4' => 'video', 'webm' => 'video', 'avi' => 'video', 'mov' => 'video', 'mkv' => 'video',
            'pdf' => 'text',
        ];

        return $extMap[$ext] ?? 'other';
    }

    /**
     * Upload a digital object for an information object.
     *
     * Creates master record + reference and thumbnail derivatives.
     * Uses GD for image resizing. Non-image files get generic derivatives.
     *
     * @param  int  $objectId  Information object ID
     * @param  UploadedFile  $file  Uploaded file
     * @return int Master digital object ID
     *
     * @throws \RuntimeException on failure
     */
    public static function upload(int $objectId, UploadedFile $file): int
    {
        // Security choke point (defence in depth): reject browser/server
        // executable file types even when a caller reaches the service
        // directly, bypassing the controller-level validation. Served
        // same-origin from /uploads/, an .svg/.html/.xml with <script> is
        // stored XSS and a .php/.phar is latent RCE, so they never land on
        // disk. Throws so both the single-upload (catches \Exception) and
        // bulkUpload (catches \Throwable) controller paths surface a clear
        // error instead of storing the file.
        $deniedExt = self::deniedUploadExtension($file);
        if ($deniedExt !== null) {
            throw new \RuntimeException(self::deniedUploadMessage($deniedExt));
        }

        $mimeType = $file->getMimeType() ?: $file->getClientMimeType();
        $originalName = $file->getClientOriginalName();
        $mediaTypeId = self::resolveMediaTypeId($mimeType);

        // Create upload directory
        // Write under the canonical 'r/' shard so the on-disk location matches
        // the DB web path ($webPath = '/uploads/r/<id>/') and the nginx /uploads
        // alias + IIIF delegates. Without the 'r/' the files landed in
        // uploads/<id>/ while the DB/viewer expected uploads/r/<id>/ -> 404.
        $uploadDir = config('heratio.uploads_path').'/r/'.$objectId;
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        // Build filenames
        $extension = $file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION);
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $baseName);

        $masterFilename = 'master_'.$safeName.'.'.$extension;

        // Store master file
        $file->move($uploadDir, $masterFilename);
        $masterPath = $uploadDir.'/'.$masterFilename;

        if (! file_exists($masterPath)) {
            throw new \RuntimeException('Failed to store uploaded file.');
        }

        // Capture byte_size + checksum from the PLAINTEXT file before any
        // encrypt-on-write rewrites it. The DB columns reflect the
        // semantic content the operator uploaded, not the on-disk wrapped
        // format - matters for quota / dedup / verification.
        $byteSize = filesize($masterPath);
        $checksum = md5_file($masterPath);

        // Create object table entry for digital object (class table inheritance)
        $now = now()->format('Y-m-d H:i:s');
        $doObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        // Web-relative path for DB storage
        $webPath = '/uploads/r/'.$objectId.'/';

        // Create master digital_object record
        DB::table('digital_object')->insert([
            'id' => $doObjectId,
            'object_id' => $objectId,
            'usage_id' => self::USAGE_MASTER,
            'mime_type' => $mimeType,
            'media_type_id' => $mediaTypeId,
            'name' => $masterFilename,
            'path' => $webPath,
            'byte_size' => $byteSize,
            'checksum' => $checksum,
            'checksum_type' => 'md5',
            'parent_id' => null,
        ]);

        $masterId = $doObjectId;

        // heratio#1745: an identical file already on another record is
        // flagged for review in the duplicate-detection queue.
        self::flagChecksumDuplicates($masterId);

        // heratio#1744: record embedded and technical metadata (duration,
        // resolution, codecs) on every upload, from the plaintext file, before
        // encrypt-on-write below. A failure here never fails the upload.
        try {
            self::extractMetadataForMaster($masterId, $masterPath);
        } catch (\Throwable $e) {
            Log::warning('[DigitalObjectService] metadata extraction on upload failed for DO '.$masterId.': '.$e->getMessage());
        }

        // #125 derivative encryption: when encryption_encrypt_derivatives is
        // on, encrypt the master file in place after the move. Idempotent +
        // no-op when the gate is off so the existing flow stays unchanged
        // for operators who haven't opted in. Encrypt failure is non-fatal -
        // logged and the upload continues with the file at rest as
        // plaintext (the daily bulk-apply will retry).
        try {
            (new \AhgCore\Services\EncryptionService)->encryptFile($masterPath);
        } catch (\Throwable $__e) {
            \Illuminate\Support\Facades\Log::warning('[encryption] master encrypt-on-write failed', [
                'path' => $masterPath, 'error' => $__e->getMessage(),
            ]);
        }

        // Generate derivatives
        $isImage = in_array($mediaTypeId, [self::MEDIA_IMAGE]);

        if ($isImage && extension_loaded('gd')) {
            self::generateImageDerivatives($masterId, $objectId, $masterPath, $safeName, $webPath);
        } elseif ($mimeType === 'application/pdf') {
            // Rasterise page 0 into a real JPEG thumbnail instead of a grey icon.
            self::generatePdfDerivatives($masterId, $objectId, $masterPath, $safeName, $webPath, $uploadDir, $mimeType);
        } elseif (($preview = self::previewSource($masterPath, $mimeType)) !== null) {
            self::generatePdfDerivatives($masterId, $objectId, $preview['path'], $safeName, $webPath, $uploadDir, $mimeType);
            OfficeDisplayCopyService::store($masterId, $preview['path']); // heratio#1627, no-op unless office
            self::removePreviewTmp($preview['tmp']);
        } elseif (! self::queueMediaDerivatives($masterId, $mediaTypeId, $mimeType)) {
            self::generateGenericDerivatives($masterId, $objectId, $mimeType, $safeName, $webPath, $uploadDir);
            // A 3D model: render its picture once the upload has been answered (Blender takes
            // seconds); it replaces the placeholder above, which stays if rendering fails.
            dispatch(fn () => self::render3DThumbnail($masterId, $originalName))->afterResponse();
        }

        return $masterId;
    }

    /**
     * Link an external URL (HTTP/HTTPS/FTP) as a digital object.
     *
     * No file is moved - the row stores the URL in `path` and the rendered name
     * in `name`. Recognised media hosts (Sketchfab/YouTube/Vimeo) are tagged as
     * MEDIA_OTHER so the read-side renders an external-link icon.
     */
    public static function linkExternalUrl(int $objectId, string $url, ?string $displayName = null): int
    {
        $url = trim($url);
        if (! preg_match('#^(https?|ftp)://#i', $url)) {
            throw new \RuntimeException('External URL must start with http://, https:// or ftp://.');
        }

        $name = $displayName ?: (basename(parse_url($url, PHP_URL_PATH) ?: '') ?: $url);
        $mimeType = self::guessMimeFromUrl($url);
        $mediaTypeId = self::resolveMediaTypeId($mimeType);

        $now = now()->format('Y-m-d H:i:s');
        $doObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        DB::table('digital_object')->insert([
            'id' => $doObjectId,
            'object_id' => $objectId,
            'usage_id' => self::USAGE_MASTER,
            'mime_type' => $mimeType,
            'media_type_id' => $mediaTypeId,
            'name' => $name,
            'path' => $url,
            'byte_size' => 0,
            'checksum' => null,
            'checksum_type' => null,
            'parent_id' => null,
        ]);

        return $doObjectId;
    }

    /**
     * Best-effort MIME guess from a URL's extension.
     */
    protected static function guessMimeFromUrl(string $url): string
    {
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'tif', 'tiff' => 'image/tiff',
            'bmp' => 'image/bmp',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
            default => 'application/octet-stream',
        };
    }

    /**
     * Delete a digital object and all its derivatives.
     *
     * Removes files from disk and database records.
     *
     * @param  int  $digitalObjectId  Digital object ID
     * @return bool True on success
     */
    /**
     * Delete a digital object, its derivatives and their rows.
     *
     * heratio#1734: with the trash on (trash_retention_days > 0) the files are
     * moved to the trash and the rows kept for restore; $extraRows names other
     * rows to bring back with it (table => rows).
     */
    public static function delete(int $digitalObjectId, array $extraRows = []): bool
    {
        // heratio#1740: a held record's files and rows stay. Thrown (not false)
        // so the caller can say why; outside the try so it is not swallowed.
        LegalHoldGate::assertDigitalObjectDeletable($digitalObjectId);

        try {
            // Get master and all derivatives
            $objects = DB::table('digital_object')
                ->where('id', $digitalObjectId)
                ->orWhere('parent_id', $digitalObjectId)
                ->get();

            if ($objects->isEmpty()) {
                return false;
            }

            $trashed = false;
            if (DigitalObjectTrash::enabled()) {
                if (DigitalObjectTrash::put($digitalObjectId, $objects, $extraRows) === null) {
                    return false; // a file could not be moved; delete nothing
                }
                $trashed = true;
            } else {
                // heratio#1734: never delete a file the shared catalogue uses.
                foreach ($objects as $obj) {
                    $onDisk = self::resolveDiskPath($obj);
                    if ($onDisk && @is_file($onDisk) && ($why = SharedUploadsGuard::refuse($onDisk))) {
                        Log::warning('[DigitalObjectService] delete of '.$digitalObjectId.' refused: '.$why);

                        return false;
                    }
                }
            }

            foreach ($objects as $obj) {
                // #1455 - resolve the real on-disk path via the shared resolver
                // (uploads_path/r/<id>/<name>) instead of the old inline logic,
                // which dropped the '/r/' shard and doubled 'uploads/' so the file
                // was never found and got orphaned on every delete.
                $onDisk = $trashed ? null : self::resolveDiskPath($obj);
                if ($onDisk && @is_file($onDisk)) {
                    @unlink($onDisk);
                }

                // Delete digital_object record
                DB::table('digital_object')->where('id', $obj->id)->delete();

                // Delete object table entry
                DB::table('object')->where('id', $obj->id)->delete();
            }

            // Clean up the now-empty '/r/<object_id>/' shard directory (only when
            // empty - it can be shared with the record's other digital objects).
            $master = $objects->firstWhere('usage_id', self::USAGE_MASTER) ?: $objects->first();
            if ($master && ! empty($master->object_id)) {
                $uploads = rtrim((string) config('heratio.uploads_path'), '/');
                foreach ([$uploads.'/r/'.$master->object_id, $uploads.'/'.$master->object_id] as $dir) {
                    if (is_dir($dir) && count(scandir($dir)) <= 2) {
                        @rmdir($dir);
                    }
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error('DigitalObjectService::delete failed', [
                'id' => $digitalObjectId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Get extended metadata from digital_object_metadata table.
     *
     * @param  int  $digitalObjectId  Digital object ID
     * @return array Metadata key-value pairs (empty if table missing or no data)
     */
    public static function getMetadata(int $digitalObjectId): array
    {
        try {
            $meta = DB::table('digital_object_metadata')
                ->where('digital_object_id', $digitalObjectId)
                ->first();

            if (! $meta) {
                return [];
            }

            return (array) $meta;
        } catch (\Exception $e) {
            // Table may not exist in some installations
            return [];
        }
    }

    /**
     * Get property values for a digital object.
     *
     * Reads displayAsCompound and digitalObjectAltText from property/property_i18n.
     *
     * @param  int  $objectId  Information object ID
     * @param  string  $culture  Culture code
     * @return array ['displayAsCompound' => bool, 'altText' => string]
     */
    public static function getProperties(int $objectId, string $culture = 'en'): array
    {
        $result = [
            'displayAsCompound' => false,
            'altText' => '',
        ];

        $props = DB::table('property')
            ->where('object_id', $objectId)
            ->whereIn('name', ['displayAsCompound', 'digitalObjectAltText'])
            ->get();

        foreach ($props as $prop) {
            $value = DB::table('property_i18n')
                ->where('id', $prop->id)
                ->where('culture', $culture)
                ->value('value');

            if ($value === null) {
                $value = DB::table('property_i18n')
                    ->where('id', $prop->id)
                    ->orderBy('culture')
                    ->value('value');
            }

            if ($prop->name === 'displayAsCompound') {
                $result['displayAsCompound'] = (bool) $value;
            } elseif ($prop->name === 'digitalObjectAltText') {
                $result['altText'] = $value ?? '';
            }
        }

        return $result;
    }

    /**
     * Get a human-readable media type name from term_i18n (taxonomy 46).
     *
     * @param  int|null  $mediaTypeId  Media type term ID
     * @param  string  $culture  Culture code
     * @return string Media type name or empty string
     */
    public static function getMediaTypeName(?int $mediaTypeId, string $culture = 'en'): string
    {
        if (! $mediaTypeId) {
            return '';
        }

        return DB::table('term_i18n')
            ->where('id', $mediaTypeId)
            ->where('culture', $culture)
            ->value('name') ?? '';
    }

    /**
     * Get a human-readable usage type name from term_i18n.
     *
     * @param  int|null  $usageId  Usage term ID
     * @param  string  $culture  Culture code
     * @return string Usage name or empty string
     */
    public static function getUsageName(?int $usageId, string $culture = 'en'): string
    {
        if (! $usageId) {
            return '';
        }

        return DB::table('term_i18n')
            ->where('id', $usageId)
            ->where('culture', $culture)
            ->value('name') ?? '';
    }

    /**
     * Format byte size for human-readable display.
     *
     * @param  int|null  $bytes  Byte count
     * @return string Formatted size (e.g. "1.5 MB")
     */
    public static function formatFileSize(?int $bytes): string
    {
        if ($bytes === null || $bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2).' '.$units[$i];
    }

    /**
     * Get maximum upload file size from PHP configuration.
     *
     * @return int Maximum upload size in bytes
     */
    public static function getMaxUploadSize(): int
    {
        $uploadMax = self::parseIniSize(ini_get('upload_max_filesize'));
        $postMax = self::parseIniSize(ini_get('post_max_size'));

        return min($uploadMax, $postMax);
    }

    // ---------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------

    /**
     * Resolve media type ID from MIME type.
     *
     * @param  string  $mimeType  MIME type string
     * @return int Media type term ID
     */
    public static function resolveMediaTypeId(string $mimeType): int
    {
        $type = explode('/', $mimeType)[0] ?? '';

        return match ($type) {
            'image' => self::MEDIA_IMAGE,
            'audio' => self::MEDIA_AUDIO,
            'video' => self::MEDIA_VIDEO,
            'text' => self::MEDIA_TEXT,
            // heratio#1746: an MXF (application/mxf) master is video, so its proxy is queued at upload.
            'application' => MediaDerivativeService::avMediaTypeId($mimeType) ?? self::resolveApplicationMediaType($mimeType),
            default => self::MEDIA_OTHER,
        };
    }

    /**
     * Resolve media type for application/* MIME types.
     */
    protected static function resolveApplicationMediaType(string $mimeType): int
    {
        // PDFs and document types are "text" in AtoM taxonomy
        $textTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/rtf',
            'application/vnd.oasis.opendocument.text',
        ];

        if (in_array($mimeType, $textTypes)) {
            return self::MEDIA_TEXT;
        }

        return self::MEDIA_OTHER;
    }

    /**
     * Extract embedded metadata (EXIF / IPTC / XMP / document props) from a
     * master DO via ExifTool and write it to the DAM metadata tables:
     * preservation_checksum, digital_object_metadata, media_metadata,
     * and dam_iptc_metadata (when IPTC-rich).
     *
     * Requires the `exiftool` binary on PATH. If absent, logs and returns
     * so the caller's pipeline can continue.
     *
     * Idempotent: upserts by digital_object_id / object_id where a
     * uniqueness constraint exists; inserts a fresh preservation_checksum
     * row each time (append-only, as fixity verifications accrete).
     */
    public static function extractMetadataForMaster(int $masterId, ?string $filePath = null): void
    {
        $master = DB::table('digital_object')->where('id', $masterId)->first();
        if (! $master || ! $master->object_id) {
            return;
        }

        // heratio#1744: resolveDiskPath() keeps the r/ shard; the old
        // uploads_path/<object_id>/<name> guess never found current uploads.
        $filePath = $filePath ?? self::resolveDiskPath($master);
        if (! $filePath || ! is_file($filePath)) {
            return;
        }

        // Always record a checksum row when one is present on digital_object.
        if (! empty($master->checksum) && ! empty($master->checksum_type)) {
            $existing = DB::table('preservation_checksum')
                ->where('digital_object_id', $masterId)
                ->where('algorithm', $master->checksum_type)
                ->where('checksum_value', $master->checksum)
                ->exists();
            if (! $existing) {
                DB::table('preservation_checksum')->insert([
                    'digital_object_id' => $masterId,
                    'algorithm' => $master->checksum_type,
                    'checksum_value' => $master->checksum,
                    'file_size' => $master->byte_size,
                    'generated_at' => now(),
                    'verification_status' => 'generated',
                    'created_at' => now(),
                ]);
            }
        }

        // ExifTool extraction - optional; if not installed, skip without failing.
        $binary = trim((string) @shell_exec('command -v exiftool 2>/dev/null'));
        $grouped = [];
        $flat = [];
        if ($binary === '') {
            Log::info('[DigitalObjectService] exiftool not found; embedded metadata skipped for DO '.$masterId);
        } else {
            // #1106: capture the COMPLETE metadata set grouped by ExifTool family
            //   -G1  group names (EXIF:, IPTC:, XMP:, ICC_Profile:, GPS:, MakerNotes:, …)
            //   -a   keep duplicate tags
            //   -u   include unknown tags
            // The grouped JSON is stored verbatim in raw_metadata so the full set is
            // available for display; a flattened (Tag => value) view drives the
            // curated typed columns below so bare-key picks still resolve.
            $cmd = $binary.' -j -G1 -a -u -api largefilesupport=1 '.escapeshellarg($filePath).' 2>/dev/null';
            $decoded = json_decode((string) @shell_exec($cmd), true);
            if (is_array($decoded) && ! empty($decoded[0])) {
                $grouped = $decoded[0];
                $flat = self::flattenGroupedMeta($grouped);
            }
        }

        // heratio#1744: audio and video get their technical fields from ffprobe,
        // which reads every container; ExifTool misses or mislabels many.
        $flat = array_merge($flat, self::ffprobeFields($filePath, (string) ($master->mime_type ?? '')));
        if ($flat === []) {
            return;
        }

        self::writeDigitalObjectMetadata($masterId, $flat, $master, $grouped ?: null);
        self::writeMediaMetadata($masterId, (int) $master->object_id, $flat, $master);
        self::writeDamIptcMetadata((int) $master->object_id, $flat);
    }

    /**
     * Flag records that already hold a master file with the same checksum
     * as this one (heratio#1745), as pending pairs in the duplicate-detection
     * queue (/admin/dedupe). Upload is never blocked: the archivist decides.
     * Compares like with like (md5 with md5, sha256 with sha256), since the
     * upload paths hash differently. ponytail: a cross-algorithm match needs a
     * second hash at upload; add one if mixed-path duplicates turn up.
     * Respects the 'checksum' rule's is_enabled flag. Never throws.
     *
     * @return int pairs newly flagged
     */
    public static function flagChecksumDuplicates(int $masterId): int
    {
        try {
            if (! Schema::hasTable('ahg_duplicate_detection')) {
                return 0;
            }
            if (Schema::hasTable('ahg_duplicate_rule')) {
                $rule = DB::table('ahg_duplicate_rule')->where('rule_type', 'checksum')->orderByDesc('priority')->first();
                if ($rule && ! (int) $rule->is_enabled) {
                    return 0;
                }
            }
            $do = DB::table('digital_object')->where('id', $masterId)->first(['id', 'object_id', 'name', 'checksum', 'checksum_type']);
            if (! $do || empty($do->checksum) || empty($do->object_id)) {
                return 0;
            }
            $others = DB::table('digital_object')
                ->where('checksum', $do->checksum)
                ->where('checksum_type', $do->checksum_type)
                ->where('usage_id', self::USAGE_MASTER)
                ->where('object_id', '!=', $do->object_id)
                ->limit(50)
                ->get(['id', 'object_id', 'name']);
            $n = 0;
            foreach ($others as $o) {
                $a = min((int) $o->object_id, (int) $do->object_id);
                $b = max((int) $o->object_id, (int) $do->object_id);
                $n += DB::table('ahg_duplicate_detection')->insertOrIgnore([
                    'record_a_id' => $a,
                    'record_b_id' => $b,
                    'similarity_score' => 1.0,
                    'detection_method' => 'checksum',
                    'detection_details' => json_encode([
                        'checksum' => $do->checksum, 'algorithm' => $do->checksum_type,
                        'files' => [['digital_object_id' => (int) $o->id, 'name' => $o->name], ['digital_object_id' => (int) $do->id, 'name' => $do->name]],
                    ], JSON_UNESCAPED_SLASHES),
                    'status' => 'pending',
                    'auto_detected' => 1,
                    'detected_at' => now(),
                    'created_at' => now(),
                ]);
            }

            return $n;
        } catch (\Throwable $e) {
            Log::info('[DigitalObjectService] checksum duplicate check skipped for DO '.$masterId.': '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Technical fields from ffprobe for an audio or video file, under the tag
     * names the writers below pick from. Empty for other files, or when the
     * metadata-extraction package or ffprobe is missing.
     *
     * @return array<string,mixed>
     */
    protected static function ffprobeFields(string $filePath, string $mime): array
    {
        if (! preg_match('#^(audio|video)/#', $mime) || ! class_exists(\AhgMetadataExtraction\Services\MetadataExtractionService::class)) {
            return [];
        }
        try {
            $v = app(\AhgMetadataExtraction\Services\MetadataExtractionService::class)->extractVideoInfo($filePath);
        } catch (\Throwable $e) {
            Log::info('[DigitalObjectService] ffprobe failed: '.$e->getMessage());

            return [];
        }
        $map = [
            'duration' => 'Duration', 'bitrate' => 'AvgBitrate', 'video_codec' => 'VideoCodec',
            'width' => 'VideoFrameWidth', 'height' => 'VideoFrameHeight', 'frame_rate' => 'VideoFrameRate',
            'audio_codec' => 'AudioCodec', 'audio_sample_rate' => 'AudioSampleRate', 'audio_channels' => 'AudioChannels',
        ];
        $out = [];
        foreach ($map as $from => $to) {
            if (isset($v[$from]) && $v[$from] !== '') {
                $out[$to] = $v[$from];
            }
        }

        return $out;
    }

    /**
     * Flatten a `-G1` grouped ExifTool result so both the full "Group:Tag" keys
     * and the bare "Tag" names resolve. Bare tags take the first occurrence
     * (SourceFile and the group system keys are skipped).
     */
    protected static function flattenGroupedMeta(array $grouped): array
    {
        $flat = [];
        foreach ($grouped as $key => $value) {
            $flat[$key] = $value;
            $pos = strpos((string) $key, ':');
            if ($pos !== false) {
                $tag = substr((string) $key, $pos + 1);
                if ($tag !== '' && ! array_key_exists($tag, $flat)) {
                    $flat[$tag] = $value;
                }
            }
        }

        return $flat;
    }

    /**
     * Write the per-DO descriptive + technical metadata row.
     */
    protected static function writeDigitalObjectMetadata(int $doId, array $meta, $master, ?array $rawGrouped = null): void
    {
        $fileType = self::classifyByMime((string) ($master->mime_type ?? 'application/octet-stream'));

        $row = [
            'digital_object_id' => $doId,
            'file_type' => $fileType,
            // Full grouped ExifTool set when available (#1106); falls back to the
            // flattened view for callers that don't supply the grouped result.
            'raw_metadata' => json_encode($rawGrouped ?? $meta, JSON_UNESCAPED_SLASHES),
            'title' => self::pick($meta, ['Title', 'IPTC:ObjectName', 'XMP:Title']),
            'creator' => self::pick($meta, ['Creator', 'By-line', 'Artist', 'Author', 'XMP:Creator']),
            'description' => self::pick($meta, ['ImageDescription', 'Description', 'Caption-Abstract', 'XMP:Description']),
            'keywords' => self::pickKeywords($meta),
            'copyright' => self::pick($meta, ['Copyright', 'CopyrightNotice', 'Rights', 'XMP:Rights']),
            'date_created' => self::pick($meta, ['DateTimeOriginal', 'CreateDate', 'DateCreated', 'XMP:CreateDate']),
            'image_width' => self::pickInt($meta, ['ImageWidth', 'ExifImageWidth', 'PNG:ImageWidth']),
            'image_height' => self::pickInt($meta, ['ImageHeight', 'ExifImageHeight', 'PNG:ImageHeight']),
            'camera_make' => self::pick($meta, ['Make']),
            'camera_model' => self::pick($meta, ['Model']),
            'gps_latitude' => self::pickFloat($meta, ['GPSLatitude']),
            'gps_longitude' => self::pickFloat($meta, ['GPSLongitude']),
            'gps_altitude' => self::pickFloat($meta, ['GPSAltitude']),
            'page_count' => self::pickInt($meta, ['PageCount', 'PDF:PageCount', 'Pages']),
            'word_count' => self::pickInt($meta, ['Words', 'WordCount']),
            'author' => self::pick($meta, ['Author']),
            'application' => self::pick($meta, ['Software', 'CreatorTool', 'Producer']),
            'duration' => self::pickFloat($meta, ['Duration', 'MediaDuration']),
            'duration_formatted' => self::pick($meta, ['Duration#']),
            'video_codec' => self::pick($meta, ['VideoCodec', 'CompressorID', 'VideoCompressionType']),
            'audio_codec' => self::pick($meta, ['AudioCodec', 'AudioFormat']),
            'resolution' => self::buildResolution($meta),
            'frame_rate' => self::pickFloat($meta, ['VideoFrameRate', 'FrameRate']),
            'bitrate' => self::pickInt($meta, ['AvgBitrate', 'Bitrate']),
            'sample_rate' => self::pickInt($meta, ['AudioSampleRate', 'SampleRate']),
            'channels' => self::pickInt($meta, ['AudioChannels', 'Channels']),
            'artist' => self::pick($meta, ['Artist']),
            'album' => self::pick($meta, ['Album']),
            'track_number' => self::pickInt($meta, ['Track', 'TrackNumber']),
            'genre' => self::pick($meta, ['Genre']),
            'year' => self::pick($meta, ['Year']),
            'extraction_date' => now(),
            'extraction_method' => 'exiftool',
        ];
        $row = array_filter($row, fn ($v) => $v !== null);

        $existing = DB::table('digital_object_metadata')->where('digital_object_id', $doId)->exists();
        if ($existing) {
            $row['updated_at'] = now();
            DB::table('digital_object_metadata')->where('digital_object_id', $doId)->update($row);
        } else {
            $row['created_at'] = now();
            DB::table('digital_object_metadata')->insert($row);
        }
    }

    /**
     * Write the A/V-leaning technical metadata row.
     */
    protected static function writeMediaMetadata(int $doId, int $ioId, array $meta, $master): void
    {
        $mime = (string) ($master->mime_type ?? 'application/octet-stream');
        $mediaClass = explode('/', $mime)[0] ?: 'other';
        $format = self::pick($meta, ['FileType']) ?: strtoupper(pathinfo($master->name, PATHINFO_EXTENSION));

        $row = [
            'digital_object_id' => $doId,
            'object_id' => $ioId,
            'media_type' => $mediaClass,
            'format' => $format,
            'file_size' => $master->byte_size,
            'duration' => self::pickFloat($meta, ['Duration', 'MediaDuration']),
            'bitrate' => self::pickInt($meta, ['AvgBitrate', 'Bitrate']),
            'audio_codec' => self::pick($meta, ['AudioCodec', 'AudioFormat']),
            'audio_sample_rate' => self::pickInt($meta, ['AudioSampleRate', 'SampleRate']),
            'audio_channels' => self::pickInt($meta, ['AudioChannels', 'Channels']),
            'audio_bits_per_sample' => self::pickInt($meta, ['AudioBitsPerSample', 'BitsPerSample']),
            'video_codec' => self::pick($meta, ['VideoCodec', 'CompressorID']),
            'video_width' => self::pickInt($meta, ['ImageWidth', 'VideoFrameWidth']),
            'video_height' => self::pickInt($meta, ['ImageHeight', 'VideoFrameHeight']),
            'video_frame_rate' => self::pickFloat($meta, ['VideoFrameRate', 'FrameRate']),
            'title' => self::pick($meta, ['Title', 'IPTC:ObjectName']),
            'artist' => self::pick($meta, ['Artist', 'Creator', 'By-line']),
            'album' => self::pick($meta, ['Album']),
            'genre' => self::pick($meta, ['Genre']),
            'year' => self::pick($meta, ['Year']),
            'copyright' => self::pick($meta, ['Copyright', 'CopyrightNotice']),
            'make' => self::pick($meta, ['Make']),
            'model' => self::pick($meta, ['Model']),
            'software' => self::pick($meta, ['Software', 'CreatorTool']),
            'gps_coordinates' => self::buildGpsCoordinates($meta),
            'raw_metadata' => json_encode($meta, JSON_UNESCAPED_SLASHES),
            'extracted_at' => now(),
        ];
        $row = array_filter($row, fn ($v) => $v !== null);

        $existing = DB::table('media_metadata')->where('digital_object_id', $doId)->exists();
        if ($existing) {
            DB::table('media_metadata')->where('digital_object_id', $doId)->update($row);
        } else {
            DB::table('media_metadata')->insert($row);
        }
    }

    /**
     * Write the IPTC-rich per-IO row. Keyed on object_id (unique) - one row
     * per information_object, populated on the first DO. Subsequent DOs on
     * the same IO don't overwrite unless they carry fresh IPTC values.
     */
    protected static function writeDamIptcMetadata(int $ioId, array $meta): void
    {
        // Only write when there's IPTC-y content to store.
        $creator = self::pick($meta, ['By-line', 'Creator', 'Artist', 'XMP:Creator']);
        $headline = self::pick($meta, ['Headline', 'IPTC:Headline']);
        $caption = self::pick($meta, ['Caption-Abstract', 'Description', 'IPTC:Caption-Abstract']);
        $keywords = self::pickKeywords($meta);
        $copyright = self::pick($meta, ['CopyrightNotice', 'Copyright', 'Rights']);

        if (! $creator && ! $headline && ! $caption && ! $keywords && ! $copyright) {
            return;
        }

        $row = [
            'object_id' => $ioId,
            'creator' => $creator,
            'headline' => $headline,
            'caption' => $caption,
            'keywords' => $keywords,
            'copyright_notice' => $copyright,
            'credit_line' => self::pick($meta, ['Credit', 'CreditLine']),
            'source' => self::pick($meta, ['Source']),
            'date_created' => self::normalizeDate(self::pick($meta, ['DateTimeOriginal', 'DateCreated', 'CreateDate'])),
            'city' => self::pick($meta, ['City']),
            'state_province' => self::pick($meta, ['Province-State', 'State']),
            'country' => self::pick($meta, ['Country-PrimaryLocationName', 'Country']),
            'country_code' => self::pick($meta, ['Country-PrimaryLocationCode']),
            'sublocation' => self::pick($meta, ['Sub-location', 'Location']),
            'title' => self::pick($meta, ['ObjectName', 'Title']),
            'instructions' => self::pick($meta, ['SpecialInstructions', 'Instructions']),
            'iptc_subject_code' => self::pick($meta, ['SubjectReference', 'SubjectCode']),
            'intellectual_genre' => self::pick($meta, ['IntellectualGenre']),
            'image_width' => self::pickInt($meta, ['ImageWidth', 'ExifImageWidth']),
            'image_height' => self::pickInt($meta, ['ImageHeight', 'ExifImageHeight']),
            'resolution_x' => self::pickInt($meta, ['XResolution']),
            'resolution_y' => self::pickInt($meta, ['YResolution']),
            'resolution_unit' => self::pick($meta, ['ResolutionUnit']),
            'color_space' => self::pick($meta, ['ColorSpace']),
            'bit_depth' => self::pickInt($meta, ['BitsPerSample', 'ColorComponents']),
            'orientation' => self::pick($meta, ['Orientation']),
            'camera_make' => self::pick($meta, ['Make']),
            'camera_model' => self::pick($meta, ['Model']),
            'lens' => self::pick($meta, ['LensModel', 'Lens']),
            'focal_length' => self::pick($meta, ['FocalLength']),
            'aperture' => self::pick($meta, ['FNumber', 'ApertureValue']),
            'shutter_speed' => self::pick($meta, ['ShutterSpeed', 'ExposureTime']),
            'iso_speed' => self::pickInt($meta, ['ISO', 'ISOSpeedRatings']),
            'flash_used' => self::pickFlash($meta),
            'gps_latitude' => self::pickFloat($meta, ['GPSLatitude']),
            'gps_longitude' => self::pickFloat($meta, ['GPSLongitude']),
            'gps_altitude' => self::pickFloat($meta, ['GPSAltitude']),
        ];
        $row = array_filter($row, fn ($v) => $v !== null);

        $existing = DB::table('dam_iptc_metadata')->where('object_id', $ioId)->exists();
        if ($existing) {
            $row['updated_at'] = now();
            DB::table('dam_iptc_metadata')->where('object_id', $ioId)->update($row);
        } else {
            $row['created_at'] = now();
            DB::table('dam_iptc_metadata')->insert($row);
        }
    }

    // --- extraction helpers ---

    protected static function pick(array $meta, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $meta) && $meta[$k] !== null && $meta[$k] !== '') {
                $v = is_array($meta[$k]) ? implode(', ', $meta[$k]) : (string) $meta[$k];

                return mb_substr($v, 0, 500);
            }
        }

        return null;
    }

    protected static function pickInt(array $meta, array $keys): ?int
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $meta) && is_numeric($meta[$k])) {
                return (int) $meta[$k];
            }
        }

        return null;
    }

    protected static function pickFloat(array $meta, array $keys): ?float
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $meta) && is_numeric($meta[$k])) {
                return (float) $meta[$k];
            }
        }

        return null;
    }

    protected static function pickKeywords(array $meta): ?string
    {
        foreach (['Keywords', 'Subject', 'XMP:Subject'] as $k) {
            if (! empty($meta[$k])) {
                return is_array($meta[$k]) ? implode('; ', $meta[$k]) : (string) $meta[$k];
            }
        }

        return null;
    }

    protected static function pickFlash(array $meta): ?int
    {
        if (! array_key_exists('Flash', $meta)) {
            return null;
        }
        $v = $meta['Flash'];
        if (is_numeric($v)) {
            return ((int) $v & 1) ? 1 : 0;
        }

        return stripos((string) $v, 'fired') !== false ? 1 : 0;
    }

    protected static function buildResolution(array $meta): ?string
    {
        $w = self::pickInt($meta, ['ImageWidth', 'VideoFrameWidth']);
        $h = self::pickInt($meta, ['ImageHeight', 'VideoFrameHeight']);

        return ($w && $h) ? "{$w}x{$h}" : null;
    }

    protected static function buildGpsCoordinates(array $meta): ?string
    {
        $lat = self::pickFloat($meta, ['GPSLatitude']);
        $lon = self::pickFloat($meta, ['GPSLongitude']);

        return ($lat !== null && $lon !== null) ? sprintf('%.6f,%.6f', $lat, $lon) : null;
    }

    protected static function normalizeDate(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }
        // ExifTool emits "2026:04:24 07:27:42" - convert to ISO date.
        if (preg_match('/^(\d{4}):(\d{2}):(\d{2})/', $raw, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        $ts = strtotime($raw);

        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected static function classifyByMime(string $mime): string
    {
        $class = explode('/', $mime)[0] ?: 'other';

        return match ($class) {
            'image' => 'image',
            'audio' => 'audio',
            'video' => 'video',
            'text' => 'document',
            'application' => in_array($mime, ['application/pdf', 'application/msword'], true) ? 'document' : 'other',
            default => 'other',
        };
    }

    /**
     * Public entry point for generating derivatives from a master DO that
     * already exists on disk + in the DB. Used by the scanner pipeline and
     * any other non-HTTP-upload ingest path (e.g. data-migration).
     *
     * @param  int  $masterId  digital_object.id of the master
     * @param  bool|null  $makeReference  null = honour session flag upstream
     */
    /**
     * After a master is replaced (a new version, a check-in, a restore): make
     * its reference copy and thumbnail from the new file, and queue a clean
     * regenerate (RegenerateMediaJob) for audio and video. Before this, a replace kept the old
     * pictures. The derivative files keep their names, so they are written
     * over in place; older duplicate derivative rows are removed, never their
     * files. Never touches a file another system's catalogue uses.
     */
    public static function refreshDerivatives(int $masterId): void
    {
        $master = DB::table('digital_object')->where('id', $masterId)->first();
        $path = $master ? self::resolveDiskPath($master) : null;
        if (! $master || ! $path || SharedUploadsGuard::refuse($path)) {
            return;
        }
        $mediaTypeId = $master->media_type_id ?: self::resolveMediaTypeId((string) $master->mime_type);
        try {
            if ((int) $mediaTypeId === self::MEDIA_IMAGE) {
                $before = DB::table('digital_object')->where('parent_id', $masterId)->max('id') ?? 0;
                self::generateDerivativesForMaster($masterId);
                // Keep the newest row per kind (reference, thumbnail) when new ones were made.
                foreach ([self::USAGE_REFERENCE, self::USAGE_THUMBNAIL] as $usage) {
                    $rows = DB::table('digital_object')->where('parent_id', $masterId)->where('usage_id', $usage)->orderByDesc('id')->pluck('id');
                    if ($rows->count() > 1 && $rows->first() > $before) {
                        $old = $rows->slice(1)->all();
                        DB::table('digital_object')->whereIn('id', $old)->delete();
                        DB::table('object')->whereIn('id', $old)->delete();
                    }
                }
                // heratio#1834: record which master version the new copies came from.
                if (class_exists(\AhgMediaProcessing\Services\DerivativeLineageService::class)) {
                    \AhgMediaProcessing\Services\DerivativeLineageService::recordCurrentDerivatives($masterId);
                }
            } elseif (MediaProtection::isAudioVideo($master)) {
                // Clean copies from the new file: old HLS and keys removed, no duplicate rows.
                \AhgCore\Jobs\RegenerateMediaJob::dispatch($masterId);
            } elseif (self::isOfficeDocument((string) $master->name, (string) $master->mime_type)) {
                // heratio#1627: a new PDF display copy and page pictures, written over the old ones.
                \AhgCore\Jobs\GenerateOfficePdfJob::dispatch($masterId, true);
            } else {
                self::queueMediaDerivatives($masterId, $mediaTypeId ? (int) $mediaTypeId : null, $master->mime_type);
            }
        } catch (\Throwable $e) {
            Log::warning('[DigitalObjectService] derivatives not refreshed for '.$masterId.': '.$e->getMessage());
        }
    }

    /**
     * Audio and video masters get their playable copy (MP4 H.264 480p / MP3, plus
     * a poster or waveform) from MediaDerivativeService through a queued ffmpeg
     * job, never a placeholder icon - an icon filed as the reference copy is what
     * the player would then try to play. Every way in calls this: the record
     * page upload, FTP, PDF tools, ingest (and so SharePoint capture), and the
     * nightly ahg:media-derivatives --missing sweep catches anything left over.
     *
     * @return bool true when the master is audio/video and the job was queued
     */
    public static function queueMediaDerivatives(int $masterId, ?int $mediaTypeId, ?string $mimeType = null): bool
    {
        $type = $mediaTypeId ?: ($mimeType ? self::resolveMediaTypeId($mimeType) : null);
        if (! in_array($type, [self::MEDIA_AUDIO, self::MEDIA_VIDEO], true)) {
            return false;
        }
        \AhgCore\Jobs\GenerateMediaDerivativesJob::dispatch($masterId);

        return true;
    }

    public static function generateDerivativesForMaster(int $masterId, ?bool $makeReference = true, ?bool $makeThumbnail = true): void
    {
        $master = DB::table('digital_object')->where('id', $masterId)->first();
        if (! $master || ! $master->object_id) {
            return;
        }

        // Files live under the 'r/' shard (uploads_path/r/<object_id>/), matching
        // upload()/generateImageDerivatives. Without it is_file() always missed
        // and this no-op'd, so masters created outside upload() (e.g. the
        // multiFileUpload import) never got derivatives.
        $uploadDir = config('heratio.uploads_path').'/r/'.$master->object_id;
        $masterPath = $uploadDir.'/'.$master->name;
        if (! is_file($masterPath)) {
            return;
        }

        $mimeType = $master->mime_type ?: 'application/octet-stream';
        $mediaTypeId = $master->media_type_id ?: self::resolveMediaTypeId($mimeType);

        $safeName = pathinfo($master->name, PATHINFO_FILENAME);
        if (str_starts_with($safeName, 'master_')) {
            $safeName = substr($safeName, 7);
        }
        $webPath = $master->path ?: ('/uploads/r/'.$master->object_id.'/');

        $isImage = in_array($mediaTypeId, [self::MEDIA_IMAGE]);

        if ($isImage && ($makeReference || $makeThumbnail)) {
            $imageInfo = @getimagesize($masterPath);
            $extLow = strtolower(pathinfo($master->name, PATHINFO_EXTENSION));
            $isTiff = in_array($extLow, ['tif', 'tiff'], true)
                || (is_array($imageInfo) && in_array((int) ($imageInfo[2] ?? 0), [IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM], true));
            $srcImage = (! $isTiff && extension_loaded('gd') && is_array($imageInfo))
                ? self::createGdImage($masterPath, $imageInfo[2])
                : false;

            if (! $srcImage) {
                // TIFF (GD can't read it) or any GD-undecodable image: derive the
                // JPEG reference/thumbnail via ImageMagick instead (no-op without
                // convert), so a TIFF still renders. heratio TIFF-render fix.
                if ($makeReference) {
                    self::createImagickDerivative($masterPath, 480, $uploadDir.'/reference_'.$safeName.'.jpg', 'reference_'.$safeName.'.jpg', $masterId, (int) $master->object_id, $webPath, self::USAGE_REFERENCE);
                }
                if ($makeThumbnail) {
                    self::createImagickDerivative($masterPath, 100, $uploadDir.'/thumbnail_'.$safeName.'.jpg', 'thumbnail_'.$safeName.'.jpg', $masterId, (int) $master->object_id, $webPath, self::USAGE_THUMBNAIL);
                }

                return;
            }
            $srcWidth = imagesx($srcImage);
            $srcHeight = imagesy($srcImage);

            if ($makeReference) {
                self::createDerivative(
                    $srcImage, $srcWidth, $srcHeight, 480,
                    $uploadDir.'/reference_'.$safeName.'.jpg',
                    'reference_'.$safeName.'.jpg',
                    $masterId, $master->object_id, $webPath,
                    self::USAGE_REFERENCE
                );
            }
            if ($makeThumbnail) {
                self::createDerivative(
                    $srcImage, $srcWidth, $srcHeight, 100,
                    $uploadDir.'/thumbnail_'.$safeName.'.jpg',
                    'thumbnail_'.$safeName.'.jpg',
                    $masterId, $master->object_id, $webPath,
                    self::USAGE_THUMBNAIL
                );
            }
            imagedestroy($srcImage);
        } elseif ($mimeType === 'application/pdf') {
            self::generatePdfDerivatives($masterId, (int) $master->object_id, $masterPath, $safeName, $webPath, $uploadDir, $mimeType);
        } elseif (($preview = self::previewSource($masterPath, $mimeType)) !== null) {
            self::generatePdfDerivatives($masterId, (int) $master->object_id, $preview['path'], $safeName, $webPath, $uploadDir, $mimeType);
            OfficeDisplayCopyService::store($masterId, $preview['path']); // heratio#1627, no-op unless office
            self::removePreviewTmp($preview['tmp']);
        } elseif (self::render3DThumbnail($masterId, (string) $master->name)) {
            // a 3D model gets a rendered picture, not the grey FILE placeholder
        } elseif (! self::queueMediaDerivatives($masterId, $mediaTypeId, $mimeType)) {
            self::generateGenericDerivatives($masterId, $master->object_id, $mimeType, $safeName, $webPath, $uploadDir);
        }
    }

    /** Render a 3D model's thumbnail and reference copy with Blender; false when not a 3D model or it fails. */
    protected static function render3DThumbnail(int $masterId, string $name): bool
    {
        $cls = \Ahg3dModel\Services\ThreeDThumbnailService::class;
        if (! class_exists($cls)) {
            return false;
        }
        $svc = app($cls);

        return $svc->is3DModel($name) && $svc->createDerivatives($masterId);
    }

    /**
     * True for the grey placeholder derivatives generateGenericDerivatives() writes for
     * files that are not pictures (thumbnail_<name>_file.png and the like).
     */
    public static function isGenericPlaceholder(?string $name): bool
    {
        return (bool) preg_match('/^(thumbnail|reference)_.+_(pdf|audio|video|doc|xls|ppt|txt|file)\.png$/', (string) $name);
    }

    /**
     * Generate image reference and thumbnail derivatives using GD.
     */
    protected static function generateImageDerivatives(
        int $masterId,
        int $objectId,
        string $masterPath,
        string $safeName,
        string $webPath
    ): void {
        // Write under the canonical 'r/' shard so the on-disk location matches
        // the DB web path ($webPath = '/uploads/r/<id>/') and the nginx /uploads
        // alias + IIIF delegates. Without the 'r/' the files landed in
        // uploads/<id>/ while the DB/viewer expected uploads/r/<id>/ -> 404.
        $uploadDir = config('heratio.uploads_path').'/r/'.$objectId;

        // Load source image. GD (and getimagesize) CANNOT read TIFF, so a TIFF
        // master would otherwise get NO browser-viewable derivative and render
        // blank wherever a Cantaloupe image server is absent. Detect TIFF (or any
        // format GD can't decode) and fall back to ImageMagick `convert` for the
        // reference + thumbnail JPEGs. (Heratio TIFF-render fix.)
        $imageInfo = @getimagesize($masterPath);
        $ext = strtolower(pathinfo($masterPath, PATHINFO_EXTENSION));
        $isTiff = in_array($ext, ['tif', 'tiff'], true)
            || (is_array($imageInfo) && in_array((int) ($imageInfo[2] ?? 0), [IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM], true));

        $srcImage = (! $isTiff && is_array($imageInfo)) ? self::createGdImage($masterPath, $imageInfo[2]) : false;

        if (! $srcImage) {
            // TIFF, or a format GD cannot decode: derive via ImageMagick instead.
            // No-op (logged) when convert is unavailable - never fatal.
            self::createImagickDerivative($masterPath, 480, $uploadDir.'/reference_'.$safeName.'.jpg', 'reference_'.$safeName.'.jpg', $masterId, $objectId, $webPath, self::USAGE_REFERENCE);
            self::createImagickDerivative($masterPath, 100, $uploadDir.'/thumbnail_'.$safeName.'.jpg', 'thumbnail_'.$safeName.'.jpg', $masterId, $objectId, $webPath, self::USAGE_THUMBNAIL);

            return;
        }

        $srcWidth = imagesx($srcImage);
        $srcHeight = imagesy($srcImage);

        // Generate reference image (max 480px)
        self::createDerivative(
            $srcImage, $srcWidth, $srcHeight,
            480,
            $uploadDir.'/reference_'.$safeName.'.jpg',
            'reference_'.$safeName.'.jpg',
            $masterId, $objectId, $webPath,
            self::USAGE_REFERENCE
        );

        // Generate thumbnail (max 100px)
        self::createDerivative(
            $srcImage, $srcWidth, $srcHeight,
            100,
            $uploadDir.'/thumbnail_'.$safeName.'.jpg',
            'thumbnail_'.$safeName.'.jpg',
            $masterId, $objectId, $webPath,
            self::USAGE_THUMBNAIL
        );

        imagedestroy($srcImage);
    }

    /**
     * Create a single resized derivative and its DB record.
     */
    protected static function createDerivative(
        $srcImage,
        int $srcWidth,
        int $srcHeight,
        int $maxDimension,
        string $outputPath,
        string $filename,
        int $masterId,
        int $objectId,
        string $webPath,
        int $usageId
    ): void {
        // Calculate new dimensions maintaining aspect ratio
        if ($srcWidth >= $srcHeight) {
            $newWidth = min($srcWidth, $maxDimension);
            $newHeight = (int) round($srcHeight * ($newWidth / $srcWidth));
        } else {
            $newHeight = min($srcHeight, $maxDimension);
            $newWidth = (int) round($srcWidth * ($newHeight / $srcHeight));
        }

        $dstImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG sources
        imagealphablending($dstImage, false);
        imagesavealpha($dstImage, true);

        imagecopyresampled(
            $dstImage, $srcImage,
            0, 0, 0, 0,
            $newWidth, $newHeight, $srcWidth, $srcHeight
        );

        // Save as JPEG
        imagejpeg($dstImage, $outputPath, 85);
        imagedestroy($dstImage);

        if (! file_exists($outputPath)) {
            return;
        }

        $byteSize = filesize($outputPath);
        $checksum = md5_file($outputPath);

        // Create object table entry
        $now = now()->format('Y-m-d H:i:s');
        $derivObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        DB::table('digital_object')->insert([
            'id' => $derivObjectId,
            'object_id' => $objectId,
            'usage_id' => $usageId,
            'mime_type' => 'image/jpeg',
            'media_type_id' => self::MEDIA_IMAGE,
            'name' => $filename,
            'path' => $webPath,
            'byte_size' => $byteSize,
            'checksum' => $checksum,
            'checksum_type' => 'md5',
            'parent_id' => $masterId,
        ]);
    }

    /**
     * Reference / thumbnail derivative via ImageMagick `convert`, for masters GD
     * cannot decode (TIFF). Downscale-only to $maxDimension, first frame, sRGB
     * JPEG; then the SAME digital_object row createDerivative() writes. Best
     * effort: a missing `convert` or a failed conversion writes no row (logged),
     * never throws. This is what lets a TIFF upload render without Cantaloupe.
     */
    protected static function createImagickDerivative(
        string $masterPath,
        int $maxDimension,
        string $outputPath,
        string $filename,
        int $masterId,
        int $objectId,
        string $webPath,
        int $usageId,
        ?int $density = null
    ): void {
        $convert = trim((string) @shell_exec('command -v convert 2>/dev/null'));
        if ($convert === '') {
            Log::info('[DigitalObjectService] ImageMagick convert not installed; cannot derive '.$filename.' for DO '.$masterId);

            return;
        }

        // [0] = first frame of a multi-page TIFF / first page of a PDF; parsed
        // by ImageMagick itself. -density (BEFORE the input) sets the raster DPI
        // for vector sources like PDF - without it ImageMagick renders at 72dpi
        // and the page is fuzzy. Ignored/harmless for raster TIFFs.
        @shell_exec(sprintf(
            '%s %s %s -auto-orient -resize %dx%d\> -quality 85 -colorspace sRGB %s 2>/dev/null',
            escapeshellcmd($convert),
            $density ? '-density '.(int) $density : '',
            escapeshellarg($masterPath.'[0]'),
            $maxDimension, $maxDimension,
            escapeshellarg($outputPath)
        ));

        if (! is_file($outputPath) || filesize($outputPath) === 0) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $derivObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        DB::table('digital_object')->insert([
            'id' => $derivObjectId,
            'object_id' => $objectId,
            'usage_id' => $usageId,
            'mime_type' => 'image/jpeg',
            'media_type_id' => self::MEDIA_IMAGE,
            'name' => $filename,
            'path' => $webPath,
            'byte_size' => filesize($outputPath),
            'checksum' => md5_file($outputPath),
            'checksum_type' => 'md5',
            'parent_id' => $masterId,
        ]);
    }

    /**
     * Rasterise page 0 of a PDF into real JPEG reference + thumbnail child rows
     * (usage 141/142) via ImageMagick, instead of the generic grey "PDF" icon.
     * Requires `convert` + Ghostscript; falls back to the generic icon when the
     * rasterisation is unavailable or blocked (e.g. an ImageMagick PDF policy),
     * so the upload never fails and the record always shows something.
     */
    protected static function generatePdfDerivatives(
        int $masterId,
        int $objectId,
        string $masterPath,
        string $safeName,
        string $webPath,
        string $uploadDir,
        string $mimeType
    ): void {
        $convert = trim((string) @shell_exec('command -v convert 2>/dev/null'));
        if ($convert !== '') {
            // 150dpi gives a crisp page-1 render; createImagickDerivative reads [0].
            self::createImagickDerivative($masterPath, 480, $uploadDir.'/reference_'.$safeName.'.jpg', 'reference_'.$safeName.'.jpg', $masterId, $objectId, $webPath, self::USAGE_REFERENCE, 150);
            self::createImagickDerivative($masterPath, 100, $uploadDir.'/thumbnail_'.$safeName.'.jpg', 'thumbnail_'.$safeName.'.jpg', $masterId, $objectId, $webPath, self::USAGE_THUMBNAIL, 150);
        }

        // If convert is missing, or produced nothing (e.g. an ImageMagick PDF
        // policy blocked it), fall back to the legacy grey "PDF" icon so the
        // record still has a reference + thumbnail.
        $haveDeriv = DB::table('digital_object')
            ->where('parent_id', $masterId)
            ->whereIn('usage_id', [self::USAGE_REFERENCE, self::USAGE_THUMBNAIL])
            ->exists();
        if (! $haveDeriv) {
            self::generateGenericDerivatives($masterId, $objectId, $mimeType, $safeName, $webPath, $uploadDir);
        }
    }

    const OFFICE_PREVIEW_EXTENSIONS = ['doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp'];

    const POSTSCRIPT_PREVIEW_MIMES = ['application/postscript', 'application/illustrator', 'application/vnd.adobe.illustrator', 'application/eps', 'image/x-eps'];

    /**
     * heratio#1750: a page image for files ImageMagick cannot open on its own,
     * so they get a real reference + thumbnail instead of a grey icon.
     * - Office documents: page one via LibreOffice (PDF).
     * - Illustrator files saved without PDF content, EPS, PS: Ghostscript to
     *   PDF. (PDF-compatible .ai files arrive as application/pdf and are
     *   already handled.)
     * - InDesign: the page preview InDesign stores in the file's XMP.
     * Returns ['path' => file to render, 'tmp' => directory to remove or null],
     * or null when the type has no preview route or the conversion failed.
     */
    /** Word, Excel, PowerPoint, OpenDocument or RTF, by extension or MIME type. */
    public static function isOfficeDocument(string $name, string $mimeType): bool
    {
        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::OFFICE_PREVIEW_EXTENSIONS, true)
            || str_starts_with($mimeType, 'application/vnd.openxmlformats-officedocument.')
            || str_starts_with($mimeType, 'application/vnd.oasis.opendocument.')
            || in_array($mimeType, ['application/msword', 'application/vnd.ms-excel', 'application/vnd.ms-powerpoint', 'application/rtf'], true);
    }

    public static function previewSource(string $masterPath, string $mimeType): ?array
    {
        $ext = strtolower(pathinfo($masterPath, PATHINFO_EXTENSION));
        $isPostScript = in_array($mimeType, self::POSTSCRIPT_PREVIEW_MIMES, true) || in_array($ext, ['ai', 'eps', 'ps'], true);
        $isOffice = self::isOfficeDocument($masterPath, $mimeType);
        if (! $isOffice && ! $isPostScript && $ext !== 'indd') {
            return null;
        }

        $tmp = sys_get_temp_dir().'/ahg-preview-'.bin2hex(random_bytes(6));
        if (! @mkdir($tmp, 0700)) {
            return null;
        }

        if ($isPostScript) {
            // ImageMagick's policy refuses PS/EPS, so Ghostscript (sandboxed
            // with -dSAFER) turns it into a PDF, which the PDF route renders.
            $out = $tmp.'/page.pdf';
            @shell_exec(sprintf('timeout 60 gs -dSAFER -dBATCH -dNOPAUSE -dQUIET -dEPSCrop -dFirstPage=1 -dLastPage=1 -sDEVICE=pdfwrite -o %s %s 2>/dev/null',
                escapeshellarg($out), escapeshellarg($masterPath)));
        } elseif ($ext === 'indd') {
            $out = $tmp.'/page.jpg';
            @shell_exec(sprintf('timeout 30 exiftool -b -listItem 0 -PageImage %s > %s 2>/dev/null', escapeshellarg($masterPath), escapeshellarg($out)));
        } else {
            // A private LibreOffice profile per run: the shared one locks, and
            // php-fpm cannot write the default under its home directory.
            @shell_exec(sprintf('timeout 90 soffice --headless --norestore -env:UserInstallation=%s --convert-to pdf --outdir %s %s 2>/dev/null',
                escapeshellarg('file://'.$tmp.'/profile'), escapeshellarg($tmp), escapeshellarg($masterPath)));
            $out = $tmp.'/'.pathinfo($masterPath, PATHINFO_FILENAME).'.pdf';
        }

        if (is_file($out) && filesize($out) > 0) {
            return ['path' => $out, 'tmp' => $tmp];
        }
        self::removePreviewTmp($tmp);
        Log::info('[DigitalObjectService] no preview could be made for '.basename($masterPath));

        return null;
    }

    public static function removePreviewTmp(?string $dir): void
    {
        if (! $dir || ! str_starts_with($dir, sys_get_temp_dir().'/ahg-preview-') || ! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() && ! $f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    /**
     * Create a GD image resource from file path and image type.
     *
     * @param  string  $path  File path
     * @param  int  $imageType  IMAGETYPE_* constant
     * @return \GdImage|false
     */
    protected static function createGdImage(string $path, int $imageType)
    {
        return match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
            default => false,
        };
    }

    /**
     * Generate generic (non-image) reference and thumbnail derivatives.
     *
     * For PDFs, audio, video etc., creates placeholder derivative records
     * pointing to generic icon files rather than resized images.
     */
    protected static function generateGenericDerivatives(
        int $masterId,
        int $objectId,
        string $mimeType,
        string $safeName,
        string $webPath,
        string $uploadDir
    ): void {
        $now = now()->format('Y-m-d H:i:s');

        // Determine generic icon based on mime type
        $iconSuffix = self::getGenericIconSuffix($mimeType);

        foreach ([self::USAGE_REFERENCE => 'reference', self::USAGE_THUMBNAIL => 'thumbnail'] as $usageId => $prefix) {
            $filename = $prefix.'_'.$safeName.'_'.$iconSuffix.'.png';

            // Create a simple colored placeholder image using GD
            $size = $usageId === self::USAGE_REFERENCE ? 480 : 100;
            if (extension_loaded('gd')) {
                $img = imagecreatetruecolor($size, $size);
                $bg = imagecolorallocate($img, 240, 240, 240);
                imagefill($img, 0, 0, $bg);
                $textColor = imagecolorallocate($img, 100, 100, 100);
                $label = strtoupper($iconSuffix);
                // Center text
                $fontSize = $usageId === self::USAGE_REFERENCE ? 5 : 2;
                $textWidth = imagefontwidth($fontSize) * strlen($label);
                $textX = (int) (($size - $textWidth) / 2);
                $textY = (int) ($size / 2 - imagefontheight($fontSize) / 2);
                imagestring($img, $fontSize, $textX, $textY, $label, $textColor);
                imagepng($img, $uploadDir.'/'.$filename);
                imagedestroy($img);
            }

            $byteSize = file_exists($uploadDir.'/'.$filename) ? filesize($uploadDir.'/'.$filename) : 0;

            $derivObjectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitDigitalObject',
                'created_at' => $now,
                'updated_at' => $now,
                'serial_number' => 0,
            ]);

            DB::table('digital_object')->insert([
                'id' => $derivObjectId,
                'object_id' => $objectId,
                'usage_id' => $usageId,
                'mime_type' => 'image/png',
                'media_type_id' => self::MEDIA_IMAGE,
                'name' => $filename,
                'path' => $webPath,
                'byte_size' => $byteSize,
                'checksum' => $byteSize ? md5_file($uploadDir.'/'.$filename) : '',
                'checksum_type' => 'md5',
                'parent_id' => $masterId,
            ]);
        }
    }

    /**
     * Get a short suffix string for generic icon filenames.
     */
    protected static function getGenericIconSuffix(string $mimeType): string
    {
        return match (true) {
            str_contains($mimeType, 'pdf') => 'pdf',
            str_starts_with($mimeType, 'audio/') => 'audio',
            str_starts_with($mimeType, 'video/') => 'video',
            str_contains($mimeType, 'word') || str_contains($mimeType, 'document') => 'doc',
            str_contains($mimeType, 'spreadsheet') || str_contains($mimeType, 'excel') => 'xls',
            str_contains($mimeType, 'presentation') || str_contains($mimeType, 'powerpoint') => 'ppt',
            str_starts_with($mimeType, 'text/') => 'txt',
            default => 'file',
        };
    }

    /**
     * Parse PHP ini size value (e.g. "8M") to bytes.
     *
     * @param  string  $value  INI size string
     * @return int Size in bytes
     */
    protected static function parseIniSize(string $value): int
    {
        $value = trim($value);
        $last = strtolower($value[strlen($value) - 1]);
        $num = (int) $value;

        switch ($last) {
            case 'g':
                $num *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $num *= 1024 * 1024;
                break;
            case 'k':
                $num *= 1024;
                break;
        }

        return $num;
    }
}
