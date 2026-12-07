<?php

/**
 * ImportsSidecarXml - the parse / match / upsert plumbing shared by the
 * sidecar XML importers (DacsXmlImporter, RadXmlImporter). Private audit H-25
 * found the two carrying the same code; each importer now keeps only its own
 * record shape and matching rules.
 *
 * The host class declares `public const NS` (its XML namespace) and
 * `private string $sidecarTable` (its ahg_io_* table).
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

namespace AhgMetadataExport\Services\Importers\Concerns;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait ImportsSidecarXml
{
    public function preview(string $xml, string $culture = 'en'): array
    {
        return $this->process($xml, $culture, false);
    }

    public function commit(string $xml, string $culture = 'en'): array
    {
        return $this->process($xml, $culture, true);
    }

    /**
     * The <$element> description nodes of a document: the root itself when it
     * is one, else every namespaced descendant, else (documents without the
     * namespace declaration) every plain descendant. [] for unparseable XML.
     *
     * @return array<int,DOMElement>
     */
    private function descriptionNodes(string $xml, string $element): array
    {
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $loaded || ! $doc->documentElement) {
            return [];
        }

        if ($doc->documentElement->localName === $element) {
            return [$doc->documentElement];
        }
        $candidates = iterator_to_array($doc->documentElement->getElementsByTagNameNS(self::NS, $element), false);
        if (empty($candidates)) {
            $candidates = iterator_to_array($doc->documentElement->getElementsByTagName($element), false);
        }

        return $candidates;
    }

    private function childText(DOMElement $parent, string $localName): ?string
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return trim((string) $child->textContent);
            }
        }

        return null;
    }

    /** information_object id by identifier, or by a "heratio-io-<id>" token. */
    private function matchIo(string $value): ?int
    {
        try {
            $id = DB::table('information_object')->where('identifier', $value)->value('id');
        } catch (\Throwable $e) {
            return null;
        }
        if ($id) {
            return (int) $id;
        }
        if (str_starts_with($value, 'heratio-io-')) {
            $tail = substr($value, strlen('heratio-io-'));
            if (ctype_digit($tail)) {
                return (int) $tail;
            }
        }

        return null;
    }

    /**
     * Fill in a matched record's result: whether the sidecar row exists, and
     * on commit the upsert outcome (a failure becomes a warning).
     */
    private function applyToSidecar(array $result, int $ioId, array $fields, bool $write): array
    {
        $result['matched_io_id'] = $ioId;

        try {
            $sidecarExists = Schema::hasTable($this->sidecarTable)
                ? DB::table($this->sidecarTable)->where('information_object_id', $ioId)->exists()
                : false;
        } catch (\Throwable $e) {
            $sidecarExists = false;
        }
        $result['will_update'] = $sidecarExists;
        $result['will_create_sidecar'] = ! $sidecarExists;

        if ($write) {
            try {
                $this->upsert($ioId, $fields);
                $result['upserted'] = true;
            } catch (\Throwable $e) {
                $result['warnings'][] = 'upsert failed: '.$e->getMessage();
            }
        }

        return $result;
    }

    private function upsert(int $ioId, array $fields): void
    {
        if (! Schema::hasTable($this->sidecarTable)) {
            throw new \RuntimeException($this->sidecarTable.' table is not installed');
        }
        $fields['information_object_id'] = $ioId;
        $fields['updated_at'] = now();

        $existing = DB::table($this->sidecarTable)->where('information_object_id', $ioId)->first();
        if ($existing) {
            DB::table($this->sidecarTable)
                ->where('information_object_id', $ioId)
                ->update($fields);
        } else {
            $fields['created_at'] = $fields['created_at'] ?? now();
            DB::table($this->sidecarTable)->insert($fields);
        }
    }
}
