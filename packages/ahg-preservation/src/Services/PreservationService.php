<?php

/**
 * PreservationService - Service for Heratio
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



namespace AhgPreservation\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PreservationService
{
    /**
     * Dashboard statistics: total digital objects, objects with checksums,
     * fixity checks run, fixity failures, at-risk formats, virus scans, clean count.
     */
    public function getStatistics(): object
    {
        $totalObjects = DB::table('digital_object')->count();

        $objectsWithChecksums = DB::table('preservation_checksum')
            ->distinct('digital_object_id')
            ->count('digital_object_id');

        $fixityChecksRun = DB::table('preservation_fixity_check')->count();

        $fixityFailures = DB::table('preservation_fixity_check')
            ->where('status', 'fail')
            ->count();

        $atRiskFormats = DB::table('preservation_format')
            ->whereIn('risk_level', ['high', 'critical'])
            ->count();

        $virusScans = DB::table('preservation_virus_scan')->count();

        $cleanScans = DB::table('preservation_virus_scan')
            ->where('status', 'clean')
            ->count();

        return (object) [
            'total_objects'          => $totalObjects,
            'objects_with_checksums' => $objectsWithChecksums,
            'fixity_checks_run'     => $fixityChecksRun,
            'fixity_failures'       => $fixityFailures,
            'at_risk_formats'       => $atRiskFormats,
            'virus_scans'           => $virusScans,
            'clean_scans'           => $cleanScans,
        ];
    }

    /**
     * All checksums for a given digital object.
     */
    public function getChecksums(int $digitalObjectId): \Illuminate\Support\Collection
    {
        return DB::table('preservation_checksum')
            ->where('digital_object_id', $digitalObjectId)
            ->orderByDesc('generated_at')
            ->get();
    }

    /**
     * Calculate checksum of file on disk, store in preservation_checksum, log PREMIS event.
     */
    public function generateChecksum(int $digitalObjectId, string $algorithm = 'sha256'): ?object
    {
        $digitalObject = DB::table('digital_object')->where('id', $digitalObjectId)->first();
        if (!$digitalObject) {
            return null;
        }

        // One baseline per file and algorithm (uk_object_algorithm). A second
        // call - an ingest retry, the API, a --baseline run - used to die on the
        // unique key. Return the stored baseline unchanged: replacing it here
        // would quietly hide a changed file; that is --rebaseline's job.
        $existing = DB::table('preservation_checksum')
            ->where('digital_object_id', $digitalObjectId)->where('algorithm', $algorithm)->first();
        if ($existing) {
            return $existing;
        }

        // digital_object.path is the web folder (/uploads/r/...), not the file:
        // the shared resolver strips /uploads and adds the name.
        $filePath = \AhgCore\Services\DigitalObjectService::resolveDiskPath($digitalObject);

        if (!$filePath || !is_file($filePath)) {
            return null;
        }

        $hashAlgo = str_replace('-', '', strtolower($algorithm));
        $checksumValue = hash_file($hashAlgo, $filePath);
        $fileSize = filesize($filePath);
        $now = now()->format('Y-m-d H:i:s');

        $id = DB::table('preservation_checksum')->insertGetId([
            'digital_object_id'   => $digitalObjectId,
            'algorithm'           => $algorithm,
            'checksum_value'      => $checksumValue,
            'file_size'           => $fileSize,
            'generated_at'        => $now,
            'verification_status' => 'pending',
            'created_at'          => $now,
        ]);

        $this->logEvent(
            $digitalObjectId,
            $digitalObject->object_id,
            'message_digest_calculation',
            "Generated {$algorithm} checksum: {$checksumValue}",
            'success'
        );

        return DB::table('preservation_checksum')->where('id', $id)->first();
    }

    /**
     * Compare stored checksum with current file hash, log result in preservation_fixity_check, log PREMIS event.
     */
    public function verifyFixity(int $digitalObjectId): ?object
    {
        $digitalObject = DB::table('digital_object')->where('id', $digitalObjectId)->first();
        if (!$digitalObject) {
            return null;
        }

        $checksum = DB::table('preservation_checksum')
            ->where('digital_object_id', $digitalObjectId)
            ->orderByDesc('generated_at')
            ->first();

        if (!$checksum) {
            return null;
        }

        $filePath = \AhgCore\Services\DigitalObjectService::resolveDiskPath($digitalObject) ?? '';

        $now = now()->format('Y-m-d H:i:s');
        $startTime = microtime(true);

        $status = 'fail';
        $actualValue = null;
        $errorMessage = null;

        if ($filePath === '' || !is_file($filePath)) {
            $errorMessage = 'File not found for digital object ' . $digitalObjectId;
        } else {
            $hashAlgo = str_replace('-', '', strtolower($checksum->algorithm));
            $actualValue = hash_file($hashAlgo, $filePath);
            if ($actualValue === $checksum->checksum_value) {
                $status = 'pass';
            }
        }

        $durationMs = (int) ((microtime(true) - $startTime) * 1000);

        $id = DB::table('preservation_fixity_check')->insertGetId([
            'digital_object_id' => $digitalObjectId,
            'checksum_id'       => $checksum->id,
            'algorithm'         => $checksum->algorithm,
            'expected_value'    => $checksum->checksum_value,
            'actual_value'      => $actualValue,
            'status'            => $status,
            'error_message'     => $errorMessage,
            'checked_at'        => $now,
            'checked_by'        => 'system',
            'duration_ms'       => $durationMs,
            'created_at'        => $now,
        ]);

        // Update checksum verification status
        DB::table('preservation_checksum')
            ->where('id', $checksum->id)
            ->update([
                'verified_at'         => $now,
                'verification_status' => $status === 'pass' ? 'verified' : 'failed',
            ]);

        $this->logEvent(
            $digitalObjectId,
            $digitalObject->object_id,
            'fixity_check',
            "Fixity check ({$checksum->algorithm}): expected={$checksum->checksum_value}, actual={$actualValue}",
            $status === 'pass' ? 'success' : 'failure'
        );

        return DB::table('preservation_fixity_check')->where('id', $id)->first();
    }

    /**
     * Recent fixity checks with digital object info.
     */
    public function getFixityLog(int $limit = 50, ?string $status = null): \Illuminate\Support\Collection
    {
        $query = DB::table('preservation_fixity_check as fc')
            ->leftJoin('digital_object as do', 'do.id', '=', 'fc.digital_object_id')
            ->select(
                'fc.*',
                'do.name as file_name',
                'do.path as file_path',
                'do.mime_type as file_mime_type'
            );

        if ($status) {
            $query->where('fc.status', $status);
        }

        return $query->orderByDesc('fc.checked_at')->limit($limit)->get();
    }

    /**
     * PREMIS events from preservation_event.
     */
    public function getEvents(int $limit = 50, ?int $digitalObjectId = null, ?string $eventType = null): \Illuminate\Support\Collection
    {
        $query = DB::table('preservation_event as pe')
            ->leftJoin('digital_object as do', 'do.id', '=', 'pe.digital_object_id')
            ->select(
                'pe.*',
                'do.name as file_name',
                'do.path as file_path'
            );

        if ($digitalObjectId) {
            $query->where('pe.digital_object_id', $digitalObjectId);
        }
        if ($eventType) {
            $query->where('pe.event_type', $eventType);
        }

        return $query->orderByDesc('pe.event_datetime')->limit($limit)->get();
    }

    /**
     * Insert a PREMIS preservation_event.
     */
    // ?int: digital_object_id is a NULLABLE FK. A package-level or
    // repository-level event has no single digital object, and callers were
    // passing 0 to satisfy the int type - which then violated the foreign key,
    // because there is no digital_object with id 0.
    public function logEvent(?int $digitalObjectId, ?int $ioId, string $type, string $detail, string $outcome): int
    {
        // A digital object can outlive its description (orphaned object_id); the
        // event still belongs on the object, so drop only the dead record link
        // rather than fail the FK and abort a whole sweep (#1733).
        if ($ioId && ! DB::table('information_object')->where('id', $ioId)->exists()) {
            $ioId = null;
        }
        $newId = DB::table('preservation_event')->insertGetId([
            'digital_object_id'    => $digitalObjectId,
            'information_object_id'=> $ioId,
            'event_type'           => $type,
            'event_datetime'       => now()->format('Y-m-d H:i:s'),
            'event_detail'         => $detail,
            'event_outcome'        => $outcome,
            'linking_agent_type'   => 'system',
            'linking_agent_value'  => 'heratio-preservation',
            'created_at'           => now()->format('Y-m-d H:i:s'),
        ]);
        \AhgCore\Support\AuditLog::captureMutation((int) ($ioId ?? $digitalObjectId), 'preservation_event', 'preservation_' . $type, [
            'data' => [
                'digital_object_id' => $digitalObjectId,
                'information_object_id' => $ioId,
                'type' => $type,
                'detail' => $detail,
                'outcome' => $outcome,
            ],
        ]);
        return (int) $newId;
    }

    /**
     * All formats from preservation_format with object counts.
     */
    public function getFormats(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_format as pf')
            ->leftJoin('preservation_object_format as pof', 'pof.format_id', '=', 'pf.id')
            ->select(
                'pf.*',
                DB::raw('COUNT(pof.id) as object_count')
            )
            ->groupBy('pf.id')
            ->orderBy('pf.format_name')
            ->get();
    }

    /**
     * Format info for a specific digital object from preservation_object_format.
     */
    public function getObjectFormat(int $digitalObjectId): ?object
    {
        return DB::table('preservation_object_format as pof')
            ->leftJoin('preservation_format as pf', 'pf.id', '=', 'pof.format_id')
            ->select(
                'pof.*',
                'pf.format_name as registry_format_name',
                'pf.risk_level',
                'pf.preservation_action',
                'pf.is_preservation_format'
            )
            ->where('pof.digital_object_id', $digitalObjectId)
            ->first();
    }

    /**
     * Recent virus scans from preservation_virus_scan.
     */
    public function getVirusScans(int $limit = 50): \Illuminate\Support\Collection
    {
        return DB::table('preservation_virus_scan as vs')
            ->leftJoin('digital_object as do', 'do.id', '=', 'vs.digital_object_id')
            ->select(
                'vs.*',
                'do.name as file_name',
                'do.path as file_path'
            )
            ->orderByDesc('vs.scanned_at')
            ->limit($limit)
            ->get();
    }

    /**
     * OAIS packages from preservation_package.
     */
    public function getPackages(int $limit = 50, ?string $type = null): \Illuminate\Support\Collection
    {
        $query = DB::table('preservation_package');

        if ($type) {
            $query->where('package_type', $type);
        }

        return $query->orderByDesc('created_at')->limit($limit)->get();
    }

    /**
     * Single package with its objects.
     */
    public function getPackage(int $id): ?object
    {
        $package = DB::table('preservation_package')->where('id', $id)->first();
        if (!$package) {
            return null;
        }

        $package->objects = DB::table('preservation_package_object as ppo')
            ->leftJoin('digital_object as do', 'do.id', '=', 'ppo.digital_object_id')
            ->select('ppo.*', 'do.name as digital_object_name', 'do.path as digital_object_path')
            ->where('ppo.package_id', $id)
            ->orderBy('ppo.sequence')
            ->get();

        $package->events = DB::table('preservation_package_event')
            ->where('package_id', $id)
            ->orderByDesc('event_datetime')
            ->get();

        return $package;
    }

    /**
     * Insert a new preservation_package with UUID.
     */
    public function createPackage(array $data): int
    {
        $data['uuid'] = $data['uuid'] ?? (string) Str::uuid();
        $data['created_at'] = $data['created_at'] ?? now()->format('Y-m-d H:i:s');

        $newId = DB::table('preservation_package')->insertGetId($data);
        \AhgCore\Support\AuditLog::captureMutation((int) $newId, 'preservation_package', 'create', [
            'data' => array_intersect_key($data, array_flip(['uuid', 'package_type', 'information_object_id', 'storage_path'])),
        ]);
        return (int) $newId;
    }

    /**
     * All preservation_policy records.
     */
    public function getPolicies(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_policy')
            ->orderBy('name')
            ->get();
    }

    /**
     * All preservation_workflow_schedule records.
     */
    public function getSchedules(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_workflow_schedule')
            ->orderBy('name')
            ->get();
    }

    /**
     * Recent runs for a given schedule.
     */
    public function getScheduleRuns(int $scheduleId, int $limit = 20): \Illuminate\Support\Collection
    {
        return DB::table('preservation_workflow_run')
            ->where('schedule_id', $scheduleId)
            ->orderByDesc('started_at')
            ->limit($limit)
            ->get();
    }

    /**
     * All preservation_replication_target records.
     */
    public function getReplicationTargets(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_replication_target')
            ->orderBy('name')
            ->get();
    }

    /**
     * preservation_stats for last N days.
     */
    public function getDailyStats(int $days = 30): \Illuminate\Support\Collection
    {
        return DB::table('preservation_stats')
            ->where('stat_date', '>=', now()->subDays($days)->format('Y-m-d'))
            ->orderBy('stat_date')
            ->get();
    }

    /**
     * At-risk formats with object counts (for dashboard).
     */
    public function getAtRiskFormats(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_format as pf')
            ->leftJoin('preservation_object_format as pof', 'pof.format_id', '=', 'pf.id')
            ->select(
                'pf.*',
                DB::raw('COUNT(pof.id) as object_count')
            )
            ->whereIn('pf.risk_level', ['high', 'critical'])
            ->groupBy('pf.id')
            ->orderByRaw("FIELD(pf.risk_level, 'critical', 'high')")
            ->get();
    }

    /**
     * Objects without checksums (for reports).
     */
    public function getObjectsWithoutChecksums(int $limit = 50): \Illuminate\Support\Collection
    {
        return DB::table('digital_object as do')
            ->leftJoin('preservation_checksum as pc', 'pc.digital_object_id', '=', 'do.id')
            ->whereNull('pc.id')
            ->select('do.*')
            ->limit($limit)
            ->get();
    }

    /**
     * Objects with stale fixity (last check > 90 days ago or never checked).
     */
    public function getStaleFixityObjects(int $days = 90, int $limit = 50): \Illuminate\Support\Collection
    {
        $cutoff = now()->subDays($days)->format('Y-m-d H:i:s');

        return DB::table('preservation_checksum as pc')
            ->leftJoin('digital_object as do', 'do.id', '=', 'pc.digital_object_id')
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('pc.verified_at')
                  ->orWhere('pc.verified_at', '<', $cutoff);
            })
            ->select('pc.*', 'do.name as file_name', 'do.path as file_path')
            ->orderBy('pc.verified_at')
            ->limit($limit)
            ->get();
    }

    /**
     * High-risk format objects (for reports).
     */
    public function getHighRiskFormatObjects(int $limit = 50): \Illuminate\Support\Collection
    {
        return DB::table('preservation_object_format as pof')
            ->join('preservation_format as pf', 'pf.id', '=', 'pof.format_id')
            ->leftJoin('digital_object as do', 'do.id', '=', 'pof.digital_object_id')
            ->whereIn('pf.risk_level', ['high', 'critical'])
            ->select(
                'pof.*',
                'pf.format_name as registry_format_name',
                'pf.risk_level',
                'pf.preservation_action',
                'do.name as file_name',
                'do.path as file_path'
            )
            ->orderByRaw("FIELD(pf.risk_level, 'critical', 'high')")
            ->limit($limit)
            ->get();
    }

    /**
     * Recent backup verifications.
     */
    public function getBackupVerifications(int $limit = 20): \Illuminate\Support\Collection
    {
        return DB::table('preservation_backup_verification')
            ->orderByDesc('verified_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Recent replication logs.
     */
    public function getReplicationLogs(int $limit = 20): \Illuminate\Support\Collection
    {
        return DB::table('preservation_replication_log as rl')
            ->leftJoin('preservation_replication_target as rt', 'rt.id', '=', 'rl.target_id')
            ->select('rl.*', 'rt.name as target_name')
            ->orderByDesc('rl.started_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Available format conversion tools and their capabilities.
     */
    public function getConversionTools(): array
    {
        $tools = [];

        // ImageMagick
        $im = @shell_exec('convert --version 2>&1');
        $tools['ImageMagick'] = [
            'available' => $im && str_contains($im, 'ImageMagick'),
            'version' => $im ? trim(explode("\n", $im)[0] ?? '') : '',
            'formats' => ['JPEG', 'PNG', 'BMP', 'GIF', 'TIFF'],
        ];

        // FFmpeg
        $ff = @shell_exec('ffmpeg -version 2>&1');
        $tools['FFmpeg'] = [
            'available' => $ff && str_contains($ff, 'ffmpeg'),
            'version' => $ff ? trim(explode("\n", $ff)[0] ?? '') : '',
            'formats' => ['MP3', 'AAC', 'OGG', 'WAV', 'MP4', 'MKV'],
        ];

        // Ghostscript
        $gs = @shell_exec('gs --version 2>&1');
        $tools['Ghostscript'] = [
            'available' => $gs && preg_match('/\d+\.\d+/', $gs),
            'version' => $gs ? 'Ghostscript ' . trim($gs) : '',
            'formats' => ['PDF', 'PDF/A'],
        ];

        // LibreOffice
        $lo = @shell_exec('libreoffice --version 2>&1');
        $tools['LibreOffice'] = [
            'available' => $lo && str_contains($lo, 'LibreOffice'),
            'version' => $lo ? trim($lo) : '',
            'formats' => ['DOC', 'DOCX', 'XLS', 'PPT', 'ODT'],
        ];

        return $tools;
    }

    /**
     * Format conversion statistics.
     */
    public function getConversionStats(): array
    {
        $stats = ['completed' => 0, 'processing' => 0, 'pending' => 0, 'failed' => 0];

        try {
            $rows = DB::table('preservation_conversion')
                ->select('status', DB::raw('COUNT(*) as cnt'))
                ->groupBy('status')
                ->get();

            foreach ($rows as $row) {
                $stats[$row->status] = $row->cnt;
            }
        } catch (\Exception $e) {
            // Table may not exist
        }

        return $stats;
    }

    /**
     * Recent format conversions.
     */
    public function getRecentConversions(int $limit = 20): \Illuminate\Support\Collection
    {
        try {
            return DB::table('preservation_conversion')
                ->orderByDesc('created_at')
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    /**
     * #1385 Phase 4 - normalization status counts from preservation_format_conversion
     * (the table NormalizationService writes to - distinct from the legacy
     * preservation_conversion surfaced by getConversionStats()).
     */
    public function getNormalizationStats(): array
    {
        $stats = ['completed' => 0, 'processing' => 0, 'failed' => 0];

        try {
            $rows = DB::table('preservation_format_conversion')
                ->select('status', DB::raw('COUNT(*) as cnt'))
                ->groupBy('status')
                ->get();

            foreach ($rows as $row) {
                $stats[$row->status] = (int) $row->cnt;
            }
        } catch (\Throwable $e) {
            // Table may not exist yet.
        }

        return $stats;
    }

    /**
     * #1385 Phase 4 - recent FAILED normalizations for operator triage, newest
     * first. Carries error_message + source DO so the dashboard can drill down
     * and offer a re-queue.
     */
    public function getFailedNormalizations(int $limit = 50): \Illuminate\Support\Collection
    {
        try {
            return DB::table('preservation_format_conversion')
                ->where('status', 'failed')
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Format identification statistics.
     */
    public function getIdentificationStats(): array
    {
        $total = DB::table('digital_object')->count();
        $identified = 0;
        $uniqueFormats = 0;

        try {
            $identified = DB::table('preservation_identification')
                ->distinct('digital_object_id')
                ->count('digital_object_id');

            $uniqueFormats = DB::table('preservation_identification')
                ->distinct('puid')
                ->count('puid');
        } catch (\Exception $e) {
            // Table may not exist
        }

        return [
            'total' => $total,
            'identified' => $identified,
            'unidentified' => $total - $identified,
            'unique_formats' => $uniqueFormats,
        ];
    }

    /**
     * Recent format identifications.
     */
    public function getRecentIdentifications(int $limit = 20): \Illuminate\Support\Collection
    {
        try {
            return DB::table('preservation_identification')
                ->orderByDesc('created_at')
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    /**
     * Get a digital object by ID with parent info.
     */
    public function getDigitalObject(int $id): ?object
    {
        return DB::table('digital_object as do')
            ->leftJoin('information_object as io', 'do.object_id', '=', 'io.id')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('io.id', '=', 'ioi.id')->where('ioi.culture', '=', 'en');
            })
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->select('do.*', 'ioi.title as object_title', 's.slug')
            ->where('do.id', $id)
            ->first();
    }

    /**
     * Get format info for a MIME type.
     */
    public function getFormatInfo(string $mimeType): ?object
    {
        try {
            return DB::table('preservation_format')
                ->where('mime_type', $mimeType)
                ->first();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get checksums for a digital object.
     */
    public function getObjectChecksums(int $digitalObjectId): \Illuminate\Support\Collection
    {
        try {
            return DB::table('preservation_checksum')
                ->where('digital_object_id', $digitalObjectId)
                ->orderBy('algorithm')
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    /**
     * Get PREMIS events for a digital object.
     */
    public function getObjectEvents(int $digitalObjectId, int $limit = 20): \Illuminate\Support\Collection
    {
        try {
            return DB::table('preservation_event')
                ->where('digital_object_id', $digitalObjectId)
                ->orderByDesc('event_datetime')
                ->limit($limit)
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    // ------------------------------------------------------------------
    // Record-level preservation view (moved from ahg-information-object-manage,
    // which had its own PreservationService over the same tables).
    // getNormalisedPackage() was getPackage() there; it returns the flat row
    // with size_on_disk + uppercased package_type, unlike getPackage() above.
    // ------------------------------------------------------------------

    /**
     * Get preservation packages linked to an information object.
     *
     * Modern AHG packages live in `preservation_package` and link to IOs via
     * `preservation_package_object` -> `digital_object` -> `information_object`.
     * Legacy AtoM AIPs live in the `aip` table linked via `aip.part_of` or
     * `digital_object.id`. We merge both stores so the index view sees all
     * packages regardless of which pipeline created them. Column shape is
     * normalised to `{ id, package_type, name, status, total_size, size_on_disk,
     * created_at }` so the index blade's `package_type` filter works.
     */
    public function getAipsForObject(int $objectId): Collection
    {
        $combined = collect();

        // Modern AHG packages via preservation_package_object -> digital_object
        try {
            $modern = DB::table('preservation_package as p')
                ->join('preservation_package_object as ppo', 'ppo.package_id', '=', 'p.id')
                ->join('digital_object as do', 'do.id', '=', 'ppo.digital_object_id')
                ->where('do.object_id', $objectId)
                ->select(
                    'p.id', 'p.uuid', 'p.name', 'p.package_type', 'p.status',
                    'p.total_size', 'p.created_at', 'p.export_path'
                )
                ->distinct()
                ->orderByDesc('p.created_at')
                ->get()
                ->map(function ($r) {
                    // Normalise package_type to uppercase so the view's
                    // ->where('package_type', 'DIP') filter is case-insensitive.
                    $r->package_type = strtoupper((string) $r->package_type);
                    // Map to size_on_disk for the view's $aips->sum('size_on_disk').
                    $r->size_on_disk = (int) ($r->total_size ?? 0);
                    return $r;
                });
            $combined = $combined->concat($modern);
        } catch (\Illuminate\Database\QueryException $e) {
            // preservation_package may not exist on legacy installs; fall through.
        }

        // Legacy AtoM AIPs via aip.part_of (and digital_object fallback)
        try {
            $legacy = DB::table('aip')
                ->where('part_of', $objectId)
                ->orderByDesc('created_at')
                ->get()
                ->map(function ($r) {
                    // Legacy aip rows are AIPs by definition; tag them so the
                    // view's package_type filter assigns them to the AIP bucket.
                    if (!isset($r->package_type)) $r->package_type = 'AIP';
                    if (!isset($r->size_on_disk) && isset($r->size)) $r->size_on_disk = (int) $r->size;
                    return $r;
                });
            $combined = $combined->concat($legacy);
        } catch (\Illuminate\Database\QueryException $e) {
            // aip table not present on Heratio-only installs.
        }

        return $combined->sortByDesc('created_at')->values();
    }

    /**
     * Load a single preservation_package row with normalised columns
     * (size_on_disk + uppercased package_type) so the view shapes are
     * consistent with whatever getAipsForObject returns.
     */
    public function getNormalisedPackage(int $packageId): ?object
    {
        try {
            $p = DB::table('preservation_package')->where('id', $packageId)->first();
            if (!$p) return null;
            $p->package_type = strtoupper((string) $p->package_type);
            $p->size_on_disk = (int) ($p->total_size ?? 0);
            return $p;
        } catch (\Illuminate\Database\QueryException $e) {
            return null;
        }
    }

    /**
     * List files in a preservation_package as preservation_package_object
     * rows joined to digital_object for friendly display data.
     */
    public function getPackageFiles(int $packageId): Collection
    {
        try {
            return DB::table('preservation_package_object as ppo')
                ->leftJoin('digital_object as do', 'do.id', '=', 'ppo.digital_object_id')
                ->where('ppo.package_id', $packageId)
                ->select(
                    'ppo.id', 'ppo.relative_path', 'ppo.file_name', 'ppo.file_size',
                    'ppo.mime_type', 'ppo.checksum_algorithm', 'ppo.checksum_value',
                    'ppo.object_role', 'ppo.sequence', 'ppo.added_at',
                    'do.id as digital_object_id', 'do.path as do_path'
                )
                ->orderBy('ppo.sequence')
                ->orderBy('ppo.id')
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Audit-trail events for a preservation_package, newest first.
     */
    public function getPackageEvents(int $packageId): Collection
    {
        try {
            return DB::table('preservation_package_event')
                ->where('package_id', $packageId)
                ->orderByDesc('event_datetime')
                ->orderByDesc('id')
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Update mutable fields on a preservation_package. Restricts to a
     * whitelist (name / description / status) so caller cannot poke at
     * uuid / package_type / checksum / object_count.
     */
    public function updatePackage(int $packageId, array $data): bool
    {
        try {
            $update = [];
            foreach (['name', 'description', 'status'] as $f) {
                if (array_key_exists($f, $data)) {
                    $v = $data[$f];
                    if (is_string($v)) $v = trim($v);
                    $update[$f] = $v === '' ? null : $v;
                }
            }
            if (empty($update)) return false;
            $update['updated_at'] = now();
            return DB::table('preservation_package')->where('id', $packageId)->update($update) > 0;
        } catch (\Illuminate\Database\QueryException $e) {
            return false;
        }
    }

    /**
     * BagIt-export an existing preservation_package row.
     *
     * Reads the linked preservation_package_object rows + their digital_object
     * source files, copies them into a BagIt 1.0 layout under
     *   storage_path('app/preservation/<uuid>/')
     * with bagit.txt + bag-info.txt + manifest-sha256.txt + tagmanifest-sha256.txt,
     * zips the bag to .../<uuid>.zip, then updates the package row's status to
     * 'exported' and stamps export_path + package_checksum + exported_at.
     *
     * Self-contained (does not depend on ahg-ingest's OaisPackagerService) so
     * the existing package row is exported in place rather than rebuilt.
     *
     * @return array{ok:bool, message:string, export_path?:string, checksum?:string}
     */
    public function exportPackage(int $packageId): array
    {
        $pkg = $this->getNormalisedPackage($packageId);
        if (!$pkg) {
            return ['ok' => false, 'message' => 'Package not found.'];
        }
        if (($pkg->status ?? '') === 'exported' && !empty($pkg->export_path) && is_file($pkg->export_path)) {
            return ['ok' => true, 'message' => 'Already exported.', 'export_path' => $pkg->export_path];
        }

        // Stamp a genuine build failure onto the package so it doesn't linger as a
        // silent "draft" that looks half-broken in the UI (#1436). The row is kept
        // (export_path stays null) so the operator can retry - createPackage reuses
        // a failed/draft row, and ahg:preservation-cleanup prunes stale ones.
        $fail = function (string $message) use ($packageId): array {
            try {
                DB::table('preservation_package')->where('id', $packageId)
                    ->update(['status' => 'failed', 'updated_at' => now()]);
                DB::table('preservation_package_event')->insert([
                    'package_id'     => $packageId,
                    'event_type'     => 'export',
                    'event_outcome'  => 'failure',
                    'event_detail'   => mb_substr($message, 0, 1000),
                    'event_datetime' => now(),
                    'agent_type'     => 'system',
                    'agent_value'    => 'PreservationService::exportPackage',
                ]);
            } catch (\Throwable $e) { /* event table optional */ }

            return ['ok' => false, 'message' => $message];
        };

        $files = $this->getPackageFiles($packageId);
        if ($files->isEmpty()) {
            return $fail('Package has no linked files to export.');
        }

        $exportRoot = storage_path('app/preservation');
        if (!is_dir($exportRoot)) @mkdir($exportRoot, 0775, true);

        // Surface permissions issues with a precise cause so the operator
        // doesn't have to guess. Common case: the dir was first created by
        // a CLI run as root and the web user (typically www-data) can't
        // write into it.
        clearstatcache(true, $exportRoot);
        if (!is_writable($exportRoot)) {
            $owner = function_exists('posix_getpwuid') && file_exists($exportRoot)
                ? (posix_getpwuid(fileowner($exportRoot))['name'] ?? '?')
                : '?';
            $webUser = function_exists('posix_geteuid') && function_exists('posix_getpwuid')
                ? (posix_getpwuid(posix_geteuid())['name'] ?? '?')
                : '?';
            return $fail('Export root is not writable by the web user: ' . $exportRoot
                . ' (owner=' . $owner . ', running as=' . $webUser
                . '). Fix: chown -R ' . $webUser . ':' . $webUser . ' ' . $exportRoot);
        }

        $workDir = $exportRoot . '/' . $pkg->uuid;
        $dataDir = $workDir . '/data';
        if (is_dir($workDir)) {
            $this->rmTree($workDir);
        }
        if (!@mkdir($dataDir, 0775, true)) {
            $err = error_get_last();
            return $fail('Cannot create work directory: ' . $workDir
                . ($err ? ' (' . ($err['message'] ?? '') . ')' : ''));
        }

        $manifestLines = [];
        $totalSize = 0;
        foreach ($files as $f) {
            $src = $this->resolveSourcePath($f);
            if (!$src || !is_file($src)) {
                Log::warning('[preservation] missing source file for package export', [
                    'package_id' => $packageId, 'file' => $f->relative_path,
                ]);
                continue;
            }
            $rel = ltrim((string) ($f->relative_path ?? $f->file_name), '/');
            // Force every file under data/ inside the bag.
            if (!str_starts_with($rel, 'data/')) {
                $rel = 'data/' . $rel;
            }
            $dest = $workDir . '/' . $rel;
            $destDir = dirname($dest);
            if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
            if (!@copy($src, $dest)) {
                continue;
            }
            $sha = hash_file('sha256', $dest) ?: '';
            $manifestLines[] = $sha . '  ' . $rel;
            $totalSize += filesize($dest) ?: 0;
        }

        if (empty($manifestLines)) {
            $this->rmTree($workDir);
            return $fail('No source files could be located on disk for this package.');
        }

        // BagIt declaration + bag-info + payload manifest + tag manifest.
        file_put_contents($workDir . '/bagit.txt',
            "BagIt-Version: 1.0\nTag-File-Character-Encoding: UTF-8\n");
        $bagInfo  = "Source-Organization: Heratio\n";
        $bagInfo .= "Bagging-Date: " . now()->toDateString() . "\n";
        $bagInfo .= "External-Identifier: " . $pkg->uuid . "\n";
        $bagInfo .= "External-Description: " . str_replace(["\r", "\n"], ' ', (string) $pkg->name) . "\n";
        $bagInfo .= "Package-Type: " . strtoupper((string) $pkg->package_type) . "\n";
        $bagInfo .= "Bag-Size: " . $totalSize . " bytes\n";
        $bagInfo .= "Payload-Oxum: {$totalSize}." . count($manifestLines) . "\n";
        file_put_contents($workDir . '/bag-info.txt', $bagInfo);

        file_put_contents($workDir . '/manifest-sha256.txt', implode("\n", $manifestLines) . "\n");
        $tagManifest = [];
        foreach (['bagit.txt', 'bag-info.txt', 'manifest-sha256.txt'] as $tag) {
            $tagPath = $workDir . '/' . $tag;
            if (is_file($tagPath)) {
                $tagManifest[] = hash_file('sha256', $tagPath) . '  ' . $tag;
            }
        }
        file_put_contents($workDir . '/tagmanifest-sha256.txt', implode("\n", $tagManifest) . "\n");

        $exportPath = $exportRoot . '/' . $pkg->uuid . '.zip';
        if (file_exists($exportPath)) @unlink($exportPath);
        $zip = new \ZipArchive();
        if ($zip->open($exportPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return $fail('Cannot open zip for writing: ' . $exportPath);
        }
        $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($workDir, \RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($rii as $item) {
            if ($item->isDir()) continue;
            $absolute = $item->getPathname();
            $relativeInZip = $pkg->uuid . '/' . substr($absolute, strlen($workDir) + 1);
            $zip->addFile($absolute, $relativeInZip);
        }
        $zip->close();
        $checksum = hash_file('sha256', $exportPath) ?: '';

        DB::table('preservation_package')->where('id', $packageId)->update([
            'status'           => 'exported',
            'export_path'      => $exportPath,
            'source_path'      => $workDir,
            'package_checksum' => $checksum,
            'object_count'     => count($manifestLines),
            'total_size'       => $totalSize,
            'updated_at'       => now(),
        ]);

        try {
            DB::table('preservation_package_event')->insert([
                'package_id'     => $packageId,
                'event_type'     => 'export',
                'event_outcome'  => 'success',
                'event_detail'   => 'BagIt export written to ' . $exportPath . ' (' . count($manifestLines) . ' files, ' . $totalSize . ' bytes, sha256 ' . substr($checksum, 0, 12) . '...).',
                'event_datetime' => now(),
                'agent_type'     => 'system',
                'agent_value'    => 'PreservationService::exportPackage',
            ]);
        } catch (\Throwable $e) { /* event table optional */ }

        return [
            'ok'           => true,
            'message'      => 'Exported ' . count($manifestLines) . ' file(s) into ' . basename($exportPath) . '.',
            'export_path'  => $exportPath,
            'checksum'     => $checksum,
        ];
    }

    /**
     * Resolve a preservation_package_object row's source file on disk.
     * Tries the linked digital_object's path first, falls back to the
     * heratio uploads root when path is relative.
     */
    private function resolveSourcePath(object $row): ?string
    {
        $name = (string) ($row->file_name ?? '');
        if ($name === '') {
            return null;
        }
        $uploads = rtrim((string) config('heratio.uploads_path', config('heratio.storage_path') . '/uploads'), '/');

        if (!empty($row->do_path)) {
            $web = (string) $row->do_path;
            // do_path is the WEB path (e.g. /uploads/r/<...>/); the physical file
            // lives at <uploads_path>/<path minus the /uploads/ prefix>/<name>,
            // because /uploads/ is the nginx alias for <uploads_path>. Without
            // stripping the prefix we build <uploads_path>/uploads/... (doubled)
            // and miss the file - notably import layouts like
            // /uploads/r/<repo>/<hash>/. Strip it, then try sensible fallbacks.
            $stripped = ltrim((string) preg_replace('#^/?uploads/#', '', $web), '/');
            $candidates = [
                $uploads . '/' . $stripped . $name,          // uploads_path + stripped path
                rtrim($web, '/') . '/' . $name,              // already-absolute (legacy)
                $uploads . '/' . ltrim($web, '/') . $name,   // legacy unstripped
            ];
            foreach ($candidates as $c) {
                if (is_file($c)) {
                    return $c;
                }
            }
        }

        // Last resort: shallow glob for the filename under the uploads root
        // (PHP glob '**' does not recurse, so widen a few explicit levels).
        try {
            if ($uploads !== '') {
                foreach (['/*/', '/*/*/', '/*/*/*/', '/**/'] as $depth) {
                    $g = glob($uploads . $depth . $name);
                    if (!empty($g) && is_file($g[0])) {
                        return $g[0];
                    }
                }
            }
        } catch (\Throwable $e) {}

        return null;
    }

    private function rmTree(string $dir): void
    {
        if (!is_dir($dir)) return;
        $rii = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($rii as $item) {
            if ($item->isDir()) @rmdir($item->getPathname());
            else @unlink($item->getPathname());
        }
        @rmdir($dir);
    }

    /**
     * Get PREMIS objects for an information object.
     */
    public function getPremisObjects(int $objectId): Collection
    {
        try {
            return DB::table('premis_object')
                ->where('information_object_id', $objectId)
                ->orderByDesc('date_ingested')
                ->get();
        } catch (\Illuminate\Database\QueryException $e) {
            return collect();
        }
    }

    /**
     * Get a single AIP with full details.
     */
    public function getAipDetails(int $aipId): ?object
    {
        try {
            $aip = DB::table('aip')
                ->where('id', $aipId)
                ->first();

            if (!$aip) {
                return null;
            }

            // Resolve type name if type_id exists
            if ($aip->type_id) {
                $aip->type_name = DB::table('term_i18n')
                    ->where('id', $aip->type_id)
                    ->where('culture', app()->getLocale())
                    ->value('name');
            }

            // Get related PREMIS objects if this AIP is linked to an IO
            if ($aip->part_of) {
                $aip->premis_objects = DB::table('premis_object')
                    ->where('information_object_id', $aip->part_of)
                    ->get();
            }

            return $aip;
        } catch (\Illuminate\Database\QueryException $e) {
            return null;
        }
    }
}
