<?php

/**
 * XrController - immersive headset mode (heratio#1860).
 *
 *   GET /3d/xr/{do}           WebXR page for a 3D model or Gaussian splat, life-size
 *                             when its dimensions are recorded
 *   GET /3d/xr/{do}/lod.glb   the lighter headset copy made by ahg:3d-xr-lod
 *
 * Both answer only when the visitor may open the file on the record page.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Controllers;

use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Services\ViewerTargetResolver;
use Ahg3dModel\Services\XrLodService;
use Illuminate\Routing\Controller;

class XrController extends Controller
{
    public function __construct(
        private PresentationSettings $settings,
        private ViewerTargetResolver $targets,
        private XrLodService $lod,
    ) {}

    public function show(int $do)
    {
        if (! $this->settings->bool('xr_enabled')) {
            abort(404);
        }
        $t = $this->targets->forDigitalObject($do);
        if (! $t) {
            abort(404);
        }
        $useLod = $t['kind'] === 'mesh' && $this->lod->prefersLod($do, $t['model']);

        return view('ahg-3d-model::presentation.xr', [
            't' => $t,
            'config' => [
                'kind' => $t['kind'],
                'ext' => $t['ext'],
                'url' => $useLod ? route('ahg.3d.xr.lod', $do) : $t['url'],
                'lod' => $useLod,
                'title' => $t['title'],
                'dimensions' => $t['dimensions'],
                'enlarge' => $this->settings->float('xr_enlarge_factor'),
                'hotspots' => $t['hotspots'],
                'bounds' => $this->targets->bounds($t),
                'draco' => asset('vendor/three/0.169.0/draco').'/',
                'loadFailed' => __('This object could not be loaded.'),
            ],
        ]);
    }

    public function lod(int $do)
    {
        if (! $this->targets->forDigitalObject($do) || ! $this->lod->exists($do)) {
            abort(404);
        }

        return response()->file($this->lod->path($do), [
            'Content-Type' => 'model/gltf-binary',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
