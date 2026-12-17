<?php

/**
 * Heratio - RiC Explorer context records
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

namespace AhgRic\Services;

use AhgCore\Support\I18nFallback;
use AhgRic\Support\RicDisclosure;
use Illuminate\Support\Facades\DB;

/**
 * Adds to a record's explorer graph the other records that share its
 * context: the same creator, place, holder or year (heratio#1806, after the
 * "Jejaring Arsip" view of Indonesia's national archival network). They are
 * joined to the shared node by a 'context' edge, drawn dashed.
 *
 * Explorer only: the RiC JSON-LD export reads buildGraphFromDatabase() and
 * never sees these, because sharing a place is not a RiC relation.
 */
class ExplorerContextService
{
    /** Records shown per shared node, and in all. */
    public const PER_NODE = 4;

    public const TOTAL = 16;

    public function __construct(private string $culture = 'en') {}

    /**
     * @param  array{nodes: array, edges: array}  $graph  the record's graph
     * @param  int  $recordId  the record at the centre
     * @param  callable(string,int):string  $uri  builds a RiC URI from type and id
     */
    public function addContext(array $graph, int $recordId, callable $uri): array
    {
        $centre = $uri('recordset', $recordId);
        $inGraph = [];
        foreach ($graph['nodes'] as $i => $n) {
            $inGraph[$n['id']] = true;
            if ($n['id'] === $centre) {
                $graph['nodes'][$i]['central'] = true;
            }
        }
        if (! isset($inGraph[$centre])) {
            return $graph;
        }

        // Only nodes the centre links to directly can be shared context.
        $linked = [];
        foreach ($graph['edges'] as $e) {
            if (($e['source'] ?? null) === $centre) {
                $linked[$e['target']] = true;
            } elseif (($e['target'] ?? null) === $centre) {
                $linked[$e['source']] = true;
            }
        }

        $budget = self::TOTAL;
        $shown = [$recordId => true];
        foreach ($graph['nodes'] as $n) {
            if ($budget <= 0) {
                break;
            }
            if (! isset($linked[$n['id']]) || ! preg_match('~/(person|corporatebody|term|date)/(\d+)$~', $n['id'], $m)) {
                continue;
            }
            $kind = $m[1];
            $id = (int) $m[2];
            if ($kind === 'term' && ($n['type'] ?? '') !== 'Place') {
                continue;
            }

            $ids = array_values(array_diff($this->candidates($kind, $id, $recordId), array_keys($shown)));
            $hidden = RicDisclosure::hidden($ids);
            $ids = array_slice(array_values(array_filter($ids, fn ($x) => ! isset($hidden[$x]))), 0, min(self::PER_NODE, $budget));
            if (! $ids) {
                continue;
            }

            $titles = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
                ->whereIn('io.id', $ids)
                ->pluck(I18nFallback::col('ioi', 'title', 'title'), 'io.id')
                ->all();

            foreach ($ids as $other) {
                $otherUri = $uri('recordset', $other);
                if (! isset($inGraph[$otherUri])) {
                    $inGraph[$otherUri] = true;
                    $graph['nodes'][] = [
                        'id' => $otherUri,
                        'label' => ($titles[$other] ?? '') ?: 'Record '.$other,
                        'type' => 'RecordSet',
                        'context' => true,
                    ];
                }
                $graph['edges'][] = [
                    'source' => $otherUri,
                    'target' => $n['id'],
                    'label' => 'related through context',
                    'context' => true,
                ];
                $shown[$other] = true;
                $budget--;
            }
        }

        return $this->withPagesAndThumbnails($graph);
    }

    /**
     * Record nodes get their page (context nodes come after the slug pass) and
     * a thumbnail when the record has an image, for the side list.
     */
    private function withPagesAndThumbnails(array $graph): array
    {
        $ids = [];
        foreach ($graph['nodes'] as $i => $n) {
            if (preg_match('~/(recordset|record)/(\d+)$~', $n['id'], $m)) {
                $ids[(int) $m[2]][] = $i;
            }
        }
        if (! $ids) {
            return $graph;
        }
        $slugs = DB::table('slug')->whereIn('object_id', array_keys($ids))->pluck('slug', 'object_id')->all();
        $thumbs = $this->thumbnails(array_keys($ids));
        foreach ($ids as $id => $indices) {
            foreach ($indices as $i) {
                $graph['nodes'][$i]['atomId'] ??= $id;
                if (isset($slugs[$id])) {
                    $graph['nodes'][$i]['atomUrl'] ??= '/'.$slugs[$id];
                }
                if (isset($thumbs[$id])) {
                    $graph['nodes'][$i]['thumbnail'] = $thumbs[$id];
                }
            }
        }

        return $graph;
    }

    /**
     * Image thumbnail path per record, by the GLAM browse rule: the master's
     * thumbnail derivative (142), else its reference copy (141), images only.
     *
     * @param  int[]  $ioIds
     * @return array<int,string>
     */
    public function thumbnails(array $ioIds): array
    {
        $masters = DB::table('digital_object')->whereIn('object_id', $ioIds)->whereNull('parent_id')
            ->orderBy('id')->get(['id', 'object_id'])->unique('object_id');
        if ($masters->isEmpty()) {
            return [];
        }
        $best = [];
        $rows = DB::table('digital_object')->whereIn('parent_id', $masters->pluck('id')->all())
            ->whereIn('usage_id', [141, 142])->orderBy('id')->get(['parent_id', 'usage_id', 'path', 'name']);
        foreach ($rows as $r) {
            if ($r->path && $r->name && preg_match('/\.(jpe?g|png|gif|webp|avif)$/i', $r->name)) {
                $best[$r->parent_id][$r->usage_id] ??= rtrim($r->path, '/').'/'.$r->name;
            }
        }
        $out = [];
        foreach ($masters as $m) {
            $url = $best[$m->id][142] ?? $best[$m->id][141] ?? null;
            if ($url) {
                $out[(int) $m->object_id] = $url;
            }
        }

        return $out;
    }

    /**
     * Ids of other records sharing this node, a few more than are shown so
     * that ones the viewer may not see can be dropped.
     *
     * @return int[]
     */
    private function candidates(string $kind, int $id, int $recordId): array
    {
        $isRecord = fn ($q, string $col) => $q->whereIn($col, DB::table('information_object')->select('id'))
            ->where($col, '!=', $recordId)->where($col, '>', 1);

        $q = match ($kind) {
            // A creator or other agent of an event on the record.
            'person' => $isRecord(DB::table('event')->where('actor_id', $id), 'object_id')->select('object_id as id'),
            // The holder.
            'corporatebody' => $isRecord(DB::table('information_object')->where('repository_id', $id), 'id')->select('id'),
            // A place access point.
            'term' => $isRecord(DB::table('object_term_relation')->where('term_id', $id), 'object_id')->select('object_id as id'),
            // The same year as the record's dated event.
            'date' => ($year = $this->year($id)) === null ? null
                // ponytail: a year match on event.start_date scans if the
                // column has no index; the limit stops it at the first rows.
                : $isRecord(DB::table('event')->whereBetween('start_date', [$year.'-01-01', $year.'-12-31']), 'object_id')->select('object_id as id'),
        };

        return $q === null ? [] : $q->distinct()->limit(self::PER_NODE * 3)->pluck('id')->map(fn ($v) => (int) $v)->all();
    }

    private function year(int $eventId): ?string
    {
        $start = (string) DB::table('event')->where('id', $eventId)->value('start_date');

        return preg_match('/^(\d{4})/', $start, $m) ? $m[1] : null;
    }
}
