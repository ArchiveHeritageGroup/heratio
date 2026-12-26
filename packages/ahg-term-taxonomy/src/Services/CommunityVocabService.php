<?php

/**
 * heratio#1854 - community and Indigenous vocabularies alongside standard
 * subject headings.
 *
 * A community scheme is a taxonomy with an ahg_vocab_scheme row naming the
 * community, its custodian and contact. Its concepts are ordinary terms, so
 * they index records, browse and export like any other. Labels in the
 * community's own languages and notes live in ahg_vocab_label/_note; SKOS
 * mappings to standard headings in ahg_vocab_mapping. A search with either
 * side of an equivalence mapping finds records indexed with either
 * (expandForSearch). Community members propose; the custodian or an
 * archivist decides; the proposal row keeps the decision, who and when.
 * Visibility under ICIP conditions is CommunityVocabGate's job.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTermTaxonomy\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CommunityVocabService
{
    public const TAXONOMY_ROOT = 30;

    /** Relations under which a search for the target also finds the source, and the reverse. */
    private const FORWARD = ['exactMatch', 'closeMatch', 'narrowMatch'];

    private const BACKWARD = ['exactMatch', 'closeMatch', 'broadMatch'];

    private const INVERSE = ['exactMatch' => 'exactMatch', 'closeMatch' => 'closeMatch', 'relatedMatch' => 'relatedMatch',
        'broadMatch' => 'narrowMatch', 'narrowMatch' => 'broadMatch'];

    public function __construct(private ?string $culture = null)
    {
        $this->culture ??= app()->getLocale() ?: 'en';
    }

    public static function installed(): bool
    {
        try {
            return Schema::hasTable('ahg_vocab_scheme');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function options(string $taxonomy): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)
            ->orderBy('sort_order')->pluck('label', 'code')->all();
    }

    // ---------------------------------------------------------------- schemes

    public function schemes(): \Illuminate\Support\Collection
    {
        return DB::table('ahg_vocab_scheme as s')
            ->leftJoin('taxonomy_i18n as ti', fn ($j) => $j->on('ti.id', '=', 's.taxonomy_id')->where('ti.culture', $this->culture))
            ->select('s.*', 'ti.name as title', DB::raw('(SELECT COUNT(*) FROM term WHERE term.taxonomy_id = s.taxonomy_id) as term_count'))
            ->orderBy('s.community_name')->get();
    }

    public function scheme(int $id): ?object
    {
        return DB::table('ahg_vocab_scheme as s')
            ->leftJoin('taxonomy_i18n as ti', fn ($j) => $j->on('ti.id', '=', 's.taxonomy_id')->where('ti.culture', $this->culture))
            ->where('s.id', $id)->select('s.*', 'ti.name as title')->first();
    }

    public function schemeForTaxonomy(int $taxonomyId): ?object
    {
        return self::installed() ? DB::table('ahg_vocab_scheme')->where('taxonomy_id', $taxonomyId)->first() : null;
    }

    /** Make the taxonomy and its scheme row. Returns the scheme id. */
    public function createScheme(array $data, ?int $userId): int
    {
        return DB::transaction(function () use ($data, $userId) {
            $taxonomyId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitTaxonomy', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('taxonomy')->insert(['id' => $taxonomyId, 'parent_id' => self::TAXONOMY_ROOT, 'source_culture' => $this->culture]);
            DB::table('taxonomy_i18n')->insert(['id' => $taxonomyId, 'culture' => $this->culture, 'name' => $data['title'], 'note' => $data['description'] ?? null]);
            $base = Str::slug($data['title']) ?: 'community-vocabulary';
            $slug = $base;
            for ($i = 1; DB::table('slug')->where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            DB::table('slug')->insert(['object_id' => $taxonomyId, 'slug' => $slug, 'serial_number' => 0]);

            return (int) DB::table('ahg_vocab_scheme')->insertGetId([
                'taxonomy_id' => $taxonomyId, 'community_name' => $data['community_name'],
                'icip_community_id' => $data['icip_community_id'] ?? null, 'custodian_user_id' => $data['custodian_user_id'] ?? null,
                'contact_name' => $data['contact_name'] ?? null, 'contact_email' => $data['contact_email'] ?? null,
                'languages' => $data['languages'] ?? null, 'description' => $data['description'] ?? null,
                'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function addMember(int $schemeId, int $userId, string $role, ?int $by): void
    {
        DB::table('ahg_vocab_member')->updateOrInsert(['scheme_id' => $schemeId, 'user_id' => $userId],
            ['role' => $role, 'created_by' => $by, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function members(int $schemeId): array
    {
        return DB::table('ahg_vocab_member as m')->leftJoin('user as u', 'u.id', '=', 'm.user_id')
            ->where('m.scheme_id', $schemeId)->orderBy('u.username')->get(['m.*', 'u.username'])->all();
    }

    public function isMember(object $scheme, ?int $userId): bool
    {
        return $userId && ((int) $scheme->custodian_user_id === $userId
            || DB::table('ahg_vocab_member')->where('scheme_id', $scheme->id)->where('user_id', $userId)->exists());
    }

    /** Archivists (administrators, editors) and the scheme's custodians decide. */
    public function canDecide(object $scheme, ?int $userId): bool
    {
        return $userId && (CommunityVocabGate::isStaff($userId) || (int) $scheme->custodian_user_id === $userId
            || DB::table('ahg_vocab_member')->where('scheme_id', $scheme->id)->where('user_id', $userId)->where('role', 'custodian')->exists());
    }

    // -------------------------------------------------------------- proposals

    /**
     * Record a proposal. One from someone who may decide is approved at once,
     * so every change, direct or proposed, leaves the same decision record.
     */
    public function propose(object $scheme, string $kind, array $payload, int $userId): object
    {
        $id = (int) DB::table('ahg_vocab_proposal')->insertGetId([
            'scheme_id' => $scheme->id, 'kind' => $kind, 'payload' => json_encode($payload), 'status' => 'pending',
            'proposed_by' => $userId, 'proposed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($this->canDecide($scheme, $userId)) {
            $this->decide($id, true, $userId, null);
        }

        return DB::table('ahg_vocab_proposal')->where('id', $id)->first();
    }

    public function proposals(int $schemeId, ?string $status = null, ?int $onlyBy = null): array
    {
        return DB::table('ahg_vocab_proposal as p')
            ->leftJoin('user as pu', 'pu.id', '=', 'p.proposed_by')->leftJoin('user as du', 'du.id', '=', 'p.decided_by')
            ->where('p.scheme_id', $schemeId)
            ->when($status, fn ($q) => $q->where('p.status', $status))
            ->when($onlyBy, fn ($q) => $q->where('p.proposed_by', $onlyBy))
            ->orderByDesc('p.id')->limit(500)
            ->get(['p.*', 'pu.username as proposer', 'du.username as decider'])
            ->map(function ($p) {
                $p->data = json_decode((string) $p->payload, true) ?: [];

                return $p;
            })->all();
    }

    /** Approve (and apply) or reject a pending proposal. */
    public function decide(int $proposalId, bool $approve, int $userId, ?string $note): object
    {
        return DB::transaction(function () use ($proposalId, $approve, $userId, $note) {
            $p = DB::table('ahg_vocab_proposal')->where('id', $proposalId)->lockForUpdate()->first();
            abort_unless($p && $p->status === 'pending', 409, 'This proposal has already been decided.');
            $resultId = $approve ? $this->apply($p) : null;
            DB::table('ahg_vocab_proposal')->where('id', $proposalId)->update([
                'status' => $approve ? 'approved' : 'rejected', 'decided_by' => $userId, 'decided_at' => now(),
                'decision_note' => $note, 'result_id' => $resultId, 'updated_at' => now(),
            ]);

            return DB::table('ahg_vocab_proposal')->where('id', $proposalId)->first();
        });
    }

    private function apply(object $p): int
    {
        $d = json_decode((string) $p->payload, true) ?: [];
        $scheme = DB::table('ahg_vocab_scheme')->where('id', $p->scheme_id)->first();
        $by = (int) $p->proposed_by ?: null;

        return match ($p->kind) {
            'term' => $this->addTerm($scheme, $d, $by),
            'label' => $this->addLabel((int) $d['term_id'], $d, $by),
            'note' => (int) DB::table('ahg_vocab_note')->insertGetId([
                'term_id' => (int) $d['term_id'], 'note_type' => $d['note_type'] ?? 'scope', 'language' => $d['language'] ?? null,
                'content' => $d['content'], 'created_by' => $by, 'created_at' => now(), 'updated_at' => now(),
            ]),
            'mapping' => $this->addMapping((int) $d['source_term_id'], (int) $d['target_term_id'], $d['relation'], $d['note'] ?? null, $by),
        };
    }

    private function addTerm(object $scheme, array $d, ?int $by): int
    {
        $slug = (new TermService())->create(['taxonomy_id' => (int) $scheme->taxonomy_id, 'name' => $d['name'], 'parent_id' => $d['parent_id'] ?? null], $this->culture);
        $termId = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        if (! empty($d['language'])) {
            $this->addLabel($termId, ['label' => $d['name'], 'language' => $d['language'], 'label_type' => 'pref'], $by);
        }
        if (! empty($d['scope_note'])) {
            DB::table('ahg_vocab_note')->insert(['term_id' => $termId, 'note_type' => 'scope', 'language' => $d['language'] ?? null,
                'content' => $d['scope_note'], 'created_by' => $by, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $termId;
    }

    private function addLabel(int $termId, array $d, ?int $by): int
    {
        return (int) DB::table('ahg_vocab_label')->insertGetId([
            'term_id' => $termId, 'label' => trim((string) $d['label']), 'language' => $d['language'] ?? null,
            'label_type' => $d['label_type'] ?? 'alt', 'created_by' => $by, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function addMapping(int $source, int $target, string $relation, ?string $note, ?int $by): int
    {
        DB::table('ahg_vocab_mapping')->insertOrIgnore([
            'source_term_id' => $source, 'target_term_id' => $target, 'relation' => $relation, 'note' => $note,
            'created_by' => $by, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return (int) DB::table('ahg_vocab_mapping')->where(['source_term_id' => $source, 'target_term_id' => $target, 'relation' => $relation])->value('id');
    }

    public function removeMapping(int $id): void
    {
        DB::table('ahg_vocab_mapping')->where('id', $id)->delete();
    }

    // ------------------------------------------------------------- conditions

    public function addCondition(array $d, ?int $by): int
    {
        return (int) DB::table('ahg_vocab_condition')->insertGetId([
            'target_type' => $d['target_type'], 'target_id' => (int) $d['target_id'], 'access_condition' => $d['access_condition'],
            'icip_community_id' => $d['icip_community_id'] ?? null, 'start_date' => $d['start_date'] ?? null, 'end_date' => $d['end_date'] ?? null,
            'note' => $d['note'] ?? null, 'created_by' => $by, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** The term a condition sits on, through its label or note. */
    public function conditionTerm(string $type, int $id): ?int
    {
        $t = match ($type) {
            'term' => $id,
            'label' => DB::table('ahg_vocab_label')->where('id', $id)->value('term_id'),
            'note' => DB::table('ahg_vocab_note')->where('id', $id)->value('term_id'),
            default => null,
        };

        return $t ? (int) $t : null;
    }

    public function conditionsFor(array $termIds): array
    {
        if (! $termIds) {
            return [];
        }
        $labels = DB::table('ahg_vocab_label')->whereIn('term_id', $termIds)->pluck('id')->all();
        $notes = DB::table('ahg_vocab_note')->whereIn('term_id', $termIds)->pluck('id')->all();

        return DB::table('ahg_vocab_condition')
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('target_type', 'term')->whereIn('target_id', $termIds))
                ->orWhere(fn ($w) => $w->where('target_type', 'label')->whereIn('target_id', $labels ?: [0]))
                ->orWhere(fn ($w) => $w->where('target_type', 'note')->whereIn('target_id', $notes ?: [0])))
            ->get()->groupBy(fn ($c) => $c->target_type.':'.$c->target_id)->all();
    }

    // ------------------------------------------------------------ reading

    /** Visible concepts of a scheme with their visible labels, notes and mappings. */
    public function concepts(object $scheme, ?int $userId): array
    {
        $q = DB::table('term')
            ->leftJoin('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', $this->culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'term.id')
            ->where('term.taxonomy_id', $scheme->taxonomy_id)
            ->orderBy('ti.name')->limit(2000)
            ->select('term.id', 'term.parent_id', 'ti.name', 'slug.slug');
        CommunityVocabGate::scopeTerms($q, 'term.id', $userId);
        $terms = $q->get();
        $panels = $this->panels($terms->pluck('id')->all(), $userId);

        return $terms->map(fn ($t) => (object) array_merge((array) $t, $panels[$t->id] ?? ['labels' => [], 'notes' => [], 'mappings' => []]))->all();
    }

    /** Labels, notes and mappings per term id, filtered for this user. */
    public function panels(array $termIds, ?int $userId): array
    {
        if (! $termIds || ! self::installed()) {
            return [];
        }
        $out = [];
        foreach ($termIds as $id) {
            $out[$id] = ['labels' => [], 'notes' => [], 'mappings' => []];
        }
        foreach (array_chunk($termIds, CrossMatchService::ID_CHUNK) as $chunk) {
            foreach (CommunityVocabGate::filter('label', DB::table('ahg_vocab_label')->whereIn('term_id', $chunk)->orderBy('label_type')->orderBy('language')->get(), $userId) as $l) {
                $out[$l->term_id]['labels'][] = $l;
            }
            foreach (CommunityVocabGate::filter('note', DB::table('ahg_vocab_note')->whereIn('term_id', $chunk)->orderBy('id')->get(), $userId) as $n) {
                $out[$n->term_id]['notes'][] = $n;
            }
            foreach ($this->mappingsFor($chunk, $userId) as $termId => $rows) {
                $out[$termId]['mappings'] = $rows;
            }
        }

        return $out;
    }

    /**
     * Mappings touching the given terms, seen from each term (the relation is
     * inverted when the term is the target), the other side visible to the user.
     */
    public function mappingsFor(array $termIds, ?int $userId): array
    {
        $rows = DB::table('ahg_vocab_mapping')
            ->where(fn ($q) => $q->whereIn('source_term_id', $termIds)->orWhereIn('target_term_id', $termIds))->get();
        $set = array_flip($termIds);
        $out = [];
        foreach ($rows as $m) {
            foreach ([[(int) $m->source_term_id, (int) $m->target_term_id, $m->relation], [(int) $m->target_term_id, (int) $m->source_term_id, self::INVERSE[$m->relation] ?? $m->relation]] as [$from, $to, $rel]) {
                if (isset($set[$from]) && CommunityVocabGate::allows('term', $to, $userId)) {
                    $other = DB::table('term')->leftJoin('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', $this->culture))
                        ->leftJoin('slug', 'slug.object_id', '=', 'term.id')->leftJoin('taxonomy_i18n as xi', fn ($j) => $j->on('xi.id', '=', 'term.taxonomy_id')->where('xi.culture', $this->culture))
                        ->where('term.id', $to)->first(['term.id', 'ti.name', 'slug.slug', 'xi.name as taxonomy']);
                    if ($other) {
                        $out[$from][] = (object) ['id' => (int) $m->id, 'relation' => $rel, 'term' => $other];
                    }
                }
            }
        }

        return $out;
    }

    /** The community panel for one term page: scheme, labels, notes, mappings. */
    public function termPanel(int $termId, ?int $userId): ?array
    {
        if (! self::installed()) {
            return null;
        }
        $taxonomyId = (int) DB::table('term')->where('id', $termId)->value('taxonomy_id');
        $scheme = $this->schemeForTaxonomy($taxonomyId);
        $panel = $this->panels([$termId], $userId)[$termId] ?? null;
        if (! $scheme && ! ($panel['mappings'] ?? [])) {
            return null;
        }

        return ['scheme' => $scheme] + $panel;
    }

    // ------------------------------------------------------------ searching

    /**
     * The term plus every term a search for it should also find: equivalent
     * terms both ways (exactMatch, closeMatch) and narrower mapped terms
     * (X broadMatch T, T narrowMatch X). Terms hidden from the viewer are left out.
     *
     * @return int[]
     */
    public static function expandForSearch(int $termId, ?int $userId = null): array
    {
        if (! self::installed()) {
            return [$termId];
        }
        $ids = DB::table('ahg_vocab_mapping')->where('source_term_id', $termId)->whereIn('relation', self::FORWARD)->pluck('target_term_id')
            ->merge(DB::table('ahg_vocab_mapping')->where('target_term_id', $termId)->whereIn('relation', self::BACKWARD)->pluck('source_term_id'))
            ->map(fn ($v) => (int) $v)->unique()->filter(fn ($id) => CommunityVocabGate::allows('term', $id, $userId))->all();

        return array_values(array_unique(array_merge([$termId], $ids)));
    }

    /**
     * Term ids whose community label (visible to the user) contains $text,
     * plus everything those terms expand to. For text searches on subjects.
     *
     * @return int[]
     */
    public static function termIdsForText(string $text, ?int $userId = null): array
    {
        if (! self::installed() || trim($text) === '') {
            return [];
        }
        $labels = CommunityVocabGate::filter('label', DB::table('ahg_vocab_label')->where('label', 'like', '%'.$text.'%')->limit(200)->get(['id', 'term_id']), $userId);
        $named = DB::table('term')->join('ahg_vocab_scheme as s', 's.taxonomy_id', '=', 'term.taxonomy_id')
            ->join('term_i18n as ti', 'ti.id', '=', 'term.id')->where('ti.name', 'like', '%'.$text.'%')->limit(200)->pluck('term.id')
            ->filter(fn ($id) => CommunityVocabGate::allows('term', (int) $id, $userId));
        // Standard headings with a mapping: their mapped community terms count too.
        $mapped = DB::table('ahg_vocab_mapping as m')->join('term_i18n as ti', 'ti.id', '=', 'm.target_term_id')
            ->where('ti.name', 'like', '%'.$text.'%')->limit(200)->pluck('m.target_term_id');
        $out = [];
        foreach (collect($labels)->pluck('term_id')->merge($named)->merge($mapped)->unique() as $id) {
            $out = array_merge($out, self::expandForSearch((int) $id, $userId));
        }

        return array_values(array_unique($out));
    }

    /**
     * Side-by-side suggestions for indexing: standard subject headings and
     * community terms (with their visible labels) matching $q.
     */
    public function suggest(string $q, ?int $userId, int $limit = 15): array
    {
        $q = trim($q);
        if ($q === '') {
            return ['standard' => [], 'community' => []];
        }
        $standard = DB::table('term')->join('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', $this->culture))
            ->where('term.taxonomy_id', 35)->where('ti.name', 'like', '%'.$q.'%')->orderBy('ti.name')->limit($limit);
        CommunityVocabGate::scopeTerms($standard, 'term.id', $userId);
        $standard = $standard->get(['term.id', 'ti.name'])->all();

        $ids = array_slice(self::termIdsForText($q, $userId), 0, 200);
        $community = $ids ? DB::table('term')->join('ahg_vocab_scheme as s', 's.taxonomy_id', '=', 'term.taxonomy_id')
            ->leftJoin('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', $this->culture))
            ->whereIn('term.id', $ids)->orderBy('ti.name')->limit($limit)
            ->get(['term.id', 'ti.name', 's.community_name'])->all() : [];
        $panels = $this->panels(array_map(fn ($c) => (int) $c->id, $community), $userId);
        foreach ($community as $c) {
            $c->labels = array_map(fn ($l) => $l->label.($l->language ? ' ('.$l->language.')' : ''), $panels[$c->id]['labels'] ?? []);
            $c->mapped = array_map(fn ($m) => $m->relation.': '.$m->term->name, $panels[$c->id]['mappings'] ?? []);
        }

        return ['standard' => $standard, 'community' => $community];
    }

    /** Index a record with a term (an access point), once. */
    public function attach(int $objectId, int $termId): void
    {
        if (DB::table('object_term_relation')->where('object_id', $objectId)->where('term_id', $termId)->exists()) {
            return;
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitObjectTermRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('object_term_relation')->insert(['id' => $id, 'object_id' => $objectId, 'term_id' => $termId]);
    }

    public function detach(int $objectId, int $termId): void
    {
        $ids = DB::table('object_term_relation')->where('object_id', $objectId)->where('term_id', $termId)->pluck('id')->all();
        DB::table('object_term_relation')->whereIn('id', $ids)->delete();
        DB::table('object')->whereIn('id', $ids)->delete();
    }

    /** Community terms a record is indexed with (visible to the user). */
    public function recordTerms(int $objectId, ?int $userId): array
    {
        $q = DB::table('object_term_relation as otr')->join('term', 'term.id', '=', 'otr.term_id')
            ->join('ahg_vocab_scheme as s', 's.taxonomy_id', '=', 'term.taxonomy_id')
            ->leftJoin('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', $this->culture))
            ->where('otr.object_id', $objectId)->select('term.id', 'ti.name', 's.community_name');
        CommunityVocabGate::scopeTerms($q, 'term.id', $userId);

        return $q->get()->all();
    }

    // ------------------------------------------------------------ export

    /**
     * Shape the SKOS export's concept list for this viewer: drop hidden
     * concepts, add visible community labels and notes, and add mappings
     * (as cross matches to the other term's URI). Standard taxonomies get
     * their mappings to community terms too.
     */
    public function decorateSkos(array $concepts, string $baseUri, ?int $userId): array
    {
        if (! self::installed() || ! $concepts) {
            return $concepts;
        }
        $visible = [];
        foreach (array_chunk(array_map(fn ($c) => (int) $c['id'], $concepts), CrossMatchService::ID_CHUNK) as $chunk) {
            $visible += array_flip(CommunityVocabGate::scopeTerms(DB::table('term')->whereIn('term.id', $chunk), 'term.id', $userId)->pluck('term.id')->all());
        }
        $concepts = array_values(array_filter($concepts, fn ($c) => isset($visible[(int) $c['id']])));
        $panels = $this->panels(array_map(fn ($c) => (int) $c['id'], $concepts), $userId);
        foreach ($concepts as &$c) {
            $p = $panels[$c['id']] ?? null;
            if (! $p) {
                continue;
            }
            foreach ($p['labels'] as $l) {
                // Community preferred labels go out as altLabel: the export
                // already carries one skos:prefLabel (the term name).
                $c[$l->label_type === 'hidden' ? 'hiddenLabels' : 'altLabels'][] = ['lang' => $l->language ?: 'und', 'name' => $l->label];
            }
            foreach ($p['notes'] as $n) {
                $c[$n->note_type === 'history' ? 'historyNotes' : 'scopeNotes'][] = ['lang' => $n->language ?: 'und', 'text' => $n->content];
            }
            foreach ($p['mappings'] as $m) {
                $c['crossMatches'][] = ['match_type' => $m->relation, 'target_uri' => $baseUri.($m->term->slug ?: $m->term->id),
                    'target_label' => $m->term->name, 'target_vocab' => $m->term->taxonomy];
            }
        }
        unset($c);

        return $concepts;
    }
}
