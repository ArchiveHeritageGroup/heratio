<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Old name kept for scripts; runs Heratio's own CSV import (ahg:csv-import). */
class ImportCsvCommand extends Command
{
    protected $signature = 'heratio:import:csv
                            {filename : Path to the CSV file to import}
                            {--source-name= : Source name for the import}
                            {--default-legacy-parent-id= : Default parent ID for legacy records}
                            {--skip-nested-set-build : Ignored: Heratio keeps the tree up to date itself}';

    protected $description = 'Import CSV data (same as ahg:csv-import)';

    public function handle(): int
    {
        $args = array_filter([
            'file' => $this->argument('filename'),
            '--source-name' => $this->option('source-name'),
            '--default-legacy-parent-id' => $this->option('default-legacy-parent-id'),
        ], fn ($v) => $v !== null && $v !== '');

        return $this->call('ahg:csv-import', $args);
    }
}
