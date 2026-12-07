<?php

/**
 * CcoShowFields - the CCO fields the museum and gallery forms save, for the
 * record page.
 *
 * The forms write these museum_metadata / i18n columns (CcoFields::ADDED and
 * the CCO form-name columns), but the record pages were written for older
 * columns and never showed them: a cataloguer typed Creator (display),
 * Dimensions (display), Medium (display), Support and the rest, saved, and
 * did not see them on the artwork or object page. rows() gives them per page
 * section, labelled, with Dropdown Manager codes shown as their labels.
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

use AhgCore\Support\DropdownOptions;

final class CcoShowFields
{
    /** Page section => record column => English label. */
    private const GROUPS = [
        'object' => [
            'work_type_qualifier' => 'Work type qualifier', 'components_count' => 'Components/parts',
            'title_language' => 'Title language', 'alternate_title' => 'Alternate titles',
        ],
        'creator' => ['creator_display' => 'Creator (display)', 'attribution_qualifier' => 'Attribution qualifier'],
        'creation' => ['cultural_context' => 'Culture', 'school_group' => 'School/group'],
        'measurements' => [
            'dimensions_display' => 'Dimensions (display)', 'height_value' => 'Height', 'width_value' => 'Width',
            'depth_value' => 'Depth', 'weight_value' => 'Weight', 'dimension_notes' => 'Dimension notes',
        ],
        'materials' => ['materials_display' => 'Medium (display)', 'physical_appearance' => 'Support'],
        'subject' => [
            'subject_display' => 'Subject (display)', 'subjects_depicted' => 'Subjects depicted',
            'iconography' => 'Iconography', 'named_subjects' => 'Named subjects',
            'physical_characteristics' => 'Physical description',
        ],
        'inscriptions' => ['inscriptions' => 'Inscriptions'],
        'edition' => [
            'edition_number' => 'Edition number', 'edition_size' => 'Edition size',
            'state_identification' => 'State', 'impression_quality' => 'Impression quality',
        ],
        'condition' => ['condition_summary' => 'Condition summary', 'condition_notes' => 'Condition notes'],
        'location' => ['location_within_repository' => 'Location within repository'],
        'related' => ['related_work_label' => 'Related works', 'related_work_relationship' => 'Relationship'],
        'rights' => ['rights_remarks' => 'Rights statement', 'reproduction_conditions' => 'Reproduction conditions'],
    ];

    /** Coded columns => Dropdown Manager list, per sector (as the edit forms use). */
    private const TAXONOMIES = [
        'gallery' => [
            'work_type_qualifier' => 'gallery_work_type_qualifier', 'attribution_qualifier' => 'cco_attribution_qualifier',
            'impression_quality' => 'gallery_impression_quality', 'related_work_relationship' => 'gallery_relationship_type',
        ],
        'museum' => [
            'work_type_qualifier' => 'museum_work_type_qualifier', 'attribution_qualifier' => 'cco_attribution_qualifier',
            'impression_quality' => 'museum_impression_quality', 'related_work_relationship' => 'museum_relationship_type',
            'condition_summary' => 'museum_condition_summary',
        ],
    ];

    /**
     * Filled fields of one section: translated label => display value.
     * $only limits the columns (a page that already shows some of them).
     *
     * @param  array<int, string>|null  $only
     * @return array<string, string>
     */
    public static function rows(?object $record, string $group, string $sector = 'gallery', ?array $only = null): array
    {
        $rows = [];
        foreach (self::GROUPS[$group] ?? [] as $column => $label) {
            $value = trim((string) ($record->{$column} ?? ''));
            if ($value === '' || ($only !== null && ! in_array($column, $only, true))) {
                continue;
            }
            if ($taxonomy = self::TAXONOMIES[$sector][$column] ?? null) {
                $value = (string) (DropdownOptions::resolve($taxonomy, [])[$value] ?? $value);
            }
            $rows[__($label)] = $value;
        }

        return $rows;
    }
}
