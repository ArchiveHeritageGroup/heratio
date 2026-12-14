<?php

/**
 * ExhibitionSpaceController - exhibition spaces: list, browse, show, create, edit, delete, RiC sync, 3D builder, peer scenes, remote placement, plan, wayfinding, catalogue, IIIF manifest, scene export and JSON-LD
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Http\Request;

/**
 * exhibition spaces: list, browse, show, create, edit, delete, RiC sync, 3D builder, peer scenes, remote placement, plan, wayfinding, catalogue, IIIF manifest, scene export and JSON-LD
 *
 * Split out of ExhibitionSpaceController (shared code in ExhibitionSpaceControllerBase).
 */
class ExhibitionSpaceController extends ExhibitionSpaceControllerBase
{
    /**
     * Public "Explore our exhibitions" landing (heratio#exhibitions-index): one
     * page that lists every public exhibition space so a visitor can find them all
     * in one place (until now each space was only reachable by its own URL). For
     * each space it offers the visitor-facing actions - walk through, find your way
     * (wayfinding) and take the catalogue. Read-only and resilient: a missing table
     * degrades to a dignified empty state rather than a 500.
     */
    public function index()
    {
        $spaces = [];
        try {
            $spaces = $this->service->listPublic();
        } catch (\Throwable $e) {
            $spaces = [];
        }

        // Gate each action by route existence so a feature that is not wired in a
        // given install can never produce a dead link.
        $links = [
            'walkthrough' => \Illuminate\Support\Facades\Route::has('exhibition-space.walkthrough'),
            'wayfinding' => \Illuminate\Support\Facades\Route::has('exhibition-space.wayfinding'),
            'catalogue' => \Illuminate\Support\Facades\Route::has('exhibition-space.catalogue'),
        ];

        return view('ahg-exhibition::exhibition-space.index', [
            'spaces' => $spaces,
            'links' => $links,
        ]);
    }

    public function browse(Request $request)
    {
        $search = trim((string) $request->input('subquery', ''));
        $pager = $this->service->browse($search, 25);

        return view('ahg-exhibition::exhibition-space.browse', [
            'pager' => $pager,
            'search' => $search,
        ]);
    }

    public function show(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.show', [
            'space' => $space,
            'placements' => $this->service->getPlacements((int) $space->id),
            'spaceTypes' => \AhgExhibition\Services\ExhibitionVocabulary::spaceTypes(),
            'capacityUnits' => \AhgExhibition\Services\ExhibitionVocabulary::capacityUnits(),
        ]);
    }

    public function create()
    {
        return view('ahg-exhibition::exhibition-space.edit', [
            'space' => null,
            'spaceTypes' => \AhgExhibition\Services\ExhibitionVocabulary::spaceTypes(),
            'capacityUnits' => \AhgExhibition\Services\ExhibitionVocabulary::capacityUnits(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        try {
            $id = $this->service->create($validated);
            $space = $this->service->getById($id);

            return redirect()->route('exhibition-space.show', ['slug' => $space->slug])
                ->with('success', __('Exhibition space created.'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['name' => $e->getMessage()])->withInput();
        }
    }

    public function edit(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.edit', [
            'space' => $space,
            'spaceTypes' => \AhgExhibition\Services\ExhibitionVocabulary::spaceTypes(),
            'capacityUnits' => \AhgExhibition\Services\ExhibitionVocabulary::capacityUnits(),
        ]);
    }

    public function update(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $validated = $this->validated($request);
        $this->service->update((int) $space->id, $validated);

        return redirect()->route('exhibition-space.show', ['slug' => $space->slug])
            ->with('success', __('Exhibition space updated.'));
    }

    /** heratio#1195 - publish this space into the RiC graph as a rico:Activity + link its objects. */
    public function syncRic(string $slug, \AhgExhibition\Services\ExhibitionRicService $ric)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $r = $ric->syncSpace($space);
        if (! $r['ok']) {
            return back()->with('error', $r['error'] ?: 'Could not publish to the RiC graph.');
        }
        $msg = "Published to the RiC graph as an Activity. Linked {$r['linked']} object(s)"
            .($r['already'] ? ", {$r['already']} already linked" : '').'.';
        // heratio#1218 - surface the richer relations (participant / venue / date) when emitted.
        $extra = [];
        if (! empty($r['participants'])) {
            $extra[] = "{$r['participants']} participant(s)";
        }
        if (! empty($r['venues'])) {
            $extra[] = 'venue (took place at)';
        }
        if (! empty($r['dated'])) {
            $extra[] = 'date';
        }
        if ($extra) {
            $msg .= ' Added '.implode(', ', $extra).'.';
        }

        return back()->with('success', $msg);
    }

    public function confirmDelete(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $placementCount = count($this->service->getPlacements((int) $space->id));

        return view('ahg-exhibition::exhibition-space.delete', [
            'space' => $space,
            'placementCount' => $placementCount,
            'openingCount' => \Illuminate\Support\Facades\DB::table('ahg_exhibition_event')->where('exhibition_space_id', $space->id)->count(),
        ]);
    }

    public function destroy(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        try {
            $this->service->delete((int) $space->id);

            return redirect()->route('exhibition-space.browse')->with('success', __('Exhibition space deleted.'));
        } catch (\RuntimeException $e) {
            return redirect()->route('exhibition-space.show', ['slug' => $slug])->with('error', $e->getMessage());
        }
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'space_type' => 'nullable|string|max:20',
            'capacity_value' => 'nullable|numeric|min:0',
            'capacity_unit' => 'nullable|string|max:20',
            'building' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:50',
            'lighting_lux_target' => 'nullable|numeric|min:0|max:999999',
            'notes' => 'nullable|string|max:65000',
            'room_w' => 'nullable|numeric|min:1|max:200',
            'room_d' => 'nullable|numeric|min:1|max:200',
            'room_h' => 'nullable|numeric|min:1|max:30',
            'building_id' => 'nullable|string|max:64',
            'building_seq' => 'nullable|integer|min:0',
        ]);

        return $request->only([
            'name', 'space_type', 'building', 'floor',
            'capacity_value', 'capacity_unit',
            'lighting_lux_target', 'notes',
            'room_w', 'room_d', 'room_h', 'building_id', 'building_seq',
        ]);
    }

    // ===================================================================
    // Digital twin - virtual collection builder (heratio#1138, Phase 1)
    // ===================================================================

    public function builder(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        // Layout of sibling rooms so the builder can show doorways where this room
        // adjoins another (auto-openings the walkthrough cuts between adjacent rooms).
        $building = $this->service->getWalkthroughBuilding($space);
        $layout = null;
        if (! empty($building['plan_mode'])) {
            $self = null; $selfFloor = 0; $rects = [];
            foreach ($building['rooms'] as $r) {
                $rects[] = ['x' => $r['x_offset'], 'z' => $r['z_offset'], 'w' => $r['w'], 'd' => $r['d'], 'name' => $r['name'], 'id' => (int) $r['id'], 'floor' => (int) ($r['floor'] ?? 0)];
                if ((int) $r['id'] === (int) $space->id) { $selfFloor = (int) ($r['floor'] ?? 0); }
            }
            $others = [];
            foreach ($rects as $rect) {
                if ($rect['id'] === (int) $space->id) { $self = $rect; }
                elseif ($rect['floor'] === $selfFloor) { $others[] = $rect; }   // same-floor neighbours only (auto-doorways are per-floor)
            }
            if ($self) { $layout = ['self' => $self, 'others' => $others]; }
        }

        return view('ahg-exhibition::exhibition-space.builder', [
            'space' => $space,
            'placements' => $this->service->getPlacementsForBuilder((int) $space->id),
            'capacityUnits' => \AhgExhibition\Services\ExhibitionVocabulary::capacityUnits(),
            'walls' => $this->service->getWalls((int) $space->id),
            'doors' => $this->service->getDoors((int) $space->id),
            'windows' => $this->service->getWindows((int) $space->id),   // #1172 wall-view
            'shape' => $this->service->getShape((int) $space->id),
            'wallImages' => $this->service->getWallImages((int) $space->id),   // #wall-pictures per-edge overrides
            'furniture' => $this->service->getFurniture((int) $space->id),   // furniture & fittings picker
            'furnitureKinds' => ExhibitionSpaceService::FURNITURE_KINDS,
            'furnitureAssets' => $this->service->listFurnitureAssets(),   // uploaded custom furniture library

            'layout' => $layout,
            'guidedTour' => $this->service->getGuidedTour($space),   // authored audio tour stops
            'tourObjects' => $this->service->buildingTourObjects($space),   // building-wide objects for the tour picker
            'peers' => $this->activeScenePeers(),   // #1277 federated twin: peers a curator can borrow an object from
        ]);
    }

    /**
     * heratio#1277 - active federation peers a curator can borrow exhibition objects from.
     * Resilient: a missing federation module / table degrades to an empty list (the builder
     * just hides the "Borrow from peer" action) rather than 500-ing the whole builder.
     *
     * @return array<int,array{id:int,name:string,base_url:string}>
     */
    private function activeScenePeers(): array
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('federation_peer')) {
                return [];
            }

            return \Illuminate\Support\Facades\DB::table('federation_peer')
                ->where('is_active', 1)
                ->orderBy('name')
                ->get(['id', 'name', 'base_url', 'config'])
                ->map(function ($p) {
                    $cfg = json_decode((string) ($p->config ?? ''), true) ?: [];
                    // The OAI base_url may not be the public site root; prefer an explicit
                    // scene_base_url in the peer config when present.
                    $base = trim((string) ($cfg['scene_base_url'] ?? '')) ?: trim((string) $p->base_url);

                    return ['id' => (int) $p->id, 'name' => (string) $p->name, 'base_url' => $base];
                })
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * heratio#1277 + F3 federation twin (heratio#1246 on epic #1313) - fetch +
     * verify + normalise a peer institution's exhibition scene.json for the
     * builder "Borrow from peer" picker.
     *
     * The fetch now runs through the federation backbone (RemoteSceneFetchService
     * -> FederationClient SSRF-guard + cache + rate-limit -> FederationVerifier
     * signature verify + TOFU key-pin), and the borrow is GOVERNED:
     *
     *   - federation_enabled + peerAllowedFor(base, 'exhibition') gate which peer
     *     scenes may be borrowed at all (F2 governance, surface-scoped).
     *   - federation_require_verified (T2): when ON, an unsigned / unverified peer
     *     scene is refused (objects withheld, flagged); when OFF, it is returned
     *     but every object carries verified=false so the UI can badge it.
     *
     * Resilient: federation module absent -> graceful "not installed" response;
     * never throws to the client (always HTTP 200 + ok flag).
     */
    public function peerScene(Request $request, string $slug)
    {
        $request->validate([
            'peer_id' => 'nullable|integer|min:1',
            'base_url' => 'nullable|string|max:500',
            'scene_slug' => 'required|string|max:255',
        ]);

        if (! class_exists(\AhgFederation\Services\RemoteSceneFetchService::class)) {
            return response()->json(['ok' => false, 'error' => 'Federation module is not installed.', 'objects' => []]);
        }

        $base = trim((string) $request->input('base_url', ''));
        $apiKey = null;
        $peerId = (int) $request->input('peer_id', 0);
        if ($peerId > 0) {
            $peer = \Illuminate\Support\Facades\DB::table('federation_peer')->where('id', $peerId)->first();
            if ($peer) {
                $cfg = json_decode((string) ($peer->config ?? ''), true) ?: [];
                $base = trim((string) ($cfg['scene_base_url'] ?? '')) ?: ($base !== '' ? $base : trim((string) $peer->base_url));
                $apiKey = $peer->api_key ?: null;
            }
        }

        if ($base === '' || ! preg_match('~^https?://~i', $base)) {
            return response()->json(['ok' => false, 'error' => 'A valid peer base URL is required.', 'objects' => []]);
        }

        // ---- Governance gate (F2): is this peer federation-enabled AND allowed
        // for the 'exhibition' surface? Fail-soft: when the governance service is
        // absent, fall back to today's behaviour (allow). ----
        $governance = null;
        $requireVerified = false;
        if (class_exists(\AhgFederation\Services\FederationGovernance::class)) {
            try {
                $governance = new \AhgFederation\Services\FederationGovernance();
                $verdict = $governance->peerAllowedFor($base, 'exhibition', true);
                if (! ($verdict['allowed'] ?? true)) {
                    return response()->json([
                        'ok' => false,
                        'error' => 'This peer is not enabled for exhibition borrowing: '.($verdict['reason'] ?? 'not allowed'),
                        'objects' => [],
                    ]);
                }
                $requireVerified = $governance->requireVerified();
            } catch (\Throwable $e) {
                $governance = null;
            }
        }

        $result = (new \AhgFederation\Services\RemoteSceneFetchService)
            ->fetchScene($base, (string) $request->input('scene_slug'), $apiKey);

        // ---- Require-verified policy (T2): when ON, an unverified borrowed scene
        // may not be placed; we withhold its objects and flag why. When OFF, we
        // return everything but leave verified=false on each object so the builder
        // badges it (consistent with the #1205/#1210 'unverified' treatment). ----
        $result['require_verified'] = $requireVerified;
        if ($requireVerified && ($result['ok'] ?? false) && ! ($result['verified'] ?? false)) {
            $result['objects'] = [];
            $result['blocked_unverified'] = true;
            $result['notice'] = 'This peer scene is not cryptographically verified and federation_require_verified is ON, so its objects cannot be borrowed. Ask the peer to sign its scene export, or turn the policy off to borrow with an unverified flag.';
        } elseif (($result['ok'] ?? false) && ! ($result['verified'] ?? false)) {
            $result['notice'] = 'This peer scene is not cryptographically verified - borrowed objects will be flagged as unverified.';
        }

        return response()->json($result);
    }

    /**
     * heratio#1277 - borrow a single peer object into this space as a read-only remote placement.
     * Accepts the normalised remote object as a JSON string (as returned by peerScene) plus the
     * provenance link (remote_peer_id / remote_ref). Local catalogue is never touched.
     */
    public function placeRemote(Request $request, string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }
        $request->validate([
            'remote_payload' => 'required|string',
            'remote_peer_id' => 'nullable|integer|min:1',
            'remote_ref' => 'nullable|string|max:255',
        ]);

        // F3 federation twin (heratio#1246) require-verified policy (T2), enforced
        // server-side as defence in depth: even if a client re-POSTs a withheld
        // unverified payload, an unverified borrowed scene cannot be placed while
        // federation_require_verified is ON. Fail-soft: no governance service ->
        // today's behaviour.
        if (class_exists(\AhgFederation\Services\FederationGovernance::class)) {
            try {
                if ((new \AhgFederation\Services\FederationGovernance())->requireVerified()) {
                    $decoded = json_decode((string) $request->input('remote_payload'), true);
                    $isVerified = is_array($decoded) && ! empty($decoded['verified']);
                    if (! $isVerified) {
                        $msg = 'This borrowed object is not cryptographically verified and federation_require_verified is ON, so it cannot be placed.';
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json(['ok' => false, 'error' => $msg], 422);
                        }

                        return back()->with('error', $msg);
                    }
                }
            } catch (\Throwable $e) {
                // Fail-soft: do not block a borrow because the policy check errored.
            }
        }

        try {
            $placement = $this->service->placeRemotePlacement([
                'exhibition_space_id' => (int) $space->id,
                'remote_peer_id' => $request->input('remote_peer_id'),
                'remote_ref' => $request->input('remote_ref'),
                'remote_payload' => $request->input('remote_payload'),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['ok' => true, 'placement' => $placement]);
            }

            return redirect()->route('exhibition-space.builder', ['slug' => $slug])
                ->with('success', __('Borrowed object added.'));
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ===================================================================
    // Building plan editor (#1143) - arrange rooms on a blueprint
    // ===================================================================

    public function plan(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return view('ahg-exhibition::exhibition-space.plan', [
            'space' => $space,
            'plan' => $this->service->getBuildingPlan($space),
        ]);
    }

    // ===================================================================
    // Wayfinding floor plan + directory (#1217) - first slice of the
    // building-scale museum twin. A read-only 2D top-down "you are here /
    // take me to X" plan: rooms/zones as blocks, each placed object as a
    // labelled dot, plus a searchable directory that deep-links into the
    // 3D walkthrough. Public, like the walkthrough it feeds into.
    // ===================================================================

    public function wayfinding(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        // The whole building (every sibling room sharing building_id), each room
        // carrying its world rect (x_offset/z_offset/w/d) + its placed objects.
        // Guard the assembly so a schema/data hiccup degrades to an empty plan
        // rather than a 500.
        $building = ['rooms' => [], 'min_x' => 0, 'max_x' => 0, 'min_z' => 0, 'max_z' => 0];
        try {
            $building = $this->service->getWalkthroughBuilding($space) ?: $building;
        } catch (\Throwable $e) {
            $building = ['rooms' => [], 'min_x' => 0, 'max_x' => 0, 'min_z' => 0, 'max_z' => 0];
        }

        $plan = $this->buildWayfindingPlan($space, $building);

        return view('ahg-exhibition::exhibition-space.wayfinding', [
            'space' => $space,
            'plan' => $plan,
        ]);
    }

    /**
     * Printable / PDF-ready exhibition catalogue (the classic museum deliverable).
     * Read-only and public, like the walkthrough / wayfinding pages. Resolves the
     * space, then its placed objects in reading order - each with title, best-effort
     * creator + date, the wall text / caption, a display image and the record link
     * (all via ExhibitionSpaceService, sharing the walkthrough's media + wall-text
     * resolution). A space with no objects degrades to a dignified empty catalogue
     * rather than a 500; the entry assembly is guarded for the same reason.
     */
    public function catalogue(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        $catalogue = ['entries' => [], 'sections' => [], 'has_sections' => false];
        try {
            $catalogue = $this->service->getCatalogueEntries((int) $space->id) ?: $catalogue;
        } catch (\Throwable $e) {
            $catalogue = ['entries' => [], 'sections' => [], 'has_sections' => false];
        }

        return view('ahg-exhibition::exhibition-space.catalogue', [
            'space' => $space,
            'entries' => $catalogue['entries'],
            'sections' => $catalogue['sections'],
            'hasSections' => $catalogue['has_sections'],
            'cspNonce' => app()->bound('csp-nonce') ? (string) app('csp-nonce') : '',
        ]);
    }

    /**
     * Derive a normalised 2D top-down layout from the building's room rects +
     * each room's object placements. Output is render-ready (SVG viewport coords
     * already scaled), so the Blade view is a thin renderer with no geometry.
     *
     * Geometry: rooms come from getWalkthroughBuilding() in world metres
     * (x_offset/z_offset = top-left, w x d = footprint). An object's world point
     * is room_offset + placement_fraction * room_dimension (pos_x along width,
     * pos_y along depth - the same convention the walkthrough/builder use). We take
     * the bounding box of every room rect (and any positioned object), then scale
     * it to fit a fixed SVG viewport with a margin. Objects with no usable
     * coordinate fall back to a tidy grid laid out under the plan.
     *
     * @param  array<string,mixed>  $building
     * @return array<string,mixed>
     */
    private function buildWayfindingPlan(object $space, array $building): array
    {
        $VIEW_W = 900.0;   // SVG viewport (the view scales it responsively)
        $VIEW_H = 620.0;
        $PAD = 28.0;       // inner margin (px) so labels near the edge are not clipped

        // Stable palette for wall/zone grouping (cycled).
        $palette = ['#0d6efd', '#198754', '#dc3545', '#fd7e14', '#6f42c1', '#0dcaf0', '#d63384', '#20c997'];
        $zoneColors = [];
        $zoneColor = function (?string $zone) use (&$zoneColors, $palette): string {
            $key = ($zone === null || $zone === '') ? '_floor' : strtolower($zone);
            if (! isset($zoneColors[$key])) {
                $zoneColors[$key] = $palette[count($zoneColors) % count($palette)];
            }

            return $zoneColors[$key];
        };
        $zoneLabel = fn (?string $zone): string => $this->service->zoneLabel($zone);

        $rooms = is_array($building['rooms'] ?? null) ? $building['rooms'] : [];

        // ---- Bounding box of the building (world metres) ----
        $minX = $building['min_x'] ?? null;
        $maxX = $building['max_x'] ?? null;
        $minZ = $building['min_z'] ?? null;
        $maxZ = $building['max_z'] ?? null;
        // Recompute from room rects if the building did not supply a usable box
        // (keeps a single-room space and an ungrouped space both well-framed).
        if (! is_numeric($minX) || ! is_numeric($maxX) || $maxX <= $minX) {
            $minX = $minZ = INF;
            $maxX = $maxZ = -INF;
            foreach ($rooms as $r) {
                $x = (float) ($r['x_offset'] ?? 0);
                $z = (float) ($r['z_offset'] ?? 0);
                $w = max(0.1, (float) ($r['w'] ?? 1));
                $d = max(0.1, (float) ($r['d'] ?? 1));
                $minX = min($minX, $x);
                $maxX = max($maxX, $x + $w);
                $minZ = min($minZ, $z);
                $maxZ = max($maxZ, $z + $d);
            }
        }
        if (! is_finite((float) $minX) || ! is_finite((float) $maxX) || $maxX <= $minX) {
            // No rooms / no geometry at all: a unit box so the scale math is safe.
            $minX = 0.0;
            $maxX = 1.0;
            $minZ = 0.0;
            $maxZ = 1.0;
        }
        $spanX = max(0.001, (float) $maxX - (float) $minX);
        $spanZ = max(0.001, (float) $maxZ - (float) $minZ);
        $scale = min(($VIEW_W - 2 * $PAD) / $spanX, ($VIEW_H - 2 * $PAD) / $spanZ);
        // Centre the plan in the viewport.
        $offX = $PAD + (($VIEW_W - 2 * $PAD) - $spanX * $scale) / 2;
        $offZ = $PAD + (($VIEW_H - 2 * $PAD) - $spanZ * $scale) / 2;
        $px = fn (float $worldX): float => $offX + ($worldX - (float) $minX) * $scale;
        $pz = fn (float $worldZ): float => $offZ + ($worldZ - (float) $minZ) * $scale;

        // ---- Rooms as blocks + their object dots ----
        $svgRooms = [];
        $directory = [];   // flat searchable list (positioned + unpositioned)
        $dots = [];        // positioned object dots (id keyed for highlight)
        $unpositioned = []; // objects without usable coordinates

        foreach ($rooms as $ri => $r) {
            $rx = (float) ($r['x_offset'] ?? 0);
            $rz = (float) ($r['z_offset'] ?? 0);
            $rw = max(0.1, (float) ($r['w'] ?? 1));
            $rd = max(0.1, (float) ($r['d'] ?? 1));
            $roomName = (string) ($r['name'] ?? ('Room '.($ri + 1)));
            $svgRooms[] = [
                'name' => $roomName,
                'is_current' => ! empty($r['is_current']),
                'floor' => (int) ($r['floor'] ?? 0),
                'x' => round($px($rx), 1),
                'y' => round($pz($rz), 1),
                'w' => round($rw * $scale, 1),
                'h' => round($rd * $scale, 1),
                'cx' => round($px($rx + $rw / 2), 1),
                'cy' => round($pz($rz + $rd / 2), 1),
            ];

            $stops = is_array($r['stops'] ?? null) ? $r['stops'] : [];
            foreach ($stops as $s) {
                $ioId = (int) ($s['information_object_id'] ?? 0);
                $title = (string) ($s['title'] ?? ('#'.$ioId));
                $zone = $s['wall_or_zone'] ?? null;
                $entry = [
                    'dot_id' => 'd'.count($directory),
                    'io_id' => $ioId,
                    'title' => $title,
                    'room' => $roomName,
                    'zone' => $zone,
                    'zone_label' => $zoneLabel($zone),
                    'color' => $zoneColor($zone),
                    'record_url' => $s['record_url'] ?? null,
                    'positioned' => false,
                    'x' => null,
                    'y' => null,
                ];

                $fx = $s['pos_x'] ?? null;
                $fy = $s['pos_y'] ?? null;
                if (is_numeric($fx) && is_numeric($fy)) {
                    $wx = $rx + max(0.0, min(1.0, (float) $fx)) * $rw;
                    $wz = $rz + max(0.0, min(1.0, (float) $fy)) * $rd;
                    $entry['positioned'] = true;
                    $entry['x'] = round($px($wx), 1);
                    $entry['y'] = round($pz($wz), 1);
                    $dots[] = $entry;
                } else {
                    $unpositioned[] = $entry;
                }
                $directory[] = $entry;
            }
        }

        // ---- Fallback grid for objects with no usable coordinate ----
        // Laid out under the plan so the dot/entry highlight still works for them.
        if (! empty($unpositioned)) {
            $cols = max(1, (int) floor(($VIEW_W - 2 * $PAD) / 90));
            $gx0 = $PAD + 18;
            $gy0 = $VIEW_H + 34;   // below the plan band (the view extends the canvas)
            $i = 0;
            foreach ($directory as &$d) {
                if ($d['positioned']) {
                    continue;
                }
                $col = $i % $cols;
                $row = intdiv($i, $cols);
                $d['x'] = round($gx0 + $col * 90, 1);
                $d['y'] = round($gy0 + $row * 30, 1);
                $dots[] = $d;
                $i++;
            }
            unset($d);
        }

        // Sort the directory alphabetically for the "take me to X" list.
        usort($directory, fn ($a, $b) => strcasecmp($a['title'], $b['title']));

        // Distinct zone legend (only zones actually present).
        $legend = [];
        foreach ($zoneColors as $k => $c) {
            $legend[] = ['label' => $zoneLabel($k === '_floor' ? null : $k), 'color' => $c];
        }

        $gridRows = empty($unpositioned) ? 0 : (int) ceil(count($unpositioned) / max(1, (int) floor(($VIEW_W - 2 * $PAD) / 90)));

        return [
            'view_w' => $VIEW_W,
            'view_h' => $VIEW_H + ($gridRows > 0 ? ($gridRows * 30 + 48) : 0),
            'plan_h' => $VIEW_H,
            'rooms' => $svgRooms,
            'dots' => $dots,
            'directory' => $directory,
            'legend' => $legend,
            'has_grid_fallback' => ! empty($unpositioned),
            'object_count' => count($directory),
            'room_count' => count($svgRooms),
            'walkthrough_url' => route('exhibition-space.walkthrough', ['slug' => $space->slug]),
        ];
    }

    // ---- heratio#1151 interoperability: open-standard exports (public, read-only) ----

    /** IIIF Presentation 3.0 manifest for the exhibition. */
    public function iiifManifest(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return response()->json($this->service->iiifManifest($space), 200, ['Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Open 3D scene manifest (rooms + placements + media URLs) for any 3D viewer.
     *
     * Federation twin (F3, heratio#1246 on epic #1313): this is the export a PEER
     * borrows, so it carries a DETACHED Ed25519 signature in the
     * X-Federation-Signature header (key id in X-Federation-Key-Id, scheme in
     * X-Federation-Sig-Alg) over the EXACT response bytes - the SAME signing
     * scheme T1 (#1316) added to the graph / endangered surfaces. A borrowing
     * peer fetches this, verifies the detached signature against our published
     * key, and pins it TOFU before placing the scene. Fail-soft: when the
     * federation module / signer is unavailable, FederationSigner::attach() is a
     * no-op and the body is served unsigned (back-compat; the peer treats it as
     * unverified rather than refusing it outright unless require_verified is ON).
     */
    public function sceneExport(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        $response = response()->json($this->service->sceneManifest($space), 200, ['Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Sign the EXACT bytes we will transmit so a borrowing peer can verify +
        // pin our key. Reuses the one shared Ed25519 federation key - no new
        // crypto, no new keypair. Guarded so a slimmer install (no ahg-federation
        // / no signer) still serves the scene unsigned rather than 500-ing.
        try {
            if (class_exists(\AhgFederation\Services\FederationSigner::class)) {
                $response = app(\AhgFederation\Services\FederationSigner::class)->attach($response);
            }
        } catch (\Throwable $e) {
            // Fail soft: serve the (unsigned) scene rather than break the export.
        }

        return $response;
    }

    /** schema.org ExhibitionEvent JSON-LD for linked-data discovery. */
    public function exhibitionJsonLd(string $slug)
    {
        $space = $this->service->getBySlug($slug);
        if (! $space) {
            abort(404);
        }

        return response()->json($this->service->exhibitionJsonLd($space), 200, ['Content-Type' => 'application/ld+json', 'Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
