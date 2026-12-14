<?php

/**
 * ExhibitionVenueController - list, add and edit exhibition venues.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use AhgExhibition\Services\ExhibitionVenueService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * A venue is retired by unticking Active rather than deleted: exhibitions keep
 * pointing at the venue they were held in, and an inactive venue is simply no
 * longer offered in the exhibition form.
 */
class ExhibitionVenueController extends Controller
{
    public function __construct(private ExhibitionVenueService $venues) {}

    public function index(Request $request)
    {
        $venue = $request->filled('edit') ? $this->venues->find((int) $request->input('edit')) : null;

        return view('ahg-exhibition::venues', ['venues' => $this->venues->all(), 'venue' => $venue]);
    }

    public function store(Request $request)
    {
        $this->venues->create($request->validate(ExhibitionVenueService::RULES) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('exhibition.venues')->with('notice', __('Venue added'));
    }

    public function update(Request $request, int $venueId)
    {
        abort_unless($this->venues->find($venueId), 404);
        $this->venues->update($venueId, $request->validate(ExhibitionVenueService::RULES) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('exhibition.venues')->with('notice', __('Venue updated'));
    }
}
