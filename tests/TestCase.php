<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** The memory limit the run started with (see tearDown). */
    private static ?string $memoryLimit = null;

    /**
     * Start every test with no cached identity (heratio#1515).
     *
     * AclService keeps the signed-in user and their ACL groups in statics,
     * which outlive a test: one case's actingAs() admin was still the answer
     * for every later case in the same process, so tests asserting what a
     * GUEST may see were quietly run as an administrator.
     * ActorVisibilityTest caught it - a guest seeing draft and embargoed
     * authority records - but only when something signed an admin in first,
     * which is why it passed alone and failed in the full suite.
     *
     * forgetUser() was written for exactly this and had no callers.
     */
    protected function setUp(): void
    {
        self::$memoryLimit ??= ini_get('memory_limit');
        parent::setUp();

        \AhgCore\Services\AclService::forgetUser();
    }

    protected function tearDown(): void
    {
        \AhgCore\Services\AclService::forgetUser();
        // Settings and tenant lookups also live in statics. A test that turns
        // tenant mode on rolls its rows back, but the cached "on" stayed for
        // every later test in the process (403/404 far away from the cause).
        \AhgCore\Services\AhgSettingsService::clearCache();
        \AhgCore\Support\TenantScope::flush();
        // A controller's set_time_limit(300) (storage locations) is right for a web
        // request but stays on the test process: five minutes later the run died in
        // an unrelated test. Clear it after every test.
        set_time_limit(0);

        parent::tearDown();

        // The integrity and fixity commands cap memory for their own process.
        // Run inside a test, that cap stayed on for the rest of the run, and
        // the coverage report then died at 512 MB.
        ini_set('memory_limit', self::$memoryLimit);
    }

    /**
     * Assert an anonymous request was stopped by the admin gate before it
     * reached the controller.
     *
     * Assert the property these tests actually care about - the gate ran -
     * rather than the particular status code it uses today. RequireAdmin sent
     * a logged-out visitor a bare 403 until v1.154.451, which changed it to a
     * redirect to login so every admin page behaves like the 'auth' middleware
     * (JSON callers still get 401, and an authenticated non-admin still gets
     * 403). Twenty-four smoke tests across eight classes asserted the old 403
     * literally, so the Package CI job went red on 2026-07-31 and stayed red.
     *
     * A 302 is only accepted when it points at login. Accepting any redirect
     * would let a route that quietly stopped being admin-gated pass, which is
     * the one thing these tests exist to catch.
     */
    protected function assertAdminGated(TestResponse $response): void
    {
        $status = $response->getStatusCode();

        if ($status === 302) {
            $this->assertStringContainsString(
                '/login',
                (string) $response->headers->get('Location'),
                'Admin gate redirected an anonymous visitor somewhere other than login.'
            );

            return;
        }

        // 419 is CSRF rejecting a POST before the gate is reached, which is
        // still proof the request never touched the controller.
        $this->assertContains(
            $status,
            [401, 403, 419],
            "Anonymous request was not stopped by the admin gate (got {$status})."
        );
    }
}
