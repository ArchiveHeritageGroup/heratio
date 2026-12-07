<?php

/**
 * SemanticTermServicesCharacterisationTest - pins the public behaviour of the
 * three "ways into the collection" term services (GenreService, PlaceService,
 * ThemeService) so their shared read plumbing can live in one place (private
 * audit H-25) without changing a label, a count, a URL or a page of records.
 *
 * Each case seeds its own published / draft records and terms, calls every
 * public method, keeps only the rows that belong to the seed (so other data in
 * the test database cannot move the result), replaces generated ids with
 * labels and compares with tests/fixtures/semantic-term-services.json. Record
 * a new golden with RECORD_SNAPSHOTS=1.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgSemanticSearch\Services\GenreService;
use AhgSemanticSearch\Services\PlaceService;
use AhgSemanticSearch\Services\ThemeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SemanticTermServicesCharacterisationTest extends TestCase
{
    use DatabaseTransactions;

    /** id => label */
    private array $map = [];

    public static function services(): array
    {
        return [
            'genre' => ['genre', 78, 42],
            'place' => ['place', 42, 78],
            'theme' => ['theme', 35, 42],
        ];
    }

    #[DataProvider('services')]
    public function test_public_api(string $kind, int $taxonomy, int $otherTaxonomy): void
    {
        app()->setLocale('en');
        $t = $this->seedTerms($taxonomy, $otherTaxonomy);
        $svc = match ($kind) {
            'genre' => new GenreService,
            'place' => new PlaceService,
            'theme' => new ThemeService,
        };
        [$top, $list, $one] = match ($kind) {
            'genre' => ['topGenres', 'genreList', 'genre'],
            'place' => ['topPlaces', 'placeList', 'place'],
            'theme' => ['topThemes', 'themeList', 'theme'],
        };

        $out = [
            'available' => $svc->available(),
            'top_default' => $this->mine($svc->$top()),
            'top_1' => count($svc->$top(1)),
            'top_0_clamped_to_1' => count($svc->$top(0)),
            'list_default' => $this->mine($svc->$list()),
            'list_huge_clamped' => count($svc->$list(100000)) <= 120,
            'detail_a_p1' => $svc->$one($t['A'], 1, 2),
            'detail_a_p2' => $svc->$one($t['A'], 2, 2),
            'detail_a_p9' => $svc->$one($t['A'], 9, 2),
            'detail_a_page0_huge_per_page' => $svc->$one($t['A'], 0, 100000),
            'detail_b' => $svc->$one($t['B']),
            'detail_d_no_label' => $svc->$one($t['D']),
            'detail_c_draft_only' => $svc->$one($t['C']),
            'detail_other_taxonomy' => $svc->$one($t['X']),
            'detail_zero' => $svc->$one(0),
            'detail_root' => $svc->$one(1),
            'browse_url' => $svc->browseUrl($t['A']),
        ];
        if ($kind !== 'theme') {
            $out['detail_url'] = $kind === 'genre' ? $svc->genreUrl($t['A']) : $svc->placeUrl($t['A']);
        }
        app()->setLocale('fr');
        $out['detail_b_fr'] = $svc->$one($t['B']);
        $out['top_fr'] = $this->mine($svc->$top());
        app()->setLocale('en');

        $this->assertSnapshot($kind, $this->norm($out));
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $key, int $status, array $titles, bool $slug = true): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en']);
        foreach ($titles as $culture => $title) {
            DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => $culture, 'title' => $title]);
        }
        if ($slug) {
            DB::table('slug')->insert(['object_id' => $id, 'slug' => 'h25-svc-'.$key]);
        }
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => $status]);
        $this->map[$id] = $key;

        return $id;
    }

    private function term(string $key, int $taxonomy, array $names): int
    {
        $id = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'source_culture' => 'en']);
        foreach ($names as $culture => $name) {
            DB::table('term_i18n')->insert(['id' => $id, 'culture' => $culture, 'name' => $name]);
        }
        $this->map[$id] = $key;

        return $id;
    }

    private function link(int $record, int $term): void
    {
        DB::table('object_term_relation')->insert(['id' => $this->obj('QubitObjectTermRelation'), 'object_id' => $record, 'term_id' => $term]);
    }

    private function seedTerms(int $taxonomy, int $otherTaxonomy): array
    {
        $r = [
            1 => $this->record('r1', 160, ['en' => 'Record one', 'fr' => 'Fiche un']),
            2 => $this->record('r2', 160, ['fr' => 'Seulement francais']),
            3 => $this->record('r3', 160, ['en' => '   ']),
            4 => $this->record('r4', 160, ['en' => 'No slug'], false),
            5 => $this->record('r5', 160, ['en' => 'Record five']),
            6 => $this->record('r6', 159, ['en' => 'Draft']),
        ];
        $t = [
            'A' => $this->term('A', $taxonomy, ['fr' => 'Alpha fr']),
            'B' => $this->term('B', $taxonomy, ['en' => 'Bravo', 'fr' => 'Bravo fr']),
            'C' => $this->term('C', $taxonomy, ['en' => 'Charlie']),
            'D' => $this->term('D', $taxonomy, ['en' => '']),
            'X' => $this->term('X', $otherTaxonomy, ['en' => 'Other taxonomy']),
        ];
        foreach ([1, 2, 3, 4, 6] as $i) {
            $this->link($r[$i], $t['A']);
        }
        $this->link(1, $t['A']); // the root is never counted
        $this->link($r[1], $t['B']);
        $this->link($r[5], $t['B']);
        $this->link($r[6], $t['C']);
        $this->link($r[5], $t['D']);
        $this->link($r[1], $t['X']);
        foreach (['fr' => 'Note fr', 'en' => 'Note en'] as $culture => $text) {
            $nid = DB::table('note')->insertGetId(['object_id' => $t['A'], 'type_id' => null, 'source_culture' => 'en']);
            DB::table('note_i18n')->insert(['id' => $nid, 'culture' => $culture, 'content' => $text]);
        }

        return $t;
    }

    /** Only the rows for seeded terms, in the order the service returned them. */
    private function mine(array $rows): array
    {
        return array_values(array_filter($rows, fn ($row) => isset($this->map[(int) $row['term_id']])));
    }

    private function norm($v)
    {
        if (is_array($v)) {
            return array_map(fn ($x) => $this->norm($x), $v);
        }
        if (is_int($v) && isset($this->map[$v])) {
            return '@'.$this->map[$v];
        }
        if (is_string($v)) {
            foreach ($this->map as $id => $label) {
                $v = preg_replace('/(?<!\d)'.$id.'(?!\d)/', '@'.$label, $v);
            }
            $v = str_replace(url('/'), '<base>', $v);
        }

        return $v;
    }

    private function assertSnapshot(string $case, $actual): void
    {
        $file = base_path('tests/fixtures/semantic-term-services.json');
        $all = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        $actual = json_decode(json_encode($actual), true);
        if (getenv('RECORD_SNAPSHOTS')) {
            $all[$case] = $actual;
            ksort($all);
            file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }
        $this->assertArrayHasKey($case, $all, "No golden for $case - run with RECORD_SNAPSHOTS=1");
        $this->assertSame($all[$case], $actual, "$case differs from its golden");
    }
}
