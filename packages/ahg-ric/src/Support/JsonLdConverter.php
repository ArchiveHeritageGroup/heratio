<?php

/*
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Convert an OpenRiC JSON-LD graph (the shape returned by
 * RicSerializationService) into Turtle or RDF/XML. We avoid pulling in a
 * full RDF library (EasyRdf / hardf) and hand-roll a narrow converter
 * that handles the subset of JSON-LD the serializer actually produces:
 *
 *   - A top-level @graph array of typed nodes, OR
 *   - A single typed node
 *   - @context mapping prefixes to IRIs
 *   - @id as the subject URI
 *   - @type as rdf:type
 *   - rico:* / openric:* predicates with scalar or array values
 *   - Values that are strings, numbers, booleans, or {@id, @type?, @value?} objects
 *
 * Known limitations:
 *   - Language tags on literals are preserved only via @language objects.
 *   - Nested nodes without @id are blank nodes (not skolemized): labelled
 *     _:bN blocks in Turtle, node elements inside the property in RDF/XML.
 *     Good enough for single-document export, not for triple-store ingest
 *     with deduplication.
 *   - Turtle and RDF/XML carry the same triples, with the same literal
 *     datatypes (xsd:integer, xsd:decimal, xsd:boolean), as the JSON-LD.
 */

namespace AhgRic\Support;

class JsonLdConverter
{
    /** Convert a JSON-LD document to Turtle. */
    public static function toTurtle(array $doc): string
    {
        [$context, $nodes] = self::unpack($doc);

        $prefixes = [];
        foreach ($context as $k => $v) {
            // Skip malformed entries - a prefix must itself be a short name,
            // not a full IRI (some serializers put self-mapped IRIs here).
            if (!is_string($v)) continue;
            if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', (string) $k)) continue;
            $prefixes[$k] = $v;
        }
        // Always emit the standards we use.
        $prefixes += [
            'rdf'  => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'xsd'  => 'http://www.w3.org/2001/XMLSchema#',
            'rico' => 'https://www.ica.org/standards/RiC/ontology#',
            'openric' => 'https://openric.org/ns/v1#',
            'openricx' => 'https://openric.org/ns/ext/v1#',
        ];
        ksort($prefixes);

        $out = '';
        foreach ($prefixes as $p => $iri) {
            $out .= "@prefix {$p}: <{$iri}> .\n";
        }
        $out .= "\n";

        $bnCounter = 0;
        // Embedded nodes that carry an @id plus their own properties (e.g. a
        // creator agent inside a record) are queued and written as their own
        // subject blocks, so their type and name are not lost.
        $queue = $nodes;
        while ($queue) {
            $node = array_shift($queue);
            $out .= self::nodeToTurtle($node, $prefixes, $bnCounter, $queue) . "\n";
        }
        return $out;
    }

    /** Convert a JSON-LD document to RDF/XML. */
    public static function toRdfXml(array $doc): string
    {
        [$context, $nodes] = self::unpack($doc);

        $nsMap = [];
        foreach ($context as $k => $v) {
            if (!is_string($v)) continue;
            if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', (string) $k)) continue;
            $nsMap[$k] = $v;
        }
        $nsMap += [
            'rdf'  => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
            'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
            'rico' => 'https://www.ica.org/standards/RiC/ontology#',
            'openric' => 'https://openric.org/ns/v1#',
            'openricx' => 'https://openric.org/ns/ext/v1#',
        ];

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<rdf:RDF';
        foreach ($nsMap as $p => $iri) {
            $xml .= ' xmlns:' . $p . '="' . htmlspecialchars($iri, ENT_XML1) . '"';
        }
        $xml .= ">\n";

        // Embedded nodes that carry an @id and their own properties are written
        // as top-level descriptions after the node that points at them, as the
        // Turtle writer does, so all three export formats hold the same triples.
        $queue = $nodes;
        $written = [];
        while ($node = array_shift($queue)) {
            $key = isset($node['@id']) ? (string) $node['@id'] : null;
            if ($key !== null && isset($written[$key])) continue;
            if ($key !== null) $written[$key] = true;
            $xml .= self::nodeToRdfXml($node, $nsMap, $queue);
        }
        $xml .= '</rdf:RDF>' . "\n";
        return $xml;
    }

    // ---- shared --------------------------------------------------

    private static function unpack(array $doc): array
    {
        $context = $doc['@context'] ?? [];
        if (is_string($context)) $context = [];
        if (isset($doc['@graph']) && is_array($doc['@graph'])) {
            return [$context, $doc['@graph']];
        }
        // Single-node document - wrap in array.
        return [$context, [$doc]];
    }

    private static function nodeToTurtle(array $node, array $prefixes, int &$bnCounter, array &$queue = []): string
    {
        $subject = $node['@id'] ?? ('_:b' . (++$bnCounter));
        $subjectTerm = self::iriOrBlank($subject, $prefixes);
        $lines = self::predicateLines($node, $prefixes, $bnCounter, $queue);

        if (empty($lines)) return '';
        return $subjectTerm . "\n" . implode(" ;\n", $lines) . " .\n";
    }

    /** "a ..." and "predicate object" lines for one node (no subject). */
    private static function predicateLines(array $node, array $prefixes, int &$bnCounter, array &$queue): array
    {
        $lines = [];

        if (isset($node['@type'])) {
            $types = is_array($node['@type']) ? $node['@type'] : [$node['@type']];
            $lines[] = '    a ' . implode(', ', array_map(fn($t) => self::iriOrBlank($t, $prefixes), $types));
        }

        foreach ($node as $key => $value) {
            if (str_starts_with($key, '@')) continue;
            $predicate = self::iriOrBlank($key, $prefixes);
            foreach (is_array($value) && array_is_list($value) ? $value : [$value] as $v) {
                if ($v === null) continue;
                $lines[] = '    ' . $predicate . ' ' . self::valueToTurtle($v, $prefixes, $bnCounter, $queue);
            }
        }

        return $lines;
    }

    private static function valueToTurtle($v, array $prefixes, int &$bnCounter, array &$queue = []): string
    {
        if (is_array($v)) {
            if (isset($v['@id'])) {
                // A described embedded node: write its own triples too.
                if (count(array_diff(array_keys($v), ['@id', '@context'])) > 0) {
                    $queue[] = $v;
                }
                return self::iriOrBlank($v['@id'], $prefixes);
            }
            if (isset($v['@value'])) {
                $lit = '"' . self::escapeTurtleLit((string) $v['@value']) . '"';
                if (isset($v['@language'])) $lit .= '@' . preg_replace('/[^a-zA-Z0-9-]/', '', $v['@language']);
                if (isset($v['@type']))     $lit .= '^^' . self::iriOrBlank($v['@type'], $prefixes);
                return $lit;
            }
            // Nested node without @id (e.g. a rico:Extent): a labelled blank
            // node whose own type and properties are written as a separate
            // block (labelled _:bN rather than [ ... ] so the Heratio Turtle
            // importer, which has no [ ] support, still reads it).
            $bn = '_:b' . (++$bnCounter);
            $queue[] = ['@id' => $bn] + $v;
            return $bn;
        }
        if (is_bool($v))   return $v ? 'true' : 'false';
        // Only real PHP numbers become numeric literals; a numeric-looking
        // string (an identifier such as "2025") stays a string literal.
        if (is_int($v))    return (string) $v;
        if (is_float($v))  return is_finite($v) ? '"' . sprintf('%F', $v) . '"^^<http://www.w3.org/2001/XMLSchema#decimal>' : '"' . $v . '"';
        return '"' . self::escapeTurtleLit((string) $v) . '"';
    }

    private static function iriOrBlank(string $v, array $prefixes): string
    {
        if (str_starts_with($v, '_:')) return $v;
        // Is this already a prefixed name (ns:local)?
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9]*):[a-zA-Z][A-Za-z0-9._-]*$/', $v, $m) && isset($prefixes[$m[1]])) {
            return $v;
        }
        // Full IRI - try to compact against a known prefix.
        foreach ($prefixes as $p => $iri) {
            if (str_starts_with($v, $iri) && substr($v, strlen($iri)) !== '') {
                $local = substr($v, strlen($iri));
                if (preg_match('/^[a-zA-Z][A-Za-z0-9._-]*$/', $local)) {
                    return $p . ':' . $local;
                }
            }
        }
        return '<' . $v . '>';
    }

    private static function escapeTurtleLit(string $s): string
    {
        return str_replace(['\\', '"', "\n", "\r", "\t"], ['\\\\', '\"', '\n', '\r', '\t'], $s);
    }

    // ---- RDF/XML -----------------------------------------------------

    private static function nodeToRdfXml(array $node, array $nsMap, array &$queue = [], string $pad = '  '): string
    {
        $about = $node['@id'] ?? null;
        $typeTag = 'rdf:Description';
        if (isset($node['@type'])) {
            $t = is_array($node['@type']) ? $node['@type'][0] : $node['@type'];
            $compact = self::xmlCompactName($t, $nsMap);
            if ($compact) $typeTag = $compact;
        }
        $attrs = $about ? ' rdf:about="' . htmlspecialchars($about, ENT_XML1 | ENT_QUOTES) . '"' : '';
        $xml = "{$pad}<{$typeTag}{$attrs}>\n";
        $in = $pad . '  ';

        if (isset($node['@type']) && is_array($node['@type']) && count($node['@type']) > 1) {
            foreach (array_slice($node['@type'], 1) as $t) {
                $xml .= $in . '<rdf:type rdf:resource="' . htmlspecialchars(self::expand($t, $nsMap), ENT_XML1 | ENT_QUOTES) . "\"/>\n";
            }
        }

        foreach ($node as $k => $v) {
            if (str_starts_with($k, '@')) continue;
            $tag = self::xmlCompactName($k, $nsMap) ?: str_replace([':'], ['_'], $k);
            foreach (is_array($v) && array_is_list($v) ? $v : [$v] as $val) {
                if ($val === null) continue;
                if (is_array($val)) {
                    if (isset($val['@id'])) {
                        $xml .= "{$in}<{$tag} rdf:resource=\"" . htmlspecialchars($val['@id'], ENT_XML1 | ENT_QUOTES) . "\"/>\n";
                        if (count(array_diff(array_keys($val), ['@id', '@context'])) > 0) {
                            $queue[] = $val;
                        }
                    } elseif (isset($val['@value'])) {
                        $lang = isset($val['@language']) ? ' xml:lang="' . htmlspecialchars($val['@language'], ENT_XML1 | ENT_QUOTES) . '"' : '';
                        $dt   = isset($val['@type']) ? ' rdf:datatype="' . htmlspecialchars(self::expand($val['@type'], $nsMap), ENT_XML1 | ENT_QUOTES) . '"' : '';
                        $xml .= "{$in}<{$tag}{$lang}{$dt}>" . htmlspecialchars((string) $val['@value'], ENT_XML1) . "</{$tag}>\n";
                    } else {
                        // A nested node without @id (a rico:Extent, an instantiation):
                        // a blank node written inside its property element.
                        $xml .= "{$in}<{$tag}>\n" . self::nodeToRdfXml($val, $nsMap, $queue, $in . '  ') . "{$in}</{$tag}>\n";
                    }
                    continue;
                }
                // The same literal datatypes as the Turtle writer.
                $xsd = 'http://www.w3.org/2001/XMLSchema#';
                [$text, $dt] = match (true) {
                    is_bool($val) => [$val ? 'true' : 'false', $xsd.'boolean'],
                    is_int($val) => [(string) $val, $xsd.'integer'],
                    is_float($val) && is_finite($val) => [sprintf('%F', $val), $xsd.'decimal'],
                    default => [(string) $val, null],
                };
                $dtAttr = $dt ? ' rdf:datatype="' . $dt . '"' : '';
                $xml .= "{$in}<{$tag}{$dtAttr}>" . htmlspecialchars($text, ENT_XML1) . "</{$tag}>\n";
            }
        }
        $xml .= "{$pad}</{$typeTag}>\n";
        return $xml;
    }

    private static function xmlCompactName(string $v, array $nsMap): ?string
    {
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9]*):([a-zA-Z][A-Za-z0-9._-]*)$/', $v, $m)) {
            if (isset($nsMap[$m[1]])) return $m[1] . ':' . $m[2];
        }
        foreach ($nsMap as $p => $iri) {
            if (str_starts_with($v, $iri)) {
                $local = substr($v, strlen($iri));
                if (preg_match('/^[a-zA-Z][A-Za-z0-9._-]*$/', $local)) return $p . ':' . $local;
            }
        }
        return null;
    }

    private static function expand(string $v, array $nsMap): string
    {
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9]*):(.+)$/', $v, $m) && isset($nsMap[$m[1]])) {
            return $nsMap[$m[1]] . $m[2];
        }
        return $v;
    }
}
