<?php

/**
 * ActorBrowseService - Service for Heratio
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

namespace AhgActorManage\Services;

use AhgCore\Constants\TermId;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\BrowseService;
use AhgCore\Traits\WithCultureFallback;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class ActorBrowseService extends BrowseService
{
    use WithCultureFallback;

    protected function getTable(): string
    {
        return 'actor';
    }

    protected function getI18nTable(): string
    {
        return 'actor_i18n';
    }

    protected function getI18nNameColumn(): string
    {
        return 'authorized_form_of_name';
    }

    /**
     * Override the parent's applySort / applySearch to reference the COALESCE
     * of the two cultural i18n joins instead of `actor_i18n.<col>` (which the
     * parent assumes from the old single-INNER-JOIN shape).
     */
    protected function applySort($query, string $sort, string $sortDir)
    {
        $coalesceName = 'COALESCE(actor_cur.authorized_form_of_name, actor_fb.authorized_form_of_name)';
        switch ($sort) {
            case 'alphabetic':
                $query->orderByRaw("{$coalesceName} {$sortDir}");
                break;
            case 'identifier':
                $query->orderBy('actor.description_identifier', $sortDir);
                $query->orderByRaw("{$coalesceName} {$sortDir}");
                break;
            case 'lastUpdated':
            default:
                $query->orderBy('object.updated_at', $sortDir);
                break;
        }

        return $query;
    }

    /** Actor occupations (78, used here before, is Genre). */
    public const OCCUPATION_TAXONOMY = 80;

    /** Taxonomy of the ways one authority record relates to another. */
    public const ACTOR_RELATION_TYPE_TAXONOMY = 55;

    /** Advanced search field => the text it searches (current language, else the fallback). */
    private const SEARCH_FIELDS = [
        'authorizedFormOfName' => "COALESCE(actor_cur.authorized_form_of_name, actor_fb.authorized_form_of_name, '')",
        'datesOfExistence' => "COALESCE(actor_cur.dates_of_existence, actor_fb.dates_of_existence, '')",
        'history' => "COALESCE(actor_cur.history, actor_fb.history, '')",
        'places' => "COALESCE(actor_cur.places, actor_fb.places, '')",
        'legalStatus' => "COALESCE(actor_cur.legal_status, actor_fb.legal_status, '')",
        'generalContext' => "COALESCE(actor_cur.general_context, actor_fb.general_context, '')",
        'institutionResponsibleIdentifier' => "COALESCE(actor_cur.institution_responsible_identifier, actor_fb.institution_responsible_identifier, '')",
        'sources' => "COALESCE(actor_cur.sources, actor_fb.sources, '')",
        'descriptionIdentifier' => "COALESCE(actor.description_identifier, '')",
    ];

    /** Advanced search field => the other_name types it searches (parallel; other and standardised). */
    private const NAME_TYPES = ['parallelNames' => '148', 'otherNames' => '149, 165'];

    private static function like(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }

    protected function applySearch($query, string $subquery)
    {
        if ($subquery !== '') {
            $query->whereRaw(
                'COALESCE(actor_cur.authorized_form_of_name, actor_fb.authorized_form_of_name) LIKE ?',
                ["%{$subquery}%"]
            );
        }

        return $query;
    }

    protected function getBaseSelect(): array
    {
        // i18n columns are emitted via COALESCE(cur, fb) by getBaseJoins()
        // below - see WithCultureFallback. Non-i18n columns stay direct.
        return [
            'actor.id',
            DB::raw('COALESCE(actor_cur.authorized_form_of_name, actor_fb.authorized_form_of_name) AS name'),
            'actor.entity_type_id',
            'actor.description_identifier as identifier',
            DB::raw('COALESCE(actor_cur.dates_of_existence, actor_fb.dates_of_existence) AS dates_of_existence'),
            DB::raw('COALESCE(actor_cur.history, actor_fb.history) AS history'),
            'object.updated_at',
            'slug.slug',
            // The thumbnail derivative (usage 142) as a full web path, folder + file name.
            // It read usage 113 and the folder only, so no authority list ever showed a thumbnail.
            DB::raw('(SELECT CONCAT(do_thumb.path, do_thumb.name) FROM digital_object do_master JOIN digital_object do_thumb ON do_thumb.parent_id = do_master.id AND do_thumb.usage_id = '.\AhgCore\Services\DigitalObjectService::USAGE_THUMBNAIL.' WHERE do_master.object_id = actor.id LIMIT 1) as thumbnail_path'),
        ];
    }

    protected function getBaseJoins($query)
    {
        // Culture-fallback: LEFT JOIN current locale + LEFT JOIN fallback (en),
        // so a record with only English actor_i18n still appears when the user
        // is browsing in af / xh / zu / etc. Required for the SA-language launch.
        // See WithCultureFallback trait.
        $this->joinI18nWithFallback($query, 'actor_i18n', 'actor', aliasPrefix: 'actor');

        $query
            ->join('object', 'actor.id', '=', 'object.id')
            ->join('slug', 'actor.id', '=', 'slug.object_id')
            ->where('object.class_name', 'QubitActor')
            ->where('actor.id', '!=', 3)  // Exclude root actor
            ->where('actor.id', '!=', 4)  // Exclude default actor
            // Show the row if EITHER the current-culture name OR the fallback
            // name is non-empty. Without this guard the page would show blank
            // rows for actors that have no name in either locale.
            ->where(function ($q) {
                $q->where(function ($qq) {
                    $qq->whereNotNull('actor_cur.authorized_form_of_name')
                        ->where('actor_cur.authorized_form_of_name', '!=', '');
                })->orWhere(function ($qq) {
                    $qq->whereNotNull('actor_fb.authorized_form_of_name')
                        ->where('actor_fb.authorized_form_of_name', '!=', '');
                });
            });

        // Hide stub actors from public (unauthenticated) users
        if (AhgSettingsService::getBool('authority_hide_stubs_from_public', true) && ! auth()->check()) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('ahg_actor_completeness')
                    ->whereColumn('ahg_actor_completeness.actor_id', 'actor.id')
                    ->where('ahg_actor_completeness.completeness_score', '<', 20);
            });
        }

        // Draft / embargoed authority records are hidden from guests + non-editors
        // (editors/admins bypass inside the helper).
        \AhgCore\Services\AclService::addActorVisibilityCriteria($query, 'actor.id');

        return $query;
    }

    public function browse(array $params): array
    {
        $result = parent::browse($params);

        // Batch resolve entity type names
        if (! empty($result['hits'])) {
            $entityTypeIds = array_filter(array_unique(array_column($result['hits'], 'entity_type_id')));
            $entityTypeNames = [];
            if (! empty($entityTypeIds)) {
                $names = DB::table('term_i18n')
                    ->whereIn('id', $entityTypeIds)
                    ->where('culture', $this->culture)
                    ->pluck('name', 'id');
                $entityTypeNames = $names->toArray();
            }
            $result['entityTypeNames'] = $entityTypeNames;
        }

        return $result;
    }

    /**
     * Get language facets for sidebar.
     * Returns array of [lang_code => ['name' => ..., 'count' => ...]]
     */
    public function getLanguageFacets(): array
    {
        $rows = DB::table('actor_i18n')
            ->join('actor', 'actor_i18n.id', '=', 'actor.id')
            ->join('object', 'actor.id', '=', 'object.id')
            ->where('object.class_name', 'QubitActor')
            ->where('actor.id', '!=', 3)
            ->where('actor.id', '!=', 4)
            ->whereNotNull('actor_i18n.authorized_form_of_name')
            ->where('actor_i18n.authorized_form_of_name', '!=', '')
            ->select('actor_i18n.culture', DB::raw('COUNT(*) as cnt'))
            ->groupBy('actor_i18n.culture')
            ->orderBy('actor_i18n.culture')
            ->get();

        $facets = [];
        foreach ($rows as $r) {
            $langName = locale_get_display_language($r->culture, 'en') ?: $r->culture;
            $facets[$r->culture] = [
                'name' => ucfirst($langName),
                'count' => $r->cnt,
            ];
        }

        return $facets;
    }

    /**
     * Get entity type facet counts for sidebar.
     * Returns array of [term_id => ['name' => ..., 'count' => ...]]
     */
    public function getEntityTypeFacets(): array
    {
        // Entity type term IDs: 131=Corporate body, 132=Person, 133=Family (taxonomy_id=32)
        $rows = DB::table('actor')
            ->select('actor.entity_type_id', DB::raw('COUNT(*) as cnt'))
            ->join('object', 'actor.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
            ->where('object.class_name', 'QubitActor')
            ->where('actor.id', '!=', 3)
            ->where('actor.id', '!=', 4)
            ->whereNotNull('actor.entity_type_id')
            ->whereNotNull(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), '!=', '')
            ->groupBy('actor.entity_type_id')
            ->get();

        $facets = [];
        foreach ($rows as $row) {
            $name = DB::table('term_i18n')
                ->where('id', $row->entity_type_id)
                ->where('culture', $this->culture)
                ->value('name');

            if ($name) {
                $facets[$row->entity_type_id] = [
                    'name' => $name,
                    'count' => $row->cnt,
                ];
            }
        }

        return $facets;
    }

    /**
     * Get "Maintained by" (repository) facets.
     */
    public function getMaintainedByFacets(): array
    {
        $rows = DB::table('relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as repo_name', 'relation.object_id', $this->culture, required: true))
            // The maintaining-repository link (actor -> repository), as ActorController saves it.
            // It used the name-access-point type, so the facet listed people, not repositories.
            ->where('relation.type_id', TermId::RELATION_MAINTAINING_REPOSITORY)
            ->select('relation.object_id as id', I18nFallback::col('repo_name', 'authorized_form_of_name', 'name'), DB::raw('COUNT(DISTINCT relation.subject_id) as cnt'))
            ->groupBy('relation.object_id', I18nFallback::col('repo_name', 'authorized_form_of_name'))
            ->orderBy(I18nFallback::col('repo_name', 'authorized_form_of_name'))
            ->get();
        $facets = [];
        foreach ($rows as $r) {
            if ($r->name) {
                $facets[$r->id] = ['name' => $r->name, 'count' => $r->cnt];
            }
        }

        return $facets;
    }

    /**
     * Get occupation facets from object_term_relation.
     */
    public function getOccupationFacets(): array
    {
        $rows = DB::table('object_term_relation')
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $this->culture, required: true))
            ->join('actor', 'object_term_relation.object_id', '=', 'actor.id')
            ->where('term.taxonomy_id', self::OCCUPATION_TAXONOMY)
            ->where('actor.id', '!=', 3)->where('actor.id', '!=', 4)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), DB::raw('COUNT(DISTINCT object_term_relation.object_id) as cnt'))
            ->groupBy('term.id', I18nFallback::col('term_i18n', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();
        $facets = [];
        foreach ($rows as $r) {
            if ($r->name) {
                $facets[$r->id] = ['name' => $r->name, 'count' => $r->cnt];
            }
        }

        return $facets;
    }

    /**
     * Get place facets.
     */
    public function getPlaceFacets(): array
    {
        $rows = DB::table('object_term_relation')
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $this->culture, required: true))
            ->join('actor', 'object_term_relation.object_id', '=', 'actor.id')
            ->where('term.taxonomy_id', 42)
            ->where('actor.id', '!=', 3)->where('actor.id', '!=', 4)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), DB::raw('COUNT(DISTINCT object_term_relation.object_id) as cnt'))
            ->groupBy('term.id', I18nFallback::col('term_i18n', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->limit(20)
            ->get();
        $facets = [];
        foreach ($rows as $r) {
            if ($r->name) {
                $facets[$r->id] = ['name' => $r->name, 'count' => $r->cnt];
            }
        }

        return $facets;
    }

    /**
     * Get subject facets.
     */
    public function getSubjectFacets(): array
    {
        $rows = DB::table('object_term_relation')
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $this->culture, required: true))
            ->join('actor', 'object_term_relation.object_id', '=', 'actor.id')
            ->where('term.taxonomy_id', 35)
            ->where('actor.id', '!=', 3)->where('actor.id', '!=', 4)
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'), DB::raw('COUNT(DISTINCT object_term_relation.object_id) as cnt'))
            ->groupBy('term.id', I18nFallback::col('term_i18n', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->limit(20)
            ->get();
        $facets = [];
        foreach ($rows as $r) {
            if ($r->name) {
                $facets[$r->id] = ['name' => $r->name, 'count' => $r->cnt];
            }
        }

        return $facets;
    }

    /**
     * Get media type facets (actors with digital objects).
     */
    public function getMediaTypeFacets(): array
    {
        $rows = DB::table('digital_object')
            ->join('actor', 'digital_object.object_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'digital_object.media_type_id', $this->culture, required: true))
            ->where('actor.id', '!=', 3)->where('actor.id', '!=', 4)
            ->select('digital_object.media_type_id as id', I18nFallback::col('term_i18n', 'name', 'name'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('digital_object.media_type_id', I18nFallback::col('term_i18n', 'name'))
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->get();
        $facets = [];
        foreach ($rows as $r) {
            if ($r->name) {
                $facets[$r->id] = ['name' => $r->name, 'count' => $r->cnt];
            }
        }

        return $facets;
    }

    /**
     * Get total actor count (excluding root/default).
     */
    public function getTotalCount(): int
    {
        return DB::table('actor')
            ->join('object', 'actor.id', '=', 'object.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
            ->where('object.class_name', 'QubitActor')
            ->where('actor.id', '!=', 3)
            ->where('actor.id', '!=', 4)
            ->whereNotNull(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), '!=', '')
            ->count();
    }

    /** The four relationship categories and the types under them, for the advanced search. */
    public function getRelationTypes(): \Illuminate\Support\Collection
    {
        return DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $this->culture, required: true))
            ->where('term.taxonomy_id', self::ACTOR_RELATION_TYPE_TAXONOMY)
            ->orderBy('term.id')
            ->get(['term.id', 'term.parent_id', I18nFallback::col('term_i18n', 'name', 'name')]);
    }

    /**
     * Get repositories for the advanced search dropdown.
     */
    public function getRepositories(): array
    {
        return DB::table('repository')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $this->culture, required: true))
            ->join('slug', 'repository.id', '=', 'slug.object_id')
            ->whereNotNull(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), '!=', '')
            ->orderBy(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
            ->get()
            ->toArray();
    }

    /**
     * Apply advanced filters to the browse query.
     */
    protected function applyFilters($query, array $params)
    {
        // Entity type filter
        if (! empty($params['entityType'])) {
            $query->where('actor.entity_type_id', (int) $params['entityType']);
        }

        // Repository filter - actors related to a specific repository via event table
        if (! empty($params['repository'])) {
            $repoId = (int) $params['repository'];
            $query->whereExists(function ($sub) use ($repoId) {
                $sub->select(DB::raw(1))
                    ->from('event')
                    ->join('information_object', 'event.object_id', '=', 'information_object.id')
                    ->whereColumn('event.actor_id', 'actor.id')
                    ->where('information_object.repository_id', $repoId);
            });
        }

        // "Maintained by" facet - actors whose maintaining repository is this one.
        if (! empty($params['maintainedBy'])) {
            $repoId = (int) $params['maintainedBy'];
            $query->whereExists(function ($sub) use ($repoId) {
                $sub->select(DB::raw(1))
                    ->from('relation')
                    ->whereColumn('relation.subject_id', 'actor.id')
                    ->where('relation.object_id', $repoId)
                    ->where('relation.type_id', TermId::RELATION_MAINTAINING_REPOSITORY);
            });
        }

        // Has digital object
        if (! empty($params['hasDigitalObject'])) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('digital_object')
                    ->whereColumn('digital_object.object_id', 'actor.id');
            });
        }

        // Sidebar facets: the same links the facet counts are made from.
        if (! empty($params['languages'])) {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('actor_i18n as lang_i18n')
                ->whereColumn('lang_i18n.id', 'actor.id')
                ->where('lang_i18n.culture', (string) $params['languages'])
                ->where('lang_i18n.authorized_form_of_name', '!=', ''));
        }
        foreach (['occupation', 'place', 'subject'] as $facet) {
            if (! empty($params[$facet])) {
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('object_term_relation')
                    ->whereColumn('object_term_relation.object_id', 'actor.id')
                    ->where('object_term_relation.term_id', (int) $params[$facet]));
            }
        }
        if (! empty($params['mediaType'])) {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('digital_object')
                ->whereColumn('digital_object.object_id', 'actor.id')
                ->where('digital_object.media_type_id', (int) $params['mediaType']));
        }

        // Relationship to another authority record, whichever side it was entered from.
        $relatedType = (int) ($params['relatedType'] ?? 0);
        $relatedName = trim((string) ($params['relatedAuthority'] ?? ''));
        if ($relatedType || $relatedName !== '') {
            $query->whereExists(function ($sub) use ($relatedType, $relatedName) {
                $sub->select(DB::raw(1))
                    ->from('relation as rel')
                    ->join('term as rel_type', 'rel_type.id', '=', 'rel.type_id')
                    ->join('actor as other', 'other.id', '=', DB::raw('IF(rel.subject_id = actor.id, rel.object_id, rel.subject_id)'))
                    ->where('rel_type.taxonomy_id', self::ACTOR_RELATION_TYPE_TAXONOMY)
                    ->where(fn ($q) => $q->whereColumn('rel.subject_id', 'actor.id')->orWhereColumn('rel.object_id', 'actor.id'));
                if ($relatedType) {
                    $sub->where(fn ($q) => $q->where('rel.type_id', $relatedType)->orWhere('rel_type.parent_id', $relatedType));
                }
                if ($relatedName !== '') {
                    $sub->whereExists(fn ($n) => $n->select(DB::raw(1))->from('actor_i18n as other_i18n')
                        ->whereColumn('other_i18n.id', 'other.id')
                        ->where('other_i18n.authorized_form_of_name', 'LIKE', self::like($relatedName)));
                    // a hidden record's name must not be confirmed by searching for it
                    \AhgCore\Services\AclService::addActorVisibilityCriteria($sub, 'other.id');
                }
            });
        }

        // Empty field filter
        $empty = (string) ($params['emptyField'] ?? '');
        if (isset(self::SEARCH_FIELDS[$empty])) {
            $query->whereRaw('TRIM('.self::SEARCH_FIELDS[$empty].") = ''");
        }

        // Advanced search criteria (sq0, sf0, so0, sq1, sf1, so1, ...), read left to right.
        $sql = '';
        $bind = [];
        for ($i = 0; $i < 10; $i++) {
            $term = trim((string) ($params["sq{$i}"] ?? ''));
            if ($term === '') {
                continue;
            }
            $field = (string) ($params["sf{$i}"] ?? '');
            if (isset(self::NAME_TYPES[$field])) {
                $part = 'EXISTS (SELECT 1 FROM other_name crit_on JOIN other_name_i18n crit_oni ON crit_oni.id = crit_on.id WHERE crit_on.object_id = actor.id AND crit_on.type_id IN ('.self::NAME_TYPES[$field].') AND crit_oni.name LIKE ?)';
                $bind[] = self::like($term);
            } else {
                $cols = isset(self::SEARCH_FIELDS[$field]) ? [self::SEARCH_FIELDS[$field]] : array_values(self::SEARCH_FIELDS);
                $part = '('.implode(' OR ', array_map(fn ($c) => "{$c} LIKE ?", $cols)).')';
                array_push($bind, ...array_fill(0, count($cols), self::like($term)));
            }
            $bool = $params["so{$i}"] ?? 'and';
            $part = $bool === 'not' ? "NOT {$part}" : $part;
            $sql = $sql === '' ? $part : "({$sql} ".($bool === 'or' ? 'OR' : 'AND')." {$part})";
        }
        if ($sql !== '') {
            $query->whereRaw($sql, $bind);
        }

        return $query;
    }

    /**
     * Override parent browse to support advanced filters.
     */
    public function browseAdvanced(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = max(1, min(100, (int) ($params['limit'] ?? 30)));
        $skip = ($page - 1) * $limit;
        $sort = $params['sort'] ?: 'alphabetic';
        // `?:` (Elvis) coalesces empty string + null. `??` only catches null,
        // and the controller defaults sortDir to '' (not null), so plain `??`
        // leaves it empty and Eloquent's orderBy throws "Order direction must
        // be 'asc' or 'desc'". Apply the same fix to any sibling Browse service.
        $sortDir = $params['sortDir'] ?: (($sort === 'lastUpdated') ? 'desc' : 'asc');
        // SECURITY: the direction reaches the SQL text; only asc/desc may pass.
        $sortDir = strtolower((string) $sortDir) === 'desc' ? 'desc' : 'asc';
        $subquery = trim($params['subquery'] ?? '');

        try {
            $query = DB::table($this->getTable());
            $query = $this->getBaseJoins($query);
            $query->select($this->getBaseSelect());

            $query = $this->applySearch($query, $subquery);
            $query = $this->applyFilters($query, $params);

            $total = $query->count();
            $query = $this->applySort($query, $sort, $sortDir);
            $rows = $query->skip($skip)->take($limit)->get();

            $hits = [];
            foreach ($rows as $row) {
                $hits[] = $this->transformRow($row);
            }

            $result = [
                'hits' => $hits,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ];

            // Batch resolve entity type names
            $entityTypeIds = array_filter(array_unique(array_column($hits, 'entity_type_id')));
            $entityTypeNames = [];
            if (! empty($entityTypeIds)) {
                $names = DB::table('term_i18n')
                    ->whereIn('id', $entityTypeIds)
                    ->where('culture', $this->culture)
                    ->pluck('name', 'id');
                $entityTypeNames = $names->toArray();
            }
            $result['entityTypeNames'] = $entityTypeNames;

            return $result;
        } catch (\Exception $e) {
            \Log::error(static::class.' browseAdvanced error: '.$e->getMessage());

            return ['hits' => [], 'total' => 0, 'page' => $page, 'limit' => $limit, 'entityTypeNames' => []];
        }
    }

    protected function transformRow($row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name ?? '',
            'entity_type_id' => $row->entity_type_id ?? null,
            'identifier' => $row->identifier ?? '',
            'dates_of_existence' => $row->dates_of_existence ?? '',
            'history' => $row->history ?? '',
            'updated_at' => $row->updated_at ?? '',
            'slug' => $row->slug ?? '',
            'thumbnail_path' => $row->thumbnail_path ?? '',
        ];
    }
}
