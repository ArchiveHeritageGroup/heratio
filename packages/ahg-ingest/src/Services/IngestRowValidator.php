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
        $levels = $grid->levelNames(app()->getLocale());
        $sector = SectorImportFields::sectorOf($this->ingest->getSession($sessionId) ?? (object) []);
        $labels = $sector ? SectorImportFields::labels($sector) : [];
        $seen = [];
        DB::table('ingest_validation')->where('session_id', $sessionId)->where('severity', 'error')->delete();
        $rows = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->whereNull('created_atom_id')
            ->orderBy('row_number')->get(['id', 'row_number', 'title', 'level_of_description', 'data', 'enriched_data']);
        foreach ($rows as $row) {
            $f = json_decode((string) ($row->enriched_data ?: $row->data), true) ?: [];
            $problems = $sector
                ? (new SectorRecordWriter)->validate($f, $sector, (int) $row->row_number, $seen)
                : $this->archivalRowProblems($grid, $levels, $f, $row);
            foreach ($problems as $field => $message) {
                DB::table('ingest_validation')->insert([
                    'session_id' => $sessionId, 'row_number' => $row->row_number, 'severity' => 'error',
                    'field_name' => $labels[$field] ?? $field, 'message' => $message, 'created_at' => now(),
                ]);
            }
            DB::table('ingest_row')->where('id', $row->id)->update(['is_valid' => $problems ? 0 : 1]);
        }

        $total = DB::table('ingest_row')->where('session_id', $sessionId)->count();
        $excluded = DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 1)->count();
        $errors = DB::table('ingest_validation')->where('session_id', $sessionId)->count();

        return [
            'total' => $total,
            'excluded' => $excluded,
            'valid' => DB::table('ingest_row')->where('session_id', $sessionId)->where('is_excluded', 0)->where('is_valid', 1)->count(),
            'errors' => $errors,
        ];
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
                'problems' => collect($problems[$r->row_number] ?? [])->map(fn ($p) => $p->field_name.': '.$p->message)->all(),
            ])->all();
    }
}
