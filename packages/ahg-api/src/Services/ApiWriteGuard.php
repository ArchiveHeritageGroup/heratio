<?php

/**
 * ApiWriteGuard - one authorisation check for every API change to an
 * archival description, whichever route or nested operation reaches it.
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

use AhgCore\Http\Middleware\DeclaredRecordLock;
use AhgCore\Services\AclService;
use AhgCore\Support\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiWriteGuard
{
    /** Create a description under $parentId (1 = top level), optionally in $repositoryId. */
    public static function create(Request $request, int $parentId, ?int $repositoryId, array $input = []): ?JsonResponse
    {
        if ($deny = self::caller($request, 'write')) {
            return $deny;
        }
        if ($parentId > 1 && self::outside($parentId)) {
            return self::notFound();
        }
        if ($deny = self::repository($request, $repositoryId, 'create')) {
            return $deny;
        }
        if (! self::may($request, 'create', $parentId > 1 ? $parentId : null)) {
            return self::forbidden('You may not create descriptions here.');
        }
        // Publishing on create: a new record cannot have passed a workflow.
        if (($input['publication_status'] ?? null) === 'published') {
            if ($deny = self::publication($request, null)) {
                return $deny;
            }
        }

        return null;
    }

    /** Update description $id with $input (repository and publication changes included). */
    public static function update(Request $request, int $id, array $input = []): ?JsonResponse
    {
        if ($deny = self::record($request, $id, 'write', 'update')) {
            return $deny;
        }
        if (array_key_exists('repository_id', $input) && $input['repository_id'] !== null) {
            if ($deny = self::repository($request, (int) $input['repository_id'], 'update')) {
                return $deny;
            }
        }
        if (isset($input['publication_status'])) {
            if ($deny = self::publication($request, $input['publication_status'] === 'published' ? $id : null, $id)) {
                return $deny;
            }
        }

        return null;
    }

    /** Delete description $id. */
    public static function delete(Request $request, int $id): ?JsonResponse
    {
        return self::record($request, $id, 'delete', 'delete');
    }

    /** Add or change files of description $id. */
    public static function files(Request $request, int $id): ?JsonResponse
    {
        return self::record($request, $id, 'write', 'update');
    }

    /** Publish description $id (the dedicated publish route). */
    public static function publish(Request $request, int $id, bool $force = false): ?JsonResponse
    {
        if ($deny = self::record($request, $id, 'publish:write', 'publish')) {
            return $deny;
        }

        return $force ? null : self::workflowBlock($id);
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

    // -- the checks ---------------------------------------------------------

    /** Scope, record tenant, per-record ACL and the declared-record lock. */
    private static function record(Request $request, int $id, string $scope, string $action): ?JsonResponse
    {
        if ($deny = self::caller($request, $scope)) {
            return $deny;
        }
        if (self::outside($id)) {
            return self::notFound();
        }
        if (! self::may($request, $action, $id)) {
            return self::forbidden("You may not {$action} this description.");
        }
        if (DeclaredRecordLock::isDeclared($id)) {
            return response()->json([
                'success' => false,
                'error' => 'Locked',
                'message' => 'This is a declared record: its description and files are read-only.',
            ], 423);
        }

        return null;
    }

    /** The caller holds $scope and may act in a tenant. */
    private static function caller(Request $request, string $scope): ?JsonResponse
    {
        $scopes = $request->attributes->get('api_scopes');
        if (! is_array($scopes) || ! $request->attributes->get('api_user_id')) {
            return response()->json(['success' => false, 'error' => 'Unauthorized', 'message' => 'Authentication required.'], 401);
        }
        if (! in_array($scope, $scopes, true)) {
            return self::forbidden("Scope '{$scope}' required.");
        }
        if (! TenantScope::callerMayAct()) {
            return self::forbidden('Your account belongs to no tenant, so it cannot change records.');
        }

        return null;
    }

    /** A destination repository: inside the caller's tenant and allowed by ACL. */
    private static function repository(Request $request, ?int $repositoryId, string $action): ?JsonResponse
    {
        if ($repositoryId === null || $repositoryId === 0) {
            return null;
        }
        if (! DB::table('repository')->where('id', $repositoryId)->exists()) {
            return response()->json(['success' => false, 'error' => 'Unprocessable Entity', 'message' => 'Repository not found.'], 422);
        }
        $active = TenantScope::getActiveRepoId();
        if ($active !== null && $active !== $repositoryId) {
            return response()->json(['success' => false, 'error' => 'Unprocessable Entity', 'message' => 'Repository not found.'], 422);
        }
        if (! self::may($request, $action, $repositoryId)) {
            return self::forbidden("You may not {$action} descriptions in this repository.");
        }

        return null;
    }

    /** A publication change: publish:write, the publish permission and, when publishing, the workflow. */
    private static function publication(Request $request, ?int $publishId, ?int $recordId = null): ?JsonResponse
    {
        $scopes = (array) $request->attributes->get('api_scopes', []);
        if (! in_array('publish:write', $scopes, true)) {
            return response()->json([
                'success' => false,
                'error' => 'Unprocessable Entity',
                'message' => "publication_status can only be set with the 'publish:write' scope. Leave it out, or use POST /api/v2/publish/execute/{slug}.",
            ], 422);
        }
        if (! self::may($request, 'publish', $recordId ?? $publishId)) {
            return self::forbidden('You may not publish this description.');
        }
        if ($publishId === null && $recordId === null) {
            // A new record cannot have been through a workflow yet.
            return self::workflowRequired()
                ? response()->json(['success' => false, 'error' => 'Precondition Failed', 'message' => 'Workflow approval is required before publishing. Create the record as a draft.'], 412)
                : null;
        }

        return $publishId !== null ? self::workflowBlock($publishId) : null;
    }

    /**
     * Null when $id may be published now; a 412 when a required workflow has
     * not approved it, a 503 when the workflow state cannot be read.
     */
    public static function workflowBlock(int $id): ?JsonResponse
    {
        try {
            if (! self::workflowRequired()) {
                return null;
            }
            $approved = class_exists(\AhgWorkflow\Services\WorkflowService::class)
                && app(\AhgWorkflow\Services\WorkflowService::class)->isWorkflowApprovedForPublish($id);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'error' => 'Service Unavailable', 'message' => 'The publication workflow could not be checked, so the record was not published.'], 503);
        }

        return $approved ? null : response()->json([
            'success' => false,
            'error' => 'Precondition Failed',
            'message' => 'Workflow approval required before publishing. Start or complete a workflow first.',
        ], 412);
    }

    /** Is workflow approval required before publishing? Errors propagate (fail closed). */
    private static function workflowRequired(): bool
    {
        $v = DB::table('ahg_settings')->where('setting_key', 'workflow_required_for_publish')->value('setting_value');

        return $v === '1' || $v === 'true';
    }

    private static function may(Request $request, string $action, ?int $objectId): bool
    {
        $userId = (int) $request->attributes->get('api_user_id');

        return $userId > 0 && AclService::check($objectId ? (object) ['id' => $objectId] : null, $action, (object) ['id' => $userId]);
    }

    private static function outside(int $id): bool
    {
        $outside = TenantScope::outsideIds();

        return $outside !== [] && in_array($id, $outside, true);
    }

    private static function notFound(): JsonResponse
    {
        return response()->json(['success' => false, 'error' => 'Not Found', 'message' => 'Record not found.'], 404);
    }

    private static function forbidden(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'error' => 'Forbidden', 'message' => $message], 403);
    }
}
