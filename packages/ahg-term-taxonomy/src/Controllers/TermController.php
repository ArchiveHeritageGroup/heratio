<?php

/**
 * TermController - taxonomy and term pages: taxonomy index, term browse, tree roots, term show page, autocomplete, related authorities and tree view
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

use AhgCore\Pagination\SimplePager;
use AhgCore\Services\SecretCrypto;
use AhgCore\Services\SettingHelper;
use AhgTermTaxonomy\Services\TermBrowseService;
use AhgTermTaxonomy\Services\TermService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * taxonomy and term pages: taxonomy index, term browse, tree roots, term show page, autocomplete, related authorities and tree view
 *
 * Split out of TermController (shared code in TermControllerBase).
 */
class TermController extends TermControllerBase
{
    /**
     * List all taxonomies.
     */
    /**
     * AtoM-compatible URL: /taxonomy/index/id/{id}
     */
    public function taxonomyIndexById(Request $request, int $id)
    {
        return redirect()->route('term.browse', array_merge($request->query(), ['taxonomy' => $id]));
    }

    public function taxonomyIndex(Request $request)
    {
        // If ?id= is provided, show terms for that taxonomy (matching AtoM URL pattern)
        $taxonomyId = $request->get('id');
        if ($taxonomyId) {
            return redirect()->route('term.browse', ['taxonomy' => $taxonomyId]);
        }

        $culture = app()->getLocale();
        $page = max(1, (int) $request->get('page', 1));
        $limit = (int) $request->get('limit', SettingHelper::hitsPerPage());

        $allTaxonomies = $this->termService->getTaxonomies($culture);
        $total = $allTaxonomies->count();
        $taxonomies = $allTaxonomies->slice(($page - 1) * $limit, $limit)->values();

        $pager = new \AhgCore\Pagination\SimplePager([
            'hits' => $taxonomies->map(fn ($t) => (array) $t)->toArray(),
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);

        return view('ahg-term-taxonomy::taxonomy-index', [
            'taxonomies' => $taxonomies,
            'pager' => $pager,
        ]);
    }

    /**
     * Browse terms filtered by taxonomy.
     */
    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $taxonomyId = $request->get('taxonomy');
        $service = new TermBrowseService($culture);

        // #743 browseTerm filters: parent term + scope-note-only toggle.
        // Empty string from the form posts is treated as "filter disabled".
        $parentFilter = $request->get('parent', '');
        $scopeNoteOnly = $request->boolean('scopeNoteOnly');

        $result = $service->browse([
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'sortDir' => $request->get('sortDir', ''),
            'subquery' => $request->get('subquery', ''),
            'taxonomy_id' => $taxonomyId,
            'parent' => $parentFilter,
            'scopeNoteOnly' => $scopeNoteOnly,
        ]);

        $pager = new SimplePager($result);

        // Get taxonomy name for the heading
        $taxonomyName = null;
        if ($taxonomyId) {
            $taxonomyName = $this->termService->getTaxonomyName((int) $taxonomyId, $culture);
        }

        // Enrich results with scope notes, use-for labels, descendant counts, IO counts
        $enriched = collect($pager->getResults())->map(function ($doc) use ($culture) {
            $termId = $doc['id'];
            $doc['scopeNotes'] = \Illuminate\Support\Facades\DB::table('note')
                ->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $culture, required: true))
                ->where('note.object_id', $termId)
                ->pluck(I18nFallback::col('note_i18n', 'content', 'content'))->toArray();
            $doc['useFor'] = \Illuminate\Support\Facades\DB::table('other_name')
                ->tap(fn ($q) => I18nFallback::join($q, 'other_name_i18n', 'other_name.id', $culture, required: true))
                ->where('other_name.object_id', $termId)
                ->pluck(I18nFallback::col('other_name_i18n', 'name', 'name'))->toArray();
            // Cached per term: a page of large terms recounted 100k+ tagged
            // records each on every view.
            $doc += TermService::remember("term_browse_counts:{$termId}", fn () => [
                'descendantCount' => DB::table('term')->where('parent_id', $termId)->count(),
                'ioCount' => DB::table('object_term_relation')
                    ->join('object', 'object_term_relation.object_id', '=', 'object.id')
                    ->where('object_term_relation.term_id', $termId)
                    ->where('object.class_name', 'QubitInformationObject')->count(),
                'actorCount' => DB::table('object_term_relation')
                    ->join('object', 'object_term_relation.object_id', '=', 'object.id')
                    ->where('object_term_relation.term_id', $termId)
                    ->where('object.class_name', 'QubitActor')->count(),
            ]);
            $doc['isProtected'] = \Illuminate\Support\Facades\DB::table('term')
                ->where('id', $termId)->value('parent_id') === null;

            return $doc;
        })->toArray();

        $iconMap = [42 => 'fa-map-marker-alt', 35 => 'fa-tag', 78 => 'fa-theater-masks', 80 => 'fa-briefcase'];
        $icon = $iconMap[(int) $taxonomyId] ?? 'fa-tag';

        // Sidebar: top-level terms for treeview
        // AtoM terms use a root term (parent_id points to taxonomy root, not NULL)
        // Top-level = terms whose parent is NOT in the same taxonomy
        // Cached per taxonomy and capped: a flat taxonomy (196k places on ANC)
        // made every term in it "top-level", and the sidebar and parent
        // dropdown loaded them all.
        $treeTerms = TermService::remember("term_tree_roots:{$taxonomyId}:{$culture}", fn () => self::treeRoots((int) $taxonomyId, $culture));

        return view('ahg-term-taxonomy::browse', [
            'pager' => $pager,
            'enrichedResults' => $enriched,
            'taxonomyId' => $taxonomyId,
            'taxonomyName' => $taxonomyName,
            'icon' => $icon,
            'treeTerms' => $treeTerms,
            // #743 browseTerm filter state for sticky form rendering.
            'parentFilter' => $parentFilter,
            'scopeNoteOnly' => $scopeNoteOnly,
            'sortOptions' => [
                'alphabetic' => 'Name',
                'lastUpdated' => 'Date modified',
            ],
        ]);
    }

    /**
     * Top-level terms of a taxonomy for the browse sidebar, by name, capped at
     * TREE_WIDE. The cache holds them only ahg_display_count_cache_ttl (5 min),
     * and sorting every top-level term by name took 12-17 s on ANC's flat
     * taxonomies (196k places, 362k subjects), so a large taxonomy walks the
     * name index instead and stops at the cap: 0.07 s, same terms, same order
     * (heratio#1573). A small taxonomy keeps the ordinary query, since the walk
     * would read every name in the language to find its few terms.
     */
    public static function treeRoots(int $taxonomyId, string $culture)
    {
        $indexed = DB::table('term')->where('taxonomy_id', $taxonomyId)->count() > TermBrowseService::$idFirstMin
            && Schema::hasIndex('term_i18n', 'idx_term_i18n_name_sort');

        return DB::table($indexed ? DB::raw('term_i18n FORCE INDEX (idx_term_i18n_name_sort)') : 'term_i18n')
            ->join('term', 'term.id', '=', 'term_i18n.id')
            ->join('slug', 'term.id', '=', 'slug.object_id')
            ->where('term.taxonomy_id', $taxonomyId)
            ->where('term_i18n.culture', $culture)
            ->whereNotExists(function ($q) use ($taxonomyId) {
                $q->select(DB::raw(1))
                    ->from('term as parent')
                    ->whereColumn('parent.id', 'term.parent_id')
                    ->where('parent.taxonomy_id', $taxonomyId);
            })
            ->select('term.id', 'term_i18n.name', 'slug.slug')
            ->when($indexed, fn ($q) => $q->orderBy('term_i18n.name_sort')->orderBy('term_i18n.id'), fn ($q) => $q->orderBy('term_i18n.name'))
            ->limit(self::TREE_WIDE)
            ->get();
    }

    /**
     * Show a single term.
     */
    public function show(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $term = $this->termService->getBySlug($slug, $culture);

        // Fallback: a term with no slug row is still reachable by numeric id (the tree
        // view links such terms by id to avoid an empty-slug 500).
        if (! $term && ctype_digit($slug)) {
            $term = $this->termService->getById((int) $slug, $culture);
        }

        if (! $term) {
            abort(404);
        }

        // #51 ACL enforcement: read-side gate. Admin bypass built in.
        if (! \AhgCore\Services\AclService::hasPermission(\Illuminate\Support\Facades\Auth::id(), 'read', (int) $term->id)) {
            abort(403, 'You do not have permission to view this term.');
        }

        // #1388: a term carrying a restricted community protocol must not leak to
        // the public (the ACL 'read' gate is a no-op for anonymous). Editors bypass.
        if (! \AhgCore\Services\TermProtocolGate::allowsTerm((int) $term->id)) {
            abort(404);
        }

        $taxonomyName = $this->termService->getTaxonomyName($term->taxonomy_id, $culture);
        $scopeNote = $this->termService->getScopeNote($term->id, $culture);
        // Cached per term (TermService::remember): sort, page and listPage do
        // not change these, so paging a large term no longer recounts it.
        $public = ! $this->viewerSeesAll();
        $termId = (int) $term->id;
        $pageTtl = TermService::pageTtl($termId);
        $counts = TermService::remember("term_counts:{$termId}:".($public ? 'p' : 's'), fn () => [
            'related' => $this->termService->getRelatedDescriptionCount($termId),
            'actors' => DB::table('object_term_relation')
                ->join('object', 'object_term_relation.object_id', '=', 'object.id')
                ->where('object_term_relation.term_id', $termId)
                ->where('object.class_name', 'QubitActor')->count(),
            'narrower' => DB::table('term')->where('parent_id', $termId)->count(),
            'all' => $this->relatedDescriptionsQuery($termId, false, $public, $culture)->count(),
            'direct' => $this->relatedDescriptionsQuery($termId, true, $public, $culture)->count(),
        ], $pageTtl);
        $relatedDescriptionsCount = $counts['related'];
        $relatedActorCount = $counts['actors'];
        $directCount = $counts['direct'];
        $onlyDirect = $request->has('onlyDirect');

        // Use-for labels
        $useFor = \Illuminate\Support\Facades\DB::table('other_name')
            ->tap(fn ($q) => I18nFallback::join($q, 'other_name_i18n', 'other_name.id', $culture, required: true))
            ->where('other_name.object_id', $term->id)
            ->pluck(I18nFallback::col('other_name_i18n', 'name', 'name'))->toArray();

        // Broader term (parent)
        $broaderTerm = null;
        $parentId = \Illuminate\Support\Facades\DB::table('term')->where('id', $term->id)->value('parent_id');
        if ($parentId) {
            $broaderTerm = \Illuminate\Support\Facades\DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.id', $parentId)
                ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')
                ->first();
        }

        $narrowerCount = $counts['narrower'];

        // Related descriptions (paginated) - include narrower terms unless onlyDirect
        $page = max(1, (int) $request->get('page', 1));
        $limit = 10;
        $sort = $request->get('sort', 'lastUpdated');

        $totalRelated = $onlyDirect ? $counts['direct'] : $counts['all'];
        $orderCol = $sort === 'alphabetic' ? 'information_object_i18n.title' : 'object.updated_at';
        $orderDir = $sort === 'alphabetic' ? 'asc' : 'desc';

        $relatedKey = "term_related:{$termId}:".($public ? 'p' : 's').':'.($onlyDirect ? 1 : 0).":{$orderCol}:{$page}:{$culture}";
        $relatedDescriptions = TermService::remember($relatedKey, fn () => $this->relatedDescriptionsQuery($termId, $onlyDirect, $public, $culture)
            ->select('information_object.id', 'information_object.identifier',
                'information_object.level_of_description_id',
                'information_object_i18n.title',
                'information_object_i18n.scope_and_content',
                'slug.slug', 'object.updated_at')
            ->orderBy($orderCol, $orderDir)
            ->offset(($page - 1) * $limit)->limit($limit)->get()
            ->map(function ($desc) use ($culture) {
                // Level of description name
                $desc->levelName = $desc->level_of_description_id
                    ? DB::table('term_i18n')->where('id', $desc->level_of_description_id)->where('culture', $culture)->value('name')
                    : null;

                // Creator (from event type 111 = creation)
                $creator = DB::table('event')
                    ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $culture, required: true))
                    ->where('event.object_id', $desc->id)
                    ->where('event.type_id', 111)
                    ->whereNotNull('event.actor_id')
                    ->select(I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'))
                    ->first();
                $desc->creatorName = $creator->authorized_form_of_name ?? null;

                // Dates from events
                $dates = DB::table('event')
                    ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $culture))
                    ->where('event.object_id', $desc->id)
                    ->select(I18nFallback::col('event_i18n', 'date', 'date'), 'event.start_date', 'event.end_date')
                    ->first();
                $desc->dateDisplay = $dates->date ?? $dates->start_date ?? null;

                // Get master digital object
                $master = DB::table('digital_object')
                    ->where('object_id', $desc->id)
                    ->whereNull('parent_id')
                    ->first();

                $desc->thumbnail = null;
                $desc->mediaIcon = null;

                if ($master) {
                    // Get thumbnail derivative (usage_id=142, child of master)
                    $thumb = DB::table('digital_object')
                        ->where('parent_id', $master->id)
                        ->where('usage_id', 142)
                        ->select('path', 'name')
                        ->first();

                    if ($thumb) {
                        // Path starts with /uploads/ which nginx aliases to AtoM's uploads dir
                        $desc->thumbnail = ($thumb->path ?? '').($thumb->name ?? '');
                    } else {
                        // No thumbnail - use generic icon image from AtoM
                        $desc->thumbnail = '/generic-icons/'.match ((int) ($master->media_type_id ?? 0)) {
                            135 => 'audio.png',
                            136 => 'image.png',
                            137 => 'video.png',
                            138 => 'text.png',
                            default => 'unknown.png',
                        };
                    }
                }

                return $desc;
            }), $pageTtl);

        // Source notes (type 121)
        $sourceNotes = DB::table('note')->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $culture, required: true))
            ->where('note.object_id', $term->id)->where('note.type_id', 121)
            ->pluck(I18nFallback::col('note_i18n', 'content', 'content'))->toArray();

        // Display notes (type 123)
        $displayNotes = DB::table('note')->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $culture, required: true))
            ->where('note.object_id', $term->id)->where('note.type_id', 123)
            ->pluck(I18nFallback::col('note_i18n', 'content', 'content'))->toArray();

        // Narrower terms (children) with names, slugs, and child count for expand indicator.
        //
        // Both this and the sibling query below are HARD-CAPPED at self::TREE_MAX.
        // They feed a sidebar tree, and an uncapped ->get() on a wide taxonomy is
        // fatal: on atom.theahg.co.za term 110 (the root of taxonomy 30) has
        // 558,715 direct children, so every term page beneath it tried to
        // hydrate half a million rows - each carrying a correlated child_count
        // subquery - and died on "Allowed memory size of 536870912 bytes
        // exhausted (tried to allocate 148914176 bytes)". The view already only
        // ever drew the first 50, so the rest were loaded purely to be thrown
        // away. The true totals go to the view separately so the "... and N
        // more" affordance stays honest, and the List tab (paginated, 25/page)
        // remains the way to see everything.
        $narrowerTotal = $narrowerCount;   // already counted above; don't re-run it
        $narrowerTerms = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->join('slug', 'term.id', '=', 'slug.object_id')
            ->where('term.parent_id', $term->id)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug',
                DB::raw('(SELECT COUNT(*) FROM term WHERE parent_id = term.id) as child_count'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))->limit(self::TREE_MAX)->get();

        // Sibling terms (other children of the same parent) for treeview navigation
        $siblings = collect();
        $siblingsTotal = 0;
        if ($parentId) {
            // Shared by every sibling, so cached per parent (1.7 s for a parent
            // with 559k children).
            $siblingsTotal = TermService::remember("term_children:{$parentId}", fn () => DB::table('term')
                ->where('parent_id', $parentId)->count()) - 1;
        }
        if ($parentId && $siblingsTotal <= self::TREE_WIDE) {
            $siblings = DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.parent_id', $parentId)
                ->where('term.id', '!=', $term->id)
                ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug',
                    DB::raw('(SELECT COUNT(*) FROM term WHERE parent_id = term.id) as child_count'))
                ->orderBy(I18nFallback::col('term_i18n', 'name'))->limit(self::TREE_MAX)->get();
        }

        // List tab: paginated alphabetical list of terms
        // For normal terms: list all in same taxonomy
        // For root/meta terms: list children (which span taxonomies)
        $listPage = max(1, (int) $request->get('listPage', 1));
        $listLimit = 25;
        $listQuery = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->join('slug', 'term.id', '=', 'slug.object_id');

        if ($narrowerTotal > 0 && $term->taxonomy_id == 30) {
            // Root term - show children
            $listQuery->where('term.parent_id', $term->id);
        } else {
            $listQuery->where('term.taxonomy_id', $term->taxonomy_id);
        }

        // Count off `term` alone. The joins above exist to fetch the name and
        // slug for the 25 rows actually displayed; dragging them through the
        // COUNT made it walk 362,095 joined rows for a single number - 2,000ms
        // versus 112ms unjoined, on every term page in the taxonomy.
        $listCount = DB::table('term');
        if ($narrowerTotal > 0 && $term->taxonomy_id == 30) {
            $listCount->where('parent_id', $term->id);
        } else {
            $listCount->where('taxonomy_id', $term->taxonomy_id);
        }
        // The List tab is the same for every term in the taxonomy (3.8 s for
        // page 1 of a 196k-term taxonomy), so it is cached per scope and page.
        $listScope = ($narrowerTotal > 0 && $term->taxonomy_id == 30) ? "p{$termId}" : "t{$term->taxonomy_id}";
        $listTotal = TermService::remember("term_list_total:{$listScope}", fn () => $listCount->count());
        $listTerms = TermService::remember("term_list:{$listScope}:{$culture}:{$listPage}", fn () => $listQuery
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->offset(($listPage - 1) * $listLimit)->limit($listLimit)->get());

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
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.id', $converseId)
                ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')->first();
        }

        // Associated terms (relation type 157)
        $associatedTerms = DB::table('relation')
            ->where(function ($q) use ($term) {
                $q->where('subject_id', $term->id)->orWhere('object_id', $term->id);
            })
            ->where('type_id', 157)->get()
            ->map(function ($rel) use ($term, $culture) {
                $otherId = $rel->subject_id == $term->id ? $rel->object_id : $rel->subject_id;

                return DB::table('term')
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                    ->join('slug', 'term.id', '=', 'slug.object_id')
                    ->where('term.id', $otherId)
                    ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')->first();
            })->filter()->values();

        // Breadcrumb (ancestors)
        $breadcrumb = collect();
        $currentParentId = $parentId;
        while ($currentParentId && $currentParentId != \Illuminate\Support\Facades\DB::table('term')->where('taxonomy_id', $term->taxonomy_id)->whereNull('parent_id')->value('id')) {
            $ancestor = DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.id', $currentParentId)
                ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug', 'term.parent_id')->first();
            if (! $ancestor) {
                break;
            }
            $breadcrumb->prepend($ancestor);
            $currentParentId = $ancestor->parent_id;
        }

        // Prev/next terms in same taxonomy (for navigation)
        $prevTerm = null;
        $nextTerm = null;
        if ($term->name && $listTotal <= self::NAV_MAX) {
            $prevTerm = DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.taxonomy_id', $term->taxonomy_id)
                ->where(I18nFallback::col('term_i18n', 'name'), '<', $term->name)
                ->orderByDesc(I18nFallback::col('term_i18n', 'name'))
                ->select(I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')->first();

            $nextTerm = DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->join('slug', 'term.id', '=', 'slug.object_id')
                ->where('term.taxonomy_id', $term->taxonomy_id)
                ->where(I18nFallback::col('term_i18n', 'name'), '>', $term->name)
                ->orderBy(I18nFallback::col('term_i18n', 'name'))
                ->select(I18nFallback::col('term_i18n', 'name', 'name'), 'slug.slug')->first();
        }

        // Google Maps API key for Place terms
        $mapApiKey = ($term->taxonomy_id == 42 && ! empty($term->code))
            ? (SecretCrypto::reveal((string) DB::table('setting') // #1395(D) decrypt-at-rest
                ->leftJoin('setting_i18n', function ($j) {
                    $j->on('setting.id', '=', 'setting_i18n.id')->where('setting_i18n.culture', '=', 'en');
                })
                ->where('setting.name', 'google_maps_api_key')->whereNull('setting.scope')
                ->value('setting_i18n.value')) ?: null)
            : null;

        // Sort with additional options matching AtoM
        $orderMap = [
            'lastUpdated' => ['object.updated_at', 'desc'],
            'alphabetic' => ['information_object_i18n.title', 'asc'],
            'referenceCode' => ['information_object.identifier', 'asc'],
            'date' => ['information_object.id', 'asc'], // Start date would need event join
        ];

        $iconMap = [42 => 'fa-map-marker-alt', 35 => 'fa-tag', 78 => 'fa-theater-masks', 80 => 'fa-briefcase'];
        $icon = $iconMap[$term->taxonomy_id] ?? 'fa-tag';

        return view('ahg-term-taxonomy::show', [
            'facetPanels' => $this->termService->relatedFacets((int) $term->id, app()->getLocale()),
            'term' => $term,
            'taxonomyName' => $taxonomyName,
            'scopeNote' => $scopeNote,
            'sourceNotes' => $sourceNotes,
            'displayNotes' => $displayNotes,
            'relatedDescriptionsCount' => $relatedDescriptionsCount,
            'useFor' => $useFor,
            'broaderTerm' => $broaderTerm,
            'narrowerCount' => $narrowerCount,
            'narrowerTerms' => $narrowerTerms,
            'narrowerTotal' => $narrowerTotal,
            'siblings' => $siblings ?? collect(),
            'siblingsTotal' => $siblingsTotal ?? 0,
            'treeMax' => self::TREE_MAX,
            'listTerms' => $listTerms,
            'listTotal' => $listTotal,
            'listPage' => $listPage,
            'listLastPage' => max(1, (int) ceil($listTotal / $listLimit)),
            'converseTerm' => $converseTerm,
            'associatedTerms' => $associatedTerms,
            'breadcrumb' => $breadcrumb,
            'prevTerm' => $prevTerm,
            'nextTerm' => $nextTerm,
            'mapApiKey' => $mapApiKey,
            'relatedDescriptions' => $relatedDescriptions,
            'totalRelated' => $totalRelated,
            'relatedActorCount' => $relatedActorCount,
            'directCount' => $directCount,
            'onlyDirect' => $onlyDirect,
            'page' => $page,
            'lastPage' => max(1, (int) ceil($totalRelated / $limit)),
            'sort' => $sort,
            'icon' => $icon,
            // heratio#1854 - community scheme, labels, notes, mappings (ICIP-filtered).
            'community' => (new \AhgTermTaxonomy\Services\CommunityVocabService($culture))->termPanel((int) $term->id, \Illuminate\Support\Facades\Auth::id()),
            // #1388 P1.5 - community-protocol provenance badge (TK/BC label + owner).
            'termProtocol' => ($tp1388 = \AhgCore\Services\TermProtocolService::protocolsForTerm((int) $term->id)->first()),
            // #1388 P1.5 - canonical Local Contexts label metadata (name/description/url) for the badge.
            'termProtocolLabel' => $tp1388 ? \AhgCore\Services\TermProtocolService::labelMeta($tp1388->label_code ?? null) : null,
            // #1388 P1.5 - owning community (authority record) name for the badge.
            'termProtocolOwner' => ($tp1388 && ! empty($tp1388->owner_actor_id))
                ? DB::table('actor_i18n')->where('id', (int) $tp1388->owner_actor_id)->where('culture', $culture)
                    ->value('authorized_form_of_name')
                : null,
        ]);
    }

    /**
     * Descriptions tagged with $termId, or (unless $direct) with one of its
     * narrower terms. The narrower terms are a subquery: a list of ids broke
     * on a term with 559k children ("too many placeholders"). Visitors see
     * published, unrestricted descriptions only; the page listed drafts'
     * titles and scope notes to anyone.
     */
    private function relatedDescriptionsQuery(int $termId, bool $direct, bool $public, string $culture): \Illuminate\Database\Query\Builder
    {
        $ids = \AhgTermTaxonomy\Services\CommunityVocabService::expandForSearch($termId, \Illuminate\Support\Facades\Auth::id());
        $q = DB::table('object_term_relation')
            ->join('information_object', 'object_term_relation.object_id', '=', 'information_object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            // One IN over the term and its children keeps the term_id index in
            // play; "term_id = X OR term_id IN (...)" made MySQL scan every
            // published record instead (30 s timeouts on a 454k-record install).
            // heratio#1854: mapped community / standard terms find the same records.
            ->when($direct,
                fn ($w) => $w->whereIn('object_term_relation.term_id', $ids),
                fn ($w) => $w->whereIn('object_term_relation.term_id', fn ($sub) => $sub->select('id')->from('term')
                    ->whereIn('id', $ids)->orWhere('parent_id', $termId)))
            ->where('object.class_name', 'QubitInformationObject');
        if ($public) {
            $gate = app(\AhgCore\Services\DisclosureGate::class);
            $gate->wherePublished($q);
            $gate->excludeRestricted($q, 'information_object.id');
            \AhgCore\Services\TermProtocolGate::excludeRestrictedRecords($q, 'information_object.id');
        }

        return $q;
    }

    private function viewerSeesAll(): bool
    {
        $u = auth()->user();

        return $u !== null && (\AhgCore\Services\AclService::isAdministrator($u)
            || \AhgCore\Services\AclService::isEditor($u) || \AhgCore\Services\AclService::isContributor($u));
    }

    /**
     * AJAX autocomplete endpoint for terms within a given taxonomy.
     *
     * GET /term/autocomplete?query=...&taxonomy_id=35
     * Returns JSON: [{id: ..., name: ...}, ...]
     */
    public function autocomplete(Request $request)
    {
        $query = $request->get('query', '');
        $taxonomyId = (int) $request->get('taxonomy_id', 0);
        $culture = app()->getLocale();
        $limit = (int) $request->get('limit', 20);

        if (! $taxonomyId) {
            return response()->json([]);
        }

        $results = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', $taxonomyId)
            ->where(function ($w) use ($query) {
                $w->where(I18nFallback::col('term_i18n', 'name'), 'LIKE', '%'.$query.'%');
                // heratio#1847: places match on their other names too.
                $placeIds = (new \AhgTermTaxonomy\Services\PlaceService())->termIdsMatching($query);
                if ($placeIds) {
                    $w->orWhereIn('term.id', $placeIds);
                }
            })
            ->tap(fn ($q) => \AhgCore\Services\TermProtocolGate::addTermVisibilityCriteria($q, 'term.id')) // heratio#1854
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->limit($limit)
            ->get();

        return response()->json($results);
    }

    /**
     * Autocomplete over the taxonomies themselves (used by the ACL editor's
     * Taxonomy tab to add per-taxonomy permission scopes).
     * Shape matches actor/repository/IO autocomplete: [{id, name, slug}].
     */
    public function taxonomyAutocomplete(Request $request)
    {
        $term = $request->get('term', $request->get('query', ''));
        $culture = app()->getLocale();
        $limit = (int) $request->get('limit', 20);

        $rows = DB::table('taxonomy as t')
            ->tap(fn ($q) => I18nFallback::join($q, 'taxonomy_i18n as ti', 't.id', $culture))
            ->leftJoin('slug as s', 's.object_id', '=', 't.id')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(I18nFallback::col('ti', 'name'), 'LIKE', '%'.$term.'%');
            })
            ->whereNotNull(I18nFallback::col('ti', 'name'))
            ->select('t.id', I18nFallback::col('ti', 'name', 'name'), 's.slug')
            ->orderBy(I18nFallback::col('ti', 'name'))
            ->limit($limit)
            ->get();

        return response()->json($rows);
    }

    /**
     * Related authorities sidebar for a term.
     *
     * Lists every actor and repository linked to the term via the generic
     * relation table (relation.subject_id|object_id == term.id) plus the
     * indexed object_term_relation table used by AtoM for facet/sidebar work.
     *
     * Migrated from PSIS TermRelatedAuthoritiesAction (#743).
     */
    public function relatedAuthorities(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $term = $this->termService->getBySlug($slug, $culture);
        if (! $term) {
            abort(404);
        }

        if (! \AhgCore\Services\AclService::hasPermission(\Illuminate\Support\Facades\Auth::id(), 'read', (int) $term->id)) {
            abort(403, 'You do not have permission to view this term.');
        }

        $onlyDirect = $request->has('onlyDirect');
        $page = max(1, (int) $request->get('page', 1));
        $limit = (int) $request->get('limit', SettingHelper::hitsPerPage());
        $sort = $request->get('sort', 'lastUpdated');

        // Walk narrower terms unless the curator restricts to direct only.
        $termIds = [$term->id];
        if (! $onlyDirect) {
            $narrowerIds = DB::table('term')->where('parent_id', $term->id)->pluck('id')->toArray();
            if (! empty($narrowerIds)) {
                $termIds = array_merge($termIds, $narrowerIds);
            }
        }

        // Actors linked via object_term_relation (the index table AtoM
        // populates when an actor is tagged with subject/place/occupation/etc.)
        $actorQuery = DB::table('object_term_relation')
            ->join('actor', 'object_term_relation.object_id', '=', 'actor.id')
            ->join('object', 'actor.id', '=', 'object.id')
            ->leftJoin('actor_i18n', function ($j) use ($culture) {
                $j->on('actor.id', '=', 'actor_i18n.id')
                    ->where('actor_i18n.culture', '=', $culture);
            })
            ->leftJoin('slug', 'actor.id', '=', 'slug.object_id')
            ->whereIn('object_term_relation.term_id', $termIds)
            ->where('object.class_name', 'QubitActor');

        // Repositories: stored as actors with their own description_identifier
        // namespace but indexed the same way via object_term_relation.
        $repositoryQuery = DB::table('object_term_relation')
            ->join('actor', 'object_term_relation.object_id', '=', 'actor.id')
            ->join('object', 'actor.id', '=', 'object.id')
            ->leftJoin('actor_i18n', function ($j) use ($culture) {
                $j->on('actor.id', '=', 'actor_i18n.id')
                    ->where('actor_i18n.culture', '=', $culture);
            })
            ->leftJoin('slug', 'actor.id', '=', 'slug.object_id')
            ->whereIn('object_term_relation.term_id', $termIds)
            ->where('object.class_name', 'QubitRepository');

        $totalActors = (clone $actorQuery)->distinct()->count('actor.id');
        $totalRepositories = (clone $repositoryQuery)->distinct()->count('actor.id');
        $total = $totalActors + $totalRepositories;

        // Order: alphabetic by name, lastUpdated by object.updated_at, identifier by description_identifier.
        $orderMap = [
            'alphabetic' => ['actor_i18n.authorized_form_of_name', 'asc'],
            'identifier' => ['actor.description_identifier', 'asc'],
            'lastUpdated' => ['object.updated_at', 'desc'],
        ];
        [$orderCol, $orderDir] = $orderMap[$sort] ?? $orderMap['lastUpdated'];

        $actors = $actorQuery
            ->select(
                'actor.id',
                'actor.description_identifier',
                'actor.entity_type_id',
                'actor_i18n.authorized_form_of_name',
                'actor_i18n.dates_of_existence',
                'slug.slug',
                'object.updated_at',
            )
            ->distinct()
            ->orderBy($orderCol, $orderDir)
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $repositories = $repositoryQuery
            ->select(
                'actor.id',
                'actor.description_identifier',
                'actor_i18n.authorized_form_of_name',
                'actor_i18n.dates_of_existence',
                'slug.slug',
                'object.updated_at',
            )
            ->distinct()
            ->orderBy($orderCol, $orderDir)
            ->get();

        $taxonomyName = $this->termService->getTaxonomyName($term->taxonomy_id, $culture);

        return view('ahg-term-taxonomy::related-authorities', [
            'term' => $term,
            'taxonomyName' => $taxonomyName,
            'actors' => $actors,
            'repositories' => $repositories,
            'total' => $total,
            'totalActors' => $totalActors,
            'totalRepositories' => $totalRepositories,
            'page' => $page,
            'limit' => $limit,
            'lastPage' => max(1, (int) ceil($totalActors / $limit)),
            'sort' => $sort,
            'onlyDirect' => $onlyDirect,
        ]);
    }

    /**
     * Tree-view JSON endpoint for the per-taxonomy expand/collapse tree.
     *
     * Shape: [{id, text, slug, children: bool}]. The blade view consumes
     * the matching `/term/taxonomy/{id}/tree` route for the full HTML page;
     * AJAX clients hit `/term/taxonomy/{id}/tree.json` for lazy loading.
     *
     * Migrated from PSIS TermTreeViewAction (#743).
     */
    public function treeView(Request $request, int $taxonomyId)
    {
        $culture = app()->getLocale();
        $parentId = $request->get('parent');

        $query = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture))
            ->leftJoin('slug', 'term.id', '=', 'slug.object_id')
            ->where('term.taxonomy_id', $taxonomyId);

        if ($parentId) {
            // Children of an explicit parent term.
            $query->where('term.parent_id', $parentId);
        } else {
            // Top-level terms (parent is the taxonomy root, not another term
            // in the same taxonomy). Use the same NOT-EXISTS pattern that
            // browse() already uses so the two stay in sync.
            $query->whereNotExists(function ($q) use ($taxonomyId) {
                $q->select(DB::raw(1))
                    ->from('term as parent')
                    ->whereColumn('parent.id', 'term.parent_id')
                    ->where('parent.taxonomy_id', $taxonomyId);
            });
        }

        $rows = $query
            ->select(
                'term.id',
                'term.parent_id',
                I18nFallback::col('term_i18n', 'name', 'name'),
                'slug.slug',
                DB::raw('(SELECT COUNT(*) FROM term tc WHERE tc.parent_id = term.id) as child_count'),
            )
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();

        $nodes = $rows->map(fn ($t) => [
            'id' => (int) $t->id,
            'parent_id' => (int) $t->parent_id,
            'text' => (string) ($t->name ?? ''),
            // Fall back to the id when a term has no slug row, so the tree links never
            // render an empty slug (which throws UrlGenerationException on term.show).
            'slug' => (string) ($t->slug ?? '') ?: (string) $t->id,
            'children' => ((int) $t->child_count) > 0,
        ])->values();

        if ($request->wantsJson() || $request->get('format') === 'json') {
            return response()->json([
                'taxonomy_id' => $taxonomyId,
                'parent_id' => $parentId ? (int) $parentId : null,
                'nodes' => $nodes,
            ]);
        }

        $taxonomyName = $this->termService->getTaxonomyName($taxonomyId, $culture);

        return view('ahg-term-taxonomy::tree-view', [
            'taxonomyId' => $taxonomyId,
            'taxonomyName' => $taxonomyName,
            'nodes' => $nodes,
        ]);
    }
}
