<?php

/**
 * heratio#1855 - the core, jurisdiction-neutral transfer packager.
 *
 * Layout of a package (a directory):
 *   manifest.json                     format heratio-transfer-package/1: the
 *                                     offer, and per item its line number,
 *                                     reference, title and SHA-256
 *   items/<reference>/metadata.json   the manifest line as offered
 *   items/<reference>/files/...       digital objects of the department's
 *                                     record, when the line names one
 *
 * The package checksum is the SHA-256 of manifest.json, which carries every
 * item checksum.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use AhgTransfer\Contracts\TransferPackager;
use AhgTransfer\Support\DirectoryHash;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ManifestPackager implements TransferPackager
{
    public const FORMAT = 'heratio-transfer-package/1';

    public function package(object $offer, array $lines, string $workDir): array
    {
        $root = rtrim($workDir, '/').'/'.DirectoryHash::safeName($offer->reference);
        if (is_dir($root)) {
            throw new RuntimeException('A package for '.$offer->reference.' already exists at '.$root);
        }
        if (! @mkdir($root.'/items', 0775, true) && ! is_dir($root.'/items')) {
            throw new RuntimeException('Cannot write the package under '.$workDir);
        }

        $items = [];
        $manifestItems = [];
        foreach ($lines as $line) {
            $key = DirectoryHash::safeName($line->reference);
            $dir = $root.'/items/'.$key;
            @mkdir($dir, 0775, true);
            file_put_contents($dir.'/metadata.json', json_encode($this->lineMetadata($line), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if ($line->information_object_id) {
                $this->copyDigitalObjects((int) $line->information_object_id, $dir.'/files');
            }
            $sha = DirectoryHash::of($dir);
            $items[(int) $line->id] = ['key' => $key, 'sha256' => $sha];
            $manifestItems[] = ['line_no' => (int) $line->line_no, 'reference' => $line->reference, 'title' => $line->title, 'path' => 'items/'.$key, 'sha256' => $sha];
        }

        $manifest = [
            'format' => self::FORMAT,
            'offer' => $offer->reference,
            'external_reference' => $offer->external_reference,
            'title' => $offer->title,
            'created' => now()->toIso8601String(),
            'items' => $manifestItems,
        ];
        file_put_contents($root.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return ['path' => $root, 'sha256' => hash_file('sha256', $root.'/manifest.json'), 'items' => $items];
    }

    public function verify(string $path): array
    {
        if (! is_dir($path.'/items')) {
            throw new RuntimeException('Not a transfer package: '.$path);
        }
        $found = [];
        foreach (glob($path.'/items/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $found[basename($dir)] = DirectoryHash::of($dir);
        }

        return $found;
    }

    private function lineMetadata(object $line): array
    {
        return [
            'line_no' => (int) $line->line_no, 'reference' => $line->reference, 'title' => $line->title,
            'dates' => $line->date_range, 'extent' => $line->extent, 'format' => $line->format,
            'disposal_authority' => $line->disposal_authority, 'schedule_code' => $line->schedule_code,
            'access_restrictions' => $line->access_restrictions, 'condition' => $line->condition_note,
        ];
    }

    private function copyDigitalObjects(int $ioId, string $dest): void
    {
        $base = rtrim((string) config('heratio.uploads_path', base_path('uploads')), '/');
        foreach (DB::table('digital_object')->where('object_id', $ioId)->get(['path', 'name']) as $do) {
            $src = $base.'/'.trim((string) $do->path, '/').'/'.$do->name;
            if (! $do->name || ! is_file($src)) {
                continue;
            }
            @mkdir($dest, 0775, true);
            copy($src, $dest.'/'.basename((string) $do->name));
        }
    }
}
