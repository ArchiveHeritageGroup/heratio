<?php

/**
 * DescriptionAuthorizer - the one authorisation decision for every change to
 * an archival description (audit H-24), whichever surface asks: the V1 and V2
 * APIs, batch and sync, the web tree move, and the description commands.
 *
 * Moved here from AhgApi\Services\ApiWriteGuard, which is now a thin adapter
 * that turns a refusal into the JSON it has always sent. Each check, in order:
 *
 *   - scope:  write for create/update/files/move, delete for delete,
 *             publish:write for any publication change (API callers only;
 *             a web caller has no scopes and its routes stand in for them);
 *   - tenant: the caller may act in a tenant at all, and every record,
 *             parent and destination repository is inside it;
 *   - ACL:    the per-record action (create on the parent, update, delete,
 *             publish) and the destination repository;
 *   - lock:   a declared or archived record is read-only;
 *   - workflow: publishing waits for workflow approval when it is required,
 *             and an error reading the workflow blocks rather than allows.
 *
 * Every method returns null when the change may go ahead, or the refusal.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Domain\Description;

use AhgCore\Http\Middleware\DeclaredRecordLock;
use AhgCore\Services\AclService;
use AhgCore\Support\TenantScope;
use Illuminate\Support\Facades\DB;

final class DescriptionAuthorizer
{
    public const ROOT_ID = 1;

    /** Create a description under $parentId (1 = top level), optionally in $repositoryId. */
    public static function create(Caller $caller, int $parentId, ?int $repositoryId, array $input = []): ?DescriptionRefused
    {
        if ($deny = self::caller($caller, 'write')) {
            return $deny;
        }
        if ($parentId > self::ROOT_ID && TenantScope::isOutside($parentId)) {
            return self::notFound();
        }
        if ($deny = self::repository($caller, $repositoryId, 'create')) {
            return $deny;
        }
        // At the top level there is no parent to ask: the repository it goes to decides.
        if (! self::may($caller, 'create', $parentId > self::ROOT_ID ? $parentId : ($repositoryId ?: null))) {
            return self::forbidden('You may not create descriptions here.');
        }
        // Publishing on create: a new record cannot have passed a workflow.
        if (($input['publication_status'] ?? null) === 'published') {
            if ($deny = self::publication($caller, null)) {
                return $deny;
            }
        }

        return null;
    }

    /** Update description $id with $input (repository and publication changes included). */
    public static function update(Caller $caller, int $id, array $input = []): ?DescriptionRefused
    {
        if ($deny = self::record($caller, $id, 'write', 'update')) {
            return $deny;
        }
        if (array_key_exists('repository_id', $input) && $input['repository_id'] !== null) {
            if ($deny = self::repository($caller, (int) $input['repository_id'], 'update')) {
                return $deny;
            }
        }
        if (isset($input['publication_status'])) {
            if ($deny = self::publication($caller, $input['publication_status'] === 'published' ? $id : null, $id)) {
                return $deny;
            }
        }

        return null;
    }

    /** Delete description $id. */
    public static function delete(Caller $caller, int $id): ?DescriptionRefused
    {
        return self::record($caller, $id, 'delete', 'delete');
    }

    /** Add or change files of description $id. */
    public static function files(Caller $caller, int $id): ?DescriptionRefused
    {
        return self::record($caller, $id, 'write', 'update');
    }

    /** Publish ($publish) or withdraw description $id. $force skips the workflow (caller checks who may force). */
    public static function publish(Caller $caller, int $id, bool $force = false, bool $publish = true): ?DescriptionRefused
    {
        if ($deny = self::record($caller, $id, 'publish:write', 'publish')) {
            return $deny;
        }

        return ($force || ! $publish) ? null : self::workflowBlock($id);
    }

    /**
     * Move description $id under $newParentId. The record, its old parent and
     * the new parent each need the update permission; the top level (root) is
     * not a record, so moving to or from it needs the global grant. This is
     * the rule the web tree move has always applied (hasPermission, not the
     * role defaults of check()), now shared.
     */
    public static function move(Caller $caller, int $id, int $oldParentId, int $newParentId): ?DescriptionRefused
    {
        if ($deny = self::caller($caller, 'write')) {
            return $deny;
        }
        foreach (array_unique([$id, $oldParentId, $newParentId]) as $check) {
            if ($check > self::ROOT_ID && TenantScope::isOutside($check)) {
                return self::notFound();
            }
        }
        foreach (array_unique([$id, $oldParentId, $newParentId]) as $check) {
            $allowed = $check === self::ROOT_ID
                ? AclService::hasPermission($caller->userId, 'update')
                : ! self::deniedOnRecord($caller->userId, 'update', $check) && AclService::hasPermission($caller->userId, 'update', $check);
            if (! $allowed) {
                return self::forbidden('You may not move this description there.');
            }
        }
        if (DeclaredRecordLock::isDeclared($id)) {
            return self::locked();
        }

        return null;
    }

    /**
     * Null when $id may be published now; a 412 when a required workflow has
     * not approved it, a 503 when the workflow state cannot be read.
     */
    public static function workflowBlock(int $id): ?DescriptionRefused
    {
        try {
            if (! self::workflowRequired()) {
                return null;
            }
            $approved = class_exists(\AhgWorkflow\Services\WorkflowService::class)
                && app(\AhgWorkflow\Services\WorkflowService::class)->isWorkflowApprovedForPublish($id);
        } catch (\Throwable $e) {
            report($e);

            return new DescriptionRefused(503, 'Service Unavailable', 'The publication workflow could not be checked, so the record was not published.', 'workflow_unreadable', [], true);
        }

        return $approved ? null : new DescriptionRefused(412, 'Precondition Failed', 'Workflow approval required before publishing. Start or complete a workflow first.', 'workflow_required', [], true);
    }

    // -- the checks ---------------------------------------------------------

    /** Scope, record tenant, per-record ACL and the declared-record lock. */
    private static function record(Caller $caller, int $id, string $scope, string $action): ?DescriptionRefused
    {
        if ($deny = self::caller($caller, $scope)) {
            return $deny;
        }
        if (TenantScope::isOutside($id)) { // audit H-27: one id, not the full list
            return self::notFound();
        }
        if (! self::may($caller, $action, $id)) {
            return self::forbidden("You may not {$action} this description.");
        }
        if (DeclaredRecordLock::isDeclared($id)) {
            return self::locked();
        }

        return null;
    }

    /** The caller is signed in, holds $scope (API callers) and may act in a tenant. */
    private static function caller(Caller $caller, string $scope): ?DescriptionRefused
    {
        if ($caller->userId <= 0) {
            return new DescriptionRefused(401, 'Unauthorized', 'Authentication required.', 'unauthenticated', [], true);
        }
        if (! $caller->hasScope($scope)) {
            return self::forbidden("Scope '{$scope}' required.");
        }
        if (! TenantScope::callerMayAct()) {
            return self::forbidden('Your account belongs to no tenant, so it cannot change records.');
        }

        return null;
    }

    /** A destination repository: inside the caller's tenant and allowed by ACL. */
    private static function repository(Caller $caller, ?int $repositoryId, string $action): ?DescriptionRefused
    {
        if ($repositoryId === null || $repositoryId === 0) {
            return null;
        }
        if (! DB::table('repository')->where('id', $repositoryId)->exists()) {
            return new DescriptionRefused(422, 'Unprocessable Entity', 'Repository not found.', 'repository_not_found', [], true);
        }
        $active = TenantScope::getActiveRepoId();
        if ($active !== null && $active !== $repositoryId) {
            return new DescriptionRefused(422, 'Unprocessable Entity', 'Repository not found.', 'repository_not_found', [], true);
        }
        if (! self::may($caller, $action, $repositoryId)) {
            return self::forbidden("You may not {$action} descriptions in this repository.");
        }

        return null;
    }

    /** A publication change: publish:write, the publish permission and, when publishing, the workflow. */
    private static function publication(Caller $caller, ?int $publishId, ?int $recordId = null): ?DescriptionRefused
    {
        if (! $caller->hasScope('publish:write')) {
            return new DescriptionRefused(422, 'Unprocessable Entity',
                "publication_status can only be set with the 'publish:write' scope. Leave it out, or use POST /api/v2/publish/execute/{slug}.",
                'publish_scope', [], true);
        }
        if (! self::may($caller, 'publish', $recordId ?? $publishId)) {
            return self::forbidden('You may not publish this description.');
        }
        if ($publishId === null && $recordId === null) {
            // A new record cannot have been through a workflow yet.
            return self::workflowRequired()
                ? new DescriptionRefused(412, 'Precondition Failed', 'Workflow approval is required before publishing. Create the record as a draft.', 'workflow_required', [], true)
                : null;
        }

        return $publishId !== null ? self::workflowBlock($publishId) : null;
    }

    /** Is workflow approval required before publishing? Errors propagate (fail closed). */
    private static function workflowRequired(): bool
    {
        $v = DB::table('ahg_settings')->where('setting_key', 'workflow_required_for_publish')->value('setting_value');

        return $v === '1' || $v === 'true';
    }

    /**
     * The per-record permission, one rule for every caller (Johan, Dec 2026):
     * an explicit deny on the record for the caller or any of their groups
     * wins (#51), so neither the API nor the web can get round it through a
     * role default or a global grant. Without such a deny the grant is read as
     * each surface has always read it: role defaults for API keys (check()),
     * explicit grants for the web (hasPermission()), which the web routes'
     * own acl middleware also applies.
     */
    private static function may(Caller $caller, string $action, ?int $objectId): bool
    {
        if ($caller->userId <= 0) {
            return false;
        }
        if (self::deniedOnRecord($caller->userId, $action, $objectId)) {
            return false;
        }

        return $caller->scopes === null
            ? AclService::hasPermission($caller->userId, $action, $objectId)
            : AclService::check($objectId ? (object) ['id' => $objectId] : null, $action, (object) ['id' => $caller->userId]);
    }

    /**
     * Is there an explicit deny of $action (or of every action) on this very
     * record for the user or one of their groups? Administrators are never
     * denied, as everywhere else in the ACL.
     */
    public static function deniedOnRecord(int $userId, string $action, ?int $objectId): bool
    {
        if (! $objectId || AclService::isAdministrator((object) ['id' => $userId])) {
            return false;
        }
        $groups = AclService::getUserGroupIds($userId);

        return DB::table('acl_permission')
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhereIn('group_id', $groups))
            ->where('object_id', $objectId)
            ->where(fn ($q) => $q->where('action', $action)->orWhereNull('action'))
            ->where('grant_deny', 0)
            ->where(fn ($q) => $q->whereNull('constants')->orWhere('constants', 'not like', '%repository%'))
            ->exists();
    }

    private static function notFound(): DescriptionRefused
    {
        return new DescriptionRefused(404, 'Not Found', 'Record not found.', 'not_found', [], true);
    }

    private static function forbidden(string $message): DescriptionRefused
    {
        return new DescriptionRefused(403, 'Forbidden', $message, 'forbidden', [], true);
    }

    private static function locked(): DescriptionRefused
    {
        return new DescriptionRefused(423, 'Locked', 'This is a declared record: its description and files are read-only.', 'locked', [], true);
    }
}
