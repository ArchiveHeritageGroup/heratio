<?php

/**
 * ReportService - Service for Heratio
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

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

class ReportService
{
    public function getReportStats(): array
    {
        $stats = [];
        $stats['descriptions'] = DB::table('information_object')->tap(fn ($q) => \AhgCore\Support\TenantScope::apply($q, 'information_object.repository_id'))->count();
        $stats['authorities'] = DB::table('actor')->count();
        $stats['repositories'] = DB::table('repository')->count();
        $stats['accessions'] = DB::table('accession')->count();
        $stats['digital_objects'] = DB::table('digital_object')->count();
        $stats['users'] = DB::table('user')->count();
        $stats['donors'] = DB::table('donor')->count();
        $stats['physical_storage'] = DB::table('physical_object')->count();

        // Publication status counts
        $stats['published'] = DB::table('status')
            ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)
            ->where('status_id', TermId::PUBLICATION_STATUS_PUBLISHED)->count();
        $stats['draft'] = DB::table('status')
            ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)
            ->where('status_id', TermId::PUBLICATION_STATUS_DRAFT)->count();

        // Recent updates (7 days)
        $stats['recent_updates'] = DB::table('object')
            ->where('updated_at', '>=', now()->subDays(7))
            ->count();

        // Data Ingest stats (guarded - tables exist only if ahg-ingest installed)
        $stats['ingest_jobs_completed'] = 0;
        $stats['ingest_records'] = 0;
        $stats['ingest_dos'] = 0;
        $stats['ingest_last_at'] = null;
        try {
            $stats['ingest_jobs_completed'] = DB::table('ingest_job')
                ->whereIn('status', ['completed', 'completed_with_errors'])->count();
            $stats['ingest_records'] = (int) DB::table('ingest_job')->sum('created_records');
            $stats['ingest_dos'] = (int) DB::table('ingest_job')->sum('created_dos');
            $stats['ingest_last_at'] = DB::table('ingest_job')
                ->whereNotNull('completed_at')->max('completed_at');
        } catch (\Throwable $e) {
            // ahg-ingest not installed
        }

        // Digital Preservation stats (guarded - Archivematica-style pipeline)
        $stats['preserved_objects'] = 0;
        $stats['premis_events'] = 0;
        $stats['normalized_objects'] = 0;
        try {
            $stats['preserved_objects'] = DB::table('preservation_checksum')
                ->distinct()->count('digital_object_id');
            $stats['premis_events'] = DB::table('preservation_event')->count();
            $stats['normalized_objects'] = DB::table('preservation_format_conversion')
                ->where('status', 'completed')->distinct()->count('digital_object_id');
        } catch (\Throwable $e) {
            // ahg-preservation not installed
        }

        return $stats;
    }

    // ── The six listing reports (accessions, descriptions, authorities,
    // donors, repositories, storage). Each xQuery() builds the filtered
    // query once; the page shows one slice of it and the CSV export streams
    // every row of it, with each heading mapped to its own field (P4: the
    // old export wrote fixed headings over SELECT * rows, so values sat
    // under the wrong headings and only the current page was exported).

    /** Heading => row field, per report, for the CSV export. */
    private const EXPORTS = [
        'accessions' => ['accession-report.csv', [
            'Identifier' => 'identifier', 'Title' => 'title', 'Accession Date' => 'accession_date',
            'Acquisition Type' => 'acquisition_type', 'Resource Type' => 'resource_type',
            'Processing Status' => 'processing_status', 'Scope And Content' => 'scope_and_content',
            'Culture' => 'culture', 'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
        'descriptions' => ['description-report.csv', [
            'Identifier' => 'identifier', 'Title' => 'title', 'Level' => 'level_name', 'Alternate Title' => 'alternate_title',
            'Extent And Medium' => 'extent_and_medium', 'Archival History' => 'archival_history', 'Acquisition' => 'acquisition',
            'Scope And Content' => 'scope_and_content', 'Appraisal' => 'appraisal', 'Accruals' => 'accruals',
            'Arrangement' => 'arrangement', 'Access Conditions' => 'access_conditions',
            'Reproduction Conditions' => 'reproduction_conditions', 'Physical Characteristics' => 'physical_characteristics',
            'Finding Aids' => 'finding_aids', 'Location Of Originals' => 'location_of_originals',
            'Location Of Copies' => 'location_of_copies', 'Related Units' => 'related_units_of_description',
            'Institution Responsible' => 'institution_responsible_identifier', 'Rules' => 'rules', 'Sources' => 'sources',
            'Revision History' => 'revision_history', 'Culture' => 'culture', 'Repository' => 'repository_name',
            'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
        'authorities' => ['authority-report.csv', [
            'Name' => 'authorized_form_of_name', 'Type' => 'entity_type_name', 'Dates' => 'dates_of_existence',
            'Identifier' => 'description_identifier', 'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
        'donors' => ['donor-report.csv', [
            'Name' => 'authorized_form_of_name', 'Email' => 'email', 'Telephone' => 'telephone', 'City' => 'city',
            'Region' => 'region', 'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
        'repositories' => ['repository-report.csv', [
            'Identifier' => 'identifier', 'Name' => 'authorized_form_of_name', 'Description Status' => 'desc_status',
            'Description Detail' => 'desc_detail', 'Description Identifier' => 'desc_identifier',
            'Geocultural Context' => 'geocultural_context', 'Collecting Policies' => 'collecting_policies',
            'Buildings' => 'buildings', 'Holdings' => 'holdings', 'Finding Aids' => 'finding_aids',
            'Opening Times' => 'opening_times', 'Access Conditions' => 'access_conditions', 'Disabled Access' => 'disabled_access',
            'Research Services' => 'research_services', 'Reproduction Services' => 'reproduction_services',
            'Public Facilities' => 'public_facilities', 'Description Institution Identifier' => 'desc_institution_identifier',
            'Description Rules' => 'desc_rules', 'Description Sources' => 'desc_sources',
            'Description Revision History' => 'desc_revision_history', 'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
        'storage' => ['physical-storage-report.csv', [
            'Name' => 'name', 'Location' => 'location', 'Type' => 'type_name', 'Description' => 'description',
            'Culture' => 'culture', 'Created' => 'created_at', 'Updated' => 'updated_at',
        ]],
    ];

    /** Stream every row of one of the six reports as CSV. */
    public function exportReport(string $report, array $params): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$file, $map] = self::EXPORTS[$report];
        $query = $this->{$report.'Query'}($params)->orderBy('object.id');
        $headings = [];
        foreach ($map as $label => $field) {
            $headings[$field] = __($label);
        }
        $rows = (function () use ($query, $map) {
            foreach ($query->cursor() as $r) {
                $row = [];
                foreach ($map as $field) {
                    $v = $r->{$field} ?? null;
                    $row[$field] = is_string($v) ? trim(html_entity_decode(strip_tags($v), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : $v;
                }
                yield $row;
            }
        })();

        return app(ReportExporter::class)->csv($headings, $rows, $file);
    }

    /** One page of a report query, in the shape the report pages expect. */
    private function paged(\Illuminate\Database\Query\Builder $query, array $params): array
    {
        $limit = min((int) ($params['limit'] ?? 20), 100);
        $page = max((int) ($params['page'] ?? 1), 1);
        $total = $query->count();
        $results = $query->orderByDesc($this->dateCol($params))->orderByDesc('object.id')
            ->offset(($page - 1) * $limit)->limit($limit)->get();

        return ['results' => $results, 'total' => $total, 'page' => $page, 'lastPage' => max(1, (int) ceil($total / $limit)), 'limit' => $limit];
    }

    private function dateCol(array $params): string
    {
        return ($params['dateOf'] ?? 'created_at') === 'updated_at' ? 'object.updated_at' : 'object.created_at';
    }

    /** The report's date window; $since is the default start ("-1 year", "-1 month"). */
    private function dateWindow(\Illuminate\Database\Query\Builder $query, array $params, string $since): void
    {
        $col = $this->dateCol($params);
        $start = $params['dateStart'] ?? now()->modify($since)->format('Y-m-d');
        $end = $params['dateEnd'] ?? now()->format('Y-m-d');
        if ($start) {
            $query->where($col, '>=', $start.' 00:00:00');
        }
        if ($end) {
            $query->where($col, '<=', $end.' 23:59:59');
        }
    }

    public function reportAccessions(array $params): array
    {
        return $this->paged($this->accessionsQuery($params), $params);
    }

    public function accessionsQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        $query = DB::table('accession')
            ->join('object', 'accession.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as acq_term', 'accession.acquisition_type_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as res_term', 'accession.resource_type_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as proc_term', 'accession.processing_status_id', $culture))
            ->select(
                'accession.id', 'accession.identifier', 'accession.date as accession_date',
                I18nFallback::col('acq_term', 'name', 'acquisition_type'),
                I18nFallback::col('res_term', 'name', 'resource_type'),
                I18nFallback::col('proc_term', 'name', 'processing_status'),
                I18nFallback::col('accession_i18n', 'title', 'title'), I18nFallback::col('accession_i18n', 'scope_and_content', 'scope_and_content'),
                DB::raw('COALESCE(accession_i18n.culture, accession_i18n_fb.culture) as culture'),
                'object.created_at', 'object.updated_at'
            );
        $this->dateWindow($query, $params, '-1 year');

        return $query;
    }

    public function reportDescriptions(array $params): array
    {
        return $this->paged($this->descriptionsQuery($params), $params);
    }

    public function descriptionsQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        $query = DB::table('information_object as io')->tap(fn ($q) => \AhgCore\Support\TenantScope::apply($q, 'io.repository_id'))
            ->join('object', 'io.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as io_i18n', 'io.id', $culture))
            ->leftJoin('status', function ($join) {
                $join->on('io.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', TermId::STATUS_TYPE_PUBLICATION);
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as level_term', 'io.level_of_description_id', $culture))
            ->where('io.id', '!=', 1)
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as repo_actor_i18n', 'io.repository_id', $culture))
            ->select(array_merge(
                ['io.id', 'io.identifier', 'io.level_of_description_id'],
                array_map(fn ($c) => I18nFallback::col('io_i18n', $c, $c), [
                    'title', 'alternate_title', 'extent_and_medium', 'archival_history', 'acquisition', 'scope_and_content',
                    'appraisal', 'accruals', 'arrangement', 'access_conditions', 'reproduction_conditions',
                    'physical_characteristics', 'finding_aids', 'location_of_originals', 'location_of_copies',
                    'related_units_of_description', 'institution_responsible_identifier', 'rules', 'sources', 'revision_history',
                ]),
                [
                    DB::raw('COALESCE(io_i18n.culture, io_i18n_fb.culture) as culture'),
                    I18nFallback::col('level_term', 'name', 'level_name'),
                    'status.status_id as publication_status_id',
                    I18nFallback::col('repo_actor_i18n', 'authorized_form_of_name', 'repository_name'),
                    'object.created_at', 'object.updated_at',
                ]
            ));
        $this->dateWindow($query, $params, '-1 month');
        if (! empty($params['level'])) {
            $query->where('io.level_of_description_id', $params['level']);
        }
        if (! empty($params['publicationStatus'])) {
            $query->where('status.status_id', $params['publicationStatus']);
        }

        return $query;
    }

    public function reportAuthorities(array $params): array
    {
        return $this->paged($this->authoritiesQuery($params), $params);
    }

    public function authoritiesQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        $query = DB::table('actor')
            ->join('object', 'actor.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as type_term', 'actor.entity_type_id', $culture))
            ->leftJoin('slug', 'actor.id', '=', 'slug.object_id')
            ->where('object.class_name', 'QubitActor')
            ->select(
                'actor.id', 'actor.entity_type_id', 'actor.description_identifier',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'), I18nFallback::col('actor_i18n', 'dates_of_existence', 'dates_of_existence'),
                I18nFallback::col('actor_i18n', 'history', 'history'),
                I18nFallback::col('type_term', 'name', 'entity_type_name'),
                'slug.slug',
                'object.created_at', 'object.updated_at'
            );
        $this->dateWindow($query, $params, '-1 year');
        if (! empty($params['entityType'])) {
            $query->where('actor.entity_type_id', $params['entityType']);
        }

        return $query;
    }

    public function reportDonors(array $params): array
    {
        return $this->paged($this->donorsQuery($params), $params);
    }

    public function donorsQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        // One row per donor: its first contact record only.
        $query = DB::table('donor')
            ->join('object', 'donor.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'donor.id', $culture))
            ->leftJoin('contact_information', function ($j) {
                $j->on('contact_information.actor_id', '=', 'donor.id')
                    ->whereRaw('contact_information.id = (SELECT MIN(ci.id) FROM contact_information ci WHERE ci.actor_id = donor.id)');
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'contact_information_i18n', 'contact_information.id', $culture))
            ->select(
                'donor.id',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'),
                'contact_information.email', 'contact_information.telephone',
                I18nFallback::col('contact_information_i18n', 'city', 'city'), I18nFallback::col('contact_information_i18n', 'region', 'region'),
                'object.created_at', 'object.updated_at'
            );
        $this->dateWindow($query, $params, '-1 year');

        return $query;
    }

    public function reportRepositories(array $params): array
    {
        return $this->paged($this->repositoriesQuery($params), $params);
    }

    public function repositoriesQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        $query = DB::table('repository')
            ->join('object', 'repository.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'repository_i18n', 'repository.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as status_term', 'repository.desc_status_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as detail_term', 'repository.desc_detail_id', $culture))
            ->select(array_merge(
                ['repository.id', 'repository.identifier', 'repository.desc_identifier',
                    I18nFallback::col('status_term', 'name', 'desc_status'), I18nFallback::col('detail_term', 'name', 'desc_detail'),
                    I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name')],
                array_map(fn ($c) => I18nFallback::col('repository_i18n', $c, $c), [
                    'geocultural_context', 'collecting_policies', 'buildings', 'holdings', 'finding_aids', 'opening_times',
                    'access_conditions', 'disabled_access', 'research_services', 'reproduction_services', 'public_facilities',
                    'desc_institution_identifier', 'desc_rules', 'desc_sources', 'desc_revision_history',
                ]),
                ['object.created_at', 'object.updated_at']
            ));
        $this->dateWindow($query, $params, '-1 month');

        return $query;
    }

    public function reportPhysicalStorage(array $params): array
    {
        return $this->paged($this->storageQuery($params), $params);
    }

    public function storageQuery(array $params): \Illuminate\Database\Query\Builder
    {
        $culture = $params['culture'] ?? 'en';
        $query = DB::table('physical_object')
            ->join('object', 'physical_object.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n', 'physical_object.id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as type_term', 'physical_object.type_id', $culture))
            ->select(
                'physical_object.id', 'physical_object.type_id',
                I18nFallback::col('physical_object_i18n', 'name', 'name'), I18nFallback::col('physical_object_i18n', 'location', 'location'),
                I18nFallback::col('physical_object_i18n', 'description', 'description'),
                DB::raw('COALESCE(physical_object_i18n.culture, physical_object_i18n_fb.culture) as culture'),
                I18nFallback::col('type_term', 'name', 'type_name'),
                'object.created_at', 'object.updated_at'
            );
        $this->dateWindow($query, $params, '-1 year');

        return $query;
    }

    public function reportUserActivity(array $params): array
    {
        $dateStart = $params['dateStart'] ?? now()->subMonth()->format('Y-m-d');
        $dateEnd = $params['dateEnd'] ?? now()->format('Y-m-d');
        $actionUser = $params['actionUser'] ?? null;
        $userAction = $params['userAction'] ?? null;
        $limit = min((int) ($params['limit'] ?? 20), 100);
        $page = max((int) ($params['page'] ?? 1), 1);

        $auditTable = Schema::hasTable('ahg_audit_log') ? 'ahg_audit_log' : (Schema::hasTable('audit_log') ? 'audit_log' : null);
        if (!$auditTable) {
            return ['results' => collect(), 'total' => 0, 'page' => 1, 'lastPage' => 1, 'limit' => $limit, 'auditTable' => null];
        }

        $query = DB::table($auditTable);

        if ($dateStart) $query->where('created_at', '>=', $dateStart . ' 00:00:00');
        if ($dateEnd) $query->where('created_at', '<=', $dateEnd . ' 23:59:59');
        if ($actionUser) $query->where('username', $actionUser);
        if ($userAction) $query->where('action', $userAction);

        $total = $query->count();
        $results = $query->orderByDesc('created_at')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return [
            'results' => $results,
            'total' => $total,
            'page' => $page,
            'lastPage' => max(1, (int) ceil($total / $limit)),
            'limit' => $limit,
            'auditTable' => $auditTable,
        ];
    }

    public function reportUpdates(array $params): array
    {
        $dateStart = $params['dateStart'] ?? now()->subMonth()->format('Y-m-d');
        $dateEnd = $params['dateEnd'] ?? now()->format('Y-m-d');
        $className = $params['className'] ?? null;
        $limit = min((int) ($params['limit'] ?? 20), 100);
        $page = max((int) ($params['page'] ?? 1), 1);

        $query = DB::table('object')
            ->where('updated_at', '>=', $dateStart . ' 00:00:00')
            ->where('updated_at', '<=', $dateEnd . ' 23:59:59');

        $classMap = [
            'QubitInformationObject' => 'QubitInformationObject',
            'QubitActor' => 'QubitActor',
            'QubitRepository' => 'QubitRepository',
            'QubitAccession' => 'QubitAccession',
            'QubitPhysicalObject' => 'QubitPhysicalObject',
            'QubitDonor' => 'QubitDonor',
        ];

        if ($className && isset($classMap[$className])) {
            $query->where('class_name', $classMap[$className]);
        } elseif (!$className) {
            $query->whereIn('class_name', array_values($classMap));
        }

        $total = $query->count();
        $results = $query->select('id', 'class_name', 'created_at', 'updated_at')
            ->orderByDesc('updated_at')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return [
            'results' => $results,
            'total' => $total,
            'page' => $page,
            'lastPage' => max(1, (int) ceil($total / $limit)),
            'limit' => $limit,
        ];
    }

    public function reportTaxonomies(array $params): array
    {
        $culture = $params['culture'] ?? 'en';
        $dateStart = $params['dateStart'] ?? null;
        $dateEnd = $params['dateEnd'] ?? null;
        $limit = min((int) ($params['limit'] ?? 20), 100);
        $page = max((int) ($params['page'] ?? 1), 1);
        $sort = $params['sort'] ?? 'nameUp';

        $query = DB::table('taxonomy')
            ->join('object', 'taxonomy.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'taxonomy_i18n', 'taxonomy.id', $culture))
            ->where('taxonomy.id', '!=', 1)
            ->where('taxonomy.usage', '!=', 'taxonomyOfTaxonomies')
            ->select(
                'taxonomy.id', 'taxonomy.usage',
                I18nFallback::col('taxonomy_i18n', 'name', 'name'), I18nFallback::col('taxonomy_i18n', 'note', 'note'),
                'object.created_at', 'object.updated_at',
                DB::raw('(SELECT COUNT(*) FROM term WHERE term.taxonomy_id = taxonomy.id) as term_count')
            );

        if ($dateStart) $query->where('object.created_at', '>=', $dateStart . ' 00:00:00');
        if ($dateEnd) $query->where('object.updated_at', '<=', $dateEnd . ' 23:59:59');

        $orderMap = [
            'nameUp' => ['taxonomy_i18n.name', 'asc'],
            'nameDown' => ['taxonomy_i18n.name', 'desc'],
            'updatedUp' => ['object.updated_at', 'asc'],
            'updatedDown' => ['object.updated_at', 'desc'],
        ];
        $order = $orderMap[$sort] ?? ['taxonomy_i18n.name', 'asc'];

        $total = $query->count();
        $results = $query->orderBy($order[0], $order[1])
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return ['results' => $results, 'total' => $total, 'page' => $page, 'lastPage' => max(1, (int) ceil($total / $limit)), 'limit' => $limit];
    }

    public function getLevelsOfDescription(string $culture = 'en'): \Illuminate\Support\Collection
    {
        return DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', 34)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();
    }

    public function getEntityTypes(string $culture = 'en'): \Illuminate\Support\Collection
    {
        return DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', 32)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();
    }

    public function getAvailableCultures(): array
    {
        return DB::table('setting_i18n')
            ->select('culture')
            ->distinct()
            ->pluck('culture')
            ->toArray();
    }

    public function getAuditUsers(): array
    {
        $auditTable = Schema::hasTable('ahg_audit_log') ? 'ahg_audit_log' : 'audit_log';
        return DB::table($auditTable)
            ->select('username')
            ->distinct()
            ->whereNotNull('username')
            ->orderBy('username')
            ->pluck('username')
            ->toArray();
    }
}
