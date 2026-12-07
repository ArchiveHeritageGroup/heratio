<?php

/**
 * SuggestController - AI description suggestions and the suggestion / relationship review queues.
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

/**
 * AI description suggestions and the suggestion / relationship review queues.
 *
 * Split out of the former AiController; shared helpers live in AiControllerBase.
 */
class SuggestController extends AiControllerBase
{
    /**
     * POST: Generate description suggestion (AJAX/JSON).
     */
    public function suggestDescription(Request $request)
    {
        $request->validate([
            'title'   => 'required|string|min:2',
            'context' => 'nullable|string',
        ]);

        $title   = $request->input('title');
        $context = $request->input('context', '');

        $startTime = microtime(true);
        $result    = $this->llmService->suggestDescription($title, $context);
        $elapsed   = round((microtime(true) - $startTime) * 1000);

        if ($result === null) {
            return response()->json([
                'success' => false,
                'error'   => 'Description suggestion failed. Check LLM configuration.',
            ], 500);
        }

        return response()->json([
            'success'            => true,
            'description'        => $result,
            'processing_time_ms' => $elapsed,
        ]);
    }

    public function review(Request $request)
    {
        return view('ahg-ai-services::review', ['rows' => collect()]);
    }

    /**
     * AI > Suggest review: field texts, translations and transcripts proposed
     * for records (heratio#1559, #1564), waiting for an archivist.
     */
    public function suggestReview(Request $request)
    {
        $service = app(\AhgAiServices\Services\DescriptionSuggestionService::class);
        $status = in_array($request->query('status'), $service::STATUSES, true) ? $request->query('status') : 'pending';

        return view('ahg-ai-services::suggest-review', [
            'rows' => $service->paginate($status),
            'status' => $status,
            'counts' => $service->counts(),
            'statuses' => $service::STATUSES,
        ]);
    }

    /**
     * AI > Relationship review: relationships between people or organisations
     * proposed for records (heratio#1563), waiting for an archivist.
     */
    public function relationshipReview(Request $request)
    {
        $service = app(\AhgAiServices\Services\RelationshipProposalService::class);
        $status = in_array($request->query('status'), $service::STATUSES, true) ? $request->query('status') : 'pending';

        return view('ahg-ai-services::relationship-review', [
            'rows' => $service->paginate($status),
            'status' => $status,
            'counts' => $service->counts(),
            'statuses' => $service::STATUSES,
        ]);
    }

    /**
     * POST /admin/ai/relationship-review/{id} - approve or reject.
     */
    public function relationshipReviewDecision(Request $request, int $id)
    {
        $request->validate(['decision' => 'required|in:approve,reject', 'notes' => 'nullable|string|max:2000']);
        try {
            $message = app(\AhgAiServices\Services\RelationshipProposalService::class)->decide(
                $id, $request->input('decision'), $request->input('notes'), (int) auth()->id()
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /**
     * POST /admin/ai/suggest-review/{id} - approve (optionally edited) or reject.
     */
    public function suggestReviewDecision(Request $request, int $id)
    {
        $request->validate([
            'decision' => 'required|in:approve,reject',
            'edited_text' => 'nullable|string|max:65000',
            'notes' => 'nullable|string|max:2000',
        ]);
        try {
            $message = app(\AhgAiServices\Services\DescriptionSuggestionService::class)->decide(
                $id, $request->input('decision'), $request->input('edited_text'), $request->input('notes'), (int) auth()->id()
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /* ================================================================== */
    /*  LLM Description Suggestion (ported from AtoM ahgAIPlugin)         */
    /* ================================================================== */

    /**
     * GET /admin/ai/suggest/{id}
     * Generate a description suggestion for an object.
     */
    public function suggest(Request $request, int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $templateId  = $request->input('template_id');
        $llmConfigId = $request->input('llm_config_id');
        $userId      = auth()->id();

        $object = $this->getInformationObject($id, app()->getLocale());
        if (!$object) {
            return response()->json(['success' => false, 'error' => 'Object not found']);
        }

        $result = $this->llmService->generateSuggestion($id, $templateId, $llmConfigId, $userId);
        return response()->json($result);
    }

    /**
     * GET /admin/ai/suggest/{id}/preview
     * Preview a suggestion without saving.
     */
    public function suggestPreview(Request $request, int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $templateId  = $request->input('template_id');
        $llmConfigId = $request->input('llm_config_id');

        $object = $this->getInformationObject($id, app()->getLocale());
        if (!$object) {
            return response()->json(['success' => false, 'error' => 'Object not found']);
        }

        $context = $this->llmService->gatherContext($id);
        if (!($context['success'] ?? false)) {
            return response()->json($context);
        }

        $template = $this->llmService->getTemplateForObject($id, $templateId);
        if (!$template) {
            return response()->json(['success' => false, 'error' => 'No template available']);
        }

        $prompts = $this->llmService->buildPrompt($template, $context['data']);
        $result  = $this->llmService->completeFull($prompts['system'], $prompts['user'], $llmConfigId);

        if (!($result['success'] ?? false)) {
            return response()->json($result);
        }

        return response()->json([
            'success'           => true,
            'preview_text'      => $result['text'],
            'existing_text'     => $context['data']['scope_and_content'] ?? null,
            'tokens_used'       => $result['tokens_used'] ?? 0,
            'model_used'        => $result['model'] ?? '',
            'generation_time_ms'=> $result['generation_time_ms'] ?? 0,
            'template_name'     => $template->name ?? '',
            'has_ocr'           => !empty($context['data']['ocr_text']),
            'context_summary'   => [
                'title'      => $context['data']['title'] ?? '',
                'identifier' => $context['data']['identifier'] ?? '',
                'level'      => $context['data']['level_of_description'] ?? '',
                'date_range' => $context['data']['date_range'] ?? '',
            ],
        ]);
    }

    /**
     * GET /admin/ai/suggest/{id}/view
     * View a single suggestion detail.
     */
    public function suggestView(int $id)
    {
        $culture = app()->getLocale();

        $suggestion = DB::table('ahg_ai_suggestion')->where('id', $id)->first();
        if (!$suggestion) {
            return response()->json(['success' => false, 'error' => 'Suggestion not found']);
        }
        if ($fenced = $this->aiFence((int) $suggestion->object_id)) {
            return $fenced;
        }

        $objectTitle = DB::table('information_object_i18n')
            ->where('id', $suggestion->object_id)
            ->where('culture', $culture)
            ->value('title') ?? 'Untitled';

        $objectSlug = DB::table('slug')
            ->where('object_id', $suggestion->object_id)
            ->value('slug');

        return response()->json([
            'success'      => true,
            'suggestion'   => $suggestion,
            'object_title' => $objectTitle,
            'object_slug'  => $objectSlug,
        ]);
    }

    /**
     * POST /admin/ai/suggest/{id}/decision
     * Process suggestion decision (approve/reject).
     */
    public function suggestDecision(Request $request, int $id)
    {
        $decision   = $request->input('decision', '');
        $editedText = $request->input('edited_text');
        $notes      = $request->input('notes');
        $userId     = auth()->id();

        $suggestion = DB::table('ahg_ai_suggestion')->where('id', $id)->first();
        if (!$suggestion) {
            return response()->json(['success' => false, 'error' => 'Suggestion not found']);
        }

        if ($decision === 'approve') {
            $culture = app()->getLocale();
            $text    = $editedText ?: $suggestion->suggested_value;

            // Audit H-15: the applied text, the decision and its signed audit
            // row commit together, or not at all.
            DB::transaction(function () use ($suggestion, $culture, $text, $id, $userId, $notes, $editedText) {
                DB::table('information_object_i18n')
                    ->where('id', $suggestion->object_id)
                    ->where('culture', $culture)
                    ->update(['scope_and_content' => $text]);

                DB::table('ahg_ai_suggestion')->where('id', $id)->update([
                    'status'      => 'approved',
                    'reviewed_by' => $userId,
                    'reviewed_at' => now(),
                    'notes'       => $notes,
                ]);

                app(\AhgAuditTrail\Services\AuditLogger::class)->logAction(
                    $editedText ? 'ai_override' : 'ai_approve', 'ahg_ai_suggestion', $id,
                    ['information_object_id' => (int) $suggestion->object_id, 'field' => 'scope_and_content'],
                );
            });

            return response()->json(['success' => true, 'message' => 'Suggestion approved and applied']);
        } elseif ($decision === 'reject') {
            DB::transaction(function () use ($suggestion, $id, $userId, $notes) {
                DB::table('ahg_ai_suggestion')->where('id', $id)->update([
                    'status'      => 'rejected',
                    'reviewed_by' => $userId,
                    'reviewed_at' => now(),
                    'notes'       => $notes,
                ]);

                app(\AhgAuditTrail\Services\AuditLogger::class)->logAction(
                    'ai_reject', 'ahg_ai_suggestion', $id,
                    ['information_object_id' => (int) $suggestion->object_id],
                );
            });

            return response()->json(['success' => true, 'message' => 'Suggestion rejected']);
        }

        return response()->json(['success' => false, 'error' => 'Invalid decision']);
    }

    /**
     * GET /admin/ai/suggest/object/{id}
     * Get suggestions for a specific object.
     */
    public function suggestObject(Request $request, int $id)
    {
        if ($fenced = $this->aiFence($id)) {
            return $fenced;
        }
        $status = $request->input('status');

        $query = DB::table('ahg_ai_suggestion')->where('object_id', $id);
        if ($status) {
            $query->where('status', $status);
        }

        $suggestions = $query->orderByDesc('created_at')->get();

        return response()->json(['success' => true, 'suggestions' => $suggestions]);
    }
}
