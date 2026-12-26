<?php

/**
 * AccessionRelatedDataService - the accession form's multi-row and linked
 * fields: alternative identifiers, ISAD Date(s), creators and linked
 * archival descriptions.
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

namespace AhgAccessionManage\Services;

use AhgCore\Constants\TermId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The accession form posted these four groups but store() and update() never
 * read them, so whatever was typed was lost. They are saved here the way the
 * AtoM accession edit action does (qtAccessionPlugin editAction +
 * alternativeIdentifiersComponent + sfIsadPluginEventComponent):
 *
 * - alternativeIdentifiers[n][id|identifierType|identifier|note]: other_name
 *   rows (type from taxonomy 82); a row needs a type and an identifier, rows
 *   not posted again are deleted.
 * - editEvents[n][id|type|date|startDate|endDate]: event rows on the
 *   accession (type from taxonomy 40); a row needs a type and one of the
 *   dates, rows not posted again are deleted.
 * - creators[]: actor ids, relation subject=actor object=accession type
 *   CREATION (111).
 * - information_objects[]: description ids, relation subject=description
 *   object=accession type ACCESSION (167).
 */
class AccessionRelatedDataService
{
    public const ALT_ID_TAXONOMY = 82;

    public const DATE_TYPE_TAXONOMY = 40;

    public function __construct(private string $culture = 'en') {}

    public function rules(): array
    {
        return [
            'alternativeIdentifiers' => 'nullable|array',
            'alternativeIdentifiers.*.id' => 'nullable|integer',
            'alternativeIdentifiers.*.identifierType' => ['nullable', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', self::ALT_ID_TAXONOMY)],
            'alternativeIdentifiers.*.identifier' => 'nullable|string|max:1024',
            'alternativeIdentifiers.*.note' => 'nullable|string|max:1024',
            'editEvents' => 'nullable|array',
            'editEvents.*.id' => 'nullable|integer',
            'editEvents.*.type' => ['nullable', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', self::DATE_TYPE_TAXONOMY)],
            'editEvents.*.date' => 'nullable|string|max:1024',
            'editEvents.*.startDate' => ['nullable', 'string', 'regex:/^\d{4}(-?\d{2}(-?\d{2})?)?$/'],
            'editEvents.*.endDate' => ['nullable', 'string', 'regex:/^\d{4}(-?\d{2}(-?\d{2})?)?$/'],
            'creators' => 'nullable|array',
            'creators.*' => 'integer|exists:actor,id',
            'information_objects' => 'nullable|array',
            'information_objects.*' => 'integer|exists:information_object,id',
        ];
    }

    /** Save every group the form posted. A group missing from the request is left alone. */
    public function saveFromRequest(int $accessionId, Request $request): void
    {
        if ($request->has('alternativeIdentifiers')) {
            $this->saveAlternativeIdentifiers($accessionId, (array) $request->input('alternativeIdentifiers', []));
        }
        if ($request->has('editEvents')) {
            $this->saveDates($accessionId, (array) $request->input('editEvents', []));
        }
        // A multi-select sends nothing when emptied, so the form carries a
        // marker field to tell "cleared" apart from "not on this form".
        if ($request->has('creators') || $request->has('creators_present')) {
            $this->syncRelations($accessionId, (array) $request->input('creators', []), TermId::RELATION_CREATION);
        }
        if ($request->has('information_objects') || $request->has('information_objects_present')) {
            $this->syncRelations($accessionId, (array) $request->input('information_objects', []), TermId::RELATION_ACCESSION);
            // heratio#1846: newly linked descriptions get provenance proposals.
            $proposals = new ProvenanceProposalService($this->culture);
            foreach ((array) $request->input('information_objects', []) as $ioId) {
                if ((int) $ioId > 0) {
                    $proposals->sync((int) $ioId);
                }
            }
        }
    }

    /** Values for the edit form. */
    public function formData(?int $accessionId): array
    {
        if (! $accessionId) {
            return ['altIdRows' => collect(), 'dateRows' => collect(), 'creatorOptions' => collect(), 'linkedInformationObjects' => collect()];
        }
        $svc = new AccessionService($this->culture);

        return [
            'altIdRows' => DB::table('other_name')
                ->leftJoin('other_name_i18n', fn ($j) => $j->on('other_name_i18n.id', '=', 'other_name.id')->where('other_name_i18n.culture', $this->culture))
                ->where('other_name.object_id', $accessionId)->orderBy('other_name.id')
                ->select('other_name.id', 'other_name.type_id', 'other_name_i18n.name', 'other_name_i18n.note')->get(),
            'dateRows' => DB::table('event')
                ->leftJoin('event_i18n', fn ($j) => $j->on('event_i18n.id', '=', 'event.id')->where('event_i18n.culture', $this->culture))
                ->where('event.object_id', $accessionId)->orderBy('event.id')
                ->select('event.id', 'event.type_id', 'event.start_date', 'event.end_date', 'event_i18n.date')->get(),
            'creatorOptions' => $svc->getCreators($accessionId),
            'linkedInformationObjects' => $svc->getInformationObjects($accessionId),
        ];
    }

    public function saveAlternativeIdentifiers(int $accessionId, array $rows): void
    {
        DB::transaction(function () use ($accessionId, $rows) {
            $existing = DB::table('other_name')->where('object_id', $accessionId)->pluck('id')->map('intval')->all();
            $kept = [];
            foreach ($rows as $row) {
                $typeId = (int) ($row['identifierType'] ?? 0);
                $value = trim((string) ($row['identifier'] ?? ''));
                if ($typeId <= 0 || $value === '') {
                    continue;
                }
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0 && in_array($id, $existing, true)) {
                    DB::table('other_name')->where('id', $id)->update(['type_id' => $typeId]);
                } else {
                    $id = (int) DB::table('other_name')->insertGetId([
                        'object_id' => $accessionId, 'type_id' => $typeId, 'source_culture' => $this->culture,
                    ]);
                }
                $note = trim((string) ($row['note'] ?? ''));
                DB::table('other_name_i18n')->updateOrInsert(
                    ['id' => $id, 'culture' => $this->culture],
                    ['name' => $value, 'note' => $note === '' ? null : $note]
                );
                $kept[] = $id;
            }
            $gone = array_values(array_diff($existing, $kept));
            if ($gone !== []) {
                DB::table('other_name_i18n')->whereIn('id', $gone)->delete();
                DB::table('other_name')->whereIn('id', $gone)->delete();
            }
        });
    }

    public function saveDates(int $accessionId, array $rows): void
    {
        DB::transaction(function () use ($accessionId, $rows) {
            $existing = DB::table('event')->where('object_id', $accessionId)->pluck('id')->map('intval')->all();
            $kept = [];
            foreach ($rows as $row) {
                $typeId = (int) ($row['type'] ?? 0);
                $display = trim((string) ($row['date'] ?? ''));
                $start = self::normaliseDate($row['startDate'] ?? null, false);
                $end = self::normaliseDate($row['endDate'] ?? null, true);
                if ($typeId <= 0 || ($display === '' && $start === null && $end === null)) {
                    continue;
                }
                $kept[] = $this->writeDate($accessionId, (int) ($row['id'] ?? 0), $existing, $typeId, $start, $end, $display);
            }
            $gone = array_values(array_diff($existing, $kept));
            if ($gone !== []) {
                // event and event_i18n cascade from object.
                DB::table('event_i18n')->whereIn('id', $gone)->delete();
                DB::table('event')->whereIn('id', $gone)->delete();
                DB::table('object')->whereIn('id', $gone)->delete();
            }
        });
    }

    private function writeDate(int $accessionId, int $id, array $existing, int $typeId, ?string $start, ?string $end, string $display): int
    {
        $values = ['type_id' => $typeId, 'start_date' => $start, 'end_date' => $end];
        if ($id > 0 && in_array($id, $existing, true)) {
            DB::table('event')->where('id', $id)->update($values);
            DB::table('object')->where('id', $id)->update(['updated_at' => now()]);
        } else {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('event')->insert($values + ['id' => $id, 'object_id' => $accessionId, 'source_culture' => $this->culture]);
        }
        DB::table('event_i18n')->updateOrInsert(['id' => $id, 'culture' => $this->culture], ['date' => $display === '' ? null : $display]);

        return $id;
    }

    /** YYYY, YYYY-MM, YYYY-MM-DD or YYYYMMDD to a full date; a partial end date runs to the end of its year or month. */
    public static function normaliseDate($value, bool $isEnd): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (! in_array(strlen($digits), [4, 6, 8], true)) {
            return null;
        }
        $y = (int) substr($digits, 0, 4);
        $m = strlen($digits) >= 6 ? (int) substr($digits, 4, 2) : ($isEnd ? 12 : 1);
        $d = strlen($digits) === 8 ? (int) substr($digits, 6, 2) : ($isEnd ? (int) date('t', mktime(0, 0, 0, max(1, min(12, $m)), 1, $y)) : 1);

        return checkdate($m, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : null;
    }

    /**
     * "Add accrual" opens the create form with ?accession=<parent slug>; the
     * new accession becomes an accrual of that parent (relation
     * subject=accrual object=parent type ACCRUAL, as AtoM). An accrual of an
     * accrual is refused, as in AtoM.
     */
    public function linkAccrual(int $accessionId, string $parentSlug): void
    {
        $parentId = $parentSlug === '' ? 0 : (int) DB::table('slug')->join('accession', 'accession.id', '=', 'slug.object_id')
            ->where('slug.slug', $parentSlug)->value('accession.id');
        $parentIsAccrual = DB::table('relation')->where('subject_id', $parentId)->where('type_id', TermId::RELATION_ACCRUAL)->exists();
        if ($parentId <= 0 || $parentId === $accessionId || $parentIsAccrual) {
            return;
        }
        $relId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('relation')->insert([
            'id' => $relId, 'subject_id' => $accessionId, 'object_id' => $parentId,
            'type_id' => TermId::RELATION_ACCRUAL, 'source_culture' => $this->culture,
        ]);
    }

    /** Make the set of relation subjects of this type on the accession exactly $subjectIds. */
    public function syncRelations(int $accessionId, array $subjectIds, int $typeId): void
    {
        $wanted = array_values(array_unique(array_filter(array_map('intval', $subjectIds), fn ($v) => $v > 0)));
        DB::transaction(function () use ($accessionId, $wanted, $typeId) {
            $current = DB::table('relation')->where('object_id', $accessionId)->where('type_id', $typeId)->pluck('subject_id', 'id')->map('intval')->all();
            $drop = array_keys(array_diff($current, $wanted));
            if ($drop !== []) {
                DB::table('relation_i18n')->whereIn('id', $drop)->delete();
                DB::table('relation')->whereIn('id', $drop)->delete();
                DB::table('object')->whereIn('id', $drop)->delete();
            }
            foreach (array_diff($wanted, $current) as $subjectId) {
                $relId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
                DB::table('relation')->insert([
                    'id' => $relId, 'subject_id' => $subjectId, 'object_id' => $accessionId,
                    'type_id' => $typeId, 'source_culture' => $this->culture,
                ]);
            }
        });
    }
}
