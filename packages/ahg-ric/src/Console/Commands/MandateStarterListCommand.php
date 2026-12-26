<?php

/**
 * heratio#1848 - load a starter list of mandates (a country module's
 * legislation, for example) from a CSV or JSON file. Columns / keys: title,
 * type_id, citation, jurisdiction, in_force_from, in_force_to, text_url.
 * Rows already present (same citation, or same title) are skipped.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Console\Commands;

use AhgRic\Services\MandateService;
use Illuminate\Console\Command;

class MandateStarterListCommand extends Command
{
    protected $signature = 'ahg:mandates-import {file : CSV (with a header row) or JSON array}';

    protected $description = 'Load a starter list of mandates (laws, regulations, policies, delegations)';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        if (! is_readable($file)) {
            $this->error("Cannot read {$file}");

            return self::FAILURE;
        }
        if (str_ends_with(strtolower($file), '.json')) {
            $rows = json_decode((string) file_get_contents($file), true);
        } else {
            $fh = fopen($file, 'r');
            $head = array_map('trim', (array) fgetcsv($fh));
            $rows = [];
            while (($r = fgetcsv($fh)) !== false) {
                if (count($r) === count($head)) {
                    $rows[] = array_map(fn ($v) => $v === '' ? null : $v, array_combine($head, $r));
                }
            }
            fclose($fh);
        }
        if (! is_array($rows)) {
            $this->error('The file holds no rows.');

            return self::FAILURE;
        }
        $added = (new MandateService())->importStarterList($rows);
        $this->info("{$added} mandate(s) added, ".(count($rows) - $added).' skipped.');

        return self::SUCCESS;
    }
}
