<?php

/**
 * RightsFormMapper - map rights and embargo form fields onto real columns.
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

namespace AhgExtendedRights\Services;

/**
 * Pure mapping, no database. Two rules hold for every form that writes rights:
 *
 *  - Only real columns are written. The old mapping wrote copyright_expiry_date,
 *    license_type, license_url, end_date_open and rights_holder_name, none of
 *    which rights_record has, so every save of the rights form failed.
 *  - On an update only the fields the caller actually sent are written. A form
 *    that does not show a field must not blank it, and the basis is only
 *    changed when a basis is sent.
 *
 * Several forms post the same column under different names (the record page's
 * short form says rights_date, the full form says start_date), so each column
 * accepts a list of field names; the first one present wins.
 */
final class RightsFormMapper
{
    /** rights_record column => accepted form field names, in priority order. */
    private const RECORD = [
        'basis' => ['basis'],
        'rights_statement_id' => ['rights_statement_id'],
        'cc_license_id' => ['cc_license_id', 'creative_commons_license_id'],
        'copyright_status' => ['copyright_status'],
        'copyright_holder' => ['copyright_holder', 'rights_holder'],
        'copyright_holder_actor_id' => ['copyright_holder_actor_id', 'rights_holder_id'],
        'rights_holder_uri' => ['rights_holder_uri'],
        'copyright_jurisdiction' => ['copyright_jurisdiction'],
        'copyright_determination_date' => ['copyright_determination_date', 'copyright_status_date'],
        'copyright_note' => ['copyright_note', 'copyright_notice'],
        'license_identifier' => ['license_identifier'],
        'license_terms' => ['license_terms'],
        'license_note' => ['license_note'],
        'statute_jurisdiction' => ['statute_jurisdiction'],
        'statute_citation' => ['statute_citation'],
        'statute_determination_date' => ['statute_determination_date'],
        'statute_note' => ['statute_note'],
        'donor_name' => ['donor_name'],
        'donor_actor_id' => ['donor_actor_id'],
        'donor_agreement_date' => ['donor_agreement_date'],
        'donor_note' => ['donor_note'],
        'policy_identifier' => ['policy_identifier'],
        'policy_note' => ['policy_note'],
        'documentation_identifier' => ['documentation_identifier'],
        'documentation_role' => ['documentation_role'],
        'start_date' => ['start_date', 'rights_date'],
        'end_date' => ['end_date', 'expiry_date'],
        'is_primary' => ['is_primary'],
    ];

    private const INT_COLUMNS = ['rights_statement_id', 'cc_license_id', 'copyright_holder_actor_id', 'donor_actor_id', 'is_primary'];

    /** rights_record_i18n column => accepted form field names. */
    private const I18N = [
        'rights_note' => ['rights_note'],
        'restriction_note' => ['restriction_note', 'usage_conditions'],
    ];

    /** embargo column => accepted form field names. */
    private const EMBARGO = [
        'embargo_type' => ['embargo_type'],
        'reason' => ['reason'],
        'public_message' => ['public_message', 'reason_note'],
        'notes' => ['notes', 'internal_note'],
        'start_date' => ['start_date'],
        'end_date' => ['end_date'],
        'auto_release' => ['auto_release'],
        'is_perpetual' => ['is_perpetual'],
        'review_date' => ['review_date'],
        'review_interval_months' => ['review_interval_months'],
        'notify_on_expiry' => ['notify_on_expiry'],
        'notify_days_before' => ['notify_days_before', 'notify_before_days'],
        'notify_emails' => ['notify_emails'],
    ];

    private const EMBARGO_INT = ['auto_release', 'is_perpetual', 'review_interval_months', 'notify_on_expiry', 'notify_days_before'];

    private const EMBARGO_DEFAULTS = [
        'embargo_type' => 'full', 'auto_release' => 1, 'review_interval_months' => 12,
        'notify_days_before' => 30, 'notify_emails' => '[]',
    ];

    /**
     * rights_record columns for a create ($isCreate) or an update.
     *
     * @return array<string, mixed>
     */
    public static function recordColumns(array $data, bool $isCreate): array
    {
        $cols = self::pick(self::RECORD, $data, self::INT_COLUMNS);

        if (! empty($data['end_date_open'])) {
            $cols['end_date'] = null;
        }
        // A blank or missing basis on create follows the old rule: a CC
        // licence is a licence grant, anything else is copyright.
        if ($isCreate || array_key_exists('basis', $cols)) {
            $cols['basis'] = ($cols['basis'] ?? null) ?: (empty($cols['cc_license_id']) ? 'copyright' : 'license');
        }
        if (array_key_exists('copyright_status', $cols) && $cols['copyright_status'] === null) {
            $cols['copyright_status'] = 'unknown';
        }

        return $cols;
    }

    /** @return array<string, ?string> */
    public static function i18nColumns(array $data): array
    {
        return self::pick(self::I18N, $data, []);
    }

    /**
     * embargo columns. The reason is the Dropdown Manager code; the public
     * note goes to public_message and the internal note to notes. (The old
     * mapping wrote the note over the reason through a duplicate array key.)
     *
     * @return array<string, mixed>
     */
    public static function embargoColumns(array $data, bool $isCreate): array
    {
        $cols = self::pick(self::EMBARGO, $data, self::EMBARGO_INT);

        // No end date is the same as perpetual, whichever of the two a form sends.
        if (! empty($cols['is_perpetual'])) {
            $cols['end_date'] = null;
        } elseif (array_key_exists('end_date', $cols)) {
            $cols['is_perpetual'] = $cols['end_date'] === null ? 1 : 0;
        }
        if (array_key_exists('notify_emails', $cols)) {
            $list = array_values(array_filter(array_map('trim', explode(',', (string) $cols['notify_emails']))));
            $cols['notify_emails'] = json_encode($list);
        }
        if ($isCreate) {
            foreach (self::EMBARGO_DEFAULTS as $col => $default) {
                $cols[$col] = $cols[$col] ?? $default;
            }
            $cols['start_date'] = ($cols['start_date'] ?? null) ?: date('Y-m-d');
        }

        return $cols;
    }

    /**
     * Split a batch form's object id list ("12, 34\n56") into ints.
     *
     * @return array<int>
     */
    public static function objectIds($input): array
    {
        $parts = is_array($input) ? $input : preg_split('/[^0-9]+/', (string) $input);

        return array_values(array_unique(array_filter(array_map('intval', $parts))));
    }

    private static function pick(array $map, array $data, array $ints): array
    {
        $cols = [];
        foreach ($map as $col => $fields) {
            foreach ($fields as $field) {
                if (array_key_exists($field, $data)) {
                    $cols[$col] = self::clean($data[$field], in_array($col, $ints, true));
                    break;
                }
            }
        }

        return $cols;
    }

    private static function clean($value, bool $int)
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if ($value === '' || $value === null) {
            return null;
        }

        return $int ? (int) $value : $value;
    }
}
