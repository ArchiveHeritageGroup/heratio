<?php

/**
 * heratio#1862 - deterministic term scan, no AI.
 *
 * A port of scanText() in micropasts/cultural-sensitivity-auditor
 * src/rule-engine.js (MIT). A rule matches its term or pattern; a match is
 * exempt (not flagged) when it sits inside quotation marks (a quoted historical
 * title, inscription or citation - unless the rule turns that off), follows
 * "formerly known as", "historically referred to as", "originally titled" and
 * the like, is followed by [sic], matches one of the rule's own exempt
 * contexts, or sits inside HTML tag markup. Overlapping matches keep the
 * stronger one.
 *
 * Offsets are byte offsets into the UTF-8 text.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

class RuleEngine
{
    private const RANK = ['high' => 3, 'medium' => 2, 'low' => 1];

    private const META_CITATION = '/\b(?:historically\s+(?:known|referred\s+to|catalogued|cataloged|described|titled|inscribed|labelled|labeled)\s+as|formerly\s+(?:known|called|titled)(?:\s+as)?|original(?:ly)?\s+(?:titled|inscribed|captioned|labelled|labeled)\s*:?|the\s+(?:outdated|historical|archival|offensive|derogatory)\s+term)\s*["\'\x{201C}\x{2018}]?\s*$/iu';

    /** Compile a rule pattern (or plain term) into a PCRE pattern; null if invalid. */
    public static function compile(string $pattern, bool $isRegex, bool $caseSensitive): ?string
    {
        $raw = trim($pattern);
        if ($raw === '') {
            return null;
        }
        $body = $isRegex ? str_replace('~', '\~', $raw) : '\b'.preg_quote($raw, '~').'\b';
        $re = '~'.$body.'~u'.($caseSensitive ? '' : 'i');

        return @preg_match($re, '') === false ? null : $re;
    }

    /**
     * @param  iterable<object|array>  $rules  rows with pattern, is_regex, case_sensitive, severity, exempt_in_quotes, exempt_contexts (JSON or array)
     * @return list<array{rule:object,matched:string,start:int,end:int,exempt:bool,exempt_reason:?string}>
     */
    public function scan(string $text, iterable $rules, bool $includeExempt = false): array
    {
        if ($text === '') {
            return [];
        }
        $quoted = $this->quotedRanges($text);
        $tags = $this->ranges('/<[^>]*>/u', $text);
        $raw = [];
        foreach ($rules as $rule) {
            $rule = (object) $rule;
            $re = self::compile((string) ($rule->pattern ?: $rule->term), (bool) $rule->is_regex, (bool) $rule->case_sensitive);
            if ($re === null || ! preg_match_all($re, $text, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($m[0] as [$matched, $start]) {
                $end = $start + strlen($matched);
                if ($matched === '' || $this->inside($tags, $start, $end, true)) {
                    continue;
                }
                $reason = $this->exemption($text, $start, $end, $quoted, $rule);
                if ($reason !== null && ! $includeExempt) {
                    continue;
                }
                $raw[] = ['rule' => $rule, 'matched' => $matched, 'start' => $start, 'end' => $end, 'exempt' => $reason !== null, 'exempt_reason' => $reason];
            }
        }

        return $this->resolveOverlaps($raw);
    }

    private function exemption(string $text, int $start, int $end, array $quoted, object $rule): ?string
    {
        $before = mb_strcut($text, max(0, $start - 60), $start - max(0, $start - 60), 'UTF-8');
        if (preg_match(self::META_CITATION, $before)) {
            return 'Historical citation or meta-discussion context';
        }
        if (preg_match('/^\s*\[sic\]/iu', mb_strcut($text, $end, 15, 'UTF-8'))) {
            return 'Marked as verbatim transcription with [sic]';
        }
        $from = max(0, $start - 60);
        $window = mb_strcut($text, $from, ($end + 60) - $from, 'UTF-8');
        $contexts = is_string($rule->exempt_contexts ?? null) ? (json_decode($rule->exempt_contexts, true) ?: []) : (array) ($rule->exempt_contexts ?? []);
        foreach ($contexts as $ctx) {
            $re = self::compile((string) $ctx, true, false);
            if ($re !== null && preg_match($re, $window)) {
                return 'Matched rule context exemption';
            }
        }
        if (($rule->exempt_in_quotes ?? true) && $this->inside($quoted, $start, $end)) {
            return 'Inside quoted historical title, inscription, or verbatim citation';
        }

        return null;
    }

    /** @return list<array{0:int,1:int}> */
    private function quotedRanges(string $text): array
    {
        $out = array_merge(
            $this->ranges('/"[^"\n]{1,400}"/u', $text),
            $this->ranges('/\x{201C}[^\x{201D}\n]{1,400}\x{201D}/u', $text),
        );
        foreach (['/(^|[\s(\[\x{2014}\x{2013}-])(\x{2018}[^\x{2019}\n]{2,300}\x{2019})(?=$|[\s.,;:!?)\]}\x{2014}\x{2013}-])/u',
            "/(^|[\\s(\\[\\x{2014}\\x{2013}-])('[^'\\n]{2,300}')(?=$|[\\s.,;:!?)\\]}\\x{2014}\\x{2013}-])/u"] as $re) {
            if (preg_match_all($re, $text, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[2] as [$q, $s]) {
                    $out[] = [$s, $s + strlen($q)];
                }
            }
        }

        return $out;
    }

    /** @return list<array{0:int,1:int}> */
    private function ranges(string $re, string $text): array
    {
        if (! preg_match_all($re, $text, $m, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        return array_map(fn ($x) => [$x[1], $x[1] + strlen($x[0])], $m[0]);
    }

    private function inside(array $ranges, int $start, int $end, bool $overlap = false): bool
    {
        foreach ($ranges as [$s, $e]) {
            if ($overlap ? ($start < $e && $end > $s) : ($start >= $s && $end <= $e)) {
                return true;
            }
        }

        return false;
    }

    private function resolveOverlaps(array $raw): array
    {
        usort($raw, fn ($a, $b) => [$a['start'], $b['end'] - $b['start'], $this->rank($b)] <=> [$b['start'], $a['end'] - $a['start'], $this->rank($a)]);
        $out = [];
        foreach ($raw as $c) {
            $last = count($out) - 1;
            if ($last < 0 || $c['start'] >= $out[$last]['end']) {
                $out[] = $c;
            } elseif ($this->score($c) > $this->score($out[$last])) {
                $out[$last] = $c;
            }
        }

        return $out;
    }

    private function rank(array $m): int
    {
        return self::RANK[$m['rule']->severity ?? 'medium'] ?? 0;
    }

    private function score(array $m): int
    {
        return ($m['exempt'] ? 0 : 10) + $this->rank($m);
    }
}
