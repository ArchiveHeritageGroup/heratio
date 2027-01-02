<?php

/**
 * Heratio - RiC graph nodes carry the identifiers the Viewing API publishes.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Support;

use Illuminate\Support\Facades\DB;

class GraphNodeIdentity
{
    /**
     * Graph Primitives 3.2 and invariant 7 (OpenRiC probe, 1 January 2027):
     * a node for a record, agent or repository carries the @id the Viewing API
     * gives that entity ({base}/informationobject/{slug}, /actor/{slug},
     * /repository/{slug}), not the builders' {base}/recordset/{id} form, and
     * every type is a prefixed RiC-O or OpenRiC class. The builders keep their
     * short forms because the admin graph views style by them.
     */
    public static function canonicalise(array $graph, string $baseUri): array
    {
        $records = ['recordset', 'record', 'recordpart', 'informationobject'];
        $agents = ['person', 'corporatebody', 'family', 'actor', 'agent'];
        $parse = function (string $id) use ($baseUri): ?array {
            if (! str_starts_with($id, $baseUri . '/')) {
                return null;
            }
            $p = explode('/', substr($id, strlen($baseUri) + 1));

            return count($p) === 2 && ctype_digit($p[1]) ? [$p[0], (int) $p[1]] : null;
        };

        $ids = [];
        foreach ($graph['nodes'] ?? [] as $n) {
            if (($p = $parse((string) $n['id'])) && in_array($p[0], [...$records, ...$agents], true)) {
                $ids[] = $p[1];
            }
        }
        $slugs = $ids ? DB::table('slug')->whereIn('object_id', $ids)->pluck('slug', 'object_id')->all() : [];
        $classes = $ids ? DB::table('object')->whereIn('id', $ids)->pluck('class_name', 'id')->all() : [];

        $map = [];
        foreach ($graph['nodes'] ?? [] as $i => $n) {
            $old = (string) $n['id'];
            if ($p = $parse($old)) {
                [$seg, $id] = $p;
                $key = $slugs[$id] ?? $id;
                if (in_array($seg, $records, true)) {
                    $map[$old] = $baseUri . '/informationobject/' . $key;
                } elseif (in_array($seg, $agents, true)) {
                    $map[$old] = $baseUri . '/' . (($classes[$id] ?? '') === 'QubitRepository' ? 'repository' : 'actor') . '/' . $key;
                }
            }
            $type = (string) ($n['type'] ?? '');
            if ($type === 'CorporateBody' && str_starts_with($map[$old] ?? '', $baseUri . '/repository/')) {
                $n['openric:role'] = 'repository';
            }
            if (in_array($type, ['Concept', 'FindingAid'], true)) {
                $n['openric:localType'] ??= $type === 'Concept' ? 'concept' : 'finding aid';
            }
            $n['type'] = str_contains($type, ':') ? $type : match ($type) {
                'Function' => 'openricx:Function',
                'Concept', '' => 'rico:Thing',
                'FindingAid' => 'rico:Record',
                default => 'rico:' . $type,
            };
            $n['id'] = $map[$old] ?? $old;
            $graph['nodes'][$i] = $n;
        }
        foreach ($graph['edges'] ?? [] as $i => $e) {
            $graph['edges'][$i]['source'] = $map[$e['source']] ?? $e['source'];
            $graph['edges'][$i]['target'] = $map[$e['target']] ?? $e['target'];
        }

        return $graph;
    }
}
