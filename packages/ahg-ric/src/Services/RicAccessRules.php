<?php

/**
 * RicAccessRules - the security classification, access restrictions and
 * personal-data flag of a RiC entity, in the OpenRiC form: each regulation is
 * a rico:Rule reached by rico:isOrWasRegulatedBy, typed with an OpenRiC rule
 * type, and personal data is openricx:containsPersonalData.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RicAccessRules
{
    private const RULE_TYPE = 'https://openric.org/vocab/rule-type/';

    public static function apply(array $ricEntity, int $entityId, string $entityType): array
    {
        $rules = array_merge(self::securityClassification($entityId), self::accessRestrictions($entityType, $entityId));
        if ($rules) {
            $ricEntity['rico:isOrWasRegulatedBy'] = array_merge($ricEntity['rico:isOrWasRegulatedBy'] ?? [], $rules);
        }
        if (self::containsPersonalData($entityId)) {
            $ricEntity['openricx:containsPersonalData'] = true;
        }

        return $ricEntity;
    }

    /** The security tables come with the optional security extension. */
    private static function securityClassification(int $entityId): array
    {
        if (! Schema::hasTable('security_access_condition_link') || ! Schema::hasTable('security_level')) {
            return [];
        }
        $security = DB::table('security_access_condition_link as sacl')
            ->join('security_level as sl', 'sacl.classification_id', '=', 'sl.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'security_level_i18n as sl_i18n', 'sl.id', app()->getLocale() ?: 'en'))
            ->where('sacl.object_id', $entityId)
            ->select(I18nFallback::col('sl_i18n', 'name', 'name'), 'sl.classification')
            ->first();

        return $security ? [[
            '@type' => 'rico:Rule',
            'rico:title' => $security->name,
            'rico:hasOrHadRuleType' => ['@id' => self::RULE_TYPE.'security-classification'],
            'rico:identifier' => $security->classification,
        ]] : [];
    }

    /** ICIP access restrictions exist for archival descriptions only. */
    private static function accessRestrictions(string $entityType, int $entityId): array
    {
        if ($entityType !== 'information_object' || ! Schema::hasTable('icip_access_restriction')) {
            return [];
        }

        return DB::table('icip_access_restriction')
            ->where('information_object_id', $entityId)
            ->get()
            ->map(fn ($r) => array_filter([
                '@type' => 'rico:Rule',
                'rico:title' => $r->restriction_type,
                'rico:hasOrHadRuleType' => ['@id' => self::RULE_TYPE.'access-restriction'],
                'openric:customText' => $r->custom_restriction_text ?: null,
                'openric:startDate' => $r->start_date ?: null,
                'openric:endDate' => $r->end_date ?: null,
            ], fn ($v) => $v !== null) + ['openric:appliesToDescendants' => (bool) ($r->applies_to_descendants ?? false)])
            ->all();
    }

    /** personal_data_log is keyed by object.id, so every entity type shares it. */
    private static function containsPersonalData(int $entityId): bool
    {
        return Schema::hasTable('personal_data_log')
            && DB::table('personal_data_log')->where('object_id', $entityId)->exists();
    }
}
