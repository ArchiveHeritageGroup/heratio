<?php

/**
 * IcipCommunityController - ICIP communities and stewards: list, edit, view and delete communities, add and remove stewards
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

namespace AhgIcip\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * ICIP communities and stewards: list, edit, view and delete communities, add and remove stewards
 *
 * Split out of IcipController (shared code in IcipControllerBase).
 */
class IcipCommunityController extends IcipControllerBase
{
    /** #1406 P5 - active region packs for the region_module dropdown. */
    private function regionModules()
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('icip_region_module')) {
                return collect();
            }

            return DB::table('icip_region_module')->where('is_active', 1)
                ->orderBy('display_order')->orderBy('name')
                ->get(['code', 'name', 'jurisdiction']);
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** #1406 P2c - stewards of a community, joined to user for display. */
    private function communityStewards(int $communityId)
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('icip_community_steward')) {
                return collect();
            }

            return DB::table('icip_community_steward as cs')
                ->leftJoin('user as u', 'u.id', '=', 'cs.user_id')
                ->where('cs.community_id', $communityId)
                ->orderBy('u.username')
                ->get(['cs.id', 'cs.user_id', 'u.username', 'u.email']);
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** #1406 P2c - add a steward to a community (POST). */
    public function stewardAdd(Request $request)
    {
        $this->requireIcipWrite();
        $communityId = (int) $request->input('community_id');
        $ident = trim((string) $request->input('user_ident'));
        if (! $communityId || $ident === '') {
            return back()->with('error', __('A community and a username or email are required.'));
        }
        $user = DB::table('user')
            ->where('username', $ident)
            ->orWhere('email', $ident)
            ->when(ctype_digit($ident), fn ($q) => $q->orWhere('id', (int) $ident))
            ->first(['id', 'username']);
        if (! $user) {
            return back()->with('error', __('No user found for ":ident".', ['ident' => $ident]));
        }
        DB::table('icip_community_steward')->insertOrIgnore([
            'community_id' => $communityId,
            'user_id'      => $user->id,
            'created_by'   => auth()->id(),
            'created_at'   => now(),
        ]);

        return redirect()->route('ahgicip.community-edit', ['id' => $communityId])
            ->with('notice', __('Steward :username added.', ['username' => $user->username]));
    }

    /** #1406 P2c - remove a steward from a community (POST). */
    public function stewardRemove(Request $request)
    {
        $this->requireIcipWrite();
        $communityId = (int) $request->input('community_id');
        DB::table('icip_community_steward')
            ->where('id', (int) $request->input('steward_id'))
            ->where('community_id', $communityId)
            ->delete();

        return redirect()->route('ahgicip.community-edit', ['id' => $communityId])
            ->with('notice', __('Steward removed.'));
    }

    // ========================================
    // COMMUNITY MANAGEMENT
    // ========================================

    /**
     * List communities
     */
    public function communities(Request $request)
    {
        if (! Schema::hasTable('icip_community')) {
            return view('icip::communities', [
                'communities' => collect(),
                'states' => $this->regions(),
                'filters' => ['state' => null, 'active_only' => '1', 'search' => null],
                'tablesExist' => false,
            ]);
        }

        $query = DB::table('icip_community')->orderBy('name');

        $state = $request->query('state');
        $activeOnly = $request->query('active_only', '1');
        $search = $request->query('search');

        if ($state) {
            $query->where('state_territory', $state);
        }
        if ($activeOnly === '1') {
            $query->where('is_active', 1);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('language_group', 'like', "%{$search}%")
                    ->orWhere('region', 'like', "%{$search}%");
            });
        }

        $communities = $query->get();

        return view('icip::communities', [
            'communities' => $communities,
            'states' => $this->regions(),
            'filters' => [
                'state' => $state,
                'active_only' => $activeOnly,
                'search' => $search,
            ],
            'tablesExist' => true,
        ]);
    }

    /**
     * Add/Edit community form (GET) and save (POST)
     */
    public function communityEdit(Request $request)
    {
        $id = $request->query('id') ?? $request->input('id');
        $community = null;

        if ($id) {
            $community = DB::table('icip_community')->where('id', $id)->first();
            if (! $community) {
                abort(404, 'Community not found');
            }
        }

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $request->validate([
                'name' => 'required|string|max:255',
                // state_territory is an AU-region field; nullable for the international core (#1406 P2)
                'state_territory' => 'nullable|string|max:57',
                'self_identified_term' => 'nullable|string|max:255',
                'region_module' => 'nullable|string|max:64',
                'care_statement' => 'nullable|string',
                'pid' => 'nullable|string|max:255',
            ]);

            $alternateNames = $request->input('alternate_names');
            $data = [
                'name' => $request->input('name'),
                // the community's OWN term for itself - never hard-code "Indigenous" (#1388 Principle 1)
                'self_identified_term' => $request->input('self_identified_term') ?: null,
                'alternate_names' => $alternateNames ? json_encode(array_filter(array_map('trim', explode(',', $alternateNames)))) : null,
                'language_group' => $request->input('language_group'),
                'region' => $request->input('region'),
                'region_module' => $request->input('region_module') ?: null,
                'state_territory' => $request->input('state_territory') ?: null,
                'care_statement' => $request->input('care_statement') ?: null,
                'pid' => $request->input('pid') ?: null,
                'contact_name' => $request->input('contact_name'),
                'contact_email' => $request->input('contact_email'),
                'contact_phone' => $request->input('contact_phone'),
                'contact_address' => $request->input('contact_address'),
                'native_title_reference' => $request->input('native_title_reference'),
                'prescribed_body_corporate' => $request->input('prescribed_body_corporate'),
                'pbc_contact_email' => $request->input('pbc_contact_email'),
                'notes' => $request->input('notes'),
                'is_active' => $request->input('is_active', 0) ? 1 : 0,
                'updated_at' => now(),
            ];

            if ($id) {
                DB::table('icip_community')->where('id', $id)->update($data);

                return redirect()->route('ahgicip.communities')->with('notice', __('Community updated successfully.'));
            } else {
                $data['created_by'] = auth()->id();
                $data['created_at'] = now();
                DB::table('icip_community')->insert($data);

                return redirect()->route('ahgicip.communities')->with('notice', __('Community created successfully.'));
            }
        }

        return view('icip::community-edit', [
            'id' => $id,
            'community' => $community,
            'states' => $this->regions(),
            'stewards' => $id ? $this->communityStewards((int) $id) : collect(),
            'regions' => $this->regionModules(),
        ]);
    }

    /**
     * View community details
     */
    public function communityView(Request $request)
    {
        $id = $request->query('id');
        $community = DB::table('icip_community')->where('id', $id)->first();

        if (! $community) {
            abort(404, 'Community not found');
        }

        $consents = DB::table('icip_consent as c')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->where('c.community_id', $id)
            ->select(['c.*', I18nFallback::col('ioi', 'title', 'object_title')])
            ->orderBy('c.created_at', 'desc')
            ->limit(20)
            ->get();

        $consultations = DB::table('icip_consultation')
            ->where('community_id', $id)
            ->where('is_confidential', 0)
            ->orderBy('consultation_date', 'desc')
            ->limit(20)
            ->get();

        return view('icip::community-view', [
            'id' => $id,
            'community' => $community,
            'consents' => $consents,
            'consultations' => $consultations,
            'states' => $this->regions(),
        ]);
    }

    /**
     * Delete community (POST)
     */
    public function communityDelete(Request $request)
    {
        $id = $request->input('id');

        $linkedConsents = DB::table('icip_consent')->where('community_id', $id)->count();
        $linkedNotices = DB::table('icip_cultural_notice')->where('community_id', $id)->count();

        if ($linkedConsents > 0 || $linkedNotices > 0) {
            return redirect()->route('ahgicip.communities')
                ->with('error', __('Cannot delete community with linked records. Deactivate instead.'));
        }

        DB::table('icip_community')->where('id', $id)->delete();

        return redirect()->route('ahgicip.communities')
            ->with('notice', __('Community deleted successfully.'));
    }
}
