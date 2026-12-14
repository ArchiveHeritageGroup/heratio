<?php

/**
 * IngestRowValidator - the Validate and Preview steps of the ingest wizard.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

/**
 * Checks each staged row, records its problems in ingest_validation (shown
 * per row on the Validate and Preview steps) and sets is_valid, which is
 * what the commit takes. Moved out of IngestService (7 Dec 2026).
 */
class IngestRowValidator
{
    public function __construct(private IngestService $ingest) {}

    public function validate(int $sessionId): array
    {
        // Check the rows, with grid entry's rules (title required, a known level,
        // ISO start/end dates, end not before start), record the problems and set
        // is_valid. Uploaded rows are stored with is_valid=0 and nothing ever
        // checked them, so the commit, which takes only valid rows, created
        // nothing: "Commit complete: 0 IO(s), 0 error(s)" (10 Nov 2026).
        // A gallery or museum session checks its rows with the sector rules
        // (title and a unique object number required, dates, value) and names
        // the fields by their labels.
        $grid = new GridEntryService($this->ingest);
        // A file may name its levels in English whatever the user's own language.
        $levels = array_values(array_unique([...$grid->levelNames(app()->getLocale()), ...$grid->levelNames('en')]));
        $session = $this->ingest->getSession($sessionId) ?? (object) [];
        $accession = IngestFields::isAccession($session);
        $sector = $accession ? null : SectorImportFields::sectorOf($session);
        $labels = IngestFields::labels($session);
        $loops = ($session->parent_placement ?? '') === 'csv_hierarchy' ? IngestRowOrder::problems($sessionId) : [];
        $seen = [];
        DB::table('ingest_validation')->where('session_id', $sessionId)->delete();
        $rows = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->whereNull('created_atom_id')
            ->orderBy('row_number')->get(['id', 'row_number', 'title', 'level_of_description', 'data', 'enriched_data', 'digital_object_path']);
        foreach ($rows as $row) {
            $f = json_decode((string) ($row->enriched_data ?: $row->data), true) ?: [];
            $problems = match (true) {
                $accession => (new IngestAccessionWriter)->validate($f + ['title' => $row->title], (int) $row->row_number, $seen),
                $sector !== null => (new SectorRecordWriter)->validate($f, $sector, (int) $row->row_number, $seen),
                default => $this->archivalRowProblems($grid, $levels, $f, $row),
            };
            if (isset($loops[$row->row_number])) {
                $problems['parentId'] = $loops[$row->row_number];
            }
            foreach ($problems as $field => $message) {
                DB::table('ingest_validation')->insert([
                    'session_id' => $sessionId, 'row_number' => $row->row_number, 'severity' => 'error',
                    'field_name' => $labels[$field] ?? $field, 'message' => $message, 'created_at' => now(),
                ]);
            }
            foreach ($this->warnings($f, $row, $session) as $field => $message) {
                DB::table('ingest_validation')->insert([
                    'session_id' => $sessionId, 'row_number' => $row->row_number, 'severity' => 'warning',
                    'field_name' => $labels[$field] ?? $field, 'message' => $message, 'created_at' => now(),
                ]);
            }
            DB::table('ingest_row')->where('id', $row->id)->update(['is_valid' => $problems ? 0 : 1]);
        }

        return $this->stats($sessionId);
    }

    /** The counts on the Validate step. */
    public function stats(int $sessionId): array
    {
        $total = DB::table('ingest_row')->where('session_id', $sessionId)->count();
        $excluded = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 1)->count();
        $errors = DB::table('ingest_validation')->where('session_id', $sessionId)->where('severity', 'error')->count();

        return [
            'total' => $total,
            'excluded' => $excluded,
            'valid' => DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->where('is_valid', 1)->count(),
            'errors' => $errors,
            'warnings' => DB::table('ingest_validation')->where('session_id', $sessionId)->where('severity', 'warning')->count(),
        ];
    }

    /** Things that do not stop the row but would be left out: a file that cannot be read, an unknown repository. */
    private function warnings(array $f, object $row, object $session): array
    {
        $w = [];
        $path = trim((string) ($row->digital_object_path ?: ($f['digitalObjectPath'] ?? $f['digital_object_path'] ?? '')));
        if ($path !== '' && ($problem = IngestPaths::file($path, $session)[1])) {
            $w['digitalObjectPath'] = $problem.' '.__('The record will be created without it.');
        }
        $repository = trim((string) ($f['repository'] ?? ''));
        if ($repository !== '' && ! IngestFields::repositoryId($repository)) {
            $w['repository'] = __('There is no repository named ":name"; the one chosen on the Configure step is used.', ['name' => $repository]);
        }

        return $w;
    }

    /** Grid entry's rules for an archival row: title required, a known level, ISO start/end dates. */
    private function archivalRowProblems(GridEntryService $grid, array $levels, array $f, object $row): array
    {
        $first = fn (string ...$keys) => trim(explode('|', (string) (collect($keys)->map(fn ($k) => $f[$k] ?? null)->first(fn ($v) => $v !== null && $v !== '') ?? ''))[0]);
        $check = [[
            'identifier' => $first('identifier'),
            'title' => $first('title', 'Title') ?: trim((string) $row->title),
            'levelOfDescription' => $first('levelOfDescription', 'level_of_description') ?: trim((string) $row->level_of_description),
            'creationDatesStart' => $first('creationDatesStart', 'eventStartDates'),
            'creationDatesEnd' => $first('creationDatesEnd', 'eventEndDates'),
        ]];

        return $grid->validate($check, $levels)[0] ?? [];
    }

    private function ready(int $sessionId)
    {
        $rows = fn () => DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->where('is_valid', 1);
        $left = $rows()->whereNull('created_atom_id')->whereNull('created_accession_id');

        // After a commit only the rows still to come count; a finished import shows them all.
        return $left->clone()->exists() ? $left : $rows();
    }

    public function readyCount(int $sessionId): int
    {
        return $this->ready($sessionId)->count();
    }

    /** Files the ready rows will bring in: those a warning was not given for. */
    public function fileCount(int $sessionId): int
    {
        $unread = DB::table('ingest_validation')->where('session_id', $sessionId)->where('severity', 'warning')
            ->where('field_name', IngestFields::labels($this->ingest->getSession($sessionId) ?? (object) [])['digitalObjectPath'] ?? 'digitalObjectPath')->pluck('row_number');

        return $this->ready($sessionId)->whereNotIn('row_number', $unread)
            ->where(fn ($q) => $q->where('digital_object_path', '!=', '')
                ->orWhereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(enriched_data, '$.digitalObjectPath')), '') NOT IN ('', 'null')"))->count();
    }

    /** The rows as the records will nest, for the Hierarchy Preview; flat unless the file gives the hierarchy. */
    public function tree(int $sessionId, int $limit = 1000): array
    {
        $session = $this->ingest->getSession($sessionId);
        $nested = ($session->parent_placement ?? '') === 'csv_hierarchy' && ! IngestFields::isAccession($session);
        $rows = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->orderBy('row_number')->limit($limit)
            ->get(['id', 'row_number', 'title', 'level_of_description', 'legacy_id', 'parent_id_ref', 'is_valid', 'digital_object_path']);
        $ids = array_flip($rows->pluck('legacy_id')->filter(fn ($v) => (string) $v !== '')->all());
        $children = $rows->groupBy(fn ($r) => $nested && isset($ids[(string) $r->parent_id_ref]) ? 'p'.$r->parent_id_ref : 'top');
        $build = function (string $key, int $depth) use (&$build, $children, $nested): array {
            return collect($children[$key] ?? [])->map(fn ($r) => [
                'row_number' => (int) $r->row_number, 'title' => (string) $r->title, 'level' => $r->level_of_description,
                'is_valid' => (bool) $r->is_valid, 'has_do' => (string) $r->digital_object_path !== '',
                'children' => $nested && $depth < 50 && (string) $r->legacy_id !== '' ? $build('p'.$r->legacy_id, $depth + 1) : [],
            ])->all();
        };

        return $build('top', 0);
    }

    /** Up to $limit rows for the Preview step: the mapped values and the problems validation found. */
    public function previewRows(int $sessionId, int $limit = 200): array
    {
        $problems = DB::table('ingest_validation')->where('session_id', $sessionId)->orderBy('id')->get()->groupBy('row_number');

        return DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)
            ->orderBy('row_number')->limit($limit)->get()
            ->map(fn ($r) => (object) [
                'row_number' => (int) $r->row_number,
                'valid' => (bool) $r->is_valid,
                'fields' => json_decode((string) ($r->enriched_data ?: $r->data), true) ?: [],
                'title' => (string) $r->title,
                'problems' => collect($problems[$r->row_number] ?? [])->map(fn ($p) => $p->field_name.': '.$p->message)->all(),
            ])->all();
    }
}
