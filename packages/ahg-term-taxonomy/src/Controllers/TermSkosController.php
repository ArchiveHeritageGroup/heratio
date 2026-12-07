<?php

/**
 * TermSkosController - SKOS export (RDF/XML, Turtle, N-Triples, JSON-LD) and SKOS import for taxonomies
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

namespace AhgTermTaxonomy\Controllers;

use AhgTermTaxonomy\Services\CrossMatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use AhgCore\Support\I18nFallback;

/**
 * SKOS export (RDF/XML, Turtle, N-Triples, JSON-LD) and SKOS import for taxonomies
 *
 * Split out of TermController (shared code in TermControllerBase).
 */
class TermSkosController extends TermControllerBase
{
    /**
     * Export taxonomy terms as SKOS in one of four serialisations.
     *
     * Format dispatch happens here: the data walk is shared, only the
     * serialisation layer differs. Supported formats:
     *   - rdfxml    (.rdf,     application/rdf+xml)        - original endpoint
     *   - turtle    (.ttl,     text/turtle)                - #661 Phase 2
     *   - ntriples  (.nt,      application/n-triples)      - #661 Phase 2
     *   - jsonld    (.jsonld,  application/ld+json)        - #661 Phase 2
     *
     * Format is selected via the `format` route default OR ?format=… query
     * param. Defaults to rdfxml so the legacy `/term/export/skos` URL keeps
     * working byte-for-byte.
     *
     * Migrated from AtoM sfSkosPlugin export action.
     */
    /**
     * Run a whereIn lookup in id chunks and concatenate the results.
     *
     * MySQL caps a prepared statement at 65,535 placeholders. A whole-taxonomy
     * id list can exceed that on its own - atom.theahg.co.za's Places taxonomy
     * holds 196,322 terms - and the statement then fails outright with
     * "Prepared statement contains too many placeholders" rather than merely
     * running slowly, so the SKOS export was permanently broken for any large
     * vocabulary (#1424).
     *
     * @param  int[] $ids
     * @param  callable(int[]): \Illuminate\Support\Collection $query
     */
    private function inIdChunks(array $ids, callable $query): \Illuminate\Support\Collection
    {
        $out = collect();
        foreach (array_chunk($ids, CrossMatchService::ID_CHUNK) as $chunk) {
            $out = $out->concat($query($chunk));
        }

        return $out;
    }

    public function exportSkos(Request $request)
    {
        $taxonomyId = (int) $request->input('taxonomy');
        if (! $taxonomyId) {
            abort(400, 'taxonomy parameter is required');
        }

        $format = strtolower((string) ($request->route('format') ?? $request->input('format', 'rdfxml')));
        $allowed = ['rdfxml', 'turtle', 'ntriples', 'jsonld'];
        if (! in_array($format, $allowed, true)) {
            $format = 'rdfxml';
        }

        // #661 Phase 3: opt-in SKOS-XL emission alongside the plain literals.
        $skosXl = (bool) $request->input('skos_xl', false);

        // A request builds the whole scheme in memory: ANC's 196k places and
        // 362k subjects ran past the 300 s limit and failed every time
        // (ponytail: refused above $skosMax; the upgrade path is a queued
        // export written to a file).
        $count = DB::table('term')->where('taxonomy_id', $taxonomyId)->count();
        if ($count > self::$skosMax) {
            return response(__('This vocabulary has :n terms, too many to export from the browser (the limit is :max). Ask an administrator for a full export.',
                ['n' => number_format($count), 'max' => number_format(self::$skosMax)]), 413)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        $culture = app()->getLocale();
        $taxonomyName = $this->termService->getTaxonomyName($taxonomyId, $culture);

        $terms = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->leftJoin('slug', 'term.id', '=', 'slug.object_id')
            ->where('term.taxonomy_id', $taxonomyId)
            ->select('term.id', 'term.parent_id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug', 'term.code')
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();

        $baseUri = url('/term').'/';
        $schemeUri = url('/taxonomy/'.$taxonomyId);

        // -------- #661 Phase 1: SKOS label/note types completeness ---------
        // Pre-fetch the per-term additional labels + notes in 2 batched
        // queries so the per-term loop below stays O(N) - avoids N+1.
        $termIds = $terms->pluck('id')->all();
        $altLabelsByTerm = [];
        $hiddenLabelsByTerm = [];
        $scopeNotesByTerm = [];
        $historyNotesByTerm = [];

        if (! empty($termIds)) {
            // other_name → skos:altLabel. Match the same culture filter as
            // prefLabel above so we don't emit one altLabel per supported
            // locale when only the requested culture is wanted. Phase 2
            // can drop the filter when SKOS-XL labels per locale are added.
            $otherNames = $this->inIdChunks($termIds, fn (array $ids) => DB::table('other_name')
                ->tap(fn ($q) => I18nFallback::join($q, 'other_name_i18n', 'other_name.id', $culture, required: true))
                ->whereIn('other_name.object_id', $ids)
                ->select('other_name.object_id', I18nFallback::col('other_name_i18n', 'name', 'name'))
                ->get());
            foreach ($otherNames as $on) {
                $name = trim((string) $on->name);
                if ($name === '') {
                    continue;
                }
                $altLabelsByTerm[$on->object_id][] = ['lang' => $culture, 'name' => $name];
            }

            // note → skos:scopeNote. Filtered to the export culture to
            // avoid N-cultures × N-notes output explosion. Phase 2 can
            // distinguish scopeNote / historyNote / changeNote based on
            // note.type_id once that mapping is documented.
            $notes = $this->inIdChunks($termIds, fn (array $ids) => DB::table('note')
                ->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $culture, required: true))
                ->whereIn('note.object_id', $ids)
                ->select('note.object_id', I18nFallback::col('note_i18n', 'content', 'content'))
                ->get());
            foreach ($notes as $n) {
                $content = trim((string) $n->content);
                if ($content === '') {
                    continue;
                }
                $scopeNotesByTerm[$n->object_id][] = ['lang' => $culture, 'text' => $content];
            }
        }

        // #661 Phase 3: cross-vocabulary mapping links per term. Single batched
        // lookup avoids N+1 across the concept walk; collapses to empty list
        // if the table hasn't been installed yet on legacy DBs.
        $crossMatchesByTerm = [];
        if (! empty($termIds) && Schema::hasTable('ahg_term_cross_match')) {
            $crossMatchesByTerm = $this->crossMatchService->forTerms($termIds);
        }

        // Build a normalised concept list ONCE - used by all serialisers.
        $concepts = [];
        foreach ($terms as $t) {
            $uri = $baseUri.($t->slug ?: $t->id);
            $parentUri = null;
            if ($t->parent_id) {
                $parent = $terms->firstWhere('id', $t->parent_id);
                if ($parent) {
                    $parentUri = $baseUri.($parent->slug ?: $parent->id);
                }
            }
            // #661 Phase 3 - normalise the cross-match rows into a simple
            // shape for the serialisers (we don't ship internal db ids out).
            $crossMatches = [];
            foreach (($crossMatchesByTerm[$t->id] ?? []) as $cm) {
                $crossMatches[] = [
                    'match_type' => (string) $cm->match_type,
                    'target_uri' => (string) $cm->target_uri,
                    'target_label' => $cm->target_label !== null ? (string) $cm->target_label : null,
                    'target_vocab' => $cm->target_vocab !== null ? (string) $cm->target_vocab : null,
                ];
            }

            $concepts[] = [
                'id' => (int) $t->id,
                'uri' => $uri,
                'prefLabel' => (string) $t->name,
                'broader' => $parentUri,
                'topConcept' => ($parentUri === null),
                'notation' => $t->code ? (string) $t->code : null,
                'altLabels' => $altLabelsByTerm[$t->id] ?? [],
                'hiddenLabels' => $hiddenLabelsByTerm[$t->id] ?? [],
                'scopeNotes' => $scopeNotesByTerm[$t->id] ?? [],
                'historyNotes' => $historyNotesByTerm[$t->id] ?? [],
                'crossMatches' => $crossMatches,
            ];
        }

        $scheme = [
            'uri' => $schemeUri,
            'title' => $taxonomyName ?? 'Taxonomy',
            'culture' => $culture,
            'skos_xl' => $skosXl,
            'base_uri' => $baseUri,
        ];

        switch ($format) {
            case 'turtle':
                $body = $this->serialiseSkosTurtle($scheme, $concepts);
                $contentType = 'text/turtle; charset=utf-8';
                $ext = 'ttl';
                break;
            case 'ntriples':
                $body = $this->serialiseSkosNTriples($scheme, $concepts);
                $contentType = 'application/n-triples; charset=utf-8';
                $ext = 'nt';
                break;
            case 'jsonld':
                $body = $this->serialiseSkosJsonLd($scheme, $concepts);
                $contentType = 'application/ld+json; charset=utf-8';
                $ext = 'jsonld';
                break;
            case 'rdfxml':
            default:
                $body = $this->serialiseSkosRdfXml($scheme, $concepts);
                $contentType = 'application/rdf+xml; charset=utf-8';
                $ext = 'rdf';
                break;
        }

        $filename = 'skos-taxonomy-'.$taxonomyId.'.'.$ext;

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Serialise concept scheme + concepts as SKOS RDF/XML.
     * Byte-for-byte identical to the original exportSkos() output.
     */
    private function serialiseSkosRdfXml(array $scheme, array $concepts): string
    {
        $culture = $scheme['culture'];
        $schemeUri = $scheme['uri'];
        $skosXl = (bool) ($scheme['skos_xl'] ?? false);
        $baseUri = (string) ($scheme['base_uri'] ?? '');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"'."\n";
        $xml .= '         xmlns:skos="http://www.w3.org/2004/02/skos/core#"';
        if ($skosXl) {
            $xml .= "\n".'         xmlns:skosxl="http://www.w3.org/2008/05/skos-xl#"';
        }
        $xml .= "\n".'         xmlns:dct="http://purl.org/dc/terms/">'."\n\n";

        $xml .= '  <skos:ConceptScheme rdf:about="'.htmlspecialchars($schemeUri).'">'."\n";
        $xml .= '    <dct:title>'.htmlspecialchars($scheme['title']).'</dct:title>'."\n";
        $xml .= '  </skos:ConceptScheme>'."\n\n";

        foreach ($concepts as $c) {
            $xml .= '  <skos:Concept rdf:about="'.htmlspecialchars($c['uri']).'">'."\n";
            $xml .= '    <skos:prefLabel xml:lang="'.$culture.'">'.htmlspecialchars($c['prefLabel']).'</skos:prefLabel>'."\n";
            $xml .= '    <skos:inScheme rdf:resource="'.htmlspecialchars($schemeUri).'"/>'."\n";

            if ($c['broader']) {
                $xml .= '    <skos:broader rdf:resource="'.htmlspecialchars($c['broader']).'"/>'."\n";
            } else {
                $xml .= '    <skos:topConceptOf rdf:resource="'.htmlspecialchars($schemeUri).'"/>'."\n";
            }

            if ($c['notation']) {
                $xml .= '    <skos:notation>'.htmlspecialchars($c['notation']).'</skos:notation>'."\n";
            }

            // #661 Phase 1 additions - altLabel / hiddenLabel / scopeNote / historyNote
            foreach (($c['altLabels'] ?? []) as $alt) {
                $xml .= '    <skos:altLabel xml:lang="'.htmlspecialchars($alt['lang']).'">'.htmlspecialchars($alt['name']).'</skos:altLabel>'."\n";
            }
            foreach (($c['hiddenLabels'] ?? []) as $hid) {
                $xml .= '    <skos:hiddenLabel xml:lang="'.htmlspecialchars($hid['lang']).'">'.htmlspecialchars($hid['name']).'</skos:hiddenLabel>'."\n";
            }
            foreach (($c['scopeNotes'] ?? []) as $sn) {
                $xml .= '    <skos:scopeNote xml:lang="'.htmlspecialchars($sn['lang']).'">'.htmlspecialchars($sn['text']).'</skos:scopeNote>'."\n";
            }
            foreach (($c['historyNotes'] ?? []) as $hn) {
                $xml .= '    <skos:historyNote xml:lang="'.htmlspecialchars($hn['lang']).'">'.htmlspecialchars($hn['text']).'</skos:historyNote>'."\n";
            }

            // #661 Phase 3 - cross-vocab mapping links.
            foreach (($c['crossMatches'] ?? []) as $cm) {
                $pred = $this->mapPredicate($cm['match_type']);
                $xml .= '    <skos:'.$pred.' rdf:resource="'.htmlspecialchars($cm['target_uri']).'"/>'."\n";
            }

            // #661 Phase 3 - SKOS-XL label references on the concept itself.
            if ($skosXl) {
                $xlPreUri = $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']);
                $xml .= '    <skosxl:prefLabel rdf:resource="'.htmlspecialchars($xlPreUri).'"/>'."\n";
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']);
                    $xml .= '    <skosxl:altLabel rdf:resource="'.htmlspecialchars($xlUri).'"/>'."\n";
                }
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']);
                    $xml .= '    <skosxl:hiddenLabel rdf:resource="'.htmlspecialchars($xlUri).'"/>'."\n";
                }
            }

            $xml .= '  </skos:Concept>'."\n";

            // #661 Phase 3 - emit a full <skosxl:Label> resource for every
            // referenced label URI. The concept block above only points at
            // these by URI so we describe them once each here.
            if ($skosXl) {
                $xlPreUri = $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']);
                $xml .= $this->rdfXmlXlLabel($xlPreUri, $c['prefLabel'], $culture);
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']);
                    $xml .= $this->rdfXmlXlLabel($xlUri, $alt['name'], $alt['lang']);
                }
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']);
                    $xml .= $this->rdfXmlXlLabel($xlUri, $hid['name'], $hid['lang']);
                }
            }
        }

        $xml .= '</rdf:RDF>'."\n";

        return $xml;
    }

    /**
     * Emit a single <skosxl:Label> resource for RDF/XML.
     */
    private function rdfXmlXlLabel(string $uri, string $literal, string $lang): string
    {
        $now = date('c');
        $out = '  <skosxl:Label rdf:about="'.htmlspecialchars($uri).'">'."\n";
        $out .= '    <skosxl:literalForm xml:lang="'.htmlspecialchars($lang).'">'.htmlspecialchars($literal).'</skosxl:literalForm>'."\n";
        $out .= '    <dct:created>'.$now.'</dct:created>'."\n";
        $out .= '    <dct:creator>heratio</dct:creator>'."\n";
        $out .= '  </skosxl:Label>'."\n";

        return $out;
    }

    /**
     * Serialise concept scheme + concepts as Turtle (.ttl).
     * Spec: https://www.w3.org/TR/turtle/
     */
    private function serialiseSkosTurtle(array $scheme, array $concepts): string
    {
        $culture = $scheme['culture'];
        $schemeUri = $scheme['uri'];
        $skosXl = (bool) ($scheme['skos_xl'] ?? false);
        $baseUri = (string) ($scheme['base_uri'] ?? '');

        $ttl = "@prefix rdf:    <http://www.w3.org/1999/02/22-rdf-syntax-ns#> .\n";
        $ttl .= "@prefix skos:   <http://www.w3.org/2004/02/skos/core#> .\n";
        if ($skosXl) {
            $ttl .= "@prefix skosxl: <http://www.w3.org/2008/05/skos-xl#> .\n";
        }
        $ttl .= "@prefix dct:    <http://purl.org/dc/terms/> .\n";
        $ttl .= "@prefix xsd:    <http://www.w3.org/2001/XMLSchema#> .\n\n";

        $ttl .= '<'.$schemeUri.'> a skos:ConceptScheme ;'."\n";
        $ttl .= '    dct:title '.$this->ttlString($scheme['title']).' .'."\n\n";

        foreach ($concepts as $c) {
            $ttl .= '<'.$c['uri'].'> a skos:Concept ;'."\n";
            $ttl .= '    skos:prefLabel '.$this->ttlLangString($c['prefLabel'], $culture).' ;'."\n";
            $ttl .= '    skos:inScheme <'.$schemeUri.'> ;'."\n";
            if ($c['broader']) {
                $ttl .= '    skos:broader <'.$c['broader'].'> ;'."\n";
            } else {
                $ttl .= '    skos:topConceptOf <'.$schemeUri.'> ;'."\n";
            }
            if ($c['notation']) {
                $ttl .= '    skos:notation '.$this->ttlString($c['notation']).' ;'."\n";
            }
            // #661 Phase 1 additions
            foreach (($c['altLabels'] ?? []) as $alt) {
                $ttl .= '    skos:altLabel '.$this->ttlLangString($alt['name'], $alt['lang']).' ;'."\n";
            }
            foreach (($c['hiddenLabels'] ?? []) as $hid) {
                $ttl .= '    skos:hiddenLabel '.$this->ttlLangString($hid['name'], $hid['lang']).' ;'."\n";
            }
            foreach (($c['scopeNotes'] ?? []) as $sn) {
                $ttl .= '    skos:scopeNote '.$this->ttlLangString($sn['text'], $sn['lang']).' ;'."\n";
            }
            foreach (($c['historyNotes'] ?? []) as $hn) {
                $ttl .= '    skos:historyNote '.$this->ttlLangString($hn['text'], $hn['lang']).' ;'."\n";
            }
            // #661 Phase 3 - cross-vocab mapping links
            foreach (($c['crossMatches'] ?? []) as $cm) {
                $pred = $this->mapPredicate($cm['match_type']);
                $ttl .= '    skos:'.$pred.' <'.$cm['target_uri'].'> ;'."\n";
            }
            // #661 Phase 3 - SKOS-XL label references on the concept
            if ($skosXl) {
                $xlPreUri = $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']);
                $ttl .= '    skosxl:prefLabel <'.$xlPreUri.'> ;'."\n";
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']);
                    $ttl .= '    skosxl:altLabel <'.$xlUri.'> ;'."\n";
                }
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $xlUri = $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']);
                    $ttl .= '    skosxl:hiddenLabel <'.$xlUri.'> ;'."\n";
                }
            }
            // Replace trailing ' ;' with ' .'
            $ttl = preg_replace('/ ;\n$/', " .\n", $ttl);
            $ttl .= "\n";

            // #661 Phase 3 - skosxl:Label resources for every referenced URI.
            if ($skosXl) {
                $now = date('c');
                $writeLabel = function (string $uri, string $literal, string $lang) use (&$ttl, $now) {
                    $ttl .= '<'.$uri.'> a skosxl:Label ;'."\n";
                    $ttl .= '    skosxl:literalForm '.$this->ttlLangString($literal, $lang).' ;'."\n";
                    $ttl .= '    dct:created "'.$now.'"^^xsd:dateTime ;'."\n";
                    $ttl .= '    dct:creator '.$this->ttlString('heratio').' .'."\n\n";
                };
                $writeLabel(
                    $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']),
                    $c['prefLabel'],
                    $culture
                );
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $writeLabel(
                        $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']),
                        $alt['name'],
                        $alt['lang']
                    );
                }
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $writeLabel(
                        $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']),
                        $hid['name'],
                        $hid['lang']
                    );
                }
            }
        }

        return $ttl;
    }

    /**
     * Serialise concept scheme + concepts as N-Triples (.nt).
     * Spec: https://www.w3.org/TR/n-triples/
     * Every line: <s> <p> <o> .
     */
    private function serialiseSkosNTriples(array $scheme, array $concepts): string
    {
        $culture = $scheme['culture'];
        $schemeUri = $scheme['uri'];
        $skosXl = (bool) ($scheme['skos_xl'] ?? false);
        $baseUri = (string) ($scheme['base_uri'] ?? '');

        $rdfType = '<http://www.w3.org/1999/02/22-rdf-syntax-ns#type>';
        $skos = 'http://www.w3.org/2004/02/skos/core#';
        $skosxl = 'http://www.w3.org/2008/05/skos-xl#';
        $dct = 'http://purl.org/dc/terms/';

        $nt = '';
        $nt .= '<'.$schemeUri.'> '.$rdfType.' <'.$skos.'ConceptScheme> .'."\n";
        $nt .= '<'.$schemeUri.'> <'.$dct.'title> '.$this->ntString($scheme['title']).' .'."\n";

        foreach ($concepts as $c) {
            $nt .= '<'.$c['uri'].'> '.$rdfType.' <'.$skos.'Concept> .'."\n";
            $nt .= '<'.$c['uri'].'> <'.$skos.'prefLabel> '.$this->ntLangString($c['prefLabel'], $culture).' .'."\n";
            $nt .= '<'.$c['uri'].'> <'.$skos.'inScheme> <'.$schemeUri.'> .'."\n";
            if ($c['broader']) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'broader> <'.$c['broader'].'> .'."\n";
            } else {
                $nt .= '<'.$c['uri'].'> <'.$skos.'topConceptOf> <'.$schemeUri.'> .'."\n";
            }
            if ($c['notation']) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'notation> '.$this->ntString($c['notation']).' .'."\n";
            }
            // #661 Phase 1 additions
            foreach (($c['altLabels'] ?? []) as $alt) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'altLabel> '.$this->ntLangString($alt['name'], $alt['lang']).' .'."\n";
            }
            foreach (($c['hiddenLabels'] ?? []) as $hid) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'hiddenLabel> '.$this->ntLangString($hid['name'], $hid['lang']).' .'."\n";
            }
            foreach (($c['scopeNotes'] ?? []) as $sn) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'scopeNote> '.$this->ntLangString($sn['text'], $sn['lang']).' .'."\n";
            }
            foreach (($c['historyNotes'] ?? []) as $hn) {
                $nt .= '<'.$c['uri'].'> <'.$skos.'historyNote> '.$this->ntLangString($hn['text'], $hn['lang']).' .'."\n";
            }
            // #661 Phase 3 - cross-vocab mapping links
            foreach (($c['crossMatches'] ?? []) as $cm) {
                $pred = $this->mapPredicate($cm['match_type']);
                $nt .= '<'.$c['uri'].'> <'.$skos.$pred.'> <'.$cm['target_uri'].'> .'."\n";
            }
            // #661 Phase 3 - SKOS-XL references + label resources
            if ($skosXl) {
                $now = date('c');
                $emitXl = function (string $uri, string $literal, string $lang, string $predicate) use (&$nt, $now, $c, $skosxl, $dct, $rdfType) {
                    $nt .= '<'.$c['uri'].'> <'.$skosxl.$predicate.'> <'.$uri.'> .'."\n";
                    $nt .= '<'.$uri.'> '.$rdfType.' <'.$skosxl.'Label> .'."\n";
                    $nt .= '<'.$uri.'> <'.$skosxl.'literalForm> '.$this->ntLangString($literal, $lang).' .'."\n";
                    $nt .= '<'.$uri.'> <'.$dct.'created> "'.$now.'"^^<http://www.w3.org/2001/XMLSchema#dateTime> .'."\n";
                    $nt .= '<'.$uri.'> <'.$dct.'creator> '.$this->ntString('heratio').' .'."\n";
                };
                $emitXl(
                    $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']),
                    $c['prefLabel'],
                    $culture,
                    'prefLabel'
                );
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $emitXl(
                        $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']),
                        $alt['name'],
                        $alt['lang'],
                        'altLabel'
                    );
                }
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $emitXl(
                        $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']),
                        $hid['name'],
                        $hid['lang'],
                        'hiddenLabel'
                    );
                }
            }
        }

        return $nt;
    }

    /**
     * Serialise concept scheme + concepts as JSON-LD (.jsonld).
     * Spec: https://www.w3.org/TR/json-ld11/
     * Compact form with @context + @graph array of nodes.
     */
    private function serialiseSkosJsonLd(array $scheme, array $concepts): string
    {
        $culture = $scheme['culture'];
        $skosXl = (bool) ($scheme['skos_xl'] ?? false);
        $baseUri = (string) ($scheme['base_uri'] ?? '');

        $graph = [];
        $graph[] = [
            '@id' => $scheme['uri'],
            '@type' => 'skos:ConceptScheme',
            'dct:title' => $scheme['title'],
        ];

        $xlNodes = [];

        foreach ($concepts as $c) {
            $node = [
                '@id' => $c['uri'],
                '@type' => 'skos:Concept',
                'skos:prefLabel' => ['@value' => $c['prefLabel'], '@language' => $culture],
                'skos:inScheme' => ['@id' => $scheme['uri']],
            ];
            if ($c['broader']) {
                $node['skos:broader'] = ['@id' => $c['broader']];
            } else {
                $node['skos:topConceptOf'] = ['@id' => $scheme['uri']];
            }
            if ($c['notation']) {
                $node['skos:notation'] = $c['notation'];
            }
            // #661 Phase 1 additions - emit as arrays when >=1 entry
            $mapTo = function (array $entries, string $textKey): array {
                $out = [];
                foreach ($entries as $e) {
                    $out[] = ['@value' => $e[$textKey], '@language' => $e['lang']];
                }

                return $out;
            };
            if (! empty($c['altLabels'])) {
                $node['skos:altLabel'] = $mapTo($c['altLabels'], 'name');
            }
            if (! empty($c['hiddenLabels'])) {
                $node['skos:hiddenLabel'] = $mapTo($c['hiddenLabels'], 'name');
            }
            if (! empty($c['scopeNotes'])) {
                $node['skos:scopeNote'] = $mapTo($c['scopeNotes'], 'text');
            }
            if (! empty($c['historyNotes'])) {
                $node['skos:historyNote'] = $mapTo($c['historyNotes'], 'text');
            }
            // #661 Phase 3 - cross-vocab mapping links (grouped by predicate)
            $byPred = [];
            foreach (($c['crossMatches'] ?? []) as $cm) {
                $pred = $this->mapPredicate($cm['match_type']);
                $byPred[$pred][] = ['@id' => $cm['target_uri']];
            }
            foreach ($byPred as $pred => $ids) {
                $node['skos:'.$pred] = $ids;
            }
            // #661 Phase 3 - SKOS-XL emission alongside plain literals
            if ($skosXl) {
                $now = date('c');
                $registerXl = function (string $uri, string $literal, string $lang) use (&$xlNodes, $now) {
                    $xlNodes[] = [
                        '@id' => $uri,
                        '@type' => 'skosxl:Label',
                        'skosxl:literalForm' => ['@value' => $literal, '@language' => $lang],
                        'dct:created' => ['@value' => $now, '@type' => 'xsd:dateTime'],
                        'dct:creator' => 'heratio',
                    ];
                };
                $xlPreUri = $this->xlLabelUri($baseUri, $c, $culture, 'pref', $c['prefLabel']);
                $node['skosxl:prefLabel'] = ['@id' => $xlPreUri];
                $registerXl($xlPreUri, $c['prefLabel'], $culture);

                $xlAlts = [];
                foreach (($c['altLabels'] ?? []) as $alt) {
                    $u = $this->xlLabelUri($baseUri, $c, $alt['lang'], 'alt', $alt['name']);
                    $xlAlts[] = ['@id' => $u];
                    $registerXl($u, $alt['name'], $alt['lang']);
                }
                if (! empty($xlAlts)) {
                    $node['skosxl:altLabel'] = $xlAlts;
                }

                $xlHidden = [];
                foreach (($c['hiddenLabels'] ?? []) as $hid) {
                    $u = $this->xlLabelUri($baseUri, $c, $hid['lang'], 'hidden', $hid['name']);
                    $xlHidden[] = ['@id' => $u];
                    $registerXl($u, $hid['name'], $hid['lang']);
                }
                if (! empty($xlHidden)) {
                    $node['skosxl:hiddenLabel'] = $xlHidden;
                }
            }
            $graph[] = $node;
        }

        // Append the standalone skosxl:Label resources so they have full identity.
        foreach ($xlNodes as $xn) {
            $graph[] = $xn;
        }

        $context = [
            'skos' => 'http://www.w3.org/2004/02/skos/core#',
            'dct' => 'http://purl.org/dc/terms/',
            'rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
        ];
        if ($skosXl) {
            $context['skosxl'] = 'http://www.w3.org/2008/05/skos-xl#';
            $context['xsd'] = 'http://www.w3.org/2001/XMLSchema#';
        }

        $doc = [
            '@context' => $context,
            '@graph' => $graph,
        ];

        return json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }

    /**
     * Escape a string for a Turtle/N-Triples literal.
     * Per spec: \\, \", \n, \r, \t are escaped.
     */
    private function escapeRdfLiteral(string $s): string
    {
        return strtr($s, [
            '\\' => '\\\\',
            '"' => '\\"',
            "\n" => '\\n',
            "\r" => '\\r',
            "\t" => '\\t',
        ]);
    }

    private function ttlString(string $s): string
    {
        return '"'.$this->escapeRdfLiteral($s).'"';
    }

    private function ttlLangString(string $s, string $lang): string
    {
        return '"'.$this->escapeRdfLiteral($s).'"@'.$lang;
    }

    private function ntString(string $s): string
    {
        return '"'.$this->escapeRdfLiteral($s).'"';
    }

    private function ntLangString(string $s, string $lang): string
    {
        return '"'.$this->escapeRdfLiteral($s).'"@'.$lang;
    }

    /**
     * Normalise a cross-match type string to a bare SKOS predicate
     * (e.g. "exactMatch", "closeMatch"). Falls back to closeMatch for
     * anything outside the SKOS-defined set.
     */
    private function mapPredicate(string $matchType): string
    {
        $allowed = ['exactMatch', 'closeMatch', 'broadMatch', 'narrowMatch', 'relatedMatch'];
        if (in_array($matchType, $allowed, true)) {
            return $matchType;
        }

        return 'closeMatch';
    }

    /**
     * Build a stable URI for a skosxl:Label resource.
     * Shape: <base>/term/{id}/label/{lang}-{type}/{slug-of-literal}
     */
    private function xlLabelUri(string $baseUri, array $concept, string $lang, string $type, string $literal): string
    {
        $slug = Str::slug($literal, '-');
        if ($slug === '') {
            $slug = 'label';
        }
        $base = rtrim($baseUri, '/');

        return $base.'/'.$concept['id'].'/label/'.$lang.'-'.$type.'/'.$slug;
    }

    /**
     * Import SKOS RDF/XML into a taxonomy.
     */
    public function importSkos(Request $request)
    {
        $culture = app()->getLocale();

        if ($request->isMethod('post')) {
            $taxonomyId = (int) $request->input('taxonomy_id');
            if (! $taxonomyId) {
                return back()->with('error', __('Please select a taxonomy.'));
            }

            $xmlContent = null;

            if ($request->hasFile('skos_file')) {
                $xmlContent = file_get_contents($request->file('skos_file')->getPathname());
            } elseif ($request->filled('skos_url')) {
                $url = $request->input('skos_url');
                if (! filter_var($url, FILTER_VALIDATE_URL)) {
                    return back()->with('error', __('Invalid URL.'));
                }
                // SECURITY: block SSRF - reject non-http(s) schemes and private/reserved hosts.
                if (! \AhgCore\Support\UrlGuard::isAllowed($url)) {
                    return back()->with('error', __('URL not allowed.'));
                }
                // H-16: fetch through SsrfGuard - connection pinned to the IPs it
                // checked (no DNS rebinding) and every redirect hop re-checked.
                try {
                    $resp = app(\AhgCore\Services\SsrfGuard::class)->get($url, [], fn ($r) => $r->timeout(30)->withHeaders(['Accept' => 'application/rdf+xml,text/xml,*/*']));
                    $xmlContent = $resp->successful() ? $resp->body() : false;
                } catch (\Throwable $e) {
                    $xmlContent = false;
                }
                if ($xmlContent === false) {
                    return back()->with('error', __('Failed to fetch SKOS file from URL: :url', ['url' => $url]));
                }
            } else {
                return back()->with('error', __('Please upload a file or provide a URL.'));
            }

            // === false, not !$xml: a SimpleXMLElement whose children are all
            // namespaced (rdf:RDF > skos:Concept, i.e. every real SKOS file)
            // casts to false, so the old check refused every valid file.
            $xml = simplexml_load_string((string) $xmlContent);
            if ($xml === false) {
                return back()->with('error', __('Invalid XML content.'));
            }

            $xml->registerXPathNamespace('skos', 'http://www.w3.org/2004/02/skos/core#');
            $xml->registerXPathNamespace('rdf', 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');

            // Each concept: its URI, preferred label, alternative labels and
            // broader concept URIs. Terms are created through TermService so
            // they land in the term tree (nested set + closure) under their
            // skos:broader parent; before, an imported term had no parent and
            // no lft/rgt, so it sat outside the tree and broader/altLabel were
            // dropped.
            $rdf = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
            $pending = [];
            foreach ($xml->xpath('//skos:Concept') as $c) {
                $skos = $c->children('skos', true);
                $label = trim((string) $skos->prefLabel);
                if ($label === '') {
                    continue;
                }
                $uri = (string) ($c->attributes($rdf)['about'] ?? '');
                $pending[$uri !== '' ? $uri : '_:'.count($pending)] = [
                    'label' => $label,
                    'alt' => array_values(array_filter(array_map(fn ($a) => trim((string) $a), iterator_to_array($skos->altLabel, false)))),
                    'broader' => array_map(fn ($b) => (string) $b->attributes($rdf)['resource'], iterator_to_array($skos->broader, false)),
                ];
            }

            $termIds = [];
            $imported = 0;
            // Parents first: each pass creates the concepts whose broader is
            // absent, outside this file, or already created. A cycle stops the
            // loop and its members are placed at the top level.
            while ($pending) {
                $ready = array_filter($pending, fn ($p) => ! array_filter($p['broader'], fn ($b) => isset($pending[$b])));
                if (! $ready) {
                    $ready = $pending;
                    foreach ($ready as &$p) {
                        $p['broader'] = [];
                    }
                    unset($p);
                }
                foreach ($ready as $uri => $p) {
                    unset($pending[$uri]);
                    $existing = DB::table('term')
                        ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                        ->where('term.taxonomy_id', $taxonomyId)
                        ->where('term_i18n.culture', $culture)
                        ->where('term_i18n.name', $p['label'])
                        ->value('term.id');
                    if ($existing) {
                        $termIds[$uri] = (int) $existing;

                        continue;
                    }
                    $parent = null;
                    foreach ($p['broader'] as $b) {
                        $parent ??= $termIds[$b] ?? null;
                    }
                    $slug = $this->termService->create(['taxonomy_id' => $taxonomyId, 'name' => $p['label'], 'parent_id' => $parent], $culture);
                    $termId = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
                    $termIds[$uri] = $termId;
                    foreach ($p['alt'] as $alt) {
                        $otherNameId = DB::table('other_name')->insertGetId(['object_id' => $termId, 'type_id' => null, 'source_culture' => $culture]);
                        DB::table('other_name_i18n')->insert(['id' => $otherNameId, 'culture' => $culture, 'name' => $alt]);
                    }
                    $imported++;
                }
            }

            return redirect()->route('taxonomy.show', $taxonomyId)
                ->with('success', __('Imported :count terms from SKOS file.', ['count' => $imported]));
        }

        // GET - show upload form
        $taxonomyId = (int) $request->input('taxonomy');
        $taxonomies = $this->termService->getTaxonomies($culture);

        return view('ahg-term-taxonomy::import-skos', [
            'taxonomies' => $taxonomies,
            'preselectedTaxonomyId' => $taxonomyId,
        ]);
    }
}
