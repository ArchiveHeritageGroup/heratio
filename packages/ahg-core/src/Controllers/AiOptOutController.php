<?php

/**
 * AiOptOutController - Heratio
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
 */

namespace AhgCore\Controllers;

use AhgCore\Models\Slug;
use AhgCore\Services\AclService;
use AhgCore\Services\AiOptOutService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * heratio#1803: staff list of records and repositories whose AI processing is
 * switched off, with add and remove. A flag covers everything below the record,
 * or everything a repository holds.
 */
class AiOptOutController extends Controller
{
    public function index()
    {
        $rows = AiOptOutService::available()
            ? DB::table(AiOptOutService::TABLE.' as o')
                ->leftJoin('object as ob', 'ob.id', '=', 'o.object_id')
                ->leftJoin('information_object_i18n as ioi', function ($j) {
                    $j->on('ioi.id', '=', 'o.object_id')->where('ioi.culture', '=', app()->getLocale());
                })
                ->leftJoin('actor_i18n as ai', function ($j) {
                    $j->on('ai.id', '=', 'o.object_id')->where('ai.culture', '=', app()->getLocale());
                })
                ->leftJoin('slug as s', 's.object_id', '=', 'o.object_id')
                ->leftJoin('user as u', 'u.id', '=', 'o.set_by')
                ->orderByDesc('o.updated_at')
                ->get(['o.object_id', 'o.reason', 'o.updated_at', 'ob.class_name', 'ioi.title', 'ai.authorized_form_of_name as repo_name', 's.slug', 'u.username'])
            : collect();

        return view('ahg-core::ai-optout.index', [
            'rows' => $rows,
            'available' => AiOptOutService::available(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'target' => 'required|string|max:255',
            'reason' => 'nullable|string|max:1000',
            'return' => 'nullable|in:back',
        ]);
        $id = $this->targetId(trim($data['target']));
        if (! $id) {
            return back()->withInput()->withErrors(['target' => __('No record or repository has that address or id.')]);
        }
        abort_unless(AclService::hasPermission((int) auth()->id(), 'update', $id), 403);
        AiOptOutService::save($id, true, $data['reason'] ?? null, (int) auth()->id());
        $notice = __('AI processing is now switched off for it and everything below it.');

        return ($data['return'] ?? null) === 'back' ? back()->with('notice', $notice) : redirect()->route('ai-optout.index')->with('notice', $notice);
    }

    public function destroy(Request $request, int $id)
    {
        abort_unless(AclService::hasPermission((int) auth()->id(), 'update', $id), 403);
        AiOptOutService::save($id, false, null, (int) auth()->id());
        $notice = __('AI processing is allowed again (unless a parent record or the repository is switched off).');

        return $request->input('return') === 'back' ? back()->with('notice', $notice) : redirect()->route('ai-optout.index')->with('notice', $notice);
    }

    /** A record or repository, given by slug, full record address or numeric id. */
    private function targetId(string $target): int
    {
        if (preg_match('#^https?://#', $target)) {
            $target = trim((string) parse_url($target, PHP_URL_PATH), '/');
            $target = (string) preg_replace('#^repository/#', '', $target);
        }
        $id = ctype_digit($target) ? (int) $target : (int) Slug::idFor($target);
        if ($id <= 0) {
            return 0;
        }
        $class = DB::table('object')->where('id', $id)->value('class_name');

        return in_array($class, ['QubitInformationObject', 'QubitRepository'], true) ? $id : 0;
    }
}
