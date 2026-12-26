<?php

/**
 * DecisionCaptureService - record intake and decisions posted by decision systems.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use AhgRecordsManage\Services\DisposalClassService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One request is recorded when it is received (intake) and one decision when
 * it is made. Each event is canonicalised, chained and signed on receipt
 * (DecisionIntegrityService) in the same transaction as the row it covers,
 * so a stored record always has its receipt. An outcome that does not name a
 * known outcome class is refused by the rules below.
 */
class DecisionCaptureService
{
    public function __construct(
        private DecisionIntegrityService $integrity,
        private OutcomeClasses $classes,
    ) {
    }

    /** Validation rules for an intake (request received). */
    public function intakeRules(): array
    {
        return [
            'system' => ['required', 'string', 'max:64'],
            'request_ref' => ['required', 'string', 'max:191'],
            'subject_ref' => ['required', 'string', 'max:191'],
            'request_type' => ['nullable', 'string', 'max:100'],
            'received_at' => ['nullable', 'date'],
        ];
    }

    /** Validation rules for a decision. */
    public function decisionRules(): array
    {
        return [
            'system' => ['required', 'string', 'max:64'],
            'request_ref' => ['required', 'string', 'max:191'],
            'subject_ref' => ['nullable', 'string', 'max:191'],
            'request_type' => ['nullable', 'string', 'max:100'],
            'received_at' => ['nullable', 'date'],
            'decided_at' => ['required', 'date'],
            'outcome' => ['required', 'array'],
            'outcome.class' => ['required', 'string', Rule::in($this->classes->codes())],
            'outcome.code' => ['nullable', 'string', 'max:100'],
            'outcome.summary' => ['nullable', 'string', 'max:2000'],
            'inputs' => ['required', 'array', 'min:1', 'max:500'],
            'inputs.*.name' => ['required', 'string', 'max:255'],
            'inputs.*.value' => ['nullable'],
            'inputs.*.sha256' => ['nullable', 'required_without:inputs.*.value', 'regex:/^[a-f0-9]{64}$/'],
            'inputs.*.pointer' => ['nullable', 'string', 'max:2000'],
            'versions' => ['required', 'array'],
            'versions.ruleset' => ['required', 'string', 'max:191'],
            'versions.model' => ['nullable', 'string', 'max:191'],
            'versions.configuration' => ['nullable', 'string', 'max:191'],
            'authority' => ['nullable', 'string', 'max:5000'],
            'trace' => ['required', 'array', 'min:1', 'max:1000'],
            'human_step' => ['required', 'array'],
            'human_step.involved' => ['required', 'boolean'],
            'human_step.statement' => ['nullable', 'required_if:human_step.involved,false,0', 'string', 'max:2000'],
            'human_step.role' => ['nullable', 'required_if:human_step.involved,true,1', 'string', 'max:255'],
            'human_step.action' => ['nullable', 'required_if:human_step.involved,true,1', 'string', 'max:255'],
            'human_step.actor' => ['nullable', 'string', 'max:255'],
            'human_step.at' => ['nullable', 'date'],
            'reasons' => ['required', 'array'],
            'reasons.sent' => ['required', 'boolean'],
            'reasons.text' => ['nullable', 'required_if:reasons.sent,true,1', 'string', 'max:20000'],
            'reasons.sent_at' => ['nullable', 'date'],
            'reasons.channel' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function validationMessages(): array
    {
        return [
            'outcome.class.required' => 'The outcome must be classified: give outcome.class.',
            'outcome.class.in' => 'Unclassified outcome: outcome.class must be one of the decision outcome classes (:values).',
            'human_step.statement.required_if' => 'With no human step, say so explicitly in human_step.statement.',
            'inputs.*.sha256.required_without' => 'Each input needs its value, or its sha256 and a pointer.',
        ];
    }

    /** The active system with this code that this key may post for, or a CaptureRefused. */
    public function systemFor(string $code, ?int $apiKeyId): object
    {
        $system = DB::table('decision_system')->where('code', $code)->where('is_active', 1)->first();
        if (! $system) {
            throw new CaptureRefused('No active decision system is registered with code "'.$code.'".', 422);
        }
        if ($system->api_key_id && $apiKeyId !== null && (int) $system->api_key_id !== $apiKeyId) {
            throw new CaptureRefused('This API key may not post for decision system "'.$code.'".', 403);
        }

        return $system;
    }

    /**
     * Record a request as received. Idempotent: the same request posted again
     * returns the existing row with created=false.
     *
     * @return array{request:object,receipt:object,created:bool}
     */
    public function recordIntake(array $data, ?int $apiKeyId): array
    {
        $system = $this->systemFor($data['system'], $apiKeyId);

        return DB::transaction(function () use ($system, $data) {
            $existing = DB::table('decision_request')->where('system_id', $system->id)
                ->where('request_ref', $data['request_ref'])->lockForUpdate()->first();
            if ($existing) {
                return ['request' => $existing, 'receipt' => $this->receiptRow($existing->intake_receipt_id), 'created' => false];
            }
            $request = $this->insertIntake($system, $data);

            return ['request' => $request, 'receipt' => $this->receiptRow($request->intake_receipt_id), 'created' => true];
        });
    }

    /**
     * Record a decision. Records the intake at the same time when the system
     * did not post one. A second decision for the same request is refused.
     *
     * @return array{record:object,receipt:object}
     */
    public function recordDecision(array $data, ?int $apiKeyId): array
    {
        $system = $this->systemFor($data['system'], $apiKeyId);
        $kind = (string) $this->classes->kind($data['outcome']['class']);

        return DB::transaction(function () use ($system, $data, $kind) {
            $request = DB::table('decision_request')->where('system_id', $system->id)
                ->where('request_ref', $data['request_ref'])->lockForUpdate()->first();
            if (! $request) {
                if (empty($data['subject_ref'])) {
                    throw new CaptureRefused('No intake was recorded for this request: give subject_ref so it can be recorded now.', 422);
                }
                $request = $this->insertIntake($system, $data);
            }
            if (DB::table('decision_record')->where('request_id', $request->id)->exists()) {
                throw new CaptureRefused('A decision is already recorded for request "'.$data['request_ref'].'". Records are not overwritten.', 409);
            }

            $uuid = (string) Str::uuid();
            $content = $this->content($uuid, $system, $request, $data, $kind);
            $hash = DecisionIntegrityService::contentHash($content);
            $decidedAt = Carbon::parse($data['decided_at'])->utc();
            $retention = $system->disposal_class_id
                ? app(DisposalClassService::class)->calculateDisposalDate((int) $system->disposal_class_id, $decidedAt->toDateString())
                : null;

            $recordId = (int) DB::table('decision_record')->insertGetId([
                'uuid' => $uuid,
                'system_id' => $system->id,
                'request_id' => $request->id,
                'outcome_class' => $data['outcome']['class'],
                'outcome_code' => $data['outcome']['code'] ?? null,
                'decided_at' => $decidedAt->format('Y-m-d H:i:s'),
                'human_involved' => filter_var($data['human_step']['involved'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'ruleset_version' => $data['versions']['ruleset'],
                'model_version' => $data['versions']['model'] ?? null,
                'config_version' => $data['versions']['configuration'] ?? null,
                'content' => json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'content_sha256' => $hash,
                'disposal_class_id' => $system->disposal_class_id,
                'retention_until' => $retention,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            [, $receiptId] = $this->integrity->append('decision', [
                'system' => $system->code,
                'request_ref' => $request->request_ref,
                'record_uuid' => $uuid,
                'outcome_class' => $data['outcome']['class'],
                'outcome_kind' => $kind,
                'content_sha256' => $hash,
            ], (int) $request->id, $recordId);
            DB::table('decision_record')->where('id', $recordId)->update(['receipt_id' => $receiptId]);

            return [
                'record' => DB::table('decision_record')->where('id', $recordId)->first(),
                'receipt' => $this->receiptRow($receiptId),
            ];
        });
    }

    private function insertIntake(object $system, array $data): object
    {
        $received = isset($data['received_at']) ? Carbon::parse($data['received_at'])->utc() : Carbon::now('UTC');
        $id = (int) DB::table('decision_request')->insertGetId([
            'system_id' => $system->id,
            'request_ref' => $data['request_ref'],
            'subject_ref' => $data['subject_ref'],
            'request_type' => $data['request_type'] ?? null,
            'received_at' => $received->format('Y-m-d H:i:s'),
            'due_at' => $received->copy()->addDays((int) $system->decision_period_days)->format('Y-m-d H:i:s'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        [, $receiptId] = $this->integrity->append('intake', [
            'system' => $system->code,
            'request_ref' => $data['request_ref'],
            'subject_ref_sha256' => hash('sha256', (string) $data['subject_ref']),
            'received_at' => $received->format('Y-m-d\TH:i:s\Z'),
        ], $id, null);
        DB::table('decision_request')->where('id', $id)->update(['intake_receipt_id' => $receiptId]);

        return DB::table('decision_request')->where('id', $id)->first();
    }

    /** The canonical decision record, as kept and as hashed. */
    private function content(string $uuid, object $system, object $request, array $data, string $kind): array
    {
        $iso = fn ($v) => $v ? Carbon::parse($v)->utc()->format('Y-m-d\TH:i:s\Z') : null;
        $human = $data['human_step'];
        $human['involved'] = filter_var($human['involved'], FILTER_VALIDATE_BOOLEAN);
        $reasons = $data['reasons'];
        $reasons['sent'] = filter_var($reasons['sent'], FILTER_VALIDATE_BOOLEAN);

        return array_filter([
            'record_type' => 'decision-record',
            'version' => 1,
            'uuid' => $uuid,
            'system' => ['code' => $system->code, 'name' => $system->name, 'operator' => $system->operator_name],
            'request' => [
                'ref' => $request->request_ref,
                'subject_ref' => $request->subject_ref,
                'type' => $request->request_type,
                'received_at' => $iso($request->received_at),
            ],
            'decided_at' => $iso($data['decided_at']),
            'outcome' => [
                'class' => $data['outcome']['class'],
                'kind' => $kind,
                'code' => $data['outcome']['code'] ?? null,
                'summary' => $data['outcome']['summary'] ?? null,
            ],
            'inputs' => array_values($data['inputs']),
            'versions' => [
                'ruleset' => $data['versions']['ruleset'],
                'model' => $data['versions']['model'] ?? null,
                'configuration' => $data['versions']['configuration'] ?? null,
            ],
            'authority' => ($data['authority'] ?? null) ?: $system->authority,
            'trace' => array_values($data['trace']),
            'human_step' => $human,
            'reasons' => $reasons,
            'captured_at' => Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),
        ], fn ($v) => $v !== null);
    }

    private function receiptRow(?int $id): ?object
    {
        return $id ? DB::table('decision_receipt')->where('id', $id)->first() : null;
    }
}
