<?php

/**
 * UpdateDescription - the one way to change an archival description from a
 * caller's request (audit H-24). V1, V2, batch and sync are adapters over it.
 *
 * Input checks and authorisation run before the first write; the change
 * itself is InformationObjectService::update (one transaction: record, text in
 * the request culture, encrypted access fields, publication status, dates,
 * last-modified only on a real change, audit diff). item.updated is dispatched
 * only after the commit.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgInformationObjectManage\Services\Description;

use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionChanged;
use AhgCore\Domain\Description\DescriptionInput;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

final class UpdateDescription
{
    /**
     * @param array $input validated DescriptionInput::updateRules() fields; only
     *                     the keys present are changed
     *
     * @throws DescriptionRefused
     */
    public static function handle(Caller $caller, int $id, array $input): void
    {
        if ($id <= DescriptionAuthorizer::ROOT_ID || ! DB::table('information_object')->where('id', $id)->exists()) {
            throw DescriptionRefused::notFound('Description not found.');
        }
        // Audit H-10: refuse before the first write.
        if ($bad = DescriptionInput::invalidEventType($input['dates'] ?? [])) {
            throw $bad;
        }
        self::authorize($caller, $id, $input);

        try {
            InformationObjectService::update($id, DescriptionInput::toServiceData($input));
        } catch (\DomainException $e) {
            // The collections-procedure publish guard (#121/#122): required
            // valuation or insurance missing. Nothing was written.
            throw new DescriptionRefused(412, 'Precondition Failed', $e->getMessage(), 'publish_guard');
        }

        self::updated($id, $input['title'] ?? null);
    }

    /**
     * The authorisation half on its own, for the web edit form, which writes
     * its sub-entities (dates, creators, notes, access points, watermark,
     * custom fields, standard overlays) itself.
     *
     * @throws DescriptionRefused
     */
    public static function authorize(Caller $caller, int $id, array $input = []): void
    {
        if ($deny = DescriptionAuthorizer::update($caller, $id, $input)) {
            throw $deny;
        }
    }

    /** item.updated once the surrounding transaction commits. */
    public static function updated(int $id, ?string $title): void
    {
        DescriptionChanged::afterCommit('item.updated', $id, [
            'slug' => DB::table('slug')->where('object_id', $id)->value('slug'),
            'title' => $title,
        ]);
    }
}
