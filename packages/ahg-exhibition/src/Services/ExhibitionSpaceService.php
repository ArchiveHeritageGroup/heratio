<?php

/**
 * ExhibitionSpaceService - heratio#146 - front-of-house space allocation.
 *
 * Mirrors StrongroomService but adds date-bounded placements: capacity
 * conflicts only matter when date ranges overlap. Optional FK to a curated
 * exhibition row lets placements tie into an exhibition's lifecycle.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use AhgExhibition\Services\Concerns\SpaceManifests;
use AhgExhibition\Services\Concerns\SpaceVisitors;
use AhgExhibition\Services\Concerns\SpaceVisitorAi;
use AhgExhibition\Services\Concerns\SpaceAnalyticsAndRecommendations;
use AhgExhibition\Services\Concerns\SpaceConservation;
use AhgExhibition\Services\Concerns\SpaceBuildingPlan;
use AhgExhibition\Services\Concerns\SpaceSurfacesAndFurniture;
use AhgExhibition\Services\Concerns\SpaceRoomGeometry;
use AhgExhibition\Services\Concerns\SpacePlacements;
use AhgExhibition\Services\Concerns\SpaceStacking;
use AhgExhibition\Services\Concerns\SpaceObjectMedia;

class ExhibitionSpaceService
{
    use SpaceObjectMedia;
    use SpacePlacements;
    use SpaceStacking;
    use SpaceRoomGeometry;
    use SpaceSurfacesAndFurniture;
    use SpaceBuildingPlan;
    use SpaceConservation;
    use SpaceAnalyticsAndRecommendations;
    use SpaceVisitorAi;
    use SpaceVisitors;
    use SpaceManifests;

    public const SPACE_TYPES = [
        'gallery' => 'Gallery',
        'hall' => 'Hall',
        'display_case' => 'Display case',
        'plinth' => 'Plinth',
        'vitrine' => 'Vitrine',
    ];

    public const CAPACITY_UNITS = [
        'linear_wall_meters' => 'Linear wall metres',
        'display_cases' => 'Display cases',
        'plinths' => 'Plinths',
        'square_meters' => 'Square metres',
    ];

    // -------- Read --------

    private ?\AhgCore\Services\DisclosureGate $gate = null;

    private function gate(): \AhgCore\Services\DisclosureGate
    {
        return $this->gate ??= app(\AhgCore\Services\DisclosureGate::class);
    }

    /**
     * SECURITY: rooms, walkthroughs, tours and their exports are public, so a
     * visitor only meets records that are published and not restricted.
     * Administrators, editors and contributors see every placed record. A
     * borrowed object has no local record and is kept.
     */
    private function onlyVisible($query, string $col = 'ep.information_object_id')
    {
        // Record and repository read rules bind staff as well (heratio#1776).
        \AhgCore\Services\AclService::excludeUnreadable($query, $col);
        if (\AhgCore\Services\MediaProtection::isStaff()) {
            return $query;
        }
        $gate = $this->gate();

        return $query->where(function ($w) use ($col, $gate) {
            $w->whereNull($col)->orWhere($col, 0)->orWhere(function ($p) use ($col, $gate) {
                $gate->excludeRestricted($p, $col); // audit H-27: tenant as a predicate
                $p->whereExists(function ($s) use ($col) {
                    $s->select(DB::raw(1))->from('status as ex_pub')
                        ->whereColumn('ex_pub.object_id', $col)
                        ->where('ex_pub.type_id', \AhgCore\Services\DisclosureGate::STATUS_TYPE_PUBLICATION)
                        ->where('ex_pub.status_id', \AhgCore\Services\DisclosureGate::STATUS_PUBLISHED);
                });
            });
        });
    }

    /** May this viewer see this record? Same rule as onlyVisible(). */
    public function recordVisible(int $ioId): bool
    {
        if (\AhgCore\Services\AclService::readableIds([$ioId]) === []) {
            return false;
        }

        return \AhgCore\Services\MediaProtection::isStaff() || $this->gate()->allows($ioId);
    }

    /**
     * Book reader: the record whose child records are the pages of a placed object.
     * That is the object's own record when it has at least two visible children with a
     * digital object, otherwise the first related description (relation type 176, either
     * direction) that does. So a curator turns a desk object into a book by linking it to
     * the scrapbook or album record. Null when there is no such record.
     */
    public function bookRecordId(int $ioId): ?int
    {
        if ($ioId <= 0) {
            return null;
        }
        $related = DB::table('relation')->where('type_id', 176)
            ->where(fn ($q) => $q->where('subject_id', $ioId)->orWhere('object_id', $ioId))
            ->get(['subject_id', 'object_id'])
            ->map(fn ($r) => (int) ($r->subject_id == $ioId ? $r->object_id : $r->subject_id));
        foreach (collect([$ioId])->merge($related)->unique() as $cand) {
            if ($cand > 1 && $this->recordVisible($cand) && $this->bookPageQuery($cand)->limit(2)->count() >= 2) {
                return $cand;
            }
        }

        return null;
    }

    /** Visible child records of $bookId that have a digital object, in archival order. */
    private function bookPageQuery(int $bookId)
    {
        return $this->onlyVisible(
            DB::table('information_object as pg')->where('pg.parent_id', $bookId)
                ->whereExists(fn ($s) => $s->select(DB::raw(1))->from('digital_object as pdo')->whereColumn('pdo.object_id', 'pg.id')),
            'pg.id'
        );
    }

    /**
     * The original image of a book page, so the reader can show newsprint sharp enough to read.
     * Null when the original is not a browser image, is the preview already, or the site's
     * "Protect originals" setting holds this visitor to the preview (MasterAccess::previewOnly).
     */
    private function bookFullImageUrl(int $pageId, string $previewUrl): ?string
    {
        $m = DB::table('digital_object')->where('object_id', $pageId)->whereNull('parent_id')->first();
        if (! $m || empty($m->path) || \AhgCore\Services\MasterAccess::previewOnly($pageId, $m)) {
            return null;
        }
        $ext = strtolower(pathinfo((string) ($m->name ?: $m->path), PATHINFO_EXTENSION));
        $url = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? $this->buildDoUrl($m->path, $m->name) : null;

        return $url !== $previewUrl ? $url : null;
    }

    /**
     * Pages for the book reader of one placement, or null when the placement is not in
     * this space's building (the walkthrough shows every room of it), not visible, or not
     * a book. Capped at 400 pages.
     *
     * @return array{title:string,record_url:?string,pages:array<int,array{title:string,image_url:string,full_url:?string,record_url:?string}>}|null
     */
    public function getBookPages(object $space, int $placementId): ?array
    {
        $pl = $this->onlyVisible(DB::table('ahg_exhibition_placement as ep')
            ->where('ep.id', $placementId)->whereIn('ep.exhibition_space_id', $this->buildingSpaceIds($space)))
            ->first(['ep.information_object_id']);
        $bookId = $pl ? $this->bookRecordId((int) $pl->information_object_id) : null;
        if (! $bookId) {
            return null;
        }
        $culture = app()->getLocale();
        $title = fn ($id) => DB::table('information_object_i18n')->where('id', $id)
            ->whereIn('culture', [$culture, 'en'])->orderByRaw('culture = ? desc', [$culture])->value('title');
        $slug = fn ($id) => ($s = DB::table('slug')->where('object_id', $id)->value('slug')) ? '/'.$s : null;
        $pages = [];
        foreach ($this->bookPageQuery($bookId)->orderBy('pg.lft')->limit(400)->pluck('pg.id') as $pid) {
            $img = $this->bestImageUrl((int) $pid);
            if ($img) {
                $pages[] = ['title' => (string) ($title($pid) ?: '#'.$pid), 'image_url' => $img, 'full_url' => $this->bookFullImageUrl((int) $pid, $img), 'record_url' => $slug($pid)];
            }
        }

        return ['title' => (string) ($title($bookId) ?: ''), 'record_url' => $slug($bookId), 'pages' => $pages];
    }

    /** @param int[] $ids  @return int[] the ids this viewer may see */
    private function visibleIds(array $ids): array
    {
        $ids = \AhgCore\Services\AclService::readableIds($ids);

        return \AhgCore\Services\MediaProtection::isStaff() ? $ids : $this->gate()->filterIds($ids);
    }

    public function getBySlug(string $slug): ?object
    {
        return DB::table('ahg_exhibition_space')->where('slug', $slug)->first();
    }

    public function getById(int $id): ?object
    {
        return DB::table('ahg_exhibition_space')->where('id', $id)->first();
    }

    /**
     * Public landing list (heratio#exhibitions-index): every exhibition space a
     * visitor may explore, ordered by name, each with a short intro and a cheap
     * object count. Read-only and resilient - a missing table or column degrades to
     * an empty list rather than a 500, so the index can never bring the site down.
     *
     * Visibility: if the install has added an `is_public`/`is_published` flag to
     * the space table, only published rows are returned; otherwise every space is
     * listed (the base schema carries no visibility flag, so "list all" is the
     * documented fallback).
     *
     * @return array<int,array<string,mixed>> render-ready rows: id, slug, name,
     *         space_type, building, floor, intro, object_count
     */
    public function listPublic(): array
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_space')) {
                return [];
            }

            $query = DB::table('ahg_exhibition_space as sp')
                ->select('sp.id', 'sp.slug', 'sp.name', 'sp.space_type', 'sp.building', 'sp.floor', 'sp.notes');

            // Respect a visibility flag only when the column actually exists - the
            // base schema has none, so this is purely forward-compatible.
            foreach (['is_public', 'is_published', 'published'] as $flag) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('ahg_exhibition_space', $flag)) {
                    $query->where('sp.'.$flag, 1);
                    break;
                }
            }

            $spaces = $query->orderBy('sp.name')->get();
            if ($spaces->isEmpty()) {
                return [];
            }

            // Cheap per-space object count (one grouped query; placement table optional).
            $counts = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('ahg_exhibition_placement')) {
                $counts = DB::table('ahg_exhibition_placement')
                    ->select('exhibition_space_id', DB::raw('COUNT(DISTINCT information_object_id) AS n'))
                    ->whereIn('exhibition_space_id', $spaces->pluck('id')->all())
                    ->groupBy('exhibition_space_id')
                    ->pluck('n', 'exhibition_space_id')
                    ->all();
            }

            return $spaces->map(function ($sp) use ($counts) {
                return [
                    'id' => (int) $sp->id,
                    'slug' => (string) $sp->slug,
                    'name' => (string) $sp->name,
                    'space_type' => $sp->space_type ?? null,
                    'building' => $sp->building ?: null,
                    'floor' => $sp->floor ?: null,
                    'intro' => $this->spaceIntro($sp),
                    'object_count' => (int) ($counts[$sp->id] ?? 0),
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * A short, plain-text intro line for a public exhibition card. Prefers the
     * curatorial notes (HTML stripped + trimmed), then falls back to the building /
     * floor placement, then to a generic line keyed off the space type.
     */
    private function spaceIntro(object $sp): string
    {
        $notes = trim(strip_tags((string) ($sp->notes ?? '')));
        if ($notes !== '') {
            return mb_strlen($notes) > 220 ? mb_substr($notes, 0, 220).'...' : $notes;
        }

        $where = array_filter([
            $sp->building ? trim((string) $sp->building) : null,
            $sp->floor ? trim((string) $sp->floor) : null,
        ]);
        if (! empty($where)) {
            return implode(', ', $where);
        }

        $type = ExhibitionVocabulary::spaceTypes()[$sp->space_type ?? ''] ?? null;

        return $type ? ('A '.mb_strtolower($type).' you can explore online.') : 'An exhibition space you can explore online.';
    }

    /**
     * Paginated browse with current-utilisation summary (placements active TODAY).
     */
    public function browse(string $search = '', int $perPage = 25): LengthAwarePaginator
    {
        $today = date('Y-m-d');
        $query = DB::table('ahg_exhibition_space as sp')
            ->leftJoin('ahg_exhibition_placement as ep', function ($j) use ($today) {
                $j->on('ep.exhibition_space_id', '=', 'sp.id')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('ep.starts_at')->orWhere('ep.starts_at', '<=', $today);
                    })
                    ->where(function ($q) use ($today) {
                        $q->whereNull('ep.ends_at')->orWhere('ep.ends_at', '>=', $today);
                    });
            })
            ->select(
                'sp.id', 'sp.slug', 'sp.name', 'sp.space_type', 'sp.building', 'sp.floor',
                'sp.capacity_value', 'sp.capacity_unit',
                DB::raw('COALESCE(SUM(ep.size_units_used), 0) AS used_units_today'),
                DB::raw('COUNT(DISTINCT ep.information_object_id) AS current_placements')
            )
            ->groupBy('sp.id', 'sp.slug', 'sp.name', 'sp.space_type', 'sp.building', 'sp.floor', 'sp.capacity_value', 'sp.capacity_unit');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sp.name', 'like', '%'.$search.'%')
                    ->orWhere('sp.building', 'like', '%'.$search.'%');
            });
        }

        return $query->orderBy('sp.name')->paginate($perPage);
    }

    public function dropdownChoices(): array
    {
        $rows = DB::table('ahg_exhibition_space')->orderBy('name')->get(['id', 'name', 'capacity_unit']);
        $out = [];
        foreach ($rows as $r) {
            $unit = ExhibitionVocabulary::capacityUnits()[$r->capacity_unit] ?? $r->capacity_unit;
            $out[(int) $r->id] = $r->name.' ('.$unit.')';
        }

        return $out;
    }

    /**
     * All placements for a space, with information object titles where available.
     */
    public function getPlacements(int $exhibitionSpaceId)
    {
        return DB::table('ahg_exhibition_placement as ep')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->where('ep.exhibition_space_id', $exhibitionSpaceId)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->orderBy('ep.starts_at')
            ->select(
                'ep.id', 'ep.information_object_id', 'ep.exhibition_id',
                'ep.size_units_used', 'ep.starts_at', 'ep.ends_at', 'ep.notes',
                'ep.remote_peer_id', 'ep.remote_payload',   // #1277 borrowed peer objects
                'ioi.title as information_object_title'
            )
            ->get()
            ->map(function ($r) {
                // #1277 federated twin: surface a borrowed peer object with its payload title +
                // owning institution, so the show-page list does not render a blank "#" row.
                $r->is_remote = empty($r->information_object_id) && ! empty($r->remote_payload);
                $r->remote_peer = '';
                $r->record_url = null;
                if ($r->is_remote) {
                    $rp = json_decode((string) $r->remote_payload, true) ?: [];
                    $r->information_object_title = trim((string) ($rp['title'] ?? '')) ?: 'Untitled';
                    $r->remote_peer = trim((string) ($rp['peer_name'] ?? ''));
                    $r->record_url = $rp['record_url'] ?? null;
                }

                return $r;
            });
    }

    /**
     * Total units used during a date range (defaults to today).
     */
    public function getUsedCapacity(int $exhibitionSpaceId, ?string $startsAt = null, ?string $endsAt = null): float
    {
        $startsAt = $startsAt ?? date('Y-m-d');
        $endsAt = $endsAt ?? $startsAt;

        $q = DB::table('ahg_exhibition_placement')
            ->where('exhibition_space_id', $exhibitionSpaceId);
        $this->applyDateOverlap($q, $startsAt, $endsAt);

        return (float) ($q->sum('size_units_used') ?? 0);
    }

    public function getRemainingCapacity(int $exhibitionSpaceId, ?string $startsAt = null, ?string $endsAt = null): ?float
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || $space->capacity_value === null) {
            return null;
        }

        return max(0, ((float) $space->capacity_value) - $this->getUsedCapacity($exhibitionSpaceId, $startsAt, $endsAt));
    }

    /**
     * Date-overlap aware capacity check. Returns the amount by which the proposed
     * placement would exceed capacity for any day in the range, or 0 if fits, or
     * null when the space has no capacity set.
     */
    public function capacityOverflow(int $exhibitionSpaceId, float $newSize, string $startsAt, string $endsAt, ?int $excludePlacementId = null): ?float
    {
        $space = $this->getById($exhibitionSpaceId);
        if (! $space || $space->capacity_value === null) {
            return null;
        }

        $q = DB::table('ahg_exhibition_placement')
            ->where('exhibition_space_id', $exhibitionSpaceId);
        if ($excludePlacementId !== null) {
            $q->where('id', '!=', $excludePlacementId);
        }
        $this->applyDateOverlap($q, $startsAt, $endsAt);
        $used = (float) ($q->sum('size_units_used') ?? 0);

        $overflow = ($used + $newSize) - (float) $space->capacity_value;

        return $overflow > 0 ? $overflow : 0.0;
    }

    private function applyDateOverlap($query, string $startsAt, string $endsAt): void
    {
        // Existing placement (a..b) overlaps (startsAt..endsAt) when a <= endsAt AND b >= startsAt
        // null starts_at => unbounded past; null ends_at => unbounded future
        $query
            ->where(function ($q) use ($endsAt) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $endsAt);
            })
            ->where(function ($q) use ($startsAt) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $startsAt);
            });
    }

    // -------- Write --------

    public function create(array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Exhibition space name is required.');
        }
        $now = now();

        return (int) DB::table('ahg_exhibition_space')->insertGetId([
            'slug' => $this->generateUniqueSlug($name),
            'name' => $name,
            'space_type' => $this->normalizeSpaceType($data['space_type'] ?? null),
            'building' => $data['building'] ?? null,
            'floor' => $data['floor'] ?? null,
            'capacity_value' => isset($data['capacity_value']) && $data['capacity_value'] !== '' ? (float) $data['capacity_value'] : null,
            'capacity_unit' => $this->normalizeCapacityUnit($data['capacity_unit'] ?? null),
            'lighting_lux_target' => isset($data['lighting_lux_target']) && $data['lighting_lux_target'] !== '' ? (float) $data['lighting_lux_target'] : null,
            'notes' => $data['notes'] ?? null,
            'room_w' => isset($data['room_w']) && $data['room_w'] !== '' ? (float) $data['room_w'] : null,
            'room_d' => isset($data['room_d']) && $data['room_d'] !== '' ? (float) $data['room_d'] : null,
            'room_h' => isset($data['room_h']) && $data['room_h'] !== '' ? (float) $data['room_h'] : null,
            'building_id' => isset($data['building_id']) && trim((string) $data['building_id']) !== '' ? trim((string) $data['building_id']) : null,
            'building_seq' => isset($data['building_seq']) && $data['building_seq'] !== '' ? (int) $data['building_seq'] : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Only the fields present in $data are written; a field sent empty is cleared. */
    public function update(int $id, array $data): void
    {
        $payload = [];
        foreach (['building', 'floor', 'notes', 'building_id'] as $f) {
            if (array_key_exists($f, $data)) {
                $v = trim((string) $data[$f]);
                $payload[$f] = $v !== '' ? $v : null;
            }
        }
        foreach (['capacity_value', 'lighting_lux_target', 'room_w', 'room_d', 'room_h'] as $f) {
            if (array_key_exists($f, $data)) {
                $payload[$f] = is_numeric($data[$f]) ? (float) $data[$f] : null;
            }
        }
        if (trim((string) ($data['name'] ?? '')) !== '') {
            $payload['name'] = trim((string) $data['name']);
        }
        if (isset($data['space_type'])) {
            $payload['space_type'] = $this->normalizeSpaceType($data['space_type']);
        }
        if (isset($data['capacity_unit'])) {
            $payload['capacity_unit'] = $this->normalizeCapacityUnit($data['capacity_unit']);
        }
        if (array_key_exists('building_seq', $data)) {
            $payload['building_seq'] = (int) $data['building_seq'];
        }
        if ($payload === []) {
            return;
        }
        DB::table('ahg_exhibition_space')->where('id', $id)->update($payload + ['updated_at' => now()]);
    }

    public function delete(int $id): void
    {
        $placements = DB::table('ahg_exhibition_placement')->where('exhibition_space_id', $id)->count();
        if ($placements > 0) {
            throw new \RuntimeException("Cannot delete: {$placements} placement(s) still reference this exhibition space.");
        }
        DB::transaction(function () use ($id) {
            $events = DB::table('ahg_exhibition_event')->where('exhibition_space_id', $id)->pluck('id');
            DB::table('ahg_exhibition_event_rsvp')->whereIn('event_id', $events)->delete();
            DB::table('ahg_exhibition_event')->whereIn('id', $events)->delete();
            DB::table('ahg_exhibition_furniture')->where('exhibition_space_id', $id)->delete();
            DB::table('ahg_exhibition_space')->where('id', $id)->delete();
        });
    }

    /**
     * Resolve the display media for an information object so the 3D walkthrough can
     * pick the right renderer: a real 3D model (model-viewer / glTF in the scene)
     * or a flat image (framed plane). Returns kind = 3d|image|other plus URLs.
     *
     * @return array{kind:string,model_url:?string,image_url:?string,format:?string}
     */
    /**
     * Models above this size freeze the browser when parsed on the main thread
     * (e.g. a 66MB OBJ). The walkthrough shows a placeholder for these instead of loading them.
     */
    private const MAX_MODEL_BYTES = 20 * 1024 * 1024;   // 20 MB

    // -------- Furniture & fittings (placeable props per room) --------
    public const FURNITURE_KINDS = ['bench', 'pedestal', 'case', 'planter', 'table', 'chair', 'railing', 'pillar-round', 'pillar-square', 'person-man', 'person-woman', 'arch'];

    /**
     * heratio#1150 multi-user presence. Upsert this visitor's pose into the building's
     * presence table and return the other live co-visitors + the active docent's tour
     * state. Polled ~2-3x/sec by the walkthrough. $isDocent (decided by the controller
     * from auth) gates docent role + tour control; visitors can never set tour state.
     */
    /**
     * How often a beat bothers to collect stale presence rows. 1 in N.
     *
     * The GC is NOT load-bearing: both queries below already filter on
     * last_seen >= now-12s, so a stale row is invisible to visitors whether or
     * not it has been deleted. Its only job is to stop the table growing.
     *
     * Running it on every beat made GC load scale with the square of the
     * audience - each of N visitors beats 2-3 times a second, and every beat
     * swept the whole building - and it deadlocked in production on 7 Sep 2026
     * against the upsert directly above it. The two take locks in opposite
     * orders on the same rows: the upsert holds a row via uq_building_token and
     * wants the (building_id, last_seen) range, while a concurrent delete holds
     * that range and wants the row. Both indexes are correct and present; the
     * collision is the ordering, not the plan.
     *
     * Sampling makes the GC rate roughly constant instead of growing with the
     * crowd, which is right, because the reason to collect does not grow with
     * the crowd either. One visitor still sweeps about every ten seconds.
     */
    private const PRESENCE_GC_ODDS = 25;

    // -------- Helpers --------

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'exhibition-space';
        }
        $slug = $base;
        $i = 2;
        while (DB::table('ahg_exhibition_space')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function normalizeSpaceType(?string $type): string
    {
        if ($type === null || trim((string) $type) === '') {
            return 'gallery';
        }
        $type = trim((string) $type);

        return isset(ExhibitionVocabulary::spaceTypes()[$type]) ? $type : 'gallery';
    }

    private function normalizeCapacityUnit(?string $unit): string
    {
        if ($unit === null || trim((string) $unit) === '') {
            return 'linear_wall_meters';
        }
        $unit = trim((string) $unit);

        return isset(ExhibitionVocabulary::capacityUnits()[$unit]) ? $unit : 'linear_wall_meters';
    }
}
