<?php

/**
 * heratio#1852 - the machine translator behind cross-language search and
 * reviewed translations. The live binding is GatewayTranslationEngine (the
 * AHG AI gateway through LlmService::translate); tests bind a fake so no
 * test ever calls the network.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

interface TranslationEngine
{
    /** Translated text, or null when the service returned nothing. */
    public function translate(string $text, string $target, string $source): ?string;

    /**
     * Why this language pair cannot be translated, in plain words, or null
     * when it can (or when the service cannot say, so the call is tried).
     */
    public function unsupportedReason(string $source, string $target): ?string;
}
