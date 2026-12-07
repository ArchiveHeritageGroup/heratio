<?php

/**
 * ManagesPayouts - marketplace seller payouts: list, request, process, complete, batch processing and payout statistics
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

namespace AhgMarketplace\Services\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * marketplace seller payouts: list, request, process, complete, batch processing and payout statistics
 *
 * Split out of MarketplaceService with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait ManagesPayouts
{
    // =========================================================================
    //  PAYOUTS
    // =========================================================================

    /**
     * Get payouts for a seller.
     */
    public function getPayouts(int $sellerId, int $limit = 50, int $offset = 0): array
    {
        $query = DB::table($this->payoutTable)->where('seller_id', $sellerId);

        $total = $query->count();
        $items = $query->orderBy('created_at', 'DESC')
                       ->limit($limit)
                       ->offset($offset)
                       ->get()
                       ->all();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Request a payout (creates a pending payout record).
     */
    public function requestPayout(int $sellerId, float $amount): array
    {
        $seller = DB::table($this->sellerTable)->where('id', $sellerId)->first();
        if (!$seller) {
            return ['success' => false, 'error' => 'Seller not found'];
        }

        $pending = $this->getSellerPendingPayoutAmount($sellerId);
        if ($amount > $pending) {
            return ['success' => false, 'error' => 'Requested amount exceeds available balance'];
        }

        $id = DB::table($this->payoutTable)->insertGetId([
            'seller_id'      => $sellerId,
            'payout_number'  => $this->generatePayoutNumber(),
            'amount'         => $amount,
            'currency'       => $seller->payout_currency ?? 'ZAR',
            'method'         => $seller->payout_method ?? 'bank_transfer',
            'status'         => 'pending',
            'notes'          => 'Seller-requested payout',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return ['success' => true, 'id' => $id];
    }

    /**
     * Process a single payout (admin action).
     */
    public function processPayout(int $payoutId, int $processedBy): array
    {
        $payout = DB::table($this->payoutTable)->where('id', $payoutId)->first();
        if (!$payout) {
            return ['success' => false, 'error' => 'Payout not found'];
        }

        if ($payout->status !== 'pending') {
            return ['success' => false, 'error' => 'Payout is not in pending status'];
        }

        // Check cooling period
        $coolingDays = (int) $this->getSetting('payout_cooling_period_days', 5);
        $createdAt   = strtotime($payout->created_at);
        $releaseDate = strtotime("+{$coolingDays} days", $createdAt);

        if (time() < $releaseDate) {
            $remainingDays = ceil(($releaseDate - time()) / 86400);
            return ['success' => false, 'error' => "Cooling period not met. {$remainingDays} day(s) remaining."];
        }

        DB::table($this->payoutTable)->where('id', $payoutId)->update([
            'status'       => 'processing',
            'processed_by' => $processedBy,
            'processed_at' => now(),
            'updated_at'   => now(),
        ]);

        return ['success' => true, 'status' => 'processing'];
    }

    /**
     * Complete a payout (admin action).
     */
    public function completePayout(int $payoutId, ?string $reference = null): array
    {
        $payout = DB::table($this->payoutTable)->where('id', $payoutId)->first();
        if (!$payout) {
            return ['success' => false, 'error' => 'Payout not found'];
        }

        if ($payout->status !== 'processing') {
            return ['success' => false, 'error' => 'Payout must be in processing status to complete'];
        }

        $updateData = [
            'status'       => 'completed',
            'completed_at' => now(),
            'updated_at'   => now(),
        ];

        if ($reference) {
            $updateData['payment_reference'] = $reference;
        }

        DB::table($this->payoutTable)->where('id', $payoutId)->update($updateData);

        return ['success' => true];
    }

    /**
     * PSIS-named alias for processPayouts (Phase X.1.7).
     * Matches PSIS PayoutService::batchProcess signature exactly.
     *
     * @param int[] $payoutIds
     */
    public function batchProcessPayouts(array $payoutIds, int $processedBy): array
    {
        return $this->processPayouts($payoutIds, $processedBy);
    }

    /**
     * Batch process multiple payouts.
     */
    public function processPayouts(array $payoutIds = [], int $processedBy = 0): array
    {
        // If no IDs given, process all eligible pending payouts
        if (empty($payoutIds)) {
            $pending = DB::table($this->payoutTable . ' as p')
                ->join($this->sellerTable . ' as s', 'p.seller_id', '=', 's.id')
                ->select('p.*', 's.display_name as seller_name', 's.payout_method', 's.payout_details', 's.payout_currency')
                ->where('p.status', 'pending')
                ->orderBy('p.created_at', 'ASC')
                ->limit(100)
                ->get();

            $payoutIds = $pending->pluck('id')->all();
        }

        $results = [
            'processed' => 0,
            'skipped'   => 0,
            'errors'    => [],
        ];

        foreach ($payoutIds as $payoutId) {
            $result = $this->processPayout($payoutId, $processedBy);
            if ($result['success']) {
                $results['processed']++;
            } else {
                $results['skipped']++;
                $results['errors'][] = [
                    'payout_id' => $payoutId,
                    'error'     => $result['error'],
                ];
            }
        }

        return $results;
    }

    /**
     * Get payout statistics (platform-wide or per seller).
     */
    public function getPayoutStats(?int $sellerId = null): array
    {
        $query = DB::table($this->payoutTable);
        if ($sellerId) {
            $query->where('seller_id', $sellerId);
        }

        $items = $query->get();

        $stats = [
            'total_payouts'     => $items->count(),
            'total_amount'      => 0,
            'pending_count'     => 0,
            'pending_amount'    => 0,
            'processing_count'  => 0,
            'processing_amount' => 0,
            'completed_count'   => 0,
            'completed_amount'  => 0,
        ];

        foreach ($items as $payout) {
            $amount = (float) $payout->amount;
            $stats['total_amount'] += $amount;

            switch ($payout->status) {
                case 'pending':
                    $stats['pending_count']++;
                    $stats['pending_amount'] += $amount;
                    break;
                case 'processing':
                    $stats['processing_count']++;
                    $stats['processing_amount'] += $amount;
                    break;
                case 'completed':
                    $stats['completed_count']++;
                    $stats['completed_amount'] += $amount;
                    break;
            }
        }

        $stats['total_amount']      = round($stats['total_amount'], 2);
        $stats['pending_amount']    = round($stats['pending_amount'], 2);
        $stats['processing_amount'] = round($stats['processing_amount'], 2);
        $stats['completed_amount']  = round($stats['completed_amount'], 2);

        return $stats;
    }

    /**
     * Generate a unique payout number (PAY-YYYYMMDD-NNNN).
     */
    private function generatePayoutNumber(): string
    {
        $date = date('Ymd');
        $last = DB::table($this->payoutTable)
            ->where('payout_number', 'LIKE', 'PAY-' . $date . '-%')
            ->orderBy('id', 'DESC')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->payout_number);
            $seq   = (int) end($parts) + 1;
        }

        return sprintf('PAY-%s-%04d', $date, $seq);
    }

    /**
     * Get the pending payout amount for a seller (earned minus already paid out).
     */
    public function getSellerPendingPayoutAmount(int $sellerId): float
    {
        $paidOut = DB::table($this->payoutTable)
            ->where('seller_id', $sellerId)
            ->whereIn('status', ['pending', 'processing', 'completed'])
            ->sum('amount') ?? 0;

        $earned = DB::table($this->transactionTable)
            ->where('seller_id', $sellerId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->sum('seller_amount') ?? 0;

        return max(0, $earned - $paidOut);
    }

    public function getSellerPayouts(int $sellerId, int $limit = 50, int $offset = 0): array
    {
        // Matches PSIS TransactionRepository::getSellerPayouts signature.
        $query = DB::table($this->payoutTable)->where('seller_id', $sellerId);
        $total = (clone $query)->count();
        $items = $query->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->get();
        return ['items' => $items, 'total' => (int) $total];
    }
}
