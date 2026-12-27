<?php

/**
 * HologramRenderer - turns a 3D model into a hologram export file (heratio#1859).
 *
 * Blender (CPU, Cycles, small sample count) renders the views on strict
 * black; ffmpeg lays them out and encodes. Runs only inside the queued
 * HologramRenderJob, never in a web request. Tests swap this class for a
 * fake, so they need neither Blender nor ffmpeg.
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

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class HologramRenderer
{
    public const FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

    /**
     * Render one export.
     *
     * $job keys: type, model_path, work_dir, output_base (path without
     * extension), options (array), quilt (array, for quilt_image), title,
     * credit_line, samples, threads, timeout.
     *
     * @return array{path:string, mime:string, size:int, properties:array}
     */
    public function render(array $job): array
    {
        $type = (string) $job['type'];
        $o = $job['options'];
        $work = rtrim((string) $job['work_dir'], '/');
        File::ensureDirectoryExists($work.'/frames');

        if ($type === 'quilt_image') {
            return $this->renderQuilt($job, $work);
        }

        $fps = (int) $o['fps'];
        $n = HologramLayout::framesPerTurn((float) $o['seconds_per_turn'], $fps);
        $loops = HologramLayout::loopCount((float) $o['duration'], (float) $o['seconds_per_turn']);
        $res = (int) $o['resolution'];
        $viewSize = $type === 'pyramid' ? intdiv($res, 3) : $res;

        $views = [];
        foreach (HologramLayout::turntableAngles($n) as $i => $angle) {
            $views[] = ['file' => sprintf('v%04d.png', $i), 'rotation' => $angle];
        }
        $this->blender($job, $work, $viewSize, $viewSize, $views, 30.0);

        $caption = $this->captionFile($work, $o['caption'] ?? null);
        $out = $job['output_base'].'.mp4';
        $cmd = ['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y'];

        if ($type === 'pyramid') {
            $tiles = HologramLayout::pyramidTiles($res, $n, (bool) ($o['reflect'] ?? true));
            foreach (['south', 'east', 'north', 'west'] as $side) {
                $dir = $this->phaseSequence($work, $side, $n, $tiles[$side]['frame_offset']);
                array_push($cmd, '-stream_loop', (string) ($loops - 1), '-framerate', (string) $fps, '-i', $dir.'/f%04d.png');
            }
            array_push($cmd, '-filter_complex', HologramLayout::pyramidFilter($res, $fps, $tiles, $caption), '-map', '[out]');
        } else {
            [$w, $h] = $type === 'peppers_ghost' ? [(int) (2 * round($res * 16 / 9 / 2)), $res] : [$res, $res];
            array_push($cmd, '-stream_loop', (string) ($loops - 1), '-framerate', (string) $fps, '-i', $work.'/frames/v%04d.png',
                '-vf', HologramLayout::singleViewFilter($w, $h, $caption));
        }

        array_push($cmd,
            '-frames:v', (string) ($n * $loops), '-r', (string) $fps,
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-pix_fmt', 'yuv420p',
            '-threads', (string) max(1, (int) ($job['threads'] ?? 4)), '-movflags', '+faststart', '-an',
            '-metadata', 'title='.mb_substr((string) ($job['title'] ?? ''), 0, 200),
            '-metadata', 'copyright='.mb_substr((string) ($job['credit_line'] ?? ''), 0, 500),
            '-metadata', 'comment='.mb_substr('Heratio hologram export ('.$type.'). '.(string) ($job['credit_line'] ?? ''), 0, 600),
            $out);
        $this->run($cmd, (int) ($job['timeout'] ?? 1500));

        return $this->result($out, 'video/mp4', ['frames_per_turn' => $n, 'turns' => $loops]);
    }

    private function renderQuilt(array $job, string $work): array
    {
        $q = $job['quilt'];
        $cams = HologramLayout::quiltCameras($q['views'], $q['cols'], (float) $q['view_cone'], 30.0);
        $views = array_map(fn ($c) => [
            'file' => sprintf('v%04d.png', $c['view']), 'rotation' => 0.0,
            'tan_offset' => $c['tan_offset'], 'shift_x' => $c['shift_x'],
        ], $cams);
        $this->blender($job, $work, $q['tile_w'], $q['tile_h'], $views, 30.0);

        // Link the views in the tile filter's feed order (top row first).
        File::ensureDirectoryExists($work.'/quilt');
        foreach (HologramLayout::quiltFeedOrder($q['cols'], $q['rows']) as $pos => $view) {
            @symlink($work.sprintf('/frames/v%04d.png', $view), $work.sprintf('/quilt/q%04d.png', $pos));
        }
        $out = $job['output_base'].$q['suffix'].'.png';
        $this->run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-framerate', '1', '-i', $work.'/quilt/q%04d.png',
            '-vf', "tile={$q['cols']}x{$q['rows']}", '-frames:v', '1', $out], (int) ($job['timeout'] ?? 1500));

        return $this->result($out, 'image/png', ['quilt' => $q]);
    }

    /** Write the Blender spec and run the CPU render. */
    private function blender(array $job, string $work, int $w, int $h, array $views, float $fovH): void
    {
        $o = $job['options'];
        $spec = [
            'input' => $job['model_path'], 'output_dir' => $work.'/frames',
            'width' => $w, 'height' => $h,
            'samples' => (int) ($job['samples'] ?? 24), 'threads' => (int) ($job['threads'] ?? 4),
            'lighting' => (string) ($o['lighting'] ?? 'studio'), 'fov_h' => $fovH,
            'elevation' => (float) ($o['elevation'] ?? 10), 'fill' => 0.8, 'views' => $views,
        ];
        file_put_contents($work.'/spec.json', json_encode($spec, JSON_PRETTY_PRINT));
        $script = dirname(__DIR__, 3).'/tools/3d-thumbnail/render_hologram.py';
        $this->run([$this->blenderBinary(), '--background', '--factory-startup', '--python-exit-code', '1', '--python', $script, '--', $work.'/spec.json'],
            (int) ($job['timeout'] ?? 1500));
    }

    /** Frame links for one pyramid side, shifted by its quarter-turn phase. */
    private function phaseSequence(string $work, string $side, int $n, int $offset): string
    {
        $dir = $work.'/'.$side;
        File::ensureDirectoryExists($dir);
        for ($i = 0; $i < $n; $i++) {
            @symlink($work.sprintf('/frames/v%04d.png', HologramLayout::phaseFrame($i, $offset, $n)), $dir.sprintf('/f%04d.png', $i));
        }

        return $dir;
    }

    private function captionFile(string $work, ?string $caption): string
    {
        $caption = trim(preg_replace('/\s+/u', ' ', (string) $caption));
        if ($caption === '') {
            return '';
        }
        file_put_contents($work.'/caption.txt', mb_substr($caption, 0, 120));

        return HologramLayout::captionFilter($work.'/caption.txt', self::FONT);
    }

    public function blenderBinary(): string
    {
        foreach (['/snap/bin/blender', '/usr/local/bin/blender', '/usr/bin/blender'] as $b) {
            if (is_executable($b)) {
                return $b;
            }
        }

        return 'blender';
    }

    /** True when the tools the renderer needs are on this host. */
    public function available(): bool
    {
        return $this->blenderBinary() !== 'blender' && is_executable('/usr/bin/ffmpeg');
    }

    private function run(array $cmd, int $timeout): void
    {
        $r = Process::timeout(max(60, $timeout))->run($cmd);
        if (! $r->successful()) {
            $err = trim($r->errorOutput()) ?: trim($r->output());
            throw new RuntimeException(basename($cmd[0]).' failed: '.mb_substr($err, -600));
        }
    }

    /** File facts for the export record (checked by file properties only). */
    private function result(string $path, string $mime, array $extra): array
    {
        if (! is_file($path) || filesize($path) < 100) {
            throw new RuntimeException('The render produced no output file.');
        }
        $props = $extra;
        $probe = Process::timeout(60)->run(['ffprobe', '-v', 'error', '-select_streams', 'v:0',
            '-show_entries', 'stream=codec_name,width,height,pix_fmt,nb_frames,avg_frame_rate:format=duration', '-of', 'json', $path]);
        if ($probe->successful()) {
            $j = json_decode($probe->output(), true) ?: [];
            $props['stream'] = $j['streams'][0] ?? [];
            $props['duration'] = isset($j['format']['duration']) ? (float) $j['format']['duration'] : null;
        }

        return ['path' => $path, 'mime' => $mime, 'size' => (int) filesize($path), 'properties' => $props];
    }
}
