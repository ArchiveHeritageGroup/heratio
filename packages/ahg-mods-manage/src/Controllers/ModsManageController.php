<?php

/**
 * ModsManageController - Controller for Heratio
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

namespace AhgModsManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\Concerns\EditsStandardDescription;
use AhgCore\Support\Concerns\PersistsObjectProperties;
use AhgCore\Support\Concerns\LoadsObjectProperties;

class ModsManageController extends Controller
{
    use EditsStandardDescription;

    use LoadsObjectProperties;

    use PersistsObjectProperties;

    /**
     * MODS field names from AtoM sfModsPlugin.
     * Source standard: "MODS version 3.3"
     *
     * MODS fields: accessConditions, identifier, language, subjectAccessPoints,
     * placeAccessPoints, nameAccessPoints, title, type (MODS resource type taxonomy 63),
     * repository, scopeAndContent.
     */
    public function edit(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $io = $this->findIoForEdit($slug, $culture);
        if (! $io) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            return $this->saveEditForm($request, $io, $slug, 'ahgmodsmanage.edit', __('Description saved (MODS).'));
        }

        // Events (dates) - left-join event_i18n so events without an i18n
        // row (e.g. creation events created from the IO edit form) still
        // appear in the form.
        $events = $this->attachActorNames(DB::table('event')
            ->leftJoin('event_i18n', function ($j) use ($culture) {
                $j->on('event.id', '=', 'event_i18n.id')
                    ->where('event_i18n.culture', $culture);
            })
            ->where('event.object_id', $io->id)
            ->whereIn('event.type_id', [111, 114])
            ->select('event.id', 'event.type_id', 'event.actor_id', 'event.start_date', 'event.end_date', 'event_i18n.date as date_display', 'event_i18n.name as event_name')
            ->get(), $culture);
        // #662 Phase 2: pre-split events for the originInfo form block
        $creationEvents = $events->where('type_id', 111)->values();
        $publicationEvents = $events->where('type_id', 114)->values();

        // First publication event drives the publisher + placeOfPublication
        // inputs. UI is single-value (one publisher, one place) in Phase 2.
        $publisherActorId = null;
        $publisherActorName = '';
        $publisherFreeText = '';
        if ($publicationEvents->isNotEmpty()) {
            $pubEvt = $publicationEvents->first();
            if ($pubEvt->actor_id) {
                $publisherActorId = (int) $pubEvt->actor_id;
                $publisherActorName = (string) ($pubEvt->actor_name ?? '');
            }
        }
        // Free-text publisher (only used when no actor is bound)
        $publisherFreeTextRaw = $this->loadSerializedProperty($io->id, 'mods:publisher', $culture);
        if ($publisherFreeTextRaw->isNotEmpty()) {
            $publisherFreeText = (string) $publisherFreeTextRaw->first();
        }

        // placeOfPublication: relation rows of type 162 between IO and a
        // taxonomy-42 (place) term. Phase 2 surfaces a single value.
        $placeOfPublicationId = null;
        $placeOfPublicationName = '';
        $popRow = DB::table('relation')
            ->join('term_i18n', 'relation.object_id', '=', 'term_i18n.id')
            ->where('relation.subject_id', $io->id)
            ->where('relation.type_id', 162)
            ->where('term_i18n.culture', $culture)
            ->select('relation.object_id as term_id', 'term_i18n.name')
            ->first();
        if ($popRow) {
            $placeOfPublicationId = (int) $popRow->term_id;
            $placeOfPublicationName = (string) $popRow->name;
        }

        // mods:note (general note)
        $modsNoteValues = $this->loadSerializedProperty($io->id, 'mods:note', $culture);

        return view('mods-manage::edit', array_merge(
            [
                'io' => $io,
                'events' => $events,
                'creationEvents' => $creationEvents,
                'publicationEvents' => $publicationEvents,
                'publisherActorId' => $publisherActorId,
                'publisherActorName' => $publisherActorName,
                'publisherFreeText' => $publisherFreeText,
                'placeOfPublicationId' => $placeOfPublicationId,
                'placeOfPublicationName' => $placeOfPublicationName,
                'modsNote' => $modsNoteValues->isNotEmpty() ? (string) $modsNoteValues->first() : '',
                'subjects' => $this->termAccessPoints($io->id, 35, $culture),
                'places' => $this->termAccessPoints($io->id, 42, $culture),
                'nameAccessPoints' => $this->nameAccessPoints($io->id, $culture),
                'modsTypes' => $this->termAccessPoints($io->id, 63, $culture), // MODS Resource Type (taxonomy 63)
                'publicationStatusId' => $this->publicationStatusId($io->id),
                'materialLanguages' => $this->loadSerializedProperty($io->id, 'language', $culture),
            ] + $this->parentLink($io, $culture),
            $this->getFormDropdowns($culture)
        ));
    }

    /**
     * Persist creation + publication events from the originInfo block.
     *
     * Form payload (Phase 2):
     *   - creation_date         (free-text display string)
     *   - creation_start_date   (ISO 8601, optional)
     *   - publication_date      (free-text display string)
     *   - publication_start_date(ISO 8601, optional)
     *   - publisher_id          (actor ID; takes precedence over publisher_name)
     *   - publisher_name        (free-text publisher; stored as mods:publisher property)
     *   - place_of_publication_id (term ID, taxonomy 42)
     *
     * Strategy: delete-then-insert for the two managed event types so the
     * form acts as the source of truth. Other event types are left alone.
     */
    private function saveOriginInfo(int $ioId, Request $request, string $culture): void
    {
        $managed = [111, 114];

        // Capture existing managed event IDs so we can clean up their i18n
        // + object rows after deletion (event has FK back to object).
        $existingIds = DB::table('event')
            ->where('object_id', $ioId)
            ->whereIn('type_id', $managed)
            ->pluck('id')
            ->all();
        if (! empty($existingIds)) {
            DB::table('event_i18n')->whereIn('id', $existingIds)->delete();
            DB::table('event')->whereIn('id', $existingIds)->delete();
            DB::table('object')->whereIn('id', $existingIds)->delete();
        }

        $creationDateDisplay = trim((string) $request->input('creation_date', ''));
        $creationIso = trim((string) $request->input('creation_start_date', '')) ?: null;
        $publicationDateDisplay = trim((string) $request->input('publication_date', ''));
        $publicationIso = trim((string) $request->input('publication_start_date', '')) ?: null;
        $publisherActorId = (int) $request->input('publisher_id', 0) ?: null;
        $publisherFreeText = trim((string) $request->input('publisher_name', ''));
        $placeOfPubId = (int) $request->input('place_of_publication_id', 0) ?: null;

        // Creation event (type 111)
        if ($creationDateDisplay !== '' || $creationIso !== null) {
            $eventObjectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitEvent',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('event')->insert([
                'id' => $eventObjectId,
                'object_id' => $ioId,
                'type_id' => 111,
                'start_date' => $creationIso,
                'source_culture' => $culture,
            ]);
            DB::table('event_i18n')->insert([
                'id' => $eventObjectId,
                'culture' => $culture,
                'date' => $creationDateDisplay !== '' ? $creationDateDisplay : $creationIso,
            ]);
        }

        // Publication event (type 114) - also carries the publisher actor
        $publicationEventId = null;
        if ($publicationDateDisplay !== '' || $publicationIso !== null || $publisherActorId !== null) {
            $publicationEventId = DB::table('object')->insertGetId([
                'class_name' => 'QubitEvent',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('event')->insert([
                'id' => $publicationEventId,
                'object_id' => $ioId,
                'type_id' => 114,
                'actor_id' => $publisherActorId,
                'start_date' => $publicationIso,
                'source_culture' => $culture,
            ]);
            DB::table('event_i18n')->insert([
                'id' => $publicationEventId,
                'culture' => $culture,
                'date' => $publicationDateDisplay !== '' ? $publicationDateDisplay : $publicationIso,
            ]);
        }

        // Free-text publisher persists as a serialised property when no
        // actor is selected. Clears when both inputs are blank.
        $this->saveSerializedProperty(
            $ioId,
            'mods:publisher',
            ($publisherActorId === null && $publisherFreeText !== '') ? [$publisherFreeText] : [],
            $culture
        );

        // placeOfPublication: relation type 162 (IO subject -> place term object)
        DB::table('relation')->where('subject_id', $ioId)->where('type_id', 162)->delete();
        if ($placeOfPubId !== null) {
            $relObjectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitRelation',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('relation')->insert([
                'id' => $relObjectId,
                'subject_id' => $ioId,
                'object_id' => $placeOfPubId,
                'type_id' => 162,
                'source_culture' => $culture,
            ]);
        }
    }

    /** Persist a MODS description onto an existing IO (#1425 dynamic form). */
    public function persist(int $ioId, Request $request): void
    {
        [$fingerprintBefore, $auditBefore] = $this->beginStandardSave($ioId); // #1536, #676
        $culture = app()->getLocale();

        $this->saveIoRow($ioId, $request, [
            'identifier' => $request->input('identifier'),
            'repository_id' => $request->input('repository_id') ?: null,
            'source_standard' => 'MODS version 3.3',
        ]);
        $this->saveIoI18n($ioId, $culture, $request, ['title', 'scope_and_content', 'access_conditions']);

        // Languages of material
        $this->saveSerializedProperty($ioId, 'language', $request->input('materialLanguages', []), $culture);

        $this->replaceTermRelations($ioId, $request, 'modsTypeIds', 63);
        $this->replaceTermRelations($ioId, $request, 'subjectAccessPointIds', 35);
        $this->replaceTermRelations($ioId, $request, 'placeAccessPointIds', 42);
        $this->replaceRelations($ioId, $request, 'nameAccessPointIds', 161, $culture);
        $this->savePublicationStatus($ioId, $request);

        // #662 Phase 2: originInfo - creation + publication events,
        // publisher (actor or free-text via property), placeOfPublication.
        $this->saveOriginInfo((int) $ioId, $request, $culture);

        // #662 Phase 2: mods:note (general note)
        if ($request->has('mods_note')) {
            $note = trim((string) $request->input('mods_note', ''));
            $this->saveSerializedProperty((int) $ioId, 'mods:note', $note === '' ? [] : [$note], $culture);
        }

        $this->captureStandardAudit($ioId, $auditBefore); // #676
        \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $ioId, $fingerprintBefore); // #1536: only on a real change
    }

    /** Render the MODS field partial for the dynamic-standard swap (#1425). */
    public function fieldsPartial(Request $request, ?string $slug = null)
    {
        $culture = app()->getLocale();
        $dropdowns = $this->getFormDropdowns($culture);
        $data = ['io' => null, 'subjects' => collect(), 'places' => collect(), 'nameAccessPoints' => collect(),
                 'modsTypes' => collect(), 'events' => collect(), 'creationEvents' => collect(),
                 'publicationEvents' => collect(), 'materialLanguages' => collect(), 'publicationStatusId' => null,
                 'publisherActorId' => null, 'publisherActorName' => null, 'publisherFreeText' => null,
                 'placeOfPublicationId' => null, 'placeOfPublicationName' => null, 'modsNote' => ''];
        if ($slug && ($io = $this->findIoForPartial($slug, $culture))) {
            $data['io'] = $io;
            foreach ([['subjects', 35], ['places', 42], ['modsTypes', 63]] as [$key, $tax]) {
                $data[$key] = $this->fallbackTermAccessPoints($io->id, $tax, $culture);
            }
            $data['nameAccessPoints'] = $this->fallbackNameAccessPoints($io->id, $culture);
            $data['publicationStatusId'] = $this->publicationStatusId($io->id);
            $data['materialLanguages'] = $this->loadSerializedProperty($io->id, 'language', $culture);
        }

        return view('mods-manage::_fields', array_merge($data, $dropdowns));
    }

    private function getFormDropdowns(string $culture): array
    {
        return [
            'repositories' => $this->repositoryOptions($culture),
            'displayStandards' => $this->termOptions(70, $culture), // 70 = description standards (52 is RAD title notes)
            'eventTypes' => $this->termOptions(40, $culture),
            'modsTypeOptions' => $this->termOptions(63, $culture), // MODS Resource Type options (taxonomy 63)
        ];
    }
}
