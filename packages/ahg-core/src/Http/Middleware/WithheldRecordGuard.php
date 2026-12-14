<?php

/**
 * WithheldRecordGuard - a withheld record stays withheld at every address.
 *
 * Searches, lists and files already leave out records under an embargo, a
 * community protocol, a cultural restriction, a rights policy or a security
 * classification (DisclosureGate). The many small pages built from one record
 * - print, citation, METS, graph, provenance, authenticity, tree - each had to
 * remember the same checks, and most did not, so the title and description
 * could be read there. This guard is attached by AhgCoreServiceProvider to
 * every route that names a record, so a new page is covered without asking.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Http\Middleware;

use AhgCore\Services\AclService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\MediaProtection;
use AhgCore\Support\EmbargoScope;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WithheldRecordGuard
{
    /** Route parameters that name a record, by slug or number. */
    private const PARAMS = ['slug', 'idOrSlug', 'slugOrId', 'ioId', 'informationObjectId', 'objectId', 'item'];

    /**
     * The record pages. They answer for protocols and classification
     * themselves (reason shown, view audited), and show the notice of a full
     * embargo. Every other address answers "not found".
     */
    private const RECORD_PAGES = ['informationobject.show', 'museum.show', 'gallery.show', 'library.show', 'dam.show'];

    /** The form to ask for access to a restricted record has to name it. */
    private const ACCESS_REQUEST = 'heritage.access-request';

    public static function appliesTo(Route $route): bool
    {
        return (bool) array_intersect($route->parameterNames(), self::PARAMS);
    }

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $user = auth()->user();
        // API keys have their own scopes and checks.
        if (MediaProtection::isStaff($user)
            || collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'api.auth'))) {
            return $next($request);
        }
        foreach (array_intersect_key($route->parameters(), array_flip(self::PARAMS)) as $name => $value) {
            // {item} can be another table's row number, so that one goes by slug only.
            $id = is_scalar($value) ? $this->recordId((string) $value, $name !== 'item') : 0;
            if (! $id || ($user && AclService::hasPermission((int) $user->id, 'update', $id))) {
                continue;
            }
            $recordPage = in_array($route->getName(), self::RECORD_PAGES, true);
            if ($embargo = $this->fullEmbargoOf($id)) {
                abort_unless($recordPage, 404);

                return $this->embargoNotice($embargo);
            }
            abort_if(! $recordPage && $route->getName() !== self::ACCESS_REQUEST && DisclosureGate::isWithheld($id), 404);
        }

        return $next($request);
    }

    private function recordId(string $slugOrId, bool $byNumber): int
    {
        $id = (int) DB::table('slug as s')->join('information_object as io', 'io.id', '=', 's.object_id')->where('s.slug', $slugOrId)->value('io.id');

        return $id ?: ($byNumber && ctype_digit($slugOrId) ? (int) $slugOrId : 0);
    }

    /**
     * The full embargo in force on the record, the longest one first. The other
     * types leave the description readable; files are withheld for every type.
     */
    private function fullEmbargoOf(int $id): ?object
    {
        return ! Schema::hasTable('embargo') ? null
            : EmbargoScope::current(DB::table('embargo')->where('embargo_type', 'full')->where('object_id', $id))
                ->orderByRaw('end_date IS NULL DESC, end_date DESC')->first();
    }

    private function embargoNotice(object $embargo)
    {
        $view = 'ahg-rights-holder-manage::extendedRights.embargo-blocked';
        abort_unless(view()->exists($view), 403, __('This record is under embargo'));

        return response()->view($view, ['embargoInfo' => [
            'type_label' => __('Access Restricted'),
            'public_message' => (string) ($embargo->public_message ?? ''),
            'is_perpetual' => ! $embargo->end_date,
            'end_date' => $embargo->end_date,
        ]], 403);
    }
}
