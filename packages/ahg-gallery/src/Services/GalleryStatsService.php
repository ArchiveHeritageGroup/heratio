<?php

/**
 * GalleryStatsService - counts for the gallery dashboard and gallery reports.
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

use AhgCore\Services\SettingHelper;
use AhgCore\Support\I18nFallback;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gallery records are information objects marked as gallery items in
 * display_object_config, the same way /gallery/browse finds them. The old
 * dashboard counted gallery_artwork, a bridge table only the scanner writes,
 * so artworks made in the editor never showed. Loans are the main loan module
 * (ahg_loan, sector "gallery"); exhibitions are the shared exhibition table.
 */
class GalleryStatsService
{
    /** Loan statuses that count as "being arranged". */
    private const PENDING_LOAN_STATUSES = ['draft', 'submitted', 'under_review', 'approved', 'preparing'];

    /** Exhibition statuses that count as "in planning". */
    private const PLANNING_EXHIBITION_STATUSES = ['concept', 'planning', 'preparation', 'installation'];

    /** Base query: every gallery record (staff view, drafts included). */
    public static function galleryObjects(): Builder
    {
        return DB::table('information_object as io')
            ->join('object as obj', 'io.id', '=', 'obj.id')
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->join('display_object_config as doc', function ($j) {
                $j->on('io.id', '=', 'doc.object_id')->where('doc.object_type', '=', 'gallery');
            });
    }

    /** Valuations that belong to a gallery record. */
    public static function galleryValuations(): Builder
    {
        return DB::table('gallery_valuation as gv')
            ->whereIn('gv.object_id', self::galleryObjects()->select('io.id'));
    }

    /** Years after which a current valuation counts as out of date. */
    public static function revaluationYears(): int
    {
        return max(1, (int) SettingHelper::get('gallery_revaluation_years', '5'));
    }

    public static function activeLoanStatuses(): array
    {
        return class_exists(\AhgLoan\Services\LoanService::class)
            ? \AhgLoan\Services\LoanService::ACTIVE_STATUSES
            : ['dispatched', 'in_transit', 'received', 'on_loan', 'return_requested'];
    }

    /** $withValuations false (non-staff viewers) leaves every valuation figure out. */
    public function dashboard(string $culture = 'en', bool $withValuations = true): array
    {
        $totalItems = self::galleryObjects()->count();
        $itemsWithMedia = self::galleryObjects()->whereExists(function ($s) {
            $s->select(DB::raw(1))->from('digital_object as d')->whereColumn('d.object_id', 'io.id');
        })->count();

        $recentItems = self::galleryObjects()
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
            ->leftJoin('museum_metadata as mm', 'io.id', '=', 'mm.object_id')
            ->select([
                'io.id', 'io.identifier', 'slug.slug', 'obj.created_at', DB::raw(GalleryArtistIndex::ARTIST_NAME.' as creator_identity'),
                I18nFallback::col('i18n', 'title', 'title'),
                DB::raw('(SELECT MIN(d.id) FROM digital_object d WHERE d.object_id = io.id) as digital_object_id'),
            ])
            ->orderByDesc('obj.created_at')->orderByDesc('io.id')
            ->limit(10)->get();

        return [
            'totalItems' => $totalItems,
            'itemsWithMedia' => $itemsWithMedia,
            'totalArtists' => Schema::hasTable('gallery_artist') ? DB::table('gallery_artist')->count() : 0,
            'activeLoans' => $this->loanCounts()['active'],
            'recentItems' => $recentItems,
        ] + ($withValuations ? $this->valuationSummary($totalItems) : []);
    }

    /**
     * Value of the current valuations per currency (adding rand and dollars
     * into one figure would be meaningless), the latest valuation date, and
     * how many artworks were never valued or were last valued too long ago.
     */
    public function valuationSummary(?int $totalItems = null): array
    {
        $out = ['valueByCurrency' => [], 'lastValuationDate' => null, 'neverValued' => 0, 'staleValuations' => 0,
            'revaluationYears' => self::revaluationYears()];
        if (! Schema::hasTable('gallery_valuation')) {
            return $out;
        }
        $totalItems ??= self::galleryObjects()->count();

        $out['valueByCurrency'] = self::galleryValuations()->where('gv.is_current', 1)
            ->selectRaw("COALESCE(NULLIF(gv.currency, ''), '') as currency, SUM(gv.value_amount) as total")
            ->groupBy('currency')->orderBy('currency')->pluck('total', 'currency')
            ->map(fn ($v) => (float) $v)->all();
        $out['lastValuationDate'] = self::galleryValuations()->max('gv.valuation_date');
        $valued = (int) self::galleryValuations()->distinct()->count('gv.object_id');
        $out['neverValued'] = max(0, $totalItems - $valued);
        $out['staleValuations'] = self::galleryValuations()->where('gv.is_current', 1)
            ->where('gv.valuation_date', '<', now()->subYears($out['revaluationYears'])->toDateString())
            ->count();

        return $out;
    }

    public function loanCounts(): array
    {
        $c = ['total' => 0, 'active' => 0, 'incoming' => 0, 'outgoing' => 0, 'pending' => 0];
        if (! Schema::hasTable('ahg_loan')) {
            return $c;
        }
        $q = fn () => DB::table('ahg_loan')->where('sector', 'gallery');
        $c['total'] = $q()->count();
        $c['active'] = $q()->whereIn('status', self::activeLoanStatuses())->count();
        $c['incoming'] = $q()->where('loan_type', 'in')->count();
        $c['outgoing'] = $q()->where('loan_type', 'out')->count();
        $c['pending'] = $q()->whereIn('status', self::PENDING_LOAN_STATUSES)->count();

        return $c;
    }

    /** Stats for the gallery reports dashboard. */
    public function reports(bool $withValuations = true): array
    {
        $stats = [
            'exhibitions' => ['total' => 0, 'open' => 0, 'planning' => 0, 'upcoming' => 0],
            'artists' => ['total' => 0, 'represented' => 0, 'active' => 0],
            'loans' => $this->loanCounts(),
            'valuations' => ['total' => 0, 'current' => 0, 'valueByCurrency' => [], 'expiringSoon' => 0, 'lastValuationDate' => null],
        ];
        if (Schema::hasTable('exhibition')) {
            $stats['exhibitions']['total'] = DB::table('exhibition')->count();
            $stats['exhibitions']['open'] = DB::table('exhibition')->where('status', 'open')->count();
            $stats['exhibitions']['planning'] = DB::table('exhibition')->whereIn('status', self::PLANNING_EXHIBITION_STATUSES)->count();
            $stats['exhibitions']['upcoming'] = DB::table('exhibition')->where('opening_date', '>', now()->toDateString())
                ->whereNotIn('status', ['closed', 'archived', 'canceled'])->count();
        }
        if (Schema::hasTable('gallery_artist')) {
            $stats['artists']['total'] = DB::table('gallery_artist')->count();
            $stats['artists']['represented'] = DB::table('gallery_artist')->where('represented', 1)->count();
            $stats['artists']['active'] = DB::table('gallery_artist')->where('is_active', 1)->count();
        }
        if (! $withValuations) {
            unset($stats['valuations']);
        } elseif (Schema::hasTable('gallery_valuation')) {
            $summary = $this->valuationSummary();
            $stats['valuations']['total'] = self::galleryValuations()->count();
            $stats['valuations']['current'] = self::galleryValuations()->where('gv.is_current', 1)->count();
            $stats['valuations']['valueByCurrency'] = $summary['valueByCurrency'];
            $stats['valuations']['lastValuationDate'] = $summary['lastValuationDate'];
            $stats['valuations']['expiringSoon'] = self::galleryValuations()->where('gv.is_current', 1)
                ->whereBetween('gv.valid_until', [now()->toDateString(), now()->addDays(90)->toDateString()])->count();
        }

        return $stats;
    }

    /** Exhibitions report rows, from the shared exhibition table. */
    public function exhibitions(?string $status = null): array
    {
        if (! Schema::hasTable('exhibition')) {
            return [];
        }

        return DB::table('exhibition as e')
            ->leftJoin('exhibition_venue as v', 'e.venue_id', '=', 'v.id')
            ->when($status, fn ($q) => $q->where('e.status', $status))
            ->select('e.id', 'e.title', 'e.subtitle', 'e.slug', 'e.exhibition_type', 'e.status', 'e.opening_date', 'e.closing_date', 'e.actual_visitors',
                DB::raw('COALESCE(v.name, e.venue_name) as venue_name'),
                DB::raw('(SELECT COUNT(*) FROM exhibition_object eo WHERE eo.exhibition_id = e.id) as object_count'))
            ->orderByDesc('e.opening_date')->orderByDesc('e.id')
            ->get()->all();
    }

    /** Loans report rows: gallery loans in the main loan module. */
    public function loans(): array
    {
        if (! Schema::hasTable('ahg_loan')) {
            return [];
        }

        return DB::table('ahg_loan as l')->where('l.sector', 'gallery')
            ->select('l.id', 'l.loan_number', 'l.loan_type', 'l.title', 'l.partner_institution', 'l.status', 'l.start_date', 'l.end_date',
                'l.return_date', 'l.insurance_value', 'l.insurance_currency',
                DB::raw('(SELECT COUNT(*) FROM ahg_loan_object o WHERE o.loan_id = l.id) as object_count'))
            ->orderByDesc('l.created_at')->orderByDesc('l.id')
            ->get()->all();
    }
}
