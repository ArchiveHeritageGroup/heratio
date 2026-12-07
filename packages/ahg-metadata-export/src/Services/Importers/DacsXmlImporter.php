<?php

/**
 * DacsXmlImporter - parse a DACS XML document and upsert the matching
 * row in `ahg_io_dacs`. Round-trips with DacsSerializer.
 *
 * Two-phase API mirroring MarcXmlImporter / RadXmlImporter.
 *
 * Matching strategy: prefers `<recordIdentifier>`, falls back to
 * `<referenceCode>`. When neither matches an existing information_object
 * the record is skipped (sidecar imports never create new IOs).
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

use AhgMetadataExport\Services\Exporters\DacsSerializer;
use AhgMetadataExport\Services\Importers\Concerns\ImportsSidecarXml;
use DOMElement;

class DacsXmlImporter
{
    use ImportsSidecarXml;

    public const NS = DacsSerializer::NAMESPACE_URI;

    private string $sidecarTable = 'ahg_io_dacs';

    private function process(string $xml, string $culture, bool $write): array
    {
        $results = [];
        foreach (array_map(fn ($n) => $this->parseRecord($n), $this->descriptionNodes($xml, 'dacsDescription')) as $rec) {
            $recordIdentifier = trim((string) ($rec['recordIdentifier'] ?? ''));
            $referenceCode = trim((string) ($rec['fields']['reference_code'] ?? ''));
            $result = [
                'record_identifier' => $recordIdentifier,
                'reference_code' => $referenceCode,
                'matched_io_id' => null,
                'will_update' => false,
                'will_create_sidecar' => false,
                'warnings' => [],
                'fields' => $rec['fields'],
            ];

            $ioId = null;
            if ($recordIdentifier !== '') {
                $ioId = $this->matchIo($recordIdentifier);
            }
            if (! $ioId && $referenceCode !== '') {
                $ioId = $this->matchIo($referenceCode);
            }

            if (! $ioId) {
                $result['warnings'][] = 'no information_object row matches recordIdentifier or referenceCode';
                $results[] = $result;
                continue;
            }

            $results[] = $this->applyToSidecar($result, $ioId, $rec['fields'], $write);
        }

        return $results;
    }

    private function parseRecord(DOMElement $node): array
    {
        $rec = ['recordIdentifier' => '', 'fields' => []];
        $rid = $this->childText($node, 'recordIdentifier');
        if ($rid !== null) {
            $rec['recordIdentifier'] = $rid;
        }
        foreach (DacsSerializer::FIELD_MAP as $element => $cols) {
            $value = $this->childText($node, $element);
            if ($value !== null && $value !== '') {
                $rec['fields'][$cols[0]] = $value;
            }
        }

        return $rec;
    }
}
