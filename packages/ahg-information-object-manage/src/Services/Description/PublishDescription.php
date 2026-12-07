<?php

/**
 * PublishDescription - publish or withdraw an archival description (audit H-24).
 *
 * Authorisation (publish:write for API callers, the publish permission,
 * tenant, declared lock and, when publishing, the workflow) comes from
 * DescriptionAuthorizer. Forcing past readiness and the workflow is for
 * administrators only, with a reason that is logged. Publishing also needs a
 * title and level of description (web and API alike, Johan Dec 2026) and
 * passes the collections-procedure publish guard, unless forced.
 *
 * The status row (and, on request, every descendant's), last-modified (only on
 * a real change) and an audit entry are written in one transaction;
 * item.published / item.unpublished follows the commit.
 *
 * Record declaration is RecordDeclarationService::declareRecord (ahg-records-
 * manage); it is not wrapped here.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgInformationObjectManage\Services\Description;

use AhgCore\Constants\TermId;
use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionAuthorizer;
use AhgCore\Domain\Description\DescriptionChanged;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgCore\Services\AclService;
use AhgCore\Support\AuditLog;
use AhgCore\Support\I18nFallback;
use AhgCore\Support\StatusRow;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class PublishDescription
{
    /**
     * @return array{status_id:int, descendants:int}
     *
     * @throws DescriptionRefused
     */
    /**
     * Publishing (not withdrawing) needs a title and a level of description on
     * every surface, unless an administrator forces it. With $withDescendants,
     * complete descendants are published and incomplete ones are skipped and
     * listed in the result; withdrawing reaches every descendant.
     *
     * @return array{status_id:int, descendants:int, skipped:list<array{id:int, identifier:?string, title:?string, missing:list<string>}>}
     *
     * @throws DescriptionRefused 412 with extra.missing when the record itself is incomplete
     */
    public static function handle(Caller $caller, int $id, bool $publish = true, bool $force = false, ?string $reason = null, bool $withDescendants = false): array
    {
        if ($id <= DescriptionAuthorizer::ROOT_ID || ! DB::table('information_object')->where('id', $id)->exists()) {
            throw DescriptionRefused::notFound('Description not found.');
        }
        if ($deny = DescriptionAuthorizer::publish($caller, $id, $force, $publish)) {
            throw $deny;
        }

        if ($force) {
            self::checkForce($caller, $id, (string) $reason);
        }

        $checkReady = $publish && ! $force;
        if ($checkReady) {
            $missing = self::readiness([$id])[$id]['missing'] ?? ['title', 'level of description'];
            if ($missing) {
                throw new DescriptionRefused(412, 'Precondition Failed', 'Description not ready for publication. An administrator may force it with force=true and a reason.', 'not_ready', ['missing' => $missing]);
            }
            if (class_exists(\AhgSpectrum\Services\SpectrumPublishGuardService::class)
                && ($reasons = (new \AhgSpectrum\Services\SpectrumPublishGuardService())->canPublish($id))) {
                throw new DescriptionRefused(412, 'Precondition Failed', implode("\n", $reasons), 'publish_guard');
            }
        }

        $statusId = $publish ? TermId::PUBLICATION_STATUS_PUBLISHED : TermId::PUBLICATION_STATUS_DRAFT;

        [$count, $skipped] = DB::transaction(function () use ($id, $statusId, $withDescendants, $checkReady) {
            $before = DB::table('status')->where('object_id', $id)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id');
            $fingerprint = InformationObjectService::contentFingerprint($id);

            StatusRow::put($id, TermId::STATUS_TYPE_PUBLICATION, $statusId);

            $descendants = 0;
            $skipped = [];
            if ($withDescendants) {
                // heratio#1541: closure tables, so a child without lft/rgt is
                // not left published when its parent is withdrawn.
                $ids = array_map('intval', app(\AhgCore\Services\HierarchyQueryService::class)->descendantIds('information_object', $id));
                $ready = $checkReady ? self::readiness($ids) : [];
                foreach ($ids as $descId) {
                    if ($checkReady && ($ready[$descId]['missing'] ?? ['title']) !== []) {
                        $skipped[] = ['id' => $descId] + ($ready[$descId] ?? ['identifier' => null, 'title' => null, 'missing' => ['title', 'level of description']]);

                        continue;
                    }
                    StatusRow::put($descId, TermId::STATUS_TYPE_PUBLICATION, $statusId);
                    $descendants++;
                }
            }

            InformationObjectService::touchIfChanged($id, $fingerprint);

            AuditLog::captureMutation($id, 'information_object', 'publication_status_change', [
                'data' => [
                    'before_status_id' => $before !== null ? (int) $before : null,
                    'after_status_id' => $statusId,
                    'after_label' => $statusId === TermId::PUBLICATION_STATUS_PUBLISHED ? 'Published' : 'Draft',
                    'cascade_descendants' => $withDescendants,
                    'skipped_incomplete' => array_column($skipped, 'id'),
                ],
            ]);

            return [$descendants, $skipped];
        });

        DescriptionChanged::afterCommit($publish ? 'item.published' : 'item.unpublished', $id, [
            'slug' => DB::table('slug')->where('object_id', $id)->value('slug'),
        ]);

        return ['status_id' => $statusId, 'descendants' => $count, 'skipped' => $skipped];
    }

    /**
     * Title (in the current language, falling back to the source) and level
     * of description for each record, with what is missing for publication.
     *
     * @param list<int> $ids
     * @return array<int, array{identifier:?string, title:?string, missing:list<string>}>
     */
    public static function readiness(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
                ->whereIn('io.id', $chunk)
                ->select('io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'), 'io.level_of_description_id')
                ->get();
            foreach ($rows as $r) {
                $missing = [];
                if (trim((string) $r->title) === '') {
                    $missing[] = 'title';
                }
                if (empty($r->level_of_description_id)) {
                    $missing[] = 'level of description';
                }
                $out[(int) $r->id] = ['identifier' => $r->identifier, 'title' => $r->title, 'missing' => $missing];
            }
        }

        return $out;
    }

    /** Only an administrator may force, and only with a reason, which is logged. */
    private static function checkForce(Caller $caller, int $id, string $reason): void
    {
        if (! AclService::isAdministrator((object) ['id' => $caller->userId])) {
            throw new DescriptionRefused(403, 'Forbidden', 'Only an administrator may force publication.', 'force_forbidden');
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DescriptionRefused(422, 'Unprocessable Entity', 'A forced publication needs a reason (at least 5 characters).', 'force_reason');
        }
        Log::warning('api.publish.forced', ['object_id' => $id, 'user_id' => $caller->userId, 'api_key_id' => $caller->apiKeyId, 'reason' => $reason]);
        try {
            if (class_exists(\AhgAuditTrail\Services\AuditService::class)) {
                app(\AhgAuditTrail\Services\AuditService::class)->log('publish', $id, $caller->userId, [
                    'object_type' => 'information_object',
                    'details' => ['forced' => true, 'reason' => $reason, 'api_key_id' => $caller->apiKeyId],
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
