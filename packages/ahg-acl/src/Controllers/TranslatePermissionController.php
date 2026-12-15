<?php

/**
 * TranslatePermissionController - Controller for Heratio
 *
 * Issue #744 - Admin translate ACL matrix page.
 *
 * PSIS parity surface: /admin/translatePermission. PSIS only ever served a
 * "you don't have permission" placeholder here; Heratio implements the real
 * matrix (rows = ACL groups, columns = enabled locales). A ticked cell stores
 * a grant in acl_permission with action='translate' and constants={"language":
 * "<code>"} (one row per (group, locale) pair), keeping the canonical
 * single-row group-level 'translate' grant intact when present.
 *
 * Copyright (C) 2026 Plain Sailing Information Systems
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

namespace AhgAcl\Controllers;

use AhgCore\Support\InterfaceLanguages;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TranslatePermissionController extends Controller
{
    /**
     * GET /admin/translate-permissions - render the matrix.
     */
    public function index(Request $request)
    {
        $groups = $this->getGroups();
        $locales = $this->getLocales();
        $matrix = $this->buildMatrix($groups, $locales);

        return view('ahg-acl::translate-permissions', [
            'groups' => $groups,
            'locales' => $locales,
            'matrix' => $matrix,
        ]);
    }

    /**
     * POST /admin/translate-permissions - toggle a single cell.
     *
     * Body: { group_id: int, locale: string, grant: bool }
     * Returns: { ok: true, granted: bool }
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'group_id' => 'required|integer|exists:acl_group,id',
            'locale' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($this->getLocales()))],
            'grant' => 'required|boolean',
        ]);

        $now = now()->toDateTimeString();
        $constants = json_encode(['language' => $data['locale']]);

        $existing = DB::table('acl_permission')
            ->where('group_id', $data['group_id'])
            ->whereNull('object_id')
            ->where('action', 'translate')
            ->where('constants', $constants)
            ->first();

        if ($data['grant']) {
            if (! $existing) {
                DB::table('acl_permission')->insert([
                    'group_id' => $data['group_id'],
                    'object_id' => null,
                    'action' => 'translate',
                    'grant_deny' => 1,
                    'constants' => $constants,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'serial_number' => 0,
                ]);
            } else {
                DB::table('acl_permission')->where('id', $existing->id)->update([
                    'grant_deny' => 1,
                    'updated_at' => $now,
                ]);
            }
        } else {
            if ($existing) {
                DB::table('acl_permission')->where('id', $existing->id)->delete();
            }
        }
        \AhgCore\Services\AclService::forgetGroupMemberCaches((int) $data['group_id']); // audit H-06

        return response()->json([
            'ok' => true,
            'granted' => (bool) $data['grant'],
        ]);
    }

    /**
     * Get all ACL groups for the matrix rows.
     */
    private function getGroups(): \Illuminate\Support\Collection
    {
        return DB::table('acl_group as g')
            ->leftJoin('acl_group_i18n as gi', function ($j) {
                $j->on('gi.id', '=', 'g.id')->where('gi.culture', '=', 'en');
            })
            ->select('g.id', 'gi.name')
            ->orderBy('gi.name')
            ->get();
    }

    /** The languages switched on for this site: code => name. */
    private function getLocales(): array
    {
        $out = [];
        foreach (InterfaceLanguages::enabled() as $code) {
            $out[$code] = InterfaceLanguages::name($code);
        }

        return $out;
    }

    /**
     * Build a [group_id][locale] => bool lookup of existing translate-language
     * grants so the view can pre-tick the matrix in a single query.
     */
    private function buildMatrix(\Illuminate\Support\Collection $groups, array $locales): array
    {
        $groupIds = $groups->pluck('id')->all();
        if (empty($groupIds)) {
            return [];
        }

        $rows = DB::table('acl_permission')
            ->whereIn('group_id', $groupIds)
            ->whereNull('object_id')
            ->where('action', 'translate')
            ->where('grant_deny', 1)
            ->whereNotNull('constants')
            ->get(['group_id', 'constants']);

        $out = [];
        foreach ($rows as $r) {
            $decoded = json_decode($r->constants ?? '', true);
            if (! is_array($decoded) || ! isset($decoded['language'])) {
                continue;
            }
            $code = $decoded['language'];
            if (! array_key_exists($code, $locales)) {
                continue;
            }
            $out[$r->group_id][$code] = true;
        }

        return $out;
    }
}
