<?php

/**
 * A new site starts with the standard rights statements, Creative Commons
 * licences and Traditional Knowledge labels; a list a site has is left alone.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio. Licensed under AGPL-3.0-or-later. See LICENSE.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FillEmptyRightsListsTest extends TestCase
{
    use DatabaseTransactions;

    private function fill(): void
    {
        (require database_path('migrations/2026_12_15_090000_fill_empty_rights_lists.php'))->up();
    }

    public function test_empty_lists_are_filled_with_names(): void
    {
        foreach (['rights_statement' => 12, 'rights_cc_license' => 8, 'rights_tk_label' => 19] as $table => $count) {
            DB::table("{$table}_i18n")->delete();
            DB::table($table)->delete();
            $this->fill();
            $this->assertSame($count, DB::table($table)->count(), $table);
            $this->assertSame($count, DB::table("{$table}_i18n")->where('culture', 'en')->whereNotNull('name')->count(), "{$table} names");
        }
        $this->assertNull(DB::table('rights_tk_label')->where('code', 'BC-CB')->value('uri'));
    }

    public function test_a_list_with_any_row_is_left_alone(): void
    {
        $this->fill();
        DB::table('rights_cc_license')->where('code', '<>', 'CC0-1.0')->delete();
        $this->fill();
        $this->assertSame(['CC0-1.0'], DB::table('rights_cc_license')->pluck('code')->all());
    }

    public function test_the_two_old_label_addresses_are_corrected(): void
    {
        $this->fill();
        DB::table('rights_tk_label')->where('code', 'TK-C')->update(['uri' => 'https://localcontexts.org/label/tk-community/']);
        DB::table('rights_tk_label')->where('code', 'BC-R')->update(['uri' => 'https://localcontexts.org/label/bc-research/']);
        DB::table('rights_tk_label')->where('code', 'TK-F')->update(['uri' => 'https://example.org/our-own-page']);
        $this->fill();
        $uri = DB::table('rights_tk_label')->pluck('uri', 'code');
        $this->assertSame('https://localcontexts.org/label/tk-community-voice/', $uri['TK-C']);
        $this->assertSame('https://localcontexts.org/label/bc-research-use/', $uri['BC-R']);
        $this->assertSame('https://example.org/our-own-page', $uri['TK-F']);
    }
}
