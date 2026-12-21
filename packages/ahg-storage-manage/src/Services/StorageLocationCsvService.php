<?php

/**
 * StorageLocationCsvService - storage locations from and to a CSV file (heratio#1819).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * Licensed under the GNU Affero General Public License v3.0 or later. This
 * file is part of Heratio. See <https://www.gnu.org/licenses/> for details.
 */

namespace AhgStorageManage\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One row is one location. parentId points at the legacyId of another row in
 * the same file, in any order; parentName points at a location by its name, in
 * the file or already in the tree. A location that is already there (same
 * parent, type and name) is left as it is, so a file can be loaded again after
 * rows were added to it. Any fault in the file means nothing is saved.
 */
class StorageLocationCsvService
{
    public const COLUMNS = ['legacyId', 'parentId', 'parentName', 'name', 'description', 'locationType', 'capacityValue', 'capacityUnit', 'notes'];

    /** Accepted without a warning, but not stored: locations are not translated. */
    private const UNUSED = ['culture'];

    /** Rows the web form takes in one go: about half a minute, and php-fpm stops a request at 90 s. The command has no limit. */
    public const WEB_LIMIT = 3000;

    private const MAX_ERRORS = 50;

    private array $rows = [];

    private array $errors = [];

    public function __construct(private StorageLocationService $locations = new StorageLocationService) {}

    /**
     * @return array{rows:int, created:string[], existing:int, errors:string[], ignored:string[], saved:bool}
     */
    public function import(string $path, bool $save, ?int $limit = null): array
    {
        $this->rows = $this->errors = [];
        $ignored = $this->read($path, $limit);
        $report = ['rows' => count($this->rows), 'created' => [], 'existing' => 0, 'errors' => [], 'ignored' => $ignored, 'saved' => false];

        if ($this->errors === []) {
            $this->clean();
            $order = $this->errors === [] ? $this->parentsFirst() : [];
        }
        if ($this->errors === []) {
            // The check runs the real thing and rolls it back, so it cannot disagree with the import.
            DB::beginTransaction();
            try {
                [$report['created'], $report['existing']] = $this->write($order);
                $this->errors === [] && $save ? DB::commit() : DB::rollBack();
                $report['saved'] = $this->errors === [] && $save;
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }
        $report['errors'] = array_slice($this->errors, 0, self::MAX_ERRORS);
        if (($more = count($this->errors) - self::MAX_ERRORS) > 0) {
            $report['errors'][] = __(':count more problems are not shown.', ['count' => $more]);
        }

        return $report;
    }

    /** Every location, parents before children, in the columns import() reads. */
    public function export(): \Generator
    {
        yield self::COLUMNS;
        $names = [];
        foreach (DB::table('ahg_storage_location')->orderBy('level')->orderBy('name')->orderBy('id')->cursor() as $l) {
            $names[$l->id] = $l->name;
            yield array_map([self::class, 'forSpreadsheet'], [
                (string) $l->id, (string) $l->parent_id, $l->parent_id === null ? '' : ($names[$l->parent_id] ?? ''), $l->name,
                (string) $l->description, (string) $l->location_type,
                $l->capacity_value === null ? '' : rtrim(rtrim((string) $l->capacity_value, '0'), '.'), (string) $l->capacity_unit, (string) $l->notes,
            ]);
        }
    }

    /** A spreadsheet runs a cell that starts like a formula; the apostrophe stops it and value() takes it off again. */
    private static function forSpreadsheet(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private static function value(string $value): string
    {
        return trim(preg_replace("/^'(?=[=+\\-@])/", '', trim($value)));
    }

    private function fail(int $line, string $message): void
    {
        $this->errors[] = __('Row :line: :message', ['line' => $line, 'message' => $message]);
    }

    /** Fill $rows, keyed by the row number a spreadsheet shows. Returns the headings it does not know. */
    private function read(string $path, ?int $limit): array
    {
        $text = (string) file_get_contents($path);
        $text = str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $this->errors[] = __('This file is not UTF-8. Save it again as "CSV UTF-8" and retry.');

            return [];
        }
        $file = fopen('php://temp', 'r+');
        fwrite($file, $text);
        rewind($file);
        $first = (string) strtok($text, "\r\n");
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $known = [];
        foreach ([...self::COLUMNS, ...self::UNUSED] as $column) {
            $known[strtolower($column)] = $column;
        }
        $head = $ignored = [];
        foreach (fgetcsv($file, null, $separator, '"', '') ?: [] as $i => $name) {
            $key = strtolower(preg_replace('/[\s_]+/', '', (string) $name));
            if (isset($known[$key])) {
                $head[$i] = $known[$key];
            } elseif ($key !== '') {
                $ignored[] = (string) $name;
            }
        }
        foreach (['name', 'locationType'] as $column) {
            if (! in_array($column, $head, true)) {
                $this->errors[] = __('The file has no ":column" column.', ['column' => $column]);
            }
        }
        for ($line = 2; $this->errors === [] && ($cells = fgetcsv($file, null, $separator, '"', '')) !== false; $line++) {
            $row = array_fill_keys(self::COLUMNS, '');
            foreach ($head as $i => $column) {
                $row[$column] = self::value((string) ($cells[$i] ?? ''));
            }
            if (implode('', $row) !== '') {
                $this->rows[$line] = $row;
            }
            if ($limit !== null && count($this->rows) > $limit) {
                $this->errors[] = __('The file has more than :limit rows. Split it, or ask your administrator to load it from the command line.', ['limit' => $limit]);
            }
        }
        fclose($file);
        if ($this->errors === [] && $this->rows === []) {
            $this->errors[] = __('The file has no rows to import.');
        }

        return $ignored;
    }

    /** Types and units by code or label; everything a row can be told on its own. */
    private function clean(): void
    {
        $codes = function (array $options): array {
            $by = [];
            foreach ($options as $code => $label) {
                $by[mb_strtolower($label)] = $by[mb_strtolower((string) $code)] = (string) $code;
            }

            return $by;
        };
        $types = $codes($this->locations->types());
        $units = $codes($this->locations->options(StorageLocationService::UNIT_TAXONOMY));
        $ids = [];

        foreach ($this->rows as $line => &$row) {
            if ($row['name'] === '' || mb_strlen($row['name']) > 255) {
                $this->fail($line, __('The name is missing or longer than 255 characters.'));
            }
            $type = $types[mb_strtolower($row['locationType'])] ?? null;
            if ($type === null) {
                $this->fail($line, __('":value" is not a location type. Use one of: :list.', ['value' => $row['locationType'], 'list' => implode(', ', $this->locations->types())]));
            }
            $row['locationType'] = (string) $type;
            if ($row['capacityValue'] !== '' && ! preg_match('/^\d{1,8}([.]\d{1,2})?$/', $row['capacityValue'])) {
                $this->fail($line, __('The capacity ":value" is not a number such as 40 or 12.5.', ['value' => $row['capacityValue']]));
            }
            if ($row['capacityUnit'] !== '') {
                $unit = $units[mb_strtolower($row['capacityUnit'])] ?? null;
                if ($unit === null) {
                    $this->fail($line, __('":value" is not a capacity unit. Use one of: :list.', ['value' => $row['capacityUnit'], 'list' => implode(', ', $this->locations->options(StorageLocationService::UNIT_TAXONOMY))]));
                }
                $row['capacityUnit'] = (string) $unit;
            }
            if ($row['legacyId'] !== '') {
                if (isset($ids[$row['legacyId']])) {
                    $this->fail($line, __('The legacyId ":value" is already used in row :other.', ['value' => $row['legacyId'], 'other' => $ids[$row['legacyId']]]));
                }
                $ids[$row['legacyId']] ??= $line;
            }
        }
        unset($row);
        $this->findParents($ids);
    }

    /** Set parentLine (a row in this file) or parentDb (a location already there) on each row. */
    private function findParents(array $ids): void
    {
        $inFile = [];
        foreach ($this->rows as $line => $row) {
            $inFile[mb_strtolower($row['name'])][] = $line;
        }
        $inTree = [];
        foreach (DB::table('ahg_storage_location')->get(['id', 'name']) as $l) {
            $inTree[mb_strtolower(trim($l->name))][] = (int) $l->id;
        }
        foreach ($this->rows as $line => &$row) {
            $row['parentLine'] = $row['parentDb'] = null;
            if ($row['parentId'] !== '') {
                $row['parentLine'] = $ids[$row['parentId']] ?? null;
                if ($row['parentLine'] === null) {
                    $this->fail($line, __('No row in this file has the legacyId ":value". To use a location that is already in the system, leave parentId empty and fill in parentName.', ['value' => $row['parentId']]));
                }
            } elseif ($row['parentName'] !== '') {
                $key = mb_strtolower($row['parentName']);
                // The file first: a building listed here that also exists is the same place.
                $lines = $inFile[$key] ?? [];
                $found = $lines ?: ($inTree[$key] ?? []);
                if (count($found) !== 1) {
                    $this->fail($line, $found === []
                        ? __('There is no location called ":value".', ['value' => $row['parentName']])
                        : __('More than one location is called ":value". Use legacyId and parentId instead.', ['value' => $row['parentName']]));
                } else {
                    $row[$lines ? 'parentLine' : 'parentDb'] = $found[0];
                }
            }
        }
    }

    /** Row numbers with every parent before its children; a loop is a fault. */
    private function parentsFirst(): array
    {
        $children = $order = [];
        foreach ($this->rows as $line => $row) {
            $children[$row['parentLine'] ?? 0][] = $line;
        }
        $queue = $children[0] ?? [];
        while (($line = array_shift($queue)) !== null) {
            $order[] = $line;
            array_push($queue, ...($children[$line] ?? []));
        }
        foreach (array_diff(array_keys($this->rows), $order) as $line) {
            $this->fail($line, __('This location is inside itself: follow its parents and you come back to it.'));
        }

        return $order;
    }

    /** @return array{0: string[], 1: int} names created, number already there */
    private function write(array $order): array
    {
        $id = $created = [];
        $existing = 0;
        foreach ($order as $line) {
            $row = $this->rows[$line];
            $parent = $row['parentLine'] !== null ? ($id[$row['parentLine']] ?? null) : $row['parentDb'];
            if ($row['parentLine'] !== null && $parent === null) {
                continue;   // its parent failed and is reported there
            }
            $id[$line] = $this->locations->findChild($parent, $row['locationType'], $row['name']);
            if ($id[$line] !== null) {
                $existing++;

                continue;
            }
            try {
                $id[$line] = $this->locations->create([
                    'name' => $row['name'], 'location_type' => $row['locationType'], 'parent_id' => $parent,
                    'description' => $row['description'] ?: null, 'notes' => $row['notes'] ?: null,
                    'capacity_value' => $row['capacityValue'] === '' ? null : $row['capacityValue'], 'capacity_unit' => $row['capacityUnit'] ?: null,
                ]);
                $created[] = $row['name'];
            } catch (RuntimeException $e) {
                $this->fail($line, $e->getMessage());
            }
        }

        return [$created, $existing];
    }
}
