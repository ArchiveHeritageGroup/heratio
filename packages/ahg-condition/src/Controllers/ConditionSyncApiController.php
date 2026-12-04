<?php

/**
 * ConditionSyncApiController - /api/v2/condition-sync, the standard interface
 * ConAss (through the CMP auth API, server to server) pushes condition data
 * into. Every route needs a key with the condition-sync scope.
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

namespace AhgCondition\Controllers;

use AhgCondition\Services\ConditionSyncException;
use AhgCondition\Services\ConditionSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class ConditionSyncApiController extends Controller
{
    private const EXTERNAL_ID = '[A-Za-z0-9:._@-]{1,191}';

    private function service(Request $request): ConditionSyncService
    {
        return app(ConditionSyncService::class)->forKey($request->attributes->get('api_key_id'));
    }

    /** Run one sync step: validate, call the service, log the outcome, answer JSON. */
    private function run(Request $request, string $endpoint, ?string $externalId, array $rules, callable $step): JsonResponse
    {
        $service = $this->service($request);
        try {
            if ($externalId !== null && ! preg_match('/^'.self::EXTERNAL_ID.'$/', $externalId)) {
                throw new ConditionSyncException('The external id has characters outside A-Z, a-z, 0-9 and : . _ @ -.', 422);
            }
            $data = $request->validate($rules);
            $result = $step($service, $data);
            $service->log($endpoint, $externalId, (string) ($result['status'] ?? 'ok'));

            return response()->json(['success' => true, 'data' => $result]);
        } catch (ValidationException $e) {
            $service->log($endpoint, $externalId, 'invalid', json_encode($e->errors()));

            return response()->json(['success' => false, 'error' => 'Invalid request', 'errors' => $e->errors()], 422);
        } catch (ConditionSyncException $e) {
            $service->log($endpoint, $externalId, 'refused', $e->getMessage());

            return response()->json(['success' => false, 'error' => $e->getMessage()], $e->status);
        } catch (\Throwable $e) {
            report($e);
            $service->log($endpoint, $externalId, 'error', get_class($e));

            return response()->json(['success' => false, 'error' => 'Heratio could not store this item. It has been logged; send it again later.'], 500);
        }
    }

    public function putTemplate(Request $request, string $code): JsonResponse
    {
        return $this->run($request, 'templates', $code, [
            'name' => 'required|string|max:200',
            'app_version' => 'nullable|string|max:50',
            'material_type' => 'nullable|string|max:100',
            'sections' => 'required|array|min:1',
            'sections.*.name' => 'required|string|max:255',
            'sections.*.fields' => 'required|array|min:1',
            'sections.*.fields.*.name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/'],
            'sections.*.fields.*.label' => 'nullable|string|max:255',
            'sections.*.fields.*.type' => 'nullable|string|max:76',
            'sections.*.fields.*.options' => 'nullable|array',
            'sections.*.fields.*.required' => 'nullable|boolean',
        ], function (ConditionSyncService $s, array $data) use ($code) {
            if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $code)) {
                throw new ConditionSyncException('A template code is up to 40 lower-case letters, digits, _ and -.', 422);
            }

            return $s->putTemplate($code, $data);
        });
    }

    public function getTemplate(Request $request, string $code): JsonResponse
    {
        $template = $this->service($request)->getTemplate($code, $request->integer('version') ?: null);

        return $template
            ? response()->json(['success' => true, 'data' => $template])
            : response()->json(['success' => false, 'error' => 'Template not found'], 404);
    }

    public function putProfile(Request $request, string $externalId): JsonResponse
    {
        return $this->run($request, 'profiles', $externalId, [
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
        ], fn (ConditionSyncService $s) => $s->putProfile($externalId, $request->all()));
    }

    public function putAssessment(Request $request, string $externalId): JsonResponse
    {
        return $this->run($request, 'assessments', $externalId, [
            'template_code' => 'required|string|max:40',
            'template_version' => 'required|integer|min:1',
            'profile_id' => 'required|string|max:191',
            'collection' => 'nullable|string|max:255',
            'book_id' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:1024',
            'author' => 'nullable|string|max:1024',
            'isbn' => 'nullable|string|max:32',
            'assessed_at' => 'required|date',
            'assessor' => 'nullable|string|max:255',
            'training_eligible' => 'nullable|boolean',
            'fields' => 'required|array',
        ], fn (ConditionSyncService $s) => $s->putAssessment($externalId, $request->all()));
    }

    public function putPhoto(Request $request, string $externalId, string $photoExternalId): JsonResponse
    {
        return $this->run($request, 'photos', $photoExternalId, [
            'file' => 'required|file|max:51200|mimes:jpg,jpeg,png,webp,tif,tiff,heic',
            'sha256' => 'required|string|size:64',
            'role' => 'nullable|string|max:50',
            'title' => 'nullable|string|max:500',
            'captured_at' => 'nullable|date',
            'annotations' => 'nullable',
        ], function (ConditionSyncService $s, array $data) use ($request, $externalId, $photoExternalId) {
            if (! preg_match('/^'.self::EXTERNAL_ID.'$/', $externalId)) {
                throw new ConditionSyncException('The assessment id has characters outside A-Z, a-z, 0-9 and : . _ @ -.', 422);
            }
            if (is_string($data['annotations'] ?? null) && $data['annotations'] !== '' && json_decode($data['annotations']) === null) {
                throw new ConditionSyncException('annotations must be JSON.', 422);
            }

            return $s->putPhoto($externalId, $photoExternalId, $request->file('file'), array_diff_key($data, ['file' => 1]));
        });
    }

    public function putSurvey(Request $request, string $externalId, string $surveyExternalId): JsonResponse
    {
        return $this->run($request, 'surveys', $surveyExternalId, [
            'dictionary_version' => 'required|string|max:50',
            'submitted_at' => 'nullable|date',
            'questions' => 'nullable|array',
            'answers' => 'required|array',
            'answers.*.section_id' => 'required',
            'answers.*.question_id' => 'required',
        ], fn (ConditionSyncService $s) => $s->putSurvey($externalId, $surveyExternalId, $request->all()));
    }

    public function putReport(Request $request, string $externalId, string $reportExternalId): JsonResponse
    {
        return $this->run($request, 'reports', $reportExternalId, [
            'file' => 'required|file|max:102400|mimes:pdf',
            'sha256' => 'required|string|size:64',
            'report_type' => 'required|string|max:50',
            'title' => 'nullable|string|max:255',
            'generated_at' => 'nullable|date',
            'covers' => 'nullable|array',
            'covers.*' => 'string|max:191',
        ], fn (ConditionSyncService $s, array $data) => $s->putReport($externalId, $reportExternalId, $request->file('file'), array_diff_key($data, ['file' => 1])));
    }

    public function status(Request $request): JsonResponse
    {
        try {
            $since = $request->query('since');

            return response()->json(['success' => true, 'data' => $this->service($request)->status(is_string($since) && $since !== '' ? $since : null)]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'since must be a date'], 422);
        }
    }
}
