<?php

/**
 * ApiWriteGuard - one authorisation check for every API change to an
 * archival description, whichever route or nested operation reaches it.
 *
 * Audit H-24: the decision itself now lives in
 * AhgCore\Domain\Description\DescriptionAuthorizer, shared with the web UI
 * and the description commands. This class only turns the request into a
 * Caller and a refusal into the JSON the API has always sent.
 *
 * Route middleware (api.auth:<scope>) only runs for the route that was
 * requested. The batch and sync endpoints call the description controller
 * directly, so the controller methods call this guard themselves and the
 * batch/sync endpoints run it over every operation before writing anything.
 *
 * Each check, in order:
 *   - scope:  write for create/update/files, delete for delete, publish:write
 *             for any publication change;
 *   - tenant: the caller may act in a tenant at all, and every record,
 *             parent and destination repository is inside it;
 *   - ACL:    the per-record action (create on the parent, update, delete,
 *             publish) and the destination repository;
 *   - lock:   a declared or archived record is read-only (same rule as the
 *             web routes' record.unlocked middleware);
 *   - workflow: publishing waits for workflow approval when it is required,
 *             and an error reading the workflow blocks rather than allows.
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

namespace AhgApi\Services;

use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionRefused;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiWriteGuard
{
    /** Create a description under $parentId (1 = top level), optionally in $repositoryId. */
    public static function create(Request $request, int $parentId, ?int $repositoryId, array $input = []): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::create(Caller::fromRequest($request), $parentId, $repositoryId, $input));
    }

    /** Update description $id with $input (repository and publication changes included). */
    public static function update(Request $request, int $id, array $input = []): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::update(Caller::fromRequest($request), $id, $input));
    }

    /** Delete description $id. */
    public static function delete(Request $request, int $id): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::delete(Caller::fromRequest($request), $id));
    }

    /** Add or change files of description $id. */
    public static function files(Request $request, int $id): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::files(Caller::fromRequest($request), $id));
    }

    /** Publish description $id (the dedicated publish route). */
    public static function publish(Request $request, int $id, bool $force = false): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::publish(Caller::fromRequest($request), $id, $force));
    }

    /**
     * Check every operation of a batch or sync request before any is run, so
     * a refused operation leaves the whole request unwritten. $ops items:
     * ['action' => create|update|delete, 'slug' => ?string, 'data' => array].
     */
    public static function preflight(Request $request, array $ops): ?JsonResponse
    {
        foreach ($ops as $i => $op) {
            $data = is_array($op['data'] ?? null) ? $op['data'] : [];
            $deny = null;
            if ($op['action'] === 'create') {
                $parentId = 1;
                if (! empty($data['parent_slug']) && is_string($data['parent_slug'])) {
                    $parentId = (int) \AhgCore\Models\Slug::idFor($data['parent_slug']);
                } elseif (! empty($data['parent_id']) && is_numeric($data['parent_id'])) {
                    $parentId = (int) $data['parent_id'];
                }
                if ($parentId > 0) {
                    $repo = isset($data['repository_id']) && is_numeric($data['repository_id']) ? (int) $data['repository_id'] : null;
                    $deny = self::create($request, $parentId, $repo, $data);
                }
            } elseif (! empty($op['slug']) && ($id = (int) \AhgCore\Models\Slug::idFor((string) $op['slug']))) {
                $deny = $op['action'] === 'delete' ? self::delete($request, $id) : self::update($request, $id, $data);
            }
            if ($deny) {
                $body = $deny->getData(true);
                $body['message'] = 'Operation '.$i.' refused, nothing was changed: '.($body['message'] ?? '');

                return response()->json($body, $deny->getStatusCode());
            }
        }

        return null;
    }

    /**
     * Null when $id may be published now; a 412 when a required workflow has
     * not approved it, a 503 when the workflow state cannot be read.
     */
    public static function workflowBlock(int $id): ?JsonResponse
    {
        return self::json(DescriptionAuthorizer::workflowBlock($id));
    }

    /** A refusal as the API's JSON error body. */
    public static function json(?DescriptionRefused $refused): ?JsonResponse
    {
        return $refused ? response()->json($refused->body(), $refused->status) : null;
    }
}
