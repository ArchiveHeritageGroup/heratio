<?php

/**
 * heratio#1855 - who may do what in a transfer.
 *
 * Archive side: administrators and editors appraise, package, receive and
 * ingest. Department side: a user in the "departmental records officer" group
 * acts for the transferring bodies they are named an officer of
 * (transfer_body_officer). An API key may also be bound to one body.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Support;

use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;

final class TransferAccess
{
    public const OFFICER_GROUP_SETTING = 'transfer_records_officer_group_id';

    public static function isArchiveStaff(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }
        $u = (object) ['id' => $userId];

        return AclService::isAdministrator($u) || AclService::isEditor($u);
    }

    public static function officerGroupId(): ?int
    {
        $v = DB::table('ahg_settings')->where('setting_key', self::OFFICER_GROUP_SETTING)->value('setting_value');

        return $v ? (int) $v : null;
    }

    public static function isOfficer(?int $userId): bool
    {
        $g = self::officerGroupId();

        return $userId && $g && AclService::hasGroup($g, (object) ['id' => $userId]);
    }

    /**
     * Bodies a user acts for; null means every body (archive staff).
     *
     * @return array<int,int>|null
     */
    public static function bodyIds(?int $userId): ?array
    {
        if (self::isArchiveStaff($userId)) {
            return null;
        }
        if (! self::isOfficer($userId)) {
            return [];
        }

        return DB::table('transfer_body_officer')->where('user_id', $userId)->pluck('body_id')->map(fn ($v) => (int) $v)->all();
    }

    public static function mayActFor(?int $userId, int $bodyId, ?int $apiKeyId = null): bool
    {
        if ($apiKeyId && DB::table('transfer_body')->where('id', $bodyId)->where('api_key_id', $apiKeyId)->exists()) {
            return true;
        }
        $ids = self::bodyIds($userId);

        return $ids === null || in_array($bodyId, $ids, true);
    }
}
