<?php

/**
 * InferenceLogChainTest - a receipt written to ai_inference_log through the
 * Eloquent store reads back with the same signed timestamp, so the chain
 * verifies. The model used to save ts with 'Y-m-d H:i:s' (milliseconds cut
 * off) and read it back through Carbon's string form (milliseconds cut off
 * again), so every receipt with a non-zero millisecond failed its entry hash
 * and ai-compliance:verify-inference-log stopped at the first receipt.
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

namespace Tests\Feature;

use AhgAiCompliance\Storage\EloquentChainStore;
use AhgInferenceReceipts\KeyPair;
use AhgInferenceReceipts\ReceiptChain;
use AhgInferenceReceipts\Signer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InferenceLogChainTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_stored_receipt_keeps_its_milliseconds_and_verifies(): void
    {
        $store = new EloquentChainStore();
        $chain = ReceiptChain::withSingleKey($store, new Signer(KeyPair::generate()));
        $head = $store->head();
        $from = $head === null ? 0 : $head->seq + 1;

        $ts = new \DateTimeImmutable('2026-05-25T17:36:48.499Z');
        $first = $chain->append(['service' => 'test', 'model_id' => 'm', 'input_fingerprint' => str_repeat('a', 64)], $ts);
        $chain->append(['service' => 'test', 'model_id' => 'm'], $ts->modify('+1 second +128 milliseconds'));

        $this->assertSame('2026-05-25T17:36:48.499Z', $first->ts);
        $this->assertSame('2026-05-25 17:36:48.499', DB::table('ai_inference_log')->where('seq', $from)->value('ts'));
        $read = iterator_to_array($store->range($from, $from), false);
        $this->assertSame('2026-05-25T17:36:48.499Z', $read[0]->ts);

        $result = $chain->verify($from);
        $this->assertTrue($result->ok, 'chain verifies: '.($result->reason ?? ''));
        $this->assertSame(2, $result->checkedCount);
    }
}
