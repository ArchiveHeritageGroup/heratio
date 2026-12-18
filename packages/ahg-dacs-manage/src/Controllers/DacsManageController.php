<?php

/**
 * DacsManageController - Controller for Heratio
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

namespace AhgDacsManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\Concerns\EditsStandardDescription;
use AhgCore\Support\Concerns\PersistsObjectProperties;
use AhgCore\Support\Concerns\LoadsObjectProperties;

class DacsManageController extends Controller
{
    use EditsStandardDescription;

    use LoadsObjectProperties;

    use PersistsObjectProperties;

    /**
     * DACS field names from AtoM arDacsPlugin.
     * Source standard: "DACS 2nd edition"
     */
    public function edit(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $io = $this->findIoForEdit($slug, $culture);
        if (! $io) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            return $this->saveEditForm($request, $io, $slug, 'ahgdacsmanage.edit', __('Description saved (DACS).'));
        }

        // Notes area: publication (120) and archivist (124) notes; the rest, bar language notes (174), as general
        $notes = $this->notesOf($io->id, $culture);

        return view('dacs-manage::edit', array_merge(
            [
                'io' => $io,
                'events' => $this->eventsWithActors($io->id, $culture),
                'creators' => $this->creatorsOf($io->id, $culture),
                'notes' => $notes->whereNotIn('type_id', [\AhgCore\Constants\TermId::NOTE_PUBLICATION, \AhgCore\Constants\TermId::NOTE_ARCHIVIST, \AhgCore\Constants\TermId::NOTE_LANGUAGE])->values(),
                'publicationNotes' => $notes->where('type_id', \AhgCore\Constants\TermId::NOTE_PUBLICATION)->values(),
                'archivistNotes' => $notes->where('type_id', \AhgCore\Constants\TermId::NOTE_ARCHIVIST)->values(),
                'subjects' => $this->termAccessPoints($io->id, 35, $culture),
                'places' => $this->termAccessPoints($io->id, 42, $culture),
                'genres' => $this->termAccessPoints($io->id, 78, $culture),
                'nameAccessPoints' => $this->nameAccessPoints($io->id, $culture),
                'alternativeIdentifiers' => $this->alternativeIdentifiers($io->id, $culture),
                'publicationStatusId' => $this->publicationStatusId($io->id),
                'materialLanguages' => $this->loadSerializedProperty($io->id, 'language', $culture),
                'materialScripts' => $this->loadSerializedProperty($io->id, 'script', $culture),
                // DACS-specific properties: languageNotes + languageOfDescription (#1357)
                'languageNotes' => $this->loadProperty($io->id, 'languageNotes', $culture),
                'languageOfDescription' => $this->loadProperty($io->id, 'languageOfDescription', $culture),
                'technicalAccess' => $this->loadProperty($io->id, 'technicalAccess', $culture),
                'relatedMaterialDescriptions' => $this->relatedMaterialDescriptions($io->id, $culture),
            ] + $this->parentLink($io, $culture),
            $this->getFormDropdowns($culture)
        ));
    }

    /**
     * Persist a DACS description onto an EXISTING information object (#1425
     * dynamic-standard form). Extracted from edit()'s POST branch so the same
     * save runs from the standalone DACS editor OR when "DACS" is picked on the
     * archival-description create/edit form (via InformationObjectController
     * dispatch). Does not redirect - the caller owns the response.
     */
    public function persist(int $ioId, Request $request): void
    {
        [$fingerprintBefore, $auditBefore] = $this->beginStandardSave($ioId); // #1536, #676
        $culture = app()->getLocale();

        $this->saveIoRow($ioId, $request, $this->archivalIoValues($request) + ['source_standard' => 'DACS 2nd edition']);
        $this->saveIoI18n($ioId, $culture, $request);

        // DACS-specific properties. languageNotes (Conditions - language/script
        // OF THE MATERIAL) and languageOfDescription (Description control -
        // DACS 8.3, language the finding aid is written in) are distinct fields
        // that previously collided on the same `languageNotes` name (#1357).
        $this->saveProperty($ioId, 'languageNotes', $request->input('languageNotes'), $culture);
        $this->saveProperty($ioId, 'languageOfDescription', $request->input('languageOfDescription'), $culture);
        $this->saveProperty($ioId, 'technicalAccess', $request->input('technicalAccess'), $culture);

        // Languages/scripts of material
        $this->saveSerializedProperty($ioId, 'language', $request->input('materialLanguages', []), $culture);
        $this->saveSerializedProperty($ioId, 'script', $request->input('materialScripts', []), $culture);

        $this->replaceCreators($ioId, $request, $culture);
        $this->replaceTermRelations($ioId, $request, 'subjectAccessPointIds', 35);
        $this->replaceTermRelations($ioId, $request, 'placeAccessPointIds', 42);
        $this->replaceTermRelations($ioId, $request, 'genreAccessPointIds', 78);
        $this->replaceRelations($ioId, $request, 'nameAccessPointIds', 161, $culture);
        $this->replaceRelations($ioId, $request, 'relatedMaterialDescriptionIds', 173, $culture);
        $this->savePublicationStatus($ioId, $request);

        $this->captureStandardAudit($ioId, $auditBefore); // #676
        \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $ioId, $fingerprintBefore); // #1536: only on a real change
    }

    /**
     * Render the DACS field partial for the dynamic-standard swap (#1425).
     * Empty on create (no slug), populated on edit. Loads the record's core
     * fields + access points + status; rarer collections default to empty in
     * the partial.
     */
    public function fieldsPartial(Request $request, ?string $slug = null)
    {
        $culture = app()->getLocale();
        $dropdowns = $this->getFormDropdowns($culture);
        $data = ['io' => null, 'subjects' => collect(), 'places' => collect(), 'genres' => collect(),
                 'nameAccessPoints' => collect(), 'creators' => collect(), 'events' => collect(),
                 'notes' => collect(), 'publicationNotes' => collect(), 'archivistNotes' => collect(),
                 'publicationStatusId' => null, 'materialLanguages' => collect(), 'materialScripts' => collect(),
                 'languageNotes' => '', 'languageOfDescription' => '', 'technicalAccess' => ''];

        if ($slug && ($io = $this->findIoForPartial($slug, $culture))) {
            $data['io'] = $io;
            foreach ([['subjects', 35], ['places', 42], ['genres', 78]] as [$key, $tax]) {
                $data[$key] = $this->fallbackTermAccessPoints($io->id, $tax, $culture);
            }
            $data['nameAccessPoints'] = $this->fallbackNameAccessPoints($io->id, $culture);
            $data['publicationStatusId'] = $this->publicationStatusId($io->id);
            $data['languageNotes'] = $this->loadProperty($io->id, 'languageNotes', $culture) ?? '';
            $data['languageOfDescription'] = $this->loadProperty($io->id, 'languageOfDescription', $culture) ?? '';
            $data['technicalAccess'] = $this->loadProperty($io->id, 'technicalAccess', $culture) ?? '';
            $data['materialLanguages'] = $this->loadSerializedProperty($io->id, 'language', $culture);
            $data['materialScripts'] = $this->loadSerializedProperty($io->id, 'script', $culture);
        }

        return view('dacs-manage::_fields', array_merge($data, $dropdowns));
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
        ];
    }
}
