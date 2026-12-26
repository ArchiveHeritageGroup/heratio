<?php

/**
 * heratio#1855 - manifest and decision exchange over the API.
 *
 *   POST /api/v2/transfer/offers                          submit a manifest (heratio-transfer-manifest/1)
 *   GET  /api/v2/transfer/offers                          offers the caller may see, with status
 *   GET  /api/v2/transfer/offers/{reference}              the decision (heratio-transfer-decision/1)
 *   POST /api/v2/transfer/offers/{reference}/lines/{n}/answer   answer a query on a line
 *
 * The caller must act for the transferring body: an API key bound to the body
 * (transfer_body.api_key_id), a records officer of the body, or archive staff.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Controllers;

use AhgTransfer\Services\TransferExchangeService;
use AhgTransfer\Services\TransferOfferService;
use AhgTransfer\Support\TransferAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferApiController extends Controller
{
    public function __construct(private TransferOfferService $offers, private TransferExchangeService $exchange) {}

    public function submit(Request $request): JsonResponse
    {
        try {
            $data = $this->exchange->fromManifest((array) $request->json()->all());
            if (! $data['body_id'] || ! $this->may($request, (int) $data['body_id'])) {
                return $this->fail(403, 'Forbidden', __('This caller may not submit offers for that transferring body.'));
            }
            $id = $this->offers->submit($data, $this->user($request), 'api');
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'error' => 'Unprocessable', 'errors' => $e->errors()], 422);
        }

        return response()->json(['success' => true, 'data' => $this->exchange->decision($id)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $bodies = TransferAccess::bodyIds($this->user($request));
        $keyBodies = DB::table('transfer_body')->where('api_key_id', $request->attributes->get('api_key_id') ?: 0)->pluck('id')->all();
        $rows = DB::table('transfer_offer')
            ->when($bodies !== null, fn ($q) => $q->whereIn('body_id', array_merge($bodies, $keyBodies) ?: [0]))
            ->orderByDesc('id')->limit(500)->get(['reference', 'external_reference', 'title', 'status', 'submitted_at', 'decided_at', 'transfer_due']);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function decision(Request $request, string $reference): JsonResponse
    {
        $offer = $this->offers->findByReference($reference);
        if (! $offer || ! $this->may($request, (int) $offer->body_id)) {
            return $this->fail(404, 'Not Found', __('No such offer.'));
        }

        return response()->json(['success' => true, 'data' => $this->exchange->decision((int) $offer->id)]);
    }

    public function answer(Request $request, string $reference, int $lineNo): JsonResponse
    {
        $offer = $this->offers->findByReference($reference);
        if (! $offer || ! $this->may($request, (int) $offer->body_id)) {
            return $this->fail(404, 'Not Found', __('No such offer.'));
        }
        $lineId = DB::table('transfer_offer_line')->where('offer_id', $offer->id)->where('line_no', $lineNo)->value('id');
        try {
            $this->offers->answerQuery((int) $lineId, (string) $request->input('answer'), $this->user($request));
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'error' => 'Unprocessable', 'errors' => $e->errors()], 422);
        }

        return response()->json(['success' => true, 'data' => $this->exchange->decision((int) $offer->id)]);
    }

    private function may(Request $request, int $bodyId): bool
    {
        return TransferAccess::mayActFor($this->user($request), $bodyId, $request->attributes->get('api_key_id') ? (int) $request->attributes->get('api_key_id') : null);
    }

    private function user(Request $request): ?int
    {
        $u = $request->attributes->get('api_user_id');

        return $u ? (int) $u : null;
    }

    private function fail(int $status, string $error, string $message): JsonResponse
    {
        return response()->json(['success' => false, 'error' => $error, 'message' => $message], $status);
    }
}
