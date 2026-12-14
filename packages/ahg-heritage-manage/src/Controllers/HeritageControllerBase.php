<?php

/**
 * HeritageControllerBase - shared state and helpers for the HeritageController split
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

namespace AhgHeritageManage\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Services\HierarchyQueryService;
use AhgCore\Support\I18nFallback;
use Illuminate\Routing\Controller;

/**
 * Shared base for the controllers split out of HeritageController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class HeritageControllerBase extends Controller
{
    /**
     * Get curated collections from the heritage_featured_collection table.
     * Only shows explicitly selected collections.
     */
    protected function getCuratedCollections(string $culture, int $limit = 12): array
    {
        $result = [];

        try {
            if (!Schema::hasTable('heritage_featured_collection')) {
                return [];
            }

            $featured = DB::table('heritage_featured_collection')
                ->where('is_enabled', 1)
                ->orderBy('display_order')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($featured as $item) {
                if ($item->source_type === 'iiif') {
                    // Get IIIF collection details
                    if (!Schema::hasTable('iiif_collection')) {
                        continue;
                    }

                    $collection = DB::table('iiif_collection as c')
                        ->leftJoin('iiif_collection_i18n as ci', function ($join) use ($culture) {
                            $join->on('c.id', '=', 'ci.collection_id')
                                ->where('ci.culture', '=', $culture);
                        })
                        ->where('c.id', $item->source_id)
                        ->select([
                            'c.id', 'c.name', 'c.slug', 'c.description', 'c.thumbnail_url',
                            DB::raw('COALESCE(ci.name, c.name) as display_name'),
                            DB::raw('COALESCE(ci.description, c.description) as display_description'),
                        ])
                        ->first();

                    if (!$collection) {
                        continue;
                    }

                    $itemCount = DB::table('iiif_collection_item')
                        ->where('collection_id', $collection->id)
                        ->count();

                    $thumbnail = $item->thumbnail_path ?? null;
                    if (!$thumbnail) {
                        $thumbnail = $collection->thumbnail_url ?? null;
                    }
                    if (!$thumbnail) {
                        $firstItem = DB::table('iiif_collection_item as ci')
                            ->leftJoin('digital_object as do', function ($join) {
                                $join->on('ci.object_id', '=', 'do.object_id')
                                    ->where('do.usage_id', '=', 140);
                            })
                            ->leftJoin('digital_object as do_thumb', function ($join) {
                                $join->on('do_thumb.parent_id', '=', 'do.id')
                                    ->where('do_thumb.usage_id', '=', 142);
                            })
                            ->where('ci.collection_id', $collection->id)
                            ->whereNotNull('ci.object_id')
                            ->select(['do.path', 'do.name', 'do_thumb.path as thumb_path', 'do_thumb.name as thumb_name'])
                            ->orderBy('ci.sort_order')
                            ->first();

                        if ($firstItem) {
                            if (!empty($firstItem->thumb_path) && !empty($firstItem->thumb_name)) {
                                $thumbnail = rtrim($firstItem->thumb_path, '/') . '/' . $firstItem->thumb_name;
                            } elseif (!empty($firstItem->path) && !empty($firstItem->name)) {
                                $candidate = rtrim($firstItem->path, '/') . '/' . pathinfo($firstItem->name, PATHINFO_FILENAME) . '_142.jpg';
                                $rootDir = config('heratio.uploads_path');
                                if (file_exists($rootDir . $candidate)) {
                                    $thumbnail = $candidate;
                                }
                            }
                        }
                    }

                    $result[] = [
                        'type' => 'iiif',
                        'id' => $collection->id,
                        'name' => $item->title ?? $collection->display_name ?? $collection->name,
                        'slug' => $collection->slug,
                        'description' => $item->description ?? $collection->display_description ?? $collection->description,
                        'thumbnail' => $thumbnail,
                        'item_count' => $itemCount,
                        'sort_order' => $item->display_order,
                    ];
                } else {
                    // Get archival collection (information_object) details
                    $collection = DB::table('information_object as io')
                        ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                        ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                        ->leftJoin('digital_object as do', function ($join) {
                            $join->on('io.id', '=', 'do.object_id')
                                ->where('do.usage_id', '=', 140);
                        })
                        ->leftJoin('digital_object as do_thumb', function ($join) {
                            $join->on('do_thumb.parent_id', '=', 'do.id')
                                ->where('do_thumb.usage_id', '=', 142);
                        })
                        ->where('io.id', $item->source_id)
                        ->tap(fn ($q) => \AhgHeritageManage\Services\HeritageDiscoveryPageService::publicRecords($q, 'io.id'))
                        ->select([
                            'io.id', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'scope_and_content', 'description'),
                            's.slug', 'do.path as thumb_path', 'do.name as thumb_name',
                            'do_thumb.path as thumb_child_path', 'do_thumb.name as thumb_child_name',
                            'io.lft', 'io.rgt',
                        ])
                        ->first();

                    if (!$collection) {
                        continue;
                    }

                    // Closure-backed. The nested-set arithmetic this replaces,
                    // (rgt - lft - 1) / 2, silently yields 0 for a record with
                    // null bounds - a populated collection reported as empty.
                    $descendantIds = app(HierarchyQueryService::class)
                        ->descendantIds('information_object', (int) $collection->id);
                    $itemCount = count($descendantIds);

                    $thumbnail = $item->thumbnail_path ?? null;
                    if (!$thumbnail && !empty($collection->thumb_child_path) && !empty($collection->thumb_child_name)) {
                        $thumbnail = rtrim($collection->thumb_child_path, '/') . '/' . $collection->thumb_child_name;
                    }
                    if (!$thumbnail && !empty($collection->thumb_path) && !empty($collection->thumb_name)) {
                        $candidate = rtrim($collection->thumb_path, '/') . '/' . pathinfo($collection->thumb_name, PATHINFO_FILENAME) . '_142.jpg';
                        $rootDir = config('heratio.uploads_path');
                        if (file_exists($rootDir . $candidate)) {
                            $thumbnail = $candidate;
                        }
                    }
                    if (!$thumbnail) {
                        $firstChild = $descendantIds === [] ? null : DB::table('information_object as io')
                            ->join('digital_object as do', function ($join) {
                                $join->on('io.id', '=', 'do.object_id')
                                    ->where('do.usage_id', '=', 140);
                            })
                            ->leftJoin('digital_object as do_thumb', function ($join) {
                                $join->on('do_thumb.parent_id', '=', 'do.id')
                                    ->where('do_thumb.usage_id', '=', 142);
                            })
                            ->whereIn('io.id', $descendantIds)
                            ->select(['do.path', 'do.name', 'do_thumb.path as tp', 'do_thumb.name as tn'])
                            ->orderBy('io.lft')
                            ->first();

                        if ($firstChild) {
                            if (!empty($firstChild->tp) && !empty($firstChild->tn)) {
                                $thumbnail = rtrim($firstChild->tp, '/') . '/' . $firstChild->tn;
                            } elseif (!empty($firstChild->path) && !empty($firstChild->name)) {
                                $candidate = rtrim($firstChild->path, '/') . '/' . pathinfo($firstChild->name, PATHINFO_FILENAME) . '_142.jpg';
                                $rootDir = config('heratio.uploads_path');
                                if (file_exists($rootDir . $candidate)) {
                                    $thumbnail = $candidate;
                                }
                            }
                        }
                    }

                    $result[] = [
                        'type' => 'archival',
                        'id' => $collection->id,
                        'name' => $item->title ?? $collection->title,
                        'slug' => $collection->slug,
                        'description' => $item->description ?? $collection->description,
                        'thumbnail' => $thumbnail,
                        'item_count' => $itemCount,
                        'sort_order' => $item->display_order,
                    ];
                }
            }
        } catch (\Exception $e) {
            // Tables may not exist yet
        }

        return $result;
    }

    /** Enabled interface languages (Settings > Languages), as on the language menu. */
    /** Log the real error and give the client a generic message (no internals). */
    protected function failJson(\Throwable $e, string $where)
    {
        \Illuminate\Support\Facades\Log::error('heritage request failed', ['where' => $where, 'error' => $e->getMessage()]);

        return response()->json(['success' => false, 'error' => __('The request could not be completed.')]);
    }
}
