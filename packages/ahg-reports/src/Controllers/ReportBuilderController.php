<?php

/**
 * ReportBuilderController - Controller for Heratio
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

namespace AhgReports\Controllers;

use AhgCore\Services\AclService;
use AhgReports\Services\ReportExporter;
use AhgReports\Services\ReportRunner;
use AhgReports\Services\ReportSourceRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The Report Builder: a saved report is a data source (ReportSourceRegistry)
 * plus a definition of columns, filters and sort, kept in
 * ahg_report.query_definition. ReportRunner turns it into rows with the
 * ACL, disclosure and tenant rules applied; ReportExporter writes CSV, Excel
 * and PDF.
 *
 * A private report is visible to its author and administrators; a shared or
 * public one to every user who may open the builder. Only the author or an
 * administrator may change or delete it.
 */
class ReportBuilderController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private ReportRunner $runner, private ReportExporter $exporter)
    {
    }

    public function index()
    {
        $reports = DB::table('ahg_report')->orderBy('category')->orderByDesc('updated_at')->get()
            ->filter(fn ($r) => $this->canRead($r))->values();
        $labels = array_map(fn ($o) => $o[0], ReportSourceRegistry::options());
        $statistics = [
            'total_reports' => $reports->count(),
            'by_source' => $reports->groupBy('data_source')->map->count()->toArray(),
        ];
        $groupedReports = $reports->groupBy(fn ($r) => $r->category ?: 'General')->toArray();

        return view('ahg-reports::report-builder.index', compact('reports', 'statistics', 'groupedReports', 'labels'));
    }

    public function create(Request $request)
    {
        $source = ReportSourceRegistry::has((string) $request->query('source')) ? (string) $request->query('source') : 'gallery_artwork';

        return view('ahg-reports::report-builder.create', $this->formData(null, $source, null));
    }

    public function store(Request $request)
    {
        [$fields, $source, $def] = $this->validated($request);
        $id = DB::table('ahg_report')->insertGetId($fields + [
            'data_source' => $source,
            'query_definition' => json_encode($def),
            'status' => 'draft',
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('reports.builder.view', $id)->with('success', __('Report saved.'));
    }

    public function edit(int $id)
    {
        $report = $this->report($id, true);
        $source = ReportSourceRegistry::has((string) $report->data_source) ? $report->data_source : 'gallery_artwork';

        return view('ahg-reports::report-builder.edit', $this->formData($report, $source, $this->definition($report, $source)));
    }

    public function update(Request $request, int $id)
    {
        $this->report($id, true);
        [$fields, $source, $def] = $this->validated($request);
        DB::table('ahg_report')->where('id', $id)->update($fields + [
            'data_source' => $source,
            'query_definition' => json_encode($def),
            'updated_at' => now(),
        ]);

        return redirect()->route('reports.builder.view', $id)->with('success', __('Report updated.'));
    }

    /** Run the report and show a page of results. */
    public function view(Request $request, int $id)
    {
        $report = $this->report($id);
        $source = (string) $report->data_source;
        if (! ReportSourceRegistry::has($source)) {
            return redirect()->route('reports.builder.edit', $id)
                ->with('error', __('This report has no data source the builder knows. Choose one and save it again.'));
        }
        $def = $this->definition($report, $source);
        $page = max(1, (int) $request->query('page', 1));
        $headings = $this->runner->headings($source, $def);
        $rows = [];
        $total = 0;
        $error = null;
        try {
            $total = $this->runner->count($source, $def);
            $rows = $this->runner->page($source, $def, $page, self::PER_PAGE);
        } catch (\Throwable $e) {
            Log::warning('Report builder run failed', ['report' => $id, 'error' => $e->getMessage()]);
            $error = __('The report could not be run. Check its filters and try again.');
        }
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($rows, $total, self::PER_PAGE, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('ahg-reports::report-builder.view', [
            'report' => $report,
            'sourceLabel' => ReportSourceRegistry::options()[$source][0],
            'headings' => $headings,
            'rows' => $rows,
            'paginator' => $paginator,
            'total' => $total,
            'error' => $error,
            'summary' => $this->summary($source, $def),
            'canWrite' => $this->canWrite($report),
        ]);
    }

    public function preview(Request $request, int $id)
    {
        return $this->view($request, $id);
    }

    public function query(int $id)
    {
        return redirect()->route('reports.builder.edit', $id);
    }

    /** Download the report: csv, xlsx or pdf from the route segment; json is the definition. */
    public function export(int $id, string $format)
    {
        $report = $this->report($id);
        $format = strtolower($format);
        abort_unless(in_array($format, ['csv', 'xlsx', 'pdf', 'json'], true), 404);
        $source = (string) $report->data_source;
        abort_unless(ReportSourceRegistry::has($source), 404, 'This report has no data source.');
        $def = $this->definition($report, $source);

        if ($format === 'json') {
            return response()->json([
                'name' => $report->name, 'description' => $report->description, 'category' => $report->category,
                'data_source' => $source, 'query_definition' => $def,
            ])->header('Content-Disposition', 'attachment; filename="report-'.$id.'.json"');
        }

        $total = $format === 'pdf' ? $this->runner->count($source, $def) : null;
        $limit = $format === 'pdf' ? ReportExporter::PDF_ROW_LIMIT : null;

        return $this->exporter->download($format, (string) $report->name, $this->runner->headings($source, $def),
            $this->runner->rows($source, $def, $limit), $total);
    }

    public function cloneReport(int $id)
    {
        $report = $this->report($id);
        $newId = DB::table('ahg_report')->insertGetId([
            'name' => mb_substr($report->name.' ('.__('Copy').')', 0, 255),
            'description' => $report->description,
            'data_source' => $report->data_source,
            'category' => $report->category,
            'query_definition' => $report->query_definition,
            'status' => 'draft',
            'is_public' => 0,
            'is_shared' => 0,
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('reports.builder.edit', $newId)->with('success', __('Report copied.'));
    }

    // Pages that the builder does not offer yet go back to the report,
    // instead of showing a placeholder.

    public function schedule(int $id)
    {
        return $this->notOffered($id, __('Scheduled reports are not available yet. Download the report instead.'));
    }

    public function scheduleStore(Request $request, int $id)
    {
        return $this->schedule($id);
    }

    public function share(int $id)
    {
        return $this->notOffered($id, __('Set who can see this report under Visibility when you edit it.'));
    }

    public function history(int $id)
    {
        return $this->notOffered($id, __('Run history is not kept yet.'));
    }

    public function widget(int $id)
    {
        return $this->notOffered($id, __('Dashboard widgets are not available yet.'));
    }

    public function archive()
    {
        return redirect()->route('reports.builder.index');
    }

    // ── API (JSON) ──────────────────────────────────────────────────

    public function apiDelete(Request $request, int $id)
    {
        $this->report($id, true);
        DB::table('ahg_report')->where('id', $id)->delete();

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('reports.builder.index')->with('success', __('Report deleted.'));
    }

    /** Create or update a report from JSON: name, data_source, query_definition {columns, filters, sort}. */
    public function apiSave(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'data_source' => 'required|string|in:'.implode(',', array_keys(ReportSourceRegistry::options())),
            'id' => 'nullable|integer',
        ]);
        $source = (string) $request->input('data_source');
        $fields = [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'category' => $request->input('category', 'General'),
            'data_source' => $source,
            'query_definition' => json_encode($this->runner->normalise($source, $request->input('query_definition', []))),
            'is_public' => $request->boolean('is_public') ? 1 : 0,
            'is_shared' => $request->boolean('is_shared') ? 1 : 0,
            'updated_at' => now(),
        ];
        $id = (int) $request->input('id');
        if ($id) {
            $this->report($id, true);
            DB::table('ahg_report')->where('id', $id)->update($fields);
        } else {
            $id = DB::table('ahg_report')->insertGetId($fields + ['status' => 'draft', 'created_by' => auth()->id(), 'created_at' => now()]);
        }

        return response()->json(['success' => true, 'id' => $id]);
    }

    /** Rows of a saved report: {id, page?}. */
    public function apiData(Request $request)
    {
        $request->validate(['id' => 'required|integer', 'page' => 'nullable|integer|min:1']);
        $report = $this->report((int) $request->input('id'));
        $source = (string) $report->data_source;
        abort_unless(ReportSourceRegistry::has($source), 422, 'This report has no data source.');
        $def = $this->definition($report, $source);
        $page = (int) $request->input('page', 1);

        return response()->json([
            'success' => true,
            'columns' => array_map(fn ($h) => $h['label'], $this->runner->headings($source, $def)),
            'rows' => $this->runner->page($source, $def, $page, self::PER_PAGE),
            'total' => $this->runner->count($source, $def),
            'page' => $page,
        ]);
    }

    /** Columns a source offers: key => {label, type}. */
    public function apiColumns(string $source)
    {
        $src = ReportSourceRegistry::get($source);
        if (! $src) {
            return response()->json(['success' => false, 'error' => 'Unknown data source'], 404);
        }

        return response()->json([
            'success' => true,
            'source' => $source,
            'columns' => array_map(fn ($c) => ['label' => $c[0], 'type' => $c[2]], $src['columns']),
            'defaults' => $src['defaults'],
        ]);
    }

    // ── internals ───────────────────────────────────────────────────

    private function report(int $id, bool $write = false): object
    {
        $report = DB::table('ahg_report')->where('id', $id)->first();
        abort_if(! $report, 404, 'Report not found');
        abort_unless($write ? $this->canWrite($report) : $this->canRead($report), 403);

        return $report;
    }

    private function canWrite(object $report): bool
    {
        return AclService::isAdministrator() || $report->created_by === null || (int) $report->created_by === (int) auth()->id();
    }

    private function canRead(object $report): bool
    {
        return $this->canWrite($report) || (int) $report->is_shared === 1 || (int) $report->is_public === 1;
    }

    private function definition(object $report, string $source): array
    {
        return $this->runner->normalise($source, $report->query_definition ?? []);
    }

    /** @return array{0: array, 1: string, 2: array} [fields, source, definition] */
    private function validated(Request $request): array
    {
        $sources = array_keys(ReportSourceRegistry::options());
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'category' => 'nullable|string|max:255',
            'visibility' => 'nullable|in:'.implode(',', array_keys(self::visibilityOptions())),
            'data_source' => 'required|string|in:'.implode(',', $sources),
        ]);
        $source = (string) $request->input('data_source');
        $request->validate([
            "def.{$source}.columns" => 'required|array|min:1',
        ], ["def.{$source}.columns.required" => __('Choose at least one column.')]);

        $in = (array) $request->input("def.{$source}", []);
        $columns = array_values((array) ($in['columns'] ?? []));
        $position = (array) ($in['position'] ?? []);
        $order = array_flip($columns);
        usort($columns, fn ($a, $b) => [(int) ($position[$a] ?? 999), $order[$a]] <=> [(int) ($position[$b] ?? 999), $order[$b]]);
        $def = $this->runner->normalise($source, [
            'columns' => $columns,
            'filters' => array_values((array) ($in['filters'] ?? [])),
            'sort' => array_values((array) ($in['sort'] ?? [])),
        ]);
        $visibility = $request->input('visibility', 'private');
        $fields = [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'category' => $request->input('category') ?: 'General',
            'is_public' => $visibility === 'public' ? 1 : 0,
            'is_shared' => $visibility === 'shared' ? 1 : 0,
        ];

        return [$fields, $source, $def];
    }

    private function formData(?object $report, string $source, ?array $def): array
    {
        $sources = [];
        foreach (ReportSourceRegistry::options() as $key => [$label, $description]) {
            $src = ReportSourceRegistry::get($key);
            $sources[$key] = [
                'label' => $label,
                'description' => $description,
                'columns' => array_map(fn ($c) => ['label' => $c[0], 'type' => $c[2]], $src['columns']),
                'defaults' => $src['defaults'],
            ];
        }

        return [
            'report' => $report,
            'source' => $source,
            'def' => $def,
            'sources' => $sources,
            'operators' => ReportRunner::operators(),
            'categoryOptions' => \AhgCore\Support\DropdownOptions::resolve('report_category', []),
            'visibilityOptions' => self::visibilityOptions(),
            'maxFilters' => ReportRunner::MAX_FILTERS,
            'maxSort' => ReportRunner::MAX_SORT,
        ];
    }

    /**
     * Who may see a report. The labels and order come from the Dropdown
     * Manager (report_visibility); only the three codes the builder acts on
     * are offered, and a code switched off there is not.
     *
     * @return array<string,string>
     */
    public static function visibilityOptions(): array
    {
        $known = ['private' => __('Private - only me and administrators'), 'shared' => __('Shared - all report users'), 'public' => __('Public - all report users')];
        $managed = \AhgCore\Support\DropdownOptions::resolve('report_visibility', []);
        if ($managed === []) {
            return $known;
        }

        return array_intersect_key($managed, $known) ?: $known;
    }

    /** Filters and sort in words, for the report page. */
    private function summary(string $source, array $def): array
    {
        $cols = ReportSourceRegistry::get($source)['columns'];
        $ops = ReportRunner::operators();

        return [
            'filters' => array_map(fn ($f) => $cols[$f['column']][0].' '.$ops[$f['operator']].(in_array($f['operator'], ['empty', 'not_empty'], true) ? '' : ' "'.$f['value'].'"'), $def['filters']),
            'sort' => array_map(fn ($s) => $cols[$s['column']][0].' ('.($s['dir'] === 'desc' ? __('descending') : __('ascending')).')', $def['sort']),
        ];
    }

    private function notOffered(int $id, string $message)
    {
        $this->report($id);

        return redirect()->route('reports.builder.view', $id)->with('info', $message);
    }
}
