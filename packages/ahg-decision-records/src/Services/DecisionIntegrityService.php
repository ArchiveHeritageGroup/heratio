<?php

/**
 * DecisionIntegrityService - canonicalise, hash-chain and sign decision events.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use AhgCore\Support\SigningKeyPath;
use AhgInferenceReceipts\JcsEncoder;
use AhgInferenceReceipts\KeyPair;
use AhgInferenceReceipts\Receipt;
use AhgInferenceReceipts\ReceiptChain;
use AhgInferenceReceipts\Signer;
use AhgInferenceReceipts\VerificationResult;
use Illuminate\Support\Facades\DB;

/**
 * Reuses ahg-inference-receipts: RFC 8785 canonical JSON, SHA-256 chain and an
 * Ed25519 signature with the install's signing key (the same key the audit
 * chain and the AI inference receipts use). A receipt carries hashes, never
 * the decision's content, so disposing of a record's content later leaves
 * the chain intact and verifiable.
 */
class DecisionIntegrityService
{
    private ?KeyPair $keyPair = null;

    /** SHA-256 hex of the canonical (RFC 8785) form of a value. */
    public static function contentHash(array $content): string
    {
        return hash('sha256', JcsEncoder::encode($content));
    }

    public function keyPair(): KeyPair
    {
        if ($this->keyPair === null) {
            [$this->keyPair] = KeyPair::loadOrCreate(SigningKeyPath::secret(), SigningKeyPath::public());
        }

        return $this->keyPair;
    }

    /**
     * Append one event to the chain. Call inside a transaction: the chain tip
     * is locked until it commits. Returns [Receipt, decision_receipt.id].
     *
     * @return array{0:Receipt,1:int}
     */
    public function append(string $event, array $payload, ?int $requestId, ?int $recordId): array
    {
        $store = (new DecisionChainStore())->withContext($event, $requestId, $recordId);
        $chain = ReceiptChain::withSingleKey($store, new Signer($this->keyPair()));
        $receipt = $chain->append(['event' => $event] + $payload);

        return [$receipt, (int) $store->lastInsertedId()];
    }

    /** Verify the whole chain (or a slice) with the current key. */
    public function verifyChain(int $fromSeq = 0, ?int $toSeq = null): VerificationResult
    {
        $chain = ReceiptChain::withSingleKey(new DecisionChainStore(), new Signer($this->keyPair()));

        return $chain->verify($fromSeq, $toSeq);
    }

    /** Is one stored receipt intact (hash recomputes, signature verifies)? */
    public function verifyReceipt(object $row): bool
    {
        $r = DecisionChainStore::toReceipt($row);
        if (! hash_equals($r->entryHash, Receipt::computeEntryHash($r->toSigningView()))) {
            return false;
        }

        return $r->kid === $this->keyPair()->kid()
            && Signer::verifyBase64($r->signature, hex2bin($r->entryHash), $this->keyPair()->publicKey());
    }

    /** @return list<object> receipts for a request (intake, decision, disposal), oldest first */
    public function receiptsForRequest(int $requestId): array
    {
        return DB::table('decision_receipt')->where('request_id', $requestId)->orderBy('seq')->get()->all();
    }
}
