<?php

/**
 * GatewayUsage - the GPU node and GPU time the AI gateway reports for a call
 * (heratio#1804).
 *
 * One Guzzle middleware, registered globally, reads two response headers on
 * requests to the configured AI gateway host only:
 *
 *   X-AHG-GPU-Node  name of the GPU node that served the call
 *   X-AHG-GPU-Ms    GPU time for the call in milliseconds
 *
 * CostService::record() takes the values for the call it is recording. A
 * gateway response without the headers clears them, so a later call never
 * inherits an earlier call's figures. Nothing here calls the gateway.
 *
 * ponytail: one slot per process, filled by the latest gateway response.
 * Correct for the synchronous call-then-record pattern every AI service
 * uses; concurrent pooled gateway requests would need the values passed
 * through the call site instead (CostService::record accepts gpu_node and
 * gpu_ms in $meta for that).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiServices\Support;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class GatewayUsage
{
    public const NODE_HEADER = 'X-AHG-GPU-Node';

    public const MS_HEADER = 'X-AHG-GPU-Ms';

    /** @var array{gpu_node:?string,gpu_ms:?int}|null */
    private static ?array $last = null;

    /** Guzzle middleware for Http::globalMiddleware(). */
    public static function middleware(): callable
    {
        return static fn (callable $handler) => static function (RequestInterface $request, array $options) use ($handler) {
            return $handler($request, $options)->then(static function (ResponseInterface $response) use ($request) {
                self::capture($request, $response);

                return $response;
            });
        };
    }

    public static function capture(RequestInterface $request, ResponseInterface $response): void
    {
        $host = \AhgCore\Support\AiGateway::host();
        if ($host === '' || strcasecmp($request->getUri()->getHost(), $host) !== 0) {
            return;
        }
        $node = trim($response->getHeaderLine(self::NODE_HEADER));
        $ms = trim($response->getHeaderLine(self::MS_HEADER));
        self::$last = [
            'gpu_node' => $node !== '' ? mb_substr($node, 0, 100) : null,
            'gpu_ms' => ctype_digit($ms) ? (int) min((int) $ms, 4_000_000_000) : null,
        ];
    }

    /** @return array{gpu_node:?string,gpu_ms:?int} the latest gateway figures, then cleared */
    public static function take(): array
    {
        $v = self::$last ?? ['gpu_node' => null, 'gpu_ms' => null];
        self::$last = null;

        return $v;
    }
}
