<?php

/**
 * MoveDescription - move an archival description, with its subtree, to be the
 * last child of another (audit H-24).
 *
 * The record and target must exist, the target may not be inside the moved
 * subtree, and DescriptionAuthorizer::move decides who may (the same rule the
 * web tree move applies through TreeMoveService). The move itself is
 * InformationObjectService::moveUnder: nested set, closure, sibling order and
 * the audit entry in one transaction. item.updated follows the commit.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgInformationObjectManage\Services\Description;

use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionChanged;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgCore\Services\HierarchyQueryService;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

final class MoveDescription
{
    /** @throws DescriptionRefused */
    public static function handle(Caller $caller, int $id, int $newParentId): void
    {
        $oldParentId = self::check($caller, $id, $newParentId);
        if ($oldParentId !== $newParentId) {
            InformationObjectService::moveUnder($id, $newParentId);
        }
        self::changed($id, $newParentId);
    }

    /**
     * Every refusal for a move, before anything is written. Returns the
     * current parent. Shared with TreeMoveService, which adds sibling
     * placement and the cross-fonds confirmation.
     *
     * @throws DescriptionRefused
     */
    public static function check(Caller $caller, int $id, int $newParentId): int
    {
        $oldParentId = DB::table('information_object')->where('id', $id)->value('parent_id');
        if ($id <= DescriptionAuthorizer::ROOT_ID || $oldParentId === null) {
            throw DescriptionRefused::notFound('That description was not found.');
        }
        if ($newParentId !== DescriptionAuthorizer::ROOT_ID && ! DB::table('information_object')->where('id', $newParentId)->exists()) {
            throw new DescriptionRefused(404, 'Not Found', 'The new parent was not found.', 'parent_not_found');
        }
        if (app(HierarchyQueryService::class)->isWithin('information_object', $newParentId, $id)) {
            throw new DescriptionRefused(422, 'Unprocessable Entity', 'A description cannot be moved under itself or one of its own descendants.', 'descendant');
        }
        if ($deny = DescriptionAuthorizer::move($caller, $id, (int) $oldParentId, $newParentId)) {
            throw $deny;
        }

        return (int) $oldParentId;
    }

    /** item.updated once the move commits. */
    public static function changed(int $id, int $newParentId): void
    {
        DescriptionChanged::afterCommit('item.updated', $id, [
            'slug' => DB::table('slug')->where('object_id', $id)->value('slug'),
            'parent_id' => $newParentId,
        ]);
    }
}
