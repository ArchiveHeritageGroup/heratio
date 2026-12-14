<?php

/**
 * IngestAccessionWriter - the "Accessions" record type of the import.
 *
 * The choice was stored but nothing read it, so an accession register was
 * imported as archival descriptions. A row now becomes an accession through
 * the services the accession form uses, with its donor, events, alternative
 * identifiers and container, and a file becomes an attachment.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use AhgAccessionManage\Services\AccessionIntakeService;
use AhgAccessionManage\Services\AccessionRelatedDataService;
use AhgAccessionManage\Services\AccessionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class IngestAccessionWriter
{
    private const TERMS = ['acquisitionType' => ['acquisition_type_id', 63], 'resourceType' => ['resource_type_id', 62],
        'processingStatus' => ['processing_status_id', 65], 'processingPriority' => ['processing_priority_id', 64]];

    private const TEXT = ['title' => 'title', 'scopeAndContent' => 'scope_and_content', 'appraisal' => 'appraisal',
        'archivalHistory' => 'archival_history', 'locationInformation' => 'location_information',
        'physicalCharacteristics' => 'physical_characteristics', 'processingNotes' => 'processing_notes',
        'receivedExtentUnits' => 'received_extent_units', 'sourceOfAcquisition' => 'source_of_acquisition'];

    private const EVENT_TYPES = 83;

    private const ALT_ID_TYPES = 82;

    /** Problems with one row, field => message. $seen: earlier rows' numbers (lower case => row number). */
    public function validate(array $f, int $rowNumber, array &$seen): array
    {
        $e = [];
        if ($this->text($f, 'title') === '') {
            $e['title'] = __('Title is required.');
        } elseif (mb_strlen($this->text($f, 'title')) > 1024) {
            $e['title'] = __('Title is longer than 1024 characters.');
        }
        $number = $this->text($f, 'accessionNumber');
        $key = mb_strtolower($number);
        if (mb_strlen($number) > 255) {
            $e['accessionNumber'] = __('Accession number is longer than 255 characters.');
        } elseif ($number !== '' && isset($seen[$key])) {
            $e['accessionNumber'] = __('Accession number :n is also on row :row.', ['n' => $number, 'row' => $seen[$key]]);
        } elseif ($number !== '' && DB::table('accession')->where('identifier', $number)->exists()) {
            $e['accessionNumber'] = __('An accession with number :n already exists.', ['n' => $number]);
        }
        $seen[$key] ??= $rowNumber;
        $date = $this->text($f, 'acquisitionDate');
        if ($date !== '' && GridEntryService::fullDate($date, false) === null) {
            $e['acquisitionDate'] = __('Use YYYY, YYYY-MM or YYYY-MM-DD.');
        }
        foreach (self::TERMS as $field => [, $taxonomy]) {
            if ($this->text($f, $field) !== '' && ! IngestFields::termId($f[$field], $taxonomy)) {
                $e[$field] = __('":value" is not in the list for this field.', ['value' => $this->text($f, $field)]);
            }
        }
        $e += $this->listProblems($f, 'accessionEventTypes', self::EVENT_TYPES);

        return $e + $this->listProblems($f, 'alternativeIdentifierTypes', self::ALT_ID_TYPES) + $this->eventDateProblems($f);
    }

    /** Create the accession of a row; returns its id. */
    public function create(array $f): int
    {
        $culture = IngestFields::culture($f);
        $service = new AccessionService($culture);
        $number = $this->text($f, 'accessionNumber');
        $data = ['identifier' => $number !== '' ? $number : $service->nextAccessionNumber(),
            'date' => GridEntryService::fullDate($this->text($f, 'acquisitionDate'), false)];
        foreach (self::TEXT as $field => $column) {
            $data[$column] = $this->text($f, $field) ?: null;
        }
        foreach (self::TERMS as $field => [$column, $taxonomy]) {
            $data[$column] = IngestFields::termId($this->text($f, $field), $taxonomy);
        }
        $data['processing_priority_id'] ??= $service->defaultPriorityTermId();

        return DB::transaction(function () use ($service, $data, $f, $culture) {
            $id = $service->create($data);
            if ($donorId = $this->donor($f, $culture)) {
                $service->linkDonor($id, $donorId);
            }
            $service->saveAccessionEvents($id, $this->events($f));
            $this->alternativeIdentifiers($id, $f, $culture);
            IngestRowExtras::container($id, $f, $culture);

            return $id;
        });
    }

    /** The row's file as an attachment of the accession. The file is moved. */
    public function attach(int $accessionId, string $path, ?int $userId): int
    {
        $name = basename($path);

        return (new AccessionIntakeService)->storeAttachment($accessionId, new UploadedFile($path, $name, null, null, true), null, null, $userId);
    }

    private function donor(array $f, string $culture): ?int
    {
        $name = $this->text($f, 'donorName');
        if ($name === '') {
            return null;
        }
        $id = DB::table('donor')->join('actor_i18n as ai', 'ai.id', '=', 'donor.id')
            ->whereRaw('LOWER(TRIM(ai.authorized_form_of_name)) = ?', [mb_strtolower($name)])->orderBy('donor.id')->value('donor.id');
        if ($id) {
            return (int) $id; // an existing donor is linked, never overwritten
        }

        return (int) (new \AhgDonorManage\Services\DonorService($culture))->create([
            'authorized_form_of_name' => $name,
            'contacts' => [[
                'primary_contact' => 1, 'contact_person' => $this->text($f, 'donorContactPerson') ?: null,
                'street_address' => $this->text($f, 'donorStreetAddress') ?: null, 'city' => $this->text($f, 'donorCity') ?: null,
                'region' => $this->text($f, 'donorRegion') ?: null, 'postal_code' => $this->text($f, 'donorPostalCode') ?: null,
                'country_code' => $this->text($f, 'donorCountry') ?: null, 'telephone' => $this->text($f, 'donorTelephone') ?: null,
                'fax' => $this->text($f, 'donorFax') ?: null, 'email' => $this->text($f, 'donorEmail') ?: null,
                'note' => $this->text($f, 'donorNote') ?: null,
            ]],
        ]);
    }

    private function events(array $f): array
    {
        $dates = $this->list($f, 'accessionEventDates');
        $agents = $this->list($f, 'accessionEventAgents');
        $notes = $this->list($f, 'accessionEventNotes');
        $rows = [];
        foreach ($this->list($f, 'accessionEventTypes') as $i => $type) {
            $rows[] = ['eventType' => IngestFields::termId($type, self::EVENT_TYPES), 'date' => GridEntryService::fullDate($dates[$i] ?? '', false),
                'agent' => $agents[$i] ?? '', 'note' => $notes[$i] ?? ''];
        }

        return $rows;
    }

    private function alternativeIdentifiers(int $id, array $f, string $culture): void
    {
        $types = $this->list($f, 'alternativeIdentifierTypes');
        $notes = $this->list($f, 'alternativeIdentifierNotes');
        $default = DB::table('term')->where('taxonomy_id', self::ALT_ID_TYPES)->orderBy('id')->value('id');
        $rows = [];
        foreach ($this->list($f, 'alternativeIdentifiers') as $i => $value) {
            $rows[] = ['identifier' => $value, 'note' => $notes[$i] ?? '',
                'identifierType' => IngestFields::termId($types[$i] ?? '', self::ALT_ID_TYPES) ?? $default];
        }
        if ($rows) {
            (new AccessionRelatedDataService($culture))->saveAlternativeIdentifiers($id, $rows);
        }
    }

    private function listProblems(array $f, string $field, int $taxonomy): array
    {
        foreach ($this->list($f, $field) as $name) {
            if ($name !== '' && ! IngestFields::termId($name, $taxonomy)) {
                return [$field => __('":value" is not in the list for this field.', ['value' => $name])];
            }
        }

        return [];
    }

    private function eventDateProblems(array $f): array
    {
        $dates = $this->list($f, 'accessionEventDates');
        foreach ($this->list($f, 'accessionEventTypes') as $i => $type) {
            if ($type !== '' && GridEntryService::fullDate($dates[$i] ?? '', false) === null) {
                return ['accessionEventDates' => __('Each event needs a date: YYYY, YYYY-MM or YYYY-MM-DD.')];
            }
        }

        return [];
    }

    /** @return list<string> */
    private function list(array $f, string $field): array
    {
        $v = $this->text($f, $field);

        return $v === '' ? [] : array_map('trim', explode('|', $v));
    }

    private function text(array $f, string $key): string
    {
        return is_scalar($f[$key] ?? null) ? trim((string) $f[$key]) : '';
    }
}
