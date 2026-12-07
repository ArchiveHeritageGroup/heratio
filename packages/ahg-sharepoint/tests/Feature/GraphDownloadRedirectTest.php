<?php

/**
 * GraphDownloadRedirectTest - audit H-16: a Graph download follows a
 * redirect only to a Microsoft download host, each hop through SsrfGuard,
 * and the Graph token goes to the first hop only.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Services\SsrfGuard;
use AhgSharePoint\Services\GraphClientService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GraphDownloadRedirectTest extends TestCase
{
    private const GRAPH = 'https://graph.microsoft.com/v1.0/drives/d1/items/i1/content';

    private string $dest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dest = sys_get_temp_dir().'/h16-'.bin2hex(random_bytes(4)).'.bin';

        // Resolver: anything on "internal" answers a private address.
        $this->app->instance(SsrfGuard::class, new class extends SsrfGuard
        {
            protected function resolveIps(string $host): array
            {
                return [str_contains($host, 'internal') ? '10.0.0.5' : '52.96.0.10'];
            }
        });
    }

    protected function tearDown(): void
    {
        @unlink($this->dest);
        parent::tearDown();
    }

    private function download(): \Illuminate\Http\Client\Response
    {
        $svc = (new \ReflectionClass(GraphClientService::class))->newInstanceWithoutConstructor();
        $m = new \ReflectionMethod($svc, 'guardedDownload');

        return $m->invoke($svc, self::GRAPH, 'graph-token', $this->dest);
    }

    private function redirectTo(string $location): void
    {
        Http::fake([
            'graph.microsoft.com/*' => Http::response('', 302, ['Location' => $location]),
            '*' => Http::response('file-bytes', 200),
        ]);
    }

    public function test_a_redirect_to_a_private_address_is_refused(): void
    {
        // A Microsoft-looking name that resolves inside the network.
        $this->redirectTo('https://tenant.internal.sharepoint.com/download.aspx');
        try {
            $this->download();
            $this->fail('redirect to a private address was followed');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('private', $e->getMessage());
        }
        Http::assertSentCount(1);
    }

    public static function offMicrosoftLocations(): array
    {
        return [
            'other host' => ['https://evil.example/x'],
            'plain http' => ['http://tenant.sharepoint.com/x'],
            'lookalike suffix' => ['https://sharepoint.com.evil.example/x'],
            'ip literal' => ['https://10.0.0.5/x'],
            'relative' => ['/x'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('offMicrosoftLocations')]
    public function test_a_redirect_off_microsoft_hosts_is_refused(string $location): void
    {
        $this->redirectTo($location);
        try {
            $this->download();
            $this->fail("redirect to {$location} was followed");
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('not a Microsoft download host', $e->getMessage());
        }
        Http::assertSentCount(1);
    }

    public function test_a_redirect_to_sharepoint_downloads_without_the_graph_token(): void
    {
        $this->redirectTo('https://tenant.sharepoint.com/_layouts/15/download.aspx?tempauth=x');
        $resp = $this->download();

        $this->assertTrue($resp->successful());
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://graph.microsoft.com/') && $r->hasHeader('Authorization', 'Bearer graph-token'));
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://tenant.sharepoint.com/') && ! $r->hasHeader('Authorization'));
    }

    public function test_the_host_allow_list(): void
    {
        $this->assertTrue(GraphClientService::isMicrosoftDownloadHost('https://contoso.sharepoint.com/a'));
        $this->assertTrue(GraphClientService::isMicrosoftDownloadHost('https://public.dm.files.1drv.svc.ms/a'));
        $this->assertTrue(GraphClientService::isMicrosoftDownloadHost('https://graph.microsoft.com/a'));
        $this->assertFalse(GraphClientService::isMicrosoftDownloadHost('https://notsharepoint.com/a'));
        $this->assertFalse(GraphClientService::isMicrosoftDownloadHost('https://user@contoso.sharepoint.com/a'));
        $this->assertFalse(GraphClientService::isMicrosoftDownloadHost('/relative/path'));
    }
}
