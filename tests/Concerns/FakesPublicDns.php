<?php

namespace Tests\Concerns;

use AhgCore\Services\SsrfGuard;

/**
 * Audit H-16: outbound fetches go through SsrfGuard, which resolves the host
 * and refuses one that does not resolve. Tests that fake HTTP for made-up
 * hosts (*.example.test) use this to make every host resolve to a public
 * documentation address, so the guard lets the faked request through.
 */
trait FakesPublicDns
{
    protected function fakePublicDns(): void
    {
        $this->app->instance(SsrfGuard::class, new class extends SsrfGuard
        {
            protected function resolveIps(string $host): array
            {
                return filter_var($host, FILTER_VALIDATE_IP) ? [$host] : ['93.184.216.34'];
            }
        });
    }
}
