<?php

/**
 * ReadsShelfPhotos - part of ShelfScanService (heratio#1783): read each photo: shelf rows, tiles, spine readings, re-reads and crops.
 *
 * Split out of ShelfScanService for the H-26 complexity rule; it is used only
 * by that class and shares its constants and state.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgLibrary\Services\ShelfScan;

use Illuminate\Support\Facades\Log;

trait ReadsShelfPhotos
{
    /** @return list<array> the shelves of one photo, top to bottom, with their spines */
    public function readPhoto(string $name, string $path, ?string $cropDir = null): array
    {
        $img = new \Imagick($path);
        $img->setIteratorIndex(0);
        $img->autoOrient();
        $w = $img->getImageWidth();
        $h = $img->getImageHeight();

        $out = [];
        foreach ($this->findShelves($img) as $band => [$top, $bottom, $cut]) {
            $y0 = max(0, (int) floor($top * $h));
            $y1 = min($h, (int) ceil($bottom * $h));
            // A cut-off strip under 12% of the photo shows only the ends of
            // spines; the fast model invents titles for it.
            if ($y1 - $y0 < 20 || ($cut && $bottom - $top < 0.12)) {
                continue;
            }
            $spines = $this->flagRepeats($this->readShelf($img, $y0, $y1));
            foreach ($spines as $i => &$sp) {
                $sp['photo'] = $name;
                if (in_array($sp['legibility'], ['partial', 'illegible'], true)) {
                    $sp = $this->reread($img, $sp);
                }
                $sp['crop'] = $cropDir ? $this->saveCrop($img, $sp, $cropDir, $name.'-b'.$band.'-'.($i + 1)) : null;
            }
            unset($sp);
            $out[] = ['photo' => $name, 'band' => $band, 'cut' => $cut, 'top' => $y0, 'bottom' => $y1, 'spines' => $spines];
        }
        $img->clear();

        return $out;
    }

    /** @return list<array{0: float, 1: float, 2: bool}> [top, bottom, cut off] as fractions */
    private function findShelves(\Imagick $img): array
    {
        // Sides in multiples of 28 and at least 896 x 896 pixels worth of
        // area, so the model's pixel boxes are in this image's pixels.
        $w = $img->getImageWidth();
        $h = $img->getImageHeight();
        $sw = 1120;
        $sh = (int) ceil($h * $sw / max(1, $w) / 28) * 28;
        while ($sw * $sh < self::TILE_SIDE * self::TILE_SIDE) {
            $sw += 28;
            $sh = (int) ceil($h * $sw / max(1, $w) / 28) * 28;
        }
        $small = clone $img;
        $small->resizeImage($sw, $sh, \Imagick::FILTER_LANCZOS, 1);
        $data = $this->askJson($this->vision->model(), self::PROMPT_SHELVES, $this->jpeg($small));
        $small->clear();

        $rows = [];
        foreach ((array) ($data['shelves'] ?? []) as $r) {
            $box = array_values((array) ($r['bbox_2d'] ?? []));
            [$top, $bottom] = count($box) === 4
                ? [(float) $box[1] / $sh, (float) $box[3] / $sh]
                : [(float) ($r['top'] ?? 0), (float) ($r['bottom'] ?? 0)];
            $rows[] = [$top, $bottom, (bool) ($r['cut_off'] ?? false)];
        }

        return $this->shelfBands($rows);
    }

    /**
     * Tidy the model's shelf rows: clamp, pad a little so tall spines are not
     * clipped, merge rows that overlap by more than half (the same shelf
     * marked twice), and add a row for any gap of over 15% of the photo that
     * no row covers, so a shelf the model missed is still read.
     *
     * @param  list<array{0: float, 1: float, 2: bool}>  $rows
     * @return list<array{0: float, 1: float, 2: bool}>
     */
    public function shelfBands(array $rows): array
    {
        $rows = array_values(array_filter(array_map(fn ($r) => [
            max(0.0, min(1.0, (float) $r[0])), max(0.0, min(1.0, (float) $r[1])), (bool) $r[2],
        ], $rows), fn ($r) => $r[1] - $r[0] >= 0.05));
        usort($rows, fn ($a, $b) => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($rows as $r) {
            $last = $merged ? count($merged) - 1 : null;
            if ($last !== null) {
                $p = $merged[$last];
                $overlap = min($p[1], $r[1]) - max($p[0], $r[0]);
                if ($overlap > 0.5 * min($p[1] - $p[0], $r[1] - $r[0])) {
                    $merged[$last] = [min($p[0], $r[0]), max($p[1], $r[1]), $p[2] || $r[2]];

                    continue;
                }
            }
            $merged[] = $r;
        }

        $out = [];
        $edge = 0.0;
        foreach (array_merge($merged, [[1.0, 1.0, false]]) as $i => $r) {
            if ($r[0] - $edge > 0.15) {
                // An uncovered strip: read it as a row, cut off when it touches an edge.
                $out[] = [$edge, $r[0], $edge === 0.0 || $r[0] >= 1.0];
            }
            if ($i < count($merged)) {
                $out[] = $r;
            }
            $edge = max($edge, $r[1]);
        }
        if (! $out) {
            return [[0.0, 1.0, false]];
        }

        return array_map(fn ($r) => [max(0.0, $r[0] - 0.02), min(1.0, $r[1] + 0.01), $r[2]], $out);
    }

    /** Read one shelf band in overlapping tiles, enlarged at least 2x, and merge spines seen twice. */
    private function readShelf(\Imagick $img, int $y0, int $y1): array
    {
        $w = $img->getImageWidth();
        $bandH = $y1 - $y0;
        $tileW = min($w, max(200, $bandH));
        $step = max(1, (int) ($tileW * (1 - self::TILE_OVERLAP)));
        $scale = max(2.0, self::TILE_SIDE / max(1, min($tileW, $bandH)));
        $sentW = (int) ceil($tileW * $scale / 28) * 28;
        $sentH = (int) ceil($bandH * $scale / 28) * 28;

        $found = [];
        for ($x = 0; ; $x += $step) {
            $x = min($x, $w - $tileW);
            $tile = clone $img;
            $tile->cropImage($tileW, $bandH, $x, $y0);
            $tile->setImagePage(0, 0, 0, 0);
            $tile->resizeImage($sentW, $sentH, \Imagick::FILTER_LANCZOS, 1);
            $data = $this->askJson($this->vision->model(), self::PROMPT_TILE, $this->jpeg($tile));
            $tile->clear();
            foreach ((array) ($data['spines'] ?? []) as $s) {
                $box = array_values((array) ($s['bbox_2d'] ?? []));
                if (count($box) === 4) {
                    [$l, $r] = [(float) $box[0] / $sentW, (float) $box[2] / $sentW];
                } else {
                    [$l, $r] = [(float) ($s['left'] ?? 0), (float) ($s['right'] ?? 0)];
                }
                $l = max(0.0, min(1.0, $l));
                $r = max($l, min(1.0, $r));
                $found[] = $this->spine($s) + [
                    'x0' => (int) round($x + $l * $tileW), 'x1' => (int) round($x + $r * $tileW),
                    'y0' => $y0, 'y1' => $y1,
                    'edge' => ($l < 0.02 && $x > 0) || ($r > 0.98 && $x + $tileW < $w),
                ];
            }
            if ($x + $tileW >= $w) {
                break;
            }
        }

        return $this->mergeTiles($found);
    }

    /**
     * A guard against invented readings: the fast model, given a blurred
     * tile, can return the same famous title for several unrelated spines. The
     * same title (numbers included, so numbered volumes differ) read without
     * an author on spines that are not side by side, or on 3 or more spines
     * with or without an author,
     * is downgraded to partial so it is re-read at 4x; when the re-read gives
     * no better reading, the text is dropped. A real set whose spines carry
     * no number or author survives only if the re-read reads it clearly.
     */
    public function flagRepeats(array $spines): array
    {
        $at = [];
        foreach ($spines as $i => $sp) {
            // Digits are kept, so numbered volumes of a set are not repeats.
            $t = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string) ($sp['title'] ?? ''))));
            if (mb_strlen($t) >= 4) {
                $at[$t][] = [$i, ($sp['author'] ?? '') === ''];
            }
        }
        foreach ($at as $hits) {
            $positions = array_column($hits, 0);
            $n = count($positions);
            $noAuthor = ! in_array(false, array_column($hits, 1), true);
            $apart = $n >= 2 && $noAuthor && max($positions) - min($positions) >= $n;
            if ($n >= 3 || $apart) {
                foreach ($positions as $i) {
                    $spines[$i]['legibility'] = 'partial';
                    $spines[$i]['suspect'] = true;
                }
            }
        }

        return $spines;
    }

    /**
     * Merge spines read in two overlapping tiles: two readings that share more
     * than half of the narrower one's width are the same spine, and the better
     * reading wins.
     */
    public function mergeTiles(array $found): array
    {
        usort($found, fn ($a, $b) => ($a['x0'] + $a['x1']) <=> ($b['x0'] + $b['x1']));
        $kept = [];
        foreach ($found as $s) {
            $last = $kept ? count($kept) - 1 : null;
            if ($last !== null) {
                $p = $kept[$last];
                $overlap = min($p['x1'], $s['x1']) - max($p['x0'], $s['x0']);
                $narrow = max(1, min($p['x1'] - $p['x0'], $s['x1'] - $s['x0']));
                if ($overlap > $narrow / 2) {
                    if ($this->readingRank($s) > $this->readingRank($p)) {
                        $kept[$last] = $s;
                    }

                    continue;
                }
            }
            $kept[] = $s;
        }

        return array_values(array_map(function ($s) {
            unset($s['edge']);

            return $s;
        }, $kept));
    }

    /**
     * Re-read a hard spine on its own at 4x: first with the fast model, then,
     * when that finds some text but still not a clear reading, with the
     * fallback model. A blank spine is not sent to the slow model.
     */
    private function reread(\Imagick $img, array $sp): array
    {
        $pad = (int) max(4, ($sp['x1'] - $sp['x0']) * 0.15);
        $x0 = max(0, $sp['x0'] - $pad);
        $x1 = min($img->getImageWidth(), $sp['x1'] + $pad);
        if ($x1 - $x0 < 4) {
            return $sp;
        }
        $crop = clone $img;
        $crop->cropImage($x1 - $x0, $sp['y1'] - $sp['y0'], $x0, $sp['y0']);
        $crop->setImagePage(0, 0, 0, 0);
        $scale = min(4.0, 2400 / max(1, $sp['y1'] - $sp['y0']));
        $crop->resizeImage((int) (($x1 - $x0) * $scale), (int) (($sp['y1'] - $sp['y0']) * $scale), \Imagick::FILTER_LANCZOS, 1);
        $image = $this->jpeg($crop);
        $crop->clear();

        $best = $sp;
        foreach ([false, true] as $fallback) {
            $data = $this->askJson($this->vision->model($fallback), self::PROMPT_SPINE, $image);
            if ($data) {
                $second = array_merge($sp, $this->spine($data));
                if ($this->readingRank($second) > $this->readingRank($best)) {
                    $best = $second;
                }
            }
            $hasText = ($best['title'] ?? '') !== '' || ($best['author'] ?? '') !== '';
            if (! $hasText || in_array($best['legibility'], ['clear', 'probable'], true)) {
                break;
            }
        }

        if (! empty($sp['suspect'])) {
            // Kept only when a re-read gives a better reading; otherwise the text is dropped.
            if ($best === $sp) {
                $best = array_merge($sp, ['title' => '', 'author' => '', 'imprint' => '', 'legibility' => 'illegible']);
            }
            unset($best['suspect']);
        }

        return $best;
    }

    /** Normalise one spine reading from the model. */
    private function spine(array $s): array
    {
        $out = [];
        foreach (['title' => 500, 'author' => 255, 'imprint' => 255, 'other' => 500] as $k => $max) {
            $out[$k] = self::str($s[$k] ?? '', $max);
        }
        $leg = strtolower(trim((string) ($s['legibility'] ?? '')));
        if ($out['title'] === '' && $out['author'] === '') {
            $leg = 'illegible';
        } elseif (! in_array($leg, self::LEGIBILITY, true)) {
            $leg = 'partial';
        }
        $out['legibility'] = $leg;

        return $out;
    }

    private function readingRank(array $s): float
    {
        $leg = [
            'clear' => 4, 'probable' => 3, 'partial' => 2, 'illegible' => 1,
        ][$s['legibility'] ?? 'illegible'] ?? 1;

        return $leg * 10 - (! empty($s['edge']) ? 15 : 0) + mb_strlen(($s['title'] ?? '').($s['author'] ?? '')) / 100;
    }

    private function shelfRank(array $shelf): float
    {
        $sum = 0.0;
        foreach ($shelf['spines'] as $s) {
            $sum += $this->readingRank($s);
        }

        return ($shelf['cut'] ? -10000 : 0) + $sum;
    }

    private function saveCrop(\Imagick $img, array $sp, string $dir, string $stem): ?string
    {
        try {
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $x0 = max(0, $sp['x0'] - 4);
            $x1 = min($img->getImageWidth(), $sp['x1'] + 4);
            if ($x1 - $x0 < 2) {
                return null;
            }
            $crop = clone $img;
            $crop->cropImage($x1 - $x0, $sp['y1'] - $sp['y0'], $x0, $sp['y0']);
            $crop->setImagePage(0, 0, 0, 0);
            $crop->resizeImage(($x1 - $x0) * 2, ($sp['y1'] - $sp['y0']) * 2, \Imagick::FILTER_LANCZOS, 1);
            $crop->setImageFormat('jpeg');
            $crop->setImageCompressionQuality(88);
            $path = rtrim($dir, '/').'/'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $stem).'.jpg';
            $crop->writeImage($path);
            $crop->clear();

            return $path;
        } catch (\Throwable $e) {
            Log::info('[ahg-library] shelf scan crop failed: '.$e->getMessage());

            return null;
        }
    }

    private function jpeg(\Imagick $img): string
    {
        $img->setImageFormat('jpeg');
        $img->setImageCompressionQuality(90);

        return base64_encode($img->getImageBlob());
    }
}
