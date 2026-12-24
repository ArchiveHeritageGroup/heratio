<?php

/**
 * OcflImportService - turn OCFL 1.1 objects made by other systems (for
 * example FileSquid) into archival descriptions (heratio#1789).
 *
 * For each object:
 *   1. OcflObjectReader checks the inventory, its digest, every file's digest
 *      and any fixity values. A broken object is refused and nothing is stored.
 *   2. Its `metadata.md` records and PROV-O history files are parsed first, so
 *      a bad record or history also refuses the object before any write.
 *   3. In one transaction: a description for the object (and one child per
 *      file when the head version holds several), a master digital object
 *      per head content file, the Dublin Core terms mapped to description
 *      fields (unmapped terms kept in ahg_ocfl_import.metadata), every
 *      version's files and digests in ahg_ocfl_import_file, and each PROV-O
 *      file through SuppliedProvenanceService (heratio#1790).
 *
 * An object is imported once: a second import of the same OCFL id is skipped
 * and names the record it became.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Import;

use AhgAccessionManage\Services\AccessionService;
use AhgCore\Constants\TermId;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgRic\Services\SuppliedProvenanceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class OcflImportService
{
    public function __construct(
        private OcflObjectReader $reader = new OcflObjectReader(),
        private DublinCoreSidecar $sidecar = new DublinCoreSidecar(),
        private SuppliedProvenanceService $provenance = new SuppliedProvenanceService(),
    ) {
    }

    /** The drop folder the web screen imports from. */
    public static function inbox(): string
    {
        return rtrim((string) (config('ocfl.import_inbox') ?: rtrim((string) config('heratio.storage_path'), '/').'/ocfl-inbox'), '/');
    }

    /**
     * Import every object at or under a path.
     *
     * @param  array{parent_id?: int, repository_id?: ?int, accession?: ?string, user_id?: ?int, dry_run?: bool}  $opts
     * @return list<array<string,mixed>> one result per object
     */
    public function importPath(string $path, array $opts = []): array
    {
        $objects = $this->reader->findObjects($path);
        if ($objects === []) {
            return [['status' => 'refused', 'object' => basename($path), 'errors' => [__('No OCFL object was found at this path.')]]];
        }

        return array_map(fn ($root) => $this->importObject($root, $opts), $objects);
    }

    /** @return array<string,mixed> status: imported | valid (dry run) | skipped | refused */
    public function importObject(string $root, array $opts = []): array
    {
        $root = rtrim($root, '/');
        $errors = $this->reader->check($root);
        if ($errors !== []) {
            return ['status' => 'refused', 'object' => basename($root), 'errors' => $errors];
        }
        $inv = $this->reader->inventory($root);
        $existing = DB::table('ahg_ocfl_import')->where('ocfl_object_hash', hash('sha256', $inv['id']))->first();
        if ($existing) {
            return ['status' => 'skipped', 'object' => $inv['id'], 'io_id' => (int) $existing->information_object_id,
                'errors' => [__('This OCFL object was already imported as record :id; nothing was changed.', ['id' => $existing->information_object_id])]];
        }
        try {
            $plan = $this->plan($root, $inv);
        } catch (\InvalidArgumentException $e) {
            return ['status' => 'refused', 'object' => $inv['id'], 'errors' => [$e->getMessage()]];
        }
        if (! empty($opts['dry_run'])) {
            return ['status' => 'valid', 'object' => $inv['id'], 'versions' => count($inv['versions']), 'files' => count($plan['content'])];
        }

        return $this->write($root, $inv, $plan, $opts);
    }

    /**
     * Read the head version's files, its metadata records and every version's
     * PROV-O files. Throws \InvalidArgumentException when one is unusable.
     */
    private function plan(string $root, array $inv): array
    {
        $real = realpath($root);
        $plan = ['content' => [], 'metadata' => [], 'provenance' => []];
        foreach ($this->files($inv, $inv['head']) as [$logical, $digest, $contentPath]) {
            $role = $this->role($logical);
            $file = $this->reader->contentFile($root, $real, $contentPath);
            if ($role === 'metadata') {
                try {
                    $plan['metadata'][$logical] = $this->sidecar->parse((string) file_get_contents($file));
                } catch (\InvalidArgumentException $e) {
                    throw new \InvalidArgumentException($logical.': '.$e->getMessage());
                }
            } elseif ($role === 'content') {
                $plan['content'][$logical] = $file;
            }
        }
        // History files from every version, so a history a later version dropped is still kept.
        foreach (array_keys($inv['versions']) as $v) {
            foreach ($this->files($inv, $v) as [$logical, $digest, $contentPath]) {
                $format = SuppliedProvenanceService::formatFor($logical);
                if ($this->role($logical) !== 'provenance' || isset($plan['provenance'][$digest])) {
                    continue;
                }
                $body = (string) file_get_contents($this->reader->contentFile($root, $real, $contentPath));
                try {
                    $this->provenance->parse($body, $format);
                } catch (\InvalidArgumentException $e) {
                    throw new \InvalidArgumentException(__('The PROV-O history :path cannot be imported: :msg', ['path' => $logical, 'msg' => $e->getMessage()]));
                }
                $plan['provenance'][$digest] = ['path' => $logical, 'body' => $body, 'format' => $format];
            }
        }

        return $plan;
    }

    /** @return list<array{0: string, 1: string, 2: string}> logical path, digest, content path */
    private function files(array $inv, string $version): array
    {
        $manifest = array_change_key_case($inv['manifest'], CASE_LOWER);
        $out = [];
        foreach ((array) ($inv['versions'][$version]['state'] ?? []) as $digest => $paths) {
            $d = strtolower((string) $digest);
            foreach ((array) $paths as $logical) {
                $out[] = [(string) $logical, $d, (string) ($manifest[$d][0] ?? '')];
            }
        }

        return $out;
    }

    /** content, metadata, provenance or other (the ocfl_import_file_role dropdown codes). */
    public function role(string $logical): string
    {
        if (basename($logical) === 'metadata.md' || str_ends_with($logical, '.metadata.md')) {
            return 'metadata';
        }
        if (preg_match('#(^|/)provenance/#', $logical)) {
            return SuppliedProvenanceService::formatFor($logical) !== null && ! str_ends_with($logical, '.jsonl') ? 'provenance' : 'other';
        }

        return 'content';
    }

    private function write(string $root, array $inv, array $plan, array $opts): array
    {
        $created = [];
        try {
            return DB::transaction(function () use ($root, $inv, $plan, $opts, &$created) {
                $records = $this->createRecords($inv, $plan, $opts, $created);
                $ioId = $records['io_id'];
                $accessionId = $this->linkAccession($opts['accession'] ?? null, array_unique([$ioId, ...array_column($records['files'], 'io_id')]));
                $docs = $events = 0;
                $singleDo = count($records['files']) === 1 ? reset($records['files'])['do_id'] : null;
                foreach ($plan['provenance'] as $p) {
                    $r = $this->provenance->import($ioId, $p['body'], $p['format'], str_replace('/', '_', $p['path']), $singleDo, $opts['user_id'] ?? null);
                    $docs++;
                    $events += $r['events'];
                }
                $importId = $this->record($root, $inv, $plan, $ioId, $accessionId, $docs, $opts['user_id'] ?? null);
                $this->recordFiles($importId, $inv, $records['files']);

                return ['status' => 'imported', 'object' => $inv['id'], 'io_id' => $ioId, 'accession_id' => $accessionId,
                    'digital_objects' => count($records['files']), 'versions' => count($inv['versions']),
                    'provenance_events' => $events, 'unmapped_terms' => array_sum(array_map(fn ($m) => count($m['unmapped']), $plan['metadata']))];
            });
        } catch (\Throwable $e) {
            foreach ($created as $id) {
                File::deleteDirectory(OcflDigitalObjectWriter::uploadsDir($id));
            }
            throw $e;
        }
    }

    /** @return array{io_id: int, files: array<string, array{io_id: int, do_id: int}>} */
    private function createRecords(array $inv, array $plan, array $opts, array &$created): array
    {
        $sidecars = $plan['metadata'];
        $forFile = [];
        foreach (array_keys($plan['content']) as $logical) {
            $key = $this->sidecarFor($logical, $sidecars);
            $forFile[$logical] = $key !== null ? $sidecars[$key] : null;
            unset($sidecars[$key]);
        }
        $objectMeta = $sidecars !== [] ? reset($sidecars) : null;
        $single = count($plan['content']) === 1;
        if ($single) {
            $objectMeta = reset($forFile) ?? $objectMeta;
        }
        $fallback = $single ? basename(array_key_first($plan['content'])) : $inv['id'];
        $ioId = $this->createRecord($objectMeta, $fallback, (int) ($opts['parent_id'] ?? 1), $opts['repository_id'] ?? null);
        $created[] = $ioId;

        $writer = new OcflDigitalObjectWriter();
        $files = [];
        foreach ($plan['content'] as $logical => $file) {
            $meta = $forFile[$logical];
            $target = $ioId;
            if (! $single) {
                $target = $this->createRecord($meta, basename($logical), $ioId, $opts['repository_id'] ?? null);
                $created[] = $target;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'ocfl-import-');
            copy($file, $tmp);
            $files[$logical] = ['io_id' => $target, 'do_id' => $writer->attach($target, $tmp, $this->originalName($meta, $logical))];
        }

        return ['io_id' => $ioId, 'files' => $files];
    }

    /** The metadata record beside a file: dir/<stem>.metadata.md (FileSquid: <file-uuid>.metadata.md). */
    private function sidecarFor(string $logical, array $sidecars): ?string
    {
        $dir = dirname($logical);
        $key = ($dir === '.' ? '' : $dir.'/').pathinfo($logical, PATHINFO_FILENAME).'.metadata.md';

        return isset($sidecars[$key]) ? $key : null;
    }

    private function originalName(?array $meta, string $logical): string
    {
        $name = $meta['unmapped']['original_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : basename($logical);
    }

    private function createRecord(?array $meta, string $fallbackTitle, int $parentId, ?int $repositoryId): int
    {
        $fields = $meta['fields'] ?? [];
        $display = $meta['unmapped']['display_name'] ?? $meta['unmapped']['original_name'] ?? null;
        $data = $fields + [
            'title' => is_string($display) && $display !== '' ? $display : $fallbackTitle,
            'parent_id' => $parentId,
            'repository_id' => $repositoryId,
            'dates' => $meta['dates'] ?? [],
        ];
        if (($meta['body'] ?? '') !== '' && ! isset($fields['scope_and_content'])) {
            $data['scope_and_content'] = $meta['body'];
        }

        return InformationObjectService::create($data, 'en');
    }

    /** Find or create the accession by number and link the records to it. */
    private function linkAccession(?string $number, array $ioIds): ?int
    {
        $number = trim((string) $number);
        if ($number === '') {
            return null;
        }
        $id = DB::table('accession')->where('identifier', $number)->value('id')
            ?? (new AccessionService('en'))->create(['identifier' => $number, 'title' => __('OCFL deposit :n', ['n' => $number]), 'date' => now()->toDateString()]);
        foreach ($ioIds as $ioId) {
            $relId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('relation')->insert(['id' => $relId, 'subject_id' => $ioId, 'object_id' => $id, 'type_id' => TermId::RELATION_ACCESSION, 'source_culture' => 'en']);
        }

        return (int) $id;
    }

    private function record(string $root, array $inv, array $plan, int $ioId, ?int $accessionId, int $docs, ?int $userId): int
    {
        $versions = [];
        foreach ($inv['versions'] as $v => $version) {
            $versions[$v] = ['created' => $version['created'] ?? null, 'message' => $version['message'] ?? null, 'user' => $version['user'] ?? null];
        }

        return (int) DB::table('ahg_ocfl_import')->insertGetId([
            'ocfl_object_id' => mb_substr($inv['id'], 0, 512),
            'ocfl_object_hash' => hash('sha256', $inv['id']),
            'source_path' => mb_substr($root, 0, 2048),
            'digest_algorithm' => $inv['digestAlgorithm'],
            'head_version' => $inv['head'],
            'version_count' => count($inv['versions']),
            'inventory_digest' => hash_file($inv['digestAlgorithm'], $root.'/inventory.json'),
            'versions' => json_encode($versions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'metadata' => $plan['metadata'] === [] ? null : json_encode($plan['metadata'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'information_object_id' => $ioId,
            'accession_id' => $accessionId,
            'provenance_documents' => $docs,
            'imported_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function recordFiles(int $importId, array $inv, array $headFiles): void
    {
        $rows = [];
        foreach (array_keys($inv['versions']) as $v) {
            foreach ($this->files($inv, (string) $v) as [$logical, $digest, $contentPath]) {
                $isHead = $v === $inv['head'];
                $rows[] = ['import_id' => $importId, 'version' => (string) $v, 'logical_path' => mb_substr($logical, 0, 2048),
                    'content_path' => $contentPath, 'digest' => $digest, 'role' => $this->role($logical), 'is_head' => $isHead,
                    'information_object_id' => $isHead ? ($headFiles[$logical]['io_id'] ?? null) : null,
                    'digital_object_id' => $isHead ? ($headFiles[$logical]['do_id'] ?? null) : null];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('ahg_ocfl_import_file')->insert($chunk);
        }
    }

    /** Recent imports for the screen. */
    public function recent(int $limit = 25): array
    {
        return DB::table('ahg_ocfl_import as i')
            ->leftJoin('information_object_i18n as t', fn ($j) => $j->on('t.id', '=', 'i.information_object_id')->where('t.culture', '=', 'en'))
            ->leftJoin('slug as s', 's.object_id', '=', 'i.information_object_id')
            ->orderByDesc('i.id')->limit($limit)
            ->get(['i.id', 'i.ocfl_object_id', 'i.head_version', 'i.version_count', 'i.provenance_documents', 'i.created_at', 'i.information_object_id', 't.title', 's.slug'])
            ->all();
    }

    /**
     * Objects waiting in the drop folder: relative path, OCFL id and head, read
     * from each inventory without the full digest check (that runs on import).
     *
     * @return list<array{path: string, id: ?string, head: ?string}>
     */
    public function inboxObjects(): array
    {
        $inbox = self::inbox();

        return array_map(function ($dir) use ($inbox) {
            $inv = $this->reader->inventory($dir);

            return ['path' => ltrim(substr($dir, strlen($inbox)), '/'), 'id' => is_string($inv['id'] ?? null) ? $inv['id'] : null, 'head' => is_string($inv['head'] ?? null) ? $inv['head'] : null];
        }, $this->reader->findObjects($inbox));
    }
}
