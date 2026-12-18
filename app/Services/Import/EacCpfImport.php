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

/**
 * EAC-CPF authority records for the import screens (heratio#1807), kept apart
 * from the CSV entity imports it shares helpers with.
 */
class EacCpfImport extends EntityImports
{
    /** An EAC-CPF authority record; matched on recordId, then name, when updating. */
    public function import(\SimpleXMLElement $xml, string $updateType): ?int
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
}
