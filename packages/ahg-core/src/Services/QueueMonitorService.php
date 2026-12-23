<?php

/**
 * QueueMonitorService - read-only views of Laravel's database queue
 * (jobs, failed_jobs, job_batches), shared by the job queue screens
 * (heratio#1812, #1813) and the IIIF media queue (heratio#1811).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgCore\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QueueMonitorService
{
    /** Queue jobs that build media derivatives. */
    public const MEDIA_JOBS = [
        \AhgCore\Jobs\GenerateMediaDerivativesJob::class,
        \AhgCore\Jobs\RegenerateMediaJob::class,
    ];

    /**
     * Waiting and running jobs, newest first. A job is running once a worker
     * has reserved it.
     *
     * @param  string[]|null  $classes  only these job classes
     */
    public static function waiting(?array $classes = null, int $limit = 200): array
    {
        if (! Schema::hasTable('jobs')) {
            return [];
        }
        $q = DB::table('jobs')->orderByDesc('id')->limit($limit);
        self::onlyClasses($q, $classes);

        return $q->get()->map(function ($r) {
            $p = json_decode((string) $r->payload, true) ?: [];

            return (object) [
                'id' => (int) $r->id,
                'queue' => $r->queue,
                'job' => self::shortName($p['displayName'] ?? ''),
                'class' => $p['displayName'] ?? '',
                'subject' => self::subject($p),
                'attempts' => (int) $r->attempts,
                'state' => $r->reserved_at ? 'running' : 'waiting',
                'queued_at' => self::time($r->created_at),
                'available_at' => self::time($r->available_at),
                'started_at' => $r->reserved_at ? self::time($r->reserved_at) : null,
            ];
        })->all();
    }

    /**
     * Failed jobs, most recent first, with the first line of the error.
     *
     * @param  string[]|null  $classes  only these job classes
     */
    public static function failed(?array $classes = null, int $limit = 200): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [];
        }
        $q = DB::table('failed_jobs')->orderByDesc('failed_at')->orderByDesc('id')->limit($limit);
        self::onlyClasses($q, $classes);

        return $q->get()->map(function ($r) {
            $p = json_decode((string) $r->payload, true) ?: [];

            return (object) [
                'id' => (int) $r->id,
                'uuid' => $r->uuid,
                'queue' => $r->queue,
                'job' => self::shortName($p['displayName'] ?? ''),
                'class' => $p['displayName'] ?? '',
                'subject' => self::subject($p),
                'error' => mb_strimwidth(trim(strtok((string) $r->exception, "\n") ?: ''), 0, 300, '...'),
                'failed_at' => (string) $r->failed_at,
            ];
        })->all();
    }

    /** @return array{waiting:int, running:int, failed:int} */
    public static function counts(?array $classes = null): array
    {
        $out = ['waiting' => 0, 'running' => 0, 'failed' => 0];
        if (Schema::hasTable('jobs')) {
            $q = DB::table('jobs');
            self::onlyClasses($q, $classes);
            $row = $q->selectRaw('SUM(reserved_at IS NULL) w, SUM(reserved_at IS NOT NULL) r')->first();
            $out['waiting'] = (int) ($row->w ?? 0);
            $out['running'] = (int) ($row->r ?? 0);
        }
        if (Schema::hasTable('failed_jobs')) {
            $q = DB::table('failed_jobs');
            self::onlyClasses($q, $classes);
            $out['failed'] = $q->count();
        }

        return $out;
    }

    /** Job batches with progress, newest first. */
    public static function batches(int $limit = 200): array
    {
        if (! Schema::hasTable('job_batches')) {
            return [];
        }

        return DB::table('job_batches')->orderByDesc('created_at')->limit($limit)->get()->map(function ($b) {
            $total = (int) $b->total_jobs;
            $done = max(0, $total - (int) $b->pending_jobs);

            return (object) [
                'id' => $b->id,
                'name' => $b->name,
                'total' => $total,
                'done' => $done,
                'pending' => (int) $b->pending_jobs,
                'failed' => (int) $b->failed_jobs,
                'percent' => $total > 0 ? (int) floor($done * 100 / $total) : 0,
                'state' => $b->cancelled_at ? 'cancelled' : ($b->finished_at ? 'finished' : 'running'),
                'created_at' => self::time($b->created_at),
                'finished_at' => $b->finished_at ? self::time($b->finished_at) : null,
            ];
        })->all();
    }

    /** Puts a failed job back on its queue. */
    public static function retry(string $uuid): bool
    {
        if (! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            return false;
        }

        return Artisan::call('queue:retry', ['id' => [$uuid]]) === 0;
    }

    /** Removes a failed job without running it again. */
    public static function forget(string $uuid): bool
    {
        return DB::table('failed_jobs')->where('uuid', $uuid)->delete() > 0;
    }

    private static function onlyClasses($q, ?array $classes): void
    {
        if ($classes === null) {
            return;
        }
        $q->where(function ($w) use ($classes) {
            foreach ($classes as $c) {
                // The payload is JSON; displayName holds the class with escaped backslashes.
                $w->orWhere('payload', 'like', '%"displayName":"'.str_replace('\\', '\\\\\\\\', $c).'"%');
            }
            if ($classes === []) {
                $w->whereRaw('1 = 0');
            }
        });
    }

    private static function shortName(string $class): string
    {
        return $class === '' ? '' : class_basename($class);
    }

    /** The record a job works on, when its payload says (digital object or object id). */
    private static function subject(array $payload): ?string
    {
        $cmd = (string) ($payload['data']['command'] ?? '');
        foreach (['masterId', 'digitalObjectId', 'objectId', 'informationObjectId'] as $prop) {
            if (preg_match('/s:\d+:"'.$prop.'";i:(\d+);/', $cmd, $m)) {
                return $prop.' '.$m[1];
            }
        }

        return null;
    }

    private static function time($unix): string
    {
        return is_numeric($unix) ? date('Y-m-d H:i:s', (int) $unix) : (string) $unix;
    }
}
