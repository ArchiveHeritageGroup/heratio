<?php

/**
 * IngestVocabulary - the option lists of the ingest wizard.
 *
 * The codes are the values the wizard acts on (a sector picks a record
 * writer, a standard picks the target fields), so only known codes are
 * offered; their labels, order and whether they are switched on come from
 * the Dropdown Manager. Before (QA, 8 Dec 2026) the lists were literal
 * arrays in the Blade, and the new-parent level list was four hard-coded
 * English names instead of the levels of description in use.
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

namespace AhgIngest\Services;

use AhgCore\Support\DropdownOptions;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

class IngestVocabulary
{
    /** Which sectors each standard serves (behaviour, used by the form script). */
    public const STANDARD_SECTORS = [
        'isadg' => 'archive,library', 'dc' => 'archive,library,museum,gallery,dam', 'rad' => 'archive',
        'dacs' => 'archive', 'mods' => 'library', 'spectrum' => 'museum', 'cco' => 'gallery',
    ];

    public static function sectors(): array
    {
        return self::known('ingest_sector', [
            'archive' => __('Archive'), 'museum' => __('Museum'), 'library' => __('Library'), 'gallery' => __('Gallery'), 'dam' => __('DAM'),
        ]);
    }

    public static function standards(): array
    {
        return self::known('ingest_standard', [
            'isadg' => 'ISAD(G)', 'dc' => 'Dublin Core', 'rad' => 'RAD', 'dacs' => 'DACS', 'mods' => 'MODS',
            'spectrum' => __('Museum procedures'), 'cco' => 'CCO',
        ]);
    }

    public static function publicationStatuses(): array
    {
        return self::known('ingest_publication_status', [
            'draft' => __('Draft (staff only)'), 'published' => __('Published (visible to the public)'),
        ]);
    }

    public static function matchStrategies(): array
    {
        return self::known('ingest_do_match_strategy', [
            'filename' => __('Match by filename'), 'legacyId' => __('Match by legacyId'), 'title' => __('Match by title'),
        ]);
    }

    /** Levels of description (taxonomy 34) by name, the value a new parent is created with. */
    public static function levels(): array
    {
        $names = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', app()->getLocale(), required: true))
            ->where('term.taxonomy_id', 34)
            ->orderBy('term.lft')->orderBy('term.id')
            ->get([I18nFallback::col('term_i18n', 'name', 'name')])->pluck('name')
            ->filter(fn ($n) => (string) $n !== '')->unique()->values()->all();

        return array_combine($names, $names) ?: [];
    }

    /** "Fonds" in the user's language, when the site has that level. */
    public static function defaultParentLevel(): string
    {
        $id = IngestFields::levelId('Fonds');

        return $id ? (string) I18nFallback::value('term_i18n', $id, 'name', app()->getLocale()) : '';
    }

    private static function known(string $taxonomy, array $known): array
    {
        return array_intersect_key(DropdownOptions::resolve($taxonomy, []), $known) ?: $known;
    }
}
