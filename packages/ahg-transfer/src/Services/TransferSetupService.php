<?php

/**
 * heratio#1855 - set-up of transferring bodies, destinations and records
 * officers (previously table rows only). Adding an officer also puts the user
 * in the records-officer ACL group, which TransferAccess::isOfficer reads.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use AhgTransfer\Support\TransferAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferSetupService
{
    public function bodies()
    {
        return DB::table('transfer_body')->orderBy('name')->get()->map(function ($b) {
            $b->officers = DB::table('transfer_body_officer as o')->join('user as u', 'u.id', '=', 'o.user_id')
                ->where('o.body_id', $b->id)->orderBy('u.username')->get(['o.user_id', 'u.username']);

            return $b;
        });
    }

    public function destinations()
    {
        return DB::table('transfer_destination')->orderBy('name')->get();
    }

    public function levels(): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', 'transfer_destination_level')->where('is_active', 1)
            ->orderBy('sort_order')->pluck('label', 'code')->all();
    }

    public function packagers(): array
    {
        return app(PackagerRegistry::class)->keys();
    }

    public function saveBody(array $d, ?int $id = null): int
    {
        $row = ['code' => $d['code'], 'name' => $d['name'], 'jurisdiction' => $d['jurisdiction'] ?? null,
            'api_key_id' => $d['api_key_id'] ?? null, 'is_active' => ! empty($d['is_active']), 'updated_at' => now()];
        if ($id) {
            DB::table('transfer_body')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('transfer_body')->insertGetId($row + ['created_at' => now()]);
    }

    public function saveDestination(array $d, ?int $id = null): int
    {
        $row = ['code' => $d['code'], 'name' => $d['name'], 'level' => $d['level'], 'jurisdiction' => $d['jurisdiction'] ?? null,
            'repository_id' => $d['repository_id'] ?? null, 'packager' => $d['packager'], 'is_active' => ! empty($d['is_active']), 'updated_at' => now()];
        if ($id) {
            DB::table('transfer_destination')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('transfer_destination')->insertGetId($row + ['created_at' => now()]);
    }

    public function addOfficer(int $bodyId, string $username): void
    {
        $userId = (int) DB::table('user')->where('username', $username)->value('id');
        $group = TransferAccess::officerGroupId();
        if (! $userId || ! $group) {
            throw ValidationException::withMessages(['username' => $userId ? __('The records officer group is not set up.') : __('No user with that username.')]);
        }
        DB::transaction(function () use ($bodyId, $userId, $group) {
            DB::table('transfer_body_officer')->insertOrIgnore(['body_id' => $bodyId, 'user_id' => $userId]);
            if (! DB::table('acl_user_group')->where('user_id', $userId)->where('group_id', $group)->exists()) {
                DB::table('acl_user_group')->insert(['user_id' => $userId, 'group_id' => $group, 'serial_number' => 0]);
            }
        });
    }

    /** Removes the link; the group membership goes when the user is an officer of no other body. */
    public function removeOfficer(int $bodyId, int $userId): void
    {
        DB::transaction(function () use ($bodyId, $userId) {
            DB::table('transfer_body_officer')->where('body_id', $bodyId)->where('user_id', $userId)->delete();
            $group = TransferAccess::officerGroupId();
            if ($group && ! DB::table('transfer_body_officer')->where('user_id', $userId)->exists()) {
                DB::table('acl_user_group')->where('user_id', $userId)->where('group_id', $group)->delete();
            }
        });
    }
}
