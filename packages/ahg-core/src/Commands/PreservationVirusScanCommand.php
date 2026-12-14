<?php

namespace AhgCore\Commands;

use AhgPreservation\Services\PreservationService;
use AhgPreservation\Tools\ClamAVTool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PreservationVirusScanCommand extends Command
{
    protected $signature = 'ahg:preservation-virus-scan
        {--limit=200 : Max digital_objects to scan in this run}
        {--unscanned : Only scan digital_objects that were never really scanned (failed scans are retried)}
        {--report : Show recent virus scan history and exit}
        {--clamav-binary=clamscan : Path to ClamAV CLI}';

    protected $description = 'Scan files for malware via ClamAV; logs to preservation_event';

    public function handle(PreservationService $svc): int
    {
        if ($this->option('report')) {
            $rows = $svc->getVirusScans(50);
            $this->info('=== recent virus scans (50) ===');
            foreach ($rows as $r) {
                $this->line(sprintf('  %s do=%-7s status=%-10s detail=%s',
                    $r->scanned_at ?? '-', $r->digital_object_id ?? '-', $r->status ?? '-', mb_strimwidth((string) ($r->detail ?? ''), 0, 80, '...')));
            }

            return self::SUCCESS;
        }

        $bin = (string) $this->option('clamav-binary');
        $scanner = new ClamAVTool($bin);
        if (! $scanner->isAvailable()) {
            $this->error("ClamAV binary '{$bin}' not found in PATH. Install clamav or pass --clamav-binary=/full/path.");

            return self::FAILURE;
        }
        // Pick targets: digital_objects with no scan event yet (when --unscanned), capped to --limit.
        $limit = max(1, (int) $this->option('limit'));
        $q = DB::table('digital_object as do')->select('do.id', 'do.path', 'do.name');
        if ($this->option('unscanned')) {
            // A real result only. Before December 2026 a tool that cannot scan was
            // recorded as "clean", and a scanner error as "infected": scan those again.
            $q->whereNotExists(fn ($w) => $w->from('preservation_virus_scan as vs')
                ->whereColumn('vs.digital_object_id', 'do.id')
                ->whereIn('vs.status', ['clean', 'infected'])
                ->whereRaw("COALESCE(vs.engine_version, '') NOT LIKE 'null%' AND COALESCE(vs.engine_version, '') NOT LIKE '%identify-only%'")
                ->whereRaw("COALESCE(vs.threat_name, '') NOT LIKE '%ERROR%'"));
            // Files that failed before go last, so they cannot crowd out new ones.
            $q->orderByRaw('(SELECT COUNT(*) FROM preservation_virus_scan v WHERE v.digital_object_id = do.id)')->orderBy('do.id');
        }
        $rows = $q->limit($limit)->get();
        $this->info("scanning {$rows->count()} digital_objects");

        $clean = 0;
        $infected = 0;
        $errors = 0;
        $skipped = 0;
        foreach ($rows as $r) {
            // path is the web folder (/uploads/r/...): the shared resolver strips
            // /uploads, so the file is actually found (#1733).
            $full = \AhgCore\Services\DigitalObjectService::resolveDiskPath($r) ?? '';
            if ($full === '' || ! is_file($full)) {
                $skipped++;

                continue;
            }
            try {
                $scan = $scanner->scan($full);
                $detail = 'Malware scan via '.$scan['scanner_version'].($scan['threats'] ? ' threats='.implode(',', $scan['threats']) : '');
            } catch (\Throwable $e) {
                $scan = ['status' => 'error', 'threats' => [], 'scanner_version' => ''];
                $detail = 'Malware scan failed: '.$e->getMessage();
            }
            $status = $scan['status'];
            $svc->logEvent((int) $r->id, null, 'virus_scan', $detail, $status);
            // The dashboard and Virus Scans page count preservation_virus_scan, not events.
            DB::table('preservation_virus_scan')->insert([
                'digital_object_id' => (int) $r->id, 'scan_engine' => 'ClamAV', 'file_path' => $full,
                'engine_version' => mb_substr($scan['scanner_version'], 0, 50) ?: null,
                'file_size' => @filesize($full) ?: null, 'scanned_at' => now(), 'scanned_by' => 'ahg:preservation-virus-scan',
                'status' => $status, 'threat_name' => $scan['threats'] ? mb_substr(implode(', ', $scan['threats']), 0, 255) : null,
                'error_message' => $status === 'error' ? $detail : null, 'created_at' => now(),
            ]);
            match ($status) {
                'clean' => $clean++,
                'infected' => $infected++,
                default => $errors++,
            };
            if ($status !== 'clean') {
                $this->line('  '.strtoupper($status)." do={$r->id} path={$full}".($status === 'error' ? " ({$detail})" : ''));
            }
        }
        $this->info("done; clean={$clean} infected={$infected} errors={$errors} skipped={$skipped}");

        // A few unreadable files are reported above; a scanner that could not scan
        // anything is a failed run.
        return $infected > 0 || ($errors > 0 && $clean === 0) ? self::FAILURE : self::SUCCESS;
    }
}
