<?php

/**
 * heratio#1852 - one machine translation with names protected and every
 * failure reported in plain words. Nothing here ever falls back to English:
 * an unsupported pair or an empty answer comes back as ok=false with the
 * reason, and the caller shows it.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

class ShieldedTranslator
{
    public function __construct(private TranslationEngine $engine, private NameShield $shield)
    {
    }

    public function shield(): NameShield
    {
        return $this->shield;
    }

    /** Why source -> target cannot be translated, or null. */
    public function pairProblem(string $source, string $target): ?string
    {
        $reason = $this->engine->unsupportedReason(LanguageLabel::base($source), LanguageLabel::base($target));

        return $reason === null ? null : __('Translation from :from to :to is not available: :reason', [
            'from' => LanguageLabel::of($source), 'to' => LanguageLabel::of($target), 'reason' => $reason,
        ]);
    }

    /**
     * @param  list<string>  $names  names to keep as written
     * @return array{ok:bool,text:?string,reason:?string,protected:int,lost:int}
     */
    public function translate(string $text, string $source, string $target, array $names = []): array
    {
        $source = LanguageLabel::base($source);
        $target = LanguageLabel::base($target);
        if ($source === $target || trim($text) === '') {
            return ['ok' => true, 'text' => $text, 'reason' => null, 'protected' => 0, 'lost' => 0];
        }
        if (($problem = $this->pairProblem($source, $target)) !== null) {
            return ['ok' => false, 'text' => null, 'reason' => $problem, 'protected' => 0, 'lost' => 0];
        }

        [$masked, $map] = $this->shield->shield($text, $names);
        // Nothing left to translate once the names are set aside: keep it as written.
        if (trim((string) preg_replace('/\[\[\d+\]\]|[\s\p{P}]/u', '', $masked)) === '') {
            return ['ok' => true, 'text' => $text, 'reason' => null, 'protected' => count($map), 'lost' => 0];
        }

        $out = $this->engine->translate($masked, $target, $source);
        if ($out === null) {
            return ['ok' => false, 'text' => null, 'protected' => count($map), 'lost' => 0, 'reason' => __('The translation service returned no text for :from to :to.', [
                'from' => LanguageLabel::of($source), 'to' => LanguageLabel::of($target),
            ])];
        }
        [$restored, $lost] = $this->shield->restore($out, $map);

        return ['ok' => true, 'text' => $restored, 'reason' => null, 'protected' => count($map), 'lost' => $lost];
    }
}
