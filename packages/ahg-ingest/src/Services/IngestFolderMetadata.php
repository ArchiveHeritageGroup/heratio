<?php

/**
 * IngestFolderMetadata - the Map step of a folder import: one record per
 * file, with the details typed once and applied to every record, and an
 * optional running number as the identifier.
 *
 * The screen existed but the controller never showed it and nothing read it.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

class IngestFolderMetadata
{
    /** Fields that make no sense once for a whole folder. */
    private const PER_ROW = ['legacyId', 'parentId', 'digitalObjectPath', 'publicationStatus'];

    private const LONG = ['scopeAndContent', 'archivalHistory', 'acquisition', 'appraisal', 'accruals', 'arrangement', 'accessConditions',
        'reproductionConditions', 'physicalCharacteristics', 'findingAids', 'locationOfOriginals', 'locationOfCopies', 'relatedUnitsOfDescription',
        'publicationNote', 'generalNote', 'archivistNote', 'biographicalHistory', 'processingNotes', 'locationInformation', 'abstract',
        'tableOfContents', 'description', 'condition_notes', 'inscriptions', 'provenance', 'exhibition_history', 'rights_statement'];

    private const GROUPS = [
        'Access points' => ['subjects', 'places', 'names', 'genres'],
        'Donor' => ['donorName', 'donorContactPerson', 'donorStreetAddress', 'donorCity', 'donorRegion', 'donorPostalCode', 'donorCountry',
            'donorTelephone', 'donorFax', 'donorEmail', 'donorNote'],
        'Container' => ['physicalObjectName', 'physicalObjectLocation', 'physicalObjectType'],
        'Description control' => ['descriptionIdentifier', 'institutionResponsibleIdentifier', 'rules', 'sources', 'revisionHistory',
            'languageOfDescription', 'scriptOfDescription', 'archivistNote', 'culture'],
    ];

    private const MAIN = ['identifier', 'accessionNumber', 'object_number', 'title', 'object_name', 'levelOfDescription', 'creationDates', 'creationDatesStart',
        'creationDatesEnd', 'creators', 'creator', 'extentAndMedium', 'scopeAndContent', 'repository', 'acquisitionDate', 'acquisitionType', 'sourceOfAcquisition'];

    /** True when the session's rows all come from a folder, so there are no columns to map. */
    public static function applies(int $sessionId): bool
    {
        $types = DB::table('ingest_file')->where('session_id', $sessionId)->where('status', 'parsed')->distinct()->pluck('file_type')->all();

        return $types === ['directory'];
    }

    /** The field that holds the record's number. */
    public static function numberField(object $session): string
    {
        return IngestFields::isAccession($session) ? 'accessionNumber' : (SectorImportFields::sectorOf($session) ? 'object_number' : 'identifier');
    }

    /** The screen's sections: label and fields (label, type, options, help). */
    public static function groups(object $session): array
    {
        $labels = array_diff_key(IngestFields::labels($session), array_flip(self::PER_ROW));
        $out = [];
        $take = function (string $label, array $fields) use (&$labels, &$out, $session) {
            $in = array_intersect_key($labels, array_flip($fields));
            if ($in) {
                $out[$label] = ['label' => $label, 'fields' => array_map(fn ($f) => self::field($f, $in[$f], $session), array_combine(array_keys($in), array_keys($in)))];
                $labels = array_diff_key($labels, $in);
            }
        };
        $take(__('Main details'), self::MAIN);
        $groups = [];
        foreach (self::GROUPS as $name => $fields) {
            // "culture" is the culture or people of an object in a gallery or museum import, not a language.
            $groups[__($name)] = SectorImportFields::sectorOf($session) ? array_diff($fields, ['culture']) : $fields;
        }
        $take(__('Other details'), array_diff(array_keys($labels), ...array_values($groups)));
        foreach ($groups as $label => $fields) {
            $take($label, $fields);
        }

        return $out;
    }

    private static function field(string $name, string $label, object $session): array
    {
        $taxonomies = ['levelOfDescription' => 34, 'acquisitionType' => 63, 'resourceType' => 62, 'processingStatus' => 65, 'processingPriority' => 64, 'physicalObjectType' => 48];
        $help = match (true) {
            $name === 'title' => __('Put before the title made from each file name.'),
            $name === self::numberField($session) => __('Use the running number above to give every record its own number.'),
            in_array($name, ['subjects', 'places', 'names', 'genres', 'creators'], true) => __('Separate several values with |.'),
            in_array($name, ['creationDatesStart', 'creationDatesEnd', 'acquisitionDate', 'creation_date_earliest', 'creation_date_latest'], true) => __('YYYY, YYYY-MM or YYYY-MM-DD'),
            default => null,
        };

        return ['label' => $label, 'help' => $help,
            'type' => isset($taxonomies[$name]) ? 'select' : (in_array($name, self::LONG, true) ? 'textarea' : 'text'),
            'options' => isset($taxonomies[$name]) ? self::terms($taxonomies[$name]) : []];
    }

    private static function terms(int $taxonomy): array
    {
        return DB::table('term')
            ->tap(fn ($q) => \AhgCore\Support\I18nFallback::join($q, 'term_i18n', 'term.id', app()->getLocale(), required: true))
            ->where('term.taxonomy_id', $taxonomy)->orderBy('term.lft')->orderBy('term.id')
            ->pluck(\AhgCore\Support\I18nFallback::col('term_i18n', 'name', 'name'))
            ->filter(fn ($n) => (string) $n !== '')->unique()->values()->all();
    }

    /** The values typed before, to show them again. */
    public static function saved(object $session): array
    {
        return (json_decode((string) ($session->config ?? ''), true) ?: [])['folder_metadata'] ?? [];
    }

    /** Put the typed details on every row, next to what came from the file itself. */
    public function apply(object $session, array $input): void
    {
        $allowed = IngestFields::labels($session);
        $values = array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', array_intersect_key($input, $allowed)), 'strlen');
        $count = ! empty($input['_enable_counter']);
        $number = max(1, (int) ($input['_counter_start'] ?? 1));
        $pad = max(1, min(10, (int) ($input['_counter_padding'] ?? 4)));
        $prefix = mb_substr(trim((string) ($input['_counter_prefix'] ?? '')), 0, 100);

        foreach (DB::table('ingest_row')->where('session_id', $session->id)->orderBy('row_number')->get() as $row) {
            $own = json_decode((string) $row->data, true) ?: []; // the file's own title, path and source, so a second save starts afresh
            $fields = $values + $own;
            if (isset($values['title'])) {
                $fields['title'] = $values['title'].' - '.($own['title'] ?? $row->title);
            }
            if ($count) {
                $fields[self::numberField($session)] = $prefix.str_pad((string) $number++, $pad, '0', STR_PAD_LEFT);
            }
            DB::table('ingest_row')->where('id', $row->id)->update([
                'enriched_data' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                'title' => mb_substr((string) $fields['title'], 0, 1000),
                'level_of_description' => $fields['levelOfDescription'] ?? null,
            ]);
        }
        $config = json_decode((string) ($session->config ?? ''), true) ?: [];
        $config['folder_metadata'] = $values + ['_enable_counter' => $count ? 1 : 0, '_counter_prefix' => $prefix,
            '_counter_start' => max(1, (int) ($input['_counter_start'] ?? 1)), '_counter_padding' => $pad];
        DB::table('ingest_session')->where('id', $session->id)->update(['config' => json_encode($config), 'updated_at' => now()]);
    }
}
