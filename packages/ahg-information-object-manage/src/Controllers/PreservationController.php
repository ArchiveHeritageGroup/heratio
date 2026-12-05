<?php

/**
 * PreservationController - Controller for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */



namespace AhgInformationObjectManage\Controllers;

use AhgPreservation\Services\PreservationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Migrated from /usr/share/nginx/archive/atom-ahg-plugins/ahgPreservationPlugin/
 */
class PreservationController extends Controller
{
    protected PreservationService $service;

    public function __construct()
    {
        $this->service = new PreservationService();
    }

    /**
     * Show preservation packages for an IO. Optionally renders inline detail
     * panels for ?view={id} (read-only) or ?edit={id} (editable form). The
     * detail view loads files (preservation_package_object) + audit events
     * (preservation_package_event) for that package.
     *
     * ?download={id} is reserved for the BagIt/zip export flow which is a
     * separate job (uses the OAIS packager); for now it short-circuits with
     * an info flash so users see the action acknowledged.
     */
    public function index(Request $request, string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        $aips = $this->service->getAipsForObject($io->id);
        $premisObjects = $this->service->getPremisObjects($io->id);

        $viewPackage = null;     // populated when ?view={id}
        $editPackage = null;     // populated when ?edit={id}
        $packageFiles = collect();
        $packageEvents = collect();

        $viewId = (int) $request->query('view', 0);
        $editId = (int) $request->query('edit', 0);
        $downloadId = (int) $request->query('download', 0);

        if ($downloadId > 0) {
            // Real export is the OAIS packager's job - separate sub-issue.
            // For now surface a clear acknowledgement so the click registers.
            $pkg = $this->service->getNormalisedPackage($downloadId);
            if ($pkg && $pkg->status === 'exported' && !empty($pkg->export_path) && is_file($pkg->export_path)) {
                return response()->download($pkg->export_path, basename($pkg->export_path));
            }
            return redirect()
                ->route('io.preservation', ['slug' => $slug])
                ->with('error', __('Package #:id has no exported file yet. Run the BagIt export job first.', ['id' => $downloadId]));
        }

        if ($viewId > 0) {
            $viewPackage = $this->service->getNormalisedPackage($viewId);
            if ($viewPackage) {
                $packageFiles  = $this->service->getPackageFiles($viewId);
                $packageEvents = $this->service->getPackageEvents($viewId);
            }
        } elseif ($editId > 0) {
            $editPackage = $this->service->getNormalisedPackage($editId);
            if ($editPackage) {
                $packageFiles  = $this->service->getPackageFiles($editId);
                $packageEvents = $this->service->getPackageEvents($editId);
            }
        }

        return view('ahg-io-manage::preservation.index', [
            'io'            => $io,
            'aips'          => $aips,
            'premisObjects' => $premisObjects,
            'viewPackage'   => $viewPackage,
            'editPackage'   => $editPackage,
            'packageFiles'  => $packageFiles,
            'packageEvents' => $packageEvents,
        ]);
    }

    /**
     * POST /preservation/{slug}/{id}/update - saves the edit form for a
     * single preservation_package row. Whitelisted to name / description /
     * status so users can't poke at uuid / type / checksums.
     */
    public function updatePackage(Request $request, string $slug, int $id)
    {
        $io = $this->getIO($slug);
        if (!$io) abort(404);

        // Sanity: confirm the package is actually linked to this IO so we
        // don't accept ?edit=999 from any URL slug.
        $belongs = DB::table('preservation_package_object as ppo')
            ->join('digital_object as do', 'do.id', '=', 'ppo.digital_object_id')
            ->where('ppo.package_id', $id)
            ->where('do.object_id', $io->id)
            ->exists();
        if (!$belongs) {
            return back()->with('error', __('Package #:id is not linked to this record.', ['id' => $id]));
        }

        $ok = $this->service->updatePackage($id, $request->only(['name', 'description', 'status']));

        // Audit-trail event so the change is visible in the package timeline.
        if ($ok) {
            try {
                DB::table('preservation_package_event')->insert([
                    'package_id'     => $id,
                    'event_type'     => 'update',
                    'event_outcome'  => 'success',
                    'event_detail'   => 'Package metadata updated via /preservation/' . $slug . ' edit form.',
                    'event_datetime' => now(),
                    'agent_type'     => 'user',
                    'agent_value'    => (string) (auth()->id() ?? 'anonymous'),
                ]);
            } catch (\Throwable $e) { /* table may not exist on minimal installs */ }
        }

        return redirect()
            ->route('io.preservation', ['slug' => $slug, 'view' => $id])
            ->with($ok ? 'success' : 'error', $ok ? 'Package updated.' : 'Nothing changed (no recognised fields supplied).');
    }

    /**
     * Create a preservation package from the index-page modal form.
     *
     * Persists a row to `preservation_package` and links every digital object
     * attached to the IO via `preservation_package_object`. The package starts
     * in `draft` status; downstream jobs (export, manifest generation) are not
     * triggered here - that's the OAIS packager's job. This handler only
     * accepts the create-and-record step the modal form is wired to.
     */
    /**
     * JSON autocomplete for the "Parent Package" picker on the create form.
     * Searches preservation packages by name / type / uuid / id. Auth-gated
     * (guests get an empty list). Returns [{id, name}, ...].
     */
    public function searchPackages(Request $request)
    {
        if (! auth()->check()) {
            return response()->json([]);
        }
        $q = trim((string) $request->query('query', $request->query('q', '')));
        $rows = DB::table('preservation_package')
            ->when($q !== '', function ($qq) use ($q) {
                $like = '%' . $q . '%';
                $qq->where(function ($w) use ($like, $q) {
                    $w->where('name', 'like', $like)
                        ->orWhere('package_type', 'like', $like)
                        ->orWhere('uuid', 'like', $like);
                    if (ctype_digit($q)) {
                        $w->orWhere('id', (int) $q);
                    }
                });
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'name', 'package_type']);

        $out = $rows->map(fn ($r) => [
            'id'   => (int) $r->id,
            'name' => strtoupper((string) ($r->package_type ?: 'AIP')) . ' #' . $r->id
                . (! empty($r->name) ? ' - ' . \Illuminate\Support\Str::limit((string) $r->name, 50) : ''),
        ])->values();

        return response()->json($out);
    }

    public function createPackage(Request $request, string $slug)
    {
        $io = $this->getIO($slug);
        if (!$io) {
            abort(404);
        }

        $type = strtolower((string) $request->input('package_type', 'AIP'));
        if (!in_array($type, ['sip', 'aip', 'dip'], true)) {
            return back()->with('error', __('Invalid package type.'));
        }

        $name = trim((string) $request->input('package_name', ''));
        if ($name === '') {
            $name = strtoupper($type) . ' for ' . ($io->title ?? $slug) . ' (' . now()->format('Y-m-d H:i') . ')';
        }

        $now = now();

        // Optional metadata from the full package form. Whitelist the enum-like
        // fields; free-text is trimmed to null when blank.
        $format = strtolower((string) $request->input('package_format', 'bagit'));
        $format = in_array($format, ['bagit', 'zip', 'tar'], true) ? $format : 'bagit';
        $algo = strtolower((string) $request->input('manifest_algorithm', 'sha256'));
        $algo = in_array($algo, ['sha256', 'sha512', 'sha1', 'md5'], true) ? $algo : 'sha256';
        $clean = fn ($k) => (($v = trim((string) $request->input($k, ''))) !== '' ? $v : null);

        // Parent package: any existing package picked from the searchable list.
        // Validated for existence here; self-parenting is dropped once we know
        // our own id below.
        $parentId = (int) $request->input('parent_package_id', 0);
        if ($parentId > 0 && ! DB::table('preservation_package')->where('id', $parentId)->exists()) {
            $parentId = 0;
        }

        // Reuse an existing un-exported package for this record + type instead of
        // inserting a fresh draft on every "Create" click (#1436). Repeated clicks
        // - especially while an export is failing - otherwise pile up orphan
        // drafts. We reuse any draft/failed/building row with no export file and
        // re-link its objects from scratch below.
        $reuse = DB::table('preservation_package')
            ->where('information_object_id', $io->id)
            ->where('package_type', $type)
            ->whereIn('status', ['draft', 'failed', 'building'])
            ->whereNull('export_path')
            ->orderByDesc('id')
            ->first();

        if ($reuse) {
            $packageId = (int) $reuse->id;
            DB::table('preservation_package_object')->where('package_id', $packageId)->delete();
        } else {
            $packageId = DB::table('preservation_package')->insertGetId([
                'uuid'                  => (string) Str::uuid(),
                'name'                  => $name,
                'package_type'          => $type,
                'status'                => 'draft',
                'information_object_id' => $io->id,
                'object_count'          => 0,
                'total_size'            => 0,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        }

        if ($parentId === $packageId) {
            $parentId = 0; // a package cannot be its own parent
        }

        // Persist the full field set (applies to both the reused and new row).
        DB::table('preservation_package')->where('id', $packageId)->update([
            'name'                 => $name,
            'package_type'         => $type,
            'package_format'       => $format,
            'manifest_algorithm'   => $algo,
            'description'          => $clean('description'),
            'originator'           => $clean('originator'),
            'submission_agreement' => $clean('submission_agreement'),
            'retention_period'     => $clean('retention_period'),
            'parent_package_id'    => $parentId ?: null,
            'status'               => 'draft',
            'updated_at'           => $now,
        ]);

        // Link every digital object in the whole COLLECTION - the IO and all its
        // descendants - to the new package, using the closure-backed hierarchy so
        // a collection is captured in full (not just this record's own files).
        // Nested-set lft/rgt is not used here because it is frequently stale.
        $ioIds = [(int) $io->id];
        if (class_exists(\AhgCore\Services\HierarchyQueryService::class)) {
            $desc = app(\AhgCore\Services\HierarchyQueryService::class)
                ->descendantIds('information_object', (int) $io->id, true);
            if (! empty($desc)) {
                $ioIds = $desc;
            }
        }
        $dos = DB::table('digital_object')
            ->whereIn('object_id', $ioIds)
            ->orderBy('object_id')->orderBy('id')
            ->get(['id', 'name', 'byte_size', 'mime_type', 'object_id']);

        $totalSize = 0; $count = 0;
        foreach ($dos as $do) {
            $fname = (string) ($do->name ?? ('do_' . $do->id));
            DB::table('preservation_package_object')->insert([
                'package_id'         => $packageId,
                'digital_object_id'  => (int) $do->id,
                // Namespace each file under its record so multiple children with
                // same-named files don't collide in the bag.
                'relative_path'      => 'data/io-' . (int) $do->object_id . '/' . $fname,
                'file_name'          => $fname,
                'file_size'          => $do->byte_size ?? null,
                'mime_type'          => $do->mime_type ?? null,
                'object_role'        => 'payload',
                'sequence'           => ++$count,
                'added_at'           => $now,
            ]);
            $totalSize += (int) ($do->byte_size ?? 0);
        }

        // Roll up the totals so the index view's stats cards are accurate.
        DB::table('preservation_package')->where('id', $packageId)->update([
            'object_count' => $count,
            'total_size'   => $totalSize,
            'updated_at'   => now(),
        ]);

        // Audit-trail / PREMIS event hook would land here when ahg-audit-trail
        // gains a preservation channel; for now we log a single create event.
        try {
            DB::table('preservation_package_event')->insert([
                'package_id'     => $packageId,
                'event_type'     => 'creation',
                'event_outcome'  => 'success',
                'event_detail'   => 'Package created via /preservation/' . $slug . ' modal form.',
                'event_datetime' => $now,
                'agent_type'     => 'user',
                'agent_value'    => (string) (auth()->id() ?? 'anonymous'),
            ]);
        } catch (\Throwable $e) {
            // preservation_package_event may not exist on minimal installs; non-fatal.
        }

        return redirect()
            ->route('io.preservation', ['slug' => $slug])
            ->with('success', strtoupper($type) . ' package "' . $name . '" ' . ($reuse ? 'updated' : 'created') . ' with ' . $count . ' object' . ($count === 1 ? '' : 's') . '.');
    }

    /**
     * POST /preservation/{slug}/{id}/export - BagIt-export an existing
     * preservation_package row. Reuses the linked preservation_package_object
     * rows + their digital_object source files; writes a BagIt 1.0 zip to
     * storage/app/preservation/<uuid>.zip and stamps export_path + status.
     *
     * Belongs-to-this-IO check prevents cross-record export.
     */
    public function exportPackage(Request $request, string $slug, int $id)
    {
        $io = $this->getIO($slug);
        if (!$io) abort(404);

        $belongs = DB::table('preservation_package_object as ppo')
            ->join('digital_object as do', 'do.id', '=', 'ppo.digital_object_id')
            ->where('ppo.package_id', $id)
            ->where('do.object_id', $io->id)
            ->exists();
        if (!$belongs) {
            return back()->with('error', __('Package #:id is not linked to this record.', ['id' => $id]));
        }

        $result = $this->service->exportPackage($id);
        return redirect()
            ->route('io.preservation', ['slug' => $slug, 'view' => $id])
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Resolve IO from slug.
     */
    private function getIO(string $slug): ?object
    {
        $culture = app()->getLocale();
        $fallback = (string) config('app.fallback_locale', 'en');

        return DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('i18n.id', '=', 'io.id')->where('i18n.culture', $culture);
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) use ($fallback) {
                $j->on('i18n_fb.id', '=', 'io.id')->where('i18n_fb.culture', $fallback);
            })
            ->join('slug as s', 's.object_id', '=', 'io.id')
            ->where('s.slug', $slug)
            ->select(
                'io.id',
                DB::raw('COALESCE(i18n.title, i18n_fb.title) as title'),
                's.slug'
            )
            ->first();
    }
}
