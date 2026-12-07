<?php

/**
 * DeleteDescription - the one way to delete an archival description from a
 * caller's request (audit H-24).
 *
 * Authorisation, then the record's own state (children unless the caller
 * asked for the whole subtree, legal hold on the record, above it or inside
 * it), then InformationObjectService::delete: one transaction over the
 * subtree's events, notes, relations, status, properties, digital objects,
 * text, slugs, objects, closure and the nested-set gap, with the audit entry
 * written only once it commits. item.deleted follows the commit.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgInformationObjectManage\Services\Description;

use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionChanged;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgCore\Services\LegalHoldGate;
use AhgCore\Services\RecordUnderLegalHoldException;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

final class DeleteDescription
{
    /**
     * @param bool $withDescendants delete the whole subtree (the web UI's
     *                              delete); false refuses a record with children
     *
     * @throws DescriptionRefused
     */
    public static function handle(Caller $caller, int $id, bool $withDescendants = false): void
    {
        if ($id <= DescriptionAuthorizer::ROOT_ID || ! DB::table('information_object')->where('id', $id)->exists()) {
            throw DescriptionRefused::notFound('Description not found.');
        }
        if ($deny = DescriptionAuthorizer::delete($caller, $id)) {
            throw $deny;
        }
        if (! $withDescendants && DB::table('information_object')->where('parent_id', $id)->exists()) {
            throw new DescriptionRefused(409, 'Conflict', 'Cannot delete description with children. Delete children first.', 'has_children');
        }
        // heratio#1740: a held record - or one above or inside it - is not deleted.
        if ($hold = LegalHoldGate::holdOn($id, true)) {
            throw new DescriptionRefused(423, 'Locked', (new RecordUnderLegalHoldException($hold, $id))->getMessage(), 'legal_hold', ['legal_hold_id' => $hold->id]);
        }

        $slug = DB::table('slug')->where('object_id', $id)->value('slug');

        InformationObjectService::delete($id);

        DescriptionChanged::afterCommit('item.deleted', $id, ['slug' => $slug]);
    }
}
