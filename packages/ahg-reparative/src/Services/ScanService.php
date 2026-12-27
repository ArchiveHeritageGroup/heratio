<?php

/**
 * heratio#1862 - run the deterministic reparative scan and store its matches.
 *
 * Scopes: all, a collection (a description and everything under it, with its
 * notes and file captions), one record, or records changed since the last full
 * or scheduled scan. A rescan replaces a record's open matches; a match a
 * reviewer kept as is or deferred is not raised again while the same rule finds
 * the same words in the same field. No AI is involved.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScanService
{
    private ?Collection $rules = null;

    public function __construct(private PackService $packs, private RuleEngine $engine)
    {
    }

    /**
     * @param  string  $scope  all | collection | record | changed
     * @return object the finished reparative_scan row
     */
    public function run(string $scope, ?int $objectId = null, string $entityType = 'information_object', string $trigger = 'user', ?int $userId = null): object
    {
        $since = $scope === 'changed' ? $this->lastFullScan() : null;
        $scanId = (int) DB::table('reparative_scan')->insertGetId([
            'scope' => $scope, 'scope_object_id' => $objectId, 'triggered_by' => $trigger, 'user_id' => $userId,
            'status' => 'running', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $stats = ['records' => 0, 'fields' => 0, 'matches' => 0];
        try {
            foreach ($this->targets($scope, $objectId, $entityType, $since) as [$type, $id]) {
                [$fields, $matches] = $this->scanEntity($type, $id, $scanId);
                $stats['records']++;
                $stats['fields'] += $fields;
                $stats['matches'] += $matches;
            }
            $status = 'finished';
            $error = null;
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = mb_substr($e->getMessage(), 0, 2000);
        }
        DB::table('reparative_scan')->where('id', $scanId)->update([
            'status' => $status, 'error' => $error, 'records_scanned' => $stats['records'], 'fields_scanned' => $stats['fields'],
            'matches_found' => $stats['matches'], 'finished_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('reparative_scan')->where('id', $scanId)->first();
    }

    /**
     * Scan every field of one entity, replacing its open matches.
     *
     * @return array{0:int,1:int} fields scanned, matches stored
     */
    public function scanEntity(string $type, int $id, ?int $scanId): array
    {
        if (! FieldCatalogue::available($type)) {
            return [0, 0];
        }
        [$table, $key, $cultureCol, $fields] = FieldCatalogue::TYPES[$type];
        $rows = DB::table($table)->where($key, $id)->get();
        $collectionId = FieldCatalogue::collectionId(FieldCatalogue::descriptionId($type, $id));
        $rules = $this->rules ??= $this->packs->activeRules();
        $settled = $this->settled($type, $id);
        $new = [];
        $scanned = 0;
        foreach ($rows as $row) {
            $culture = $cultureCol ? (string) $row->{$cultureCol} : '';
            foreach (array_keys($fields) as $field) {
                $text = (string) ($row->{$field} ?? '');
                if (trim($text) === '') {
                    continue;
                }
                $scanned++;
                foreach ($this->engine->scan($text, $rules) as $hit) {
                    $r = $hit['rule'];
                    if (isset($settled[$culture.'|'.$field.'|'.$r->id.'|'.mb_strtolower($hit['matched'])])) {
                        continue;
                    }
                    $new[] = [
                        'scan_id' => $scanId, 'entity_type' => $type, 'entity_id' => $id, 'culture' => $culture, 'field_name' => $field,
                        'collection_id' => $collectionId, 'pack_id' => $r->pack_id, 'pack_version' => $r->pack_version, 'rule_id' => $r->id,
                        'rule_key' => $r->rule_key, 'category' => $r->category, 'severity' => $r->severity,
                        'matched_text' => mb_substr($hit['matched'], 0, 255), 'start_offset' => $hit['start'], 'end_offset' => $hit['end'],
                        'text_hash' => hash('sha256', $text), 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
        }
        DB::transaction(function () use ($type, $id, $new) {
            DB::table('reparative_match')->where('entity_type', $type)->where('entity_id', $id)->where('status', 'open')->delete();
            foreach (array_chunk($new, 200) as $chunk) {
                DB::table('reparative_match')->insert($chunk);
            }
        });

        return [$scanned, count($new)];
    }

    /** Words a reviewer kept or deferred, keyed culture|field|rule|text. */
    private function settled(string $type, int $id): array
    {
        $out = [];
        $rows = DB::table('reparative_match')->where('entity_type', $type)->where('entity_id', $id)
            ->whereIn('status', ['kept', 'deferred'])->get(['culture', 'field_name', 'rule_id', 'matched_text']);
        foreach ($rows as $m) {
            $out[$m->culture.'|'.$m->field_name.'|'.$m->rule_id.'|'.mb_strtolower($m->matched_text)] = true;
        }

        return $out;
    }

    private function lastFullScan(): string
    {
        $at = DB::table('reparative_scan')->whereIn('scope', ['all', 'changed'])->where('status', 'finished')->max('started_at');

        return (string) ($at ?: now()->subDays(7));
    }

    /** @return \Generator<int,array{0:string,1:int}> */
    private function targets(string $scope, ?int $objectId, string $entityType, ?string $since): \Generator
    {
        if ($scope === 'record') {
            yield [$entityType, (int) $objectId];
            if ($entityType === 'information_object') {
                yield from $this->attached(DB::table('information_object')->where('id', (int) $objectId)->select('id'));
            }

            return;
        }
        $ios = DB::table('information_object as io')->where('io.id', '<>', 1)->select('io.id');
        if ($scope === 'collection') {
            $top = DB::table('information_object')->where('id', (int) $objectId)->first(['lft', 'rgt']) ?? abort(404);
            $ios->where('io.lft', '>=', $top->lft)->where('io.rgt', '<=', $top->rgt);
        } elseif ($since !== null) {
            $ios->join('object as o', 'o.id', '=', 'io.id')->where('o.updated_at', '>=', $since);
        }
        foreach ($ios->clone()->lazyById(500, 'io.id', 'id') as $r) {
            yield ['information_object', (int) $r->id];
        }
        yield from $this->attached($ios);
        if ($scope === 'collection') {
            return;
        }
        $actors = DB::table('actor as a')->leftJoin('user as u', 'u.id', '=', 'a.id')->whereNull('u.id')->select('a.id');
        $terms = DB::table('term as t')->select('t.id');
        if ($since !== null) {
            $actors->join('object as o', 'o.id', '=', 'a.id')->where('o.updated_at', '>=', $since);
            $terms->join('object as o', 'o.id', '=', 't.id')->where('o.updated_at', '>=', $since);
        }
        foreach ($actors->lazyById(500, 'a.id', 'id') as $r) {
            yield ['actor', (int) $r->id];
        }
        foreach ($terms->lazyById(500, 't.id', 'id') as $r) {
            yield ['term', (int) $r->id];
        }
    }

    /**
     * Notes, file captions and image text alternatives of the descriptions a
     * query selects.
     *
     * @return \Generator<int,array{0:string,1:int}>
     */
    private function attached($ioQuery): \Generator
    {
        $ids = fn () => $ioQuery->clone()->reorder();
        foreach (DB::table('note')->whereIn('object_id', $ids())->select('id')->lazyById(500) as $r) {
            yield ['note', (int) $r->id];
        }
        if (FieldCatalogue::available('digital_object')) {
            $q = DB::table('information_object_digital_object')->whereIn('information_object_id', $ids())->select('id');
            foreach ($q->lazyById(500) as $r) {
                yield ['digital_object', (int) $r->id];
            }
        }
        if (FieldCatalogue::available('image_alt_text')) {
            $q = DB::table('image_alt_text as a')->join('digital_object as d', 'd.id', '=', 'a.digital_object_id')->whereIn('d.object_id', $ids())->select('a.id');
            foreach ($q->lazyById(500, 'a.id', 'id') as $r) {
                yield ['image_alt_text', (int) $r->id];
            }
        }
    }
}
