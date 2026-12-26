<?php

/**
 * heratio#1855 - transfer of the selected items only, and receipt checked
 * against the selection.
 *
 * The package is built by the destination's packager from the lines taken on,
 * with a checksum per item. On arrival the archive compares what came with
 * what was selected: missing items, unexpected items and failed checksums are
 * listed, and the receipt cannot be closed while any of them has no recorded
 * resolution.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferReceiptService
{
    public function __construct(private PackagerRegistry $packagers, private TransferOfferService $offers) {}

    public function workDir(): string
    {
        $base = config('heratio.transfer_path') ?: rtrim((string) config('heratio.uploads_path', base_path('uploads')), '/').'/transfer';
        if (! is_dir($base)) {
            @mkdir($base, 0775, true);
        }

        return $base;
    }

    /** Package the lines taken on. Lines under query wait for a later transfer. */
    public function package(int $offerId, ?int $userId): object
    {
        $offer = $this->offers->find($offerId);
        if (! $offer || $offer->status !== 'decided') {
            throw ValidationException::withMessages(['offer' => __('Only an offer whose selection has been sent can be packaged.')]);
        }
        $lines = $this->offers->lines($offerId, 'take');
        if (! $lines) {
            throw ValidationException::withMessages(['offer' => __('No line was taken on, so there is nothing to transfer.')]);
        }
        $built = $this->packagers->get($offer->packager)->package($offer, $lines, $this->workDir());

        DB::transaction(function () use ($offerId, $built) {
            foreach ($built['items'] as $lineId => $item) {
                DB::table('transfer_offer_line')->where('id', $lineId)->update(['package_key' => $item['key'], 'package_sha256' => $item['sha256'], 'updated_at' => now()]);
            }
            DB::table('transfer_offer')->where('id', $offerId)->update([
                'status' => 'packaged', 'package_path' => $built['path'], 'package_sha256' => $built['sha256'],
                'packaged_at' => now(), 'updated_at' => now(),
            ]);
        });
        $this->audit('transfer_packaged', $offerId, $userId, ['items' => count($built['items']), 'sha256' => $built['sha256']]);

        return $this->offers->find($offerId);
    }

    public function markTransmitted(int $offerId, ?int $userId): void
    {
        $n = DB::table('transfer_offer')->where('id', $offerId)->where('status', 'packaged')
            ->update(['status' => 'transmitted', 'transmitted_at' => now(), 'updated_at' => now()]);
        if (! $n) {
            throw ValidationException::withMessages(['offer' => __('Only a packaged transfer can be marked as sent.')]);
        }
        $this->audit('transfer_transmitted', $offerId, $userId, []);
    }

    /** Check the package where it lies (or at $path) and record the receipt. */
    public function receiveFromPackage(int $offerId, ?string $path, ?int $userId): array
    {
        $offer = $this->offers->find($offerId);
        $path = $path ?: (string) $offer?->package_path;

        return $this->receive($offerId, $this->packagers->get($offer?->packager)->verify($path), $userId);
    }

    /**
     * Compare what arrived (item key => sha256) with the selection.
     *
     * @return array<int,object> the issues found
     */
    public function receive(int $offerId, array $received, ?int $userId): array
    {
        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        if (! $offer || ! in_array($offer->status, ['packaged', 'transmitted', 'received'], true)) {
            throw ValidationException::withMessages(['offer' => __('This transfer is not waiting to be received.')]);
        }
        $expected = [];
        foreach ($this->offers->lines($offerId, 'take') as $l) {
            $expected[(string) ($l->package_key ?: $l->reference)] = $l;
        }

        DB::transaction(function () use ($offerId, $received, $expected, $userId) {
            DB::table('transfer_receipt_issue')->where('offer_id', $offerId)->whereNull('resolved_at')->delete();
            $issue = fn (array $r) => DB::table('transfer_receipt_issue')->insert($r + ['offer_id' => $offerId, 'created_at' => now()]);
            foreach ($expected as $key => $l) {
                if (! array_key_exists($key, $received)) {
                    $issue(['line_id' => $l->id, 'reference' => $l->reference, 'kind' => 'missing', 'expected_sha256' => $l->package_sha256]);
                } elseif ($l->package_sha256 && ! hash_equals((string) $l->package_sha256, (string) $received[$key])) {
                    $issue(['line_id' => $l->id, 'reference' => $l->reference, 'kind' => 'checksum', 'expected_sha256' => $l->package_sha256, 'received_sha256' => $received[$key]]);
                }
            }
            foreach (array_diff_key($received, $expected) as $key => $sha) {
                $issue(['line_id' => null, 'reference' => (string) $key, 'kind' => 'unexpected', 'received_sha256' => $sha]);
            }
            DB::table('transfer_offer')->where('id', $offerId)->update(['status' => 'received', 'received_by' => $userId, 'received_at' => now(), 'updated_at' => now()]);
        });

        return $this->issues($offerId);
    }

    /** @return array<int,object> */
    public function issues(int $offerId): array
    {
        return DB::table('transfer_receipt_issue as i')->leftJoin('user as u', 'u.id', '=', 'i.resolved_by')
            ->where('i.offer_id', $offerId)->orderBy('i.id')->select('i.*', 'u.username as resolved_by_name')->get()->all();
    }

    public function resolveIssue(int $issueId, string $resolution, ?int $userId): void
    {
        if (trim($resolution) === '') {
            throw ValidationException::withMessages(['resolution' => __('Record how the discrepancy was resolved.')]);
        }
        DB::table('transfer_receipt_issue')->where('id', $issueId)->update(['resolution' => $resolution, 'resolved_by' => $userId, 'resolved_at' => now()]);
    }

    /** Close the receipt. Refused while any discrepancy has no recorded resolution. */
    public function closeReceipt(int $offerId, ?int $userId): void
    {
        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        if (! $offer || $offer->status !== 'received') {
            throw ValidationException::withMessages(['offer' => __('Record the receipt before closing it.')]);
        }
        $open = DB::table('transfer_receipt_issue')->where('offer_id', $offerId)->whereNull('resolved_at')->pluck('reference')->all();
        if ($open) {
            throw ValidationException::withMessages(['receipt' => __('The receipt cannot be closed while discrepancies are unresolved: :refs. Record a resolution for each.', ['refs' => implode(', ', $open)])]);
        }
        DB::table('transfer_offer')->where('id', $offerId)->update(['status' => 'receipt_closed', 'receipt_closed_by' => $userId, 'receipt_closed_at' => now(), 'updated_at' => now()]);
        $this->audit('transfer_receipt_closed', $offerId, $userId, []);
    }

    private function audit(string $action, int $offerId, ?int $userId, array $values): void
    {
        try {
            DB::table('ahg_audit_log')->insert([
                'uuid' => (string) \Illuminate\Support\Str::uuid(), 'action' => $action, 'entity_type' => 'transfer_offer',
                'entity_id' => $offerId, 'user_id' => $userId, 'new_values' => json_encode($values), 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // non-fatal: the audit table may be absent in trimmed installs
        }
    }
}
