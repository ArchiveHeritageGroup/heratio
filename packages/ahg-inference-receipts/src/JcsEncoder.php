<?php

declare(strict_types=1);

namespace AhgInferenceReceipts;

use InvalidArgumentException;

/**
 * RFC 8785 JSON Canonicalization Scheme (JCS) encoder.
 *
 * Produces a deterministic UTF-8 byte sequence for any JSON-serializable
 * PHP value, so that two implementations always agree on the bytes to
 * hash or sign.
 *
 * Rules implemented:
 *   - Object keys sorted lexicographically by UTF-16 code units (RFC 8785 §3.2.3)
 *   - No insignificant whitespace
 *   - Numbers serialized per ECMA-262 7.1.12.1 (shortest round-trip)
 *   - Strings escaped per JCS minimal rules (only " \ and U+0000..U+001F)
 *   - Arrays: element order preserved
 *
 * Limits:
 *   - Resources, closures, and non-stdClass objects are rejected.
 *   - Recursive structures are rejected.
 *   - NaN / +/-Infinity are rejected (per JSON spec).
 */
final class JcsEncoder
{
    public static function encode(mixed $value): string
    {
        return self::serialize($value, 0);
    }

    private static function serialize(mixed $value, int $depth): string
    {
        if ($depth > 512) {
            throw new InvalidArgumentException('JCS encoder: structure too deep (max 512)');
        }

        if ($value === null) {
            return 'null';
        }

        if ($value === true) {
            return 'true';
        }

        if ($value === false) {
            return 'false';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return self::serializeFloat($value);
        }

        if (is_string($value)) {
            return self::serializeString($value);
        }

        if (is_array($value)) {
            return self::serializeArrayOrObject($value, $depth);
        }

        if (is_object($value)) {
            if ($value instanceof \stdClass && get_object_vars($value) === []) {
                return '{}';
            }
            $arr = json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
            return self::serialize($arr, $depth);
        }

        throw new InvalidArgumentException('JCS encoder: unsupported type ' . get_debug_type($value));
    }

    private static function serializeFloat(float $value): string
    {
        if (is_nan($value) || is_infinite($value)) {
            throw new InvalidArgumentException('JCS encoder: NaN / Infinity not permitted');
        }

        if ($value == 0.0) {
            return '0';
        }

        // Shortest round-trip digits from PHP (serialize_precision -1), then
        // laid out by the ECMA-262 Number::toString rules that RFC 8785 adopts.
        // The earlier version kept PHP's "5.0e-324" mantissa and cut decimals
        // at 20 places, which broke RFC 8785 Appendix B vectors.
        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        $str = json_encode(abs($value));
        ini_set('serialize_precision', (string) $previous);

        if ($str === false) {
            throw new InvalidArgumentException('JCS encoder: cannot serialize float');
        }

        $parts = preg_split('/[eE]/', $str, 2);
        [$int, $frac] = array_pad(explode('.', $parts[0], 2), 2, '');
        $digits = $int . $frac;
        $n = strlen($int) + (int) ($parts[1] ?? 0);
        $trimmed = ltrim($digits, '0');
        $n -= strlen($digits) - strlen($trimmed);
        $digits = rtrim($trimmed, '0');
        $k = strlen($digits);

        if ($k <= $n && $n <= 21) {
            $out = $digits . str_repeat('0', $n - $k);
        } elseif (0 < $n && $n <= 21) {
            $out = substr($digits, 0, $n) . '.' . substr($digits, $n);
        } elseif (-6 < $n && $n <= 0) {
            $out = '0.' . str_repeat('0', -$n) . $digits;
        } else {
            $e = $n - 1;
            $out = ($k === 1 ? $digits : $digits[0] . '.' . substr($digits, 1))
                . 'e' . ($e < 0 ? '-' : '+') . abs($e);
        }

        return ($value < 0 ? '-' : '') . $out;
    }

    private static function serializeString(string $value): string
    {
        $out = '"';
        $len = strlen($value);

        for ($i = 0; $i < $len; $i++) {
            $c = $value[$i];
            $o = ord($c);

            if ($c === '"') {
                $out .= '\\"';
            } elseif ($c === '\\') {
                $out .= '\\\\';
            } elseif ($o === 0x08) {
                $out .= '\\b';
            } elseif ($o === 0x09) {
                $out .= '\\t';
            } elseif ($o === 0x0A) {
                $out .= '\\n';
            } elseif ($o === 0x0C) {
                $out .= '\\f';
            } elseif ($o === 0x0D) {
                $out .= '\\r';
            } elseif ($o < 0x20) {
                $out .= sprintf('\\u%04x', $o);
            } else {
                $out .= $c;
            }
        }

        return $out . '"';
    }

    private static function serializeArrayOrObject(array $value, int $depth): string
    {
        if ($value === []) {
            return '[]';
        }

        if (array_is_list($value)) {
            $parts = [];
            foreach ($value as $item) {
                $parts[] = self::serialize($item, $depth + 1);
            }
            return '[' . implode(',', $parts) . ']';
        }

        // PHP turns a numeric-string key such as "1" into int 1 (json_decode
        // does this for RFC 8785's own sorting example), so key it back as text.
        $keys = array_map('strval', array_keys($value));

        usort($keys, [self::class, 'compareUtf16']);

        $parts = [];
        foreach ($keys as $k) {
            $parts[] = self::serializeString($k) . ':' . self::serialize($value[$k], $depth + 1);
        }

        return '{' . implode(',', $parts) . '}';
    }

    private static function compareUtf16(string $a, string $b): int
    {
        if ($a === $b) {
            return 0;
        }

        $aU = mb_convert_encoding($a, 'UTF-16BE', 'UTF-8');
        $bU = mb_convert_encoding($b, 'UTF-16BE', 'UTF-8');

        if ($aU === false || $bU === false) {
            return strcmp($a, $b);
        }

        return strcmp($aU, $bU);
    }
}
