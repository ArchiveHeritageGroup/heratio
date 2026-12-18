<?php

/**
 * XmlDescriptions - turns EAD 2002, MODS and Dublin Core records into
 * description rows (standard description CSV column names) for
 * DescriptionImporter (heratio#1807), so XML gets the same creators, dates,
 * repository, access points, notes and languages as a CSV row. The element
 * mapping follows the long-standing EAD, MODS and DC import mappings.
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

namespace App\Services\Import;

class XmlDescriptions
{
    private const DC = 'http://purl.org/dc/elements/1.1/';

    /** EAD text elements => description columns. */
    private const EAD_TEXT = [
        'scopecontent' => 'scopeAndContent', 'arrangement' => 'arrangement', 'custodhist' => 'archivalHistory', 'acqinfo' => 'acquisition',
        'appraisal' => 'appraisal', 'accruals' => 'accruals', 'accessrestrict' => 'accessConditions', 'userestrict' => 'reproductionConditions',
        'phystech' => 'physicalCharacteristics', 'otherfindaid' => 'findingAids', 'originalsloc' => 'locationOfOriginals',
        'altformavail' => 'locationOfCopies', 'relatedmaterial' => 'relatedUnitsOfDescription',
    ];

    /** Bibliographic language codes that differ from the terminology ones. */
    private const LANG_B = ['fre' => 'fr', 'ger' => 'de', 'dut' => 'nl', 'chi' => 'zh', 'cze' => 'cs', 'gre' => 'el', 'per' => 'fa', 'rum' => 'ro',
        'slo' => 'sk', 'wel' => 'cy', 'arm' => 'hy', 'baq' => 'eu', 'bur' => 'my', 'geo' => 'ka', 'ice' => 'is', 'mac' => 'mk', 'mao' => 'mi',
        'may' => 'ms', 'alb' => 'sq', 'tib' => 'bo'];

    /** One EAD <archdesc> or <c>/<c01>.. component (children are not included). */
    /** A web address is linked; anything else is taken as a file path on the server. */
    private static function digitalObject(string $ref): array
    {
        $ref = trim($ref);
        if ($ref === '') {
            return [];
        }

        return preg_match('#^(https?|ftp)://#i', $ref) ? ['digitalObjectURI' => $ref] : ['digitalObjectPath' => $ref];
    }

    /** href of the component's <dao> (or first <daoloc>), plain or xlink. */
    private static function daoHref(\SimpleXMLElement $node): string
    {
        foreach ([$node->did->dao, $node->dao, $node->did->daogrp->daoloc, $node->daogrp->daoloc] as $dao) {
            if ($dao === null || ! $dao->getName()) {
                continue;
            }
            $href = (string) ($dao['href'] ?? '') ?: (string) ($dao->attributes('http://www.w3.org/1999/xlink')->href ?? '');
            if ($href !== '') {
                return $href;
            }
        }

        return '';
    }

    public static function eadComponent(\SimpleXMLElement $node): array
    {
        $did = $node->did;
        $level = (string) ($node['level'] ?? '');
        $row = [
            'title' => self::text($did->unittitle),
            'identifier' => self::text($did->unitid),
            'levelOfDescription' => $level === 'otherlevel' ? (string) ($node['otherlevel'] ?? '') : $level,
            'extentAndMedium' => self::text($did->physdesc->extent) ?: self::text($did->physdesc),
            'repository' => self::text($did->repository->corpname) ?: self::text($did->repository->name) ?: self::text($did->repository),
        ] + self::digitalObject(self::daoHref($node));
        foreach (self::EAD_TEXT as $el => $col) {
            $row[$col] = self::paragraphs($node->{$el});
        }

        // Creators from <origination>, the dates from <unitdate> on the first.
        $creators = [];
        foreach ($did->origination as $o) {
            foreach ($o->children() as $name) {
                if (($n = self::text($name)) !== '') {
                    $creators[] = $n;
                }
            }
        }
        $dates = [];
        foreach ($did->unitdate as $d) {
            $normal = explode('/', (string) ($d['normal'] ?? ''), 2);
            $dates[] = [self::text($d), $normal[0] ?? '', $normal[1] ?? ''];
        }
        $events = [];
        foreach ($creators ?: [''] as $i => $name) {
            [$display, $start, $end] = $dates[$i] ?? ['', '', ''];
            $events[] = ['Creation', $name, $display, $start, $end, $i === 0 ? self::paragraphs($node->bioghist) : ''];
        }
        foreach (array_slice($dates, count($creators ?: [''])) as [$display, $start, $end]) {
            $events[] = ['Creation', '', $display, $start, $end, ''];
        }
        $row += self::eventColumns($events);

        $access = ['subject' => [], 'geogname' => [], 'genreform' => [], 'name' => []];
        foreach ($node->controlaccess as $ca) {
            foreach ($ca->children() as $el => $term) {
                $key = in_array($el, ['persname', 'corpname', 'famname', 'name'], true) ? 'name' : $el;
                if (isset($access[$key]) && ($t = self::text($term)) !== '') {
                    $access[$key][] = $t;
                }
            }
        }
        $row['subjectAccessPoints'] = implode('|', $access['subject']);
        $row['placeAccessPoints'] = implode('|', $access['geogname']);
        $row['genreAccessPoints'] = implode('|', $access['genreform']);
        $row['nameAccessPoints'] = implode('|', $access['name']);

        $langs = [];
        foreach ($did->langmaterial as $lm) {
            foreach ($lm->language as $l) {
                $langs[] = self::language((string) ($l['langcode'] ?? '') ?: self::text($l));
            }
        }
        $row['language'] = implode('|', array_filter($langs));
        $row['generalNote'] = implode('|', array_filter(array_merge(self::each($node->odd), self::each($node->note), self::each($did->note))));
        $row['publicationNote'] = implode('|', self::each($node->bibliography));
        $row['archivistNote'] = implode('|', self::each($node->processinfo));

        $boxes = [];
        foreach ($did->container as $c) {
            $boxes[] = [self::text($c), (string) ($c['type'] ?? '')];
        }
        if ($boxes) {
            $row['physicalObjectName'] = implode('|', array_column($boxes, 0));
            $row['physicalObjectType'] = implode('|', array_column($boxes, 1));
            $row['physicalObjectLocation'] = self::text($did->physloc);
        }

        return array_filter($row, fn ($v) => $v !== '');
    }

    /** The child components of an EAD component or <dsc>: <c> and <c01>..<c12>. */
    public static function eadChildren(\SimpleXMLElement $parent): array
    {
        $out = [];
        foreach ($parent->children() as $name => $c) {
            if (preg_match('/^c(0[1-9]|1[0-2])?$/', $name)) {
                $out[] = $c;
            }
        }

        return $out;
    }

    /** One MODS record. */
    public static function mods(\SimpleXMLElement $m): array
    {
        $creators = [];
        foreach ($m->name as $n) {
            $parts = array_filter(array_map(fn ($p) => trim((string) $p), iterator_to_array($n->namePart, false)));
            if ($parts) {
                $creators[] = implode(', ', $parts);
            }
        }
        $date = self::text($m->originInfo->dateCreated) ?: self::text($m->originInfo->dateIssued);
        $events = [];
        foreach ($creators ?: [''] as $i => $name) {
            $events[] = ['Creation', $name, $i === 0 ? $date : '', $i === 0 ? $date : '', $i === 0 ? $date : '', ''];
        }
        $topics = $places = [];
        foreach ($m->subject as $s) {
            foreach ($s->topic as $t) {
                $topics[] = self::text($t);
            }
            foreach ($s->geographic as $g) {
                $places[] = self::text($g);
            }
        }
        $langs = [];
        foreach ($m->language as $l) {
            foreach ($l->languageTerm as $t) {
                $langs[] = self::language(self::text($t));
            }
        }
        $locations = iterator_to_array($m->location->physicalLocation ?? [], false);

        return array_filter(self::digitalObject(self::text($m->location->url)) + [
            'title' => self::text($m->titleInfo->title),
            'identifier' => self::text($m->identifier),
            'scopeAndContent' => self::text($m->abstract),
            'extentAndMedium' => self::text($m->physicalDescription->extent),
            'accessConditions' => self::text($m->accessCondition),
            'repository' => isset($locations[1]) ? self::text($locations[1]) : '',
            'subjectAccessPoints' => implode('|', array_filter($topics)),
            'placeAccessPoints' => implode('|', array_filter($places)),
            'genreAccessPoints' => implode('|', array_filter(array_map(fn ($g) => trim((string) $g), iterator_to_array($m->genre, false)))),
            'language' => implode('|', array_filter($langs)),
            'generalNote' => implode('|', array_filter(array_map(fn ($n) => trim((string) $n), iterator_to_array($m->note, false)))),
        ] + self::eventColumns($events), fn ($v) => $v !== '');
    }

    /** The Dublin Core records in a document: the root itself, or each child that holds DC elements. */
    public static function dcRecords(\SimpleXMLElement $root): array
    {
        if (count($root->children(self::DC)) > 0) {
            return [$root];
        }
        $out = [];
        foreach ($root->xpath('//*[*[namespace-uri()="'.self::DC.'"]]') ?: [] as $r) {
            $out[] = $r;
        }

        return $out;
    }

    /** One Dublin Core record. */
    public static function dc(\SimpleXMLElement $r): array
    {
        $dc = $r->children(self::DC);
        $all = fn ($el) => array_values(array_filter(array_map(fn ($v) => trim((string) $v), iterator_to_array($dc->{$el}, false))));
        $date = $all('date')[0] ?? '';
        $events = [];
        foreach (['creator' => 'Creation', 'publisher' => 'Publication', 'contributor' => 'Contribution'] as $el => $type) {
            foreach ($all($el) as $name) {
                $first = ! $events;
                $events[] = [$type, $name, $first ? $date : '', $first ? $date : '', $first ? $date : '', ''];
            }
        }
        if (! $events && $date !== '') {
            $events[] = ['Creation', '', $date, $date, $date, ''];
        }

        return array_filter([
            'title' => $all('title')[0] ?? '',
            'identifier' => $all('identifier')[0] ?? '',
            'scopeAndContent' => implode("\n\n", $all('description')),
            'extentAndMedium' => implode("\n", $all('format')),
            'locationOfOriginals' => implode("\n", $all('source')),
            'accessConditions' => implode("\n", $all('rights')),
            'repository' => $all('relation')[0] ?? '',
            'subjectAccessPoints' => implode('|', $all('subject')),
            'placeAccessPoints' => implode('|', $all('coverage')),
            'dcType' => implode('|', $all('type')),
            'language' => implode('|', array_map([self::class, 'language'], $all('language'))),
        ] + self::eventColumns($events), fn ($v) => $v !== '');
    }

    /** A language code or name as the two-letter code where there is one. */
    public static function language(string $value): string
    {
        $v = strtolower(trim($value));
        if (isset(self::LANG_B[$v])) {
            return self::LANG_B[$v];
        }
        if (strlen($v) === 3 && class_exists(\Locale::class)) {
            $p = \Locale::getPrimaryLanguage($v);

            return $p !== '' ? $p : $v;
        }

        return $v;
    }

    /** [type, actor, display date, start, end, actor history] lists to the event columns. */
    private static function eventColumns(array $events): array
    {
        $events = array_values(array_filter($events, fn ($e) => $e[1] !== '' || $e[2] !== '' || $e[3] !== ''));
        if (! $events) {
            return [];
        }
        $col = fn ($i) => implode('|', array_map(fn ($e) => str_replace('|', '/', (string) $e[$i]), $events));

        return ['eventTypes' => $col(0), 'eventActors' => $col(1), 'eventDates' => $col(2), 'eventStartDates' => $col(3), 'eventEndDates' => $col(4), 'eventActorHistories' => $col(5)];
    }

    private static function text(?\SimpleXMLElement $el): string
    {
        $xml = $el === null ? '' : (string) $el->asXML();

        return trim(preg_replace('/\s+/', ' ', strip_tags($xml)));
    }

    /** The <p> paragraphs of an element, or its text. */
    private static function paragraphs(?\SimpleXMLElement $el): string
    {
        if ($el === null || $el->getName() === '') {
            return '';
        }
        $ps = [];
        foreach ($el->p as $p) {
            $ps[] = self::text($p);
        }

        return implode("\n\n", array_filter($ps)) ?: self::text($el);
    }

    /** Text of each occurrence of a repeatable element. */
    private static function each(?\SimpleXMLElement $els): array
    {
        $out = [];
        foreach ($els ?? [] as $e) {
            if (($t = self::paragraphs($e)) !== '') {
                $out[] = $t;
            }
        }

        return $out;
    }
}
