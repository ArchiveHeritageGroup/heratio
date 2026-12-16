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
}
