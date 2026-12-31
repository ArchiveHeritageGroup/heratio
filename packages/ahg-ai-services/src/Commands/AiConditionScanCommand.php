<?php

/**
 * AiConditionScanCommand - bulk AI condition assessment through the AI gateway (heratio#1865).
 *
 * @copyright  Johan Pieterse / Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
 */

namespace AhgAiServices\Commands;

use AhgAiServices\Services\ConditionAssessmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Bulk AI condition assessment (heratio#1865): each record's newest master
 * image that has no assessment yet goes through the AI gateway, and the result
 * is stored as a pending proposal for review. Records with AI switched off
 * (#1803) or under a community protocol are skipped by the service.
 */
class AiConditionScanCommand extends Command
{
    protected $signature = 'ahg:ai-condition-scan
        {--repository= : Only records held by this repository id}
        {--limit=50 : Most images to assess in this run}
        {--confidence= : Lowest damage confidence kept (0-1; default the AI condition setting)}
        {--dry-run : List what would be assessed, send nothing}';

    protected $description = 'AI condition assessment of record images through the AI gateway, stored for review';

    /** Exit code for "capability not available": distinct from SUCCESS (0) and FAILURE (1). */
    public const DISABLED = self::INVALID;

    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'tif', 'tiff', 'webp'];

    public function handle(ConditionAssessmentService $service): int
    {
        $dry = (bool) $this->option('dry-run');
        if (! $dry && ($reason = $service->unavailableReason())) {
            $this->error($reason);

            return self::DISABLED;
        }
        $limit = max(1, (int) $this->option('limit'));
        $min = $this->option('confidence') !== null ? max(0.0, min(1.0, (float) $this->option('confidence'))) : null;

        $q = DB::table('digital_object as d')
            ->join('information_object as io', 'io.id', '=', 'd.object_id')
            ->whereNull('d.parent_id')->whereNotNull('d.path')->whereNotNull('d.name')
            ->where('io.id', '!=', 1)
            ->whereNotExists(fn ($s) => $s->from('ahg_ai_condition_assessment as a')->whereColumn('a.digital_object_id', 'd.id'))
            ->when($this->option('repository'), fn ($q, $r) => $q->where('io.repository_id', (int) $r))
            ->orderByDesc('d.id')
            ->select('d.id', 'd.object_id', 'd.path', 'd.name');

        $done = $failed = $skipped = $locked = $seen = 0;
        foreach ($q->lazyById(200, 'd.id', 'id') as $row) {
            if ($seen >= $limit) {
                break;
            }
            if (! in_array(strtolower(pathinfo((string) $row->name, PATHINFO_EXTENSION)), self::IMAGE_EXTS, true)) {
                continue;
            }
            $file = $this->resolve((string) $row->path, (string) $row->name);
            if ($file === null) {
                $skipped++;
                continue;
            }
            if (! ConditionAssessmentService::readable($file)) {
                $locked++;
                continue;
            }
            $seen++;
            if ($dry) {
                $this->line("would assess record {$row->object_id}: {$row->name}");
                continue;
            }
            $r = $service->assess((int) $row->object_id, $file, 'bulk', (int) $row->id, $min);
            if ($r['success']) {
                $done++;
                $this->line("record {$row->object_id}: {$r['condition_grade']} ({$r['overall_score']}), assessment {$r['assessment_id']}");
            } else {
                $failed++;
                $this->warn("record {$row->object_id}: {$r['error']}");
            }
        }

        $this->info($dry
            ? "{$seen} image(s) would be assessed; {$skipped} file(s) not found; {$locked} encrypted by external tooling."
            : "Assessed {$done}, failed or refused {$failed}, file not found {$skipped}, encrypted by external tooling {$locked}. Results wait for review under AI condition assessment.");

        return $failed > 0 && $done === 0 && ! $dry ? self::FAILURE : self::SUCCESS;
    }

    /** The stored path starts with /uploads/; storage_path first, uploads_path as fallback. */
    private function resolve(string $path, string $name): ?string
    {
        $rel = ltrim($path, '/').$name;
        foreach ([config('heratio.storage_path'), config('heratio.uploads_path')] as $root) {
            $full = rtrim((string) $root, '/').'/'.$rel;
            if ($root && is_file($full)) {
                return $full;
            }
        }

        return null;
    }
}
