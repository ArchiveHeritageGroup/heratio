<?php

/**
 * ReleaseOnce - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgCore\Support;

use AhgCore\Providers\AhgCoreServiceProvider;

/**
 * Runs a provider's "is it seeded yet?" check once per release instead of on
 * every request.
 *
 * Providers counted seed rows (COUNT(*), SHOW TRIGGERS) on every boot. The
 * answer only changes when a release ships new seeds, so once a check has
 * finished without throwing it is remembered in a PHP array file that opcache
 * holds, keyed by release version and database - the same keying as
 * SchemaExistenceCache, and the file name matches its glob, so a deploy starts
 * clean and `php artisan ahg:schema-cache-clear` forgets it by hand. What the
 * callback seeds is unchanged; only how often it is asked.
 *
 * Under unit tests nothing is remembered: every boot runs the check, as before.
 *
 * ponytail: a database restored to an older snapshot under the same release is
 * not re-seeded until a clear or the next deploy (restores carry their seeds).
 */
class ReleaseOnce
{
    private static ?array $done = null;

    private static ?string $path = null;

    /**
     * Run $check unless it already ran to completion under this release. It is
     * remembered unless it throws or returns false (e.g. "still missing, the
     * install failed - ask again later").
     */
    public static function run(string $key, callable $check): void
    {
        if (app()->runningUnitTests()) {
            $check();

            return;
        }
        if (isset(self::load()[$key])) {
            return;
        }
        if ($check() === false) { // throws or false -> not remembered, asked again next request
            return;
        }
        self::$done[$key] = 1;
        self::save();
    }

    public static function forget(): void
    {
        self::$done = null;
        self::$path = null;
    }

    private static function path(): string
    {
        return self::$path ??= str_replace('ahg-schema-', 'ahg-schema-seeded-', AhgCoreServiceProvider::schemaCachePath());
    }

    private static function load(): array
    {
        if (self::$done === null) {
            $d = is_file(self::path()) ? @include self::path() : null;
            self::$done = is_array($d) ? $d : [];
        }

        return self::$done;
    }

    private static function save(): void
    {
        // Keep keys another worker wrote since this one loaded the file.
        $disk = is_file(self::path()) ? @include self::path() : null;
        self::$done = (is_array($disk) ? $disk : []) + self::$done;
        $tmp = self::path().'.'.getmypid().'.tmp';
        if (@file_put_contents($tmp, '<?php return '.var_export(self::$done, true).';'."\n") !== false) {
            @chmod($tmp, 0664);
            @rename($tmp, self::path());
        }
    }
}
