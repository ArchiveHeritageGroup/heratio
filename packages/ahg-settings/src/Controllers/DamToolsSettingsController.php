<?php

/**
 * DamToolsSettingsController - Settings > DAM tools, including the default
 * settings of the TIFF/PDF merge tool.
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

namespace AhgSettings\Controllers;

use AhgPdfTools\Services\TiffPdfMergeService;
use AhgPdfTools\Services\TiffPdfMergeSettings;
use Illuminate\Http\Request;

class DamToolsSettingsController extends SettingsControllerBase
{
    public function index()
    {
        return view('ahg-settings::dam-tools', [
            'menu' => $this->buildMenu('dam-tools'),
            'merge' => TiffPdfMergeSettings::all(),
            'standards' => TiffPdfMergeSettings::standards(),
            'pdfaSupported' => (new TiffPdfMergeService)->isPdfASupported(),
        ]);
    }

    public function update(Request $request)
    {
        TiffPdfMergeSettings::save($request->validate(TiffPdfMergeSettings::rules()));

        return redirect()->route('settings.dam-tools')->with('success', __('TIFF/PDF merge settings saved.'));
    }
}
