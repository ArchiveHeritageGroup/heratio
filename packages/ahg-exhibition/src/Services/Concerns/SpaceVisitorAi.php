<?php

/**
 * SpaceVisitorAi - exhibition space AI for visitors: object descriptions and answers, room answers and conversation, grounding objects and suggested questions
 *
 * Mirrors StrongroomService but adds date-bounded placements: capacity
 * conflicts only matter when date ranges overlap. Optional FK to a curated
 * exhibition row lets placements tie into an exhibition's lifecycle.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * exhibition space AI for visitors: object descriptions and answers, room answers and conversation, grounding objects and suggested questions
 *
 * Split out of ExhibitionSpaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait SpaceVisitorAi
{
    // -------- Digital twin / walkthrough (heratio#1138, Phase 2) --------

    /**
     * Ordered stops for the 2.5D pannable walkthrough. Each stop carries spatial
     * coordinates, thumbnail + full image, a short description and a link to the
     * full archival record. Order follows the saved guided route when present,
     * otherwise natural reading order (top-to-bottom, left-to-right).
     *
     * @return array<int,array<string,mixed>>
     */
    /**
     * AI-generated description for an object that has no scope_and_content, used by
     * the walkthrough "T = talk" docent when there is no metadata to read. Routed
     * through the AI gateway (LlmService) and cached so repeat clicks are free.
     */
    public function aiDescribeObject(int $ioId): ?string
    {
        if (! $this->recordVisible($ioId)) {
            return null;   // checked before the cache: an answer made for staff is not for visitors
        }
        return \Illuminate\Support\Facades\Cache::remember('exh_ai_desc_v2_'.$ioId, now()->addDays(30), function () use ($ioId) {
            $io = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', function ($j) { $j->on('i.id', '=', 'io.id')->where('i.culture', '=', 'en'); })
                ->where('io.id', $ioId)
                ->select('io.identifier', 'i.title')->first();
            if (!$io) {
                return null;
            }
            $parentId = (int) DB::table('information_object')->where('id', $ioId)->value('parent_id');
            $parent = ! $this->gate()->allows($parentId) ? null : DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', function ($j) { $j->on('i.id', '=', 'io.parent_id')->where('i.culture', '=', 'en'); })
                ->where('io.id', $ioId)->value('i.title');
            $title = $io->title ?: ($io->identifier ?: ('object #'.$ioId));
            $prompt = 'You are a museum docent speaking to a visitor standing in front of an exhibit. '
                . 'In 2 to 3 vivid sentences, describe this item: "' . $title . '".'
                . ($parent ? ' It is part of the collection "' . $parent . '".' : '')
                . ' Do not invent specific dates, names or provenance you cannot infer from the title; '
                . 'speak generally and evocatively about what such an item is and why it is worth looking at. '
                . 'Plain prose, no preamble, no markdown.';
            try {
                $resp = trim((string) app(\AhgAiServices\Services\LlmService::class)->complete($prompt, ['max_tokens' => 180, 'temperature' => 0.6]));
                return $resp !== '' ? $resp : null;
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    /**
     * heratio#1185 - AI docent Q&A. Answer a visitor's question about an object, grounded
     * ONLY in that object's catalogue record (title / reference / collection / scope), via
     * the AI gateway. Refuses to invent dates/names/provenance. Cached per (object, question).
     */
    public function aiAnswerAboutObject(int $ioId, string $question, ?string $locale = null): ?string
    {
        if (! $this->recordVisible($ioId)) {
            return null;   // checked before the cache: an answer made for staff is not for visitors
        }
        $q = trim($question);
        if ($q === '') {
            return null;
        }
        $q = mb_substr($q, 0, 300);
        $locale = $locale ?? app()->getLocale();   // #1208/#1211: answer in the visitor's language

        return \Illuminate\Support\Facades\Cache::remember('exh_ai_ask_v2_'.$ioId.'_'.$locale.'_'.md5(mb_strtolower($q)), now()->addDays(7), function () use ($ioId, $q, $locale) {
            $io = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', function ($j) { $j->on('i.id', '=', 'io.id')->where('i.culture', '=', 'en'); })
                ->where('io.id', $ioId)
                ->select('io.identifier', 'i.title', 'i.scope_and_content')->first();
            if (! $io) {
                return null;
            }
            $parentId = (int) DB::table('information_object')->where('id', $ioId)->value('parent_id');
            $parent = ! $this->gate()->allows($parentId) ? null : DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i', function ($j) { $j->on('i.id', '=', 'io.parent_id')->where('i.culture', '=', 'en'); })
                ->where('io.id', $ioId)->value('i.title');

            $rec = [];
            if (! empty($io->title)) { $rec[] = 'Title: '.$io->title; }
            if (! empty($io->identifier)) { $rec[] = 'Reference code: '.$io->identifier; }
            if (! empty($parent)) { $rec[] = 'Part of the collection: '.$parent; }
            if (! empty($io->scope_and_content)) { $rec[] = 'Description: '.trim(strip_tags((string) $io->scope_and_content)); }
            $record = $rec ? implode("\n", $rec) : ('Object #'.$ioId.' - no catalogue detail is recorded.');

            $prompt = "You are a knowledgeable, warm museum docent talking with a visitor standing in front of an exhibit. "
                ."Answer the visitor's question using ONLY the catalogue record below. "
                ."If the record does not contain the answer, say briefly that the record does not say, then add one general, non-fabricated sentence about what such an item is. "
                ."Never invent specific dates, names, places or provenance that are not in the record. "
                ."Reply in 2 to 4 sentences of plain spoken prose - no markdown, no preamble, no bullet points.\n\n"
                ."CATALOGUE RECORD:\n".$record."\n\nVISITOR QUESTION: ".$q;

            try {
                $resp = trim((string) app(\AhgAiServices\Services\LlmService::class)->complete($prompt, ['max_tokens' => 240, 'temperature' => 0.5]));
                if ($resp === '') {
                    return null;
                }

                return app(\AhgCore\Services\AnswerLocalizer::class)->localize($resp, $locale);
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    /**
     * heratio#1185 - AI docent, ROOM / whole-exhibition scope. Answer a visitor's free-form
     * question about the exhibition as a whole, grounded ONLY in the catalogue of the objects
     * actually placed in this building (title + a short scope snippet each). The model is told
     * to use nothing but the supplied object list - no invented dates, names or provenance -
     * and may point the visitor toward relevant pieces by name. Cached per (building, question).
     */
    public function aiAnswerAboutRoom(object $space, string $question, ?string $locale = null): ?string
    {
        $q = trim($question);
        if ($q === '') {
            return null;
        }
        $q = mb_substr($q, 0, 300);
        $locale = $locale ?? app()->getLocale();   // #1208/#1211: answer in the visitor's language

        // Staff answers may draw on drafts, so they are cached apart from visitors'.
        $key = 'exh_ai_room_v2_'.(\AhgCore\Services\MediaProtection::isStaff() ? 's_' : 'p_').($space->building_id ?: $space->slug).'_'.$locale.'_'.md5(mb_strtolower($q));

        return \Illuminate\Support\Facades\Cache::remember($key, now()->addDays(7), function () use ($space, $q, $locale) {
            $objects = $this->roomGroundingObjects($space, 60);
            if (empty($objects)) {
                return null;
            }

            $name = trim((string) ($space->name ?? '')) ?: 'this exhibition';
            $lines = [];
            foreach ($objects as $o) {
                $line = '- '.$o['title'];
                if ($o['room_name'] !== '' && $o['room_name'] !== $o['title']) {
                    $line .= ' [room: '.$o['room_name'].']';
                }
                if ($o['scope'] !== '') {
                    $line .= ' - '.$o['scope'];
                }
                $lines[] = $line;
            }
            $catalogue = implode("\n", $lines);

            $prompt = "You are a knowledgeable, warm museum docent standing with a visitor inside the exhibition \"".$name."\". "
                ."This exhibition is called \"".$name."\"; never state or imply it has any other title or is a different exhibition. "
                ."The visitor asks about the exhibition as a whole. Answer using ONLY the list of objects on display below - "
                ."their titles and short descriptions are the only facts you know. "
                ."If the objects do not reveal a clear theme, briefly describe the kinds of objects on display rather than inventing a theme or title. "
                ."When it helps, point the visitor toward specific pieces by their exact title so they can go and look. "
                ."If the objects on display do not cover what was asked, say briefly that this exhibition does not seem to include that, and suggest the closest pieces that ARE on display. "
                ."Never invent objects, dates, names, places or provenance that are not in the list below. "
                ."Reply in 2 to 5 sentences of plain spoken prose - no markdown, no preamble, no bullet points.\n\n"
                ."OBJECTS ON DISPLAY:\n".$catalogue."\n\nVISITOR QUESTION: ".$q;

            try {
                $resp = trim((string) app(\AhgAiServices\Services\LlmService::class)->complete($prompt, ['max_tokens' => 300, 'temperature' => 0.5]));
                if ($resp === '') {
                    return null;
                }

                return app(\AhgCore\Services\AnswerLocalizer::class)->localize($resp, $locale);
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    /**
     * heratio#1185 - CONVERSATIONAL room docent. A multi-turn, room-aware guide: carries the
     * recent transcript + the visitor's current location into the same grounded prompt as
     * aiAnswerAboutRoom, resolves "this/that/it" from context, and ends with a concrete next
     * object to see. NOT cached - history makes every turn unique. Grounding stays strictly the
     * placed-object catalogue (no invention). Routes through the AI gateway via LlmService.
     *
     * @param array<int,array{q?:string,a?:string}> $turns prior turns, oldest first
     * @return array{answer:?string,suggest:?string}
     */
    public function aiConverseRoom(object $space, string $question, array $turns = [], ?int $nearObjectId = null, ?int $roomId = null, ?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();   // #1208/#1211: answer in the visitor's language
        $q = mb_substr(trim($question), 0, 300);
        if ($q === '') {
            return ['answer' => null, 'suggest' => null];
        }
        $objects = $this->roomGroundingObjects($space, 60);
        if (empty($objects)) {
            return ['answer' => null, 'suggest' => null];
        }

        $name = trim((string) ($space->name ?? '')) ?: 'this exhibition';
        $titles = [];   // lowercase title => canonical title, for validating the model's suggestion
        $lines = [];
        $loc = '';
        foreach ($objects as $o) {
            $titles[mb_strtolower($o['title'])] = $o['title'];
            $line = '- '.$o['title'];
            if ($o['room_name'] !== '' && $o['room_name'] !== $o['title']) { $line .= ' [room: '.$o['room_name'].']'; }
            if ($o['scope'] !== '') { $line .= ' - '.$o['scope']; }
            $lines[] = $line;
            if ($nearObjectId && $o['io_id'] === $nearObjectId) {
                $loc = 'The visitor is standing next to "'.$o['title'].'"'.($o['room_name'] !== '' ? ' in '.$o['room_name'] : '').'. ';
            }
        }
        $catalogue = implode("\n", $lines);

        // OPTIONAL broader grounding from the KM knowledge base (heratio#1185). Fetched once per
        // turn, with a short timeout; if it is slow, empty, off, or unconfigured we proceed
        // catalogue-only. The placed-object catalogue above always stays authoritative - the KM
        // snippet is a clearly-labelled SECONDARY source the model may use only to enrich.
        $kmSnippet = null;
        if ((bool) config('heratio.exhibition_docent_km', true)) {
            try {
                // #1186 scope the KM retrieval to THIS exhibition so a generic question
                // ("what is this about?") cannot pull the corpus's dominant unrelated theme
                // (the knowledge base is AI-heavy) and get mistaken for this exhibition.
                $kmSnippet = app(\AhgExhibition\Services\KmContextService::class)
                    ->ask($q.' (in the museum exhibition: '.$name.')', (int) config('heratio.km.timeout_seconds', 6));
            } catch (\Throwable $e) {
                $kmSnippet = null;   // never let KM break the docent
            }
        }

        $hist = '';
        foreach (array_slice($turns, -6) as $t) {
            $tq = trim((string) ($t['q'] ?? '')); $ta = trim((string) ($t['a'] ?? ''));
            if ($tq !== '') { $hist .= 'Visitor: '.mb_substr($tq, 0, 240)."\n"; }
            if ($ta !== '') { $hist .= 'Docent: '.mb_substr($ta, 0, 320)."\n"; }
        }

        $prompt = 'You are a knowledgeable, warm museum docent walking a visitor through the exhibition "'.$name.'" in an ongoing spoken conversation. '
            .'This exhibition is called "'.$name.'". Never state or imply it has any other title, and never claim it is a different exhibition. '
            .'Answer using ONLY the objects on display listed below - their titles and short descriptions are the only facts you know. '
            .'If asked what the exhibition is "about" and the objects do not reveal a clear theme, briefly describe the kinds of objects on display rather than inventing a theme or title. '
            .$loc
            .'Resolve words like "this", "that one" and "it" from the conversation so far and the visitor\'s location. '
            .'Never invent objects, dates, names, places or provenance not in the list. '
            .'Reply in 2 to 4 sentences of plain spoken prose - no markdown, no preamble, no bullet points. '
            ."Then, on a FINAL separate line, write exactly 'NEXT: ' followed by the exact title of one object from the list the visitor might enjoy seeing next (different from what they just asked about), or 'NEXT: NONE'.\n\n"
            ."OBJECTS ON DISPLAY:\n".$catalogue."\n\n"
            .($kmSnippet !== null
                ? "BROADER COLLECTION CONTEXT (from a general knowledge base, use only to enrich - the objects on display above are authoritative):\n"
                    .$kmSnippet."\n"
                    ."This background is NOT a description of this exhibition: never use it to state the exhibition's title, theme, or what it is \"about\". "
                    ."Use it only to add detail about an object the visitor asked about; it does NOT add objects to the room. "
                    ."Still prefer the objects on display, and never claim the room holds anything not listed above.\n\n"
                : '')
            .($hist !== '' ? "CONVERSATION SO FAR:\n".$hist."\n" : '')
            .'Visitor: '.$q;

        try {
            $resp = trim((string) app(\AhgAiServices\Services\LlmService::class)->complete($prompt, ['max_tokens' => 320, 'temperature' => 0.5]));
        } catch (\Throwable $e) {
            return ['answer' => null, 'suggest' => null];
        }
        if ($resp === '') {
            return ['answer' => null, 'suggest' => null];
        }

        // Pull the trailing NEXT: suggestion off the answer and validate it against the catalogue.
        $suggest = null;
        if (preg_match('/\bNEXT:\s*(.+?)\s*$/is', $resp, $m)) {
            $cand = trim($m[1]);
            $resp = trim((string) preg_replace('/\n?\s*NEXT:\s*.+?\s*$/is', '', $resp));
            $lc = mb_strtolower($cand);
            if ($lc !== '' && $lc !== 'none') {
                if (isset($titles[$lc])) {
                    $suggest = $titles[$lc];
                } else {
                    foreach ($titles as $k => $v) {
                        if ($k !== '' && (mb_strpos($k, $lc) !== false || mb_strpos($lc, $k) !== false)) { $suggest = $v; break; }
                    }
                }
            }
        }

        // Localize the spoken answer to the visitor's language (MT route, never an LLM);
        // the suggestion stays the exact catalogue title so the walkthrough JS can match it.
        $answer = $resp !== '' ? app(\AhgCore\Services\AnswerLocalizer::class)->localize($resp, $locale) : null;

        return ['answer' => $answer, 'suggest' => $suggest];
    }

    /**
     * heratio#1185 - grounding set for the room docent: each distinct placed object in the
     * building once, with its title and a trimmed scope snippet. Pure catalogue data - no AI.
     *
     * @return array<int,array{io_id:int,title:string,room_name:string,scope:string}>
     */
    public function roomGroundingObjects(object $space, int $limit = 60): array
    {
        $ids = $this->buildingSpaceIds($space);
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('ahg_exhibition_placement as ep')
            ->join('ahg_exhibition_space as sp', 'sp.id', '=', 'ep.exhibition_space_id')
            ->leftJoin('information_object_i18n as ioi', function ($j) {
                $j->on('ioi.id', '=', 'ep.information_object_id')->where('ioi.culture', '=', 'en');
            })
            ->whereIn('ep.exhibition_space_id', $ids)
            ->tap(fn ($q) => $this->onlyVisible($q))
            ->whereNotNull('ep.information_object_id')
            ->where(function ($qq) { $qq->whereNull('ep.wall_or_zone')->orWhere('ep.wall_or_zone', '!=', 'corridor'); })
            ->orderBy('sp.building_seq')->orderBy('sp.id')->orderBy('ep.id')
            ->select('ep.information_object_id as io_id', 'ioi.title', 'ioi.scope_and_content', 'sp.name as room_name')
            ->get();

        $seen = [];
        $out = [];
        foreach ($rows as $r) {
            $ioId = (int) $r->io_id;
            if ($ioId <= 0 || isset($seen[$ioId])) {
                continue;
            }
            $seen[$ioId] = 1;
            $scope = trim(strip_tags((string) ($r->scope_and_content ?? '')));
            $scope = preg_replace('/\s+/', ' ', $scope);
            if (mb_strlen($scope) > 220) {
                $scope = mb_substr($scope, 0, 220).'...';
            }
            $out[] = [
                'io_id' => $ioId,
                'title' => trim((string) ($r->title ?: ('#'.$ioId))),
                'room_name' => trim((string) ($r->room_name ?? '')),
                'scope' => $scope,
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * heratio#1185 - suggested follow-up question chips for the room docent, grounded in the
     * exhibition's real objects (no AI, no invention). Returns short visitor-facing prompts that
     * name actual pieces on display, so every chip is answerable from the catalogue.
     *
     * @return array<int,string>
     */
    public function roomSuggestedQuestions(object $space, int $limit = 4): array
    {
        $objects = $this->roomGroundingObjects($space, 40);
        if (empty($objects)) {
            return [];
        }

        $chips = ['What is this exhibition about?'];
        // Name two real pieces so the suggestion is always grounded and answerable.
        $titled = array_values(array_filter($objects, fn ($o) => $o['title'] !== '' && $o['title'][0] !== '#'));
        if (isset($titled[0])) {
            $chips[] = 'Tell me about "'.$this->shortTitle($titled[0]['title']).'"';
        }
        if (isset($titled[1])) {
            $chips[] = 'Where can I find "'.$this->shortTitle($titled[1]['title']).'"?';
        }
        $chips[] = 'Which pieces should I not miss?';

        return array_slice(array_values(array_unique($chips)), 0, max(1, $limit));
    }

    /** Trim a catalogue title to a chip-friendly length without cutting mid-word. */
    private function shortTitle(string $title): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $title));
        if (mb_strlen($title) <= 48) {
            return $title;
        }
        $cut = mb_substr($title, 0, 48);
        $sp = mb_strrpos($cut, ' ');

        return ($sp !== false ? mb_substr($cut, 0, $sp) : $cut).'...';
    }
}
