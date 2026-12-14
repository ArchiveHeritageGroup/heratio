<?php

namespace AhgGallery\Services;

use AhgCore\Constants\TermId;
use AhgCore\Services\MediaProtection;
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * The gallery's artists: artist profiles, plus the creators of gallery artworks
 * (linked authority records and creators entered only as a name). The page used
 * to list profiles only, so it stayed empty while artworks had creators.
 */
class GalleryArtistIndex
{
    /** The artist of an artwork (museum_metadata as mm): the form saves creator_display, imports creator_identity. */
    public const ARTIST_NAME = "COALESCE(NULLIF(mm.creator_display, ''), mm.creator_identity)";

    /** @return array{results: array<int,array>, total: int, page: int, limit: int} */
    public function list(array $params, string $culture = 'en'): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = max(1, (int) ($params['limit'] ?? 30));
        $q = mb_strtolower(trim((string) ($params['subquery'] ?? '')));

        $rows = array_merge($this->profiles(), $this->linkedCreators($culture), $this->namedCreators());
        $seen = [];
        $rows = array_values(array_filter($rows, function ($r) use (&$seen) {
            $k = mb_strtolower(trim((string) $r['display_name']));
            if ($k === '' || isset($seen[$k])) {
                return false;
            }

            return $seen[$k] = true;
        }));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, fn ($r) => str_contains(mb_strtolower($r['display_name'].' '.($r['nationality'] ?? '').' '.($r['medium_specialty'] ?? '').' '.($r['movement_style'] ?? '')), $q)));
        }
        // Entries without the sorted value (names taken from artworks) go last; ties by name.
        $column = ['lastUpdated' => 'updated_at', 'nationality' => 'nationality'][$params['sort'] ?? ''] ?? null;
        usort($rows, function ($a, $b) use ($column) {
            $byName = strcasecmp($a['sort'] ?? $a['display_name'], $b['sort'] ?? $b['display_name']);
            if ($column === null) {
                return $byName;
            }
            [$x, $y] = [(string) ($a[$column] ?? ''), (string) ($b[$column] ?? '')];
            if (($x === '') !== ($y === '')) {
                return $x === '' ? 1 : -1;
            }

            return ($column === 'updated_at' ? strcmp($y, $x) : strcasecmp($x, $y)) ?: $byName;
        });

        return ['results' => array_slice($rows, ($page - 1) * $limit, $limit), 'total' => count($rows), 'page' => $page, 'limit' => $limit];
    }

    /** Gallery artworks the current user may see (visitors: published only). */
    private function artworks()
    {
        $q = DB::table('display_object_config as d')->where('d.object_type', 'gallery')->select('d.object_id');
        if (! MediaProtection::isStaff()) {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('status')->whereColumn('status.object_id', 'd.object_id')
                ->where('status.type_id', 158)->where('status.status_id', 160));
        }

        return $q;
    }

    private function profiles(): array
    {
        // Staff also see inactive artists, or an artist made inactive could not be found to be made active again.
        $types = \AhgCore\Support\DropdownOptions::resolve('artist_type', []);

        return DB::table('gallery_artist')->when(! MediaProtection::isStaff(), fn ($q) => $q->where('is_active', 1))->get()->map(fn ($r) => (array) $r + [
            'artist_type_label' => $types[$r->artist_type] ?? $r->artist_type,
            'url' => route('gallery.artists.show', $r->id), 'source' => 'Profile', 'artworks' => null, 'sort' => $r->sort_name ?: $r->display_name,
        ])->all();
    }

    private function linkedCreators(string $culture): array
    {
        $profiled = DB::table('gallery_artist')->whereNotNull('actor_id')->pluck('actor_id')->all();

        return DB::table('event as e')
            ->joinSub($this->artworks(), 'aw', 'aw.object_id', '=', 'e.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'e.actor_id', $culture, required: true))
            ->leftJoin('slug as s', 's.object_id', '=', 'e.actor_id')
            ->where('e.type_id', TermId::EVENT_TYPE_CREATION)->whereNotNull('e.actor_id')
            ->whereNotIn('e.actor_id', $profiled ?: [0])
            ->groupBy('e.actor_id', 's.slug')
            ->select('e.actor_id', 's.slug', DB::raw('MAX('.I18nFallback::col('actor_i18n', 'authorized_form_of_name')->getValue(DB::connection()->getQueryGrammar()).') as name'), DB::raw('COUNT(DISTINCT e.object_id) as n'))
            ->get()
            ->map(fn ($r) => ['display_name' => $r->name, 'url' => $r->slug ? url('/actor/'.$r->slug) : null, 'source' => 'Authority record', 'artworks' => (int) $r->n])
            ->all();
    }

    private function namedCreators(): array
    {
        return DB::table('museum_metadata as mm')
            ->joinSub($this->artworks(), 'aw', 'aw.object_id', '=', 'mm.object_id')
            ->selectRaw('TRIM('.self::ARTIST_NAME.') as name, COUNT(*) as n')
            ->whereRaw(self::ARTIST_NAME.' IS NOT NULL')
            ->groupByRaw('TRIM('.self::ARTIST_NAME.')')
            ->get()
            ->filter(fn ($r) => trim((string) $r->name) !== '')
            ->map(fn ($r) => ['display_name' => $r->name, 'url' => url('/gallery/browse').'?subquery='.rawurlencode($r->name), 'source' => 'Name on artworks', 'artworks' => (int) $r->n])
            ->values()->all();
    }
}
