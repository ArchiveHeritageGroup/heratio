<?php

/**
 * InterfaceLanguages - the languages the interface is offered in.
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

use Illuminate\Support\Facades\DB;

/**
 * The languages Heratio ships and the ones a site has switched on.
 *
 * A language is on when the setting table has an editable row for it with
 * scope "i18n_languages" and the code as its name: what the language menu,
 * SetLocale and Admin > Settings > Languages read. With no rows at all, every
 * shipped language is on.
 */
class InterfaceLanguages
{
    /** Names PHP's own language data does not know. */
    private const NAMES = ['ca@valencia' => 'Catalan (Valencia)', 'khi' => 'Khoisan (family)', 'kj' => 'Oshikwanyama'];

    /** @return array<string,string> code => English name, for every lang/*.json */
    public static function shipped(): array
    {
        $out = [];
        foreach (glob(base_path('lang/*.json')) ?: [] as $file) {
            $code = basename($file, '.json');
            if ($code[0] !== '_') {
                $out[$code] = self::name($code);
            }
        }
        asort($out);

        return $out;
    }

    /** @return list<string> codes that are switched on */
    public static function enabled(): array
    {
        $codes = DB::table('setting')->where('scope', 'i18n_languages')->where('editable', 1)
            ->orderBy('name')->pluck('name')->map(fn ($c) => (string) $c)->all();

        return $codes ?: array_keys(self::shipped());
    }

    /** Switch a language on. False when it already is. */
    public static function enable(string $code): bool
    {
        $row = DB::table('setting')->where('scope', 'i18n_languages')->where('name', $code)->first(['id', 'editable']);
        if ($row) {
            return ! $row->editable && DB::table('setting')->where('id', $row->id)->update(['editable' => 1]) > 0;
        }
        $culture = app()->getLocale();
        $id = DB::table('setting')->insertGetId([
            'name' => $code, 'scope' => 'i18n_languages', 'editable' => 1, 'deleteable' => 1,
            'source_culture' => $culture, 'serial_number' => 0,
        ]);
        DB::table('setting_i18n')->insert(['id' => $id, 'culture' => $culture, 'value' => $code]);

        return true;
    }

    /** English name. */
    public static function name(string $code): string
    {
        $name = self::NAMES[$code] ?? LanguageOptions::translationTargets()[$code]
            ?? (class_exists(\Locale::class) ? (string) \Locale::getDisplayName($code, 'en') : '');

        return $name === '' || $name === $code ? strtoupper($code) : $name;
    }
}
