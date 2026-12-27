<?php

/**
 * heratio#1862 - the MicroPasts Cultural Sensitivity Auditor guideline format.
 *
 * A port of validateGuidelines(), parseGuidelinesCsv() and the two serialisers
 * in micropasts/cultural-sensitivity-auditor src/guidelines/schema.js (MIT), so
 * a guideline list moves between that tool and Heratio unchanged. The pack keys
 * Heratio adds (code, market, language, authors, license, source, attribution)
 * are ones the MicroPasts tool ignores.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

class GuidelineFormat
{
    public const SEVERITIES = ['high', 'medium', 'low'];

    public const CSV_HEADERS = ['id', 'term', 'pattern', 'isRegex', 'category', 'severity', 'explanation', 'alternatives', 'citation', 'exemptInQuotes'];

    /** Pack keys Heratio keeps beside the MicroPasts ones. */
    public const PACK_KEYS = ['code', 'market', 'language', 'authors', 'license', 'source', 'attribution'];

    /**
     * Validate and normalise a decoded guideline file (an object with rules, or
     * a bare array of rules).
     *
     * @return array{valid:bool,errors:list<string>,warnings:list<string>,normalized:?array}
     */
    public function validate(mixed $input): array
    {
        if (! is_array($input)) {
            return $this->fail(['Guidelines must be a JSON object or an array of rule objects.']);
        }
        $raw = array_is_list($input) ? ['name' => 'Custom Guidelines', 'rules' => $input] : $input;
        if (! isset($raw['rules']) || ! is_array($raw['rules']) || ! array_is_list($raw['rules'])) {
            return $this->fail(['Guidelines object must contain a "rules" array.']);
        }

        $categories = is_array($raw['categories'] ?? null) ? array_map('strval', $raw['categories']) : [];
        $errors = [];
        $warnings = [];
        $seen = [];
        $rules = [];
        foreach ($raw['rules'] as $i => $rule) {
            $r = $this->normaliseRule($rule, $i, $seen, $categories, $errors, $warnings);
            if ($r !== null) {
                $rules[] = $r;
            }
        }
        if ($errors) {
            return $this->fail($errors, $warnings);
        }

        $pack = [
            'name' => $this->str($raw['name'] ?? '') ?: 'Institutional Guidelines',
            'version' => $this->str($raw['version'] ?? '') ?: '1.0.0',
            'description' => $this->str($raw['description'] ?? ''),
        ];
        foreach (self::PACK_KEYS as $k) {
            if (array_key_exists($k, $raw)) {
                $pack[$k] = $this->str($raw[$k]);
            }
        }
        $pack['categories'] = $categories;
        $pack['rules'] = $rules;

        return ['valid' => true, 'errors' => [], 'warnings' => $warnings, 'normalized' => $pack];
    }

    /**
     * @param  array<string,bool>  $seen
     * @param  array<string,string>  $categories
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private function normaliseRule(mixed $rule, int $i, array &$seen, array &$categories, array &$errors, array &$warnings): ?array
    {
        $label = 'Rule #'.($i + 1);
        if (! is_array($rule)) {
            $errors[] = $label.': must be an object.';

            return null;
        }
        $term = $this->str($rule['term'] ?? '');
        $pattern = $this->str($rule['pattern'] ?? '');
        if ($term === '' && $pattern === '') {
            $errors[] = $label.': requires a non-empty "term" or "pattern".';

            return null;
        }
        $isRegex = (bool) ($rule['isRegex'] ?? false);
        if ($isRegex && $pattern !== '' && RuleEngine::compile($pattern, true, (bool) ($rule['caseSensitive'] ?? false)) === null) {
            $errors[] = $label.' ("'.($term ?: $pattern).'"): invalid regular expression.';

            return null;
        }

        $id = $this->str($rule['id'] ?? '') ?: 'rule-'.($i + 1);
        if (isset($seen[$id])) {
            $warnings[] = $label.': duplicate id "'.$id.'" was renamed to "'.$id.'-'.($i + 1).'".';
            $id .= '-'.($i + 1);
        }
        $seen[$id] = true;

        $severity = strtolower($this->str($rule['severity'] ?? '')) ?: 'medium';
        if (! in_array($severity, self::SEVERITIES, true)) {
            $warnings[] = $label.' ("'.$id.'"): unknown severity "'.$severity.'", defaulted to "medium".';
            $severity = 'medium';
        }
        $category = $this->str($rule['category'] ?? '') ?: 'custom';
        if (! isset($categories[$category]) && $category !== 'custom') {
            $categories[$category] = ucwords(str_replace(['-', '_'], ' ', $category));
        }

        $contexts = array_values(array_filter((array) ($rule['exemptContexts'] ?? []), fn ($c) => is_string($c) && trim($c) !== ''));
        foreach ($contexts as $ctx) {
            if (RuleEngine::compile($ctx, true, false) === null) {
                $errors[] = $label.' ("'.$id.'"): invalid exemptContexts regex "'.$ctx.'".';

                return null;
            }
        }

        return [
            'id' => $id,
            'term' => $term ?: $pattern,
            'pattern' => $pattern ?: $term,
            'isRegex' => $isRegex,
            'caseSensitive' => (bool) ($rule['caseSensitive'] ?? false),
            'category' => $category,
            'severity' => $severity,
            'explanation' => $this->str($rule['explanation'] ?? ''),
            'alternatives' => $this->list($rule['alternatives'] ?? []),
            'citation' => $this->str($rule['citation'] ?? ''),
            'exemptInQuotes' => ($rule['exemptInQuotes'] ?? true) !== false,
            'exemptContexts' => $contexts,
        ];
    }

    /** Parse a CSV guideline table (MicroPasts headers, any case). */
    public function parseCsv(string $csv): array
    {
        if (trim($csv) === '') {
            return $this->fail(['CSV guidelines input is empty.']);
        }
        $rows = [];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $csv);
        rewind($fh);
        while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            if (array_filter($row, fn ($c) => trim((string) $c) !== '')) {
                $rows[] = $row;
            }
        }
        fclose($fh);
        if (count($rows) < 2) {
            return $this->fail(['CSV guidelines must include a header row and at least one rule row.']);
        }
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $rules = [];
        foreach ($rows as $i => $row) {
            $o = [];
            foreach ($headers as $j => $h) {
                $o[$h] = $this->unsanitise(trim((string) ($row[$j] ?? '')));
            }
            $true = fn (string ...$keys) => (bool) array_filter($keys, fn ($k) => ($o[$k] ?? '') === 'true');
            $rules[] = [
                'id' => ($o['id'] ?? '') ?: 'csv-rule-'.($i + 1),
                'term' => ($o['term'] ?? '') ?: ($o['pattern'] ?? ''),
                'pattern' => ($o['pattern'] ?? '') ?: ($o['term'] ?? ''),
                'isRegex' => $true('isregex', 'is_regex', 'regex'),
                'caseSensitive' => $true('casesensitive', 'case_sensitive'),
                'category' => ($o['category'] ?? '') ?: 'custom',
                'severity' => ($o['severity'] ?? '') ?: 'medium',
                'explanation' => $o['explanation'] ?? '',
                'alternatives' => $o['alternatives'] ?? '',
                'citation' => $o['citation'] ?? '',
                'exemptInQuotes' => ($o['exemptinquotes'] ?? '') !== 'false' && ($o['exempt_in_quotes'] ?? '') !== 'false',
            ];
        }

        return $this->validate(['name' => 'Imported CSV Guidelines', 'version' => '1.0.0', 'rules' => $rules]);
    }

    public function toJson(array $pack): string
    {
        return json_encode($pack, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }

    public function toCsv(array $pack): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, self::CSV_HEADERS, ',', '"', '');
        foreach ($pack['rules'] ?? [] as $r) {
            fputcsv($fh, array_map(fn ($v) => $this->sanitise((string) $v), [
                $r['id'], $r['term'], $r['pattern'], $r['isRegex'] ? 'true' : 'false', $r['category'], $r['severity'],
                $r['explanation'], implode('; ', $r['alternatives'] ?? []), $r['citation'], ($r['exemptInQuotes'] ?? true) === false ? 'false' : 'true',
            ]), ',', '"', '');
        }
        rewind($fh);
        $out = (string) stream_get_contents($fh);
        fclose($fh);

        return $out;
    }

    /** Spreadsheet formula guard on export, as the MicroPasts sanitizeCsvCell does. */
    private function sanitise(string $v): string
    {
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    private function unsanitise(string $v): string
    {
        return strlen($v) > 1 && $v[0] === "'" && in_array($v[1], ['=', '+', '-', '@'], true) ? substr($v, 1) : $v;
    }

    /** @return list<string> */
    private function list(mixed $v): array
    {
        $items = is_array($v) ? $v : (is_string($v) ? preg_split('/[;|]/', $v) : []);

        return array_values(array_filter(array_map(fn ($a) => trim((string) $a), $items), fn ($a) => $a !== ''));
    }

    private function str(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function fail(array $errors, array $warnings = []): array
    {
        return ['valid' => false, 'errors' => $errors, 'warnings' => $warnings, 'normalized' => null];
    }
}
