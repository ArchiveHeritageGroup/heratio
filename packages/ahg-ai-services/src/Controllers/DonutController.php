<?php

/**
 * DonutController - Donut form-understanding extraction, batch, prefill and training.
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

namespace AhgAiServices\Controllers;

use Illuminate\Http\Request;

/**
 * Donut form-understanding extraction, batch, prefill and training.
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class DonutController extends AiControllerBase
{
    // =====================================================================
    // Donut - Document Understanding (FamilySearch ILM Field Extraction)
    // =====================================================================

    /**
     * Donut pre-fill: extract ILM fields from a document image by path.
     * Used by FS Overlay to pre-populate empty fields.
     */
    public function donutPrefill(Request $request)
    {
        $imagePath = $request->input('image_path', '');
        if (!$imagePath || !file_exists($imagePath)) {
            return response()->json(['success' => false, 'error' => 'Image not found: ' . $imagePath]);
        }

        // Upload the file to Donut service (runs on a different server)
        $result = $this->donutService->extract($imagePath);

        if (!$result) {
            return response()->json(['success' => false, 'error' => 'Donut service unavailable']);
        }

        // #63: pre-record provenance for every Donut-derived field. The
        // record exists yet (target_entity_id=0 sentinel); the form-save
        // handler that creates the IO from this Donut output finalises
        // the rows by calling /api/donut-finalize with the session_uuid +
        // new io_id. The session_uuid is carried in the response so the
        // frontend can include it as a hidden field in the create-record
        // form. Per-field call so each suggested value gets its own
        // ahg_ai_inference row + uuid + (eventually) Fuseki graph.
        $sessionUuid = (string) \Illuminate\Support\Str::uuid();
        $occurredAt = now()->toDateTimeString();
        $fields = is_array($result['fields'] ?? null) ? $result['fields']
                 : (is_array($result) ? $result : []);
        foreach ($fields as $fieldName => $value) {
            if (!is_string($fieldName) || $fieldName === '' || $fieldName === 'success') continue;
            $valueStr = is_scalar($value) ? (string) $value : json_encode($value);
            if ($valueStr === '' || $valueStr === null) continue;
            try {
                \Illuminate\Support\Facades\DB::table('ahg_ai_inference')->insert([
                    'uuid'              => (string) \Illuminate\Support\Str::uuid(),
                    'service_name'      => 'DONUT',
                    'model_name'        => 'donut-base',
                    'model_version'     => 'v0',
                    'input_hash'        => hash('sha256', file_get_contents($imagePath)),
                    'output_hash'       => hash('sha256', $valueStr),
                    'output_excerpt'    => mb_substr($valueStr, 0, 500),
                    'confidence'        => isset($result['confidence']) ? (float) $result['confidence'] : null,
                    'target_entity_type'=> 'pending',
                    'target_entity_id'  => 0, // sentinel - finalised at form save
                    'target_field'      => mb_substr($fieldName, 0, 64),
                    // Stash the session uuid + the original image path for
                    // the finalise step. input_excerpt is varchar(500), big
                    // enough for both as a CSV "session=...,image=...".
                    'input_excerpt'     => mb_substr('session=' . $sessionUuid . ',image=' . $imagePath, 0, 500),
                    'user_id'           => \Illuminate\Support\Facades\Auth::id(),
                    'occurred_at'       => $occurredAt,
                ]);
            } catch (\Throwable $e) {
                // Provenance must not break the suggestion flow.
                \Illuminate\Support\Facades\Log::warning('[donut] pre-record failed: ' . $e->getMessage());
            }
        }

        $result['success'] = true;
        $result['donut_session_uuid'] = $sessionUuid;
        return response()->json($result);
    }

    /**
     * #63 Donut finalise endpoint. Called by the form-save handler that
     * creates an information_object from a Donut suggestion - takes the
     * session uuid the frontend received from donutPrefill plus the new
     * IO id, and updates every pending ahg_ai_inference row with the
     * real target_entity_id. Each row's Fuseki write is then attempted
     * via the FusekiSyncService gate the rest of provenance-ai uses.
     */
    public function donutFinalize(Request $request)
    {
        $session = (string) $request->input('session_uuid', '');
        $ioId = (int) $request->input('io_id', 0);
        if ($session === '' || $ioId <= 0) {
            return response()->json(['success' => false, 'error' => 'session_uuid + io_id required']);
        }

        $needle = 'session=' . $session;
        $rows = \Illuminate\Support\Facades\DB::table('ahg_ai_inference')
            ->where('service_name', 'DONUT')
            ->where('target_entity_type', 'pending')
            ->where('input_excerpt', 'like', $needle . '%')
            ->get();

        if ($rows->isEmpty()) {
            return response()->json(['success' => true, 'finalised' => 0, 'note' => 'no pending DONUT rows for session']);
        }

        $count = 0;
        foreach ($rows as $row) {
            \Illuminate\Support\Facades\DB::table('ahg_ai_inference')
                ->where('id', $row->id)
                ->update([
                    'target_entity_type' => 'information_object',
                    'target_entity_id'   => $ioId,
                ]);

            // Best-effort Fuseki write via the existing FusekiSyncService
            // gate. Failure leaves fuseki_graph_uri NULL so the #62 replay
            // command picks it up later.
            try {
                $sync = app(\AhgRic\Services\FusekiSyncService::class);
                $tenant   = config('heratio.ld.tenant', 'ahg');
                $provNs   = config('heratio.ld.provenance_ns');
                $graphUri = "urn:{$tenant}:provenance-ai:inference:" . $row->uuid;
                $turtle = "@prefix prov: <http://www.w3.org/ns/prov#> .\n"
                        . "@prefix ex: <{$provNs}> .\n"
                        . "<{$graphUri}> a prov:Activity ;\n"
                        . "    ex:service \"DONUT\" ;\n"
                        . "    ex:targetField \"" . addslashes($row->target_field) . "\" ;\n"
                        . "    ex:target <urn:{$tenant}:entity:information_object:{$ioId}:" . rawurlencode($row->target_field) . "> .\n";
                $r = $sync->insertRdfStar($graphUri, $turtle);
                if (!empty($r['ok'])) {
                    \Illuminate\Support\Facades\DB::table('ahg_ai_inference')
                        ->where('id', $row->id)
                        ->update(['fuseki_graph_uri' => $graphUri]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::info('[donut-finalise] Fuseki deferred: ' . $e->getMessage());
            }

            $count++;
        }

        return response()->json(['success' => true, 'finalised' => $count, 'session_uuid' => $session, 'io_id' => $ioId]);
    }

    /**
     * Return median field positions from training annotations.
     */
    public function donutPositions(Request $request)
    {
        $docType = $request->input('doc_type', 'type_a');
        $result = $this->donutService->positions($docType);

        if (!$result) {
            return response()->json(['success' => false, 'error' => 'Donut service unavailable']);
        }

        $result['success'] = true;
        return response()->json($result);
    }

    public function donutDashboard()
    {
        $health = $this->donutService->health();
        $training = $this->donutService->trainingStatus();

        return view('ahg-ai-services::donut.dashboard', [
            'health' => $health,
            'training' => $training,
        ]);
    }

    public function donutExtract()
    {
        return view('ahg-ai-services::donut.extract');
    }

    public function donutDoExtract(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,tiff,tif,pdf|max:20480',
        ]);

        $file = $request->file('file');
        $storedPath = $file->store('donut-uploads', 'local');
        $fullPath = storage_path('app/private/' . $storedPath);

        $result = $this->donutService->extract($fullPath);
        @unlink($fullPath);

        if (!$result) {
            return back()->with('error', __('Donut service unavailable. Check that the service is running on port 5008.'));
        }

        if (isset($result['error'])) {
            return back()->with('error', __('Donut extraction failed: :error', ['error' => $result['error']]));
        }

        $jobId = $result['job_id'] ?? 'donut_' . time();
        session()->put("donut_result_{$jobId}", $result);

        return view('ahg-ai-services::donut.results', [
            'result' => $result,
            'jobId' => $jobId,
            'filename' => $file->getClientOriginalName(),
        ]);
    }

    public function donutBatch()
    {
        return view('ahg-ai-services::donut.batch');
    }

    public function donutDoBatch(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:1|max:50',
            'files.*' => 'file|mimes:jpg,jpeg,png,tiff,tif|max:20480',
        ]);

        $paths = [];
        foreach ($request->file('files') as $file) {
            $storedPath = $file->store('donut-uploads', 'local');
            $paths[] = [
                'path' => storage_path('app/private/' . $storedPath),
                'name' => $file->getClientOriginalName(),
            ];
        }

        $filePaths = array_column($paths, 'path');
        $result = $this->donutService->batch($filePaths);

        foreach ($filePaths as $p) {
            @unlink($p);
        }

        if (!$result || !($result['success'] ?? false)) {
            return back()->with('error', __('Donut batch processing failed.'));
        }

        return view('ahg-ai-services::donut.batch-results', [
            'results' => $result['results'] ?? [],
            'jobId' => $result['job_id'] ?? '',
            'count' => $result['count'] ?? 0,
        ]);
    }

    public function donutDownload(string $jobId)
    {
        $result = $this->donutService->downloadResult($jobId);
        if (!$result) {
            abort(404, 'Job not found');
        }

        return response()->json($result)
            ->header('Content-Disposition', "attachment; filename=\"donut-{$jobId}.json\"");
    }

    public function donutTrainingStatus()
    {
        $status = $this->donutService->trainingStatus();
        return response()->json($status ?? ['error' => 'Service unavailable']);
    }

    public function donutStartTraining(Request $request)
    {
        $epochs = (int) $request->input('epochs', 15);
        $batchSize = (int) $request->input('batch_size', 2);

        $result = $this->donutService->triggerTraining($epochs, $batchSize);

        if (!$result) {
            return back()->with('error', __('Could not start Donut training. Check service status.'));
        }

        return back()->with('success', $result['message'] ?? 'Training started.');
    }
}
