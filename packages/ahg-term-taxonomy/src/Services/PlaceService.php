<?php

/**
 * heratio#1847 - places as one model, with dated names, a dated hierarchy
 * and an accepted authority link.
 *
 * The place term (taxonomy 42) owns the place. Its RiC place (ric_place with
 * term_id) follows it: syncFromTerm() runs on every term create and update,
 * so the name is edited once. Coordinates and the authority URI live on the
 * RiC place. Names other than the preferred one are kept in ahg_place_name
 * with type, language and dates; the term's "use for" labels count as
 * undated variants.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTermTaxonomy\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlaceService
{
    public const PLACE_TAXONOMY = 42;

    public function __construct(private ?string $culture = null)
    {
        $this->culture ??= app()->getLocale() ?: 'en';
    }

    public function installed(): bool
    {
        return Schema::hasTable('ahg_place_name');
    }

    public function isPlace(int $termId): bool
    {
        return (int) DB::table('term')->where('id', $termId)->value('taxonomy_id') === self::PLACE_TAXONOMY;
    }

    private function termName(int $termId, ?string $culture = null): ?string
    {
        return DB::table('term_i18n')->where('id', $termId)
            ->orderByRaw('culture = ? desc', [$culture ?? $this->culture])->value('name');
    }

    /** The RiC place row for a place term, or null. */
    public function ricPlace(int $termId): ?object
    {
        return Schema::hasTable('ric_place') ? DB::table('ric_place')->where('term_id', $termId)->orderBy('id')->first() : null;
    }

    /**
     * Keep the RiC place in step with its term: make it when missing, and
     * copy the preferred name across. Nothing happens for other taxonomies.
     */
    public function syncFromTerm(int $termId, ?string $culture = null): ?int
    {
        if (! $this->isPlace($termId) || ! class_exists(\AhgRic\Services\RicEntityService::class) || ! Schema::hasTable('ric_place')) {
            return null;
        }
        $culture ??= $this->culture;
        $name = $this->termName($termId, $culture);
        $place = $this->ricPlace($termId);
        if (! $place) {
            return (new \AhgRic\Services\RicEntityService($culture))->createPlace(['name' => $name, 'term_id' => $termId]);
        }
        DB::table('ric_place_i18n')->updateOrInsert(['id' => $place->id, 'culture' => $culture], ['name' => $name]);

        return (int) $place->id;
    }

    /** Remove the RiC place of a term that is being deleted. */
    public function forgetTerm(int $termId): void
    {
        $place = $this->ricPlace($termId);
        if ($place && class_exists(\AhgRic\Services\RicEntityService::class)) {
            (new \AhgRic\Services\RicEntityService($this->culture))->deletePlace((int) $place->id);
        }
        if ($this->installed()) {
            DB::table('ahg_place_name')->where('term_id', $termId)->delete();
            DB::table('ahg_place_hierarchy')->where('term_id', $termId)->orWhere('parent_term_id', $termId)->delete();
            DB::table('ahg_place_authority')->where('term_id', $termId)->delete();
        }
    }

    public function nameTypes(): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', 'place_name_type')->where('is_active', 1)
            ->orderBy('sort_order')->pluck('label', 'code')->all();
    }

    /** Dated names of a place (not the preferred term name). */
    public function names(int $termId): array
    {
        return $this->installed()
            ? DB::table('ahg_place_name')->where('term_id', $termId)->orderByRaw('start_date is null')->orderBy('start_date')->orderBy('id')->get()->all()
            : [];
    }

    public function addName(int $termId, array $data, ?int $userId = null): int
    {
        if (! empty($data['is_preferred'])) {
            DB::table('ahg_place_name')->where('term_id', $termId)->update(['is_preferred' => 0]);
        }

        return (int) DB::table('ahg_place_name')->insertGetId([
            'term_id' => $termId, 'name' => trim((string) $data['name']), 'language' => $data['language'] ?? null,
            'name_type' => $data['name_type'] ?? null, 'start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null,
            'is_preferred' => ! empty($data['is_preferred']), 'note' => $data['note'] ?? null,
            'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function removeName(int $termId, int $nameId): void
    {
        DB::table('ahg_place_name')->where('term_id', $termId)->where('id', $nameId)->delete();
    }

    /**
     * Every name a place is known by: preferred term name, dated names and
     * the term's use-for labels.
     */
    public function allNames(int $termId): array
    {
        $names = array_filter([$this->termName($termId)]);
        foreach ($this->names($termId) as $n) {
            $names[] = $n->name;
        }
        $names = array_merge($names, DB::table('other_name')->join('other_name_i18n', 'other_name_i18n.id', '=', 'other_name.id')
            ->where('other_name.object_id', $termId)->pluck('other_name_i18n.name')->all());

        return array_values(array_unique(array_filter(array_map('trim', $names))));
    }

    /** Place term ids any of whose names contain the text. */
    public function termIdsMatching(string $text): array
    {
        if (! $this->installed() || trim($text) === '') {
            return [];
        }

        return DB::table('ahg_place_name')->where('name', 'like', '%'.$text.'%')->distinct()->pluck('term_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * The name a place bore on a date: a dated name whose range covers it,
     * else the preferred term name. Null date gives the current name.
     */
    public function nameAt(int $termId, ?string $date): string
    {
        $current = (string) $this->termName($termId);
        if (! $date || ! $this->installed()) {
            return $current;
        }
        $d = substr($date, 0, 10);
        if (strlen($d) === 4) {
            $d .= '-07-01';
        }
        $hit = DB::table('ahg_place_name')->where('term_id', $termId)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $d))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $d))
            ->where(fn ($q) => $q->whereNotNull('start_date')->orWhereNotNull('end_date'))
            ->orderByDesc('is_preferred')->orderByDesc('start_date')->value('name');

        return $hit ?: $current;
    }

    public function hierarchy(int $termId): array
    {
        if (! $this->installed()) {
            return [];
        }

        return DB::table('ahg_place_hierarchy as h')
            ->leftJoin('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'h.parent_term_id')->where('ti.culture', $this->culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'h.parent_term_id')
            ->where('h.term_id', $termId)->orderBy('h.start_date')
            ->select('h.*', 'ti.name as parent_name', 'slug.slug as parent_slug')->get()->all();
    }

    public function addParent(int $termId, int $parentTermId, array $data): int
    {
        if ($parentTermId === $termId || ! $this->isPlace($parentTermId)) {
            throw new \InvalidArgumentException('The parent must be another place.');
        }

        return (int) DB::table('ahg_place_hierarchy')->insertGetId([
            'term_id' => $termId, 'parent_term_id' => $parentTermId, 'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null, 'note' => $data['note'] ?? null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function removeParent(int $termId, int $id): void
    {
        DB::table('ahg_place_hierarchy')->where('term_id', $termId)->where('id', $id)->delete();
    }

    /** Set coordinates by hand (blank clears them). */
    public function setCoordinates(int $termId, ?float $lat, ?float $lng): void
    {
        $placeId = $this->syncFromTerm($termId);
        if ($placeId) {
            DB::table('ric_place')->where('id', $placeId)->update(['latitude' => $lat, 'longitude' => $lng]);
        }
    }

    /**
     * Search GeoNames and Wikidata for candidates. Each result: source,
     * external_id, external_uri, authorized_name, latitude, longitude, detail.
     */
    public function lookup(string $query): array
    {
        $out = [];
        $adapters = [
            \AhgAuthorityResolution\Services\Lookup\Adapters\GeoNamesAdapter::class,
            \AhgAuthorityResolution\Services\Lookup\Adapters\WikidataAdapter::class,
        ];
        foreach ($adapters as $class) {
            if (! class_exists($class)) {
                continue;
            }
            try {
                foreach (app($class)->search($query, 'PLACE', 5) as $r) {
                    $f = $r['fields'] ?? [];
                    $out[] = [
                        'source' => $r['source'] ?? class_basename($class), 'external_id' => $r['external_id'] ?? null,
                        'external_uri' => $r['external_uri'] ?? null, 'authorized_name' => $r['authorized_name'] ?? null,
                        'latitude' => $f['latitude'] ?? null, 'longitude' => $f['longitude'] ?? null,
                        'detail' => trim(implode(', ', array_filter([$f['admin_region'] ?? null, $f['country'] ?? null, $r['history_snippet'] ?? null]))),
                    ];
                }
            } catch (\Throwable $e) {
                // one source failing must not hide the other
            }
        }

        return array_values(array_filter($out, fn ($r) => ! empty($r['external_uri'])));
    }

    /** The archivist accepts a match: the authority URI and coordinates go on the place. */
    public function acceptMatch(int $termId, array $match, ?int $userId): void
    {
        $placeId = $this->syncFromTerm($termId);
        if (! $placeId) {
            throw new \InvalidArgumentException('Not a place.');
        }
        DB::transaction(function () use ($termId, $match, $userId, $placeId) {
            $update = ['authority_uri' => $match['external_uri']];
            if (is_numeric($match['latitude'] ?? null) && is_numeric($match['longitude'] ?? null)) {
                $update['latitude'] = (float) $match['latitude'];
                $update['longitude'] = (float) $match['longitude'];
            }
            DB::table('ric_place')->where('id', $placeId)->update($update);
            DB::table('ahg_place_authority')->insert([
                'term_id' => $termId, 'source' => (string) ($match['source'] ?? 'lookup'), 'external_id' => $match['external_id'] ?? null,
                'uri' => $match['external_uri'], 'matched_name' => $match['authorized_name'] ?? null,
                'latitude' => $update['latitude'] ?? null, 'longitude' => $update['longitude'] ?? null,
                'accepted_by' => $userId, 'accepted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function acceptedMatches(int $termId): array
    {
        return $this->installed() ? DB::table('ahg_place_authority')->where('term_id', $termId)->orderByDesc('accepted_at')->get()->all() : [];
    }
}
