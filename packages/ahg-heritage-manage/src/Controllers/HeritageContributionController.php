<?php

/**
 * HeritageContributionController - heritage contributions and access requests: contribute, my contributions and access requests, request access, contributor login, registration, verification and profiles, review queue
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

namespace AhgHeritageManage\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;
use AhgHeritageManage\Services\HeritageAccessAdminService;
use AhgHeritageManage\Services\HeritageContributionService;

/**
 * heritage contributions and access requests: contribute, my contributions and access requests, request access, contributor login, registration, verification and profiles, review queue
 *
 * Split out of HeritageController (shared code in HeritageControllerBase).
 */
class HeritageContributionController extends HeritageControllerBase
{
    public function __construct(private HeritageContributionService $contributions)
    {
    }

    /** No record chosen: contributions are made from a record, so send the user to find one. */
    public function contribute()
    {
        return redirect()->route('heritage.search')->with('info', __('Find a record, then choose Contribute on it.'));
    }

    /**
     * Contribute to a record (GET shows the form, POST saves). The form posts
     * here; it had no action and no script, so nothing was ever submitted.
     */
    public function contributeToItem(Request $request, string $slug)
    {
        $item = $this->itemBySlug($slug);
        abort_unless($item, 404);

        if ($request->isMethod('post')) {
            $v = $request->validate([
                'type_code' => 'required|string|exists:heritage_contribution_type,code',
                'content' => 'required|array',
                'content.*' => 'nullable',
            ]);
            try {
                $this->contributions->submit((int) auth()->id(), (int) $item->id, $v['type_code'], (array) $v['content']);
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->with('error', __('Choose a contribution type and fill in the contribution.'));
            }

            return redirect()->route('heritage.my-contributions')->with('success', __('Contribution submitted successfully'));
        }

        $contributor = $this->contributions->contributorForUser((int) auth()->id());
        $approved = DB::table('heritage_contribution')->where('information_object_id', $item->id)->where('status', 'approved')
            ->orderByDesc('id')->limit(5)->pluck('id')->map(fn ($id) => $this->contributions->find((int) $id))->filter()->values()->all();

        return view('ahg-heritage-manage::contribute', [
            'item' => $item,
            'slug' => $slug,
            'thumbnail' => $item->thumbnail,
            'contributorId' => $contributor->id ?? null,
            'contributorName' => $contributor->display_name ?? null,
            'opportunities' => $this->contributions->opportunities((int) $item->id),
            'existingContributions' => $approved,
            'selectedType' => $request->query('type', 'transcription'),
            'relationshipOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_relationship', []),
            'confidenceOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_confidence', []),
            'contextTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_context_type', []),
        ]);
    }

    private function itemBySlug(string $slug): ?object
    {
        $item = DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->leftJoin('digital_object as do', function ($join) {
                $join->on('io.id', '=', 'do.object_id')->whereNull('do.parent_id');
            })
            ->where('s.slug', $slug)->where('io.id', '>', 1)
            ->tap(fn ($q) => \AhgCore\Services\AclService::addFilterDraftsCriteria($q, 'io.id'))
            ->select('io.id', 's.slug', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'),
                'do.path as thumbnail_path', 'do.name as thumbnail_name')
            ->first();
        if ($item) {
            $item->thumbnail = ($item->thumbnail_path && $item->thumbnail_name)
                ? rtrim($item->thumbnail_path, '/').'/'.pathinfo($item->thumbnail_name, PATHINFO_FILENAME).'_142.jpg' : null;
        }

        return $item;
    }

    /** The signed-in user's contributions, filterable by status. */
    public function myContributions(Request $request)
    {
        [$contributionData, $profile] = $this->contributions->mine((int) auth()->id(), $request->query('status'));

        return view('ahg-heritage-manage::my-contributions', compact('contributionData', 'profile'));
    }

    /**
     * The signed-in user's heritage access requests, filterable by status.
     * The view reads $requestData['requests'] (its own @php block rebinds
     * $requests from it), so a bare $requests always rendered "none found".
     */
    public function myAccessRequests(Request $request)
    {
        $q = DB::table('heritage_access_request as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'r.object_id', app()->getLocale()))
            ->leftJoin('slug as s', 's.object_id', '=', 'r.object_id')
            ->leftJoin('heritage_purpose as p', 'p.id', '=', 'r.purpose_id')
            ->where('r.user_id', Auth::id());
        if (in_array($request->query('status'), ['pending', 'approved', 'denied', 'expired'], true)) {
            $q->where('r.status', $request->query('status'));
        }
        $requests = $q->orderByDesc('r.created_at')
            ->select('r.*', I18nFallback::col('ioi', 'title', 'object_title'), 's.slug', DB::raw('COALESCE(p.name, r.purpose_text) as purpose_name'))
            ->get()->all();

        return view('ahg-heritage-manage::my-access-requests', ['requestData' => ['requests' => $requests, 'total' => count($requests)]]);
    }

    /** Request access by record id: the form lives on the slug route, which also saves it. */
    public function requestAccess(?int $id = null)
    {
        $slug = $id ? DB::table('slug')->where('object_id', $id)->value('slug') : null;
        abort_unless($slug, 404);

        return redirect()->route('heritage.access-request', $slug);
    }

    /**
     * Request access to an item by slug (GET shows form, POST submits).
     * Purposes come from heritage_purpose; the old code read
     * heritage_access_purpose, which has no name column, so the required
     * Purpose list was always empty and no request could be sent.
     */
    public function requestAccessBySlug(Request $request, string $slug)
    {
        $object = DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->where('s.slug', $slug)->where('io.id', '>', 1)
            ->tap(fn ($q) => \AhgCore\Services\AclService::addFilterDraftsCriteria($q, 'io.id'))
            ->select('io.id', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
            ->first();
        abort_unless($object, 404);
        $access = app(HeritageAccessAdminService::class);

        if ($request->isMethod('post')) {
            if (! auth()->check()) {
                return redirect()->route('login');
            }
            $v = $request->validate([
                'purpose_id' => 'required|integer|exists:heritage_purpose,id',
                'justification' => 'required|string|max:5000',
                'research_description' => 'nullable|string|max:5000',
                'institution_affiliation' => 'nullable|string|max:255',
            ]);
            $access->createRequest((int) auth()->id(), (int) $object->id, $v);

            return redirect()->route('heritage.my-access-requests')->with('success', __('Access request submitted successfully'));
        }

        return view('ahg-heritage-manage::request-access', ['resource' => $object, 'purposes' => $access->purposes()]);
    }

    public function contributorLogin() { return redirect()->route('login'); }

    /**
     * Contributions are made with a normal site account, so this is the site's
     * own sign-up. (The old form stored a password nobody could sign in with and
     * promised a verification e-mail that was never sent.)
     */
    public function contributorRegister()
    {
        return \App\Auth\SecuritySettings::registrationEnabled()
            ? redirect()->route('register')
            : redirect()->route('login')->with('warning', __('New accounts are created by the administrators of this site. Please sign in, or ask them for an account.'));
    }

    /** A contributor's public profile. */
    public function contributorProfileById(int $id)
    {
        $profile = $this->contributions->profile($id);
        abort_unless($profile, 404);

        return view('ahg-heritage-manage::contributor-profile', compact('profile'));
    }

    /** The signed-in user's own contributor profile. */
    public function contributorProfile()
    {
        $contributor = $this->contributions->contributorForUser((int) auth()->id());
        $profile = $contributor ? $this->contributions->profile((int) $contributor->id, false) : null;
        abort_unless($profile, 404);

        return view('ahg-heritage-manage::contributor-profile', compact('profile'));
    }

    public function reviewQueue(Request $request)
    {
        return view('ahg-heritage-manage::review-queue', ['queueData' => $this->contributions->reviewQueue($request->query('type'))]);
    }

    public function reviewContribution(int $id)
    {
        $contribution = $this->contributions->find($id);
        abort_unless($contribution, 404);

        return view('ahg-heritage-manage::review-contribution', compact('contribution'));
    }

    /** Approve or reject a pending contribution. */
    public function decideContribution(Request $request, int $id)
    {
        $v = $request->validate(['decision' => 'required|in:approve,reject', 'notes' => 'nullable|string|max:5000']);
        $ok = $this->contributions->decide($id, $v['decision'], $v['notes'] ?? null, (int) auth()->id());

        return redirect()->route('heritage.review-queue')->with($ok ? 'success' : 'error',
            $ok ? ($v['decision'] === 'approve' ? __('Contribution approved') : __('Contribution rejected')) : __('That contribution is no longer pending.'));
    }
}
