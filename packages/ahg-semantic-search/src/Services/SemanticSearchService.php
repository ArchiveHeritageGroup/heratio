<?php

/**
 * SemanticSearchService - Service for Heratio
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

namespace AhgSemanticSearch\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SemanticSearchService
{
    public function getDashboardStats(): array
    {
        return [
            'total_terms' => DB::table('ahg_thesaurus_term')->count(),
            'active_terms' => DB::table('ahg_thesaurus_term')->where('is_active', 1)->count(),
            'search_logs' => DB::table('ahg_semantic_search_log')->count(),
            'sync_logs' => DB::table('ahg_thesaurus_sync_log')->count(),
        ];
    }

    public function getConfig(string $key, $default = null)
    {
        $row = DB::table('ahg_settings')
            ->where('setting_group', 'semantic_search')
            ->where('setting_key', $key)
            ->first();

        return $row ? $row->setting_value : $default;
    }

    public function setConfig(string $key, $value): void
    {
        DB::table('ahg_settings')->updateOrInsert(
            ['setting_group' => 'semantic_search', 'setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => now()]
        );
    }

    public function getAllConfig(): array
    {
        $rows = DB::table('ahg_settings')
            ->where('setting_group', 'semantic_search')
            ->get(['setting_key', 'setting_value']);

        $config = [];
        foreach ($rows as $row) {
            $config[$row->setting_key] = $row->setting_value;
        }

        return $config;
    }

    // Terms
    // Canonical AtoM table `ahg_thesaurus_term` - columns: term, normalized_term,
    // language, source, source_id, is_active, etc.
    public function getTerms(array $filters = []): \Illuminate\Support\Collection
    {
        $query = DB::table('ahg_thesaurus_term');

        // synonym_count is rendered on the term list and was never computed, so
        // every term showed 0 synonyms however many it had (#1478). Correlated
        // subquery, so a term with none still lists and no row is duplicated.
        if (Schema::hasTable('ahg_thesaurus_synonym')) {
            $query->select('ahg_thesaurus_term.*')->selectSub(
                DB::table('ahg_thesaurus_synonym')
                    ->whereColumn('ahg_thesaurus_synonym.term_id', 'ahg_thesaurus_term.id')
                    ->selectRaw('COUNT(*)'),
                'synonym_count'
            );
        }

        if (! empty($filters['search'])) {
            $query->where('term', 'LIKE', '%'.$filters['search'].'%');
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->orderBy('term')->get();
    }

    public function getTerm(int $id): ?object
    {
        return DB::table('ahg_thesaurus_term')->where('id', $id)->first();
    }

    public function getTermSynonyms(int $termId): \Illuminate\Support\Collection
    {
        return DB::table('ahg_thesaurus_synonym')->where('term_id', $termId)
            ->orderByDesc('weight')->orderBy('synonym_text')->get();
    }

    // Model and date only - the vector itself is never needed on a page.
    public function getTermEmbedding(int $termId): ?object
    {
        if (! Schema::hasTable('ahg_thesaurus_embedding')) {
            return null;
        }

        return DB::table('ahg_thesaurus_embedding')->where('term_id', $termId)
            ->first(['model', 'embedding_dimension', 'created_at']);
    }

    public function createTerm(array $data): int
    {
        $data['created_at'] = now();
        $data['updated_at'] = now();

        return DB::table('ahg_thesaurus_term')->insertGetId($data);
    }

    public function updateTerm(int $id, array $data): void
    {
        $data['updated_at'] = now();
        DB::table('ahg_thesaurus_term')->where('id', $id)->update($data);
    }

    public function deleteTerm(int $id): bool
    {
        DB::table('ahg_thesaurus_synonym')->where('term_id', $id)->delete();

        return DB::table('ahg_thesaurus_term')->where('id', $id)->delete() > 0;
    }

    /**
     * Sync terms from AtoM's `term` + `term_i18n` into `ahg_thesaurus_term`
     * and log the run into `ahg_thesaurus_sync_log`.
     *
     * @return array{success: bool, synced: int, skipped: int, duration_ms: int}
     */
    public function syncTerms(): array
    {
        $start = microtime(true);
        $startedAt = now();
        $synced = 0;
        $skipped = 0;

        DB::table('term as t')
            ->leftJoin('term_i18n as i', function ($j) {
                $j->on('i.id', '=', 't.id')->where('i.culture', '=', app()->getLocale());
            })
            ->select(['t.id', 't.taxonomy_id', 'i.name'])
            ->whereNotNull('i.name')
            ->orderBy('t.id')
            ->chunk(500, function ($rows) use (&$synced, &$skipped) {
                foreach ($rows as $row) {
                    $exists = DB::table('ahg_thesaurus_term')
                        ->where('source', 'atom')
                        ->where('source_id', (string) $row->id)
                        ->exists();
                    if ($exists) {
                        $skipped++;

                        continue;
                    }
                    DB::table('ahg_thesaurus_term')->insert([
                        'term' => (string) $row->name,
                        'normalized_term' => mb_strtolower((string) $row->name),
                        'language' => app()->getLocale(),
                        'source' => 'atom',
                        'source_id' => (string) $row->id,
                        'domain' => $row->taxonomy_id ? ('taxonomy_'.$row->taxonomy_id) : null,
                        'is_active' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $synced++;
                }
            });

        $durationMs = (int) round((microtime(true) - $start) * 1000);

        // Canonical `ahg_thesaurus_sync_log` schema: source, sync_type, status,
        // terms_processed, terms_added, terms_updated, started_at, completed_at.
        DB::table('ahg_thesaurus_sync_log')->insert([
            'source' => 'atom',
            'sync_type' => 'term_import',
            'status' => 'success',
            'terms_processed' => $synced + $skipped,
            'terms_added' => $synced,
            'terms_updated' => 0,
            'started_at' => $startedAt,
            'completed_at' => now(),
            'created_at' => now(),
        ]);

        return [
            'success' => true,
            'synced' => $synced,
            'skipped' => $skipped,
            'duration_ms' => $durationMs,
        ];
    }

    // Clears only the given user's own search history; without a user it
    // clears nothing (it used to clear every user's rows, and the wrong table).
    public function clearSearchHistory(?int $userId = null): int
    {
        if (! $userId) {
            return 0;
        }

        return DB::table('search_history')->where('user_id', $userId)->delete();
    }

    // Search Logs - the semantic query log `ahg_semantic_search_log` (original and
    // expanded query, result count, time). `saved_search_log` is the saved-search
    // notification run log and holds no query text.
    public function getSearchLogs(array $filters = []): \Illuminate\Support\Collection
    {
        $query = DB::table('ahg_semantic_search_log');

        if (! empty($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date'].' 23:59:59');
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get();
    }

    // Most frequent original queries in the semantic query log.
    public function getPopularSearches(int $limit = 20): \Illuminate\Support\Collection
    {
        return DB::table('ahg_semantic_search_log')
            ->selectRaw('original_query, COUNT(*) as count')
            ->groupBy('original_query')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();
    }

    // Sync Logs
    public function getSyncLogs(): \Illuminate\Support\Collection
    {
        return DB::table('ahg_thesaurus_sync_log')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    // Templates - the search templates offered on the search pages (`search_template`).
    public function getTemplates(): \Illuminate\Support\Collection
    {
        return DB::table('search_template')->orderBy('category')->orderBy('sort_order')->orderBy('name')->get();
    }

    public function getTemplate(int $id): ?object
    {
        return DB::table('search_template')->where('id', $id)->first();
    }

    /**
     * Creates ($id null) or updates a search template from validated form data.
     * A blank slug is made from the name, numbered when already taken.
     */
    public function saveTemplate(?int $id, array $data, int $userId): int
    {
        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $stem = \Illuminate\Support\Str::slug($data['name']) ?: 'template';
            $slug = $stem;
            for ($n = 2; DB::table('search_template')->where('slug', $slug)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(); $n++) {
                $slug = $stem.'-'.$n;
            }
        }
        $data['slug'] = $slug;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['updated_at'] = now();

        if ($id) {
            DB::table('search_template')->where('id', $id)->update($data);

            return $id;
        }

        return DB::table('search_template')->insertGetId($data + ['created_by' => $userId ?: null, 'created_at' => now()]);
    }

    // Saved Searches (canonical AtoM table `saved_search`)
    public function getSavedSearches(?int $userId = null): \Illuminate\Support\Collection
    {
        $query = DB::table('saved_search');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->orderByDesc('created_at')->get();
    }

    // ========================================================================
    // Query Expansion (uses ahg_thesaurus_term + ahg_thesaurus_synonym)
    // ========================================================================

    /**
     * Expand a search query with synonyms from the thesaurus.
     * Ported from AtoM ahgSemanticSearchPlugin ThesaurusService::expandQuery()
     */
    public function expandQuery(string $query, string $language = 'en'): array
    {
        $minWeight = (float) $this->getConfig('semantic_min_weight', 0.6);
        $expansionLimit = (int) $this->getConfig('semantic_expansion_limit', 5);

        $words = $this->tokenize($query);
        $expandedTerms = [];

        foreach ($words as $word) {
            if (mb_strlen($word) < 3) {
                continue;
            }

            $synonyms = $this->getThesaurusSynonyms($word, $language, $minWeight, $expansionLimit);

            if (! empty($synonyms)) {
                $expandedTerms[$word] = array_column($synonyms, 'text');
            }
        }

        $allSynonyms = [];
        foreach ($expandedTerms as $syns) {
            $allSynonyms = array_merge($allSynonyms, $syns);
        }
        $allSynonyms = array_unique($allSynonyms);

        $expandedQuery = $query;
        if (! empty($allSynonyms)) {
            $expandedQuery .= ' '.implode(' ', $allSynonyms);
        }

        return [
            'original_query' => $query,
            'expanded_query' => $expandedQuery,
            'expanded_terms' => $expandedTerms,
            'expansion_count' => count($allSynonyms),
        ];
    }

    protected function getThesaurusSynonyms(string $term, string $language, float $minWeight, int $limit): array
    {
        $normalized = mb_strtolower(trim($term));
        $synonyms = [];

        // Find the thesaurus term
        $termRecord = DB::table('ahg_thesaurus_term')
            ->where('term', $normalized)
            ->where('language', $language)
            ->where('is_active', true)
            ->first();

        if ($termRecord) {
            // Get direct synonyms
            $direct = DB::table('ahg_thesaurus_synonym')
                ->where('term_id', $termRecord->id)
                ->where('is_active', true)
                ->where('weight', '>=', $minWeight)
                ->orderByDesc('weight')
                ->limit($limit)
                ->get();

            foreach ($direct as $syn) {
                $synonyms[$syn->synonym_text] = [
                    'text' => $syn->synonym_text,
                    'weight' => (float) $syn->weight,
                ];
            }
        }

        // Reverse synonyms (where this term is listed as a synonym of another)
        $reverse = DB::table('ahg_thesaurus_synonym as s')
            ->join('ahg_thesaurus_term as t', 's.term_id', '=', 't.id')
            ->where('s.synonym_text', $normalized)
            ->where('s.is_bidirectional', true)
            ->where('s.is_active', true)
            ->where('t.is_active', true)
            ->where('t.language', $language)
            ->where('s.weight', '>=', $minWeight)
            ->select('t.term as text', 's.weight')
            ->limit($limit)
            ->get();

        foreach ($reverse as $rev) {
            if (! isset($synonyms[$rev->text])) {
                $synonyms[$rev->text] = [
                    'text' => $rev->text,
                    'weight' => (float) $rev->weight,
                ];
            }
        }

        uasort($synonyms, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        return array_slice(array_values($synonyms), 0, $limit);
    }

    protected function tokenize(string $query): array
    {
        $query = preg_replace('/[^\w\s]/u', ' ', $query);
        $query = preg_replace('/[_-]+/', ' ', $query);
        $words = preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY);

        $stopWords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by'];

        return array_filter($words, fn ($w) => ! in_array(strtolower($w), $stopWords));
    }

    // History
    // The signed-in user's own searches only (`search_history`); without a user
    // it returns nothing rather than every user's searches.
    public function getSearchHistory(?int $userId = null): \Illuminate\Support\Collection
    {
        if (! $userId) {
            return collect();
        }

        return DB::table('search_history')->where('user_id', $userId)
            ->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get();
    }
}
