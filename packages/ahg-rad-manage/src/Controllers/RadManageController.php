<?php

/**
 * RadManageController - Controller for Heratio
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

namespace AhgRadManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\Concerns\EditsStandardDescription;
use AhgCore\Support\Concerns\PersistsObjectProperties;
use AhgCore\Support\Concerns\LoadsObjectProperties;

/**
 * RAD (Rules for Archival Description) editor.
 * Migrated from sfRadPlugin.
 * Source standard: "RAD version Jul2008"
 */
class RadManageController extends Controller
{
    use EditsStandardDescription;

    use LoadsObjectProperties;

    use PersistsObjectProperties;

    /**
     * RAD property names stored in the property table.
     */
    private const RAD_PROPERTIES = [
        'editionStatementOfResponsibility',
        'issuingJurisdictionAndDenomination',
        'noteOnPublishersSeries',
        'numberingWithinPublishersSeries',
        'otherTitleInformation',
        'otherTitleInformationOfPublishersSeries',
        'parallelTitleOfPublishersSeries',
        'standardNumber',
        'statementOfCoordinates',
        'statementOfProjection',
        'statementOfResponsibilityRelatingToPublishersSeries',
        'statementOfScaleArchitectural',
        'statementOfScaleCartographic',
        'titleStatementOfResponsibility',
        'titleProperOfPublishersSeries',
        'languageNotes',
    ];

    public function edit(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $io = $this->findIoForEdit($slug, $culture);
        if (! $io) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            return $this->saveEditForm($request, $io, $slug, 'ahgradmanage.edit', __('Description saved (RAD).'));
        }

        $notes = $this->notesOf($io->id, $culture);

        // RAD-specific properties
        $radProperties = [];
        foreach (self::RAD_PROPERTIES as $propName) {
            $radProperties[$propName] = $this->loadProperty($io->id, $propName, $culture);
        }

        return view('rad-manage::edit', array_merge(
            [
                'io' => $io,
                'events' => $this->eventsWithActors($io->id, $culture),
                'notes' => $notes->whereNotIn('type_id', [\AhgCore\Constants\TermId::NOTE_PUBLICATION, \AhgCore\Constants\TermId::NOTE_ARCHIVIST, \AhgCore\Constants\TermId::NOTE_LANGUAGE])->values(),
                'publicationNotes' => $notes->where('type_id', \AhgCore\Constants\TermId::NOTE_PUBLICATION)->values(),
                'archivistNotes' => $notes->where('type_id', \AhgCore\Constants\TermId::NOTE_ARCHIVIST)->values(),
                'subjects' => $this->termAccessPoints($io->id, 35, $culture),
                'places' => $this->termAccessPoints($io->id, 42, $culture),
                'genres' => $this->termAccessPoints($io->id, 78, $culture),
                'nameAccessPoints' => $this->nameAccessPoints($io->id, $culture),
                // Material type terms (taxonomy 50 - RAD-specific)
                'materialTypes' => $this->termAccessPoints($io->id, 50, $culture),
                'alternativeIdentifiers' => $this->alternativeIdentifiers($io->id, $culture),
                'publicationStatusId' => $this->publicationStatusId($io->id),
                'materialLanguages' => $this->loadSerializedProperty($io->id, 'language', $culture),
                'materialScripts' => $this->loadSerializedProperty($io->id, 'script', $culture),
                'languagesOfDescription' => $this->loadSerializedProperty($io->id, 'languageOfDescription', $culture),
                'scriptsOfDescription' => $this->loadSerializedProperty($io->id, 'scriptOfDescription', $culture),
                'radProperties' => $radProperties,
                'relatedMaterialDescriptions' => $this->relatedMaterialDescriptions($io->id, $culture),
            ] + $this->parentLink($io, $culture),
            $this->getFormDropdowns($culture)
        ));
    }

    /** Persist a RAD description onto an existing IO (#1425 dynamic form). */
    public function persist(int $ioId, Request $request): void
    {
        [$fingerprintBefore, $auditBefore] = $this->beginStandardSave($ioId); // #1536, #676
        $culture = app()->getLocale();

        $this->saveIoRow($ioId, $request, $this->archivalIoValues($request) + [
            'collection_type_id' => $request->input('collection_type_id') ?: null,
            'source_standard' => 'RAD version Jul2008',
        ]);
        $this->saveIoI18n($ioId, $culture, $request);

        // RAD-specific properties from property table
        foreach (self::RAD_PROPERTIES as $propName) {
            $this->saveProperty($ioId, $propName, $request->input($propName), $culture);
        }

        // Languages/scripts of material
        $this->saveSerializedProperty($ioId, 'language', $request->input('materialLanguages', []), $culture);
        $this->saveSerializedProperty($ioId, 'script', $request->input('materialScripts', []), $culture);

        // Languages/scripts of description
        $this->saveSerializedProperty($ioId, 'languageOfDescription', $request->input('languagesOfDescription', []), $culture);
        $this->saveSerializedProperty($ioId, 'scriptOfDescription', $request->input('scriptsOfDescription', []), $culture);

        // Events (dates with type, actor, place)
        if ($request->has('_eventsIncluded')) {
            $eventData = $request->input('events', []);
            $existingEventIds = DB::table('event')->where('object_id', $ioId)->pluck('id');
            if ($existingEventIds->isNotEmpty()) {
                DB::table('event_i18n')->whereIn('id', $existingEventIds)->delete();
                DB::table('event')->where('object_id', $ioId)->delete();
                DB::table('object')->whereIn('id', $existingEventIds)->delete();
            }
            foreach ($eventData as $evt) {
                if (empty($evt['type_id'])) {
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
                    'type_id' => (int) $evt['type_id'],
                    'actor_id' => ! empty($evt['actor_id']) ? (int) $evt['actor_id'] : null,
                    'start_date' => $evt['start_date'] ?? null,
                    'end_date' => $evt['end_date'] ?? null,
                    'source_culture' => $culture,
                ]);
                DB::table('event_i18n')->insert([
                    'id' => $eventObjectId,
                    'culture' => $culture,
                    'date' => $evt['date_display'] ?? null,
                    'name' => $evt['event_name'] ?? null,
                ]);
            }
        }

        $this->replaceTermRelations($ioId, $request, 'subjectAccessPointIds', 35);
        $this->replaceTermRelations($ioId, $request, 'placeAccessPointIds', 42);
        $this->replaceTermRelations($ioId, $request, 'genreAccessPointIds', 78);
        $this->replaceRelations($ioId, $request, 'nameAccessPointIds', 161, $culture);
        $this->replaceTermRelations($ioId, $request, 'materialTypeIds', 50); // RAD-specific
        $this->replaceRelations($ioId, $request, 'relatedMaterialDescriptionIds', 173, $culture);

        // Alternative identifiers
        if ($request->has('alternativeIdentifiers')) {
            DB::table('property')
                ->where('object_id', $ioId)
                ->where('name', 'alternativeIdentifiers')
                ->delete();
            foreach (array_filter((array) $request->input('alternativeIdentifiers', [])) as $altId) {
                $propId = DB::table('property')->insertGetId([
                    'object_id' => $ioId,
                    'name' => 'alternativeIdentifiers',
                    'source_culture' => $culture,
                ]);
                DB::table('property_i18n')->insert([
                    'id' => $propId,
                    'culture' => $culture,
                    'value' => $altId,
                ]);
            }
        }

        $this->savePublicationStatus($ioId, $request);

        $this->captureStandardAudit($ioId, $auditBefore); // #676
        \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $ioId, $fingerprintBefore); // #1536: only on a real change
    }

    /** Render the RAD field partial for the dynamic-standard swap (#1425). */
    public function fieldsPartial(Request $request, ?string $slug = null)
    {
        $culture = app()->getLocale();
        $dropdowns = $this->getFormDropdowns($culture);
        $data = ['io' => null, 'subjects' => collect(), 'places' => collect(), 'genres' => collect(),
                 'nameAccessPoints' => collect(), 'creators' => collect(), 'events' => collect(),
                 'notes' => collect(), 'publicationNotes' => collect(), 'archivistNotes' => collect(),
                 'materialTypes' => collect(), 'alternativeIdentifiers' => collect(), 'publicationStatusId' => null,
                 'materialLanguages' => collect(), 'materialScripts' => collect(), 'languagesOfDescription' => collect(),
                 'scriptsOfDescription' => collect(), 'radProperties' => collect(), 'relatedMaterialDescriptions' => collect()];
        if ($slug && ($io = $this->findIoForPartial($slug, $culture))) {
            $data['io'] = $io;
            foreach ([['subjects', 35], ['places', 42], ['genres', 78]] as [$key, $tax]) {
                $data[$key] = $this->fallbackTermAccessPoints($io->id, $tax, $culture);
            }
            $data['nameAccessPoints'] = $this->fallbackNameAccessPoints($io->id, $culture);
            $data['publicationStatusId'] = $this->publicationStatusId($io->id);
            $data['materialLanguages'] = $this->loadSerializedProperty($io->id, 'language', $culture);
            $data['materialScripts'] = $this->loadSerializedProperty($io->id, 'script', $culture);
        }

        return view('rad-manage::_fields', array_merge($data, $dropdowns));
    }

    private function getFormDropdowns(string $culture): array
    {
        return [
            'levels' => $this->archivalLevelOptions($culture),
            'repositories' => $this->repositoryOptions($culture),
            'descriptionStatuses' => $this->termOptions(44, $culture),
            'descriptionDetails' => $this->termOptions(43, $culture),
            'displayStandards' => $this->termOptions(70, $culture), // 70 = description standards (52 is RAD title notes)
            'eventTypes' => $this->termOptions(40, $culture),
            // Material type options (taxonomy 50 - RAD-specific)
            'materialTypeOptions' => $this->termOptions(50, $culture),
        ];
    }
}
