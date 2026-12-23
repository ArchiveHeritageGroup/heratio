<?php

/**
 * @author    Johan Pieterse <johan@theahg.co.za>
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

namespace AhgDataMigration\SourceMigration;

use AhgCore\Constants\TermId;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgMuseum\Services\MuseumService;
use Illuminate\Support\Facades\DB;

/**
 * heratio#1829: the museum side of ahg:source-migrate. Reads a Dublin Core or
 * LIDO export (MuseumSourceReader), builds the same data-loss register as the
 * archival path, and on commit writes each record as a Draft museum object
 * through MuseumService, with creator events, name access points, subject and
 * place terms, notes and media links.
 *
 * Records are flat: a museum number such as 1987.12/3 is an identifier, not a
 * path, so there is no hierarchy and nothing is synthesised.
 */
class MuseumMigration
{
    private const NOTE_LABEL_MAX = 200;

    public function __construct(
        private readonly SourceMigrationPreflight $preflight = new SourceMigrationPreflight,
        private readonly TransformVocabulary $transforms = new TransformVocabulary,
        private readonly MuseumSourceReader $reader = new MuseumSourceReader,
    ) {}

    /** @return array{register:array,nodes:list<array>,prepared:array<int,array>,authority_types:array} */
    public function analyse(string $file, array $mapping, array $options): array
    {
        $culture = (string) ($options['culture'] ?? app()->getLocale());
        $source = $this->reader->read($file, $mapping['format']);
        $records = $source['records'];
        $blockers = [];
        $refField = $mapping['reference_field'];

        // Which fields carry values, and the fields that share each target.
        $counts = [];
        foreach ($records as $record) {
            foreach ($record as $field => $value) {
                $counts[$field] = ($counts[$field] ?? 0) + 1;
            }
        }
        $byTarget = [];
        foreach ($mapping['fields'] as $name => $field) {
            if (($counts[$name] ?? 0) > 0 && $field['target'] !== null && ! $this->isLink($field['target'])) {
                $byTarget[$field['target']][] = (string) $name;
            }
        }
        $actions = [];
        foreach ($mapping['fields'] as $name => $field) {
            $action = $field['loss'] ?? 'mapped';
            if ($action === 'mapped' && count($byTarget[$field['target']] ?? []) > 1) {
                $action = 'folded';
            }
            $actions[$name] = $action;
        }

        $prepared = [];
        $seen = [];
        $dates = ['with_value' => 0, 'normalised' => 0, 'display_only' => 0];
        $limits = $this->columnLimits();
        foreach ($records as $index => $record) {
            $row = 'Record '.($index + 1);
            $prepared[$index] = $this->prepare($record, $mapping, $actions, $byTarget);
            $ref = $prepared[$index]['ref'];
            if ($ref === '') {
                $blockers[] = ['code' => 'missing_reference', 'ref' => $row, 'detail' => "The record has no {$refField}."];

                continue;
            }
            if (isset($seen[$ref])) {
                $blockers[] = ['code' => 'duplicate_reference', 'ref' => $ref, 'detail' => 'The same identifier appears on more than one record.'];
            }
            $seen[$ref] = true;
            if (($prepared[$index]['date'] ?? null) !== null) {
                $dates['with_value']++;
                $dates[$prepared[$index]['date']['parsed'] ? 'normalised' : 'display_only']++;
            }
            foreach ($prepared[$index]['scalars'] + $prepared[$index]['columns'] as $column => $value) {
                if (isset($limits[$column]) && mb_strlen($value) > $limits[$column]) {
                    $blockers[] = ['code' => 'value_too_long', 'ref' => $ref, 'detail' => "{$column} is ".mb_strlen($value)." characters; the field holds {$limits[$column]}. Map the field to a longer target or a note."];
                }
            }
        }

        $refs = array_keys($seen);
        $this->checkIdentifiersInUse($refs, $blockers);
        $authorityTypes = $this->preflight->planAuthorities($prepared, $culture, $blockers);
        $this->preflight->checkPlacement($options, $blockers);
        $this->preflight->checkAlreadyImported($mapping['source'], $refs, $blockers);

        $excluded = [];
        foreach ($source['event_types'] as $type => $count) {
            $excluded["LIDO {$type} event"] = $count;
        }

        $register = [
            'source' => $mapping['source'],
            'source_sha256' => hash_file('sha256', $file),
            'mapping_sha256' => $mapping['_sha256'],
            'rows_in_file' => count($records),
            'short_rows' => 0,
            'catalogue_rows' => count($records),
            'records_to_create' => count($refs),
            'excluded_record_types' => $excluded,
            'fields' => $this->fieldEntries($source, $counts, $mapping, $actions, $byTarget),
            'synthesised_levels' => [],
            'dates' => $dates,
            'levels' => ['piece' => 0, 'folded' => 0, 'without_level' => 0],
            'open_decisions' => [],
            'blockers' => $blockers,
        ];
        $nodes = [];
        foreach ($prepared as $index => $record) {
            if ($record['ref'] !== '') {
                $nodes[] = ['ref' => $record['ref'], 'parent' => null, 'key' => $index, 'synthesised' => false, 'depth' => 0];
            }
        }

        return ['register' => $register, 'nodes' => $nodes, 'prepared' => $prepared, 'authority_types' => $authorityTypes];
    }

    /** Writes the analysed records. Runs inside the runner's transaction. */
    public function write(int $runId, array $analysis, array $options, SourceMigrationRunner $runner): int
    {
        $culture = (string) ($options['culture'] ?? app()->getLocale());
        $target = (int) ($options['parent_id'] ?? InformationObjectService::ROOT_ID);
        $authorities = new AuthorityResolver($culture, $analysis['authority_types']);
        $museum = new MuseumService($culture);
        $ids = [];

        foreach ($analysis['nodes'] as $node) {
            $record = $analysis['prepared'][$node['key']];
            $data = [
                'parent_id' => $target,
                'identifier' => $record['ref'],
                'repository_id' => $options['repository_id'] ?? null,
                'publication_status_id' => InformationObjectService::STATUS_DRAFT,
            ] + $record['scalars'] + $record['columns'];
            $data['title'] = ($data['title'] ?? '') !== '' ? $data['title'] : $record['ref'];
            if ($record['date'] !== null) {
                $data['creation_date_display'] ??= $record['date']['display'];
                $data['creation_date_earliest'] ??= $record['date']['start'];
                $data['creation_date_latest'] ??= $record['date']['end'];
            }
            $data += array_filter(['creation_date_earliest' => $record['earliest'], 'creation_date_latest' => $record['latest']]);

            $slug = $museum->create($data);
            $id = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
            $ids[] = $id;
            DB::table('ahg_source_migration_record')->insert([
                'run_id' => $runId,
                'ref_hash' => hash('sha256', $record['ref']),
                'ref_no' => $record['ref'],
                'information_object_id' => $id,
                'synthesised' => 0,
            ]);

            foreach ($record['notes'] as $content) {
                $runner->note($id, TermId::NOTE_GENERAL, $content, $culture);
            }
            foreach ($record['media'] as $url) {
                $runner->property($id, 'sourceMediaUrl', $url, $culture);
            }
            $creators = array_map(fn ($n) => $authorities->resolve($n, null), $record['links']['actor_creator'] ?? []);
            if ($creators !== [] || $record['date'] !== null) {
                $first = true;
                foreach ($creators ?: [null] as $actorId) {
                    $runner->event($id, $actorId, $first ? $record['date'] : null, 'keep_both', $culture);
                    $first = false;
                }
            }
            foreach ($record['links']['actor_name'] ?? [] as $name) {
                $runner->relate($id, $authorities->resolve($name, null), $culture);
            }
            foreach (['term_subject' => InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS, 'term_place' => InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS] as $link => $taxonomy) {
                foreach ($record['links'][$link] ?? [] as $name) {
                    $runner->termLink($id, $name, $taxonomy, $culture);
                }
            }
        }

        $runner->assertInClosure($target, $ids);

        return count($ids);
    }

    private function isLink(string $target): bool
    {
        return in_array($target, ['actor_creator', 'actor_name', 'term_subject', 'term_place', 'media_url', 'note_general'], true);
    }

    /**
     * One record's values, final as they will be written. A field whose value is
     * flattened, or folded into a target another field fills first, keeps its
     * source field name as a label, as the register promises.
     */
    private function prepare(array $record, array $mapping, array $actions, array $byTarget): array
    {
        $out = ['ref' => '', 'scalars' => [], 'columns' => [], 'notes' => [], 'media' => [], 'links' => [], 'date' => null, 'earliest' => null, 'latest' => null];
        $parts = [];
        foreach ($mapping['fields'] as $name => $field) {
            $raw = $record[$name] ?? '';
            $target = $field['target'];
            if ($raw === '' || $target === null) {
                continue;
            }
            $values = [];
            foreach (explode(MuseumSourceReader::VALUE_SEPARATOR, $raw) as $one) {
                foreach ((array) $this->transforms->apply($field['transforms'] ?? [], $one) as $v) {
                    if (is_string($v) && trim($v) !== '') {
                        $values[] = trim($v);
                    }
                }
            }
            $values = array_values(array_unique($values));
            if (in_array('first', array_column($field['transforms'] ?? [], 'op'), true)) {
                $values = array_slice($values, 0, 1);
            }
            if ($values === []) {
                continue;
            }
            $label = mb_substr((string) $name, 0, self::NOTE_LABEL_MAX);
            match (true) {
                $target === 'identifier' => $out['ref'] = $out['ref'] !== '' ? $out['ref'] : $values[0],
                $target === 'event_date' => $out['date'] ??= $this->transforms->parseDate($values[0]),
                $target === 'date_earliest' => $out['earliest'] ??= $this->transforms->parseDate($values[0])['start'],
                $target === 'date_latest' => $out['latest'] ??= $this->transforms->parseDate($values[0])['end'],
                $target === 'media_url' => $out['media'] = array_merge($out['media'], array_values(array_filter($values, fn ($u) => preg_match('#^https?://#i', $u)))),
                $target === 'note_general' => $out['notes'] = array_merge($out['notes'], array_map(fn ($v) => "{$label}: {$v}", $values)),
                $this->isLink($target) => $out['links'][$target] = array_values(array_unique(array_merge($out['links'][$target] ?? [], $values))),
                default => $parts[$target][] = [(string) $name, implode('; ', $values)],
            };
        }

        foreach ($parts as $target => $list) {
            $primary = $byTarget[$target][0] ?? null;
            $labelled = fn (string $name) => ($actions[$name] ?? null) === 'flattened'
                || (($actions[$name] ?? null) === 'folded' && $name !== $primary);
            $value = count($list) === 1 && ! $labelled($list[0][0])
                ? $list[0][1]
                : implode("\n", array_map(fn ($p) => $labelled($p[0]) ? "{$p[0]}: {$p[1]}" : $p[1], $list));
            if (str_starts_with($target, 'museum.')) {
                $out['columns'][substr($target, 7)] = $value;
            } else {
                $out['scalars'][$target] = $value;
            }
        }

        return $out;
    }

    private function fieldEntries(array $source, array $counts, array $mapping, array $actions, array $byTarget): array
    {
        $entries = [];
        foreach ($source['fields'] as $name) {
            $field = $mapping['fields'][$name] ?? null;
            if ($field === null) {
                $entries[] = ['field' => $name, 'action' => 'dropped', 'target' => null, 'rows_with_value' => $counts[$name] ?? 0, 'reason' => 'No mapping for this field.'];

                continue;
            }
            $action = $actions[$name];
            $reason = $field['reason'] ?? null;
            if ($action === 'folded' && ! isset($field['loss'])) {
                $reason = 'Shares '.$field['target'].' with '.implode(', ', array_diff($byTarget[$field['target']], [$name])).'; each value keeps its source label.';
            }
            $entries[] = ['field' => $name, 'action' => $action, 'target' => $field['target'], 'rows_with_value' => $counts[$name] ?? 0, 'reason' => $reason];
        }
        foreach ($source['unread'] as $path => $count) {
            $entries[] = ['field' => $path, 'action' => 'dropped', 'target' => null, 'rows_with_value' => $count, 'reason' => 'Not read by the LIDO reader.'];
        }

        return $entries;
    }

    /** An identifier already on a museum object would make two records with one number. */
    private function checkIdentifiersInUse(array $refs, array &$blockers): void
    {
        foreach (array_chunk($refs, 500) as $chunk) {
            $found = DB::table('information_object as io')
                ->join('museum_metadata as m', 'm.object_id', '=', 'io.id')
                ->whereIn('io.identifier', $chunk)
                ->pluck('io.identifier');
            foreach ($found->unique() as $ref) {
                $blockers[] = ['code' => 'identifier_in_use', 'ref' => $ref, 'detail' => 'A museum object already has this identifier.'];
            }
        }
    }

    /** @return array<string,int> character limits of the short columns a mapping may target */
    private function columnLimits(): array
    {
        $limits = [];
        foreach ([['information_object_i18n', MappingFile::MUSEUM_TARGETS], ['museum_metadata', MappingFile::MUSEUM_COLUMNS]] as [$table, $columns]) {
            $rows = DB::table('information_schema.columns')
                ->where('table_schema', DB::getDatabaseName())->where('table_name', $table)
                ->whereIn('column_name', $columns)->where('data_type', 'varchar')
                ->get(['column_name', 'character_maximum_length']);
            foreach ($rows as $row) {
                $row = array_change_key_case((array) $row);
                $limits[$row['column_name']] = (int) $row['character_maximum_length'];
            }
        }

        return $limits;
    }
}
