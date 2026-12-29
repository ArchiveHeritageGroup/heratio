<?php

/**
 * NerLanguageService - which language a NER run assumed, and how it knew
 * (heratio#1832).
 *
 * Order: a language the caller gave; the digital object's language; the
 * record's language of material; a local guess (NerLanguageDetector). The
 * answer is sent to the gateway with the text, written on the inference row
 * and on the run's ledger row (ahg_ner_extraction), and a reviewer can
 * correct it on the NER review screen.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Services;

use AhgAiServices\Support\NerLanguageDetector;
use AhgAiServices\Support\TranslationLanguages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class NerLanguageService
{
    public const GIVEN = 'given';

    public const DIGITAL_OBJECT = 'digital_object';

    public const RECORD = 'record';

    public const DETECTED = 'detected';

    public const UNKNOWN = 'unknown';

    public const CORRECTED = 'corrected';

    /**
     * The last resolution in this process. extract() is the only writer; the
     * inference stamp reads it and the ledger consumes it.
     *
     * ponytail: process-local state, the same pattern NerService already uses
     * for lastDetailedEntities. A ledger row finished in the same process by a
     * path that never called extract() is stamped only if a resolution is still
     * unconsumed. Upgrade path: pass the resolution explicitly once the ledger
     * calls move into one place.
     *
     * @var array{code: ?string, source: string, confidence: ?float}|null
     */
    private static ?array $last = null;

    /** @var array<string, bool> */
    private static array $columns = [];

    /**
     * Language groups that share a NER route (heratio#1832, ahg-ai#8). A
     * linguistic fact, not a list staff edit: the route each group takes is the
     * setting (ner_route_<group>, values from the ner_route dropdown).
     */
    public const GROUPS = [
        'nguni' => ['zu', 'xh', 'ss', 'nr'],
        'sotho_tswana' => ['st', 'tn', 'nso'],
    ];

    /** nguni, sotho_tswana, or other (Afrikaans, English and every other language). */
    public static function group(?string $code): string
    {
        $c = self::normalise($code);
        foreach (self::GROUPS as $group => $codes) {
            if ($c !== null && in_array($c, $codes, true)) {
                return $group;
            }
        }

        return 'other';
    }

    /**
     * A person's name without the Nguni noun-class prefix the sentence put on
     * it: "UNelson Mandela" and "uMandela" become "Nelson Mandela" and
     * "Mandela", "kuMandela" (to Mandela) becomes "Mandela". Only a prefix
     * followed by a capital letter is taken off, so names that begin with
     * those letters (Usha, Kumalo) are left alone. Persons only: in place
     * names the prefix is part of the name (eThekwini, KwaZulu-Natal).
     */
    public static function stripNguniPrefix(string $name): string
    {
        $out = preg_replace('/^(?:[Uu]|[Kk]u)(?=\p{Lu}\p{Ll})/u', '', trim($name));

        return is_string($out) && $out !== '' ? $out : trim($name);
    }

    /** Full English name of a language code for prompts, or the code itself. */
    public static function languageName(?string $code): ?string
    {
        $c = self::normalise($code);
        if ($c === null) {
            return null;
        }
        $names = ['zu' => 'isiZulu', 'xh' => 'isiXhosa', 'ss' => 'siSwati', 'nr' => 'isiNdebele',
            'st' => 'Sesotho', 'tn' => 'Setswana', 'nso' => 'Sepedi', 'af' => 'Afrikaans', 'en' => 'English'];
        if (isset($names[$c])) {
            return $names[$c];
        }
        if (class_exists(\Locale::class)) {
            $n = \Locale::getDisplayLanguage($c, 'en');
            if (is_string($n) && $n !== '' && $n !== $c) {
                return $n;
            }
        }

        return $c;
    }

    /**
     * @return array{code: ?string, source: string, confidence: ?float}
     */
    public static function resolve(string $text, ?string $given = null, ?int $digitalObjectId = null, ?int $objectId = null): array
    {
        try {
            $r = self::pick($text, $given, $digitalObjectId, $objectId);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] NER language resolve failed: '.$e->getMessage());
            $r = ['code' => null, 'source' => self::UNKNOWN, 'confidence' => null];
        }

        return self::$last = $r;
    }

    /** @return array{code: ?string, source: string, confidence: ?float} */
    private static function pick(string $text, ?string $given, ?int $doId, ?int $objectId): array
    {
        if (($code = self::normalise($given)) !== null) {
            return ['code' => $code, 'source' => self::GIVEN, 'confidence' => null];
        }
        if ($doId) {
            $do = DB::table('digital_object')->where('id', $doId)->first(['language', 'object_id']);
            if ($do && ($code = self::normalise($do->language)) !== null) {
                return ['code' => $code, 'source' => self::DIGITAL_OBJECT, 'confidence' => null];
            }
            $objectId = $objectId ?: ($do->object_id ?? null);
        }
        if ($objectId && ($code = self::recordLanguage((int) $objectId)) !== null) {
            return ['code' => $code, 'source' => self::RECORD, 'confidence' => null];
        }
        $guess = NerLanguageDetector::detect($text);

        return $guess['code'] !== null
            ? ['code' => $guess['code'], 'source' => self::DETECTED, 'confidence' => $guess['confidence']]
            : ['code' => null, 'source' => self::UNKNOWN, 'confidence' => $guess['confidence']];
    }

    /** The first language of material on the record (property "language", a serialised list of codes). */
    public static function recordLanguage(int $objectId): ?string
    {
        $value = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $objectId)->where('p.name', 'language')->value('pi.value');
        $list = is_string($value) ? @unserialize($value, ['allowed_classes' => false]) : null;
        foreach (is_array($list) ? $list : [] as $code) {
            if (($c = self::normalise(is_string($code) ? $code : null)) !== null) {
                return $c;
            }
        }

        return null;
    }

    /** ISO 639-1 or -3, lower case; zu_ZA, zu-ZA and ZU all become zu. Null when it is not a code. */
    public static function normalise(?string $code): ?string
    {
        if ($code === null || trim($code) === '') {
            return null;
        }
        $c = TranslationLanguages::normalise(trim($code));

        return preg_match('/^[a-z]{2,3}$/', $c) ? $c : null;
    }

    public static function lastCode(): ?string
    {
        return self::$last['code'] ?? null;
    }

    /** Extra fields for the signed inference receipt. */
    public static function receiptExtra(): array
    {
        return self::$last === null ? [] : [
            'language' => self::$last['code'],
            'language_source' => self::$last['source'],
            'language_confidence' => self::$last['confidence'],
        ];
    }

    /**
     * Write the language on the ahg_ai_inference row InferenceService just made.
     * Takes and returns record()'s result so it can wrap the call.
     */
    public static function stampInference(mixed $recorded): mixed
    {
        $id = is_array($recorded) ? (int) ($recorded['id'] ?? 0) : 0;
        if ($id > 0 && self::$last !== null && self::has('ahg_ai_inference', 'language')) {
            try {
                DB::table('ahg_ai_inference')->where('id', $id)->update(self::row());
            } catch (\Throwable $e) {
                Log::warning('[ahg-ai] NER language inference stamp failed: '.$e->getMessage());
            }
        }

        return $recorded;
    }

    /** Called by NerExtractionLedger when a run finishes: write the language, then forget it. */
    public static function stampExtraction(int $extractionId): void
    {
        $last = self::$last;
        self::$last = null;
        if ($last === null || $extractionId <= 0 || ! self::has('ahg_ner_extraction', 'language')) {
            return;
        }
        try {
            DB::table('ahg_ner_extraction')->where('id', $extractionId)->whereNull('language_source')
                ->update(['language' => $last['code'], 'language_source' => $last['source'], 'language_confidence' => $last['confidence']]);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] NER language ledger stamp failed: '.$e->getMessage());
        }
    }

    /**
     * The latest run per record, with its language, for the review screen.
     *
     * @param  list<int>  $objectIds
     * @return array<int, object>
     */
    public static function latestForObjects(array $objectIds): array
    {
        $objectIds = array_values(array_filter(array_map('intval', $objectIds)));
        if ($objectIds === [] || ! self::has('ahg_ner_extraction', 'language')) {
            return [];
        }
        $latest = DB::table('ahg_ner_extraction')->whereIn('object_id', $objectIds)
            ->groupBy('object_id')->selectRaw('MAX(id) as id');

        return DB::table('ahg_ner_extraction as e')->joinSub($latest, 'l', 'l.id', '=', 'e.id')
            ->get(['e.id', 'e.object_id', 'e.language', 'e.language_source', 'e.language_confidence', 'e.language_original'])
            ->keyBy('object_id')->all();
    }

    /**
     * A reviewer sets the run's language. The first assumption is kept in
     * language_original; the change is audited.
     */
    public static function correct(int $extractionId, string $code, int $userId): object
    {
        $code = self::normalise($code) ?? throw new \InvalidArgumentException('Not a language code.');
        $run = DB::table('ahg_ner_extraction')->where('id', $extractionId)->first() ?? throw new \InvalidArgumentException('No such NER run.');
        $before = ['language' => $run->language, 'language_source' => $run->language_source];
        DB::table('ahg_ner_extraction')->where('id', $extractionId)->update([
            'language_original' => $run->language_source === self::CORRECTED ? $run->language_original : $run->language,
            'language' => $code,
            'language_source' => self::CORRECTED,
            'language_corrected_by' => $userId,
            'language_corrected_at' => now(),
        ]);
        if (class_exists(\AhgCore\Support\AuditLog::class)) {
            \AhgCore\Support\AuditLog::captureEdit((int) $run->object_id, 'ner_extraction', $before + ['run' => $extractionId], ['language' => $code, 'language_source' => self::CORRECTED, 'run' => $extractionId]);
        }

        return DB::table('ahg_ner_extraction')->where('id', $extractionId)->first();
    }

    /** @return array{language: ?string, language_source: string, language_confidence: ?float} */
    private static function row(): array
    {
        return ['language' => self::$last['code'], 'language_source' => self::$last['source'], 'language_confidence' => self::$last['confidence']];
    }

    private static function has(string $table, string $column): bool
    {
        return self::$columns[$table.'.'.$column] ??= (function () use ($table, $column) {
            try {
                return Schema::hasColumn($table, $column);
            } catch (\Throwable) {
                return false;
            }
        })();
    }
}
