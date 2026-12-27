<?php

/**
 * ViewerTargetResolver - what the presentation viewers show (heratio#1856, #1858, #1860).
 *
 * The record-page 3D viewer, the public embed, the phone AR page, the kiosk
 * window and the headset view all start from one digital object: a GLB/glTF
 * mesh or a Gaussian splat (.splat, .ksplat or a 3DGS .ply). This turns that
 * id into everything a viewer needs - file URL, kind, title, alternative text,
 * the object_3d_model row (AR settings, hotspots, recorded dimensions) - and
 * refuses anything the visitor could not open as a file on the record page.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Services;

use AhgCore\Services\DigitalObjectAccess;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\GaussianSplatService;
use AhgCore\Support\ArModes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ViewerTargetResolver
{
    public const MESH_EXTS = ['glb', 'gltf'];

    public const SPLAT_EXTS = ['splat', 'ksplat', 'ply'];

    public function __construct(private TrueScale $trueScale) {}

    /** The record's first master file that one of the presentation viewers can show. */
    public function masterForObject(int $ioId): ?object
    {
        try {
            $rows = DB::table('digital_object')->where('object_id', $ioId)->whereNull('parent_id')
                ->orderBy('id')->limit(20)->get();
        } catch (\Throwable) {
            return null;
        }
        foreach ($rows as $do) {
            if ($this->kind($do) !== null) {
                return $do;
            }
        }

        return null;
    }

    /** 'mesh', 'splat' or null when no presentation viewer can show the file. */
    public function kind(object $do): ?string
    {
        $ext = strtolower(pathinfo((string) ($do->name ?? ''), PATHINFO_EXTENSION));
        if (in_array($ext, self::MESH_EXTS, true)) {
            return 'mesh';
        }
        if (in_array($ext, ['splat', 'ksplat'], true)) {
            return 'splat';
        }
        if ($ext === 'ply') {
            try {
                return app(GaussianSplatService::class)->isGaussianPly($do) ? 'splat' : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Everything a viewer needs for one digital object, or null when it does not
     * exist, is not a 3D file these viewers handle, or the visitor may not open it.
     */
    public function forDigitalObject(int $doId): ?array
    {
        $do = DB::table('digital_object')->where('id', $doId)->first();
        if (! $do || ! DigitalObjectAccess::allows($doId)) {
            return null;
        }
        $kind = $this->kind($do);
        if ($kind === null) {
            return null;
        }
        $ioId = (int) ($do->object_id ?? 0);
        $model = $ioId ? $this->modelRow($ioId) : null;
        $ext = strtolower(pathinfo((string) $do->name, PATHINFO_EXTENSION));
        $title = $this->title($ioId) ?: (string) $do->name;
        $usdz = $kind === 'mesh' ? ArModes::usdzUrl($ioId ?: null) : null;

        return [
            'do' => $do,
            'id' => (int) $do->id,
            'kind' => $kind,
            'ext' => $ext,
            'url' => $kind === 'mesh' ? DigitalObjectService::getUrl($do) : $this->splatUrl($do),
            'ioId' => $ioId,
            'slug' => $ioId ? DB::table('slug')->where('object_id', $ioId)->value('slug') : null,
            'title' => $title,
            'alt' => trim((string) ($model->alt_text ?? '')) ?: $title,
            'model' => $model,
            'hotspots' => $model ? $this->hotspots((int) $model->id) : [],
            'arEnabled' => $kind === 'mesh' && ($model === null || ! empty($model->ar_enabled)),
            'arScale' => in_array($model->ar_scale ?? '', ['auto', 'fixed'], true) ? $model->ar_scale : 'auto',
            'arPlacement' => in_array($model->ar_placement ?? '', ['floor', 'wall'], true) ? $model->ar_placement : 'floor',
            'usdz' => $usdz,
            'arModes' => ArModes::modes($usdz),
            'dimensions' => $this->trueScale->metres($model, $ioId),
        ];
    }

    /** Scene bounds of a splat (centre + radius), read from the file; null for meshes. */
    public function bounds(array $t): ?array
    {
        if ($t['kind'] !== 'splat') {
            return null;
        }
        try {
            $gs = app(GaussianSplatService::class);

            return $gs->computeBounds($gs->digitalObjectFsPath($t['do']), $t['ext']);
        } catch (\Throwable) {
            return null;
        }
    }

    private function splatUrl(object $do): string
    {
        try {
            return app(GaussianSplatService::class)->digitalObjectServedUrl($do) ?? url('/splat/do/'.$do->id.'/raw');
        } catch (\Throwable) {
            return url('/splat/do/'.$do->id.'/raw');
        }
    }

    private function modelRow(int $ioId): ?object
    {
        try {
            if (! Schema::hasTable('object_3d_model')) {
                return null;
            }

            return DB::table('object_3d_model as m')
                ->leftJoin('object_3d_model_i18n as i', function ($j) {
                    $j->on('i.model_id', '=', 'm.id')->where('i.culture', '=', 'en');
                })
                ->where('m.object_id', $ioId)
                ->orderByDesc('m.is_primary')->orderBy('m.id')
                ->select('m.*', 'i.alt_text', 'i.title as model_title')
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function title(int $ioId): string
    {
        if (! $ioId) {
            return '';
        }
        $culture = app()->getLocale();
        $row = DB::table('information_object_i18n')->where('id', $ioId)
            ->whereIn('culture', array_unique([$culture, 'en']))
            ->orderByRaw('culture = ? desc', [$culture])->value('title');

        return trim((string) $row);
    }

    /** Visible hotspots with their annotation text, in display order. */
    public function hotspots(int $modelId): array
    {
        try {
            return DB::table('object_3d_hotspot as h')
                ->leftJoin('object_3d_hotspot_i18n as i', function ($j) {
                    $j->on('i.hotspot_id', '=', 'h.id')->where('i.culture', '=', 'en');
                })
                ->where('h.model_id', $modelId)->where('h.is_visible', 1)
                ->orderBy('h.display_order')
                ->get(['h.id', 'h.position_x', 'h.position_y', 'h.position_z', 'h.color', 'i.title', 'i.description'])
                ->map(fn ($h) => [
                    'id' => (int) $h->id,
                    'position' => [(float) $h->position_x, (float) $h->position_y, (float) $h->position_z],
                    'color' => preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $h->color) ? $h->color : '#1a73e8',
                    'title' => (string) ($h->title ?? ''),
                    'description' => (string) ($h->description ?? ''),
                ])->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
