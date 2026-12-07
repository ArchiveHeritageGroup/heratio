<?php

/**
 * SpaceRoomGeometry - exhibition space room geometry: walls, wall positions, room dimensions, doors, windows and room shape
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
 * exhibition space room geometry: walls, wall positions, room dimensions, doors, windows and room shape
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceRoomGeometry
{
    // -------- Interior walls (heratio#1138, room dividers to hang on) --------

    /**
     * Interior wall segments for a space, in normalized floorplan coords (0-1).
     * Each: ['id'=>string,'x1','z1','x2','z2'].
     *
     * @return array<int,array<string,mixed>>
     */
    public function getWalls(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->walls_json)) {
            return [];
        }
        $walls = json_decode((string) $space->walls_json, true);

        return is_array($walls) ? array_values($walls) : [];
    }

    /**
     * Persist interior wall segments (normalized 0-1 coords). Sanitised + clamped.
     *
     * @param  array<int,array<string,mixed>>  $walls
     */
    public function saveWalls(int $exhibitionSpaceId, array $walls): void
    {
        $clean = [];
        foreach ($walls as $i => $w) {
            $x1 = isset($w['x1']) ? max(0, min(1, (float) $w['x1'])) : null;
            $z1 = isset($w['z1']) ? max(0, min(1, (float) $w['z1'])) : null;
            $x2 = isset($w['x2']) ? max(0, min(1, (float) $w['x2'])) : null;
            $z2 = isset($w['z2']) ? max(0, min(1, (float) $w['z2'])) : null;
            if ($x1 === null || $z1 === null || $x2 === null || $z2 === null) {
                continue;
            }
            $clean[] = [
                'id' => isset($w['id']) && $w['id'] !== '' ? (string) $w['id'] : ('wall-'.$i),
                'x1' => $x1, 'z1' => $z1, 'x2' => $x2, 'z2' => $z2,
            ];
        }
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['walls_json' => json_encode($clean), 'updated_at' => now()]);
    }

    /** Set room dimensions (metres) - width, depth, wall height. Nulls are skipped. */
    public function updateRoomDims(int $exhibitionSpaceId, ?float $w, ?float $d, ?float $h): void
    {
        $p = [];
        if ($w !== null) {
            $p['room_w'] = max(1, min(200, $w));
        }
        if ($d !== null) {
            $p['room_d'] = max(1, min(200, $d));
        }
        if ($h !== null) {
            $p['room_h'] = max(1, min(30, $h));
        }
        if ($p) {
            $p['updated_at'] = now();
            DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)->update($p);
        }
    }

    /** Update an object's along-wall (u) + height (v) position on its wall. */
    public function updateWallPos(int $exhibitionSpaceId, int $placementId, float $u, float $v): bool
    {
        return DB::table('ahg_exhibition_placement')
            ->where('id', $placementId)->where('exhibition_space_id', $exhibitionSpaceId)
            ->update(['wall_u' => max(0, min(1, $u)), 'wall_v' => max(0, min(1, $v)), 'updated_at' => now()]) > 0;
    }

    // -------- Doorways (manual, on plan-positioned rooms) --------

    /**
     * Doors for a room. Each: ['wall'=>north|south|east|west,'pos'=>0..1,'width'=>m].
     * pos = fraction along the wall (north/south: left->right; east/west: back->front).
     *
     * @return array<int,array<string,mixed>>
     */
    public function getDoors(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->doors_json)) {
            return [];
        }
        $doors = json_decode((string) $space->doors_json, true);

        return is_array($doors) ? array_values($this->sanitizeDoors($doors)) : [];
    }

    /** heratio#1172 - windows on a room's walls: [{wall,pos,width,sill,height}]. */
    public function getWindows(int $exhibitionSpaceId): array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->windows_json)) {
            return [];
        }
        $w = json_decode((string) $space->windows_json, true);
        if (!is_array($w)) {
            return [];
        }
        $out = [];
        foreach ($w as $x) {
            $hasWall = ! empty($x['wall']);
            $hasEdge = isset($x['edge']) && is_numeric($x['edge']);   // #1172 windows on polygon edges
            if (! $hasWall && ! $hasEdge) {
                continue;
            }
            $row = [
                'pos' => isset($x['pos']) ? max(0.0, min(1.0, (float) $x['pos'])) : 0.5,
                'width' => isset($x['width']) ? max(0.4, min(6.0, (float) $x['width'])) : 1.4,
                'sill' => isset($x['sill']) ? max(0.2, min(2.0, (float) $x['sill'])) : 0.9,
                'height' => isset($x['height']) ? max(0.4, min(3.0, (float) $x['height'])) : 1.3,
            ];
            if ($hasEdge) {
                $row['edge'] = (int) $x['edge'];
            } else {
                $row['wall'] = (string) $x['wall'];
            }
            $out[] = $row;
        }

        return $out;
    }

    /** Persist a room's windows. */
    public function saveWindows(int $exhibitionSpaceId, array $windows): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['windows_json' => json_encode($windows), 'updated_at' => now()]);
    }

    /** Persist a room's doors (sanitised). */
    public function saveDoors(int $exhibitionSpaceId, array $doors): void
    {
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['doors_json' => json_encode(array_values($this->sanitizeDoors($doors))), 'updated_at' => now()]);
    }

    /** @param array<int,mixed> $doors @return array<int,array<string,mixed>> */
    private function sanitizeDoors(array $doors): array
    {
        $walls = ['north', 'south', 'east', 'west'];
        // #1171 door leaf style. 'open' = bare doorway (flat panel, default). Others render a hinged
        // or sliding leaf that swings/slides open in the walkthrough.
        $types = ['open', 'single', 'double', 'glass', 'sliding', 'ornate'];
        $clean = [];
        foreach ($doors as $d) {
            if (! is_array($d)) {
                continue;
            }
            $pos = max(0.0, min(1.0, (float) ($d['pos'] ?? 0.5)));
            $width = max(0.5, min(6.0, (float) ($d['width'] ?? 1.6)));
            $type = isset($d['type']) && in_array((string) $d['type'], $types, true) ? (string) $d['type'] : 'open';
            // Polygon-edge door (edge index into the room's shape).
            if (isset($d['edge']) && is_numeric($d['edge'])) {
                $clean[] = ['edge' => max(0, (int) $d['edge']), 'pos' => $pos, 'width' => $width, 'type' => $type];

                continue;
            }
            // Rectangle named-wall door.
            $wall = isset($d['wall']) ? strtolower((string) $d['wall']) : '';
            if (! in_array($wall, $walls, true)) {
                continue;
            }
            $clean[] = ['wall' => $wall, 'pos' => $pos, 'width' => $width, 'type' => $type];
        }

        return $clean;
    }

    // -------- Custom room footprint (polygon shape) --------

    /**
     * A room's footprint polygon as normalized points [{x,z}] in 0-1 of the room's
     * bounding box (w x d). Null when the room is a plain rectangle.
     *
     * @return array<int,array{x:float,z:float}>|null
     */
    public function getShape(int $exhibitionSpaceId): ?array
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || empty($space->shape_json)) {
            return null;
        }
        $pts = json_decode((string) $space->shape_json, true);

        return $this->sanitizeShape(is_array($pts) ? $pts : []);
    }

    /** Persist a room footprint polygon (normalized 0-1). Null/<3 points clears it. */
    public function saveShape(int $exhibitionSpaceId, ?array $points): void
    {
        $clean = $points === null ? null : $this->sanitizeShape($points);
        DB::table('ahg_exhibition_space')->where('id', $exhibitionSpaceId)
            ->update(['shape_json' => $clean ? json_encode($clean) : null, 'updated_at' => now()]);
    }

    /** @param array<int,mixed> $points @return array<int,array{x:float,z:float}>|null */
    private function sanitizeShape(array $points): ?array
    {
        $clean = [];
        foreach ($points as $p) {
            $x = null;
            $z = null;
            if (is_array($p)) {
                $x = $p['x'] ?? ($p[0] ?? null);
                $z = $p['z'] ?? ($p[1] ?? null);
            }
            if ($x === null || $z === null) {
                continue;
            }
            $clean[] = ['x' => max(0.0, min(1.0, (float) $x)), 'z' => max(0.0, min(1.0, (float) $z))];
        }

        return count($clean) >= 3 ? $clean : null;
    }

    // -------- Multi-room building (heratio#1143/#1144) --------

    public function roomDims(object $space): array
    {
        return [
            'w' => $space->room_w !== null ? (float) $space->room_w : 18.0,
            'd' => $space->room_d !== null ? (float) $space->room_d : 14.0,
            'h' => $space->room_h !== null ? (float) $space->room_h : 4.0,
        ];
    }
}
