<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use AhgCore\Services\MediaProtection;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff-only pages: administrators, editors and contributors. A signed-in
 * researcher or other authenticated account gets 403; a visitor is sent to
 * the login page (JSON callers get 401), like the 'admin' middleware.
 */
class RequireStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated');
            }

            return redirect()->guest(
                \Illuminate\Support\Facades\Route::has('login') ? route('login') : '/login'
            );
        }

        if (! MediaProtection::isStaff(Auth::user())) {
            abort(403, 'Insufficient permissions');
        }

        return $next($request);
    }
}
