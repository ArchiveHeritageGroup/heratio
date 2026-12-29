<?php

/**
 * NerEvaluationService - measured NER quality per language (heratio#1832).
 *
 * Scores the live NER service against an annotated JSONL file and stores the
 * result, so "supports isiZulu" rests on a measurement. No evaluation data
 * ships with Heratio: the file comes from the institution.
 *
 * File format, one sentence per line:
 *   {"text": "UNelson Mandela wazalelwa eMvezo ngo-1918.",
 *    "entities": [{"text": "Nelson Mandela", "type": "person"},
 *                 {"text": "eMvezo", "type": "place"},
 *                 {"text": "1918", "type": "date"}]}
 * Types: person, organization, place, date (spaCy labels such as PERSON,
 * ORG, GPE and LOC are accepted too).
 *
 * Matching: same type and the same text, ignoring case and spacing, counted
 * as a multiset. Offsets are not compared: the service returns them only on
 * some paths.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Services;

use Illuminate\Support\Facades\DB;

final class NerEvaluationService
{
    public const TYPES = ['person', 'organization', 'place', 'date'];

    private const TYPE_MAP = [
        'person' => 'person', 'persons' => 'person', 'per' => 'person',
        'organization' => 'organization', 'organizations' => 'organization', 'organisation' => 'organization', 'org' => 'organization',
        'place' => 'place', 'places' => 'place', 'gpe' => 'place', 'loc' => 'place', 'location' => 'place',
        'date' => 'date', 'dates' => 'date',
    ];

    public static function type(string $t): ?string
    {
        return self::TYPE_MAP[strtolower(trim($t))] ?? null;
    }

    private static function key(string $type, string $text): string
    {
        return $type.'|'.mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    /**
     * Read the annotated file. Each line must have text and an entities list.
     *
     * @return list<array{text: string, entities: list<array{text: string, type: string}>}>
     */
    public static function readFile(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new \InvalidArgumentException("Cannot read {$path}.");
        }
        $items = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $row = json_decode($line, true);
            if (! is_array($row) || ! is_string($row['text'] ?? null) || ! is_array($row['entities'] ?? null)) {
                throw new \InvalidArgumentException('Line '.($n + 1).': needs "text" and an "entities" list.');
            }
            $ents = [];
            foreach ($row['entities'] as $e) {
                $type = is_array($e) ? self::type((string) ($e['type'] ?? '')) : null;
                if ($type === null || ! is_string($e['text'] ?? null) || trim($e['text']) === '') {
                    throw new \InvalidArgumentException('Line '.($n + 1).': each entity needs "text" and a type of person, organization, place or date.');
                }
                $ents[] = ['text' => $e['text'], 'type' => $type];
            }
            $items[] = ['text' => $row['text'], 'entities' => $ents];
        }
        if ($items === []) {
            throw new \InvalidArgumentException('The file has no sentences.');
        }

        return $items;
    }

    /**
     * Turn NerService::extract() buckets into typed entities.
     *
     * @param  array<string, list<string>>  $buckets
     * @return list<array{text: string, type: string}>
     */
    public static function fromBuckets(array $buckets): array
    {
        $out = [];
        foreach ($buckets as $bucket => $values) {
            $type = self::type((string) $bucket);
            foreach ($type === null ? [] : (array) $values as $v) {
                if (is_string($v) && trim($v) !== '') {
                    $out[] = ['text' => $v, 'type' => $type];
                }
            }
        }

        return $out;
    }

    /**
     * Precision, recall and F1 per type and overall (micro-averaged).
     *
     * @param  list<list<array{text: string, type: string}>>  $gold  per sentence
     * @param  list<list<array{text: string, type: string}>>  $predicted  per sentence
     * @return array{per_type: array<string, array{tp:int, fp:int, fn:int, precision:?float, recall:?float, f1:?float}>, micro: array{tp:int, fp:int, fn:int, precision:?float, recall:?float, f1:?float}}
     */
    public static function score(array $gold, array $predicted): array
    {
        $counts = array_fill_keys(self::TYPES, ['tp' => 0, 'fp' => 0, 'fn' => 0]);
        foreach ($gold as $i => $g) {
            $want = [];
            foreach ($g as $e) {
                $k = self::key($e['type'], $e['text']);
                $want[$k] = ($want[$k] ?? 0) + 1;
            }
            foreach ($predicted[$i] ?? [] as $e) {
                $k = self::key($e['type'], $e['text']);
                if (($want[$k] ?? 0) > 0) {
                    $want[$k]--;
                    $counts[$e['type']]['tp']++;
                } else {
                    $counts[$e['type']]['fp']++;
                }
            }
            foreach ($want as $k => $left) {
                $counts[strstr($k, '|', true)]['fn'] += $left;
            }
        }
        $micro = ['tp' => 0, 'fp' => 0, 'fn' => 0];
        $per = [];
        foreach ($counts as $type => $c) {
            $per[$type] = $c + self::prf($c);
            foreach ($micro as $k => $_) {
                $micro[$k] += $c[$k];
            }
        }

        return ['per_type' => $per, 'micro' => $micro + self::prf($micro)];
    }

    /** @return array{precision: ?float, recall: ?float, f1: ?float} */
    private static function prf(array $c): array
    {
        $p = $c['tp'] + $c['fp'] > 0 ? $c['tp'] / ($c['tp'] + $c['fp']) : null;
        $r = $c['tp'] + $c['fn'] > 0 ? $c['tp'] / ($c['tp'] + $c['fn']) : null;
        $f = ($p !== null && $r !== null && $p + $r > 0) ? 2 * $p * $r / ($p + $r) : null;

        return ['precision' => $p === null ? null : round($p, 4), 'recall' => $r === null ? null : round($r, 4), 'f1' => $f === null ? null : round($f, 4)];
    }

    /**
     * Run the live service over the file and store the result.
     *
     * @return array{id: int, score: array, sample_size: int, model: string}
     */
    public function evaluate(string $path, string $language, ?int $userId = null): array
    {
        $items = self::readFile($path);
        $ner = app(NerService::class);
        $gold = $pred = [];
        $routes = [];
        foreach ($items as $item) {
            $gold[] = $item['entities'];
            $pred[] = self::fromBuckets($ner->extract($item['text'], null, $language));
            $routes[$ner->lastRoute()] = true;
        }
        $score = self::score($gold, $pred);
        $health = $ner->getApiHealth();
        // heratio#1832: name the route that answered, so a score is never
        // credited to the NER model when the general AI model gave it.
        $nerModel = (string) ($health['models']['ner'] ?? 'unknown');
        $llmModel = 'llm:' . (string) (app(LlmService::class)->getDefaultConfig()->model ?? 'unknown');
        $model = match (true) {
            count($routes) > 1 => 'mixed: ' . $nerModel . ' and ' . $llmModel,
            isset($routes[NerService::ROUTE_LLM]) => $llmModel,
            default => $nerModel,
        };
        $id = (int) DB::table('ahg_ner_evaluation')->insertGetId([
            'language' => $language,
            'model_name' => mb_substr($model, 0, 100),
            'model_version' => ! isset($routes[NerService::ROUTE_LLM]) && isset($health['version']) ? mb_substr((string) $health['version'], 0, 50) : null,
            'file_name' => mb_substr(basename($path), 0, 255),
            'file_sha256' => hash_file('sha256', $path),
            'sample_size' => count($items),
            'gold_entities' => array_sum(array_map('count', $gold)),
            'micro_precision' => $score['micro']['precision'],
            'micro_recall' => $score['micro']['recall'],
            'micro_f1' => $score['micro']['f1'],
            'per_type' => json_encode($score['per_type']),
            'run_by' => $userId,
            'created_at' => now(),
        ]);

        return ['id' => $id, 'score' => $score, 'sample_size' => count($items), 'model' => $model];
    }

    /** Hours when live calls may run (setting ner_evaluate_hours, "6-18"), in the GPU nodes' time zone. */
    public static function allowedNow(?\DateTimeInterface $at = null): bool
    {
        $setting = class_exists(\AhgCore\Services\AhgSettingsService::class)
            ? (string) \AhgCore\Services\AhgSettingsService::get('ner_evaluate_hours', '6-18') : '6-18';
        if (! preg_match('/^\s*(\d{1,2})\s*-\s*(\d{1,2})\s*$/', $setting, $m)) {
            $m = [null, 6, 18];
        }
        $tz = class_exists(\AhgCore\Services\AhgSettingsService::class)
            ? (string) \AhgCore\Services\AhgSettingsService::get('ner_evaluate_timezone', 'Africa/Johannesburg') : 'Africa/Johannesburg';
        try {
            $h = (int) \Carbon\Carbon::instance($at ?? now())->setTimezone($tz ?: 'UTC')->format('G');
        } catch (\Throwable) {
            $h = (int) \Carbon\Carbon::instance($at ?? now())->format('G');
        }

        return $h >= (int) $m[1] && $h < (int) $m[2];
    }

    /** Latest run per language, for the help and the staff screen. */
    public static function latestPerLanguage(): \Illuminate\Support\Collection
    {
        $latest = DB::table('ahg_ner_evaluation')->groupBy('language')->selectRaw('MAX(id) as id');

        return DB::table('ahg_ner_evaluation as e')->joinSub($latest, 'l', 'l.id', '=', 'e.id')
            ->leftJoin('user as u', 'u.id', '=', 'e.run_by')
            ->orderBy('e.language')->get(['e.*', 'u.username']);
    }
}
