<?php

/**
 * LensDefinition - a contextual lens's definition (heratio#1798; OpenRiC CDKR
 * Document 02, section 3): where it starts, which relation types it follows
 * and which way, how far, which entity types it keeps and which assertions
 * count. The field names are the CDKR exchange subset RelaRiC uses
 * (schemaVersion "1"), so a lens can move between the two. An unknown field,
 * relation type, entity type or term is refused, never ignored.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Lens;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LensDefinition
{
    public const VERSION = '1';

    public const RICO = 'https://www.ica.org/standards/RiC/ontology#';

    private const FIELDS = ['schemaVersion', 'id', 'revision', 'creator', 'title', 'purpose', 'seeds', 'predicates', 'direction', 'depth',
        'entityTypes', 'assertionKinds', 'reviewStatuses', 'catalogues', 'limits'];

    private const REQUIRED = ['schemaVersion', 'title', 'seeds', 'predicates', 'direction', 'depth', 'assertionKinds', 'reviewStatuses'];

    /** The most a lens may ask for, and what it gets when it asks nothing. */
    public const CEILING = ['nodes' => 1000, 'edges' => 5000, 'seconds' => 30];

    public const DEFAULT_LIMITS = ['nodes' => 200, 'edges' => 500, 'seconds' => 10];

    /** Relations Heratio keeps outside the relation table: arrangement, creation and accumulation events, holding repository. */
    public const BUILT_IN = ['rico:isOrWasIncludedIn' => 'rico:includesOrIncluded', 'rico:hasCreator' => 'rico:isCreatorOf',
        'rico:hasAccumulator' => 'rico:isAccumulatorOf', 'rico:hasOrHadHolder' => 'rico:isOrWasHolderOf'];

    /** Every class a lens may select, and the class each is a kind of. */
    public const ENTITY_TYPES = ['rico:RecordResource' => null, 'rico:Agent' => null, 'rico:Person' => 'rico:Agent', 'rico:Family' => 'rico:Agent',
        'rico:CorporateBody' => 'rico:Agent', 'rico:Activity' => null, 'rico:Place' => null, 'rico:Rule' => null, 'rico:Instantiation' => null, 'rico:Concept' => null];

    /** Where to begin: what each preset follows, which way and how far. The form shows them all, so they can be changed. */
    public const PRESETS = [
        'governance' => ['direction' => 'both', 'depth' => 2, 'predicates' => ['rico:hasOrHadSubordinate', 'rico:hasSuccessor', 'rico:performsOrPerformed',
            'rico:isAssociatedWithRule', 'rico:isOrWasRegulatedBy', 'rico:hasOrHadMember', 'rico:hasOrHadHolder']],
        'relations' => ['direction' => 'both', 'depth' => 1, 'predicates' => ['rico:hasOrHadMember', 'rico:isChildOf', 'rico:hasSibling', 'rico:isRelatedTo',
            'rico:hasCreator', 'rico:hasAccumulator']],
        'arrangement' => ['direction' => 'in', 'depth' => 3, 'predicates' => ['rico:isOrWasIncludedIn']],
    ];

    /** @param array<string, mixed> $data */
    private function __construct(public readonly array $data) {}

    /**
     * The definition, checked and normalised; throws LensError when it is not valid.
     *
     * @param array<string, mixed> $data
     */
    public static function parse(array $data): self
    {
        $unknown = array_diff(array_keys($data), self::FIELDS);
        if ($unknown !== []) {
            throw new LensError(__('A lens has no field :name.', ['name' => mb_substr((string) reset($unknown), 0, 60)]));
        }
        foreach (self::REQUIRED as $field) {
            if (! array_key_exists($field, $data)) {
                throw new LensError(__('The lens is not valid at :place.', ['place' => $field]));
            }
        }
        self::expect(($data['schemaVersion'] ?? null) === self::VERSION, 'schemaVersion');
        $title = is_string($data['title']) ? trim($data['title']) : '';
        self::expect($title !== '' && mb_strlen($title) <= 500, 'title');
        self::expect(! isset($data['purpose']) || (is_string($data['purpose']) && mb_strlen($data['purpose']) <= 5000), 'purpose');
        self::expect(is_int($data['depth']) && $data['depth'] >= 0 && $data['depth'] <= 3, 'depth');

        $out = ['schemaVersion' => self::VERSION, 'title' => $title, 'purpose' => trim((string) ($data['purpose'] ?? '')),
            'seeds' => self::seeds($data['seeds']), 'predicates' => self::predicatesOf($data['predicates']),
            'direction' => self::term($data['direction'], 'ric_lens_direction', 'direction'), 'depth' => $data['depth'],
            'entityTypes' => self::entityTypes($data['entityTypes'] ?? []),
            'assertionKinds' => self::terms($data['assertionKinds'], 'ric_lens_assertion_kind', 'assertionKinds'),
            'reviewStatuses' => self::terms($data['reviewStatuses'], 'ric_lens_review_status', 'reviewStatuses'),
            'catalogues' => self::catalogues($data['catalogues'] ?? null), 'limits' => self::limitsOf($data['limits'] ?? [])];

        // id, revision and creator are kept with the revision by the server, never taken from what was sent.
        return new self($out);
    }

    /** One kept before, checked when it was kept. */
    public static function kept(array $data): self
    {
        return new self($data);
    }

    /** This install's catalogue IRI: the RiC base its identifiers start with. */
    public static function catalogue(): string
    {
        return rtrim((string) config('ric.base_uri'), '/');
    }

    /**
     * The relation types a lens may follow, prefixed (rico:x) => their inverse: the RiC relation types of the
     * Dropdown Manager, those already used in the relation table, and the relations Heratio keeps elsewhere.
     *
     * @return array<string, string>
     */
    public static function knownPredicates(): array
    {
        $known = self::BUILT_IN;
        foreach (DB::table('ahg_dropdown')->where('taxonomy', 'ric_relation_type')->where('is_active', 1)->pluck('metadata') as $meta) {
            $m = json_decode((string) $meta, true) ?: [];
            if (! empty($m['predicate'])) {
                $known[$m['predicate']] ??= $m['inverse'] ?? $m['predicate'];
            }
        }
        if (Schema::hasTable('ric_relation_meta')) {
            foreach (DB::table('ric_relation_meta')->select('rico_predicate', 'inverse_predicate')->distinct()->get() as $r) {
                $known[$r->rico_predicate] ??= $r->inverse_predicate ?: $r->rico_predicate;
            }
        }
        foreach ($known as $p => $inverse) {
            $known[$inverse] ??= $p;
        }
        ksort($known);

        return $known;
    }

    /** A prefixed term as a full IRI, and back. */
    public static function iri(string $term): string
    {
        return str_starts_with($term, 'rico:') ? self::RICO.substr($term, 5) : $term;
    }

    public static function prefixed(string $iri): string
    {
        return str_starts_with($iri, self::RICO) ? 'rico:'.substr($iri, strlen(self::RICO)) : $iri;
    }

    /** Does the lens keep an entity of this class? With no types named, it keeps every one. */
    public function selects(string $class): bool
    {
        if ($this->data['entityTypes'] === []) {
            return true;
        }
        for ($c = $class; $c !== null; $c = self::ENTITY_TYPES[$c] ?? null) {
            if (in_array(self::iri($c), $this->data['entityTypes'], true)) {
                return true;
            }
        }

        return false;
    }

    /** The object ids its seeds name, in their order. @return int[] */
    public function seedIds(): array
    {
        return array_values(array_unique(array_map(fn ($iri) => (int) substr(strrchr($iri, '/'), 1), $this->data['seeds'])));
    }

    /** The values of a Dropdown Manager taxonomy. @return string[] */
    public static function codes(string $taxonomy): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)->orderBy('sort_order')->pluck('code')->all();
    }

    private static function expect(bool $ok, string $place): void
    {
        if (! $ok) {
            throw new LensError(__('The lens is not valid at :place.', ['place' => $place]));
        }
    }

    /** A list of 1 to $max distinct strings. */
    private static function strings(mixed $value, string $place, int $max, int $min = 1): array
    {
        self::expect(is_array($value) && array_is_list($value) && count($value) >= $min && count($value) <= $max, $place);
        foreach ($value as $v) {
            self::expect(is_string($v) && $v !== '' && strlen($v) <= 2000, $place);
        }
        self::expect(count(array_unique($value)) === count($value), $place);

        return $value;
    }

    /** Starting points: IRIs of this catalogue ending in an object id. Whether the reader may see them is asked when it runs. */
    private static function seeds(mixed $value): array
    {
        $base = self::catalogue();
        foreach (self::strings($value, 'seeds', 100) as $iri) {
            self::expect(preg_match('~^https?://\S+/\d+$~', $iri) === 1, 'seeds');
            if ($base !== '' && ! str_starts_with($iri, $base.'/')) {
                throw new LensError(__('A lens reads only this catalogue: :iri', ['iri' => mb_substr($iri, 0, 200)]));
            }
        }

        return $value;
    }

    private static function predicatesOf(mixed $value): array
    {
        $known = self::knownPredicates();
        $out = [];
        foreach (self::strings($value, 'predicates', 100) as $p) {
            if (! isset($known[self::prefixed($p)])) {
                throw new LensError(__('Heratio has no relation :iri', ['iri' => mb_substr($p, 0, 200)]));
            }
            $out[] = self::iri(self::prefixed($p));
        }

        return array_values(array_unique($out));
    }

    private static function entityTypes(mixed $value): array
    {
        $out = [];
        foreach (self::strings($value, 'entityTypes', 50, 0) as $t) {
            if (! array_key_exists(self::prefixed($t), self::ENTITY_TYPES)) {
                throw new LensError(__('A lens cannot select entities of the type :iri', ['iri' => mb_substr($t, 0, 200)]));
            }
            $out[] = self::iri(self::prefixed($t));
        }

        return $out;
    }

    private static function term(mixed $value, string $taxonomy, string $place): string
    {
        self::expect(is_string($value) && in_array($value, self::codes($taxonomy), true), $place);

        return $value;
    }

    private static function terms(mixed $value, string $taxonomy, string $place): array
    {
        $codes = self::codes($taxonomy);
        foreach (self::strings($value, $place, 10) as $v) {
            self::expect(in_array($v, $codes, true), $place);
        }

        return $value;
    }

    /** A lens reads this install's catalogue alone; another's would be a federated run, which is not offered. */
    private static function catalogues(mixed $value): array
    {
        if ($value !== null) {
            foreach (self::strings($value, 'catalogues', 10) as $c) {
                if (rtrim($c, '/') !== self::catalogue()) {
                    throw new LensError(__('A lens reads only this catalogue: :iri', ['iri' => mb_substr($c, 0, 200)]));
                }
            }
        }

        return [self::catalogue()];
    }

    private static function limitsOf(mixed $value): array
    {
        self::expect(is_array($value) && ($value === [] || ! array_is_list($value)), 'limits');
        $unknown = array_diff(array_keys($value), array_keys(self::CEILING));
        if ($unknown !== []) {
            throw new LensError(__('A lens has no field :name.', ['name' => 'limits/'.mb_substr((string) reset($unknown), 0, 60)]));
        }
        foreach ($value as $k => $v) {
            self::expect(is_int($v) && $v >= 1 && $v <= self::CEILING[$k], 'limits/'.$k);
        }

        return $value;
    }

    /** The limits it runs under: what it asks, never more than the ceiling. @return array{nodes:int, edges:int, seconds:int} */
    public function limits(): array
    {
        return array_map('intval', array_replace(self::DEFAULT_LIMITS, $this->data['limits']));
    }
}
