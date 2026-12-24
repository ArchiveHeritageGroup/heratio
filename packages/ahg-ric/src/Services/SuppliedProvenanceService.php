<?php

/**
 * SuppliedProvenanceService - Heratio
 *
 * PROV-O history that a depositor sends with their content (heratio#1790): a
 * file's versions, who made each one and with what software. The document is
 * parsed (Turtle or JSON-LD) and checked, kept unchanged as a provenance
 * supporting document, and its activities - or, for a plain version history,
 * its dated versions - become preservation (PREMIS) events marked as supplied
 * by the depositor. Those events go out again in the record's PROV-O export.
 *
 * Event rows are tied to their document by linking_object_type =
 * 'depositor_supplied' and event_outcome_detail = 'provenance_document:{id}',
 * so deleting the document removes them.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SuppliedProvenanceService
{
    public const DOCUMENT_TYPE = 'supplied_provenance';

    public const LINK_TYPE = 'depositor_supplied';

    /** Fallback event type when the activity names no known preservation event type. */
    public const FALLBACK_EVENT_TYPE = 'depositor_history';

    /** Largest document accepted, in bytes. */
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const PROV = 'http://www.w3.org/ns/prov#';

    private const RDF_TYPE = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';

    private const LABELS = [
        'http://www.w3.org/2000/01/rdf-schema#label',
        'http://www.w3.org/ns/prov#label',
        'http://purl.org/dc/terms/title',
        'http://purl.org/dc/elements/1.1/title',
        'http://xmlns.com/foaf/0.1/name',
        'http://schema.org/name',
        'https://schema.org/name',
    ];

    /** The format a file name or MIME type stands for: turtle, jsonld, or null. */
    public static function formatFor(?string $name, ?string $mime = null): ?string
    {
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        if (in_array($ext, ['ttl', 'turtle'], true) || $mime === 'text/turtle') {
            return 'turtle';
        }
        if (in_array($ext, ['jsonld', 'json'], true) || in_array($mime, ['application/ld+json', 'application/json'], true)) {
            return 'jsonld';
        }

        return null;
    }

    /**
     * Parse and check a document. Throws \InvalidArgumentException with a
     * message fit for the person who uploaded it when it is not usable PROV-O.
     *
     * @return array{events: list<array<string,mixed>>, warnings: list<string>, triples: int}
     */
    public function parse(string $body, string $format): array
    {
        if (trim($body) === '') {
            throw new \InvalidArgumentException(__('The provenance document is empty.'));
        }
        if (strlen($body) > self::MAX_BYTES) {
            throw new \InvalidArgumentException(__('The provenance document is larger than 2 MB.'));
        }
        $warnings = [];
        $graph = match ($format) {
            'turtle' => (new ProvDocumentReader())->turtle($body),
            'jsonld' => (new ProvDocumentReader())->jsonLd($body, $warnings),
            default => throw new \InvalidArgumentException(__('Provenance documents must be Turtle (.ttl) or JSON-LD (.jsonld).')),
        };

        $triples = 0;
        $usesProv = false;
        foreach ($graph as $props) {
            foreach ($props as $p => $objects) {
                $triples += count($objects);
                if (str_starts_with($p, self::PROV)) {
                    $usesProv = true;
                }
                foreach ($objects as $o) {
                    if ($p === self::RDF_TYPE && str_starts_with($o['value'], self::PROV)) {
                        $usesProv = true;
                    }
                }
            }
        }
        if (! $usesProv) {
            throw new \InvalidArgumentException(__('The document has no PROV-O statements (nothing in the http://www.w3.org/ns/prov# vocabulary).'));
        }

        $events = $this->events($graph, $warnings);
        if (! $events) {
            throw new \InvalidArgumentException(__('The document names no PROV-O activities and no dated versions, so there is no history to import.'));
        }

        return ['events' => $events, 'warnings' => $warnings, 'triples' => $triples];
    }

    /**
     * Check, keep and map a document for a record. Nothing is written when the
     * document does not pass.
     *
     * @return array{document_id: int, events: int, warnings: list<string>}
     */
    public function import(int $ioId, string $body, string $format, string $originalName, ?int $digitalObjectId = null, ?int $userId = null): array
    {
        $parsed = $this->parse($body, $format);
        $this->ensureDocumentType();

        // The same document for the same record is imported once (a bag with
        // several files for one record carries the history with each file).
        $hash = hash('sha256', $body);
        $existing = DB::table('provenance_document')->where('information_object_id', $ioId)
            ->where('document_type', self::DOCUMENT_TYPE)->where('description', 'like', '%SHA-256 '.$hash.'%')->value('id');
        if ($existing) {
            return ['document_id' => (int) $existing, 'events' => 0, 'warnings' => [__('This history was already imported for the record.')]];
        }

        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($originalName)) ?: 'provenance.'.($format === 'turtle' ? 'ttl' : 'jsonld');
        $path = 'provenance-docs/'.$ioId.'/'.uniqid('prov_').'_'.$safe;
        Storage::disk('local')->put($path, $body);

        try {
            return DB::transaction(function () use ($ioId, $body, $format, $originalName, $digitalObjectId, $userId, $parsed, $path) {
                $docId = (int) DB::table('provenance_document')->insertGetId([
                    'information_object_id' => $ioId,
                    'document_type' => self::DOCUMENT_TYPE,
                    'title' => __('Provenance history supplied by the depositor'),
                    'description' => __(':n events read from :name (:format, SHA-256 :hash).', [
                        'n' => count($parsed['events']), 'name' => basename($originalName),
                        'format' => $format === 'turtle' ? 'Turtle' : 'JSON-LD', 'hash' => hash('sha256', $body),
                    ]),
                    'filename' => basename($path),
                    'original_filename' => basename($originalName),
                    'file_path' => $path,
                    'mime_type' => $format === 'turtle' ? 'text/turtle' : 'application/ld+json',
                    'file_size' => strlen($body),
                    'is_public' => 0,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $doId = $digitalObjectId && DB::table('digital_object')->where('id', $digitalObjectId)->exists() ? $digitalObjectId : null;
                foreach ($parsed['events'] as $e) {
                    DB::table('preservation_event')->insert([
                        'information_object_id' => $ioId,
                        'digital_object_id' => $doId,
                        'event_type' => $e['type'],
                        'event_datetime' => $e['time'] ?? now(),
                        'event_detail' => $e['time'] ? $e['detail'] : trim($e['detail'].' '.__('(No time given in the supplied history; the import time is shown.)')),
                        'event_outcome' => 'unknown',
                        'event_outcome_detail' => 'provenance_document:'.$docId,
                        'linking_agent_type' => $e['agent_type'],
                        'linking_agent_value' => $e['agent'] !== null ? mb_substr($e['agent'], 0, 255) : null,
                        'linking_object_type' => self::LINK_TYPE,
                        'linking_object_value' => mb_substr($e['iri'], 0, 255),
                        'created_at' => now(),
                    ]);
                }

                return ['document_id' => $docId, 'events' => count($parsed['events']), 'warnings' => $parsed['warnings']];
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    /**
     * Supplied documents for a record, each with its events in time order.
     *
     * @return list<object>
     */
    public function forRecord(int $ioId): array
    {
        $docs = DB::table('provenance_document')->where('information_object_id', $ioId)
            ->where('document_type', self::DOCUMENT_TYPE)->orderBy('id')->get()->all();
        if (! $docs) {
            return [];
        }
        $events = DB::table('preservation_event')->where('information_object_id', $ioId)
            ->where('linking_object_type', self::LINK_TYPE)->orderBy('event_datetime')->orderBy('id')->get()
            ->groupBy('event_outcome_detail');
        foreach ($docs as $doc) {
            $doc->events = ($events['provenance_document:'.$doc->id] ?? collect())->all();
        }

        return $docs;
    }

    /** Remove the events that came from a supplied document (the document itself is the caller's). */
    public static function deleteEventsFor(int $documentId): void
    {
        DB::table('preservation_event')->where('linking_object_type', self::LINK_TYPE)
            ->where('event_outcome_detail', 'provenance_document:'.$documentId)->delete();
    }

    /** The document type is a Dropdown Manager value; an existing install gets it on first use. */
    private function ensureDocumentType(): void
    {
        if (DB::table('ahg_dropdown')->where('taxonomy', 'provenance_document_type')->where('code', self::DOCUMENT_TYPE)->exists()) {
            return;
        }
        DB::table('ahg_dropdown')->insert([
            'taxonomy' => 'provenance_document_type',
            'taxonomy_label' => 'Provenance Document Type',
            'code' => self::DOCUMENT_TYPE,
            'label' => 'Supplied provenance history (PROV-O)',
            'sort_order' => 210,
            'is_active' => 1,
            'created_at' => now(),
        ]);
    }

    // ---- Mapping -----------------------------------------------------------

    /**
     * Activities become events; when the document has none, dated entities
     * (versions with prov:generatedAtTime) do.
     *
     * @param  array<string, array<string, list<array<string,string>>>>  $g
     * @return list<array<string,mixed>>
     */
    private function events(array $g, array &$warnings): array
    {
        $activities = [];
        foreach ($g as $s => $props) {
            if ($this->hasType($props, self::PROV.'Activity')) {
                $activities[$s] = true;
            }
            foreach (['startedAtTime', 'endedAtTime', 'used', 'wasAssociatedWith', 'wasInformedBy'] as $p) {
                if (isset($props[self::PROV.$p])) {
                    $activities[$s] = true;
                }
            }
            foreach ($props[self::PROV.'wasGeneratedBy'] ?? [] as $o) {
                if ($o['type'] !== 'literal') {
                    $activities[$o['value']] = true;
                }
            }
        }

        $events = [];
        foreach (array_keys($activities) as $a) {
            $props = $g[$a] ?? [];
            $generated = [];
            foreach ($g as $s => $p) {
                foreach ($p[self::PROV.'wasGeneratedBy'] ?? [] as $o) {
                    if ($o['value'] === $a) {
                        $generated[] = $this->label($g, $s);
                    }
                }
            }
            foreach ($props[self::PROV.'generated'] ?? [] as $o) {
                $generated[] = $this->label($g, $o['value']);
            }
            $used = array_map(fn ($o) => $this->label($g, $o['value']), $props[self::PROV.'used'] ?? []);
            $detail = $this->label($g, $a, false) ?? __('Activity');
            if ($generated) {
                $detail .= '. '.__('Produced: :list', ['list' => implode(', ', array_unique($generated))]);
            }
            if ($used) {
                $detail .= '. '.__('Used: :list', ['list' => implode(', ', array_unique($used))]);
            }
            [$agent, $agentType] = $this->agent($g, $props[self::PROV.'wasAssociatedWith'] ?? []);
            $events[] = [
                'iri' => $a,
                'type' => $this->eventType($props),
                'time' => $this->time($props, ['startedAtTime', 'endedAtTime', 'atTime'], $a, $warnings),
                'detail' => $detail,
                'agent' => $agent,
                'agent_type' => $agentType,
            ];
        }
        if ($events) {
            return $this->sorted($events);
        }

        // A plain version history: one event per dated version.
        foreach ($g as $s => $props) {
            if (! isset($props[self::PROV.'generatedAtTime'])) {
                continue;
            }
            $detail = __('Version: :v', ['v' => $this->label($g, $s)]);
            foreach ($props[self::PROV.'wasRevisionOf'] ?? $props[self::PROV.'wasDerivedFrom'] ?? [] as $o) {
                $detail .= '. '.__('Revision of: :v', ['v' => $this->label($g, $o['value'])]);
            }
            [$agent, $agentType] = $this->agent($g, $props[self::PROV.'wasAttributedTo'] ?? []);
            $events[] = [
                'iri' => $s,
                'type' => 'creation',
                'time' => $this->time($props, ['generatedAtTime'], $s, $warnings),
                'detail' => $detail,
                'agent' => $agent,
                'agent_type' => $agentType,
            ];
        }

        return $this->sorted($events);
    }

    private function sorted(array $events): array
    {
        usort($events, fn ($x, $y) => [$x['time'] === null, $x['time']] <=> [$y['time'] === null, $y['time']]);

        return $events;
    }

    /** A preservation event type named by the activity's own type, matched against the Dropdown Manager. */
    private function eventType(array $props): string
    {
        $codes = DB::table('ahg_dropdown')->where('taxonomy', 'premis_event_type')->where('is_active', 1)->pluck('code')->all();
        $byKey = [];
        foreach ($codes as $c) {
            $byKey[strtolower(str_replace(['_', '-', ' '], '', $c))] = $c;
        }
        foreach ($props[self::RDF_TYPE] ?? [] as $t) {
            if (str_starts_with($t['value'], self::PROV)) {
                continue;
            }
            $local = strtolower(str_replace(['_', '-', ' '], '', preg_replace('~^.*[/#]~', '', $t['value'])));
            if (isset($byKey[$local])) {
                return $byKey[$local];
            }
        }

        return self::FALLBACK_EVENT_TYPE;
    }

    /** First usable time among the given PROV properties, as Y-m-d H:i:s, or null. */
    private function time(array $props, array $names, string $subject, array &$warnings): ?string
    {
        foreach ($names as $n) {
            foreach ($props[self::PROV.$n] ?? [] as $o) {
                try {
                    return (new \DateTimeImmutable($o['value']))->setTimezone(new \DateTimeZone(config('app.timezone', 'UTC')))->format('Y-m-d H:i:s');
                } catch (\Exception) {
                    $warnings[] = __('":value" on :subject is not a date and time; it was left out.', ['value' => $o['value'], 'subject' => $subject]);
                }
            }
        }

        return null;
    }

    /** @return array{0: ?string, 1: string} the agent's name and kind */
    private function agent(array $g, array $objects): array
    {
        if (! $objects) {
            return [null, 'system'];
        }
        $iri = $objects[0]['value'];
        $props = $g[$iri] ?? [];
        $kind = match (true) {
            $this->hasType($props, self::PROV.'SoftwareAgent') => 'software',
            $this->hasType($props, self::PROV.'Organization') => 'organization',
            $this->hasType($props, self::PROV.'Person') => 'person',
            default => 'agent',
        };
        $names = array_map(fn ($o) => $this->label($g, $o['value']), $objects);

        return [implode('; ', array_unique($names)), $kind];
    }

    private function hasType(array $props, string $type): bool
    {
        foreach ($props[self::RDF_TYPE] ?? [] as $t) {
            if ($t['value'] === $type) {
                return true;
            }
        }

        return false;
    }

    /** A node's label, else its IRI's last segment (or null when $fallback is false). */
    private function label(array $g, string $iri, bool $fallback = true): ?string
    {
        foreach (self::LABELS as $p) {
            foreach ($g[$iri][$p] ?? [] as $o) {
                if ($o['type'] === 'literal' && trim($o['value']) !== '') {
                    return trim($o['value']);
                }
            }
        }
        if (! $fallback) {
            return null;
        }

        return str_starts_with($iri, '_:') ? __('unnamed') : (preg_replace('~^.*[/#:]~', '', rtrim($iri, '/#')) ?: $iri);
    }
}
