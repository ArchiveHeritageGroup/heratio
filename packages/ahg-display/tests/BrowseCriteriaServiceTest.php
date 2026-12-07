<?php

/**
 * BrowseCriteriaServiceTest - the advanced-search criteria rows (heratio#1765)
 * after their move out of DisplayController (audit H-26). The end-to-end
 * result counts stay in tests/Feature/GlamBrowseCriteriaTest.php; this pins
 * the parsing and the SQL shape.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgDisplay\Tests;

use AhgDisplay\Services\BrowseCriteriaService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrowseCriteriaServiceTest extends TestCase
{
    private BrowseCriteriaService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new BrowseCriteriaService;
    }

    public function test_rows_are_read_in_order_with_blanks_dropped_and_ops_normalised(): void
    {
        $rows = $this->svc->parseRows([
            'sq' => ['alpha', '  ', ['nested'], 'beta', 'gamma'],
            'so' => ['and', 'or', 'or', 'NOT', 'xor'],
            'sf' => ['title', '', '', '', 'creatorSearch'],
        ]);

        $this->assertSame([
            ['op' => 'and', 'field' => 'title', 'text' => 'alpha'],
            ['op' => 'not', 'field' => '', 'text' => 'beta'],
            ['op' => 'and', 'field' => 'creatorSearch', 'text' => 'gamma'],
        ], $rows);
    }

    public function test_numbered_parameters_from_older_links_are_appended(): void
    {
        $rows = $this->svc->parseRows(['sq' => ['one'], 'sq0' => 'two', 'so0' => 'or', 'sq3' => 'three', 'sf3' => 'identifier', 'sq4' => '  ']);

        $this->assertSame([
            ['op' => 'and', 'field' => '', 'text' => 'one'],
            ['op' => 'or', 'field' => '', 'text' => 'two'],
            ['op' => 'and', 'field' => 'identifier', 'text' => 'three'],
        ], $rows);
    }

    public function test_a_term_is_cut_to_255_characters(): void
    {
        $this->assertSame(255, mb_strlen($this->svc->parseRows(['sq' => [str_repeat('é', 300)]])[0]['text']));
    }

    public function test_no_rows_leaves_the_query_alone(): void
    {
        $q = DB::table('information_object as io');
        $this->svc->apply($q, [], fn () => $this->fail('no any-field search expected'));
        $this->assertSame([], $q->wheres);
    }

    public function test_rows_combine_left_to_right_and_unknown_fields_use_the_any_field_search(): void
    {
        $anyField = [];
        $q = DB::table('information_object as io');
        $this->svc->apply($q, [
            ['op' => 'not', 'field' => 'title', 'text' => 'a'],
            ['op' => 'or', 'field' => 'identifier', 'text' => 'b'],
            ['op' => 'and', 'field' => 'nonsense', 'text' => 'c'],
        ], function ($w, string $text) use (&$anyField) {
            $anyField[] = $text;
            $w->where('io.any_field_marker', $text);
        });

        $this->assertSame(['c'], $anyField);
        $sql = $q->toSql();
        // ((NOT title) OR identifier) AND any-field
        $this->assertMatchesRegularExpression('/where \(\(\(not \(exists \(select 1 from `information_object_i18n` as `ioi_c` where ioi_c\.id = io\.id and `ioi_c`\.`title` like \?\)\)\) or \(`io`\.`identifier` like \?\)\) and \(`io`\.`any_field_marker` = \?\)\)/', $sql);
        $this->assertSame(['%a%', '%b%', 'c'], $q->getBindings());
    }

    public function test_only_the_first_ten_rows_apply(): void
    {
        $rows = array_map(fn ($i) => ['op' => 'and', 'field' => 'identifier', 'text' => "t{$i}"], range(1, 12));
        $q = DB::table('information_object as io');
        $this->svc->apply($q, $rows, fn () => null);

        $this->assertCount(10, $q->getBindings());
    }

    public function test_taxonomy_creator_and_note_fields(): void
    {
        foreach (['subjectSearch' => '`t_c`.`taxonomy_id` = ?', 'creatorSearch' => '`ai_c`.`authorized_form_of_name` like ?', 'noteContent' => '`ni_c`.`content` like ?'] as $field => $fragment) {
            $q = DB::table('information_object as io');
            $this->svc->apply($q, [['op' => 'and', 'field' => $field, 'text' => 'x']], fn () => $this->fail('known field'));
            $this->assertStringContainsString($fragment, $q->toSql(), $field);
        }
    }
}
