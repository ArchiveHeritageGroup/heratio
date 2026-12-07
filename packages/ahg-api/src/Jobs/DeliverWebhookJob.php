<?php

/**
 * DeliverWebhookJob - sends one recorded webhook delivery off the request.
 *
 * WebhookService::trigger() only queues this after the record transaction has
 * committed, so a rolled-back write never notifies anyone, and the outbound
 * call (30 s timeout) never holds hierarchy locks. Retries stay with
 * ahg:webhook-retry, so the job itself runs once.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgApi\Jobs;

use AhgApi\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** Above the 30 s HTTP timeout plus the 10 s connect timeout. */
    public int $timeout = 50;

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(WebhookService $webhooks): void
    {
        $webhooks->deliver($this->deliveryId);
    }
}
