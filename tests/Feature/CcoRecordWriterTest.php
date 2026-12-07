<?php

namespace Tests\Feature;

use AhgCore\Support\CcoRecordWriter as W;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The write rules the museum and gallery services share (CcoRecordWriter).
 */
class CcoRecordWriterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_metadata_row_fills_absent_columns_and_nulls_empty_dates(): void
    {
        $row = W::metadataRow(['style' => 'Baroque', 'condition_date' => ''], ['style', 'period', 'condition_date'], ['condition_date']);

        $this->assertSame('Baroque', $row['style']);
        $this->assertArrayHasKey('period', $row);
        $this->assertNull($row['period']);
        $this->assertNull($row['condition_date']);
    }

    public function test_posted_rows_keep_only_posted_columns(): void
    {
        $data = ['style' => null, 'repository_id' => '', 'identifier' => 'X-1'];

        $this->assertSame(['style' => null], W::postedMetadataRow($data, ['style', 'period']));
        $this->assertSame(
            ['identifier' => 'X-1', 'repository_id' => null],
            W::postedColumns($data, ['identifier', 'repository_id', 'level_of_description_id'], ['repository_id', 'level_of_description_id'])
        );
    }

    public function test_display_standard_lookup_and_posted_value(): void
    {
        $museum = W::standardIdByCode('museum');
        if (! $museum) {
            $this->markTestSkipped('museum display standard not seeded');
        }
        $this->assertSame($museum, W::standardIdByCode('no-such-code', 'museum'));
        $this->assertSame($museum, W::postedStandardId(['displayStandard' => (string) $museum]));

        $notAStandard = (int) DB::table('term')->where('taxonomy_id', '!=', 70)->value('id');
        $this->assertNull(W::postedStandardId(['displayStandard' => $notAStandard]));
        $this->assertNull(W::postedStandardId([]));
    }
}
