<?php

/**
 * heratio#1854 - community concept schemes: the scheme page, proposals and
 * their review, ICIP conditions, mappings, indexing and the JSON API.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTermTaxonomy\Controllers;

use AhgTermTaxonomy\Services\CommunityVocabGate;
use AhgTermTaxonomy\Services\CommunityVocabService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityVocabController extends Controller
{
    private function svc(): CommunityVocabService
    {
        return new CommunityVocabService();
    }

    private function scheme(int $id): object
    {
        $s = $this->svc()->scheme($id);
        abort_unless($s, 404);

        return $s;
    }

    private function back(int $scheme, string $msg)
    {
        return redirect()->route('taxonomy.community.show', $scheme)->with('success', $msg);
    }

    private function termInScheme(object $scheme): array
    {
        return ['required', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', $scheme->taxonomy_id)];
    }

    public function index()
    {
        return view('ahg-term-taxonomy::community-index', [
            'schemes' => $this->svc()->schemes(),
            'communities' => \Illuminate\Support\Facades\Schema::hasTable('icip_community')
                ? DB::table('icip_community')->where('is_active', 1)->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'community_name' => ['required', 'string', 'max:255'],
            'icip_community_id' => ['nullable', 'integer', Rule::exists('icip_community', 'id')],
            'custodian_username' => ['nullable', 'string', Rule::exists('user', 'username')],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'languages' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['custodian_user_id'] = ! empty($data['custodian_username']) ? (int) DB::table('user')->where('username', $data['custodian_username'])->value('id') : null;
        $id = $this->svc()->createScheme($data, auth()->id());

        return $this->back($id, __('Community vocabulary created.'));
    }

    public function show(int $scheme)
    {
        $s = $this->scheme($scheme);
        $svc = $this->svc();
        $uid = auth()->id();
        $canDecide = $svc->canDecide($s, $uid);
        $concepts = $svc->concepts($s, $uid);

        return view('ahg-term-taxonomy::community-scheme', [
            'scheme' => $s,
            'concepts' => $concepts,
            'canDecide' => $canDecide,
            'canPropose' => $canDecide || $svc->isMember($s, $uid),
            'members' => $canDecide ? $svc->members($s->id) : [],
            'pending' => $canDecide ? $svc->proposals($s->id, 'pending') : ($uid ? $svc->proposals($s->id, 'pending', $uid) : []),
            'decided' => $canDecide ? array_slice(array_filter($svc->proposals($s->id), fn ($p) => $p->status !== 'pending'), 0, 50) : [],
            'conditions' => $canDecide ? $svc->conditionsFor(array_map(fn ($c) => (int) $c->id, $concepts)) : [],
            'opts' => [
                'relation' => $svc->options('vocab_mapping_relation'), 'condition' => $svc->options('vocab_icip_condition'),
                'label_type' => $svc->options('vocab_label_type'), 'note_type' => $svc->options('vocab_note_type'),
                'role' => $svc->options('vocab_member_role'), 'kind' => $svc->options('vocab_proposal_kind'),
                'status' => $svc->options('vocab_proposal_status'),
            ],
            'communities' => \Illuminate\Support\Facades\Schema::hasTable('icip_community')
                ? DB::table('icip_community')->where('is_active', 1)->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function addMember(Request $request, int $scheme)
    {
        $s = $this->scheme($scheme);
        abort_unless($this->svc()->canDecide($s, auth()->id()), 403);
        $data = $request->validate([
            'username' => ['required', 'string', Rule::exists('user', 'username')],
            'role' => ['required', Rule::in(array_keys($this->svc()->options('vocab_member_role')))],
        ]);
        $this->svc()->addMember($s->id, (int) DB::table('user')->where('username', $data['username'])->value('id'), $data['role'], auth()->id());

        return $this->back($s->id, __('Member saved.'));
    }

    public function propose(Request $request, int $scheme)
    {
        $s = $this->scheme($scheme);
        $svc = $this->svc();
        abort_unless($svc->isMember($s, auth()->id()) || $svc->canDecide($s, auth()->id()), 403);
        $kind = (string) $request->input('kind');
        $rules = match ($kind) {
            'term' => ['name' => ['required', 'string', 'max:1024'], 'language' => ['nullable', 'string', 'max:16'],
                'parent_id' => ['nullable', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', $s->taxonomy_id)],
                'scope_note' => ['nullable', 'string', 'max:5000']],
            'label' => ['term_id' => $this->termInScheme($s), 'label' => ['required', 'string', 'max:1024'],
                'language' => ['nullable', 'string', 'max:16'], 'label_type' => ['required', Rule::in(array_keys($svc->options('vocab_label_type')))]],
            'note' => ['term_id' => $this->termInScheme($s), 'content' => ['required', 'string', 'max:5000'],
                'language' => ['nullable', 'string', 'max:16'], 'note_type' => ['required', Rule::in(array_keys($svc->options('vocab_note_type')))]],
            'mapping' => ['source_term_id' => $this->termInScheme($s), 'target_term_id' => ['required', 'integer', 'different:source_term_id', Rule::exists('term', 'id')],
                'relation' => ['required', Rule::in(array_keys($svc->options('vocab_mapping_relation')))], 'note' => ['nullable', 'string', 'max:2000']],
            default => abort(422, __('Unknown proposal kind.')),
        };
        $p = $svc->propose($s, $kind, $request->validate($rules), (int) auth()->id());

        return $this->back($s->id, $p->status === 'approved' ? __('Saved.') : __('Proposal sent for review. It is not visible until it is approved.'));
    }

    public function decide(Request $request, int $proposal)
    {
        $p = DB::table('ahg_vocab_proposal')->where('id', $proposal)->first();
        abort_unless($p, 404);
        $s = $this->scheme((int) $p->scheme_id);
        abort_unless($this->svc()->canDecide($s, auth()->id()), 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'decision_note' => ['nullable', 'string', 'max:2000']]);
        $this->svc()->decide($proposal, $data['decision'] === 'approve', (int) auth()->id(), $data['decision_note'] ?? null);

        return $this->back($s->id, $data['decision'] === 'approve' ? __('Proposal approved.') : __('Proposal rejected.'));
    }

    public function addCondition(Request $request, int $scheme)
    {
        $s = $this->scheme($scheme);
        abort_unless($this->svc()->canDecide($s, auth()->id()), 403);
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['term', 'label', 'note'])],
            'target_id' => ['required', 'integer'],
            'access_condition' => ['required', Rule::in(array_keys($this->svc()->options('vocab_icip_condition')))],
            'icip_community_id' => ['nullable', 'integer', Rule::exists('icip_community', 'id')],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $termId = $this->svc()->conditionTerm($data['target_type'], (int) $data['target_id']);
        abort_unless($termId && (int) DB::table('term')->where('id', $termId)->value('taxonomy_id') === (int) $s->taxonomy_id, 422, __('That item is not in this vocabulary.'));
        $this->svc()->addCondition($data, auth()->id());

        return $this->back($s->id, __('ICIP condition added.'));
    }

    public function removeCondition(int $scheme, int $condition)
    {
        $s = $this->scheme($scheme);
        abort_unless($this->svc()->canDecide($s, auth()->id()), 403);
        $c = DB::table('ahg_vocab_condition')->where('id', $condition)->first();
        abort_unless($c && (int) DB::table('term')->where('id', $this->svc()->conditionTerm($c->target_type, (int) $c->target_id))->value('taxonomy_id') === (int) $s->taxonomy_id, 404);
        DB::table('ahg_vocab_condition')->where('id', $condition)->delete();

        return $this->back($s->id, __('ICIP condition removed.'));
    }

    public function removeMapping(int $scheme, int $mapping)
    {
        $s = $this->scheme($scheme);
        abort_unless($this->svc()->canDecide($s, auth()->id()), 403);
        $this->svc()->removeMapping($mapping);

        return $this->back($s->id, __('Mapping removed.'));
    }

    /** Side-by-side standard and community terms for indexing. */
    public function suggest(Request $request)
    {
        return response()->json($this->svc()->suggest((string) $request->input('q', ''), auth()->id()));
    }

    public function attach(Request $request, int $object)
    {
        abort_unless(DB::table('information_object')->where('id', $object)->exists(), 404);
        abort_unless(\AhgCore\Services\AclService::hasPermission(auth()->id(), 'update', $object), 403);
        $data = $request->validate(['term_id' => ['required', 'integer', Rule::exists('term', 'id')], 'detach' => ['nullable', 'boolean']]);
        abort_unless(CommunityVocabGate::allows('term', (int) $data['term_id'], auth()->id()), 404);
        // Standard headings are added in the form's own subject field, which owns them on save.
        abort_unless($this->svc()->schemeForTaxonomy((int) DB::table('term')->where('id', $data['term_id'])->value('taxonomy_id')), 422, __('Only community terms are added here.'));
        $svc = $this->svc();
        ! empty($data['detach']) ? $svc->detach($object, (int) $data['term_id']) : $svc->attach($object, (int) $data['term_id']);

        return response()->json(['terms' => $svc->recordTerms($object, auth()->id())]);
    }

    /** JSON API: one community scheme, what this caller may see of it. */
    public function api(int $scheme)
    {
        $s = $this->scheme($scheme);
        $uid = auth()->id();
        $concepts = array_map(fn ($c) => [
            'id' => (int) $c->id, 'uri' => url('/term/'.($c->slug ?: $c->id)), 'prefLabel' => $c->name, 'broader' => $c->parent_id,
            'labels' => array_map(fn ($l) => ['label' => $l->label, 'language' => $l->language, 'type' => $l->label_type], $c->labels),
            'notes' => array_map(fn ($n) => ['type' => $n->note_type, 'language' => $n->language, 'text' => $n->content], $c->notes),
            'mappings' => array_map(fn ($m) => ['relation' => $m->relation, 'uri' => url('/term/'.($m->term->slug ?: $m->term->id)), 'label' => $m->term->name, 'scheme' => $m->term->taxonomy], $c->mappings),
        ], $this->svc()->concepts($s, $uid));

        return response()->json([
            'scheme' => ['id' => (int) $s->id, 'uri' => url('/taxonomy/'.$s->taxonomy_id), 'title' => $s->title, 'community' => $s->community_name,
                'contact' => $s->contact_name, 'languages' => $s->languages, 'description' => $s->description],
            'concepts' => $concepts,
        ]);
    }
}
