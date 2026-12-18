<?php

/**
 * EntityImports - the classic import screens' writers for everything that
 * is not an archival description (heratio#1807): the parts of an authority
 * record CSV row the actor service does not take, authority record
 * relationships, events, repositories, accessions and EAC-CPF authority
 * records. Each row is written through Heratio's own create services, so an
 * imported record looks the same as one made on its edit form. Column names
 * are those of the standard example import files.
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

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;

class EntityImports
{
    private const TAXONOMY_OCCUPATION = 80;

    private const TAXONOMY_ACTOR_RELATION_TYPE = 55;

    private const TAXONOMY_REPOSITORY_TYPE = 38;

    private const TAXONOMY_THEMATIC_AREA = 72;

    private const TAXONOMY_GEOGRAPHIC_SUBREGION = 73;

    private const TAXONOMY_ACQUISITION_TYPE = 63;

    private const TAXONOMY_RESOURCE_TYPE = 62;

    private const TAXONOMY_PROCESSING_STATUS = 65;

    private const TAXONOMY_PROCESSING_PRIORITY = 64;

    private const TAXONOMY_ACCESSION_EVENT_TYPE = 83;

    /** Problems with a row that did not stop it, for the job log. */
    public array $warnings = [];

    public function __construct(private string $culture) {}

    // ─── Authority records ──────────────────────────────────────────

    /**
     * The authority CSV columns ActorService::create does not take: status,
     * level of detail, parallel / standardized / other names, occupations
     * (with their notes), and subject and place access points.
     */
    public function authorityExtras(int $actorId, array $row): void
    {
        $update = array_filter([
            'description_status_id' => Lookup::term((string) ($row['status'] ?? ''), DescriptionImporter::TAXONOMY_DESCRIPTION_STATUS, $this->culture),
            'description_detail_id' => Lookup::term((string) ($row['levelofdetail'] ?? ''), DescriptionImporter::TAXONOMY_DESCRIPTION_DETAIL, $this->culture),
        ]);
        if ($update) {
            DB::table('actor')->where('id', $actorId)->update($update);
        }
        foreach (['parallelformsofname' => TermId::OTHER_NAME_PARALLEL, 'standardizedformsofname' => TermId::OTHER_NAME_STANDARDIZED, 'otherformsofname' => TermId::OTHER_NAME_OTHER_FORM] as $col => $type) {
            foreach ($this->list($row[$col] ?? '') as $name) {
                $this->otherName($actorId, $name, $type);
            }
        }
        $notes = explode('|', (string) ($row['actoroccupationnotes'] ?? ''));
        foreach ($this->list($row['actoroccupations'] ?? '', false) as $i => $occupation) {
            $relId = $this->termRelation($actorId, $occupation, self::TAXONOMY_OCCUPATION);
            if ($relId && ($note = trim($notes[$i] ?? '')) !== '' && strcasecmp($note, 'NULL') !== 0) {
                $this->note($relId, TermId::NOTE_GENERAL, $note);
            }
        }
        foreach ($this->list($row['subjectaccesspoints'] ?? '') as $t) {
            $this->termRelation($actorId, $t, 35);
        }
        foreach ($this->list($row['placeaccesspoints'] ?? '') as $t) {
            $this->termRelation($actorId, $t, 42);
        }
    }

    /**
     * One relationship row: subjectAuthorizedFormOfName, relationType (a term
     * of the actor relation types), objectAuthorizedFormOfName, description,
     * date, startDate, endDate. Both authority records must exist already.
     */
    public function relationship(array $row): bool
    {
        $subject = Lookup::actor((string) ($row['subjectauthorizedformofname'] ?? $row['sourceauthorizedformofname'] ?? ''), $this->culture);
        $object = Lookup::actor((string) ($row['objectauthorizedformofname'] ?? $row['targetauthorizedformofname'] ?? ''), $this->culture);
        $typeName = (string) ($row['relationtype'] ?? $row['category'] ?? '');
        $type = Lookup::term($typeName, self::TAXONOMY_ACTOR_RELATION_TYPE, $this->culture);
        if (! $subject || ! $object) {
            $this->warnings[] = 'authority record not found: '.(! $subject ? ($row['subjectauthorizedformofname'] ?? '') : ($row['objectauthorizedformofname'] ?? '')).'; skipped';

            return false;
        }
        if (! $type) {
            $this->warnings[] = "unknown relationship type '{$typeName}'; skipped";

            return false;
        }
        $exists = DB::table('relation')->where(['subject_id' => $subject, 'object_id' => $object, 'type_id' => $type])->value('id');
        $id = $exists ?: $this->newObject('QubitRelation');
        $fields = ['start_date' => DescriptionImporter::date($row['startdate'] ?? null, false), 'end_date' => DescriptionImporter::date($row['enddate'] ?? null, true)];
        if ($exists) {
            DB::table('relation')->where('id', $id)->update(array_filter($fields));
        } else {
            DB::table('relation')->insert(['id' => $id, 'subject_id' => $subject, 'object_id' => $object, 'type_id' => $type, 'source_culture' => $this->culture] + $fields);
        }
        $i18n = array_filter(['description' => trim((string) ($row['description'] ?? '')), 'date' => trim((string) ($row['date'] ?? ''))], fn ($v) => $v !== '');
        if ($i18n) {
            DB::table('relation_i18n')->updateOrInsert(['id' => $id, 'culture' => $this->culture], $i18n);
        }
        // Mark both records changed so the import's search update picks them up.
        DB::table('object')->whereIn('id', [$subject, $object])->update(['updated_at' => now()]);

        return true;
    }

    /**
     * One event row: legacyId (of a description imported before; looked up
     * in the key map), eventActorName, eventType (an unknown type is added),
     * eventDate, eventStartDate, eventEndDate, eventDescription.
     */
    public function event(array $row): bool
    {
        $legacy = trim((string) ($row['legacyid'] ?? ''));
        $objectId = $legacy === '' ? null : DB::table('keymap')->where('source_id', $legacy)->where('target_name', 'information_object')->orderByDesc('id')->value('target_id');
        if (! $objectId) {
            $this->warnings[] = "no description with legacyId '{$legacy}' was imported; skipped";

            return false;
        }
        $actorName = trim((string) ($row['eventactorname'] ?? ''));
        $actorId = $actorName === '' ? null : Lookup::findOrCreateActor($actorName, $this->culture);
        $start = DescriptionImporter::date($row['eventstartdate'] ?? null, false);
        $id = $this->newObject('QubitEvent');
        DB::table('event')->insert(['id' => $id, 'object_id' => $objectId, 'actor_id' => $actorId,
            'type_id' => Lookup::eventType((string) (($row['eventtype'] ?? '') ?: 'Creation'), $this->culture),
            'start_date' => $start, 'end_date' => DescriptionImporter::date(($row['eventenddate'] ?? '') ?: ($row['eventstartdate'] ?? null), true),
            'source_culture' => $this->culture]);
        DB::table('event_i18n')->insert(['id' => $id, 'culture' => $this->culture,
            'date' => trim((string) ($row['eventdate'] ?? '')) ?: null, 'description' => trim((string) ($row['eventdescription'] ?? '')) ?: null]);
        // The description changed, so the import's search update reindexes it.
        DB::table('object')->where('id', $objectId)->update(['updated_at' => now()]);

        return true;
    }

    // ─── Repositories ───────────────────────────────────────────────

    /** One repository row (ISDIAH columns). Matched by name when updating. */
    public function repository(array $row, string $updateType): ?int
    {
        $name = trim((string) ($row['authorizedformofname'] ?? ''));
        if ($name === '') {
            $this->warnings[] = 'no authorizedFormOfName; skipped';

            return null;
        }
        $v = fn ($col) => ($x = trim((string) ($row[$col] ?? ''))) === '' ? null : $x;
        $data = [
            'authorized_form_of_name' => $name, 'identifier' => $v('identifier'), 'upload_limit' => is_numeric($v('uploadlimit')) ? (float) $v('uploadlimit') : null,
            'history' => $v('history'), 'mandates' => $v('mandates'), 'internal_structures' => $v('internalstructures'),
            'geocultural_context' => $v('geoculturalcontext'), 'collecting_policies' => $v('collectingpolicies'), 'buildings' => $v('buildings'),
            'holdings' => $v('holdings'), 'finding_aids' => $v('findingaids'), 'opening_times' => $v('openingtimes'), 'access_conditions' => $v('accessconditions'),
            'disabled_access' => $v('disabledaccess'), 'research_services' => $v('researchservices'), 'reproduction_services' => $v('reproductionservices'),
            'public_facilities' => $v('publicfacilities'), 'desc_identifier' => $v('descriptionidentifier'), 'desc_institution_identifier' => $v('institutionidentifier'),
            'desc_rules' => $v('descriptionrules'), 'desc_sources' => $v('descriptionsources'), 'desc_revision_history' => $v('descriptionrevisionhistory'),
            'desc_status_id' => Lookup::term((string) $v('descriptionstatus'), DescriptionImporter::TAXONOMY_DESCRIPTION_STATUS, $this->culture),
            'desc_detail_id' => Lookup::term((string) $v('levelofdetail'), DescriptionImporter::TAXONOMY_DESCRIPTION_DETAIL, $this->culture),
            'parallel_name' => $this->list($row['parallelformsofname'] ?? ''), 'other_name' => $this->list($row['otherformsofname'] ?? ''),
            'repository_type_ids' => $this->termIds($row['types'] ?? '', self::TAXONOMY_REPOSITORY_TYPE),
            'thematic_area_ids' => $this->termIds($row['thematicareas'] ?? '', self::TAXONOMY_THEMATIC_AREA),
            'geographic_subregion_ids' => $this->termIds($row['geographicsubregions'] ?? '', self::TAXONOMY_GEOGRAPHIC_SUBREGION),
            'maintenance_notes' => $v('maintenancenote'),
            'contacts' => [[
                'primary_contact' => 1, 'contact_person' => $v('contactperson'), 'street_address' => $v('streetaddress'), 'city' => $v('city'),
                'region' => $v('region'), 'country_code' => $this->country((string) $v('country')), 'postal_code' => $v('postalcode'),
                'telephone' => $v('telephone'), 'fax' => $v('fax'), 'email' => $v('email'), 'website' => $v('website'),
            ]],
        ];
        $service = new \AhgRepositoryManage\Services\RepositoryService($this->culture);
        $existing = $updateType === 'import-as-new' ? null : Lookup::actor($name, $this->culture, 'QubitRepository');
        if ($existing) {
            $service->update($existing, $updateType === 'delete-and-replace' ? $data : array_filter($data, fn ($x) => $x !== null && $x !== []));

            return $existing;
        }

        return $service->create($data);
    }

    // ─── Accessions ─────────────────────────────────────────────────

    /**
     * One accession row: the accession, its donor (with contact), creators,
     * alternative identifiers, boxes and accession events.
     */
    public function accession(array $row, string $updateType): ?int
    {
        $number = trim((string) ($row['accessionnumber'] ?? ''));
        if ($number === '') {
            $this->warnings[] = 'no accessionNumber; skipped';

            return null;
        }
        $v = fn ($col) => ($x = trim((string) ($row[$col] ?? ''))) === '' ? null : $x;
        $data = [
            'identifier' => $number, 'title' => $v('title'), 'date' => DescriptionImporter::date($v('acquisitiondate'), false),
            'source_of_acquisition' => $v('sourceofacquisition'), 'location_information' => $v('locationinformation'),
            'archival_history' => $v('archivalhistory'), 'scope_and_content' => $v('scopeandcontent'), 'appraisal' => $v('appraisal'),
            'physical_characteristics' => $v('physicalcondition'), 'received_extent_units' => $v('receivedextentunits'), 'processing_notes' => $v('processingnotes'),
            'acquisition_type_id' => Lookup::term((string) $v('acquisitiontype'), self::TAXONOMY_ACQUISITION_TYPE, $this->culture),
            'resource_type_id' => Lookup::term((string) $v('resourcetype'), self::TAXONOMY_RESOURCE_TYPE, $this->culture),
            'processing_status_id' => Lookup::term((string) $v('processingstatus'), self::TAXONOMY_PROCESSING_STATUS, $this->culture),
            'processing_priority_id' => Lookup::term((string) $v('processingpriority'), self::TAXONOMY_PROCESSING_PRIORITY, $this->culture),
        ];
        $service = new \AhgAccessionManage\Services\AccessionService($this->culture);
        $existing = $updateType === 'import-as-new' ? null : DB::table('accession')->where('identifier', $number)->value('id');
        if ($existing) {
            $service->update((int) $existing, $updateType === 'delete-and-replace' ? $data : array_filter($data, fn ($x) => $x !== null));

            return (int) $existing;
        }
        $id = $service->create($data);

        if ($donor = $v('donorname')) {
            $donorId = Lookup::actor($donor, $this->culture, 'QubitDonor') ?? (new \AhgDonorManage\Services\DonorService($this->culture))->create([
                'authorized_form_of_name' => $donor,
                'contacts' => [[
                    'primary_contact' => 1, 'contact_person' => $v('donorcontactperson'), 'street_address' => $v('donorstreetaddress'), 'city' => $v('donorcity'),
                    'region' => $v('donorregion'), 'country_code' => $this->country((string) $v('donorcountry')), 'postal_code' => $v('donorpostalcode'),
                    'telephone' => $v('donortelephone'), 'fax' => $v('donorfax'), 'email' => $v('donoremail'), 'note' => $v('donornote'),
                ]],
            ]);
            $service->linkDonor($id, (int) $donorId);
        }

        // Creators: relation actor -> accession, as the accession form keeps
        // them; their dates as events on the accession.
        $types = explode('|', (string) ($row['eventtypes'] ?? ''));
        $dates = explode('|', (string) ($row['eventdates'] ?? ''));
        $starts = explode('|', (string) ($row['eventstartdates'] ?? ''));
        $ends = explode('|', (string) ($row['eventenddates'] ?? ''));
        foreach ($this->list($row['eventactors'] ?? '', false) as $i => $name) {
            $actorId = Lookup::findOrCreateActor($name, $this->culture);
            $relId = $this->newObject('QubitRelation');
            DB::table('relation')->insert(['id' => $relId, 'subject_id' => $actorId, 'object_id' => $id, 'type_id' => TermId::RELATION_CREATION, 'source_culture' => $this->culture]);
            $eventId = $this->newObject('QubitEvent');
            DB::table('event')->insert(['id' => $eventId, 'object_id' => $id, 'actor_id' => $actorId,
                'type_id' => Lookup::eventType(trim($types[$i] ?? '') ?: 'Creation', $this->culture),
                'start_date' => DescriptionImporter::date($starts[$i] ?? null, false), 'end_date' => DescriptionImporter::date(($ends[$i] ?? '') ?: ($starts[$i] ?? null), true),
                'source_culture' => $this->culture]);
            DB::table('event_i18n')->insert(['id' => $eventId, 'culture' => $this->culture, 'date' => trim($dates[$i] ?? '') ?: null]);
        }

        \AhgIngest\Services\IngestRowExtras::alternativeIdentifiers($id, [
            'alternativeIdentifiers' => $row['alternativeidentifiers'] ?? '', 'alternativeIdentifierLabels' => $row['alternativeidentifiertypes'] ?? '',
        ], $this->culture);
        $locations = explode('|', (string) ($row['physicalobjectlocation'] ?? ''));
        $boxTypes = explode('|', (string) ($row['physicalobjecttype'] ?? ''));
        foreach ($this->list($row['physicalobjectname'] ?? '', false) as $i => $box) {
            \AhgIngest\Services\IngestRowExtras::container($id, ['physicalObjectName' => $box, 'physicalObjectLocation' => trim($locations[$i] ?? ''), 'physicalObjectType' => trim($boxTypes[$i] ?? '')], $this->culture);
        }

        $events = [];
        $evDates = explode('|', (string) ($row['accessioneventdates'] ?? ''));
        $agents = explode('|', (string) ($row['accessioneventagents'] ?? ''));
        $evNotes = explode('|', (string) ($row['accessioneventnotes'] ?? ''));
        foreach ($this->list($row['accessioneventtypes'] ?? '', false) as $i => $type) {
            $events[] = ['eventType' => Lookup::findOrCreateTerm($type, self::TAXONOMY_ACCESSION_EVENT_TYPE, $this->culture),
                'date' => trim($evDates[$i] ?? ''), 'agent' => trim($agents[$i] ?? ''), 'note' => trim($evNotes[$i] ?? '')];
        }
        if ($events) {
            $service->saveAccessionEvents($id, $events);
        }

        return $id;
    }

    // ─── EAC-CPF ────────────────────────────────────────────────────

    /** An EAC-CPF authority record; matched on recordId, then name, when updating. */
    public function eacCpf(\SimpleXMLElement $xml, string $updateType): ?int
    {
        $ns = $xml->getNamespaces()[''] ?? 'urn:isbn:1-931666-33-4';
        $xml->registerXPathNamespace('e', $ns);
        $one = fn (string $path) => trim(preg_replace('/\s+/', ' ', strip_tags((string) (($xml->xpath($path)[0] ?? null)?->asXML() ?? ''))));
        $all = fn (string $path) => array_values(array_filter(array_map(fn ($n) => trim(preg_replace('/\s+/', ' ', strip_tags((string) $n->asXML()))), $xml->xpath($path) ?: [])));
        $paras = fn (string $path) => implode("\n\n", $all($path.'/e:p') ?: $all($path));

        $name = $one('e:cpfDescription/e:identity/e:nameEntry[e:authorizedForm]/e:part') ?: $one('e:cpfDescription/e:identity/e:nameEntry/e:part');
        if ($name === '') {
            $this->warnings[] = 'no name in the EAC-CPF record; skipped';

            return null;
        }
        $from = $one('e:cpfDescription/e:description/e:existDates//e:fromDate');
        $to = $one('e:cpfDescription/e:description/e:existDates//e:toDate');
        $entity = ['corporateBody' => TermId::ACTOR_ENTITY_CORPORATE_BODY, 'family' => TermId::ACTOR_ENTITY_FAMILY, 'person' => TermId::ACTOR_ENTITY_PERSON];
        $status = ['revised' => 'Revised', 'deleted' => 'Final', 'new' => 'Draft', 'deletedReplaced' => 'Final', 'cancelled' => 'Final', 'derived' => 'Draft', 'deletedSplit' => 'Final'];
        $data = array_filter([
            'authorized_form_of_name' => $name,
            'entity_type_id' => $entity[$one('e:cpfDescription/e:identity/e:entityType')] ?? null,
            'description_identifier' => $one('e:control/e:recordId'),
            'corporate_body_identifiers' => $one('e:cpfDescription/e:identity/e:entityId'),
            'dates_of_existence' => ($from !== '' || $to !== '') ? trim("{$from} - {$to}", ' -') : $one('e:cpfDescription/e:description/e:existDates'),
            'history' => $paras('e:cpfDescription/e:description/e:biogHist'),
            'places' => implode('; ', $all('e:cpfDescription/e:description//e:place/e:placeEntry')),
            'legal_status' => implode('; ', $all('e:cpfDescription/e:description//e:legalStatus/e:term')),
            'functions' => implode('; ', $all('e:cpfDescription/e:description//e:function/e:term')),
            'mandates' => implode('; ', $all('e:cpfDescription/e:description//e:mandate/e:term')),
            'internal_structures' => $paras('e:cpfDescription/e:description/e:structureOrGenealogy'),
            'general_context' => $paras('e:cpfDescription/e:description/e:generalContext'),
            'institution_responsible_identifier' => $one('e:control/e:maintenanceAgency/e:agencyName'),
            'rules' => implode('; ', $all('e:control/e:conventionDeclaration/e:citation')),
            'sources' => implode('; ', $all('e:control/e:sources/e:source/e:sourceEntry')),
            'description_status_id' => Lookup::term($status[$one('e:control/e:maintenanceStatus')] ?? '', DescriptionImporter::TAXONOMY_DESCRIPTION_STATUS, $this->culture),
            'source_standard' => 'http://eac.staatsbibliothek-berlin.de/schema/cpf.xsd',
        ], fn ($x) => $x !== null && $x !== '');

        $service = new \AhgActorManage\Services\ActorService($this->culture);
        $existing = null;
        if ($updateType !== 'import-as-new') {
            $existing = (! empty($data['description_identifier']) ? DB::table('actor')->where('description_identifier', $data['description_identifier'])->value('id') : null)
                ?? Lookup::actor($name, $this->culture, 'QubitActor');
        }
        if ($existing) {
            $service->update((int) $existing, $data);

            return (int) $existing;
        }
        $id = $service->create($data);

        foreach ($all('e:cpfDescription/e:identity/e:nameEntry[not(e:authorizedForm) and not(@localType="standardized")]/e:part') as $n) {
            $this->otherName($id, $n, TermId::OTHER_NAME_OTHER_FORM);
        }
        foreach ($all('e:cpfDescription/e:identity/e:nameEntry[@localType="standardized"]/e:part') as $n) {
            $this->otherName($id, $n, TermId::OTHER_NAME_STANDARDIZED);
        }
        foreach ($all('e:cpfDescription/e:identity/e:nameEntryParallel/e:nameEntry/e:part') as $n) {
            $this->otherName($id, $n, TermId::OTHER_NAME_PARALLEL);
        }

        // Relations to other authority records, which are found by name or
        // created, as the EAC import always has.
        $relType = ['hierarchical' => TermId::RELATION_ACTOR_HIERARCHICAL, 'hierarchical-parent' => TermId::RELATION_ACTOR_HIERARCHICAL, 'hierarchical-child' => TermId::RELATION_ACTOR_HIERARCHICAL,
            'temporal' => TermId::RELATION_ACTOR_TEMPORAL, 'temporal-earlier' => TermId::RELATION_ACTOR_TEMPORAL, 'temporal-later' => TermId::RELATION_ACTOR_TEMPORAL,
            'family' => TermId::RELATION_ACTOR_FAMILY, 'associative' => TermId::RELATION_ACTOR_ASSOCIATIVE];
        foreach ($xml->xpath('e:cpfDescription/e:relations/e:cpfRelation') ?: [] as $rel) {
            $rel->registerXPathNamespace('e', $ns);
            $other = trim((string) ($rel->xpath('e:relationEntry')[0] ?? ''));
            if ($other === '') {
                continue;
            }
            $otherId = Lookup::findOrCreateActor($other, $this->culture);
            $relId = $this->newObject('QubitRelation');
            $start = trim((string) ($rel->xpath('.//e:fromDate/@standardDate')[0] ?? $rel->xpath('.//e:fromDate')[0] ?? $rel->xpath('e:date/@standardDate')[0] ?? ''));
            $end = trim((string) ($rel->xpath('.//e:toDate/@standardDate')[0] ?? $rel->xpath('.//e:toDate')[0] ?? ''));
            DB::table('relation')->insert(['id' => $relId, 'subject_id' => $id, 'object_id' => $otherId,
                'type_id' => $relType[(string) ($rel['cpfRelationType'] ?? '')] ?? TermId::RELATION_ACTOR_ASSOCIATIVE,
                'start_date' => DescriptionImporter::date($start, false), 'end_date' => DescriptionImporter::date($end ?: $start, true), 'source_culture' => $this->culture]);
            $note = trim(strip_tags((string) (($rel->xpath('e:descriptiveNote')[0] ?? null)?->asXML() ?? '')));
            if ($note !== '') {
                DB::table('relation_i18n')->insert(['id' => $relId, 'culture' => $this->culture, 'description' => $note]);
            }
        }

        return $id;
    }

    // ─── Helpers ────────────────────────────────────────────────────

    /** |-separated cell to values (blank and NULL dropped when $filter). */
    private function list(string $cell, bool $filter = true): array
    {
        $values = array_map('trim', explode('|', $cell));

        return $filter ? array_values(array_filter($values, fn ($v) => $v !== '' && strcasecmp($v, 'NULL') !== 0)) : ($cell === '' ? [] : $values);
    }

    private function termIds(string $cell, int $taxonomyId): array
    {
        return array_values(array_filter(array_map(fn ($n) => Lookup::findOrCreateTerm($n, $taxonomyId, $this->culture), $this->list($cell))));
    }

    /** Link a term (found or created) to an object; returns the relation id. */
    private function termRelation(int $objectId, string $name, int $taxonomyId): ?int
    {
        $termId = Lookup::findOrCreateTerm($name, $taxonomyId, $this->culture);
        if (! $termId) {
            return null;
        }
        $id = $this->newObject('QubitObjectTermRelation');
        DB::table('object_term_relation')->insert(['id' => $id, 'object_id' => $objectId, 'term_id' => $termId]);

        return $id;
    }

    private function otherName(int $objectId, string $name, int $typeId): void
    {
        $id = DB::table('other_name')->insertGetId(['object_id' => $objectId, 'type_id' => $typeId, 'source_culture' => $this->culture, 'serial_number' => 0]);
        DB::table('other_name_i18n')->insert(['id' => $id, 'culture' => $this->culture, 'name' => $name]);
    }

    private function note(int $objectId, int $typeId, string $content): void
    {
        $id = $this->newObject('QubitNote');
        DB::table('note')->insert(['id' => $id, 'object_id' => $objectId, 'type_id' => $typeId, 'source_culture' => $this->culture]);
        DB::table('note_i18n')->insert(['id' => $id, 'culture' => $this->culture, 'content' => $content]);
    }

    private function newObject(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
    }

    /** A country name or code as an ISO 3166 alpha-2 code where one is known; else as given. */
    private function country(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (strlen($value) === 2) {
            return strtoupper($value);
        }
        if (class_exists(\Locale::class)) {
            foreach (\ResourceBundle::getLocales('') as $loc) {
                $region = \Locale::getRegion($loc);
                if ($region !== '' && strcasecmp(\Locale::getDisplayRegion($loc, 'en'), $value) === 0) {
                    return $region;
                }
            }
        }

        return $value;
    }
}
