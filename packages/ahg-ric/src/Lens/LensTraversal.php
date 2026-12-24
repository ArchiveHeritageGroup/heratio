<?php

/**
 * LensTraversal - following the relations a lens names (heratio#1798; OpenRiC
 * CDKR Document 02, section 4): breadth first from its starting points, each
 * entity expanded once at its least depth, in a stable order, so the same
 * catalogue gives the same result. The read check runs before a relation or
 * entity is admitted: what the reader may not see is never walked through,
 * counted or named. Past a limit it stops and says which one.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Lens;

class LensTraversal
{
    /** @var array<int, array{id: int, class: string, depth: int, parent: ?int}> in the order reached */
    public array $nodes = [];

    /** @var array<string, array{id: string, subject: int, predicate: string, object: int, kind: string, status: string}> */
    public array $edges = [];

    /** The limit that stopped it (nodes, edges or seconds), or null when it followed everything it was asked to. */
    public ?string $stopped = null;

    private array $limits;

    private float $until;

    public function __construct(private LensCatalogue $catalogue) {}

    public function run(LensDefinition $lens): self
    {
        $this->limits = $lens->limits();
        $this->until = microtime(true) + $this->limits['seconds'];
        $seeds = $lens->seedIds();
        sort($seeds);
        $visible = $this->catalogue->visible($seeds);
        foreach ($seeds as $id) {
            if (! isset($visible[$id]) || ! $lens->selects($visible[$id])) {
                continue;
            }
            if (count($this->nodes) >= $this->limits['nodes']) {
                $this->stopped = 'nodes';
                break;
            }
            $this->nodes[$id] = ['id' => $id, 'class' => $visible[$id], 'depth' => 0, 'parent' => null];
        }

        $frontier = array_keys($this->nodes);
        for ($depth = 1; $depth <= $lens->data['depth'] && $frontier !== []; $depth++) {
            if (microtime(true) > $this->until) {
                $this->stopped = 'seconds';
                break;
            }
            [$next, $halt] = $this->step($lens, $frontier, $depth);
            $this->nodes += $next;
            $frontier = array_keys($next);
            if ($halt) {
                break;
            }
        }

        return $this;
    }

    /** One step out from the frontier: the entities it admits, and whether a limit ended the run. */
    private function step(LensDefinition $lens, array $frontier, int $depth): array
    {
        [$relations, $over] = $this->catalogue->relations($frontier);
        if ($over) {
            $this->stopped ??= 'edges';
        }
        $steps = $this->candidates($lens, $relations, array_flip($frontier));
        $far = [];
        foreach ($steps as $list) {
            foreach ($list as $s) {
                $far[] = $s['to'];
            }
        }
        $visible = $this->catalogue->visible($far);

        $next = [];
        foreach ($frontier as $from) {
            $list = $steps[$from] ?? [];
            usort($list, fn ($a, $b) => [$a['edge']['p'], $a['to'], $a['edge']['id']] <=> [$b['edge']['p'], $b['to'], $b['edge']['id']]);
            foreach ($list as $s) {
                $to = $s['to'];
                $e = $s['edge'];
                // Not seen by the reader, or not a type the lens keeps: not followed, counted or named.
                if (! isset($visible[$to]) || ! $lens->selects($visible[$to]) || isset($this->edges[$e['id']])) {
                    continue;
                }
                if (count($this->edges) >= $this->limits['edges']) {
                    $this->stopped = 'edges';

                    return [$next, true];
                }
                if (! isset($this->nodes[$to]) && ! isset($next[$to])) {
                    if (count($this->nodes) + count($next) >= $this->limits['nodes']) {
                        $this->stopped ??= 'nodes';

                        continue;
                    }
                    $next[$to] = ['id' => $to, 'class' => $visible[$to], 'depth' => $depth, 'parent' => $from];
                }
                $this->edges[$e['id']] = ['id' => $e['id'], 'subject' => $e['s'], 'predicate' => LensDefinition::iri($e['p']), 'object' => $e['o'],
                    'kind' => $e['kind'], 'status' => $e['status']];
            }
        }

        return [$next, false];
    }

    /**
     * The relations the lens follows from each frontier entity, that way, with an assertion kind and review status
     * it counts.
     *
     * @return array<int, list<array{edge: array, to: int}>>
     */
    private function candidates(LensDefinition $lens, array $relations, array $here): array
    {
        $follow = array_flip(array_map([LensDefinition::class, 'prefixed'], $lens->data['predicates']));
        $direction = $lens->data['direction'];
        $steps = [];
        foreach ($relations as $e) {
            if ($e['s'] === $e['o'] || ! in_array($e['kind'], $lens->data['assertionKinds'], true) || ! in_array($e['status'], $lens->data['reviewStatuses'], true)) {
                continue;
            }
            foreach ([[$e['s'], $e['o']], [$e['o'], $e['s']]] as [$from, $to]) {
                if (! isset($here[$from])) {
                    continue;
                }
                $isSubject = $from === $e['s'];
                // Reading from $from: as it reads when it is the subject of the predicate followed, or the object of its inverse.
                $outward = ($isSubject && isset($follow[$e['p']])) || (! $isSubject && isset($follow[$e['inv']]));
                $inward = (! $isSubject && isset($follow[$e['p']])) || ($isSubject && isset($follow[$e['inv']]));
                if (match ($direction) { 'out' => $outward, 'in' => $inward, default => $outward || $inward }) {
                    $steps[$from][] = ['edge' => $e, 'to' => $to];
                }
            }
        }

        return $steps;
    }
}
