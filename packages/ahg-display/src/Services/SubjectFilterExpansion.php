<?php

/**
 * heratio#1854 - the GLAM browse subject filters, widened by community
 * vocabulary mappings: filtering on a standard heading also finds records
 * indexed with a community term mapped to it as an equivalent, and the
 * reverse. Kept out of DisplayController, which is a complexity hotspot.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDisplay\Services;

use AhgCore\Support\I18nFallback;
use AhgTermTaxonomy\Services\CommunityVocabService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubjectFilterExpansion
{
    /** ?subject=<term id>: the term and its mapped equivalents. */
    public static function apply($query, int $termId, string $relTable, string $relIoCol, bool $useDenorm): void
    {
        $ids = class_exists(CommunityVocabService::class) ? CommunityVocabService::expandForSearch($termId, Auth::id()) : [$termId];
        if (count($ids) > 1) {
            // Community terms sit outside the subjects taxonomy, so the
            // subjects-only denormalised table cannot be used here.
            [$relTable, $relIoCol, $useDenorm] = ['object_term_relation', 'object_id', false];
        }
        $query->whereExists(function ($q) use ($ids, $relTable, $relIoCol, $useDenorm) {
            $q->select(DB::raw(1))->from($relTable)
                ->whereRaw("{$relTable}.{$relIoCol} = io.id")
                ->whereIn("{$relTable}.term_id", $ids);
            if ($useDenorm) {
                $q->where("{$relTable}.taxonomy_id", 35);
            }
        });
    }

    /** ?subjectSearch=<text>: subject names, plus community labels and mapped terms. */
    public static function applyText($query, string $text): void
    {
        $extra = class_exists(CommunityVocabService::class) ? CommunityVocabService::termIdsForText($text, Auth::id()) : [];
        $query->where(function ($w) use ($text, $extra) {
            $w->whereExists(function ($sub) use ($text) {
                $sub->select(DB::raw(1))
                    ->from('object_term_relation as otr')
                    ->join('term as t', 'otr.term_id', '=', 't.id')
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', app()->getLocale(), required: true))
                    ->whereRaw('otr.object_id = io.id')
                    ->where('t.taxonomy_id', 35)
                    ->where(I18nFallback::col('ti', 'name'), 'like', '%'.$text.'%');
            });
            if ($extra) {
                $w->orWhereExists(fn ($sub) => $sub->select(DB::raw(1))->from('object_term_relation as otr2')
                    ->whereRaw('otr2.object_id = io.id')->whereIn('otr2.term_id', $extra));
            }
        });
    }
}
