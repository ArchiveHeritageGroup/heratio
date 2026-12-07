<?php

/**
 * TermEditController - term editing: create, store, edit, update, move between taxonomies, merge, confirm delete and delete
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgTermTaxonomy\Controllers;

use AhgTermTaxonomy\Services\CrossMatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * term editing: create, store, edit, update, move between taxonomies, merge, confirm delete and delete
 *
 * Split out of TermController (shared code in TermControllerBase).
 */
class TermEditController extends TermControllerBase
{
    /**
     * Show the create form for a new term.
     */
    public function create(Request $request)
    {
        $culture = app()->getLocale();

        $taxonomies = $this->termService->getTaxonomies($culture);
        $selectedTaxonomyId = $request->get('taxonomy') ?? $request->get('taxonomy_id');
        $taxonomyName = $selectedTaxonomyId
            ? $this->termService->getTaxonomyName((int) $selectedTaxonomyId, $culture)
            : null;

        // Get all terms in same taxonomy for autocomplete (broad term, related, converse)
        $termsForAutocomplete = $selectedTaxonomyId
            ? DB::table('term')
                ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                ->where('term.taxonomy_id', $selectedTaxonomyId)
                ->where('term_i18n.culture', $culture)
                ->whereNotNull('term_i18n.name')
                ->select('term.id', 'term_i18n.name')
                ->orderBy('term_i18n.name')->get()
            : collect();

        return view('ahg-term-taxonomy::edit', [
            'term' => null,
            'taxonomies' => $taxonomies,
            'taxonomyName' => $taxonomyName,
            'selectedTaxonomyId' => $selectedTaxonomyId,
            'termsForAutocomplete' => $termsForAutocomplete,
            'useFor' => '',
            'scopeNote' => null,
            'sourceNote' => null,
            'displayNote' => null,
            'parentTerm' => null,
            'converseTerm' => null,
            'relatedTerms' => '',
            'narrowerTerms' => '',
            'labelCatalog' => \AhgCore\Services\TermProtocolService::labelCatalog(),
        ]);
    }

    /**
     * Store a new term.
     */
    public function store(Request $request)
    {
        $culture = app()->getLocale();

        $request->validate([
            'taxonomy_id' => 'required|integer',
            'name' => 'required|string|max:1024',
            'code' => 'nullable|string|max:1024',
        ]);

        $slug = $this->termService->create([
            'taxonomy_id' => $request->input('taxonomy_id'),
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'parent_id' => $request->input('parent_id'),
            'use_for' => $request->input('use_for'),
            'scope_note' => $request->input('scope_note'),
            'source_note' => $request->input('source_note'),
            'display_note' => $request->input('display_note'),
            'related_terms' => $request->input('related_terms'),
            'converse_term' => $request->input('converse_term'),
            'narrow_terms' => $request->input('narrow_terms'),
        ], $culture);

        // #1388 - persist the community protocol on create too (mirror update()).
        $newTerm = $this->termService->getBySlug($slug, $culture);
        if ($newTerm) {
            $p1388Code = $request->input('protocol_label_code');
            $p1388Meta = $p1388Code ? \AhgCore\Services\TermProtocolService::labelMeta($p1388Code) : null;
            \AhgCore\Services\TermProtocolService::set(
                (int) $newTerm->id,
                $p1388Meta ? strtolower($p1388Meta->category) : $request->input('protocol_label_family'),
                $p1388Code,
                (string) $request->input('protocol_access_condition', 'open'),
                $request->filled('protocol_owner_actor_id') ? (int) $request->input('protocol_owner_actor_id') : null,
                $request->input('protocol_region_module'),
                (int) auth()->id() ?: null
            );
        }

        return redirect()
            ->route('term.show', $slug)
            ->with('success', __('Term created successfully.'));
    }

    /**
     * Show the edit form for a term.
     */
    public function edit(string $slug)
    {
        $culture = app()->getLocale();

        $term = $this->termService->getBySlug($slug, $culture);

        if (! $term) {
            abort(404);
        }

        $taxonomies = $this->termService->getTaxonomies($culture);
        $taxonomyName = $this->termService->getTaxonomyName($term->taxonomy_id, $culture);

        // Existing data for the form
        $useFor = DB::table('other_name')
            ->join('other_name_i18n', 'other_name.id', '=', 'other_name_i18n.id')
            ->where('other_name.object_id', $term->id)->where('other_name_i18n.culture', $culture)
            ->pluck('other_name_i18n.name')->implode(', ');

        $scopeNote = DB::table('note')->join('note_i18n', 'note.id', '=', 'note_i18n.id')
            ->where('note.object_id', $term->id)->where('note.type_id', 122)->where('note_i18n.culture', $culture)
            ->value('note_i18n.content');
        $sourceNote = DB::table('note')->join('note_i18n', 'note.id', '=', 'note_i18n.id')
            ->where('note.object_id', $term->id)->where('note.type_id', 121)->where('note_i18n.culture', $culture)
            ->value('note_i18n.content');
        $displayNote = DB::table('note')->join('note_i18n', 'note.id', '=', 'note_i18n.id')
            ->where('note.object_id', $term->id)->where('note.type_id', 123)->where('note_i18n.culture', $culture)
            ->value('note_i18n.content');

        $parentTerm = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.id', DB::table('term')->where('id', $term->id)->value('parent_id'))
            ->where('term_i18n.culture', $culture)
            ->select('term.id', 'term_i18n.name')->first();

        $termsForAutocomplete = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.taxonomy_id', $term->taxonomy_id)
            ->where('term_i18n.culture', $culture)->whereNotNull('term_i18n.name')
            ->select('term.id', 'term_i18n.name')->orderBy('term_i18n.name')->get();

        // Converse term (relation type 177)
        $converseTerm = null;
        $converseRel = DB::table('relation')
            ->where(function ($q) use ($term) {
                $q->where('subject_id', $term->id)->orWhere('object_id', $term->id);
            })
            ->where('type_id', 177)->first();
        if ($converseRel) {
            $converseId = $converseRel->subject_id == $term->id ? $converseRel->object_id : $converseRel->subject_id;
            $converseTerm = DB::table('term')
                ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                ->where('term.id', $converseId)->where('term_i18n.culture', $culture)
                ->select('term.id', 'term_i18n.name')->first();
        }

        // Related terms (relation type 157)
        $relatedTerms = DB::table('relation')
            ->where(function ($q) use ($term) {
                $q->where('subject_id', $term->id)->orWhere('object_id', $term->id);
            })
            ->where('type_id', 157)->get()
            ->map(function ($rel) use ($term, $culture) {
                $otherId = $rel->subject_id == $term->id ? $rel->object_id : $rel->subject_id;

                return DB::table('term')
                    ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
                    ->where('term.id', $otherId)->where('term_i18n.culture', $culture)
                    ->value('term_i18n.name');
            })->filter()->implode(', ');

        // Narrower terms (children) - for display only, not pre-populated in the "add new" field
        $narrowerTerms = DB::table('term')
            ->join('term_i18n', 'term.id', '=', 'term_i18n.id')
            ->where('term.parent_id', $term->id)
            ->where('term_i18n.culture', $culture)
            ->pluck('term_i18n.name')->implode(', ');

        // #661 Phase 3 - cross-vocab matches for the panel on the edit form.
        $crossMatches = Schema::hasTable('ahg_term_cross_match')
            ? $this->crossMatchService->forTerm((int) $term->id)
            : [];

        return view('ahg-term-taxonomy::edit', [
            'term' => $term,
            'termProtocol' => \AhgCore\Services\TermProtocolService::protocolsForTerm((int) $term->id)->first(),
            'labelCatalog' => \AhgCore\Services\TermProtocolService::labelCatalog(),
            'taxonomies' => $taxonomies,
            'taxonomyName' => $taxonomyName,
            'selectedTaxonomyId' => $term->taxonomy_id,
            'termsForAutocomplete' => $termsForAutocomplete,
            'useFor' => $useFor,
            'scopeNote' => $scopeNote,
            'sourceNote' => $sourceNote,
            'displayNote' => $displayNote,
            'parentTerm' => $parentTerm,
            'converseTerm' => $converseTerm,
            'relatedTerms' => $relatedTerms,
            'narrowerTerms' => $narrowerTerms,
            'crossMatches' => $crossMatches,
            'crossMatchTypes' => CrossMatchService::MATCH_TYPES,
            'crossMatchSources' => CrossMatchService::SOURCES,
        ]);
    }

    /**
     * Update a term.
     */
    /** heratio#1534: move a term (and its subtree) into another taxonomy. */
    public function moveTaxonomy(Request $request, string $slug)
    {
        $data = $request->validate([
            'target_taxonomy_id' => 'required|integer|exists:taxonomy,id',
        ]);
        $termId = (int) \AhgCore\Models\Slug::idFor($slug);
        if (! $termId || ! DB::table('term')->where('id', $termId)->exists()) {
            abort(404);
        }

        try {
            $result = $this->termService->moveToTaxonomy($termId, (int) $data['target_taxonomy_id']);
        } catch (\DomainException $e) {
            return redirect()->route('term.edit', $slug)->with('error', $e->getMessage());
        }

        return redirect()->route('term.edit', $slug)->with('success', trans_choice(
            '{1} Term moved to the new taxonomy.|[2,*] Term and :n narrower terms moved to the new taxonomy.',
            $result['moved'], ['n' => $result['moved'] - 1]
        ));
    }

    /** heratio#1533: merge this term into another term of the same taxonomy. */
    public function merge(Request $request, string $slug)
    {
        $data = $request->validate(['target' => 'required|string|max:1024']);
        $term = DB::table('term')->join('slug', 'slug.object_id', '=', 'term.id')
            ->where('slug.slug', $slug)->first(['term.id', 'term.taxonomy_id']);
        if (! $term) {
            abort(404);
        }

        // The term to keep: its slug, or its exact name in this taxonomy.
        $target = trim($data['target']);
        $winnerId = (int) DB::table('slug')->join('term', 'term.id', '=', 'slug.object_id')
            ->where('slug.slug', $target)->value('term.id');
        if (! $winnerId) {
            $matches = DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')
                ->where('term.taxonomy_id', $term->taxonomy_id)->where('term_i18n.culture', app()->getLocale())
                ->where('term_i18n.name', $target)->pluck('term.id')->unique();
            if ($matches->count() > 1) {
                return redirect()->route('term.edit', $slug)->with('error', __('More than one term has that name; enter the slug of the term to keep.'));
            }
            $winnerId = (int) $matches->first();
        }
        if (! $winnerId) {
            return redirect()->route('term.edit', $slug)->with('error', __('No term with that name or slug was found in this taxonomy.'));
        }

        try {
            $result = $this->termService->mergeInto((int) $term->id, $winnerId);
        } catch (\DomainException $e) {
            return redirect()->route('term.edit', $slug)->with('error', $e->getMessage());
        }

        $winnerSlug = (string) DB::table('slug')->where('object_id', $winnerId)->value('slug');

        return redirect()->route('term.edit', $winnerSlug)->with('success', __(
            'Term merged: :links links and :narrower narrower terms moved; :labels use-for labels added.', $result
        ));
    }

    public function update(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $request->validate([
            'name' => 'required|string|max:1024',
            'code' => 'nullable|string|max:1024',
        ]);

        $term = $this->termService->getBySlug($slug, $culture);

        if (! $term) {
            abort(404);
        }

        $this->termService->update($term->id, [
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'parent_id' => $request->input('parent_id'),
            'use_for' => $request->input('use_for'),
            'related_terms' => $request->input('related_terms'),
            'converse_term' => $request->input('converse_term'),
            'self_reciprocal' => $request->input('self_reciprocal'),
            'narrow_terms' => $request->input('narrow_terms'),
            'scopeNotes' => $request->input('scopeNotes', []),
            'sourceNotes' => $request->input('sourceNotes', []),
            'displayNotes' => $request->input('displayNotes', []),
        ], $culture);

        // #1388 - community protocol (TK/BC label + access condition + owner).
        // A canonical Local Contexts code implies its family (tk/bc), so derive it.
        $p1388Code = $request->input('protocol_label_code');
        $p1388Meta = $p1388Code ? \AhgCore\Services\TermProtocolService::labelMeta($p1388Code) : null;
        \AhgCore\Services\TermProtocolService::set(
            (int) $term->id,
            $p1388Meta ? strtolower($p1388Meta->category) : $request->input('protocol_label_family'),
            $p1388Code,
            (string) $request->input('protocol_access_condition', 'open'),
            $request->filled('protocol_owner_actor_id') ? (int) $request->input('protocol_owner_actor_id') : null,
            $request->input('protocol_region_module'),
            (int) auth()->id() ?: null
        );

        // #661 Phase 3 - persist the cross-vocab matches panel. Empty rows
        // (no URI) drop on the floor; the service does per-row validation.
        if (Schema::hasTable('ahg_term_cross_match')) {
            $rows = (array) $request->input('crossMatches', []);
            $this->crossMatchService->replaceAll((int) $term->id, $rows);
        }

        return redirect()
            ->route('term.show', $slug)
            ->with('success', __('Term updated successfully.'));
    }

    /**
     * Show the delete confirmation page.
     */
    public function confirmDelete(string $slug)
    {
        $culture = app()->getLocale();

        $term = $this->termService->getBySlug($slug, $culture);

        if (! $term) {
            abort(404);
        }

        $taxonomyName = $this->termService->getTaxonomyName($term->taxonomy_id, $culture);

        return view('ahg-term-taxonomy::delete', [
            'term' => $term,
            'taxonomyName' => $taxonomyName,
        ]);
    }

    /**
     * Delete a term.
     */
    public function destroy(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $term = $this->termService->getBySlug($slug, $culture);

        if (! $term) {
            abort(404);
        }

        $taxonomyId = $term->taxonomy_id;

        $this->termService->delete($term->id);

        return redirect()
            ->route('term.browse', ['taxonomy' => $taxonomyId])
            ->with('success', __('Term deleted successfully.'));
    }
}
