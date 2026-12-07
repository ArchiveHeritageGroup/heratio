<?php

/**
 * ScanService - scan an object, then a location: confirm it is there, or move it.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgLabel\Services;

use AhgCore\Support\I18nFallback;
use AhgStorageManage\Services\StorageLocationService;
use AhgStorageManage\Services\StorageMovementService;
use AhgStorageManage\Services\StoragePlacementService;
use AhgStorageManage\Services\StorageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a thing is lives in the storage location tree, through the box it is
 * held in: record -> box (relation) -> location (ahg_physical_object_location).
 * Moves and checks go through StorageMovementService, the same service the Move
 * screen uses, so a scan leaves exactly the history a hand-entered move does.
 *
 * A record that is in no box yet gets one of its own on its first scanned move
 * (named after the record), because a gallery artwork usually is its own
 * "container" and the tree places containers, not records.
 */
class ScanService
{
    public const MODE_MOVE = 'move';

    public const MODE_CHECK = 'check';

    private StorageMovementService $movements;

    private StorageLocationService $locations;

    public function __construct(private string $culture = 'en')
    {
        $this->movements = new StorageMovementService($culture);
        $this->locations = new StorageLocationService(null, $this->movements);
    }

    public static function available(): bool
    {
        return StoragePlacementService::available();
    }

    // ---------- Describing a scan ---------------------------------------

    /** What the page shows for a resolved scan, or null when it points nowhere. */
    public function describe(array $hit): ?array
    {
        return match ($hit['type']) {
            'record' => $this->describeRecord($hit['id']),
            'box' => $this->describeBox($hit['id']),
            'location' => $this->describeLocation($hit['id']),
            default => null,
        };
    }

    private function describeRecord(int $id): ?array
    {
        $row = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i', 'io.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $id)
            ->first(['io.id', 'io.identifier', I18nFallback::col('i', 'title', 'title'), 's.slug']);
        if (! $row) {
            return null;
        }

        $boxes = array_map(fn ($b) => $this->describeBox($b), BarcodeService::boxesFor($id));

        return [
            'kind' => 'record', 'id' => $id, 'key' => 'record:'.$id,
            'title' => html_entity_decode((string) ($row->title ?: $row->identifier ?: $row->slug), ENT_QUOTES, 'UTF-8'),
            'identifier' => $row->identifier, 'code' => BarcodeService::codeForRecord($id),
            'url' => $row->slug ? url('/'.$row->slug) : null,
            'boxes' => array_values(array_filter($boxes)),
        ];
    }

    private function describeBox(int $id): ?array
    {
        $row = DB::table('physical_object as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as i', 'p.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'p.id')
            ->where('p.id', $id)
            ->first(['p.id', I18nFallback::col('i', 'name', 'name'), 's.slug']);
        if (! $row) {
            return null;
        }
        $at = $this->movements->currentLocationOf($id);

        return [
            'kind' => 'box', 'id' => $id, 'key' => 'box:'.$id,
            'title' => (string) ($row->name ?: BarcodeService::codeForBox($id)),
            'code' => BarcodeService::codeForBox($id),
            'url' => $row->slug ? url('/physicalobject/'.$row->slug) : null,
            'location_id' => $at,
            'location' => $at === null ? null : $this->pathText($at),
        ];
    }

    private function describeLocation(int $id): ?array
    {
        $row = $this->locations->getById($id);
        if (! $row) {
            return null;
        }

        return [
            'kind' => 'location', 'id' => $id, 'key' => 'location:'.$id,
            'title' => (string) $row->name, 'path' => $this->pathText($id),
            'code' => BarcodeService::codeForLocation($id),
            'url' => url('/storagelocation/'.$row->slug),
            'held' => count($this->movements->objectsUnder($id)),
        ];
    }

    /** Building > Room > Shelf */
    public function pathText(int $locationId): string
    {
        return implode(' > ', array_map(fn ($l) => (string) $l->name, $this->locations->getPath($locationId)));
    }

    // ---------- Checking and moving -------------------------------------

    /**
     * Check a record or box against a scanned location, and in move mode put it
     * there when it is somewhere else.
     *
     * @return array{status: string, from?: ?string, to: string, box?: int}
     *                                                                      status: confirmed, moved, mismatch, not_placed, several_boxes
     */
    public function place(string $kind, int $id, int $locationId, string $mode): array
    {
        $to = $this->pathText($locationId);
        $boxes = $kind === 'box' ? [$id] : BarcodeService::boxesFor($id);

        if (count($boxes) > 1) {
            return ['status' => 'several_boxes', 'to' => $to, 'count' => count($boxes)];
        }
        if ($boxes === []) {
            if ($mode !== self::MODE_MOVE) {
                return ['status' => 'not_placed', 'to' => $to];
            }
            $boxes = [$this->boxForRecord($id)];
        }

        $box = $boxes[0];
        $at = $this->movements->currentLocationOf($box);
        $from = $at === null ? null : $this->pathText($at);

        if ($at === $locationId) {
            $this->movements->confirmObject($box, ['note' => __('Location confirmed by scan')]);

            return ['status' => 'confirmed', 'from' => $from, 'to' => $to, 'box' => $box];
        }
        if ($mode !== self::MODE_MOVE) {
            return ['status' => $at === null ? 'not_placed' : 'mismatch', 'from' => $from, 'to' => $to, 'box' => $box];
        }

        $this->movements->moveObject($box, $locationId, ['note' => __('Moved by scan')]);
        if ($kind === 'record') {
            $this->syncCurrentLocation($id, $to);
        }

        return ['status' => 'moved', 'from' => $from, 'to' => $to, 'box' => $box];
    }

    /**
     * A box of its own for a record that has none: the record's storage unit.
     * Linked the AtoM way (subject box, object record), which the artwork and
     * container pages read.
     */
    private function boxForRecord(int $recordId): int
    {
        $record = $this->describeRecord($recordId);
        $name = trim(($record['identifier'] ?? '').' '.($record['title'] ?? '')) ?: 'Record '.$recordId;

        return DB::transaction(function () use ($recordId, $name) {
            $boxId = (new StorageService($this->culture))->create(['name' => mb_substr($name, 0, 255)]);
            StorageService::linkRecordToBox($recordId, $boxId, $this->culture);

            return $boxId;
        });
    }

    /**
     * The artwork and object pages show museum_metadata.current_location as
     * "Current location"; after a move it would otherwise still name the old
     * place. Only records that already carry museum metadata are touched.
     */
    private function syncCurrentLocation(int $recordId, string $path): void
    {
        if (Schema::hasTable('museum_metadata')) {
            DB::table('museum_metadata')->where('object_id', $recordId)->update(['current_location' => $path]);
        }
    }
}
