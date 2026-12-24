<?php

/**
 * ShelfScanCommand - run a library shelf scan from the command line
 * (heratio#1783).
 *
 *   php artisan ahg:library-shelf-scan 12                  run job 12 now
 *   php artisan ahg:library-shelf-scan --dry-run --photo=a.jpg --photo=b.jpg
 *                                                          read, identify and match, write nothing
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

namespace AhgLibrary\Console\Commands;

use AhgLibrary\Services\ShelfScanService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ShelfScanCommand extends Command
{
    protected $signature = 'ahg:library-shelf-scan
        {job? : Shelf scan job id to run}
        {--dry-run : Read, identify and match the --photo files without writing to the database}
        {--photo=* : Photo files for a dry run, in shelf order}
        {--crops= : Folder for spine crops in a dry run}
        {--out= : Write the dry-run readings as JSON to this file}
        {--replay= : With --dry-run, re-identify and match the readings in this dry-run JSON file without reading the photos}';

    protected $description = 'Catalogue a bookcase from shelf photos: read the spines, identify and match the books, and make drafts';

    public function handle(ShelfScanService $scan): int
    {
        if ($this->option('dry-run') && ($replay = $this->option('replay'))) {
            $saved = is_file($replay) ? json_decode((string) file_get_contents($replay), true) : null;
            if (! isset($saved['shelves'])) {
                $this->error("Not a dry-run file: {$replay}");

                return self::FAILURE;
            }
            $r = $scan->replay($saved['shelves']);
            if ($out = $this->option('out')) {
                file_put_contents($out, json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
            $this->table(array_keys($r['counts']), [array_values($r['counts'])]);

            return self::SUCCESS;
        }
        if ($this->option('dry-run')) {
            $paths = [];
            foreach ((array) $this->option('photo') as $p) {
                if (! is_file($p)) {
                    $this->error("No such file: {$p}");

                    return self::FAILURE;
                }
                $paths[pathinfo($p, PATHINFO_FILENAME)] = $p;
            }
            if (! $paths) {
                $this->error('Give at least one --photo for a dry run.');

                return self::FAILURE;
            }
            $r = $scan->dryRun($paths, $this->option('crops') ?: null);
            if ($out = $this->option('out')) {
                file_put_contents($out, json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
            $this->table(array_keys($r['counts']), [array_values($r['counts'])]);

            return self::SUCCESS;
        }

        $id = (int) $this->argument('job');
        if (! DB::table(ShelfScanService::JOB)->where('id', $id)->exists()) {
            $this->error("Shelf scan job {$id} not found.");

            return self::FAILURE;
        }
        $scan->run($id);
        $job = DB::table(ShelfScanService::JOB)->where('id', $id)->first();
        $this->line("{$job->status}: {$job->positions_count} positions, {$job->identified_count} identified, {$job->matched_count} matched, {$job->draft_count} drafts. {$job->message}");

        return $job->status === 'done' ? self::SUCCESS : self::FAILURE;
    }
}
