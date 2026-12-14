<?php

/**
 * MuseumQualityService - cataloguing completeness of museum records (the
 * museum Data Quality Dashboard) and the drill-down list of the records that
 * miss one field.
 *
 * A field counts as present if it is filled on museum_metadata OR on any
 * museum_metadata_i18n row. The translatable fields live in both, so counting
 * only the parent would under-report a record catalogued in another language.
 * museum_metadata_i18n is created by a migration and is not in
 * database/core/*.sql (#1471), so it is used only when it exists.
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

namespace AhgMuseum\Services;

use AhgCore\Support\CcoFields;
use AhgCore\Support\I18nFallback;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MuseumQualityService
{
    /** Core CCO fields the completeness score is measured against: column => label. */
    public const FIELDS = [
        'work_type' => 'Work type',
        'classification' => 'Classification',
        'materials' => 'Materials',
        'techniques' => 'Techniques',
        'measurements' => 'Measurements',
        'creator_identity' => 'Creator',
        'creation_place' => 'Creation place',
        'cultural_context' => 'Cultural context',
        'current_location' => 'Current location',
    ];

    /** View data for the dashboard. */
    public static function summary(): array
    {
        $total = (int) DB::table('museum_metadata')->count();
        $missing = [];
        $fields = [];
        $populated = 0;
        foreach (self::FIELDS as $column => $label) {
            $present = (int) self::present(DB::table('museum_metadata as mm'), $column)->distinct()->count('mm.id');
            $missing[$label] = max(0, $total - $present);
            $fields[$column] = ['label' => $label, 'missing' => $missing[$label]];
            $populated += $present;
        }
        $cells = $total * count(self::FIELDS);
        $score = $cells > 0 ? (int) round($populated / $cells * 100) : 0;
        arsort($missing);
        uasort($fields, fn ($a, $b) => $b['missing'] <=> $a['missing']);

        return [
            'overallScore' => $score,
            'analyzedRecords' => $total,
            'overallGrade' => self::grade($total, $score),
            'missingFieldCounts' => $missing,
            'missingFields' => $fields,
        ];
    }

    /** Museum records with $column empty in every culture, by title (first 500). */
    public static function missing(string $column, string $culture): Collection
    {
        $present = self::present(DB::table('museum_metadata as mm'), $column)->select('mm.object_id');

        return DB::table('museum_metadata as m')
            ->join('information_object as io', 'io.id', '=', 'm.object_id')
            ->join('slug', 'slug.object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('actor_i18n as repo', function ($j) use ($culture) {
                $j->on('repo.id', '=', 'io.repository_id')->where('repo.culture', '=', $culture);
            })
            ->whereNotIn('m.object_id', $present)
            ->select('io.id', 'io.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title'), 'repo.authorized_form_of_name as repository_name')
            ->orderBy('title')
            ->limit(500)
            ->get();
    }

    /** Restrict $query (museum_metadata as mm) to rows where $column is filled. */
    private static function present(Builder $query, string $column): Builder
    {
        $filled = fn ($q, $alias) => $q->whereNotNull($alias.'.'.$column)->where($alias.'.'.$column, '<>', '');
        $base = fn ($q) => $q->whereRaw(CcoFields::effective($column, 'mm')." <> ''");
        if (! Schema::hasTable('museum_metadata_i18n')) {
            return $base($query);
        }

        return $query->leftJoin('museum_metadata_i18n as mmi', 'mmi.id', '=', 'mm.id')
            ->where(fn ($q) => $q->where(fn ($p) => $base($p))->orWhere(fn ($p) => $filled($p, 'mmi')));
    }

    private static function grade(int $total, int $score): array
    {
        return match (true) {
            $total === 0 => ['grade' => 'N/A', 'label' => 'No museum records to assess'],
            $score >= 90 => ['grade' => 'A', 'label' => 'Excellent'],
            $score >= 75 => ['grade' => 'B', 'label' => 'Good'],
            $score >= 60 => ['grade' => 'C', 'label' => 'Adequate'],
            $score >= 40 => ['grade' => 'D', 'label' => 'Needs attention'],
            default => ['grade' => 'E', 'label' => 'Substantially incomplete'],
        };
    }
}
