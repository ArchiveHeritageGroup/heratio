<?php

/**
 * heratio#1852 - machine translation through the AHG AI gateway.
 *
 * Translation itself is LlmService::translate (gateway MT endpoint, the
 * South African language model path, translation memory, quota). This class
 * adds the one thing cross-language work needs on top: a plain answer when a
 * language pair is not served, instead of an English fallback.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

use AhgAiServices\Services\LlmService;
use AhgAiServices\Support\AiServicesSettings;
use AhgAiServices\Support\TranslationLanguages;
use Illuminate\Support\Facades\Log;

class GatewayTranslationEngine implements TranslationEngine
{
    public function translate(string $text, string $target, string $source): ?string
    {
        if (! class_exists(LlmService::class)) {
            return null;
        }
        try {
            $out = app(LlmService::class)->translate($text, $target, $source);
        } catch (\Throwable $e) {
            Log::info('[ahg-translation] cross-language translate failed: '.$e->getMessage());

            return null;
        }

        return is_string($out) && trim($out) !== '' ? $out : null;
    }

    public function unsupportedReason(string $source, string $target): ?string
    {
        if (! class_exists(LlmService::class) || ! class_exists(AiServicesSettings::class)) {
            return __('Machine translation is not installed on this site.');
        }
        if (! AiServicesSettings::translationEnabled()) {
            return __('Machine translation is switched off in the AI services settings.');
        }
        $endpoint = AiServicesSettings::translationMode() === 'mt' ? AiServicesSettings::mtEndpoint() : null;
        if (! $endpoint) {
            return null; // the language model path: no language list to check, so it is tried
        }
        $key = (string) (app(LlmService::class)->getAiSetting('general', 'api_key', '') ?? '');
        foreach ([$source, $target] as $code) {
            if (! TranslationLanguages::gatewaySupports($code, $endpoint, $key)) {
                return __('The AHG AI gateway has no translator for :lang.', ['lang' => LanguageLabel::of($code)]);
            }
        }

        return null;
    }
}
