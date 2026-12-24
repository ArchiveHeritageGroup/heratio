<?php

/**
 * LensService - contextual lenses kept and run (heratio#1798): a lens and its
 * numbered revisions, each run of the current revision under the reader's own
 * rights, and the result each run keeps under its own identifier. A result
 * keeps object ids and relations only; each time it is shown it is checked
 * again against the rights of whoever is looking, so a record restricted
 * since the run drops out, and with it anything reached only through it.
 * Sharing a result gives nobody access to a record. Nothing here writes to a
 * description.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Lens;

use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LensService
{
    public function __construct(private LensCatalogue $catalogue) {}

    /** Keep a new lens from a checked definition; returns its id. */
    public function create(LensDefinition $definition, ?string $preset = null): int
    {
        return DB::transaction(function () use ($definition, $preset) {
            $id = (int) DB::table('ric_lens')->insertGetId(['title' => $definition->data['title'], 'purpose' => $definition->data['purpose'] ?: null,
                'preset' => $preset, 'current_revision' => 1, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            $this->keepRevision($id, 1, $definition);

            return $id;
        });
    }

    /** A new numbered revision; the earlier ones, and the results run from them, stay as they were. */
    public function revise(object $lens, LensDefinition $definition): int
    {
        return DB::transaction(function () use ($lens, $definition) {
            $number = (int) DB::table('ric_lens_revision')->where('lens_id', $lens->id)->lockForUpdate()->max('number') + 1;
            $this->keepRevision($lens->id, $number, $definition);
            DB::table('ric_lens')->where('id', $lens->id)->update(['title' => $definition->data['title'], 'purpose' => $definition->data['purpose'] ?: null,
                'current_revision' => $number, 'updated_at' => now()]);

            return $number;
        });
    }

    private function keepRevision(int $lensId, int $number, LensDefinition $definition): void
    {
        DB::table('ric_lens_revision')->insert(['lens_id' => $lensId, 'number' => $number, 'definition' => json_encode($definition->data, JSON_UNESCAPED_SLASHES),
            'created_by' => auth()->id(), 'created_at' => now()]);
    }

    public function lens(int $id): ?object
    {
        return DB::table('ric_lens')->where('id', $id)->first();
    }

    public function revision(int $lensId, ?int $number = null): ?object
    {
        return DB::table('ric_lens_revision')->where('lens_id', $lensId)->when($number, fn ($q) => $q->where('number', $number), fn ($q) => $q->orderByDesc('number'))->first();
    }

    /** The lens's maker, or an administrator, may change and run it and see its runs. */
    public function mayManage(object $lens): bool
    {
        $user = auth()->user();

        return $user !== null && ((int) $lens->created_by === (int) $user->id || AclService::isAdministrator($user));
    }

    /** Lenses this user may manage, newest first. */
    public function mine()
    {
        $user = auth()->user();

        return DB::table('ric_lens')->when(! AclService::isAdministrator($user), fn ($q) => $q->where('created_by', $user->id))
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(50);
    }

    /** Run the current revision under the current reader's rights and keep the result; returns its identifier. */
    public function run(object $lens): string
    {
        $revision = $this->revision($lens->id);
        $definition = LensDefinition::kept(json_decode($revision->definition, true));
        $started = now();
        $t = (new LensTraversal($this->catalogue))->run($definition);
        $result = ['nodes' => array_values($t->nodes), 'edges' => array_values($t->edges)];
        $json = json_encode($result, JSON_UNESCAPED_SLASHES);
        $uuid = (string) Str::uuid();
        DB::table('ric_lens_run')->insert(['uuid' => $uuid, 'lens_id' => $lens->id, 'revision_id' => $revision->id, 'revision_number' => $revision->number,
            'user_id' => auth()->id(), 'status' => $t->stopped === null ? 'complete' : 'partial', 'stopped' => $t->stopped,
            'limits' => json_encode($definition->limits()), 'result' => $json, 'sha256' => hash('sha256', $json),
            'node_count' => count($result['nodes']), 'edge_count' => count($result['edges']),
            'started_at' => $started, 'finished_at' => now(), 'created_at' => now()]);

        return $uuid;
    }

    public function runs(int $lensId)
    {
        return DB::table('ric_lens_run')->where('lens_id', $lensId)->orderByDesc('id')->limit(50)
            ->get(['uuid', 'revision_number', 'status', 'stopped', 'user_id', 'finished_at']);
    }

    public function findRun(string $uuid): ?object
    {
        return DB::table('ric_lens_run')->where('uuid', $uuid)->first();
    }

    /**
     * A kept result as the current reader may see it: entities they may not see are dropped with every relation
     * touching them, then anything no longer reached from a starting point they may see. Names and links are
     * looked up now.
     *
     * @return array{nodes: list<array>, edges: list<array>}
     */
    public function present(object $run): array
    {
        $result = json_decode($run->result, true) ?: ['nodes' => [], 'edges' => []];
        $visible = $this->catalogue->visible(array_column($result['nodes'], 'id'));
        $nodes = array_values(array_filter($result['nodes'], fn ($n) => isset($visible[$n['id']])));
        $edges = array_values(array_filter($result['edges'], fn ($e) => isset($visible[$e['subject']], $visible[$e['object']])));

        $reached = $this->reached($nodes, $edges);
        $nodes = array_values(array_filter($nodes, fn ($n) => isset($reached[$n['id']])));
        $edges = array_values(array_filter($edges, fn ($e) => isset($reached[$e['subject']], $reached[$e['object']])));

        $ids = array_column($nodes, 'id');
        $labels = $this->catalogue->labels($ids);
        $slugs = $this->catalogue->slugs($ids);
        foreach ($nodes as &$n) {
            $n['class'] = $visible[$n['id']];
            $n['label'] = $labels[$n['id']] ?? __('Untitled').' #'.$n['id'];
            $n['slug'] = $slugs[$n['id']] ?? null;
            $n['iri'] = $this->catalogue->iri($n['id'], $n['class']);
        }
        unset($n);
        foreach ($edges as &$e) {
            $e['subject_label'] = $labels[$e['subject']] ?? '#'.$e['subject'];
            $e['object_label'] = $labels[$e['object']] ?? '#'.$e['object'];
        }
        unset($e);

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /** The ids connected to a starting point through these relations, either way. @return array<int, true> */
    private function reached(array $nodes, array $edges): array
    {
        $next = [];
        foreach ($edges as $e) {
            $next[$e['subject']][] = $e['object'];
            $next[$e['object']][] = $e['subject'];
        }
        $queue = array_column(array_filter($nodes, fn ($n) => $n['depth'] === 0), 'id');
        $reached = array_fill_keys($queue, true);
        while ($queue !== []) {
            foreach ($next[array_shift($queue)] ?? [] as $to) {
                if (! isset($reached[$to])) {
                    $reached[$to] = true;
                    $queue[] = $to;
                }
            }
        }

        return $reached;
    }

    /** The lens definition a form sends, in the exchange form, ready to be checked. */
    public function fromForm(array $in): array
    {
        $seeds = [];
        $unresolved = [];
        foreach (preg_split('/\R/', (string) ($in['seeds'] ?? '')) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $id = $this->catalogue->resolve($line);
            $class = $id ? ($this->catalogue->visible([$id])[$id] ?? null) : null;
            // Not found and not visible read the same, so the form says nothing about a record the reader may not see.
            $class === null ? $unresolved[] = trim($line) : $seeds[] = $this->catalogue->iri($id, $class);
        }
        if ($unresolved !== []) {
            throw new LensError(__('Heratio cannot find this starting point: :given', ['given' => mb_substr($unresolved[0], 0, 200)]));
        }
        $limits = array_map('intval', array_filter((array) ($in['limits'] ?? []), fn ($v) => $v !== null && $v !== ''));

        return ['schemaVersion' => LensDefinition::VERSION, 'title' => (string) ($in['title'] ?? ''), 'purpose' => (string) ($in['purpose'] ?? ''),
            'seeds' => array_values(array_unique($seeds)), 'predicates' => array_values((array) ($in['predicates'] ?? [])),
            'direction' => (string) ($in['direction'] ?? ''), 'depth' => (int) ($in['depth'] ?? 0),
            'entityTypes' => array_values((array) ($in['entityTypes'] ?? [])), 'assertionKinds' => array_values((array) ($in['assertionKinds'] ?? [])),
            'reviewStatuses' => array_values((array) ($in['reviewStatuses'] ?? [])), 'limits' => $limits];
    }
}
