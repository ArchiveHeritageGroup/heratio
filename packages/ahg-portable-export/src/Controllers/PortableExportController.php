<?php

/**
 * PortableExportController - Controller for Heratio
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

namespace AhgPortableExport\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

class PortableExportController extends Controller
{
    /**
     * Read a portable_export setting from ahg_settings (group=portable_export)
     * with a fallback default. Cached per-request via static lookup.
     * Returns the raw string value; callers convert to bool/int as needed.
     */
    private function setting(string $key, $default = null)
    {
        static $cache = null;
        if ($cache === null) {
            $cache = DB::table('ahg_settings')
                ->where('setting_group', 'portable_export')
                ->pluck('setting_value', 'setting_key')
                ->all();
        }
        $v = $cache[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    /** Truthy check for the boolean-shaped settings. Honours 'true'/'1'/'yes'. */
    private function settingBool(string $key, bool $default): bool
    {
        $v = $this->setting($key, null);
        if ($v === null) {
            return $default;
        }

        return in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Master kill-switch helper. When portable_export_enabled is off, every
     * public action 404s and the API endpoints return a clear error. Front-
     * end buttons should also be hidden via the same flag (see _action-icons
     * blade + clipboard/index blade).
     */
    private function abortIfDisabled(): void
    {
        if (! $this->settingBool('portable_export_enabled', true)) {
            abort(404, 'Portable Export is disabled.');
        }
    }

    public function index()
    {
        $this->abortIfDisabled();
        $culture = app()->getLocale();

        // Repositories for the Step 1 dropdown - name comes from actor_i18n
        $repositories = DB::table('repository')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
            ->select(['repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name')])
            ->orderBy(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->get();

        // Past exports for the bottom table (only when the table exists)
        $exports = collect();
        if (Schema::hasTable('portable_export')) {
            $exports = DB::table('portable_export')
                ->orderByDesc('created_at')
                ->limit(25)
                ->get();
        }

        // Pre-fill defaults exposed to the wizard form. The settings
        // (defaults declared in ahg_settings group=portable_export) drive
        // initial checkbox state + culture selector + mode picker, so the
        // operator sees the install-wide policy without having to click
        // through every option on every export.
        $defaults = [
            'culture' => (string) $this->setting('portable_export_default_culture', $culture),
            'mode' => (string) $this->setting('portable_export_default_mode', 'read_only'),
            'include_masters' => $this->settingBool('portable_export_include_masters', false),
            'include_thumbnails' => $this->settingBool('portable_export_include_thumbnails', true),
            'include_references' => $this->settingBool('portable_export_include_references', true),
            'include_objects' => $this->settingBool('portable_export_include_objects', true),
            'max_size_mb' => (int) $this->setting('portable_export_max_size_mb', 2048),
        ];

        return view('ahg-portable-export::index', [
            'repositories' => $repositories,
            'exports' => $exports,
            'defaults' => $defaults,
        ]);
    }

    public function import(Request $request)
    {
        $this->abortIfDisabled();

        return view('ahg-portable-export::import');
    }

    public function download(Request $request)
    {
        $this->abortIfDisabled();
        $id = (int) $request->query('id');
        if (! $id || ! Schema::hasTable('portable_export')) {
            abort(404);
        }
        $export = DB::table('portable_export')->where('id', $id)->first();
        if (! $export || empty($export->output_path) || ! file_exists($export->output_path)) {
            abort(404, 'Export file not found');
        }

        return $this->serveBundle($export);
    }

    /**
     * #1357 - anonymous, token-gated public download of a shared bundle. NOT
     * admin-gated (that is the point of a share link); the safety is the 128-bit
     * token, the expiry, the optional download cap, and the published-only gate
     * below. Disclosure rules were applied at BUILD time, but records change, so
     * every record in the package is judged again here before it is served.
     */
    public function share(Request $request, string $token)
    {
        $this->abortIfDisabled();

        if (! Schema::hasTable('portable_export_share_token') || ! preg_match('/^[a-f0-9]{32}$/', $token)) {
            abort(404);
        }
        $share = DB::table('portable_export_share_token')->where('token', $token)->first();
        if (! $share) {
            abort(404);
        }
        if (! empty($share->expires_at) && now()->greaterThan($share->expires_at)) {
            abort(410, 'This share link has expired.');
        }
        if (! empty($share->revoked_at)) {
            abort(410, 'This share link has been revoked.');
        }
        if (! empty($share->max_downloads) && (int) $share->download_count >= (int) $share->max_downloads) {
            abort(410, 'This share link has reached its download limit.');
        }

        $export = DB::table('portable_export')->where('id', $share->export_id)->first();
        if (! $export || ($export->status ?? '') !== 'complete'
            || empty($export->output_path) || ! file_exists($export->output_path)) {
            abort(404, 'Export file not found');
        }

        // Publication-status gate: a public share link may only serve a bundle
        // that contains NO unpublished records. Bundles built with the operator's
        // include-drafts override are refused (they can still be shared from the
        // authenticated admin download page).
        $summary = json_decode((string) ($export->disclosure_summary ?? ''), true);
        if (is_array($summary) && ! empty($summary['included_unpublished'])) {
            abort(403, 'This bundle includes unpublished records and cannot be served through a public share link.');
        }
        if ($refusal = app(\AhgPortableExport\Services\ReleaseGate::class)->shareRefusal($export)) {
            abort(403, $refusal);
        }

        // Count the download before streaming, so a mid-stream abort still counts
        // against the cap (fail-safe toward fewer, not more, downloads).
        DB::table('portable_export_share_token')->where('id', $share->id)->update([
            'download_count' => (int) $share->download_count + 1,
            'updated_at' => now(),
        ]);

        return $this->serveBundle($export);
    }

    /**
     * Stream a completed export bundle, honouring its destination: a staged
     * uncompressed dir is zipped on the fly (ZIP64, no second copy), a server
     * 'folder' export points the operator at the path, and a prebuilt zip is sent
     * as a file. Shared by the admin download() and the public share().
     */
    private function serveBundle(object $export)
    {
        $destination = (string) ($export->destination ?? 'zip');

        // 'download' - the bundle is staged uncompressed; stream it as a ZIP64 on
        // the fly (the zip CLI handles >4 GB natively, and no second full copy is
        // ever written to the server disk). Lands in the browser Downloads.
        if ($destination === 'download' && is_dir($export->output_path)) {
            $bundleDir = $export->output_path;
            $name = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $export->title).'-'.$export->id.'.zip';

            return response()->streamDownload(function () use ($bundleDir) {
                @set_time_limit(0);
                $ph = popen('cd '.escapeshellarg($bundleDir).' && zip -r -q - .', 'r');
                if ($ph !== false) {
                    while (! feof($ph)) {
                        echo fread($ph, 262144);
                        @ob_flush();
                        @flush();
                    }
                    pclose($ph);
                }
            }, $name, ['Content-Type' => 'application/zip']);
        }

        // 'folder' - an uncompressed directory on an operator drive; nothing to
        // stream, point the operator at the path.
        if (is_dir($export->output_path)) {
            return redirect()->route('portable-export.index')
                ->with('info', 'This export was written to a folder on the server: '.$export->output_path);
        }

        return response()->download($export->output_path);
    }

    // ── API endpoints used by the wizard JS ─────────────────────────

    public function apiStart(Request $request): JsonResponse
    {
        if (! $this->settingBool('portable_export_enabled', true)) {
            return response()->json(['success' => false, 'error' => 'Portable Export is disabled.'], 403);
        }

        $data = $request->all();
        $title = $data['title'] ?? 'Untitled Export';
        $scope = $data['scope_type'] ?? $data['scope'] ?? 'all';
        // When the payload omits 'mode' we use the install default
        // (portable_export_default_mode); same for culture + the include_*
        // flags. This honours operator-set policy without forcing the
        // wizard JS to repeat every default in its POST body.
        $mode = $data['mode'] ?? (string) $this->setting('portable_export_default_mode', 'read_only');
        $culture = $data['culture'] ?? (string) $this->setting('portable_export_default_culture', app()->getLocale());

        // GHSA-fqxh-fv8c-mq23: the worker runs without a tenant, so a
        // tenant-scoped caller's scope is pinned here to their own records.
        if (($tenantRepo = \AhgCore\Support\TenantScope::getActiveRepoId()) !== null) {
            if ($scope === 'all') {
                [$scope, $data['repository_id']] = ['repository', $tenantRepo];
            }
            $refs = $scope === 'fonds' ? [$data['scope_slug'] ?? ''] : ($scope === 'clipboard' ? (array) ($data['scope_items'] ?? []) : []);
            $ids = collect($refs)->map(fn ($ref) => ctype_digit((string) $ref) ? (int) $ref : (int) \AhgCore\Models\Slug::idFor((string) $ref));
            // Audit H-27: only the chosen ids are checked, not a list of every out-of-tenant record.
            $foreign = $ids->contains(fn ($id) => ! $id) || \AhgCore\Support\TenantScope::outsideAmong($ids->all()) !== [];
            if ($tenantRepo < 0 || $foreign || ($scope === 'repository' && (int) ($data['repository_id'] ?? 0) !== $tenantRepo)) {
                return response()->json(['success' => false, 'error' => 'That scope includes records outside your organisation.'], 403);
            }
        }

        $includeMasters = array_key_exists('include_masters', $data) ? ! empty($data['include_masters']) : $this->settingBool('portable_export_include_masters', false);
        $includeThumbnails = array_key_exists('include_thumbnails', $data) ? ! empty($data['include_thumbnails']) : $this->settingBool('portable_export_include_thumbnails', true);
        $includeReferences = array_key_exists('include_references', $data) ? ! empty($data['include_references']) : $this->settingBool('portable_export_include_references', true);
        $includeObjects = array_key_exists('include_objects', $data) ? ! empty($data['include_objects']) : $this->settingBool('portable_export_include_objects', true);

        if (! Schema::hasTable('portable_export')) {
            return response()->json([
                'success' => false,
                'error' => 'portable_export table does not exist - install the package schema first.',
            ], 500);
        }

        // Pre-build size gate. portable_export_max_size_mb caps the bundle
        // estimate so a runaway scope (e.g. 'all' on a 200k-IO install) can't
        // queue a multi-hour export that fills the disk. The estimator is the
        // same heuristic apiEstimate uses; honest limit, not a hard guarantee.
        // Export destination: 'zip' (downloadable ZIP) or 'folder' (dump the
        // uncompressed bundle straight to an operator-chosen directory / mounted
        // drive - for collections too large for a ZIP). Admin-only surface, but
        // the folder path is still validated as an existing writable directory.
        $destination = in_array(($data['destination'] ?? 'zip'), ['zip', 'folder', 'download'], true)
            ? $data['destination'] : 'zip';
        $destinationPath = null;
        if ($destination === 'folder') {
            $destinationPath = rtrim(trim((string) ($data['destination_path'] ?? '')), '/');
            if ($destinationPath === '' || ! is_dir($destinationPath) || ! is_writable($destinationPath)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Folder destination needs an existing, writable directory on the server (e.g. a mounted drive).',
                ], 422);
            }
        }

        // The pre-build size cap applies to ZIP exports only - folder dumps are
        // for collections that deliberately exceed the ZIP-friendly size.
        $maxMb = (int) $this->setting('portable_export_max_size_mb', 2048);
        if ($destination === 'zip' && $maxMb > 0) {
            $estMb = $this->estimateBundleSizeMb($scope, (int) ($data['repository_id'] ?? 0), $data['scope_slug'] ?? null);
            if ($estMb > $maxMb) {
                return response()->json([
                    'success' => false,
                    'error' => sprintf(
                        'Estimated bundle size %s MB exceeds configured limit of %d MB. Narrow the scope or raise portable_export_max_size_mb.',
                        number_format($estMb, 1),
                        $maxMb
                    ),
                    'estimated_mb' => $estMb,
                    'max_size_mb' => $maxMb,
                ], 413);
            }
        }

        // scope_items: optional list of slugs (or ids). Used by:
        //   - clipboard scope: caller passes the clipboard's items (slugs)
        //   - archive mode: caller passes entity_types to include
        // Stored as JSON in scope_items so the worker can read both shapes
        // without us adding a new column. The legacy entity_types form key
        // is folded into the same JSON for backwards compat.
        $scopeItems = null;
        if (! empty($data['scope_items']) && is_array($data['scope_items'])) {
            $scopeItems = ['items' => array_values(array_filter(array_map('strval', $data['scope_items'])))];
        }
        if (! empty($data['entity_types'])) {
            $scopeItems = $scopeItems ?? [];
            $scopeItems['entity_types'] = is_array($data['entity_types']) ? $data['entity_types'] : preg_split('/[\s,]+/', (string) $data['entity_types'], -1, PREG_SPLIT_NO_EMPTY);
        }

        $id = DB::table('portable_export')->insertGetId([
            'user_id' => auth()->id() ?? 0,
            'title' => $title,
            'scope_type' => $scope,
            'scope_repository_id' => $data['repository_id'] ?? null,
            'scope_slug' => $data['scope_slug'] ?? null,
            'scope_items' => $scopeItems !== null ? json_encode($scopeItems) : null,
            'mode' => $mode,
            'destination' => $destination,
            'destination_path' => $destinationPath,
            'culture' => $culture,
            'include_masters' => $includeMasters,
            'include_thumbnails' => $includeThumbnails,
            'include_references' => $includeReferences,
            'branding' => json_encode([
                'title' => $data['branding_title'] ?? null,
                'subtitle' => $data['branding_subtitle'] ?? null,
                'footer' => $data['branding_footer'] ?? null,
            ]),
            'status' => 'pending',
            'progress' => 0,
            'created_at' => now(),
        ]);

        // Dispatch the bundler worker so the row gets picked up immediately.
        // Best-effort: if the queue dispatch fails the row still exists for
        // the daily cron sweep to pick up later.
        try {
            \Illuminate\Support\Facades\Artisan::queue('ahg:portable-export-worker', ['--id' => $id]);
        } catch (\Throwable $e) {
            \Log::warning('apiStart could not queue worker: '.$e->getMessage(), ['export_id' => $id]);
        }

        return response()->json([
            'success' => true,
            'export_id' => $id,
            'message' => 'Export queued.',
        ]);
    }

    /** Shared estimator used by apiEstimate + apiStart's max_size_mb gate. */
    private function estimateBundleSizeMb(string $scope, int $repoId, ?string $slug): float
    {
        $ioQuery = DB::table('information_object')->where('id', '!=', 1);
        if ($scope === 'repository' && $repoId) {
            $ioQuery->where('repository_id', $repoId);
        }
        if ($scope === 'fonds' && $slug) {
            $ancestor = DB::table('information_object as io')
                ->join('slug', 'io.id', '=', 'slug.object_id')
                ->where('slug.slug', $slug)
                ->select('io.id')
                ->first();
            if ($ancestor) {
                app(\AhgCore\Services\HierarchyQueryService::class)->scopeDescendants($ioQuery, 'information_object', (int) $ancestor->id, 'id', true); // heratio#1541
            }
        }
        // Note: clipboard scope deferred here - apiStart caps it later via
        // explicit slug count, which is small enough that the heuristic
        // doesn't matter.
        $descriptions = (clone $ioQuery)->count();
        $digitalObjects = DB::table('digital_object')->count();
        // Same coefficients as apiEstimate (5KB per IO record, 250KB per DO).
        $estBytes = $descriptions * 5_000 + $digitalObjects * 250_000;

        return $estBytes / 1048576;
    }

    public function apiProgress(Request $request): JsonResponse
    {
        $id = (int) $request->query('id');
        if (! $id || ! Schema::hasTable('portable_export')) {
            return response()->json(['status' => 'unknown']);
        }
        $row = DB::table('portable_export')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['status' => 'unknown']);
        }

        return response()->json([
            'status' => $row->status,
            'progress' => (int) ($row->progress ?? 0),
            'output_size' => (int) ($row->output_size ?? 0),
            'total_descriptions' => (int) ($row->total_descriptions ?? 0),
            'total_objects' => (int) ($row->total_objects ?? 0),
            'error_message' => $row->error_message ?? null,
        ]);
    }

    public function apiEstimate(Request $request): JsonResponse
    {
        $scope = $request->query('scope_type', 'all');
        $repoId = (int) $request->query('repository_id');
        $slug = $request->query('scope_slug');

        $ioQuery = DB::table('information_object')->where('id', '!=', 1);
        if ($scope === 'repository' && $repoId) {
            $ioQuery->where('repository_id', $repoId);
        }
        if ($scope === 'fonds' && $slug) {
            $ancestor = DB::table('information_object as io')
                ->join('slug', 'io.id', '=', 'slug.object_id')
                ->where('slug.slug', $slug)
                ->select('io.id')
                ->first();
            if ($ancestor) {
                app(\AhgCore\Services\HierarchyQueryService::class)->scopeDescendants($ioQuery, 'information_object', (int) $ancestor->id, 'id', true); // heratio#1541
            }
        }

        $descriptions = (clone $ioQuery)->count();
        $authorities = DB::table('actor')->count();
        $taxonomies = DB::table('taxonomy')->count();
        $accessions = DB::table('accession')->count();
        $physicalObjects = DB::table('physical_object')->count();
        $digitalObjects = DB::table('digital_object')->count();
        $repositories = DB::table('repository')->count();

        $estBytes = $descriptions * 5_000 + $digitalObjects * 250_000;
        $estMb = $estBytes / 1048576;
        $estSize = $estMb >= 1024 ? round($estMb / 1024, 1).' GB' : round($estMb, 1).' MB';
        $estDuration = max(1, (int) round($descriptions / 200 + $digitalObjects / 100));

        return response()->json([
            'descriptions' => $descriptions,
            'authorities' => $authorities,
            'taxonomies' => $taxonomies,
            'accessions' => $accessions,
            'physical_objects' => $physicalObjects,
            'repositories' => $repositories,
            'digital_objects' => ['count' => $digitalObjects],
            'estimated_package_size' => $estSize,
            'estimated_duration_minutes' => $estDuration,
        ]);
    }

    public function apiFondsSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $culture = app()->getLocale();
        $results = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->where('io.parent_id', 1) // top-level fonds/collections
            ->tap(fn ($w) => \AhgCore\Support\TenantScope::apply($w, 'io.repository_id')) // GHSA-fqxh-fv8c-mq23
            ->where(function ($w) use ($q) {
                $w->where(I18nFallback::col('ioi', 'title'), 'LIKE', '%'.$q.'%')
                    ->orWhere('io.identifier', 'LIKE', '%'.$q.'%');
            })
            ->select([I18nFallback::col('ioi', 'title', 'title'), 'io.identifier', 'slug.slug'])
            ->limit(15)
            ->get();

        return response()->json(['results' => $results]);
    }

    public function apiDelete(Request $request): JsonResponse
    {
        $id = (int) $request->input('id');
        if (! $id || ! Schema::hasTable('portable_export')) {
            return response()->json(['success' => false, 'error' => 'Not found'], 404);
        }
        $row = DB::table('portable_export')->where('id', $id)->first();
        if ($row && ! empty($row->output_path) && file_exists($row->output_path)) {
            @unlink($row->output_path);
        }
        DB::table('portable_export')->where('id', $id)->delete();

        return response()->json(['success' => true]);
    }

    public function apiToken(Request $request): JsonResponse
    {
        $id = (int) $request->input('id');
        if (! $id) {
            return response()->json(['success' => false, 'error' => 'Missing id'], 400);
        }

        $export = Schema::hasTable('portable_export')
            ? DB::table('portable_export')->where('id', $id)->first() : null;
        if (! $export) {
            return response()->json(['success' => false, 'error' => 'Export not found'], 404);
        }

        // #1357 - a public share link may only be minted for a published-only
        // bundle. If the operator built it with the include-drafts override,
        // refuse (the authenticated admin download link is still available).
        $summary = json_decode((string) ($export->disclosure_summary ?? ''), true);
        if (is_array($summary) && ! empty($summary['included_unpublished'])) {
            return response()->json(['success' => false,
                'error' => 'This bundle includes unpublished records, so a public share link is not allowed. Re-export it published-only to share.'], 422);
        }
        if (($export->status ?? '') === 'complete' && ($refusal = app(\AhgPortableExport\Services\ReleaseGate::class)->shareRefusal($export))) {
            return response()->json(['success' => false, 'error' => $refusal], 422);
        }
        if (! Schema::hasTable('portable_export_share_token')) {
            return response()->json(['success' => false,
                'error' => 'Share links are unavailable (token store missing - run migrations).'], 503);
        }

        $token = bin2hex(random_bytes(16));
        $expiresHours = (int) $request->input('expires_hours', 168);
        $maxDownloads = $request->input('max_downloads');

        DB::table('portable_export_share_token')->insert([
            'export_id' => $id,
            'token' => $token,
            'expires_at' => now()->addHours($expiresHours),
            'max_downloads' => $maxDownloads ?: null,
            'download_count' => 0,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'download_url' => url('/portable-export/share/'.$token),
        ]);
    }
}
