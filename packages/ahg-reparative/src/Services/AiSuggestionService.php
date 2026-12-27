<?php

/**
 * heratio#1862 - optional AI suggestion for a reparative match.
 *
 * Off by default (ahg_settings.reparative_ai_enabled). When off, nothing is
 * sent anywhere. When on, a language model reached through the existing
 * LlmService (the AHG AI gateway configuration, never a browser-held key)
 * proposes a revision or a content note; LlmService::completeFull() logs the
 * inference to the receipt chain. The record's AI opt-out (heratio#1803) and a
 * halted 'llm' oversight policy stop the call. The suggestion is only shown to
 * the reviewer: review is required by policy, and when the reviewer uses it the
 * decision is recorded with OversightService::recordDecision().
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;

class AiSuggestionService
{
    public const SETTING = 'reparative_ai_enabled';

    public const SERVICE = 'llm';

    public static function enabled(): bool
    {
        return AhgSettingsService::getBool(self::SETTING, false);
    }

    /** Why a suggestion cannot be asked for this match, or null when it can. */
    public function blocked(object $m): ?string
    {
        if (! self::enabled()) {
            return __('AI suggestions are switched off for reparative description review.');
        }
        $ioId = FieldCatalogue::descriptionId($m->entity_type, (int) $m->entity_id);
        if ($ioId && class_exists(\AhgCore\Services\AiOptOutService::class) && \AhgCore\Services\AiOptOutService::isExcluded($ioId)) {
            return __(\AhgCore\Services\AiOptOutService::MESSAGE);
        }
        if (! class_exists(\AhgAiServices\Services\LlmService::class)) {
            return __('AI services are not installed on this site.');
        }
        if (class_exists(\AhgAiCompliance\Services\OversightService::class) && app(\AhgAiCompliance\Services\OversightService::class)->isHalted(self::SERVICE)) {
            return __('The language model is halted under the AI oversight policy.');
        }

        return null;
    }

    /**
     * @param  string  $kind  revision | note
     * @return array{ok:bool,reason:?string,text:?string}
     */
    public function suggest(object $m, string $kind): array
    {
        if (($why = $this->blocked($m)) !== null) {
            return ['ok' => false, 'reason' => $why, 'text' => null];
        }
        $text = (string) FieldCatalogue::read($m->entity_type, (int) $m->entity_id, $m->culture, $m->field_name);
        $system = 'You help archivists review harmful or outdated language in catalogue descriptions. Keep every fact, name, date and quotation. '
            .'Do not invent information. Answer with the text only.';
        $task = $kind === 'note'
            ? 'Write a short, neutral historical-context note (two or three sentences) for the public record page, explaining why the record keeps the wording "'.$m->matched_text.'".'
            : 'Rewrite the field so it no longer uses the wording "'.$m->matched_text.'" in the cataloguer\'s own voice. Leave quoted titles, inscriptions and citations exactly as they are.';
        $user = $task."\n\nGuideline: ".$m->explanation."\nSuggested alternatives: ".implode('; ', json_decode((string) $m->alternatives, true) ?: [])
            ."\n\nField text:\n".$text;
        try {
            $res = app(\AhgAiServices\Services\LlmService::class)->completeFull($system, $user, null, ['purpose' => 'reparative_description_review', 'data_scope' => 'internal']);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => __('The AI service did not answer: :msg', ['msg' => $e->getMessage()]), 'text' => null];
        }
        $out = trim((string) ($res['text'] ?? ''));
        if (empty($res['success']) || $out === '') {
            return ['ok' => false, 'reason' => (string) ($res['error'] ?? __('The AI service returned nothing.')), 'text' => null];
        }
        DB::table('reparative_match')->where('id', $m->id)->update([
            'ai_suggestion' => json_encode(['kind' => $kind, 'text' => $out], JSON_UNESCAPED_UNICODE),
            'ai_model' => mb_substr((string) ($res['model'] ?? ''), 0, 191) ?: null, 'ai_suggested_at' => now(), 'updated_at' => now(),
        ]);

        return ['ok' => true, 'reason' => null, 'text' => $out];
    }

    /** Record the reviewer's use of a suggestion under the oversight policy. */
    public function recordReview(int $decisionId, bool $edited, ?string $note): void
    {
        if (! class_exists(\AhgAiCompliance\Services\OversightService::class)) {
            return;
        }
        try {
            $row = app(\AhgAiCompliance\Services\OversightService::class)->recordDecision(self::SERVICE, $edited ? 'override' : 'confirm', null, $note);
            DB::table('reparative_decision')->where('id', $decisionId)->update(['ai_review_decision_id' => $row->id]);
        } catch (\Throwable $e) {
            \Log::warning('[reparative] oversight decision not recorded: '.$e->getMessage());
        }
    }
}
