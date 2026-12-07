<?php

/**
 * DescriptionInput - the one set of input rules for creating and updating an
 * archival description (audit H-24). V1 and V2 used to validate the same
 * fields differently (V1 took no dates, dropped an unknown level silently;
 * V2 stored whatever level it was given). Both now validate with these rules
 * and the commands apply the same normalisation.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Domain\Description;

use AhgCore\Support\EventRow;
use Illuminate\Support\Facades\DB;

final class DescriptionInput
{
    /** information_object_i18n text fields a caller may set through the API. */
    public const TEXT_FIELDS = [
        'title', 'scope_and_content', 'extent_and_medium', 'archival_history',
        'acquisition', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
        'reproduction_conditions', 'physical_characteristics', 'finding_aids',
        'location_of_originals', 'location_of_copies', 'related_units_of_description',
        'rules', 'sources', 'revision_history',
    ];

    /** Laravel validation rules for a create (title required). */
    public static function createRules(): array
    {
        return ['title' => 'required|string|max:1024'] + self::commonRules();
    }

    /** Laravel validation rules for an update (every field optional). */
    public static function updateRules(): array
    {
        return ['title' => 'nullable|string|max:1024'] + self::commonRules();
    }

    private static function commonRules(): array
    {
        $rules = [
            'identifier' => 'nullable|string|max:255',
            'level_of_description_id' => 'nullable|integer',
            'repository_id' => 'nullable|integer',
        ];
        foreach (self::TEXT_FIELDS as $f) {
            if ($f !== 'title') {
                $rules[$f] = 'nullable|string';
            }
        }

        return $rules + [
            'publication_status' => 'nullable|in:draft,published',
            // #1496 ISAD(G) 3.1.3 Date(s): start/end are normalised and
            // sortable, date_display keeps what the archivist wrote. The type
            // resolves through the Event Types vocabulary.
            'dates' => 'sometimes|array',
            'dates.*.type' => 'required_with:dates|string|max:255',
            'dates.*.start_date' => 'nullable|date',
            'dates.*.end_date' => 'nullable|date',
            'dates.*.date_display' => 'nullable|string|max:1024',
        ];
    }

    /**
     * An unknown event type is refused rather than stored as NULL: a date that
     * silently loses its type looks complete and the caller never learns it
     * was dropped. Checked before any write (audit H-10).
     */
    public static function invalidEventType(array $dates): ?DescriptionRefused
    {
        foreach ($dates as $i => $d) {
            if (EventRow::resolveType((string) ($d['type'] ?? '')) === null) {
                return new DescriptionRefused(422, 'Unprocessable Entity',
                    "dates.{$i}.type '".($d['type'] ?? '')."' is not a known event type. Valid types: ".implode(', ', EventRow::types()).'.',
                    'invalid_event_type');
            }
        }

        return null;
    }

    /**
     * The validated input as InformationObjectService data: only the keys the
     * caller sent, an unknown level of description as null (not a foreign-key
     * error), and the publication status as its term id.
     */
    public static function toServiceData(array $input): array
    {
        $data = array_intersect_key($input, array_flip(array_merge(self::TEXT_FIELDS, ['identifier', 'level_of_description_id', 'repository_id', 'dates'])));
        if (! empty($data['level_of_description_id']) && ! DB::table('term')->where('id', (int) $data['level_of_description_id'])->exists()) {
            $data['level_of_description_id'] = null;
        }
        if (isset($input['publication_status'])) {
            $data['publication_status_id'] = $input['publication_status'] === 'published'
                ? \AhgCore\Constants\TermId::PUBLICATION_STATUS_PUBLISHED
                : \AhgCore\Constants\TermId::PUBLICATION_STATUS_DRAFT;
        }

        return $data;
    }
}
