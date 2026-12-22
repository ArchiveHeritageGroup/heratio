<?php

/**
 * SpaceObjectMedia - exhibition space object media: thumbnails, best image, digital object URLs, 3D model and Gaussian splat detection and upload paths
 *
 * Mirrors StrongroomService but adds date-bounded placements: capacity
 * conflicts only matter when date ranges overlap. Optional FK to a curated
 * exhibition row lets placements tie into an exhibition's lifecycle.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * exhibition space object media: thumbnails, best image, digital object URLs, 3D model and Gaussian splat detection and upload paths
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceObjectMedia
{
    /**
     * Best-effort thumbnail URL for an information object. The stored path already
     * begins with /uploads/r/..., so it is returned verbatim. Prefers the smaller
     * reference derivative, then thumbnail, then master.
     */
    public function thumbnailUrl(int $informationObjectId): ?string
    {
        return $this->bestImageUrl($informationObjectId);
    }

    /**
     * Best browser-renderable image URL for an object. Searches the object's own
     * digital objects AND their child derivatives - AtoM stores a web-friendly
     * JPEG as a child of a TIFF/RAW master - and prefers reference > master usage.
     * Returns null when only non-browser formats (tiff, raw, etc.) exist.
     */
    private function bestImageUrl(int $informationObjectId): ?string
    {
        $imgExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
        $direct = DB::table('digital_object')
            ->where('object_id', $informationObjectId)
            ->select('id', 'usage_id', 'path', 'name')->get();
        $ids = $direct->pluck('id')->all();
        $children = empty($ids) ? collect() : DB::table('digital_object')
            ->whereIn('parent_id', $ids)
            ->select('id', 'usage_id', 'path', 'name')->get();

        $candidates = $direct->concat($children)->filter(function ($r) use ($imgExts) {
            if (empty($r->path) || \AhgCore\Services\DigitalObjectService::isGenericPlaceholder($r->name)) {
                return false;   // the grey FILE placeholder is no picture of the object
            }
            $ext = strtolower(pathinfo((string) ($r->name ?: $r->path), PATHINFO_EXTENSION));

            return in_array($ext, $imgExts, true);
        });
        if ($candidates->isEmpty()) {
            return null;
        }
        $rank = [141 => 0, 142 => 1, 140 => 2];
        $best = $candidates->sortBy(fn ($r) => $rank[$r->usage_id] ?? 9)->first();

        return $this->buildDoUrl($best->path, $best->name);
    }

    /**
     * Build a public URL from a digital_object row. AtoM stores `path` as the
     * directory and `name` as the filename, so when `path` has no file extension
     * the filename is appended.
     */
    private function buildDoUrl(string $path, ?string $name): ?string
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }
        $hasExt = pathinfo(parse_url($path, PHP_URL_PATH) ?: $path, PATHINFO_EXTENSION) !== '';
        if (! $hasExt && ! empty($name)) {
            $path = rtrim($path, '/').'/'.ltrim($name, '/');
        }
        if (! str_starts_with($path, '/') && ! str_starts_with($path, 'http') && ! str_starts_with($path, 'uploads')) {
            $path = '/uploads/r/'.$path;
        }

        return $this->normalizeUploadPath($path);
    }

    private function modelTooBig(?string $webPath): bool
    {
        if (! $webPath) {
            return false;
        }
        $f = rtrim((string) config('heratio.storage_path'), '/').'/'.ltrim($webPath, '/');

        return is_file($f) && filesize($f) > self::MAX_MODEL_BYTES;
    }

    public function getObjectMedia(int $informationObjectId): array
    {
        // 0) A curator-uploaded Gaussian-splat digital object is the highest-fidelity 3D for a
        //    record and is exactly what the record page renders; prefer it over an auto-generated
        //    object_3d_model reconstruction so the walkthrough matches the record (the auto-gen
        //    splat is often low-opacity/tiny-scale and shows as faint specks). Served through the
        //    splat stream endpoint when its /uploads URL does not resolve (object-id media sits a
        //    shard deeper than its public URL).
        if ($splat = $this->digitalObjectSplatMedia($informationObjectId)) {
            return $splat;
        }

        // 1) Dedicated 3D model row wins.
        $model = DB::table('object_3d_model')
            ->where('object_id', $informationObjectId)
            ->orderByDesc('is_primary')
            ->first();
        if ($model && ! empty($model->file_path)) {
            $murl = $this->normalizeUploadPath($model->file_path);
            $mext = strtolower(pathinfo((string) $model->file_path, PATHINFO_EXTENSION));
            $mabs = $this->modelAbsPath($murl);
            // A Gaussian splat captured/reconstructed as a 3D model (3DGS .ply, or .splat/.ksplat)
            // must render via GaussianSplats3D in-room, NOT through PLYLoader - which would draw the
            // raw splat centres as an unlit point cloud and effectively show nothing. Route it to
            // the splat side-channel with sidecar bounds so the walkthrough composites it just like
            // the record page does. Regular meshes / point clouds (glb/obj/stl/mesh-ply) untouched.
            $isSplat = in_array($mext, ['splat', 'ksplat'], true)
                || ($mext === 'ply' && $mabs && $this->plyIsGaussianSplat($mabs));
            if ($isSplat) {
                $center = null;
                $radius = null;
                try {
                    $b = $mabs ? app(\AhgCore\Services\GaussianSplatService::class)->computeBounds($mabs, $mext) : null;
                    if (is_array($b) && ! empty($b['radius'])) {
                        $center = $b['center'];
                        $radius = (float) $b['radius'];
                    }
                } catch (\Throwable $e) { /* client falls back to a small default fit */ }

                return [
                    'kind' => 'image',   // legacy viewer shows the thumbnail; splat-capable walkthrough composites in-room
                    'model_url' => null,
                    'model_oversize' => false,
                    'image_url' => $this->normalizeUploadPath($model->poster_image ?: $model->thumbnail) ?: $this->thumbnailUrl($informationObjectId),
                    'doc_url' => null,
                    'format' => $mext,   // -> model_format -> SceneFormat.Ply/Splat/KSplat on the client
                    'splat_url' => $murl,
                    'splat_center' => $center,
                    'splat_radius' => $radius,
                    'splat_view_url' => null,
                ];
            }

            return [
                'kind' => '3d',
                'model_url' => $murl,
                'model_oversize' => $this->modelTooBig($murl),
                'image_url' => $this->normalizeUploadPath($model->poster_image ?: $model->thumbnail) ?: $this->thumbnailUrl($informationObjectId),
                'format' => $model->format ?: 'glb',
                'splat_url' => null, 'splat_center' => null, 'splat_radius' => null,
            ];
        }

        // 2) Inspect the primary digital object to detect 3D / PDF / Gaussian-splat masters.
        $splatUrl = null;   // #1193 in-room splats: surfaced as a side-channel so the legacy
        $splatCenter = null; $splatRadius = null; $splatViewUrl = null; $splatFormat = null;   // walkthrough still shows
                            // the flat thumbnail (kind=image) while the ESM/GaussianSplats3D
                            // walkthrough renders object-scale splats composited in-room (sized/
                            // centred from sidecar bounds) and links scene-scale ones to the viewer.
        $do = DB::table('digital_object')
            ->where('object_id', $informationObjectId)
            ->whereIn('usage_id', [141, 142, 140])
            ->orderByRaw('FIELD(usage_id, 141, 142, 140)')
            ->select('id', 'path', 'name')
            ->first();
        if ($do && ! empty($do->path)) {
            $ext = strtolower(pathinfo((string) ($do->name ?: $do->path), PATHINFO_EXTENSION));
            $url = $this->buildDoUrl($do->path, $do->name);
            $threeD = ['glb', 'gltf', 'obj', 'stl', 'usdz', 'ply'];
            // A Gaussian-splat .ply (3DGS: per-vertex f_dc_*/scale_*/rot_*) renders as a true
            // colored splat via GaussianSplats3D, NOT as a point cloud - route it to the splat
            // path carrying its real format so the client uses SceneFormat.Ply (#1323).
            $isSplatPly = $ext === 'ply' && $this->isGaussianSplatPly($do, $informationObjectId);
            if (in_array($ext, ['splat', 'ksplat'], true) || $isSplatPly) {
                $splatUrl = $url;   // fall through to the image fallback for `kind`/thumbnail
                $splatFormat = $ext; // splat | ksplat | ply -> SceneFormat on the client
                $splatViewUrl = '/splat/do/'.$do->id;   // standalone full-page viewer (scene-scale splats link here)
                // Bounds (centre + radius) so the in-room renderer can fit the splat to a real-world
                // size instead of its native (often huge) capture scale. Sidecar-cached, so cheap.
                try {
                    $abs = $this->splatAbsPath($do, $informationObjectId);
                    $b = $abs ? app(\AhgCore\Services\GaussianSplatService::class)->computeBounds($abs, $ext) : null;
                    if (is_array($b) && ! empty($b['radius'])) { $splatCenter = $b['center']; $splatRadius = (float) $b['radius']; }
                } catch (\Throwable $e) { /* fit falls back to a small default client-side */ }
            } elseif (in_array($ext, $threeD, true)) {
                return ['kind' => '3d', 'model_url' => $url, 'model_oversize' => $this->modelTooBig($url), 'image_url' => $this->bestImageUrl($informationObjectId), 'doc_url' => null, 'format' => $ext, 'splat_url' => null, 'splat_center' => null, 'splat_radius' => null];
            } elseif ($ext === 'pdf') {
                return ['kind' => 'pdf', 'model_url' => null, 'image_url' => $this->bestImageUrl($informationObjectId), 'doc_url' => $url, 'format' => 'pdf', 'splat_url' => null, 'splat_center' => null, 'splat_radius' => null];
            }
        }

        // 3) Otherwise a flat image, using the best browser-renderable derivative
        //    (e.g. a TIFF master's JPEG child). Splats land here too (thumbnail in-room for
        //    the legacy viewer) while carrying splat_url + bounds for the splat-capable walkthrough.
        $img = $this->bestImageUrl($informationObjectId);
        if ($img) {
            return ['kind' => 'image', 'model_url' => null, 'image_url' => $img, 'doc_url' => null, 'format' => $splatFormat ?: ($splatUrl ? 'splat' : 'image'), 'splat_url' => $splatUrl, 'splat_center' => $splatCenter, 'splat_radius' => $splatRadius, 'splat_view_url' => $splatViewUrl];
        }

        return ['kind' => 'other', 'model_url' => null, 'image_url' => null, 'doc_url' => null, 'format' => $splatFormat ?: ($splatUrl ? 'splat' : null), 'splat_url' => $splatUrl, 'splat_center' => $splatCenter, 'splat_radius' => $splatRadius, 'splat_view_url' => $splatViewUrl];
    }

    /** Multi-root absolute path for a digital object's master file (standard {ioId}/{name} or stored path). */
    private function splatAbsPath(object $do, int $ioId): ?string
    {
        $name = (string) ($do->name ?? '');
        $path = (string) ($do->path ?? '');
        foreach ([
            // object-id digital objects are written one shard deeper than their /uploads/r/ URL
            rtrim((string) config('heratio.uploads_path'), '/').'/r/'.$ioId.'/'.$name,
            rtrim((string) config('heratio.uploads_path'), '/').'/'.$ioId.'/'.$name,
            rtrim((string) config('heratio.storage_path'), '/').'/'.ltrim($path, '/').$name,
            rtrim((string) config('heratio.uploads_path'), '/').'/'.ltrim($path, '/').$name,
        ] as $abs) {
            if ($abs !== '' && is_file($abs)) {
                return $abs;
            }
        }

        return null;
    }

    /**
     * Resolve a public model/splat URL to its real on-disk path across this install's storage
     * layouts, read-only (used for bounds + splat detection). Tries <storage_path>/<rel> first,
     * then rebases /uploads(/r)/ onto <uploads_path>. Returns null when nothing is readable.
     */
    private function modelAbsPath(?string $webUrl): ?string
    {
        if ($webUrl === null || $webUrl === '' || str_starts_with($webUrl, 'http')) {
            return null;
        }
        $rel = ltrim($webUrl, '/');
        $candidates = [rtrim((string) config('heratio.storage_path'), '/').'/'.$rel];
        if (preg_match('#^uploads/r/(.+)$#', $rel, $m)) {
            $candidates[] = rtrim((string) config('heratio.uploads_path'), '/').'/'.$m[1];
            $candidates[] = rtrim((string) config('heratio.uploads_path'), '/').'/r/'.$m[1];
        } elseif (preg_match('#^uploads/(.+)$#', $rel, $m)) {
            $candidates[] = rtrim((string) config('heratio.uploads_path'), '/').'/'.$m[1];
        }
        foreach ($candidates as $abs) {
            if ($abs !== '' && is_file($abs)) {
                return $abs;
            }
        }

        return null;
    }

    /** True when a .ply file carries the 3D Gaussian-splat signature (per-vertex f_dc/scale/rot, no faces). */
    private function plyIsGaussianSplat(string $abs): bool
    {
        $head = @file_get_contents($abs, false, null, 0, 2048) ?: '';

        return (str_contains($head, 'f_dc_0') || (str_contains($head, 'scale_0') && str_contains($head, 'rot_0')))
            && ! preg_match('/element\s+face/i', $head);
    }

    /**
     * Media descriptor for a record's primary Gaussian-splat DIGITAL OBJECT (.splat/.ksplat or a
     * 3DGS .ply), or null when there isn't one. Lets the walkthrough prefer a curator-uploaded
     * splat over an auto-generated object_3d_model. Served through the splat stream endpoint when
     * the public /uploads URL does not resolve (object-id media sits a shard deeper than its URL),
     * mirroring the record page. Read-only - touches no upload path.
     */
    private function digitalObjectSplatMedia(int $ioId): ?array
    {
        // The splat is the 3D MASTER file (e.g. master_model.ply), while reference/thumbnail
        // digital objects are preview PNGs - so select by splat extension, master first, rather
        // than by usage priority (which would pick the PNG).
        $do = DB::table('digital_object')
            ->where('object_id', $ioId)
            ->where(function ($q) {
                $q->where('name', 'like', '%.ply')
                    ->orWhere('name', 'like', '%.splat')
                    ->orWhere('name', 'like', '%.ksplat');
            })
            ->orderByRaw('FIELD(usage_id, 140, 141, 142)')
            ->select('id', 'path', 'name')
            ->first();
        if (! $do || empty($do->name)) {
            return null;
        }
        $ext = strtolower(pathinfo((string) ($do->name ?: $do->path), PATHINFO_EXTENSION));
        $isSplat = in_array($ext, ['splat', 'ksplat'], true)
            || ($ext === 'ply' && $this->isGaussianSplatPly($do, $ioId));
        if (! $isSplat) {
            return null;
        }
        $svc = app(\AhgCore\Services\GaussianSplatService::class);
        $center = null;
        $radius = null;
        try {
            $abs = $this->splatAbsPath($do, $ioId);
            $b = $abs ? $svc->computeBounds($abs, $ext) : null;
            if (is_array($b) && ! empty($b['radius'])) {
                $center = $b['center'];
                $radius = (float) $b['radius'];
            }
        } catch (\Throwable $e) { /* client falls back to a small default fit */ }

        return [
            'kind' => 'image',
            'model_url' => null,
            'model_oversize' => false,
            'image_url' => $this->bestImageUrl($ioId),
            'doc_url' => null,
            'format' => $ext,   // -> model_format -> SceneFormat on the client
            'splat_url' => $svc->digitalObjectServedUrl($do) ?? url('/splat/do/'.$do->id.'/raw'),
            'splat_center' => $center,
            'splat_radius' => $radius,
            'splat_view_url' => '/splat/do/'.$do->id,
        ];
    }

    /** A .ply is a 3D-Gaussian-splat (not a plain point cloud) when its header declares the splat attrs. */
    private function isGaussianSplatPly(object $do, int $ioId): bool
    {
        $abs = $this->splatAbsPath($do, $ioId);
        if (! $abs) {
            return false;
        }
        $head = @file_get_contents($abs, false, null, 0, 2048) ?: '';

        return str_contains($head, 'f_dc_0') || (str_contains($head, 'scale_0') && str_contains($head, 'rot_0'));
    }

    private function normalizeUploadPath(?string $p): ?string
    {
        if ($p === null || $p === '') {
            return null;
        }
        if (str_starts_with($p, 'http') || str_starts_with($p, '/')) {
            return $p;
        }
        if (str_starts_with($p, 'uploads')) {
            return '/'.$p;
        }

        return '/uploads/'.$p;
    }
}
