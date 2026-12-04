<?php

/**
 * RefuseCrossSiteWrites - a write that another website's page sent is refused
 * on the routes that skip Laravel's CSRF token check but still act for the
 * signed-in user.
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

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SECURITY: the annotation editor, the record upload widgets and the public
 * publish-request form post without a CSRF token, so bootstrap/app.php exempts
 * them. Being signed in is not a defence against forgery: a forged request
 * carries the victim's session. Browsers say where a write came from (Origin,
 * Sec-Fetch-Site), so a write another site sent is refused here instead.
 * Requests with neither header (harvesters, scripts) are not browser forgery
 * and pass.
 */
class RefuseCrossSiteWrites
{
    /** The CSRF-exempt routes that act for a signed-in user or a visitor's session. */
    public const PATHS = [
        'api/annotations',
        'api/annotations/*',
        'informationobject/*/upload',
        'informationobject/*/multiFileUpload/store',
        'publish-request',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || ! $request->is(...self::PATHS)) {
            return $next($request);
        }

        $site = strtolower((string) $request->headers->get('Sec-Fetch-Site', ''));
        $origin = (string) $request->headers->get('Origin', '');
        $crossSite = in_array($site, ['cross-site', 'same-site'], true)
            || ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST), $request->getHost()) !== 0);

        if ($crossSite) {
            return response()->json(['error' => 'Forbidden', 'message' => 'Cross-site request refused.'], 403);
        }

        return $next($request);
    }
}
