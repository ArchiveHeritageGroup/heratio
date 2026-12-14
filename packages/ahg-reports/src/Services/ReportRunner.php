<?php

/**
 * ReportRunner - turns a saved Report Builder definition into rows.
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

namespace AhgReports\Services;

use AhgCore\Services\AclService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\TenantScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A definition is {columns: [key...], filters: [{column, operator, value}],
 * sort: [{column, dir}]}, always against one ReportSourceRegistry source.
 * normalise() keeps only known keys, so whatever reaches the query is a
 * registry expression or a bound value.
 */
class ReportRunner
{
    public const MAX_FILTERS = 6;

    public const MAX_SORT = 3;

    /** Operators per column type: key => label. */
    public static function operators(): array
    {
        return [
            'contains' => __('contains'),
            'eq' => __('is'),
            'neq' => __('is not'),
            'starts' => __('starts with'),
            'gt' => __('greater than'),
            'gte' => __('at least'),
            'lt' => __('less than'),
            'lte' => __('at most'),
            'empty' => __('is empty'),
            'not_empty' => __('is not empty'),
        ];
    }

    /** @var array<string, array<string,string>> dropdown taxonomy => code => label */
    private array $labels = [];

    public function __construct(private DisclosureGate $gate)
    {
    }

    /**
     * Keep only what the source knows. Columns fall back to the source
     * defaults when none survive.
     */
    public function normalise(string $source, $def): array
    {
        $src = ReportSourceRegistry::get($source);
        $def = is_string($def) ? (json_decode($def, true) ?: []) : (array) $def;
        $cols = $src['columns'] ?? [];

        $columns = array_values(array_unique(array_filter((array) ($def['columns'] ?? []), fn ($c) => is_string($c) && isset($cols[$c]))));
        $filters = [];
        foreach (array_slice((array) ($def['filters'] ?? []), 0, 50) as $f) {
            $col = $f['column'] ?? null;
            $op = $f['operator'] ?? null;
            if (! is_string($col) || ! isset($cols[$col]) || ! is_string($op) || ! isset(self::operators()[$op])) {
                continue;
            }
            $value = trim((string) ($f['value'] ?? ''));
            if ($value === '' && ! in_array($op, ['empty', 'not_empty'], true)) {
                continue;
            }
            $filters[] = ['column' => $col, 'operator' => $op, 'value' => mb_substr($value, 0, 255)];
        }
        $sort = [];
        foreach ((array) ($def['sort'] ?? []) as $s) {
            $col = $s['column'] ?? null;
            if (is_string($col) && isset($cols[$col])) {
                $sort[] = ['column' => $col, 'dir' => ($s['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc'];
            }
        }

        return [
            'columns' => $columns ?: ($src['defaults'] ?? []),
            'filters' => array_slice($filters, 0, self::MAX_FILTERS),
            'sort' => array_slice($sort, 0, self::MAX_SORT),
        ];
    }

    /** Chosen columns as key => [label, type]. */
    public function headings(string $source, array $def): array
    {
        $cols = ReportSourceRegistry::get($source)['columns'];
        $out = [];
        foreach ($def['columns'] as $key) {
            $out[$key] = ['label' => $cols[$key][0], 'type' => $cols[$key][2], 'dropdown' => $cols[$key][3] ?? null];
        }

        return $out;
    }

    /** The query for a normalised definition, with access rules applied. */
    public function query(string $source, array $def): Builder
    {
        $src = ReportSourceRegistry::get($source);
        abort_if($src === null, 404, 'Unknown report source.');
        $cols = $src['columns'];
        $q = ($src['base'])();

        foreach ($def['filters'] as $f) {
            $this->applyFilter($q, $cols[$f['column']], $f['operator'], $f['value']);
        }
        // Before the select list: the ACL probe plucks the record id column.
        $this->applyAccess($q, $src);
        foreach ($def['columns'] as $key) {
            $q->selectRaw('('.$cols[$key][1].') as `c_'.$key.'`');
        }

        $sort = $def['sort'] ?: [['column' => $src['sort'], 'dir' => 'asc']];
        foreach ($sort as $s) {
            $q->orderByRaw('('.$cols[$s['column']][1].') '.$s['dir']);
        }
        // A stable order for paging and for equal sort values.
        $q->orderByRaw($this->firstTableId($src).' asc');

        return $q;
    }

    public function count(string $source, array $def): int
    {
        $q = $this->query($source, $def);
        $q->orders = null;

        return (int) DB::query()->fromSub($q, 'r')->count();
    }

    /** One page of formatted rows for the screen. */
    public function page(string $source, array $def, int $page, int $perPage = 50): array
    {
        $headings = $this->headings($source, $def);
        $rows = $this->query($source, $def)->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return array_map(fn ($r) => $this->formatRow($r, $headings, 'html'), $rows->all());
    }

    /**
     * Every row, lazily, as raw-typed values for an export (numbers stay
     * numbers; HTML is reduced to text).
     *
     * @return \Generator<int, array>
     */
    public function rows(string $source, array $def, ?int $limit = null): \Generator
    {
        $headings = $this->headings($source, $def);
        $q = $this->query($source, $def);
        if ($limit !== null) {
            $q->limit($limit);
        }
        foreach ($q->cursor() as $r) {
            yield $this->formatRow($r, $headings, 'export');
        }
    }

    // ── internals ───────────────────────────────────────────────────

    private function applyAccess(Builder $q, array $src): void
    {
        if ($src['record']) {
            // Records the user may not read (ACL record and repository
            // rules), then embargo, ICIP, classification, ODRL and tenant.
            AclService::excludeUnreadable($q, $src['record']);
            $this->gate->excludeRestricted($q, $src['record']);
        }
        if ($src['tenant'] && ($repo = TenantScope::getActiveRepoId()) !== null) {
            $q->where($src['tenant'], $repo);
        }
    }

    private function firstTableId(array $src): string
    {
        return $src['columns']['id'][1];
    }

    private function applyFilter(Builder $q, array $col, string $op, string $value): void
    {
        [, $expr, $type] = $col;
        $e = '('.$expr.')';
        if (in_array($type, ['date', 'datetime'], true)) {
            // Compared as text (YYYY-MM-DD sorts as dates do): MySQL refuses to
            // compare a date with '' or a typing error, which broke the report.
            // A day typed for a date with a time means that whole day.
            $e = 'LEFT(CAST('.$e.' AS CHAR), '.max(10, strlen($value)).')';
        }
        if ($op === 'empty') {
            $q->whereRaw("({$e} IS NULL OR {$e} = '')");

            return;
        }
        if ($op === 'not_empty') {
            $q->whereRaw("({$e} IS NOT NULL AND {$e} <> '')");

            return;
        }
        $value = $this->filterValue($col, $value);
        if ($type === 'bool') {
            $value = in_array(mb_strtolower($value), ['1', 'yes', 'true', 'y', mb_strtolower(__('Yes'))], true) ? '1' : '0';
        }
        $like = fn (string $v) => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
        match ($op) {
            'contains' => $q->whereRaw("{$e} LIKE ?", ['%'.$like($value).'%']),
            'starts' => $q->whereRaw("{$e} LIKE ?", [$like($value).'%']),
            'neq' => $q->whereRaw("({$e} IS NULL OR {$e} <> ?)", [$value]),
            'gt', 'gte', 'lt', 'lte' => $q->whereRaw("{$e} ".['gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='][$op].' ?', [$value]),
            default => $q->whereRaw("{$e} = ?", [$value]),
        };
    }

    /** A dropdown column filters on its code; accept the label as typed too. */
    private function filterValue(array $col, string $value): string
    {
        if (! isset($col[3])) {
            return in_array($col[2], ['number', 'money'], true) && is_numeric(str_replace([' ', ','], '', $value))
                ? str_replace([' ', ','], '', $value) : $value;
        }
        foreach ($this->dropdown($col[3]) as $code => $label) {
            if (mb_strtolower($label) === mb_strtolower($value)) {
                return (string) $code;
            }
        }

        return $value;
    }

    private function formatRow(object $r, array $headings, string $mode): array
    {
        $cols = [];
        foreach ($headings as $key => $h) {
            $cols[$key] = $this->formatValue($r->{'c_'.$key} ?? null, $h, $mode);
        }

        return $cols;
    }

    private function formatValue($v, array $h, string $mode)
    {
        if ($v === null || $v === '') {
            return null;
        }

        return match ($h['type']) {
            'number' => is_numeric($v) ? $v + 0 : $v,
            'money' => is_numeric($v) ? ($mode === 'html' ? number_format((float) $v, 2) : round((float) $v, 2)) : $v,
            'bool' => (int) $v ? __('Yes') : __('No'),
            'date' => substr((string) $v, 0, 10),
            'datetime' => substr((string) $v, 0, 16),
            'longtext' => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
            default => $h['dropdown'] ? $this->label($h['dropdown'], (string) $v) : (string) $v,
        };
    }

    private function label(string $taxonomy, string $code): string
    {
        $labels = $this->dropdown($taxonomy);

        return $labels[$code] ?? ucfirst(str_replace('_', ' ', $code));
    }

    private function dropdown(string $taxonomy): array
    {
        return $this->labels[$taxonomy] ??= DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)
            ->where(fn ($w) => $w->where('is_active', 1)->orWhereNull('is_active'))
            ->pluck('label', 'code')->all();
    }
}
