<?php

/**
 * heratio#1855 - NARSSA packaging for the transfer offer and selection
 * workflow (ahg-transfer). Builds the package with TransferPackageService
 * from the selected lines only (manifest.csv, EAD 2002 per item, METS
 * transfer.xml, digital objects, SHA-256 per item) and re-checks a received
 * tar.gz the same way.
 *
 * Every selected line must name the department's record
 * (information_object_id): the NARSSA package is built from descriptions.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgNarssa\Services;

use AhgTransfer\Contracts\TransferPackager;
use AhgTransfer\Support\DirectoryHash;
use Illuminate\Support\Facades\DB;
use PharData;
use RuntimeException;

class NarssaTransferPackager implements TransferPackager
{
    public function __construct(private TransferPackageService $builder) {}

    public function package(object $offer, array $lines, string $workDir): array
    {
        $byIo = [];
        foreach ($lines as $line) {
            if (! $line->information_object_id) {
                throw new RuntimeException('Line '.$line->line_no.' ('.$line->reference.') names no record; the NARSSA package is built from descriptions.');
            }
            $byIo[(int) $line->information_object_id] = (int) $line->id;
        }
        $built = $this->builder->build(array_keys($byIo), null, $offer->title, 'Transfer offer '.$offer->reference);

        $items = [];
        foreach (DB::table('narssa_transfer_item')->where('transfer_id', $built['transfer_id'])->get() as $it) {
            $lineId = $byIo[(int) $it->information_object_id] ?? null;
            if ($lineId) {
                $items[$lineId] = ['key' => DirectoryHash::safeName($it->archival_reference ?: 'IO-'.$it->information_object_id), 'sha256' => (string) $it->sha256];
            }
        }

        return ['path' => $built['package_path'], 'sha256' => $built['package_sha256'], 'items' => $items];
    }

    public function verify(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('Package not found: '.$path);
        }
        $tmp = sys_get_temp_dir().'/narssa-verify-'.bin2hex(random_bytes(6));
        try {
            (new PharData($path))->extractTo($tmp);
            $found = [];
            foreach (glob($tmp.'/*/items/*', GLOB_ONLYDIR) ?: [] as $dir) {
                $found[basename($dir)] = DirectoryHash::of($dir, ['checksums.sha256']);
            }

            return $found;
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmp);
        }
    }
}
