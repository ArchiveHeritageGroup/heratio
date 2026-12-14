<?php

/**
 * ConditionSyncAdminController - the staff side of the ConAss condition sync:
 * dashboard, profile-to-repository links, the match queue, and each synced
 * check with its fields, photos (annotations drawn) and final reports.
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

namespace AhgCondition\Controllers;

use AhgCondition\Services\ConditionSyncException;
use AhgCondition\Services\ConditionSyncService;
use AhgCore\Services\AclService;
use AhgCore\Support\I18nFallback;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ConditionSyncAdminController extends Controller
{
    public function __construct(private ConditionSyncService $sync)
    {
    }

    public function index()
    {
        $culture = app()->getLocale();

        return view('ahg-condition::sync.index', [
            'sources' => DB::table('condition_sync_log as l')->leftJoin('ahg_api_key as k', 'k.id', '=', 'l.api_key_id')
                ->selectRaw("l.api_key_id, k.name, MAX(l.created_at) AS last_at, COUNT(*) AS calls, SUM(l.result IN ('refused','invalid','error')) AS failures")
                ->groupBy('l.api_key_id', 'k.name')->get(),
            'counts' => DB::table('condition_sync_link')->selectRaw('kind, COUNT(*) AS n')->groupBy('kind')->pluck('n', 'kind'),
            'failures' => DB::table('condition_sync_log')->whereIn('result', ['refused', 'invalid', 'error'])->orderByDesc('id')->limit(20)->get(),
            'queue' => DB::table('condition_sync_queue')->where('status', 'queued')->orderBy('id')->get(),
            'profiles' => DB::table('condition_sync_profile as p')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as a', 'p.repository_id', $culture))
                ->orderBy('p.name')->get(['p.*', I18nFallback::col('a', 'authorized_form_of_name', 'repository_name')]),
            'repositories' => DB::table('repository as r')->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as a', 'r.id', $culture))
                ->get(['r.id', I18nFallback::col('a', 'authorized_form_of_name', 'name')])->filter(fn ($r) => (string) $r->name !== '')
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->pluck('name', 'id'),
            'checks' => DB::table('condition_sync_link as l')->join('spectrum_condition_check as c', 'c.id', '=', 'l.local_id')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i', 'c.object_id', $culture))
                ->where('l.kind', 'check')->orderByDesc('c.check_date')->limit(100)
                ->get(['c.id', 'c.object_id', 'c.check_date', 'c.overall_condition', 'c.checked_by', I18nFallback::col('i', 'title', 'title'), 'l.external_id']),
            'reports' => DB::table('condition_sync_report')->orderByDesc('generated_at')->limit(50)->get(),
            'templates' => DB::table('condition_sync_template')->orderBy('code')->orderByDesc('version')->get(['code', 'version', 'template_id', 'app_version', 'created_at']),
        ]);
    }

    public function linkProfile(Request $request, int $id)
    {
        $data = $request->validate(['repository_id' => 'nullable|integer|exists:repository,id']);
        DB::table('condition_sync_profile')->where('id', $id)->update(['repository_id' => $data['repository_id'] ?? null]);

        return back()->with('success', __('Profile link saved. Queued assessments of this profile are matched again on their next sync, or when you retry them below.'));
    }

    /** Link a queued assessment to a record (slug, identifier or id); remembered for later syncs. */
    public function resolve(Request $request, int $id)
    {
        $data = $request->validate(['record' => 'required|string|max:255']);
        $ref = trim($data['record']);
        $objectId = ctype_digit($ref) && DB::table('information_object')->where('id', (int) $ref)->exists() ? (int) $ref
            : (int) (\AhgCore\Models\Slug::idFor($ref) ?: DB::table('information_object')->where('identifier', $ref)->value('id'));
        if (! $objectId || ! DB::table('information_object')->where('id', $objectId)->exists()) {
            return back()->withErrors(['record' => __('No record with that slug, identifier or id.')]);
        }
        try {
            $result = $this->sync->resolveQueued($id, $objectId, auth()->id());
        } catch (ConditionSyncException $e) {
            return back()->withErrors(['record' => $e->getMessage()]);
        }

        return back()->with('success', __('Linked. The assessment is now condition check :id, and later syncs of this item go straight to the record.', ['id' => $result['check_id'] ?? '-']));
    }

    /** Try every queued assessment again (after linking a profile, for example). */
    public function retry()
    {
        $done = 0;
        foreach (DB::table('condition_sync_queue')->where('status', 'queued')->get() as $item) {
            $result = $this->sync->putAssessment($item->external_id, json_decode($item->payload, true));
            $done += ($result['status'] ?? '') !== 'queued' ? 1 : 0;
        }

        return back()->with('success', __(':n queued assessment(s) matched.', ['n' => $done]));
    }

    public function check(int $id)
    {
        $check = DB::table('spectrum_condition_check')->where('id', $id)->first();
        abort_unless($check && AclService::hasPermission((int) auth()->id(), 'read', (int) $check->object_id), 404);
        $link = DB::table('condition_sync_link')->where('kind', 'check')->where('local_id', $id)->first();
        $fields = DB::table('spectrum_condition_template_section as s')
            ->join('spectrum_condition_template_field as f', 'f.section_id', '=', 's.id')
            ->leftJoin('spectrum_condition_check_data as d', fn ($j) => $j->on('d.field_id', '=', 'f.id')->where('d.condition_check_id', $id))
            ->where('s.template_id', $check->template_id)->orderBy('s.sort_order')->orderBy('f.sort_order')
            ->get(['s.name as section', 'f.field_name', 'f.field_label', 'd.field_value']);
        $covering = $link ? strstr($link->external_id, '@', true) : null;

        return view('ahg-condition::sync.check', [
            'check' => $check,
            'title' => DB::table('information_object_i18n')->where('id', $check->object_id)->whereNotNull('title')
                ->orderByRaw('culture = ? DESC, culture = ? DESC', [app()->getLocale(), (string) config('app.fallback_locale', 'en')])->value('title'),
            'slug' => DB::table('slug')->where('object_id', $check->object_id)->value('slug'),
            'link' => $link,
            'template' => $link ? DB::table('condition_sync_template')->where('id', $link->template_version_id)->first() : null,
            'fields' => $fields->groupBy('section'),
            'photos' => DB::table('spectrum_condition_photo')->where('condition_check_id', $id)->where('source_type', 'conass')->orderBy('id')->get(),
            'reports' => $covering ? DB::table('condition_sync_report')->whereJsonContains('covers', $covering)->orderByDesc('generated_at')->get() : collect(),
        ]);
    }

    /** Staff only, streamed: these files are never in a served folder. */
    public function photo(int $id)
    {
        $photo = DB::table('spectrum_condition_photo')->where('id', $id)->where('source_type', 'conass')->first();
        $objectId = $photo ? DB::table('spectrum_condition_check')->where('id', $photo->condition_check_id)->value('object_id') : null;
        abort_unless($photo && $objectId && AclService::hasPermission((int) auth()->id(), 'read', (int) $objectId), 404);

        return $this->stream((string) $photo->file_path, (string) ($photo->mime_type ?: 'application/octet-stream'), (string) $photo->original_filename);
    }

    public function report(int $id)
    {
        $report = DB::table('condition_sync_report')->where('id', $id)->first();
        abort_unless($report, 404);

        return $this->stream((string) $report->file_path, 'application/pdf', (string) ($report->original_filename ?: 'report.pdf'));
    }

    private function stream(string $path, string $mime, string $name)
    {
        $root = realpath(ConditionSyncService::storageRoot());
        $real = realpath($path);
        abort_unless($root && $real && str_starts_with($real, $root.'/') && is_file($real), 404);

        return response()->file($real, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addcslashes(basename($name) ?: 'file', '"\\').'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
