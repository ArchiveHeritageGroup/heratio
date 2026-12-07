<?php

/**
 * CreateDescription - the one way to create an archival description from a
 * caller's request (audit H-24). V1, V2, batch and sync are adapters over it.
 *
 * Order: input checks, parent, authorisation (DescriptionAuthorizer), then one
 * transaction under the shared nested-set lock in which
 * InformationObjectService::create writes object, record, lft/rgt, closure
 * node, text, slug, publication status and dates, and captures the audit
 * snapshot. item.created is dispatched only after the commit.
 *
 * A new record is a draft unless the caller asks for "published" (which the
 * authorizer checks); the operator's default publication status is a web-form
 * convenience and never publishes an API record by itself.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgInformationObjectManage\Services\Description;

use AhgCore\Constants\TermId;
use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionChanged;
use AhgCore\Domain\Description\DescriptionInput;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgCore\Support\NestedSetLock;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

final class CreateDescription
{
    /**
     * @param array $input validated DescriptionInput::createRules() fields
     * @param bool  $reuseByIdentifier when the parent already has a child with
     *                                 this identifier, return it instead of
     *                                 creating a second (#1435, the V2 retry contract)
     * @return array{id:int, slug:string, parent_id:int, existing:bool}
     *
     * @throws DescriptionRefused
     */
    public static function handle(Caller $caller, array $input, int $parentId = DescriptionAuthorizer::ROOT_ID, bool $reuseByIdentifier = false): array
    {
        // Audit H-10: every check runs before the first write.
        if ($bad = DescriptionInput::invalidEventType($input['dates'] ?? [])) {
            throw $bad;
        }
        if (! DB::table('information_object')->where('id', $parentId)->exists()) {
            throw self::parentNotFound();
        }
        self::authorize($caller, $parentId, isset($input['repository_id']) ? (int) $input['repository_id'] : null, $input);

        $data = DescriptionInput::toServiceData($input);
        $data['parent_id'] = $parentId;
        $data['publication_status_id'] ??= TermId::PUBLICATION_STATUS_DRAFT;

        $result = DB::transaction(function () use ($data, $input, $parentId, $reuseByIdentifier) {
            // Audit H-12: the parent is re-read under the shared nested-set
            // lock, so the idempotency lookup and the insert cannot race.
            if (! NestedSetLock::forParent('information_object', $parentId)) {
                throw self::parentNotFound();
            }

            // #1435: identity is the identifier under the parent, never the
            // title (two series called "Correspondence" are two records).
            if ($reuseByIdentifier && ! empty($input['identifier'])) {
                $existing = DB::table('information_object as io')
                    ->join('slug', 'slug.object_id', '=', 'io.id')
                    ->where('io.parent_id', $parentId)
                    ->where('io.identifier', $input['identifier'])
                    ->select('io.id', 'slug.slug')
                    ->first();
                if ($existing) {
                    return ['id' => (int) $existing->id, 'slug' => (string) $existing->slug, 'existing' => true];
                }
            }

            $id = InformationObjectService::create($data);

            return ['id' => $id, 'slug' => (string) DB::table('slug')->where('object_id', $id)->value('slug'), 'existing' => false];
        });

        if (! $result['existing']) {
            self::created($result['id'], $input['title'] ?? null, $input['identifier'] ?? null);
        }

        return $result + ['parent_id' => $parentId];
    }

    /**
     * The authorisation half on its own, for the web form, which writes far
     * more than this command (access points, watermark, custom fields,
     * standard overlays) in its own transaction.
     *
     * @throws DescriptionRefused
     */
    public static function authorize(Caller $caller, int $parentId, ?int $repositoryId, array $input = []): void
    {
        if ($deny = DescriptionAuthorizer::create($caller, $parentId, $repositoryId, $input)) {
            throw $deny;
        }
    }

    /** item.created once the surrounding transaction commits. */
    public static function created(int $id, ?string $title, ?string $identifier): void
    {
        DescriptionChanged::afterCommit('item.created', $id, [
            'slug' => DB::table('slug')->where('object_id', $id)->value('slug'),
            'title' => $title,
            'identifier' => $identifier,
        ]);
    }

    private static function parentNotFound(): DescriptionRefused
    {
        return new DescriptionRefused(400, 'Bad Request', 'Parent not found.', 'parent_not_found');
    }
}
