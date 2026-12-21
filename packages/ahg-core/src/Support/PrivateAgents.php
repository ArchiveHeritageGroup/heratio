<?php

/**
 * Login accounts, donors and rights holders are stored as actors and carry a
 * published status row like any other, but they are not authority records. This
 * keeps them out of authority lists, name searches and the RiC API.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Support;

use AhgCore\Models\AclGroup;
use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;

final class PrivateAgents
{
    public const CLASSES = ['QubitUser', 'QubitDonor', 'QubitRightsHolder'];

    /**
     * The kinds the current user may not find. Accounts: nobody. Donors and
     * rights holders: staff only, whose forms look them up.
     *
     * @return string[]
     */
    private static function hiddenClasses(): array
    {
        $user = AclService::getUser();
        $staff = $user && array_intersect(
            [AclGroup::ADMINISTRATOR_ID, AclGroup::EDITOR_ID, AclGroup::CONTRIBUTOR_ID],
            AclService::getUserGroups($user->id ?? null)
        );

        return $staff ? ['QubitUser'] : self::CLASSES;
    }

    /** Leave them out of an actor query. */
    public static function exclude($query, string $idColumn): void
    {
        $query->whereNotExists(fn ($sub) => $sub->select(DB::raw(1))->from('object as private_agent')
            ->whereColumn('private_agent.id', $idColumn)
            ->whereIn('private_agent.class_name', self::hiddenClasses()));
    }

    /**
     * must_not clause for the site search. Reindexing leaves them out; this
     * also covers an index built before that.
     */
    public static function searchClause(): array
    {
        $ids = DB::table('user')->select('id')
            ->union(DB::table('donor')->select('id'))
            ->union(DB::table('rights_holder')->select('id'))
            ->pluck('id')->map(fn ($id) => (string) $id)->all();

        return ['ids' => ['values' => $ids]];
    }
}
