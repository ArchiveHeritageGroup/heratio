<?php

/**
 * DecisionHandoverService - hand decision records over to archival custody.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use AhgAccessionManage\Services\AccessionService;
use AhgAccessionManage\Services\CaaisProfileService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * When decision records leave the operational store for archival custody,
 * the handover is an accession: the source (the body that runs the system),
 * the custodial history, rights and preservation requirements, recorded with
 * the CAAIS profile of ahg-accession-manage (extent, preservation
 * requirements, and the physical and legal transfer events). The requests
 * handed over point at the accession.
 */
class DecisionHandoverService
{
    public function __construct(private OutcomeClasses $classes)
    {
    }

    public function rules(): array
    {
        return [
            'system_id' => ['required', 'integer', 'exists:decision_system,id'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'rights' => ['required', 'string', 'max:5000'],
            'preservation' => ['required', 'string', 'max:5000'],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array{accession_id:int,requests:int} */
    public function handover(array $data, ?string $agent): array
    {
        $system = DB::table('decision_system')->where('id', $data['system_id'])->first();
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        $requests = DB::table('decision_request')->where('system_id', $system->id)->whereNull('accession_id')
            ->whereBetween('received_at', [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')])
            ->orderBy('received_at')->get(['id', 'received_at']);
        if ($requests->isEmpty()) {
            throw new \RuntimeException(__('No requests in that period are waiting for handover.'));
        }
        $ids = $requests->pluck('id')->all();
        $byClass = DB::table('decision_record')->whereIn('request_id', $ids)
            ->selectRaw('outcome_class, COUNT(*) AS n')->groupBy('outcome_class')->pluck('n', 'outcome_class')->all();
        $decided = array_sum($byClass);
        $seq = DB::table('decision_receipt')->whereIn('request_id', $ids)->selectRaw('MIN(seq) AS lo, MAX(seq) AS hi')->first();
        $period = $from->toDateString().' to '.$to->toDateString();
        $today = Carbon::now()->toDateString();

        return DB::transaction(function () use ($system, $data, $ids, $byClass, $decided, $seq, $period, $today, $agent) {
            $outcomes = implode('; ', array_map(fn ($c, $n) => $this->classes->label($c).': '.$n, array_keys($byClass), $byClass));
            $accessionId = app(AccessionService::class)->create([
                'title' => 'Decision records: '.$system->name.', '.$period,
                'date' => $today,
                'source_of_acquisition' => $system->operator_name,
                'archival_history' => 'Created by the decision system '.$system->name.' ('.$system->code.'), operated by '.$system->operator_name
                    .'. Each request and decision was captured by Heratio at the moment it happened, canonicalised, hash-chained and signed (chain positions '
                    .$seq->lo.' to '.$seq->hi.'), and kept in the operational decision records store until transfer on '.$today.'.'
                    .(! empty($data['note']) ? ' '.$data['note'] : ''),
                'scope_and_content' => count($ids).' requests received '.$period.', '.$decided.' with a recorded decision. Outcomes: '.($outcomes ?: 'none').'.',
                'received_extent_units' => count($ids).' requests, '.$decided.' decision records',
                'physical_characteristics' => $data['preservation'],
                'processing_notes' => 'Rights: '.$data['rights'],
            ]);
            $this->caais($accessionId, count($ids), $data['preservation'], $today, $agent);
            DB::table('decision_request')->whereIn('id', $ids)->update(['accession_id' => $accessionId, 'handed_over_at' => now(), 'updated_at' => now()]);

            return ['accession_id' => $accessionId, 'requests' => count($ids)];
        });
    }

    private function caais(int $accessionId, int $count, string $preservation, string $today, ?string $agent): void
    {
        $caais = new CaaisProfileService();
        if (! $caais->installed()) {
            return;
        }
        $caais->save($accessionId, [
            '_profile' => 1,
            'rules_or_conventions' => 'CAAIS 1.0',
            'extents' => [['extent_type' => 'extent_received', 'quantity' => $count, 'unit' => 'items',
                'content_type' => 'datasets', 'carrier_type' => 'online_transfer', 'digital_file_formats' => 'JSON, JSON-LD']],
            'preservation' => [
                ['requirement_type' => 'technical_access', 'requirement_value' => $preservation],
                ['requirement_type' => 'software_dependency', 'requirement_value' => 'Integrity evidence: RFC 8785 canonical JSON, SHA-256 hash chain, Ed25519 signatures; verifiable offline with the review bundle verifier.'],
            ],
            'events' => [
                ['event_type' => CaaisProfileService::EVENT_PHYSICAL, 'event_date' => $today, 'agent' => $agent, 'note' => 'Transferred from the operational decision records store.'],
                ['event_type' => CaaisProfileService::EVENT_LEGAL, 'event_date' => $today, 'agent' => $agent, 'note' => 'Custody passes to the archive.'],
            ],
        ]);
    }
}
