<?php

/**
 * IngestCommitRunner - Heratio ingest
 *
 * Walks the ingest_row rows for a given session, applies each row's
 * mapped data to create an information_object (and optionally attach a
 * digital_object), tracks progress via ingest_job, and runs the OAIS
 * packager when session flags request SIP/AIP/DIP output.
 *
 * Closes the long-standing gap where the wizard's Commit step had no
 * actual runner - clicking "Approve → Commit" previously just flipped
 * the session status to 'commit' and sat waiting for a job nobody
 * created. This is that job.
 *
 * Invocation:
 *   - Queue: IngestCommitJob::dispatch($sessionId)  (future)
 *   - CLI:   php artisan ahg:ingest-commit <session_id>
 *   - Web:   POST from commit.blade.php "Start commit" button
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IngestCommitRunner
{
    public function __construct(
        protected IngestService $ingest,
        protected OaisPackagerService $packager,
        protected SectorRecordWriter $records,
    ) {}

    /**
     * Run the commit for one session. Idempotent on already-created rows
     * (skips rows where created_atom_id is already set).
     *
     * @return array{job_id:int,total:int,processed:int,created:int,errors:int}
     */
    public function run(int $sessionId): array
    {
        $session = DB::table('ingest_session')->where('id', $sessionId)->first();
        if (!$session) {
            throw new \RuntimeException("Ingest session {$sessionId} not found");
        }

        // Find an open job or create a fresh one.
        $job = DB::table('ingest_job')
            ->where('session_id', $sessionId)
            ->whereIn('status', ['queued', 'running'])
            ->orderByDesc('id')
            ->first();
        if (!$job) {
            $jobId = DB::table('ingest_job')->insertGetId([
                'session_id' => $sessionId,
                'status' => 'running',
                'total_rows' => 0,
                'processed_rows' => 0,
                'created_records' => 0,
                'created_dos' => 0,
                'error_count' => 0,
                'started_at' => now(),
                'created_at' => now(),
            ]);
        } else {
            $jobId = (int) $job->id;
            DB::table('ingest_job')->where('id', $jobId)->update([
                'status' => 'running',
                'started_at' => $job->started_at ?: now(),
            ]);
        }

        $rows = DB::table('ingest_row')
            ->where('session_id', $sessionId)
            ->where('is_valid', 1)
            ->where('is_excluded', 0)
            ->whereNull('created_atom_id')
            ->whereNull('created_accession_id')
            ->orderBy('row_number')
            ->get();
        if (($session->parent_placement ?? null) === 'csv_hierarchy') {
            $rows = IngestRowOrder::parentsFirst($rows);
        }

        $total = $rows->count();
        DB::table('ingest_job')->where('id', $jobId)->update(['total_rows' => $total]);

        $processed = 0;
        $created = 0;
        $createdDos = 0;
        $errors = [];
        $createdIoIds = [];

        // "Create records" off: the import is only checked. The rows stay as they
        // are, so turning it on and committing again imports them.
        $createRecords = (int) ($session->output_create_records ?? 1) === 1;
        foreach ($createRecords ? $rows : [] as $row) {
            try {
                $result = $this->commitOneRow($row, $session);
                foreach ($result['notes'] ?? [] as $note) {
                    $errors[] = ['row' => $row->row_number, 'error' => $note];
                }
                if (! empty($result['accession_id'])) {
                    $created++;
                }
                if ($result['io_id']) {
                    $createdIoIds[] = $result['io_id'];
                    $created++;
                }
                if ($result['do_id']) {
                    $createdDos++;
                }
                DB::table('ingest_row')->where('id', $row->id)->update([
                    'created_atom_id' => $result['io_id'],
                    'created_do_id' => $result['do_id'],
                    'created_accession_id' => $result['accession_id'] ?? null,
                ]);
                $processed++;
            } catch (\Throwable $e) {
                $errors[] = ['row' => $row->row_number, 'error' => $this->plain($e)];
                Log::warning("[ahg-ingest] commit row {$row->row_number} failed: " . $e->getMessage());
            }

            if ($processed % 10 === 0) {
                DB::table('ingest_job')->where('id', $jobId)->update([
                    'processed_rows' => $processed,
                    'created_records' => $created,
                    'created_dos' => $createdDos,
                    'error_count' => count($errors),
                    'error_log' => json_encode($errors),
                ]);
            }
        }

        // Packaging stage - run the OAIS packager for every new IO when the
        // session has any output_generate_* flag set.
        $packageBuild = [
            'sip' => !empty($session->output_generate_sip),
            'aip' => !empty($session->output_generate_aip),
            'dip' => !empty($session->output_generate_dip),
        ];
        $packages = [];
        if (array_filter($packageBuild) && !empty($createdIoIds)) {
            // A package wraps files; a record imported from metadata only (no
            // digital object) has nothing to package. That is not an error - it
            // was counted as three per record ("12 errors" for a 4-row CSV).
            $withFiles = array_flip(DB::table('digital_object')->whereIn('object_id', $createdIoIds)
                ->whereNull('parent_id')->distinct()->pluck('object_id')->map(fn ($v) => (int) $v)->all());
            foreach ($createdIoIds as $ioId) {
                if (! isset($withFiles[(int) $ioId])) {
                    continue;
                }
                foreach ($packageBuild as $type => $enabled) {
                    if (!$enabled) { continue; }
                    try {
                        $built = $this->packager->buildPackage($ioId, $type, [
                            'originator' => $session->title ?: 'heratio-ingest',
                            'export_path' => $session->{'output_' . $type . '_path'} ?: null,
                            'created_by' => $session->user_id ?? null,
                        ]);
                        $packages[$type.'_package_id'] ??= $built; // the report says which kinds were made
                    } catch (\Throwable $e) {
                        $errors[] = [
                            'row' => 'packaging',
                            'error' => "{$type} build failed for IO {$ioId}: " . $this->plain($e),
                        ];
                    }
                }
            }
        }

        $finalStatus = count($errors) === 0 ? 'completed' : 'completed_with_errors';
        DB::table('ingest_job')->where('id', $jobId)->update([
            'status' => $finalStatus,
            'total_rows' => $total,
            'processed_rows' => $processed,
            'created_records' => $created,
            'created_dos' => $createdDos,
            'error_count' => count($errors),
            'error_log' => json_encode($errors),
            'completed_at' => now(),
        ] + $packages);
        DB::table('ingest_session')->where('id', $sessionId)->update([
            'status' => $createRecords ? 'completed' : 'commit',
            'updated_at' => now(),
        ]);

        return [
            'job_id' => $jobId,
            'total' => $total,
            'processed' => $processed,
            'created' => $created,
            'errors' => count($errors),
        ];
    }

    // ----------------------------------------------------------------
    // Per-row commit
    // ----------------------------------------------------------------

    protected function commitOneRow(object $row, object $session): array
    {
        $data = $row->enriched_data ?: $row->data;
        $fields = IngestFields::canonical(is_string($data) ? (json_decode($data, true) ?: []) : (array) $data);
        $fields['title'] ??= $row->title ?: __('Untitled');
        $notes = [];
        $file = $this->rowFile($row, $fields, $session, $notes);

        if (IngestFields::isAccession($session)) {
            $writer = new IngestAccessionWriter;
            $accessionId = $writer->create($fields);
            if ($file) {
                $writer->attach($accessionId, $file, $session->user_id ?? null);
            }

            return ['io_id' => null, 'do_id' => null, 'accession_id' => $accessionId, 'notes' => $notes];
        }

        $sector = SectorImportFields::sectorOf($session);
        $level = $fields['levelOfDescription'] ?? $row->level_of_description ?? null;
        $parentId = (new IngestParentResolver)->resolve($row, $session, fn (string $name) => $this->resolveLod($name));
        $culture = $sector ? 'en' : IngestFields::culture($fields);
        $meta = array_filter([
            'title' => $fields['title'],
            'identifier' => $fields['identifier'] ?? null,
            'parent_id' => $parentId,
            'repository_id' => ($sector ? null : IngestFields::repositoryId($fields['repository'] ?? null)) ?? $session->repository_id ?? null,
            'level_of_description_id' => $level ? $this->resolveLod((string) $level) : null,
            'scope_and_content' => $fields['scopeAndContent'] ?? null,
            'extent_and_medium' => $fields['extentAndMedium'] ?? null,
            'source_standard' => $session->standard ?? null,
            'culture' => $culture,
        ], fn ($v) => $v !== null && $v !== '') + $this->records->isadText($fields);

        // A gallery or museum session: the row becomes a real sector record,
        // stored by the service the edit form uses (audit I1). A file on the
        // row is then attached to that record by ingestFile().
        $sectorIoId = $this->records->create($session, $fields, $parentId);
        if ($sectorIoId) {
            $meta = $this->records->existingRecordMeta($sectorIoId, $meta);
        }

        if (! $file) {
            $ioId = $sectorIoId ?? \AhgInformationObjectManage\Services\InformationObjectService::create($meta, $culture);
            array_push($notes, ...$this->afterCreate((int) $ioId, $session, $fields, $sector));
            // #109: text-only AI steps still run when there's no DO (NER /
            // summarize / spellcheck / translate work on the record's text).
            $this->runAiSteps($session, $ioId, 0, null);

            return ['io_id' => $ioId, 'do_id' => null, 'notes' => $notes];
        }

        $result = $this->ingest->ingestFile((int) $session->id, $file, $meta, basename($file));
        $ioId = (int) $result['io_id'];
        $doId = (int) ($result['do_id'] ?? 0);
        if ($sectorIoId || ! $result['was_existing_io']) {
            array_push($notes, ...$this->afterCreate($ioId, $session, $fields, $sector));
        } else {
            $notes[] = __('A record with identifier :id already exists there, so only the file was added to it.', ['id' => $meta['identifier'] ?? '']);
        }
        $this->ingest->makeDerivatives($session, $doId);
        // #109: per-row AI steps the session asks for; they never break the row.
        $master = DB::table('digital_object')->where('id', $doId)->first();
        $stored = $master ? \AhgCore\Services\DigitalObjectService::resolveDiskPath($master) : null;
        $this->runAiSteps($session, $ioId, $doId, $stored ?: $file);
        // Archivematica-style preservation baseline (fixity + PRONOM +
        // PREMIS) on every ingested digital object, regardless of toggles.
        $this->runPreservationBaseline($ioId, $doId, $session);

        return ['io_id' => $ioId, 'do_id' => $doId, 'notes' => $notes];
    }

    /** Dates, creator, access points, notes and the custodial source of a new record. */
    private function afterCreate(int $ioId, object $session, array $fields, ?string $sector): array
    {
        $this->records->afterCreate($ioId, $session, $fields);
        $this->recordCustodialProvenance($ioId, $fields);
        if ($sector) {
            return [];
        }
        $mayPublish = empty($session->user_id) || \AhgCore\Services\AclService::hasPermission((int) $session->user_id, 'publish');

        return (new IngestRowExtras)->apply($ioId, $fields, $mayPublish);
    }

    /**
     * The file a row names, ready to be moved onto its record: checked against
     * the folders this import may read (heratio#1395) and scanned when the
     * session asks for it. A file that was not uploaded with this import is
     * copied first, so the original stays where it is. A file that cannot be
     * used is reported on the row; it used to be left out without a word.
     */
    private function rowFile(object $row, array $fields, object $session, array &$notes): ?string
    {
        $path = trim((string) ($row->digital_object_path ?: ($fields['digitalObjectPath'] ?? '')));
        if ($path === '') {
            return null;
        }
        [$real, $problem] = IngestPaths::file($path, $session);
        if ($real === null) {
            $notes[] = $problem;

            return null;
        }
        if ((int) ($session->process_virus_scan ?? 0) === 1) {
            $this->virusCheck($real);
        }
        if (IngestPaths::mayMove($real, $session)) {
            return $real;
        }
        $dir = IngestPaths::staging((int) $session->id).'/copy-'.$row->id;
        if ((! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) || ! @copy($real, $dir.'/'.basename($real))) {
            throw new IngestFileException(__('The file :name could not be copied.', ['name' => basename($real)]));
        }

        return $dir.'/'.basename($real);
    }

    /** An error for the report: ours as written, anything from the database or PHP in plain words (the log has it in full). */
    private function plain(\Throwable $e): string
    {
        return $e instanceof \RuntimeException && ! $e instanceof \PDOException
            ? substr($e->getMessage(), 0, 500)
            : __('This row could not be saved. The server log has the details.');
    }

    /**
     * Refuse an infected file before it is attached; the row fails with the
     * threat named. A missing scanner is logged and the file goes ahead, as
     * in the scanner pipeline.
     */
    protected function virusCheck(string $path): void
    {
        $clam = class_exists(\AhgPreservation\Tools\ClamAVTool::class) ? new \AhgPreservation\Tools\ClamAVTool : null;
        if (! $clam || ! $clam->isAvailable()) {
            Log::warning('[ingest] virus scan requested but clamscan is not installed; '.basename($path).' not scanned');

            return;
        }
        $r = $clam->scan($path);
        if (empty($r['clean'])) {
            throw new IngestFileException(__('The virus scan found a threat: :name', ['name' => implode(', ', $r['threats'] ?? []) ?: __('unknown')]));
        }
    }

    /**
     * Write a custodial provenance entry (chain-of-custody / source / donor)
     * for an ingested IO when the batch captured one (folder/directory ingest
     * carries it on every row's data as `provenanceSource`). Decoupled via
     * class_exists/app() so ahg-ingest still installs without the provenance
     * package, and fail-soft - a provenance hiccup must not break the commit.
     */
    protected function recordCustodialProvenance(int $ioId, array $fields): void
    {
        if ($ioId <= 0) {
            return;
        }
        $source = trim((string) ($fields['provenanceSource'] ?? ''));
        if ($source === '') {
            return;
        }
        if (! class_exists(\AhgInformationObjectManage\Services\ProvenanceService::class)) {
            return;
        }
        try {
            app(\AhgInformationObjectManage\Services\ProvenanceService::class)->createEntry([
                'information_object_id' => $ioId,
                'owner_name'            => $source,
                'owner_type'            => 'unknown',
                'transfer_type'         => 'unknown',
                'certainty'             => 'unknown',
                'notes'                 => 'Recorded automatically on Data Ingest (batch source).',
            ]);
        } catch (\Throwable $e) {
            Log::warning('[ingest-provenance] custodial entry failed for IO ' . $ioId . ': ' . $e->getMessage());
        }
    }

    /**
     * #109 AI-step runtime orchestration. Each per-row step gates on the
     * corresponding ingest_session.process_* column + the global enable
     * setting (which the configure form already pre-fills the column
     * from). Steps that need a binary file are skipped when $digitalObjectPath
     * is null (text-only ingest); text-field steps still run.
     *
     * Failures are non-fatal + logged. The surrounding ingest commit
     * succeeds regardless - operator can re-run failed steps later via
     * the relevant AI service's own re-process command.
     */
    protected function runAiSteps(object $session, int $ioId, int $doId, ?string $filePath): void
    {
        $log = static function (string $step, string $msg, array $ctx = []) use ($ioId, $doId): void {
            \Illuminate\Support\Facades\Log::info('[ingest-ai-step] ' . $step . ': ' . $msg,
                array_merge(['io_id' => $ioId, 'do_id' => $doId], $ctx));
        };

        $tryStep = static function (string $name, callable $fn) use ($log): void {
            try {
                $fn();
            } catch (\Throwable $e) {
                $log($name, 'failed: ' . $e->getMessage());
            }
        };

        // Each gate is a tinyint column. Cast defensively to int because the
        // session row may carry boolean / string values depending on driver.
        $on = static fn ($v) => $v !== null && (int) $v === 1;

        if ($filePath && $doId > 0 && $on($session->process_ocr ?? null)) {
            $tryStep('ocr', fn () => \AhgAiServices\Jobs\IngestAiStepJob::dispatch('ocr', $ioId, $doId));
        }

        if ($filePath && $on($session->process_format_id ?? null)) {
            $tryStep('format_id', function () use ($filePath, $log) {
                if (!class_exists(\AhgAiServices\Services\FormatIdService::class)) {
                    $log('format_id', 'service class not present, skipping'); return;
                }
                $svc = app(\AhgAiServices\Services\FormatIdService::class);
                if (method_exists($svc, 'identify')) { $svc->identify($filePath); }
            });
        }

        if ($filePath && $on($session->process_face_detect ?? null) && $doId > 0) {
            $tryStep('face_detect', function () use ($doId) {
                $svc = new \AhgCore\Services\FaceDetectionService();
                if ($svc->isEnabled()) {
                    $svc->detectAndStore($doId);
                }
            });
        }

        // Text-field steps: NER / Summarize / Spellcheck / Translate run on
        // IO text content regardless of whether a DO exists. Each consults
        // the relevant ahg-ai-services class through its existing service
        // interface - the runner's role is to fire the gate, not to know
        // the per-service implementation details.
        if ($on($session->process_ner ?? null)) {
            // Drained by ahg:ai-process-pending (scheduled every 5 minutes).
            $tryStep('ner', fn () => DB::table('ahg_ai_pending_extraction')->insert([
                'object_id' => $ioId, 'digital_object_id' => $doId ?: null, 'task_type' => 'ner', 'status' => 'pending',
            ]));
        }

        // #69 master gates: ahg_ner_settings.{summarizer|spellcheck|translation}_enabled
        // operator-global kill switch on top of the per-session toggle. Both must be
        // on for the step to run. Helper short-circuits when the table is missing.
        $aiOn = class_exists(\AhgAiServices\Support\AiServicesSettings::class);
        $queue = fn (string $step, ?string $lang = null) => $tryStep($step,
            fn () => \AhgAiServices\Jobs\IngestAiStepJob::dispatch($step, $ioId, $doId, $lang));

        if ($on($session->process_summarize ?? null)
            && (!$aiOn || \AhgAiServices\Support\AiServicesSettings::summarizerEnabled())) {
            $queue('summarize');
        }
        if ($on($session->process_spellcheck ?? null)
            && (!$aiOn || \AhgAiServices\Support\AiServicesSettings::spellcheckEnabled())) {
            $queue('spellcheck');
        }
        if ($on($session->process_translate ?? null)
            && (!$aiOn || \AhgAiServices\Support\AiServicesSettings::translationEnabled())) {
            $queue('translate', (string) ($session->process_translate_lang
                ?? (\AhgAiServices\Support\AiServicesSettings::spellcheckLanguage() ?: 'af')));
        }

        // Per-page document type and privacy screening (heratio#1584), when
        // the settings ask for it on ingest; queued, PDFs only.
        if ($filePath && strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'pdf'
            && class_exists(\AhgAiServices\Services\PageClassifier::class)
            && \AhgAiServices\Services\PageClassifier::wantsOnIngest($ioId)) {
            $tryStep('classify_pages', fn () => \AhgAiServices\Jobs\ClassifyPagesJob::dispatch($ioId));
        }
    }

    /**
     * Archivematica-style preservation baseline for every ingested digital
     * object: fixity checksum + PRONOM format identification (into the
     * preservation registry) + a PREMIS "ingestion" event. Decoupled via
     * class_exists/app() so ahg-ingest still installs without ahg-preservation;
     * every step is fail-soft - a preservation hiccup must not break the
     * already-saved row. This is what makes ingested objects appear in the
     * Digital Preservation dashboard with full provenance.
     */
    protected function runPreservationBaseline(int $ioId, int $doId, ?object $session = null): void
    {
        if ($doId <= 0) {
            return; // no digital object to preserve
        }

        if (class_exists(\AhgPreservation\Services\PreservationService::class)) {
            try {
                $svc = app(\AhgPreservation\Services\PreservationService::class);
                // Fixity checksum baseline
                $svc->generateChecksum($doId, 'sha256');
                // PREMIS ingestion event
                $svc->logEvent(
                    $doId,
                    $ioId ?: null,
                    'ingestion',
                    'Digital object ingested via Data Ingest',
                    'success'
                );
            } catch (\Throwable $e) {
                Log::warning('[ingest-preservation] baseline failed for DO ' . $doId . ': ' . $e->getMessage());
            }
        }

        // PRONOM format identification into the preservation registry.
        if (class_exists(\AhgPreservation\Services\PronomIdentificationService::class)) {
            try {
                app(\AhgPreservation\Services\PronomIdentificationService::class)
                    ->identifyDigitalObject($doId);
            } catch (\Throwable $e) {
                Log::warning('[ingest-preservation] PRONOM id failed for DO ' . $doId . ': ' . $e->getMessage());
            }
        }

        // #1385 - normalization to a preservation master. Opt-in per session,
        // queued (slow), fail-soft. PRONOM ran above so the rule matcher can
        // key on the identified format.
        $normalize = $session && (int) ($session->process_normalize ?? 0) === 1;
        if ($normalize && class_exists(\AhgPreservation\Jobs\NormalizeDigitalObjectJob::class)) {
            try {
                // Preservation master + access copy (#1385 Phase 2). Each job
                // no-ops when no rule matches the format.
                \AhgPreservation\Jobs\NormalizeDigitalObjectJob::dispatch($doId, 'preservation');
                \AhgPreservation\Jobs\NormalizeDigitalObjectJob::dispatch($doId, 'access');
            } catch (\Throwable $e) {
                Log::warning('[ingest-preservation] normalize dispatch failed for DO ' . $doId . ': ' . $e->getMessage());
            }
        }
    }

    /** A level of description by name, in any language of the site. */
    protected function resolveLod(string $label): ?int
    {
        return IngestFields::levelId($label);
    }
}
