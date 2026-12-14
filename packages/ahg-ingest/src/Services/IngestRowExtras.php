<?php

/**
 * IngestRowExtras - the parts of a description that live outside its own
 * columns: subjects, places, genres and names, notes, languages and scripts,
 * further creators and the creator's history, alternative identifiers, the
 * container and the row's own publication status.
 *
 * The writing is ArchivesCsvImporter's, so a description imported here looks
 * the same as one from the archival CSV import.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use AhgCore\Constants\TermId;
use AhgInformationObjectManage\Services\ArchivesCsvImporter;
use AhgStorageManage\Services\StorageService;
use Illuminate\Support\Facades\DB;

class IngestRowExtras extends ArchivesCsvImporter
{
    private const TAXONOMY_CONTAINER_TYPE = 48;

    /**
     * @param  array  $f  the row's fields, IngestFields::canonical()
     * @return list<string> what could not be stored as given
     */
    public function apply(int $ioId, array $f, bool $mayPublish): array
    {
        $this->culture = IngestFields::culture($f);
        $this->createAccessPoints($ioId, $f);
        if (! $mayPublish && strcasecmp(trim((string) ($f['publicationStatus'] ?? '')), 'draft') !== 0) {
            unset($f['publicationStatus']);
        }
        $this->saveSectorMetadata($ioId, ['nameAccessPoints' => $f['names'] ?? null] + $f);
        $this->creators($ioId, $f);
        self::alternativeIdentifiers($ioId, $f, $this->culture);
        self::container($ioId, $f, $this->culture);

        return $this->errors;
    }

    /** The first creator is on the creation event already; the others get an event of their own. */
    private function creators(int $ioId, array $f): void
    {
        $names = array_values(array_filter(array_map('trim', explode('|', (string) ($f['creators'] ?? '')))));
        foreach (array_slice($names, 1) as $name) {
            $this->createEvent($ioId, TermId::EVENT_TYPE_CREATION, null, null, null, $this->findOrCreateActor($name));
        }
        $history = trim((string) ($f['biographicalHistory'] ?? ''));
        $actorId = $history === '' ? null : DB::table('event')->where('object_id', $ioId)->where('type_id', TermId::EVENT_TYPE_CREATION)
            ->whereNotNull('actor_id')->orderBy('id')->value('actor_id');
        if ($actorId) {
            // An authority record that already has a history keeps it.
            DB::table('actor_i18n')->where('id', $actorId)->where('culture', $this->culture)
                ->where(fn ($q) => $q->whereNull('history')->orWhere('history', ''))->update(['history' => $history]);
        }
    }

    public static function alternativeIdentifiers(int $ioId, array $f, string $culture): void
    {
        $labels = array_map('trim', explode('|', (string) ($f['alternativeIdentifierLabels'] ?? '')));
        foreach (array_map('trim', explode('|', (string) ($f['alternativeIdentifiers'] ?? ''))) as $i => $value) {
            if ($value === '') {
                continue;
            }
            $id = DB::table('object')->insertGetId(['class_name' => 'QubitProperty', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('property')->insert(['id' => $id, 'object_id' => $ioId, 'scope' => ($labels[$i] ?? '') ?: null,
                'name' => 'alternativeIdentifiers', 'source_culture' => $culture]);
            DB::table('property_i18n')->insert(['id' => $id, 'culture' => $culture, 'value' => $value]);
        }
    }

    /** Link the row's box: an existing one with that name and location, else a new one. Works for accessions too. */
    public static function container(int $objectId, array $f, string $culture): void
    {
        $name = trim((string) ($f['physicalObjectName'] ?? ''));
        $location = trim((string) ($f['physicalObjectLocation'] ?? ''));
        if ($name === '' && $location === '') {
            return;
        }
        $name = $name === '' ? $location : $name;
        $boxId = DB::table('physical_object_i18n')->where('name', $name)
            ->where(fn ($q) => $location === '' ? $q : $q->where('location', $location))->orderBy('id')->value('id');
        $boxId ??= (new StorageService($culture))->create([
            'name' => $name, 'location' => $location ?: null,
            'type_id' => IngestFields::termId((string) ($f['physicalObjectType'] ?? ''), self::TAXONOMY_CONTAINER_TYPE),
        ]);
        StorageService::linkRecordToBox($objectId, (int) $boxId, $culture);
    }
}
