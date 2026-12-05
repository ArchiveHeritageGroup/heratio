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

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

class ReportBuilderController extends Controller
{
    /**
     * Report Builder dashboard - lists all custom reports grouped by category.
     */
    public function index()
    {
        $reports = collect();
        $statistics = ['total_reports' => 0, 'by_source' => []];
        $groupedReports = [];

        try {
            if (Schema::hasTable('ahg_report')) {
                $reports = DB::table('ahg_report')
                    ->orderBy('category')
                    ->orderByDesc('updated_at')
                    ->get();

                $statistics['total_reports'] = $reports->count();
                $statistics['by_source'] = $reports->groupBy('data_source')
                    ->map->count()
                    ->toArray();

                $groupedReports = $reports->groupBy('category')->toArray();
            }
        } catch (\Exception $e) {
            // Table may not exist yet
        }

        return view('ahg-reports::report-builder.index', compact('reports', 'statistics', 'groupedReports'));
    }

    /**
     * Create report form.
     */
    public function create()
    {
        return view('ahg-reports::report-builder.create', [
            'categoryOptions' => \AhgCore\Support\DropdownOptions::resolve('report_category', []),
        ]);
    }

    /**
     * Store a new report.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'data_source' => 'required|string',
        ]);

        try {
            if (Schema::hasTable('ahg_report')) {
                DB::table('ahg_report')->insert([
                    'name' => $request->input('name'),
                    'description' => $request->input('description'),
                    'data_source' => $request->input('data_source'),
                    'category' => $request->input('category', 'General'),
                    'status' => 'draft',
                    'is_public' => $request->input('visibility') === 'public' ? 1 : 0,
                    'is_shared' => $request->input('visibility') === 'shared' ? 1 : 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            return redirect()->route('reports.builder.index')
                ->with('error', __('Failed to create report: :message', ['message' => $e->getMessage()]));
        }

        return redirect()->route('reports.builder.index')
            ->with('success', __('Report created successfully.'));
    }

    /**
     * Preview a report.
     */
    public function preview(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.preview', compact('report'));
    }

    /**
     * Edit a report.
     */
    public function edit(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.edit', compact('report'));
    }

    /**
     * Update a report.
     */
    public function update(Request $request, int $id)
    {
        $request->validate(['name' => 'required|string|max:255']);

        try {
            if (Schema::hasTable('ahg_report')) {
                DB::table('ahg_report')->where('id', $id)->update([
                    'name' => $request->input('name'),
                    'description' => $request->input('description'),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            // ignore
        }

        return redirect()->route('reports.builder.edit', $id)
            ->with('success', __('Report updated successfully.'));
    }

    /**
     * View a report.
     */
    public function view(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.view', compact('report'));
    }

    /**
     * Query builder for a report.
     */
    public function query(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.query', compact('report'));
    }

    /**
     * Schedule a report.
     */
    public function schedule(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.schedule', compact('report'));
    }

    /**
     * Share a report.
     */
    public function share(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.share', compact('report'));
    }

    /**
     * Report execution history.
     */
    public function history(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.history', compact('report'));
    }

    /**
     * Report widget configuration.
     */
    public function widget(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.widget', compact('report'));
    }

    /**
     * Report templates listing.
     */
    public function templates()
    {
        $report = null;
        return view('ahg-reports::report-builder.templates', compact('report'));
    }

    /**
     * Archived reports listing.
     */
    public function archive()
    {
        $report = null;
        return view('ahg-reports::report-builder.archive', compact('report'));
    }

    /**
     * Edit a report template.
     */
    public function editTemplate(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.edit-template', compact('report'));
    }

    /**
     * Preview a report template.
     */
    public function previewTemplate(int $id)
    {
        $report = $this->getReport($id);
        return view('ahg-reports::report-builder.preview-template', compact('report'));
    }

    /**
     * Delete a report template.
     */
    public function deleteTemplate(int $id)
    {
        try {
            if (Schema::hasTable('ahg_report')) {
                DB::table('ahg_report')->where('id', $id)->delete();
            }
        } catch (\Exception $e) {
            // ignore
        }

        return redirect()->route('reports.builder.templates')
            ->with('success', __('Template deleted successfully.'));
    }

    // ── Report Builder API Actions (AJAX) ─────────────────────────

    /**
     * API: Delete a report.
     */
    public function apiDelete(Request $request, int $id)
    {
        try {
            if (Schema::hasTable('ahg_report')) {
                DB::table('ahg_report')->where('id', $id)->delete();
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * API: Save report (create or update).
     */
    public function apiSave(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        try {
            if (!Schema::hasTable('ahg_report')) {
                return response()->json(['success' => false, 'error' => 'Report table not available']);
            }

            $data = [
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'data_source' => $request->input('data_source'),
                'category' => $request->input('category', 'General'),
                'query_definition' => $request->input('query_definition'),
                'layout_config' => $request->input('layout_config'),
                'chart_config' => $request->input('chart_config'),
                'filters' => $request->input('filters'),
                'is_public' => $request->boolean('is_public') ? 1 : 0,
                'is_shared' => $request->boolean('is_shared') ? 1 : 0,
                'updated_at' => now(),
            ];

            $id = $request->input('id');
            if ($id) {
                DB::table('ahg_report')->where('id', $id)->update($data);
            } else {
                $data['status'] = 'draft';
                $data['created_at'] = now();
                $data['created_by'] = auth()->id();
                $id = DB::table('ahg_report')->insertGetId($data);
            }

            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Get report data for rendering.
     */
    public function apiData(Request $request, int $id)
    {
        $report = $this->getReport($id);
        if (!$report) {
            return response()->json(['success' => false, 'error' => 'Report not found']);
        }

        $data = [];
        try {
            $queryDef = json_decode($report->query_definition ?? '{}', true);
            if (!empty($queryDef['table'])) {
                if (! $this->isAllowedTable($queryDef['table'])) {
                    abort(403, 'Table not permitted for reporting.');
                }
                $query = DB::table($queryDef['table']);
                if (!empty($queryDef['columns'])) {
                    $query->select($queryDef['columns']);
                }
                if (!empty($queryDef['where'])) {
                    foreach ($queryDef['where'] as $condition) {
                        $query->where($condition['column'], $condition['operator'] ?? '=', $condition['value']);
                    }
                }
                $limit = $queryDef['limit'] ?? 1000;
                $data = $query->limit($limit)->get()->toArray();
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'data' => $data, 'count' => count($data)]);
    }

    /**
     * API: Get available columns for a data source.
     */
    public function apiColumns(Request $request)
    {
        $table = $request->input('table');
        if (!$table) {
            return response()->json(['success' => false, 'error' => 'Table name required']);
        }

        try {
            if (!$this->isAllowedTable($table) || !Schema::hasTable($table)) {
                return response()->json(['success' => false, 'error' => 'Table not found']);
            }
            $columns = Schema::getColumnListing($table);
            return response()->json(['success' => true, 'columns' => $columns]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Get available tables for query builder.
     */
    /**
     * #1384 - the ONLY tables the report builder may query / export / introspect.
     * Enforced (via isAllowedTable) at every dynamic DB::table()/Schema site so
     * an admin cannot pull `user` (password hashes) or anything off this list.
     */
    private const REPORT_TABLES = [
        'information_object', 'information_object_i18n', 'actor', 'actor_i18n',
        'accession', 'accession_i18n', 'repository', 'repository_i18n',
        'donor', 'term', 'term_i18n', 'physical_object', 'physical_object_i18n',
        'digital_object', 'event', 'relation', 'status', 'note', 'note_i18n',
        'property', 'property_i18n', 'contact_information',
    ];

    /** #1384 - true only if $table is on the report-builder allow-list. */
    private function isAllowedTable($table): bool
    {
        return is_string($table) && in_array($table, self::REPORT_TABLES, true);
    }

    /**
     * Clone an existing report.
     */
    public function cloneReport(int $id)
    {
        $report = $this->getReport($id);
        if (!$report) {
            abort(404, 'Report not found');
        }

        try {
            if (Schema::hasTable('ahg_report')) {
                $newId = DB::table('ahg_report')->insertGetId([
                    'name' => $report->name . ' (Copy)',
                    'description' => $report->description,
                    'data_source' => $report->data_source,
                    'category' => $report->category,
                    'query_definition' => $report->query_definition,
                    'layout_config' => $report->layout_config,
                    'chart_config' => $report->chart_config,
                    'filters' => $report->filters,
                    'status' => 'draft',
                    'is_public' => 0,
                    'is_shared' => 0,
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return redirect()->route('reports.builder.edit', $newId)
                    ->with('success', __('Report cloned successfully.'));
            }
        } catch (\Exception $e) {
            return redirect()->route('reports.builder.index')
                ->with('error', __('Failed to clone report: :message', ['message' => $e->getMessage()]));
        }

        return redirect()->route('reports.builder.index');
    }

    /**
     * Export a report (download).
     */
    public function export(Request $request, int $id)
    {
        $report = $this->getReport($id);
        if (!$report) {
            abort(404, 'Report not found');
        }

        $format = $request->input('format', 'json');

        if ($format === 'json') {
            return response()->json($report)
                ->header('Content-Disposition', 'attachment; filename="report-' . $id . '.json"');
        }

        // CSV export
        $queryDef = json_decode($report->query_definition ?? '{}', true);
        $data = [];
        try {
            if (!empty($queryDef['table'])) {
                if (! $this->isAllowedTable($queryDef['table'])) {
                    abort(403, 'Table not permitted for reporting.');
                }
                $query = DB::table($queryDef['table']);
                if (!empty($queryDef['columns'])) {
                    $query->select($queryDef['columns']);
                }
                $data = $query->limit(10000)->get()->toArray();
            }
        } catch (\Exception $e) {
            abort(500, 'Error generating export: ' . $e->getMessage());
        }

        if (empty($data)) {
            abort(404, 'No data to export');
        }

        $headers = array_keys((array) $data[0]);
        $csv = implode(',', $headers) . "\n";
        foreach ($data as $row) {
            $values = array_map(function ($v) {
                return '"' . str_replace('"', '""', $v ?? '') . '"';
            }, array_values((array) $row));
            $csv .= implode(',', $values) . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="report-' . $id . '.csv"',
        ]);
    }

    /**
     * Store/update a schedule for a report (POST).
     */
    public function scheduleStore(Request $request, int $id)
    {
        $request->validate([
            'frequency' => 'required|string|in:daily,weekly,monthly',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:31',
            'time' => 'required|string',
            'email_recipients' => 'nullable|string',
            'format' => 'nullable|string|in:csv,pdf,xlsx',
        ]);

        try {
            if (Schema::hasTable('ahg_report_schedule')) {
                $data = [
                    'report_id' => $id,
                    'frequency' => $request->input('frequency'),
                    'day_of_week' => $request->input('day_of_week'),
                    'day_of_month' => $request->input('day_of_month'),
                    'time' => $request->input('time'),
                    'email_recipients' => $request->input('email_recipients'),
                    'format' => $request->input('format', 'csv'),
                    'is_active' => 1,
                    'updated_at' => now(),
                ];

                $existing = DB::table('ahg_report_schedule')->where('report_id', $id)->first();
                if ($existing) {
                    DB::table('ahg_report_schedule')->where('report_id', $id)->update($data);
                } else {
                    $data['created_at'] = now();
                    DB::table('ahg_report_schedule')->insert($data);
                }
            }
        } catch (\Exception $e) {
            return redirect()->route('reports.builder.schedule', $id)
                ->with('error', __('Failed to save schedule: :message', ['message' => $e->getMessage()]));
        }

        return redirect()->route('reports.builder.schedule', $id)
            ->with('success', __('Schedule saved.'));
    }

    /**
     * Get a single report by ID.
     */
    private function getReport(int $id): ?object
    {
        try {
            if (Schema::hasTable('ahg_report')) {
                return DB::table('ahg_report')->where('id', $id)->first();
            }
        } catch (\Exception $e) {
            // ignore
        }
        return null;
    }
}
