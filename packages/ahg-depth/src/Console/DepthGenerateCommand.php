<?php

/**
 * ahg:depth-generate - queue and make depth maps through the AI gateway
 * (heratio#1857).
 *
 *   --collection=<id|slug>   queue every image in a collection first
 *   --records=<id,slug,...>  queue these records' images first
 *   --batch=<ref>            work only this batch
 *   --limit=<n>              most maps in this run (default: depth_batch_limit)
 *   --queue-only             queue, do not make maps now
 *
 * Makes maps only between 06:00 and 18:00 SAST and only when the feature and
 * its AI generation are switched on. Scheduled every 15 minutes by day
 * (cron job "depth-generate", off by default).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Console;

use AhgDepth\Services\DepthMapService;
use AhgDepth\Services\DepthSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DepthGenerateCommand extends Command
{
    protected $signature = 'ahg:depth-generate {--collection= : Record id or slug of a collection to queue} {--records= : Comma-separated record ids or slugs to queue} {--batch= : Work only this batch} {--limit= : Most depth maps in this run} {--queue-only : Queue only}';

    protected $description = 'Queue and make depth maps for photographs through the AHG AI gateway (06:00-18:00 SAST only)';

    public function handle(DepthMapService $depth): int
    {
        if (! DepthSettings::aiEnabled()) {
            $this->info('Depth maps through AI are switched off (Admin > Depth pop-out > Settings). Nothing sent.');

            return self::SUCCESS;
        }
        $batch = $this->option('batch') ?: null;
        if ($this->option('collection')) {
            $id = $this->resolveId((string) $this->option('collection'));
            if (! $id) {
                $this->error('No such collection.');

                return self::FAILURE;
            }
            $r = $depth->queueCollection($id, null);
            $batch = $r['batch'];
            $this->line("Queued {$r['queued']}, skipped {$r['skipped']}, without an image {$r['no_image']} (batch {$r['batch']}).");
        } elseif ($this->option('records')) {
            $ids = array_filter(array_map(fn ($v) => $this->resolveId(trim($v)), explode(',', (string) $this->option('records'))));
            $r = $depth->queueRecords($ids, null);
            $batch = $r['batch'];
            $this->line("Queued {$r['queued']}, skipped {$r['skipped']}, without an image {$r['no_image']} (batch {$r['batch']}).");
        }
        if ($this->option('queue-only')) {
            return self::SUCCESS;
        }
        $limit = $this->option('limit') ? max(1, (int) $this->option('limit')) : DepthSettings::batchLimit();
        $c = $depth->processQueue($limit, $batch);
        if ($c['night']) {
            $this->warn('Outside 06:00-18:00 SAST: the GPUs are off, the queue waits for the day.');

            return self::SUCCESS;
        }
        $this->line("Ready {$c['ready']}, failed {$c['failed']}, skipped {$c['skipped']}.".($c['unavailable'] ? ' The gateway could not answer; the rest stay queued.' : ''));

        return self::SUCCESS;
    }

    private function resolveId(string $v): ?int
    {
        if ($v === '') {
            return null;
        }
        if (ctype_digit($v)) {
            return (int) $v;
        }
        $id = DB::table('slug')->where('slug', $v)->value('object_id');

        return $id ? (int) $id : null;
    }
}
