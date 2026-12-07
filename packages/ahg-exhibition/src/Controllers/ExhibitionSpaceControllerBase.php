<?php

/**
 * ExhibitionSpaceControllerBase - shared state and helpers for the ExhibitionSpaceController split
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Controllers;

use AhgExhibition\Services\ExhibitionSpaceService;
use App\Http\Controllers\Controller;

/**
 * Shared base for the controllers split out of ExhibitionSpaceController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class ExhibitionSpaceControllerBase extends Controller
{
    protected ExhibitionSpaceService $service;

    public function __construct()
    {
        $this->service = new ExhibitionSpaceService;
    }
}
