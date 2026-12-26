<?php

/**
 * heratio#1855 - how a transfer of selected lines is packaged.
 *
 * The core ships a neutral packager (ManifestPackager). A jurisdiction module
 * registers its own under a key (NARSSA: "narssa") and a destination names the
 * key it uses, so the workflow never needs to know which regime it runs under.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Contracts;

interface TransferPackager
{
    /**
     * Build a package from the selected lines only, with fixity.
     *
     * @param  object  $offer  transfer_offer row
     * @param  array<int,object>  $lines  the selected transfer_offer_line rows
     * @param  string  $workDir  directory the package may be written under
     * @return array{path:string, sha256:string, items:array<int,array{key:string, sha256:string}>}
     *                                                                                              items keyed by line id
     */
    public function package(object $offer, array $lines, string $workDir): array;

    /**
     * The items found in a package as it arrived, with their checksums
     * recomputed: item key => sha256.
     *
     * @return array<string,string>
     */
    public function verify(string $path): array;
}
