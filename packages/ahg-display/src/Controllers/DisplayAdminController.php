<?php

/**
 * DisplayAdminController - GLAM display administration: dashboard, display profiles, levels, fields, object type assignment (set, change, bulk set) and profile assignment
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

namespace AhgDisplay\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GLAM display administration: dashboard, display profiles, levels, fields, object type assignment (set, change, bulk set) and profile assignment
 *
 * Split out of DisplayController (shared code in DisplayControllerBase).
 */
class DisplayAdminController extends DisplayControllerBase
{
    // =========================================================================
    // 1. INDEX - Admin dashboard
    // =========================================================================

    public function index()
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $culture = app()->getLocale();

        $profiles = DB::table('display_profile as dp')
            ->leftJoin('display_profile_i18n as dpi', function ($j) use ($culture) {
                $j->on('dp.id', '=', 'dpi.id')->where('dpi.culture', '=', $culture);
            })
            ->select('dp.*', 'dpi.name')
            ->orderBy('dp.domain')->orderBy('dp.sort_order')
            ->get()->toArray();

        $levels = $this->service->getLevels();
        $collectionTypes = $this->service->getCollectionTypes();

        $stats = [
            'total_objects' => DB::table('information_object')->where('id', '>', 1)->count(),
            'configured_objects' => DB::table('display_object_config')->count(),
            'by_type' => DB::table('display_object_config')
                ->select('object_type', DB::raw('COUNT(*) as count'))
                ->groupBy('object_type')
                ->get()->toArray(),
        ];

        return view('ahg-display::display.index', compact(
            'profiles', 'levels', 'collectionTypes', 'stats'
        ));
    }

    // =========================================================================
    // 6. CHANGE TYPE - Change object type (admin)
    // =========================================================================

    public function changeType(Request $request)
    {
        if (!auth()->check()) {
            abort(403);
        }

        $objectId = (int) $request->input('id');
        $newType = $request->input('type');
        $recursive = $request->input('recursive');

        if (! $this->validTarget($objectId, $newType)) {
            session()->flash('error', __('Invalid type'));
            return redirect($request->headers->get('referer', route('glam.browse')));
        }

        DB::table('display_object_config')->updateOrInsert(
            ['object_id' => $objectId],
            ['object_type' => $newType, 'updated_at' => date('Y-m-d H:i:s')]
        );

        $count = 1;
        if ($recursive) {
            $count += $this->applyTypeRecursive($objectId, $newType);
        }

        session()->flash('success', trans_choice("[0,1] Type changed to ':type' for :count object|[2,*] Type changed to ':type' for :count objects", $count, ['type' => $newType, 'count' => $count]));
        return redirect($request->headers->get('referer', route('glam.browse')));
    }

    // =========================================================================
    // 7. SET TYPE - Set object type (admin)
    // =========================================================================

    public function setType(Request $request)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $objectId = (int) $request->input('object_id');
        $type = $request->input('type');
        $recursive = $request->input('recursive');

        // This is an action endpoint; a bare GET (or missing params) should not
        // crash. Redirect back with a notice instead of passing null/0 downstream.
        if ($objectId <= 0 || $type === null || $type === '') {
            session()->flash('error', __('Object ID and type are required to set the object type.'));

            return redirect($request->headers->get('referer', route('glam.index')));
        }

        if (! $this->validTarget($objectId, $type)) {
            session()->flash('error', __('Invalid type'));

            return redirect($request->headers->get('referer', route('glam.index')));
        }

        $this->service->setObjectType($objectId, (string) $type);

        if ($recursive) {
            $count = $this->service->setObjectTypeRecursive($objectId, $type);
            session()->flash('success', trans_choice('{1} Set type for :count object|[2,*] Set type for :count objects', $count + 1, ['count' => $count + 1]));
        } else {
            session()->flash('success', __('Object type set'));
        }

        return redirect($request->headers->get('referer', route('glam.index')));
    }

    // =========================================================================
    // 8. ASSIGN PROFILE - Assign display profile (admin)
    // =========================================================================

    public function assignProfile(Request $request)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $objectId = (int) $request->input('object_id');
        $profileId = (int) $request->input('profile_id');
        $context = $request->input('context', 'default');
        $primary = $request->input('primary') ? true : false;

        // Action endpoint: a bare GET (or missing params) must not hit the DB with
        // zero ids and trigger a foreign-key violation. Redirect back gracefully.
        if ($objectId <= 0 || $profileId <= 0) {
            session()->flash('error', __('Object ID and profile ID are required to assign a profile.'));

            return redirect($request->headers->get('referer', route('glam.index')));
        }

        $this->service->assignProfile($objectId, $profileId, $context, $primary);

        session()->flash('success', __('Profile assigned'));
        return redirect($request->headers->get('referer', route('glam.index')));
    }

    // =========================================================================
    // 9. PROFILES - List display profiles (admin)
    // =========================================================================

    public function profiles()
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $culture = app()->getLocale();

        $profiles = DB::table('display_profile as dp')
            ->leftJoin('display_profile_i18n as dpi', function ($j) use ($culture) {
                $j->on('dp.id', '=', 'dpi.id')->where('dpi.culture', '=', $culture);
            })
            ->select('dp.*', 'dpi.name', 'dpi.description')
            ->orderBy('dp.domain')->orderBy('dp.sort_order')
            ->get()->toArray();

        return view('ahg-display::display.profiles', compact('profiles'));
    }

    // =========================================================================
    // 10. LEVELS - List levels of description (admin)
    // =========================================================================

    public function levels(Request $request)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $domain = $request->input('domain');
        $levels = $domain ? $this->service->getLevels($domain) : $this->service->getLevels();
        $currentDomain = $domain;
        // The domains the levels actually carry, not a list kept in code.
        $domains = DB::table('display_level')->whereNotNull('domain')->distinct()->orderBy('domain')->pluck('domain')->all();

        return view('ahg-display::display.levels', compact('levels', 'currentDomain', 'domains'));
    }

    // =========================================================================
    // 11. FIELDS - List field mappings (admin)
    // =========================================================================

    public function fields()
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $culture = app()->getLocale();

        $fields = DB::table('display_field as df')
            ->leftJoin('display_field_i18n as dfi', function ($j) use ($culture) {
                $j->on('df.id', '=', 'dfi.id')->where('dfi.culture', '=', $culture);
            })
            ->select('df.*', 'dfi.name', 'dfi.help_text')
            ->orderBy('df.field_group')->orderBy('df.sort_order')
            ->get()->toArray();

        // The view iterates $fieldGroups as [groupName => [field, ...]] and calls
        // count() on the inner value, so it must be an associative map of group
        // name to the list of fields in that group (not a flat list of names).
        $fieldGroups = [];
        foreach ($fields as $field) {
            $group = $field->field_group ?? 'other';
            $fieldGroups[$group][] = $field;
        }

        return view('ahg-display::display.fields', compact('fields', 'fieldGroups'));
    }

    // =========================================================================
    // 12. BULK SET TYPE - Bulk set object types (admin)
    // =========================================================================

    public function bulkSetType(Request $request)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $culture = app()->getLocale();

        if ($request->isMethod('post')) {
            // The form posts collection_id; reading parent_id (as the PSIS
            // original does) set the type on object 0 and on nothing else.
            $codes = array_map(fn ($t) => (string) ($t->code ?? ''), $this->service->getCollectionTypes());
            $v = $request->validate([
                'collection_id' => 'required|integer|exists:information_object,id',
                'type' => ['required', 'string', \Illuminate\Validation\Rule::in($codes)],
            ]);
            $parentId = (int) $v['collection_id'];
            $type = $v['type'];
            $this->service->setObjectType($parentId, $type);
            $count = $this->service->setObjectTypeRecursive($parentId, $type);
            session()->flash('success', trans_choice('{1} Updated :count object to type: :type|[2,*] Updated :count objects to type: :type', $count + 1, ['count' => $count + 1, 'type' => $type]));
            return redirect(route('glam.index'));
        }

        $collections = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
            })
            ->where('io.parent_id', 1)
            ->select('io.id', 'io.identifier', 'i18n.title')
            ->orderBy('i18n.title')
            ->get()->toArray();

        $collectionTypes = $this->service->getCollectionTypes();

        return view('ahg-display::display.bulk-set-type', compact('collections', 'collectionTypes'));
    }

    /** The record exists and the type is one of the defined collection types. */
    protected function validTarget(int $objectId, mixed $type): bool
    {
        return in_array($type, array_map(fn ($t) => (string) $t->code, $this->service->getCollectionTypes()), true)
            && DB::table('information_object')->where('id', $objectId)->exists();
    }

    /**
     * Recursively apply a type to all children of a parent object.
     */
    protected function applyTypeRecursive(int $parentId, string $type): int
    {
        $children = DB::table('information_object')->where('parent_id', $parentId)->pluck('id')->toArray();
        $count = 0;
        foreach ($children as $childId) {
            DB::table('display_object_config')->updateOrInsert(
                ['object_id' => $childId],
                ['object_type' => $type, 'updated_at' => date('Y-m-d H:i:s')]
            );
            $count++;
            $count += $this->applyTypeRecursive($childId, $type);
        }
        return $count;
    }
}
