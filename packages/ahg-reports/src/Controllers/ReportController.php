<?php

/**
 * ReportController - Controller for Heratio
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

use AhgCore\Constants\TermId;
use AhgCore\Support\GlobalSettings;
use AhgReports\Services\RecordNames;
use AhgReports\Services\ReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use AhgCore\Support\I18nFallback;

class ReportController extends Controller
{
    private ReportService $service;

    public function __construct(ReportService $service)
    {
        $this->service = $service;
    }

    /**
     * The report's own fields from the address. A value that is not a date or
     * is malformed is dropped instead of reaching the query, where it gave a
     * server error. A report with a default date window gets it only when the
     * date fields are absent: an emptied field means "no limit".
     */
    private function filters(Request $request, array $keys, ?string $report = null): array
    {
        $params = array_filter($request->only($keys), fn ($v) => $v === null || is_scalar($v));
        foreach (array_intersect(['dateStart', 'dateEnd', 'date_from', 'date_to'], array_keys($params)) as $k) {
            $d = \DateTime::createFromFormat('!Y-m-d', (string) $params[$k]);
            if ($params[$k] !== null && (! $d || $d->format('Y-m-d') !== $params[$k])) {
                unset($params[$k]);
            }
        }

        return $params + ($report ? $this->service->defaultWindow($report) : []);
    }

    // ── #113 generate_reports_as_pub_user ──────────────────────────────
    //
    // When the operator-configurable setting on /admin/settings/global is on,
    // each report is generated "as if I were anonymous" - i.e. only public
    // (Published) records are counted. For reports backed by
    // `information_object` (descriptions, recent updates) this means forcing
    // a publication_status=PUBLISHED filter regardless of what the operator
    // explicitly passed. For reports backed by tables that anonymous users
    // have no access to at all (accessions, donors, storage, internal user
    // activity), the controller short-circuits with a flash explaining why
    // and links the operator back to the global setting to disable it.
    //
    // The mapping below lists every report endpoint and how it behaves under
    // pub_user mode:
    //   'force_published' - force publicationStatus param to PUBLISHED
    //   'no_access'       - redirect to dashboard with explanatory flash
    //   null              - report semantics already match (e.g. authorities
    //                       linked only to public actors render fine for all)
    private function pubUserMode(): bool
    {
        return GlobalSettings::generateReportsAsPubUser();
    }

    /**
     * Bounce the operator back to the dashboard with a flash explaining that
     * this report has no anonymous-user equivalent. Used by the six reports
     * (accessions, donors, repositories, storage, activity, authorities)
     * that surface internal-only data.
     */
    private function pubUserNoAccess(string $reportLabel)
    {
        $msg = sprintf(
            '"%s" has no anonymous-user equivalent. Anonymous visitors cannot see this data, so the report would always be empty in pub-user mode. Disable "Generate reports as anonymous user" on /admin/settings/global to view operator-level data.',
            $reportLabel
        );

        return redirect()->route('reports.dashboard')->with('warning', $msg);
    }

    public function dashboard()
    {
        $stats = $this->service->getReportStats();

        // Plugin detection
        $enabledPlugins = [];
        if (Schema::hasTable('atom_plugin')) {
            $enabledPlugins = DB::table('atom_plugin')
                ->where('is_enabled', 1)
                ->pluck('name')
                ->flip()
                ->toArray();
        }
        $hasPlugin = fn($name) => isset($enabledPlugins[$name]);

        // AI Condition stats
        $aiConditionStats = null;
        if ($hasPlugin('ahgAiConditionPlugin')) {
            try {
                if (Schema::hasTable('ahg_ai_condition_assessment')) {
                    $aiConditionStats = [
                        'total' => DB::table('ahg_ai_condition_assessment')->count(),
                        'confirmed' => DB::table('ahg_ai_condition_assessment')->where('is_confirmed', 1)->count(),
                        'avg_score' => round(DB::table('ahg_ai_condition_assessment')->avg('overall_score') ?? 0, 1),
                        'by_grade' => DB::table('ahg_ai_condition_assessment')
                            ->select('condition_grade', DB::raw('COUNT(*) as cnt'))
                            ->groupBy('condition_grade')
                            ->pluck('cnt', 'condition_grade')
                            ->all(),
                    ];
                    $aiConditionStats['pending'] = $aiConditionStats['total'] - $aiConditionStats['confirmed'];
                }
            } catch (\Exception $e) {
                $aiConditionStats = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'avg_score' => 0, 'by_grade' => []];
            }
        }

        return view('ahg-reports::dashboard', compact('stats', 'enabledPlugins', 'hasPlugin', 'aiConditionStats'));
    }

    public function accessions(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Accessions Report');
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'limit', 'page'], 'accessions');
        $data = $this->service->reportAccessions($params);
        $cultures = $this->service->getAvailableCultures();

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('accessions', $params);
        }

        return view('ahg-reports::report-accessions', array_merge($data, [
            'params' => $params, 'cultures' => $cultures,
        ]));
    }

    public function descriptions(Request $request)
    {
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'level', 'publicationStatus', 'limit', 'page'], 'descriptions');
        // #113: pub_user mode forces the publication-status filter to PUBLISHED
        // regardless of any operator-supplied value. Anonymous visitors only
        // see published descriptions, so this is the report's pub-user view.
        if ($this->pubUserMode()) {
            $params['publicationStatus'] = TermId::PUBLICATION_STATUS_PUBLISHED;
        }
        $data = $this->service->reportDescriptions($params);
        $levels = $this->service->getLevelsOfDescription(app()->getLocale());
        $statuses = $this->service->getPublicationStatuses(app()->getLocale());

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('descriptions', $params);
        }

        return view('ahg-reports::report-descriptions', array_merge($data, [
            'params' => $params, 'levels' => $levels, 'statuses' => $statuses,
        ]));
    }

    public function authorities(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Authorities Report');
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'entityType', 'limit', 'page'], 'authorities');
        $data = $this->service->reportAuthorities($params);
        $entityTypes = $this->service->getEntityTypes(app()->getLocale());

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('authorities', $params);
        }

        return view('ahg-reports::report-authorities', array_merge($data, [
            'params' => $params, 'entityTypes' => $entityTypes,
        ]));
    }

    public function donors(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Donors Report');
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'limit', 'page'], 'donors');
        $data = $this->service->reportDonors($params);

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('donors', $params);
        }

        return view('ahg-reports::report-donors', array_merge($data, ['params' => $params]));
    }

    public function repositories(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Repositories Report');
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'limit', 'page'], 'repositories');
        $data = $this->service->reportRepositories($params);

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('repositories', $params);
        }

        return view('ahg-reports::report-repositories', array_merge($data, ['params' => $params]));
    }

    public function storage(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Physical Storage Report');
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'dateOf', 'limit', 'page'], 'storage');
        $data = $this->service->reportPhysicalStorage($params);

        if ($request->query('export') === 'csv') {
            return $this->service->exportReport('storage', $params);
        }

        return view('ahg-reports::report-storage', array_merge($data, ['params' => $params]));
    }

    public function activity(Request $request)
    {
        if ($this->pubUserMode()) return $this->pubUserNoAccess('User Activity Report');
        $params = $this->filters($request, ['dateStart', 'dateEnd', 'actionUser', 'userAction', 'limit', 'page'], 'activity');
        $data = $this->service->reportUserActivity($params);
        $users = $this->service->getAuditUsers();
        $actions = $this->service->getAuditActions();

        return view('ahg-reports::report-activity', array_merge($data, [
            'params' => $params, 'users' => $users, 'actions' => $actions,
        ]));
    }

    public function recent(Request $request)
    {
        // #113: recent updates spans every object class (descriptions, actors,
        // accessions, donors, physical-objects). Filtering it down to
        // public-only would require joining the publication status on
        // information_object only and dropping every other class - effectively
        // a different report. Short-circuit with the no-access flash; the
        // operator who wants "what recently went public" is better served by
        // the GLAM browse with a date-sort.
        if ($this->pubUserMode()) return $this->pubUserNoAccess('Recent Updates Report');
        $params = $this->filters($request, ['dateStart', 'dateEnd', 'dateOf', 'className', 'limit', 'page'], 'recent');
        $data = $this->service->reportUpdates($params);

        return view('ahg-reports::report-recent', array_merge($data, [
            'params' => $params, 'classOptions' => $this->service->recentClassOptions(),
        ]));
    }

    public function taxonomy(Request $request)
    {
        $params = $this->filters($request, ['dateStart', 'dateEnd', 'dateOf', 'sort', 'limit', 'page']);
        $data = $this->service->reportTaxonomies($params);

        return view('ahg-reports::report-taxonomy', array_merge($data, ['params' => $params]));
    }

    /**
     * Spatial analysis export (PSIS reportSpatialAnalysis): the form posts its
     * options; Preview shows ten rows, Export CSV / Export JSON download every
     * matching row. The query lives in SpatialAnalysisExport.
     */
    public function spatialAnalysis(Request $request)
    {
        $export = app(\AhgReports\Services\SpatialAnalysisExport::class);
        $culture = app()->getLocale();
        $submitted = $request->isMethod('post');
        $options = $submitted ? $export->optionsFrom($request) : null;

        if ($submitted && $request->input('export')) {
            $result = $export->export($options);
            if ($result['rows'] === []) {
                $active = $export->activeFilters($options);

                return redirect()->route('reports.spatial')->withInput()->with('error', $active
                    ? __('No records matched. These filters were applied: :filters. Clear them and try again.', ['filters' => implode('; ', $active)])
                    : __('No records matched, and no filters were applied: the chosen coordinate source holds no data here.'));
            }
            if ($request->query('format') === 'json') {
                return response()->json($result)->header('Content-Disposition', 'attachment; filename="spatial-analysis-export.json"');
            }

            return app(\AhgReports\Services\ReportExporter::class)->csv($result['headers'], $result['rows'], 'spatial-analysis-export.csv');
        }

        $term = fn (int $taxonomy) => DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', $taxonomy)
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get(['term.id', I18nFallback::col('term_i18n', 'name', 'name')])->pluck('name', 'id')->all();

        return view('ahg-reports::report-spatial', [
            'coordinateSources' => $export->sources(),
            // Places in use only, as PSIS lists them.
            'availablePlaces' => array_intersect_key($term(42), array_flip(DB::table('object_term_relation as otr')
                ->join('term as t', 't.id', '=', 'otr.term_id')->where('t.taxonomy_id', 42)->distinct()->pluck('otr.term_id')->all())),
            'availableLevels' => $term(34),
            'defaultPaintedTerms' => implode("\n", \AhgReports\Services\SpatialAnalysisExport::PAINTED_TERMS),
            'defaultEngravedTerms' => implode("\n", \AhgReports\Services\SpatialAnalysisExport::ENGRAVED_TERMS),
            'previewData' => $submitted && $request->input('preview') ? $export->export($options, 10) : null,
        ]);
    }

    /**
     * Reports index page.
     */
    public function index()
    {
        return view('ahg-reports::index');
    }

    /**
     * Browse reports: physical storage by strong room and location
     * (?action=search), and the strong room list as CSV (?export=strongrooms).
     */
    public function browse(Request $request)
    {
        $svc = app(\AhgReports\Services\StorageBrowseReport::class);
        $strongroom = $request->query('dropd');
        $location = $request->query('dropl');
        if ($request->query('export') === 'strongrooms') {
            $rows = $svc->query($strongroom, $location)->cursor()->map(fn ($r) => (array) $r);

            return app(\AhgReports\Services\ReportExporter::class)->csv($svc::exportHeadings(), $rows, 'strongrooms.csv');
        }
        $results = $request->query('action') === 'search'
            ? $svc->query($strongroom, $location)->paginate(50)->withQueryString()
            : null;

        return view('ahg-reports::browse', $svc->choices() + ['results' => $results]);
    }

    /** Descriptions still in draft, each linked to its record, where it is reviewed and published. */
    public function browsePublish(Request $request)
    {
        $items = app(\AhgReports\Services\StorageBrowseReport::class)->drafts();

        return view('ahg-reports::browse-publish', compact('items'));
    }

    /**
     * Report type selector.
     */
    public function reportSelect(Request $request)
    {
        $objectType = $request->input('objectType');

        $routeMap = \AhgReports\Services\ReportService::SELECT_ROUTES;
        if (is_string($objectType) && isset($routeMap[$objectType])) {
            return redirect()->route($routeMap[$objectType]);
        }

        return view('ahg-reports::report-select', ['typeOptions' => $this->service->selectTypeOptions()]);
    }

    // The listing reports (P5). Each page shows one query from
    // ListingReports; ?export=csv (or xlsx, pdf) downloads every row of the
    // same query under the same headings.

    public function report(Request $request)
    {
        return $this->listing($request, 'report', __('Records by type'), 'fa-chart-bar', 'report');
    }

    public function reportAccess(Request $request)
    {
        return $this->listing($request, 'access', __('Browse Access Items'), 'fa-key');
    }

    public function reportAccession(Request $request)
    {
        return $this->listing($request, 'accession', __('Accession Report (Audit)'), 'fa-inbox');
    }

    public function reportAuthorityRecord(Request $request)
    {
        return $this->listing($request, 'authority-record', __('Authority Record Report'), 'fa-users');
    }

    public function reportDonor(Request $request)
    {
        return $this->listing($request, 'donor', __('Donor Report'), 'fa-hand-holding-heart');
    }

    public function reportInformationObject(Request $request)
    {
        return $this->listing($request, 'information-object', __('Archival Description Report'), 'fa-file-alt');
    }

    public function reportPhysicalStorage(Request $request)
    {
        return $this->listing($request, 'physical-storage', __('Physical Storage Report'), 'fa-box');
    }

    public function reportRepository(Request $request)
    {
        return $this->listing($request, 'repository', __('Repository Report'), 'fa-university');
    }

    public function reportSpatialAnalysis(Request $request)
    {
        return $this->listing($request, 'spatial-analysis', __('Spatial Analysis Report'), 'fa-map-marker-alt');
    }

    public function reportTaxonomyAudit(Request $request)
    {
        return $this->listing($request, 'taxonomy-audit', __('Taxonomy Report'), 'fa-tags');
    }

    public function reportUpdates(Request $request)
    {
        return $this->listing($request, 'updates', __('Updates Report'), 'fa-clock');
    }

    public function reportUser(Request $request)
    {
        return $this->listing($request, 'user', __('User Activity Report'), 'fa-user');
    }

    private function listing(Request $request, string $report, string $title, string $icon, string $view = 'listing')
    {
        $params = $this->filters($request, ['culture', 'dateStart', 'dateEnd', 'date_from', 'date_to']);
        ['headings' => $headings, 'query' => $query] = app(\AhgReports\Services\ListingReports::class)->get($report, $params);
        $format = (string) $request->query('export');
        if (in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            $rows = (function () use ($query, $headings) {
                foreach ($query->cursor() as $r) {
                    yield array_map(fn ($k) => $r->{$k} ?? null, array_combine(array_keys($headings), array_keys($headings)));
                }
            })();

            return app(\AhgReports\Services\ReportExporter::class)->download($format, $title, $headings, $rows);
        }
        $results = $query->paginate(min(100, max(10, (int) $request->input('limit', 25))))->withQueryString();

        return view('ahg-reports::'.$view, [
            'title' => $title,
            'reportName' => $title,
            'icon' => $icon,
            'cultures' => $this->service->getAvailableCultures(),
            'results' => $report === 'report' ? $results->items() : $results,
            'records' => $results,
            'columns' => array_values($headings),
        ]);
    }

    // The audit reports: changes to one kind of record, from the audit log.
    // The types are the names the log is written with: this system's own, and
    // the class names of entries that came over with a migrated catalogue.

    public function auditActor(Request $request)
    {
        return $this->audit($request, __('Audit Actor / Authority Record'), 'fa-user', ['actor', 'QubitActor']);
    }

    public function auditDescription(Request $request)
    {
        return $this->audit($request, __('Audit Archival Description'), 'fa-file-alt', ['information_object', 'museum_object', 'library_item', 'gallery_artwork', 'dam_asset', 'QubitInformationObject', 'MuseumObject', 'LibraryItem', 'GalleryWork']);
    }

    public function auditDonor(Request $request)
    {
        return $this->audit($request, __('Audit Donor'), 'fa-hand-holding-heart', ['donor', 'QubitDonor']);
    }

    public function auditPermissions(Request $request)
    {
        return $this->audit($request, __('Audit Permissions'), 'fa-user-lock', ['acl_permission', 'acl_group', 'acl_user_group', 'QubitAclGroup', 'QubitAclPermission']);
    }

    public function auditPhysicalStorage(Request $request)
    {
        return $this->audit($request, __('Audit Physical Storage'), 'fa-box', ['physical_object', 'QubitPhysicalObject']);
    }

    public function auditRepository(Request $request)
    {
        return $this->audit($request, __('Audit Repository'), 'fa-university', ['repository', 'QubitRepository']);
    }

    public function auditTaxonomy(Request $request)
    {
        return $this->audit($request, __('Audit Taxonomy'), 'fa-tags', ['term', 'taxonomy', 'QubitTerm', 'QubitTaxonomy']);
    }

    private function audit(Request $request, string $title, string $icon, array $types)
    {
        $params = $this->filters($request, ['dateStart', 'dateEnd', 'limit']);
        $records = DB::table('ahg_audit_log')
            ->whereIn('entity_type', $types)
            ->when($params['dateStart'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($params['dateEnd'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(min(100, max(10, (int) ($params['limit'] ?? 25))), ['id', 'username', 'action', 'created_at as action_date_time',
                'entity_id as record_id', 'entity_type as db_table', 'entity_title', 'changed_fields', 'metadata'])
            ->withQueryString();

        // A permission entry's number is a group's or a user's, not a record's.
        $names = in_array('acl_permission', $types, true) ? [] : RecordNames::for($records->pluck('record_id'));
        $records->getCollection()->transform(function ($r) use ($names) {
            $details = (array) (json_decode((string) $r->metadata, true)['details'] ?? []);
            $data = (array) ($details['after'] ?? []) + (array) ($details['before'] ?? []);
            $record = $names[(int) $r->record_id] ?? null;
            $r->name = $record->name ?? $r->entity_title ?? $data['title'] ?? $data['authorized_form_of_name'] ?? $data['name'] ?? null;
            $r->identifier = $record->identifier ?? null;
            $r->url = $record->url ?? null;
            $changed = $details['changed_fields'] ?? json_decode((string) $r->changed_fields, true) ?: [];
            $r->details = $changed
                ? __('Changed: :fields', ['fields' => implode(', ', array_map(fn ($f) => str_replace('_', ' ', (string) $f), array_filter($changed, 'is_scalar')))])
                : (string) ($details['path'] ?? '');

            return $r;
        });

        return view('ahg-reports::audit', compact('records', 'title', 'icon'));
    }

    public function checksumsIntegrity()
    {
        $hasJobTable = \Illuminate\Support\Facades\Schema::hasTable('tiff_pdf_merge_job');

        $stats = [
            'total_jobs'  => 0, 'pending' => 0, 'queued' => 0,
            'processing'  => 0, 'completed' => 0, 'failed' => 0, 'total_files' => 0,
        ];
        $recentJobs = collect();
        $hasProcessing = false;

        if ($hasJobTable) {
            $stats['total_jobs']  = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->count();
            $stats['pending']     = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->where('status', 'pending')->count();
            $stats['queued']      = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->where('status', 'queued')->count();
            $stats['processing']  = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->where('status', 'processing')->count();
            $stats['completed']   = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->where('status', 'completed')->count();
            $stats['failed']      = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')->where('status', 'failed')->count();

            if (\Illuminate\Support\Facades\Schema::hasTable('tiff_pdf_merge_file')) {
                $stats['total_files'] = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_file')->count();
            }

            $recentJobs = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job as j')
                ->leftJoin('user as u', 'j.user_id', '=', 'u.id')
                ->select('j.*', 'u.username',
                    \Illuminate\Support\Facades\DB::raw('(SELECT COUNT(*) FROM tiff_pdf_merge_file WHERE merge_job_id = j.id) as total_files'))
                ->orderByDesc('j.created_at')
                ->limit(10)
                ->get();

            $hasProcessing = \Illuminate\Support\Facades\DB::table('tiff_pdf_merge_job')
                ->whereIn('status', ['queued', 'processing'])->exists();
        }

        return view('ahg-reports::checksums-integrity', compact('stats', 'recentJobs', 'hasProcessing', 'hasJobTable'));
    }
}
