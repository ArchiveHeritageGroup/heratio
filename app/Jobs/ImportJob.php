<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Import Job - processes XML (EAD) and CSV file imports for information objects.
 *
 * Migrated from arFileImportJob. Handles:
 *  - EAD XML: parse archival descriptions, create information_object + i18n + object + slug
 *  - CSV: parse rows, map columns, create/update/delete records
 *
 * Logs progress to the `job` table (matching the existing schema).
 */
class ImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // A CSV/XML import creates many IOs (row -> object + i18n + slug + status +
    // closure + ES index), which easily exceeds the worker's 60s default and was
    // force-killed as a TimeoutExceededException, leaving the job row stuck at
    // "In progress". Give it real headroom, and do NOT retry - a retried partial
    // import duplicates records (this is why re-submitting spawned several
    // "In progress" jobs). failOnTimeout makes failed() fire on a timeout too.
    public int $timeout = 1800;

    public int $tries = 1;

    /** Above this many changed records the whole index is rebuilt instead. */
    protected const FULL_REINDEX_FROM = 5000;

    /** When handle() began, for the search update of what this import changed. */
    protected string $startedAt = '';

    public bool $failOnTimeout = true;

    // Job status IDs (term_i18n)
    const STATUS_IN_PROGRESS = 183;

    const STATUS_COMPLETED = 184;

    const STATUS_ERROR = 185;

    protected string $filePath;

    protected string $importType;   // 'xml' or 'csv'

    protected string $objectType;   // e.g. 'informationObject'

    protected string $updateType;   // 'create', 'match-and-update', 'delete-and-replace'

    protected ?string $parentSlug;

    protected int $jobRecordId = 0;

    protected array $errors = [];

    protected ?\App\Services\Import\DescriptionImporter $descriptionImporter = null;

    protected int $importedCount = 0;

    /** Cached actor entity-type map: lower(name) => term id. */
    protected ?array $entityTypeCache = null;

    public function __construct(
        string $filePath,
        string $importType,
        string $objectType,
        string $updateType,
        ?string $parentSlug = null,
        protected array $options = []
    ) {
        $this->filePath = $filePath;
        $this->importType = $importType;
        $this->objectType = $objectType;
        $this->updateType = $updateType;
        $this->parentSlug = $parentSlug;
    }

    public function handle(): void
    {
        $this->createJobRecord();
        // One second early, so a record written in the same second still counts.
        $this->startedAt = now()->subSecond()->format('Y-m-d H:i:s');
        $this->log("Starting {$this->importType} import: {$this->objectType} (update: {$this->updateType})");

        try {
            // Resolve via the 'local' disk so the root is correct regardless of
            // Laravel version - Laravel 11 moved the 'local' disk root from
            // storage/app to storage/app/private, where ImportController's
            // storeAs(..., 'local') now writes. Fall back to the legacy
            // storage/app/<path> layout for older uploads.
            $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($this->filePath);
            if (! file_exists($fullPath) && file_exists(storage_path('app/'.$this->filePath))) {
                $fullPath = storage_path('app/'.$this->filePath);
            }

            if (! file_exists($fullPath)) {
                $this->logError("Import file not found: {$fullPath}");
                $this->markFailed();

                return;
            }

            $parentId = $this->resolveParentId();

            match ($this->importType) {
                'xml' => $this->importXml($fullPath, $parentId),
                'skos' => $this->importSkos($fullPath),
                'csv' => $this->importCsv($fullPath, $parentId),
                default => $this->logError("Unknown import type: {$this->importType}"),
            };

            if (empty($this->errors)) {
                $this->log("Import complete. {$this->importedCount} record(s) imported.");
                $this->markCompleted();
            } else {
                $this->log('Import finished with '.count($this->errors)." error(s). {$this->importedCount} record(s) imported.");
                if ($this->importedCount > 0) {
                    $this->markCompleted();
                } else {
                    $this->markFailed();
                }
            }

            // Imported records are written with raw DB inserts (no Eloquent
            // model events), so nothing reaches Elasticsearch on its own and
            // browse/search - which read from ES - wouldn't show the import.
            // Reindex the affected index so the records become visible.
            if ($this->importedCount > 0) {
                $this->reindexImported();
            }

            // Clean up temporary file
            @unlink($fullPath);

        } catch (\Throwable $e) {
            $this->logError("Fatal error: {$e->getMessage()}");
            $this->markFailed();
            Log::error('ImportJob failed', ['exception' => $e]);
        }
    }

    // ─── Terms (SKOS and CSV) ────────────────────────────────────────

    /** SKOS RDF/XML into the taxonomy chosen on /import/skos (heratio#1807). */
    protected function importSkos(string $path): void
    {
        $taxonomyId = (int) ($this->options['taxonomyId'] ?? 0);
        if (! $taxonomyId) {
            $this->logError('No taxonomy given for the SKOS import.');

            return;
        }
        $count = app(\AhgTermTaxonomy\Services\TermImportService::class)
            ->importSkos((string) file_get_contents($path), $taxonomyId, app()->getLocale());
        if ($count === null) {
            $this->logError('The file is not valid XML.');

            return;
        }
        $this->importedCount += $count;
    }

    /**
     * Archival descriptions through DescriptionImporter, which writes every
     * column of the standard description CSV (heratio#1807). Before, this
     * read only the descriptive text and dropped the repository, creators and
     * dates, access points, notes, languages, statuses, alternative
     * identifiers and storage.
     */
    protected function importDescriptionCsv($handle, array $headers, string $culture, int $parentId): void
    {
        $canonical = array_combine(array_map('strtolower', \App\Services\Import\DescriptionImporter::COLUMNS), \App\Services\Import\DescriptionImporter::COLUMNS);
        $headers = array_map(fn ($h) => $canonical[strtolower(trim((string) $h))] ?? trim((string) $h), $headers);
        $importer = (new \App\Services\Import\DescriptionImporter($culture, $this->updateType, $parentId))->setUser($this->options['userId'] ?? null);
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($headers)) {
                $this->logError("Row {$line}: column count mismatch (expected ".count($headers).', got '.count($row).'). Skipping.');

                continue;
            }
            $before = count($importer->errors());
            try {
                if ($importer->importRow(array_combine($headers, $row))) {
                    $this->importedCount++;
                }
            } catch (\Throwable $e) {
                $this->logError("Row {$line}: {$e->getMessage()}");
            }
            foreach (array_slice($importer->errors(), $before) as $e) {
                $this->logError("Row {$line}: {$e}");
            }
        }
    }

    /** Relationship, event, repository or accession rows (headers lower-cased). */
    protected function importEntityCsv($handle, array $headers, string $culture): void
    {
        $imports = new \App\Services\Import\EntityImports($culture);
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($headers)) {
                $this->logError("Row {$line}: column count mismatch (expected ".count($headers).', got '.count($row).'). Skipping.');

                continue;
            }
            $data = array_combine($headers, $row);
            $imports->warnings = [];
            try {
                $ok = DB::transaction(fn () => match ($this->objectType) {
                    'authorityRecordRelationship' => $imports->relationship($data),
                    'event' => $imports->event($data),
                    'repository' => $imports->repository($data, $this->updateType),
                    'accession' => $imports->accession($data, $this->updateType),
                });
                if ($ok) {
                    $this->importedCount++;
                }
            } catch (\Throwable $e) {
                $this->logError("Row {$line}: {$e->getMessage()}");
            }
            foreach ($imports->warnings as $w) {
                $this->logError("Row {$line}: {$w}");
            }
        }
    }

    /** An EAC-CPF authority record (heratio#1807). */
    protected function importEacCpf(\SimpleXMLElement $xml, string $culture): void
    {
        $imports = new \App\Services\Import\EacCpfImport($culture);
        try {
            if (DB::transaction(fn () => $imports->import($xml, $this->updateType))) {
                $this->importedCount++;
            }
        } catch (\Throwable $e) {
            $this->logError($e->getMessage());
        }
        foreach ($imports->warnings as $w) {
            $this->logError($w);
        }
    }

    /** CSV columns taxonomy, name, parent, code, scopeNote (heratio#1807). */
    protected function importTermCsv($handle, array $headers, string $culture): void
    {
        $rows = [];
        $line = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $line++;
            if ($data === [null]) {
                continue;
            }
            $rows[$line] = array_combine($headers, array_pad(array_slice($data, 0, count($headers)), count($headers), ''));
        }
        [$count, $errors] = app(\AhgTermTaxonomy\Services\TermImportService::class)->importCsvRows($rows, null, $culture);
        foreach ($errors as $e) {
            $this->logError($e);
        }
        $this->importedCount += $count;
    }

    // ─── XML (EAD) Import ────────────────────────────────────────────

    protected function importXml(string $path, int $parentId): void
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($path, \SimpleXMLElement::class, LIBXML_NONET);

        if ($xml === false) {
            $xmlErrors = libxml_get_errors();
            foreach ($xmlErrors as $err) {
                $this->logError("XML parse error line {$err->line}: ".trim($err->message));
            }
            libxml_clear_errors();

            return;
        }

        $culture = app()->getLocale();

        // The format is read from the file's root element, so a file is
        // handled by what it is, whatever type was picked (heratio#1807).
        $root = $xml->getName();
        if ($root === 'eac-cpf') {
            $this->importEacCpf($xml, $culture);

            return;
        }
        if ($root === 'mods' || $root === 'modsCollection') {
            foreach ($root === 'mods' ? [$xml] : $xml->mods as $m) {
                $this->importDescriptionRow(\App\Services\Import\XmlDescriptions::mods($m), $parentId, $culture);
            }

            return;
        }
        if ($root !== 'ead') {
            $records = \App\Services\Import\XmlDescriptions::dcRecords($xml);
            if (! $records) {
                $this->logError("Not an EAD, EAC-CPF, MODS or Dublin Core file (root element <{$root}>).");
            }
            foreach ($records as $r) {
                $this->importDescriptionRow(\App\Services\Import\XmlDescriptions::dc($r), $parentId, $culture);
            }

            return;
        }

        $archdesc = $xml->archdesc ?? null;
        if (! $archdesc || $archdesc->getName() === '') {
            $this->logError('No <archdesc> element found in EAD XML.');

            return;
        }

        $topId = $this->importEadComponent($archdesc, $parentId, $culture);

        if (! $topId) {
            $this->logError('Failed to import top-level <archdesc> element.');

            return;
        }

        $dsc = $archdesc->dsc ?? null;
        if ($dsc) {
            $this->importEadChildren($dsc, $topId, $culture);
        }
    }

    /** One EAD component as a description row (heratio#1807); returns its id. */
    protected function importEadComponent(\SimpleXMLElement $node, int $parentId, string $culture): ?int
    {
        return $this->importDescriptionRow(\App\Services\Import\XmlDescriptions::eadComponent($node), $parentId, $culture);
    }

    /** A description row through the shared importer; counts it and logs its errors. */
    protected function importDescriptionRow(array $row, int $parentId, string $culture): ?int
    {
        $this->descriptionImporter ??= (new \App\Services\Import\DescriptionImporter($culture, $this->updateType))->setUser($this->options['userId'] ?? null);
        $importer = $this->descriptionImporter->setParent($parentId);
        $before = count($importer->errors());
        try {
            $id = $importer->importRow($row + ['title' => 'Untitled']);
        } catch (\Throwable $e) {
            $this->logError(($row['identifier'] ?? $row['title'] ?? 'record').": {$e->getMessage()}");

            return null;
        }
        foreach (array_slice($importer->errors(), $before) as $e) {
            $this->logError(($row['identifier'] ?? $row['title'] ?? 'record').": {$e}");
        }
        if ($id) {
            $this->importedCount++;
        }

        return $id;
    }

    protected function importEadChildren(\SimpleXMLElement $dsc, int $parentId, string $culture): void
    {
        $this->importEadChildrenRecursive($dsc, $parentId, $culture);
    }

    /**
     * Components may be unnumbered <c> or numbered <c01>..<c12>; only <c>
     * was read before, so a finding aid in the usual numbered form lost
     * everything below the top level.
     */
    protected function importEadChildrenRecursive(\SimpleXMLElement $parent, int $parentId, string $culture): void
    {
        foreach ($parent->children() as $name => $component) {
            if (! preg_match('/^c(0[1-9]|1[0-2])?$/', $name)) {
                continue;
            }
            $childId = $this->importEadComponent($component, $parentId, $culture);
            if ($childId) {
                $this->importEadChildrenRecursive($component, $childId, $culture);
            }
        }
    }

    protected function importCsv(string $path, int $parentId): void
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            $this->logError("Cannot open CSV file: {$path}");

            return;
        }

        $culture = app()->getLocale();

        // Read header row
        $headers = fgetcsv($handle);
        if ($headers && $this->objectType === 'informationObject') {
            $this->importDescriptionCsv($handle, $headers, $culture, $parentId);
            fclose($handle);

            return;
        }
        if (! $headers) {
            $this->logError('CSV file is empty or has no header row.');
            fclose($handle);

            return;
        }

        // Normalise headers: trim whitespace, lowercase
        $headers = array_map(fn ($h) => strtolower(trim($h)), $headers);

        // Relationships, events, repositories and accessions: one row at a
        // time through EntityImports (heratio#1807). These used to fall
        // through to the description importer and were written as
        // archival descriptions.
        if (in_array($this->objectType, ['authorityRecordRelationship', 'event', 'repository', 'accession'], true)) {
            $this->importEntityCsv($handle, $headers, $culture);
            fclose($handle);

            return;
        }
        if (! in_array($this->objectType, ['authorityRecord', 'term'], true)) {
            $this->logError("CSV import of type '{$this->objectType}' is not available.");
            fclose($handle);

            return;
        }

        // Terms go into their taxonomy's tree (heratio#1807).
        if ($this->objectType === 'term') {
            $this->importTermCsv($handle, $headers, $culture);
            fclose($handle);

            return;
        }

        // Authority records (actors) are a different entity with their own
        // tables and create path - hand off to the dedicated importer.
        if ($this->objectType === 'authorityRecord') {
            $this->importAuthorityCsv($handle, $headers, $culture);
            fclose($handle);

            return;
        }
    }

    protected function resolveParentId(): int
    {
        if ($this->parentSlug) {
            $slugRow = DB::table('slug')->where('slug', $this->parentSlug)->first();
            if ($slugRow) {
                return $slugRow->object_id;
            }
        }

        return 1; // Root information object
    }

    // ─── Job record management ───────────────────────────────────────

    /**
     * Called by the queue when the job throws OR times out (failOnTimeout=true).
     * Marks the job row as ERROR so it never stays stuck on "In progress" - the
     * timeout SIGALRM previously killed the process before the in-handle catch
     * could update the status. Runs on the same instance that ran handle(), so
     * $this->jobRecordId is set.
     */
    public function failed(\Throwable $e): void
    {
        if ($this->jobRecordId > 0) {
            DB::table('job')->where('id', $this->jobRecordId)->update([
                'status_id' => self::STATUS_ERROR,
                'output' => 'Import failed: '.mb_substr($e->getMessage(), 0, 500),
                'completed_at' => now(),
            ]);
        }
    }

    protected function createJobRecord(): void
    {
        // Create object row for the job (matches existing schema pattern)
        $objectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitJob',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // job.id is the class-table-inheritance PK (= object.id), not
        // auto-increment - set it explicitly to the QubitJob object id.
        // insertGetId() returned 0 here (no auto-increment column), so the row
        // failed with "Field 'id' doesn't have a default value" and the whole
        // import job crashed before importing anything.
        $this->jobRecordId = $objectId;
        $objectLabel = [
            'informationObject' => 'archival descriptions',
            'ead' => 'archival descriptions',
            'mods' => 'archival descriptions',
            'dc' => 'archival descriptions',
            'eac-cpf' => 'authority records',
            'accession' => 'accessions',
            'repository' => 'repositories',
            'event' => 'events',
            'authorityRecordRelationship' => 'authority record relationships',
            'authorityRecord' => 'authority records',
            'taxonomy' => 'terms',
            'term' => 'terms',
        ][$this->objectType] ?? $this->objectType;

        DB::table('job')->insert([
            'id' => $objectId,
            // Human-friendly label for /jobs/browse instead of the raw class name.
            'name' => strtoupper($this->importType).' import - '.$objectLabel,
            'status_id' => self::STATUS_IN_PROGRESS,
            'object_id' => $objectId,
            'user_id' => null,
            'output' => '',
            'completed_at' => null,
        ]);
    }

    /**
     * Index the just-imported records into Elasticsearch. The CSV/XML importer
     * uses raw DB inserts (no Eloquent model events), so nothing reaches ES on
     * its own - browse/search read from ES and wouldn't show the import. A full
     * index pass is fine for typical imports; for very large catalogues this
     * could be narrowed to per-id reindexing.
     */
    protected function reindexImported(): void
    {
        $index = match ($this->objectType) {
            'informationObject', 'ead', 'mods', 'dc', 'event' => 'informationobject',
            'authorityRecord', 'eac-cpf', 'authorityRecordRelationship' => 'actor',
            'repository' => 'repository',
            'taxonomy', 'term' => 'term',
            default => null,
        };
        if (! $index) {
            return;
        }
        try {
            // Index only the records this import changed (object.updated_at
            // since the job began). A full rebuild of a large catalogue for a
            // small file took far longer than the import itself.
            // ponytail: one record at a time through ahg:search-update; past
            // FULL_REINDEX_FROM changed records a full bulk rebuild is faster.
            $table = ['informationobject' => 'information_object', 'actor' => 'actor', 'repository' => 'repository', 'term' => 'term'][$index];
            $changed = DB::table($table)->join('object', 'object.id', '=', $table.'.id')->where('object.updated_at', '>=', $this->startedAt)->count();
            if ($changed <= self::FULL_REINDEX_FROM) {
                \Illuminate\Support\Facades\Artisan::call('ahg:search-update', ['--since' => $this->startedAt, '--type' => $index]);
                $this->log("Search index updated for {$changed} {$index} record(s) - imported records are now searchable.");

                return;
            }
            \Illuminate\Support\Facades\Artisan::call('ahg:es-reindex', ['--index' => $index]);
            $this->log("Elasticsearch reindex ({$index}) complete - imported records are now searchable.");
        } catch (\Throwable $e) {
            $this->logError('Elasticsearch reindex after import failed (records imported but not yet searchable - run `php artisan ahg:es-reindex`): '.$e->getMessage());
        }
    }

    /**
     * Resolve an actor entity-type name (Person / Corporate body / Family)
     * to its term id (taxonomy 32, a fixed AtoM system taxonomy). Falls back
     * to Person, then to any available entity type.
     */
    protected function resolveEntityTypeId(?string $name, string $culture): ?int
    {
        if ($this->entityTypeCache === null) {
            $rows = DB::table('term as t')
                ->join('term_i18n as ti', 'ti.id', '=', 't.id')
                ->where('t.taxonomy_id', 32)
                ->whereIn('ti.culture', array_unique([$culture, 'en']))
                ->pluck('t.id', 'ti.name')
                ->toArray();
            $this->entityTypeCache = [];
            foreach ($rows as $n => $id) {
                $this->entityTypeCache[strtolower(trim((string) $n))] = (int) $id;
            }
        }

        $key = strtolower(trim((string) $name));
        if ($key !== '' && isset($this->entityTypeCache[$key])) {
            return $this->entityTypeCache[$key];
        }

        return $this->entityTypeCache['person'] ?? (reset($this->entityTypeCache) ?: null);
    }

    /**
     * Import authority records (actors) from an already-open CSV handle.
     * Columns follow the AtoM EAC-CPF authority template. Each row is created
     * via ActorService so the full actor / actor_i18n / slug / object graph
     * is written consistently with the manual create form.
     */
    protected function importAuthorityCsv($handle, array $headers, string $culture): void
    {
        // CSV column (lowercased) => ActorService data key.
        $columnMap = [
            'authorizedformofname' => 'authorized_form_of_name',
            // AtoM's official authority CSV column is `typeOfEntity`; accept
            // the legacy `entityType` as an alias so older templates still work.
            'typeofentity' => '_entity_type',
            'entitytype' => '_entity_type',
            'corporatebodyidentifiers' => 'corporate_body_identifiers',
            'datesofexistence' => 'dates_of_existence',
            'history' => 'history',
            'places' => 'places',
            'legalstatus' => 'legal_status',
            'functions' => 'functions',
            'mandates' => 'mandates',
            'internalstructures' => 'internal_structures',
            'generalcontext' => 'general_context',
            'descriptionidentifier' => 'description_identifier',
            'institutionidentifier' => 'institution_responsible_identifier',
            'rules' => 'rules',
            'sources' => 'sources',
            'revisionhistory' => 'revision_history',
            'maintenancenotes' => 'maintenance_notes',
            'culture' => '_culture',
        ];

        $rowNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;

            if (count($row) !== count($headers)) {
                $this->logError("Row {$rowNum}: column count mismatch (expected ".count($headers).', got '.count($row).'). Skipping.');

                continue;
            }

            try {
                $data = array_combine($headers, $row);
                $mapped = [];
                foreach ($columnMap as $csvCol => $key) {
                    if (isset($data[$csvCol])) {
                        $mapped[$key] = trim($data[$csvCol]);
                    }
                }

                if (empty($mapped['authorized_form_of_name'])) {
                    $this->logError("Row {$rowNum}: missing authorizedFormOfName. Skipping.");

                    continue;
                }

                $rowCulture = ! empty($mapped['_culture']) ? $mapped['_culture'] : $culture;
                $mapped['entity_type_id'] = $this->resolveEntityTypeId($mapped['_entity_type'] ?? null, $rowCulture);
                unset($mapped['_entity_type'], $mapped['_culture']);

                $service = new \AhgActorManage\Services\ActorService($rowCulture);

                // heratio#1535: honour match / replace for authorities too,
                // matching on the authority identifier first, then the name.
                $existingId = in_array($this->updateType, ['match-and-update', 'delete-and-replace'], true)
                    ? $this->findActor($mapped, $rowCulture) : null;
                if ($existingId) {
                    $service->update($existingId, $this->updateType === 'delete-and-replace'
                        ? array_map(fn ($v) => $v === '' ? null : $v, $mapped)
                        : array_filter($mapped, fn ($v) => $v !== null && $v !== ''));
                } else {
                    $newId = $service->create($mapped);
                    (new \App\Services\Import\EntityImports($rowCulture))->authorityExtras($newId, $data);
                }
                $this->importedCount++;
            } catch (\Throwable $e) {
                $this->logError("Row {$rowNum}: {$e->getMessage()}");
            }
        }
    }

    /** An existing authority by description identifier, else by exact authorized name. */
    protected function findActor(array $mapped, string $culture): ?int
    {
        if (! empty($mapped['description_identifier'])) {
            $id = DB::table('actor')->join('object', 'object.id', '=', 'actor.id')
                ->where('object.class_name', 'QubitActor')
                ->where('actor.description_identifier', $mapped['description_identifier'])->value('actor.id');
            if ($id) {
                return (int) $id;
            }
        }
        $id = DB::table('actor_i18n')->join('object', 'object.id', '=', 'actor_i18n.id')
            ->where('object.class_name', 'QubitActor')
            ->where('actor_i18n.culture', $culture)
            ->where('actor_i18n.authorized_form_of_name', $mapped['authorized_form_of_name'])->value('actor_i18n.id');

        return $id ? (int) $id : null;
    }

    protected function log(string $message): void
    {
        if ($this->jobRecordId) {
            $existing = DB::table('job')->where('id', $this->jobRecordId)->value('output') ?? '';
            DB::table('job')->where('id', $this->jobRecordId)->update([
                'output' => $existing.$message."\n",
            ]);
        }
        Log::info("ImportJob: {$message}");
    }

    protected function logError(string $message): void
    {
        $this->errors[] = $message;
        $this->log("ERROR: {$message}");
    }

    protected function markCompleted(): void
    {
        if ($this->jobRecordId) {
            DB::table('job')->where('id', $this->jobRecordId)->update([
                'status_id' => self::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);
        }
    }

    protected function markFailed(): void
    {
        if ($this->jobRecordId) {
            DB::table('job')->where('id', $this->jobRecordId)->update([
                'status_id' => self::STATUS_ERROR,
                'completed_at' => now(),
            ]);
        }
    }
}
