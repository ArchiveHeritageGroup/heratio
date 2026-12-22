<?php

/**
 * SpacePlacements - exhibition space placements: place, remove and remote placements, builder placements, layout, placement size, tilt, spotlight, display case, lay flat, floor, view, z-order and wall, wall and corridor placements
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
 * exhibition space placements: place, remove and remote placements, builder placements, layout, placement size, tilt, spotlight, display case, lay flat, floor, view, z-order and wall, wall and corridor placements
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpacePlacements
{
    /**
     * Insert / update a placement. Date-overlap capacity check is enforced.
     */
    public function placePlacement(array $data): int
    {
        $placementId = (int) ($data['id'] ?? 0);
        $spaceId = (int) ($data['exhibition_space_id'] ?? 0);
        $ioId = (int) ($data['information_object_id'] ?? 0);
        $size = (float) ($data['size_units_used'] ?? 0);
        $startsAt = $data['starts_at'] ?? null;
        $endsAt = $data['ends_at'] ?? null;

        if ($spaceId <= 0 || $ioId <= 0) {
            throw new \InvalidArgumentException('exhibition_space_id and information_object_id are required.');
        }
        if ($startsAt && $endsAt && $startsAt > $endsAt) {
            throw new \InvalidArgumentException('starts_at must be on or before ends_at.');
        }
        if ($startsAt && $endsAt) {
            $overflow = $this->capacityOverflow($spaceId, $size, $startsAt, $endsAt, $placementId > 0 ? $placementId : null);
            if ($overflow !== null && $overflow > 0) {
                throw new \RuntimeException(sprintf(
                    'Placement would exceed capacity by %s units between %s and %s.',
                    number_format($overflow, 2), $startsAt, $endsAt
                ));
            }
        }

        $payload = [
            'information_object_id' => $ioId,
            'exhibition_space_id' => $spaceId,
            'exhibition_id' => isset($data['exhibition_id']) && $data['exhibition_id'] !== '' ? (int) $data['exhibition_id'] : null,
            'size_units_used' => $size,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'notes' => $data['notes'] ?? null,
            'updated_at' => now(),
        ];

        if ($placementId > 0) {
            DB::table('ahg_exhibition_placement')->where('id', $placementId)->update($payload);

            return $placementId;
        }
        $payload['created_at'] = now();

        return (int) DB::table('ahg_exhibition_placement')->insertGetId($payload);
    }

    public function removePlacement(int $placementId): bool
    {
        return DB::table('ahg_exhibition_placement')->where('id', $placementId)->delete() > 0;
    }

    /**
     * heratio#1277 federated twin: persist a BORROWED peer object as a read-only remote
     * placement (no local information object). The normalised remote object - produced by
     * AhgFederation\Services\RemoteSceneFetchService::fetchScene() - is stored verbatim in
     * remote_payload; remote_peer_id / remote_ref keep the provenance link back to the owner.
     * The walkthrough + builder render it read-only from the payload (peer media URLs,
     * "Courtesy of <institution>" attribution, link-back), never touching the local catalogue.
     */
    public function placeRemotePlacement(array $data): array
    {
        $placementId = (int) ($data['id'] ?? 0);
        $spaceId = (int) ($data['exhibition_space_id'] ?? 0);

        $payload = $data['remote_payload'] ?? null;
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : null;
        }

        if ($spaceId <= 0) {
            throw new \InvalidArgumentException('exhibition_space_id is required.');
        }
        if (! is_array($payload) || trim((string) ($payload['title'] ?? '')) === '') {
            throw new \InvalidArgumentException('A remote object (with a title) is required.');
        }

        // Keep only the known, view-safe keys (defence against an oversized / odd payload),
        // and accept only absolute http(s) media URLs (never a relative path that would resolve
        // against the local host) - mirrors RemoteSceneFetchService::absOnly().
        $clean = [];
        foreach (['title', 'description', 'kind', 'model_format', 'peer_name', 'peer_base'] as $k) {
            if (isset($payload[$k]) && $payload[$k] !== '') {
                $clean[$k] = (string) $payload[$k];
            }
        }
        foreach (['image_url', 'model_url', 'record_url'] as $k) {
            $u = trim((string) ($payload[$k] ?? ''));
            if ($u !== '' && preg_match('~^https?://~i', $u)) {
                $clean[$k] = $u;
            }
        }

        // F3 federation twin (heratio#1246) - persist the cryptographic provenance
        // the borrow side stamped onto the normalised object (RemoteSceneFetchService
        // + FederationVerifier): whether the peer scene's detached signature verified,
        // the pinned key fingerprint, and the source_peer envelope. So a stored
        // borrowed object keeps its trust verdict and the builder can badge an
        // unverified borrow consistently with the #1205/#1210 'unverified' treatment.
        $clean['verified'] = ! empty($payload['verified']);
        if (isset($payload['key_fingerprint']) && $payload['key_fingerprint'] !== '') {
            $clean['key_fingerprint'] = (string) $payload['key_fingerprint'];
        }
        if (isset($payload['source_peer']) && is_array($payload['source_peer'])) {
            // Keep only the small, view-safe provenance envelope.
            $sp = $payload['source_peer'];
            $clean['source_peer'] = array_filter([
                'base_url' => isset($sp['base_url']) ? (string) $sp['base_url'] : null,
                'name' => isset($sp['name']) ? (string) $sp['name'] : null,
                'verified' => ! empty($sp['verified']),
                'key_fingerprint' => isset($sp['key_fingerprint']) ? (string) $sp['key_fingerprint'] : null,
                'trust_reason' => isset($sp['trust_reason']) ? (string) $sp['trust_reason'] : null,
            ], static fn ($v) => $v !== null);
        }

        $row = [
            'exhibition_space_id' => $spaceId,
            'information_object_id' => null,
            'remote_peer_id' => isset($data['remote_peer_id']) && $data['remote_peer_id'] !== '' ? (int) $data['remote_peer_id'] : null,
            'remote_ref' => trim((string) ($data['remote_ref'] ?? ($payload['ref'] ?? ''))) ?: null,
            'remote_payload' => json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'notes' => $data['notes'] ?? null,
            'updated_at' => now(),
        ];

        if ($placementId > 0) {
            DB::table('ahg_exhibition_placement')->where('id', $placementId)->update($row);
            $id = $placementId;
            $posX = 0.5;
            $posY = 0.5;
        } else {
            // A newly borrowed object lands centred on the room canvas; the curator then
            // drags it into place (the standard builder position-save persists pos_x/pos_y).
            $posX = 0.5;
            $posY = 0.5;
            $row['pos_x'] = $posX;
            $row['pos_y'] = $posY;
            $row['rotation_deg'] = 0;
            $row['scale'] = 1;
            $row['z_order'] = 0;
            $row['label_visible'] = 1;
            $row['created_at'] = now();
            $id = (int) DB::table('ahg_exhibition_placement')->insertGetId($row);
        }

        // Canvas-ready placement, same shape getPlacementsForBuilder emits for a remote object,
        // so the builder JS can addNode() it without re-fetching the whole room.
        return [
            'id' => $id,
            'information_object_id' => 0,
            'remote' => 1,
            'remote_peer' => $clean['peer_name'] ?? '',
            'title' => $clean['title'],
            'pos_x' => $posX,
            'pos_y' => $posY,
            'rotation_deg' => 0.0,
            'scale' => 1.0,
            'z_order' => 0,
            'wall_or_zone' => null,
            'label_visible' => 1,
            'size_units_used' => 0.0,
            'kind' => $clean['kind'] ?? 'image',
            'thumb_url' => $clean['image_url'] ?? null,
            // F3 federation twin (heratio#1246): cryptographic-trust provenance so
            // the builder can badge an unverified borrowed object.
            'verified' => (bool) ($clean['verified'] ?? false),
            'key_fingerprint' => $clean['key_fingerprint'] ?? null,
        ];
    }

    // -------- Digital twin / builder (heratio#1138) --------

    /**
     * Placements for the drag-and-drop builder canvas: spatial coordinates plus a
     * best-effort thumbnail URL for each information object. Falls back gracefully
     * where no derivative exists (the canvas draws a labelled placeholder).
     */
    public function getPlacementsForBuilder(int $exhibitionSpaceId): array
    {
        $rows = DB::table('ahg_exhibition_placement as ep')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->where('ep.exhibition_space_id', $exhibitionSpaceId)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->where(function ($q) {   // corridor objects are building-level, not per-room
                $q->whereNull('ep.wall_or_zone')->orWhere('ep.wall_or_zone', '!=', 'corridor');
            })
            ->select(
                'ep.id', 'ep.information_object_id',
                'ep.pos_x', 'ep.pos_y', 'ep.rotation_deg', 'ep.scale', 'ep.z_order',
                'ep.wall_or_zone', 'ep.label_visible', 'ep.size_units_used',
                'ep.model_tilt_x', 'ep.model_tilt_z', 'ep.wall_u', 'ep.wall_v', 'ep.spotlight', 'ep.display_case', 'ep.on_floor', 'ep.on_surface', 'ep.lay_flat',
                'ep.view_x', 'ep.view_y',
                'ep.remote_peer_id', 'ep.remote_ref', 'ep.remote_payload',   // #1277 borrowed peer objects
                'ioi.title as information_object_title'
            )
            ->orderBy('ep.z_order')
            ->get();

        return $rows->map(function ($r) {
            // #1277 federated twin: a placement with no local IO + a remote_payload is a borrowed
            // peer object - render it on the canvas from the payload (peer thumbnail, "Courtesy of"
            // badge), read-only, with no local catalogue lookup.
            if (empty($r->information_object_id) && ! empty($r->remote_payload)) {
                $rp = json_decode((string) $r->remote_payload, true) ?: [];

                return [
                    'id' => (int) $r->id,
                    'information_object_id' => 0,
                    'remote' => 1,
                    'remote_peer' => trim((string) ($rp['peer_name'] ?? '')),
                    'title' => trim((string) ($rp['title'] ?? '')) ?: 'Untitled',
                    'pos_x' => $r->pos_x !== null ? (float) $r->pos_x : null,
                    'pos_y' => $r->pos_y !== null ? (float) $r->pos_y : null,
                    'rotation_deg' => (float) ($r->rotation_deg ?? 0),
                    'scale' => (float) ($r->scale ?? 1),
                    'z_order' => (int) ($r->z_order ?? 0),
                    'wall_or_zone' => $r->wall_or_zone,
                    'label_visible' => (int) ($r->label_visible ?? 1),
                    'size_units_used' => (float) ($r->size_units_used ?? 0),
                    'view_x' => $r->view_x !== null ? (float) $r->view_x : null,
                    'view_y' => $r->view_y !== null ? (float) $r->view_y : null,
                    'kind' => (string) ($rp['kind'] ?? 'image'),
                    'tilt_x' => $r->model_tilt_x !== null ? (float) $r->model_tilt_x : null,
                    'tilt_z' => $r->model_tilt_z !== null ? (float) $r->model_tilt_z : null,
                    'wall_u' => $r->wall_u !== null ? (float) $r->wall_u : null,
                    'wall_v' => $r->wall_v !== null ? (float) $r->wall_v : null,
                    'spotlight' => (int) ($r->spotlight ?? 0),
                    'display_case' => (int) ($r->display_case ?? 0), 'on_floor' => (int) ($r->on_floor ?? 0), 'on_surface' => (int) ($r->on_surface ?? 0), 'lay_flat' => (int) ($r->lay_flat ?? 0),
                    'thumb_url' => $rp['image_url'] ?? null,
                    // F3 federation twin (heratio#1246): cryptographic-trust provenance
                    // so the builder badges a reloaded unverified borrowed object too.
                    'verified' => ! empty($rp['verified']),
                    'key_fingerprint' => $rp['key_fingerprint'] ?? null,
                ];
            }

            $media = $this->getObjectMedia((int) $r->information_object_id);

            return [
                'id' => (int) $r->id,
                'remote' => 0,
                'information_object_id' => (int) $r->information_object_id,
                'title' => $r->information_object_title ?: ('#'.$r->information_object_id),
                'pos_x' => $r->pos_x !== null ? (float) $r->pos_x : null,
                'pos_y' => $r->pos_y !== null ? (float) $r->pos_y : null,
                'rotation_deg' => (float) ($r->rotation_deg ?? 0),
                'scale' => (float) ($r->scale ?? 1),
                'z_order' => (int) ($r->z_order ?? 0),
                'wall_or_zone' => $r->wall_or_zone,
                'label_visible' => (int) ($r->label_visible ?? 1),
                'size_units_used' => (float) ($r->size_units_used ?? 0),
                'view_x' => $r->view_x !== null ? (float) $r->view_x : null,
                'view_y' => $r->view_y !== null ? (float) $r->view_y : null,
                'kind' => $media['kind'],
                'splat' => ! empty($media['splat_url']),   // 3DGS splats need the orientation/tilt controls too
                'tilt_x' => $r->model_tilt_x !== null ? (float) $r->model_tilt_x : null,
                'tilt_z' => $r->model_tilt_z !== null ? (float) $r->model_tilt_z : null,
                'wall_u' => $r->wall_u !== null ? (float) $r->wall_u : null,
                'wall_v' => $r->wall_v !== null ? (float) $r->wall_v : null,
                'spotlight' => (int) ($r->spotlight ?? 0),
                'display_case' => (int) ($r->display_case ?? 0), 'on_floor' => (int) ($r->on_floor ?? 0), 'on_surface' => (int) ($r->on_surface ?? 0), 'lay_flat' => (int) ($r->lay_flat ?? 0),   // #1174
                'thumb_url' => $media['image_url'] ?? $this->thumbnailUrl((int) $r->information_object_id),
            ];
        })->all();
    }

    /**
     * Persist canvas positions. Only placements that belong to the given space are
     * updated, so a forged placement id from another space is ignored.
     *
     * @param  array<int,array<string,mixed>>  $positions  each: id,pos_x,pos_y,rotation_deg,scale,z_order
     */
    public function saveLayout(int $exhibitionSpaceId, array $positions): int
    {
        $valid = DB::table('ahg_exhibition_placement')
            ->where('exhibition_space_id', $exhibitionSpaceId)
            ->pluck('id')->map(fn ($v) => (int) $v)->all();
        $valid = array_flip($valid);

        $saved = 0;
        foreach ($positions as $p) {
            $id = (int) ($p['id'] ?? 0);
            if ($id <= 0 || ! isset($valid[$id])) {
                continue;
            }
            DB::table('ahg_exhibition_placement')->where('id', $id)->update([
                'pos_x' => isset($p['pos_x']) ? max(0, min(1, (float) $p['pos_x'])) : null,
                'pos_y' => isset($p['pos_y']) ? max(0, min(1, (float) $p['pos_y'])) : null,
                'rotation_deg' => (float) ($p['rotation_deg'] ?? 0),
                'scale' => (float) ($p['scale'] ?? 1),
                'z_order' => (int) ($p['z_order'] ?? 0),
                'updated_at' => now(),
            ]);
            $saved++;
        }

        return $saved;
    }

    /**
     * Create a placement dropped onto the canvas (no date range, so no capacity
     * gate) and return its full builder row for immediate rendering.
     *
     * @return array<string,mixed>
     */
    public function createPlacementAt(int $exhibitionSpaceId, int $informationObjectId, float $posX, float $posY, float $sizeUnits = 0): array
    {
        if ($exhibitionSpaceId <= 0 || $informationObjectId <= 0) {
            throw new \InvalidArgumentException('exhibition_space_id and information_object_id are required.');
        }
        $sizeUnits = max(0, $sizeUnits);
        $now = now();
        $id = (int) DB::table('ahg_exhibition_placement')->insertGetId([
            'information_object_id' => $informationObjectId,
            'exhibition_space_id' => $exhibitionSpaceId,
            'size_units_used' => $sizeUnits,
            'pos_x' => max(0, min(1, $posX)),
            'pos_y' => max(0, min(1, $posY)),
            'rotation_deg' => 0,
            'scale' => 1,
            'z_order' => 0,
            'label_visible' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $title = DB::table('information_object_i18n')
            ->where('id', $informationObjectId)->where('culture', 'en')->value('title');

        return [
            'id' => $id,
            'information_object_id' => $informationObjectId,
            'title' => $title ?: ('#'.$informationObjectId),
            'pos_x' => max(0, min(1, $posX)),
            'pos_y' => max(0, min(1, $posY)),
            'rotation_deg' => 0.0,
            'scale' => 1.0,
            'z_order' => 0,
            'wall_or_zone' => null,
            'label_visible' => 1,
            'size_units_used' => $sizeUnits,
            'thumb_url' => $this->thumbnailUrl($informationObjectId),
        ];
    }

    /** Update just the capacity size of a placement (builder size editor). */
    public function updatePlacementSize(int $exhibitionSpaceId, int $placementId, float $sizeUnits): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)
            ->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['size_units_used' => max(0, $sizeUnits), 'updated_at' => now()]) > 0;
    }

    /**
     * Per-object 3D orientation. Pass null for an axis to fall back to the
     * automatic up-axis guess; pass a number (degrees) to override it.
     */
    public function updatePlacementTilt(int $exhibitionSpaceId, int $placementId, ?float $tiltX, ?float $tiltZ): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)
            ->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['model_tilt_x' => $tiltX, 'model_tilt_z' => $tiltZ, 'updated_at' => now()]) > 0;
    }

    /** #1174: set a per-object spotlight mode. 0 = off, 1 = light on approach, 2 = always-on (object stays lit). */
    public function updatePlacementSpotlight(int $exhibitionSpaceId, int $placementId, int $mode): bool
    {
        $mode = max(0, min(2, $mode));
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['spotlight' => $mode, 'updated_at' => now()]) > 0;
    }

    /** Toggle whether this item is shown inside a glass display case on a plinth. */
    public function updatePlacementDisplayCase(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['display_case' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    /** Toggle whether a picture lies flat (in its case, on a table, or on the floor) instead of upright. */
    public function updatePlacementLayFlat(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['lay_flat' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    /** Toggle whether a 3D model stands directly on the floor (no pedestal). */
    public function updatePlacementOnFloor(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['on_floor' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    /** #1793 Toggle whether an item stands on the furniture under it (no pedestal). */
    public function updatePlacementOnSurface(int $exhibitionSpaceId, int $placementId, bool $on): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['on_surface' => $on ? 1 : 0, 'updated_at' => now()]) > 0;
    }

    /**
     * Set (or clear) the curator-chosen viewing spot for a placement - the room-
     * local fraction (0-1) where the tour/walk stands to view this object. Pass
     * null x/y to clear (revert to the automatic in-front position).
     */
    public function updatePlacementView(int $exhibitionSpaceId, int $placementId, ?float $vx, ?float $vy): bool
    {
        $clamp = fn ($v) => $v === null ? null : max(0, min(1, (float) $v));

        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['view_x' => $clamp($vx), 'view_y' => $clamp($vy), 'updated_at' => now()]) > 0;
    }

    /** Bring-to-front / send-to-back: set a placement's z-order. */
    public function updatePlacementZOrder(int $exhibitionSpaceId, int $placementId, int $z): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['z_order' => $z, 'updated_at' => now()]) > 0;
    }

    /** Assign a placement to a specific wall (null/'' = auto nearest). */
    public function updatePlacementWall(int $exhibitionSpaceId, int $placementId, ?string $wall): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)
            ->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['wall_or_zone' => ($wall !== null && $wall !== '') ? $wall : null, 'updated_at' => now()]) > 0;
    }

    // -------- Wall-elevation editor (hang objects directly on a wall) --------

    /** Create a placement hung on a specific wall at along-wall u + height v (0-1). */
    public function placeOnWall(int $exhibitionSpaceId, int $informationObjectId, string $wall, float $u, float $v): array
    {
        if ($exhibitionSpaceId <= 0 || $informationObjectId <= 0 || $wall === '') {
            throw new \InvalidArgumentException('space, object and wall are required.');
        }
        $u = max(0, min(1, $u));
        $v = max(0, min(1, $v));
        $floor = $this->wallToFloor($wall, $u);    // a sensible floor spot so it isn't stacked in Floor view
        $now = now();
        $id = (int) DB::table('ahg_exhibition_placement')->insertGetId([
            'information_object_id' => $informationObjectId,
            'exhibition_space_id' => $exhibitionSpaceId,
            'size_units_used' => 0,
            'wall_or_zone' => $wall,
            'wall_u' => $u,
            'wall_v' => $v,
            'pos_x' => $floor[0],
            'pos_y' => $floor[1],
            'rotation_deg' => 0, 'scale' => 1, 'z_order' => 0, 'label_visible' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $title = DB::table('information_object_i18n')->where('id', $informationObjectId)->where('culture', 'en')->value('title');
        $media = $this->getObjectMedia($informationObjectId);

        return [
            'id' => $id, 'information_object_id' => $informationObjectId,
            'title' => $title ?: ('#'.$informationObjectId),
            'pos_x' => $floor[0], 'pos_y' => $floor[1], 'rotation_deg' => 0.0, 'scale' => 1.0, 'z_order' => 0,
            'wall_or_zone' => $wall, 'label_visible' => 1, 'size_units_used' => 0.0,
            'kind' => $media['kind'], 'tilt_x' => null, 'tilt_z' => null,
            'wall_u' => max(0, min(1, $u)), 'wall_v' => max(0, min(1, $v)),
            'thumb_url' => $media['image_url'] ?? $this->thumbnailUrl($informationObjectId),
        ];
    }

    /** A floor (pos_x,pos_y) spot near a wall at along-wall fraction u (keeps Floor view tidy). */
    public function wallToFloor(string $wall, float $u): array
    {
        $u = max(0.05, min(0.95, $u));
        switch ($wall) {
            case 'north': return [$u, 0.08];
            case 'south': return [$u, 0.92];
            case 'west': return [0.08, $u];
            case 'east': return [0.92, $u];
            default: return [0.3 + 0.4 * $u, 0.5];   // interior wall - spread along centre
        }
    }

    /** Create a corridor object (building-space) at building-fraction (fx,fy). */
    public function createCorridorPlacement(object $space, int $informationObjectId, float $fx, float $fy): array
    {
        if ($informationObjectId <= 0) {
            throw new \InvalidArgumentException('information_object_id is required.');
        }
        $now = now();
        $id = (int) DB::table('ahg_exhibition_placement')->insertGetId([
            'information_object_id' => $informationObjectId,
            'exhibition_space_id' => (int) $space->id,
            'size_units_used' => 0,
            'wall_or_zone' => 'corridor',
            'pos_x' => max(0, min(1, $fx)),
            'pos_y' => max(0, min(1, $fy)),
            'rotation_deg' => 0, 'scale' => 1, 'z_order' => 0, 'label_visible' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $title = DB::table('information_object_i18n')->where('id', $informationObjectId)->where('culture', 'en')->value('title');
        $media = $this->getObjectMedia($informationObjectId);

        return [
            'id' => $id,
            'information_object_id' => $informationObjectId,
            'title' => $title ?: ('#'.$informationObjectId),
            'pos_x' => max(0, min(1, $fx)), 'pos_y' => max(0, min(1, $fy)),
            'kind' => $media['kind'],
            'thumb_url' => $media['image_url'] ?? $this->thumbnailUrl($informationObjectId),
        ];
    }

    /** Move a corridor object to building-fraction (fx,fy) within its building. */
    public function moveCorridorPlacement(object $space, int $placementId, float $fx, float $fy): bool
    {
        $ids = $this->buildingSpaceIds($space);

        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->whereIn('exhibition_space_id', $ids)->where('wall_or_zone', 'corridor')
            ->update(['pos_x' => max(0, min(1, $fx)), 'pos_y' => max(0, min(1, $fy)), 'updated_at' => now()]) > 0;
    }
}
