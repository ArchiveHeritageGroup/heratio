<?php

/**
 * @author    Johan Pieterse <johan@theahg.co.za>
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

namespace AhgDataMigration\SourceMigration;

/**
 * heratio#1829: reads museum exports in open XML formats into flat records of
 * named fields, for the museum mappings of ahg:source-migrate.
 *
 * - dublin_core: every oai_dc:dc record (an OAI-PMH ListRecords response or a
 *   file of DC records); fields are dc:title, dc:creator and so on.
 * - lido: every lido:lido record (LIDO 1.0 and 1.1 share the namespace).
 *
 * Every LIDO leaf element with text that no field reads is counted, so the
 * data-loss register can name it. The file is streamed one record at a time
 * and never fetches anything over the network.
 */
class MuseumSourceReader
{
    public const NS_DC = 'http://purl.org/dc/elements/1.1/';

    public const NS_OAI_DC = 'http://www.openarchives.org/OAI/2.0/oai_dc/';

    public const NS_LIDO = 'http://www.lido-schema.org';

    /** Separates the values of a field that repeats in one record. */
    public const VALUE_SEPARATOR = "\x1F";

    private const DC_ELEMENTS = [
        'title', 'creator', 'subject', 'description', 'publisher', 'contributor', 'date', 'type',
        'format', 'identifier', 'source', 'language', 'relation', 'coverage', 'rights',
    ];

    /** Production and creation events carry the object's makers and dates. */
    private const PRODUCTION_TYPES = ['production', 'creation', 'manufacture', 'making'];

    private const EV = 'l:descriptiveMetadata/l:eventWrap/l:eventSet/l:event';

    /**
     * Field name => XPath from the lido:lido record. Fields starting
     * "production.", "acquisition." or "exhibition." read events of that kind.
     */
    private const LIDO_FIELDS = [
        'lidoRecID' => 'l:lidoRecID',
        'workID' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:repositoryWrap/l:repositorySet/l:workID',
        'repositoryName' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:repositoryWrap/l:repositorySet/l:repositoryName/l:legalBodyName/l:appellationValue',
        'repositoryLocation' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:repositoryWrap/l:repositorySet/l:repositoryLocation/l:namePlaceSet/l:appellationValue',
        'title' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:titleWrap/l:titleSet[1]/l:appellationValue',
        'alternateTitle' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:titleWrap/l:titleSet[position() > 1]/l:appellationValue',
        'objectWorkType' => 'l:descriptiveMetadata/l:objectClassificationWrap/l:objectWorkTypeWrap/l:objectWorkType/l:term',
        'classification' => 'l:descriptiveMetadata/l:objectClassificationWrap/l:classificationWrap/l:classification/l:term',
        'inscriptions' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:inscriptionsWrap/l:inscriptions/l:inscriptionTranscription',
        'description' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:objectDescriptionWrap/l:objectDescriptionSet/l:descriptiveNoteValue',
        'measurements' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:objectMeasurementsWrap/l:objectMeasurementsSet/l:displayObjectMeasurements',
        'displayEdition' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:displayStateEditionWrap/l:displayEdition',
        'displayState' => 'l:descriptiveMetadata/l:objectIdentificationWrap/l:displayStateEditionWrap/l:displayState',
        'production.actor' => self::EV.'/l:eventActor/l:actorInRole/l:actor/l:nameActorSet/l:appellationValue',
        'production.displayActor' => self::EV.'/l:eventActor/l:displayActorInRole',
        'production.role' => self::EV.'/l:eventActor/l:actorInRole/l:roleActor/l:term',
        'production.displayDate' => self::EV.'/l:eventDate/l:displayDate',
        'production.earliestDate' => self::EV.'/l:eventDate/l:date/l:earliestDate',
        'production.latestDate' => self::EV.'/l:eventDate/l:date/l:latestDate',
        'production.place' => self::EV.'/l:eventPlace/l:place/l:namePlaceSet/l:appellationValue',
        'production.displayPlace' => self::EV.'/l:eventPlace/l:displayPlace',
        'production.culture' => self::EV.'/l:culture/l:term',
        'production.period' => self::EV.'/l:periodName/l:term',
        'production.materialsTech' => self::EV.'/l:eventMaterialsTech/l:displayMaterialsTech',
        'production.material' => self::EV.'/l:eventMaterialsTech/l:materialsTech/l:termMaterialsTech[@l:type="material" or @l:type="Material"]/l:term',
        'production.technique' => self::EV.'/l:eventMaterialsTech/l:materialsTech/l:termMaterialsTech[@l:type="technique" or @l:type="Technique"]/l:term',
        'acquisition.displayDate' => self::EV.'/l:eventDate/l:displayDate',
        'acquisition.method' => self::EV.'/l:eventMethod/l:term',
        'acquisition.actor' => self::EV.'/l:eventActor/l:actorInRole/l:actor/l:nameActorSet/l:appellationValue',
        'exhibition.name' => self::EV.'/l:eventName/l:appellationValue',
        'exhibition.displayDate' => self::EV.'/l:eventDate/l:displayDate',
        'exhibition.displayPlace' => self::EV.'/l:eventPlace/l:displayPlace',
        'subject' => 'l:descriptiveMetadata/l:objectRelationWrap/l:subjectWrap/l:subjectSet/l:subject/l:subjectConcept/l:term',
        'subjectPlace' => 'l:descriptiveMetadata/l:objectRelationWrap/l:subjectWrap/l:subjectSet/l:subject/l:subjectPlace/l:place/l:namePlaceSet/l:appellationValue',
        'subjectActor' => 'l:descriptiveMetadata/l:objectRelationWrap/l:subjectWrap/l:subjectSet/l:subject/l:subjectActor/l:actor/l:nameActorSet/l:appellationValue',
        'rightsType' => 'l:administrativeMetadata/l:rightsWorkWrap/l:rightsWorkSet/l:rightsType/l:term',
        'rightsHolder' => 'l:administrativeMetadata/l:rightsWorkWrap/l:rightsWorkSet/l:rightsHolder/l:legalBodyName/l:appellationValue',
        'creditLine' => 'l:administrativeMetadata/l:rightsWorkWrap/l:rightsWorkSet/l:creditLine',
        'recordSource' => 'l:administrativeMetadata/l:recordWrap/l:recordSource/l:legalBodyName/l:appellationValue',
        'resourceLink' => 'l:administrativeMetadata/l:resourceWrap/l:resourceSet/l:resourceRepresentation/l:linkResource',
    ];

    /** Which format a file is in, from its namespaces; null when neither. */
    public static function detect(string $file): ?string
    {
        $head = (string) file_get_contents($file, false, null, 0, 8192);
        if (str_contains($head, self::NS_LIDO)) {
            return 'lido';
        }

        return str_contains($head, self::NS_DC) ? 'dublin_core' : null;
    }

    /**
     * @return array{fields:list<string>,records:list<array<string,string>>,unread:array<string,int>,event_types:array<string,int>}
     *   records hold each field's values joined by VALUE_SEPARATOR; unread counts
     *   LIDO elements no field reads (by path); event_types counts LIDO events of
     *   kinds the reader does not read.
     */
    public function read(string $file, string $format): array
    {
        if (! in_array($format, MappingFile::FORMATS, true)) {
            throw new \InvalidArgumentException("Unknown museum format: {$format}");
        }
        [$ns, $name] = $format === 'lido' ? [self::NS_LIDO, 'lido'] : [self::NS_OAI_DC, 'dc'];

        $reader = new \XMLReader;
        if (! $reader->open($file, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new \InvalidArgumentException('Source file cannot be read as XML.');
        }
        $records = [];
        $unread = [];
        $eventTypes = [];
        $fields = [];
        $previous = libxml_use_internal_errors(true);
        try {
            while ($reader->read()) {
                if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== $name || $reader->namespaceURI !== $ns) {
                    continue;
                }
                $node = $reader->expand(new \DOMDocument);
                if (! $node instanceof \DOMElement) {
                    throw new \InvalidArgumentException('A record in the file is not well-formed XML.');
                }
                $record = $format === 'lido' ? $this->lidoRecord($node, $unread, $eventTypes) : $this->dcRecord($node);
                $fields += array_fill_keys(array_keys($record), true);
                $records[] = $record;
            }
            if (libxml_get_errors() !== []) {
                $error = libxml_get_errors()[0];
                throw new \InvalidArgumentException('The file is not well-formed XML (line '.$error->line.'): '.trim($error->message));
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $reader->close();
        }
        ksort($unread);

        return ['fields' => array_keys($fields), 'records' => $records, 'unread' => $unread, 'event_types' => $eventTypes];
    }

    private function dcRecord(\DOMElement $dc): array
    {
        $record = [];
        foreach ($dc->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::NS_DC && in_array($child->localName, self::DC_ELEMENTS, true)) {
                $this->add($record, 'dc:'.$child->localName, $child->textContent);
            }
        }

        return $record;
    }

    private function lidoRecord(\DOMElement $lido, array &$unread, array &$eventTypes): array
    {
        $doc = new \DOMDocument;
        $root = $doc->appendChild($doc->importNode($lido, true));
        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('l', self::NS_LIDO);

        $record = [];
        $read = [];
        foreach (self::LIDO_FIELDS as $field => $path) {
            [$kind] = str_contains($field, '.') ? explode('.', $field, 2) : [null];
            if ($kind !== null) {
                continue;
            }
            foreach ($xp->query($path, $root) as $node) {
                $this->add($record, $field, $node->textContent);
                $read[$node->getNodePath()] = true;
            }
        }

        // Events: production-type events feed production.*, acquisition and
        // exhibition events their own fields; other kinds are counted.
        foreach ($xp->query(self::EV, $root) as $event) {
            $type = mb_strtolower(trim((string) $xp->evaluate('string(l:eventType/l:term)', $event)));
            $kind = match (true) {
                in_array($type, self::PRODUCTION_TYPES, true) => 'production',
                $type === 'acquisition' => 'acquisition',
                $type === 'exhibition' => 'exhibition',
                default => null,
            };
            foreach ($xp->query('l:eventType/l:term', $event) as $node) {
                $read[$node->getNodePath()] = true;
            }
            if ($kind === null) {
                $label = $type === '' ? '(no event type)' : $type;
                $eventTypes[$label] = ($eventTypes[$label] ?? 0) + 1;
                foreach ($xp->query('.//*', $event) as $node) {
                    $read[$node->getNodePath()] = true;
                }

                continue;
            }
            foreach (self::LIDO_FIELDS as $field => $path) {
                if (! str_starts_with($field, $kind.'.')) {
                    continue;
                }
                foreach ($xp->query(substr($path, strlen(self::EV) + 1), $event) as $node) {
                    $this->add($record, $field, $node->textContent);
                    $read[$node->getNodePath()] = true;
                }
            }
        }

        foreach ($xp->query('.//*[not(*)]', $root) as $leaf) {
            if (trim($leaf->textContent) === '' || isset($read[$leaf->getNodePath()])) {
                continue;
            }
            $path = preg_replace(['/\[\d+\]/', '/\b[a-zA-Z0-9]+:/'], '', $leaf->getNodePath());
            $path = preg_replace('#^/lido/#', '', $path);
            $unread[$path] = ($unread[$path] ?? 0) + 1;
        }

        return $record;
    }

    private function add(array &$record, string $field, string $value): void
    {
        $value = trim(preg_replace('/[ \t]+/u', ' ', str_replace(self::VALUE_SEPARATOR, ' ', $value)));
        if ($value === '') {
            return;
        }
        $values = isset($record[$field]) ? explode(self::VALUE_SEPARATOR, $record[$field]) : [];
        if (! in_array($value, $values, true)) {
            $values[] = $value;
        }
        $record[$field] = implode(self::VALUE_SEPARATOR, $values);
    }
}
