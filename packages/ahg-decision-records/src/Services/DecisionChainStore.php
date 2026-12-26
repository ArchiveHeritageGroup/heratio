<?php

/**
 * DecisionChainStore - the decision_receipt table as a receipt chain store.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use AhgInferenceReceipts\Receipt;
use AhgInferenceReceipts\Storage\ChainStore;
use Illuminate\Support\Facades\DB;

/**
 * Backs AhgInferenceReceipts\ReceiptChain with the decision_receipt table.
 * head() locks the chain tip FOR UPDATE, so appends made inside a transaction
 * serialise on it. The event, request and record columns are set by the
 * caller through withContext() before each append.
 */
class DecisionChainStore implements ChainStore
{
    private array $context = [];

    private ?int $lastId = null;

    public function withContext(string $event, ?int $requestId, ?int $recordId): self
    {
        $this->context = ['event' => $event, 'request_id' => $requestId, 'record_id' => $recordId];

        return $this;
    }

    public function lastInsertedId(): ?int
    {
        return $this->lastId;
    }

    public function append(Receipt $receipt): void
    {
        $this->lastId = (int) DB::table('decision_receipt')->insertGetId([
            'seq' => $receipt->seq,
            'event' => $this->context['event'] ?? 'event',
            'request_id' => $this->context['request_id'] ?? null,
            'record_id' => $this->context['record_id'] ?? null,
            'ts' => $receipt->ts,
            'prev_hash' => $receipt->prevHash,
            'entry_hash' => $receipt->entryHash,
            'signature' => $receipt->signature,
            'kid' => $receipt->kid,
            'alg' => $receipt->alg,
            'v' => $receipt->version,
            'payload' => json_encode($receipt->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }

    public function head(): ?Receipt
    {
        $row = DB::table('decision_receipt')->orderByDesc('seq')->lockForUpdate()->first();

        return $row ? self::toReceipt($row) : null;
    }

    public function count(): int
    {
        return DB::table('decision_receipt')->count();
    }

    public function range(int $fromSeq = 0, ?int $toSeq = null): iterable
    {
        $q = DB::table('decision_receipt')->where('seq', '>=', $fromSeq)->orderBy('seq');
        if ($toSeq !== null) {
            $q->where('seq', '<=', $toSeq);
        }
        foreach ($q->lazy(500) as $row) {
            yield self::toReceipt($row);
        }
    }

    public static function toReceipt(object $row): Receipt
    {
        return new Receipt(
            seq: (int) $row->seq,
            ts: (string) $row->ts,
            prevHash: (string) $row->prev_hash,
            payload: (array) (json_decode((string) $row->payload, true) ?: []),
            kid: (string) $row->kid,
            entryHash: (string) $row->entry_hash,
            signature: (string) $row->signature,
            version: (int) $row->v,
            alg: (string) $row->alg,
        );
    }
}
