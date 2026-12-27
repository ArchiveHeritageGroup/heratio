<?php

/**
 * heratio#1862 - guideline pack files offered for installation.
 *
 * The core registers its neutral starter pack. A market or language pack ships
 * in its own package and registers its file from that package's service
 * provider; `php artisan ahg:reparative-packs --sync` (and first boot) installs
 * any registered pack whose code and version are not installed yet.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

class PackRegistry
{
    /** @var array<string,true> */
    private static array $paths = [];

    public static function register(string $path): void
    {
        self::$paths[$path] = true;
    }

    /** @return list<string> */
    public static function paths(): array
    {
        return array_keys(self::$paths);
    }

    public static function corePack(): string
    {
        return dirname(__DIR__, 2).'/resources/packs/neutral-starter/guidelines.json';
    }
}
