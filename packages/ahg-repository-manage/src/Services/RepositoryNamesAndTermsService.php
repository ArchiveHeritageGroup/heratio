<?php

/**
 * Heratio - repository (ISDIAH) form: repeatable names and term fields.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRepositoryManage\Services;

use Illuminate\Support\Facades\DB;

/**
 * Saves what the repository edit form posts for Parallel / Other form(s) of
 * name (other_name, types 148 / 149) and for Type, Thematic area and
 * Geographic subregion (object_term_relation, taxonomies 38 / 72 / 73).
 * Split out of RepositoryService for heratio#1801 so that file does not grow.
 */
class RepositoryNamesAndTermsService
{
    public function __construct(private string $culture)
    {
    }

    /**
     * Save an other_name record (parallel or other form of name).
     */
    public function saveOtherName(int $objectId, string $name, int $typeId): void
    {
        if (trim($name) === '') {
            return;
        }

        $otherNameId = DB::table('other_name')->insertGetId([
            'object_id' => $objectId,
            'type_id' => $typeId,
            'source_culture' => $this->culture,
            'serial_number' => 0,
        ]);

        DB::table('other_name_i18n')->insert([
            'id' => $otherNameId,
            'culture' => $this->culture,
            'name' => trim($name),
        ]);
    }

    /**
     * Sync every name of one type (parallel or other form) with the list posted.
     * Both are repeatable in ISDIAH: names are matched by position, so the
     * first row posted updates the first stored name, extra rows are added and
     * names no longer posted are removed. A single string is one name.
     */
    public function syncOtherNames(int $objectId, array|string|null $names, int $typeId): void
    {
        $names = array_values(array_unique(array_filter(
            array_map(fn ($n) => trim((string) $n), (array) $names),
            fn ($n) => $n !== ''
        )));
        $existing = DB::table('other_name')
            ->where('object_id', $objectId)
            ->where('type_id', $typeId)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        foreach ($names as $i => $name) {
            if (! isset($existing[$i])) {
                $this->saveOtherName($objectId, $name, $typeId);

                continue;
            }
            DB::table('other_name_i18n')->updateOrInsert(
                ['id' => $existing[$i], 'culture' => $this->culture],
                ['name' => $name]
            );
        }

        $gone = array_slice($existing, count($names));
        if ($gone) {
            DB::table('other_name_i18n')->whereIn('id', $gone)->delete();
            DB::table('other_name')->whereIn('id', $gone)->delete();
        }
    }

    /**
     * Sync the posted Type, Thematic area and Geographic subregion terms.
     * Each field is only touched when the form posted it (the form posts an
     * empty marker so that clearing every term is saved too).
     */
    public function syncTermFields(int $repoId, array $data): void
    {
        foreach (self::TERM_FIELDS as $field => $taxonomyId) {
            $new = $this->newTermIds($taxonomyId, $data['new_terms'][$field] ?? null);
            if (array_key_exists($field, $data) || $new) {
                $this->syncTermRelations($repoId, $taxonomyId, array_merge((array) ($data[$field] ?? []), $new));
            }
        }
    }

    /** Form field => taxonomy (Repository Types, Thematic Area, Geographic Subregion). */
    public const TERM_FIELDS = ['repository_type_ids' => 38, 'thematic_area_ids' => 72, 'geographic_subregion_ids' => 73];

    /**
     * heratio#1802: terms typed in a field's "New terms" box, separated by
     * semicolons (place names contain commas). An existing term of the same
     * name (any case, spaces tidied) is reused; otherwise the term is created
     * in that taxonomy. Repository-scoped accounts may not add to the shared
     * vocabularies (heratio#1776), so their new names are skipped.
     */
    public function newTermIds(int $taxonomyId, ?string $typed): array
    {
        $ids = [];
        foreach (explode(';', (string) $typed) as $name) {
            $name = trim(preg_replace('/\s+/u', ' ', $name));
            if ($name !== '' && mb_strlen($name) <= 1024) {
                $ids[] = \AhgCore\Services\SubjectAccessPointService::findOrCreateTerm($name, $taxonomyId, $this->culture);
            }
        }

        return array_values(array_filter($ids));
    }

    /**
     * Make the record's terms of one taxonomy exactly the given term ids.
     * Ids that are not terms of that taxonomy are ignored; relations that stay
     * are left as they are (with any dates they carry).
     */
    public function syncTermRelations(int $objectId, int $taxonomyId, array $termIds): void
    {
        $wanted = DB::table('term')
            ->where('taxonomy_id', $taxonomyId)
            ->whereIn('id', array_map('intval', array_filter($termIds, 'is_numeric')))
            ->pluck('id')
            ->all();
        $current = DB::table('object_term_relation')
            ->join('term', 'term.id', '=', 'object_term_relation.term_id')
            ->where('object_term_relation.object_id', $objectId)
            ->where('term.taxonomy_id', $taxonomyId)
            ->pluck('object_term_relation.term_id', 'object_term_relation.id')
            ->all();

        $drop = array_keys(array_diff($current, $wanted));
        if ($drop) {
            DB::table('object_term_relation')->whereIn('id', $drop)->delete();
            DB::table('object')->whereIn('id', $drop)->delete();
        }
        foreach (array_diff($wanted, $current) as $termId) {
            $relId = DB::table('object')->insertGetId([
                'class_name' => 'QubitObjectTermRelation',
                'created_at' => now(),
                'updated_at' => now(),
                'serial_number' => 0,
            ]);
            DB::table('object_term_relation')->insert([
                'id' => $relId,
                'object_id' => $objectId,
                'term_id' => (int) $termId,
            ]);
        }
    }
}
