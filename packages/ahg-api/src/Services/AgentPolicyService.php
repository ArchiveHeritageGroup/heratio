<?php

/**
 * AgentPolicyService - heratio#1867
 *
 * Builds the site's published policy for AI agents, served as /llms.txt
 * (Markdown, the llms.txt convention) and /agent-policy.json (the same
 * content, structured). The wording is the site administrator's, from
 * Admin > Settings > Agent policy; the interfaces and request limits are
 * read from the site's own routes, so the policy cannot promise a door or
 * a limit the site does not have.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgApi\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\Route;

class AgentPolicyService
{
    /** key => [setting_type, default value, description]. Seeded by the 2026_12_31 migration. */
    public const DEFAULTS = [
        'agent_policy_enabled' => ['boolean', '1', 'Publish the AI agent policy at /llms.txt and /agent-policy.json'],
        'agent_policy_about' => ['textarea', '', 'A short description of this site and its collections, shown at the top of the policy'],
        'agent_policy_rules' => ['textarea',
            "Descriptions on this site are arranged in a hierarchy (for example fonds, series, file, item). A description is not the record itself: it describes material held by the institution, much of which is not digitised.\n"
            ."Never invent reference codes, identifiers, dates or titles. Quote them exactly as this site shows them, and link to the page they come from.\n"
            ."If this site does not hold the answer, say so. Do not fill the gap with general knowledge presented as coming from this collection.",
            'Rules for AI agents using this site (one per line)'],
        'agent_policy_remote_services' => ['textarea',
            "Reference staff can answer specific questions about the collections and help locate material.\n"
            ."Staff cannot check or correct text produced by an AI system, or carry out open-ended research on a user's behalf.",
            'What reference staff will and will not do remotely (one per line)'],
        'agent_policy_machine_enquiries' => ['boolean', '0', 'Accept enquiries written or sent by AI agents without a person having checked them'],
        'agent_policy_contact' => ['string', '', 'Where legitimate requests go: a web address or an email address. Blank uses the site feedback page'],
    ];

    /** The policy as a structured array (the JSON document). */
    public function policy(): array
    {
        $s = fn (string $k) => trim((string) AhgSettingsService::get($k, self::DEFAULTS[$k][1]));

        return [
            'site' => [
                'name' => $this->siteTitle(),
                'url' => url('/'),
                'about' => $s('agent_policy_about') ?: null,
            ],
            'rules' => self::lines($s('agent_policy_rules')),
            'interfaces' => $this->interfaces(),
            'limits' => $this->limits(),
            'enquiries' => [
                'remote_services' => self::lines($s('agent_policy_remote_services')),
                'machine_enquiries_accepted' => AhgSettingsService::getBool('agent_policy_machine_enquiries', false),
                'contact' => $s('agent_policy_contact') ?: $this->routeUrl('feedback/general'),
            ],
            'updated' => now()->toDateString(),
        ];
    }

    /** The same policy as llms.txt Markdown. */
    public function markdown(): string
    {
        $p = $this->policy();
        $out = ['# '.$p['site']['name'], ''];
        if ($p['site']['about']) {
            $out[] = '> '.str_replace("\n", ' ', $p['site']['about']);
            $out[] = '';
        }
        $out[] = 'This is the policy for AI agents and automated tools using '.$p['site']['url'].'. A structured copy is at '.url('/agent-policy.json').'.';
        $out[] = '';
        $out[] = '## Rules';
        foreach ($p['rules'] as $r) {
            $out[] = '- '.$r;
        }
        $out[] = '';
        $out[] = '## Interfaces to use';
        foreach ($p['interfaces'] as $i) {
            $out[] = '- ['.$i['name'].']('.$i['url'].'): '.$i['use'];
        }
        $out[] = '';
        $out[] = '## Request limits';
        foreach ($p['limits'] as $l) {
            $out[] = '- '.$l['scope'].': '.($l['requests_per_minute'] !== null ? $l['requests_per_minute'].' requests per minute per address. ' : '').$l['note'];
        }
        $out[] = '';
        $out[] = '## Enquiries';
        foreach ($p['enquiries']['remote_services'] as $r) {
            $out[] = '- '.$r;
        }
        $out[] = '- '.($p['enquiries']['machine_enquiries_accepted']
            ? 'Enquiries written or sent by AI agents are accepted.'
            : 'Enquiries written or sent by AI agents are not accepted unless a person has read and checked them first.');
        if ($p['enquiries']['contact']) {
            $out[] = '- Legitimate requests: '.$p['enquiries']['contact'];
        }

        return implode("\n", $out)."\n";
    }

    /** Public machine interfaces this site actually has. */
    private function interfaces(): array
    {
        $candidates = [
            ['Search', 'search', 'Keyword search across published descriptions.'],
            ['Browse', 'glam/browse', 'Browse published descriptions; plain pages only, not facet combinations.'],
            ['IIIF Presentation', 'iiif/manifest/{idOrSlug}', 'IIIF manifests for digitised material: replace {idOrSlug} with a description\'s slug.'],
            ['RiC API', 'api/ric/v1/agents', 'Records in Contexts (RiC-O) JSON-LD for descriptions, agents and their relations.'],
            ['OAI-PMH', 'oai', 'Metadata harvesting.'],
            ['Sitemap', 'sitemap.xml', 'Every published description page.'],
        ];
        $out = [];
        foreach ($candidates as [$name, $uri, $use]) {
            if (($url = $this->routeUrl($uri)) !== null) {
                if ($uri === 'api/ric/v1/agents') {
                    $url = url('/api/ric/v1');
                }
                $out[] = ['name' => $name, 'url' => $url, 'use' => $use];
            }
        }

        return $out;
    }

    /** Request limits, read from the throttle on the routes themselves. */
    private function limits(): array
    {
        $out = [];
        foreach ([['RiC API', 'api/ric/v1/agents'], ['Sitemap and other public machine routes', 'sitemap.xml']] as [$scope, $uri]) {
            $rpm = $this->throttle($uri);
            if ($rpm !== null) {
                $out[] = ['scope' => $scope, 'requests_per_minute' => $rpm, 'note' => 'Over the limit the site answers 429; wait before retrying.'];
            }
        }
        $out[] = ['scope' => 'Browse and search result pages', 'requests_per_minute' => null,
            'note' => 'Limited to a few requests per minute for anonymous visitors. Use the interfaces above instead of crawling result pages.'];

        return $out;
    }

    /** Requests per minute from a route's throttle:N,1 middleware, or null. */
    public function throttle(string $uri): ?int
    {
        $route = $this->route($uri);
        foreach ($route?->gatherMiddleware() ?? [] as $m) {
            if (is_string($m) && preg_match('/^throttle:(\d+),(\d+)$/', $m, $x)) {
                return (int) round((int) $x[1] / max(1, (int) $x[2]));
            }
        }

        return null;
    }

    private function route(string $uri): ?\Illuminate\Routing\Route
    {
        foreach (Route::getRoutes()->getRoutes() as $r) {
            if ($r->uri() === $uri && in_array('GET', $r->methods(), true)) {
                return $r;
            }
        }

        return null;
    }

    private function routeUrl(string $uri): ?string
    {
        return $this->route($uri) ? url('/'.$uri) : null;
    }

    /** The site title (Admin > Settings > Site information), in English, as the theme shows it. */
    private function siteTitle(): string
    {
        $title = \Illuminate\Support\Facades\DB::table('setting')->join('setting_i18n', 'setting_i18n.id', '=', 'setting.id')
            ->where('setting.name', 'siteTitle')->where('setting_i18n.culture', 'en')->value('setting_i18n.value');

        return trim((string) $title) ?: (string) config('app.name', 'Heratio');
    }

    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn ($l) => $l !== ''));
    }
}
