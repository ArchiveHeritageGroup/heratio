<?php

/**
 * DisplayBrowseSettingsController - per-user GLAM browse settings: settings page, GLAM browse toggle, save, get and reset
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

use AhgDisplay\Repositories\UserBrowseSettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * per-user GLAM browse settings: settings page, GLAM browse toggle, save, get and reset
 *
 * Split out of DisplayController (shared code in DisplayControllerBase).
 */
class DisplayBrowseSettingsController extends DisplayControllerBase
{
    // =========================================================================
    // 13. BROWSE SETTINGS - User browse settings page
    // =========================================================================

    public function browseSettings(Request $request)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $userId = auth()->id();
        $settings = $this->settingsRepo->getSettings($userId);

        if ($request->isMethod('post')) {
            $data = $request->validate([
                'default_sort_field' => ['required', Rule::in(UserBrowseSettingsRepository::SORTS)],
                'default_sort_direction' => ['required', Rule::in(['asc', 'desc'])],
                'default_view' => ['required', Rule::in(UserBrowseSettingsRepository::VIEWS)],
                'items_per_page' => 'required|integer|min:10|max:100',
            ]) + [
                'show_facets' => $request->input('show_facets') ? 1 : 0,
                'remember_filters' => $request->input('remember_filters') ? 1 : 0,
            ];

            if ($this->settingsRepo->saveSettings($userId, $data)) {
                session()->flash('success', __('Browse settings saved'));
            } else {
                session()->flash('error', __('Failed to save settings'));
            }

            return redirect()->route('glam.browse.settings');
        }

        return view('ahg-display::display.browse-settings', compact('settings'));
    }

    // =========================================================================
    // 14. TOGGLE GLAM BROWSE - AJAX toggle GLAM browse
    // =========================================================================

    public function toggleGlamBrowse(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'error' => 'Not authenticated']);
        }

        $enabled = $request->input('enabled') === '1';
        $success = $this->settingsRepo->setGlamBrowse(auth()->id(), $enabled);

        return response()->json([
            'success' => $success,
            'enabled' => $enabled,
        ]);
    }

    // =========================================================================
    // 15. SAVE BROWSE SETTINGS - AJAX save browse settings
    // =========================================================================

    public function saveBrowseSettings(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'error' => 'Not authenticated']);
        }

        if (!$request->isMethod('post')) {
            return response()->json(['success' => false, 'error' => 'Invalid method']);
        }

        $data = $request->json()->all() ?: $request->all();
        $success = $this->settingsRepo->saveSettings(auth()->id(), $data);

        return response()->json(['success' => $success]);
    }

    // =========================================================================
    // 16. GET BROWSE SETTINGS - AJAX get browse settings
    // =========================================================================

    public function getBrowseSettings(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'error' => 'Not authenticated']);
        }

        $settings = $this->settingsRepo->getSettings(auth()->id());

        return response()->json([
            'success' => true,
            'settings' => $settings,
        ]);
    }

    // =========================================================================
    // 17. RESET BROWSE SETTINGS - AJAX reset browse settings
    // =========================================================================

    public function resetBrowseSettings(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'error' => 'Not authenticated']);
        }

        $success = $this->settingsRepo->resetSettings(auth()->id());

        return response()->json(['success' => $success]);
    }
}
