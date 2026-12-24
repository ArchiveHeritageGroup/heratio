<?php

/**
 * DublinCoreSidecar - read a `metadata.md` record (YAML front matter plus an
 * optional Markdown body, as FileSquid writes `<file-uuid>.metadata.md`) and
 * map its Dublin Core terms to archival description fields (heratio#1789).
 *
 * dcterms: and dc: terms with a description field are mapped; every other
 * term (creator, subject, language, Schema.org statements, other namespaces,
 * the file record's own keys) is kept as unmapped metadata, never dropped.
 * Both nested (`dcterms: {title: ...}`) and flat (`dcterms:title: ...`) keys
 * are read.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Import;

use Symfony\Component\Yaml\Yaml;

class DublinCoreSidecar
{
    /** Dublin Core term => description field. */
    public const MAP = [
        'title' => 'title',
        'alternative' => 'alternate_title',
        'description' => 'scope_and_content',
        'abstract' => 'scope_and_content',
        'tableOfContents' => 'arrangement',
        'identifier' => 'identifier',
        'extent' => 'extent_and_medium',
        'medium' => 'extent_and_medium',
        'rights' => 'access_conditions',
        'accessRights' => 'access_conditions',
        'license' => 'reproduction_conditions',
        'provenance' => 'archival_history',
        'source' => 'location_of_originals',
        'relation' => 'related_units_of_description',
        'isPartOf' => 'related_units_of_description',
        'hasPart' => 'related_units_of_description',
        'bibliographicCitation' => 'sources',
    ];

    /** Dublin Core date terms that become the record's creation date. */
    public const DATES = ['created', 'date', 'issued'];

    /**
     * @return array{fields: array<string,string>, dates: list<array<string,string>>, unmapped: array<string,mixed>, body: string}
     *
     * @throws \InvalidArgumentException when the front matter is not valid YAML
     */
    public function parse(string $text): array
    {
        [$front, $body] = $this->split($text);
        try {
            $data = $front === '' ? [] : Yaml::parse($front, Yaml::PARSE_DATETIME);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException(__('The metadata record is not valid YAML: :msg', ['msg' => $e->getMessage()]));
        }
        $data = is_array($data) ? $data : [];
        array_walk_recursive($data, function (&$v) {
            $v = $v instanceof \DateTimeInterface ? $v->format(\DateTimeInterface::ATOM) : $v;
        });
        $out = ['fields' => [], 'dates' => [], 'unmapped' => [], 'body' => trim($body)];
        foreach ($data as $key => $value) {
            $key = (string) $key;
            if (in_array($key, ['dcterms', 'dc'], true) && is_array($value)) {
                foreach ($value as $term => $v) {
                    $this->term($out, (string) $term, $v, $key);
                }
            } elseif (preg_match('/^(dcterms|dc):(.+)$/', $key, $m)) {
                $this->term($out, $m[2], $value, $m[1]);
            } else {
                $out['unmapped'][$key] = $value;
            }
        }

        return $out;
    }

    /** @return array{0: string, 1: string} front matter and body */
    private function split(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', str_replace("\r\n", "\n", $text));
        if (preg_match('/^---\n(.*?)\n(?:---|\.\.\.)\n?(.*)$/s', $text, $m)) {
            return [$m[1], $m[2]];
        }

        return ['', $text];
    }

    private function term(array &$out, string $term, mixed $value, string $ns): void
    {
        $text = $this->text($value);
        if (in_array($term, self::DATES, true) && $text !== '' && ! isset($out['dates'][0])) {
            $date = ['type' => 'creation', 'date_display' => preg_replace('/T00:00:00(\+00:00|Z)?$/', '', $text)];
            if (preg_match('/^(\d{4}(-\d{2}(-\d{2})?)?)/', $text, $m)) {
                $date['start_date'] = $m[1];
            }
            $out['dates'][] = $date;

            return;
        }
        $field = self::MAP[$term] ?? null;
        if ($field === null || $text === '') {
            $out['unmapped'][$ns.':'.$term] = $value;

            return;
        }
        $out['fields'][$field] = isset($out['fields'][$field]) ? $out['fields'][$field]."\n\n".$text : $text;
    }

    /** One text value from a scalar, a list, or a language map / {value: ...}. */
    private function text(mixed $value): string
    {
        if (is_array($value)) {
            if (array_key_exists('value', $value)) {
                return $this->text($value['value']);
            }

            return implode('; ', array_filter(array_map(fn ($v) => $this->text($v), $value), fn ($v) => $v !== ''));
        }
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
