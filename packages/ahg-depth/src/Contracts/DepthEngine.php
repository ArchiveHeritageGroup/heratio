<?php

/**
 * DepthEngine - makes a depth map for one image (heratio#1857).
 *
 * The default engine is GatewayDepthEngine (the AHG AI gateway, never a GPU
 * node). Another engine can be bound in the container without touching the
 * queue, the review or the viewer.
 *
 * estimate() never throws. It returns:
 *   ok          true when a depth map came back
 *   unavailable true when the service could not answer at all (no key, route
 *               not deployed, timeout, 5xx, quota): the image stays queued
 *   png         the depth map as PNG bytes (near = light), when ok
 *   model, version, licence   as reported by the service
 *   ms          time taken
 *   error       why it failed, when not ok
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Contracts;

interface DepthEngine
{
    /**
     * @return array{ok:bool, unavailable:bool, png:?string, model:?string, version:?string, licence:?string, ms:int, error:?string}
     */
    public function estimate(string $imageBytes, string $filename): array;

    /** A short name for the engine, for logs and the settings page. */
    public function name(): string;
}
