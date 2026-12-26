<?php

/**
 * CaptureApiController - the decision records capture API (heratio#1851).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Controllers;

use AhgDecisionRecords\Services\CaptureRefused;
use AhgDecisionRecords\Services\DecisionCaptureService;
use AhgDecisionRecords\Services\DecisionChainStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Server to server: a key with the decision-capture scope. One request or one
 * decision per call, posted at the moment it happens. Every stored event
 * comes back with its signed receipt.
 */
class CaptureApiController extends Controller
{
    /** Largest accepted body: a decision record, not a document store. */
    private const MAX_BODY_BYTES = 2_000_000;

    public function __construct(private DecisionCaptureService $capture)
    {
    }

    public function intake(Request $request): JsonResponse
    {
        return $this->handle($request, $this->capture->intakeRules(), function (array $data, ?int $keyId) {
            $r = $this->capture->recordIntake($data, $keyId);

            return response()->json([
                'success' => true,
                'created' => $r['created'],
                'request' => $this->requestView($r['request']),
                'receipt' => $this->receiptView($r['receipt']),
            ], $r['created'] ? 201 : 200);
        });
    }

    public function decision(Request $request): JsonResponse
    {
        return $this->handle($request, $this->capture->decisionRules(), function (array $data, ?int $keyId) {
            $r = $this->capture->recordDecision($data, $keyId);

            return response()->json([
                'success' => true,
                'record' => [
                    'uuid' => $r['record']->uuid,
                    'outcome_class' => $r['record']->outcome_class,
                    'content_sha256' => $r['record']->content_sha256,
                    'retention_until' => $r['record']->retention_until,
                ],
                'receipt' => $this->receiptView($r['receipt']),
            ], 201);
        });
    }

    /** The stored state of one request: received, decided or not, and its receipts. */
    public function show(Request $request, string $system, string $ref): JsonResponse
    {
        try {
            $sys = $this->capture->systemFor($system, $request->attributes->get('api_key_id'));
        } catch (CaptureRefused $e) {
            return $this->refused($e);
        }
        $row = DB::table('decision_request')->where('system_id', $sys->id)->where('request_ref', $ref)->first();
        if (! $row) {
            return response()->json(['success' => false, 'error' => 'Not Found', 'message' => 'No such request.'], 404);
        }
        $record = DB::table('decision_record')->where('request_id', $row->id)->first();
        $receipts = DB::table('decision_receipt')->where('request_id', $row->id)->orderBy('seq')->get();

        return response()->json([
            'success' => true,
            'request' => $this->requestView($row),
            'decision' => $record ? ['uuid' => $record->uuid, 'outcome_class' => $record->outcome_class,
                'decided_at' => $record->decided_at, 'content_sha256' => $record->content_sha256,
                'disposed' => (bool) $record->disposed_at] : null,
            'receipts' => $receipts->map(fn ($r) => $this->receiptView($r))->all(),
        ]);
    }

    private function handle(Request $request, array $rules, callable $store): JsonResponse
    {
        if (strlen((string) $request->getContent()) > self::MAX_BODY_BYTES) {
            return response()->json(['success' => false, 'error' => 'Payload Too Large',
                'message' => 'Send the hashes and pointers of large inputs, not the inputs themselves.'], 413);
        }
        $v = Validator::make($request->all(), $rules, $this->capture->validationMessages());
        if ($v->fails()) {
            return response()->json(['success' => false, 'error' => 'Unprocessable Entity',
                'message' => $v->errors()->first(), 'errors' => $v->errors()], 422);
        }
        try {
            return $store($v->validated(), $request->attributes->get('api_key_id'));
        } catch (CaptureRefused $e) {
            return $this->refused($e);
        }
    }

    private function refused(CaptureRefused $e): JsonResponse
    {
        return response()->json(['success' => false, 'error' => 'Refused', 'message' => $e->getMessage()], $e->status());
    }

    private function requestView(object $r): array
    {
        return ['request_ref' => $r->request_ref, 'subject_ref' => $r->subject_ref, 'received_at' => $r->received_at,
            'due_at' => $r->due_at];
    }

    private function receiptView(?object $row): ?array
    {
        return $row ? DecisionChainStore::toReceipt($row)->toArray() : null;
    }
}
