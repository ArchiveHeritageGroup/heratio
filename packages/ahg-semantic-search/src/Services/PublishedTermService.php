<?php

/**
 * PublishedTermService - the shared read plumbing behind the public "ways into
 * the collection" term surfaces: ThemeService (subjects), PlaceService (places)
 * and GenreService (genre / form). Private audit H-25 found the three carrying
 * the same ~300 lines; this base holds them once and each subclass keeps only
 * its taxonomy, its names and its own landing shape.
 *
 * What lives here: the table probe, the bounded published-count aggregate over
 * object_term_relation -> term (taxonomy-gated, root excluded, publication
 * status 158 / 160 via EXISTS), one term's detail page, the paginated record
 * slice, record / label / scope-note hydration, the GLAM browse deep link and
 * the active culture.
 *
 * STRICTLY read-only: never writes, never ALTERs, never calls AI, adds no table.
 * Every path is guarded so a missing table degrades to an empty result rather
 * than a 500. International, jurisdiction-neutral: labels come from the data.
 *
 * @author     Johan Pieterse
 * @copyright  Plain Sailing Information Systems
 * @license    AGPL-3.0-or-later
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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

abstract class PublishedTermService
{
    /** Catalogue root id, never surfaced as a real record. */
    protected const ROOT_ID = 1;

    /** Publication-status type_id and the "published" status_id in the status table. */
    protected const PUBLICATION_TYPE_ID = 158;

    protected const PUBLISHED_STATUS_ID = 160;

    /** Default + ceiling for the per-term paginated record list. */
    public const PER_PAGE = 24;

    public const MAX_PER_PAGE = 60;

    /** The taxonomy whose terms this surface counts (35 subject, 42 place, 78 genre). */
    abstract protected function taxonomyId(): int;

    /** Log prefix, e.g. "genres". */
    abstract protected function logTag(): string;

    /** Translated noun for an unnamed term's fallback label, e.g. __('Genre'). */
    abstract protected function termNoun(): string;

    /** The GLAM browse filter parameter for this taxonomy, e.g. "genre". */
    abstract protected function browseParam(): string;

    /**
     * Are the tables this surface needs present? Every path gates on this so a
     * fresh (un-booted) install renders the empty-state rather than fataling.
     */
    public function available(): bool
    {
        try {
            return Schema::hasTable('object_term_relation')
                && Schema::hasTable('term')
                && Schema::hasTable('term_i18n');
        } catch (\Throwable $e) {
            $this->logFailure('table probe failed', $e);

            return false;
        }
    }

    /**
     * The GLAM-browse deep link for one term - the single canonical browse page
     * (ahg-display) with this taxonomy's filter. url()-relative, never a
     * hardcoded host.
     */
    public function browseUrl(int $termId): string
    {
        return url('/glam/browse?'.$this->browseParam().'='.$termId);
    }

    /**
     * The bounded aggregate behind every landing list: group the published
     * object<->term links of this taxonomy by term, count distinct records, keep
     * the busiest (count desc, term id asc), clamped to 1..$max. Never throws -
     * degrades to [] and logs "<tag> <$what> failed".
     *
     * @return array<int,object>  rows of {term_id, record_count}
     */
    protected function publishedTermCounts(int $limit, int $max, string $what): array
    {
        if (! $this->available()) {
            return [];
        }

        $limit = max(1, min($limit, $max));

        try {
            return DB::table('object_term_relation as otr')
                ->join('term as t', function ($j) {
                    $j->on('t.id', '=', 'otr.term_id')
                        ->where('t.taxonomy_id', '=', $this->taxonomyId());
                })
                ->whereRaw('otr.object_id <> ?', [self::ROOT_ID])
                ->whereExists(fn ($q) => $this->publishedGate($q))
                ->groupBy('otr.term_id')
                ->select('otr.term_id', DB::raw('COUNT(DISTINCT otr.object_id) AS record_count'))
                ->orderByDesc('record_count')
                ->orderBy('otr.term_id')
                ->limit($limit)
                ->get()
                ->all();
        } catch (\Throwable $e) {
            $this->logFailure($what.' failed', $e);

            return [];
        }
    }

    /**
     * Aggregate rows as {term_id, label, record_count}, labels in the active
     * culture with a "<Noun> #id" fallback. Callers append their own keys.
     *
     * @param  array<int,object>  $rows
     * @return array<int,array{term_id:int,label:string,record_count:int}>
     */
    protected function labelledCounts(array $rows): array
    {
        $labels = $this->termLabels(array_map(static fn ($r) => (int) $r->term_id, $rows), $this->culture());

        return array_map(fn ($row) => [
            'term_id' => (int) $row->term_id,
            'label' => $labels[(int) $row->term_id] ?? $this->fallbackLabel((int) $row->term_id),
            'record_count' => (int) $row->record_count,
        ], $rows);
    }

    /**
     * One term in full: label + scope note, total published-record count and
     * one bounded page of those records (clamped to MAX_PER_PAGE). Null when the
     * term is missing, belongs to another taxonomy, or has no published records.
     * $noun names the term in the count-failure log line ("genre", "theme" ...).
     * Read-only; never throws.
     *
     * @return array<string,mixed>|null
     */
    protected function termDetail(int $termId, int $page, int $perPage, string $noun): ?array
    {
        if (! $this->available() || $termId <= 0 || $termId === self::ROOT_ID) {
            return null;
        }

        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $page = max(1, $page);
        $culture = $this->culture();

        // The term must exist AND belong to this taxonomy; an id from another
        // vocabulary is rejected here.
        try {
            $inTaxonomy = DB::table('term')
                ->where('id', $termId)
                ->where('taxonomy_id', $this->taxonomyId())
                ->exists();
        } catch (\Throwable $e) {
            $this->logFailure('term probe failed for '.$termId, $e);

            return null;
        }

        if (! $inTaxonomy) {
            return null;
        }

        $label = $this->termLabels([$termId], $culture)[$termId] ?? $this->fallbackLabel($termId);
        $note = $this->termNote($termId, $culture);

        // Total published records of this term (cheap COUNT DISTINCT).
        try {
            $total = (int) DB::table('object_term_relation as otr')
                ->where('otr.term_id', $termId)
                ->whereRaw('otr.object_id <> ?', [self::ROOT_ID])
                ->whereExists(fn ($q) => $this->publishedGate($q))
                ->distinct()
                ->count('otr.object_id');
        } catch (\Throwable $e) {
            $this->logFailure($noun.' count failed for '.$termId, $e);
            $total = 0;
        }

        if ($total <= 0) {
            return null;
        }

        return [
            'term_id' => $termId,
            'label' => $label,
            'note' => $note,
            'total' => $total,
            'records' => $this->publishedRecords($termId, ($page - 1) * $perPage, $perPage, $culture, 'records page'),
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) max(1, (int) ceil($total / $perPage)),
            'browse_url' => $this->browseUrl($termId),
        ];
    }

    /**
     * A bounded slice of PUBLISHED records of a term, ordered by record id for a
     * stable sequence, hydrated to {id,title,slug}. $offset null means no
     * OFFSET clause at all. Never throws - degrades to [] and logs
     * "<tag> <$what> failed for <id>".
     *
     * @return array<int,array{id:int,title:string,slug:?string}>
     */
    protected function publishedRecords(int $termId, ?int $offset, int $limit, string $culture, string $what): array
    {
        try {
            $ids = DB::table('object_term_relation as otr')
                ->where('otr.term_id', $termId)
                ->whereRaw('otr.object_id <> ?', [self::ROOT_ID])
                ->whereExists(fn ($sub) => $this->publishedGate($sub))
                ->groupBy('otr.object_id')
                ->orderBy('otr.object_id')
                ->when($offset !== null, fn ($q) => $q->offset($offset))
                ->limit($limit)
                ->pluck('otr.object_id')
                ->map(fn ($v) => (int) $v)
                ->filter(fn ($v) => $v > 0)
                ->values()
                ->all();
        } catch (\Throwable $e) {
            $this->logFailure($what.' failed for '.$termId, $e);

            return [];
        }

        if (empty($ids)) {
            return [];
        }

        return $this->hydrateRecords($ids, $culture);
    }

    /** The EXISTS sub-select that keeps only published records (status 158 = 160). */
    private function publishedGate($q): void
    {
        $q->select(DB::raw(1))
            ->from('status')
            ->whereRaw('status.object_id = otr.object_id')
            ->where('status.type_id', self::PUBLICATION_TYPE_ID)
            ->where('status.status_id', self::PUBLISHED_STATUS_ID);
    }

    /**
     * Turn a small list of information_object ids into {id,title,slug} rows for
     * the record links. One bounded query each over the i18n title and the slug
     * table; preserves the incoming id order. Read-only; never throws.
     *
     * @param  array<int,int>  $ids
     * @return array<int,array{id:int,title:string,slug:?string}>
     */
    protected function hydrateRecords(array $ids, string $culture): array
    {
        if (empty($ids)) {
            return [];
        }

        $titles = [];
        $slugs = [];

        try {
            if (Schema::hasTable('information_object_i18n')) {
                // Prefer the requested culture; fall back to any row per id.
                $rows = DB::table('information_object_i18n')
                    ->whereIn('id', $ids)
                    ->select('id', 'culture', 'title')
                    ->get();
                $titles = $this->preferCulture($rows, 'title', $culture);
            }
        } catch (\Throwable $e) {
            $this->logFailure('title hydrate failed', $e);
        }

        try {
            if (Schema::hasTable('slug')) {
                $rows = DB::table('slug')->whereIn('object_id', $ids)->select('object_id', 'slug')->get();
                foreach ($rows as $r) {
                    $slugs[(int) $r->object_id] = (string) $r->slug;
                }
            }
        } catch (\Throwable $e) {
            $this->logFailure('slug hydrate failed', $e);
        }

        $out = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            $out[] = [
                'id' => $id,
                'title' => $titles[$id] ?? (__('Record').' #'.$id),
                'slug' => $slugs[$id] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Resolve term labels for a set of term ids, preferring the active culture and
     * falling back to any available row. One bounded query. Read-only; never
     * throws.
     *
     * @param  array<int,int>  $termIds
     * @return array<int,string>  term_id => label
     */
    protected function termLabels(array $termIds, string $culture): array
    {
        $termIds = array_values(array_unique(array_filter(array_map('intval', $termIds), fn ($v) => $v > 0)));
        if (empty($termIds)) {
            return [];
        }

        try {
            $rows = DB::table('term_i18n')
                ->whereIn('id', $termIds)
                ->select('id', 'culture', 'name')
                ->get();

            return $this->preferCulture($rows, 'name', $culture);
        } catch (\Throwable $e) {
            $this->logFailure('term labels failed', $e);

            return [];
        }
    }

    /**
     * id => trimmed non-empty $field, the requested culture winning over
     * whichever row came first.
     */
    private function preferCulture(iterable $rows, string $field, string $culture): array
    {
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r->id;
            $value = trim((string) ($r->{$field} ?? ''));
            if ($value === '') {
                continue;
            }
            if (! isset($out[$id]) || (string) $r->culture === $culture) {
                $out[$id] = $value;
            }
        }

        return $out;
    }

    /**
     * A scope note for one term, if the deployment carries term notes. The base
     * schema keeps optional scope notes in note rows; we read them best-effort and
     * degrade to null. Read-only; never throws.
     */
    protected function termNote(int $termId, string $culture): ?string
    {
        try {
            if (! Schema::hasTable('note') || ! Schema::hasTable('note_i18n')) {
                return null;
            }
            $noteIds = DB::table('note')->where('object_id', $termId)->limit(5)->pluck('id')->all();
            if (empty($noteIds)) {
                return null;
            }
            $rows = DB::table('note_i18n')->whereIn('id', $noteIds)->select('culture', 'content')->get();
            $best = null;
            foreach ($rows as $r) {
                $content = trim((string) ($r->content ?? ''));
                if ($content === '') {
                    continue;
                }
                if ($best === null || (string) $r->culture === $culture) {
                    $best = $content;
                }
            }

            return $best;
        } catch (\Throwable $e) {
            $this->logFailure('term note failed for '.$termId, $e);

            return null;
        }
    }

    protected function fallbackLabel(int $termId): string
    {
        return $this->termNoun().' #'.$termId;
    }

    /**
     * The active UI culture, defaulting to English. Used to prefer localised term
     * labels and record titles.
     */
    protected function culture(): string
    {
        try {
            $loc = (string) app()->getLocale();

            return $loc !== '' ? $loc : 'en';
        } catch (\Throwable $e) {
            return 'en';
        }
    }

    private function logFailure(string $what, \Throwable $e): void
    {
        Log::info('['.$this->logTag().'] '.$what.': '.$e->getMessage());
    }
}
