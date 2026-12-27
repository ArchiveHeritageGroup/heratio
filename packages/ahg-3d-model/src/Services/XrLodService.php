<?php

/**
 * XrLodService - lighter copies of large models for the headset (heratio#1860).
 *
 * A headset has to draw every frame twice at 72-90 Hz; a photogrammetry mesh
 * with millions of vertices drops frames and makes people feel ill. This makes
 * a simplified, Draco-compressed copy with the glTF-Transform tools already
 * installed for ModelCompressionService (weld, simplify, draco) and keeps it in
 * Heratio's own storage under 3d-xr-lod/<digital object id>.glb - never beside
 * the master, which stays untouched. The headset view uses the copy when the
 * model is above the vertex threshold in the 3D settings.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class XrLodService
{
    public function __construct(private PresentationSettings $settings) {}

    public function directory(): string
    {
        return rtrim((string) config('heratio.storage_path'), '/').'/3d-xr-lod';
    }

    public function path(int $doId): string
    {
        return $this->directory().'/'.$doId.'.glb';
    }

    public function exists(int $doId): bool
    {
        return is_file($this->path($doId)) && filesize($this->path($doId)) > 64;
    }

    public function toolsAvailable(): bool
    {
        return is_executable($this->bin());
    }

    /** Should the headset get the lighter copy for this model? */
    public function prefersLod(int $doId, ?object $model): bool
    {
        if (! $this->exists($doId)) {
            return false;
        }
        $vertices = (int) ($model->vertex_count ?? 0);

        // Unknown vertex count: the copy exists because someone made it, so use it.
        return $vertices === 0 || $vertices > (int) $this->settings->get('xr_lod_vertex_threshold');
    }

    /**
     * Build the copy from a master GLB/glTF. Returns the written path or null.
     * Writes to a temporary file first, so a failed run never leaves a broken copy.
     */
    public function generate(int $doId, string $sourceAbs, ?float $ratio = null): ?string
    {
        if (! is_file($sourceAbs) || ! $this->toolsAvailable()) {
            return null;
        }
        $ratio = $ratio ?? $this->settings->float('xr_lod_ratio');
        $ratio = max(0.02, min(0.9, $ratio));
        $dir = $this->directory();
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return null;
        }
        $tmp = sys_get_temp_dir().'/ahg-xr-lod-'.bin2hex(random_bytes(5));
        @mkdir($tmp, 0775, true);
        try {
            $steps = [
                ['weld', $sourceAbs, $tmp.'/a.glb'],
                ['simplify', $tmp.'/a.glb', $tmp.'/b.glb', '--ratio', (string) $ratio, '--error', '0.001'],
                ['draco', $tmp.'/b.glb', $tmp.'/c.glb'],
            ];
            foreach ($steps as $args) {
                $r = Process::timeout(900)->run(array_merge([$this->bin()], $args));
                if (! $r->successful()) {
                    Log::warning('XrLod: '.$args[0].' failed', ['do' => $doId, 'err' => mb_substr($r->errorOutput(), 0, 500)]);

                    return null;
                }
            }
            if (! is_file($tmp.'/c.glb') || filesize($tmp.'/c.glb') < 64 || ! @rename($tmp.'/c.glb', $this->path($doId))) {
                return null;
            }

            return $this->path($doId);
        } finally {
            foreach (glob($tmp.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tmp);
        }
    }

    private function bin(): string
    {
        return rtrim((string) config('heratio.model_tools_bin', '/opt/ahg-model-tools/node_modules/.bin'), '/').'/gltf-transform';
    }
}
