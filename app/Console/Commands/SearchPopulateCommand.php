<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Old name kept for scripts; runs Heratio's own ahg:search-populate. */
class SearchPopulateCommand extends Command
{
    protected $signature = 'heratio:search:populate {--exclude-types= : Comma-separated list of types to exclude}';

    protected $description = 'Populate the search indices (same as ahg:search-populate)';

    public function handle(): int
    {
        $args = array_filter(['--exclude-types' => $this->option('exclude-types')]);

        return $this->call('ahg:search-populate', $args);
    }
}
