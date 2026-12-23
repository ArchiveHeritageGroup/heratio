<?php

/**
 * MetadataExportCommand - export descriptions in GLAM standards.
 *
 * Writes one file per record per format through the same serializers the
 * record page, the admin export pages and OAI-PMH use (see render()), so
 * the command's output is the web output. LIDO and BIBFRAME were dropped:
 * LIDO is written per museum object only (LidoExportService, heratio#1829),
 * not for archival descriptions, and the BIBFRAME serializer covers
 * library works, not archival descriptions. The command used to write
 * title-only placeholders for both.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgCore\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetadataExportCommand extends Command
{
    protected $signature = 'ahg:metadata-export
        {--format=all : Export format (ead3, marc21, rico, premis, all)}
        {--slug= : Information object slug}
        {--repository= : Repository slug}
        {--output=/tmp : Output directory}
        {--include-children : Include child descriptions}
        {--include-digital-objects : Include digital object metadata}
        {--include-drafts : Include draft records}
        {--list : List available export formats}';

    protected $description = 'Export metadata in GLAM standards (EAD3, MARC21, RiC-O, PREMIS)';

    protected array $formats = ['ead3', 'marc21', 'rico', 'premis'];

    /** Formats this command used to offer as placeholders, and where to go instead. */
    protected array $withdrawn = [
        'lido' => 'This command does not write LIDO. LIDO is written for museum objects: download one from the object page (Export LIDO, /museum/{slug}/lido). For whole collections use CIDOC-CRM (/admin/metadata-export) or EDM.',
        'bibframe' => 'BIBFRAME export covers library works and lives at /bibframe; archival descriptions have no BIBFRAME serializer.',
    ];

    public function handle(): int
    {
        if ($this->option('list')) {
            foreach ($this->formats as $f) {
                $this->line("  - {$f}");
            }

            return self::SUCCESS;
        }

        $format = (string) $this->option('format');
        $formats = $format === 'all' ? $this->formats : [$format];
        foreach ($formats as $f) {
            if (isset($this->withdrawn[$f])) {
                $this->error("format {$f} is not available: ".$this->withdrawn[$f]);

                return self::FAILURE;
            }
            if (! in_array($f, $this->formats, true)) {
                $this->error("unknown format: {$f}");

                return self::FAILURE;
            }
        }

        $out = rtrim((string) $this->option('output'), '/');
        if (! is_dir($out)) {
            @mkdir($out, 0775, true);
        }

        $rows = $this->collectIos();
        $this->info("exporting {$rows->count()} IOs in [".implode(',', $formats).']');

        $written = 0;
        $perFormat = array_fill_keys($formats, 0);
        foreach ($rows as $r) {
            foreach ($formats as $f) {
                $body = self::render($f, (int) $r->id);
                if ($body === '' || $body === false) {
                    continue;
                }
                $ext = $f === 'rico' ? 'jsonld' : 'xml';
                file_put_contents("{$out}/{$r->id}.{$f}.{$ext}", $body);
                $written++;
                $perFormat[$f]++;
            }
        }
        // One row per format, in the table's real columns (the old insert
        // named columns the table does not have and failed every run).
        if (Schema::hasTable('metadata_export_log')) {
            foreach ($perFormat as $f => $count) {
                DB::table('metadata_export_log')->insert([
                    'format_code' => $f,
                    'resource_type' => 'information_object',
                    'export_count' => $count,
                    'file_path' => $out,
                    'options' => json_encode(array_filter([
                        'slug' => $this->option('slug'), 'repository' => $this->option('repository'),
                        'include_children' => (bool) $this->option('include-children'),
                        'include_drafts' => (bool) $this->option('include-drafts'),
                    ], fn ($v) => $v !== null && $v !== false)),
                    'status' => 'success',
                    'created_at' => now(),
                ]);
            }
        }
        $this->info("written={$written} -> {$out}");

        return self::SUCCESS;
    }

    protected function collectIos(): \Illuminate\Support\Collection
    {
        $q = DB::table('information_object as i')
            ->leftJoin('information_object_i18n as i18n', function ($j) {
                $j->on('i18n.id', '=', 'i.id')->where('i18n.culture', '=', 'en');
            })
            ->select('i.id', 'i.identifier', 'i.repository_id', 'i.lft', 'i.rgt',
                'i18n.title', 'i18n.scope_and_content', 'i18n.extent_and_medium');

        // #1388 - never export a record under a restricted community protocol
        // (also nulls a restricted root below, yielding an empty result).
        \AhgCore\Services\TermProtocolGate::excludeRestrictedRecords($q, 'i.id');
        // --include-drafts was documented but ignored, so drafts always went out.
        $drafts = (bool) $this->option('include-drafts');
        if (! $drafts) {
            app(\AhgCore\Services\DisclosureGate::class)->wherePublished($q, 'i');
        }

        if ($slug = $this->option('slug')) {
            $q->join('slug as s', 's.object_id', '=', 'i.id')->where('s.slug', $slug);
            $base = $q->first();
            if (! $base) {
                return collect();
            }
            if ($this->option('include-children')) {
                $children = DB::table('information_object as i')
                    ->leftJoin('information_object_i18n as i18n', function ($j) {
                        $j->on('i18n.id', '=', 'i.id')->where('i18n.culture', '=', 'en');
                    })
                    ->select('i.id', 'i.identifier', 'i.repository_id', 'i.lft', 'i.rgt',
                        'i18n.title', 'i18n.scope_and_content', 'i18n.extent_and_medium');
                // heratio#1541: closure subquery, not the nested set.
                app(\AhgCore\Services\HierarchyQueryService::class)->scopeDescendants($children, 'information_object', (int) $base->id, 'i.id', true);
                \AhgCore\Services\TermProtocolGate::excludeRestrictedRecords($children, 'i.id'); // #1388
                if (! $drafts) {
                    app(\AhgCore\Services\DisclosureGate::class)->wherePublished($children, 'i');
                }
                return $children->get();
            }

            return collect([$base]);
        }
        if ($repoSlug = $this->option('repository')) {
            $repoId = DB::table('repository as r')->join('slug as s', 's.object_id', '=', 'r.id')
                ->where('s.slug', $repoSlug)->value('r.id');
            $q->where('i.repository_id', $repoId);
        }

        return $q->limit(2000)->get();
    }

    /**
     * One export through the same serializer the web and OAI-PMH side uses,
     * so the command can never drift from them. Returns '' when the serializer
     * has nothing for the record.
     */
    public static function render(string $format, int $id, string $culture = 'en'): string
    {
        $xml = fn (string $body) => $body === '' ? '' : '<?xml version="1.0" encoding="UTF-8"?>'."\n".$body."\n";

        return match ($format) {
            // As oai_ead3; one file per record, so descendants are not nested in.
            'ead3' => $xml((new \AhgMetadataExport\Services\Exporters\Ead3Serializer)->serializeRecord($id, $culture, false)),
            // As the record page MARCXML download.
            'marc21' => $xml((new \AhgMetadataExport\Services\Exporters\MarcxmlSerializer)->serializeRecord($id, $culture)),
            // As the admin PREMIS download (a full document, declaration included).
            'premis' => (new \AhgMetadataExport\Services\Exporters\PremisSerializer)->serializeRecord($id, $culture, false),
            // As the record page RiC-O JSON-LD download.
            'rico' => json_encode((new \AhgRic\Services\RicSerializationService)->serializeRecord($id, ['culture' => $culture]),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
