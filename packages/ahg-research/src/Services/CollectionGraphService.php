<?php

/**
 * Heratio - relation graph of a research collection (heratio#1791).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgResearch\Services;

use AhgCore\Services\AclService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\MediaProtection;
use AhgCore\Services\TermProtocolGate;
use AhgInformationObjectManage\Services\InformationObjectService;
use Illuminate\Support\Facades\DB;

/**
 * Builds the relations that already exist in the catalogue between the records
 * of a research collection (evidence set): the records, the authority records,
 * subjects, places and genres linked to them, and the records they relate to.
 *
 * Edges come from the generic relation table (labelled with the RiC predicate
 * where ric_relation_meta has one, else the relation type term), creation and
 * other events, subject / place / genre access points and the parent record.
 * Edge types are keyed and labelled from the taxonomies the data uses, so no
 * list of types is kept here.
 *
 * Access: every record node, set member or neighbour, must pass the same tests
 * as viewing the record: published (or the viewer is staff), no community
 * protocol, ICIP or rights (ODRL) restriction for this viewer. Authority records
 * and terms pass their protocol gates. An edge is drawn only when both of its
 * ends are visible, so a hidden record never shows up as an unlabelled link.
 */
class CollectionGraphService
{
    /** Nodes drawn before the graph is cut; the viewer expands from there. */
    public const NODE_CAP = 300;

    /** Neighbours added by one Expand. */
    public const EXPAND_CAP = 50;

    private const ACCESS_POINT_TAXONOMIES = [
        InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS,
        InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS,
        InformationObjectService::TAXONOMY_GENRE_ACCESS_POINTS,
    ];

    private array $nodes = [];

    private array $edges = [];

    private array $edgeTypes = [];

    private array $visibleRecord = [];

    private bool $truncated = false;

    private int $hidden = 0;

    private string $culture;

    public function __construct(private readonly ?int $userId = null, private readonly ?int $researcherId = null, ?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    /**
     * @param  list<int>  $recordIds  the collection's records
     * @param  list<string>  $types  edge type keys to keep (empty = all)
     * @return array{nodes:list<array>,edges:list<array>,edge_types:array<string,string>,truncated:bool,hidden_records:int}
     */
    public function build(array $recordIds, array $types = [], bool $assertions = false, int $cap = self::NODE_CAP): array
    {
        $set = [];
        foreach (array_unique(array_map('intval', $recordIds)) as $id) {
            if ($this->recordVisible($id)) {
                $set[] = $id;
            } else {
                $this->hidden++;
            }
        }
        foreach ($set as $id) {
            $this->addRecord($id, true);
        }
        foreach ($set as $id) {
            $this->neighbours('io', $id, $cap);
        }
        if ($assertions) {
            $this->assertionLayer($set, $cap);
        }

        return $this->result($types);
    }

    /** The neighbours of one node, for progressive expansion. */
    public function expand(string $nodeKey, array $types = []): array
    {
        [$kind, $id] = array_pad(explode(':', $nodeKey, 2), 2, '0');
        $id = (int) $id;
        $ok = match ($kind) {
            'io' => $this->recordVisible($id),
            'actor' => DB::table('actor')->where('id', $id)->exists() && TermProtocolGate::allowsObject($id, 'actor'),
            'term' => DB::table('term')->where('id', $id)->exists() && TermProtocolGate::allowsTerm($id),
            default => false,
        };
        if ($ok) {
            match ($kind) {
                'io' => $this->addRecord($id, false),
                'actor' => $this->addActor($id),
                'term' => $this->addTerm($id),
            };
            $this->neighbours($kind, $id, count($this->nodes) + self::EXPAND_CAP);
        }

        return $this->result($types);
    }

    /** GraphML of a built graph (nodes, edges, their labels and types). */
    public static function graphml(array $graph, string $title): string
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $root = $doc->appendChild($doc->createElementNS('http://graphml.graphdrawing.org/xmlns', 'graphml'));
        foreach ([['label', 'node'], ['type', 'node'], ['in_set', 'node'], ['url', 'node'], ['label', 'edge'], ['type', 'edge'], ['layer', 'edge']] as [$name, $for]) {
            $key = $root->appendChild($doc->createElement('key'));
            $key->setAttribute('id', "{$for}_{$name}");
            $key->setAttribute('for', $for);
            $key->setAttribute('attr.name', $name);
            $key->setAttribute('attr.type', $name === 'in_set' ? 'boolean' : 'string');
        }
        $g = $root->appendChild($doc->createElement('graph'));
        $g->setAttribute('id', $title);
        $g->setAttribute('edgedefault', 'directed');
        $data = function (\DOMElement $el, string $key, string $value) use ($doc) {
            $d = $el->appendChild($doc->createElement('data'));
            $d->setAttribute('key', $key);
            $d->appendChild($doc->createTextNode($value));
        };
        foreach ($graph['nodes'] as $n) {
            $el = $g->appendChild($doc->createElement('node'));
            $el->setAttribute('id', $n['id']);
            $data($el, 'node_label', (string) $n['label']);
            $data($el, 'node_type', (string) $n['type']);
            $data($el, 'node_in_set', $n['in_set'] ? 'true' : 'false');
            $data($el, 'node_url', (string) ($n['url'] ?? ''));
        }
        foreach ($graph['edges'] as $i => $e) {
            $el = $g->appendChild($doc->createElement('edge'));
            $el->setAttribute('id', 'e'.$i);
            $el->setAttribute('source', $e['source']);
            $el->setAttribute('target', $e['target']);
            $data($el, 'edge_label', (string) $e['label']);
            $data($el, 'edge_type', (string) $e['type']);
            $data($el, 'edge_layer', (string) $e['layer']);
        }

        return (string) $doc->saveXML();
    }

    /** May this viewer see this record? The tests of the record page, without side effects. */
    public function recordVisible(int $id): bool
    {
        if (isset($this->visibleRecord[$id])) {
            return $this->visibleRecord[$id];
        }
        $ok = $id > 1 && DB::table('information_object')->where('id', $id)->exists()
            && (MediaProtection::isStaff() || DisclosureGate::isPublished($id))
            && TermProtocolGate::allowsRecord($id)
            && $this->icipAllows($id)
            && $this->odrlAllows($id);

        return $this->visibleRecord[$id] = $ok;
    }

    private function icipAllows(int $id): bool
    {
        if (! class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            return true;
        }
        $decision = app(\AhgIcip\Services\IcipAccessService::class)->check($id, $this->userId);

        return ($decision['allowed'] ?? true) || ($this->userId && AclService::hasPermission($this->userId, 'update', $id));
    }

    private function odrlAllows(int $id): bool
    {
        if ($this->userId && DB::table('acl_user_group')->where('user_id', $this->userId)->where('group_id', 100)->exists()) {
            return true; // administrators bypass rights policies, as OdrlPolicyMiddleware does
        }

        return app(OdrlService::class)->isPermitted('information_object', $id, $this->researcherId, 'use');
    }

    private function neighbours(string $kind, int $id, int $cap): void
    {
        $self = "{$kind}:{$id}";
        // Relation table, both directions.
        $rels = DB::table('relation as r')
            ->leftJoin('ric_relation_meta as m', 'm.relation_id', '=', 'r.id')
            ->where(fn ($q) => $q->where('r.subject_id', $id)->orWhere('r.object_id', $id))
            ->limit(500)->get(['r.subject_id', 'r.object_id', 'r.type_id', 'm.rico_predicate']);
        foreach ($rels as $r) {
            $other = (int) ($r->subject_id == $id ? $r->object_id : $r->subject_id);
            $otherKey = $this->addAny($other, $cap);
            if ($otherKey === null) {
                continue;
            }
            $label = $r->rico_predicate ? preg_replace('/^rico:/', '', $r->rico_predicate) : $this->termName((int) $r->type_id);
            [$from, $to] = $r->subject_id == $id ? [$self, $otherKey] : [$otherKey, $self];
            $this->edge($from, $to, 'relation:'.$r->type_id, $label ?: __('related'), $this->termName((int) $r->type_id) ?: __('Relation'));
        }

        if ($kind === 'io') {
            // Events with an actor (creation and other event types).
            foreach (DB::table('event')->where('object_id', $id)->whereNotNull('actor_id')->limit(200)->get(['actor_id', 'type_id']) as $e) {
                if (($key = $this->addActorIfAllowed((int) $e->actor_id, $cap)) !== null) {
                    $label = $this->termName((int) $e->type_id) ?: __('Event');
                    $this->edge($key, "io:{$id}", 'event:'.$e->type_id, $label, $label);
                }
            }
            // Access points.
            $terms = DB::table('object_term_relation as otr')->join('term as t', 't.id', '=', 'otr.term_id')
                ->where('otr.object_id', $id)->whereIn('t.taxonomy_id', self::ACCESS_POINT_TAXONOMIES)
                ->limit(200)->get(['t.id', 't.taxonomy_id']);
            foreach ($terms as $t) {
                if (($key = $this->addTermIfAllowed((int) $t->id, $cap)) !== null) {
                    $label = $this->taxonomyName((int) $t->taxonomy_id);
                    $this->edge("io:{$id}", $key, 'term:'.$t->taxonomy_id, $label, $label);
                }
            }
            // Parent record.
            $parent = (int) DB::table('information_object')->where('id', $id)->value('parent_id');
            if ($parent > InformationObjectService::ROOT_ID && $this->recordVisible($parent) && $this->addRecord($parent, false, $cap)) {
                $this->edge("io:{$id}", "io:{$parent}", 'parent', __('part of'), __('Part of'));
            }
        } else {
            // From an authority record or term to the records that use it.
            $records = $kind === 'actor'
                ? DB::table('event')->where('actor_id', $id)->limit(self::EXPAND_CAP)->get(['object_id', 'type_id'])
                : DB::table('object_term_relation')->where('term_id', $id)->limit(self::EXPAND_CAP)->get(['object_id']);
            foreach ($records as $row) {
                $rid = (int) $row->object_id;
                if ($this->recordVisible($rid) && $this->addRecord($rid, false, $cap)) {
                    if ($kind === 'actor') {
                        $label = $this->termName((int) $row->type_id) ?: __('Event');
                        $this->edge("actor:{$id}", "io:{$rid}", 'event:'.$row->type_id, $label, $label);
                    } else {
                        $tax = (int) DB::table('term')->where('id', $id)->value('taxonomy_id');
                        $label = $this->taxonomyName($tax);
                        $this->edge("io:{$rid}", "term:{$id}", 'term:'.$tax, $label, $label);
                    }
                }
            }
        }
    }

    /** The researcher's own assertions about the set's records, drawn as a separate layer. */
    private function assertionLayer(array $set, int $cap): void
    {
        if (! $this->researcherId || $set === []) {
            return;
        }
        $rows = DB::table('research_assertion')->where('researcher_id', $this->researcherId)
            ->where('subject_type', 'information_object')->whereIn('subject_id', $set)->limit(500)->get();
        foreach ($rows as $a) {
            $target = null;
            if ($a->object_type === 'information_object' && $a->object_id && $this->recordVisible((int) $a->object_id)) {
                $target = $this->addRecord((int) $a->object_id, false, $cap) ? "io:{$a->object_id}" : null;
            } elseif ($a->object_type === 'actor' && $a->object_id) {
                $target = $this->addActorIfAllowed((int) $a->object_id, $cap);
            } elseif (trim((string) ($a->object_label ?? $a->object_value ?? '')) !== '') {
                $target = "claim:{$a->id}";
                $this->nodes[$target] ??= ['id' => $target, 'label' => (string) ($a->object_label ?: $a->object_value), 'type' => 'claim', 'type_label' => __('My assertion'), 'in_set' => false, 'url' => null, 'expandable' => false];
            }
            if ($target !== null) {
                $this->edge("io:{$a->subject_id}", $target, 'assertion', (string) ($a->predicate ?: __('asserted')), __('My assertions'), 'assertion');
            }
        }
    }

    private function addAny(int $objectId, int $cap): ?string
    {
        $class = (string) DB::table('object')->where('id', $objectId)->value('class_name');
        if ($class === 'QubitInformationObject') {
            return $this->recordVisible($objectId) && $this->addRecord($objectId, false, $cap) ? "io:{$objectId}" : null;
        }
        if (DB::table('actor')->where('id', $objectId)->exists()) {
            return $this->addActorIfAllowed($objectId, $cap);
        }
        if ($class === 'QubitTerm') {
            return $this->addTermIfAllowed($objectId, $cap);
        }

        return null; // other object kinds (events, functions, rights) are not drawn
    }

    private function addRecord(int $id, bool $inSet, int $cap = PHP_INT_MAX): bool
    {
        $key = "io:{$id}";
        if (isset($this->nodes[$key])) {
            $this->nodes[$key]['in_set'] = $this->nodes[$key]['in_set'] || $inSet;

            return true;
        }
        if (! $inSet && count($this->nodes) >= $cap) {
            $this->truncated = true;

            return false;
        }
        $title = $this->i18n('information_object_i18n', 'title', $id);
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        $this->nodes[$key] = [
            'id' => $key, 'label' => $title ?: (string) (DB::table('information_object')->where('id', $id)->value('identifier') ?: '#'.$id),
            'type' => 'record', 'type_label' => __('Record'), 'in_set' => $inSet,
            'url' => $slug ? url('/'.$slug) : null, 'expandable' => true,
        ];

        return true;
    }

    private function addActorIfAllowed(int $id, int $cap): ?string
    {
        if (! TermProtocolGate::allowsObject($id, 'actor')) {
            return null;
        }
        if (! isset($this->nodes["actor:{$id}"]) && count($this->nodes) >= $cap) {
            $this->truncated = true;

            return null;
        }

        return $this->addActor($id);
    }

    private function addActor(int $id): string
    {
        $key = "actor:{$id}";
        if (! isset($this->nodes[$key])) {
            $entity = (int) DB::table('actor')->where('id', $id)->value('entity_type_id');
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            $this->nodes[$key] = [
                'id' => $key, 'label' => $this->i18n('actor_i18n', 'authorized_form_of_name', $id) ?: '#'.$id,
                'type' => 'actor', 'type_label' => ($entity ? $this->termName($entity) : null) ?: __('Authority record'),
                'in_set' => false, 'url' => $slug ? url('/actor/'.$slug) : null, 'expandable' => true,
            ];
        }

        return $key;
    }

    private function addTermIfAllowed(int $id, int $cap): ?string
    {
        if (! TermProtocolGate::allowsTerm($id)) {
            return null;
        }
        if (! isset($this->nodes["term:{$id}"]) && count($this->nodes) >= $cap) {
            $this->truncated = true;

            return null;
        }

        return $this->addTerm($id);
    }

    private function addTerm(int $id): string
    {
        $key = "term:{$id}";
        if (! isset($this->nodes[$key])) {
            $tax = (int) DB::table('term')->where('id', $id)->value('taxonomy_id');
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            $this->nodes[$key] = [
                'id' => $key, 'label' => $this->termName($id) ?: '#'.$id,
                'type' => 'term-'.$tax, 'type_label' => $this->taxonomyName($tax),
                'in_set' => false, 'url' => $slug ? url('/term/'.$slug) : null, 'expandable' => true,
            ];
        }

        return $key;
    }

    private function edge(string $source, string $target, string $type, string $label, string $typeLabel, string $layer = 'catalogue'): void
    {
        if ($source === $target || ! isset($this->nodes[$source], $this->nodes[$target])) {
            return;
        }
        $this->edgeTypes[$type] ??= $typeLabel;
        $this->edges["{$source}|{$target}|{$type}"] = ['source' => $source, 'target' => $target, 'type' => $type, 'label' => $label, 'layer' => $layer];
    }

    private function result(array $types): array
    {
        $edges = array_values(array_filter($this->edges, fn ($e) => $types === [] || in_array($e['type'], $types, true)));
        asort($this->edgeTypes);

        return [
            'nodes' => array_values($this->nodes),
            'edges' => $edges,
            'edge_types' => $this->edgeTypes,
            'truncated' => $this->truncated,
            'hidden_records' => $this->hidden,
        ];
    }

    private array $names = [];

    private function i18n(string $table, string $column, int $id): ?string
    {
        $rows = DB::table($table)->where('id', $id)->whereNotNull($column)->where($column, '!=', '')->pluck($column, 'culture');

        return $rows[$this->culture] ?? $rows['en'] ?? $rows->first();
    }

    private function termName(int $id): ?string
    {
        return $this->names["t{$id}"] ??= $this->i18n('term_i18n', 'name', $id);
    }

    private function taxonomyName(int $id): string
    {
        return $this->names["x{$id}"] ??= ($this->i18n('taxonomy_i18n', 'name', $id) ?: __('Term'));
    }
}
