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
        $rightsStatements = Schema::hasTable('rights_statement') ? DB::table('rights_statement')->orderBy('sort_order')->get() : collect();
        // #1464: was creative_commons_license, a second copy of the same eight
        // CC licences. rights_cc_license is the one the services already join
        // and that extended_rights.creative_commons_license_id resolves against;
        // ids are identical between the two, so this is a straight repoint.
        $ccLicenses = Schema::hasTable('rights_cc_license') ? DB::table('rights_cc_license')->orderBy('sort_order')->get() : collect();
        $tkLabels = Schema::hasTable('rights_tk_label') ? DB::table('rights_tk_label')->orderBy('sort_order')->get() : collect();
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
        $resource = $this->resourceFor($slug);
        $primaryId = DB::table('rights_record')->where('object_id', $resource->id)
            ->orderByDesc('is_primary')->orderByDesc('id')->value('id');

        return $primaryId
            ? redirect()->route('ext-rights.edit', [$slug, $primaryId])
            : redirect()->route('ext-rights.add', $slug);
    }

    public function batch()
    {
        $culture = app()->getLocale();
        $topLevelRecords = DB::table('information_object')
            ->join('information_object_i18n', 'information_object.id', '=', 'information_object_i18n.id')
            ->where('information_object.parent_id', 1)
            ->where('information_object_i18n.culture', $culture)
            ->select('information_object.id', 'information_object_i18n.title', 'information_object.identifier')
            ->orderBy('information_object_i18n.title')
            ->limit(500)
            ->get();

        // The blade renders $rs->name / $cc->name / $tk->name, but the base
        // tables only hold code/uri; the human-readable name lives in the
        // matching *_i18n tables. Join them so every row exposes a `name`.
        $rightsStatements = Schema::hasTable('rights_statement')
            ? DB::table('rights_statement as rs')
                ->leftJoin('rights_statement_i18n as rsi', function ($j) use ($culture) {
                    $j->on('rs.id', '=', 'rsi.rights_statement_id')->where('rsi.culture', '=', $culture);
                })
                ->select('rs.*', 'rsi.name')
                ->orderBy('rs.sort_order')
                ->get()
            : collect();
        // #1464: repointed from creative_commons_license (duplicate vocabulary).
        // Note the i18n key differs - rights_cc_license_i18n is keyed by `id`,
        // where creative_commons_license_i18n used a creative_commons_license_id
        // column.
        $ccLicenses = Schema::hasTable('rights_cc_license')
            ? DB::table('rights_cc_license as cc')
                ->leftJoin('rights_cc_license_i18n as cci', function ($j) use ($culture) {
                    $j->on('cc.id', '=', 'cci.id')->where('cci.culture', '=', $culture);
                })
                ->select('cc.*', 'cci.name', 'cci.description')
                ->orderBy('cc.sort_order')
                ->get()
            : collect();
        $tkLabels = Schema::hasTable('rights_tk_label')
            ? DB::table('rights_tk_label as tk')
                ->leftJoin('rights_tk_label_i18n as tki', function ($j) use ($culture) {
                    $j->on('tk.id', '=', 'tki.id')->where('tki.culture', '=', $culture);
                })
                ->select('tk.*', 'tki.name')
                ->orderBy('tk.sort_order')
                ->get()
            : collect();
        $donors = DB::table('donor')
            ->join('actor_i18n', 'donor.id', '=', 'actor_i18n.id')
            ->where('actor_i18n.culture', $culture)
            ->select('donor.id', 'actor_i18n.authorized_form_of_name as name')
            ->orderBy('name')
            ->get();

        $formOptions = app(ExtendedRightsService::class)->getFormOptions();

        return view('ahg-rights-holder-manage::extendedRights.batch', compact('topLevelRecords', 'rightsStatements', 'ccLicenses', 'tkLabels', 'donors', 'formOptions'));
    }

    public function batchStore(Request $request)
    {
        $request->validate([
            'batch_action' => 'required|in:assign,embargo,clear',
            'object_ids' => 'required',
            'rights_statement_id' => 'nullable|integer|exists:rights_statement,id',
            'creative_commons_id' => 'nullable|integer|exists:rights_cc_license,id',
            'rights_holder_id' => 'nullable|integer|exists:actor,id',
            'embargo_end_date' => 'nullable|date',
        ]);
        $ids = RightsFormMapper::objectIds($request->input('object_ids'));
        $opts = $request->only(['rights_statement_id', 'rights_holder_id', 'copyright_notice', 'tk_label_ids', 'embargo_type', 'embargo_reason', 'embargo_end_date']);
        $opts['cc_license_id'] = $request->input('creative_commons_id');
        $result = app(RightsBatchService::class)->run($request->input('batch_action'), $ids, $opts, $request->boolean('overwrite'), auth()->id());

        return redirect()->route('extended-rights.batch')->with('success', __('Processed :count object(s); :skipped skipped.', [
            'count' => $result['processed'], 'skipped' => $result['skipped'],
        ]));
    }

    public function clear(string $slug)
    {
        $resource = $this->resourceFor($slug);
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
        $resource = $this->resourceFor($slug);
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
        $objectId = $request->input('object_id');
        $embargo = null;
        if ($objectId && Schema::hasTable('embargo')) {
            $embargo = \AhgCore\Support\EmbargoScope::current(DB::table('embargo')->where('object_id', $objectId))->first();
        }

        return view('ahg-rights-holder-manage::extendedRights.embargo-status', compact('objectId', 'embargo'));
    }

    public function embargoes()
    {
        $embargoes = collect();
        if (Schema::hasTable('embargo')) {
            $embargoes = DB::table('embargo')
                ->where('is_active', true)
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'embargo.object_id', app()->getLocale()))
                ->leftJoin('slug', 'embargo.object_id', '=', 'slug.object_id')
                ->select('embargo.*', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
                ->orderBy('embargo.created_at', 'desc')
                ->get();
        }

        return view('ahg-rights-holder-manage::extendedRights.embargoes', compact('embargoes'));
    }

    public function expiringEmbargoes(Request $request)
    {
        $days = (int) $request->input('days', 30);
        $embargoes = [];
        if (Schema::hasTable('embargo')) {
            $embargoes = DB::table('embargo')
                ->where('is_active', true)
                ->whereNotNull('end_date')
                ->where('end_date', '>=', now())
                ->where('end_date', '<=', now()->addDays($days))
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'embargo.object_id', app()->getLocale()))
                ->leftJoin('slug', 'embargo.object_id', '=', 'slug.object_id')
                ->select('embargo.*', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
                ->orderBy('embargo.end_date')
                ->get()
                ->map(function ($e) {
                    $e->days_remaining = (int) now()->diffInDays($e->end_date, false);

                    return $e;
                })->toArray();
        }

        return view('ahg-rights-holder-manage::extendedRights.expiring-embargoes', compact('embargoes', 'days'));
    }

    public function export(Request $request)
    {
        $culture = app()->getLocale();
        $topLevelRecords = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->where('information_object.parent_id', 1)
            ->select('information_object.id', I18nFallback::col('information_object_i18n', 'title', 'title'), 'information_object.identifier')
            ->orderBy(I18nFallback::col('information_object_i18n', 'title'))
            ->limit(500)
            ->get();

        $stats = ['total_with_rights' => 0, 'inherited_rights' => 0];

        return view('ahg-rights-holder-manage::extendedRights.export', compact('topLevelRecords', 'stats'));
    }

    public function liftEmbargo(int $id)
    {
        if (Schema::hasTable('embargo')) {
            DB::table('embargo')->where('id', $id)->update([
                'is_active' => false,
                'lifted_at' => now(),
                'lifted_by' => auth()->id(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('extended-rights.embargoes')->with('success', __('Embargo lifted successfully.'));
    }

    private function resourceFor(string $slug): object
    {
        $id = DB::table('slug')->where('slug', $slug)->value('object_id');
        if (! $id || ! DB::table('information_object')->where('id', $id)->exists()) {
            abort(404);
        }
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
        ];

        if (Schema::hasTable('rights_record')) {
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
                ->where('end_date', '<=', now()->addDays(30))->where('end_date', '>=', now())->count();
        }

        return $stats;
    }
}
