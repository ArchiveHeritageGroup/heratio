<?php

/**
 * SsrfCallersTest - audit H-16: every outbound fetch whose URL a user, an
 * admin setting, an imported record or a remote document can influence goes
 * through AhgCore\Services\SsrfGuard. A fake resolver points every host at a
 * private / loopback / metadata address; each caller must ask the guard about
 * the host and send nothing.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Services\SsrfGuard;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsrfCallersTest extends TestCase
{
    /** Hosts the fake guard was asked to resolve. */
    private array $checked = [];

    /**
     * Bind a guard whose resolver answers $ip for every host (or per host via
     * $map) and records each lookup.
     */
    private function bindGuard(string $ip, array $map = [], $fake = null): void
    {
        $checked = &$this->checked;
        $guard = new class($ip, $map, $checked) extends SsrfGuard
        {
            public function __construct(private string $ip, private array $map, private array &$seen) {}

            protected function resolveIps(string $host): array
            {
                $this->seen[] = $host;

                return [$this->map[$host] ?? $this->ip];
            }
        };
        $this->app->instance(SsrfGuard::class, $guard);
        Http::fake($fake);
    }

    private function invokeHidden(object $obj, string $method, ...$args)
    {
        $m = new \ReflectionMethod($obj, $method);
        $m->setAccessible(true);

        return $m->invoke($obj, ...$args);
    }

    private function assertRefused(string $host): void
    {
        $this->assertContains($host, $this->checked, "the guard was not asked about {$host}");
        Http::assertNothingSent();
    }

    /** Run $fn and swallow the refusal some callers let propagate. */
    private function quietly(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return $e;
        }
    }

    // ---- the guard itself ---------------------------------------------------

    public function test_get_rechecks_every_redirect_hop(): void
    {
        $this->bindGuard('10.0.0.5', ['public.example' => '93.184.216.34'], [
            'public.example/*' => Http::response('', 302, ['Location' => 'http://internal.example/secret']),
            '*' => Http::response('leaked', 200),
        ]);

        $e = $this->quietly(fn () => app(SsrfGuard::class)->get('http://public.example/start'));

        $this->assertInstanceOf(\RuntimeException::class, $e);
        $this->assertContains('internal.example', $this->checked);
        Http::assertSentCount(1);
    }

    public function test_get_follows_a_redirect_between_public_hosts(): void
    {
        $this->bindGuard('93.184.216.34', [], fn ($req) => str_ends_with($req->url(), '/moved')
            ? Http::response('ok', 200)
            : Http::response('', 301, ['Location' => '/moved']));

        $resp = app(SsrfGuard::class)->get('https://a.example/start');

        $this->assertSame('ok', $resp->body());
    }

    // ---- user / record / remote-document URLs -------------------------------

    public function test_story_source_url_is_refused(): void
    {
        $this->bindGuard('127.0.0.1');
        $out = app(\AhgCore\Services\StorySourceService::class)->fetchUrlText('http://story.example/page');
        $this->assertSame('That address is not allowed.', $out['error']);
        $this->assertRefused('story.example');
    }

    public function test_oai_harvest_command_refuses_a_private_endpoint(): void
    {
        $this->bindGuard('10.0.0.5');
        $this->app['db']->beginTransaction();
        try {
            $this->artisan('ahg:oai-harvest', ['--url' => 'http://oai.example/oai']);
        } catch (\Throwable $e) {
            // the command's own reporting is not under test
        } finally {
            $this->app['db']->rollBack();
        }
        $this->assertRefused('oai.example');
    }

    public function test_linked_data_sync_wikidata_is_pinned(): void
    {
        $this->bindGuard('169.254.169.254');
        $cmd = app(\AhgCore\Commands\LinkedDataSyncCommand::class);
        $stats = ['errors' => 0];
        $this->app['db']->beginTransaction();
        try {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('actor', 'wikidata_id')) {
                $this->markTestSkipped('actor.wikidata_id not in this schema');
            }
            $id = (int) \Illuminate\Support\Facades\DB::table('actor')->value('id');
            if ($id === 0) {
                $this->markTestSkipped('no actor row to attach an id to');
            }
            \Illuminate\Support\Facades\DB::table('actor')->update(['wikidata_id' => null]);
            \Illuminate\Support\Facades\DB::table('actor')->where('id', $id)->update(['wikidata_id' => 'Q42']);
            $this->invokeHidden($cmd, 'syncWikidata', 1, true, $stats);
        } finally {
            $this->app['db']->rollBack();
        }
        $this->assertSame(1, $stats['errors']);
        $this->assertRefused('www.wikidata.org');
    }

    // ---- federation peers (operator-supplied) -------------------------------

    public function test_harvest_client_refuses_a_private_endpoint(): void
    {
        $this->bindGuard('10.0.0.5');
        $e = $this->quietly(fn () => (new \AhgFederation\Services\HarvestClient())->identify('https://oai-peer.example/oai'));
        $this->assertInstanceOf(\AhgFederation\Services\HarvestException::class, $e);
        $this->assertContains('oai-peer.example', $this->checked);
    }

    public function test_federation_connectors_refuse_private_peers(): void
    {
        $this->bindGuard('127.0.0.1');
        $peer = (object) ['base_url' => 'https://peer.example', 'search_url' => 'https://peer.example/api/search', 'timeout_ms' => 1000, 'config' => null];

        foreach ([\AhgFederation\Connectors\OaiPmhConnector::class, \AhgFederation\Connectors\AlmaConnector::class, \AhgFederation\Connectors\DSpaceConnector::class] as $cls) {
            $c = new $cls();
            $c->bind($peer);
            $this->assertSame([], $c->search('test'), $cls);
        }
        $this->assertRefused('peer.example');
    }

    public function test_federated_search_refused_peer_gets_a_dead_handle(): void
    {
        $this->bindGuard('169.254.169.254');
        $svc = app(\AhgFederation\Services\FederatedSearchService::class);
        $peer = (object) ['peer_id' => 1, 'base_url' => 'https://fed.example', 'search_url' => 'https://fed.example/api/search', 'timeout_ms' => 1000, 'max_results' => 10, 'search_api_key' => null];

        $handle = $this->invokeHidden($svc, 'createSearchRequest', $peer, 'q', []);

        curl_exec($handle); // the dead handle fails at once; only then is the effective URL set
        $this->assertSame('http://0.0.0.0:1/', curl_getinfo($handle, CURLINFO_EFFECTIVE_URL));
        $this->assertContains('fed.example', $this->checked);
    }

    // ---- admin-entered endpoints ------------------------------------------------

    public function test_integrity_webhook_is_refused(): void
    {
        $this->bindGuard('10.0.0.5');
        $this->invokeHidden(app(\AhgIntegrity\Services\IntegrityNotifier::class), 'sendWebhook', 'https://hook.example/x', 'test', [], 'summary');
        $this->assertContains('hook.example', $this->checked);
    }

    public function test_sms_gateway_endpoint_is_refused(): void
    {
        $this->bindGuard('127.0.0.1');
        $this->app['db']->beginTransaction();
        try {
            \AhgCore\Services\AhgSettingsService::set('sms_http_endpoint', 'https://sms.example/send');
            $ok = $this->quietly(fn () => (new \AhgSecurityClearance\Services\HttpSmsGateway())->send('+10000000000', 'hi'));
        } catch (\Throwable $e) {
            $this->markTestSkipped('settings store not writable here: '.$e->getMessage());
        } finally {
            $this->app['db']->rollBack();
        }
        $this->assertNotTrue($ok);
        $this->assertRefused('sms.example');
    }

    public function test_kbart_feed_is_refused(): void
    {
        $this->bindGuard('10.0.0.5');
        $this->assertNull($this->invokeHidden(app(\AhgLibrary\Services\KbartRemoteService::class), 'downloadFeed', 'https://kbart.example/feed.tsv'));
        $this->assertRefused('kbart.example');
    }

    public function test_sushi_partner_url_is_refused(): void
    {
        $this->bindGuard('169.254.169.254');
        $svc = new class extends \AhgLibrary\Services\SushiService
        {
            public function getPartnerCredentials(string $partnerCode): array
            {
                return ['partner_label' => 'Test', 'base_url' => 'https://sushi.example', 'api_key' => '', 'customer_id' => 'c', 'requestor_id' => 'r'];
            }
        };
        $out = $svc->testConnection('X');
        $this->assertFalse($out['ok']);
        $this->assertRefused('sushi.example');
    }

    public function test_edi_partner_url_is_refused(): void
    {
        $this->bindGuard('10.0.0.5');
        $tp = new \AhgLibrary\Models\TradingPartner();
        $tp->endpoint_config = ['url' => 'https://edi.example/in'];
        $out = $this->invokeHidden(new \AhgLibrary\Services\EdiAdapter($tp), 'testHttp', $tp);
        $this->assertFalse($out['ok']);
        $this->assertRefused('edi.example');
    }

    public function test_local_contexts_hub_url_is_refused(): void
    {
        $this->bindGuard('127.0.0.1');
        $svc = new class extends \AhgIcip\Services\LocalContextsHubService
        {
            public function hubBaseUrl(): string
            {
                return 'https://hub.example';
            }

            public function isEnabled(): bool
            {
                return true;
            }
        };
        $this->assertNull($svc->fetchProject('p1', true));
        $this->assertRefused('hub.example');
    }

    public function test_datacite_url_is_refused(): void
    {
        $this->bindGuard('10.0.0.5');
        $config = (object) ['datacite_url' => 'https://datacite.example', 'datacite_repo_id' => 'r', 'datacite_password' => 'p'];
        $out = $this->invokeHidden(app(\AhgDoiManage\Services\DoiService::class), 'dataciteRequest', $config, 'GET', '/dois/x');
        $this->assertFalse($out['success'] ?? false);
        $this->assertRefused('datacite.example');
    }

    // ---- fixed public hosts: still checked and pinned -----------------------

    public function test_authority_lookups_are_pinned(): void
    {
        $this->bindGuard('10.0.0.5');

        $this->assertNull($this->invokeHidden(app(\AhgActorManage\Services\AuthorityLookupService::class), 'httpGet', 'https://www.wikidata.org/w/api.php?x=1'));
        $this->quietly(fn () => app(\AhgActorManage\Services\AuthorityReconciliationService::class)->searchSource('viaf', 'Smith'));
        $this->assertSame([], (new \AhgAuthorityResolution\Services\Lookup\Adapters\WikidataAdapter())->search('Smith', 'person'));
        $this->assertNull((new \AhgApi\Services\IsbnLookupService())->lookupByIsbn('9780306406157'));
        $this->assertInstanceOf(\RuntimeException::class, $this->quietly(fn () => app(\AhgLibrary\Services\LcshVocabularyClient::class)->fetch('sh85000000')));
        $this->assertSame([], app(\AhgMuseum\Services\VocabularyService::class)->searchGettyAat('ceramics-'.uniqid()));
        $this->assertSame([], $this->invokeHidden(app(\AhgResearch\Services\FieldAlertService::class), 'fetchCrossref', '10.1000/x'));
        $this->assertSame([], $this->invokeHidden(app(\AhgResearch\Services\ImpactTrackingService::class), 'fetchOpenAlex', '10.1000/x'));
        $this->quietly(fn () => app(\AhgResearch\Services\OrcidService::class)->fetchPublicRecord('0000-0002-1825-0097'));

        foreach (['www.wikidata.org', 'viaf.org', 'openlibrary.org', 'id.loc.gov', 'services.getty.edu', 'api.crossref.org', 'api.openalex.org'] as $host) {
            $this->assertContains($host, $this->checked);
        }
        Http::assertNothingSent();
    }
}
