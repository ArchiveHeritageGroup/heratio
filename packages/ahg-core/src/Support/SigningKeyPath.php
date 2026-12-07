<?php

/**
 * SigningKeyPath - where the install's Ed25519 signing key lives
 * (config heratio.keys_path, env HERATIO_KEYS_PATH, default storage/keys).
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

namespace AhgCore\Support;

class SigningKeyPath
{
    public static function dir(): string
    {
        $dir = function_exists('config') ? (string) config('heratio.keys_path', '') : '';

        return rtrim($dir !== '' ? $dir : storage_path('keys'), '/');
    }

    public static function secret(): string
    {
        return self::dir().'/inference-signing.sk';
    }

    public static function public(): string
    {
        return self::dir().'/inference-signing.pk';
    }
}
