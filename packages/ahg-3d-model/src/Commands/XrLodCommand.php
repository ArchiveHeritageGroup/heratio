<?php

/**
 * ahg:3d-xr-lod - build lighter headset copies of large 3D models (heratio#1860).
 *
 *   php artisan ahg:3d-xr-lod --do=1464          one digital object
 *   php artisan ahg:3d-xr-lod --all              every GLB/glTF master above the
 *                                                vertex threshold in the 3D settings
 *   --ratio=0.25  simplification target (default from settings)   --force  rebuild
 *
 * Reads masters, writes only to <storage_path>/3d-xr-lod/. Never touches uploads.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Commands;

use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Services\XrLodService;
use AhgCore\Services\GaussianSplatService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class XrLodCommand extends Command
{
    protected $signature = 'ahg:3d-xr-lod {--do=* : Digital object id(s)} {--all : Every large GLB/glTF master} {--ratio= : Simplification ratio 0.02-0.9} {--force : Rebuild existing copies}';

    protected $description = 'Build simplified headset (WebXR) copies of large 3D models';

    public function handle(XrLodService $lod, PresentationSettings $settings, GaussianSplatService $files): int
    {
        if (! $lod->toolsAvailable()) {
            $this->error('glTF-Transform is not installed (see docs/model-optimisation-setup.md).');

            return self::FAILURE;
        }
        $ids = array_map('intval', (array) $this->option('do'));
        if ($this->option('all')) {
            $threshold = (int) $settings->get('xr_lod_vertex_threshold');
            $ids = array_merge($ids, DB::table('object_3d_model as m')
                ->join('digital_object as d', 'd.object_id', '=', 'm.object_id')
                ->whereNull('d.parent_id')->where('m.vertex_count', '>', $threshold)
                ->where(fn ($q) => $q->where('d.name', 'like', '%.glb')->orWhere('d.name', 'like', '%.gltf'))
                ->pluck('d.id')->map(fn ($v) => (int) $v)->all());
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (! $ids) {
            $this->info('Nothing to do: give --do=<id> or --all.');

            return self::SUCCESS;
        }
        $ratio = $this->option('ratio') !== null ? (float) $this->option('ratio') : null;
        $made = 0;
        foreach ($ids as $id) {
            $do = DB::table('digital_object')->where('id', $id)->first();
            if (! $do || ! preg_match('/\.(glb|gltf)$/i', (string) $do->name)) {
                $this->warn("#{$id}: not a GLB/glTF digital object, skipped.");

                continue;
            }
            if ($lod->exists($id) && ! $this->option('force')) {
                $this->line("#{$id}: copy exists (use --force to rebuild).");

                continue;
            }
            $out = $lod->generate($id, $files->digitalObjectFsPath($do), $ratio);
            $this->line($out ? "#{$id}: written {$out}" : "#{$id}: failed, see the log.");
            $made += $out ? 1 : 0;
        }
        $this->info("{$made} headset copies written.");

        return self::SUCCESS;
    }
}
