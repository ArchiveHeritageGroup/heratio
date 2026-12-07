<?php

/**
 * BarcodeService - the one place that decides what code a label carries and
 * what a scanned code points at.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgLabel\Services;

use AhgLibrary\Support\Code128;
use AhgStorageManage\Services\StorageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Printing and scanning have to agree, or a printed label scans back as "not
 * found". Both sides go through here:
 *
 *   record   (artwork, object, description): the assigned barcode
 *            (spectrum_object_barcode, primary first), else the library copy
 *            barcode, else the identifier, else the slug;
 *   box      (physical_object): its barcode, else its reference code, else BOX-<id>;
 *   location (ahg_storage_location): LOC-<id>.
 *
 * resolve() reads a scanned value back by the same rules, and also accepts a
 * QR payload (a URL of this site) so the phone camera can read either symbol.
 *
 * Barcodes are drawn on the server as Code 128 SVG, so no identifier leaves the
 * building to be rendered and a label prints with no network at all.
 */
class BarcodeService
{
    public const BOX_PREFIX = 'BOX-';

    public const LOCATION_PREFIX = 'LOC-';

    /** Spectrum's per-object barcode table (#123). */
    private const ASSIGNED = 'spectrum_object_barcode';

    // ---------- Drawing -----------------------------------------------

    /** Code 128 as inline SVG, or null when the value has characters Code 128 cannot carry. */
    public static function code128Svg(string $value, float $moduleMm = 0.33, float $heightMm = 12.0): ?string
    {
        $value = trim($value);

        return Code128::encodable($value) ? Code128::svg($value, $moduleMm, $heightMm) : null;
    }

    /** The same as a data: URI for an <img src>. */
    public static function code128DataUri(string $value, float $moduleMm = 0.33, float $heightMm = 12.0): ?string
    {
        $svg = self::code128Svg($value, $moduleMm, $heightMm);

        return $svg === null ? null : 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    // ---------- Codes for labels --------------------------------------

    /** The barcode assigned to a record, primary first, or null. */
    public static function assignedFor(int $objectId): ?string
    {
        if (! Schema::hasTable(self::ASSIGNED)) {
            return null;
        }

        $code = DB::table(self::ASSIGNED)->where('object_id', $objectId)
            ->orderByDesc('is_primary')->orderBy('id')->value('barcode');

        return $code === null || $code === '' ? null : (string) $code;
    }

    /** What a record's label carries. */
    public static function codeForRecord(int $objectId): ?string
    {
        $code = self::assignedFor($objectId);
        if ($code === null && Schema::hasTable('library_item')) {
            $code = DB::table('library_item')->where('information_object_id', $objectId)->value('barcode') ?: null;
        }
        $code ??= DB::table('information_object')->where('id', $objectId)->value('identifier') ?: null;
        $code ??= DB::table('slug')->where('object_id', $objectId)->value('slug') ?: null;

        return $code === null ? null : (string) $code;
    }

    /** What a box's label carries. */
    public static function codeForBox(int $physicalObjectId): string
    {
        $ext = Schema::hasTable('physical_object_extended')
            ? DB::table('physical_object_extended')->where('physical_object_id', $physicalObjectId)->first(['barcode', 'reference_code'])
            : null;

        return (string) ($ext?->barcode ?: ($ext?->reference_code ?: self::BOX_PREFIX.$physicalObjectId));
    }

    /** What a location's label carries. */
    public static function codeForLocation(int $locationId): string
    {
        return self::LOCATION_PREFIX.$locationId;
    }

    // ---------- Reading a scan ----------------------------------------

    /**
     * What a scanned value points at.
     *
     * @return array{type: string, id?: int, ids?: int[]} type is record, box,
     *                                                     location, many (several records share the value) or none
     */
    public static function resolve(string $code): array
    {
        $code = trim($code);
        if ($code === '' || mb_strlen($code) > 1000) {
            return ['type' => 'none'];
        }

        if (preg_match('#^https?://#i', $code)) {
            return self::resolveUrl($code);
        }

        // Codes someone assigned on purpose win over the generated BOX-/LOC- ones.
        return self::resolveAssigned($code)
            ?? self::resolveBox($code)
            ?? self::resolvePrefixed($code)
            ?? self::resolveIdentifier($code)
            ?? self::resolveSlug($code)
            ?? ['type' => 'none'];
    }

    private static function resolvePrefixed(string $code): ?array
    {
        if (preg_match('/^'.self::LOCATION_PREFIX.'(\d+)$/i', $code, $m)
            && Schema::hasTable('ahg_storage_location')
            && DB::table('ahg_storage_location')->where('id', (int) $m[1])->exists()) {
            return ['type' => 'location', 'id' => (int) $m[1]];
        }
        if (preg_match('/^'.self::BOX_PREFIX.'(\d+)$/i', $code, $m)
            && DB::table('physical_object')->where('id', (int) $m[1])->exists()) {
            return ['type' => 'box', 'id' => (int) $m[1]];
        }

        return null;
    }

    private static function resolveAssigned(string $code): ?array
    {
        $id = Schema::hasTable(self::ASSIGNED) ? DB::table(self::ASSIGNED)->where('barcode', $code)->value('object_id') : null;
        if ($id === null && Schema::hasTable('library_item')) {
            $id = DB::table('library_item')->where('barcode', $code)->value('information_object_id');
        }

        return $id === null ? null : ['type' => 'record', 'id' => (int) $id];
    }

    private static function resolveBox(string $code): ?array
    {
        if (! Schema::hasTable('physical_object_extended')) {
            return null;
        }
        $id = DB::table('physical_object_extended')->where('barcode', $code)->value('physical_object_id')
            ?? DB::table('physical_object_extended')->where('reference_code', $code)->value('physical_object_id');

        return $id === null ? null : ['type' => 'box', 'id' => (int) $id];
    }

    private static function resolveIdentifier(string $code): ?array
    {
        $ids = DB::table('information_object')->where('identifier', $code)->where('id', '>', 1)
            ->orderBy('id')->limit(20)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return match (count($ids)) {
            0 => null,
            1 => ['type' => 'record', 'id' => $ids[0]],
            default => ['type' => 'many', 'ids' => $ids],
        };
    }

    private static function resolveSlug(string $slug): ?array
    {
        $row = DB::table('slug')->join('object', 'object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->first(['object.id', 'object.class_name']);

        return match ($row?->class_name) {
            'QubitInformationObject' => ['type' => 'record', 'id' => (int) $row->id],
            'QubitPhysicalObject' => ['type' => 'box', 'id' => (int) $row->id],
            default => null,
        };
    }

    /** A QR payload: a URL on this site, read by its path. Other sites are not followed. */
    private static function resolveUrl(string $url): array
    {
        $host = parse_url($url, PHP_URL_HOST);
        $ours = [parse_url(url('/'), PHP_URL_HOST), request()->getHost()];
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if (! in_array($host, $ours, true) || $path === '') {
            return ['type' => 'none'];
        }

        if (preg_match('#^admin/storage/container/(\d+)$#', $path, $m)) {
            return self::resolvePrefixed(self::BOX_PREFIX.$m[1]) ?? ['type' => 'none'];
        }
        if (preg_match('#^storagelocation/([a-z0-9-]+)$#', $path, $m) && Schema::hasTable('ahg_storage_location')) {
            $id = DB::table('ahg_storage_location')->where('slug', $m[1])->value('id');

            return $id === null ? ['type' => 'none'] : ['type' => 'location', 'id' => (int) $id];
        }
        $slug = preg_replace('#^(physicalobject|label|gallery|museum)/#', '', $path);

        return str_contains($slug, '/') ? ['type' => 'none'] : (self::resolveSlug($slug) ?? ['type' => 'none']);
    }

    // ---------- Boxes holding a record ---------------------------------

    /**
     * The boxes a record is held in, in either link shape (147 box -> record, or
     * the legacy 151 record -> box; see StorageService::RECORD_END).
     *
     * @return int[]
     */
    public static function boxesFor(int $recordId): array
    {
        return DB::table('relation')
            ->join('physical_object as p', 'p.id', '=', DB::raw(StorageService::BOX_END))
            ->tap(fn ($q) => StorageService::whereRecord($q, $recordId))
            ->orderBy('p.id')->distinct()->pluck('p.id')->map(fn ($id) => (int) $id)->all();
    }
}
