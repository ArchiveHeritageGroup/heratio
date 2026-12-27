<?php

/**
 * HologramRenderJob - renders one queued hologram export (heratio#1859).
 *
 * CPU render (Blender Cycles) plus an ffmpeg encode, so it always runs on a
 * queue worker, never in the web request that asked for it. One attempt: a
 * failed render is marked failed with its reason and the user can ask again.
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

namespace Ahg3dModel\Jobs;

use Ahg3dModel\Services\Hologram\HologramExportService;
use Ahg3dModel\Services\Hologram\HologramRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class HologramRenderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** Under the database queue's retry_after (1900 s), so it never starts twice. */
    public int $timeout = 1800;

    public function __construct(public int $exportId) {}

    public function handle(HologramExportService $svc, HologramRenderer $renderer): void
    {
        $export = $svc->find($this->exportId);
        if (! $export || $export->status !== 'queued') {
            return;
        }
        DB::table(HologramExportService::TABLE)->where('id', $export->id)
            ->update(['status' => 'rendering', 'started_at' => now(), 'updated_at' => now()]);

        $dir = $svc->outputDir((int) $export->model_id, (int) $export->id);
        $work = $dir.'/work';
        try {
            $model = $svc->model((int) $export->model_id);
            $path = $model ? $svc->modelPath($model) : null;
            if (! $path) {
                throw new \RuntimeException(__('The 3D model file could not be found.'));
            }
            $options = json_decode((string) $export->options_json, true) ?: [];
            $quilt = null;
            if ($export->export_type === 'quilt_image') {
                $quilt = $svc->quiltFor((string) ($options['quilt_preset'] ?? ''));
                if (! $quilt) {
                    throw new \RuntimeException(__('This light-field display is not supported: its quilt layout is not set up.'));
                }
            }
            File::ensureDirectoryExists($dir);
            $title = (string) DB::table('information_object_i18n')->where('id', $export->object_id)->value('title');
            $result = $renderer->render([
                'type' => $export->export_type, 'model_path' => $path, 'work_dir' => $work,
                'output_base' => $dir.'/'.$this->baseName($title ?: 'model-'.$export->model_id, $export),
                'options' => $options, 'quilt' => $quilt, 'title' => $title, 'credit_line' => (string) $export->credit_line,
                'samples' => $svc->setting('hologram_render_samples'), 'threads' => $svc->setting('hologram_render_threads'),
                'timeout' => $this->timeout - 60,
            ]);
            DB::table(HologramExportService::TABLE)->where('id', $export->id)->update([
                'status' => 'done', 'output_path' => $result['path'], 'mime_type' => $result['mime'],
                'output_size' => $result['size'], 'properties_json' => json_encode($result['properties']),
                'finished_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[hologram] export '.$export->id.' failed: '.$e->getMessage());
            DB::table(HologramExportService::TABLE)->where('id', $export->id)->update([
                'status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 2000),
                'finished_at' => now(), 'updated_at' => now(),
            ]);
        } finally {
            if (is_dir($work)) {
                File::deleteDirectory($work);
            }
        }
    }

    private function baseName(string $title, object $export): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::ascii($title))), '-');

        return substr($slug ?: 'model', 0, 60).'-'.str_replace('_', '-', $export->export_type).'-'.$export->id;
    }
}
