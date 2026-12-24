<?php

/**
 * LensCatalogue - what a lens reads from Heratio's own tables: the RiC class
 * of an object, whether the current reader may see it, its name, and the
 * relations touching a set of objects (the relation table with its RiC
 * predicate, arrangement, creation and accumulation events, and the holding
 * repository). Nothing here writes.
 *
 * The read check is the one the RiC explorer applies (RicDisclosure:
 * publication, restrictions, agent visibility; staff see all) together with
 * the record page's own read rule (AclService::readableIds), so a lens never
 * shows more than the reader could open.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Lens;

use AhgCore\Services\AclService;
use AhgCore\Support\I18nFallback;
use AhgRic\Support\RicDisclosure;
use Illuminate\Support\Facades\DB;

class LensCatalogue
{
    /** Relations read for one step at most; past it the run is partial. ponytail: page through the rows if a catalogue ever needs more. */
    public const SCANNED = 20000;

    private const CREATION = 111;

    private const ACCUMULATION = 112;

    private const ACTOR_TYPES = [131 => 'rico:CorporateBody', 132 => 'rico:Person', 133 => 'rico:Family'];

    private const CLASSES = ['QubitInformationObject' => 'rico:RecordResource', 'QubitRepository' => 'rico:CorporateBody', 'QubitTerm' => 'rico:Concept',
        'RicActivity' => 'rico:Activity', 'RicPlace' => 'rico:Place', 'RicRule' => 'rico:Rule', 'RicInstantiation' => 'rico:Instantiation',
        'QubitDigitalObject' => 'rico:Instantiation', 'QubitActor' => 'rico:Agent'];

    /** The IRI path segment the identifier resolver answers for each class. */
    public const IRI_TYPES = ['rico:RecordResource' => 'recordset', 'rico:CorporateBody' => 'corporatebody', 'rico:Person' => 'person', 'rico:Family' => 'family',
        'rico:Agent' => 'agent', 'rico:Concept' => 'term', 'rico:Place' => 'place', 'rico:Activity' => 'activity', 'rico:Rule' => 'rule', 'rico:Instantiation' => 'instantiation'];

    /**
     * Of these object ids, those the current reader may see and a lens can name, each with its RiC class. An id
     * the reader may not see is simply absent: never followed, counted or named.
     *
     * @param  int[]  $ids
     * @return array<int, string>
     */
    public function visible(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 1)));
        if ($ids === []) {
            return [];
        }
        $hidden = RicDisclosure::hidden($ids);
        $ids = array_values(array_filter($ids, fn ($id) => ! isset($hidden[$id])));
        $readable = array_flip(AclService::readableIds($ids, auth()->id()));
        $classes = $this->classes(array_keys($readable));
        ksort($classes);

        return $classes;
    }

    /** @param int[] $ids @return array<int, string> */
    private function classes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = DB::table('object as o')->leftJoin('actor as a', 'a.id', '=', 'o.id')->leftJoin('term as t', 't.id', '=', 'o.id')
            ->whereIn('o.id', $ids)->get(['o.id', 'o.class_name', 'a.entity_type_id', 't.taxonomy_id']);
        $out = [];
        foreach ($rows as $r) {
            $class = self::CLASSES[$r->class_name] ?? null;
            if ($r->class_name === 'QubitActor') {
                $class = self::ACTOR_TYPES[(int) $r->entity_type_id] ?? $class;
            } elseif ($r->class_name === 'QubitTerm' && (int) $r->taxonomy_id === 42) {
                $class = 'rico:Place';
            }
            if ($class !== null) {
                $out[(int) $r->id] = $class;
            }
        }

        return $out;
    }

    /** Names in the reader's language, falling back as the record pages do. @param int[] $ids @return array<int, string> */
    public function labels(array $ids): array
    {
        $out = [];
        foreach ([['information_object_i18n', 'title'], ['actor_i18n', 'authorized_form_of_name'], ['term_i18n', 'name'], ['ric_activity_i18n', 'name'],
            ['ric_place_i18n', 'name'], ['ric_rule_i18n', 'title'], ['ric_instantiation_i18n', 'title']] as [$table, $column]) {
            $missing = array_values(array_diff($ids, array_keys($out)));
            if ($missing === []) {
                break;
            }
            foreach (I18nFallback::pluck($table, $missing, $column) as $id => $name) {
                if ($name !== null && $name !== '') {
                    $out[(int) $id] = (string) $name;
                }
            }
        }

        return $out;
    }

    /** @param int[] $ids @return array<int, string> */
    public function slugs(array $ids): array
    {
        return $ids === [] ? [] : DB::table('slug')->whereIn('object_id', $ids)->pluck('slug', 'object_id')->all();
    }

    /** The object id a starting point names: an id, a slug or an IRI of this catalogue. */
    public function resolve(string $given): ?int
    {
        $given = trim($given);
        if (preg_match('~^https?://\S+/(\d+)$~', $given, $m)) {
            return (int) $m[1];
        }
        if (ctype_digit($given)) {
            return (int) $given;
        }
        $id = DB::table('slug')->where('slug', $given)->value('object_id');

        return $id ? (int) $id : null;
    }

    /** The IRI a lens keeps for an object of this class. */
    public function iri(int $id, string $class): string
    {
        return LensDefinition::catalogue().'/'.(self::IRI_TYPES[$class] ?? 'record').'/'.$id;
    }

    /**
     * Every relation touching these objects, each as subject, predicate, object (prefixed), its inverse, and what
     * kind of assertion it is. The second value is true when more were found than one step may read.
     *
     * @param  int[]  $ids
     * @return array{0: list<array{id: string, s: int, p: string, o: int, inv: string, kind: string, status: string}>, 1: bool}
     */
    public function relations(array $ids): array
    {
        $found = [...$this->tableRelations($ids), ...$this->arrangement($ids), ...$this->events($ids), ...$this->holders($ids)];
        $over = count($found) > self::SCANNED;

        return [array_slice($found, 0, self::SCANNED), $over];
    }

    private function edge(string $id, int $s, string $p, int $o, string $inv, ?string $certainty = null): array
    {
        $kind = match (true) {
            $certainty === null, $certainty === '', in_array($certainty, ['certain', 'documented'], true) => 'documented',
            in_array($certainty, ['unknown', 'uncertain'], true) => 'unknown',
            default => 'inferred',
        };

        // Catalogue relations are entered by staff and carry no review of their own, so they count as accepted.
        return ['id' => $id, 's' => $s, 'p' => $p, 'o' => $o, 'inv' => $inv, 'kind' => $kind, 'status' => 'accepted'];
    }

    private function tableRelations(array $ids): array
    {
        $rows = DB::table('relation as r')->join('ric_relation_meta as m', 'm.relation_id', '=', 'r.id')
            ->where(fn ($q) => $q->whereIn('r.subject_id', $ids)->orWhereIn('r.object_id', $ids))
            ->orderBy('r.id')->limit(self::SCANNED + 1)
            ->get(['r.id', 'r.subject_id', 'r.object_id', 'm.rico_predicate', 'm.inverse_predicate', 'm.certainty']);

        return $rows->map(fn ($r) => $this->edge('relation:'.$r->id, (int) $r->subject_id, $r->rico_predicate, (int) $r->object_id,
            $r->inverse_predicate ?: $r->rico_predicate, $r->certainty))->all();
    }

    /** A unit is included in its parent; the root of the tree is no unit. */
    private function arrangement(array $ids): array
    {
        $rows = DB::table('information_object')->where(fn ($q) => $q->whereIn('parent_id', $ids)->orWhereIn('id', $ids))
            ->where('parent_id', '>', 1)->orderBy('id')->limit(self::SCANNED + 1)->get(['id', 'parent_id']);

        return $rows->map(fn ($r) => $this->edge('included:'.$r->id, (int) $r->id, 'rico:isOrWasIncludedIn', (int) $r->parent_id, 'rico:includesOrIncluded'))->all();
    }

    private function events(array $ids): array
    {
        $rows = DB::table('event')->whereIn('type_id', [self::CREATION, self::ACCUMULATION])->whereNotNull('actor_id')->whereNotNull('object_id')
            ->where(fn ($q) => $q->whereIn('object_id', $ids)->orWhereIn('actor_id', $ids))
            ->orderBy('id')->limit(self::SCANNED + 1)->get(['id', 'type_id', 'object_id', 'actor_id']);

        return $rows->map(fn ($r) => (int) $r->type_id === self::CREATION
            ? $this->edge('event:'.$r->id, (int) $r->object_id, 'rico:hasCreator', (int) $r->actor_id, 'rico:isCreatorOf')
            : $this->edge('event:'.$r->id, (int) $r->object_id, 'rico:hasAccumulator', (int) $r->actor_id, 'rico:isAccumulatorOf'))->all();
    }

    private function holders(array $ids): array
    {
        $rows = DB::table('information_object')->whereNotNull('repository_id')
            ->where(fn ($q) => $q->whereIn('id', $ids)->orWhereIn('repository_id', $ids))
            ->orderBy('id')->limit(self::SCANNED + 1)->get(['id', 'repository_id']);

        return $rows->map(fn ($r) => $this->edge('holder:'.$r->id, (int) $r->id, 'rico:hasOrHadHolder', (int) $r->repository_id, 'rico:isOrWasHolderOf'))->all();
    }
}
