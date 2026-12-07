<?php

/**
 * RadXmlImporter - parse a RAD XML document and upsert the matching
 * row in `ahg_io_rad`. Round-trips with RadSerializer.
 *
 * Two-phase API mirroring MarcXmlImporter:
 *   $importer = new RadXmlImporter();
 *   $preview  = $importer->preview($xml, $culture);   // dry-run
 *   $result   = $importer->commit($xml, $culture);    // writes
 *
 * Matching strategy: `<identifier>` is looked up against
 * `information_object.identifier`. When no IO matches, the record is
 * skipped (not silently created in `information_object` because RAD
 * imports normally target existing descriptions).
 *
 * Issue #662 Phase 3.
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
 */

namespace AhgMetadataExport\Services\Importers;

use AhgMetadataExport\Services\Exporters\RadSerializer;
use AhgMetadataExport\Services\Importers\Concerns\ImportsSidecarXml;
use DOMElement;

class RadXmlImporter
{
    use ImportsSidecarXml;

    public const NS = RadSerializer::NAMESPACE_URI;

    private string $sidecarTable = 'ahg_io_rad';

    private array $extraElements = [
        'dateOfDescriptions' => 'date_of_descriptions',
        'descriptionStatus' => 'status',
        'levelOfDetail' => 'level_of_detail',
    ];

    private function process(string $xml, string $culture, bool $write): array
    {
        $results = [];
        // A single <radDescription> root, or a wrapper (<radCollection>) with
        // several; documents without the namespace declaration are tolerated.
        foreach (array_map(fn ($n) => $this->parseRecord($n), $this->descriptionNodes($xml, 'radDescription')) as $rec) {
            $identifier = trim((string) ($rec['identifier'] ?? ''));
            $result = [
                'identifier' => $identifier,
                'matched_io_id' => null,
                'will_update' => false,
                'will_create_sidecar' => false,
                'warnings' => [],
                'fields' => $rec['fields'],
            ];

            if ($identifier === '') {
                $result['warnings'][] = 'identifier element missing or empty; record skipped';
                $results[] = $result;
                continue;
            }

            $ioId = $this->matchIo($identifier);
            if (! $ioId) {
                $result['warnings'][] = 'no information_object row matches identifier "'.$identifier.'"';
                $results[] = $result;
                continue;
            }

            $results[] = $this->applyToSidecar($result, $ioId, $rec['fields'], $write);
        }

        return $results;
    }

    private function parseRecord(DOMElement $node): array
    {
        $rec = ['identifier' => '', 'fields' => []];

        $identifier = $this->childText($node, 'identifier');
        if ($identifier !== null) {
            $rec['identifier'] = $identifier;
        }

        foreach (RadSerializer::FIELD_MAP as $element => $cols) {
            $value = $this->childText($node, $element);
            if ($value !== null && $value !== '') {
                $rec['fields'][$cols[0]] = $value;
            }
        }

        foreach ($this->extraElements as $element => $col) {
            $value = $this->childText($node, $element);
            if ($value !== null && $value !== '') {
                $rec['fields'][$col] = $value;
            }
        }

        return $rec;
    }
}
