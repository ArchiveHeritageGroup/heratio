<?php

/**
 * PresentationController - floating presentation, scroll-in and View in your room (heratio#1856).
 *
 *   POST /admin/3d-models/presentation-settings   save one settings group (admin)
 *   GET  /3d/embed/{do}                           public embed of a record's 3D file,
 *                                                 with ?mode=float|scroll_in|standard
 *   GET  /3d/ar/{do}                              the page the desktop QR code opens on
 *                                                 a phone: straight into AR
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Controllers;

use Ahg3dModel\Services\PresentationSettings;
use Ahg3dModel\Services\ViewerTargetResolver;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class PresentationController extends Controller
{
    public function __construct(private PresentationSettings $settings, private ViewerTargetResolver $targets) {}

    public function saveSettings(Request $request)
    {
        $group = (string) $request->input('group');
        $request->validate(['group' => ['required', Rule::in(PresentationSettings::GROUPS)]]);
        $validated = $request->validate($this->settings->rules($group));
        $this->settings->save($group, $validated);

        return redirect()->to(route('admin.3d-models.settings').'#presentation-'.$group)
            ->with('success', __('3D presentation settings saved.'));
    }

    public function embed(Request $request, int $do)
    {
        $t = $this->targets->forDigitalObject($do);
        if (! $t || $t['kind'] !== 'mesh') {
            abort(404);
        }
        $request->validate(['mode' => ['nullable', 'string', Rule::in(array_keys($this->settings->options('model_3d_presentation_mode')))]]);
        $mode = $request->query('mode') ?: $this->settings->modeFor($t['model']);
        $m = $t['model'];
        $model = (object) [
            'id' => $m->id ?? null, 'object_id' => $t['ioId'], 'file_path' => null, 'poster_image' => null,
            'alt_text' => $t['alt'], 'model_title' => $t['title'],
            'ar_enabled' => $t['arEnabled'] ? 1 : 0, 'auto_rotate' => $m->auto_rotate ?? 1,
            'rotation_speed' => $m->rotation_speed ?? 30, 'camera_orbit' => $m->camera_orbit ?? '0deg 75deg 105%',
            'field_of_view' => $m->field_of_view ?? '30deg', 'exposure' => $m->exposure ?? 1,
            'shadow_intensity' => $m->shadow_intensity ?? 1, 'environment_image' => null,
            'background_color' => $m->background_color ?? '#f5f5f5',
        ];
        $hotspots = collect($t['hotspots'])->map(fn ($h) => (object) [
            'id' => $h['id'], 'position_x' => $h['position'][0], 'position_y' => $h['position'][1], 'position_z' => $h['position'][2],
            'normal_x' => 0, 'normal_y' => 1, 'normal_z' => 0, 'color' => $h['color'],
            'hotspot_title' => $h['title'], 'hotspot_description' => $h['description'], 'link_url' => null,
        ]);

        return view('ahg-3d-model::embed', [
            'model' => $model,
            'hotspots' => $hotspots,
            'srcUrl' => $t['url'],
            'usdzUrl' => $t['usdz'],
            'presentation' => $this->settings->motion($mode),
        ]);
    }

    public function arLanding(int $do)
    {
        $t = $this->targets->forDigitalObject($do);
        if (! $t || $t['kind'] !== 'mesh' || ! $t['arEnabled']) {
            abort(404);
        }

        return view('ahg-3d-model::presentation.ar-landing', ['t' => $t]);
    }
}
