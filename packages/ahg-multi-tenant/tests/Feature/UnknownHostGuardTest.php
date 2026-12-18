<?php

/**
 * With multi-tenancy on and at least one tenant on its own address, a host
 * that names no tenant gets a 404 "Tenant Not Found" or "Domain Not
 * Configured" page. The main site, IP addresses, localhost and excluded hosts
 * always pass, and nothing changes while multi-tenancy is off.
 */

namespace AhgMultiTenant\Tests\Feature;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnknownHostGuardTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://archives.example.org']);
        DB::table('ahg_tenant')->insert(['code' => 'eastcape', 'name' => 'East Cape', 'subdomain' => 'eastcape', 'is_active' => 1, 'status' => 'active']);
        $this->setting('tenant_enabled', 'true');
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function setting(string $key, string $value): void
    {
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value, 'setting_group' => 'multi_tenant']);
        AhgSettingsService::clearCache();
    }

    public function test_unknown_subdomain_and_unknown_domain_get_404_pages(): void
    {
        $this->get('http://nosuch.archives.example.org/')->assertNotFound()
            ->assertSee('Tenant Not Found')->assertSee('nosuch')
            ->assertSee('href="https://archives.example.org/"', false);

        $this->get('http://records.other-site.test/')->assertNotFound()
            ->assertSee('Domain Not Configured')->assertSee('records.other-site.test');
    }

    public function test_known_tenant_main_site_ip_localhost_and_excluded_hosts_pass(): void
    {
        $this->setting('multi_tenant_excluded_domains', 'staging.test, mirror.example.net');

        foreach ([
            'http://eastcape.archives.example.org/',
            'http://archives.example.org/',
            'http://www.archives.example.org/',
            'http://192.168.0.112/',
            'http://localhost/',
            'http://app.staging.test/',
            'http://mirror.example.net/',
        ] as $url) {
            $response = $this->get($url);
            $this->assertNotSame(404, $response->status(), $url);
            $response->assertDontSee('Tenant Not Found')->assertDontSee('Domain Not Configured');
        }
    }

    public function test_base_domain_setting_overrides_the_site_address(): void
    {
        $this->setting('multi_tenant_base_domain', 'tenants.example.com');

        $this->get('http://ghost.tenants.example.com/')->assertNotFound()->assertSee('Tenant Not Found')->assertSee('ghost');
        // The site's own address still passes.
        $this->assertNotSame(404, $this->get('http://archives.example.org/')->status());
    }

    public function test_redirect_option_sends_unknown_hosts_elsewhere(): void
    {
        $this->setting('multi_tenant_unknown_action', 'redirect');
        $this->setting('multi_tenant_unknown_redirect', 'https://archives.example.org/welcome');

        $this->get('http://nosuch.archives.example.org/')->assertRedirect('https://archives.example.org/welcome');
    }

    public function test_nothing_is_enforced_while_off_or_before_any_tenant_has_an_address(): void
    {
        DB::table('ahg_tenant')->where('code', 'eastcape')->update(['subdomain' => null]);
        $this->assertNotSame(404, $this->get('http://nosuch.archives.example.org/')->status(), 'no tenant has an address');

        DB::table('ahg_tenant')->where('code', 'eastcape')->update(['subdomain' => 'eastcape']);
        $this->setting('tenant_enabled', 'false');
        $this->assertNotSame(404, $this->get('http://records.other-site.test/')->status(), 'multi-tenancy off');
    }
}
