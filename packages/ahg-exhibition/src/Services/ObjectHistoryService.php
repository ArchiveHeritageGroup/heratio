<?php

/**
 * ObjectHistoryService - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An object's exhibition, loan and valuation history, for the panels on the
 * museum and gallery record pages.
 *
 * Read only. Exhibitions come from exhibition_object (including rows removed
 * from an exhibition, which are kept for this history), loans from
 * ahg_loan_object + ahg_loan, valuations from gallery_valuation. Each source is
 * optional: a missing table gives an empty list.
 */
class ObjectHistoryService
{
    /** Exhibition statuses a public visitor may see on a record page. */
    public const PUBLIC_EXHIBITION_STATUSES = ['open', 'closing', 'closed', 'archived'];

    public function __construct(private ExhibitionService $exhibitions) {}

    /**
     * Exhibitions the object was placed in, newest first. Staff see every
     * exhibition, including planned ones and placements that were removed;
     * everyone else sees only current placements in exhibitions that opened.
     */
    public function exhibitionsFor(int $objectId, bool $staff): Collection
    {
        if (! Schema::hasTable('exhibition_object') || ! Schema::hasTable('exhibition')) {
            return collect();
        }
        $withdrawn = ExhibitionPlacements::tracksWithdrawn();

        $q = DB::table('exhibition_object as eo')
            ->join('exhibition as e', 'e.id', '=', 'eo.exhibition_id')
            ->where('eo.information_object_id', $objectId)
            ->select(
                'eo.id as placement_id', 'eo.status as object_status', 'eo.installed_at', 'eo.removed_at',
                'e.id', 'e.title', 'e.status', 'e.opening_date', 'e.closing_date', 'e.actual_closing_date',
                'e.venue_name', 'e.venue_city', 'e.venue_country'
            )
            ->orderByRaw('e.opening_date IS NULL, e.opening_date DESC')
            ->orderByDesc('eo.id');
        if ($withdrawn) {
            $q->addSelect('eo.withdrawn_at');
        }
        if (! $staff) {
            $q->whereIn('e.status', self::PUBLIC_EXHIBITION_STATUSES);
            if ($withdrawn) {
                $q->whereNull('eo.withdrawn_at');
            }
        }

        $statuses = $this->exhibitions->getStatuses();
        $objectStatuses = $this->exhibitions->getObjectStatuses();

        return $q->get()->map(function ($r) use ($statuses, $objectStatuses) {
            $r->withdrawn_at ??= null;
            $r->status_label = $statuses[$r->status] ?? self::humanise($r->status);
            $r->object_status_label = $objectStatuses[$r->object_status] ?? self::humanise($r->object_status);
            $r->venue = implode(', ', array_filter([$r->venue_name, $r->venue_city, $r->venue_country]));

            return $r;
        });
    }

    /** Loans the object is or was part of (in and out), newest first. */
    public function loansFor(int $objectId): Collection
    {
        if (! Schema::hasTable('ahg_loan_object') || ! Schema::hasTable('ahg_loan')) {
            return collect();
        }

        return DB::table('ahg_loan_object as lo')
            ->join('ahg_loan as l', 'l.id', '=', 'lo.loan_id')
            ->where('lo.information_object_id', $objectId)
            ->select(
                'l.id', 'l.loan_number', 'l.loan_type', 'l.title', 'l.partner_institution',
                'l.start_date', 'l.end_date', 'l.return_date', 'l.status', 'lo.status as object_status'
            )
            ->orderByRaw('l.start_date IS NULL, l.start_date DESC')
            ->orderByDesc('l.id')
            ->get()
            ->map(function ($r) {
                $r->direction = $r->loan_type === 'in' ? __('Loan in') : __('Loan out');
                $r->status_label = self::humanise($r->status);
                $r->object_status_label = self::humanise($r->object_status);

                return $r;
            });
    }

    /**
     * Valuations of the object: ['current' => newest current valuation or
     * null, 'history' => up to $limit valuations, newest first].
     */
    public function valuationsFor(int $objectId, int $limit = 5): array
    {
        if (! Schema::hasTable('gallery_valuation')) {
            return ['current' => null, 'history' => collect()];
        }

        $history = DB::table('gallery_valuation')
            ->where('object_id', $objectId)
            ->orderByDesc('valuation_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'valuation_type', 'value_amount', 'currency', 'valuation_date', 'valid_until', 'appraiser_name', 'is_current']);

        $current = DB::table('gallery_valuation')
            ->where('object_id', $objectId)
            ->where('is_current', 1)
            ->orderByDesc('valuation_date')
            ->orderByDesc('id')
            ->first(['id', 'valuation_type', 'value_amount', 'currency', 'valuation_date', 'valid_until', 'appraiser_name']);

        return ['current' => $current, 'history' => $history];
    }

    /**
     * Insurance policies and indemnities of the object, newest first, from the
     * collections procedure (heratio#1822). Empty when that module is absent.
     */
    public function insuranceFor(int $objectId): Collection
    {
        if (! class_exists(\AhgSpectrum\Services\SpectrumInsuranceService::class) || ! Schema::hasTable('spectrum_object_insurance')) {
            return collect();
        }
        $kinds = \AhgSpectrum\Services\SpectrumInsuranceService::coverKinds();

        return \AhgSpectrum\Services\SpectrumInsuranceService::listForObject($objectId)->map(function ($r) use ($kinds) {
            $r->kind_label = $kinds[$r->cover_kind] ?? self::humanise($r->cover_kind);

            return $r;
        });
    }

    /** Conservation treatments of the object, newest first (heratio#1823). Empty when that module is absent. */
    public function treatmentsFor(int $objectId): Collection
    {
        if (! class_exists(\AhgSpectrum\Services\ConservationTreatmentService::class)) {
            return collect();
        }
        $T = \AhgSpectrum\Services\ConservationTreatmentService::class;
        $statuses = $T::statuses();
        $types = $T::types();

        return $T::listForObject($objectId)->map(function ($r) use ($statuses, $types) {
            $r->status_label = $statuses[$r->workflow_state] ?? self::humanise($r->workflow_state);
            $r->type_label = $r->treatment_type ? ($types[$r->treatment_type] ?? self::humanise($r->treatment_type)) : '';

            return $r;
        });
    }

    /**
     * Salvage priority, loss and damage reports and collections review outcomes
     * of the object (heratio#1824, #1825, #1827). Empty when that module is absent.
     *
     * @return array{salvage: ?object, reports: Collection, reviews: Collection}
     */
    public function careRecordsFor(int $objectId): array
    {
        $none = ['salvage' => null, 'reports' => collect(), 'reviews' => collect()];
        if (! class_exists(\AhgSpectrum\Services\EmergencyPlanService::class) || ! Schema::hasTable('spectrum_salvage_priority')) {
            return $none;
        }
        $salvage = \AhgSpectrum\Services\EmergencyPlanService::forObject($objectId);
        if ($salvage) {
            $salvage->label = \AhgSpectrum\Services\EmergencyPlanService::priorities()[$salvage->priority] ?? $salvage->priority;
        }
        $kinds = \AhgSpectrum\Services\LossDamageService::kinds();
        $statuses = \AhgSpectrum\Services\LossDamageService::statuses();
        $actions = \AhgSpectrum\Services\CollectionReviewService::actions();

        return [
            'salvage' => $salvage,
            'reports' => \AhgSpectrum\Services\LossDamageService::forObject($objectId)->map(function ($r) use ($kinds, $statuses) {
                $r->kind_label = $kinds[$r->incident_kind] ?? self::humanise($r->incident_kind);
                $r->status_label = $statuses[$r->status] ?? self::humanise($r->status);

                return $r;
            }),
            'reviews' => \AhgSpectrum\Services\CollectionReviewService::outcomesFor($objectId)->map(function ($o) use ($actions) {
                $o->action_label = $o->recommended_action ? ($actions[$o->recommended_action] ?? self::humanise($o->recommended_action)) : '';

                return $o;
            }),
        ];
    }

    /** Address of one of the object's procedure pages, or null. */
    public function procedureUrl(int $objectId, string $procedureType): ?string
    {
        if (! \Illuminate\Support\Facades\Route::has('ahgspectrum.workflow')) {
            return null;
        }
        $slug = DB::table('slug')->where('object_id', $objectId)->value('slug');

        return $slug ? route('ahgspectrum.workflow', ['slug' => $slug, 'procedure_type' => $procedureType]).'#procedure-action' : null;
    }

    /** Address of the object's insurance and indemnity procedure page, or null. */
    public function insuranceUrl(int $objectId): ?string
    {
        return $this->procedureUrl($objectId, 'insurance');
    }

    private static function humanise(?string $code): string
    {
        return $code === null || $code === '' ? '' : ucfirst(str_replace('_', ' ', $code));
    }
}
