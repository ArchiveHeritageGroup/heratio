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

/**
 * heritage contributions and access requests: contribute, my contributions and access requests, request access, contributor login, registration, verification and profiles, review queue
 *
 * Split out of HeritageController (shared code in HeritageControllerBase).
 */
class HeritageContributionController extends HeritageControllerBase
{
    public function contribute() { return view('ahg-heritage-manage::contribute', ['items' => collect()]); }

    /**
     * Contribute to a specific item by slug.
     */
    public function contributeToItem(Request $request, string $slug)
    {
        $culture = 'en';

        $item = DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->leftJoin('digital_object as do', function ($join) {
                $join->on('io.id', '=', 'do.object_id')
                    ->where('do.usage_id', '=', 140);
            })
            ->where('s.slug', $slug)
            ->select(
                'io.id',
                's.slug',
                I18nFallback::col('ioi', 'title', 'title'),
                I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'),
                'do.path as thumbnail_path',
                'do.name as thumbnail_name',
                'do.mime_type'
            )
            ->first();

        if (!$item) {
            abort(404);
        }

        $thumbnail = null;
        if ($item->thumbnail_path && $item->thumbnail_name) {
            $path = rtrim($item->thumbnail_path, '/');
            $basename = pathinfo($item->thumbnail_name, PATHINFO_FILENAME);
            $thumbnail = $path . '/' . $basename . '_142.jpg';
        }

        // Handle POST submission
        if ($request->isMethod('post')) {
            $request->validate([
                'type_code' => 'required|string',
                'content' => 'required|string',
            ]);

            try {
                if (Schema::hasTable('heritage_contribution')) {
                    DB::table('heritage_contribution')->insert([
                        'object_id' => $item->id,
                        'contributor_id' => auth()->id(),
                        'type_code' => $request->input('type_code'),
                        'content' => $request->input('content'),
                        'status' => 'pending',
                        'created_at' => now(),
                    ]);
                }

                return redirect()->route('heritage.my-contributions')
                    ->with('success', __('Contribution submitted successfully'));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('heritage contribution failed', ['error' => $e->getMessage()]);

                return back()->with('error', __('Failed to submit contribution. Please try again.'));
            }
        }

        return view('ahg-heritage-manage::contribute', [
            'item' => $item,
            'slug' => $slug,
            'thumbnail' => $thumbnail,
            'relationshipOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_relationship', []),
            'confidenceOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_confidence', []),
            'contextTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('heritage_contribution_context_type', []),
        ]);
    }

    public function myContributions() { return view('ahg-heritage-manage::my-contributions', ['items' => collect()]); }

    /**
     * The signed-in user's heritage access requests - #1478.
     *
     * This was a one-line stub returning ['items' => collect()], so the page
     * showed nothing however many requests the user had made. The view also
     * loops $requests, not $items, so even a populated 'items' would not have
     * rendered - two faults, either one enough to keep the page empty.
     *
     * purpose_name comes from heritage_access_purpose where a purpose was
     * chosen, falling back to the free-text purpose the requester typed. The
     * purpose table carries no name column of its own on this schema, so the
     * free text is the honest label rather than an invented one.
     */
    public function myAccessRequests()
    {
        $requests = collect();

        if (Auth::check() && Schema::hasTable('heritage_access_request')) {
            $culture = app()->getLocale();

            $requests = DB::table('heritage_access_request as r')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'r.object_id', $culture))
                ->leftJoin('slug as s', 's.object_id', '=', 'r.object_id')
                ->where('r.user_id', Auth::id())
                ->orderByDesc('r.created_at')
                ->select('r.*', I18nFallback::col('ioi', 'title', 'object_title'), 's.slug',
                    DB::raw('r.purpose_text as purpose_name'))
                ->get();
        }

        return view('ahg-heritage-manage::my-access-requests', compact('requests'));
    }

    public function requestAccess(int $id = null) { return view('ahg-heritage-manage::request-access', ['items' => collect()]); }

    /**
     * Request access to an item by slug (GET shows form, POST submits).
     */
    public function requestAccessBySlug(Request $request, string $slug)
    {
        $culture = 'en';

        $object = DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->where('s.slug', $slug)
            ->select('io.*', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
            ->first();

        if (!$object) {
            abort(404);
        }

        $purposes = [];
        try {
            if (Schema::hasTable('heritage_access_purpose')) {
                $purposes = DB::table('heritage_access_purpose')
                    ->where('is_active', 1)
                    ->orderBy('display_order')
                    ->get()
                    ->toArray();
            }
        } catch (\Exception $e) {
            $purposes = [];
        }

        if ($request->isMethod('post') && auth()->check()) {
            $request->validate([
                'purpose_id' => 'required|integer',
                'justification' => 'required|string',
            ]);

            try {
                if (Schema::hasTable('heritage_access_request')) {
                    DB::table('heritage_access_request')->insert([
                        'user_id' => auth()->id(),
                        'object_id' => $object->id,
                        'purpose_id' => $request->input('purpose_id'),
                        'justification' => $request->input('justification'),
                        'research_description' => $request->input('research_description'),
                        'institution_affiliation' => $request->input('institution_affiliation'),
                        'status' => 'pending',
                        'created_at' => now(),
                    ]);
                }

                return redirect()->route('heritage.my-access-requests')
                    ->with('success', __('Access request submitted successfully'));
            } catch (\Exception $e) {
                return back()->with('error', __('Failed to submit request'));
            }
        }

        return view('ahg-heritage-manage::request-access', [
            'resource' => $object,
            'purposes' => $purposes,
        ]);
    }

    public function contributorLogin() { return redirect()->route('login'); }

    /**
     * Contributor registration (GET shows form, POST submits).
     */
    public function contributorRegister(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'email' => 'required|email',
                'display_name' => 'required|string|max:255',
                'password' => 'required|string|min:8',
                'confirm_password' => 'required|same:password',
                'agree_terms' => 'accepted',
            ]);

            try {
                if (Schema::hasTable('heritage_contributor')) {
                    $token = bin2hex(random_bytes(32));

                    DB::table('heritage_contributor')->insert([
                        'email' => $request->input('email'),
                        'display_name' => $request->input('display_name'),
                        'password_hash' => bcrypt($request->input('password')),
                        'verify_token' => $token,
                        'is_active' => 0,
                        'is_verified' => 0,
                        'points' => 0,
                        'created_at' => now(),
                    ]);

                    return view('ahg-heritage-manage::contributor-register', [
                        'success' => true,
                        'items' => collect(),
                    ]);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('heritage contributor registration failed', ['error' => $e->getMessage()]);

                return back()->with('error', __('Registration failed. Please try again.'));
            }
        }

        return view('ahg-heritage-manage::contributor-register', [
            'items' => collect(),
            'success' => false,
        ]);
    }

    /**
     * Contributor logout - clear session and redirect to landing.
     */
    public function contributorLogout()
    {
        session()->forget(['contributor_id', 'contributor_token', 'contributor_name']);

        return redirect()->route('heritage.landing')
            ->with('success', __('You have been logged out'));
    }

    /**
     * Verify contributor email with token.
     */
    public function contributorVerifyToken(string $token)
    {
        $success = false;
        $error = null;

        try {
            if (Schema::hasTable('heritage_contributor')) {
                $contributor = DB::table('heritage_contributor')
                    ->where('verify_token', $token)
                    ->where('is_verified', 0)
                    ->first();

                if ($contributor) {
                    DB::table('heritage_contributor')
                        ->where('id', $contributor->id)
                        ->update([
                            'is_verified' => 1,
                            'is_active' => 1,
                            'verify_token' => null,
                            'verified_at' => now(),
                        ]);
                    $success = true;
                } else {
                    $error = 'Invalid or expired verification token';
                }
            }
        } catch (\Exception $e) {
            $error = 'Verification failed';
        }

        return view('ahg-heritage-manage::contributor-verify', [
            'success' => $success,
            'error' => $error,
            'items' => collect(),
        ]);
    }

    public function contributorVerify() { return view('ahg-heritage-manage::contributor-verify', ['items' => collect()]); }

    /**
     * Contributor profile by ID.
     */
    public function contributorProfileById(int $id)
    {
        $contributor = null;
        $contributions = collect();

        try {
            if (Schema::hasTable('heritage_contributor')) {
                $contributor = DB::table('heritage_contributor')
                    ->where('id', $id)
                    ->where('is_active', 1)
                    ->first();
            }

            if ($contributor && Schema::hasTable('heritage_contribution')) {
                $contributions = DB::table('heritage_contribution')
                    ->where('contributor_id', $id)
                    ->where('status', 'approved')
                    ->orderByDesc('created_at')
                    ->limit(20)
                    ->get();
            }
        } catch (\Exception $e) {
            // Fallback
        }

        if (!$contributor) {
            abort(404);
        }

        return view('ahg-heritage-manage::contributor-profile', [
            'contributor' => $contributor,
            'contributions' => $contributions,
        ]);
    }

    public function contributorProfile() { return view('ahg-heritage-manage::contributor-profile', ['items' => collect()]); }

    public function reviewQueue() { return view('ahg-heritage-manage::review-queue', ['items' => collect()]); }

    public function reviewContribution(int $id) { return view('ahg-heritage-manage::review-contribution', ['items' => collect()]); }
}
