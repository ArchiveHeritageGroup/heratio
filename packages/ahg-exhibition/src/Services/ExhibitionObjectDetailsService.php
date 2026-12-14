<?php

/**
 * ExhibitionObjectDetailsService - label, mount, light and climate, condition
 * reports and loan of one object placed in an exhibition.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * These exhibition_object columns had no screen. The Edit Object Placement
 * dialog writes them through here; only the fields that were posted are
 * returned, so a partial post (for example a status change) keeps the rest.
 */
class ExhibitionObjectDetailsService
{
    public const TEXT_FIELDS = ['label_text', 'label_credits', 'mount_description'];

    public const FLAG_FIELDS = ['mount_required', 'climate_controlled'];

    public const REPORT_FIELDS = ['pre_installation_condition_report_id', 'post_exhibition_condition_report_id'];

    public const RULES = [
        'label_text' => 'nullable|string|max:65535',
        'label_credits' => 'nullable|string|max:65535',
        'mount_description' => 'nullable|string|max:65535',
        'mount_required' => 'nullable|boolean',
        'climate_controlled' => 'nullable|boolean',
        'max_lux_level' => 'nullable|integer|min:0|max:100000',
        'pre_installation_condition_report_id' => 'nullable|integer',
        'post_exhibition_condition_report_id' => 'nullable|integer',
        'loan_id' => 'nullable|integer',
    ];

    /**
     * The posted detail fields as columns. A condition report must be one of
     * this object's; a loan must exist. Anything else is refused.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function fromRequest(Request $request, int $informationObjectId): array
    {
        $data = $request->validate(self::RULES);
        $out = [];
        foreach (self::TEXT_FIELDS as $f) {
            if ($request->exists($f)) {
                $out[$f] = $data[$f] ?? null;
            }
        }
        foreach (self::FLAG_FIELDS as $f) {
            if ($request->exists($f)) {
                $out[$f] = $request->boolean($f) ? 1 : 0;
            }
        }
        if ($request->exists('max_lux_level')) {
            $out['max_lux_level'] = $data['max_lux_level'] ?? null;
        }
        $choices = $this->choicesForObject($informationObjectId);
        $errors = [];
        foreach (self::REPORT_FIELDS as $f) {
            if ($request->exists($f)) {
                $out[$f] = $this->pick($data[$f] ?? null, $choices['reports'], $f, $errors);
            }
        }
        if ($request->exists('loan_id')) {
            $out['loan_id'] = $this->pick($data['loan_id'] ?? null, $this->loanLabels([(int) ($data['loan_id'] ?? 0)]), 'loan_id', $errors);
        }
        if ($errors !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return $out;
    }

    /** information_object_id => ['reports' => [id => label], 'loans' => [id => label]] for the dialog. */
    public function choices(Collection $placements): array
    {
        $out = [];
        foreach ($placements as $p) {
            $out[(int) $p->information_object_id] = $this->choicesForObject((int) $p->information_object_id, $p->loan_id ?? null);
        }

        return $out;
    }

    /** Loan and condition report labels for display, keyed by id. */
    public function loanLabels(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === [] || ! Schema::hasTable('ahg_loan')) {
            return [];
        }

        return DB::table('ahg_loan')->whereIn('id', $ids)->get(['id', 'loan_number', 'title'])
            ->mapWithKeys(fn ($l) => [(int) $l->id => trim(($l->loan_number ?? '').' '.($l->title ?? ''))])->all();
    }

    private function choicesForObject(int $ioId, $currentLoanId = null): array
    {
        $reports = Schema::hasTable('condition_report')
            ? DB::table('condition_report')->where('information_object_id', $ioId)->orderByDesc('assessment_date')
                ->get(['id', 'assessment_date', 'overall_rating', 'context'])
                ->mapWithKeys(fn ($r) => [(int) $r->id => trim(($r->assessment_date ?? '').' '.($r->context ?? '').' '.($r->overall_rating ?? ''))])->all()
            : [];
        // Loans that list this object, and the one already chosen.
        $loanIds = Schema::hasTable('ahg_loan_object')
            ? DB::table('ahg_loan_object')->where('information_object_id', $ioId)->pluck('loan_id')->all()
            : [];
        $loanIds[] = (int) $currentLoanId;

        return ['reports' => $reports, 'loans' => $this->loanLabels($loanIds)];
    }

    private function pick($value, array $allowed, string $field, array &$errors): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! array_key_exists((int) $value, $allowed)) {
            $errors[$field] = __('Choose one of the listed options.');
        }

        return (int) $value;
    }
}
