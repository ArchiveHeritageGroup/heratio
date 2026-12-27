<?php

/**
 * TrueScale - an object's real-world size in metres (heratio#1860).
 *
 * The headset view shows a model life-size when its real dimensions are known.
 * Two sources, in order:
 *   1. the dimensions recorded on the 3D model itself (object_3d_model
 *      real_width / real_height / real_depth + dimension_unit, heratio#1178);
 *   2. the object's measurements (museum_metadata.dimensions or .measurements),
 *      free text such as "H 32 x W 20 x D 11 cm" or "32 x 20 cm".
 * Returns null when neither gives a usable size; the viewer then treats the
 * model file's own units as metres, as glTF defines, and says so.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrueScale
{
    /** Metres per unit, keyed by the model_3d_units dropdown codes and common spellings. */
    public const UNITS = [
        'mm' => 0.001, 'millimetre' => 0.001, 'millimetres' => 0.001, 'millimeter' => 0.001, 'millimeters' => 0.001,
        'cm' => 0.01, 'centimetre' => 0.01, 'centimetres' => 0.01, 'centimeter' => 0.01, 'centimeters' => 0.01,
        'm' => 1.0, 'metre' => 1.0, 'metres' => 1.0, 'meter' => 1.0, 'meters' => 1.0,
        'in' => 0.0254, 'inch' => 0.0254, 'inches' => 0.0254, '"' => 0.0254,
        'ft' => 0.3048, 'foot' => 0.3048, 'feet' => 0.3048,
    ];

    /** @return array{w:?float,h:?float,d:?float,source:string}|null */
    public function metres(?object $model, int $ioId): ?array
    {
        $fromModel = $model ? $this->fromModel($model) : null;
        if ($fromModel) {
            return $fromModel;
        }

        return $ioId ? $this->fromMeasurements($ioId) : null;
    }

    /** @return array{w:?float,h:?float,d:?float,source:string}|null */
    public function fromModel(object $model): ?array
    {
        $factor = self::UNITS[strtolower(trim((string) ($model->dimension_unit ?? '')))] ?? null;
        if ($factor === null) {
            return null;
        }
        $dims = [];
        foreach (['w' => 'real_width', 'h' => 'real_height', 'd' => 'real_depth'] as $k => $col) {
            $v = isset($model->{$col}) && is_numeric($model->{$col}) ? (float) $model->{$col} : 0.0;
            $dims[$k] = $v > 0 ? round($v * $factor, 5) : null;
        }

        return array_filter($dims) ? $dims + ['source' => 'model'] : null;
    }

    /** @return array{w:?float,h:?float,d:?float,source:string}|null */
    public function fromMeasurements(int $ioId): ?array
    {
        try {
            if (! Schema::hasTable('museum_metadata')) {
                return null;
            }
            $row = DB::table('museum_metadata')->where('object_id', $ioId)->first(['dimensions', 'measurements']);
        } catch (\Throwable) {
            return null;
        }
        foreach (['dimensions', 'measurements'] as $col) {
            $parsed = $this->parse((string) ($row->{$col} ?? ''));
            if ($parsed) {
                return $parsed + ['source' => 'measurements'];
            }
        }

        return null;
    }

    /**
     * Read a measurement string. Labelled values (H/W/D, height/width/depth,
     * length) are taken by label; unlabelled "a x b x c" is read height x width
     * x depth, the usual museum order. The last unit named applies to numbers
     * that carry none.
     *
     * @return array{w:?float,h:?float,d:?float}|null
     */
    public function parse(string $text): ?array
    {
        $text = strtolower(str_replace(',', '.', trim($text)));
        if ($text === '' || ! preg_match_all('/(?:\b(h|w|d|l|height|width|depth|length|diameter|diam)\b[\s.:=]*)?(\d+(?:\.\d+)?)\s*(millimet(?:re|er)s?|centimet(?:re|er)s?|met(?:re|er)s?|inches|inch|feet|foot|mm|cm|m|in|ft|")?(?![a-z])/', $text, $m, PREG_SET_ORDER)) {
            return null;
        }
        $unit = null;
        foreach (array_reverse($m) as $hit) {
            if (! empty($hit[3])) {
                $unit = $hit[3];
                break;
            }
        }
        if ($unit === null) {
            return null;   // a size with no unit at all is not a size
        }
        $out = ['w' => null, 'h' => null, 'd' => null];
        $order = ['h', 'w', 'd'];
        $labels = ['h' => 'h', 'height' => 'h', 'w' => 'w', 'width' => 'w', 'l' => 'w', 'length' => 'w',
            'd' => 'd', 'depth' => 'd', 'diameter' => 'w', 'diam' => 'w'];
        $pos = 0;
        foreach ($m as $hit) {
            $value = (float) $hit[2] * (self::UNITS[$this->unitKey(! empty($hit[3]) ? $hit[3] : $unit)] ?? 0.0);
            $key = ! empty($hit[1]) ? $labels[$hit[1]] : ($order[$pos] ?? null);
            $pos++;
            if ($key !== null && $out[$key] === null && $value > 0) {
                $out[$key] = round($value, 5);
            }
        }

        return array_filter($out) ? $out : null;
    }

    private function unitKey(string $unit): string
    {
        return match (true) {
            str_starts_with($unit, 'millimet') => 'mm',
            str_starts_with($unit, 'centimet') => 'cm',
            str_starts_with($unit, 'met') => 'm',
            default => $unit,
        };
    }
}
