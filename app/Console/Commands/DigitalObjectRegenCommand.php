<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Old name kept for scripts; runs Heratio's own ahg:regen-derivatives. */
class DigitalObjectRegenCommand extends Command
{
    protected $signature = 'heratio:digitalobject:regen-derivatives
                            {--slug= : Only regenerate derivatives for this slug}
                            {--force : Force regeneration even if derivatives exist}
                            {--only-externals : Only regenerate external digital objects}';

    protected $description = 'Regenerate digital object derivatives (same as ahg:regen-derivatives)';

    public function handle(): int
    {
        $args = array_filter([
            '--slug' => $this->option('slug'),
            '--force' => $this->option('force'),
            '--only-externals' => $this->option('only-externals'),
        ]);

        return $this->call('ahg:regen-derivatives', $args);
    }
}
