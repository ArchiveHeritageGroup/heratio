<?php

/**
 * DerivativeLineageService - Heratio ahg-media-processing
 *
 * heratio#1834: every derivative of a master file (thumbnail, reference,
 * redacted copy, watermarked copy) records which version of the master it
 * was made from. A derivative whose version is not the current one is out
 * of date.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgMediaProcessing\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DerivativeLineageService
{
    public const TABLE = 'ahg_derivative_lineage';

    public static function available(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable(self::TABLE);
    }

    /** Record that a derivative of $masterDoId was made from $sourceVersion. */
    public static function record(int $masterDoId, string $sourceVersion, string $kind, ?int $derivativeDoId = null): void
    {
        if (! self::available()) {
            return;
        }
        DB::table(self::TABLE)->insert([
            'derivative_do_id' => $derivativeDoId,
            'master_do_id' => $masterDoId,
            'source_version' => mb_substr($sourceVersion, 0, 20),
            'kind' => mb_substr($kind, 0, 30),
            'generated_at' => now(),
            'generated_by' => auth()->id(),
        ]);
    }

    /**
     * Record the master's current version against each derivative row it has
     * now (thumbnail, reference). Called after derivatives are (re)generated.
     */
    public static function recordCurrentDerivatives(int $masterDoId): void
    {
        if (! self::available()) {
            return;
        }
        $version = \AhgCore\Services\MediaCheckoutService::currentVersion($masterDoId);
        $children = DB::table('digital_object')->where('parent_id', $masterDoId)->get(['id', 'usage_id']);
        foreach ($children as $c) {
            self::record($masterDoId, $version, self::kindForUsage((int) $c->usage_id), (int) $c->id);
        }
    }

    /** Jobs that (re)make a master's derivatives; each has a public $masterId. */
    public const JOBS = [
        \AhgCore\Jobs\GenerateMediaDerivativesJob::class,
        \AhgCore\Jobs\RegenerateMediaJob::class,
        \AhgCore\Jobs\GenerateOfficePdfJob::class,
    ];

    /** Queue::after hook: record lineage when one of JOBS finished. */
    public static function afterJob(\Illuminate\Contracts\Queue\Job $job): void
    {
        try {
            if (! in_array($job->resolveName(), self::JOBS, true)) {
                return;
            }
            $command = unserialize($job->payload()['data']['command'] ?? '', ['allowed_classes' => self::JOBS]);
            if (is_object($command) && isset($command->masterId)) {
                self::recordCurrentDerivatives((int) $command->masterId);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[DerivativeLineage] '.$e->getMessage());
        }
    }

    /**
     * The latest lineage row per derivative (or per issued copy kind when no
     * derivative object), each with out_of_date set against the current version.
     */
    public static function forMaster(int $masterDoId): Collection
    {
        if (! self::available()) {
            return collect();
        }
        $current = \AhgCore\Services\MediaCheckoutService::currentVersion($masterDoId);
        $rows = DB::table(self::TABLE.' as l')->leftJoin('user as u', 'u.id', '=', 'l.generated_by')
            ->where('l.master_do_id', $masterDoId)->orderByDesc('l.id')
            ->get(['l.*', 'u.username']);

        $seen = [];

        return $rows->filter(function ($r) use (&$seen) {
            if ($r->derivative_do_id === null) {
                return true; // issued copies are each their own entry
            }
            $key = 'd'.$r->derivative_do_id;
            if (isset($seen[$key])) {
                return false;
            }

            return $seen[$key] = true;
        })->map(function ($r) use ($current) {
            $r->out_of_date = (string) $r->source_version !== $current;

            return $r;
        })->values();
    }

    private static function kindForUsage(int $usageId): string
    {
        return match ($usageId) {
            \AhgCore\Constants\TermId::DO_USAGE_THUMBNAIL => 'thumbnail',
            \AhgCore\Constants\TermId::DO_USAGE_REFERENCE => 'reference',
            default => 'derivative',
        };
    }
}
