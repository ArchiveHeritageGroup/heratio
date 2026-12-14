<?php

/**
 * RightsExportService - one list of everything that governs a record, for the
 * rights browse page, the CSV and the JSON-LD.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 * Licensed under the GNU Affero General Public License v3 or later.
 */

namespace AhgExtendedRights\Services;

use AhgCore\Support\I18nFallback;
use AhgReports\Services\ReportExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RightsExportService
{
    public function __construct(protected ExtendedRightsService $rights) {}

    /** What the list can be narrowed to: the stores the rows come from. */
    public static function kinds(): array
    {
        return [
            'rights_statement' => __('Rights Statements'),
            'cc_license' => __('CC Licenses'),
            'tk_label' => __('TK Labels'),
            'embargo' => __('Active Embargoes'),
        ];
    }

    /**
     * Rows: object_id, title, slug, kind, rights_type, rights_value, start_date, end_date.
     * Without a kind: every rights record, label and embargo in force.
     *
     * ponytail: built in memory; stream per store if a site passes ~100k rights rows.
     */
    public function rows(?string $kind = null, array $objectIds = [], ?int $repositoryId = null, ?string $q = null): Collection
    {
        $kind = array_key_exists((string) $kind, self::kinds()) ? $kind : null;
        $opts = $this->rights->getFormOptions();
        $rows = collect();

        if ($kind === null || $kind === 'rights_statement' || $kind === 'cc_license') {
            $query = DB::table('rights_record as r')
                ->leftJoin('rights_statement as rs', 'rs.id', '=', 'r.rights_statement_id')
                ->leftJoin('rights_cc_license as cc', 'cc.id', '=', 'r.cc_license_id')
                ->tap(fn ($w) => I18nFallback::join($w, 'information_object_i18n as ioi', 'r.object_id'))
                ->leftJoin('slug as s', 's.object_id', '=', 'r.object_id')
                ->select('r.*', 's.slug', 'rs.code as rs_code', 'cc.code as cc_code', I18nFallback::col('ioi', 'title', 'title'))
                ->orderBy('r.id');
            if ($kind) {
                $query->whereNotNull($kind === 'cc_license' ? 'r.cc_license_id' : 'r.rights_statement_id');
            }
            $rows = $rows->concat($query->get()->map(fn ($r) => (object) [
                'object_id' => $r->object_id, 'title' => $r->title, 'slug' => $r->slug, 'kind' => 'rights_record',
                'rights_type' => $opts['basis_options'][$r->basis] ?? ucfirst((string) $r->basis),
                'rights_value' => ($kind === 'cc_license' ? $r->cc_code : null)
                    ?? $r->rs_code ?? $r->cc_code ?? $r->license_identifier ?? $r->copyright_holder
                    ?? $r->statute_citation ?? $r->donor_name ?? $r->policy_identifier
                    ?? ($opts['copyright_status_options'][$r->copyright_status] ?? $r->copyright_status),
                'start_date' => $r->start_date, 'end_date' => $r->end_date,
            ]));
        }
        if ($kind === null || $kind === 'tk_label') {
            $rows = $rows->concat($this->rights->tkAssignmentQuery()->get()->map(fn ($r) => (object) [
                'object_id' => $r->object_id, 'title' => $r->object_title, 'slug' => $r->object_slug, 'kind' => 'tk_label',
                'rights_type' => __('TK Label'), 'rights_value' => trim($r->code.' '.$r->name),
                'start_date' => substr((string) $r->created_at, 0, 10) ?: null, 'end_date' => null,
            ]));
        }
        if ($kind === null || $kind === 'embargo') {
            $rows = $rows->concat($this->rights->getActiveEmbargoes('active')->map(fn ($r) => (object) [
                'object_id' => $r->object_id, 'title' => $r->object_title, 'slug' => $r->slug, 'kind' => 'embargo',
                'rights_type' => __('Embargo'),
                'rights_value' => $opts['embargo_type_options'][$r->embargo_type] ?? $r->embargo_type,
                'start_date' => $r->start_date, 'end_date' => $r->end_date,
            ]));
        }

        if ($objectIds) {
            $rows = $rows->whereIn('object_id', $objectIds);
        }
        if ($repositoryId) {
            $in = DB::table('information_object')->where('repository_id', $repositoryId)
                ->whereIn('id', $rows->pluck('object_id')->unique()->all())->pluck('id', 'id');
            $rows = $rows->filter(fn ($r) => isset($in[$r->object_id]));
        }
        if (($q = trim((string) $q)) !== '') {
            $rows = $rows->filter(fn ($r) => (string) $r->object_id === $q || mb_stripos((string) $r->title, $q) !== false);
        }

        return $rows->values();
    }

    /**
     * The download both export screens post: object_id / id, ids[], type,
     * repository and format (csv or json-ld).
     */
    public function download(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $request->validate([
            'object_id' => 'nullable|integer', 'id' => 'nullable|integer',
            'ids' => 'nullable|array', 'ids.*' => 'integer', 'repository' => 'nullable|integer',
            'type' => 'nullable|string|max:40', 'format' => 'nullable|string|max:20',
        ]);
        $single = (int) ($request->input('object_id') ?: $request->input('id'));
        $ids = $single ? [$single] : array_map('intval', (array) $request->input('ids', []));
        $base = 'rights_export_'.date('Y-m-d');

        if ($request->input('format') === 'json-ld') {
            if ($single) {
                abort_unless(DB::table('information_object')->where('id', $single)->exists(), 404);
                $doc = $this->rights->exportJsonLd($single);
            } else {
                $doc = $this->dataset($this->rows($request->input('type'), $ids, (int) $request->input('repository') ?: null));
            }

            return response()->json($doc, 200, [
                'Content-Type' => 'application/ld+json',
                'Content-Disposition' => 'attachment; filename="'.$base.'.jsonld"',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $rows = $this->rows($request->input('type'), $ids, (int) $request->input('repository') ?: null);

        return app(ReportExporter::class)->csv([
            'object_id' => __('Object ID'), 'title' => __('Title'), 'rights_type' => __('Type'),
            'rights_value' => __('Value'), 'start_date' => __('Start Date'), 'end_date' => __('End Date'),
        ], $rows->map(fn ($r) => (array) $r), $base.'.csv');
    }

    private function dataset(Collection $rows): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Dataset',
            'name' => config('app.name').' - '.__('Rights'),
            'dateCreated' => date('c'),
            'hasPart' => $rows->groupBy('object_id')->map(fn ($group, $id) => [
                '@type' => 'CreativeWork',
                '@id' => $group[0]->slug ? url('/'.$group[0]->slug) : null,
                'identifier' => (string) $id,
                'name' => $group[0]->title,
                'usageInfo' => $group->map(fn ($r) => array_filter([
                    '@type' => 'CreativeWork', 'additionalType' => $r->rights_type, 'name' => $r->rights_value,
                    'temporalCoverage' => $r->start_date || $r->end_date ? ($r->start_date ?: '..').'/'.($r->end_date ?: '..') : null,
                ]))->values()->all(),
            ])->values()->all(),
        ];
    }
}
