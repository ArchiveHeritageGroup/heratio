<?php

/**
 * ExtendedRightsController - Controller for Heratio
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

namespace AhgRightsHolderManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;
use AhgExtendedRights\Services\ExtendedRightsService;
use AhgExtendedRights\Services\RightsBatchService;
use AhgExtendedRights\Services\RightsFormMapper;

class ExtendedRightsController extends Controller
{
    public function index()
    {
        $rights = app(ExtendedRightsService::class);
        $rightsStatements = $rights->getRightsStatements();
        $ccLicenses = $rights->getCcLicenses();
        $tkLabels = $rights->getTkLabels();
        $stats = $this->getStats();

        return view('ahg-rights-holder-manage::extendedRights.index', compact('rightsStatements', 'ccLicenses', 'tkLabels', 'stats'));
    }

    public function dashboard()
    {
        $stats = $this->getStats();

        return view('ahg-rights-holder-manage::extendedRights.dashboard', compact('stats'));
    }

    public function view(string $slug)
    {
        $resource = $this->resourceFor($slug);
        $rights = app(ExtendedRightsService::class);
        $primary = $rights->getExtendedRights($resource->id)->first();
        $tkLabels = $rights->getTkLabelsForObject($resource->id);
        $embargo = $rights->getEmbargo($resource->id);
        $formOptions = $rights->getFormOptions();
        $canEdit = \AhgCore\Services\AclService::check($resource, 'update');

        return view('ahg-rights-holder-manage::extendedRights.view', compact('resource', 'primary', 'tkLabels', 'embargo', 'formOptions', 'canEdit'));
    }

    /**
     * The PSIS-equivalent edit URL. Editing happens in the rights editor; this
     * opens the primary record there, or a new one when there is none (it used
     * to show the read-only page again, so Edit went nowhere).
     */
    public function edit(string $slug)
    {
        $resource = $this->resourceFor($slug, 'update');
        $primaryId = DB::table('rights_record')->where('object_id', $resource->id)
            ->orderByDesc('is_primary')->orderByDesc('id')->value('id');

        return $primaryId
            ? redirect()->route('ext-rights.edit', [$slug, $primaryId])
            : redirect()->route('ext-rights.add', $slug);
    }

    public function batch()
    {
        return view('ahg-rights-holder-manage::extendedRights.batch', app(ExtendedRightsService::class)->batchFormData());
    }

    public function batchStore(Request $request)
    {
        [$level, $message] = app(RightsBatchService::class)->fromRequest($request);

        return redirect()->route('extended-rights.batch')->with($level, $message);
    }

    public function clear(string $slug)
    {
        $resource = $this->resourceFor($slug, 'delete');
        $rights = app(ExtendedRightsService::class);
        $primary = $rights->getExtendedRights($resource->id)->first();
        $currentRights = (object) [
            'rights_statement' => $primary->rights_statement_name ?? null,
            'cc_license' => $primary->cc_license_code ?? null,
            'tk_labels' => $rights->getTkLabelsForObject($resource->id)->all(),
            'rights_holder' => $primary->rights_holder ?? null,
        ];

        return view('ahg-rights-holder-manage::extendedRights.clear', compact('resource', 'currentRights'));
    }

    /** Remove every rights record of the record. TK labels and embargoes are kept. */
    public function clearStore(string $slug)
    {
        $resource = $this->resourceFor($slug, 'delete');
        app(RightsBatchService::class)->run('clear', [$resource->id], [], true, auth()->id());

        return redirect()->route('extended-rights.view', $slug)->with('success', __('Extended rights cleared.'));
    }

    public function embargoBlocked()
    {
        $embargoInfo = ['type_label' => 'Access Restricted', 'public_message' => '', 'is_perpetual' => false, 'end_date' => null];

        return view('ahg-rights-holder-manage::extendedRights.embargo-blocked', compact('embargoInfo'));
    }

    public function embargoStatus(Request $request)
    {
        $objectId = (int) $request->input('object_id');
        $embargo = null;
        if ($objectId) {
            \AhgCore\Services\UploadFolders::authorise($objectId);
        }
        if ($objectId && Schema::hasTable('embargo')) {
            $embargo = \AhgCore\Support\EmbargoScope::current(DB::table('embargo')->where('object_id', $objectId))->first();
        }

        $record = ! $objectId ? null : DB::table('information_object as io')->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->tap(fn ($q) => \AhgCore\Support\I18nFallback::join($q, 'information_object_i18n as i', 'io.id'))
            ->where('io.id', $objectId)->first(['s.slug', \AhgCore\Support\I18nFallback::col('i', 'title', 'title')]);

        return view('ahg-rights-holder-manage::extendedRights.embargo-status', compact('objectId', 'embargo', 'record'));
    }

    public function embargoes()
    {
        $rights = app(ExtendedRightsService::class);
        $embargoes = $rights->embargoQuery('active')->paginate(50);
        $formOptions = $rights->getFormOptions();

        return view('ahg-rights-holder-manage::extendedRights.embargoes', compact('embargoes', 'formOptions'));
    }

    public function expiringEmbargoes(Request $request)
    {
        $days = min(365, max(1, (int) $request->input('days', 30)));
        $rights = app(ExtendedRightsService::class);
        $embargoes = $rights->getExpiringEmbargoes($days);
        $formOptions = $rights->getFormOptions();

        return view('ahg-rights-holder-manage::extendedRights.expiring-embargoes', compact('embargoes', 'days', 'formOptions'));
    }

    /** The export page; with a format (sent by both its forms) the file itself. */
    public function export(Request $request)
    {
        if ($request->filled('format')) {
            return app(\AhgExtendedRights\Services\RightsExportService::class)->download($request);
        }
        $rights = app(ExtendedRightsService::class);
        $topLevelRecords = $rights->topLevelRecords();
        $stats = $rights->getStatistics();

        return view('ahg-rights-holder-manage::extendedRights.export', compact('topLevelRecords', 'stats'));
    }

    public function liftEmbargo(int $id)
    {
        $embargo = DB::table('embargo')->where('id', $id)->first();
        abort_unless($embargo, 404);
        \AhgCore\Services\UploadFolders::authorise((int) $embargo->object_id, 'update');
        $ok = app(\AhgExtendedRights\Services\EmbargoService::class)->liftEmbargo($id, (int) auth()->id(), '');

        return redirect()->route('extended-rights.embargoes')->with($ok ? 'success' : 'error',
            $ok ? __('Embargo lifted successfully.') : __('This embargo was already lifted.'));
    }

    /** SECURITY: 404 when the user may not read the record, 403 when not $action it. */
    private function resourceFor(string $slug, string $action = 'read'): object
    {
        $id = DB::table('slug')->where('slug', $slug)->value('object_id');
        if (! $id || ! DB::table('information_object')->where('id', $id)->exists()) {
            abort(404);
        }
        \AhgCore\Services\UploadFolders::authorise((int) $id, $action);
        $title = DB::table('information_object_i18n')->where('id', $id)
            ->orderByRaw('culture = ? desc', [app()->getLocale()])->value('title');

        return (object) ['slug' => $slug, 'id' => (int) $id, 'title' => $title];
    }

    private function getStats(): object
    {
        $stats = (object) [
            'total_objects' => DB::table('information_object')->where('id', '!=', 1)->count(),
            'with_rights_statement' => 0,
            'with_creative_commons' => 0,
            'with_tk_labels' => 0,
            'active_embargoes' => 0,
            'expiring_soon' => 0,
            'by_rights_statement' => [],
            'by_cc_license' => [],
            'with_rights' => 0,
        ];

        if (Schema::hasTable('rights_record')) {
            $stats->with_rights = DB::table('rights_record')->distinct()->count('object_id');
            $overall = app(ExtendedRightsService::class)->getStatistics();
            $named = fn ($list, $names) => collect($list)->map(fn ($n, $code) => (object) ['code' => $code, 'name' => $names->firstWhere('code', $code)->name ?? '', 'count' => $n])->values()->all();
            $stats->by_rights_statement = $named($overall['by_rights_statement'], app(ExtendedRightsService::class)->getRightsStatements());
            $stats->by_cc_license = $named($overall['by_cc_license'], app(ExtendedRightsService::class)->getCcLicenses());
            $stats->with_rights_statement = DB::table('rights_record')->whereNotNull('rights_statement_id')->distinct('object_id')->count('object_id');
            $stats->with_creative_commons = DB::table('rights_record')->whereNotNull('cc_license_id')->distinct('object_id')->count('object_id');
        }
        // heratio#1588: records carrying a TK/BC label in any of the three label
        // stores (ICIP, rights, extended rights). It was never computed and
        // always read 0.
        $tkIds = [];
        foreach ([
            ['icip_tk_label', 'information_object_id', null],
            ['rights_object_tk_label', 'object_id', null],
            ['extended_rights_tk_label', 'er.object_id', 'extended_rights'],
        ] as [$table, $col, $join]) {
            if (! Schema::hasTable($table) || ($join && ! Schema::hasTable($join))) {
                continue;
            }
            $q = DB::table($table.($join ? ' as t' : ''));
            if ($join) {
                $q->join($join.' as er', 'er.id', '=', 't.extended_rights_id');
            }
            foreach ($q->distinct()->pluck($col) as $id) {
                $tkIds[(int) $id] = true;
            }
        }
        $stats->with_tk_labels = count($tkIds);

        if (Schema::hasTable('embargo')) {
            $stats->active_embargoes = \AhgCore\Support\EmbargoScope::current(DB::table('embargo'))->count();
            $stats->expiring_soon = \AhgCore\Support\EmbargoScope::current(DB::table('embargo'))->whereNotNull('end_date')
                ->whereDate('end_date', '<=', now()->addDays(30))->whereDate('end_date', '>=', now())->count();
        }

        return $stats;
    }
}
