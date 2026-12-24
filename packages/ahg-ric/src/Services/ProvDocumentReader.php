<?php

/**
 * ProvDocumentReader - Heratio
 *
 * Reads a supplied PROV-O document (heratio#1790) into EasyRdf's RDF/PHP
 * shape: Turtle through EasyRdf, inline JSON-LD through a small reader of its
 * own. Remote @context URLs are never fetched. Split out of
 * SuppliedProvenanceService to keep each file reviewable (audit H-26).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

class ProvDocumentReader
{
    private const RDF_TYPE = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';

    /** @return array<string, array<string, list<array<string,string>>>> */
    public function turtle(string $body): array
    {
        $graph = new \EasyRdf\Graph();
        try {
            $graph->parse($body, 'turtle', 'urn:heratio:supplied-provenance:');
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException(__('The Turtle document could not be read: :error', ['error' => $e->getMessage()]));
        }

        return $graph->toRdfPhp();
    }

    /**
     * Inline JSON-LD (a @context object, @graph or a single node, nested
     * nodes, @value, @type, @list) read into the same shape EasyRdf gives for
     * Turtle. Remote @context URLs are not fetched.
     *
     * @return array<string, array<string, list<array<string,string>>>>
     */
    public function jsonLd(string $body, array &$warnings): array
    {
        try {
            $doc = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException(__('The JSON-LD document is not valid JSON: :error', ['error' => $e->getMessage()]));
        }
        if (! is_array($doc)) {
            throw new \InvalidArgumentException(__('The JSON-LD document must be a JSON object or array.'));
        }
        $out = [];
        $blank = 0;
        $dropped = [];
        $nodes = array_is_list($doc) ? $doc : [$doc];
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $ctx = $this->context($node['@context'] ?? [], []);
            $list = isset($node['@graph']) && is_array($node['@graph']) ? $node['@graph'] : [$node];
            foreach ($list as $n) {
                if (is_array($n)) {
                    $this->node($n, $ctx, $out, $blank, $dropped);
                }
            }
        }
        foreach (array_keys($dropped) as $term) {
            $warnings[] = __('":term" is not defined in the @context, so it was left out.', ['term' => $term]);
        }

        return $out;
    }

    private function context(mixed $c, array $ctx): array
    {
        foreach (is_array($c) && array_is_list($c) ? $c : [$c] as $part) {
            if (is_string($part)) {
                throw new \InvalidArgumentException(__('The JSON-LD document refers to a remote @context (:url). Put the @context in the document itself.', ['url' => $part]));
            }
            if (! is_array($part)) {
                continue;
            }
            foreach ($part as $k => $v) {
                $ctx[$k] = $v;
            }
        }

        return $ctx;
    }

    /** Expand a term or compact IRI; null when it cannot be made absolute. */
    private function expand(string $term, array $ctx, bool $vocab = true): ?string
    {
        if (str_starts_with($term, '_:')) {
            return $term;
        }
        if ($vocab && isset($ctx[$term])) {
            $def = $ctx[$term];
            $id = is_array($def) ? ($def['@id'] ?? null) : $def;

            return is_string($id) && $id !== $term ? $this->expand($id, $ctx) : null;
        }
        if (preg_match('~^([A-Za-z][\w.-]*):(.*)$~', $term, $m)) {
            $base = $ctx[$m[1]] ?? null;
            $base = is_array($base) ? ($base['@id'] ?? null) : $base;
            if (is_string($base) && ! str_starts_with($m[2], '//')) {
                return $base.$m[2];
            }

            return $term; // already absolute (http:, urn:, ...)
        }
        if ($vocab && isset($ctx['@vocab']) && is_string($ctx['@vocab'])) {
            return $ctx['@vocab'].$term;
        }
        if (! $vocab && isset($ctx['@base']) && is_string($ctx['@base'])) {
            return $ctx['@base'].$term;
        }

        return null;
    }

    /** Add a node's statements; returns its subject. */
    private function node(array $n, array $ctx, array &$out, int &$blank, array &$dropped): string
    {
        if (isset($n['@context'])) {
            $ctx = $this->context($n['@context'], $ctx);
        }
        $s = isset($n['@id']) && is_string($n['@id']) ? ($this->expand($n['@id'], $ctx, false) ?? $n['@id']) : '_:jb'.(++$blank);
        foreach ($n as $key => $val) {
            if (in_array($key, ['@id', '@context', '@graph'], true)) {
                continue;
            }
            if ($key === '@type') {
                foreach ((array) $val as $t) {
                    if (is_string($t) && ($iri = $this->expand($t, $ctx))) {
                        $out[$s][self::RDF_TYPE][] = ['type' => 'uri', 'value' => $iri];
                    }
                }

                continue;
            }
            $p = is_string($key) ? $this->expand($key, $ctx) : null;
            if ($p === null) {
                $dropped[$key] = true;

                continue;
            }
            $def = $ctx[$key] ?? null;
            $coerce = is_array($def) ? ($def['@type'] ?? null) : null;
            $values = is_array($val) && array_is_list($val) ? $val : [$val];
            foreach ($values as $v) {
                foreach (is_array($v) && isset($v['@list']) ? (array) $v['@list'] : [$v] as $item) {
                    $o = $this->value($item, $coerce, $ctx, $out, $blank, $dropped);
                    if ($o !== null) {
                        $out[$s][$p][] = $o;
                    }
                }
            }
        }
        $out[$s] ??= [];

        return $s;
    }

    private function value(mixed $v, mixed $coerce, array $ctx, array &$out, int &$blank, array &$dropped): ?array
    {
        if ($v === null) {
            return null;
        }
        if (is_array($v)) {
            if (array_key_exists('@value', $v)) {
                $o = ['type' => 'literal', 'value' => is_bool($v['@value']) ? ($v['@value'] ? 'true' : 'false') : (string) $v['@value']];
                if (isset($v['@language'])) {
                    $o['lang'] = (string) $v['@language'];
                }
                if (isset($v['@type']) && is_string($v['@type'])) {
                    $o['datatype'] = $this->expand($v['@type'], $ctx) ?? $v['@type'];
                }

                return $o;
            }
            $s = $this->node($v, $ctx, $out, $blank, $dropped);

            return ['type' => str_starts_with($s, '_:') ? 'bnode' : 'uri', 'value' => $s];
        }
        if (is_string($v) && in_array($coerce, ['@id', '@vocab'], true)) {
            $iri = $this->expand($v, $ctx, $coerce === '@vocab') ?? $v;

            return ['type' => str_starts_with($iri, '_:') ? 'bnode' : 'uri', 'value' => $iri];
        }
        $o = ['type' => 'literal', 'value' => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v];
        if (is_string($coerce) && $coerce[0] !== '@') {
            $o['datatype'] = $this->expand($coerce, $ctx) ?? $coerce;
        }

        return $o;
    }
}
