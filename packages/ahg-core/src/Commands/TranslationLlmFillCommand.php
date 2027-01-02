<?php

/**
 * ahg:translation-llm-fill - fill missing UI strings for a locale through the
 * AI gateway's LLM chat route (heratio#1510, #1416, #1419).
 *
 * The gateway's /ai/v1/translate route only serves en/af and a generic "bnt"
 * model (#1419), so ahg:translation-mt-batch cannot reach most locales. This
 * uses the route the Arabic fill used (qwen3.6:27b through
 * /ai/v1/ollama/api/chat): batches of 40 strings, JSON out, no thinking,
 * temperature 0.1, an archives/libraries/museums/galleries system prompt.
 *
 * A translation is written only when it is non-empty, keeps exactly the
 * source's placeholders (%1%, %s/%d, %{name}, :name, {{ var }}, HTML tags,
 * entities), is in the target script, and carries no stray English. Anything
 * else keeps the English fallback. Only missing keys and English stubs
 * (value == key) are filled; existing translations are never overwritten.
 * Progress is checkpointed every 10 batches so a run can resume, and the
 * locale is flagged machine-translated in lang/_meta.json for native-speaker
 * review (#1445).
 *
 * Afrikaans is refused: per #1410 the LLM must not seed af (use
 * ahg:translation-mt-batch af, which goes to the gateway's NLLB/opus model).
 * --allow-seed=af lifts that for a deliberate run, e.g. a sample into a
 * --lang-dir staging copy that is read before anything reaches lang/.
 *
 * The site shows ui_string over the lang file, so a key with its own non-stub
 * ui_string text, or one a person signed off (an approved ui_string_change, a
 * ui_string_review row), is not sent. The fill writes files only; stale
 * ui_string rows are cleared by ahg:translation-db-reconcile on each install.
 * Locales are taken af first, then the other South African languages the
 * gateway serves, then the rest (--keep-order turns that off).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgCore\Commands;

use AhgCore\Services\UiCoverageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TranslationLlmFillCommand extends Command
{
    protected $signature = 'ahg:translation-llm-fill
        {locales : Comma-separated locale codes, filled in that order}
        {--model=qwen3.6:27b : Gateway model}
        {--batch=40 : Strings per model call}
        {--limit=0 : Stop a locale after this many accepted strings (0 = all)}
        {--until= : Stop the whole run at this time on the host clock, HH:MM (an overnight window may cross midnight)}
        {--pause=0 : Seconds to wait after each batch, so a call for another model queued meanwhile gets the GPU first}
        {--yield-to= : Comma-separated gateway models with priority on the GPU: before each batch, wait while any of them is loaded or was seen loaded within --yield-grace seconds}
        {--yield-grace=180 : Seconds a priority model counts as active after it was last seen loaded}
        {--node= : Gateway node (name or IP) every model call is pinned to via X-AHG-Node; no failover, so the fill never spills onto another node}
        {--lang-dir= : Read and write the locale files and _meta.json in this directory instead of lang/ (a staging copy); en.json is read from it when present}
        {--allow-seed= : Comma-separated locales to fill although they are normally refused (af), e.g. for a sample into --lang-dir}
        {--keep-order : Fill in the order given; by default af goes first, then the other South African languages the gateway serves, then the rest}
        {--dry-run : Count what would be translated; call nothing, write nothing}';

    protected $description = 'Fill missing UI strings for one or more locales through the AI gateway LLM route, with placeholder and script checks';

    /** Seconds between /api/ps checks while a priority model holds the GPU. */
    private const YIELD_CHECK = 30;

    /** Locale prefix => regex for a character of its script. Latin-script locales are absent. */
    private const SCRIPTS = [
        'ar' => '\p{Arabic}', 'fa' => '\p{Arabic}', 'ur' => '\p{Arabic}', 'he' => '\p{Hebrew}',
        'zh' => '\p{Han}', 'ja' => '[\p{Han}\p{Hiragana}\p{Katakana}]', 'ko' => '\p{Hangul}',
        'th' => '\p{Thai}', 'ka' => '\p{Georgian}', 'ta' => '\p{Tamil}', 'el' => '\p{Greek}',
        'ru' => '\p{Cyrillic}', 'uk' => '\p{Cyrillic}', 'mk' => '\p{Cyrillic}', 'sr' => '\p{Cyrillic}',
        'am' => '\p{Ethiopic}',
    ];

    /** Locales the LLM must not seed (see the class comment). */
    private const REFUSED = ['af', 'en'];

    private ?int $deadline = null;

    private string $currentLocale = '';

    /** Script names for the prompt, so the model writes the script the locale file uses (sr is Cyrillic). */
    private const SCRIPT_NAMES = [
        'ar' => 'Arabic', 'fa' => 'Perso-Arabic', 'ur' => 'Urdu (Arabic)', 'he' => 'Hebrew', 'zh' => 'Simplified Chinese',
        'ja' => 'Japanese', 'ko' => 'Hangul', 'th' => 'Thai', 'ka' => 'Georgian', 'ta' => 'Tamil', 'el' => 'Greek',
        'ru' => 'Cyrillic', 'uk' => 'Cyrillic', 'mk' => 'Cyrillic', 'sr' => 'Serbian Cyrillic', 'am' => 'Ethiopic (Ge\'ez)',
    ];

    /** Seconds to wait before each retry of a batch the gateway did not answer. */
    private const RETRY_WAITS = [30, 120, 300];

    private const MAX_FAILED_IN_A_ROW = 5;

    /** Rejections after which a string is no longer sent (it keeps the English fallback). */
    public const MAX_REJECTIONS = 3;

    private int $failedInARow = 0;

    private bool $stopRun = false;

    /** When a --yield-to model was last seen loaded (unix time). */
    private ?int $prioritySeenAt = null;

    /** Last expires_at seen per priority model in /api/ps; a change means it served a request. */
    private array $priorityExpiry = [];

    public function handle(): int
    {
        if ($until = $this->option('until')) {
            if (! preg_match('/^(\d{1,2}):(\d{2})$/', $until, $m)) {
                $this->error('--until must be HH:MM');

                return self::FAILURE;
            }
            // The host's local time (cron and the operator's clock), not the
            // application timezone, which may be UTC: 06:00 means 06:00 here.
            $local = now($this->hostTz());
            $t = $local->copy()->setTime((int) $m[1], (int) $m[2]);
            $this->deadline = ($t->lessThanOrEqualTo($local) ? $t->addDay() : $t)->getTimestamp();
        }

        $source = json_decode((string) file_get_contents(is_file($this->langPath('en.json')) ? $this->langPath('en.json') : base_path('lang/en.json')), true) ?: [];
        $locales = array_values(array_filter(array_map('trim', explode(',', (string) $this->argument('locales')))));
        if (! $this->option('keep-order')) {
            $locales = UiCoverageService::priorityOrder($locales, fn (string $l) => $this->gatewayServes($l));
        }
        $allowed = array_filter(array_map('trim', explode(',', (string) $this->option('allow-seed'))));
        foreach ($locales as $locale) {
            if (in_array($locale, self::REFUSED, true) && ($locale === 'en' || ! in_array($locale, $allowed, true))) {
                $this->warn("{$locale}: skipped (the LLM must not seed this locale; see heratio#1410).");

                continue;
            }
            if ($this->pastDeadline()) {
                $this->info('Stop time reached.');
                break;
            }
            if ($this->stopRun) {
                break;
            }
            $this->fillLocale($locale, $source);
        }

        return self::SUCCESS;
    }

    /** The host's timezone (cron and the operator's clock), not the application's, which may be UTC. */
    private function hostTz(): string
    {
        return getenv('TZ') ?: (trim((string) @file_get_contents('/etc/timezone')) ?: config('app.timezone'));
    }

    /** A file in the locale directory: lang/, or --lang-dir. */
    private function langPath(string $file): string
    {
        $dir = trim((string) $this->option('lang-dir'));

        return ($dir !== '' ? rtrim($dir, '/') : base_path('lang')).'/'.$file;
    }

    /**
     * Whether the gateway's translate route lists a real model for the locale
     * (heratio#1419): decides where a South African language sits in the
     * order. An unreadable list counts as served (TranslationLanguages' rule),
     * so a gateway hiccup only changes the order, never what is filled.
     */
    private function gatewayServes(string $locale): bool
    {
        if (! class_exists(\AhgAiServices\Support\TranslationLanguages::class)) {
            return false;
        }

        return \AhgAiServices\Support\TranslationLanguages::gatewaySupports($locale, null, $this->gatewayKey());
    }

    private function fillLocale(string $locale, array $source): void
    {
        $path = $this->langPath("{$locale}.json");
        $target = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        // Strings the model already handed back unchanged (paths, codes, words
        // spelt the same in both languages): the English fallback is right for
        // them, so they are not sent again.
        $same = array_flip($this->meta()['locales'][$locale]['mt_same_as_source'] ?? []);
        // Strings the checks have rejected MAX_REJECTIONS times keep the English
        // fallback; re-sending them every night only spends GPU time.
        $rejections = $this->meta()['locales'][$locale]['mt_rejections'] ?? [];
        // Reviewed and held strings (heratio#1445) are never refilled.
        $locked = \AhgCore\Services\UiStringReviewService::lockedKeys($locale);
        // The site shows ui_string over the file (DbAwareLoader). A key with its
        // own ui_string text is already translated where it is seen, and a key
        // a person signed off there is never refilled (heratio#1416).
        $coverage = new UiCoverageService;
        $db = $coverage->dbMap($locale);
        $locked += $coverage->protectedKeys($locale, $db);
        $todo = array_values(array_filter(array_keys($source), fn ($k) => preg_match('/\p{L}.*\p{L}/u', (string) $k)
            && (! isset($target[$k]) || $target[$k] === $k) && (! isset($db[$k]) || $db[$k] === $k)
            && ! isset($same[$k]) && ! isset($locked[$k])
            && ($rejections[$k] ?? 0) < self::MAX_REJECTIONS));
        $this->info("{$locale}: ".count($todo).' string(s) to fill');
        if ($this->option('dry-run') || ! $todo) {
            return;
        }

        $this->currentLocale = $locale;
        $name = (class_exists(\Locale::class) ? \Locale::getDisplayName(str_replace('@valencia', '', $locale), 'en') : '') ?: $locale;
        if ($locale === 'ca@valencia') {
            $name = 'Valencian (Catalan as written in Valencia)';
        }
        $limit = (int) $this->option('limit');
        $ok = $rejected = $batches = $untried = 0;
        $newSame = [];
        $newRejected = [];
        foreach (array_chunk($todo, max(1, (int) $this->option('batch'))) as $n => $chunk) {
            if ($n > 0 && ($pause = (int) $this->option('pause')) > 0) {
                sleep($pause);
            }
            $this->waitForPriorityModels();
            if ($this->pastDeadline() || $this->stopRun || ($limit && $ok >= $limit)) {
                break;
            }
            $reply = $this->translateBatch($chunk, $name);
            for ($try = 0; $reply === null && $try < count(self::RETRY_WAITS) && ! $this->pastDeadline(); $try++) {
                sleep(self::RETRY_WAITS[$try]);
                $reply = $this->translateBatch($chunk, $name);
            }
            if ($reply === null) {
                // The gateway did not answer: the batch is untried, not rejected,
                // and the next run picks it up. Several in a row means the node is
                // busy or down; stop rather than run through the queue unanswered.
                $untried += count($chunk);
                if (++$this->failedInARow >= self::MAX_FAILED_IN_A_ROW) {
                    $this->stopRun = true;
                    $this->warn("  {$locale}: the gateway failed ".self::MAX_FAILED_IN_A_ROW.' batches in a row; stopping this run.');
                    break;
                }

                continue;
            }
            $this->failedInARow = 0;
            foreach ($chunk as $i => $en) {
                $out = $reply['s'.$i] ?? $reply[$en] ?? null;
                if (is_string($out) && trim($out) === $en) {
                    $newSame[] = $en;
                } elseif (is_string($out) && $this->acceptable($en, trim($out), $locale)) {
                    $target[$en] = self::plainDashes(trim($out));
                    $ok++;
                } else {
                    $rejected++;
                    $newRejected[$en] = ($newRejected[$en] ?? 0) + 1;
                }
            }
            if (++$batches % 10 === 0) {
                $this->save($path, $target);
                $this->line("  {$locale}: {$ok} accepted, {$rejected} kept English (checkpoint)");
            }
        }
        $this->save($path, $target);
        $this->recordMeta($locale, $ok, $newSame, $newRejected);
        $this->info("{$locale}: {$ok} accepted, ".count($newSame)." same as English, {$rejected} rejected (kept English), {$untried} untried (gateway did not answer)");
    }

    /**
     * Give the GPU to the --yield-to models (16 Oct 2026: eDerma's qwen2.5vl:7b has
     * priority). A 27B model kept busy back to back is never idle, so Ollama cannot
     * load a second model beside it and the other caller's requests time out.
     * Waits while a priority model is in use, or was in use within --yield-grace
     * seconds, until the stop time. "In use" means its expires_at moved since the
     * last check: Ollama pushes it forward on every request. Merely loaded is not
     * enough - an idle model kept loaded by keep_alive held the whole run on
     * 16 Oct; Ollama unloads an idle model when the next one needs the memory.
     */
    private function waitForPriorityModels(): void
    {
        $models = array_filter(array_map('trim', explode(',', (string) $this->option('yield-to'))));
        if (! $models) {
            return;
        }
        $grace = max(0, (int) $this->option('yield-grace'));
        $waited = 0;
        while (! $this->pastDeadline()) {
            if ($this->priorityModelInUse($models)) {
                $this->prioritySeenAt = time();
            }
            if ($this->prioritySeenAt === null || time() - $this->prioritySeenAt >= $grace) {
                break;
            }
            sleep(self::YIELD_CHECK);
            $waited += self::YIELD_CHECK;
        }
        if ($waited > 0) {
            $this->line(sprintf('  %s %s: waited %ds for %s', now($this->hostTz())->format('H:i'), $this->currentLocale, $waited, implode(', ', $models)));
        }
    }

    /**
     * ponytail: an unreadable /api/ps counts as "not loaded" so a gateway hiccup
     * cannot stall the night; the batch call's own retries cover a real outage.
     */
    private function priorityModelInUse(array $models): bool
    {
        try {
            $resp = Http::withToken((string) $this->gatewayKey())->timeout(20)->get(\AhgCore\Support\AiGateway::url('ollama/api/ps'));
        } catch (\Throwable) {
            return false;
        }
        $inUse = false;
        $seen = [];
        foreach ((array) ($resp->successful() ? $resp->json('models') : []) as $m) {
            $name = $m['name'] ?? '';
            if (! in_array($name, $models, true)) {
                continue;
            }
            $seen[$name] = true;
            $expiry = (string) ($m['expires_at'] ?? '');
            // First sight counts as in use, so a model that just loaded for a call gets
            // one check interval; after that only a moved expiry keeps the wait going.
            if (! array_key_exists($name, $this->priorityExpiry) || $this->priorityExpiry[$name] !== $expiry) {
                $inUse = true;
            }
            $this->priorityExpiry[$name] = $expiry;
        }
        // A model that unloaded is forgotten, so its next load is seen as new use.
        $this->priorityExpiry = array_intersect_key($this->priorityExpiry, $seen);

        return $inUse;
    }

    /** @return array<string, string>|null null when the gateway did not answer */
    private function translateBatch(array $chunk, string $language): ?array
    {
        $items = [];
        foreach ($chunk as $i => $en) {
            $items['s'.$i] = $en;
        }
        $script = self::SCRIPT_NAMES[explode('_', explode('@', $this->currentLocale)[0])[0]] ?? null;
        $system = "You translate the user interface of an archival management system used by archives, libraries, museums and galleries into {$language}"
            .($script ? ", written in the {$script} script" : '').'. '
            .'Use the terms archivists and librarians use in that language. Keep every placeholder exactly as written: %1%, %2%, %s, %d, %{name}, :name, {{ var }}, HTML tags and entities. '
            .'Keep acronyms and standard names (ISAD(G), ISAAR, EAD, OAI-PMH, IIIF, RiC, CSV, PDF, URL, API, ICIP) unchanged. Do not add explanations. '
            .'Reply with a JSON object mapping each id to its translation, with the same ids.';
        try {
            $node = trim((string) $this->option('node'));
            $resp = Http::withToken((string) $this->gatewayKey())->withHeaders($node !== '' ? ['X-AHG-Node' => $node] : [])->timeout(600)->post(\AhgCore\Support\AiGateway::url('ollama/api/chat'), [
                'model' => (string) $this->option('model'), 'stream' => false, 'format' => 'json', 'think' => false,
                'options' => ['temperature' => 0.1],
                'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => json_encode($items, JSON_UNESCAPED_UNICODE)]],
            ]);
            if (! $resp->successful()) {
                $this->warn('  gateway answered '.$resp->status().': '.mb_substr($resp->body(), 0, 160));

                return null;
            }
            $data = json_decode((string) $resp->json('message.content', ''), true);

            // An answer that is not a JSON object counts as answered-but-unusable.
            return is_array($data) ? array_filter($data, 'is_string') : [];
        } catch (\Throwable $e) {
            $this->warn('  gateway call failed: '.$e->getMessage());

            return null;
        }
    }

    /** The acceptance rules from heratio#1510. */
    public function acceptable(string $en, string $out, string $locale): bool
    {
        if ($out === '' || mb_strlen($out) > max(40, mb_strlen($en) * 4)) {
            return false;
        }
        if (self::placeholders($en) !== self::placeholders($out)) {
            return false;
        }
        if (self::foreignLetters($en, $out, $locale) !== '') {
            return false;
        }
        $script = self::SCRIPTS[explode('_', explode('@', $locale)[0])[0]] ?? null;
        $plain = (string) preg_replace('/%\d+%|%[sd]|%\{\w+\}|:[a-z_]+|\{\{.*?\}\}|<[^>]+>|&\w+;/u', ' ', $out);
        if ($script !== null) {
            if (! preg_match('/'.$script.'/u', $plain)) {
                return false;
            }
            // Latin letters glued to the target script, or English words the source does not have.
            if (preg_match('/[A-Za-z]'.$script.'|'.$script.'[A-Za-z]/u', $plain)) {
                return false;
            }
            preg_match_all('/[A-Za-z]{3,}/', $plain, $latin);
            foreach ($latin[0] as $w) {
                // A lowercase English word is leftover English; a name or an
                // acronym may stay, but only one the source has.
                if ($w === strtolower($w) || strpos($en, $w) === false) {
                    return false;
                }
            }
        } elseif (mb_strtolower($out) === mb_strtolower($en) && preg_match('/[a-z]{4,}/', $en)) {
            return false;   // Latin script: an unchanged English string is no translation
        }

        return true;
    }

    /**
     * Letters from a script that is neither the locale's own nor Latin, and
     * not in the English source: the model slipping into Chinese, Arabic or
     * Cyrillic partway through a string ("الإشراف وال出处", "pri优оритет").
     * Korean may keep hanja in brackets after a word, as in "보고(報告)".
     * Empty when the string is clean.
     */
    public static function foreignLetters(string $en, string $out, string $locale): string
    {
        $script = self::SCRIPTS[explode('_', explode('@', $locale)[0])[0]] ?? null;
        if (str_starts_with($locale, 'ko')) {
            $out = (string) preg_replace('/\(\p{Han}+\)/u', '', $out);
        }
        preg_match_all('/\p{L}/u', $out, $m);
        $bad = array_filter(array_unique($m[0]), fn ($c) => ! preg_match('/\p{Latin}/u', $c)
            && ! ($script !== null && preg_match('/'.$script.'/u', $c)) && mb_strpos($en, $c) === false);

        return implode('', $bad);
    }

    /** House style: plain hyphens, never em or en dashes. */
    public static function plainDashes(string $s): string
    {
        return strtr($s, ["\u{2014}" => '-', "\u{2013}" => '-', "\u{2015}" => '-']);
    }

    /** @return list<string> sorted placeholder multiset */
    public static function placeholders(string $s): array
    {
        preg_match_all('/%\d+%|%[sd]|%\{\w+\}|(?<![\w:]):[a-z_]+\b|\{\{.*?\}\}|<\/?[a-zA-Z][^>]*>|&[a-zA-Z]+;|&#\d+;/u', $s, $m);
        $p = array_map(fn ($t) => preg_replace('/\s+/', '', $t), $m[0]);
        sort($p);

        return $p;
    }

    private function save(string $path, array $target): void
    {
        $json = json_encode($target, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
        $tmp = $path.'.tmp';
        file_put_contents($tmp, $json);
        rename($tmp, $path);   // atomic: a release taken mid-run never sees half a file
    }

    private function meta(): array
    {
        return json_decode((string) @file_get_contents($this->langPath('_meta.json')), true) ?: ['locales' => []];
    }

    private function recordMeta(string $locale, int $ok, array $same = [], array $rejected = []): void
    {
        if ($ok === 0 && $same === [] && $rejected === []) {
            return;
        }
        $path = $this->langPath('_meta.json');
        $meta = $this->meta();
        $entry = $meta['locales'][$locale] ?? [];
        if ($same) {
            $entry['mt_same_as_source'] = array_values(array_unique(array_merge($entry['mt_same_as_source'] ?? [], $same)));
        }
        if ($rejected) {
            $counts = $entry['mt_rejections'] ?? [];
            foreach ($rejected as $key => $n) {
                $counts[$key] = ($counts[$key] ?? 0) + $n;
            }
            $entry['mt_rejections'] = $counts;
        }
        if ($ok === 0) {
            $meta['locales'][$locale] = $entry;
            $this->save($path, $meta);

            return;
        }
        $entry['mt_batch_last_run'] = date('Y-m-d');
        $entry['mt_batch_count'] = (int) ($entry['mt_batch_count'] ?? 0) + $ok;
        $entry['mt_batch_model'] = $this->option('model').' via gateway /ai/v1/ollama/api/chat (ahg:translation-llm-fill)';
        $entry['review_required'] = 'native-speaker review required before production';
        $meta['locales'][$locale] = $entry;
        $this->save($path, $meta);
    }

    private function pastDeadline(): bool
    {
        return $this->deadline !== null && time() >= $this->deadline;
    }

    private function gatewayKey(): ?string
    {
        if (class_exists(\AhgAiServices\Support\AiServicesSettings::class)) {
            return \AhgAiServices\Support\AiServicesSettings::gatewayKey();
        }

        return DB::table('ahg_ai_settings')->where('feature', 'general')->where('setting_key', 'api_key')->value('setting_value');
    }
}
