<?php

/**
 * HologramExportService - requests, access rules and storage for the hologram
 * exports of 3D models (heratio#1859).
 *
 * Who may export: a signed-in user who may open the 3D model itself (the same
 * record gates as a file download: publication, restrictions, community
 * protocols, repository and record rules), AND whom the record's ODRL policy
 * allows to "reproduce" - an export is a reproduction. Administrators bypass
 * ODRL, as everywhere else. Renders are queued; the web request only writes
 * the request row.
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

declare(strict_types=1);

namespace Ahg3dModel\Services\Hologram;

use Ahg3dModel\Jobs\HologramRenderJob;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\TermProtocolGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HologramExportService
{
    public const FPS = 24;

    public const TABLE = 'object_3d_hologram_export';

    private const DEFAULTS = [
        'hologram_export_enabled' => 1,
        'hologram_max_resolution' => 1080,
        'hologram_max_duration' => 60,
        'hologram_max_seconds_per_turn' => 20,
        'hologram_render_samples' => 24,
        'hologram_render_threads' => 4,
        'hologram_max_active_per_user' => 2,
    ];

    public function setting(string $key): int
    {
        $v = AhgSettingsService::get($key, self::DEFAULTS[$key] ?? 0);

        return is_numeric($v) ? (int) $v : (int) in_array(strtolower((string) $v), ['true', 'on', 'yes'], true);
    }

    public function enabled(): bool
    {
        return Schema::hasTable(self::TABLE) && $this->setting('hologram_export_enabled') === 1;
    }

    /**
     * Active dropdown values for a taxonomy: code => [label, metadata].
     *
     * @return array<string, array{label:string, meta:array}>
     */
    public function options(string $taxonomy): array
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return [];
        }

        return DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)
            ->orderBy('sort_order')->get(['code', 'label', 'metadata'])
            ->mapWithKeys(fn ($r) => [(string) $r->code => ['label' => (string) $r->label, 'meta' => json_decode((string) $r->metadata, true) ?: []]])
            ->all();
    }

    /** Resolutions not above the configured ceiling. */
    public function resolutions(): array
    {
        $max = $this->setting('hologram_max_resolution');

        return array_filter($this->options('hologram_resolution'), fn ($o) => (int) ($o['meta']['size'] ?? 0) > 0 && (int) $o['meta']['size'] <= $max);
    }

    public function model(int $modelId): ?object
    {
        return DB::table('object_3d_model')->where('id', $modelId)->first();
    }

    /**
     * May $user export this model? Returns [allowed, reason]. The reason is
     * shown to the user, so it names the rule, not the record's internals.
     *
     * @return array{0:bool, 1:string}
     */
    public function mayExport(object $model, ?object $user): array
    {
        if (! $user) {
            return [false, __('Sign in to export this model.')];
        }
        $ioId = (int) $model->object_id;
        $admin = AclService::isAdministrator($user);
        $staff = $admin || AclService::isEditor($user) || AclService::isContributor($user);

        if ($ioId > 1 && AclService::scopedDecision((int) $user->id, 'read', $ioId) === false) {
            return [false, __('You do not have access to this record.')];
        }
        if (! $staff) {
            if ((int) ($model->is_public ?? 1) !== 1) {
                return [false, __('This model is not public.')];
            }
            if (! app(DisclosureGate::class)->allows($ioId) || ! TermProtocolGate::allowsRecord($ioId)) {
                return [false, __('You do not have access to this record.')];
            }
            if (class_exists(\AhgPrivacy\Services\FileScreeningGate::class)
                && app(\AhgPrivacy\Services\FileScreeningGate::class)->withholds($ioId)) {
                return [false, __('You do not have access to this record.')];
            }
        }
        $master = class_exists(\Ahg3dModel\Services\Model3dRegistry::class)
            ? app(\Ahg3dModel\Services\Model3dRegistry::class)->findMasterDigitalObject($ioId) : null;
        if ($master && ! \AhgCore\Services\DigitalObjectAccess::allows((int) $master->id)) {
            return [false, __('You do not have access to this model file.')];
        }
        if (! $admin && ! $this->reproductionPermitted($ioId, (int) $user->id)) {
            return [false, __('The rights on this record do not allow reproduction, so it cannot be exported. Ask the repository for permission.')];
        }

        return [true, ''];
    }

    /** ODRL "reproduce" on the record (no policies = allowed, as everywhere). */
    public function reproductionPermitted(int $ioId, int $userId): bool
    {
        if (! class_exists(\AhgResearch\Services\OdrlService::class) || ! Schema::hasTable('research_rights_policy')) {
            return true;
        }
        $researcherId = Schema::hasTable('research_researcher')
            ? DB::table('research_researcher')->where('user_id', $userId)->value('id') : null;

        return app(\AhgResearch\Services\OdrlService::class)
            ->isPermitted('archival_description', $ioId, $researcherId !== null ? (int) $researcherId : null, 'reproduce');
    }

    /** Validation rules for an export request. */
    public function rules(): array
    {
        return [
            'export_type' => ['required', 'string', Rule::in(array_keys($this->options('hologram_export_type')))],
            'resolution' => ['required_unless:export_type,quilt_image', 'nullable', 'string', Rule::in(array_keys($this->resolutions()))],
            'duration' => ['required_unless:export_type,quilt_image', 'nullable', 'integer', 'min:4', 'max:'.$this->setting('hologram_max_duration')],
            'seconds_per_turn' => ['required_unless:export_type,quilt_image', 'nullable', 'integer', 'min:4', 'max:'.$this->setting('hologram_max_seconds_per_turn')],
            'lighting' => ['required', 'string', Rule::in(array_keys($this->options('hologram_lighting')))],
            'elevation' => ['nullable', 'integer', 'min:0', 'max:40'],
            'caption' => ['nullable', 'string', 'max:120'],
            'add_credit' => ['nullable', 'boolean'],
            'reflect' => ['nullable', 'boolean'],
            'quilt_preset' => ['required_if:export_type,quilt_image', 'nullable', 'string', Rule::in(array_keys($this->options('hologram_quilt_preset')))],
        ];
    }

    public function activeCount(int $userId): int
    {
        return DB::table(self::TABLE)->where('user_id', $userId)->whereIn('status', ['queued', 'rendering'])->count();
    }

    /**
     * Record the request and queue the render. Returns the export id.
     *
     * @param  array  $v  validated input
     */
    public function request(object $model, object $user, array $v): int
    {
        $type = (string) $v['export_type'];
        $credit = $this->creditLine($model);
        $caption = trim((string) ($v['caption'] ?? ''));
        if (! empty($v['add_credit']) && $credit !== '') {
            $caption = trim($caption.($caption !== '' ? ' - ' : '').$credit);
        }
        $options = [
            'lighting' => (string) $v['lighting'],
            'elevation' => (int) ($v['elevation'] ?? 10),
            'fps' => self::FPS,
        ];
        if ($type === 'quilt_image') {
            $options['quilt_preset'] = (string) $v['quilt_preset'];
        } else {
            $options += [
                'resolution' => (int) ($this->resolutions()[$v['resolution']]['meta']['size'] ?? 720),
                'duration' => (int) $v['duration'],
                'seconds_per_turn' => (int) $v['seconds_per_turn'],
                'caption' => mb_substr($caption, 0, 120),
                'reflect' => $type === 'pyramid' ? (bool) ($v['reflect'] ?? true) : false,
            ];
        }

        $id = (int) DB::table(self::TABLE)->insertGetId([
            'model_id' => (int) $model->id, 'object_id' => (int) $model->object_id, 'user_id' => (int) $user->id,
            'export_type' => $type, 'status' => 'queued', 'options_json' => json_encode($options),
            'credit_line' => mb_substr($credit, 0, 500), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Never render inside the web request: on a site whose default queue
        // connection is "sync", the job goes to the database queue instead.
        $connection = config('queue.default') === 'sync' ? 'database' : config('queue.default');
        HologramRenderJob::dispatch($id)->onConnection($connection);

        return $id;
    }

    /**
     * The credit line every export carries: the model's attribution, else its
     * licence holder and licence, else the record title and repository.
     */
    public function creditLine(object $model): string
    {
        $parts = [];
        if (! empty($model->attribution)) {
            $parts[] = (string) $model->attribution;
        } elseif (! empty($model->model_license_holder)) {
            $parts[] = '(c) '.$model->model_license_holder;
        }
        if (! empty($model->model_license)) {
            $label = DB::table('ahg_dropdown')->where('taxonomy', 'model_3d_licence')->where('code', $model->model_license)->value('label');
            $parts[] = (string) ($label ?: $model->model_license);
        }
        if (! $parts) {
            $io = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->whereColumn('i.culture', 'io.source_culture'))
                ->leftJoin('actor_i18n as r', fn ($j) => $j->on('r.id', '=', 'io.repository_id')->where('r.culture', 'en'))
                ->where('io.id', $model->object_id)->first(['i.title', 'r.authorized_form_of_name as repo']);
            $parts = array_filter([(string) ($io->title ?? ''), (string) ($io->repo ?? '')]);
        }

        return trim(implode(' - ', array_filter(array_map('trim', $parts))));
    }

    /** Heratio's own storage for exports - never the shared uploads folder. */
    public function outputDir(int $modelId, int $exportId): string
    {
        $base = rtrim((string) (config('heratio.storage_path') ?: storage_path('app')), '/');

        return $base.'/hologram-exports/'.$modelId.'/'.$exportId;
    }

    /** Absolute path of the model file on disk, or null. */
    public function modelPath(object $model): ?string
    {
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        $storage = rtrim((string) config('heratio.storage_path'), '/');
        $rel = ltrim((string) $model->file_path, '/');
        $relNoUploads = str_starts_with($rel, 'uploads/') ? substr($rel, 8) : $rel;
        $master = app(\Ahg3dModel\Services\Model3dRegistry::class)->findMasterDigitalObject((int) $model->object_id);
        $candidates = [
            $master ? \AhgCore\Services\DigitalObjectService::resolveDiskPath($master) : null,
            $uploads.'/'.$relNoUploads,
            $storage.'/'.$rel,
            $storage.'/uploads/'.$relNoUploads,
            $uploads.'/'.$model->object_id.'/'.$model->filename,
        ];
        foreach ($candidates as $c) {
            if ($c && is_file($c)) {
                return $c;
            }
        }

        return null;
    }

    /** Exports of a model the user may see: their own, or all for staff. */
    public function exportsFor(int $modelId, object $user): array
    {
        $q = DB::table(self::TABLE)->where('model_id', $modelId)->orderByDesc('id')->limit(50);
        if (! $this->isStaff($user)) {
            $q->where('user_id', (int) $user->id);
        }

        return $q->get()->all();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    /** Owner or staff may see, download or delete an export. */
    public function owns(object $export, object $user): bool
    {
        return (int) $export->user_id === (int) $user->id || $this->isStaff($user);
    }

    public function isStaff(object $user): bool
    {
        return AclService::isAdministrator($user) || AclService::isEditor($user);
    }

    public function delete(object $export): void
    {
        if ($export->output_path && is_file($export->output_path)) {
            @unlink($export->output_path);
        }
        $dir = $this->outputDir((int) $export->model_id, (int) $export->id);
        if (is_dir($dir)) {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
        DB::table(self::TABLE)->where('id', $export->id)->delete();
    }

    /** Quilt layout for a preset code, from the dropdown metadata. */
    public function quiltFor(string $preset): ?array
    {
        $m = $this->options('hologram_quilt_preset')[$preset]['meta'] ?? null;
        if (! $m || empty($m['cols']) || empty($m['rows'])) {
            return null;
        }

        return HologramLayout::quilt((int) $m['cols'], (int) $m['rows'], (int) ($m['width'] ?? 3360), (int) ($m['height'] ?? 3360),
            (float) ($m['aspect'] ?? 0.75), (float) ($m['view_cone'] ?? 40));
    }
}
