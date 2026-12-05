<?php

namespace AhgCore\Support;

/**
 * Return-to targets taken from a request ("return", "back") must stay on this
 * site. Only a relative path beginning with a single "/" is accepted: no
 * scheme, no "//host", no backslash (browsers read "/\host" as "//host") and
 * no control characters. Anything else falls back.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */
final class LocalRedirect
{
    public static function path(mixed $url, string $fallback = '/'): string
    {
        if (! is_string($url) || $url === '' || $url[0] !== '/') {
            return $fallback;
        }
        if (str_starts_with($url, '//') || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return $fallback;
        }

        return $url;
    }
}
