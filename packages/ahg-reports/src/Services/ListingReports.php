<?php

/**
 * ListingReports - the queries behind the simple listing reports
 * (/admin/reports/report-*): one query per page, selecting exactly the
 * columns the page shows, in its order.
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
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\TermProtocolService;
use AhgCore\Support\I18nFallback;
use AhgCore\Support\TenantScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Before: these pages were placeholders (always empty) or selected more
 * columns than they had headings, and their CSV button returned the HTML
 * page (P5). Each definition here is [headings key => label, query whose
 * select aliases are those keys], so the screen, the CSV and the headings
 * cannot drift apart. Internal ids are not listed.
 */
class ListingReports
{
    public function __construct(private DisclosureGate $gate)
    {
    }

    /** @return array{headings: array<string,string>, query: Builder} */
    public function get(string $report, array $params): array
    {
        $culture = (string) ($params['culture'] ?? app()->getLocale());
        $def = $this->{lcfirst(str_replace('-', '', ucwords($report, '-')))}($culture);
        $from = $params['dateStart'] ?? $params['date_from'] ?? null;
        $to = $params['dateEnd'] ?? $params['date_to'] ?? null;
        if ($from && $def['date']) {
            $def['query']->where($def['date'], '>=', $from.' 00:00:00');
        }
        if ($to && $def['date']) {
            $def['query']->where($def['date'], '<=', $to.' 23:59:59');
        }

        return $def;
    }

    private function report(string $culture): array
    {
        // Records per type, the generic "what is in the catalogue" report.
        $q = DB::table('object')
            ->whereIn('class_name', ['QubitInformationObject', 'QubitActor', 'QubitRepository', 'QubitAccession', 'QubitDonor', 'QubitPhysicalObject', 'QubitTerm'])
            ->groupBy('class_name')
            ->orderBy('class_name')
            ->select(
                DB::raw("TRIM(LEADING 'Qubit' FROM class_name) as record_type"),
                DB::raw('COUNT(*) as record_count'),
                DB::raw('MAX(updated_at) as updated_at')
            );

        return ['headings' => ['record_type' => __('Record type'), 'record_count' => __('Records'), 'updated_at' => __('Last updated')],
            'query' => $q, 'date' => 'updated_at'];
    }

    private function access(string $culture): array
    {
        $ids = $this->gate->restrictedIds();
        $today = now()->toDateString();
        $q = DB::table('information_object as io')
            ->join('object as o', 'o.id', '=', 'io.id')
            ->whereIn('io.id', $ids ?: [0])
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->select(
                'io.identifier',
                I18nFallback::col('i18n', 'title', 'title'),
                DB::raw($this->termName('(SELECT s.status_id FROM status s WHERE s.object_id = io.id AND s.type_id = '.TermId::STATUS_TYPE_PUBLICATION.' LIMIT 1)', $culture).' as publication_status'),
                DB::raw(Schema::hasTable('embargo')
                    ? "(SELECT COALESCE(MAX(e.end_date), 'open-ended') FROM embargo e WHERE e.object_id = io.id AND e.status IN ('active','pending') AND e.start_date <= '{$today}' AND (e.end_date IS NULL OR e.end_date >= '{$today}')) as embargo_until"
                    : 'NULL as embargo_until'),
                DB::raw(Schema::hasTable('object_security_classification')
                    ? '(SELECT sc.name FROM object_security_classification osc JOIN security_classification sc ON sc.id = osc.classification_id WHERE osc.object_id = io.id AND osc.active = 1 AND sc.level > 0 ORDER BY sc.level DESC LIMIT 1) as classification'
                    : 'NULL as classification'),
                DB::raw("CONCAT_WS(', ', ".implode(', ', array_map(
                    fn ($label, $set) => 'IF(io.id IN ('.(implode(',', array_map('intval', $set)) ?: '0').'), '.DB::getPdo()->quote($label).', NULL)',
                    [__('Community protocol'), __('Cultural restriction'), __('Rights policy')],
                    [TermProtocolService::restrictedRecordIds(), $this->gate->icipRestrictedIds(), $this->gate->odrlRestrictedIds()]
                )).') as other_reason'),
            )
            ->orderBy('io.identifier');

        return ['headings' => [
            'identifier' => __('Identifier'), 'title' => __('Title'), 'publication_status' => __('Publication status'),
            'embargo_until' => __('Embargo until'), 'classification' => __('Security classification'), 'other_reason' => __('Other reason'),
        ], 'query' => $q, 'date' => 'o.created_at'];
    }

    private function accession(string $culture): array
    {
        $q = DB::table('accession as a')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n as i18n', 'a.id', $culture))
            ->select('a.identifier', I18nFallback::col('i18n', 'title', 'title'), 'a.date as accession_date',
                I18nFallback::col('i18n', 'scope_and_content', 'scope'), 'a.created_at', 'a.updated_at')
            ->orderByDesc('a.created_at')->orderByDesc('a.id');

        return ['headings' => ['identifier' => __('Identifier'), 'title' => __('Title'), 'accession_date' => __('Accession date'),
            'scope' => __('Scope and content'), 'created_at' => __('Created'), 'updated_at' => __('Updated')], 'query' => $q, 'date' => 'a.created_at'];
    }

    private function authorityRecord(string $culture): array
    {
        $q = DB::table('actor')
            ->join('object as o', 'o.id', '=', 'actor.id')
            ->where('o.class_name', 'QubitActor')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $culture))
            ->select('actor.description_identifier as identifier', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                DB::raw($this->termName('actor.entity_type_id', $culture).' as entity_type'),
                I18nFallback::col('actor_i18n', 'dates_of_existence', 'dates'), 'o.created_at', 'o.updated_at')
            ->orderByDesc('o.created_at')->orderByDesc('actor.id');

        return ['headings' => ['identifier' => __('Identifier'), 'name' => __('Name'), 'entity_type' => __('Entity type'),
            'dates' => __('Dates of existence'), 'created_at' => __('Created'), 'updated_at' => __('Updated')], 'query' => $q, 'date' => 'o.created_at'];
    }

    private function donor(string $culture): array
    {
        $q = DB::table('donor')
            ->join('object as o', 'o.id', '=', 'donor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'donor.id', $culture))
            ->select(I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                DB::raw('(SELECT ci.email FROM contact_information ci WHERE ci.actor_id = donor.id ORDER BY ci.id LIMIT 1) as email'),
                DB::raw('(SELECT ci.telephone FROM contact_information ci WHERE ci.actor_id = donor.id ORDER BY ci.id LIMIT 1) as telephone'),
                'o.created_at', 'o.updated_at')
            ->orderByDesc('o.created_at')->orderByDesc('donor.id');

        return ['headings' => ['name' => __('Name'), 'email' => __('Email'), 'telephone' => __('Telephone'),
            'created_at' => __('Created'), 'updated_at' => __('Updated')], 'query' => $q, 'date' => 'o.created_at'];
    }

    private function informationObject(string $culture): array
    {
        $q = DB::table('information_object as io')
            ->join('object as o', 'o.id', '=', 'io.id')
            ->where('io.id', '!=', 1)
            ->tap(fn ($q) => TenantScope::apply($q, 'io.repository_id'))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->select('io.identifier', I18nFallback::col('i18n', 'title', 'title'),
                DB::raw($this->termName('io.level_of_description_id', $culture).' as level'),
                DB::raw($this->termName('(SELECT s.status_id FROM status s WHERE s.object_id = io.id AND s.type_id = '.TermId::STATUS_TYPE_PUBLICATION.' LIMIT 1)', $culture).' as publication_status'),
                'o.created_at', 'o.updated_at')
            ->orderByDesc('o.created_at')->orderByDesc('io.id');

        return ['headings' => ['identifier' => __('Identifier'), 'title' => __('Title'), 'level' => __('Level of description'),
            'publication_status' => __('Publication status'), 'created_at' => __('Created'), 'updated_at' => __('Updated')], 'query' => $q, 'date' => 'o.created_at'];
    }

    private function physicalStorage(string $culture): array
    {
        $q = DB::table('physical_object as po')
            ->join('object as o', 'o.id', '=', 'po.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as i18n', 'po.id', $culture))
            ->select(I18nFallback::col('i18n', 'name', 'name'), DB::raw($this->termName('po.type_id', $culture).' as type'),
                I18nFallback::col('i18n', 'location', 'location'), 'o.created_at', 'o.updated_at')
            ->orderByDesc('o.created_at')->orderByDesc('po.id');

        return ['headings' => ['name' => __('Name'), 'type' => __('Type'), 'location' => __('Location'),
            'created_at' => __('Created'), 'updated_at' => __('Updated')], 'query' => $q, 'date' => 'o.created_at'];
    }

    private function repository(string $culture): array
    {
        $q = DB::table('repository as r')
            ->join('object as o', 'o.id', '=', 'r.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'r.id', $culture))
            ->select('r.identifier', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), 'o.created_at', 'o.updated_at')
            ->orderByDesc('o.created_at')->orderByDesc('r.id');

        return ['headings' => ['identifier' => __('Identifier'), 'name' => __('Name'), 'created_at' => __('Created'), 'updated_at' => __('Updated')],
            'query' => $q, 'date' => 'o.created_at'];
    }

    private function spatialAnalysis(string $culture): array
    {
        $coord = fn (string $like) => "(SELECT COALESCE(MAX(CASE WHEN pi.culture = ".DB::getPdo()->quote($culture)." THEN pi.value END), MAX(pi.value)) FROM property p JOIN property_i18n pi ON pi.id = p.id WHERE p.object_id = io.id AND p.name LIKE '{$like}')";
        $q = DB::table('information_object as io')
            ->join('object as o', 'o.id', '=', 'io.id')
            ->where('io.id', '!=', 1)
            ->tap(fn ($q) => TenantScope::apply($q, 'io.repository_id'))
            ->whereExists(fn ($s) => $s->select(DB::raw(1))->from('property as p')->whereColumn('p.object_id', 'io.id')->where('p.name', 'like', '%latitude%'))
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->select('io.identifier', I18nFallback::col('i18n', 'title', 'title'),
                DB::raw($coord('%latitude%').' as latitude'), DB::raw($coord('%longitude%').' as longitude'))
            ->orderBy('io.identifier');

        return ['headings' => ['identifier' => __('Identifier'), 'title' => __('Title'), 'latitude' => __('Latitude'), 'longitude' => __('Longitude')],
            'query' => $q, 'date' => 'o.created_at'];
    }

    private function taxonomyAudit(string $culture): array
    {
        $q = DB::table('term as t')
            ->join('object as o', 'o.id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'taxonomy_i18n as tx', 't.taxonomy_id', $culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $culture))
            ->select(I18nFallback::col('tx', 'name', 'taxonomy'), I18nFallback::col('ti', 'name', 'term'), 'o.created_at', 'o.updated_at')
            ->orderByDesc('o.updated_at')->orderByDesc('t.id');

        return ['headings' => ['taxonomy' => __('Taxonomy'), 'term' => __('Term'), 'created_at' => __('Created'), 'updated_at' => __('Updated')],
            'query' => $q, 'date' => 'o.updated_at'];
    }

    private function updates(string $culture): array
    {
        $q = DB::table('ahg_audit_log')
            ->whereIn('action', ['create', 'update', 'delete', 'created', 'updated', 'deleted'])
            ->select('entity_type', DB::raw(self::auditTitle()), 'action', 'username', 'created_at')
            ->orderByDesc('created_at')->orderByDesc('id');

        return ['headings' => ['entity_type' => __('Record type'), 'entity_title' => __('Title'), 'action' => __('Action'),
            'username' => __('User'), 'created_at' => __('Date')], 'query' => $q, 'date' => 'created_at'];
    }

    private function user(string $culture): array
    {
        $q = DB::table('ahg_audit_log')
            ->select('username', 'action', 'created_at', 'entity_slug', DB::raw(self::auditTitle()), 'entity_type', 'module')
            ->orderByDesc('created_at')->orderByDesc('id');

        return ['headings' => ['username' => __('User'), 'action' => __('Action'), 'created_at' => __('Date'), 'entity_slug' => __('Record'),
            'entity_title' => __('Title'), 'entity_type' => __('Record type'), 'module' => __('Area')], 'query' => $q, 'date' => 'created_at'];
    }

    /** The title of an audit entry; older entries only hold it inside their details. */
    private static function auditTitle(): string
    {
        $paths = [];
        foreach (['after', 'before'] as $side) {
            foreach (['title', 'authorized_form_of_name', 'name'] as $field) {
                $paths[] = "NULLIF(JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.details.{$side}.{$field}')), 'null')";
            }
        }

        return 'COALESCE(entity_title, '.implode(', ', $paths).') as entity_title';
    }

    private function termName(string $idExpr, string $culture): string
    {
        $c = DB::getPdo()->quote($culture);
        $f = DB::getPdo()->quote(I18nFallback::fallback());

        return "(SELECT COALESCE(MAX(CASE WHEN ti.culture = {$c} THEN ti.name END), MAX(CASE WHEN ti.culture = {$f} THEN ti.name END)) FROM term_i18n ti WHERE ti.id = {$idExpr})";
    }
}
