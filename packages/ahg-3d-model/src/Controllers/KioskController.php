<?php

/**
 * KioskController - 3D kiosk window mode (heratio#1858).
 *
 * Admin (admin middleware): set up kiosks - calibration, attract loop, playlist.
 * Public, read-only: GET /3d/kiosk/{slug} plays a kiosk; GET /3d/window/{do} shows
 * one record's model or splat in window mode with the default calibration.
 * Head tracking runs only in the visitor's browser and only after they turn it on.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Controllers;

use Ahg3dModel\Services\KioskService;
use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Services\ViewerTargetResolver;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class KioskController extends Controller
{
    public function __construct(
        private KioskService $kiosks,
        private PresentationSettings $settings,
        private ViewerTargetResolver $targets,
    ) {}

    public function index()
    {
        return view('ahg-3d-model::kiosk.index', [
            'kiosks' => $this->kiosks->all(),
            'kiosk' => $this->kiosks->blank(),
            'attractModes' => $this->settings->options('model_3d_kiosk_attract'),
        ]);
    }

    public function store(Request $request)
    {
        $id = $this->kiosks->save($request->validate($this->kiosks->rules()));

        return redirect()->route('admin.3d-models.kiosks.edit', $id)->with('success', __('Kiosk created. Now add objects to its playlist.'));
    }

    public function edit(int $id)
    {
        $kiosk = $this->kiosks->find($id) ?? abort(404);

        return view('ahg-3d-model::kiosk.edit', [
            'kiosk' => $kiosk,
            'items' => $this->kiosks->items($id),
            'candidates' => $this->kiosks->candidates(),
            'attractModes' => $this->settings->options('model_3d_kiosk_attract'),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->kiosks->find($id) ?? abort(404);
        $this->kiosks->save($request->validate($this->kiosks->rules($id)), $id);

        return redirect()->route('admin.3d-models.kiosks.edit', $id)->with('success', __('Kiosk saved.'));
    }

    public function destroy(int $id)
    {
        $this->kiosks->find($id) ?? abort(404);
        $this->kiosks->delete($id);

        return redirect()->route('admin.3d-models.kiosks')->with('success', __('Kiosk deleted.'));
    }

    public function addItem(Request $request, int $id)
    {
        $this->kiosks->find($id) ?? abort(404);
        $data = $request->validate($this->kiosks->itemRules($id));
        $this->kiosks->addItem($id, (int) $data['digital_object_id']);

        return redirect()->route('admin.3d-models.kiosks.edit', $id)->with('success', __('Added to the playlist.'));
    }

    public function removeItem(int $id, int $item)
    {
        $this->kiosks->find($id) ?? abort(404);
        $this->kiosks->removeItem($id, $item);

        return redirect()->route('admin.3d-models.kiosks.edit', $id)->with('success', __('Removed from the playlist.'));
    }

    public function moveItem(Request $request, int $id, int $item)
    {
        $this->kiosks->find($id) ?? abort(404);
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        $this->kiosks->moveItem($id, $item, $data['direction']);

        return redirect()->route('admin.3d-models.kiosks.edit', $id);
    }

    public function show(string $slug)
    {
        $kiosk = $this->kiosks->findActiveBySlug($slug) ?? abort(404);

        return view('ahg-3d-model::kiosk.player', [
            'title' => $kiosk->name,
            'calibration' => $this->kiosks->calibration($kiosk),
            'items' => $this->kiosks->playlist((int) $kiosk->id),
            'backUrl' => null,
        ]);
    }

    public function window(int $do)
    {
        if (! $this->settings->bool('kiosk_window_enabled')) {
            abort(404);
        }
        $t = $this->targets->forDigitalObject($do) ?? abort(404);

        return view('ahg-3d-model::kiosk.player', [
            'title' => $t['title'],
            'calibration' => $this->kiosks->defaultCalibration(),
            'items' => [KioskService::browserItem($t)],
            'backUrl' => $t['slug'] ? url('/'.$t['slug']) : null,
        ]);
    }
}
