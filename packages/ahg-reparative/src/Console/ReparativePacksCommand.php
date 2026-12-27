<?php

/**
 * heratio#1862 - install, import and export reparative guideline packs.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Console;

use AhgReparative\Services\GuidelineFormat;
use AhgReparative\Services\PackService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReparativePacksCommand extends Command
{
    protected $signature = 'ahg:reparative-packs
        {--sync : Install the neutral starter pack and every registered pack not installed yet}
        {--import= : Import a MicroPasts-format JSON or CSV guideline file}
        {--export= : Export the pack with this id (prints to standard output)}
        {--format=json : json or csv for --export}';

    protected $description = 'Install, import or export reparative description guideline packs';

    public function handle(PackService $packs, GuidelineFormat $format): int
    {
        if ($this->option('import')) {
            $res = $packs->importFile((string) $this->option('import'), null);
            $res['ok'] ? $this->info('Imported as pack '.$res['id'].'.') : $this->error((string) $res['reason']);

            return $res['ok'] ? self::SUCCESS : self::FAILURE;
        }
        if ($this->option('export')) {
            $data = $packs->export((int) $this->option('export'));
            $this->output->write($this->option('format') === 'csv' ? $format->toCsv($data) : $format->toJson($data));

            return self::SUCCESS;
        }
        if ($this->option('sync')) {
            $res = $packs->sync();
            foreach (['installed', 'skipped', 'errors'] as $k) {
                foreach ($res[$k] as $line) {
                    $this->line(ucfirst($k).': '.$line);
                }
            }

            return $res['errors'] ? self::FAILURE : self::SUCCESS;
        }
        foreach ($packs->all() as $p) {
            $this->line(sprintf('%d  %s %s  (%s, %d rules)%s', $p->id, $p->code, $p->version, $p->market ?: '-', $p->rule_count, $p->is_active ? '' : '  inactive'));
        }

        return self::SUCCESS;
    }
}
