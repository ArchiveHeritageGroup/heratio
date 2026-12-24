<?php

/**
 * OcflObjectReader - find and check OCFL 1.1 objects made by other systems
 * (heratio#1789), before anything is imported.
 *
 * StorageRoot reads and writes Heratio's own storage root through a Flysystem
 * disk; an external object is a plain directory a depositor handed over, so
 * this reads the local file system directly and trusts nothing in it:
 *
 *   - the object declaration (0=ocfl_object_1.x) and inventory.json are there
 *   - the inventory has its required keys, an allowed digest algorithm, and
 *     versions v1..vN with no gaps, head = vN
 *   - the inventory sidecar digest matches
 *   - every manifest file exists inside the object root and its digest matches
 *   - every state digest is in the manifest; optional fixity digests match
 *
 * check() returns the problems as sentences; an empty list means the object
 * may be imported.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Import;

class OcflObjectReader
{
    private const ALGORITHMS = ['sha512', 'sha256'];

    /** Fixity algorithms OCFL names, mapped to PHP hash() names. */
    private const FIXITY = ['md5' => 'md5', 'sha1' => 'sha1', 'sha256' => 'sha256', 'sha512' => 'sha512', 'blake2b-512' => 'blake2b512'];

    /**
     * Object root directories at or under a path: the path itself when it is
     * an object, otherwise every object below it (a storage root or a folder
     * of objects). Symbolic links are not followed.
     *
     * @return list<string>
     */
    public function findObjects(string $path): array
    {
        $path = rtrim($path, '/');
        if (! is_dir($path)) {
            return [];
        }
        if ($this->isObjectRoot($path)) {
            return [$path];
        }
        $found = [];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($it as $file) {
            if ($file->isDir() && ! $file->isLink() && $this->isObjectRoot($file->getPathname())) {
                $found[] = $file->getPathname();
            }
        }
        sort($found, SORT_STRING);

        // An object's own directories never hold another object.
        return array_values(array_filter($found, function ($dir) use ($found) {
            foreach ($found as $other) {
                if ($other !== $dir && str_starts_with($dir, $other.'/')) {
                    return false;
                }
            }

            return true;
        }));
    }

    public function isObjectRoot(string $dir): bool
    {
        return glob(rtrim($dir, '/').'/0=ocfl_object_1.*') !== [];
    }

    /**
     * The decoded inventory, or null when it cannot be read as JSON. Use
     * check() first: this does no validation.
     */
    public function inventory(string $objectRoot): ?array
    {
        $bytes = @file_get_contents($objectRoot.'/inventory.json');
        $data = $bytes === false ? null : json_decode($bytes, true);

        return is_array($data) ? $data : null;
    }

    /** @return list<string> problems; empty when the object is sound */
    public function check(string $objectRoot): array
    {
        $root = rtrim($objectRoot, '/');
        if (! $this->isObjectRoot($root)) {
            return [__('No OCFL object declaration (0=ocfl_object_1.1) in :dir.', ['dir' => basename($root)])];
        }
        if (! is_file($root.'/inventory.json')) {
            return [__('The object has no inventory.json.')];
        }
        $inv = $this->inventory($root);
        if ($inv === null) {
            return [__('inventory.json is not valid JSON.')];
        }
        $errors = $this->checkStructure($inv);
        if ($errors !== []) {
            return $errors;
        }

        return array_merge(
            $this->checkSidecar($root, $inv['digestAlgorithm']),
            $this->checkManifest($root, $inv),
            $this->checkStates($inv),
            $this->checkFixity($root, $inv),
        );
    }

    /** @return list<string> */
    private function checkStructure(array $inv): array
    {
        $errors = [];
        foreach (['id', 'type', 'digestAlgorithm', 'head', 'manifest', 'versions'] as $key) {
            if (! isset($inv[$key]) || $inv[$key] === '' || $inv[$key] === []) {
                $errors[] = __('inventory.json has no :key.', ['key' => $key]);
            }
        }
        if ($errors !== []) {
            return $errors;
        }
        if (! is_string($inv['id']) || ! is_array($inv['manifest']) || ! is_array($inv['versions'])) {
            return [__('inventory.json has the wrong shape (id must be text, manifest and versions objects).')];
        }
        if (! in_array($inv['digestAlgorithm'], self::ALGORITHMS, true)) {
            return [__('The digest algorithm :alg is not allowed by OCFL 1.1 (use sha512 or sha256).', ['alg' => (string) $inv['digestAlgorithm']])];
        }
        $numbers = [];
        foreach (array_keys($inv['versions']) as $v) {
            if (! preg_match('/^v0*([1-9]\d*)$/', (string) $v, $m)) {
                return [__('":v" is not a version name (v1, v2, ...).', ['v' => (string) $v])];
            }
            $numbers[] = (int) $m[1];
        }
        sort($numbers);
        if ($numbers !== range(1, count($numbers))) {
            return [__('The versions are not numbered v1 to vN without gaps.')];
        }
        if (! isset($inv['versions'][$inv['head']]) || (int) substr((string) $inv['head'], 1) !== count($numbers)) {
            return [__('The head :head is not the latest version.', ['head' => (string) $inv['head']])];
        }

        return [];
    }

    /** @return list<string> */
    private function checkSidecar(string $root, string $alg): array
    {
        $sidecar = $root.'/inventory.json.'.$alg;
        if (! is_file($sidecar)) {
            return [__('The inventory digest file inventory.json.:alg is missing.', ['alg' => $alg])];
        }
        $expected = strtolower(trim((string) preg_split('/\s+/', trim((string) file_get_contents($sidecar)))[0]));
        if ($expected !== hash_file($alg, $root.'/inventory.json')) {
            return [__('inventory.json does not match its digest file: the inventory was changed or damaged.')];
        }

        return [];
    }

    /** @return list<string> */
    private function checkManifest(string $root, array $inv): array
    {
        $errors = [];
        $real = realpath($root);
        foreach ($inv['manifest'] as $digest => $paths) {
            foreach ((array) $paths as $path) {
                $full = $this->contentFile($root, $real, (string) $path);
                if ($full === null) {
                    $errors[] = __('The content file :path is missing or lies outside the object.', ['path' => (string) $path]);
                } elseif (hash_file($inv['digestAlgorithm'], $full) !== strtolower((string) $digest)) {
                    $errors[] = __('The digest of :path does not match the inventory: the file was changed or damaged.', ['path' => (string) $path]);
                }
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function checkStates(array $inv): array
    {
        $manifest = array_change_key_case($inv['manifest'], CASE_LOWER);
        $errors = [];
        foreach ($inv['versions'] as $v => $version) {
            foreach ((array) ($version['state'] ?? []) as $digest => $paths) {
                if (! isset($manifest[strtolower((string) $digest)])) {
                    $errors[] = __('Version :v names a file (:path) that is not in the manifest.', ['v' => (string) $v, 'path' => (string) (((array) $paths)[0] ?? $digest)]);
                }
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function checkFixity(string $root, array $inv): array
    {
        $errors = [];
        $real = realpath($root);
        foreach ((array) ($inv['fixity'] ?? []) as $alg => $block) {
            $php = self::FIXITY[$alg] ?? null;
            if ($php === null || ! in_array($php, hash_algos(), true)) {
                continue;
            }
            foreach ((array) $block as $digest => $paths) {
                foreach ((array) $paths as $path) {
                    $full = $this->contentFile($root, $real, (string) $path);
                    if ($full !== null && hash_file($php, $full) !== strtolower((string) $digest)) {
                        $errors[] = __('The :alg fixity value of :path does not match.', ['alg' => $alg, 'path' => (string) $path]);
                    }
                }
            }
        }

        return $errors;
    }

    /** The file a content path names, or null when missing or outside the object root. */
    public function contentFile(string $root, string|false $realRoot, string $path): ?string
    {
        if ($realRoot === false || $path === '' || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return null;
        }
        $full = realpath($root.'/'.$path);
        if ($full === false || ! is_file($full) || ! str_starts_with($full, $realRoot.'/')) {
            return null;
        }

        return $full;
    }
}
