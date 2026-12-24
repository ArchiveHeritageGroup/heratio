<?php

/**
 * OcflImportCommand - import external OCFL 1.1 objects (heratio#1789).
 *
 *   php artisan ocfl:import /path/to/storage-root-or-object
 *       [--parent=ID] [--repository=ID] [--accession=NUMBER] [--dry-run]
 *
 * Every object is checked first (inventory, digests, fixity); a broken object
 * is refused with the reasons and nothing of it is stored. An object already
 * imported is skipped. Exit code 1 when any object was refused.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Console\Commands;

use AhgOcfl\Import\OcflImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OcflImportCommand extends Command
{
    protected $signature = 'ocfl:import
        {path : An OCFL storage root, a folder of objects, or one object}
        {--parent=1 : Parent description id for the new records}
        {--repository= : Repository id for the new records}
        {--accession= : Accession number to link the records to (created when it does not exist)}
        {--dry-run : Check the objects only; store nothing}';

    protected $description = 'Import OCFL 1.1 objects made by other systems as descriptions with digital objects, version history and PROV-O history.';

    public function handle(OcflImportService $service): int
    {
        $parent = (int) $this->option('parent');
        if ($parent > 1 && ! DB::table('information_object')->where('id', $parent)->exists()) {
            $this->error(__('Parent description :id does not exist.', ['id' => $parent]));

            return self::FAILURE;
        }
        $results = $service->importPath((string) $this->argument('path'), [
            'parent_id' => max(1, $parent),
            'repository_id' => $this->option('repository') ? (int) $this->option('repository') : null,
            'accession' => $this->option('accession'),
            'dry_run' => (bool) $this->option('dry-run'),
        ]);
        $refused = 0;
        foreach ($results as $r) {
            $refused += $r['status'] === 'refused' ? 1 : 0;
            $this->report($r);
        }
        $this->line(__(':n object(s): :ok imported or valid, :skip skipped, :bad refused.', [
            'n' => count($results),
            'ok' => count(array_filter($results, fn ($r) => in_array($r['status'], ['imported', 'valid'], true))),
            'skip' => count(array_filter($results, fn ($r) => $r['status'] === 'skipped')),
            'bad' => $refused,
        ]));

        return $refused > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function report(array $r): void
    {
        match ($r['status']) {
            'imported' => $this->info(__(':object imported as record :io (:do digital objects, :v versions, :e history events).', [
                'object' => $r['object'], 'io' => $r['io_id'], 'do' => $r['digital_objects'], 'v' => $r['versions'], 'e' => $r['provenance_events']])),
            'valid' => $this->info(__(':object is valid (:v versions, :f files); nothing stored (dry run).', ['object' => $r['object'], 'v' => $r['versions'], 'f' => $r['files']])),
            default => $this->warn($r['object'].': '.implode(' ', $r['errors'] ?? [])),
        };
    }
}
