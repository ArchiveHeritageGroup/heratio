<?php

/**
 * IiifValidationService - checks that a record's IIIF manifest is complete
 * and its image files and image server are there, and keeps the latest
 * result per record and check in iiif_validation_result (heratio#1810).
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

namespace AhgIiifCollection\Services;

use AhgCore\Services\DigitalObjectService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class IiifValidationService
{
    public const TABLE = 'iiif_validation_result';

    /** check => level. A failed "required" check fails the record; a failed "recommended" or "health" check is a warning. */
    public const CHECKS = [
        'derivatives_exist' => 'required',
        'label_present' => 'required',
        'has_canvases' => 'required',
        'thumbnail_present' => 'recommended',
        'rights_present' => 'recommended',
        'required_statement' => 'recommended',
        'image_service' => 'health',
    ];

    public function __construct(private IiifCollectionService $manifests) {}

    /**
     * Runs every check for one record and stores the results, replacing the
     * record's previous results.
     *
     * @return array{status: string, checks: array<string, array{status: string, details: string}>}
     */
    public function validate(int $objectId, ?int $userId = null): array
    {
        $slug = (string) DB::table('slug')->where('object_id', $objectId)->value('slug');
        $checks = ['derivatives_exist' => $this->files($objectId)];

        $manifest = $slug !== '' ? $this->manifests->generateObjectManifest($slug, 3) : null;
        if ($manifest === null) {
            $why = __('No manifest could be built: the record has no image files, or is not published.');
            foreach (['label_present', 'has_canvases', 'thumbnail_present', 'rights_present', 'required_statement', 'image_service'] as $c) {
                $checks[$c] = $this->result($c, false, $why);
            }
        } else {
            $label = trim(implode(' ', array_merge(...array_values((array) ($manifest['label'] ?? [])) ?: [[]])));
            $canvases = array_filter((array) ($manifest['items'] ?? []), fn ($c) => ! empty($c['items'][0]['items'][0]['body']));
            $first = reset($canvases) ?: [];
            $checks['label_present'] = $this->result('label_present', $label !== '' && $label !== 'Untitled', $label !== '' ? $label : __('The manifest has no label.'));
            $checks['has_canvases'] = $this->result('has_canvases', count($canvases) > 0, trans_choice(':count canvas with an image|:count canvases with an image', count($canvases)));
            $checks['thumbnail_present'] = $this->result('thumbnail_present', ! empty($manifest['thumbnail']) || ! empty($first['thumbnail']), __('A thumbnail can be shown for the first canvas.'), __('No thumbnail on the manifest or its first canvas.'));
            $checks['rights_present'] = $this->result('rights_present', ! empty($manifest['rights']), (string) ($manifest['rights'] ?? ''), __('No rights statement: add one to the record\'s rights.'));
            $checks['required_statement'] = $this->result('required_statement', ! empty($manifest['requiredStatement']), __('Attribution is shown with the images.'), __('No attribution (required statement) on the manifest.'));
            $checks['image_service'] = $this->imageService($first);
        }

        $status = 'passed';
        foreach ($checks as $c => $r) {
            if ($r['status'] === 'failed') {
                $status = 'failed';
            } elseif ($r['status'] === 'warning' && $status === 'passed') {
                $status = 'warning';
            }
        }

        // ponytail: keeps only the latest run per record; add a run id column if history over time is ever wanted.
        DB::transaction(function () use ($objectId, $checks, $userId) {
            DB::table(self::TABLE)->where('object_id', $objectId)->delete();
            $now = now();
            foreach ($checks as $c => $r) {
                DB::table(self::TABLE)->insert([
                    'object_id' => $objectId, 'validation_type' => $c, 'status' => $r['status'],
                    'details' => mb_substr($r['details'], 0, 2000), 'validated_at' => $now, 'validated_by' => $userId,
                ]);
            }
        });

        return ['status' => $status, 'checks' => $checks];
    }

    /**
     * Validates records with image files that have never been checked, oldest
     * first.
     *
     * @return array{checked: int, passed: int, warning: int, failed: int}
     */
    public function validateUnchecked(int $limit, ?int $userId = null): array
    {
        $out = ['checked' => 0, 'passed' => 0, 'warning' => 0, 'failed' => 0];
        $ids = DB::table('digital_object as d')
            ->whereNull('d.parent_id')->whereNotNull('d.object_id')->where('d.object_id', '>', 1)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from(self::TABLE.' as v')->whereColumn('v.object_id', 'd.object_id'))
            ->orderBy('d.object_id')->distinct()->limit($limit)->pluck('d.object_id');
        foreach ($ids as $id) {
            $r = $this->validate((int) $id, $userId);
            $out['checked']++;
            $out[$r['status']]++;
        }

        return $out;
    }

    /**
     * Dashboard figures from the stored results: records by overall status,
     * failures and warnings by check, and the most recent problems.
     */
    public function summary(int $recent = 50): array
    {
        $perRecord = DB::table(self::TABLE)
            ->selectRaw("object_id, MAX(status = 'failed') f, MAX(status = 'warning') w, MAX(validated_at) at")
            ->groupBy('object_id');
        $records = DB::query()->fromSub($perRecord, 'r')
            ->selectRaw('COUNT(*) total, SUM(f) failed, SUM(f = 0 AND w = 1) warning, SUM(f = 0 AND w = 0) passed, MAX(at) last_run')
            ->first();
        $byCheck = DB::table(self::TABLE)->whereIn('status', ['failed', 'warning'])
            ->selectRaw('validation_type, status, COUNT(*) n')->groupBy('validation_type', 'status')->get()
            ->groupBy('validation_type')->map(fn ($rows) => $rows->pluck('n', 'status')->all())->all();
        $culture = app()->getLocale();
        $problems = DB::table(self::TABLE.' as v')
            ->leftJoin('slug as s', 's.object_id', '=', 'v.object_id')
            ->leftJoin('information_object as io', 'io.id', '=', 'v.object_id')
            ->tap(fn ($q) => \AhgCore\Support\I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->whereIn('v.status', ['failed', 'warning'])
            ->orderByRaw("v.status = 'failed' DESC")->orderByDesc('v.validated_at')->orderBy('v.id')
            ->limit($recent)
            ->get(['v.object_id', 'v.validation_type', 'v.status', 'v.details', 'v.validated_at', 's.slug', 'io.identifier', \AhgCore\Support\I18nFallback::col('information_object_i18n', 'title', 'title')]);
        $unchecked = DB::table('digital_object as d')
            ->whereNull('d.parent_id')->whereNotNull('d.object_id')->where('d.object_id', '>', 1)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from(self::TABLE.' as v')->whereColumn('v.object_id', 'd.object_id'))
            ->distinct()->count('d.object_id');

        return ['records' => $records, 'byCheck' => $byCheck, 'problems' => $problems, 'unchecked' => $unchecked];
    }

    /** The stored results for one record, in check order. */
    public function resultsFor(int $objectId): array
    {
        $rows = DB::table(self::TABLE)->where('object_id', $objectId)->get()->keyBy('validation_type');

        return array_filter(array_map(fn ($c) => $rows[$c] ?? null, array_combine(array_keys(self::CHECKS), array_keys(self::CHECKS))));
    }

    private function files(int $objectId): array
    {
        $masters = DB::table('digital_object')->where('object_id', $objectId)->whereNull('parent_id')->get();
        if ($masters->isEmpty()) {
            return $this->result('derivatives_exist', false, __('The record has no digital object.'));
        }
        $missing = [];
        foreach ($masters as $m) {
            $path = DigitalObjectService::resolveDiskPath($m);
            if ($path === null || ! is_file($path)) {
                $missing[] = (string) $m->name;
            }
        }

        return $missing === []
            ? $this->result('derivatives_exist', true, trans_choice(':count file found on disk|:count files found on disk', $masters->count()))
            : $this->result('derivatives_exist', false, __('Missing on disk: :files', ['files' => implode(', ', array_slice($missing, 0, 10))]));
    }

    private function imageService(array $canvas): array
    {
        $body = $canvas['items'][0]['items'][0]['body'] ?? [];
        $service = $body['service'][0] ?? $body['service'] ?? null;
        $id = is_array($service) ? (string) ($service['id'] ?? $service['@id'] ?? '') : '';
        if ($id === '') {
            return $this->result('image_service', false, __('The first canvas has no image service, so deep zoom is not available.'));
        }
        try {
            $ok = Http::timeout(10)->connectTimeout(3)->get(rtrim($id, '/').'/info.json')->successful();
        } catch (\Throwable) {
            $ok = false;
        }

        return $this->result('image_service', $ok, __('The image server answered for the first image.'), __('The image server did not answer for :url', ['url' => $id]));
    }

    /** @return array{status: string, details: string} */
    private function result(string $check, bool $ok, string $detail, ?string $failDetail = null): array
    {
        return [
            'status' => $ok ? 'passed' : (self::CHECKS[$check] === 'required' ? 'failed' : 'warning'),
            'details' => $ok ? $detail : ($failDetail ?? $detail),
        ];
    }
}
