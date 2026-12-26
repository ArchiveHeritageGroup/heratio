<?php

/**
 * ListenService - Service for Heratio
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
 */

namespace AhgAiServices\Services;

use AhgCore\Services\AclService;
use AhgCore\Services\DigitalObjectAccess;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\SettingHelper;
use AhgCore\Services\TermProtocolGate;
use AhgCore\Support\RichText;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;

/**
 * heratio#1853 - what may be read aloud on a record, and in which voice.
 *
 * SECURITY: the spoken text is built here, on the server, from the same rules
 * the description page uses: the record gates (ACL read, publication status,
 * ICIP protocol, community-protocol labels; ODRL runs as route middleware) and
 * the element-visibility settings for each field. Text is never taken from
 * the client. A field hidden from the viewer is never synthesised.
 *
 * Text is read in one culture at a time, with no fallback to another
 * language, so a Setswana voice never reads English text. A culture with no
 * mapped voice is reported as such rather than read in the wrong voice.
 */
class ListenService
{
    /** Longest piece sent to the gateway in one call; also the highlight unit. */
    public const SEGMENT_MAX = 300;

    /**
     * Spoken description fields and the element-visibility keys that must all
     * allow them. Keys of every display standard are listed, so a field
     * switched off under any of them stays silent (fail closed).
     */
    private const FIELDS = [
        'dates' => ['label' => 'Dates', 'keys' => ['isad_identity_area', 'dacs_identity_area', 'rad_dates_of_creation_area']],
        'scope_and_content' => ['label' => 'Scope and content', 'keys' => ['isad_content_and_structure_area', 'dacs_content_area', 'rad_archival_description_area']],
        'access_conditions' => ['label' => 'Conditions governing access', 'keys' => ['isad_conditions_of_access_use_area', 'dacs_conditions_of_access_area', 'rad_notes_area']],
    ];

    /** Three-letter OCR language codes to the culture codes voices are mapped by. */
    private const OCR_LANG = ['eng' => 'en', 'afr' => 'af', 'zul' => 'zu', 'xho' => 'xh', 'tsn' => 'tn', 'sot' => 'st', 'nso' => 'nso', 'ssw' => 'ss', 'ven' => 've', 'tso' => 'ts', 'nbl' => 'nr', 'swa' => 'sw', 'fra' => 'fr', 'por' => 'pt', 'deu' => 'de', 'nld' => 'nl'];

    /** Is the reading feature switched on (TTS settings, enabled)? */
    public function enabled(): bool
    {
        try {
            $v = DB::table('ahg_tts_settings')->where('setting_key', 'enabled')->where('sector', 'all')->value('setting_value');
        } catch (\Throwable) {
            return true;
        }

        return $v === null || (string) $v === '1';
    }

    /**
     * The record behind $slug, after every gate the description page applies.
     * Aborts 404 (not found, draft for a guest, protocol-withheld) or 403 (ACL,
     * ICIP) exactly as the page does.
     */
    public function resolveRecord(string $slug): object
    {
        $io = DB::table('information_object as io')
            ->join('slug', 'slug.object_id', '=', 'io.id')
            ->where('slug.slug', $slug)
            ->first(['io.id', 'io.source_culture', 'slug.slug']);
        abort_if(! $io || (int) $io->id <= 1, 404);

        $id = (int) $io->id;
        abort_unless(AclService::hasPermission(Auth::id(), 'read', $id), 403);
        abort_if(Auth::guest() && ! app(DisclosureGate::class)->allows($id), 404);
        if (class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            app(\AhgIcip\Services\IcipAccessService::class)->enforce($id);
        }
        abort_unless(TermProtocolGate::allowsRecord($id), 404);

        return $io;
    }

    /**
     * What the player reads for one part of a record: the segments, the
     * culture they are in, whether a voice exists for it, and the choices
     * (cultures for a description, pages for a transcription).
     */
    public function script(object $io, string $part, ?string $culture, int $page): array
    {
        if ($part === 'transcription') {
            $pages = $this->transcriptionPages($io);
            $page = max(1, min($page, max(1, count($pages))));
            $current = $pages[$page - 1] ?? null;
            $culture = $current['culture'] ?? (string) $io->source_culture;
            $blocks = $current ? [['label' => $current['label'], 'text' => $current['text']]] : [];
            $choices = ['pages' => count($pages), 'page' => $page, 'cultures' => [$culture => $this->languageName($culture)]];
        } else {
            $cultures = $this->cultures((int) $io->id);
            $culture = $this->pickCulture($io, $cultures, $culture);
            $blocks = $this->descriptionBlocks($io, $culture);
            $choices = ['pages' => 0, 'page' => 0, 'cultures' => $cultures];
        }
        $voice = $this->voiceFor($culture);

        return $choices + [
            'part' => $part,
            'culture' => $culture,
            'language' => $this->languageName($culture),
            'has_voice' => $voice !== null,
            'voice' => $voice,
            'segments' => $this->segments($blocks),
        ];
    }

    /** Cultures the record has description text in: [code => display name]. */
    public function cultures(int $ioId): array
    {
        $codes = DB::table('information_object_i18n')->where('id', $ioId)
            ->where(fn ($q) => $q->where('title', '<>', '')->orWhere('scope_and_content', '<>', ''))
            ->orderBy('culture')->pluck('culture')->all();
        $out = [];
        foreach ($codes as $code) {
            $out[$code] = $this->languageName($code);
        }

        return $out;
    }

    /** The requested culture if the record has text in it, else the UI locale, else the source culture. */
    public function pickCulture(object $io, array $cultures, ?string $requested): string
    {
        foreach ([$requested, app()->getLocale(), $io->source_culture] as $c) {
            if ($c && isset($cultures[$c])) {
                return $c;
            }
        }

        return (string) (array_key_first($cultures) ?? $io->source_culture);
    }

    public function languageName(string $code): string
    {
        $name = class_exists(\Locale::class) ? \Locale::getDisplayLanguage($code, app()->getLocale()) : '';

        return $name !== '' && $name !== $code ? $name : strtoupper($code);
    }

    /** The gateway voice mapped to $culture (exact, then its base language), or null. */
    public function voiceFor(string $culture): ?string
    {
        if (! Schema::hasTable('ahg_tts_voice')) {
            return null;
        }
        $base = strtolower(preg_split('/[_-]/', $culture)[0]);
        $row = DB::table('ahg_tts_voice')->where('is_active', 1)->whereIn('culture', array_unique([$culture, $base]))
            ->orderByRaw('culture = ? desc', [$culture])->value('voice');

        return $row !== null && trim((string) $row) !== '' ? trim((string) $row) : null;
    }

    /** Languages with description text anywhere, plus those already mapped, for the admin page. */
    public function knownCultures(): array
    {
        $codes = DB::table('information_object_i18n')->distinct()->pluck('culture')->all();
        $out = [];
        foreach (array_unique([...$codes, ...array_map(fn ($v) => $v->culture, $this->voices())]) as $code) {
            $out[$code] = $this->languageName((string) $code);
        }
        ksort($out);

        return $out;
    }

    /** All voice rows for the admin page. */
    public function voices(): array
    {
        return Schema::hasTable('ahg_tts_voice') ? DB::table('ahg_tts_voice')->orderBy('culture')->get()->all() : [];
    }

    /** Save the admin mapping: rows of [culture, voice, note, is_active]; an empty voice removes the row. */
    public function saveVoices(array $rows): void
    {
        foreach ($rows as $row) {
            $culture = trim((string) ($row['culture'] ?? ''));
            if ($culture === '') {
                continue;
            }
            $voice = trim((string) ($row['voice'] ?? ''));
            if ($voice === '') {
                DB::table('ahg_tts_voice')->where('culture', $culture)->delete();

                continue;
            }
            DB::table('ahg_tts_voice')->updateOrInsert(['culture' => $culture], [
                'voice' => $voice, 'note' => ($row['note'] ?? null) ?: null,
                'is_active' => empty($row['is_active']) ? 0 : 1, 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
    }

    /**
     * Blocks of the description to read, in $culture only: title, then each
     * visible field. Each block: ['label' => shown label, 'text' => spoken text].
     */
    public function descriptionBlocks(object $io, string $culture): array
    {
        $row = DB::table('information_object_i18n')->where('id', $io->id)->where('culture', $culture)->first();
        if (! $row) {
            return [];
        }
        $values = [
            'dates' => $this->datesText((int) $io->id, $culture),
            'scope_and_content' => $row->scope_and_content ?? null,
            'access_conditions' => $this->decrypt((int) $io->id, $row->access_conditions ?? null),
        ];
        $blocks = [['label' => __('Title'), 'text' => $this->plain($row->title ?? '')]];
        foreach (self::FIELDS as $field => $def) {
            if ($this->fieldVisible($def['keys'])) {
                $blocks[] = ['label' => __($def['label']), 'text' => $this->spokenLabel($def['label'], $culture).$this->plain($values[$field] ?? '')];
            }
        }

        return array_values(array_filter($blocks, fn ($b) => trim($b['text']) !== ''));
    }

    /** True when every element-visibility key allows the field for this viewer. */
    public function fieldVisible(array $keys): bool
    {
        $guest = ! Auth::check();
        foreach ($keys as $key) {
            if (! SettingHelper::checkFieldVisibility($key, ['public' => $guest])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Approved transcription pages for the record, in order: community
     * transcriptions an editor approved, then stored HTR/OCR text of each
     * digital object the viewer may open. Each page: label, text, culture.
     */
    public function transcriptionPages(object $io): array
    {
        return array_merge($this->communityPages($io), $this->ocrPages((int) $io->id));
    }

    /**
     * Split blocks into numbered segments of at most SEGMENT_MAX characters,
     * on sentence boundaries where possible. A label rides on the first
     * segment of its block.
     */
    public function segments(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            foreach ($this->chunk($block['text']) as $n => $piece) {
                $out[] = ['i' => count($out), 'label' => $n === 0 ? $block['label'] : null, 'text' => $piece];
            }
        }

        return $out;
    }

    private function chunk(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?;:])\s+|\n+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $pieces = [];
        $buf = '';
        foreach ($sentences as $s) {
            foreach ($this->hardSplit(trim($s)) as $part) {
                if ($buf !== '' && mb_strlen($buf.' '.$part) > self::SEGMENT_MAX) {
                    $pieces[] = $buf;
                    $buf = '';
                }
                $buf = $buf === '' ? $part : $buf.' '.$part;
            }
        }

        return $buf !== '' ? [...$pieces, $buf] : $pieces;
    }

    /** Cut one over-long sentence on whitespace so no piece exceeds SEGMENT_MAX. */
    private function hardSplit(string $s): array
    {
        if (mb_strlen($s) <= self::SEGMENT_MAX) {
            return [$s];
        }
        $wrapped = wordwrap($s, self::SEGMENT_MAX, "\n", true);

        return array_map(fn ($p) => mb_substr($p, 0, self::SEGMENT_MAX), explode("\n", $wrapped));
    }

    /** Spoken form of a field: rendered as the page renders it, then without any markup (imported text can carry literal tags). */
    private function plain(?string $text): string
    {
        $out = RichText::render((string) $text);
        for ($pass = 0; $pass < 2; $pass++) {
            $out = preg_replace('#<(br|/p|/li|/h\d|/div)\b[^>]*>#i', "\n", (string) $out);
            $out = html_entity_decode(strip_tags((string) $out), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim((string) preg_replace('/[ \t]+/', ' ', $out));
    }

    /** A field label in the text's own language, or nothing: never an English label in another voice. */
    private function spokenLabel(string $label, string $culture): string
    {
        if (str_starts_with($culture, 'en')) {
            return $label.'. ';
        }

        return Lang::has($label, $culture, false) ? __($label, [], $culture).'. ' : '';
    }

    /** Date statements in $culture; years only when the culture has none (numbers read in any voice). */
    private function datesText(int $ioId, string $culture): string
    {
        $events = DB::table('event')->leftJoin('event_i18n', fn ($j) => $j->on('event_i18n.id', '=', 'event.id')->where('event_i18n.culture', '=', $culture))
            ->where('event.object_id', $ioId)->get(['event.start_date', 'event.end_date', 'event_i18n.date']);
        $parts = [];
        foreach ($events as $e) {
            $years = array_filter([substr((string) $e->start_date, 0, 4), substr((string) $e->end_date, 0, 4)]);
            $parts[] = trim((string) $e->date) !== '' ? trim((string) $e->date) : implode(' - ', array_unique($years));
        }

        return implode('. ', array_filter($parts));
    }

    private function decrypt(int $ioId, ?string $value): ?string
    {
        if ($value === null || $value === '' || ! class_exists(\AhgCore\Services\EncryptionService::class)) {
            return $value;
        }

        return (new \AhgCore\Services\EncryptionService)->decrypt(
            \AhgCore\Services\EncryptionService::CATEGORY_ACCESS_RESTRICTIONS, $value, 'information_object_i18n', 'access_conditions', $ioId
        );
    }

    private function communityPages(object $io): array
    {
        if (! Schema::hasTable('heritage_contribution') || ! Schema::hasTable('heritage_contribution_type')) {
            return [];
        }
        $rows = DB::table('heritage_contribution as c')->join('heritage_contribution_type as t', 't.id', '=', 'c.contribution_type_id')
            ->where('c.information_object_id', $io->id)->where('t.code', 'transcription')->where('c.status', 'approved')
            ->orderBy('c.id')->pluck('c.content');
        $pages = [];
        foreach ($rows as $json) {
            $text = trim((string) (json_decode((string) $json, true)['text'] ?? ''));
            if ($text !== '') {
                $pages[] = ['label' => __('Approved transcription :n', ['n' => count($pages) + 1]), 'text' => $text, 'culture' => (string) $io->source_culture];
            }
        }

        return $pages;
    }

    private function ocrPages(int $ioId): array
    {
        if (! Schema::hasTable('iiif_ocr_text')) {
            return [];
        }
        $pages = [];
        foreach (DB::table('iiif_ocr_text')->where('object_id', $ioId)->orderBy('digital_object_id')->get() as $ocr) {
            if (! DigitalObjectAccess::allows((int) $ocr->digital_object_id) || $this->redacted($ioId, (int) $ocr->digital_object_id)) {
                continue;
            }
            $culture = self::OCR_LANG[strtolower((string) $ocr->language)] ?? (string) ($ocr->language ?: 'en');
            foreach ($this->ocrPageTexts($ocr) as $text) {
                $pages[] = ['label' => __('Transcribed page :n', ['n' => count($pages) + 1]), 'text' => $text, 'culture' => $culture];
            }
        }

        return $pages;
    }

    /** Page texts of one OCR row: its blocks grouped by page, else its full text split on form feeds. */
    private function ocrPageTexts(object $ocr): array
    {
        $blocks = Schema::hasTable('iiif_ocr_block')
            ? DB::table('iiif_ocr_block')->where('ocr_id', $ocr->id)->orderBy('page_number')->orderBy('block_order')->get(['page_number', 'text'])
            : collect();
        $texts = $blocks->isNotEmpty()
            ? $blocks->groupBy('page_number')->map(fn ($g) => $g->pluck('text')->implode(' '))->values()->all()
            : explode("\f", (string) $ocr->full_text);

        return array_values(array_filter(array_map('trim', $texts), fn ($t) => $t !== ''));
    }

    /** Visual redactions cover the image; its text would leak them, so only an administrator hears it. */
    private function redacted(int $ioId, int $doId): bool
    {
        if (! Schema::hasTable('privacy_visual_redaction') || (Auth::check() && AclService::isAdministrator(Auth::user()))) {
            return false;
        }

        return DB::table('privacy_visual_redaction')
            ->where(fn ($q) => $q->where('digital_object_id', $doId)->orWhere(fn ($q2) => $q2->where('object_id', $ioId)->whereNull('digital_object_id')))
            ->exists();
    }
}
