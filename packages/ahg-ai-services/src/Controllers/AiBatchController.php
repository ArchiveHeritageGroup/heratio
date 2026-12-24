<?php

/**
 * AiBatchController - AI batch jobs: create, progress, actions, processing, job view.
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
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * AI batch jobs: create, progress, actions, processing, job view.
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class AiBatchController extends AiControllerBase
{
    public function batch(Request $request)
    {
        $rows = DB::table('job')->where('name', 'LIKE', '%ai%')->orderByDesc('completed_at')->get();
        return view('ahg-ai-services::batch', ['rows' => $rows]);
    }

    public function batchView(int $id)
    {
        $record = DB::table('job')->where('id', $id)->first();
        if (!$record) abort(404);
        return view('ahg-ai-services::batch-view', ['record' => $record]);
    }

    /* ================================================================== */
    /*  Batch Queue Management                                             */
    /* ================================================================== */

    /**
     * GET/POST /admin/ai/batch/create
     */
    public function batchCreate(Request $request)
    {
        if ($request->isMethod('get')) {
            $culture      = app()->getLocale();
            $repositories = DB::table('actor')
                ->join('object', 'actor.id', '=', 'object.id')
                ->join('actor_i18n', 'actor.id', '=', 'actor_i18n.id')
                ->where('object.class_name', 'QubitRepository')
                ->where('actor_i18n.culture', $culture)
                ->orderBy('actor_i18n.authorized_form_of_name')
                ->select('actor.id', 'actor_i18n.authorized_form_of_name as name')
                ->get();

            return view('ahg-ai-services::batch-create', ['repositories' => $repositories]);
        }

        // POST - create batch
        $data = $request->all();

        if (empty($data['name']) || empty($data['task_types'])) {
            return response()->json(['success' => false, 'error' => 'Name and task types are required']);
        }

        try {
            $batchId = DB::table('ahg_ai_batch')->insertGetId([
                'name'             => $data['name'],
                'description'      => $data['description'] ?? null,
                'task_types'       => is_array($data['task_types']) ? implode(',', $data['task_types']) : $data['task_types'],
                'status'           => 'pending',
                'priority'         => $data['priority'] ?? 5,
                'max_concurrent'   => $data['max_concurrent'] ?? 5,
                'delay_between_ms' => $data['delay_between_ms'] ?? 1000,
                'max_retries'      => $data['max_retries'] ?? 3,
                'total_items'      => 0,
                'completed_items'  => 0,
                'failed_items'     => 0,
                'progress_percent' => 0,
                'created_by'       => auth()->id(),
                'created_at'       => now(),
            ]);

            // Get object IDs
            $objectIds = [];
            if (!empty($data['object_ids'])) {
                $objectIds = is_array($data['object_ids']) ? $data['object_ids'] : explode(',', $data['object_ids']);
            } elseif (!empty($data['repository_id'])) {
                $query = DB::table('information_object')
                    ->where('repository_id', $data['repository_id'])
                    ->where('id', '!=', 1);

                if (!empty($data['level_id'])) {
                    $query->where('level_of_description_id', $data['level_id']);
                }
                $objectIds = $query->limit($data['limit'] ?? 1000)->pluck('id')->toArray();
            }

            if (empty($objectIds)) {
                DB::table('ahg_ai_batch')->where('id', $batchId)->delete();
                return response()->json(['success' => false, 'error' => 'No objects selected']);
            }

            // Add items
            $taskTypes = is_array($data['task_types']) ? $data['task_types'] : explode(',', $data['task_types']);
            $itemCount = 0;
            foreach ($objectIds as $objectId) {
                foreach ($taskTypes as $taskType) {
                    DB::table('ahg_ai_job')->insert([
                        'batch_id'   => $batchId,
                        'object_id'  => (int) $objectId,
                        'task_type'  => trim($taskType),
                        'status'     => 'pending',
                        'priority'   => $data['priority'] ?? 5,
                        'created_at' => now(),
                    ]);
                    $itemCount++;
                }
            }

            DB::table('ahg_ai_batch')->where('id', $batchId)->update(['total_items' => $itemCount]);

            if (!empty($data['auto_start'])) {
                DB::table('ahg_ai_batch')->where('id', $batchId)->update(['status' => 'running', 'started_at' => now()]);
            }

            return response()->json([
                'success'    => true,
                'batch_id'   => $batchId,
                'item_count' => $itemCount,
                'message'    => "Batch created with {$itemCount} items",
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * GET /admin/ai/batch/{id}/progress
     */
    public function batchProgress(int $id)
    {
        $batch = DB::table('ahg_ai_batch')->where('id', $id)->first();
        if (!$batch) {
            return response()->json(['success' => false, 'error' => 'Batch not found']);
        }

        $stats = DB::table('ahg_ai_job')
            ->where('batch_id', $id)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return response()->json([
            'success'          => true,
            'status'           => $batch->status,
            'progress_percent' => (float) $batch->progress_percent,
            'total'            => (int) $batch->total_items,
            'completed'        => (int) $batch->completed_items,
            'failed'           => (int) $batch->failed_items,
            'stats'            => $stats,
        ]);
    }

    /**
     * POST /admin/ai/batch/{id}/action
     * Batch actions: start, pause, resume, cancel, retry, delete.
     */
    public function batchAction(Request $request, int $id)
    {
        $action = $request->input('action', '');

        $batch = DB::table('ahg_ai_batch')->where('id', $id)->first();
        if (!$batch) {
            return response()->json(['success' => false, 'error' => 'Batch not found']);
        }

        try {
            switch ($action) {
                case 'start':
                    DB::table('ahg_ai_batch')->where('id', $id)->update(['status' => 'running', 'started_at' => now()]);
                    $message = 'Batch started';
                    break;

                case 'pause':
                    DB::table('ahg_ai_batch')->where('id', $id)->update(['status' => 'paused']);
                    $message = 'Batch paused';
                    break;

                case 'resume':
                    DB::table('ahg_ai_batch')->where('id', $id)->update(['status' => 'running']);
                    $message = 'Batch resumed';
                    break;

                case 'cancel':
                    DB::table('ahg_ai_batch')->where('id', $id)->update(['status' => 'cancelled']);
                    DB::table('ahg_ai_job')->where('batch_id', $id)->where('status', 'pending')->update(['status' => 'cancelled']);
                    $message = 'Batch cancelled';
                    break;

                case 'retry':
                    $count = DB::table('ahg_ai_job')->where('batch_id', $id)->where('status', 'failed')
                        ->update(['status' => 'pending', 'error_message' => null, 'attempt_count' => 0]);
                    if ($count > 0) {
                        DB::table('ahg_ai_batch')->where('id', $id)->update(['status' => 'running']);
                    }
                    $message = $count > 0 ? "Retrying {$count} failed jobs" : 'No failed jobs to retry';
                    break;

                case 'delete':
                    DB::table('ahg_ai_job')->where('batch_id', $id)->delete();
                    DB::table('ahg_ai_batch')->where('id', $id)->delete();
                    $message = 'Batch deleted';
                    break;

                default:
                    return response()->json(['success' => false, 'error' => 'Unknown action']);
            }

            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * POST /admin/ai/batch/{id}/process
     * Process next pending jobs in a batch.
     */
    public function batchProcess(int $id)
    {
        $batch = DB::table('ahg_ai_batch')->where('id', $id)->where('status', 'running')->first();
        if (!$batch) {
            return response()->json(['success' => false, 'error' => 'Batch not found or not running']);
        }

        $jobs = DB::table('ahg_ai_job')
            ->where('batch_id', $id)
            ->where('status', 'pending')
            ->orderBy('priority')
            ->limit($batch->max_concurrent ?? 5)
            ->get();

        $processed = 0;
        foreach ($jobs as $job) {
            // heratio#1803: a record whose AI processing is switched off is skipped, with the reason, not failed.
            if (\AhgCore\Services\AiOptOutService::isExcluded((int) $job->object_id)) {
                DB::table('ahg_ai_job')->where('id', $job->id)->update(['status' => 'skipped', 'error_message' => \AhgCore\Services\AiOptOutService::message((int) $job->object_id), 'completed_at' => now()]);

                continue;
            }
            try {
                DB::table('ahg_ai_job')->where('id', $job->id)->update([
                    'status'     => 'processing',
                    'started_at' => now(),
                ]);

                // Dispatch to appropriate handler based on task_type
                $this->processAiJob($job);

                DB::table('ahg_ai_job')->where('id', $job->id)->update([
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]);

                $processed++;

                // Apply delay
                if (($batch->delay_between_ms ?? 0) > 0) {
                    usleep($batch->delay_between_ms * 1000);
                }
            } catch (\Exception $e) {
                DB::table('ahg_ai_job')->where('id', $job->id)->update([
                    'status'        => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at'  => now(),
                ]);
            }
        }

        // Update batch progress
        $total     = DB::table('ahg_ai_job')->where('batch_id', $id)->count();
        $completed = DB::table('ahg_ai_job')->where('batch_id', $id)->where('status', 'completed')->count();
        $failed    = DB::table('ahg_ai_job')->where('batch_id', $id)->where('status', 'failed')->count();
        $skipped   = DB::table('ahg_ai_job')->where('batch_id', $id)->where('status', 'skipped')->count();
        $percent   = $total > 0 ? round(($completed + $failed + $skipped) / $total * 100, 1) : 0;

        $batchUpdate = [
            'completed_items'  => $completed,
            'failed_items'     => $failed,
            'progress_percent' => $percent,
        ];
        if (($completed + $failed + $skipped) >= $total) {
            $batchUpdate['status']       = 'completed';
            $batchUpdate['completed_at'] = now();
        }

        DB::table('ahg_ai_batch')->where('id', $id)->update($batchUpdate);

        return response()->json(['success' => true, 'processed' => $processed, 'skipped_no_ai' => $skipped]);
    }

    /**
     * GET /admin/ai/job/{id}
     * View individual job details.
     */
    public function jobView(int $id)
    {
        $culture = app()->getLocale();

        $job = DB::table('ahg_ai_job')->where('id', $id)->first();
        if (!$job) {
            return response()->json(['success' => false, 'error' => 'Job not found']);
        }

        $object = DB::table('information_object')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->where('information_object.id', $job->object_id)
            ->select('slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title'))
            ->first();

        return response()->json([
            'success' => true,
            'job'     => $job,
            'object'  => $object,
        ]);
    }

    private function processAiJob(object $job): void
    {
        if ($this->getAiApiUrl() === '') {
            throw new \Exception('The AI service is not configured. Set the API URL in AI Services settings or HERATIO_AI_GATEWAY_URL.');
        }
        $taskType = $job->task_type;
        $objectId = $job->object_id;

        switch ($taskType) {
            case 'ner_extract':
                $culture = app()->getLocale();
                $object  = $this->getInformationObject($objectId, $culture);
                if ($object) {
                    $text    = $this->getObjectText($object);
                    $apiUrl  = $this->getAiApiUrl();
                    $apiKey  = $this->getAiApiKey();
                    $result  = $this->callNerApi($apiUrl, $apiKey, $text);
                    if ($result && ($result['success'] ?? false)) {
                        // Text-only call: entities_v2 offsets match $text.
                        $this->saveExtraction(
                            $objectId,
                            $result['entities'],
                            $text,
                            $this->extractDetailedEntities($result)
                        );
                    }
                }
                break;

            case 'summarize':
                $culture = app()->getLocale();
                $object  = $this->getInformationObject($objectId, $culture);
                if ($object) {
                    $text = $this->getObjectTextForSummary($object);
                    if (!empty(trim($text))) {
                        $apiUrl = $this->getAiApiUrl();
                        $apiKey = $this->getAiApiKey();
                        try {
                            $response = \Illuminate\Support\Facades\Http::timeout(120)
                                ->withHeaders(['Content-Type' => 'application/json', 'X-API-Key' => $apiKey])
                                ->post($apiUrl . '/ai/v1/summarize', ['text' => $text]);
                            if ($response->successful()) {
                                $summary = $response->json('summary');
                                if ($summary) {
                                    $this->saveScopeAndContent($objectId, $summary, $culture);
                                }
                            }
                        } catch (\Exception $e) {
                            throw $e;
                        }
                    }
                }
                break;

            case 'suggest_description':
                $result = $this->llmService->generateSuggestion($objectId, null, null, null);
                if (!($result['success'] ?? false)) {
                    throw new \Exception($result['error'] ?? 'Suggestion failed');
                }
                break;

            default:
                throw new \Exception("Unknown task type: {$taskType}");
        }
    }
}
