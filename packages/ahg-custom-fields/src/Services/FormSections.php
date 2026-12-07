<?php

/**
 * FormSections - open the collapsed form sections that hold fields in error.
 *
 * The gallery and museum edit forms keep most fields in collapsed accordion
 * sections. When a save is refused because the chosen Object Template has
 * empty required fields, the cataloguer came back to a form whose missing
 * fields were all out of sight. The edit views pass their rendered form
 * through openFor() with the refused field names; every section holding one
 * of them is rendered open, its toggle shows it open, and the section carries
 * data-opened-for-errors="1" so a test (or a screen reader user's tooling)
 * can see which sections were opened and why.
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

namespace AhgCustomFields\Services;

final class FormSections
{
    public const MARKER = 'data-opened-for-errors';

    /** Start of a section pane: <div id="..." class="accordion-collapse collapse ...". */
    private const PANE = '<div id="([^"]+)" class="accordion-collapse collapse([^"]*)"';

    /**
     * $html with every section that holds a field named in $fields (by its
     * data-field attribute) rendered open. A pane runs to the start of the
     * next pane, which is how the forms lay them out (panes do not nest).
     *
     * @param  array<int, string>  $fields
     */
    public static function openFor(string $html, array $fields): string
    {
        $fields = array_values(array_filter(array_map('strval', $fields), fn ($f) => $f !== ''));
        if ($fields === []) {
            return $html;
        }

        $parts = preg_split('/(?='.self::PANE.')/', $html);
        $opened = [];
        foreach ($parts as $i => $part) {
            if (! preg_match('/^'.self::PANE.'/', $part, $m) || ! self::holdsAny($part, $fields)) {
                continue;
            }
            $opened[] = $m[1];
            $class = preg_match('/(^|\s)show(\s|$)/', $m[2]) ? $m[2] : $m[2].' show';
            $parts[$i] = '<div id="'.$m[1].'" class="accordion-collapse collapse'.$class.'" '.self::MARKER.'="1"'
                .substr($part, strlen($m[0]));
        }
        $html = implode('', $parts);

        foreach ($opened as $id) {
            $html = (string) preg_replace_callback(
                '/<button\b[^>]*data-bs-target="#'.preg_quote($id, '/').'"[^>]*>/',
                fn ($b) => str_replace(['accordion-button collapsed', 'aria-expanded="false"'], ['accordion-button', 'aria-expanded="true"'], $b[0]),
                $html
            );
        }

        return $html;
    }

    private static function holdsAny(string $part, array $fields): bool
    {
        foreach ($fields as $field) {
            if (str_contains($part, 'data-field="'.$field.'"')) {
                return true;
            }
        }

        return false;
    }
}
