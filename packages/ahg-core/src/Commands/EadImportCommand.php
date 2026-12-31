<?php

/**
 * EadImportCommand - bulk EAD/EAD3 XML import.
 *
 * Walks a file or directory of EAD XML, parses each <ead> root, and
 * creates information_object records under the requested repository.
 * Each component is mapped and written by the same code as the web import
 * screen: title, notes, dates, extents, creators, access points, digital
 * object links, and every level of components below it
 * (<c> and numbered <c01>..<c12>). Until v1.182.45 only the first level was
 * read and deeper components were dropped without a word (found importing
 * ArchivesSpace EAD, 29 December 2026). Each file is one transaction.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgCore\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EadImportCommand extends Command
{
    protected $signature = 'ahg:ead-import
        {--source= : Source file or directory path}
        {--schema=ead : Schema type (ead, ead3)}
        {--output= : Output report path}
        {--repository= : Target repository slug}
        {--dry-run : Parse only - do not write}';

    protected $description = 'Bulk EAD/XML import (EAD2002, EAD3)';

    public function handle(): int
    {
        $source = (string) $this->option('source');
        if (! $source || (! is_file($source) && ! is_dir($source))) {
            $this->error("--source not readable: {$source}");

            return self::FAILURE;
        }
        $schema = (string) $this->option('schema');
        $repoSlug = (string) $this->option('repository');
        $dry = (bool) $this->option('dry-run');

        $repoId = null;
        if ($repoSlug) {
            $repoId = DB::table('repository as r')
                ->join('slug as s', 's.object_id', '=', 'r.id')
                ->where('s.slug', $repoSlug)->value('r.id');
            if (! $repoId) {
                $this->error("repository slug not found: {$repoSlug}");

                return self::FAILURE;
            }
        }

        $files = is_dir($source)
            ? array_filter(glob(rtrim($source, '/').'/*.xml') ?: [], 'is_file')
            : [$source];

        $stats = ['files' => 0, 'created' => 0, 'children' => 0, 'errors' => 0];
        foreach ($files as $file) {
            $stats['files']++;
            try {
                $xml = @simplexml_load_file($file);
                if (! $xml) {
                    throw new \RuntimeException('parse error');
                }
                [$created, $children] = $this->importDoc($xml, $schema, $repoId, $dry);
                $stats['created'] += $created;
                $stats['children'] += $children;
                $this->line(sprintf('  %s: created=%d children=%d', basename($file), $created, $children));
            } catch (\Throwable $e) {
                $stats['errors']++;
                $this->warn("  {$file}: {$e->getMessage()}");
            }
        }

        $this->info(sprintf('files=%d created=%d children=%d errors=%d%s',
            $stats['files'], $stats['created'], $stats['children'], $stats['errors'], $dry ? ' (dry-run)' : ''));
        $elements = [];
        foreach (array_keys(self::ELEMENTS) as $name) {
            $elements[$name] = $this->elementCounts[$name] ?? 0;
        }
        $this->line('descriptions with: '.implode(' ', array_map(fn ($k, $v) => "{$k}={$v}", array_keys($elements), $elements)));
        $stats['elements'] = $elements;

        if ($out = $this->option('output')) {
            file_put_contents($out, json_encode($stats, JSON_PRETTY_PRINT));
            $this->info("report -> {$out}");
        }

        return $stats['errors'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** Rows that carry each element, for the report (and the dry run). */
    private const ELEMENTS = [
        'dates' => 'eventDates', 'extents' => 'extentAndMedium', 'creators' => 'eventActors',
        'subjects' => 'subjectAccessPoints', 'places' => 'placeAccessPoints', 'genres' => 'genreAccessPoints',
        'names' => 'nameAccessPoints', 'digital_objects' => ['digitalObjectURI', 'digitalObjectPath'],
    ];

    /** @var array<string,int> */
    private array $elementCounts = [];

    private ?\App\Services\Import\DescriptionImporter $importer = null;

    /**
     * Each component goes through the same mapping and importer as the web
     * import screen (XmlDescriptions::eadComponent + DescriptionImporter), so
     * dates, extents, creators, access points and digital object links come
     * across with the rest. Until 1.182.54 this command had its own parser
     * that kept only titles and three notes (heratio#1868).
     */
    protected function importDoc(\SimpleXMLElement $xml, string $schema, ?int $repoId, bool $dry): array
    {
        $archdesc = $xml->archdesc ?? null;
        if (! $archdesc || $archdesc->getName() === '') {
            return [0, 0];
        }
        if ($dry) {
            $this->countElements(\App\Services\Import\XmlDescriptions::eadComponent($archdesc));

            return [1, $this->importComponents($archdesc->dsc, $repoId, null, true)];
        }

        return DB::transaction(function () use ($archdesc, $repoId) {
            $rootId = $this->importOne($archdesc, $repoId, 1);
            if (! $rootId) {
                throw new \RuntimeException('the top description was not imported');
            }

            return [1, $this->importComponents($archdesc->dsc, $repoId, $rootId, false)];
        });
    }

    /**
     * Create every component under $node, depth first, and return how many.
     * EAD nests components as <c> or as numbered <c01>..<c12>.
     */
    protected function importComponents(?\SimpleXMLElement $node, ?int $repoId, ?int $parentId, bool $dry): int
    {
        if ($node === null || $node->getName() === '') {
            return 0;
        }
        $count = 0;
        foreach ($node->children() as $c) {
            if (! preg_match('/^c(0[1-9]|1[0-2])?$/', $c->getName())) {
                continue;
            }
            if ($dry) {
                $this->countElements(\App\Services\Import\XmlDescriptions::eadComponent($c));
                $id = null;
            } else {
                $id = $this->importOne($c, $repoId, $parentId);
                if (! $id) {
                    continue; // its errors are already reported; its children have no parent to go under
                }
            }
            $count += 1 + $this->importComponents($c, $repoId, $id, $dry);
        }

        return $count;
    }

    private function importOne(\SimpleXMLElement $node, ?int $repoId, int $parentId): ?int
    {
        $row = \App\Services\Import\XmlDescriptions::eadComponent($node);
        $this->countElements($row);
        $this->importer ??= new \App\Services\Import\DescriptionImporter('en', 'import-as-new');
        $before = count($this->importer->errors());
        $id = $this->importer->setParent($parentId)->importRow($row + ['title' => 'Untitled']);
        foreach (array_slice($this->importer->errors(), $before) as $e) {
            $this->warn('    '.(($row['identifier'] ?? '') ?: ($row['title'] ?? 'record')).": {$e}");
        }
        if ($id && $repoId) {
            DB::table('information_object')->where('id', $id)->update(['repository_id' => $repoId]);
        }

        return $id;
    }

    private function countElements(array $row): void
    {
        foreach (self::ELEMENTS as $name => $cols) {
            foreach ((array) $cols as $col) {
                if (trim(str_replace('|', '', (string) ($row[$col] ?? ''))) !== '') {
                    $this->elementCounts[$name] = ($this->elementCounts[$name] ?? 0) + 1;
                    break;
                }
            }
        }
    }
}
