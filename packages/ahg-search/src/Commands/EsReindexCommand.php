<?php

/**
 * EsReindexCommand - Artisan command for Heratio
 *
 * Populates Heratio's own Elasticsearch indices from MySQL.
 *
 * Copyright (C) 2026 Johan Pieterse
 * The Archive and Heritage Digital Commons Group (Pty) Ltd
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgSearch\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class EsReindexCommand extends Command
{
    protected $signature = 'ahg:es-reindex
        {--index= : Reindex a specific index (informationobject, actor, term, repository). Omit for all.}
        {--id= : Reindex a single object by id (requires --index)}
        {--id-range= : Only reindex ids in the inclusive range "lo,hi" (informationobject). Used for sharding.}
        {--workers=1 : heratio#1398 - parallel worker processes to shard the informationobject reindex across (N× throughput).}
        {--bulk-mode : heratio#1398 - put the target index in bulk-load mode (refresh_interval=-1, replicas=0) for the run, then restore + refresh. Implied when --workers>1.}
        {--shards= : Primary shards to create the index with when it does not exist (size for the corpus; 8M ≈ 5-10).}
        {--no-progress : Suppress the progress bar (used by parallel workers so their output does not collide).}
        {--clone-from= : Clone mapping and data from an existing prefix (e.g. archive_) instead of building from MySQL}
        {--drop : Drop and recreate the target indices before reindexing}
        {--batch=500 : Batch size for bulk indexing}';

    protected $description = 'Populate Heratio Elasticsearch indices from MySQL or clone from another prefix';

    protected string $host;

    protected string $prefix;

    protected int $batchSize;

    protected array $indexMap = [
        'informationobject' => 'qubitinformationobject',
        'actor' => 'qubitactor',
        'term' => 'qubitterm',
        'repository' => 'qubitrepository',
    ];

    protected array $cultures = ['en', 'af', 'es', 'fr', 'pt', 'nl', 'zu'];

    public function handle(): int
    {
        $this->host = config('services.elasticsearch.host', 'http://localhost:9200');
        $this->prefix = config('services.elasticsearch.prefix', 'heratio_');
        $this->batchSize = (int) $this->option('batch');

        // Check ES is available
        try {
            $r = Http::timeout(5)->get($this->host);
            if (! $r->successful()) {
                $this->error("Cannot connect to Elasticsearch at {$this->host}");

                return 1;
            }
        } catch (\Exception $e) {
            $this->error("Cannot connect to Elasticsearch at {$this->host}: ".$e->getMessage());

            return 1;
        }

        $this->info("Elasticsearch host: {$this->host}");
        $this->info("Target prefix: {$this->prefix}");

        // Determine which indices to process
        $only = $this->option('index');
        $indices = $only ? [$only => $this->indexMap[$only] ?? null] : $this->indexMap;

        if ($only && ! isset($this->indexMap[$only])) {
            $this->error("Unknown index: {$only}. Valid: ".implode(', ', array_keys($this->indexMap)));

            return 1;
        }

        $cloneFrom = $this->option('clone-from');
        $workers = max(1, (int) $this->option('workers'));

        foreach ($indices as $key => $esName) {
            $targetIndex = $this->prefix.$esName;

            if ($cloneFrom) {
                $this->cloneIndex($cloneFrom.$esName, $targetIndex);
                continue;
            }

            // heratio#1398 - parallel-shard the big informationobject index across
            // worker processes. Small indices (actor/term/repository) stay inline.
            if ($key === 'informationobject' && $workers > 1
                && $this->option('id-range') === null && ! $this->option('id')) {
                $this->reindexInformationobjectParallel($targetIndex, $workers);
            } else {
                $this->reindexFromMysql($key, $targetIndex);
            }
        }

        $this->newLine();
        $this->info('Done. Run `curl -s http://localhost:9200/_cat/indices?v | grep heratio_` to verify.');

        return 0;
    }

    /**
     * Clone an index from another prefix (mapping + data) using ES _reindex API.
     */
    protected function cloneIndex(string $source, string $target): void
    {
        $this->info("Cloning {$source} → {$target}");

        // Check source exists
        $exists = Http::head("{$this->host}/{$source}");
        if ($exists->status() === 404) {
            $this->warn("  Source index {$source} does not exist, skipping.");

            return;
        }

        // Drop target if --drop
        if ($this->option('drop')) {
            $this->dropIndex($target);
        }

        // Get source mapping + settings
        $mappingResp = Http::get("{$this->host}/{$source}/_mapping");
        $settingsResp = Http::get("{$this->host}/{$source}/_settings");

        if (! $mappingResp->successful() || ! $settingsResp->successful()) {
            $this->error("  Failed to get mapping/settings from {$source}");

            return;
        }

        $mapping = $mappingResp->json()[$source]['mappings'] ?? [];
        $rawSettings = $settingsResp->json()[$source]['settings']['index'] ?? [];

        // Build clean settings (strip read-only/internal fields)
        $settings = [
            'number_of_shards' => $rawSettings['number_of_shards'] ?? 4,
            'number_of_replicas' => $rawSettings['number_of_replicas'] ?? 1,
        ];
        if (! empty($rawSettings['mapping'])) {
            $settings['mapping'] = $rawSettings['mapping'];
        } else {
            $settings['mapping'] = ['total_fields' => ['limit' => 3000]];
        }
        if (! empty($rawSettings['analysis'])) {
            $settings['analysis'] = $rawSettings['analysis'];
        }

        // Create target index
        $createResp = Http::put("{$this->host}/{$target}", [
            'settings' => $settings,
            'mappings' => $mapping,
        ]);

        if (! $createResp->successful()) {
            $err = $createResp->json()['error']['reason'] ?? $createResp->body();
            if (str_contains($err, 'already exists')) {
                $this->warn("  Target {$target} already exists, reindexing into it.");
            } else {
                $this->error("  Failed to create {$target}: {$err}");

                return;
            }
        } else {
            $this->info("  Created index {$target}");
        }

        // Reindex data
        $reindexResp = Http::timeout(300)->post("{$this->host}/_reindex", [
            'source' => ['index' => $source],
            'dest' => ['index' => $target],
        ]);

        if ($reindexResp->successful()) {
            $total = $reindexResp->json()['total'] ?? 0;
            $this->info("  Reindexed {$total} documents from {$source} → {$target}");
        } else {
            $this->error('  Reindex failed: '.$reindexResp->body());
        }
    }

    /**
     * Reindex from MySQL into the target ES index.
     */
    protected function reindexFromMysql(string $type, string $targetIndex): void
    {
        $this->info("Reindexing {$type} from MySQL → {$targetIndex}");

        if ($this->option('drop')) {
            $this->dropIndex($targetIndex);
        }

        // Ensure index exists (clone mapping from archive_, else dynamic; honours --shards)
        $this->ensureIndexExists($type, $targetIndex);

        // Phase 3 (#650): ensure the `gis` geo_point field is mapped on the IO
        // index regardless of how the index was created (clone-from or
        // dynamic). PUT mapping is idempotent and only adds the field when
        // it's missing - safe to call on every reindex.
        if ($type === 'informationobject') {
            $this->ensureGeoPointMapping($targetIndex);
        }

        // The term doc emits a `code` field, but a cloned/older term mapping
        // (e.g. from archive_qubitterm) can omit it; under dynamic:strict that
        // rejects EVERY term doc ("dynamic introduction of [code] not allowed").
        // PUT it idempotently so a fresh term reindex maps it. Safe to re-run.
        if ($type === 'term') {
            $this->ensureTermMapping($targetIndex);
        }

        $method = 'reindex'.ucfirst($type);
        if (method_exists($this, $method)) {
            $this->$method($targetIndex);
        } else {
            $this->warn("  No MySQL reindex method for {$type}, skipping.");
        }

        if ($type === 'informationobject') {
            $this->verifyFieldTypes($targetIndex);
        }
    }

    /**
     * Confirm the fields whose TYPE carries meaning actually have it.
     *
     * A wrongly typed field does not fail a query, it returns nothing, so this
     * is the difference between a reindex that reports success and one you can
     * believe. `gis` must be a geo_point for map search (#650); `workKey` must
     * be an unanalyzed keyword or the work-set terms-aggregation cannot collapse
     * manifestations of the same Work (#763).
     */
    protected function verifyFieldTypes(string $index): void
    {
        $expected = ['gis' => 'geo_point', 'workKey' => 'keyword'];

        $resp = Http::get("{$this->host}/{$index}/_mapping");
        if (! $resp->successful()) {
            $this->warn("  Could not read back the mapping for {$index} to verify it.");

            return;
        }

        $props = $resp->json()[$index]['mappings']['properties'] ?? [];
        $wrong = [];
        foreach ($expected as $field => $type) {
            $actual = $props[$field]['type'] ?? (isset($props[$field]) ? 'object' : 'missing');
            if ($actual !== $type) {
                $wrong[] = "{$field} is {$actual}, expected {$type}";
            }
        }

        if ($wrong === []) {
            return;
        }

        $this->error('  MAPPING IS WRONG on '.$index.': '.implode('; ', $wrong));
        $this->error('  Searches against these fields will return nothing rather than error. Field types cannot be changed in place - the index has to be recreated.');
    }

    /**
     * Phase 3 (#650) - guarantee the `gis` geo_point property exists on the
     * target index. ES rejects a PUT-mapping that changes an existing field's
     * type, but a no-op PUT when the field already matches is harmless. We
     * inspect the current mapping first and only push the update when the
     * field is missing.
     */
    protected function ensureGeoPointMapping(string $targetIndex): void
    {
        try {
            $current = Http::get("{$this->host}/{$targetIndex}/_mapping")->json();
        } catch (\Exception $e) {
            $this->warn('  Could not read mapping for '.$targetIndex.': '.$e->getMessage());

            return;
        }

        $props = $current[$targetIndex]['mappings']['properties'] ?? [];
        $additions = [];

        if (!isset($props['gis']) || ($props['gis']['type'] ?? null) !== 'geo_point') {
            $additions['gis']     = ['type' => 'geo_point'];
            $additions['gis_lat'] = ['type' => 'float'];
            $additions['gis_lng'] = ['type' => 'float'];
        }

        // #763 FRBR work-set clustering: add workKey as keyword so the
        // hit-list renderer can collapse manifestations of the same Work
        // via a terms-aggregation. Indexed unanalyzed so the hash matches exactly.
        if (!isset($props['workKey'])) {
            $additions['workKey'] = ['type' => 'keyword'];
        }

        // Part B: authority-record visibility. Guests' search filter needs these
        // on the actor index (strict mapping rejects them otherwise).
        if (!isset($props['publicationStatusId'])) {
            $additions['publicationStatusId'] = ['type' => 'integer'];
        }
        if (!isset($props['embargoUntil'])) {
            $additions['embargoUntil'] = ['type' => 'date'];
        }

        // Sorted on by "description updates"; mapped explicitly so the sort
        // works on a fresh index (OpenSearch refuses to sort on an unmapped field).
        foreach (['createdAt', 'updatedAt'] as $field) {
            if (!isset($props[$field])) {
                $additions[$field] = ['type' => 'date'];
            }
        }

        // Library fields. The doc builder emits all seven for any record with a
        // library row, and none of them exist in the cloned AtoM mapping, which
        // is dynamic:strict - so ES rejected those documents outright and they
        // were simply absent from search. Identifiers and enumerated values are
        // keywords because they are matched exactly, never analysed; the prose
        // fields are text so they are searchable.
        foreach ([
            'isbn' => 'keyword',
            'callNumber' => 'keyword',
            'seriesIssn' => 'keyword',
            'materialType' => 'keyword',
            'seriesTitle' => 'text',
            'summary' => 'text',
            'contentsNote' => 'text',
        ] as $field => $type) {
            if (!isset($props[$field])) {
                $additions[$field] = ['type' => $type];
            }
        }

        if (empty($additions)) {
            return;
        }

        $resp = Http::put("{$this->host}/{$targetIndex}/_mapping", [
            'properties' => $additions,
        ]);

        if ($resp->successful()) {
            $this->info('  Added mappings to '.$targetIndex.': '.implode(',', array_keys($additions)));
        } else {
            // An error, not a warning. A geo_point that silently stayed an object
            // does not fail a query - it just returns nothing, which reads as
            // "no results" rather than "misconfigured index".
            $this->error('  FAILED to add mappings to '.$targetIndex.': '.$resp->body());
            $this->error('  Field types are now whatever the first document implies. Recreate the index; types cannot be changed in place.');
        }
    }

    /**
     * Ensure the term index maps the `code` field (keyword). The term doc
     * builder emits `code`, but cloned/strict term mappings may lack it, which
     * would reject every term doc. PUT mapping is idempotent + add-only.
     */
    protected function ensureTermMapping(string $targetIndex): void
    {
        try {
            $current = Http::get("{$this->host}/{$targetIndex}/_mapping")->json();
        } catch (\Exception $e) {
            $this->warn('  Could not read mapping for '.$targetIndex.': '.$e->getMessage());

            return;
        }

        $props = $current[$targetIndex]['mappings']['properties'] ?? [];
        if (isset($props['code'])) {
            return;
        }

        $resp = Http::put("{$this->host}/{$targetIndex}/_mapping", [
            'properties' => ['code' => ['type' => 'keyword']],
        ]);

        if ($resp->successful()) {
            $this->info('  Added mappings to '.$targetIndex.': code');
        } else {
            $this->warn('  Failed to add code mapping to '.$targetIndex.': '.$resp->body());
        }
    }

    /**
     * Create an index by copying mapping from a source index.
     */
    protected function createIndexFromMapping(string $source, string $target): void
    {
        $mappingResp = Http::get("{$this->host}/{$source}/_mapping");
        $settingsResp = Http::get("{$this->host}/{$source}/_settings");

        $mapping = $mappingResp->json()[$source]['mappings'] ?? [];
        $rawSettings = $settingsResp->json()[$source]['settings']['index'] ?? [];

        $settings = [
            'number_of_shards' => $this->option('shards') ? (int) $this->option('shards') : ($rawSettings['number_of_shards'] ?? 4),
            'number_of_replicas' => $rawSettings['number_of_replicas'] ?? 1,
        ];
        if (! empty($rawSettings['analysis'])) {
            $settings['analysis'] = $rawSettings['analysis'];
        }
        // Carry the source's field cap across. A mapping big enough to need a
        // raised limit is exactly the mapping that cannot be cloned under the
        // 1000-field default: archive_qubitinformationobject flattens to 1479
        // fields and sets its own limit of 3000. Copying the mapping without the
        // limit that makes it legal fails every time.
        if (! empty($rawSettings['mapping'])) {
            $settings['mapping'] = $rawSettings['mapping'];
        }

        $resp = Http::put("{$this->host}/{$target}", [
            'settings' => $settings,
            'mappings' => $mapping,
        ]);

        if ($resp->successful()) {
            $this->info("  Created {$target} with mapping from {$source} ({$settings['number_of_shards']} shards)");

            return;
        }

        // Never claim an index was created when it was not. This message used to
        // print unconditionally, so a failed clone was reported as success; the
        // mapping step then 404'd on an index that did not exist, and ES quietly
        // auto-created it from the first bulk write with DYNAMIC mapping. That is
        // how an index ends up with gis as an object instead of a geo_point and
        // workKey as text instead of keyword - broken geo search and broken
        // work-set clustering, with nothing in the log to say so.
        $this->error("  Could NOT clone mapping from {$source}: ".$resp->body());

        $shards = $this->option('shards') ? (int) $this->option('shards') : 4;
        $fallback = Http::put("{$this->host}/{$target}", [
            'settings' => ['number_of_shards' => $shards, 'number_of_replicas' => 1],
        ]);

        if ($fallback->successful()) {
            // The index must exist before the explicit mapping additions run,
            // otherwise they 404 and the field types are decided by whatever the
            // first document happens to look like.
            $this->warn("  Created {$target} WITHOUT the source mapping - explicit field types still apply, analysers do not.");
        } else {
            $this->error("  Could not create {$target} at all: ".$fallback->body());
        }
    }

    /**
     * Reindex information objects from MySQL.
     */
    protected function reindexInformationobject(string $index): void
    {
        $onlyId = $this->option('id') ? (int) $this->option('id') : null;
        $range = $this->parseIdRange();
        $noProgress = (bool) $this->option('no-progress');

        // heratio#1398 - single-worker bulk mode (the parallel path manages it in
        // the parent; leaf workers carry --id-range and must NOT touch it).
        $manageBulk = $this->option('bulk-mode') && $range === null && ! $onlyId;
        if ($manageBulk) {
            $this->applyBulkMode($index, true);
        }

        $scoped = function ($q) use ($onlyId, $range) {
            $q->where('id', '!=', 1);
            if ($onlyId) {
                $q->where('id', $onlyId);
            }
            if ($range !== null) {
                $q->where('id', '>=', $range[0])->where('id', '<=', $range[1]);
            }

            return $q;
        };

        $total = $scoped(DB::table('information_object'))->count();
        $this->info("  Found {$total} information objects".($range ? " (id {$range[0]}..{$range[1]})" : ''));
        $bar = $noProgress ? null : $this->output->createProgressBar($total);

        $scoped(DB::table('information_object'))->orderBy('id')
            ->chunk($this->batchSize, function ($rows) use ($index, $bar) {
                $this->withObjectTimes($rows);
                $ids = $rows->pluck('id')->toArray();

                // heratio#1398 - batch the ancestor lookup for the whole chunk
                // (one query) instead of ancestorIds() per row (the dominant N+1).
                $ancestorsById = app(\AhgCore\Services\HierarchyQueryService::class)
                    ->batchAncestorIds('information_object', $ids);

                // Batch-load i18n
                $i18nRows = DB::table('information_object_i18n')
                    ->whereIn('id', $ids)
                    ->get()
                    ->groupBy('id');

                // Batch-load slugs
                $slugs = DB::table('slug')
                    ->whereIn('object_id', $ids)
                    ->pluck('slug', 'object_id');

                // Batch-load status (publication)
                $statuses = DB::table('status')
                    ->whereIn('object_id', $ids)
                    ->where('type_id', 158)
                    ->pluck('status_id', 'object_id');

                // Batch-load digital objects (digital_object.object_id links to information_object.id)
                $digitalObjects = DB::table('digital_object')
                    ->whereIn('object_id', $ids)
                    ->get()
                    ->keyBy('object_id');

                // Batch-load repository info
                $repoIds = $rows->pluck('repository_id')->filter()->unique()->toArray();
                $repos = [];
                if (! empty($repoIds)) {
                    $repoSlugs = DB::table('slug')->whereIn('object_id', $repoIds)->pluck('slug', 'object_id');
                    $repoI18n = DB::table('actor_i18n')->whereIn('id', $repoIds)->get()->groupBy('id');
                    foreach ($repoIds as $rid) {
                        $repos[$rid] = [
                            'id' => $rid,
                            'slug' => $repoSlugs[$rid] ?? null,
                            'identifier' => null,
                            'i18n' => $this->buildI18n($repoI18n[$rid] ?? collect(), ['authorizedFormOfName' => 'authorized_form_of_name']),
                        ];
                    }
                }

                // heratio#1763: the text inside the records' files (OCR, transcripts,
                // captions), for records privacy screening does not withhold.
                $texts = \AhgSearch\Services\RecordTextService::forRecords($ids);

                // Batch-load creators via event table (event.object_id links to information_object.id)
                $creators = DB::table('event')
                    ->whereIn('object_id', $ids)
                    ->where('type_id', 111) // creation event
                    ->whereNotNull('actor_id')
                    ->get()
                    ->groupBy('object_id');

                // Phase 3 (#650) - batch-load geo coordinates for these IOs.
                // Places attach to IOs via the generic term-relation table
                // (object_term_relation -> term [taxonomy_id=42 'Places']).
                // ric_place.term_id links the term to a lat/lng record. We
                // index the FIRST place with non-null coords per IO - it's
                // good enough to pin the doc on a map and avoids dragging
                // multi-geo arrays through every IO.
                $ioCoords = [];
                if (! empty($ids)) {
                    $placeTermIds = DB::table('object_term_relation as otr')
                        ->join('term as t', 't.id', '=', 'otr.term_id')
                        ->where('t.taxonomy_id', 42)
                        ->whereIn('otr.object_id', $ids)
                        ->select('otr.object_id', 'otr.term_id')
                        ->get();

                    if ($placeTermIds->isNotEmpty()) {
                        $allTermIds = $placeTermIds->pluck('term_id')->unique()->all();
                        $coords = DB::table('ric_place')
                            ->whereIn('term_id', $allTermIds)
                            ->whereNotNull('latitude')
                            ->whereNotNull('longitude')
                            ->select('term_id', 'latitude', 'longitude')
                            ->get()
                            ->keyBy('term_id');

                        foreach ($placeTermIds as $row) {
                            $ioId = (int) $row->object_id;
                            if (isset($ioCoords[$ioId])) {
                                continue;
                            }
                            $c = $coords->get($row->term_id);
                            if ($c) {
                                $ioCoords[$ioId] = [
                                    'lat' => (float) $c->latitude,
                                    'lon' => (float) $c->longitude,
                                ];
                            }
                        }
                    }

                    // #1428 - archaeology sites record their excavation
                    // coordinates on archaeology_site (not through a place access
                    // point), so pin those IOs by their own lat/long when no
                    // place-derived coordinate was found. Makes recorded sites
                    // mappable via the standard geo search.
                    if (Schema::hasTable('archaeology_site')) {
                        $siteCoords = DB::table('archaeology_site')
                            ->whereIn('information_object_id', $ids)
                            ->whereNotNull('latitude')
                            ->whereNotNull('longitude')
                            ->select('information_object_id', 'latitude', 'longitude')
                            ->get();
                        foreach ($siteCoords as $sc) {
                            $ioId = (int) $sc->information_object_id;
                            if (! $ioId || isset($ioCoords[$ioId])) {
                                continue;
                            }
                            $ioCoords[$ioId] = [
                                'lat' => (float) $sc->latitude,
                                'lon' => (float) $sc->longitude,
                            ];
                        }
                    }
                }

                // Batch-load library_item rows for these IOs (NULL for non-library IOs).
                // ISBN, summary, series_title etc. live only on library_item and need to
                // surface in the IO ES doc so global search can match them.
                $libraryItems = DB::table('library_item')
                    ->whereIn('information_object_id', $ids)
                    ->get()
                    ->keyBy('information_object_id');

                // Batch-load library_item_creator rows. Authors are kept in their own
                // table; library save now upserts a matching actor and stores actor_id,
                // so library creators get merged into the IO doc's creators list the
                // same way event-table creators do.
                $libraryCreators = collect();
                if ($libraryItems->isNotEmpty()) {
                    $libraryItemIds = $libraryItems->pluck('id')->toArray();
                    $libraryCreatorRows = DB::table('library_item_creator')
                        ->whereIn('library_item_id', $libraryItemIds)
                        ->orderBy('sort_order')
                        ->get();
                    $libByItemId = $libraryItems->keyBy('id');
                    foreach ($libraryCreatorRows as $lc) {
                        $libItem = $libByItemId[$lc->library_item_id] ?? null;
                        if (! $libItem) {
                            continue;
                        }
                        $ioId = (int) $libItem->information_object_id;
                        $libraryCreators[$ioId] = $libraryCreators->get($ioId, collect())->push($lc);
                    }
                }

                $creatorActorIds = $creators->flatten()->pluck('actor_id')->unique()
                    ->merge($libraryCreators->flatten()->pluck('actor_id')->filter()->unique())
                    ->unique()
                    ->toArray();
                $creatorI18n = [];
                if (! empty($creatorActorIds)) {
                    $creatorI18n = DB::table('actor_i18n')
                        ->whereIn('id', $creatorActorIds)
                        ->get()
                        ->groupBy('id');
                }

                // Build bulk body
                $bulk = '';
                foreach ($rows as $row) {
                    $i18nGroup = $i18nRows[$row->id] ?? collect();
                    $slug = $slugs[$row->id] ?? null;
                    $pubStatus = $statuses[$row->id] ?? null;
                    $do = $digitalObjects[$row->id] ?? null;
                    $repo = $repos[$row->repository_id] ?? null;

                    // Build creators array - merge AtoM-style event creators with
                    // library_item_creator rows (each library author becomes an actor
                    // via LibraryService::resolveOrCreateActor on save). Names from
                    // pre-actor-link library rows are still emitted as a string-only
                    // creator so search-by-name works during the rollover.
                    $ioCreators = [];
                    $seenActorIds = [];
                    if (isset($creators[$row->id])) {
                        foreach ($creators[$row->id] as $evt) {
                            $ci = $creatorI18n[$evt->actor_id] ?? collect();
                            $ioCreators[] = [
                                'id' => $evt->actor_id,
                                'i18n' => $this->buildI18n($ci, ['authorizedFormOfName' => 'authorized_form_of_name']),
                            ];
                            $seenActorIds[$evt->actor_id] = true;
                        }
                    }
                    if ($libraryCreators->has($row->id)) {
                        foreach ($libraryCreators->get($row->id) as $lc) {
                            if ($lc->actor_id && isset($seenActorIds[$lc->actor_id])) {
                                continue;
                            }
                            if ($lc->actor_id) {
                                $ci = $creatorI18n[$lc->actor_id] ?? collect();
                                $ioCreators[] = [
                                    'id' => $lc->actor_id,
                                    'i18n' => $this->buildI18n($ci, ['authorizedFormOfName' => 'authorized_form_of_name']),
                                ];
                                $seenActorIds[$lc->actor_id] = true;
                            } else {
                                // Pre-actor-link row: emit the name as a bare creator so
                                // text search still finds the book by author string.
                                $ioCreators[] = [
                                    'id' => null,
                                    'i18n' => ['en' => ['authorizedFormOfName' => $lc->name]],
                                ];
                            }
                        }
                    }

                    // Library-specific fields (ISBN, series, summary) hoisted to the
                    // top of the IO ES doc when this row has a library_item.
                    $libRow = $libraryItems->get($row->id);

                    $doc = [
                        'slug' => $slug,
                        'parentId' => $row->parent_id,
                        'identifier' => $row->identifier,
                        'referenceCode' => $this->buildReferenceCode($row),
                        'levelOfDescriptionId' => $row->level_of_description_id,
                        'publicationStatusId' => $pubStatus ?? 159,
                        'hasDigitalObject' => $do !== null,
                        'createdAt' => ! empty($row->created_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->created_at)) : null,
                        'updatedAt' => ! empty($row->updated_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->updated_at)) : null,
                        'sourceCulture' => $row->source_culture ?? 'en',
                        'lft' => $row->lft,
                        // #1333: closure-derived ancestor ids (excl. self) so ES can
                        // filter a subtree by `ancestors: <id>`; kept correct after a
                        // subtree move via ElasticsearchService::updateSubtreeAncestorsOnMove().
                        // Closure when built, lft/rgt fallback.
                        'ancestors' => $ancestorsById[(int) $row->id] ?? [],
                        'i18n' => $this->buildI18n($i18nGroup, [
                            'title' => 'title',
                            'scopeAndContent' => 'scope_and_content',
                            'archivalHistory' => 'archival_history',
                            'extentAndMedium' => 'extent_and_medium',
                            'accessConditions' => 'access_conditions',
                            'locationOfOriginals' => 'location_of_originals',
                            'reproductionConditions' => 'reproduction_conditions',
                            'institutionResponsibleIdentifier' => 'institution_responsible_identifier',
                        ]),
                        'repository' => $repo,
                        'creators' => $ioCreators,
                        'inheritedCreators' => [],
                    ];

                    // Phase 3 (#650) - emit gis_lat / gis_lng + the combined
                    // geo_point `gis` field. Omitted when the IO has no place
                    // with coordinates so we don't index null geo_points
                    // (ES rejects those).
                    if (isset($ioCoords[$row->id])) {
                        $doc['gis_lat'] = $ioCoords[$row->id]['lat'];
                        $doc['gis_lng'] = $ioCoords[$row->id]['lon'];
                        $doc['gis'] = $ioCoords[$row->id];
                    }

                    if ($libRow) {
                        $doc['isbn'] = $libRow->isbn ?: null;
                        $doc['callNumber'] = $libRow->call_number ?: null;
                        $doc['seriesTitle'] = $libRow->series_title ?: null;
                        $doc['seriesIssn'] = $libRow->series_issn ?: null;
                        $doc['summary'] = $libRow->summary ?: null;
                        $doc['contentsNote'] = $libRow->contents_note ?: null;
                        $doc['materialType'] = $libRow->material_type ?: null;
                        // #763 FRBR work-set clustering: emit work_key so the
                        // hit-list renderer can collapse manifestations of the
                        // same Work into a single result row with a 'View all
                        // editions' expander. Backfilled by ahg:frbr-backfill-work-keys.
                        $doc['workKey'] = $libRow->work_key ?: null;
                    }

                    if (isset($texts[$row->id])) {
                        $doc['transcript'] = $texts[$row->id];
                    }

                    if ($do) {
                        $doc['digitalObject'] = [
                            'mediaTypeId' => $do->media_type_id,
                            'usageId' => $do->usage_id,
                            'filename' => $do->name,
                            'thumbnailPath' => $do->path ?? null,
                            'digitalObjectAltText' => null,
                        ];
                    }

                    $bulk .= json_encode(['index' => ['_index' => $index, '_id' => $row->id]])."\n";
                    $bulk .= json_encode($doc)."\n";
                    $bar?->advance();
                }

                if ($bulk) {
                    $this->bulkIndex($bulk);
                }
            });

        $bar?->finish();
        $this->newLine();

        if ($manageBulk) {
            $this->applyBulkMode($index, false);
        }
    }

    /**
     * Reindex actors from MySQL.
     */
    protected function reindexActor(string $index): void
    {
        // Ensure the (strict) actor mapping carries publicationStatusId +
        // embargoUntil before indexing them.
        $this->ensureGeoPointMapping($index);

        // Authority records only: login accounts, donors and rights holders are
        // actors too, but must not turn up in the site search. 3 = ROOT.
        $authorities = fn () => DB::table('actor')->where('id', '!=', 3)
            ->whereIn('id', DB::table('object')->where('class_name', 'QubitActor')->select('id'));
        $total = $authorities()->count();
        $this->info("  Found {$total} actors");
        $bar = $this->output->createProgressBar($total);

        $authorities()
            ->orderBy('id')
            ->chunk($this->batchSize, function ($rows) use ($index, $bar) {
                $this->withObjectTimes($rows);
                $ids = $rows->pluck('id')->toArray();

                $i18nRows = DB::table('actor_i18n')
                    ->whereIn('id', $ids)
                    ->get()
                    ->groupBy('id');

                $slugs = DB::table('slug')
                    ->whereIn('object_id', $ids)
                    ->pluck('slug', 'object_id');

                $digitalObjects = DB::table('digital_object')
                    ->whereIn('object_id', $ids)
                    ->get()
                    ->keyBy('object_id');

                // Publication status (type 158) so the guest search filter can
                // exclude draft / embargoed authority records (Part B parity).
                $statuses = DB::table('status')
                    ->whereIn('object_id', $ids)
                    ->where('type_id', 158)
                    ->pluck('status_id', 'object_id');

                $bulk = '';
                foreach ($rows as $row) {
                    $i18nGroup = $i18nRows[$row->id] ?? collect();
                    $slug = $slugs[$row->id] ?? null;
                    $do = $digitalObjects[$row->id] ?? null;

                    $doc = [
                        'slug' => $slug,
                        'entityTypeId' => $row->entity_type_id,
                        'corporateBodyIdentifiers' => $row->corporate_body_identifiers,
                        'publicationStatusId' => (int) ($statuses[$row->id] ?? 160),
                        'embargoUntil' => ! empty($row->embargo_until ?? null)
                            ? date('Y-m-d', strtotime((string) $row->embargo_until)) : null,
                        'hasDigitalObject' => $do !== null,
                        'createdAt' => ! empty($row->created_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->created_at)) : null,
                        'updatedAt' => ! empty($row->updated_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->updated_at)) : null,
                        'sourceCulture' => $row->source_culture ?? 'en',
                        'i18n' => $this->buildI18n($i18nGroup, [
                            'authorizedFormOfName' => 'authorized_form_of_name',
                            'history' => 'history',
                            'places' => 'places',
                            'functions' => 'functions',
                            'mandates' => 'mandates',
                            'internalStructures' => 'internal_structures',
                            'generalContext' => 'general_context',
                        ]),
                    ];

                    if ($do) {
                        $doc['digitalObject'] = [
                            'mediaTypeId' => $do->media_type_id,
                            'usageId' => $do->usage_id,
                            'filename' => $do->name,
                            'thumbnailPath' => $do->path ?? null,
                        ];
                    }

                    $bulk .= json_encode(['index' => ['_index' => $index, '_id' => $row->id]])."\n";
                    $bulk .= json_encode($doc)."\n";
                    $bar?->advance();
                }

                if ($bulk) {
                    $this->bulkIndex($bulk);
                }
            });

        $bar?->finish();
        $this->newLine();
    }

    /**
     * Reindex terms from MySQL.
     */
    protected function reindexTerm(string $index): void
    {
        $total = DB::table('term')->count();
        $this->info("  Found {$total} terms");
        $bar = $this->output->createProgressBar($total);

        DB::table('term')
            ->orderBy('id')
            ->chunk($this->batchSize, function ($rows) use ($index, $bar) {
                $this->withObjectTimes($rows);
                $ids = $rows->pluck('id')->toArray();

                $i18nRows = DB::table('term_i18n')
                    ->whereIn('id', $ids)
                    ->get()
                    ->groupBy('id');

                $slugs = DB::table('slug')
                    ->whereIn('object_id', $ids)
                    ->pluck('slug', 'object_id');

                $bulk = '';
                foreach ($rows as $row) {
                    $i18nGroup = $i18nRows[$row->id] ?? collect();
                    $slug = $slugs[$row->id] ?? null;

                    $doc = [
                        'slug' => $slug,
                        'taxonomyId' => $row->taxonomy_id,
                        'code' => $row->code ?? null,
                        'isProtected' => (bool) ($row->source_culture === 'en'),
                        'createdAt' => ! empty($row->created_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->created_at)) : null,
                        'updatedAt' => ! empty($row->updated_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->updated_at)) : null,
                        'sourceCulture' => $row->source_culture ?? 'en',
                        'i18n' => $this->buildI18n($i18nGroup, ['name' => 'name']),
                    ];

                    $bulk .= json_encode(['index' => ['_index' => $index, '_id' => $row->id]])."\n";
                    $bulk .= json_encode($doc)."\n";
                    $bar?->advance();
                }

                if ($bulk) {
                    $this->bulkIndex($bulk);
                }
            });

        $bar?->finish();
        $this->newLine();
    }

    /**
     * Reindex repositories from MySQL.
     */
    protected function reindexRepository(string $index): void
    {
        $total = DB::table('repository')->where('id', '!=', 6)->count(); // exclude ROOT
        $this->info("  Found {$total} repositories");
        $bar = $this->output->createProgressBar($total);

        DB::table('repository')
            ->where('id', '!=', 6)
            ->orderBy('id')
            ->chunk($this->batchSize, function ($rows) use ($index, $bar) {
                $this->withObjectTimes($rows);
                $ids = $rows->pluck('id')->toArray();

                $actorI18n = DB::table('actor_i18n')
                    ->whereIn('id', $ids)
                    ->get()
                    ->groupBy('id');

                $repoI18n = DB::table('repository_i18n')
                    ->whereIn('id', $ids)
                    ->get()
                    ->groupBy('id');

                $slugs = DB::table('slug')
                    ->whereIn('object_id', $ids)
                    ->pluck('slug', 'object_id');

                $actors = DB::table('actor')
                    ->whereIn('id', $ids)
                    ->get()
                    ->keyBy('id');

                $contacts = DB::table('contact_information')
                    ->whereIn('actor_id', $ids)
                    ->get()
                    ->groupBy('actor_id');
                $contactI18n = DB::table('contact_information_i18n')
                    ->whereIn('id', $contacts->flatten()->pluck('id'))
                    ->get()
                    ->groupBy('id');

                $bulk = '';
                foreach ($rows as $row) {
                    $actor = $actors[$row->id] ?? null;
                    $ai = $actorI18n[$row->id] ?? collect();
                    $slug = $slugs[$row->id] ?? null;

                    $doc = [
                        'slug' => $slug,
                        'identifier' => $row->identifier ?? ($actor->description_identifier ?? null),
                        'createdAt' => ! empty($row->created_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->created_at)) : null,
                        'updatedAt' => ! empty($row->updated_at ?? null) ? date('Y-m-d\TH:i:s\Z', strtotime($row->updated_at)) : null,
                        'sourceCulture' => $actor->source_culture ?? 'en',
                        'i18n' => $this->buildI18n($ai, [
                            'authorizedFormOfName' => 'authorized_form_of_name',
                            'history' => 'history',
                            'places' => 'places',
                            'mandates' => 'mandates',
                            'functions' => 'functions',
                            'generalContext' => 'general_context',
                        ]),
                    ];

                    // Contact information, in the strict contactInformations
                    // mapping (heratio#1550: a snake_case contact_informations
                    // field was rejected, dropping the repository from search).
                    // Address fields only, as the mapping declares: telephone,
                    // email and website are not indexed.
                    $contactList = $contacts[$row->id] ?? collect();
                    if ($contactList->isNotEmpty()) {
                        $doc['contactInformations'] = $contactList->map(fn ($c) => array_filter([
                            'id' => (int) $c->id,
                            'contactPerson' => $c->contact_person ?? null,
                            'streetAddress' => $c->street_address ?? null,
                            'postalCode' => $c->postal_code ?? null,
                            'countryCode' => $c->country_code ?? null,
                            'location' => (is_numeric($c->latitude ?? null) && is_numeric($c->longitude ?? null))
                                ? ['lat' => (float) $c->latitude, 'lon' => (float) $c->longitude] : null,
                            'sourceCulture' => $c->source_culture ?? null,
                            'i18n' => $this->buildI18n($contactI18n[$c->id] ?? collect(), [
                                'city' => 'city',
                                'region' => 'region',
                                'contactType' => 'contact_type',
                                'note' => 'note',
                            ]),
                        ], fn ($v) => $v !== null && $v !== ''))->values()->toArray();
                    }

                    $bulk .= json_encode(['index' => ['_index' => $index, '_id' => $row->id]])."\n";
                    $bulk .= json_encode($doc)."\n";
                    $bar?->advance();
                }

                if ($bulk) {
                    $this->bulkIndex($bulk);
                }
            });

        $bar?->finish();
        $this->newLine();
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Helpers
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Build i18n structure from a collection of i18n rows.
     */
    protected function buildI18n($rows, array $fieldMap): array
    {
        $i18n = ['languages' => []];

        foreach ($rows as $row) {
            $culture = $row->culture ?? 'en';
            if (! in_array($culture, $this->cultures)) {
                continue;
            }

            $fields = [];
            foreach ($fieldMap as $esField => $dbField) {
                $fields[$esField] = $row->$dbField ?? null;
            }

            // Only include culture if at least one field has a value
            if (array_filter($fields, fn ($v) => $v !== null && $v !== '')) {
                $i18n['languages'][] = $culture;
                $i18n[$culture] = $fields;
            }
        }

        $i18n['languages'] = array_unique($i18n['languages']);

        return $i18n;
    }

    /**
     * Build a reference code for an IO.
     */
    protected function buildReferenceCode($row): ?string
    {
        if ($row->identifier) {
            return $row->identifier;
        }

        return null;
    }

    /**
     * Send a bulk index request to ES.
     */
    protected function bulkIndex(string $body): void
    {
        try {
            $response = Http::timeout(60)
                ->withBody($body, 'application/x-ndjson')
                ->post("{$this->host}/_bulk");

            if (! $response->successful()) {
                $this->warn('  Bulk index warning: '.substr($response->body(), 0, 200));
            } else {
                $result = $response->json();
                if ($result['errors'] ?? false) {
                    $errCount = collect($result['items'] ?? [])
                        ->filter(fn ($item) => isset($item['index']['error']))
                        ->count();
                    if ($errCount > 0) {
                        // Say WHY, not just how many. A strict mapping rejects a
                        // document for one unmapped field, and a bare count gives
                        // the operator nothing to act on - the records are simply
                        // absent from search with no way to tell which or why.
                        $first = collect($result['items'] ?? [])
                            ->first(fn ($item) => isset($item['index']['error']));
                        $id = $first['index']['_id'] ?? '?';
                        $reason = $first['index']['error']['reason'] ?? 'unknown';
                        $this->error("  {$errCount} documents REJECTED by Elasticsearch and are missing from search");
                        $this->error("    first: id {$id}: ".substr($reason, 0, 300));
                    }
                }
            }
        } catch (\Exception $e) {
            $this->error('  Bulk index failed: '.$e->getMessage());
        }
    }

    /**
     * Drop an ES index.
     */
    protected function dropIndex(string $index): void
    {
        $resp = Http::delete("{$this->host}/{$index}");
        if ($resp->successful()) {
            $this->info("  Dropped index {$index}");
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    //  heratio#1398 - parallelism, sharding + bulk-load helpers
    // ─────────────────────────────────────────────────────────────────────

    /** Parse --id-range "lo,hi" into [int,int], or null. */
    protected function parseIdRange(): ?array
    {
        $raw = $this->option('id-range');
        if (! $raw) {
            return null;
        }
        $parts = array_map('trim', explode(',', (string) $raw));
        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            $this->warn("  Ignoring malformed --id-range '{$raw}' (expected lo,hi)");

            return null;
        }

        return [(int) $parts[0], (int) $parts[1]];
    }

    /**
     * Split [min,max] into $n contiguous inclusive id ranges.
     *
     * @return list<array{0:int,1:int}>
     */
    protected function splitRange(int $min, int $max, int $n): array
    {
        $n = max(1, $n);
        $span = $max - $min + 1;
        $per = (int) max(1, ceil($span / $n));
        $ranges = [];
        for ($lo = $min; $lo <= $max; $lo += $per) {
            $ranges[] = [$lo, (int) min($lo + $per - 1, $max)];
        }

        return $ranges;
    }

    /**
     * Bulk-load mode on the target index. ON: refresh_interval=-1, replicas=0
     * (max write throughput). OFF: restore refresh_interval=1s + replicas=1, then
     * force a refresh so freshly-indexed docs become searchable.
     */
    protected function applyBulkMode(string $index, bool $on): void
    {
        try {
            if ($on) {
                Http::put("{$this->host}/{$index}/_settings", [
                    'index' => ['refresh_interval' => '-1', 'number_of_replicas' => 0],
                ]);
                $this->info("  Bulk mode ON for {$index} (refresh_interval=-1, replicas=0)");
            } else {
                Http::put("{$this->host}/{$index}/_settings", [
                    'index' => ['refresh_interval' => '1s', 'number_of_replicas' => 1],
                ]);
                Http::post("{$this->host}/{$index}/_refresh");
                $this->info("  Bulk mode OFF for {$index} (restored + refreshed)");
            }
        } catch (\Throwable $e) {
            $this->warn('  Bulk-mode toggle failed for '.$index.': '.$e->getMessage());
        }
    }

    /**
     * Ensure the target index exists (clone mapping from archive_, else dynamic),
     * honouring --shards. Extracted so the parallel parent creates it ONCE.
     */
    protected function ensureIndexExists(string $type, string $targetIndex): void
    {
        if (Http::head("{$this->host}/{$targetIndex}")->status() !== 404) {
            return;
        }
        $sourceIndex = 'archive_'.$this->indexMap[$type];
        if (Http::head("{$this->host}/{$sourceIndex}")->status() === 200) {
            $this->createIndexFromMapping($sourceIndex, $targetIndex);
        } else {
            $shards = $this->option('shards') ? (int) $this->option('shards') : 4;
            $resp = Http::put("{$this->host}/{$targetIndex}", [
                'settings' => ['number_of_shards' => $shards, 'number_of_replicas' => 1],
            ]);
            if (! $resp->successful()) {
                // Without this the documents auto-create the index with guessed
                // field types (gis as an object, workKey as text). A common cause on
                // OpenSearch is the disk high watermark blocking index creation.
                throw new \RuntimeException("Could not create {$targetIndex} (HTTP {$resp->status()}): ".mb_substr($resp->body(), 0, 300)
                    .' - if this says "create-index blocked", the search server\'s disk is above its high watermark.');
            }
            $this->info("  Created {$targetIndex} (dynamic mapping, {$shards} shards)");
        }
    }

    /**
     * Parallel informationobject reindex. The parent prepares the index ONCE
     * (drop/create/mappings/bulk-mode), shards the id space across $workers leaf
     * processes (each `--id-range … --no-progress`), waits for all, then restores
     * bulk mode + refreshes.
     */
    protected function reindexInformationobjectParallel(string $index, int $workers): void
    {
        $this->info("Reindexing informationobject from MySQL → {$index} (parallel: {$workers} workers)");

        if ($this->option('drop')) {
            $this->dropIndex($index);
        }
        $this->ensureIndexExists('informationobject', $index);
        $this->ensureGeoPointMapping($index);
        $this->applyBulkMode($index, true);

        $hierarchy = app(\AhgCore\Services\HierarchyQueryService::class);
        if (! $hierarchy->closureReady('information_object', 1)
            && DB::table('information_object')->where('id', '!=', 1)->count() > 500000) {
            $this->warn('  Ancestor closure not populated - run `ahg:build-closure` first for large corpora (the nested-set fallback does not scale to millions).');
        }

        $min = (int) DB::table('information_object')->where('id', '!=', 1)->min('id');
        $max = (int) DB::table('information_object')->where('id', '!=', 1)->max('id');
        if ($max === 0) {
            $this->warn('  No information objects to index.');
            $this->applyBulkMode($index, false);

            return;
        }

        $ranges = $this->splitRange($min, $max, $workers);
        $this->info('  Sharding id '.$min.'..'.$max.' across '.count($ranges).' workers');

        $artisan = base_path('artisan');
        $procs = [];
        foreach ($ranges as $i => [$lo, $hi]) {
            $p = new \Symfony\Component\Process\Process(
                [PHP_BINARY, $artisan, 'ahg:es-reindex', '--index=informationobject',
                    "--id-range={$lo},{$hi}", '--batch='.$this->batchSize, '--no-progress', '--no-interaction'],
                base_path()
            );
            $p->setTimeout(null);
            $p->start();
            $procs[$i] = ['proc' => $p, 'done' => false];
            $this->line("  worker {$i}: id {$lo}..{$hi} started (pid ".($p->getPid() ?? '?').')');
        }

        do {
            $running = false;
            foreach ($procs as $i => &$w) {
                if ($w['proc']->isRunning()) {
                    $running = true;
                } elseif (! $w['done']) {
                    $w['done'] = true;
                    $ok = $w['proc']->isSuccessful();
                    $this->line("  worker {$i} ".($ok ? 'finished' : 'FAILED'));
                    if (! $ok) {
                        $this->warn('  worker '.$i.' stderr: '.substr($w['proc']->getErrorOutput(), -400));
                    }
                }
            }
            unset($w);
            if ($running) {
                usleep(500000);
            }
        } while ($running);

        $this->applyBulkMode($index, false);

        $count = 0;
        try {
            $count = Http::get("{$this->host}/{$index}/_count")->json()['count'] ?? 0;
        } catch (\Throwable $e) {
        }
        $this->info("  Parallel reindex complete - {$index} now has {$count} docs.");
    }

    /**
     * created_at / updated_at live on the object table, not on information_object,
     * actor, term or repository, so the doc builders' $row->created_at was always
     * null and every document went in with no dates. Copy them onto the rows.
     */
    private function withObjectTimes($rows): void
    {
        $times = DB::table('object')->whereIn('id', $rows->pluck('id')->all())
            ->get(['id', 'created_at', 'updated_at'])->keyBy('id');
        foreach ($rows as $row) {
            $t = $times->get($row->id);
            $row->created_at = $row->created_at ?? $t->created_at ?? null;
            $row->updated_at = $row->updated_at ?? $t->updated_at ?? null;
        }
    }

}
