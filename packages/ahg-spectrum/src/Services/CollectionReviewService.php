<?php

/**
 * CollectionReviewService - Heratio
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
 * Collections reviews (heratio#1827): a review held on a record (usually a
 * collection) with its criteria and reviewer, and a score, recommended action
 * and note for each object reviewed. An object marked for deaccession can
 * start its deaccession from the review.
 */
class CollectionReviewService
{
    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const DEACCESSION = 'deaccession';

    /** Scores run 1 (low) to 5 (high). */
    public const MAX_SCORE = 5;

    private const ATTEMPTS = 3;

    public static function statuses(): array
    {
        return DropdownOptions::known('collection_review_status', [self::OPEN => 'Open', self::CLOSED => 'Closed']);
    }

    /** "deaccession" starts a deaccession, so it is kept; the other actions are editable. */
    public static function actions(): array
    {
        $actions = DropdownOptions::resolve('collection_review_action', ['retain' => 'Retain', 'transfer' => 'Transfer', self::DEACCESSION => 'Deaccession', 'further_research' => 'Further research']);

        return $actions + [self::DEACCESSION => 'Deaccession'];
    }

    /** Reviews held on this record, newest first, each with its objects. */
    public static function forRecord(int $objectId): Collection
    {
        $reviews = DB::table('spectrum_collection_review')->where('object_id', $objectId)->orderByDesc('review_date')->orderByDesc('id')->get();
        $items = self::items($reviews->pluck('id')->all())->groupBy('review_id');

        return $reviews->map(function ($r) use ($items) {
            $r->items = ($items[$r->id] ?? collect())->values();

            return $r;
        });
    }

    /** The object's outcome in every review that scored it, newest first: what its own page shows. */
    public static function outcomesFor(int $objectId): Collection
    {
        $culture = app()->getLocale();

        return DB::table('spectrum_collection_review_item as i')
            ->join('spectrum_collection_review as r', 'r.id', '=', 'i.review_id')
            ->join('information_object as io', 'io.id', '=', 'r.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->where('i.object_id', $objectId)
            ->orderByDesc('r.review_date')->orderByDesc('r.id')
            ->get(['i.*', 'r.review_reference', 'r.title as review_title', 'r.review_date', 'r.reviewer', 'r.status as review_status', 'slug.slug as review_slug', I18nFallback::col('information_object_i18n', 'title', 'held_on')]);
    }

    public static function find(int $objectId, int $id): ?object
    {
        return DB::table('spectrum_collection_review')->where('id', $id)->where('object_id', $objectId)->first();
    }

    public static function item(int $reviewId, int $itemId): ?object
    {
        return DB::table('spectrum_collection_review_item')->where('id', $itemId)->where('review_id', $reviewId)->first();
    }

    /** @return string the review's reference, CR-YYYY-NNNN */
    public static function create(int $objectId, array $data, array $objectIds, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $data, $objectIds, $userId) {
            $stem = 'CR-'.now()->format('Y').'-';
            $last = DB::table('spectrum_collection_review')->where('review_reference', 'like', $stem.'%')->lockForUpdate()
                ->selectRaw('MAX(CAST(SUBSTRING(review_reference, ?) AS UNSIGNED)) AS n', [strlen($stem) + 1])->value('n');
            $reference = $stem.str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
            $id = (int) DB::table('spectrum_collection_review')->insertGetId([
                'object_id' => $objectId, 'review_reference' => $reference, 'title' => $data['title'], 'criteria' => $data['criteria'],
                'reviewer' => $data['reviewer'], 'review_date' => $data['review_date'], 'status' => self::OPEN,
                'created_by' => $userId, 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            self::addObjects($id, $objectIds);
            self::history($objectId, $id, 'review_created', $reference, $userId);
            AuditLog::captureMutation($id, 'spectrum_collection_review', 'create', ['data' => ['object_id' => $objectId, 'review_reference' => $reference, 'objects' => $objectIds]]);

            return $reference;
        }, self::ATTEMPTS);
    }

    public static function addObjects(int $reviewId, array $objectIds): void
    {
        foreach ($objectIds as $oid) {
            DB::table('spectrum_collection_review_item')->insertOrIgnore(['review_id' => $reviewId, 'object_id' => (int) $oid]);
        }
    }

    /**
     * Save the findings: review fields plus each item's score, action and note.
     * $items is [item id => [score, recommended_action, note]]; ids not in this review are ignored.
     */
    public static function saveFindings(int $objectId, int $reviewId, array $data, array $items, int $userId): void
    {
        DB::transaction(function () use ($objectId, $reviewId, $data, $items, $userId) {
            $before = self::find($objectId, $reviewId);
            $changes = array_intersect_key($data, array_flip(['title', 'criteria', 'reviewer', 'review_date', 'status', 'summary']));
            DB::table('spectrum_collection_review')->where('id', $reviewId)->update($changes + ['updated_by' => $userId, 'updated_at' => now()]);
            foreach ($items as $itemId => $item) {
                DB::table('spectrum_collection_review_item')->where('id', (int) $itemId)->where('review_id', $reviewId)->update([
                    'score' => ($item['score'] ?? '') === '' ? null : (int) $item['score'],
                    'recommended_action' => ($item['recommended_action'] ?? '') ?: null,
                    'note' => ($item['note'] ?? '') ?: null,
                ]);
            }
            if (($changes['status'] ?? $before->status) !== $before->status) {
                self::history($objectId, $reviewId, 'review_'.$changes['status'], (string) $before->review_reference, $userId);
            }
            AuditLog::captureMutation($reviewId, 'spectrum_collection_review', 'update', ['data' => $changes + ['items' => count($items)]]);
        });
    }

    /**
     * Hand an object over to deaccession: its deaccession workflow starts at
     * "identify object for review", noting the review, and the review item is
     * stamped. Returns false when the item is not marked for deaccession.
     */
    public static function startDeaccession(object $review, object $item, int $userId): bool
    {
        if ($item->recommended_action !== self::DEACCESSION) {
            return false;
        }
        DB::transaction(function () use ($review, $item, $userId) {
            app(ProcedureActionService::class)->completeTheseSteps((int) $item->object_id, 'deaccession', ['identify_object_for_review'], 'collections_review:'.$review->review_reference, $userId);
            DB::table('spectrum_collection_review_item')->where('id', $item->id)->whereNull('deaccession_started_at')->update(['deaccession_started_at' => now()]);
            self::history((int) $item->object_id, (int) $review->id, 'deaccession_started', (string) $review->review_reference, $userId, 'deaccession');
            AuditLog::captureMutation((int) $item->id, 'spectrum_collection_review_item', 'deaccession_started', ['data' => ['object_id' => $item->object_id, 'review' => $review->review_reference]]);
        });

        return true;
    }

    private static function items(array $reviewIds): Collection
    {
        if (! $reviewIds) {
            return collect();
        }
        $culture = app()->getLocale();

        return DB::table('spectrum_collection_review_item as i')
            ->join('information_object as io', 'io.id', '=', 'i.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('i.review_id', $reviewIds)
            ->orderBy('io.identifier')->orderBy('i.id')
            ->get(['i.*', 'io.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')]);
    }

    private static function history(int $objectId, int $id, string $action, string $description, int $userId, string $type = 'collections_review'): void
    {
        DB::table('spectrum_procedure_history')->insert([
            'object_id' => $objectId, 'procedure_type' => $type, 'procedure_id' => $id, 'action' => $action,
            'description' => $description, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
