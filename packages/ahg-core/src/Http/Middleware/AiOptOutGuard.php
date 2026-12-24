<?php

/**
 * AiOptOutGuard - Heratio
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
 */

namespace AhgCore\Http\Middleware;

use AhgCore\Models\Slug;
use AhgCore\Services\AiOptOutService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * heratio#1803: refuses the per-record AI tools for a record whose AI
 * processing is switched off. Attached on route match (AhgCoreServiceProvider)
 * to the routes that send a record's text or files to a model, so the AI
 * package's own routes need no change. No staff bypass: the flag is the
 * editors' own decision about the material.
 */
class AiOptOutGuard
{
    /** Route name => what names the record: 'id' (route parameter), 'slug' (route parameter) or 'input:<field>' (a request field). */
    public const ROUTES = [
        'admin.ai.ner.extract' => 'id',
        'admin.ai.htr.object' => 'id',
        'admin.ai.summarize.object' => 'id',
        'admin.ai.translate.object' => 'id',
        'admin.ai.suggest.object-form' => 'id',
        'admin.ai.suggest.preview' => 'id',
        'admin.ai.document-fields.extract' => 'slug',
        'admin.ai.pages.run' => 'slug',
        'ahgdiscovery.build.store' => 'input:object_id', // AI page index (heratio#1803)
    ];

    public static function appliesTo(Route $route): bool
    {
        return isset(self::ROUTES[(string) $route->getName()]);
    }

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $param = self::ROUTES[(string) $route->getName()] ?? null;
        $value = $param === null ? null : (str_starts_with($param, 'input:') ? $request->input(substr($param, 6)) : $route->parameter($param));
        $id = $param === 'slug' ? (int) Slug::idFor((string) $value) : (int) $value;

        if ($id <= 0 || ! AiOptOutService::isExcluded($id)) {
            return $next($request);
        }

        $message = AiOptOutService::message($id);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => $message, 'fence' => 'ai_optout'], 403);
        }
        if ($request->isMethod('get')) {
            abort(403, $message);
        }

        return back()->with('error', $message);
    }
}
