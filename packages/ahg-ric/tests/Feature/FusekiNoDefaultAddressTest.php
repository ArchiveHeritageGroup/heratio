<?php

/**
 * FusekiNoDefaultAddressTest - a site with no triple store address set never
 * writes to one. The old fallback, localhost:3030, is another site's store on
 * a shared server; that site turned sync on by itself and sent it every write.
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

use AhgRic\Services\FusekiSyncService;
use AhgRic\Services\SparqlUpdateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FusekiNoDefaultAddressTest extends TestCase
{
    use DatabaseTransactions;

    /** Nothing listens on port 1, so a real attempt fails at once. */
    private const DEAD = 'http://127.0.0.1:1/ric';

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('ahg_settings')->whereIn('setting_key', ['fuseki_endpoint', 'fuseki_update_endpoint', 'fuseki_sync_enabled'])->delete();
        config(['ahg-ric.fuseki_endpoint_env' => null, 'ahg-ric.fuseki.url' => null, 'ahg-ric.fuseki_writes_in_tests' => true]);
    }

    private function fresh(): SparqlUpdateService
    {
        app()->forgetInstance(SparqlUpdateService::class);

        return new SparqlUpdateService();
    }

    public function test_no_address_means_no_writes_and_no_sync(): void
    {
        $upd = $this->fresh();

        $this->assertFalse($upd->configured());
        $this->assertSame('', $upd->updateEndpoint(), 'no guessed localhost address');
        $result = $upd->executeUpdate('INSERT DATA { GRAPH <urn:test> { <urn:s> <urn:p> <urn:o> } }');
        $this->assertTrue($result['ok']);
        $this->assertSame('no triple store is configured for this site', $result['skipped'] ?? null);
        $this->assertFalse((new FusekiSyncService())->enabled(), 'a missing sync setting no longer means on without an address');
    }

    public function test_an_address_in_the_settings_is_used(): void
    {
        DB::table('ahg_settings')->insert(['setting_key' => 'fuseki_endpoint', 'setting_value' => self::DEAD, 'setting_group' => 'fuseki']);
        $upd = $this->fresh();

        $this->assertTrue($upd->configured());
        $this->assertSame(self::DEAD.'/update', $upd->updateEndpoint());
        $this->assertFalse($upd->executeUpdate('INSERT DATA { GRAPH <urn:test> { <urn:s> <urn:p> <urn:o> } }')['ok'], 'the write is really attempted');
    }

    public function test_an_address_in_env_is_used(): void
    {
        config(['ahg-ric.fuseki_endpoint_env' => self::DEAD]);

        $this->assertSame(self::DEAD.'/update', $this->fresh()->updateEndpoint());
    }

    public function test_the_split_env_address_is_used(): void
    {
        config(['ahg-ric.fuseki.url' => 'http://127.0.0.1:1', 'ahg-ric.fuseki.dataset' => 'ric']);

        $this->assertSame(self::DEAD.'/update', $this->fresh()->updateEndpoint());
    }

    public function test_the_report_shows_where_writes_go(): void
    {
        $this->artisan('ahg:ric:fuseki-sync-default', ['--report' => true])
            ->expectsOutputToContain('nowhere (no triple store address is set)')
            ->expectsOutputToContain('sync is OFF')
            ->assertSuccessful();
        $this->assertFalse(DB::table('ahg_settings')->where('setting_key', 'fuseki_sync_enabled')->exists(), 'the report changes nothing');
    }

    public function test_reads_use_the_same_single_address_and_have_no_default(): void
    {
        config(['ric.fuseki.url' => 'http://localhost:3030/ric', 'heratio.fuseki_endpoint' => 'http://localhost:3030/openric-model']);
        $this->assertSame('', \AhgRic\Support\FusekiEndpoint::storeBase(), 'the old per-feature keys are no longer read');
        $this->assertSame('', \AhgRic\Support\TripleStore::queryUrl(''), 'no address gives no URL to call');
        $this->assertSame('', \AhgRic\Support\TripleStore::updateUrl(''));

        DB::table('ahg_settings')->insert(['setting_key' => 'fuseki_endpoint', 'setting_value' => self::DEAD.'/', 'setting_group' => 'fuseki']);
        $this->assertSame(self::DEAD, \AhgRic\Support\FusekiEndpoint::storeBase());
        $this->assertSame(self::DEAD.'/update', $this->fresh()->updateEndpoint(), 'reads and writes share the dataset');
    }

    public function test_no_address_sends_no_vocabulary_or_openric_requests(): void
    {
        config(['services.openric.url' => null]);
        Http::fake();

        $vocab = new \AhgCore\Services\VocabularyResolverService();
        $run = new \ReflectionMethod($vocab, 'runSparql');
        $run->setAccessible(true);
        $this->assertSame([], $run->invoke($vocab, 'SELECT * WHERE { ?s ?p ?o } LIMIT 1'));

        $z = app(\AhgZ3950\Services\Z3950Service::class);
        $proxy = new \ReflectionMethod($z, 'proxyToOpenric');
        $proxy->setAccessible(true);
        $this->assertSame(['proxied' => false, 'via' => 'openric', 'url' => ''], $proxy->invoke($z, 'marc', 'import'));

        Http::assertNothingSent();
    }

    public function test_the_settings_page_does_not_prefill_an_address(): void
    {
        $html = view('ahg-settings::fuseki-settings', ['settings' => []])->render();
        $this->assertMatchesRegularExpression('/id="fuseki_endpoint"[^>]*value=""/s', $html, 'saving an untouched form must not store localhost');
    }

    public function test_the_fuseki_admin_button_never_points_at_localhost(): void
    {
        $url = fn ($b) => \AhgRic\Support\FusekiEndpoint::adminUrl($b);
        $this->assertSame('', $url(''));
        $this->assertSame('', $url('http://localhost:3031/heratio'));
        $this->assertSame('', $url('http://127.0.0.1:3030/heratio'));
        $this->assertSame('', $url('http://[::1]:3031/heratio'));
        $this->assertSame('https://store.example.org/', $url('https://store.example.org/heratio'));

        // A store on the server itself: no button on the settings page or the RiC dashboard links.
        $html = view('ahg-settings::fuseki-settings', ['settings' => ['fuseki_endpoint' => 'http://localhost:3031/heratio']])->render();
        $this->assertStringNotContainsString('href="http://localhost:3031', $html);
        $this->assertStringNotContainsString('Fuseki Admin', $html);
        $html = view('ahg-settings::fuseki-settings', ['settings' => ['fuseki_endpoint' => 'https://store.example.org/heratio']])->render();
        $this->assertStringContainsString('href="https://store.example.org/"', $html);

        DB::table('ahg_settings')->insert(['setting_key' => 'fuseki_endpoint', 'setting_value' => 'http://localhost:3031/heratio', 'setting_group' => 'fuseki']);
        $this->assertStringNotContainsString('Fuseki Admin', view('ahg-ric::_external-links')->render());
        DB::table('ahg_settings')->where('setting_key', 'fuseki_endpoint')->update(['setting_value' => 'https://store.example.org/heratio']);
        $this->assertStringContainsString('href="https://store.example.org/"', view('ahg-ric::_external-links')->render());
    }
}
