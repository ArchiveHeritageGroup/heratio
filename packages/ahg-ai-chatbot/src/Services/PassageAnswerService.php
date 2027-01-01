<?php

/**
 * PassageAnswerService - heratio#1792
 *
 * Answers a collection question from retrieved passages only, citing record
 * and page for each statement. When the passages do not support an answer
 * the reply says so and lists the closest records instead.
 *
 * ChatbotService hands a turn here first. A null return means "not a passage
 * turn" (passages switched off, a record page or language scope is in play,
 * or nothing was retrieved) and the record-level path runs as before.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgAiChatbot\Services;

use AhgCore\Services\AhgSettingsService;

class PassageAnswerService
{
    public const NOT_SUPPORTED = 'NO SUPPORTED ANSWER';

    public function __construct(private ?PassageRetriever $retriever = null)
    {
        $this->retriever ??= new PassageRetriever();
    }

    public static function enabled(): bool
    {
        return AhgSettingsService::getBool('chatbot_passages_enabled', true);
    }

    /**
     * @param  array<int,string>  $cultures
     * @return array<string,mixed>|null  the dispatch() result, or null for the record-level path
     */
    public function answer(ChatbotService $chatbot, string $sessionId, string $question, ?string $locale, ?array $currentRecord, array $cultures, array $guard): ?array
    {
        if (! self::enabled() || $currentRecord !== null || $cultures !== []) {
            return null;
        }
        $passages = $this->retriever->search($question, max(1, AhgSettingsService::getInt('chatbot_passage_count', 8)));
        if ($passages === []) {
            return null;
        }

        $prompts = $this->prompt($question, $passages, $chatbot->getHistory($sessionId));
        $logger = class_exists(\AhgAiCompliance\Services\InferenceLogger::class) ? app(\AhgAiCompliance\Services\InferenceLogger::class) : null;
        $receiptBefore = $logger?->last();
        $result = app(\AhgAiServices\Services\LlmService::class)->completeFull($prompts['system'], $prompts['user'], null, [
            'purpose' => 'research_assistance', 'data_scope' => 'internal', 'skip_quota_gate' => false,
            // Answers are read off the passages, not composed: a low temperature
            // keeps a small model from talking itself out of a passage that answers.
            'temperature' => (float) AhgSettingsService::get('chatbot_passage_temperature', 0.1),
        ]);
        $reply = is_string($result['text'] ?? null) ? $this->dropStrayRefusal($this->cleanMarkers(trim($result['text']), count($passages))) : '';
        $success = ! empty($result['success']) && $reply !== '';

        $flags = (array) ($guard['flags'] ?? []);
        $grounding = null;
        $cited = $success ? $this->citedPassages($reply, $passages) : [];
        if ($success && $cited !== []) {
            // The question counts as context: an answer that repeats its words
            // ("presented at the Summit in September") is not inventing them
            // (heratio#1869). Curly quotes are folded so "Who’s" matches "Who's".
            $fold = fn (string $t) => strtr($t, ["\u{2019}" => "'", "\u{2018}" => "'", "\u{201C}" => '"', "\u{201D}" => '"']);
            $grounding = (new \AhgAiServices\Services\GuardrailService())->checkGrounding(
                $fold($reply), array_map($fold, [...array_column($cited, 'text'), $question])
            );
        }
        if ($success && ($cited === [] || ! ($grounding['grounded'] ?? true))) {
            [$reply, $sources] = $this->closestRecords($passages);
            $flags[] = 'no_supported_answer';
        } else {
            $sources = $this->sources($cited);
        }
        if ($success) {
            $reply = app(\AhgCore\Services\AnswerLocalizer::class)->localize($reply, $locale ?? app()->getLocale());
        }

        $chatbot->saveMessage($sessionId, 'user', $question, null, null, null, null, null);
        $messageId = null;
        $score = isset($grounding['grounding_score']) ? (float) $grounding['grounding_score'] : null;
        if ($success) {
            $receipt = $logger?->last();
            $messageId = $chatbot->saveMessage($sessionId, 'assistant', $reply, $sources ?: null, $score, $result['model'] ?? null,
                (int) ($result['tokens_in'] ?? $result['tokens_used'] ?? 0), (int) ($result['tokens_out'] ?? 0), $receipt !== $receiptBefore ? $receipt : null);
        }

        return [
            'message_id' => $messageId, 'success' => $success, 'reply' => $success ? $reply : null,
            'sources' => $success ? $sources : [], 'grounding_score' => $score, 'model' => $result['model'] ?? null,
            'tokens_in' => (int) ($result['tokens_in'] ?? $result['tokens_used'] ?? 0), 'tokens_out' => (int) ($result['tokens_out'] ?? 0),
            'flags' => array_values(array_unique($flags)), 'mode' => 'passages',
            'error' => $success ? null : ($result['error'] ?? 'LLM call failed'),
        ];
    }

    /** @return array{system:string, user:string} */
    public function prompt(string $question, array $passages, array $history = []): array
    {
        $lines = [];
        foreach ($passages as $i => $p) {
            $where = $p['page'] !== null ? ', page ' . $p['page'] : '';
            $ref = $p['identifier'] !== '' ? ' (ID: ' . $p['identifier'] . ')' : '';
            $lines[] = '[' . ($i + 1) . '] ' . $p['title'] . $ref . $where . "\n" . $p['text'];
        }
        $system = "You are the Heratio research assistant. Answer the question ONLY from the PASSAGES below, "
            . "which are extracts from documents in the collection.\n"
            . "RULES:\n"
            . "1. Every sentence that states a fact must end with the number of the passage it comes from in square brackets, for example [1] or [3].\n"
            . "2. Use nothing outside the PASSAGES: no general knowledge, no guesses about names, dates or places.\n"
            . "3. Quote names, dates and places as the passages spell them.\n"
            . '4. If the PASSAGES do not answer the question, reply exactly: ' . self::NOT_SUPPORTED . "\n"
            . "5. Keep the answer short and factual.\n\n"
            . "PASSAGES:\n\n" . implode("\n\n", $lines);

        $turn = 'QUESTION: ' . $question;
        if ($history !== []) {
            $prior = array_map(fn ($m) => ucfirst($m['role']) . ': ' . mb_substr((string) $m['content'], 0, 400), $history);
            $turn = "CONVERSATION HISTORY:\n" . implode("\n", $prior) . "\n\n" . $turn;
        }

        return ['system' => $system, 'user' => $turn];
    }

    /**
     * Tidy the model's citation markers before anything reads or shows them
     * (heratio#1869): a small model copies the prompt's pattern literally, so
     * "[N1]" or "[ 2 ]" become "[1]" and "[2]", a bare "[N]" goes, and a number
     * that names no passage is dropped rather than shown.
     */
    public function cleanMarkers(string $reply, int $passageCount): string
    {
        $reply = preg_replace('/\[\s*N\s*(\d+)\s*\]/i', '[$1]', $reply);
        $reply = preg_replace('/\[\s*(\d+)\s*\]/', '[$1]', $reply);
        $reply = preg_replace('/\s*\[\s*N\s*\]/i', '', $reply);
        $reply = preg_replace_callback('/\s*\[(\d+)\]/', fn ($m) => ((int) $m[1] >= 1 && (int) $m[1] <= $passageCount) ? $m[0] : '', $reply);

        return trim($reply);
    }

    /**
     * A small model often answers with citations and then adds the refusal
     * phrase from its instructions as a closing disclaimer ("However, there is
     * no supported answer regarding ..."). Read as a refusal, that threw the
     * good answer away (heratio#1869). A sentence holding the phrase and no
     * citation is dropped, but only when the rest of the reply still cites a
     * passage; a reply that is only the refusal stays a refusal. What is left
     * still goes through the grounding check.
     */
    public function dropStrayRefusal(string $reply): string
    {
        $phrase = preg_quote(self::NOT_SUPPORTED, '/');
        $kept = preg_replace_callback('/[^.!?\n]*' . $phrase . '[^.!?\n]*[.!?\x{2026}]*/iu',
            fn ($m) => preg_match('/\[\d+\]/', $m[0]) ? $m[0] : '', $reply);
        $kept = trim(preg_replace('/[ \t]+\n|\n{3,}/', "\n", (string) $kept));

        return preg_match('/\[\d+\]/', $kept) ? $kept : $reply;
    }

    /** The passages the reply cites; empty when it cites none or declines. */
    private function citedPassages(string $reply, array $passages): array
    {
        if (str_contains(mb_strtoupper($reply), self::NOT_SUPPORTED)) {
            return [];
        }
        preg_match_all('/\[(\d+)\]/', $reply, $m);
        $cited = [];
        foreach (array_unique(array_map('intval', $m[1])) as $n) {
            if (! isset($passages[$n - 1])) {
                return [];
            }
            $cited[$n] = $passages[$n - 1];
        }
        ksort($cited);

        return $cited;
    }

    /** @param array<int,array> $cited  citation number => passage */
    private function sources(array $cited): array
    {
        $out = [];
        foreach ($cited as $n => $p) {
            $out[] = [
                'slug' => ChatbotService::slugFromUrl($p['url']), 'title' => $p['title'], 'identifier' => $p['identifier'],
                'url' => $p['url'], 'ref' => '[' . $n . ']', 'kind' => 'passage', 'object_id' => $p['object_id'],
                'digital_object_id' => $p['digital_object_id'], 'page' => $p['page'],
                'page_label' => $p['page'] !== null ? __('page :page', ['page' => $p['page']]) : null,
            ];
        }

        return $out;
    }

    /** The honest "not supported" reply plus the closest records, each once. @return array{0:string,1:array} */
    private function closestRecords(array $passages): array
    {
        $records = [];
        foreach ($passages as $p) {
            $records[$p['object_id']] ??= [
                'slug' => ChatbotService::slugFromUrl($p['url']), 'title' => $p['title'], 'identifier' => $p['identifier'],
                'url' => $p['url'], 'ref' => '', 'kind' => 'closest_record', 'object_id' => $p['object_id'],
            ];
        }
        $records = array_values($records);
        $list = array_map(fn ($r, $i) => ($i + 1) . '. ' . $r['title'] . ($r['identifier'] !== '' ? ' (' . $r['identifier'] . ')' : ''), $records, array_keys($records));
        $reply = 'I could not find a passage in the collection that answers this question. The closest records are:' . "\n" . implode("\n", $list);

        return [$reply, $records];
    }
}
