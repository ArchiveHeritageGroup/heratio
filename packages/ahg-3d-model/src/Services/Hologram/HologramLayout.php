<?php

/**
 * HologramLayout - the geometry of the hologram exports (heratio#1859).
 *
 * Pure maths, no I/O, so every number here is unit-tested:
 *  - turntable frame angles for a seamless loop;
 *  - the four-sided pyramid: where each of the four views sits on the screen,
 *    which way it is turned, and which turntable frame it shows;
 *  - the light-field quilt: grid size, view tile size, camera offsets, lens
 *    shifts, and the order the views are laid into the grid;
 *  - the ffmpeg filter graphs that put the rendered frames together.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace Ahg3dModel\Services\Hologram;

class HologramLayout
{
    /**
     * Frames for one full turn. Always a multiple of 4, so the pyramid's four
     * views (a quarter turn apart) fall exactly on rendered frames, and frame
     * N is never rendered (it equals frame 0), so the loop has no stutter.
     */
    public static function framesPerTurn(float $secondsPerTurn, int $fps): int
    {
        $n = (int) round($secondsPerTurn * $fps);

        return max(8, (int) (4 * round($n / 4)));
    }

    /** @return float[] model rotation in degrees for each frame of one turn */
    public static function turntableAngles(int $frames): array
    {
        $out = [];
        for ($i = 0; $i < $frames; $i++) {
            $out[] = round(360.0 * $i / $frames, 6);
        }

        return $out;
    }

    /** Whole turns needed to fill the requested duration (at least one). */
    public static function loopCount(float $duration, float $secondsPerTurn): int
    {
        return max(1, (int) round($duration / max($secondsPerTurn, 0.1)));
    }

    /**
     * The four pyramid views on a square canvas of $size pixels.
     *
     * The screen lies flat under an upside-down pyramid, its top edge to the
     * north. Each face reflects the strip of screen nearest the person
     * standing at that side, so every view sits on the side facing its
     * viewer with the model's top pointing outwards. Each tile is a third of
     * the canvas; the middle third stays black under the pyramid's tip.
     *
     * $reflect = true prepares each tile so the reflection reads the right
     * way round (the south tile is flipped top to bottom, not turned), which
     * matters for lettering and for the direction of turn. false gives the
     * plain rotated layout most sample pyramid videos use.
     *
     * Each viewer also sees their own side of the model: the turntable frame
     * shown on a side is offset by a quarter turn per side (east sees the
     * model a quarter turn behind south, and so on).
     *
     * @return array<string, array{x:int, y:int, size:int, transform:string, frame_offset:int}>
     */
    public static function pyramidTiles(int $size, int $framesPerTurn, bool $reflect = true): array
    {
        $t = intdiv($size, 3);
        $mid = intdiv($size - $t, 2);
        $q = intdiv($framesPerTurn, 4);

        // ffmpeg filters, in image coordinates (y down).
        $transforms = $reflect
            ? ['south' => 'vflip', 'east' => 'transpose=3', 'north' => 'hflip', 'west' => 'transpose=0']
            : ['south' => 'hflip,vflip', 'east' => 'transpose=1', 'north' => 'null', 'west' => 'transpose=2'];

        return [
            'south' => ['x' => $mid, 'y' => $size - $t, 'size' => $t, 'transform' => $transforms['south'], 'frame_offset' => 0],
            'east' => ['x' => $size - $t, 'y' => $mid, 'size' => $t, 'transform' => $transforms['east'], 'frame_offset' => (4 * $q - $q) % max(1, $framesPerTurn)],
            'north' => ['x' => $mid, 'y' => 0, 'size' => $t, 'transform' => $transforms['north'], 'frame_offset' => (2 * $q) % max(1, $framesPerTurn)],
            'west' => ['x' => 0, 'y' => $mid, 'size' => $t, 'transform' => $transforms['west'], 'frame_offset' => $q % max(1, $framesPerTurn)],
        ];
    }

    /** Frame index a pyramid side shows at output frame $i. */
    public static function phaseFrame(int $i, int $offset, int $framesPerTurn): int
    {
        return (($i + $offset) % $framesPerTurn + $framesPerTurn) % $framesPerTurn;
    }

    /**
     * Light-field quilt parameters (the layout used by Looking Glass style
     * displays). The quilt is one image holding cols x rows views; each view
     * tile has the display's own aspect ratio. View 0 is the leftmost camera
     * and sits at the BOTTOM-LEFT of the quilt; views run left to right along
     * the bottom row, then row by row upwards.
     *
     * @return array{cols:int, rows:int, views:int, width:int, height:int, tile_w:int, tile_h:int, aspect:float, view_cone:float, suffix:string}
     */
    public static function quilt(int $cols, int $rows, int $width, int $height, float $aspect, float $viewCone): array
    {
        $cols = max(1, $cols);
        $rows = max(1, $rows);
        $tileW = intdiv($width, $cols);
        $tileH = intdiv($height, $rows);
        // Keep the tile at the display's aspect: shrink whichever side is too long.
        if ($aspect > 0 && abs($tileW / max(1, $tileH) - $aspect) > 0.01) {
            if ($tileW / $tileH > $aspect) {
                $tileW = (int) floor($tileH * $aspect);
            } else {
                $tileH = (int) floor($tileW / $aspect);
            }
        }

        return [
            'cols' => $cols, 'rows' => $rows, 'views' => $cols * $rows,
            'width' => $tileW * $cols, 'height' => $tileH * $rows,
            'tile_w' => $tileW, 'tile_h' => $tileH,
            'aspect' => $aspect, 'view_cone' => $viewCone,
            // File-name convention light-field players read: _qs{cols}x{rows}a{aspect}
            'suffix' => sprintf('_qs%dx%da%s', $cols, $rows, rtrim(rtrim(number_format($aspect, 4, '.', ''), '0'), '.')),
        ];
    }

    /**
     * Camera for each quilt view: cameras sit on a straight line, all looking
     * the same way (off-axis, not toed in), spread evenly across the view
     * cone. tan_offset moves the camera sideways by distance * tan_offset;
     * shift_x is the lens shift (fraction of frame width) that keeps the
     * model's centre plane fixed in every view, so it sits at the display's
     * focal plane.
     *
     * @return array<int, array{view:int, col:int, row:int, angle:float, tan_offset:float, shift_x:float}>
     */
    public static function quiltCameras(int $views, int $cols, float $viewCone, float $fovH): array
    {
        $out = [];
        $halfFov = tan(deg2rad($fovH) / 2);
        for ($i = 0; $i < $views; $i++) {
            $angle = $views > 1 ? -$viewCone / 2 + $viewCone * $i / ($views - 1) : 0.0;
            $tan = tan(deg2rad($angle));
            $out[] = [
                'view' => $i,
                'col' => $i % $cols,
                'row' => intdiv($i, $cols), // counted from the BOTTOM row
                'angle' => round($angle, 6),
                'tan_offset' => round($tan, 8),
                'shift_x' => round(-$tan / (2 * $halfFov), 8),
            ];
        }

        return $out;
    }

    /**
     * ffmpeg's tile filter fills left to right, TOP row first. The quilt's
     * view 0 is bottom-left, so feed the views top row first: this returns
     * the view index for each position in that feed order.
     *
     * @return int[]
     */
    public static function quiltFeedOrder(int $cols, int $rows): array
    {
        $order = [];
        for ($r = $rows - 1; $r >= 0; $r--) {
            for ($c = 0; $c < $cols; $c++) {
                $order[] = $r * $cols + $c;
            }
        }

        return $order;
    }

    /**
     * Filter graph for the pyramid video. Input 0..3 are the frame sequences
     * for south, east, north and west (already phase-shifted); each is scaled
     * to its tile, turned, and laid on a black canvas.
     */
    public static function pyramidFilter(int $size, int $fps, array $tiles, string $captionFilter = ''): string
    {
        $parts = ["color=c=black:s={$size}x{$size}:r={$fps}[bg]"];
        $last = 'bg';
        $i = 0;
        foreach (['south', 'east', 'north', 'west'] as $side) {
            $tile = $tiles[$side];
            $chain = "scale={$tile['size']}:{$tile['size']}".($captionFilter !== '' ? ",{$captionFilter}" : '').",{$tile['transform']}";
            $parts[] = "[{$i}:v]{$chain}[t{$i}]";
            $next = $i === 3 ? 'out' : "o{$i}";
            $parts[] = "[{$last}][t{$i}]overlay={$tile['x']}:{$tile['y']}:shortest=1[{$next}]";
            $last = $next;
            $i++;
        }

        return implode(';', $parts);
    }

    /**
     * Filter for a single view on black: the square render is centred on a
     * $width x $height canvas (16:9 for Pepper's ghost, square for a fan).
     */
    public static function singleViewFilter(int $width, int $height, string $captionFilter = ''): string
    {
        $side = min($width, $height);

        return "scale={$side}:{$side}".($captionFilter !== '' ? ",{$captionFilter}" : '')
            .",pad={$width}:{$height}:(ow-iw)/2:(oh-ih)/2:color=black";
    }

    /**
     * drawtext filter for the optional caption line, or '' when there is none.
     * The text is read from a file the renderer writes, so no caption can
     * break out of the filter graph (no escaping rules to get wrong).
     */
    public static function captionFilter(?string $textFile, string $fontFile): string
    {
        if (! $textFile || ! is_file($textFile) || ! is_file($fontFile) || preg_match('/[^A-Za-z0-9_\/.-]/', $textFile.$fontFile)) {
            return '';
        }

        return "drawtext=fontfile={$fontFile}:textfile={$textFile}:fontcolor=white:fontsize=h/24:x=(w-text_w)/2:y=h-text_h-h/30";
    }
}
