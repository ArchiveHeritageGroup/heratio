<?php

/**
 * GatewayDepthEngine - monocular depth estimation through the AHG AI gateway
 * (heratio#1857). Never a GPU node port.
 *
 * POSTs the image (base64 JSON) to the depth route, default /ai/v1/vision/depth
 * on the host of the configured gateway (setting depth_gateway_path), with the
 * gateway key every other AI client uses (AiServicesSettings::gatewayKey()).
 *
 * Request  {image: <base64>, filename, model, output: "png"}
 * Response {depth_png: <base64 8- or 16-bit greyscale PNG, near = light>,
 *           width, height, model, model_version, licence}
 *
 * Contract: docs/technical/depth-estimation-gateway-contract.md. As of
 * 27 December 2026 the gateway has no such route; a 404 is logged once a day
 * and the image stays queued, so nothing is lost when the route arrives.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Engines;

use AhgDepth\Contracts\DepthEngine;
use AhgDepth\Services\DepthSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GatewayDepthEngine implements DepthEngine
{
    public function name(): string
    {
        return 'gateway';
    }

    /** Full URL of the depth route ('' when no gateway is configured). */
    public function url(): string
    {
        $gw = '';
        if (class_exists(\AhgAiServices\Support\AiServicesSettings::class)) {
            $gw = (string) \AhgAiServices\Support\AiServicesSettings::apiUrl();
        }
        $gw = $gw !== '' ? $gw : \AhgCore\Support\AiGateway::base();
        $p = parse_url($gw) ?: [];
        if (empty($p['host'])) {
            return '';
        }
        $origin = ($p['scheme'] ?? 'https').'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');

        return $origin.'/'.ltrim(DepthSettings::gatewayPath(), '/');
    }

    public function key(): string
    {
        return class_exists(\AhgAiServices\Support\AiServicesSettings::class)
            ? (string) \AhgAiServices\Support\AiServicesSettings::gatewayKey()
            : '';
    }

    public function estimate(string $imageBytes, string $filename): array
    {
        $out = ['ok' => false, 'unavailable' => true, 'png' => null, 'model' => null, 'version' => null, 'licence' => null, 'ms' => 0, 'error' => null];
        $url = $this->url();
        $key = $this->key();
        if ($url === '' || $key === '') {
            return ['error' => 'The AI gateway address or key is not configured.'] + $out;
        }
        $started = microtime(true);
        try {
            $resp = Http::withToken($key)->acceptJson()->timeout(120)->connectTimeout(10)->post($url, [
                'image' => base64_encode($imageBytes),
                'filename' => $filename,
                'model' => DepthSettings::model(),
                'output' => 'png',
            ]);
        } catch (\Throwable $e) {
            Log::warning('[depth-gateway] call failed: '.$e->getMessage());

            return ['error' => 'The AI gateway did not answer.'] + $out;
        }
        $out['ms'] = (int) round((microtime(true) - $started) * 1000);

        if ($resp->status() === 404) {
            if (Cache::add('depth_gateway_404_logged', 1, 86400)) {
                Log::warning('[depth-gateway] '.$url.' answered 404 - the gateway depth route is not deployed. See docs/technical/depth-estimation-gateway-contract.md');
            }

            return ['error' => 'The AI gateway has no depth route yet.'] + $out;
        }
        if ($resp->serverError() || in_array($resp->status(), [401, 403, 408, 429], true)) {
            return ['error' => 'The AI gateway answered HTTP '.$resp->status().'.'] + $out;
        }
        $out['unavailable'] = false;
        if (! $resp->successful()) {
            return ['error' => 'The AI gateway refused this image (HTTP '.$resp->status().').'] + $out;
        }

        $png = base64_decode((string) $resp->json('depth_png'), true);
        $info = $png ? @getimagesizefromstring($png) : false;
        if (! $png || ! is_array($info) || ($info[2] ?? 0) !== IMAGETYPE_PNG) {
            return ['error' => 'The AI gateway reply held no PNG depth map.'] + $out;
        }

        return [
            'ok' => true, 'png' => $png,
            'model' => mb_substr((string) ($resp->json('model') ?: DepthSettings::model()), 0, 191),
            'version' => mb_substr((string) ($resp->json('model_version') ?: 'unknown'), 0, 100),
            'licence' => mb_substr((string) ($resp->json('licence') ?? ''), 0, 100),
            'error' => null,
        ] + $out;
    }
}
