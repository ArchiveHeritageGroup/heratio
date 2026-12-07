<?php

/**
 * DataMigrationService - Service for Heratio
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

namespace AhgDataMigration\Services;

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataMigrationService
{
    /**
     * Get all saved field mappings ordered by most recently updated.
     */
    public function getSavedMappings(): array
    {
        return DB::table('atom_data_mapping')
            ->select('id', 'name', 'target_type', 'category', 'description', 'field_mappings', 'source_template', 'is_default', 'created_at', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->toArray();
    }

    /**
     * Get a single mapping with JSON-decoded field_mappings.
     */
    public function getMapping(int $id): ?array
    {
        $row = DB::table('atom_data_mapping')->where('id', $id)->first();
        if (! $row) {
            return null;
        }
        $data = (array) $row;
        $data['field_mappings'] = json_decode($data['field_mappings'], true) ?: [];

        return $data;
    }

    /**
     * Insert or update a mapping in atom_data_mapping.
     */
    public function saveMapping(array $data): int
    {
        $fieldMappings = $data['field_mappings'] ?? [];
        if (is_array($fieldMappings)) {
            $fieldMappings = json_encode($fieldMappings);
        }

        $record = [
            'name' => $data['name'],
            'target_type' => $data['target_type'],
            'category' => $data['category'] ?? 'Custom',
            'description' => $data['description'] ?? null,
            'field_mappings' => $fieldMappings,
            'source_template' => $data['source_template'] ?? null,
            'is_default' => $data['is_default'] ?? 0,
            'created_by' => $data['created_by'] ?? auth()->id(),
        ];

        if (! empty($data['id'])) {
            DB::table('atom_data_mapping')->where('id', $data['id'])->update($record);

            return (int) $data['id'];
        }

        return (int) DB::table('atom_data_mapping')->insertGetId($record);
    }

    /**
     * Delete a mapping by ID.
     */
    public function deleteMapping(int $id): bool
    {
        return DB::table('atom_data_mapping')->where('id', $id)->delete() > 0;
    }

    /**
     * Get migration jobs ordered by most recent.
     */
    public function getJobs(int $limit = 50): array
    {
        return DB::table('atom_migration_job')
            ->select(
                'id', 'name', 'target_type', 'source_file', 'source_format',
                'status', 'total_records', 'processed_records', 'imported_records',
                'updated_records', 'skipped_records', 'error_count',
                'progress_message', 'started_at', 'completed_at', 'created_at'
            )
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->toArray();
    }

    /**
     * Get a single migration job.
     */
    public function getJob(int $id): ?array
    {
        $row = DB::table('atom_migration_job')->where('id', $id)->first();
        if (! $row) {
            return null;
        }
        $data = (array) $row;
        $data['error_log'] = json_decode($data['error_log'] ?? '[]', true) ?: [];
        $data['mapping_snapshot'] = json_decode($data['mapping_snapshot'] ?? '{}', true) ?: [];
        $data['import_options'] = json_decode($data['import_options'] ?? '{}', true) ?: [];

        return $data;
    }

    /**
     * Create a new migration job with status pending.
     */
    public function createJob(array $data): int
    {
        $mappingSnapshot = $data['mapping_snapshot'] ?? [];
        if (is_array($mappingSnapshot)) {
            $mappingSnapshot = json_encode($mappingSnapshot);
        }
        $importOptions = $data['import_options'] ?? [];
        if (is_array($importOptions)) {
            $importOptions = json_encode($importOptions);
        }

        return (int) DB::table('atom_migration_job')->insertGetId([
            'name' => $data['name'] ?? 'Import '.now()->format('Y-m-d H:i:s'),
            'target_type' => $data['target_type'],
            'source_file' => $data['source_file'] ?? null,
            'source_format' => $data['source_format'] ?? 'csv',
            'mapping_id' => $data['mapping_id'] ?? null,
            'mapping_snapshot' => $mappingSnapshot,
            'import_options' => $importOptions,
            'status' => 'pending',
            'total_records' => $data['total_records'] ?? 0,
            'processed_records' => 0,
            'imported_records' => 0,
            'updated_records' => 0,
            'skipped_records' => 0,
            'error_count' => 0,
            'error_log' => json_encode([]),
            'created_by' => $data['created_by'] ?? auth()->id(),
            'created_at' => now(),
        ]);
    }

    /**
     * Update job progress fields.
     */
    public function updateJobProgress(int $id, array $data): void
    {
        $update = [];
        $allowed = [
            'status', 'processed_records', 'imported_records', 'updated_records',
            'skipped_records', 'error_count', 'progress_message', 'total_records',
            'started_at', 'completed_at', 'output_file',
        ];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (array_key_exists('error_log', $data)) {
            $update['error_log'] = is_array($data['error_log']) ? json_encode($data['error_log']) : $data['error_log'];
        }
        if (! empty($update)) {
            DB::table('atom_migration_job')->where('id', $id)->update($update);
        }
    }

    /** An Excel date cell holds a day serial; the importer needs the date it stands for. */
    private function excelDateText(int|float $serial): string
    {
        $date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial, 'UTC');
        if ($serial >= 0 && $serial < 1) {
            return $date->format('H:i:s');
        }

        return $date->format(floor($serial) == $serial ? 'Y-m-d' : 'Y-m-d H:i:s');
    }

    /**
     * Turn an uploaded file into the one shape the importer reads: a UTF-8,
     * comma-separated CSV with a header row (heratio#1555). XLS/XLSX take the
     * chosen sheet; CSV/TXT are re-encoded and re-delimited when needed.
     * Returns the path of the normalised CSV, written next to the upload.
     */
    public function normaliseUpload(string $src, string $ext, int $sheetIndex = 0, string $delimiter = 'auto', string $encoding = 'auto'): string
    {
        $out = $src.'.normalised.csv';
        $ext = strtolower($ext);

        if (in_array($ext, ['xls', 'xlsx'], true)) {
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($src);
            $sheet = $book->getSheet(max(0, min($sheetIndex, $book->getSheetCount() - 1)));
            $fh = fopen($out, 'w');
            foreach ($sheet->toArray(null, true, false, false) as $r => $row) {
                foreach ($row as $c => $v) {
                    if ((is_int($v) || is_float($v)) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($sheet->getCell([$c + 1, $r + 1]), $v)) {
                        $row[$c] = $this->excelDateText($v);
                    }
                }
                fputcsv($fh, array_map(fn ($v) => $v === null ? '' : (string) $v, $row));
            }
            fclose($fh);

            return $out;
        }

        $raw = (string) file_get_contents($src);
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if ($encoding !== 'auto' && strtoupper($encoding) !== 'UTF-8') {
            $raw = mb_convert_encoding($raw, 'UTF-8', $encoding);
        } elseif (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $delimiter = ['\\t' => "\t", 'tab' => "\t"][$delimiter] ?? $delimiter;
        if (! in_array($delimiter, [',', ';', "\t", '|'], true)) {
            $first = strtok($raw, "\n") ?: '';
            $counts = [];
            foreach ([',', ';', "\t", '|'] as $d) {
                $counts[$d] = substr_count($first, $d);
            }
            arsort($counts);
            $delimiter = (string) array_key_first($counts);
        }

        $in = fopen('php://temp', 'r+');
        fwrite($in, $raw);
        rewind($in);
        $fh = fopen($out, 'w');
        while (($row = fgetcsv($in, 0, $delimiter)) !== false) {
            if ($row === [null]) {
                continue; // blank line
            }
            fputcsv($fh, $row);
        }
        fclose($in);
        fclose($fh);

        return $out;
    }

    /**
     * Parse a CSV file and return headers + preview rows.
     */
    public function parseCSV(string $path, int $previewRows = 10): array
    {
        $result = ['headers' => [], 'rows' => [], 'totalRows' => 0];

        if (! file_exists($path)) {
            return $result;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return $result;
        }

        // Detect BOM and skip if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);

            return $result;
        }

        // Trim whitespace from headers
        $headers = array_map('trim', $headers);
        $result['headers'] = $headers;

        $rowCount = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $rowCount++;
            if ($rowCount <= $previewRows) {
                // Pad row to match header count
                while (count($row) < count($headers)) {
                    $row[] = '';
                }
                $result['rows'][] = array_combine($headers, array_slice($row, 0, count($headers)));
            }
        }
        $result['totalRows'] = $rowCount;

        fclose($handle);

        return $result;
    }

    /**
     * Return available target fields for a given entity type.
     */
    public function getTargetFields(string $targetType): array
    {
        $fields = match ($targetType) {
            'informationObject' => [
                'identifier' => 'Identifier',
                'title' => 'Title',
                'alternate_title' => 'Alternate title',
                'edition' => 'Edition',
                'extent_and_medium' => 'Extent and medium',
                'archival_history' => 'Archival history',
                'acquisition' => 'Immediate source of acquisition',
                'scope_and_content' => 'Scope and content',
                'appraisal' => 'Appraisal',
                'accruals' => 'Accruals',
                'arrangement' => 'Arrangement',
                'access_conditions' => 'Conditions governing access',
                'reproduction_conditions' => 'Conditions governing reproduction',
                'physical_characteristics' => 'Physical characteristics',
                'finding_aids' => 'Finding aids',
                'location_of_originals' => 'Location of originals',
                'location_of_copies' => 'Location of copies',
                'related_units_of_description' => 'Related units of description',
                'institution_responsible_identifier' => 'Institution responsible identifier',
                'rules' => 'Rules or conventions',
                'sources' => 'Sources',
                'revision_history' => 'Revision history',
                'level_of_description_id' => 'Level of description',
                'repository_id' => 'Repository',
                'parent_id' => 'Parent ID',
                'description_identifier' => 'Description identifier',
                'source_standard' => 'Source standard',
                'legacyId' => 'Legacy ID',
                'parentId' => 'Parent legacy ID',
                'culture' => 'Culture',
            ],
            'actor' => [
                'authorized_form_of_name' => 'Authorized form of name',
                'dates_of_existence' => 'Dates of existence',
                'history' => 'History',
                'places' => 'Places',
                'legal_status' => 'Legal status',
                'functions' => 'Functions',
                'mandates' => 'Mandates',
                'internal_structures' => 'Internal structures',
                'general_context' => 'General context',
                'institution_responsible_identifier' => 'Institution responsible identifier',
                'rules' => 'Rules or conventions',
                'sources' => 'Sources',
                'revision_history' => 'Revision history',
                'entity_type_id' => 'Entity type',
                'description_identifier' => 'Description identifier',
                'legacyId' => 'Legacy ID',
                'culture' => 'Culture',
            ],
            'accession' => [
                'identifier' => 'Identifier',
                'title' => 'Title',
                'date' => 'Date',
                'appraisal' => 'Appraisal',
                'archival_history' => 'Archival history',
                'location_information' => 'Location information',
                'physical_characteristics' => 'Physical characteristics',
                'processing_notes' => 'Processing notes',
                'received_extent_units' => 'Received extent units',
                'scope_and_content' => 'Scope and content',
                'source_of_acquisition' => 'Source of acquisition',
                'acquisition_type_id' => 'Acquisition type',
                'processing_priority_id' => 'Processing priority',
                'processing_status_id' => 'Processing status',
                'resource_type_id' => 'Resource type',
                'legacyId' => 'Legacy ID',
                'culture' => 'Culture',
            ],
            'repository' => [
                'authorized_form_of_name' => 'Authorized form of name',
                'dates_of_existence' => 'Dates of existence',
                'history' => 'History',
                'places' => 'Places',
                'legal_status' => 'Legal status',
                'functions' => 'Functions',
                'mandates' => 'Mandates',
                'internal_structures' => 'Internal structures',
                'general_context' => 'General context',
                'institution_responsible_identifier' => 'Institution responsible identifier',
                'rules' => 'Rules or conventions',
                'sources' => 'Sources',
                'revision_history' => 'Revision history',
                'geocultural_context' => 'Geocultural context',
                'collecting_policies' => 'Collecting policies',
                'buildings' => 'Buildings',
                'holdings' => 'Holdings',
                'finding_aids' => 'Finding aids',
                'opening_times' => 'Opening times',
                'access_conditions' => 'Access conditions',
                'disabled_access' => 'Disabled access',
                'research_services' => 'Research services',
                'reproduction_services' => 'Reproduction services',
                'public_facilities' => 'Public facilities',
                'desc_institution_identifier' => 'Description institution identifier',
                'desc_rules' => 'Description rules',
                'desc_sources' => 'Description sources',
                'desc_revision_history' => 'Description revision history',
                'legacyId' => 'Legacy ID',
                'culture' => 'Culture',
            ],
            default => [],
        };

        return $fields;
    }

    /**
     * Execute an import from a CSV file using the job's mapping and options.
     */
    public function executeImport(int $jobId): array
    {
        $job = $this->getJob($jobId);
        if (! $job) {
            return ['success' => false, 'message' => 'Job not found'];
        }

        // Claim the job atomically: a pending job runs once, never twice.
        $claimed = DB::table('atom_migration_job')->where('id', $jobId)->where('status', 'pending')
            ->update(['status' => 'processing', 'started_at' => now(), 'progress_message' => 'Starting import...']);
        if (! $claimed) {
            return ['success' => false, 'message' => 'Job is not pending'];
        }

        $sourcePath = $job['source_file'];
        if (! $sourcePath || ! file_exists($sourcePath)) {
            $this->updateJobProgress($jobId, [
                'status' => 'failed',
                'completed_at' => now(),
                'progress_message' => 'Source file not found: '.($sourcePath ?: '(empty)'),
            ]);

            return ['success' => false, 'message' => 'Source file not found'];
        }

        $mapping = $job['mapping_snapshot'];
        $options = $job['import_options'];
        $targetType = $job['target_type'];
        $importType = $options['import_type'] ?? 'create';
        $culture = $options['culture'] ?? 'en';

        $csvData = $this->parseCSV($sourcePath, PHP_INT_MAX);
        $headers = $csvData['headers'];
        $totalRows = $csvData['totalRows'];

        $this->updateJobProgress($jobId, [
            'total_records' => $totalRows,
            'progress_message' => "Parsed {$totalRows} rows from CSV",
        ]);

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $legacyIdMap = [];

        // Re-open the file to process all rows
        $handle = fopen($sourcePath, 'r');
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }
        fgetcsv($handle); // skip headers

        $rowNum = 0;
        while (($csvRow = fgetcsv($handle)) !== false) {
            $rowNum++;
            try {
                // Pad row to match header count
                while (count($csvRow) < count($headers)) {
                    $csvRow[] = '';
                }
                $row = array_combine($headers, array_slice($csvRow, 0, count($headers)));

                // Apply field mapping: source column => target field
                $mapped = [];
                foreach ($mapping as $sourceCol => $targetField) {
                    if (! empty($targetField) && isset($row[$sourceCol])) {
                        $mapped[$targetField] = $row[$sourceCol];
                    }
                }

                if (empty($mapped)) {
                    $skipped++;

                    continue;
                }

                DB::beginTransaction();

                $recordId = $this->importRecord($targetType, $mapped, $importType, $culture, $legacyIdMap);

                if ($recordId > 0) {
                    // Track legacy ID for parent-child resolution
                    if (! empty($mapped['legacyId'])) {
                        $legacyIdMap[$mapped['legacyId']] = $recordId;
                    }
                    if ($importType === 'create') {
                        $imported++;
                    } else {
                        $updated++;
                    }
                } else {
                    $skipped++;
                }

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $errors[] = [
                    'row' => $rowNum,
                    'message' => $e->getMessage(),
                ];
            }

            // Update progress every 25 rows
            if ($rowNum % 25 === 0) {
                $this->updateJobProgress($jobId, [
                    'processed_records' => $rowNum,
                    'imported_records' => $imported,
                    'updated_records' => $updated,
                    'skipped_records' => $skipped,
                    'error_count' => count($errors),
                    'progress_message' => "Processing row {$rowNum} of {$totalRows}...",
                ]);
            }
        }
        fclose($handle);

        $finalStatus = count($errors) > 0 && $imported === 0 && $updated === 0 ? 'failed' : 'completed';

        $this->updateJobProgress($jobId, [
            'status' => $finalStatus,
            'processed_records' => $rowNum,
            'imported_records' => $imported,
            'updated_records' => $updated,
            'skipped_records' => $skipped,
            'error_count' => count($errors),
            'error_log' => $errors,
            'completed_at' => now(),
            'progress_message' => "Completed: {$imported} imported, {$updated} updated, {$skipped} skipped, ".count($errors).' errors',
        ]);

        return [
            'success' => true,
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => count($errors),
        ];
    }

    /**
     * Import a single record based on target type.
     */
    private function importRecord(string $targetType, array $mapped, string $importType, string $culture, array &$legacyIdMap): int
    {
        return match ($targetType) {
            'informationObject' => $this->importInformationObject($mapped, $importType, $culture, $legacyIdMap),
            'actor' => $this->importActor($mapped, $importType, $culture),
            'accession' => $this->importAccession($mapped, $importType, $culture),
            'repository' => $this->importRepository($mapped, $importType, $culture, $legacyIdMap),
            default => 0,
        };
    }

    /**
     * Import a single information object record.
     */
    private function importInformationObject(array $mapped, string $importType, string $culture, array &$legacyIdMap): int
    {
        $i18nFields = [
            'title', 'alternate_title', 'edition', 'extent_and_medium', 'archival_history',
            'acquisition', 'scope_and_content', 'appraisal', 'accruals', 'arrangement',
            'access_conditions', 'reproduction_conditions', 'physical_characteristics',
            'finding_aids', 'location_of_originals', 'location_of_copies',
            'related_units_of_description', 'institution_responsible_identifier',
            'rules', 'sources', 'revision_history',
        ];

        $ioFields = [
            'identifier', 'level_of_description_id', 'repository_id', 'parent_id',
            'description_identifier', 'source_standard',
        ];

        // Resolve parent from legacy ID
        if (! empty($mapped['parentId']) && empty($mapped['parent_id'])) {
            $parentLegacy = $mapped['parentId'];
            if (isset($legacyIdMap[$parentLegacy])) {
                $mapped['parent_id'] = $legacyIdMap[$parentLegacy];
            }
        }

        // Check for existing record if update mode
        $existingId = null;
        if ($this->matches($importType) && ! empty($mapped['identifier'])) {
            $existingId = DB::table('information_object')
                ->where('identifier', $mapped['identifier'])
                ->value('id');
        }

        if ($existingId) {
            // Update existing record
            $ioData = [];
            foreach ($ioFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $ioData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($ioData)) {
                DB::table('information_object')->where('id', $existingId)->update($ioData);
            }

            $i18nData = [];
            foreach ($i18nFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $i18nData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($i18nData)) {
                $exists = DB::table('information_object_i18n')
                    ->where('id', $existingId)
                    ->where('culture', $culture)
                    ->exists();
                if ($exists) {
                    DB::table('information_object_i18n')
                        ->where('id', $existingId)
                        ->where('culture', $culture)
                        ->update($i18nData);
                } else {
                    $i18nData['id'] = $existingId;
                    $i18nData['culture'] = $culture;
                    DB::table('information_object_i18n')->insert($i18nData);
                }
            }

            DB::table('object')->where('id', $existingId)->update(['updated_at' => now()]);

            return $existingId;
        }

        // Audit H-12: the create is one transaction.
        return DB::transaction(function () use ($mapped, $culture, $ioFields, $i18nFields) {
            // Create new record
            $objectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitInformationObject',
                'created_at' => now(),
                'updated_at' => now(),
                'serial_number' => 0,
            ]);

            $ioData = ['id' => $objectId, 'source_culture' => $culture];
            foreach ($ioFields as $f) {
                if (array_key_exists($f, $mapped) && $mapped[$f] !== '') {
                    $ioData[$f] = $mapped[$f];
                }
            }
            // Set default parent if not specified (root IO = 1)
            if (empty($ioData['parent_id'])) {
                $ioData['parent_id'] = 1;
            }
            // Calculate lft/rgt based on parent
            // under the shared nested-set lock (audit H-12)
            $parentRgt = \AhgCore\Support\NestedSetLock::forParent('information_object', (int) $ioData['parent_id'])?->rgt ?? 2;
            DB::table('information_object')
                ->where('lft', '>=', $parentRgt)
                ->increment('lft', 2);
            DB::table('information_object')
                ->where('rgt', '>=', $parentRgt)
                ->increment('rgt', 2);
            $ioData['lft'] = $parentRgt;
            $ioData['rgt'] = $parentRgt + 1;

            DB::table('information_object')->insert($ioData);

            // #1333 dual-write: maintain the closure tree alongside lft/rgt. No-op
            // until the closure tables exist; lft/rgt stay authoritative for now.
            app(\AhgCore\Services\ClosureMaintenanceService::class)
                ->addNode('information_object', (int) $objectId, (int) $ioData['parent_id']);

            // Insert i18n
            $i18nData = ['id' => $objectId, 'culture' => $culture];
            foreach ($i18nFields as $f) {
                if (array_key_exists($f, $mapped)) {
                    $i18nData[$f] = $mapped[$f];
                }
            }
            DB::table('information_object_i18n')->insert($i18nData);

            // Create slug
            $slugBase = Str::slug($mapped['title'] ?? $mapped['identifier'] ?? 'untitled');
            $slug = $this->generateUniqueSlug($slugBase);
            DB::table('slug')->insert([
                'object_id' => $objectId,
                'slug' => $slug,
                'serial_number' => 0,
            ]);

            // Create default publication status (draft)
            DB::table('status')->insert([
                // #1470: status.id must be an object id, not one from status's
                // own AUTO_INCREMENT counter.
                'id' => \AhgCore\Support\StatusRow::allocateId(),
                'object_id' => $objectId,
                'type_id' => TermId::STATUS_TYPE_PUBLICATION,
                'status_id' => TermId::PUBLICATION_STATUS_DRAFT,
                'serial_number' => 0,
            ]);

            return $objectId;
        });
    }

    /**
     * Import a single actor record.
     */
    private function importActor(array $mapped, string $importType, string $culture): int
    {
        $i18nFields = [
            'authorized_form_of_name', 'dates_of_existence', 'history', 'places',
            'legal_status', 'functions', 'mandates', 'internal_structures',
            'general_context', 'institution_responsible_identifier', 'rules',
            'sources', 'revision_history',
        ];

        $actorFields = ['entity_type_id', 'description_identifier'];

        // Check for existing record if update mode
        $existingId = null;
        // heratio#1535: match on the authority identifier first, then the name.
        if ($this->matches($importType) && ! empty($mapped['description_identifier'])) {
            $existingId = DB::table('actor')->join('object', 'object.id', '=', 'actor.id')
                ->where('object.class_name', 'QubitActor')
                ->where('actor.description_identifier', $mapped['description_identifier'])
                ->value('actor.id');
        }
        if (! $existingId && $this->matches($importType) && ! empty($mapped['authorized_form_of_name'])) {
            $existingId = DB::table('actor_i18n')->join('object', 'object.id', '=', 'actor_i18n.id')
                ->where('object.class_name', 'QubitActor')
                ->where('actor_i18n.authorized_form_of_name', $mapped['authorized_form_of_name'])
                ->where('actor_i18n.culture', $culture)
                ->value('actor_i18n.id');
        }

        if ($existingId) {
            $i18nData = [];
            foreach ($i18nFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $i18nData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($i18nData)) {
                DB::table('actor_i18n')
                    ->where('id', $existingId)
                    ->where('culture', $culture)
                    ->update($i18nData);
            }
            DB::table('object')->where('id', $existingId)->update(['updated_at' => now()]);

            return $existingId;
        }

        // Create new
        $objectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitActor',
            'created_at' => now(),
            'updated_at' => now(),
            'serial_number' => 0,
        ]);

        $actorData = ['id' => $objectId, 'source_culture' => $culture];
        foreach ($actorFields as $f) {
            if (array_key_exists($f, $mapped) && $mapped[$f] !== '') {
                $actorData[$f] = $mapped[$f];
            }
        }
        DB::table('actor')->insert($actorData);

        $i18nData = ['id' => $objectId, 'culture' => $culture];
        foreach ($i18nFields as $f) {
            if (array_key_exists($f, $mapped)) {
                $i18nData[$f] = $mapped[$f];
            }
        }
        DB::table('actor_i18n')->insert($i18nData);

        $slugBase = Str::slug($mapped['authorized_form_of_name'] ?? 'actor');
        $slug = $this->generateUniqueSlug($slugBase);
        DB::table('slug')->insert([
            'object_id' => $objectId,
            'slug' => $slug,
            'serial_number' => 0,
        ]);

        return $objectId;
    }

    /**
     * Import a single accession record.
     */
    private function importAccession(array $mapped, string $importType, string $culture): int
    {
        $i18nFields = [
            'title', 'appraisal', 'archival_history', 'location_information',
            'physical_characteristics', 'processing_notes', 'received_extent_units',
            'scope_and_content', 'source_of_acquisition',
        ];

        $accFields = [
            'identifier', 'date', 'acquisition_type_id', 'processing_priority_id',
            'processing_status_id', 'resource_type_id',
        ];

        // Check for existing record if update mode
        $existingId = null;
        if ($this->matches($importType) && ! empty($mapped['identifier'])) {
            $existingId = DB::table('accession')
                ->where('identifier', $mapped['identifier'])
                ->value('id');
        }

        if ($existingId) {
            $accData = [];
            foreach ($accFields as $f) {
                if ($this->writes($mapped, $f, $importType) && $f !== 'identifier') {
                    $accData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            $accData['updated_at'] = now();
            if (! empty($accData)) {
                DB::table('accession')->where('id', $existingId)->update($accData);
            }

            $i18nData = [];
            foreach ($i18nFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $i18nData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($i18nData)) {
                $exists = DB::table('accession_i18n')
                    ->where('id', $existingId)
                    ->where('culture', $culture)
                    ->exists();
                if ($exists) {
                    DB::table('accession_i18n')
                        ->where('id', $existingId)
                        ->where('culture', $culture)
                        ->update($i18nData);
                } else {
                    $i18nData['id'] = $existingId;
                    $i18nData['culture'] = $culture;
                    DB::table('accession_i18n')->insert($i18nData);
                }
            }

            return $existingId;
        }

        // Create new - accession uses object table for ID
        $objectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitAccession',
            'created_at' => now(),
            'updated_at' => now(),
            'serial_number' => 0,
        ]);

        $accData = [
            'id' => $objectId,
            'source_culture' => $culture,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        foreach ($accFields as $f) {
            if (array_key_exists($f, $mapped) && $mapped[$f] !== '') {
                $accData[$f] = $mapped[$f];
            }
        }
        DB::table('accession')->insert($accData);

        $i18nData = ['id' => $objectId, 'culture' => $culture];
        foreach ($i18nFields as $f) {
            if (array_key_exists($f, $mapped)) {
                $i18nData[$f] = $mapped[$f];
            }
        }
        DB::table('accession_i18n')->insert($i18nData);

        $slugBase = Str::slug($mapped['identifier'] ?? $mapped['title'] ?? 'accession');
        $slug = $this->generateUniqueSlug($slugBase);
        DB::table('slug')->insert([
            'object_id' => $objectId,
            'slug' => $slug,
            'serial_number' => 0,
        ]);

        return $objectId;
    }

    /**
     * Import a single repository record (repositories are actors with class_name for repository).
     */
    private function importRepository(array $mapped, string $importType, string $culture, array &$legacyIdMap): int
    {
        $actorI18nFields = [
            'authorized_form_of_name', 'dates_of_existence', 'history', 'places',
            'legal_status', 'functions', 'mandates', 'internal_structures',
            'general_context', 'institution_responsible_identifier', 'rules',
            'sources', 'revision_history',
        ];

        $repoI18nFields = [
            'geocultural_context', 'collecting_policies', 'buildings', 'holdings',
            'finding_aids', 'opening_times', 'access_conditions', 'disabled_access',
            'research_services', 'reproduction_services', 'public_facilities',
            'desc_institution_identifier', 'desc_rules', 'desc_sources', 'desc_revision_history',
        ];

        // Check for existing record if update mode
        $existingId = null;
        if ($this->matches($importType) && ! empty($mapped['authorized_form_of_name'])) {
            $existingId = DB::table('actor_i18n')
                ->join('object', 'actor_i18n.id', '=', 'object.id')
                ->where('object.class_name', 'QubitRepository')
                ->where('actor_i18n.authorized_form_of_name', $mapped['authorized_form_of_name'])
                ->where('actor_i18n.culture', $culture)
                ->value('actor_i18n.id');
        }

        if ($existingId) {
            $i18nData = [];
            foreach ($actorI18nFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $i18nData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($i18nData)) {
                DB::table('actor_i18n')
                    ->where('id', $existingId)
                    ->where('culture', $culture)
                    ->update($i18nData);
            }

            $repoData = [];
            foreach ($repoI18nFields as $f) {
                if ($this->writes($mapped, $f, $importType)) {
                    $repoData[$f] = $mapped[$f] === '' ? null : $mapped[$f];
                }
            }
            if (! empty($repoData)) {
                $exists = DB::table('repository_i18n')
                    ->where('id', $existingId)
                    ->where('culture', $culture)
                    ->exists();
                if ($exists) {
                    DB::table('repository_i18n')
                        ->where('id', $existingId)
                        ->where('culture', $culture)
                        ->update($repoData);
                } else {
                    $repoData['id'] = $existingId;
                    $repoData['culture'] = $culture;
                    DB::table('repository_i18n')->insert($repoData);
                }
            }

            DB::table('object')->where('id', $existingId)->update(['updated_at' => now()]);

            return $existingId;
        }

        // Create new
        $objectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitRepository',
            'created_at' => now(),
            'updated_at' => now(),
            'serial_number' => 0,
        ]);

        DB::table('actor')->insert([
            'id' => $objectId,
            'source_culture' => $culture,
        ]);

        DB::table('repository')->insert([
            'id' => $objectId,
            'source_culture' => $culture,
        ]);

        $actorI18n = ['id' => $objectId, 'culture' => $culture];
        foreach ($actorI18nFields as $f) {
            if (array_key_exists($f, $mapped)) {
                $actorI18n[$f] = $mapped[$f];
            }
        }
        DB::table('actor_i18n')->insert($actorI18n);

        $repoI18n = ['id' => $objectId, 'culture' => $culture];
        foreach ($repoI18nFields as $f) {
            if (array_key_exists($f, $mapped)) {
                $repoI18n[$f] = $mapped[$f];
            }
        }
        DB::table('repository_i18n')->insert($repoI18n);

        $slugBase = Str::slug($mapped['authorized_form_of_name'] ?? 'repository');
        $slug = $this->generateUniqueSlug($slugBase);
        DB::table('slug')->insert([
            'object_id' => $objectId,
            'slug' => $slug,
            'serial_number' => 0,
        ]);

        return $objectId;
    }

    /**
     * Generate a unique slug, appending a suffix if needed.
     */
    /**
     * heratio#1535. "update" and "replace" both match existing records;
     * replace also writes blank cells (clearing the field), update leaves
     * the stored value when the cell is blank.
     */
    private function matches(string $importType): bool
    {
        return in_array($importType, ['update', 'replace'], true);
    }

    private function writes(array $mapped, string $field, string $importType): bool
    {
        return array_key_exists($field, $mapped) && ($importType === 'replace' || $mapped[$field] !== '');
    }

    private function generateUniqueSlug(string $base): string
    {
        $slug = $base ?: 'untitled';
        $slug = mb_substr($slug, 0, 245);
        $original = $slug;
        $counter = 1;
        while (DB::table('slug')->where('slug', $slug)->exists()) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Export entity records as a CSV streamed response.
     */
    public function batchExportCsv(string $entityType, array $filters = []): StreamedResponse
    {
        $query = $this->buildExportQuery($entityType, $filters);
        $columns = $this->getExportColumns($entityType);

        return new StreamedResponse(function () use ($query, $columns) {
            $handle = fopen('php://output', 'w');

            // Write BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Write header row
            fputcsv($handle, array_values($columns));

            // Stream rows in chunks
            $query->orderBy('object.created_at', 'desc')
                ->chunk(500, function ($rows) use ($handle, $columns) {
                    foreach ($rows as $row) {
                        $rowData = [];
                        foreach (array_keys($columns) as $col) {
                            $rowData[] = $row->$col ?? '';
                        }
                        fputcsv($handle, $rowData);
                    }
                });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$entityType.'_export_'.date('Y-m-d_His').'.csv"',
            'Cache-Control' => 'no-cache',
        ]);
    }

    /**
     * Build the export query for a given entity type.
     */
    private function buildExportQuery(string $entityType, array $filters)
    {
        $culture = app()->getLocale();

        $query = match ($entityType) {
            'informationObject' => DB::table('information_object')
                ->join('object', 'information_object.id', '=', 'object.id')
                ->leftJoin('information_object_i18n', function ($join) use ($culture) {
                    $join->on('information_object.id', '=', 'information_object_i18n.id')
                        ->where('information_object_i18n.culture', '=', $culture);
                })
                ->select(
                    'information_object.id',
                    'information_object.identifier',
                    'information_object_i18n.title',
                    'information_object_i18n.scope_and_content',
                    'information_object_i18n.archival_history',
                    'information_object_i18n.acquisition',
                    'information_object_i18n.extent_and_medium',
                    'information_object_i18n.appraisal',
                    'information_object_i18n.accruals',
                    'information_object_i18n.arrangement',
                    'information_object_i18n.access_conditions',
                    'information_object_i18n.reproduction_conditions',
                    'information_object_i18n.physical_characteristics',
                    'information_object_i18n.finding_aids',
                    'information_object_i18n.location_of_originals',
                    'information_object_i18n.location_of_copies',
                    'information_object_i18n.related_units_of_description',
                    'information_object_i18n.rules',
                    'information_object_i18n.sources',
                    'information_object_i18n.revision_history',
                    'object.created_at',
                    'object.updated_at'
                ),
            'actor' => DB::table('actor')
                ->join('object', 'actor.id', '=', 'object.id')
                ->leftJoin('actor_i18n', function ($join) use ($culture) {
                    $join->on('actor.id', '=', 'actor_i18n.id')
                        ->where('actor_i18n.culture', '=', $culture);
                })
                ->where('object.class_name', 'QubitActor')
                ->select(
                    'actor.id',
                    'actor_i18n.authorized_form_of_name',
                    'actor_i18n.dates_of_existence',
                    'actor_i18n.history',
                    'actor_i18n.places',
                    'actor_i18n.legal_status',
                    'actor_i18n.functions',
                    'actor_i18n.mandates',
                    'actor_i18n.internal_structures',
                    'actor_i18n.general_context',
                    'actor_i18n.rules',
                    'actor_i18n.sources',
                    'actor_i18n.revision_history',
                    'object.created_at',
                    'object.updated_at'
                ),
            'repository' => DB::table('repository')
                ->join('object', 'repository.id', '=', 'object.id')
                ->join('actor', 'repository.id', '=', 'actor.id')
                ->leftJoin('actor_i18n', function ($join) use ($culture) {
                    $join->on('actor.id', '=', 'actor_i18n.id')
                        ->where('actor_i18n.culture', '=', $culture);
                })
                ->leftJoin('repository_i18n', function ($join) use ($culture) {
                    $join->on('repository.id', '=', 'repository_i18n.id')
                        ->where('repository_i18n.culture', '=', $culture);
                })
                ->select(
                    'repository.id',
                    'actor_i18n.authorized_form_of_name',
                    'actor_i18n.history',
                    'repository_i18n.geocultural_context',
                    'repository_i18n.collecting_policies',
                    'repository_i18n.buildings',
                    'repository_i18n.holdings',
                    'repository_i18n.finding_aids',
                    'repository_i18n.opening_times',
                    'repository_i18n.access_conditions',
                    'object.created_at',
                    'object.updated_at'
                ),
            'accession' => DB::table('accession')
                ->join('object', 'accession.id', '=', 'object.id')
                ->leftJoin('accession_i18n', function ($join) use ($culture) {
                    $join->on('accession.id', '=', 'accession_i18n.id')
                        ->where('accession_i18n.culture', '=', $culture);
                })
                ->select(
                    'accession.id',
                    'accession.identifier',
                    'accession.date',
                    'accession_i18n.title',
                    'accession_i18n.scope_and_content',
                    'accession_i18n.archival_history',
                    'accession_i18n.appraisal',
                    'accession_i18n.source_of_acquisition',
                    'accession_i18n.location_information',
                    'accession_i18n.physical_characteristics',
                    'accession_i18n.processing_notes',
                    'accession_i18n.received_extent_units',
                    'object.created_at',
                    'object.updated_at'
                ),
            'donor' => DB::table('donor')
                ->join('object', 'donor.id', '=', 'object.id')
                ->join('actor', 'donor.id', '=', 'actor.id')
                ->leftJoin('actor_i18n', function ($join) use ($culture) {
                    $join->on('actor.id', '=', 'actor_i18n.id')
                        ->where('actor_i18n.culture', '=', $culture);
                })
                ->select(
                    'donor.id',
                    'actor_i18n.authorized_form_of_name',
                    'actor_i18n.history',
                    'actor_i18n.places',
                    'object.created_at',
                    'object.updated_at'
                ),
            'physicalObject' => DB::table('physical_object')
                ->join('object', 'physical_object.id', '=', 'object.id')
                ->leftJoin('physical_object_i18n', function ($join) use ($culture) {
                    $join->on('physical_object.id', '=', 'physical_object_i18n.id')
                        ->where('physical_object_i18n.culture', '=', $culture);
                })
                ->select(
                    'physical_object.id',
                    'physical_object_i18n.name',
                    'physical_object_i18n.description',
                    'physical_object_i18n.location',
                    'object.created_at',
                    'object.updated_at'
                ),
            default => DB::table('object')->whereRaw('1=0'),
        };

        if ($entityType === 'informationObject') {
            if (! empty($filters['repository_id'])) {
                $query->where('information_object.repository_id', (int) $filters['repository_id']);
            }
            \AhgCore\Support\TenantScope::apply($query, 'information_object.repository_id'); // GHSA-fqxh-fv8c-mq23
        }

        // Apply date filters
        if (! empty($filters['date_from'])) {
            $query->where('object.created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('object.created_at', '<=', $filters['date_to'].' 23:59:59');
        }

        return $query;
    }

    // ════════════════════════════════════════════════════════
    // Issue #740 - Data-migration exports parity helpers
    // PSIS twin: atom-ahg-plugins#86
    // ════════════════════════════════════════════════════════

    /**
     * Apply the saved field-mapping shape (PSIS style: list of
     * { include, source_field, atom_field, ahg_field, constant_value,
     *   concatenate, concat_constant, concat_symbol }) to a parsed
     * detection set and return canonical AHG records.
     */
    public function transformWithMapping(array $rows, array $headers, array $mapping): array
    {
        $transformed = [];

        foreach ($rows as $row) {
            $record = [];
            $isAssoc = array_keys($row) !== range(0, count($row) - 1);

            // Pass through native ahg* / _digitalObject* fields directly.
            foreach ($headers as $index => $header) {
                if ($header === null || $header === '') {
                    continue;
                }
                if (str_starts_with((string) $header, 'ahg') || str_starts_with((string) $header, '_digitalObject')) {
                    $value = $isAssoc ? ($row[$header] ?? null) : ($row[$index] ?? null);
                    if ($value !== null) {
                        $record[$header] = is_string($value) ? trim($value) : $value;
                    }
                }
            }

            foreach ($mapping as $fieldConfig) {
                if (empty($fieldConfig['include'])) {
                    continue;
                }
                $sourceField = $fieldConfig['source_field'] ?? '';
                $atomField = $fieldConfig['atom_field'] ?? '';
                $ahgField = $fieldConfig['ahg_field'] ?? '';
                $constantValue = $fieldConfig['constant_value'] ?? '';
                $concatenate = ! empty($fieldConfig['concatenate']);
                $concatConstant = ! empty($fieldConfig['concat_constant']);
                $concatSymbol = $fieldConfig['concat_symbol'] ?? '|';

                if ($atomField === '' && $ahgField === '') {
                    continue;
                }

                $value = '';
                if ($concatConstant && $constantValue !== '') {
                    $value = $constantValue;
                } elseif ($sourceField !== '') {
                    if ($isAssoc) {
                        $value = isset($row[$sourceField]) ? trim((string) $row[$sourceField]) : '';
                    } else {
                        $sourceIndex = array_search($sourceField, $headers, true);
                        $value = ($sourceIndex !== false && isset($row[$sourceIndex])) ? trim((string) $row[$sourceIndex]) : '';
                    }
                }

                if (! $concatConstant && $constantValue !== '' && $value === '') {
                    $value = $constantValue;
                }

                if ($value === '') {
                    continue;
                }

                $symbol = ($concatSymbol === '\n' || $concatSymbol === "\\n") ? "\n" : $concatSymbol;

                foreach ([$atomField, $ahgField] as $target) {
                    if ($target === '' || $target === null) {
                        continue;
                    }
                    if (! isset($record[$target]) || $record[$target] === '') {
                        $record[$target] = $value;
                    } elseif ($concatenate) {
                        $record[$target] .= $symbol.$value;
                    }
                }
            }

            // Promote internal _digitalObject* into export columns.
            if (! empty($record['_digitalObjectPath'])) {
                $record['digitalObjectPath'] = $record['_digitalObjectPath'];
            }
            if (! empty($record['_digitalObjectFilename'])) {
                $record['digitalObjectFilename'] = $record['_digitalObjectFilename'];
            }
            if (! empty($record['_digitalObjectPaths'])) {
                $record['allFilenames'] = $record['_digitalObjectPaths'];
            }

            if (! empty($record)) {
                $transformed[] = $record;
            }
        }

        return $transformed;
    }

    /**
     * Generate an EAD 2002 XML document from a list of transformed records.
     * Mirrors PSIS dataMigrationExportEadAction::generateEad().
     */
    public function generateEadXml(array $records, string $sourceFilename = 'collection'): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $ead = $dom->createElement('ead');
        $ead->setAttribute('xmlns', 'urn:isbn:1-931666-22-9');
        $ead->setAttribute('xmlns:xlink', 'http://www.w3.org/1999/xlink');
        $ead->setAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $ead->setAttribute('xsi:schemaLocation', 'urn:isbn:1-931666-22-9 http://www.loc.gov/ead/ead.xsd');
        $dom->appendChild($ead);

        $eadheader = $dom->createElement('eadheader');
        $eadheader->appendChild($dom->createElement('eadid', pathinfo($sourceFilename, PATHINFO_FILENAME)));

        $filedesc = $dom->createElement('filedesc');
        $titlestmt = $dom->createElement('titlestmt');
        $titlestmt->appendChild($dom->createElement('titleproper', 'Import from '.$sourceFilename));
        $filedesc->appendChild($titlestmt);
        $eadheader->appendChild($filedesc);
        $ead->appendChild($eadheader);

        $archdesc = $dom->createElement('archdesc');
        $archdesc->setAttribute('level', 'collection');
        $topDid = $dom->createElement('did');
        $topDid->appendChild($dom->createElement('unittitle', 'Imported Collection'));
        $archdesc->appendChild($topDid);

        $dsc = $dom->createElement('dsc');

        foreach ($records as $record) {
            $c = $dom->createElement('c');
            $c->setAttribute('level', $record['levelOfDescription'] ?? 'item');
            $did = $dom->createElement('did');

            $this->appendIfPresent($dom, $did, 'unitid', $record['identifier'] ?? '');
            $this->appendIfPresent($dom, $did, 'unittitle', $record['title'] ?? '');
            $this->appendIfPresent($dom, $did, 'unitdate', $record['eventDates'] ?? '');

            if (! empty($record['extentAndMedium'])) {
                $physdesc = $dom->createElement('physdesc');
                $physdesc->appendChild($dom->createElement('extent', (string) $record['extentAndMedium']));
                $did->appendChild($physdesc);
            }

            if (! empty($record['language'])) {
                $langmaterial = $dom->createElement('langmaterial');
                $langmaterial->appendChild($dom->createElement('language', (string) $record['language']));
                $did->appendChild($langmaterial);
            }

            if (! empty($record['eventActors'])) {
                $origination = $dom->createElement('origination');
                $origination->appendChild($dom->createElement('persname', (string) $record['eventActors']));
                $did->appendChild($origination);
            }

            $c->appendChild($did);

            foreach ([
                'scopeAndContent' => 'scopecontent',
                'archivalHistory' => 'custodhist',
                'accessConditions' => 'accessrestrict',
                'generalNote' => 'note',
            ] as $field => $tag) {
                if (! empty($record[$field])) {
                    $node = $dom->createElement($tag);
                    $node->appendChild($dom->createElement('p', (string) $record[$field]));
                    $c->appendChild($node);
                }
            }

            $controlaccess = $dom->createElement('controlaccess');
            $hasControlAccess = false;
            foreach (['subjectAccessPoints' => 'subject', 'placeAccessPoints' => 'geogname', 'nameAccessPoints' => 'persname'] as $field => $tag) {
                if (empty($record[$field])) {
                    continue;
                }
                foreach (explode('|', (string) $record[$field]) as $item) {
                    $item = trim($item);
                    if ($item !== '') {
                        $controlaccess->appendChild($dom->createElement($tag, $item));
                        $hasControlAccess = true;
                    }
                }
            }
            if ($hasControlAccess) {
                $c->appendChild($controlaccess);
            }

            $dsc->appendChild($c);
        }

        $archdesc->appendChild($dsc);
        $ead->appendChild($archdesc);

        return $dom->saveXML();
    }

    private function appendIfPresent(\DOMDocument $dom, \DOMElement $parent, string $tag, string $value): void
    {
        if ($value !== '' && $value !== null) {
            $parent->appendChild($dom->createElement($tag, $value));
        }
    }

    /**
     * Build AHG Extended CSV output (ISAD + AHG sidecar columns).
     */
    public function buildAhgCsv(array $records): string
    {
        $columns = [
            'legacyId', 'parentId', 'qubitParentSlug', 'identifier', 'culture', 'title',
            'levelOfDescription', 'extentAndMedium', 'repository', 'archivalHistory',
            'acquisition', 'scopeAndContent', 'appraisal', 'accruals', 'arrangement',
            'accessConditions', 'reproductionConditions', 'language', 'script', 'languageNote',
            'physicalCharacteristics', 'findingAids', 'locationOfOriginals', 'locationOfCopies',
            'relatedUnitsOfDescription', 'publicationNote', 'generalNote', 'archivistNote',
            'rules', 'descriptionIdentifier', 'institutionIdentifier', 'revisionHistory',
            'sources', 'eventDates', 'eventTypes', 'eventActors', 'eventActorHistories',
            'eventPlaces', 'subjectAccessPoints', 'placeAccessPoints', 'nameAccessPoints',
            'genreAccessPoints', 'digitalObjectPath', 'digitalObjectFilename', 'digitalObjectURI',
            'ahgSecurityClassification', 'ahgAccessLevel', 'ahgRightsStatement', 'ahgRightsBasis',
            'ahgCopyrightStatus', 'ahgProvenanceHistory', 'ahgProvenanceEventDates',
            'ahgProvenanceEventTypes', 'ahgProvenanceEventDescriptions', 'ahgProvenanceEventAgents',
            'ahgProvenanceFirstDate', 'ahgProvenanceLastDate', 'ahgProvenanceEventCount',
            'ahgRelationships', 'ahgConditionOverallRating', 'ahgConditionSummary',
            'ahgConditionRecommendations', 'ahgConditionPriority', 'ahgConditionContext',
            'ahgConditionAssessmentDate', 'ahgConditionNextCheckDate', 'ahgConditionEnvironmentalNotes',
            'ahgConditionHandlingNotes', 'ahgConditionDisplayNotes', 'ahgConditionStorageNotes',
            'Filename', 'digitalObjectChecksum', 'digitalObjectMimeType', 'digitalObjectSize',
            'allFilenames',
        ];

        $fh = fopen('php://temp', 'r+');
        // UTF-8 BOM for Excel.
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $columns);
        foreach ($records as $record) {
            $row = [];
            foreach ($columns as $col) {
                $v = $record[$col] ?? '';
                if (is_array($v)) {
                    $v = implode('|', $v);
                }
                $row[] = $v;
            }
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /**
     * Per-sector column-resolver. Returns ordered [column => label] pairs that
     * match the sector exporter contract from PSIS (ArchivesExporter,
     * MuseumExporter, LibraryExporter, GalleryExporter, DamExporter).
     */
    public function sectorColumns(string $sector): array
    {
        return match ($sector) {
            'museum' => [
                'identifier' => 'Object number',
                'title' => 'Object name',
                'objectType' => 'Object type',
                'materials' => 'Materials',
                'technique' => 'Technique',
                'dimensions' => 'Dimensions',
                'productionDate' => 'Production date',
                'productionPlace' => 'Production place',
                'maker' => 'Maker',
                'inscription' => 'Inscription',
                'condition' => 'Condition',
                'location' => 'Location',
                'accession' => 'Accession',
                'subjectAccessPoints' => 'Subject',
            ],
            'library' => [
                'identifier' => 'Call number',
                'title' => 'Title',
                'author' => 'Author',
                'edition' => 'Edition',
                'publisher' => 'Publisher',
                'publicationPlace' => 'Publication place',
                'publicationDate' => 'Publication date',
                'isbn' => 'ISBN',
                'issn' => 'ISSN',
                'extentAndMedium' => 'Extent',
                'subjectAccessPoints' => 'Subject',
                'language' => 'Language',
            ],
            'gallery' => [
                'identifier' => 'Identifier',
                'title' => 'Title',
                'artist' => 'Artist',
                'medium' => 'Medium',
                'support' => 'Support',
                'dimensions' => 'Dimensions',
                'creationDate' => 'Date of creation',
                'style' => 'Style',
                'provenance' => 'Provenance',
                'exhibition' => 'Exhibition history',
                'condition' => 'Condition',
                'location' => 'Location',
            ],
            'dam' => [
                'identifier' => 'Asset ID',
                'title' => 'Title',
                'filename' => 'Filename',
                'mimeType' => 'MIME type',
                'fileSize' => 'File size',
                'checksum' => 'Checksum',
                'createdBy' => 'Created by',
                'createdAt' => 'Created at',
                'rights' => 'Rights',
                'subjectAccessPoints' => 'Subject',
            ],
            default => [ // archive (ISAD-G) is the fallback
                'identifier' => 'Identifier',
                'title' => 'Title',
                'levelOfDescription' => 'Level of description',
                'extentAndMedium' => 'Extent and medium',
                'repository' => 'Repository',
                'archivalHistory' => 'Archival history',
                'scopeAndContent' => 'Scope and content',
                'accessConditions' => 'Access conditions',
                'language' => 'Language',
                'eventDates' => 'Dates',
                'eventActors' => 'Creators',
                'subjectAccessPoints' => 'Subject',
                'placeAccessPoints' => 'Places',
                'nameAccessPoints' => 'Names',
            ],
        };
    }

    /**
     * Render a sector-specific CSV from a list of transformed records.
     */
    public function sectorExportCsv(string $sector, array $records): string
    {
        $columns = $this->sectorColumns($sector);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_values($columns));
        foreach ($records as $record) {
            $row = [];
            foreach (array_keys($columns) as $col) {
                $v = $record[$col] ?? '';
                if (is_array($v)) {
                    $v = implode('|', $v);
                }
                $row[] = $v;
            }
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /**
     * Probe an uploaded XLS/XLSX/CSV and return per-sheet metadata
     * (name, index, row count, column headers). Returns a single
     * synthetic "Sheet1" entry for CSV / TSV inputs so the UI can
     * render uniformly regardless of source format.
     */
    public function detectSpreadsheetSheets(string $path): array
    {
        if (! file_exists($path)) {
            return ['success' => false, 'error' => 'File not found'];
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['csv', 'tsv', 'txt'], true)) {
            $delimiter = $ext === 'tsv' ? "\t" : ',';
            $headers = [];
            $rowCount = 0;
            if (($fh = @fopen($path, 'r')) !== false) {
                $bom = fread($fh, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($fh);
                }
                $headers = fgetcsv($fh, 0, $delimiter) ?: [];
                while (fgetcsv($fh, 0, $delimiter) !== false) {
                    $rowCount++;
                }
                fclose($fh);
            }

            return [
                'success' => true,
                'sheets' => [[
                    'index' => 0,
                    'name' => 'Sheet1',
                    'rows' => $rowCount,
                    'headers' => array_values(array_map('trim', $headers)),
                ]],
                'count' => 1,
            ];
        }

        if (! in_array($ext, ['xls', 'xlsx'], true)) {
            return ['success' => false, 'error' => 'Unsupported file type: '.$ext];
        }

        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return ['success' => false, 'error' => 'PhpSpreadsheet not installed'];
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheets = [];
            foreach ($spreadsheet->getSheetNames() as $idx => $name) {
                $sheet = $spreadsheet->getSheet($idx);
                $headers = [];
                $highestColumn = $sheet->getHighestDataColumn(1);
                $row = $sheet->rangeToArray('A1:'.$highestColumn.'1', null, true, true, false)[0] ?? [];
                foreach ($row as $h) {
                    if ($h !== null && $h !== '') {
                        $headers[] = (string) $h;
                    }
                }
                $sheets[] = [
                    'index' => $idx,
                    'name' => $name,
                    'rows' => max(0, $sheet->getHighestDataRow() - 1),
                    'headers' => $headers,
                ];
            }

            return ['success' => true, 'sheets' => $sheets, 'count' => count($sheets)];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Rename a saved mapping. Returns true if the row existed and was renamed.
     */
    public function renameMapping(int $id, string $newName): bool
    {
        $newName = trim($newName);
        if ($id <= 0 || $newName === '') {
            return false;
        }

        return DB::table('atom_data_mapping')
            ->where('id', $id)
            ->update([
                'name' => $newName,
                'updated_at' => now(),
            ]) > 0;
    }

    /**
     * Return the first $limit rows of the parsed source file, projected
     * through the current mapping. Used for the live preview pane on the
     * mapping screen.
     */
    public function previewMapped(string $path, array $mapping, int $limit = 10): array
    {
        if (! file_exists($path)) {
            return ['headers' => [], 'rows' => [], 'preview' => []];
        }

        $parsed = $this->parseCSV($path, $limit);
        $headers = $parsed['headers'] ?? [];
        $rows = $parsed['rows'] ?? [];

        // parseCSV returns assoc rows; reshape into PSIS-style indexed rows
        // so transformWithMapping can use array_search on headers.
        $indexedRows = [];
        foreach ($rows as $assoc) {
            $indexed = [];
            foreach ($headers as $h) {
                $indexed[] = $assoc[$h] ?? '';
            }
            $indexedRows[] = $indexed;
        }

        $records = $this->transformWithMapping($indexedRows, $headers, $mapping);

        return [
            'headers' => $headers,
            'rows' => $rows,
            'preview' => $records,
        ];
    }

    /**
     * Get column name => header label map for export.
     */
    private function getExportColumns(string $entityType): array
    {
        return match ($entityType) {
            'informationObject' => [
                'id' => 'ID', 'identifier' => 'Identifier', 'title' => 'Title',
                'scope_and_content' => 'Scope and content', 'archival_history' => 'Archival history',
                'acquisition' => 'Acquisition', 'extent_and_medium' => 'Extent and medium',
                'appraisal' => 'Appraisal', 'accruals' => 'Accruals', 'arrangement' => 'Arrangement',
                'access_conditions' => 'Access conditions', 'reproduction_conditions' => 'Reproduction conditions',
                'physical_characteristics' => 'Physical characteristics', 'finding_aids' => 'Finding aids',
                'location_of_originals' => 'Location of originals', 'location_of_copies' => 'Location of copies',
                'related_units_of_description' => 'Related units', 'rules' => 'Rules', 'sources' => 'Sources',
                'revision_history' => 'Revision history', 'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            'actor' => [
                'id' => 'ID', 'authorized_form_of_name' => 'Name', 'dates_of_existence' => 'Dates of existence',
                'history' => 'History', 'places' => 'Places', 'legal_status' => 'Legal status',
                'functions' => 'Functions', 'mandates' => 'Mandates', 'internal_structures' => 'Internal structures',
                'general_context' => 'General context', 'rules' => 'Rules', 'sources' => 'Sources',
                'revision_history' => 'Revision history', 'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            'repository' => [
                'id' => 'ID', 'authorized_form_of_name' => 'Name', 'history' => 'History',
                'geocultural_context' => 'Geocultural context', 'collecting_policies' => 'Collecting policies',
                'buildings' => 'Buildings', 'holdings' => 'Holdings', 'finding_aids' => 'Finding aids',
                'opening_times' => 'Opening times', 'access_conditions' => 'Access conditions',
                'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            'accession' => [
                'id' => 'ID', 'identifier' => 'Identifier', 'date' => 'Date', 'title' => 'Title',
                'scope_and_content' => 'Scope and content', 'archival_history' => 'Archival history',
                'appraisal' => 'Appraisal', 'source_of_acquisition' => 'Source of acquisition',
                'location_information' => 'Location', 'physical_characteristics' => 'Physical characteristics',
                'processing_notes' => 'Processing notes', 'received_extent_units' => 'Received extent',
                'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            'donor' => [
                'id' => 'ID', 'authorized_form_of_name' => 'Name', 'history' => 'History',
                'places' => 'Places', 'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            'physicalObject' => [
                'id' => 'ID', 'name' => 'Name', 'description' => 'Description',
                'location' => 'Location', 'created_at' => 'Created', 'updated_at' => 'Updated',
            ],
            default => ['id' => 'ID'],
        };
    }
}
