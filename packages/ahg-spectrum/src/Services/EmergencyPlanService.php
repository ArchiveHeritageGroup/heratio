<?php

/**
 * EmergencyPlanService - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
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

namespace AhgSpectrum\Services;

use AhgCore\Support\AuditLog;
use AhgCore\Support\DropdownOptions;
use AhgCore\Support\I18nFallback;
use AhgStorageManage\Services\StorageService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Emergency planning (heratio#1824): a salvage priority per object or per
 * storage container, the institution's emergency plan document and its
 * contacts, and the printable salvage list the team takes into a building.
 */
class EmergencyPlanService
{
    // ---------- Vocabularies (Dropdown Manager) -----------------------

    /** code => label, most urgent first (the Dropdown Manager order). */
    public static function priorities(): array
    {
        return DropdownOptions::resolve('salvage_priority', ['1' => 'First - save first', '2' => 'Second', '3' => 'Third', '4' => 'Last']);
    }

    /** Position of a priority in the list: lower is more urgent; unknown codes go last. */
    public static function rank(?string $code): int
    {
        $pos = array_search((string) $code, array_map('strval', array_keys(self::priorities())), true);

        return $pos === false ? PHP_INT_MAX : $pos;
    }

    // ---------- Read --------------------------------------------------

    public static function forObject(int $objectId): ?object
    {
        return DB::table('spectrum_salvage_priority')->where('object_id', $objectId)->first();
    }

    /** The object's containers, each with its own salvage priority row or null. */
    public static function containersOf(int $objectId): array
    {
        $containers = app(ProcedureActionService::class)->containers($objectId);
        $rows = DB::table('spectrum_salvage_priority')->whereIn('container_id', array_map(fn ($c) => $c->id, $containers))->get()->keyBy('container_id');
        foreach ($containers as $c) {
            $c->salvage = $rows[$c->id] ?? null;
        }

        return $containers;
    }

    public static function plan(): ?object
    {
        return DB::table('spectrum_emergency_plan')->orderBy('id')->first();
    }

    public static function contacts(): Collection
    {
        return DB::table('spectrum_emergency_contact')->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * The salvage list: every object with a priority of its own or through
     * its container, grouped by location. Locations come most urgent first
     * (by the most urgent object in them), then by name; inside a location,
     * objects by priority and then title. An object's own priority wins over
     * its container's.
     *
     * @return array<int, array{location: string, container_id: ?int, rank: int, objects: array}>
     */
    public static function salvageList(): array
    {
        $culture = app()->getLocale();
        $priorities = self::priorities();
        $own = DB::table('spectrum_salvage_priority')->whereNotNull('object_id')->get()->keyBy('object_id');
        $boxes = DB::table('spectrum_salvage_priority')->whereNotNull('container_id')->get()->keyBy('container_id');

        // Objects in a prioritised container count too, at the container's priority.
        $ids = $own->keys()->map(fn ($v) => (int) $v)->all();
        foreach ($boxes as $boxId => $box) {
            $q = DB::table('relation');
            StorageService::whereBox($q, (int) $boxId);
            foreach ($q->selectRaw(StorageService::RECORD_END.' as record_id')->pluck('record_id') as $rid) {
                $ids[] = (int) $rid;
            }
        }
        $ids = array_values(array_unique($ids));
        if (! $ids) {
            return [];
        }

        $objects = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'information_object.id')
            ->whereIn('information_object.id', $ids)
            ->get(['information_object.id', 'information_object.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')])
            ->keyBy('id');

        $groups = [];
        $svc = app(ProcedureActionService::class);
        // ponytail: two queries per object; fine for a printed list of hundreds. Batch the container lookup if a site prioritises thousands.
        foreach ($objects as $id => $o) {
            $containers = $svc->containers((int) $id);
            $box = null;
            foreach ($containers as $c) {
                if (isset($boxes[$c->id]) && ($box === null || self::rank($boxes[$c->id]->priority) < self::rank($boxes[$box->id]->priority))) {
                    $box = $c;
                }
            }
            $first = $box ?? ($containers[0] ?? null);
            $key = $first ? 'c'.$first->id : 'none';
            $row = $own[$id] ?? ($box ? $boxes[$box->id] : null);
            $groups[$key] ??= [
                'location' => $first ? trim(($first->name ?: '#'.$first->id).($first->location ? ' - '.$first->location : '')) : __('No storage location recorded'),
                'container_id' => $first->id ?? null,
                'container_priority' => $first && isset($boxes[$first->id]) ? $boxes[$first->id]->priority : null,
                'rank' => PHP_INT_MAX,
                'objects' => [],
            ];
            $o->priority = $row->priority ?? null;
            $o->priority_label = $priorities[$o->priority] ?? (string) $o->priority;
            $o->handling_note = $row->handling_note ?? null;
            $o->place = $svc->whereabouts((int) $id);
            $o->rank = self::rank($o->priority);
            $groups[$key]['objects'][] = $o;
            $groups[$key]['rank'] = min($groups[$key]['rank'], $o->rank);
        }

        foreach ($groups as &$g) {
            usort($g['objects'], fn ($a, $b) => [$a->rank, (string) $a->title] <=> [$b->rank, (string) $b->title]);
        }
        unset($g);
        usort($groups, fn ($a, $b) => [$a['container_id'] === null ? 1 : 0, $a['rank'], $a['location']] <=> [$b['container_id'] === null ? 1 : 0, $b['rank'], $b['location']]);

        return $groups;
    }

    // ---------- Write -------------------------------------------------

    /** Set or clear (null priority) the salvage priority of an object or a container. */
    public static function setPriority(string $column, int $id, ?string $priority, ?string $note, int $userId): void
    {
        if ($priority === null || $priority === '') {
            DB::table('spectrum_salvage_priority')->where($column, $id)->delete();
            AuditLog::captureMutation($id, 'spectrum_salvage_priority', 'delete', ['data' => [$column => $id]]);

            return;
        }
        DB::table('spectrum_salvage_priority')->updateOrInsert([$column => $id], ['priority' => $priority, 'handling_note' => $note ?: null, 'updated_at' => now(), 'updated_by' => $userId]);
        AuditLog::captureMutation($id, 'spectrum_salvage_priority', 'update', ['data' => [$column => $id, 'priority' => $priority]]);
    }

    public static function savePlan(array $data, int $userId): void
    {
        $row = ['plan_title' => $data['plan_title'] ?: null, 'plan_url' => $data['plan_url'] ?: null, 'next_review_date' => $data['next_review_date'] ?: null, 'plan_note' => $data['plan_note'] ?: null, 'updated_at' => now(), 'updated_by' => $userId];
        $plan = self::plan();
        $plan ? DB::table('spectrum_emergency_plan')->where('id', $plan->id)->update($row) : DB::table('spectrum_emergency_plan')->insert($row);
        AuditLog::captureMutation((int) ($plan->id ?? 0), 'spectrum_emergency_plan', 'update', ['data' => array_intersect_key($row, array_flip(['plan_title', 'plan_url', 'next_review_date']))]);
    }

    public static function addContact(array $data, int $userId): void
    {
        $id = (int) DB::table('spectrum_emergency_contact')->insertGetId([
            'name' => $data['name'], 'role' => $data['role'] ?: null, 'phone' => $data['phone'] ?: null, 'email' => $data['email'] ?: null,
            'sort_order' => (int) DB::table('spectrum_emergency_contact')->max('sort_order') + 10, 'created_at' => now(), 'created_by' => $userId,
        ]);
        AuditLog::captureMutation($id, 'spectrum_emergency_contact', 'create', ['data' => ['name' => $data['name'], 'role' => $data['role'] ?? null]]);
    }

    public static function removeContact(int $id): bool
    {
        $gone = DB::table('spectrum_emergency_contact')->where('id', $id)->delete() > 0;
        if ($gone) {
            AuditLog::captureMutation($id, 'spectrum_emergency_contact', 'delete', ['data' => []]);
        }

        return $gone;
    }
}
