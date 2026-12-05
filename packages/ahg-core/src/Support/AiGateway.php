<?php

/**
 * AiGateway - the one place the AI gateway address comes from.
 *
 * The base is config('heratio.ai_gateway_url') (HERATIO_AI_GATEWAY_URL), for
 * example https://gateway.example/ai/v1. url('/translate') appends a path to
 * that base. When the base is not configured every helper returns '' so the
 * caller reports "not configured" instead of calling a host baked into code.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Support;

final class AiGateway
{
    /** The configured base (for example https://gateway.example/ai/v1), no trailing slash; '' when unset. */
    public static function base(): string
    {
        return rtrim(trim((string) config('heratio.ai_gateway_url', '')), '/');
    }

    /** Base plus path ('' when the base is unset). url('') is the base itself. */
    public static function url(string $path = ''): string
    {
        $base = self::base();
        if ($base === '') {
            return '';
        }
        $path = ltrim($path, '/');

        return $path === '' ? $base : $base.'/'.$path;
    }

    /** scheme://host[:port] of the base ('' when unset). */
    public static function origin(): string
    {
        $p = parse_url(self::base());
        if (! is_array($p) || empty($p['host'])) {
            return '';
        }

        return ($p['scheme'] ?? 'https').'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
    }

    /** Host name of the base ('' when unset). */
    public static function host(): string
    {
        return (string) (parse_url(self::base(), PHP_URL_HOST) ?: '');
    }
}
