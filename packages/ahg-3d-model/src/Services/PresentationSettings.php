<?php

/**
 * PresentationSettings - the 3D presentation settings (heratio#1856, #1858, #1860).
 *
 * One list of keys for floating presentation and scroll-in (#1856), the kiosk
 * window mode (#1858) and the immersive headset mode (#1860). Values live in the
 * existing viewer_3d_settings table (setting_key / setting_value) and are seeded
 * there by each issue's migration; the defaults below are only the seed values
 * and the fallback when a row is missing on an older install.
 *
 * Enumerated values (presentation mode, scroll behaviour) are Dropdown Manager
 * taxonomies, never hard-coded lists: their rule here is `dropdown:<taxonomy>`
 * and is resolved against ahg_dropdown when the form is validated.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PresentationSettings
{
    /** key => [seed value, validation rule, form group] */
    public const DEFINITIONS = [
        // heratio#1856 - floating presentation, scroll-in, View in your room by QR code
        'presentation_default_mode' => ['standard', 'dropdown:model_3d_presentation_mode', 'float'],
        'float_height_px' => ['24', 'integer|min:0|max:120', 'float'],
        'float_period_s' => ['6', 'numeric|min:2|max:30', 'float'],
        'float_rotation_dps' => ['12', 'numeric|min:0|max:90', 'float'],
        'float_shadow' => ['1', 'boolean', 'float'],
        'float_shadow_strength' => ['0.45', 'numeric|min:0|max:1', 'float'],
        'scroll_behaviour' => ['scale_forward', 'dropdown:model_3d_scroll_behaviour', 'float'],
        'scroll_start_scale' => ['0.6', 'numeric|min:0.2|max:1', 'float'],
        'ar_qr_enabled' => ['1', 'boolean', 'float'],
        // heratio#1858 - kiosk window mode (defaults for the single-object window view)
        'kiosk_window_enabled' => ['1', 'boolean', 'kiosk'],
        'kiosk_screen_width_cm' => ['60', 'numeric|min:10|max:1000', 'kiosk'],
        'kiosk_screen_height_cm' => ['34', 'numeric|min:10|max:1000', 'kiosk'],
        'kiosk_distance_cm' => ['70', 'numeric|min:20|max:500', 'kiosk'],
        'kiosk_camera_fov_deg' => ['60', 'numeric|min:30|max:120', 'kiosk'],
        'kiosk_presence_timeout_s' => ['10', 'integer|min:3|max:120', 'kiosk'],
        // heratio#1860 - immersive headset mode (WebXR)
        'xr_enabled' => ['1', 'boolean', 'xr'],
        'xr_enlarge_factor' => ['3', 'numeric|min:1.5|max:20', 'xr'],
        'xr_lod_vertex_threshold' => ['300000', 'integer|min:10000|max:50000000', 'xr'],
        'xr_lod_ratio' => ['0.25', 'numeric|min:0.02|max:0.9', 'xr'],
    ];

    public const GROUPS = ['float', 'kiosk', 'xr'];

    /**
     * Per-request cache. Keyed to the request object because controllers (and the
     * services injected into them) can outlive one request: the router keeps
     * controller instances, and a long-running worker would otherwise serve stale
     * settings after an administrator saves.
     *
     * @var array<string,string>|null
     */
    private ?array $cache = null;

    private ?int $cacheFor = null;

    /** Seed values for one group, as the migrations write them. */
    public static function seedsFor(string $group): array
    {
        $out = [];
        foreach (self::DEFINITIONS as $key => [$seed, , $g]) {
            if ($g === $group) {
                $out[$key] = $seed;
            }
        }

        return $out;
    }

    /** Every key with its stored value, falling back to the seed value. */
    public function all(): array
    {
        $requestId = spl_object_id(request());
        if ($this->cache !== null && $this->cacheFor === $requestId) {
            return $this->cache;
        }
        $this->cacheFor = $requestId;
        $stored = [];
        try {
            if (Schema::hasTable('viewer_3d_settings')) {
                $stored = DB::table('viewer_3d_settings')
                    ->whereIn('setting_key', array_keys(self::DEFINITIONS))
                    ->pluck('setting_value', 'setting_key')->all();
            }
        } catch (\Throwable) {
            $stored = [];
        }
        $out = [];
        foreach (self::DEFINITIONS as $key => [$seed]) {
            $out[$key] = array_key_exists($key, $stored) && $stored[$key] !== null ? (string) $stored[$key] : $seed;
        }

        return $this->cache = $out;
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    public function bool(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function float(string $key): float
    {
        return (float) $this->get($key);
    }

    /** Active Dropdown Manager options for a taxonomy, code => label. */
    public function options(string $taxonomy): array
    {
        try {
            return DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)
                ->orderBy('sort_order')->pluck('label', 'code')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** Laravel validation rules for one form group. */
    public function rules(string $group): array
    {
        $rules = ['group' => ['required', Rule::in(self::GROUPS)]];
        foreach (self::DEFINITIONS as $key => [, $rule, $g]) {
            if ($g !== $group) {
                continue;
            }
            if (str_starts_with($rule, 'dropdown:')) {
                $rules[$key] = ['required', 'string', 'max:50', Rule::in(array_keys($this->options(substr($rule, 9))))];
            } elseif ($rule === 'boolean') {
                $rules[$key] = ['nullable', 'boolean'];
            } else {
                $rules[$key] = array_merge(['required'], explode('|', $rule));
            }
        }

        return $rules;
    }

    /** Store a validated group. Unticked checkboxes arrive absent and are saved as off. */
    public function save(string $group, array $validated): void
    {
        foreach (self::DEFINITIONS as $key => [, $rule, $g]) {
            if ($g !== $group) {
                continue;
            }
            $value = $rule === 'boolean' ? (! empty($validated[$key]) ? '1' : '0') : (string) $validated[$key];
            DB::table('viewer_3d_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value]);
        }
        $this->cache = null;
    }

    /**
     * The presentation mode for one model: its own choice when set and still an
     * active dropdown value, otherwise the site default.
     */
    public function modeFor(?object $model): string
    {
        $codes = array_keys($this->options('model_3d_presentation_mode'));
        $own = (string) ($model->presentation_mode ?? '');
        if ($own !== '' && in_array($own, $codes, true)) {
            return $own;
        }
        $default = $this->get('presentation_default_mode');

        return in_array($default, $codes, true) ? $default : 'standard';
    }

    /**
     * Validate the per-model presentation mode from the model edit form and
     * return the column update (empty when the column is not there yet).
     */
    public function modelModeUpdate(\Illuminate\Http\Request $request): array
    {
        $request->validate(['presentation_mode' => ['nullable', 'string', 'max:32',
            Rule::in(array_keys($this->options('model_3d_presentation_mode')))]]);
        if (! Schema::hasColumn('object_3d_model', 'presentation_mode')) {
            return [];
        }

        return ['presentation_mode' => $request->input('presentation_mode') ?: null];
    }

    /** The motion settings the browser script needs, as plain numbers. */
    public function motion(string $mode): array
    {
        return [
            'mode' => $mode,
            'height' => (int) $this->get('float_height_px'),
            'period' => $this->float('float_period_s'),
            'rotation' => $this->float('float_rotation_dps'),
            'shadow' => $this->bool('float_shadow'),
            'shadowStrength' => $this->float('float_shadow_strength'),
            'scroll' => $this->get('scroll_behaviour'),
            'startScale' => $this->float('scroll_start_scale'),
        ];
    }
}
