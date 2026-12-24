<?php

/**
 * AiOptOutService - Heratio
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
 */

namespace AhgCore\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "No AI processing" flag on a record or a repository (heratio#1803,
 * AI4LAM principle 4: a right of refusal over AI use of materials).
 *
 * A flag on a record covers the record and every record below it; a flag on a
 * repository covers every record it holds. Every AI entry point asks
 * isExcluded() with the record id (a digital object id is mapped to its
 * record) and refuses when it is true.
 */
class AiOptOutService
{
    public const TABLE = 'ahg_ai_optout';

    public const MESSAGE = 'AI processing is switched off for this record or its collection.';

    /** @var array<int, ?object> per-request memo: object id => governing flag (object_id, reason), null when not flagged */
    private static array $memo = [];

    private static ?bool $hasTable = null;

    /** Whether any flag exists at all, so a bulk run with none pays one query. */
    private static ?bool $anyFlag = null;

    public static function available(): bool
    {
        return self::$hasTable ??= Schema::hasTable(self::TABLE);
    }

    public static function isExcluded(int $objectId): bool
    {
        return self::governing($objectId) !== null;
    }

    /**
     * The reason given for the flag that covers this object ('' when none was
     * given), or null when AI processing is allowed.
     */
    public static function reason(int $objectId): ?string
    {
        $row = self::governing($objectId);

        return $row ? (string) ($row->reason ?? '') : null;
    }

    /**
     * The flag that covers this object - its own, else the nearest flagged
     * record above it, else its repository's - or null when AI is allowed.
     */
    public static function governing(int $objectId): ?object
    {
        if ($objectId <= 0 || ! self::available()) {
            return null;
        }
        if (! (self::$anyFlag ??= DB::table(self::TABLE)->exists())) {
            return null;
        }
        if (array_key_exists($objectId, self::$memo)) {
            return self::$memo[$objectId];
        }

        // A digital object counts as the record it belongs to.
        $ioId = $objectId;
        if (! DB::table('information_object')->where('id', $objectId)->exists()) {
            $ioId = (int) (DB::table('digital_object')->where('id', $objectId)->value('object_id') ?? $objectId);
        }

        // Candidates in order of precedence: the object, its record, the records
        // above it (nearest first), then the repositories that hold them.
        $records = [$objectId, $ioId];
        $repos = [];
        $io = DB::table('information_object')->where('id', $ioId)->first(['lft', 'rgt', 'repository_id']);
        if ($io && $io->repository_id) {
            $repos[] = (int) $io->repository_id;
        }
        // A record without nested-set values has no ancestors to walk.
        if ($io && $io->lft !== null && $io->rgt !== null) {
            $chain = DB::table('information_object')
                ->where('lft', '<=', $io->lft)->where('rgt', '>=', $io->rgt)
                ->orderByDesc('lft')->get(['id', 'repository_id']);
            foreach ($chain as $a) {
                $records[] = (int) $a->id;
                if ($a->repository_id) {
                    $repos[] = (int) $a->repository_id;
                }
            }
        }
        $order = array_values(array_unique(array_merge($records, $repos)));
        $rows = DB::table(self::TABLE)->whereIn('object_id', $order)->get(['object_id', 'reason'])->keyBy('object_id');
        $found = null;
        foreach ($order as $id) {
            if (isset($rows[$id])) {
                $found = $rows[$id];
                break;
            }
        }

        return self::$memo[$objectId] = $found;
    }

    /** Where the covering flag was set, in words: this record, a collection above it, or its repository. */
    public static function where(int $objectId): ?string
    {
        $row = self::governing($objectId);
        if (! $row) {
            return null;
        }
        $flagged = (int) $row->object_id;
        $ioId = DB::table('information_object')->where('id', $objectId)->exists()
            ? $objectId
            : (int) (DB::table('digital_object')->where('id', $objectId)->value('object_id') ?? $objectId);
        if ($flagged === $objectId || $flagged === $ioId) {
            return __('Set on this record.');
        }
        if (DB::table('object')->where('id', $flagged)->value('class_name') === 'QubitRepository') {
            $name = DB::table('actor_i18n')->where('id', $flagged)->orderByRaw("culture = 'en' DESC")->value('authorized_form_of_name');

            return __('Set on the repository ":name".', ['name' => $name ?: '#'.$flagged]);
        }
        $title = DB::table('information_object_i18n')->where('id', $flagged)->orderByRaw("culture = 'en' DESC")->value('title');

        return __('Set on the collection ":title" above this record.', ['title' => $title ?: '#'.$flagged]);
    }

    /** The refusal text: the reason when one was given, and where the flag was set. */
    public static function message(int $objectId): string
    {
        $reason = trim((string) self::reason($objectId));
        $where = (string) self::where($objectId);

        return trim(self::MESSAGE.($reason !== '' ? ' Reason: '.$reason : '').' '.$where);
    }

    public static function ownFlag(int $objectId): ?object
    {
        if (! self::available()) {
            return null;
        }

        return DB::table(self::TABLE)->where('object_id', $objectId)->first();
    }

    /** Set or clear the flag on a record or repository from an edit form. */
    public static function save(int $objectId, bool $excluded, ?string $reason, ?int $userId): void
    {
        if (! self::available()) {
            return;
        }
        self::$memo = [];
        self::$anyFlag = null;
        $type = DB::table('object')->where('id', $objectId)->value('class_name') === 'QubitRepository' ? 'repository' : 'information_object';
        if (! $excluded) {
            $before = DB::table(self::TABLE)->where('object_id', $objectId)->first();
            DB::table(self::TABLE)->where('object_id', $objectId)->delete();
            if ($before) {
                \AhgCore\Support\AuditLog::captureSecondaryMutation($objectId, $type, 'ai_optout_cleared', ['before' => (array) $before, 'user_id' => $userId]);
            }

            return;
        }
        $reason = trim((string) $reason);
        $reason = $reason !== '' ? mb_substr($reason, 0, 1000) : null;
        DB::table(self::TABLE)->updateOrInsert(
            ['object_id' => $objectId],
            ['reason' => $reason, 'set_by' => $userId, 'updated_at' => now()]
        );
        \AhgCore\Support\AuditLog::captureSecondaryMutation($objectId, $type, 'ai_optout_set', ['after' => ['reason' => $reason], 'user_id' => $userId]); // heratio#1803
    }

    /** Number of records and repositories flagged directly (for the AI usage report). */
    public static function countFlagged(): int
    {
        return self::available() ? DB::table(self::TABLE)->count() : 0;
    }

    /** Forget the per-request memo (tests, long-running workers). */
    public static function flush(): void
    {
        self::$memo = [];
        self::$hasTable = null;
        self::$anyFlag = null;
    }
}
