<?php

/**
 * DepthMapController - serves a depth map under the same access rules as its
 * image (heratio#1857). Anyone the image is withheld from gets a 404, as does
 * a map that is switched off or waits for review. ?preview=1 lets staff see a
 * map before it is accepted.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Controllers;

use AhgDepth\Services\DepthEligibility;
use AhgDepth\Services\DepthMapService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DepthMapController extends Controller
{
    public function __construct(private DepthMapService $depth, private DepthEligibility $eligibility) {}

    public function map(Request $request, int $id)
    {
        $do = $this->eligibility->master($id);
        $row = $do ? $this->depth->row($id) : null;
        abort_unless($do && $row && $this->eligibility->maySee($row, $do, $request->boolean('preview')), 404);
        $path = $this->depth->absolutePath($row);
        abort_unless($path !== null && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
