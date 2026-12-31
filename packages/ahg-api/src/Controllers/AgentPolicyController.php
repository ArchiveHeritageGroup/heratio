<?php

/**
 * AgentPolicyController - heratio#1867
 *
 * GET /llms.txt           the site's policy for AI agents, as Markdown
 * GET /agent-policy.json  the same policy, structured
 *
 * Both are public and read-only. Switched off in Admin > Settings > Agent
 * policy, both answer 404.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgApi\Controllers;

use AhgApi\Services\AgentPolicyService;
use AhgCore\Services\AhgSettingsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AgentPolicyController extends Controller
{
    public function __construct(private AgentPolicyService $policy) {}

    public function text(): Response
    {
        abort_unless(AhgSettingsService::getBool('agent_policy_enabled', true), 404);

        return response($this->policy->markdown(), 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function json(): JsonResponse
    {
        abort_unless(AhgSettingsService::getBool('agent_policy_enabled', true), 404);

        return response()->json($this->policy->policy(), 200, ['Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
