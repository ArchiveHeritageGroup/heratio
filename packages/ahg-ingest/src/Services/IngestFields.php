<?php

/**
 * IngestFields - the archival and accession fields a column can map to: their
 * labels, the other headings they are known by, and the small lookups
 * (level, repository, term, culture) validation and commit share.
 * Gallery and museum fields are in SectorImportFields.
 *
 * Every field listed here is stored by the commit.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

class IngestFields
{
    public const TAXONOMY_LEVEL = 34;

    /** field => [label, other headings] */
    private const ISAD = [
        'identifier' => ['Identifier', ['reference code', 'unitid', 'reference']],
        'title' => ['Title', ['unittitle']],
        'alternateTitle' => ['Alternate title', []],
        'levelOfDescription' => ['Level of description', ['level']],
        'creationDates' => ['Dates (display)', ['dates', 'eventDates', 'unitdate', 'date']],
        'creationDatesStart' => ['Start date', ['eventStartDates', 'eventStartDate']],
        'creationDatesEnd' => ['End date', ['eventEndDates', 'eventEndDate']],
        'extentAndMedium' => ['Extent and medium', ['extent', 'physdesc']],
        'creators' => ['Creators', ['creator', 'origination', 'eventActors']],
        'biographicalHistory' => ['Biographical / administrative history of the creator', ['bioghist', 'eventActorHistories']],
        'repository' => ['Repository', []],
        'archivalHistory' => ['Archival history', ['custodhist']],
        'acquisition' => ['Immediate source of acquisition', ['acqinfo']],
        'scopeAndContent' => ['Scope and content', ['scopecontent', 'description']],
        'appraisal' => ['Appraisal, destruction and scheduling', []],
        'accruals' => ['Accruals', []],
        'arrangement' => ['System of arrangement', []],
        'accessConditions' => ['Conditions governing access', ['accessrestrict']],
        'reproductionConditions' => ['Conditions governing reproduction', ['userestrict']],
        'language' => ['Language codes of the material', []],
        'script' => ['Script codes of the material', []],
        'languageNote' => ['Language and script note', ['langmaterial']],
        'physicalCharacteristics' => ['Physical characteristics and technical requirements', ['phystech']],
        'findingAids' => ['Finding aids', ['otherfindaid']],
        'locationOfOriginals' => ['Existence and location of originals', ['originalsloc']],
        'locationOfCopies' => ['Existence and location of copies', ['altformavail']],
        'relatedUnitsOfDescription' => ['Related units of description', ['relatedmaterial']],
        'publicationNote' => ['Publication note', ['bibliography']],
        'generalNote' => ['General note', ['note', 'odd']],
        'archivistNote' => ['Archivist note', []],
        'subjects' => ['Subjects', ['subject', 'subjectAccessPoints']],
        'places' => ['Places', ['place', 'placeAccessPoints']],
        'names' => ['Names', ['nameAccessPoints']],
        'genres' => ['Genres', ['genre', 'genreAccessPoints']],
        'descriptionIdentifier' => ['Description identifier', []],
        'institutionResponsibleIdentifier' => ['Institution identifier', ['institutionIdentifier']],
        'rules' => ['Rules or conventions', []],
        'sources' => ['Sources', []],
        'revisionHistory' => ['Dates of creation, revision and deletion', []],
        'languageOfDescription' => ['Language codes of the description', []],
        'scriptOfDescription' => ['Script codes of the description', []],
        'alternativeIdentifiers' => ['Alternative identifiers', []],
        'alternativeIdentifierLabels' => ['Alternative identifier labels', []],
        'physicalObjectName' => ['Container name', []],
        'physicalObjectLocation' => ['Container location', []],
        'physicalObjectType' => ['Container type', []],
        'publicationStatus' => ['Publication status', []],
        'digitalObjectPath' => ['File (path on the server)', ['file', 'file path', 'digital object path']],
        'legacyId' => ['Legacy ID', []],
        'parentId' => ['Parent ID (legacy ID of the parent)', ['qubitParentSlug']],
        'culture' => ['Language of the record', []],
    ];

    private const ACCESSION = [
        'accessionNumber' => ['Accession number', ['accession no', 'acc no', 'accno', 'identifier']],
        'title' => ['Title', []],
        'acquisitionDate' => ['Acquisition date', ['date received', 'received date', 'date of acquisition', 'date']],
        'acquisitionType' => ['Acquisition type', ['type of acquisition']],
        'sourceOfAcquisition' => ['Immediate source of acquisition', ['source', 'source of acquisition', 'provenance']],
        'locationInformation' => ['Location information', ['location', 'storage location']],
        'resourceType' => ['Resource type', ['material type']],
        'archivalHistory' => ['Archival/Custodial history', ['archival history', 'custodial history']],
        'scopeAndContent' => ['Scope and content', ['scope', 'description']],
        'appraisal' => ['Appraisal, destruction and scheduling', []],
        'physicalCharacteristics' => ['Physical condition', ['condition', 'physical characteristics']],
        'receivedExtentUnits' => ['Received extent units', ['extent', 'extent and medium']],
        'processingStatus' => ['Processing status', []],
        'processingPriority' => ['Processing priority', ['priority']],
        'processingNotes' => ['Processing notes', []],
        'donorName' => ['Donor name', ['donor']],
        'donorContactPerson' => ['Donor contact person', []],
        'donorStreetAddress' => ['Donor street address', ['donor address']],
        'donorCity' => ['Donor city', []],
        'donorRegion' => ['Donor region/province', ['donor region', 'donor province']],
        'donorPostalCode' => ['Donor postal code', []],
        'donorCountry' => ['Donor country', []],
        'donorTelephone' => ['Donor telephone', ['donor phone']],
        'donorFax' => ['Donor fax', []],
        'donorEmail' => ['Donor email', []],
        'donorNote' => ['Donor note', []],
        'accessionEventTypes' => ['Event types', []],
        'accessionEventDates' => ['Event dates', []],
        'accessionEventAgents' => ['Event agents', []],
        'accessionEventNotes' => ['Event notes', []],
        'alternativeIdentifiers' => ['Alternative identifiers', []],
        'alternativeIdentifierTypes' => ['Alternative identifier types', []],
        'alternativeIdentifierNotes' => ['Alternative identifier notes', []],
        'physicalObjectName' => ['Container name', []],
        'physicalObjectLocation' => ['Container location', []],
        'physicalObjectType' => ['Container type', []],
        'digitalObjectPath' => ['File (path on the server)', ['file', 'file path', 'digital object path']],
        'culture' => ['Language of the record', []],
    ];

    /** Extra fields per standard; canonical() says where each is stored. */
    private const EXTRA = [
        'dacs' => ['preferredCitation' => ['Preferred citation', ['prefercite']]],
        'rad' => ['editionStatement' => ['Edition statement', ['edition']], 'standardNumber' => ['Standard number', []]],
        'mods' => [
            'subTitle' => ['Subtitle', []], 'publisher' => ['Publisher', []], 'placeOfPublication' => ['Place of publication', []],
            'dateIssued' => ['Date issued', []], 'abstract' => ['Abstract', []], 'physicalDescription' => ['Physical description', []],
            'tableOfContents' => ['Table of contents', []], 'classification' => ['Classification', []],
        ],
    ];

    public static function isAccession(object $session): bool
    {
        return ($session->entity_type ?? 'description') === 'accession';
    }

    /** @return array<string, array{0: string, 1: list<string>}> */
    private static function definitions(object $session): array
    {
        return self::isAccession($session) ? self::ACCESSION : self::ISAD + (self::EXTRA[strtolower((string) ($session->standard ?? ''))] ?? []);
    }

    /** @return array<string, string> field => translated label, for any session */
    public static function labels(object $session): array
    {
        if (! self::isAccession($session) && ($sector = SectorImportFields::sectorOf($session))) {
            return SectorImportFields::labels($sector);
        }

        return array_map(fn ($d) => __($d[0]), self::definitions($session));
    }

    /** The field a column heading maps to, compared without case, spaces or punctuation. */
    public static function autoMap(string $heading, object $session): ?string
    {
        $sector = self::isAccession($session) ? null : SectorImportFields::sectorOf($session);
        if ($sector) {
            return SectorImportFields::autoMap($heading, $sector, SectorImportFields::fields($sector));
        }
        $norm = fn (string $x) => strtolower((string) preg_replace('/[^a-z0-9]/i', '', $x));
        $names = [];
        $defs = self::definitions($session);
        foreach (array_keys($defs) as $field) {
            $names[$norm($field)] = $field;
        }
        foreach ($defs as $field => [$label, $aliases]) {
            foreach ([$label, ...$aliases] as $name) {
                $names[$norm($name)] ??= $field;
            }
        }

        return $names[$norm($heading)] ?? null;
    }

    /** @return list<string> column headings of the CSV template */
    public static function templateColumns(string $kind): array
    {
        $fields = array_keys($kind === 'accession' ? self::ACCESSION : self::ISAD);
        $first = array_intersect(['legacyId', 'parentId'], $fields);

        return array_values(array_unique([...$first, ...$fields]));
    }

    /** Fields of other standards under the name the record stores them by; what has no field of its own goes to a labelled note. */
    public static function canonical(array $f): array
    {
        $f = array_filter($f, fn ($v) => is_scalar($v) && trim((string) $v) !== '');
        foreach (['Title' => 'title', 'Identifier' => 'identifier', 'level_of_description' => 'levelOfDescription', 'scope_and_content' => 'scopeAndContent',
            'extent_and_medium' => 'extentAndMedium', 'digital_object_path' => 'digitalObjectPath',
            'subTitle' => 'alternateTitle', 'abstract' => 'scopeAndContent', 'physicalDescription' => 'extentAndMedium', 'note' => 'generalNote',
            'dateIssued' => 'creationDates', 'genre' => 'genres', 'subject' => 'subjects', 'placeOfPublication' => 'places',
            'editionStatement' => 'edition', 'subjectAccessPoints' => 'subjects', 'placeAccessPoints' => 'places',
            'nameAccessPoints' => 'names', 'genreAccessPoints' => 'genres'] as $from => $to) {
            if (isset($f[$from])) {
                $f[$to] ??= $f[$from];
            }
        }
        foreach (['publisher' => __('Publisher'), 'tableOfContents' => __('Table of contents'), 'preferredCitation' => __('Preferred citation')] as $from => $label) {
            if (isset($f[$from])) {
                $f['generalNote'] = implode('|', array_filter([$f['generalNote'] ?? null, $label.': '.$f[$from]]));
            }
        }
        foreach (['standardNumber' => __('Standard number'), 'classification' => __('Classification')] as $from => $label) {
            if (isset($f[$from])) {
                $before = isset($f['alternativeIdentifiers']) ? substr_count((string) $f['alternativeIdentifiers'], '|') + 1 : 0;
                $labels = $before ? array_pad(explode('|', (string) ($f['alternativeIdentifierLabels'] ?? '')), $before, '') : [];
                $f['alternativeIdentifiers'] = implode('|', array_filter([$f['alternativeIdentifiers'] ?? null, $f[$from]]));
                $f['alternativeIdentifierLabels'] = implode('|', [...$labels, $label]);
            }
        }

        return $f;
    }

    /** The row's own language when it names one, else English, the language the import has always written. */
    public static function culture(array $f): string
    {
        $c = trim((string) ($f['culture'] ?? ''));

        return preg_match('/^[a-z]{2,3}([_@-][A-Za-z]+)?$/', $c) ? $c : 'en';
    }

    public static function levelId(?string $name): ?int
    {
        return self::termId($name, self::TAXONOMY_LEVEL);
    }

    /** A term by name in any language of the site, the interface language and English first. */
    public static function termId(?string $name, int $taxonomyId): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $id = DB::table('term as t')->join('term_i18n as ti', 'ti.id', '=', 't.id')
            ->where('t.taxonomy_id', $taxonomyId)->whereRaw('LOWER(ti.name) = ?', [mb_strtolower($name)])
            ->orderByRaw('CASE WHEN ti.culture = ? THEN 0 WHEN ti.culture = ? THEN 1 ELSE 2 END', [app()->getLocale(), 'en'])
            ->orderBy('t.id')->value('t.id');

        return $id ? (int) $id : null;
    }

    /** A repository by its name (any language) or identifier. */
    public static function repositoryId(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $id = DB::table('repository as r')->leftJoin('actor_i18n as ai', 'ai.id', '=', 'r.id')
            ->where(fn ($q) => $q->whereRaw('LOWER(TRIM(ai.authorized_form_of_name)) = ?', [mb_strtolower($name)])->orWhere('r.identifier', $name))
            ->orderBy('r.id')->value('r.id');

        return $id ? (int) $id : null;
    }
}
