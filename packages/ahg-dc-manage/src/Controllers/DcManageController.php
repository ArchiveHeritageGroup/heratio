<?php

/**
 * DcManageController - Controller for Heratio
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

namespace AhgDcManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\Concerns\EditsStandardDescription;
use AhgCore\Support\Concerns\PersistsObjectProperties;
use AhgCore\Support\Concerns\LoadsObjectProperties;

class DcManageController extends Controller
{
    use EditsStandardDescription;

    use LoadsObjectProperties;

    use PersistsObjectProperties;

    /**
     * Dublin Core field names from AtoM sfDcPlugin.
     * Source standard: "Dublin Core Simple version 1.1"
     *
     * DC fields: accessConditions, extentAndMedium, identifier, language,
     * locationOfOriginals, placeAccessPoints, repository, scopeAndContent,
     * subjectAccessPoints, title, type (DC type taxonomy 62).
     */
    public function edit(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $io = $this->findIoForEdit($slug, $culture);
        if (! $io) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            return $this->saveEditForm($request, $io, $slug, 'ahgdcmanage.edit', __('Description saved (Dublin Core).'));
        }

        return view('dc-manage::edit', array_merge(
            [
                'io' => $io,
                'events' => $this->eventsWithActors($io->id, $culture), // DC uses dcDates component
                'creators' => $this->creatorsOf($io->id, $culture), // DC Names
                'subjects' => $this->termAccessPoints($io->id, 35, $culture),
                'places' => $this->termAccessPoints($io->id, 42, $culture),
                'dcTypes' => $this->termAccessPoints($io->id, 62, $culture), // DC Type (taxonomy 62)
                'publicationStatusId' => $this->publicationStatusId($io->id),
                'materialLanguages' => $this->loadSerializedProperty($io->id, 'language', $culture),
            ] + $this->parentLink($io, $culture),
            $this->getFormDropdowns($culture)
        ));
    }

    /** Persist a Dublin Core description onto an existing IO (#1425 dynamic form). */
    public function persist(int $ioId, Request $request): void
    {
        [$fingerprintBefore, $auditBefore] = $this->beginStandardSave($ioId); // #1536, #676
        $culture = app()->getLocale();

        $this->saveIoRow($ioId, $request, [
            'identifier' => $request->input('identifier'),
            'repository_id' => $request->input('repository_id') ?: null,
            'source_standard' => 'Dublin Core Simple version 1.1',
        ]);
        $this->saveIoI18n($ioId, $culture, $request, ['title', 'extent_and_medium', 'scope_and_content', 'access_conditions', 'location_of_originals']);

        // Languages of material
        $this->saveSerializedProperty($ioId, 'language', $request->input('materialLanguages', []), $culture);

        $this->replaceTermRelations($ioId, $request, 'dcTypeIds', 62);
        $this->replaceTermRelations($ioId, $request, 'subjectAccessPointIds', 35);
        $this->replaceTermRelations($ioId, $request, 'placeAccessPointIds', 42);
        $this->savePublicationStatus($ioId, $request);

        $this->captureStandardAudit($ioId, $auditBefore); // #676
        \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $ioId, $fingerprintBefore); // #1536: only on a real change
    }

    /** Render the DC field partial for the dynamic-standard swap (#1425). */
    public function fieldsPartial(Request $request, ?string $slug = null)
    {
        $culture = app()->getLocale();
        $dropdowns = $this->getFormDropdowns($culture);
        $data = ['io' => null, 'subjects' => collect(), 'places' => collect(), 'dcTypes' => collect(),
                 'creators' => collect(), 'events' => collect(), 'publicationStatusId' => null,
                 'materialLanguages' => collect()];
        if ($slug && ($io = $this->findIoForPartial($slug, $culture))) {
            $data['io'] = $io;
            foreach ([['subjects', 35], ['places', 42], ['dcTypes', 62]] as [$key, $tax]) {
                $data[$key] = $this->fallbackTermAccessPoints($io->id, $tax, $culture);
            }
            $data['publicationStatusId'] = $this->publicationStatusId($io->id);
            $data['materialLanguages'] = $this->loadSerializedProperty($io->id, 'language', $culture);
        }

        return view('dc-manage::_fields', array_merge($data, $dropdowns));
    }

    private function getFormDropdowns(string $culture): array
    {
        return [
            'repositories' => $this->repositoryOptions($culture),
            'displayStandards' => $this->termOptions(70, $culture), // 70 = description standards (52 is RAD title notes)
            'eventTypes' => $this->termOptions(40, $culture),
            'dcTypeOptions' => $this->termOptions(62, $culture), // DC Type options (taxonomy 62)
        ];
    }
}
