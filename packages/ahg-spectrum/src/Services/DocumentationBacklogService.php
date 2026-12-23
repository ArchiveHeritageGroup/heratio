<?php

/**
 * DocumentationBacklogService - Heratio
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The documentation backlog (heratio#1826): what in a collection is not yet
 * documented well enough, with targets, the person working on it and
 * progress. An item belongs to the record it was added on, usually a
 * collection or fonds; progress for a record counts its own items and those
 * of every record below it (lft/rgt).
 */
class DocumentationBacklogService
{
    public const TABLE = 'spectrum_documentation_backlog';

    public const OPEN = 'open';

    public const IN_PROGRESS = 'in_progress';

    public const DONE = 'done';

    public const FIELDS = ['title', 'gap_type', 'location_note', 'items_total', 'items_done', 'target_date', 'assigned_to', 'status', 'note'];

    public static function statuses(): array
    {
        return DropdownOptions::known('documentation_backlog_status', [self::OPEN => 'Open', self::IN_PROGRESS => 'In progress', self::DONE => 'Done']);
    }

    public static function gapTypes(): array
    {
        return DropdownOptions::resolve('documentation_gap_type', ['no_record' => 'No catalogue record', 'minimal_record' => 'Minimal record', 'no_images' => 'No images', 'no_location' => 'No location recorded', 'needs_research' => 'Needs research', 'other' => 'Other']);
    }

    /** id => name of the people a backlog item can be given to (the workflow page's list). */
    public static function assignees(): array
    {
        $users = DB::table('user')->whereNotNull('username')->where('username', '!=', '')->orderBy('username')->pluck('username', 'id');
        if (\AhgCore\Services\AclService::isRepositoryScoped((int) auth()->id())) {
            // A shared practice account is not shown the names of the staff.
            $users = $users->only([(int) auth()->id()]);
        }

        return $users->all();
    }

    /** The record's items and those of the records below it, open work first. */
    public static function forRecord(int $objectId): Collection
    {
        $culture = app()->getLocale();
        $node = DB::table('information_object')->where('id', $objectId)->first(['lft', 'rgt']);

        return DB::table(self::TABLE.' as b')
            ->join('information_object as io', 'io.id', '=', 'b.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->leftJoin('user as u', 'u.id', '=', 'b.assigned_to')
            ->where(function ($q) use ($objectId, $node) {
                $q->where('b.object_id', $objectId);
                if ($node && $node->rgt > $node->lft + 1) {
                    $q->orWhere(fn ($w) => $w->where('io.lft', '>', $node->lft)->where('io.rgt', '<', $node->rgt));
                }
            })
            ->orderByRaw("b.status = 'done'")->orderByRaw('b.target_date IS NULL')->orderBy('b.target_date')->orderBy('b.id')
            ->get(['b.*', 'u.username as assignee', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'record_title')]);
    }

    /**
     * Progress over a set of items: items closed of all items, and documented
     * of estimated (only items that give an estimate count there).
     *
     * @return array{items: int, done_items: int, estimated: int, documented: int, percent: int}
     */
    public static function progress(Collection $items): array
    {
        $estimated = (int) $items->sum(fn ($i) => (int) ($i->items_total ?? 0));
        $documented = (int) $items->sum(fn ($i) => $i->items_total ? min((int) $i->items_done, (int) $i->items_total) : 0);
        $done = $items->where('status', self::DONE)->count();
        $percent = $estimated > 0 ? (int) floor($documented * 100 / $estimated) : ($items->count() ? (int) floor($done * 100 / $items->count()) : 0);

        return ['items' => $items->count(), 'done_items' => $done, 'estimated' => $estimated, 'documented' => $documented, 'percent' => $percent];
    }

    /** One row per record that holds backlog items, with its progress: the overview across collections. */
    public static function overview(): Collection
    {
        $culture = app()->getLocale();
        $items = DB::table(self::TABLE)->get();

        return DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('io.id', $items->pluck('object_id')->unique())
            ->get(['io.id', 'io.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')])
            ->map(function ($r) use ($items) {
                $mine = $items->where('object_id', $r->id);
                $r->progress = self::progress($mine);
                $r->open = $mine->where('status', '!=', self::DONE)->count();
                $r->next_target = $mine->where('status', '!=', self::DONE)->pluck('target_date')->filter()->sort()->first();

                return $r;
            })
            ->sortBy([['open', 'desc'], ['title', 'asc']])->values();
    }

    public static function find(int $objectId, int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->where('object_id', $objectId)->first();
    }

    public static function add(int $objectId, array $data, int $userId): int
    {
        $row = self::only($data) + ['object_id' => $objectId, 'created_by' => $userId, 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now()];
        $row['closed_at'] = ($row['status'] ?? null) === self::DONE ? now() : null;
        $id = (int) DB::table(self::TABLE)->insertGetId($row);
        self::history($objectId, $id, 'backlog_added', (string) $row['title'], $userId);
        AuditLog::captureMutation($id, self::TABLE, 'create', ['data' => array_intersect_key($row, array_flip(['object_id', 'title', 'status', 'assigned_to']))]);

        return $id;
    }

    public static function update(int $objectId, int $id, array $data, int $userId): bool
    {
        $before = self::find($objectId, $id);
        if (! $before) {
            return false;
        }
        $changes = self::only($data);
        $status = $changes['status'] ?? $before->status;
        $changes['closed_at'] = $status === self::DONE ? ($before->closed_at ?? now()) : null;
        DB::table(self::TABLE)->where('id', $id)->update($changes + ['updated_by' => $userId, 'updated_at' => now()]);
        if ($status !== $before->status) {
            self::history($objectId, $id, 'backlog_'.$status, (string) ($changes['title'] ?? $before->title), $userId);
        }
        AuditLog::captureMutation($id, self::TABLE, 'update', ['data' => $changes]);

        return true;
    }

    private static function only(array $data): array
    {
        $out = array_intersect_key($data, array_flip(self::FIELDS));
        foreach ($out as $k => $v) {
            if ($v === '') {
                $out[$k] = null;
            }
        }
        $out['items_done'] = (int) ($out['items_done'] ?? 0);

        return $out;
    }

    private static function history(int $objectId, int $id, string $action, string $description, int $userId): void
    {
        DB::table('spectrum_procedure_history')->insert([
            'object_id' => $objectId, 'procedure_type' => 'documentation_planning', 'procedure_id' => $id, 'action' => $action,
            'description' => mb_substr($description, 0, 255), 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
