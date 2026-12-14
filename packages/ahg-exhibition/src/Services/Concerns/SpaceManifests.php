<?php

/**
 * SpaceManifests - exhibition space exports: scene manifest, IIIF manifest, JSON-LD and the printed catalogue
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
 * exhibition space exports: scene manifest, IIIF manifest, JSON-LD and the printed catalogue
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceManifests
{
    // ===================================================================
    // heratio#1151 - interoperability: open-standard exports of the twin so
    // other institutions / viewers can consume it (no F3 coupling).
    // ===================================================================

    /** Absolutise an app-relative path (/uploads/.., /slug) for portable exports. */
    private function absUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (preg_match('#^https?://#', $path)) {
            return $path;
        }

        return url($path);
    }

    /**
     * Open, documented 3D scene manifest for the whole building: rooms (metres,
     * shape, rotation) + placed objects (world placement + media incl. glTF/GLB
     * model URLs). Any third-party 3D viewer can reconstruct the twin from this.
     */
    public function sceneManifest(object $space): array
    {
        $b = $this->getWalkthroughBuilding($space);
        $rooms = [];
        $objects = [];
        foreach ($b['rooms'] as $r) {
            $rooms[] = [
                'id' => $r['id'], 'name' => $r['name'],
                'width_m' => $r['w'], 'depth_m' => $r['d'], 'height_m' => $r['h'],
                'origin' => ['x' => $r['x_offset'], 'z' => $r['z_offset']],
                'rotation_deg' => $r['rot'] ?? 0,
                'shape' => $r['shape'] ?? null,   // normalised polygon [{x,z}] 0..1, null = rectangle
                'floor_image' => $this->absUrl($r['floorplan'] ?? null),
                'ceiling_image' => $this->absUrl($r['ceiling'] ?? null),
            ];
            foreach (($r['stops'] ?? []) as $s) {
                $objects[] = [
                    'information_object_id' => $s['information_object_id'],
                    'title' => $s['title'],
                    'description' => $s['description'],
                    'room_id' => $r['id'],
                    'placement' => [
                        'pos_x' => $s['pos_x'], 'pos_y' => $s['pos_y'],
                        'wall_or_zone' => $s['wall_or_zone'],
                        'wall_u' => $s['wall_u'], 'wall_v' => $s['wall_v'],
                        'rotation_deg' => $s['rotation_deg'], 'scale' => $s['scale'],
                        'tilt_x' => $s['tilt_x'], 'tilt_z' => $s['tilt_z'],
                    ],
                    'media_kind' => $s['kind'],
                    'model_url' => $this->absUrl($s['model_url']),
                    'model_format' => $s['model_format'],
                    'image_url' => $this->absUrl($s['image_url']),
                    'record_url' => $this->absUrl($s['record_url']),
                ];
            }
        }

        return [
            'format' => 'ahg-exhibition-scene',
            'version' => '1.0',
            'generator' => 'Heratio',
            'units' => 'metre',
            'coordinate_system' => 'y-up, metres; room origin is its top-left corner',
            'exhibition' => [
                'id' => (int) $space->id, 'name' => $space->name, 'slug' => $space->slug,
                'walkthrough_url' => $this->absUrl('/exhibition-space/'.$space->slug.'/walkthrough'),
            ],
            'rooms' => $rooms,
            'objects' => $objects,
        ];
    }

    /**
     * IIIF Presentation 3.0 Manifest for the exhibition: one Canvas per object with
     * an image painting annotation, rooms expressed as structural Ranges, and a
     * rendering link to any glTF/GLB model. Image dimensions default to 1000x1000
     * when not introspected (functional; strict validators may want real pixels).
     */
    public function iiifManifest(object $space): array
    {
        $base = $this->absUrl('/exhibition-space/'.$space->slug.'/manifest.json');
        $b = $this->getWalkthroughBuilding($space);
        $items = [];
        $ranges = [];
        $ci = 0;
        foreach ($b['rooms'] as $r) {
            $roomCanvases = [];
            foreach (($r['stops'] ?? []) as $s) {
                $img = $this->absUrl($s['image_url']);
                if (!$img) {
                    continue;   // a canvas needs a paintable body
                }
                $ci++;
                $canvasId = $base.'/canvas/'.$s['information_object_id'];
                $w = 1000; $h = 1000;
                $canvas = [
                    'id' => $canvasId, 'type' => 'Canvas',
                    'label' => ['en' => [$s['title']]],
                    'height' => $h, 'width' => $w,
                    'items' => [[
                        'id' => $canvasId.'/page', 'type' => 'AnnotationPage',
                        'items' => [[
                            'id' => $canvasId.'/annotation', 'type' => 'Annotation', 'motivation' => 'painting',
                            'body' => ['id' => $img, 'type' => 'Image', 'format' => 'image/jpeg', 'height' => $h, 'width' => $w],
                            'target' => $canvasId,
                        ]],
                    ]],
                ];
                if (!empty($s['description'])) {
                    $canvas['summary'] = ['en' => [$s['description']]];
                }
                if (!empty($s['record_url'])) {
                    $canvas['homepage'] = [['id' => $this->absUrl($s['record_url']), 'type' => 'Text', 'label' => ['en' => ['Full record']], 'format' => 'text/html']];
                }
                if (!empty($s['model_url'])) {
                    $canvas['rendering'] = [['id' => $this->absUrl($s['model_url']), 'type' => 'Model', 'label' => ['en' => ['3D model ('.($s['model_format'] ?: 'glb').')']], 'format' => 'model/gltf-binary']];
                }
                $items[] = $canvas;
                $roomCanvases[] = ['id' => $canvasId, 'type' => 'Canvas'];
            }
            if ($roomCanvases) {
                $ranges[] = ['id' => $base.'/range/'.$r['id'], 'type' => 'Range', 'label' => ['en' => [$r['name']]], 'items' => $roomCanvases];
            }
        }

        $manifest = [
            '@context' => 'http://iiif.io/api/presentation/3/context.json',
            'id' => $base, 'type' => 'Manifest',
            'label' => ['en' => [$space->name]],
            'summary' => ['en' => ['Virtual exhibition exported from Heratio ('.$ci.' objects).']],
            'rights' => 'http://rightsstatements.org/vocab/CNE/1.0/',
            'requiredStatement' => ['label' => ['en' => ['Source']], 'value' => ['en' => ['Heratio digital twin']]],
            'items' => $items,
        ];
        if ($ranges) {
            $manifest['structures'] = [['id' => $base.'/range', 'type' => 'Range', 'label' => ['en' => ['Rooms']], 'items' => $ranges]];
        }

        return $manifest;
    }

    /** schema.org ExhibitionEvent JSON-LD for linked-data discovery / harvesting. */
    public function exhibitionJsonLd(object $space): array
    {
        $b = $this->getWalkthroughBuilding($space);
        $featured = [];
        foreach ($b['rooms'] as $r) {
            foreach (($r['stops'] ?? []) as $s) {
                $work = ['@type' => 'CreativeWork', 'name' => $s['title']];
                if (!empty($s['description'])) {
                    $work['description'] = $s['description'];
                }
                if (!empty($s['record_url'])) {
                    $work['url'] = $this->absUrl($s['record_url']);
                }
                if (!empty($s['image_url'])) {
                    $work['image'] = $this->absUrl($s['image_url']);
                }
                $work['isPartOf'] = ['@type' => 'Collection', 'name' => $r['name']];
                $featured[] = $work;
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ExhibitionEvent',
            'name' => $space->name,
            'url' => $this->absUrl('/exhibition-space/'.$space->slug.'/walkthrough'),
            'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
            'description' => 'Virtual exhibition (digital twin) exported from Heratio.',
            'workFeatured' => $featured,
            'subjectOf' => [
                ['@type' => 'CreativeWork', 'name' => 'IIIF manifest', 'url' => $this->absUrl('/exhibition-space/'.$space->slug.'/manifest.json'), 'encodingFormat' => 'application/ld+json'],
                ['@type' => 'CreativeWork', 'name' => '3D scene manifest', 'url' => $this->absUrl('/exhibition-space/'.$space->slug.'/scene.json'), 'encodingFormat' => 'application/json'],
            ],
        ];
    }

    // -------- Printable catalogue (the classic museum deliverable) --------

    /**
     * Catalogue entries for a space: the placed objects in reading order, each with
     * a display title, best-effort creator + date, the wall text / caption (the
     * object's scope_and_content), a browser-renderable image (or null), and the
     * record link. Entries are grouped by their wall/zone so a multi-section show
     * prints with a clear structure.
     *
     * Built on getWalkthroughStops() so image + wall-text + record-link resolution
     * (and the curator's saved reading order) are shared with the walkthrough, then
     * enriched with creator/date from the standard AtoM creation event. Every lookup
     * degrades gracefully: a missing image, caption, creator or date simply yields
     * an empty value rather than an error.
     *
     * @return array{
     *   entries: array<int,array<string,mixed>>,
     *   sections: array<int,array{key:string,label:string,entries:array<int,array<string,mixed>>}>,
     *   has_sections: bool
     * }
     */
    public function getCatalogueEntries(int $exhibitionSpaceId): array
    {
        $stops = [];
        try {
            $stops = $this->getWalkthroughStops($exhibitionSpaceId);
        } catch (\Throwable $e) {
            $stops = [];
        }

        // One batched pass for creator + date keeps the per-entry work cheap even
        // for a large show. Missing tables/columns fall back to empty enrichment.
        $ioIds = [];
        foreach ($stops as $s) {
            $id = (int) ($s['information_object_id'] ?? 0);
            if ($id > 0) {
                $ioIds[$id] = true;
            }
        }
        $byId = $this->catalogueCreatorsAndDates(array_keys($ioIds));

        $entries = [];
        $sections = [];        // keyed by zone slug -> [label, entries]
        $position = 0;
        foreach ($stops as $s) {
            $ioId = (int) ($s['information_object_id'] ?? 0);
            $meta = $byId[$ioId] ?? ['creator' => null, 'date' => null];
            $caption = trim((string) ($s['description'] ?? ''));
            $entry = [
                'position' => ++$position,
                'information_object_id' => $ioId,
                'title' => $s['title'] ?: ('#'.$ioId),
                'creator' => $meta['creator'] ?: null,
                'date' => $meta['date'] ?: null,
                'caption' => $caption !== '' ? $caption : null,
                'image_url' => $s['image_url'] ?? ($s['thumb_url'] ?? null),
                'record_url' => $s['record_url'] ?? null,
                'zone' => $s['wall_or_zone'] ?? null,
            ];
            $entries[] = $entry;

            $zone = $s['wall_or_zone'] ?? null;
            $key = ($zone === null || trim((string) $zone) === '') ? '_general' : strtolower(trim((string) $zone));
            if (! isset($sections[$key])) {
                $sections[$key] = [
                    'key' => $key,
                    'label' => $this->zoneLabel($zone),
                    'entries' => [],
                ];
            }
            $sections[$key]['entries'][] = $entry;
        }

        // Only treat the catalogue as sectioned when objects genuinely split across
        // more than one named zone; a single bucket prints as one flat run.
        $hasSections = count($sections) > 1;

        return [
            'entries' => $entries,
            'sections' => array_values($sections),
            'has_sections' => $hasSections,
        ];
    }

    /**
     * Best-effort creator + display date for a set of information objects, keyed by
     * id. Creator = the actor on the creation event (type_id 111); date = that
     * event's display date, else any event date on the object. Tolerant of missing
     * tables/rows so the catalogue never 500s on sparse data.
     *
     * @param  array<int,int>  $ioIds
     * @return array<int,array{creator:?string,date:?string}>
     */
    private function catalogueCreatorsAndDates(array $ioIds): array
    {
        $out = [];
        if (empty($ioIds)) {
            return $out;
        }

        try {
            $events = DB::table('event')
                ->leftJoin('event_i18n', function ($j) {
                    $j->on('event_i18n.id', '=', 'event.id')->where('event_i18n.culture', '=', 'en');
                })
                ->leftJoin('actor_i18n', function ($j) {
                    $j->on('actor_i18n.id', '=', 'event.actor_id')->where('actor_i18n.culture', '=', 'en');
                })
                ->whereIn('event.object_id', $ioIds)
                ->select(
                    'event.object_id',
                    'event.type_id',
                    'event.start_date',
                    'event_i18n.date as date_display',
                    'actor_i18n.authorized_form_of_name as creator'
                )
                ->get();
        } catch (\Throwable $e) {
            return $out;
        }

        foreach ($events as $ev) {
            $oid = (int) $ev->object_id;
            if (! isset($out[$oid])) {
                $out[$oid] = ['creator' => null, 'date' => null];
            }
            $isCreation = (int) ($ev->type_id ?? 0) === 111;
            $creator = trim((string) ($ev->creator ?? ''));
            if ($creator !== '' && ($out[$oid]['creator'] === null || $isCreation)) {
                $out[$oid]['creator'] = $creator;
            }
            $date = trim((string) ($ev->date_display ?? ''));
            if ($date === '' && ! empty($ev->start_date)) {
                // Fall back to the year from a structured start date.
                $date = substr((string) $ev->start_date, 0, 4);
            }
            if ($date !== '' && ($out[$oid]['date'] === null || $isCreation)) {
                $out[$oid]['date'] = $date;
            }
        }

        return $out;
    }

    /**
     * The name a visitor sees for a stored wall or zone code. Numbered walls and
     * interior walls are named as in the builder: "edge:0" is Wall 1.
     */
    public function zoneLabel(?string $zone): string
    {
        $k = strtolower(trim((string) $zone));
        $named = [
            '' => 'Floor', 'floor' => 'Floor', 'corridor' => 'Corridor',
            'north' => 'North wall', 'south' => 'South wall',
            'east' => 'East wall', 'west' => 'West wall',
        ];
        if (isset($named[$k])) {
            return __($named[$k]);
        }
        if (preg_match('/^edge:(\d+)$/', $k, $m)) {
            return __('Wall').' '.((int) $m[1] + 1);
        }
        if (str_starts_with($k, 'wall-')) {
            return __('Interior wall');
        }

        return ucwords(str_replace(['-', '_'], ' ', trim((string) $zone)));
    }
}
