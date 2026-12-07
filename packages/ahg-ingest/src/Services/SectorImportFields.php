<?php

/**
 * SectorImportFields - the columns a gallery or museum spreadsheet can carry.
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

/**
 * One list per sector, used by the Map step (target fields and their
 * labels), by the auto-mapping of uploaded column headings, and by the
 * downloadable templates. The field names are the names the gallery and
 * museum edit forms post (CcoTemplateService), so a mapped row is stored by
 * the same services and the same rules as a record typed into the editor.
 */
final class SectorImportFields
{
    /** Field => [label, other headings it is recognised by]. Shared by both sectors. */
    private const COMMON = [
        'object_number' => ['Object number', ['accession number', 'accession no', 'acc no', 'inventory number', 'inventory no', 'catalogue number', 'catalog number', 'object no', 'object id', 'identifier', 'reference', 'reference number', 'ref no', 'objectnumber']],
        'title' => ['Title', ['title of work', 'artwork title', 'work title', 'name of work']],
        'creator' => ['Artist / creator', ['artist', 'artist name', 'maker', 'creator', 'author', 'painter', 'sculptor', 'photographer', 'artist maker']],
        'creator_role' => ['Creator role', ['role', 'artist role', 'maker role']],
        'creation_date_display' => ['Date', ['date', 'date made', 'year', 'creation date', 'date of work', 'dated', 'circa']],
        'creation_date_earliest' => ['Earliest date', ['date from', 'start date', 'earliest', 'year from']],
        'creation_date_latest' => ['Latest date', ['date to', 'end date', 'latest', 'year to']],
        'creation_place' => ['Place made', ['place', 'place of creation', 'country', 'origin', 'place of origin']],
        'work_type' => ['Work type', ['object type', 'type', 'type of work', 'category']],
        'classification' => ['Classification', []],
        'materials_display' => ['Medium', ['medium', 'media', 'materials', 'material', 'medium materials', 'technique and medium']],
        'techniques' => ['Techniques', ['technique']],
        'support' => ['Support', ['ground', 'substrate']],
        'dimensions_display' => ['Dimensions', ['dimensions', 'size', 'measurements', 'dimension']],
        'height_value' => ['Height', ['height cm']],
        'width_value' => ['Width', ['width cm']],
        'depth_value' => ['Depth', ['depth cm']],
        'credit_line' => ['Credit line', ['credit', 'acquisition credit']],
        'location_within_repository' => ['Location', ['current location', 'storage location', 'store', 'shelf', 'room']],
        'description' => ['Description', ['scope and content', 'about', 'label text', 'physical description']],
        'inscriptions' => ['Inscriptions', ['inscription']],
        'signature' => ['Signature', ['signed']],
        'marks' => ['Marks and labels', ['labels']],
        'style' => ['Style', []],
        'period' => ['Period', []],
        'culture' => ['Culture / people', ['cultural context']],
        'provenance' => ['Provenance', ['ownership history', 'provenance history']],
        'edition_number' => ['Edition number', []],
        'edition_size' => ['Edition size', []],
        'condition_summary' => ['Condition', ['condition summary']],
        'condition_notes' => ['Condition notes', []],
        'rights_statement' => ['Copyright / rights statement', ['copyright', 'rights']],
        'copyright_holder' => ['Copyright holder', []],
        'digitalObjectPath' => ['Image file (path on the server)', ['image', 'image path', 'file', 'digital object path']],
    ];

    /** Gallery only: exhibition history and a valuation (gallery_valuation). */
    private const GALLERY = [
        'exhibition_history' => ['Exhibition history', ['exhibitions']],
        'valuation_amount' => ['Value', ['valuation', 'insurance value', 'insured value', 'estimated value', 'market value', 'value amount']],
        'valuation_currency' => ['Value currency', ['currency']],
        'valuation_date' => ['Valuation date', ['date valued', 'value date']],
    ];

    /** Museum only. */
    private const MUSEUM = [
        'object_name' => ['Object name', ['objectname', 'name of object']],
        'number_of_objects' => ['Number of objects', ['quantity', 'count', 'number of parts']],
    ];

    /**
     * Template columns, in order, with one fictional sample row. A value
     * column is in the gallery template only.
     */
    private const TEMPLATE = [
        'object_number' => 'GAL-2026-001', 'title' => 'Harbour at Dusk', 'creator' => 'Example Artist',
        'creator_role' => 'Painter', 'creation_date_display' => 'c. 1965', 'creation_date_earliest' => '1964',
        'creation_date_latest' => '1966', 'materials_display' => 'Oil on canvas', 'support' => 'Canvas',
        'dimensions_display' => '60 x 90 cm', 'work_type' => 'Painting', 'credit_line' => 'Gift of a private donor, 1990',
        'location_within_repository' => 'Store A, rack 3', 'description' => 'A harbour scene at dusk.',
        'valuation_amount' => '150000', 'valuation_currency' => '',
    ];

    /** 'gallery' or 'museum' when the session imports sector records, else null. */
    public static function sectorOf(object $session): ?string
    {
        if (($session->source ?? 'wizard') !== 'wizard') {
            return null; // SharePoint / scanner sessions keep their own commit rules
        }
        $sector = strtolower((string) ($session->sector ?? ''));
        if (in_array($sector, ['gallery', 'museum'], true)) {
            return $sector;
        }

        return ['cco' => 'gallery', 'spectrum' => 'museum'][strtolower((string) ($session->standard ?? ''))] ?? null;
    }

    /** @return array<string, array{0: string, 1: list<string>}> */
    public static function definitions(string $sector): array
    {
        return self::COMMON + ($sector === 'museum' ? self::MUSEUM : self::GALLERY);
    }

    /** @return list<string> field names, for the Map step dropdown */
    public static function fields(string $sector): array
    {
        return array_keys(self::definitions($sector));
    }

    /** @return array<string, string> field => translated label */
    public static function labels(string $sector): array
    {
        return array_map(fn ($d) => __($d[0]), self::definitions($sector));
    }

    /**
     * The field a column heading maps to: the field's own name, its label or
     * one of its other headings, compared without case, spaces or punctuation.
     * Archival sessions also recognise the template's event date columns.
     */
    public static function autoMap(string $heading, ?string $sector, array $targetFields): ?string
    {
        $norm = fn (string $x) => strtolower((string) preg_replace('/[^a-z0-9]/i', '', $x));
        $key = $norm($heading);
        $names = [];
        foreach ($targetFields as $f) {
            $names[$norm($f)] = $f;
        }
        if ($sector !== null) {
            foreach (self::definitions($sector) as $field => [$label, $aliases]) {
                foreach ([$label, ...$aliases] as $name) {
                    $names[$norm($name)] ??= $field;
                }
            }
        } else {
            $names += ['eventdates' => 'creationDates', 'eventstartdates' => 'creationDatesStart', 'eventenddates' => 'creationDatesEnd',
                'eventstartdate' => 'creationDatesStart', 'eventenddate' => 'creationDatesEnd', 'dates' => 'creationDates'];
        }

        return $names[$key] ?? null;
    }

    /** @return array{0: list<string>, 1: list<string>} template headings and the sample row */
    public static function template(string $sector): array
    {
        $labels = array_map(fn ($d) => $d[0], self::definitions($sector));
        $sample = array_intersect_key(self::TEMPLATE, $labels);
        if ($sector === 'museum') {
            $sample = ['object_number' => 'MUS-2026-001', 'object_name' => 'Bowl'] + $sample;
            $sample['work_type'] = 'Ceramic';
            $sample['materials_display'] = 'Earthenware';
        }

        return [array_values(array_map(fn ($f) => $labels[$f], array_keys($sample))), array_values($sample)];
    }
}
