<?php

/**
 * ExportPreview - Service for Heratio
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

namespace AhgMetadataExport\Services;

use AhgMetadataExport\Services\Exporters\CidocCrmSerializer;
use AhgMetadataExport\Services\Exporters\DacsSerializer;
use AhgMetadataExport\Services\Exporters\DublinCoreQualifiedSerializer;
use AhgMetadataExport\Services\Exporters\EacCpf2Serializer;
use AhgMetadataExport\Services\Exporters\EacFSerializer;
use AhgMetadataExport\Services\Exporters\Ead2002Serializer;
use AhgMetadataExport\Services\Exporters\EagSerializer;
use AhgMetadataExport\Services\Exporters\ModsSerializer;
use AhgMetadataExport\Services\Exporters\PremisSerializer;
use AhgMetadataExport\Services\Exporters\RadSerializer;
use Illuminate\Support\Facades\DB;

/**
 * Builds the single-record preview on the metadata export page: finds the
 * record by slug and runs the exporter for the chosen format. Read-only.
 */
class ExportPreview
{
    private const XML_HEAD = '<?xml version="1.0" encoding="UTF-8"?>'."\n";

    /** Format code => [what kind of record it describes, MIME type, file extension]. */
    public const FORMATS = [
        'dcterms' => ['record', 'application/xml', 'xml'],
        'mods' => ['record', 'application/xml', 'xml'],
        'rad' => ['record', 'application/xml', 'xml'],
        'dacs' => ['record', 'application/xml', 'xml'],
        'ead' => ['record', 'application/xml', 'xml'],
        'premis' => ['record', 'application/xml', 'xml'],
        'cidoc-crm' => ['record', 'text/turtle', 'ttl'],
        'eac2' => ['actor', 'application/xml', 'xml'],
        'eag' => ['repository', 'application/xml', 'xml'],
        'eac-f' => ['function', 'application/xml', 'xml'],
    ];

    public function supports(string $format): bool
    {
        return isset(self::FORMATS[$format]);
    }

    public function kind(string $format): ?string
    {
        return self::FORMATS[$format][0] ?? null;
    }

    public function mimeType(string $format): string
    {
        return self::FORMATS[$format][1] ?? 'text/plain';
    }

    public function extension(string $format): string
    {
        return self::FORMATS[$format][2] ?? 'txt';
    }

    /**
     * The record behind a slug, with the details the preview shows, or null
     * when the slug is unknown or names the wrong kind of record for the format.
     */
    public function resolve(string $format, string $slug, string $culture): ?object
    {
        $kind = $this->kind($format);
        $id = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        if (! $kind || $id < 1) {
            return null;
        }

        if ($kind === 'record') {
            $row = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->where('i.culture', $culture))
                ->leftJoin('term_i18n as lvl', fn ($j) => $j->on('lvl.id', '=', 'io.level_of_description_id')->where('lvl.culture', $culture))
                ->where('io.id', $id)
                ->select('io.id', 'io.identifier', 'i.title', 'lvl.name as level')
                ->first();
        } elseif ($kind === 'function') {
            $row = DB::table('function_object as f')
                ->leftJoin('function_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'f.id')->where('i.culture', $culture))
                ->where('f.id', $id)
                ->select('f.id', 'f.description_identifier as identifier', 'i.authorized_form_of_name as title')
                ->first();
        } else {
            $query = DB::table('actor as a')
                ->leftJoin('actor_i18n as i', fn ($j) => $j->on('i.id', '=', 'a.id')->where('i.culture', $culture))
                ->where('a.id', $id);
            if ($kind === 'repository') {
                $query->join('repository as r', 'r.id', '=', 'a.id')->select('a.id', 'r.identifier', 'i.authorized_form_of_name as title');
            } else {
                $query->select('a.id', 'a.description_identifier as identifier', 'i.authorized_form_of_name as title');
            }
            $row = $query->first();
        }

        if ($row) {
            $row->slug = $slug;
            $row->level = $row->level ?? null;
        }

        return $row;
    }

    /** The exported document for one record. */
    public function build(string $format, int $id, string $culture, bool $includeChildren = true): string
    {
        $out = (string) match ($format) {
            'dcterms' => (new DublinCoreQualifiedSerializer())->serializeRecord($id, $culture),
            'mods' => (new ModsSerializer())->serializeRecord($id, $culture),
            'rad' => (new RadSerializer())->serializeRecord($id, $culture),
            'dacs' => (new DacsSerializer())->serializeRecord($id, $culture),
            'ead' => (new Ead2002Serializer())->serializeRecord($id, $culture, $includeChildren),
            'premis' => (new PremisSerializer())->serializeRecord($id, $culture, false),
            'cidoc-crm' => (new CidocCrmSerializer())->serializeRecord($id, $culture),
            'eac2' => (new EacCpf2Serializer())->serializeActor($id, $culture),
            'eag' => (new EagSerializer())->serializeRepository($id, $culture),
            'eac-f' => (new EacFSerializer())->serializeFunction($id, $culture),
        };

        // Some exporters leave out the XML declaration; a downloaded file needs it.
        if ($this->mimeType($format) === 'application/xml' && ! str_starts_with(ltrim($out), '<?xml')) {
            $out = self::XML_HEAD.$out;
        }

        return $out;
    }
}
