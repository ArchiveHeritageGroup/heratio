<?php

/**
 * heratio#1862 - run the reparative description scan from the CLI or cron.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Console;

use AhgReparative\Services\FieldCatalogue;
use AhgReparative\Services\ScanService;
use Illuminate\Console\Command;

class ReparativeScanCommand extends Command
{
    protected $signature = 'ahg:reparative-scan
        {--collection= : Scan one collection (description id) and everything under it}
        {--record= : Scan one record (id)}
        {--entity=information_object : Kind of record for --record}
        {--changed : Scan only records changed since the last full or scheduled scan}';

    protected $description = 'Scan descriptions, authority records, terms and captions against the reparative description guideline packs (no AI)';

    public function handle(ScanService $scans): int
    {
        $entity = (string) $this->option('entity');
        if (! isset(FieldCatalogue::TYPES[$entity])) {
            $this->error('Unknown --entity. Use one of: '.implode(', ', array_keys(FieldCatalogue::TYPES)));

            return self::INVALID;
        }
        [$scope, $id] = match (true) {
            (bool) $this->option('collection') => ['collection', (int) $this->option('collection')],
            (bool) $this->option('record') => ['record', (int) $this->option('record')],
            (bool) $this->option('changed') => ['changed', null],
            default => ['all', null],
        };
        $scan = $scans->run($scope, $id, $entity, 'schedule');
        $this->info("Scan {$scan->id} ({$scope}): {$scan->status}; {$scan->records_scanned} records, {$scan->fields_scanned} fields, {$scan->matches_found} matches.");
        if ($scan->error) {
            $this->error($scan->error);
        }

        return $scan->status === 'finished' ? self::SUCCESS : self::FAILURE;
    }
}
