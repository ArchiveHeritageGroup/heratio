<?php

/**
 * HologramExportController - ask for, follow and download hologram exports of
 * a 3D model (heratio#1859). Every action runs the export rules in
 * HologramExportService::mayExport (record access + ODRL reproduce); the
 * render itself is queued.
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

namespace Ahg3dModel\Controllers;

use Ahg3dModel\Services\Hologram\HologramExportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HologramExportController extends Controller
{
    public function __construct(private HologramExportService $svc) {}

    public function index(Request $request, int $modelId)
    {
        $model = $this->allowedModel($request, $modelId);
        $slug = DB::table('slug')->where('object_id', $model->object_id)->value('slug');

        return view('ahg-3d-model::hologram.index', [
            'model' => $model,
            'slug' => $slug,
            'title' => (string) DB::table('information_object_i18n')->where('id', $model->object_id)->value('title'),
            'types' => $this->svc->options('hologram_export_type'),
            'statuses' => $this->svc->options('hologram_export_status'),
            'lighting' => $this->svc->options('hologram_lighting'),
            'resolutions' => $this->svc->resolutions(),
            'quiltPresets' => $this->svc->options('hologram_quilt_preset'),
            'maxDuration' => $this->svc->setting('hologram_max_duration'),
            'maxTurn' => $this->svc->setting('hologram_max_seconds_per_turn'),
            'credit' => $this->svc->creditLine($model),
            'exports' => $this->svc->exportsFor($modelId, $request->user()),
        ]);
    }

    public function store(Request $request, int $modelId)
    {
        $model = $this->allowedModel($request, $modelId);
        $v = $request->validate($this->svc->rules());
        $limit = $this->svc->setting('hologram_max_active_per_user');
        if ($this->svc->activeCount((int) $request->user()->id) >= $limit) {
            return back()->withInput()->withErrors(['export_type' => __('You already have :n exports waiting or rendering. Wait for one to finish.', ['n' => $limit])]);
        }
        $this->svc->request($model, $request->user(), $v);

        return redirect()->route('ahg.3d.hologram.index', $modelId)
            ->with('success', __('Export queued. It renders in the background; this page shows when it is ready.'));
    }

    public function status(Request $request, int $id)
    {
        $export = $this->ownedExport($request, $id);

        return response()->json([
            'id' => (int) $export->id,
            'status' => $export->status,
            'ready' => $export->status === 'done',
            'error' => $export->status === 'failed' ? (string) $export->error_message : null,
        ]);
    }

    public function download(Request $request, int $id)
    {
        $export = $this->ownedExport($request, $id);
        // Rights can change after the render: check them again on every download.
        $this->allowedModel($request, (int) $export->model_id);
        abort_unless($export->status === 'done' && $export->output_path && is_file($export->output_path), 404);

        return response()->download($export->output_path, basename($export->output_path), [
            'Content-Type' => $export->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $export = $this->ownedExport($request, $id);
        abort_if($export->status === 'rendering', 409, __('This export is rendering; delete it once it has finished.'));
        $this->svc->delete($export);

        return redirect()->route('ahg.3d.hologram.index', $export->model_id)->with('success', __('Export deleted.'));
    }

    private function allowedModel(Request $request, int $modelId): object
    {
        abort_unless($this->svc->enabled(), 404);
        $model = $this->svc->model($modelId);
        abort_unless($model, 404);
        [$ok, $reason] = $this->svc->mayExport($model, $request->user());
        abort_unless($ok, 403, $reason);

        return $model;
    }

    private function ownedExport(Request $request, int $id): object
    {
        abort_unless($this->svc->enabled(), 404);
        $export = $this->svc->find($id);
        abort_unless($export && $this->svc->owns($export, $request->user()), 404);

        return $export;
    }
}
