<?php

/**
 * SectorRecordWriter - ingest rows that become gallery or museum records.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgIngest\Services;

use AhgCore\Constants\TermId;
use AhgCore\Services\CcoTemplateService;
use AhgCore\Support\EventRow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The wizard's commit wrote a plain description for every row, whatever the
 * sector: an artwork spreadsheet lost its artist, medium, dimensions, dates
 * and gallery marker (audit I1-I3, 7 Dec 2026). A gallery or museum row now
 * goes through GalleryService / MuseumService::create, the services the
 * edit forms use, with the row shaped as the form posts it
 * (CcoTemplateService::mapFormInput). On top of that come what the form
 * does after a save: the creator authority as the Creation event
 * (EventRow::setCreator), the template, and for a gallery a valuation.
 *
 * Also holds the per-row extras every session gets: creation date events,
 * the creator authority of an archival row, the ISAD text fields and the
 * chosen publication status.
 */
class SectorRecordWriter
{
    /** ISAD text columns a mapped archival row carries into the record. */
    private const ISAD_TEXT = [
        'archivalHistory', 'acquisition', 'appraisal', 'accruals', 'arrangement', 'accessConditions',
        'reproductionConditions', 'physicalCharacteristics', 'findingAids', 'locationOfOriginals',
        'locationOfCopies', 'relatedUnitsOfDescription', 'alternateTitle', 'edition', 'sources', 'rules', 'revisionHistory',
        'descriptionIdentifier', 'institutionResponsibleIdentifier',
    ];

    /** Mapped fields that are not form fields (handled here, not by the record service). */
    private const NOT_FORM = ['creator', 'valuation_amount', 'valuation_currency', 'valuation_date', 'digitalObjectPath', 'object_name', 'number_of_objects'];

    /** Indexed / older columns the show pages read, filled from the display field when the row has no value of its own. */
    private const ALSO = [
        'materials_display' => 'materials', 'dimensions_display' => 'dimensions',
        'location_within_repository' => 'current_location', 'condition_summary' => 'condition_description',
        'object_name' => 'object_type', 'number_of_objects' => 'components_count',
    ];

    /**
     * Problems with one gallery or museum row, field => message. $seen
     * carries the object numbers of earlier rows (lower case => row number).
     */
    public function validate(array $f, string $sector, int $rowNumber, array &$seen): array
    {
        $e = [];
        $title = $this->text($f, 'title');
        if ($title === '') {
            $e['title'] = __('Title is required.');
        } elseif (mb_strlen($title) > 1024) {
            $e['title'] = __('Title is longer than 1024 characters.');
        }
        $number = $this->text($f, 'object_number');
        $key = mb_strtolower($number);
        if ($number === '') {
            $e['object_number'] = __('Object number is required.');
        } elseif (isset($seen[$key])) {
            $e['object_number'] = __('Object number :n is also on row :row.', ['n' => $number, 'row' => $seen[$key]]);
        } elseif ($this->numberExists($number, $sector)) {
            $e['object_number'] = __('A record with object number :n already exists.', ['n' => $number]);
        }
        $seen[$key] ??= $rowNumber;
        if (mb_strlen($this->text($f, 'creator')) > 512) {
            $e['creator'] = __('Artist / creator is longer than 512 characters.');
        }

        return $e + $this->dateProblems($f) + $this->valueProblems($f);
    }

    /**
     * Create the gallery or museum record for a row. Returns the new
     * information_object id, or null when the session is not a sector import.
     */
    public function create(object $session, array $f, ?int $parentId = null): ?int
    {
        $sector = IngestFields::isAccession($session) ? null : SectorImportFields::sectorOf($session);
        if ($sector === null) {
            return null;
        }
        $culture = app()->getLocale();
        $service = $sector === 'gallery'
            ? new \AhgGallery\Services\GalleryService
            : new \AhgMuseum\Services\MuseumService($culture);
        $slug = $service->create($this->formData($session, $f, $parentId), $culture);
        $ioId = (int) \AhgCore\Models\Slug::idFor($slug);

        $workType = strtolower($this->text($f, 'work_type'));
        if (CcoTemplateService::exists($workType, $sector)) {
            CcoTemplateService::storeTemplate($ioId, $workType);
        }
        $this->creationEvent($ioId, $this->text($f, 'creation_date_display'),
            GridEntryService::fullDate($this->text($f, 'creation_date_earliest'), false),
            GridEntryService::fullDate($this->text($f, 'creation_date_latest'), true), $culture);
        $actorId = $this->authority($this->text($f, 'creator'), (int) ($session->output_create_authorities ?? 1) === 1, $culture);
        if ($actorId) {
            EventRow::setCreator($ioId, $actorId, $culture);
        }
        if ($sector === 'gallery') {
            $this->valuation($ioId, $f, $session);
        }

        return $ioId;
    }

    /**
     * Ingest meta pointing at a record created above, so ingestFile() finds
     * it (by parent and identifier) and only attaches the file.
     */
    public function existingRecordMeta(int $ioId, array $meta): array
    {
        $io = DB::table('information_object')->where('id', $ioId)->first(['identifier', 'parent_id']);
        $meta['identifier'] = $io->identifier;
        $meta['parent_id'] = (int) $io->parent_id;

        return $meta;
    }

    /** The ISAD text fields of a mapped archival row, for InformationObjectService::create. */
    public function isadText(array $f): array
    {
        return array_filter(array_intersect_key($f, array_flip(self::ISAD_TEXT)), fn ($v) => $v !== null && $v !== '');
    }

    /**
     * After any row's record exists: its creation dates as Creation events
     * and the publication status chosen on the Configure step.
     */
    public function afterCreate(int $ioId, object $session, array $fields): void
    {
        if ($ioId <= 0) {
            return;
        }
        $culture = SectorImportFields::sectorOf($session) ? 'en' : IngestFields::culture($fields);
        $this->creationEvents($ioId, $fields, $culture);
        // An archival row's "creators" column links (or creates) the creator authority.
        $actorId = $this->authority(trim(explode('|', $this->text($fields, 'creators'))[0]), (int) ($session->output_create_authorities ?? 1) === 1, $culture);
        if ($actorId) {
            EventRow::setCreator($ioId, $actorId, $culture);
        }
        $status = json_decode((string) ($session->config ?? ''), true)['publication_status'] ?? null;
        $statusId = ['published' => TermId::PUBLICATION_STATUS_PUBLISHED, 'draft' => TermId::PUBLICATION_STATUS_DRAFT][$status] ?? null;
        if ($statusId) {
            \AhgCore\Support\StatusRow::set($ioId, TermId::STATUS_TYPE_PUBLICATION, $statusId, ['serial_number' => 0]);
        }
    }

    /**
     * Creation dates as creation events (heratio#1581), as the AHG Extensions
     * for AtoM ingest does: creationDates is the display text kept as entered,
     * creationDatesStart / creationDatesEnd become a full date range (a year or
     * year-month becomes its first or last day), and "|" separates several
     * events. The template's eventDates / eventStartDates / eventEndDates
     * columns are read too (audit I3: they were never imported). Fail-soft: a
     * bad date never breaks the row.
     */
    public function creationEvents(int $ioId, array $fields, string $culture = 'en'): void
    {
        $split = function (string ...$keys) use ($fields) {
            $v = collect($keys)->map(fn ($k) => $fields[$k] ?? null)->first(fn ($x) => $x !== null && $x !== '');

            return array_map('trim', explode('|', (string) $v));
        };
        $dates = $split('creationDates', 'creation_dates', 'eventDates');
        $starts = $split('creationDatesStart', 'creation_dates_start', 'eventStartDates', 'eventStartDate');
        $ends = $split('creationDatesEnd', 'creation_dates_end', 'eventEndDates', 'eventEndDate');
        $n = max(count($dates), count($starts), count($ends));
        for ($i = 0; $i < $n; $i++) {
            $this->creationEvent($ioId, $dates[$i] ?? '', GridEntryService::fullDate($starts[$i] ?? '', false),
                GridEntryService::fullDate($ends[$i] ?? '', true), $culture);
        }
    }

    /** The row as the gallery / museum edit form would post it. */
    private function formData(object $session, array $f, ?int $parentId): array
    {
        $data = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : $v, $f);
        $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
        foreach (self::ALSO as $from => $to) {
            if (isset($data[$from]) && ! isset($data[$to])) {
                $data[$to] = $data[$from];
            }
        }
        if (isset($data['creator'])) {
            $data['creator_display'] ??= $data['creator'];
            $data['creator_identity'] = $data['creator'];
        }
        foreach (['creation_date_earliest' => false, 'creation_date_latest' => true] as $col => $end) {
            $data[$col] = GridEntryService::fullDate((string) ($data[$col] ?? ''), $end);
        }
        $data = array_diff_key($data, array_flip(self::NOT_FORM));
        $data['parent_id'] = $parentId ?: 1;
        $data['repository_id'] = $session->repository_id ?: null;

        return CcoTemplateService::mapFormInput($data);
    }

    /** One Creation event (no actor yet); nothing when there is no date at all. */
    private function creationEvent(int $ioId, string $display, ?string $start, ?string $end, string $culture): void
    {
        if ($display === '' && ! $start && ! $end) {
            return;
        }
        try {
            $eventId = DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('event')->insert([
                'id' => $eventId, 'type_id' => TermId::EVENT_TYPE_CREATION, 'object_id' => $ioId,
                'start_date' => $start, 'end_date' => $end, 'source_culture' => $culture,
            ]);
            DB::table('event_i18n')->insert(['id' => $eventId, 'culture' => $culture, 'date' => $display !== '' ? $display : null]);
        } catch (\Throwable $e) {
            Log::warning('[ingest] creation event skipped for io '.$ioId.': '.$e->getMessage());
        }
    }

    /**
     * The authority record (actor) named $name: an existing one with that
     * authorised form of name (case and outer spaces ignored), else a new
     * person authority when the session may create authorities.
     */
    private function authority(string $name, bool $mayCreate, string $culture): ?int
    {
        if ($name === '') {
            return null;
        }
        $id = DB::table('actor_i18n as ai')->join('object as o', 'o.id', '=', 'ai.id')
            ->where('o.class_name', 'QubitActor')
            ->whereRaw('LOWER(TRIM(ai.authorized_form_of_name)) = ?', [mb_strtolower($name)])
            ->orderBy('ai.id')->value('ai.id');
        if ($id || ! $mayCreate) {
            return $id ? (int) $id : null;
        }

        return (new \AhgActorManage\Services\ActorService($culture))->create([
            'authorized_form_of_name' => $name,
            'entity_type_id' => TermId::ACTOR_ENTITY_PERSON,
        ]);
    }

    /** A gallery row's value as the artwork's current valuation. */
    private function valuation(int $ioId, array $f, object $session): void
    {
        $amount = $this->amount($this->text($f, 'valuation_amount'));
        if ($amount === null) {
            return;
        }
        $currencies = \AhgCore\Support\DropdownOptions::codes('gallery_valuation_currency', []);
        $types = \AhgCore\Support\DropdownOptions::codes('gallery_valuation_type', ['insurance']);
        app(\AhgGallery\Services\GalleryValuationService::class)->save([
            'object_id' => $ioId,
            'valuation_type' => $types[0] ?? 'insurance',
            'value_amount' => $amount,
            'currency' => strtoupper($this->text($f, 'valuation_currency')) ?: ($currencies[0] ?? null),
            'valuation_date' => GridEntryService::fullDate($this->text($f, 'valuation_date'), false) ?? now()->toDateString(),
            'notes' => __('Recorded on import (ingest session :id).', ['id' => $session->id]),
        ], true, null, $session->user_id ?? null);
    }

    private function dateProblems(array $f): array
    {
        $e = [];
        foreach (['creation_date_earliest', 'creation_date_latest', 'valuation_date'] as $col) {
            $v = $this->text($f, $col);
            if ($v !== '' && ! GridEntryService::isIsoDate($v)) {
                $e[$col] = __('Use YYYY, YYYY-MM or YYYY-MM-DD (found ":v").', ['v' => $v]);
            }
        }
        $from = GridEntryService::fullDate($this->text($f, 'creation_date_earliest'), false);
        $to = GridEntryService::fullDate($this->text($f, 'creation_date_latest'), true);
        if (! isset($e['creation_date_earliest']) && ! isset($e['creation_date_latest']) && $from && $to && $from > $to) {
            $e['creation_date_latest'] = __('Latest date is before the earliest date.');
        }

        return $e;
    }

    private function valueProblems(array $f): array
    {
        $e = [];
        $value = $this->text($f, 'valuation_amount');
        if ($value !== '' && $this->amount($value) === null) {
            $e['valuation_amount'] = __('Value must be a number (found ":v").', ['v' => $value]);
        }
        $currency = strtoupper($this->text($f, 'valuation_currency'));
        $codes = \AhgCore\Support\DropdownOptions::codes('gallery_valuation_currency', []);
        if ($currency !== '' && $codes && ! in_array($currency, $codes, true)) {
            $e['valuation_currency'] = __('Unknown currency ":c". Use one of: :list.', ['c' => $currency, 'list' => implode(', ', $codes)]);
        }

        return $e;
    }

    /** Spaces, thousands commas and currency symbols are dropped ("R 150,000.00" is 150000); a dot is the decimal point. */
    private function amount(string $v): ?float
    {
        $clean = preg_replace('/[^\d.\-]/', '', $v);

        return $v !== '' && is_numeric($clean) && (float) $clean >= 0 ? round((float) $clean, 2) : null;
    }

    private function numberExists(string $number, string $sector): bool
    {
        return DB::table('information_object as io')
            ->join('display_object_config as d', 'd.object_id', '=', 'io.id')
            ->where('d.object_type', $sector)->where('io.identifier', $number)->exists();
    }

    private function text(array $f, string $key): string
    {
        return is_scalar($f[$key] ?? null) ? trim((string) $f[$key]) : '';
    }
}
