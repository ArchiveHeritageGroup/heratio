<?php

/**
 * AiAssistedFieldService - which catalogue fields still carry an accepted AI
 * suggestion (heratio#1805, AI4LAM principle 3).
 *
 * Acceptance is already recorded with the full suggested text:
 *   - ahg_description_suggestion: status approved or edited, suggested_text,
 *     the field in source_data (DescriptionSuggestionService::decide);
 *   - ahg_ai_suggestion: status approved, suggested_value, field_name
 *     (SuggestController::suggestDecision, scope and content).
 * So the marker is worked out on read by comparing the field's current value
 * with what the model suggested:
 *   - same text (normalised)            -> "AI-assisted";
 *   - similarity at or above threshold  -> "AI-assisted, edited by a person";
 *   - below the threshold               -> no marker (a person rewrote it).
 * No new table and no change to the accept code paths. Machine translations
 * keep their own badge (ahg-translation::components.badge) and are not
 * counted here.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgProvenanceAi\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiAssistedFieldService
{
    /** Fields an accepted AI suggestion can write, with their labels. */
    public const FIELDS = [
        'title' => 'Title',
        'scope_and_content' => 'Scope and content',
        'archival_history' => 'Archival history',
        'extent_and_medium' => 'Extent and medium',
        'arrangement' => 'System of arrangement',
        'access_conditions' => 'Conditions governing access',
        'reproduction_conditions' => 'Conditions governing reproduction',
    ];

    public const DEFAULT_THRESHOLD = 0.8;

    /** Characters compared for similarity; similar_text is quadratic, so long fields are capped. */
    private const COMPARE_CHARS = 2000;

    /** @var array<int, array<string, list<object>>> accepted suggestions per object, per request */
    private static array $accepted = [];

    public static function flush(): void
    {
        self::$accepted = [];
    }

    /** Whether visitors see the marker. Staff always do. */
    public static function publicEnabled(): bool
    {
        return AhgSettingsService::getBool('ai_assisted_marker_enabled', true);
    }

    public static function threshold(): float
    {
        $t = (float) AhgSettingsService::get('ai_assisted_similarity_threshold', (string) self::DEFAULT_THRESHOLD);

        return max(0.5, min(0.99, $t ?: self::DEFAULT_THRESHOLD));
    }

    public static function label(bool $edited): string
    {
        $label = $edited
            ? trim((string) AhgSettingsService::getLocalized('ai_assisted_edited_label', ''))
            : trim((string) AhgSettingsService::getLocalized('ai_assisted_label', ''));

        return $label !== '' ? $label : ($edited ? __('AI-assisted, edited by a person') : __('AI-assisted'));
    }

    /**
     * Marker for one field, or null. Keys: state (exact|edited), label, model,
     * accepted_at, similarity, detail (a sentence for the tooltip and screen readers).
     */
    public static function marker(int $objectId, string $field, ?string $currentValue): ?array
    {
        if ($objectId <= 0 || ! isset(self::FIELDS[$field])) {
            return null;
        }
        $current = self::normalise((string) $currentValue);
        if ($current === '') {
            return null;
        }
        $best = null;
        foreach (self::acceptedFor($objectId)[$field] ?? [] as $s) {
            $score = self::similarity($current, self::normalise((string) $s->ai_text));
            if ($best === null || $score > $best[0]) {
                $best = [$score, $s];
            }
            if ($score >= 1.0) {
                break;
            }
        }
        if ($best === null || $best[0] < self::threshold()) {
            return null;
        }
        [$score, $s] = $best;
        $edited = $score < 1.0;
        $date = $s->accepted_at ? substr((string) $s->accepted_at, 0, 10) : null;
        $model = trim((string) $s->model) ?: __('an AI model');
        $detail = $edited
            ? __('Suggested by :model and accepted by a person on :date. A person has edited it since.', ['model' => $model, 'date' => $date ?? '-'])
            : __('Suggested by :model and accepted unchanged by a person on :date.', ['model' => $model, 'date' => $date ?? '-']);

        return [
            'state' => $edited ? 'edited' : 'exact',
            'label' => self::label($edited),
            'model' => $s->model,
            'accepted_at' => $date,
            'similarity' => round($score, 3),
            'detail' => $detail,
        ];
    }

    /** Markers for every AI-writable field of a record in one culture, for exports. */
    public static function markersForRecord(int $objectId, string $culture): array
    {
        if (! self::acceptedFor($objectId)) {
            return [];
        }
        $row = (array) (DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $culture)
            ->first(array_keys(self::FIELDS)) ?? []);
        $out = [];
        foreach (self::FIELDS as $field => $label) {
            if ($m = self::marker($objectId, $field, $row[$field] ?? null)) {
                $out[$field] = $m + ['field_label' => __($label)];
            }
        }

        return $out;
    }

    /** One plain sentence per marked field, for processing-information notes in exports. */
    public static function exportStatements(int $objectId, string $culture): array
    {
        return array_values(array_map(
            fn (array $m) => $m['field_label'].': '.$m['label'].'. '.$m['detail'],
            self::markersForRecord($objectId, $culture)
        ));
    }

    /** @return array<string, list<object>> field => accepted suggestions, newest first */
    private static function acceptedFor(int $objectId): array
    {
        if (array_key_exists($objectId, self::$accepted)) {
            return self::$accepted[$objectId];
        }
        $byField = [];
        try {
            if (Schema::hasTable('ahg_description_suggestion')) {
                $rows = DB::table('ahg_description_suggestion')->where('object_id', $objectId)
                    ->whereIn('status', ['approved', 'edited'])->orderByDesc('reviewed_at')->limit(50)
                    ->get(['suggested_text', 'model_used', 'reviewed_at', 'source_data']);
                foreach ($rows as $r) {
                    $meta = json_decode((string) $r->source_data, true) ?: [];
                    if (($meta['kind'] ?? 'field') === 'transcript') {
                        continue;
                    }
                    $byField[(string) ($meta['field'] ?? 'scope_and_content')][] = (object) [
                        'ai_text' => $r->suggested_text, 'model' => $r->model_used, 'accepted_at' => $r->reviewed_at,
                    ];
                }
            }
            if (Schema::hasTable('ahg_ai_suggestion')) {
                $rows = DB::table('ahg_ai_suggestion')->where('object_id', $objectId)->where('status', 'approved')
                    ->orderByDesc('reviewed_at')->limit(50)->get(['field_name', 'suggested_value', 'model', 'reviewed_at']);
                foreach ($rows as $r) {
                    // SuggestController writes scope and content whatever field_name says.
                    $byField['scope_and_content'][] = (object) [
                        'ai_text' => $r->suggested_value, 'model' => $r->model, 'accepted_at' => $r->reviewed_at,
                    ];
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ai-assisted] '.$e->getMessage());
        }

        return self::$accepted[$objectId] = $byField;
    }

    private static function normalise(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    /** 1.0 for the same text, otherwise similar_text's share on the first COMPARE_CHARS characters. */
    private static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if (hash('sha256', $a) === hash('sha256', $b)) {
            return 1.0;
        }
        similar_text(mb_substr($a, 0, self::COMPARE_CHARS), mb_substr($b, 0, self::COMPARE_CHARS), $percent);

        return min(0.999, $percent / 100);
    }
}
