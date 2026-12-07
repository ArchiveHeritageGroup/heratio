<?php

/**
 * WebhookService - Service for Heratio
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

namespace AhgApi\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WebhookService
{
    protected array $validEvents = [
        'item.created', 'item.updated', 'item.deleted',
        'item.published', 'item.unpublished',
    ];

    protected array $validEntityTypes = [
        'informationobject', 'actor', 'repository', 'accession', 'term',
    ];

    /**
     * Trigger webhooks for an event.
     *
     * Audit H-28: nothing is recorded or sent while a record transaction is
     * open. The work runs after the outermost commit (at once when no
     * transaction is open), so a rollback sends nothing, and the HTTP call goes
     * through DeliverWebhookJob on the queue instead of holding locks.
     */
    public function trigger(string $event, string $entityType, int $entityId, array $data = []): void
    {
        DB::afterCommit(fn () => $this->record($event, $entityType, $entityId, $data));
    }

    /**
     * Write one delivery row per matching subscription and queue its send.
     */
    protected function record(string $event, string $entityType, int $entityId, array $data): void
    {
        $webhooks = DB::table('ahg_webhook')
            ->where('is_active', 1)
            ->where('failure_count', '<', 5)
            ->get()
            ->filter(function ($webhook) use ($event, $entityType) {
                $events = json_decode($webhook->events, true) ?: [];
                $types = json_decode($webhook->entity_types, true) ?: [];

                return in_array($event, $events) && in_array($entityType, $types);
            });

        foreach ($webhooks as $webhook) {
            // Audit H-09: no delivery row, and so no title or identifier, for
            // a subscriber who may not read the record.
            if (! $this->ownerMayReceive($webhook, $event, $entityType, $entityId)) {
                continue;
            }
            $deliveryId = DB::table('ahg_webhook_delivery')->insertGetId([
                'webhook_id' => $webhook->id,
                'event_type' => $event,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'payload' => json_encode([
                    'event' => $event,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'timestamp' => now()->toIso8601String(),
                    'data' => $data,
                ]),
                'status' => 'pending',
                'attempt_count' => 0,
                'created_at' => now(),
            ]);

            DB::table('ahg_webhook')
                ->where('id', $webhook->id)
                ->update(['last_triggered_at' => now()]);

            \AhgApi\Jobs\DeliverWebhookJob::dispatch((int) $deliveryId);
        }
    }

    /**
     * Deliver a single webhook payload.
     */
    public function deliver(int $deliveryId): bool
    {
        $delivery = DB::table('ahg_webhook_delivery')->where('id', $deliveryId)->first();
        if (! $delivery) {
            return false;
        }

        $webhook = DB::table('ahg_webhook')->where('id', $delivery->webhook_id)->first();
        if (! $webhook) {
            return false;
        }

        // Audit H-09: re-checked at every attempt (retries included), since the
        // subscriber's rights or the record may have changed since it was queued.
        if (! $this->ownerMayReceive($webhook, (string) $delivery->event_type, (string) $delivery->entity_type, (int) $delivery->entity_id)) {
            DB::table('ahg_webhook_delivery')->where('id', $deliveryId)->update([
                'status' => 'withheld',
                'response_body' => 'Withheld: the subscriber may not read this record.',
                'next_retry_at' => null,
            ]);

            return false;
        }

        $payload = $delivery->payload;
        $signature = hash_hmac('sha256', $payload, $webhook->secret);

        DB::table('ahg_webhook_delivery')->where('id', $deliveryId)->update([
            'attempt_count' => DB::raw('attempt_count + 1'),
            'status' => 'pending',
        ]);

        try {
            // #1395(C) - SSRF guard on the delivery target (redirects already off);
            // a throw here is handled by the catch below (marks the delivery failed).
            app(\AhgCore\Services\SsrfGuard::class)->assertSafeUrl($webhook->url);

            $response = Http::timeout(30)
                ->connectTimeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Webhook-Signature' => "sha256={$signature}",
                    'X-Webhook-Delivery' => (string) $deliveryId,
                    'User-Agent' => 'Heratio-Webhook/1.0',
                ])
                ->withOptions(app(\AhgCore\Services\SsrfGuard::class)->safeHttpOptions($webhook->url))
                ->post($webhook->url, json_decode($payload, true));

            $statusCode = $response->status();
            $success = $statusCode >= 200 && $statusCode < 300;

            DB::table('ahg_webhook_delivery')->where('id', $deliveryId)->update([
                'response_code' => $statusCode,
                'response_body' => substr($response->body(), 0, 65535),
                'status' => $success ? 'success' : 'failed',
                'delivered_at' => $success ? now() : null,
                'next_retry_at' => $success ? null : $this->nextRetryTime($delivery->attempt_count + 1),
            ]);

            if ($success) {
                DB::table('ahg_webhook')->where('id', $webhook->id)->update(['failure_count' => 0]);
            } else {
                $this->handleFailure($webhook, $delivery);
            }

            return $success;
        } catch (\Throwable $e) {
            DB::table('ahg_webhook_delivery')->where('id', $deliveryId)->update([
                'response_body' => substr($e->getMessage(), 0, 65535),
                'status' => 'failed',
                'next_retry_at' => $this->nextRetryTime($delivery->attempt_count + 1),
            ]);
            $this->handleFailure($webhook, $delivery);

            return false;
        }
    }

    /**
     * Audit H-09: may this subscription's owner be told about this entity
     * now? The owner must be active; a description must be inside the owner's
     * tenant and readable by their ACL, and for non-staff also published and
     * unrestricted (DisclosureGate). A deleted description, and other entity
     * types, go to unscoped staff only, since there is no record left to test.
     */
    public function ownerMayReceive(object $webhook, string $event, string $entityType, int $entityId): bool
    {
        try {
            $ownerId = (int) ($webhook->user_id ?? 0);
            if ($ownerId <= 0 || ! (int) DB::table('user')->where('id', $ownerId)->value('active')) {
                return false;
            }
            $owner = (object) ['id' => $ownerId];
            $staff = \AhgCore\Services\AclService::canAdmin($ownerId);
            $repoId = \AhgCore\Support\TenantScope::repoIdForUser($ownerId);

            if ($entityType !== 'informationobject' || $event === 'item.deleted') {
                return $staff && $repoId === null;
            }
            if (! DB::table('information_object')->where('id', $entityId)->exists()
                || ! \AhgCore\Support\TenantScope::inRepo($entityId, $repoId)
                || ! \AhgCore\Services\AclService::check((object) ['id' => $entityId], 'read', $owner)) {
                return false;
            }

            // A fresh gate: a queue worker must not reuse another job's memo.
            return $staff || (new \AhgCore\Services\DisclosureGate)->allows($entityId);
        } catch (\Throwable $e) {
            report($e);

            return false; // fail closed
        }
    }

    protected function handleFailure(object $webhook, object $delivery): void
    {
        $attempts = ($delivery->attempt_count ?? 0) + 1;
        if ($attempts >= 5) {
            DB::table('ahg_webhook')->where('id', $webhook->id)
                ->update(['failure_count' => DB::raw('failure_count + 1')]);
        }
    }

    protected function nextRetryTime(int $attempt): ?string
    {
        if ($attempt >= 5) {
            return null;
        }
        $delays = [60, 120, 240, 480, 960];
        $seconds = $delays[$attempt - 1] ?? 960;

        return now()->addSeconds($seconds)->toDateTimeString();
    }

    /**
     * Process pending retries.
     *
     * The limit and attempt cap are parameters so `ahg:webhook-retry` can pass
     * its own options through instead of keeping a second, divergent copy of
     * this query - that duplicate had been selecting a column (`attempts`) that
     * does not exist since v1.82.1 and failed on every scheduled run.
     */
    public function processRetries(int $limit = 50, int $maxAttempts = 5): int
    {
        $pending = DB::table('ahg_webhook_delivery')
            ->where(function ($q) use ($maxAttempts) {
                $q->where(function ($f) use ($maxAttempts) {
                    $f->where('status', 'failed')
                        ->where('attempt_count', '<', $maxAttempts)
                        ->whereNotNull('next_retry_at')
                        ->where('next_retry_at', '<=', now());
                })
                    // H-28: a delivery queued but never picked up (no queue
                    // worker on this install) is sent here instead of waiting
                    // forever. deliver() raises attempt_count on the first try.
                    ->orWhere(function ($p) {
                        $p->where('status', 'pending')
                            ->where('attempt_count', 0)
                            ->where('created_at', '<=', now()->subMinutes(10));
                    });
            })
            // Do not keep hammering an endpoint the operator has switched off.
            // The command this replaces filtered on it; deliver() does not, so
            // the guard belongs here or it is lost.
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('ahg_webhook as w')
                    ->whereColumn('w.id', 'ahg_webhook_delivery.webhook_id')
                    ->where('w.is_active', 1);
            })
            ->limit(max(1, $limit))
            ->get();

        $processed = 0;
        foreach ($pending as $delivery) {
            $this->deliver($delivery->id);
            $processed++;
        }

        return $processed;
    }

    /**
     * Regenerate a webhook's secret.
     */
    public function regenerateSecret(int $webhookId): string
    {
        $secret = Str::random(64);
        DB::table('ahg_webhook')->where('id', $webhookId)->update([
            'secret' => $secret,
            'updated_at' => now(),
        ]);

        return $secret;
    }

    public function getValidEvents(): array
    {
        return $this->validEvents;
    }

    public function getValidEntityTypes(): array
    {
        return $this->validEntityTypes;
    }
}
