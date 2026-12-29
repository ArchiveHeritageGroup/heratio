<?php

/**
 * NerResultShape - the pure reshaping NerService applies to an answer:
 * the gateway's NER payload into buckets and detailed entities, entity type
 * codes, the route per language group, and Nguni person prefixes
 * (heratio#1832). Moved out of NerService so that file stays within the
 * complexity limit (audit H-26).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Support;

use AhgAiServices\Services\NerLanguageService;

final class NerResultShape
{
    public const ROUTE_MODEL = 'model';

    public const ROUTE_LLM = 'llm';

    /** A stored ner_route_<group> value as a route: the NER model unless it says llm. */
    public static function route(?string $stored): string
    {
        return $stored === self::ROUTE_LLM ? self::ROUTE_LLM : self::ROUTE_MODEL;
    }

    /** The gateway's entities_v2 list as detailed entities (score stays null when none was given). */
    public static function detailed(array $apiResult): array
    {
        $out = [];
        foreach (is_array($apiResult['entities_v2'] ?? null) ? $apiResult['entities_v2'] : [] as $rec) {
            if (! is_array($rec)) {
                continue;
            }
            $value = trim((string) ($rec['value'] ?? ''));
            $type = (string) ($rec['type'] ?? '');
            if ($value === '' || $type === '') {
                continue;
            }
            // spaCy's standard NER emits no per-entity confidence. Never fabricate one.
            $score = $rec['score'] ?? null;
            $out[] = [
                'value' => $value,
                'type' => $type,
                'offset_start' => (int) ($rec['offset_start'] ?? 0),
                'offset_end' => (int) ($rec['offset_end'] ?? 0),
                'score' => $score === null ? null : (float) $score,
            ];
        }

        return $out;
    }

    /** The gateway's entities map as the four buckets. */
    public static function buckets(array $apiResult): array
    {
        $entities = $apiResult['entities'] ?? [];

        return [
            'persons' => $entities['PERSON'] ?? $entities['persons'] ?? [],
            'organizations' => $entities['ORG'] ?? $entities['organizations'] ?? [],
            'places' => $entities['GPE'] ?? $entities['places'] ?? [],
            'dates' => $entities['DATE'] ?? $entities['dates'] ?? [],
        ];
    }

    /** Friendly bucket names and NER codes as NER entity type codes. */
    public static function entityType(string $type): string
    {
        return ['persons' => 'PERSON', 'organizations' => 'ORG', 'places' => 'GPE', 'dates' => 'DATE'][$type] ?? strtoupper($type);
    }

    /** Persons in Nguni text without the noun-class prefix ("UNelson Mandela"), in buckets and detailed entities. */
    public static function stripPersons(array $buckets, array &$detailed, bool $nguni): array
    {
        if (! $nguni) {
            return $buckets;
        }
        $buckets['persons'] = array_values(array_unique(array_map(
            fn ($n) => is_string($n) ? NerLanguageService::stripNguniPrefix($n) : $n,
            $buckets['persons'] ?? []
        ), SORT_REGULAR));
        foreach ($detailed as &$e) {
            if (($e['type'] ?? '') === 'PERSON' && is_string($e['value'] ?? null)) {
                $e['value'] = NerLanguageService::stripNguniPrefix($e['value']);
            }
        }
        unset($e);

        return $buckets;
    }
}
