<?php

/**
 * DisposalContentPurger - what a destruction must remove besides the files.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgRecordsManage\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Destroying a record used to delete its files only. The words read from them
 * (OCR, transcripts, captions, extracted entities), the files made from them
 * and the search entry stayed, so the content of a destroyed record could still
 * be found. The description stays: it is the stub.
 *
 * Not removed here, but listed on the certificate by leftovers(): preservation
 * packages, earlier trash entries and 3D models. They are kept under their own
 * rules, and backups are outside Heratio.
 */
class DisposalContentPurger
{
    /** Content rows keyed by the file: table => columns that name a file on disk. */
    private const BY_FILE = [
        'iiif_ocr_text' => [],
        'media_transcription' => ['vtt_path', 'srt_path', 'txt_path'],
        'ahg_media_transcription' => [],
        'media_caption_track' => [],
        'media_snippets' => ['export_path', 'thumbnail_path'],
        'media_derivatives' => ['path'],
        'media_metadata' => [],
        'image_alt_text' => [],
        'digital_object_faces' => ['face_image_path'],
        'digital_object_metadata' => [],
        'privacy_redaction_cache' => ['redacted_path'],
        'object_image_ar' => ['mp4_path', 'mind_path'],
        'ahg_pii_finding_embedded' => [],
    ];

    /** Content rows keyed by the record: table => key column. */
    private const BY_RECORD = [
        'ai_iiif_extraction' => 'information_object_id',
        'iiif_manifest_cache' => 'object_id',
        'ahg_ner_entity' => 'object_id',
        'ahg_ner_extraction' => 'object_id',
    ];

    /** History rows the database deletes with the file entry; copied to the certificate first. */
    private const HISTORY = ['preservation_checksum', 'preservation_event', 'preservation_fixity_check', 'preservation_object_format', 'preservation_virus_scan'];

    /**
     * Files made from the record's files that their own tables point at.
     *
     * @return list<string> real paths, inside Heratio's own storage only
     */
    public static function derivedFiles(int $ioId, array $doIds): array
    {
        $paths = [];
        foreach (self::BY_FILE as $table => $cols) {
            if ($cols === [] || $doIds === [] || ! Schema::hasTable($table)) {
                continue;
            }
            $cols = array_values(array_filter($cols, fn ($c) => Schema::hasColumn($table, $c)));
            foreach (DB::table($table)->whereIn('digital_object_id', $doIds)->get() as $row) {
                foreach ($cols as $c) {
                    $paths[] = self::diskPath((string) ($row->{$c} ?? ''));
                }
            }
        }
        if (Schema::hasTable('rm_email_capture')) {
            foreach (DB::table('rm_email_capture')->where('information_object_id', $ioId)->pluck('eml_storage_path') as $p) {
                $paths[] = self::diskPath((string) $p);
            }
        }

        return array_values(array_unique(array_filter($paths)));
    }

    /** What the file entries said, for the certificate: the rows themselves are about to go. */
    public static function snapshot(array $doIds): array
    {
        $out = ['digital_object' => DB::table('digital_object')->whereIn('id', $doIds)->get(['id', 'name', 'mime_type', 'byte_size', 'checksum', 'checksum_type', 'usage_id'])->all()];
        foreach (self::HISTORY as $table) {
            if ($doIds !== [] && Schema::hasTable($table)) {
                $rows = DB::table($table)->whereIn('digital_object_id', $doIds)->orderBy('id')->get()->all();
                if ($rows !== []) {
                    $out[$table] = $rows;
                }
            }
        }

        return $out;
    }

    /**
     * Delete the content rows and the file entries. Run inside the caller's
     * transaction: a table that cannot be cleared stops the destruction.
     *
     * @return array<string,int> table => rows removed
     */
    public static function purgeRows(int $ioId, array $doIds): array
    {
        $removed = [];
        $note = function (string $table, int $n) use (&$removed) {
            if ($n > 0) {
                $removed[$table] = ($removed[$table] ?? 0) + $n;
            }
        };
        if ($doIds !== []) {
            if (Schema::hasTable('iiif_ocr_block') && Schema::hasTable('iiif_ocr_text')) {
                $note('iiif_ocr_block', DB::table('iiif_ocr_block')->whereIn('ocr_id', DB::table('iiif_ocr_text')->whereIn('digital_object_id', $doIds)->pluck('id'))->delete());
            }
            foreach (array_keys(self::BY_FILE) as $table) {
                if (Schema::hasTable($table)) {
                    $note($table, DB::table($table)->whereIn('digital_object_id', $doIds)->delete());
                }
            }
        }
        foreach (self::BY_RECORD as $table => $col) {
            if (Schema::hasTable($table)) {
                $note($table, DB::table($table)->where($col, $ioId)->delete());
            }
        }
        // The page index of the record's PDF; other index types describe the catalogue.
        if (Schema::hasTable('ahg_pageindex_tree')) {
            $note('ahg_pageindex_tree', DB::table('ahg_pageindex_tree')->where('object_id', $ioId)->where('object_type', 'pdf')->delete());
        }
        // A captured email is the record: its body goes, its envelope stays with the stub.
        if (Schema::hasTable('rm_email_capture')) {
            $note('rm_email_capture', DB::table('rm_email_capture')->where('information_object_id', $ioId)->update(['body_text' => null, 'body_html' => null, 'eml_storage_path' => null]));
        }
        if ($doIds !== []) {
            // Reviewed transcripts and extracted text are properties of the file.
            if (Schema::hasTable('property')) {
                $props = DB::table('property')->whereIn('object_id', $doIds)->pluck('id');
                DB::table('property_i18n')->whereIn('id', $props)->delete();
                $note('property', DB::table('property')->whereIn('id', $props)->delete());
            }
            // Derivatives before their masters, so each row is counted.
            DB::table('digital_object')->whereIn('id', $doIds)->whereNotNull('parent_id')->delete();
            DB::table('digital_object')->whereIn('id', $doIds)->delete();
            DB::table('object')->whereIn('id', $doIds)->where('class_name', 'QubitDigitalObject')->delete();
            $note('digital_object', count($doIds));
        }

        return $removed;
    }

    /**
     * Take the file text and file details out of the search entry. The entry
     * itself stays, so the stub can still be found by its description.
     *
     * @return string 'removed' | 'not indexed' | 'failed'
     */
    public static function scrubSearch(int $ioId): string
    {
        try {
            $r = Http::timeout(10)->post(self::searchUrl('_update', $ioId).'?refresh=true', ['script' => [
                'lang' => 'painless',
                'source' => "ctx._source.remove('transcript'); ctx._source.remove('digitalObject'); ctx._source.hasDigitalObject = false",
            ]]);
            $state = $r->successful() ? 'removed' : ($r->status() === 404 ? 'not indexed' : 'failed');
        } catch (\Throwable $e) {
            $state = 'failed';
        }
        if ($state === 'failed') {
            Log::warning('Disposal destruction: the search entry of IO ['.$ioId.'] could not be cleared');
        }

        return $state;
    }

    /** True when no file text is left in search; null when the search service cannot be asked. */
    public static function searchIsClean(int $ioId): ?bool
    {
        try {
            $r = Http::timeout(10)->get(self::searchUrl('_doc', $ioId));
            if ($r->status() === 404) {
                return true;
            }
            if (! $r->successful()) {
                return null;
            }

            return empty($r->json('_source.transcript')) && empty($r->json('_source.hasDigitalObject'));
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Remove the image vectors of this record. Only points that say they came
     * from this database: the collection can hold other catalogues' points.
     */
    public static function scrubVectors(int $ioId): string
    {
        $get = fn (string $k, string $d) => (string) (DB::table('ahg_settings')->where('setting_key', $k)->value('setting_value') ?: $d);
        try {
            $r = Http::timeout(10)->post(rtrim($get('semantic_qdrant_url', 'http://localhost:6333'), '/').'/collections/'.rawurlencode($get('ahg_discovery_image_collection', 'archive_images')).'/points/delete?wait=true', ['filter' => ['must' => [
                ['key' => 'database', 'match' => ['value' => DB::connection()->getDatabaseName()]],
                ['key' => 'information_object_id', 'match' => ['value' => $ioId]],
            ]]]);

            return $r->successful() ? 'removed' : ($r->status() === 404 ? 'not indexed' : 'failed');
        } catch (\Throwable $e) {
            return 'failed';
        }
    }

    /** File content still in the database for this record; empty when it is all gone. (The manifest cache and entities can be rebuilt from the stub, so they are not counted.) */
    public static function remainingRows(int $ioId, array $doIds): array
    {
        $left = [];
        $count = function (string $table, $query) use (&$left) {
            if ($n = $query->count()) {
                $left[$table] = $n;
            }
        };
        foreach (array_keys(self::BY_FILE) as $table) {
            if ($doIds !== [] && Schema::hasTable($table)) {
                $count($table, DB::table($table)->whereIn('digital_object_id', $doIds));
            }
        }
        $count('digital_object', DB::table('digital_object')->where('object_id', $ioId));
        if ($doIds !== [] && Schema::hasTable('property')) {
            $count('property', DB::table('property')->whereIn('object_id', $doIds));
        }

        return $left;
    }

    /** Copies a destruction does not touch, so the certificate never claims more than it did. */
    public static function leftovers(int $ioId, array $doIds): array
    {
        $out = [];
        $add = function (string $label, int $n) use (&$out) {
            if ($n > 0) {
                $out[$label] = $n;
            }
        };
        if (Schema::hasTable('preservation_package')) {
            $add('preservation_packages', DB::table('preservation_package')->where('information_object_id', $ioId)->count());
        }
        if ($doIds !== [] && Schema::hasTable('preservation_package_object')) {
            $add('files_in_preservation_packages', DB::table('preservation_package_object')->whereIn('digital_object_id', $doIds)->count());
        }
        if ($doIds !== [] && Schema::hasTable('oais_package_content')) {
            $add('files_in_oais_packages', DB::table('oais_package_content')->whereIn('digital_object_id', $doIds)->count());
        }
        if (Schema::hasTable('ahg_trash')) {
            $add('files_in_the_trash', DB::table('ahg_trash')->where('information_object_id', $ioId)->where('status', 'trashed')->count());
        }
        if (Schema::hasTable('object_3d_model')) {
            $add('3d_models', DB::table('object_3d_model')->where('object_id', $ioId)->count());
        }

        return $out;
    }

    /** A stored path as a real file inside Heratio's own storage, or null. */
    private static function diskPath(string $path): ?string
    {
        if ($path === '' || str_contains($path, '://')) {
            return null;
        }
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        $storage = rtrim((string) config('heratio.storage_path'), '/');
        $rel = preg_replace('#^/?uploads/#', '', $path);
        foreach ([$path, $uploads.'/'.ltrim($rel, '/'), $storage.'/'.ltrim($path, '/'), storage_path('app/'.ltrim($path, '/')), storage_path('app/public/'.ltrim($path, '/'))] as $c) {
            $real = @is_file($c) ? realpath($c) : false;
            foreach ($real ? array_filter([realpath($uploads), realpath($storage), realpath(storage_path())]) : [] as $root) {
                if (str_starts_with($real, $root.'/')) {
                    return $real;
                }
            }
        }

        return null;
    }

    private static function searchUrl(string $verb, int $ioId): string
    {
        return rtrim((string) config('services.elasticsearch.host'), '/').'/'.config('services.elasticsearch.prefix', 'heratio_').'qubitinformationobject/'.$verb.'/'.$ioId;
    }
}
