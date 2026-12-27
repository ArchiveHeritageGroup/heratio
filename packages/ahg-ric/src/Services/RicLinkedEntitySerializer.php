<?php

/**
 * RiC-O links added in Heratio 2.0 (heratio#1845 to #1848), kept out of
 * RicSerializationService so that hotspot does not grow (audit H-26).
 *
 * Each method returns RiC-O JSON-LD fragments that the main serializer
 * merges into the entity it is building:
 *   - recordLinks      record -> function activity (#1845) and accessions (#1846)
 *   - functionExtras   function as ActivityType with file plan + retention (#1845)
 *   - placeExtras      dated place names and dated parents (#1847)
 *   - ruleExtras       citation, text link, Mandate links (#1848)
 *   - linkedMandates   mandates linked to an actor or function (#1848)
 *   - functionsForAgent / agentsForFunction  both agent-function stores (#1845)
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use AhgCore\Constants\TermId;
use AhgFunctionManage\Services\FunctionHubService;
use AhgTermTaxonomy\Services\PlaceService;
use Illuminate\Support\Facades\DB;

class RicLinkedEntitySerializer
{
    private const RICO_NS = 'https://www.ica.org/standards/RiC/ontology#';

    public function __construct(private string $baseUri)
    {
    }

    /** Record: activity typed by its file plan function, and accession events. */
    public function recordLinks(int $ioId): array
    {
        $out = [];
        $fn = (new FunctionHubService())->functionForRecord($ioId);
        if ($fn && $fn->function_object_id) {
            $out['rico:resultsOrResultedFrom'] = [
                '@type' => self::RICO_NS.'Activity',
                'rico:hasActivityType' => [
                    '@id' => $this->baseUri.'/function/'.$fn->function_object_id,
                    '@type' => self::RICO_NS.'ActivityType',
                    'rico:name' => $fn->function_name,
                ],
            ];
        }
        $accessions = $this->accessionsForRecord($ioId);
        if ($accessions) {
            $out['rico:isOrWasAffectedBy'] = $accessions;
        }
        // heratio#1862: content notes and reviewed revisions as PROV-O (prov:wasRevisionOf).
        $out += rescue(fn () => app(\AhgReparative\Services\LinkedDataExporter::class)->ricFragment('information_object', $ioId, $this->baseUri.'/informationobject/'.(DB::table('slug')->where('object_id', $ioId)->value('slug') ?? $ioId)), [], false);

        return $out;
    }

    /**
     * Accessions linked to a record, as RiC events (type Accession) with their
     * source agents as participants. Sources marked confidential on the
     * accession (CAAIS 2.1.6) are left out.
     */
    private function accessionsForRecord(int $ioId): array
    {
        $rows = DB::table('relation')
            ->join('accession as a', 'a.id', '=', 'relation.object_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'a.id')
            ->where('relation.subject_id', $ioId)
            ->where('relation.type_id', TermId::RELATION_ACCESSION)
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
            if (! empty($a->date)) {
                $event['rico:date'] = (string) $a->date;
            }
            foreach ($this->accessionDonors((int) $a->id) as $d) {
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

    private function accessionDonors(int $accessionId)
    {
        $confidential = DB::table('accession_caais_source')->where('accession_id', $accessionId)
            ->whereNotNull('confidentiality')->where('confidentiality', '!=', '')->pluck('actor_id')->all();

        return DB::table('relation')
            ->join('actor_i18n as ai', 'ai.id', '=', 'relation.object_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'relation.object_id')
            ->where('relation.subject_id', $accessionId)
            ->where('relation.type_id', TermId::RELATION_DONOR)
            ->whereNotIn('relation.object_id', $confidential ?: [0])
            ->groupBy('relation.object_id', 'slug.slug')
            ->selectRaw('relation.object_id as id, slug.slug, MIN(ai.authorized_form_of_name) as name')
            ->get();
    }

    /** Function: also a RiC ActivityType, with file plan codes, retention rules and mandates. */
    public function functionExtras(int $functionId): array
    {
        $out = ['@type' => ['openricx:Function', self::RICO_NS.'ActivityType']];
        $regulated = $this->linkedMandates('function', $functionId);
        foreach ((new FunctionHubService())->fileplanNodes($functionId) as $n) {
            $out['openricx:filePlanCode'][] = trim($n->code.' '.$n->title);
            if ($n->disposal_class_id) {
                $regulated[] = $this->retentionRule($n);
            }
        }
        if ($regulated) {
            $out['rico:isOrWasRegulatedBy'] = $regulated;
        }

        return $out;
    }

    private function retentionRule(object $n): array
    {
        $rule = [
            '@type' => self::RICO_NS.'Rule',
            'rico:name' => trim(($n->class_ref ?? '').' '.($n->disposal_class_title ?? '')),
        ];
        if ($n->retention_period_years !== null) {
            $rule['rico:generalDescription'] = 'Retain '.(int) $n->retention_period_years.' years'.($n->class_disposal_action ? ', then '.$n->class_disposal_action : '');
        }
        if ($n->disposal_authority_number) {
            $rule['rico:identifier'] = $n->disposal_authority_number;
        }

        return $rule;
    }

    /**
     * Place: every name it has had (rico:PlaceName with type, language and
     * dates) and the places it belonged to, with dates. $partOf is the
     * existing rico:isOrWasPartOf value, if any.
     */
    public function placeExtras(object $place, string $culture, $partOf = null): array
    {
        if (empty($place->term_id)) {
            return [];
        }
        $places = new PlaceService($culture);
        $out = [];
        $names = empty($place->name) ? [] : [['@type' => 'rico:PlaceName', 'rico:textualValue' => $place->name, 'rico:type' => 'preferred']];
        foreach ($places->names((int) $place->term_id) as $n) {
            $names[] = array_filter([
                '@type' => 'rico:PlaceName',
                'rico:textualValue' => $n->name,
                'rico:type' => $n->name_type ?: null,
                'rico:hasOrHadLanguage' => $n->language ? ['@type' => 'rico:Language', 'rico:name' => $n->language] : null,
            ]) + $this->dates($n->start_date, $n->end_date);
        }
        if ($names) {
            $out['rico:hasOrHadPlaceName'] = $names;
        }
        $hierarchy = $places->hierarchy((int) $place->term_id);
        $parents = isset($partOf['@id']) ? [$partOf] : (array) $partOf;
        foreach ($hierarchy as $h) {
            $parent = $places->ricPlace((int) $h->parent_term_id);
            $parents[] = ['@id' => $this->baseUri.'/place/'.($parent->id ?? 'term-'.$h->parent_term_id), '@type' => 'rico:Place', 'rico:name' => $h->parent_name]
                + $this->dates($h->start_date, $h->end_date);
        }
        if (count($hierarchy)) {
            $out['rico:isOrWasPartOf'] = $parents;
        }

        return $out;
    }

    private function dates(?string $start, ?string $end): array
    {
        $out = [];
        if ($start) {
            $out['rico:beginningDate'] = ['@value' => $start, '@type' => 'xsd:date'];
        }
        if ($end) {
            $out['rico:endDate'] = ['@value' => $end, '@type' => 'xsd:date'];
        }

        return $out;
    }

    /**
     * Rule: citation and text link; a rule linked as a mandate is a
     * rico:Mandate that authorizes its agents and regulates its functions.
     */
    public function ruleExtras(object $rule): array
    {
        $out = [];
        if (! empty($rule->citation)) {
            $out['rico:identifier'] = $rule->citation;
        }
        if (! empty($rule->text_url)) {
            $out['rdfs:seeAlso'] = ['@id' => $rule->text_url];
        }
        $links = (new MandateService())->linksForRule((int) $rule->id);
        if ($links || $rule->type_id === 'mandate') {
            $out['@type'] = ['rico:Rule', 'rico:Mandate'];
        }
        foreach ($links as $l) {
            if ($l->entity_type === 'actor') {
                $out['rico:authorizes'][] = ['@id' => $this->baseUri.'/actor/'.($l->slug ?: $l->entity_id), 'rico:name' => $l->name];
            } else {
                $out['rico:regulatesOrRegulated'][] = ['@id' => $this->baseUri.'/function/'.$l->entity_id, 'rico:name' => $l->name];
            }
        }

        return $out;
    }

    /** Mandates linked to an actor or a function, with citation and the link's dates. */
    public function linkedMandates(string $entityType, int $entityId): array
    {
        $out = [];
        foreach ((new MandateService())->linksFor($entityType, $entityId) as $l) {
            $m = ['@id' => $this->baseUri.'/rule/'.$l->rule_id, '@type' => self::RICO_NS.'Mandate', 'rico:name' => $l->title];
            if (! empty($l->citation)) {
                $m['rico:identifier'] = $l->citation;
            }
            $range = $this->dates($l->start_date, $l->end_date);
            if ($range) {
                $m['openricx:hasDateRangeSet'] = ['@type' => 'openricx:DateRange'] + $range;
            }
            $out[] = $m;
        }

        return $out;
    }

    /** Functions an agent performs, from both stores. */
    public function functionsForAgent(int $actorId): array
    {
        return array_map(fn ($f) => [
            '@id' => $this->baseUri.'/function/'.$f->id,
            '@type' => 'openricx:Function',
            'rico:name' => $f->name,
        ], (new FunctionHubService())->functionsForAgent($actorId));
    }

    /** Agents that perform a function, from both stores, typed by entity type. */
    public function agentsForFunction(int $functionId): array
    {
        $out = [];
        foreach ((new FunctionHubService())->agents($functionId) as $a) {
            $type = (int) DB::table('actor')->where('id', $a->id)->value('entity_type_id');
            $out[] = [
                '@id' => $this->baseUri.'/actor/'.($a->slug ?: $a->id),
                '@type' => self::RICO_NS.(RicSerializationService::ACTOR_TYPE_TO_RIC[$type] ?? 'Agent'),
                'rico:name' => $a->name,
            ];
        }

        return $out;
    }
}
