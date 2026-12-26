<?php

/**
 * RicSerializationService - RIC-O JSON-LD serialization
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

namespace AhgRic\Services;

use AhgCore\Constants\TermId;
use AhgCore\Services\SettingHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * Service for serializing AtoM entities to RiC-O JSON-LD format.
 * 
 * Supports:
 * - ISAAR(CPF) for Agents
 * - ISDF for Functions
 * - ISAD for Records
 * - ISDIAH for Repositories
 * - ISCAP for Security/Access
 * - Spectrum for Conservation
 * - GRAP for Heritage Assets
 */
class RicSerializationService
{
    private string $baseUri;
    private string $instanceId;
    private string $fusekiEndpoint;

    // RIC-O Namespace
    private const RICO_NS = 'https://www.ica.org/standards/RiC/ontology#';
    private const OPENRICX_NS = 'https://openric.org/ns/ext/v1#';
    private const RDF_NS = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
    private const RDFS_NS = 'http://www.w3.org/2000/01/rdf-schema#';
    private const XSD_NS = 'http://www.w3.org/2001/XMLSchema#';

    // Event type terms with a date type in the OpenRiC vocabulary (mapping 7.2).
    private const DATE_TYPES = [111 => 'creation', 115 => 'creation', 113 => 'custody', 117 => 'accumulation', 118 => 'accumulation'];

    // Level to RIC mapping
    private array $levelToRic = [
        'fonds' => 'RecordSet',
        'subfonds' => 'RecordSet',
        'collection' => 'RecordSet',
        'series' => 'RecordSet',
        'subseries' => 'RecordSet',
        'file' => 'RecordSet',
        'item' => 'Record',
        'part' => 'RecordPart',
    ];

    // Actor entity type (term id) to RiC class. By id, not by name: the name
    // is translated, so on a non-English site it never matched.
    public const ACTOR_TYPE_TO_RIC = [
        TermId::ACTOR_ENTITY_CORPORATE_BODY => 'CorporateBody',
        TermId::ACTOR_ENTITY_PERSON => 'Person',
        TermId::ACTOR_ENTITY_FAMILY => 'Family',
    ];

    // Thing type to RIC mapping (boxes, containers, etc.)
    private array $thingTypeToRic = [
        'box' => 'Thing',
        'container' => 'Thing',
        'shelf_unit' => 'Thing',
        'cabinet' => 'Thing',
        'vault' => 'Thing',
        'equipment' => 'Thing',
    ];

    // Activity types of the OpenRiC vocabulary, by local event type (mapping 6.5).
    private array $eventTypeToRic = [
        'creation' => 'production',
        'production' => 'production',
        'contribution' => 'production',
        'accumulation' => 'accumulation',
        'collection' => 'accumulation',
        'custody' => 'custody',
        'transfer' => 'transfer',
        'publication' => 'publication',
        'reproduction' => 'reproduction',
    ];

    public function __construct()
    {
        // Canonical, environment-independent entity-IRI base (governance pin).
        // NOT config('app.url') - that produced http://localhost/... in CI/dev
        // and a Heratio-host IRI in prod, so entity IRIs were not stable.
        $this->baseUri = config('ric.base_uri');
        $this->instanceId = SettingHelper::get('ahg_ric_instance_id', 'default');
        $this->fusekiEndpoint = \AhgRic\Support\FusekiEndpoint::storeBase();
    }

    /**
     * Serialize an Information Object (Record) to RIC-O JSON-LD
     */
    public function serializeRecord(int $ioId, array $options = []): array
    {
        $io = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', 'io.id', '=', 'i18n.id')
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->leftJoin('term as level', 'io.level_of_description_id', '=', 'level.id')
            ->leftJoin('term_i18n as level_i18n', 'level.id', '=', 'level_i18n.id')
            ->where('io.id', $ioId)
            ->select([
                'io.*',
                'i18n.*',
                'slug.slug',
                'level_i18n.name as level_name',
            ])
            ->first();

        if (!$io) {
            return ['error' => 'Information Object not found'];
        }

        $ricType = $this->levelToRic[$io->level_name] ?? 'Record';

        $record = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
                'skos' => 'http://www.w3.org/2004/02/skos/core#',
                'owl' => 'http://www.w3.org/2002/07/owl#',
            ],
            '@id' => $this->baseUri . '/informationobject/' . $io->slug,
            '@type' => self::RICO_NS . $ricType,
            'rico:type' => $ricType,
        ];

        // Title
        if (!empty($io->title)) {
            $record['rico:title'] = $io->title;
        }

        // Identifier
        if (!empty($io->identifier)) {
            $record['rico:identifier'] = $io->identifier;
        }

        // Description
        if (!empty($io->scope_and_content)) {
            $record['rico:scopeAndContent'] = $io->scope_and_content;
        }

        // Dates
        $dates = $this->getDatesForRecord($ioId);
        if (!empty($dates)) {
            $record['openricx:hasDateRangeSet'] = $dates;
        }

        // Language
        $languages = $this->getLanguagesForRecord($ioId);
        if (!empty($languages)) {
            $record['rico:hasOrHadLanguage'] = $languages;
        }

        // Extent
        if (!empty($io->extent_and_medium)) {
            // RiC-O 1.0.2: rico:hasExtent ranges over rico:Extent; the
            // free-text statement goes on the Extent as rico:textualValue
            // (rico:extentType is not a RiC-O property).
            $record['rico:hasExtent'] = [
                '@type' => self::RICO_NS . 'Extent',
                'rico:textualValue' => $io->extent_and_medium,
            ];
        }

        // Repository
        $repository = $this->getRepositoryForRecord($ioId);
        if ($repository) {
            $record['rico:hasOrHadHolder'] = [
                '@id' => $this->baseUri . '/repository/' . $repository->slug,
                '@type' => self::RICO_NS . 'CorporateBody',
                'rico:name' => $repository->authorized_form_of_name,
            ];
        }

        // Access conditions
        if (!empty($io->access_conditions)) {
            $record['rico:conditionsOfAccess'] = $io->access_conditions;
        }

        // heratio#1846: provenance - archival history (ISAD(G) 3.2.3), the
        // immediate source of acquisition (3.2.4) and the accessions the
        // record came in by, each with its non-confidential source agents.
        if (!empty($io->archival_history)) {
            $record['rico:history'] = $io->archival_history;
        }
        if (!empty($io->acquisition)) {
            $record['openricx:immediateSourceOfAcquisition'] = $io->acquisition;
        }
        // heratio#1845: the record results from an activity typed by the
        // function of the file plan class it is filed under.
        if (class_exists(\AhgFunctionManage\Services\FunctionHubService::class)) {
            $fn = (new \AhgFunctionManage\Services\FunctionHubService())->functionForRecord($ioId);
            if ($fn && $fn->function_object_id) {
                $record['rico:resultsOrResultedFrom'] = [
                    '@type' => self::RICO_NS . 'Activity',
                    'rico:hasActivityType' => [
                        '@id' => $this->baseUri . '/function/' . $fn->function_object_id,
                        '@type' => self::RICO_NS . 'ActivityType',
                        'rico:name' => $fn->function_name,
                    ],
                ];
            }
        }
        $accessions = $this->getAccessionsForRecord($ioId);
        if (!empty($accessions)) {
            $record['rico:isOrWasAffectedBy'] = $accessions;
        }

        // Subject links
        $subjects = $this->getSubjectsForRecord($ioId);
        if (!empty($subjects)) {
            $record['rico:hasOrHadSubject'] = $subjects;
        }

        // Creator agents
        $creators = $this->getCreatorsForRecord($ioId);
        if (!empty($creators)) {
            $record['rico:hasCreator'] = $creators;
        }

        // Digital objects (instantiations)
        $instantiations = $this->getInstantiationsForRecord($ioId);
        if (!empty($instantiations)) {
            $record['rico:hasOrHadInstantiation'] = $instantiations;
        }

        // Child records (hierarchy)
        $children = $this->getChildRecords($ioId);
        if (!empty($children) && ($options['include_children'] ?? false)) {
            $record['rico:includesOrIncluded'] = $children;
        }

        // heratio#1548: custom fields marked for export, as descriptive notes
        // ("Label: value"), the RiC-O home for information given nowhere else.
        if (class_exists(\AhgCustomFields\Services\CustomFieldService::class)) {
            $notes = array_map(fn ($f) => $f['label'].': '.$f['value'],
                app(\AhgCustomFields\Services\CustomFieldService::class)->exportValues($ioId));
            if ($notes) {
                $record['openricx:descriptiveNote'] = count($notes) === 1 ? $notes[0] : $notes;
            }
        }

        return $this->applyProvenance(
            $this->applyDeprecation($record, 'information_object', $ioId),
            'information_object',
            $ioId
        );
    }

    /**
     * Deprecate-not-delete (#1321 / governance pin section 2): if the entity is
     * in the deprecation register, stamp owl:deprecated (and dcterms:isReplacedBy
     * when a successor IRI is recorded) so the export distinguishes a superseded
     * entity instead of silently dropping it.
     */
    private function applyDeprecation(array $entity, string $entityType, int $id): array
    {
        try {
            $info = app(\AhgRic\Services\RicDeprecationService::class)->info($entityType, $id);
        } catch (\Throwable $e) {
            return $entity;
        }
        if (! $info) {
            return $entity;
        }

        if (! isset($entity['@context']) || ! is_array($entity['@context'])) {
            $entity['@context'] = [];
        }
        $entity['@context']['owl'] ??= 'http://www.w3.org/2002/07/owl#';
        $entity['@context']['dcterms'] ??= 'http://purl.org/dc/terms/';
        $entity['owl:deprecated'] = true;
        if (! empty($info->reason)) {
            $entity['rdfs:comment'] = (string) $info->reason;
        }
        if (! empty($info->superseded_by_iri)) {
            $entity['dcterms:isReplacedBy'] = ['@id' => (string) $info->superseded_by_iri];
        }

        return $entity;
    }

    /**
     * PROV-O distinguishability (#1321 / governance pin section 6): if the entity
     * is recorded in the AI-assertion register, stamp prov:wasGeneratedBy a
     * software agent (the model) with its confidence + AhgInferenceReceipt id, and
     * a top-level ahg:assertionStatus = "inferred". Entities with no such record
     * are asserted fact and carry no prov: block - that asymmetry is the
     * distinguishability guarantee, so a consumer never mistakes inference for
     * documented evidence.
     */
    private function applyProvenance(array $entity, string $entityType, int $id): array
    {
        try {
            $prov = app(\AhgRic\Services\RicProvenanceService::class)->forEntity($entityType, $id);
        } catch (\Throwable $e) {
            return $entity;
        }
        if (! $prov) {
            return $entity;
        }

        if (! isset($entity['@context']) || ! is_array($entity['@context'])) {
            $entity['@context'] = [];
        }
        $entity['@context']['prov'] ??= 'http://www.w3.org/ns/prov#';
        $entity['@context']['ahg'] ??= 'https://openric.org/ns/v1#';

        $activity = [
            '@type' => 'prov:Activity',
            'prov:wasAssociatedWith' => [
                '@type' => 'prov:SoftwareAgent',
                'rdfs:label' => (string) $prov->model,
            ],
        ];
        if ($prov->confidence !== null) {
            $activity['ahg:confidence'] = (float) $prov->confidence;
        }
        if (! empty($prov->receipt_id)) {
            $activity['ahg:receiptId'] = (string) $prov->receipt_id;
        }
        if (! empty($prov->human_confirmed)) {
            $activity['ahg:humanConfirmedBy'] = (string) $prov->human_confirmed;
        }

        $entity['ahg:assertionStatus'] = 'inferred';
        $entity['prov:wasGeneratedBy'] = $activity;

        return $entity;
    }

    /**
     * Serialize an Actor (Agent) to RIC-O JSON-LD with ISAAR compliance
     */
    /**
     * heratio#1846: accessions linked to a record, as RiC events (type
     * Accession) with their source agents as participants. Sources marked
     * confidential on the accession (CAAIS 2.1.6) are left out.
     */
    protected function getAccessionsForRecord(int $ioId): array
    {
        if (!class_exists(\AhgCore\Constants\TermId::class)) {
            return [];
        }
        $rows = DB::table('relation')
            ->join('accession as a', 'a.id', '=', 'relation.object_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'a.id')
            ->where('relation.subject_id', $ioId)
            ->where('relation.type_id', \AhgCore\Constants\TermId::RELATION_ACCESSION)
            ->orderBy('a.id')
            ->select('a.id', 'a.identifier', 'a.date', 'slug.slug')
            ->get();
        $out = [];
        foreach ($rows as $a) {
            $event = [
                '@id' => $this->baseUri.'/accession/'.($a->slug ?: $a->id),
                '@type' => self::RICO_NS.'Event',
                'rico:hasEventType' => ['@type' => self::RICO_NS.'EventType', 'rico:name' => 'Accession'],
                'rico:identifier' => $a->identifier,
            ];
            if (!empty($a->date)) {
                $event['rico:date'] = (string) $a->date;
            }
            $confidential = DB::table('accession_caais_source')->where('accession_id', $a->id)
                ->whereNotNull('confidentiality')->where('confidentiality', '!=', '')->pluck('actor_id')->all();
            $donors = DB::table('relation')
                ->join('actor_i18n as ai', 'ai.id', '=', 'relation.object_id')
                ->leftJoin('slug', 'slug.object_id', '=', 'relation.object_id')
                ->where('relation.subject_id', $a->id)
                ->where('relation.type_id', \AhgCore\Constants\TermId::RELATION_DONOR)
                ->whereNotIn('relation.object_id', $confidential ?: [0])
                ->groupBy('relation.object_id', 'slug.slug')
                ->selectRaw('relation.object_id as id, slug.slug, MIN(ai.authorized_form_of_name) as name')
                ->get();
            foreach ($donors as $d) {
                $event['rico:hasOrHadParticipant'][] = [
                    '@id' => $this->baseUri.'/donor/'.($d->slug ?: $d->id),
                    '@type' => self::RICO_NS.'Agent',
                    'rico:name' => $d->name,
                ];
            }
            $out[] = $event;
        }

        return $out;
    }

    public function serializeAgent(int $actorId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';
        $actor = DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as i18n', 'a.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as et_i18n', 'a.entity_type_id', $culture))
            ->leftJoin('slug', 'a.id', '=', 'slug.object_id')
            ->where('a.id', $actorId)
            ->select('a.*', I18nFallback::col('i18n', 'authorized_form_of_name', 'authorized_form_of_name'), I18nFallback::col('i18n', 'dates_of_existence', 'dates_of_existence'), I18nFallback::col('i18n', 'history', 'history'), I18nFallback::col('i18n', 'places', 'places'), I18nFallback::col('i18n', 'legal_status', 'legal_status'), I18nFallback::col('i18n', 'functions', 'functions'), I18nFallback::col('i18n', 'mandates', 'mandates'), I18nFallback::col('i18n', 'internal_structures', 'internal_structures'), I18nFallback::col('i18n', 'general_context', 'general_context'), I18nFallback::col('i18n', 'institution_responsible_identifier', 'institution_responsible_identifier'), I18nFallback::col('i18n', 'rules', 'rules'), I18nFallback::col('i18n', 'sources', 'sources'), I18nFallback::col('i18n', 'revision_history', 'revision_history'), I18nFallback::col('et_i18n', 'name', 'entity_type_name'), 'slug.slug')
            ->first();

        if (!$actor) {
            return ['error' => 'Actor not found'];
        }

        $ricType = self::ACTOR_TYPE_TO_RIC[(int) $actor->entity_type_id] ?? 'Agent';

        $agent = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
                'owl' => 'http://www.w3.org/2002/07/owl#',
            ],
            '@id' => $this->baseUri . '/actor/' . ($actor->slug ?: $actor->id),
            '@type' => 'rico:' . $ricType,
        ];

        // ISAAR mandatory: Authorized Form of Name
        if (!empty($actor->authorized_form_of_name)) {
            $agent['rico:name'] = $actor->authorized_form_of_name;
            $agent['openricx:normalizedForm'] = $actor->authorized_form_of_name;
        }

        // ISAAR: Parallel Forms
        if (!empty($actor->parallel_form_of_name)) {
            $agent['openricx:alternativeForm'] = $actor->parallel_form_of_name;
        }

        // ISAAR: Other Forms
        if (!empty($actor->other_form_of_name)) {
            $agent['openricx:otherName'] = $actor->other_form_of_name;
        }

        // Dates
        if (!empty($actor->dates_of_existence)) {
            $agent['rico:date'] = $actor->dates_of_existence;
        }

        // History
        if (!empty($actor->history)) {
            $agent['rico:history'] = $actor->history;
        }

        // Places
        $places = $this->getPlacesForActor($actorId);
        if (!empty($places)) {
            $agent['rico:isAssociatedWithPlace'] = $places;
        }

        // Mandates
        $mandates = $this->getMandatesForActor($actorId);
        if (!empty($mandates)) {
            // RiC-O 1.1: Agent authorizedBy Mandate (there is no hasMandate).
            $agent['rico:authorizedBy'] = $mandates;
        }

        // Functions
        $functions = $this->getFunctionsForActor($actorId);
        if (!empty($functions)) {
            $agent['rico:performsOrPerformed'] = $functions;
        }

        // Occupation - structured occupation types (rico:OccupationType) (issue #660 Phase 1),
        // with legacy single-string actor.occupation as a fallback for instances
        // that have not yet migrated their occupation data.
        $occupations = $this->getOccupationsForActor($actorId);
        // RiC-O 1.1 links only a person to an occupation type; other agents,
        // and an occupation held only as text, use openricx:hasOccupation.
        if (!empty($occupations) && $ricType === 'Person') {
            $agent['rico:hasOrHadOccupationOfType'] = $occupations;
        } elseif (!empty($occupations)) {
            $agent['openricx:hasOccupation'] = array_column($occupations, 'rdfs:label');
        } elseif (!empty($actor->occupation)) {
            $agent['openricx:hasOccupation'] = $actor->occupation;
        }

        // Contact
        $contact = $this->getContactInfo($actorId);
        if ($contact) {
            $agent['openricx:contact'] = $contact;
        }

        // owl:sameAs: the verified external authorities (Wikidata, VIAF, LoC ...).
        if ($sameAs = \AhgCore\Support\ExternalAuthorityLinks::forActor($actorId)) {
            $agent['owl:sameAs'] = array_map(fn ($u) => ['@id' => $u], $sameAs);
        }

        return $agent;
    }

    /**
     * Serialize a Function to RIC-O JSON-LD with ISDF compliance
     */
    public function serializeFunction(int $functionId, array $options = []): array
    {
        $function = DB::table('function_object as f')
            ->leftJoin('function_object_i18n as i18n', 'f.id', '=', 'i18n.id')
            ->where('f.id', $functionId)
            ->first();

        if (!$function) {
            return ['error' => 'Function not found'];
        }

        $ricFunc = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'xsd' => self::XSD_NS,
            ],
            '@id' => $this->baseUri . '/function/' . $function->id,
            '@type' => 'openricx:Function',
        ];

        // ISDF: Name
        if (!empty($function->authorized_form_of_name)) {
            $ricFunc['rico:name'] = $function->authorized_form_of_name;
        }

        // ISDF: Description
        if (!empty($function->description)) {
            $ricFunc['rico:generalDescription'] = $function->description;
        }

        // ISDF: Dates
        if (!empty($function->dates)) {
            // ISDF 5.2.1: dates held as free text go on rico:date.
            $ricFunc['rico:date'] = $function->dates;
        }

        // ISDF: Activities
        $activities = $this->getActivitiesForFunction($functionId);
        if (!empty($activities)) {
            // No property links a function to its activities in RiC-O 1.1: each
            // activity is typed by the function instead (mapping 6.4).
            $ricFunc['@reverse'] = ['rico:hasActivityType' => $activities];
        }

        // ISDF: Performing Agents
        $agents = $this->getAgentsForFunction($functionId);
        if (!empty($agents)) {
            $ricFunc['rico:isOrWasPerformedBy'] = $agents;
        }

        // heratio#1845: the function is also a RiC Activity type, and
        // carries its file plan position and retention rule.
        $ricFunc['@type'] = ['openricx:Function', self::RICO_NS . 'ActivityType'];
        if (class_exists(\AhgFunctionManage\Services\FunctionHubService::class)) {
            foreach ((new \AhgFunctionManage\Services\FunctionHubService())->fileplanNodes($functionId) as $n) {
                $ricFunc['openricx:filePlanCode'][] = trim($n->code . ' ' . $n->title);
                if ($n->disposal_class_id) {
                    $rule = [
                        '@type' => self::RICO_NS . 'Rule',
                        'rico:name' => trim(($n->class_ref ?? '') . ' ' . ($n->disposal_class_title ?? '')),
                    ];
                    if ($n->retention_period_years !== null) {
                        $rule['rico:generalDescription'] = 'Retain ' . (int) $n->retention_period_years . ' years' . ($n->class_disposal_action ? ', then ' . $n->class_disposal_action : '');
                    }
                    if ($n->disposal_authority_number) {
                        $rule['rico:identifier'] = $n->disposal_authority_number;
                    }
                    $ricFunc['rico:isOrWasRegulatedBy'][] = $rule;
                }
            }
        }

        // heratio#1848: mandates governing this function.
        $mandates = $this->linkedMandates('function', $functionId);
        if (!empty($mandates)) {
            $ricFunc['rico:isOrWasRegulatedBy'] = array_merge($mandates, $ricFunc['rico:isOrWasRegulatedBy'] ?? []);
        }

        return $ricFunc;
    }

    /**
     * Serialize a Repository to RIC-O JSON-LD with ISDIAH compliance
     */
    public function serializeRepository(int $repositoryId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';
        $repo = DB::table('actor as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as i18n', 'a.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'repository_i18n as repo_i18n', 'a.id', $culture))
            ->leftJoin('slug', 'a.id', '=', 'slug.object_id')
            ->where('a.id', $repositoryId)
            ->select('a.*', I18nFallback::col('i18n', 'authorized_form_of_name', 'authorized_form_of_name'), I18nFallback::col('i18n', 'dates_of_existence', 'dates_of_existence'), I18nFallback::col('i18n', 'history', 'history'), I18nFallback::col('i18n', 'places', 'places'), I18nFallback::col('i18n', 'legal_status', 'legal_status'), I18nFallback::col('i18n', 'functions', 'functions'), I18nFallback::col('i18n', 'mandates', 'mandates'), I18nFallback::col('i18n', 'internal_structures', 'internal_structures'), I18nFallback::col('i18n', 'general_context', 'general_context'), I18nFallback::col('i18n', 'institution_responsible_identifier', 'institution_responsible_identifier'), I18nFallback::col('i18n', 'rules', 'rules'), I18nFallback::col('i18n', 'sources', 'sources'), I18nFallback::col('i18n', 'revision_history', 'revision_history'), I18nFallback::col('repo_i18n', 'geocultural_context', 'geocultural_context'), I18nFallback::col('repo_i18n', 'collecting_policies', 'collecting_policies'), I18nFallback::col('repo_i18n', 'buildings', 'buildings'), I18nFallback::col('repo_i18n', 'holdings', 'holdings'), I18nFallback::col('repo_i18n', 'finding_aids', 'finding_aids'), I18nFallback::col('repo_i18n', 'opening_times', 'opening_times'), I18nFallback::col('repo_i18n', 'access_conditions', 'access_conditions'), I18nFallback::col('repo_i18n', 'disabled_access', 'disabled_access'), I18nFallback::col('repo_i18n', 'research_services', 'research_services'), I18nFallback::col('repo_i18n', 'reproduction_services', 'reproduction_services'), I18nFallback::col('repo_i18n', 'public_facilities', 'public_facilities'), I18nFallback::col('repo_i18n', 'desc_institution_identifier', 'desc_institution_identifier'), I18nFallback::col('repo_i18n', 'desc_rules', 'desc_rules'), I18nFallback::col('repo_i18n', 'desc_sources', 'desc_sources'), I18nFallback::col('repo_i18n', 'desc_revision_history', 'desc_revision_history'), I18nFallback::col('repo_i18n', 'desc_language', 'desc_language'), I18nFallback::col('repo_i18n', 'desc_script', 'desc_script'), 'slug.slug')
            ->first();

        if (!$repo) {
            return ['error' => 'Repository not found'];
        }

        $ricRepo = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
            ],
            '@id' => $this->baseUri . '/repository/' . ($repo->slug ?: $repo->id),
            '@type' => 'rico:CorporateBody',
        ];

        // ISDIAH: Authorized Form
        if (!empty($repo->authorized_form_of_name)) {
            $ricRepo['rico:name'] = $repo->authorized_form_of_name;
        }

        // ISDIAH: Contact Information
        $contact = $this->getContactInfo($repositoryId);
        if ($contact) {
            $ricRepo['openricx:contact'] = $contact;
        }

        // ISDIAH: Access
        if (!empty($repo->access_conditions)) {
            // rico:conditionsOfAccess is for records; a repository's conditions
            // are a rule it is regulated by (OpenRiC 0.63.0).
            $ricRepo['rico:isOrWasRegulatedBy'] = [[
                '@type' => 'rico:Rule',
                'rico:title' => 'Conditions of access',
                'rico:hasOrHadRuleType' => ['@id' => 'https://openric.org/vocab/rule-type/access-rule'],
                'rico:generalDescription' => $repo->access_conditions,
            ]];
        }

        // ISDIAH: Holdings
        $holdings = $this->getHoldingsForRepository($repositoryId);
        if (!empty($holdings)) {
            $ricRepo['rico:isOrWasHolderOf'] = $holdings;
        }

        return $ricRepo;
    }

    /**
     * Serialize a RiC-native Place to RIC-O JSON-LD.
     */
    public function serializePlace(int $placeId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';

        $place = DB::table('ric_place as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as i18n', 'p.id', $culture))
            ->leftJoin('ric_place as parent', 'p.parent_id', '=', 'parent.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as parent_i18n', 'parent.id', $culture))
            ->where('p.id', $placeId)
            ->select([
                'p.*',
                I18nFallback::col('i18n', 'name', 'name'),
                I18nFallback::col('i18n', 'description', 'description'),
                I18nFallback::col('i18n', 'address', 'address'),
                'parent.id as parent_place_id',
                I18nFallback::col('parent_i18n', 'name', 'parent_name'),
            ])
            ->first();

        if (!$place) {
            return ['error' => 'Place not found'];
        }

        $ricPlace = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
                'owl' => 'http://www.w3.org/2002/07/owl#',
                'openric' => 'https://openric.org/ns/v1#',
            ],
            '@id' => $this->baseUri . '/place/' . $place->id,
            '@type' => 'rico:Place',
        ];

        if (!empty($place->name)) {
            $ricPlace['rico:name'] = $place->name;
        }

        if (!empty($place->description)) {
            $ricPlace['rico:generalDescription'] = $place->description;
        }

        if (!empty($place->address)) {
            $ricPlace['openricx:streetAddress'] = $place->address;
        }

        if (!empty($place->type_id)) {
            $ricPlace['openric:localType'] = $place->type_id;
        }

        if ($place->latitude !== null && $place->longitude !== null) {
            $ricPlace['rico:latitude'] = (float) $place->latitude;
            $ricPlace['rico:longitude'] = (float) $place->longitude;
        }

        if (!empty($place->authority_uri)) {
            $ricPlace['owl:sameAs'] = ['@id' => $place->authority_uri];
        }

        if ($place->parent_place_id) {
            $ricPlace['rico:isOrWasPartOf'] = [
                '@id' => $this->baseUri . '/place/' . $place->parent_place_id,
                '@type' => 'rico:Place',
                'rico:name' => $place->parent_name,
            ];
        }

        // heratio#1847: every name the place has had (rico:PlaceName, with
        // type, language and dates) and the places it belonged to, with dates.
        if (!empty($place->term_id) && class_exists(\AhgTermTaxonomy\Services\PlaceService::class)) {
            $places = new \AhgTermTaxonomy\Services\PlaceService($culture);
            $names = [];
            if (!empty($place->name)) {
                $names[] = ['@type' => 'rico:PlaceName', 'rico:textualValue' => $place->name, 'rico:type' => 'preferred'];
            }
            foreach ($places->names((int) $place->term_id) as $n) {
                $node = ['@type' => 'rico:PlaceName', 'rico:textualValue' => $n->name];
                if ($n->name_type) {
                    $node['rico:type'] = $n->name_type;
                }
                if ($n->language) {
                    $node['rico:hasOrHadLanguage'] = ['@type' => 'rico:Language', 'rico:name' => $n->language];
                }
                if ($n->start_date) {
                    $node['rico:beginningDate'] = ['@value' => $n->start_date, '@type' => 'xsd:date'];
                }
                if ($n->end_date) {
                    $node['rico:endDate'] = ['@value' => $n->end_date, '@type' => 'xsd:date'];
                }
                $names[] = $node;
            }
            if ($names) {
                $ricPlace['rico:hasOrHadPlaceName'] = $names;
            }
            foreach ($places->hierarchy((int) $place->term_id) as $h) {
                $parent = $places->ricPlace((int) $h->parent_term_id);
                $link = ['@id' => $this->baseUri . '/place/' . ($parent->id ?? 'term-'.$h->parent_term_id), '@type' => 'rico:Place', 'rico:name' => $h->parent_name];
                if ($h->start_date) {
                    $link['rico:beginningDate'] = ['@value' => $h->start_date, '@type' => 'xsd:date'];
                }
                if ($h->end_date) {
                    $link['rico:endDate'] = ['@value' => $h->end_date, '@type' => 'xsd:date'];
                }
                $existing = $ricPlace['rico:isOrWasPartOf'] ?? [];
                $ricPlace['rico:isOrWasPartOf'] = array_merge(isset($existing['@id']) ? [$existing] : $existing, [$link]);
            }
        }

        return $this->applyProvenance(
            $this->applyDeprecation($ricPlace, 'place', $placeId),
            'place',
            $placeId
        );
    }

    /**
     * Serialize a RiC-native Rule (mandate, law, policy) to RIC-O JSON-LD.
     */
    public function serializeRule(int $ruleId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';

        $rule = DB::table('ric_rule as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n as i18n', 'r.id', $culture))
            ->where('r.id', $ruleId)
            ->select([
                'r.*',
                I18nFallback::col('i18n', 'title', 'title'),
                I18nFallback::col('i18n', 'description', 'description'),
                I18nFallback::col('i18n', 'legislation', 'legislation'),
                I18nFallback::col('i18n', 'sources', 'sources'),
            ])
            ->first();

        if (!$rule) {
            return ['error' => 'Rule not found'];
        }

        $ricRule = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
                'owl' => 'http://www.w3.org/2002/07/owl#',
            ],
            '@id' => $this->baseUri . '/rule/' . $rule->id,
            '@type' => 'rico:Rule',
        ];

        if (!empty($rule->title)) {
            $ricRule['rico:title'] = $rule->title;
            $ricRule['rico:name'] = $rule->title;
        }

        if (!empty($rule->description)) {
            $ricRule['rico:generalDescription'] = $rule->description;
        }

        if (!empty($rule->type_id)) {
            // OpenRiC rule-type vocabulary; a local type it lacks is "custom".
            $vocabType = in_array($rule->type_id, ['law', 'mandate', 'policy', 'regulation'], true) ? $rule->type_id : 'custom';
            $ricRule['rico:hasOrHadRuleType'] = ['@id' => 'https://openric.org/vocab/rule-type/'.$vocabType];
            $ricRule['openric:localType'] = $rule->type_id;
        }

        if (!empty($rule->jurisdiction)) {
            $ricRule['openric:jurisdiction'] = $rule->jurisdiction;
        }

        if (!empty($rule->legislation)) {
            $ricRule['openricx:descriptiveNote'] = $rule->legislation;
        }

        if (!empty($rule->sources)) {
            $ricRule['dcterms:source'] = $rule->sources;
        }

        if (!empty($rule->authority_uri)) {
            $ricRule['owl:sameAs'] = $rule->authority_uri;
        }

        if ($rule->start_date || $rule->end_date) {
            $dateRange = ['@type' => 'openricx:DateRange'];
            if ($rule->start_date) {
                $dateRange['rico:beginningDate'] = [
                    '@value' => $rule->start_date,
                    '@type' => 'xsd:date',
                ];
            }
            if ($rule->end_date) {
                $dateRange['rico:endDate'] = [
                    '@value' => $rule->end_date,
                    '@type' => 'xsd:date',
                ];
            }
            $ricRule['openricx:hasDateRangeSet'] = $dateRange;
        }

        if (!empty($rule->citation)) {
            $ricRule['rico:identifier'] = $rule->citation;
        }
        if (!empty($rule->text_url)) {
            $ricRule['rdfs:seeAlso'] = ['@id' => $rule->text_url];
        }

        // heratio#1848: a rule linked as a mandate is a rico:Mandate; it
        // authorizes its agents and regulates the functions it governs.
        $links = class_exists(\AhgRic\Services\MandateService::class) ? (new \AhgRic\Services\MandateService())->linksForRule((int) $rule->id) : [];
        if ($links || $rule->type_id === 'mandate') {
            $ricRule['@type'] = ['rico:Rule', 'rico:Mandate'];
        }
        foreach ($links as $l) {
            if ($l->entity_type === 'actor') {
                $ricRule['rico:authorizes'][] = ['@id' => $this->baseUri . '/actor/' . ($l->slug ?: $l->entity_id), 'rico:name' => $l->name];
            } else {
                $ricRule['rico:regulatesOrRegulated'][] = ['@id' => $this->baseUri . '/function/' . $l->entity_id, 'rico:name' => $l->name];
            }
        }

        return $ricRule;
    }

    /**
     * Serialize a RiC-native Activity to RIC-O JSON-LD.
     *
     * Activity.type_id is mapped per mapping spec §6.5:
     *   every event is a rico:Activity; production / creation / contribution,
     *   accumulation / collection, custody, transfer, publication and
     *   reproduction also carry rico:hasActivityType (an OpenRiC IRI).
     */
    public function serializeActivity(int $activityId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';

        $act = DB::table('ric_activity as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_activity_i18n as i18n', 'a.id', $culture))
            ->leftJoin('ric_place as p', 'a.place_id', '=', 'p.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as p_i18n', 'p.id', $culture))
            ->where('a.id', $activityId)
            ->select([
                'a.*',
                I18nFallback::col('i18n', 'name', 'name'),
                I18nFallback::col('i18n', 'description', 'description'),
                I18nFallback::col('i18n', 'date_display', 'date_display'),
                'p.id as place_ric_id',
                I18nFallback::col('p_i18n', 'name', 'place_name'),
            ])
            ->first();

        if (!$act) {
            return ['error' => 'Activity not found'];
        }

        $activityType = $this->eventTypeToRic[strtolower($act->type_id ?? '')] ?? null;

        $ricAct = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
            ],
            '@id' => $this->baseUri . '/activity/' . $act->id,
            '@type' => 'rico:Activity',
        ];
        if ($activityType) {
            $ricAct['rico:hasActivityType'] = ['@id' => 'https://openric.org/vocab/activity-type/'.$activityType];
        }

        if (!empty($act->name)) {
            $ricAct['rico:name'] = $act->name;
        }

        if (!empty($act->description)) {
            $ricAct['rico:generalDescription'] = $act->description;
        }

        if (!empty($act->type_id)) {
            $ricAct['openric:localType'] = $act->type_id;
        }

        if ($act->start_date || $act->end_date || !empty($act->date_display)) {
            $dateRange = ['@type' => 'openricx:DateRange'];
            if ($act->start_date) {
                $dateRange['rico:beginningDate'] = [
                    '@value' => $act->start_date,
                    '@type' => 'xsd:date',
                ];
            }
            if ($act->end_date) {
                $dateRange['rico:endDate'] = [
                    '@value' => $act->end_date,
                    '@type' => 'xsd:date',
                ];
            }
            if (!empty($act->date_display)) {
                $dateRange['rico:expressedDate'] = $act->date_display;
            }
            $ricAct['rico:isAssociatedWithDate'] = $dateRange;
        }

        if ($act->place_ric_id) {
            $ricAct['rico:hasOrHadLocation'] = [
                '@id' => $this->baseUri . '/place/' . $act->place_ric_id,
                '@type' => 'rico:Place',
                'rico:name' => $act->place_name,
            ];
        }

        // What it resulted in, and who carried it out (OpenRiC provenance
        // events 6.2 and 6.3), leaving out what this viewer may not see.
        if ($results = ActivityPerformers::results((int) $act->id, $this->baseUri)) {
            $ricAct['rico:resultsOrResultedIn'] = $results;
        }
        if ($performers = ActivityPerformers::performers((int) $act->id, $this->baseUri)) {
            $ricAct['rico:isOrWasPerformedBy'] = $performers;
        }

        return $ricAct;
    }

    /**
     * Serialize a RiC-native Instantiation (digital or physical manifestation) to RIC-O JSON-LD.
     */
    public function serializeInstantiation(int $instantiationId, array $options = []): array
    {
        $culture = app()->getLocale() ?: 'en';

        $inst = DB::table('ric_instantiation as ri')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n as i18n', 'ri.id', $culture))
            ->leftJoin('information_object as io', 'ri.record_id', '=', 'io.id')
            ->leftJoin('slug as io_slug', 'io.id', '=', 'io_slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'io.id', $culture))
            ->where('ri.id', $instantiationId)
            ->select([
                'ri.*',
                I18nFallback::col('i18n', 'title', 'title'),
                I18nFallback::col('i18n', 'description', 'description'),
                I18nFallback::col('i18n', 'technical_characteristics', 'technical_characteristics'),
                I18nFallback::col('i18n', 'production_technical_characteristics', 'production_technical_characteristics'),
                'io_slug.slug as record_slug',
                I18nFallback::col('io_i18n', 'title', 'record_title'),
            ])
            ->first();

        if (!$inst) {
            return ['error' => 'Instantiation not found'];
        }

        $ricInst = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
            ],
            '@id' => $this->baseUri . '/instantiation/' . $inst->id,
            '@type' => 'rico:Instantiation',
        ];

        if (!empty($inst->title)) {
            $ricInst['rico:identifier'] = $inst->title;
            $ricInst['rico:title'] = $inst->title;
        }

        if (!empty($inst->description)) {
            $ricInst['rico:generalDescription'] = $inst->description;
        }

        if (!empty($inst->mime_type)) {
            $ricInst['openricx:hasMimeType'] = $inst->mime_type;
        }

        if (!empty($inst->carrier_type)) {
            $ricInst['rico:hasCarrierType'] = $inst->carrier_type;
        }

        if ($inst->extent_value !== null) {
            $ricInst['rico:hasExtent'] = [
                '@type' => 'rico:Extent',
                'rico:quantity' => (float) $inst->extent_value,
                'rico:unitOfMeasurement' => $inst->extent_unit ?: 'bytes',
            ];
        }

        if (!empty($inst->technical_characteristics)) {
            $ricInst['openricx:technicalCharacteristics'] = $inst->technical_characteristics;
        }

        if (!empty($inst->production_technical_characteristics)) {
            $ricInst['rico:productionTechnique'] =
                $inst->production_technical_characteristics;
        }

        if ($inst->record_id && $inst->record_slug) {
            $ricInst['rico:isOrWasInstantiationOf'] = [
                '@id' => $this->baseUri . '/informationobject/' . $inst->record_slug,
                '@type' => 'rico:Record',
                'rico:title' => $inst->record_title,
            ];
        }

        return $ricInst;
    }

    /**
     * Serialize with ISCAP compliance (Security/Access)
     */
    public function addIscapCompliance(array $ricEntity, int $entityId, string $entityType): array
    {
        return RicAccessRules::apply($ricEntity, $entityId, $entityType);
    }

    /**
     * Export entire RecordSet (Fonds/Collection) as JSON-LD
     */
    public function exportRecordSet(int $fondsId, array $options = []): array
    {
        // Same restriction block as a single record (GET /records/{slug}), on the
        // root and on every descendant.
        $fonds = $this->addIscapCompliance($this->serializeRecord($fondsId, $options), $fondsId, 'information_object');

        // Include all descendants
        $descendants = $this->getAllDescendants($fondsId);
        
        $graph = [
            '@context' => [
                self::RICO_NS => self::RICO_NS,
                'rdf' => self::RDF_NS,
            ],
            '@graph' => array_merge([$fonds], $descendants),
        ];

        // Pretty print if requested
        if ($options['pretty'] ?? false) {
            return json_encode($graph, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return $graph;
    }

    /**
     * Get dates for a record
     */
    private function getDatesForRecord(int $ioId): ?array
    {
        $dates = DB::table('event')
            ->leftJoin('event_i18n', function ($j) {
                $j->on('event.id', '=', 'event_i18n.id')
                   ->where('event_i18n.culture', '=', 'en');
            })
            ->where('event.object_id', $ioId)
            ->select('event.id', 'event.type_id', 'event.start_date', 'event.end_date', 'event_i18n.date as date_display')
            ->get();

        if ($dates->isEmpty()) {
            return null;
        }

        $dateRanges = [];
        foreach ($dates as $date) {
            $dateRanges[] = array_filter([
                '@type' => 'openricx:DateRange',
                'rico:beginningDate' => $date->start_date ?? null,
                'rico:endDate' => $date->end_date ?? null,
                'rico:date' => $date->date_display ?? null,
                'rico:hasDateType' => isset(self::DATE_TYPES[(int) $date->type_id])
                    ? ['@id' => 'https://openric.org/vocab/date-type/'.self::DATE_TYPES[(int) $date->type_id]] : null,
            ], fn ($v) => $v !== null);
        }

        return $dateRanges;
    }

    /**
     * Get languages for a record
     */
    private function getLanguagesForRecord(int $ioId): array
    {
        return DB::table('object_term_relation')
            ->join('term_i18n', function ($j) {
                $j->on('object_term_relation.term_id', '=', 'term_i18n.id')
                   ->where('term_i18n.culture', '=', 'en');
            })
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $ioId)
            ->where('term.taxonomy_id', 7)
            ->pluck('term_i18n.name')
            ->map(fn($lang) => [
                '@type' => self::RICO_NS . 'Language',
                'openricx:languageCode' => $lang,
            ])
            ->toArray();
    }

    /**
     * Get repository for a record
     */
    private function getRepositoryForRecord(int $ioId): ?object
    {
        return DB::table('repository as r')
            ->leftJoin('actor_i18n as i18n', function ($j) {
                $j->on('r.id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->leftJoin('slug', 'r.id', '=', 'slug.object_id')
            ->join('information_object', 'information_object.repository_id', '=', 'r.id')
            ->where('information_object.id', $ioId)
            ->select('r.*', 'i18n.authorized_form_of_name', 'slug.slug')
            ->first();
    }

    /**
     * Get subjects for a record
     */
    private function getSubjectsForRecord(int $ioId): array
    {
        return DB::table('object_term_relation as otr')
            ->join('term as t', 'otr.term_id', '=', 't.id')
            ->join('term_i18n as ti', 't.id', '=', 'ti.id')
            ->where('otr.object_id', $ioId)
            ->where('t.taxonomy_id', 35) // Subject taxonomy
            ->where('ti.culture', 'en')
            ->pluck('ti.name')
            ->map(fn($name) => [
                '@type' => 'skos:Concept',
                'skos:prefLabel' => $name,
            ])
            ->toArray();
    }

    /**
     * Get creators (agents) for a record
     */
    private function getCreatorsForRecord(int $ioId): array
    {
        return DB::table('event')
            ->join('actor as a', 'event.actor_id', '=', 'a.id')
            ->join('actor_i18n as i18n', function ($j) {
                $j->on('a.id', '=', 'i18n.id')->where('i18n.culture', '=', 'en');
            })
            ->where('event.object_id', $ioId)
            ->where('event.type_id', TermId::EVENT_TYPE_CREATION)
            ->whereNotNull('event.actor_id')
            ->leftJoin('slug as s', 's.object_id', '=', 'a.id')
            ->select('a.id', 's.slug', 'i18n.authorized_form_of_name', 'a.entity_type_id')
            ->distinct()
            ->get()
            ->map(fn($actor) => [
                // Same address the agent itself is published under (slug, else id).
                '@id' => $this->baseUri . '/actor/' . ($actor->slug ?: $actor->id),
                '@type' => self::RICO_NS . (self::ACTOR_TYPE_TO_RIC[(int) $actor->entity_type_id] ?? 'Agent'),
                'rico:name' => $actor->authorized_form_of_name,
            ])
            ->toArray();
    }

    /**
     * Get instantiations (digital objects) for a record
     */
    private function getInstantiationsForRecord(int $ioId): array
    {
        // Digital-object instantiations (the automatic manifestations). #1447 -
        // additional objects attached directly to the description (no child
        // records) are also manifestations of this record, so they join the set.
        $digitalObjects = DB::table('digital_object as do')
            ->where('do.object_id', $ioId)
            ->get();
        if (class_exists(\AhgCore\Services\AttachedDigitalObjectService::class)) {
            $attached = app(\AhgCore\Services\AttachedDigitalObjectService::class)->attachedMasters((int) $ioId);
            if ($attached->isNotEmpty()) {
                $digitalObjects = $digitalObjects->concat($attached);
            }
        }
        $out = $digitalObjects
            ->map(fn($do) => [
                '@type' => self::RICO_NS . 'Instantiation',
                'rico:identifier' => $do->name,
                'rico:title' => $do->name,
                'openricx:hasMimeType' => $do->mime_type ?? null,
                'openricx:size' => $do->byte_size ?? null,
            ])
            ->toArray();

        // #1425 tail: manual rico:Instantiation rows entered via the RiC form
        // (the operator's originals / copies / surrogates). Auto-derived rows
        // (source='auto') mirror the digital objects already emitted above, so
        // only 'manual' rows are added here to avoid duplicates.
        if (Schema::hasTable('ric_instantiation')) {
            $culture = app()->getLocale();
            $hasSource = Schema::hasColumn('ric_instantiation', 'source');
            $manual = DB::table('ric_instantiation as ri')
                ->leftJoin('ric_instantiation_i18n as rii', function ($j) use ($culture) {
                    $j->on('ri.id', '=', 'rii.id')->where('rii.culture', '=', $culture);
                })
                ->where('ri.record_id', $ioId)
                ->when($hasSource, fn ($q) => $q->where('ri.source', 'manual'))
                ->get()
                ->map(fn ($ri) => array_filter([
                    '@id' => $this->baseUri . '/instantiation/' . $ri->id,
                    '@type' => self::RICO_NS . 'Instantiation',
                    'rico:identifier' => $ri->title ?? null,
                    'rico:title' => $ri->title ?? null,
                    'openricx:hasMimeType' => $ri->mime_type ?? null,
                    'rico:hasCarrierType' => $ri->carrier_type ?? null,
                    // An Extent node, not a literal (RiC-O 1.0.2 range rico:Extent).
                    'rico:hasExtent' => ($ri->extent_value !== null && $ri->extent_value !== '')
                        ? array_filter([
                            '@type' => self::RICO_NS . 'Extent',
                            'rico:textualValue' => trim(((string) $ri->extent_value) . ' ' . ($ri->extent_unit ?? '')),
                            'rico:quantity' => is_numeric($ri->extent_value) ? (float) $ri->extent_value : null,
                            'rico:unitOfMeasurement' => $ri->extent_unit ?: null,
                        ], fn ($v) => $v !== null && $v !== '')
                        : null,
                    'openricx:descriptiveNote' => $ri->description ?? null,
                ], fn ($v) => $v !== null && $v !== ''))
                ->toArray();
            $out = array_merge($out, $manual);
        }

        return $out;
    }

    /**
     * Get child records
     */
    private function getChildRecords(int $parentId): array
    {
        return DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', 'io.id', '=', 'i18n.id')
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->where('io.parent_id', $parentId)
            ->select('io.id', 'slug.slug', 'i18n.title', 'io.identifier')
            ->get()
            ->map(fn($child) => [
                '@id' => $this->baseUri . '/informationobject/' . ($child->slug ?? $child->id),
                '@type' => self::RICO_NS . 'RecordPart',
                'rico:identifier' => $child->identifier,
                'rico:title' => $child->title,
            ])
            ->toArray();
    }

    /**
     * Get all descendants recursively
     */
    private function getAllDescendants(int $parentId, int $depth = 0): array
    {
        if ($depth > 10) {
            return []; // Prevent infinite recursion
        }

        // Children by parent_id in tree order. The id used to be read back from the
        // child's slug URI, so a slug gave id 0 (an error node) and a slug starting
        // with digits ("1938-127-pdf-1") exported a different record (id 1938).
        $childIds = DB::table('information_object')->where('parent_id', $parentId)
            ->orderBy('lft')->pluck('id');
        // The export route is public: hold each descendant to the same rules as the root -
        // the shared gate for non-staff (drafts, embargo, classification, ICIP, ODRL, tenant)
        // and restricted community-protocol terms. A hidden record's descendants go with it.
        $hidden = \AhgRic\Support\RicDisclosure::hidden($childIds->all());
        $allDescendants = [];

        foreach ($childIds as $childId) {
            $childId = (int) $childId;
            if (isset($hidden[$childId]) || ! \AhgCore\Services\TermProtocolGate::allowsRecord($childId)) {
                continue;
            }
            $allDescendants[] = $this->addIscapCompliance(
                $this->serializeRecord($childId, ['include_children' => false]), $childId, 'information_object');
            $allDescendants = array_merge($allDescendants, $this->getAllDescendants($childId, $depth + 1));
        }

        return $allDescendants;
    }

    /**
     * Get places for an actor
     */
    private function getPlacesForActor(int $actorId): array
    {
        // Places for actors are stored in actor_i18n.places text field
        $placesText = DB::table('actor_i18n')
            ->where('id', $actorId)
            ->where('culture', 'en')
            ->value('places');

        if (empty($placesText)) {
            return [];
        }

        return [
            [
                '@type' => self::RICO_NS . 'Place',
                'rico:name' => strip_tags($placesText),
            ],
        ];
    }

    /**
     * Get mandates for an actor
     */
    private function getMandatesForActor(int $actorId): array
    {
        // heratio#1848: mandates linked as entities (ric_rule via ahg_mandate_link).
        $out = $this->linkedMandates('actor', $actorId);

        // The ISAAR(CPF) 5.2.6 text stays, as a described mandate of its own.
        $mandateText = DB::table('actor_i18n')
            ->where('id', $actorId)
            ->where('culture', 'en')
            ->value('mandates');
        if (!empty($mandateText)) {
            $out[] = [
                '@type' => self::RICO_NS . 'Mandate',
                'rico:generalDescription' => strip_tags($mandateText),
            ];
        } elseif (empty($out) && \Illuminate\Support\Facades\Schema::hasTable('mandate')) {
            foreach (DB::table('mandate')->where('actor_id', $actorId)->get() as $m) {
                $out[] = ['@type' => self::RICO_NS . 'Mandate', 'rico:generalDescription' => $m->description ?? null];
            }
        }

        return $out;
    }

    /**
     * heratio#1848: mandates linked to an actor or a function, as rico:Mandate
     * nodes with their citation and the dates the link applies.
     */
    protected function linkedMandates(string $entityType, int $entityId): array
    {
        if (!class_exists(\AhgRic\Services\MandateService::class)) {
            return [];
        }
        $out = [];
        foreach ((new \AhgRic\Services\MandateService())->linksFor($entityType, $entityId) as $l) {
            $m = [
                '@id' => $this->baseUri . '/rule/' . $l->rule_id,
                '@type' => self::RICO_NS . 'Mandate',
                'rico:name' => $l->title,
            ];
            if (!empty($l->citation)) {
                $m['rico:identifier'] = $l->citation;
            }
            if ($l->start_date || $l->end_date) {
                $range = ['@type' => 'openricx:DateRange'];
                if ($l->start_date) {
                    $range['rico:beginningDate'] = ['@value' => $l->start_date, '@type' => 'xsd:date'];
                }
                if ($l->end_date) {
                    $range['rico:endDate'] = ['@value' => $l->end_date, '@type' => 'xsd:date'];
                }
                $m['openricx:hasDateRangeSet'] = $range;
            }
            $out[] = $m;
        }

        return $out;
    }

    /**
     * Get functions for an actor
     */
    private function getFunctionsForActor(int $actorId): array
    {
        // heratio#1845: one read path - ISAAR relations (either direction)
        // and dated authority-function links.
        if (class_exists(\AhgFunctionManage\Services\FunctionHubService::class)) {
            return array_map(fn ($f) => [
                '@id' => $this->baseUri . '/function/' . $f->id,
                '@type' => 'openricx:Function',
                'rico:name' => $f->name,
            ], (new \AhgFunctionManage\Services\FunctionHubService())->functionsForAgent($actorId));
        }

        return DB::table('relation as r')
            ->join('function_object as f', 'r.object_id', '=', 'f.id')
            ->join('function_object_i18n as fi', 'f.id', '=', 'fi.id')
            ->where('r.subject_id', $actorId)
            ->where('r.type_id', 40) // Function relation
            ->select('f.id', 'fi.authorized_form_of_name')
            ->get()
            ->map(fn($func) => [
                '@id' => $this->baseUri . '/function/' . $func->id,
                '@type' => 'openricx:Function',
                'rico:name' => $func->authorized_form_of_name,
            ])
            ->toArray();
    }

    /**
     * Get structured occupation types (rico:OccupationType) for an actor (issue #660 Phase 1).
     *
     * Guarded with Schema::hasTable so a half-installed instance (model code
     * deployed but migration not yet run) does not crash the agent serializer.
     *
     * @return array<int, array<string,mixed>>
     */
    private function getOccupationsForActor(int $actorId): array
    {
        if (!Schema::hasTable('ric_occupation')) {
            return [];
        }

        $rows = DB::table('ric_occupation')
            ->where('actor_id', $actorId)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $node = [
                '@id' => $this->baseUri . '/occupation/' . $row->id,
                '@type' => 'rico:OccupationType',
                'rdfs:label' => $row->title,
            ];

            if (!empty($row->start_date)) {
                $node['rico:beginningDate'] = $row->start_date;
            }
            if (!empty($row->end_date)) {
                $node['rico:endDate'] = $row->end_date;
            }
            if (!empty($row->description)) {
                $node['openricx:descriptiveNote'] = $row->description;
            }
            if (!empty($row->is_current)) {
                $node['openricx:isCurrent'] = true;
            }

            $out[] = $node;
        }

        return $out;
    }

    /**
     * Get contact info for an actor
     */
    private function getContactInfo(int $actorId): ?array
    {
        $contact = DB::table('contact_information')
            ->where('actor_id', $actorId)
            ->first();

        if (!$contact) {
            return null;
        }

        return [
            '@type' => 'openricx:ContactPoint',
            'openricx:streetAddress' => $contact->street_address ?? null,
            'openricx:postalCode' => $contact->postal_code ?? null,
            'openricx:city' => $contact->city ?? null,
            'openricx:country' => $contact->country ?? null,
            'openricx:telephone' => $contact->telephone ?? null,
            'openricx:email' => $contact->email ?? null,
        ];
    }

    /**
     * Get activities for a function
     */
    private function getActivitiesForFunction(int $functionId): array
    {
        // ric_activity has no function column: activities are tied to a function through
        // the relation table, in either direction.
        $linked = DB::table('relation')->where('subject_id', $functionId)->pluck('object_id')
            ->merge(DB::table('relation')->where('object_id', $functionId)->pluck('subject_id'));

        return DB::table('ric_activity')
            ->whereIn('id', $linked->unique()->all())
            ->get()
            ->map(fn($act) => [
                '@id' => $this->baseUri . '/activity/' . $act->id,
                '@type' => 'rico:Activity',
            ])
            ->toArray();
    }

    /**
     * Get agents for a function
     */
    private function getAgentsForFunction(int $functionId): array
    {
        // heratio#1845: both stores, either direction.
        if (class_exists(\AhgFunctionManage\Services\FunctionHubService::class)) {
            $out = [];
            foreach ((new \AhgFunctionManage\Services\FunctionHubService())->agents($functionId) as $a) {
                $type = (int) DB::table('actor')->where('id', $a->id)->value('entity_type_id');
                $out[] = [
                    '@id' => $this->baseUri . '/actor/' . ($a->slug ?: $a->id),
                    '@type' => self::RICO_NS . (self::ACTOR_TYPE_TO_RIC[$type] ?? 'Agent'),
                    'rico:name' => $a->name,
                ];
            }

            return $out;
        }

        return DB::table('relation as r')
            ->join('actor as a', 'r.object_id', '=', 'a.id')
            ->join('actor_i18n as i18n', 'a.id', '=', 'i18n.id')
            ->where('r.subject_id', $functionId)
            ->where('r.type_id', 40) // Performs function
            ->leftJoin('slug as s', 's.object_id', '=', 'a.id')
            ->select('a.id', 's.slug', 'i18n.authorized_form_of_name', 'a.entity_type_id')
            ->get()
            ->map(fn($agent) => [
                '@id' => $this->baseUri . '/actor/' . ($agent->slug ?: $agent->id),
                '@type' => self::RICO_NS . (self::ACTOR_TYPE_TO_RIC[(int) $agent->entity_type_id] ?? 'Agent'),
                'rico:name' => $agent->authorized_form_of_name,
            ])
            ->toArray();
    }

    /**
     * Get holdings for a repository
     */
    private function getHoldingsForRepository(int $repositoryId): array
    {
        $holdings = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', 'io.id', '=', 'i18n.id')
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->leftJoin('term as level', 'io.level_of_description_id', '=', 'level.id')
            ->leftJoin('term_i18n as level_i18n', 'level.id', '=', 'level_i18n.id')
            ->where('io.repository_id', $repositoryId)
            ->whereIn('level_i18n.name', ['fonds', 'collection'])
            ->select('io.id', 'slug.slug', 'i18n.title', 'level_i18n.name as level')
            ->limit(100)
            ->get();

        return $holdings->map(fn($h) => [
            '@id' => $this->baseUri . '/informationobject/' . ($h->slug ?? $h->id),
            '@type' => self::RICO_NS . 'RecordSet',
            'rico:name' => $h->title,
        ])->toArray();
    }

    // =========================================================================
    // THING SERIALIZATION (boxes, containers - rico:Thing)
    // =========================================================================

    /**
     * Serialize a ric_thing (box/container) to RIC-O JSON-LD.
     */
    public function serializeThing(int $thingId, array $options = []): array
    {
        $culture = $options['culture'] ?? 'en';

        $thing = DB::table('ric_thing as rt')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_thing_i18n as rti', 'rt.id', $culture))
            ->leftJoin('physical_object_extended as poe', 'rt.physical_object_id', '=', 'poe.physical_object_id')
            ->where('rt.id', $thingId)
            ->select([
                'rt.*',
                I18nFallback::col('rti', 'name', 'name'), I18nFallback::col('rti', 'description', 'description'), I18nFallback::col('rti', 'condition_note', 'condition_note'),
                'poe.barcode', 'poe.building', 'poe.floor', 'poe.room',
                'poe.aisle', 'poe.bay', 'poe.rack', 'poe.shelf', 'poe.position',
                'poe.total_capacity', 'poe.used_capacity', 'poe.capacity_unit',
                'poe.width', 'poe.height', 'poe.depth',
                'poe.climate_controlled', 'poe.security_level as ext_security_level',
            ])
            ->first();

        if (!$thing) {
            return ['error' => 'Thing not found'];
        }

        $record = [
            '@context' => [
                'rico' => self::RICO_NS,
                'openricx' => self::OPENRICX_NS,
                'dcterms' => 'http://purl.org/dc/terms/',
                'rdf' => self::RDF_NS,
                'rdfs' => self::RDFS_NS,
                'xsd' => self::XSD_NS,
            ],
            '@id' => $this->baseUri . '/thing/' . $thingId,
            // A box, folder or other container (mapping 6.6); its kind as text.
            '@type' => 'openricx:Container',
            'openric:localType' => $thing->type_id ?? 'box',
        ];

        if (!empty($thing->name)) {
            $record['rico:name'] = $thing->name;
        }
        if (!empty($thing->identifier)) {
            $record['rico:identifier'] = $thing->identifier;
        }
        if (!empty($thing->description)) {
            $record['rico:generalDescription'] = $thing->description;
        }
        if (!empty($thing->barcode)) {
            $record['rico:identifier'] = [
                ['@type' => 'rico:Identifier', 'rdfs:label' => 'barcode', 'rico:textualValue' => $thing->barcode],
            ];
        }

        // Physical dimensions and condition, as text
        $dimensions = array_filter([
            'width' => $thing->width ?? null,
            'height' => $thing->height ?? null,
            'depth' => $thing->depth ?? null,
        ]);
        $physical = array_filter([
            $dimensions ? implode(', ', array_map(fn ($k, $v) => $k.' '.$v, array_keys($dimensions), $dimensions)) : null,
            $thing->condition_note ?: null,
            $thing->climate_controlled ? 'Climate controlled' : null,
        ]);
        if ($physical) {
            $record['rico:physicalCharacteristicsNote'] = implode('. ', $physical);
        }

        // Capacity: how much it holds, and how much of that is used
        if ($thing->total_capacity) {
            $unit = $thing->capacity_unit ?? 'items';
            $record['rico:hasExtent'] = [
                '@type' => 'rico:Extent',
                'rico:quantity' => (int) $thing->total_capacity,
                'rico:textualValue' => (int) ($thing->used_capacity ?? 0).' of '.(int) $thing->total_capacity.' '.$unit.' used',
            ];
        }

        // Current location (from ric_thing_location)
        $currentLocation = DB::table('ric_thing_location as rtl')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_place_i18n as rpi', 'rtl.ric_place_id', $culture, required: true))
            ->where('rtl.ric_thing_id', $thingId)
            ->where('rtl.is_current', 1)
            ->select('rtl.ric_place_id', I18nFallback::col('rpi', 'name', 'place_name'), 'rtl.start_date')
            ->first();

        if ($currentLocation) {
            $record['rico:hasOrHadLocation'] = [
                '@id' => $this->baseUri . '/place/' . $currentLocation->ric_place_id,
                '@type' => self::RICO_NS . 'Place',
                'rico:name' => $currentLocation->place_name,
            ];
        } elseif ($thing->building || $thing->room) {
            // Fallback to physical_object_extended location
            $locationParts = array_filter([
                $thing->building, $thing->floor ? 'Floor ' . $thing->floor : null,
                $thing->room ? 'Room ' . $thing->room : null,
                $thing->aisle ? 'Aisle ' . $thing->aisle : null,
                $thing->bay ? 'Bay ' . $thing->bay : null,
                $thing->rack ? 'Rack ' . $thing->rack : null,
                $thing->shelf ? 'Shelf ' . $thing->shelf : null,
            ]);
            if (!empty($locationParts)) {
                $record['rico:hasOrHadLocation'] = [
                    '@type' => self::RICO_NS . 'Place',
                    'rico:name' => implode(' > ', $locationParts),
                ];
            }
        }

        // Contained instantiations
        $instantiations = DB::table('ric_thing_instantiation as rti2')
            ->join('ric_instantiation as ri', 'rti2.ric_instantiation_id', '=', 'ri.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n as rii', 'ri.id', $culture))
            ->where('rti2.ric_thing_id', $thingId)
            ->select('ri.id', 'ri.record_id', I18nFallback::col('rii', 'title', 'title'), 'rti2.sequence_number')
            ->orderBy('rti2.sequence_number')
            ->get();

        if ($instantiations->isNotEmpty()) {
            // What it holds points to it (openricx:isOrWasStoredIn).
            $record['@reverse']['openricx:isOrWasStoredIn'] = $instantiations->map(fn($inst) => array_filter([
                '@id' => $this->baseUri . '/instantiation/' . $inst->id,
                '@type' => 'rico:Instantiation',
                'rico:title' => $inst->title,
                'rico:isOrWasInstantiationOf' => $inst->record_id ? ['@id' => $this->baseUri . '/informationobject/' . $inst->record_id] : null,
            ]))->toArray();
        }

        // Parent container
        if ($thing->parent_id) {
            $record['openricx:isOrWasStoredIn'] = [
                '@id' => $this->baseUri . '/thing/' . $thing->parent_id,
                '@type' => 'openricx:Container',
            ];
        }

        // ponytail: the status (active, retired) is a working flag with no RiC
        // or OpenRiC property, so it is not sent; add one if OpenRiC names it.

        return $record;
    }

    // =========================================================================
    //  #77 phase 3: JSON-LD -> turtle converter
    // =========================================================================
    //
    // Replaces the FusekiSyncService::buildEntityTurtle stub (rico:type +
    // rdfs:label only) with a full RIC-O turtle emission backed by the
    // serialize{Place,Rule,Activity,Instantiation} methods above. The
    // Heratio JSON-LD shape is restricted enough that a focused converter
    // is small + correct - no need to pull in a full RDF library.
    //
    // Supported shapes (the only ones serialize* methods produce):
    //   - @context: prefix map -> @prefix directives
    //   - @id: subject URI -> <URI>
    //   - @type: rdf:type -> <subject> a <type> .
    //   - scalar values (string/int/float/bool) -> typed literals
    //   - nested objects with @id + @type -> two-line block (subject -> nested-id ; nested-id -> nested fields)
    //   - arrays of scalars -> repeated triples with the same predicate

    /**
     * Convert a JSON-LD array (as returned by serialize*) to a turtle
     * body suitable for `INSERT DATA { GRAPH <uri> { ... } }`. Returns
     * an empty string when the input lacks @id or has an `error` key.
     */
    public static function toTurtle(array $jsonLd): string
    {
        if (isset($jsonLd['error']) || empty($jsonLd['@id'])) {
            return '';
        }

        $prefixes = $jsonLd['@context'] ?? [];
        $subject = '<' . $jsonLd['@id'] . '>';
        $lines = [];

        // @prefix directives. Stable order so diffs are quiet.
        $declared = [];
        foreach ($prefixes as $alias => $uri) {
            if (!is_string($uri)) continue;
            $declared[$alias] = $uri;
        }
        // Common openric extension uses a default namespace - declare lazily
        // when we actually emit a property in it.
        // Canonical openric: namespace = the public OpenRiC community NS, and
        // MUST match the JSON-LD @context (JsonLdConverter) so the prefix
        // resolves identically in every serialisation (round-trip safe).
        $declared['openric'] = $declared['openric'] ?? 'https://openric.org/ns/v1#';
        ksort($declared);
        foreach ($declared as $alias => $uri) {
            $lines[] = '@prefix ' . $alias . ': <' . $uri . '> .';
        }
        $lines[] = '';

        // Body. For each property emit `subject predicate object .` Keep
        // the entity self-contained per turtle file - nested objects that
        // carry an @id get inlined as a separate statement block.
        $extraStatements = [];
        $parts = [];
        foreach ($jsonLd as $key => $value) {
            if (str_starts_with($key, '@')) continue;
            $emitted = self::emitProperty($key, $value, $extraStatements);
            if ($emitted !== null) {
                $parts[] = $emitted;
            }
        }

        // rdf:type comes from @type
        $type = $jsonLd['@type'] ?? null;
        if ($type) {
            array_unshift($parts, 'a ' . self::predicateOrUri((string) $type));
        }

        if (empty($parts)) {
            // Nothing to emit (no type, no properties) - bail out so we don't
            // produce a half-empty triple.
            return '';
        }

        $lines[] = $subject;
        foreach ($parts as $i => $p) {
            $suffix = ($i === count($parts) - 1) ? ' .' : ' ;';
            $lines[] = '    ' . $p . $suffix;
        }

        // Inline nested-entity statements (one block per nested @id seen).
        foreach ($extraStatements as $block) {
            $lines[] = '';
            $lines[] = $block;
        }

        return implode("\n", $lines);
    }

    /**
     * RDF/XML for a serialized entity (#1425 A2). Turtle is not valid inside an
     * OAI-PMH <metadata> element or an XML export envelope, which both require
     * XML; RDF/XML is. The JSON-LD from serializeRecord()/serializeAgent()/etc.
     * maps mechanically: scalars become literals, `{'@id':...}` become
     * rdf:resource references, `{'@value':...}` become typed literals, and
     * nested maps become rdf:parseType="Resource" blank nodes. Returns '' for
     * an error/empty entity so callers can fall through cleanly.
     *
     * NOT wrapped in <?xml?>: OAI embeds this inside a larger document, so the
     * caller owns the prolog. Namespaces are declared on the root rdf:RDF.
     */
    public static function toRdfXml(array $jsonLd): string
    {
        if (isset($jsonLd['error']) || empty($jsonLd['@id'])) {
            return '';
        }

        $esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $body = '';
        foreach ($jsonLd as $key => $value) {
            if (str_starts_with($key, '@')) {
                continue;
            }
            $body .= self::rdfXmlProperty($key, $value, $esc, 2);
        }

        $type = $jsonLd['@type'] ?? null;
        $typeLine = $type ? '  <rdf:type rdf:resource="'.$esc($type).'"/>'."\n" : '';

        return '<rdf:RDF xmlns:rdf="'.self::RDF_NS.'" xmlns:rdfs="'.self::RDFS_NS.'" xmlns:rico="'.self::RICO_NS.'">'."\n"
            .'  <rdf:Description rdf:about="'.$esc($jsonLd['@id']).'">'."\n"
            .$typeLine
            .$body
            .'  </rdf:Description>'."\n"
            .'</rdf:RDF>';
    }

    /**
     * One RDF/XML property line (or block) for toRdfXml(). Recurses for nested
     * maps and iterates lists. $depth drives indentation only.
     */
    private static function rdfXmlProperty(string $key, $value, callable $esc, int $depth): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        // A property IRI/CURIE like "rico:title" is emitted verbatim as the
        // element name; a bare key is namespaced into rico:.
        $el = str_contains($key, ':') ? $key : 'rico:'.$key;
        $pad = str_repeat('  ', $depth);

        // List -> repeat the property per member.
        if (is_array($value) && array_is_list($value)) {
            $out = '';
            foreach ($value as $member) {
                $out .= self::rdfXmlProperty($key, $member, $esc, $depth);
            }

            return $out;
        }

        if (is_array($value)) {
            // Reference to another entity by IRI.
            if (isset($value['@id'])) {
                return $pad.'<'.$el.' rdf:resource="'.$esc($value['@id']).'"/>'."\n";
            }
            // Typed/plain literal value object.
            if (array_key_exists('@value', $value)) {
                return $pad.'<'.$el.'>'.$esc($value['@value']).'</'.$el.'>'."\n";
            }
            // Anonymous nested resource (blank node).
            $inner = '';
            foreach ($value as $k => $v) {
                if (str_starts_with((string) $k, '@')) {
                    continue;
                }
                $inner .= self::rdfXmlProperty((string) $k, $v, $esc, $depth + 1);
            }
            if ($inner === '') {
                return '';
            }

            return $pad.'<'.$el.' rdf:parseType="Resource">'."\n".$inner.$pad.'</'.$el.'>'."\n";
        }

        return $pad.'<'.$el.'>'.$esc($value).'</'.$el.'>'."\n";
    }

    /**
     * Emit a single property (predicate + object pair) for the toTurtle
     * body. Returns null when the value is null/empty so the caller can
     * skip it without leaving a dangling semicolon.
     *
     * @param array<int,string> $extraStatements appended-to ref for nested-entity blocks
     */
    private static function emitProperty(string $key, $value, array &$extraStatements): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        $predicate = self::predicateOrUri($key);

        // Array of scalars / array of objects -> repeat predicate
        if (is_array($value) && !self::isAssoc($value)) {
            $objects = [];
            foreach ($value as $v) {
                $obj = self::emitObject($v, $extraStatements);
                if ($obj !== null) $objects[] = $obj;
            }
            if (empty($objects)) return null;
            return $predicate . ' ' . implode(', ', $objects);
        }

        // Single object (associative array with @id, or scalar)
        $obj = self::emitObject($value, $extraStatements);
        return $obj === null ? null : ($predicate . ' ' . $obj);
    }

    /**
     * Render a single object (literal, URI ref, or nested entity) for the
     * predicate-object slot. Nested entities with @id are rendered as a
     * URI reference here AND added to $extraStatements so their own type
     * + label appear as a separate block in the same turtle body.
     */
    private static function emitObject($value, array &$extraStatements): ?string
    {
        if ($value === null || $value === '') return null;

        if (is_bool($value)) {
            return $value ? '"true"^^xsd:boolean' : '"false"^^xsd:boolean';
        }
        if (is_int($value)) {
            return '"' . $value . '"^^xsd:integer';
        }
        if (is_float($value)) {
            return '"' . $value . '"^^xsd:decimal';
        }
        if (is_string($value)) {
            // Heuristic: a value that looks like an absolute URI -> URI ref;
            // otherwise treat as a literal. owl:sameAs / @id values come in
            // as strings here when they're not nested objects.
            if (preg_match('#^https?://|^urn:#i', $value)) {
                return '<' . $value . '>';
            }
            return self::escapeLiteral($value);
        }
        if (is_array($value) && self::isAssoc($value)) {
            // Nested entity: emit as URI reference in the parent triple +
            // append a separate block of statements about the nested URI.
            if (!empty($value['@id'])) {
                $nestedSubj = '<' . $value['@id'] . '>';
                $nestedLines = [];
                foreach ($value as $k => $v) {
                    if (str_starts_with($k, '@')) continue;
                    $nestedExtras = []; // nested entities don't recurse further
                    $emitted = self::emitProperty($k, $v, $nestedExtras);
                    if ($emitted !== null) $nestedLines[] = '    ' . $emitted;
                }
                if (!empty($value['@type'])) {
                    array_unshift($nestedLines, '    a ' . self::predicateOrUri((string) $value['@type']));
                }
                if (!empty($nestedLines)) {
                    $body = implode(" ;\n", $nestedLines) . ' .';
                    $extraStatements[] = $nestedSubj . "\n" . $body;
                }
                return $nestedSubj;
            }
            // Anonymous nested object - flatten as a literal "key=value" string
            // (no blank-node syntax to avoid gettings tangled with INSERT DATA).
            return self::escapeLiteral(json_encode($value));
        }

        return null;
    }

    /**
     * Render a key as a turtle predicate. Already-prefixed values like
     * `rico:name` pass through; absolute URIs get angle-bracketed.
     */
    private static function predicateOrUri(string $key): string
    {
        if (preg_match('/^[a-z][a-z0-9_]*:[A-Za-z][\w\-]*$/i', $key)) {
            return $key; // already prefixed (e.g. rico:name)
        }
        if (preg_match('#^https?://|^urn:#i', $key)) {
            return '<' . $key . '>';
        }
        // Bare key (rare in our shape) - treat as openric:key by default
        return 'openric:' . $key;
    }

    private static function escapeLiteral(string $value): string
    {
        // Multi-line strings use turtle's """...""" form; escape inner triple
        // quotes by collapsing them. Single-line values use the cheaper "..."
        // form with backslash-escapes for backslash + double-quote.
        if (str_contains($value, "\n") || str_contains($value, "\r")) {
            $body = str_replace(['\\', '"""'], ['\\\\', '\\"\\"\\"'], $value);
            return '"""' . $body . '"""';
        }
        $body = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
        return '"' . $body . '"';
    }

    private static function isAssoc(array $arr): bool
    {
        if ($arr === []) return false;
        return array_keys($arr) !== range(0, count($arr) - 1);
    }
}
