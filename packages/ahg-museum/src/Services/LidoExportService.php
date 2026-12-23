<?php

/**
 * Heratio - LIDO export of a museum object (heratio#1829).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMuseum\Services;

use AhgCore\Constants\TermId;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

/**
 * Writes one museum object as a LIDO 1.1 record (lidoWrap with one lido), in
 * schema order, with the elements LIDO requires (record ID, object work type,
 * title, record wrap). It writes the same elements the LIDO import mapping
 * reads, so an exported object can be migrated into another Heratio.
 */
class LidoExportService
{
    public const NS = 'http://www.lido-schema.org';

    private \DOMDocument $doc;

    public function __construct(private ?string $culture = null)
    {
        $this->culture ??= (string) app()->getLocale();
    }

    public function export(int $objectId): string
    {
        $io = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->where('i.culture', $this->culture))
            ->where('io.id', $objectId)
            ->first(['io.id', 'io.identifier', 'io.repository_id', 'i.title', 'i.alternate_title', 'i.scope_and_content', 'i.extent_and_medium', 'i.reproduction_conditions']);
        if (! $io) {
            throw new \InvalidArgumentException("No object {$objectId}.");
        }
        $m = (array) (DB::table('museum_metadata')->where('object_id', $objectId)->first() ?? []);
        $v = fn (string $k) => trim((string) ($m[$k] ?? ''));
        $recordId = (string) ($io->identifier ?: $objectId);

        $this->doc = new \DOMDocument('1.0', 'UTF-8');
        $this->doc->formatOutput = true;
        $wrap = $this->doc->appendChild($this->doc->createElementNS(self::NS, 'lido:lidoWrap'));
        $wrap->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:schemaLocation', self::NS.' http://www.lido-schema.org/schema/v1.1/lido-v1.1.xsd');
        $lido = $this->el($wrap, 'lido');
        $this->el($lido, 'lidoRecID', $recordId, ['type' => 'local']);

        $desc = $this->el($lido, 'descriptiveMetadata', null, ['xml:lang' => $this->culture]);
        $class = $this->el($desc, 'objectClassificationWrap');
        $this->el($this->el($this->el($class, 'objectWorkTypeWrap'), 'objectWorkType'), 'term', $v('object_type') ?: ($v('work_type') ?: 'object'));
        if ($v('classification') !== '') {
            $this->el($this->el($this->el($class, 'classificationWrap'), 'classification'), 'term', $v('classification'));
        }

        $ident = $this->el($desc, 'objectIdentificationWrap');
        $titles = $this->el($ident, 'titleWrap');
        $this->el($this->el($titles, 'titleSet'), 'appellationValue', (string) ($io->title ?: $recordId));
        if (trim((string) $io->alternate_title) !== '') {
            $this->el($this->el($titles, 'titleSet', null, ['type' => 'alternate']), 'appellationValue', (string) $io->alternate_title);
        }
        if ($v('inscriptions') !== '' || $v('inscription') !== '') {
            $this->el($this->el($this->el($ident, 'inscriptionsWrap'), 'inscriptions'), 'inscriptionTranscription', $v('inscriptions') ?: $v('inscription'));
        }
        $repo = $this->el($this->el($ident, 'repositoryWrap'), 'repositorySet', null, ['type' => 'current']);
        $repoName = $v('current_location_repository') ?: (string) DB::table('actor_i18n')->where('id', $io->repository_id)->where('culture', $this->culture)->value('authorized_form_of_name');
        if ($repoName !== '') {
            $this->el($this->el($this->el($repo, 'repositoryName'), 'legalBodyName'), 'appellationValue', $repoName);
        }
        $this->el($repo, 'workID', $recordId, ['type' => 'inventory number']);
        if ($v('current_location') !== '') {
            $this->el($this->el($this->el($repo, 'repositoryLocation'), 'namePlaceSet'), 'appellationValue', $v('current_location'));
        }
        if ($v('edition_description') !== '' || $v('state_description') !== '') {
            $state = $this->el($ident, 'displayStateEditionWrap');
            $this->el($state, 'displayState', $v('state_description') ?: null);
            $this->el($state, 'displayEdition', $v('edition_description') ?: null);
        }
        if (trim((string) $io->scope_and_content) !== '') {
            $this->el($this->el($this->el($ident, 'objectDescriptionWrap'), 'objectDescriptionSet'), 'descriptiveNoteValue', (string) $io->scope_and_content);
        }
        if (($dims = $v('dimensions') ?: $v('measurements')) !== '') {
            $this->el($this->el($this->el($ident, 'objectMeasurementsWrap'), 'objectMeasurementsSet'), 'displayObjectMeasurements', $dims);
        }

        $this->production($desc, $objectId, $v);
        $this->subjects($desc, $objectId);

        $admin = $this->el($lido, 'administrativeMetadata', null, ['xml:lang' => $this->culture]);
        if ($v('rights_type') !== '' || $v('rights_holder') !== '' || $v('rights_remarks') !== '') {
            $rights = $this->el($this->el($admin, 'rightsWorkWrap'), 'rightsWorkSet');
            if ($v('rights_type') !== '') {
                $this->el($this->el($rights, 'rightsType'), 'term', $v('rights_type'));
            }
            if ($v('rights_holder') !== '') {
                $this->el($this->el($this->el($rights, 'rightsHolder'), 'legalBodyName'), 'appellationValue', $v('rights_holder'));
            }
            $this->el($rights, 'creditLine', $v('rights_remarks') ?: null);
        }
        $record = $this->el($admin, 'recordWrap');
        $this->el($record, 'recordID', $recordId, ['type' => 'local']);
        $this->el($this->el($record, 'recordType'), 'term', 'item');
        $this->el($this->el($this->el($record, 'recordSource'), 'legalBodyName'), 'appellationValue', $v('cataloging_institution') ?: ($repoName ?: (string) config('app.name')));
        $links = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $objectId)->where('p.name', 'sourceMediaUrl')->pluck('pi.value')->filter()->unique();
        if ($links->isNotEmpty()) {
            $resources = $this->el($admin, 'resourceWrap');
            foreach ($links as $url) {
                $this->el($this->el($this->el($resources, 'resourceSet'), 'resourceRepresentation'), 'linkResource', $url);
            }
        }

        return (string) $this->doc->saveXML();
    }

    /** The production event: creators (from creation events), date, place, culture, period, materials. */
    private function production(\DOMElement $desc, int $objectId, \Closure $v): void
    {
        $creators = DB::table('event as e')
            ->join('actor_i18n as a', fn ($j) => $j->on('a.id', '=', 'e.actor_id')->where('a.culture', $this->culture))
            ->where('e.object_id', $objectId)->where('e.type_id', TermId::EVENT_TYPE_CREATION)
            ->orderBy('e.id')->pluck('a.authorized_form_of_name')->filter()->unique();
        $date = $v('creation_date_display') ?: (string) DB::table('event as e')
            ->join('event_i18n as ei', fn ($j) => $j->on('ei.id', '=', 'e.id')->where('ei.culture', $this->culture))
            ->where('e.object_id', $objectId)->where('e.type_id', TermId::EVENT_TYPE_CREATION)->whereNotNull('ei.date')->value('ei.date');
        $has = $creators->isNotEmpty() || $date !== '' || $v('creation_place') !== '' || $v('materials') !== ''
            || $v('techniques') !== '' || $v('cultural_context') !== '' || $v('period') !== '';
        if (! $has) {
            return;
        }
        $event = $this->el($this->el($this->el($desc, 'eventWrap'), 'eventSet'), 'event');
        $this->el($this->el($event, 'eventType'), 'term', 'production');
        foreach ($creators as $name) {
            $role = $this->el($this->el($event, 'eventActor'), 'actorInRole');
            $this->el($this->el($this->el($role, 'actor'), 'nameActorSet'), 'appellationValue', $name);
            if ($v('creator_role') !== '') {
                $this->el($this->el($role, 'roleActor'), 'term', $v('creator_role'));
            }
        }
        if ($v('cultural_context') !== '') {
            $this->el($this->el($event, 'culture'), 'term', $v('cultural_context'));
        }
        if ($date !== '' || $v('creation_date_earliest') !== '' || $v('creation_date_latest') !== '') {
            $when = $this->el($event, 'eventDate');
            $this->el($when, 'displayDate', $date ?: null);
            if ($v('creation_date_earliest') !== '' || $v('creation_date_latest') !== '') {
                $range = $this->el($when, 'date');
                $this->el($range, 'earliestDate', $v('creation_date_earliest') ?: $v('creation_date_latest'));
                $this->el($range, 'latestDate', $v('creation_date_latest') ?: $v('creation_date_earliest'));
            }
        }
        if ($v('period') !== '') {
            $this->el($this->el($event, 'periodName'), 'term', $v('period'));
        }
        if ($v('creation_place') !== '') {
            $this->el($this->el($event, 'eventPlace'), 'displayPlace', $v('creation_place'));
        }
        if ($v('materials') !== '' || $v('techniques') !== '') {
            $mt = $this->el($event, 'eventMaterialsTech');
            $this->el($mt, 'displayMaterialsTech', $v('materials') ?: null);
            if ($v('techniques') !== '') {
                $this->el($this->el($this->el($mt, 'materialsTech'), 'termMaterialsTech', null, ['type' => 'technique']), 'term', $v('techniques'));
            }
        }
    }

    /** Subject terms, place terms and name access points, one subject set each. */
    private function subjects(\DOMElement $desc, int $objectId): void
    {
        $terms = fn (int $taxonomy) => DB::table('object_term_relation as r')
            ->join('term as t', 't.id', '=', 'r.term_id')
            ->join('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 't.id')->where('ti.culture', $this->culture))
            ->where('r.object_id', $objectId)->where('t.taxonomy_id', $taxonomy)->orderBy('r.id')->pluck('ti.name')->filter();
        $actors = DB::table('relation as r')
            ->join('actor_i18n as a', fn ($j) => $j->on('a.id', '=', 'r.object_id')->where('a.culture', $this->culture))
            ->where('r.subject_id', $objectId)->where('r.type_id', TermId::RELATION_NAME_ACCESS_POINT)->orderBy('r.id')->pluck('a.authorized_form_of_name')->filter();
        $concepts = $terms(InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS);
        $places = $terms(InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS);
        if ($concepts->isEmpty() && $places->isEmpty() && $actors->isEmpty()) {
            return;
        }
        // LIDO allows one subject per subjectSet.
        $wrap = $this->el($this->el($desc, 'objectRelationWrap'), 'subjectWrap');
        $subject = fn () => $this->el($this->el($wrap, 'subjectSet'), 'subject');
        foreach ($actors as $name) {
            $this->el($this->el($this->el($this->el($subject(), 'subjectActor'), 'actor'), 'nameActorSet'), 'appellationValue', $name);
        }
        foreach ($places as $name) {
            $this->el($this->el($this->el($this->el($subject(), 'subjectPlace'), 'place'), 'namePlaceSet'), 'appellationValue', $name);
        }
        foreach ($concepts as $name) {
            $this->el($this->el($subject(), 'subjectConcept'), 'term', $name);
        }
    }

    /** Appends lido:$name (with text and attributes). A null text with no children is not written. */
    private function el(\DOMNode $parent, string $name, ?string $text = null, array $attributes = []): \DOMElement
    {
        $node = $this->doc->createElementNS(self::NS, 'lido:'.$name);
        if ($text !== null) {
            $node->appendChild($this->doc->createTextNode($text));
        }
        foreach ($attributes as $key => $value) {
            $key === 'xml:lang'
                ? $node->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $value)
                : $node->setAttributeNS(self::NS, 'lido:'.$key, $value);
        }
        if ($text === null && func_num_args() >= 3 && $attributes === []) {
            return $node; // optional text was empty: not attached
        }

        return $parent->appendChild($node);
    }
}
