<?php

/**
 * HtrPathGuard - the HTR tools take file and folder paths from the browser
 * (serve an image, load a folder, list a directory, read a spreadsheet). Every
 * such path must lie inside the HTR folders; anything else is refused.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgAiServices\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SECURITY (4 Dec 2026): the HTR routes allowed any path under /mnt/ and /tmp/,
 * and one served non-images raw, so anyone with an editor or administrator
 * login (the public demo login included) could download NAS backups, database
 * dumps and internal folders, or list any directory. Paths are now confined to
 * the HTR folders (config heratio.htr_roots); /tmp only for image files.
 */
class HtrPathGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! str_contains('/'.$request->path().'/', '/htr/')) {
            return $next($request);
        }
        foreach ($this->pathValues($request->all()) as $value) {
            if (! self::allowed($value)) {
                return $request->expectsJson() || $request->ajax()
                    ? response()->json(['success' => false, 'error' => 'That location is outside the HTR folders.'], 403)
                    : abort(403, 'That location is outside the HTR folders.');
            }
        }

        return $next($request);
    }

    /** Every request value that is an absolute path, at any depth. */
    private function pathValues(array $input): array
    {
        $out = [];
        array_walk_recursive($input, function ($v) use (&$out) {
            if (is_string($v) && str_starts_with($v, '/')) {
                $out[] = $v;
            }
        });

        return $out;
    }

    /** The configured HTR folders, resolved, each ending in a slash. */
    public static function roots(): array
    {
        $roots = (array) config('heratio.htr_roots', []);

        return array_values(array_filter(array_map(function ($r) {
            $real = realpath((string) $r);

            return $real ? rtrim($real, '/').'/' : null;
        }, $roots)));
    }

    /**
     * A path the HTR tools may touch: inside an HTR folder, or an image file
     * in the temp folder. A path that does not exist yet is judged by its
     * nearest existing parent, so new output files inside the roots still work.
     */
    public static function allowed(string $path): bool
    {
        $probe = $path;
        while ($probe !== '' && $probe !== '/' && ! file_exists($probe)) {
            $probe = dirname($probe);
        }
        $real = realpath($probe);
        if (! $real) {
            return false;
        }
        $real = is_dir($real) ? rtrim($real, '/').'/' : $real;
        foreach (self::roots() as $root) {
            if (str_starts_with($real, $root)) {
                return true;
            }
        }
        $tmp = rtrim((string) realpath(sys_get_temp_dir()), '/').'/';

        return $real === realpath($path) && str_starts_with($real, $tmp) && is_file($real) && self::isImage($real);
    }

    public static function isImage(string $file): bool
    {
        return is_file($file) && @getimagesize($file) !== false;
    }
}
