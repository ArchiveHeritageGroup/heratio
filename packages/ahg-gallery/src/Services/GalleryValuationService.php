<?php

/**
 * GalleryValuationService - valuations of gallery artworks.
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

namespace AhgGallery\Services;

use AhgCore\Support\AuditLog;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * Each valuation belongs to one artwork (gallery_valuation.object_id). One
 * valuation per artwork is the current one (is_current = 1); saving a
 * valuation marked current clears the flag on that artwork's others, and
 * deleting the current one hands the flag to the newest that is left.
 */
class GalleryValuationService
{
    /** Columns the form writes. */
    public const FIELDS = ['object_id', 'valuation_type', 'value_amount', 'currency', 'valuation_date', 'valid_until',
        'appraiser_name', 'appraiser_organization', 'notes'];

    /** Valuations with their artwork's title and slug, newest first. */
    public function list(?int $objectId = null, ?int $id = null, string $culture = 'en'): array
    {
        return DB::table('gallery_valuation as gv')
            ->leftJoin('slug', 'gv.object_id', '=', 'slug.object_id')
            ->leftJoin('information_object as io', 'gv.object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'gv.object_id', $culture))
            ->when($objectId, fn ($q) => $q->where('gv.object_id', $objectId))
            ->when($id, fn ($q) => $q->where('gv.id', $id))
            ->select('gv.*', 'slug.slug as artwork_slug', 'io.identifier as artwork_identifier', I18nFallback::col('i18n', 'title', 'artwork_title'))
            ->orderByDesc('gv.valuation_date')->orderByDesc('gv.id')
            ->get()->all();
    }

    public function find(int $id): ?object
    {
        return DB::table('gallery_valuation')->where('id', $id)->first();
    }

    /** The gallery artwork with this id (title, identifier, slug), or null when it is not a gallery record. */
    public function artwork(int $objectId, string $culture = 'en'): ?object
    {
        return GalleryStatsService::galleryObjects()
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->where('io.id', $objectId)
            ->select('io.id', 'io.identifier', 'slug.slug', I18nFallback::col('i18n', 'title', 'title'))
            ->first();
    }

    /** Gallery artworks matching a title or identifier, for the artwork picker. */
    public function searchArtworks(string $term, string $culture = 'en', int $limit = 20): array
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return GalleryStatsService::galleryObjects()
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->where(function ($q) use ($like) {
                $q->where(I18nFallback::col('i18n', 'title'), 'like', $like)->orWhere('io.identifier', 'like', $like);
            })
            ->select('io.id', 'io.identifier', I18nFallback::col('i18n', 'title', 'title'))
            ->orderBy(I18nFallback::col('i18n', 'title'))
            ->limit($limit)->get()->all();
    }

    /** Insert ($id null) or update a valuation. Returns its id. */
    public function save(array $data, bool $current, ?int $id = null, ?int $userId = null): int
    {
        $row = array_intersect_key($data, array_flip(self::FIELDS));
        $row['is_current'] = $current ? 1 : 0;

        return DB::transaction(function () use ($row, $id, $userId, $current) {
            $before = $id ? (array) $this->find($id) : null;
            if ($id) {
                DB::table('gallery_valuation')->where('id', $id)->update($row);
            } else {
                $id = (int) DB::table('gallery_valuation')->insertGetId($row + ['created_by' => $userId, 'created_at' => now()]);
            }
            if ($current) {
                DB::table('gallery_valuation')->where('object_id', $row['object_id'])->where('id', '!=', $id)->update(['is_current' => 0]);
            }
            // Moving a valuation to another artwork, or un-ticking "current",
            // must not leave the artwork it came from with no current value.
            if ($before) {
                $this->ensureCurrent((int) $before['object_id']);
            }
            $this->ensureCurrent((int) $row['object_id']);

            $before
                ? AuditLog::captureEdit($id, 'gallery_valuation', $before, (array) $this->find($id))
                : AuditLog::captureCreate($id, 'gallery_valuation', $row);

            return $id;
        });
    }

    public function delete(int $id): ?int
    {
        $row = $this->find($id);
        if (! $row) {
            return null;
        }
        DB::transaction(function () use ($row, $id) {
            DB::table('gallery_valuation')->where('id', $id)->delete();
            $this->ensureCurrent((int) $row->object_id);
            AuditLog::captureDelete($id, 'gallery_valuation', (array) $row);
        });

        return (int) $row->object_id;
    }

    /** An artwork with valuations but none marked current gets its newest one marked. */
    private function ensureCurrent(int $objectId): void
    {
        $q = DB::table('gallery_valuation')->where('object_id', $objectId);
        if ((clone $q)->where('is_current', 1)->exists()) {
            return;
        }
        $newest = (clone $q)->orderByDesc('valuation_date')->orderByDesc('id')->value('id');
        if ($newest) {
            DB::table('gallery_valuation')->where('id', $newest)->update(['is_current' => 1]);
        }
    }
}
