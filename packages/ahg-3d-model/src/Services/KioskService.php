<?php

/**
 * KioskService - 3D kiosk screens and their playlists (heratio#1858).
 *
 * A kiosk is a calibrated screen in a gallery: its physical size, the usual
 * viewing distance and the webcam's field of view let the window view work out
 * where the visitor's eyes are relative to the glass. Its playlist is a list of
 * digital objects (GLB/glTF meshes and Gaussian splats). Nothing about the
 * visitors is stored - there is no table for it.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KioskService
{
    public function __construct(private PresentationSettings $settings, private ViewerTargetResolver $targets) {}

    public function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['nullable', 'string', 'max:191', 'regex:/^[a-z0-9][a-z0-9-]*$/',
                Rule::unique('object_3d_kiosk', 'slug')->ignore($ignoreId)],
            'screen_width_cm' => ['required', 'numeric', 'min:10', 'max:1000'],
            'screen_height_cm' => ['required', 'numeric', 'min:10', 'max:1000'],
            'viewing_distance_cm' => ['required', 'numeric', 'min:20', 'max:500'],
            'camera_fov_deg' => ['required', 'numeric', 'min:30', 'max:120'],
            'attract_mode' => ['required', 'string', 'max:32', Rule::in(array_keys($this->settings->options('model_3d_kiosk_attract')))],
            'item_seconds' => ['required', 'integer', 'min:5', 'max:600'],
            'presence_timeout_s' => ['required', 'integer', 'min:3', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function all()
    {
        return DB::table('object_3d_kiosk as k')
            ->leftJoin('object_3d_kiosk_item as i', 'i.kiosk_id', '=', 'k.id')
            ->groupBy('k.id', 'k.name', 'k.slug', 'k.is_active', 'k.screen_width_cm', 'k.screen_height_cm')
            ->orderBy('k.name')
            ->get(['k.id', 'k.name', 'k.slug', 'k.is_active', 'k.screen_width_cm', 'k.screen_height_cm', DB::raw('COUNT(i.id) as item_count')]);
    }

    public function find(int $id): ?object
    {
        return DB::table('object_3d_kiosk')->where('id', $id)->first();
    }

    public function findActiveBySlug(string $slug): ?object
    {
        return DB::table('object_3d_kiosk')->where('slug', $slug)->where('is_active', 1)->first();
    }

    /** Defaults for the create form, from the 3D settings. */
    public function blank(): object
    {
        return (object) [
            'id' => null, 'name' => '', 'slug' => '',
            'screen_width_cm' => $this->settings->get('kiosk_screen_width_cm'),
            'screen_height_cm' => $this->settings->get('kiosk_screen_height_cm'),
            'viewing_distance_cm' => $this->settings->get('kiosk_distance_cm'),
            'camera_fov_deg' => $this->settings->get('kiosk_camera_fov_deg'),
            'attract_mode' => 'cycle', 'item_seconds' => 20,
            'presence_timeout_s' => $this->settings->get('kiosk_presence_timeout_s'),
            'is_active' => 1,
        ];
    }

    public function save(array $data, ?int $id = null): int
    {
        $row = [
            'name' => $data['name'],
            'slug' => ($data['slug'] ?? '') !== '' ? $data['slug'] : $this->uniqueSlug($data['name'], $id),
            'screen_width_cm' => $data['screen_width_cm'],
            'screen_height_cm' => $data['screen_height_cm'],
            'viewing_distance_cm' => $data['viewing_distance_cm'],
            'camera_fov_deg' => $data['camera_fov_deg'],
            'attract_mode' => $data['attract_mode'],
            'item_seconds' => (int) $data['item_seconds'],
            'presence_timeout_s' => (int) $data['presence_timeout_s'],
            'is_active' => ! empty($data['is_active']) ? 1 : 0,
            'updated_at' => now(),
        ];
        if ($id) {
            DB::table('object_3d_kiosk')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('object_3d_kiosk')->insertGetId($row + ['created_at' => now()]);
    }

    public function delete(int $id): void
    {
        DB::table('object_3d_kiosk_item')->where('kiosk_id', $id)->delete();
        DB::table('object_3d_kiosk')->where('id', $id)->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'kiosk';
        $slug = $base;
        $n = 2;
        while (DB::table('object_3d_kiosk')->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** Playlist rows with the file name and record title, for the set-up page. */
    public function items(int $kioskId)
    {
        return DB::table('object_3d_kiosk_item as i')
            ->leftJoin('digital_object as d', 'd.id', '=', 'i.digital_object_id')
            ->leftJoin('information_object_i18n as t', function ($j) {
                $j->on('t.id', '=', 'd.object_id')->where('t.culture', '=', 'en');
            })
            ->where('i.kiosk_id', $kioskId)->orderBy('i.sort_order')->orderBy('i.id')
            ->get(['i.id', 'i.digital_object_id', 'i.sort_order', 'd.name', 't.title']);
    }

    /** Digital objects that can go on a playlist: 3D mesh and splat masters. */
    public function candidates(int $limit = 500)
    {
        return DB::table('digital_object as d')
            ->leftJoin('information_object_i18n as t', function ($j) {
                $j->on('t.id', '=', 'd.object_id')->where('t.culture', '=', 'en');
            })
            ->whereNull('d.parent_id')
            ->where(function ($q) {
                foreach (['glb', 'gltf', 'splat', 'ksplat', 'ply'] as $ext) {
                    $q->orWhere('d.name', 'like', '%.'.$ext);
                }
            })
            ->orderBy('t.title')->limit($limit)
            ->get(['d.id', 'd.name', 't.title']);
    }

    /** Rule for adding an item: a real 3D master digital object not already listed. */
    public function itemRules(int $kioskId): array
    {
        return ['digital_object_id' => ['required', 'integer', 'min:1',
            Rule::exists('digital_object', 'id')->whereNull('parent_id'),
            Rule::unique('object_3d_kiosk_item', 'digital_object_id')->where('kiosk_id', $kioskId),
            function ($attr, $value, $fail) {
                $do = DB::table('digital_object')->where('id', (int) $value)->first();
                if ($do && $this->targets->kind($do) === null) {
                    $fail(__('Choose a GLB or glTF model or a Gaussian splat.'));
                }
            },
        ]];
    }

    public function addItem(int $kioskId, int $doId): void
    {
        $next = (int) DB::table('object_3d_kiosk_item')->where('kiosk_id', $kioskId)->max('sort_order') + 10;
        DB::table('object_3d_kiosk_item')->insert(['kiosk_id' => $kioskId, 'digital_object_id' => $doId, 'sort_order' => $next]);
    }

    public function removeItem(int $kioskId, int $itemId): void
    {
        DB::table('object_3d_kiosk_item')->where('kiosk_id', $kioskId)->where('id', $itemId)->delete();
    }

    /** Swap an item with its neighbour; $direction is 'up' or 'down'. */
    public function moveItem(int $kioskId, int $itemId, string $direction): void
    {
        $items = DB::table('object_3d_kiosk_item')->where('kiosk_id', $kioskId)
            ->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $pos = array_search($itemId, $items, false);
        $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
        if ($pos === false || ! isset($items[$swap])) {
            return;
        }
        [$items[$pos], $items[$swap]] = [$items[$swap], $items[$pos]];
        foreach ($items as $i => $id) {
            DB::table('object_3d_kiosk_item')->where('id', $id)->update(['sort_order' => ($i + 1) * 10]);
        }
    }

    /** Calibration for the browser, in metres and seconds. */
    public function calibration(object $kiosk): array
    {
        return [
            'screenW' => (float) $kiosk->screen_width_cm / 100,
            'screenH' => (float) $kiosk->screen_height_cm / 100,
            'distance' => (float) $kiosk->viewing_distance_cm / 100,
            'fov' => (float) $kiosk->camera_fov_deg,
            'attract' => (string) $kiosk->attract_mode,
            'itemSeconds' => (int) $kiosk->item_seconds,
            'presenceTimeout' => (int) $kiosk->presence_timeout_s,
        ];
    }

    /** Calibration for the single-object window view, from the 3D settings. */
    public function defaultCalibration(): array
    {
        return $this->calibration((object) [
            'screen_width_cm' => $this->settings->get('kiosk_screen_width_cm'),
            'screen_height_cm' => $this->settings->get('kiosk_screen_height_cm'),
            'viewing_distance_cm' => $this->settings->get('kiosk_distance_cm'),
            'camera_fov_deg' => $this->settings->get('kiosk_camera_fov_deg'),
            'attract_mode' => 'turntable', 'item_seconds' => 20,
            'presence_timeout_s' => $this->settings->get('kiosk_presence_timeout_s'),
        ]);
    }

    /** The playlist as the browser needs it; items the visitor may not open are left out. */
    public function playlist(int $kioskId): array
    {
        $out = [];
        foreach (DB::table('object_3d_kiosk_item')->where('kiosk_id', $kioskId)->orderBy('sort_order')->orderBy('id')->pluck('digital_object_id') as $doId) {
            $t = $this->targets->forDigitalObject((int) $doId);
            if ($t) {
                $out[] = self::browserItem($t);
            }
        }

        return $out;
    }

    /** The subset of a viewer target that is safe and useful in page JSON. */
    public static function browserItem(array $t): array
    {
        return ['id' => $t['id'], 'kind' => $t['kind'], 'ext' => $t['ext'], 'url' => $t['url'],
            'title' => $t['title'], 'alt' => $t['alt'], 'dimensions' => $t['dimensions'],
            'bounds' => app(ViewerTargetResolver::class)->bounds($t)];
    }
}
