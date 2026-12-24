<?php

/**
 * DriveIngestService - ingest accepted shared drive files (heratio#1833).
 *
 * Accepted files are copied (never moved) from the share into a staging
 * folder and handed to IngestService::ingestFile(), the same streaming entry
 * point the watched folders use. The original path, owner and dates are kept
 * as a property on the record and in an ingestion PREMIS event. A file whose
 * checksum is already held (by Heratio or earlier in this crawl) is skipped
 * as a duplicate. Work goes in batches; anything left queued is picked up by
 * the next run, so an interrupted ingest resumes where it stopped.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;

class DriveIngestService
{
    public const PROPERTY = 'driveOriginalSource';

    /** The root of the description tree, the default parent in IngestService too. */
    public const ROOT_RECORD = 1;

    /** Mark accepted, not yet ingested files as queued. Returns how many. Refuses files with no destination. */
    public static function queue(int $crawlId, ?int $userId): int
    {
        $crawl = DB::table('ahg_drive_crawl')->where('id', $crawlId)->first() ?? throw new \InvalidArgumentException('Crawl not found.');
        $base = fn () => DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->where('decision', 'accepted')->whereIn('status', ['inventoried', 'failed']);
        $noDestination = $base()->whereNull('proposed_parent_id')->whereNull('proposed_repository_id')->count();
        if ($noDestination > 0) {
            throw new \InvalidArgumentException(trans_choice(':count accepted file has no destination. Set a parent record or repository first.|:count accepted files have no destination. Set a parent record or repository first.', $noDestination));
        }
        if (! $crawl->ingest_session_id) {
            DB::table('ahg_drive_crawl')->where('id', $crawlId)->update(['ingest_session_id' => self::session($crawl, $userId)]);
        }

        return $base()->update(['status' => 'queued', 'ingest_error' => null]);
    }

    /** Ingest up to $limit queued files. Returns counts by outcome. */
    public static function batch(int $crawlId, int $limit = 25): array
    {
        $crawl = DB::table('ahg_drive_crawl')->where('id', $crawlId)->first() ?? throw new \InvalidArgumentException('Crawl not found.');
        $root = DriveCrawlService::assertAllowed($crawl->root_path);
        $session = DB::table('ingest_session')->where('id', $crawl->ingest_session_id)->first() ?? throw new \RuntimeException('Ingest session missing; queue the files again.');
        $counts = ['ingested' => 0, 'duplicate' => 0, 'failed' => 0];
        foreach (DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->where('status', 'queued')->orderBy('id')->limit($limit)->get() as $item) {
            $outcome = self::one($crawl, $root, $session, $item);
            $counts[$outcome]++;
        }
        @rmdir(storage_path('app/drive-staging/'.$crawlId)); // only when empty

        return $counts;
    }

    public static function remaining(int $crawlId): int
    {
        return DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->where('status', 'queued')->count();
    }

    private static function one(object $crawl, string $root, object $session, object $item): string
    {
        $source = $root.'/'.$item->path;
        $staged = null;
        try {
            if (! is_file($source) || is_link($source) || ! str_starts_with((string) realpath($source), $root.'/')) {
                throw new \RuntimeException(__('The file is no longer on the share.'));
            }
            $sha = hash_file('sha256', $source);
            if ($item->sha256 && $sha !== $item->sha256) {
                throw new \RuntimeException(__('The file changed after the crawl. Crawl the drive again before ingesting it.'));
            }
            if (self::held($crawl->id, $item->id, $sha)) {
                DB::table('ahg_drive_inventory')->where('id', $item->id)->update(['status' => 'duplicate', 'ingest_error' => null]);

                return 'duplicate';
            }
            $staged = self::stage($crawl->id, $source, $item->name);
            if ((int) ($session->process_virus_scan ?? 0)) {
                self::virusCheck($staged);
            }
            $format = FormatIdService::identify($staged);
            $result = app(\AhgIngest\Services\IngestService::class)->ingestFile((int) $session->id, $staged, array_filter([
                'parent_id' => $item->proposed_parent_id ?: self::ROOT_RECORD, // repository only: a top-level record
                'repository_id' => $item->proposed_repository_id,
                'level_of_description_id' => $item->proposed_level_id,
                'publication_status_id' => $item->proposed_access === 'published' ? TermId::PUBLICATION_STATUS_PUBLISHED : TermId::PUBLICATION_STATUS_DRAFT,
                'title' => pathinfo($item->name, PATHINFO_FILENAME) ?: $item->name,
            ], fn ($v) => $v !== null), $item->name);
            $staged = null; // ingestFile moved it into storage
            self::provenance($crawl, $item, $result, $format);
            if ($item->proposed_sector && $item->proposed_sector !== 'archive') {
                (new SectorRoutingService)->route((int) $result['io_id'], (int) $result['do_id'],
                    ['sector' => $item->proposed_sector, 'sector_profile' => ['data' => ['title' => pathinfo($item->name, PATHINFO_FILENAME)]]], $session);
            }
            DB::table('ahg_drive_inventory')->where('id', $item->id)->update([
                'status' => 'ingested', 'io_id' => $result['io_id'], 'do_id' => $result['do_id'], 'ingest_error' => null,
                'format_puid' => $format['puid'] ?? null, 'format_name' => mb_substr((string) ($format['format_name'] ?? ''), 0, 255) ?: null,
                'ingested_at' => now(),
            ]);

            return 'ingested';
        } catch (\Throwable $e) {
            DB::table('ahg_drive_inventory')->where('id', $item->id)->update(['status' => 'failed', 'ingest_error' => mb_substr($e->getMessage(), 0, 2000)]);

            return 'failed';
        } finally {
            if ($staged && is_file($staged)) {
                @unlink($staged);
            }
        }
    }

    /** Already held: a master digital object with this checksum, or another file of this crawl already ingested. */
    private static function held(int $crawlId, int $itemId, string $sha): bool
    {
        return DB::table('digital_object')->where('checksum', $sha)->whereNull('parent_id')->exists()
            || DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->where('sha256', $sha)->where('id', '!=', $itemId)->where('status', 'ingested')->exists();
    }

    private static function stage(int $crawlId, string $source, string $name): string
    {
        $dir = storage_path('app/drive-staging/'.$crawlId);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Cannot create staging folder.');
        }
        $staged = $dir.'/'.bin2hex(random_bytes(8)).'-'.preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
        if (! @copy($source, $staged)) {
            throw new \RuntimeException(__('The file could not be copied from the share.'));
        }

        return $staged;
    }

    /** ClamAV, as the watched folders use it. The daemon with --fdpass is preferred in bulk: clamscan reloads its signatures per file. */
    private static function virusCheck(string $file): void
    {
        $clamd = trim((string) @shell_exec('command -v clamdscan 2>/dev/null'));
        $clam = trim((string) @shell_exec('command -v clamscan 2>/dev/null'));
        if ($clamd === '' && $clam === '') {
            \Illuminate\Support\Facades\Log::warning('[drive-ingest] virus scan requested but ClamAV not found; continuing without a scan.');

            return;
        }
        $cmd = ($clamd !== '' ? $clamd.' --fdpass' : $clam).' --no-summary --infected '.escapeshellarg($file).' 2>&1';
        exec($cmd, $out, $code);
        if ($code === 1) {
            throw new \RuntimeException(__('Virus scan found a threat: :t', ['t' => mb_substr(implode(' ', $out), 0, 300)]));
        }
        if ($code !== 0) {
            throw new \RuntimeException(__('Virus scanner error (exit :c).', ['c' => $code]));
        }
    }

    private static function provenance(object $crawl, object $item, array $result, array $format): void
    {
        $value = json_encode([
            'crawl' => $crawl->name, 'root' => $crawl->root_path, 'path' => $item->path, 'owner' => $item->owner_name ?? $item->owner_uid,
            'modified' => $item->mtime, 'changed' => $item->ctime, 'sha256' => $item->sha256,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitProperty', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('property')->insert(['id' => $id, 'object_id' => $result['io_id'], 'name' => self::PROPERTY, 'scope' => 'drive_ingest', 'source_culture' => 'en']);
        DB::table('property_i18n')->insert(['id' => $id, 'culture' => 'en', 'value' => $value]);
        PremisEventService::emit((int) $result['io_id'], (int) $result['do_id'], PremisEventService::TYPE_INGESTION, PremisEventService::OUTCOME_SUCCESS,
            __('Ingested from a shared drive: :path', ['path' => $item->path]),
            json_decode($value, true) + ['format' => $format['puid'] ?? null, 'crawl_id' => $crawl->id]);
    }

    private static function session(object $crawl, ?int $userId): int
    {
        return (int) DB::table('ingest_session')->insertGetId([
            'user_id' => $userId ?? (int) $crawl->started_by,
            'title' => mb_substr($crawl->name.' (shared drive)', 0, 500),
            'entity_type' => 'description', 'sector' => 'archive', 'standard' => 'isadg',
            'session_kind' => 'drive_crawl', 'source' => 'drive_crawl', 'source_id' => $crawl->id,
            'source_ref' => mb_substr($crawl->root_path, 0, 255), 'auto_commit' => 1, 'status' => 'configure',
            'output_create_records' => 1, 'derivative_thumbnails' => 1, 'derivative_reference' => 1,
            'process_virus_scan' => (int) \AhgCore\Services\AhgSettingsService::getBool('drive_ingest_virus_scan', true),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
