<?php

/**
 * ConditionReportService - condition reports, damages and object checks for Heratio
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



namespace AhgCondition\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service for condition report and object condition check operations
 * (moved here from ahg-information-object-manage, which had its own copy).
 * Migrated from /usr/share/nginx/archive/atom-ahg-plugins/ahgConditionPlugin/
 *
 * Tables: condition_report, condition_damage, spectrum_condition_check
 */
class ConditionReportService
{
    /**
     * Get all condition reports for an information object.
     */
    public function getReportsForObject(int $objectId): \Illuminate\Support\Collection
    {
        return DB::table('condition_report')
            ->where('information_object_id', $objectId)
            ->orderBy('assessment_date', 'desc')
            ->get();
    }

    /**
     * Get the most recent condition report for an object.
     */
    public function getLatestReport(int $objectId): ?object
    {
        return DB::table('condition_report')
            ->where('information_object_id', $objectId)
            ->orderBy('assessment_date', 'desc')
            ->first();
    }

    /**
     * Get a single condition report with its damages.
     */
    public function getReport(int $reportId): ?object
    {
        $report = DB::table('condition_report')
            ->where('id', $reportId)
            ->first();

        if ($report) {
            $report->damages = $this->getDamages($reportId);
        }

        return $report;
    }

    /**
     * Get damage records for a condition report.
     */
    public function getDamages(int $reportId): \Illuminate\Support\Collection
    {
        return DB::table('condition_damage')
            ->where('condition_report_id', $reportId)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Get SPECTRUM condition checks for an object.
     */
    public function getSpectrumChecks(int $objectId): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_check')
            ->where('object_id', $objectId)
            ->orderBy('check_date', 'desc')
            ->get();
    }

    /**
     * Create a new condition report.
     *
     * @return int The new report ID
     */
    /**
     * Snapshot for the security_audit_log before/after diff.
     */
    private function reportSnapshot(int $id): array
    {
        return (array) (DB::table('condition_report')->where('id', $id)
            ->select('information_object_id', 'assessor_user_id', 'assessment_date', 'context',
                'overall_rating', 'summary', 'recommendations', 'priority', 'next_check_date',
                'environmental_notes', 'handling_notes', 'display_notes', 'storage_notes')
            ->first() ?? []);
    }

    public function createReport(array $data): int
    {
        $newId = DB::table('condition_report')->insertGetId([
            'information_object_id' => $data['information_object_id'],
            'assessor_user_id'      => $data['assessor_user_id'] ?? null,
            'assessment_date'       => $data['assessment_date'],
            'context'               => $data['context'] ?? 'routine',
            'overall_rating'        => $data['overall_rating'] ?? 'good',
            'summary'               => $data['summary'] ?? null,
            'recommendations'       => $data['recommendations'] ?? null,
            'priority'              => $data['priority'] ?? 'normal',
            'next_check_date'       => $data['next_check_date'] ?? null,
            'environmental_notes'   => $data['environmental_notes'] ?? null,
            'handling_notes'        => $data['handling_notes'] ?? null,
            'display_notes'         => $data['display_notes'] ?? null,
            'storage_notes'         => $data['storage_notes'] ?? null,
            'created_at'            => now(),
            'updated_at'            => now(),
        ]);
        \AhgCore\Support\AuditLog::captureCreate((int) $newId, 'condition_report', $this->reportSnapshot((int) $newId));
        return (int) $newId;
    }

    /**
     * Update an existing condition report.
     */
    public function updateReport(int $id, array $data): bool
    {
        $before = $this->reportSnapshot($id);

        $update = [];
        $fields = [
            'assessor_user_id', 'assessment_date', 'context', 'overall_rating',
            'summary', 'recommendations', 'priority', 'next_check_date',
            'environmental_notes', 'handling_notes', 'display_notes', 'storage_notes',
        ];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        $update['updated_at'] = now();

        $result = DB::table('condition_report')
            ->where('id', $id)
            ->update($update) >= 0;

        \AhgCore\Support\AuditLog::captureEdit($id, 'condition_report', $before, $this->reportSnapshot($id));
        return $result;
    }

    /**
     * Delete a condition report with its damages and photos (files included).
     * AI assessments made from it are kept and lose only the link.
     */
    public function deleteReport(int $id, ?int $userId = null): bool
    {
        \AhgCore\Support\AuditLog::captureDelete($id, 'condition_report', $this->reportSnapshot($id));

        $photos = new ConditionService();
        foreach (DB::table('spectrum_condition_photo')->where('source_type', 'report')->where('source_id', $id)->pluck('id') as $photoId) {
            $photos->deletePhoto((int) $photoId, (int) $userId);
        }
        DB::table('condition_image')->where('condition_report_id', $id)->delete();
        if (Schema::hasTable('ahg_ai_condition_assessment')) {
            DB::table('ahg_ai_condition_assessment')->where('condition_report_id', $id)->update(['condition_report_id' => null]);
        }
        DB::table('condition_damage')
            ->where('condition_report_id', $id)
            ->delete();

        return DB::table('condition_report')
            ->where('id', $id)
            ->delete() > 0;
    }

    /**
     * Add a damage record to a condition report.
     *
     * @return int The new damage ID
     */
    public function addDamage(int $reportId, array $data): int
    {
        return DB::table('condition_damage')->insertGetId([
            'condition_report_id' => $reportId,
            'damage_type'         => $data['damage_type'],
            'location'            => $data['location'] ?? 'overall',
            'severity'            => $data['severity'] ?? 'minor',
            'description'         => $data['description'] ?? null,
            'dimensions'          => $data['dimensions'] ?? null,
            'is_active'           => $data['is_active'] ?? 1,
            'treatment_required'  => $data['treatment_required'] ?? 0,
            'treatment_notes'     => $data['treatment_notes'] ?? null,
            'created_at'          => now(),
        ]);
    }

    /**
     * Ratings used before the list moved to the Dropdown Manager. Only a
     * fallback (no ahg_dropdown rows yet) and a label source for reports that
     * already hold one of these codes, such as 'unacceptable'.
     */
    public const LEGACY_RATINGS = [
        'excellent' => 'Excellent',
        'good'      => 'Good',
        'fair'      => 'Fair',
        'poor'      => 'Poor',
        'unacceptable' => 'Unacceptable',
    ];

    /**
     * Overall rating options, code => label, from the Dropdown Manager
     * (taxonomy condition_rating) - the same list the condition checks and the
     * risk dashboard use.
     */
    public function getRatingOptions(): array
    {
        return DropdownOptions::resolve('condition_rating', self::LEGACY_RATINGS);
    }

    /**
     * The label to show for a stored value. Values stored before the lists
     * moved to the Dropdown Manager stay readable: an old code keeps its old
     * label, a label stored as the value (the form once did that) is shown as
     * it is, and anything else is shown tidied up rather than hidden.
     */
    public static function labelFor(array $options, ?string $value): string
    {
        $value = (string) $value;

        if ('' === $value) {
            return '-';
        }

        if (isset($options[$value])) {
            return $options[$value];
        }

        foreach ($options as $code => $label) {
            if (strcasecmp((string) $code, $value) === 0 || strcasecmp($label, $value) === 0) {
                return $label;
            }
        }

        return ucfirst(str_replace('_', ' ', $value));
    }

    /** Rating label for display, including retired codes. */
    public function ratingLabel(?string $value): string
    {
        return self::labelFor($this->getRatingOptions() + self::LEGACY_RATINGS, $value);
    }

    public function contextLabel(?string $value): string
    {
        return self::labelFor($this->getContextOptions() + self::LEGACY_CONTEXTS + ['ai_assessment' => __('AI assessment')], $value);
    }

    public function priorityLabel(?string $value): string
    {
        return self::labelFor($this->getPriorityOptions() + self::LEGACY_PRIORITIES, $value);
    }

    public function severityLabel(?string $value): string
    {
        return self::labelFor($this->getSeverityOptions() + self::LEGACY_SEVERITIES, $value);
    }

    /** Damage type label for display, including retired codes. */
    public function damageTypeLabel(?string $value): string
    {
        return self::labelFor($this->getDamageTypeOptions() + self::LEGACY_DAMAGE_TYPES, $value);
    }

    /** Why a condition assessment was made: the fallback, and labels for values stored before the Dropdown Manager list (condition_report_context). */
    public const LEGACY_CONTEXTS = [
        'routine'       => 'Routine',
        'acquisition'   => 'Acquisition',
        'loan_in'       => 'Loan In',
        'loan_out'      => 'Loan Out',
        'exhibition'    => 'Exhibition',
        'conservation'  => 'Conservation',
        'storage'       => 'Storage',
        'transit'       => 'Transit',
        'damage_report' => 'Damage Report',
        'insurance'     => 'Insurance',
        'audit'         => 'Audit',
        'other'         => 'Other',
    ];

    public function getContextOptions(): array
    {
        return DropdownOptions::resolve('condition_report_context', self::LEGACY_CONTEXTS);
    }

    /** Treatment priority: the fallback, and labels for values stored before the Dropdown Manager list (priority). */
    public const LEGACY_PRIORITIES = [
        'low'      => 'Low',
        'normal'   => 'Normal',
        'high'     => 'High',
        'urgent'   => 'Urgent',
        'critical' => 'Critical',
    ];

    public function getPriorityOptions(): array
    {
        return DropdownOptions::resolve('priority', self::LEGACY_PRIORITIES);
    }

    /**
     * Damage types used before the list moved to the Dropdown Manager: the
     * fallback, and labels for reports that already hold these codes.
     */
    public const LEGACY_DAMAGE_TYPES = [
        'tear'          => 'Tear',
        'crack'         => 'Crack',
        'scratch'       => 'Scratch',
        'stain'         => 'Stain',
        'foxing'        => 'Foxing',
        'mould'         => 'Mould',
        'insect_damage' => 'Insect Damage',
        'water_damage'  => 'Water Damage',
        'fire_damage'   => 'Fire Damage',
        'fading'        => 'Fading',
        'discolouration' => 'Discolouration',
        'deformation'   => 'Deformation',
        'loss'          => 'Loss',
        'abrasion'      => 'Abrasion',
        'corrosion'     => 'Corrosion',
        'other'         => 'Other',
    ];

    /**
     * Damage type options, code => label, from the Dropdown Manager
     * (taxonomy damage_type).
     */
    public function getDamageTypeOptions(): array
    {
        return DropdownOptions::resolve('damage_type', self::LEGACY_DAMAGE_TYPES);
    }

    /** Damage severity: the fallback, and labels for values stored before the Dropdown Manager list (damage_severity). */
    public const LEGACY_SEVERITIES = [
        'negligible' => 'Negligible',
        'minor'      => 'Minor',
        'moderate'   => 'Moderate',
        'severe'     => 'Severe',
        'critical'   => 'Critical',
    ];

    public function getSeverityOptions(): array
    {
        return DropdownOptions::resolve('damage_severity', self::LEGACY_SEVERITIES);
    }
}
