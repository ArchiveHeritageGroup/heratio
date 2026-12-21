<?php

/**
 * Load storage locations from a CSV file (heratio#1819).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * Licensed under the GNU Affero General Public License v3.0 or later. This
 * file is part of Heratio. See <https://www.gnu.org/licenses/> for details.
 */

namespace AhgStorageManage\Commands;

use AhgStorageManage\Services\StorageLocationCsvService;
use Illuminate\Console\Command;

/** The web import without its row limit. Checks only, unless --apply is given. */
class StorageLocationImportCommand extends Command
{
    protected $signature = 'ahg:storage-location-import {file : CSV file} {--apply : Save the locations. Without this, only check the file}';

    protected $description = 'Load storage locations from a CSV file (checks only unless --apply)';

    public function handle(StorageLocationCsvService $csv): int
    {
        if (! is_file($this->argument('file')) || ! is_readable($this->argument('file'))) {
            $this->error('Cannot read '.$this->argument('file'));

            return self::FAILURE;
        }
        $report = $csv->import($this->argument('file'), (bool) $this->option('apply'));
        foreach ($report['errors'] as $error) {
            $this->error($error);
        }
        if ($report['ignored'] !== []) {
            $this->warn('Columns not used: '.implode(', ', $report['ignored']));
        }
        if ($report['errors'] !== []) {
            $this->line('Nothing was saved.');

            return self::FAILURE;
        }
        $this->info(sprintf('%d row(s): %d location(s) %s, %d already there.', $report['rows'], count($report['created']), $report['saved'] ? 'added' : 'would be added', $report['existing']));
        if (! $report['saved']) {
            $this->line('Run again with --apply to save them.');
        }

        return self::SUCCESS;
    }
}
