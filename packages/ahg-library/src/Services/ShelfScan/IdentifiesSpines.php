<?php

/**
 * IdentifiesSpines - part of ShelfScanService (heratio#1783): de-duplicate shelves across photos, identify works with the text model, the second vision pass, Open Library matching.
 *
 * Split out of ShelfScanService for the H-26 complexity rule; it is used only
 * by that class and shares its constants and state.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgLibrary\Services\ShelfScan;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait IdentifiesSpines
{
    /**
     * Shelves seen twice (in two photos, or as two overlapping rows of one
     * photo) are the same shelf when they share a run of titles. The better reading (not cut off, more legible) is kept in
     * the place where the shelf was first seen.
     *
     * @param  list<array>  $shelves  in photo order, top to bottom
     * @return list<array> with 'shelf' numbered from 1
     */
    public function dedupeShelves(array $shelves): array
    {
        $kept = [];
        foreach ($shelves as $s) {
            $same = null;
            foreach ($kept as $i => $k) {
                // Also within one photo: the model can mark one shelf as two overlapping rows.
                if ($this->sameShelf($k['spines'], $s['spines'], $k['cut'] || $s['cut'])) {
                    $same = $i;
                    break;
                }
            }
            if ($same === null) {
                $kept[] = $s + ['also_in' => []];

                continue;
            }
            $k = $kept[$same];
            $also = array_merge($k['also_in'], [$s['photo']]);
            if ($this->shelfRank($s) > $this->shelfRank($k)) {
                $kept[$same] = $s + ['also_in' => array_merge(array_diff($also, [$s['photo']]), [$k['photo']])];
            } else {
                $kept[$same]['also_in'] = $also;
            }
        }

        foreach ($kept as $i => &$k) {
            $k['shelf'] = $i + 1;
            usort($k['spines'], fn ($a, $b) => ($a['x0'] ?? 0) <=> ($b['x0'] ?? 0));
            foreach ($k['spines'] as $p => &$sp) {
                $sp['position'] = $p + 1;
            }
            unset($sp);
        }
        unset($k);

        return $kept;
    }

    /** Two readings of a shelf share at least 3 titles and 40% of the shorter run (3 titles when one is cut off). */
    public function sameShelf(array $a, array $b, bool $cut = false): bool
    {
        $ta = array_values(array_filter(array_map(fn ($s) => self::norm((string) ($s['title'] ?? '')), $a), fn ($t) => mb_strlen($t) >= 4));
        $tb = array_values(array_filter(array_map(fn ($s) => self::norm((string) ($s['title'] ?? '')), $b), fn ($t) => mb_strlen($t) >= 4));
        if (count($ta) < 3 || count($tb) < 3) {
            return false;
        }
        $shared = 0;
        foreach ($ta as $t) {
            foreach ($tb as $u) {
                if (self::similarity($t, $u) > 0.8) {
                    $shared++;
                    break;
                }
            }
        }

        // A cut-off row shows only part of its spines, so 3 shared titles are enough.
        return $shared >= 3 && ($cut || $shared >= 0.4 * min(count($ta), count($tb)));
    }

    // ── Step 4: identification ───────────────────────────────────────────

    /**
     * Identify the works on each shelf through the gateway, 8 positions a
     * call with 2 neighbours either side as context, so a long shelf does
     * not run past the gateway timeout and worn spines still see the books
     * beside them.
     */
    public function identify(array $shelves): array
    {
        $chunk = 8;
        $context = 2;
        foreach ($shelves as &$shelf) {
            $lines = [];
            foreach ($shelf['spines'] as $sp) {
                $lines[] = ['position' => $sp['position'], 'title' => $sp['title'], 'author' => $sp['author'],
                    'imprint' => $sp['imprint'], 'other' => $sp['other'], 'legibility' => $sp['legibility']];
            }
            $byPos = [];
            for ($i = 0; $i < count($lines); $i += $chunk) {
                $from = max(0, $i - $context);
                $window = array_slice($lines, $from, $chunk + ($i - $from) + $context);
                $data = $this->askJson($this->vision->model(true), self::PROMPT_IDENTIFY.json_encode($window, JSON_UNESCAPED_UNICODE));
                $own = array_column(array_slice($lines, $i, $chunk), 'position');
                foreach ((array) ($data['books'] ?? []) as $b) {
                    $pos = (int) ($b['position'] ?? 0);
                    if (in_array($pos, $own, true)) {
                        $byPos[$pos] = $b;
                    }
                }
            }
            foreach ($shelf['spines'] as &$sp) {
                $b = $byPos[$sp['position']] ?? [];
                // Nothing was read: no identification, whatever the neighbours suggest.
                $blank = $sp['title'] === '' && $sp['author'] === '';
                $sp['id_title'] = $blank ? '' : self::str($b['title'] ?? '', 1000);
                $sp['id_author'] = $blank ? '' : self::str($b['author'] ?? '', 255);
                $sp['id_author_dates'] = $blank ? '' : self::str($b['author_dates'] ?? '', 50);
                $sp['id_first_year'] = $blank ? '' : self::str($b['first_year'] ?? '', 10);
                $sp['id_publisher'] = $blank ? '' : self::str($b['publisher'] ?? '', 255);
                $sp['id_language'] = $blank ? '' : self::str($b['language'] ?? '', 50);
                $sp['id_notes'] = $blank ? '' : self::str($b['notes'] ?? '', 2000);
            }
            unset($sp);
        }
        unset($shelf);

        return $shelves;
    }

    /**
     * Second identification pass: a spine that was read but not identified
     * is shown to the fallback vision model as a 4x crop, with the
     * identifications of the books beside it. What it finds is marked
     * second_pass, so the row is always "To check".
     */
    public function secondPass(array $shelves): array
    {
        foreach ($shelves as &$shelf) {
            $spines = $shelf['spines'];
            foreach ($spines as $i => $sp) {
                $read = ($sp['title'] ?? '') !== '' || ($sp['author'] ?? '') !== '';
                if (! $read || ($sp['id_title'] ?? '') !== '' || empty($sp['crop']) || ! is_file((string) $sp['crop'])) {
                    continue;
                }
                $near = [];
                foreach ([$i - 2, $i - 1, $i + 1, $i + 2] as $j) {
                    if (isset($spines[$j]) && ($spines[$j]['id_title'] ?? '') !== '') {
                        $near[] = trim($spines[$j]['id_author'].', '.$spines[$j]['id_title'], ', ');
                    }
                }
                try {
                    $img = new \Imagick((string) $sp['crop']);
                    // Crops are saved at 2x; this makes 4x.
                    $img->resizeImage($img->getImageWidth() * 2, min(4800, $img->getImageHeight() * 2), \Imagick::FILTER_LANCZOS, 1);
                    $image = $this->jpeg($img);
                    $img->clear();
                } catch (\Throwable) {
                    continue;
                }
                $prompt = self::PROMPT_SECOND_PASS
                    .json_encode(['read' => ['title' => $sp['title'], 'author' => $sp['author'], 'imprint' => $sp['imprint'], 'other' => $sp['other']],
                        'neighbours' => $near], JSON_UNESCAPED_UNICODE);
                $b = $this->askJson($this->vision->model(true), $prompt, $image);
                $title = self::str($b['title'] ?? '', 1000);
                if ($title === '') {
                    continue;
                }
                $spines[$i] = array_merge($sp, [
                    'id_title' => $title,
                    'id_author' => self::str($b['author'] ?? '', 255),
                    'id_author_dates' => self::str($b['author_dates'] ?? '', 50),
                    'id_first_year' => self::str($b['first_year'] ?? '', 10),
                    'id_publisher' => self::str($b['publisher'] ?? '', 255),
                    'id_language' => self::str($b['language'] ?? '', 50),
                    'id_notes' => trim(self::str($b['notes'] ?? '', 1800).' '.__('Identified from the spine photo in a second pass.')),
                    'second_pass' => true,
                ]);
            }
            $shelf['spines'] = $spines;
        }
        unset($shelf);

        return $shelves;
    }

    // ── Step 5: Open Library matching ────────────────────────────────────

    public function match(array $shelves, bool $useProviderTable = true): array
    {
        $host = $useProviderTable ? $this->openLibraryHost() : self::OL_DEFAULT_HOST;
        foreach ($shelves as &$shelf) {
            foreach ($shelf['spines'] as &$sp) {
                $sp['ol_key'] = '';
                $sp['ol_first_year'] = '';
                $sp['match_score'] = null;
                if ($host === null || ($sp['id_title'] ?? '') === '') {
                    continue;
                }
                $m = $this->olMatch($host, $sp['id_title'], (string) $sp['id_author']);
                if ($m) {
                    [$sp['ol_key'], $sp['ol_first_year'], $sp['match_score']] = [$m['key'], $m['first_year'], $m['score']];
                }
            }
            unset($sp);
        }
        unset($shelf);

        return $shelves;
    }

    /** The Open Library provider's host from the ISBN provider registry, or null when it is switched off. */
    private function openLibraryHost(): ?string
    {
        foreach ($this->providers->list() as $p) {
            if (stripos((string) $p->api_url, 'openlibrary.org') !== false) {
                if (! (int) $p->active) {
                    return null;
                }
                $u = parse_url((string) $p->api_url);

                return ($u['scheme'] ?? 'https').'://'.($u['host'] ?? 'openlibrary.org');
            }
        }

        return self::OL_DEFAULT_HOST;
    }

    /** @return array{key: string, first_year: string, score: float}|null */
    public function olMatch(string $host, string $title, string $author): ?array
    {
        $t = self::shortTitle($title);
        $surname = self::surname($author);
        $docs = $this->olSearch($host, $surname !== '' ? ['title' => $t, 'author' => $surname] : ['title' => $t]);
        if (! $docs && $surname !== '') {
            $docs = $this->olSearch($host, ['title' => $t]);
        }
        foreach ($docs as $d) {
            $score = $this->acceptScore($title, $author, (string) ($d['title'] ?? ''), (array) ($d['author_name'] ?? []));
            if ($score !== null) {
                return ['key' => (string) ($d['key'] ?? ''), 'first_year' => (string) ($d['first_publish_year'] ?? ''), 'score' => round($score, 3)];
            }
        }

        return null;
    }

    /**
     * The title similarity when a candidate is accepted: over 0.7, and the
     * author's surname among the candidate's authors. Null when rejected.
     *
     * @param  list<string>  $candidateAuthors
     */
    public function acceptScore(string $title, string $author, string $candidateTitle, array $candidateAuthors): ?float
    {
        $sim = self::similarity(self::norm(self::shortTitle($title)), self::norm(self::shortTitle($candidateTitle)));
        if ($sim <= self::MATCH_THRESHOLD) {
            return null;
        }
        $surname = self::surname($author);
        if ($surname !== '' && ! str_contains(mb_strtolower(implode(' ', $candidateAuthors)), $surname)) {
            return null;
        }

        return $sim;
    }

    private function olSearch(string $host, array $params): array
    {
        // 1 request a second.
        $wait = 1.0 - (microtime(true) - $this->lastOlCall);
        if ($this->lastOlCall > 0 && $wait > 0) {
            ($this->sleep)((int) ($wait * 1_000_000));
        }
        $this->lastOlCall = microtime(true);
        try {
            $resp = Http::withHeaders(['User-Agent' => 'Heratio-library-shelf-scan/1.0'])
                ->timeout(30)
                ->get($host.'/search.json', $params + ['limit' => 5, 'fields' => 'key,title,author_name,first_publish_year']);

            return $resp->successful() ? array_slice((array) $resp->json('docs', []), 0, 3) : [];
        } catch (\Throwable $e) {
            Log::info('[ahg-library] Open Library search failed: '.$e->getMessage());

            return [];
        }
    }

    // ── Step 6: rows and drafts ──────────────────────────────────────────
}
