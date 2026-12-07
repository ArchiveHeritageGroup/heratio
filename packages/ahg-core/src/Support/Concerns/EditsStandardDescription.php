<?php

/**
 * EditsStandardDescription - the plumbing shared by the per-standard
 * description editors (DACS, RAD, RiC-O, Dublin Core, MODS manage packages).
 *
 * Private audit H-25 measured the five controllers carrying the same record
 * lookup, access-point reads, form dropdowns and save steps, cloned one from
 * another. This trait holds those pieces once. Each controller still decides
 * which fields it reads and writes, in which order, with which taxonomy and
 * which redirect - the standard's own semantics stay in the controller.
 *
 * The host class must also use LoadsObjectProperties (property reads).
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

namespace AhgCore\Support\Concerns;

use AhgCore\Support\I18nFallback;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait EditsStandardDescription
{
    /** Every information_object_i18n text column the editors load. */
    private const IO_I18N_FIELDS = [
        'title', 'alternate_title', 'edition', 'extent_and_medium', 'archival_history', 'acquisition',
        'scope_and_content', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
        'reproduction_conditions', 'physical_characteristics', 'finding_aids', 'location_of_originals',
        'location_of_copies', 'related_units_of_description', 'institution_responsible_identifier',
        'rules', 'sources', 'revision_history',
    ];

    // ------------------------------------------------------------ edit (GET/POST)

    /** The record behind an edit URL, in the active culture only (no fallback). */
    private function findIoForEdit(string $slug, string $culture): ?object
    {
        return DB::table('information_object')
            ->join('information_object_i18n', 'information_object.id', '=', 'information_object_i18n.id')
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->where('information_object_i18n.culture', $culture)
            ->select(array_merge(
                array_map(fn ($c) => 'information_object.'.$c, [
                    'id', 'identifier', 'level_of_description_id', 'collection_type_id', 'repository_id',
                    'parent_id', 'description_status_id', 'description_detail_id', 'description_identifier',
                    'source_standard', 'display_standard_id', 'source_culture',
                ]),
                array_map(fn ($c) => 'information_object_i18n.'.$c, self::IO_I18N_FIELDS),
                ['object.created_at', 'object.updated_at', 'slug.slug'],
            ))
            ->first();
    }

    /**
     * The POST half of edit(): validate the title, save through persist(), and
     * redirect back to the form with the standard's success message. RiC-O
     * passes $customFields = false (it has never carried custom fields).
     */
    private function saveEditForm(Request $request, object $io, string $slug, string $route, string $message, bool $customFields = true)
    {
        $request->validate(['title' => 'required|string|max:65535']);
        if ($customFields) {
            \AhgCustomFields\Services\CustomFieldService::validateRequest($request);
        }
        $this->persist($io->id, $request);
        if ($customFields) {
            \AhgCustomFields\Services\CustomFieldService::saveFromRequest((int) $io->id, $request); // heratio#1530
        }

        return redirect()->route($route, ['slug' => $slug])->with('success', $message);
    }

    /** All of the record's events with type, dates, display date and agent name. */
    private function eventsWithActors(int $ioId, string $culture): Collection
    {
        return $this->attachActorNames(DB::table('event')
            ->join('event_i18n', 'event.id', '=', 'event_i18n.id')
            ->where('event.object_id', $ioId)
            ->where('event_i18n.culture', $culture)
            ->select('event.id', 'event.type_id', 'event.actor_id', 'event.start_date', 'event.end_date', 'event_i18n.date as date_display', 'event_i18n.name as event_name')
            ->get(), $culture);
    }

    private function attachActorNames(Collection $events, string $culture): Collection
    {
        foreach ($events as $evt) {
            $evt->actor_name = $evt->actor_id
                ? DB::table('actor_i18n')->where('id', $evt->actor_id)->where('culture', $culture)->value('authorized_form_of_name')
                : null;
        }

        return $events;
    }

    /** Creators: the actors on the record's creation events (type 111). */
    private function creatorsOf(int $ioId, string $culture): Collection
    {
        return DB::table('event')
            ->join('actor', 'event.actor_id', '=', 'actor.id')
            ->join('actor_i18n', 'event.actor_id', '=', 'actor_i18n.id')
            ->where('event.object_id', $ioId)
            ->where('event.type_id', 111)
            ->where('actor_i18n.culture', $culture)
            ->whereNotNull('event.actor_id')
            ->select('event.actor_id as id', 'actor_i18n.authorized_form_of_name as name')
            ->distinct()
            ->get();
    }

    private function notesOf(int $ioId, string $culture): Collection
    {
        return DB::table('note')
            ->join('note_i18n', 'note.id', '=', 'note_i18n.id')
            ->where('note.object_id', $ioId)
            ->where('note_i18n.culture', $culture)
            ->select('note.id', 'note.type_id', 'note_i18n.content')
            ->get();
    }

    /** Linked terms of one taxonomy, in the active culture only. */
    private function termAccessPoints(int $ioId, int $taxonomyId, string $culture): Collection
    {
        return DB::table('object_term_relation')
            ->join('term_i18n', 'object_term_relation.term_id', '=', 'term_i18n.id')
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $ioId)
            ->where('term.taxonomy_id', $taxonomyId)
            ->where('term_i18n.culture', $culture)
            ->select('term.id as term_id', 'term_i18n.name')
            ->get();
    }

    /** Name access points (relation type 161), in the active culture only. */
    private function nameAccessPoints(int $ioId, string $culture): Collection
    {
        return DB::table('relation')
            ->join('actor_i18n', 'relation.object_id', '=', 'actor_i18n.id')
            ->where('relation.subject_id', $ioId)
            ->where('relation.type_id', 161)
            ->where('actor_i18n.culture', $culture)
            ->select('relation.object_id as actor_id', 'actor_i18n.authorized_form_of_name as name')
            ->get();
    }

    private function alternativeIdentifiers(int $ioId, string $culture): Collection
    {
        return DB::table('property')
            ->join('property_i18n', 'property.id', '=', 'property_i18n.id')
            ->where('property.object_id', $ioId)
            ->where('property.name', 'alternativeIdentifiers')
            ->where('property_i18n.culture', $culture)
            ->select('property_i18n.value')
            ->get();
    }

    private function publicationStatusId(int $ioId): ?int
    {
        $st = DB::table('status')->where('object_id', $ioId)->where('type_id', 158)->value('status_id');

        return $st ? (int) $st : null;
    }

    /** Related units of description (relation type 173); empty if the read fails. */
    private function relatedMaterialDescriptions(int $ioId, string $culture): Collection
    {
        try {
            return DB::table('relation')
                ->join('information_object_i18n', 'relation.object_id', '=', 'information_object_i18n.id')
                ->join('slug', 'relation.object_id', '=', 'slug.object_id')
                ->where('relation.subject_id', $ioId)
                ->where('relation.type_id', 173)
                ->where('information_object_i18n.culture', $culture)
                ->select('relation.object_id as id', 'information_object_i18n.title', 'slug.slug')
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    /** ['parentTitle' => ..., 'parentSlug' => ...]; nulls for top-level records. */
    private function parentLink(object $io, string $culture): array
    {
        $parent = null;
        if ($io->parent_id && $io->parent_id != 1) {
            $parent = DB::table('information_object')
                ->join('information_object_i18n', 'information_object.id', '=', 'information_object_i18n.id')
                ->join('slug', 'information_object.id', '=', 'slug.object_id')
                ->where('information_object.id', $io->parent_id)
                ->where('information_object_i18n.culture', $culture)
                ->select('information_object_i18n.title', 'slug.slug')
                ->first();
        }

        return ['parentTitle' => $parent?->title, 'parentSlug' => $parent?->slug];
    }

    // -------------------------------------------------- fields partial (#1425)

    /** The record for the dynamic-standard partial, with culture fallback. */
    private function findIoForPartial(string $slug, string $culture): ?object
    {
        return DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->select(array_merge(
                ['information_object.*'],
                array_map(fn ($c) => I18nFallback::col('information_object_i18n', $c, $c), self::IO_I18N_FIELDS),
                ['slug.slug'],
            ))
            ->first();
    }

    /** Linked terms of one taxonomy, with culture fallback. */
    private function fallbackTermAccessPoints(int $ioId, int $taxonomyId, string $culture): Collection
    {
        return DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $ioId)->where('term.taxonomy_id', $taxonomyId)
            ->select('term.id as term_id', I18nFallback::col('term_i18n', 'name', 'name'))->get();
    }

    /** Name access points with culture fallback; RiC-O also wants the actor id. */
    private function fallbackNameAccessPoints(int $ioId, string $culture, bool $withActorId = false): Collection
    {
        $cols = [I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name')];
        if ($withActorId) {
            array_unshift($cols, 'relation.object_id as actor_id');
        }

        return DB::table('relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'relation.object_id', $culture, required: true))
            ->where('relation.subject_id', $ioId)->where('relation.type_id', 161)
            ->select($cols)->get();
    }

    // ------------------------------------------------------------- dropdowns

    /** One taxonomy's terms as {id, name}, ordered by name, culture fallback. */
    private function termOptions(int $taxonomyId, string $culture): Collection
    {
        return DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', $taxonomyId)
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();
    }

    /**
     * #1425: levels of description filtered to the archival sector through
     * level_of_description_sector (mirrors the base archival form), so the
     * archival standards offer the nine archival levels, not all 27. Falls back
     * to the full taxonomy-34 list where the mapping table is absent.
     */
    private function archivalLevelOptions(string $culture): Collection
    {
        if (! Schema::hasTable('level_of_description_sector')) {
            return $this->termOptions(34, $culture);
        }

        return DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->join('level_of_description_sector as lds', function ($j) {
                $j->on('term.id', '=', 'lds.term_id')->where('lds.sector', '=', 'archive');
            })
            ->where('term.taxonomy_id', 34)
            ->orderBy('lds.display_order')
            ->distinct()
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'lds.display_order')
            ->get();
    }

    private function repositoryOptions(string $culture): Collection
    {
        return DB::table('repository')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
            ->orderBy(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
            ->get();
    }

    // ------------------------------------------------------------------ save

    /**
     * Take the "before" pictures a save needs: the content fingerprint (#1536,
     * so updated_at only moves on a real change) and the audit snapshot (#676).
     *
     * @return array{0:mixed,1:array} [fingerprint, audit snapshot]
     */
    private function beginStandardSave(int $ioId): array
    {
        $fingerprintBefore = \AhgInformationObjectManage\Services\InformationObjectService::contentFingerprint((int) $ioId);
        $auditBefore = class_exists(\AhgInformationObjectManage\Services\InformationObjectService::class)
            ? \AhgInformationObjectManage\Services\InformationObjectService::auditSnapshot($ioId, app()->getLocale())
            : [];

        return [$fingerprintBefore, $auditBefore];
    }

    /**
     * The archival standards' common information_object columns; the caller
     * adds source_standard and anything standard-specific.
     */
    private function archivalIoValues(Request $request): array
    {
        return [
            'identifier' => $request->input('identifier'),
            'level_of_description_id' => $request->input('level_of_description_id') ?: null,
            'repository_id' => $request->input('repository_id') ?: null,
            'description_status_id' => $request->input('description_status_id') ?: null,
            'description_detail_id' => $request->input('description_detail_id') ?: null,
            'description_identifier' => $request->input('description_identifier'),
        ];
    }

    /** Write the information_object row, then display_standard_id when posted. */
    private function saveIoRow(int $ioId, Request $request, array $values): void
    {
        DB::table('information_object')->where('id', $ioId)->update($values);

        if ($request->has('display_standard_id')) {
            DB::table('information_object')
                ->where('id', $ioId)
                ->update(['display_standard_id' => $request->input('display_standard_id') ?: null]);
        }
    }

    /**
     * #676: diff the record against the snapshot beginStandardSave() took and
     * hand it to the audit log. Called once the save's writes are done, so the
     * diff covers the information_object row, the i18n fields and the
     * sub-entity counts alike.
     */
    private function captureStandardAudit(int $ioId, array $auditBefore): void
    {
        if ($auditBefore === []) {
            return;
        }
        \AhgCore\Support\AuditLog::captureEdit(
            $ioId,
            'information_object',
            $auditBefore,
            \AhgInformationObjectManage\Services\InformationObjectService::auditSnapshot($ioId, app()->getLocale())
        );
    }

    /** Write the named i18n columns (default: all of them) from the request. */
    private function saveIoI18n(int $ioId, string $culture, Request $request, array $fields = self::IO_I18N_FIELDS): void
    {
        $values = [];
        foreach ($fields as $f) {
            $values[$f] = $request->input($f);
        }
        DB::table('information_object_i18n')->where('id', $ioId)->where('culture', $culture)->update($values);
    }

    /**
     * Creators (event type 111): when the form says it carried the block,
     * replace the record's creation events with one per posted actor.
     */
    private function replaceCreators(int $ioId, Request $request, string $culture): void
    {
        if (! $request->has('_creatorsIncluded')) {
            return;
        }
        $creatorIds = array_filter((array) $request->input('creatorIds', []));
        DB::table('event')->where('object_id', $ioId)->where('type_id', 111)->delete();
        foreach ($creatorIds as $actorId) {
            $actorId = (int) $actorId;
            if ($actorId <= 0) {
                continue;
            }
            $eventObjectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitEvent',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('event')->insert([
                'id' => $eventObjectId,
                'object_id' => $ioId,
                'actor_id' => $actorId,
                'type_id' => 111,
                'source_culture' => $culture,
            ]);
            DB::table('event_i18n')->insert([
                'id' => $eventObjectId,
                'culture' => $culture,
            ]);
        }
    }

    /**
     * When $field was posted, replace the record's links to terms of one
     * taxonomy with the posted term ids. object_term_relation is an object
     * subtype: each link gets its own `object` row, and a removed link takes
     * its object row with it.
     */
    private function replaceTermRelations(int $ioId, Request $request, string $field, int $taxonomyId): void
    {
        if (! $request->has($field)) {
            return;
        }
        $oldIds = DB::table('object_term_relation')
            ->where('object_id', $ioId)
            ->whereIn('term_id', function ($q) use ($taxonomyId) {
                $q->select('id')->from('term')->where('taxonomy_id', $taxonomyId);
            })
            ->pluck('id');
        if ($oldIds->isNotEmpty()) {
            DB::table('object_term_relation')->whereIn('id', $oldIds)->delete();
            DB::table('object')->whereIn('id', $oldIds)->delete();
        }
        foreach (array_filter((array) $request->input($field, [])) as $termId) {
            $relId = DB::table('object')->insertGetId([
                'class_name' => 'QubitObjectTermRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('object_term_relation')->insert([
                'id' => $relId,
                'object_id' => $ioId,
                'term_id' => (int) $termId,
            ]);
        }
    }

    /**
     * When $field was posted, replace the record's relations of one type
     * (161 name access points, 173 related descriptions) with the posted ids.
     */
    private function replaceRelations(int $ioId, Request $request, string $field, int $typeId, string $culture): void
    {
        if (! $request->has($field)) {
            return;
        }
        DB::table('relation')->where('subject_id', $ioId)->where('type_id', $typeId)->delete();
        foreach (array_filter((array) $request->input($field, [])) as $objectId) {
            $relObjectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('relation')->insert([
                'id' => $relObjectId,
                'subject_id' => $ioId,
                'object_id' => (int) $objectId,
                'type_id' => $typeId,
                'source_culture' => $culture,
            ]);
        }
    }

    /** Publication status (type 158) when posted. The status table has no source_culture. */
    private function savePublicationStatus(int $ioId, Request $request): void
    {
        if ($request->has('publication_status_id')) {
            \AhgCore\Support\StatusRow::put($ioId, 158, (int) ($request->input('publication_status_id')));
        }
    }
}
