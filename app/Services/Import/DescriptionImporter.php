<?php

/**
 * DescriptionImporter - the classic import screens' writer for archival
 * descriptions (heratio#1807). The standard description CSV is read as it
 * stands, and EAD, MODS and Dublin Core are turned into the same rows, so
 * every format gets the same treatment: creators and other event actors
 * with their dates and histories, repository, access points, notes,
 * languages, statuses, alternative identifiers and physical storage.
 *
 * Built on ArchivesCsvImporter (notes, languages, name access points,
 * publication status) and the ingest wizard's helpers (alternative
 * identifiers, storage), so a record looks the same whichever way it came in.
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

namespace App\Services\Import;

use AhgAccessionManage\Services\AccessionRelatedDataService;
use AhgInformationObjectManage\Services\ArchivesCsvImporter;
use AhgCore\Services\DigitalObjectService;
use AhgIngest\Services\IngestPaths;
use AhgIngest\Services\IngestRowExtras;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class DescriptionImporter extends ArchivesCsvImporter
{
    public const TAXONOMY_DESCRIPTION_STATUS = 33;

    public const TAXONOMY_DESCRIPTION_DETAIL = 31;

    public const TAXONOMY_DC_TYPE = 54;

    /** The standard description CSV columns, to restore their case when a file's headers differ. */
    public const COLUMNS = ['legacyId', 'parentId', 'qubitParentSlug', 'accessionNumber', 'identifier', 'title', 'levelOfDescription', 'extentAndMedium',
        'repository', 'archivalHistory', 'acquisition', 'scopeAndContent', 'appraisal', 'accruals', 'arrangement', 'accessConditions',
        'reproductionConditions', 'language', 'script', 'languageNote', 'physicalCharacteristics', 'findingAids', 'locationOfOriginals',
        'locationOfCopies', 'relatedUnitsOfDescription', 'publicationNote', 'digitalObjectPath', 'digitalObjectURI', 'generalNote',
        'subjectAccessPoints', 'placeAccessPoints', 'nameAccessPoints', 'genreAccessPoints', 'descriptionIdentifier', 'institutionIdentifier',
        'rules', 'descriptionStatus', 'levelOfDetail', 'revisionHistory', 'languageOfDescription', 'scriptOfDescription', 'sources',
        'archivistNote', 'publicationStatus', 'physicalObjectName', 'physicalObjectLocation', 'physicalObjectType', 'alternativeIdentifiers',
        'alternativeIdentifierLabels', 'eventDates', 'eventTypes', 'eventStartDates', 'eventEndDates', 'eventActors', 'eventActorHistories',
        'culture', 'alternateTitle', 'edition', 'institutionResponsibleIdentifier'];

    /** Id of the record the last row created or updated. */
    public ?int $lastId = null;

    /** Parent for rows that name none (the record chosen on the import screen). */
    private int $defaultParentId = 1;

    private bool $isNew = false;

    /**
     * @param  string  $updateType  the screen's choice: import-as-new, match-and-update or delete-and-replace
     */
    public function __construct(string $culture, string $updateType, int $defaultParentId = 1)
    {
        $this->setCulture($culture);
        $this->defaultParentId = $defaultParentId;
        // import-as-new matches nothing; the other two match on identifier.
        $this->setMatchField($updateType === 'import-as-new' ? '_never' : 'identifier');
        $this->setUpdateMode($updateType === 'delete-and-replace' ? 'replace' : 'update');
    }

    /** Who started the import: decides which folders a file path may come from. */
    private ?int $userId = null;

    public function setUser(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    /** Parent for the next rows that name none. */
    public function setParent(int $parentId): self
    {
        $this->defaultParentId = $parentId;

        return $this;
    }

    /** One row (column => value, standard CSV names); returns the record's id. */
    public function importRow(array $data): ?int
    {
        $this->lastId = null;
        $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
        $this->processRow($data, 0);

        return $this->lastId;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    protected function createRecord(array $data): string
    {
        $this->isNew = true;
        try {
            return parent::createRecord($data);
        } finally {
            $this->isNew = false;
        }
    }

    /**
     * Replace mode overwrites in place: a blank cell clears that field
     * (heratio#1535). The base update skips blanks, so they are cleared here.
     */
    protected function updateRecord(int $id, array $data): string
    {
        $result = parent::updateRecord($id, $data);
        if ($this->updateMode === 'replace') {
            $blank = "\0blank";
            $cleared = array_keys(array_filter($this->getI18nFieldMap(array_map(fn ($v) => $v === '' ? $blank : $v, $data)), fn ($v) => $v === $blank));
            if ($cleared) {
                DB::table('information_object_i18n')->where('id', $id)->where('culture', $this->culture)->update(array_fill_keys($cleared, null));
            }
        }
        $this->lastId = $id;

        return $result;
    }

    protected function resolveParentId(array $data): int
    {
        $slug = trim((string) ($data['qubitParentSlug'] ?? ''));
        if ($slug !== '' && ($id = DB::table('slug')->join('information_object', 'information_object.id', '=', 'slug.object_id')->where('slug.slug', $slug)->value('slug.object_id'))) {
            return (int) $id;
        }
        if (! empty($data['parentId'])) {
            return parent::resolveParentId($data);
        }

        return $this->defaultParentId;
    }

    protected function getI18nFieldMap(array $data): array
    {
        return parent::getI18nFieldMap($data) + array_filter([
            'institution_responsible_identifier' => ($data['institutionIdentifier'] ?? '') ?: ($data['institutionResponsibleIdentifier'] ?? null),
            'alternate_title' => $data['alternateTitle'] ?? null,
            'edition' => $data['edition'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** New terms go into the term tree (parent, nested set, closure), not beside it. */
    protected function findOrCreateTerm(string $name, int $taxonomyId): ?int
    {
        return Lookup::findOrCreateTerm($name, $taxonomyId, $this->culture);
    }

    /**
     * Events from the |-separated eventActors, eventTypes, eventDates,
     * eventStartDates and eventEndDates columns (position n of each list is
     * one event); eventActorHistories fills an actor's history when it has
     * none. Files without those columns keep the creators / dateRange form.
     */
    protected function createEvents(int $objectId, array $data): void
    {
        $lists = [];
        foreach (['eventActors', 'eventTypes', 'eventDates', 'eventStartDates', 'eventEndDates', 'eventActorHistories'] as $col) {
            $lists[$col] = array_map('trim', explode('|', (string) ($data[$col] ?? '')));
        }
        $count = max(array_map(fn ($l) => count(array_filter($l, fn ($v) => $v !== '' && strcasecmp($v, 'NULL') !== 0)), $lists));
        if ($count === 0) {
            parent::createEvents($objectId, $data);

            return;
        }
        $n = max(array_map('count', $lists));
        for ($i = 0; $i < $n; $i++) {
            $value = fn ($col) => ($v = $lists[$col][$i] ?? '') === '' || strcasecmp($v, 'NULL') === 0 ? null : $v;
            $actor = $value('eventActors');
            $display = $value('eventDates');
            $start = $value('eventStartDates');
            $end = $value('eventEndDates');
            if (! $actor && ! $display && ! $start) {
                continue;
            }
            $typeId = Lookup::eventType($value('eventTypes') ?? 'Creation', $this->culture);
            $actorId = $actor ? $this->findOrCreateActor($actor) : null;
            $this->createEvent($objectId, $typeId, $display, self::date($start, false), self::date($end, true), $actorId);
            if ($actorId && ($history = $value('eventActorHistories'))) {
                DB::table('actor_i18n')->where('id', $actorId)->where('culture', $this->culture)
                    ->where(fn ($q) => $q->whereNull('history')->orWhere('history', ''))->update(['history' => $history]);
            }
        }
    }

    /**
     * A start or end date as Y-m-d. "-00" parts mean unknown ("2016-00-00"
     * is the year 2016), so they widen to the start or end of the year or month.
     */
    public static function date(?string $value, bool $isEnd): ?string
    {
        $value = preg_replace('/-00(?=-|$)/', '', trim((string) $value));
        $value = preg_replace('/-00(?=-|$)/', '', $value);

        return $value === '' ? null : AccessionRelatedDataService::normaliseDate($value, $isEnd);
    }

    protected function saveSectorMetadata(int $objectId, array $data): void
    {
        $this->lastId = $objectId;
        parent::saveSectorMetadata($objectId, $data);

        $io = array_filter([
            'repository_id' => ($name = trim((string) ($data['repository'] ?? ''))) !== '' ? Lookup::repository($name, $this->culture) : null,
            'description_status_id' => Lookup::term((string) ($data['descriptionStatus'] ?? ''), self::TAXONOMY_DESCRIPTION_STATUS, $this->culture),
            'description_detail_id' => Lookup::term((string) ($data['levelOfDetail'] ?? ''), self::TAXONOMY_DESCRIPTION_DETAIL, $this->culture),
            'description_identifier' => ($data['descriptionIdentifier'] ?? '') ?: null,
        ]);
        if ($io) {
            DB::table('information_object')->where('id', $objectId)->update($io);
        }

        // Repeatable parts are only added to a new record, so a re-import
        // does not stack a second copy of each.
        if ($this->isNew) {
            if (! empty($data['dcType'])) {
                $this->createTermRelations($objectId, (string) $data['dcType'], self::TAXONOMY_DC_TYPE);
            }
            IngestRowExtras::alternativeIdentifiers($objectId, $data, $this->culture);
            foreach ($this->physicalObjects($data) as $box) {
                IngestRowExtras::container($objectId, $box, $this->culture);
            }
        }
        $this->attachDigitalObject($objectId, $data);
    }

    /**
     * digitalObjectPath (a file on the server) or digitalObjectURI (a web
     * address) becomes the record's digital object, unless it already has one.
     * A path is held to the folders the ingest wizard may read for this user
     * (IngestPaths), and the file is copied so the original stays in place.
     * A URI is linked, not downloaded, so the server fetches nothing.
     */
    private function attachDigitalObject(int $objectId, array $data): void
    {
        $path = trim((string) ($data['digitalObjectPath'] ?? ''));
        $uri = trim((string) ($data['digitalObjectURI'] ?? ''));
        if (($path === '' && $uri === '') || DB::table('digital_object')->where('object_id', $objectId)->exists()) {
            return;
        }
        try {
            if ($path === '') {
                DigitalObjectService::linkExternalUrl($objectId, $uri);

                return;
            }
            [$real, $problem] = IngestPaths::file($path, (object) ['id' => 0, 'user_id' => $this->userId]);
            if ($real === null) {
                $this->errors[] = $problem.' '.__('The record was created without it.');

                return;
            }
            $tmp = storage_path('app/import-files/'.bin2hex(random_bytes(8)));
            if (! @mkdir($tmp, 0775, true) || ! @copy($real, $tmp.'/'.basename($real))) {
                throw new \RuntimeException(__('The file :name could not be copied.', ['name' => basename($real)]));
            }
            try {
                DigitalObjectService::upload($objectId, new UploadedFile($tmp.'/'.basename($real), basename($real), null, null, true));
            } finally {
                @unlink($tmp.'/'.basename($real));
                @rmdir($tmp);
            }
        } catch (\Throwable $e) {
            // The record stays; only the file is left out, and the log says why.
            $this->errors[] = basename($path ?: $uri).': '.$e->getMessage();
        }
    }

    /** physicalObjectName / Location / Type are |-separated lists, one box per position. */
    private function physicalObjects(array $data): array
    {
        $names = explode('|', (string) ($data['physicalObjectName'] ?? ''));
        $locations = explode('|', (string) ($data['physicalObjectLocation'] ?? ''));
        $types = explode('|', (string) ($data['physicalObjectType'] ?? ''));
        $boxes = [];
        foreach ($names as $i => $name) {
            $boxes[] = ['physicalObjectName' => trim($name), 'physicalObjectLocation' => trim($locations[$i] ?? ''), 'physicalObjectType' => trim($types[$i] ?? '')];
        }

        return $boxes;
    }
}
