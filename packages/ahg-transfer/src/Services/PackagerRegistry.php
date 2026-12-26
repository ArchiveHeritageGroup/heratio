<?php

/**
 * heratio#1855 - packagers by key. The core registers "manifest"; jurisdiction
 * modules add theirs (ahg-narssa registers "narssa").
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use AhgTransfer\Contracts\TransferPackager;
use InvalidArgumentException;

class PackagerRegistry
{
    /** @var array<string,string> key => class */
    private array $packagers = [];

    public function register(string $key, string $class): void
    {
        $this->packagers[$key] = $class;
    }

    /** @return array<int,string> */
    public function keys(): array
    {
        return array_keys($this->packagers);
    }

    public function get(?string $key): TransferPackager
    {
        $key = $key ?: 'manifest';
        if (! isset($this->packagers[$key])) {
            throw new InvalidArgumentException('No transfer packager is registered as "'.$key.'".');
        }
        $p = app($this->packagers[$key]);
        if (! $p instanceof TransferPackager) {
            throw new InvalidArgumentException('Packager "'.$key.'" does not implement TransferPackager.');
        }

        return $p;
    }
}
