<?php

/**
 * UnknownHostGuard - Service for Heratio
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

namespace AhgMultiTenant\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * With multi-tenancy on, a host that names no tenant gets a "Tenant Not
 * Found" (unknown subdomain of the base domain) or "Domain Not Configured"
 * (any other domain) page with status 404, instead of quietly showing the
 * default tenant.
 *
 * Nothing is enforced until at least one active tenant has a domain or
 * subdomain, so switching multi-tenancy on never locks out the main site.
 * The site's own address (APP_URL), the base domain and its www, localhost,
 * IP addresses and the hosts in multi_tenant_excluded_domains always pass.
 */
class UnknownHostGuard
{
    /** The 404 page for this host, or null when the request may go on. */
    public function check(string $host, TenantService $tenants): ?Response
    {
        $host = $this->normalise($host);
        if ($host === '' || $this->isExcluded($host) || ! $this->hasRoutableTenant() || $tenants->getTenantByDomain($host)) {
            return null;
        }

        $base = $this->baseDomain();
        if ($base === null) {
            return null;
        }

        if (str_ends_with($host, '.'.$base)) {
            return $this->respond('unknown-tenant', ['tenantCode' => substr($host, 0, -strlen('.'.$base))]);
        }

        return $this->respond('unknown-domain', ['domainName' => $host]);
    }

    /** The main site's address, for the "Go to Main Site" button. */
    public function mainSiteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/';
    }

    private function respond(string $view, array $data): Response
    {
        if (AhgSettingsService::get('multi_tenant_unknown_action', 'error') === 'redirect') {
            $to = trim((string) AhgSettingsService::get('multi_tenant_unknown_redirect', ''));
            if (preg_match('#^https?://#i', $to)) {
                return redirect()->away($to);
            }
        }

        return response()->view('ahg-multi-tenant::'.$view, $data + ['mainSiteUrl' => $this->mainSiteUrl()], 404);
    }

    private function hasRoutableTenant(): bool
    {
        return DB::table('ahg_tenant')->where('is_active', 1)
            ->where(fn ($q) => $q->where('domain', '!=', '')->orWhere('subdomain', '!=', ''))
            ->exists();
    }

    private function isExcluded(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        // The main site, exactly: its subdomains are where tenants live.
        foreach ([$this->baseDomain(), $this->siteHost()] as $main) {
            if ($main && ($host === $main || $host === 'www.'.$main)) {
                return true;
            }
        }

        // localhost and the configured exclusions, with their subdomains.
        $excluded = explode(',', (string) AhgSettingsService::get('multi_tenant_excluded_domains', ''));
        $excluded[] = 'localhost';
        foreach (array_filter(array_map(fn ($d) => $this->normalise($d), $excluded)) as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /** multi_tenant_base_domain, or else the domain of the site's own address. */
    private function baseDomain(): ?string
    {
        $setting = $this->normalise((string) AhgSettingsService::get('multi_tenant_base_domain', ''));
        if ($setting !== '') {
            return $setting;
        }

        $site = $this->siteHost();

        return ($site && ! filter_var($site, FILTER_VALIDATE_IP) && str_contains($site, '.')) ? $site : null;
    }

    private function siteHost(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return $host ? preg_replace('/^www\./', '', $this->normalise($host)) : null;
    }

    private function normalise(string $host): string
    {
        $host = strtolower(trim($host));
        // Drop a port from name:port, but leave IPv6 addresses whole.
        if (substr_count($host, ':') === 1) {
            $host = explode(':', $host)[0];
        }

        return trim($host, '[]');
    }
}
